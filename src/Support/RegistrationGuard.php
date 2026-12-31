<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use SchilinskiAlexander\MoonShineShop\Contracts\RegistrationEmailCheck;

/**
 * Schutz der Registrierung vor Bots, ohne externe Dienste:
 * – Honeypot: unsichtbares Feld, das nur Bots ausfüllen;
 * – Ausfüllzeit: verschlüsselter Zeitstempel, zu schnell oder zu alt wird abgelehnt;
 * – JavaScript-Nachweis: ein Feld, das erst das Skript im Browser setzt (die Bots im alten
 *   Shop haben das Formular ohne Browser direkt abgeschickt);
 * – Begrenzung je IP-Adresse pro Tag;
 * – E-Mail-Prüfung über RegistrationEmailCheck (z. B. Wegwerf-Postfächer).
 *
 * Gilt auch für Gäste in der Kasse; E-Mail-Prüfung und Begrenzung dort nur, wenn ein Konto
 * mit angelegt wird.
 */
final class RegistrationGuard
{
    public const string HONEYPOT_FIELD = 'website';

    public const string TIMESTAMP_FIELD = '_started';

    public const string JS_FIELD = '_human';

    public function __construct(private readonly RegistrationEmailCheck $emails) {}

    /**
     * Verschlüsselter Zeitstempel für das Formular (nicht manipulierbar).
     */
    public static function timestamp(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    /**
     * Wert, den das Skript im Browser in das JavaScript-Feld schreibt.
     */
    public static function jsToken(string $timestamp): string
    {
        return substr(hash('sha256', $timestamp), 0, 16);
    }

    /**
     * Grund, warum die Registrierung abgelehnt wird, sonst null.
     *
     * @param  bool  $account  legt die Anfrage ein Kundenkonto an (E-Mail-Prüfung und Begrenzung je IP)
     */
    public function check(Request $request, bool $account = true): ?string
    {
        if (! (bool) config('moonshine-shop.registration_guard.enabled', true)) {
            return null;
        }

        if (filled($request->input(self::HONEYPOT_FIELD))) {
            return 'honeypot';
        }

        $timestamp = (string) $request->input(self::TIMESTAMP_FIELD);
        $started = $this->startedAt($timestamp);

        if ($started === null) {
            return 'timestamp';
        }

        $elapsed = now()->getTimestamp() - $started;

        if ($elapsed < (int) config('moonshine-shop.registration_guard.min_seconds', 4)) {
            return 'too_fast';
        }

        if ($elapsed > (int) config('moonshine-shop.registration_guard.max_age_hours', 12) * 3600) {
            return 'expired';
        }

        if ((bool) config('moonshine-shop.registration_guard.require_js', true)
            && ! hash_equals(self::jsToken($timestamp), (string) $request->input(self::JS_FIELD))) {
            return 'no_js';
        }

        if (! $account) {
            return null;
        }

        if ($this->emails->reason((string) $request->input('email')) !== null) {
            return 'email';
        }

        $key = 'shop-register:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, (int) config('moonshine-shop.registration_guard.per_ip_per_day', 3))) {
            return 'rate_limit';
        }

        return null;
    }

    /**
     * Erfolgreiche Registrierung für die Begrenzung je IP zählen.
     */
    public function hit(Request $request): void
    {
        RateLimiter::hit('shop-register:'.$request->ip(), 86400);
    }

    private function startedAt(string $value): ?int
    {
        if ($value === '') {
            return null;
        }

        try {
            $timestamp = Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }

        return ctype_digit($timestamp) ? (int) $timestamp : null;
    }
}
