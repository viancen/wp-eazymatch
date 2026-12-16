<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Admin;

/**
 * Het beheer: één React-app (WordPress-componenten) met een scherm per menu-item. De menu-slugs zijn die
 * van 7.x (`emol-admin`, `emol-job` …), zodat bladwijzers en links blijven werken.
 */
final class Admin
{
    /** slug => [scherm, titel] */
    private const SCREENS = [
        'emol-admin' => 'global',
        'emol-setup' => 'setup',
        'emol-pages' => 'pages',
        'emol-job' => 'job',
        'emol-manager' => 'managers',
        'emol-cv' => 'cv',
        'emol-forms' => 'forms',
        'emol-avg' => 'avg',
        'emol-applicant-account' => 'account-forms',
        'emol-stylesheet' => 'styling',
        'emol-sharing' => 'sharing',
        'emol-shortcodes' => 'shortcodes',
        'emol-theme' => 'theme',
    ];

    private string $hook = '';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
        add_action('admin_post_emol_download_theme', [$this, 'downloadTheme']);
        add_action('admin_init', [$this, 'setupRedirect']);
        add_filter('plugin_action_links_' . plugin_basename(EMOL_FILE), [$this, 'actionLinks']);
    }

    public function menu(): void
    {
        $titles = self::titles();
        $this->hook = (string) add_menu_page('EazyMatch', 'EazyMatch', 'manage_options', 'emol-admin', [$this, 'render'], 'data:image/svg+xml;base64,' . base64_encode(self::icon()), 58);
        foreach (self::SCREENS as $slug => $screen) {
            add_submenu_page('emol-admin', $titles[$screen] . ' ‹ EazyMatch', $titles[$screen], 'manage_options', $slug, [$this, 'render']);
        }
    }

    public function render(): void
    {
        $slug = sanitize_key(wp_unslash((string) ($_GET['page'] ?? 'emol-admin'))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- alleen welk scherm
        $screen = self::SCREENS[$slug] ?? 'global';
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
            'screens' => array_flip(self::SCREENS),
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
        wp_safe_redirect(admin_url('admin.php?page=emol-setup'));
        exit;
    }

    /** @param list<string> $links @return list<string> */
    public function actionLinks(array $links): array
    {
        array_unshift($links, '<a href="' . esc_url(admin_url('admin.php?page=emol-admin')) . '">' . esc_html__('Settings', 'wp-eazymatch') . '</a>');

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

    /** @return array<string, string> */
    public static function titles(): array
    {
        return [
            'global' => __('Connection', 'wp-eazymatch'),
            'setup' => __('Setup', 'wp-eazymatch'),
            'pages' => __('Pages', 'wp-eazymatch'),
            'job' => __('Vacancies', 'wp-eazymatch'),
            'managers' => __('Managers', 'wp-eazymatch'),
            'cv' => __('CV database', 'wp-eazymatch'),
            'forms' => __('Forms', 'wp-eazymatch'),
            'avg' => __('Privacy (GDPR)', 'wp-eazymatch'),
            'account-forms' => __('Account forms', 'wp-eazymatch'),
            'styling' => __('Styling', 'wp-eazymatch'),
            'sharing' => __('Connectivity', 'wp-eazymatch'),
            'shortcodes' => __('Shortcodes', 'wp-eazymatch'),
            'theme' => __('EazyTheme', 'wp-eazymatch'),
        ];
    }

    private static function icon(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M4 3h12v3H7.5v2.5H14v3H7.5V14H16v3H4z"/></svg>';
    }
}
