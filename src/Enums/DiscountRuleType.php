<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Enums;

enum DiscountRuleType: string
{
    case CategoryPercent = 'category_percent';

    /** Aktionsrabatt auf alle Produkte (optional ohne bestimmte Kategorien), direkt im Preis. */
    case AllPercent = 'all_percent';

    public function toString(): string
    {
        return (string) __('moonshine-shop::enums.discount_rule_type.'.$this->value);
    }

    /**
     * Wirkt direkt im Produktpreis (sichtbar auf Produktseite, Karten, Warenkorb)
     * statt als Rabattzeile im Warenkorb.
     */
    public function isPriceLevel(): bool
    {
        return $this === self::AllPercent;
    }
}
