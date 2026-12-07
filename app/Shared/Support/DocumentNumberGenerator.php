<?php

namespace App\Shared\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DocumentNumberGenerator
{
    public static function generate(string $prefix, string $table, string $column): string
    {
        $ym = now()->format('Ym');
        $basePrefix = "{$prefix}-{$ym}-";

        $latest = DB::table($table)
            ->where($column, 'like', "{$basePrefix}%")
            ->orderByDesc($column)
            ->value($column);

        $nextSequence = 1;

        if (is_string($latest)) {
            $suffix = Str::afterLast($latest, '-');
            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        return $basePrefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }
}
