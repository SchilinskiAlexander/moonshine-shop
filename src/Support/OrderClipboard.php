<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Support\Collection;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\OrderItem;

/**
 * Bestellinhalt als schlichter Text zum Kopieren (z. B. zur Weitergabe an die Bearbeitung):
 *
 *   Bestellung 9465
 *
 *   Demo_Deer
 *
 *   System: CMS Mobile
 *   Homepage Link: https://…
 *
 *   └ Wallpaper-Set WD_Deer
 *   └ Mittelbilder-Set Demo_Deer
 *
 * Überschrift über `moonshine-shop.order_copy.heading` einstellbar (Platzhalter `:number`).
 */
final class OrderClipboard
{
    public static function text(Order $order): string
    {
        $heading = (string) (config('moonshine-shop.order_copy.heading')
            ?: __('moonshine-shop::admin.order_card.title', ['number' => ':number']));

        /** @var Collection<int, OrderItem> $items */
        $items = $order->items->sortBy('id');
        $children = $items->whereNotNull('parent_item_id')->groupBy('parent_item_id');

        $blocks = [str_replace(':number', (string) $order->number, $heading)];

        foreach ($items->whereNull('parent_item_id') as $item) {
            $blocks[] = self::item($item, $children->get($item->id, collect()));
        }

        return implode("\n\n", $blocks)."\n";
    }

    /**
     * @param  Collection<int, OrderItem>  $children
     */
    private static function item(OrderItem $item, Collection $children): string
    {
        $parts = [($item->quantity > 1 ? $item->quantity.'× ' : '').$item->name];

        $options = [];
        foreach ($item->options ?? [] as $label => $value) {
            $value = is_array($value) ? implode(', ', array_filter(array_map('strval', $value))) : trim((string) $value);

            if ($value === '') {
                continue;
            }

            // System zuerst (auch das alte Feld „CMS System“), ohne den Zusatz „(vom Kunden bestätigt)“.
            if (stripos((string) $label, 'system') !== false) {
                array_unshift($options, $label.': '.self::withoutConfirmation($value));
            } else {
                $options[] = $label.': '.$value;
            }
        }

        if ($options !== []) {
            $parts[] = implode("\n", $options);
        }

        // Set-Inhalt; ein Bestandteil mit demselben Namen wie das Set selbst bringt keine Information.
        $lines = $children
            ->reject(static fn (OrderItem $child): bool => $child->name === $item->name)
            ->map(static fn (OrderItem $child): string => '└ '.($child->quantity > 1 ? $child->quantity.'× ' : '').$child->name);

        if ($lines->isNotEmpty()) {
            $parts[] = $lines->implode("\n");
        }

        return implode("\n\n", $parts);
    }

    private static function withoutConfirmation(string $value): string
    {
        foreach (['de', 'en', 'ru'] as $locale) {
            $suffix = str_replace(':system', '', (string) __('moonshine-shop::shop.system.confirmed', [], $locale));

            if ($suffix !== '' && str_ends_with($value, $suffix)) {
                return substr($value, 0, -strlen($suffix));
            }
        }

        return $value;
    }
}
