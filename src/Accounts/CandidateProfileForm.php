<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts;

use EazyMatch\WordPress\Accounts\Fields\AccountField;
use EazyMatch\WordPress\Accounts\Fields\CheckTreeField;
use EazyMatch\WordPress\Accounts\Fields\CompositeField;
use EazyMatch\WordPress\Accounts\Fields\FileField;
use EazyMatch\WordPress\Accounts\Fields\GridField;
use EazyMatch\WordPress\Accounts\Fields\InputField;
use EazyMatch\WordPress\Accounts\Fields\SelectField;
use EazyMatch\WordPress\Accounts\Fields\TextareaField;
use EazyMatch\WordPress\Api\Batch;
use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Lists\Lists;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Security\Uploads;

/**
 * Eén accountformulier voor het kandidaatprofiel (type `emol_forminstance_applicant_account` in 7.x).
 * Laden en opslaan gebruiken dezelfde Core-aanroepen en gegevensvorm als 7.x.
 */
final class CandidateProfileForm
{
    public const TYPE = 'emol_forminstance_applicant_account';

    /** @var array<string, AccountField> */
    private array $fields = [];

    /** @var list<array<string, mixed>> */
    private array $fieldConfig = [];

    /** @param list<array<string, mixed>> $fieldConfig */
    public function __construct(array $fieldConfig, private string $label = '')
    {
        $this->setFieldConfig($fieldConfig);
    }

    /** Alle velden die een beheerder kan kiezen: id => standaardconfiguratie. @return array<string, array<string, mixed>> */
    public static function availableFields(): array
    {
        return [
            'password' => ['type' => 'text', 'label' => __('Password', 'wp-eazymatch'), 'mapping' => 'Person.password'],
            'username' => ['type' => 'text', 'label' => __('Username', 'wp-eazymatch'), 'mapping' => 'Person.username'],
            'birthday' => ['type' => 'date', 'label' => __('Date of birth', 'wp-eazymatch'), 'mapping' => 'Person.birthdate'],
            'available' => ['type' => 'yesno', 'label' => __('Available', 'wp-eazymatch'), 'mapping' => 'available'],
            'availablefrom' => ['type' => 'date', 'label' => __('Available from', 'wp-eazymatch'), 'mapping' => 'availablefrom'],
            'availableto' => ['type' => 'date', 'label' => __('Available until', 'wp-eazymatch'), 'mapping' => 'availableto'],
            'gender' => ['type' => 'gender', 'label' => __('Gender', 'wp-eazymatch'), 'mapping' => 'Person.gender'],
            'firstname' => ['type' => 'text', 'label' => __('First name', 'wp-eazymatch'), 'mapping' => 'Person.firstname', 'allowBlank' => false],
            'middlename' => ['type' => 'text', 'label' => __('Middle name', 'wp-eazymatch'), 'mapping' => 'Person.middlename'],
            'lastname' => ['type' => 'text', 'label' => __('Last name', 'wp-eazymatch'), 'mapping' => 'Person.lastname'],
            'combinedlastname' => ['type' => 'combinedlastname', 'label' => __('Middle name and last name', 'wp-eazymatch')],
            'title' => ['type' => 'text', 'label' => __('Job title', 'wp-eazymatch'), 'mapping' => 'title'],
            'shortcode' => ['type' => 'text', 'label' => __('Reference', 'wp-eazymatch'), 'mapping' => 'Person.shortcode'],
            'picture' => ['type' => 'picture', 'label' => __('Photo', 'wp-eazymatch')],
            'cv' => ['type' => 'file', 'label' => __('CV', 'wp-eazymatch')],
            'address' => ['type' => 'address', 'label' => __('Address', 'wp-eazymatch')],
            'phonenumber' => ['type' => 'phonenumber', 'label' => __('Phone number', 'wp-eazymatch')],
            'emailaddress' => ['type' => 'emailaddress', 'label' => __('Email address', 'wp-eazymatch')],
            'skill' => ['type' => 'grid_skill', 'label' => __('Skills', 'wp-eazymatch'), 'mapping' => 'Skill'],
            'schooling' => ['type' => 'grid_schooling', 'label' => __('Education', 'wp-eazymatch'), 'mapping' => 'Schooling'],
            'experience' => ['type' => 'grid_experience', 'label' => __('Work experience', 'wp-eazymatch'), 'mapping' => 'Experience'],
            'identification' => ['type' => 'grid_identification', 'label' => __('Official documents', 'wp-eazymatch'), 'mapping' => 'Identificationfilestore'],
            'competence' => ['type' => 'tree_competence', 'label' => __('Match profile', 'wp-eazymatch')],
            'applicantphase' => ['type' => 'tree_applicantphase', 'label' => __('Phase', 'wp-eazymatch')],
            'applicantstatus' => ['type' => 'tree_applicantstatus', 'label' => __('Status', 'wp-eazymatch')],
            'applicantvaluestatus' => ['type' => 'tree_applicantvaluestatus', 'label' => __('Characteristics', 'wp-eazymatch')],
        ];
    }

