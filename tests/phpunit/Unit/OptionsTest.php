<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Tests\Unit;

use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Settings\Options;
use WP_UnitTestCase;

/** Instellingen van een 7.x-site moeten ongewijzigd blijven werken. */
final class OptionsTest extends WP_UnitTestCase
{
    public function test_reads_serialized_strings_from_7x(): void
    {
        // 7.x: update_option('emol_manager_settings', serialize($value)).
        update_option('emol_manager_settings', serialize([7 => ['id' => '7', 'displayname' => 'Anna']]));

        self::assertSame('Anna', Options::array('emol_manager_settings')[7]['displayname']);
    }

    public function test_booleans_like_7x(): void
    {
        foreach (['1', 1, 'on', 'yes'] as $on) {
            update_option('emol_job_search_logo', $on);
            self::assertTrue(Options::bool('emol_job_search_logo'));
        }
        update_option('emol_job_search_logo', '0');
        self::assertFalse(Options::bool('emol_job_search_logo'));
    }

    public function test_job_filter_reads_the_old_object_and_saves_an_array(): void
    {
        update_option(JobFilter::OPTION, ['status' => ['3', 'x', 5], 'competence' => [9]]);
        $filter = JobFilter::default();

        self::assertSame([3, 5], $filter->status);
        self::assertSame([9], $filter->competence);

        $filter->save();
        self::assertIsArray(get_option(JobFilter::OPTION));
    }

    public function test_registered_settings_are_in_the_rest_api(): void
    {
        $settings = get_registered_settings();

        self::assertArrayHasKey('emol_job_url', $settings);
        self::assertArrayNotHasKey('emol_secret', array_filter($settings, static fn ($s) => ! empty($s['show_in_rest'])), 'Het secret mag nooit via REST zichtbaar zijn.');
        self::assertSame('1', sanitize_option('emol_cv_secure', 'on'));
        self::assertSame('yes_req', sanitize_option('emol_frm_app_email', 'yes_req'));
        self::assertSame('', sanitize_option('emol_frm_app_email', 'iets-anders'));
    }
}
