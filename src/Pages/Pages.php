<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Pages;

use EazyMatch\WordPress\Settings\Options;
use WP_Post;

/**
 * De EazyMatch-pagina's: elke functie (vacatures, vacature, solliciteren …) is een gewone WordPress-pagina
 * met het blok "EazyMatch-pagina". Subadressen lopen via die pagina (`/vacature/naam-6/`, `/mijn-account/edit/`).
 *
 * Opslag: `emol_pages` (functie => pagina-id). Voor de vier pagina's die 7.x al kende blijven de oude
 * opties (`emol_job_page` enz., met de slug) bijgewerkt, zodat oude code en shortcodes blijven werken; een
 * 7.x-site zonder `emol_pages` wordt via die slugs gevonden.
 */
final class Pages
{
    public const OPTION = 'emol_pages';

    /**
     * functie => [route van de Router (null = gewone inhoudspagina), oude pagina-optie (slug), oude
     * virtuele optie, standaardslug, blokmarkup].
     *
     * @return array<string, array{route: ?string, pageOption: ?string, virtualOption: ?string, slug: string, content: string}>
     */
    public static function definitions(): array
    {
        $page = static fn (string $function): string => '<!-- wp:eazymatch/page {"function":"' . $function . '"} /-->';

        return [
            'jobs' => ['route' => 'search', 'pageOption' => 'emol_job_search_page', 'virtualOption' => 'emol_job_search_url', 'slug' => 'vacatures', 'content' => '<!-- wp:eazymatch/job-search /-->' . "\n\n" . $page('jobs')],
            'job' => ['route' => 'job', 'pageOption' => 'emol_job_page', 'virtualOption' => 'emol_job_url', 'slug' => 'vacature', 'content' => $page('job')],
            'apply' => ['route' => 'apply', 'pageOption' => 'emol_apply_page', 'virtualOption' => 'emol_apply_url', 'slug' => 'solliciteren', 'content' => $page('apply')],
            'open_application' => ['route' => 'open_application', 'pageOption' => null, 'virtualOption' => 'emol_apply_url_free', 'slug' => 'open-sollicitatie', 'content' => $page('open_application')],
            'thanks' => ['route' => null, 'pageOption' => 'emol_apply_url_success_redirect', 'virtualOption' => null, 'slug' => 'bedankt', 'content' => ''],
            'candidates' => ['route' => 'cv_search', 'pageOption' => null, 'virtualOption' => 'emol_cv_search_url', 'slug' => 'kandidaten', 'content' => $page('candidates')],
            'candidate' => ['route' => 'cv', 'pageOption' => null, 'virtualOption' => 'emol_cv_url', 'slug' => 'kandidaat', 'content' => $page('candidate')],
            'employers' => ['route' => 'react', 'pageOption' => null, 'virtualOption' => 'emol_react_url_cv', 'slug' => 'werkgevers', 'content' => $page('employers')],
            'account' => ['route' => 'account', 'pageOption' => null, 'virtualOption' => 'emol_account_url', 'slug' => 'mijn-account', 'content' => $page('account')],
            'company_account' => ['route' => 'company_account', 'pageOption' => null, 'virtualOption' => 'emol_company_account_url', 'slug' => 'werkgeversaccount', 'content' => $page('company_account')],
        ];
    }

    /** Titels en uitleg voor het beheer en voor nieuwe pagina's. @return array<string, array{title: string, description: string}> */
    public static function labels(): array
    {
        return [
            'jobs' => ['title' => eazymatch_terms(__('{Jobs}', 'wp-eazymatch')), 'description' => __('Search form and search results.', 'wp-eazymatch')],
            'job' => ['title' => eazymatch_terms(__('{Job}', 'wp-eazymatch')), 'description' => __('One full vacancy; the vacancy comes from the address.', 'wp-eazymatch')],
            'apply' => ['title' => __('Apply', 'wp-eazymatch'), 'description' => __('Application form for a vacancy.', 'wp-eazymatch')],
            'open_application' => ['title' => __('Open application', 'wp-eazymatch'), 'description' => __('Application without a vacancy.', 'wp-eazymatch')],
            'thanks' => ['title' => __('Thank you for your application', 'wp-eazymatch'), 'description' => __('Shown after a successful application; write your own text.', 'wp-eazymatch')],
            'candidates' => ['title' => eazymatch_terms(__('{Applicants}', 'wp-eazymatch')), 'description' => __('Anonymised candidate profiles with search.', 'wp-eazymatch')],
            'candidate' => ['title' => eazymatch_terms(__('{Applicant}', 'wp-eazymatch')), 'description' => __('One candidate profile; the candidate comes from the address.', 'wp-eazymatch')],
            'employers' => ['title' => __('Employers', 'wp-eazymatch'), 'description' => __('Registration for companies and requests for a candidate.', 'wp-eazymatch')],
            'account' => ['title' => __('My account', 'wp-eazymatch'), 'description' => __('Login and profile for candidates.', 'wp-eazymatch')],
            'company_account' => ['title' => __('Employer account', 'wp-eazymatch'), 'description' => __('Login and details for contacts of companies.', 'wp-eazymatch')],
        ];
    }

    /** Het pagina-id van een functie, of 0. Alleen gepubliceerde (of privé-)pagina's tellen. */
    public static function id(string $function): int
    {
        $map = get_option(self::OPTION, []);
        $id = is_array($map) ? (int) ($map[$function] ?? 0) : 0;
        if ($id === 0) {
            // 7.x: de pagina stond als slug in een eigen optie.
            $option = self::definitions()[$function]['pageOption'] ?? null;
            $slug = $option !== null ? Options::slug($option) : '';
            if ($slug !== '' && ! preg_match('#^https?://#', Options::string($option))) {
                $page = get_page_by_path($slug, OBJECT, 'page');
                $id = $page instanceof WP_Post ? $page->ID : 0;
            }
        }
        if ($id === 0) {
            return 0;
        }
        $status = get_post_status($id);

        return get_post_type($id) === 'page' && in_array($status, ['publish', 'private'], true) ? $id : 0;
    }

