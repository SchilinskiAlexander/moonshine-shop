{{-- Pflicht-Bestätigung des Systems im Warenkorb-Formular.
     Erwartet $product. --}}
@php
    $system = \SchilinskiAlexander\MoonShineShop\Support\Systems::of($product);
@endphp

@if ($system !== null)
    <div>
        <label class="flex items-start gap-2">
            <input type="checkbox" name="confirm_system" value="1" required @checked(old('confirm_system')) class="mt-1"
                   @error('confirm_system') aria-invalid="true" aria-describedby="confirm-system-error" @enderror>
            <span>{{ __('moonshine-shop::shop.system.confirm', ['system' => $system->name]) }}</span>
        </label>
        @error('confirm_system')
            <p id="confirm-system-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>
@endif
