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

## 3. De installatie-assistent

Na het activeren opent de plugin **EazyMatch > Overzicht** met de installatie-assistent.
In vier stappen staat de site klaar; je kunt de assistent later altijd opnieuw openen
(Overzicht › *De installatie-assistent opnieuw doorlopen*).

1. **Verbinding.** Vul in wat je van EazyMatch hebt gekregen:

   - **API-adres:** normaal `https://api.eazymatch.cloud`;
   - **Instance-naam:** de instancenaam van het EazyMatch-account;
   - **Key:** de verstrekte API-key;
   - **Secret:** het verstrekte API-secret (wordt na opslaan nooit meer getoond;
     laat het veld leeg om het bewaarde secret te houden).

   Klik op **Opslaan en testen**. Pas als EazyMatch antwoordt, kun je verder.
   Zolang er geen werkende verbinding is, tonen de andere EazyMatch-schermen
   alleen een knop naar de assistent.
2. **Pagina's.** Met **Alle ontbrekende pagina's aanmaken** maakt de plugin per
   functie een gewone, gepubliceerde WordPress-pagina met het blok
   *EazyMatch-pagina*. Of kies per functie een bestaande pagina in de lijst (zie
   hoofdstuk 5).
3. **Thema (optioneel).** Met één klik het meegeleverde thema **EazyMatch
   Recruitment** installeren en activeren (zie hoofdstuk 6). Je eigen thema werkt
   ook.
4. **Klaar.** Links naar je vacaturepagina en de belangrijkste instellingen.

**Taal:** de plugin volgt de taal van WordPress (**Instellingen > Algemeen >
Sitetaal**, of de profieltaal van de beheerder in het dashboard). Een aparte
taalinstelling is er niet meer.

**EazyMatch > Instellingen > Verbinding** bevat dezelfde verbindingsvelden en
**Verbinding testen**; **Cache legen** staat onder **Instellingen > Onderhoud** (de
plugin bewaart vacatures, lijsten en termen een paar minuten, nooit persoonsgegevens). Een gewijzigde key, secret, instance of
API-adres maakt de oude verbinding en de cache automatisch ongeldig; tot er
opnieuw getest is, gaan de schermen op slot.

### Bedrijfsgegevens

Naam, adres, e-mail, telefoon en logo van je bedrijf komen uit EazyMatch (de
gelicenseerde bedrijven). Ze worden gebruikt voor Google for Jobs, de feeds en de
privacyverklaring. Heb je meer vestigingen, kies dan onder **Instellingen > Verbinding** welke de
website gebruikt (standaard het hoofdbedrijf). Vul een adresveld alleen in als je
iets anders wilt dan in EazyMatch; leeg = uit EazyMatch. Een EazyMatch-versie die
deze gegevens nog niet levert, werkt zoals 7.x met alleen de WordPress-velden.

## 4. Permalinks

De plugin gebruikt leesbare URL's voor vacatures, zoekfilters en sollicitaties.
Kies onder **Instellingen > Permalinks** **Berichtnaam** of een andere niet-lege
structuur. Na het wijzigen van een EazyMatch-pagina vernieuwt de plugin de
routeringsregels zelf.

## 5. De EazyMatch-pagina's

Elke functie is een gewone WordPress-pagina met het blok **EazyMatch-pagina**.
Werk je met de klassieke editor of een pagebuilder, dan is het blok niet nodig: de
plugin zet de inhoud dan onder de eigen tekst van de pagina. Beheer ze onder
**EazyMatch > Website > Pagina's**: per functie een keuzelijst met je pagina's, een knop om
een ontbrekende pagina aan te maken, en links om te bekijken of te bewerken.

