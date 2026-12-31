<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShop\Cart\CartManager;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;

beforeEach(function (): void {
    $class = TaxClass::create(['name' => ['de' => 'Standard'], 'is_default' => true]);
    $class->rates()->create(['rate' => 1900, 'name' => ['de' => 'MwSt.']]);

    $this->parent = Category::factory()->create(['name' => ['de' => 'CMS Classic'], 'slug' => ['de' => 'cms-classic']]);
    $this->category = Category::factory()->create(['name' => ['de' => 'Zum Weihnachten'], 'slug' => ['de' => 'zum-weihnachten'], 'parent_id' => $this->parent->id]);

    $this->product = Product::factory()->create(['name' => ['de' => 'Demo_Snowflake'], 'slug' => ['de' => 'demo_snowflake'], 'price' => 2400]);
    $this->product->categories()->attach($this->category);
});

function cartToken(): string
{
    return (string) Cart::query()->latest('id')->value('token');
}

it('zeigt Katalog, Kategorie mit Unterkategorien und Produktseite unter den alten Pfaden', function (): void {
    Product::factory()->draft()->create(['name' => ['de' => 'Geheim']]);

    $this->get('/alle-produkte')->assertOk()->assertSee('Demo_Snowflake')->assertDontSee('Geheim');
    $this->get('/produkt-kategorie/cms-classic')->assertOk()->assertSee('Demo_Snowflake');
    $this->get('/produkt-kategorie/cms-classic/zum-weihnachten')->assertOk()->assertSee('Zum Weihnachten');
    $this->get('/produkt/demo_snowflake')->assertOk()->assertSee('24,00 €')->assertSee('inkl. 19 % MwSt.');
    $this->get('/produkt/gibt-es-nicht')->assertNotFound();
});

it('leitet einen falschen Kategoriepfad auf den richtigen um', function (): void {
    $this->get('/produkt-kategorie/zum-weihnachten')
        ->assertRedirect('/produkt-kategorie/cms-classic/zum-weihnachten')
        ->assertStatus(301);
});

it('legt Produkte in den Warenkorb und verhindert Doppelte bei Einzelkauf', function (): void {
    $this->post('/warenkorb', ['product_id' => $this->product->id])
        ->assertRedirect('/warenkorb')
        ->assertSessionHas('success', '„Demo_Snowflake“ wurde in den Warenkorb gelegt.');

    $token = cartToken();

    $this->withCookie(CartManager::cookieName(), $token)
        ->post('/warenkorb', ['product_id' => $this->product->id])
        ->assertSessionHas('error', '„Demo_Snowflake“ liegt bereits im Warenkorb.');

    $this->withCookie(CartManager::cookieName(), $token)
        ->get('/warenkorb')
        ->assertOk()
        ->assertSee('Demo_Snowflake')
        ->assertSee('24,00 €');
});

it('löst Gutscheine im Warenkorb ein und meldet ungültige', function (): void {
    Coupon::factory()->create(['code' => 'winter', 'amount' => 1000]);
    $this->post('/warenkorb', ['product_id' => $this->product->id]);
    $token = cartToken();

    $this->withCookie(CartManager::cookieName(), $token)
        ->post('/warenkorb/gutschein', ['code' => 'falsch'])
        ->assertSessionHasErrors(['code' => 'Diesen Gutscheincode gibt es nicht.']);

    $this->withCookie(CartManager::cookieName(), $token)
        ->post('/warenkorb/gutschein', ['code' => 'WINTER'])
        ->assertSessionHasNoErrors();

    $this->withCookie(CartManager::cookieName(), $token)
        ->get('/warenkorb')
        ->assertSee('WINTER')
        ->assertSee('21,60 €');
});

it('führt durch die Kasse bis zur Bestätigung mit Bankverbindung', function (): void {
    config(['moonshine-shop.payments.bacs.iban' => 'DE02 1203 0000 0000 2020 51', 'moonshine-shop.payments.bacs.account_holder' => 'Demo-Shop']);

    $this->post('/warenkorb', ['product_id' => $this->product->id]);
    $token = cartToken();

    $this->withCookie(CartManager::cookieName(), $token)->get('/kasse')
        ->assertOk()
        ->assertSee('Überweisung (Vorkasse)');

    $this->withCookie(CartManager::cookieName(), $token)
        ->post('/kasse', ['email' => 'kunde@example.test', 'payment_method' => 'bacs', ...guardFields()])
        ->assertSessionHasErrors(['billing.first_name', 'consents.terms']);

    $response = $this->withCookie(CartManager::cookieName(), $token)->post('/kasse', [
        'email' => 'kunde@example.test',
        ...guardFields(),
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'DE'],
        'payment_method' => 'bacs',
        'consents' => ['terms' => '1'],
    ]);

    $order = Order::query()->sole();

    $response->assertRedirect(route('shop.order.received', ['key' => $order->order_key]));

    expect($order->status)->toBe(OrderStatus::OnHold)
        ->and($order->total)->toBe(2400)
        ->and(Cart::query()->count())->toBe(0);

    $this->get(route('shop.order.received', ['key' => $order->order_key]))
        ->assertOk()
        ->assertSee($order->number)
        ->assertSee('DE02 1203 0000 0000 2020 51');

    $this->get(route('shop.order.received', ['key' => 'falsch']))->assertNotFound();
});

it('leitet von der Kasse zum Warenkorb, wenn er leer ist', function (): void {
    $this->get('/kasse')->assertRedirect('/warenkorb');
});

it('speichert die erteilten Einwilligungen mit Wortlaut an der Bestellung', function (): void {
    $this->post('/warenkorb', ['product_id' => $this->product->id]);

    $this->withCookie(CartManager::cookieName(), cartToken())->post('/kasse', [
        'email' => 'kunde@example.test',
        ...guardFields(),
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'DE'],
        'payment_method' => 'bacs',
        'consents' => ['terms' => '1'],
    ]);

    $consents = Order::query()->sole()->consents;

    expect($consents)->toHaveCount(1)
        ->and($consents[0]['key'])->toBe('terms')
        ->and($consents[0]['text'])->toBe('Ich habe die AGB und die Widerrufsbelehrung gelesen und akzeptiere sie.')
        ->and($consents[0]['accepted_at'])->not->toBeEmpty();
});
