# Bygning og lokal kørsel

_Kontrolleret 2026-12-11 mod `a601eb0049c1ed14cc5a8f5a8b301c5732903745`, plugin `7.119.0`. Se [STACK.md](STACK.md) og [TESTING.md](TESTING.md)._

## Miljø og forudsætninger

Repoet har ikke en selvstændig webserver eller en npm-/Composer-byggekæde for pluginet. PHP-filer indlæses af WordPress. Python-værktøjer kører separat; PHP-smoke bruger stubs uden en installeret WordPress. WordPress E2E kræver yderligere runtime og downloads.

| Lag | Krav / observeret miljø |
| --- | --- |
| Status og GSD-manager | Python 3; dette pas brugte Python 3.12.16 |
| Plugin | Header angiver WordPress 6.4+ og PHP 8.0+; se CI og projektets kompatibilitetsregel i STACK |
| Lokal PHP-smoke | PHP CLI; ikke på PATH i dette miljø, derfor ikke kørt |
| PDF | `fpdf2`, skrifter og `tools/md_to_pdf.py`; afhængigheder i `tools/_deps/` |
| Ekstern GSD CLI | Ikke versioneret her; tidligere absolutte Antigravity-stier er miljøspecifikke |

## Læsende kontroller uden site-adgang

```bash
python3 projektstatus.py --check
python3 tools/gsd_manager.py --state review
python3 tools/gsd_manager.py --json
python3 tools/patch_notes.py --check
```

Selftests kan køres offline uden at ændre projektets måltal:

```bash
python3 projektstatus.py --selftest
python3 tools/commit_check.py --selftest
python3 tools/gsd_manager.py --selftest
```

## PHP og WordPress-tests

Når PHP CLI er tilgængelig:

```bash
php plugins/tests/smoke.php
```

`tools/setup-agent-tools.sh` kan hente værktøjer til `tools/_deps/`; det er et netværks- og installationsskridt. Brug den faktisk installerede PHP-sti, hvis den ikke er på PATH. Den fulde `tools/natlige-vaern.sh` indeholder også kontrol af driftsbeviser og PDF'er og er ikke synonym med en ren enhedstest.

WordPress-miljøet bygges af `tools/wp_e2e_env.py`; eksempelvis bruger `tools/wp_cc_keys_e2e.py` og `tools/wp_blog_home_meta_e2e.py` et separat lokalt WordPress-miljø. Et eksisterende script er ikke bevis for en udført test.

## Statusskrivning

Efter relevante ændringer, eller når dagsdatoen skal fremføres:

```bash
python3 projektstatus.py --update
python3 projektstatus.py --brief
python3 projektstatus.py --check
```

Dette opdaterer genererede dokumenter og historik; det udfører ikke de opgaver, som procenttallene beskriver. AUTO-blokke må ikke håndredigeres.

## Pakning er ikke installation

```bash
python3 tools/release.py --check
python3 tools/release.py --build-zip --out dist
```

Preflight kræver blandt andet en konsistent, ren Git-tilstand. Zip og checksum er release-assets og må ikke lægges i `plugins/`. Publicering af en release og installation på et live-site verificeres særskilt.
