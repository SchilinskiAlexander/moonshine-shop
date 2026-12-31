<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Support\CustomerBilling;

/**
 * Kundenkonto: Übersicht, Bestellungen, Kontodaten.
 */
final class AccountController
{
    public function dashboard(Request $request): View
    {
        return view('moonshine-shop::account.dashboard', [
            'user' => $request->user(),
            'orders' => $this->ordersQuery($request)->limit(5)->get(),
        ]);
    }

    public function orders(Request $request): View
    {
        return view('moonshine-shop::account.orders', [
            'orders' => $this->ordersQuery($request)->paginate(20),
        ]);
    }

    public function order(Request $request, string $number): View
    {
        $order = $this->ordersQuery($request)
            ->where('number', $number)
            ->with(['lineItems.children', 'notes' => static fn ($q) => $q->where('is_customer_visible', true)])
            ->firstOrFail();

        return view('moonshine-shop::account.order', ['order' => $order]);
    }

    public function details(Request $request): View
    {
        return view('moonshine-shop::account.details', [
            'user' => $request->user(),
            'billing' => CustomerBilling::for($request->user()),
            'countries' => (array) config('moonshine-shop.countries', ['DE']),
        ]);
    }

    public function updateDetails(Request $request): RedirectResponse
    {
        /** @var Model&Authenticatable $user */
        $user = $request->user();

        // Rechnungsadresse nur prüfen, wenn sie mitgeschickt und nicht ganz leer ist.
        $billingInput = array_filter((array) $request->input('billing', []), static fn (mixed $value): bool => filled($value) && $value !== 'DE');
        /** @var list<string> $countries */
        $countries = (array) config('moonshine-shop.countries', ['DE']);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique($user->getTable(), 'email')->ignore($user->getKey())],
            // Nur prüfen, wenn ein neues Passwort gesetzt wird (Browser füllen das Feld sonst oft automatisch aus).
            'current_password' => ['nullable', 'required_with:password', Rule::when($request->filled('password'), ['current_password'])],
            'password' => ['nullable', 'confirmed', PasswordRule::defaults()],
            ...($billingInput !== [] ? CustomerBilling::rules($countries) : []),
        ], [], array_combine(
            array_map(static fn (string $field): string => 'billing.'.$field, CustomerBilling::FIELDS),
            array_map(static fn (string $field): string => (string) __('moonshine-shop::shop.checkout.'.$field), CustomerBilling::FIELDS),
        ));

        if ($request->has('billing')) {
            CustomerBilling::save($user, $billingInput !== [] ? (array) ($data['billing'] ?? []) : []);
        }

        $user->forceFill([
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
        ]);

        if (filled($data['password'] ?? null)) {
            $user->forceFill(['password' => Hash::make((string) $data['password'])]);
        }

        $user->save();

        return back()->with('success', __('moonshine-shop::account.details_saved'));
    }

    /**
     * Bestellungen des angemeldeten Kunden, neueste zuerst.
     *
     * @return Builder<Order>
     */
    private function ordersQuery(Request $request): Builder
    {
        return Order::query()
            ->where('user_id', $request->user()?->getAuthIdentifier())
            ->latest('created_at')
            ->latest('id');
    }
}
