<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;

/**
 * Zahlart, die schon in der Kasse (vor der Bestellung) je Kanal und Kunde
 * entscheidet, ob sie angeboten wird, z. B. Kauf auf Rechnung nur für
 * freigeschaltete Firmenkunden. Nicht angebotene Zahlarten lehnt die Kasse ab.
 */
interface CheckoutAwarePaymentGateway extends PaymentGateway
{
    public function isAvailableAtCheckout(Channel $channel, ?Authenticatable $customer): bool;
}
