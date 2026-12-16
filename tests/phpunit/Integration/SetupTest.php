<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Tests\Integration;

use EazyMatch\WordPress\Admin\RestController;
use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Core\CompanyProfile;
use EazyMatch\WordPress\Jobs\JobPresenter;
use EazyMatch\WordPress\Pages\Pages;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Tests\TestCase;
use EazyMatch\WordPress\Theme\ThemeInstaller;
use WP_REST_Request;

/** Installatie: verbinding als voorwaarde, echte pagina's, Core-gegevens en het meegeleverde thema. */
final class SetupTest extends TestCase
{
    public function set_up(): void
    {
        parent::set_up();
        $this->set_permalink_structure('/%postname%/');
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
    }

    private function request(string $method, string $path, array $body = []): \WP_REST_Response
    {
        $request = new WP_REST_Request($method, '/eazymatch/v1/admin/' . $path);
        $request->set_header('Content-Type', 'application/json');
        $request->set_body((string) wp_json_encode($body));

        return rest_get_server()->dispatch($request);
    }

    public function test_connection_flag_is_only_set_after_a_real_call(): void
    {
        $this->responses['job.getPublished'] = [];
        $result = RestController::testConnection(true);
        self::assertTrue($result['ok']);
        self::assertNotFalse(get_option(RestController::CONNECTED_OPTION));

        // Andere gegevens: vlag weg tot er opnieuw getest is.
        update_option('emol_key', 'andere-key');
        self::assertFalse(get_option(RestController::CONNECTED_OPTION));

        delete_option('emol_instance');
        self::assertFalse(RestController::testConnection(true)['ok']);
        self::assertFalse(get_option(RestController::CONNECTED_OPTION));
    }

    public function test_create_missing_pages_uses_old_virtual_slugs_and_the_page_block(): void
    {
        update_option('emol_job_url', 'vacature-detail');
        $created = Pages::createMissing(['job', 'jobs']);

        self::assertSame(['jobs', 'job'], array_keys($created));
        $job = get_post($created['job']);
        self::assertSame('vacature-detail', $job->post_name);
        self::assertStringContainsString('<!-- wp:eazymatch/page {"function":"job"}', $job->post_content);
        self::assertSame('job', get_post_meta($job->ID, '_eazymatch_function', true));
        self::assertSame($created['job'], Pages::id('job'));

        // Tweede keer: niets dubbel.
        self::assertSame([], Pages::createMissing(['job', 'jobs']));
    }

    public function test_existing_page_with_the_slug_is_linked_instead_of_duplicated(): void
    {
        $existing = self::factory()->post->create(['post_type' => 'page', 'post_name' => 'mijn-account', 'post_title' => 'Account', 'post_content' => 'Welkom']);
        $created = Pages::createMissing(['account']);

        self::assertSame(['account' => $existing], $created);
        self::assertStringContainsString('wp:eazymatch/page', get_post($existing)->post_content);
        self::assertStringContainsString('Welkom', get_post($existing)->post_content);
    }

    public function test_urls_follow_the_pages(): void
    {
        Pages::createMissing(['job', 'apply', 'jobs', 'account']);

        self::assertSame('/%postname%/', get_option('permalink_structure'));
        self::assertSame(home_url('/vacature/verpleegkundige-6/'), Urls::job(['id' => 6, 'name' => 'Verpleegkundige']));
        self::assertSame(home_url('/solliciteren/verpleegkundige-6/'), Urls::apply(['id' => 6, 'name' => 'Verpleegkundige']));
        self::assertSame(home_url('/vacatures/'), Urls::jobSearch('all'));
        self::assertStringStartsWith(home_url('/mijn-account/'), Urls::account('edit'));
    }

    public function test_assign_refuses_a_page_used_by_another_function(): void
    {
        $created = Pages::createMissing(['jobs']);

        $response = $this->request('POST', 'pages/assign', ['function' => 'job', 'pageId' => $created['jobs']]);
        self::assertSame(400, $response->get_status());

        $free = self::factory()->post->create(['post_type' => 'page', 'post_status' => 'draft', 'post_content' => '']);
        $response = $this->request('POST', 'pages/assign', ['function' => 'job', 'pageId' => $free]);
        self::assertSame(200, $response->get_status());
        self::assertTrue($response->get_data()['blockAdded']);
        self::assertSame('publish', get_post_status($free));
        self::assertSame($free, Pages::id('job'));
    }

    public function test_company_profile_prefers_wordpress_overrides_per_field(): void
    {
        $this->responses['licence.websiteProfile'] = [
            ['id' => 1, 'name' => 'Holding', 'main' => false, 'email' => 'h@example.test', 'phone' => '1', 'address' => ['city' => 'Amsterdam'], 'hasLogo' => false],
            ['id' => 2, 'name' => 'Bureau', 'main' => true, 'email' => 'info@example.test', 'phone' => '030', 'address' => ['street' => 'Oudegracht', 'housenumber' => '100', 'zipcode' => '3511AB', 'city' => 'Utrecht', 'country' => 'NL'], 'hasLogo' => true],
        ];
        $profile = new CompanyProfile(Plugin::get(ApiCache::class)); // vers: de container onthoudt per aanvraag

        self::assertSame('Bureau', $profile->name());
        update_option('emol_base_city', 'Zeist');
        $address = $profile->address();
        self::assertSame('Zeist', $address['city']);
        self::assertSame('3511AB', $address['zipcode']);

        update_option('emol_frm_avg_email', 'privacy@example.test');
        self::assertSame('privacy@example.test', $profile->privacyContact()['email']);
        self::assertSame('030', $profile->privacyContact()['phone']);
    }

    public function test_company_profile_is_empty_on_an_old_core(): void
    {
        $this->responses['licence.websiteProfile'] = ['__error' => 'Method websiteProfile does not exist'];
        update_option('emol_base_city', 'Zeist');

        self::assertSame('Zeist', (new CompanyProfile(Plugin::get(ApiCache::class)))->address()['city']);
    }

    public function test_manager_comes_from_core_with_wordpress_overrides(): void
    {
        $this->responses['job.getManagerContactPublished'] = ['person_id' => 38, 'name' => 'Sanne', 'email' => 'sanne@example.test', 'phone' => '06', 'hasPicture' => true];
        update_option('emol_manager_settings', [38 => ['phone' => '030-999']]);
        update_option('emol_view_manager_contact', '1');

        $manager = (new \ReflectionMethod(JobPresenter::class, 'manager'))->invoke(null, ['id' => 6, 'manager_id' => 38]);

        self::assertSame('Sanne', $manager['name']);
        self::assertSame('030-999', $manager['phone']);
        self::assertSame('sanne@example.test', $manager['email']);
        self::assertStringContainsString('manager-photo/6', $manager['photo']);
    }

    public function test_theme_modification_is_detected_from_the_manifest(): void
    {
        $installer = Plugin::get(ThemeInstaller::class);
        if (! $installer->status()['available']) {
            self::markTestSkipped('Geen meegeleverd thema.');
        }
        $dir = get_theme_root() . '/' . ThemeInstaller::SLUG;
        if (is_link($dir)) {
            self::markTestSkipped('Thema is een symlink in deze omgeving.');
        }
        self::assertTrue($installer->install());
        self::assertFalse($installer->modified());

        file_put_contents($dir . '/style.css', "\n/* eigen */", FILE_APPEND);
        self::assertTrue($installer->modified());

        $installer->install(); // terug naar de meegeleverde bestanden
        self::assertFalse($installer->modified());
    }
}
