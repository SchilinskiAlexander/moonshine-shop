<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use SchilinskiAlexander\MoonShineShop\Cart\CartManager;
use SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;
use SchilinskiAlexander\MoonShineShop\Support\WordPressPassword;

/**
 * Anmeldung, Registrierung und Passwort-Zurücksetzen für Kunden.
 * Importierte Kunden melden sich mit ihrem WordPress-Passwort an; der Hash
 * wird dabei auf Laravel umgestellt.
 */
final class AuthController
{
    public function showLogin(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->to(shop_route('account'))
            : view('moonshine-shop::account.login');
    }

    public function login(Request $request, CartManager $cart): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $remember = $request->boolean('remember');

        /** @var class-string<Model> $model */
        $model = ShopConfig::userModel();
        $user = $model::query()->where('email', mb_strtolower(trim($data['email'])))->first();
        $hash = $user?->getAttribute('password');

        if ($user !== null && \is_string($hash) && WordPressPassword::isWordPressHash($hash)) {
            if (! WordPressPassword::check($data['password'], $hash)) {
                throw $this->failed();
            }

            $user->forceFill(['password' => Hash::make($data['password'])])->save();
            /** @var Authenticatable $user */
            Auth::login($user, $remember);
        } elseif (! Auth::attempt(['email' => mb_strtolower(trim($data['email'])), 'password' => $data['password']], $remember)) {
            throw $this->failed();
        }

        $request->session()->regenerate();

        // Gast-Warenkorb dem Konto zuordnen.
        $cart->current();

        return redirect()->intended(shop_route('account'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(shop_route('index'));
    }

    public function showRegister(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->to(shop_route('account'))
            : view('moonshine-shop::account.register');
    }

    public function register(Request $request, RegistrationGuard $guard): RedirectResponse
    {
        /** @var class-string<Model> $model */
        $model = ShopConfig::userModel();

        $blocked = $guard->check($request);

        if ($blocked !== null) {
            Log::info('Registrierung abgelehnt', ['grund' => $blocked]);

            $message = match ($blocked) {
                'no_js', 'email', 'rate_limit' => __('moonshine-shop::account.guard.'.$blocked),
                default => __('moonshine-shop::account.guard.failed'),
            };

            throw ValidationException::withMessages(['email' => $message]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique((new $model)->getTable(), 'email')],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        /** @var Model&Authenticatable $user */
        $user = $model::query()->forceCreate([
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
        ]);

        $guard->hit($request);
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to(shop_route('account'))->with('success', __('moonshine-shop::account.registered'));
    }

    public function showForgot(): View
    {
        return view('moonshine-shop::account.forgot');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        // Immer dieselbe Meldung, damit nicht erkennbar ist, ob ein Konto existiert.
        return back()->with('success', __('moonshine-shop::account.reset_link_sent'));
    }

    public function showReset(Request $request, string $token): View
    {
        return view('moonshine-shop::account.reset', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            static function (Model&Authenticatable $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->to(shop_route('account.login'))->with('success', __('moonshine-shop::account.password_reset'));
    }

    private function failed(): ValidationException
    {
        return ValidationException::withMessages(['email' => __('moonshine-shop::account.failed')]);
    }
}
