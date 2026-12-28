<?php

namespace App\Http\Requests;

use App\Enums\AthleteLevel;
use App\Enums\BookingSource;
use App\Enums\Gender;
use Illuminate\Validation\Rule;

class AthleteRequest extends ApiFormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => preg_replace('/\s+/', '', (string) $this->input('phone')),
            ]);
        }

        if ($this->input('email') === '') {
            $this->merge(['email' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'regex:/^(?:\+212|0)[5-7]\d{8}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'birth_date' => ['required', 'date', 'before:today', 'after:1920-01-01'],
            'weight_kg' => ['nullable', 'numeric', 'between:20,300'],
            'height_cm' => ['nullable', 'numeric', 'between:50,250'],
            'sport' => ['nullable', 'string', 'max:80'],
            'level' => ['required', Rule::enum(AthleteLevel::class)],
            'club' => ['nullable', 'string', 'max:120'],
            'goal' => ['nullable', 'string', 'max:2000'],
            'booking_source' => ['required', Rule::enum(BookingSource::class)],
            'medical_history' => ['nullable', 'string', 'max:10000'],
            'current_injury' => ['nullable', 'string', 'max:10000'],
            'clinical_notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
