<?php

namespace App\Http\Resources;

use App\Models\Appointment;
use App\Support\CenterTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Appointment */
class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $room = $this->relationLoaded('resource') ? $this->getRelation('resource') : null;

        return [
            'id' => $this->id,
            'athlete_id' => $this->athlete_id,
            'practitioner_id' => $this->practitioner_id,
            'resource_id' => $this->resource_id,
            'starts_at' => CenterTime::iso($this->starts_at),
            'ends_at' => CenterTime::iso($this->ends_at),
            'status' => $this->status->value,
            'notes' => $this->notes,
            'cancellation_reason' => $this->cancellation_reason,
            'athlete' => $this->whenLoaded('athlete', fn () => [
                'id' => $this->athlete->id,
                'first_name' => $this->athlete->first_name,
                'last_name' => $this->athlete->last_name,
                'full_name' => $this->athlete->fullName(),
                'phone' => $this->athlete->phone,
            ]),
            'practitioner' => $this->whenLoaded('practitioner', fn () => [
                'id' => $this->practitioner->id,
                'name' => $this->practitioner->name,
                'calendar_color' => $this->practitioner->practitionerProfile?->calendar_color,
            ]),
            'resource' => $this->when($room !== null, fn () => [
                'id' => $room->id,
                'name' => $room->name,
                'code' => $room->code,
                'color' => $room->color,
            ]),
        ];
    }
}
