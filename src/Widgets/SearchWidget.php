<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Widgets;

use EazyMatch\WordPress\Jobs\JobPages;
use EazyMatch\WordPress\Plugin;

/** Zoekformulier voor vacatures. */
final class SearchWidget extends Widget
{
    public function __construct()
    {
        parent::__construct('emol_search', 'EazyMatch – ' . __('Search', 'wp-eazymatch'), ['description' => __('Search form for vacancies.', 'wp-eazymatch')]);
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => __('Title', 'wp-eazymatch'), 'type' => 'text', 'default' => ''],
            'searchLabel' => ['label' => __('Button text', 'wp-eazymatch'), 'type' => 'text', 'default' => ''],
            'reset' => ['label' => __('Text of the reset link', 'wp-eazymatch'), 'type' => 'text', 'default' => ''],
        ];
    }

    protected function content(array $instance): string
    {
        return Plugin::get(JobPages::class)->searchForm(
            ['button' => (string) $instance['searchLabel'], 'reset' => (string) $instance['reset']],
            JobPages::currentPath(),
            (string) $this->id,
        );
    }
}
