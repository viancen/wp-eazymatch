<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Tests;

use WP_UnitTestCase;

/**
 * Basis met een nep-Core: elke aanvraag naar het API-adres wordt onderschept (pre_http_request), vastgelegd
 * en beantwoord met een vooraf ingesteld antwoord per "service.methode". Er gaat dus nooit iets naar buiten.
 */
abstract class TestCase extends WP_UnitTestCase
{
    /** @var list<array{service: string, method: string, args: list<mixed>}> */
    protected array $calls = [];

    /** @var array<string, mixed> */
    protected array $responses = [];

    public function set_up(): void
    {
        parent::set_up();
        update_option('emol_service_url', 'https://core.example.test');
        update_option('emol_instance', 'demo');
        update_option('emol_key', 'test-key');
        update_option('emol_secret', 'test-secret');
        $this->calls = [];
        $this->responses = ['session.getToken' => 'token-123'];
        add_filter('pre_http_request', [$this, 'fakeCore'], 10, 3);
    }

    public function tear_down(): void
    {
        remove_filter('pre_http_request', [$this, 'fakeCore']);
        $_POST = [];
        $_FILES = [];
        parent::tear_down();
    }

    /** @param array<string, mixed> $args */
    public function fakeCore(mixed $preempt, array $args, string $url): mixed
    {
        if (! str_starts_with($url, 'https://core.example.test/')) {
            return $preempt;
        }
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        if (! preg_match('#/v1/([^/]+)/([^/.]+)\.json$#', $path, $m)) {
            return $preempt;
        }
        $body = is_array($args['body'] ?? null) ? $args['body'] : [];
        $arguments = [];
        foreach ($body as $key => $value) {
            if (preg_match('/^argument\[(\d+)\]$/', (string) $key, $n)) {
                $arguments[(int) $n[1]] = json_decode((string) $value, true);
            }
        }
        ksort($arguments);
        $this->calls[] = ['service' => $m[1], 'method' => $m[2], 'args' => array_values($arguments)];
        $result = $this->responses[$m[1] . '.' . $m[2]] ?? null;
        if ($result instanceof \Closure) {
            $result = $result(...array_values($arguments));
        }

        // ['__error' => 'melding']: Core meldt een fout (bijvoorbeeld een methode die een oude Core niet kent).
        $body = is_array($result) && isset($result['__error']) ? ['success' => false, 'message' => $result['__error']] : ['success' => true, 'result' => $result];

        return [
            'headers' => [],
            'body' => (string) wp_json_encode($body),
            'response' => ['code' => 200, 'message' => 'OK'],
            'cookies' => [],
            'filename' => null,
        ];
    }

    /** @return list<array{service: string, method: string, args: list<mixed>}> */
    protected function callsTo(string $service, string $method): array
    {
        return array_values(array_filter($this->calls, static fn (array $c): bool => $c['service'] === $service && $c['method'] === $method));
    }
}
