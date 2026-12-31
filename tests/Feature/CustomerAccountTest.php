<?php

declare(strict_types=1);

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use SchilinskiAlexander\MoonShineShop\Cart\CartManager;
use SchilinskiAlexander\MoonShineShop\Contracts\RegistrationEmailCheck;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Support\CustomerBilling;
use SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\Customer as User;

function customer(string $password = 'richtig-geheim-1', ?string $hash = null): User
{
    return User::query()->forceCreate([
        'name' => 'Max Muster',
        'email' => 'max@example.test',
        'password' => $hash ?? Hash::make($password),
    ]);
}

/**
 * Hash wie von WordPress ab 6.8 erzeugt.
 */
function wordPressBcrypt(string $password): string
{
    return '$wp'.password_hash(base64_encode(hash_hmac('sha384', $password, 'wp-sha384', true)), PASSWORD_BCRYPT);
}

it('meldet Kunden an und ab', function (): void {
    customer();

    $this->post(route('shop.account.login.store'), ['email' => 'MAX@example.test', 'password' => 'richtig-geheim-1'])
        ->assertRedirect(route('shop.account'));

    $this->assertAuthenticated();

    $this->post(route('shop.account.logout'))->assertRedirect(route('shop.index'));
    $this->assertGuest();
});

it('lehnt ein falsches Passwort ab', function (): void {
    customer();

    $this->post(route('shop.account.login.store'), ['email' => 'max@example.test', 'password' => 'falsch'])
        ->assertSessionHasErrors(['email' => 'E-Mail-Adresse oder Passwort ist falsch.']);

    $this->assertGuest();
});

it('meldet importierte Kunden mit WordPress-Passwort an und stellt den Hash um', function (string $hash): void {
    $user = customer(hash: $hash);

    $this->post(route('shop.account.login.store'), ['email' => 'max@example.test', 'password' => 'altes Passwort'])
        ->assertRedirect(route('shop.account'));

    $this->assertAuthenticatedAs($user);

    $newHash = (string) $user->fresh()?->getAttribute('password');

    expect($newHash)->toStartWith('$2y$')
        ->and(Hash::check('altes Passwort', $newHash))->toBeTrue();
})->with([
    'WordPress ab 6.8' => [wordPressBcrypt('altes Passwort')],
    // phpass-Hash für „altes Passwort“ wie WordPress: „B“ = 2^13 Durchläufe.
    'phpass' => [(static function (): string {
        $itoa = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $salt = 'abcdefgh';
        $hash = md5($salt.'altes Passwort', true);
        for ($i = 0; $i < (1 << 13); $i++) {
            $hash = md5($hash.'altes Passwort', true);
        }
        // Gleiche Kodierung wie phpass (encode64 über 16 Bytes).
        $out = '';
        $n = 0;
        do {
            $v = ord($hash[$n++]);
            $out .= $itoa[$v & 0x3F];
            if ($n < 16) {
                $v |= ord($hash[$n]) << 8;
            }
            $out .= $itoa[($v >> 6) & 0x3F];
            if ($n++ >= 16) {
                break;
            }
            if ($n < 16) {
                $v |= ord($hash[$n]) << 16;
            }
            $out .= $itoa[($v >> 12) & 0x3F];
            if ($n++ >= 16) {
                break;
            }
            $out .= $itoa[($v >> 18) & 0x3F];
        } while ($n < 16);

        return '$P$B'.$salt.$out;
    })()],
]);

it('lehnt ein falsches Passwort bei WordPress-Hash ab und lässt den Hash unverändert', function (): void {
    $hash = wordPressBcrypt('altes Passwort');
    $user = customer(hash: $hash);

    $this->post(route('shop.account.login.store'), ['email' => 'max@example.test', 'password' => 'falsch'])
        ->assertSessionHasErrors('email');

    expect($user->fresh()?->getAttribute('password'))->toBe($hash);
});

/**
 * Formulardaten der Registrierung samt Spamschutz-Feldern (Formular vor 10 Sekunden geöffnet).
 *
 * @param  array<string, string>  $override
 * @return array<string, string>
 */
function registration(array $override = []): array
{
    $timestamp = Crypt::encryptString((string) (now()->getTimestamp() - 10));

    return [
        'name' => 'Eva Beispiel',
        'email' => 'Eva@Example.test',
        'password' => 'Ein-sicheres-Passwort-1',
        'password_confirmation' => 'Ein-sicheres-Passwort-1',
        RegistrationGuard::TIMESTAMP_FIELD => $timestamp,
        RegistrationGuard::JS_FIELD => RegistrationGuard::jsToken($timestamp),
        ...$override,
    ];
}

