<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Settings;

use EazyMatch\WordPress\Accounts\AccountForms;
use EazyMatch\WordPress\Admin\Settings;
use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Frontend\Assets;
use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Jobs\JobTexts;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Seo\Sharing;
use WP_Error;

/**
 * Fabrieksinstellingen, ongedaan maken en export/import van de instellingen.
 *
 * - De waarden staan in `config/defaults.php`; elke optie van een groep die daar niet staat, wordt leeg.
 * - Vóór elke reset of import wordt een snapshot bewaard (`emol_settings_snapshot`, niet autoload), zodat
 *   de laatste wijziging ongedaan kan worden gemaakt.
 * - Nooit aangeraakt: verbinding, bedrijfsgegevens, pagina's en adressen, contactpersonen, logo.
 *   Eigen teksten, privacyverklaring, CSS en merkkleur zitten alleen in export/import (groep `content`).
 */
final class Defaults
{
    public const SNAPSHOT_OPTION = 'emol_settings_snapshot';
    public const FORMAT = 'eazymatch-settings';
    public const FORMAT_VERSION = 1;

    /** Groep van de accountformulieren: opties met een volgnummer, eigen afhandeling. */
    public const ACCOUNT = 'account';
    /** Alleen export/import, nooit bij een reset. */
    public const CONTENT = 'content';

    /** Opties die 7.x als geserialiseerde tekst bewaarde (export: als gewone array). */
    private const SERIALIZED = ['emol_job_texts', JobTexts::OPTION, JobTexts::DESC_OPTION, 'emol_filter_app_options'];

    /** Zijn er al EazyMatch-instellingen? Zo niet, dan is dit een verse installatie. */
    private const FOOTPRINT = ['emol_db_version', 'emol_instance', 'emol_key', 'emol_service_url', 'emol_job_url', 'emol_frm_app_email'];

    /**
     * De groepen in de volgorde van het beheer.
     *
     * @return array<string, array{label: string, description: string, checked: bool, resettable: bool, warning?: string, options: list<string>}>
     */
    public static function groups(): array
    {
        return [
            'apply' => [
                'label' => __('Application form', 'wp-eazymatch'),
                'description' => __('Which fields are asked and required, the match profile questions and how applications arrive.', 'wp-eazymatch'),
                'checked' => true,
                'resettable' => true,
                'options' => [...Settings::APPLY_FIELDS, 'emol_frm_app_competence', 'emol_apply_process_directly'],
            ],
            'company' => [
                'label' => __('Company form', 'wp-eazymatch'),
                'description' => __('Which fields companies fill in when they request a candidate or register.', 'wp-eazymatch'),
                'checked' => true,
                'resettable' => true,
                'options' => Settings::COMPANY_FIELDS,
            ],
            'search' => [
                'label' => __('Vacancy overview and search', 'wp-eazymatch'),
                'description' => __('What the search results show, results per page and the characteristics of the search form.', 'wp-eazymatch'),
                'checked' => true,
                'resettable' => true,
                'options' => [
                    'emol_job_search_logo', 'emol_job_search_date', 'emol_job_search_startdate', 'emol_job_search_enddate',
                    'emol_job_search_hours', 'emol_job_search_region', 'emol_job_search_city', 'emol_job_amount_pp',
                    'emol_job_search_competence', 'emol_job_competence_exclude',
                ],
            ],
            'detail' => [
                'label' => __('Vacancy page', 'wp-eazymatch'),
                'description' => __('Names and visibility of the text blocks, the contact block, sharing buttons and Google for Jobs.', 'wp-eazymatch'),
                'checked' => true,
                'resettable' => true,
                'options' => ['emol_job_texts', JobTexts::OPTION, JobTexts::DESC_OPTION, 'emol_job_search_desc', 'emol_view_manager_contact', 'emol_sharing_links', 'emol_sharing_googlejobs'],
            ],
            'feeds' => [
                'label' => __('Feeds', 'wp-eazymatch'),
                'description' => __('Job board feeds and own feeds. Only the sitemap is on by default.', 'wp-eazymatch'),
                'checked' => true,
                'resettable' => true,
                'options' => array_values(Sharing::FEEDS),
            ],
            'candidates' => [
                'label' => __('Candidates (CV database)', 'wp-eazymatch'),
                'description' => __('Access, photos, description and results per page of the candidate profiles.', 'wp-eazymatch'),
                'checked' => true,
                'resettable' => true,
                'options' => ['emol_cv_secure', 'emol_cv_search_picture', 'emol_cv_search_desc', 'emol_cv_amount_pp'],
            ],
            'appearance' => [
                'label' => __('Appearance', 'wp-eazymatch'),
                'description' => __('Look of the forms and removing HTML from texts. Your own CSS, colour and logo stay.', 'wp-eazymatch'),
                'checked' => true,
                'resettable' => true,
                'options' => ['emol_form_theme', 'emol_strip_html'],
            ],
            self::ACCOUNT => [
                'label' => __('Candidate account tabs', 'wp-eazymatch'),
                'description' => __('The tabs and fields a logged-in candidate sees, back to the standard set.', 'wp-eazymatch'),
                'checked' => true,
                'resettable' => true,
                'options' => [],
            ],
            'filters' => [
                'label' => __('Filters (which vacancies and candidates are published)', 'wp-eazymatch'),
                'description' => __('The fixed vacancy filter and the candidate status filter.', 'wp-eazymatch'),
                'warning' => __('Resetting means: everything that EazyMatch publishes becomes visible, also what you deliberately filtered out.', 'wp-eazymatch'),
                'checked' => false,
                'resettable' => true,
                'options' => [JobFilter::OPTION, 'emol_filter_app_options'],
            ],
            self::CONTENT => [
                'label' => __('Own texts and styling', 'wp-eazymatch'),
                'description' => __('Messages, headings, privacy statement, own CSS and primary colour. Only for export and import.', 'wp-eazymatch'),
                'checked' => true,
                'resettable' => false,
                'options' => [
                    'emol_job_header', 'emol_job_no_result', 'emol_apply_success', 'emol_apply_email', 'emol_apply_email_text',
                    'emol_warning_already_applyed', 'emol_frm_app_contactvia', 'emol_frm_com_contactvia', 'emol_view_manager_heading',
                    'emol_cv_header', 'emol_cv_no_result', 'emol_react_cv_error_secure', 'emol_react_success',
                    'emol_frm_avg', 'emol_frm_avg_name', 'emol_frm_avg_email', 'emol_frm_avg_phone',
                    'emol_stylesheet', 'emol_theme_brand_color',
                ],
            ],
        ];
    }

