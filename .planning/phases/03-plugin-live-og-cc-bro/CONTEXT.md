# Phase 3: Plugin live-verifikation og Command Center-bro - Context

**Gathered:** 2026-12-10 (afstemt mod **`7.119.0`** på `origin/main` inkl. `P46` Fase A–F `8ff943c`, `P47` CC REST-bro `037e75e` og Command Center **`v7.118.0`** `55df3ed`)
**Status:** Pre-flight verified locally (`1 895` smoke PASS, deterministisk `7.119.0` zip bygget); afventer ejerens live-udrulning

**Opdatering 2026-12-13:** Afgrænsningen nedenfor dokumenterer den oprindelige releaseplan. Behold de installerede hotfix-versioner og brug den opdaterede `03-01-PLAN.md` og `03-UAT.md` til de resterende live-tests. Command Center `v7.118.0`, HTTPS og WordPress-SSO er målt.

<domain>
## Phase Boundary

Phase 3 dækker hele den resterende live-udrulning og live-verifikation for **Steamgears Autopilot `7.119.0`** (**99,4 %**, `49,56 af 49,85 d`, samlet rest **`0,29 d`**), som kræver ejer-godkendelse og en opgraderet, kørende Command Center-instans (`v7.118.0` / `>= 7.116.0`) før `verified: true` må sættes i `projektstatus.json`:

1. **Live-opgradering af `steamgears.eu` (og søstersites `brygguiden.dk`, `warpstorm.online`, `photonsleep.com`) fra `7.115.0` til `7.119.0`**, inkl. verifikation af:
   - **`7.118.2` Forside-Rank Math-bro (`SGAP_MCP_Tools`):** `site-info` normaliserer tom/unset `show_on_front` til `'posts'`, og `get-blog-home-meta` / `update-blog-home-meta` håndterer friske Rank Math-installationer (`rank-math-options-titles` `false` eller manglende/`null` `homepage_title`/`homepage_description`).
   - **`7.118.3` `P47` Command Center REST-bro:** `SGAP_Operations` (`GET /wp-json/sgap/v1/operations/{op_id}`, ringbuffer på 100 poster, 7 dages TTL, `autoload = false`), WooCommerce-fri `SGAP_Niche_Deploy` (`POST /wp-json/sgap/v1/niche` dry-run/apply/`X-Op-Id`-replay, `POST /wp-json/sgap/v1/niche/rollback`, `GET /wp-json/sgap/v1/niche/runs`, `draft`-tillidssider), `SGAP_CC_Pair::unpair()` (`POST /wp-json/sgap/v1/unpair` over HTTPS, bevarer øvrige applikationsadgangskoder), `manage-plugin` `slug`/`op_id`-alias + idempotent aktivering, samt topniveau `site_url` + `request_id` i `GET /wp-json/sgap/v1/snapshot`.
   - **`7.119.0` `P46` Admin-oprydning Fase A–F (`1,4 af 1,5 d`, rest `0,10 d`):** Alle WooCommerce-/butiksrester slettet fra pluginnets PHP (`0` forekomster), ny `assets/status.css` og slanket 2-punkts menu (*Status* + *Settings*, plus skjult `admin.php?page=sgap-system` fra *Status → System & tools →*).
2. **Lukning af samtlige `0,29 d` på `plugin` i `projektstatus.json`** (`49,56 → 49,85 d`, `99,4 % → 100 %`):
   - **P41 — knap direkte til Command Centers nøgler (`0,075 af 0,1 d`, rest `0,025 d`, i `7.115.0+`):** WP 7.2 HTTP E2E bestået (`17/17` via `tools/wp_cc_keys_e2e.py` på `page=sgap-system`); mangler live klik til Command Center `v7.118.0` (`>= 7.98.0`) med landing på *Moduler → Forbindelser* og afvisning af genbrugt `jti`.
   - **P43 — trin-for-trin-guide på hvert nøglekort (`0,255 af 0,3 d`, rest `0,045 d`, i `7.116.0+`):** `15` guide-kort + direkte udgivelsestekst for Facebook/Instagram/Pinterest; mangler live-visning af *Settings → Keys* på `7.119.0`.
   - **P44 — alle direkte kanaler, lokale social-kort, domæne-presets & kanalopsætning (`0,35 af 0,4 d`, rest `0,05 d`, i `7.117.0+`):** `SGAP_Threads`, `SGAP_Twitter`, `SGAP_LinkedIn`, ægte `verify()` på alle `11` kanaler, `SGAP_Social_Card`, `SGAP_Site::PRESETS` og `auto_indexnow`; mangler live-kørsel på de `4` sites.
   - **P45 — AI-nøgletest efter valgt udbyder (`0,09 af 0,1 d`, rest `0,01 d`, i `7.118.0`–`7.118.1`):** `SGAP_OpenRouter::check()` (`GET /api/v1/key`), inline `Last test ✓ / ✗`-pille på OpenRouter-kortet og skjul af falsk `✗` ved `ok === null`; WP 7.2 E2E bestået (`26/26` via `tools/wp_openrouter_e2e.py`); mangler live nøgletest på `7.119.0`.
   - **P46 — admin-oprydning: Status + Settings (`1,4 af 1,5 d`, rest `0,10 d`, i `7.119.0`):** Fase A–F færdigkodet og lokalt verificeret; mangler live-installation og måling af *Status* + *Settings* + `sgap-system` på sitet.
   - **P9.8 — prioriteter fra Command Center (`0,35 af 0,4 d`, rest `0,05 d`, i `7.82.0+`):** mangler ét rigtigt poll-kald fra kørende Command Center (`POST /sgap/v1/priorities` + `GET /sgap/v1/snapshot`).
   - **P33 — søgeord fra pluginnet til Command Center (`0,19 af 0,2 d`, rest `0,01 d`, i `7.105.0+`):** WP 7.2 E2E bestået (`22/22` via `tools/wp_deploy_requests_e2e.py` på `page=sgap-system`); mangler ét rigtigt poll-kald fra kørende Command Center (`GET /sgap/v1/deploy-requests` + `POST /sgap/v1/deploy-requests/{id}`).

