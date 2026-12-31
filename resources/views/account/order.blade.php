@extends(config('moonshine-shop.layout'))

@use('SchilinskiAlexander\MoonShineShop\Support\Price')

@section('title', __('moonshine-shop::account.order_title', ['number' => $order->number]))

@section('content')
    {{-- @var \SchilinskiAlexander\MoonShineShop\Models\Order $order --}}
    <h1 class="mb-4 text-2xl font-bold">{{ __('moonshine-shop::account.order_title', ['number' => $order->number]) }}</h1>
    @include('moonshine-shop::account.nav')

    <p>{{ __('moonshine-shop::account.order_summary', ['date' => $order->created_at->format('d.m.Y'), 'status' => $order->status->toString()]) }}</p>

    @if ($order->needsPayment() && $order->payment_method !== 'bacs')
        <p class="mt-4"><a href="{{ \SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl::forOrder($order, 'order.pay', ['key' => $order->order_key]) }}" class="font-semibold">{{ __('moonshine-shop::messages.payment_retry') }}</a></p>
    @endif

    @include('moonshine-shop::partials.order-items', ['order' => $order])

    {{-- Zusätzliche Abschnitte aus Plugins (z. B. Rechnungen, Design-Dateien). --}}
    @foreach ((array) config('moonshine-shop.order_view_partials', []) as $partial)
        @include($partial, ['order' => $order])
    @endforeach

    @if ($order->notes->isNotEmpty())
        <h2 class="mb-2 mt-8 text-lg font-semibold">{{ __('moonshine-shop::account.notes') }}</h2>
        @foreach ($order->notes as $note)
            <div class="mb-2 rounded border bg-white p-3 text-sm">
                <p class="text-xs text-gray-600">{{ $note->created_at->format('d.m.Y H:i') }}</p>
                <p>{!! nl2br(e($note->content)) !!}</p>
            </div>
        @endforeach
    @endif
@endsection