    /** Pad van de pagina (met ouderpagina's), zonder slashes; '' als er geen pagina is. */
    public static function uri(string $function): string
    {
        $id = self::id($function);

        return $id > 0 ? trim((string) get_page_uri($id), '/') : '';
    }

    /** De functie van een pagina, of null. */
    public static function functionFor(int $pageId): ?string
    {
        if ($pageId <= 0) {
            return null;
        }
        foreach (array_keys(self::definitions()) as $function) {
            if (self::id($function) === $pageId) {
                return $function;
            }
        }

        return null;
    }

    /** Functie bij een route (`job`, `account` …). */
    public static function functionForRoute(string $route): ?string
    {
        foreach (self::definitions() as $function => $definition) {
            if ($definition['route'] === $route) {
                return $function;
            }
        }

        return null;
    }

    /** Koppel een functie aan een pagina (0 = loskoppelen) en houd de oude 7.x-opties bij. */
    public static function set(string $function, int $pageId): void
    {
        $definitions = self::definitions();
        if (! isset($definitions[$function])) {
            return;
        }
        $map = get_option(self::OPTION, []);
        $map = is_array($map) ? $map : [];
        if ($pageId > 0) {
            $map[$function] = $pageId;
        } else {
            unset($map[$function]);
        }
        update_option(self::OPTION, $map, true);

        $option = $definitions[$function]['pageOption'];
        if ($option !== null) {
            update_option($option, $pageId > 0 ? trim((string) get_page_uri($pageId), '/') : '');
        }
        delete_option('emol_rewrite_signature'); // regels opnieuw bij de volgende aanvraag
    }

    /** Heeft de pagina al EazyMatch-inhoud (het paginablok, een ander EazyMatch-blok of een shortcode)? */
    public static function hasEazyMatchContent(WP_Post $page): bool
    {
        return str_contains($page->post_content, '<!-- wp:eazymatch/') || str_contains($page->post_content, '[eazymatch');
    }

    /**
     * Maak de ontbrekende pagina's aan (gepubliceerd, met het juiste blok) en koppel ze. Een bestaande
     * pagina met de standaardslug wordt gekoppeld in plaats van een tweede te maken.
     *
     * @param list<string>|null $functions null = alle
     *
     * @return array<string, int> functie => pagina-id van wat nieuw gemaakt of gekoppeld is
     */
    public static function createMissing(?array $functions = null): array
    {
        // Titels in de taal van de site, ook als een beheerder met een andere profieltaal (of wp-cli) aanmaakt.
        $switched = switch_to_locale(get_locale());
        $labels = self::labels();
        if ($switched) {
            restore_previous_locale();
        }
        $done = [];
        foreach (self::definitions() as $function => $definition) {
            if (($functions !== null && ! in_array($function, $functions, true)) || self::id($function) > 0) {
                continue;
            }
            $slug = self::preferredSlug($function);
            $existing = get_page_by_path($slug, OBJECT, 'page');
            if ($existing instanceof WP_Post && $existing->post_status !== 'trash') {
                self::ensureBlock($function, $existing);
                if ($existing->post_status !== 'publish') {
                    wp_update_post(['ID' => $existing->ID, 'post_status' => 'publish']);
                }
                self::set($function, $existing->ID);
                $done[$function] = $existing->ID;
                continue;
            }
            $id = wp_insert_post([
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => $labels[$function]['title'],
                'post_name' => $slug,
                'post_content' => $function === 'thanks' ? self::thanksContent() : $definition['content'],
                'comment_status' => 'closed',
                'ping_status' => 'closed',
            ], true);
            if (is_int($id) && $id > 0) {
                update_post_meta($id, '_eazymatch_function', $function);
                self::set($function, $id);
                $done[$function] = $id;
            }
        }

        return $done;
    }

    /** Voegt het paginablok toe aan een bestaande pagina zonder EazyMatch-inhoud. Geeft true als dat gebeurde. */
    public static function ensureBlock(string $function, WP_Post $page): bool
    {
        $content = self::definitions()[$function]['content'] ?? '';
        if ($content === '' || self::hasEazyMatchContent($page)) {
            return false;
        }
        wp_update_post(['ID' => $page->ID, 'post_content' => rtrim($page->post_content) . "\n\n" . $content]);

        return true;
    }

    /**
     * Slug voor een nieuwe pagina: het oude virtuele adres als dat er was (dan blijven alle oude links
     * gewoon werken), anders de standaard.
     */
    public static function preferredSlug(string $function): string
    {
        $definition = self::definitions()[$function];
        $legacy = $definition['virtualOption'] !== null ? Options::slug($definition['virtualOption']) : '';
        if ($legacy !== '' && ! str_contains($legacy, '/')) {
            return $legacy;
        }

        return $definition['slug'];
    }

    private static function thanksContent(): string
    {
        $message = Options::string('emol_apply_success') ?: __('Thank you for your application. We have received your details and will contact you as soon as possible.', 'wp-eazymatch');

        return '<!-- wp:paragraph -->' . "\n" . '<p>' . esc_html(wp_strip_all_tags($message)) . '</p>' . "\n" . '<!-- /wp:paragraph -->';
    }
}
