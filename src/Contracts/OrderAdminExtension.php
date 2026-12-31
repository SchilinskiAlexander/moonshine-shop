<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;

/**
 * Zusätzliche Felder oder Komponenten in der Bestellansicht im Admin,
 * z. B. Design-Dateien (moonshine-order-files).
 *
 * Umsetzungen werden mit `$app->tag([...], OrderAdminExtension::TAG)` registriert.
 */
interface OrderAdminExtension
{
    public const string TAG = 'moonshine-shop.order-admin';

    /**
     * @return list<FieldContract|ComponentContract>
     */
    public function detailFields(): array;
}
