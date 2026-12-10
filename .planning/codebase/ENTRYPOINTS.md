# Entry points

_Opdateret 2026-12-10 på plugin-kilden `7.118.0` (**99,6 %**). Se også [`ARCHITECTURE.md`](ARCHITECTURE.md) og [`STACK.md`](STACK.md)._

## 1. Status, samtalepunkter og GSD-kø

| Indgang | Kommando | Virkning |
| --- | --- | --- |
| Statusberegner | `python3 projektstatus.py --check` | Læser `projektstatus.json` + `docs/projektstatus.md`, fejler på drift, fald og 100 % uden `verified` |
| Opdatering | `python3 projektstatus.py --update` | Skriver §1/§2, dagens brief og historik-rækken |
| Samtalepunkter | `python3 tools/samtalepunkter.py --check` | Kontrollerer AUTO-blok i `docs/samtalepunkter.md` |
| GSD Manager | `python3 tools/gsd_manager.py --state review` | Viser ublokeret arbejdskø (`P41` næste) uden at mutere status |

## 2. Værn og plugin

```bash
bash tools/natlige-vaern.sh          # fuld værn-suite som i CI
php plugins/tests/smoke.php          # 1 821 PASS / 0 FAIL (2026-12-10)
python3 tools/fejlscan.py            # version, 0 zips i plugins/, includes, bibliotek, secrets, markører
python3 tools/patch_notes.py --check # CHANGELOG matcher SGAP_VERSION (7.118.0)
```

- **Plugin-indgang:** `plugins/steamgears-autopilot/steamgears-autopilot.php` (`SGAP_VERSION = '7.118.0'`, `64` includes, modul `modules/cirla/`).
- **Release:** `python3 tools/release.py --check --guards` og `python3 tools/release.py --build-zip --out dist` (pakken hører på GitHub Releases, ikke i `plugins/`).

## 3. WordPress E2E & site-målinger

```bash
python3 tools/wp_key_stop_e2e.py --fresh --json /tmp/wp_key_stop.json
python3 tools/wp_meta_fit_e2e.py --fresh --json /tmp/wp_meta_fit.json
python3 tools/waf_check.sh
python3 tools/live_state.py
```

---

*Se også: [`INTEGRATIONS.md`](INTEGRATIONS.md) og [`TESTING.md`](TESTING.md).*
