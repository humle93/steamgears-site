---
phase: 02-p40-p41-acceptkriterier
plan: 02-01
subsystem: wp-e2e-testing
tags: [wordpress-7.2, sqlite, php-8.3.6, p41, p45, p40, cc-sso, openrouter, e2e]
completed: 2026-12-10
status: complete
provides:
  - tools/wp_cc_keys_e2e.py
  - tools/wp_openrouter_e2e.py
  - docs/library/p41-p45-wp-e2e-2026-12-10.md
  - reports/p41-p45-wp-e2e-2026-12-10.pdf
affects:
  - .planning/phases/02-p40-p41-acceptkriterier/02-VERIFICATION.md
  - .planning/ROADMAP.md
  - .planning/STATE.md
  - docs/library/README.md
metrics:
  wp_cc_keys_e2e: "17/17 PASS x2 (--fresh)"
  wp_openrouter_e2e: "24/24 PASS x2 (--fresh)"
  pdf_pages: 3
  live_mutations: 0
---

# Phase 2 Plan 02-01 Summary — WP 7.2 E2E for P41 & P45 (+ P40-regression)

**Udført:** Tasks 1–3 af [`.planning/phases/02-p40-p41-acceptkriterier/02-01-PLAN.md`](02-01-PLAN.md) i lokal WordPress `7.2` + SQLite (`sqlite-database-integration`) + PHP `8.3.6` + `steamgears-autopilot` `7.118.0`.  
**Afgrænsning:** Zero live mutations på `steamgears.eu` (live site kører fortsat `7.115.0`) og [`projektstatus.json`](../../../projektstatus.json) er ikke ændret (`M2` fortsat `99,6 %` / `48,16 af 48,35 d`). Task 4 (live-verifikation af Lag B) overføres som ejerens checkpoint ind i Phase 3.

---

## Leverancer og målte resultater

| Opgave | Leverance | Målt resultat |
| --- | --- | --- |
| Task 1 (`P41`) | [`tools/wp_cc_keys_e2e.py`](../../../tools/wp_cc_keys_e2e.py) | `17/17 PASS` i 2 på hinanden følgende `--fresh`-kørsler (`exit 0`, `0` fejl) |
| Task 2 (`P45`/`P40`) | [`tools/wp_openrouter_e2e.py`](../../../tools/wp_openrouter_e2e.py) | `24/24 PASS` i 2 på hinanden følgende `--fresh`-kørsler (`exit 0`, `0` fejl) |
| Task 3 (Docs/PDF) | [`docs/library/p41-p45-wp-e2e-2026-12-10.md`](../../../docs/library/p41-p45-wp-e2e-2026-12-10.md) & [`reports/p41-p45-wp-e2e-2026-12-10.pdf`](../../../reports/p41-p45-wp-e2e-2026-12-10.pdf) | 54 KB, 3 sider, font DejaVu, `0` advarsler, `0` stray `*`, registreret i [`docs/library/README.md`](../../../docs/library/README.md) |

### Task 1 (`P41` — Command Center keys-knap)
- Kørt mod lokal `php -S` med rigtige cookies fra `/wp-login.php` (4 cookies pr. bruger), Basic Auth mod REST og `NoRedirect` på `303`.
- Verificerede alle 6 planlagte scenarier: `1_fallback_without_link` (almindelige links til `/?tab=moduler#forbindelser`, `0` `cc-sso`/`sgap_cc_login`), `2_register_link_rest` (`POST /?rest_route=/sgap/v1/cc-link`, `autoload='off'`, `snapshot.status.command_center.sso=true`, ingen secret-læk), `3_dashboard_form_markup` (præcis `1` `admin-post.php`-formular, primær `Log ind i Command Center`, sekundær `name="to" value="forbindelser"`, `0` læk), `4_post_303_hmac_ticket` (HTTP `303` + Python `hmac.new(..., sha256)` verifikation af `v=1`, lowercase `email`, `login`, `site`, `ttl=60` og 2 særskilte `jti`-værdier), `5_security_gates` (`to=https://evil.example/` og `to=cockpit` uden `&to=`, subscriber HTTP `403` på admin-ruten + HTTP `200` på `/wp-admin/` uden SSO-knap + HTTP `403` på `POST` + ugyldig nonce `403`) samt `6_reset_link_fallback` (`{"secret": ""}` sletter `sgap_cc_link`, `POST` -> `409`, dashboard tilbage til fallback).

### Task 2 (`P45` & `P40`-regression — OpenRouter)
- Kørt mod lokal Python `ThreadingHTTPServer` via `pre_http_request`-omdirigering (ingen udgående netværkskald og kun harmløse pladsholdere).
- Verificerede alle 6 scenarier på tværs af 16 PHP-faser og 6 HTTP `Stand_In`-tjek: `p45_key_200` + `WATCH` + *Settings -> Keys* HTML, `p45_key_401` / `p45_key_403` / `p45_key_timeout`, `p45_switch_mwapi`, `p40_catalog` (`43200` s transient + cache-hit), `p40_rotation` (3-model rotation, headers, `autoload='off'`), `p40_quarantine` (`429`/`400`/tom `200` -> `600` s `sgap_openrouter_cooldown`, `MAX_TRIES=4` ved 6 `503`-modeller, `429 sgap_ai_busy` ved `0` HTTP-kald, flush via `SGAP_Keys::CACHE_MAP`), `p40_all_consumers` (`SGAP_Generator::cron()`, `SGAP_Studio::write()`, `SGAP_Chat::reply()` inkl. `tool_calls`, `SGAP_Editor::review()`) og `p40_mwapi_preserved`.

## Konkrete fund under kørslen
1. **`Settings -> Keys` UI (`P45`):** `#sgap-test-keys-out` ([`includes/keys.php:603`](../../../plugins/steamgears-autopilot/includes/keys.php#L603)) viser `SGAP_OpenRouter::check()`-resultatet, men `SGAP_Keys::PROVIDERS['openrouter']` ([`includes/keys.php:53-62`](../../../plugins/steamgears-autopilot/includes/keys.php#L53-L62)) mangler `'test'`, så OpenRouter-kortet rendrer `0` inline `Last test`-piller (`sgap-key-test`) i modsætning til MWAPI ([`includes/keys.php:51`](../../../plugins/steamgears-autopilot/includes/keys.php#L51)).
2. **`SGAP_CC::dashboard_button()` (`P41`):** Direkte kald uden `manage_options` falder tilbage til `command_center_url`-linket (`sso_in_btn=false`), mens WordPress blokerer dashboard-ruten `/wp-admin/admin.php?page=steamgears-autopilot` med HTTP `403`.
3. **`SGAP_KeyCheck::run()` (`P45`):** Ved `ai_text_provider='mwapi'` sendes `2` `GET`-kald til `https://api.mwapi.dev/v1/models` (`check_ai()` + `'mwapi'`-slot i [`includes/keycheck.php:61-62`](../../../plugins/steamgears-autopilot/includes/keycheck.php#L61-L62)).

## Næste skridt (Phase 3 / Task 4 checkpoint)
- Ejerens live-opgradering på `steamgears.eu` fra `7.115.0` til `7.118.0+` og live-gennemgang af `P41`, `P43`, `P44` og `P45` efter tjeklisten i [`docs/library/p41-p45-wp-e2e-2026-12-10.md`](../../../docs/library/p41-p45-wp-e2e-2026-12-10.md).
