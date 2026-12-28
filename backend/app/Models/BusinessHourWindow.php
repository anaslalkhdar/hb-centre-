<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessHourWindow extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'weekday',
        'opens_at',
        'closes_at',
    ];
}
