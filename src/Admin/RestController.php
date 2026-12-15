<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Admin;

use EazyMatch\WordPress\Accounts\AccountForms;
use EazyMatch\WordPress\Accounts\CandidateProfileForm;
use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Frontend\Shortcodes;
use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Jobs\JobTexts;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Seo\Sharing;
use EazyMatch\WordPress\Settings\Options;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * REST-API van het beheerscherm (`eazymatch/v1/admin/…`), alleen voor beheerders.
 *
 * - `GET  data/{scherm}`: alles wat een scherm nodig heeft naast de gewone instellingen (pagina's, bomen
 *   uit Core, samengestelde instellingen). Alleen de Core-gegevens van dat scherm worden opgehaald.
 * - `POST job|managers|cv|forms`: de samengestelde instellingen, in de opslagvorm van 7.x.
 * - accountformulieren, het API-geheim, de verbindingstest en het legen van de cache.
 */
final class RestController
{
    public const NAMESPACE = 'eazymatch/v1';

    public function routes(): void
    {
        $admin = static fn (): bool => current_user_can('manage_options');
        $route = static function (string $path, string $methods, callable $callback, array $args = []) use ($admin): void {
            register_rest_route(self::NAMESPACE, '/admin/' . $path, [
                'methods' => $methods,
                'callback' => $callback,
                'permission_callback' => $admin,
                'args' => $args,
            ]);
        };

        $route('data/(?P<screen>[a-z-]+)', WP_REST_Server::READABLE, [$this, 'data']);
        $route('job', WP_REST_Server::CREATABLE, [$this, 'saveJob']);
        $route('managers', WP_REST_Server::CREATABLE, [$this, 'saveManagers']);
        $route('cv', WP_REST_Server::CREATABLE, [$this, 'saveCv']);
        $route('forms', WP_REST_Server::CREATABLE, [$this, 'saveForms']);
        $route('secret', WP_REST_Server::CREATABLE, [$this, 'secret']);
        $route('connection', WP_REST_Server::CREATABLE, [$this, 'connection']);
        $route('cache', WP_REST_Server::DELETABLE, [$this, 'flushCache']);
        $route('account-forms', WP_REST_Server::CREATABLE, [$this, 'saveAccountForm']);
        $route('account-forms/(?P<id>\d+)', WP_REST_Server::EDITABLE, [$this, 'saveAccountForm']);
        $route('account-forms/(?P<id>\d+)', WP_REST_Server::DELETABLE, [$this, 'deleteAccountForm']);
    }

    public function data(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $screen = (string) $request['screen'];
        $data = [
            'connected' => Plugin::api()->isConfigured(),
            'instance' => Options::string('emol_instance'),
        ];
        $core = Plugin::api()->isConfigured();

        return new WP_REST_Response($data + match ($screen) {
            'global' => [
                'hasSecret' => Options::string('emol_secret') !== '',
                'version' => EMOL_VERSION,
                'presets' => self::presets(),
                'connection' => $core ? self::testConnection(false) : null,
                'theme' => self::theme(),
            ],
            'job' => [
                'pages' => self::pages(),
                'competences' => $core ? self::flatTree(Plugin::get(ApiCache::class)->tryRemember('competence', 'tree', [], [])) : [],
                'jobTexts' => $core ? self::jobTexts() : [],
                'statusTree' => $core ? self::treeChildren('Jobstatus') : [],
                'competenceTree' => $core ? (array) Plugin::get(ApiCache::class)->tryRemember('competence', 'tree', [], []) : [],
                'searchCompetence' => array_values(Options::array('emol_job_search_competence')),
                'texts' => self::unserialized('emol_job_texts'),
                'textDisplay' => JobTexts::displayMap(),
                'descriptionDisplay' => JobTexts::descriptionFlags(),
                'filter' => JobFilter::default()->toArray(),
                'terms' => ['job' => Plugin::terms()->singular('job'), 'jobs' => Plugin::terms()->plural('job')],
            ],
            'managers' => [
                'users' => $core ? self::users() : [],
                'settings' => (object) Options::array('emol_manager_settings'),
            ],
            'cv' => [
                'statusTree' => $core ? self::treeChildren('Applicantstatus') : [],
                'filter' => array_values(array_map('intval', Options::array('emol_filter_app_options'))),
            ],
            'forms' => [
                'competences' => $core ? self::flatTree(Plugin::get(ApiCache::class)->tryRemember('competence', 'tree', [], [])) : [],
                'applyCompetences' => array_values(Options::array('emol_frm_app_competence')),
            ],
            'account-forms' => self::accountForms(),
            'sharing' => [
                'feeds' => array_map(static fn (string $slug, string $option): array => ['slug' => $slug, 'option' => $option, 'url' => Urls::feed($slug)], array_keys(Sharing::FEEDS), Sharing::FEEDS),
            ],
            'shortcodes' => [
                'registry' => Shortcodes::registry(),
                'jobTexts' => $core ? self::jobTexts() : [],
            ],
            'theme' => ['theme' => self::theme(), 'defaultColor' => '#1f5eff'],
            default => [],
        });
    }

