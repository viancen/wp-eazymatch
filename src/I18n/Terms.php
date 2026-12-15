<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\I18n;

use EazyMatch\WordPress\Cache\ApiCache;

/**
 * De termen per instantie uit Core (`option.terms`): een tenant kan bijvoorbeeld "opdracht" zeggen in
 * plaats van "vacature". Teksten in de plugin bevatten plaatshouders als `{job}`, `{jobs}`, `{Job}`,
 * `{Jobs}` en `{job_article}`, net als de ICU-argumenten in Core en de Vue-app.
 *
 * Kan Core de termen niet geven (oudere Core, geen recht, storing), dan gelden de standaardtermen.
 */
class Terms
{
    private const TTL = 12 * HOUR_IN_SECONDS;

    /** Gelijk aan `config/labels.php` in eazymatch-api. */
    private const DEFAULTS = [
        'applicant' => ['nl' => ['kandidaat', 'kandidaten', 'de'], 'en' => ['candidate', 'candidates', null]],
        'company' => ['nl' => ['bedrijf', 'bedrijven', 'het'], 'en' => ['company', 'companies', null]],
        'contact' => ['nl' => ['contactpersoon', 'contactpersonen', 'de'], 'en' => ['contact', 'contacts', null]],
        'job' => ['nl' => ['vacature', 'vacatures', 'de'], 'en' => ['job', 'jobs', null]],
        'mediation' => ['nl' => ['bemiddeling', 'bemiddelingen', 'de'], 'en' => ['mediation', 'mediations', null]],
        'placement' => ['nl' => ['plaatsing', 'plaatsingen', 'de'], 'en' => ['placement', 'placements', null]],
        'user' => ['nl' => ['medewerker', 'medewerkers', 'de'], 'en' => ['user', 'users', null]],
        'subscription' => ['nl' => ['inschrijving', 'inschrijvingen', 'de'], 'en' => ['registration', 'registrations', null]],
        'mutation' => ['nl' => ['mutatie', 'mutaties', 'de'], 'en' => ['change', 'changes', null]],
        'timesheet' => ['nl' => ['urenbriefje', 'urenbriefjes', 'het'], 'en' => ['timesheet', 'timesheets', null]],
        'competence' => ['nl' => ['competentie', 'competenties', 'de'], 'en' => ['competence', 'competences', null]],
    ];

    /** @var array<string, array<string, string>>|null */
    private ?array $arguments = null;

    public function __construct(private readonly ApiCache $cache, private readonly Locale $locale)
    {
    }

    /** Vervangt de plaatshouders `{job}`, `{Jobs}`, `{job_article}` enz. in een (vertaalde) tekst. */
    public function format(string $text): string
    {
        if (! str_contains($text, '{')) {
            return $text;
        }

        return strtr($text, $this->arguments());
    }

    public function singular(string $term): string
    {
        return $this->arguments()['{' . $term . '}'] ?? $term;
    }

    public function plural(string $term): string
    {
        return $this->arguments()['{' . self::pluralName($term) . '}'] ?? $term;
    }

    /** @return array<string, string> plaatshouder => tekst */
    public function arguments(): array
    {
        if ($this->arguments !== null) {
            return $this->arguments;
        }

        $language = $this->locale->language();
        $remote = $this->cache->tryRemember('option', 'terms', [], null, self::TTL);
        $custom = is_array($remote) && is_array($remote['custom'] ?? null) ? $remote['custom'] : [];
        $defaults = is_array($remote) && is_array($remote['defaults'] ?? null) ? $remote['defaults'] : [];

        $arguments = [];
        foreach (self::DEFAULTS as $term => $languages) {
            $fallback = $languages[$language] ?? $languages['nl'];
            $forms = $custom[$term][$language] ?? $defaults[$term][$language] ?? [
                'singular' => $fallback[0], 'plural' => $fallback[1], 'article' => $fallback[2],
            ];
            $singular = (string) ($forms['singular'] ?? $fallback[0]);
            $plural = (string) ($forms['plural'] ?? $fallback[1]);
            $name = self::pluralName($term);
            $arguments['{' . $term . '}'] = $singular;
            $arguments['{' . $name . '}'] = $plural;
            $arguments['{' . ucfirst($term) . '}'] = self::capital($singular);
            $arguments['{' . ucfirst($name) . '}'] = self::capital($plural);
            $arguments['{' . $term . '_article}'] = (string) ($forms['article'] ?? '');
        }

        return $this->arguments = $arguments;
    }

    public static function pluralName(string $term): string
    {
        return $term === 'company' ? 'companies' : $term . 's';
    }

    private static function capital(string $value): string
    {
        return mb_strtoupper(mb_substr($value, 0, 1)) . mb_substr($value, 1);
    }
}
