@php
    /** @var \SchilinskiAlexander\MoonShineShop\Models\Product $product */
    $url = shop_route('product', ['slug' => $product->slug]);
    $image = $product->getFirstMediaUrl('images', 'thumb');
@endphp
<article class="flex flex-col overflow-hidden rounded-lg border border-gray-200 bg-white">
    <a href="{{ $url }}" class="block aspect-square bg-gray-100">
        @if ($image !== '')
            <img src="{{ $image }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-contain">
        @endif
    </a>
    <div class="flex flex-1 flex-col gap-1 p-3">
        <h2 class="text-base font-medium">
            <a href="{{ $url }}" class="text-gray-900 no-underline hover:underline">{{ $product->name }}</a>
        </h2>
        <div class="mt-auto flex items-center justify-between gap-2">
            @include('moonshine-shop::partials.price', ['product' => $product])
            @foreach ((array) config('moonshine-shop.product_card_partials', []) as $partial)
                @include($partial, ['product' => $product])
            @endforeach
        </div>
    </div>
</article>
