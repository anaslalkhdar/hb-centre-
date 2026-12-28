<?php

namespace App\Enums;

enum LedgerReason: string
{
    case Consumption = 'consumption';
    case Reversal = 'reversal';
}
