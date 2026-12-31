@use('SchilinskiAlexander\MoonShineShop\Support\ChannelPrices')
@use('SchilinskiAlexander\MoonShineShop\Support\Price')
{{-- @var \SchilinskiAlexander\MoonShineShop\Models\Product $product --}}
{{-- Preis im aktuellen Kanal. Angebot oder laufende Aktion: Listenpreis durchgestrichen, daneben der aktuelle Preis (auch bei Sets).
     Jeder Betrag bleibt zusammen („29,00 €“ bricht nicht vor dem €); wird es eng (Handy), rutscht der neue Preis in die nächste Zeile. --}}
<span class="inline-flex flex-wrap items-baseline gap-x-2">
    @if (ChannelPrices::isReduced($product))
        <del class="whitespace-nowrap text-gray-500"><span class="sr-only">{{ __('moonshine-shop::shop.product.sale') }}: </span>{{ Price::format(ChannelPrices::list($product)) }}</del>
        <ins class="whitespace-nowrap font-semibold text-red-700 no-underline">{{ Price::format(ChannelPrices::display($product)) }}</ins>
    @else
        <span class="whitespace-nowrap font-semibold">{{ Price::format(ChannelPrices::display($product)) }}</span>
    @endif
</span>
