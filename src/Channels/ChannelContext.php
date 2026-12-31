<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Channels;

/**
 * Kanal des aktuellen Requests (gesetzt von der Middleware `shop.channel`).
 * Außerhalb von Kanalrouten (Konsole, Admin, Queue) gilt der Standardkanal.
 */
final class ChannelContext
{
    private ?Channel $channel = null;

    public function __construct(private readonly ChannelRegistry $registry) {}

    public function current(): Channel
    {
        return $this->channel ?? $this->registry->default();
    }

    public function set(Channel $channel): void
    {
        $this->channel = $channel;
    }

    /**
     * Führt `$callback` im angegebenen Kanal aus (z. B. Links in Mails zu einer
     * Bestellung) und stellt danach den vorherigen Kanal wieder her.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function using(?Channel $channel, callable $callback): mixed
    {
        $previous = $this->channel;
        $this->channel = $channel ?? $this->registry->default();

        try {
            return $callback();
        } finally {
            $this->channel = $previous;
        }
    }
}
