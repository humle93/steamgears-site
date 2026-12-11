# GSD-kodekort: Steamgears Autopilot 7.119.0

**Dato:** 11. december 2026. **Kilderepo:** `humle93/steamgears-site`. **Analyseret main-snapshot:** `a601eb0049c1ed14cc5a8f5a8b301c5732903745`.

## Resultat og afgrænsning

`/gsd-map-codebase` opdaterer syv standardkort og fire indgangsdokumenter fra 7.118.0 til den faktiske 7.119.0-kilde, inklusive Status/Settings og Command Center-broen. Det er kildekortlægning, ikke produktionstest. Runtime, konti og release-tags er urørte; dagsstatus genereres med uændrede produktprocenter.

## Leverancer og kildehenvisninger

| Kort | Indhold |
| --- | --- |
| [STACK](../../.planning/codebase/STACK.md) | PHP/WordPress, Python, assets og runtime-/CI-krav |
| [INTEGRATIONS](../../.planning/codebase/INTEGRATIONS.md) | Command Center, REST-auth, providers og kanaler |
| [ARCHITECTURE](../../.planning/codebase/ARCHITECTURE.md) | Bootstrap, kerneklasser, UI, hooks og dataflow |
| [STRUCTURE](../../.planning/codebase/STRUCTURE.md) | Filstruktur og konkrete steder at ændre funktioner |
| [CONVENTIONS](../../.planning/codebase/CONVENTIONS.md) | Kodestil, capabilities, nonce, status og commit-regler |
| [TESTING](../../.planning/codebase/TESTING.md) | Offline-harness, WordPress-integration, CI og bevisgrænser |
| [CONCERNS](../../.planning/codebase/CONCERNS.md) | Dokumenterede svage punkter og mulige risici |

Fire indgange er også ajourført: [OVERVIEW](../../.planning/codebase/OVERVIEW.md), [BUILD-AND-RUN](../../.planning/codebase/BUILD-AND-RUN.md), [ENTRYPOINTS](../../.planning/codebase/ENTRYPOINTS.md) og [TESTS](../../.planning/codebase/TESTS.md).

## Inventar og arkitektur

Snapshot: 1.282 Git-sporede filer, 70 plugin-PHP-filer, 66 includes, 40 test-PHP-filer og 13 workflows. Filantal er ikke testantal. WordPress indlæser pluginet; `includes/core.php` samler centrale klasser. WordPress-kernen, databasen og Command Centers backend ligger uden for repoet. STRUCTURE angiver brofiler og modulplaceringer.

### UI-oprydningen ændrer menuen, men ikke alle adgangsflader

Version 7.119.0 viser Status og Settings gennem `includes/admin-menu.php` og bruger `assets/status.css`. Skjulte eller tidligere admin-registreringer eksisterer fortsat. Senere UI-arbejde skal følge callbacks og rettigheder og ikke antage, at en skjult menu er en slettet funktion.

### REST-rettigheder varierer mellem operationer

`/pair` har engangskodekontrol. `/unpair` og nichehandlingerne har egne permission-callbacks. Operationskvitteringer kan læses med `manage_options` eller `edit_posts`. Headeren `X-Command-Center` registrerer observeret trafik og er ikke en loginmekanisme.

Operationsjournalen har begrænsning på antal og levetid. Det er ikke dokumentation for en lås mod samtidige udførelser. Kortet angiver dette som en afgrænset risiko, ikke som en reproduceret dobbeltudførelse.

### Stub-tests og produktion er forskellige beviser

PHP-smoke bruger WordPress-stubs. Lokale WordPress E2E-scripts og CI-integration giver andre former for bevis. Et provider-modul eller en grøn stubtest dokumenterer ikke, at et token, scope eller en konto virker i produktion.

### GSD-managerens review-kø er læsende

Manageren udpeger syv review-poster: plugin `p41`, `p43`, `p44`, `p45`, `p46` og relaunch `r4`, `r5`. Første kandidat er P41. Acceptkriterierne kan stadig kræve eksterne konti eller live-verifikation. Den eksterne GSD CLI er ikke versioneret her; den tidligere absolutte sti i STATE er miljøspecifik.

### P27-rettelsen har særskilt CI-status

Ved opslag 11. december er [draft PR #91](https://github.com/humle93/steamgears-site/pull/91) åben på head `04b181052bbd6860bbb805e7b41e727221184558`. [Plugin CI](https://github.com/humle93/steamgears-site/actions/runs/48671911666) består, mens [Promote-værn](https://github.com/humle93/steamgears-site/actions/runs/48671911580) fejler. Dette er ikke en fuldt grøn PR. Kortlægningen ændrer ikke den PR.

## Verifikation i kortlægningspasset

| Kontrol | Resultat og afgrænsning |
| --- | --- |
| Python-runtime | 3.12.16 |
| Projektstatus-selftest | 28/28 bestået |
| Commit-selftest | 30/30 og 6 register-fixtures bestået |
| GSD-selftest | 8/8 bestået |
| Projektstatus-check | Ingen skema-/AUTO-drift; 13 projektregnskaber |
| PHP / WordPress E2E | Ikke kørt lokalt; PHP CLI mangler |
| Eksisterende plugin-CI | Tagget v7.119.0 har grøn [Plugin CI](https://github.com/humle93/steamgears-site/actions/runs/48597463637) på `c19ad25993a845a834eae323ce9c2a566b95a200` |
| Kildeparitet | Diff mellem releasekilden og main er tom for plugin og Plugin CI-workflow; dette genkører ikke CI |

Dokumentationsbranchens egne GitHub-checks rapporteres på dens PR; ældre kørsler er ikke nye resultater.

## Fremdrift og næste handling

**Modul:** GSD-kodekort. **Leverancegrundlag:** syv standardkort og fire indgangsdokumenter. Dokumentationen ændrer ikke pluginets færdiggørelsesgrad: **99,4 % før og efter, delta 0 procentpoint**, med `49,56 / 49,85 d` som grundlag. GSD-forløbet er stadig `2 / 7` afsluttede faser.

Næste tekniske arbejde bør bruge CONCERNS og faseplanen: afklar den åbne P27-rettelse og gennemfør de konkrete Phase 3-verifikationer på opdaterede miljøer, når adgang er til rådighed. Kortlægningen giver ikke nye tilladelser til publicering eller genaktivering af pausede projekter.
