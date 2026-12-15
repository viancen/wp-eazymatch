<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Widgets;

use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Jobs\JobRepository;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\View\View;

/** Vacatures met één kenmerk (`Jobvaluestatus`), via `job.siteSearch`. */
final class JobsByTypeWidget extends Widget
{
    public function __construct()
    {
        parent::__construct('emol_job_typelist', 'EazyMatch – ' . __('Jobs by type', 'wp-eazymatch'), ['description' => __('Vacancies with one characteristic.', 'wp-eazymatch')]);
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => __('Title', 'wp-eazymatch'), 'type' => 'text', 'default' => ''],
            'filter' => ['label' => __('Characteristic', 'wp-eazymatch'), 'type' => 'select', 'default' => 0, 'options' => self::characteristics('Jobvaluestatus')],
            'limit' => ['label' => __('Number of items', 'wp-eazymatch'), 'type' => 'number', 'default' => 5],
            'show_description' => ['label' => __('Show description', 'wp-eazymatch'), 'type' => 'checkbox', 'default' => 0],
        ];
    }

    protected function content(array $instance): string
    {
        $filter = JobFilter::default()->toCore();
        $filter['valuestatus'] = [(int) $instance['filter']];

        return View::render('widgets/job-list', [
            'id' => 'emol_typejobs_widget',
            'prefix' => 'emol_typejobs',
            'jobs' => Plugin::get(JobRepository::class)->siteSearch($filter, 0, (int) $instance['limit']),
            'show_description' => (bool) $instance['show_description'],
            'more_url' => Urls::jobSearch(Options::slug('emol_job_search_page') !== '' ? '' : 'all'),
            'empty' => Options::string('emol_job_no_result'),
        ]);
    }

    /** Opties voor een kenmerkenboom (`tree.tree`). @return array<string, string> */
    public static function characteristics(string $tree): array
    {
        $items = Plugin::get(ApiCache::class)->tryRemember('tree', 'tree', [$tree], [], HOUR_IN_SECONDS);
        $options = ['0' => __('All', 'wp-eazymatch')];
        $walk = static function (array $nodes, int $depth) use (&$walk, &$options): void {
            foreach ($nodes as $node) {
                if (! is_array($node)) {
                    continue;
                }
                if (isset($node['id']) && $depth > 0) {
                    $options[(string) $node['id']] = str_repeat('— ', $depth - 1) . (string) ($node['name'] ?? '');
                }
                if (is_array($node['children'] ?? null)) {
                    $walk($node['children'], $depth + 1);
                }
            }
        };
        $walk(is_array($items) ? $items : [], 0);

        return $options;
    }
}
