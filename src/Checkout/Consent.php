<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Checkout;

/**
 * Eine Checkbox im Checkout.
 *
 * `labelHtml` darf Links enthalten und muss vom Anbieter bereits escaped sein.
 */
final readonly class Consent
{
    public function __construct(
        public string $key,
        public string $labelHtml,
        public bool $required = true,
    ) {}

    /**
     * Wortlaut ohne HTML, für die Speicherung an der Bestellung.
     */
    public function text(): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($this->labelHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
