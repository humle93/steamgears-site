---
last_mapped_commit: bee43bd949343e5bfb1b71a9f047430b46403b9a
last_mapped_at: 2026-12-21
---
# Teknologistak

**Analysis Date:** 2026-12-21

Dette er et WordPress-kode- og driftsrepo for `steamgears.eu`. WordPress-kernen og
produktionsdatabasen ligger hos Simply.com; repoet leverer plugin-kilde, MU-plugins,
CSS/HTML, Python/Bash-værktøjer, dokumentation og GitHub Actions. Den aktuelle
Autopilot-kilde er version `7.120.9` i `plugins/steamgears-autopilot/steamgears-autopilot.php`.

## Sprog og runtime

- **PHP 8.x** er produktionssproget. WordPress-pluginet kræver mindst PHP 8.0 og
  WordPress 6.4 (`plugins/steamgears-autopilot/steamgears-autopilot.php`). Det samme
  plugin og de deploybare MU-plugins ligger i `plugins/steamgears-autopilot/`,
  `mu-plugins/` og `wordpress/mu-plugins/`.
- **WordPress** er produktionsruntime og leverer hooks, REST API, admin/AJAX,
  capabilities/nonces, HTTP-klienten, WP-Cron/Action Scheduler, Options API,
  transients, media library og `$wpdb`.
- **Python 3** driver repository-automation og integrationstest: `projektstatus.py`,
  `seo_agent.py`, `seo_harvester.py`, `tools/release.py`, `tools/mcp_*.py`,
  `tools/wp_*_e2e.py`, `tools/db_drill_ci.py` og rapportværktøjerne. GitHub Actions
  vælger Python 3.12 i de relevante jobs.
- **JavaScript og CSS** er browser-assets uden en tracked bundler. Plugin-assets ligger
  i `plugins/steamgears-autopilot/assets/`; site-design ligger især i
  `css/sg-design-system.css`, `css/sg-season.css` og `css/landing-page.html`.
- **Bash** bruges til deployment-/kontrolflows i `tools/setup-agent-tools.sh`,
  `tools/natlige-vaern.sh`, `tools/waf_check.sh` og `plugins/tests/integration.sh`.
- **Markdown, JSON og YAML** er centrale konfigurations- og dokumentationsformater i
  `docs/`, `.planning/`, `projektstatus.json` og `.github/workflows/`.

## Frameworks og afhængigheder

- Pluginet er en klassisk WordPress-plugin med eksplicitte `require_once`-kald fra
  `plugins/steamgears-autopilot/steamgears-autopilot.php`. Der er ingen tracked
  `composer.json`, `package.json` eller frontend-buildsystem.
- Pluginets interne moduler dækker bl.a. kø/generator (`includes/core.php`,
  `includes/generator.php`), REST/abilities/MCP (`includes/abilities.php`,
  `includes/mcp-tools.php`), social adapters, SEO/studio, updater, diagnostics,
  automation og Command Center. Cirla-modulet indlæses kun når optionen
  `sgap_cirla_enabled` er sat til `yes`.
- WordPress Abilities API bruges hvor hostens WordPress-version understøtter den;
  pluginets egen REST namespace er `sgap/v1`.
- PHP-koden bruger WordPress' egne APIs frem for en PHP-pakkemanager. Billedfunktioner
  kan bruge PHP GD, når extensionen findes (`includes/social-card.php`,
  `includes/ig-image.php`).
- Python-værktøjerne bruger primært standardbiblioteket (`urllib`, `json`, `subprocess`,
  `zipfile`, `hashlib`, `sqlite`-relaterede testfaciliteter). PDF-flowet bruger
  `fpdf2`, `pypdf` og `pypdfium2`; de installeres lokalt i den ignorerede
  `tools/_deps/` af `tools/setup-agent-tools.sh`. `docs-pdf.yml` installerer mindst
  `fpdf2>=2.7,<3`.
- CI bruger GitHub Actions' `actions/checkout@v5`, `actions/setup-python@v6` og
  `shivammathur/setup-php@v2`; WordPress-integrationstesten henter WP-CLI og bruger
  en rigtig MySQL-service.

## Konfiguration

- Lokal konfiguration starter med `cp .env.example .env`. `.env`,
  `steamgears_auth.json`, `.secrets/`, nøgler og tokens er ignoreret af `.gitignore`.
  `.env.example` dokumenterer bl.a. `GEMINI_API_KEY`, `WP_USER`, `WP_APP_PASS`,
  `PINTEREST_ACCESS_TOKEN`, `ROYAL_MCP_TOKEN`/`ROYAL_MCP_API_KEY` og
  `PUBLER_API_KEY`.
- WordPress-integrationsnøgler gemmes i plugin-options via `SGAP_Settings` og
  markeres i pluginets settings/secret-filtre; enkelte kan også leveres som
  `SGAP_*`-konstanter i `wp-config.php`. OAuth access tokens caches typisk som
  transients, mens refresh tokens og app credentials bliver options.
- `projektstatus.json` er kilden til statusberegninger; `projektstatus.py` genererer
  `docs/projektstatus.md` og daglige briefs. `.mcp.json` definerer MCP-forbindelser
  og interpolerer miljøvariabler i Authorization headers.

## Build, run og release

- Der er ingen lokal webserver-build for selve sitet. Siteændringer deployes til
  WordPress via de autoriserede WordPress/MCP-flader; en push til dette repo er ikke
  en WordPress-deploy.
- Lint plugin-PHP med `find plugins -name '*.php' -print0 | xargs -0 -n1 php -l`.
  Smoke-test kører `php plugins/tests/smoke.php`; fuld lokal integration køres med
  `bash plugins/tests/integration.sh` og kræver PHP, WP-CLI, curl og en nåbar MySQL.
- E2E-værktøjerne i `tools/wp_*_e2e.py` downloader en frisk WordPress-installation,
  bruger `php -S`/test-router og SQLite drop-in, og kræver en PHP-binær med
  `pdo_sqlite` (`PHP_BIN` kan overstyre den).
- Genskab lokale hjælpeafhængigheder med `bash tools/setup-agent-tools.sh`.
  Generér plugin-pakken med `python3 tools/release.py --build-zip --out dist`;
  output er `dist/steamgears-autopilot-v<version>.zip` og en SHA-256-fil. ZIP-filer
  hører til på GitHub Release, ikke i `plugins/`.
- `.github/workflows/plugin-ci.yml` kører PHP 8.0–8.5 lint/smoke, pakkevalidering og
  WordPress/MySQL-integration. `.github/workflows/release.yml` er manuel, kræver
  `main` plus menneskelig `TAG`-bekræftelse, opretter `v<version>` og publicerer ZIP
  samt checksum. `includes/updater.php` læser kun GitHub Releases/latest.
- Planlagte workflows dækker status (`projektstatus.yml`), natlig push og værn
  (`natlig-push.yml`), SEO (`seo_audit.yml`, `seo-growth.yml`), niche scan,
  Novamira keep-alive, cron-tick, PDF-eksport og backupøvelse. De skriver primært
  rapporter/status til repoet og er ikke produktionsserverens PHP-runtime.

## Platformskrav

Udvikling kræver Git, Python 3, PHP CLI og Bash; fuld CI-/integrationstest kræver
WP-CLI og MySQL. Produktion kræver en WordPress 6.4+-installation med PHP 8.0+
og MySQL hos Simply.com. Netværksadgang til de eksterne API'er og gyldige
WordPress-/provider-credentials er runtime-forudsætninger.

*Stack analysis: 2026-12-21*
