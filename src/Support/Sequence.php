<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Support\Facades\DB;

/**
 * Fortlaufender Zähler je Name, sicher bei gleichzeitigen Bestellungen
 * (Zeilensperre innerhalb einer Transaktion).
 */
final class Sequence
{
    public static function next(string $name, int $start = 1): int
    {
        return DB::transaction(static function () use ($name, $start): int {
            $row = DB::table('shop_sequences')->where('name', $name)->lockForUpdate()->first();

            if ($row === null) {
                DB::table('shop_sequences')->insert(['name' => $name, 'value' => $start]);

                return $start;
            }

            $next = max((int) $row->value + 1, $start);
            DB::table('shop_sequences')->where('name', $name)->update(['value' => $next]);

            return $next;
        });
    }

    /**
     * Setzt den Zähler (z. B. nach dem Import auf die höchste alte Nummer).
     */
    public static function set(string $name, int $value): void
    {
        DB::table('shop_sequences')->updateOrInsert(['name' => $name], ['value' => $value]);
    }

    /**
     * Gibt eine vergebene Nummer wieder frei, wenn sie die zuletzt vergebene war
     * (z. B. nach dem Löschen einer Testbestellung). Sonst bleibt der Zähler
     * unverändert, damit keine Nummer doppelt vergeben wird.
     */
    public static function release(string $name, int $value): void
    {
        DB::transaction(static function () use ($name, $value): void {
            $current = DB::table('shop_sequences')->where('name', $name)->lockForUpdate()->value('value');

            if ($current !== null && (int) $current === $value) {
                DB::table('shop_sequences')->where('name', $name)->update(['value' => max(0, $value - 1)]);
            }
        });
    }
}
