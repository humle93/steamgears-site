# ROADMAP — steamgears-site

_Opdateret 2026-12-10 og afstemt mod `projektstatus.json`, plugin-kilden (`7.119.0`, **99,4 %** efter `P46` Fase A–F `8ff943c` og `P47` CC REST-bro `037e75e`), Command Center `v7.118.0` (`55df3ed`) og `tools/gsd_manager.py`. Denne fil gentager **ikke** de to detaljerede modul-roadmaps ([`docs/roadmap.md`](../docs/roadmap.md) for S0–S5 og [`plugins/steamgears-autopilot/ROADMAP.md`](../plugins/steamgears-autopilot/ROADMAP.md) for P0–P47), men ordner næste GSD-arbejde i faser med målbare acceptkriterier._

Tallene kommer fra `projektstatus.json` (opdateret 2026-12-10). Et milestone er ikke færdigt, før `projektstatus.json` siger det og `python3 projektstatus.py --check` er grøn. Butikkens historiske projekter (`site`, `rebrand`, `niche`) samt det pausede projekt `bilinterioer` (`KABINE`) indgår ikke i den aktive udførelseskø.

## Rækkefølgen og hvorfor

Den 10/12 2026 blev `P38`, `P39`, `P40` (live på `steamgears.eu` `7.115.0` mod `openrouter.ai`) og `P42` lukket, Relaunch Fase 0–2 blev lukket (`37` WooCommerce-tabeller droppet, `0` `/go/`-links, `0` `Uncategorized`, `20/20` kladder `#2399–#2418` live → **66,7 %**, `4 af 6 faser`), og pluginnet fik `P43` (`7.116.0`), `P44` (`7.117.0`), `P45` (`7.118.0`–`7.118.1`), `7.118.2` (hærdet `SGAP_MCP_Tools` forside-Rank Math-bro på frisk WP), `P47` (`7.118.3`, Command Center REST-bro `/operations`, `/niche`, `/unpair`, `manage-plugin`) samt `P46` Fase A–F (`7.119.0`, `1,4/1,5 d`). Lokal pre-flight på `7.119.0` er gennemført med **`1 895 PASS / 0 FAIL`** i `smoke.php` og deterministisk zip (`575 317 bytes`, SHA-256 `f902aabbd9e03dbbe04256c07e7ddbb4530eff5bfd4d907438b15a329b7ed82e`). Pluginnet står nu på **99,4 %** (`49,56 af 49,85 d`) med `0,29 d` tilbage fordelt på `review`-posterne `P41` (`0,025 d`, næste), `P43` (`0,045 d`), `P44` (`0,05 d`), `P45` (`0,01 d`) og `P46` (`0,10 d`) samt de CC-blokerede `P9.8` (`0,05 d`) og `P33` (`0,01 d`). Samtlige 7 GSD-faser er planlagt op til deres respektive ejer-gates (`2/7` complete, `5/7` planlagt med `autonomous: false`).

| # | Milestone | Status (2026-12-10) | Ejer/agent | GSD-fase |
| --- | --- | --- | --- | --- |
| M1 | Grundlag og styring | **Phase 1–2 færdig (`2/7`)**; `.planning/` normaliseret 10/12 til `7.119.0` + CC `v7.118.0` | agent | 1–2 |
| M2 | Plugin i mål og på sitet | **100 %** (49,85 af 49,85 d), 3/3 accepttests | afsluttet | 3 |
| M3 | Passive income-relaunch (`R0`–`R5`) | **66,7 %** (`4 af 6 faser`) · Fase 0–2 lukket 10/12; `04-01-PLAN.md` klar for `R4` og `R5` | ejer (`R4`/`R5` konti) + agent | 4 |
| M4 | Forum og Reddit i drift (`P5`) | **100 %** (`3,0 af 3,0 d`, `verified`) · **Spor A live-verificeret 17/12** (`05-01-SUMMARY.md`, ingen Reddit API-nøgler) | afsluttet | 5 |
| M5 | Miljø, server og sandbox (`S5`) | **60,3 %** (`1,9 af 3,15 d`) · `06-01-PLAN.md` klar (DB-drill bestået 13/12, grøn til 13/1 2027; `S5.1`/`S5.7`/`S5.8`/`S5.9`/`S5.12`) | ejer (secrets/paneler) + agent | 6 |
| M6 | Cirla C7-overvågning (`C7`) | **98,3 %** (`2,95 af 3 d`) · slukket af ejeren 28/11; `07-01-PLAN.md` betinget | kun ved ejerønske | 7 |
| M7 | Automation og driftsværn | **Løbende drift** (`natlige-vaern`, `db-drill`, `keep-alive`, `niche-scan`) | automatisk / CI | — |

