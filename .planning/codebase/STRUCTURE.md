# Structure

_Målt 2026-12-02 med `find`/`ls`. Antal er filer, ikke linjer._

## Rod

| Sti | Filer | Indhold |
| --- | --- | --- |
| `.planning/` | 12 | GSD-loopet: PROJECT, REQUIREMENTS, ROADMAP, STATE, config, `codebase/`, `phases/` |
| `docs/` | 373 | 26 hoveddokumenter + `library/` (304) + `daily-briefs/` + `site-checks/` |
| `docs/library/` | 304 | Daterede audits, research, diagnoser og driftslogger; indeks i `README.md`, afløst materiale i `arkiv/` |
| `reports/` | 282 | PDF-eksporter og projektrapporter; Markdown-kilden er sandheden |
| `plugins/` | 97 PHP | `steamgears-autopilot/` (64 PHP-filer), `tests/` (34 filer) og præcis én release-zip |
| `plugins/steamgears-autopilot/includes/` | 60 | Plugin-klasser (se gruppering nedenfor) |
| `plugins/steamgears-autopilot/modules/` | 1 mappe | `cirla/` — modul der ikke indlæses, når det er slukket |
| `plugins/steamgears-autopilot/assets/` | 7 | `admin.css/js`, `forum.css`, `menu.css/js`, `pages/` |
| `plugins/tests/` | 34 | Smoke, Gelato-order, integration og enhedstests pr. subsystem |
| `tools/` | 88 | Python-/bash-værktøjer, 11 `test_*.py`, 4 `test_*.php`, fixtures og `natlige-vaern.sh` |
| `mu-plugins/` | 5 | `sga-season.php`, `sgap-catalog-cleanup.php`, `sgap-guide-enhance.php`, `sgap-layout-fix.php`, `sgap-shop-h1.php` |
| `wordpress/` | 2 mapper | `mu-plugins/` (deploybare) og `tests/` |
| `css/` | 5 | `sg-design-system.css`, `sg-season.css` og tre aktive template parts (header, footer, landing) |
| `deploy/` | 1 mappe | `nicher/` — nicheindhold (JSON-kilder + genererede sider/CSV) |
| `adsense-kopi/` | 67 | HTML-snapshot af sidens flader (til AdSense-arbejdet) |
| `ai-chat/` | 1 | `index.html` |
| `data/` | 1 | `posters-50-import.csv` |
| `knowledge_base/` | 5 | Høstede Google-kilder, som `seo_agent.py` læser |
| `posters-seo/` | 2 | Produktbeskrivelser (HTML) til poster-serien |
| `backup-2026-10-23/`, `backup-2026-10-27/` | — | Fuld WP REST-backup fra før genopbygningen |
| `.github/workflows/` | 14 | Se `ENTRYPOINTS.md` §5 |
| `.agents/skills/` | — | `projektstatus`-skillen (`/skill:projektstatus`) |

Rodfiler: `AGENTS.md`, `README.md`, `design.md`, `projektstatus.json`, `projektstatus.py`,
`seo_agent.py`, `seo_harvester.py`, `seo_sources.txt`, `.env.example`, `.mcp.json`.

## Pluginnets 60 includes, grupperet efter filnavn

Grupperingen er en læsevejledning, ikke en arkitekturdom — flere filer rører to områder.

| Område | Filer (udvalg) |
| --- | --- |
| **Kerneg og boot** | `core.php`, `setup.php`, `assets.php`, `admin-menu.php`, `admin-ui.php`, `admin-tools.php` |
| **AI og indhold** | `generator.php`, `editor.php`, `chat.php`, `studio.php`, `text.php`, `locales.php`, `profiles.php`, `coach.php`, `campaign-agent.php`, `evergreen.php`, `keywords.php` |
| **Kanaler** | `pinterest.php`, `instagram.php`, `ig-image.php`, `facebook.php`, `bluesky.php`, `mastodon.php`, `telegram.php`, `reddit.php`, `rss.php`, `publer.php`, `direct.php`, `channel-health.php`, `channel-setup.php` |
| **Kø og publicering** | `scheduler.php`, `automation.php`, `quality.php`, `preflight.php`, `blackout.php`, `duplicate.php`, `reminder.php`, `engagement.php`, `audit.php`, `priorities.php` |
| **Butik** | `niche-shop.php`, `gelato.php`, `mcp-woo.php` |
| **MCP og evner** | `abilities.php`, `mcp-auth.php`, `mcp-tools.php`, `command-center.php`, `cc-pair.php`, `ai-access.php` |
| **SEO** | `site-seo.php`, `meta-audit.php` |
| **Drift og sikkerhed** | `keys.php`, `keycheck.php`, `diagnostics.php`, `updater.php`, `alerts.php`, `git.php`, `forum.php`, `mwapi.php`, `site.php` |

## Hvor sandheden bor

| Spørgsmål | Fil |
| --- | --- |
| Procenter og blokeringer | `projektstatus.json` (beregnet videre til `docs/projektstatus.md`) |
| Hvorfor beslutningerne blev taget | `docs/samtalepunkter.md` |
| Site-roadmap S0–S5 | `docs/roadmap.md` |
| Plugin-roadmap P0–P30 | `plugins/steamgears-autopilot/ROADMAP.md` |
| Patch notes pr. version | `plugins/steamgears-autopilot/CHANGELOG.md` |
| Adgang og fælder | `docs/agent-profil.md`, `docs/mcp-auth.md` |
| Dokumentindeks | `docs/library/README.md` |
