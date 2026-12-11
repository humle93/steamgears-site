# Structure

**Kortlagt:** 2026-12-11

**Kildebaseline:** `a601eb0049c1ed14cc5a8f5a8b301c5732903745` (`main`)

**Plugin i kilden:** `7.119.0`, fra `plugins/steamgears-autopilot/steamgears-autopilot.php`.

Antal nedenfor er **Git-sporede filer ved denne commit**, ikke alle lokale filer eller indholdet på produktionsserveren. De kan genfindes med `git ls-tree -r --name-only a601eb0049c1ed14cc5a8f5a8b301c5732903745`. Genererede rapporter fra senere kørsler ændrer ikke denne baseline.

## Rodstruktur

| Sti | Omfang ved baseline | Ansvar |
| --- | --- | --- |
| `.planning/` | Projekt, krav, roadmap, state, config, kodekort og syv fasemapper | GSD-planlægning og arbejdsgrundlag; se faseoversigten nedenfor. |
| `plugins/steamgears-autopilot/` | 84 filer, heraf 70 PHP | Det installerbare plugins kilde: hovedfil, includes, Cirla-modul, assets og uninstall. |
| `plugins/steamgears-autopilot/includes/` | 66 PHP-filer | Eksplicit indlæste serviceklasser, admin og integrationer. |
| `plugins/steamgears-autopilot/modules/cirla/` | To PHP-filer | Valgfrit Cirla-modul og dets adminvisning. |
| `plugins/steamgears-autopilot/assets/` | Fire CSS-filer, fælles admin-JS og seks side-scripts | Pluginets skærm- og sideassets, inklusive den nye `status.css`. |
| `plugins/tests/` | 42 filer, heraf 40 PHP | Smoke-, integrations- og modulchecks samt fixtures/router. Ligger uden for pluginpakken. |
| `tools/` | 78 filer | Status/GSD, fejlscan, release, MCP-klienter, WP E2E, backup, data- og PDF-værktøjer. |
| `docs/` | 421 filer, heraf 319 Markdown | Roadmaps, profil, beslutninger, indhold, designplaner og vidensindeks. |
| `reports/` | 242 filer | Daterede målinger, maskinlæsbare resultater og PDF-eksporter. En historisk rapport er ikke en aktuel live-måling. |
| `wordpress/mu-plugins/` | 11 PHP-filer | Deploybare komponenter til bl.a. hardening, cron, robots, schema, billeder og køhygiejne. |
| `wordpress/tests/` | Særskilte mu-plugin-checks | Tests for komponenterne under `wordpress/mu-plugins/`. |
| `mu-plugins/` | `sga-season.php`, `sgap-layout-fix.php` | Sæson- og layouttilpasning. Denne mappe er forskellig fra `wordpress/mu-plugins/`. |
| `css/` | Fem filer | Design-/sæson-CSS samt header-, footer- og landing-page-HTML. |
| `deploy/` | Deploy- og indholdsmateriale | Pakker, presets og nicheindhold til særskilt installation/import; ikke WordPress' liverod. |
| `.github/workflows/` | 13 workflows | Plugin-CI, releases, status, cron, backup, commit/promote-værn, niche-scan og øvrig drift. |
| `.agents/skills/projektstatus/` | Repoets projektstatus-skill | Regler for måling/status. Ingen GSD-core-runtime er checket ind i denne mappe. |

Vigtige rodfiler er `AGENTS.md`, `README.md`, `design.md`, `projektstatus.json`, `projektstatus.py`, `seo_agent.py`, `seo_harvester.py` og `seo_sources.txt`. `.env.example` dokumenterer konfiguration, mens `.mcp.json` indeholder MCP-konfiguration og skal behandles efter repoets adgangsregler. Andre materialeområder er `adsense-kopi/`, `knowledge_base/`, `ai-chat/`, `data/` og `posters-seo/`. De backupmapper, et ældre kodekort nævnte, er ikke Git-sporede rodmapper ved denne baseline.

## Det installerbare plugin

