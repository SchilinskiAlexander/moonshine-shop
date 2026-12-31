<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductPriceResolver;
use SchilinskiAlexander\MoonShineShop\Models\BundleItem;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Preise im aktuellen (oder angegebenen) Kanal über ProductPriceResolver,
 * auch für Sets ohne eigenen Preis (Summe der Pflichtteile).
 */
final class ChannelPrices
{
    public static function price(Product $product, ?Channel $channel = null): int
    {
        return app(ProductPriceResolver::class)->price($product, self::channel($channel));
    }

    /**
     * Preis zur Anzeige: bei Sets ohne festen Preis die Pflichtteile.
     */
    public static function display(Product $product, ?Channel $channel = null): int
    {
        $price = self::price($product, $channel);

        if (! $product->isBundle() || $price > 0) {
            return $price;
        }

        return (int) $product->bundleItems
            ->where('is_optional', false)
            ->sum(static fn (BundleItem $item): int => self::bundlePart($item, $channel) * max(1, $item->min_quantity));
    }

    public static function list(Product $product, ?Channel $channel = null): int
    {
        return app(ProductPriceResolver::class)->listPrice($product, self::channel($channel));
    }

    /**
     * Günstiger als der Listenpreis: mit Streichpreis anzeigen.
     */
    public static function isReduced(Product $product, ?Channel $channel = null): bool
    {
        return self::display($product, $channel) < self::list($product, $channel);
    }

    /**
     * Einzelpreis eines Set-Teils (Teilpreis abzüglich Set-Rabatt).
     */
    public static function bundlePart(BundleItem $item, ?Channel $channel = null): int
    {
        return (int) round(self::price($item->product, $channel) * (10_000 - $item->discount) / 10_000);
    }

    private static function channel(?Channel $channel): Channel
    {
        return $channel ?? app(ChannelContext::class)->current();
    }
}
