{{-- Hinweise des aktuellen Kanals (z. B. Vorschau-Balken), oben im Layout vor dem Impersonation-Balken. --}}
@php($shopChannel = app(\SchilinskiAlexander\MoonShineShop\Channels\ChannelContext::class)->current())
@foreach ($shopChannel->bannerPartials as $partial)
    @include($partial, ['channel' => $shopChannel])
@endforeach
