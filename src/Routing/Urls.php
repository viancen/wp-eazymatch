<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Routing;

use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\Support\Str;

/**
 * Alle URL's van de plugin op één plek. De vorm is die van 7.x, zodat bestaande links blijven werken:
 *
 * - met een WordPress-pagina voor vacatures:  /{emol_job_page}/{slug}-{id}/
 * - zonder (virtuele pagina):                 /{emol_job_url}/{id}/{slug}/
 *
 * Verschil met 7.x: de URL's beginnen bij `home_url()` in plaats van de WordPress-installatiemap
 * (`wpurl`), zodat ze ook kloppen als WordPress in een submap staat.
 */
final class Urls
{
    public static function home(string $path = ''): string
    {
        return home_url('/' . ltrim($path, '/'));
    }

    /** Afsluitende slash zoals de permalinkstructuur die heeft. */
    public static function trailing(string $url): string
    {
        $structure = (string) get_option('permalink_structure');

        return str_ends_with($structure, '/') ? trailingslashit($url) : untrailingslashit($url);
    }

    /** @param array<string, mixed> $job */
    public static function job(array $job): string
    {
        $id = (int) ($job['id'] ?? 0);
        $slug = Str::slug((string) ($job['name'] ?? ''));
        $page = Options::slug('emol_job_page');
        if ($page !== '') {
            return self::trailing(self::home($page . '/' . $slug . '-' . $id));
        }

        return self::trailing(self::home(Options::slug('emol_job_url') . '/' . $id . '/' . $slug));
    }

    /**
     * Sollicitatieformulier voor een vacature. Met een sollicitatiepagina gaat de link daarheen; anders
     * naar de virtuele pagina. Zonder vacature: de open sollicitatie.
     *
     * @param array<string, mixed>|null $job
     */
    public static function apply(?array $job): string
    {
        if ($job === null || empty($job['id'])) {
            return self::openApplication();
        }
        $id = (int) $job['id'];
        $slug = Str::slug((string) ($job['name'] ?? ''));
        $page = Options::slug('emol_apply_page');
        if ($page !== '') {
            return self::trailing(self::home($page . '/' . $slug . '-' . $id));
        }

        return self::trailing(self::home(Options::slug('emol_apply_url') . '/' . $id . '/' . $slug));
    }

    public static function openApplication(): string
    {
        $url = Options::slug('emol_apply_url');
        if ($url !== '') {
            return self::trailing(self::home($url . '/0/open'));
        }

        return self::trailing(self::home(Options::slug('emol_apply_page')));
    }

    /** Bedankpagina na een sollicitatie, zoals 7.x die koos. */
    public static function applySuccess(int $jobId): string
    {
        $redirect = Options::string('emol_apply_url_success_redirect');
        if ($redirect !== '') {
            return preg_match('#^https?://#', $redirect) ? $redirect : self::trailing(self::home($redirect));
        }

        return self::trailing(self::home(Options::slug('emol_apply_url') . '/' . $jobId . '/success'));
    }

    public static function applyFailed(): string
    {
        return add_query_arg('error', 'true', self::trailing(self::home(Options::slug('emol_apply_page'))));
    }

    /** Basis van de vacaturezoekpagina (WordPress-pagina of virtuele URL). */
    public static function jobSearchBase(): string
    {
        $page = Options::slug('emol_job_search_page');

        return $page !== '' ? $page : Options::slug('emol_job_search_url');
    }

    public static function jobSearch(string $query = ''): string
    {
        $base = self::jobSearchBase();
        if ($query === '') {
            return self::trailing(self::home($base));
        }

        return self::trailing(self::home($base . '/' . $query));
    }

    /** @param array<string, mixed> $applicant */
    public static function cv(array $applicant): string
    {
        return self::trailing(self::home(Options::slug('emol_cv_url') . '/' . (int) ($applicant['id'] ?? 0) . '/' . Str::slug((string) ($applicant['title'] ?? ''))));
    }

    /** @param array<string, mixed> $applicant */
    public static function react(array $applicant): string
    {
        return self::trailing(self::home(Options::slug('emol_react_url_cv') . '/' . (int) ($applicant['id'] ?? 0) . '/' . Str::slug((string) ($applicant['title'] ?? ''))));
    }

    public static function reactResult(int $applicantId, bool $success): string
    {
        return self::trailing(self::home(Options::slug('emol_react_url_cv') . '/' . $applicantId . '/' . ($success ? 'success' : 'unsuccess')));
    }

    public static function companyRegistration(): string
    {
        return self::trailing(self::home(Options::slug('emol_react_url_cv') . '/0/open'));
    }

    public static function cvSearch(string $query = 'all'): string
    {
        return self::trailing(self::home(Options::slug('emol_cv_search_url') . '/' . $query));
    }

    public static function account(string $action): string
    {
        return self::trailing(self::home(Options::slug('emol_account_url') . '/' . $action));
    }

    public static function companyAccount(string $action): string
    {
        return self::trailing(self::home(Options::slug('emol_company_account_url') . '/' . $action));
    }

    public static function feed(string $name): string
    {
        return self::trailing(self::home('em-jobfeed/' . $name));
    }

    public static function submitApplication(): string
    {
        return self::home('em-submit-subscription');
    }

    public static function asset(string $path): string
    {
        return plugins_url($path, EMOL_FILE);
    }
}
