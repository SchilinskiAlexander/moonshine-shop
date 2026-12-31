<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Checkout;

use Illuminate\Support\Facades\DB;
use SchilinskiAlexander\MoonShineShop\Cart\CartException;
use SchilinskiAlexander\MoonShineShop\Cart\CartLine;
use SchilinskiAlexander\MoonShineShop\Cart\CartPricer;
use SchilinskiAlexander\MoonShineShop\Cart\LineFee;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Enums\PaymentStatus;
use SchilinskiAlexander\MoonShineShop\Events\CartItemConvertedToOrderItem;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\OrderItem;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentGatewayRegistry;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentResult;
use SchilinskiAlexander\MoonShineShop\Support\Sequence;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

/**
 * Legt aus einem Warenkorb eine Bestellung an und startet die Zahlung.
 *
 * Preise, Namen und Personalisierung werden als Momentaufnahme gespeichert,
 * spätere Änderungen am Produkt wirken sich nicht auf die Bestellung aus.
 */
final readonly class OrderCreator
{
    public function __construct(
        private CartPricer $pricer,
        private PaymentGatewayRegistry $gateways,
    ) {}

    /**
     * @return array{order: Order, payment: PaymentResult}
     *
     * @throws CartException
     */
    public function create(Cart $cart, CheckoutData $data): array
    {
        $channel = app(ChannelContext::class)->current();
        $summary = $this->pricer->price($cart, $data->country(), $data->email, $data->userId, $data->billing);

        if ($summary->isEmpty()) {
            throw CartException::because('empty');
        }

        if ($summary->couponErrors !== []) {
            throw new CartException(implode(' ', $summary->couponErrors));
        }

        // Nur Zahlarten des Kanals.
        $gateway = $this->gateways->forChannel($channel)[$data->paymentMethod]
            ?? throw CartException::because('payment_unavailable');

        $order = DB::transaction(function () use ($summary, $data, $gateway, $channel): Order {
            /** @var Order $order */
            $order = Order::query()->create([
                'number' => $this->nextNumber($channel),
                'channel' => $channel->key,
                'user_id' => $data->userId,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Unpaid,
                'email' => mb_strtolower($data->email),
                'billing' => $data->billing,
                'billing_country' => $data->country(),
                'currency' => ShopConfig::currency(),
                'subtotal' => $summary->subtotal(),
                'discount_total' => $summary->discountTotal(),
                'tax_total' => $summary->taxTotal(),
                'total' => $summary->total(),
                'prices_include_tax' => $summary->pricesIncludeTax,
                'tax_exemption' => $summary->taxExemption,
                'payment_method' => $gateway->id(),
                'payment_method_title' => $gateway->title(),
                'customer_note' => $data->customerNote,
                'consents' => $data->consents !== [] ? $data->consents : null,
                'locale' => $data->locale,
                'ip' => $data->ip,
                'user_agent' => $data->userAgent !== null ? mb_substr($data->userAgent, 0, 255) : null,
            ]);

            foreach ($summary->lines as $line) {
                $this->createItem($order, $line);
            }

            foreach ($summary->coupons as $code => ['coupon' => $coupon, 'discount' => $discount]) {
                $this->redeemCoupon($order, $coupon, $code, $discount, $data);
            }

            return $order;
        });

        event(new OrderPlaced($order));

        return ['order' => $order, 'payment' => $gateway->process($order)];
    }

    private function createItem(Order $order, CartLine $line, ?OrderItem $parent = null): void
    {
        /** @var OrderItem $item */
        $item = $order->items()->create([
            'parent_item_id' => $parent?->id,
            'product_id' => $line->product->id,
            'name' => $line->product->name,
            'sku' => $line->product->sku,
            'quantity' => $line->quantity,
            'unit_price' => $line->unitPrice,
            'subtotal' => $line->subtotal(),
            'discount' => $line->discount,
            'tax_rate' => $line->taxRate,
            'tax_amount' => $line->taxAmount,
            'total' => $line->grandTotal(),
            'options' => $line->options !== [] ? $line->options : null,
            'fees' => $line->fees !== [] ? array_map(static fn (LineFee $fee): array => $fee->toArray(), $line->fees) : null,
            'meta' => $line->item?->meta,
        ]);

        if ($line->item !== null) {
            event(new CartItemConvertedToOrderItem($line->item, $item));
        }

        foreach ($line->children as $child) {
            $this->createItem($order, $child, $item);
        }

        $line->product->increment('sales_count', $line->quantity);
    }

    private function redeemCoupon(Order $order, Coupon $coupon, string $code, int $discount, CheckoutData $data): void
    {
        $order->coupons()->create([
            'coupon_id' => $coupon->id,
            'code' => $code,
            'discount' => $discount,
        ]);

        $coupon->usages()->create([
            'order_id' => $order->id,
            'user_id' => $data->userId,
            'email' => mb_strtolower($data->email),
        ]);

        $coupon->increment('used_count');
    }

    /**
     * Eine gemeinsame Folge für alle Kanäle; das Präfix kann der Kanal festlegen.
     */
    private function nextNumber(Channel $channel): string
    {
        $number = Sequence::next('order_number', (int) config('moonshine-shop.order_number.start', 1));

        return ($channel->orderNumberPrefix ?? (string) config('moonshine-shop.order_number.prefix', '')).$number;
    }
}
