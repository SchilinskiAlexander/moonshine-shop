<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use MoonShine\Laravel\Http\Middleware\Authenticate;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\ImpersonationController;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\LegacyRedirectController;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

$registry = app(ChannelRegistry::class);

// Je Kanal alle Shop-Routen; Kanäle mit Präfix zuerst.
foreach ($registry->forRouting() as $channel) {
    Route::middleware(['web', 'shop.channel:'.$channel->key, ...$channel->middleware])
        ->prefix($channel->prefix)
        ->name($channel->routeName.'.')
        ->group(static function () use ($channel): void {
            require __DIR__.'/channel.php';
        });
}

// Nur einmal, im Standardkanal und ohne dessen Präfix.
$default = $registry->default();

Route::middleware(['web', 'shop.channel:'.$default->key])->name($default->routeName.'.')->group(static function (): void {
    // „Als Kunde anmelden“: nur angemeldete Admins, signierter und kurz gültiger Link aus der Kundenverwaltung.
    Route::get(trim((string) config('moonshine.prefix', 'admin'), '/').'/kunden/{customer}/als-kunde-anmelden', [ImpersonationController::class, 'start'])
        ->middleware([Authenticate::class, 'signed'])
        ->whereNumber('customer')
        ->name('impersonation.start');

    // Alte Pfade nach einer Umbenennung per 301 auf die neuen umleiten.
    foreach (['product', 'category', 'tag'] as $type) {
        foreach ((array) config("moonshine-shop.routes.legacy_prefixes.{$type}", []) as $prefix) {
            if (trim((string) $prefix, '/') !== ShopConfig::route($type)) {
                Route::get(trim((string) $prefix, '/').'/{path}', LegacyRedirectController::class)
                    ->where('path', '.+')
                    ->defaults('type', $type);
            }
        }
    }
});
