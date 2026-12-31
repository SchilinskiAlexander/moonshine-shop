<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\View;
use SchilinskiAlexander\MoonShineShop\Cart\CartManager;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Channels\InvalidChannelConfiguration;
use SchilinskiAlexander\MoonShineShop\Mail\OrderMail;
use SchilinskiAlexander\MoonShineShop\Mail\ShopMailType;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\Pages\OrderIndexPage;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\Customer;

/**
 * Shop-Routen als Zeilen „Methoden URI Name“, sortiert (Format der Fixture).
 *
 * @return list<string>
 */
function shopRouteLines(): array
{
    return collect(app('router')->getRoutes()->getRoutes())
        ->filter(static fn (Route $route): bool => str_contains($route->getActionName(), 'MoonShineShop'))
        ->map(static fn (Route $route): string => implode(' ', [implode('|', $route->methods()), $route->uri(), (string) $route->getName()]))
        ->sort()
        ->values()
        ->all();
}

/**
 * @return list<string>
 */
function routesBeforeChannels(): array
{
    return array_values(array_filter(explode("\n", (string) file_get_contents(__DIR__.'/../Fixtures/routes-before-channels.txt'))));
}

/**
 * Ruft eine geschützte Methode einer Admin-Seite auf.
 *
 * @return list<mixed>
 */
function pageItems(object $page, string $method): array
{
    return array_values(iterator_to_array((fn (): iterable => $this->{$method}())->call($page), false));
}

// @hlv channel_default_backward_compatible
it('registriert ohne Kanal-Konfiguration genau die Routen von vorher', function (): void {
    expect(shopRouteLines())->toBe(routesBeforeChannels())
        ->and(app(ChannelRegistry::class)->default()->key)->toBe('default')
        ->and(app(ChannelRegistry::class)->all())->toHaveCount(1)
        ->and(CartManager::cookieName())->toBe('shop_cart');
});

// @hlv channel_routes_per_channel
it('registriert alle Shop-Routen je Kanal mit Präfix und Routennamen', function (): void {
    twoChannels();

    foreach (routesBeforeChannels() as $line) {
        [$methods, $uri, $name] = explode(' ', $line);

        if ($name === 'shop.impersonation.start') {
            continue;
        }

        $suffix = substr($name, \strlen('shop.'));
        $b2c = Router::getRoutes()->getByName('shop.'.$suffix);
        $b2b = Router::getRoutes()->getByName('b2b.shop.'.$suffix);

        expect($b2c?->uri())->toBe($uri, "B2C {$name}")
            ->and($b2b?->uri())->toBe('b2b/shop/'.$uri, "B2B {$name}")
            ->and(implode('|', $b2b?->methods() ?? []))->toBe($methods, "Methoden {$name}");
    }

    expect(route('b2b.shop.cart', [], false))->toBe('/b2b/shop/warenkorb')
        ->and(route('shop.cart', [], false))->toBe('/warenkorb');
});

// @hlv channel_global_routes_once
it('registriert Impersonation und Legacy-Weiterleitungen nur im Standardkanal', function (): void {
    config(['moonshine-shop.routes.product' => 'artikel']);
    twoChannels();

    $uris = collect(app('router')->getRoutes()->getRoutes())->map(static fn (Route $route): string => $route->uri());

    expect(Router::has('shop.impersonation.start'))->toBeTrue()
        ->and(Router::has('b2b.shop.impersonation.start'))->toBeFalse()
        ->and($uris)->toContain('produkt/{path}')
        ->and($uris)->toContain('b2b/shop/artikel/{slug}')
        ->and($uris)->not->toContain('b2b/shop/produkt/{path}');
});

// @hlv channel_context_resolved
it('kennt den Kanal des Requests und sonst den Standardkanal', function (): void {
    twoChannels();

    expect(app(ChannelContext::class)->current()->key)->toBe('b2c');

    $this->get('/b2b/shop/alle-produkte')->assertOk();
    expect(app(ChannelContext::class)->current()->key)->toBe('b2b');

    $this->get('/alle-produkte')->assertOk();
    expect(app(ChannelContext::class)->current()->key)->toBe('b2c');
});

