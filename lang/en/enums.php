<?php

declare(strict_types=1);

return [
    'product_type' => [
        'simple' => 'Simple product',
        'bundle' => 'Bundle',
    ],
    'product_status' => [
        'draft' => 'Draft',
        'published' => 'Published',
        'private' => 'Private',
    ],
    'product_relation_type' => [
        'upsell' => 'Upsell',
        'cross_sell' => 'Cross-sell',
    ],
    'attribute_type' => [
        'select' => 'Select',
        'image' => 'Image',
        'text' => 'Text',
    ],
    'coupon_type' => [
        'percent' => 'Percent',
        'fixed_cart' => 'Fixed cart discount',
        'fixed_product' => 'Fixed product discount',
    ],
    'discount_rule_type' => [
        'category_percent' => 'Percent on category',
        'all_percent' => 'Promotion: percent on everything (in price)',
    ],
    'payment_status' => [
        'unpaid' => 'Unpaid',
        'paid' => 'Paid',
        'partially_refunded' => 'Partially refunded',
        'refunded' => 'Refunded',
        'failed' => 'Failed',
    ],
    'note_author_type' => [
        'system' => 'System',
        'admin' => 'Admin',
        'customer' => 'Customer',
    ],
    'order_status' => [
        'pending' => 'Pending payment',
        'on_hold' => 'On hold',
        'processing' => 'Processing',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'refunded' => 'Refunded',
        'failed' => 'Failed',
    ],
];
