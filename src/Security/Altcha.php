<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Security;

use WP_REST_Response;

/**
 * ALTCHA (proof-of-work, zonder externe dienst) voor de publieke formulieren. Zelfde protocol als 7.x
 * (SHA-256, maxnumber 80.000, 10 minuten geldig, elke oplossing één keer).
 *
 * De opgave komt van de REST-route `eazymatch/v1/altcha`; de oude route via admin-ajax blijft werken.
 */
final class Altcha
{
    public const HMAC_OPTION = 'emol_altcha_hmac';
    private const MAX_NUMBER = 80000;
    private const TTL = 600;

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            register_rest_route('eazymatch/v1', '/altcha', [
                'methods' => 'GET',
                'callback' => fn () => $this->response(),
                'permission_callback' => '__return_true',
            ]);
        });
        add_action('wp_ajax_emol_altcha_challenge', [$this, 'ajax']);
        add_action('wp_ajax_nopriv_emol_altcha_challenge', [$this, 'ajax']);
    }

    /** @return array<string, mixed> */
    public function challenge(): array
    {
        $salt = bin2hex(random_bytes(12)) . '?expires=' . (time() + self::TTL);
        $challenge = hash('sha256', $salt . random_int(0, self::MAX_NUMBER));

        return [
            'algorithm' => 'SHA-256',
            'challenge' => $challenge,
            'salt' => $salt,
            'signature' => hash_hmac('sha256', $challenge, $this->key()),
            'maxnumber' => self::MAX_NUMBER,
        ];
    }

    public function verify(string $payload): bool
    {
        $payload = trim(wp_unslash($payload));
        if ($payload === '') {
            return false;
        }
        $decoded = base64_decode($payload, true);
        $json = is_string($decoded) && str_starts_with($decoded, '{') ? $decoded : $payload;
        $data = json_decode($json, true);
        if (! is_array($data)) {
            return false;
        }

        $challenge = (string) ($data['challenge'] ?? '');
        $salt = (string) ($data['salt'] ?? '');
        $signature = (string) ($data['signature'] ?? '');
        $number = $data['number'] ?? null;
        if (($data['algorithm'] ?? '') !== 'SHA-256' || $challenge === '' || $salt === '' || $signature === '' || ! is_numeric($number)) {
            return false;
        }
        if (! hash_equals(hash_hmac('sha256', $challenge, $this->key()), $signature)) {
            return false;
        }
        if (! hash_equals($challenge, hash('sha256', $salt . (int) $number))) {
            return false;
        }
        if (preg_match('/[?&]expires=(\d+)/', $salt, $m) && (int) $m[1] < time()) {
            return false;
        }

        $replay = 'emol_altcha_used_' . hash('sha256', $signature . $number);
        if (get_transient($replay)) {
            return false;
        }
        set_transient($replay, 1, self::TTL);

        return true;
    }

    public function verifyRequest(): bool
    {
        return $this->verify(is_string($_POST['altcha'] ?? null) ? sanitize_text_field(wp_unslash($_POST['altcha'])) : ''); // phpcs:ignore WordPress.Security.NonceVerification -- ALTCHA is zelf de controle
    }

    public function challengeUrl(): string
    {
        return rest_url('eazymatch/v1/altcha');
    }

    public function ajax(): void
    {
        nocache_headers();
        wp_send_json($this->challenge());
    }

    private function response(): WP_REST_Response
    {
        $response = new WP_REST_Response($this->challenge());
        $response->header('Cache-Control', 'no-store, max-age=0');

        return $response;
    }

    private function key(): string
    {
        $key = get_option(self::HMAC_OPTION);
        if (! is_string($key) || strlen($key) < 32) {
            $key = bin2hex(random_bytes(32));
            update_option(self::HMAC_OPTION, $key, false);
        }

        return $key;
    }
}
