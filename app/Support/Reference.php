<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Reference
{
    /** Gap-free sequential number, safe under concurrency (row lock). */
    public static function next(string $name): int
    {
        return DB::transaction(function () use ($name) {
            DB::table('sequences')->insertOrIgnore(['name' => $name, 'value' => 0]);
            $value = DB::table('sequences')->where('name', $name)->lockForUpdate()->value('value') + 1;
            DB::table('sequences')->where('name', $name)->update(['value' => $value]);

            return $value;
        });
    }

    /** Unguessable human readable reference, e.g. PJ-261225-7KQ2M9XA */
    public static function make(string $prefix): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $prefix.'-'.now()->format('ymd').'-'.$code;
    }
}
