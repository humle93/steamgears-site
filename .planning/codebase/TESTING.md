---
last_mapped_at: 2026-12-21
---
<!-- refreshed: 2026-12-21 -->
# Testmønstre

**Analysis Date:** 2026-12-21

Repoet har flere selvstændige testflader. En PHP-smoke med stubs, en rigtig WordPress/MySQL-integration, en lokal WordPress/SQLite-E2E og en live-måling svarer på forskellige spørgsmål og kan ikke erstatte hinanden.

## Testframeworks og testlag

| Lag | Indgang | Framework/harness | Dækning |
| --- | --- | --- | --- |
| PHP-syntaks | `find plugins -name '*.php' ... php -l` | PHP CLI | Parser alle pluginfiler i CI; `tools/natlige-vaern.sh` lint'er `plugins/` og `wordpress/`. |
| Plugin-smoke/unit | `php plugins/tests/smoke.php` | Egen PHP-runner med WordPress-stubs og `check()` | Loader bootstrap og mange modultests uden WordPress, database eller netværk. |
| Selvstændig PHP | `php plugins/tests/updater_release.php`, `php plugins/tests/updater_cache.php` | Egen PASS/FAIL-runner | Updaterens release-, checksum-, cache- og fejlgrene. |
| Site-mu-plugin | `php wordpress/tests/test-hardening.php`, `test-design-system.php`, `test-cron-kicker.php` | Egen PHP-runner/stubs | Headers, REST-filter, design-loader og cron-konkurrence uden live WordPress. |
| Python | `python3 tools/test_*.py` | Standardbibliotekets `unittest.TestCase` | Værktøjslogik, protokoller, fixtures, release og SEO-growth; ingen pytest-konfiguration. |
| WordPress-integration | `bash plugins/tests/integration.sh` | WP-CLI + rigtig WordPress + MySQL + shell-checks | Aktivering, database, REST, redirect/click, RSS, debug-log og uninstall. CI matrixer WordPress 6.4, 7.1 og latest. |
| Lokal E2E | `python3 tools/wp_*_e2e.py` | Midlertidig WordPress, SQLite-drop-in, PHP HTTP-server og `tools/wp_e2e_env.py` | Pakkede pluginforløb for bl.a. keys, OpenRouter, channels, blog home, update og health. |
| Design/andre værn | `python3 tools/design_check.py`, `tools/fejlscan.py`, `tools/release.py --check` | Specialiserede CLI-checks | Statisk konsistens, design tokens, releasepakke, includes, patch notes og repo-regler. |

Der er aktuelt 43 filer i `plugins/tests/`, 3 i `wordpress/tests/`, 13 `tools/test_*.py`-moduler og 13 `tools/wp_*_e2e.py`-scenarier. Der findes ingen pytest-, PHPUnit- eller coverage-konfiguration i repoet.

## Hovedkommandoer

Kør fra repositoryroden:

```bash
# Pluginets hurtige offline-suite
php plugins/tests/smoke.php
php plugins/tests/updater_release.php
php plugins/tests/updater_cache.php

# PHP-site tests
php wordpress/tests/test-hardening.php
php wordpress/tests/test-design-system.php
php wordpress/tests/test-cron-kicker.php

# Python unittest-moduler
python3 -m unittest discover -s tools -p 'test_*.py' -v

# Et enkelt værktøj med egne fixtures
python3 tools/test_mcp_rest.py
python3 tools/test_release.py

# Status- og releaseværn
python3 projektstatus.py --selftest
python3 projektstatus.py --check
python3 tools/release.py --check

# Samlet natlig suite (inkluderer live- og deadline-checks)
bash tools/natlige-vaern.sh
```

I den nuværende shell er `python3` tilgængelig, men `php` er ikke fundet. PHP-kommandoerne kan køres efter `bash tools/setup-agent-tools.sh`, som forbereder den lokale PHP-binær, eller i CI. `tools/natlige-vaern.sh` vælger først `php`, ellers `tools/_deps/bin/php`.

## Plugin-smoke og fixtures

- `plugins/tests/smoke.php` etablerer globale registre, options, transients, routes, HTTP-stubs, brugere og en minimal `$wpdb`-stub. Den indlæser pluginets bootstrap og inkluderer modultesterne; derfor skal en ændring, der påvirker smoke-bootstrap, valideres med hele smoke-kommandoen.
- Modulcases ligger som `plugins/tests/<modul>.php`, fx `pinterest.php`, `openrouter.php`, `cc-bridge-contract.php`, `youtube.php` og `utm-site.php`. De bruger den fælles `check($label, $condition[, $detail])` og afslutter med en ikke-nul exitkode ved fejl.
- Eksterne transportlag erstattes typisk af en statisk transport eller en opsamlet kaldeliste. Pinterest-, kanal- og AI-tests verificerer både svar, antal kald, retry/refresh og sideeffekter.
- `plugins/tests/fixtures/ai-image.jpg` er den konkrete billedfixture. Øvrige PHP-fixtures er i praksis inline-stubs og syntetiske option-/row-data i testfilerne.
- `plugins/tests/integration.php` køres via `wp eval-file` af `integration.sh`; `plugins/tests/router.php` bruges som PHP-server-router under HTTP-delen.

## Python-tests, mocks og midlertidige miljøer

