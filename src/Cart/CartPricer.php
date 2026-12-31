<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Cart;

use Illuminate\Support\Collection;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Contracts\LinePriceAdjuster;
use SchilinskiAlexander\MoonShineShop\Contracts\QuantityPolicy;
use SchilinskiAlexander\MoonShineShop\Contracts\TaxExemption;
use SchilinskiAlexander\MoonShineShop\Enums\CouponType;
use SchilinskiAlexander\MoonShineShop\Enums\DiscountRuleType;
use SchilinskiAlexander\MoonShineShop\Models\BundleItem;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\CartItem;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\CouponRestriction;
use SchilinskiAlexander\MoonShineShop\Models\CouponUsage;
use SchilinskiAlexander\MoonShineShop\Models\DiscountRule;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\Support\ChannelPrices;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

/**
 * Berechnet Positionen, Rabatte und enthaltene Steuer eines Warenkorbs.
 *
 * Reihenfolge: Positionen (Kanalpreis, dann LinePriceAdjuster) → Rabattregeln → Gutscheine → Steuer.
 * Preise kommen aus ProductPriceResolver im aktuellen Kanal. Im Brutto-Kanal wird
 * die Steuer je Position aus dem Endbetrag herausgerechnet, im Netto-Kanal aufgeschlagen.
 */
final class CartPricer
{
    /** @var array<int, TaxClass|null> */
    private array $taxClasses = [];

    /** @var list<LinePriceAdjuster>|null */
    private ?array $adjusters = null;

    /**
     * @param  string|null  $email  Für E-Mail-Beschränkungen und Nutzungslimits je Kunde
     * @param  array<string, string|null>  $billing  Rechnungsdaten für TaxExemption (leer im Warenkorb)
     */
    public function price(Cart $cart, ?string $country = null, ?string $email = null, ?int $userId = null, array $billing = []): CartSummary
    {
        $channel = app(ChannelContext::class)->current();
        $summary = new CartSummary;
        $summary->pricesIncludeTax = $channel->pricesIncludeTax;

        $items = $cart->items()->with(['product' => static fn ($q) => $q->withTrashed()->with('categories')])->get();

        foreach ($items->whereNull('parent_item_id') as $item) {
            $line = $this->buildLine($item, $items, $channel);

            if ($line === null) {
                $summary->removedProducts[] = $item->product->name ?? '';
                $summary->removedItemIds[] = $item->id;

                continue;
            }

            $summary->lines[] = $line;
        }

        // Kanal ohne Aktionen: weder Gutscheine noch Rabattregeln.
        $codes = ! $channel->promotions ? [] : array_values(array_unique(array_map(
            static fn (string $code): string => mb_strtolower(trim($code)),
            $cart->coupon_codes ?? [],
        )));

        $coupons = $this->validCoupons($codes, $summary, $email, $userId);

        if ($channel->promotions) {
            $this->applyDiscountRules($summary, $coupons !== []);
        }

        $this->applyCoupons($summary, $coupons);

        // Kleinunternehmer: an der Bestellung festhalten, damit Hinweis und Anzeige auch
        // nach einem späteren Wechsel zur Regelbesteuerung stimmen.
        $summary->taxExemption = ShopConfig::smallBusiness()
            ? TaxExemption::SMALL_BUSINESS
            : app(TaxExemption::class)->reasonFor($channel, $userId, $country !== null ? strtoupper($country) : null, $billing);
        $this->applyTax($summary, $this->taxCountry($country));

        return $summary;
    }

    /**
     * @param  Collection<int, CartItem>  $items
     */
    private function buildLine(CartItem $item, Collection $items, Channel $channel): ?CartLine
    {
        $product = $item->product;

        if ($product === null || $product->trashed() || ! $product->isPublished()
            || ! app(ChannelCatalog::class)->isAvailable($product, $channel)) {
            return null;
        }

        $quantity = $product->hasSingleQuantity() ? 1 : max(1, $item->quantity);
        /** @var array<string, string> $options */
        $options = $item->options ?? [];

        if (! $product->isBundle()) {
            return $this->adjusted($item, $product, $channel, $quantity, ChannelPrices::price($product, $channel), $options);
        }

        $bundleItems = $product->bundleItems()->with('product')->get()->keyBy('product_id');
        $children = [];
        $partsTotal = 0;

        foreach ($items->where('parent_item_id', $item->id) as $child) {
            /** @var BundleItem|null $bundleItem */
            $bundleItem = $bundleItems->get($child->product_id);

            if ($bundleItem === null || $child->product === null) {
                continue;
            }

            $partsTotal += ChannelPrices::bundlePart($bundleItem, $channel) * max(1, $child->quantity);
            $children[] = new CartLine($child, $child->product, max(1, $child->quantity), 0);
        }

        // Fester Set-Preis, sonst Summe der Teile (Preis je Teil).
        $price = ChannelPrices::price($product, $channel);
        $unitPrice = $price > 0 ? $price : $partsTotal;

        return $this->adjusted($item, $product, $channel, $quantity, $unitPrice, $options, $children);
    }

