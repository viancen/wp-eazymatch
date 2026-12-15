<?php

/**
 * Functies en klassen uit 7.x die thema's of eigen code van klanten kunnen gebruiken. Ze werken nog, maar
 * zijn verouderd; nieuwe code gebruikt de klassen in `src/`.
 *
 * @deprecated 8.0.0
 */

declare(strict_types=1);

use EazyMatch\WordPress\Api\Batch;
use EazyMatch\WordPress\Api\Client;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Security\Altcha;
use EazyMatch\WordPress\Support\Str;

defined('ABSPATH') || exit;

if (! function_exists('eazymatch_connect')) {
    /** De Core-verbinding: `eazymatch_connect()->job->getPublished(5)` of `->get('job')`. */
    function eazymatch_connect(): Client
    {
        return Plugin::api();
    }
}

if (! function_exists('eazymatch_friendly_seo_string')) {
    function eazymatch_friendly_seo_string($input, $options = []): string
    {
        return Str::slug((string) $input, (string) ($options['delimiter'] ?? '-'));
    }
}

if (! function_exists('emol_get_job_url')) {
    function emol_get_job_url($jobdata): string
    {
        return Urls::job(is_array($jobdata) ? $jobdata : []);
    }
}

if (! function_exists('emol_get_id_from_urlpart')) {
    function emol_get_id_from_urlpart($arg): int
    {
        return Str::idFromSlug((string) $arg);
    }
}

if (! function_exists('emol_firstWords')) {
    function emol_firstWords($string): string
    {
        return Str::firstWords((string) $string);
    }
}

if (! function_exists('emol_post')) {
    function emol_post($keyName, $default = '')
    {
        return isset($_POST[$keyName]) ? wp_unslash($_POST[$keyName]) : $default; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
    }
}

if (! function_exists('emol_post_exists')) {
    function emol_post_exists($keyName): bool
    {
        return isset($_POST[$keyName]); // phpcs:ignore WordPress.Security.NonceVerification
    }
}

if (! function_exists('emol_get')) {
    function emol_get($name = null)
    {
        if ($name === null) {
            return array_map(static fn ($v) => is_array($v) ? false : sanitize_text_field(wp_unslash($v)), $_GET); // phpcs:ignore WordPress.Security.NonceVerification
        }

        return isset($_GET[$name]) && ! is_array($_GET[$name]) ? sanitize_text_field(wp_unslash($_GET[$name])) : null; // phpcs:ignore WordPress.Security.NonceVerification
    }
}

if (! function_exists('emol_verify_altcha')) {
    function emol_verify_altcha($payload = null): bool
    {
        return Plugin::get(Altcha::class)->verify(is_string($payload) ? $payload : (string) ($_POST['altcha'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
    }
}

if (! class_exists('emol_session', false)) {
    /** De bezoekerssessie van 7.x; staat nu in een transient achter een cookie. */
    final class emol_session // phpcs:ignore
    {
        public static function exists($name): bool
        {
            return Plugin::session()->get((string) $name) !== null;
        }

        public static function isValidId($name): bool
        {
            return Plugin::session()->isValidId((string) $name);
        }

        public static function isApplicant(): bool
        {
            return Plugin::session()->isApplicant();
        }

        public static function isContact(): bool
        {
            return Plugin::session()->isContact();
        }

        public static function isLogedIn(): bool
        {
            return Plugin::session()->isLoggedIn();
        }

        public static function get($name)
        {
            return Plugin::session()->get((string) $name, '');
        }

        public static function set($name, $value = ''): void
        {
            if (! Plugin::session()->exists()) {
                return; // Geen sessie meer voor anonieme bezoekers.
            }
            Plugin::session()->put(is_array($name) ? $name : [(string) $name => $value]);
        }

        public static function remove($name): void
        {
            Plugin::session()->forget((string) $name);
        }

        public static function terminate(): void
        {
            Plugin::session()->logout();
        }
    }
}

if (! class_exists('emol_trunk', false)) {
    /** `tool.trunk` zoals in 7.x: `$x = &$trunk->request(...); $trunk->execute();`. */
    final class emol_trunk // phpcs:ignore
    {
        private Batch $batch;

        /** @var array<int, mixed> */
        private array $response = [];

        public function __construct()
        {
            $this->batch = new Batch(Plugin::api());
        }

        public function &request($class, $method, $arguments = [])
        {
            $index = $this->batch->add((string) $class, (string) $method, array_values((array) $arguments));
            $this->response[$index] = null;

            return $this->response[$index];
        }

        public function execute(): void
        {
            foreach ($this->batch->run() as $index => $result) {
                $this->response[$index] = $result;
            }
        }
    }
    class_alias('emol_trunk', 'EazyTrunk');
}

if (! class_exists('emol_connectManager', false)) {
    final class emol_connectManager // phpcs:ignore
    {
        public static function getInstance(): self
        {
            return new self();
        }

        public function getConnection(): Client
        {
            return Plugin::api();
        }

        public function resetConnection($forceReconnect = true): void
        {
            Plugin::api()->resetSiteKey();
        }

        public function resetUserConnection($forceReconnect = true): void
        {
            Plugin::api()->logout();
        }
    }
}

if (! class_exists('emol_jobfilter_instance', false)) {
    /**
     * Alleen om de opgeslagen filters van 7.x te kunnen lezen (die stonden als geserialiseerd object in
     * `emol_jobfilter_default`). Zie JobFilter.
     */
    class emol_jobfilter_instance // phpcs:ignore
    {
        private $free = '';
        private $zipcode = '';
        private $range = 5000;
        private $province = [];
        private $competence = [];
        private $status = [];

        public function getFilterArray(): array
        {
            return \EazyMatch\WordPress\Jobs\JobFilter::fromStored(get_object_vars($this))->toCore();
        }
    }
}
