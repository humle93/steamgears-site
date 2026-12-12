---
last_mapped_commit: 9fd68aed8a25747b0d008d2ed129da877f8b61d7
last_mapped_at: 2026-12-13
---
<!-- refreshed: 2026-12-13 -->
# Arkitektur

**Analysis Date:** 2026-12-13

## Systemoversigt

```text
Admin, REST/MCP og cron                        GitHub Actions / lokal CLI
          │                                               │
WordPress hos Simply                              Status, audit og release
          │                                               │
Steamgears Autopilot + mu-plugins                 projektstatus.json, docs, reports
          │                                               │
WP-tabeller/options og eksterne API'er     ◀──  release-zip + SHA-256
```

Kortet dækker de trackede filer i `steamgears-site` ved `9fd68ae`. Autopilot-kilden
er version `7.119.4`, som fremgår af `plugins/steamgears-autopilot/steamgears-autopilot.php`.
Installation og aktivering på hvert WordPress-site har deres egen livscyklus.

## Komponentansvar

| Komponent | Ansvar | Kilde |
| --- | --- | --- |
| Autopilot-bootstrap | Guard mod dobbelte kopier, eksplicit indlæsning, init-kald og valgfri Cirla | `plugins/steamgears-autopilot/steamgears-autopilot.php` |
| WordPress-kerne i pluginnet | DB-migrationer, options, tracking, kø, REST og admin-handlere | `plugins/steamgears-autopilot/includes/core.php` |
| Generation og redaktion | Provider-routing, kildeudvalg, kladder og godkendelsesverdict | `plugins/steamgears-autopilot/includes/generator.php`, `plugins/steamgears-autopilot/includes/editor.php` |
| Afsendelse | Hent planlagte køposter og send dem via kanaladapter eller Publer. RSS har egen feed-rute | `plugins/steamgears-autopilot/includes/publer.php`, `plugins/steamgears-autopilot/includes/direct.php`, `plugins/steamgears-autopilot/includes/rss.php` |
| Admin og frontend | Menu, sideafhængige assets, site-design og mu-plugins | `plugins/steamgears-autopilot/includes/admin-menu.php`, `plugins/steamgears-autopilot/includes/assets.php`, `wordpress/mu-plugins/`, `css/` |
| Command Center-bro | Parring, SSO, snapshot, idempotente operationer og draft-first nicheplaner | `plugins/steamgears-autopilot/includes/cc-pair.php`, `plugins/steamgears-autopilot/includes/command-center.php`, `plugins/steamgears-autopilot/includes/operations.php`, `plugins/steamgears-autopilot/includes/niche-deploy.php` |
| Styring og dokumentation | Beregning og historik, PDF'er og GSD-planer | `projektstatus.py`, `projektstatus.json`, `tools/md_to_pdf.py`, `.planning/STATE.md` |

## Overordnet mønster

Autopilot er et WordPress-plugin med statiske `SGAP_*`-klasser som
funktionsmoduler. WordPress-hooks er forbindelsen fra request, admin eller
scheduler til modulerne. Repoet kombinerer kildekode, deploybare assets og
værktøjer til drift og release. WordPress-kernen og produktionsdatabasen
forvaltes på hosten. Command Center er en separat tjeneste med en kontrakt på
plugin-siden, se `docs/command-center-kilde.md`.

## Lag

- **Indgange.** PHP-bootstrap, `admin_post_*` og `wp_ajax_*`, `sgap/v1` REST og
  WordPress Abilities. Brug `plugins/steamgears-autopilot/includes/core.php`,
  `plugins/steamgears-autopilot/includes/abilities.php` og
  `plugins/steamgears-autopilot/includes/mcp-tools.php` til at finde registrering og tilladelse.
- **Applikationslogik.** Generation, indholdsarbejde, sikker kødannelse og rapportering
  ligger i `plugins/steamgears-autopilot/includes/`. Kanalernes API-detaljer ligger
  i deres respektive adaptere. Brug de eksisterende adaptere til validering,
  oversættelse af felter og håndtering af svar.
- **State og planlægning.** `SGAP_Install`, `SGAP_Settings` og `SGAP_Queue`
  deler WordPress-options og tabeller defineret i `plugins/steamgears-autopilot/includes/core.php`.
  `SGAP_Scheduler` i `plugins/steamgears-autopilot/includes/scheduler.php` vælger
  Action Scheduler, hvis tilgængelig og aktiveret, ellers WP-Cron.
