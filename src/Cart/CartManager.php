<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Cart;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Contracts\QuantityPolicy;
use SchilinskiAlexander\MoonShineShop\Models\BundleItem;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\CartItem;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use WeakMap;

/**
 * Zugriff auf den Warenkorb des aktuellen Besuchers.
 *
 * Gäste werden über ein Cookie mit zufälligem Token erkannt, angemeldete
 * Kunden zusätzlich über `user_id`. Jeder Kanal hat einen eigenen Warenkorb
 * mit eigenem Cookie; Positionen anderer Kanäle gelten als unbekannt.
 */
final class CartManager
{
    /**
     * Geladene Warenkörbe je Request und Kanal.
     *
     * @var WeakMap<Request, array<string, Cart>>
     */
    private WeakMap $carts;

    public function __construct()
    {
        $this->carts = new WeakMap;
    }

    /**
     * Cookie des Warenkorbs im aktuellen Kanal (Standardkanal: `cart_cookie`).
     */
    public static function cookieName(): string
    {
        return app(ChannelContext::class)->current()->cartCookie;
    }

    /**
     * Aktueller Warenkorb; mit `$create` wird bei Bedarf ein neuer angelegt.
     */
    public function current(bool $create = false): ?Cart
    {
        $request = self::request();
        $channel = app(ChannelContext::class)->current()->key;

        if (isset($this->carts[$request][$channel])) {
            return $this->carts[$request][$channel];
        }

        $token = $request->cookie(self::cookieName());
        $userId = $this->userId();

        $cart = \is_string($token) && $token !== ''
            ? Cart::query()->where('channel', $channel)->where('token', $token)->first()
            : null;

        if ($cart === null && $userId !== null) {
            $cart = Cart::query()->where('channel', $channel)->where('user_id', $userId)->latest('updated_at')->first();
        }

        if ($cart === null && $create) {
            $cart = Cart::query()->create(['user_id' => $userId, 'channel' => $channel]);
        }

        if ($cart !== null) {
            if ($userId !== null && $cart->user_id === null) {
                $cart->update(['user_id' => $userId]);
            }

            Cookie::queue(self::cookieName(), $cart->token, (int) config('moonshine-shop.cart_lifetime_days', 30) * 24 * 60);
            $this->carts[$request] = [...($this->carts[$request] ?? []), $channel => $cart];
        }

        return $cart;
    }

    /**
     * Legt ein Produkt in den Warenkorb.
     *
     * @param  array<string, string>  $options  bereits geprüfte Personalisierung
     * @param  list<int>  $optionalPartIds  gewählte optionale Set-Teile (Produkt-IDs)
     * @param  array<string, mixed>  $meta  verborgene Positionsdaten (ProductConfigurator)
     *
     * @throws CartException
     */
    public function add(Product $product, int $quantity = 1, array $options = [], array $optionalPartIds = [], array $meta = []): CartItem
    {
        if (! $product->isPublished()) {
            throw CartException::because('not_available');
        }

        $quantity = $product->hasSingleQuantity() ? 1 : $quantity;

        if (! $product->hasSingleQuantity()) {
            $this->rules($product)->assertAllows($quantity);
        }

        $cart = $this->current(create: true);

        if ($cart === null) {
            throw CartException::because('not_available');
        }

        if ($product->sold_individually
            && $cart->items()->whereNull('parent_item_id')->where('product_id', $product->id)->exists()) {
            throw CartException::because('already_in_cart', ['name' => $product->name]);
        }

        return DB::transaction(function () use ($cart, $product, $quantity, $options, $optionalPartIds, $meta): CartItem {
            /** @var CartItem $item */
            $item = $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => max(1, $quantity),
                'options' => $options !== [] ? $options : null,
                'meta' => $meta !== [] ? $meta : null,
            ]);

            if ($product->isBundle()) {
                $product->bundleItems
                    ->filter(static fn (BundleItem $part): bool => ! $part->is_optional || \in_array($part->product_id, $optionalPartIds, true))
                    ->each(static fn (BundleItem $part) => $cart->items()->create([
                        'parent_item_id' => $item->id,
                        'product_id' => $part->product_id,
                        'quantity' => max(1, $part->min_quantity),
                    ]));
            }

            $cart->touch();

            return $item;
        });
    }

    /**
     * @throws CartException
     */
    public function updateQuantity(int $itemId, int $quantity): void
    {
        $item = $this->findItem($itemId);

        if ($quantity <= 0) {
            $this->remove($itemId);

            return;
        }

        if ($item->product->hasSingleQuantity()) {
            $item->update(['quantity' => 1]);

            return;
        }

        $this->rules($item->product)->assertAllows($quantity);
        $item->update(['quantity' => $quantity]);
    }

    /**
     * Mengenregeln des Produkts im aktuellen Kanal.
     */
    public function rules(Product $product): QuantityRules
    {
        return app(QuantityPolicy::class)->rules($product, app(ChannelContext::class)->current());
    }

    /**
     * @throws CartException
     */
    public function remove(int $itemId): void
    {
        $this->findItem($itemId)->delete();
    }

    public function applyCoupon(string $code): void
    {
        $cart = $this->current(create: true);
        $code = mb_strtolower(trim($code));

        if ($cart === null || $code === '') {
            return;
        }

        $codes = $cart->coupon_codes ?? [];

        if (! \in_array($code, $codes, true)) {
            $codes[] = $code;
            $cart->update(['coupon_codes' => $codes]);
        }
    }

    public function removeCoupon(string $code): void
    {
        $cart = $this->current();

        if ($cart === null) {
            return;
        }

        $codes = array_values(array_diff($cart->coupon_codes ?? [], [mb_strtolower(trim($code))]));
        $cart->update(['coupon_codes' => $codes !== [] ? $codes : null]);
    }

    /**
     * Leert und löscht den Warenkorb (nach erfolgreicher Bestellung).
     */
    public function clear(): void
    {
        $this->current()?->delete();
        $this->carts = new WeakMap;
        Cookie::queue(Cookie::forget(self::cookieName()));
    }

    public function count(): int
    {
        return (int) ($this->current()?->items()->whereNull('parent_item_id')->sum('quantity') ?? 0);
    }

    /**
     * @throws CartException
     */
    private function findItem(int $itemId): CartItem
    {
        $item = $this->current()?->items()->whereNull('parent_item_id')->with('product')->find($itemId);

        if (! $item instanceof CartItem) {
            throw CartException::because('item_not_found');
        }

        return $item;
    }

    private static function request(): Request
    {
        return app('request');
    }

    private function userId(): ?int
    {
        $id = self::request()->user()?->getAuthIdentifier();

        return is_numeric($id) ? (int) $id : null;
    }
}
