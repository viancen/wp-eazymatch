# EazyMatch Recruitment

WordPress-thema voor vacaturewebsites die draaien op de EazyMatch-plugin
(`wp-eazymatch`). Het thema levert de site-opmaak; alle vacaturedata komt uit de
plugin via de `[eazymatch]`-shortcodes.

- Vereist WordPress 6.0 of nieuwer en PHP 7.4 of nieuwer.
- Vereist de actieve EazyMatch-plugin voor vacatures, zoeken en solliciteren.

## Installeren

Het thema zit in de EazyMatch-plugin (8.0 en nieuwer) en installeer je vanuit de
plugin, zonder zipbestand:

1. Activeer de EazyMatch-plugin. De installatie-assistent opent vanzelf
   (**EazyMatch > Installatie**).
2. Stap 1: vul de verbinding in en test. Stap 2: **Alle ontbrekende pagina's
   aanmaken**.
3. Stap 3: **Thema installeren en activeren**. Alleen als je site ze nog niet
   heeft, maakt de plugin een hoofdmenu (menupositie **Hoofdmenu**), zet het logo
   uit EazyMatch en (als aangevinkt) een homepagina met zoekbalk als voorpagina.
4. Zet **Instellingen > Permalinks** op **Berichtnaam** als dat nog niet zo is.

Later kan het ook via **EazyMatch > EazyTheme** of de link **Thema installeren**
bij de plugin in het pluginoverzicht. Kan WordPress op de server niet in de
themamap schrijven, dan biedt dat scherm het thema als zipbestand aan.

## Bijwerken

Het thema wordt met de plugin mee bijgewerkt, zolang je de bestanden van het
thema niet zelf hebt aangepast (de plugin houdt per bestand een controlesom bij).
Is er iets aangepast, dan meldt het dashboard dat er een nieuwe versie is, met
**Toch bijwerken**. Zet eigen aanpassingen daarom in een child-thema.

## EazyTheme

Onder **EazyMatch > EazyTheme** stel je de primaire kleur en het logo in. Die
waarden blijven bewaard als je van thema wisselt.

## Pagina's

De pagina's (vacatures, vacature, solliciteren, bedankt, open sollicitatie,
kandidaten, werkgevers, accounts) maakt en beheert de plugin onder **EazyMatch >
Pagina's**; elke pagina bevat het blok *EazyMatch-pagina*. Het thema herkent die
pagina's (ruimere opmaak) en gebruikt `eazymatch_page_url()` voor links naar
vacatures en de open sollicitatie. Zonder aangemaakte pagina's toont het thema
in het dashboard een melding met een link naar de assistent.

## Instellingen in de Customizer

Onder **Weergave > Customizer**:

- **Kleuren** – hoofdkleur en accentkleur. De hele site, inclusief de
  plugin-onderdelen, neemt deze kleuren over.
- **Header** – tekst en url van de knop rechts in de header. Leeg gelaten wijst
  de knop automatisch naar de vacaturepagina uit de EazyMatch-instellingen.
- **Homepage: hero** – bovenkopje, titel, introtekst, knop,
  achtergrondafbeelding, het zoekformulier in de hero en kerncijfers
  (één per regel als `120+ | openstaande vacatures`).
- **Homepage: vacatures** – titel, introtekst en de parameters van
  `[eazymatch view="jobs"]`: aantal, competentie-id's en het tekstblok dat als
  korte tekst dient (`job-teaser-text`).
- **Homepage: oproep** – het blok voor een open sollicitatie.
- **Footer** – de tekst onderin.

## Menu's en widgets

Menuposities: **Hoofdmenu**, **Footermenu** en **Juridisch menu (onderaan)**.
Widgetgebieden: **Zijbalk** (bij berichten en archieven) en **Footer kolom 1-3**.

## Sjablonen

- `front-page.php` – vacature-homepage met hero, zoekformulier, vacaturelijst,
  stappenplan, de eigen inhoud van de homepagina en een oproepblok.
- `template-vacatures.php` – paginasjabloon **Vacatureoverzicht** dat het
  zoekformulier en de resultaten zelf plaatst, zonder shortcodes in de inhoud.
- `page.php` – pagina's; pagina's met een `[eazymatch]`-shortcode krijgen de
  volle breedte zonder zijbalk.
- `single.php`, `archive.php`, `index.php`, `search.php`, `404.php` – berichten
  en overige weergaven.

## Styling van de plugin-onderdelen

`assets/css/eazymatch.css` stylet de markup die de plugin genereert:
vacaturekaarten (`.emol-job-result-item`), het zoekwidget (`.emol_widget`), de
vacaturedetailpagina (`#emol-job-container`), de paginering
(`.emol-pagnation`), formulieren (`.emol_form_row`, `.emol-text-input`), het
contactblok van de manager en de cv-database.

Aanvullende CSS blijft mogelijk via **EazyMatch > Styling**; die wordt na het
thema geladen.

## Aandachtspunten

- Sluit de sollicitatiepagina uit van volledige paginacache.
- Zonder actieve plugin tonen de vacatureonderdelen een melding die alleen voor
  beheerders zichtbaar is.
- Maak geen gewone pagina's met de dummy-slugs; die zijn virtueel.

## Licentie

GPLv2 of later.
