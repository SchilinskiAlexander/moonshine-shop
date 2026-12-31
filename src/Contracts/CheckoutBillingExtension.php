<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use Illuminate\Database\Eloquent\Model;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;

/**
 * Ergänzt die Rechnungsdaten der Kasse (z. B. Firmendaten im B2B-Shop).
 * Umsetzungen werden mit TAG getaggt; alle getaggten laufen nacheinander.
 */
interface CheckoutBillingExtension
{
    public const string TAG = 'moonshine-shop.checkout-billing';

    /**
     * View, die im Abschnitt Rechnungsadresse erscheint (erhält `$channel`), oder null.
     */
    public function partial(Channel $channel): ?string;

    /**
     * Zusätzliche Validierungsregeln, Schlüssel wie `billing.vat_id`.
     *
     * @return array<string, mixed>
     */
    public function rules(Channel $channel): array;

    /**
     * Rechnungsdaten nach der Validierung anpassen, bevor die Bestellung entsteht.
     * Werte vom Server (z. B. geprüfte USt-IdNr.) haben Vorrang vor dem Formular.
     *
     * @param  array<string, mixed>  $validated  validierte Rechnungsdaten (`billing`)
     * @return array<string, mixed>
     */
    public function billing(array $validated, Channel $channel, ?Model $customer): array;
}
