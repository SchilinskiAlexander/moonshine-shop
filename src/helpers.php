<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Vite;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl;

if (! function_exists('shop_route')) {
    /**
     * Shop-URL im aktuellen Kanal, z. B. `shop_route('cart')`.
     *
     * @param  mixed  $parameters
     */
    function shop_route(string $suffix, $parameters = [], bool $absolute = true): string
    {
        return ChannelUrl::route($suffix, $parameters, $absolute);
    }
}

if (! function_exists('shop_csp_nonce')) {
    /**
     * Nonce für `<style>` und `<script>` im Shop, damit eine Content-Security-Policy
     * ohne 'unsafe-inline' greift. Die App setzt sie mit `Vite::useCspNonce()`;
     * ohne Nonce bleibt das Attribut leer und wirkungslos.
     */
    function shop_csp_nonce(): string
    {
        return (string) Vite::cspNonce();
    }
}
