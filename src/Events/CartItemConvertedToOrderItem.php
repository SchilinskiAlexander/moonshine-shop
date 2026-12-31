<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Events;

use Illuminate\Foundation\Events\Dispatchable;
use SchilinskiAlexander\MoonShineShop\Models\CartItem;
use SchilinskiAlexander\MoonShineShop\Models\OrderItem;

/**
 * Eine Warenkorb-Position wurde in eine Bestellposition übernommen (innerhalb der
 * Transaktion der Bestellung), z. B. um eine Gestaltung an die Bestellung zu binden.
 */
final class CartItemConvertedToOrderItem
{
    use Dispatchable;

    public function __construct(
        public readonly CartItem $cartItem,
        public readonly OrderItem $orderItem,
    ) {}
}
