<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Forms\Company;

use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Forms\Field;
use EazyMatch\WordPress\Forms\FormState;
use EazyMatch\WordPress\Http\Request;
use EazyMatch\WordPress\Http\Response;
use EazyMatch\WordPress\Mutations\CompanyMutation;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Security\Altcha;
use EazyMatch\WordPress\Security\FormToken;
use EazyMatch\WordPress\Security\Uploads;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\View\View;

/**
 * Het bedrijfsformulier van 7.x ("react"): een bedrijf schrijft zich in, meldt eventueel een vacature aan
 * (naam + document) en reageert optioneel op een kandidaat uit de cv-database.
 *
 * - Anoniem: `company.subscription` met bedrijf, contactpersoon, vacature en reactie.
 * - Ingelogde contactpersoon: `company.reactToApplicant(vacature, contact, kandidaat, bericht, true)`.
 *
 * Velden en verplichting: EazyMatch › Formulieren, deel Bedrijven (`emol_frm_com_*`).
 */
final class CompanyForm
{
    public const FORM_ID = 'emol-react-form';

    public function render(int $applicantId, ?FormState $state = null): string
    {
        $segments = array_filter(explode('/', (string) wp_parse_url(sanitize_text_field(wp_unslash((string) ($_SERVER['REQUEST_URI'] ?? ''))), PHP_URL_PATH)));
        if (in_array('success', $segments, true)) {
            return View::render('forms/message', ['type' => 'success', 'message' => Options::string('emol_react_success') ?: __('Thank you for your registration.', 'wp-eazymatch')]);
        }
        if (in_array('unsuccess', $segments, true)) {
            return View::render('forms/message', ['type' => 'error', 'message' => __('Your registration failed. Please contact us.', 'wp-eazymatch')]);
        }

        $loggedIn = Plugin::session()->isContact();
        $hidden = ['applicantId' => (string) $applicantId, 'EMOL_react' => '1'];
        if ($loggedIn) {
            $hidden['emol_token'] = FormToken::create('company-react');
        }

        return View::render('forms/form', [
            'form_id' => self::FORM_ID,
            'wrapper_id' => 'emol-form-react',
            'action' => self::action($applicantId),
            'hidden' => $hidden,
            'fields' => $loggedIn ? $this->contactFields() : $this->anonymousFields(),
            'state' => $state ?? new FormState(),
            'submit' => __('Send request', 'wp-eazymatch'),
            'intro' => '',
            'altcha_url' => $loggedIn || Plugin::session()->isApplicant() ? null : Plugin::get(Altcha::class)->challengeUrl(),
            'back' => false,
        ]);
    }

    public function title(int $applicantId): string
    {
        return $applicantId > 0 ? eazymatch_terms(__('Respond to {applicant}', 'wp-eazymatch')) : eazymatch_terms(__('Register your {company}', 'wp-eazymatch'));
    }

    /** Verwerkt het formulier (POST naar de reactie-URL). */
    public function handle(int $applicantId): Response
    {
        $applicantId = Request::has('applicantId') && is_numeric(Request::post('applicantId')) ? (int) Request::post('applicantId') : $applicantId;
        $state = new FormState(Request::allPost());

        if (Request::post('emol_website') !== '') {
            return Response::redirect(Urls::reactResult($applicantId, true), 303);
        }

        if (Plugin::session()->isContact()) {
            return $this->reactAsContact($applicantId, $state);
        }

        $fields = $this->anonymousFields();
        $state->validate($fields);
        if (! Plugin::session()->isApplicant() && ! Plugin::get(Altcha::class)->verifyRequest()) {
            $state->addError('altcha', __('Please confirm that you are not a robot.', 'wp-eazymatch'));
        }
        $logo = $this->upload('logo', Uploads::IMAGE, $fields, $state);
        $jobDocument = $this->upload('jobDocument', Uploads::DOCUMENT, $fields, $state);
        if ($state->hasErrors()) {
            return Response::page($this->title($applicantId), $this->render($applicantId, $state), 422, true);
        }

        try {
            Plugin::api()->call('company', 'subscription', [$this->subscription($applicantId, $logo, $jobDocument)]);
        } catch (ApiException) {
            $state->addError('_form', __('Your request could not be sent right now. Please try again later.', 'wp-eazymatch'));

            return Response::page($this->title($applicantId), $this->render($applicantId, $state), 502, true);
        }

        /** Na een geslaagde inschrijving van een bedrijf. */
        do_action('eazymatch_company_registered', $applicantId);

        return Response::redirect(Urls::reactResult($applicantId, true), 303);
    }

