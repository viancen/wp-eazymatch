<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Theme;

use EazyMatch\WordPress\Admin\Admin;
use EazyMatch\WordPress\Core\CoreLogo;
use EazyMatch\WordPress\Pages\Pages;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Settings\Options;
use WP_Error;

/**
 * Het meegeleverde thema "EazyMatch Recruitment" installeren, activeren en bijwerken vanuit de plugin.
 *
 * - Installeren kopieert `theme/eazymatch-recruitment` naar de themamap en onthoudt een vingerafdruk per
 *   bestand (`emol_theme_manifest`).
 * - Bijwerken: komt er met een plugin-update een nieuwere themaversie mee, dan wordt het geïnstalleerde
 *   thema vervangen, maar alleen als niemand de bestanden heeft aangepast. Anders een melding met de
 *   keuze om toch bij te werken. Een child-thema blijft altijd ongemoeid.
 * - Activeren zet daarnaast (alleen als er nog niets staat) het hoofdmenu, het logo uit EazyMatch en een
 *   startpagina.
 */
final class ThemeInstaller
{
    public const SLUG = 'eazymatch-recruitment';
    private const MANIFEST = 'emol_theme_manifest';
    private const BLOCKED = 'emol_theme_update_blocked';

    public function register(): void
    {
        add_action('admin_init', [$this, 'maybeUpdate']);
        add_action('admin_notices', [$this, 'notice']);
        add_action('admin_post_emol_theme_force_update', [$this, 'forceUpdate']);
        add_filter('plugin_action_links_' . plugin_basename(EMOL_FILE), [$this, 'actionLink'], 20);
    }

    public function bundledDir(): string
    {
        return EMOL_DIR . '/theme/' . self::SLUG;
    }

    public function installedDir(): string
    {
        return trailingslashit(get_theme_root()) . self::SLUG;
    }

    public function bundledVersion(): string
    {
        $data = get_file_data($this->bundledDir() . '/style.css', ['Version' => 'Version']);

        return (string) ($data['Version'] ?? '');
    }

    /** @return array{available: bool, installed: bool, active: bool, child: bool, installedVersion: string, bundledVersion: string, updateBlocked: bool, canInstall: bool} */
    public function status(): array
    {
        $theme = wp_get_theme(self::SLUG);
        $installed = $theme->exists();

        return [
            'available' => is_dir($this->bundledDir()),
            'installed' => $installed,
            'active' => get_template() === self::SLUG,
            'child' => get_template() === self::SLUG && get_stylesheet() !== self::SLUG,
            'installedVersion' => $installed ? (string) $theme->get('Version') : '',
            'bundledVersion' => $this->bundledVersion(),
            'updateBlocked' => (bool) get_option(self::BLOCKED),
            'canInstall' => current_user_can('install_themes') && $this->filesystemWritable(),
        ];
    }

    /** Kopieer het thema naar de themamap (installeren of vervangen). */
    public function install(): true|WP_Error
    {
        if (! current_user_can('install_themes')) {
            return new WP_Error('eazymatch_theme', __('You are not allowed to install themes.', 'wp-eazymatch'));
        }
        if (! $this->filesystemWritable()) {
            return new WP_Error('eazymatch_theme', __('WordPress cannot write to the theme folder on this server. Install the theme via Appearance › Themes with the zip file instead.', 'wp-eazymatch'));
        }
        global $wp_filesystem;
        $target = $this->installedDir();
        $previous = $this->manifest();

        if (! $wp_filesystem->is_dir($target) && ! $wp_filesystem->mkdir($target, FS_CHMOD_DIR)) {
            return new WP_Error('eazymatch_theme', __('The theme folder could not be created.', 'wp-eazymatch'));
        }
        $result = copy_dir($this->bundledDir(), $target);
        if (is_wp_error($result)) {
            return $result;
        }
        // Bestanden die in de nieuwe versie niet meer bestaan opruimen (alleen die van een vorige versie).
        $current = $this->hashes($this->bundledDir());
        foreach (array_keys($previous['files'] ?? []) as $file) {
            if (! isset($current[$file]) && $wp_filesystem->exists($target . '/' . $file)) {
                $wp_filesystem->delete($target . '/' . $file);
            }
        }
        update_option(self::MANIFEST, ['version' => $this->bundledVersion(), 'files' => $current], false);
        delete_option(self::BLOCKED);
        wp_clean_themes_cache();

        return true;
    }

