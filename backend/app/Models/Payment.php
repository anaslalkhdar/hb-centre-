<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'athlete_id',
        'athlete_package_id',
        'service_id',
        'amount_mad',
        'method',
        'paid_at',
        'receipt_number',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_mad' => 'decimal:2',
            'method' => PaymentMethod::class,
            'paid_at' => 'datetime',
        ];
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(AthletePackage::class, 'athlete_package_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
