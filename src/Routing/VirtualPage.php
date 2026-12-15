<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Routing;

use WP_Post;
use WP_Query;

/**
 * Een pagina zonder databaserij voor de "virtuele" URL's van 7.x (vacature-, sollicitatie-, account- en
 * cv-pagina's). Werkt met klassieke én blokthema's: het bericht staat in de object-cache, zodat
 * `get_post()` het vindt, en de inhoud komt via `the_content`.
 *
 * In 7.x bleef de inhoud bij een blokthema leeg en werd ze bij elke query op de pagina opnieuw berekend.
 */
final class VirtualPage
{
    /** Hoog, positief id (WordPress weigert sinds 7.2 ids van 0 of lager); staat alleen in de object-cache. */
    public const ID = 2000000042;
    private const MARKER = '<!-- eazymatch-virtual-page -->';

    private ?WP_Post $post = null;
    private string $html = '';

    public function stub(string $slug): WP_Post
    {
        $now = current_time('mysql');
        $post = new WP_Post((object) [
            'ID' => self::ID,
            'post_author' => 0,
            'post_date' => $now,
            'post_date_gmt' => current_time('mysql', true),
            'post_modified' => $now,
            'post_modified_gmt' => current_time('mysql', true),
            'post_title' => '',
            'post_content' => self::MARKER,
            'post_excerpt' => '',
            'post_status' => 'publish',
            'comment_status' => 'closed',
            'ping_status' => 'closed',
            'post_name' => sanitize_title($slug),
            'post_type' => 'page',
            'post_parent' => 0,
            'menu_order' => 0,
            'guid' => home_url('/' . $slug),
            'comment_count' => 0,
            'filter' => 'raw',
        ]);
        wp_cache_set(self::ID, $post, 'posts');

        return $this->post = $post;
    }

    public function fill(string $title, string $html): void
    {
        $this->html = $html;
        if ($this->post !== null) {
            $this->post->post_title = $title;
            wp_cache_set(self::ID, $this->post, 'posts');
        }
    }

    public function register(): void
    {
        add_filter('the_content', [$this, 'content'], PHP_INT_MAX);
        add_filter('get_edit_post_link', fn ($link, $id) => (int) $id === self::ID ? '' : $link, 10, 2);
        add_filter('get_post_metadata', fn ($value, $id, $key, $single) => (int) $id === self::ID ? ($single ? [''] : []) : $value, 10, 4);
        add_filter('comments_open', fn ($open, $id) => (int) $id === self::ID ? false : $open, 10, 2);
    }

    /** Zet de hoofdquery om naar een enkele pagina met het stub-bericht. */
    public function prepareQuery(WP_Query $query): void
    {
        $query->is_page = true;
        $query->is_singular = true;
        $query->is_single = false;
        $query->is_home = false;
        $query->is_archive = false;
        $query->is_category = false;
        $query->is_search = false;
        $query->is_404 = false;
        $query->query_vars['error'] = '';
        unset($query->query['error']);
    }

    public function content(string $content): string
    {
        if ($this->post === null || (int) get_the_ID() !== self::ID) {
            return $content;
        }

        return $this->html;
    }

    public function post(): ?WP_Post
    {
        return $this->post;
    }
}
