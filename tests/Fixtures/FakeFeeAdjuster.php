<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use SchilinskiAlexander\MoonShineShop\Cart\LineFee;
use SchilinskiAlexander\MoonShineShop\Cart\LinePricing;
use SchilinskiAlexander\MoonShineShop\Contracts\LinePriceAdjuster;

/**
 * Einmalige Gebühr aus `$fees[produkt-id] = [bezeichnung, betrag]`. Prüft, dass sie nach
 * der Staffel läuft: `$seenUnitPrice` hält den Stückpreis, den sie vorfindet.
 */
final class FakeFeeAdjuster implements LinePriceAdjuster
{
    /** @var array<int, array{0: string, 1: int}> */
    public static array $fees = [];

    public static ?int $seenUnitPrice = null;

    public function priority(): int
    {
        return 20;
    }

    public function adjust(LinePricing $pricing): void
    {
        if (! isset(self::$fees[$pricing->product->id])) {
            return;
        }

        self::$seenUnitPrice = $pricing->unitPrice;
        [$label, $amount] = self::$fees[$pricing->product->id];
        $pricing->fees[] = new LineFee($label, $amount);
    }
}
