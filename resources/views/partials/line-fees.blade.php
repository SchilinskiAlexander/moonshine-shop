@use('SchilinskiAlexander\MoonShineShop\Support\Price')
{{-- Einmalige Gebühren einer Position (Liste von ['label' => …, 'amount' => …]). --}}
@if (! empty($fees))
    <dl class="line-fees mt-1 text-xs text-gray-600">
        @foreach ($fees as $fee)
            <div><dt class="inline">{{ $fee['label'] }}:</dt> <dd class="inline">{{ Price::format((int) $fee['amount']) }}</dd></div>
        @endforeach
    </dl>
@endif
