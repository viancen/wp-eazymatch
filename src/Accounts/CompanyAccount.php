<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts;

use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Http\Request;
use EazyMatch\WordPress\Http\Response;
use EazyMatch\WordPress\Lists\Lists;
use EazyMatch\WordPress\Mutations\CompanyMutation;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Security\FormToken;
use EazyMatch\WordPress\Security\Uploads;
use EazyMatch\WordPress\View\View;

/**
 * Het bedrijfsaccount: /{emol_company_account_url}/{login|logout|edit|jobs|applications}.
 *
 * Wijzigingen in de bedrijfsgegevens gaan, net als in 7.x, als mutatie naar EazyMatch
 * (`company.addMutationData(…, 'company-update-naw')`) en worden daar goedgekeurd.
 */
final class CompanyAccount
{
    private const MUTATION = 'company-update-naw';

    public function __construct(private readonly Login $login)
    {
    }

    public function handle(string $action): Response
    {
        if ($action === 'login') {
            return $this->login->handle('company');
        }
        if ($action === 'logout') {
            return $this->login->logout();
        }
        if (! Plugin::session()->isContact()) {
            return $this->login->form('company');
        }

        return match ($action) {
            'edit' => $this->edit(),
            'jobs' => $this->jobs(),
            'applications' => $this->applications(),
            default => Response::redirect(Urls::companyAccount('edit')),
        };
    }

    private function edit(): Response
    {
        $api = Plugin::api();
        $company = $api->tryCall('company', 'getSummaryPrivateCompany');
        if (! is_array($company)) {
            return Response::page(__('Company details', 'wp-eazymatch'), View::render('forms/message', ['type' => 'error', 'message' => __('Your details cannot be loaded right now. Please try again later.', 'wp-eazymatch')]), 502, true);
        }
        $company['Contact'] = $api->tryCall('contact', 'getPrivate');

        $errors = [];
        if (Request::isPost() && Request::post('save') === '1') {
            if (! FormToken::verify('company-naw', Request::post('emol_token'))) {
                $errors['_form'] = __('Your session has expired. Please try again.', 'wp-eazymatch');
            } else {
                $logo = null;
                if (Uploads::present('logo')) {
                    $logo = Uploads::read('logo', Uploads::IMAGE);
                    if (is_string($logo)) {
                        $errors['logo'] = $logo;
                    }
                }
                if ($errors === []) {
                    try {
                        $api->call('company', 'addMutationData', [$this->mutation((int) $company['id'], is_array($logo) ? $logo : null), self::MUTATION]);

                        return Response::redirect(add_query_arg('saved', '1', Urls::companyAccount('edit')), 303);
                    } catch (ApiException) {
                        $errors['_form'] = __('Your changes could not be saved right now. Please try again later.', 'wp-eazymatch');
                    }
                }
            }
        }

        // Openstaande wijziging: toon die (zoals 7.x) met een melding.
        $pending = false;
        $mutation = $api->tryCall('company', 'getMutationData', [self::MUTATION, $company['id']]);
        if (is_array($mutation) && is_array($mutation['content'] ?? null) && $mutation['content'] !== []) {
            $pending = true;
            $content = $mutation['content'];
            foreach (['Addresses' => 'Preferedaddress', 'Emailaddresses' => 'Preferedemailaddress', 'Phonenumbers' => 'Preferedphonenumber'] as $list => $preferred) {
                if (is_array($content[$list] ?? null) && $content[$list] !== []) {
                    $content[$preferred] = $content[$list][0];
                }
                unset($content[$list]);
            }
            $company = self::merge($company, $content);
        }

        $lists = Plugin::get(Lists::class);
        $html = View::render('account/company', [
            'company' => $company,
            'sizes' => $lists->options('companySizes'),
            'branches' => $lists->options('branches'),
            'pending' => $pending,
            'saved' => Request::query('saved') === '1',
            'errors' => $errors,
            'token' => FormToken::create('company-naw'),
            'menu' => $this->menu('edit'),
            'accept' => Uploads::accept(Uploads::IMAGE),
        ]);

        return Response::page(__('Company details', 'wp-eazymatch'), $html, $errors === [] ? 200 : 422, true);
    }

