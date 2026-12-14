# REQUIREMENTS — steamgears-site

_Kilder: `AGENTS.md` §1–§8, `docs/agent-profil.md`, `projektstatus.py`, `tools/commit_check.py`,
`tools/patch_notes.py`, `tools/natlige-vaern.sh`, `.github/workflows/` og
`plugins/steamgears-autopilot/README.md`. Hvert krav har et værn — en fil, en kommando eller en
workflow — så det kan efterprøves uden at huske samtalen._

## Status og procenter

- **REQ-1** — Alle procenter beregnes ud fra `projektstatus.json` (`done`/`total`/`unit`); ingen procent
  tastes ind i Markdown.
  _Værn:_ `projektstatus.py --update`, drift-kontrol i `--check`.
- **REQ-2** — En procent må ikke falde uden `scope_change` og en forklaring i rækken.
  _Værn:_ `projektstatus.py --check` (afviser fald mod forrige række og mod modulerne).
- **REQ-3** — 100 % kræver `"verified": true`; ellers er tallet en påstand.
  _Værn:_ `projektstatus.py --check`.
- **REQ-4** — Hvert aktivt projekt har én statusrække pr. dag; en dag uden arbejde skrives med
  grundlaget `ingen ændring`.
  _Værn:_ `projektstatus.py --update` + `.github/workflows/projektstatus.yml` og `natlig-push.yml`.
- **REQ-5** — `docs/projektstatus.md` skrives kun mellem `AUTO:`-markørerne; manuel tekst i en blok er
  forbudt.
  _Værn:_ `projektstatus.py --check` (drift).
- **REQ-6** — Hvert arbejdspas melder `Modul / Før / Efter / Δ / Grundlag`, og Δ = Efter − Før.
  _Værn:_ `tools/commit_check.py` som commit-msg-hook, i `--range` og i CI.

## Dokumentation

- **REQ-7** — Nye dokumenter lægges i `docs/` (audits/research i `docs/library/`) og skrives ind i
  `docs/library/README.md` eller refereres fra README/roadmap.
  _Værn:_ `docs/library/README.md`.
- **REQ-8** — Viden, der er værd at gemme, findes både som Markdown i `docs/library/` og som PDF i
  `reports/`, renderet med `tools/md_to_pdf.py`.
  _Værn:_ PDF-render-kontrollen i `tools/natlige-vaern.sh`.
- **REQ-9** — Sproget i commits og dokumentation er dansk, med tekniske termer på engelsk.
  _Værn:_ konventionel brug; ikke maskinelt håndhævet.

## Plugin

- **REQ-10** — Ingen release-zip i `plugins/`. GitHub Releases har en deterministisk zip og SHA-256 fra den taggede kilde.
  _Værn:_ `release.yml`, `tools/release.py --check` og `--build-zip`.
- **REQ-11** — Hver version har en patch note øverst i `CHANGELOG.md` med versionsnummer, dato og
  tilføjet/ændret/rettet; noten matcher `SGAP_VERSION`, plugin-header og zip-navn.
  _Værn:_ `python3 tools/patch_notes.py --check` (kører i `natlige-vaern.sh` og i release).
- **REQ-12** — Alle PHP-filer skal bestå `php -l`, og pluginnet skal være PHP 8.2+-kompatibelt.
  _Værn:_ `plugin-ci.yml` (lint-matrix) og `tools/natlige-vaern.sh`.
- **REQ-13** — Plugin-tests skal være grønne: smoke og WordPress/MySQL-integration.
  _Værn:_ `plugins/tests/smoke.php`, `plugins/tests/integration.sh`.
- **REQ-14** — Sikkerhed: nonce/capability på handlers, `sanitize_*` på input, `esc_*` på output og
  `$wpdb->prepare()` ved custom SQL.
  _Værn:_ kodegennemgang + `plugins/tests/smoke.php`; ikke en statisk analysator.
- **REQ-15** — Agenten må skrive kladder, men ikke publicere uden ejerens godkendelse; campaign-agenten
  kalder hverken køen eller publiceringen.
  _Værn:_ kontrakten i `includes/campaign-agent.php` og README's afsnit *Campaign agent*.

## Drift og adgang

