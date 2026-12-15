<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Seo;

use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\Support\Dates;

/**
 * Google for Jobs: JobPosting als JSON-LD (instelling Connectiviteit › Google for Jobs). Gelijk aan
 * `emol_get_google_jobs()` uit 7.x, met de vacature-URL en een geldige `employmentType`.
 *
 * @see https://developers.google.com/search/docs/appearance/structured-data/job-posting
 */
final class JobPostingSchema
{
    private const EMPLOYMENT_TYPES = [
        'fulltime' => 'FULL_TIME', 'full-time' => 'FULL_TIME', 'full time' => 'FULL_TIME', 'vast' => 'FULL_TIME',
        'parttime' => 'PART_TIME', 'part-time' => 'PART_TIME', 'part time' => 'PART_TIME',
        'tijdelijk' => 'TEMPORARY', 'temporary' => 'TEMPORARY', 'interim' => 'TEMPORARY',
        'freelance' => 'CONTRACTOR', 'zzp' => 'CONTRACTOR', 'contractor' => 'CONTRACTOR',
        'stage' => 'INTERN', 'intern' => 'INTERN', 'internship' => 'INTERN',
        'volunteer' => 'VOLUNTEER', 'vrijwillig' => 'VOLUNTEER',
    ];

    /** @param array<string, mixed> $job */
    public static function script(array $job): string
    {
        if (! Options::bool('emol_sharing_googlejobs')) {
            return '';
        }

        return '<script type="application/ld+json">' . wp_json_encode(self::data($job), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>' . "\n";
    }

    /** @param array<string, mixed> $job @return array<string, mixed> */
    public static function data(array $job): array
    {
        $description = trim((string) ($job['description'] ?? ''));
        $country = Options::string('emol_base_country') ?: 'NL';

        $organization = ['@type' => 'Organization', 'name' => get_bloginfo('name'), 'sameAs' => home_url('/')];
        $logo = get_site_icon_url(512);
        if ($logo !== '') {
            $organization['logo'] = $logo;
        }

        $data = [
            '@context' => 'https://schema.org/',
            '@type' => 'JobPosting',
            'title' => (string) ($job['name'] ?? ''),
            'description' => $description !== '' ? $description : (string) ($job['name'] ?? ''),
            'datePosted' => self::date($job['startpublished'] ?? null) ?? gmdate('c'),
            'employmentType' => self::employmentTypes($job),
            'identifier' => ['@type' => 'PropertyValue', 'name' => get_bloginfo('name'), 'value' => (string) ($job['id'] ?? '')],
            'url' => Urls::job($job),
            'jobLocation' => [
                '@type' => 'Place',
                'address' => array_filter([
                    '@type' => 'PostalAddress',
                    'streetAddress' => Options::string('emol_base_address'),
                    'addressLocality' => Options::string('emol_base_city'),
                    'addressRegion' => Options::string('emol_base_region'),
                    'postalCode' => Options::string('emol_base_zipcode'),
                    'addressCountry' => $country,
                ], static fn ($value) => $value !== ''),
            ],
            'hiringOrganization' => $organization,
            'directApply' => true,
        ];

        $start = $job['startpublished'] ?? null;
        $end = $job['endpublished'] ?? null;
        if (! empty($end) && ! empty($start) && strtotime((string) $start) !== strtotime((string) $end)) {
            $data['validThrough'] = self::date($end);
        }
        if (! empty($job['hours'])) {
            $data['workHours'] = $job['hours'] . ' hours';
        }

        /** Filtert de JobPosting-gegevens. */
        return (array) apply_filters('eazymatch_job_posting_schema', $data, $job);
    }

    /** @param array<string, mixed> $job @return string|list<string> */
    private static function employmentTypes(array $job): string|array
    {
        $types = [];
        $left = null;
        $right = null;
        foreach (is_array($job['Statusses'] ?? null) ? $job['Statusses'] : [] as $status) {
            $node = $status['Jobstatus'] ?? null;
            if (! is_array($node)) {
                continue;
            }
            if ($left === null && ($node['name'] ?? '') === 'employmentType') {
                $left = $node['lft'] ?? null;
                $right = $node['rgt'] ?? null;
            } elseif ($left !== null && isset($node['lft'], $node['rgt']) && $node['lft'] > $left && $node['rgt'] < $right) {
                $types[] = self::EMPLOYMENT_TYPES[mb_strtolower(trim((string) ($node['name'] ?? '')))] ?? 'OTHER';
            }
        }
        $types = array_values(array_unique($types));

        return match (count($types)) {
            0 => 'OTHER',
            1 => $types[0],
            default => $types,
        };
    }

    private static function date(mixed $value): ?string
    {
        $date = Dates::format('c', $value);

        return $date !== '' ? $date : null;
    }
}
