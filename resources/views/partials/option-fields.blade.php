{{-- Personalisierungsfelder (ProductOptionsProvider); auch von Konfiguratoren nutzbar: @include(..., ['fields' => $fields]). --}}
@if ($fields !== [])
    <fieldset class="space-y-3">
        <legend class="font-semibold">{{ __('moonshine-shop::shop.product.personalization') }}</legend>
        @foreach ($fields as $field)
            @php($id = 'option-'.$field['name'])
            @if ($field['type'] === 'heading')
                <p class="pt-2 text-sm font-semibold">{{ $field['label'] }}</p>
                @continue
            @endif
            @if ($field['type'] === 'checkbox')
                <div>
                    <p class="text-sm font-medium">{{ $field['label'] }}@if ($field['required']) <span aria-hidden="true">*</span>@endif</p>
                    <label class="mt-1 flex items-start gap-2 text-sm">
                        <input id="{{ $id }}" type="checkbox" name="options[{{ $field['name'] }}]" value="1" class="mt-0.5" @required($field['required']) @checked(old('options.'.$field['name']))>
                        <span>{{ $field['checkbox_label'] ?? $field['label'] }}</span>
                    </label>
                    @error('options.'.$field['name'])
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                @continue
            @endif
            <div>
                <label for="{{ $id }}" class="block text-sm font-medium">
                    {{ $field['label'] }}@if ($field['required']) <span aria-hidden="true">*</span>@endif
                </label>
                @if ($field['type'] === 'textarea')
                    <textarea id="{{ $id }}" name="options[{{ $field['name'] }}]" @required($field['required']) placeholder="{{ $field['placeholder'] ?? '' }}" class="mt-1 w-full rounded border-gray-300">{{ old('options.'.$field['name']) }}</textarea>
                @elseif (in_array($field['type'], ['select', 'radio'], true))
                    <select id="{{ $id }}" name="options[{{ $field['name'] }}]" @required($field['required']) class="mt-1 w-full rounded border-gray-300">
                        @foreach ($field['options'] ?? [] as $value => $label)
                            <option value="{{ $value }}" @selected(old('options.'.$field['name']) === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @else
                    <input id="{{ $id }}" type="{{ $field['type'] === 'url' ? 'url' : 'text' }}" name="options[{{ $field['name'] }}]" value="{{ old('options.'.$field['name']) }}" @required($field['required']) placeholder="{{ $field['placeholder'] ?? '' }}" class="mt-1 w-full rounded border-gray-300">
                @endif
                @if (! empty($field['help']))
                    <p class="mt-1 text-xs text-gray-600">{{ $field['help'] }}</p>
                @endif
                @error('options.'.$field['name'])
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </fieldset>
@endif
