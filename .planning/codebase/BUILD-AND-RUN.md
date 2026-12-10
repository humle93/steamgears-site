# Build and run

_Opdateret 2026-12-10. Se fulde detaljer i [`STACK.md`](STACK.md) og [`TESTING.md`](TESTING.md). Repoet har intet JS/Composer-build._

## Miljø i VM / sandkasse

| Krav | Status (2026-12-10) |
| --- | --- |
| Python 3 | `python3` tilgængelig (status, værn, E2E-scripts) |
| PHP | PHP `8.3.6` installeret (`/usr/bin/php`); i frisk sandkasse uden PHP hentes statisk binær via `bash tools/setup-agent-tools.sh` → `tools/_deps/bin/php` |
| Node/npm | Ikke brugt af repoets app-kode (kun til `.agents/gsd-core/bin/gsd-tools.cjs`) |
| WordPress/SQLite E2E | Bygges automatisk i `/tmp/` af `tools/wp_e2e_env.py` |
| MySQL/WordPress integration | Kører i GitHub Actions (`plugin-ci.yml`) |

## Centrale kommandoer

```bash
python3 projektstatus.py --check
python3 tools/gsd_manager.py --state review
python3 tools/fejlscan.py
python3 tools/patch_notes.py --check
php plugins/tests/smoke.php
bash tools/natlige-vaern.sh
```