    /** Kolommen van een tabelveld (opleidingen enz.) met hun standaardlabel, voor het beheer. @return array<string, string> */
    public static function gridColumns(string $fieldId): array
    {
        $config = self::availableFields()[$fieldId] ?? null;
        if ($config === null || ! str_starts_with((string) $config['type'], 'grid_')) {
            return [];
        }
        $field = self::makeField($config + ['id' => $fieldId]);
        $columns = [];
        foreach ($field instanceof GridField ? $field->templateRow() : [] as $name => $column) {
            if ($column->getConfig('type') !== 'hidden' && ! ($column instanceof InputField && $column->inputType() === 'hidden')) {
                $columns[(string) $name] = (string) $column->getConfig('label', $name);
            }
        }

        return $columns;
    }

    /** @param list<array<string, mixed>> $fieldConfig */
    public function setFieldConfig(array $fieldConfig): void
    {
        $available = self::availableFields();
        $this->fieldConfig = [];
        $this->fields = [];
        foreach ($fieldConfig as $config) {
            $original = is_array($config) ? (string) ($config['id'] ?? '') : '';
            if ($original === '' || ! isset($available[$original])) {
                continue;
            }
            $this->fieldConfig[] = $config;
            $stored = array_diff_key(array_filter($config, static fn ($value) => $value !== '' && $value !== null), ['type' => true, 'mapping' => true]);
            $merged = array_merge($available[$original], $stored);
            $merged['originalId'] = $original;
            $id = $original;
            $counter = 0;
            while (isset($this->fields[$id])) {
                $id = $original . ++$counter;
            }
            $merged['id'] = $id;
            $this->fields[$id] = self::makeField($merged);
        }
    }

    /** @return list<array<string, mixed>> */
    public function getFieldConfig(): array
    {
        return $this->fieldConfig;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
    }

    /** @return array<string, AccountField> */
    public function getFields(): array
    {
        return $this->fields;
    }

    public function getField(string $id): ?AccountField
    {
        return $this->fields[$id] ?? null;
    }

    /** @return list<AccountField> */
    public function fieldsOfType(string $type): array
    {
        return array_values(array_filter($this->fields, static fn (AccountField $field): bool => $field->getConfig('type') === $type));
    }

    public function hasFiles(): bool
    {
        foreach ($this->fields as $field) {
            if ($field instanceof FileField || $field instanceof GridField) {
                return true;
            }
        }

        return false;
    }

