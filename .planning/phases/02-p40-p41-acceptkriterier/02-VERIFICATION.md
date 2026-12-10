---
phase: 02-p40-p41-acceptkriterier
verified: 2026-12-10T11:30:00Z
status: human_needed
score: "3/3 automatiserede WP 7.2 E2E-opgaver verificeret (Lag A); live-verifikation afventer ejer (Lag B / Task 4)"
truths:
  - truth: "P41 dashboard keys-knap, HMAC-SHA256-ticket, REST cc-link og sikkerhedsgates fungerer end-to-end i WordPress 7.2 + SQLite med plugin 7.118.0"
    status: verified
    evidence: "tools/wp_cc_keys_e2e.py --fresh bestået 17/17 PASS to gange i træk (exit 0, 0 fejl)"
  - truth: "P45 OpenRouter /api/v1/key-test, WATCH-flag, mwapi-skift, Keys-UI samt P40-regression over alle 4 forbrugere fungerer end-to-end i WordPress 7.2 + SQLite med plugin 7.118.0"
    status: verified
    evidence: "tools/wp_openrouter_e2e.py --fresh bestået 24/24 PASS to gange i træk (exit 0, 0 fejl)"
  - truth: "Lag A (WP E2E) og Lag B (live tjekliste) samt kodefund er dokumenteret i research-biblioteket med PDF og indekseret i docs/library/README.md"
    status: verified
    evidence: "docs/library/p41-p45-wp-e2e-2026-12-10.md + reports/p41-p45-wp-e2e-2026-12-10.pdf (3 sider, 0 advarsler, 0 stray *) registreret i docs/library/README.md"
artifacts:
  - path: "tools/wp_cc_keys_e2e.py"
    status: verified
    details: "17/17 PASS x2 (--fresh)"
  - path: "tools/wp_openrouter_e2e.py"
    status: verified
    details: "24/24 PASS x2 (--fresh)"
  - path: "docs/library/p41-p45-wp-e2e-2026-12-10.md"
    status: verified
    details: "Lag A/Lag B rapport inkl. Settings -> Keys og dashboard_button-fund"
  - path: "reports/p41-p45-wp-e2e-2026-12-10.pdf"
    status: verified
    details: "54 KB, 3 sider, DejaVu, visuelt kontrolleret via pypdfium2"
  - path: "docs/library/README.md"
    status: verified
    details: "Indekserer både .md og .pdf øverst i Igangværende arbejde"
key_links:
  - from: "tools/wp_cc_keys_e2e.py"
    to: "plugins/steamgears-autopilot/includes/command-center.php"
    status: verified
    details: "Tester SGAP_CC::rest_link, dashboard_button, login_url, login og HMAC-ticket"
  - from: "tools/wp_openrouter_e2e.py"
    to: "plugins/steamgears-autopilot/includes/openrouter-free.php"
    status: verified
    details: "Tester SGAP_OpenRouter::check, free_models, pick/cooldown, SGAP_KeyCheck, SGAP_Keys og alle 4 AI-forbrugere"
  - from: "docs/library/README.md"
    to: "reports/p41-p45-wp-e2e-2026-12-10.pdf"
    status: verified
    details: "Begge links findes og passerer fejlscan"
human_verification:
  - id: "task-4-live-upgrade"
    description: "Opgradér live steamgears.eu fra 7.115.0 til 7.118.0+"
    blocking: "Lag B / Phase 3 (verified: true i projektstatus.json)"
  - id: "task-4-p41-live"
    description: "Klik Command Center keys på live Dashboard, bekræft landing på /?tab=moduler#forbindelser samt jti replay-afvisning"
    blocking: "P41 sidste 0,025 d"
  - id: "task-4-p43-p44-live"
    description: "Verificér P43 (15 kanalkort) og P44 (4 sites verify(), GD-kort og presets) live på 7.118.0+"
    blocking: "P43 (0,045 d) og P44 (0,05 d)"
  - id: "task-4-p45-live"
    description: "Kør Test connections i Settings -> Keys live med OpenRouter på 7.118.0+"
    blocking: "P45 sidste 0,01 d"
---

# Phase 2 Verification — P41 & P45 WP 7.2 E2E (plus P40-regression)

**Verifikationsstatus:** `human_needed` — alle automatiserede WP `7.2` E2E-opgaver og dokumentationskrav (Lag A / Tasks 1–3) er bestået og verificeret; live-verifikation på `steamgears.eu` og i Command Center (Lag B / Task 4) kræver ejerens handling i Phase 3.

## 1. Målt evidens (Lag A)

1. **`P41` Command Center keys-knap ([`tools/wp_cc_keys_e2e.py`](../../../tools/wp_cc_keys_e2e.py)):**
   - Kørt to gange med `--fresh` mod lokal WordPress `7.2` + SQLite + PHP `8.3.6` + `steamgears-autopilot` `7.118.0`: **17/17 PASS** i begge kørsler (`exit 0`, `0` fejl).
   - Alle 6 scenarier verificeret over rigtig HTTP (`php -S`), `/wp-login.php`-cookies, Basic Auth REST og `NoRedirect` (`303`-Location + Python HMAC-SHA256-verifikation + replay-adskillelse via unik `jti`).
2. **`P45` & `P40`-regression ([`tools/wp_openrouter_e2e.py`](../../../tools/wp_openrouter_e2e.py)):**
   - Kørt to gange med `--fresh` mod lokal WordPress `7.2` + SQLite + `ThreadingHTTPServer`: **24/24 PASS** i begge kørsler (`exit 0`, `0` fejl).
   - Dækker `/api/v1/key` (`200`/`401`/`403`/timeout), `SGAP_KeyCheck::WATCH`, `mwapi`-skift (`2` `GET`-kald i `run()`), *Settings -> Keys* HTML (`#sgap-test-keys-out` vs. manglende `'test'`-pille), `/api/v1/models` `43200` s cache, 3-model rotation og `autoload='off'`, `600` s karantæne + `MAX_TRIES=4` + flush via `SGAP_Keys::CACHE_MAP`, alle 4 AI-forbrugere (`Generator`, `Studio`, `Chat` inkl. `tool_calls`, `Editor`) samt `mwapi` chat-fallback.
3. **Dokumentation, PDF og indeks:**
   - [`docs/library/p41-p45-wp-e2e-2026-12-10.md`](../../../docs/library/p41-p45-wp-e2e-2026-12-10.md) og [`reports/p41-p45-wp-e2e-2026-12-10.pdf`](../../../reports/p41-p45-wp-e2e-2026-12-10.pdf) (3 sider, `0` advarsler, `0` stray `*`, visuelt kontrolleret med `pypdfium2`) er oprettet og registreret i [`docs/library/README.md`](../../../docs/library/README.md).
   - `projektstatus.json` og `docs/projektstatus.md` er urørte (`M2` fortsat `99,6 %`, `48,16 af 48,35 d`).

## 2. Åbne live-punkter (Lag B — overført til Phase 3)

Ejerens tjekliste står samlet i afsnit 3 af [`docs/library/p41-p45-wp-e2e-2026-12-10.md`](../../../docs/library/p41-p45-wp-e2e-2026-12-10.md):
- Opgradering af `steamgears.eu` fra `7.115.0` til `7.118.0+`.
- Live-verifikation af `P41` (`0,025 d`), `P43` (`0,045 d`), `P44` (`0,05 d`) og `P45` (`0,01 d`) før `verified: true` sættes i `projektstatus.json`.
