---
phase: "03"
slug: "plugin-live-og-cc-bro"
status: validated
nyquist_compliant: false
wave_0_complete: true
created: "2026-12-14"
---

# Validering af fase 3

Plan 03-01 har fem opgaver. Tre kræver adgang til de installerede sites. Ejeren har godkendt alle tre accepttests i [03-UAT.md](03-UAT.md).

## Testinfrastruktur

Arbejdstræets smoke-suite blev kørt med PHP 8.5.13 og GD. `php plugins/tests/smoke.php` gav 1.924 beståede checks og exitkode 0. `php -l` bestod på alle 71 PHP-filer under `plugins/steamgears-autopilot`. Begge P47-assertioner nedenfor indgår i suiten.

| Opgave | Krav | Grundlag |
| --- | --- | --- |
| 1 · Release og lokal preflight | REQ-10, REQ-11, REQ-12, REQ-13 | Preflight fra 10/12 dokumenterer 1.895 smoke-checks, fire WP/SQLite-suiter, release-værn og pakkens SHA-256 for 7.119.0. Arbejdstræets aktuelle smoke og lint er kørt separat. |
| 2 · Installerede versioner og cache | REQ-16, REQ-17 | UAT 1 bestod. Protokollen indeholder version og W3TC-status for hvert af de fire domæner samt ejerens bekræftelse af de autentificerede snapshots. |
| 3 · Command Center | REQ-13, REQ-16, REQ-17 | To live-previews med samme friske ID gav `applied=false`; opslag gav `found=false`. Kontrakttesten kontrollerer også gentagelse af en gennemført `apply` med samme ID. UAT 2 dækker de to live-polls. |
| 4 · Admin, kanaler og metadata | REQ-13, REQ-16, REQ-17 | UAT 3 bestod. Den tidligere måling viser 15 guidekort og gennemført OpenRouter-test. Menusynlighed, domænepresets og Rank Math er omfattet af ejerens efterfølgende accept. |
| 5 · Rapport og status | REQ-11, REQ-17 | Projektets kontroller er `python3 projektstatus.py --check`, `python3 tools/samtalepunkter.py --check`, `python3 tools/fejlscan.py` og `python3 tools/patch_notes.py --check`. Dokumentation og statusreferencer fremgår af [planresuméet](03-01-SUMMARY.md). |

## P47

Et nyt operations-ID og en skrivefri forhåndsvisning er dækket af [kontrakttesten](../../../plugins/tests/cc-bridge-contract.php). Testen sammenholder tilstanden for indstillinger, kategorier, indlæg og operationslog før og efter kaldet. En anden assertion bekræfter, at en gentaget anvendelse af en gemt operation giver det cachede resultat og `replayed=true`.

## CI og manuel dækning

Den seneste pluginændring på den kontrollerede `origin/main` var `8520bc1`. Alle ti jobs i Plugin CI bestod, herunder WordPress 6.4, 7.1 og latest med MySQL, PHP 8.0–8.5 lint/smoke og releasepakningen. Arbejdstræet indeholder efterfølgende lokale pluginændringer. En MySQL-kørsel af netop de ændringer er ikke dokumenteret. [Plugin CI, kørsel 49045096025](https://github.com/humle93/steamgears-site/actions/runs/49045096025)

Lokal regression kan gentages med smoke-suiten efter ændringer i REST-broen. Installationsstatus, polling og den faktiske adminvisning på domænerne kræver fortsat autoriseret live-verifikation. Derfor er den automatiserede Nyquist-dækning delvis, selv om alle tre accepttests er godkendt. Ejerens accept samt den tidligere direkte måling er bevaret hver for sig. [Acceptprotokol](03-UAT.md) · [Direkte livekontrol](../../../docs/library/gsd-livekontrol-2026-12-14.md)
