# Testkort

**Kortlagt:** 2026-12-11 · **Kildegrundlag:** `main` ved `a601eb0049c1ed14cc5a8f5a8b301c5732903745` · **Plugin:** `7.119.0`.

Kommandoer og testlag nedenfor er læst i kilde/CI. “Målt i dette pas”, historiske rapporter og blot konfigurerede job holdes adskilt. En testfil eller et workflow er ikke i sig selv et grønt resultat.

## Testlag og indgange

| Lag | Indgang | Hvad det kan dokumentere |
| --- | --- | --- |
| Plugin-smoke med WordPress-stubs | `php plugins/tests/smoke.php` | Domænelogik, ind-/uddata, ruter, indstillinger, AI-fejlstop, kø, kanaler, pairing, adminflader og CC-kontrakter mod stubs |
| Selvopdatering | `php plugins/tests/updater_release.php` og `php plugins/tests/updater_cache.php` | Release-/checksumfejl og cacheadfærd; køres særskilt i Plugin CI |
| PHP-syntaks | `php -l` pr. fil | Parsning; Plugin CI gennemgår `plugins/`, natlige værn gennemgår `plugins/` og `wordpress/` |
| WordPress + MySQL | `bash plugins/tests/integration.sh` | Installation/aktivering, rigtige tabeller, REST med applikationsadgangskode, HTTP-redirect/RSS, cron og afinstallation |
| WordPress + SQLite | `tools/wp_*_e2e.py` med `tools/wp_e2e_env.py` | Udvalgte HTTP- og admin-post-forløb på et lokalt engangssite med releasepakken |
| Python-værn | `projektstatus.py`, `tools/commit_check.py`, `tools/gsd_manager.py` og øvrige `tools/test_*.py` | Status-/commitregler, releasegates, køprioritering og klient-/driftslogik med fixtures |
| WordPress-MU-plugin-regressioner | `wordpress/tests/test-hardening.php`, `test-cron-kicker.php`, `test-design-system.php` | Offlinekontroller af de respektive sitekomponenter |
| Samlet natlig pakke | `bash tools/natlige-vaern.sh` | En blanding af offlineværn, PDF-rendering, rapportfrister **og et live S5-kald** |

Der er **40 PHP-filer** under `plugins/tests/` i baseline, inklusive harness, integration og router. `smoke.php` indlæser **32 testdele** ud over selve pluginnet og har også egne inline-checks. Filantallet er ikke et antal testcases. Der er ingen sporet PHPUnit-konfiguration og intet målt linje-/branch-coverage; CI sætter `coverage: none`.

## Sådan virker smoke-harnessen

`plugins/tests/smoke.php` definerer en minimal WordPress-verden: hooks, options, posts, transients, database-/REST-objekter og HTTP-svar i `$GLOBALS`. `check()` skriver PASS/FAIL; mindst én fejl giver exitkode 1. HTTP-funktionerne svarer fra fixturekøer eller med en offlinefejl.

Vigtige testdele:

- `cc-pair.php`, `cc-login.php`, `deploy-requests.php` og `cc-bridge-contract.php`: CC-pairing, loginmål, deploy-statusser, operationslog, niche dry-run/apply/replay/rollback og pluginadministration.
- `credit-stop.php`, `key-stop.php`, `promote-stop.php`, `openrouter.php` og `meta-fit.php`: stop ved udbyderfejl, keycheck og teksttilpasning.
- `keys.php`, `assets.php`, `menu.php`, `queue-page.php`, `php-fatals.php`: konfiguration, UI-kontrakter og tidligere fatale PHP-fejl.
- `pinterest.php`, `instagram.php`, `facebook.php`, `direct.php`, `channel-setup-all.php`, `forum.php` og `cirla*.php`: kanal- og moduladfærd.

`current_user_can()` er en styrbar stub med et tilladende udgangspunkt; noncefunktionerne accepterer testkald. Derfor beviser et grønt smoke-resultat ikke WordPress' reelle cookie-/nonceflow, samtidighed i databasen eller adgang til en udbyder. `cc-bridge-contract.php` tester sekventielt replay, ikke to samtidige HTTP-skrivninger.

## Rigtig WordPress: lokale miljøer

`plugins/tests/integration.sh` opretter og rydder en testdatabase, downloader WordPress, starter PHPs HTTP-server og afinstallerer pluginnet til sidst. Den er beregnet til CI/et dedikeret testmiljø og må ikke peges på produktionsdatabasen. `run_eval()` undersøger FAIL-linjer fra `integration.php`, `admin-tools.php` og `automation.php`, så deres fejlede checks ikke bliver overset af shellens exitkode.

SQLite-hjælperen opretter et midlertidigt site på `127.0.0.1`. Den kræver PHP med `pdo_sqlite` og downloader WordPress fra `latest.zip` samt SQLite-drop-in'en; versionerne er derfor ikke låst alene af kildekoden. Rapporten fra den konkrete kørsel skal angive de faktisk installerede versioner.

De **13** scripts er:

```text
tools/wp_pair_e2e.py                 tools/wp_health_e2e.py
tools/wp_update_e2e.py               tools/wp_rankmath_e2e.py
tools/wp_channels_e2e.py             tools/wp_direct_e2e.py
tools/wp_credit_stop_e2e.py          tools/wp_deploy_requests_e2e.py
tools/wp_key_stop_e2e.py             tools/wp_meta_fit_e2e.py
tools/wp_openrouter_e2e.py           tools/wp_cc_keys_e2e.py
tools/wp_blog_home_meta_e2e.py
```

