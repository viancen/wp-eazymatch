<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Api;

use EazyMatch\WordPress\Session\VisitorSession;
use EazyMatch\WordPress\Settings\Options;

/**
 * Aanroepen naar Core met de juiste sessiesleutel.
 *
 * - Zonder ingelogde bezoeker gebruikt de plugin de sleutel van de website: `sha256(token . secret)`,
 *   waarbij `token = session.getToken(key)`. Die staat, net als in 7.x, in de optie `emol_apihash`.
 * - Na het inloggen van een kandidaat of contactpersoon gebruikt de plugin diens sleutel, die in de
 *   bezoekerssessie staat (zie VisitorSession).
 * - Meldt Core `status: error` (sessie verlopen of geen recht), dan vernieuwt de plugin de sleutel en
 *   probeert hij het precies één keer opnieuw. 7.x bleef in dat geval eindeloos herhalen.
 */
class Client
{
    private const SITE_KEY_OPTION = 'emol_apihash';

    private ?string $siteKey = null;

    public function __construct(
        private readonly Transport $transport,
        private readonly VisitorSession $session,
    ) {
    }

    public function isConfigured(): bool
    {
        return strlen($this->accessKey()) >= 6 && strlen($this->instance()) >= 3 && strlen($this->secret()) >= 4;
    }

    public function instance(): string
    {
        return Options::string('emol_instance');
    }

    /**
     * @param list<mixed> $arguments
     *
     * @throws ApiException
     */
    public function call(string $service, string $method, array $arguments = []): mixed
    {
        if (! $this->isConfigured()) {
            throw new ApiException('EazyMatch connection settings are incomplete', ApiException::NOT_CONFIGURED, $service, $method);
        }

        $userKey = $this->session->get('api_hash');
        $usesUserKey = is_string($userKey) && $userKey !== '';
        $key = $usesUserKey ? $userKey : $this->siteKey();

        $response = $this->transport->post($this->instance(), $key, $service, $method, $arguments);

        if (($response['status'] ?? null) === 'error') {
            // Zoals 7.x: de sessie is waarschijnlijk weg. Vernieuw en probeer één keer opnieuw.
            if ($usesUserKey) {
                $this->session->logout();
            }
            $this->resetSiteKey();
            $response = $this->transport->post($this->instance(), $this->siteKey(), $service, $method, $arguments);
            if (($response['status'] ?? null) === 'error') {
                throw $this->fail(new ApiException((string) ($response['message'] ?? 'error'), ApiException::CORE_ERROR, $service, $method));
            }
        }

        if (($response['success'] ?? null) === true) {
            return $response['result'] ?? null;
        }

        throw $this->fail(new ApiException('EazyMatch did not report success', ApiException::INVALID_RESPONSE, $service, $method));
    }

    /**
     * Zoals `call`, maar geeft `$fallback` terug bij een fout (en logt die). Voor weergave: een pagina
     * moet blijven werken als Core even niet antwoordt.
     *
     * @param list<mixed> $arguments
     */
    public function tryCall(string $service, string $method, array $arguments = [], mixed $fallback = null): mixed
    {
        try {
            return $this->call($service, $method, $arguments);
        } catch (ApiException) {
            return $fallback;
        }
    }

    /** Een proxy per Core-service, voor code die de vorm van 7.x verwacht: `$api->job->getPublished(5)`. */
    public function service(string $name): ServiceProxy
    {
        return new ServiceProxy($this, $name);
    }

    public function __get(string $name): ServiceProxy
    {
        return $this->service($name);
    }

    /** Alias uit 7.x: `$api->get('job')`. */
    public function get(string $name): ServiceProxy
    {
        return $this->service($name);
    }

    /**
     * Logt een kandidaat of contactpersoon in. Geeft de gegevens van `person.getCurrent` terug, of null
     * bij een onjuiste combinatie.
     *
     * @return array<string, mixed>|null
     */
    public function login(string $username, string $password): ?array
    {
        $token = $this->call('session', 'getUserToken', [$username, $password, null]);
        if (! is_string($token) || $token === '') {
            return null;
        }

        $this->session->start(['api_hash' => hash('sha256', $token . $this->secret())]);
        $person = $this->tryCall('person', 'getCurrent');
        if (! is_array($person)) {
            $this->session->logout();

            return null;
        }

        $this->session->put([
            'applicant_id' => $person['isApplicant'] ?? null,
            'company_id' => $person['isCompany'] ?? null,
            'contact_id' => $person['isContact'] ?? null,
            'person_id' => $person['id'] ?? null,
        ]);

        return $person;
    }

    public function logout(): void
    {
        $this->session->logout();
    }

    /** Wist de bewaarde sleutel van de website, zodat de volgende aanroep opnieuw verbindt. */
    public function resetSiteKey(): void
    {
        $this->siteKey = null;
        delete_option(self::SITE_KEY_OPTION);
    }

    /** @throws ApiException */
    public function siteKey(): string
    {
        if ($this->siteKey !== null) {
            return $this->siteKey;
        }

        $stored = get_option(self::SITE_KEY_OPTION);
        if (is_string($stored) && $stored !== '') {
            return $this->siteKey = $stored;
        }

        $response = $this->transport->post($this->instance(), $this->accessKey(), 'session', 'getToken', [$this->accessKey()]);
        $token = $response['result'] ?? null;
        if (($response['success'] ?? null) !== true || ! is_string($token) || $token === '') {
            throw $this->fail(new ApiException((string) ($response['message'] ?? 'No token from EazyMatch'), ApiException::CORE_ERROR, 'session', 'getToken'));
        }

        $this->siteKey = hash('sha256', $token . $this->secret());
        update_option(self::SITE_KEY_OPTION, $this->siteKey, false);

        return $this->siteKey;
    }

    private function accessKey(): string
    {
        return Options::string('emol_key');
    }

    private function secret(): string
    {
        return Options::string('emol_secret');
    }

    private function fail(ApiException $exception): ApiException
    {
        /** Wordt aangeroepen bij elke mislukte Core-aanroep. */
        do_action('eazymatch_api_error', $exception);
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf('[EazyMatch] %s.%s: %s', $exception->service, $exception->method, $exception->getMessage()));
        }

        return $exception;
    }
}
