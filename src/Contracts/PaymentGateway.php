<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentResult;

/**
 * Zahlart im Checkout. Umsetzungen registrieren sich über
 * `PaymentGatewayRegistry::register()` (z. B. im Plugin `moonshine-payments`).
 */
interface PaymentGateway
{
    /**
     * Kennung, wird an der Bestellung gespeichert (z. B. `bacs`, `paypal`).
     */
    public function id(): string;

    public function title(): string;

    public function description(): ?string;

    public function isAvailable(Order $order): bool;

    /**
     * Startet die Zahlung für eine frisch angelegte Bestellung.
     */
    public function process(Order $order): PaymentResult;
}
