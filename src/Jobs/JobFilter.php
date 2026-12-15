<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Jobs;

/**
 * Het vaste filter voor alle vacatureoverzichten (optie `emol_jobfilter_default`): welke statussen,
 * competenties, provincies en eventueel zoekterm en postcode altijd gelden.
 *
 * 7.x bewaarde dit als geserialiseerd PHP-object van de klasse `emol_jobfilter_instance`; 8.0 bewaart een
 * gewone array en zet het oude formaat bij het lezen om.
 */
final class JobFilter
{
    public const OPTION = 'emol_jobfilter_default';

    /**
     * @param list<int> $province
     * @param list<int> $competence
     * @param list<int> $status
     */
    public function __construct(
        public string $free = '',
        public string $zipcode = '',
        public int $range = 5000,
        public array $province = [],
        public array $competence = [],
        public array $status = [],
    ) {
    }

    public static function default(): self
    {
        $raw = get_option(self::OPTION, false);
        $filter = self::fromStored($raw);

        // 7.x: de statussen stonden eerst los in `emol_filter_options`.
        $legacyStatus = get_option('emol_filter_options', false);
        if ($legacyStatus !== false) {
            $filter->status = self::ids(maybe_unserialize($legacyStatus));
            delete_option('emol_filter_options');
            $filter->save();
        } elseif (! is_array($raw)) {
            $filter->save();
        }

        return $filter;
    }

    public static function fromStored(mixed $raw): self
    {
        if (is_object($raw)) {
            $raw = self::objectToArray($raw);
        }
        if (! is_array($raw)) {
            return new self();
        }

        return new self(
            (string) ($raw['free'] ?? ''),
            (string) ($raw['zipcode'] ?? ''),
            is_numeric($raw['range'] ?? null) ? (int) $raw['range'] : 5000,
            self::ids($raw['province'] ?? []),
            self::ids($raw['competence'] ?? []),
            self::ids($raw['status'] ?? []),
        );
    }

    public function save(): void
    {
        update_option(self::OPTION, $this->toArray());
    }

    /** @return array{free: string, zipcode: string, range: int, province: list<int>, competence: list<int>, status: list<int>} */
    public function toArray(): array
    {
        return [
            'free' => $this->free,
            'zipcode' => $this->zipcode,
            'range' => $this->range,
            'province' => $this->province,
            'competence' => $this->competence,
            'status' => $this->status,
        ];
    }

    /** Het filter in de vorm die Core verwacht (`getFilterArray()` in 7.x). @return array<string, mixed> */
    public function toCore(): array
    {
        $filters = [];
        if ($this->free !== '') {
            $filters['free'] = [$this->free];
        }
        if ($this->zipcode !== '') {
            $filters['location'] = ['zipcode' => $this->zipcode, 'range' => $this->range];
        }
        if ($this->province !== []) {
            $filters['province'] = $this->province;
        }
        if ($this->competence !== []) {
            $filters['competence'] = $this->competence;
        }
        if ($this->status !== []) {
            $filters['status'] = $this->status;
        }

        return $filters;
    }

    /** @return list<int> zoals `ensureNumericArray` in 7.x (ook lijsten van `['id' => …]`) */
    public static function ids(mixed $input): array
    {
        if (! is_array($input)) {
            $input = $input === null || $input === '' ? [] : [$input];
        }
        $input = array_values($input);
        if ($input !== [] && ! is_numeric($input[0])) {
            if (is_array($input[0]) && isset($input[0]['id'])) {
                $input = array_map(static fn ($item) => is_array($item) ? ($item['id'] ?? null) : null, $input);
            } else {
                return [];
            }
        }

        return array_values(array_map('intval', array_filter($input, 'is_numeric')));
    }

    /** Leest de private eigenschappen van een (onvolledig) object van `emol_jobfilter_instance`. @return array<string, mixed> */
    private static function objectToArray(object $object): array
    {
        $result = [];
        foreach ((array) $object as $key => $value) {
            $name = substr((string) $key, (int) strrpos((string) $key, "\0") + (str_contains((string) $key, "\0") ? 1 : 0));
            $result[$name] = $value;
        }

        return $result;
    }
}
