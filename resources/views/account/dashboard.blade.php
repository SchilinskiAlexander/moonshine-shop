@extends(config('moonshine-shop.layout'))

@section('title', __('moonshine-shop::account.title'))

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ __('moonshine-shop::account.title') }}</h1>
    @include('moonshine-shop::account.nav')

    <p>{{ __('moonshine-shop::account.welcome', ['name' => $user->name]) }}</p>

    <h2 class="mb-3 mt-8 text-lg font-semibold">{{ __('moonshine-shop::account.recent_orders') }}</h2>
    @include('moonshine-shop::account.partials.orders-table', ['orders' => $orders])

    @if ($orders->isNotEmpty())
        <p class="mt-4 text-sm"><a href="{{ shop_route('account.orders') }}">{{ __('moonshine-shop::account.all_orders') }}</a></p>
    @endif
@endsection
