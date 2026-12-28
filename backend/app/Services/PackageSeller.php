<?php

namespace App\Services;

use App\Enums\PackageStatus;
use App\Models\AthletePackage;
use App\Models\PackagePlan;
use App\Models\Payment;
use App\Models\User;
use App\Support\CenterTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackageSeller
{
    public function __construct(private readonly ReceiptNumbers $receipts) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function sell(array $attributes, User $actor): AthletePackage
    {
        return DB::transaction(function () use ($attributes, $actor) {
            $plan = PackagePlan::query()->with('service')->findOrFail($attributes['package_plan_id']);

            if (! $plan->is_active) {
                throw ValidationException::withMessages([
                    'package_plan_id' => 'Ce forfait n’est plus en vente.',
                ]);
            }

            $purchasedAt = CenterTime::parse((string) $attributes['paid_at'])->toDateString();
            $expiresAt = CenterTime::parse((string) $attributes['paid_at'])
                ->addDays($plan->validity_days)
                ->toDateString();

            $package = AthletePackage::query()->create([
                'athlete_id' => $attributes['athlete_id'],
                'package_plan_id' => $plan->id,
                'sessions_total' => $plan->sessions_included,
                'sessions_remaining' => $plan->sessions_included,
                'price_paid_mad' => $attributes['price_paid_mad'],
                'purchased_at' => $purchasedAt,
                'expires_at' => $expiresAt,
                'status' => PackageStatus::Active,
                'sold_by' => $actor->id,
            ]);

            Payment::query()->create([
                'athlete_id' => $attributes['athlete_id'],
                'athlete_package_id' => $package->id,
                'service_id' => $plan->service_id,
                'amount_mad' => $attributes['price_paid_mad'],
                'method' => $attributes['method'],
                'paid_at' => CenterTime::parse((string) $attributes['paid_at'])->utc(),
                'receipt_number' => $this->receipts->next(),
                'notes' => $attributes['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            return $package->load(['plan.service', 'athlete', 'payments']);
        });
    }
}
