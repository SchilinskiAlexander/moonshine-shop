@use('SchilinskiAlexander\MoonShineShop\Support\Price')
@use('SchilinskiAlexander\MoonShineShop\Mail\ShopMailType')
@use('SchilinskiAlexander\MoonShineShop\Support\FirstName')
@use('SchilinskiAlexander\MoonShineShop\Support\MailSignature')
<x-mail::message>
# {{ __("moonshine-shop::mail.{$type->value}.heading", ['number' => $order->number]) }}

@if ($type !== ShopMailType::NewOrderAdmin)
@php($firstName = FirstName::normalize($order->billing['first_name'] ?? null))
{{ $firstName !== null ? __('moonshine-shop::mail.greeting', ['name' => $firstName]) : __('moonshine-shop::mail.greeting_anonymous') }}
@endif

{{ __("moonshine-shop::mail.{$type->value}.intro", ['number' => $order->number, 'date' => $order->created_at->format('d.m.Y')]) }}

@foreach ($sections as $section)
{!! $section !!}

@endforeach

@if ($bank !== null && filled($bank['iban'] ?? null))
<x-mail::panel>
{{ __('moonshine-shop::shop.payment.bacs.instructions', ['total' => Price::format($order->total), 'number' => $order->number]) }}

@foreach (['account_holder', 'iban', 'bic', 'bank'] as $key)
@if (filled($bank[$key] ?? null))
**{{ __('moonshine-shop::shop.payment.bacs.'.$key) }}:** {{ $bank[$key] }}<br>
@endif
@endforeach
</x-mail::panel>
@endif

## {{ __('moonshine-shop::mail.order_details', ['number' => $order->number]) }}

<x-mail::table>
| {{ __('moonshine-shop::shop.cart.product') }} | {{ __('moonshine-shop::shop.cart.total') }} |
|:--|--:|
@foreach ($order->lineItems as $item)
| **{{ $item->name }}**@if ($item->quantity > 1) × {{ $item->quantity }}@endif @foreach ($item->children as $child)<br>└ {{ $child->name }}@endforeach @foreach ($item->options ?? [] as $label => $value)<br>{{ $label }}: {{ is_scalar($value) ? $value : '' }}@endforeach @foreach ($item->fees ?? [] as $fee)<br>{{ $fee['label'] }}: {{ Price::format((int) $fee['amount']) }}@endforeach | {{ Price::format($item->total) }} |
@endforeach
| {{ __('moonshine-shop::shop.cart.subtotal') }} | {{ Price::format($order->subtotal) }} |
@if ($order->discount_total > 0)
| {{ __('moonshine-shop::shop.cart.discount') }} | −{{ Price::format($order->discount_total) }} |
@endif
@php($showTax = $order->tax_exemption === null && $order->tax_total > 0)
@if ($showTax && ! $order->prices_include_tax)
| {{ __('moonshine-shop::mail.tax_excluded') }} | {{ Price::format($order->tax_total) }} |
@endif
| **{{ __('moonshine-shop::shop.cart.grand_total') }}** | **{{ Price::format($order->total) }}** |
@if ($showTax && $order->prices_include_tax)
| {{ __('moonshine-shop::mail.tax_included') }} | {{ Price::format($order->tax_total) }} |
@endif
</x-mail::table>
@if ($order->tax_exemption !== null)

{{ __('moonshine-shop::shop.tax_exemption.'.$order->tax_exemption) }}
@endif

**{{ __('moonshine-shop::shop.thanks.payment') }}:** {{ $order->payment_method_title }}<br>
**{{ __('moonshine-shop::shop.checkout.email') }}:** {{ $order->email }}

**{{ __('moonshine-shop::shop.checkout.billing') }}:**<br>
@foreach (array_filter([$order->billing['company'] ?? null, $order->customerName(), $order->billing['address_1'] ?? null, $order->billing['address_2'] ?? null, trim(($order->billing['postcode'] ?? '').' '.($order->billing['city'] ?? '')), $order->billing['country'] ?? null]) as $line)
{{ $line }}<br>
@endforeach

@if ($type === ShopMailType::Confirmation && ! empty($order->consents))
## {{ __('moonshine-shop::mail.consents_heading') }}

{{ __('moonshine-shop::mail.consents_intro', ['date' => \Illuminate\Support\Carbon::parse($order->consents[0]['accepted_at'])->format('d.m.Y H:i')]) }}

@foreach ($order->consents as $consent)
- {{ $consent['text'] }}
@endforeach
@endif

@if ($order->customer_note)
**{{ __('moonshine-shop::shop.checkout.note') }}:** {{ $order->customer_note }}
@endif

@if ($type !== ShopMailType::NewOrderAdmin)
<x-mail::button :url="$orderUrl">
{{ __('moonshine-shop::mail.view_order') }}
</x-mail::button>

{{ __('moonshine-shop::mail.closing') }}<br>
{{ MailSignature::name() }}
@endif
</x-mail::message>