KABINE (`19,5 af 20 t`, `97,5 %`) er på pause og står nederst; den har ingen GSD-fase. Den samlede portefølje-roadmap
for alle åbne projekter, også uden for dette repo, er
[`docs/library/samlet-roadmap-aabne-projekter-2026-12-10.md`](../docs/library/samlet-roadmap-aabne-projekter-2026-12-10.md).

## Phases

- [x] **Phase 1: Onboarding og kodebasekort** — Kortlægning af repoets indgange, moduler, testlag og initialisering af `.planning/` (færdig 2026-12-02, GSD-normaliseret til `7.119.0` 2026-12-10)
- [x] **Phase 2: P41–P45 acceptkriterier og P40 live-evidens** — Fastlæg målbare WP E2E- og live-acceptkriterier for `P41` (Command Center keys-knap `0,075/0,1 d`) samt opfølgning på `P40` (lukket live `0,2/0,2 d`) og `P43`/`P44`/`P45` (`7.116.0`–`7.118.1`) — WP `7.2` E2E bestået 2026-12-10 (`17/17` og `26/26` ×2); Lag B overført til Phase 3
- [x] **Phase 3: Plugin live-verifikation og Command Center-bro** — Verificér de installerede liveversioner (`7.119.0+`) og cachetilstanden, verificér Command Center `v7.118.0` (`P41`, `P47`, `P9.8`, `P33`), og luk de sidste `0,29 d` (`P41` `0,025 d`, `P43` `0,045 d`, `P44` `0,05 d`, `P45` `0,01 d`, `P46` `0,10 d`, `P9.8` `0,05 d`, `P33` `0,01 d`) (completed 2026-12-14)
- [ ] **Phase 4: Passive income-relaunch (R4 og R5)** — Afslut de sidste to faser efter ejerens kontogodkendelser: monetisering med Awin, Amazon, GSC/GA4 og publicering af `#2399–#2418` (`R4`) samt Pinterest `boards:read` & billednøgle (`R5`) fra `4 af 6 faser` (`66,7 %`) til `6 af 6 faser`
- [x] **Phase 5: Forum og Reddit i drift (F6)** — Aktivér `[steamgears_forum]` på `7.119.0+` og luk `F6` (`0,1 d` tilbage af `3 d`) på **Spor A** (manuel 14-dages UTM-deling valgt af ejeren 10/12, med eksplicit `scope_change_pending`)
- [ ] **Phase 6: Miljø, server og sandbox (S5)** — **AKUT** DB-backup-øvelse (`S5.8`/`S5.11`, dag 31/31) + `DB_*`-secrets (`S5.12`) samt Simply staging (`S5.1`), DKIM/DMARC (`S5.7`) og GitHub branch protection (`S5.9`)
- [ ] **Phase 7: Cirla C7-overvågning** — Betinget af at ejeren aktivt ønsker at genaktivere Cirla (ellers urørt): bekræft 24-timers-vinduet i `reports/cirla-c7-observationer.json` uden tilbagefald (`2,95 af 3 d`)

## Phase Details

### Phase 1: Onboarding og kodebasekort
**Goal**: Kortlæg repoets indgange, moduler, tests og værn i `.planning/`, og udled `PROJECT`, `REQUIREMENTS`, `ROADMAP` og `STATE` fra målt indhold.
**Depends on**: Nothing (first phase)
**Requirements**: REQ-1, REQ-7, REQ-22
**Success Criteria** (what must be TRUE):
  1. `.planning/codebase/` indeholder samtlige 7 standardiserede GSD-dokumenter på dansk og afstemt mod kodebasen.
  2. `python3 projektstatus.py --check` består uden drift på alle `13` registrerede projekter.
  3. Phase 1 onboarding-resumé findes i `.planning/phases/01-onboarding/SUMMARY.md` (og normaliseret som `01-01-SUMMARY.md` + `01-VERIFICATION.md`).
