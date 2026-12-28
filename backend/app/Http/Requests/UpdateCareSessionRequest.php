<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateCareSessionRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'technique_id' => ['sometimes', 'integer', Rule::exists('techniques', 'id')->whereNull('deleted_at')],
            'treated_area' => ['sometimes', 'string', 'max:120'],
            'vas_before' => ['sometimes', 'integer', 'between:0,10'],
            'vas_after' => ['sometimes', 'integer', 'between:0,10'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'performed_at' => ['sometimes', 'date'],
        ];
    }
}
