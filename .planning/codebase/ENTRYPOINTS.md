# Entry points

_Hvor arbejdet faktisk starter. Målt 2026-12-02._

## 1. Status og procenter

| Indgang | Kommando | Virkning |
| --- | --- | --- |
| Statusberegner | `python3 projektstatus.py --check` | Læser `projektstatus.json` + `docs/projektstatus.md`, fejler på drift, fald og 100 % uden `verified` |
| Opdatering | `python3 projektstatus.py --update` | Skriver §1/§2, dagens brief og historik-rækken |
| Selftest | `python3 projektstatus.py --selftest` | 22 fixtures, der beviser at værnene fanger fejl |
| Samtalepunkter | `python3 tools/samtalepunkter.py --update` | Skriver AUTO-blokken ud fra JSON + git |

`projektstatus.json` er den eneste kilde til `done`/`total`/`unit` og `blocked_by`.

## 2. Værn (kør før push)

```bash
bash tools/natlige-vaern.sh
```

Rækkefølgen er billig → dyr: `php -l` på alle plugin-filer, `projektstatus --selftest/--check`,
commit-besked-selftest, plugin-smoke, updater-cache, MCP-tests, live-tilstand, niche-scanner,
PDF-render. Hvert værn afgøres på **exit-koden**, ikke på teksten.

## 3. Pluginnet

| Indgang | Fil | Bemærkning |
| --- | --- | --- |
| Plugin-header og bootstrap | `plugins/steamgears-autopilot/steamgears-autopilot.php` | Version 7.102.2; kræver WP 6.4 / PHP 8.0 i headeren, men repoets regel er PHP 8.2+ |
| Klasser | `plugins/steamgears-autopilot/includes/` | 60 filer, grupperet i `STRUCTURE.md` |
| Moduler | `plugins/steamgears-autopilot/modules/cirla/` | Slås til/fra; indlæses ikke når det er slukket |
| Assets | `plugins/steamgears-autopilot/assets/` | `admin.css/js`, `forum.css`, `menu.css/js`, `pages/` |
| Uninstall | `plugins/steamgears-autopilot/uninstall.php` | Rydder tabeller, options, transients og cron |
| Release-zip | `plugins/steamgears-autopilot-v7.102.2.zip` | Skal være byte-identisk med kilden |

Pluginnet eksponerer også REST under `/wp-json/sgap/v1/` og WordPress-abilities til MCP. Det er
**den vej**, en agent kan ændre sitet — ikke gennem dette repo.

## 4. Release og patch notes

```bash
python3 tools/release.py --check --guards   # preflight + værn
python3 tools/patch_notes.py --check        # note matcher version, header og zip
```

`release.py --tag` kræver `main`. Zip-reglen: præcis én zip i `plugins/`, navngivet med versionen.
Selvopdateringen henter `raw.githubusercontent.com/.../main/plugins/steamgears-autopilot-v<version>.zip`,
men repoet er privat, så den anonyme hentning svarer 404 — opdatering sker via upload eller MCP.

## 5. Automation (GitHub Actions)

| Workflow | Hvornår | Hvad |
| --- | --- | --- |
| `projektstatus.yml` | dagligt | selftest → check → update → efterkontrol |
| `natlig-push.yml` | 02 dansk tid | status + brief, commit alt, push til `main`, kør alle værn |
| `plugin-ci.yml` | push/PR | lint, smoke, Gelato-order, zip-paritet, WP+MySQL-integration |
| `commit-vaern.yml` | push | `commit_check.py --range` |
| `backup-doelse.yml` | 1. i måneden | DB-øvelse + frist-måling |
| `novamira-keepalive.yml` | dagligt 03 | fornyer MCP-token, måler live-tilstand |
| `niche-scan.yml` | dagligt 02:30 | Pinterest Trends mod kataloget |
| `seo_audit.yml` | ugentligt | måler butikken, kører `seo_agent.py` |
| `docs-pdf.yml`, `release.yml`, `cron-tick.yml`, `rebrand-apply.yml`, `promote-vaern.yml`, `backup-doelse-bevis.yml` | øvrige | PDF, release, cron, rebrand, promovering, bevis |

## 6. Måling af det levende site (uden for repoet)

```bash
curl -sS 'https://steamgears.eu/wp-json/wc/store/v1/products?per_page=1' | head -c 200
python3 tools/waf_check.sh          # neutral UA skal give 200
python3 tools/live_state.py         # kræver CI-token
python3 tools/guide_check.py        # copy, /go/-links, valuta
```

MCP-fladerne (AI Engine `/wp-json/mcp/v1/http`, Novamira `/wp-json/mcp/novamira-oauth`) kræver et
token, som kun ejeren kan godkende i en ny sandkasse. Se `docs/mcp-auth.md`.