    /** Laadt het profiel van de ingelogde kandidaat (zoals `initData` in 7.x). */
    public function load(): void
    {
        $batch = new Batch(Plugin::api());
        $applicantIndex = $batch->add('applicant', 'getPersonalPrivate');
        $profileIndex = $batch->add('applicant', 'getProfilePrivate');
        $results = $batch->run();
        $applicant = is_array($results[$applicantIndex]) ? $results[$applicantIndex] : [];
        $profile = is_array($results[$profileIndex]) ? $results[$profileIndex] : [];
        $person = is_array($applicant['Person'] ?? null) ? $applicant['Person'] : [];

        if ($field = $this->getField('combinedlastname')) {
            $field->setValue(['middlename' => $person['middlename'] ?? null, 'lastname' => $person['lastname'] ?? null]);
        }
        foreach (['address' => ['Addresses', 'preferedaddress_id'], 'phonenumber' => ['Phonenumbers', 'preferedphonenumber_id'], 'emailaddress' => ['Emailaddresses', 'preferedemailaddress_id']] as $id => [$list, $preferred]) {
            $field = $this->getField($id);
            if ($field !== null && is_array($person[$list] ?? null) && $person[$list] !== []) {
                $field->setValue(self::preferred($person[$list], $person[$preferred] ?? null));
            }
        }
        if ($field = $this->getField('cv')) {
            $field->setValue(Plugin::api()->tryCall('applicant', 'downloadCV'));
        }
        if ($field = $this->getField('picture')) {
            $field->setValue(Plugin::api()->tryCall('person', 'getPicture', [$applicant['person_id'] ?? null]));
        }

        $ids = static fn (mixed $rows, string $key): array => array_values(array_map(static fn ($row) => $row[$key] ?? null, is_array($rows) ? $rows : []));
        foreach ($this->fieldsOfType('tree_competence') as $field) {
            $field->setValue($ids($profile['Competence'] ?? [], 'id'));
        }
        foreach ($this->fieldsOfType('tree_applicantstatus') as $field) {
            $field->setValue($ids($applicant['Statusses'] ?? [], 'applicantstatus_id'));
        }
        foreach ($this->fieldsOfType('tree_applicantvaluestatus') as $field) {
            $field->setValue($ids($applicant['Valuestatusses'] ?? [], 'applicantvaluestatus_id'));
        }
        foreach ($this->fieldsOfType('tree_applicantphase') as $field) {
            $field->setValue($ids($applicant['Phases'] ?? [], 'applicantphase_id'));
        }

        $this->map($applicant);
        $this->map($profile);
    }

    public function detectPost(): void
    {
        foreach ($this->fields as $field) {
            $field->detectPostValue();
        }
    }

    public function validate(): bool
    {
        $valid = true;
        foreach ($this->fields as $field) {
            if (! $field->isValid()) {
                $field->setConfig('invalid', true);
                $valid = false;
            }
        }

        return $valid;
    }

