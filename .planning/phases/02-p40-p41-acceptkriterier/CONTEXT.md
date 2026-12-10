# Phase 2: P41–P45 acceptkriterier og P40 live-evidens - Context

**Gathered:** 2026-12-10 (rebased mod `origin/main` `7.118.0`)
**Status:** Ready for planning

<domain>
## Phase Boundary

Fastlæg konkrete, målbare acceptkriterier og verifikationsplan for de ublokerede `review`-poster i pluginnets del af `tools/gsd_manager.py --state review` efter `7.118.0`:

- **P41 — knap direkte til Command Centers nøgler** (`0,075 af 0,1 d`, `verified: false`, rest: `0,025 d`, plugin `7.115.0`, **Næste** i `gsd_manager.py --state review`).
- **P45 — AI-nøgletesten følger den valgte udbyder (OpenRouter)** (`0,09 af 0,1 d`, `verified: false`, rest: `0,01 d`, plugin `7.118.0` — lukkede det `SGAP_KeyCheck`-kodegap der blev fundet på `7.115.1`).
- **P43 — trin-for-trin-guide på hvert nøglekort** (`0,255 af 0,3 d`, `verified: false`, rest: `0,045 d`, plugin `7.116.0`, `15` kort).
- **P44 — alle direkte kanaler, lokale social-kort, domæne-presets og kanalopsætning uden chat** (`0,35 af 0,4 d`, `verified: false`, rest: `0,05 d`, plugin `7.117.0`).

Lukket og uden for åbent arbejde (men bevaret som regression):
- **P40 — gratis AI-rotation via OpenRouter** (`0,2 af 0,2 d`, `verified: true` 10/12 2026 efter live-måling på `steamgears.eu` `7.115.0` mod `openrouter.ai`: `13` gratis modeller, `4` tomme svar i karantæne + `HTTP 200` `"Brass"` på `nvidia/nemotron-3-ultra-550b-a55b:free`, `cost: 0`), samt `P38`, `P39` og `P42`.
- **Relaunch `R0`–`R3` (Plan + Fase 0–2):** Allerede lukket live 10/12 (`37` WooCommerce-tabeller droppet, `0` `/go/`-links, `0` `Uncategorized`, `20/20` kladder `#2399–#2418` → `66,7 %`, `4 af 6 faser`); kun `relaunch/r4` (Fase 3) og `relaunch/r5` (Fase 4) udestår.
- **CC-blokerede (`P9.8` `0,05 d`, `P33` `0,01 d`):** Afventer kørende Command Center-poll.

</domain>

<decisions>
## Implementation Decisions

### D-01: Lagdelt verifikation (sandhedsgate mod for tidlig 100 %)
- **Agent-eksekverbar WordPress E2E (Lag A):** `P41` samt `P40`/`P45`-regressionen skal have deterministisk end-to-end-verifikation på et rigtigt WordPress `7.2` + SQLite + PHP `8.3.6` via `tools/wp_e2e_env.py` (samme mønster som `wp_key_stop_e2e.py`, `wp_meta_fit_e2e.py` og `wp_deploy_requests_e2e.py`), fordi `plugins/tests/cc-login.php` (`6` checks) og `plugins/tests/openrouter.php` (`23` checks inkl. P45) stadig kører mod stubbede WordPress-funktioner i `smoke.php`.
- **Ejer-/CC-afhængig live-verifikation (Lag B):** Hverken `P41`, `P43`, `P44` eller `P45` må sættes til `100 %` / `verified: true`, før de live ejer-/CC-kriterier er målt:
  - `P41`: live klik fra site (`>= 7.115.0`) til Command Center `7.98+` / `7.103.0` (`CC_PUBLIC_URL` sat).
  - `P43`/`P44`/`P45`: opgradering af live-sitet fra `7.115.0` til `7.118.0+` og faktisk kørsel/visning af Keys-siden, direkte kanaler/presets på de `4` sites samt OpenRouter-nøgletesten (`GET /key`).

### D-02: P41 — præcis afgrænsning for Command Center keys-knap (`Næste`, `0,075/0,1 d`)
- `SGAP_CC::KEYS_TARGET = 'forbindelser'` og `SGAP_CC::KEYS_PATH = '/?tab=moduler#forbindelser'` (`includes/command-center.php:35-36`) er låst til det faste anker i Command Center `7.98+`.
- WP E2E for P41 skal teste den fulde WordPress-halvdel over rigtig HTTP (`php -S` + admin-session cookie + nonce + `admin-post.php?action=sgap_cc_login`), inkl. både linket tilstand (`POST /sgap/v1/cc-link` → `303`-redirect med gyldig HMAC-SHA256-billet og `&to=forbindelser`), fallback-tilstand (ren `<a>`-knap med `/?tab=moduler#forbindelser`), samt afvisning af manipuleret `to=` og manglende admin-rettighed (`403`).
- Live-verifikation kræver bekræftelse af, at Command Center `7.98+` / `7.103.0` modtager billetten på `/cc-sso?t=...&to=forbindelser`, logger brugeren ind, åbner *Moduler → Forbindelser*, og afviser genbrug af `jti`.