// @hlv channel_urls_follow_context
it('erzeugt alle Shop-Links im Kanal des Requests', function (): void {
    twoChannels();

    $category = Category::factory()->create(['name' => ['de' => 'Tassen'], 'slug' => ['de' => 'tassen']]);
    $product = Product::factory()->create(['name' => ['de' => 'Tasse'], 'slug' => ['de' => 'tasse'], 'price' => 1000]);
    $product->categories()->attach($category);

    $this->post('/b2b/shop/warenkorb', ['product_id' => $product->id])->assertRedirect('/b2b/shop/warenkorb');
    $token = (string) Cart::query()->where('channel', 'b2b')->value('token');

    $html = $this->get('/b2b/shop/alle-produkte')->assertOk()->getContent()
        .$this->get('/b2b/shop/produkt/tasse')->assertOk()->getContent()
        .$this->withCookie('shop_cart_b2b', $token)->get('/b2b/shop/warenkorb')->assertOk()->getContent()
        .$this->get('/b2b/shop/mein-konto/anmelden')->assertOk()->getContent();

    preg_match_all('~(?:href|action)="http://localhost/([^"#]*)"~', $html, $matches);

    $unprefixed = array_values(array_filter(
        $matches[1],
        static fn (string $path): bool => (bool) preg_match('~^(alle-produkte|produkt|produkt-kategorie|produkt-schlagwort|warenkorb|kasse|mein-konto)(/|\?|$)~', $path),
    ));

    expect($unprefixed)->toBe([])
        ->and($matches[1])->toContain('b2b/shop/produkt/tasse')
        ->and($matches[1])->toContain('b2b/shop/produkt-kategorie/tassen')
        ->and($matches[1])->toContain('b2b/shop/kasse');
});

// @hlv channel_urls_follow_context
it('verlinkt in Mails die Bestellseite im Kanal der Bestellung', function (): void {
    twoChannels();

    $b2b = Order::factory()->create(['channel' => 'b2b']);
    $pos = Order::factory()->create();

    expect((new OrderMail($b2b, ShopMailType::Confirmation))->render())
        ->toContain('http://localhost/b2b/shop/kasse/bestellung-erhalten/'.$b2b->order_key)
        ->and((new OrderMail($pos, ShopMailType::Confirmation))->render())
        ->toContain('http://localhost/kasse/bestellung-erhalten/'.$pos->order_key);
});

// @hlv channel_urls_follow_context
it('nutzt außerhalb von ChannelUrl und Routendatei keine festen Shop-Routennamen', function (): void {
    $root = dirname(__DIR__, 2);
    $allowed = [$root.'/src/Channels/ChannelUrl.php'];
    $offenders = [];

    foreach (['src', 'resources/views'] as $dir) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$dir, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = str_replace('\\', '/', (string) $file);

            if (! str_ends_with($path, '.php') || \in_array($path, $allowed, true)) {
                continue;
            }

            if (preg_match('~(route|routeIs|has|Route|signedRoute|temporarySignedRoute)\(\s*[\'"]shop\.~', (string) file_get_contents($path))) {
                $offenders[] = substr($path, \strlen($root) + 1);
            }
        }
    }

    expect($offenders)->toBe([]);
});

// @hlv channel_middleware_applied
it('hängt die Middleware-Listen des Kanals an die Routengruppen', function (): void {
    twoChannels([
        'middleware' => ['test.all'],
        'storefront_middleware' => ['test.store'],
        'account_middleware' => ['test.account'],
    ]);

    $storefront = Router::getRoutes()->getByName('b2b.shop.cart')?->middleware() ?? [];
    $account = Router::getRoutes()->getByName('b2b.shop.account.login')?->middleware() ?? [];
    $b2c = Router::getRoutes()->getByName('shop.cart')?->middleware() ?? [];

    expect(array_slice($storefront, 0, 4))->toBe(['web', 'shop.channel:b2b', 'test.all', 'test.store'])
        ->and($storefront)->not->toContain('test.account')
        ->and(array_slice($account, 0, 4))->toBe(['web', 'shop.channel:b2b', 'test.all', 'test.account'])
        ->and($account)->not->toContain('test.store')
        ->and(array_slice($b2c, 0, 2))->toBe(['web', 'shop.channel:b2c'])
        ->and($b2c)->not->toContain('test.all');
});

