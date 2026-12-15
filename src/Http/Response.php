<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Http;

/** Wat een route teruggeeft: een pagina binnen het thema, een redirect of ruwe uitvoer (feed, download). */
final class Response
{
    public const PAGE = 'page';
    public const REDIRECT = 'redirect';
    public const RAW = 'raw';

    /** @param array<string, string> $headers */
    private function __construct(
        public readonly string $type,
        public readonly string $body = '',
        public readonly string $title = '',
        public readonly int $status = 200,
        public readonly string $location = '',
        public readonly array $headers = [],
        public readonly bool $private = false,
        public readonly string $canonical = '',
    ) {
    }

    /**
     * Een pagina in het thema. `private` voor inhoud van een ingelogde bezoeker of met formulierstatus:
     * die pagina mag niet in een (pagina)cache.
     */
    public static function page(string $title, string $html, int $status = 200, bool $private = false, string $canonical = ''): self
    {
        return new self(self::PAGE, $html, $title, $status, private: $private, canonical: $canonical);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self(self::REDIRECT, status: $status, location: $location, private: true);
    }

    /** @param array<string, string> $headers */
    public static function raw(string $body, string $contentType, int $status = 200, array $headers = []): self
    {
        return new self(self::RAW, $body, status: $status, headers: ['Content-Type' => $contentType] + $headers);
    }
}
