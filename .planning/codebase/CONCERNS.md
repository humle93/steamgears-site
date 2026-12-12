---
last_mapped_commit: 9fd68aed8a25747b0d008d2ed129da877f8b61d7
last_mapped_at: 2026-12-13
---
# Risici og teknisk gæld

**Analysis Date:** 2026-12-13
<!-- refreshed: 2026-12-13 -->

Kortlægningen bygger på den trackede kilde ved `9fd68ae`. Release-, CI- og driftsmålinger er daterede.

## Teknisk gæld

**Release, plangrundlag og liveversion**
- Kildens pluginversion er `7.119.4`, den seneste GitHub-release var `v7.119.3` ved målingen, og GSD-fase 3 bruger fortsat `7.119.0` som preflight-baseline. Den lokale pakke og release-værnene blev verificeret for `7.119.4`. Et offentligt, uautoriseret snapshot giver HTTP 401 og afslører derfor ikke den installerede version.
- Registrér kilde, release og autentificeret liveversion særskilt for hvert site. Et grønt pakkecheck verificerer hverken installationen, administratorskærmene eller Command Center-broen.
- Kilder: `plugins/steamgears-autopilot/steamgears-autopilot.php`, `plugins/steamgears-autopilot/CHANGELOG.md`, `tools/release.py`, `.github/workflows/release.yml`, `.planning/phases/03-plugin-live-og-cc-bro/03-VERIFICATION.md`.

**Sporing af affiliateklik**
- Trackeren knytter `/go/<id>/` til et numerisk kø-ID. Relaunchens eksterne affiliate-links har brug for deres egne målbare tracking-ID'er. Afprøv attribution og linkattributter, hvis der indføres navngivne redirects.
- Kilder: `plugins/steamgears-autopilot/includes/core.php`, `.planning/phases/04-passive-income-relaunch/04-01-PLAN.md`.

## Kendte fejl

**En afbrudt Pinterest-fornyelse kan efterlade en hængende lås**
- OAuth-udveksling, fornyelse og frakobling bruger samme WordPress-option som lås. Udløbstidspunktet gemmes i optionen, mens en senere operation kontrollerer, om optionen findes. Hvis PHP-processen afbrydes, før oprydningen i `finally` kører, kan næste operation derfor kræve manuel oprydning.
- Bekræft, at ingen aktiv worker holder låsen, før oprydning. En fremtidig rettelse bør bevare atomisk låsning og have en regressionstest for ejerskab og udløb.
- Kilder: `plugins/steamgears-autopilot/includes/pinterest.php`, `plugins/steamgears-autopilot/CHANGELOG.md`, `plugins/tests/pinterest.php`.

## Sikkerhedsforhold

**Backup-øvelsens 31-dagesfrist er overskredet**
- Seneste verificerede produktionsøvelse er fra 2026-11-09. Den gendannede 269 tabeller på 6 sekunder med nul rækkeafvigelser, mangler og rester. Ved kortlægningen var øvelsen 34 dage gammel. CI sprang selve øvelsen over, fordi de fire database-secrets manglede, og fristkontrollen fejlede.
- Fixture-workflowet kører mod en midlertidig MySQL-database og afprøver kæden. Genoprettelse af produktionsgaten kræver en autoriseret produktionsøvelse via CI eller MCP, en ny rapport og godkendt frist-, paritets-, oprydnings- og RTO-kontrol. Hold RTO under 300 sekunder.
- Kilder: `reports/db-drill-history.json`, `tools/db_drill_check.py`, `tools/db_drill_ci.py`, `tools/wp_db_drill.py`, `.github/workflows/backup-doelse.yml`, `.github/workflows/backup-doelse-bevis.yml`.

**Roterende adgang til Novamira**
- Seneste kontrollerede CI-kørsel havde ingen refresh-secret og sprang fornyelse og live-måling over. Live-aflæsning af deployment, REST-indstillinger og rolle kræver en gyldig autoriseret session. Fornyelsesflowet skal kunne gemme den nye refresh-token, inden det fortsætter til måling.
- Kilder: `.github/workflows/novamira-keepalive.yml`, `tools/mcp_keepalive.py`, `tools/live_state.py`, `docs/mcp-auth.md`, `reports/novamira-keepalive-status.json`.

## Ydelse

**Planlagte publiceringer afhænger af schedulerens driver**
- Scheduler-adapteren vælger Action Scheduler, hvis den findes, og falder ellers tilbage til WP-Cron. Lav trafik eller cache kan forsinke publicering, og `DISABLE_WP_CRON` kræver et fungerende host-cron. Publiceringsjobbet er planlagt hvert kvarter. Site Health markerer det som kritisk ved mindst 30 minutters forsinkelse.
- Mål faktisk køforsinkelse og næste kørsel i Site Health eller scheduleroversigten, før en forsinkelse tilskrives en kanals API.
- Kilder: `plugins/steamgears-autopilot/includes/scheduler.php`, `plugins/steamgears-autopilot/includes/automation.php`.

