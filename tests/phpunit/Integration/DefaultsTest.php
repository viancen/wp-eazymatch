<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Tests\Integration;

use EazyMatch\WordPress\Accounts\AccountForms;
use EazyMatch\WordPress\Admin\Admin;
use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Settings\Defaults;
use EazyMatch\WordPress\Tests\TestCase;
use WP_REST_Request;

/** Fabrieksinstellingen, ongedaan maken en export/import. */
final class DefaultsTest extends TestCase
{
    private function request(string $method, string $path, array $body = []): \WP_REST_Response
    {
        $request = new WP_REST_Request($method, '/eazymatch/v1/admin/' . $path);
        $request->set_header('Content-Type', 'application/json');
        $request->set_body((string) wp_json_encode($body));

        return rest_get_server()->dispatch($request);
    }

    /** Bestaat de optie echt (geregistreerde instellingen geven anders hun standaardwaarde)? */
    private static function exists(string $option): bool
    {
        $missing = new \stdClass();

        return get_option($option, $missing) !== $missing;
    }

    public function test_every_configured_option_belongs_to_its_group(): void
    {
        $groups = Defaults::groups();
        foreach (Defaults::config() as $group => $values) {
            self::assertArrayHasKey($group, $groups, "Onbekende groep $group in config/defaults.php");
            self::assertTrue($groups[$group]['resettable'], "Groep $group is niet terug te zetten");
            foreach (array_keys($values) as $option) {
                self::assertContains($option, $groups[$group]['options'], "$option hoort niet bij groep $group");
            }
        }
    }

    public function test_fresh_install_gets_the_factory_settings(): void
    {
        foreach (['emol_db_version', 'emol_instance', 'emol_key', 'emol_service_url', 'emol_job_url', 'emol_frm_app_email', 'emol_frm_app_cv', 'emol_sharing_googlejobs'] as $option) {
            delete_option($option);
        }

        self::assertTrue(Defaults::installFresh());
        self::assertSame('yes_req', get_option('emol_frm_app_cv'));
        self::assertSame('yes', get_option('emol_frm_app_motivation'));
        self::assertSame('', get_option('emol_frm_app_ssn'));
        self::assertSame('1', get_option('emol_sharing_googlejobs'));
        self::assertSame('1', get_option('emol_sharing_sitemap'));
        self::assertSame('0', get_option('emol_sharing_indeed'));
        self::assertFalse(self::exists('emol_apply_process_directly'), 'Afwezig, zodat Core `false` krijgt zoals bij 7.x.');
        self::assertFalse(get_option(Defaults::SNAPSHOT_OPTION), 'Geen snapshot bij een verse installatie.');
    }

    public function test_existing_site_is_not_touched(): void
    {
        update_option('emol_frm_app_cv', '');

        self::assertFalse(Defaults::isFreshInstall());
        self::assertFalse(Defaults::installFresh());
        self::assertSame('', get_option('emol_frm_app_cv'));
    }

    public function test_reset_keeps_connection_texts_and_undo_restores(): void
    {
        update_option('emol_frm_app_cv', '');
        update_option('emol_frm_app_ssn', 'yes_req');
        update_option('emol_frm_app_competence', [['label' => 'Rijbewijs', 'competence_id' => '4', 'formelement' => 'selectbox', 'required' => 'yes']]);
        update_option('emol_apply_success', 'Bedankt!');
        update_option('emol_stylesheet', '.emol{color:red}');
        delete_option('emol_frm_app_motivation');

        self::assertNotNull(Defaults::reset(['apply', 'connection', 'content']));

        self::assertSame('yes_req', get_option('emol_frm_app_cv'));
        self::assertSame('', get_option('emol_frm_app_ssn'));
        self::assertSame([], get_option('emol_frm_app_competence'));
        self::assertSame('Bedankt!', get_option('emol_apply_success'), 'Eigen teksten blijven.');
        self::assertSame('.emol{color:red}', get_option('emol_stylesheet'));
        self::assertSame('test-key', get_option('emol_key'), 'De verbinding blijft.');
        self::assertSame(['apply'], Defaults::snapshot()['groups'], 'Alleen terug te zetten groepen.');

        self::assertTrue(Defaults::undo());
        self::assertSame('', get_option('emol_frm_app_cv'));
        self::assertSame('yes_req', get_option('emol_frm_app_ssn'));
        self::assertSame('4', get_option('emol_frm_app_competence')[0]['competence_id']);
        self::assertFalse(self::exists('emol_frm_app_motivation'), 'Wat er niet was, is weer weg.');
        self::assertNull(Defaults::snapshot());
        self::assertFalse(Defaults::undo());
    }

    public function test_nothing_to_reset_without_a_known_group(): void
    {
        self::assertNull(Defaults::reset(['content', 'bestaat-niet']));
        self::assertNull(Defaults::snapshot());
    }

