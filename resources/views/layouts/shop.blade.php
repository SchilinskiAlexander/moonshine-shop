{{-- Schlichtes Standard-Layout des Plugins. Die App ersetzt es über die Einstellung `moonshine-shop.layout`. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <style nonce="{{ shop_csp_nonce() }}">
        body { font-family: system-ui, sans-serif; margin: 0 auto; max-width: 72rem; padding: 1rem; color: #1f2937; }
        a { color: #2563eb; }
        img { max-width: 100%; height: auto; }
    </style>
</head>
<body>
    @include('moonshine-shop::partials.channel-banners')
    @include('moonshine-shop::partials.impersonation-banner')
    <header>
        <a href="{{ shop_route('index') }}">{{ config('app.name') }}</a>
        · <a href="{{ shop_route('cart') }}">{{ __('moonshine-shop::shop.cart.title') }} ({{ app(\SchilinskiAlexander\MoonShineShop\Cart\CartManager::class)->count() }})</a>
    </header>
    <main>
        @include('moonshine-shop::partials.messages')
        @yield('content')
    </main>
</body>
</html>
