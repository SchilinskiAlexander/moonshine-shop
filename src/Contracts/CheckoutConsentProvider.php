<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use SchilinskiAlexander\MoonShineShop\Cart\CartSummary;
use SchilinskiAlexander\MoonShineShop\Checkout\Consent;

/**
 * Einwilligungen (Checkboxen) im Checkout, z. B. AGB oder Verzicht auf das
 * Widerrufsrecht bei digitalen Inhalten. Der Wortlaut wird mit Zeitpunkt an
 * der Bestellung gespeichert.
 *
 * Der Shop liefert nur ein einfaches AGB-Häkchen; das Plugin `moonshine-legal-de`
 * ersetzt es durch die rechtlich vollständige Variante.
 */
interface CheckoutConsentProvider
{
    /**
     * @return list<Consent>
     */
    public function consentsFor(CartSummary $summary): array;
}
