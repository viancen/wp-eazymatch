<?php

/**
 * Alle views van [eazymatch view="…"] met hun attributen. Bron voor de shortcode-afhandeling, de blokken
 * en het overzicht Shortcodes in het CMS (Nederlandstalig, op verzoek van de beheerder).
 */

return [
    'jobs' => [
        'description' => 'Compacte lijst met gepubliceerde vacatures. Geschikt voor de homepage of landingspagina\'s.',
        'params' => [
            'limit' => [
                'type' => 'geheel getal',
                'required' => false,
                'default' => '"Aantal resultaten per pagina" (Vacatures), anders 5',
                'description' => 'Maximaal aantal getoonde vacatures.',
                'example' => 'limit="10"',
            ],
            'competences' => [
                'type' => 'lijst van id\'s, kommagescheiden',
                'required' => false,
                'default' => '(geen filter)',
                'description' => 'Toont alleen vacatures met deze competentie-id\'s uit het EazyMatch-matchprofiel. Niet-numerieke waarden worden genegeerd.',
                'example' => 'competences="31,152"',
            ],
            'job-teaser-text' => [
                'type' => 'tekstblok-id',
                'required' => false,
                'default' => '(omschrijving van de vacature)',
                'description' => 'Wijst één van de tekstblokken van de vacature aan als korte tekst in het overzicht. Gebruik het id van het tekstblok (zie de lijst onderaan deze pagina) of de originele EazyMatch-titel van het blok. Is het blok bij een vacature leeg of onbekend, dan wordt de gewone omschrijving getoond. De korte tekst wordt alleen getoond wanneer "Korte omschrijving in zoekresultaat?" onder Vacatures aan staat.',
                'example' => 'job-teaser-text="12"',
            ],
        ],
        'examples' => [
            '[eazymatch view="jobs"]',
            '[eazymatch view="jobs" limit="10" competences="31,152"]',
            '[eazymatch view="jobs" limit="5" job-teaser-text="12"]',
        ],
    ],
    'searchjobs' => [
        'description' => 'Zoekformulier voor vacatures. Verstuurt naar de "Job zoek page" die onder Vacatures is ingesteld.',
        'params' => [
            'settings' => [
                'type' => 'sleutel=waarde paren, gescheiden door |',
                'required' => true,
                'default' => '',
                'description' => 'Ondersteunde sleutels: title (kop boven het formulier), button (tekst op de zoekknop), reset (tekst van de link die alle filters wist).',
                'example' => 'settings="title=Zoek een vacature|button=Zoeken|reset=Alle vacatures tonen"',
            ],
        ],
        'examples' => [
            '[eazymatch view="searchjobs" settings="title=Zoek een vacature|button=Zoeken|reset=Alle vacatures tonen"]',
        ],
    ],
    'jobpage' => [
        'description' => 'Volledige vacaturezoekresultaten met paginering en filters. Plaats deze op de pagina die onder Vacatures als "Job zoek page" is ingesteld.',
        'params' => [
            'job-teaser-text' => [
                'type' => 'tekstblok-id',
                'required' => false,
                'default' => '(omschrijving van de vacature)',
                'description' => 'Wijst één van de tekstblokken van de vacature aan als korte tekst in het overzicht. Gebruik het id van het tekstblok (zie de lijst onderaan deze pagina) of de originele EazyMatch-titel van het blok. Is het blok bij een vacature leeg of onbekend, dan wordt de gewone omschrijving getoond. De korte tekst wordt alleen getoond wanneer "Korte omschrijving in zoekresultaat?" onder Vacatures aan staat.',
                'example' => 'job-teaser-text="12"',
            ],
        ],
        'examples' => [
            '[eazymatch view="jobpage"]',
            '[eazymatch view="jobpage" job-teaser-text="12"]',
        ],
    ],
    'job' => [
        'description' => 'Eén volledige vacature. Plaats deze op de pagina die onder Vacatures als "Vacature weergave pagina" is ingesteld; het vacature-id komt uit de url.',
        'params' => [
        ],
        'examples' => [
            '[eazymatch view="job"]',
        ],
    ],
    'apply' => [
        'description' => 'Sollicitatieformulier. Plaats deze op de pagina die onder Vacatures als "Sollicitatie pagina" is ingesteld; het vacature-id komt uit de url.',
        'params' => [
        ],
        'examples' => [
            '[eazymatch view="apply"]',
        ],
    ],
    'cv' => [
        'description' => 'Compacte lijst met gepubliceerde cv\'s uit de CV-database.',
        'params' => [
        ],
        'examples' => [
            '[eazymatch view="cv"]',
        ],
    ],
    'react' => [
        'description' => 'Reactieformulier waarmee een bedrijf op een kandidaat uit de CV-database reageert.',
        'params' => [
            'applicant_id' => [
                'type' => 'geheel getal',
                'required' => false,
                'default' => '(kandidaat-id uit de url)',
                'description' => 'Id van de kandidaat waarop gereageerd wordt, wanneer dit niet uit de url komt.',
                'example' => 'applicant_id="4711"',
            ],
        ],
        'examples' => [
            '[eazymatch view="react"]',
        ],
    ],
];