// @hlv channel_banner_partials
it('zeigt Banner-Partials nur im eigenen Kanal oben im Layout', function (): void {
    View::addNamespace('fixtures', __DIR__.'/../Fixtures/views');
    twoChannels(['banner_partials' => ['fixtures::banner']]);

    $html = (string) $this->get('/b2b/shop/alle-produkte')->assertOk()->getContent();

    expect($html)->toContain('TEST-BANNER b2b')
        ->and(strpos($html, 'TEST-BANNER'))->toBeLessThan(strpos($html, '<header'));

    $this->get('/alle-produkte')->assertOk()->assertDontSee('TEST-BANNER');
});

// @hlv channel_admin_order_column
it('zeigt Spalte und Filter „Shop“ in der Bestellübersicht nur bei mehreren Kanälen', function (): void {
    $columns = static fn (string $method): array => array_map(
        static fn (object $field): string => (string) $field->getColumn(),
        pageItems(app(OrderIndexPage::class), $method),
    );

    expect($columns('fields'))->not->toContain('channel')
        ->and($columns('filters'))->not->toContain('channel');

    twoChannels();

    expect($columns('fields'))->toContain('channel')
        ->and($columns('filters'))->toContain('channel')
        ->and(Order::factory()->make(['channel' => 'b2b'])->channelLabel())->toBe('b2b')
        ->and(Order::factory()->make(['channel' => null])->channelLabel())->toBe('—');
});

// @hlv CHANNEL_CONFIG_INVALID
it('lehnt ungültige Kanal-Konfigurationen mit klarer Meldung ab', function (array $channels, string $message): void {
    expect(static fn () => ChannelRegistry::fromConfig($channels))
        ->toThrow(InvalidChannelConfiguration::class, $message);
})->with([
    'doppelter Präfix' => [['b2c' => [], 'b2b' => ['prefix' => '', 'route_name' => 'b2b.shop']], 'b2c, b2b'],
    'doppelter Routenname' => [['b2c' => [], 'b2b' => ['prefix' => 'b2b', 'route_name' => 'shop']], 'b2c, b2b'],
    'Großbuchstaben und Sonderzeichen' => [['B2B!' => []], 'B2B!'],
    'Ziffer am Anfang' => [['1shop' => []], '1shop'],
    'Bindestrich' => [['b2b-shop' => []], 'b2b-shop'],
    'zu lang' => [[str_repeat('a', 33) => []], str_repeat('a', 33)],
    'leer' => [[], 'Kein Kanal'],
]);

// @hlv CHANNEL_CONFIG_INVALID
it('akzeptiert gültige Kanalschlüssel und setzt Standardwerte', function (): void {
    $registry = ChannelRegistry::fromConfig(['b2c' => [], 'b2b_shop' => [], str_repeat('a', 32) => []]);
    $second = $registry->get('b2b_shop');

    expect($registry->default()->key)->toBe('b2c')
        ->and($registry->default()->prefix)->toBe('')
        ->and($registry->default()->routeName)->toBe('shop')
        ->and($registry->default()->cartCookie)->toBe('shop_cart')
        ->and($second->prefix)->toBe('b2b_shop')
        ->and($second->routeName)->toBe('b2b_shop.shop')
        ->and($second->cartCookie)->toBe('shop_cart_b2b_shop')
        ->and($second->label)->toBe('b2b_shop');
});

// @hlv channel_urls_follow_context
it('verschickt den Passwort-Link im Kanal, in dem er angefordert wurde', function (): void {
    config(['mail.default' => 'array']);
    twoChannels();
    Customer::query()->create(['name' => 'Kundin', 'email' => 'kundin@example.test', 'password' => Hash::make('geheim-12345')]);

    $this->post('/b2b/shop/mein-konto/passwort-vergessen', ['email' => 'kundin@example.test'])->assertRedirect();

    $messages = app('mailer')->getSymfonyTransport()->messages();

    expect($messages)->toHaveCount(1)
        ->and((string) $messages->first()?->getOriginalMessage()->getHtmlBody())
        ->toContain('http://localhost/b2b/shop/mein-konto/passwort-zuruecksetzen/');
});
