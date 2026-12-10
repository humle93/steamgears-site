# Samlet roadmap for alle åbne projekter — portefølje pr. 10/12 2026 (efter /gsd-autonomous)

**Statusgrundlag (alle 6 aktive GitHub-repoer kørt igennem `/gsd-autonomous` + 4 ejerbeslutninger udført d. 2026-12-10):** `steamgears-site` (`c19ad25` + GitHub Release **`v7.119.0`** udgivet), `command-center` (`56326f2`, `v7.118.0`, PR #173 & #174 flettet), `brygguiden.dk` (`f66e380`), `warpstorm-site` (`177fa0c`, `ca-pub-3051998776166018` genpakket), `photonsleep.com` (`e021b23`), `projektstyring` (`23ce6ab`, `73,7 %`, `socialpilot-android` arkiveret) og `projektstatus.json` pr. 2026-12-10.

Dette dokument samler samtlige åbne projekter, faser, afhængigheder og ejer-gates på tværs af hele porteføljen efter `/gsd-autonomous`. Samtlige `39` GSD-faser på tværs af de 6 repoer har validerede `CONTEXT.md`- og `PLAN.md`-filer på disk (`gsd-tools.cjs`), alt ublokeret kodearbejde er flettet og testet i CI, og **kun reelle menneskelige checkpoints i eksterne paneler (`wp-admin`, Simply, GitHub Secrets, telefon) udestår**.

---

## 1. Akutte frister og straks-handlinger (næste 24–48 timer)

| Prioritet | Spor | Hvad haster og hvorfor | Ejer-handling / Godkendelse |
| --- | --- | --- | --- |
| **P0 — I DAG / I MORGEN** | **steamgears.eu Miljø (`S5.8` / `S5.11`)** | Seneste månedlige DB-backup-øvelse er fra **2026-11-09**. Værnet `tools/db_drill_check.py` har grænse på **31 dage** (`RTO < 300 s`, 0 rækkeafvigelser/mangler/rester). Dag **31 af 31** falder **2026-12-10 / 2026-12-11** — herefter bliver `tools/natlige-vaern.sh` rød. | Læg `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` i GitHub Secrets (`S5.12`) og kør `backup-doelse.yml`, **eller** godkend straks-kørsel af `tools/wp_db_drill.py` over MCP. |
| **P0 — KLAR TIL `wp-admin` UPLOAD** | **warpstorm.online (`03-02` AdSense & Setup)** | Plan `03-01` (24 WebP + 17 Bølge 5-indlæg) er **udrullet live**, og `adsense/warpstorm-adsense.zip` (`v1.4.0`) er nu **genpakket med dit bekræftede `ca-pub-3051998776166018`** (`177fa0c`). | 1) Upload `adsense/warpstorm-adsense.zip` (`v1.4.0`) + `deploy/plugin/warpstorm-setup.zip` (`v2.1.0`) i `wp-admin → Plugins → Upload`. 2) Slå WPCode snippet `229` fra. |
| **P1 — 1-KLIK UDRULNING KLAR** | **Command Center (`v7.118.0`) + Autopilot (`7.119.0`)** | **GitHub Release `v7.119.0` er nu udgivet** på `releases/latest` med zip + SHA-256 (klar til 1-klik selvopdatering i WP-admin!), og CC **`v7.118.0`** (`791/791` pytest PASS, PR #173 + #174 flettet) ligger på `main`. | Klik 1-klik selvopdatering til `7.119.0` i `wp-admin` på `steamgears.eu` + søstersites, og opgradér serverens Command Center til `v7.118.0+` med `CC_PUBLIC_URL=https://…`. |
| **P1 — LAUNCH** | **brygguiden.dk (`02-02`) & photonsleep.com (`Fase 03/04/06/10`)** | `brygguiden.dk` (`ads.txt` synkroniseret til `pub-3051998776166018`) har `63` sider, `63` SVG'er og `29` søgeord klar; `photonsleep.com` har `45/45` artikler + WebPs verificeret (`37` operationer i `docs/LIVE-SYNC-QUEUE.md`). | Opret WP Application Password på `brygguiden.dk` (CC); kør Complianz + Site Kit + `novamira auth login --device` + Amazon US/UK affiliate på `photonsleep.com`. |

---

## 2. Samlet statusmatrix — alle projekter pr. 2026-12-10

### 2.1 Åbne og betingede/pauserede spor (11 spor på tværs af 6 repoer)

| Projekt og repo | Målt status (genberegnelig) | GSD-faser & planer på disk | Næste direkte menneskelige checkpoint |
| --- | --- | --- | --- |
| **1. Steamgears Autopilot** (`humle93/steamgears-site`) | **99,4 %** (`49,56 / 49,85 d`, rest `0,29 d`) · **Release `v7.119.0` udgivet** (`1 895` smoke PASS) | **`2 / 7`** complete (`passed`) · **`7 / 7`** faser har `PLAN.md` · Phase 3 `human_needed` | Opdatér live-sites via 1-klik selvopdatering (`7.115.0 → 7.119.0`) mod CC `v7.118.0+` og luk `P41`, `P43–P46`, `P9.8`, `P33` |
| **2. Command Center** (`humle93/command-center`) | **`20,0 %`** faser (`1 / 5`) · **`60,0 %`** kriterier (`9 / 15`) · **`77,3 %`** krav (`17 / 22`) · Repo `v7.118.0` (`791` pytest PASS) | **`1 / 5`** complete (`passed`) · Phase 2 executed (`human_needed`) · **`5 / 5`** faser har `PLAN.md` | Opgradér produktions-CC `v7.103.0 → v7.118.0+` (`CC_PUBLIC_URL`), 1 live forside-*Anvend/Fortryd*, fysisk DS8-mobiltest, ægte affiliate-CSV og 2–3 domæner |
| **3. steamgears.eu Relaunch** (`humle93/steamgears-site`) | **66,7 %** (`4 / 6` faser) | GSD Phase 4 (`04-01-PLAN.md` klar) | Awin/Amazon/GSC/GA4 + `noindex`-valg + publicér `#2399–#2418` + Pinterest `boards:read` & billednøgle |
| **4. brygguiden.dk** (`humle93/brygguiden.dk`) | `projektstatus.json`: **61,4 %** (`62 / 101`) · Repo GSD: **66,7 %** (`26 / 39`, `31/31` tests PASS) | **`1 / 5`** complete (`passed`) · **`6 / 6`** planer (`2 / 6` udført = `33 %`) · Phase 2 `human_needed` | WP Application Password i CC (`02-02`) + TCF v2.2 CMP/Site Kit (`03-01`) + OpenAI-billednøgle & MWAPI-fornyelse (`05-01`) |
| **5. warpstorm.online** (`humle93/warpstorm-site`) | GSD **33,3 %** faser (`2 / 6`) · **42,9 %** planer (`3 / 7`, `03-01` Bølge 5 live + `ca-pub-3051998776166018` pakket!) | **`2 / 6`** complete (`passed`) · **`7 / 7`** planer (`3 / 7` udført) · Phase 3 `human_needed` | Manuel `wp-admin` upload af `warpstorm-adsense.zip` (`1 599 B`) + `warpstorm-setup.zip` (`5 601 B`) og deaktivér WPCode `229` |
| **6. photonsleep.com** (`humle93/photonsleep.com`) | GSD **43,8 %** faser (`7 / 16`) · **63,2 %** slices (`12 / 19`) · Drejebog **62,1 %** (`18 / 29`) · Korpus **100 %** (`45 / 45`) | **`7 / 16`** complete (`passed`, inkl. Phase 13) · **`16 / 16`** faser har `PLAN.md` (`18` rod-planer) | Complianz (`03`), Site Kit OAuth (`04`), Novamira device-login (`06/10/13`), Amazon US/UK ID'er (`09/10`), Pinterest (`11`) |
| **7. Projektstyring & Android** (`humle93/projektstyring`) | **73,7 %** (`28 / 38` roadmap-rækker efter PR #1 `cfeff58` + arkivering af `socialpilot-android`, `174` pytest PASS) | **`1 / 5`** complete (`passed`, Phase 3 Web `7/7`) · **`5 / 5`** faser har `PLAN.md` · Phase 1–2 `human_needed` | `rclone config reconnect gdrive:` (`SYNC-02`), branch protection (`GIT-05`), fysisk Termux/Tailscale/APK-test og release keystore (`10` rækker) |
| **8. Forum + Reddit (`P5`)** (`humle93/steamgears-site`) | **96,7 %** (`2,9 / 3,0 d`, rest `0,1 d` `F6`) · **Spor A låst 10/12** | GSD Phase 5 (`05-01-PLAN.md` låst på Spor A) | Aktivér `[steamgears_forum]`-siden på `steamgears.eu` (`7.119.0+`) — ingen Reddit API-nøgler kræves |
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

### Spor 1 — Steamgears Autopilot (`humle93/steamgears-site` · `c19ad25` + Release `v7.119.0` · `99,4 %`)

- **Udført:** Phase 1 & 2 `passed` (`2/7`). **GitHub Release `v7.119.0` er bygget og udgivet** på `releases/latest` (run `48597771324`, `steamgears-autopilot-v7.119.0.zip` `575 317 B`, SHA-256 `f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e`, `1 895 PASS / 0 FAIL` i `smoke.php`).
- **Ejer-checkpoint:** Klik 1-klik selvopdatering til `7.119.0` i `wp-admin` på `steamgears.eu` (`7.115.0 → 7.119.0`) + søstersites sammen med Command Center `v7.118.0+`.
- **Agent bagefter:** Verificerer `P41`, `P47`, `P43–P46`, `P9.8` og `P33` live og lukker de sidste `0,29 d` til `100 %`.

### Spor 2 — Command Center (`humle93/command-center` · `56326f2` · `v7.118.0`)

- **Udført:** Både **PR #174** (`v7.117.0` Wave 3) og **PR #173** (`v7.118.0` Phase 2 forside-titel/meta `REQ-15`) er flettet på `main` (`791/791` pytest PASS, `ci_check.sh` PASS). Phase 2 står på `human_needed` (`3/4`), og Phase 3–5 er planlagt.
- **Ejer-checkpoints:** (1) Opgradér produktions-CC (`v7.103.0 → v7.118.0+`, `CC_PUBLIC_URL`), kør én live forside-*Anvend* + *Fortryd* (lukker Phase 2) og fysisk DS8-telefontest (lukker Phase 3); (2) upload første ægte affiliate-CSV (Phase 4); (3) køb/par 2–3 niche-domæner med Autopilot `7.119.0` (Phase 5).

### Spor 3 — steamgears.eu Passive Income Relaunch (`04-01-PLAN.md` · `66,7 %`)

- **Nuværende stand:** `4 af 6` faser lukket (`37/37` WC-tabeller droppet, `20/20` kladder `#2399–#2418` live).
- **Ejer-checkpoint:** Awin/Amazon Associates-ID'er, GSC/GA4, `noindex`-valg, publicerings-ja for `#2399–#2418` og Pinterest `boards:read` + billednøgle.

### Spor 4 — brygguiden.dk (`humle93/brygguiden.dk` · `f66e380` · GSD `26/39 = 66,7 %`)

- **Udført:** `assets/ads.txt` synkroniseret til `pub-3051998776166018` (`31/31` tests PASS), `6/6` planer klar.
- **Ejer-checkpoints:** WP Application Password i CC + W3TC `file`-cache (`02-02`), TCF v2.2 CMP + Site Kit (`03-01`), Partner-Ads / Adtraction (`04-01`) og OpenAI-billednøgle + MWAPI-fornyelse (`05-01`).

### Spor 5 — warpstorm.online (`humle93/warpstorm-site` · `177fa0c` · GSD `2/6` faser, `3/7` planer)

- **Udført:** Plan `03-01` (`24` WebP + `17` Bølge 5-posts) er live, og `adsense/warpstorm-adsense.zip` (`v1.4.0`, `1 599 B`, SHA-256 `3e9ebbeeef558f9a7193a042276e40df253b2c39342c255e31b9dc09801a08a9`) er **genpakket med `ca-pub-3051998776166018`** (`verify.py` + `preflight_wave5.py --offline` PASS).
- **Ejer-checkpoint (`03-02`):** Upload `adsense/warpstorm-adsense.zip` (`v1.4.0`) + `deploy/plugin/warpstorm-setup.zip` (`v2.1.0`) manuelt i `wp-admin`, og deaktivér WPCode snippet `229`.

### Spor 6 — photonsleep.com (`humle93/photonsleep.com` · `e021b23` · GSD `7/16 = 43,8 %`, Drejebog `18/29 = 62,1 %`)

- **Udført:** Phase 13 verificeret `passed` (`7/16` complete, `45/45` artikler + WebPs PASS), alle `16/16` faser har `PLAN.md`.
- **Ejer-checkpoints:** Complianz (`03`), Site Kit OAuth (`04`), `novamira auth login 'https://photonsleep.com/' --device` + YMYL-ja (`06/10/13`), Amazon US/UK tracking-ID'er (`09/10`), Pinterest Business (`11`), outreach (`14`) og AdSense ved 25–30 live artikler (`15`).

### Spor 7 — Projektstyring & SocialPilot Android (`humle93/projektstyring` · `23ce6ab` · `28/38 = 73,7 %`)

- **Udført:** PR #1 (`cfeff58`) merget (`174/174` pytest PASS), Phase 3 (`03-web-dashboard`) `passed`, og **`humle93/socialpilot-android` arkiveret på GitHub (`APP-08` `✅`, `27/38 → 28/38 = 73,7 %`)**.
- **Resterende `10` ejer-rækker:** `rclone config reconnect gdrive:` (`SYNC-02`), GitHub branch protection på `main` (`GIT-05`), fysisk telefon med Termux/Termux:Boot/Tailscale (`04-01`) samt `ANDROID_KEYSTORE_*` i GitHub Secrets + fysisk APK-test (`05-01`).

### Spor 8 — Forum + Reddit (`05-01-PLAN.md`), Miljø (`06-01-PLAN.md`), Cirla (`07-01-PLAN.md`) & KABINE

- **Forum + Reddit (`96,7 %`, rest `0,1 d`):** **Spor A låst 10/12** (ingen Reddit API-nøgler); mangler kun live-aktivering af `[steamgears_forum]`-siden på `7.119.0+`.
- **Miljø (`60,3 %`, rest `1,25 d`):** **AKUT** DB-backup-øvelse i dag/i morgen (`S5.8`/`S5.11` + `S5.12` `DB_*`-secrets), Simply staging/SSL (`S5.1`), DNS `_dmarc`/DKIM (`S5.7`) og GitHub Pro (`S5.9`).
- **Cirla (`98,3 %`, slukket 28/11)** & **KABINE (`97,5 %`, på pause 2/12):** Urørte.

---

## 4. Samlet rækkefølge: Ejer-tjekliste vs. Agent-eksekvering

| Trin | Hvad ejeren gør (1-gangshandlinger) | Hvad agenten eksekverer straks bagefter |
| --- | --- | --- |
| **1 (I dag — akut)** | Læg `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` i GitHub Secrets (`S5.12`) eller giv MCP-adgang til `wp_db_drill.py`. | Kører `db_drill_ci.py` / `wp_db_drill.py`, nulstiller 31-dages-uret og holder `natlige-vaern.sh` grøn. |
| **2 (I dag — warpstorm)** | Upload de to færdigpakkede zips (`warpstorm-adsense.zip` med `pub-6018` + `warpstorm-setup.zip`) i `wp-admin` og slå WPCode `229` fra. | Verificerer annoncefri 40K-guides (`ID 19–23`) + mobil-CSS (`03-02` → `passed`) og fortsætter til Fase 4–5. |
| **3 (CC + Autopilot)** | Klik 1-klik selvopdatering til `v7.119.0` i `wp-admin` på sites og opgradér serverens CC til `v7.118.0+` (`CC_PUBLIC_URL`). | Lukker Autopilot Phase 3 (`0,29 d` → `100 %`), Forum Phase 5 (`Spor A` → `100 %`) og CC Phase 2 (`100 %`). |
| **4 (brygguiden & photonsleep)** | WP App Password + TCF + OpenAI/MWAPI på `brygguiden.dk`; Complianz + Site Kit + Novamira device-login + Amazon US/UK på `photonsleep.com`. | Udruller `63` sider, `63` SVG'er og `29` søgeord på `brygguiden.dk`; synker de `37` `LIVE-SYNC-QUEUE`-opgaver på `photonsleep.com`. |
| **5 (Relaunch)** | Awin/Amazon + GSC/GA4 + Pinterest `boards:read` på `steamgears.eu`. | Publicerer `#2399–#2418` og lukker Relaunch Phase 4 (`100 %`). |
| **6 (Infrastruktur & Android)** | Simply DNS/staging (`S5.1`, `S5.7`), branch protection (`S5.9`, `GIT-05`), `rclone` OAuth, keystore og fysisk Termux/APK-test. | Lukker `S5` (`100 %`) og `projektstyring` (`28/38 → 38/38 = 100 %`). |
