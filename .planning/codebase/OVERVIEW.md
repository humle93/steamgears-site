# Codebase overview

_Opdateret 2026-12-10 på plugin-kilden `7.118.0` (**99,6 %**). De syv standardiserede GSD-kodebasedokumenter ligger i `STACK.md`, `INTEGRATIONS.md`, `ARCHITECTURE.md`, `STRUCTURE.md`, `CONVENTIONS.md`, `TESTING.md` og `CONCERNS.md`._

## Form i én sætning

Repoet er en **dokumentations- og driftsbase** med én stor PHP-kodebase (WordPress-pluginnet `Steamgears Autopilot` `7.118.0`) og en samling Python-værktøjer, der måler, tester og beskytter indhold — ikke en app med build eller server.

## Tre lag

| Lag | Hvad det er | Hvor |
| --- | --- | --- |
| **Viden** | Roadmaps, audits, driftslogger, briefs, relaunch-artikler og PDF-eksporter | `docs/`, `docs/library/`, `reports/` |
| **Kode** | WordPress-pluginnet (`68` PHP-filer) + mu-plugins (`11` + `2`) + CSS/template-parts | `plugins/`, `wordpress/mu-plugins/`, `mu-plugins/`, `css/` |
| **Værn** | Python-/bash-værktøjer, CI-workflows og statusberegning | `tools/`, `projektstatus.py`, `.github/workflows/` |

## Størrelse (målt 2026-12-10)

| Måling | Antal |
| --- | --- |
| Filer i `docs/` | `360` (heraf `257` i `docs/library/`, `197` `.md`) |
| PDF'er/rapporter i `reports/` | `238` |
| Filer i `tools/` | `73` |
| PHP-filer i `plugins/` | `107` (`68` i `steamgears-autopilot/`, `64` i `includes/`, `38` PHP-testfiler i `plugins/tests/`) |
| Release-zips i `plugins/` | `0` (bygges til GitHub Releases via `tools/release.py`) |
| Workflows | `13` |
| Projekter i `projektstatus.json` | `13` (`530` historik-rækker, inkl. historik, pause og `relaunch`) |

## Nuværende tilstand

1. **Relaunch Fase 0–2 lukket 10/12 (`66,7 %`, `4 af 6 faser`):** `37` WooCommerce-tabeller droppet på `steamgears.eu`, `0` `/go/`-links, `0` `Uncategorized`, `20/20` kladder `#2399–#2418` live med Rank Math-meta. Kun `R4` (monetisering) og `R5` (Pinterest) udestår.
2. **Repoets plugin er `7.118.0` (`48,16 af 48,35 d`, 99,6 %, `1 821 PASS / 0 FAIL`):** `P38`–`P40` (inkl. live OpenRouter-måling på `steamgears.eu` `7.115.0`) og `P42` er lukket; `P43` (`7.116.0` nøgleguides), `P44` (`7.117.0` 11 direkte kanaler/GD-kort/presets) og `P45` (`7.118.0` OpenRouter-nøgletest) afventer live-verifikation sammen med `P41` (`0,025 d`).
3. **Resterende ublokerede `review`-poster i `gsd_manager.py --state review`:** `P41` (næste), `P43`, `P44`, `P45`, `relaunch/r4` og `relaunch/r5`.

---

*Se også: [`STACK.md`](STACK.md), [`ARCHITECTURE.md`](ARCHITECTURE.md), [`CONCERNS.md`](CONCERNS.md).*