- Python-testene bruger `unittest`, `unittest.mock`, `tempfile.TemporaryDirectory()` og små factory helpers. Eksempelvis bruger `tools/test_mcp_rest.py` en lokal `ThreadingHTTPServer` for HTTP/SSE-protokollen, mens `tools/test_mcp_keepalive.py` bruger `patch.dict()` til miljøvariabler.
- Fixtures til domæne- og parserlogik ligger i `tools/fixtures/`, bl.a. `mcp-tools-list.json`, `pinterest_trends_dk.json`, `catalog.json`, `tiktok_creative_center.csv` og `tilbud-eksempel.tsv`.
- E2E-miljøet i `tools/wp_e2e_env.py` opretter en frisk midlertidig installation, skriver en lokal `wp-config.php`, aktiverer pluginpakken og starter PHPs indbyggede server. E2E-scripts returnerer normalt 0 ved grønne checks, 1 ved mismatch og 2 ved manglende/opbygget miljø.
- Live-orienterede tests (`tools/test_live_state.py`, `tools/test_live_channels.py`, `tools/test_cirla_watch.py` og `tools/s5_measure.py`) kan kræve token og siteadgang. Manglende credentials kan give skip/notice eller fejl afhængigt af `--strict`; de bør ikke forveksles med offline unit tests.

## CI og samlet kontrol

- `.github/workflows/plugin-ci.yml` kører PHP 8.0–8.5, syntax-lint, smoke, updater-tests, deterministisk zip/checksum og en WordPress/MySQL-jobmatrix for 6.4, 7.1 og latest.
- `.github/workflows/seo-growth.yml` kører `python3 -m unittest discover -s tools -p 'test_seo_growth_*.py' -v` og `tools/seo_growth_apply.py --dry-run`.
- `.github/workflows/projektstatus.yml` kører status-selftests, `tools/test_mcp_rest.py`, `tools/test_mcp_oauth.py` og kampagne-selftest før en eventuel statusopdatering.
- `.github/workflows/natlig-push.yml` kalder `bash tools/natlige-vaern.sh`. Scriptet samler værn for PHP, status, smoke, MCP/OAuth, release, site-måling, backupfrist, design, workflow-syntaks, patch notes, fejlscan og PDF-render. Det afgør resultatet på exitkoder, ikke på tekst i loggen.
- `.github/workflows/niche-scan.yml` kører `tools/test_niche_scanner.py`; `.github/workflows/promote-vaern.yml` kører release-gate, `tools/test_release.py` og `tools/test_gsd_manager.py`.

## Coverage og kendte huller

- Der er ingen automatisk linje-/branch-coverage, ingen PHPUnit/PHPUnit bridge og ingen coverage-upload. Plugin-CI sætter eksplicit `coverage: none`.
- Smoke-suiten er bred, men dens WordPress-stubs kan ikke bevise kompatibilitet med rigtig `$wpdb`, hook-prioritet, WordPress-versioner, PHP extensions eller plugininteraktioner. Den rigtige integration dækker kun de scenarier, der er skrevet i `plugins/tests/integration.sh` og `integration.php`.
- E2E dækker udvalgte forløb, ikke alle admin-skærme, alle kanaler eller browserens JavaScriptsekvenser. Der er ikke en browser-runner; `node --check` kan kun kontrollere JavaScript-syntaks, ikke AJAX/DOM-adfærd.
- Eksterne scopes, OAuth-konti, rate limits, providerindhold, GitHub Releases og live-site-version kan ikke bevises af offline mocks. De kræver særskilt autoriseret liveverifikation gennem de relevante `tools/live_*.py`/MCP-flows.
- Der mangler en samlet, hurtig Python-testkommando i dokumentationen/CI for alle 13 testmoduler; workflows kører i stedet udvalgte moduler og `tools/natlige-vaern.sh` kører dem ikke alle. Den anbefalede lokale discovery-kommando ovenfor er derfor bredere end den normale CI-gate.
- Statisk HTML i `adsense-kopi/`, `css/*.html`, mange Markdown-dokumenter og de genererede site-assets har ikke en generel snapshot-, link-, accessibility- eller browser-test. `tools/audit/link_check.py`, designcheck og enkelte specialtests dækker kun udsnit.
- Der er ingen dokumenteret historisk coverage-baseline, som kan sammenlignes på tværs af pluginversioner. PASS-tal fra ældre kørsler bør derfor behandles som versionsbundne evidens, ikke som en aktuel dækningsprocent.

## Testdesign-principper

- Fejltests skal kontrollere både fejltype/besked og den sideeffekt, der skal udeblive: ingen ekstra HTTP-kald, ingen queue-row, ingen tokenoverskrivning eller ingen cron-forekomst.
- Brug friske midlertidige kataloger og reset globale stubregistre mellem scenarier, især når state roteres, forbruges eller caches.
- Test kontrakter ved grænsen: option-/hooknavne, REST-/Ability-schema, HTTP-status, headers, redirect, checksum og releasefilnavn. Det er den bedste beskyttelse mod ændringer, som stadig ser grønne ud i en isoleret unit-test.
- Kør den billigste relevante test under udvikling og hele `bash tools/natlige-vaern.sh` før en release eller ændring i fælles bootstrap, settings, queue, auth eller deploykode.

---

*Testanalyse: 2026-12-21*  
*Refreshed: 2026-12-21*
