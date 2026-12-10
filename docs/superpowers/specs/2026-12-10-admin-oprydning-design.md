# Design — Steamgears Autopilot: admin-oprydning (status + indstillinger)

**Dato:** 10/12 2026 · **Plugin-version ved start:** 7.115.1 · **Status:** udkast til ejerens godkendelse
**Gennemlæst af:** builder-check 10/12 (svar indarbejdet; agentens valg står i §7)

## 1. Hvorfor

Ejeren åbner kun Steamgears i WP-admin for at se **statusbjælken** (pillerne øverst på Overview). Resten —
19 menupunkter, ~20 kort på Overview, 452 linjer CSS skrevet lag på lag — opleves som »håbløst rodet, grimt
og gammeldags«. Autopilot og full-auto er tændt; pluginnet kører sig selv. Admin-fladen skal afspejle det:
et sted at se at alt kører, og et sted at skifte nøgler og indstillinger.

Siden 2/12 2026 er butikken lukket og WooCommerce fjernet. Visninger af *orders*, *revenue*, *conversions*
og ROI viser altid 0 og er rester.

## 2. Mål, ikke-mål, anti-mål

**Mål**
- Menuen *Steamgears* har **to** synlige punkter: **Status** og **Settings** (+ Setup kun mens den er ufærdig).
- Statussiden viser statusbjælken, en handlingsliste (kun når noget kræver ejeren) og én linje 30-dages-tal.
- Butiksrester i **admin-visningerne** og i **AI-prompterne** er slettet i koden, ikke kun skjult.
- Ét nyt, lille stylesheet til Status og Settings i en rolig mørk messing-stil.

**Ikke-mål**
- Motoren røres ikke: kø, generator, kanaler, evergreen, full-auto, cron, Command Center-koblingen,
  forum/Reddit-backend og self-updateren kører uændret.
- **REST- og ability-kontrakter ændres ikke.** Command Centers kilde ligger i `humle93/command-center` og kan
  ikke læses herfra (403), så ingen nøgle fjernes fra `/snapshot`, `/stats` eller abilities — se §5.6.
- Ingen ændring af datamodel: tabeller (inkl. `sgap_etsy_orders`), kø-kolonner og REST-ruten
  `POST /sgap/v1/etsy/orders` bliver. Oprydning af dem er en mulig senere roadmap.
- Ingen sletning af funktioner bag skjulte sider (Content Studio, AI Chat, Campaigns, Forum, Tools …).

**Anti-mål** (fejl selv hvis det »virker«)
- En eksisterende `admin.php?page=sgap-*`-adresse, et OAuth-tilbagekald, en alarm-mail eller en notice
  giver en død side. (`sgap-etsy` omdirigeres til Status.)
- En gemt indstilling nulstilles fordi feltet forsvandt fra formularen.
- Statussiden siger »alt kører« uden at nævne hvad der er tjekket.
- Autopilot-adfærd ændrer sig ud over det ene bevidste punkt i §5.5 (coach-advarslerne).

## 3. Sådan virker det i dag (relevant for bygningen)

- `SGAP_Admin::PAGES` (`includes/core.php`) registrerer Settings, Queue, AI Drafts, Campaigns, Etsy, Reports,
  Evergreen, Full Auto. Øvrige sider registreres af egne klasser (`SGAP_Setup` → `sgap-setup`, `SGAP_Chat`,
  `SGAP_Studio`, `SGAP_Channel_Setup` → `sgap-channels`, `SGAP_AI_Access` → `sgap-ai-access`, `SGAP_Forum`,
  Tools, Facebook, Cirla, Diagnostics, Log).
- `SGAP_Menu` (`includes/admin-menu.php`) omsorterer undermenuen ved `admin_menu` prio 999 i grupper og en
  »More«-fold; testet i `plugins/tests/menu.php`.
- `SGAP_Admin::dashboard()` (core.php ~l. 1864): piller → `attention_strip()` → setup-tjekliste → 5 fliser →
  sektionerne Now / Channels / System. Flere kort kaldes **kun** herfra: Run now-panelet, CC-pairing
  (`SGAP_CC_Pair::dashboard_button`), deploy-request-formularen (`SGAP_Deploy_Requests::dashboard_form`),
  Rescue, Coach, Campaign agent, feeds, keys, Updater og kanalkortene.
- **Settings:** `SGAP_Admin::settings()` er en wrapper om `SGAP_Setup::settings_page()` (setup.php:326), en
  fanebaseret formular med `SGAP_Setup::TABS` = Keys, Basics, AI, Publishing, Schedule & limits, Evergreen,
  MCP access, Automation, Economics, Forum & Reddit. Den poster hele `sgap_settings` til `options.php`.
- **Reports** (`reports()`, core.php ~2509) = »ROI & Attribution« (revenue/ROI/ROAS/labour + Recent Attributed
  Conversions). **Campaigns** (`campaigns()`, ~2449) har Top Winning / Underperforming Posts med ordre-kriterie.
- **Coach** (`SGAP_Coach::draw()`, coach.php ~228–264) udsender `channel_zero`/`angle_zero`-advarsler når
  `orders === 0` og klik ≥ MIN_CLICKS — siden 2/12 for hver travl kanal, og de går ind i alle skriver-prompter.
