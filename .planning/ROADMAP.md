# ROADMAP — steamgears-site

_GSD-roadmap skrevet ved onboarding 2026-12-02 og opdateret samme dag, da WooCommerce blev fjernet. Den
gentager **ikke** de to autoritative roadmaps: [`docs/roadmap.md`](../docs/roadmap.md) (site, S0–S5,
historik) og [`plugins/steamgears-autopilot/ROADMAP.md`](../plugins/steamgears-autopilot/ROADMAP.md)
(plugin, P0–P37). Denne fil ordner det **næste arbejde** i faser, så en frisk session kan tage ét skridt ad
gangen._

Tallene kommer fra `projektstatus.json` (opdateret 2026-12-04). Et milestone er ikke færdigt, før
`projektstatus.json` siger det og `python3 projektstatus.py --check` er grøn. Butikkens projekter i filen
er **historik** og indgår ikke i rækkefølgen nedenfor.

## Rækkefølgen og hvorfor

WooCommerce er fjernet fra repoet 2/12; live-status er ukendt. Den historiske live-version er 7.88.2; begge forhold skal genmåles. Derfor kommer de to ejerhandlinger først — de kræver et klik, ikke kode — og derefter de
spor der kan arbejdes på uden ejerens konti.

| # | Milestone | Status | Ejer/agent |
| --- | --- | --- | --- |
| M1 | Grundlag og styring | **Fase 01 færdig 2/12** | agent |
| M2 | Plugin i mål og på sitet | 99,2 % · live ikke genmålt | ejer (klik/tokens) + agent |
| M3 | Forum og Reddit i drift | 96,7 % | ejer (Reddit-app) |
| M4 | KABINE som butik | 97,5 % · på pause | ingen handling |
| M5 | Miljø, server og sandbox | 60,3 % | ejer (paneler) |
| M6 | Cirla C7-overvågning | 98,3 % | automation |

---

## M1 — Grundlag og styring

**Mål:** GSD-loopet har en kortlagt kodebase og en state-fil, så næste session ikke skal gætte repoet.

### Fase 01 — onboarding (færdig)

**Mål i én sætning:** Kortlæg repoets indgange, moduler, tests og kommandoer i `.planning/`, og udled
PROJECT/REQUIREMENTS/ROADMAP fra det målte indhold.

- Status: **færdig og verificeret 2/12 2026**, opdateret samme dag efter butikkens fjernelse.
- Bevis: `.planning/codebase/`, `python3 projektstatus.py --check` → 11 projekter, 0 drift.
- Begrænsning: PHP findes ikke i en frisk sandkasse; hent den med `tools/setup-agent-tools.sh`.
- Næste: M2.

---

## M2 — Plugin i mål og på sitet

**Mål:** Det installerede plugin er samme version som repoet, og de resterende 0,38 d er lukket.

### Fase 02 — installér 7.109.0 på live

**Mål i én sætning:** Genmål live-versionen og opdatér om nødvendigt til repoets 7.109.0 og verificér versionen.

- Vej: zip uploades via MCP (`create-upload-link` + `run-wp-cli` med `args` som **array**) eller
  ejerens *Plugins → Tilføj nyt → Upload*.
- Efterkontrol: `steamgears-autopilot/status` viser `version: 7.109.0`; REST og admin svarer 200.
- Fælde: første request efter installation kan dø i `dbDelta` på W3TC's DB-cache — se
  `docs/library/plugin-installation-via-mcp-2026-11-09.md`.
- Definition of done: live-version = repo-version, målt gennem MCP.

### Fase 03 — de sidste 0,38 d (P9.8/P11/P31–P37)

**Mål i én sætning:** Luk P9.8 (et rigtigt Command Center-kald), P11 (ét rigtigt opslag pr. kanal) og øvrige åbne moduler i projektstatus.json.

- Kræver ejerens WP-oplysninger i Command Centers `.env` og tokens til Facebook, Instagram og
  Pinterest.
- Definition of done: alle ni moduler står 100 % i `projektstatus.json` med `verified: true`.

---

## M3 — Forum og Reddit i drift

**Mål:** F6 lukkes, så Reddit-sporet er prøvet med en rigtig post.

### Fase 04 — Reddit script-app og første post

**Mål i én sætning:** Opret ejerens Reddit script-app, gem de fire værdier, og mål ét rigtigt link-post
samt refresh-token-rotationen over to kørsler.

- Guide: `docs/library/reddit-opsaetning-2026-11-09.md` (+ PDF); spor A (manuel post) virker i dag.
- Definition of done: `sgap_reddit_posts` har en rigtig række, og token-rotationen er målt to gange.

---

## M4 — KABINE (på pause; spring over)

**Status:** 19,5 af 20 t. På pause efter ejerens beslutning 2/12; nedenstående fase er historik, ikke en aktiv opgave.

### Fase 05 — historik (må ikke udføres)

**Mål i én sætning:** Omsæt de færdige forberedelser (jura, annoncer, mails, 30-dages plan) til en
kørende Shopify-butik.

- Ejer: CVR/telefon/adresse/bank (E1), leverandør + GPSR (E2), emballageregistrering (E3), domæne +
  Shopify (E4), startdato (E5), annoncekonto (E6).
- Rækkefølge og tal: `docs/publiceringskoersel-2026-11-09.md` §7.
- Definition of done: butikken kan tage en ordre, og B6/B7/B9 er målt.

---

## M5 — Miljø, server og sandbox

**Mål:** S5's fire ejerposter lukkes, så ændringer kan prøves uden at ramme produktion.

### Fase 06 — staging, DKIM/DMARC og branch protection

**Mål i én sætning:** Etablér et staging-miljø og luk de fire ejerposter i S5.

- Sandkasse + certifikat (S5.1), DKIM/DMARC hos Simply (S5.7), værtens backup-politik (S5.8),
  GitHub-beskyttelse (S5.9), DB-secrets til øvelsen (S5.12).
- Bevis: `docs/roadmap.md` §4c og `docs/mcp-auth.md`.
- Definition of done: `miljoe` går fra 60,3 % til 100 % med `verified: true`.

---

## M6 — Cirla C7-overvågning

**Mål:** C7's 24-timers-vindue bliver dækket af en målt serie uden tilbagefald.

### Fase 07 — bekræft vinduet

**Mål i én sætning:** Lad `tools/cirla_watch.py` samle mindst to målinger over 24 timer og afgør, om
modulet blev ved med at være tændt.

- Status: overvågningen er sat i drift 12/11; rapporten indeholder pr. 4/12 kun én observation (12/11); vinduet er **ikke** dækket endnu.
- Definition of done: `reports/cirla-c7-observationer.json` viser et dækket vindue uden tilbagefald.

---

## Uden for denne roadmap

- Alt der kræver en konto, et panel eller en underskrift, står i `projektstatus.json` → `blocked_by`.
  Roadmappen gentager dem ikke som agent-opgaver.
- Site-projektet (S0–S3) og SEO/links/GSC er 100 % og kræver kun vedligehold.
- Butikkens projekter (`site` S4, `niche`, rebrandens mockups) er historik efter 2/12 2026 og har ingen
  fase her.

## Manager

Kør `python3 tools/gsd_manager.py` for næste arbejdsordre. Blokeringer må ikke standse uafhængigt arbejde. Ingen automatisk publicering, deploy eller procentændring. KABINE springes over.
