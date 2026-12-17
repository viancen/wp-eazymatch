<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Admin;

/**
 * Het beheer: één React-app (WordPress-componenten). Zes menu-items, de meeste met tabbladen; het tabblad
 * staat in de URL (`admin.php?page=emol-jobs&tab=detail`), zodat elke plek een vaste link heeft.
 *
 * De menu-slugs van 7.x en 8.0 (`emol-job`, `emol-avg` …) sturen door naar het nieuwe scherm en tabblad.
 */
final class Admin
{
    /** slug => [menu, tabbladen]; het eerste tabblad is de standaard. */
    private const MENU = [
        'emol-admin' => ['overview', []],
        'emol-jobs' => ['jobs', ['search', 'detail', 'contacts', 'filter']],
        'emol-forms' => ['forms', ['apply', 'company', 'account', 'privacy']],
        'emol-candidates' => ['candidates', []],
        'emol-website' => ['website', ['pages', 'appearance', 'feeds']],
        'emol-settings' => ['settings', ['connection', 'shortcodes', 'maintenance']],
    ];

    /** Tabbladen zonder knop in de tabbalk (wel bereikbaar via een link). */
    private const HIDDEN_TABS = ['emol-admin' => ['setup']];

    /** Oude slug => [nieuwe slug, tabblad]. */
    private const LEGACY = [
        'emol-setup' => ['emol-admin', 'setup'],
        'emol-pages' => ['emol-website', 'pages'],
        'emol-job' => ['emol-jobs', 'search'],
        'emol-manager' => ['emol-jobs', 'contacts'],
        'emol-cv' => ['emol-candidates', ''],
        'emol-avg' => ['emol-forms', 'privacy'],
        'emol-applicant-account' => ['emol-forms', 'account'],
        'emol-stylesheet' => ['emol-website', 'appearance'],
        'emol-theme' => ['emol-website', 'appearance'],
        'emol-sharing' => ['emol-website', 'feeds'],
        'emol-shortcodes' => ['emol-settings', 'shortcodes'],
    ];

