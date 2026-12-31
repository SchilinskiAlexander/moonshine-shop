<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SchilinskiAlexander\MoonShineShop\Cart\CartException;
use SchilinskiAlexander\MoonShineShop\Cart\CartManager;
use SchilinskiAlexander\MoonShineShop\Cart\CartPricer;
use SchilinskiAlexander\MoonShineShop\Cart\CartSummary;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductOptionsMeta;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductOptionsProvider;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Support\ProductConfigurators;
use SchilinskiAlexander\MoonShineShop\Support\Systems;

final class CartController
{
    public function __construct(
        private readonly CartManager $cart,
        private readonly CartPricer $pricer,
    ) {}

    public function show(): View
    {
        $cart = $this->cart->current();
        $summary = $cart !== null ? $this->pricer->price($cart) : new CartSummary;

        if ($summary->removedProducts !== []) {
            // Nicht mehr veröffentlicht oder nicht mehr im Sortiment des Kanals (samt Set-Teilen).
            $this->cart->current()?->items()
                ->where(static fn ($q) => $q->whereIn('id', $summary->removedItemIds)->orWhereIn('parent_item_id', $summary->removedItemIds))
                ->delete();

            session()->now('warning', __('moonshine-shop::shop.cart.products_removed', [
                'names' => implode(', ', $summary->removedProducts),
            ]));
        }

        return view('moonshine-shop::cart.show', ['summary' => $summary]);
    }

    public function add(Request $request, ProductOptionsProvider $options): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'options' => ['nullable', 'array'],
            'parts' => ['nullable', 'array'],
            'parts.*' => ['integer'],
        ]);

        $product = Product::query()->published()->findOrFail($data['product_id']);
        $channel = app(ChannelContext::class)->current();

        // Nicht im Sortiment des Kanals: wie ein unbekanntes Produkt.
        abort_unless(app(ChannelCatalog::class)->isAvailable($product, $channel), 404);

        // Systembestätigung: der Kunde bestätigt, dass er das System dieses Designs nutzt.
        $system = Systems::of($product);

        $errors = [];

        if ($system !== null && ! $request->boolean('confirm_system')) {
            $errors['confirm_system'] = [__('moonshine-shop::shop.system.confirm_required', ['system' => $system->name])];
        }

        // Personalisierung prüfen; alle Fehler gemeinsam zurück zum Formular.
        try {
            $values = $options->validate($product, (array) ($data['options'] ?? []));
        } catch (ValidationException $e) {
            $errors = [...$errors, ...$e->errors()];
            $values = [];
        }

        // Konfigurator (z. B. Designer): prüft die Konfiguration und liefert Optionen und verborgene Daten.
        $configuration = null;
        $configurator = ProductConfigurators::for($product, $channel);

        if ($configurator !== null) {
            try {
                $configuration = $configurator->configure($product, $channel, $request);
            } catch (ValidationException $e) {
                $errors = [...$errors, ...$e->errors()];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($system !== null) {
            $values = [__('moonshine-shop::shop.system.label') => __('moonshine-shop::shop.system.confirmed', ['system' => $system->name])] + $values;
        }

        $values = [...$values, ...($configuration->options ?? [])];
        $meta = [
            ...($options instanceof ProductOptionsMeta ? $options->meta($product, $channel, (array) ($data['options'] ?? [])) : []),
            ...($configuration->meta ?? []),
        ];

        try {
            $this->cart->add($product, (int) ($data['quantity'] ?? 1), $values, array_map('intval', (array) ($data['parts'] ?? [])), $meta);
        } catch (CartException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(shop_route('cart'))
            ->with('success', __('moonshine-shop::shop.cart.added', ['name' => $product->name]));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['integer', 'min:0', 'max:1000000'],
        ]);

        try {
            // Alle Mengen oder keine: bei einem Regelverstoß bleibt der Warenkorb unverändert.
            DB::transaction(function () use ($data): void {
                foreach ($data['quantities'] as $itemId => $quantity) {
                    $this->cart->updateQuantity((int) $itemId, (int) $quantity);
                }
            });
        } catch (CartException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('moonshine-shop::shop.cart.updated'));
    }

    public function remove(int $item): RedirectResponse
    {
        try {
            $this->cart->remove($item);
        } catch (CartException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('moonshine-shop::shop.cart.removed'));
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        // Kanal ohne Aktionen: keine Gutscheine.
        abort_unless(app(ChannelContext::class)->current()->promotions, 404);

        $code = (string) $request->validate(['code' => ['required', 'string', 'max:100']])['code'];

        $this->cart->applyCoupon($code);

        $cart = $this->cart->current();
        $error = $cart !== null ? ($this->pricer->price($cart)->couponErrors[mb_strtolower(trim($code))] ?? null) : null;

        if ($error !== null) {
            $this->cart->removeCoupon($code);

            return back()->withErrors(['code' => $error])->withInput();
        }

        return back()->with('success', __('moonshine-shop::shop.cart.coupon_added'));
    }

    public function removeCoupon(string $code): RedirectResponse
    {
        $this->cart->removeCoupon($code);

        return back()->with('success', __('moonshine-shop::shop.cart.coupon_removed'));
    }
}
