---
last_mapped_commit: 9fd68aed8a25747b0d008d2ed129da877f8b61d7
last_mapped_at: 2026-12-13
---
<!-- refreshed: 2026-12-13 -->
# Kodebasestruktur

**Analysis Date:** 2026-12-13

Kortet dækker trackede filer ved `9fd68ae`. WordPress-kernen og driftsdata
ligger hos hosten. Autopilot-kilden har version `7.119.4`.

## Mappetræ

```text
steamgears-site/
├── .github/workflows/          Status, release, drift og CI
├── .planning/                  GSD-krav, plan, fasestatus og kodebasekort
├── adsense-kopi/                 Statisk kopi til AdSense-arbejdet
├── ai-chat/                     Selvstændig HTML-side
├── css/                         Design-CSS og HTML-templateparts
├── data/                        CSV- og JSON-data til indhold
├── deploy/nicher/               Nichemanifester og tilhørende indhold
├── docs/                        Roadmaps, drift, audits og research
├── knowledge_base/              Høstede SEO-kilder
├── mu-plugins/                  Sæson- og layoutkomponenter
├── plugins/
│   ├── steamgears-autopilot/    Installerbar WordPress-plugin-kilde
│   │   ├── assets/              Admin- og frontend-CSS/JS
│   │   ├── includes/            66 PHP-moduler
│   │   └── modules/cirla/       Valgfrit Cirla-modul
│   └── tests/                   Smoke, integration og fixtures
├── posters-seo/                 Plakatmateriale
├── reports/                     Rapporter og PDF-eksporter
├── tools/                       Release, kontrol, MCP og E2E
├── wordpress/
│   ├── mu-plugins/              Deploybare WordPress-tilpasninger
│   └── tests/                   Tests for udvalgte mu-plugins
├── AGENTS.md                    Repoets arbejdsregler
├── projektstatus.json           Projektmålinger og append-only historik
└── projektstatus.py             Validering, beregning og render af status
```

## Mappeformål

| Mappe | Formål og navigationspunkt |
| --- | --- |
| `.planning/` | `PROJECT.md`, `REQUIREMENTS.md`, `ROADMAP.md`, `STATE.md`, `config.json`, `codebase/` og syv fasemapper. Start i `.planning/STATE.md` for aktive gates. |
| `plugins/steamgears-autopilot/` | Bootstrap og uninstall i roden, moduler i `includes/`, valgfri Cirla i `modules/cirla/`. Version, patch notes og ansvarsdeling står i `steamgears-autopilot.php`, `CHANGELOG.md` og `ROADMAP.md`. |
| `plugins/tests/` | 42 trackede filer, heraf `smoke.php`, `integration.sh`, `integration.php`, `router.php`, modul-tests og `fixtures/`. |
| `wordpress/mu-plugins/` og `mu-plugins/` | To eksisterende placeringer for site-udvidelser. Find ejerskabet via konkret fil og dertilhørende rapport. `wordpress/tests/` dækker bl.a. cron-kicker, design-system og hardening. |
| `docs/` | Primære roadmaps, tekniske guides og daglige briefs. `docs/library/README.md` indekserer research, opskrifter og evidens. `docs/relaunch-artikler/` indeholder relaunch-kilder. |
| `reports/` | PDF-eksporter, maskinlæsbare målinger og driftsrapporter. Find dokumentkilden via `docs/library/README.md`. |
| `tools/` | Python-, shell- og PHP-hjælpeværktøjer. Udgivelse starter i `tools/release.py`, den fælles kontrol i `tools/natlige-vaern.sh` og GSD-arbejdsoversigt i `tools/gsd_manager.py`. |
| `deploy/nicher/` | JSON-manifester, indholdsfiler og CSV-artefakter. `tools/deploy/deploy.py` er generel CLI for deploy-manifester. |
| `adsense-kopi/` | Statisk HTML og media assets. Generatoren ligger i `tools/byg_adsense_kopi.py`. |
| `knowledge_base/` | Høstede research-kilder fra `seo_harvester.py`; kilder til `seo_agent.py`. |
| `.github/workflows/` | Plugin-CI, tagget release, statusopdatering, fremdriftsværn, cron, backup-øvelse og audits. Brug workflowfilen som kilde for dens aktuelle trigger og environment. |

## Centrale filplaceringer

### Indgangspunkter

- `plugins/steamgears-autopilot/steamgears-autopilot.php` indlæser de
  enkelte klasser og registrerer extensions via deres init-metoder.
- `plugins/steamgears-autopilot/includes/core.php` er startpunkt for
  schema, settings, tracking, kø, admin- og REST-indgange.
- `plugins/steamgears-autopilot/includes/abilities.php` og
  `plugins/steamgears-autopilot/includes/mcp-tools.php` registrerer Abilities.
- `projektstatus.py` er CLI-indgangen til statusværn og genereret dokumentation.
- `tools/mcp_project_profile.py` leverer lokal profil, status og roadmap som MCP.
- `.github/workflows/release.yml` bruger release-værktøjet på en Git-tagget kilde.

### Konfiguration