## Skrøbelige områder

**Command Center-broen og bagudkompatibilitet**
- Den autoriserede livekæde omfatter snapshot, SSO-landing, prioriteringer, deploy-requests og operationer. Site-sidens E2E kan validere WP-kontrakten. En kørende produktionsinstans af Command Center kræves for at verificere den samlede kæde.
- Bevar kompatible felter som `site_url` og `request_id`. Brug kontrakttesten og et autoriseret livecheck af en enkelt operation eller deploy-request, før P41, P47, P9.8 og P33 bedømmes.
- Kilder: `plugins/steamgears-autopilot/includes/core.php`, `plugins/steamgears-autopilot/includes/command-center.php`, `plugins/steamgears-autopilot/includes/deploy-requests.php`, `plugins/tests/cc-bridge-contract.php`, `tools/wp_deploy_requests_e2e.py`, `.planning/phases/03-plugin-live-og-cc-bro/03-01-PLAN.md`.

## Skaleringsgrænser

**Afgrænset historik for Command Center-operationer**
- WordPress gemmer maksimalt 100 operationer i én ikke-autoloadet option og filtrerer poster, der er ældre end syv dage. En ældre kvittering kan derfor være væk før dag syv, hvis der er mere end 100 nyere operationer.
- Tilpas klientens genforsøg og afstemning efter begge grænser. Mål volumen og krav til retention, før lagringen udvides.
- Kilder: `plugins/steamgears-autopilot/includes/operations.php`, `plugins/tests/cc-bridge-contract.php`.

## Afhængigheder i risiko

**GitHub-release og eksterne platforme**
- Selvopdateringen afhænger af et tilgængeligt `releases/latest` og den offentliggjorte ZIP og sidecar-checksum. Et API- eller assetproblem kan blokere opdatering. Updateren viser en fejl og afbryder ved ugyldig eller manglende checksum.
- Pinterest, direkte kanaler og AI har uafhængige rettigheder og tokenlivscyklusser. Pinterest OAuth har særskilte Sandbox- og Production-forløb. En fungerende kode- eller mocktest kan ikke bekræfte en konkret kontos scopes.
- Kilder: `plugins/steamgears-autopilot/includes/updater.php`, `plugins/steamgears-autopilot/includes/pinterest.php`, `plugins/steamgears-autopilot/CHANGELOG.md`, `docs/mcp-auth.md`.

## Manglende forudsætninger for drift

- **Relaunch R4/R5** kræver adgang til Awin, Amazon Associates, Search Console og GA4 samt Pinterest-scope og billednøgle. Følg kriterierne i `.planning/phases/04-passive-income-relaunch/04-01-PLAN.md`.
- **Forum F6** kræver godkendt liveaktivering af forum-siden og verifikation af Spor A med manuel UTM-deling. Spor A kræver ingen Reddit script-app. Se `.planning/phases/05-forum-og-reddit/05-01-PLAN.md`.
- **Miljø S5** kræver fortsat afklaring af staging, DKIM/DMARC, backup-politik, branch protection og CI-forbindelsen til databasen. Se `.planning/phases/06-miljoe-server-og-sandbox/06-01-PLAN.md`.
- **Brygguiden BG3** har 0 af 39 artikler med registreret udvalgt billede. **Cirla C7** er en ejerafhængig genaktivering med et 24-timers verifikationsvindue. Se `projektstatus.json` og `.planning/phases/07-cirla-c7-overvaagning/07-01-PLAN.md`.

## Huller i testdækningen

- **Høj prioritet** · Pinterest OAuth-tilslutning, Sandbox API og mindst ét godkendt kontoforløb kræver liveverifikation pr. miljø. Se `plugins/tests/pinterest.php` og `plugins/steamgears-autopilot/CHANGELOG.md`.
- **Høj prioritet** · P41, P43–P46, P47, P9.8 og P33 mangler fuld fase 3-verifikation i det autoriserede liveforløb. De lokale HTTP- og smoke-tests dækker dele af adfærden, herunder nøglekort, OpenRouter og deploy-requests. Se `plugins/tests/keys.php`, `plugins/tests/channel-setup-all.php`, `tools/wp_cc_keys_e2e.py`, `tools/wp_openrouter_e2e.py`, `tools/wp_deploy_requests_e2e.py` og `.planning/phases/03-plugin-live-og-cc-bro/03-VERIFICATION.md`.
- **Høj prioritet** · Den isolerede MySQL-fixture kan opdage regressionsfejl i databaseøvelsen. En gyldig produktionsrapport skal stadig vise paritet, oprydning og RTO mod det aktuelle miljø. Se `.github/workflows/backup-doelse-bevis.yml` og `reports/db-drill-history.json`.

---

*Risikoanalyse: 2026-12-13*
