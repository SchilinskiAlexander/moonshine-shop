<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Events;

use Illuminate\Foundation\Events\Dispatchable;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Neue Bestellung wurde angelegt (vor Beginn der Zahlung).
 * Grundlage für Bestellbestätigung und Admin-Benachrichtigung.
 */
final class OrderPlaced
{
    use Dispatchable;

    public function __construct(public readonly Order $order) {}
}
