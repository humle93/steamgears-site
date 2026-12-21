---
last_mapped_at: 2026-12-21
---
<!-- refreshed: 2026-12-21 -->
# Kodekonventioner

**Analysis Date:** 2026-12-21

Dokumentet beskriver de mønstre, der faktisk bruges i den nuværende kilde. Repoets arbejdsregler står i `AGENTS.md`; pluginversionen, som denne gennemgang så i `plugins/steamgears-autopilot/steamgears-autopilot.php`, er `7.120.9`.

## Sprog og filstruktur

- Teknisk dokumentation og commits er normalt på dansk med engelske API-, kode- og produkttermer. Kodekommentarer og brugerrettet plugin-tekst er blandet dansk/engelsk; behold det lokale moduls eksisterende sprog.
- WordPress-pluginets bootstrap ligger i `plugins/steamgears-autopilot/steamgears-autopilot.php`, domænemodulerne i `plugins/steamgears-autopilot/includes/`, valgfri Cirla-kode i `plugins/steamgears-autopilot/modules/cirla/`, og sideafgrænset admin-JavaScript/CSS i `plugins/steamgears-autopilot/assets/`.
- Deploybare mu-plugins ligger både i `mu-plugins/` og `wordpress/mu-plugins/`; ændr den placering, som den konkrete deploy- eller designkontrakt refererer til.
- Repository-værktøjer ligger i `tools/`. Python-testmoduler ligger ved siden af værktøjerne som `tools/test_<emne>.py`; WordPress-E2E følger `tools/wp_*_e2e.py`.

## Navngivning

- Plugin-klasser bruger `SGAP_`-præfikset, fx `SGAP_Pinterest`, `SGAP_Settings` og `SGAP_Operations`. Klassefiler er kebab-case, fx `plugins/steamgears-autopilot/includes/channel-health.php`.
- PHP-metoder, lokale variabler, WordPress-options, cron-hooks, AJAX-actions og transients bruger snake_case med `sgap_` som namespace-præfiks for pluginets offentlige nøgler, fx `sgap_publish_tick` og `sgap_cirla_enabled`.
- PHP-konstanter er typisk uppercase med pluginpræfiks, fx `SGAP_VERSION`, `SGAP_PATH` og modulkonstanter. Bevar eksisterende konstanter ved versions- eller modulændringer.
- Python-filer, funktioner og variabler bruger snake_case; konstanter er uppercase. Testfiler og testklasser følger Python `unittest`-navngivning, ikke pytest fixtures.
- JavaScript i `plugins/steamgears-autopilot/assets/pages/` bruger lokale camelCase-navne som `syncBoardSetting()`. Bevar eksisterende DOM-id'er, AJAX-actions, REST-ruter og responsfelter, fordi de er kontrakter mellem PHP og browseren.
- Dateret research bruger `<emne>-<dato>.md` i `docs/library/` og samme basename for eksporten i `reports/`.

## PHP-stil og modulmønstre

- PHP-filer starter med `<?php` og WordPress-pluginfiler beskytter direkte adgang med `if (!defined('ABSPATH')) exit;` eller den ækvivalente lokale stil. Nyere site-mu-plugins bruger ofte WordPress' mellemrumstunge stil; pluginets ældre moduler er mere kompakte. Match filens eksisterende stil frem for at reformere et helt modul.
- Autopilot-moduler er primært statiske `SGAP_*`-klasser i `includes/`. Modulet registreres med `::init()` fra `plugins/steamgears-autopilot/steamgears-autopilot.php`; nye includes skal placeres før de klasser, der bruger dem.
- Bootstrappen bruger eksplicitte `require_once __DIR__ . '/includes/...';`. Bevar rækkefølgen og dobbeltindlæsningsværnet omkring `SGAP_VERSION`; PHP deklarerer top-level-klasser før resten af filen udføres.
- Admin- og REST-indgange skal være tynde adaptere. Placér validering og domænelogik i en testbar metode eller modul, og genbrug fælles routing, settings, queue-, audit- og channel-adaptere i stedet for at opfinde en parallel vej.
- Nye frontend-assets skal registreres gennem `plugins/steamgears-autopilot/includes/assets.php` og begrænses til relevante admin-sider. Sidekode hører i den tilsvarende fil under `assets/pages/`.
- Databaseændringer hører til installations-/upgrade-logikken i `plugins/steamgears-autopilot/includes/core.php`, med `dbDelta()` til custom tables og WordPress' Options-/Transients-API til options/state.

## Input, sikkerhed og output

