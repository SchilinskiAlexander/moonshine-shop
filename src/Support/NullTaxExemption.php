<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\TaxExemption;

/**
 * Standard: keine Steuerbefreiung.
 */
final class NullTaxExemption implements TaxExemption
{
    public function reasonFor(Channel $channel, ?int $customerId, ?string $billingCountry, array $billing): ?string
    {
        return null;
    }
}
