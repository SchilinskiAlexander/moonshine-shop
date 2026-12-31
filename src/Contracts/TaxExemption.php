<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use SchilinskiAlexander\MoonShineShop\Channels\Channel;

/**
 * Steuerbefreiung einer Bestellung (z. B. Reverse Charge für Firmen im EU-Ausland).
 * Ein Grund setzt alle Steuersätze auf 0; er wird an der Bestellung gespeichert
 * und als Hinweis `moonshine-shop::shop.tax_exemption.{grund}` angezeigt.
 */
interface TaxExemption
{
    /**
     * Grund, den der Shop selbst setzt, solange er Kleinunternehmer ist (§ 19 UStG).
     * Geht jeder anderen Befreiung vor.
     */
    public const string SMALL_BUSINESS = 'small_business';

    /**
     * @param  array<string, string|null>  $billing  Rechnungsdaten (leer im Warenkorb)
     * @return string|null Grund (höchstens 32 Zeichen) oder null ohne Befreiung
     */
    public function reasonFor(Channel $channel, ?int $customerId, ?string $billingCountry, array $billing): ?string;
}
