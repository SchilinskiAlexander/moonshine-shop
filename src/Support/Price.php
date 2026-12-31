<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

/**
 * Formatierung von Cent-Beträgen und Basispunkten für die Anzeige.
 */
final class Price
{
    /**
     * 123456 → „1.234,56 €“ (Format je Sprache).
     */
    public static function format(int $cents, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $currency = ShopConfig::currency();
        $symbol = $currency === 'EUR' ? '€' : $currency;
        $amount = $cents / 100;

        return match ($locale) {
            'en' => $symbol.number_format($amount, 2, '.', ','),
            // Geschütztes Leerzeichen als Tausendertrenner.
            'ru' => number_format($amount, 2, ',', "\u{00A0}").' '.$symbol,
            default => number_format($amount, 2, ',', '.').' '.$symbol,
        };
    }

    /**
     * 1900 → „19“, 2050 → „20,5“.
     */
    public static function percent(int $basisPoints): string
    {
        $value = rtrim(rtrim(number_format($basisPoints / 100, 2, ',', ''), '0'), ',');

        return $value === '' ? '0' : $value;
    }
}
