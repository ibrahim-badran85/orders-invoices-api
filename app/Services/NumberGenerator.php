<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Hands out gap-free, per-year document numbers such as ORD-2026-0007.
 *
 * The row is locked for the duration of the caller's transaction, so two
 * concurrent requests cannot be handed the same number. Callers must already
 * be inside DB::transaction().
 */
final class NumberGenerator
{
    public function next(string $type, string $prefix, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        DB::table('number_sequences')->insertOrIgnore([
            'type' => $type,
            'year' => $year,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /** @var stdClass $sequence */
        $sequence = DB::table('number_sequences')
            ->where('type', $type)
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        $next = (int) $sequence->last_number + 1;

        DB::table('number_sequences')
            ->where('id', $sequence->id)
            ->update(['last_number' => $next, 'updated_at' => now()]);

        return sprintf('%s-%d-%04d', $prefix, $year, $next);
    }
}