### D-03: P40 (lukket) + P45 (`7.118.0`, `0,09/0,1 d`) — OpenRouter-regression & nøgletest
- `SGAP_OpenRouter` (`includes/openrouter-free.php`) er bevist live for tekstgeneration (`P40` `0,2/0,2 d`), og i `7.118.0` tilføjede `P45` `SGAP_OpenRouter::check()` (`GET /api/v1/key`), routing i `SGAP_KeyCheck::check_ai()` (`includes/keycheck.php:120-126`) og `openrouter_api_key` + `ai_text_provider` i `SGAP_KeyCheck::WATCH` (`keycheck.php:13-14`).
- WP E2E skal verificere alle fire tekstforbrugere i `SGAP_AI::chat_completions()`-stien (`SGAP_Generator`, `SGAP_Studio`, `SGAP_Chat`, `SGAP_Editor`), transient-cache/rotation/karantæne **samt** `P45` (`SGAP_KeyCheck::run()` mod lokal `/api/v1/key` for `200`, `401`/`403`, netværksfejl og `mwapi`-valg).
- **Resterende UI-nuance i `includes/keys.php:53-62`:** `SGAP_Keys::PROVIDERS['openrouter']` har endnu ikke et `'test'`-felt (hvor `'mwapi'` har `'test' => 'mwapi'` i `keys.php:51`), så testresultatet vises nederst i `#sgap-test-keys-out` (`keys.php:603`) og i admin-notice, ikke som inline *Last test*-pill inde på selve OpenRouter-kortet. Dokumenteres faktuelt under E2E.

### D-04: P43 (`7.116.0`) & P44 (`7.117.0`) — afventer live-opgradering til `7.118.0`
- `P43` (`0,255/0,3 d`): alle `15` kort i `SGAP_Keys::PROVIDERS` har `<details class="sgap-key-guide">` og `documentation()['steps']` (`plugins/tests/keys.php`); mangler kun live-visning af *Settings → Keys* på et site med `7.116.0+`.
- `P44` (`0,35/0,4 d`): `SGAP_Threads`, `SGAP_Twitter`, `SGAP_LinkedIn`, ægte `verify()` på `11` kanaler (`SGAP_Channel_Setup::CHANNELS`), `SGAP_Social_Card` GD-kort, `SGAP_Site::PRESETS` (`steamgears.eu`, `brygguiden.dk`, `warpstorm.online`, `photonsleep.com`) og `auto_indexnow` (`plugins/tests/channel-setup-all.php`); mangler live-kørsel på de `4` sites.

### the agent's Discretion
- Opdeling eller samling af lokale WP E2E-suiter (`tools/wp_cc_keys_e2e.py`, `tools/wp_openrouter_e2e.py`), så længe de bruger `tools/wp_e2e_env.py`, følger `--fresh --json` og aldrig rører live-sitet.

</decisions>

<specifics>
## Specific Ideas

- Genbrug samme HTTP-omdirigeringsmønster som `tools/wp_key_stop_e2e.py` (`pre_http_request` dirigerer kun værtsnavnet `openrouter.ai` / `api.mwapi.dev` til lokal `ThreadingHTTPServer`, så URL-sti, `Authorization`-header, `HTTP-Referer`, `X-Title` og JSON-krop testes uændret).
- For P41 skal E2E efterligne en rigtig browser-POST mod `wp-admin/admin-post.php` med WordPress login-cookie og udtrukket `_wpnonce` fra `admin.php?page=steamgears-autopilot` HTML (ikke kun direkte funktionskald på `SGAP_CC::login_target()`), så `SGAP_Admin::cc_card()` + form-markup + redirect-header (`303`) verificeres samlet.

</specifics>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### GSD- og statuskontrakter
- `AGENTS.md` — Regler for procenter, `projektstatus.json`, commit-format og `php -l`
- `projektstatus.json` (`plugin` → `p40`, `p41`, `p43`, `p44`, `p45`; `relaunch` → `r4`–`r5`) — Autoritativ status og estimater
- `tools/gsd_manager.py` — Read-only arbejdskø der udpeger `plugin/p41` (`Næste`), `p43`, `p44`, `p45`, `relaunch/r4` og `r5`

