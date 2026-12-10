# Samlet roadmap for alle åbne projekter (portefølje pr. 10/12 2026)

**Statusgrundlag:** `steamgears-site` (`54dda22`), `brygguiden.dk` (`873dab8`), `warpstorm-site` (`a769f99`), `projektstyring` (`38ef39a`) og `projektstatus.json` pr. 2026-12-10.

Dette dokument samler alle åbne projekter, faser, afhængigheder og ejer-gates på tværs af porteføljen i én prioriteret rækkefølge. Alle tal er hentet direkte fra respektive `.planning/STATE.md`, `ROADMAP.md` og `projektstatus.json`; **hver opgave er opdelt i hvad der er blokeret af ejeren vs. hvad en agent kan køre straks bagefter**.

---

## 1. Akutte frister og straks-handlinger (næste 24–48 timer)

| Prioritet | Spor | Hvad haster og hvorfor | Ejer-handling / Godkendelse |
| --- | --- | --- | --- |
| **P0 — I DAG / I MORGEN** | **steamgears.eu Miljø (`S5.8` / `S5.11`)** | Seneste månedlige DB-backup-øvelse er fra **2026-11-09**. Værnet `tools/db_drill_check.py` har grænse på **31 dage** (`RTO < 300 s`, 0 rækkeafvigelser/mangler/rester). Dag **31 af 31** falder **2026-12-10 / 2026-12-11** — herefter bliver `tools/natlige-vaern.sh` rød. | Godkend CI-secrets (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`) til `S5.12` eller bed agent køre `tools/wp_db_drill.py` over MCP straks. |
| **P0 — BLOKERET GATE** | **warpstorm.online (`03-01` AdSense)** | Opgaven er sat på pause midt i Fase 3. Live WPCode `229` bruger andet publisher-ID (`pub-3051998776166018` vs `pub-8388762344150338`) på ca. 40K sider. | Godkend Novamira `request_id: 03bedefc2abeea465ebddc2b5a9ade7a` (`warpstorm-adsense-1.4.0.zip`) og bekræft hvilket publisher-ID der skal gælde før WPCode `229` deaktiveres. |
| **P1 — UDRULNING** | **Steamgears Autopilot (`7.118.1`)** | Repoet har OpenRouter-nøglekort, P40 `:free`-rotation og P41–P45 E2E-rettelser på **7.118.1** (`54dda22`), mens live-sitet sidst blev målt på **7.115.0**. | Godkend plugin-opdatering til `7.118.1` via `tools/release.py` + MCP (`novamira_run-wp-cli`) eller wp-admin upload. |
| **P1 — LAUNCH** | **brygguiden.dk (`02-02`)** | Phase 2 `02-01` (`deploy/keywords-29.json`, 26/26 tests) og **63** byggede sider (inkl. 3 interaktive værktøjer) ligger klar i repoet, men ikke ude på live-sitet. | Opret WordPress Application Password på `brygguiden.dk` og gem via Credential Card (CC). |

---

## 2. Samlet statusmatrix — alle projekter pr. 2026-12-10

### 2.1 Åbne og betingede/pauserede spor (10 spor)

| Projekt og repo | Status | Restarbejde | Næste direkte gate |
| --- | --- | --- | --- |
| **1. Steamgears Autopilot** (`steamgears-site`) | **99,6 %** (`48,16 / 48,35 d`) · GSD `3/7` | `0,19 d` (`P9.8`, `P33`, `P41`, `P43–P45`) + evt. `admin-oprydning` (`1–2 d`) | Pak og udrul `7.118.1` live (op fra `7.115.0`) + beslutning om `admin-oprydning` |
| **2. steamgears.eu Relaunch** (`steamgears-site`) | **66,7 %** (`4 / 6` faser) · GSD `4/7` | `2` faser: Fase 3 (`r4`) + Fase 4 (`r5`) | Awin/Amazon/GSC/GA4 + publicér `#2399–#2418` + Pinterest `boards:read` & billednøgle |
| **3. brygguiden.dk** (`humle93/brygguiden.dk`) | **61,4 %** (`62 / 101` sider) · Repo GSD `2/5` (`67 %`, `26/39`) | Phase `02-02`, Phase 3–5 (`39` restopgaver i `projektstatus.json`) | WP Application Password (CC) → udrul `63` sider, `29` søgeord & `63` SVG'er |
| **4. warpstorm.online** (`humle93/warpstorm-site`) | Ej i `projektstatus.json` · GSD `3/6` (`33 %`) | Phase 3 (`03-01` + indhold) + Phase 4–6 | Novamira approval `03bedefc2abeea465ebddc2b5a9ade7a` + AdSense pub-ID-svar |
| **5. photonsleep.com + 4-site** (`SGAP_Site::PRESETS`) | Ej i `projektstatus.json` | OAuth-tilkobling, gennemgang af `23` artikler, fælles nøgle-oprydning | Novamira OAuth på `photonsleep.com` + deling af 1 Meta- og 1 Pinterest-app |
| **6. Forum + Reddit (`P5`)** (`steamgears-site`) | **96,7 %** (`2,9 / 3,0 d`) · GSD `5/7` | `0,1 d` (`F6`) | Indsæt `[steamgears_forum]` + vælg Spor A (manuel UTM) eller Spor B (Reddit-app) |
| **7. steamgears.eu Miljø (`S5`)** (`steamgears-site`) | **60,3 %** (`1,9 / 3,15 d`) · GSD `6/7` | `1,25 d` (`S5.1`, `S5.7`, `S5.8`, `S5.9`, `S5.11`, `S5.12`) | **AKUT** DB-backup-øvelse (`10.–11/12`), `DB_*` secrets, staging + DNS DMARC/DKIM |
| **8. Projektstyring & Android** (`humle93/projektstyring`) | Ej i `projektstatus.json` · Backend API/SQLite/CI færdig | Fase 3 åben (`3.1`, `3.2`, `3.3`), `2.3` branch protection, `git`/`rclone` | Fysisk Android-telefontest + Termux:Boot / Tailscale + release keystore |
| **9. Cirla — AI-modul** (`steamgears-site`, betinget) | **98,3 %** (`2,95 / 3,0 d`) | `0,05 d` (`C7`) | Slukket 28/11 af ejeren; afsluttes kun hvis den tændes igen |
| **10. KABINE — Bil-interiør** (`steamgears-site`, PÅ PAUSE) | **97,5 %** (`19,5 / 20 t`) | `0,5 t` (`b8`) | Sat på pause 2/12 2026 efter ejerens beslutning |

> **Bemærkning om synkronisering af målinger:** `projektstatus.json` i `steamgears-site` viser for `brygguiden.dk` **61,4 %** (`62 af 101 sider`), mens `brygguiden.dk`'s eget repo på `873dab8` allerede har **63** byggede sider, `deploy/keywords-29.json` (`02-01` bestået med 26/26 tests) og eget `ROADMAP.md` på **67 %** (`26/39`). `warpstorm.online`, `photonsleep.com` og `projektstyring` følges pt. i deres egne repoer / GSD-filer og indgår endnu ikke i `steamgears-site/projektstatus.json`.

### 2.2 Afsluttede og verificerede spor (`100 %` i `projektstatus.json`)

For overblikkets skyld er følgende **6 projekter** færdigverificerede på `100 %` (kun løbende drift tilbage for SEO-guider):
- **steamgears.eu — site-optimering (`S0–S4`):** `100 %` (`20,95 af 20,95 d`, butiksdelen fjernet 2/12).
- **Dark academia-rebrand:** `100 %` (`12,4 af 12,4 t`, Batch 1–4 + Mobil-CSS).
- **SEO-indholdsproduktion:** `100 %` (`14 af 14 guides`, daglig drift kører).
- **Døde internlinks:** `100 %` (`39 af 39 links`).
- **Niche-butik — plugin P4:** `100 %` (`1 af 1 d`, butiksdelen fjernet 2/12).
- **Steamgears.eu — GSC SEO-strategi:** `100 %` (`0,5 af 0,5 d`).

---

## 3. Detaljeret roadmap pr. åbent spor

### Spor 1 — Steamgears Autopilot (`steamgears-site` · `99,6 %` · `7.118.1`)

- **Nuværende stand:** `48,16 af 48,35 d` (rest **0,19 d** fordelt på finpudsning/verifikation af `P9.8`, `P33`, `P41`, `P43`, `P44`, `P45`). P40 `:free`-rotation er målt live mod OpenRouter (`cost: 0`), og P41–P45 E2E-suiten er grøn (`26/26` + `17/17`). Live `steamgears.eu` kører **7.115.0**, mens repo `main` er på **7.118.1**.
- **Valgfri udvidelse (`admin-oprydning`):** Design-spec `docs/superpowers/specs/2026-12-10-admin-oprydning-design.md` (`1–2 d`) samt sessionens UI/navigations-udkast gemt i lokal backup (`git stash` / `scratch/sg_ui_overhaul_backup`).
- **Agentopgaver (uden ejer-gate når udrulning godkendes):**
  1. Luk sidste `0,19 d` og kør `python3 tools/release.py --check --guards --build-zip --out dist`.
  2. Udrul `7.118.1` live via `novamira_create-upload-link` + `novamira_run-wp-cli` og verificér live plugin-version via `tools/live_state.py`.
  3. Ved ejer-grønt lys på `admin-oprydning`: genåbn UI/navigations-udkastet mod spec'en og mål hvert punkt op mod `7.118.1`.

### Spor 2 — steamgears.eu Passive Income Relaunch (`steamgears-site` · `66,7 %`)

- **Nuværende stand:** `4 af 6` faser lukket (Plan + Fase 0 + Fase 1 + Fase 2). Fresh DB-backup (`2026-12-10 00:54`, `7,38 MB`), `37/37` gamle WC-tabeller droppet, `0` `/go/`- og `/shop/`-links, `19/19` `Uncategorized` kategoriseret, og **20/20 søjleartikler** lagt som kladder (`#2399–#2418`) med `151/151` gyldige interne links.
- **Fase 3 (`r4` — Monetisering, oprydning & trafik):**
  - **Ejer:** Tilmeld/godkend Awin og Amazon Associates, tilknyt eller del GSC + GA4-adgang.
  - **Agent:** Sæt `noindex` på `#2261`, `#2259` og 5 Short Stories; opdatér SEO-tekst på indlæg `292`, `296`, `295`, `550`, `699`; indsæt affiliate-links; publicér de 20 kladder `#2399–#2418`; eksekvér GSC-vækstplanen (`1,20 d`).
- **Fase 4 (`r5` — Pinterest & AI-billeder):**
  - **Ejer:** Giv Pinterest OAuth `boards:read`-scope og angiv én fælles billedgenereringsnøgle (OpenRouter / AI Engine).
  - **Agent:** Aktivér automatiske pins og planlagte billedkørsler for alle nye søjleartikler.

### Spor 3 — brygguiden.dk (`humle93/brygguiden.dk` · `873dab8`)

- **Nuværende stand:** Phase 2 `02-01` afsluttet (`deploy/keywords-29.json` med 29 søgeord og 26/26 beståede kannibaliseringstests). I repoet ligger **63** byggede sider (inkl. 3 interaktive værktøjer) samt **11 AI-illustrationer (16:9)** klargjort i sessionen på grenen `wip/ai-illustrations-pakke1`.
- **Fase 2 (`02-02` — Udrulning & Autopilot-opsætning):**
  - **Ejer:** Opret WordPress Application Password på `brygguiden.dk` og gem i CC.
  - **Agent:** Importér `deploy/keywords-29.json`, kør *Indholdsmaskinen* kladdetest, skift W3TC DB-cache fra `redis` til `file`, upload alle `63` SVG'er og push de `63` byggede sider live.
- **Fase 3 (Compliance, interaktive værktøjer & CWV):**
  - **Ejer + Agent:** Opsæt TCF v2.2 CMP og Site Kit / GSC.
  - **Agent:** Verificér og sæt live styling (`.bg-tool`-CSS) på `/udstyrs-finder/`, `/kaffe-beregner/` og `/kaffeabonnement-sammenligner/`, publicér de `15` planlagte indlæg og kør mobil CWV-audit.
- **Fase 4 (Indtjening):**
  - **Ejer:** Godkend AdSense (CC) og Partner-Ads / Adtraction affiliate-programmer.
  - **Agent:** Synkronisér `ads.txt` og opsæt `/go/`-redirects til Partner-Ads og Adtraction.
- **Fase 5 (Illustrationer & Dag-90):**
  - **Ejer:** Del AI Engine billednøgle.
  - **Agent:** Upload og erstat SVG-pladsholdere med de **11** færdige 16:9 AI-illustrationer (fra `wip/ai-illustrations-pakke1`) + evt. resterende artikelbilleder, og forbered Dag-90 trafik/konverteringsreview.

### Spor 4 — warpstorm.online (`humle93/warpstorm-site` · `a769f99` · GSD `3/6`)

- **Nuværende stand:** Fresh live-backup taget i `backups/live-20261210/` (21 filer). Phase 3 `03-01` er pauseret på Novamira-godkendelse og AdSense pub-ID-afklaring.
- **Fase 3 (`03-01` + Bølge 5):**
  - **Ejer:** Godkend Novamira `request_id: 03bedefc2abeea465ebddc2b5a9ade7a` (`warpstorm-adsense-1.4.0.zip`) og afklar `pub-3051998776166018` vs `pub-8388762344150338` på live WPCode `229` (40K sider).
  - **Agent:** Deaktivér WPCode `229` efter bekræftelse, upload `24` WebP-billeder med canary-test på `ID 46` og udrul `16` Bølge 5-indlæg/meta.
- **Fase 4 (Compliance & Theme):** Opsæt GDPR CMP for AdSense + GA4, verificér `/contact/` (`ID 13`) og ret fejl i Site Editor.
- **Fase 5 (GW-disclaimer & Bølge 6):** Synk `ID 19–23`, påfør GW-disclaimer på `ID 215–217`, gennemgå `17` kladder (`ID 231–257`), og publicér Bølge 6 non-GW (`wet-palette-diy` `ID 233` og `the-beacons` `ID 235`).
- **Fase 6 (Produktisering):** Klargør Henning's *How to Paint Your First Miniature* (`ID 231`) som betalt PDF/POD via Gumroad eller Payhip.

### Spor 5 — photonsleep.com & fælles 4-site automation (`SGAP_Site::PRESETS`)

- **Nuværende stand:** `noegle-guides-automatik-2026-12-10.md` dokumenterer deling på tværs af alle 4 sites (`steamgears.eu`, `brygguiden.dk`, `warpstorm.online`, `photonsleep.com`). `photonsleep.com` har `23` artikler der mangler gennemgang, men mangler Novamira OAuth-tilkobling.
- **Opgaver:**
  1. **Ejer:** Forbind Novamira OAuth til `photonsleep.com` (og tilføj evt. fælles Meta-/Pinterest-app-oplysninger + OpenRouter/AI Engine-nøgle).
  2. **Agent:** Auditér de `23` artikler på `photonsleep.com` (intern linking, schema, metadata og `noindex`/kvalitetstjek), genbrug den ene Meta-app, den ene Pinterest-app og OpenRouter/AI Engine på tværs af alle 4 sites via `SGAP_Site::PRESETS`.

### Spor 6 — Forum + Reddit (`P5` · `96,7 %`) & Miljø (`S5` · `60,3 %`)

- **Forum + Reddit (`P5`, `2,9 af 3,0 d`, rest `0,1 d`):**
  - Eneste restopgave er `F6`: indsæt shortcode `[steamgears_forum]`, tilføj subreddit term meta, og vælg enten **Spor A** (manuel UTM-sporing, hurtigst og nul API-vedligehold) eller **Spor B** (Reddit script-app + 2 refresh-rotationer fra ejeren).
- **Miljø, server og sandbox (`S5`, `1,9 af 3,15 d`, rest `1,25 d`):**
  - `S5.8` / `S5.11` (**AKUT**, dag 31/31 pr. 10/12): kør DB-backup-øvelsen og bekræft `RTO < 300 s`, `0` rækkeafvigelser, `0` mangler og `0` rester.
  - `S5.12`: tilføj repository-secrets `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` (og evt. `DB_PORT` / `DB_PREFIX`) så `.github/workflows/backup-doelse.yml` kan køre månedligt uden MCP.
  - `S5.1`: opret staging + SSL hos Simply.
  - `S5.7`: ret DNS `_dmarc` fra CNAME til TXT + bekræft DKIM.
  - `S5.8` rest: kør fuld staging restore-test og hæv backup-opbevaring til `≥ 14 dage`.
  - `S5.9`: aktivér GitHub branch protection på `main`.

### Spor 7 — Projektstyring & SocialPilot Android (`humle93/projektstyring` · `38ef39a`)

- **Nuværende stand:** Backend API, SQLite-database og CI er færdige. Fase 3 er åben.
- **Restopgaver:**
  - `2.3`: GitHub branch protection på `main` + stabil `git`/`rclone`-synkronisering.
  - `3.1` (Dashboard): inline-redigering, CSV-eksport og erstat ekstern CDN med lokal Tailwind.
  - `3.2` (Server/Termux): Termux:Boot autostart, Tailscale-adgang og sikre DB-migreringer.
  - `3.3` (Android APK): fysisk telefontest, foreground service-timer, offline-kø og release keystore til signeret APK.

### Spor 8 — Betingede / pauserede spor (`Cirla` & `KABINE`)

- **Cirla (`98,3 %`, `2,95 af 3,0 d`, rest `0,05 d` `C7`):** Slukket `28/11` efter ejerens beslutning. Ingen handling planlagt medmindre den genaktiveres.
- **KABINE (`97,5 %`, `19,5 af 20 t`, rest `0,5 t` `b8`):** Sat på pause `2/12 2026` efter ejerens beslutning. Afventer evt. senere genoptagelse.

---

## 4. Samlet rækkefølge: Ejer-tjekliste vs. Agent-eksekvering

For at maksimere fremdrift med færrest mulige afbrydelser bør ejeren tage blokeringerne samlet i denne rækkefølge:

| Trin | Hvad ejeren gør (1-gangshandlinger) | Hvad agenten eksekverer straks bagefter |
| --- | --- | --- |
| **1 (I dag)** | Godkend at DB-backup-øvelse (`S5.8`/`S5.11`) køres nu, og læg `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` ind som GitHub-secrets (`S5.12`). | Kører `wp_db_drill.py` + `db_drill_check.py`, nulstiller 31-dages-uret og aktiverer månedlig CI-øvelse. |
| **2 (I dag)** | Godkend Novamira `request_id: 03bedefc2abeea465ebddc2b5a9ade7a` (`warpstorm`) og bekræft AdSense pub-ID for WPCode `229`. | Færdiggør `warpstorm` Fase 3 (`24` WebP + `ID 46` + `16` Bølge 5-indlæg) og går videre til Fase 4–5. |
| **3 (I dag/i morgen)** | Godkend Autopilot `7.118.1` live-opgradering på `steamgears.eu` (og meld om `admin-oprydning` skal med). | Bygger og installerer `7.118.1` live via `release.py` + MCP og lukker sidste `0,19 d` (`100 %`). |
| **4 (Næste batch)** | Opret WP Application Password på `brygguiden.dk` (CC) + tilknyt TCF v2.2 / AdSense / Site Kit / AI Engine-nøgle. | Rul alle `63` sider, `29` søgeord, `63` SVG'er, `3` interaktive værktøjer og `11` 16:9 AI-illustrationer ud live. |
| **5 (Relaunch & 4-site)** | Awin/Amazon + GSC/GA4 + Pinterest `boards:read` + Novamira OAuth til `photonsleep.com` + valg af Reddit Spor A/B (`P5`). | Publicér `#2399–#2418`, luk `r4`+`r5` (`100 %`), revidér `23` `photonsleep`-artikler, luk `F6` (`100 %`). |
| **6 (Infrastruktur & Android)** | Simply DNS (`_dmarc` TXT/DKIM) + staging SSL (`S5.1`) + branch protection (`S5.9` + `2.3`) + fysisk Android-telefontest (`3.3`). | Færdiggør staging restore-verifikation (`S5.8`), Dashboard `3.1` og Termux/APK-pakning `3.2–3.3`. |
