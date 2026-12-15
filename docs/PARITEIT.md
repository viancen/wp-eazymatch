# Pariteit 7.0.2 → 8.0.0

Checklist van alles wat de plugin in 7.0.2 (`1ce449e`) deed. Elke regel moet in 8.0.0 werken, of
staat onder **Bewust vervallen** met de reden. Kolom *Bewijs* verwijst naar de test die het aantoont.

Legenda: ☐ open · ☑ gelijk aangetoond · ⚠ bewust anders (zie toelichting)

## Verbinding met Core

| Onderdeel | 7.0.2 | 8.0.0 | Bewijs |
| --- | --- | --- | --- |
| Transport | `POST {emol_service_url}/v1/{service}/{methode}.json`, velden `instance`, `key`, `argument[n]` = JSON | gelijk, via `wp_remote_post` | ☐ rpc-log |
| Handshake | `session.getToken(key)` → `sha256(token . secret)`, bewaard in optie `emol_apihash` | gelijk | ☐ |
| Sessie verlopen | `status=error` → hash wissen, opnieuw verbinden, onbeperkt opnieuw proberen | één nieuwe poging, daarna nette fout | ⚠ |
| TLS | `CURLOPT_SSL_VERIFYPEER=false` | verificatie aan | ⚠ |
| Curlfout | `echo` + `die()` | exceptie, pagina toont nette melding, log | ⚠ |
| Batch | `tool.trunk([{class,method,arguments}])` | gelijk | ☐ |
| Gebruikerssessie | `session.getUserToken(user, pass, null)` → `sha256(token . secret)` in PHP-sessie `api_hash` | gelijk, maar in transient achter cookie | ⚠ |

## Routes

| Route | Doel | Bewijs |
| --- | --- | --- |
| `/{emol_job_page}/{slug}-{id}` | vacature op WP-pagina (`emol_job_id`) | ☐ |
| `/{emol_job_search_page}/{query}` | zoekresultaten (`emol_query`) | ☐ |
| `/{emol_apply_page}/{slug}-{id}` | sollicitatie op WP-pagina | ☐ |
| `/{emol_job_url}/{id}/{slug}` | virtuele vacaturepagina | ☐ |
| `/{emol_apply_url}/{id}/{slug}` | virtuele sollicitatiepagina, ook `/0/open`, `/{id}/success`, `/{id}/unsuccess` | ☐ |
| `/{emol_apply_url_free}` | redirect naar `/{emol_apply_url}/0/open` | ☐ |
| `/{emol_account_url}/{login,logout,edit,identificationdoc}` | kandidaataccount | ☐ |
| `/{emol_job_search_url}/{query}` | virtuele zoekpagina | ☐ |
| `/em-jobfeed/{feed}` | feeds | ☐ |
| `/em-submit-subscription` | verwerkt sollicitatieformulier, redirect | ☐ |
| `/{emol_cv_url}/{id}/{slug}` | cv-detail | ☐ |
| `/{emol_react_url_cv}/{id}/{slug}` | reageren op kandidaat / bedrijfsinschrijving (`/0/open`) | ☐ |
| `/{emol_company_account_url}/{login,logout,edit,jobs,applications}` | bedrijfsaccount | ☐ |
| `/{emol_cv_search_url}/{query}` | cv zoeken | ☐ |

## Shortcodes `[eazymatch view="…"]`

| View | Attributen | Core | Bewijs |
| --- | --- | --- | --- |
| `jobs` | `limit`, `competences`, `job-teaser-text` | `job.getPublished(limit, filter)`, teksten via `job.getCustomTexts`/`form.getJobTextDescription` | ☐ |
| `searchjobs` | `settings` (title, button, reset); zonder: "Define settings please." | `job.getPublishedCompetenceTree`, `job.getPublishedProvinces` | ☐ |
| `jobpage` | `job-teaser-text` | `job.searchPublished(search, offset, limit)` | ☐ |
| `job` | – | `job.getFullPublished`, `getCustomTexts`, `getCompetenceTree` | ☐ |
| `apply` | – | idem + formulier | ☐ |
| `cv` | – | `applicant.getPublished(limit)` | ☐ |
| `react` | `applicant_id` | `company.subscription` / `company.reactToApplicant` | ☐ |

