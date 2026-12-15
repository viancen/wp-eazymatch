<?php

declare(strict_types=1);

/**
 * Laadt WordPress (wp-phpunit) met de plugin actief. Nodig: WP_CORE_DIR (een WordPress-installatie) en
 * een lege testdatabase (zie tests/wp-tests-config.php en tests/README.md).
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

putenv('WP_PHPUNIT__TESTS_CONFIG=' . dirname(__DIR__) . '/wp-tests-config.php');
$_tests_dir = getenv('WP_PHPUNIT__DIR') ?: dirname(__DIR__, 2) . '/vendor/wp-phpunit/wp-phpunit';

require_once $_tests_dir . '/includes/functions.php';

tests_add_filter('muplugins_loaded', static function (): void {
    require dirname(__DIR__, 2) . '/wp-eazymatch.php';
});

require $_tests_dir . '/includes/bootstrap.php';