- `AGENTS.md` og `docs/agent-profil.md` beskriver arbejdsregler, kilder og driftsadgang.
- `projektstatus.json` er målekilde. `docs/projektstatus.md` indeholder de renderede AUTO-blokke.
- `plugins/steamgears-autopilot/includes/setup.php` samler settings-faner og wizard.
  `SGAP_Settings` i `plugins/steamgears-autopilot/includes/core.php` står for settings-lagring.
- `.planning/config.json` er GSD-konfiguration. `.mcp.json` deklarerer MCP-forbindelser.
  `.env.example` dokumenterer navne på lokale miljøvariabler.
- `docs/mcp-auth.md` beskriver autoriserede forbindelser og deres credential-flow.

### Kernemoduler

| Funktion | Placering |
| --- | --- |
| Layout, menu og admin-assets | `plugins/steamgears-autopilot/includes/admin-ui.php`, `plugins/steamgears-autopilot/includes/admin-menu.php`, `plugins/steamgears-autopilot/includes/assets.php`, `plugins/steamgears-autopilot/assets/pages/` |
| AI og socialt indhold | `plugins/steamgears-autopilot/includes/generator.php`, `plugins/steamgears-autopilot/includes/editor.php`, `plugins/steamgears-autopilot/includes/campaign-agent.php`, `plugins/steamgears-autopilot/includes/studio.php` |
| Kø, plan og platforme | `plugins/steamgears-autopilot/includes/scheduler.php`, `plugins/steamgears-autopilot/includes/automation.php`, `plugins/steamgears-autopilot/includes/direct.php`, `plugins/steamgears-autopilot/includes/publer.php`, `plugins/steamgears-autopilot/includes/rss.php` |
| Kanalspecifik autorisation og status | `plugins/steamgears-autopilot/includes/channel-setup.php`, `plugins/steamgears-autopilot/includes/channel-health.php`, `plugins/steamgears-autopilot/includes/pinterest.php`, `plugins/steamgears-autopilot/assets/pages/pinterest-keys.js` |
| Command Center-bro | `plugins/steamgears-autopilot/includes/command-center.php`, `plugins/steamgears-autopilot/includes/cc-pair.php`, `plugins/steamgears-autopilot/includes/operations.php`, `plugins/steamgears-autopilot/includes/niche-deploy.php` |
| SEO | `plugins/steamgears-autopilot/includes/site-seo.php`, `plugins/steamgears-autopilot/includes/meta-audit.php`, `tools/seo_growth_measure.py`, `docs/seo.md` |
| Frontend | `css/sg-design-system.css`, `css/sg-season.css`, `css/header-dark-clockwork-active.html`, `mu-plugins/sga-season.php` |

### Tests

- `plugins/tests/smoke.php` kører PHP-smoke med stubs og inkluderer modul-tests.
- `plugins/tests/integration.sh` og `plugins/tests/integration.php` dækker
  integration med en WordPress-installation. CI-indgangen er
  `.github/workflows/plugin-ci.yml`.
- `tools/wp_e2e_env.py` og `tools/wp_*_e2e.py` dækker separat lokal WordPress-E2E.
- `tools/test_*.py` dækker CLI, MCP og rapportlogik. Statusværnet har
  sin egen `projektstatus.py --selftest`.

## Navngivning

- Brug modulnavne i kebab-case for pluginfiler, som
  `plugins/steamgears-autopilot/includes/channel-health.php`. PHP-klasser
  følger `SGAP_*` og vedvarende options, jobs og hooks bruger `sgap_`.
- Brug snake_case i Python-værktøjer og `test_<emne>.py` ved siden af
  beslægtede værktøjer, fx `tools/test_live_state.py`.
- Brug `<emne>-<dato>.md` for dateret research i `docs/library/` og samme
  basename til PDF i `reports/`.
- GSD-standarddokumenter bruger store filnavne i `.planning/codebase/`.
  Faseplaner ligger i mapper med numeriske præfikser i `.planning/phases/`.

## Placering af ny kode

- Tilføj et pluginmodul i `plugins/steamgears-autopilot/includes/` og
  registrér det fra bootstrap. Placér WordPress-uafhængige kontroller ved
  det beslægtede modul og dæk adfærden i `plugins/tests/`.
- Placér admin-UI i det eksisterende modul og sidekode i
  `plugins/steamgears-autopilot/assets/pages/`. Brug assetregistreringen
  i `plugins/steamgears-autopilot/includes/assets.php`.
- Sæt ny drifts-CLI i `tools/` og genbrug fælles helper ved eksisterende
  flow, fx `tools/wp_e2e_env.py` til E2E.
- Redigér project status i `projektstatus.json` og brug generatoren.
  Læg ny research i `docs/library/` med indeks og PDF efter `AGENTS.md`.

## Særlige mapper

- `reports/` er versioneret og rummer både genererede PDF'er og måleresultater.
  Rapportkilder og beregninger har egne filer.
- `.tools/`, `tools/_deps/`, `dist/` og lokale statusbackups er lokale
  værktøjs-, output- eller backupområder. Se `.gitignore`.
- `plugins/` er tracket kilde og tests. Release-zip og checksum hører til
  på GitHub Releases. `tools/release.py` og CI håndhæver pakkegrænsen.

---

*Strukturanalyse: 2026-12-13*
