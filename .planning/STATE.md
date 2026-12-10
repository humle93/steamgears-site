---
gsd_state_version: '1.0'
milestone: null
milestone_name: Relaunch & drift (steamgears.eu)
current_phase: '2'
current_phase_name: P41–P45 acceptkriterier (P40 lukket live)
current_plan: '1'
status: executing
last_updated: '2026-12-10T03:25:00Z'
last_activity: 2026-12-10 — Rebased .planning/ til 7.118.0 (99,6 %), P40 + Relaunch Fase 0–2 lukket, P41–P45 planlagt
progress:
  total_phases: 7
  completed_phases: 1
  total_plans: 2
  completed_plans: 1
  percent: 50
---

# STATE

_Sidst opdateret: 2026-12-10, afstemt mod `projektstatus.json`, plugin-kilden (`7.118.0`) og live-måling på `steamgears.eu` (WordPress `7.2`, PHP `8.5.13`, live plugin `7.115.0`)._

## Project Reference

See: .planning/PROJECT.md (updated 2026-12-10)

**Core value:** Målt sandhed og sikker automatisering (`projektstatus.py`, `fejlscan.py`, GitHub Releases, `draft-first`).
**Current focus:** Phase 2 — acceptkriterier og WP E2E/live-plan for `P41` (`0,075/0,1 d`, næste i `gsd_manager.py --state review`) samt `P43`–`P45` (`7.116.0`–`7.118.0`); `P40` er lukket live (`0,2/0,2 d`).

## Current Position

Phase: 2 of 7 (P41–P45 acceptkriterier og P40 live-evidens)
Plan: 1 of 1 in current phase
Status: Ready to execute
Last activity: 2026-12-10 — Rebased .planning/ til 7.118.0 (99,6 %), P40 + Relaunch Fase 0–2 lukket, P41–P45 planlagt

Progress: [█████░░░░░] 50%

## Status lige nu (beregnet, ikke skrevet i hånden)

Kilde: `projektstatus.json` (opdateret 2026-12-10). Summer beregnet fra `done`/`total` med `projektstatus.py`.

| Projekt | % | Grundlag |
| --- | --- | --- |
| Forum + Reddit (P5) | 96,7 % | 2,9 af 3 d |
| Site-optimering | 100 % | 20,95 af 20,95 d (verified) — historik, butiksdelen er fjernet |
| Miljø, server og sandbox (S5) | 60,3 % | 1,9 af 3,15 d |
| Steamgears Autopilot | 99,6 % | 48,16 af 48,35 d (live `7.115.0`, repo `7.118.0`) |
| Dark academia-rebrand | 100 % | 12,4 af 12,4 t — historik, butiksdelen er fjernet |
| SEO-indholdsproduktion | 100 % | 14 af 14 guides |
| Døde internlinks | 100 % | 39 af 39 links |
| Niche-butik (P4) | 100 % | 1 af 1 d — historik, modulet er slettet |
| KABINE | 97,5 % | 19,5 af 20 t — på pause |
| Cirla | 98,3 % | 2,95 af 3 d (slukket af ejeren 28/11) |
| GSC SEO-strategi | 100 % | 0,5 af 0,5 d |
| Brygguiden.dk | 61,4 % | 62 af 101 sider |
| steamgears.eu — passive income-relaunch, plan 8/12 | 66,7 % | 4 af 6 faser (Plan + Fase 0 + Fase 1 + Fase 2 lukket) |

## Seneste pas (10/12 2026)

