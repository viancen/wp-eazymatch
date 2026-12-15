<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Mutations;

/**
 * Een bedrijf met contactpersoon (en eventueel een vacature en een reactie op een kandidaat) zoals
 * `company.subscription` en `company.addMutationData` die verwachten. Gelijk aan `emol_CompanyMutation`
 * uit 7.x.
 */
final class CompanyMutation
{
    /** @var array<string, mixed> */
    private array $company = [];

    /** @var array<string, mixed>|null */
    private ?array $person = null;

    /** @var array<string, mixed>|null */
    private ?array $contact = null;

    /** @var list<array<string, mixed>> */
    private array $addresses = [];

    /** @var list<array<string, mixed>> */
    private array $emailaddresses = [];

    /** @var list<array<string, mixed>> */
    private array $phonenumbers = [];

    /** @var array<string, mixed>|null */
    private ?array $job = null;

    /** @var array<string, mixed>|null */
    private ?array $application = null;

    public function setCompany(mixed $companyId, mixed $name, mixed $profile, mixed $companysizeId, mixed $brancheId, mixed $coc): void
    {
        $this->company = [
            'id' => $companyId,
            'name' => $name,
            'profile' => $profile,
            'companysize_id' => $companysizeId,
            'branche_id' => $brancheId,
            'coc' => $coc,
        ];
    }

    public function setPerson(mixed $firstname, mixed $middlename, mixed $lastname, ?string $birthdate, mixed $username, mixed $password, mixed $gender): void
    {
        $date = null;
        if ($birthdate !== null && $birthdate !== '') {
            $time = strtotime($birthdate);
            $date = $time !== false ? gmdate('Ymd', $time) : null;
        }
        $this->person = [
            'id' => null,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'middlename' => $middlename,
            'birthdate' => $date,
            'username' => $username,
            'password' => str_replace('**********', '', (string) $password),
            'gender' => $gender,
        ];
    }

    public function setContact(mixed $department): void
    {
        $this->contact = ['id' => null, 'department' => $department];
    }

    /** `$id === null` geeft een tijdelijk negatief id; een bestaand adres houdt zijn id. */
    public function addAddress(mixed $id, mixed $provinceId, mixed $countryId, mixed $regionId, mixed $street, mixed $housenumber, mixed $extension, mixed $zipcode, mixed $city): void
    {
        $this->addresses[] = [
            'id' => $id ?? self::tempId(),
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

    public function addEmailaddress(mixed $id, mixed $email): void
    {
        $this->emailaddresses[] = ['id' => $id ?? self::tempId(), 'emailtype_id' => null, 'email' => $email];
    }

    public function addPhonenumber(mixed $id, mixed $phonenumber): void
    {
        $this->phonenumbers[] = ['id' => $id ?? self::tempId(), 'phonenumbertype_id' => null, 'phonenumber' => $phonenumber];
    }

    /** @param array{name?: string, type?: string, content?: string} $document */
    public function setJob(mixed $name, array $document = []): void
    {
        $this->job = ['name' => $name, 'document' => $document];
    }

    /** @param array{name: string, type: string, content: string} $document */
    public function setLogo(array $document): void
    {
        $this->company['Logo'] = $document;
    }

    public function setApplication(mixed $jobId, mixed $applicantId, string $motivation, string $url): void
    {
        $this->application = ['job_id' => $jobId, 'applicant_id' => $applicantId, 'motivation' => $motivation, 'url' => $url];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $company = $this->company;
        $company['Addresses'] = $this->addresses;
        $company['Emailaddresses'] = $this->emailaddresses;
        $company['Phonenumbers'] = $this->phonenumbers;
        if (isset($this->addresses[0]['id'])) {
            $company['preferedaddres_id'] = $this->addresses[0]['id']; // sic: zo heet het veld in Core
        }
        if (isset($this->emailaddresses[0]['id'])) {
            $company['preferedemailaddress_id'] = $this->emailaddresses[0]['id'];
        }
        if (isset($this->phonenumbers[0]['id'])) {
            $company['preferedphonenumber_id'] = $this->phonenumbers[0]['id'];
        }
        $contact = $this->contact;
        $contact['Person'] = $this->person;

        return array_merge($company, ['Contact' => $contact, 'Job' => $this->job, 'Application' => $this->application]);
    }

    private static function tempId(): int
    {
        return random_int(-99999, -1);
    }
}
