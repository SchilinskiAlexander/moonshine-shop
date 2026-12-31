<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Gespeicherte Rechnungsadresse eines Kunden (Spalte „billing“ am Benutzer).
 * Gelesen und geschrieben ohne Cast am Benutzermodell der Anwendung.
 */
final class CustomerBilling
{
    /**
     * Felder der Rechnungsadresse in Anzeigereihenfolge.
     */
    public const array FIELDS = ['first_name', 'last_name', 'company', 'address_1', 'address_2', 'postcode', 'city', 'country', 'phone'];

    /**
     * Prüfregeln (wie in der Kasse), Schlüssel mit Präfix (z. B. „billing.“).
     *
     * @param  list<string>  $countries
     * @return array<string, list<mixed>>
     */
    public static function rules(array $countries, string $prefix = 'billing.'): array
    {
        return [
            $prefix.'first_name' => ['required', 'string', 'max:100'],
            $prefix.'last_name' => ['required', 'string', 'max:100'],
            $prefix.'company' => ['nullable', 'string', 'max:150'],
            $prefix.'address_1' => ['required', 'string', 'max:200'],
            $prefix.'address_2' => ['nullable', 'string', 'max:200'],
            $prefix.'postcode' => ['required', 'string', 'max:20'],
            $prefix.'city' => ['required', 'string', 'max:100'],
            $prefix.'country' => ['required', Rule::in($countries)],
            $prefix.'phone' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Gespeicherte Adresse, sonst die der letzten Bestellung (leer, wenn es keine gibt).
     *
     * @return array<string, string|null>
     */
    public static function for(?Authenticatable $user): array
    {
        if (! $user instanceof Model) {
            return [];
        }

        $stored = self::stored($user);

        if ($stored !== []) {
            return $stored;
        }

        /** @var array<string, string|null> $billing */
        $billing = (array) (Order::query()->where('user_id', $user->getKey())->latest('id')->first()->billing ?? []);

        return self::only($billing);
    }

    /**
     * Nur die gespeicherte Adresse (ohne Rückgriff auf Bestellungen).
     *
     * @return array<string, string|null>
     */
    public static function stored(Model $user): array
    {
        $raw = $user->getAttributes()['billing'] ?? null;
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;

        return is_array($decoded) ? self::only($decoded) : [];
    }

    /**
     * Adresse speichern (leere Werte als null).
     *
     * @param  array<string, mixed>  $billing
     */
    public static function save(Model $user, array $billing): void
    {
        $clean = array_map(
            static fn (mixed $value): ?string => filled($value) ? trim(mb_scrub((string) $value, 'UTF-8')) : null,
            self::only($billing),
        );

        $user->forceFill(['billing' => array_filter($clean, static fn (?string $v): bool => $v !== null) === [] ? null : json_encode($clean, JSON_UNESCAPED_UNICODE)])->save();
    }

    /**
     * @param  array<array-key, mixed>  $billing
     * @return array<string, string|null>
     */
    private static function only(array $billing): array
    {
        $result = [];

        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $billing)) {
                $result[$field] = $billing[$field] !== null ? (string) $billing[$field] : null;
            }
        }

        return $result;
    }
}
