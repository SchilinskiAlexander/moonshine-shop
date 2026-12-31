{{-- Eingabefeld mit Label und Fehlermeldung: name, label, type, value, autocomplete, required, errorKey (z. B. „billing.city“ für name „billing[city]“) --}}
@php($id = 'field-'.str_replace(['[', ']', '.'], '-', $name))
<div>
    <label for="{{ $id }}" class="block text-sm font-medium">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ $value ?? '' }}"
           autocomplete="{{ $autocomplete ?? 'off' }}" @required($required ?? false)
           @error($errorKey ?? $name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
           class="mt-1 w-full rounded border-gray-300">
    @error($errorKey ?? $name)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
