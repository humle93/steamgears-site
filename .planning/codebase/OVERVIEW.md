# Codebase overview

_Målt 2026-12-02 ved GSD-onboarding._

## Form i én sætning

Repoet er en **dokumentations- og driftsbase** med én stor PHP-kodebase (WordPress-pluginnet) og en
samling Python-værktøjer, der måler, genererer og beskytter indhold — ikke en app med build eller
server.

## Tre lag

| Lag | Hvad det er | Hvor |
| --- | --- | --- |
| **Viden** | Roadmaps, audits, driftslogger, briefs og PDF-eksporter | `docs/`, `docs/library/`, `reports/` |
| **Kode** | WordPress-pluginnet + mu-plugins + CSS/template-part | `plugins/`, `mu-plugins/`, `css/`, `wordpress/` |
| **Værn** | Python-/bash-værktøjer, CI-workflows og statusberegning | `tools/`, `projektstatus.py`, `.github/workflows/` |

## Den vigtigste egenskab

**Status er beregnet, ikke skrevet.** `projektstatus.json` er sandheden om procenter; `projektstatus.py`
skriver `docs/projektstatus.md`, dagens brief og historikken. Alle andre dokumenter må gerne fortælle
hvorfor, men ikke opfinde tal. Det er derfor, en agent kan læse én JSON-fil og et kort og vide, hvor
projektet står.

## Grænser

- **Ind:** filer i repoet, målte data fra det levende site over REST/MCP, git-historik.
- **Ud:** commits/push til GitHub (via `cloud_git`), PDF'er i `reports/`, release-zip og checksum på GitHub Releases.
- **Uden for:** WordPress-kernen og databasen (ligger hos Simply), selve site-ændringerne (MCP/admin),
  ejerens konti og tokens.

## Størrelse (målt)

| Måling | Antal |
| --- | --- |
| Filer i `docs/` | 315 (heraf 184 Markdown i `docs/library/`) |
| PDF'er/rapporter i `reports/` | 223 |
| Filer i `tools/` | 63 |
| PHP-filer i `plugins/` | 97 (64 i pluginnet) |
| Workflows | 14 |
| Projekter i `projektstatus.json` | 11 ved tidligere optælling; 12 pr. 4/12 |

## Nuværende tilstand, der former alt arbejde

1. **WooCommerce er fjernet fra repoet 2/12 2026** — butik, katalog, priser, betalinger og
   butiksdokumentation er slettet. Live-status er ikke genmålt.
2. **Repoets plugin er 7.109.0; live 7.88.2 er en historisk måling (16/11).**
3. **Næsten alt åbent arbejde er ejer-blokeret** — det står med `blocked_by` pr. projekt i
   `projektstatus.json`. Agenten implementerer og tester uafhængige opgaver; live-gates afventer målinger.
