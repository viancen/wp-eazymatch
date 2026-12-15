<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Frontend;

use EazyMatch\WordPress\Settings\Options;

/**
 * Stijlen en scripts van de publieke site.
 *
 * - CSS: één bestand met cascade layers (`@layer eazymatch`), zodat elke regel van het thema wint, plus
 *   een preset (Native, Atelier, Harbor, Quartz of Signal) die alleen design tokens zet. Daarna de eigen
 *   CSS uit het beheer (Styling) als `eazymatch.style.css` in de uploadmap, zoals in 7.x.
 * - JS: alleen op pagina's met een EazyMatch-onderdeel, uitgesteld (defer), zonder jQuery.
 */
final class Assets
{
    public const PRESETS = ['native', 'atelier', 'harbor', 'quartz', 'signal'];

    /** @var array<string, true> */
    private array $views = [];

    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'styles'], 20);
        add_action('init', [$this, 'registerScripts']);
        add_filter('body_class', [$this, 'bodyClass']);
    }

    public function registerScripts(): void
    {
        $asset = $this->asset('frontend');
        wp_register_script('eazymatch-frontend', $this->url('build/frontend.js'), $asset['dependencies'], $asset['version'], ['strategy' => 'defer', 'in_footer' => true]);
        wp_set_script_translations('eazymatch-frontend', 'wp-eazymatch', EMOL_DIR . '/languages');
        wp_register_script_module('eazymatch-altcha', $this->url('build/vendor/altcha.js'), [], '1.5.1');

        // "eazymatch" is de handle die de blokken (block.json) en de site gebruiken; ook in de editor.
        /** Laad de EazyMatch-stijlen niet (bijvoorbeeld als het thema alles zelf doet). */
        if (! apply_filters('eazymatch_load_styles', true)) {
            wp_register_style('eazymatch', false, [], EMOL_VERSION);

            return;
        }
        wp_register_style('eazymatch-base', $this->url('build/style-frontend.css'), [], $asset['version']);
        wp_style_add_data('eazymatch-base', 'rtl', 'replace');
        wp_register_style('eazymatch-preset', $this->url('build/presets/' . self::preset() . '.css'), ['eazymatch-base'], $asset['version']);
        $brand = Options::string('emol_theme_brand_color');
        if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $brand)) {
            wp_add_inline_style('eazymatch-preset', ':root{--emol-theme-brand:' . $brand . ';}'); // zoals 7.x: alleen als het thema geen primaire kleur heeft
        }
        $deps = ['eazymatch-preset'];
        $uploads = wp_upload_dir(null, false);
        $custom = trailingslashit((string) $uploads['basedir']) . 'eazymatch.style.css';
        if (is_readable($custom)) {
            wp_register_style('eazymatch-custom', trailingslashit((string) $uploads['baseurl']) . 'eazymatch.style.css', ['eazymatch-preset'], (string) filemtime($custom));
            $deps[] = 'eazymatch-custom';
        }
        wp_register_style('eazymatch', false, $deps, $asset['version']);
    }

    public function styles(): void
    {
        wp_enqueue_style('eazymatch');
    }

    /** Laad het script voor een onderdeel (ook vanuit een shortcode, dan in de footer). */
    public function enqueue(string $view): void
    {
        $this->views[$view] = true;
        wp_enqueue_script('eazymatch-frontend');
        if (in_array($view, ['apply', 'react'], true)) {
            wp_enqueue_script_module('eazymatch-altcha');
        }
    }

    /** @param list<string> $classes @return list<string> */
    public function bodyClass(array $classes): array
    {
        $classes[] = 'emol-form-theme';
        $classes[] = 'emol-form-theme-' . self::preset();

        return $classes;
    }

    public static function preset(): string
    {
        $preset = Options::string('emol_form_theme', 'native');

        return in_array($preset, self::PRESETS, true) ? $preset : 'native';
    }

    /** @return array{dependencies: list<string>, version: string} */
    private function asset(string $name): array
    {
        $file = EMOL_DIR . '/build/' . $name . '.asset.php';
        $asset = is_readable($file) ? require $file : [];

        return [
            'dependencies' => array_values(array_diff((array) ($asset['dependencies'] ?? []), ['wp-polyfill'])),
            'version' => (string) ($asset['version'] ?? EMOL_VERSION),
        ];
    }

    private function url(string $path): string
    {
        return plugins_url($path, EMOL_FILE);
    }
}
