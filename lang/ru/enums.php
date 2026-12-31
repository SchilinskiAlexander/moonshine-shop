<?php

declare(strict_types=1);

return [
    'product_type' => [
        'simple' => 'Простой товар',
        'bundle' => 'Комплект',
    ],
    'product_status' => [
        'draft' => 'Черновик',
        'published' => 'Опубликовано',
        'private' => 'Приватно',
    ],
    'product_relation_type' => [
        'upsell' => 'Upsell',
        'cross_sell' => 'Cross-Sell',
    ],
    'attribute_type' => [
        'select' => 'Выбор',
        'image' => 'Изображение',
        'text' => 'Текст',
    ],
    'coupon_type' => [
        'percent' => 'Процент',
        'fixed_cart' => 'Фиксированная сумма на корзину',
        'fixed_product' => 'Фиксированная сумма на товар',
    ],
    'discount_rule_type' => [
        'category_percent' => 'Процент на категорию',
        'all_percent' => 'Акция: процент на все (в цене)',
    ],
    'payment_status' => [
        'unpaid' => 'Не оплачен',
        'paid' => 'Оплачен',
        'partially_refunded' => 'Средства частично возвращены',
        'refunded' => 'Средства возвращены',
        'failed' => 'Ошибка оплаты',
    ],
    'note_author_type' => [
        'system' => 'Система',
        'admin' => 'Администратор',
        'customer' => 'Клиент',
    ],
    'order_status' => [
        'pending' => 'Ожидает оплаты',
        'on_hold' => 'Ожидает банковского перевода',
        'processing' => 'В обработке',
        'completed' => 'Выполнен',
        'cancelled' => 'Отменен',
        'refunded' => 'Средства возвращены',
        'failed' => 'Не удался',
    ],
];
