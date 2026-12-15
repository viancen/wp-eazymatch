# Tests

Drie soorten, van snel naar volledig:

| Soort | Wat | Commando |
|---|---|---|
| PHPUnit | Eenheden en integratie in WordPress, met een nep-Core (er gaat niets naar buiten). Bevat de **pariteitstest**: wat sollicitatie en bedrijfsinschrijving naar Core sturen moet gelijk zijn aan 7.x (`tests/fixtures/7x/`). | `composer test` |
| Playwright | Gedrag in de browser: zoek-URL, validatie, foutsamenvatting met focus, ALTCHA en honeypot. | `npm run test:e2e` |
| Pariteit (live) | Draait vaste stromen tegen een oude (7.x) en een nieuwe site en vergelijkt elke Core-aanroep. | zie onder |

## PHPUnit

Nodig: een WordPress-installatie (alleen de bestanden) en een **lege** testdatabase; die wordt bij elke run leeggemaakt.

```bash
composer install
WP_CORE_DIR=/pad/naar/wordpress \
WP_TESTS_DB_NAME=wp_tests WP_TESTS_DB_USER=root WP_TESTS_DB_PASSWORD=secret WP_TESTS_DB_HOST=127.0.0.1 \
composer test
```

Met Docker (MariaDB + PHP 8.2 en 8.5): `docker compose -f tests/docker-compose.yml run --rm php82` (of `php85`).

## Playwright

Tegen een draaiende site met de plugin en verbinding met een (test-)Core:

```bash
npx playwright install chromium
EMOL_BASE_URL=http://wp.test:8081 npm run test:e2e
```

## Pariteit met 7.x

`tests/parity/rpc-recorder.php` is een doorgeefluik naar Core dat elke aanroep logt. Zet bij beide sites het
API-adres op een eigen recorder en draai:

```bash
CORE_URL=http://api.eazymatch.test RPC_LOG=/tmp/rpc-old.jsonl php -S 127.0.0.1:8090 tests/parity/rpc-recorder.php &
CORE_URL=http://api.eazymatch.test RPC_LOG=/tmp/rpc-new.jsonl php -S 127.0.0.1:8091 tests/parity/rpc-recorder.php &
node tests/parity/flows.mjs http://127.0.0.1:8080 oud.test /tmp/rpc-old.jsonl baseline/old
node tests/parity/flows.mjs http://127.0.0.1:8081 nieuw.test /tmp/rpc-new.jsonl baseline/new
php tests/parity/rpc-diff.php baseline/old/post-sollicitatie.rpc.json baseline/new/post-sollicitatie.rpc.json
```

Gebruik hiervoor alleen een test-Core: de stromen schrijven sollicitaties en inschrijvingen weg. Let op dat
`config/eazymatch.php` van Core standaard een echte mailserver bevat; zet mail in de test-Core uit.
