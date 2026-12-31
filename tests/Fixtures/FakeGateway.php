<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use SchilinskiAlexander\MoonShineShop\Contracts\PaymentGateway;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentResult;

/**
 * Zweite Zahlart für Tests.
 */
final class FakeGateway implements PaymentGateway
{
    public function id(): string
    {
        return 'test';
    }

    public function title(): string
    {
        return 'Testzahlung';
    }

    public function description(): string
    {
        return 'Nur für Tests';
    }

    public function isAvailable(Order $order): bool
    {
        return true;
    }

    public function process(Order $order): PaymentResult
    {
        $order->transitionTo(OrderStatus::OnHold);

        return PaymentResult::completed();
    }
}
