<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use SchilinskiAlexander\MoonShineShop\Cart\CartException;
use SchilinskiAlexander\MoonShineShop\Cart\CartManager;
use SchilinskiAlexander\MoonShineShop\Cart\CartPricer;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl;
use SchilinskiAlexander\MoonShineShop\Checkout\CheckoutData;
use SchilinskiAlexander\MoonShineShop\Checkout\OrderCreator;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutBillingExtension;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutConsentProvider;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentGatewayRegistry;
use SchilinskiAlexander\MoonShineShop\Support\CustomerBilling;
use SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

/**
 * Kasse: Rechnungsadresse, Zahlart, Bestellung absenden.
 */
final class CheckoutController
{
    public function __construct(
        private readonly CartManager $cart,
        private readonly CartPricer $pricer,
        private readonly PaymentGatewayRegistry $gateways,
        private readonly CheckoutConsentProvider $consents,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $cart = $this->cart->current();
        $summary = $cart !== null ? $this->pricer->price($cart, $request->old('billing.country')) : null;

        if ($summary === null || $summary->isEmpty()) {
            return redirect()->to(shop_route('cart'));
        }

        // „Schon Kunde? Anmelden“ führt nach der Anmeldung zurück in die Kasse.
        if ($request->user() === null) {
            $request->session()->put('url.intended', shop_route('checkout'));
        }

        return view('moonshine-shop::checkout.show', [
            'summary' => $summary,
            'gateways' => $this->gateways->forCheckout(app(ChannelContext::class)->current(), $request->user()),
            'billingPartials' => $this->billingPartials(),
            'countries' => $this->countries(),
            'consents' => $this->consents->consentsFor($summary),
            'user' => $request->user(),
            // Angemeldete Kunden: gespeicherte Adresse, sonst die der letzten Bestellung.
            'prefill' => CustomerBilling::for($request->user()),
        ]);
    }

    public function store(Request $request, OrderCreator $creator, RegistrationGuard $guard): RedirectResponse
    {
        $cart = $this->cart->current();

        if ($cart === null) {
            return redirect()->to(shop_route('cart'));
        }

        // Kundenkonto Pflicht: Gäste legen es hier mit an (Downloads nur im Konto).
        $newAccount = (bool) config('moonshine-shop.account_required', false) && $request->user() === null;

        // Bots: Gäste durchlaufen denselben Schutz wie die Registrierung.
        if ($request->user() === null && ($blocked = $guard->check($request, $newAccount)) !== null) {
            Log::info('Bestellung abgelehnt', ['grund' => $blocked]);

            throw ValidationException::withMessages(['email' => match ($blocked) {
                'email', 'rate_limit' => __('moonshine-shop::account.guard.'.$blocked),
                'no_js' => __('moonshine-shop::account.guard.checkout_no_js'),
                default => __('moonshine-shop::account.guard.checkout_failed'),
            }]);
        }

        $consents = $this->consents->consentsFor($this->pricer->price($cart));
        $consentRules = [];
        $consentAttributes = [];

        foreach ($consents as $consent) {
            $consentRules["consents.{$consent->key}"] = $consent->required ? ['accepted'] : ['nullable'];
            $consentAttributes["consents.{$consent->key}"] = mb_strimwidth($consent->text(), 0, 80, '…');
        }

        $channel = app(ChannelContext::class)->current();
        $extensionRules = [];

        foreach ($this->billingExtensions() as $extension) {
            $extensionRules = [...$extensionRules, ...$extension->rules($channel)];
        }

        /** @var class-string<Model> $userModel */
        $userModel = ShopConfig::userModel();
        $accountRules = $newAccount ? [
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique((new $userModel)->getTable(), 'email')],
            'password' => ['required', PasswordRule::defaults()],
        ] : [];