    /** @return list<string> */
    public static function resettableGroups(): array
    {
        return array_keys(array_filter(self::groups(), static fn (array $group): bool => $group['resettable']));
    }

    /** @return array<string, array<string, mixed>> */
    public static function config(): array
    {
        /** @var array<string, array<string, mixed>>|null $config */
        static $config = null;

        return $config ??= require EMOL_DIR . '/config/defaults.php';
    }

    /** De fabriekswaarde van een optie (`null` = verwijderen). */
    public static function factoryValue(string $group, string $option): mixed
    {
        $config = self::config()[$group] ?? [];

        return array_key_exists($option, $config) ? $config[$option] : self::neutral($option);
    }

    /**
     * Fabrieksinstellingen terugzetten voor de gekozen groepen, met een snapshot vooraf.
     *
     * @param list<string> $groups
     * @return array<string, mixed>|null de snapshot (zonder waarden), null als er niets te doen was
     */
    public static function reset(array $groups): ?array
    {
        $groups = array_values(array_intersect(self::resettableGroups(), $groups));
        if ($groups === []) {
            return null;
        }
        $before = self::read(self::optionNames($groups));
        self::apply($groups);
        self::remember('reset', $groups, $before);
        self::changed();

        return self::snapshot();
    }

    /**
     * Fabrieksinstellingen schrijven zonder snapshot (verse installatie).
     *
     * @param list<string> $groups
     */
    public static function apply(array $groups): void
    {
        foreach ($groups as $group) {
            if ($group === self::ACCOUNT) {
                (new AccountForms())->reset();
                continue;
            }
            foreach (self::groups()[$group]['options'] ?? [] as $option) {
                $value = self::factoryValue($group, $option);
                $value === null ? delete_option($option) : update_option($option, $value);
            }
        }
    }

    /**
     * Verse installatie: alle fabrieksinstellingen. De accountformulieren maakt de plugin zelf aan zodra
     * ze nodig zijn (dan met vertaalde titels).
     */
    public static function installFresh(): bool
    {
        if (! self::isFreshInstall()) {
            return false;
        }
        self::apply(array_values(array_diff(self::resettableGroups(), [self::ACCOUNT])));

        return true;
    }

    public static function isFreshInstall(): bool
    {
        $missing = new \stdClass();
        foreach (self::FOOTPRINT as $option) {
            if (get_option($option, $missing) !== $missing) {
                return false;
            }
        }

        return true;
    }

