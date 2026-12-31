<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutBillingExtension;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductPriceResolver;
use SchilinskiAlexander\MoonShineShop\Contracts\TaxExemption;
use SchilinskiAlexander\MoonShineShop\Enums\DiscountRuleType;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Mail\OrderMail;
use SchilinskiAlexander\MoonShineShop\Mail\ShopMailType;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\DiscountRule;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\Tag;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentGatewayRegistry;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\Customer;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakeChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakeCheckoutAwareGateway;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakeCheckoutBillingExtension;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakeGateway;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakePriceResolver;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakeTaxExemption;

beforeEach(function (): void {
    FakeChannelCatalog::$hidden = [];
    FakePriceResolver::$prices = [];

    $class = TaxClass::create(['name' => ['de' => 'Standard'], 'is_default' => true]);
    $class->rates()->create(['rate' => 1900, 'name' => ['de' => 'MwSt.']]);

    $this->category = Category::factory()->create(['name' => ['de' => 'Tassen'], 'slug' => ['de' => 'tassen']]);
    $this->tag = Tag::query()->create(['name' => ['de' => 'Winter'], 'slug' => ['de' => 'winter']]);

    $this->anchor = Product::factory()->create(['name' => ['de' => 'Tasse Anker'], 'slug' => ['de' => 'tasse-anker'], 'price' => 1000, 'sold_individually' => false]);
    $this->wave = Product::factory()->create(['name' => ['de' => 'Tasse Welle'], 'slug' => ['de' => 'tasse-welle'], 'price' => 1500, 'sold_individually' => false]);

    foreach ([$this->anchor, $this->wave] as $product) {
        $product->categories()->attach($this->category);
        $product->tags()->attach($this->tag);
    }
});

/**
 * Legt ein Produkt im Kanal in den Warenkorb und schickt die Kasse ab.
 *
 * @param  array<string, mixed>  $extra
 */
function channelCheckout(string $prefix, Product $product, int $quantity = 1, array $extra = []): TestResponse
{
    $test = test();
    $test->post($prefix.'/warenkorb', ['product_id' => $product->id, 'quantity' => $quantity]);

    $channel = $prefix === '' ? 'b2c' : 'b2b';
    $cookie = $channel === 'b2c' ? 'shop_cart' : 'shop_cart_b2b';
    $token = (string) Cart::query()->where('channel', $channel)->latest('id')->value('token');

    return $test->withCookie($cookie, $token)->post($prefix.'/kasse', [
        'email' => 'firma@example.test',
        ...guardFields(),
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'DE', ...($extra['billing'] ?? [])],
        'payment_method' => $extra['payment_method'] ?? 'bacs',
        'consents' => ['terms' => '1'],
    ]);
}

function runningRule(array $attributes = []): DiscountRule
{
    return DiscountRule::query()->create([
        'name' => 'Aktion',
        'type' => DiscountRuleType::AllPercent,
        'amount' => 1000,
        'is_active' => true,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDay(),
        'banner_text' => 'Aktion: 10 % auf alles',
        ...$attributes,
    ]);
}

// @hlv commerce_catalog_scoped
it('zeigt im Kanal nur die Produkte, die der Katalog-Vertrag zulässt', function (): void {
    $this->wave->upsells()->attach($this->anchor);

    // Standard-Bindung: alles sichtbar.
    twoChannels();
    $this->get('/b2b/shop/alle-produkte')->assertOk()->assertSee('Tasse Anker');

    app()->bind(ChannelCatalog::class, FakeChannelCatalog::class);
    FakeChannelCatalog::$hidden = ['b2b' => [$this->anchor->id]];

    $this->get('/b2b/shop/alle-produkte')->assertOk()->assertSee('Tasse Welle')->assertDontSee('Tasse Anker');
    $this->get('/b2b/shop/produkt-kategorie/tassen')->assertOk()->assertSee('Tasse Welle')->assertDontSee('Tasse Anker');
    $this->get('/b2b/shop/produkt-schlagwort/winter')->assertOk()->assertSee('Tasse Welle')->assertDontSee('Tasse Anker');
    $this->get('/b2b/shop/produkt/tasse-welle')->assertOk()->assertDontSee('Tasse Anker');

    $this->get('/alle-produkte')->assertOk()->assertSee('Tasse Anker');
    $this->get('/produkt/tasse-welle')->assertOk()->assertSee('Tasse Anker');
});

