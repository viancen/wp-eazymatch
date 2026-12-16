<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Admin;

use EazyMatch\WordPress\Frontend\Assets;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Seo\Sharing;

/**
 * De eenvoudige instellingen, geregistreerd met `register_setting()` en zichtbaar in de REST-API
 * (`/wp/v2/settings`), zodat het beheerscherm ze met de standaard WordPress-datalaag leest en opslaat.
 * Namen en opslagvorm zijn die van 7.x: aan/uit als '1'/'0', formuliervelden als '' / 'yes' / 'yes_req'.
 *
 * De samengestelde instellingen (tekstblokken, filters, managers, accountformulieren …) gaan via
 * RestController, omdat 7.x ze geserialiseerd of in een eigen vorm bewaarde.
 */
final class Settings
{
    public const GROUP = 'eazymatch';

    /** Formuliervelden van het sollicitatie- en bedrijvenformulier (nee / ja / ja + verplicht). */
    public const APPLY_FIELDS = [
        'emol_frm_app_name', 'emol_frm_app_firstname', 'emol_frm_app_middlename', 'emol_frm_app_lastname',
        'emol_frm_app_address', 'emol_frm_app_street', 'emol_frm_app_housenr', 'emol_frm_app_extension',
        'emol_frm_app_zipcode', 'emol_frm_app_city', 'emol_frm_app_country', 'emol_frm_app_birthdate',
        'emol_frm_app_ssn', 'emol_frm_app_maritalstatus', 'emol_frm_app_nationality', 'emol_frm_app_title',
        'emol_frm_app_cv', 'emol_frm_app_photo', 'emol_frm_app_email', 'emol_frm_app_phone', 'emol_frm_app_phone2',
        'emol_frm_app_managercompany', 'emol_frm_app_password', 'emol_frm_app_schoolingtype_id',
        'emol_frm_app_availablehours', 'emol_frm_app_salary', 'emol_frm_app_searchlocation', 'emol_frm_app_motivation',
    ];

    public const COMPANY_FIELDS = [
        'emol_frm_com_cname', 'emol_frm_com_name', 'emol_frm_com_firstname', 'emol_frm_com_middlename',
        'emol_frm_com_lastname', 'emol_frm_com_addr', 'emol_frm_com_street', 'emol_frm_com_housenumber',
        'emol_frm_com_extension', 'emol_frm_com_zipcode', 'emol_frm_com_city', 'emol_frm_com_phone',
        'emol_frm_com_email', 'emol_frm_com_dept', 'emol_frm_com_coc', 'emol_frm_com_job', 'emol_frm_com_logo',
    ];

    public const TOGGLES = [
        'emol_job_search_logo', 'emol_job_search_date', 'emol_job_search_startdate', 'emol_job_search_enddate',
        'emol_job_search_hours', 'emol_job_search_region', 'emol_job_search_city', 'emol_apply_process_directly',
        'emol_view_manager_contact', 'emol_cv_secure', 'emol_cv_search_picture', 'emol_cv_search_desc',
        'emol_strip_html', 'emol_sharing_links', 'emol_sharing_googlejobs',
    ];

    public const TEXTS = [
        'emol_service_url', 'emol_instance', 'emol_key', 'emol_base_address', 'emol_base_city',
        'emol_base_region', 'emol_base_zipcode', 'emol_base_country', 'emol_account_url', 'emol_logout_url',
        'emol_company_account_url', 'emol_job_url', 'emol_job_search_url', 'emol_apply_url', 'emol_apply_url_free',
        'emol_job_page', 'emol_job_search_page', 'emol_apply_page', 'emol_apply_url_success_redirect',
        'emol_job_header', 'emol_apply_email', 'emol_apply_email_text', 'emol_view_manager_heading',
        'emol_cv_url', 'emol_cv_search_url', 'emol_cv_header', 'emol_react_cv_error_secure', 'emol_react_url_cv',
        'emol_frm_avg_name', 'emol_frm_avg_email', 'emol_frm_avg_phone',
    ];

    public const TEXTAREAS = [
        'emol_job_no_result', 'emol_apply_success', 'emol_job_competence_exclude', 'emol_cv_no_result',
        'emol_react_success', 'emol_frm_app_contactvia', 'emol_frm_com_contactvia', 'emol_warning_already_applyed',
    ];

