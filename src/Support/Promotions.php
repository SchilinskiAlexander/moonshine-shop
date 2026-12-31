<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Enums\DiscountRuleType;
use SchilinskiAlexander\MoonShineShop\Models\DiscountRule;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Aktionen: Rabattregeln, die direkt im Produktpreis wirken („10 % auf alles“),
 * und das Aktionsbanner mit Countdown.
 *
 * Als scoped Singleton gebunden (ShopServiceProvider): Regeln werden je Request
 * bzw. Queue-Job einmal geladen.
 */
final class Promotions
{
    /** @var Collection<int, DiscountRule>|null */
    private ?Collection $priceRules = null;

    /** @var Collection<int, DiscountRule>|null */
    private ?Collection $bannerRules = null;

    public static function instance(): self
    {
        return app(self::class);
    }

    /**
     * Aktionsrabatt für ein Produkt in Basispunkten (1000 = 10 %); bei mehreren
     * laufenden Aktionen zählt die höchste.
     */
    public static function percentFor(Product $product, ?CarbonInterface $at = null): int
    {
        $rules = self::instance()->priceRules()->filter(static fn (DiscountRule $rule): bool => $rule->isRunning($at));

        $best = 0;

        foreach ($rules as $rule) {
            $excluded = array_map('intval', (array) ($rule->conditions['exclude_category_ids'] ?? []));

            if ($excluded !== [] && $product->categories->whereIn('id', $excluded)->isNotEmpty()) {
                continue;
            }

            $best = max($best, min(10_000, $rule->amount));
        }

        return $best;
    }

    /**
     * Laufende Regel mit Bannertext (höchste Priorität) für den Kopf der Seite.
     */
    public static function banner(?CarbonInterface $at = null): ?DiscountRule
    {
        // Kanal ohne Aktionen (z. B. B2B mit festen Preisen): kein Banner.
        if (! app(ChannelContext::class)->current()->promotions) {
            return null;
        }

        return self::instance()->bannerRules()->first(static fn (DiscountRule $rule): bool => $rule->isRunning($at));
    }

    /**
     * Restzeit als Text, z. B. „noch 6 Tage 4 Std. 12 Min.“ (unter einem Tag mit Sekunden).
     * Gleiches Format wie der Countdown im Banner (JavaScript).
     */
    public static function remaining(CarbonInterface $end, ?CarbonInterface $now = null): string
    {
        $seconds = max(0, $end->getTimestamp() - ($now ?? now())->getTimestamp());
        $days = intdiv($seconds, 86_400);
        $seconds -= $days * 86_400;
        $hours = intdiv($seconds, 3_600);
        $seconds -= $hours * 3_600;
        $minutes = intdiv($seconds, 60);
        $seconds -= $minutes * 60;

        $h = __('moonshine-shop::shop.promo.hours');
        $m = __('moonshine-shop::shop.promo.minutes');

        $parts = $days > 0
            ? [$days.' '.trans_choice('moonshine-shop::shop.promo.day', $days), "{$hours} {$h}", "{$minutes} {$m}"]
            : ["{$hours} {$h}", "{$minutes} {$m}", $seconds.' '.__('moonshine-shop::shop.promo.seconds')];

        return __('moonshine-shop::shop.promo.remaining').' '.implode(' ', $parts);
    }

    /**
     * Aktive Regeln, die im Preis wirken (Zeitraum wird je Aufruf geprüft).
     *
     * @return Collection<int, DiscountRule>
     */
    public function priceRules(): Collection
    {
        return $this->priceRules ??= DiscountRule::query()
            ->where('is_active', true)
            ->whereIn('type', array_values(array_map(
                static fn (DiscountRuleType $type): string => $type->value,
                array_filter(DiscountRuleType::cases(), static fn (DiscountRuleType $type): bool => $type->isPriceLevel()),
            )))
            ->orderByDesc('priority')
            ->get();
    }

    /**
     * @return Collection<int, DiscountRule>
     */
    public function bannerRules(): Collection
    {
        return $this->bannerRules ??= DiscountRule::query()
            ->where('is_active', true)
            ->whereNotNull('banner_text')
            ->where('banner_text', '!=', '')
            ->orderByDesc('priority')
            ->orderBy('ends_at')
            ->get();
    }

    /**
     * Nach dem Speichern einer Regel im selben Request neu laden.
     */
    public function forget(): void
    {
        $this->priceRules = null;
        $this->bannerRules = null;
    }
}
