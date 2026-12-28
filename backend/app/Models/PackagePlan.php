<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PackagePlan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'service_id',
        'sessions_included',
        'validity_days',
        'price_mad',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_mad' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function athletePackages(): HasMany
    {
        return $this->hasMany(AthletePackage::class);
    }
}
