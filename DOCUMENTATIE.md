# EazyMatch installeren en instellen in WordPress

Deze handleiding is bedoeld voor websitebeheerders die de EazyMatch-plugin in een
WordPress-website willen installeren en de vacatureonderdelen via het CMS willen
plaatsen.

De voorbeelden gaan uit van EazyMatch 8.0. De plugin vraagt WordPress 6.6 of nieuwer
en PHP 8.2 of nieuwer (getest tot en met WordPress 7.2 en PHP 8.5). Kom je van 7.x?
Lees dan eerst [Bijwerken vanaf 7.x](#14-bijwerken-vanaf-7x).

## 1. Benodigdheden

Zorg vóór de installatie voor:

- een WordPress-beheerdersaccount met de bevoegdheid om plugins te installeren;
- een server met PHP 8.2 of nieuwer en WordPress 6.6 of nieuwer;
- een actief EazyMatch-account;
- de EazyMatch-instancenaam, API-key en API-secret;
- een back-up van de website als je een bestaande installatie vervangt.

De standaard API-URL is `https://api.eazymatch.cloud`. Gebruik alleen een andere
URL als EazyMatch die expliciet heeft verstrekt.

> Plaats de API-key en het API-secret nooit in een WordPress-pagina, shortcode,
> template of publiek document. Deze gegevens horen alleen in het afgeschermde
> EazyMatch-instellingenscherm.

## 2. De plugin installeren

### Installeren via het WordPress-dashboard

1. Maak een zipbestand van de map `wp-eazymatch`. In het zipbestand moet
   `wp-eazymatch/wp-eazymatch.php` staan.
2. Log in op WordPress.
3. Ga naar **Plugins > Nieuwe plugin toevoegen > Plugin uploaden**.
4. Selecteer het zipbestand en klik op **Nu installeren**.
5. Klik na de installatie op **Plugin activeren**.

### Installeren via SFTP of het hostingpaneel

1. Upload de volledige map naar `wp-content/plugins/wp-eazymatch/`.
2. Controleer of het hoofdbestand staat op
   `wp-content/plugins/wp-eazymatch/wp-eazymatch.php`.
3. Ga in WordPress naar **Plugins** en activeer **EazyMatch**.

Bij een update mag de bestaande pluginmap worden vervangen nadat een back-up is
gemaakt. De instellingen staan in de WordPress-database en blijven normaal
gesproken behouden.

## 3. De EazyMatch-verbinding instellen

1. Open in het WordPress-dashboard **EazyMatch > Verbinding**.
2. Vul de volgende velden in:

   - **API-adres:** normaal `https://api.eazymatch.cloud`;
   - **Instance-naam:** de instancenaam van het EazyMatch-account;
   - **Key:** de verstrekte API-key;
   - **Secret:** het verstrekte API-secret (wordt na opslaan nooit meer getoond;
     laat het veld leeg om het bewaarde secret te houden);
   - **Taal:** bijvoorbeeld Nederlands.

3. Vul desgewenst het bedrijfsadres en de account-adressen in.
4. Klik op **Wijzigingen opslaan**. De plugin test daarna meteen de verbinding en
   toont bovenaan of die gelukt is.

Met **Verbinding testen** controleer je de verbinding later opnieuw; **Cache legen**
haalt alle gegevens uit EazyMatch opnieuw op (de plugin bewaart vacatures, lijsten
en termen een paar minuten, nooit persoonsgegevens). Een gewijzigde key, secret,
instance of API-adres maakt de oude verbinding en de cache automatisch ongeldig.

## 4. Permalinks voorbereiden

De plugin gebruikt leesbare URL's voor vacaturedetails, zoekfilters en
sollicitaties.

1. Ga naar **Instellingen > Permalinks**.
2. Kies **Berichtnaam** of een andere niet-lege aangepaste structuur.
3. Klik op **Wijzigingen opslaan**.

Na het wijzigen van een EazyMatch-pagina of -adres vernieuwt de plugin de
routeringsregels zelf. Opnieuw opslaan van de permalinks mag, maar is niet meer
nodig.

## 5. De benodigde WordPress-pagina's maken

Maak eerst de onderstaande pagina's via **Pagina's > Nieuwe pagina toevoegen**.

- **Blokeditor (aanbevolen):** voeg een blok uit de categorie **EazyMatch** toe,
  bijvoorbeeld *Zoekformulier vacatures* en *Zoekresultaten vacatures*. Je ziet
  meteen een voorbeeld; de instellingen staan in de zijbalk. Zie
  [Blokken](#blokken).
- **Klassieke editor of pagebuilder:** plak de shortcode in de inhoud, of gebruik
  het blok **Shortcode** of de shortcode-widget van Elementor, Divi enz.

Blok en shortcode tonen precies hetzelfde. Plak shortcodes niet in een HTML- of
PHP-blok.

> Gebruik je het meegeleverde **EazyMatch Recruitment**-thema, dan maakt het thema
> deze pagina's voor je aan: **EazyMatch > EazyTheme > Pagina's aanmaken**.

### Pagina 1: Vacatures

- Titel: `Vacatures`
- Aanbevolen slug: `vacatures`
- Inhoud:

```text
[eazymatch view="searchjobs" settings="title=Zoek een vacature|button=Zoeken|reset=Alle vacatures tonen"]

[eazymatch view="jobpage"]
```

De eerste shortcode toont het zoekformulier. De tweede toont de resultaten en
verwerkt filters uit de URL.

### Pagina 2: Vacature

- Titel: `Vacature`
- Aanbevolen slug: `vacature`
- Inhoud:

```text
[eazymatch view="job"]
```

Deze pagina is de container voor één vacature. Het vacature-ID wordt automatisch
via de URL aan de pagina doorgegeven.

### Pagina 3: Solliciteren

- Titel: `Solliciteren`
- Aanbevolen slug: `solliciteren`
- Inhoud:

```text
[eazymatch view="apply"]
```

Deze pagina toont het sollicitatieformulier voor de gekozen vacature.

### Pagina 4: Bedankt

- Titel: `Bedankt voor je sollicitatie`
- Aanbevolen slug: `bedankt`
- Inhoud: een normale bevestigingstekst zonder EazyMatch-shortcode.

Publiceer alle vier de pagina's voordat je ze in EazyMatch selecteert.

## 6. De pagina's aan EazyMatch koppelen

Ga naar **EazyMatch > Vacatures** en kies onder **Pagina's**:

| Instelling | Te kiezen pagina |
| --- | --- |
| Vacaturepagina | Vacature |
| Zoekresultatenpagina | Vacatures |
| Sollicitatiepagina | Solliciteren |
| Bedankpagina | Bedankt voor je sollicitatie |

Onder **Adressen** staan adressen die de plugin zelf maakt (virtuele pagina's). Ze
worden gebruikt als er geen pagina gekozen is, en voor oudere links, widgets en
feeds. Vul alleen een slug in, zonder domeinnaam en zonder `/`. Voorbeeld:

| Instelling | Voorbeeldslug |
| --- | --- |
| Vacature weergave url | `vacature-detail` |
| Zoek-url | `vacatures-zoeken` |
| Sollicitatie-url | `reageren-vacature` |
| Url voor open sollicitatie | `open-sollicitatie` |

Maak geen gewone WordPress-pagina's met deze slugs en gebruik een slug niet voor
twee instellingen. Klik op **Wijzigingen opslaan**.

## 7. Vacatures op andere pagina's plaatsen

Een compacte vacaturelijst kan op iedere pagina, landingspagina of homepage
worden geplaatst:

```text
[eazymatch view="jobs" limit="5"]
```

`limit` bepaalt het maximale aantal getoonde vacatures. Gebruik een positief
geheel getal.

Filteren op competentie-ID's kan als volgt:

```text
[eazymatch view="jobs" limit="10" competences="31,152"]
```

Gebruik alleen numerieke competentie-ID's uit het EazyMatch-matchprofiel.

### Een tekstblok als korte tekst in het overzicht

Standaard toont het overzicht de omschrijving van de vacature als korte tekst
(mits **Korte omschrijving in zoekresultaat?** onder **EazyMatch > Vacatures**
aan staat). Met `job-teaser-text` wijs je in plaats daarvan één van de
tekstblokken van de vacature aan:

```text
[eazymatch view="jobs" limit="5" job-teaser-text="12"]
[eazymatch view="jobpage" job-teaser-text="12"]
```

De waarde is het id van het tekstblok, of de originele EazyMatch-titel van het
blok (bijvoorbeeld `job-teaser-text="Wij bieden"`). De beschikbare tekstblokken
met hun id's staan onderaan **EazyMatch > Shortcodes**. Is het blok bij een
vacature leeg of bestaat het niet, dan wordt voor die vacature de gewone
omschrijving getoond.

Een los zoekformulier kan ook elders worden geplaatst:

```text
[eazymatch view="searchjobs" settings="title=Vind jouw baan|button=Zoeken|reset=Wis filters"]
```

Scheid de onderdelen van `settings` met een verticale streep (`|`). Sinds 8.0 is
`settings` optioneel: zonder verschijnt er geen titel, een knop **Zoeken** en geen
link om de filters te wissen.

Welke kenmerkgroepen het zoekformulier toont, kies je onder **EazyMatch >
Vacatures > Zoekformulier** (met een eigen titel per groep). Leeg = alle groepen.

## 8. Overzicht van beschikbare shortcodes

| Shortcode | Functie | Parameters |
| --- | --- | --- |
| `[eazymatch view="jobs"]` | Compacte lijst met vacatures | `limit`, `competences`, `job-teaser-text` |
| `[eazymatch view="searchjobs" settings="..."]` | Zoekformulier voor vacatures | `settings` |
| `[eazymatch view="jobpage"]` | Volledige vacaturezoekresultaten | `job-teaser-text` |
| `[eazymatch view="job"]` | Eén vacature | – |
| `[eazymatch view="apply"]` | Sollicitatieformulier | – |
| `[eazymatch view="cv"]` | Compacte lijst uit de CV-database | – |
| `[eazymatch view="react"]` | Reactieformulier voor een kandidaat | `applicant_id` |

Voor de normale vacaturewebsite zijn de eerste vijf shortcodes voldoende.

Een volledig overzicht van alle shortcodes, hun parameters (type, standaardwaarde,
voorbeeld) en de beschikbare tekstblokken voor `job-teaser-text` staat in het CMS
onder **EazyMatch > Shortcodes**, met een kopieerknop per voorbeeld. Dit overzicht
komt uit `config/shortcodes.php`; een nieuwe shortcode of parameter hoeft alleen
daar te worden toegevoegd.

### Blokken

Elke shortcode en elke widget is ook een blok (categorie **EazyMatch**):

| Blok | Gelijk aan |
| --- | --- |
| Vacatures | `[eazymatch view="jobs"]` |
| Zoekformulier vacatures | `[eazymatch view="searchjobs"]` |
| Zoekresultaten vacatures | `[eazymatch view="jobpage"]` |
| Vacature | `[eazymatch view="job"]` |
| Sollicitatieformulier | `[eazymatch view="apply"]` |
| Kandidaatprofielen | `[eazymatch view="cv"]` |
| Bedrijfsinschrijving | `[eazymatch view="react"]` |
| Account | widget *Login* |
| Tagwolk | widget *Tags* |
| Laatste vacatures | widget *Top 5* |
| Vacatures per kenmerk | widget *Vacatures per type* |
| Profielen per kenmerk | widget *CV's per type* |

Blokken werken ook in de site-editor (blokthema's) en in widgetgebieden. De
klassieke widgets blijven bestaan, met hun instellingen.

## 9. Formulieren en spambeveiliging instellen

Ga naar **EazyMatch > Formulieren** om per invoerveld te kiezen: **Nee**, **Ja**
of **Verplicht**. Onder **Vragen uit het matchprofiel** voeg je extra vragen toe
(keuzelijst of vinkjes). De privacyverklaring staat onder **Privacy (AVG)**.

Sollicitatie- en reactieformulieren worden automatisch beschermd met ALTCHA
(proof-of-work, zonder externe dienst) en een honeypot. Daarvoor zijn geen
Google-sleutels of extra instellingen nodig. Geüploade bestanden worden op hun
echte inhoud gecontroleerd (niet op wat de browser opgeeft); maximaal 10 MB, of minder als de server een lagere uploadlimiet heeft.

De formulieren zijn toegankelijk (WCAG 2.2 AA): elke fout staat bij het veld én in
een samenvatting bovenaan die de focus krijgt, en een formulier kan niet twee keer
worden verzonden.

Controleer onder **EazyMatch > Vacatures** daarnaast:

- of sollicitaties als webaanmelding of direct als kandidaat worden verwerkt;
- het e-mailadres en de begeleidende e-mailtekst;
- de succesmelding en de melding bij geen resultaten;
- het aantal vacatures per pagina;
- welke vacaturegegevens en filters zichtbaar zijn.

## 10. Optionele onderdelen

De overige menuonderdelen zijn alleen nodig als de website deze functies gebruikt:

- **Managers:** contactpersoon en contactblok bij een vacature;
- **CV-database:** kandidaatprofielen, filters en reactie-URL's;
- **Accountformulieren:** de tabbladen die een ingelogde kandidaat ziet; per
  tabblad kies je de velden en hun volgorde (ook verplicht, een tak van een boom
  en kolomnamen van tabellen);
- **Privacy (AVG):** verantwoordelijke en privacyverklaring;
- **Styling:** eigen CSS en het verwijderen van HTML uit omschrijvingen;
- **Connectiviteit:** deelknoppen (LinkedIn, Facebook, X, WhatsApp, e-mail),
  Google for Jobs (JSON-LD) en XML/RSS/JSON-feeds voor Indeed, Jooble en Adzuna;
- **EazyTheme:** kleur en logo van het meegeleverde thema, en het downloaden en
  installeren ervan.

### Weergave

Onder **EazyMatch > Verbinding > Formulierweergave** kies je een stijl:

- **Native** volgt het lettertype, de kleuren en de knoppen van je thema (via
  `theme.json`);
- **Atelier**, **Harbor**, **Quartz** en **Signal** zijn eigen stijlen,
  onafhankelijk van je thema.

Alle opmaak van de plugin staat in de CSS-laag `eazymatch`: elke regel van je thema
wint daarvan, zonder `!important`. Met design tokens pas je alles in één keer aan,
bijvoorbeeld onder **Styling**:

```css
.emol {
	--emol-accent: #0a7c5a;
	--emol-radius: 0.25rem;
	--emol-font: "Inter", sans-serif;
}
```

De eigen CSS wordt opgeslagen als `eazymatch.style.css` in de WordPress-uploadmap.
Die map moet beschrijfbaar zijn. Schakel feed- en deelopties alleen in als ze
gebruikt worden.

## 11. Cache en beveiliging

- Pagina's voor anonieme bezoekers (vacatures, zoeken, formulieren) mogen in de
  paginacache: de plugin gebruikt geen PHP-sessies meer. Ingelogde pagina's
  (accounts) sturen zelf `no-cache`. Sluit `/wp-json/eazymatch/` uit van de cache
  (de ALTCHA-opgave moet steeds nieuw zijn).
- Deel API-gegevens niet met redacteuren die ze niet nodig hebben.
- Gebruik HTTPS voor de hele website.
- Test formulieren altijd ook in een privévenster, dus zonder ingelogde
  WordPress-sessie.
- Verwijder of anonimiseer testsollicitaties volgens het privacybeleid van de
  organisatie.

## 12. Oplevercontrole

Controleer na de configuratie minimaal het volgende:

1. **EazyMatch > Verbinding** toont *Verbonden met EazyMatch*.
2. De pagina **Vacatures** toont gepubliceerde vacatures.
3. Zoeken en het wissen van filters werken.
4. Een vacature opent op de pagina **Vacature** en geeft geen 404-fout.
5. De sollicitatieknop opent het juiste formulier.
6. Verplichte velden en de ALTCHA-controle worden correct gevalideerd.
7. Een testsollicitatie komt in de juiste EazyMatch-omgeving binnen.
8. De bedankpagina of succesmelding verschijnt na verzenden.
9. De weergave werkt op mobiel en desktop.
10. Caching en een cookiebanner blokkeren het formulier niet.

## 13. Problemen oplossen

### Geen verbinding met EazyMatch

Controleer het API-adres, de instancenaam, key en secret en klik op **Verbinding
testen**. De melding bovenaan noemt de fout uit EazyMatch.

### Een vacature- of sollicitatielink geeft een 404-fout

Controleer of de geselecteerde pagina's gepubliceerd zijn, alle slugs uniek zijn
en de slugs onder **Adressen** niet als gewone pagina bestaan. Leeg daarna de
websitecache. Een vervallen vacature geeft bewust *410 (verdwenen)*, zodat
zoekmachines hem uit hun index halen.

### Er verschijnen geen vacatures

Controleer of vacatures in EazyMatch gepubliceerd zijn. Controleer daarna het
ingestelde vacaturefilter, eventuele competentie-ID's en het aantal resultaten
per pagina.

### De aangepaste styling verschijnt niet

Controleer of WordPress naar de uploadmap mag schrijven. Sla **EazyMatch >
Styling** opnieuw op en leeg vervolgens de WordPress-, server- en browsercache.

### Het formulier wordt niet verzonden

Test zonder cache en controleer de verplichte velden. Als het formulier niet
verstuurt, controleer dan of de ALTCHA-widget laadt (JavaScript niet geblokkeerd)
en of `/wp-json/eazymatch/v1/altcha` bereikbaar is en niet gecachet wordt.

## 14. Bijwerken vanaf 7.x

Versie 8 is een volledige herbouw op de nieuwe EazyMatch-Core. Alles wat je site
gebruikt blijft werken:

- alle shortcodes met hun attributen, alle `emol_*`-instellingen, de adressen
  (ook oude links en feeds) en de veldnamen van de formulieren;
- geplaatste widgets met hun instellingen;
- een thema dat de globals `$jobInfo` / `$emol_job` of de CSS-klassen `emol-*`
  gebruikt (de oude klassen blijven tot versie 9 naast de nieuwe staan).

Wel anders:

| Wat | 8.0 |
| --- | --- |
| Minimale versies | PHP 8.2, WordPress 6.6 (lager: de plugin blijft uit en toont een melding) |
| jQuery UI-weergave | Vervallen; sites met jQuery UI gaan automatisch naar **Native** |
| LinkedIn-widget en -knop | Vervallen (de koppeling bestond niet meer) |
| Feeds SimplyHired, Trovit, tinyurl, uitzendbureau.nl | Vervallen; de adressen geven *410* |
| Vervallen vacature | *410* in plaats van een lege pagina |
| Sessies | Cookie + tijdelijke opslag i.p.v. PHP-sessies (cachebaar) |
| Teksten | Via WordPress-vertalingen (`wp-eazymatch`), termen uit EazyMatch |
| Updates | Via GitHub (Update URI), zoals andere plugins |

Maak vooraf een back-up, werk de plugin bij en controleer de punten uit
[Oplevercontrole](#12-oplevercontrole).

## 15. Voor ontwikkelaars

**Templates overschrijven:** kopieer een bestand uit `templates/` naar
`{je-thema}/eazymatch/` (bijvoorbeeld `eazymatch/jobs/item.php`).

**Functies:** `eazymatch_current_job()` (de vacature van de huidige pagina),
`eazymatch_terms('{Jobs}')` en `eazymatch_term('job', true)` (termen uit EazyMatch),
`eazymatch_is_logged_in()`.

**Filters en acties:**

| Hook | Doel |
| --- | --- |
| `eazymatch_template` | Ander templatebestand kiezen |
| `eazymatch_load_styles` | `false`: de plugin laadt geen CSS |
| `eazymatch_application_data` | Gegevens van een sollicitatie vóór verzending aanpassen |
| `eazymatch_company_registration_data` | Idem voor een bedrijfsinschrijving |
| `eazymatch_job_posting_schema` | JSON-LD voor Google for Jobs aanpassen |
| `eazymatch_upload_max_bytes` | Maximale bestandsgrootte (standaard 10 MB of de lagere serverlimiet) |
| `eazymatch_cache_ttl` | Hoe lang gegevens uit EazyMatch bewaard worden |
| `eazymatch_api_request_args` | Opties van de HTTP-aanvraag naar EazyMatch |
| `eazymatch_application_sent` | Na een geslaagde sollicitatie (bijv. voor analytics) |
| `eazymatch_company_registered` | Na een geslaagde bedrijfsinschrijving |
| `eazymatch_api_error` | Bij een fout van EazyMatch (logging) |

**Tests:** zie `tests/README.md`.

## Ondersteuning

Noteer bij een supportmelding:

- de WordPress-, PHP- en EazyMatch-pluginversie;
- de URL waarop het probleem optreedt;
- de exacte foutmelding;
- de stappen waarmee de fout herhaald kan worden.

Stuur nooit API-secrets, persoonsgegevens of volledige sollicitatiegegevens mee
in een onbeveiligde e-mail.
