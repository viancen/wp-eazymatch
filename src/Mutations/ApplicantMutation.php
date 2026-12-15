<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Mutations;

/**
 * De inschrijving van een kandidaat zoals `applicant.subscription` die verwacht. De opbouw is exact die van
 * `emol_ApplicantMutation` uit 7.x; Core en de webaanmeldingen rekenen op deze vorm.
 */
final class ApplicantMutation
{
    /** @var array<string, mixed> */
    private array $applicant = [];

    /** @var array<string, mixed> */
    private array $person = [];

    /** @var list<array<string, mixed>> */
    private array $addresses = [];

    /** @var list<array<string, mixed>> */
    private array $emailaddresses = [];

    /** @var list<array<string, mixed>> */
    private array $phonenumbers = [];

    /** @var list<array<string, mixed>> */
    private array $schooling = [];

    /** @var list<array{id: int|string}> */
    private array $competences = [];

    /** @var array<string, array{name: string, type: string, content: string}>|null */
    private ?array $documents = null;

    /** @var array<string, mixed>|null */
    private ?array $application = null;

    public function setApplicant(
        mixed $intakedate = null,
        mixed $availablefrom = null,
        mixed $title = null,
        mixed $healthcarereference = null,
        mixed $linkedinrequesttoken = null,
        mixed $contactvia = null,
        mixed $maritalstatusId = null,
        mixed $searchlocation = null,
        mixed $salary = null,
        mixed $availablehours = null,
    ): void {
        $this->applicant = [
            'id' => null,
            'intakedate' => $intakedate,
            'availablefrom' => $availablefrom,
            'availableto' => null,
            'title' => $title,
            'healthcarereference' => $healthcarereference,
            'linkedinrequesttoken' => $linkedinrequesttoken,
            'contactvia' => $contactvia,
            'maritalstatus_id' => $maritalstatusId,
            'searchlocation' => $searchlocation,
            'salary' => $salary,
            'availablehours' => is_numeric($availablehours) ? $availablehours : null,
        ];
    }

    public function setPerson(
        mixed $firstname = null,
        mixed $middlename = null,
        mixed $lastname = null,
        ?string $birthdate = null,
        mixed $username = null,
        mixed $password = null,
        mixed $gender = null,
        mixed $ssn = null,
        mixed $nationalityId = null,
        mixed $managercompanyId = null,
    ): void {
        if ($birthdate !== null && $birthdate !== '') {
            $time = strtotime($birthdate);
            $birthdate = $time !== false ? gmdate('Ymd', $time) : null;
        }
        $this->person = [
            'id' => null,
            'managercompany_id' => $managercompanyId,
            'nationality_id' => $nationalityId,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'middlename' => $middlename,
            'birthdate' => $birthdate === '' ? null : $birthdate,
            'username' => $username,
            'ssn' => $ssn,
            'password' => str_replace('**********', '', (string) $password),
            'gender' => $gender,
        ];
    }

    public function addAddress(mixed $provinceId, mixed $countryId, mixed $regionId, mixed $street, mixed $housenumber, mixed $extension, mixed $zipcode, mixed $city): void
    {
        $this->addresses[] = [
            'id' => self::tempId(),
            'addresstype_id' => null,
            'province_id' => $provinceId,
            'country_id' => $countryId,
            'region_id' => $regionId,
            'street' => $street,
            'housenumber' => $housenumber,
            'extension' => $extension,
            'zipcode' => $zipcode,
            'city' => $city,
        ];
    }

    public function addEmailaddress(mixed $email): void
    {
        $this->emailaddresses[] = ['id' => self::tempId(), 'emailtype_id' => null, 'email' => $email];
    }

    public function addPhonenumber(mixed $phonenumber): void
    {
        $this->phonenumbers[] = ['id' => self::tempId(), 'phonenumbertype_id' => null, 'phonenumber' => $phonenumber];
    }

    /** Hoogste opleiding. Zoals 7.x: alleen het type (instituut ging nooit mee). */
    public function addSchooling(int|string $schoolingtypeId): void
    {
        $this->schooling[] = ['schoolingtype_id' => $schoolingtypeId, 'degree' => null, 'startdate' => null, 'enddate' => null];
    }

    public function addCompetence(mixed $competenceId): void
    {
        if (is_numeric($competenceId) && $competenceId > 0) {
            $this->competences[] = ['id' => $competenceId];
        }
    }

    /** @param array{name: string, type: string, content: string} $document */
    public function setCv(array $document): void
    {
        $this->documents['CV'] = $document;
    }

    /** @param array{name: string, type: string, content: string} $document */
    public function setPicture(array $document): void
    {
        $this->documents['Picture'] = $document;
    }

    public function setApplication(mixed $jobId, string $motivation, string $url): void
    {
        $this->application = ['job_id' => $jobId, 'motivation' => $motivation, 'url' => $url];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $person = $this->person;
        $person['Addresses'] = $this->addresses;
        $person['Preferedaddress'] = $this->addresses[0] ?? [];
        $person['Emailaddresses'] = $this->emailaddresses;
        $person['Preferedemailaddress'] = $this->emailaddresses[0] ?? [];
        $person['Phonenumbers'] = $this->phonenumbers;
        $person['Preferedphonenumber'] = $this->phonenumbers[0] ?? [];
        $person['Identifications'] = [];
        $person['Bankaccounts'] = [];

        $applicant = $this->applicant;
        $applicant['Person'] = $person;

        return [
            'Applicant' => $applicant,
            'Profile' => [
                'Condition' => [],
                'Skill' => [],
                'Onlineprofile' => [],
                'Experience' => [],
                'Schooling' => $this->schooling,
                'Competence' => $this->competences,
            ],
            'Documents' => $this->documents,
            'Application' => $this->application,
        ];
    }

    /** Tijdelijk negatief id om het voorkeursadres te koppelen (zoals 7.x). */
    private static function tempId(): int
    {
        return random_int(-99999, -1);
    }
}
