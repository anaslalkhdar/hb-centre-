<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class PaymentRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'athlete_id' => ['required', 'integer', Rule::exists('athletes', 'id')->whereNull('deleted_at')],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'amount_mad' => ['required', 'numeric', 'min:0', 'max:999999'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