    /**
     * Activeer het thema (na installeren). Zet daarbij, alleen als er nog niets staat: het hoofdmenu met de
     * EazyMatch-pagina's, het logo uit EazyMatch en (als gevraagd) een startpagina.
     *
     * @return array{menu: bool, logo: bool, frontPage: bool}|WP_Error
     */
    public function activate(bool $frontPage = true): array|WP_Error
    {
        if (! current_user_can('switch_themes')) {
            return new WP_Error('eazymatch_theme', __('You are not allowed to switch themes.', 'wp-eazymatch'));
        }
        if (! wp_get_theme(self::SLUG)->exists()) {
            $installed = $this->install();
            if (is_wp_error($installed)) {
                return $installed;
            }
        }
        switch_theme(self::SLUG);
        $this->applyThemeDefaults();

        // Eerst de voorpagina, zodat het nieuwe menu met "Home" kan beginnen.
        $front = $frontPage && $this->createFrontPage();

        return [
            'frontPage' => $front,
            'menu' => $this->createMenu(),
            'logo' => Plugin::get(CoreLogo::class)->importIfMissing(),
        ];
    }

    /** Plugin bijgewerkt en er zit een nieuwere themaversie in: bijwerken als het thema niet is aangepast. */
    public function maybeUpdate(): void
    {
        if (wp_doing_ajax() || ! current_user_can('update_themes')) {
            return;
        }
        $status = $this->status();
        if (! $status['installed'] || ! $status['available'] || version_compare($status['installedVersion'], $status['bundledVersion'], '>=')) {
            return;
        }
        if ($this->modified()) {
            update_option(self::BLOCKED, $status['bundledVersion'], false);

            return;
        }
        $this->install();
    }

    public function forceUpdate(): void
    {
        if (! current_user_can('update_themes')) {
            wp_die(esc_html__('You are not allowed to do this.', 'wp-eazymatch'), 403);
        }
        check_admin_referer('emol_theme_force_update');
        $result = $this->install();
        wp_safe_redirect(add_query_arg('emol-theme-updated', is_wp_error($result) ? '0' : '1', Admin::url('website', 'appearance')));
        exit;
    }

    public function notice(): void
    {
        $version = get_option(self::BLOCKED);
        if (! $version || ! current_user_can('update_themes')) {
            return;
        }
        $url = wp_nonce_url(admin_url('admin-post.php?action=emol_theme_force_update'), 'emol_theme_force_update');
        printf(
            '<div class="notice notice-warning"><p>%s <a href="%s" class="button">%s</a></p></div>',
            esc_html(sprintf(/* translators: %s: theme version */ __('Version %s of the EazyMatch Recruitment theme is available, but files of the installed theme have been changed. Updating replaces those changes; put your own changes in a child theme.', 'wp-eazymatch'), (string) $version)),
            esc_url($url),
            esc_html__('Update anyway', 'wp-eazymatch')
        );
    }

    /** @param list<string> $links @return list<string> */
    public function actionLink(array $links): array
    {
        if (current_user_can('install_themes') && is_dir($this->bundledDir()) && get_template() !== self::SLUG) {
            $links[] = '<a href="' . esc_url(Admin::url('website', 'appearance')) . '">' . esc_html__('Install theme', 'wp-eazymatch') . '</a>';
        }

        return $links;
    }