- Privilegerede admin- og AJAX-handlere skal kontrollere capability og nonce, typisk `current_user_can('manage_options')` plus `check_ajax_referer()` eller `wp_verify_nonce()`.
- Sanitér input ved grænsen med WordPress-funktioner som `sanitize_text_field()` og valider enum-, ID-, URL- og filsti-input særskilt. Escape output efter kontekst med `esc_html()`, `esc_attr()`, `esc_url()` eller `esc_textarea()`.
- Brug `$wpdb->prepare()` til variabel SQL, og brug de eksisterende queue-, operations- og adaptermetoder til stateændringer. Bevar REST/Ability-kontrakter og feltnavne, også når en adminvisning ændres.
- Filer, uploads og eksterne URL'er skal kontrolleres før læsning eller upload. Eksempelvis afviser YouTube- og billedkode usikre paths før netværkskald.

## Fejlhåndtering og logning

- Domænelogik og adapters returnerer `WP_Error` med stabil domænekode og en brugerforståelig besked. Handlers vælger derefter HTTP-status, redirect eller `wp_send_json_error()`.
- Python- og shell-værktøjer skal skelne valideringsfejl, manglende credentials/miljø og udført ændring gennem exitkode og en kort diagnosticering. `set -euo pipefail` bruges i scripts, men flertrinsværn registrerer bevidst hver exitkode, så senere checks stadig kan køre.
- Brug `SGAP_Diagnostics::log()` og auditlaget i `plugins/steamgears-autopilot/includes/diagnostics.php` og `plugins/steamgears-autopilot/includes/audit.php` til plugin-driftsfejl. Log ikke credentials, rå authorization headers eller fulde eksterne payloads.
- Fejl ved tokenrotation skal være eksplicitte: en roterbar refresh-token må ikke fastlåses i en `wp-config.php`-konstant, som serveren ikke kan overskrive. Koden i `plugins/steamgears-autopilot/includes/pinterest.php`, `instagram.php`, `facebook.php` og `mcp-auth.php` viser dette mønster.
- Ved filbaserede eller genererede dokumenter bruges write/verify-sekvens med midlertidig fil, atomisk `os.replace()`, lås og backup, som i `projektstatus.py`. Skriv ikke direkte til en genereret AUTO-blok.

## Konfiguration og secrets

- Lokal konfiguration dokumenteres i `.env.example`; `.env`, `steamgears_auth.json`, `.secrets/`, tokenfiler og nøgler er ignoreret af `.gitignore` og må ikke committes. CI bruger de tilsvarende GitHub Actions-secrets.
- Python læser konfiguration fra `os.environ`/`os.getenv()` med sikre, dokumenterede defaults. Se fx `tools/mcp_rest.py`, `tools/mcp_oauth.py`, `tools/niche_scanner.py` og `tools/wp_e2e_env.py`.
- WordPress-pluginets ikke-hemmelige defaults samles i `SGAP_Install::DEFAULTS` i `plugins/steamgears-autopilot/includes/core.php`. Hemmelige settings er registreret særskilt og vises ikke tilbage; `SGAP_Settings` kan lade en `SGAP_*`-konstant i `wp-config.php` overskrive en databaseværdi.
- Brug `wp-config.php`-konstanter til statiske secrets, hvor rotation ikke kræves. Roterende refresh-tokens skal gemmes i pluginets database-option, ellers skal koden afvise opsætningen i stedet for at lade en ny token gå tabt.
- `projektstatus.json` er kildedata for status; `docs/projektstatus.md` og daglige briefs er genererede views. Versionsheader, `SGAP_VERSION`, changelog og releasepakke skal holdes konsistente, og zip/checksum bygges af `tools/release.py`.

## Kommentarer og vedligeholdelse

- Kommentér kontrakter, sikkerhedsgrunde og overraskende begrænsninger, ikke hver enkelt åbenlys linje. Gode eksempler findes i bootstrappen, `plugins/steamgears-autopilot/includes/operations.php` og `tools/natlige-vaern.sh`.
- Brug ikke uafsluttede `TODO`-/placeholder-markører som erstatning for en planlagt implementering; repoets fejlscan og releaseværn leder efter sådanne fejltyper.
- Før en ny konvention indføres, søg efter den tilsvarende eksisterende kontrakt i bootstrap, adapter, test og workflow. Små ændringer, der bevarer hooks, optionnavne, REST-felter og releaseformat, er den sikre integrationsenhed.

---

*Konventionsanalyse: 2026-12-21*  
*Refreshed: 2026-12-21*
