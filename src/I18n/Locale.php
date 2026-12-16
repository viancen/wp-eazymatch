<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\I18n;

/**
 * De taal van de plugin volgt WordPress: op de site de sitetaal, in het beheer de taal van de gebruiker.
 * (In 7.x was er een eigen instelling `emol_lang`; die is vervallen.)
 */
class Locale
{
    public const DOMAIN = 'wp-eazymatch';

    /** WordPress-locale, bijvoorbeeld `nl_NL`. */
    public function wpLocale(): string
    {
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
