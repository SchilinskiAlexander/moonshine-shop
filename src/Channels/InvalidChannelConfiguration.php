<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Channels;

use RuntimeException;

/**
 * Fehler in `moonshine-shop.channels`. Wird beim Booten geworfen, damit eine
 * falsche Konfiguration beim Deployment auffällt statt still falsch zu laufen.
 */
final class InvalidChannelConfiguration extends RuntimeException
{
    public static function empty(): self
    {
        return new self('Kein Kanal konfiguriert: moonshine-shop.channels braucht mindestens einen Eintrag.');
    }

    public static function invalidKey(string $key): self
    {
        return new self("Ungültiger Kanalschlüssel „{$key}“: erlaubt sind Kleinbuchstaben, Ziffern und _, beginnend mit einem Buchstaben, höchstens 32 Zeichen.");
    }

    /**
     * @param  list<string>  $keys
     */
    public static function duplicate(string $setting, string $value, array $keys): self
    {
        return new self(\sprintf('Die Kanäle %s nutzen denselben Wert „%s“ für %s.', implode(', ', $keys), $value, $setting));
    }
}
