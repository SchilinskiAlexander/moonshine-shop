<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard;
use SchilinskiAlexander\MoonShineShop\Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Unit');

/**
 * Felder des Bot-Schutzes, wie sie ein Browser nach zehn Sekunden Bedienung abschickt.
 *
 * @return array<string, string>
 */
function guardFields(): array
{
    $timestamp = Crypt::encryptString((string) (now()->getTimestamp() - 10));

    return [
        RegistrationGuard::TIMESTAMP_FIELD => $timestamp,
        RegistrationGuard::JS_FIELD => RegistrationGuard::jsToken($timestamp),
    ];
}

/**
 * Setzt die Kanäle des Shops und registriert die Shop-Routen neu (wie beim Booten).
 *
 * @param  array<string, array<string, mixed>>  $channels
 */
function useChannels(array $channels): void
{
    config(['moonshine-shop.channels' => $channels]);
    app()->forgetInstance(ChannelRegistry::class);
    app()->forgetInstance(ChannelContext::class);

    require __DIR__.'/../routes/web.php';

    app('router')->getRoutes()->refreshNameLookups();
    app('router')->getRoutes()->refreshActionLookups();
}

/**
 * B2C ohne Präfix (Standardkanal) und B2B unter /b2b/shop.
 *
 * @param  array<string, mixed>  $b2b  zusätzliche Einstellungen des B2B-Kanals
 */
function twoChannels(array $b2b = []): void
{
    useChannels([
        'b2c' => [],
        'b2b' => ['prefix' => 'b2b/shop', 'route_name' => 'b2b.shop', ...$b2b],
    ]);
}
