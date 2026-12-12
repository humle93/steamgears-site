---
last_mapped_commit: 9fd68aed8a25747b0d008d2ed129da877f8b61d7
last_mapped_at: 2026-12-13
---
# Kodekonventioner

**Analysis Date:** 2026-12-13

Konventionerne gælder den sporede kilde til og med Autopilot 7.119.4. Arbejdsreglerne står i `AGENTS.md`, og målte resultater står i `projektstatus.json`.

## Naming Patterns

- PHP-klasser bruger præfikset `SGAP_`. Metoder og optionnavne bruger snake_case. `SGAP_Settings::only_posted()` bor i `plugins/steamgears-autopilot/includes/core.php`, og `SGAP_Pinterest` bor i `plugins/steamgears-autopilot/includes/pinterest.php`.
- Giv WordPress-hooks, AJAX-actions, options og transients præfikset `sgap_`. Se `sgap_pinterest_controls` i `includes/pinterest.php` under pluginmappen.
- Navngiv Python-værktøjer og funktioner med snake_case og konstanter med store bogstaver, som i `tools/mcp_rest.py`. Testfiler følger `tools/test_*.py` eller `tools/wp_*_e2e.py`.
- Sideafgrænset JavaScript ligger i `plugins/steamgears-autopilot/assets/pages/`. Brug lokale camelCase-navne i JS, som `syncBoardSetting()` i `assets/pages/pinterest-keys.js`, og behold eksisterende DOM-id'er og REST-kontrakter ved ændringer.

## Code Style

- Skriv dokumentation og commits på dansk med etablerede engelske fagtermer. Bevar eksisterende UI- og kodekonventioner i det modul, der ændres.
- Følg WordPress-API'ernes konventioner ved hooks, escaping og SQL. Brug typed PHP-signaturer hvor modulet gør det. `AGENTS.md` angiver PHP 8.2+-kompatibilitet for ændringer. Den eksisterende kompatibilitetsmatrix i `.github/workflows/plugin-ci.yml` tester PHP 8.0–8.5.
- Kør `php -l` efter ændringer af PHP og `php plugins/tests/smoke.php` for pluginnet. `tools/fejlscan.py` kontrollerer bl.a. plugin-includes, symbolreferencer, zip-filer, patch notes-relateret versionskonsistens og dokumentindeks. Brug testmønstret i `TESTING.md`.
- Shellværktøjer starter med et eksplicit shebang og håndterer fejlkoder. `tools/natlige-vaern.sh` bruger `set -uo pipefail` med individuel registrering af exitstatus, så et fejlet værn ikke skjuler resten af resultaterne.

## Import Organization

- Pluginets bootstrap i `plugins/steamgears-autopilot/steamgears-autopilot.php` bruger `require_once __DIR__ . '/includes/…'`. Placér et include før dets forbrugere, og registrér det i bootstrap. Behold `ABSPATH`- og dobbeltindlæsningsværnet.
- Standardbiblioteksimporter står samlet i Python-værktøjerne. Interne imports følger derefter, fx `from gsd_manager import queue` i `tools/test_gsd_manager.py`.
- Brug eksplicitte filstier og WordPress' enqueue-funktioner. `plugins/steamgears-autopilot/includes/assets.php` er indgangen for admin-assets, og scripts som Pinterest-kontrollerne er bundet til deres visning.

## Error Handling

- Tjek capability og nonce ved privilegerede AJAX- og adminformhandlinger. Sanitér input, escap output efter HTML-kontekst og brug parameterbinding til brugerafhængige SQL-værdier. Pinterest-handleren i `plugins/steamgears-autopilot/includes/pinterest.php` bruger `current_user_can('manage_options')`, `check_ajax_referer()` og `wp_send_json_error()`.
- Brug `WP_Error` i domænelaget og lad handleren vælge statuskode og svarformat. Se `plugins/steamgears-autopilot/includes/abilities.php` for parametre i `$wpdb->prepare()` og `includes/mcp-tools.php` for WordPress Abilities med `permission_callback`.
- Bevar gemte værdier, når en formular kun indsender et udsnit. `SGAP_Settings::only_posted()` afgrænser opdateringen til felter i requesten. Pinterest-kortet synkroniserer sit AJAX-resultat med boardfeltet i hovedformularen, så en efterfølgende gemning af Publishing respekterer det.
- Værktøjer skal skelne valideringsfejl, ufuldstændig adgang og udført ændring via resultat eller exitkode. `projektstatus.py` bruger validering før skrivning og kontrol efter atomisk erstatning.

## Logging

- Brug `SGAP_Diagnostics::log()` i `plugins/steamgears-autopilot/includes/diagnostics.php` til pluginfejl med afgrænset, relevant kontekst. Hold credentials, rå headers og fulde payloads ude af loggen.
- `tools/natlige-vaern.sh` afgør bestået/fejlet via exitstatus, opbevarer værnenes log hver for sig og viser afkortede uddrag ved fejl. Negative selftest-fixtures kan med vilje udskrive en fejltekst.

## Comments

- Forklar kontrakter og overraskende begrænsninger, fx hvorfor en separat PHP-fil er nødvendig for duplicate-load-værnet i pluginets bootstrap, eller hvorfor boardfeltets aktuelle værdi synkroniseres i `plugins/steamgears-autopilot/assets/pages/pinterest-keys.js`.
- Arbejdsregler i `AGENTS.md` og `tools/fejlscan.py` dækker uafsluttede markører i PHP. Brug roadmap eller plan til udestående opgaver. Store dokumentationsbeslutninger hører i `docs/`. Indeksér ny viden i `docs/library/README.md` og render PDF via `tools/md_to_pdf.py`.

## Function Design

- Placér validering ved inputgrænsen og kald en testbar metode med færdige parametre. `SGAP_Pinterest` holder WordPress' AJAX-adapter adskilt fra boardvalg, tokenhåndtering og verifikation.
- Genbrug optionnavne, eventnavne og responsfelter. Bevar eksisterende REST- og ability-kontrakter, når adminvisninger udfases. `plugins/tests/cc-bridge-contract.php` er et eksempel på kontraktdækning.
- Brug write/verify-sekvens med backup før ændring af eksisterende filer. `projektstatus.py` viser atomisk skrivning med midlertidig fil, `os.replace()`, lås og efterkontrol.

## Module Design

- Byg pluginfunktioner som afgrænsede `SGAP_*`-klasser i `includes/`, en admin-side i den eksisterende sidestruktur og sidebundet JS i `assets/pages/`. Versionsheader, `SGAP_VERSION` og øverste note i `plugins/steamgears-autopilot/CHANGELOG.md` ændres i samme commit ved en ny version.
- Zip og SHA-256 bygges via `tools/release.py --build-zip` til GitHub Releases. `.github/workflows/plugin-ci.yml` sammenligner udpakningen med plugin-kilden. `plugins/` indeholder kildekoden.
- `projektstatus.json` er kilden til beregnet status. Brug `projektstatus.py --update` til genererede AUTO-blokke. `tools/commit_check.py` kontrollerer i hook og CI, at committen bærer Modul, Før, Efter, Δ og Grundlag. Brug `ingen ændring` ved et pas uden ændret projektmåling.

---

*Konventionsanalyse: 2026-12-13*
<!-- refreshed: 2026-12-13 -->
