# Technology Stack

**Analysedato:** 2026-12-11

**Kildebaseline:** `a601eb0049c1ed14cc5a8f5a8b301c5732903745` · Steamgears Autopilot `7.119.0`.

Kortet beskriver den versionerede kode og dens runtimekrav. Historiske produktionsversioner og tidligere testresultater er ikke aktuelle miljømålinger. Projektprocenter beregnes separat fra `projektstatus.json`.

## Sprog og leverancer

| Del | Teknologi | Autoritativ kilde |
| --- | --- | --- |
| WordPress-plugin | PHP, `SGAP_*`-klasser, WordPress hooks og API'er | `plugins/steamgears-autopilot/steamgears-autopilot.php`, `plugins/steamgears-autopilot/includes/` |
| Admin-UI | Vanilla JavaScript og CSS, WordPress enqueue/localize | `plugins/steamgears-autopilot/includes/assets.php`, `plugins/steamgears-autopilot/assets/` |
| Frontend og mu-plugins | PHP, CSS og WordPress hooks | `wordpress/mu-plugins/`, `mu-plugins/`, `css/` |
| Status, release, MCP og lokale integrationstests | Python 3; primært standardbiblioteket | `projektstatus.py`, `tools/`, `seo_agent.py`, `seo_harvester.py` |
| CI-orkestrering | Bash, GitHub Actions, PHP CLI, Python og WP-CLI | `.github/workflows/`, `tools/natlige-vaern.sh`, `plugins/tests/integration.sh` |

Ved baseline har pluginmappen **70 PHP-filer**, heraf **66 under `includes/`**; `wordpress/mu-plugins/` har **11**, og `mu-plugins/` har **2**. `assets/pages/` har **6 JavaScript-filer**. Tallene er filantal fra `git ls-files`, ikke antal funktioner eller testdækning.

## PHP og WordPress: minimum, mål og CI

- Pluginheaderen og `SGAP_VERSION` i `plugins/steamgears-autopilot/steamgears-autopilot.php` angiver **7.119.0**, **WordPress 6.4+** og **PHP 8.0+**. `AGENTS.md` §7.2 angiver PHP 8.2+ som udviklingskrav; det ændrer ikke headerens lavere kompatibilitetsløfte.
- `.github/workflows/plugin-ci.yml` har lint/smoke-matrix for **PHP 8.0, 8.1, 8.2, 8.3, 8.4 og 8.5**. WordPress-integrationen bruger **6.4, 7.1 og `latest`**, **PHP 8.2**, `mysqli` og **MySQL 8.0**. En matrix i YAML er testkonfiguration; dens seneste beståede kørsel skal verificeres særskilt.
- Hovedfilen stopper uden `ABSPATH`, beskytter mod dobbelt indlæsning med `SGAP_VERSION`, kræver inkluderingsfilerne og initialiserer modulerne. Cirla indlæses kun ved `sgap_cirla_enabled = yes`.
- Drift bruger WordPress' database via `$wpdb` og `dbDelta`, Options/Transients, REST API, Application Passwords, HTTP API og eventuelt Abilities API. Der følger ingen separat database-server eller WordPress-kerne med pluginpakken. Kilder: `plugins/steamgears-autopilot/includes/core.php`, `plugins/steamgears-autopilot/includes/abilities.php`, `plugins/steamgears-autopilot/includes/ai-access.php`.
- `plugins/steamgears-autopilot/includes/keywords.php` bruger `mb_substr()` direkte; multibyte-understøttelse skal være tilgængelig i WordPress-miljøet. `plugins/steamgears-autopilot/includes/social-card.php` bruger GD til lokale JPEG-kort, når udvidelsen er tilgængelig. Billedfunktioner har andre miljøbehov end ren PHP-syntakskontrol.

## Afhængigheder og build

- Repoet har ingen versioneret `package.json`, `composer.json`, `Makefile` eller `Dockerfile`. Pluginets PHP/JS/CSS leveres som kildefiler uden npm-/Composer-buildtrin. Composer installeres i WordPress-CI-jobbet, men er ikke pluginets package manager.
- `plugins/steamgears-autopilot/includes/scheduler.php` vælger en allerede indlæst **Action Scheduler**, når de nødvendige `as_*`-funktioner findes; ellers bruges **WP-Cron**. Biblioteket er ikke bundlet. `SGAP_SCHEDULER_WP_CRON` eller filteret `sgap_scheduler_action_scheduler` kan tvinge WP-Cron.
- WordPress Abilities registreres betinget, når `wp_register_ability()` findes. AI Engine, Novamira, Rank Math og øvrige værtsplugins er integrationer, ikke afhængigheder installeret gennem dette repo. Se `INTEGRATIONS.md`.
- **Python 3.12** er eksplicit valgt i bl.a. `.github/workflows/seo_audit.yml`; repoet har ikke ét fælles Python-versionmanifest. Statusmotoren og GSD-manageren kræver ikke pip-pakker. Enkeltværktøjers Python- og netværkskrav skal læses i det pågældende script.
- PDF-eksport bruger **fpdf2**, **pypdf** og **pypdfium2**. `tools/setup-agent-tools.sh` installerer dem uden versionspinning til den ignorerede `tools/_deps/` og henter en statisk PHP CLI til `tools/_deps/bin/`. Downloadlogikken vælger den nyeste matchende PHP-udgivelse fra kataloget; kommentaren om PHP 8.5 er ikke en versionslås. Scriptet installerer også lokale Git-hooks og er derfor mere end en læsekontrol.

