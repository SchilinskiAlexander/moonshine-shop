<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

/**
 * Name unter der Grußformel der Kundenmails (moonshine-shop.mail.signature, sonst App-Name).
 */
final class MailSignature
{
    public static function name(): string
    {
        $signature = config('moonshine-shop.mail.signature');

        return is_string($signature) && trim($signature) !== '' ? trim($signature) : (string) config('app.name');
    }
}