- Ugerapport-mailen (automation.php ~755–764) har en orders-kolonne; `diagnostics.php` refererer orders.
- WooCommerce-grep giver allerede kun 3 kommentarer (scheduler.php:102, deploy-requests.php:24–25).
- Tests: `plugins/tests/smoke.php` (inkluderer `menu.php`, `coach.php`, `roi.php`) og `integration.php`
  (plugin-ci); e2e `tools/wp_deploy_requests_e2e.py` forventer formularen på `page=steamgears-autopilot`.
- Interne links: `sgap-settings` (23), `sgap-queue` (7), `sgap-ai` (6), `sgap-chat` (4), `sgap-setup` (3),
  `sgap-diagnostics` (3) m.fl.; `sgap-channels` er OAuth-redirect-mål.

## 4. Tilgange der blev overvejet

| | Tilgang | Afvejning | Valgt |
|---|---|---|---|
| A | **Skjul siderne fra menuen, lad motoren køre; slet butiksrester** | Lav risiko, test holder stort set, 1–2 d. Kodebasen forbliver stor. | ✅ ejerens valg 10/12 |
| B | Slet også funktionerne bag siderne | Mindre plugin, men hver sletning skal tjekkes mod autopilot-kæden og CC; flere dage, risiko live. | ✗ (mulig senere roadmap) |
| C | Kun ny styling af alle 19 sider | Løser »grimt«, ikke »rodet«; ejeren bruger ikke siderne. | ✗ |

## 5. Det besluttede design

### 5.1 Menuen
- Topmenu *Steamgears* (`steamgears-autopilot`) → **Status**.
- **Settings** (`sgap-settings`, beholdes så de 23 links virker).
- **Setup** vises kun mens `SGAP_Setup::complete()` er falsk (badge `!`).
- Alle andre `sgap-*`-sider **forbliver registreret** (URL og capability-tjek virker) men vises ikke i
  undermenuen. Grupper, »More«-folden og `menu.css`/`menu.js` udgår.
- `sgap-etsy` afregistreres som side; en `admin_init`-redirect sender `page=sgap-etsy` til Status.

### 5.2 Statussiden (erstatter Overview)
```
 STEAMGEARS AUTOPILOT                                   v7.116.0
 ┌──────────────────────────────────────────────────────────────┐
 │ ● Autopilot on  ● Full auto on  ● Direct  ● AI: OpenRouter ✓ │
 └──────────────────────────────────────────────────────────────┘
   ✓ All clear — checked: AI key, self-check, queue, channels, cron

   (only when something needs you:)
   ⚠ Pinterest needs reconnecting            [Reconnect]
   ⚠ 3 drafts waiting for approval           [Review drafts]

   Last 30 days:  42 published · 318 clicks          System & tools →
```
- **Bjælken** = dagens piller (autopilot, full auto, publiceringsvej, AI-provider + nøgletest, quiet hours,
  daglig grænse, version), stort og tydeligt.
- **Handlingslisten** = `attention_strip()` udvidet med: kanalstatus `needs_refresh`/`missing_token`/
  `refused`/`needs_scope` (fra `channel-health`), ventende kladder når full-auto er slukket, tom kø, ufærdig
  setup, tilgængelig plugin-opdatering, Command Center ikke forbundet (knap → System-siden, hvor
  pairing-knappen bor). Hver linje har én knap til den side der løser den. Ingen problemer → én grøn linje
  der nævner hvad der er tjekket.
- **30-dages-linjen** = udgivet + klik fra `sgap_events` (samme 5-min-transient som i dag).
- Et diskret link **»System & tools →«** til den nye skjulte System-side.

### 5.3 Ny skjult side: System (`sgap-system`)
Alle kort der i dag **kun** findes på Overview flyttes hertil uændret i funktion, så ingen funktion forsvinder
fra UI'et: Run now-panelet, CC-pairing + CC-kort, deploy-request-formularen, Rescue, Coach, Campaign agent,
Chat-kort, Health/Diagnostics/Scheduler-kort, kanalkortene (Engagement, Pinterest, Instagram, Facebook),
feeds, keys-panel og Updater-panel. Den bruger den eksisterende `admin.css` (ingen restyling her).
- Deploy-request-formularen poster til `page=sgap-system`; `tools/wp_deploy_requests_e2e.py` opdateres.
- Setup-trinnet »Generate your first posts« (setup.php:122) linker til `sgap-system`.
- Siden er ikke i menuen; den nås fra Status-linket og fra handlingslisten.

### 5.4 Settings
- `SGAP_Setup::settings_page()` beholder sin fanestruktur og formular-mekanik. Ændringerne:
  - Fanerækkefølge: **Basics** (autopilot, full-auto) og **Keys** først; **Schedule & limits** tredje; resten
    som i dag.
  - **Economics**-fanen udgår: `monthly_budget`, `target_roi` og `labor_rate` fjernes fra formular og
    defaults (de fodrede kun ROI-linjen). `winner_min_clicks`/`loser_min_clicks` flyttes til fanen
    **Evergreen**.
  - Restyling med det nye stylesheet.