De er ikke listet som job i `plugin-ci.yml`. Et lokalt E2E-resultat må derfor ikke præsenteres som dækning fra hver almindelig PR-kørsel. MySQL- og SQLite-tests supplerer hinanden og erstatter ikke en godkendt livekontrol af det tilsluttede Command Center eller sociale konti.

## Hvad CI faktisk er konfigureret til

| Workflow | Udløsning og kontroller |
| --- | --- |
| `.github/workflows/plugin-ci.yml` | Push/PR ved `plugins/**` eller selve workflowfilen samt manuel kørsel. PHP 8.0–8.5 lint/smoke/updater; pakning med fil-for-fil-sammenligning; WordPress `6.4`, `7.1`, `latest` med MySQL 8.0 og PHP 8.2 |
| `.github/workflows/commit-vaern.yml` | Push til main, PR og manuel kørsel: Python 3.12, selftest og kontrol af den relevante commitrange |
| `.github/workflows/promote-vaern.yml` | Push til main, PR og manuel kørsel: release-preflight, beskyttelsesrapport samt release- og GSD-manager-fixtures |
| `.github/workflows/natlig-push.yml` | Planlagt/manuel statusopdatering og push; den brede værnsuite kører efter pushet |
| `.github/workflows/projektstatus.yml` | Daglig statusvalidering og kontrolleret opdatering; ikke en plugin-integrationstest |

En ændring alene i `.planning/codebase/` matcher ikke Plugin CI's path-filter. De natlige værn er heller ikke en ren offline-smoke: `tools/s5_measure.py --strict` kontakter sitet, og backupkontrollen afhænger af rapportens alder. Kør den målrettede kontrol, der afklarer opgavens konkrete risiko.

## Verificeret i dette kortlægningspas

Lokalt blev **Python 3.12.16** fundet. PHP var ikke tilgængelig på PATH, og der blev ikke installeret en runtime til dokumentationsopgaven. **PHP-smoke, PHP-lint, MySQL-/SQLite-E2E og produktionskald blev ikke kørt i dette pas.**

Følgende read-only-kontroller blev kørt én gang af kortlægningspassets hovedagent:

| Kontrol | Målt resultat |
| --- | --- |
| `python3 projektstatus.py --selftest` | 28/28 fixtures bestået |
| `python3 tools/commit_check.py --selftest` | 30/30 fixtures og 6 register-fixtures bestået |
| `python3 tools/gsd_manager.py --selftest` | 8/8 checks bestået |
| `python3 projektstatus.py --check` | Ingen drift på baseline: 13 projekter og 532 historikrækker, før dagens statusopdatering |

Efter generatorens dagsopdatering bestod `--check` igen med 545 historikrækker; de 13 projektdefinitioner og modulmåltal er identiske med baseline. En dokumentationskontrol bekræftede 11/11 kort, 27 relative links og 66 bootstrap-includes. PDF-rapportens to sider er renderet og visuelt kontrolleret. `tools/patch_notes.py --check` blev afbrudt uden et resultat fra den fulde Git-historikgennemgang og tælles ikke som bestået; plugin- og changelogfiler er uændrede.

`tools/test_gsd_manager.py` indeholder desuden syv `unittest`-cases; de er ikke her slået sammen med selftestens otte checks. Baseline-statusnotens `1895 PASS / 0 FAIL` for plugin 7.119.0 er historisk dokumentation i `projektstatus.json` ved `plugin.p46`, ikke et nyt lokalt resultat.

GitHub blev læst særskilt i samme pas:

- [Plugin CI for v7.119.0](https://github.com/humle93/steamgears-site/actions/runs/48597463637) er grøn på `c19ad25993a845a834eae323ce9c2a566b95a200`. Diffen fra den commit til kortets baseline er tom for `plugins/` og `plugin-ci.yml`, så den dækker samme plugin-kilde, men ikke en ny CI-kørsel på dokumentationsbranchen.
- [P27 PR #91](https://github.com/humle93/steamgears-site/pull/91) havde grøn [Plugin CI](https://github.com/humle93/steamgears-site/actions/runs/48671911666) og grønt [commitværn](https://github.com/humle93/steamgears-site/actions/runs/48671911594), men rødt [Promote-værn](https://github.com/humle93/steamgears-site/actions/runs/48671911580) på `04b181052bbd6860bbb805e7b41e727221184558`. Et grønt pluginjob er derfor ikke det samme som en samlet grøn mergegate.

## Målrettede kommandoer

```bash
# Offline: dokumentation/status og GSD-regler
python3 projektstatus.py --check
python3 tools/gsd_manager.py --selftest
python3 tools/commit_check.py --selftest

# Når PHP allerede er tilgængelig: stubregressioner og updater
php plugins/tests/smoke.php
php plugins/tests/updater_release.php
php plugins/tests/updater_cache.php

# Konsistens ved pluginændringer
python3 tools/patch_notes.py --check
python3 tools/fejlscan.py
```

For HTTP-ændringer vælges den relevante `wp_*_e2e.py` efter dens `--help` og miljøforudsætninger. Gem kørslens commit, runtime, versionsnumre og exitkode sammen med resultatet; genbrug ikke en ældre grøn måling som bevis for nye ændringer.
