<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Widgets;

use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Jobs\JobRepository;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\View\View;

/** "Laatste vacatures" (7.x: Top 5). */
final class LatestJobsWidget extends Widget
{
    public function __construct()
    {
        parent::__construct('emol_job_top5', 'EazyMatch – ' . __('Latest jobs', 'wp-eazymatch'), ['description' => __('The most recent published vacancies.', 'wp-eazymatch')]);
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => __('Title', 'wp-eazymatch'), 'type' => 'text', 'default' => ''],
            'limit' => ['label' => __('Number of items', 'wp-eazymatch'), 'type' => 'number', 'default' => 5],
            'show_description' => ['label' => __('Show description', 'wp-eazymatch'), 'type' => 'checkbox', 'default' => 0],
        ];
    }

    protected function content(array $instance): string
    {
        $jobs = Plugin::get(JobRepository::class)->published($instance['limit'], JobFilter::default()->toCore());

        return View::render('widgets/job-list', [
            'id' => 'emol_top5jobs_widget',
            'prefix' => 'emol_top5jobs',
            'jobs' => $jobs,
            'show_description' => (bool) $instance['show_description'],
            'more_url' => Urls::jobSearch(),
            'empty' => Options::string('emol_job_no_result'),
        ]);
    }
}
