<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Candidates;

use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Http\Request;
use EazyMatch\WordPress\Jobs\JobPresenter;
use EazyMatch\WordPress\Jobs\SearchQuery;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Session\VisitorSession;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\View\View;

/**
 * De cv-database: compacte lijst ([eazymatch view="cv"]), zoekresultaten en detailpagina. Met
 * "Alleen wanneer ingelogd" (`emol_cv_secure`) ziet alleen een ingelogde contactpersoon de inhoud.
 */
final class CandidatePages
{
    public const CRITERIA = ['competence', 'free', 'location'];

    public function __construct(private readonly CandidateRepository $candidates, private readonly VisitorSession $session)
    {
    }

    public function compactList(): string
    {
        $limit = Options::int('emol_cv_amount_pp') > 0 ? Options::get('emol_cv_amount_pp') : 5;
        $items = [];
        foreach (array_slice($this->candidates->published($limit), 0, (int) $limit) as $index => $candidate) {
            $items[] = $this->item($candidate, $index, true);
        }

        return View::render('candidates/list', [
            'items' => $items,
            'empty' => Options::string('emol_cv_no_result'),
            'more_url' => Urls::cvSearch('all'),
        ]);
    }

    public function results(string $path): string
    {
        if (! $this->hasAccess()) {
            return $this->noAccess();
        }

        $query = SearchQuery::parse($path, self::CRITERIA);
        $search = $query->criteria;
        if (isset($search['location'])) {
            $location = $search['location'];
            $search['location']['range'] = (int) ((float) ($location[1] ?? 0) * 1000);
            $search['location']['zipcode'] = (int) ($location[0] ?? 0);
        }

        $perPage = Options::int('emol_cv_amount_pp') > 0 ? Options::int('emol_cv_amount_pp') : 15;
        $page = max(0, (int) Request::query('page', '0'));
        try {
            $result = $this->candidates->search($search, $page * $perPage, $perPage);
        } catch (ApiException) {
            return View::render('candidates/results', ['items' => [], 'total' => 0, 'page' => 0, 'pages' => 0, 'base_url' => '', 'empty' => '', 'error' => __('The profiles cannot be loaded right now. Please try again later.', 'wp-eazymatch')]);
        }
        $pages = (int) ceil($result['total'] / $perPage);
        $page = min($page, max(0, $pages - 1));

        $items = [];
        foreach ($result['result'] as $index => $candidate) {
            $items[] = $this->item($candidate, $index, true, 200);
        }

        return View::render('candidates/results', [
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'base_url' => Urls::cvSearch($path === '' ? 'all' : $path),
            'empty' => Options::string('emol_cv_no_result'),
            'error' => null,
        ]);
    }

    /** @return array{status: int, title: string, html: string} */
    public function detail(int $id): array
    {
        if (! $this->hasAccess()) {
            return ['status' => 403, 'title' => Options::string('emol_cv_header'), 'html' => $this->noAccess()];
        }
        $detail = $this->candidates->detail($id);
        $candidate = $detail['candidate'];
        if ($candidate === null) {
            return ['status' => 404, 'title' => __('Profile not found', 'wp-eazymatch'), 'html' => View::render('forms/message', ['type' => 'info', 'message' => __('This profile is no longer available.', 'wp-eazymatch')])];
        }

        $person = is_array($candidate['Person'] ?? null) ? $candidate['Person'] : [];
        $birthdate = (string) ($person['birthdate'] ?? '');

        return [
            'status' => 200,
            /* translators: %s: profile title */
            'title' => sprintf(__('CV - %s', 'wp-eazymatch'), (string) ($candidate['title'] ?? '')),
            'html' => View::render('candidates/detail', [
                'candidate' => [
                    'id' => (int) $candidate['id'],
                    'code' => (string) ($person['shortcode'] ?? 'A' . (int) $candidate['id']),
                    'picture' => Options::bool('emol_cv_search_picture') && ! empty($person['Picture']['content']) ? 'data:image/png;base64,' . preg_replace('/[^A-Za-z0-9+\/=]/', '', (string) $person['Picture']['content']) : null,
                    'city' => (string) ($person['Preferedaddress']['city'] ?? ''),
                    'gender' => ($person['gender'] ?? '') === 'f' ? __('Female', 'wp-eazymatch') : __('Male', 'wp-eazymatch'),
                    'age' => $birthdate !== '' && ! str_starts_with($birthdate, '0000') ? (string) self::age($birthdate) : '',
                    'available_from' => ! empty($candidate['availablefrom']) ? JobPresenter::date((string) $candidate['availablefrom']) : __('immediately', 'wp-eazymatch'),
                    'description' => (string) ($candidate['description'] ?? ''),
                    'competences' => JobPresenter::competenceTree($detail['competences']),
                    'react_url' => Urls::react($candidate),
                ],
            ]),
        ];
    }

    public function hasAccess(): bool
    {
        return ! Options::bool('emol_cv_secure') || $this->session->isContact();
    }

    /** @param array<string, mixed> $candidate @return array<string, mixed> */
    private function item(array $candidate, int $index, bool $withDescription, int $maxDescription = 0): array
    {
        $person = is_array($candidate['Person'] ?? null) ? $candidate['Person'] : [];
        $picture = null;
        if (Options::bool('emol_cv_search_picture')) {
            $picture = ! empty($person['Picture']['content'])
                ? 'data:image/png;base64,' . preg_replace('/[^A-Za-z0-9+\/=]/', '', (string) $person['Picture']['content'])
                : Urls::asset('assets/img/blank-icon.png');
        }
        $description = (string) ($candidate['description'] ?? '');
        if ($maxDescription > 0) {
            $description = wp_strip_all_tags(substr($description, 0, $maxDescription));
        }

        return [
            'id' => (int) ($candidate['id'] ?? 0),
            'title' => (string) ($candidate['title'] ?? ''),
            'url' => Urls::cv($candidate),
            'react_url' => Urls::react($candidate),
            'parity' => $index % 2 === 0 ? 'emol-odd' : 'emol-even',
            'picture' => $picture,
            'city' => mb_strtoupper((string) ($person['Preferedaddress']['city'] ?? '')),
            'description' => $withDescription && ($maxDescription > 0 || Options::bool('emol_cv_search_desc')) ? $description : '',
        ];
    }

    private function noAccess(): string
    {
        return View::render('candidates/no-access', [
            'url' => Urls::companyRegistration(),
            'message' => Options::string('emol_react_cv_error_secure') ?: __('Log in or register as a company to view the profiles.', 'wp-eazymatch'),
        ]);
    }

    private static function age(string $birthdate): int
    {
        $date = date_create($birthdate);

        return $date !== false ? (int) $date->diff(date_create('today'))->y : 0;
    }
}
