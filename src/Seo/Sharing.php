<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Seo;

use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\View\View;

/** Deelknoppen (LinkedIn, Facebook, X, WhatsApp, e-mail) en de feed-instellingen van Connectiviteit. */
final class Sharing
{
    /** Feeds die 8.0 nog levert, met hun optie. */
    public const FEEDS = [
        'rss' => 'emol_sharing_rss',
        'rssfull' => 'emol_sharing_rssfull',
        'atom' => 'emol_sharing_atom',
        'json' => 'emol_sharing_json',
        'sitemap' => 'emol_sharing_sitemap',
        'indeed' => 'emol_sharing_indeed',
        'jooble' => 'emol_sharing_jooble',
        'adzuna' => 'emol_sharing_adzuna',
    ];

    public static function buttons(string $title, string $url): string
    {
        if (! Options::bool('emol_sharing_links')) {
            return '';
        }
        $title = html_entity_decode(wp_strip_all_tags($title), ENT_QUOTES, 'UTF-8');
        $text = $title !== '' ? $title : get_bloginfo('name');
        $u = rawurlencode($url);
        $t = rawurlencode($text);

        return View::render('partials/sharing', [
            'title' => $text,
            'url' => $url,
            'items' => [
                ['id' => 'linkedin', 'label' => 'LinkedIn', 'href' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u, 'mode' => 'popup'],
                ['id' => 'facebook', 'label' => 'Facebook', 'href' => 'https://www.facebook.com/sharer/sharer.php?u=' . $u, 'mode' => 'popup'],
                ['id' => 'x', 'label' => 'X', 'href' => 'https://x.com/intent/tweet?url=' . $u . '&text=' . $t, 'mode' => 'popup'],
                ['id' => 'whatsapp', 'label' => 'WhatsApp', 'href' => 'https://api.whatsapp.com/send?text=' . rawurlencode($text . ' ' . $url), 'mode' => 'direct'],
                ['id' => 'email', 'label' => __('Email', 'wp-eazymatch'), 'href' => 'mailto:?subject=' . $t . '&body=' . $u, 'mode' => 'direct'],
            ],
        ]);
    }

    public static function feedEnabled(string $feed): bool
    {
        return isset(self::FEEDS[$feed]) && Options::bool(self::FEEDS[$feed]);
    }
}
