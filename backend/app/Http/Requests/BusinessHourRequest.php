<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

class BusinessHourRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'windows' => ['present', 'array'],
            'windows.*.weekday' => ['required', 'integer', 'between:1,7'],
            'windows.*.opens_at' => ['required', 'date_format:H:i'],
            'windows.*.closes_at' => ['required', 'date_format:H:i'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $windows = $this->input('windows', []);
            if (! is_array($windows)) {
                return;
            }

            $byDay = [];
            foreach ($windows as $index => $window) {
                if (! is_array($window)) {
                    continue;
                }
                $opens = $window['opens_at'] ?? null;
                $closes = $window['closes_at'] ?? null;
                if (! is_string($opens) || ! is_string($closes) || $opens >= $closes) {
                    $validator->errors()->add("windows.$index.closes_at", 'L’heure de fin doit être après l’heure de début.');

                    continue;
                }
                $day = $window['weekday'] ?? null;
                foreach ($byDay[$day] ?? [] as [$otherOpen, $otherClose]) {
                    if ($opens < $otherClose && $closes > $otherOpen) {
                        $validator->errors()->add("windows.$index.opens_at", 'Deux fenêtres du même jour se chevauchent.');
                    }
                }
                $byDay[$day][] = [$opens, $closes];
            }
        });
    }
}