    public function saveJob(WP_REST_Request $request): WP_REST_Response
    {
        $rows = [];
        foreach ((array) $request->get_param('searchCompetence') as $row) {
            if (is_array($row) && (int) ($row['competence_id'] ?? 0) > 0) {
                $rows[] = ['label' => sanitize_text_field((string) ($row['label'] ?? '')), 'competence_id' => (string) (int) $row['competence_id']];
            }
        }
        update_option('emol_job_search_competence', $rows);

        $texts = [];
        foreach ((array) $request->get_param('texts') as $label => $alias) {
            $texts[sanitize_text_field((string) $label)] = sanitize_text_field((string) $alias);
        }
        $display = [];
        foreach ((array) $request->get_param('textDisplay') as $label => $flags) {
            $display[sanitize_text_field((string) $label)] = ['detail' => empty($flags['detail']) ? 0 : 1, 'list' => empty($flags['list']) ? 0 : 1];
        }
        $description = (array) $request->get_param('descriptionDisplay');
        $description = ['detail' => empty($description['detail']) ? 0 : 1, 'list' => empty($description['list']) ? 0 : 1];

        // Zoals 7.x: deze drie als geserialiseerde tekst; emol_job_search_desc volgt de lijstweergave.
        update_option('emol_job_texts', serialize($texts)); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
        update_option(JobTexts::OPTION, serialize($display)); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
        update_option(JobTexts::DESC_OPTION, serialize($description)); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
        update_option('emol_job_search_desc', $description['list'] ? '1' : '0');

        $filter = (array) $request->get_param('filter');
        $current = JobFilter::default();
        $current->status = JobFilter::ids($filter['status'] ?? []);
        $current->competence = JobFilter::ids($filter['competence'] ?? []);
        $current->save();

        Plugin::get(ApiCache::class)->flush();

        return new WP_REST_Response(['saved' => true]);
    }

    public function saveManagers(WP_REST_Request $request): WP_REST_Response
    {
        $settings = [];
        foreach ((array) $request->get_param('settings') as $id => $row) {
            if (! is_array($row) || (int) $id <= 0) {
                continue;
            }
            $settings[(int) $id] = [
                'id' => (string) (int) $id,
                'displayname' => sanitize_text_field((string) ($row['displayname'] ?? '')),
                'email' => sanitize_email((string) ($row['email'] ?? '')),
                'phone' => sanitize_text_field((string) ($row['phone'] ?? '')),
                'photo' => esc_url_raw((string) ($row['photo'] ?? '')),
                'text' => sanitize_textarea_field((string) ($row['text'] ?? '')),
            ];
        }
        update_option('emol_manager_settings', serialize($settings)); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- opslagvorm van 7.x

        return new WP_REST_Response(['saved' => true]);
    }

    public function saveCv(WP_REST_Request $request): WP_REST_Response
    {
        $ids = array_map('strval', JobFilter::ids($request->get_param('filter') ?? []));
        update_option('emol_filter_app_options', serialize($ids)); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- opslagvorm van 7.x
        Plugin::get(ApiCache::class)->flush();

        return new WP_REST_Response(['saved' => true]);
    }

    public function saveForms(WP_REST_Request $request): WP_REST_Response
    {
        $rows = [];
        foreach ((array) $request->get_param('applyCompetences') as $row) {
            if (! is_array($row) || (int) ($row['competence_id'] ?? 0) <= 0) {
                continue;
            }
            $rows[] = [
                'label' => sanitize_text_field((string) ($row['label'] ?? '')),
                'competence_id' => (string) (int) $row['competence_id'],
                'formelement' => ($row['formelement'] ?? '') === 'checkbox' ? 'checkbox' : 'selectbox',
                'required' => ($row['required'] ?? '') === 'no' ? 'no' : 'yes',
            ];
        }
        update_option('emol_frm_app_competence', $rows);

        return new WP_REST_Response(['saved' => true]);
    }

