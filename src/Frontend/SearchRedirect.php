<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Frontend;

use EazyMatch\WordPress\Http\Request;
use EazyMatch\WordPress\Jobs\SearchQuery;
use EazyMatch\WordPress\Routing\Urls;

/**
 * Het zoekformulier werkt ook zonder JavaScript: een GET met `emol_search=jobs` stuurt door naar het
 * zoekpad van 7.x (bijvoorbeeld /vacatures/free,zorg,location,3511AB,10/), zodat de URL's gelijk blijven.
 */
final class SearchRedirect
{
    public function register(): void
    {
        add_action('template_redirect', [$this, 'redirect'], 0);
    }

    public function redirect(): void
    {
        if (Request::query('emol_search') !== 'jobs') {
            return;
        }
        $competences = isset($_GET['emol_competence']) && is_array($_GET['emol_competence']) // phpcs:ignore WordPress.Security.NonceVerification
            ? array_map('intval', wp_unslash($_GET['emol_competence'])) // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
            : [];
        $path = SearchQuery::build(
            Request::query('emol_free'),
            Request::query('emol_place'),
            (int) Request::query('emol_range'),
            Request::query('emol_province'),
            $competences,
        );
        wp_safe_redirect(Urls::jobSearch($path), 302);
        exit;
    }
}
