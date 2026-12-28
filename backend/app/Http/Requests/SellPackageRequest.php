<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class SellPackageRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'athlete_id' => ['required', 'integer', Rule::exists('athletes', 'id')->whereNull('deleted_at')],
            'package_plan_id' => ['required', 'integer', Rule::exists('package_plans', 'id')->whereNull('deleted_at')],
            'price_paid_mad' => ['required', 'numeric', 'min:0', 'max:999999'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
