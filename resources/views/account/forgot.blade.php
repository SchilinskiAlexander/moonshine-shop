@extends(config('moonshine-shop.layout'))

@section('title', __('moonshine-shop::account.forgot'))

@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="mb-2 text-2xl font-bold">{{ __('moonshine-shop::account.forgot') }}</h1>
        <p class="mb-6 text-sm text-gray-700">{{ __('moonshine-shop::account.forgot_intro') }}</p>

        <form method="post" action="{{ shop_route('account.password.email') }}" class="space-y-4">
            @csrf
            @include('moonshine-shop::account.partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('moonshine-shop::account.email'), 'value' => old('email'), 'autocomplete' => 'email', 'required' => true])
            <button type="submit" class="w-full rounded bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">{{ __('moonshine-shop::account.send_link') }}</button>
        </form>
    </div>
@endsection
