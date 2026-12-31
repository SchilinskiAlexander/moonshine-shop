<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\CheckoutBillingExtension;

/**
 * Im Kanal b2b: Pflichtfeld „Bestellzeichen“, USt-IdNr. setzt der Server.
 */
final class FakeCheckoutBillingExtension implements CheckoutBillingExtension
{
    public function partial(Channel $channel): ?string
    {
        return $channel->key === 'b2b' ? 'fixtures::billing-extension' : null;
    }

    public function rules(Channel $channel): array
    {
        return $channel->key === 'b2b' ? ['billing.reference' => ['required', 'string', 'max:50']] : [];
    }

    public function billing(array $validated, Channel $channel, ?Model $customer): array
    {
        return $channel->key === 'b2b' ? [...$validated, 'vat_id' => 'DE123456789'] : $validated;
    }
}