- **REQ-16** — Sitet må kun ændres gennem autoriseret MCP/WordPress-adgang; ejerafhængige data
  (tokens, CVR, aftaler) må aldrig gættes eller opfindes.
  _Værn:_ adgangsmatrix i `docs/agent-profil.md` §4; MCP-tests i `tools/test_mcp_*.py`.
- **REQ-17** — Påstande om det levende site skal være målt, ikke antaget; et dokumenteret workflow er
  ikke bevis for en vellykket kørsel.
  _Værn:_ `tools/live_state.py`, `tools/live_channels.py`, `tools/waf_check.sh`.
- **REQ-18** — Den månedlige backup-øvelse skal være højst 31 dage gammel, grøn og have RTO under 300 s.
  _Værn:_ `tools/db_drill_check.py` (+ `tools/db_drill_ci.py`, `backup-doelse.yml`).
- **REQ-19** — Al arbejde ender på `main`, pushet i samme tur; natlig auto-push er sikkerhedsnet, ikke
  en erstatning.
  _Værn:_ `natlig-push.yml`; commit-reglen i §5.
- **REQ-20** — Nattekørslen kører alle værn og fejler jobbet på en rød test, så en fejl ikke kan overses.
  _Værn:_ `tools/natlige-vaern.sh` + `natlig-push.yml`.
- **REQ-21** — Hemmeligheder ligger i `.env` (gitignored), repository-secrets eller Convex/Sites-secrets —
  aldrig i repoet, i en commit eller i svaret.
  _Værn:_ `.gitignore`, `docs/agent-profil.md` §7.7.

## GSD-laget (indført ved onboarding 2026-12-02)

- **REQ-22** — `.planning/STATE.md` opdateres ved afslutningen af hvert GSD-skridt; den er det første,
  en ny session læser.
- **REQ-23** — En fase er først færdig, når `VERIFICATION.md`/`SUMMARY.md` siger hvad der blev kørt, og
  hvad der ikke kunne køres.

## Åbne krav der ikke kan lukkes af agenten

| Krav | Blokering | Bevis |
| --- | --- | --- |
| Plugin på live (REQ-10/11) | Live 7.115.0 (målt 10/12), repo 7.118.0; opdatér før P43–P45-livekontrol | `docs/library/relaunch-fase1-2-og-p40-live-2026-12-10.md` |
| Kanal-tokens (REQ-16) | Pinterest `boards:read`, fem andre kanaler, Reddit-app | `projektstatus.json` → `blocked_by` |
| Backup-øvelse i CI (REQ-18) | Fire `DB_*`-secrets og fjernadgang hos værten | `backup-doelse.yml` |

- **REQ-24** — Manageren læser projektstatus, registrerer adgangsblokeringer, springer KABINE over og viser næste ublokerede arbejde. Den må ikke ændre procenter eller publicere. Se `tools/gsd_manager.py`.

## Traceability

| Requirement | Phase | Status |
| --- | --- | --- |
| REQ-1 | 1 | Complete |
| REQ-2 | — | Ingen fasetilknytning i roadmap |
| REQ-3 | — | Ingen fasetilknytning i roadmap |
| REQ-4 | — | Ingen fasetilknytning i roadmap |
| REQ-5 | — | Ingen fasetilknytning i roadmap |
| REQ-6 | — | Ingen fasetilknytning i roadmap |
| REQ-7 | 1 | Complete |
| REQ-8 | — | Ingen fasetilknytning i roadmap |
| REQ-9 | — | Ingen fasetilknytning i roadmap |
| REQ-10 | 3 | Complete |
| REQ-11 | 3 | Complete |
| REQ-12 | 3 | Complete |
| REQ-13 | 3 | Complete |
| REQ-14 | — | Ingen fasetilknytning i roadmap |
| REQ-15 | 4 | Planlagt |
| REQ-16 | 2, 3, 4, 5 | Delvist dækket |
| REQ-17 | 2, 3, 4, 5, 6, 7 | Delvist dækket |
| REQ-18 | 6 | Planlagt |
| REQ-19 | — | Ingen fasetilknytning i roadmap |
| REQ-20 | — | Ingen fasetilknytning i roadmap |
| REQ-21 | 6 | Planlagt |
| REQ-22 | 1 | Complete |
| REQ-23 | 2 | Complete |
| REQ-24 | 2 | Complete |
