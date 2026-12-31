<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Carbon\CarbonInterface;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Kennzahlen für Dashboard und Bestellübersicht. Umsatz = bezahlte
 * Bestellungen (in Bearbeitung oder abgeschlossen) abzüglich Erstattungen.
 */
final class SalesStatistics
{
    public function revenueThisMonth(): int
    {
        return $this->revenueBetween(now()->startOfMonth(), now()->endOfMonth());
    }

    public function revenueThisYear(): int
    {
        return $this->revenueBetween(now()->startOfYear(), now()->endOfYear());
    }

    public function revenueBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        $orders = Order::query()
            ->whereIn('status', [OrderStatus::Processing, OrderStatus::Completed])
            ->whereBetween('created_at', [$from, $to]);

        $total = (int) (clone $orders)->sum('total');
        $refunded = (int) (clone $orders)->withSum('refunds', 'amount')->get()->sum('refunds_sum_amount');

        return $total - $refunded;
    }

    public function countByStatus(OrderStatus $status): int
    {
        return Order::query()->where('status', $status)->count();
    }

    /**
     * Betrag in Cent als „1.234,56 €“.
     */
    public static function format(int $cents): string
    {
        $currency = ShopConfig::currency();

        return number_format($cents / 100, 2, ',', '.').' '.($currency === 'EUR' ? '€' : $currency);
    }
}
