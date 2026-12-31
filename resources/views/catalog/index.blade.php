@extends(config('moonshine-shop.layout'))

@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $products */
    $heading = $category?->name ?? $tag?->name ?? __('moonshine-shop::shop.catalog.title');
@endphp

@section('title', $heading)

@section('content')
    <div class="grid gap-8 md:grid-cols-[14rem_1fr]">
        <aside aria-labelledby="catalog-categories">
            <h2 id="catalog-categories" class="mb-2 font-semibold">{{ __('moonshine-shop::shop.catalog.categories') }}</h2>
            <ul class="space-y-1 text-sm">
                @foreach ($categories as $root)
                    <li>
                        <a href="{{ shop_route('category', ['path' => $root->path()]) }}" @class(['font-semibold' => $category?->id === $root->id])>{{ $root->name }}</a>
                        @if ($root->children->isNotEmpty())
                            <ul class="ml-3 mt-1 space-y-1">
                                @foreach ($root->children as $child)
                                    <li>
                                        <a href="{{ shop_route('category', ['path' => $root->path().'/'.$child->slug]) }}" @class(['font-semibold' => $category?->id === $child->id])>{{ $child->name }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </aside>

        <section>
            <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold">{{ $heading }}</h1>
                    @if ($category?->description)
                        <div class="prose mt-2 text-gray-700">{!! $category->descriptionHtml() !!}</div>
                    @endif
                </div>

                <form method="get" class="text-sm">
                    <label for="sort" class="mr-2">{{ __('moonshine-shop::shop.catalog.sort.label') }}</label>
                    <select id="sort" name="sort" onchange="this.form.submit()" class="rounded border-gray-300">
                        @foreach (['newest', 'price_asc', 'price_desc', 'name'] as $option)
                            <option value="{{ $option }}" @selected($sort === $option)>{{ __('moonshine-shop::shop.catalog.sort.'.$option) }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit">OK</button></noscript>
                </form>
            </div>

            @if ($products->isEmpty())
                <p>{{ __('moonshine-shop::shop.catalog.empty') }}</p>
            @else
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($products as $product)
                        @include('moonshine-shop::partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                <div class="mt-6">{{ $products->links() }}</div>
            @endif
        </section>
    </div>
@endsection
