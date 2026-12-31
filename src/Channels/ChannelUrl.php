<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Channels;

use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Shop-URLs im richtigen Kanal. Routen heißen je Kanal `{route_name}.{suffix}`
 * (z. B. `shop.cart` und `b2b.shop.cart`); Code und Views nennen nur den Suffix.
 */
final class ChannelUrl
{
    /**
     * @param  mixed  $parameters
     */
    public static function route(string $suffix, $parameters = [], bool $absolute = true, ?Channel $channel = null): string
    {
        return route(self::name($suffix, $channel), $parameters, $absolute);
    }

    /**
     * URL im Kanal einer Bestellung; Bestellungen ohne Kanal (Kasse, Admin) nutzen den Standardkanal.
     *
     * @param  mixed  $parameters
     */
    public static function forOrder(Order $order, string $suffix, $parameters = [], bool $absolute = true): string
    {
        return self::route($suffix, $parameters, $absolute, self::channelOf($order));
    }

    public static function name(string $suffix, ?Channel $channel = null): string
    {
        return ($channel ?? app(ChannelContext::class)->current())->routeName.'.'.$suffix;
    }

    public static function has(string $suffix, ?Channel $channel = null): bool
    {
        return Route::has(self::name($suffix, $channel));
    }

    /**
     * Gehört die aktuelle Route zu einem der Suffixe (Platzhalter `*` erlaubt)?
     */
    public static function is(string ...$suffixes): bool
    {
        return request()->routeIs(...array_map(static fn (string $suffix): string => self::name($suffix), $suffixes));
    }

    public static function channelOf(Order $order): Channel
    {
        $registry = app(ChannelRegistry::class);

        return $registry->find($order->channel) ?? $registry->default();
    }
}
