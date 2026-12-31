@use('SchilinskiAlexander\MoonShineShop\Support\Price')
@if ($orders->isEmpty())
    <p>{{ __('moonshine-shop::account.no_orders') }} <a href="{{ shop_route('index') }}">{{ __('moonshine-shop::shop.cart.continue') }}</a></p>
@else
    <table class="w-full text-left text-sm">
        <thead class="border-b">
            <tr>
                <th scope="col" class="py-2">{{ __('moonshine-shop::shop.thanks.number') }}</th>
                <th scope="col" class="py-2">{{ __('moonshine-shop::shop.thanks.date') }}</th>
                <th scope="col" class="py-2">{{ __('moonshine-shop::account.status') }}</th>
                <th scope="col" class="py-2 text-right">{{ __('moonshine-shop::shop.thanks.total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $order)
                <tr class="border-b">
                    <td class="py-2"><a href="{{ shop_route('account.order', ['number' => $order->number]) }}">{{ $order->number }}</a></td>
                    <td class="py-2">{{ $order->created_at->format('d.m.Y') }}</td>
                    <td class="py-2">{{ $order->status->toString() }}</td>
                    <td class="py-2 text-right">{{ Price::format($order->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
