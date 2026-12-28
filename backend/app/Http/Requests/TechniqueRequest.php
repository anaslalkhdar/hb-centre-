<?php

namespace App\Http\Requests;

use App\Models\Technique;
use Illuminate\Validation\Rule;

class TechniqueRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $id = $this->route('technique') instanceof Technique ? $this->route('technique')->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:60', Rule::unique('techniques', 'slug')->ignore($id)],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:999'],
        ];
    }
}
