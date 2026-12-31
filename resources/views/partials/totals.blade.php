@use('SchilinskiAlexander\MoonShineShop\Support\Price')
{{-- @var \SchilinskiAlexander\MoonShineShop\Cart\CartSummary $summary --}}
<dl class="space-y-1 text-sm">
    <div class="flex justify-between">
        <dt>{{ __('moonshine-shop::shop.cart.subtotal') }}</dt>
        <dd>{{ Price::format($summary->subtotal()) }}</dd>
    </div>

    @if ($summary->ruleDiscount > 0)
        <div class="flex justify-between text-green-800">
            <dt>{{ __('moonshine-shop::shop.cart.discount') }}</dt>
            <dd>−{{ Price::format($summary->ruleDiscount) }}</dd>
        </div>
    @endif

    @foreach ($summary->coupons as $code => $applied)
        <div class="flex justify-between text-green-800">
            <dt>
                {{ __('moonshine-shop::shop.cart.coupon') }}: {{ strtoupper($code) }}
                @if (! empty($removableCoupons))
                    <button type="submit" form="remove-coupon-{{ $loop->index }}" class="ml-1 text-xs text-red-700 underline">{{ __('moonshine-shop::shop.cart.coupon_remove') }}</button>
                @endif
            </dt>
            <dd>−{{ Price::format($applied['discount']) }}</dd>
        </div>
    @endforeach

    {{-- Netto-Kanal: Steuer wird vor der Gesamtsumme aufgeschlagen. --}}
    @if (! $summary->pricesIncludeTax)
        @foreach ($summary->taxByRate() as $rate => $amount)
            @if ($rate > 0)
                <div class="flex justify-between">
                    <dt>{{ __('moonshine-shop::shop.cart.tax_excluded', ['rate' => Price::percent($rate)]) }}</dt>
                    <dd>{{ Price::format($amount) }}</dd>
                </div>
            @endif
        @endforeach
    @endif

    <div class="flex justify-between border-t pt-2 text-base font-semibold">
        <dt>{{ __('moonshine-shop::shop.cart.grand_total') }}</dt>
        <dd>{{ Price::format($summary->total()) }}</dd>
    </div>

    @if ($summary->pricesIncludeTax)
        @foreach ($summary->taxByRate() as $rate => $amount)
            @if ($rate > 0)
                <div class="flex justify-between text-xs text-gray-600">
                    <dt>{{ __('moonshine-shop::shop.cart.tax_included', ['rate' => Price::percent($rate)]) }}</dt>
                    <dd>{{ Price::format($amount) }}</dd>
                </div>
            @endif
        @endforeach
    @endif

    @if ($summary->taxExemption !== null)
        <div class="text-xs text-gray-600">{{ __('moonshine-shop::shop.tax_exemption.'.$summary->taxExemption) }}</div>
    @elseif (\SchilinskiAlexander\MoonShineShop\Support\ShopConfig::smallBusiness())
        <div class="text-xs text-gray-600">{{ __('moonshine-shop::shop.tax.small_business') }}</div>
    @endif
</dl>

@if (! empty($removableCoupons))
    @foreach ($summary->coupons as $code => $applied)
        <form id="remove-coupon-{{ $loop->index }}" method="post" action="{{ shop_route('cart.coupon.remove', ['code' => $code]) }}" class="hidden">
            @csrf
            @method('delete')
        </form>
    @endforeach
@endif
