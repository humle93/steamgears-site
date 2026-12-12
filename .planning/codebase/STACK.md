---
last_mapped_commit: 9fd68aed8a25747b0d008d2ed129da877f8b61d7
last_mapped_at: 2026-12-13
---
# Teknologistak

**Analysis Date:** 2026-12-13

Kodebasekortet beskriver det trackede `steamgears-site` og plugin-kilden **7.119.4**. Versionsnummeret står i plugin-headeren, `SGAP_VERSION` og den øverste patch note. De tre kilder kontrolleres af `tools/patch_notes.py`.

## Sprog

- **PHP** driver Steamgears Autopilot (`plugins/steamgears-autopilot/steamgears-autopilot.php`) og de deploybare must-use-plugins i `mu-plugins/` og `wordpress/mu-plugins/`. Headeren angiver PHP 8.0, og `AGENTS.md` kræver PHP 8.2+-kompatibel kode ved ændringer.
- **Python 3** driver status, værn, release, rapportering og lokale E2E-værktøjer. Se `projektstatus.py`, `tools/fejlscan.py`, `tools/release.py`, `tools/md_to_pdf.py`, `tools/wp_e2e_env.py` og `seo_agent.py`. SEO-jobbet vælger Python 3.12 i `.github/workflows/seo_audit.yml`.
- **JavaScript og CSS** indlæses som almindelige browser-assets. `plugins/steamgears-autopilot/includes/assets.php` registrerer og enqueuer bl.a. `assets/admin.js`, `assets/status.css` og scripts under `assets/pages/`. Frontendens design- og sæsonlag ligger i `css/sg-design-system.css`, `css/sg-season.css` og `mu-plugins/sga-season.php`.
- **Bash** bruges til værktøjsopsætning, kontrolkørsler og WordPress-installation i tests. Se `tools/setup-agent-tools.sh`, `tools/natlige-vaern.sh` og `plugins/tests/integration.sh`.
- **Markdown, JSON og YAML** bærer driftsdokumentation, statusdata og GitHub Actions. Se `.planning/`, `docs/`, `projektstatus.json` og `.github/workflows/`.

## Runtime og pakkehåndtering

- WordPress er runtime for produktion. Plugin-headeren erklærer mindst WordPress 6.4. `.github/workflows/plugin-ci.yml` tester 6.4, 7.1 og `latest` med PHP 8.2 og MySQL 8.0. Abilities-registrering er betinget af den WordPress-API, som hosten stiller til rådighed. Se `plugins/steamgears-autopilot/includes/abilities.php`.
- PHP CLI kører syntakskontrol, smoke-tests og integrationstest. CI kører PHP 8.0 til 8.5 for lint og smoke. Til lokal WordPress E2E kræver `tools/wp_e2e_env.py` PHP med `pdo_sqlite` og kan vælge binæren via `PHP_BIN`.
- Python-værktøjer til status, release, MCP og E2E bruger primært standardbiblioteket, eksempelvis `json`, `urllib`, `subprocess`, `hashlib` og `zipfile`.
- Pluginnet leveres som PHP- og asset-filer med eksplicitte `require_once`-kald i hovedfilen. Repositoriet har ingen tracket Composer- eller npm-manifest til plugin-build og ingen frontend-bundler. CI installerer WP-CLI til integrationsjobbet.
- `pip` installerer PDF-værktøjerne under det ignorerede `tools/_deps/` via `tools/setup-agent-tools.sh`. `.github/workflows/docs-pdf.yml` installerer `fpdf2>=2.7,<3` til PDF-kørslen.

## Frameworks og testværktøjer

- **WordPress Core API'er** håndterer REST, handles, editor, HTTP-klient, capabilities, nonces, transients, `$wpdb`, `dbDelta()` og wp-admin. `plugins/steamgears-autopilot/includes/core.php` indeholder schema, kø og REST-registrering for `sgap/v1`.
- **WordPress Abilities API** eksponerer typed handlinger via `plugins/steamgears-autopilot/includes/abilities.php`. MCP-connectorerne bruger disse handlinger og pluginlets adapter- og adgangslag.
- **Smoke-tests** i `plugins/tests/smoke.php` kører mod PHP-stubs af WordPress. **Integrationstest** i `plugins/tests/integration.php` køres via WP-CLI efter installation. **Lokal E2E** i `tools/wp_*_e2e.py` starter separat WordPress via `php -S`, `plugins/tests/router.php` og SQLite Database Integration.
- **GitHub Actions** kører CI, rapportering, release og planlagt drift. GSDs projektinput ligger i `.planning/STATE.md`, `.planning/ROADMAP.md` og `.planning/config.json`.

## Centrale afhængigheder

- **Rank Math og Yoast** er kompatible SEO-integrationer. Metadata håndteres i `plugins/steamgears-autopilot/includes/site-seo.php`, `includes/meta-audit.php` og `includes/studio.php` under samme pluginrod.
- **WP-Cron og Action Scheduler** driver planlagt arbejde. Se `plugins/steamgears-autopilot/includes/scheduler.php` og `.github/workflows/cron-tick.yml`.
- **PHP GD** bruges til generering og konvertering af billeder, når extensionen er tilgængelig. Se `plugins/steamgears-autopilot/includes/social-card.php` og `includes/ig-image.php` under pluginroden.
- **fpdf2, pypdf og pypdfium2** dækker PDF-generering, tekstkontrol og visuel render. Kilden er Markdown, eksporterne ligger i `reports/`, og `docs/library/README.md` indekserer researchbiblioteket.

## Konfiguration og build

- `projektstatus.json` er kildedata til `projektstatus.py`. `docs/projektstatus.md` og `docs/daily-briefs/` indeholder de genererede views. Brug `python3 projektstatus.py --check` til at kontrollere AUTO-blokke og statusdata.
- `.env.example` dokumenterer navne til lokal miljøkonfiguration. CI bruger GitHub Actions-secrets. Autopilot indlæser felter via `SGAP_Settings` i `plugins/steamgears-autopilot/includes/core.php`; app-nøgler er separate options med autoload slået fra eller læses fra `SGAP_*`-konstanter i `wp-config.php`.
- `python3 tools/release.py --build-zip --out dist` bygger pluginets ZIP og SHA-256. `.github/workflows/release.yml` bygger og udgiver de taggede artefakter på GitHub Releases. `plugins/` indeholder kildefiler og tests.
- `plugins/steamgears-autopilot/includes/updater.php` læser releasekilden og kontrollerer ZIP'ens SHA-256 før installation via WordPress. `plugins/tests/updater_release.php` og `plugins/tests/updater_cache.php` dækker fejl- og cacheadfærd.

## Platformskrav

- **Udvikling** kræver Git, Python 3 og PHP CLI til den relevante testflade. Brug Bash til repository-scripts, WP-CLI og MySQL til den fulde integrationsvej samt `pdo_sqlite` til de lokale E2E-kørsler.
- **Produktion** ligger hos Simply.com på eksterne WordPress-installationer med MySQL. Sitedrift og ændringer bruger de autoriserede WordPress-flader beskrevet i `docs/mcp-auth.md`. Kildens plugin-version og den aktive version på hvert site aflæses separat.

*Stack analysis: 2026-12-13*
