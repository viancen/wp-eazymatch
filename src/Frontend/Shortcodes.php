<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Frontend;

use EazyMatch\WordPress\Candidates\CandidatePages;
use EazyMatch\WordPress\Forms\Apply\ApplyForm;
use EazyMatch\WordPress\Forms\Company\CompanyForm;
use EazyMatch\WordPress\Jobs\JobPages;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Support\Str;

/**
 * `[eazymatch view="…"]`. De views en attributen staan in `config/shortcodes.php` en zijn die van 7.x.
 */
final class Shortcodes
{
    public function register(): void
    {
        add_shortcode('eazymatch', [$this, 'render']);
    }

    /** @return array<string, array<string, mixed>> */
    public static function registry(): array
    {
        static $registry = null;

        return $registry ??= require EMOL_DIR . '/config/shortcodes.php';
    }

    /** @param array<string, mixed>|string $atts */
    public function render(array|string $atts = []): string
    {
        $atts = is_array($atts) ? $atts : [];
        $view = (string) ($atts['view'] ?? '');
        if (! isset(self::registry()[$view])) {
            return '';
        }

        Plugin::get(Assets::class)->enqueue($view);

        return match ($view) {
            'jobs' => Plugin::get(JobPages::class)->compactList($atts),
            'jobpage' => Plugin::get(JobPages::class)->results(JobPages::currentPath(), $atts),
            'searchjobs' => Plugin::get(JobPages::class)->searchForm(self::settings((string) ($atts['settings'] ?? '')), JobPages::currentPath()),
            'job' => Plugin::get(JobPages::class)->detail(Str::idFromSlug((string) get_query_var('emol_job_id')))['html'],
            'apply' => Plugin::get(ApplyForm::class)->render(Str::idFromSlug((string) get_query_var('emol_job_id'))),
            'cv' => Plugin::get(CandidatePages::class)->compactList(),
            'react' => Plugin::get(CompanyForm::class)->render(self::applicantId($atts)),
            default => '',
        };
    }

    /**
     * `settings="title=Zoek een vacature|button=Zoeken|reset=Alle vacatures"`. In 7.x verplicht; nu
     * optioneel (zonder: geen titel, knop "Zoeken", geen resetlink).
     *
     * @return array<string, string>
     */
    public static function settings(string $value): array
    {
        $settings = [];
        foreach (explode('|', $value) as $pair) {
            $parts = explode('=', $pair, 2);
            if (count($parts) === 2 && trim($parts[0]) !== '') {
                $settings[trim($parts[0])] = trim($parts[1]);
            }
        }

        return $settings;
    }

    /** @param array<string, mixed> $atts */
    private static function applicantId(array $atts): int
    {
        $fromUrl = (string) get_query_var('emolaction');
        if (is_numeric($fromUrl)) {
            return (int) $fromUrl;
        }

        return is_numeric($atts['applicant_id'] ?? null) ? (int) $atts['applicant_id'] : 0;
    }
}
