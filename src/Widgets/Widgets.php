<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Widgets;

/** Registreert de klassieke widgets van 7.x (LinkedIn is vervallen). */
final class Widgets
{
    public const CLASSES = [
        SearchWidget::class => 'EazyMatchSearchWidget',
        LoginWidget::class => 'EazyMatchLoginWidget',
        LatestJobsWidget::class => 'EazyMatchTop5JobsWidget',
        TagsWidget::class => 'EazyMatchTagWidget',
        JobsByTypeWidget::class => 'EazyMatchTypeJobsWidget',
        CandidatesByTypeWidget::class => 'EazyMatchTypeCVWidget',
    ];

    public function register(): void
    {
        foreach (self::CLASSES as $class => $alias) {
            if (! class_exists($alias, false)) {
                class_alias($class, $alias);
            }
        }
        add_action('widgets_init', static function (): void {
            foreach (array_keys(self::CLASSES) as $class) {
                register_widget($class);
            }
        });
    }
}
