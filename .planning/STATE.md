---
gsd_state_version: '1.0'
milestone: null
milestone_name: Relaunch & drift (steamgears.eu)
current_phase: '3'
current_phase_name: Plugin live-verifikation og Command Center-bro
current_plan: '03-01'
status: planned
last_updated: '2026-12-10T15:55:00Z'
last_activity: 2026-12-10 — Autopilot 7.119.0 (P46 admin-oprydning Fase A–F færdigkodet, 99,4 %, 49,56 af 49,85 d; P47 CC REST-bro med i pakken)
progress:
  total_phases: 7
  completed_phases: 2
  total_plans: 3
  completed_plans: 2
  percent: 67
---

# STATE

_Sidst opdateret: 2026-12-10, afstemt mod `projektstatus.json` (`99,4 %`, `49,56 af 49,85 d` efter `P46` Fase A–F `8ff943c`), plugin-kilden (`7.119.0`), lokal WP `7.2` E2E (`P41`, `P45`/`P40`, `7.118.2` forside-Rank Math-bro, `P47` CC REST-bro) og live-måling på `steamgears.eu` (WordPress `7.2`, PHP `8.5.13`, live plugin `7.115.0`)._

## Project Reference

See: .planning/PROJECT.md (updated 2026-12-10)

**Core value:** Målt sandhed og sikker automatisering (`projektstatus.py`, `fejlscan.py`, GitHub Releases, `draft-first`).
**Current focus:** Phase 3 (`03-01-PLAN.md`) — ejerens live-opgradering af `steamgears.eu` (`7.115.0` → `7.119.0`) og Command Center (`7.103.0` → `7.116.0+`) samt live-verifikation af `P41` (`0,025 d`), `P43` (`0,045 d`), `P44` (`0,05 d`), `P45` (`0,01 d`), `P46` (`0,10 d`), `P9.8` (`0,05 d`), `P33` (`0,01 d`) og `P47` CC REST-bro (`0,29 d` i alt).

## Current Position

Phase: 3 of 7 (Plugin live-verifikation og Command Center-bro)
Plan: 1 planned (`03-01-PLAN.md`)
Status: Ready for Phase 3 execution (live-checkpoint afventer ejer)
Last activity: 2026-12-10 — Autopilot 7.119.0 (P46 admin-oprydning Fase A–F + P47 CC REST-bro)

Progress: [███████░░░] 67% (2/3 planer afsluttet; Phase 3 planlagt)

## Status lige nu (beregnet, ikke skrevet i hånden)

Kilde: `projektstatus.json` (opdateret 2026-12-10). Summer beregnet fra `done`/`total` med `projektstatus.py`.

| Projekt | % | Grundlag |
| --- | --- | --- |
| Forum + Reddit (P5) | 96,7 % | 2,9 af 3 d |
| Site-optimering | 100 % | 20,95 af 20,95 d (verified) — historik, butiksdelen er fjernet |
| Miljø, server og sandbox (S5) | 60,3 % | 1,9 af 3,15 d |
| Steamgears Autopilot | 99,4 % | 49,56 af 49,85 d (live `7.115.0`, repo `7.119.0`, inkl. `P46` `1,4/1,5 d` og `P47` CC REST-bro) |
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

