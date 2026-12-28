<?php

namespace App\Http\Requests;

use App\Models\Resource;
use Illuminate\Validation\Rule;

class ResourceRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $id = $this->route('resource') instanceof Resource ? $this->route('resource')->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:60', Rule::unique('resources', 'code')->ignore($id)],
            'color' => ['required', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:999'],
        ];
    }
}
