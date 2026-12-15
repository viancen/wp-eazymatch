<?php

declare(strict_types=1);

namespace EazyMatch\WordPress;

use EazyMatch\WordPress\Api\ApiException;

/**
 * Vernieuwt elke zes uur de sessiesleutel van de website bij Core (zoals 7.x, zelfde hooknaam), zodat
 * een bezoeker nooit op een verlopen sessie hoeft te wachten.
 */
final class Cron
{
    public const HOOK = 'emol_cron_hook';

    public static function register(): void
    {
        add_filter('cron_schedules', static function (array $schedules): array {
            $schedules['every_six_hours'] ??= ['interval' => 6 * HOUR_IN_SECONDS, 'display' => __('Every 6 hours', 'wp-eazymatch')];

            return $schedules;
        });
        add_action(self::HOOK, [self::class, 'run']);
        add_action('init', static function (): void {
            if (! wp_next_scheduled(self::HOOK)) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'every_six_hours', self::HOOK);
            }
        });
    }

    public static function run(): void
    {
        $api = Plugin::api();
        if (! $api->isConfigured()) {
            return;
        }
        $api->resetSiteKey();
        try {
            $api->siteKey();
        } catch (ApiException) {
            // De volgende aanroep probeert het opnieuw.
        }
    }

    public static function clear(): void
    {
        wp_clear_scheduled_hook(self::HOOK);
    }
}