    /** Slaat op met dezelfde aanroepen en gegevens als `persist()` in 7.x. */
    public function save(): void
    {
        $batch = new Batch(Plugin::api());
        foreach (['tree_competence' => 'editCompetencePrivate', 'tree_applicantstatus' => 'editStatusPrivate', 'tree_applicantvaluestatus' => 'editValuestatusPrivate', 'tree_applicantphase' => 'editPhasePrivate'] as $type => $method) {
            foreach ($this->fieldsOfType($type) as $field) {
                $batch->add('applicant', $method, [$field->getValue(), $field->getConfig('treeroot_id')]);
            }
        }

        $picture = $this->getField('picture');
        if ($picture instanceof FileField && ($upload = $picture->getPostValue()) !== false) {
            $batch->add('person', 'setPicturePrivate', [$upload['content']]);
        }
        $cv = $this->getField('cv');
        if ($cv instanceof FileField && ($upload = $cv->getPostValue()) !== false) {
            $batch->add('applicant', 'createCurriculumDocumentPrivate', [$upload]);
        }

        $data = $this->mappedValues();
        $combined = $this->getField('combinedlastname');
        if ($combined !== null) {
            $data['Person'] = array_merge(is_array($data['Person'] ?? null) ? $data['Person'] : [], (array) $combined->getValue());
        }

        $address = $this->getField('address');
        $email = $this->getField('emailaddress');
        $phone = $this->getField('phonenumber');
        if ($address !== null || $email !== null || $phone !== null) {
            $applicant = Plugin::api()->tryCall('applicant', 'getPersonalPrivate');
            $person = is_array($applicant['Person'] ?? null) ? $applicant['Person'] : [];
            foreach ([[$address, 'Addresses', 'preferedaddress_id'], [$phone, 'Phonenumbers', 'preferedphonenumber_id'], [$email, 'Emailaddresses', 'preferedemailaddress_id']] as [$field, $list, $preferred]) {
                if ($field === null) {
                    continue;
                }
                $value = (array) $field->getValue();
                $rows = is_array($person[$list] ?? null) ? $person[$list] : [];
                $index = null;
                foreach ($rows as $i => $row) {
                    if (($row['id'] ?? null) == ($value['id'] ?? null)) { // phpcs:ignore Universal.Operators.StrictComparisons -- zoals 7.x
                        $index = $i;
                        break;
                    }
                }
                if (! is_numeric($person[$preferred] ?? null)) {
                    if (! is_numeric($value['id'] ?? null)) {
                        $value['id'] = '-1';
                    }
                    $data['Person'][$preferred] = $value['id'];
                }
                if ($index !== null) {
                    $rows[$index] = $value;
                } else {
                    $rows[] = $value;
                }
                $data['Person'][$list] = array_values($rows);
            }
        }

        if (isset($data['Identificationfilestore'])) {
            $data['Person']['Identifications'] = $data['Identificationfilestore'];
            unset($data['Identificationfilestore']);
        }

        $batch->add('applicant', 'editProfilePrivate', [$data]);
        $batch->run();
        Plugin::get(ApiCache::class)->flush();
    }

    /** @return array<string, mixed> */
    private function mappedValues(): array
    {
        $values = [];
        foreach ($this->fields as $field) {
            $mapping = $field->getConfig('mapping');
            if (! is_string($mapping) || $mapping === '') {
                continue;
            }
            $target = &$values;
            foreach (explode('.', $mapping) as $key) {
                if (! isset($target[$key]) || ! is_array($target[$key])) {
                    $target[$key] = [];
                }
                $target = &$target[$key];
            }
            $target = $field->getValue();
            unset($target);
        }

        return $values;
    }

    /** @param array<string, mixed> $values */
    private function map(array $values): void
    {
        foreach ($this->fields as $field) {
            $mapping = $field->getConfig('mapping');
            if (! is_string($mapping) || $mapping === '') {
                continue;
            }
            $target = $values;
            $found = true;
            foreach (explode('.', $mapping) as $key) {
                if (! is_array($target) || ! array_key_exists($key, $target)) {
                    $found = false;
                    break;
                }
                $target = $target[$key];
            }
            if ($found) {
                $field->setValue($target);
            }
        }
    }

    /** @param list<array<string, mixed>> $rows @return array<string, mixed> */
    private static function preferred(array $rows, mixed $preferredId): array
    {
        foreach ($rows as $row) {
            if (($row['id'] ?? null) == $preferredId) { // phpcs:ignore Universal.Operators.StrictComparisons
                return $row;
            }
        }

        return $rows[0];
    }

