---
gsd_state_version: '1.0'
milestone: null
milestone_name: Relaunch & drift (steamgears.eu)
current_phase: '3'
current_phase_name: Plugin live-verifikation og Command Center-bro
current_plan: '0'
status: ready
last_updated: '2026-12-10T12:15:00Z'
last_activity: 2026-12-10 — Autopilot 7.118.1 (Option 4 inline Last test-pill på OpenRouter-kortet; smoke 1 828 PASS, wp_openrouter_e2e 26/26 PASS, wp_cc_keys_e2e 17/17 PASS)
progress:
  total_phases: 7
  completed_phases: 2
  total_plans: 2
  completed_plans: 2
  percent: 100
---

# STATE

_Sidst opdateret: 2026-12-10, afstemt mod `projektstatus.json`, plugin-kilden (`7.118.1`), lokal WP `7.2` E2E (`P41` + `P45`/`P40`) og live-måling på `steamgears.eu` (WordPress `7.2`, PHP `8.5.13`, live plugin `7.115.0`)._

## Project Reference

See: .planning/PROJECT.md (updated 2026-12-10)

**Core value:** Målt sandhed og sikker automatisering (`projektstatus.py`, `fejlscan.py`, GitHub Releases, `draft-first`).
**Current focus:** Phase 3 — ejerens live-opgradering af `steamgears.eu` (`7.115.0` → `7.118.1+`) og live-verifikation af `P41` (`0,025 d`), `P43` (`0,045 d`), `P44` (`0,05 d`), `P45` (`0,01 d`), `P9.8` (`0,05 d`) og `P33` (`0,01 d`); Phase 2 WP `7.2` E2E er afsluttet (`17/17` + `26/26` PASS).

## Current Position

Phase: 3 of 7 (Plugin live-verifikation og Command Center-bro)
Plan: 0 of 0 in current phase
Status: Ready for Phase 3 (live-checkpoint afventer ejer)
Last activity: 2026-12-10 — Autopilot 7.118.1 (inline Last test-pill på OpenRouter-kortet; smoke 1 828 PASS, wp_openrouter_e2e 26/26 PASS, wp_cc_keys_e2e 17/17 PASS)

Progress: [██████████] 100% (2/2 planer i Phase 1–2 afsluttet)

## Status lige nu (beregnet, ikke skrevet i hånden)

Kilde: `projektstatus.json` (opdateret 2026-12-10). Summer beregnet fra `done`/`total` med `projektstatus.py`.

| Projekt | % | Grundlag |
| --- | --- | --- |
| Forum + Reddit (P5) | 96,7 % | 2,9 af 3 d |
| Site-optimering | 100 % | 20,95 af 20,95 d (verified) — historik, butiksdelen er fjernet |
| Miljø, server og sandbox (S5) | 60,3 % | 1,9 af 3,15 d |
| Steamgears Autopilot | 99,6 % | 48,16 af 48,35 d (live `7.115.0`, repo `7.118.1`) |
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

- **7.118.1 (Option 4 — inline `Last test ✓ / ✗`-pill på OpenRouter-kortet):** `SGAP_Keys::PROVIDERS['openrouter']['test'] = 'openrouter'`, `SGAP_KeyCheck::run()` gemmer `'openrouter'` (genbruger `$ai` når `SGAP_AI::provider() === 'openrouter'`, så `GET /api/v1/key` kun kaldes én gang), `SGAP_KeyCheck::notices()` melder OpenRouter når `mwapi` er valgt, og `SGAP_Keys::card()` ignorerer `ok === null` så tomme kort ikke viser en falsk rød `Last test ✗`. Verificeret lokalt: `smoke.php` **1 828 PASS / 0 FAIL**, `tools/wp_openrouter_e2e.py --fresh` **26/26 PASS** (WP `7.2`), `tools/wp_cc_keys_e2e.py --fresh` **17/17 PASS**. `projektstatus.json` urørt (`99,6 %`).
- **Phase 2 WP `7.2` E2E (`P41` + `P45`/`P40`, lokal `7.118.0`):** `tools/wp_cc_keys_e2e.py` (**17/17 PASS** ×2, `--fresh`) og `tools/wp_openrouter_e2e.py` (**24/24 PASS** ×2, `--fresh`) verificerede alle scenarier end-to-end i lokal WP `7.2` + SQLite + PHP `8.3.6` (inkl. `Settings -> Keys` inline-pille-fund og `dashboard_button()`-fallback). Live-opgradering til `7.118.1+` + ejerens tjekliste afventer Phase 3; `projektstatus.json` urørt (`99,6 %`). Rapport + PDF: `docs/library/p41-p45-wp-e2e-2026-12-10.md` (`reports/p41-p45-wp-e2e-2026-12-10.pdf`).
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

- Næste planlagte opgave: **Phase 3 (live-checkpoint afventer ejer)** — opgradér `steamgears.eu` fra `7.115.0` til `7.118.1+`, og følg live-tjeklisten i [`docs/library/p41-p45-wp-e2e-2026-12-10.md`](../docs/library/p41-p45-wp-e2e-2026-12-10.md) for `P41` (`0,025 d`), `P43` (`0,045 d`), `P44` (`0,05 d`) og `P45` (`0,01 d`).
- Retter du et tal, retter du `projektstatus.json` og kører `python3 projektstatus.py --update` — skriv aldrig i hånden i `AUTO:`-blokke.
