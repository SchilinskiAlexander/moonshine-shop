<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

/**
 * Leitet alte Produkt-, Kategorie- und Schlagwort-Pfade dauerhaft (301) auf
 * die aktuell konfigurierten Pfade um.
 */
final class LegacyRedirectController
{
    public function __invoke(Request $request, string $path): RedirectResponse
    {
        $type = (string) $request->route('type');
        $prefix = app(ChannelRegistry::class)->default()->prefix;
        $target = '/'.ltrim($prefix.'/'.ShopConfig::route($type), '/').'/'.trim($path, '/');
        $query = $request->getQueryString();

        return redirect($target.($query !== null ? '?'.$query : ''), 301);
    }
}
