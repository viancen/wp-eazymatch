<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Jobs;

use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Api\Batch;
use EazyMatch\WordPress\Api\Client;
use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Settings\Options;

/** Gepubliceerde vacatures uit Core, met korte cache. Alle aanroepen en argumenten zijn die van 7.x. */
final class JobRepository
{
    public function __construct(private readonly Client $client, private readonly ApiCache $cache)
    {
    }

    /**
     * `job.getPublished(limit, filter)` voor de compacte lijst.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>
     */
    public function published(int|string $limit, array $filter): array
    {
        $jobs = $this->cache->tryRemember('job', 'getPublished', [$limit, $filter], []);

        return is_array($jobs) ? array_values($jobs) : [];
    }

    /**
     * `job.searchPublished(search, offset, limit)` voor de zoekresultaten.
     *
     * @param array<string, mixed> $search
     *
     * @return array{total: int, result: list<array<string, mixed>>}
     *
     * @throws ApiException
     */
    public function search(array $search, int $offset, int $limit): array
    {
        $result = $this->cache->remember('job', 'searchPublished', [$search, $offset, $limit]);

        return [
            'total' => (int) ($result['total'] ?? 0),
            'result' => is_array($result['result'] ?? null) ? array_values($result['result']) : [],
        ];
    }

    /**
     * Vacature, teksten en competentieboom in één batch, zoals de detailpagina in 7.x.
     *
     * @return array{job: array<string, mixed>|null, texts: list<array<string, mixed>>, competences: list<array<string, mixed>>}
     */
    public function detail(int $id): array
    {
        $bundle = $this->cache->rememberValue('job-detail', [$id], function () use ($id): ?array {
            $batch = new Batch($this->client);
            $job = $batch->add('job', 'getFullPublished', [$id]);
            $texts = $batch->add('job', 'getCustomTexts', [$id]);
            $competences = $batch->add('job', 'getCompetenceTree', [$id]);
            $results = $batch->run();
            if (! is_array($results[$job]) || empty($results[$job]['id'])) {
                return null;
            }

            return [
                'job' => $results[$job],
                'texts' => is_array($results[$texts]) ? $results[$texts] : [],
                'competences' => is_array($results[$competences]) ? $results[$competences] : [],
            ];
        });

        return is_array($bundle) ? $bundle : ['job' => null, 'texts' => [], 'competences' => []];
    }

    /** Alleen de vacature (`job.getFullPublished`). @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $detail = $this->detail($id);

        return $detail['job'];
    }

    /**
     * Teksten van meerdere vacatures plus de definities van de tekstblokken, in één batch.
     *
     * @param list<array<string, mixed>> $jobs
     *
     * @return array{definitions: array<mixed>, texts: array<int|string, mixed>}
     */
    public function textBundle(array $jobs): array
    {
        $ids = array_values(array_filter(array_map(static fn ($job) => is_array($job) ? (int) ($job['id'] ?? 0) : 0, $jobs)));
        if ($ids === []) {
            return ['definitions' => [], 'texts' => []];
        }

        $bundle = $this->cache->rememberValue('job-texts', $ids, function () use ($ids): array {
            $batch = new Batch($this->client);
            $definitions = $batch->add('form', 'getJobTextDescription');
            $indexes = [];
            foreach ($ids as $id) {
                $indexes[$id] = $batch->add('job', 'getCustomTexts', [$id]);
            }
            $results = $batch->run();
            $texts = [];
            foreach ($indexes as $id => $index) {
                $texts[$id] = $results[$index];
            }

            return ['definitions' => is_array($results[$definitions]) ? $results[$definitions] : [], 'texts' => $texts];
        });

        return is_array($bundle) ? $bundle : ['definitions' => [], 'texts' => []];
    }

    /** Definities van de tekstblokken (id, label), voor het beheer. @return list<array<string, mixed>> */
    public function textDefinitions(): array
    {
        $definitions = $this->cache->tryRemember('form', 'getJobTextDescription', [], []);

        return is_array($definitions) ? array_values($definitions) : [];
    }

    /** @param array<string, mixed> $filter @return list<array<string, mixed>> */
    public function competenceTree(array $filter): array
    {
        $tree = $this->cache->tryRemember('job', 'getPublishedCompetenceTree', [$filter], []);

        return is_array($tree) ? array_values($tree) : [];
    }

    /** @param array<string, mixed> $filter @return list<array<string, mixed>> */
    public function provinces(array $filter): array
    {
        $provinces = $this->cache->tryRemember('job', 'getPublishedProvinces', [$filter], []);

        return is_array($provinces) ? array_values($provinces) : [];
    }

    /** `job.siteSearch` (widgets en feeds). @param array<string, mixed> $filter @return list<array<string, mixed>> */
    public function siteSearch(array $filter, int $offset, int $limit): array
    {
        $jobs = $this->cache->tryRemember('job', 'siteSearch', [$filter, $offset, $limit], []);

        return is_array($jobs) ? array_values($jobs) : [];
    }

    /** Aantal vacatures per pagina (`emol_job_amount_pp`). */
    public static function perPage(): int
    {
        $amount = Options::int('emol_job_amount_pp', 15);

        return $amount > 0 ? $amount : 15;
    }
}
