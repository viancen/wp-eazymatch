<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Security;

use EazyMatch\WordPress\Plugin;

/**
 * CSRF-token voor formulieren van een ingelogde kandidaat of contactpersoon. Gebonden aan de
 * bezoekerssessie (geen WordPress-gebruiker) en twaalf uur geldig.
 *
 * Publieke formulieren voor anonieme bezoekers hebben geen token nodig: daar is geen sessie om te
 * misbruiken, en ALTCHA plus de honeypot houden spam tegen. Zo blijven die pagina's cachebaar.
 */
final class FormToken
{
    private const LIFETIME = 12 * HOUR_IN_SECONDS;

    public static function create(string $action): string
    {
        $tick = (int) floor(time() / self::LIFETIME);

        return self::hash($action, $tick);
    }

    public static function verify(string $action, string $token): bool
    {
        if ($token === '') {
            return false;
        }
        $tick = (int) floor(time() / self::LIFETIME);

        return hash_equals(self::hash($action, $tick), $token) || hash_equals(self::hash($action, $tick - 1), $token);
    }

    private static function hash(string $action, int $tick): string
    {
        $session = (string) Plugin::session()->get('api_hash', '');

        return substr(hash_hmac('sha256', $action . '|' . $tick . '|' . $session, wp_salt('nonce')), 0, 32);
    }
}