- **7.119.0 (P46 Fase A–F admin-oprydning færdigkodet, `8ff943c`):** Butiksrester slettet, `status.css` + minimal menu (*Status* + *Settings*, skjult `sgap-system`) færdigbygget og pakket som `7.119.0` (`1,4/1,5 d`; sidste `0,10 d` afventer live-verifikation; plugin **99,4 %**, `49,56 af 49,85 d`).
- **7.118.3 (P47 Command Center REST-bro):** Ny `SGAP_Operations` (`includes/operations.php`, `GET /operations/{op_id}`, ringbuffer på 100 poster, 7 dages TTL, `autoload = false`), ny WooCommerce-fri `SGAP_Niche_Deploy` (`includes/niche-deploy.php`, `POST /niche` dry-run/apply/replay, `POST /niche/rollback`, `GET /niche/runs`, `draft`-tillidssider), `POST /unpair` + `SGAP_CC_Pair::unpair()` (`includes/cc-pair.php`, HTTPS-krav, bevarer øvrige app passwords), `manage-plugin` `slug`/`op_id`-alias + idempotent aktivering (`includes/admin-tools.php`), samt topniveau `site_url` + `request_id` i `SGAP_REST::snapshot()` (`includes/core.php`). Verificeret lokalt: `smoke.php` **1 884 PASS / 0 FAIL** (inkl. 30 nye checks i `plugins/tests/cc-bridge-contract.php`), `fejlscan.py`, `patch_notes.py --check`.
- **7.118.2 (Hærdet `SGAP_MCP_Tools` forside-Rank Math-bro + planer):** `SGAP_MCP_Tools::site_info()` og `blog_home_settings()` normaliserer tom/unset `show_on_front` til `'posts'`; `blog_home_settings()` og `update_blog_home_meta()` håndterer friske Rank Math-sites hvor `rank-math-options-titles` er `false` eller mangler `homepage_title`/`homepage_description` (inkl. `null`). Verificeret lokalt: `tools/wp_blog_home_meta_e2e.py --fresh` **17/17 PASS**, `tools/wp_cc_keys_e2e.py --fresh` **17/17 PASS**, `tools/wp_openrouter_e2e.py --fresh` **26/26 PASS**.
- **7.118.1 (Option 4 — inline `Last test ✓ / ✗`-pill på OpenRouter-kortet):** `SGAP_Keys::PROVIDERS['openrouter']['test'] = 'openrouter'`, `SGAP_KeyCheck::run()` gemmer `'openrouter'`, `SGAP_KeyCheck::notices()` melder OpenRouter når `mwapi` er valgt, og `SGAP_Keys::card()` ignorerer `ok === null`.
- **Phase 2 WP `7.2` E2E (`P41` + `P45`/`P40`):** `tools/wp_cc_keys_e2e.py` (**17/17 PASS**) og `tools/wp_openrouter_e2e.py` (**24/24 → 26/26 PASS**). Rapport + PDF: `docs/library/p41-p45-wp-e2e-2026-12-10.md`.
- **P40 + Relaunch Fase 0, 1 & 2 (live på `steamgears.eu`):** `37` WC-tabeller droppet, `0` `/go/`-links, `0` `Uncategorized`, `20/20` kladder `#2399–#2418` live, OpenRouter `:free` rotation verificeret mod `openrouter.ai/api/v1` (`P40` lukket `0,2/0,2 d`, `verified: true`).

## Blokeringer (afventer ejeren / eksterne konti)

- **Relaunch Fase 3–4 (`r4`, `r5`):** Awin- og Amazon Associates-konti, Search Console/GA4-tilkobling, Pinterest `boards:read`-scope + billednøgle (samt `noindex`-valg for `#2261`, `#2259` og 5 `Short Stories`).
- **Plugin (`0,29 d` tilbage af `49,85 d`):**
  - `review`: `P41` (`0,075/0,1 d`, rest `0,025 d`, live-klik mod CC `7.116+`), `P43` (`0,255/0,3 d`, rest `0,045 d`), `P44` (`0,35/0,4 d`, rest `0,05 d`), `P45` (`0,09/0,1 d`, rest `0,01 d`), `P46` (`1,4/1,5 d`, rest `0,10 d` live-verifikation af `7.119.0`).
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

- Næste planlagte opgave: **Phase 3 (`.planning/phases/03-plugin-live-og-cc-bro/03-01-PLAN.md` — live-checkpoint afventer ejer)** — opgradér `steamgears.eu` fra `7.115.0` til `7.119.0` (og Command Center `7.103.0` → `7.116.0+`), og luk `P41`, `P43`, `P44`, `P45`, `P46`, `P9.8` og `P33` (`0,29 d`).
- Retter du et tal, retter du `projektstatus.json` og kører `python3 projektstatus.py --update` — skriv aldrig i hånden i `AUTO:`-blokke.
