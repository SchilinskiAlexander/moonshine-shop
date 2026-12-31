<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Typisierter Zugriff auf die Plugin-Konfiguration.
 */
final class ShopConfig
{
    /**
     * @return class-string<Model>
     */
    public static function userModel(): string
    {
        /** @var class-string<Model> $model */
        $model = config('moonshine-shop.user_model', 'App\\Models\\User');

        return $model;
    }

    public static function currency(): string
    {
        return (string) config('moonshine-shop.currency', 'EUR');
    }

    /**
     * Kleinunternehmer nach § 19 UStG: keine Umsatzsteuer berechnen oder ausweisen.
     */
    public static function smallBusiness(): bool
    {
        return (bool) config('moonshine-shop.tax.small_business', false);
    }

    public static function route(string $key): string
    {
        return trim((string) config("moonshine-shop.routes.{$key}", $key), '/');
    }
}
