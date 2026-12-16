<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Routing;

use EazyMatch\WordPress\Pages\Pages;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\Support\Str;

/**
 * Alle URL's van de plugin op één plek. Met een EazyMatch-pagina (zie Pages) beginnen ze bij die pagina;
 * zonder in de vorm van 7.x, zodat bestaande links blijven werken:
 *
 * - met een pagina voor vacatures:  /{pagina}/{slug}-{id}/
 * - zonder (virtuele pagina):       /{emol_job_url}/{id}/{slug}/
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

    /** Adres op de pagina van een functie, met optioneel een subadres. Leeg als er geen pagina is. */
    public static function page(string $function, string $action = '', string $parameters = ''): string
    {
        $uri = Pages::uri($function);
        if ($uri === '') {
            return '';
        }
        if (in_array($function, ['job', 'apply'], true) && ctype_digit($action) && (int) $action > 0 && ! in_array($parameters, ['success', 'open'], true)) {
            // Oud virtueel formaat /{id}/{slug} → het paginaformaat /{slug}-{id}.
            $action = ($parameters !== '' ? Str::slug($parameters) . '-' : '') . $action;
            $parameters = '';
        }

        return self::trailing(self::home(trim($uri . '/' . $action . '/' . $parameters, '/')));
    }

    /** @param array<string, mixed> $job */
    public static function job(array $job): string
    {
        $id = (int) ($job['id'] ?? 0);
        $slug = Str::slug((string) ($job['name'] ?? ''));
        if (Pages::uri('job') !== '') {
            return self::page('job', ($slug !== '' ? $slug . '-' : '') . $id);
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
        if (Pages::uri('apply') !== '') {
            return self::page('apply', ($slug !== '' ? $slug . '-' : '') . $id);
        }

        return self::trailing(self::home(Options::slug('emol_apply_url') . '/' . $id . '/' . $slug));
    }

    public static function openApplication(): string
    {
        if (Pages::uri('open_application') !== '') {
            return self::page('open_application');
        }
        if (Pages::uri('apply') !== '') {
            return self::page('apply'); // de sollicitatiepagina zonder vacature is de open sollicitatie
        }

        return self::trailing(self::home(Options::slug('emol_apply_url') . '/0/open'));
    }

    /** Bedankpagina na een sollicitatie. */
    public static function applySuccess(int $jobId): string
    {
        if (Pages::uri('thanks') !== '') {
            return self::page('thanks');
        }
        $redirect = Options::string('emol_apply_url_success_redirect');
        if ($redirect !== '') {
            return preg_match('#^https?://#', $redirect) ? $redirect : self::trailing(self::home($redirect));
        }
        if (Pages::uri('apply') !== '') {
            return self::page('apply', (string) $jobId, 'success');
        }

        return self::trailing(self::home(Options::slug('emol_apply_url') . '/' . $jobId . '/success'));
    }

    public static function applyFailed(): string
    {
        $base = Pages::uri('apply') !== '' ? self::page('apply') : self::trailing(self::home(Options::slug('emol_apply_url') . '/0/open'));

        return add_query_arg('error', 'true', $base);
    }

    /** Basis van de vacaturezoekpagina (pad, zonder domein). */
    public static function jobSearchBase(): string
    {
        $page = Pages::uri('jobs');

        return $page !== '' ? $page : Options::slug('emol_job_search_url');
    }

    public static function jobSearch(string $query = ''): string
    {
        $base = self::jobSearchBase();
        if ($query === '' || ($query === 'all' && Pages::uri('jobs') !== '')) {
            return self::trailing(self::home($base));
        }

        return self::trailing(self::home($base . '/' . $query));
    }

    /** @param array<string, mixed> $applicant */
    public static function cv(array $applicant): string
    {
        $id = (string) (int) ($applicant['id'] ?? 0);
        $slug = Str::slug((string) ($applicant['title'] ?? ''));

        return self::page('candidate', $id, $slug) ?: self::trailing(self::home(Options::slug('emol_cv_url') . '/' . $id . '/' . $slug));
    }

    /** @param array<string, mixed> $applicant */
    public static function react(array $applicant): string
    {
        $id = (string) (int) ($applicant['id'] ?? 0);
        $slug = Str::slug((string) ($applicant['title'] ?? ''));

        return self::page('employers', $id, $slug) ?: self::trailing(self::home(Options::slug('emol_react_url_cv') . '/' . $id . '/' . $slug));
    }

    public static function reactResult(int $applicantId, bool $success): string
    {
        $result = $success ? 'success' : 'unsuccess';

        return self::page('employers', (string) $applicantId, $result) ?: self::trailing(self::home(Options::slug('emol_react_url_cv') . '/' . $applicantId . '/' . $result));
    }

    public static function companyRegistration(): string
    {
        return self::page('employers') ?: self::trailing(self::home(Options::slug('emol_react_url_cv') . '/0/open'));
    }

    public static function cvSearch(string $query = 'all'): string
    {
        if (Pages::uri('candidates') !== '') {
            return self::page('candidates', $query === 'all' ? '' : $query);
        }

        return self::trailing(self::home(Options::slug('emol_cv_search_url') . '/' . $query));
    }

    public static function account(string $action): string
    {
        return self::page('account', $action) ?: self::trailing(self::home(Options::slug('emol_account_url') . '/' . $action));
    }

    public static function companyAccount(string $action): string
    {
        return self::page('company_account', $action) ?: self::trailing(self::home(Options::slug('emol_company_account_url') . '/' . $action));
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
