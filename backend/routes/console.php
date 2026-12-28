<?php

use App\Models\AthletePackage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(\Illuminate\Foundation\Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('hb:backup-database')
    ->dailyAt('02:00')
    ->timezone('Africa/Casablanca');

Schedule::call(fn () => AthletePackage::expireDue())
    ->dailyAt('00:10')
    ->timezone('Africa/Casablanca');
