<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CareSessionRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'athlete_id' => ['required', 'integer', Rule::exists('athletes', 'id')->whereNull('deleted_at')],
            'practitioner_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'athlete_package_id' => ['required', 'integer', Rule::exists('athlete_packages', 'id')->whereNull('deleted_at')],
            'technique_id' => ['required', 'integer', Rule::exists('techniques', 'id')->whereNull('deleted_at')],
            'appointment_id' => ['nullable', 'integer', Rule::exists('appointments', 'id')->whereNull('deleted_at')],
            'treated_area' => ['required', 'string', 'max:120'],
            'vas_before' => ['required', 'integer', 'between:0,10'],
            'vas_after' => ['required', 'integer', 'between:0,10'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'performed_at' => ['required', 'date'],
        ];
    }
}
