<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CareSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'appointment_id',
        'athlete_id',
        'practitioner_id',
        'athlete_package_id',
        'technique_id',
        'treated_area',
        'vas_before',
        'vas_after',
        'notes',
        'performed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'vas_before' => 'integer',
            'vas_after' => 'integer',
            'notes' => 'encrypted',
            'performed_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'practitioner_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(AthletePackage::class, 'athlete_package_id');
    }

    public function technique(): BelongsTo
    {
        return $this->belongsTo(Technique::class);
    }
}
