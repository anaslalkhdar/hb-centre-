<?php

namespace App\Http\Resources;

use App\Models\AthletePackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AthletePackage */
class AthletePackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'athlete_id' => $this->athlete_id,
            'package_plan_id' => $this->package_plan_id,
            'sessions_total' => $this->sessions_total,
            'sessions_remaining' => $this->sessions_remaining,
            'price_paid_mad' => (float) $this->price_paid_mad,
            'purchased_at' => $this->purchased_at?->toDateString(),
            'expires_at' => $this->expires_at?->toDateString(),
            'status' => $this->status->value,
            'plan' => $this->whenLoaded('plan', fn () => [
                'id' => $this->plan->id,
                'name' => $this->plan->name,
                'code' => $this->plan->code,
            ]),
            'athlete' => $this->whenLoaded('athlete', fn () => [
                'id' => $this->athlete->id,
                'full_name' => $this->athlete->fullName(),
            ]),
        ];
    }
}
