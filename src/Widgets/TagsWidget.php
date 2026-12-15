<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Widgets;

use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Jobs\JobRepository;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\View\View;

/** Competenties van de gepubliceerde vacatures als links naar de zoekresultaten. */
final class TagsWidget extends Widget
{
    public function __construct()
    {
        parent::__construct('emol_job_tags', 'EazyMatch – ' . __('Tag cloud', 'wp-eazymatch'), ['description' => __('Competences of the published vacancies as search links.', 'wp-eazymatch')]);
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => __('Title', 'wp-eazymatch'), 'type' => 'text', 'default' => ''],
            'pretext' => ['label' => __('Text before each tag', 'wp-eazymatch'), 'type' => 'text', 'default' => ''],
            'limit' => ['label' => __('Tags per group', 'wp-eazymatch'), 'type' => 'number', 'default' => 10],
        ];
    }

    protected function content(array $instance): string
    {
        $groups = [];
        foreach (Plugin::get(JobRepository::class)->competenceTree(JobFilter::default()->toCore()) as $root) {
            foreach (is_array($root['children'] ?? null) ? $root['children'] : [] as $group) {
                $tags = [];
                foreach (array_slice(is_array($group['children'] ?? null) ? $group['children'] : [], 0, max(1, (int) $instance['limit'])) as $tag) {
                    $tags[] = ['name' => (string) ($tag['name'] ?? ''), 'url' => Urls::jobSearch('competence,' . (int) ($tag['id'] ?? 0))];
                }
                if ($tags !== []) {
                    $groups[] = ['id' => (int) ($group['id'] ?? 0), 'name' => (string) ($group['name'] ?? ''), 'tags' => $tags];
                }
            }
        }

        return View::render('widgets/tags', ['groups' => $groups, 'pretext' => (string) $instance['pretext']]);
    }
}
