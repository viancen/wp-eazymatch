<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Forms\Apply;

use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Forms\Field;
use EazyMatch\WordPress\Forms\FormState;
use EazyMatch\WordPress\Http\Request;
use EazyMatch\WordPress\Http\Response;
use EazyMatch\WordPress\Jobs\JobRepository;
use EazyMatch\WordPress\Mutations\ApplicantMutation;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Security\Altcha;
use EazyMatch\WordPress\Security\Uploads;
use EazyMatch\WordPress\Session\VisitorSession;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\View\View;

/**
 * Het sollicitatieformulier (op een vacature of open) en de verwerking ervan.
 *
 * - Anoniem: `applicant.subscription` met dezelfde gegevens als 7.x, plus `processDirectly`.
 * - Ingelogde kandidaat: `applicant.applyToJob`. In 7.x liep dat vast (formulier zonder e-mailveld werd
 *   afgekeurd en de weergave gebruikte `$this` buiten een klasse).
 */
final class ApplyForm
{
    public const FORM_ID = 'emol-apply-form';

    /** @var array<int, array<string, mixed>|null> */
    private array $jobs = [];

    /** Inhoud voor [eazymatch view="apply"] en de virtuele sollicitatiepagina. */
    public function render(int $jobId, ?FormState $state = null): string
    {
        $job = $this->job($jobId);
        if ($jobId > 0 && $job === null) {
            return View::render('jobs/not-found', ['search_url' => Urls::jobSearch(), 'message' => Options::string('emol_job_offline')]);
        }

        $segments = array_filter(explode('/', (string) wp_parse_url(sanitize_text_field(wp_unslash((string) ($_SERVER['REQUEST_URI'] ?? ''))), PHP_URL_PATH)));
        if (in_array('success', $segments, true)) {
            return View::render('forms/message', ['type' => 'success', 'message' => Options::string('emol_apply_success') ?: __('Thank you for your application.', 'wp-eazymatch')]);
        }
        if (in_array('unsuccess', $segments, true)) {
            return View::render('forms/message', ['type' => 'error', 'message' => __('Something went wrong with your application. Please try again.', 'wp-eazymatch')]);
        }

        $state ??= new FormState(['firstname' => Request::query('first_name'), 'lastname' => Request::query('last_name'), 'email' => Request::query('email_address')]);
        if (Request::query('error') === 'true' && ! $state->hasErrors()) {
            $state->addError('_form', __('Your application could not be sent. Please check the form and try again.', 'wp-eazymatch'));
        }

        return View::render('forms/form', [
            'form_id' => self::FORM_ID,
            'wrapper_id' => 'emol-form-apply',
            'action' => Urls::submitApplication(),
            'hidden' => ['job_id' => $job !== null ? (string) $job['id'] : '', 'EMOL_apply' => '1'],
            'fields' => $this->fields(),
            'state' => $state,
            'submit' => __('Send application', 'wp-eazymatch'),
            'intro' => $this->intro($job),
            'altcha_url' => $this->session()->isApplicant() ? null : Plugin::get(Altcha::class)->challengeUrl(),
            'back' => true,
        ]);
    }

    /** Titel van de (virtuele) sollicitatiepagina. */
    public function title(int $jobId): string
    {
        $job = $this->job($jobId);
        if ($job === null) {
            return eazymatch_terms(__('Open application', 'wp-eazymatch'));
        }

        /* translators: %s: job name */
        return sprintf(__('Apply for "%s"', 'wp-eazymatch'), (string) $job['name']);
    }

