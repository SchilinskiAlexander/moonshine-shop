@foreach (['success' => 'border-green-300 bg-green-50 text-green-800', 'warning' => 'border-yellow-300 bg-yellow-50 text-yellow-800', 'error' => 'border-red-300 bg-red-50 text-red-800'] as $type => $classes)
    @if (session($type))
        <div role="{{ $type === 'error' ? 'alert' : 'status' }}" class="mb-4 rounded border px-4 py-3 {{ $classes }}">
            {{ session($type) }}
        </div>
    @endif
@endforeach
