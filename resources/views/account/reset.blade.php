@extends(config('moonshine-shop.layout'))

@section('title', __('moonshine-shop::account.new_password'))

@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="mb-6 text-2xl font-bold">{{ __('moonshine-shop::account.new_password') }}</h1>

        <form method="post" action="{{ shop_route('account.password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @include('moonshine-shop::account.partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('moonshine-shop::account.email'), 'value' => old('email', $email), 'autocomplete' => 'email', 'required' => true])
            @include('moonshine-shop::account.partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('moonshine-shop::account.password'), 'autocomplete' => 'new-password', 'required' => true])
            @include('moonshine-shop::account.partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('moonshine-shop::account.password_confirmation'), 'autocomplete' => 'new-password', 'required' => true])
            <button type="submit" class="w-full rounded bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">{{ __('moonshine-shop::account.save_password') }}</button>
        </form>
    </div>
@endsection
