<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Jobs;

/**
 * Het zoekpad uit de URL, bijvoorbeeld `free,verpleeg,location,3511AB,10,competence,12,14`, gelijk aan de
 * verwerking in 7.x. Een woord uit de lijst met criteria begint een nieuw criterium; de woorden daarna zijn
 * de waarden. `all` (of niets) is: geen criteria.
 */
final class SearchQuery
{
    public const JOB_CRITERIA = ['competence', 'free', 'location', 'province'];

    /** @var array<string, list<string>> */
    public array $criteria = [];

    /** @param list<string> $allowed */
    public static function parse(string $path, array $allowed = self::JOB_CRITERIA): self
    {
        $query = new self();
        $key = '';
        foreach (explode(',', $path) as $value) {
            $value = trim(rawurldecode($value));
            if (in_array($value, $allowed, true)) {
                $query->criteria[$value] = [];
                $key = $value;
            } elseif ($key !== '') {
                $query->criteria[$key][] = $value;
            }
        }

        return $query;
    }

    public function first(string $name): string
    {
        return (string) ($this->criteria[$name][0] ?? '');
    }

    /** @return list<int> */
    public function competences(): array
    {
        return array_values(array_map('intval', array_filter($this->criteria['competence'] ?? [], 'is_numeric')));
    }

    /**
     * Het zoekfilter voor `job.searchPublished`, met het vaste filter van de site erbij (`forced filters`
     * in 7.x).
     *
     * @return array<string, mixed>
     */
    public function toJobSearch(JobFilter $defaults, bool $advancedCompetences): array
    {
        $search = $this->criteria;
        foreach ($defaults->toCore() as $name => $value) {
            if (! isset($search[$name])) {
                $search[$name] = $value;
                continue;
            }
            if (is_array($search[$name]) && is_array($value)) {
                foreach ($value as $item) {
                    $search[$name][] = $item;
                }
            }
        }

        // Alleen een locatie uit de URL (lijst: plaats, straal in km). Een vaste locatie uit het filter heeft al
        // zipcode en range; 7.x zette die range hier per ongeluk op 0.
        if (isset($search['location']) && is_array($search['location']) && array_key_exists(0, $search['location'])) {
            $location = $search['location'];
            $search['location']['range'] = (int) ((float) ($location[1] ?? 0) * 1000);
            $place = (string) ($location[0] ?? '');
            if (is_numeric($place) || is_numeric(substr($place, 0, 4))) {
                $search['location']['zipcode'] = $place;
            } else {
                $search['location']['city'] = $place;
            }
        }

        if ($advancedCompetences) {
            $search['advanced_competences'] = true;
        }

        return $search;
    }

    /** Het zoekpad weer opbouwen (voor formulieren zonder JavaScript). */
    public static function build(string $free, string $place, int $range, string $province, array $competences): string
    {
        $parts = [];
        if ($free !== '') {
            $parts[] = 'free,' . self::clean($free);
        }
        if ($place !== '') {
            $parts[] = 'location,' . self::clean($place) . ',' . ($range > 0 ? $range : 50);
        }
        if ($province !== '') {
            $parts[] = 'province,' . self::clean($province);
        }
        $competences = array_values(array_filter(array_map('intval', $competences)));
        if ($competences !== []) {
            $parts[] = 'competence,' . implode(',', $competences);
        }

        return $parts === [] ? 'all' : implode(',', $parts);
    }

    private static function clean(string $value): string
    {
        return rawurlencode(str_replace([',', '/'], ' ', trim($value)));
    }
}