| Functie | Standaardadres | Wat de pagina toont |
| --- | --- | --- |
| Vacatures | `/vacatures/` | zoekformulier en resultaten; filters als `/vacatures/free,zorg/` |
| Vacature | `/vacature/` | één vacature: `/vacature/wondverpleegkundige-6/` |
| Solliciteer | `/solliciteren/` | formulier voor een vacature: `/solliciteren/wondverpleegkundige-6/` |
| Open sollicitatie | `/open-sollicitatie/` | solliciteren zonder vacature |
| Bedankt | `/bedankt/` | na een geslaagde sollicitatie; eigen tekst |
| Kandidaten | `/kandidaten/` | geanonimiseerde profielen met zoeken |
| Kandidaat | `/kandidaat/` | één profiel: `/kandidaat/{naam}-3/` |
| Werkgevers | `/werkgevers/` | inschrijving van bedrijven en aanvragen voor een kandidaat |
| Mijn account | `/mijn-account/` | inloggen en profiel voor kandidaten |
| Werkgeversaccount | `/werkgeversaccount/` | inloggen en gegevens voor contactpersonen |

- Je mag een pagina hernoemen, een andere slug geven, in een menu zetten of eigen
  tekst en blokken boven of onder het EazyMatch-blok zetten. Adressen eronder
  (een vacature, `/mijn-account/edit/`) volgen de pagina vanzelf.
- In het paginaoverzicht van WordPress staat bij zo'n pagina "EazyMatch: …".
- Een pagina die in de prullenbak gaat, wordt ontkoppeld; de assistent en het
  scherm Pagina's melden dat hij ontbreekt.
- Een pagina die al voor een andere functie gebruikt wordt, kun je niet nog eens
  kiezen.

**Bijwerken vanaf 7.x:** had je virtuele adressen (bijvoorbeeld
`vacature-detail`), dan krijgt de nieuwe pagina dat adres, zodat bestaande links
gewoon werken. Kies je een pagina met een ander adres, dan sturen de oude
adressen permanent (301) door naar de pagina, ook voor zoekmachines.

## 6. Het thema EazyMatch Recruitment

Onder **EazyMatch > Website > Uiterlijk** (en in stap 3 van de assistent):

- **Thema installeren en activeren:** kopieert het meegeleverde thema naar
  `wp-content/themes/eazymatch-recruitment` en activeert het. Alleen als je site
  ze nog niet heeft, maakt de plugin daarbij een **hoofdmenu** (Home, Vacatures,
  Open sollicitatie, Werkgevers, Mijn account), zet het **logo** uit EazyMatch en
  (als je dat aanvinkt) een homepagina met zoekbalk als voorpagina.
- **Bijwerken:** het thema wordt met de plugin mee bijgewerkt. Heb je bestanden
  van het thema zelf aangepast, dan gebeurt dat niet en meldt het dashboard dat er
  een nieuwe versie is (met **Toch bijwerken**). Zet eigen aanpassingen daarom in
  een child-thema; dat blijft altijd ongemoeid.
- **Kleur en logo:** blijven bewaard als je van thema wisselt. **Logo uit
  EazyMatch gebruiken** haalt het logo opnieuw op.
- Kan WordPress op je server zelf geen thema's installeren (geen schrijfrechten),
  dan biedt het scherm het thema als zipbestand aan om via **Weergave > Thema's >
  Nieuw thema** te uploaden.

### Contactpersoon bij een vacature

Naam, e-mail, telefoon en foto van de contactpersoon komen uit EazyMatch (de
manager van de vacature). Onder **EazyMatch > Vacatures > Contactpersonen** zet je het contactblok
aan en vul je per manager alleen iets in als je iets anders wilt tonen. De foto
wordt via de site zelf geleverd (`/wp-json/eazymatch/v1/manager-photo/{vacature}`),
alleen voor gepubliceerde vacatures.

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
(mits bij **Meta-omschrijving** onder **EazyMatch > Vacatures > Vacaturepagina**
*Overzicht (zoekresultaten)* aan staat). Met `job-teaser-text` wijs je in plaats daarvan één van de
tekstblokken van de vacature aan:

```text
[eazymatch view="jobs" limit="5" job-teaser-text="12"]
[eazymatch view="jobpage" job-teaser-text="12"]
```

