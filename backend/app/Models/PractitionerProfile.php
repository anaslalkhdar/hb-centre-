<?php

namespace App\Models;

use App\Enums\PractitionerSpecialty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PractitionerProfile extends Model
{
    protected $fillable = [
        'user_id',
        'specialty',
        'calendar_color',
        'is_bookable',
    ];

    protected function casts(): array
    {
        return [
            'specialty' => PractitionerSpecialty::class,
            'is_bookable' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