## Lokale og CI-baserede testmiljøer

| Miljø | Krav og afgrænsning | Kilde |
| --- | --- | --- |
| PHP smoke | PHP CLI; WordPress stubbes. Kræver ikke et rigtigt site | `plugins/tests/smoke.php` og de inkluderede tests |
| WordPress + MySQL | WP-CLI, PHP/mysqli og database; installerer, aktiverer og afinstallerer i et testmiljø | `.github/workflows/plugin-ci.yml`, `plugins/tests/integration.sh`, `plugins/tests/integration.php` |
| Lokalt engangssite | PHP med `pdo_sqlite`, WordPress ZIP, SQLite-integration og localhost-server via `php -S` | `tools/wp_e2e_env.py`, `plugins/tests/router.php` |
| Python-værn | Python standardbibliotek; enkelte checks læser Git eller rapporter | `projektstatus.py`, `tools/gsd_manager.py`, `tools/commit_check.py`, `tools/release.py` |

`tools/wp_e2e_env.py` henter `wordpress.org/latest.zip` og `sqlite-database-integration.zip`; WordPress-versionen er **ikke fastlåst til 7.2**. PHP vælges fra eksplicit argument, `PHP_BIN`, PATH, `.tools/php` eller `tools/_deps/bin/php` og prøves for `pdo_sqlite`. Tilgængelige binærer og downloads kan ikke antages i en ny checkout. Miljøet er lokalt og bruger faste testcredentials; produktionsadgang er ikke nødvendig.

## GSD og agentværktøjer

- `tools/gsd_manager.py` er et selvstændigt, skrivebeskyttet Python-værktøj, der læser `projektstatus.json` og sorterer arbejde som `review`, `blocked` eller `paused`. Det deployer ikke, opdaterer ikke status og starter ikke shellkommandoer.
- Den bredere GSD-motor er **ikke med i denne checkout**: `.agents/gsd-core/` findes ikke blandt de versionerede filer. `.planning/phases/02-p40-p41-acceptkriterier/02-01-PLAN.md` refererer stadig til dens workflows/templates.
- Baselinens `.planning/STATE.md` brugte en ekstern kommando under `/home/antigravity/humle93/command-center/.agents/gsd-core/`. Genoptagelseseksemplet er i dette dokumentationspas rettet til repoets egen `python3 tools/gsd_manager.py --state review`. Den eksterne GSD CLI er stadig en særskilt installation, ikke et runtimekrav for WordPress-pluginnet.
- `.planning/config.json` peger på `./.claude/CLAUDE.md`, som mangler ved baseline. `.claude/commands/gsd.md` og `.agents/skills/projektstatus/SKILL.md` findes. En reference dokumenterer ikke, at den eksterne værktøjskæde er installeret.

## Konfiguration og hemmeligheder

- `projektstatus.json` er målekilden til status, og `projektstatus.py` skriver de genererede AUTO-blokke. Ingen test- eller driftsprocent skal vedligeholdes manuelt i dette kort.
- `SGAP_Settings::SECRET_KEYS` i `plugins/steamgears-autopilot/includes/core.php` definerer **19** secret-indstillinger. De læses fra `SGAP_<KEY>`-konstanter eller `wp_options` med `sgap_`-præfiks; `set()` skriver secrets med `autoload = false`. Det er ikke en påstand om databasekryptering.
- `plugins/steamgears-autopilot/includes/keys.php` samler nøglekort, maskering, ændringshistorik og relevante cache-invalideringer. `plugins/steamgears-autopilot/includes/keycheck.php` gemmer resultater i `sgap_key_status`; et gemt token og et gammelt testresultat er forskellige signaler.
- `.env.example` dokumenterer konfiguration til repoets CLI-værktøjer. GitHub-workflows refererer blandt andet til AI-, WordPress-, Pinterest-, Novamira- og database-secrets. Værdierne er eksterne; deres eksistens og gyldighed er ikke kontrolleret i kortlægningen.

## Release og hostinggrænse

- `python3 tools/release.py --build-zip --out dist` bygger plugin-ZIP og `.sha256` fra kilden. `.github/workflows/plugin-ci.yml` sammenligner den udpakkede pakke med pluginmappen; `.github/workflows/release.yml` publicerer releaseartefakter fra tagget kilde.
- ZIP-filer hører ikke hjemme under `plugins/`; pakken og checksum skal leveres sammen. `plugins/steamgears-autopilot/includes/updater.php` læser GitHub Releases og kontrollerer SHA-256 før installation med WordPress' upgrader.
- WordPress, database, TLS, caching og eventuelle værtsplugins ligger uden for repoet. Oplysninger om Simply-hosting i `docs/agent-profil.md` er kontekst; aktuelle PHP-/WordPress-versioner, adgang og releaseinstallation kræver en ny, autoriseret live-måling.

*Kortlagt fra kildefiler 2026-12-11; ingen produktions- eller kontokald udført.*
