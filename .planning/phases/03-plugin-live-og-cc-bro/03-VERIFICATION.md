---
phase: 03-plugin-live-og-cc-bro
verified: 2026-12-10T16:08:00Z
status: human_needed
score: "Task 1 lokal pre-flight på 7.119.0 bestået (1 895/1 895 smoke PASS, release-guards grønne, deterministisk zip SHA-256 verificeret); Tasks 2–4 har delvis live-evidens og udestående autentificerede kontroller"
truths:
  - truth: "Steamgears Autopilot 7.119.0 består alle lokale smoke-tests, release-guards og deterministisk zip-pakning uden zip-filer i repoet"
    status: verified
    evidence: "php plugins/tests/smoke.php: 1 895 PASS / 0 FAIL; python3 tools/release.py --check --guards --build-zip --out /tmp/sgap-dist-test: steamgears-autopilot-v7.119.0.zip (575 317 bytes), SHA-256 f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e, 0 zip i git-træet"
  - truth: "De installerede hotfix-versioner på steamgears.eu og søstersites er verificeret med snapshots og W3TC-cachetilstand"
    status: human_needed
    evidence: "Liveversioner målt 13. december i STATE.md. Snapshot svarede HTTP 401 uden login. Autoriserede snapshots og cachekontroller udestår."
  - truth: "P41, P47, P9.8 og P33 er verificeret live mod et opgraderet Command Center v7.118.0 (>= 7.116.0 med CC_PUBLIC_URL sat)"
    status: human_needed
    evidence: "HTTPS-health bekræftede v7.118.0. Tidligere samme dag gav WordPress-SSO HTTP 303 med sikker sessionscookie. Landing på Moduler → Forbindelser, jti-afvisning, P47 og polls udestår."
  - truth: "P43 (15 guide-kort), P44 (direkte kanaler/GD-kort/presets på 4 domæner), P45 (OpenRouter GET /key + inline Last test-pille), P46 (Status + Settings uden butiksrester) og 7.118.2 Rank Math-bro er målt live før de sidste 0,29 d sættes til verified: true"
    status: human_needed
    evidence: "Lokal WP 7.2 E2E grøn (wp_openrouter_e2e 26/26, wp_blog_home_meta_e2e 17/17, P46 nul-WooCommerce smoke PASS); live-tjek af admin, nøgler, kanaler og Rank Math udestår"
latest_live_evidence: "2026-12-14: P41/P43/P45 bestod, P47-snapshot bestod. Preview-log, polls og menukrav er åbne. Se 03-UAT.md og docs/library/gsd-livekontrol-2026-12-14.md."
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
    description: "Bekræft installerede hotfix-versioner, autentificerede snapshots og W3TC-cachetilstand på alle fire sites"
    blocking: "Alle 7 åbne plugin-poster (0,29 d)"
  - id: "task-3-cc-v7.118.0-bridge"
    description: "Bekræft P41-landing og jti-afvisning, P47 X-Op-Id dry-run og operationsopslag samt ét poll hver for priorities og deploy-requests"
    blocking: "P41 (0,025 d), P9.8 (0,05 d), P33 (0,01 d) og P47 live-kontrakt"
  - id: "task-4-live-ui-and-channels"
    description: "Verificér P46 (Status + Settings uden butiksrester), P43 (15 guide-kort på Settings -> Keys), P45 (Test connections med OpenRouter -> Last test ✓), P44 (verify()/GD-kort/presets på 4 sites) og 7.118.2 Rank Math-bro live"
    blocking: "P46 (0,10 d), P43 (0,045 d), P44 (0,05 d), P45 (0,01 d)"
---

# Phase 3 Verification — Pre-flight Bevis (`7.119.0`) & Ejerens Live-tjekliste

**Verifikationsstatus:** `human_needed`. Den lokale pre-flight fra 10. december er bestået. Den 13. december blev WordPress-SSO målt, og Command Centers offentlige health-endpoint bekræftede `7.118.0` med HTTP 200. De resterende live-tests er i [03-UAT.md](03-UAT.md). Behold de installerede hotfix-versioner.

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

1. **Bekræft installerede liveversioner og cache:**
   - Læs aktiv Autopilot-version på de fire sites og sammenhold med målingen i `.planning/STATE.md`.
   - Bekræft `version` og topniveau `site_url` i det autentificerede snapshot. Kontrollér W3TC-cachetilstanden.
2. **Afslut resterende kontrol af Command Center-broen (`0,085 d` + `P47`):**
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
