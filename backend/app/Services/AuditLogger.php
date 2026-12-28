<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /**
     * @param  list<string>  $attributeNames
     */
    public function log(string $action, ?Model $subject = null, ?int $athleteId = null, array $attributeNames = []): void
    {
        $request = request();

        ActivityLog::query()->create([
            'user_id' => $request->user()?->id,
            'athlete_id' => $athleteId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'attribute_names' => $attributeNames === [] ? null : array_values($attributeNames),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255) ?: null,
            'created_at' => now(),
        ]);
    }
}
