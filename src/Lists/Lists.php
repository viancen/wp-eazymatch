<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Lists;

use EazyMatch\WordPress\Cache\ApiCache;

/** Keuzelijsten uit Core (`list.all`): landen, nationaliteiten, opleidingsniveaus, branches enz. */
final class Lists
{
    private const TTL = HOUR_IN_SECONDS;

    /** @var array<string, mixed>|null */
    private ?array $all = null;

    public function __construct(private readonly ApiCache $cache)
    {
    }

    /** @return list<array<string, mixed>> */
    public function get(string $name): array
    {
        $this->all ??= (array) $this->cache->tryRemember('list', 'all', [], [], self::TTL);
        $list = $this->all[$name] ?? [];

        return is_array($list) ? array_values($list) : [];
    }

    /** @return array<string, string> id => naam, voor een keuzelijst */
    public function options(string $name): array
    {
        $options = [];
        foreach ($this->get($name) as $item) {
            if (isset($item['id'])) {
                $options[(string) $item['id']] = (string) ($item['name'] ?? $item['id']);
            }
        }

        return $options;
    }

    /** Competenties onder een knoop (`competence.getChildren`). @return array<string, string> */
    public function competenceChildren(int $parentId): array
    {
        $children = $this->cache->tryRemember('competence', 'getChildren', [$parentId], [], self::TTL);
        $options = [];
        foreach (is_array($children) ? $children : [] as $child) {
            if (isset($child['id'])) {
                $options[(string) $child['id']] = (string) ($child['name'] ?? '');
            }
        }

        return $options;
    }

    /** Vestigingen (`licence.allCompanys`). @return array<string, string> */
    public function managerCompanies(): array
    {
        $companies = $this->cache->tryRemember('licence', 'allCompanys', [], [], self::TTL);
        $options = [];
        foreach (is_array($companies) ? $companies : [] as $company) {
            if (isset($company['id'])) {
                $options[(string) $company['id']] = (string) ($company['name'] ?? '');
            }
        }

        return $options;
    }
}
