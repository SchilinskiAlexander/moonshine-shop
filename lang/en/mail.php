<?php

declare(strict_types=1);

return [
    'greeting' => 'Hello :name,',
    'greeting_anonymous' => 'Hello,',
    'closing' => 'Best regards',
    'reset' => [
        'subject' => 'New password for your account at :site',
        'heading' => 'Set a new password',
        'text' => 'you requested a new password for your customer account. Use the button to set it.',
        'button' => 'Set new password',
        'valid' => 'The link is valid for :count minutes.',
        'ignore' => 'Did not request a new password? Then you can ignore this email, your password stays unchanged.',
    ],
    'view_order' => 'View order',
    'order_details' => 'Order :number',
    'tax_included' => 'VAT included',
    'tax_excluded' => 'plus VAT',
    'consents_heading' => 'Your declarations when ordering',
    'consents_intro' => 'When placing your order on :date you made the following declarations:',

    'confirmation' => [
        'subject' => 'Your order :number at :shop',
        'heading' => 'Thank you for your order!',
        'intro' => 'we have received your order :number from :date. Here are all the details.',
    ],
    'payment_received' => [
        'subject' => 'Payment for order :number received',
        'heading' => 'Payment received',
        'intro' => 'we have received your payment for order :number. We are now processing your order.',
    ],
    'completed' => [
        'subject' => 'Your order :number is ready',
        'heading' => 'Your order is ready',
        'intro' => 'your order :number is complete. Thank you for your purchase.',
    ],
    'cancelled' => [
        'subject' => 'Order :number has been cancelled',
        'heading' => 'Order cancelled',
        'intro' => 'your order :number from :date has been cancelled. If you have any questions, simply reply to this email.',
    ],
    'refunded' => [
        'subject' => 'Order :number has been refunded',
        'heading' => 'Order refunded',
        'intro' => 'the amount for your order :number has been refunded. Depending on the payment method it may take a few days to appear.',
    ],
    'new_order_admin' => [
        'subject' => '[:shop] New order :number',
        'heading' => 'New order :number',
        'intro' => 'Received on :date.',
    ],
];