| Sti relativt til `plugins/steamgears-autopilot/` | Rolle |
| --- | --- |
| `steamgears-autopilot.php` | WordPress Plugin Header, dobbeltkopi-guard, konstanter, eksplicit indlæsning og initialisering. |
| `includes/core.php` | Installation/tabeller, settings, tracking, kø, REST, vedligeholdelse og fælles admin-sider. |
| `uninstall.php` | Slettevej ved WordPress-uninstall, adskilt fra deaktivering. |
| `modules/cirla/class-cirla.php` | Modulets funktioner, abilities og jobs, kun indlæst når modulet er tændt. |
| `modules/cirla/class-cirla-admin.php` | Cirlas adminvisning, desuden betinget af admin-request. |
| `README.md`, `ROADMAP.md`, `CHANGELOG.md` | Pluginbeskrivelse, implementeringsplan og versionshistorik. Koden er afgørende for aktuel adfærd. |

### De 66 includes efter ansvar

Alle filnavne i tabellen ligger i `plugins/steamgears-autopilot/includes/`. Opdelingen er et navigationskort; flere filer indeholder flere klasser eller registrerer egne hooks.

| Område | Filer |
| --- | --- |
| **Kerne og UI** | `core.php`, `setup.php`, `assets.php`, `admin-menu.php`, `admin-ui.php`, `admin-tools.php` |
| **AI og indhold** | `generator.php`, `openrouter-free.php`, `mwapi.php`, `editor.php`, `chat.php`, `studio.php`, `text.php`, `locales.php`, `profiles.php`, `coach.php`, `campaign-agent.php`, `evergreen.php`, `keywords.php` |
| **Kanaler og billeder** | `pinterest.php`, `instagram.php`, `ig-image.php`, `social-card.php`, `facebook.php`, `threads.php`, `twitter.php`, `linkedin.php`, `bluesky.php`, `mastodon.php`, `telegram.php`, `reddit.php`, `rss.php`, `publer.php`, `direct.php`, `channel-health.php`, `channel-setup.php` |
| **Kø, scheduling og måling** | `scheduler.php`, `automation.php`, `quality.php`, `preflight.php`, `blackout.php`, `duplicate.php`, `reminder.php`, `engagement.php`, `audit.php`, `priorities.php` |
| **MCP, CC og adgang** | `abilities.php`, `mcp-auth.php`, `mcp-tools.php`, `command-center.php`, `cc-pair.php`, `operations.php`, `niche-deploy.php`, `deploy-requests.php`, `ai-access.php` |
| **SEO** | `site-seo.php`, `meta-audit.php` |
| **Drift, opsætning og øvrige domæner** | `keys.php`, `keycheck.php`, `diagnostics.php`, `php-fatals.php`, `updater.php`, `alerts.php`, `git.php`, `forum.php`, `site.php` |

`operations.php` og `niche-deploy.php` er de nye P47-brokomponenter. De bruger WordPress options og almindelige categories/pages; de er ikke en genindførelse af den tidligere nichebutik.

### UI-assets og hvor en ændring hører hjemme

| Fil | Ansvar |
| --- | --- |
| `plugins/steamgears-autopilot/includes/admin-menu.php` | Synlig menuorden Status/Settings, skjulte registrerede sider og setup-undtagelsen. |
| `plugins/steamgears-autopilot/includes/core.php` | Statusindhold (`dashboard()`), Systemindhold (`system()`) og redirect af det gamle Etsy-menupunkt. |
| `plugins/steamgears-autopilot/includes/setup.php` | Settings-faner, feltplacering og setupguide. |
| `plugins/steamgears-autopilot/includes/admin-ui.php` | Genbrugelige UI-komponenter og navigation til Status/Settings/System. |
| `plugins/steamgears-autopilot/assets/status.css` | P46-styling, indlæst på Status og Settings. |
| `plugins/steamgears-autopilot/assets/admin.css` og `plugins/steamgears-autopilot/assets/admin.js` | Fælles stil og adfærd for pluginets adminskærme. |
| `plugins/steamgears-autopilot/assets/menu.css` | Skjuler menurækker markeret af `SGAP_Menu`; der er ingen menu-JS-fil ved denne baseline. |
| `plugins/steamgears-autopilot/assets/forum.css` | Forumspecifik styling. |
| `plugins/steamgears-autopilot/assets/pages/` | `chat.js`, `dashboard.js`, `seo.js`, `setup.js`, `studio.js`, `tools.js`. |
| `plugins/steamgears-autopilot/includes/assets.php` | Registrering, sideafgrænsning, asset-versionering og overførsel af sidekonfiguration til JS. |

