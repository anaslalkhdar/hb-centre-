<?php

namespace App\Http\Resources;

use App\Models\Athlete;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Athlete */
class AthleteResource extends JsonResource
{
    public bool $withMedical = false;

    public function withMedical(bool $withMedical = true): self
    {
        $this->withMedical = $withMedical;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $medical = $this->withMedical && $request->user()?->can('athletes.view_medical');

        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->fullName(),
            'phone' => $this->phone,
            'email' => $this->email,
            'gender' => $this->gender->value,
            'birth_date' => $this->birth_date?->toDateString(),
            'age' => $this->birth_date?->age,
            'weight_kg' => $this->weight_kg !== null ? (float) $this->weight_kg : null,
            'height_cm' => $this->height_cm !== null ? (float) $this->height_cm : null,
            'sport' => $this->sport,
            'level' => $this->level->value,
            'club' => $this->club,
            'goal' => $this->goal,
            'booking_source' => $this->booking_source->value,
            'medical_history' => $this->when($medical, $this->medical_history),
            'current_injury' => $this->when($medical, $this->current_injury),
            'clinical_notes' => $this->when($medical, $this->clinical_notes),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