    public function test_account_forms_reset_and_undo(): void
    {
        $forms = new AccountForms();
        foreach ($forms->optionNames() as $name) {
            delete_option($name);
        }
        $own = $forms->save(null, 'Alleen dit', [['id' => 'firstname']]);

        Defaults::reset([Defaults::ACCOUNT]);
        $labels = array_map(static fn (int $id): string => (string) $forms->get($id)?->getLabel(), $forms->ids());
        self::assertCount(6, $labels);
        self::assertNotContains('Alleen dit', $labels);

        Defaults::undo();
        self::assertSame([$own], $forms->ids());
        self::assertSame('Alleen dit', $forms->get($own)?->getLabel());
        self::assertFalse(self::exists('emol_forminstances' . ($own + 1)), 'De standaardformulieren zijn weer weg.');
    }

    public function test_filters_reset_publishes_everything(): void
    {
        (new JobFilter(status: [3], competence: [9]))->save();
        update_option('emol_filter_app_options', serialize(['5']));

        Defaults::reset(['filters']);

        self::assertSame([], JobFilter::default()->status);
        self::assertSame([], JobFilter::default()->competence);
        self::assertSame([], unserialize(get_option('emol_filter_app_options')));
    }

    public function test_export_and_import_round_trip_and_sanitize(): void
    {
        update_option('emol_frm_app_phone', 'yes');
        update_option('emol_job_texts', serialize(['Functieomschrijving' => 'Wat ga je doen']));
        update_option('emol_stylesheet', '.a{}');
        $export = Defaults::export();

        self::assertSame(Defaults::FORMAT, $export['format']);
        self::assertSame(['Functieomschrijving' => 'Wat ga je doen'], $export['groups']['detail']['emol_job_texts'], 'Leesbaar, niet geserialiseerd.');
        self::assertArrayNotHasKey('emol_key', $export['groups']['content']);
        self::assertStringNotContainsString('test-secret', (string) wp_json_encode($export));

        update_option('emol_frm_app_phone', '');
        update_option('emol_job_texts', serialize([]));
        $export['groups']['apply']['emol_frm_app_ssn'] = 'kwaadaardig';
        $export['groups']['apply']['emol_key'] = 'overgenomen';
        $export['groups']['content']['emol_stylesheet'] = '.a{}</style><script>x</script>';

        $result = Defaults::import($export, ['apply', 'detail', 'content']);

        self::assertIsArray($result);
        self::assertSame('import', $result['reason']);
        self::assertSame('yes', get_option('emol_frm_app_phone'));
        self::assertSame('', get_option('emol_frm_app_ssn'), 'Ongeldige waarde wordt leeg.');
        self::assertSame('test-key', get_option('emol_key'), 'Onbekende opties worden genegeerd.');
        self::assertSame(['Functieomschrijving' => 'Wat ga je doen'], unserialize(get_option('emol_job_texts')));
        self::assertStringNotContainsString('<script>', (string) get_option('emol_stylesheet'));

        Defaults::undo();
        self::assertSame('', get_option('emol_frm_app_phone'));
    }

    public function test_import_rejects_other_files(): void
    {
        self::assertWPError(Defaults::import(['format' => 'iets-anders', 'groups' => []], ['apply']));
        self::assertWPError(Defaults::import(['format' => Defaults::FORMAT, 'version' => 99, 'groups' => ['apply' => []]], ['apply']));
    }

    public function test_rest_endpoints_are_for_administrators(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));
        self::assertSame(403, $this->request('POST', 'defaults/reset', ['groups' => ['apply']])->get_status());
        self::assertSame(403, $this->request('GET', 'settings/export')->get_status());

        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        update_option('emol_frm_app_cv', '');
        $response = $this->request('POST', 'defaults/reset', ['groups' => ['apply']]);
        self::assertSame(200, $response->get_status());
        self::assertSame(['apply'], $response->get_data()['snapshot']['groups']);
        self::assertSame('yes_req', get_option('emol_frm_app_cv'));

        self::assertSame(200, $this->request('POST', 'defaults/undo')->get_status());
        self::assertSame('', get_option('emol_frm_app_cv'));
        self::assertSame(404, $this->request('POST', 'defaults/undo')->get_status());
        self::assertSame(400, $this->request('POST', 'defaults/reset', ['groups' => []])->get_status());
    }

    public function test_job_tabs_save_only_their_own_part(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        update_option('emol_job_search_competence', [['label' => 'Talen', 'competence_id' => '12']]);

        $this->request('POST', 'job', ['filter' => ['status' => [7], 'competence' => []]]);

        self::assertSame([['label' => 'Talen', 'competence_id' => '12']], get_option('emol_job_search_competence'), 'Het filtertabblad laat de zoekkenmerken staan.');
        self::assertSame([7], JobFilter::default()->status);
    }

    public function test_admin_urls(): void
    {
        self::assertStringContainsString('page=emol-jobs&tab=detail', Admin::url('jobs', 'detail'));
        self::assertStringContainsString('page=emol-admin', Admin::url());
    }
}