    /** Zijn bestanden van het geïnstalleerde thema anders dan bij de installatie door de plugin? */
    public function modified(): bool
    {
        $manifest = $this->manifest();
        if (($manifest['files'] ?? []) === []) {
            // Niet door deze plugin geïnstalleerd (bijvoorbeeld de zip van 7.x): vergelijk met de bestanden van
            // die versie kan niet, dus alleen bijwerken als het precies de meegeleverde inhoud is.
            return $this->hashes($this->installedDir()) !== $this->hashes($this->bundledDir());
        }
        foreach ($manifest['files'] as $file => $hash) {
            $path = $this->installedDir() . '/' . $file;
            if (! is_readable($path) || md5_file($path) !== $hash) {
                return true;
            }
        }

        return false;
    }

    /** Hoofdmenu met de EazyMatch-pagina's op de menulocatie van het thema, als daar nog niets staat. */
    public function createMenu(): bool
    {
        $locations = get_nav_menu_locations();
        // Een locatie die nog naar een verwijderd menu wijst, telt als leeg.
        if (! empty($locations['primary']) && wp_get_nav_menu_object((int) $locations['primary'])) {
            return false;
        }
        $name = __('Main menu', 'wp-eazymatch');
        $menu = wp_get_nav_menu_object($name);
        $menuId = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu($name);
        if ($menuId <= 0) {
            return false;
        }
        if (! $menu) {
            $position = 1;
            if (get_option('show_on_front') === 'page' && (int) get_option('page_on_front') > 0) {
                wp_update_nav_menu_item($menuId, 0, ['menu-item-title' => __('Home', 'wp-eazymatch'), 'menu-item-object' => 'page', 'menu-item-object-id' => (int) get_option('page_on_front'), 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => $position++]);
            }
            foreach (['jobs', 'open_application', 'employers', 'account'] as $function) {
                $id = Pages::id($function);
                if ($id > 0) {
                    wp_update_nav_menu_item($menuId, 0, ['menu-item-object' => 'page', 'menu-item-object-id' => $id, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => $position++]);
                }
            }
        }
        $locations['primary'] = $menuId;
        set_theme_mod('nav_menu_locations', $locations);

        return true;
    }

    /** Startpagina "Home" (het thema toont daar zijn hero met zoekformulier), als de site nog berichten toont. */
    private function createFrontPage(): bool
    {
        if (get_option('show_on_front') === 'page' && (int) get_option('page_on_front') > 0) {
            return false;
        }
        $page = get_page_by_path('home', OBJECT, 'page');
        $id = $page instanceof \WP_Post ? $page->ID : (int) wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => __('Home', 'wp-eazymatch'), 'post_name' => 'home', 'post_content' => '']);
        if ($id <= 0) {
            return false;
        }
        update_option('show_on_front', 'page');
        update_option('page_on_front', $id);

        return true;
    }

    /** De vacaturekaarten van het thema zijn gemaakt voor een korte tekst met plaats en regio. */
    private function applyThemeDefaults(): void
    {
        foreach (['emol_job_search_desc', 'emol_job_search_region', 'emol_job_search_city'] as $option) {
            if (get_option($option, '') === '') {
                update_option($option, '1');
            }
        }
        if (Options::int('emol_job_amount_pp') < 1) {
            update_option('emol_job_amount_pp', 10);
        }
    }

    /** @return array{version?: string, files?: array<string, string>} */
    private function manifest(): array
    {
        $manifest = get_option(self::MANIFEST, []);

        return is_array($manifest) ? $manifest : [];
    }

    /** @return array<string, string> relatief pad => md5 */
    private function hashes(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }
        $hashes = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            /** @var \SplFileInfo $file */
            if ($file->isFile() && $file->getFilename() !== '.DS_Store') {
                $hashes[str_replace('\\', '/', ltrim(substr($file->getPathname(), strlen($dir)), '/\\'))] = (string) md5_file($file->getPathname());
            }
        }
        ksort($hashes);

        return $hashes;
    }

    private function filesystemWritable(): bool
    {
        if (! function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        if (get_filesystem_method([], get_theme_root()) !== 'direct') {
            return false;
        }

        return (bool) WP_Filesystem();
    }
}
