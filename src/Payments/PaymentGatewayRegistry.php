<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Payments;

use Illuminate\Contracts\Auth\Authenticatable;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutAwarePaymentGateway;
use SchilinskiAlexander\MoonShineShop\Contracts\PaymentGateway;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Verzeichnis aller Zahlarten. Reihenfolge = Reihenfolge im Checkout.
 */
final class PaymentGatewayRegistry
{
    /** @var array<string, PaymentGateway> */
    private array $gateways = [];

    public function register(PaymentGateway $gateway): void
    {
        $this->gateways[$gateway->id()] = $gateway;
    }

    public function find(string $id): ?PaymentGateway
    {
        return $this->gateways[$id] ?? null;
    }

    /**
     * @return array<string, PaymentGateway>
     */
    public function all(): array
    {
        return $this->gateways;
    }

    /**
     * Zahlarten eines Kanals (`payment_methods`, ohne Angabe alle).
     *
     * @return array<string, PaymentGateway>
     */
    public function forChannel(Channel $channel): array
    {
        if ($channel->paymentMethods === null) {
            return $this->gateways;
        }

        return array_intersect_key($this->gateways, array_flip($channel->paymentMethods));
    }

    /**
     * Zahlarten, die die Kasse anbietet: die des Kanals, ohne die, die für den
     * Kunden nicht in Frage kommen (CheckoutAwarePaymentGateway).
     *
     * @return array<string, PaymentGateway>
     */
    public function forCheckout(Channel $channel, ?Authenticatable $customer): array
    {
        return array_filter(
            $this->forChannel($channel),
            static fn (PaymentGateway $gateway): bool => ! $gateway instanceof CheckoutAwarePaymentGateway
                || $gateway->isAvailableAtCheckout($channel, $customer),
        );
    }

    /**
     * Für eine Bestellung verfügbare Zahlarten (nur die ihres Kanals).
     *
     * @return array<string, PaymentGateway>
     */
    public function availableFor(Order $order): array
    {
        return array_filter(
            $this->forChannel(ChannelUrl::channelOf($order)),
            static fn (PaymentGateway $gateway): bool => $gateway->isAvailable($order),
        );
    }
}