    /** De laatste snapshot zonder waarden, voor het beheer. @return array{created: int, reason: string, groups: list<string>, user: string}|null */
    public static function snapshot(): ?array
    {
        $snapshot = get_option(self::SNAPSHOT_OPTION);
        if (! is_array($snapshot) || ! isset($snapshot['options']) || ! is_array($snapshot['options'])) {
            return null;
        }
        $user = get_userdata((int) ($snapshot['user'] ?? 0));

        return [
            'created' => (int) ($snapshot['created'] ?? 0),
            'reason' => (string) ($snapshot['reason'] ?? 'reset'),
            'groups' => array_values(array_map('strval', (array) ($snapshot['groups'] ?? []))),
            'user' => $user ? (string) $user->display_name : '',
        ];
    }

    /** De laatste reset of import terugdraaien. */
    public static function undo(): bool
    {
        $snapshot = get_option(self::SNAPSHOT_OPTION);
        if (! is_array($snapshot) || ! isset($snapshot['options']) || ! is_array($snapshot['options'])) {
            return false;
        }
        foreach ($snapshot['options'] as $option => $state) {
            if (! is_string($option) || ! str_starts_with($option, 'emol_') || ! is_array($state)) {
                continue;
            }
            empty($state['exists']) ? delete_option($option) : update_option($option, $state['value'] ?? '');
        }
        delete_option(self::SNAPSHOT_OPTION);
        self::changed();

        return true;
    }

    /** Alle instellingen die mee kunnen naar een andere site. @return array<string, mixed> */
    public static function export(): array
    {
        $groups = [];
        foreach (self::groups() as $key => $group) {
            if ($key === self::ACCOUNT) {
                $manager = new AccountForms();
                $forms = [];
                foreach ($manager->ids() as $id) {
                    $form = $manager->get($id);
                    if ($form !== null) {
                        $forms[] = ['label' => $form->getLabel(), 'fields' => $form->getFieldConfig()];
                    }
                }
                $groups[$key] = ['forms' => $forms];
                continue;
            }
            $missing = new \stdClass();
            foreach ($group['options'] as $option) {
                $value = get_option($option, $missing);
                if ($value === $missing) {
                    continue;
                }
                if (in_array($option, self::SERIALIZED, true) && is_string($value)) {
                    $value = $value === '' ? [] : maybe_unserialize($value);
                }
                $groups[$key][$option] = $value;
            }
        }

        return [
            'format' => self::FORMAT,
            'version' => self::FORMAT_VERSION,
            'plugin' => defined('EMOL_VERSION') ? EMOL_VERSION : '',
            'site' => home_url('/'),
            'exported' => gmdate('c'),
            'groups' => $groups,
        ];
    }

    /** Welke groepen een exportbestand bevat. @return list<string>|WP_Error */
    public static function groupsIn(mixed $data): array|WP_Error
    {
        if (! is_array($data) || ($data['format'] ?? '') !== self::FORMAT || ! is_array($data['groups'] ?? null)) {
            return new WP_Error('eazymatch_import', __('This is not an EazyMatch settings file.', 'wp-eazymatch'), ['status' => 400]);
        }
        if ((int) ($data['version'] ?? 0) > self::FORMAT_VERSION) {
            return new WP_Error('eazymatch_import', __('This file comes from a newer version of the plugin. Update the plugin first.', 'wp-eazymatch'), ['status' => 400]);
        }

        return array_values(array_intersect(array_keys(self::groups()), array_keys($data['groups'])));
    }

    /**
     * Instellingen uit een exportbestand overnemen, met een snapshot vooraf. Alleen bekende opties van de
     * gekozen groepen; elke waarde wordt opgeschoond.
     *
     * @param list<string> $groups
     * @return array<string, mixed>|WP_Error
     */
    public static function import(mixed $data, array $groups): array|WP_Error
    {
        $available = self::groupsIn($data);
        if ($available instanceof WP_Error) {
            return $available;
        }
        $groups = array_values(array_intersect($available, $groups));
        if ($groups === []) {
            return new WP_Error('eazymatch_import', __('Choose at least one part to import.', 'wp-eazymatch'), ['status' => 400]);
        }

        $before = self::read(self::optionNames($groups));
        foreach ($groups as $group) {
            $values = (array) $data['groups'][$group];
            if ($group === self::ACCOUNT) {
                $forms = array_filter((array) ($values['forms'] ?? []), 'is_array');
                if ($forms === []) {
                    continue;
                }
                $manager = new AccountForms();
                foreach ($manager->optionNames() as $name) {
                    delete_option($name);
                }
                foreach ($forms as $form) {
                    $label = sanitize_text_field((string) ($form['label'] ?? ''));
                    $manager->save(null, $label !== '' ? $label : __('Form', 'wp-eazymatch'), AccountForms::sanitizeFields($form['fields'] ?? []));
                }
                continue;
            }
            foreach (self::groups()[$group]['options'] as $option) {
                if (array_key_exists($option, $values)) {
                    update_option($option, self::clean($option, $values[$option]));
                }
            }
        }
        self::remember('import', $groups, $before);
        self::changed();

        return self::snapshot() ?? [];
    }

