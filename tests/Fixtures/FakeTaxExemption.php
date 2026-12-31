<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\TaxExemption;

/**
 * Steuerbefreiung `$reason` im Kanal `$channel`, wenn die Rechnungsdaten eine USt-IdNr. haben.
 */
final class FakeTaxExemption implements TaxExemption
{
    public static string $channel = 'b2b';

    public static string $reason = 'reverse_charge';

    public function reasonFor(Channel $channel, ?int $customerId, ?string $billingCountry, array $billing): ?string
    {
        return $channel->key === self::$channel && ($billing['vat_id'] ?? '') !== '' ? self::$reason : null;
    }
}
