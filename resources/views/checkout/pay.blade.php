@extends(config('moonshine-shop.layout'))

@use('SchilinskiAlexander\MoonShineShop\Support\Price')

@section('title', __('moonshine-shop::messages.payment_retry'))

@section('content')
    {{-- @var \SchilinskiAlexander\MoonShineShop\Models\Order $order --}}
    <h1 class="text-2xl font-bold">{{ __('moonshine-shop::messages.payment_retry') }}</h1>
    <p class="mt-2">{{ __('moonshine-shop::messages.payment_retry_intro', ['number' => $order->number]) }}</p>

    <ul class="mt-6 space-y-1 text-sm">
        @foreach ($order->lineItems as $item)
            <li class="flex justify-between gap-2 border-b py-1">
                <span>{{ $item->name }}@if ($item->quantity > 1) × {{ $item->quantity }}@endif</span>
                <span>{{ Price::format($item->total) }}</span>
            </li>
        @endforeach
        <li class="flex justify-between gap-2 py-1 font-semibold">
            <span>{{ __('moonshine-shop::shop.cart.grand_total') }}</span>
            <span>{{ Price::format($order->total) }}</span>
        </li>
    </ul>

    <form method="post" action="{{ \SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl::forOrder($order, 'order.pay.store', ['key' => $order->order_key]) }}" class="mt-6 max-w-lg space-y-3">
        @csrf
        <fieldset>
            <legend class="font-semibold">{{ __('moonshine-shop::shop.checkout.payment') }}</legend>
            @foreach ($gateways as $gateway)
                <label class="mt-2 block rounded border p-2 text-sm">
                    <input type="radio" name="payment_method" value="{{ $gateway->id() }}" required @checked($order->payment_method === $gateway->id() || ($loop->first && ! array_key_exists((string) $order->payment_method, $gateways)))>
                    <span class="font-medium">{{ $gateway->title() }}</span>
                    @if ($gateway->description())
                        <span class="mt-1 block text-xs text-gray-600">{{ $gateway->description() }}</span>
                    @endif
                </label>
            @endforeach
        </fieldset>
        @error('payment_method')
            <p class="text-sm text-red-700">{{ $message }}</p>
        @enderror
        <button type="submit" class="w-full rounded bg-blue-700 px-4 py-3 font-semibold text-white hover:bg-blue-800">
            {{ __('moonshine-shop::shop.checkout.place_order') }}
        </button>
    </form>
@endsection
