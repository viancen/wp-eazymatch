<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Api;

use EazyMatch\WordPress\Settings\Options;

/**
 * Het RPC-protocol van Core: `POST {api}/v1/{service}/{methode}.json` met de velden `instance`,
 * `key` en `argument[n]` (elk argument als JSON). Ongewijzigd ten opzichte van 7.x; alleen de
 * HTTP-laag is nu `wp_remote_post`, met certificaatcontrole.
 */
class Transport
{
    /**
     * @param list<mixed> $arguments
     *
     * @return array<string, mixed> het gedecodeerde antwoord van Core
     *
     * @throws ApiException
     */
    public function post(string $instance, string $key, string $service, string $method, array $arguments): array
    {
        $fields = ['instance' => $instance, 'key' => $key];
        foreach (array_values($arguments) as $index => $argument) {
            $fields['argument[' . $index . ']'] = wp_json_encode($argument);
        }

        $url = Options::serviceUrl() . '/v1/' . rawurlencode($service) . '/' . rawurlencode($method) . '.json';

        /**
         * Filtert de opties voor de HTTP-aanroep naar Core (bijvoorbeeld een langere timeout).
         *
         * @param array<string, mixed> $args
         */
        $args = apply_filters('eazymatch_api_request_args', [
            'timeout' => 60,
            'redirection' => 0,
            'sslverify' => true,
            'body' => $fields,
            'headers' => ['Accept' => 'application/json'],
            'user-agent' => 'wp-eazymatch/' . EMOL_VERSION . '; ' . home_url('/'),
        ], $service, $method);

        $response = wp_remote_post($url, $args);
        if (is_wp_error($response)) {
            throw new ApiException($response->get_error_message(), ApiException::TRANSPORT, $service, $method);
        }

        $decoded = json_decode((string) wp_remote_retrieve_body($response), true);
        if (! is_array($decoded)) {
            $code = (int) wp_remote_retrieve_response_code($response);
            throw new ApiException('Unreadable response from EazyMatch (HTTP ' . $code . ')', ApiException::INVALID_RESPONSE, $service, $method);
        }

        return $decoded;
    }
}