    /**
     * @param array{name: string, type: string, content: string}|null $logo
     * @param array{name: string, type: string, content: string}|null $jobDocument
     *
     * @return array<string, mixed>
     */
    private function subscription(int $applicantId, ?array $logo, ?array $jobDocument): array
    {
        $mutation = new CompanyMutation();
        $mutation->setCompany(null, Request::post('name'), Request::postText('profile'), Request::post('companysize_id'), Request::post('branche_id'), Request::post('coc'));

        if (Request::post('street') !== '') {
            $mutation->addAddress(null, null, null, null, Request::post('street'), Request::post('housenumber'), Request::post('extension'), Request::post('zipcode'), Request::post('city'));
        } elseif (Request::post('zipcode') !== '') {
            $found = Plugin::api()->tryCall('tool', 'getAddressByZipcode', [Request::post('zipcode')]);
            $found = is_array($found) ? $found : [];
            $mutation->addAddress(null, $found['province_id'] ?? null, $found['country_id'] ?? null, $found['region_id'] ?? null, $found['street'] ?? null, Request::post('housenumber'), Request::post('extension'), $found['zipcode'] ?? null, $found['city'] ?? null);
        }

        $birthdate = null;
        if (Request::post('birthdate-year') !== '') {
            $birthdate = sprintf('%04d-%02d-%02d', (int) Request::post('birthdate-year'), (int) Request::post('birthdate-month'), (int) Request::post('birthdate-day'));
        }
        $mutation->setPerson(Request::post('firstname'), Request::post('middlename'), Request::post('lastname'), $birthdate, Request::post('email'), Request::post('password'), Request::post('gender'));
        $mutation->setContact(Request::post('department'));
        $mutation->addEmailaddress(null, Request::post('email'));
        $mutation->addPhonenumber(null, Request::post('phonenumber'));

        if ($logo !== null) {
            $mutation->setLogo($logo);
        }
        if ($jobDocument !== null) {
            $mutation->setJob(Request::post('jobName'), $jobDocument);
        } elseif (Request::has('jobName')) {
            $mutation->setJob(Request::post('jobName'), []);
        }

        $host = Request::host();
        $mutation->setApplication(null, $applicantId > 0 ? (string) $applicantId : '0', Request::postText('motivation'), $host);

        /** Filtert de inschrijving van een bedrijf voordat die naar EazyMatch gaat. */
        return (array) apply_filters('eazymatch_company_registration_data', $mutation->toArray(), $applicantId);
    }

    private function reactAsContact(int $applicantId, FormState $state): Response
    {
        if (! FormToken::verify('company-react', Request::post('emol_token'))) {
            $state->addError('_form', __('Your session has expired. Please try again.', 'wp-eazymatch'));

            return Response::page($this->title($applicantId), $this->render($applicantId, $state), 403, true);
        }
        $success = false;
        try {
            $success = (bool) Plugin::api()->call('company', 'reactToApplicant', [
                Request::post('jobId'),
                Plugin::session()->get('contact_id'),
                (string) $applicantId,
                Request::postText('motivation'),
                true,
            ]);
        } catch (ApiException) {
            $success = false;
        }

        return Response::redirect(Urls::reactResult($applicantId, $success), 303);
    }

