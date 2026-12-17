<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Forms\Apply;

use EazyMatch\WordPress\Forms\Field;
use EazyMatch\WordPress\Lists\Lists;
use EazyMatch\WordPress\Security\Uploads;
use EazyMatch\WordPress\Settings\Options;

/**
 * De velden van het sollicitatieformulier, in de volgorde en met de namen van 7.x. Welke velden er zijn en
 * of ze verplicht zijn, staat onder EazyMatch › Formulieren › Solliciteren (`emol_frm_app_*`).
 */
final class ApplyFields
{
    public function __construct(private readonly Lists $lists)
    {
    }

    /** Velden voor een anonieme sollicitant. @return list<Field> */
    public function anonymous(): array
    {
        $fields = [];
        $set = static fn (string $key): mixed => Options::get('emol_frm_app_' . $key, '');
        $add = static function (string $key, callable $make) use (&$fields, $set): void {
            $setting = $set($key);
            if (Field::visible($setting)) {
                $fields[] = $make(Field::required($setting));
            }
        };

        $fields[] = new Field('gender', 'select', __('Salutation', 'wp-eazymatch'), false, ['m' => __('Mr.', 'wp-eazymatch'), 'f' => __('Ms.', 'wp-eazymatch')], row: 'emol-gender-row');

        // Naam: als één blok (voornaam + tussenvoegsel/achternaam) of als losse velden.
        if (Field::visible($set('name'))) {
            $required = Field::required($set('name'));
            $fields[] = $this->firstname($required);
            $fields[] = new Field('', 'group', __('Middle name and last name', 'wp-eazymatch'), row: 'emol-lastname-row', children: [
                new Field('middlename', 'text', __('Middle name', 'wp-eazymatch'), false, attributes: ['autocomplete' => 'additional-name'], width: 'small'),
                new Field('lastname', 'text', __('Last name', 'wp-eazymatch'), $required, attributes: ['autocomplete' => 'family-name']),
            ]);
        } else {
            $add('firstname', fn (bool $r) => $this->firstname($r));
            $add('middlename', static fn (bool $r) => new Field('middlename', 'text', __('Middle name', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'additional-name'], row: 'emol-middlename-row'));
            $add('lastname', static fn (bool $r) => new Field('lastname', 'text', __('Last name', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'family-name'], row: 'emol-lastname-row'));
        }

        // Adres: postcode + huisnummer (de rest zoekt Core op) of losse velden.
        if (Field::visible($set('address'))) {
            $required = Field::required($set('address'));
            $fields[] = new Field('', 'group', __('Address', 'wp-eazymatch'), row: 'emol-address-row', children: [
                new Field('zipcode', 'text', __('Postcode', 'wp-eazymatch'), $required, attributes: ['autocomplete' => 'postal-code', 'minlength' => '6'], width: 'small'),
                new Field('housenumber', 'text', __('House number', 'wp-eazymatch'), false, attributes: ['inputmode' => 'numeric'], width: 'small'),
                new Field('extension', 'text', __('Addition', 'wp-eazymatch'), false, width: 'small'),
            ]);
        } else {
            $add('street', static fn (bool $r) => new Field('street', 'text', __('Street', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'address-line1'], row: 'emol-street-row'));
            $add('housenr', static fn (bool $r) => new Field('housenumber', 'text', __('House number', 'wp-eazymatch'), $r, row: 'emol-housenumber-row', width: 'small'));
            $add('extension', static fn (bool $r) => new Field('extension', 'text', __('Addition', 'wp-eazymatch'), $r, row: 'emol-extension-row', width: 'small'));
            $add('zipcode', static fn (bool $r) => new Field('zipcode', 'text', __('Postcode', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'postal-code'], row: 'emol-zipcode-row', width: 'small'));
            $add('city', static fn (bool $r) => new Field('city', 'text', __('City', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'address-level2'], row: 'emol-city-row'));
            $add('country', fn (bool $r) => new Field('country_id', 'select', __('Country', 'wp-eazymatch'), $r, $this->lists->options('countries'), ['autocomplete' => 'country'], row: 'emol-country-row'));
        }

        $add('nationality', fn (bool $r) => new Field('nationality_id', 'select', __('Nationality', 'wp-eazymatch'), $r, $this->lists->options('nationalities'), row: 'emol-nationality_id-row'));
        $add('maritalstatus', fn (bool $r) => new Field('maritalstatus_id', 'select', __('Marital status', 'wp-eazymatch'), $r, $this->lists->options('maritalStatusses'), row: 'emol-maritalstatus-row'));
        $add('title', static fn (bool $r) => new Field('title', 'text', __('Job title', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'organization-title'], row: 'emol-title-row'));
        $add('phone', static fn (bool $r) => new Field('phonenumber', 'tel', __('Phone number', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'tel'], row: 'emol-phone-row'));
        $add('phone2', static fn (bool $r) => new Field('phonenumber2', 'tel', __('Second phone number', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'tel'], row: 'emol-phone2-row'));
        $fields[] = new Field('email', 'email', __('Email address', 'wp-eazymatch'), true, attributes: ['autocomplete' => 'email'], row: 'emol-email-row');
        $add('password', static fn (bool $r) => new Field('password', 'password', __('Password', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'new-password', 'minlength' => '5'], row: 'emol-password-row'));
        $add('birthdate', static fn (bool $r) => new Field('birthdate', 'date', __('Date of birth', 'wp-eazymatch'), $r, attributes: ['autocomplete' => 'bday'], row: 'emol-birthdate-row'));
        $add('ssn', static fn (bool $r) => new Field('ssn', 'text', __('Citizen service number (BSN)', 'wp-eazymatch'), $r, attributes: ['inputmode' => 'numeric', 'autocomplete' => 'off'], row: 'emol-ssn-row'));
        $add('cv', static fn (bool $r) => new Field('cv', 'file', __('CV', 'wp-eazymatch'), $r, attributes: ['accept' => Uploads::accept(Uploads::DOCUMENT)], row: 'emol-resume-row', help: self::uploadHelp(Uploads::DOCUMENT)));
        $add('photo', static fn (bool $r) => new Field('picture', 'file', __('Photo', 'wp-eazymatch'), $r, attributes: ['accept' => Uploads::accept(Uploads::IMAGE)], row: 'emol-picture-row', help: self::uploadHelp(Uploads::IMAGE)));
        $add('managercompany', fn (bool $r) => new Field('managercompany_id', 'select', __('Branch', 'wp-eazymatch'), $r, $this->lists->managerCompanies(), row: 'emol-managercompany-row'));

        foreach (self::competenceGroups() as $group) {
            $options = $this->lists->competenceChildren((int) $group['competence_id']);
            $label = (string) ($group['label'] ?? '');
            $required = ($group['required'] ?? '') === 'yes';
            $name = 'competence' . (int) $group['competence_id'];
            $fields[] = in_array($group['formelement'] ?? '', ['selectbox', 'select'], true)
                ? new Field($name, 'select', $label, $required, $options, id: 'emol-competence-' . (int) $group['competence_id'], row: 'emol-competence-row-' . (int) $group['competence_id'])
                : new Field($name, 'checkboxes', $label, $required, $options, id: 'emol-competence-' . (int) $group['competence_id'], row: 'emol-competence-row-' . (int) $group['competence_id']);
        }

        $add('schoolingtype_id', fn (bool $r) => new Field('schoolingtype_id', 'select', __('Highest level of education', 'wp-eazymatch'), $r, $this->lists->options('schoolingTypes'), row: 'emol-schoolingtype_id-row'));
        $add('searchlocation', static fn (bool $r) => new Field('searchlocation', 'text', __('Preferred work area', 'wp-eazymatch'), $r, row: 'emol-searchlocation-row'));
        $add('availablehours', static fn (bool $r) => new Field('availablehours', 'number', __('Hours available per week', 'wp-eazymatch'), $r, attributes: ['min' => '0', 'max' => '80', 'inputmode' => 'numeric'], row: 'emol-availablehours-row', width: 'small'));
        $add('salary', static fn (bool $r) => new Field('salary', 'text', __('Desired salary', 'wp-eazymatch'), $r, row: 'emol-salary-row'));

        $contactvia = trim(Options::string('emol_frm_app_contactvia'));
        if ($contactvia !== '') {
            $choices = array_values(array_filter(array_map('trim', explode(',', $contactvia)), 'strlen'));
            $fields[] = new Field('contactvia', 'select', __('How did you find us?', 'wp-eazymatch'), true, array_combine($choices, $choices) ?: [], row: 'emol-contactvia-row');
        }

        $consent = self::consentField();
        if ($consent !== null) {
            $fields[] = $consent;
        }

        return $fields;
    }

