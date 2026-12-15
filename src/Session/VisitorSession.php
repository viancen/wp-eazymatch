<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Session;

/**
 * De sessie van een ingelogde kandidaat of contactpersoon, zonder PHP-sessies.
 *
 * De cookie bevat alleen een willekeurig id met een HMAC-handtekening (HttpOnly, SameSite=Lax,
 * Secure op https). De gegevens, waaronder de Core-sessiesleutel, staan server-side in een transient.
 * Anonieme bezoekers krijgen geen cookie, dus hun pagina's blijven cachebaar.
 */
class VisitorSession
{
    public const COOKIE = 'emol_session';
    private const TTL = 4 * HOUR_IN_SECONDS;
    private const PREFIX = 'emol_vs_';

    private ?string $id = null;

    /** @var array<string, mixed>|null */
    private ?array $data = null;

    private bool $resolved = false;

    public function exists(): bool
    {
        return $this->load() !== null;
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->load()[$name] ?? $default;
    }

    public function isValidId(string $name): bool
    {
        $id = $this->get($name);

        return is_numeric($id) && (int) $id > 0;
    }

    public function isApplicant(): bool
    {
        return $this->isValidId('applicant_id');
    }

    public function isContact(): bool
    {
        return $this->isValidId('contact_id') && $this->isValidId('company_id');
    }

    public function isLoggedIn(): bool
    {
        return $this->isApplicant() || $this->isContact();
    }

    /** Begint een nieuwe sessie (na inloggen) met een vers id. */
    public function start(array $data): void
    {
        $this->destroy();
        $this->id = bin2hex(random_bytes(24));
        $this->data = $data;
        $this->resolved = true;
        $this->save();
        $this->sendCookie($this->sign($this->id), time() + self::TTL);
    }

    /** @param array<string, mixed> $data */
    public function put(array $data): void
    {
        if ($this->load() === null) {
            $this->start($data);

            return;
        }
        $this->data = array_merge($this->data ?? [], $data);
        $this->save();
    }

    public function forget(string $name): void
    {
        if ($this->load() === null) {
            return;
        }
        unset($this->data[$name]);
        $this->save();
    }

    public function logout(): void
    {
        $this->destroy();
    }

    private function destroy(): void
    {
        $this->load();
        if ($this->id !== null) {
            delete_transient(self::PREFIX . $this->id);
        }
        if (isset($_COOKIE[self::COOKIE])) {
            $this->sendCookie('', time() - YEAR_IN_SECONDS);
            unset($_COOKIE[self::COOKIE]);
        }
        $this->id = null;
        $this->data = null;
        $this->resolved = true;
    }

    /** @return array<string, mixed>|null */
    private function load(): ?array
    {
        if ($this->resolved) {
            return $this->data;
        }
        $this->resolved = true;

        $raw = isset($_COOKIE[self::COOKIE]) ? sanitize_text_field(wp_unslash((string) $_COOKIE[self::COOKIE])) : '';
        $id = $this->verify($raw);
        if ($id === null) {
            return null;
        }
        $data = get_transient(self::PREFIX . $id);
        if (! is_array($data)) {
            return null;
        }
        $this->id = $id;
        $this->data = $data;

        return $this->data;
    }

    private function save(): void
    {
        if ($this->id !== null) {
            set_transient(self::PREFIX . $this->id, $this->data ?? [], self::TTL);
        }
    }

    private function sign(string $id): string
    {
        return $id . '.' . hash_hmac('sha256', $id, wp_salt('auth'));
    }

    private function verify(string $value): ?string
    {
        if (! preg_match('/^([a-f0-9]{48})\.([a-f0-9]{64})$/', $value, $m)) {
            return null;
        }

        return hash_equals(hash_hmac('sha256', $m[1], wp_salt('auth')), $m[2]) ? $m[1] : null;
    }

    private function sendCookie(string $value, int $expires): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::COOKIE, $value, [
            'expires' => $expires,
            'path' => COOKIEPATH ?: '/',
            'domain' => COOKIE_DOMAIN ?: '',
            'secure' => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if ($value !== '') {
            $_COOKIE[self::COOKIE] = $value;
        }
    }
}
