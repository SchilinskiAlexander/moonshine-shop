<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\UI\Components\Tabs\Tab;

/**
 * Erweiterung der Produktverwaltung im Admin, z. B. Zuordnung zu Shops mit
 * eigenem Preis (moonshine-shop-channels).
 *
 * Umsetzungen werden mit `$app->tag([...], ProductAdminExtension::TAG)` registriert.
 */
interface ProductAdminExtension
{
    public const string TAG = 'moonshine-shop.product-admin';

    /**
     * Beziehungen, die die Produktliste vorab lädt (gegen eine Abfrage je Zeile).
     *
     * @return list<string>
     */
    public function with(): array;

    /**
     * Zusätzliche Spalten in der Produktliste.
     *
     * @return list<FieldContract>
     */
    public function indexFields(): array;

    /**
     * Zusätzliche Tabs im Produktformular. Felder speichern selbst (onApply/onAfterApply).
     *
     * @return list<Tab>
     */
    public function formTabs(): array;

    /**
     * Validierungsregeln der zusätzlichen Felder.
     *
     * @return array<string, mixed>
     */
    public function rules(DataWrapperContract $item): array;

    /**
     * Fehlermeldungen zu den Regeln.
     *
     * @return array<string, string>
     */
    public function messages(): array;
}
