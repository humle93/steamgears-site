---
last_mapped_commit: a601eb0049c1ed14cc5a8f5a8b301c5732903745
last_mapped_at: 2026-12-11
---
# Architecture

**Analysedato:** 2026-12-11

_Konceptuel arkitektur for `steamgears-site` og WordPress-pluginnet `Steamgears Autopilot` `7.119.0`._

## Overordnet mønster

**To-adskilt drifts- og kildebase-arkitektur:**
Repoet er **ikke** produktionsserverens WordPress-rod, men et samlet **dokumentations-, kontrol- og plugin-kilderepo**. Produktionssitet (`steamgears.eu`) ligger hos Simply.com og ændres udelukkende over MCP eller WordPress-admin; pluginnet leveres via deterministisk zip og SHA-256 på GitHub Releases (`SGAP_Updater::release()`).

**Tre lag i repoet:**
1. **Sandheds- og styringslag (`projektstatus.json`, `projektstatus.py`, `tools/`, `.planning/`):** Beregner og håndhæver fremgang, drift-kontrol, commit-format, fejlscan og release-gates.
2. **Applikationslag (`plugins/steamgears-autopilot/` + `wordpress/mu-plugins/`):** Klassisk OOP-struktureret WordPress-plugin (`64` includes + `modules/cirla/`) med eksplicit bootstrap i `steamgears-autopilot.php`.
3. **Videns- og relaunch-lag (`docs/`, `docs/library/`, `reports/`):** Daterede audits, E2E-målinger, PDF-eksporter og relaunch-artikler (`docs/relaunch-artikler/`).

## Lag i WordPress-pluginnet (`Steamgears Autopilot`)

**Bootstrap og livscyklus (`steamgears-autopilot.php`, `uninstall.php`, `includes/core.php`):**
- Formål: Sikre enkelt-instans-guard (`defined('SGAP_VERSION')`), indlæse alle `64` filer under `includes/` og kun indlæse `modules/cirla/` når `sgap_cirla_enabled === 'yes'`.
- Initialiserer statiske klasser via `::init()`, registrerer `10` databasetabeller (`SGAP_Install::TABLES`) plus cron-hooks (`SGAP_Install::GENERATE_CRON`, `SGAP_Rescue::CRON`, `SGAP_Auto::NEW_CONTENT_CRON` m.fl.) og `SGAP_Site::PRESETS`/`apply_preset()` for de `4` søstersites.

**AI-routing og generationslag (`includes/generator.php`, `includes/openrouter-free.php`, `includes/mwapi.php`, `includes/studio.php`, `includes/editor.php`, `includes/chat.php`, `includes/campaign-agent.php`, `includes/coach.php`):**
- Formål: Én fælles request-vej `SGAP_AI::chat_completions()` til alt AI-tekst (sociale opslag, Content Studio-artikler, SEO-optimering, AI Chat med tool-loop op til `MAX_ROUNDS = 500`, samt AI-redaktør).
- Afhænger af: `SGAP_Settings` + `SGAP_OpenRouter` (verificeret live 10/12 på `steamgears.eu`) eller `SGAP_MWAPI`.
- Sikkerhedsværn:
  - `P31`/`P38`: `SGAP_Generator::stop_reason()` stopper daglig kørsel og dashboard-AJAX ved første kreditafvisning eller nøglefejl (`401`/`403`) uden at brænde nedkøling på ventende sider.
  - `P42`: `SGAP_Auto::promote_new()` stopper tilsvarende ved `401`/`403`/kreditfejl, beholder resterende ID'er i `sgap_new_content` og planlægger nyt forsøg `+6` timer frem.
  - `P39`: `SGAP_Meta_Audit::fit()`/`fit_meta()` tilpasser alle AI-skrevne SEO-metaer før `SGAP_Studio::set_seo_meta()` gemmer (`<= 60` tegn titel, `70–155` tegn beskrivelse).
  - Draft-first: `SGAP_Campaign_Agent` og `SGAP_Cirla` gemmer kun `pending` kladder og må aldrig kalde `SGAP_Queue::from_draft()`.

