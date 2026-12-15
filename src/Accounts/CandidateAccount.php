<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts;

use EazyMatch\WordPress\Http\Request;
use EazyMatch\WordPress\Http\Response;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Security\FormToken;
use EazyMatch\WordPress\View\View;

/**
 * Het kandidaataccount: /{emol_account_url}/{login|logout|edit|identificationdoc}.
 */
final class CandidateAccount
{
    public function __construct(private readonly Login $login, private readonly AccountForms $forms)
    {
    }

    public function handle(string $action): Response
    {
        return match ($action) {
            'login' => $this->login->handle('applicant'),
            'logout' => $this->login->logout(),
            'edit' => $this->edit(),
            'identificationdoc' => $this->download(),
            default => Response::redirect(Urls::account('edit')),
        };
    }

    private function edit(): Response
    {
        if (! Plugin::session()->isApplicant()) {
            return $this->login->form('applicant');
        }

        $this->forms->ensureDefaults();
        $ids = $this->forms->ids();
        $requested = (int) Request::query('f');
        $id = in_array($requested, $ids, true) ? $requested : ($ids[0] ?? 0);
        $form = $this->forms->get($id);
        if ($form === null) {
            return Response::page(__('Edit profile', 'wp-eazymatch'), '', 404, true);
        }

        $form->load();
        $saved = Request::query('saved') === '1';
        $error = '';
        if (Request::isPost()) {
            if (! FormToken::verify('candidate-profile', Request::post('emol_token'))) {
                $error = __('Your session has expired. Please try again.', 'wp-eazymatch');
            } else {
                $form->detectPost();
                if ($form->validate()) {
                    $form->save();

                    return Response::redirect(add_query_arg(['f' => $id, 'saved' => '1'], Urls::account('edit')), 303);
                }
                $error = __('Please check the highlighted fields.', 'wp-eazymatch');
            }
        }

        $tabs = [];
        foreach ($ids as $tabId) {
            $tab = $this->forms->get($tabId);
            $tabs[] = ['id' => $tabId, 'label' => $tab?->getLabel() ?: (string) $tabId, 'url' => add_query_arg('f', $tabId, Urls::account('edit')), 'current' => $tabId === $id];
        }

        $html = View::render('account/profile', [
            'form' => $form,
            'tabs' => $tabs,
            'action' => add_query_arg('f', $id, Urls::account('edit')),
            'token' => FormToken::create('candidate-profile'),
            'saved' => $saved,
            'error' => $error,
            'logout_url' => Urls::account('logout'),
        ]);

        return Response::page($form->getLabel() !== '' ? $form->getLabel() : __('Edit profile', 'wp-eazymatch'), $html, $error !== '' ? 422 : 200, true);
    }

    /** Download van een eigen identiteitsdocument (`?id=`), zoals 7.x. */
    private function download(): Response
    {
        if (! Plugin::session()->isApplicant()) {
            return $this->login->form('applicant');
        }
        $documentId = (int) Request::query('id');
        $applicant = Plugin::api()->tryCall('applicant', 'getPersonalPrivate');
        foreach (is_array($applicant['Identificationfilestore'] ?? null) ? $applicant['Identificationfilestore'] : [] as $identification) {
            $document = $identification['Document'] ?? null;
            if (is_array($document) && (int) ($document['id'] ?? 0) === $documentId && $documentId > 0) {
                $content = base64_decode((string) ($document['content'] ?? ''), true);
                if ($content === false) {
                    break;
                }
                $name = isset($document['originalname'], $document['extension']) ? $document['originalname'] . '.' . $document['extension'] : (string) ($document['name'] ?? 'document');

                return Response::raw($content, (string) ($document['type'] ?? 'application/octet-stream'), 200, [
                    'Content-Disposition' => 'attachment; filename="' . sanitize_file_name($name) . '"',
                    'Content-Length' => (string) strlen($content),
                    'Cache-Control' => 'private, no-store',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        return Response::page(__('Document not found', 'wp-eazymatch'), View::render('forms/message', ['type' => 'error', 'message' => __('This document could not be found.', 'wp-eazymatch')]), 404, true);
    }
}
