<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Support\OrderClipboard;

function clipboardItem(Order $order, array $attributes): int
{
    return (int) $order->items()->create([
        'quantity' => 1,
        'unit_price' => 0,
        'subtotal' => 0,
        'tax_rate' => 0,
        'tax_amount' => 0,
        'total' => 0,
        ...$attributes,
    ])->getKey();
}

it('gibt den Bestellinhalt als Text mit Optionen und Set-Inhalt aus', function (): void {
    config()->set('moonshine-shop.order_copy.heading', 'Заказ :number');

    $order = Order::factory()->create(['number' => '9465']);
    $set = clipboardItem($order, [
        'name' => 'Demo_Deer',
        'options' => [
            'Homepage Link' => 'https://radio-sonne.test/index.php',
            'Text im Header' => 'Musik, die das Herz erwärmt',
            'Leer' => '',
            'System' => 'CMS Mobile (vom Kunden bestätigt)',
        ],
    ]);
    clipboardItem($order, ['name' => 'Demo_Deer', 'parent_item_id' => $set]);
    clipboardItem($order, ['name' => 'Wallpaper-Set WD_Deer', 'parent_item_id' => $set]);
    clipboardItem($order, ['name' => 'Mittelbilder-Set Demo_Deer', 'parent_item_id' => $set]);
    clipboardItem($order, ['name' => 'Demo_Advent', 'quantity' => 2]);

    expect(OrderClipboard::text($order->fresh()))->toBe(<<<'TEXT'
        Заказ 9465

        Demo_Deer

        System: CMS Mobile
        Homepage Link: https://radio-sonne.test/index.php
        Text im Header: Musik, die das Herz erwärmt

        └ Wallpaper-Set WD_Deer
        └ Mittelbilder-Set Demo_Deer

        2× Demo_Advent

        TEXT);
});

it('nutzt ohne Einstellung die übersetzte Überschrift', function (): void {
    $order = Order::factory()->create(['number' => '42']);

    expect(OrderClipboard::text($order))->toBe("Bestellung 42\n");
});
