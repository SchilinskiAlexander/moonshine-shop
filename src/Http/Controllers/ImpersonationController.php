<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineShop\Support\Impersonation;

/**
 * „Als Kunde anmelden“ aus dem Admin und zurück.
 *
 * Start nur für angemeldete Admins über einen signierten, kurz gültigen Link (Knopf in der
 * Kundenverwaltung); Beenden aus dem Hinweisbalken im Shop.
 */
final class ImpersonationController
{
    public function start(Request $request, string $customer): RedirectResponse
    {
        /** @var class-string<Model&Authenticatable> $model */
        $model = (string) config('moonshine-shop.user_model', 'App\\Models\\User');

        /** @var Model&Authenticatable $user */
        $user = $model::query()->findOrFail($customer);

        // Rücksprung: Kundenansicht im Admin, von der aus gewechselt wurde.
        $returnUrl = (string) ($request->query('zurueck') ?: url((string) config('moonshine.prefix', 'admin')));

        Impersonation::start($user, $request->user('moonshine'), $returnUrl);
        $request->session()->regenerate();

        return redirect()->to(shop_route('account'))
            ->with('success', __('moonshine-shop::account.impersonation.started', ['name' => (string) $user->getAttribute('name')]));
    }

    public function stop(): RedirectResponse
    {
        $returnUrl = Impersonation::stop();

        return $returnUrl !== null ? redirect()->to($returnUrl) : redirect()->to(shop_route('account.login'));
    }
}