    /** Verwerkt een verzonden formulier (`/em-submit-subscription`). */
    public function handle(): Response
    {
        if (! Request::isPost() || ! Request::has('EMOL_apply')) {
            return Response::redirect(Urls::applyFailed());
        }

        $jobId = (int) Request::post('job_id');
        $state = new FormState(Request::allPost());

        // Honeypot ingevuld: doen alsof het gelukt is, niets doorsturen.
        if (Request::post('emol_website') !== '') {
            return Response::redirect(Urls::applySuccess($jobId), 303);
        }

        if ($this->session()->isApplicant()) {
            return $this->applyAsCandidate($jobId, $state);
        }

        $fields = $this->fields();
        $state->validate($fields);
        if (! Plugin::get(Altcha::class)->verifyRequest()) {
            $state->addError('altcha', __('Please confirm that you are not a robot.', 'wp-eazymatch'));
        }
        $documents = $this->documents($fields, $state);
        if ($state->hasErrors()) {
            return $this->failed($jobId, $state, 422);
        }

        try {
            Plugin::api()->call('applicant', 'subscription', [$this->subscription($jobId, $documents)]);
        } catch (ApiException) {
            $state->addError('_form', __('Your application could not be sent right now. Please try again later.', 'wp-eazymatch'));

            return $this->failed($jobId, $state, 502);
        }

        /** Na een geslaagde sollicitatie (anoniem). */
        do_action('eazymatch_application_sent', $jobId);

        return Response::redirect(Urls::applySuccess($jobId), 303);
    }

    /**
     * De gegevens voor `applicant.subscription`, zoals 7.x ze opbouwde.
     *
     * @param array<string, array{name: string, type: string, content: string}> $documents
     *
     * @return array<string, mixed>
     */
    private function subscription(int $jobId, array $documents): array
    {
        $birthdate = null;
        if (Request::post('birthdate-year') !== '') {
            $birthdate = sprintf('%04d-%02d-%02d', (int) Request::post('birthdate-year'), (int) Request::post('birthdate-month'), (int) Request::post('birthdate-day'));
        }

        $mutation = new ApplicantMutation();
        $mutation->setPerson(
            Request::post('firstname'),
            Request::post('middlename'),
            Request::post('lastname'),
            $birthdate,
            Request::post('email'),
            Request::post('password'),
            Request::post('gender'),
            Request::post('ssn'),
            Request::post('nationality_id'),
            Request::post('managercompany_id'),
        );
        $today = wp_date('Ymd');
        $mutation->setApplicant(
            $today,
            $today,
            Request::post('title'),
            Request::post('healthcarereference'),
            Request::post('linkedInrequest'),
            Request::post('contactvia'),
            Request::post('maritalstatus_id'),
            Request::post('searchlocation'),
            Request::post('salary'),
            Request::post('availablehours'),
        );

        if (Request::post('street') !== '') {
            $mutation->addAddress(null, Request::post('country_id'), null, Request::post('street'), Request::post('housenumber'), Request::post('extension'), Request::post('zipcode'), Request::post('city'));
        } elseif (Request::post('zipcode') !== '') {
            $found = Plugin::api()->tryCall('tool', 'getAddressByZipcode', [Request::post('zipcode')]);
            $found = is_array($found) ? $found : [];
            $mutation->addAddress($found['province_id'] ?? null, $found['country_id'] ?? null, $found['region_id'] ?? null, $found['street'] ?? null, Request::post('housenumber'), Request::post('extension'), $found['zipcode'] ?? null, $found['city'] ?? null);
        }

        $mutation->addEmailaddress(Request::post('email'));
        // Zoals 7.x: alleen weglaten als het veld uitdrukkelijk uit staat.
        if (Options::get('emol_frm_app_phone', false) !== '') {
            $mutation->addPhonenumber(Request::post('phonenumber'));
        }
        if (Options::get('emol_frm_app_phone2', false) !== '') {
            $mutation->addPhonenumber(Request::post('phonenumber2'));
        }
        if (Options::get('emol_frm_app_schoolingtype_id', false) !== '' && is_numeric(Request::post('schoolingtype_id'))) {
            $mutation->addSchooling(Request::post('schoolingtype_id'));
        }

        if (isset($documents['cv'])) {
            $mutation->setCv($documents['cv']);
        }
        if (isset($documents['picture'])) {
            $mutation->setPicture($documents['picture']);
        }

        foreach (ApplyFields::competenceGroups() as $group) {
            $name = 'competence' . (int) $group['competence_id'];
            $values = Request::postList($name);
            if ($values === [] && Request::post($name) !== '') {
                $values = [Request::post($name)];
            }
            foreach ($values as $value) {
                $mutation->addCompetence($value);
            }
        }

        $host = Request::host();
        $motivation = nl2br(Request::postText('motivation')) . '<br /><br />(' . $host . ')';
        $mutation->setApplication($jobId > 0 ? (string) $jobId : '', $motivation, $host); // 7.x stuurde '' voor een open sollicitatie

        $data = $mutation->toArray();
        $data['processDirectly'] = Options::get('emol_apply_process_directly', false);

        /** Filtert de inschrijving voordat die naar EazyMatch gaat. */
        return (array) apply_filters('eazymatch_application_data', $data, $jobId);
    }

