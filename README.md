# EazyMatch voor WordPress

Vacatures, sollicitaties, bedrijfsinschrijvingen, kandidaatprofielen en accounts uit
[EazyMatch](https://eazymatch-online.nl) op je WordPress-site. Als blokken, shortcodes
en widgets.

- **Handleiding** (installeren, instellen, problemen oplossen, bijwerken vanaf 7.x):
  [DOCUMENTATIE.md](DOCUMENTATIE.md)
- **Tests**: [tests/README.md](tests/README.md)
- **Pariteit met 7.x**: [docs/PARITEIT.md](docs/PARITEIT.md)

Vereist PHP 8.2+ en WordPress 6.6+.

## Ontwikkelen

```bash
composer install          # PHP-tools (PHPUnit, phpcs)
npm install               # bouwtools
npm run build             # build/ (wordt mee-gecommit; sites hoeven niets te bouwen)
npm run i18n              # .pot, nl_NL en script-vertalingen opnieuw maken
composer test             # PHPUnit (zie tests/README.md)
composer lint             # phpcs: PSR-12 + WordPress-beveiligingsregels
```

Opbouw:

| Map | Inhoud |
| --- | --- |
| `src/` | PHP (PSR-4, `EazyMatch\WordPress\`): API-client, routing, formulieren, accounts, beheer, blokken |
| `templates/` | HTML van de publieke onderdelen (overschrijfbaar vanuit een thema) |
| `assets/src/` | Bronnen: publiek script en CSS, beheer (React), blokeditor, presets |
| `blocks/` | `block.json` per blok |
| `config/shortcodes.php` | Alle views en attributen (bron voor shortcodes, blokken en het overzicht) |
| `languages/` | Vertalingen; bronnen in `languages/source/` |
| `theme/` | Het meegeleverde thema *EazyMatch Recruitment* |
| `tests/` | PHPUnit, Playwright en het pariteit-harnas |
