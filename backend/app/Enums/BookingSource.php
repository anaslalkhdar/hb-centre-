<?php

namespace App\Enums;

enum BookingSource: string
{
    case WalkIn = 'walk_in';
    case Phone = 'phone';
    case Instagram = 'instagram';
    case Referral = 'referral';
    case Website = 'website';
    case Other = 'other';
}
