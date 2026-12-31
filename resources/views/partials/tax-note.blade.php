{{-- Steuerhinweis zu Preisen im aktuellen Kanal: inkl./zzgl. MwSt. oder Kleinunternehmer-Hinweis (§ 19 UStG).
     $taxRate: Steuersatz in Basispunkten (0 = unbekannt bzw. keiner). --}}
@php
    $taxChannel = app(\SchilinskiAlexander\MoonShineShop\Channels\ChannelContext::class)->current();
    $taxRate = (int) ($taxRate ?? 0);
    $taxPercent = \SchilinskiAlexander\MoonShineShop\Support\Price::percent($taxRate);
@endphp
@if (\SchilinskiAlexander\MoonShineShop\Support\ShopConfig::smallBusiness())
    {{ __('moonshine-shop::shop.tax.small_business') }}
@elseif ($taxChannel->pricesIncludeTax)
    {{ $taxRate > 0 ? __('moonshine-shop::shop.cart.tax_included', ['rate' => $taxPercent]) : __('moonshine-shop::shop.product.price_note') }}
@else
    {{ $taxRate > 0 ? __('moonshine-shop::shop.cart.tax_excluded', ['rate' => $taxPercent]) : __('moonshine-shop::shop.product.price_note_net') }}
@endif
