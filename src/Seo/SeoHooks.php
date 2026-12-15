<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Seo;

use EazyMatch\WordPress\Jobs\JobPages;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\Support\Str;

/**
 * Titel, metabeschrijving, Open Graph, canonical en HTTP-status van vacaturepagina's
 * (WordPress-pagina met [eazymatch view="job"] of "apply" en een vacature-id in de URL).
 */
final class SeoHooks
{
    /** @var array<string, mixed>|null */
    private ?array $job = null;
    private bool $resolved = false;

    public function register(): void
    {
        add_action('template_redirect', [$this, 'prepare'], 2);
        add_filter('pre_get_document_title', [$this, 'title'], 50);
        add_filter('wp_title', [$this, 'title'], 50);
        add_action('wp_head', [$this, 'meta'], 1);
    }

    /** De vacature van deze pagina, of null. Ook voor thema's: zie eazymatch_current_job(). @return array<string, mixed>|null */
    public function currentJob(): ?array
    {
        $this->resolve();

        return $this->job;
    }

    /** Voor de virtuele vacaturepagina (/vacature-detail/{id}/…), die de vacature zelf al ophaalt. @param array<string, mixed>|null $job */
    public function useJob(?array $job): void
    {
        $this->resolved = true;
        $this->job = $job;
        if ($job !== null) {
            $GLOBALS['jobInfo'] = $job;
            $GLOBALS['emol_job'] = ['job' => $job];
        }
    }

    public function prepare(): void
    {
        $raw = (string) get_query_var('emol_job_id');
        if ($raw === '') {
            return;
        }
        // Zoals 7.x: een vacature-URL zonder numeriek id stuurt door naar het overzicht.
        if (strlen($raw) > 2 && Str::idFromSlug($raw) === 0) {
            wp_safe_redirect(Urls::jobSearch(), 301);
            exit;
        }

        $this->resolve();
        if ($this->job === null && $this->isJobView()) {
            status_header(410);
            add_filter('wp_robots', 'wp_robots_no_robots');
        }
    }

    public function title(string $title): string
    {
        $this->resolve();
        if ($this->job === null) {
            return $title;
        }
        $header = Options::string('emol_job_header');
        $name = (string) $this->job['name'];

        return $header !== '' ? $header . ': ' . $name . ' (Ref. ' . (int) $this->job['id'] . ')' : $name . ' (Ref. ' . (int) $this->job['id'] . ')';
    }

    public function meta(): void
    {
        $this->resolve();
        if ($this->job === null) {
            return;
        }
        $description = trim(Options::string('emol_job_header') . ' ' . wp_strip_all_tags((string) ($this->job['description'] ?? '')));
        $description = wp_trim_words(preg_replace('/\s+/', ' ', $description) ?? '', 40, '…');
        $url = Urls::job($this->job);

        printf("<meta name=\"description\" content=\"%s\" />\n", esc_attr($description));
        printf("<meta property=\"og:type\" content=\"website\" />\n<meta property=\"og:title\" content=\"%s\" />\n", esc_attr((string) $this->job['name']));
        printf("<meta property=\"og:description\" content=\"%s\" />\n<meta property=\"og:url\" content=\"%s\" />\n", esc_attr($description), esc_url($url));
        if ($this->isJobView()) {
            remove_action('wp_head', 'rel_canonical');
            printf("<link rel=\"canonical\" href=\"%s\" />\n", esc_url($url));
        }
    }

    private function resolve(): void
    {
        if ($this->resolved) {
            return;
        }
        $this->resolved = true;

        $id = Str::idFromSlug((string) get_query_var('emol_job_id'));
        if ($id <= 0 && is_singular()) {
            return;
        }
        if ($id <= 0) {
            return;
        }
        $detail = Plugin::get(JobPages::class)->detail($id);
        $this->job = $detail['job'];

        // Thema's van 7.x lazen de vacature uit deze globals (onder meer het meegeleverde thema).
        $GLOBALS['jobInfo'] = $this->job;
        $GLOBALS['emol_job'] = ['job' => $this->job];
    }

    private function isJobView(): bool
    {
        $post = get_queried_object();

        return $post instanceof \WP_Post && has_shortcode($post->post_content, 'eazymatch') && str_contains($post->post_content, 'view="job"');
    }
}
