# Phase 3: Plugin live-verifikation og Command Center-bro - Context

**Gathered:** 2026-12-10 (afstemt mod `7.118.2` + `origin/main` inkl. `P46` Fase A–C `b417e57`)
**Status:** Ready for planning / execution

<domain>
## Phase Boundary

Phase 3 dækker to tæt koblede spor, der begge kræver ejer-godkendelse og/eller live Command Center-forbindelse før `verified: true` må sættes i `projektstatus.json`:

1. **Live-opgradering af `steamgears.eu` (og søstersites) fra `7.115.0` til `7.118.2`** (og efterfølgende `7.119.0` når `P46` Fase D–F er bygget og godkendt), herunder verifikation af `7.118.2`-rettelsen af `SGAP_MCP_Tools` forside-Rank Math-broen (`site-info` `show_on_front` + `get-blog-home-meta`/`update-blog-home-meta` på friske sites).
2. **Lukning af de sidste `0,19 d` på det eksisterende `P0`–`P45`-spor** i `projektstatus.json` (plus dokumentation af særskilt `P46`-status på `0,75/1,5 d`):
   - **P41 — knap direkte til Command Centers nøgler (`0,075 af 0,1 d`, rest `0,025 d`, i `7.115.0`):** WP 7.2 HTTP E2E bestået (`17/17` via `tools/wp_cc_keys_e2e.py` på `sgap-system`); mangler live klik fra site med `>= 7.115.0` til Command Center `>= 7.98.0` (`7.103.0` forbundet på `steamgears.eu`) og bekræftet landing på *Moduler → Forbindelser* samt `jti`-engangsafvisning.
   - **P43 — trin-for-trin-guide på hvert nøglekort (`0,255 af 0,3 d`, rest `0,045 d`, i `7.116.0`):** `15` guide-kort + direkte udgivelsestekst for Facebook/Instagram/Pinterest; mangler live-visning af *Settings → Keys* på site med `>= 7.116.0`.
   - **P44 — alle direkte kanaler, lokale social-kort, domæne-presets & kanalopsætning (`0,35 af 0,4 d`, rest `0,05 d`, i `7.117.0`):** `SGAP_Threads`, `SGAP_Twitter`, `SGAP_LinkedIn`, ægte `verify()` på alle `11` kanaler, `SGAP_Social_Card`, `SGAP_Site::PRESETS` og `auto_indexnow`; mangler live-kørsel på de `4` sites (`steamgears.eu`, `brygguiden.dk`, `warpstorm.online`, `photonsleep.com`).
   - **P45 — AI-nøgletest efter valgt udbyder (`0,09 af 0,1 d`, rest `0,01 d`, i `7.118.0`–`7.118.1`):** `SGAP_OpenRouter::check()` (`GET /api/v1/key`), inline `Last test ✓ / ✗`-pille på OpenRouter-kortet og skjul af falsk `✗` ved `ok === null`; WP 7.2 E2E bestået (`26/26` via `tools/wp_openrouter_e2e.py`); mangler live nøgletest på site med `>= 7.118.1`.
   - **P9.8 — prioriteter fra Command Center (`0,35 af 0,4 d`, rest `0,05 d`, i `7.82.0`):** mangler ét rigtigt poll-kald fra den kørende Command Center-installation (`POST /sgap/v1/priorities` + `GET /sgap/v1/snapshot`).
   - **P33 — søgeord fra pluginnet til Command Center (`0,19 af 0,2 d`, rest `0,01 d`, i `7.105.0`):** WP 7.2 E2E bestået (`22/22` via `tools/wp_deploy_requests_e2e.py` på `sgap-system`); mangler ét rigtigt poll-kald fra den kørende Command Center-installation (`GET /sgap/v1/deploy-requests` + `POST /sgap/v1/deploy-requests/{id}`).

**Adskilt fra Phase 3's `0,19 d`:** `P46` (admin-oprydning `1,5 d`) står i `projektstatus.json` på `0,75/1,5 d` efter `b417e57` (Fase A–C), med Fase D–F (`0,75 d`) planlagt i `docs/superpowers/plans/2026-12-10-admin-oprydning-plan.md` til `7.119.0`.

