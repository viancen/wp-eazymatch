<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Tests\Integration;

use EazyMatch\WordPress\Blocks\Blocks;
use EazyMatch\WordPress\Frontend\Shortcodes;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Tests\TestCase;

final class FrontendTest extends TestCase
{
    public function test_all_shortcode_views_and_blocks_are_registered(): void
    {
        self::assertTrue(shortcode_exists('eazymatch'));
        self::assertSame(['jobs', 'searchjobs', 'jobpage', 'job', 'apply', 'cv', 'react'], array_keys(Shortcodes::registry()));

        $blocks = array_filter(array_keys(\WP_Block_Type_Registry::get_instance()->get_all_registered()), static fn (string $n): bool => str_starts_with($n, 'eazymatch/'));
        self::assertCount(13, $blocks); // 12 weergaven + het paginablok
    }

    public function test_job_list_uses_the_published_jobs_and_escapes_them(): void
    {
        $this->responses['job.getPublished'] = [['id' => 6, 'name' => 'Wondverpleegkundige <script>', 'description' => 'Zorg', 'Company' => ['name' => 'Ziekenhuis']]];
        // Batch (tool.trunk): per aanvraag een leeg resultaat.
        $this->responses['tool.trunk'] = static fn (array $requests): array => array_fill(0, count($requests), []);

        $html = do_shortcode('[eazymatch view="jobs" limit="3"]');

        self::assertStringContainsString('Wondverpleegkundige &lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    public function test_unknown_view_renders_nothing(): void
    {
        self::assertSame('', do_shortcode('[eazymatch view="bestaat-niet"]'));
    }

    public function test_widget_block_renders_with_float_attributes(): void
    {
        $this->responses['job.getPublished'] = [];

        // De blokeditor stuurt getallen soms als float (3.0); dat mocht in 7.x niet voorkomen.
        $html = Plugin::get(Blocks::class)->render('latest-jobs', ['title' => 'Nieuw', 'limit' => 3.0]);

        self::assertIsString($html);
    }
}
