# Tests (legacy oversigt)

_Opdateret 2026-12-10 — det autoritative og fulde GSD-testdokument er [`TESTING.md`](TESTING.md)._

- **Plugin-smoke (`php plugins/tests/smoke.php`):** **1 821 PASS / 0 FAIL** målt 2026-12-10 på PHP `8.3.6` mod `Steamgears Autopilot` `7.118.0` (`38` PHP-testfiler).
- **WordPress `7.2` E2E (`tools/wp_*_e2e.py`):** senest `wp_key_stop_e2e.py` (**26/26 PASS**) og `wp_meta_fit_e2e.py` (**18/18 PASS**, Rank Math `1.0.284`).
- **Python-/repo-værn:** `projektstatus.py --selftest` (`22` fixtures), `tools/commit_check.py --selftest` (`29` fixtures), `tools/gsd_manager.py --selftest` (`8` checks), `tools/fejlscan.py` (`13` fixtures).
