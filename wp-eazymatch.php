<?php

/**
 * Plugin Name:       EazyMatch
 * Plugin URI:        https://github.com/viancen/wp-eazymatch
 * Description: Vacancies, applications, registrations and accounts from EazyMatch on your WordPress site.
 * Version:           8.0.0
 * Requires at least: 6.6
 * Requires PHP:      8.2
 * Author:            EazyMatch
 * Author URI:        https://eazymatch-online.nl
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-eazymatch
 * Domain Path:       /languages
 * Update URI:        https://github.com/viancen/wp-eazymatch
 *
 * Dit bestand moet ook op oude PHP-versies te parsen zijn: het controleert de omgeving en laadt pas
 * daarna de rest van de plugin.
 */

if (! defined('ABSPATH')) {
    exit;
}

define('EMOL_VERSION', '8.0.0');
define('EMOL_FILE', __FILE__);
if (! defined('EMOL_DIR')) {
    define('EMOL_DIR', __DIR__);
}
define('EMOL_MIN_PHP', '8.2');
define('EMOL_MIN_WP', '6.6');

if (version_compare(PHP_VERSION, EMOL_MIN_PHP, '<') || version_compare($GLOBALS['wp_version'], EMOL_MIN_WP, '<')) {
    add_action(
        'admin_notices',
        function () {
            echo '<div class="notice notice-error"><p>';
            printf(
                /* translators: 1: required PHP version, 2: required WordPress version, 3: current PHP version, 4: current WordPress version */
                esc_html__('EazyMatch 8 needs PHP %1$s and WordPress %2$s or newer. This site runs PHP %3$s and WordPress %4$s. The plugin is not active.', 'wp-eazymatch'),
                esc_html(EMOL_MIN_PHP),
                esc_html(EMOL_MIN_WP),
                esc_html(PHP_VERSION),
                esc_html($GLOBALS['wp_version'])
            );
            echo '</p></div>';
        }
    );
    return;
}

if (is_readable(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    require __DIR__ . '/src/Autoloader.php';
    \EazyMatch\WordPress\Autoloader::register(__DIR__ . '/src');
}

register_activation_hook(__FILE__, array( \EazyMatch\WordPress\Plugin::class, 'activate' ));
register_deactivation_hook(__FILE__, array( \EazyMatch\WordPress\Plugin::class, 'deactivate' ));

\EazyMatch\WordPress\Plugin::boot(__FILE__);
