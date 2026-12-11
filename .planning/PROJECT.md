# PROJECT — steamgears-site

_Opdateret 2026-12-11 efter lukning af `P38`, `P39`, `P40` (live), `P42`, Relaunch Fase 0–2 (`66,7 %`) samt plugin `7.119.0` (`P46` Fase A–F, `P47` CC REST-bro, **99,4 %**, `49,56 af 49,85 d`). Kilder: `AGENTS.md`, `docs/agent-profil.md`, `projektstatus.json`, `docs/roadmap.md`, `plugins/steamgears-autopilot/ROADMAP.md` og filsystemet. Hvor dokumenterne er uenige, vinder den målte fil — ikke README's påstand._

## What This Is

Et **dokumentations-, asset- og værktøjsrepo** for **steamgears.eu** — et indholds- og passive income-site om steampunk/dark academia på WordPress hos Simply.com (`WP 7.2`, `PHP 8.5.13`). Repoet indeholder også kildekoden og release-/E2E-værktøjerne til WordPress-pluginnet **Steamgears Autopilot** (`7.119.0`), som desuden bruges på `brygguiden.dk`, `warpstorm.online` og `photonsleep.com`.

Butiksdelen er **fjernet**: WooCommerce, print-on-demand, priser, betalinger og alle butiksdokumenter blev slettet fra repoet 2/12 2026, og den 10/12 2026 blev alle `37` efterladte WooCommerce-databasetabeller droppet på `steamgears.eu` (UpdraftPlus-backup `7,38 MB` verificeret, HTTP `200`, `0` `/go/`-links, `0` `/shop/`-links, `0` `Uncategorized`).

Repoet er **ikke** den kørende WordPress-installation. Kernen, databasen og de aktive plugins ligger hos Simply. Ændringer på selve sitet sker over autoriseret MCP eller WordPress-admin, ikke ved at pushe dette repo.

## Core Value

**Målt sandhed og sikker automatisering uden gæt:** Procenter beregnes maskinelt af `projektstatus.py` ud fra `projektstatus.json`, viden dokumenteres i `docs/library/` med PDF i `reports/`, plugin-leverancer bygges deterministisk med SHA-256 på GitHub Releases uden zip i `plugins/`, og intet publiceres automatisk på et live site uden ejerens godkendelse (`draft-first`).

## Requirements

De nummererede projektkrav `REQ-1` til `REQ-24` (med tilhørende værn og åbne ejer-blokeringer) ligger i [`.planning/REQUIREMENTS.md`](REQUIREMENTS.md) og spænder over fem områder:

- **Status og procenter (`REQ-1`–`REQ-6`):** Beregnet fremgang i `projektstatus.json`, nul håndredigering i `AUTO:`-blokke, `verified: true` ved `100 %`, samt `Modul / Før / Efter / Δ / Grundlag` i alle commits (`tools/commit_check.py`).
- **Dokumentation (`REQ-7`–`REQ-9`):** Dansk med engelske tekniske termer, daterede dokumenter i `docs/library/` registreret i `docs/library/README.md` og PDF i `reports/`.
- **Plugin (`REQ-10`–`REQ-15`):** `0` zip i `plugins/`, matchende `CHANGELOG.md` (`tools/patch_notes.py --check`), PHP `8.2+`, grøn `smoke.php` + `integration.sh`, nonce/capability/escaping og streng `draft-first`-politik.
- **Drift og adgang (`REQ-16`–`REQ-21`):** Kun autoriseret MCP/WP-adgang, måling før påstand, månedlig backup-øvelse (`<= 31` dage, RTO `< 300 s`), push til `main` i samme tur og ingen hemmeligheder i repoet.
- **GSD-laget (`REQ-22`–`REQ-24`):** Opdateret `STATE.md`, `CONTEXT.md`/`PLAN.md`/`VERIFICATION.md`/`SUMMARY.md` samt `tools/gsd_manager.py` der springer blokerede/pausede projekter over (`KABINE`) og udpeger næste ublokerede arbejde.

## Hvem det er for

Ejeren af `steamgears.eu` (samt `brygguiden.dk`, `warpstorm.online` og `photonsleep.com`) og AI-agenter i friske sandkasser uden samtalehukommelse. Derfor er automatiserede værn, målte fakta og `.planning/`-kontinuitet en del af produktet.

## Hvad det skal gøre

