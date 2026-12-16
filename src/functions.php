<?php

/**
 * Publieke hulpfuncties van de plugin, voor templates en thema's.
 */

declare(strict_types=1);

use EazyMatch\WordPress\Plugin;

if (! function_exists('eazymatch_terms')) {
    /**
     * Vult de termen van de instantie in een (vertaalde) tekst in: `{job}`, `{jobs}`, `{Job}`, `{Jobs}`,
     * `{job_article}` en hetzelfde voor applicant, company, contact, subscription enz.
     */
    function eazymatch_terms(string $text): string
    {
        return Plugin::terms()->format($text);
    }
}

if (! function_exists('eazymatch_term')) {
    /** Eén term, bijvoorbeeld `eazymatch_term('job', true)` voor het meervoud ("vacatures" of "opdrachten"). */
    function eazymatch_term(string $term, bool $plural = false): string
    {
        return $plural ? Plugin::terms()->plural($term) : Plugin::terms()->singular($term);
    }
}

if (! function_exists('eazymatch_is_logged_in')) {
    /** Is de bezoeker ingelogd als kandidaat of contactpersoon? */
    function eazymatch_is_logged_in(): bool
    {
        return Plugin::session()->isLoggedIn();
    }
}

if (! function_exists('eazymatch_current_job')) {
    /**
     * De vacature van de huidige pagina (detail- of sollicitatiepagina), of null. Voor thema's: titel in
     * de paginakop, eigen meta-tags enz. Bevat alleen publieke velden van de vacature.
     *
     * @return array<string, mixed>|null
     */
    function eazymatch_current_job(): ?array
    {
        return Plugin::get(\EazyMatch\WordPress\Seo\SeoHooks::class)->currentJob();
    }
}

if (! function_exists('eazymatch_page_url')) {
    /**
     * Adres van een EazyMatch-pagina, bijvoorbeeld `eazymatch_page_url('jobs')` voor de vacaturepagina of
     * `eazymatch_page_url('account', 'edit')`. Functies: jobs, job, apply, open_application, thanks,
     * candidates, candidate, employers, account, company_account. Zonder pagina het adres zoals de plugin het
     * zelf maakt (virtueel adres van 7.x).
     */
    function eazymatch_page_url(string $function, string $action = ''): string
    {
        $url = \EazyMatch\WordPress\Routing\Urls::page($function, $action);
        if ($url !== '') {
            return $url;
        }

        return match ($function) {
            'jobs' => \EazyMatch\WordPress\Routing\Urls::jobSearch('all'),
            'open_application', 'apply' => \EazyMatch\WordPress\Routing\Urls::openApplication(),
            'employers' => \EazyMatch\WordPress\Routing\Urls::companyRegistration(),
            'candidates' => \EazyMatch\WordPress\Routing\Urls::cvSearch(),
            'account' => \EazyMatch\WordPress\Routing\Urls::account($action !== '' ? $action : 'edit'),
            'company_account' => \EazyMatch\WordPress\Routing\Urls::companyAccount($action !== '' ? $action : 'edit'),
            default => home_url('/'),
        };
    }
}

if (! function_exists('eazymatch_page_function')) {
    /** De EazyMatch-functie van een pagina (standaard de huidige), of null. */
    function eazymatch_page_function(?int $pageId = null): ?string
    {
        return \EazyMatch\WordPress\Pages\Pages::functionFor($pageId ?? (int) get_queried_object_id());
    }
}
