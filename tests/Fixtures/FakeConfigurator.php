<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SchilinskiAlexander\MoonShineShop\Cart\Configuration;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductConfigurator;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Übernimmt Produkte mit SKU `CFG-*` im Kanal `b2c`; verlangt das Feld `design`.
 */
final class FakeConfigurator implements ProductConfigurator
{
    public function priority(): int
    {
        return 10;
    }

    public function handles(Product $product, Channel $channel): bool
    {
        return $channel->key === 'b2c' && Str::startsWith((string) $product->sku, 'CFG-');
    }

    public function render(Product $product, Channel $channel, array $context): string
    {
        return '<div data-fake-configurator>Konfigurator für '.e($product->name).' (ab '.$context['rules']->min.')</div>';
    }

    public function configure(Product $product, Channel $channel, Request $request): Configuration
    {
        $design = $request->input('design');

        if (! \is_string($design) || $design === '') {
            throw ValidationException::withMessages(['design' => 'Bitte speichern Sie zuerst Ihre Gestaltung.']);
        }

        return new Configuration(['Gestaltung' => 'gespeichert'], ['design' => $design]);
    }
}
