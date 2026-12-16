<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Routing;

use EazyMatch\WordPress\Http\Response;
use EazyMatch\WordPress\Pages\PageContent;
use EazyMatch\WordPress\Pages\Pages;
use EazyMatch\WordPress\Settings\Options;
use WP;
use WP_Query;

/**
 * Routering. Twee soorten:
 *
 * - EazyMatch-pagina's (zie Pages): echte WordPress-pagina's; subadressen (`/vacature/{slug}-{id}`,
 *   `/mijn-account/edit`) gaan naar die pagina met `emolaction`/`emolparameters`;
 * - virtuele pagina's van 7.x (`emolpage`, `emolaction`, `emolparameters`) voor sites die (nog) geen
 *   pagina hebben. Is er voor die functie wel een pagina, dan verwijst het oude adres (301) daarheen.
 *
 * De rewrite-regels worden vanzelf vernieuwd als een van de URL-instellingen verandert; in 7.x moest de
 * beheerder daarvoor de permalinks opnieuw opslaan. Een lege URL-instelling geeft geen regel meer (in 7.x
 * ving zo'n regel elke URL van één segment af).
 */
final class Router
{
    private const SIGNATURE_OPTION = 'emol_rewrite_signature';

    /** Virtuele pagina's: optienaam => soort route. */
    public const VIRTUAL = [
        'emol_job_url' => 'job',
        'emol_apply_url' => 'apply',
        'emol_account_url' => 'account',
        'emol_job_search_url' => 'search',
        'emol_apply_url_free' => 'open_application',
        'emol_cv_url' => 'cv',
        'emol_react_url_cv' => 'react',
        'emol_company_account_url' => 'company_account',
        'emol_cv_search_url' => 'cv_search',
    ];

    /** @var array<string, callable(string, string): Response> */
    private array $handlers = [];

    private ?string $route = null;
    private string $action = '';
    private string $parameters = '';
    /** De functie als de aanvraag op een EazyMatch-pagina valt (anders null: virtueel). */
    private ?string $function = null;
    private string $redirect = '';

    public function __construct(private readonly VirtualPage $page, private readonly PageContent $content)
    {
    }

    /** @param callable(string $action, string $parameters): Response $handler */
    public function on(string $route, callable $handler): void
    {
        $this->handlers[$route] = $handler;
    }

    public function register(): void
    {
        add_filter('query_vars', [$this, 'queryVars']);
        add_action('init', [$this, 'addRules'], 20);
        add_action('parse_request', [$this, 'parseRequest']);
        add_filter('posts_pre_query', [$this, 'postsPreQuery'], 10, 2);
        add_filter('pre_handle_404', fn (bool $handled): bool => $this->route !== null ? true : $handled);
        add_action('template_redirect', [$this, 'dispatch'], 1);
        add_filter('redirect_canonical', fn ($url) => $this->route !== null ? false : $url);
        $this->page->register();
    }

    /** @param list<string> $vars @return list<string> */
    public function queryVars(array $vars): array
    {
        return array_merge($vars, ['emol_job_id', 'emol_apply_id', 'emol_query', 'emolpage', 'emolaction', 'emolparameters', 'emolrequestid']);
    }

    public function addRules(): void
    {
        $quote = static fn (string $slug): string => preg_quote($slug, '#');
        $pageUris = [];

        // EazyMatch-pagina's: /{pagina}/{actie}[/{parameters}]. Voor vacature, solliciteren en vacatures ook
        // de queryvariabelen van 7.x, zodat shortcodes op zo'n pagina blijven werken.
        foreach (Pages::definitions() as $function => $definition) {
            $uri = Pages::uri($function);
            if ($uri === '' || $definition['route'] === null) {
                continue;
            }
            $pageUris[$definition['route']] = $uri;
            $compat = match ($function) {
                'job', 'apply' => '&emol_job_id=$matches[1]',
                'jobs' => '&emol_query=$matches[1]',
                default => '',
            };
            add_rewrite_rule('^' . $quote($uri) . '/([^/]+)(?:/(.+?))?/?$', 'index.php?pagename=' . $uri . '&emolaction=$matches[1]&emolparameters=$matches[2]' . $compat, 'top');
        }

        // Virtuele adressen van 7.x, behalve als de pagina van die functie hetzelfde adres heeft.
        $virtual = static function (string $option) use ($pageUris): string {
            $slug = Options::slug($option);

            return $slug !== '' && $slug !== ($pageUris[self::VIRTUAL[$option]] ?? null) ? $slug : '';
        };
        foreach (['emol_job_url', 'emol_apply_url', 'emol_cv_url', 'emol_react_url_cv'] as $option) {
            $slug = $virtual($option);
            if ($slug !== '') {
                add_rewrite_rule('^' . $quote($slug) . '/([^/]+)/([^/]+)/?$', 'index.php?emolpage=' . $slug . '&emolaction=$matches[1]&emolparameters=$matches[2]', 'top');
            }
        }
        foreach (['emol_account_url', 'emol_job_search_url', 'emol_company_account_url', 'emol_cv_search_url'] as $option) {
            $slug = $virtual($option);
            if ($slug !== '') {
                add_rewrite_rule('^' . $quote($slug) . '/([^/]+)/?$', 'index.php?emolpage=' . $slug . '&emolaction=$matches[1]', 'top');
            }
        }
        $free = $virtual('emol_apply_url_free');
        if ($free !== '') {
            add_rewrite_rule('^' . $quote($free) . '/?$', 'index.php?emolpage=' . $free, 'top');
        }
        add_rewrite_rule('^em-jobfeed/([^/]+)/?$', 'index.php?emolpage=rss&emolaction=$matches[1]', 'top');
        add_rewrite_rule('^em-submit-subscription/?$', 'index.php?emolpage=submit_subscription', 'top');

        $this->flushIfChanged();
    }