    /** @param array<string, mixed> $config */
    private static function makeField(array $config): AccountField
    {
        $lists = Plugin::get(Lists::class);
        $name = (string) $config['id'];
        $yesNo = static fn (): array => ['1' => __('Yes', 'wp-eazymatch'), '0' => __('No', 'wp-eazymatch')];

        return match ((string) $config['type']) {
            'date' => new InputField($config, 'date'),
            'yesno' => new SelectField($config, $yesNo),
            'gender' => new SelectField($config, static fn (): array => ['m' => __('Male', 'wp-eazymatch'), 'f' => __('Female', 'wp-eazymatch')]),
            'picture' => new FileField($config, Uploads::IMAGE),
            'file' => new FileField($config, Uploads::DOCUMENT),
            'combinedlastname' => new CompositeField($config, ['middlename' => null, 'lastname' => null], [
                'middlename' => ['type' => 'text', 'label' => __('Middle name', 'wp-eazymatch'), 'autocomplete' => 'additional-name'],
                'lastname' => ['type' => 'text', 'label' => __('Last name', 'wp-eazymatch'), 'autocomplete' => 'family-name'],
            ]),
            'address' => new CompositeField($config, array_fill_keys(['id', 'addresstype_id', 'province_id', 'country_id', 'region_id', 'street', 'housenumber', 'extension', 'zipcode', 'city', 'latitude', 'longtitude'], null), [
                'street' => ['type' => 'text', 'label' => __('Street', 'wp-eazymatch'), 'autocomplete' => 'address-line1'],
                'housenumber' => ['type' => 'text', 'label' => __('House number', 'wp-eazymatch')],
                'extension' => ['type' => 'text', 'label' => __('Addition', 'wp-eazymatch')],
                'zipcode' => ['type' => 'text', 'label' => __('Postcode', 'wp-eazymatch'), 'autocomplete' => 'postal-code'],
                'city' => ['type' => 'text', 'label' => __('City', 'wp-eazymatch'), 'autocomplete' => 'address-level2'],
            ]),
            'emailaddress' => new CompositeField($config, ['id' => null, 'email' => null, 'emailtype_id' => null, 'signature' => null], [
                'email' => ['type' => 'email', 'label' => __('Email address', 'wp-eazymatch'), 'autocomplete' => 'email'],
            ]),
            'phonenumber' => new CompositeField($config, ['id' => null, 'phonenumber' => null, 'phonenumbertype_id' => null], [
                'phonenumber' => ['type' => 'tel', 'label' => __('Phone number', 'wp-eazymatch'), 'autocomplete' => 'tel'],
            ]),
            'tree_competence' => new CheckTreeField($config, static fn (): array => (array) Plugin::get(ApiCache::class)->tryRemember('competence', 'tree', [], [], HOUR_IN_SECONDS)),
            'tree_applicantphase', 'tree_applicantstatus', 'tree_applicantvaluestatus' => new CheckTreeField($config, static function () use ($config): array {
                $trees = (array) Plugin::get(ApiCache::class)->tryRemember('tree', 'all', [], [], HOUR_IN_SECONDS);
                $name = ['tree_applicantphase' => 'Applicantphase', 'tree_applicantstatus' => 'Applicantstatus', 'tree_applicantvaluestatus' => 'Applicantvaluestatus'][$config['type']];

                return is_array($trees[$name][0]['children'] ?? null) ? $trees[$name][0]['children'] : [];
            }),
            'grid_skill' => new GridField($config, static fn (array $v, string $n, string $i): array => [
                'id' => new InputField(['name' => $n . '[id]', 'id' => $i . '_id', 'value' => $v['id'] ?? null], 'hidden'),
                'title' => new InputField(['name' => $n . '[title]', 'id' => $i . '_title', 'label' => __('Name', 'wp-eazymatch'), 'value' => $v['title'] ?? null]),
                'description' => new InputField(['name' => $n . '[description]', 'id' => $i . '_description', 'label' => __('Description', 'wp-eazymatch'), 'value' => $v['description'] ?? null]),
            ]),
            'grid_schooling' => new GridField($config, static fn (array $v, string $n, string $i): array => [
                'id' => new InputField(['name' => $n . '[id]', 'id' => $i . '_id', 'value' => $v['id'] ?? null], 'hidden'),
                'schoolingtype_id' => new SelectField(['name' => $n . '[schoolingtype_id]', 'id' => $i . '_schoolingtype_id', 'label' => __('Type', 'wp-eazymatch'), 'value' => $v['schoolingtype_id'] ?? null], static fn (): array => $lists->options('schoolingTypes')),
                'institute' => new InputField(['name' => $n . '[institute]', 'id' => $i . '_institute', 'label' => __('Institute', 'wp-eazymatch'), 'value' => $v['institute'] ?? null]),
                'degree' => new InputField(['name' => $n . '[degree]', 'id' => $i . '_degree', 'label' => __('Course', 'wp-eazymatch'), 'value' => $v['degree'] ?? null]),
                'startdate' => new InputField(['name' => $n . '[startdate]', 'id' => $i . '_startdate', 'label' => __('From', 'wp-eazymatch'), 'value' => $v['startdate'] ?? null], 'date'),
                'enddate' => new InputField(['name' => $n . '[enddate]', 'id' => $i . '_enddate', 'label' => __('Until', 'wp-eazymatch'), 'value' => $v['enddate'] ?? null], 'date'),
            ]),
            'grid_experience' => new GridField($config, static fn (array $v, string $n, string $i): array => [
                'id' => new InputField(['name' => $n . '[id]', 'id' => $i . '_id', 'value' => $v['id'] ?? null], 'hidden'),
                'experiencetype_id' => new SelectField(['name' => $n . '[experiencetype_id]', 'id' => $i . '_experiencetype_id', 'label' => __('Type', 'wp-eazymatch'), 'value' => $v['experiencetype_id'] ?? null], static fn (): array => $lists->options('experienceTypes')),
                'function' => new InputField(['name' => $n . '[function]', 'id' => $i . '_function', 'label' => __('Position', 'wp-eazymatch'), 'value' => $v['function'] ?? null]),
                'company' => new InputField(['name' => $n . '[company]', 'id' => $i . '_company', 'label' => __('Employer', 'wp-eazymatch'), 'value' => $v['company'] ?? null]),
                'startdate' => new InputField(['name' => $n . '[startdate]', 'id' => $i . '_startdate', 'label' => __('From', 'wp-eazymatch'), 'value' => $v['startdate'] ?? null], 'date'),
                'enddate' => new InputField(['name' => $n . '[enddate]', 'id' => $i . '_enddate', 'label' => __('Until', 'wp-eazymatch'), 'value' => $v['enddate'] ?? null], 'date'),
                'description' => new TextareaField(['name' => $n . '[description]', 'id' => $i . '_description', 'label' => __('Description', 'wp-eazymatch'), 'value' => $v['description'] ?? null]),
            ]),
            'grid_identification' => new GridField($config, static fn (array $v, string $n, string $i): array => [
                'id' => new InputField(['name' => $n . '[id]', 'id' => $i . '_id', 'value' => $v['id'] ?? null], 'hidden'),
                'identificationtype_id' => new SelectField(['name' => $n . '[identificationtype_id]', 'id' => $i . '_identificationtype_id', 'label' => __('Type', 'wp-eazymatch'), 'value' => $v['identificationtype_id'] ?? null], static fn (): array => $lists->options('identificationTypes')),
                'number' => new InputField(['name' => $n . '[number]', 'id' => $i . '_number', 'label' => __('Number / description', 'wp-eazymatch'), 'value' => $v['number'] ?? null]),
                'experationdate' => new InputField(['name' => $n . '[experationdate]', 'id' => $i . '_experationdate', 'label' => __('Valid until', 'wp-eazymatch'), 'value' => $v['experationdate'] ?? null], 'date'),
                'document' => new FileField(['name' => $n . '[document]', 'id' => $i . '_document', 'label' => __('Document', 'wp-eazymatch'), 'value' => $v['document'] ?? null, 'downloadUrl' => add_query_arg('id', '{id}', Urls::account('identificationdoc'))], Uploads::DOCUMENT),
            ]),
            default => new InputField($config, 'text'),
        };
    }
}
