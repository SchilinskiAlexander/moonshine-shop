<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Providers;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Http\Kernel as FoundationKernel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineShop\Cart\CartManager;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl;
use SchilinskiAlexander\MoonShineShop\Contracts\CatalogQueryModifier;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutConsentProvider;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductOptionsProvider;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductPriceResolver;
use SchilinskiAlexander\MoonShineShop\Contracts\QuantityPolicy;
use SchilinskiAlexander\MoonShineShop\Contracts\RegistrationEmailCheck;
use SchilinskiAlexander\MoonShineShop\Contracts\TaxExemption;
use SchilinskiAlexander\MoonShineShop\Events\OrderStatusChanged;
use SchilinskiAlexander\MoonShineShop\Http\Middleware\SetChannel;
use SchilinskiAlexander\MoonShineShop\Listeners\SendOrderMails;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\CategoryResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Coupon\CouponResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\CustomerResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\DiscountRule\DiscountRuleResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderItemResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderNoteResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\BundleItemResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\ProductResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\ProductAttributeResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\ProductAttributeValueResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Review\ReviewResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Tag\TagResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\TaxClassResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\TaxRateResource;
use SchilinskiAlexander\MoonShineShop\Payments\BankTransferGateway;
use SchilinskiAlexander\MoonShineShop\Payments\PaymentGatewayRegistry;
use SchilinskiAlexander\MoonShineShop\Support\DefaultCheckoutConsentProvider;
use SchilinskiAlexander\MoonShineShop\Support\DefaultProductPriceResolver;
use SchilinskiAlexander\MoonShineShop\Support\FirstName;
use SchilinskiAlexander\MoonShineShop\Support\MailSignature;
use SchilinskiAlexander\MoonShineShop\Support\NullCatalogQueryModifier;
use SchilinskiAlexander\MoonShineShop\Support\NullChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Support\NullProductOptionsProvider;
use SchilinskiAlexander\MoonShineShop\Support\NullQuantityPolicy;
use SchilinskiAlexander\MoonShineShop\Support\NullRegistrationEmailCheck;
use SchilinskiAlexander\MoonShineShop\Support\NullTaxExemption;
use SchilinskiAlexander\MoonShineShop\Support\Promotions;