// @hlv PRODUCT_NOT_IN_CHANNEL
it('antwortet mit 404 auf Produktseite und Warenkorb für Produkte außerhalb des Kanals', function (): void {
    app()->bind(ChannelCatalog::class, FakeChannelCatalog::class);
    FakeChannelCatalog::$hidden = ['b2b' => [$this->anchor->id]];
    twoChannels();

    $this->get('/b2b/shop/produkt/tasse-anker')->assertNotFound();
    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->anchor->id])->assertNotFound();

    expect(Cart::query()->where('channel', 'b2b')->withCount('items')->first()?->items_count ?? 0)->toBe(0);
});

// @hlv CART_LINE_REMOVED_UNAVAILABLE
it('entfernt Positionen, die im Kanal nicht mehr verfügbar sind, mit Hinweis', function (): void {
    app()->bind(ChannelCatalog::class, FakeChannelCatalog::class);
    twoChannels();

    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->anchor->id]);
    $token = (string) Cart::query()->where('channel', 'b2b')->value('token');
    $this->withCookie('shop_cart_b2b', $token)->post('/b2b/shop/warenkorb', ['product_id' => $this->wave->id]);

    FakeChannelCatalog::$hidden = ['b2b' => [$this->anchor->id]];

    $this->withCookie('shop_cart_b2b', $token)->get('/b2b/shop/warenkorb')
        ->assertOk()
        ->assertSee('Tasse Welle')
        ->assertSee(__('moonshine-shop::shop.cart.products_removed', ['names' => 'Tasse Anker']));

    expect(Cart::query()->where('channel', 'b2b')->sole()->items()->pluck('product_id')->all())->toBe([$this->wave->id]);
});

// @hlv commerce_price_resolved
it('nimmt Preise in Anzeige, Warenkorb und Bestellung aus dem Preis-Vertrag', function (): void {
    app()->bind(ProductPriceResolver::class, FakePriceResolver::class);
    FakePriceResolver::$prices = ['b2b' => [$this->anchor->id => 990]];
    twoChannels();

    $this->get('/b2b/shop/alle-produkte')->assertSee('9,90 €')->assertDontSee('10,00 €');
    $this->get('/b2b/shop/produkt/tasse-anker')->assertSee('9,90 €');
    $this->get('/produkt/tasse-anker')->assertSee('10,00 €');

    channelCheckout('/b2b/shop', $this->anchor)->assertRedirect();

    $order = Order::query()->sole();

    expect($order->items()->sole()->unit_price)->toBe(990)
        ->and($order->total)->toBe(990);
});

// @hlv commerce_tax_mode
it('rechnet im Netto-Kanal die Steuer auf und im Brutto-Kanal heraus', function (): void {
    twoChannels(['prices_include_tax' => false]);

    channelCheckout('/b2b/shop', $this->anchor, 2)->assertRedirect();
    $net = Order::query()->where('channel', 'b2b')->sole();

    expect($net->subtotal)->toBe(2000)
        ->and($net->tax_total)->toBe(380)
        ->and($net->total)->toBe(2380)
        ->and($net->prices_include_tax)->toBeFalse()
        ->and($net->items()->sole()->tax_amount)->toBe(380);

    channelCheckout('', $this->anchor, 2)->assertRedirect();
    $gross = Order::query()->where('channel', 'b2c')->sole();

    expect($gross->total)->toBe(2000)
        ->and($gross->tax_total)->toBe(319)
        ->and($gross->prices_include_tax)->toBeTrue();
});

