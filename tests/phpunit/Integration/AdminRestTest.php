<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Tests\Integration;

use EazyMatch\WordPress\Tests\TestCase;
use WP_REST_Request;

/** Het beheer schrijft de samengestelde instellingen in de opslagvorm van 7.x en is alleen voor beheerders. */
final class AdminRestTest extends TestCase
{
    private function request(string $method, string $path, array $body = []): \WP_REST_Response
    {
        $request = new WP_REST_Request($method, '/eazymatch/v1/admin/' . $path);
        $request->set_header('Content-Type', 'application/json');
        $request->set_body((string) wp_json_encode($body));

        return rest_get_server()->dispatch($request);
    }

    public function test_only_administrators(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));

        self::assertSame(403, $this->request('GET', 'data/job')->get_status());
        self::assertSame(403, $this->request('POST', 'secret', ['secret' => 'x'])->get_status());
    }

    public function test_job_settings_are_stored_like_7x(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

        $response = $this->request('POST', 'job', [
            'searchCompetence' => [['label' => 'Talen', 'competence_id' => '12'], ['label' => 'leeg', 'competence_id' => '']],
            'texts' => ['Functieomschrijving' => 'Wat ga je doen'],
            'textDisplay' => ['Functieomschrijving' => ['detail' => 1, 'list' => 0]],
            'descriptionDisplay' => ['detail' => 0, 'list' => 1],
            'filter' => ['status' => [3, '4'], 'competence' => []],
        ]);

        self::assertSame(200, $response->get_status());
        self::assertSame([['label' => 'Talen', 'competence_id' => '12']], get_option('emol_job_search_competence'));
        // 7.x: geserialiseerde tekst in de optie.
        self::assertSame(['Functieomschrijving' => 'Wat ga je doen'], unserialize(get_option('emol_job_texts')));
        self::assertSame(['detail' => 0, 'list' => 1], unserialize(get_option('emol_job_description_display')));
        self::assertSame('1', get_option('emol_job_search_desc'));
        self::assertSame([3, 4], get_option('emol_jobfilter_default')['status']);
    }

    public function test_secret_is_write_only(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

        $saved = $this->request('POST', 'secret', ['secret' => 'nieuw-geheim']);
        $data = $this->request('GET', 'data/global')->get_data();

        self::assertSame(['hasSecret' => true], $saved->get_data());
        self::assertSame('nieuw-geheim', get_option('emol_secret'));
        self::assertStringNotContainsString('nieuw-geheim', (string) wp_json_encode($data));
    }

    public function test_account_forms_round_trip(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

        $created = $this->request('POST', 'account-forms', ['label' => 'Mijn profiel', 'fields' => [
            ['id' => 'firstname', 'label' => 'Roepnaam', 'allowBlank' => false],
            ['id' => 'competence', 'treeroot_id' => 2],
            ['id' => 'schooling', 'columnConfig' => ['institute' => ['label' => 'School']]],
            ['id' => 'bestaat-niet'],
        ]])->get_data();

        $config = get_option('emol_forminstances' . $created['id']);
        self::assertSame([
            ['id' => 'firstname', 'label' => 'Roepnaam', 'allowBlank' => false],
            ['id' => 'competence', 'label' => '', 'treeroot_id' => 2],
            ['id' => 'schooling', 'label' => '', 'columnConfig' => ['institute' => ['label' => 'School']]],
        ], $config);

        $this->request('DELETE', 'account-forms/' . $created['id']);
        self::assertFalse(get_option('emol_forminstances' . $created['id']));
    }
}