    /**
     * Wendet die LinePriceAdjuster nach Priorität an und hängt die Mengenregeln an.
     *
     * @param  array<string, string>  $options
     * @param  list<CartLine>  $children
     */
    private function adjusted(CartItem $item, Product $product, Channel $channel, int $quantity, int $unitPrice, array $options, array $children = []): CartLine
    {
        $pricing = new LinePricing($product, $channel, $quantity, $item, $unitPrice);

        foreach ($this->adjusters() as $adjuster) {
            $adjuster->adjust($pricing);
        }

        $fees = array_values(array_filter($pricing->fees, static fn (LineFee $fee): bool => $fee->amount !== 0));
        $line = new CartLine($item, $product, $quantity, max(0, $pricing->unitPrice), $options, $children, $fees);
        $line->rules = app(QuantityPolicy::class)->rules($product, $channel);

        return $line;
    }

    /**
     * @return list<LinePriceAdjuster>
     */
    private function adjusters(): array
    {
        if ($this->adjusters === null) {
            /** @var list<LinePriceAdjuster> $adjusters */
            $adjusters = iterator_to_array(app()->tagged(LinePriceAdjuster::TAG), false);
            usort($adjusters, static fn (LinePriceAdjuster $a, LinePriceAdjuster $b): int => $a->priority() <=> $b->priority());
            $this->adjusters = $adjusters;
        }

        return $this->adjusters;
    }

    /**
     * @param  list<string>  $codes
     * @return list<Coupon>
     */
    private function validCoupons(array $codes, CartSummary $summary, ?string $email, ?int $userId): array
    {
        $valid = [];
        $subtotal = $summary->subtotal();

        foreach ($codes as $code) {
            $coupon = Coupon::query()->byCode($code)->with('restrictions')->first();

            $error = $coupon === null
                ? 'not_found'
                : $this->couponError($coupon, $summary, $subtotal, $email, $userId, $valid);

            if ($error !== null) {
                $summary->couponErrors[$code] = (string) __("moonshine-shop::shop.coupon.{$error}");

                continue;
            }

            /** @var Coupon $coupon */
            $valid[] = $coupon;
        }

        return $valid;
    }

    /**
     * @param  list<Coupon>  $alreadyValid
     */
    private function couponError(Coupon $coupon, CartSummary $summary, int $subtotal, ?string $email, ?int $userId, array $alreadyValid): ?string
    {
        if (! $coupon->isValid()) {
            return 'invalid';
        }

        if ($coupon->minimum_amount !== null && $subtotal < $coupon->minimum_amount) {
            return 'minimum';
        }

        if ($coupon->maximum_amount !== null && $subtotal > $coupon->maximum_amount) {
            return 'maximum';
        }

        if ($coupon->allowed_emails !== null && $email !== null
            && ! \in_array(mb_strtolower($email), $coupon->allowed_emails, true)) {
            return 'email';
        }

        if ($coupon->usage_limit_per_user !== null && ($email !== null || $userId !== null)) {
            $used = CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where(static fn ($q) => $q
                    ->when($email !== null, static fn ($q) => $q->orWhere('email', mb_strtolower((string) $email)))
                    ->when($userId !== null, static fn ($q) => $q->orWhere('user_id', $userId)))
                ->count();

            if ($used >= $coupon->usage_limit_per_user) {
                return 'used';
            }
        }

        $individual = array_filter($alreadyValid, static fn (Coupon $c): bool => $c->individual_use);

        if ($individual !== [] || ($coupon->individual_use && $alreadyValid !== [])) {
            return 'individual_use';
        }

        if ($this->eligibleLines($coupon, $summary) === []) {
            return 'not_applicable';
        }

        return null;
    }

    /**
     * Positionen, auf die ein Gutschein wirkt (Einschränkungen und Angebotsartikel beachtet).
     *
     * @return list<CartLine>
     */
    private function eligibleLines(Coupon $coupon, CartSummary $summary): array
    {
        $restrictions = $coupon->restrictions;
        $included = $restrictions->where('is_excluded', false);
        $excluded = $restrictions->where('is_excluded', true);

        return array_values(array_filter($summary->lines, function (CartLine $line) use ($coupon, $included, $excluded): bool {
            // Aktionsrabatt („10 % auf alles“) zählt hier wie ein Angebot.
            if ($coupon->exclude_sale_items && ($line->product->isOnSale() || $line->product->promotionPercent() > 0)) {
                return false;
            }

            if ($excluded->contains(fn (CouponRestriction $r): bool => $this->matches($r, $line->product))) {
                return false;
            }

            return $included->isEmpty()
                || $included->contains(fn (CouponRestriction $r): bool => $this->matches($r, $line->product));
        }));
    }

