# Samlet roadmap for alle åbne projekter (portefølje pr. 10/12 2026)

**Statusgrundlag (alle 6 aktive GitHub-repoer målt og GSD-afstemt 2026-12-10):** `steamgears-site` (`8ff943c`), `command-center` (`cc842cc`, `v7.116.0`), `brygguiden.dk` (`3d08d07`), `warpstorm-site` (`d5bc575`), `photonsleep.com` (`f1a6e2b`), `projektstyring` (`51dc0a4`, PR #1 merget) og `projektstatus.json` pr. 2026-12-10.

Dette dokument samler samtlige åbne projekter, faser, afhængigheder og ejer-gates på tværs af hele porteføljen i én prioriteret rækkefølge. Alle tal er hentet direkte fra respektive `.planning/{ROADMAP,REQUIREMENTS,STATE}.md`, `docs/ROADMAP.md` og `projektstatus.json`; **hver opgave er opdelt i hvad der er blokeret af ejeren vs. hvad en agent kan køre straks bagefter**.

---

## 1. Akutte frister og straks-handlinger (næste 24–48 timer)

| Prioritet | Spor | Hvad haster og hvorfor | Ejer-handling / Godkendelse |
| --- | --- | --- | --- |
| **P0 — I DAG / I MORGEN** | **steamgears.eu Miljø (`S5.8` / `S5.11`)** | Seneste månedlige DB-backup-øvelse er fra **2026-11-09**. Værnet `tools/db_drill_check.py` har grænse på **31 dage** (`RTO < 300 s`, 0 rækkeafvigelser/mangler/rester). Dag **31 af 31** falder **2026-12-10 / 2026-12-11** — herefter bliver `tools/natlige-vaern.sh` rød. | Godkend CI-secrets (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`) til `S5.12` eller bed agent køre `tools/wp_db_drill.py` over MCP straks. |
| **P0 — BLOKERET GATE** | **warpstorm.online (`03-01` AdSense)** | Opgaven er sat på pause midt i Fase 3. Live WPCode `229` bruger andet publisher-ID (`pub-3051998776166018` vs `pub-8388762344150338`) på ca. 40K sider. | Godkend Novamira `request_id: 03bedefc2abeea465ebddc2b5a9ade7a` (`warpstorm-adsense-1.4.0.zip`) og bekræft hvilket publisher-ID der skal gælde før WPCode `229` deaktiveres. |
| **P1 — SAMLET UDRULNING** | **Command Center (`v7.116.0`) + Autopilot (`7.119.0`)** | Serverens CC kører **`v7.103.0`** (repo `main` er på **`v7.116.0`** med 759/759 grønne tests, `JOB-02`, `NIC-04`, `API-03`, DS8), og `steamgears.eu` kører **`7.115.0`** (repo `main` er på **`7.119.0`** med `P43–P47`, admin-oprydning og CC REST-bro `/operations`, `/niche`, `/unpair`). | Opgradér produktionsserverens Command Center til `v7.116.0+` (`CC_PUBLIC_URL=https://…`) og godkend Autopilot `7.119.0` live-udrulning på `steamgears.eu` + søstersites. |
| **P1 — LAUNCH** | **brygguiden.dk (`02-02`) & photonsleep.com (`Fase 03/04/06/10`)** | `brygguiden.dk` har **63** byggede sider, `29` søgeord og `11` 16:9-illustrationer klar; `photonsleep.com` har **45/45** artikler + WebPs (`26–70`) verificeret i CI (`16/20` starter live, `37` operationer klar i `docs/LIVE-SYNC-QUEUE.md`). | Opret WP Application Password på `brygguiden.dk` (CC), og kør Complianz + Site Kit + Novamira device-login + Amazon US/UK affiliate-tilmelding på `photonsleep.com`. |

---

## 2. Samlet statusmatrix — alle projekter pr. 2026-12-10

### 2.1 Åbne og betingede/pauserede spor (11 spor på tværs af 6 repoer)

| Projekt og repo | Målt status (genberegnelig) | Restarbejde | Næste direkte gate |
| --- | --- | --- | --- |
| **1. Steamgears Autopilot** (`humle93/steamgears-site`) | **99,4 %** (`49,56 / 49,85 d`) · GSD Fase `2 / 7` færdig (`67 %` planer) · Repo `7.119.0` | `0,29 d` (`P41` `0,025`, `P43` `0,045`, `P44` `0,05`, `P45` `0,01`, `P46` `0,10`, `P9.8` `0,05`, `P33` `0,01`) | Udrul `7.119.0` live (op fra `7.115.0`) mod kørende CC `7.116.0+` |
| **2. Command Center** (`humle93/command-center`) | GSD **`20,0 %`** faser (`1 / 5`) · **`60,0 %`** kriterier (`9 / 15`) · **`77,3 %`** krav (`17 / 22`, kode klar `21 / 22`) · Repo `v7.116.0` | Flet åbne PR `#173`/`#174`; live-verificér Fase 2–5 (`DEP-01`–`REL-08`, `2 / 10` første handlinger lukket) | Opgradér produktions-CC `v7.103.0` → `v7.116.0+` (`CC_PUBLIC_URL`), fysisk mobiltest, ægte affiliate-CSV og 2–3 niche-domæner |
| **3. steamgears.eu Relaunch** (`humle93/steamgears-site`) | **66,7 %** (`4 / 6` faser) · GSD Fase `4 / 7` | `2` faser: Fase 3 (`r4` monetisering) + Fase 4 (`r5` Pinterest) | Awin/Amazon/GSC/GA4 + publicér `#2399–#2418` + Pinterest `boards:read` & billednøgle |
| **4. brygguiden.dk** (`humle93/brygguiden.dk`) | `projektstatus.json`: **61,4 %** (`62 / 101` sider) · Repo GSD: **66,7 %** (`26 / 39` punkter, Fase `1 / 5` = `100 %`) | GSD Fase `2–5` (`13` `◐`-punkter: `0/3`, `0/3`, `0/5`, `0/2`) | WP Application Password (CC) + AI Engine billednøgle + MWAPI `401`-fix + AdSense `ads.txt` |
| **5. warpstorm.online** (`humle93/warpstorm-site`) | GSD **33,3 %** (`2 / 6` faser · `2 / 10` planer = `20 %` · `6 / 16` krav = `37,5 %`) | Fase 3 (`03-01` AdSense + Bølge 5) + Fase 4–6 (`10` krav åbne) | Novamira approval `03bedefc2abeea465ebddc2b5a9ade7a` + AdSense pub-ID-svar for WPCode `229` |
| **6. photonsleep.com** (`humle93/photonsleep.com`) | GSD **43,8 %** faser (`7 / 16`) · **80,0 %** planer (`12 / 15`) · Drejebog **62,1 %** (`18 / 29`) · Repo-korpus **100 %** (`45 / 45`) | `9` GSD-faser åbne/i gang (`03, 04, 06, 09, 10, 11, 12, 14, 15`); `16 / 20` starter live, `37` synk-opgaver i kø | Complianz (`03`), Site Kit OAuth (`04`), Novamira device-login (`06/10/13`), Amazon US/UK ID'er (`09/10`), Pinterest (`11`) |
| **7. Projektstyring & Android** (`humle93/projektstyring`) | **71,1 %** (`27 / 38` roadmap-rækker efter merge af PR #1 `cfeff58`) · GSD Fase `1 / 5` færdig (Phase 3 Web `7 / 7`) | `11` ejer-afhængige rækker (`6/7 · 7/8 · 7/7 · 5/8 · 2/8`); `174 / 174` pytest grønne | `rclone` Drive-OAuth, GitHub branch protection, fysisk Termux/Tailscale/APK-test + release keystore + arkiv-valg for `socialpilot-android` |
| **8. Forum + Reddit (`P5`)** (`humle93/steamgears-site`) | **96,7 %** (`2,9 / 3,0 d`) · GSD Fase `5 / 7` | `0,1 d` (`F6`) | Indsæt `[steamgears_forum]` + vælg Spor A (manuel UTM) eller Spor B (Reddit script-app) |
| **9. steamgears.eu Miljø (`S5`)** (`humle93/steamgears-site`) | **60,3 %** (`1,9 / 3,15 d`) · GSD Fase `6 / 7` | `1,25 d` (`S5.1`, `S5.7`, `S5.8`, `S5.9`, `S5.11`, `S5.12`) | **AKUT** DB-backup-øvelse (`10.–11/12`), `DB_*` secrets, Simply staging + DNS `_dmarc`/DKIM, GitHub Pro |
| **10. Cirla — AI-modul** (`steamgears-site`, betinget) | **98,3 %** (`2,95 / 3,0 d`) · GSD Fase `7 / 7` | `0,05 d` (`C7`) | Slukket 28/11 af ejeren; må ikke genaktiveres uden ejerens ønske |
| **11. KABINE — Bil-interiør** (`steamgears-site`, PÅ PAUSE) | **97,5 %** (`19,5 / 20 t`) | `0,5 t` (`b8`) | Sat på pause 2/12 2026 efter ejerens beslutning |

> **Bemærkning om målesystemer:** `projektstatus.json` i `steamgears-site` fører de 13 historiske og aktive `steamgears`-relaterede spor (herunder `brygguiden.dk` målt i live-sider/billeder `62/101 = 61,4 %`), mens `command-center`, `warpstorm-site`, `photonsleep.com`, `projektstyring` og `brygguiden.dk` hver har deres eget CI-verificerede GSD-styringslag i `.planning/` med maskinelt kontrollerede tællere (`roadmap_status.py --gsd`, `verify.py`, `ci_check.sh`, `pytest`).

### 2.2 Afsluttede og verificerede spor (`100 %` i `projektstatus.json`)

Følgende **6 projekter** er færdigverificerede på `100 %`:
- **steamgears.eu — site-optimering (`S0–S4`):** `100 %` (`20,95 af 20,95 d`, butiksdelen fjernet 2/12).
- **Dark academia-rebrand:** `100 %` (`12,4 af 12,4 t`, Batch 1–4 + Mobil-CSS).
- **SEO-indholdsproduktion:** `100 %` (`14 af 14 guides`, daglig drift kører).
- **Døde internlinks:** `100 %` (`39 af 39 links`).
- **Niche-butik — plugin P4:** `100 %` (`1 af 1 d`, butiksdelen fjernet 2/12).
- **Steamgears.eu — GSC SEO-strategi:** `100 %` (`0,5 af 0,5 d`).

---

## 3. Detaljeret roadmap pr. åbent spor

### Spor 1 — Steamgears Autopilot (`humle93/steamgears-site` · `99,4 %` · `7.119.0`)

- **Nuværende stand:** `49,56 af 49,85 d` (rest **`0,29 d`**). Repoet har i dag fået både `7.118.2` (forside-Rank Math-bro, `17/17` WP E2E), `7.118.3` (`P47` Command Center REST-bro `/operations`, `/niche`, `/unpair`, `manage-plugin`, `1 884` smoke-checks) og **`7.119.0`** (`P46` Fase A–F admin-oprydning til *Status* + *Settings* uden butiksrester, `1,4/1,5 d`). Live `steamgears.eu` kører stadig **7.115.0**.
- **Ejer-handling:** Godkend live-opgradering til `7.119.0` på `steamgears.eu` (og søstersites) sammen med Command Center `v7.116.0+`.
- **Agent-handling:** Byg og verificér release-pakken med `tools/release.py --check --guards --build-zip --out dist`, udrul `7.119.0` over MCP (`novamira_create-upload-link` + `novamira_run-wp-cli`), verificér med `tools/live_state.py`, og luk de sidste `0,29 d` (`P41`, `P43–P46`, `P9.8`, `P33`) til `100 %`.

### Spor 2 — Command Center (`humle93/command-center` · `v7.116.0` · GSD `1/5` faser, `9/15` kriterier)

- **Nuværende stand (`cc842cc`, `759` pytest PASS, `ci_check.sh` PASS):**
  - **Phase 1 (Complete, `3/3 = 100 %`):** PR-køen er ryddet (`#164`, `#171`, `#172`, `#175` flettet; `#54`, `#122`, `#149` lukket), og `main` er grøn på `v7.116.0` (`JOB-02`, `NIC-04` seeder-gate, `API-03` WP-brokontrakt, `ds8_qa.py`). Kun `#173` (Phase 2 edge-cases), `#174` (Wave 3 `X-Op-Id`/`/unpair`/preflight) og draft `#127` står i `Vent`.
  - **Phase 2 (`3/4 = 75 %`, kode klar):** Forsiden er med i *Anvend titel/meta* (`19_flows.py` + regressionstests); mangler kun live *Anvend* + *Fortryd* mod opdateret CC + Autopilot.
  - **Phase 3 (`1/3 = 33,3 %`):** `32/32` Chromium-viewport-målinger og DS8-QA er grønne; mangler opgradering af produktionsserver (`v7.103.0` → `v7.116.0+`, `CC_PUBLIC_URL`) og fysisk berøringstest på ejerens telefon.
  - **Phase 4 (`1/2 = 50,0 %`):** Publisher Engine klik-redirect, idempotent CSV-import og valutaisoleret EPC (`epc_rows()`) er færdigkodet; mangler første ægte CSV-provisionsrapport fra et affiliate-netværk.
  - **Phase 5 (`1/3 = 33,3 %`):** CC-siden af Niche Network 15 (`DEP-01`, `JOB-02`, ugentlig niche-research, Photonsleep-seed, `NIC-04`, `API-03`) er leveret; mangler køb af 2–3 domæner/webhoteller, `sgap1.`-parring og første kladde-udrulning (`confirm_real=true`).
- **Agent-handling (straks uden ejer-gate):** Rebase og flet `PR #173` og `PR #174` ind på `main` (`v7.117.0+`).
- **Ejer-handling:** Opdatér produktions-CC fra `v7.103.0` til `v7.116.0+` med `CC_PUBLIC_URL`, kør fysisk mobiltest på de 5 DS8-områder, indlæs første affiliate-CSV når godkendt, og vælg/køb 2–3 niche-domæner.

### Spor 3 — steamgears.eu Passive Income Relaunch (`humle93/steamgears-site` · `66,7 %`)

- **Nuværende stand:** `4 af 6` faser lukket (Plan + Fase 0 + Fase 1 + Fase 2). `37/37` gamle WC-tabeller droppet, `0` `/go/`- og `/shop/`-links, `19/19` `Uncategorized` kategoriseret, **20/20 søjleartikler** som kladder (`#2399–#2418`), samt nyt REST-audit- og udførelsesværktøj til GSC-vækstplanen (`9ba9f4b`).
- **Fase 3 (`r4` — Monetisering, oprydning & trafik):**
  - **Ejer:** Tilmeld/godkend Awin og Amazon Associates, tilknyt GSC + GA4, og godkend `noindex` på `#2261`, `#2259` og 5 Short Stories.
  - **Agent:** Udfør GSC-vækstplanen, opdatér SEO-tekst på `292`, `296`, `295`, `550`, `699`, indsæt affiliate-links og publicér `#2399–#2418`.
- **Fase 4 (`r5` — Pinterest & AI-billeder):**
  - **Ejer:** Indsæt Pinterest `client_id` / godkend `boards:read`-scope og angiv én fælles billednøgle.
  - **Agent:** Aktivér automatiske pins og planlagte billedkørsler.

### Spor 4 — brygguiden.dk (`humle93/brygguiden.dk` · `3d08d07` · GSD `26/39 = 66,7 %`)

- **Nuværende stand:** GSD Fase 1 er `100 %` (`26/26` punkter, `verify.py` `7/7`, `29/29` tests, `63` sider/schemaer). De resterende `13` punkter i GSD Fase 2–5 (`0/3`, `0/3`, `0/5`, `0/2`) har alle kladde eller driftsguide i repoet.
- **Ejer-handling:** (1) Opret WP Application Password på `brygguiden.dk` til Command Center; (2) læg OpenAI-/billednøgle i AI Engine og udskift/forny MWAPI-nøglen (svarer HTTP `401`); (3) opsæt TCF v2.2 CMP + Site Kit; (4) godkend AdSense (erstat `pub-XXXXXXXXXXXXXXXX` i `assets/ads.txt`) og Partner-Ads / Adtraction.
- **Agent-handling:** Importér `deploy/keywords-29.json`, skift W3TC DB-cache fra `redis` til `file`, rul de `63` sider, `63` SVG'er, `3` interaktive værktøjer og `11` 16:9 AI-illustrationer ud, verificér om de `23` fejlede Pinterest-opslag (*needs a photo*) løses automatisk, og sæt `/go/`-redirects op.

### Spor 5 — warpstorm.online (`humle93/warpstorm-site` · `d5bc575` · GSD `2/6 = 33,3 %`)

- **Nuværende stand:** Fase 1–2 er `100 %` valideret (`19/19` artikler, `28/28` WebP, `17/17` meta, `preflight_wave5.py --offline` `0` fejl). Fase 3 (`03-01`) afventer ejerens godkendelse.
- **Ejer-handling:** Godkend Novamira `request_id: 03bedefc2abeea465ebddc2b5a9ade7a` (`warpstorm-adsense-1.4.0.zip`) og afklar `pub-3051998776166018` vs `pub-8388762344150338` på live WPCode `229` (40K sider).
- **Agent-handling:** Deaktivér WPCode `229` efter svar, upload `24` WebP-billeder med canary-test på `ID 46`, udrul `16` Bølge 5-indlæg/meta (Fase 3), opsæt GDPR CMP + `/contact/` (Fase 4), synk GW-disclaimer + Bølge 6 non-GW `ID 233`/`235` (Fase 5) og klargør *How to Paint Your First Miniature* `ID 231` som betalt PDF (Fase 6).

### Spor 6 — photonsleep.com (`humle93/photonsleep.com` · `f1a6e2b` · GSD `7/16 = 43,8 %`, Drejebog `18/29 = 62,1 %`)

- **Nuværende stand:** Alle **45/45** HTML-artikler, **8/8** sider og **45/45** `1200×675` WebP-billeder (`26–70`) passerer `tools/verify.py` og GitHub CI (`0` fejl). `16/20` starter-artikler er live (`HTTP 200`), IndexNow har modtaget `17` URL'er (`HTTP 202`), og [`docs/LIVE-SYNC-QUEUE.md`](https://github.com/humle93/photonsleep.com/blob/main/docs/LIVE-SYNC-QUEUE.md) har samtlige `37` synk-operationer (`8` Group 1 udvidelser + `4` Group 2 Batch 3 købsguider + `25` Group 3 Fase 13-udkast).
- **Ejer-handling:**
  1. **Fase 03 & 04:** Aktivér Complianz + cookie-wizard i `wp-admin`, log ind i Site Kit (GSC + GA4) og indsend `https://photonsleep.com/wp-sitemap.xml`.
  2. **Fase 06/10/13:** Autorisér `novamira auth login 'https://photonsleep.com/' --device` for live-synk af Group 1 (`0` `/go/`-links) og `draft`-staging af de `25` Fase 13-udkast, samt redaktionelt/YMYL-ja før publicering.
  3. **Fase 09 & 10:** Opret Amazon Associates US + UK (når Pilot Post `39` publiceres) + brand-programmer og oplys ikke-hemmelige tracking-ID'er + gældende disclosure-sætning til `docs/AFFILIATE-IDS.md`.
  4. **Fase 11, 14 & 15:** Opret Pinterest Business-konto + outreach-profiler (`Qwoted`/`Connectively`/`Featured`), og send AdSense-ansøgning når `25–30` artikler og Fase 03 kører live.
- **Agent-handling:** Kør Group 1 live-synk og Group 3 `draft`-upload over Novamira, aktivér ThirstyAffiliates + `/go/`-links på Post `39` (canary) → `27, 32, 37, 34` + de `6` Fase 13-købsguider efter Fase 09, valider søgevolumen i Fase 12 når GSC leverer data, generér `1000×1500` Pinterest-pins, og udrul child theme `v1.2.0` (`.ps-ad--*`, `CLS = 0`).

### Spor 7 — Projektstyring & SocialPilot Android (`humle93/projektstyring` · `51dc0a4` · `27/38 = 71,1 %`)

- **Nuværende stand:** Den glemte feature-branch (`52` commits) er i dag reddet, tidsbomben i `test_timelogs.py` rettet (`174/174` pytest PASS, grøn backend- og Android-CI), og **PR #1 er merget til `main` (`cfeff58`)**. Fremdriften steg fra **34,2 % (`13/38`) til 71,1 % (`27/38`)**, og **GSD Phase 3 (Web-dashboard `7/7`) er 100 % færdig** (manuel tidslog, rapporter/CSV, lokal Tailwind, responsivt layout, DB-migreringer, cron/backup/restore, Android foreground-notifikation og offline-kø).
- **Resterende `11` rækker (alle kræver ejer):**
  - **Fase 1 (`6/7`):** Hennings `rclone config reconnect gdrive:` på egen maskine.
  - **Fase 2 (`7/8`):** Aktivér GitHub branch protection på `main` (`2.3`).
  - **Fase 4 Termux (`5/8`):** Fysisk Android-telefon med Termux, Termux:Boot autostart og Tailscale tailnet-adgang.
  - **Fase 5 Android (`2/8`):** Generér release keystore til GitHub Secrets, installér og test APK på fysisk telefon (login, foreground-timer, offline-kø), og beslut om det gamle `humle93/socialpilot-android` skal arkiveres.

### Spor 8 — Forum + Reddit (`P5` · `96,7 %`), Miljø (`S5` · `60,3 %`), Cirla & KABINE

- **Forum + Reddit (`P5`, `2,9 / 3,0 d`, rest `0,1 d` `F6`):** Indsæt `[steamgears_forum]`, tilføj `reddit_sub` term meta og vælg Spor A (manuel UTM) eller Spor B (Reddit script-app + 2 målte refresh-rotationer).
- **Miljø (`S5`, `1,9 / 3,15 d`, rest `1,25 d`):** **AKUT** DB-backup-øvelse (`S5.8`/`S5.11`, dag 31/31 pr. 10.–11/12) + `DB_*`-secrets i GitHub (`S5.12`), Simply staging + SSL (`S5.1`), Simply DNS `_dmarc` TXT + DKIM (`S5.7`), backup-opbevaring `≥ 14 dage` (`S5.8`) og GitHub Pro branch protection (`S5.9`).
- **Cirla (`98,3 %`, slukket 28/11)** og **KABINE (`97,5 %`, på pause 2/12):** Ingen handling medmindre ejeren genåbner dem.

---

## 4. Samlet rækkefølge: Ejer-tjekliste vs. Agent-eksekvering

| Trin | Hvad ejeren gør (1-gangshandlinger) | Hvad agenten eksekverer straks bagefter |
| --- | --- | --- |
| **1 (I dag — akut)** | Godkend DB-backup-øvelse (`S5.8`/`S5.11`) og læg `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` i GitHub Secrets (`S5.12`). | Kører `wp_db_drill.py` + `db_drill_check.py`, nulstiller 31-dages-uret og aktiverer månedlig CI-øvelse. |
| **2 (I dag — hurtig gate)** | Godkend Novamira `request_id: 03bedefc2abeea465ebddc2b5a9ade7a` (`warpstorm`) og bekræft AdSense pub-ID for WPCode `229`. | Færdiggør `warpstorm` Fase 3 (`24` WebP + `ID 46` + `16` Bølge 5-indlæg) og fortsætter til Fase 4–5. |
| **3 (Kerneplatform)** | Opgradér produktions-CC (`v7.103.0` → `v7.116.0+`, `CC_PUBLIC_URL`) og godkend Autopilot `7.119.0` live på `steamgears.eu` + søstersites. | Fletter CC `PR #173`/`#174`, udruller Autopilot `7.119.0` over MCP, lukker Autopilotens sidste `0,29 d` (`100 %`) og CC Fase 2 (`100 %`). |
| **4 (brygguiden & photonsleep)** | Opret WP App Password + AI-billednøgle + TCF/AdSense på `brygguiden.dk`; kør Complianz + Site Kit + Novamira device-login + Amazon US/UK på `photonsleep.com`. | Udruller `63` sider, `29` søgeord, `63` SVG'er og `11` AI-billeder på `brygguiden.dk`; synker de `37` `LIVE-SYNC-QUEUE`-operationer og `/go/`-links på `photonsleep.com`. |
| **5 (Relaunch & Reddit)** | Awin/Amazon + GSC/GA4 + Pinterest `boards:read` på `steamgears.eu` + valg af Reddit Spor A/B (`P5`). | Publicerer `#2399–#2418`, lukker Relaunch `r4`+`r5` (`100 %`) og lukker Forum/Reddit `F6` (`100 %`). |
| **6 (Infrastruktur & Android)** | Simply DNS/staging (`S5.1`, `S5.7`), branch protection (`S5.9`, `2.3`), `rclone` OAuth, release keystore og fysisk Android/Termux-test (`projektstyring` + CC mobiltest). | Lukker `S5` (`100 %`), `projektstyring` (`27/38` → `38/38 = 100 %`) og CC Fase 3 (`100 %`). |
