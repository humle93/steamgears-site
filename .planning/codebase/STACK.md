---
last_mapped_commit: a601eb0049c1ed14cc5a8f5a8b301c5732903745
last_mapped_at: 2026-12-11
---
# Technology Stack

**Analysedato:** 2026-12-11

_Plugin-kilden angiver `7.119.0` i både plugin-headeren og `SGAP_VERSION`. PHP-smoke blev kørt lokalt med `8.4.28` den 11. december._

## Sprog

**Primære:**
- **PHP 8.2+** (krav i `AGENTS.md` §7.2; headeren i `plugins/steamgears-autopilot/steamgears-autopilot.php` angiver `Requires PHP: 8.0`, produktion kører PHP `8.5.13` og VM'en her har PHP `8.3.6`) — hele WordPress-pluginnet (`68` PHP-filer) og deploybare mu-plugins (`11` i `wordpress/mu-plugins/`, `2` i `mu-plugins/`). Bruger også `ext-gd` hvor tilgængelig til `SGAP_Social_Card` JPEG-kort.
- **Python 3** (3.12+) — statusmotor (`projektstatus.py`), værn/CLI-værktøjer (`tools/`, `73` filer), SEO-agenter (`seo_agent.py`, `seo_harvester.py`) og engangs-WordPress E2E-suites (`tools/wp_*_e2e.py`).

**Sekundære:**
- **Vanilla JavaScript (ES6+)** — `plugins/steamgears-autopilot/assets/admin.js`, `menu.js` samt `7` side-scripts i `assets/pages/` (indlæst via `wp_enqueue_script` og `wp_localize_script`, nul bundler/transpiler).
- **CSS** — `plugins/steamgears-autopilot/assets/admin.css`, `menu.css`, `forum.css` samt `css/sg-design-system.css` og `css/sg-season.css`.
- **Bash** — værn-orkestrering (`tools/natlige-vaern.sh`, `tools/setup-agent-tools.sh`, `tools/waf_check.sh`, `plugins/tests/integration.sh`).

## Runtime og miljø

**Udvikling og CI:**
- **Python 3 stdlib** (`json`, `urllib`, `http.server`, `sqlite3`, `subprocess`, `hashlib`, `zipfile`) — kræver ingen `pip install` til status- og testværktøjer.
- **PHP CLI** (`8.3.6` i VM eller statisk binær i `tools/_deps/bin/php` via `tools/setup-agent-tools.sh`) — kræver `pdo_sqlite` til `tools/wp_e2e_env.py` og standard-PHP til `php -l` samt `plugins/tests/smoke.php`.
- **SQLite (`sqlite-database-integration`)** — bruges af `tools/wp_*_e2e.py` til engangs-WordPress `7.2` på `127.0.0.1` via `php -S` og `plugins/tests/router.php`.
- **WordPress + MySQL 8.x** — køres i GitHub Actions (`plugin-ci.yml`) via `plugins/tests/integration.sh` og `plugins/tests/integration.php`.

**Produktion (uden for repoet):**
- **WordPress `7.2`** hos **Simply.com** (`mysql58.unoeuro.com`, MySQL `8.4.11`, PHP `8.5.13`) med W3 Total Cache, Rank Math SEO, Action Scheduler og Novamira/AI Engine MCP (live plugin målt 10/12 2026: `7.115.0`).
- WooCommerce og butiksmodulet er fjernet fra både repoet (2/12) og live-databasen (`37` tabeller droppet 10/12).

## Frameworks og centrale afhængigheder

**Ingen ekstern package manager:**
- Ingen `package.json`, `composer.json`, `Makefile` eller container-build.
- Pluginnet bruger WordPress Core API'er (`WP_REST_Request`, `WP_Error`, `WP_Post`, `WP_User`, `WP_Application_Passwords`, `wp_remote_get`/`wp_remote_post`, `wp_abilities_api_init`, transients, options med eksplicit `autoload = false` for secrets/status, `dbDelta`).

**Valgfri PDF-afhængigheder (kun til `reports/`-eksport):**
- `fpdf2`, `pypdf`, `pypdfium2` — installeres lokalt i `tools/_deps/` (`gitignored`) via `bash tools/setup-agent-tools.sh`, kaldes med `PYTHONPATH=tools/_deps`.

## Konfiguration og hemmeligheder

- **Statuskilde:** `projektstatus.json` (`schema: 1`, `13` projekter, `530` historik-rækker) → beregnes til `docs/projektstatus.md` og `docs/daily-briefs/<dato>.md`.
- **Lokal `.env`:** `.env` er gitignored; `.env.example` dokumenterer `GEMINI_API_KEY`, `WP_USER`, `WP_APP_PASS`, `PINTEREST_ACCESS_TOKEN`, `MCP_ACCESS_TOKEN`, `PUBLER_API_KEY`.
- **GitHub Actions secrets:** bl.a. `NOVAMIRA_REFRESH_TOKEN`, `NOVAMIRA_SECRETS_TOKEN`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `GEMINI_API_KEY`, `WP_USER`, `WP_APP_PASS`.
- **WordPress secrets i pluginnet (`SGAP_Settings::SECRET_KEYS`):** `19` nøgler fordelt på `15` kort (`SGAP_Keys::PROVIDERS`) i ikke-autoloaded `wp_options` (`sgap_<key>`) eller `SGAP_<KEY>`-konstanter i `wp-config.php`.

## Release og pakning

- **Ingen zip i `plugins/`:** `tools/fejlscan.py` og `tools/release.py --check` tillader **0** zip-filer i `plugins/` ved commit/push (release-artefakter hører på GitHub Releases).
- **Deterministisk pakke:** `python3 tools/release.py --build-zip --out dist` og `.github/workflows/release.yml` bygger `steamgears-autopilot-v<version>.zip` + `.sha256` direkte fra kilden.
- **Selvopdatering:** `SGAP_Updater::release()` (`includes/updater.php`) henter seneste release fra GitHub Releases og verificerer SHA-256 før `Plugin_Upgrader`.

---

*Stack-analyse: 2026-12-11 · plugin 7.119.0*