// @hlv commerce_tax_mode
it('berechnet als Kleinunternehmer in allen Kanälen keine Steuer', function (): void {
    config(['moonshine-shop.tax.small_business' => true]);
    twoChannels(['prices_include_tax' => false]);

    channelCheckout('/b2b/shop', $this->anchor, 2)->assertRedirect();
    channelCheckout('', $this->anchor, 2)->assertRedirect();

    expect(Order::query()->pluck('tax_total')->all())->toBe([0, 0])
        ->and(Order::query()->pluck('total')->all())->toBe([2000, 2000]);
});

// @hlv commerce_tax_mode
it('zeigt Kleinunternehmern in Bestellung und Mail nur den § 19-Hinweis, ohne MwSt.-Zeile', function (): void {
    Mail::fake();
    config(['moonshine-shop.tax.small_business' => true]);
    twoChannels(['prices_include_tax' => false]);

    channelCheckout('/b2b/shop', $this->anchor, 2)->assertRedirect();
    channelCheckout('', $this->anchor, 2)->assertRedirect();

    $note = __('moonshine-shop::shop.tax.small_business');

    foreach (Order::query()->get() as $order) {
        expect($order->tax_exemption)->toBe('small_business');

        $prefix = $order->channel === 'b2b' ? '/b2b/shop' : '';
        $page = (string) $this->get($prefix.'/kasse/bestellung-erhalten/'.$order->order_key)->assertOk()->getContent();
        $mail = (new OrderMail($order, ShopMailType::Confirmation))->render();

        foreach ([$page, $mail] as $html) {
            expect($html)->toContain(e($note))
                ->not->toContain(e(__('moonshine-shop::mail.tax_excluded')))
                ->not->toContain(e(__('moonshine-shop::mail.tax_included')));
        }
    }
});

// @hlv commerce_tax_exemption
it('setzt bei einer Steuerbefreiung alle Sätze auf 0 und zeigt den Hinweis', function (): void {
    Mail::fake();
    app()->bind(TaxExemption::class, FakeTaxExemption::class);
    twoChannels(['prices_include_tax' => false]);

    channelCheckout('/b2b/shop', $this->anchor, 2, ['billing' => ['company' => 'Firma GmbH']])->assertRedirect();
    expect(Order::query()->sole()->tax_exemption)->toBeNull();
    Order::query()->delete();

    app()->bind(CheckoutBillingExtension::class.'.test', FakeCheckoutBillingExtension::class);
    app()->tag([CheckoutBillingExtension::class.'.test'], CheckoutBillingExtension::TAG);
    View::addNamespace('fixtures', __DIR__.'/../Fixtures/views');

    channelCheckout('/b2b/shop', $this->anchor, 2, ['billing' => ['reference' => 'PO-7']])->assertRedirect();
    $order = Order::query()->sole();

    expect($order->tax_exemption)->toBe('reverse_charge')
        ->and($order->tax_total)->toBe(0)
        ->and($order->total)->toBe(2000)
        ->and($order->items()->sole()->tax_rate)->toBe(0);

    $note = __('moonshine-shop::shop.tax_exemption.reverse_charge');

    $this->get('/b2b/shop/kasse/bestellung-erhalten/'.$order->order_key)->assertOk()->assertSee($note);
    expect((new OrderMail($order, ShopMailType::Confirmation))->render())->toContain($note);
});

// @hlv commerce_price_labels
it('zeigt je Kanal den passenden Steuerhinweis', function (string $locale, string $gross, string $net, string $smallBusiness): void {
    app()->setLocale($locale);
    config(['app.locale' => $locale]);
    twoChannels(['prices_include_tax' => false]);

    $this->get('/produkt/tasse-anker')->assertSee($gross);
    $this->get('/b2b/shop/produkt/tasse-anker')->assertSee($net)->assertDontSee($gross);

    config(['moonshine-shop.tax.small_business' => true]);

    $this->get('/produkt/tasse-anker')->assertSee($smallBusiness)->assertDontSee($gross);
    $this->get('/b2b/shop/produkt/tasse-anker')->assertSee($smallBusiness)->assertDontSee($net);
})->with([
    'deutsch' => ['de', 'inkl. 19 % MwSt.', 'zzgl. 19 % MwSt.', '§ 19 UStG'],
    'englisch' => ['en', 'incl. 19 % VAT', 'plus 19 % VAT', '§ 19 UStG'],
]);

