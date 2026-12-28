<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\LedgerReason;
use App\Enums\PackageStatus;
use App\Models\Appointment;
use App\Models\AthletePackage;
use App\Models\CareSession;
use App\Models\PackageLedger;
use App\Models\User;
use App\Support\CenterTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CareSessionRecorder
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function record(array $attributes, User $actor): CareSession
    {
        $this->markExpiredIfNeeded((int) $attributes['athlete_package_id']);

        return DB::transaction(function () use ($attributes, $actor) {
            $package = AthletePackage::query()
                ->whereKey($attributes['athlete_package_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertUsable($package, (int) $attributes['athlete_id']);

            $appointment = null;
            if (! empty($attributes['appointment_id'])) {
                $appointment = Appointment::query()
                    ->whereKey($attributes['appointment_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($appointment->athlete_id !== (int) $attributes['athlete_id']) {
                    throw ValidationException::withMessages([
                        'appointment_id' => 'Ce rendez-vous ne concerne pas cet athlète.',
                    ]);
                }

                if (in_array($appointment->status, [AppointmentStatus::Cancelled, AppointmentStatus::NoShow], true)) {
                    throw ValidationException::withMessages([
                        'appointment_id' => 'Une séance ne peut pas être enregistrée sur un rendez-vous annulé ou absent.',
                    ]);
                }

                $already = CareSession::query()->where('appointment_id', $appointment->id)->exists();
                if ($already) {
                    throw ValidationException::withMessages([
                        'appointment_id' => 'Une séance est déjà enregistrée pour ce rendez-vous.',
                    ]);
                }
            }

            $session = CareSession::query()->create([
                'appointment_id' => $attributes['appointment_id'] ?? null,
                'athlete_id' => $attributes['athlete_id'],
                'practitioner_id' => $attributes['practitioner_id'],
                'athlete_package_id' => $package->id,
                'technique_id' => $attributes['technique_id'],
                'treated_area' => $attributes['treated_area'],
                'vas_before' => $attributes['vas_before'],
                'vas_after' => $attributes['vas_after'],
                'notes' => $attributes['notes'] ?? null,
                'performed_at' => CenterTime::parse((string) $attributes['performed_at'])->utc(),
                'created_by' => $actor->id,
            ]);

            $package->sessions_remaining--;
            $package->status = $package->sessions_remaining === 0
                ? PackageStatus::Exhausted
                : PackageStatus::Active;
            $package->save();

            PackageLedger::query()->create([
                'athlete_package_id' => $package->id,
                'care_session_id' => $session->id,
                'delta' => -1,
                'reason' => LedgerReason::Consumption,
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            if ($appointment && $appointment->status === AppointmentStatus::Scheduled) {
                $appointment->status = AppointmentStatus::Arrived;
                $appointment->save();
            }

            return $session->load(['technique', 'practitioner', 'package.plan', 'athlete']);
        });
    }

    public function update(CareSession $session, array $attributes): CareSession
    {
        $session->fill([
            'technique_id' => $attributes['technique_id'] ?? $session->technique_id,
            'treated_area' => $attributes['treated_area'] ?? $session->treated_area,
            'vas_before' => $attributes['vas_before'] ?? $session->vas_before,
            'vas_after' => $attributes['vas_after'] ?? $session->vas_after,
            'notes' => array_key_exists('notes', $attributes) ? $attributes['notes'] : $session->notes,
            'performed_at' => isset($attributes['performed_at'])
                ? CenterTime::parse((string) $attributes['performed_at'])->utc()
                : $session->performed_at,
        ]);
        $session->save();

        return $session->load(['technique', 'practitioner', 'package.plan', 'athlete']);
    }

    public function delete(CareSession $session, User $actor): void
    {
        DB::transaction(function () use ($session, $actor) {
            $package = AthletePackage::query()
                ->whereKey($session->athlete_package_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($package->status === PackageStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'athlete_package_id' => 'Le forfait est annulé : la séance ne peut pas être supprimée.',
                ]);
            }

            $session->delete();

            $package->sessions_remaining++;
            if ($package->expires_at->toDateString() < CenterTime::today()) {
                $package->status = PackageStatus::Expired;
            } elseif ($package->sessions_remaining > 0) {
                $package->status = PackageStatus::Active;
            }
            $package->save();

            PackageLedger::query()->create([
                'athlete_package_id' => $package->id,
                'care_session_id' => $session->id,
                'delta' => 1,
                'reason' => LedgerReason::Reversal,
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);
        });
    }

    private function markExpiredIfNeeded(int $packageId): void
    {
        $package = AthletePackage::query()->find($packageId);
        if ($package === null || $package->status === PackageStatus::Cancelled) {
            return;
        }

        if ($package->expires_at->toDateString() < CenterTime::today()) {
            $package->status = PackageStatus::Expired;
            $package->save();
        }
    }

    private function assertUsable(AthletePackage $package, int $athleteId): void
    {
        if ($package->athlete_id !== $athleteId) {
            throw ValidationException::withMessages([
                'athlete_package_id' => 'Ce forfait n’appartient pas à cet athlète.',
            ]);
        }

        if ($package->status !== PackageStatus::Active || $package->sessions_remaining < 1) {
            throw ValidationException::withMessages([
                'athlete_package_id' => 'Ce forfait n’a plus de séance disponible.',
            ]);
        }
    }
}
