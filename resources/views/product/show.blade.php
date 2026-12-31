@extends(config('moonshine-shop.layout'))

@use('SchilinskiAlexander\MoonShineShop\Support\Price')

@section('title', $product->name)

@section('content')
    @php
        $images = $product->getMedia('images');
        $required = $product->bundleItems->where('is_optional', false)->where('is_hidden', false);
        $optional = $product->bundleItems->where('is_optional', true);
    @endphp

    <nav aria-label="Breadcrumb" class="mb-4 text-sm text-gray-600">
        <a href="{{ shop_route('index') }}">{{ __('moonshine-shop::shop.catalog.title') }}</a>
        @if ($primary = $product->categories->firstWhere('pivot.is_primary', true) ?? $product->categories->first())
            › <a href="{{ shop_route('category', ['path' => $primary->path()]) }}">{{ $primary->name }}</a>
        @endif
    </nav>

    <div class="grid gap-8 md:grid-cols-2">
        <div class="space-y-3">
            @forelse ($images as $image)
                <img src="{{ $image->getUrl('large') }}" alt="{{ $product->name }}" @if (! $loop->first) loading="lazy" @endif class="w-full rounded-lg border border-gray-200">
            @empty
                <div class="aspect-square rounded-lg bg-gray-100"></div>
            @endforelse
        </div>

        <div>
            <h1 class="text-3xl font-bold">{{ $product->name }}</h1>

            @include('moonshine-shop::partials.system-switch', ['product' => $product])

            <p class="mt-3 text-xl">
                @include('moonshine-shop::partials.price', ['product' => $product])
            </p>
            <p class="text-sm text-gray-600">
                @include('moonshine-shop::partials.tax-note', ['taxRate' => $taxRate])
                @if ($product->is_virtual)
                    · {{ __('moonshine-shop::shop.product.digital_note') }}
                @endif
            </p>

            @if ($product->short_description)
                <div class="prose mt-4 text-gray-800">{!! $product->html('short_description') !!}</div>
            @endif

            @if ($required->isNotEmpty())
                <h2 class="mt-6 font-semibold">{{ __('moonshine-shop::shop.product.bundle_contains') }}</h2>
                <ul class="mt-2 list-inside list-disc text-sm">
                    @foreach ($required as $part)
                        <li>{{ $part->product->name }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($configurator !== null)
                {{-- Bestellbereich eines Konfigurators (z. B. Online-Designer). --}}
                <div class="mt-6">{!! $configurator instanceof \Illuminate\Contracts\Support\Htmlable ? $configurator->toHtml() : $configurator !!}</div>
            @else
            <form method="post" action="{{ shop_route('cart.add') }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">

                @if ($optional->isNotEmpty())
                    <fieldset>
                        <legend class="font-semibold">{{ __('moonshine-shop::shop.product.bundle_optional') }}</legend>
                        @foreach ($optional as $part)
                            <label class="mt-1 flex items-center gap-2 text-sm">
                                <input type="checkbox" name="parts[]" value="{{ $part->product_id }}" @checked(in_array($part->product_id, old('parts', [])))>
                                {{ $part->product->name }} ({{ Price::format(\SchilinskiAlexander\MoonShineShop\Support\ChannelPrices::bundlePart($part)) }})
                            </label>
                        @endforeach
                    </fieldset>
                @endif

                @include('moonshine-shop::partials.option-fields', ['fields' => $fields])

                @include('moonshine-shop::partials.system-confirm', ['product' => $product])

                <div class="flex items-end gap-3">
                    @unless ($product->hasSingleQuantity())
                        <div>
                            <label for="quantity" class="block text-sm">{{ __('moonshine-shop::shop.product.quantity') }}</label>
                            <input id="quantity" type="number" name="quantity" value="{{ old('quantity', $quantityRules->min) }}" min="{{ $quantityRules->min }}" step="{{ $quantityRules->step }}"@if ($quantityRules->max !== null) max="{{ $quantityRules->max }}"@endif class="mt-1 w-24 rounded border-gray-300">
                        </div>
                    @endunless
                    <button type="submit" class="rounded bg-blue-700 px-5 py-2.5 font-semibold text-white hover:bg-blue-800">
                        {{ __('moonshine-shop::shop.product.add_to_cart') }}
                    </button>
                </div>
            </form>
            @endif

            @foreach ((array) config('moonshine-shop.product_action_partials', []) as $partial)
                <div class="mt-3">@include($partial, ['product' => $product])</div>
            @endforeach

            @if (config('moonshine-shop.tags', true) && $product->tags->isNotEmpty())
                <p class="mt-6 text-sm">
                    {{ __('moonshine-shop::shop.product.tags') }}:
                    @foreach ($product->tags as $tag)
                        <a href="{{ shop_route('tag', ['slug' => $tag->slug]) }}">{{ $tag->name }}</a>@unless ($loop->last), @endunless
                    @endforeach
                </p>
            @endif
        </div>
    </div>

    @if ($product->description)
        <section class="prose mt-10 max-w-none">
            {!! $product->html('description') !!}
        </section>
    @endif

    @if ($product->reviews->isNotEmpty())
        <section class="mt-10">
            <h2 class="text-xl font-semibold">{{ __('moonshine-shop::shop.product.reviews') }} ({{ $product->reviews->count() }})</h2>
            @foreach ($product->reviews as $review)
                <article class="mt-4 border-t pt-4">
                    <p class="font-medium">
                        <span role="img" aria-label="{{ $review->rating }} / 5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                        {{ $review->author_name }}
                    </p>
                    @if ($review->content)
                        <p class="mt-1 text-gray-800">{{ $review->content }}</p>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section class="mt-10">
            <h2 class="mb-4 text-xl font-semibold">{{ __('moonshine-shop::shop.product.related') }}</h2>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                @foreach ($related as $item)
                    @include('moonshine-shop::partials.product-card', ['product' => $item])
                @endforeach
            </div>
        </section>
    @endif
@endsection