final class ShopServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Helfer shop_route() für Views und Code (ohne Composer-Autoload, damit er auch
        // in Projekten mit symlinkten Paketen sofort verfügbar ist).
        require_once __DIR__.'/../helpers.php';

        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-shop.php', 'moonshine-shop');

        // Ohne Plugin moonshine-product-options: keine Personalisierung.
        $this->app->bindIf(ProductOptionsProvider::class, NullProductOptionsProvider::class);
        $this->app->bindIf(QuantityPolicy::class, NullQuantityPolicy::class);
        $this->app->bindIf(CatalogQueryModifier::class, NullCatalogQueryModifier::class);
        $this->app->bindIf(RegistrationEmailCheck::class, NullRegistrationEmailCheck::class);

        // Ohne eigene Umsetzung: alle Produkte und Standardpreise in jedem Kanal, keine Steuerbefreiung.
        $this->app->bindIf(ChannelCatalog::class, NullChannelCatalog::class);
        $this->app->bindIf(ProductPriceResolver::class, DefaultProductPriceResolver::class);
        $this->app->bindIf(TaxExemption::class, NullTaxExemption::class);

        // Ohne Plugin moonshine-legal-de: nur ein einfaches AGB-Häkchen.
        $this->app->bindIf(CheckoutConsentProvider::class, DefaultCheckoutConsentProvider::class);

        // Laufende Aktionen je Request bzw. Queue-Job einmal laden.
        $this->app->scoped(Promotions::class);

        $this->app->singleton(PaymentGatewayRegistry::class, static function (): PaymentGatewayRegistry {
            $registry = new PaymentGatewayRegistry;
            $registry->register(new BankTransferGateway);

            return $registry;
        });

        $this->app->scoped(CartManager::class);

        // Kanäle (B2C, B2B …): Konfiguration einmal prüfen, Kanal je Request.
        $this->app->singleton(ChannelRegistry::class, static fn (): ChannelRegistry => ChannelRegistry::fromConfig(
            (array) (config('moonshine-shop.channels') ?? ['default' => []]),
            (string) config('moonshine-shop.cart_cookie', 'shop_cart'),
        ));
        $this->app->scoped(ChannelContext::class);
    }

    /**
     * Weiterleitungen und Passwort-Link für das Kundenkonto (Guard „web“).
     * Der Admin (MoonShine) nutzt eigene Middleware und ist nicht betroffen.
     */
    private function configureCustomerAuth(): void
    {
        // Laravel setzt beim Auflösen des HTTP-Kernels den Standard route('login').
        // Je nach Reihenfolge passiert das vor oder nach dem Booten der Provider,
        // daher sofort und zusätzlich nach dem Auflösen setzen.
        self::redirectCustomers();
        $this->app->afterResolving(HttpKernel::class, static fn () => self::redirectCustomers());

        ResetPassword::createUrlUsing(static fn (object $user, string $token): string => ChannelUrl::route('account.password.reset', [
            'token' => $token,
            'email' => $user instanceof CanResetPassword ? $user->getEmailForPasswordReset() : '',
        ]));

        // Mail im Ton des Shops (du, persönliche Anrede) statt des Laravel-Standards.
        ResetPassword::toMailUsing(static function (object $user, string $token): MailMessage {
            $firstName = FirstName::forCustomer($user);
            $url = ChannelUrl::route('account.password.reset', [
                'token' => $token,
                'email' => $user instanceof CanResetPassword ? $user->getEmailForPasswordReset() : '',
            ]);
            $broker = (string) config('auth.defaults.passwords', 'users');

            return (new MailMessage)
                ->subject((string) __('moonshine-shop::mail.reset.subject', ['site' => config('app.name')]))
                // „greeting“ ist bei Laravel die Überschrift; die Anrede steht wie in den Bestellmails darunter.
                ->greeting((string) __('moonshine-shop::mail.reset.heading'))
                ->line($firstName !== null
                    ? (string) __('moonshine-shop::mail.greeting', ['name' => $firstName])
                    : (string) __('moonshine-shop::mail.greeting_anonymous'))
                ->line((string) __('moonshine-shop::mail.reset.text'))
                ->action((string) __('moonshine-shop::mail.reset.button'), $url)
                ->line((string) __('moonshine-shop::mail.reset.valid', ['count' => (int) config("auth.passwords.{$broker}.expire", 60)]))
                ->line((string) __('moonshine-shop::mail.reset.ignore'))
                // Zwei Leerzeichen vor dem Umbruch: Zeilenumbruch in Markdown.
                ->salutation((string) __('moonshine-shop::mail.closing')."  \n".MailSignature::name());
        });
    }

    /**
     * Alias `shop.channel` und Priorität: Der Kanal muss vor `auth`/`guest` feststehen,
     * die Laravel sonst nach vorne sortiert (Weiterleitungen in den falschen Kanal).
     */
    private function registerChannelMiddleware(): void
    {
        $this->app->make(Router::class)->aliasMiddleware('shop.channel', SetChannel::class);

        $prioritize = static function (object $kernel): void {
            if ($kernel instanceof FoundationKernel) {
                $kernel->prependToMiddlewarePriority(SetChannel::class);
            }
        };

        if ($this->app->resolved(HttpKernel::class)) {
            $prioritize($this->app->make(HttpKernel::class));
        }

        $this->app->afterResolving(HttpKernel::class, $prioritize);
    }

    private static function redirectCustomers(): void
    {
        Authenticate::redirectUsing(static fn (): string => ChannelUrl::route('account.login'));
        AuthenticationException::redirectUsing(static fn (): string => ChannelUrl::route('account.login'));
        RedirectIfAuthenticated::redirectUsing(static fn (): string => ChannelUrl::route('account'));
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-shop');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-shop');

        Event::listen(OrderStatusChanged::class, SendOrderMails::class);

        // Bestellungen am Kunden-Model (App\Models\User o. ä.), ohne es anzupassen.
        $userModel = (string) config('moonshine-shop.user_model');

        if (class_exists($userModel) && is_subclass_of($userModel, Model::class)) {
            $userModel::resolveRelationUsing('shopOrders', static fn (Model $user): HasMany => $user->hasMany(Order::class, 'user_id')->latest());
        }

        if (config('moonshine-shop.routes.enabled', true)) {
            $this->registerChannelMiddleware();
            $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
            $this->configureCustomerAuth();
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/moonshine-shop.php' => config_path('moonshine-shop.php'),
            ], 'moonshine-shop-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-shop'),
            ], 'moonshine-shop-lang');

            $this->publishes([
                __DIR__.'/../../resources/views' => resource_path('views/vendor/moonshine-shop'),
            ], 'moonshine-shop-views');
        }

        $core->resources(array_values(array_filter([
            ProductResource::class,
            BundleItemResource::class,
            CategoryResource::class,
            // Schlagwörter nur, wenn eingeschaltet (sonst auch kein Menüpunkt).
            (bool) config('moonshine-shop.tags', true) ? TagResource::class : null,
            ProductAttributeResource::class,
            ProductAttributeValueResource::class,
            TaxClassResource::class,
            TaxRateResource::class,
            OrderResource::class,
            CustomerResource::class,
            OrderItemResource::class,
            OrderNoteResource::class,
            CouponResource::class,
            DiscountRuleResource::class,
            ReviewResource::class,
        ])));
    }
}
