<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Pages;

use WP_Post;

/**
 * De inhoud van een EazyMatch-pagina tijdens één aanvraag. De Router vult hem (na het afhandelen van het
 * subadres); het blok "EazyMatch-pagina" toont hem. Heeft de pagina dat blok niet (en ook geen andere
 * EazyMatch-inhoud), dan komt de inhoud onder de tekst van de pagina.
 *
 * Ook: houdt de koppeling bij als een EazyMatch-pagina verhuist, naar de prullenbak gaat of verdwijnt.
 */
final class PageContent
{
    private ?string $function = null;
    private string $title = '';
    private string $body = '';
    private bool $ownTitle = false;
    private bool $appended = false;

    public function register(): void
    {
        add_filter('the_content', [$this, 'append'], 20);
        add_filter('document_title_parts', [$this, 'documentTitle']);
        add_filter('the_title', [$this, 'pageTitle'], 10, 2);
        add_action('post_updated', [$this, 'pageChanged'], 10, 3);
        add_action('trashed_post', [$this, 'pageRemoved']);
        add_action('deleted_post', [$this, 'pageRemoved']);
        add_filter('display_post_states', [$this, 'postStates'], 10, 2);
    }

    public function set(string $function, string $title, string $body, bool $ownTitle): void
    {
        $this->function = $function;
        $this->title = $title;
        $this->body = $body;
        $this->ownTitle = $ownTitle && $title !== '';
    }

    /** Voor het blok: de inhoud als de huidige aanvraag over deze functie gaat. */
    public function body(string $function): ?string
    {
        return $this->function === $function ? $this->body : null;
    }

    public function append(string $content): string
    {
        // Ook in blokthema's (daar loopt the_content buiten "the loop"): alleen de opgevraagde pagina, één keer.
        if ($this->function === null || $this->appended || ! is_singular('page')) {
            return $content;
        }
        $post = get_post();
        if (! $post instanceof WP_Post || $post->ID !== get_queried_object_id() || $post->ID !== Pages::id($this->function) || Pages::hasEazyMatchContent($post)) {
            return $content;
        }
        $this->appended = true;

        return $content . $this->body;
    }

    /** @param array<string, string> $parts @return array<string, string> */
    public function documentTitle(array $parts): array
    {
        if ($this->ownTitle) {
            $parts['title'] = wp_strip_all_tags($this->title);
        }

        return $parts;
    }

    public function pageTitle(string $title, int|string|null $id = null): string
    {
        if (! $this->ownTitle || (int) $id !== get_queried_object_id() || doing_filter('wp_nav_menu_objects') || doing_filter('render_block_core/navigation-link') || doing_filter('nav_menu_item_title')) {
            return $title;
        }

        return esc_html($this->title);
    }

    public function pageChanged(int $id, WP_Post $after, WP_Post $before): void
    {
        if ($after->post_type !== 'page' || Pages::functionFor($id) === null) {
            return;
        }
        if ($after->post_name !== $before->post_name || $after->post_parent !== $before->post_parent || $after->post_status !== $before->post_status) {
            $function = Pages::functionFor($id);
            if ($function !== null) {
                Pages::set($function, $id); // werkt de 7.x-slugopties en de regels bij
            }
        }
    }

    public function pageRemoved(int $id): void
    {
        $map = get_option(Pages::OPTION, []);
        if (! is_array($map)) {
            return;
        }
        foreach ($map as $function => $pageId) {
            if ((int) $pageId === $id) {
                Pages::set((string) $function, 0);
            }
        }
    }

    /** "EazyMatch: Vacatures" achter de titel in de paginalijst, zodat beheerders zien welke pagina wat doet. @param array<string, string> $states @return array<string, string> */
    public function postStates(array $states, WP_Post $post): array
    {
        $function = $post->post_type === 'page' ? Pages::functionFor($post->ID) : null;
        if ($function !== null) {
            $states['eazymatch'] = 'EazyMatch: ' . (Pages::labels()[$function]['title'] ?? $function);
        }

        return $states;
    }
}
