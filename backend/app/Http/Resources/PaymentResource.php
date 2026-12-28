<?php

namespace App\Http\Resources;

use App\Models\Payment;
use App\Support\CenterTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'athlete_id' => $this->athlete_id,
            'athlete_package_id' => $this->athlete_package_id,
            'service_id' => $this->service_id,
            'amount_mad' => (float) $this->amount_mad,
            'method' => $this->method->value,
            'paid_at' => CenterTime::iso($this->paid_at),
            'receipt_number' => $this->receipt_number,
            'notes' => $this->notes,
            'athlete' => $this->whenLoaded('athlete', fn () => [
                'id' => $this->athlete->id,
                'full_name' => $this->athlete->fullName(),
            ]),
            'service' => $this->whenLoaded('service', fn () => [
                'id' => $this->service->id,
                'name' => $this->service->name,
            ]),
        ];
    }
}
