<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Admin meldet sich als Kunde im Shop an („Als Kunde anmelden“).
 *
 * Die Admin-Sitzung (MoonShine-Guard) bleibt bestehen; nur der Shop-Guard wird auf den Kunden
 * gesetzt. In der Sitzung steht, wer gewechselt hat und wohin es zurückgeht.
 */
final class Impersonation
{
    private const string SESSION_KEY = 'moonshine-shop.impersonation';

    public static function start(Authenticatable $customer, ?Authenticatable $admin, string $returnUrl): void
    {
        Auth::guard(self::guard())->login($customer);

        session()->put(self::SESSION_KEY, [
            'admin_id' => $admin?->getAuthIdentifier(),
            'admin_name' => $admin instanceof Model ? (string) $admin->getAttribute('name') : '',
            'customer_id' => $customer->getAuthIdentifier(),
            'return_url' => $returnUrl,
        ]);

        Log::info('Admin als Kunde angemeldet', [
            'admin_id' => $admin?->getAuthIdentifier(),
            'customer_id' => $customer->getAuthIdentifier(),
        ]);
    }

    /**
     * Beenden: Kunde im Shop abmelden, Admin bleibt angemeldet. Liefert die Rücksprungadresse.
     */
    public static function stop(): ?string
    {
        $data = self::data();

        if ($data === null) {
            return null;
        }

        Auth::guard(self::guard())->logout();
        session()->forget(self::SESSION_KEY);

        Log::info('Admin-Ansicht als Kunde beendet', ['admin_id' => $data['admin_id'] ?? null, 'customer_id' => $data['customer_id'] ?? null]);

        return isset($data['return_url']) ? (string) $data['return_url'] : null;
    }

    /**
     * Läuft gerade eine Admin-Ansicht für den angemeldeten Kunden?
     */
    public static function active(): bool
    {
        $data = self::data();

        return $data !== null
            && Auth::guard(self::guard())->check()
            && (string) Auth::guard(self::guard())->id() === (string) ($data['customer_id'] ?? '');
    }

    /**
     * @return array{admin_id?: mixed, admin_name?: string, customer_id?: mixed, return_url?: string}|null
     */
    public static function data(): ?array
    {
        $data = session(self::SESSION_KEY);

        return is_array($data) ? $data : null;
    }

    /**
     * Guard der Kunden, ausdrücklich gesetzt: Die Admin-Middleware von MoonShine stellt während
     * der Anfrage den Standard-Guard auf „moonshine“ um – der Kunde darf nie dort landen.
     */
    private static function guard(): string
    {
        return (string) config('moonshine-shop.customer_guard', 'web');
    }
}
