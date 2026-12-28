<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code ?? null,
            'slug' => $this->slug ?? null,
            'color' => $this->color ?? null,
            'service_id' => $this->service_id ?? null,
            'sessions_included' => $this->sessions_included ?? null,
            'validity_days' => $this->validity_days ?? null,
            'price_mad' => isset($this->price_mad) ? (float) $this->price_mad : null,
            'is_active' => $this->is_active ?? null,
            'sort_order' => $this->sort_order ?? null,
            'service' => $this->when(
                $this->relationLoaded('service') && $this->service !== null,
                fn () => ['id' => $this->service->id, 'name' => $this->service->name],
            ),
        ];
    }
}
