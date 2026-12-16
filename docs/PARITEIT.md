# Pariteit 7.0.2 → 8.0.0

Checklist van alles wat de plugin in 7.0.2 (`1ce449e`) deed. Elke regel werkt in 8.0.0, of staat onder
**Bewust anders / vervallen** met de reden. *Bewijs* verwijst naar de test die het aantoont.

Legenda: ☑ gelijk aangetoond · ⚠ bewust anders · ✚ hersteld (werkte niet in 7.0.2)

Bewijzen:

- **rpc** – `tests/parity/flows.mjs` en `flows-account.mjs` tegen een 7.0.2- en een 8.0.0-site op dezelfde
  test-Core; elke Core-aanroep vergeleken met `tests/parity/rpc-diff.php` (tijdelijke id's genormaliseerd).
- **unit** – PHPUnit (`tests/phpunit/`), met de payloads van 7.x als vaste verwachting (`tests/fixtures/7x/`).
- **e2e** – Playwright (`tests/e2e/`).

## Verbinding met Core

| Onderdeel | 7.0.2 | 8.0.0 | Bewijs |
| --- | --- | --- | --- |
| Transport | `POST {emol_service_url}/v1/{service}/{methode}.json`, velden `instance`, `key`, `argument[n]` = JSON | gelijk, via `wp_remote_post` | ☑ rpc |
| Handshake | `session.getToken(key)` → `sha256(token . secret)` in `emol_apihash` | gelijk; elke 6 uur vernieuwd (zelfde cron-hook) | ☑ rpc |
| Sessie verlopen | `status=error` → opnieuw verbinden, onbeperkt herhalen (kan een pagina laten hangen) | één nieuwe poging, daarna nette fout | ⚠ |
| TLS | `CURLOPT_SSL_VERIFYPEER=false` | verificatie aan | ⚠ |
| Curlfout | `echo` + `die()` | exceptie, nette melding op de pagina, log | ⚠ |
| Batch | `tool.trunk([{class,method,arguments}])` | gelijk | ☑ rpc |
| Gebruikerssessie | `session.getUserToken(user, pass, null)` in PHP-sessie | gelijk, in transient achter een ondertekende cookie | ☑ rpc ⚠ |

## Routes

Alle routes uit 7.0.2 bestaan nog en geven 200 (☑ rpc): vacature op pagina (`/{emol_job_page}/{slug}-{id}`),
zoekresultaten (`/{emol_job_search_page}/{zoekopdracht}` en `?emol-page=`), sollicitatie op pagina, virtuele
vacature-, sollicitatie-, open-sollicitatie- en zoekpagina's, `/em-jobfeed/{feed}`, `/em-submit-subscription`,
cv-detail en cv-zoeken, reageren op een kandidaat (`/0/open`, `/{id}/success`), kandidaat- en bedrijfsaccount
(`login`, `logout`, `edit`, `identificationdoc`, `jobs`, `applications`).

| Verschil | Bewijs |
| --- | --- |
| Onbekende of vervallen vacature: **410** in plaats van een lege pagina | ⚠ rpc |
| Virtuele pagina's bleven in 7.0.2 leeg op een blokthema | ✚ handmatig (blokthema getest) |
| Een lege slug-instelling kaapte in 7.0.2 alle URL's (`^/(.*)`) | ✚ |
| `cv-zoeken` liep in 7.0.2 vast (eindeloze herhaling) | ✚ rpc |
| Elke functie is een echte pagina (blok *EazyMatch-pagina*); een virtueel adres stuurt met **301** door naar de pagina van die functie, of blijft werken als er (nog) geen pagina is. Na *Alle ontbrekende pagina's aanmaken* op een 7.x-site krijgen de pagina's de oude virtuele slugs, dus blijven alle oude links 200 | ⚠ rpc (stromen ongewijzigd), unit `SetupTest` |

## Shortcodes, blokken, widgets

| Onderdeel | Bewijs |
| --- | --- |
| `jobs`, `searchjobs`, `jobpage`, `job`, `apply`, `cv`, `react` met al hun attributen | ☑ rpc, unit |
| `searchjobs` zonder `settings`: was "Define settings please.", nu standaardteksten | ⚠ |
| 12 blokken (elke view en widget), zelfde uitvoer; daarnaast het nieuwe paginablok | ☑ unit, handmatig in de editor |
| Widgets Zoeken, Login, Top 5, Tags, Vacatures per type, Cv's per type (zelfde `id_base`, instellingen blijven) | ☑ unit |

## Formulieren en Core-aanroepen

| Flow | Core | Bewijs |
| --- | --- | --- |
| Sollicitatie (anoniem, met cv en foto) | `tool.getAddressByZipcode`, `applicant.subscription` | ☑ rpc (80 waarden gelijk) |
| Open sollicitatie | idem, `job_id` leeg | ☑ rpc, unit |
| Bedrijfsinschrijving met vacature, document en logo | `company.subscription` | ☑ rpc (50 waarden gelijk) |
| Bedrijf reageert anoniem op kandidaat | `company.subscription` met `applicant_id` | ☑ rpc, unit |
| Kandidaat inloggen | `session.getUserToken`, `person.getCurrent` | ☑ rpc |
| Kandidaatprofiel bekijken en opslaan | `tool.trunk` met o.a. `applicant.editProfilePrivate` | ☑ rpc (payload gelijk) |
| Ingelogde kandidaat solliciteert | `applicant.applyToJob` | ✚ rpc (7.0.2: fatale fout, `$this` buiten klasse) |
| Contactpersoon inloggen en bedrijfsgegevens wijzigen | `company.addMutationData(…, 'company-update-naw')` | ✚ rpc (7.0.2: fatale fout in `company/account/edit.php`) |
| Ingelogde contactpersoon reageert op kandidaat | `company.reactToApplicant` | ✚ rpc (7.0.2: niet verstuurd na de fout hierboven) |
| Identiteitsdocument downloaden | `applicant.getPersonalPrivate` | ☐ niet geautomatiseerd |
| Spam | ALTCHA (zelfde protocol) + honeypot | ☑ unit, e2e |

## Feeds (`/em-jobfeed/{naam}`)

| Feed | 8.0.0 | Bewijs |
| --- | --- | --- |
| rss, rssfull, atom, sitemap, json, indeed, jooble, adzuna | blijven | ☑ rpc |
| trovit, simplyhired, uitzendbureau, tinyurl | vervallen, **410 Gone** | ⚠ rpc |

## SEO

Titel (`{emol_job_header}: naam (Ref. id)`), metabeschrijving, Open Graph, canonical, JobPosting JSON-LD
(`emol_sharing_googlejobs`), deelknoppen. ☑ handmatig

## Beheer

Alle 11 schermen met dezelfde menu-slugs en optienamen; samengestelde opties in de opslagvorm van 7.x
(geserialiseerde tekst waar 7.x dat deed). ☑ unit (`AdminRestTest`), handmatig in de browser.

Hersteld (✚): kolomnamen in accountformulieren werden in 7.0.2 niet opgeslagen; *Vacatures › Zoekformulier*
werd bewaard maar nooit gebruikt.

## Bewust anders / vervallen

- LinkedIn-widget en "Solliciteer met LinkedIn" (de knop deed in 7.0.2 al niets; de API bestaat niet meer).
- SOAP- en php-proxy (Core kent alleen JSON).
- jQuery UI (formulieren gaan naar Native), orangebox, de eigen updaterklasse, `htmltest.html`, de zip in de repo.
- Feeds Trovit, SimplyHired, uitzendbureau.nl en tinyurl.
- PHP-sessies (nu cookie + transient: anonieme pagina's zijn cachebaar).
- Minimaal PHP 8.2 en WordPress 6.6.

## Gegevens uit EazyMatch (nieuw in 8.0)

| Onderdeel | 7.0.2 | 8.0.0 | Bewijs |
| --- | --- | --- | --- |
| Taal | instelling `emol_lang` | volgt WordPress (`determine_locale()`); de optie wordt bij het bijwerken verwijderd | ⚠ |
| Bedrijfsnaam, adres, e-mail, telefoon | alleen WordPress-velden | `licence.websiteProfile` (Core prod-v5), WordPress-veld gaat per veld voor; oude Core = gedrag 7.x | ⚠ unit `SetupTest` |
| Verantwoordelijke in de AVG-tekst | WordPress-velden | idem, uit EazyMatch met WordPress als uitzondering | ⚠ unit |
| Contactblok manager | naam/e-mail/telefoon/foto handmatig per gebruiker | `job.getManagerContactPublished` / `getManagerPicturePublished`; handmatig = uitzondering | ⚠ unit |
| Feeds: bedrijfsnaam | instancenaam | naam uit EazyMatch (anders instancenaam) | ⚠ |
| JSON-LD `jobLocation` | bedrijfsadres uit WordPress | adres van de vacature, anders bedrijfsadres | ⚠ |
| Logo | alleen mediabibliotheek | `licence.websiteLogo` bij het activeren van het thema of met een knop (geen svg) | ⚠ |