        $data = $request->validate([
            ...$consentRules,
            'email' => ['required', 'email:rfc', 'max:255'],
            ...$accountRules,
            'billing.first_name' => ['required', 'string', 'max:100'],
            'billing.last_name' => ['required', 'string', 'max:100'],
            'billing.company' => ['nullable', 'string', 'max:150'],
            'billing.address_1' => ['required', 'string', 'max:200'],
            'billing.address_2' => ['nullable', 'string', 'max:200'],
            'billing.postcode' => ['required', 'string', 'max:20'],
            'billing.city' => ['required', 'string', 'max:100'],
            'billing.country' => ['required', Rule::in($this->countries())],
            'billing.phone' => ['nullable', 'string', 'max:50'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            // Nur Zahlarten des Kanals, die für den Kunden in Frage kommen.
            'payment_method' => ['required', Rule::in(array_keys($this->gateways->forCheckout($channel, $request->user())))],
            ...$extensionRules,
        ], [
            'email.unique' => __('moonshine-shop::shop.checkout.account_exists'),
        ], $consentAttributes);

        // Erweiterungen (z. B. B2B) passen die Rechnungsdaten serverseitig an.
        $customer = $request->user() instanceof Model ? $request->user() : null;

        foreach ($this->billingExtensions() as $extension) {
            $data['billing'] = $extension->billing((array) $data['billing'], $channel, $customer);
        }

        // Wortlaut und Zeitpunkt jeder erteilten Einwilligung als Nachweis.
        $acceptedAt = now()->toIso8601String();
        $given = [];

        foreach ($consents as $consent) {
            if ($request->boolean("consents.{$consent->key}")) {
                $given[] = ['key' => $consent->key, 'text' => $consent->text(), 'accepted_at' => $acceptedAt];
            }
        }

        $userId = $request->user()?->getAuthIdentifier();
        $user = null;

        if ($newAccount) {
            /** @var Model&Authenticatable $user */
            $user = $userModel::query()->forceCreate([
                'name' => trim($data['billing']['first_name'].' '.$data['billing']['last_name']),
                'email' => mb_strtolower(trim($data['email'])),
                'password' => Hash::make((string) $data['password']),
            ]);
            $userId = $user->getAuthIdentifier();
            $guard->hit($request);
        }

        try {
            ['order' => $order, 'payment' => $payment] = $creator->create($cart, new CheckoutData(
                email: $data['email'],
                // mb_scrub: ungültige UTF-8-Bytes ersetzen statt beim Speichern als JSON zu scheitern.
                billing: array_map(static fn (mixed $value): ?string => $value !== null ? trim(mb_scrub((string) $value, 'UTF-8')) : null, $data['billing']),
                paymentMethod: $data['payment_method'],
                customerNote: isset($data['customer_note']) ? mb_scrub((string) $data['customer_note'], 'UTF-8') : null,
                userId: is_numeric($userId) ? (int) $userId : null,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
                locale: app()->getLocale(),
                consents: $given,
            ));
        } catch (CartException $e) {
            $user?->delete();

            return back()->withInput($request->except('password'))->with('error', $e->getMessage());
        }

        $this->cart->clear();

        // Erste Bestellung mit Konto: Adresse als Kundenadresse übernehmen (später im Konto änderbar).
        $owner = $user ?? $request->user();

        if ($owner instanceof Model && CustomerBilling::stored($owner) === []) {
            CustomerBilling::save($owner, $data['billing']);
        }

        if ($user !== null) {
            event(new Registered($user));
            Auth::login($user);
            $request->session()->regenerate();
        }

        return redirect()->away($payment->redirectUrl ?? ChannelUrl::forOrder($order, 'order.received', ['key' => $order->order_key]));
    }

    /**
     * @return list<CheckoutBillingExtension>
     */
    private function billingExtensions(): array
    {
        return array_values(array_filter(
            iterator_to_array(app()->tagged(CheckoutBillingExtension::TAG), false),
            static fn (mixed $extension): bool => $extension instanceof CheckoutBillingExtension,
        ));
    }

    /**
     * Views der Erweiterungen für den Abschnitt Rechnungsadresse.
     *
     * @return list<string>
     */
    private function billingPartials(): array
    {
        $channel = app(ChannelContext::class)->current();

        return array_values(array_filter(array_map(
            static fn (CheckoutBillingExtension $extension): ?string => $extension->partial($channel),
            $this->billingExtensions(),
        )));
    }

    /**
     * @return list<string>
     */
    private function countries(): array
    {
        /** @var list<string> $countries */
        $countries = config('moonshine-shop.countries', ['DE']);

        return $countries;
    }
}
