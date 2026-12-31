<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutAwarePaymentGateway;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentResult;

/**
 * Zahlart nur für angemeldete Kunden.
 */
final class FakeCheckoutAwareGateway implements CheckoutAwarePaymentGateway
{
    public function id(): string
    {
        return 'members';
    }

    public function title(): string
    {
        return 'Nur Mitglieder';
    }

    public function description(): ?string
    {
        return null;
    }

    public function isAvailable(Order $order): bool
    {
        return $order->user_id !== null;
    }

    public function isAvailableAtCheckout(Channel $channel, ?Authenticatable $customer): bool
    {
        return $customer !== null;
    }

    public function process(Order $order): PaymentResult
    {
        $order->transitionTo(OrderStatus::OnHold);

        return PaymentResult::completed();
    }
}