// @hlv commerce_promotions_switch
it('schaltet Angebote, Aktionen und Gutscheine im Kanal ab', function (): void {
    $this->anchor->update(['sale_price' => 800]);
    runningRule();
    runningRule(['type' => DiscountRuleType::CategoryPercent, 'amount' => 2000, 'conditions' => ['category_ids' => [$this->category->id]], 'banner_text' => null]);
    Coupon::factory()->create(['code' => 'rabatt', 'amount' => 1000]);
    twoChannels(['promotions' => false]);

    $this->get('/b2b/shop/produkt/tasse-anker')->assertOk()->assertSee('10,00 €')->assertDontSee('<del', false)->assertDontSee('Aktion: 10 % auf alles');
    $this->get('/produkt/tasse-anker')->assertOk()->assertSee('<del', false);

    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->anchor->id]);
    $token = (string) Cart::query()->where('channel', 'b2b')->value('token');
    Cart::query()->where('channel', 'b2b')->update(['coupon_codes' => json_encode(['rabatt'])]);

    $this->withCookie('shop_cart_b2b', $token)->get('/b2b/shop/warenkorb')
        ->assertOk()
        ->assertSee('10,00 €')
        ->assertDontSee('name="code"', false);

    $this->withCookie('shop_cart_b2b', $token)->post('/b2b/shop/warenkorb/gutschein', ['code' => 'rabatt'])->assertNotFound();

    channelCheckout('/b2b/shop', $this->wave)->assertRedirect();
    $order = Order::query()->sole();

    expect($order->discount_total)->toBe(0)
        ->and($order->total)->toBe(2500);

    $this->post('/warenkorb', ['product_id' => $this->anchor->id]);
    $this->withCookie('shop_cart', (string) Cart::query()->where('channel', 'b2c')->value('token'))
        ->get('/warenkorb')->assertOk()->assertSee('name="code"', false);
});

// @hlv commerce_payment_methods
it('bietet nur die Zahlarten des Kanals an', function (): void {
    app(PaymentGatewayRegistry::class)->register(new FakeGateway);
    useChannels(['b2c' => ['payment_methods' => ['bacs']], 'b2b' => ['prefix' => 'b2b/shop', 'route_name' => 'b2b.shop']]);

    $this->post('/warenkorb', ['product_id' => $this->anchor->id]);
    $this->withCookie('shop_cart', (string) Cart::query()->where('channel', 'b2c')->value('token'))
        ->get('/kasse')->assertOk()->assertSee('value="bacs"', false)->assertDontSee('value="test"', false);

    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->anchor->id]);
    $this->withCookie('shop_cart_b2b', (string) Cart::query()->where('channel', 'b2b')->value('token'))
        ->get('/b2b/shop/kasse')->assertOk()->assertSee('value="bacs"', false)->assertSee('value="test"', false);

    $order = Order::factory()->create(['channel' => 'b2c']);
    expect(array_keys(app(PaymentGatewayRegistry::class)->availableFor($order)))->toBe(['bacs']);
});

// @hlv PAYMENT_METHOD_NOT_IN_CHANNEL
it('lehnt eine Zahlart außerhalb des Kanals ab', function (): void {
    app(PaymentGatewayRegistry::class)->register(new FakeGateway);
    useChannels(['b2c' => ['payment_methods' => ['bacs']], 'b2b' => ['prefix' => 'b2b/shop', 'route_name' => 'b2b.shop']]);

    $this->post('/warenkorb', ['product_id' => $this->anchor->id]);

    $this->withCredentials()->withCookie('shop_cart', (string) Cart::query()->value('token'))->postJson('/kasse', [
        'email' => 'kunde@example.test',
        ...guardFields(),
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'DE'],
        'payment_method' => 'test',
        'consents' => ['terms' => '1'],
    ])->assertStatus(422)->assertJsonValidationErrors('payment_method');

    expect(Order::query()->count())->toBe(0);
});