it('registriert neue Kunden', function (): void {
    $this->get(route('shop.account.register'))
        ->assertOk()
        ->assertSee('name="'.RegistrationGuard::HONEYPOT_FIELD.'"', false)
        ->assertSee('name="'.RegistrationGuard::TIMESTAMP_FIELD.'"', false);

    $this->post(route('shop.account.register.store'), registration())->assertRedirect(route('shop.account'));

    $this->assertAuthenticated();
    expect(User::query()->sole()->getAttribute('email'))->toBe('eva@example.test');
});

it('weist Bot-Registrierungen ab', function (array $override): void {
    $this->post(route('shop.account.register.store'), registration($override))->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
})->with([
    'Honeypot ausgefüllt' => [[RegistrationGuard::HONEYPOT_FIELD => 'https://spam.example']],
    'ohne Zeitstempel' => [[RegistrationGuard::TIMESTAMP_FIELD => '']],
    'gefälschter Zeitstempel' => [[RegistrationGuard::TIMESTAMP_FIELD => '12345']],
    'ohne JavaScript' => [[RegistrationGuard::JS_FIELD => '']],
]);

it('weist zu schnell abgeschickte Formulare ab', function (): void {
    $timestamp = RegistrationGuard::timestamp();

    $this->post(route('shop.account.register.store'), registration([
        RegistrationGuard::TIMESTAMP_FIELD => $timestamp,
        RegistrationGuard::JS_FIELD => RegistrationGuard::jsToken($timestamp),
    ]))->assertSessionHasErrors('email');

    expect(User::query()->count())->toBe(0);
});

it('lehnt Adressen ab, die die E-Mail-Prüfung als Spam meldet', function (): void {
    app()->bind(RegistrationEmailCheck::class, static fn (): RegistrationEmailCheck => new class implements RegistrationEmailCheck
    {
        public function reason(string $email): ?string
        {
            return str_ends_with($email, '@wegwerf.test') ? 'Wegwerf-Postfach' : null;
        }
    });

    $this->post(route('shop.account.register.store'), registration(['email' => 'bot@wegwerf.test']))
        ->assertSessionHasErrors(['email' => __('moonshine-shop::account.guard.email')]);

    expect(User::query()->count())->toBe(0);
});

it('begrenzt Registrierungen je IP-Adresse und Tag', function (): void {
    config(['moonshine-shop.registration_guard.per_ip_per_day' => 2]);

    foreach (['a', 'b'] as $name) {
        $this->post(route('shop.account.register.store'), registration(['email' => $name.'@example.test']));
        Auth::logout();
    }

    $this->post(route('shop.account.register.store'), registration(['email' => 'c@example.test']))
        ->assertSessionHasErrors(['email' => __('moonshine-shop::account.guard.rate_limit')]);

    expect(User::query()->count())->toBe(2);
});

it('schützt die Kontoseiten und leitet zur Anmeldung', function (string $route): void {
    $this->get(route($route))->assertRedirect(route('shop.account.login'));
})->with(['shop.account', 'shop.account.orders', 'shop.account.details']);

it('zeigt nur eigene Bestellungen', function (): void {
    $user = customer();
    $own = Order::factory()->create(['user_id' => $user->getKey(), 'number' => '501']);
    Order::factory()->create(['user_id' => 999, 'number' => '502']);
    $own->items()->create(['name' => 'Demo_Snowflake', 'quantity' => 1, 'unit_price' => 2400, 'subtotal' => 2400, 'total' => 2400]);

    $this->actingAs($user)->get(route('shop.account.orders'))
        ->assertOk()
        ->assertSee('501')
        ->assertDontSee('502');

    $this->actingAs($user)->get(route('shop.account.order', ['number' => '501']))
        ->assertOk()
        ->assertSee('Demo_Snowflake');

    $this->actingAs($user)->get(route('shop.account.order', ['number' => '502']))->assertNotFound();
});

it('verschickt einen Link zum Zurücksetzen mit der Konto-Adresse', function (): void {
    Notification::fake();
    $user = customer();

    $this->post(route('shop.account.password.email'), ['email' => 'max@example.test'])
        ->assertSessionHas('success');

    Notification::assertSentTo($user, ResetPassword::class, static function (ResetPassword $notification) use ($user): bool {
        $url = $notification->toMail($user)->actionUrl;

        return str_contains($url, '/mein-konto/passwort-zuruecksetzen/') && str_contains($url, 'email=max%40example.test');
    });

    // Unbekannte Adresse: gleiche Meldung, keine Mail.
    $this->post(route('shop.account.password.email'), ['email' => 'unbekannt@example.test'])->assertSessionHas('success');
    Notification::assertSentTimes(ResetPassword::class, 1);
});

