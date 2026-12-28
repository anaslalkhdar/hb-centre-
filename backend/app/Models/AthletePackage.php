<?php

namespace App\Models;

use App\Enums\PackageStatus;
use App\Support\CenterTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AthletePackage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'athlete_id',
        'package_plan_id',
        'sessions_total',
        'sessions_remaining',
        'price_paid_mad',
        'purchased_at',
        'expires_at',
        'status',
        'sold_by',
    ];

    protected function casts(): array
    {
        return [
            'price_paid_mad' => 'decimal:2',
            'purchased_at' => 'date',
            'expires_at' => 'date',
            'status' => PackageStatus::class,
        ];
    }

    public static function expireDue(): void
    {
        static::query()
            ->where('status', PackageStatus::Active->value)
            ->whereDate('expires_at', '<', CenterTime::today())
            ->update(['status' => PackageStatus::Expired->value]);
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PackagePlan::class, 'package_plan_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sold_by');
    }

    public function careSessions(): HasMany
    {
        return $this->hasMany(CareSession::class);
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(PackageLedger::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
