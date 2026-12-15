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