- **7.118.0 (P45 — AI-nøgletest efter valgt udbyder):** `SGAP_OpenRouter::check()` (`GET /key`) og `SGAP_KeyCheck::check_ai()` / `WATCH` rettet + `6` smoke-checks (`smoke.php` **1 821 PASS / 0 FAIL**). Live-visning af nøgletest på site med `7.118.0` udestår (`0,09/0,1 d`).
- **7.117.0 (P44 — alle direkte kanaler, lokale social-kort & domæne-presets):** `SGAP_Threads`, `SGAP_Twitter`, `SGAP_LinkedIn`, ægte `verify()` på alle `11` kanaler, `SGAP_Social_Card` (lokale GD-kort), `SGAP_Site::PRESETS` for 4 domæner og `auto_indexnow` (`0,35/0,4 d`, live på 4 sites udestår).
- **7.116.0 (P43 — trin-for-trin-guides på nøglekort):** `SGAP_Keys::GUIDES` (`15` nøglekort inkl. direkte kanaler) + `11` smoke-checks (`0,255/0,3 d`, live-visning udestår).
- **Relaunch Fase 0 (live på `steamgears.eu`):** UpdraftPlus-backup verificeret (`7,38 MB`), alle `37` efterladte WooCommerce-tabeller droppet (`0` fejl, `0` WC-tabeller tilbage, HTTP `200`).
- **P40 + Relaunch Fase 1 & 2 (live på `steamgears.eu`):** P40 OpenRouter `:free`-rotation målt direkte mod `openrouter.ai/api/v1` (`13` gratis modeller, `4` tomme svar i karantæne + HTTP `200` `"Brass"`, `cost: 0` → **`P40` lukket `0,2/0,2 d`, `verified: true`**). Relaunch Fase 1 (`0` `/go/`-links, `0` `/shop/`-links, `0` `Uncategorized`) og Fase 2 (`4` søjlekategorier, `20/20` kladder `#2399–#2418` live med Rank Math-meta) lukket (`4 af 6 faser`, `66,7 %`). Rapport + PDF: `docs/library/relaunch-fase1-2-og-p40-live-2026-12-10.md`.
- **P38, P39 og P42 (WordPress E2E, PR #84):** `tools/wp_key_stop_e2e.py` (**26/26 PASS** ×2) og `tools/wp_meta_fit_e2e.py` (**18/18 PASS** ×2 med Rank Math `1.0.284`). Rapport + PDF: `docs/library/noeglestop-og-seo-meta-e2e-2026-12-10.md`.

## Blokeringer (afventer ejeren / eksterne konti)

- **Relaunch Fase 3–4 (`r4`, `r5`):** Awin- og Amazon Associates-konti, Search Console/GA4-tilkobling, Pinterest `boards:read`-scope + billednøgle (samt `noindex`-valg for `#2261`, `#2259` og 5 `Short Stories`).
- **Plugin (`0,19 d` tilbage af `48,35 d`):**
  - `review`: `P41` (`0,075/0,1 d`, rest `0,025 d`, live-klik mod CC `7.98+`), `P43` (`0,255/0,3 d`, rest `0,045 d`), `P44` (`0,35/0,4 d`, rest `0,05 d`), `P45` (`0,09/0,1 d`, rest `0,01 d`).
  - `blocked` (live Command Center): `P9.8` (`0,35/0,4 d`, rest `0,05 d`) og `P33` (`0,19/0,2 d`, rest `0,01 d`).
- **Reddit (`P5`, `0,1 d`):** script-app (`app-id`, `secret`, brugernavn, adgangskode) + live-kørsel.
- **Brygguiden (`BG3` `0/39`):** mangler OpenAI-billednøgle på `brygguiden.dk`.
- **Miljø (`S5`, `60,3 %`):** Simply subdomæne/certifikat, DNS-panel (`_dmarc`/DKIM), GitHub Pro, fire `DB_*`-secrets.
- **Cirla (`C7`, `98,3 %`):** slukket af ejeren 28/11 (må ikke tændes igen uden ejerens ønske).
- **KABINE (`97,5 %`):** på pause efter ejerens beslutning 2/12.

## Sådan genoptages

```bash
python3 projektstatus.py --check
python3 tools/gsd_manager.py --state review
php plugins/tests/smoke.php
```

- Næste planlagte opgave: eksekvér `.planning/phases/02-p40-p41-acceptkriterier/02-01-PLAN.md` (WordPress `7.2` E2E for `P41` Command Center keys-knap samt `P40`/`P45` OpenRouter-regression og `P43`/`P44`-verifikation) uden at røre live site før opgradering til `7.118.0`.
- Retter du et tal, retter du `projektstatus.json` og kører `python3 projektstatus.py --update` — skriv aldrig i hånden i `AUTO:`-blokke.