    public function parseRequest(WP $wp): void
    {
        $page = (string) ($wp->query_vars['emolpage'] ?? '');
        if ($page === '') {
            $this->parsePage($wp);

            return;
        }

        $route = match ($page) {
            'rss' => 'feed',
            'submit_subscription' => 'submit_application',
            default => $this->routeForSlug($page),
        };
        if ($route === null || ! isset($this->handlers[$route])) {
            return;
        }

        $this->route = $route;
        $this->action = sanitize_text_field((string) ($wp->query_vars['emolaction'] ?? ''));
        $this->parameters = sanitize_text_field((string) ($wp->query_vars['emolparameters'] ?? ''));

        // Oud virtueel adres terwijl er een pagina is: permanent doorverwijzen.
        $function = Pages::functionForRoute($route);
        if ($function !== null && Pages::uri($function) !== '') {
            $this->redirect = Urls::page($function, $this->action, $this->parameters);
        }
    }

    /** Een aanvraag op een EazyMatch-pagina (met of zonder subadres). */
    private function parsePage(WP $wp): void
    {
        $pagename = trim((string) ($wp->query_vars['pagename'] ?? ''), '/');
        $pageId = (int) ($wp->query_vars['page_id'] ?? 0);
        if ($pagename === '' && $pageId === 0) {
            return;
        }
        foreach (Pages::definitions() as $function => $definition) {
            if ($definition['route'] === null || ! isset($this->handlers[$definition['route']])) {
                continue;
            }
            $id = Pages::id($function);
            if ($id === 0 || ($pageId !== $id && $pagename !== Pages::uri($function))) {
                continue;
            }
            $this->function = $function;
            $this->route = $definition['route'];
            $this->action = sanitize_text_field((string) ($wp->query_vars['emolaction'] ?? ''));
            $this->parameters = sanitize_text_field((string) ($wp->query_vars['emolparameters'] ?? ''));

            return;
        }
    }

    /**
     * @param list<\WP_Post>|null $posts
     *
     * @return list<\WP_Post>|null
     */
    public function postsPreQuery(?array $posts, WP_Query $query): ?array
    {
        if ($this->route === null || $this->function !== null || $this->redirect !== '' || ! $query->is_main_query()) {
            return $posts;
        }
        $this->page->prepareQuery($query);
        $stub = $this->page->stub($this->slugForRoute());
        $query->found_posts = 1;
        $query->max_num_pages = 1;
        $query->queried_object = $stub;
        $query->queried_object_id = $stub->ID;

        return [$stub];
    }

    public function dispatch(): void
    {
        if ($this->route === null) {
            return;
        }
        if ($this->redirect !== '') {
            wp_safe_redirect($this->redirect, 301);
            exit;
        }
        $response = ($this->handlers[$this->route])($this->action, $this->parameters);
        $this->send($response);
    }

    public function currentRoute(): ?string
    {
        return $this->route;
    }

    /** Valt de aanvraag op een echte EazyMatch-pagina (en niet op een virtueel adres)? */
    public function onPage(): bool
    {
        return $this->function !== null;
    }

    private function send(Response $response): void
    {
        if ($response->private) {
            nocache_headers();
            if (! defined('DONOTCACHEPAGE')) {
                define('DONOTCACHEPAGE', true);
            }
        }

        if ($response->type === Response::REDIRECT) {
            wp_redirect($response->location, $response->status);
            exit;
        }

        if ($response->type === Response::RAW) {
            status_header($response->status);
            foreach ($response->headers as $name => $value) {
                header($name . ': ' . $value);
            }
            echo $response->body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- feed/download, opgebouwd met escaping
            exit;
        }

        status_header($response->status);
        if ($response->status >= 400) {
            add_filter('wp_robots', 'wp_robots_no_robots');
        }
        if ($response->canonical !== '') {
            remove_action('wp_head', 'rel_canonical');
            add_action('wp_head', static function () use ($response): void {
                echo '<link rel="canonical" href="' . esc_url($response->canonical) . '" />' . "\n";
            });
        }
        if ($this->function !== null) {
            // Detailpagina's (vacature, sollicitatie, profiel) krijgen hun eigen titel; de basispagina
            // en de accounts houden de titel die de beheerder de pagina gaf.
            $ownTitle = $this->action !== '' && ! in_array($this->function, ['jobs', 'candidates', 'account', 'company_account'], true);
            $this->content->set($this->function, $response->title, $response->body, $ownTitle);

            return;
        }
        $this->page->fill($response->title, $response->body);
    }

    private function routeForSlug(string $slug): ?string
    {
        foreach (self::VIRTUAL as $option => $route) {
            $configured = Options::slug($option);
            if ($configured !== '' && $configured === $slug) {
                return $route;
            }
        }

        return null;
    }

    private function slugForRoute(): string
    {
        return trim((string) get_query_var('emolpage') . '/' . $this->action . '/' . $this->parameters, '/');
    }

    private function flushIfChanged(): void
    {
        $slugs = [EMOL_VERSION];
        foreach (array_keys(self::VIRTUAL) as $option) {
            $slugs[] = Options::slug($option);
        }
        foreach (array_keys(Pages::definitions()) as $function) {
            $slugs[] = $function . '=' . Pages::uri($function);
        }
        $signature = md5(implode('|', $slugs));
        if (get_option(self::SIGNATURE_OPTION) !== $signature) {
            update_option(self::SIGNATURE_OPTION, $signature, true);
            flush_rewrite_rules(false);
        }
    }
}
