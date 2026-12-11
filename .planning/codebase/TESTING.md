---
last_mapped_commit: a601eb0049c1ed14cc5a8f5a8b301c5732903745
last_mapped_at: 2026-12-11
---
# Testing

**Analysedato:** 2026-12-11

_Testlag og lokalt målte resultater for plugin `7.119.0`._

## Testlag

| Lag | Indgang | Dækning | Senest målt status |
| --- | --- | --- | --- |
| **Plugin smoke-suite** | `php plugins/tests/smoke.php` | `40` trackede PHP-filer i `plugins/tests/` mod stubbet WordPress (kø, AI/OpenRouter/P45, MWAPI, CC-SSO/pair/deploy, `P43` guides, `P44` 11 direkte kanaler/GD-kort, Cirla, forum/Reddit, SEO, updater, sikkerhed) | **1 895 PASS / 0 FAIL** (målt 2026-12-11 på PHP `8.4.28`) |
| **PHP-syntaks (`php -l`)** | `find plugins wordpress -name '*.php' -print0 \| xargs -0 -n1 php -l` | Alle `107` PHP-filer i `plugins/` + `14` i `wordpress/` | Grøn i `natlige-vaern.sh` og `plugin-ci.yml` |
| **WordPress + SQLite E2E** | `tools/wp_*_e2e.py` (`10` scripts over `tools/wp_e2e_env.py`) | Rigtig WordPress `7.2` + `sqlite-database-integration` + release-zip (`wp_pair_e2e.py`, `wp_health_e2e.py`, `wp_update_e2e.py`, `wp_rankmath_e2e.py`, `wp_channels_e2e.py`, `wp_direct_e2e.py`, `wp_credit_stop_e2e.py`, `wp_deploy_requests_e2e.py`, `wp_key_stop_e2e.py`, `wp_meta_fit_e2e.py`) | `wp_key_stop_e2e.py` **26/26 PASS**, `wp_meta_fit_e2e.py` **18/18 PASS** (Rank Math `1.0.284`, 10/12 2026) |
| **WordPress + MySQL integration** | `plugins/tests/integration.sh` (`integration.php`) | Fuld install, aktivering, DB-tabeller, REST, cron og uninstall mod rigtig MySQL | Kører i CI (`.github/workflows/plugin-ci.yml`) |
| **Status & samtalepunkter** | `python3 projektstatus.py --selftest` / `--check`, `python3 tools/samtalepunkter.py --selftest` / `--check` | `22` status-fixtures, skema, fald, `verified`-gate, AUTO-drift | PASS (køres i hvert pas) |
| **Commit- og fejlscan-værn** | `python3 tools/commit_check.py --selftest`, `python3 tools/fejlscan.py` | `29` commit-fixtures, `13` fejlscan-fixtures, versions-/zip-/include-/biblioteks-/hemmelighedskontrol | PASS (målt 2026-12-10) |
| **GSD Manager-tests** | `python3 tools/gsd_manager.py --selftest`, `python3 tools/test_gsd_manager.py` | `8` selftest-checks + `7` unittest-cases for review/blocked/paused gates | PASS |
| **Øvrige værn (natlig)** | `bash tools/natlige-vaern.sh` | Updater-cache, MCP REST/OAuth/keepalive, live-state, Cirla-watch, niche-scanner, S5-måling, DB-øvelse, `patch_notes.py --check`, `release.py`, PDF-renderer | Kører natligt i `natlig-push.yml` |

## Testdækning for `P40`–`P45`

- **P40 (`0,2 af 0,2 d`, `verified: true`):** `plugins/tests/openrouter.php` (`17` stub-checks) + **målt live 10/12 på `steamgears.eu` (`7.115.0`)** mod rigtig `openrouter.ai`. WP E2E-regression (`tools/wp_openrouter_e2e.py`) forbliver nyttig til samlet dækning af de 4 tekstforbrugere + P45.
- **P41 (`0,075 af 0,1 d`):** `plugins/tests/cc-login.php` tester `SGAP_CC::KEYS_TARGET`, `login_url()` og `login_target()` med stubs (`6` checks). Der mangler HTTP/admin-post-E2E i `wp_e2e_env.py` (`tools/wp_cc_keys_e2e.py`) og et målt live-klik mod Command Center `7.98+`.
- **P43 (`0,255 af 0,3 d`):** `plugins/tests/keys.php` dækker `SGAP_Keys::GUIDES` (`15` kort inkl. direkte kanaler) og `documentation()['steps']` (`+11` checks); mangler live-visning på site med `7.116.0+`.
- **P44 (`0,35 af 0,4 d`):** `plugins/tests/channel-setup-all.php` tester `Threads`, `Twitter`, `LinkedIn`, `verify()` på alle `11` kanaler, `SGAP_Social_Card` og `SGAP_Site::PRESETS` på `4` domæner; mangler live-verifikation på de 4 sites.
- **P45 (`0,09 af 0,1 d`):** `plugins/tests/openrouter.php` (`+6` checks) dækker `SGAP_OpenRouter::check()` (`GET /key`) og `SGAP_KeyCheck::check_ai()`/`WATCH`; mangler live-visning af nøgletest på site med `7.118.0`.

## Kommandoer pr. opgavetype

```bash
# Status, GSD og fejlscan
python3 projektstatus.py --check
python3 tools/samtalepunkter.py --check
python3 tools/gsd_manager.py --selftest
python3 tools/fejlscan.py
python3 tools/patch_notes.py --check

# Plugin-smoke (lokalt med PHP 8.3+)
php plugins/tests/smoke.php

# Commit-besked-kontrol
python3 tools/commit_check.py --message-file /tmp/msg.txt
python3 tools/commit_check.py --range origin/main..HEAD

# Fuld natlig værn-suite (kræver PHP + tools/_deps til PDF)
bash tools/natlige-vaern.sh
```

## Supplerende kontroller

- `plugins/tests/cc-bridge-contract.php` dækker REST-kontrakterne for Command Center-broen.
- `tools/wp_blog_home_meta_e2e.py` dækker forside-Rank Math på en frisk WordPress-installation.
- Backupværnenes lokale selftests gav 45 + 15 beståede fixtures den 11. december. Den strenge alderskontrol fejlede på den seneste registrerede databaseøvelse fra 9. november.

---

*Testanalyse: 2026-12-11 · plugin 7.119.0*
