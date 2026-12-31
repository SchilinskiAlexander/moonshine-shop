<?php

declare(strict_types=1);

return [
    'product_type' => [
        'simple' => 'Einfaches Produkt',
        'bundle' => 'Set',
    ],
    'product_status' => [
        'draft' => 'Entwurf',
        'published' => 'Veröffentlicht',
        'private' => 'Privat',
    ],
    'product_relation_type' => [
        'upsell' => 'Upsell',
        'cross_sell' => 'Cross-Sell',
    ],
    'attribute_type' => [
        'select' => 'Auswahl',
        'image' => 'Bild',
        'text' => 'Text',
    ],
    'coupon_type' => [
        'percent' => 'Prozent',
        'fixed_cart' => 'Fester Betrag auf den Warenkorb',
        'fixed_product' => 'Fester Betrag je Produkt',
    ],
    'discount_rule_type' => [
        'category_percent' => 'Prozent auf Kategorie',
        'all_percent' => 'Aktion: Prozent auf alles (im Preis)',
    ],
    'payment_status' => [
        'unpaid' => 'Offen',
        'paid' => 'Bezahlt',
        'partially_refunded' => 'Teilweise erstattet',
        'refunded' => 'Erstattet',
        'failed' => 'Fehlgeschlagen',
    ],
    'note_author_type' => [
        'system' => 'System',
        'admin' => 'Admin',
        'customer' => 'Kunde',
    ],
    'order_status' => [
        'pending' => 'Zahlung ausstehend',
        'on_hold' => 'Wartet auf Überweisung',
        'processing' => 'In Bearbeitung',
        'completed' => 'Abgeschlossen',
        'cancelled' => 'Storniert',
        'refunded' => 'Erstattet',
        'failed' => 'Fehlgeschlagen',
    ],
];
