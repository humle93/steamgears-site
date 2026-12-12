---
last_mapped_commit: 9fd68aed8a25747b0d008d2ed129da877f8b61d7
last_mapped_at: 2026-12-13
---
# Testmønstre

**Analysis Date:** 2026-12-13

Omfanget er Autopilot 7.119.4, WordPress-tilføjelser og repoets Python- og driftsværktøjer. En test af lokal kilde, en test af den pakkede pluginversion og en måling på produktionssitet svarer på hver sit spørgsmål.

## Test Framework

| Lag | Indgang | Hvad kørslen måler |
| --- | --- | --- |
| PHP-syntaks | `php -l` | PHP-syntaks i `plugins/` og `wordpress/` via `tools/natlige-vaern.sh`. |
| Plugin-smoke | `php plugins/tests/smoke.php` | WordPress-stubs og egen `check($name, $ok)`, med delfiler inkluderet af runneren. |
| Updater | `php plugins/tests/updater_release.php` og `php plugins/tests/updater_cache.php` | Release-lookup, checksum, læsefejl og cache-dom. |
| Python | `python3 tools/test_mcp_rest.py` og `python3 tools/test_release.py` | `unittest` med lokale fixtures, herunder REST-adapter og release-preflight. |
| Status | `python3 projektstatus.py --selftest` og `--check` | Talfelter, append-only historik, scope-ændringer og AUTO-drift. |
| CI-integration | `bash plugins/tests/integration.sh` | Aktivering, tabeller, REST, cron og afinstallation på WordPress med MySQL. |
| Lokal E2E | Scenarier i `tools/wp_*_e2e.py` | Frisk WordPress, SQLite, PHPs HTTP-server og pakket plugin i et midlertidigt miljø. |

Typiske kommandoer fra projektroden:

```bash
php plugins/tests/smoke.php
python3 tools/test_gsd_manager.py
python3 tools/test_mcp_rest.py
python3 projektstatus.py --selftest
python3 projektstatus.py --check
python3 tools/patch_notes.py --check
bash tools/natlige-vaern.sh
```

## Test File Organization

- `plugins/tests/smoke.php` ejer bootstrap og fælles fixtures. Funktionstests ligger i fx `plugins/tests/pinterest.php`, `plugins/tests/openrouter.php`, `plugins/tests/cc-bridge-contract.php` og `plugins/tests/credit-stop.php`.
- Tests af site-tilføjelser ligger i `wordpress/tests/`. Eksempler er `test-design-system.php`, `test-hardening.php` og `test-cron-kicker.php`. `tools/test_payload_trim.php` er et særskilt værn.
- `tools/test_*.py` ligger ved værktøjerne. De 13 WordPress E2E-scenarier bruger fælles miljøkode i `tools/wp_e2e_env.py` og routeren `plugins/tests/router.php`.
- `.github/workflows/plugin-ci.yml` kører PHP 8.0–8.5 smoke og updater. Dets MySQL-job bruger WordPress 6.4, 7.1 og latest på PHP 8.2. `tools/natlige-vaern.sh` samler også værn for MCP, dokumenter og driftsmålinger.

## Test Structure

`plugins/tests/smoke.php` registrerer testfejl i runneren. Det inkluderer `plugins/tests/pinterest.php` sammen med de fælles stubs. Kør hele smoke-filen, når du ændrer en funktionstest, der afhænger af dens bootstrap.

```php
check('pinterest oauth: production is the default', SGAP_Pinterest::api_base() === 'https://api.pinterest.com/v5');
```

Ved fejltest kontrolleres både fejltypen og den sideeffekt, der skal udeblive. Fx kontrollerer `plugins/tests/pinterest.php` scope-afvisningen sammen med antallet af HTTP-kald, så refresh/retry kun sker ved den relevante fejl.

## Mocking

