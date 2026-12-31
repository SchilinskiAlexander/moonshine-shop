<nav aria-label="{{ __('moonshine-shop::account.title') }}" class="mb-6 border-b pb-3">
    <ul class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
        <li><a href="{{ shop_route('account') }}" @if (\SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl::is('account')) aria-current="page" class="font-semibold" @endif>{{ __('moonshine-shop::account.dashboard') }}</a></li>
        <li><a href="{{ shop_route('account.orders') }}" @if (\SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl::is('account.order*')) aria-current="page" class="font-semibold" @endif>{{ __('moonshine-shop::account.orders') }}</a></li>
        <li><a href="{{ shop_route('account.details') }}" @if (\SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl::is('account.details')) aria-current="page" class="font-semibold" @endif>{{ __('moonshine-shop::account.details') }}</a></li>
        @foreach ((array) config('moonshine-shop.account_nav_partials', []) as $partial)
            @include($partial)
        @endforeach
        <li class="ml-auto">
            <form method="post" action="{{ shop_route('account.logout') }}">
                @csrf
                <button type="submit" class="underline">{{ __('moonshine-shop::account.logout') }}</button>
            </form>
        </li>
    </ul>
</nav>
