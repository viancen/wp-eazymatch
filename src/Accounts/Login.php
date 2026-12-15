<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts;

use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Http\Request;
use EazyMatch\WordPress\Http\Response;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\View\View;

/**
 * Inloggen en uitloggen van kandidaten en contactpersonen (`session.getUserToken`), voor
 * /{emol_account_url}/login en /{emol_company_account_url}/login.
 *
 * Nieuw in 8.0: na vijf mislukte pogingen per IP-adres een kwartier wachten.
 */
final class Login
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW = 15 * MINUTE_IN_SECONDS;

    public function handle(string $side): Response
    {
        if (! Request::isPost()) {
            return $this->form($side);
        }

        if ($this->attempts() >= self::MAX_ATTEMPTS) {
            return $this->form($side, __('Too many failed attempts. Please wait 15 minutes and try again.', 'wp-eazymatch'), 429);
        }

        $username = Request::post('username');
        $password = (string) wp_unslash($_POST['password'] ?? ''); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- wachtwoord ongewijzigd doorgeven
        $person = null;
        if ($username !== '' && $password !== '') {
            try {
                $person = Plugin::api()->login($username, $password);
            } catch (ApiException) {
                $person = null;
            }
        }
        if ($person === null) {
            $this->countFailure();

            return $this->form($side, __('Your login details are incorrect.', 'wp-eazymatch'), 401);
        }
        delete_transient($this->attemptKey());

        $redirect = Request::post('emol_redirect_url');
        if ($redirect !== '') {
            return Response::redirect(wp_validate_redirect($redirect, Urls::home()), 303);
        }

        return Response::redirect((int) ($person['isApplicant'] ?? 0) > 0 ? Urls::account('edit') : Urls::companyAccount('edit'), 303);
    }

    public function logout(): Response
    {
        Plugin::api()->logout();
        $url = Options::string('emol_logout_url');

        return Response::redirect($url !== '' ? $url : Urls::home(), 303);
    }

    public function form(string $side, string $error = '', int $status = 200): Response
    {
        $html = View::render('account/login', [
            'action' => $side === 'company' ? Urls::companyAccount('login') : Urls::account('login'),
            'error' => $error,
            'username' => Request::post('username'),
            'redirect' => Request::query('redirect_to'),
            'id' => 'emol-login',
        ]);

        return Response::page(__('Log in', 'wp-eazymatch'), $html, $status, true);
    }

    private function attempts(): int
    {
        return (int) get_transient($this->attemptKey());
    }

    private function countFailure(): void
    {
        set_transient($this->attemptKey(), $this->attempts() + 1, self::WINDOW);
    }

    private function attemptKey(): string
    {
        return 'emol_login_' . md5(sanitize_text_field(wp_unslash((string) ($_SERVER['REMOTE_ADDR'] ?? ''))));
    }
}