    public function register(): void
    {
        add_action('init', [$this, 'registerSettings']);
        add_action('update_option_emol_stylesheet', [$this, 'writeStylesheet'], 10, 2);
        add_action('add_option_emol_stylesheet', fn (string $option, mixed $value) => $this->writeStylesheet('', $value), 10, 2);
        add_action('update_option_emol_theme_brand_color', [$this, 'syncBrandColor'], 10, 2);
        add_action('add_option_emol_theme_brand_color', fn (string $option, mixed $value) => $this->syncBrandColor('', $value), 10, 2);
        add_action('update_option_emol_theme_logo_id', [$this, 'syncLogo'], 10, 2);
        add_action('add_option_emol_theme_logo_id', fn (string $option, mixed $value) => $this->syncLogo('', $value), 10, 2);

        // Inloggegevens of adres van de API gewijzigd: oude sessiesleutel weg, cache leeg.
        foreach (['emol_service_url', 'emol_instance', 'emol_key', 'emol_secret'] as $option) {
            add_action('update_option_' . $option, static function (): void {
                delete_option(RestController::CONNECTED_OPTION);
                Plugin::api()->resetSiteKey();
                Plugin::get(\EazyMatch\WordPress\Cache\ApiCache::class)->flush();
            });
        }
        // URL-instellingen gewijzigd: rewrite rules opnieuw (gebeurt automatisch bij de volgende aanvraag).
        foreach (['emol_job_url', 'emol_job_search_url', 'emol_apply_url', 'emol_apply_url_free', 'emol_cv_url', 'emol_cv_search_url', 'emol_react_url_cv', 'emol_account_url', 'emol_company_account_url', 'emol_job_page', 'emol_job_search_page', 'emol_apply_page'] as $option) {
            add_action('update_option_' . $option, static fn () => delete_option('emol_rewrite_signature'));
        }
    }

    public function registerSettings(): void
    {
        $string = static fn (callable $sanitize, string $default = ''): array => [
            'type' => 'string',
            'default' => $default,
            'show_in_rest' => true,
            'sanitize_callback' => $sanitize,
        ];

        foreach (self::TEXTS as $option) {
            register_setting(self::GROUP, $option, $string('sanitize_text_field'));
        }
        foreach (self::TEXTAREAS as $option) {
            register_setting(self::GROUP, $option, $string('wp_kses_post'));
        }
        foreach (self::TOGGLES as $option) {
            register_setting(self::GROUP, $option, $string(static fn ($value): string => in_array($value, [true, 1, '1', 'on', 'yes'], true) ? '1' : '0', '0'));
        }
        foreach (array_merge(self::APPLY_FIELDS, self::COMPANY_FIELDS) as $option) {
            register_setting(self::GROUP, $option, $string(static fn ($value): string => in_array($value, ['yes', 'yes_req'], true) ? $value : ''));
        }
        foreach (array_keys(Sharing::FEEDS) as $feed) {
            register_setting(self::GROUP, Sharing::FEEDS[$feed], $string(static fn ($value): string => in_array($value, [true, 1, '1'], true) ? '1' : '0', '0'));
        }

        // Het geheim staat bewust niet in /wp/v2/settings: het wordt nooit teruggegeven (zie RestController::secret()).
        register_setting(self::GROUP, 'emol_secret', ['type' => 'string', 'default' => '', 'show_in_rest' => false, 'sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::GROUP, 'emol_form_theme', $string(static fn ($value): string => in_array($value, Assets::PRESETS, true) ? $value : 'native', 'native'));
        register_setting(self::GROUP, 'emol_job_amount_pp', ['type' => 'integer', 'default' => 15, 'show_in_rest' => true, 'sanitize_callback' => static fn ($value): int => max(1, min(100, (int) $value ?: 15))]);
        register_setting(self::GROUP, 'emol_cv_amount_pp', ['type' => 'integer', 'default' => 15, 'show_in_rest' => true, 'sanitize_callback' => static fn ($value): int => max(1, min(100, (int) $value ?: 15))]);
        register_setting(self::GROUP, 'emol_frm_avg', $string('wp_kses_post'));
        register_setting(self::GROUP, 'emol_stylesheet', $string(static fn ($value): string => wp_strip_all_tags((string) $value)));
        register_setting(self::GROUP, 'emol_theme_brand_color', $string(static fn ($value): string => (string) (sanitize_hex_color((string) $value) ?: '#1f5eff'), '#1f5eff'));
        register_setting(self::GROUP, 'emol_profile_company_id', ['type' => 'integer', 'default' => 0, 'show_in_rest' => true, 'sanitize_callback' => 'absint']);
        register_setting(self::GROUP, 'emol_theme_logo_id', ['type' => 'integer', 'default' => 0, 'show_in_rest' => true, 'sanitize_callback' => 'absint']);
    }

    /** Eigen CSS (Styling) als bestand in de uploadmap, zoals 7.x; de site laadt het na de plugin-CSS. */
    public function writeStylesheet(mixed $old, mixed $value): void
    {
        $uploads = wp_upload_dir();
        $file = trailingslashit((string) $uploads['basedir']) . 'eazymatch.style.css';
        $css = wp_strip_all_tags((string) $value);
        if ($css === '') {
            wp_delete_file($file);

            return;
        }
        file_put_contents($file, $css); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- uploadmap, net als 7.x
    }

    /** Het meegeleverde thema leest kleur en logo ook uit de Customizer. */
    public function syncBrandColor(mixed $old, mixed $value): void
    {
        set_theme_mod('emr_brand_color', (string) $value);
    }

    public function syncLogo(mixed $old, mixed $value): void
    {
        $id = absint($value);
        $id > 0 ? set_theme_mod('custom_logo', $id) : remove_theme_mod('custom_logo');
    }
}