- **Driftsværktøjer.** Python-, shell- og CI-indgange udfører audits,
  release-kontrol, verifikation og databasedrill. Start i
  `tools/natlige-vaern.sh` og `.github/workflows/` for orkestreringen.

## Dataflow

### Primær vej fra kilde til planlagt publicering

1. `SGAP_Generator::run()` vælger WordPress-indhold via `pick()`, herunder
   prioriterede kilder og cooldown. Generering kører ved cron eller manuelt.
   Se `plugins/steamgears-autopilot/includes/generator.php`.
2. `SGAP_AI::chat_completions()` sender tekstkald til den valgte provider, se
   `plugins/steamgears-autopilot/includes/openrouter-free.php` og
   `plugins/steamgears-autopilot/includes/mwapi.php`. `SGAP_Generator::stop_reason()`
   forhindrer fortsat batchforbrug ved kredit- eller nøgleafvisning.
3. `write_for()` bruger redaktionsverdict, hvis redaktørfunktionen er aktiveret.
   Kladder kan godkendes via `SGAP_Queue::from_draft()`. Godkendte resultater
   kan køsættes automatisk, når generationen kører i konfigureret full-auto.
   Kampagneagenten og Cirla gemmer kladder. Se
   `plugins/steamgears-autopilot/includes/campaign-agent.php` og
   `plugins/steamgears-autopilot/modules/cirla/class-cirla.php`.
4. `SGAP_Queue::add()` anvender kvalitets-, duplikat- og kalenderregler frem
   mod den planlagte udgivelse. `SGAP_Queue::claim()` koordinerer hentning til
   afsendelse. Ruter til køen genbruger køklassen i
   `plugins/steamgears-autopilot/includes/core.php`.
5. Udgivelse følger kanal- og modevalget i
   `plugins/steamgears-autopilot/includes/publer.php`,
   `plugins/steamgears-autopilot/includes/direct.php` eller
   `plugins/steamgears-autopilot/includes/rss.php`. Kanalens preflight bor i
   `plugins/steamgears-autopilot/includes/preflight.php`.

### Command Center og gentagelige operationer

1. `SGAP_CC_Pair` håndterer parring og afparring over
   `plugins/steamgears-autopilot/includes/cc-pair.php`. Plugin-indgangen
   registrerer et separat SSO-link i
   `plugins/steamgears-autopilot/includes/command-center.php`.
2. Browserens admin-guard validerer capability og nonce, og
   `SGAP_CC::login()` omdirigerer til tjenesten med en signeret billet.
   Dashboardets nøglelink vælger den på forhånd tilladte destinationsfane.
3. REST-operationer får en genkendelig identitet via `SGAP_Operations`.
   `SGAP_Niche_Deploy` rapporterer en plan ved dry-run og registrerer
   gennemførte kladdeoperationer med et afgrænset rollback. Se
   `plugins/steamgears-autopilot/includes/operations.php` og
   `plugins/steamgears-autopilot/includes/niche-deploy.php`.

### Pinterest-forbindelse

Admin starter OAuth fra Settings → Keys, og callbacken kontrollerer state
knyttet til den aktuelle administrator. `SGAP_Pinterest` vælger API-miljø,
gemmer roterede tokens under lås og serverer et pagineret boardvalg. Et
gemt board synkroniseres til hovedformularen med
`plugins/steamgears-autopilot/assets/pages/pinterest-keys.js`. Serverkoden
ligger i `plugins/steamgears-autopilot/includes/pinterest.php`.

### Projektstatus og release

`projektstatus.py` validerer og beregner `projektstatus.json`, låser og
skriver statusdokumentets AUTO-regioner atomisk med backup. GitHub Actions
kører samme kontrol via `.github/workflows/projektstatus.yml`.
`tools/release.py` pakker pluginnet deterministisk med SHA-256, og
`.github/workflows/release.yml` publicerer zip og checksum. Pluginets updater
henter release-metadata og verificerer checksum før installation, se
`plugins/steamgears-autopilot/includes/updater.php`.

## Centrale abstraktioner