    private function matches(CouponRestriction $restriction, Product $product): bool
    {
        return match ($restriction->restrictable_type) {
            Product::class => $restriction->restrictable_id === $product->id,
            Category::class => $product->categories->contains('id', $restriction->restrictable_id),
            default => false,
        };
    }

    private function applyDiscountRules(CartSummary $summary, bool $hasCoupons): void
    {
        // Aktionen im Preis (z. B. „10 % auf alles“) stecken schon in currentPrice().
        $rules = DiscountRule::query()
            ->where('is_active', true)
            ->where('type', DiscountRuleType::CategoryPercent)
            ->orderByDesc('priority')
            ->get()
            ->filter(static fn (DiscountRule $rule): bool => $rule->isRunning()
                && ($rule->combine_with_coupons || ! $hasCoupons));

        if ($rules->isEmpty()) {
            return;
        }

        foreach ($summary->lines as $line) {
            $best = 0;

            // Bisher nur ein Regeltyp: Prozent auf Kategorien.
            foreach ($rules as $rule) {
                $categoryIds = array_map('intval', (array) ($rule->conditions['category_ids'] ?? []));

                if ($line->product->categories->whereIn('id', $categoryIds)->isEmpty()) {
                    continue;
                }

                $best = max($best, (int) round($line->subtotal() * $rule->amount / 10_000));
            }

            $summary->ruleDiscount += $line->addDiscount($best);
        }
    }

    /**
     * @param  list<Coupon>  $coupons
     */
    private function applyCoupons(CartSummary $summary, array $coupons): void
    {
        foreach ($coupons as $coupon) {
            $lines = $this->eligibleLines($coupon, $summary);
            $applied = match ($coupon->type) {
                CouponType::Percent => $this->applyPercent($lines, $coupon->amount),
                CouponType::FixedProduct => $this->applyFixedPerProduct($lines, $coupon->amount),
                CouponType::FixedCart => $this->applyFixedCart($lines, $coupon->amount),
            };

            $summary->coupons[$coupon->code] = ['coupon' => $coupon, 'discount' => $applied];
        }
    }

    /**
     * @param  list<CartLine>  $lines
     */
    private function applyPercent(array $lines, int $basisPoints): int
    {
        $applied = 0;

        foreach ($lines as $line) {
            $applied += $line->addDiscount((int) round($line->remaining() * $basisPoints / 10_000));
        }

        return $applied;
    }

    /**
     * @param  list<CartLine>  $lines
     */
    private function applyFixedPerProduct(array $lines, int $cents): int
    {
        $applied = 0;

        foreach ($lines as $line) {
            $applied += $line->addDiscount($cents * $line->quantity);
        }

        return $applied;
    }

    /**
     * Fester Betrag auf den Warenkorb, anteilig auf die Positionen verteilt.
     * Rundungsreste gehen an die letzte Position.
     *
     * @param  list<CartLine>  $lines
     */
    private function applyFixedCart(array $lines, int $cents): int
    {
        $base = array_sum(array_map(static fn (CartLine $line): int => $line->remaining(), $lines));
        $amount = min($cents, $base);

        if ($amount <= 0) {
            return 0;
        }

        $applied = 0;
        $last = \count($lines) - 1;

        foreach ($lines as $index => $line) {
            $share = $index === $last
                ? $amount - $applied
                : (int) floor($amount * $line->remaining() / $base);

            $applied += $line->addDiscount($share);
        }

        return $applied;
    }

    private function applyTax(CartSummary $summary, ?string $country): void
    {
        foreach ($summary->lines as $line) {
            $rate = ShopConfig::smallBusiness() || $summary->taxExemption !== null
                ? 0
                : ($this->taxClassFor($line->product)?->rateFor($country)->rate ?? 0);

            $line->taxRate = $rate;
            $line->taxAdded = ! $summary->pricesIncludeTax;
            $line->taxAmount = match (true) {
                $rate <= 0 => 0,
                $summary->pricesIncludeTax => (int) round($line->total() * $rate / (10_000 + $rate)),
                default => (int) round($line->total() * $rate / 10_000),
            };
        }
    }

    private function taxClassFor(Product $product): ?TaxClass
    {
        $key = $product->tax_class_id ?? 0;

        if (! \array_key_exists($key, $this->taxClasses)) {
            $this->taxClasses[$key] = ($product->tax_class_id !== null
                ? TaxClass::query()->with('rates')->find($product->tax_class_id)
                : null) ?? TaxClass::query()->with('rates')->where('is_default', true)->first();
        }

        return $this->taxClasses[$key];
    }

    /**
     * Steuerland: Shop-Standort oder Rechnungsland, je nach Konfiguration.
     */
    private function taxCountry(?string $billingCountry): string
    {
        $base = (string) config('moonshine-shop.tax.base_country', 'DE');

        return config('moonshine-shop.tax.based_on') === 'billing' && $billingCountry !== null
            ? strtoupper($billingCountry)
            : $base;
    }
}
