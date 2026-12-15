<?php
/**
 * Configuratie voor de WordPress-testbibliotheek (wp-phpunit). Alles via omgevingsvariabelen, zodat
 * dezelfde tests lokaal, in Docker en in CI draaien. De database wordt bij elke run leeggemaakt:
 * gebruik nooit een database met echte gegevens.
 */

define('ABSPATH', rtrim((string) (getenv('WP_CORE_DIR') ?: '/tmp/wordpress'), '/') . '/');
define('WP_DEFAULT_THEME', 'default');
define('WP_DEBUG', true);

define('DB_NAME', getenv('WP_TESTS_DB_NAME') ?: 'wp_tests');
define('DB_USER', getenv('WP_TESTS_DB_USER') ?: 'root');
define('DB_PASSWORD', getenv('WP_TESTS_DB_PASSWORD') ?: '');
define('DB_HOST', getenv('WP_TESTS_DB_HOST') ?: '127.0.0.1');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');

$table_prefix = 'wptests_'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

define('WP_TESTS_DOMAIN', 'example.org');
define('WP_TESTS_EMAIL', 'admin@example.org');
define('WP_TESTS_TITLE', 'EazyMatch tests');
define('WP_PHP_BINARY', 'php');
define('WPLANG', '');
