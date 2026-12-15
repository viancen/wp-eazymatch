<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Widgets;

use EazyMatch\WordPress\Candidates\CandidateRepository;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\View\View;

/** Kandidaten met één kenmerk (`Applicantvaluestatus`), via `applicant.siteSearch`. */
final class CandidatesByTypeWidget extends Widget
{
    public function __construct()
    {
        parent::__construct('emol_cv_typelist', 'EazyMatch – ' . __('Profiles by type', 'wp-eazymatch'), ['description' => __('Profiles from the CV database with one characteristic.', 'wp-eazymatch')]);
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => __('Title', 'wp-eazymatch'), 'type' => 'text', 'default' => ''],
            'filter' => ['label' => __('Characteristic', 'wp-eazymatch'), 'type' => 'select', 'default' => 0, 'options' => JobsByTypeWidget::characteristics('Applicantvaluestatus')],
            'show_description' => ['label' => __('Show description', 'wp-eazymatch'), 'type' => 'checkbox', 'default' => 0],
        ];
    }

    protected function content(array $instance): string
    {
        $filter = [];
        foreach (Options::array('emol_filter_app_options') as $status) {
            $filter['status'][] = (int) $status;
        }
        $filter['valuestatus'] = [(int) $instance['filter']];

        return View::render('widgets/candidate-list', [
            'candidates' => Plugin::get(CandidateRepository::class)->siteSearch($filter, 0, 5),
            'show_description' => (bool) $instance['show_description'],
            'more_url' => Urls::cvSearch('all'),
            'empty' => Options::string('emol_cv_no_result'),
        ]);
    }
}
