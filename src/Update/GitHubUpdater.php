<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Update;

/**
 * Updates vanuit GitHub-releases via de `Update URI`-header (WordPress 5.8+): WordPress roept de filter
 * `update_plugins_github.com` aan voor deze plugin. Een release met een zip-asset (wp-eazymatch.zip)
 * wordt aangeboden als de tag hoger is dan de geïnstalleerde versie.
 */
final class GitHubUpdater
{
    private const REPOSITORY = 'viancen/wp-eazymatch';
    private const CACHE = 'emol_github_release';

    public function register(): void
    {
        add_filter('update_plugins_github.com', [$this, 'check'], 10, 3);
        add_filter('plugins_api', [$this, 'details'], 20, 3);
        add_action('upgrader_process_complete', static fn () => delete_site_transient(self::CACHE));
    }

    /**
     * @param array<string, mixed>|false $update
     * @param array<string, mixed>       $data   headers van de plugin
     *
     * @return array<string, mixed>|false
     */
    public function check(array|false $update, array $data, string $file): array|false
    {
        if ($file !== plugin_basename(EMOL_FILE)) {
            return $update;
        }
        $release = $this->release();
        if ($release === null || version_compare($release['version'], (string) ($data['Version'] ?? EMOL_VERSION), '<=')) {
            return $update;
        }

        return [
            'id' => 'github.com/' . self::REPOSITORY,
            'slug' => 'wp-eazymatch',
            'version' => $release['version'],
            'url' => $release['url'],
            'package' => $release['package'],
            'requires' => EMOL_MIN_WP,
            'requires_php' => EMOL_MIN_PHP,
        ];
    }

    /**
     * Gegevens voor het venster "Details bekijken".
     *
     * @param false|object|array<string, mixed> $result
     */
    public function details(mixed $result, string $action, object $args): mixed
    {
        if ($action !== 'plugin_information' || ($args->slug ?? '') !== 'wp-eazymatch') {
            return $result;
        }
        $release = $this->release();
        if ($release === null) {
            return $result;
        }

        return (object) [
            'name' => 'EazyMatch',
            'slug' => 'wp-eazymatch',
            'version' => $release['version'],
            'author' => '<a href="https://eazymatch-online.nl">EazyMatch</a>',
            'homepage' => $release['url'],
            'requires' => EMOL_MIN_WP,
            'requires_php' => EMOL_MIN_PHP,
            'download_link' => $release['package'],
            'sections' => ['changelog' => wp_kses_post(wpautop($release['notes']))],
        ];
    }

    /** @return array{version: string, url: string, package: string, notes: string}|null */
    private function release(): ?array
    {
        $cached = get_site_transient(self::CACHE);
        if (is_array($cached)) {
            return $cached['version'] === '' ? null : $cached;
        }

        $response = wp_remote_get('https://api.github.com/repos/' . self::REPOSITORY . '/releases/latest', [
            'timeout' => 10,
            'headers' => ['Accept' => 'application/vnd.github+json', 'User-Agent' => 'wp-eazymatch/' . EMOL_VERSION],
        ]);
        $body = is_wp_error($response) ? null : json_decode((string) wp_remote_retrieve_body($response), true);
        $release = ['version' => '', 'url' => '', 'package' => '', 'notes' => ''];
        if (is_array($body) && isset($body['tag_name'])) {
            foreach ((array) ($body['assets'] ?? []) as $asset) {
                if (is_array($asset) && str_ends_with((string) ($asset['name'] ?? ''), '.zip')) {
                    $release = [
                        'version' => ltrim((string) $body['tag_name'], 'vV'),
                        'url' => (string) ($body['html_url'] ?? ''),
                        'package' => (string) ($asset['browser_download_url'] ?? ''),
                        'notes' => (string) ($body['body'] ?? ''),
                    ];
                    break;
                }
            }
        }
        set_site_transient(self::CACHE, $release, $release['version'] === '' ? HOUR_IN_SECONDS : 6 * HOUR_IN_SECONDS);

        return $release['version'] === '' ? null : $release;
    }
}