    /** Motivatie (ook voor een ingelogde kandidaat). */
    public static function motivation(): ?Field
    {
        $setting = Options::get('emol_frm_app_motivation', '');

        return Field::visible($setting) ? new Field('motivation', 'textarea', __('Motivation', 'wp-eazymatch'), Field::required($setting), row: 'emol-motivation-row') : null;
    }

    /** Privacyverklaring (EazyMatch › Formulieren › Privacy), met de plaatshouders {avg_phone}, {avg_email}, {avg_name}. */
    public static function consentField(): ?Field
    {
        $contact = \EazyMatch\WordPress\Plugin::get(\EazyMatch\WordPress\Core\CompanyProfile::class)->privacyContact();
        $statement = trim(Options::string('emol_frm_avg'));
        if ($statement === '') {
            return null;
        }
        $statement = strtr($statement, [
            // Eigen invulling (Privacy), anders de bedrijfsgegevens uit EazyMatch.
            '{avg_phone}' => $contact['phone'],
            '{avg_email}' => $contact['email'],
            '{avg_name}' => $contact['name'],
        ]);

        return new Field('emol-avg-check', 'consent', __('I have read the privacy statement and agree to it', 'wp-eazymatch'), true, id: 'emol-avg-check', row: 'emol-avg-row', html: $statement);
    }

    /** @return list<array<string, mixed>> */
    public static function competenceGroups(): array
    {
        return array_values(array_filter(Options::array('emol_frm_app_competence'), static fn ($group) => is_array($group) && ! empty($group['competence_id'])));
    }

    private function firstname(bool $required): Field
    {
        return new Field('firstname', 'text', __('First name', 'wp-eazymatch'), $required, attributes: ['autocomplete' => 'given-name'], row: 'emol-firstname-row');
    }

    private static function uploadHelp(string $kind): string
    {
        /* translators: 1: allowed extensions, 2: maximum size */
        return sprintf(__('%1$s, maximum %2$s', 'wp-eazymatch'), strtoupper(str_replace(['.', ','], ['', ', '], Uploads::accept($kind))), size_format(Uploads::maxBytes()));
    }
}