    /**
     * De opties van de groepen, inclusief die van de huidige accountformulieren.
     *
     * @param list<string> $groups
     * @return list<string>
     */
    public static function optionNames(array $groups): array
    {
        $names = [];
        foreach ($groups as $group) {
            $names = $group === self::ACCOUNT
                ? [...$names, ...(new AccountForms())->optionNames()]
                : [...$names, ...(self::groups()[$group]['options'] ?? [])];
        }

        return array_values(array_unique($names));
    }

    /**
     * Een geïmporteerde waarde opschonen, in de opslagvorm van de optie.
     */
    public static function clean(string $option, mixed $value): mixed
    {
        $serialize = static fn (array $value): string => serialize($value); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- opslagvorm van 7.x

        return match (true) {
            in_array($option, [...Settings::APPLY_FIELDS, ...Settings::COMPANY_FIELDS], true) => Sanitize::formField($value),
            in_array($option, [...Settings::TOGGLES, ...array_values(Sharing::FEEDS), 'emol_job_search_desc'], true) => Sanitize::toggle($value),
            in_array($option, ['emol_job_amount_pp', 'emol_cv_amount_pp'], true) => Sanitize::amount($value),
            $option === 'emol_form_theme' => in_array($value, Assets::PRESETS, true) ? $value : 'native',
            $option === 'emol_job_search_competence' => Sanitize::searchCompetence($value),
            $option === 'emol_frm_app_competence' => Sanitize::applyCompetences($value),
            $option === 'emol_job_texts' => $serialize(Sanitize::textAliases($value)),
            $option === JobTexts::OPTION => $serialize(Sanitize::textDisplay($value)),
            $option === JobTexts::DESC_OPTION => $serialize(Sanitize::flags($value)),
            $option === 'emol_filter_app_options' => $serialize(Sanitize::idStrings($value)),
            $option === JobFilter::OPTION => JobFilter::fromStored($value)->toArray(),
            $option === 'emol_stylesheet' => wp_strip_all_tags(is_scalar($value) ? (string) $value : ''),
            $option === 'emol_theme_brand_color' => (string) (sanitize_hex_color(is_scalar($value) ? (string) $value : '') ?: '#1f5eff'),
            in_array($option, [...Settings::TEXTAREAS, 'emol_frm_avg'], true) => wp_kses_post(is_scalar($value) ? (string) $value : ''),
            default => sanitize_text_field(is_scalar($value) ? (string) $value : ''),
        };
    }

    /** "Leeg" voor een optie die de configuratie niet noemt. */
    private static function neutral(string $option): mixed
    {
        return match (true) {
            in_array($option, [...Settings::TOGGLES, ...array_values(Sharing::FEEDS), 'emol_job_search_desc'], true) => '0',
            in_array($option, ['emol_job_search_competence', 'emol_frm_app_competence'], true) => [],
            in_array($option, ['emol_job_amount_pp', 'emol_cv_amount_pp'], true) => 15,
            $option === 'emol_filter_app_options' => serialize([]), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- opslagvorm van 7.x
            $option === JobFilter::OPTION => (new JobFilter())->toArray(),
            default => '',
        };
    }

    /**
     * @param list<string> $names
     * @return array<string, array{exists: bool, value: mixed}>
     */
    private static function read(array $names): array
    {
        $missing = new \stdClass();
        $state = [];
        foreach ($names as $name) {
            $value = get_option($name, $missing);
            $state[$name] = $value === $missing ? ['exists' => false, 'value' => null] : ['exists' => true, 'value' => $value];
        }

        return $state;
    }

    /**
     * Snapshot van vóór de wijziging. Opties die er pas na de wijziging zijn (nieuwe accountformulieren),
     * staan erin als "bestond niet", zodat ongedaan maken ze weer weghaalt.
     *
     * @param list<string> $groups
     * @param array<string, array{exists: bool, value: mixed}> $before
     */
    private static function remember(string $reason, array $groups, array $before): void
    {
        foreach (self::optionNames($groups) as $name) {
            $before[$name] ??= ['exists' => false, 'value' => null];
        }
        update_option(self::SNAPSHOT_OPTION, [
            'created' => time(),
            'user' => get_current_user_id(),
            'reason' => $reason,
            'groups' => $groups,
            'options' => $before,
        ], false);
    }

    private static function changed(): void
    {
        Plugin::get(ApiCache::class)->flush();
    }
}
