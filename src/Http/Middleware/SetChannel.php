<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setzt den Kanal einer Shop-Route (Alias `shop.channel:{key}`). Läuft vor
 * Anmelde-Middleware, damit deren Weiterleitungen im richtigen Kanal landen.
 */
final class SetChannel
{
    public function __construct(
        private readonly ChannelRegistry $registry,
        private readonly ChannelContext $context,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $channel): Response
    {
        $this->context->set($this->registry->get($channel));

        return $next($request);
    }
}
