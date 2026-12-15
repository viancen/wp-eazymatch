<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Candidates;

use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Api\Batch;
use EazyMatch\WordPress\Api\Client;
use EazyMatch\WordPress\Cache\ApiCache;

/** Gepubliceerde kandidaten (cv-database) uit Core. Aanroepen gelijk aan 7.x. */
final class CandidateRepository
{
    public function __construct(private readonly Client $client, private readonly ApiCache $cache)
    {
    }

    /** @return list<array<string, mixed>> */
    public function published(int|string $limit): array
    {
        $result = $this->cache->tryRemember('applicant', 'getPublished', [$limit], []);

        return is_array($result) ? array_values($result) : [];
    }

    /**
     * `applicant.siteSearchCount` en `applicant.siteSearch`.
     *
     * @param array<string, mixed> $search
     *
     * @return array{total: int, result: list<array<string, mixed>>}
     *
     * @throws ApiException
     */
    public function search(array $search, int $offset, int $limit): array
    {
        $total = (int) $this->cache->remember('applicant', 'siteSearchCount', [$search]);
        $result = $total > 0 ? $this->cache->remember('applicant', 'siteSearch', [$search, $offset, $limit]) : [];

        return ['total' => $total, 'result' => is_array($result) ? array_values($result) : []];
    }

    /** @param array<string, mixed> $filter @return list<array<string, mixed>> */
    public function siteSearch(array $filter, int $offset, int $limit): array
    {
        $result = $this->cache->tryRemember('applicant', 'siteSearch', [$filter, $offset, $limit], []);

        return is_array($result) ? array_values($result) : [];
    }

    /**
     * Samenvatting en competenties van één kandidaat.
     *
     * @return array{candidate: array<string, mixed>|null, competences: list<array<string, mixed>>}
     */
    public function detail(int $id): array
    {
        $bundle = $this->cache->rememberValue('candidate-detail', [$id], function () use ($id): ?array {
            $batch = new Batch($this->client);
            $summary = $batch->add('applicant', 'getPublishedSummary', [$id]);
            $competences = $batch->add('applicant', 'getPublishedCompetence', [$id]);
            $results = $batch->run();
            if (! is_array($results[$summary]) || empty($results[$summary]['id'])) {
                return null;
            }

            return ['candidate' => $results[$summary], 'competences' => is_array($results[$competences]) ? $results[$competences] : []];
        });

        return is_array($bundle) ? $bundle : ['candidate' => null, 'competences' => []];
    }

    /** Bestaat deze kandidaat (gepubliceerd)? `applicant.getPublishedId`. */
    public function exists(int $id): bool
    {
        return $id > 0 && ! empty($this->cache->tryRemember('applicant', 'getPublishedId', [$id], null));
    }
}