1. **Holde status sand:** `projektstatus.py` beregner procenter fra `projektstatus.json` til `docs/projektstatus.md` og `docs/daily-briefs/`.
2. **Bevare viden:** Audits, E2E-rapporter og opskrifter i `docs/library/` med PDF-eksport i `reports/` og indeks i `docs/library/README.md`.
3. **Levere pluginnet sikkert:** Deterministisk zip + SHA-256 på GitHub Releases (`tools/release.py`), `0` zip i `plugins/`, patch notes og grønne smoke-/WP E2E-/integrationstests.
4. **Automatisere driften:** Natlig status, push, fulde værn (`tools/natlige-vaern.sh`), Novamira MCP keep-alive og månedlig backup-øvelse via GitHub Actions.
5. **Måle før det påstås:** Live-tal hentes fra sitet eller REST; et dokumenteret workflow er ikke bevis for en vellykket kørsel.

## Hvad det ikke er

- Ikke et deployments-repo: et push rører ikke det levende site.
- Ikke en app med en build: der er **ingen** `package.json` eller `composer.json`, ingen bundler og intet Node-build. Runtime er Python 3 (stdlib) og PHP (`8.2+`).
- Ikke et sted for hemmeligheder: `.env` og tokens er gitignored og hører i miljøvariabler eller repository-secrets.
- Ikke en kilde til ejerens forretningsdata: CVR, tokens og aftaler må ikke gættes.
- **Ikke en butik:** WooCommerce er fjernet fra både repoet og live-databasen (2/12 + 10/12 2026), og butikkens tal i `projektstatus.json` er historik.

## Arbejdsregler og repo-konfiguration

_(Flyttet fra tidligere ikke-skema-nøgler i `.planning/config.json`, så `config.json` udelukkende bruger gyldige GSD-skemanøgler.)_

- **Konfigurationsversion / sprog:** Tidligere v1-opsætning; dansk dokumentation og commit-sprog med engelske tekniske termer (`response_language: "da"`).
- **TDD-tilstand:** `false` (dog skrives regressionstests i `plugins/tests/` og `tools/wp_*_e2e.py` for alle nye funktioner og fejlrettelser).
- **Commit-konvention:** `AGENTS.md §1 — Modul / Før / Efter / Δ / Grundlag`, håndhævet af `python3 tools/commit_check.py`.
- **Værn-kommando:** `python3 projektstatus.py --check && bash tools/natlige-vaern.sh`.
- **Dokumentindeks og statuskilde:** `docs/library/README.md` og `projektstatus.json`.
- **Arbejdskø / manager:** `python3 tools/gsd_manager.py` (med `skip_blocked: true`, pauset projekt `bilinterioer` / `KABINE`, samt politikken `publish_policy: "draft-first"`).

## Tilstand 2026-12-11

| Måling | Værdi |
| --- | --- |
| Registrerede projekter i `projektstatus.json` | **13** (`545` historik-rækker, inkl. `relaunch`, historik og pause) |
| Plugin i repo (`SGAP_VERSION`) | **7.119.0** (**99,4 %**, `49,56 af 49,85 d`; `P38`–`P40` og `P42` lukket, `P41` + `P43`–`P46` + `P9.8` + `P33` mangler live-verifikation; `0,29 d` tilbage) |
| Plugin smoke-checks (`smoke.php`) | **1 895 PASS / 0 FAIL** (målt 2026-12-10 i `03-VERIFICATION.md` / commit `032bd1e`) |
| Seneste WordPress E2E (`7.2` + SQLite) | `wp_key_stop_e2e.py` **26/26 PASS**, `wp_meta_fit_e2e.py` **18/18 PASS** (Rank Math `1.0.284`) |
| Plugin live på `steamgears.eu` | **7.115.0** (målt 2026-12-10 på WordPress `7.2`, PHP `8.5.13`; `P40` OpenRouter `:free` målt live) |
| Butik / database | **Ryddet:** `37` WooCommerce-tabeller droppet live 10/12 (`0` fejl); `4` `actionscheduler_*`-tabeller bevaret |
| PHP-filer i `plugins/` | **110** (`70` i `steamgears-autopilot/`, `66` includes, `40` PHP-testfiler) |
| Zip-filer i `plugins/` | **0** (`fejlscan.py` grøn; pakke bygges til GitHub Releases) |
| Relaunch (`steamgears.eu`) | **4 af 6 faser** (`66,7 %`; Plan + Fase 0 + Fase 1 + Fase 2 lukket; `20/20` kladder `#2399–#2418` live; `R4` & `R5` åbne) |
| PHP i denne VM | PHP `8.3.6` findes (`/usr/bin/php`); i frisk sandkasse uden PHP bruges `tools/setup-agent-tools.sh` |

## Succeskriterier

Et arbejdspas er kun færdigt, når:

- den relevante kontrolkommando er kørt, og dens exit-kode er grøn (ikke kun "koden er skrevet"),
- procenterne i svaret og commit-beskeden kan genberegnes ud fra et grundlag (`projektstatus.py --check` og `commit_check.py`),
- nye vidensdokumenter i `docs/library/` står i `docs/library/README.md` og har PDF i `reports/`,
- ændringer er committet og pushet til `main` i samme tur.
