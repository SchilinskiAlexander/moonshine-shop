<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Contracts\View\View;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Bestätigungsseite nach dem Checkout. Zugriff nur über den geheimen Bestellschlüssel.
 */
final class OrderReceivedController
{
    public function show(string $key): View
    {
        $order = Order::query()->where('order_key', $key)->with('lineItems.children')->firstOrFail();

        return view('moonshine-shop::checkout.received', [
            'order' => $order,
            'bank' => $order->payment_method === 'bacs' ? (array) config('moonshine-shop.payments.bacs') : null,
        ]);
    }
}
