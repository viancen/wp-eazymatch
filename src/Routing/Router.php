<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Routing;

use EazyMatch\WordPress\Http\Response;
use EazyMatch\WordPress\Settings\Options;
use WP;
use WP_Query;

/**
 * De URL's van 7.x: dezelfde rewrite-regels en queryvariabelen. Twee soorten:
 *
 * - WordPress-pagina's met een shortcode (`emol_job_page`, `emol_job_search_page`, `emol_apply_page`)
 *   krijgen een extra segment (`/vacature/{slug}-{id}`);
 * - virtuele pagina's (`emolpage`, `emolaction`, `emolparameters`) die de plugin zelf vult.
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

    public function __construct(private readonly VirtualPage $page)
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
        $page = static fn (string $option): string => Options::slug($option);

        foreach (['emol_job_page' => 'emol_job_id', 'emol_job_search_page' => 'emol_query', 'emol_apply_page' => 'emol_job_id'] as $option => $var) {
            $slug = $page($option);
            if ($slug !== '') {
                add_rewrite_rule('^' . $quote($slug) . '/([^/]+)/?$', 'index.php?pagename=' . $slug . '&' . $var . '=$matches[1]', 'top');
            }
        }

        foreach (['emol_job_url', 'emol_apply_url', 'emol_cv_url', 'emol_react_url_cv'] as $option) {
            $slug = $page($option);
            if ($slug !== '') {
                add_rewrite_rule('^' . $quote($slug) . '/([^/]+)/([^/]+)/?$', 'index.php?emolpage=' . $slug . '&emolaction=$matches[1]&emolparameters=$matches[2]', 'top');
            }
        }
        foreach (['emol_account_url', 'emol_job_search_url', 'emol_company_account_url', 'emol_cv_search_url'] as $option) {
            $slug = $page($option);
            if ($slug !== '') {
                add_rewrite_rule('^' . $quote($slug) . '/([^/]+)/?$', 'index.php?emolpage=' . $slug . '&emolaction=$matches[1]', 'top');
            }
        }
        $free = $page('emol_apply_url_free');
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
            return;
        }
        // Een WordPress-pagina met dezelfde slug wint, zoals in 7.x.
        foreach (['emol_job_page', 'emol_job_search_page', 'emol_apply_page'] as $option) {
            if ($page === Options::slug($option)) {
                return;
            }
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
    }

    /**
     * @param list<\WP_Post>|null $posts
     *
     * @return list<\WP_Post>|null
     */
    public function postsPreQuery(?array $posts, WP_Query $query): ?array
    {
        if ($this->route === null || ! $query->is_main_query()) {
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
        $response = ($this->handlers[$this->route])($this->action, $this->parameters);
        $this->send($response);
    }

    public function currentRoute(): ?string
    {
        return $this->route;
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
        foreach (array_merge(array_keys(self::VIRTUAL), ['emol_job_page', 'emol_job_search_page', 'emol_apply_page']) as $option) {
            $slugs[] = Options::slug($option);
        }
        $signature = md5(implode('|', $slugs));
        if (get_option(self::SIGNATURE_OPTION) !== $signature) {
            update_option(self::SIGNATURE_OPTION, $signature, true);
            flush_rewrite_rules(false);
        }
    }
}
