<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductConfigurator;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductOptionsMeta;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductOptionsProvider;
use SchilinskiAlexander\MoonShineShop\Events\CartItemConvertedToOrderItem;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakeConfigurator;

beforeEach(function (): void {
    $class = TaxClass::create(['name' => ['de' => 'Standard'], 'is_default' => true]);
    $class->rates()->create(['rate' => 1900, 'name' => ['de' => 'MwSt.']]);

    twoChannels();
    app()->tag([FakeConfigurator::class], ProductConfigurator::TAG);

    $this->band = Product::factory()->create([
        'name' => ['de' => 'Stoffarmband'],
        'slug' => ['de' => 'stoffarmband'],
        'sku' => 'CFG-1',
        'price' => 120,
        'sold_individually' => false,
    ]);
    $this->mug = Product::factory()->create(['name' => ['de' => 'Tasse'], 'slug' => ['de' => 'tasse'], 'price' => 1000]);
});

function configuratorCart(): ?Cart
{
    return Cart::query()->latest('id')->first();
}

// @hlv configurator_takes_over
it('ersetzt das Bestellformular auf zuständigen Produkten', function (): void {
    $this->get('/produkt/stoffarmband')
        ->assertOk()
        ->assertSee('data-fake-configurator', false)
        ->assertSeeText('Konfigurator für Stoffarmband (ab 1)')
        ->assertDontSee('name="product_id"', false);

    $this->get('/produkt/tasse')
        ->assertOk()
        ->assertDontSee('data-fake-configurator', false)
        ->assertSee('name="product_id"', false);
});

// @hlv CONFIGURATION_REQUIRED
it('lehnt das Hinzufügen ohne Konfiguration ab', function (): void {
    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 2])
        ->assertSessionHasErrors('design');

    expect(configuratorCart()?->items()->count() ?? 0)->toBe(0);
});

// @hlv configurator_validates_add
it('übernimmt Optionen und verborgene Daten der Konfiguration', function (): void {
    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 2, 'design' => 'abc'])
        ->assertSessionHas('success');

    $item = configuratorCart()?->items()->sole();

    expect($item->quantity)->toBe(2)
        ->and($item->options)->toBe(['Gestaltung' => 'gespeichert'])
        ->and($item->meta)->toBe(['design' => 'abc']);
});

// @hlv configurator_meta_hidden
it('zeigt verborgene Daten nicht an und trennt Positionen nach Konfiguration', function (): void {
    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 1, 'design' => 'geheim-1']);
    $token = (string) configuratorCart()?->token;
    $this->withCookie('shop_cart', $token)->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 1, 'design' => 'geheim-2']);

    expect(configuratorCart()?->items()->count())->toBe(2);

    $this->withCookie('shop_cart', $token)->get('/warenkorb')
        ->assertOk()
        ->assertSeeText('gespeichert')
        ->assertDontSee('geheim-1')
        ->assertDontSee('geheim-2');
});

// @hlv configurator_meta_to_order
it('trägt verborgene Daten in die Bestellung und meldet die Übernahme', function (): void {
    Event::fake([CartItemConvertedToOrderItem::class]);

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 3, 'design' => 'abc']);
    $cartItem = configuratorCart()?->items()->sole();

    $this->withCookie('shop_cart', (string) configuratorCart()?->token)->post('/kasse', [
        'email' => 'kunde@example.test',
        ...guardFields(),
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'DE'],
        'payment_method' => 'bacs',
        'consents' => ['terms' => '1'],
    ])->assertRedirect();

    $orderItem = Order::query()->sole()->items()->sole();

    expect($orderItem->meta)->toBe(['design' => 'abc']);

    Event::assertDispatched(CartItemConvertedToOrderItem::class, static fn (CartItemConvertedToOrderItem $event): bool => $event->cartItem->id === $cartItem->id && $event->orderItem->id === $orderItem->id);
});

// @hlv configurator_channel_scoped
it('übernimmt nur in zuständigen Kanälen', function (): void {
    $this->get('/b2b/shop/produkt/stoffarmband')
        ->assertOk()
        ->assertDontSee('data-fake-configurator', false)
        ->assertSee('name="product_id"', false);

    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->band->id, 'quantity' => 1])->assertSessionHas('success');
});

// @hlv configurator_validates_add
it('legt verborgene Daten des Optionsanbieters in die Position', function (): void {
    app()->instance(ProductOptionsProvider::class, new class implements ProductOptionsMeta, ProductOptionsProvider
    {
        public function fieldsFor(Product $product): array
        {
            return [];
        }

        public function validate(Product $product, array $input): array
        {
            return ['Gravur' => (string) ($input['f1'] ?? '')];
        }

        public function meta(Product $product, Channel $channel, array $input): array
        {
            return ['surcharges' => [$channel->key.':'.$input['f1']]];
        }
    });

    $this->post('/warenkorb', ['product_id' => $this->mug->id, 'quantity' => 1, 'options' => ['f1' => 'Anna']])
        ->assertSessionHas('success');

    $item = configuratorCart()?->items()->sole();

    expect($item->options)->toBe(['Gravur' => 'Anna'])
        ->and($item->meta)->toBe(['surcharges' => ['b2c:Anna']]);
});

// @hlv configurator_meta_hidden
it('gibt Positionsdaten an Erweiterungen je Position weiter, nicht an die Kundenansicht', function (): void {
    View::addNamespace('fixtures', __DIR__.'/../Fixtures/views');
    config(['moonshine-shop.line_item_partials' => ['fixtures::line-extra']]);

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 2, 'design' => 'abc'])->assertSessionHas('success');

    $this->withCookie('shop_cart', (string) configuratorCart()?->token)
        ->get('/warenkorb')
        ->assertOk()
        ->assertSee('data-test="line-extra">cart|'.$this->band->id.'|{&quot;design&quot;:&quot;abc&quot;}', false);
});

it('bindet Warenkorb-Aktionen von Erweiterungen unter „Zur Kasse“ ein', function (): void {
    View::addNamespace('fixtures', __DIR__.'/../Fixtures/views');
    config(['moonshine-shop.cart_action_partials' => ['fixtures::cart-action']]);

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 2, 'design' => 'abc'])->assertSessionHas('success');

    $this->withCookie('shop_cart', (string) configuratorCart()?->token)
        ->get('/warenkorb')
        ->assertOk()
        ->assertSee('data-test="cart-action">2<', false);
});