    private function applyAsCandidate(int $jobId, FormState $state): Response
    {
        $motivation = ApplyFields::motivation();
        if ($motivation !== null) {
            $state->validate([$motivation]);
        }
        if ($state->hasErrors()) {
            return $this->failed($jobId, $state, 422);
        }
        try {
            Plugin::api()->call('applicant', 'applyToJob', [$jobId > 0 ? (string) $jobId : null, $this->session()->get('applicant_id'), nl2br(Request::postText('motivation')), true]);
        } catch (ApiException) {
            $state->addError('_form', __('Your application could not be sent right now. Please try again later.', 'wp-eazymatch'));

            return $this->failed($jobId, $state, 502);
        }

        return Response::redirect(Urls::applySuccess($jobId), 303);
    }

    /**
     * Leest de bestanden in; fouten komen in de state.
     *
     * @param list<Field> $fields
     *
     * @return array<string, array{name: string, type: string, content: string}>
     */
    private function documents(array $fields, FormState $state): array
    {
        $documents = [];
        foreach ($fields as $field) {
            if ($field->type !== 'file') {
                continue;
            }
            if (! Uploads::present($field->name)) {
                if ($field->required) {
                    $state->addError($field->name, __('Please choose a file.', 'wp-eazymatch'));
                }
                continue;
            }
            $document = Uploads::read($field->name, $field->name === 'picture' ? Uploads::IMAGE : Uploads::DOCUMENT);
            if (is_string($document)) {
                $state->addError($field->name, $document);
            } else {
                $documents[$field->name] = $document;
            }
        }

        return $documents;
    }

    private function failed(int $jobId, FormState $state, int $status): Response
    {
        return Response::page($this->title($jobId), $this->render($jobId, $state), $status, true);
    }

    /** @return list<Field> */
    private function fields(): array
    {
        if ($this->session()->isApplicant()) {
            $fields = [];
        } else {
            $fields = Plugin::get(ApplyFields::class)->anonymous();
        }
        $motivation = ApplyFields::motivation();
        if ($motivation !== null) {
            $fields[] = $motivation;
        }

        return $fields;
    }

    /** @param array<string, mixed>|null $job */
    private function intro(?array $job): string
    {
        $html = '';
        if ($job !== null && trim((string) ($job['description'] ?? '')) !== '') {
            $html .= '<p id="emol-apply-job-summary" class="emol-form__intro">'
                . esc_html(eazymatch_terms(__('You are applying for the {job}:', 'wp-eazymatch')))
                . ' <strong>' . esc_html((string) $job['name']) . '</strong></p>';
        }

        if ($this->session()->isApplicant()) {
            $summary = Plugin::api()->tryCall('applicant', 'getSummaryPrivate');
            $mediations = Plugin::api()->tryCall('mediation', 'byApplicantPrivate');
            if ($job !== null && is_array($mediations)) {
                foreach ($mediations as $mediation) {
                    if ((string) ($mediation['job_id'] ?? '') === (string) $job['id']) {
                        $html .= '<div id="emol_warning_already_applyed" class="emol-notice emol-notice--warning">' . wp_kses_post(Options::string('emol_warning_already_applyed') ?: eazymatch_terms(__('You have already applied for this {job}.', 'wp-eazymatch'))) . '</div>';
                        break;
                    }
                }
            }
            if (is_array($summary)) {
                $html .= '<p class="emol-form__applicant emol-label-row">' . esc_html__('Applying as', 'wp-eazymatch') . ' <strong>' . esc_html((string) ($summary['Person']['fullname'] ?? '')) . '</strong></p>';
            }
        }

        return $html;
    }

    /** @return array<string, mixed>|null */
    private function job(int $jobId): ?array
    {
        if ($jobId <= 0) {
            return null;
        }

        return $this->jobs[$jobId] ??= Plugin::get(JobRepository::class)->find($jobId);
    }

    private function session(): VisitorSession
    {
        return Plugin::session();
    }
}
