@use('SchilinskiAlexander\MoonShineShop\Support\Price')
{{-- Positionen und Summen einer Bestellung (Bestätigungsseite, Kundenkonto). --}}
<table class="mt-6 w-full text-left text-sm">
    <tbody>
        @foreach ($order->lineItems as $item)
            <tr class="border-b align-top">
                <td class="py-2">
                    {{ $item->name }}@if ($item->quantity > 1) × {{ $item->quantity }}@endif
                    @foreach ($item->children as $child)
                        <div class="text-xs text-gray-600">└ {{ $child->name }}</div>
                    @endforeach
                    @foreach ($item->options ?? [] as $label => $value)
                        <div class="text-xs text-gray-600">{{ $label }}: {{ is_scalar($value) ? $value : '' }}</div>
                    @endforeach
                    @include('moonshine-shop::partials.line-fees', ['fees' => $item->fees ?? []])
                    @include('moonshine-shop::partials.line-extras', ['meta' => $item->meta ?? [], 'context' => 'order', 'productId' => $item->product_id])
                </td>
                <td class="py-2 text-right">{{ Price::format($item->total) }}</td>
            </tr>
        @endforeach
        @if ($order->discount_total > 0)
            <tr><td class="py-1">{{ __('moonshine-shop::shop.cart.discount') }}</td><td class="py-1 text-right">−{{ Price::format($order->discount_total) }}</td></tr>
        @endif
        @php($showTax = $order->tax_exemption === null && $order->tax_total > 0)
        @if ($showTax && ! $order->prices_include_tax)
            <tr><td class="py-1">{{ __('moonshine-shop::mail.tax_excluded') }}</td><td class="py-1 text-right">{{ Price::format($order->tax_total) }}</td></tr>
        @endif
        <tr class="font-semibold"><td class="py-2">{{ __('moonshine-shop::shop.cart.grand_total') }}</td><td class="py-2 text-right">{{ Price::format($order->total) }}</td></tr>
        @if ($showTax && $order->prices_include_tax)
            <tr class="text-xs text-gray-600"><td>{{ __('moonshine-shop::mail.tax_included') }}</td><td class="text-right">{{ Price::format($order->tax_total) }}</td></tr>
        @endif
        @if ($order->tax_exemption !== null)
            <tr class="text-xs text-gray-600"><td colspan="2">{{ __('moonshine-shop::shop.tax_exemption.'.$order->tax_exemption) }}</td></tr>
        @endif
    </tbody>
</table>
