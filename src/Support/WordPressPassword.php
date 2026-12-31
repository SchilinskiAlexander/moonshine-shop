<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

/**
 * Prüft Passwort-Hashes aus WordPress, damit importierte Kunden sich mit ihrem
 * bisherigen Passwort anmelden können. Nach erfolgreicher Prüfung wird der Hash
 * durch einen Laravel-Hash ersetzt (siehe AccountController).
 *
 * Unterstützt:
 * - `$wp$2y$…` (WordPress ab 6.8): bcrypt über base64(HMAC-SHA384(Passwort, „wp-sha384“))
 * - `$P$…` (phpass, portabel): iteriertes MD5
 */
final class WordPressPassword
{
    private const string ITOA64 = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    public static function isWordPressHash(?string $hash): bool
    {
        return $hash !== null && (str_starts_with($hash, '$wp$') || str_starts_with($hash, '$P$') || str_starts_with($hash, '$H$'));
    }

    public static function check(string $password, string $hash): bool
    {
        if (\strlen($password) > 4096) {
            return false;
        }

        if (str_starts_with($hash, '$wp$')) {
            $prehashed = base64_encode(hash_hmac('sha384', $password, 'wp-sha384', true));

            return password_verify($prehashed, substr($hash, 3));
        }

        if (str_starts_with($hash, '$P$') || str_starts_with($hash, '$H$')) {
            $computed = self::phpass($password, $hash);

            return $computed !== null && hash_equals($hash, $computed);
        }

        return false;
    }

    /**
     * Berechnet einen phpass-Hash mit den Einstellungen (Iterationen, Salt) aus `$setting`.
     */
    private static function phpass(string $password, string $setting): ?string
    {
        if (\strlen($setting) < 12) {
            return null;
        }

        $countLog2 = strpos(self::ITOA64, $setting[3]);

        if ($countLog2 === false || $countLog2 < 7 || $countLog2 > 30) {
            return null;
        }

        $salt = substr($setting, 4, 8);

        if (\strlen($salt) !== 8) {
            return null;
        }

        $count = 1 << $countLog2;
        $hash = md5($salt.$password, true);

        do {
            $hash = md5($hash.$password, true);
        } while (--$count);

        return substr($setting, 0, 12).self::encode64($hash, 16);
    }

    private static function encode64(string $input, int $count): string
    {
        $output = '';
        $i = 0;

        do {
            $value = \ord($input[$i++]);
            $output .= self::ITOA64[$value & 0x3F];

            if ($i < $count) {
                $value |= \ord($input[$i]) << 8;
            }

            $output .= self::ITOA64[($value >> 6) & 0x3F];

            if ($i++ >= $count) {
                break;
            }

            if ($i < $count) {
                $value |= \ord($input[$i]) << 16;
            }

            $output .= self::ITOA64[($value >> 12) & 0x3F];

            if ($i++ >= $count) {
                break;
            }

            $output .= self::ITOA64[($value >> 18) & 0x3F];
        } while ($i < $count);

        return $output;
    }
}
