<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

/**
 * Kurzzugriff auf die Admin-Übersetzungen (`moonshine-shop::admin.*`).
 */
final class Label
{
    public static function field(string $key): string
    {
        return self::get("fields.{$key}");
    }

    public static function tab(string $key): string
    {
        return self::get("tabs.{$key}");
    }

    public static function resource(string $key): string
    {
        return self::get("resources.{$key}");
    }

    public static function action(string $key): string
    {
        return self::get("actions.{$key}");
    }

    public static function metric(string $key): string
    {
        return self::get("metrics.{$key}");
    }

    private static function get(string $key): string
    {
        return (string) __("moonshine-shop::admin.{$key}");
    }
}
