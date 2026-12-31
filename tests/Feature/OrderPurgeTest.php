<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use SchilinskiAlexander\MoonShineShop\Events\OrderPurging;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\CouponUsage;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\OrderItem;
use SchilinskiAlexander\MoonShineShop\Models\OrderNote;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Support\OrderPurger;
use SchilinskiAlexander\MoonShineShop\Support\Sequence;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\Customer;

beforeEach(function (): void {
    config()->set('moonshine-shop.order_number.prefix', 'AR-');
});

function purgeableOrder(int $sequence, ?Product $product = null, int $quantity = 2): Order
{
    Sequence::set('order_number', $sequence);

    $order = Order::factory()->create(['number' => 'AR-'.$sequence]);

    if ($product !== null) {
        $order->items()->create(['product_id' => $product->id, 'name' => 'Artikel', 'quantity' => $quantity, 'unit_price' => 500, 'subtotal' => 500 * $quantity, 'total' => 500 * $quantity]);
        $product->increment('sales_count', $quantity);
    }

    return $order;
}

it('löscht eine Testbestellung samt Positionen und Notizen', function (): void {
    Event::fake([OrderPurging::class]);
    $product = Product::factory()->create(['sales_count' => 1]);
    $order = purgeableOrder(1, $product);
    $order->notes()->create(['author_type' => 'system', 'content' => 'Test']);

    app(OrderPurger::class)->purge($order);

    Event::assertDispatched(OrderPurging::class, static fn (OrderPurging $event): bool => $event->order->is($order));
    expect(Order::query()->count())->toBe(0)
        ->and(OrderItem::query()->count())->toBe(0)
        ->and(OrderNote::query()->count())->toBe(0)
        ->and($product->fresh()?->sales_count)->toBe(1);
});

it('gibt die Bestellnummer wieder frei, wenn sie die letzte war', function (): void {
    $order = purgeableOrder(1);

    app(OrderPurger::class)->purge($order);

    expect(Sequence::next('order_number'))->toBe(1);
});

it('behält den Zähler, wenn danach schon weitere Bestellungen kamen', function (): void {
    $test = purgeableOrder(1);
    purgeableOrder(2);

    app(OrderPurger::class)->purge($test);

    expect(Sequence::next('order_number'))->toBe(3);
});

it('löscht nur Kundenkonten, die mit der Testbestellung entstanden sind', function (): void {
    $fresh = Customer::query()->create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'x']);
    $order = purgeableOrder(1);
    $order->update(['user_id' => $fresh->id]);

    $regular = Customer::query()->create(['name' => 'Stamm', 'email' => 'stamm@example.com', 'password' => 'x']);
    $regular->forceFill(['created_at' => now()->subMonth()])->save();
    $other = purgeableOrder(2);
    $other->update(['user_id' => $regular->id]);

    app(OrderPurger::class)->purge($order);
    app(OrderPurger::class)->purge($other);

    expect(Customer::query()->whereKey($fresh->id)->exists())->toBeFalse()
        ->and(Customer::query()->whereKey($regular->id)->exists())->toBeTrue();
});

it('behält Kunden mit weiteren Bestellungen', function (): void {
    $customer = Customer::query()->create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'x']);
    $test = purgeableOrder(1);
    $test->update(['user_id' => $customer->id]);
    purgeableOrder(2)->update(['user_id' => $customer->id]);

    app(OrderPurger::class)->purge($test);

    expect(Customer::query()->whereKey($customer->id)->exists())->toBeTrue();
});

it('gibt die Gutschein-Nutzung zurück', function (): void {
    $coupon = Coupon::factory()->create(['used_count' => 1]);
    $order = purgeableOrder(1);
    CouponUsage::query()->create(['coupon_id' => $coupon->id, 'order_id' => $order->id, 'email' => $order->email]);

    app(OrderPurger::class)->purge($order);

    expect($coupon->fresh()?->used_count)->toBe(0)
        ->and(CouponUsage::query()->count())->toBe(0);
});

it('bricht ab und lässt alles stehen, wenn ein Plugin scheitert', function (): void {
    Event::listen(OrderPurging::class, static fn () => throw new RuntimeException('Plugin kaputt'));
    $order = purgeableOrder(1);

    expect(fn () => app(OrderPurger::class)->purge($order))->toThrow(RuntimeException::class)
        ->and(Order::query()->whereKey($order->id)->exists())->toBeTrue();
});