- **Sikkerhed mod nulstilling:** sanitize-callbacken for `sgap_settings` skal flette indsendte værdier ind i
  den gemte option (`array_merge($saved, $clean)`), så en nøgle der ikke står i formularen bevares. Byggeren
  verificerer at det allerede er tilfældet eller indfører det, med en test.
- `/snapshot` læser `monthly_budget` (core.php ~1600): værdien læses fortsat fra den gemte option (beholdes i
  databasen, kun formularfeltet fjernes), så kontrakten er uændret.

### 5.5 Butiksrester der slettes
- **Status/System:** flisen »Orders · 30 days«, kolonnerne `orders`/`revenue` i kanaltabellen.
- **Reports:** ROI/ROAS/labour-linjen og »Recent Attributed Conversions« fjernes; siden viser i stedet
  udgivet og klik pr. kanal (30 d). `plugins/tests/roi.php` omskrives eller slettes tilsvarende.
- **Campaigns:** »Top Winning / Underperforming Posts« vurderes kun på klik (ordre-kriteriet fjernes).
- **Ugerapport-mailen:** orders-kolonnen fjernes. `diagnostics.php`: ordre-referencer fjernes fra visningen.
- **Coach (bevidst adfærdsændring):** `channel_zero`/`angle_zero`-advarslerne fjernes, og `orders`/`revenue`
  tages ud af aggregering og sortering, så rangeringen sker på klik. Begrundelse: advarslen »has no order to
  show … weigh it lower« rammer siden 2/12 hver travl kanal ud fra et signal der ikke kan forekomme, og
  skubber skribenterne mod at nedprioritere netop de kanaler der giver klik. Fjernelsen retter altså en fejl.
  Øvrige coach-regler (klikbaserede) uændret. `plugins/tests/coach.php` opdateres.
- WooCommerce-kommentarerne (3) fjernes, så grep giver 0.

### 5.6 Kontrakter der bevares
`/snapshot`, `/stats`, ability `status` (`last_30_days`) og coach-brief-abilityen beholder alle nøgler
(`orders`, `revenue`, `conversions`, `etsy_orders`, `learning.*`). Værdierne kommer som i dag fra data (dvs.
0). Kun beskrivende tekst i ability-beskrivelser, der nævner ordrer som mål, rettes. Fjernelse af nøglerne
hører til en senere roadmap, når CC's kilde kan læses.

### 5.7 Udseende
- Nyt `assets/status.css` (mål < 150 linjer) kun enqueued på Status og Settings: CSS-variabler, mørk
  baggrund, messing-accent som sitets »Dark Clockwork«-tema, systemfont, CSS-prikker i bjælken i stedet for
  dashicons. Respekterer `prefers-color-scheme` og `forced-colors`.
- `admin.css`/`admin.js` bliver på de skjulte sider og ryddes ikke i denne omgang.

## 6. Begrænsninger

- AGENTS.md §7: roadmap med filstruktur + procentfordeling før kode; PHP 8.2+; nonce + `manage_options` +
  sanitering/escaping; `php -l` efter hver fil; patch note i `CHANGELOG.md` i samme commit som versionsbump
  (**7.116.0**, minor — synlig UI-ændring); release via `tools/release.py`.
- `smoke.php` (inkl. `menu.php`, `coach.php`, `roi.php`) og `integration.php` skal være grønne;
  `tools/wp_deploy_requests_e2e.py` opdateres til `sgap-system`.
- Live-installation over MCP (AGENTS.md §7.3) eller ejerens *Plugins → Update*; W3TC tømmes bagefter.

## 7. Agentens valg (ejeren gav fri hånd 10/12 — kan rettes)

1. Skjulte sider forbliver registreret og kan nås på URL; `sgap-etsy` omdirigeres til Status.
2. Setup vises i menuen kun mens den er ufærdig.
3. 30-dages-linjen (udgivet + klik) er med på Status.
4. Overview-kort uden andet hjem flyttes til en ny skjult **System**-side i stedet for at forsvinde.
5. Settings beholder faner (kun rækkefølge, Economics-fanen udgår, restyling) frem for at blive presset til
   tre sektioner — mindre risiko for at nulstille live-indstillinger.
6. `monthly_budget`, `target_roi`, `labor_rate` fjernes fra formularen men ikke fra databasen.
7. Coach-advarslerne om nul ordrer fjernes (eneste bevidste adfærdsændring, se §5.5).
8. REST/ability-nøgler bevares uændret; kun admin-visninger og prompter renses.
9. Etsy-rute, -tabel og kø-kolonner bliver (datamodellen røres ikke).
10. Engelske labels, som resten af WP-admin.

## 8. Overladt til byggeren

- Mekanik for at skjule undermenupunkter (fjern fra `$submenu` efter registrering e.l.), så længe URL og
  capability-tjek virker.
- Om `SGAP_Menu` slettes eller reduceres; hvilke `*_card()`-metoder der kan slettes.
- Opdeling i roadmap-faser og estimat pr. fase (AGENTS.md §7.1).
