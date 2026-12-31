<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Events;

use Illuminate\Foundation\Events\Dispatchable;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Wird nach jedem Statuswechsel einer Bestellung ausgelöst
 * (Grundlage für Mails, Rechnungen und Bestelldateien).
 */
final class OrderStatusChanged
{
    use Dispatchable;

    public function __construct(
        public readonly Order $order,
        public readonly OrderStatus $from,
        public readonly OrderStatus $to,
    ) {}
}