// @hlv commerce_checkout_billing_extension
it('ergänzt die Kasse um Felder, Regeln und serverseitige Rechnungsdaten', function (): void {
    View::addNamespace('fixtures', __DIR__.'/../Fixtures/views');
    app()->bind(CheckoutBillingExtension::class.'.test', FakeCheckoutBillingExtension::class);
    app()->tag([CheckoutBillingExtension::class.'.test'], CheckoutBillingExtension::TAG);
    twoChannels();

    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->anchor->id]);
    $this->withCookie('shop_cart_b2b', (string) Cart::query()->where('channel', 'b2b')->value('token'))
        ->get('/b2b/shop/kasse')->assertOk()->assertSee('data-test="billing-extension"', false);

    channelCheckout('/b2b/shop', $this->anchor)->assertSessionHasErrors('billing.reference');
    expect(Order::query()->count())->toBe(0);

    channelCheckout('/b2b/shop', $this->anchor, 1, ['billing' => ['reference' => 'PO-7', 'vat_id' => 'GEFAELSCHT']])->assertRedirect();

    expect(Order::query()->sole()->billing)->toMatchArray(['reference' => 'PO-7', 'vat_id' => 'DE123456789']);

    // b2c: weder Partial noch Pflichtfeld.
    $this->post('/warenkorb', ['product_id' => $this->anchor->id]);
    $this->withCookie('shop_cart', (string) Cart::query()->where('channel', 'b2c')->value('token'))
        ->get('/kasse')->assertOk()->assertDontSee('data-test="billing-extension"', false);
});

// @hlv commerce_mail_channel_filter
it('verschickt mit only_channel_orders keine Mails für Bestellungen ohne Kanal', function (): void {
    Mail::fake();

    Order::factory()->create(['channel' => null])->transitionTo(OrderStatus::Processing);
    Mail::assertQueued(OrderMail::class);

    Mail::fake();
    config(['moonshine-shop.mail.only_channel_orders' => true]);

    Order::factory()->create(['channel' => null])->transitionTo(OrderStatus::Processing);
    Mail::assertNothingQueued();

    Order::factory()->create(['channel' => 'default'])->transitionTo(OrderStatus::Processing);
    Mail::assertQueued(OrderMail::class);

    Mail::fake();
    config(['moonshine-shop.mail.enabled' => false]);

    Order::factory()->create(['channel' => 'default'])->transitionTo(OrderStatus::Processing);
    Mail::assertNothingQueued();
});

// @hlv commerce_order_number_prefix
it('vergibt Bestellnummern aus einer Folge mit Präfix je Kanal', function (): void {
    config(['moonshine-shop.order_number.start' => 101, 'moonshine-shop.order_number.prefix' => '']);
    twoChannels(['order_number_prefix' => 'B2B-']);

    channelCheckout('/b2b/shop', $this->anchor)->assertRedirect();
    channelCheckout('', $this->anchor)->assertRedirect();

    expect(Order::query()->orderBy('id')->pluck('number')->all())->toBe(['B2B-101', '102']);
});

// @hlv commerce_payment_methods
it('bietet Zahlarten mit Kassenprüfung nur passenden Kunden an', function (): void {
    app(PaymentGatewayRegistry::class)->register(new FakeCheckoutAwareGateway);

    $this->post('/warenkorb', ['product_id' => $this->anchor->id]);
    $token = (string) Cart::query()->value('token');

    $this->withCookie('shop_cart', $token)->get('/kasse')
        ->assertOk()->assertSee('value="bacs"', false)->assertDontSee('value="members"', false);

    $this->withCredentials()->withCookie('shop_cart', $token)->postJson('/kasse', [
        'email' => 'kunde@example.test',
        ...guardFields(),
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'DE'],
        'payment_method' => 'members',
        'consents' => ['terms' => '1'],
    ])->assertStatus(422)->assertJsonValidationErrors('payment_method');

    expect(Order::query()->count())->toBe(0);

    $this->actingAs(Customer::query()->forceCreate(['name' => 'Max', 'email' => 'max@example.test', 'password' => 'x']))
        ->withCookie('shop_cart', $token)->get('/kasse')
        ->assertOk()->assertSee('value="members"', false);
});