    /** Het API-geheim: alleen schrijven, nooit lezen. Leeg laten = niet wijzigen. */
    public function secret(WP_REST_Request $request): WP_REST_Response
    {
        $secret = sanitize_text_field((string) $request->get_param('secret'));
        if ($secret !== '') {
            update_option('emol_secret', $secret);
            Plugin::api()->resetSiteKey();
        }

        return new WP_REST_Response(['hasSecret' => Options::string('emol_secret') !== '']);
    }

    public function connection(): WP_REST_Response
    {
        return new WP_REST_Response(self::testConnection(true));
    }

    public function flushCache(): WP_REST_Response
    {
        Plugin::get(ApiCache::class)->flush();

        return new WP_REST_Response(['flushed' => true]);
    }

    public function saveAccountForm(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $available = CandidateProfileForm::availableFields();
        $fields = [];
        foreach ((array) $request->get_param('fields') as $field) {
            $id = is_array($field) ? (string) ($field['id'] ?? '') : '';
            if (! isset($available[$id])) {
                continue;
            }
            $config = ['id' => $id, 'label' => sanitize_text_field((string) ($field['label'] ?? ''))];
            if (isset($field['allowBlank'])) {
                $config['allowBlank'] = (bool) $field['allowBlank'];
            }
            if ((int) ($field['treeroot_id'] ?? 0) > 0) {
                $config['treeroot_id'] = (int) $field['treeroot_id'];
            }
            foreach ((array) ($field['columnConfig'] ?? []) as $column => $columnConfig) {
                $label = sanitize_text_field((string) ($columnConfig['label'] ?? ''));
                if ($label !== '') {
                    $config['columnConfig'][sanitize_key((string) $column)] = ['label' => $label];
                }
            }
            $fields[] = $config;
        }
        $label = sanitize_text_field((string) $request->get_param('label'));
        if ($label === '') {
            return new WP_Error('eazymatch_label', __('Give the form a title.', 'wp-eazymatch'), ['status' => 400]);
        }
        $id = isset($request['id']) ? (int) $request['id'] : null;
        $id = (new AccountForms())->save($id, $label, $fields);

        return new WP_REST_Response(['id' => $id] + self::accountForms());
    }

    public function deleteAccountForm(WP_REST_Request $request): WP_REST_Response
    {
        (new AccountForms())->delete((int) $request['id']);

        return new WP_REST_Response(self::accountForms());
    }

    /** @return array{ok: bool, message: string} */
    private static function testConnection(bool $fresh): array
    {
        if ($fresh) {
            Plugin::api()->resetSiteKey();
        }
        try {
            Plugin::api()->siteKey();

            return ['ok' => true, 'message' => __('Connected to EazyMatch.', 'wp-eazymatch')];
        } catch (ApiException $e) {
            return ['ok' => false, 'message' => sprintf(/* translators: %s: error from EazyMatch */ __('No connection: %s', 'wp-eazymatch'), $e->getMessage())];
        }
    }

    /** @return list<array{value: string, label: string}> */
    private static function pages(): array
    {
        $pages = get_pages(['sort_column' => 'post_title', 'post_status' => 'publish,private,draft']);

        return array_map(static fn (\WP_Post $page): array => ['value' => $page->post_name, 'label' => $page->post_title . ' (' . $page->post_name . ')'], is_array($pages) ? $pages : []);
    }

    /** Boom als platte lijst met diepte; niveau 0 is een groep (niet te kiezen, zoals in 7.x). @return list<array{id: int, name: string, level: int}> */
    private static function flatTree(mixed $tree, int $level = 0): array
    {
        $list = [];
        foreach (is_array($tree) ? $tree : [] as $node) {
            if (! is_array($node)) {
                continue;
            }
            $list[] = ['id' => (int) ($node['id'] ?? 0), 'name' => (string) ($node['name'] ?? ''), 'level' => $level];
            $list = array_merge($list, self::flatTree($node['children'] ?? [], $level + 1));
        }

        return $list;
    }

    /** @return list<array<string, mixed>> */
    private static function treeChildren(string $tree): array
    {
        $items = Plugin::get(ApiCache::class)->tryRemember('tree', 'tree', [$tree], []);

        return is_array($items[0]['children'] ?? null) ? array_values($items[0]['children']) : [];
    }

