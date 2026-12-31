<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Fields;

use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

/**
 * Geldbetrag: gespeichert in Cent, angezeigt in Euro (z. B. „24,00 €“).
 */
class Money extends ScaledNumber
{
    protected function unitSymbol(): string
    {
        return ShopConfig::currency() === 'EUR' ? '€' : ShopConfig::currency();
    }
}
