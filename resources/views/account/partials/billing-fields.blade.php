{{--
    Felder der Rechnungsadresse (Kundenkonto). Erwartet $billing (gespeicherte Werte) und $countries.
    Nutzt das Feld-Partial, das die Anwendung überschreiben kann.
--}}
@php
    $billingFields = [
        ['first_name', 'text', 'given-name', false],
        ['last_name', 'text', 'family-name', false],
        ['company', 'text', 'organization', true],
        ['address_1', 'text', 'address-line1', true],
        ['address_2', 'text', 'address-line2', true],
        ['postcode', 'text', 'postal-code', false],
        ['city', 'text', 'address-level2', false],
        ['phone', 'tel', 'tel', false],
    ];
@endphp
<div class="grid gap-x-4 gap-y-5 sm:grid-cols-2">
    @foreach ($billingFields as [$fieldName, $fieldType, $fieldAutocomplete, $wide])
        <div @class(['sm:col-span-2' => $wide])>
            @include('moonshine-shop::account.partials.field', [
                'name' => 'billing['.$fieldName.']',
                'errorKey' => 'billing.'.$fieldName,
                'type' => $fieldType,
                'label' => __('moonshine-shop::shop.checkout.'.$fieldName),
                'value' => old('billing.'.$fieldName, $billing[$fieldName] ?? ''),
                'autocomplete' => $fieldAutocomplete,
            ])
        </div>
    @endforeach

    <div>
        <label for="field-billing-country" class="field-label">{{ __('moonshine-shop::shop.checkout.country') }}</label>
        <select id="field-billing-country" name="billing[country]" autocomplete="country" class="field">
            @foreach ($countries as $code)
                <option value="{{ $code }}" @selected(old('billing.country', $billing['country'] ?? 'DE') === $code)>{{ \Locale::getDisplayRegion('-'.$code, app()->getLocale()) }}</option>
            @endforeach
        </select>
    </div>
</div>
