@extends(config('moonshine-shop.layout'))

@use('SchilinskiAlexander\MoonShineShop\Support\Price')

@section('title', __('moonshine-shop::shop.cart.title'))

@section('content')
    {{-- @var \SchilinskiAlexander\MoonShineShop\Cart\CartSummary $summary --}}
    <h1 class="mb-6 text-2xl font-bold">{{ __('moonshine-shop::shop.cart.title') }}</h1>

    @if ($summary->isEmpty())
        <p>{{ __('moonshine-shop::shop.cart.empty') }}</p>
        <p class="mt-4"><a href="{{ shop_route('index') }}">{{ __('moonshine-shop::shop.cart.continue') }}</a></p>
    @else
        <div class="grid gap-8 lg:grid-cols-[1fr_20rem]">
            <form method="post" action="{{ shop_route('cart.update') }}">
                @csrf
                @method('patch')
                <table class="w-full text-left text-sm">
                    <thead class="border-b">
                        <tr>
                            <th scope="col" class="py-2">{{ __('moonshine-shop::shop.cart.product') }}</th>
                            <th scope="col" class="py-2">{{ __('moonshine-shop::shop.cart.price') }}</th>
                            <th scope="col" class="py-2">{{ __('moonshine-shop::shop.cart.quantity') }}</th>
                            <th scope="col" class="py-2 text-right">{{ __('moonshine-shop::shop.cart.total') }}</th>
                            <th scope="col" class="py-2"><span class="sr-only">{{ __('moonshine-shop::shop.cart.remove') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary->lines as $line)
                            <tr class="border-b align-top">
                                <td class="py-3">
                                    <a href="{{ shop_route('product', ['slug' => $line->product->slug]) }}" class="font-medium">{{ $line->product->name }}</a>
                                    @if ($line->children !== [])
                                        <ul class="mt-1 text-xs text-gray-600">
                                            @foreach ($line->children as $child)
                                                <li>└ {{ $child->product->name }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if ($line->options !== [])
                                        <dl class="mt-1 text-xs text-gray-600">
                                            @foreach ($line->options as $label => $value)
                                                <div><dt class="inline">{{ $label }}:</dt> <dd class="inline">{{ $value }}</dd></div>
                                            @endforeach
                                        </dl>
                                    @endif
                                    @include('moonshine-shop::partials.line-fees', ['fees' => array_map(static fn ($fee): array => $fee->toArray(), $line->fees)])
                                    @include('moonshine-shop::partials.line-extras', ['meta' => $line->item?->meta ?? [], 'context' => 'cart', 'productId' => $line->product->id])
                                </td>
                                <td class="py-3">{{ Price::format($line->unitPrice) }}</td>
                                <td class="py-3">
                                    @if ($line->product->hasSingleQuantity())
                                        1
                                    @else
                                        <label class="sr-only" for="qty-{{ $line->item?->id }}">{{ __('moonshine-shop::shop.cart.quantity') }}</label>
                                        <input id="qty-{{ $line->item?->id }}" type="number" min="0" step="{{ $line->rules?->step ?? 1 }}"@if ($line->rules?->max !== null) max="{{ $line->rules->max }}"@endif name="quantities[{{ $line->item?->id }}]" value="{{ $line->quantity }}" class="w-20 rounded border-gray-300">
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    @if ($line->discount > 0)
                                        <del class="text-gray-500">{{ Price::format($line->subtotal()) }}</del><br>
                                    @endif
                                    {{ Price::format($line->total()) }}
                                </td>
                                <td class="py-3 text-right">
                                    <button type="submit" form="remove-{{ $line->item?->id }}" class="text-red-700" aria-label="{{ __('moonshine-shop::shop.cart.remove') }}: {{ $line->product->name }}">×</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="mt-4 flex justify-between">
                    <a href="{{ shop_route('index') }}">{{ __('moonshine-shop::shop.cart.continue') }}</a>
                    <button type="submit" class="rounded border px-4 py-2">{{ __('moonshine-shop::shop.cart.update') }}</button>
                </div>
            </form>

            @foreach ($summary->lines as $line)
                <form id="remove-{{ $line->item?->id }}" method="post" action="{{ shop_route('cart.remove', ['item' => $line->item?->id]) }}" class="hidden">
                    @csrf
                    @method('delete')
                </form>
            @endforeach

            <aside class="h-fit rounded-lg border p-4">
                @include('moonshine-shop::partials.totals', ['summary' => $summary, 'removableCoupons' => true])

                {{-- Gutscheine nur in Kanälen mit Aktionen. --}}
                @if (app(\SchilinskiAlexander\MoonShineShop\Channels\ChannelContext::class)->current()->promotions)
                <form method="post" action="{{ shop_route('cart.coupon') }}" class="mt-4">
                    @csrf
                    <label for="coupon" class="block text-sm">{{ __('moonshine-shop::shop.cart.coupon') }}</label>
                    <div class="mt-1 flex gap-2">
                        <input id="coupon" name="code" value="{{ old('code') }}" class="w-full rounded border-gray-300" @error('code') aria-invalid="true" aria-describedby="coupon-error" @enderror>
                        <button type="submit" class="rounded border px-3">{{ __('moonshine-shop::shop.cart.coupon_apply') }}</button>
                    </div>
                    @error('code')
                        <p id="coupon-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </form>
                @endif

                <a href="{{ shop_route('checkout') }}" class="mt-4 block rounded bg-blue-700 px-4 py-2.5 text-center font-semibold text-white no-underline hover:bg-blue-800">
                    {{ __('moonshine-shop::shop.cart.checkout') }}
                </a>

                @foreach ((array) config('moonshine-shop.cart_action_partials', []) as $partial)
                    @include($partial, ['summary' => $summary])
                @endforeach
            </aside>
        </div>
    @endif
@endsection