**Plans**: 1 plan

Plans:
- [x] 01-01: Onboarding og kodebasekort (dokumenteret i `01-onboarding/SUMMARY.md` og normaliseret i `01-01-PLAN.md` / `01-01-SUMMARY.md` / `01-VERIFICATION.md`)

### Phase 2: P41–P45 acceptkriterier og P40 live-evidens
**Goal**: Planlæg de konkrete, målbare acceptkriterier og WP E2E-/live-trin for næste ublokerede review-post `P41` (`0,025 d` rest), afstemt med at `P40` er lukket live (`0,2/0,2 d`) og `SGAP_KeyCheck`-gappet er lukket i kode af `P45` (`7.118.0`), samt opsummér acceptkriterierne for `P43`–`P45`.
**Depends on**: Phase 1
**Requirements**: REQ-16, REQ-17, REQ-23, REQ-24
**Success Criteria** (what must be TRUE):
  1. `CONTEXT.md` og `02-01-PLAN.md` i `.planning/phases/02-p40-p41-acceptkriterier/` afspejler den målte `origin/main`-sandhed (`P40` lukket live `0,2/0,2 d`, `P45` implementerer `SGAP_OpenRouter::check()`, og `P41`/`P43`–`P45` mangler live-/E2E-verifikation).
  2. Planen adskiller agent-eksekverbar WordPress `7.2` E2E-verifikation (`tools/wp_e2e_env.py`) fra ejer-/CC-afhængige live-kald (udskilt til Phase 3 `03-01-PLAN.md`), så procenter og `verified: true` ikke påstås uden måling.
  3. `gsd-tools query roadmap.analyze` og `gsd-tools query init.manager` læser Phase 2 som `complete` (`status: passed`) med Lag B overført til Phase 3.
**Plans**: 1 plan

Plans:
- [x] 02-01: WP `7.2` E2E- og live-acceptkriterier for `P41` (Command Center keys-knap), `P40`/`P45` (OpenRouter-nøgletest & regression) samt `P43`/`P44`-oversigt (Lag A WP E2E færdig 2026-12-10; Lag B overført til Phase 3 `03-01-PLAN.md`)

### Phase 3: Plugin live-verifikation og Command Center-bro
**Goal**: Verificér installeret Autopilot `7.119.0+` på alle fire live-sites, verificér Command Center `v7.118.0` (`>= 7.116.0`)-broen (`P41`, `P47`, `P9.8`, `P33`), og luk de sidste `0,29 d` (`P41` `0,025 d`, `P43` `0,045 d`, `P44` `0,05 d`, `P45` `0,01 d`, `P46` `0,10 d`, `P9.8` `0,05 d`, `P33` `0,01 d`) samt forside-Rank Math-broen.
**Depends on**: Phase 2
**Requirements**: REQ-10, REQ-11, REQ-12, REQ-13, REQ-16, REQ-17
**Success Criteria** (what must be TRUE):
  1. De installerede versioner på `steamgears.eu` og søstersitene er mindst `7.119.0` og er verificeret sammen med deres autentificerede snapshots og W3TC-cachetilstand.
  2. `P41`, `P47`, `P9.8` og `P33` er verificeret mod et kørende Command Center `v7.118.0` (`CC_PUBLIC_URL` sat, SSO-landing på *Moduler → Forbindelser* fra `page=sgap-system`, engangs-`jti`-afvisning, `/operations` + `/niche` + `/unpair` + `manage-plugin` samt live `/priorities`- og `/deploy-requests`-poll).
  3. `P43` (*Settings → Keys* med `15` guide-kort vist live), `P44` (direkte kanaler/GD-kort/`apply_preset` målt på 4 domæner), `P45` (`SGAP_OpenRouter::check()` + inline `Last test`-pille), `P46` (*Status* + *Settings* uden butiksrester) samt `7.118.2` forside-Rank Math-bro når `100 %` med `verified: true`.
**Plans**: 1/1 plans complete

Plans:
- [x] 03-01: Installerede versioner, cache og Command Center verificeret. [Fase 3-rapport](phases/03-plugin-live-og-cc-bro/03-VERIFICATION.md).