    /** @return list<array{id: mixed, label: string}> */
    private static function jobTexts(): array
    {
        $texts = Plugin::get(ApiCache::class)->tryRemember('form', 'getJobTextDescription', [], []);

        return array_values(array_map(static fn ($text): array => ['id' => $text['id'] ?? null, 'label' => (string) ($text['label'] ?? '')], array_filter(is_array($texts) ? $texts : [], 'is_array')));
    }

    /** @return list<array{id: int, fullname: string}> */
    private static function users(): array
    {
        $users = Plugin::api()->tryCall('licence', 'allUsers', [], []);
        $list = [];
        foreach (is_array($users) ? $users : [] as $user) {
            if (is_array($user) && ! empty($user['active'])) {
                $list[] = ['id' => (int) $user['id'], 'fullname' => (string) ($user['fullname'] ?? '')];
            }
        }

        return $list;
    }

    /** @return array<string, string> */
    private static function unserialized(string $option): array
    {
        $value = maybe_unserialize(get_option($option, []));

        return is_array($value) ? $value : [];
    }

    /** @return list<array{value: string, label: string, hint: string}> */
    private static function presets(): array
    {
        return [
            ['value' => 'native', 'label' => 'Native', 'hint' => __('Follows the font, colours and buttons of your WordPress theme.', 'wp-eazymatch')],
            ['value' => 'atelier', 'label' => 'Atelier', 'hint' => __('Warm dossier look with serif labels, independent of your theme.', 'wp-eazymatch')],
            ['value' => 'harbor', 'label' => 'Harbor', 'hint' => __('Clean and cool, with a clear focus on the active field.', 'wp-eazymatch')],
            ['value' => 'quartz', 'label' => 'Quartz', 'hint' => __('Light and spacious, with soft fields and an iris accent.', 'wp-eazymatch')],
            ['value' => 'signal', 'label' => 'Signal', 'hint' => __('Industrial, asphalt black with a signal orange accent.', 'wp-eazymatch')],
        ];
    }

    /** @return array{available: bool, active: bool, downloadUrl: string, setupUrl: string} */
    private static function theme(): array
    {
        return [
            'available' => is_dir(EMOL_DIR . '/theme/eazymatch-recruitment'),
            'active' => function_exists('emr_setup_pages'),
            'downloadUrl' => wp_nonce_url(admin_url('admin-post.php?action=emol_download_theme'), 'emol_download_theme'),
            'setupUrl' => admin_url('admin.php?page=emol-theme'),
        ];
    }

    /** @return array{forms: list<array<string, mixed>>, available: list<array<string, mixed>>, trees: array<string, list<array<string, mixed>>>} */
    private static function accountForms(): array
    {
        $manager = new AccountForms();
        $manager->ensureDefaults(); // zoals 7.x: zonder formulieren de standaardset
        $forms = [];
        foreach ($manager->ids() as $id) {
            $form = $manager->get($id);
            if ($form !== null) {
                $forms[] = ['id' => $id, 'label' => $form->getLabel(), 'fields' => $form->getFieldConfig()];
            }
        }
        $available = [];
        foreach (CandidateProfileForm::availableFields() as $id => $config) {
            $available[] = [
                'id' => $id,
                'label' => (string) $config['label'],
                'kind' => str_starts_with((string) $config['type'], 'tree_') ? 'tree' : (str_starts_with((string) $config['type'], 'grid_') ? 'grid' : 'field'),
                'columns' => CandidateProfileForm::gridColumns($id),
            ];
        }

        return ['forms' => $forms, 'available' => $available, 'trees' => Plugin::api()->isConfigured() ? self::treeRoots() : []];
    }

    /** Takken die een boomveld kan tonen (eerste niveau), per veld-id. @return array<string, list<array{value: int, label: string}>> */
    private static function treeRoots(): array
    {
        $cache = Plugin::get(ApiCache::class);
        $roots = static fn (mixed $nodes): array => array_values(array_map(static fn ($node): array => ['value' => (int) ($node['id'] ?? 0), 'label' => (string) ($node['name'] ?? '')], array_filter(is_array($nodes) ? $nodes : [], 'is_array')));
        $all = (array) $cache->tryRemember('tree', 'all', [], []);

        return [
            'competence' => $roots($cache->tryRemember('competence', 'tree', [], [])),
            'applicantphase' => $roots($all['Applicantphase'][0]['children'] ?? []),
            'applicantstatus' => $roots($all['Applicantstatus'][0]['children'] ?? []),
            'applicantvaluestatus' => $roots($all['Applicantvaluestatus'][0]['children'] ?? []),
        ];
    }
}
