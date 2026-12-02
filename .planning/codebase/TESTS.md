# Tests

_Målt 2026-12-02. Der findes **ingen** `package.json`, `composer.json` eller PHPUnit-konfiguration;
testene er selvstændige PHP- og Python-scripts med stubbet WordPress._

## Hvad der findes

| Lag | Fil(er) | Dækker |
| --- | --- | --- |
| Plugin-smoke | `plugins/tests/smoke.php` | Hele pluginnet mod en stubbet WordPress; senest dokumenteret **1 566 PASS / 0 FAIL** (7.88.2, 16/11) |
| Integration | `plugins/tests/integration.sh` | Rigtig WordPress + MySQL: install, activate, exercise, uninstall |
| Plugin-enheder | `plugins/tests/*.php` (34 filer) | Forum, Reddit, Pinterest, Instagram, MCP, updater, kø, ROI, Cirla m.fl. |
| Statusværn | `projektstatus.py --selftest` | 22 fixtures: skema, fald, `verified`, scope_change, AUTO-drift |
| Commit-værn | `tools/commit_check.py --selftest` | 29 fixtures: form, Δ-regnestykke, historik-krydstjek |
| Øvrige Python-tests | `tools/test_*.py` | MCP REST/OAuth/keepalive, live-tilstand, live-kanaler, release, agent-brief, Cirla-watch |
| PHP-værn | `tools/test_*.php` | Payload-trim, robots mu-plugin og de øvrige mu-plugin-værn |

## Kommandoer

```bash
# Alt, i den rækkefølge CI bruger
bash tools/natlige-vaern.sh

# Enkeltdele
php plugins/tests/smoke.php
bash plugins/tests/integration.sh
python3 projektstatus.py --selftest
python3 tools/commit_check.py --selftest
python3 tools/test_mcp_rest.py
```

## I denne sandkasse

- **PHP findes ikke som standard.** AGENTS.md §7.3 siger: hent den statiske binær med
  `bash tools/setup-agent-tools.sh`, som lægger den i `.tools/php` (gitignored).
- **Ingen root/apt.** Python-pakker installeres med `--target tools/_deps` og `PYTHONPATH=tools/_deps`.
- **Ingen browser/Lighthouse.** Visuel og performance-verifikation kan ikke gøres herfra.
- **WordPress + MySQL findes ikke lokalt.** `integration.sh` kører kun i CI.

Ved onboarding blev **ingen** af PHP-testene kørt, fordi PHP ikke var installeret i sandkassen. Det står
også i `phases/01-onboarding/SUMMARY.md`; påstanden "tests er grønne" må ikke gentages uden en kørsel.

## Hvad en ændring minimum skal køre

| Ændring | Mindste kontrol |
| --- | --- |
| PHP i pluginnet | `find plugins -name '*.php' -exec ./.tools/php -l {} +` + `plugins/tests/smoke.php` |
| Release/zip | `python3 tools/release.py --check --guards` + `patch_notes.py --check` |
| Status/JSON | `python3 projektstatus.py --check` (+ `--update` hvis tallene er rettet) |
| Dokument/PDF | `tools/md_to_pdf.py` + PDF-render-værnet |
