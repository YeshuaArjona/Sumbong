<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Ids
{
    /**
     * Builds the next text ID for a table, e.g. CMP0011 or ATT0009.
     * Call it inside DB::transaction() so the last row is locked while the new one is inserted.
     */
    public static function next(string $table, string $column, string $prefix, int $width = 4): string
    {
        $last = DB::table($table)->lockForUpdate()->orderBy($column, 'desc')->value($column);
        $number = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $number, $width, '0', STR_PAD_LEFT);
    }
}
