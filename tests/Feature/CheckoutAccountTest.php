<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use SchilinskiAlexander\MoonShineShop\Cart\CartManager;
use SchilinskiAlexander\MoonShineShop\Contracts\RegistrationEmailCheck;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\Customer;

beforeEach(function (): void {
    config(['moonshine-shop.account_required' => true, 'moonshine-shop.single_quantity' => true]);

    $class = TaxClass::create(['name' => ['de' => 'Standard'], 'is_default' => true]);
    $class->rates()->create(['rate' => 1900, 'name' => ['de' => 'MwSt.']]);

    $this->product = Product::factory()->create(['name' => ['de' => 'Banner-Set Demo_Test'], 'slug' => ['de' => 'banner-set-demo-test'], 'price' => 1200, 'sold_individually' => false]);

    $this->post('/warenkorb', ['product_id' => $this->product->id, 'quantity' => 3]);
    $this->token = (string) Cart::query()->latest('id')->value('token');

    $this->checkout = [
        'email' => 'Neu@Example.test',
        ...guardFields(),
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'DE'],
        'payment_method' => 'bacs',
        'consents' => ['terms' => '1'],
    ];
});

it('verlangt in der Kasse ein Kundenkonto und legt es mit der Bestellung an', function (): void {
    $this->withCookie(CartManager::cookieName(), $this->token)->get('/kasse')
        ->assertOk()
        ->assertSee('name="password"', false)
        ->assertSessionHas('url.intended', route('shop.checkout'));

    $this->withCookie(CartManager::cookieName(), $this->token)->post('/kasse', $this->checkout)
        ->assertSessionHasErrors('password');

    expect(Order::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0);

    $this->withCookie(CartManager::cookieName(), $this->token)
        ->post('/kasse', [...$this->checkout, 'password' => 'geheim-und-lang-2026'])
        ->assertRedirect();

    $customer = Customer::query()->sole();
    $order = Order::query()->sole();

    expect($customer->email)->toBe('neu@example.test')
        ->and($customer->name)->toBe('Max Muster')
        ->and(Hash::check('geheim-und-lang-2026', $customer->password))->toBeTrue()
        ->and($order->user_id)->toBe($customer->id)
        ->and($order->items()->sole()->quantity)->toBe(1);

    $this->assertAuthenticatedAs($customer);
});

it('schickt bestehende Kunden zur Anmeldung statt ein zweites Konto anzulegen', function (): void {
    Customer::query()->forceCreate(['name' => 'Max', 'email' => 'neu@example.test', 'password' => Hash::make('x')]);

    $this->withCookie(CartManager::cookieName(), $this->token)
        ->post('/kasse', [...$this->checkout, 'email' => 'neu@example.test', 'password' => 'geheim-und-lang-2026'])
        ->assertSessionHasErrors(['email' => __('moonshine-shop::shop.checkout.account_exists')]);

    expect(Order::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(1);
});

it('braucht für angemeldete Kunden kein Passwort', function (): void {
    $customer = Customer::query()->forceCreate(['name' => 'Max', 'email' => 'max@example.test', 'password' => Hash::make('x')]);

    $this->actingAs($customer)->post('/warenkorb', ['product_id' => $this->product->id]);

    $this->actingAs($customer)->post('/kasse', [...$this->checkout, 'email' => 'max@example.test'])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Order::query()->sole()->user_id)->toBe($customer->id);
});

it('lehnt Bestellungen von Bots ohne Browser ab', function (array $override): void {
    $this->withCookie(CartManager::cookieName(), $this->token)
        ->post('/kasse', [...$this->checkout, 'password' => 'geheim-und-lang-2026', ...$override])
        ->assertSessionHasErrors('email');

    expect(Order::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0);
})->with([
    'Honeypot ausgefüllt' => [[RegistrationGuard::HONEYPOT_FIELD => 'https://spam.example']],
    'ohne Zeitstempel' => [[RegistrationGuard::TIMESTAMP_FIELD => '']],
    'ohne JavaScript' => [[RegistrationGuard::JS_FIELD => '']],
]);

it('zeigt Gästen in der Kasse den Bot-Schutz, angemeldeten Kunden nicht', function (): void {
    $this->withCookie(CartManager::cookieName(), $this->token)->get('/kasse')
        ->assertSee('name="'.RegistrationGuard::JS_FIELD.'"', false);

    $customer = Customer::query()->forceCreate(['name' => 'Max', 'email' => 'max@example.test', 'password' => Hash::make('x')]);
    $this->actingAs($customer)->post('/warenkorb', ['product_id' => $this->product->id]);

    $this->actingAs($customer)->get('/kasse')
        ->assertOk()
        ->assertDontSee('name="'.RegistrationGuard::JS_FIELD.'"', false);
});

it('lehnt in der Kasse Wegwerf-Adressen ab und zählt neue Konten zur Begrenzung je IP', function (): void {
    app()->bind(RegistrationEmailCheck::class, static fn (): RegistrationEmailCheck => new class implements RegistrationEmailCheck
    {
        public function reason(string $email): ?string
        {
            return str_ends_with($email, '@wegwerf.test') ? 'Wegwerf-Postfach' : null;
        }
    });

    $this->withCookie(CartManager::cookieName(), $this->token)
        ->post('/kasse', [...$this->checkout, 'email' => 'bot@wegwerf.test', 'password' => 'geheim-und-lang-2026'])
        ->assertSessionHasErrors(['email' => __('moonshine-shop::account.guard.email')]);

    expect(Order::query()->count())->toBe(0);

    config(['moonshine-shop.registration_guard.per_ip_per_day' => 1]);

    $this->withCookie(CartManager::cookieName(), $this->token)
        ->post('/kasse', [...$this->checkout, 'password' => 'geheim-und-lang-2026'])
        ->assertSessionHasNoErrors();

    auth()->logout();
    $this->post('/warenkorb', ['product_id' => $this->product->id]);

    $this->withCookie(CartManager::cookieName(), (string) Cart::query()->latest('id')->value('token'))
        ->post('/kasse', [...$this->checkout, 'email' => 'zweiter@example.test', 'password' => 'geheim-und-lang-2026'])
        ->assertSessionHasErrors(['email' => __('moonshine-shop::account.guard.rate_limit')]);

    expect(Customer::query()->count())->toBe(1);
});
