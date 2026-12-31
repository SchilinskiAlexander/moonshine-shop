<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use Illuminate\Database\Eloquent\Model;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Crud\QueryTags\QueryTag;

/**
 * Erweiterung der Kundenverwaltung im Admin, z. B. durch das CRM
 * (Kundenwert, Tags, Notizen, Aufgaben, Verlauf).
 *
 * Umsetzungen werden mit `$app->tag([...], CustomerAdminExtension::TAG)` registriert.
 */
interface CustomerAdminExtension
{
    public const string TAG = 'moonshine-shop.customer-admin';

    /**
     * Zusätzliche Spalten in der Kundenliste.
     *
     * @return list<FieldContract>
     */
    public function indexFields(): array;

    /**
     * Komponenten oben in der Kundenansicht, über den Feldern (z. B. Kopf mit Kennzahlen).
     *
     * @return list<ComponentContract>
     */
    public function detailHeader(Model $customer): array;

    /**
     * Zusätzliche Felder und Komponenten in der Kundenansicht.
     *
     * @return list<FieldContract|ComponentContract>
     */
    public function detailFields(): array;

    /**
     * Zusätzliche Felder im Bearbeitungsformular.
     *
     * @return list<FieldContract>
     */
    public function formFields(): array;

    /**
     * Schnellfilter über der Kundenliste.
     *
     * @return list<QueryTag>
     */
    public function queryTags(): array;

    /**
     * Zusätzliche Filter der Kundenliste.
     *
     * @return list<FieldContract>
     */
    public function filters(): array;
}
