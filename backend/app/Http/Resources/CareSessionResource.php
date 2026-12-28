<?php

namespace App\Http\Resources;

use App\Models\CareSession;
use App\Support\CenterTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CareSession */
class CareSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'appointment_id' => $this->appointment_id,
            'athlete_id' => $this->athlete_id,
            'practitioner_id' => $this->practitioner_id,
            'athlete_package_id' => $this->athlete_package_id,
            'technique_id' => $this->technique_id,
            'treated_area' => $this->treated_area,
            'vas_before' => $this->vas_before,
            'vas_after' => $this->vas_after,
            'notes' => $this->notes,
            'performed_at' => CenterTime::iso($this->performed_at),
            'technique' => $this->whenLoaded('technique', fn () => [
                'id' => $this->technique->id,
                'name' => $this->technique->name,
            ]),
            'practitioner' => $this->whenLoaded('practitioner', fn () => [
                'id' => $this->practitioner->id,
                'name' => $this->practitioner->name,
            ]),
            'package' => $this->whenLoaded('package', fn () => [
                'id' => $this->package->id,
                'sessions_remaining' => $this->package->sessions_remaining,
                'status' => $this->package->status->value,
                'plan_name' => $this->package->plan?->name,
            ]),
        ];
    }
}
