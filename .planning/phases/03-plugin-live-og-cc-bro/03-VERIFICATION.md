---
phase: 03-plugin-live-og-cc-bro
verified: 2026-12-10T16:08:00Z
status: human_needed
score: "Task 1 lokal pre-flight på 7.119.0 bestået (1 895/1 895 smoke PASS, release-guards grønne, deterministisk zip SHA-256 verificeret); Tasks 2–4 afventer ejerens live-opgradering og Command Center v7.118.0"
truths:
  - truth: "Steamgears Autopilot 7.119.0 består alle lokale smoke-tests, release-guards og deterministisk zip-pakning uden zip-filer i repoet"
    status: verified
    evidence: "php plugins/tests/smoke.php: 1 895 PASS / 0 FAIL; python3 tools/release.py --check --guards --build-zip --out /tmp/sgap-dist-test: steamgears-autopilot-v7.119.0.zip (575 317 bytes), SHA-256 f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e, 0 zip i git-træet"
  - truth: "Live-versionen på steamgears.eu (og søstersites) er opdateret fra 7.115.0 til 7.119.0 med tømt W3TC-cache"
    status: human_needed
    evidence: "Live steamgears.eu kører aktuelt 7.115.0 (målt 2026-12-10); kræver ejerens godkendelse af GitHub Release v7.119.0 eller Novamira MCP plugin-install"
  - truth: "P41, P47, P9.8 og P33 er verificeret live mod et opgraderet Command Center v7.118.0 (>= 7.116.0 med CC_PUBLIC_URL sat)"
    status: human_needed
    evidence: "Produktions-CC kører v7.103.0 (repo main er på v7.118.0 efter PR #174 55df3ed); lokal WP 7.2 E2E (17/17 + 22/22) og cc-bridge-contract.php (30/30) er grønne, men live SSO-klik og polls udestår"
  - truth: "P43 (15 guide-kort), P44 (direkte kanaler/GD-kort/presets på 4 domæner), P45 (OpenRouter GET /key + inline Last test-pille), P46 (Status + Settings uden butiksrester) og 7.118.2 Rank Math-bro er målt live før de sidste 0,29 d sættes til verified: true"
    status: human_needed
    evidence: "Lokal WP 7.2 E2E grøn (wp_openrouter_e2e 26/26, wp_blog_home_meta_e2e 17/17, P46 nul-WooCommerce smoke PASS); afventer Task 2 live-udrulning til 7.119.0"
artifacts:
  - path: "plugins/steamgears-autopilot/steamgears-autopilot.php"
    status: verified
    details: "SGAP_VERSION = '7.119.0', PHP-lint og header-tjek bestået"
  - path: "plugins/steamgears-autopilot/CHANGELOG.md"
    status: verified
    details: "patch_notes.py --check bestået for 7.119.0 (P46 Fase A–F + P47 7.118.3 + 7.118.2)"
  - path: "plugins/tests/cc-bridge-contract.php"
    status: verified
    details: "30 kontrakt-checks for P47 (/operations, /niche, /unpair, manage-plugin, snapshot site_url)"
  - path: "/tmp/sgap-dist-test/steamgears-autopilot-v7.119.0.zip"
    status: verified
    details: "575 317 bytes, SHA-256 f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e (uden for git-træet jf. AGENTS.md §7.3)"
human_verification:
  - id: "task-2-live-upgrade-7.119.0"
    description: "Udrul steamgears-autopilot-v7.119.0.zip (SHA-256 f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e) på steamgears.eu (op fra 7.115.0) + søstersites og kør w3tc_flush_all()"
    blocking: "Alle 7 åbne plugin-poster (0,29 d)"
  - id: "task-3-cc-v7.118.0-bridge"
    description: "Opgradér produktions-Command Center fra v7.103.0 til v7.118.0 (med CC_PUBLIC_URL), klik Command Center keys på page=sgap-system (P41), kør X-Op-Id /operations + /niche dry-run (P47), samt 1 priorities-poll (P9.8) og 1 deploy-requests-poll (P33)"
    blocking: "P41 (0,025 d), P9.8 (0,05 d), P33 (0,01 d) og P47 live-kontrakt"
  - id: "task-4-live-ui-and-channels"
    description: "Verificér P46 (Status + Settings uden butiksrester), P43 (15 guide-kort på Settings -> Keys), P45 (Test connections med OpenRouter -> Last test ✓), P44 (verify()/GD-kort/presets på 4 sites) og 7.118.2 Rank Math-bro live"
    blocking: "P46 (0,10 d), P43 (0,045 d), P44 (0,05 d), P45 (0,01 d)"
---

# Phase 3 Verification — Pre-flight Bevis (`7.119.0`) & Ejerens Live-tjekliste

