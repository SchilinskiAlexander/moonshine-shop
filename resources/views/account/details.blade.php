@extends(config('moonshine-shop.layout'))

@section('title', __('moonshine-shop::account.details'))

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ __('moonshine-shop::account.details') }}</h1>
    @include('moonshine-shop::account.nav')

    <form method="post" action="{{ shop_route('account.details.update') }}" class="max-w-md space-y-4">
        @csrf
        @method('put')
        @include('moonshine-shop::account.partials.field', ['name' => 'name', 'label' => __('moonshine-shop::account.name'), 'value' => old('name', $user->name), 'autocomplete' => 'name', 'required' => true])
        @include('moonshine-shop::account.partials.field', ['name' => 'email', 'type' => 'email', 'label' => __('moonshine-shop::account.email'), 'value' => old('email', $user->email), 'autocomplete' => 'email', 'required' => true])

        <fieldset class="space-y-4 border-t pt-4">
            <legend class="text-sm font-semibold">{{ __('moonshine-shop::shop.checkout.billing') }}</legend>
            @include('moonshine-shop::account.partials.billing-fields', ['billing' => $billing ?? [], 'countries' => $countries ?? ['DE']])
        </fieldset>

        <fieldset class="space-y-4 border-t pt-4">
            <legend class="text-sm font-semibold">{{ __('moonshine-shop::account.change_password') }}</legend>
            @include('moonshine-shop::account.partials.field', ['name' => 'current_password', 'type' => 'password', 'label' => __('moonshine-shop::account.current_password'), 'autocomplete' => 'current-password'])
            @include('moonshine-shop::account.partials.field', ['name' => 'password', 'type' => 'password', 'label' => __('moonshine-shop::account.new_password'), 'autocomplete' => 'new-password'])
            @include('moonshine-shop::account.partials.field', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('moonshine-shop::account.password_confirmation'), 'autocomplete' => 'new-password'])
        </fieldset>

        <button type="submit" class="rounded bg-blue-700 px-5 py-2.5 font-semibold text-white hover:bg-blue-800">{{ __('moonshine-shop::account.save') }}</button>
    </form>
@endsection
