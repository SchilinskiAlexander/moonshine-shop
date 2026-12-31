@extends(config('moonshine-shop.layout'))

@use('SchilinskiAlexander\MoonShineShop\Support\Price')

@section('title', __('moonshine-shop::shop.thanks.title'))

@section('content')
    {{-- @var \SchilinskiAlexander\MoonShineShop\Models\Order $order --}}
    <h1 class="text-2xl font-bold">{{ __('moonshine-shop::shop.thanks.title') }}</h1>
    <p class="mt-2">{{ __('moonshine-shop::shop.thanks.intro', ['number' => $order->number, 'email' => $order->email]) }}</p>

    <dl class="mt-6 grid gap-2 text-sm sm:grid-cols-4">
        <div><dt class="text-gray-600">{{ __('moonshine-shop::shop.thanks.number') }}</dt><dd class="font-semibold">{{ $order->number }}</dd></div>
        <div><dt class="text-gray-600">{{ __('moonshine-shop::shop.thanks.date') }}</dt><dd class="font-semibold">{{ $order->created_at->format('d.m.Y') }}</dd></div>
        <div><dt class="text-gray-600">{{ __('moonshine-shop::shop.thanks.total') }}</dt><dd class="font-semibold">{{ Price::format($order->total) }}</dd></div>
        <div><dt class="text-gray-600">{{ __('moonshine-shop::shop.thanks.payment') }}</dt><dd class="font-semibold">{{ $order->payment_method_title }}</dd></div>
    </dl>

    @if ($order->needsPayment() && $order->payment_method !== 'bacs')
        <p class="mt-6 rounded-lg border border-yellow-300 bg-yellow-50 p-4">
            {{ __('moonshine-shop::messages.payment_retry_intro', ['number' => $order->number]) }}
            <a href="{{ \SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl::forOrder($order, 'order.pay', ['key' => $order->order_key]) }}" class="ml-1 font-semibold">{{ __('moonshine-shop::messages.payment_retry') }}</a>
        </p>
    @endif

    @if ($bank !== null && filled($bank['iban'] ?? null))
        <section class="mt-6 rounded-lg border border-blue-200 bg-blue-50 p-4">
            <p>{{ __('moonshine-shop::shop.payment.bacs.instructions', ['total' => Price::format($order->total), 'number' => $order->number]) }}</p>
            <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 text-sm">
                @foreach (['account_holder', 'iban', 'bic', 'bank'] as $key)
                    @if (filled($bank[$key] ?? null))
                        <dt>{{ __('moonshine-shop::shop.payment.bacs.'.$key) }}</dt>
                        <dd class="font-mono">{{ $bank[$key] }}</dd>
                    @endif
                @endforeach
            </dl>
        </section>
    @endif

    @include('moonshine-shop::partials.order-items', ['order' => $order])

    {{-- Zusätzliche Abschnitte aus Plugins (z. B. Rechnungen, Design-Dateien). --}}
    @foreach ((array) config('moonshine-shop.order_view_partials', []) as $partial)
        @include($partial, ['order' => $order])
    @endforeach
@endsection
