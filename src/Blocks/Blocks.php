<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Blocks;

use EazyMatch\WordPress\Frontend\Shortcodes;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Widgets\CandidatesByTypeWidget;
use EazyMatch\WordPress\Widgets\JobsByTypeWidget;
use EazyMatch\WordPress\Widgets\LatestJobsWidget;
use EazyMatch\WordPress\Widgets\LoginWidget;
use EazyMatch\WordPress\Widgets\TagsWidget;
use EazyMatch\WordPress\Widgets\Widget;
use WP_Block;

/**
 * Blokken voor de blokeditor en de site-editor. Elk blok staat in `blocks/<naam>/block.json` en wordt aan
 * de serverkant getekend met dezelfde code als de shortcode of de klassieke widget, zodat de uitkomst
 * overal gelijk is.
 */
final class Blocks
{
    /** Blok => shortcode-view (met de vertaling van blokattributen naar shortcode-attributen). */
    private const VIEWS = [
        'jobs' => 'jobs',
        'job-search' => 'searchjobs',
        'job-results' => 'jobpage',
        'job-detail' => 'job',
        'apply-form' => 'apply',
        'candidates' => 'cv',
        'company-form' => 'react',
    ];

    /** Blok => widget (attributen in camelCase, widgetvelden zoals in 7.x). */
    private const WIDGETS = [
        'login' => LoginWidget::class,
        'tags' => TagsWidget::class,
        'latest-jobs' => LatestJobsWidget::class,
        'jobs-by-type' => JobsByTypeWidget::class,
        'candidates-by-type' => CandidatesByTypeWidget::class,
    ];

    public function register(): void
    {
        add_action('init', [$this, 'registerBlocks']);
        add_filter('block_categories_all', [$this, 'category']);
        add_action('enqueue_block_editor_assets', [$this, 'editorData']);
    }

    public function registerBlocks(): void
    {
        $asset = is_readable(EMOL_DIR . '/build/blocks.asset.php') ? require EMOL_DIR . '/build/blocks.asset.php' : ['dependencies' => [], 'version' => EMOL_VERSION];
        wp_register_script('eazymatch-blocks', plugins_url('build/blocks.js', EMOL_FILE), $asset['dependencies'], $asset['version'], true);
        wp_set_script_translations('eazymatch-blocks', 'wp-eazymatch', EMOL_DIR . '/languages');

        foreach (array_merge(array_keys(self::VIEWS), array_keys(self::WIDGETS)) as $name) {
            register_block_type(EMOL_DIR . '/blocks/' . $name, [
                'render_callback' => fn (array $attributes, string $content, WP_Block $block): string => $this->render($name, $attributes),
            ]);
        }
    }

    /** @param list<array<string, mixed>> $categories @return list<array<string, mixed>> */
    public function category(array $categories): array
    {
        array_unshift($categories, ['slug' => 'eazymatch', 'title' => 'EazyMatch', 'icon' => null]);

        return $categories;
    }

    /** Keuzelijsten voor de blokinstellingen (kenmerken uit Core, een uur gecachet). */
    public function editorData(): void
    {
        if (! Plugin::api()->isConfigured()) {
            return;
        }
        wp_add_inline_script('eazymatch-blocks', 'window.eazymatchBlocks = ' . wp_json_encode([
            'jobCharacteristics' => self::options(JobsByTypeWidget::characteristics('Jobvaluestatus')),
            'candidateCharacteristics' => self::options(JobsByTypeWidget::characteristics('Applicantvaluestatus')),
        ]) . ';', 'before');
    }

    /** @param array<string, mixed> $attributes */
    public function render(string $name, array $attributes): string
    {
        if (isset(self::VIEWS[$name])) {
            $html = Plugin::get(Shortcodes::class)->render(['view' => self::VIEWS[$name]] + self::shortcodeAttributes($name, $attributes));
        } else {
            $class = self::WIDGETS[$name];
            /** @var Widget $widget */
            $widget = new $class();
            $html = $widget->renderBlock(self::widgetInstance($attributes));
        }

        return $html === '' ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
    }

    /** @param array<string, mixed> $attributes @return array<string, string> */
    private static function shortcodeAttributes(string $name, array $attributes): array
    {
        $atts = [];
        if (! empty($attributes['limit'])) {
            $atts['limit'] = (string) (int) $attributes['limit'];
        }
        if (! empty($attributes['competences'])) {
            $atts['competences'] = (string) $attributes['competences'];
        }
        if (! empty($attributes['jobTeaserText'])) {
            $atts['job-teaser-text'] = (string) $attributes['jobTeaserText'];
        }
        if (! empty($attributes['applicantId'])) {
            $atts['applicant_id'] = (string) (int) $attributes['applicantId'];
        }
        if ($name === 'job-search') {
            $pairs = [];
            foreach (['title', 'button', 'reset'] as $key) {
                $value = str_replace(['|', '='], ' ', trim((string) ($attributes[$key] ?? '')));
                if ($value !== '') {
                    $pairs[] = $key . '=' . $value;
                }
            }
            $atts['settings'] = implode('|', $pairs);
        }

        return $atts;
    }

    /** @param array<string, mixed> $attributes @return array<string, mixed> */
    private static function widgetInstance(array $attributes): array
    {
        $instance = [];
        foreach ($attributes as $key => $value) {
            $instance[$key === 'showDescription' ? 'show_description' : $key] = is_bool($value) || is_float($value) ? (int) $value : $value;
        }

        return $instance;
    }

    /** @param array<string, string> $options @return list<array{value: string, label: string}> */
    private static function options(array $options): array
    {
        $list = [];
        foreach ($options as $value => $label) {
            $list[] = ['value' => (string) $value, 'label' => $label];
        }

        return $list;
    }
}
