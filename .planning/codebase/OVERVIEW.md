# Kodebaseoverblik

_Kortlagt 2026-12-11 på main-snapshot `a601eb0049c1ed14cc5a8f5a8b301c5732903745`. Plugin-kilden er `7.119.0`. Dette er et kildekort, ikke en ny måling af produktion._

## Formål og afgrænsning

Repoet samler WordPress-pluginnet Steamgears Autopilot, deploybare site-assets, Python-værktøjer, dokumentation og driftsbeviser. WordPress-kernen og databasen ligger hos hostingudbyderen; Command Centers serverkode har sit eget repository. Et commit her installerer derfor ikke automatisk et plugin på et live-site.

Kortlægningen dækker det Git-sporede træ med særlig vægt på plugin-UI, Command Center-broen, REST-rettigheder, køer og testgrænser. Binære rapporter og indholdseksporter indgår i filinventaret, men er ikke eksekverbar app-kode. Ingen live-login, publicering eller kontoændring er udført i kortlægningen.

## Læs kortet i denne rækkefølge

| Dokument | Spørgsmål |
| --- | --- |
| [STACK.md](STACK.md) | Hvilke sprog, runtime-krav og lokale værktøjer bruges? |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Hvordan starter pluginet og bevæger data sig mellem modulerne? |
| [STRUCTURE.md](STRUCTURE.md) | Hvor ligger den konkrete funktion eller fil? |
| [INTEGRATIONS.md](INTEGRATIONS.md) | Hvordan forbindes WordPress, Command Center, AI og sociale kanaler? |
| [CONVENTIONS.md](CONVENTIONS.md) | Hvilke kodemønstre, rettigheder og statusregler gælder? |
| [TESTING.md](TESTING.md) | Hvad beviser offline-tests, WordPress-tests og CI hver især? |
| [CONCERNS.md](CONCERNS.md) | Hvilke risici og uafklarede forhold kræver opmærksomhed? |

[BUILD-AND-RUN.md](BUILD-AND-RUN.md), [ENTRYPOINTS.md](ENTRYPOINTS.md), [TESTS.md](TESTS.md) og dette overblik supplerer de syv standardkort. Se også den [daterede rapport](../../docs/library/gsd-codebase-kort-2026-12-11.md).

## Lag og ejerskab

| Lag | Rolle | Stier |
| --- | --- | --- |
| Plugin | UI, indholdskø, providers, WordPress-REST og parring | `plugins/steamgears-autopilot/` |
| Site-assets | Mu-plugins, CSS, templates og udrulningsmateriale | `wordpress/`, `mu-plugins/`, `css/`, `deploy/` |
| Automatisering | Statusberegning, GSD-arbejdskø, releasekontrol og CI | `projektstatus.py`, `tools/`, `.github/workflows/` |
| Viden og historik | Roadmaps, kildekort, målinger og rapporter | `.planning/`, `docs/`, `reports/` |

## Reproducerbart filinventar

Tallene er optalt fra `git ls-files` på kilde-snapshot ovenfor, før denne dokumentationsændring. Ignorerede afhængigheder og midlertidige testfiler tælles ikke med.

| Måling | Antal |
| --- | --- |
| Git-sporede filer i hele repoet | 1.282 |
| Filer under `docs/` / heraf Markdown | 421 / 319 |
| Markdown-filer under `docs/library/` | 233 |
| Filer under `reports/` | 242 |
| Filer under `tools/` | 78 |
| PHP-filer i `plugins/steamgears-autopilot/` | 70 |
| Heraf PHP-filer i `includes/` | 66 |
| PHP-filer under `plugins/tests/` | 40 |
| GitHub Actions-workflows | 13 |

Optællingen kan gentages på det faste commit med `git ls-tree -r --name-only a601eb0049c1ed14cc5a8f5a8b301c5732903745`, eventuelt afgrænset med `-- plugins/steamgears-autopilot`.

## Aktuel UI- og integrationsgrænse

- Hovedfilen indlæser 66 includes samt Cirla betinget. Den synlige adminmenu er Status og Settings; skjulte eller tidligere registrerede admin-sider skal stadig vurderes via deres egne capability-kontroller.
- `plugins/steamgears-autopilot/includes/core.php` indeholder flere centrale klasser, herunder installation, indstillinger, REST og admin-rendering. Der findes ikke særskilte `includes/admin.php` eller `includes/rest.php` i dette snapshot.
- Command Center-broen bruger `includes/command-center.php`, `includes/cc-pair.php`, `includes/operations.php` og `includes/niche-deploy.php` under pluginmappen. En request-header er ikke i sig selv autentifikation.
- Operationskvitteringer og låsning mod samtidige forespørgsler er forskellige egenskaber; kortet lover ikke den sidste uden bevis.
- Plugin-udgivelse sker via `tools/release.py` og `.github/workflows/release.yml`; installation og efterkontrol på WordPress er et særskilt trin.

## Statuskilder og bevisgrænser

`projektstatus.json` ejer de vægtede procenter: pluginet står på `49,56 / 49,85 d = 99,4 %`. `.planning/STATE.md` ejer fasepositionen: `2 / 7` afsluttede GSD-faser. Kodekortets fuldstændighed er ikke en ny produktprocent.

Kilden er plugin `7.119.0`. Live-versioner nævnt i STATE er historiske observationer fra 10. december og er ikke genmålt her. `docs/agent-profil.md` og enkelte JSON-noter indeholder ældre versionsnumre og butikseksempler; aktuelle beslutninger og kode skal kontrolleres før de bruges som arbejdsordre.

GSD-managerens review-kø viste `p41`, `p43`, `p44`, `p45`, `p46`, `relaunch/r4` og `relaunch/r5`. `review` kræver læsning af acceptkriterierne og giver ikke automatisk tilladelse til deploy eller publicering. Se CONCERNS for den åbne P27-rettelse og drifts-/testbegrænsninger.