</domain>

<decisions>
## Implementation Decisions

### D-01: Nul fiktiv `verified: true` og sikker live-installationsvej (`AGENTS.md` §7.3)
- Live-installation af `7.119.0` sker først efter ejerens godkendelse via enten:
  1. GitHub Release-tag `v7.119.0` (`tools/release.py --tag --confirm 7.119.0` + `release.yml`) fulgt af *Plugins → Update* / `SGAP_Updater::run()` med SHA-256-verifikation (`f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e`), **eller**
  2. autoriseret MCP-vej (`novamira_create-upload-link` + `PUT` + `novamira_run-wp-cli` `{"args":["plugin","install","<sti>","--force","--activate"]}` + `novamira_delete-file` + `w3tc_flush_all()`).
- Kendte fælder dokumenteret i `docs/library/plugin-installation-via-mcp-2026-11-09.md`: `args` til `run-wp-cli` skal være et array, og den første REST-forespørgsel efter opgradering kan ramme W3TC DB-cache i `dbDelta` og kræve et opfølgende kald + `w3tc_flush_all()`.

### D-02: Samordnet opgradering med Command Center `v7.118.0` (`MIN_OPERATIONS_PLUGIN_VERSION = "7.118.3"`)
- Produktions-Command Center kører `v7.103.0` (målt 10/12), mens Command Center `main` er på **`v7.118.0`** (`55df3ed`, efter merge af PR `#174` `feat/job02-opid-bridge-sync`), som bruger `X-Op-Id`-afklaring mod `GET /wp-json/sgap/v1/operations/{op_id}`, `POST /wp-json/sgap/v1/unpair`, `POST /wp-json/sgap/v1/niche` og `manage-plugin` med `slug`/`op_id` (kræver plugin `>= 7.118.3`, opfyldt af `7.119.0`).
- Efter opgradering til `7.119.0` findes `Command Center keys`-knappen (`P41`), *Test connections* (`P45`) og `deploy-requests`-formularen (`P33`) på **System-siden** (`admin.php?page=sgap-system`, nået fra *Status → System & tools →*).

### D-03: Lokal pre-flight gennemført autonomt før ejer-checkpoint
- `php plugins/tests/smoke.php` er kørt på `7.119.0` med **`1 895 PASS / 0 FAIL`**.
- `python3 tools/release.py --check --guards --build-zip --out /tmp/sgap-dist-test` har bygget `steamgears-autopilot-v7.119.0.zip` (`575 317 bytes`, SHA-256 `f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e`) med alle guards grønne og `0` zip-filer i repoet.

</decisions>

<canonical_refs>
## Canonical References

- `AGENTS.md` (§1 procenter, §7.3 MCP-plugininstallation og release-zip, §7.4 patch notes)
- `projektstatus.json` (`plugin`: `p41`, `p43`, `p44`, `p45`, `p46`, `p98`, `p33`)
- `plugins/steamgears-autopilot/steamgears-autopilot.php` (`SGAP_VERSION = '7.119.0'`) & `CHANGELOG.md`
- `plugins/steamgears-autopilot/includes/operations.php` (`SGAP_Operations`), `includes/niche-deploy.php` (`SGAP_Niche_Deploy`), `includes/cc-pair.php` (`SGAP_CC_Pair::unpair`), `includes/admin-tools.php` (`manage-plugin`)
- `plugins/steamgears-autopilot/includes/mcp-tools.php` (`site_info`, `blog_home_settings`, `get_blog_home_meta`, `update_blog_home_meta`)
- `plugins/steamgears-autopilot/includes/command-center.php` (`SGAP_CC`), `includes/priorities.php` (`SGAP_Priorities`), `includes/deploy-requests.php` (`SGAP_Deploy_Requests`)
- `plugins/tests/cc-bridge-contract.php` (30 kontrakt-checks for `P47`)
- `docs/library/p41-p45-wp-e2e-2026-12-10.md` — WP `7.2` E2E-resultat og live-tjekliste
- `docs/library/plugin-installation-via-mcp-2026-11-09.md` — MCP-opgraderingsopskrift og W3TC `dbDelta`-fælde

</canonical_refs>

---
*Phase: 03-plugin-live-og-cc-bro*
*Context gathered: 2026-12-10 (opdateret til 7.119.0 + CC v7.118.0)*
