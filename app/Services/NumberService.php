<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Penomoran dokumen otomatis yang aman terhadap akses bersamaan: PREFIX-YYMM-0001. */
class NumberService
{
    public static function next(string $prefix, mixed $date = null): string
    {
        $d = Carbon::parse($date ?? today());
        $key = $prefix.$d->format('ym');

        return DB::transaction(function () use ($prefix, $d, $key) {
            DB::table('sequences')->insertOrIgnore(['key' => $key, 'value' => 0]);
            $value = (int) DB::table('sequences')->where('key', $key)->lockForUpdate()->value('value') + 1;
            DB::table('sequences')->where('key', $key)->update(['value' => $value]);

            return sprintf('%s-%s-%04d', $prefix, $d->format('ym'), $value);
        });
    }
}
