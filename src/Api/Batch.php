<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Api;

/**
 * Meerdere Core-aanroepen in één verzoek via `tool.trunk`, zoals `emol_trunk` in 7.x.
 *
 * ```php
 * $batch = new Batch($client);
 * $job = $batch->add('job', 'getFullPublished', [6]);
 * $texts = $batch->add('job', 'getCustomTexts', [6]);
 * $results = $batch->run();
 * $results[$job]; $results[$texts];
 * ```
 */
final class Batch
{
    /** @var list<array{class: string, method: string, arguments: list<mixed>}> */
    private array $calls = [];

    public function __construct(private readonly Client $client)
    {
    }

    /** @param list<mixed> $arguments @return int de index van het antwoord */
    public function add(string $service, string $method, array $arguments = []): int
    {
        $this->calls[] = ['class' => $service, 'method' => $method, 'arguments' => array_values($arguments)];

        return count($this->calls) - 1;
    }

    /**
     * @return array<int, mixed> per index het resultaat; `null` voor een aanroep die niets gaf of als de
     *                           batch als geheel mislukte
     */
    public function run(): array
    {
        if ($this->calls === []) {
            return [];
        }

        $responses = $this->client->tryCall('tool', 'trunk', [$this->calls]);
        $results = array_fill(0, count($this->calls), null);
        if (is_array($responses)) {
            foreach (array_values($responses) as $index => $response) {
                if (array_key_exists($index, $results)) {
                    $results[$index] = $response;
                }
            }
        }
        $this->calls = [];

        return $results;
    }
}