### P41 — Command Center keys-knap (`Næste`)
- `plugins/steamgears-autopilot/ROADMAP.md` (`P41`, `7.115.0`) & `CHANGELOG.md` (`7.115.0`) — Krav og brugerønske
- `plugins/steamgears-autopilot/includes/command-center.php` — `SGAP_CC` (`KEYS_TARGET`, `KEYS_PATH`, `rest_link()`, `ticket()`, `login_url()`, `login_target()`, `login()`, `dashboard_button()`)
- `plugins/steamgears-autopilot/includes/core.php` (`cc_card()`, linje `2027–2046`) — Dashboard-rendering af CC-kortet
- `plugins/tests/cc-login.php` — De eksisterende `6` stub-smoke-checks for `7.115.0`

### P40 (lukket) & P45 (`7.118.0`) — OpenRouter-rotation & nøgletest
- `plugins/steamgears-autopilot/includes/openrouter-free.php` — `SGAP_OpenRouter` (`URL`, `FALLBACK`, `CATALOG`, `COOLDOWN`, `NEXT`, `check()`, `free_models()`, `pick()`, `chat()`)
- `plugins/steamgears-autopilot/includes/generator.php` — `SGAP_AI::provider()`, `model()`, `api_key()`, `chat_completions()`, `SGAP_Generator::key_stop_message()`
- `plugins/steamgears-autopilot/includes/keycheck.php` & `includes/keys.php` — `SGAP_KeyCheck::WATCH`, `check_ai()`, `SGAP_Keys::PROVIDERS` (`15` kort), `GUIDES`, `CACHE_MAP`
- `plugins/tests/openrouter.php` — `23` stub-smoke-checks (`17` P40 + `6` P45)
- `docs/library/relaunch-fase1-2-og-p40-live-2026-12-10.md` — Live-verifikation af `P40` og Relaunch Fase 1–2

### P43 & P44 (`7.116.0`–`7.117.0`)
- `plugins/steamgears-autopilot/includes/channel-setup.php`, `includes/social-card.php`, `includes/site.php`, `includes/direct.php` — `11` verificerbare kanaler, GD-kort og `4` site-presets
- `plugins/tests/keys.php` & `plugins/tests/channel-setup-all.php` — Smoke-dækning for `P43` og `P44`

### E2E-reference
- `tools/wp_e2e_env.py`, `tools/wp_key_stop_e2e.py`, `tools/wp_deploy_requests_e2e.py` — Reference for WordPress `7.2` + SQLite + PHP `8.3.6` E2E-verifikation
- `docs/library/noeglestop-og-seo-meta-e2e-2026-12-10.md` — Seneste WP E2E-rapport

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `tools/wp_e2e_env.py`: Bygger engangs-WordPress `7.2` + `sqlite-database-integration` + release-zip (`tools/release.py --build-zip`) med `php -S` og `plugins/tests/router.php`.
- `SGAP_AI::bearer()`: Renser nøglen i `SGAP_OpenRouter::api_key()`, så linjeskift/whitespace ikke dropper `Authorization`-headeren.
- `SGAP_CC::ticket()` + `POST /sgap/v1/cc-link`: Fælles HMAC-SHA256-billet (60 s TTL, 128-bit `jti`), allerede interop-testet i P10 (`7.76.0`).

### Established Patterns
- Alle tekst-AI-veje (`SGAP_Generator`, `SGAP_Studio`, `SGAP_Chat`, `SGAP_Editor`) passerer gennem `SGAP_AI::chat_completions()`.
- Alle `19` nøgle-hemmeligheder ligger ikke-autoloaded i `wp_options` via `SGAP_Settings::SECRET_KEYS` og vises aldrig i HTML.
- Release-artefakter bygges via `tools/release.py --build-zip`; ingen zip må efterlades i `plugins/`.

</code_context>

<deferred>
## Deferred Ideas

- Tilføjelse af `'test' => 'ai'` på `SGAP_Keys::PROVIDERS['openrouter']` for inline-pill på selve kortet (ud over bundlinjen i `keys.php:603` og admin-notice).
- `Relaunch R4` & `R5` (`steamgears.eu` monetisering og Pinterest) — afventer ejerens Awin/Amazon-konti og Pinterest `boards:read`.
- `P9.8` (`0,05 d`) og `P33` (`0,01 d`) — afventer kørende Command Center-poll.

</deferred>

---

*Phase: 02-p40-p41-acceptkriterier*
*Context gathered: 2026-12-10 (rebased mod 7.118.0)*
