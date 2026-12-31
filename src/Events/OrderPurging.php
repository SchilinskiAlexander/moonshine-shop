<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Events;

use Illuminate\Foundation\Events\Dispatchable;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Eine Bestellung wird endgültig gelöscht (z. B. Testbestellung).
 *
 * Wird innerhalb der Lösch-Transaktion ausgelöst, solange Bestellung und
 * Positionen noch existieren. Plugins entfernen hier ihre eigenen Daten zur
 * Bestellung (Lagerbuchungen, Rechnungen, CRM-Einträge …). Eine Ausnahme
 * bricht das Löschen vollständig ab.
 */
final class OrderPurging
{
    use Dispatchable;

    public function __construct(public readonly Order $order) {}
}
