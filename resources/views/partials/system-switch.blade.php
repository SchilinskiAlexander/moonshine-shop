{{-- Systemwahl auf der Produktseite: Varianten je System und Warnung bei abweichendem gewähltem System.
     Erwartet $product. --}}
@php
    $system = \SchilinskiAlexander\MoonShineShop\Support\Systems::of($product);
@endphp

@if ($system !== null)
    @php
        $variants = \SchilinskiAlexander\MoonShineShop\Support\Systems::variants($product);
    @endphp

    <div class="mt-4">
        <p class="font-semibold">{{ __('moonshine-shop::shop.system.choose') }}</p>
        <ul class="mt-2 flex flex-wrap gap-2">
            @foreach (\SchilinskiAlexander\MoonShineShop\Support\Systems::all() as $item)
                @php($variant = collect($variants)->first(static fn (array $v): bool => $v['system']->is($item)))
                <li>
                    @if ($variant && $variant['current'])
                        <span aria-current="true" class="inline-block rounded border-2 border-gray-900 bg-gray-900 px-3 py-1.5 font-semibold text-white">{{ $item->name }}</span>
                    @elseif ($variant)
                        <a href="{{ shop_route('product', ['slug' => $variant['product']->slug]) }}" class="inline-block rounded border-2 border-gray-300 px-3 py-1.5">{{ $item->name }}</a>
                    @else
                        <span class="inline-block rounded border border-dashed border-gray-300 px-3 py-1.5 text-gray-500 line-through">{{ $item->name }}</span>
                    @endif
                </li>
            @endforeach
        </ul>

    </div>
@endif