**Verifikationsstatus:** `human_needed` — Task 1 (autonom lokal pre-flight og pakning af **`7.119.0`**) er gennemført og bestået `100 %`. Tasks 2–4 kræver ejerens godkendelse af live-udrulning på `steamgears.eu` (+ søstersites) og opgradering af produktions-Command Center fra `v7.103.0` til **`v7.118.0`**.

---

## 1. Autonomt målt lokal-bevis på `7.119.0` (2026-12-10)

| Kontrol | Kommando | Målt resultat |
| --- | --- | --- |
| Plugin smoke-suite (`P0`–`P47`) | `php plugins/tests/smoke.php` | **`1 895 PASS / 0 FAIL`** (inkl. `P47` `cc-bridge-contract.php` og `P46` nul-WooCommerce i PHP) |
| Release-værn & pakning | `python3 tools/release.py --check --guards --build-zip --out /tmp/sgap-dist-test` | **EXIT `0`** (`patch_notes.py --check`, `projektstatus.py --check`, `fejlscan.py`, PHP-lint og zip-forbud i `plugins/` grønne) |
| Release-pakke (`7.119.0`) | `/tmp/sgap-dist-test/steamgears-autopilot-v7.119.0.zip` | **`575 317 bytes`** (`0` zip-filer i repoet) |
| Deterministisk SHA-256 | `cat /tmp/sgap-dist-test/steamgears-autopilot-v7.119.0.zip.sha256` | `f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e` |
| WP `7.2` + SQLite E2E-suiter | `wp_cc_keys_e2e.py`, `wp_openrouter_e2e.py`, `wp_blog_home_meta_e2e.py`, `wp_deploy_requests_e2e.py` | **`17/17`**, **`26/26`**, **`17/17`** og **`22/22` PASS** mod `page=sgap-system` og Rank Math-stub |

---

## 2. Præcis live-tjekliste til ejeren (`0,29 d` rest → `100 %`)

1. **Udrul `7.119.0` på `steamgears.eu` (og søstersites):**
   - Tag og udgiv `v7.119.0` på GitHub Releases (`python3 tools/release.py --tag --confirm 7.119.0 && git push origin v7.119.0`) **eller** lad agenten installere pakken over autoriseret Novamira MCP (`novamira_create-upload-link` + `PUT` + `novamira_run-wp-cli` med `{"args":["plugin","install","<sti>","--force","--activate"]}` + `novamira_delete-file` + `w3tc_flush_all()`).
   - Verificér at pakkens SHA-256 matcher `f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e`, og at `GET /wp-json/sgap/v1/snapshot` returnerer `"version": "7.119.0"` samt topniveau `"site_url"`.
2. **Opgradér produktions-Command Center (`v7.103.0 → v7.118.0`) og verificér CC-broen (`0,085 d` + `P47`):**
   - Sæt `CC_PUBLIC_URL=https://...` og kør én CC-synkronisering (`POST /wp-json/sgap/v1/cc-link`).
   - **`P41` (`0,025 d`):** Klik på **Command Center keys** under *Steamgears → Status → System & tools* (`admin.php?page=sgap-system`), bekræft landing på **Moduler → Forbindelser** (`/?tab=moduler#forbindelser`) og at genbrug af samme `jti`-billet afvises.
   - **`P47` (`7.118.3+` REST-bro):** Bekræft `X-Op-Id`-replay mod `POST /wp-json/sgap/v1/niche` (`dry_run: true`) og opslag på `GET /wp-json/sgap/v1/operations/{op_id}`.
   - **`P9.8` (`0,05 d`):** Bekræft ét rigtigt CC-poll på `POST /wp-json/sgap/v1/priorities` + `GET /wp-json/sgap/v1/snapshot`.
   - **`P33` (`0,01 d`):** Opret en test-anmodning på `page=sgap-system` og bekræft CC-poll + status-tilbageskrivning på `/wp-json/sgap/v1/deploy-requests` (`draft-first`).
3. **Verificér `P46`, `P43`, `P44`, `P45` og `7.118.2` live (`0,205 d`):**
   - **`P46` (`0,10 d`):** Bekræft den nye 2-punkts menu (*Status* + *Settings*), `assets/status.css` og `0` WooCommerce-/butiksrester i `wp-admin`.
   - **`P43` (`0,045 d`):** Bekræft alle `15` guide-kort på *Settings → Keys* (`admin.php?page=sgap-settings#keys`).
   - **`P45` (`0,01 d`):** Kør *Test connections* på `page=sgap-system` med OpenRouter valgt og bekræft grøn `Last test ✓`-pille på OpenRouter-kortet.
   - **`P44` (`0,05 d`):** Bekræft `SGAP_Channel_Setup` (`verify()`/presets), `SGAP_Social_Card` og `auto_indexnow` på `steamgears.eu`, `brygguiden.dk`, `warpstorm.online` og `photonsleep.com`.
   - **`7.118.2` forside-Rank Math-bro:** Spotcheck `site-info`, `get-blog-home-meta` og `update-blog-home-meta` (apply + undo) på frisk Rank Math-forside.
