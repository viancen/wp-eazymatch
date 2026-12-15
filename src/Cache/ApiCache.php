<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Cache;

use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Api\Client;

/**
 * Korte cache voor publieke Core-gegevens (vacatures, lijsten, bomen). Nooit voor gegevens van een
 * ingelogde bezoeker: daarvoor gaat de aanroep altijd rechtstreeks naar Core.
 *
 * Gebruikt transients, dus met een object-cache (Redis, Memcached) automatisch daar. Legen gaat via een
 * versienummer, zodat niet elke sleutel apart gewist hoeft te worden.
 */
class ApiCache
{
    public const DEFAULT_TTL = 5 * MINUTE_IN_SECONDS;
    private const VERSION_OPTION = 'emol_cache_version';

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @param list<mixed> $arguments
     *
     * @throws ApiException alleen als er niets in de cache staat en Core faalt
     */
    public function remember(string $service, string $method, array $arguments = [], ?int $ttl = null): mixed
    {
        $ttl ??= (int) apply_filters('eazymatch_cache_ttl', self::DEFAULT_TTL, $service, $method);
        if ($ttl <= 0) {
            return $this->client->call($service, $method, $arguments);
        }

        $key = $this->key($service, $method, $arguments);
        $cached = get_transient($key);
        if (is_array($cached) && array_key_exists('v', $cached)) {
            return $cached['v'];
        }

        $value = $this->client->call($service, $method, $arguments);
        set_transient($key, ['v' => $value], $ttl);

        return $value;
    }

    /** @param list<mixed> $arguments */
    public function tryRemember(string $service, string $method, array $arguments = [], mixed $fallback = null, ?int $ttl = null): mixed
    {
        try {
            return $this->remember($service, $method, $arguments, $ttl);
        } catch (ApiException) {
            return $fallback;
        }
    }

    /**
     * Cachet het resultaat van een eigen functie (bijvoorbeeld een batch van aanroepen). Een `null`-resultaat
     * wordt niet bewaard, zodat een storing bij Core niet vijf minuten blijft hangen.
     *
     * @param callable(): mixed $producer
     */
    public function rememberValue(string $name, array $context, callable $producer, ?int $ttl = null): mixed
    {
        $ttl ??= (int) apply_filters('eazymatch_cache_ttl', self::DEFAULT_TTL, $name, '');
        $key = $this->key('value', $name, $context);
        if ($ttl > 0) {
            $cached = get_transient($key);
            if (is_array($cached) && array_key_exists('v', $cached)) {
                return $cached['v'];
            }
        }
        $value = $producer();
        if ($ttl > 0 && $value !== null) {
            set_transient($key, ['v' => $value], $ttl);
        }

        return $value;
    }

    /** Maakt alle gecachte Core-gegevens ongeldig. */
    public function flush(): void
    {
        update_option(self::VERSION_OPTION, (int) get_option(self::VERSION_OPTION, 1) + 1, true);
    }

    /** @param list<mixed> $arguments */
    private function key(string $service, string $method, array $arguments): string
    {
        $version = (int) get_option(self::VERSION_OPTION, 1);
        $hash = md5((string) wp_json_encode([$this->client->instance(), $service, $method, $arguments, $version]));

        return 'emol_c_' . $hash;
    }
}
