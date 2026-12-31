@extends(config('moonshine-shop.layout'))

@section('title', __('moonshine-shop::account.login'))

@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="mb-6 text-2xl font-bold">{{ __('moonshine-shop::account.login') }}</h1>

        <form method="post" action="{{ shop_route('account.login.store') }}" class="space-y-4">
            @csrf
            @include('moonshine-shop::account.partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('moonshine-shop::account.email'), 'value' => old('email'), 'autocomplete' => 'email', 'required' => true])
            @include('moonshine-shop::account.partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('moonshine-shop::account.password'), 'autocomplete' => 'current-password', 'required' => true])

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                {{ __('moonshine-shop::account.remember') }}
            </label>

            <button type="submit" class="w-full rounded bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">{{ __('moonshine-shop::account.login') }}</button>
        </form>

        <p class="mt-4 text-sm"><a href="{{ shop_route('account.password.request') }}">{{ __('moonshine-shop::account.forgot') }}</a></p>
        <p class="mt-2 text-sm">{{ __('moonshine-shop::account.no_account') }} <a href="{{ shop_route('account.register') }}">{{ __('moonshine-shop::account.register') }}</a></p>
    </div>
@endsection