Den reducerede menu betyder ikke, at Queue, AI Drafts, Channels, System og øvrige handlers er slettet. Følg registreringen og capability-kontrollen, hvis et direkte adminlink skal ændres.

## GSD og planlægning

`.planning/PROJECT.md`, `.planning/REQUIREMENTS.md`, `.planning/ROADMAP.md`, `.planning/STATE.md` og `.planning/config.json` beskriver det samlede planlægningsgrundlag. Baseline indeholder følgende syv fasemapper:

| Fasemappe under `.planning/phases/` | Scope |
| --- | --- |
| `01-onboarding/` | Kodebasekort og onboarding. |
| `02-p40-p41-acceptkriterier/` | Acceptkriterier og lokal verifikation. |
| `03-plugin-live-og-cc-bro/` | Live-opgradering og Command Center-bro. |
| `04-passive-income-relaunch/` | Relaunch, monetisering og Pinterest. |
| `05-forum-og-reddit/` | Forum og Reddit-spor. |
| `06-miljoe-server-og-sandbox/` | Infrastruktur, backup, DNS og staging. |
| `07-cirla-c7-overvaagning/` | Betinget Cirla-observation. |

Kodekortene ligger samlet under `.planning/codebase/`: `ARCHITECTURE.md`, `STRUCTURE.md`, `STACK.md`, `INTEGRATIONS.md`, `CONVENTIONS.md`, `TESTING.md`, `CONCERNS.md` samt de supplerende `OVERVIEW.md`, `ENTRYPOINTS.md`, `BUILD-AND-RUN.md` og `TESTS.md`.

Den lokale manager er `tools/gsd_manager.py`; repoet indeholder også `.claude/commands/gsd.md`. Eventuelle absolutte henvisninger i ældre planer til en GSD-core-installation i et andet repo er ikke bevis for, at den runtime er tilgængelig i denne checkout.

## Hvor sandheden og ændringen hører hjemme

| Spørgsmål | Kilde / ændringssted |
| --- | --- |
| Hvilken pluginversion og hvilke moduler indlæses? | `plugins/steamgears-autopilot/steamgears-autopilot.php` og de refererede PHP-filer. |
| Hvad beregnes projektprocenten af? | `projektstatus.json`; genererede visninger ejes af `projektstatus.py`. |
| Hvilket arbejde er planlagt og blokeret? | `.planning/ROADMAP.md`, `.planning/STATE.md`, `projektstatus.json` og de respektive faseplaner. |
| Hvad har pluginets P46/P47 ændret? | Faktisk UI-/CC-kode, `plugins/steamgears-autopilot/CHANGELOG.md` og `plugins/steamgears-autopilot/ROADMAP.md`. |
| Hvad er målt på et live-site? | Dateret evidens under `reports/`, `docs/library/` og faseverifikationer; dato/version skal følge påstanden. |
| Hvad er siteplanen og relaunch-scope? | `docs/roadmap.md` og `docs/library/steamgears-relaunch-plan-2026-12-08.md`. |
| Hvor findes tidligere beslutninger og opskrifter? | `docs/samtalepunkter.md`, `docs/agent-profil.md` og indekset `docs/library/README.md`; historiske versions-/driftstal skal efterprøves. |
| Hvor ligger tests og releasevejen? | `plugins/tests/`, `wordpress/tests/`, `tools/wp_*_e2e.py`, `tools/release.py`, `.github/workflows/plugin-ci.yml` og `.github/workflows/release.yml`. |

Release-zip og checksum bygges til en outputmappe som `dist/` og leveres på GitHub Releases; der er ingen zip under `plugins/` ved baseline. Command Centers eget repository og produktionsserverens WordPress-filer er uden for dette strukturkort.

*Metode: Git-sporet filliste og statisk læsning af de faktiske entrypoints ved den angivne baseline. Ingen runtimefiler, statusberegninger eller produktionsdata ændret som led i kortlægningen.*
