@extends(config('moonshine-shop.layout'))

@use('SchilinskiAlexander\MoonShineShop\Support\Price')

@section('title', __('moonshine-shop::shop.checkout.title'))

@section('content')
    <h1 class="mb-6 text-2xl font-bold">{{ __('moonshine-shop::shop.checkout.title') }}</h1>

    @if ($errors->any())
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ shop_route('checkout.store') }}" class="grid gap-8 lg:grid-cols-[1fr_22rem]">
        @csrf
        @guest
            @include('moonshine-shop::account.partials.registration-guard', ['guardNoscript' => __('moonshine-shop::account.guard.checkout_no_js')])
        @endguest

        <fieldset class="grid gap-4 sm:grid-cols-2">
            <legend class="mb-2 text-lg font-semibold">{{ __('moonshine-shop::shop.checkout.billing') }}</legend>

            @php
                $input = static fn (string $name, string $type = 'text', bool $required = true, string $autocomplete = '') => compact('name', 'type', 'required', 'autocomplete');
                $fields = [
                    $input('first_name', autocomplete: 'given-name'),
                    $input('last_name', autocomplete: 'family-name'),
                    $input('company', required: false, autocomplete: 'organization'),
                    $input('address_1', autocomplete: 'address-line1'),
                    $input('address_2', required: false, autocomplete: 'address-line2'),
                    $input('postcode', autocomplete: 'postal-code'),
                    $input('city', autocomplete: 'address-level2'),
                    $input('phone', 'tel', false, 'tel'),
                ];
            @endphp

            @foreach ($fields as $field)
                <div @class(['sm:col-span-2' => in_array($field['name'], ['company', 'address_1', 'address_2'], true)])>
                    <label for="billing-{{ $field['name'] }}" class="block text-sm font-medium">{{ __('moonshine-shop::shop.checkout.'.$field['name']) }}</label>
                    <input id="billing-{{ $field['name'] }}" type="{{ $field['type'] }}" name="billing[{{ $field['name'] }}]"
                           value="{{ old('billing.'.$field['name'], $prefill[$field['name']] ?? '') }}" autocomplete="{{ $field['autocomplete'] }}"
                           @required($field['required']) @error('billing.'.$field['name']) aria-invalid="true" @enderror
                           class="mt-1 w-full rounded border-gray-300">
                </div>
            @endforeach

            <div>
                <label for="billing-country" class="block text-sm font-medium">{{ __('moonshine-shop::shop.checkout.country') }}</label>
                <select id="billing-country" name="billing[country]" autocomplete="country" required class="mt-1 w-full rounded border-gray-300">
                    @foreach ($countries as $code)
                        <option value="{{ $code }}" @selected(old('billing.country', $prefill['country'] ?? 'DE') === $code)>{{ \Locale::getDisplayRegion('-'.$code, app()->getLocale()) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="email" class="block text-sm font-medium">{{ __('moonshine-shop::shop.checkout.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user?->email) }}" autocomplete="email" required
                       @error('email') aria-invalid="true" @enderror class="mt-1 w-full rounded border-gray-300">
                @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>

            @if (config('moonshine-shop.account_required') && $user === null)
                <div class="sm:col-span-2 rounded border border-gray-300 p-4">
                    <p class="font-semibold">{{ __('moonshine-shop::shop.checkout.account_heading') }}</p>
                    <p class="mt-1 text-sm">{{ __('moonshine-shop::shop.checkout.account_text') }}</p>
                    <label for="password" class="mt-3 block text-sm font-medium">{{ __('moonshine-shop::shop.checkout.password') }}</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" required class="mt-1 w-full rounded border-gray-300">
                    @error('password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    <p class="mt-2 text-sm"><a href="{{ shop_route('account.login') }}">{{ __('moonshine-shop::shop.checkout.account_login') }}</a></p>
                </div>
            @endif

            {{-- Ergänzungen der Rechnungsdaten (CheckoutBillingExtension), z. B. Firmendaten im B2B-Shop. --}}
            @foreach ($billingPartials ?? [] as $partial)
                <div class="sm:col-span-2">
                    @include($partial, ['channel' => app(\SchilinskiAlexander\MoonShineShop\Channels\ChannelContext::class)->current()])
                </div>
            @endforeach

            <div class="sm:col-span-2">
                <label for="customer_note" class="block text-sm font-medium">{{ __('moonshine-shop::shop.checkout.note') }}</label>
                <textarea id="customer_note" name="customer_note" rows="3" class="mt-1 w-full rounded border-gray-300">{{ old('customer_note') }}</textarea>
            </div>
        </fieldset>

        <aside class="h-fit space-y-4 rounded-lg border p-4">
            <h2 class="text-lg font-semibold">{{ __('moonshine-shop::shop.checkout.your_order') }}</h2>

            <ul class="space-y-1 text-sm">
                @foreach ($summary->lines as $line)
                    <li class="flex justify-between gap-2">
                        <span>{{ $line->product->name }}@if ($line->quantity > 1) × {{ $line->quantity }}@endif @foreach ($line->fees as $fee)<br><span class="text-xs text-gray-600">{{ $fee->label }}: {{ Price::format($fee->amount) }}</span>@endforeach
                            @include('moonshine-shop::partials.line-extras', ['meta' => $line->item?->meta ?? [], 'context' => 'checkout', 'productId' => $line->product->id])
                        </span>
                        <span>{{ Price::format($line->subtotal()) }}</span>
                    </li>
                @endforeach
            </ul>

            @include('moonshine-shop::partials.totals', ['summary' => $summary])

            <fieldset>
                <legend class="font-semibold">{{ __('moonshine-shop::shop.checkout.payment') }}</legend>
                @foreach ($gateways as $gateway)
                    <label class="mt-2 block rounded border p-2 text-sm">
                        <input type="radio" name="payment_method" value="{{ $gateway->id() }}" required @checked(old('payment_method', array_key_first($gateways)) === $gateway->id())>
                        <span class="font-medium">{{ $gateway->title() }}</span>
                        @if ($gateway->description())
                            <span class="mt-1 block text-xs text-gray-600">{{ $gateway->description() }}</span>
                        @endif
                    </label>
                @endforeach
            </fieldset>

            @foreach ($consents as $consent)
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="consents[{{ $consent->key }}]" value="1" @required($consent->required) @checked(old('consents.'.$consent->key))
                           @error('consents.'.$consent->key) aria-invalid="true" @enderror>
                    {{-- Label wird vom Anbieter escaped geliefert und darf Links enthalten. --}}
                    <span>{!! $consent->labelHtml !!}</span>
                </label>
            @endforeach

            <button type="submit" class="w-full rounded bg-blue-700 px-4 py-3 font-semibold text-white hover:bg-blue-800">
                {{ __('moonshine-shop::shop.checkout.place_order') }}
            </button>
        </aside>
    </form>
@endsection
