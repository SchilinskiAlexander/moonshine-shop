<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentGatewayRegistry;

/**
 * Offene Bestellung (erneut) bezahlen, z. B. nach abgebrochener PayPal-Zahlung.
 * Zugriff nur über den geheimen Bestellschlüssel.
 */
final class OrderPayController
{
    public function __construct(private readonly PaymentGatewayRegistry $gateways) {}

    public function show(string $key): View|RedirectResponse
    {
        $order = $this->find($key);

        if (! $order->needsPayment()) {
            return redirect()->to(ChannelUrl::forOrder($order, 'order.received', ['key' => $order->order_key]))
                ->with('success', __('moonshine-shop::messages.already_paid'));
        }

        return view('moonshine-shop::checkout.pay', [
            'order' => $order,
            'gateways' => $this->gateways->availableFor($order),
        ]);
    }

    public function store(Request $request, string $key): RedirectResponse
    {
        $order = $this->find($key);

        if (! $order->needsPayment()) {
            return redirect()->to(ChannelUrl::forOrder($order, 'order.received', ['key' => $order->order_key]));
        }

        $available = $this->gateways->availableFor($order);
        $data = $request->validate(['payment_method' => ['required', Rule::in(array_keys($available))]]);
        $gateway = $available[$data['payment_method']];

        $order->forceFill([
            'payment_method' => $gateway->id(),
            'payment_method_title' => $gateway->title(),
        ])->save();

        $result = $gateway->process($order);

        return redirect()->away($result->redirectUrl ?? ChannelUrl::forOrder($order, 'order.received', ['key' => $order->order_key]));
    }

    private function find(string $key): Order
    {
        return Order::query()->where('order_key', $key)->with('lineItems')->firstOrFail();
    }
}
