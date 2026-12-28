<?php

namespace App\Models;

use App\Enums\AthleteLevel;
use App\Enums\BookingSource;
use App\Enums\Gender;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Athlete extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'first_name',
        'last_name',
        'phone',
        'email',
        'gender',
        'birth_date',
        'weight_kg',
        'height_cm',
        'sport',
        'level',
        'club',
        'goal',
        'booking_source',
        'medical_history',
        'current_injury',
        'clinical_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'birth_date' => 'date',
            'weight_kg' => 'decimal:2',
            'height_cm' => 'decimal:1',
            'level' => AthleteLevel::class,
            'booking_source' => BookingSource::class,
            'medical_history' => 'encrypted',
            'current_injury' => 'encrypted',
            'clinical_notes' => 'encrypted',
        ];
    }

    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone'] = PhoneNumber::normalize($value);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function careSessions(): HasMany
    {
        return $this->hasMany(CareSession::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(AthletePackage::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