- `SGAP_Queue` indkapsler tidspunkt, aflevering, claim og køtilstand.
  `SGAP_Quality`, `SGAP_Preflight` og `SGAP_Duplicate` dækker forskellige
  kontroller før afsendelse. De tilsvarende filer ligger i
  `plugins/steamgears-autopilot/includes/`.
- `SGAP_Site` samler siteafhængige presets og kontekst.
  Se `plugins/steamgears-autopilot/includes/site.php`.
- `SGAP_Operations` genbruger resultater for et tidligere operation-ID.
  Brug den fælles kontrakt i `plugins/steamgears-autopilot/includes/operations.php`
  for muterende Command Center-operationer.
- `SGAP_Assets` vælger admin-assets pr. skærm i
  `plugins/steamgears-autopilot/includes/assets.php`.

## Indgangspunkter

- WordPress indlæser `plugins/steamgears-autopilot/steamgears-autopilot.php`.
  Aktiverings- og deaktiveringshooks registreres af
  `plugins/steamgears-autopilot/includes/core.php`. WordPress kalder
  `plugins/steamgears-autopilot/uninstall.php` ved afinstallation.
- `plugins/steamgears-autopilot/includes/abilities.php` og
  `plugins/steamgears-autopilot/includes/mcp-tools.php` udstiller evner via
  WordPress, hvor Abilities API er tilgængelig. CLI-værktøjer og MCP-klienter
  kan også have separate indgange, se `tools/mcp_rest.py` og `docs/mcp-auth.md`.
- `mu-plugins/sga-season.php` tilføjer sæson-CSS på frontend.
  `wordpress/mu-plugins/sga-design-system.php` er en separat deploybar
  designmodulfil. Trigger og aktivering følger hostens mu-plugin-placering.

## Arkitekturbegrænsninger

- Requests og cron-jobs kan overlappe. Brug `SGAP_Queue::claim()` for køarbejde
  og Pinterest-modulets fælles tokenlås for roterende OAuth-oplysninger.
- Bootstrap er eksplicit ordnet. Verificér indlæsning og hooks, når en klasse
  tilføjes i `plugins/steamgears-autopilot/steamgears-autopilot.php`.
- Versionen i kilden og en aktiv produktionsversion er hver sin måling.
  Live-gates står i `.planning/STATE.md` og faseverifikationen.
- Cirla registreres kun, når `sgap_cirla_enabled` er `yes`.

## Mønstre der giver problemer

- **Skrive status i Markdown.** Automatisk regenerering og drift-check bruger
  `projektstatus.json`. Ændr målingen i kilden og kør `projektstatus.py`.
- **Udgivelse uden godkendelsesvej.** Nye ideer og ekstern nicheudrulning
  bruger en kladdevej. Direkte køindgang er en særskilt driftsfunktion.
  Genbrug mønstret i `plugins/steamgears-autopilot/includes/niche-deploy.php`.
- **Direkte kald til en AI-provider fra en ny tekstfunktion.** Fælles routing
  samler provider-valg og fejlklassifikation. Brug
  `SGAP_AI::chat_completions()` i `plugins/steamgears-autopilot/includes/generator.php`.

## Fejlhåndtering

Handlers og adaptere formidler fejl som `WP_Error` med domænekode og
eventuelle statusdata. Køarbejde registrerer tilstand og fejl gennem kø- og
kanalmodulerne. `SGAP_Diagnostics` og `SGAP_Alerts` samler driftsvisning og
varsler, se `plugins/steamgears-autopilot/includes/diagnostics.php` og
`plugins/steamgears-autopilot/includes/alerts.php`.

## Tværgående hensyn

- **Logning:** Brug auditlagets hændelser og opbevar credential-værdier uden
  for log og rapport. Se `plugins/steamgears-autopilot/includes/audit.php`.
- **Validering:** Genbrug WordPress-sanitization og output-escaping ved
  indgangene, og `$wpdb->prepare()` ved parametriserede opslag.
- **Adgang:** Capability og nonce beskytter relevante admin-handlinger.
  REST og Abilities har deres egne permission callbacks.
  Se `plugins/steamgears-autopilot/includes/core.php`,
  `plugins/steamgears-autopilot/includes/abilities.php` og `docs/mcp-auth.md`.

---

*Arkitekturanalyse: 2026-12-13*
