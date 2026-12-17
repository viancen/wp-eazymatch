<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Admin;

use EazyMatch\WordPress\Accounts\AccountForms;
use EazyMatch\WordPress\Accounts\CandidateProfileForm;
use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Core\CompanyProfile;
use EazyMatch\WordPress\Core\CoreLogo;
use EazyMatch\WordPress\Frontend\Shortcodes;
use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Jobs\JobTexts;
use EazyMatch\WordPress\Pages\Pages;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Seo\Sharing;
use EazyMatch\WordPress\Settings\Defaults;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\Settings\Sanitize;
use EazyMatch\WordPress\Theme\ThemeInstaller;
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
    public const CONNECTED_OPTION = 'emol_connection_ok';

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

        // Publiek: foto van de manager van een gepubliceerde vacature (contactblok), met HTTP-cache.
        register_rest_route(self::NAMESPACE, '/manager-photo/(?P<job>\d+)', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$this, 'managerPhoto'],
            'permission_callback' => '__return_true',
        ]);

        $route('data/(?P<screen>[a-z-]+)', WP_REST_Server::READABLE, [$this, 'data']);
        $route('job', WP_REST_Server::CREATABLE, [$this, 'saveJob']);
        $route('managers', WP_REST_Server::CREATABLE, [$this, 'saveManagers']);
        $route('cv', WP_REST_Server::CREATABLE, [$this, 'saveCv']);
        $route('forms', WP_REST_Server::CREATABLE, [$this, 'saveForms']);
        $route('secret', WP_REST_Server::CREATABLE, [$this, 'secret']);
        $route('connection', WP_REST_Server::CREATABLE, [$this, 'connection']);
        $route('cache', WP_REST_Server::DELETABLE, [$this, 'flushCache']);
        $route('theme/install', WP_REST_Server::CREATABLE, [$this, 'installTheme']);
        $route('theme/activate', WP_REST_Server::CREATABLE, [$this, 'activateTheme']);
        $route('theme/logo', WP_REST_Server::CREATABLE, [$this, 'importLogo']);
        $route('pages/create', WP_REST_Server::CREATABLE, [$this, 'createPages']);
        $route('pages/assign', WP_REST_Server::CREATABLE, [$this, 'assignPage']);
        $route('account-forms', WP_REST_Server::CREATABLE, [$this, 'saveAccountForm']);
        $route('account-forms/(?P<id>\d+)', WP_REST_Server::EDITABLE, [$this, 'saveAccountForm']);
        $route('account-forms/(?P<id>\d+)', WP_REST_Server::DELETABLE, [$this, 'deleteAccountForm']);
        $route('defaults/reset', WP_REST_Server::CREATABLE, [$this, 'resetDefaults']);
        $route('defaults/undo', WP_REST_Server::CREATABLE, [$this, 'undoDefaults']);
        $route('settings/export', WP_REST_Server::READABLE, [$this, 'exportSettings']);
        $route('settings/import', WP_REST_Server::CREATABLE, [$this, 'importSettings']);
    }

    public function data(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $screen = (string) $request['screen'];
        $core = self::connected();
        $data = [
            'connected' => $core,
            'instance' => Options::string('emol_instance'),
        ];

        return new WP_REST_Response($data + match ($screen) {
            'status' => [
                'configured' => Plugin::api()->isConfigured(),
                'pagesComplete' => self::pagesData()['complete'],
                'theme' => self::theme(),
            ],
            'global' => [
                'companies' => $core ? self::companies() : [],
                'address' => $core ? Plugin::get(CompanyProfile::class)->address() : null,
                'hasSecret' => Options::string('emol_secret') !== '',
                'version' => EMOL_VERSION,
                'presets' => self::presets(),
                'connection' => Plugin::api()->isConfigured() ? ['ok' => $core, 'message' => $core ? __('Connected to EazyMatch.', 'wp-eazymatch') : __('No connection yet. Check the details and test the connection.', 'wp-eazymatch')] : null,
                'theme' => self::theme(),
            ],
            'job' => [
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
                'users' => $core ? self::managers() : [],
                'settings' => (object) Options::array('emol_manager_settings'),
            ],
            'cv' => [
                'inUse' => Pages::id('candidates') > 0,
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
            'maintenance' => self::maintenance(),
            'overview' => [
                'configured' => Plugin::api()->isConfigured(),
                'pages' => self::pagesData(),
                'theme' => self::theme(),
                'settings' => [
                    'applyFields' => count(array_filter(array_diff(Settings::APPLY_FIELDS, ['emol_frm_app_email']), static fn (string $o): bool => Options::string($o) !== '')),
                    'privacy' => Options::string('emol_frm_avg') !== '',
                    'googleJobs' => Options::bool('emol_sharing_googlejobs'),
                    'feeds' => count(array_filter(Sharing::FEEDS, static fn (string $o): bool => Options::bool($o))),
                ],
            ],
            'avg' => ['contact' => $core ? self::coreContact() : null],
            'appearance' => ['theme' => self::theme(), 'defaultColor' => '#1f5eff', 'presets' => self::presets()],
            'pages', 'setup' => self::pagesData(),
            default => [],
        });
    }

    /**
     * Vacature-instellingen. Elk deel is optioneel, zodat de tabbladen (Overzicht & zoeken, Vacaturepagina,
     * Filter) alleen hun eigen deel opslaan.
     */
    public function saveJob(WP_REST_Request $request): WP_REST_Response
    {
        if ($request->has_param('searchCompetence')) {
            update_option('emol_job_search_competence', Sanitize::searchCompetence($request->get_param('searchCompetence')));
        }

        // Zoals 7.x: deze drie als geserialiseerde tekst; emol_job_search_desc volgt de lijstweergave.
        if ($request->has_param('texts')) {
            update_option('emol_job_texts', serialize(Sanitize::textAliases($request->get_param('texts')))); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
        }
        if ($request->has_param('textDisplay')) {
            update_option(JobTexts::OPTION, serialize(Sanitize::textDisplay($request->get_param('textDisplay')))); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
        }
        if ($request->has_param('descriptionDisplay')) {
            $description = Sanitize::flags($request->get_param('descriptionDisplay'));
            update_option(JobTexts::DESC_OPTION, serialize($description)); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
            update_option('emol_job_search_desc', $description['list'] ? '1' : '0');
        }

        if ($request->has_param('filter')) {
            $filter = (array) $request->get_param('filter');
            $current = JobFilter::default();
            $current->status = JobFilter::ids($filter['status'] ?? []);
            $current->competence = JobFilter::ids($filter['competence'] ?? []);
            $current->save();
        }

        Plugin::get(ApiCache::class)->flush();

        return new WP_REST_Response(['saved' => true]);
    }

    /** Fabrieksinstellingen voor de gekozen groepen (met snapshot vooraf). */
    public function resetDefaults(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $groups = array_map('strval', (array) $request->get_param('groups'));
        if (Defaults::reset($groups) === null) {
            return new WP_Error('eazymatch_reset', __('Choose at least one part to reset.', 'wp-eazymatch'), ['status' => 400]);
        }

        return new WP_REST_Response(self::maintenance());
    }

    public function undoDefaults(): WP_REST_Response|WP_Error
    {
        if (! Defaults::undo()) {
            return new WP_Error('eazymatch_undo', __('There is nothing to undo.', 'wp-eazymatch'), ['status' => 404]);
        }

        return new WP_REST_Response(self::maintenance());
    }

    public function exportSettings(): WP_REST_Response
    {
        return new WP_REST_Response(Defaults::export());
    }

    public function importSettings(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = Defaults::import($request->get_param('data'), array_map('strval', (array) $request->get_param('groups')));
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(self::maintenance());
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
        update_option('emol_filter_app_options', serialize(Sanitize::idStrings($request->get_param('filter')))); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- opslagvorm van 7.x
        Plugin::get(ApiCache::class)->flush();

        return new WP_REST_Response(['saved' => true]);
    }

    public function saveForms(WP_REST_Request $request): WP_REST_Response
    {
        update_option('emol_frm_app_competence', Sanitize::applyCompetences($request->get_param('applyCompetences')));

        return new WP_REST_Response(['saved' => true]);
    }

    public function installTheme(): WP_REST_Response|WP_Error
    {
        $result = Plugin::get(ThemeInstaller::class)->install();

        return is_wp_error($result) ? $result : new WP_REST_Response(['theme' => self::theme()]);
    }

    public function activateTheme(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = Plugin::get(ThemeInstaller::class)->activate((bool) $request->get_param('frontPage'));

        return is_wp_error($result) ? $result : new WP_REST_Response(['done' => $result, 'theme' => self::theme()]);
    }

    /** Het logo uit EazyMatch (opnieuw) ophalen en als themalogo gebruiken. */
    public function importLogo(): WP_REST_Response|WP_Error
    {
        $id = Plugin::get(CoreLogo::class)->import(true);
        if ($id <= 0) {
            return new WP_Error('eazymatch_logo', __('EazyMatch has no logo for this company.', 'wp-eazymatch'), ['status' => 404]);
        }
        update_option('emol_theme_logo_id', $id);

        return new WP_REST_Response(['logoId' => $id, 'theme' => self::theme()]);
    }

    /** Stuurt de foto als afbeelding (geen JSON) en stopt; 404 zonder foto. */
    public function managerPhoto(WP_REST_Request $request): WP_REST_Response
    {
        $jobId = (int) $request['job'];
        $key = 'emol_mphoto_' . $jobId;
        $photo = get_transient($key);
        if ($photo === false) {
            $result = Plugin::api()->tryCall('job', 'getManagerPicturePublished', [$jobId]);
            $photo = is_array($result) ? ['type' => (string) ($result['type'] ?? ''), 'content' => (string) ($result['content'] ?? '')] : [];
            set_transient($key, $photo, 12 * HOUR_IN_SECONDS);
        }
        $bytes = is_array($photo) ? base64_decode((string) ($photo['content'] ?? ''), true) : false;
        $type = is_array($photo) ? (string) ($photo['type'] ?? '') : '';
        if ($bytes === false || $bytes === '' || ! in_array($type, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
            return new WP_REST_Response(null, 404);
        }
        header('Content-Type: ' . $type);
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- afbeelding, type gecontroleerd
        exit;
    }

    /** Maak de ontbrekende EazyMatch-pagina's aan (alle, of de meegegeven functies). */
    public function createPages(WP_REST_Request $request): WP_REST_Response
    {
        $functions = $request->get_param('functions');
        $functions = is_array($functions) ? array_values(array_intersect(array_map('strval', $functions), array_keys(Pages::definitions()))) : null;
        $created = Pages::createMissing($functions);

        return new WP_REST_Response(['created' => array_keys($created)] + self::pagesData());
    }

    /** Koppel een functie aan een bestaande pagina (0 = loskoppelen); zet het blok erin als het ontbreekt. */
    public function assignPage(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $function = (string) $request->get_param('function');
        $pageId = (int) $request->get_param('pageId');
        if (! isset(Pages::definitions()[$function])) {
            return new WP_Error('eazymatch_function', __('Unknown function.', 'wp-eazymatch'), ['status' => 400]);
        }
        $blockAdded = false;
        if ($pageId > 0) {
            $page = get_post($pageId);
            if (! $page instanceof \WP_Post || $page->post_type !== 'page') {
                return new WP_Error('eazymatch_page', __('This page does not exist.', 'wp-eazymatch'), ['status' => 400]);
            }
            foreach (array_keys(Pages::definitions()) as $other) {
                if ($other !== $function && Pages::id($other) === $pageId) {
                    return new WP_Error('eazymatch_page', __('This page is already used for another function.', 'wp-eazymatch'), ['status' => 400]);
                }
            }
            $blockAdded = Pages::ensureBlock($function, $page);
            if ($page->post_status !== 'publish' && $page->post_status !== 'private') {
                wp_update_post(['ID' => $pageId, 'post_status' => 'publish']);
            }
        }
        Pages::set($function, $pageId);

        return new WP_REST_Response(['blockAdded' => $blockAdded] + self::pagesData());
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
        $fields = AccountForms::sanitizeFields($request->get_param('fields'));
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

    /** @return array<string, mixed> */
    private static function pagesData(): array
    {
        $functions = [];
        $labels = Pages::labels();
        foreach (Pages::definitions() as $function => $definition) {
            $id = Pages::id($function);
            $page = $id > 0 ? get_post($id) : null;
            $legacy = $definition['virtualOption'] !== null ? Options::slug($definition['virtualOption']) : '';
            $functions[] = [
                'key' => $function,
                'title' => $labels[$function]['title'],
                'description' => $labels[$function]['description'],
                'pageId' => $id,
                'pageTitle' => $page instanceof \WP_Post ? $page->post_title : '',
                'url' => $id > 0 ? (string) get_permalink($id) : '',
                'editUrl' => $id > 0 ? (string) get_edit_post_link($id, 'raw') : '',
                'hasContent' => $page instanceof \WP_Post ? (Pages::hasEazyMatchContent($page) || $definition['route'] === null) : false,
                'slug' => Pages::preferredSlug($function),
                'legacy' => $legacy !== '' ? Urls::home($legacy) : '',
            ];
        }
        $pages = get_pages(['sort_column' => 'post_title', 'post_status' => 'publish,private,draft']);

        return [
            'functions' => $functions,
            'pageOptions' => array_map(static fn (\WP_Post $page): array => ['value' => $page->ID, 'label' => ($page->post_title !== '' ? $page->post_title : __('(no title)', 'wp-eazymatch')) . ' — /' . get_page_uri($page)], is_array($pages) ? $pages : []),
            'logoutOptions' => array_merge([['value' => '', 'label' => __('Home page', 'wp-eazymatch')]], array_map(static fn (\WP_Post $page): array => ['value' => get_page_uri($page), 'label' => $page->post_title . ' — /' . get_page_uri($page)], is_array($pages) ? $pages : [])),
            'complete' => array_reduce($functions, static fn (bool $carry, array $f): bool => $carry && $f['pageId'] > 0, true),
        ];
    }

    /**
     * Test de verbinding met een echte aanvraag (een sessiesleutel alleen bewijst niet dat het geheim klopt)
     * en onthoudt het resultaat: zonder werkende verbinding staan de andere schermen op slot.
     *
     * @return array{ok: bool, message: string}
     */
    public static function testConnection(bool $fresh): array
    {
        if (! Plugin::api()->isConfigured()) {
            delete_option(self::CONNECTED_OPTION);

            return ['ok' => false, 'message' => __('Fill in the API address, instance name, key and secret.', 'wp-eazymatch')];
        }
        if ($fresh) {
            Plugin::api()->resetSiteKey();
        }
        try {
            Plugin::api()->call('job', 'getPublished', [1]);
            update_option(self::CONNECTED_OPTION, time(), true);

            return ['ok' => true, 'message' => __('Connected to EazyMatch.', 'wp-eazymatch')];
        } catch (ApiException $e) {
            delete_option(self::CONNECTED_OPTION);

            return ['ok' => false, 'message' => sprintf(/* translators: %s: error from EazyMatch */ __('No connection: %s', 'wp-eazymatch'), $e->getMessage())];
        }
    }

    /** Werkt de verbinding (laatst getest)? Een site van 7.x met ingevulde gegevens wordt één keer getest. */
    public static function connected(): bool
    {
        if (! Plugin::api()->isConfigured()) {
            return false;
        }
        if (get_option(self::CONNECTED_OPTION)) {
            return true;
        }
        if (get_transient('emol_connection_tried')) {
            return false;
        }
        set_transient('emol_connection_tried', 1, 5 * MINUTE_IN_SECONDS);

        return self::testConnection(false)['ok'];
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

    /** Bedrijven (vestigingen) uit EazyMatch voor de keuze op het scherm Verbinding. @return list<array<string, mixed>> */
    private static function companies(): array
    {
        return array_map(static fn (array $company): array => [
            'id' => (int) ($company['id'] ?? 0),
            'name' => (string) ($company['name'] ?? ''),
            'main' => ! empty($company['main']),
            'email' => (string) ($company['email'] ?? ''),
            'phone' => (string) ($company['phone'] ?? ''),
            'address' => is_array($company['address'] ?? null) ? $company['address'] : [],
        ], Plugin::get(CompanyProfile::class)->companies());
    }

    /** De standaard-verantwoordelijke uit EazyMatch (voor de privacyverklaring). @return array{name: string, email: string, phone: string} */
    private static function coreContact(): array
    {
        $profile = Plugin::get(CompanyProfile::class);

        return ['name' => $profile->name(), 'email' => $profile->email(), 'phone' => $profile->phone()];
    }

    /**
     * Managers van de gepubliceerde vacatures, met hun gegevens uit EazyMatch (naam, e-mail, telefoon, foto).
     * Medewerkers zonder gepubliceerde vacature staan er ook in (uit de gebruikerslijst), zonder Core-gegevens.
     *
     * @return list<array<string, mixed>>
     */
    private static function managers(): array
    {
        $cache = Plugin::get(ApiCache::class);
        $jobs = $cache->tryRemember('job', 'getPublished', [0], []);
        $byManager = [];
        foreach (is_array($jobs) ? $jobs : [] as $job) {
            $manager = (int) ($job['manager_id'] ?? 0);
            if ($manager > 0 && ! isset($byManager[$manager])) {
                $byManager[$manager] = (int) ($job['id'] ?? 0);
            }
        }
        $list = [];
        foreach ($byManager as $personId => $jobId) {
            $contact = $cache->tryRemember('job', 'getManagerContactPublished', [$jobId], null, HOUR_IN_SECONDS);
            $contact = is_array($contact) ? $contact : [];
            $list[$personId] = [
                'id' => $personId,
                'fullname' => (string) ($contact['name'] ?? ''),
                'core' => ['name' => (string) ($contact['name'] ?? ''), 'email' => (string) ($contact['email'] ?? ''), 'phone' => (string) ($contact['phone'] ?? ''), 'photo' => ! empty($contact['hasPicture']) ? rest_url('eazymatch/v1/manager-photo/' . $jobId) : ''],
                'jobs' => count(array_filter(is_array($jobs) ? $jobs : [], static fn ($job): bool => (int) ($job['manager_id'] ?? 0) === $personId)),
            ];
        }
        foreach (self::users() as $user) {
            if (! isset($list[$user['id']])) {
                $list[$user['id']] = $user + ['core' => null, 'jobs' => 0];
            } elseif ($list[$user['id']]['fullname'] === '') {
                $list[$user['id']]['fullname'] = $user['fullname'];
            }
        }
        usort($list, static fn (array $a, array $b): int => [$b['jobs'] > 0, $a['fullname']] <=> [$a['jobs'] > 0, $b['fullname']]);

        return $list;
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
        $status = Plugin::get(ThemeInstaller::class)->status();

        return $status + [
            'downloadUrl' => wp_nonce_url(admin_url('admin-post.php?action=emol_download_theme'), 'emol_download_theme'),
            'customizeUrl' => admin_url('customize.php'),
            'forceUpdateUrl' => wp_nonce_url(admin_url('admin-post.php?action=emol_theme_force_update'), 'emol_theme_force_update'),
            'hasLogo' => (int) get_option('emol_theme_logo_id') > 0,
            'coreLogo' => (bool) (Plugin::get(CompanyProfile::class)->company()['hasLogo'] ?? false),
        ];
    }

    /** Onderhoud: de groepen van de fabrieksinstellingen en de laatste snapshot. @return array<string, mixed> */
    private static function maintenance(): array
    {
        $groups = [];
        foreach (Defaults::groups() as $key => $group) {
            $groups[] = ['key' => $key] + array_diff_key($group, ['options' => true]);
        }

        return ['groups' => $groups, 'snapshot' => Defaults::snapshot()];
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
