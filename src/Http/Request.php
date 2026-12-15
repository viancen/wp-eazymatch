<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Http;

// phpcs:disable WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- dit is de centrale, opgeschoonde toegang;
// de publieke formulieren zijn beschermd met ALTCHA, een honeypot en (ingelogd) een sessiegebonden FormToken: WordPress-nonces
// werken niet voor anonieme bezoekers op gecachete pagina's.

/** Opgeschoonde toegang tot GET, POST en bestanden. Alle waarden komen zonder magic quotes terug. */
final class Request
{
    public static function isPost(): bool
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
    }

    public static function has(string $name): bool
    {
        return isset($_POST[$name]);
    }

    /** Een tekstveld uit POST, één regel. */
    public static function post(string $name, string $default = ''): string
    {
        $value = $_POST[$name] ?? null;
        if (! is_scalar($value)) {
            return $default;
        }

        return sanitize_text_field(wp_unslash((string) $value));
    }

    /** Een tekstveld uit POST met regeleinden (motivatie, profiel). */
    public static function postText(string $name, string $default = ''): string
    {
        $value = $_POST[$name] ?? null;
        if (! is_scalar($value)) {
            return $default;
        }

        return sanitize_textarea_field(wp_unslash((string) $value));
    }

    /** @return list<string> */
    public static function postList(string $name): array
    {
        $value = $_POST[$name] ?? null;
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_map(static fn ($item): string => is_scalar($item) ? sanitize_text_field(wp_unslash((string) $item)) : '', $value));
    }

    /** @return array<mixed> een (geneste) array uit POST, elke waarde opgeschoond */
    public static function postArray(string $name): array
    {
        $value = $_POST[$name] ?? null;

        return is_array($value) ? self::clean(wp_unslash($value)) : [];
    }

    /** Alle POST-velden, opgeschoond (voor het opnieuw vullen van een formulier). @return array<mixed> */
    public static function allPost(): array
    {
        return self::clean(wp_unslash($_POST));
    }

    public static function query(string $name, string $default = ''): string
    {
        $value = $_GET[$name] ?? null;
        if (! is_scalar($value)) {
            return $default;
        }

        return sanitize_text_field(wp_unslash((string) $value));
    }

    public static function host(): string
    {
        return sanitize_text_field(wp_unslash((string) ($_SERVER['HTTP_HOST'] ?? (string) wp_parse_url(home_url(), PHP_URL_HOST))));
    }

    /** @return array<mixed> */
    private static function clean(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $value) {
            $clean[sanitize_key((string) $key) === '' ? $key : $key] = is_array($value)
                ? self::clean($value)
                : (is_scalar($value) ? sanitize_textarea_field((string) $value) : '');
        }

        return $clean;
    }
}
