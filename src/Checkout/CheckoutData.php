<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Checkout;

/**
 * Geprüfte Eingaben aus dem Checkout-Formular.
 */
final readonly class CheckoutData
{
    /**
     * @param  array<string, string|null>  $billing  first_name, last_name, company, address_1, address_2, postcode, city, country, phone
     * @param  list<array{key: string, text: string, accepted_at: string}>  $consents  erteilte Einwilligungen
     */
    public function __construct(
        public string $email,
        public array $billing,
        public string $paymentMethod,
        public ?string $customerNote = null,
        public ?int $userId = null,
        public ?string $ip = null,
        public ?string $userAgent = null,
        public string $locale = 'de',
        public array $consents = [],
    ) {}

    public function country(): ?string
    {
        $country = $this->billing['country'] ?? null;

        return $country !== null && $country !== '' ? strtoupper($country) : null;
    }
}
