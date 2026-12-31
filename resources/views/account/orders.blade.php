@extends(config('moonshine-shop.layout'))

@section('title', __('moonshine-shop::account.orders'))

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ __('moonshine-shop::account.orders') }}</h1>
    @include('moonshine-shop::account.nav')

    @include('moonshine-shop::account.partials.orders-table', ['orders' => $orders])

    <div class="mt-6">{{ $orders->links() }}</div>
@endsection