    private function jobs(): Response
    {
        $jobs = Plugin::api()->tryCall('job', 'getPrivate', [], []);
        $today = wp_date('Ymd');
        $rows = [];
        foreach (is_array($jobs) ? $jobs : [] as $job) {
            $inRange = static fn (?string $from, ?string $to): bool => $from !== null && $from !== '' && gmdate('Ymd', (int) strtotime($from)) <= $today && ($to === null || $to === '' || gmdate('Ymd', (int) strtotime($to)) >= $today);
            $online = (int) ($job['active'] ?? 0) === 1 && (int) ($job['published'] ?? 0) === 1
                && $inRange($job['startdate'] ?? null, $job['enddate'] ?? null)
                && $inRange($job['startpublished'] ?? null, $job['endpublished'] ?? null);
            $rows[] = [
                'id' => (int) $job['id'],
                'name' => (string) ($job['name'] ?? ''),
                'start' => ! empty($job['startpublished']) ? wp_date('d-m-Y', (int) strtotime((string) $job['startpublished'])) : '-',
                'end' => ! empty($job['endpublished']) ? wp_date('d-m-Y', (int) strtotime((string) $job['endpublished'])) : '-',
                'online' => $online,
            ];
        }

        return Response::page(eazymatch_terms(__('Your {jobs}', 'wp-eazymatch')), View::render('account/company-jobs', ['rows' => $rows, 'menu' => $this->menu('jobs')]), 200, true);
    }

    private function applications(): Response
    {
        $mediations = Plugin::api()->tryCall('mediation', 'byCompanyPrivate', [], []);
        $rows = [];
        foreach (is_array($mediations) ? $mediations : [] as $mediation) {
            $rows[] = [
                'date' => ! empty($mediation['datemodified']) ? wp_date('d-m-Y H:i', (int) strtotime((string) $mediation['datemodified'])) : '',
                'applicant' => '(#' . (int) ($mediation['Applicant']['id'] ?? 0) . ') ' . (string) ($mediation['Applicant']['title'] ?? ''),
                'job' => '(#' . (int) ($mediation['Job']['id'] ?? 0) . ') ' . (string) ($mediation['Job']['name'] ?? ''),
                'status' => (string) ($mediation['Mediationphase']['name'] ?? '-'),
                'description' => (string) ($mediation['description'] ?? ''),
            ];
        }

        return Response::page(__('Applications and invitations', 'wp-eazymatch'), View::render('account/company-applications', ['rows' => $rows, 'menu' => $this->menu('applications')]), 200, true);
    }

    /** @return array<string, mixed> zoals `saveNAW()` in 7.x */
    private function mutation(int $companyId, ?array $logo): array
    {
        $mutation = new CompanyMutation();
        $mutation->setCompany($companyId, Request::post('name'), Request::postText('profile'), Request::post('companysize_id'), Request::post('branche_id'), Request::post('coc'));
        foreach (Request::postArray('address') as $address) {
            if (! is_array($address)) {
                continue;
            }
            $mutation->addAddress(
                $address['id'] ?? '',
                $address['province_id'] ?? '',
                $address['country_id'] ?? '',
                $address['region_id'] ?? '',
                $address['street'] ?? '',
                $address['housenumber'] ?? '',
                $address['extension'] ?? '',
                $address['zipcode'] ?? '',
                $address['city'] ?? '',
            );
        }
        $email = Request::postArray('email');
        $phone = Request::postArray('phonenumber');
        $mutation->addEmailaddress($email['id'] ?? '', $email['email'] ?? '');
        $mutation->addPhonenumber($phone['id'] ?? '', $phone['phonenumber'] ?? '');
        if ($logo !== null) {
            $mutation->setLogo($logo);
        }

        return $mutation->toArray();
    }

    /** @return list<array{label: string, url: string, current: bool}> */
    private function menu(string $current): array
    {
        return [
            ['label' => __('Company details', 'wp-eazymatch'), 'url' => Urls::companyAccount('edit'), 'current' => $current === 'edit'],
            // De pagina's jobs en applications bestaan (zoals in 7.x), maar staan niet in het menu: de rol
            // contact-website heeft in Core geen recht op job.getPrivate. Zie het verslag.
            ['label' => __('Log out', 'wp-eazymatch'), 'url' => Urls::companyAccount('logout'), 'current' => false],
        ];
    }

    /** `array_merge_recursive_distinct` uit 7.x. @param array<mixed> $a @param array<mixed> $b @return array<mixed> */
    private static function merge(array $a, array $b): array
    {
        foreach ($b as $key => $value) {
            $a[$key] = is_array($value) && isset($a[$key]) && is_array($a[$key]) ? self::merge($a[$key], $value) : $value;
        }

        return $a;
    }
}