De waarde is het id van het tekstblok, of de originele EazyMatch-titel van het
blok (bijvoorbeeld `job-teaser-text="Wij bieden"`). De beschikbare tekstblokken
met hun id's staan onderaan **EazyMatch > Instellingen > Shortcodes**. Is het blok bij een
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
Vacatures > Overzicht en zoeken** (met een eigen titel per groep). Leeg = alle groepen.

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
onder **EazyMatch > Instellingen > Shortcodes**, met een kopieerknop per voorbeeld. Dit overzicht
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
of **Verplicht**; het tabblad **Solliciteren** is het sollicitatieformulier, **Bedrijven**
het bedrijvenformulier. Onder **Matchprofielvragen** voeg je extra vragen toe
(keuzelijst of vinkjes). De privacyverklaring staat onder **Formulieren > Privacy (AVG)**.

Sollicitatie- en reactieformulieren worden automatisch beschermd met ALTCHA
(proof-of-work, zonder externe dienst) en een honeypot. Daarvoor zijn geen
Google-sleutels of extra instellingen nodig. Geüploade bestanden worden op hun
echte inhoud gecontroleerd (niet op wat de browser opgeeft); maximaal 10 MB, of minder als de server een lagere uploadlimiet heeft.

De formulieren zijn toegankelijk (WCAG 2.2 AA): elke fout staat bij het veld én in
een samenvatting bovenaan die de focus krijgt, en een formulier kan niet twee keer
worden verzonden.

Controleer daarnaast:

- onder **Formulieren > Solliciteren**: of sollicitaties als webaanmelding of direct
  als kandidaat worden verwerkt, de succesmelding, en het e-mailadres en de knoptekst
  voor solliciteren per e-mail;
- onder **Vacatures > Overzicht en zoeken**: welke vacaturegegevens zichtbaar zijn,
  het aantal vacatures per pagina en de melding bij geen resultaten;
- onder **Vacatures > Filter**: welke vacatures op de site komen.

## 10. Optionele onderdelen

Het menu **EazyMatch** heeft zes onderdelen; de meeste hebben tabbladen (elk tabblad
heeft een eigen adres, bijvoorbeeld `admin.php?page=emol-jobs&tab=detail`):

| Menu | Tabbladen |
|---|---|
| **Overzicht** | status van de site; de installatie-assistent zolang de installatie niet klaar is |
| **Vacatures** | Overzicht en zoeken · Vacaturepagina (tekstblokken, titel, deelknoppen, Google for Jobs) · Contactpersonen · Filter |
| **Formulieren** | Solliciteren · Bedrijven · Kandidaataccount · Privacy (AVG) |
| **Kandidaten** | de CV-database: kandidaatprofielen en hun filter |
| **Website** | Pagina's · Uiterlijk (kleur, logo, formulierstijl, thema, eigen CSS) · Feeds |
| **Instellingen** | Verbinding · Shortcodes · Onderhoud (fabrieksinstellingen, export/import, cache) |

Oude links en bladwijzers (`emol-job`, `emol-avg`, `emol-theme` …) sturen door naar het
juiste scherm en tabblad.

Alleen nodig als de website deze functies gebruikt:

- **Vacatures > Contactpersonen:** contactpersoon en contactblok bij een vacature;
- **Kandidaten:** kandidaatprofielen en hun filter; het bedrijvenformulier en de
  melding na een aanvraag staan onder **Formulieren > Bedrijven**;
- **Formulieren > Kandidaataccount:** de tabbladen die een ingelogde kandidaat ziet;
  per tabblad kies je de velden en hun volgorde (ook verplicht, een tak van een boom
  en kolomnamen van tabellen);
- **Website > Feeds:** XML/RSS/JSON-feeds voor Indeed, Jooble en Adzuna en eigen
  feeds. Deelknoppen (LinkedIn, Facebook, X, WhatsApp, e-mail) en Google for Jobs
  (JSON-LD) staan onder **Vacatures > Vacaturepagina**.

### Fabrieksinstellingen, export en import

Onder **Instellingen > Onderhoud**:

