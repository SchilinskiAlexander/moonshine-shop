<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Fields;

/**
 * Zahl mit zwei Nachkommastellen ohne Einheit, gespeichert als Ganzzahl × 100.
 * Für Werte, die je nach Typ Prozent oder Betrag sind (z. B. Gutscheine).
 */
class Decimal extends ScaledNumber
{
    protected function unitSymbol(): string
    {
        return '';
    }
}
