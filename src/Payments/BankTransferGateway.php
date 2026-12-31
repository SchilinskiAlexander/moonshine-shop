<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Payments;

use SchilinskiAlexander\MoonShineShop\Contracts\PaymentGateway;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Überweisung (Vorkasse). Bestellung wartet, bis der Admin den Zahlungseingang bestätigt.
 *
 * Vorläufig im Shop; zieht mit Phase 2 in das Plugin `moonshine-payments` um.
 */
final class BankTransferGateway implements PaymentGateway
{
    public function id(): string
    {
        return 'bacs';
    }

    public function title(): string
    {
        return (string) __('moonshine-shop::shop.payment.bacs.title');
    }

    public function description(): string
    {
        return (string) __('moonshine-shop::shop.payment.bacs.description');
    }

    public function isAvailable(Order $order): bool
    {
        return (bool) config('moonshine-shop.payments.bacs.enabled', true);
    }

    public function process(Order $order): PaymentResult
    {
        $order->transitionTo(OrderStatus::OnHold);

        return PaymentResult::completed();
    }
}