- **Fabrieksinstellingen terugzetten:** per onderdeel (sollicitatieformulier,
  bedrijvenformulier, vacatureoverzicht, vacaturepagina, feeds, kandidaten,
  uiterlijk, kandidaataccount, filters) terug naar een configuratie die bij de meeste
  recruitmentsites past. De waarden staan in `config/defaults.php`. Verbinding,
  bedrijfsgegevens, pagina's, contactpersonen, eigen teksten en meldingen,
  privacyverklaring, eigen CSS, kleur en logo blijven altijd staan. **Filters** staat
  standaard uit: terugzetten maakt alles zichtbaar wat EazyMatch publiceert.
- **Ongedaan maken:** vóór elke reset of import bewaart de plugin de huidige
  waarden; de laatste wijziging is met één klik terug te draaien.
- **Exporteren en importeren:** een JSON-bestand met alle instellingen behalve
  verbinding, bedrijfsgegevens, pagina's en contactpersonen. Bij importeren kies je
  welke onderdelen je overneemt; elke waarde wordt gecontroleerd en onbekende
  instellingen worden genegeerd.

Een nieuwe installatie (nog geen enkele EazyMatch-instelling) begint met de
fabrieksinstellingen; bestaande sites worden bij een update niet aangepast.

### Weergave

Onder **EazyMatch > Website > Uiterlijk > Formulierweergave** kies je een stijl:

- **Native** volgt het lettertype, de kleuren en de knoppen van je thema (via
  `theme.json`);
- **Atelier**, **Harbor**, **Quartz** en **Signal** zijn eigen stijlen,
  onafhankelijk van je thema.

Alle opmaak van de plugin staat in de CSS-laag `eazymatch`: elke regel van je thema
wint daarvan, zonder `!important`. Met design tokens pas je alles in één keer aan,
bijvoorbeeld onder **Website > Uiterlijk > Eigen CSS**:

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

1. **EazyMatch > Overzicht** toont geen installatie-assistent meer, maar de status.
2. **EazyMatch > Website > Pagina's** toont bij elke functie *Gekoppeld*.
3. De pagina **Vacatures** toont gepubliceerde vacatures.
4. Zoeken en het wissen van filters werken.
5. Een vacature opent op de pagina **Vacature** en geeft geen 404-fout.
6. De sollicitatieknop opent het juiste formulier.
7. Verplichte velden en de ALTCHA-controle worden correct gevalideerd.
8. Een testsollicitatie komt in de juiste EazyMatch-omgeving binnen.
9. De bedankpagina of succesmelding verschijnt na verzenden.
10. De weergave werkt op mobiel en desktop.
11. Caching en een cookiebanner blokkeren het formulier niet.

## 13. Problemen oplossen

### Geen verbinding met EazyMatch

Controleer het API-adres, de instancenaam, key en secret en klik op **Verbinding
testen**. De melding bovenaan noemt de fout uit EazyMatch.

### Een vacature- of sollicitatielink geeft een 404-fout

Controleer onder **EazyMatch > Website > Pagina's** of alle functies een gepubliceerde pagina
hebben (badge *Gekoppeld*). Leeg daarna de
websitecache. Een vervallen vacature geeft bewust *410 (verdwenen)*, zodat
zoekmachines hem uit hun index halen.

### Er verschijnen geen vacatures

Controleer of vacatures in EazyMatch gepubliceerd zijn. Controleer daarna het
ingestelde vacaturefilter, eventuele competentie-ID's en het aantal resultaten
per pagina.

### De aangepaste styling verschijnt niet

Controleer of WordPress naar de uploadmap mag schrijven. Sla **EazyMatch >
Website > Uiterlijk** opnieuw op en leeg vervolgens de WordPress-, server- en browsercache.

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
| Pagina's | Elke functie is een echte WordPress-pagina; open **EazyMatch > Overzicht** (installatie-assistent) of **Website > Pagina's** en klik op *Alle ontbrekende pagina's aanmaken*. Oude virtuele adressen sturen door (301) |
| Taal | Volgt de taal van WordPress; de taalinstelling (`emol_lang`) is vervallen |
| Bedrijfsgegevens, manager, logo | Uit EazyMatch; de WordPress-velden gelden alleen nog als uitzondering |
| Feeds en Google for Jobs | Bedrijfsnaam uit EazyMatch (was de instancenaam); werklocatie = adres van de vacature |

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
