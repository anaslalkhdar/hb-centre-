<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use Illuminate\Validation\Rule;

class AppointmentRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'athlete_id' => ['required', 'integer', Rule::exists('athletes', 'id')->whereNull('deleted_at')],
            'practitioner_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'resource_id' => ['required', 'integer', Rule::exists('resources', 'id')->whereNull('deleted_at')],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            'status' => ['sometimes', Rule::enum(AppointmentStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
