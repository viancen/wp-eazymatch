<?php

declare(strict_types=1);

namespace EazyMatch\WordPress;

use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Settings\Defaults;

/**
 * Eenmalige omzettingen bij een update. Alle optienamen blijven gelijk; alleen opslagvormen die 8.0 niet
 * meer kent worden omgezet.
 */
final class Upgrade
{
    private const OPTION = 'emol_db_version';

    public static function maybeRun(): void
    {
        if (get_option(self::OPTION) !== EMOL_VERSION) {
            self::run();
        }
    }

    public static function run(): void
    {
        // Verse installatie (nog geen enkele EazyMatch-instelling): de fabrieksinstellingen.
        Defaults::installFresh();

        $from = (string) get_option(self::OPTION, '0');

        if (version_compare($from, '8.0.0', '<')) {
            // jQuery UI is weg: dat formulierthema wordt "Native".
            if (in_array(get_option('emol_form_theme', 'jquery'), ['jquery', '', false], true)) {
                update_option('emol_form_theme', 'native');
            }
            // Het vaste vacaturefilter was een geserialiseerd PHP-object.
            JobFilter::default()->save();
            // Niet meer gebruikt: jQuery UI-skin, LinkedIn-widget, de sessiesleutel van de oude verbinding.
            delete_option('emol_jquery_ui_skin');
            delete_option('widget_emol_linkedin');
            delete_option('emol_apihash');
            // Verwijderde feeds.
            foreach (['emol_sharing_trovit', 'emol_sharing_simplyhired', 'emol_sharing_uitzendbureau', 'emol_sharing_tiny'] as $option) {
                delete_option($option);
            }
            // De taal volgt voortaan WordPress.
            delete_option('emol_lang');
            delete_option('emol_rewrite_signature');
        }

        update_option(self::OPTION, EMOL_VERSION, true);
    }
}
