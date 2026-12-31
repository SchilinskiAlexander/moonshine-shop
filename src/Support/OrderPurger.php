<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use SchilinskiAlexander\MoonShineShop\Events\OrderPurging;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\CouponUsage;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Löscht eine Bestellung endgültig, als hätte es sie nie gegeben – gedacht für
 * Testbestellungen. Echte Bestellungen werden storniert, nicht gelöscht.
 *
 * - Plugins räumen über {@see OrderPurging} ihre Daten auf (Lager, Rechnungen …).
 * - Verkaufszähler der Produkte und Gutschein-Nutzungen werden zurückgesetzt.
 * - Positionen, Notizen, Erstattungen und Gutscheinzeilen werden mitgelöscht.
 * - Der Kunde wird nur gelöscht, wenn sein Konto mit dieser Bestellung angelegt
 *   wurde und er keine weitere Bestellung hat.
 * - War es die zuletzt vergebene Bestellnummer, wird sie wieder frei.
 */
final class OrderPurger
{
    /** Konten, die so kurz vor der Bestellung angelegt wurden, gehören zu ihr. */
    private const int ACCOUNT_WINDOW_SECONDS = 120;

    public function purge(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            event(new OrderPurging($order));

            $this->resetSalesCounts($order);
            $this->releaseCoupons($order);

            $customer = $order->user;
            $sequence = $this->sequenceOf($order);

            // Ausdrücklich statt per Fremdschlüssel, damit nichts verwaist zurückbleibt.
            foreach (['shop_order_notes', 'shop_order_refunds', 'shop_order_coupons'] as $table) {
                DB::table($table)->where('order_id', $order->id)->delete();
            }
            DB::table('shop_order_items')->where('order_id', $order->id)->whereNotNull('parent_item_id')->delete();
            DB::table('shop_order_items')->where('order_id', $order->id)->delete();

            $order->delete();

            if ($customer instanceof Model && $this->belongsOnlyTo($customer, $order)) {
                $customer->delete();
            }

            if ($sequence !== null) {
                Sequence::release('order_number', $sequence);
            }
        });
    }

    private function resetSalesCounts(Order $order): void
    {
        foreach ($order->lineItems()->whereNotNull('product_id')->get() as $item) {
            Product::query()->whereKey($item->product_id)->update([
                'sales_count' => DB::raw('CASE WHEN sales_count > '.(int) $item->quantity.' THEN sales_count - '.(int) $item->quantity.' ELSE 0 END'),
            ]);
        }
    }

    private function releaseCoupons(Order $order): void
    {
        $usages = CouponUsage::query()->where('order_id', $order->id)->get();

        foreach ($usages as $usage) {
            Coupon::query()->whereKey($usage->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
            $usage->delete();
        }
    }

    /**
     * Laufende Nummer aus „Präfix + Zahl“, sonst null (z. B. importierte Nummern).
     */
    private function sequenceOf(Order $order): ?int
    {
        $prefix = (string) config('moonshine-shop.order_number.prefix', '');
        $number = (string) $order->number;

        if ($number === '' || ($prefix !== '' && ! str_starts_with($number, $prefix))) {
            return null;
        }

        $rest = substr($number, \strlen($prefix));

        return ctype_digit($rest) ? (int) $rest : null;
    }

    private function belongsOnlyTo(Model $customer, Order $order): bool
    {
        $createdAt = $customer->getAttribute('created_at');

        if ($createdAt === null || $createdAt->lt($order->created_at->copy()->subSeconds(self::ACCOUNT_WINDOW_SECONDS))) {
            return false;
        }

        return ! Order::query()->where('user_id', $customer->getKey())->exists();
    }
}
