<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Vorname für die Anrede in Kundenmails aufbereiten.
 *
 * Kunden tippen ihren Vornamen oft klein oder ganz groß („sascha“, „PETER“): solche Wörter
 * werden normal geschrieben („Sascha“, „Peter“), Doppelnamen bleiben erhalten („Kai-Uwe“,
 * „Hans Guenter“). Ohne brauchbaren Vornamen (leer, Ziffern, @) gibt es null, die Mail grüßt
 * dann ohne Namen.
 */
final class FirstName
{
    /**
     * Vorname eines Kundenkontos: aus der gespeicherten Rechnungsadresse, sonst das erste Wort des Namens.
     */
    public static function forCustomer(object $user): ?string
    {
        if ($user instanceof Model) {
            $billing = CustomerBilling::stored($user)['first_name'] ?? null;

            if (($name = self::normalize(is_string($billing) ? $billing : null)) !== null) {
                return $name;
            }

            $full = $user->getAttribute('name');

            return self::normalize(is_string($full) ? (string) strtok($full, ' ') : null);
        }

        return null;
    }

    public static function normalize(?string $name): ?string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) $name), " \t\n\r\0\x0B.,;");

        if (mb_strlen($name) < 2 || preg_match('/[\d@_]/', $name) === 1 || preg_match('/^[\p{L}\' -]+$/u', $name) !== 1) {
            return null;
        }

        return (string) preg_replace_callback(
            '/\p{L}+/u',
            static fn (array $word): string => $word[0] === mb_strtolower($word[0]) || $word[0] === mb_strtoupper($word[0])
                ? mb_convert_case($word[0], MB_CASE_TITLE)
                : $word[0],
            $name,
        );
    }
}
