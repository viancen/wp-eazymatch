<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Widgets;

use EazyMatch\WordPress\Accounts\AccountForms;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\View\View;

/** Inloggen voor kandidaten en contactpersonen; ingelogd een menu met de accountformulieren. */
final class LoginWidget extends Widget
{
    public function __construct()
    {
        parent::__construct('emol_login', 'EazyMatch – ' . __('Log in', 'wp-eazymatch'), ['description' => __('Login for candidates and contacts.', 'wp-eazymatch')]);
    }

    protected function fields(): array
    {
        return ['title' => ['label' => __('Title', 'wp-eazymatch'), 'type' => 'text', 'default' => '']];
    }

    protected function content(array $instance): string
    {
        // Ingelogd: deze widget is persoonlijk; voorkom dat een paginacache hem bewaart.
        $session = Plugin::session();
        if ($session->isContact()) {
            nocache_headers();
            $person = Plugin::api()->tryCall('person', 'getCurrent');

            return View::render('widgets/account', [
                'name' => (string) ($person['fullname'] ?? ''),
                'picture' => null,
                'links' => [
                    ['label' => __('Company details', 'wp-eazymatch'), 'url' => Urls::companyAccount('edit')],
                    ['label' => __('Log out', 'wp-eazymatch'), 'url' => Urls::companyAccount('logout')],
                ],
            ]);
        }
        if ($session->isApplicant()) {
            nocache_headers();
            $person = Plugin::api()->tryCall('person', 'getCurrent');
            $picture = is_array($person) ? Plugin::api()->tryCall('person', 'getPicture', [$person['id'] ?? null]) : null;
            $forms = new AccountForms();
            $links = [];
            foreach ($forms->ids() as $id) {
                $links[] = ['label' => $forms->get($id)?->getLabel() ?: (string) $id, 'url' => add_query_arg('f', $id, Urls::account('edit'))];
            }
            if ($links === []) {
                $links[] = ['label' => __('My details', 'wp-eazymatch'), 'url' => Urls::account('edit')];
            }
            $links[] = ['label' => __('Log out', 'wp-eazymatch'), 'url' => Urls::account('logout')];

            return View::render('widgets/account', [
                'name' => (string) ($person['fullname'] ?? ''),
                'picture' => is_string($picture) && $picture !== '' ? 'data:image/png;base64,' . preg_replace('/[^A-Za-z0-9+\/=]/', '', $picture) : null,
                'links' => $links,
            ]);
        }

        return View::render('account/login', ['action' => Urls::account('login'), 'error' => '', 'username' => '', 'redirect' => '', 'id' => $this->id ?: 'eazymatch_login_widget']);
    }
}