- I PHP erstatter `plugins/tests/smoke.php` WordPress-options, transients, hooks, capabilities og HTTP med lokale stubs. Pinterest bruger `SGAP_Pinterest::$transport` til kontrollerede svar og en optaget kaldeliste. Nulstil transport og opsamlet tilstand mellem scenarier.
- `tools/test_mcp_rest.py` bruger `ThreadingHTTPServer` på en fri loopback-port og tester det faktiske HTTP-/SSE-parseforløb. Serveren lukkes i `tearDownClass()`, og hver test bruger sit eget midlertidige katalog.
- WordPress' reelle boot, $wpdb, aktiveringshooks og routes verificeres i MySQL- eller SQLite-laget. WordPress-stubs beviser ikke, at en ekstern kanal har givet scope eller at en live-site har den nye pluginversion.

## Fixtures and Factories

- `plugins/tests/fixtures/` indeholder bl.a. et JPEG-testbillede og WordPress-opgraderingsstub. `tools/fixtures/` indeholder indlæsnings- og værndata.
- `tools/test_gsd_manager.py` bygger små projektobjekter med sin `project()`-hjælper og tester tilstande som `review`, `blocked` og `paused`.
- `tools/wp_e2e_env.py` opretter installation, PHP-server og SQLite-drop-in i en midlertidig mappe og pakker pluginnet via `tools/release.py`. Brug fixturedata og midlertidige filer til negative tests. Brug friske fixtures til state, der roteres eller forbruges.

## Coverage

- CI konfigurerer `coverage: none` for PHP. Acceptkriterierne er cases, testexitstatus, matrix og de særskilte verifikationsbeviser.
- PHP-smoke målt 11. december på 7.119.0 var 1.895 PASS / 0 FAIL. Den kørsel er historisk, og et nyt tal for 7.119.4 kræver en frisk kørsel med PHP.
- På det kortlagte lokale træ består `projektstatus.py --selftest` 28 værn, `tools/test_gsd_manager.py` 7 tests, `tools/test_mcp_rest.py` 18 tests og `tools/patch_notes.py --check`. `node --check` af Pinterest-scriptet bestod. PHP var ikke til rådighed i kortlægningsmiljøet.

## Test Types

- **Unit og regression.** PHP-smoke og Python-`unittest` dækker beslutningslogik, fejlgrene, tilbagekompatibilitet og inputvalidering. `tools/patch_notes.py` verificerer versionsnoter mod header, konstant og historik.
- **Integration.** `plugins/tests/integration.sh` med `plugins/tests/integration.php` kører WordPress/MySQL. Pakkekontrollen i `.github/workflows/plugin-ci.yml` sammenligner udpakningen med den sporede kilde og kontrollerer checksumformat.
- **End-to-end.** `tools/wp_cc_keys_e2e.py`, `tools/wp_openrouter_e2e.py` og `tools/wp_blog_home_meta_e2e.py` dækker lokale forløb for Command Center-nøgleindgang, OpenRouter-integration og Rank Math-forsidemetadata. Historiske E2E-rapporter har egen dato og versionskontekst.
- **Live.** `tools/live_state.py` og `tools/live_channels.py` måler faktisk site- og kanaltilstand med den relevante adgang. WordPress-installation, ejerklik og scope mod rigtige konti kræver separat verifikation. `tools/natlige-vaern.sh` indgår også i kontrol af backupøvelsens alder via `tools/db_drill_check.py --strict`.

## Common Patterns

- Tjek status efter failure paths. `tools/test_mcp_rest.py` tester afvist handshake og læse-/skriveklassifikation via lokal server. `plugins/tests/pinterest.php` tester tokenudveksling, sandbox-pagination, refresh/retry og frakobling med syntetiske svar.
- Brug `node --check plugins/steamgears-autopilot/assets/pages/pinterest-keys.js` som syntakstjek. Det dækker ikke browserens sekvens for AJAX-baseret boardvalg efterfulgt af hovedformularens Save settings. Denne sekvens hører til browser- eller live-verifikation.
- Læs exitkoden frem for blot at lede efter fejlord. `projektstatus.py --selftest` udskriver bevidst fejlbeskeder fra negative fixtures. Den natlige runner giver først sin samlede status, efter alle værn har kørt.

---

*Testanalyse: 2026-12-13*
<!-- refreshed: 2026-12-13 -->
