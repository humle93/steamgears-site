---
last_mapped_commit: a601eb0049c1ed14cc5a8f5a8b301c5732903745
last_mapped_at: 2026-12-11
---
# Structure

**Analysedato:** 2026-12-11

_Filantal er målt med `git ls-files` den 11. december. Plugin-version i kilden er `7.119.0`._

## Rodstruktur

| Sti | Målt antal | Indhold |
| --- | --- | --- |
| `.planning/` | `codebase/` + `phases/` | GSD-loopet: `PROJECT.md`, `REQUIREMENTS.md`, `ROADMAP.md`, `STATE.md`, `config.json`, 7 standard codebase-docs og faser (`01`–`07`) |
| `plugins/` | `110` PHP-filer, `0` zip | `steamgears-autopilot/` (`70` PHP-filer) og `tests/` (`42` filer, heraf `40` PHP-filer). Release-zip bygges til `dist/` / GitHub Releases, aldrig committet i `plugins/` |
| `plugins/steamgears-autopilot/includes/` | `66` PHP-filer | Samtlige plugin-klasser (`require_once` i `steamgears-autopilot.php`, verificeret af `tools/fejlscan.py`) |
| `plugins/steamgears-autopilot/modules/` | `1` mappe (`2` PHP) | `cirla/` (`class-cirla.php`, `class-cirla-admin.php`) — indlæses kun når `sgap_cirla_enabled === 'yes'` |
| `plugins/steamgears-autopilot/assets/` | CSS/JS + `pages/` | `admin.css/js`, `forum.css`, `menu.css`, `status.css` og `6` side-scripts i `assets/pages/` |
| `plugins/tests/` | `42` filer (`40` PHP) | `smoke.php`, `integration.php`/`integration.sh`, `router.php`, `fixtures/` og modul-tests (bl.a. `openrouter.php`, `cc-login.php`, `keys.php`, `channel-setup-all.php`) |
| `tools/` | `78` filer | Status-, GSD-, fejlscan-, release-, MCP-, WP E2E- (`wp_*_e2e.py`), backup- og PDF-værktøjer samt `natlige-vaern.sh` |
| `docs/` | `421` filer | Hoveddokumenter, `library/` (`261` filer, `233` `.md`), `daily-briefs/`, `relaunch-artikler/`, `site-checks/`, `superpowers/specs/` |
| `reports/` | `242` filer | PDF-eksporter og projektrapporter (Markdown-kilden er sandheden) |
| `wordpress/` | `11` mu-plugins, `3` tests | Deploybare mu-plugins (`wordpress/mu-plugins/`) og deres enhedstests (`wordpress/tests/`) |
| `mu-plugins/` | `2` PHP-filer | Sæson- og layout-mu-plugins (`sga-season.php`, `sgap-layout-fix.php`) |
| `css/` | `5` filer | `sg-design-system.css`, `sg-season.css` og tre template parts |
| `.github/workflows/` | `13` workflows | CI, natlig push/værn, status, plugin-CI, release, commit-værn, backup-øvelse, Novamira keep-alive, niche-scan, SEO-audit |
| `.agents/skills/` | `projektstatus` | Repoets projektstatus-skill (`/skill:projektstatus`) |

Øvrige topmapper/rodfiler: `AGENTS.md`, `README.md`, `design.md`, `projektstatus.json` (`13` projekter), `projektstatus.py`, `seo_agent.py`, `seo_harvester.py`, `seo_sources.txt`, `.env.example`, `.mcp.json`, `adsense-kopi/`, `deploy/`, `knowledge_base/`, `ai-chat/`, `backup-2026-10-23/`, `backup-2026-10-27/`.

## Pluginnets `66` includes efter område

| Område | Filer |
| --- | --- |
| **Kerne og UI** | `core.php`, `setup.php`, `assets.php`, `admin-menu.php`, `admin-ui.php`, `admin-tools.php` |
| **AI og indhold** | `generator.php`, `openrouter-free.php`, `mwapi.php`, `editor.php`, `chat.php`, `studio.php`, `text.php`, `locales.php`, `profiles.php`, `coach.php`, `campaign-agent.php`, `evergreen.php`, `keywords.php` |
| **Kanaler og kort** | `pinterest.php`, `instagram.php`, `ig-image.php`, `social-card.php`, `facebook.php`, `threads.php`, `twitter.php`, `linkedin.php`, `bluesky.php`, `mastodon.php`, `telegram.php`, `reddit.php`, `rss.php`, `publer.php`, `direct.php`, `channel-health.php`, `channel-setup.php` |
| **Kø og publicering** | `scheduler.php`, `automation.php`, `quality.php`, `preflight.php`, `blackout.php`, `duplicate.php`, `reminder.php`, `engagement.php`, `audit.php`, `priorities.php` |
| **MCP, CC og adgang** | `abilities.php`, `mcp-auth.php`, `mcp-tools.php`, `command-center.php`, `cc-pair.php`, `operations.php`, `niche-deploy.php`, `deploy-requests.php`, `ai-access.php` |
| **SEO** | `site-seo.php`, `meta-audit.php` |
| **Drift og sikkerhed** | `keys.php`, `keycheck.php`, `diagnostics.php`, `php-fatals.php`, `updater.php`, `alerts.php`, `git.php`, `forum.php`, `site.php` |

## Hvor sandheden bor

| Emne | Autoritative fil |
| --- | --- |
| Procenter, moduler (`P0`–`P45`, `R0`–`R5`, `S0`–`S5`) og `blocked_by` | `projektstatus.json` (renderet til `docs/projektstatus.md`) |
| GSD arbejdskø og gates | `tools/gsd_manager.py` (læser `projektstatus.json`) |
| Beslutninger, målinger og fælder | `docs/samtalepunkter.md` + `docs/agent-profil.md` |
| Site-roadmap (`S0`–`S5`) og relaunch-plan | `docs/roadmap.md` + `docs/library/steamgears-relaunch-plan-2026-12-08.md` |
| Plugin-roadmap (`P0`–`P45`) | `plugins/steamgears-autopilot/ROADMAP.md` |
| Patch notes (`7.65.0`–`7.119.0`) | `plugins/steamgears-autopilot/CHANGELOG.md` |
| Dokumentindeks | `docs/library/README.md` |

---

*Strukturanalyse: 2026-12-11 · plugin 7.119.0*
