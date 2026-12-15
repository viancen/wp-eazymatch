<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\I18n;

use EazyMatch\WordPress\Settings\Options;

/**
 * De taal van de plugin. Zoals in 7.x kan de instelling `emol_lang` (bijvoorbeeld `nl-NL`) een andere
 * taal kiezen dan die van de site; anders volgt de plugin WordPress.
 */
class Locale
{
    public const DOMAIN = 'wp-eazymatch';

    /** WordPress-locale, bijvoorbeeld `nl_NL`. */
    public function wpLocale(): string
    {
        $setting = str_replace('-', '_', Options::string('emol_lang'));
        if (preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $setting)) {
            return $setting;
        }

        return determine_locale();
    }

    /** Taalcode zoals Core die gebruikt: `nl` of `en`. */
    public function language(): string
    {
        return str_starts_with($this->wpLocale(), 'nl') ? 'nl' : 'en';
    }

    public function load(string $pluginFile): void
    {
        add_filter('plugin_locale', function (string $locale, string $domain): string {
            return $domain === self::DOMAIN ? $this->wpLocale() : $locale;
        }, 10, 2);
        load_plugin_textdomain(self::DOMAIN, false, dirname(plugin_basename($pluginFile)) . '/languages');
    }
}