    private string $hook = '';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
        add_action('admin_post_emol_download_theme', [$this, 'downloadTheme']);
        // Oude slugs bestaan niet meer als pagina. WordPress weigert ze in menu.php, vóór admin_init: vanaf 7.2
        // als 404 (wp_admin_page_not_found), daarvoor als 403 (admin_page_access_denied). Vlak daarvoor doorsturen.
        add_action('wp_admin_page_not_found', [$this, 'legacyRedirect']);
        add_action('admin_page_access_denied', [$this, 'legacyRedirect']);
        add_action('admin_init', [$this, 'setupRedirect']);
        add_filter('plugin_action_links_' . plugin_basename(EMOL_FILE), [$this, 'actionLinks']);
    }

    /** Link naar een scherm van het beheer. */
    public static function url(string $menu = 'overview', string $tab = ''): string
    {
        $slug = array_search($menu, array_map(static fn (array $item): string => $item[0], self::MENU), true);
        $args = ['page' => $slug !== false ? $slug : 'emol-admin'];
        if ($tab !== '') {
            $args['tab'] = $tab;
        }

        return add_query_arg($args, admin_url('admin.php'));
    }

    public function menu(): void
    {
        $titles = self::titles();
        $this->hook = (string) add_menu_page('EazyMatch', 'EazyMatch', 'manage_options', 'emol-admin', [$this, 'render'], 'data:image/svg+xml;base64,' . base64_encode(self::icon()), 58);
        foreach (self::MENU as $slug => [$menu]) {
            add_submenu_page('emol-admin', $titles[$menu] . ' ‹ EazyMatch', $titles[$menu], 'manage_options', $slug, [$this, 'render']);
        }
    }

    /** Bladwijzers en links naar de oude menu-items blijven werken. */
    public function legacyRedirect(): void
    {
        $page = sanitize_key(wp_unslash((string) ($_GET['page'] ?? ''))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- alleen welk scherm
        if (! isset(self::LEGACY[$page]) || ! current_user_can('manage_options')) {
            return;
        }
        [$slug, $tab] = self::LEGACY[$page];
        $args = ['page' => $slug];
        if ($tab !== '') {
            $args['tab'] = $tab;
        }
        // Meldingen van bijvoorbeeld de thema-update gaan mee.
        foreach (['emol-theme-updated'] as $keep) {
            if (isset($_GET[$keep])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- alleen doorgeven
                $args[$keep] = sanitize_key(wp_unslash((string) $_GET[$keep])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            }
        }
        wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
        exit;
    }

    /** Het scherm (`menu` of `menu/tabblad`) bij de huidige aanvraag. @return array{slug: string, menu: string, tab: string} */
    public static function current(): array
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- alleen welk scherm
        $slug = sanitize_key(wp_unslash((string) ($_GET['page'] ?? 'emol-admin')));
        $tab = sanitize_key(wp_unslash((string) ($_GET['tab'] ?? '')));
        // phpcs:enable
        if (! isset(self::MENU[$slug])) {
            $slug = 'emol-admin';
        }
        [$menu, $tabs] = self::MENU[$slug];
        if (! in_array($tab, [...$tabs, ...(self::HIDDEN_TABS[$slug] ?? [])], true)) {
            $tab = $tabs[0] ?? '';
        }

        return ['slug' => $slug, 'menu' => $menu, 'tab' => $tab];
    }

    public function render(): void
    {
        $current = self::current();
        $screen = $current['tab'] !== '' ? $current['menu'] . '/' . $current['tab'] : $current['menu'];
        printf('<div class="wrap eazymatch-admin-wrap"><div id="eazymatch-admin" data-screen="%s"></div></div>', esc_attr($screen));
    }

    public function assets(string $hook): void
    {
        if (! str_starts_with(sanitize_key(wp_unslash((string) ($_GET['page'] ?? ''))), 'emol-')) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- alleen welk scherm
            return;
        }
        $asset = is_readable(EMOL_DIR . '/build/admin.asset.php') ? require EMOL_DIR . '/build/admin.asset.php' : ['dependencies' => [], 'version' => EMOL_VERSION];
        wp_enqueue_script('eazymatch-admin', plugins_url('build/admin.js', EMOL_FILE), $asset['dependencies'], $asset['version'], true);
        wp_set_script_translations('eazymatch-admin', 'wp-eazymatch', EMOL_DIR . '/languages');
        wp_enqueue_style('eazymatch-admin', plugins_url('build/style-admin.css', EMOL_FILE), ['wp-components'], $asset['version']);
        wp_add_inline_script('eazymatch-admin', 'window.eazymatchAdmin = ' . wp_json_encode([
            'titles' => self::titles(),
            'menus' => self::menus(),
            'adminUrl' => admin_url('admin.php'),
            'logo' => plugins_url('assets/img/eazymatch-logo.png', EMOL_FILE),
            'version' => EMOL_VERSION,
            'connected' => RestController::connected(),
        ]) . ';', 'before');
        wp_enqueue_media(); // logo en managerfoto's
        wp_enqueue_editor(); // privacyverklaring (zoals 7.x met de klassieke editor)
    }

    /** Eén keer na het activeren op een nieuwe site: naar de installatie. */
    public function setupRedirect(): void
    {
        if (! get_option('emol_setup_redirect') || wp_doing_ajax() || ! current_user_can('manage_options')) {
            return;
        }
        delete_option('emol_setup_redirect');
        if (isset($_GET['activate-multi'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- alleen of er meer tegelijk zijn geactiveerd
            return;
        }
        wp_safe_redirect(self::url('overview', 'setup'));
        exit;
    }

    /** @param list<string> $links @return list<string> */
    public function actionLinks(array $links): array
    {
        array_unshift($links, '<a href="' . esc_url(self::url()) . '">' . esc_html__('Settings', 'wp-eazymatch') . '</a>');

        return $links;
    }

    /** Het meegeleverde thema als zip (EazyTheme), zoals in 7.x. */
    public function downloadTheme(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to do this.', 'wp-eazymatch'), 403);
        }
        check_admin_referer('emol_download_theme');
        $dir = EMOL_DIR . '/theme/eazymatch-recruitment';
        if (! class_exists(\ZipArchive::class) || ! is_dir($dir)) {
            wp_die(esc_html__('The theme file could not be created.', 'wp-eazymatch'));
        }
        $tmp = wp_tempnam('eazymatch-recruitment.zip');
        $zip = new \ZipArchive();
        if ($zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            wp_die(esc_html__('The theme file could not be created.', 'wp-eazymatch'));
        }
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
        foreach ($files as $file) {
            /** @var \SplFileInfo $file */
            $relative = str_replace('\\', '/', ltrim(substr($file->getPathname(), strlen($dir)), '/\\'));
            if ($relative === '' || str_contains($relative, '.DS_Store')) {
                continue;
            }
            $file->isDir() ? $zip->addEmptyDir('eazymatch-recruitment/' . $relative) : $zip->addFile($file->getPathname(), 'eazymatch-recruitment/' . $relative);
        }
        $zip->close();

        nocache_headers();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="eazymatch-recruitment.zip"');
        header('Content-Length: ' . (string) filesize($tmp));
        readfile($tmp); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
        wp_delete_file($tmp);
        exit;
    }

    /** Titels van menu-items (`jobs`) en tabbladen (`jobs/detail`). @return array<string, string> */
    public static function titles(): array
    {
        return [
            'overview' => __('Overview', 'wp-eazymatch'),
            'overview/setup' => __('Setup', 'wp-eazymatch'),
            'jobs' => __('Vacancies', 'wp-eazymatch'),
            'jobs/search' => __('Overview and search', 'wp-eazymatch'),
            'jobs/detail' => __('Vacancy page', 'wp-eazymatch'),
            'jobs/contacts' => __('Contact persons', 'wp-eazymatch'),
            'jobs/filter' => __('Filter', 'wp-eazymatch'),
            'forms' => __('Forms', 'wp-eazymatch'),
            'forms/apply' => __('Applying', 'wp-eazymatch'),
            'forms/company' => __('Companies', 'wp-eazymatch'),
            'forms/account' => __('Candidate account', 'wp-eazymatch'),
            'forms/privacy' => __('Privacy (GDPR)', 'wp-eazymatch'),
            'candidates' => __('Candidates', 'wp-eazymatch'),
            'website' => __('Website', 'wp-eazymatch'),
            'website/pages' => __('Pages', 'wp-eazymatch'),
            'website/appearance' => __('Appearance', 'wp-eazymatch'),
            'website/feeds' => __('Feeds', 'wp-eazymatch'),
            'settings' => __('Settings', 'wp-eazymatch'),
            'settings/connection' => __('Connection', 'wp-eazymatch'),
            'settings/shortcodes' => __('Shortcodes', 'wp-eazymatch'),
            'settings/maintenance' => __('Maintenance', 'wp-eazymatch'),
        ];
    }

    /** Menu-items met hun zichtbare tabbladen, voor de app. @return list<array{slug: string, key: string, tabs: list<string>, hidden: list<string>}> */
    private static function menus(): array
    {
        $menus = [];
        foreach (self::MENU as $slug => [$menu, $tabs]) {
            $menus[] = ['slug' => $slug, 'key' => $menu, 'tabs' => $tabs, 'hidden' => self::HIDDEN_TABS[$slug] ?? []];
        }

        return $menus;
    }

    private static function icon(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M4 3h12v3H7.5v2.5H14v3H7.5V14H16v3H4z"/></svg>';
    }
}
