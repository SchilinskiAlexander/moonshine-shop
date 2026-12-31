<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use SchilinskiAlexander\MoonShineShop\Cart\CartSummary;
use SchilinskiAlexander\MoonShineShop\Checkout\Consent;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutConsentProvider;

/**
 * Standard ohne Plugin moonshine-legal-de: ein AGB-Häkchen ohne Links.
 */
final class DefaultCheckoutConsentProvider implements CheckoutConsentProvider
{
    public function consentsFor(CartSummary $summary): array
    {
        return [new Consent('terms', e((string) __('moonshine-shop::shop.checkout.terms')))];
    }
}
