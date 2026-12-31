<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShop\Contracts\PaymentGateway;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Enums\PaymentStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentGatewayRegistry;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentResult;

it('markiert eine Bestellung als bezahlt, auch bei doppeltem Aufruf nur einmal', function (): void {
    $order = Order::factory()->create();

    $order->markPaid('paypal', 'CAPTURE-1', 'PayPal');
    $order->markPaid('paypal', 'CAPTURE-1', 'PayPal');

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Processing)
        ->and($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->transaction_id)->toBe('CAPTURE-1')
        ->and($order->payment_method_title)->toBe('PayPal')
        ->and($order->notes()->count())->toBe(1)
        ->and($order->notes()->first()?->content)->toContain('Zahlung eingegangen über PayPal (Referenz: CAPTURE-1).')
        ->and($order->needsPayment())->toBeFalse();
});

it('markiert eine bereits abgeschlossene Bestellung nachträglich als bezahlt', function (): void {
    $order = Order::factory()->status(OrderStatus::Completed)->create();

    $order->markPaid('stripe', 'pi_1');

    expect($order->fresh()?->status)->toBe(OrderStatus::Completed)
        ->and($order->fresh()?->payment_status)->toBe(PaymentStatus::Paid);
});

it('setzt eine fehlgeschlagene Zahlung', function (): void {
    $order = Order::factory()->create();

    $order->markPaymentFailed('Karte abgelehnt.');

    expect($order->fresh()?->status)->toBe(OrderStatus::Failed)
        ->and($order->fresh()?->payment_status)->toBe(PaymentStatus::Failed)
        ->and($order->fresh()?->needsPayment())->toBeTrue();
});

it('lässt eine offene Bestellung erneut mit anderer Zahlart bezahlen', function (): void {
    $gateway = new class implements PaymentGateway
    {
        public function id(): string
        {
            return 'test';
        }

        public function title(): string
        {
            return 'Testzahlung';
        }

        public function description(): ?string
        {
            return null;
        }

        public function isAvailable(Order $order): bool
        {
            return true;
        }

        public function process(Order $order): PaymentResult
        {
            return PaymentResult::redirect('https://pay.example/'.$order->number);
        }
    };
    app(PaymentGatewayRegistry::class)->register($gateway);

    $order = Order::factory()->create(['number' => '77', 'payment_method' => 'bacs']);

    $this->get(route('shop.order.pay', ['key' => $order->order_key]))
        ->assertOk()
        ->assertSee('Testzahlung')
        ->assertSee('Überweisung (Vorkasse)');

    $this->post(route('shop.order.pay.store', ['key' => $order->order_key]), ['payment_method' => 'test'])
        ->assertRedirect('https://pay.example/77');

    expect($order->fresh()?->payment_method)->toBe('test');

    $order->markPaid('test', 'T-1');

    $this->get(route('shop.order.pay', ['key' => $order->order_key]))
        ->assertRedirect(route('shop.order.received', ['key' => $order->order_key]));
});