it('ändert Kontodaten und Passwort nur mit aktuellem Passwort', function (): void {
    $user = customer();

    $this->actingAs($user)->put(route('shop.account.details.update'), [
        'name' => 'Max M.', 'email' => 'max@example.test',
        'password' => 'Neues-Passwort-99', 'password_confirmation' => 'Neues-Passwort-99',
    ])->assertSessionHasErrors('current_password');

    $this->actingAs($user)->put(route('shop.account.details.update'), [
        'name' => 'Max M.', 'email' => 'max@example.test', 'current_password' => 'richtig-geheim-1',
        'password' => 'Neues-Passwort-99', 'password_confirmation' => 'Neues-Passwort-99',
    ])->assertSessionHasNoErrors();

    expect($user->fresh()?->getAttribute('name'))->toBe('Max M.')
        ->and(Hash::check('Neues-Passwort-99', (string) $user->fresh()?->getAttribute('password')))->toBeTrue();
});

it('ordnet den Gast-Warenkorb bei der Anmeldung dem Konto zu', function (): void {
    $user = customer();
    $cart = Cart::create();

    $this->withCookie(CartManager::cookieName(), $cart->token)
        ->post(route('shop.account.login.store'), ['email' => 'max@example.test', 'password' => 'richtig-geheim-1']);

    expect($cart->fresh()?->user_id)->toBe($user->getKey());
});

it('speichert die Rechnungsadresse im Konto und füllt die Kasse damit vor', function (): void {
    $user = customer();
    $billing = ['first_name' => 'Max', 'last_name' => 'Muster', 'company' => 'Radio Muster', 'address_1' => 'Hauptstraße 1', 'address_2' => '', 'postcode' => '12345', 'city' => 'Musterstadt', 'country' => 'AT', 'phone' => '0123'];

    $this->actingAs($user)->put(route('shop.account.details.update'), [
        'name' => 'Max Muster', 'email' => 'max@example.test', 'billing' => $billing,
    ])->assertSessionHasNoErrors();

    $stored = CustomerBilling::stored($user->fresh());
    expect($stored['city'])->toBe('Musterstadt')->and($stored['country'])->toBe('AT')->and($stored['address_2'])->toBeNull();

    $this->actingAs($user)->get(route('shop.account.details'))->assertOk()->assertSee('Hauptstraße 1');
});

it('verlangt eine vollständige Adresse, sobald ein Adressfeld ausgefüllt ist', function (): void {
    $user = customer();

    $this->actingAs($user)->put(route('shop.account.details.update'), [
        'name' => 'Max Muster', 'email' => 'max@example.test', 'billing' => ['city' => 'Musterstadt', 'country' => 'DE'],
    ])->assertSessionHasErrors(['billing.first_name', 'billing.address_1', 'billing.postcode']);

    // Ganz leere Adresse (nur Land vorbelegt) bleibt erlaubt.
    $this->actingAs($user)->put(route('shop.account.details.update'), [
        'name' => 'Max Muster', 'email' => 'max@example.test', 'billing' => ['first_name' => '', 'country' => 'DE'],
    ])->assertSessionHasNoErrors();
});

it('ignoriert ein vom Browser eingesetztes aktuelles Passwort, wenn kein neues gesetzt wird', function (): void {
    $user = customer();

    $this->actingAs($user)->put(route('shop.account.details.update'), [
        'name' => 'Max Muster', 'email' => 'max@example.test', 'current_password' => 'falsch-vom-browser',
    ])->assertSessionHasNoErrors();
});

it('schreibt die Passwort-Mail im Ton des Shops mit persönlicher Anrede', function (): void {
    $user = customer();
    $mail = (new ResetPassword('token-123'))->toMail($user);

    expect($mail->greeting)->toBe('Neues Passwort festlegen')
        ->and($mail->introLines[0])->toBe('Hallo Max,')
        ->and($mail->subject)->toContain('Neues Passwort')
        ->and($mail->actionText)->toBe('Neues Passwort festlegen')
        ->and($mail->introLines[1])->toContain('du hast ein neues Passwort');

    // Vorname aus der Rechnungsadresse geht vor, klein getippt wird normal geschrieben.
    CustomerBilling::save($user, ['first_name' => 'maximilian', 'last_name' => 'Muster', 'country' => 'DE']);
    expect((new ResetPassword('t'))->toMail($user->fresh())->introLines[0])->toBe('Hallo Maximilian,');

    $user->forceFill(['name' => '', 'billing' => null])->save();
    expect((new ResetPassword('t'))->toMail($user->fresh())->introLines[0])->toBe('Hallo,');
});