**Kø-, kvalitets-, kort- og publiceringslag (`includes/core.php`, `includes/quality.php`, `includes/preflight.php`, `includes/blackout.php`, `includes/duplicate.php`, `includes/direct.php`, `includes/social-card.php`, `includes/publer.php`, `includes/rss.php` + kanaler):**
- Formål: Godkendte kladder flyttes til `sgap_queue`, valideres af `SGAP_Quality`, respekterer `SGAP_Blackout` og `SGAP_Duplicate`, afstemmes pr. kanalformat (`SGAP_Preflight`, `SGAP_IGImage`, `SGAP_Social_Card` GD-kort fallback) og frigives direkte via `SGAP_Direct` (`9` kanaler: `facebook`, `instagram`, `pinterest`, `threads`, `twitter`, `linkedin`, `bluesky`, `mastodon`, `telegram`), `Publer API` eller `RSS`, fulgt af valgfri `auto_indexnow`-ping i `SGAP_Auto::on_publish()`.

**Bro-, admin- og MCP-lag (`includes/command-center.php`, `includes/cc-pair.php`, `includes/deploy-requests.php`, `includes/abilities.php`, `includes/mcp-auth.php`, `includes/keys.php`, `includes/keycheck.php`, `includes/channel-setup.php`, `includes/setup.php`, `includes/assets.php`):**
- Formål: Envejs REST API (`/wp-json/sgap/v1/...`), WordPress Abilities API til MCP/AI Chat, admin-sider med eksterne CSS/JS-assets (`SGAP_Assets`), `15` nøglekort med trin-for-trin guides (`SGAP_Keys::GUIDES`), provider-bevidst `SGAP_KeyCheck::check_ai()` (`P45`) og ægte `verify()` på alle `11` kanaler i `SGAP_Channel_Setup`.

## Dataflows

**1. Daglig AI-generering (`cron` / `wp_ajax_sgap_gen_one`):**
1. `SGAP_Generator::pick()` vælger først prioriterede sider fra `SGAP_Priorities::due()`, derefter sider uden for `repost_cooldown_days`.
2. `SGAP_Generator::write_for()` bygger prompt med `SGAP_Site` og `SGAP_Coach::block()`.
3. `SGAP_AI::generate()` → `SGAP_AI::chat_completions()` → `SGAP_OpenRouter::chat()` (rotation over op til 4 `:free`-modeller med 600 s karantæne) eller `SGAP_MWAPI`.
4. Ved `401`/`403` returnerer `SGAP_OpenRouter::chat()` øjeblikkeligt; `stop_reason() === 'key'` afbryder hele batchen.
5. Ved `200` gennemgår `SGAP_Editor::review()` teksterne; kun `approve` i `full_auto` når `sgap_queue`, resten lander som `pending` i `sgap_ai_drafts`.

**2. Command Center SSO & nøglelink (`P10` + `P41`, `7.115.0`):**
1. Command Center sender `{url, secret, version}` til `POST /sgap/v1/cc-link` → gemmes i `sgap_cc_link` (`autoload = false`).
2. Admin på *Steamgears → Dashboard* klikker *Command Center keys* (`<button name="to" value="forbindelser">`).
3. Browseren sender `POST /wp-admin/admin-post.php?action=sgap_cc_login` med nonce og `to=forbindelser`.
4. `SGAP_CC::login_target()` validerer `manage_options` + nonce + whitelist (`to === SGAP_CC::KEYS_TARGET`) og returnerer `login_url()`.
5. `SGAP_CC::login()` sender `HTTP 303` til `{cc}/cc-sso?t=<HMAC-SHA256-billet>&to=forbindelser`.

## Tværgående mekanismer

- **Hemmeligheder:** `19` nøgler (`SGAP_Settings::SECRET_KEYS`) gemmes aldrig autoloaded og vises aldrig i HTML eller `/snapshot` (`SGAP_Keys` logger kun længde + 8-tegns SHA-256 fingerprint).
- **Status-sandhed:** `projektstatus.json` beregnes deterministisk til `docs/projektstatus.md` (`AUTO:`-blokke); `tools/fejlscan.py` og `tools/commit_check.py` håndhæver konsistens på tværs af filer.
- **Validering og escaping:** Alle admin-handlers kræver `current_user_can('manage_options')`, `check_admin_referer()` / `check_ajax_referer()`, `sanitize_*` ved input, `esc_*` ved output og `$wpdb->prepare()` ved custom SQL.

## REST-broen og admin i den aktuelle kode

- `includes/operations.php` registrerer idempotente Command Center-operationer. `includes/niche-deploy.php` håndterer nicheplaner, dry-run og rollback.
- `includes/mcp-tools.php` normaliserer forsideindstillinger for Command Center ved friske WordPress-installationer.
- `includes/admin-menu.php` fremhæver Status og Settings. Det tidligere driftsdashboard ligger under System.

---

*Arkitekturanalyse: 2026-12-11 · plugin 7.119.0*
