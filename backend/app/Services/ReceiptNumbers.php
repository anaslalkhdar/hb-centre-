<?php

namespace App\Services;

use App\Models\DocumentSequence;
use App\Support\CenterTime;
use Illuminate\Support\Facades\DB;

class ReceiptNumbers
{
    public function next(): string
    {
        return DB::transaction(function () {
            $year = (int) CenterTime::now()->year;

            $sequence = DocumentSequence::query()->firstOrCreate(
                ['code' => 'receipt', 'year' => $year],
                ['last_number' => 0],
            );

            $locked = DocumentSequence::query()->whereKey($sequence->id)->lockForUpdate()->firstOrFail();
            $locked->last_number++;
            $locked->save();

            return sprintf('RC-%d-%05d', $year, $locked->last_number);
        });
    }
}
