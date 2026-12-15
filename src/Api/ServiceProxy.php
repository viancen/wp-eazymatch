<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Api;

/**
 * `$api->job->getPublished(5)` zoals in 7.x. Een fout geeft, net als toen, `null` terug; nieuwe code
 * gebruikt bij voorkeur `Client::call`, dat een exceptie gooit.
 */
final class ServiceProxy
{
    public function __construct(private readonly Client $client, private readonly string $service)
    {
    }

    /** @param list<mixed> $arguments */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->client->tryCall($this->service, $method, array_values($arguments));
    }
}
