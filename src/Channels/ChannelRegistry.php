<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Channels;

/**
 * Alle konfigurierten Kanäle. Der erste Eintrag ist der Standardkanal: Er hat
 * ohne eigene Angaben kein URL-Präfix und den Routennamen `shop`, sodass ein
 * Shop ohne Kanal-Konfiguration genau wie bisher funktioniert.
 */
final class ChannelRegistry
{
    private const string KEY_PATTERN = '/^[a-z][a-z0-9_]{0,31}$/';

    /**
     * @param  array<string, Channel>  $channels
     */
    private function __construct(private readonly array $channels) {}

    /**
     * @param  array<array-key, mixed>  $config  `moonshine-shop.channels`
     *
     * @throws InvalidChannelConfiguration
     */
    public static function fromConfig(array $config, string $baseCookie = 'shop_cart'): self
    {
        if ($config === []) {
            throw InvalidChannelConfiguration::empty();
        }

        $channels = [];
        $first = true;

        foreach ($config as $key => $settings) {
            $key = (string) $key;

            if (preg_match(self::KEY_PATTERN, $key) !== 1) {
                throw InvalidChannelConfiguration::invalidKey($key);
            }

            $settings = \is_array($settings) ? $settings : [];

            $channels[$key] = new Channel(
                key: $key,
                label: (string) ($settings['label'] ?? $key),
                prefix: trim((string) ($settings['prefix'] ?? ($first ? '' : $key)), '/'),
                routeName: trim((string) ($settings['route_name'] ?? ($first ? 'shop' : $key.'.shop')), '.'),
                cartCookie: (string) ($settings['cart_cookie'] ?? ($first ? $baseCookie : $baseCookie.'_'.$key)),
                isDefault: $first,
                middleware: self::strings($settings['middleware'] ?? []),
                storefrontMiddleware: self::strings($settings['storefront_middleware'] ?? []),
                accountMiddleware: self::strings($settings['account_middleware'] ?? []),
                bannerPartials: self::strings($settings['banner_partials'] ?? []),
                pricesIncludeTax: (bool) ($settings['prices_include_tax'] ?? true),
                promotions: (bool) ($settings['promotions'] ?? true),
                paymentMethods: isset($settings['payment_methods']) ? self::strings($settings['payment_methods']) : null,
                orderNumberPrefix: isset($settings['order_number_prefix']) ? (string) $settings['order_number_prefix'] : null,
            );

            $first = false;
        }

        self::assertUnique($channels, 'prefix', 'das URL-Präfix');
        self::assertUnique($channels, 'routeName', 'den Routennamen');
        self::assertUnique($channels, 'cartCookie', 'das Warenkorb-Cookie');

        return new self($channels);
    }

    /**
     * @return array<string, Channel>
     */
    public function all(): array
    {
        return $this->channels;
    }

    public function default(): Channel
    {
        return $this->channels[array_key_first($this->channels)];
    }

    public function find(?string $key): ?Channel
    {
        return $key !== null ? ($this->channels[$key] ?? null) : null;
    }

    /**
     * @throws InvalidChannelConfiguration
     */
    public function get(string $key): Channel
    {
        return $this->find($key) ?? throw InvalidChannelConfiguration::invalidKey($key);
    }

    public function count(): int
    {
        return \count($this->channels);
    }

    /**
     * Kanäle in Registrierungsreihenfolge für Routen: mit Präfix zuerst, damit
     * Pfade wie `/b2b/shop/produkt/x` nicht vom Standardkanal geschluckt werden.
     *
     * @return list<Channel>
     */
    public function forRouting(): array
    {
        $channels = array_values($this->channels);
        usort($channels, static fn (Channel $a, Channel $b): int => ($a->prefix === '') <=> ($b->prefix === ''));

        return $channels;
    }

    /**
     * @param  array<string, Channel>  $channels
     */
    private static function assertUnique(array $channels, string $property, string $label): void
    {
        $seen = [];

        foreach ($channels as $channel) {
            $seen[$channel->{$property}][] = $channel->key;
        }

        foreach ($seen as $value => $keys) {
            if (\count($keys) > 1) {
                throw InvalidChannelConfiguration::duplicate($label, (string) $value, $keys);
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $value): array
    {
        return array_values(array_map('strval', array_filter((array) $value, static fn (mixed $item): bool => \is_string($item) && $item !== '')));
    }
}
