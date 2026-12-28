<?php

namespace App\Models;

use App\Enums\LedgerReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageLedger extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'athlete_package_id',
        'care_session_id',
        'delta',
        'reason',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'reason' => LedgerReason::class,
            'created_at' => 'datetime',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(AthletePackage::class, 'athlete_package_id');
    }

    public function careSession(): BelongsTo
    {
        return $this->belongsTo(CareSession::class);
    }
}