</domain>

<decisions>
## Implementation Decisions

### D-01: Nul fiktiv `verified: true` og sikker live-installationsvej (`AGENTS.md` §7.3)
- Live-installation af `7.118.2` sker først efter ejerens godkendelse via enten:
  1. GitHub Release-tag `v7.118.2` (`tools/release.py --tag --confirm 7.118.2` + `release.yml`) fulgt af *Plugins → Update* / `SGAP_Updater::run()` med SHA-256-verifikation, **eller**
  2. autoriseret MCP-vej (`novamira_create-upload-link` + `PUT` + `novamira_run-wp-cli` `{"args":["plugin","install","<sti>","--force","--activate"]}` + `novamira_delete-file` + `w3tc_flush_all()`).
- Kendte fælder dokumenteret i `docs/library/plugin-installation-via-mcp-2026-11-09.md`: `args` til `run-wp-cli` skal være et array, og den allerførste REST-forespørgsel efter opgradering kan ramme W3TC DB-cache i `dbDelta` og kræve et opfølgende kald + `w3tc_flush_all()`.

### D-02: `7.118.2` Forside-Rank Math-bro på friske sites (`SGAP_MCP_Tools`)
- `SGAP_MCP_Tools::site_info()` normaliserer `show_on_front` til `'posts'` når optionen mangler eller er tom (`''`/`false`).
- `SGAP_MCP_Tools::blog_home_settings()` og `update_blog_home_meta()` håndterer friske Rank Math-installationer hvor `rank-math-options-titles` er `false` eller mangler `homepage_title`/`homepage_description` (eller har `null`) ved at falde tilbage til `''`, mens ikke-array skalarer og ikke-streng/ikke-null værdier fortsat giver `409 sgap_blog_home_missing`.
- Verificeret lokalt mod WP `7.2` + SQLite i `tools/wp_blog_home_meta_e2e.py` og `plugins/tests/smoke.php`; live-spotcheck indgår ved udrulning til friske/søstersites (fx `brygguiden.dk`).

### D-03: Command Center `7.115.0+`-verifikation (`P41`, `P9.8`, `P33`)
- På `steamgears.eu` blev Command Center `7.103.0` målt forbundet `10/12 2026` (`last_seen: 26 min`).
- Efter opgradering fra `7.115.0` til `7.118.2` findes `Command Center keys`-knappen (`P41`) og `deploy-requests`-formularen (`P33`) på **System-siden** (`admin.php?page=sgap-system`, nået fra *Status → System & tools →*, jf. `b417e57`).
- Live-bevis kræver faktiske gennemløb mod den kørende Command Center-instans (ikke kun lokale HTTP/WP-E2E).

</decisions>

<canonical_refs>
## Canonical References

- `AGENTS.md` (§1 procenter, §7.3 MCP-plugininstallation og release-zip, §7.4 patch notes)
- `projektstatus.json` (`plugin`: `p41`, `p43`, `p44`, `p45`, `p98`, `p33`, `p46`)
- `plugins/steamgears-autopilot/includes/mcp-tools.php` (`site_info`, `blog_home_settings`, `get_blog_home_meta`, `update_blog_home_meta`)
- `plugins/steamgears-autopilot/includes/command-center.php` (`SGAP_CC`), `includes/priorities.php` (`SGAP_Priorities`), `includes/deploy-requests.php` (`SGAP_Deploy_Requests`)
- `docs/library/p41-p45-wp-e2e-2026-12-10.md` — WP `7.2` E2E-resultat og live-tjekliste
- `docs/library/plugin-installation-via-mcp-2026-11-09.md` — MCP-opgraderingsopskrift og W3TC `dbDelta`-fælde
- `docs/superpowers/plans/2026-12-10-admin-oprydning-plan.md` — `P46` Fase D–F (`7.119.0`)

</canonical_refs>

---
*Phase: 03-plugin-live-og-cc-bro*
*Context gathered: 2026-12-10*