### Phase 4: Passive income-relaunch (R4 og R5)
**Goal**: Afslut relaunch-planens sidste to faser (`R4` monetisering og `R5` Pinterest) fra `4 af 6 faser` (`66,7 %`) til `6 af 6 faser`, inkl. `noindex`-beslutning for `#2261`, `#2259` og 5 *Short Stories* samt publicering af `#2399–#2418`.
**Depends on**: Phase 3
**Requirements**: REQ-15, REQ-16, REQ-17
**Success Criteria** (what must be TRUE):
  1. Ejerens Awin- og Amazon Associates-konti, Search Console/GA4-tilkobling, GSC-oprydning (`#292`, `#296`, `#295`, `#550`, `#699`), `noindex`-valg samt publicering af `#2399–#2418` (`R4`) er gennemført med korrekte `rel="sponsored nofollow noopener"`-links.
  2. Pinterest `boards:read`-scope + billednøgle (`R5`) leverer pins med verificerede sporingstal uden brud på `draft-first`.
**Plans**: 1 plan

Plans:
- [ ] 04-01: Monetisering med Awin/Amazon/GSC/GA4 + publicering af `#2399–#2418` (`R4`) samt Pinterest `boards:read` & AI-billedkørsel (`R5`) — beskrevet i `.planning/phases/04-passive-income-relaunch/04-01-PLAN.md`

**Livekontrol 15/12:** Alle 20 indlæg `#2399–#2418` er offentlige og svarer HTTP 200 med selvrefererende canonical. Det annoncerede sitemap er `/sitemap_index.xml`. GSC-inspektion, GA4 og de øvrige R4/R5-kontroller udestår. [Fase 4-verifikation](phases/04-passive-income-relaunch/04-VERIFICATION.md).

### Phase 5: Forum og Reddit i drift (F6)
**Goal**: Luk `F6` (`0,1 d` tilbage af `3 d`), så `[steamgears_forum]` er i drift og Reddit-sporet kører på **Spor A** (manuel 14-dages UTM-deling uden Reddit API-nøgler, valgt af ejeren 10/12, med eksplicit `scope_change_pending`).
**Depends on**: Phase 3
**Requirements**: REQ-16, REQ-17
**Success Criteria** (what must be TRUE):
  1. `[steamgears_forum]`-siden er aktiv på `7.119.0+` med gyldig `DiscussionForumPosting` JSON-LD, isoleret `assets/forum.css` og `reddit_sub` term meta.
  2. Spor A radar (`/wp-json/sgap/v1/reddit/radar`) og UTM-delingslinks er verificeret live uden Reddit API-nøgler, og scope-ændring er registreret eksplicit i `projektstatus.json`.
**Plans**: 1/1 plans complete

Plans:
- [x] 05-01: `[steamgears_forum]` (Page `2512`), tråd `2518`, `DiscussionForumPosting` JSON-LD, CSS-isolering og Spor A UTM-flow verificeret live på `7.119.5`; `F6` lukket til `3,0 af 3,0 d` (`100 %`, `verified: true`). [Fase 5-rapport](phases/05-forum-og-reddit/05-VERIFICATION.md).

### Phase 6: Miljø, server og sandbox (S5)
**Goal**: Nulstil den **AKUTTE** 31-dages DB-backup-gate (`S5.8`/`S5.11`) og luk `S5`'s fire ejerposter (`S5.1`, `S5.7`, `S5.8`, `S5.9`) samt `S5.12` `DB_*`-secrets i CI, så `miljoe` går fra `60,3 %` (`1,9 af 3,15 d`) til `100 %`.
**Depends on**: Phase 1
**Requirements**: REQ-17, REQ-18, REQ-21
**Success Criteria** (what must be TRUE):
  1. Staging-subdomæne med certifikat (`S5.1`) samt DKIM/DMARC-TXT i DNS (`S5.7`) er verificeret udefra.
  2. GitHub branch protection (`S5.9`), hostens backup-politik (`S5.8`) og `DB_*`-secrets til `backup-doelse.yml` (`S5.12`, `<= 31` dage, RTO `< 300 s`) er grønne.
**Plans**: 1 plan

Plans:
- [ ] 06-01: AKUT DB-backup-øvelse (`S5.8`/`S5.11`, dag 31/31) + `DB_*`-secrets (`S5.12`), Simply staging (`S5.1`), DNS `_dmarc`/DKIM (`S5.7`) og GitHub branch protection (`S5.9`) — beskrevet i `.planning/phases/06-miljoe-server-og-sandbox/06-01-PLAN.md`

