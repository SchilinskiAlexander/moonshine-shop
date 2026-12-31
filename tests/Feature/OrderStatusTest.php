<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use SchilinskiAlexander\MoonShineShop\Enums\NoteAuthorType;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Enums\PaymentStatus;
use SchilinskiAlexander\MoonShineShop\Events\OrderStatusChanged;
use SchilinskiAlexander\MoonShineShop\Exceptions\InvalidOrderStatusTransition;
use SchilinskiAlexander\MoonShineShop\Models\Order;

it('führt eine Überweisungsbestellung bis zum Abschluss', function (): void {
    Event::fake([OrderStatusChanged::class]);

    $order = Order::factory()->create();

    $order->transitionTo(OrderStatus::OnHold);
    expect($order->payment_status)->toBe(PaymentStatus::Unpaid);

    $order->transitionTo(OrderStatus::Processing, adminId: 1);
    expect($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->paid_at)->not->toBeNull();

    $order->transitionTo(OrderStatus::Completed);
    expect($order->fresh()->status)->toBe(OrderStatus::Completed)
        ->and($order->completed_at)->not->toBeNull();

    Event::assertDispatchedTimes(OrderStatusChanged::class, 3);
});

it('protokolliert Statuswechsel als Notiz', function (): void {
    $order = Order::factory()->create();

    $order->transitionTo(OrderStatus::Processing, 'Zahlung per PayPal.', adminId: 7);

    $note = $order->notes()->first();

    expect($note?->content)->toBe('Status geändert von „Zahlung ausstehend“ auf „In Bearbeitung“. Zahlung per PayPal.')
        ->and($note?->author_type)->toBe(NoteAuthorType::Admin)
        ->and($note?->author_id)->toBe(7);
});

it('verhindert unzulässige Statuswechsel', function (): void {
    $order = Order::factory()->status(OrderStatus::Refunded)->create();

    $order->transitionTo(OrderStatus::Completed);
})->throws(InvalidOrderStatusTransition::class, 'Statuswechsel von „Erstattet“ auf „Abgeschlossen“ ist nicht erlaubt.');

it('ignoriert einen Wechsel auf denselben Status', function (): void {
    Event::fake([OrderStatusChanged::class]);

    $order = Order::factory()->create();
    $order->transitionTo(OrderStatus::Pending);

    Event::assertNotDispatched(OrderStatusChanged::class);
    expect($order->notes()->count())->toBe(0);
});

it('kennt den Kundennamen und die Summe der Erstattungen', function (): void {
    $order = Order::factory()->create(['billing' => ['first_name' => 'Max', 'last_name' => 'Muster']]);
    $order->refunds()->create(['amount' => 500]);
    $order->refunds()->create(['amount' => 250]);

    expect($order->customerName())->toBe('Max Muster')
        ->and($order->refundedTotal())->toBe(750);
});
