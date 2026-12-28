<?php

namespace App\Http\Requests;

use App\Models\Service;
use Illuminate\Validation\Rule;

class ServiceRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $id = $this->route('service') instanceof Service ? $this->route('service')->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:60', Rule::unique('services', 'slug')->ignore($id)],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:999'],
        ];
    }
}