    /** @return list<Field> */
    private function anonymousFields(): array
    {
        $fields = [];
        $set = static fn (string $key): mixed => Options::get('emol_frm_com_' . $key, '');
        $add = static function (string $key, callable $make) use (&$fields, $set): void {
            $setting = $set($key);
            if (Field::visible($setting)) {
                $fields[] = $make(Field::required($setting));
            }
        };

        $fields[] = new Field('gender', 'radios', __('Salutation', 'wp-eazymatch'), false, ['m' => __('Mr.', 'wp-eazymatch'), 'f' => __('Ms.', 'wp-eazymatch')], row: 'emol-gender-row');
        $add('cname', static fn (bool $r) => new Field('name', 'text', __('Company name', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'organization'], id: 'name', row: 'emol-companyname-row'));

        if (Field::visible($set('name'))) {
            $required = Field::required($set('name'));
            $fields[] = new Field('firstname', 'text', __('First name', 'wp-eazymatch'), $required, attributes: ['autocomplete' => 'given-name'], row: 'emol-firstname-row');
            $fields[] = new Field('', 'group', __('Middle name and last name', 'wp-eazymatch'), row: 'emol-lastname-row', children: [
                new Field('middlename', 'text', __('Middle name', 'wp-eazymatch'), false, attributes: ['autocomplete' => 'additional-name'], width: 'small'),
                new Field('lastname', 'text', __('Last name', 'wp-eazymatch'), $required, attributes: ['autocomplete' => 'family-name']),
            ]);
        } else {
            $add('firstname', static fn (bool $r) => new Field('firstname', 'text', __('First name', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'given-name'], row: 'emol-firstname-row'));
            $add('middlename', static fn (bool $r) => new Field('middlename', 'text', __('Middle name', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'additional-name'], row: 'emol-middlename-row'));
            $add('lastname', static fn (bool $r) => new Field('lastname', 'text', __('Last name', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'family-name'], row: 'emol-lastname-row'));
        }

        if (Field::visible($set('addr'))) {
            $required = Field::required($set('addr'));
            $fields[] = new Field('', 'group', __('Address', 'wp-eazymatch'), row: 'emol-address-row', children: [
                new Field('zipcode', 'text', __('Postcode', 'wp-eazymatch'), $required, attributes: ['autocomplete' => 'postal-code', 'minlength' => '6'], width: 'small'),
                new Field('housenumber', 'text', __('House number', 'wp-eazymatch'), false, width: 'small'),
                new Field('extension', 'text', __('Addition', 'wp-eazymatch'), false, width: 'small'),
            ]);
        } else {
            $add('street', static fn (bool $r) => new Field('street', 'text', __('Street', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'address-line1'], row: 'emol-street-row'));
            $add('housenr', static fn (bool $r) => new Field('housenumber', 'text', __('House number', 'wp-eazymatch'), $r, row: 'emol-housenumber-row', width: 'small'));
            $add('extension', static fn (bool $r) => new Field('extension', 'text', __('Addition', 'wp-eazymatch'), $r, row: 'emol-extension-row', width: 'small'));
            $add('zipcode', static fn (bool $r) => new Field('zipcode', 'text', __('Postcode', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'postal-code'], row: 'emol-zipcode-row', width: 'small'));
            $add('city', static fn (bool $r) => new Field('city', 'text', __('City', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'address-level2'], row: 'emol-city-row'));
        }

        $add('email', static fn (bool $r) => new Field('email', 'email', __('Email address', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'email'], row: 'emol-email-row'));
        $add('phone', static fn (bool $r) => new Field('phonenumber', 'tel', __('Phone number', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'tel'], row: 'emol-phone-row'));
        $add('dept', static fn (bool $r) => new Field('department', 'text', __('Department', 'wp-eazymatch'), $r, row: 'emol-department-row'));
        $add('coc', static fn (bool $r) => new Field('coc', 'text', __('Chamber of Commerce number', 'wp-eazymatch'), $r, attributes: ['inputmode' => 'numeric'], row: 'emol-coc-row'));
        $add('job', static fn (bool $r) => new Field('', 'group', eazymatch_terms(__('{Job}', 'wp-eazymatch')), row: 'emol-jobName-row', children: [
            new Field('jobName', 'text', __('Which position do you offer?', 'wp-eazymatch'), $r),
            new Field('jobDocument', 'file', eazymatch_terms(__('{Job} document', 'wp-eazymatch')), false, attributes: ['accept' => Uploads::accept(Uploads::DOCUMENT)]),
        ]));
        $add('logo', static fn (bool $r) => new Field('logo', 'file', __('Company logo (at least 200px wide)', 'wp-eazymatch'), $r, attributes: ['accept' => Uploads::accept(Uploads::IMAGE)], row: 'emol-logo-row'));
        $fields[] = new Field('motivation', 'textarea', __('Details of your request', 'wp-eazymatch'), false, row: 'emol-motivation-row');

        return $fields;
    }

    /** Ingelogde contactpersoon: kies een eigen vacature en schrijf een bericht. @return list<Field> */
    private function contactFields(): array
    {
        $summary = Plugin::api()->tryCall('company', 'getSummaryPrivate');
        $jobs = Plugin::api()->tryCall('job', 'getPublishedByCompany', [Plugin::session()->get('company_id'), []]);
        $fields = [];
        if (is_array($summary)) {
            $fields[] = new Field('', 'display', '', row: 'emol-reactonbehalf-row', html: esc_html((string) ($summary['Person']['fullname'] ?? '')) . ' ' . esc_html__('on behalf of', 'wp-eazymatch') . ' ' . esc_html(ucfirst((string) ($summary['Company']['name'] ?? ''))));
        }
        $options = [];
        foreach (is_array($jobs) ? $jobs : [] as $job) {
            $options[(string) $job['id']] = (string) $job['name'];
        }
        if ($options !== []) {
            $fields[] = new Field('jobId', 'select', eazymatch_terms(__('{Job}', 'wp-eazymatch')), true, $options, row: 'emol-jobitem-row');
        }
        $fields[] = new Field('motivation', 'textarea', __('Details of your request', 'wp-eazymatch'), false, row: 'emol-motivation-row');

        return $fields;
    }

    /**
     * @param list<Field> $fields
     *
     * @return array{name: string, type: string, content: string}|null
     */
    private function upload(string $name, string $kind, array $fields, FormState $state): ?array
    {
        $field = null;
        foreach ($fields as $candidate) {
            foreach ($candidate->inputs() as $input) {
                if ($input->name === $name) {
                    $field = $input;
                }
            }
        }
        if ($field === null || ! Uploads::present($name)) {
            if ($field !== null && $field->required) {
                $state->addError($name, __('Please choose a file.', 'wp-eazymatch'));
            }

            return null;
        }
        $document = Uploads::read($name, $kind);
        if (is_string($document)) {
            $state->addError($name, $document);

            return null;
        }

        return $document;
    }

    private static function action(int $applicantId): string
    {
        return Urls::trailing(Urls::home(Options::slug('emol_react_url_cv') . '/' . $applicantId . '/' . ($applicantId > 0 ? 'react' : 'open')));
    }
}