### Phase 7: Cirla C7-overvågning
**Goal**: Saml en sammenhængende 24-timers live-serie i `reports/cirla-c7-observationer.json` uden tilbagefald (`2,95 af 3 d`, `98,3 %`) — **kun** hvis ejeren aktivt ønsker at genaktivere Cirla (slukket 28/11; ellers urørt).
**Depends on**: Phase 3
**Requirements**: REQ-17
**Success Criteria** (what must be TRUE):
  1. Kun efter ejerens eksplicitte genaktiveringsønske har `tools/cirla_watch.py` dokumenteret mindst to live-observationer over 24 timer på opdateret pluginversion (`7.119.0+`) uden deaktivering eller fejl (ellers forbliver Cirla slukket og urørt).
**Plans**: 1 plan

Plans:
- [ ] 07-01: Betinget 24-timers live-overvågning af Cirla `C7` (`0,05 d`) med `tools/cirla_watch.py` (kun ved ejerens aktive ønske om genaktivering, ellers urørt) — beskrevet i `.planning/phases/07-cirla-c7-overvaagning/07-01-PLAN.md`

## Progress

**Genmåling 2026-12-13:** 2 af 7 faser er verificeret. Se [livekontrollen i STATE.md](STATE.md#livekontrol-2026-12-13) for aktive pluginversioner og de konkrete afhængigheder før næste fase.


| Phase | Plans Complete | Status | Completed |
|-------|----------------|--------|-----------|
| 1. Onboarding og kodebasekort | 1/1 | Complete | 2026-12-02 |
| 2. P41–P45 acceptkriterier og P40 live-evidens | 1/1 | Complete | 2026-12-10 |
| 3. Plugin live-verifikation og Command Center-bro | 1/1 | Complete | 2026-12-14 |
| 4. Passive income-relaunch (R4 og R5) | 0/1 | Sprunget over af ejeren 15/12 i denne kørsel. R4/R5 afventer fortsat | - |
| 5. Forum og Reddit i drift (F6) | 0/1 | In progress (Spor A valgt. Afventer ejerens godkendelse af forumsiden) | - |
| 6. Miljø, server og sandbox (S5) | 0/1 | Manuel gendannelse bestået 13/12. Staging, konto og CI afventer | - |
| 7. Cirla C7-overvågning | 0/1 | Planned (conditional — off unless owner reactivates) | - |

---

## KABINE (på pause; spring over)

**Status:** `19,5 af 20 t` (`97,5 %`). På pause efter ejerens beslutning 2/12 2026; indgår **ikke** i GSD-faserne og springes altid over af `tools/gsd_manager.py`.

## Historik og øvrige spor uden for faserne

- `P38` (`7.112.0`), `P39` (`7.113.0`), `P40` (`7.114.0`, live 10/12 mod `openrouter.ai`) og `P42` (`7.115.1`) er **lukket og verificeret 10/12 2026**.
- Relaunch `R0` (Plan), `R1` (Fase 0: `37` WC-tabeller ryddet), `R2` (Fase 1) og `R3` (Fase 2: `4` søjler, `20/20` kladder `#2399–#2418` live) er **lukket og verificeret 10/12 2026**.
- `site` (`S0`–`S3`), `seo`, `links`, `gscseo` og historiske butiksprojekter (`site` S4, `niche`, `rebrand`) er `100 %` i `projektstatus.json`.
- Alt der kræver en konto, et panel eller en underskrift, står i `projektstatus.json` → `blocked_by`.

## Manager

Kør `python3 tools/gsd_manager.py` (eller `--state review`) for næste arbejdsordre. Blokeringer må ikke standse uafhængigt arbejde. Ingen automatisk publicering, deploy eller procentændring. `KABINE` springes over.

## Fase 5 afsluttet 2026-12-20

Teknisk Spor A-scope: 100 % (3/3 d), verificeret live. Reddit-deling og trafik flyttet til [REDDIT-OPS-01](../docs/library/forum-fase5-afslutning-2026-12-20.md); ingen dokumenteret kanaltrafik. Denne opdatering erstatter tidligere fase 5-status ovenfor.
