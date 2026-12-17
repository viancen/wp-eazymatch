<?php

/**
 * Fabrieksinstellingen: een configuratie die bij de meeste recruitmentsites past. Gebruikt bij een verse
 * installatie en door EazyMatch › Instellingen › Onderhoud › Fabrieksinstellingen.
 *
 * Per groep (zie EazyMatch\WordPress\Settings\Defaults::groups()) de waarden die afwijken van "leeg".
 * Elke optie van een groep die hier niet staat, wordt bij een reset leeggemaakt:
 * formuliervelden '' (niet tonen), aan/uit '0', lijsten [].
 *
 * Opslagvorm zoals 7.x: formuliervelden '' / 'yes' / 'yes_req', aan/uit '1' / '0'.
 * `null` betekent: optie verwijderen (de plugin valt dan terug op zijn ingebouwde standaard).
 *
 * Bewust NIET in de fabrieksinstellingen (blijven altijd staan): verbinding, bedrijfsgegevens, pagina's en
 * adressen, eigen teksten en meldingen, privacyverklaring, eigen CSS, merkkleur en logo, contactpersonen.
 */

return [
    // Sollicitatieformulier. E-mail is altijd verplicht (zit vast in het formulier).
    // BSN, geboortedatum, burgerlijke staat en nationaliteit staan bewust uit (dataminimalisatie, AVG).
    'apply' => [
        'emol_frm_app_name' => 'yes_req',
        'emol_frm_app_email' => 'yes_req',
        'emol_frm_app_phone' => 'yes_req',
        'emol_frm_app_cv' => 'yes_req',
        'emol_frm_app_city' => 'yes',
        'emol_frm_app_motivation' => 'yes',
        // Uit = binnen als webinschrijving, ter beoordeling. Bewust afwezig i.p.v. '0': het sollicitatie-
        // formulier stuurt de ruwe waarde naar Core en 7.x stuurde dan `false`.
        'emol_apply_process_directly' => null,
    ],

    // Bedrijvenformulier (aanvraag voor een kandidaat of inschrijving als werkgever).
    'company' => [
        'emol_frm_com_cname' => 'yes_req',
        'emol_frm_com_name' => 'yes_req',
        'emol_frm_com_email' => 'yes_req',
        'emol_frm_com_phone' => 'yes_req',
        'emol_frm_com_job' => 'yes',
    ],

    // Vacatureoverzicht en zoeken.
    'search' => [
        'emol_job_search_date' => '1',
        'emol_job_search_hours' => '1',
        'emol_job_search_city' => '1',
        'emol_job_search_logo' => '0',
        'emol_job_search_region' => '0',
        'emol_job_search_startdate' => '0',
        'emol_job_search_enddate' => '0',
        'emol_job_amount_pp' => 15,
    ],

    // Vacaturepagina: tekstblokken (null = ingebouwde standaard: alles op de vacaturepagina, niets in het
    // overzicht), korte omschrijving in het overzicht, contactblok, deelknoppen en Google for Jobs.
    'detail' => [
        'emol_job_texts' => null,
        'emol_job_text_display' => null,
        'emol_job_description_display' => serialize(['detail' => 0, 'list' => 1]), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- opslagvorm van 7.x
        'emol_job_search_desc' => '1',
        'emol_view_manager_contact' => '1',
        'emol_sharing_links' => '1',
        'emol_sharing_googlejobs' => '1',
    ],

    // Feeds: alleen de sitemap; vacaturebanken en eigen feeds zijn opt-in.
    'feeds' => [
        'emol_sharing_sitemap' => '1',
    ],

    // CV-database (kandidaten): alleen voor ingelogde bedrijven, zonder foto's.
    'candidates' => [
        'emol_cv_secure' => '1',
        'emol_cv_search_picture' => '0',
        'emol_cv_search_desc' => '1',
        'emol_cv_amount_pp' => 15,
    ],

    'appearance' => [
        'emol_form_theme' => 'native',
        'emol_strip_html' => '0',
    ],
];
