<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\CartItem;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\Customer;

beforeEach(function (): void {
    twoChannels();

    $this->mug = Product::factory()->create(['name' => ['de' => 'Tasse Anker'], 'slug' => ['de' => 'tasse-anker'], 'price' => 1000]);
    $this->shirt = Product::factory()->create(['name' => ['de' => 'Shirt Bogen'], 'slug' => ['de' => 'shirt-bogen'], 'price' => 2000]);
});

function channelCartToken(string $channel): string
{
    return (string) Cart::query()->where('channel', $channel)->latest('id')->value('token');
}

// @hlv channel_cart_isolated
it('führt je Kanal einen eigenen Warenkorb mit eigenem Cookie', function (): void {
    $this->post('/warenkorb', ['product_id' => $this->mug->id])->assertCookie('shop_cart');
    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->shirt->id])->assertCookie('shop_cart_b2b');

    expect(Cart::query()->orderBy('id')->pluck('channel')->all())->toBe(['b2c', 'b2b']);

    $this->withCookie('shop_cart', channelCartToken('b2c'))
        ->get('/b2b/shop/warenkorb')
        ->assertOk()
        ->assertDontSee('Tasse Anker');

    $this->withCookie('shop_cart_b2b', channelCartToken('b2b'))
        ->withCookie('shop_cart', channelCartToken('b2c'))
        ->get('/b2b/shop/warenkorb')
        ->assertOk()
        ->assertSee('Shirt Bogen')
        ->assertDontSee('Tasse Anker');
});

// @hlv channel_cart_isolated
it('ordnet beim Anmelden nur den Warenkorb des aktuellen Kanals dem Konto zu', function (): void {
    $customer = Customer::query()->create(['name' => 'Kundin', 'email' => 'kundin@example.test', 'password' => Hash::make('geheim-12345')]);

    $this->post('/warenkorb', ['product_id' => $this->mug->id]);
    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->shirt->id]);

    $this->withCookie('shop_cart_b2b', channelCartToken('b2b'))
        ->withCookie('shop_cart', channelCartToken('b2c'))
        ->post('/b2b/shop/mein-konto/anmelden', ['email' => 'kundin@example.test', 'password' => 'geheim-12345'])
        ->assertRedirect(route('b2b.shop.account'));

    expect(Cart::query()->where('channel', 'b2b')->value('user_id'))->toBe($customer->id)
        ->and(Cart::query()->where('channel', 'b2c')->value('user_id'))->toBeNull();
});

// @hlv channel_cart_isolated
it('findet für angemeldete Kunden nur den Warenkorb des Kanals', function (): void {
    $customer = Customer::query()->create(['name' => 'Kundin', 'email' => 'kundin@example.test', 'password' => Hash::make('geheim-12345')]);
    $cart = Cart::query()->create(['user_id' => $customer->id, 'channel' => 'b2c']);
    $cart->items()->create(['product_id' => $this->mug->id, 'quantity' => 1]);

    $this->actingAs($customer)->get('/b2b/shop/warenkorb')->assertOk()->assertDontSee('Tasse Anker');
    $this->actingAs($customer)->get('/warenkorb')->assertOk()->assertSee('Tasse Anker');
});

// @hlv channel_stored_on_records
it('speichert den Kanal an der Bestellung aus dem Checkout, nicht an direkt angelegten', function (): void {
    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->shirt->id]);

    $response = $this->withCookie('shop_cart_b2b', channelCartToken('b2b'))->post('/b2b/shop/kasse', [
        'email' => 'firma@example.test',
        ...guardFields(),
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'DE'],
        'payment_method' => 'bacs',
        'consents' => ['terms' => '1'],
    ]);

    $order = Order::query()->sole();

    $response->assertRedirect(route('b2b.shop.order.received', ['key' => $order->order_key]));

    expect($order->channel)->toBe('b2b')
        ->and(Order::factory()->create()->fresh()?->channel)->toBeNull();
});

// @hlv channel_stored_on_records
it('füllt bei der Migration alte Warenkörbe mit dem Standardkanal und lässt Bestellungen leer', function (): void {
    $migration = include __DIR__.'/../../database/migrations/2026_12_21_000100_add_channel_to_shop_carts_and_orders.php';
    $migration->down();

    DB::table('shop_carts')->insert(['token' => str_repeat('a', 40), 'created_at' => now(), 'updated_at' => now()]);
    $orderId = Order::factory()->create()->id;

    useChannels(['b2c' => [], 'b2b' => ['prefix' => 'b2b/shop']]);
    expect(app(ChannelRegistry::class)->default()->key)->toBe('b2c');

    $migration->up();

    expect(DB::table('shop_carts')->where('token', str_repeat('a', 40))->value('channel'))->toBe('b2c')
        ->and(DB::table('shop_orders')->where('id', $orderId)->value('channel'))->toBeNull();
});

// @hlv CART_ITEM_FOREIGN_CHANNEL
it('behandelt Positionen aus dem Warenkorb eines anderen Kanals wie unbekannte', function (): void {
    $this->post('/warenkorb', ['product_id' => $this->mug->id]);
    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->shirt->id]);

    /** @var CartItem $item */
    $item = CartItem::query()->whereHas('cart', static fn ($q) => $q->where('channel', 'b2b'))->sole();

    $this->withCookie('shop_cart', channelCartToken('b2c'))
        ->withCookie('shop_cart_b2b', channelCartToken('b2b'))
        ->delete('/warenkorb/'.$item->id)
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->withCookie('shop_cart', channelCartToken('b2c'))
        ->withCookie('shop_cart_b2b', channelCartToken('b2b'))
        ->patch('/warenkorb', ['quantities' => [$item->id => 5]])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(CartItem::query()->find($item->id)?->quantity)->toBe(1);
});
