<?php

namespace App\Support;

use Carbon\Carbon;

class CenterTime
{
    public static function timezone(): string
    {
        return (string) config('hb.timezone');
    }

    public static function now(): Carbon
    {
        return now(self::timezone());
    }

    public static function parse(string $value): Carbon
    {
        return Carbon::parse($value, self::timezone())->timezone(self::timezone());
    }

    public static function iso(Carbon $moment): string
    {
        return $moment->copy()->timezone(self::timezone())->toIso8601String();
    }

    public static function today(): string
    {
        return self::now()->toDateString();
    }
}
