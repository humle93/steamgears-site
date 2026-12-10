# Samlet roadmap for alle åbne projekter — portefølje pr. 10/12 2026 (efter /gsd-autonomous)

**Statusgrundlag (alle 6 aktive GitHub-repoer kørt igennem `/gsd-autonomous` d. 2026-12-10):** `steamgears-site` (`aab1490`, Autopilot `7.119.0`), `command-center` (`56326f2`, `v7.118.0`, PR #173 & #174 flettet), `brygguiden.dk` (`f66e380`), `warpstorm-site` (`e9cc30c`), `photonsleep.com` (`e021b23`), `projektstyring` (`6a082bc`, PR #1 flettet) og `projektstatus.json` pr. 2026-12-10.

Dette dokument samler samtlige åbne projekter, faser, afhængigheder og ejer-gates på tværs af hele porteføljen efter `/gsd-autonomous`. Samtlige `39` GSD-faser på tværs af de 6 repoer har nu validerede `CONTEXT.md`- og `PLAN.md`-filer på disk (`gsd-tools.cjs`), alt ublokeret kodearbejde er flettet og testet i CI, og **kun reelle menneskelige checkpoints (`human_needed` / `autonomous: false`) udestår**.

---

## 1. Akutte frister og straks-handlinger (næste 24–48 timer)

| Prioritet | Spor | Hvad haster og hvorfor | Ejer-handling / Godkendelse |
| --- | --- | --- | --- |
| **P0 — I DAG / I MORGEN** | **steamgears.eu Miljø (`S5.8` / `S5.11`)** | Seneste månedlige DB-backup-øvelse er fra **2026-11-09**. Værnet `tools/db_drill_check.py` har grænse på **31 dage** (`RTO < 300 s`, 0 rækkeafvigelser/mangler/rester). Dag **31 af 31** falder **2026-12-10 / 2026-12-11** — herefter bliver `tools/natlige-vaern.sh` rød. | Læg `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` i GitHub Secrets (`S5.12`) og kør `backup-doelse.yml`, **eller** godkend straks-kørsel af `tools/wp_db_drill.py` over MCP. |
| **P0 — HURTIG `wp-admin` GATE** | **warpstorm.online (`03-02` AdSense & Setup)** | Plan `03-01` (24 WebP + 17 Bølge 5-indlæg) er **udrullet live**. Plan `03-02` kan ikke bruge Novamira `03bedefc2abeea465ebddc2b5a9ade7a` pga. kendt PHP `8.5.13` `$group`-fejl i Novamira `2.0.2`. | 1) Vælg publisher-ID (`ca-pub-3051998776166018` vs `ca-pub-8388762344150338`). 2) Upload `warpstorm-adsense.zip` (`v1.4.0`) + `warpstorm-setup.zip` (`v2.1.0`) manuelt i `wp-admin → Plugins → Upload`. 3) Slå WPCode snippet `229` fra. |
| **P1 — SAMLET UDRULNING** | **Command Center (`v7.118.0`) + Autopilot (`7.119.0`)** | Begge kodebaser er færdigtestede på `main`: CC **`v7.118.0`** (`791/791` pytest PASS, PR #173 + #174 flettet) og Autopilot **`7.119.0`** (`1 895` smoke PASS, SHA-256 `f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e`). Live kører CC `v7.103.0` og `steamgears.eu` `7.115.0`. | Godkend GitHub-tag `v7.119.0` + live-udrulning af Autopilot `7.119.0`, og opgradér produktionsserverens Command Center til `v7.118.0+` med `CC_PUBLIC_URL=https://…`. |
| **P1 — LAUNCH** | **brygguiden.dk (`02-02`) & photonsleep.com (`Fase 03/04/06/10`)** | `brygguiden.dk` (`ads.txt` nu synkroniseret til `pub-3051998776166018`!) har `63` sider, `63` SVG'er og `29` søgeord klar; `photonsleep.com` har `45/45` artikler + WebPs verificeret (`37` operationer i `docs/LIVE-SYNC-QUEUE.md`). | Opret WP Application Password på `brygguiden.dk` (CC); kør Complianz + Site Kit + `novamira auth login --device` + Amazon US/UK affiliate på `photonsleep.com`. |

---

## 2. Samlet statusmatrix — alle projekter pr. 2026-12-10

### 2.1 Åbne og betingede/pauserede spor (11 spor på tværs af 6 repoer)

| Projekt og repo | Målt status (genberegnelig) | GSD-faser & planer på disk | Næste direkte menneskelige checkpoint |
| --- | --- | --- | --- |
| **1. Steamgears Autopilot** (`humle93/steamgears-site`) | **99,4 %** (`49,56 / 49,85 d`, rest `0,29 d`) · Repo `7.119.0` (`1 895` smoke PASS) | **`2 / 7`** complete (`passed`) · **`7 / 7`** faser har `PLAN.md` · Phase 3 `human_needed` | Tag/udrul `7.119.0` live (`7.115.0 → 7.119.0`) mod CC `v7.118.0+` og luk `P41`, `P43–P46`, `P9.8`, `P33` |
| **2. Command Center** (`humle93/command-center`) | **`20,0 %`** faser (`1 / 5`) · **`60,0 %`** kriterier (`9 / 15`) · **`77,3 %`** krav (`17 / 22`) · Repo `v7.118.0` (`791` pytest PASS) | **`1 / 5`** complete (`passed`) · Phase 2 executed (`human_needed`) · **`5 / 5`** faser har `PLAN.md` | Opgradér produktions-CC `v7.103.0 → v7.118.0+` (`CC_PUBLIC_URL`), 1 live forside-*Anvend/Fortryd*, fysisk DS8-mobiltest, ægte affiliate-CSV og 2–3 domæner |
| **3. steamgears.eu Relaunch** (`humle93/steamgears-site`) | **66,7 %** (`4 / 6` faser) | GSD Phase 4 (`04-01-PLAN.md` klar) | Awin/Amazon/GSC/GA4 + `noindex`-valg + publicér `#2399–#2418` + Pinterest `boards:read` & billednøgle |
| **4. brygguiden.dk** (`humle93/brygguiden.dk`) | `projektstatus.json`: **61,4 %** (`62 / 101`) · Repo GSD: **66,7 %** (`26 / 39`, `31/31` tests PASS) | **`1 / 5`** complete (`passed`) · **`6 / 6`** planer (`2 / 6` udført = `33 %`) · Phase 2 `human_needed` | WP Application Password i CC (`02-02`) + TCF v2.2 CMP/Site Kit (`03-01`) + OpenAI-billednøgle & MWAPI-fornyelse (`05-01`) |
| **5. warpstorm.online** (`humle93/warpstorm-site`) | GSD **33,3 %** faser (`2 / 6`) · **42,9 %** planer (`3 / 7`, `03-01` Bølge 5 live!) | **`2 / 6`** complete (`passed`) · **`7 / 7`** planer (`3 / 7` udført) · Phase 3 `human_needed` | Vælg AdSense pub-ID (`6018` vs `8338`), manuel `wp-admin` upload af `warpstorm-adsense.zip` + `warpstorm-setup.zip`, slå WPCode `229` fra |
| **6. photonsleep.com** (`humle93/photonsleep.com`) | GSD **43,8 %** faser (`7 / 16`) · **63,2 %** slices (`12 / 19`) · Drejebog **62,1 %** (`18 / 29`) · Korpus **100 %** (`45 / 45`) | **`7 / 16`** complete (`passed`, inkl. Phase 13) · **`16 / 16`** faser har `PLAN.md` (`18` rod-planer) | Complianz (`03`), Site Kit OAuth (`04`), Novamira device-login (`06/10/13`), Amazon US/UK ID'er (`09/10`), Pinterest (`11`) |
| **7. Projektstyring & Android** (`humle93/projektstyring`) | **71,1 %** (`27 / 38` roadmap-rækker efter PR #1 `cfeff58`, `174` pytest PASS) | **`1 / 5`** complete (`passed`, Phase 3 Web `7/7`) · **`5 / 5`** faser har `PLAN.md` · Phase 1–2 `human_needed` | `rclone config reconnect gdrive:` (`SYNC-02`), branch protection (`GIT-05`), fysisk Termux/Tailscale/APK-test, release keystore og arkiv-valg for `socialpilot-android` |
| **8. Forum + Reddit (`P5`)** (`humle93/steamgears-site`) | **96,7 %** (`2,9 / 3,0 d`, rest `0,1 d` `F6`) | GSD Phase 5 (`05-01-PLAN.md` klar) | Godkend `[steamgears_forum]`-siden + vælg Spor A (manuel UTM) eller Spor B (Reddit script-app) |
| **9. steamgears.eu Miljø (`S5`)** (`humle93/steamgears-site`) | **60,3 %** (`1,9 / 3,15 d`, rest `1,25 d`) | GSD Phase 6 (`06-01-PLAN.md` klar) | **AKUT** DB-backup-øvelse (`10.–11/12`), `DB_*` secrets, Simply staging/SSL + DNS `_dmarc`/DKIM, GitHub Pro |
| **10. Cirla — AI-modul** (`steamgears-site`, betinget) | **98,3 %** (`2,95 / 3,0 d`, rest `0,05 d` `C7`) | GSD Phase 7 (`07-01-PLAN.md` klar) | Slukket 28/11 af ejeren; røres kun hvis ejeren aktivt ønsker genaktivering |
| **11. KABINE — Bil-interiør** (`steamgears-site`, PÅ PAUSE) | **97,5 %** (`19,5 / 20 t`, rest `0,5 t` `b8`) | Uden for GSD (på pause) | Sat på pause 2/12 2026 efter ejerens beslutning |

### 2.2 Afsluttede og verificerede spor (`100 %` i `projektstatus.json`)

Følgende **6 projekter** er færdigverificerede på `100 %`:
- **steamgears.eu — site-optimering (`S0–S4`):** `100 %` (`20,95 af 20,95 d`, butiksdelen fjernet 2/12).
- **Dark academia-rebrand:** `100 %` (`12,4 af 12,4 t`, Batch 1–4 + Mobil-CSS).
- **SEO-indholdsproduktion:** `100 %` (`14 af 14 guides`, daglig drift kører).
- **Døde internlinks:** `100 %` (`39 af 39 links`).
- **Niche-butik — plugin P4:** `100 %` (`1 af 1 d`, butiksdelen fjernet 2/12).
- **Steamgears.eu — GSC SEO-strategi:** `100 %` (`0,5 af 0,5 d`).

---

## 3. Detaljeret status og næste trin pr. åbent spor

### Spor 1 — Steamgears Autopilot (`humle93/steamgears-site` · `aab1490` · `99,4 %` · `7.119.0`)

- **Udført i `/gsd-autonomous`:** Phase 1 & 2 normaliseret til `passed` (`2/7` i `gsd-tools.cjs`). Phase 3 (`03-01-PLAN.md` & `03-VERIFICATION.md` `human_needed`) opdateret til `7.119.0` og lokal pre-flight bestået: **`1 895 PASS / 0 FAIL`** i `smoke.php`, alle release-værn grønne og deterministisk zip verificeret (`575 317 B`, SHA-256 `f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e`). Phase 4–7 planlagt på disk.
- **Ejer-checkpoint:** Godkend tag/release `v7.119.0` og live-installation på `steamgears.eu` (`7.115.0 → 7.119.0`) + søstersites sammen med Command Center `v7.118.0+`.
- **Agent bagefter:** Kører live-verifikation (`live_state.py`, `P41` SSO-klik, `P47` `/operations`+`/niche`+`/unpair`, `P43–P46`, `P9.8`, `P33`) og lukker de sidste `0,29 d` til `100 %`.

### Spor 2 — Command Center (`humle93/command-center` · `56326f2` · `v7.118.0`)

- **Udført i `/gsd-autonomous`:** Både **PR #174** (`v7.117.0` Wave 3 `X-Op-Id`, `/unpair`, `DEP-01.3`, `brygguiden.dk`-feed) og **PR #173** (`v7.118.0` Phase 2 forside-titel/meta `REQ-15`, `#fragment`/`?query`-værn og `_clean_meta()`-paritet) er flettet ind på `main` med **`791/791` pytest PASS** og grøn `ci_check.sh`. Phase 2 står på `human_needed` (`3/4`), og Phase 3–5 har validerede `CONTEXT.md` + `0X-01-PLAN.md`.
- **Ejer-checkpoints:**
  1. **Phase 2 & 3:** Sæt `CC_PUBLIC_URL=https://…` og opgradér produktionsserveren (`v7.103.0 → v7.118.0+`), kør én live forside-*Anvend* + *Fortryd* mod Autopilot `7.119.0`, og gennemfør fysisk DS8-berøringstest på telefon (5 områder, 23 faner).
  2. **Phase 4:** Upload første ægte affiliate-CSV (`approved`/`paid`) i **Indtjening** på et affiliate-projekt (`0,00` afvigelse, `0` dubletter).
  3. **Phase 5:** Køb/opret 2–3 HTTPS WordPress-domæner med Autopilot `7.119.0`, par via `sgap1.`-kode, tjek grøn **Preflight** og kør `confirm_real=true` kladde-udrulning.

### Spor 3 — steamgears.eu Passive Income Relaunch (`04-01-PLAN.md` · `66,7 %`)

- **Nuværende stand:** `4 af 6` faser lukket (`37/37` WC-tabeller droppet, `20/20` kladder `#2399–#2418` live, GSC-vækstværktøj klar).
- **Ejer-checkpoint:** Oplys Awin/Amazon Associates-ID'er, tilknyt GSC/GA4, vælg `noindex` på `#2261`, `#2259` og 5 Short Stories, godkend publicering af `#2399–#2418`, og tilføj Pinterest `boards:read` + billednøgle.
- **Agent bagefter:** Indsætter affiliate-links, udfører GSC-vækstplanen, publicerer `#2399–#2418` og aktiverer Pinterest-flowet (`6/6 = 100 %`).

### Spor 4 — brygguiden.dk (`humle93/brygguiden.dk` · `f66e380` · GSD `26/39 = 66,7 %`)

- **Udført i `/gsd-autonomous`:** `assets/ads.txt` er synkroniseret med live `pub-3051998776166018` (`0` advarsler i `build_site.py --check`, `31/31` tests PASS), og `02-02-PLAN.md` (`human_needed`), `03-01-PLAN.md` og `05-01-PLAN.md` er klar (`6/6` planer på disk).
- **Ejer-checkpoints:** (1) WP Application Password i CC + ok til W3TC `file`-cache (`02-02`); (2) Google TCF v2.2 CMP + Site Kit (`03-01`); (3) Partner-Ads / Adtraction (`04-01`); (4) OpenAI-billednøgle i AI Engine + fornyelse af MWAPI `401`-nøgle (`05-01`).
- **Agent bagefter:** Synker `63` SVG'er, `63` kladder og `29` søgeord, verificerer `.bg-tool` interaktive beregnere, genererer `16:9` WebP-illustrationer og lukker de `13` resterende roadmap-punkter.

### Spor 5 — warpstorm.online (`humle93/warpstorm-site` · `e9cc30c` · GSD `2/6` faser, `3/7` planer)

- **Udført i `/gsd-autonomous`:** Plan `03-01` (`24` WebP + `17` Bølge 5-posts + `_warpstorm_disable_ads = "1"` på `ID 19–23`) er dokumenteret udrullet live. `03-VERIFICATION.md` (`human_needed`) samt `04-01-PLAN.md`, `05-01-PLAN.md` og `06-01-PLAN.md` er oprettet (`verify.py` + `preflight_wave5.py --offline` PASS).
- **Ejer-checkpoint (`03-02`):** Bekræft AdSense publisher-ID (`ca-pub-3051998776166018` vs `ca-pub-8388762344150338`), upload `adsense/warpstorm-adsense.zip` (`v1.4.0`) + `deploy/plugin/warpstorm-setup.zip` (`v2.1.0`) manuelt i `wp-admin` (uden om Novamira `03bedefc...`), og deaktivér WPCode snippet `229`.
- **Agent bagefter:** Verificerer annoncefri begynder-guides (`ID 19–23`) + mobil-CSS (`375 px`) og eksekverer Fase 4–6.

### Spor 6 — photonsleep.com (`humle93/photonsleep.com` · `e021b23` · GSD `7/16 = 43,8 %`, Drejebog `18/29 = 62,1 %`)

- **Udført i `/gsd-autonomous`:** Phase 13 verificeret `passed` (`7/16` complete i `gsd-tools.cjs`, `45/45` artikler + WebPs `ALL PASS`), Phase 03 mappekollision løst, og kanoniske planer tilføjet for Phase 03, 04, 11 og 12 (`16/16` faser planlagt).
- **Ejer-checkpoints:** Complianz (`03`), Site Kit OAuth (`04`), `novamira auth login 'https://photonsleep.com/' --device` + YMYL-ja (`06/10/13`), Amazon US/UK tracking-ID'er + disclosure (`09/10`), Pinterest Business (`11`), outreach-konti (`14`) og AdSense ved 25–30 live artikler (`15`).

### Spor 7 — Projektstyring & SocialPilot Android (`humle93/projektstyring` · `6a082bc` · `27/38 = 71,1 %`)

- **Udført i `/gsd-autonomous`:** PR #1 (`cfeff58`, `52` commits) merget med `174/174` pytest PASS, Phase 3 (`03-web-dashboard`) verificeret `passed` (`1/5` complete i `gsd-tools.cjs`), og `01-01-PLAN.md` (`human_needed` `6/7`), `02-01-PLAN.md` (`human_needed` `7/8`), `04-01-PLAN.md` og `05-01-PLAN.md` lagt på disk.
- **Ejer-checkpoints (`11` rækker):** `rclone config reconnect gdrive:` (`SYNC-02`), GitHub branch protection på `main` (`GIT-05`), fysisk telefon med Termux/Termux:Boot/Tailscale (`04-01`), `ANDROID_KEYSTORE_*` i GitHub Secrets + fysisk APK-test + beslutning om arkivering af `humle93/socialpilot-android` (`05-01`).

### Spor 8 — Forum + Reddit (`05-01-PLAN.md`), Miljø (`06-01-PLAN.md`), Cirla (`07-01-PLAN.md`) & KABINE

- **Forum + Reddit (`96,7 %`, rest `0,1 d`):** Godkend `[steamgears_forum]`-siden og vælg Spor A (manuel UTM) eller Spor B (Reddit script-app).
- **Miljø (`60,3 %`, rest `1,25 d`):** **AKUT** DB-backup-øvelse i dag/i morgen (`S5.8`/`S5.11` + `S5.12` `DB_*`-secrets), Simply staging/SSL (`S5.1`), DNS `_dmarc`/DKIM (`S5.7`) og GitHub Pro (`S5.9`).
- **Cirla (`98,3 %`, slukket 28/11)** & **KABINE (`97,5 %`, på pause 2/12):** Røres ikke uden ejerens ønske.

---

## 4. Samlet rækkefølge: Ejer-tjekliste vs. Agent-eksekvering

| Trin | Hvad ejeren gør (1-gangshandlinger) | Hvad agenten eksekverer straks bagefter |
| --- | --- | --- |
| **1 (I dag — akut)** | Læg `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` i GitHub Secrets (`S5.12`) eller giv MCP-adgang til `wp_db_drill.py`. | Kører `db_drill_ci.py` / `wp_db_drill.py`, nulstiller 31-dages-uret og holder `natlige-vaern.sh` grøn. |
| **2 (I dag — warpstorm)** | Bekræft AdSense pub-ID (`6018` vs `8338`), upload `warpstorm-adsense.zip` + `warpstorm-setup.zip` i `wp-admin`, og slå WPCode `229` fra. | Genpakker zip hvis `6018` vælges, verificerer live HTML/CSS (`03-02` → `passed`) og starter `warpstorm` Fase 4–5. |
| **3 (CC + Autopilot)** | Godkend GitHub-tag `v7.119.0` + live-opgradering af Autopilot `7.119.0` og opgradér serverens CC til `v7.118.0+` (`CC_PUBLIC_URL`). | Lukker Autopilot Phase 3 (`0,29 d` → `100 %`) og CC Phase 2 (`100 %`), klar til din fysiske DS8-mobiltest (CC Phase 3). |
| **4 (brygguiden & photonsleep)** | WP App Password + TCF + OpenAI/MWAPI på `brygguiden.dk`; Complianz + Site Kit + Novamira device-login + Amazon US/UK på `photonsleep.com`. | Udruller `63` sider, `63` SVG'er og `29` søgeord på `brygguiden.dk`; synker de `37` `LIVE-SYNC-QUEUE`-opgaver og `/go/`-links på `photonsleep.com`. |
| **5 (Relaunch & Reddit)** | Awin/Amazon + GSC/GA4 + Pinterest `boards:read` på `steamgears.eu` + valg af Reddit Spor A/B (`P5`). | Publicerer `#2399–#2418`, lukker Relaunch Phase 4 (`100 %`) og Forum/Reddit Phase 5 (`100 %`). |
| **6 (Infrastruktur & Android)** | Simply DNS/staging (`S5.1`, `S5.7`), branch protection (`S5.9`, `GIT-05`), `rclone` OAuth, keystore, fysisk Termux/APK-test og arkiv-valg for `socialpilot-android`. | Lukker `S5` (`100 %`) og `projektstyring` (`27/38 → 38/38 = 100 %`). |