## Formulieren en Core-aanroepen

| Flow | Core | Bewijs |
| --- | --- | --- |
| Sollicitatie (anoniem) | `applicant.subscription(ApplicantMutation)` (+ `tool.getAddressByZipcode` bij alleen postcode), `processDirectly` uit `emol_apply_process_directly` | ☐ rpc-log gelijk |
| Sollicitatie (ingelogde kandidaat) | `applicant.applyToJob(job, applicant, motivatie, true)`; 7.0.2 crasht hier (`$this` buiten klasse) | ⚠ hersteld |
| Open sollicitatie | idem met `job_id` leeg | ☐ |
| Bedrijfsinschrijving + vacature + reactie | `company.subscription(CompanyMutation)` met Job (naam + document) | ☐ rpc-log gelijk |
| Reactie ingelogd contact | `company.reactToApplicant(job, contact, applicant, motivatie, true)` | ☐ |
| Kandidaat inloggen | `session.getUserToken`, `person.getCurrent` | ☐ |
| Kandidaatprofiel (accountformulieren) | `applicant.getPersonalPrivate`, `getProfilePrivate`, `downloadCV`, `person.getPicture`; opslaan: `editCompetencePrivate`, `editStatusPrivate`, `editValuestatusPrivate`, `editPhasePrivate`, `person.setPicturePrivate`, `applicant.createCurriculumDocumentPrivate`, `applicant.editProfilePrivate` | ☐ |
| Identiteitsdocument downloaden | `applicant.getPersonalPrivate` → document | ☐ |
| Bedrijfsgegevens wijzigen | `company.getSummaryPrivateCompany`, `contact.getPrivate`, `list.all`, `company.getMutationData`, `company.addMutationData(..., 'company-update-naw')` | ☐ |
| Bedrijf: vacatures / reacties | `job.getPrivate`, `mediation.byCompanyPrivate` | ☐ |
| Spam | ALTCHA (sollicitatie, reactie), oude captcha-service | ☐ + honeypot |

## Widgets

Zoeken (vacatures/cv), Login, Top 5 vacatures, Tags (competenties), Vacatures per type (`job.siteSearch`,
`tree.tree('Jobvaluestatus')`), Cv's per type (`applicant.siteSearch`, `tree.tree('Applicantvaluestatus')`).
LinkedIn vervalt.

## Feeds (`/em-jobfeed/{naam}`)

| Feed | 8.0.0 |
| --- | --- |
| rss, rssfull, atom, sitemap, json | blijven ☐ |
| indeed, jooble, adzuna | blijven ☐ |
| trovit, simplyhired, uitzendbureau | vervallen (keuze Vincent), URL geeft 410 Gone |

## SEO

Titel en metabeschrijving van vacatures (`emol_job_header`), canonical, JobPosting JSON-LD
(`emol_sharing_googlejobs`), deelknoppen.

## Admin (CMS)

EazyMatch (verbinding, account-URL's, adres), Vacatures, Managers, CV-database, Formulieren, AVG,
Accountformulieren, Styling, Connectiviteit, Shortcodes, Thema. Alle opties `emol_*` behouden hun naam.

## Bewust vervallen

- LinkedIn-widget en "Solliciteer met LinkedIn" (de gebruikte LinkedIn-API bestaat niet meer).
- SOAP- en php-proxy (Core kent alleen JSON).
- jQuery UI, orangebox, de eigen updaterklasse, `htmltest.html`, de zip in de repo.
- Feeds Trovit, SimplyHired, uitzendbureau.nl; tinyurl in feeds.
- PHP-sessies.
