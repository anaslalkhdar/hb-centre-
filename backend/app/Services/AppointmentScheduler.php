<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Athlete;
use App\Models\BusinessHourWindow;
use App\Models\PractitionerProfile;
use App\Models\Resource;
use App\Models\User;
use App\Support\AppointmentBookingException;
use App\Support\CenterTime;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentScheduler
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $actor): Appointment
    {
        return DB::transaction(function () use ($attributes, $actor) {
            $this->lockParties($attributes);
            $window = $this->guard($attributes);
            $appointment = Appointment::query()->create([
                ...$this->persistable($attributes, $window),
                'created_by' => $actor->id,
            ]);

            return $appointment->load(['athlete', 'practitioner.practitionerProfile', 'resource']);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Appointment $appointment, array $attributes): Appointment
    {
        return DB::transaction(function () use ($appointment, $attributes) {
            $merged = [
                'athlete_id' => $attributes['athlete_id'] ?? $appointment->athlete_id,
                'practitioner_id' => $attributes['practitioner_id'] ?? $appointment->practitioner_id,
                'resource_id' => $attributes['resource_id'] ?? $appointment->resource_id,
                'starts_at' => $attributes['starts_at'] ?? $appointment->starts_at->toIso8601String(),
                'ends_at' => $attributes['ends_at'] ?? $appointment->ends_at->toIso8601String(),
                'status' => $attributes['status'] ?? $appointment->status->value,
                'notes' => array_key_exists('notes', $attributes) ? $attributes['notes'] : $appointment->notes,
                'cancellation_reason' => array_key_exists('cancellation_reason', $attributes)
                    ? $attributes['cancellation_reason']
                    : $appointment->cancellation_reason,
            ];

            $this->lockParties($merged);
            $window = $this->guard($merged, $appointment);
            $appointment->fill($this->persistable($merged, $window));
            $appointment->save();

            return $appointment->load(['athlete', 'practitioner.practitionerProfile', 'resource']);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function lockParties(array $attributes): void
    {
        Resource::query()->whereKey($attributes['resource_id'])->lockForUpdate()->first();
        User::query()->whereKey($attributes['practitioner_id'])->lockForUpdate()->first();
        Athlete::query()->whereKey($attributes['athlete_id'])->lockForUpdate()->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{start: Carbon, end: Carbon}
     */
    private function guard(array $attributes, ?Appointment $ignore = null): array
    {
        $start = CenterTime::parse((string) $attributes['starts_at']);
        $end = CenterTime::parse((string) $attributes['ends_at']);
        $errors = [];
        $code = 'outside_hours';

        $seconds = $end->getTimestamp() - $start->getTimestamp();
        $min = (int) config('hb.appointment.min_minutes') * 60;
        $max = (int) config('hb.appointment.max_minutes') * 60;
        $sameDay = $start->toDateString() === $end->toDateString();

        if ($seconds <= 0 || ! $sameDay || $seconds < $min || $seconds > $max) {
            $errors['starts_at'][] = 'Le rendez-vous doit durer entre 15 minutes et 4 heures, le même jour.';
        } else {
            $startTod = $start->format('H:i:s');
            $endTod = $end->format('H:i:s');
            $fits = BusinessHourWindow::query()
                ->where('weekday', $start->dayOfWeekIso)
                ->get()
                ->contains(function (BusinessHourWindow $window) use ($startTod, $endTod) {
                    return $startTod >= $this->asTime($window->opens_at)
                        && $endTod <= $this->asTime($window->closes_at);
                });

            if (! $fits) {
                $errors['starts_at'][] = 'Ce créneau est en dehors des horaires d’ouverture.';
            }
        }

        $resource = Resource::query()->find($attributes['resource_id']);
        if ($resource === null || ! $resource->is_active) {
            $errors['resource_id'][] = 'Cette ressource n’est pas disponible.';
            $code = 'unavailable';
        }

        $bookable = PractitionerProfile::query()
            ->where('user_id', $attributes['practitioner_id'])
            ->where('is_bookable', true)
            ->exists();

        if (! $bookable) {
            $errors['practitioner_id'][] = 'Ce praticien n’est pas réservable.';
            $code = 'unavailable';
        }

        $status = (string) ($attributes['status'] ?? AppointmentStatus::Scheduled->value);
        $occupies = $status !== AppointmentStatus::Cancelled->value;
        $timeIsValid = ! isset($errors['starts_at']);

        if ($occupies && $timeIsValid) {
            $startUtc = $start->copy()->utc();
            $endUtc = $end->copy()->utc();

            if ($this->overlaps('resource_id', (int) $attributes['resource_id'], $startUtc, $endUtc, $ignore)) {
                $errors['resource_id'][] = 'La ressource est déjà occupée sur ce créneau.';
                $code = 'resource_overlap';
            }

            if ($this->overlaps('practitioner_id', (int) $attributes['practitioner_id'], $startUtc, $endUtc, $ignore)) {
                $errors['practitioner_id'][] = 'Le praticien a déjà un rendez-vous sur ce créneau.';
                $code = $code === 'outside_hours' ? 'practitioner_overlap' : $code;
            }

            if ($this->overlaps('athlete_id', (int) $attributes['athlete_id'], $startUtc, $endUtc, $ignore)) {
                $errors['athlete_id'][] = 'L’athlète a déjà un rendez-vous sur ce créneau.';
                $code = $code === 'outside_hours' ? 'athlete_overlap' : $code;
            }
        }

        if ($errors !== []) {
            if (isset($errors['starts_at'])) {
                $code = 'outside_hours';
            }

            throw new AppointmentBookingException($code, $errors);
        }

        return ['start' => $start, 'end' => $end];
    }

    private function overlaps(string $column, int $id, Carbon $startUtc, Carbon $endUtc, ?Appointment $ignore): bool
    {
        return Appointment::query()
            ->where($column, $id)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->where('starts_at', '<', $endUtc)
            ->where('ends_at', '>', $startUtc)
            ->exists();
    }

    private function asTime(mixed $value): string
    {
        $time = (string) $value;

        if (strlen($time) === 5) {
            return $time.':00';
        }

        return substr($time, 0, 8);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array{start: Carbon, end: Carbon}  $window
     * @return array<string, mixed>
     */
    private function persistable(array $attributes, array $window): array
    {
        return [
            'athlete_id' => $attributes['athlete_id'],
            'practitioner_id' => $attributes['practitioner_id'],
            'resource_id' => $attributes['resource_id'],
            'starts_at' => $window['start']->copy()->utc(),
            'ends_at' => $window['end']->copy()->utc(),
            'status' => $attributes['status'] ?? AppointmentStatus::Scheduled->value,
            'notes' => $attributes['notes'] ?? null,
            'cancellation_reason' => $attributes['cancellation_reason'] ?? null,
        ];
    }
}
