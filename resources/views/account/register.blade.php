@extends(config('moonshine-shop.layout'))

@section('title', __('moonshine-shop::account.register'))

@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="mb-6 text-2xl font-bold">{{ __('moonshine-shop::account.register') }}</h1>

        <form method="post" action="{{ shop_route('account.register.store') }}" class="space-y-4">
            @csrf
            @include('moonshine-shop::account.partials.registration-guard')
            @include('moonshine-shop::account.partials.field', ['name' => 'name', 'label' => __('moonshine-shop::account.name'), 'value' => old('name'), 'autocomplete' => 'name', 'required' => true])
            @include('moonshine-shop::account.partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('moonshine-shop::account.email'), 'value' => old('email'), 'autocomplete' => 'email', 'required' => true])
            @include('moonshine-shop::account.partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('moonshine-shop::account.password'), 'autocomplete' => 'new-password', 'required' => true])
            @include('moonshine-shop::account.partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('moonshine-shop::account.password_confirmation'), 'autocomplete' => 'new-password', 'required' => true])

            @if (Route::has('legal.privacy'))
                <p class="text-xs text-gray-600">{!! __('moonshine-shop::account.privacy_notice', ['link' => '<a href="'.e(route('legal.privacy')).'">'.e(__('moonshine-shop::account.privacy')).'</a>']) !!}</p>
            @endif

            <button type="submit" class="w-full rounded bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">{{ __('moonshine-shop::account.register') }}</button>
        </form>

        <p class="mt-4 text-sm">{{ __('moonshine-shop::account.has_account') }} <a href="{{ shop_route('account.login') }}">{{ __('moonshine-shop::account.login') }}</a></p>
    </div>
@endsection
