<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'locale' => $this->locale,
            'is_active' => $this->is_active,
            'roles' => $this->getRoleNames()->values(),
            'permissions' => $this->getAllPermissions()->pluck('name')->values(),
            'two_factor_enabled' => $this->two_factor_confirmed_at !== null,
            'practitioner_profile' => $this->when(
                $this->relationLoaded('practitionerProfile'),
                fn () => $this->practitionerProfile === null ? null : [
                    'specialty' => $this->practitionerProfile->specialty->value,
                    'calendar_color' => $this->practitionerProfile->calendar_color,
                    'is_bookable' => $this->practitionerProfile->is_bookable,
                ],
            ),
        ];
    }
}
