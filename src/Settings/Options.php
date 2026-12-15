<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Settings;

/**
 * Toegang tot de instellingen. De namen zijn die van 7.x (`emol_*`), zodat bestaande sites hun
 * instellingen houden. Waar 7.x een standaardwaarde in de code had, staat die hier.
 */
final class Options
{
    public const DEFAULT_SERVICE_URL = 'https://api.eazymatch.cloud';

    /** @var array<string, mixed> */
    private const DEFAULTS = [
        'emol_service_url' => self::DEFAULT_SERVICE_URL,
        'emol_job_amount_pp' => 15,
        'emol_cv_amount_pp' => 15,
        'emol_logout_url' => '/',
        'emol_form_theme' => 'native',
        'emol_base_country' => 'NL',
        'emol_view_manager_heading' => '',
        'emol_job_no_result' => '',
        'emol_cv_no_result' => '',
        'emol_apply_success' => '',
        'emol_react_success' => '',
        'emol_warning_already_applyed' => '',
        'emol_frm_app_competence' => [],
    ];

    /** Waarden die 7.x als geserialiseerde tekst in de optie zette (`serialize()` vóór `update_option`). */
    private const SERIALIZED_STRINGS = [
        'emol_manager_settings',
        'emol_filter_options',
        'emol_filter_options_cv',
        'emol_filter_app_options',
    ];

    public static function get(string $name, mixed $default = null): mixed
    {
        $fallback = $default ?? (self::DEFAULTS[$name] ?? false);
        $value = get_option($name, $fallback);
        if (in_array($name, self::SERIALIZED_STRINGS, true) && is_string($value)) {
            $value = $value === '' ? [] : maybe_unserialize($value);
        }

        return $value;
    }

    public static function string(string $name, string $default = ''): string
    {
        $value = self::get($name, $default);

        return is_scalar($value) ? trim(stripslashes((string) $value)) : $default;
    }

    public static function int(string $name, int $default = 0): int
    {
        $value = self::get($name, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    /** 7.x bewaarde aan/uit als `1`, `'1'`, `'on'` of `'yes'`. */
    public static function bool(string $name): bool
    {
        $value = self::get($name, false);

        return in_array($value, [true, 1, '1', 'on', 'yes', 'true'], true);
    }

    /** @return array<mixed> */
    public static function array(string $name): array
    {
        $value = self::get($name, []);

        return is_array($value) ? $value : [];
    }

    /** Een slug zonder slashes, zoals de pagina- en url-instellingen bedoeld zijn. */
    public static function slug(string $name): string
    {
        return trim(self::string($name), "/ \t\n\r");
    }

    public static function serviceUrl(): string
    {
        $url = self::string('emol_service_url');

        return rtrim($url !== '' ? $url : self::DEFAULT_SERVICE_URL, '/');
    }

    public static function set(string $name, mixed $value): void
    {
        update_option($name, $value);
    }
}
