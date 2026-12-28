<?php

namespace App\Http\Requests;

use App\Models\PackagePlan;
use Illuminate\Validation\Rule;

class PackagePlanRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $id = $this->route('package_plan') instanceof PackagePlan ? $this->route('package_plan')->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:60', Rule::unique('package_plans', 'code')->ignore($id)],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'sessions_included' => ['required', 'integer', 'min:1', 'max:500'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'price_mad' => ['required', 'numeric', 'min:0', 'max:999999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
