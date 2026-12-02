# ROADMAP — steamgears-site

_GSD-roadmap skrevet ved onboarding 2026-12-02. Den gentager **ikke** de to autoritative roadmaps:
[`docs/roadmap.md`](../docs/roadmap.md) (site, S0–S5) og
[`plugins/steamgears-autopilot/ROADMAP.md`](../plugins/steamgears-autopilot/ROADMAP.md) (plugin, P0–P30).
Denne fil ordner det **næste arbejde** i faser, så en frisk session kan tage ét skridt ad gangen._

Tallene kommer fra `projektstatus.json` (opdateret 2026-11-29). Et milestone er ikke færdigt, før
`projektstatus.json` siger det og `python3 projektstatus.py --check` er grøn.

## Rækkefølgen og hvorfor

Butikken svarer **tomt udefra** (målt 29/11), så ingen katalogmåling kan gentages. Det blokerer både
site-projektet og rebrandens batch 4. Derfor kommer butikkens tilstand før alt andet, derefter
plugin-versionen på live, og først derefter de øvrige spor, som alle kræver ejerens konti.

| # | Milestone | Status | Ejer/agent |
| --- | --- | --- | --- |
| M1 | Grundlag og styring | **Fase 01 færdig 2/12** | agent |
| M2 | Butikken svarer igen | Blokeret | ejer (WP-admin) + agent (kontrol) |
| M3 | Plugin i mål og på sitet | 99,7 % · live 7.88.2 | ejer (klik/tokens) + agent |
| M4 | Forum og Reddit i drift | 96,7 % | ejer (Reddit-app) |
| M5 | KABINE som butik | 57,4 % | ejer (E1–E6) |
| M6 | Miljø, server og sandbox | 60,3 % | ejer (paneler) |
| M7 | Rebrand batch 4 | 71,3 % | ejer (Gelato + billeder) |
| M8 | Cirla C7-overvågning | 98,3 % | automation |

---

## M1 — Grundlag og styring

**Mål:** GSD-loopet har en kortlagt kodebase og en state-fil, så næste session ikke skal gætte repoet.

### Fase 01 — onboarding (færdig)

**Mål i én sætning:** Kortlæg repoets indgange, moduler, tests og kommandoer i `.planning/`, og udled
PROJECT/REQUIREMENTS/ROADMAP fra det målte indhold.

- Status: **færdig og verificeret 2/12 2026**.
- Bevis: `.planning/codebase/`, `python3 projektstatus.py --check` → 11 projekter, 0 drift.
- Begrænsning: PHP findes ikke i sandkassen, så `php -l`, smoke og integration blev **ikke** kørt her.
- Næste: M2.

---

## M2 — Butikken svarer igen

**Mål:** Butikken svarer med produkter igen, så katalog-, pris- og kollektionsmålinger kan gentages.

### Fase 02 — butikkens tilstand (blokeret)

**Mål i én sætning:** Afklar om de 90 kladder/92 papirkurv-poster skal publiceres eller gendannes, og
mål butikken igen bagefter.

- Ejer: åbn `WooCommerce → Produkter`, læs statuslinjen, markér og publicér — eller gendan fra backup,
  hvis begge tællinger er 0.
- Agent bagefter: mål `x-wp-total`, `/cart/`, `product-sitemap.xml` og forsidens produktlinks; skriv
  resultatet i `docs/library/` med PDF og indekspost.
- Bevis/premise: `docs/library/butik-svarer-tomt-2026-11-29.md` §6.
- Definition of done: Store API svarer med produkter, og målingen står i et dateret dokument.

---

## M3 — Plugin i mål og på sitet

**Mål:** Det installerede plugin er samme version som repoet, og de sidste 0,15 d er lukket.

### Fase 03 — installér 7.102.2 på live

**Mål i én sætning:** Få det levende site fra 7.88.2 til repoets 7.102.2 og verificér versionen.

- Vej: zip uploades via MCP (`create-upload-link` + `run-wp-cli` med `args` som **array**) eller
  ejerens *Plugins → Tilføj nyt → Upload*.
- Efterkontrol: `steamgears-autopilot/status` viser `version: 7.102.2`; REST og admin svarer 200.
- Fælde: første request efter installation kan dø i `dbDelta` på W3TC's DB-cache — se
  `docs/library/plugin-installation-via-mcp-2026-11-09.md`.
- Definition of done: live-version = repo-version, målt gennem MCP.

### Fase 04 — de sidste 0,15 d (P9.8 + P11)

**Mål i én sætning:** Luk P9.8 (et rigtigt Command Center-kald) og P11 (ét rigtigt opslag pr. kanal).

- Kræver ejerens WP-oplysninger i Command Centers `.env` og tokens til Facebook, Instagram og
  Pinterest.
- Definition of done: begge moduler står 100 % i `projektstatus.json` med `verified: true`.

---

## M4 — Forum og Reddit i drift

**Mål:** F6 lukkes, så Reddit-sporet er prøvet med en rigtig post.

### Fase 05 — Reddit script-app og første post

**Mål i én sætning:** Opret ejerens Reddit script-app, gem de fire værdier, og mål ét rigtigt link-post
samt refresh-token-rotationen over to kørsler.

- Guide: `docs/library/reddit-opsaetning-2026-11-09.md` (+ PDF); spor A (manuel post) virker i dag.
- Definition of done: `sgap_reddit_posts` har en rigtig række, og token-rotationen er målt to gange.

---

## M5 — KABINE som butik

**Mål:** De resterende 14,5 t af 34 t kan udføres, når ejeren har leveret E1–E6.

### Fase 06 — butiksopsætning, leverandør og annoncer

**Mål i én sætning:** Omsæt de færdige forberedelser (jura, annoncer, mails, 30-dages plan) til en
kørende Shopify-butik.

- Ejer: CVR/telefon/adresse/bank (E1), leverandør + GPSR (E2), emballageregistrering (E3), domæne +
  Shopify (E4), startdato (E5), annoncekonto (E6).
- Rækkefølge og tal: `docs/publiceringskoersel-2026-11-09.md` §7.
- Definition of done: butikken kan tage en ordre, og B6/B7/B9 er målt.

---

## M6 — Miljø, server og sandbox

**Mål:** S5's fire ejerposter lukkes, så ændringer kan prøves uden at ramme produktion.

### Fase 07 — staging, DKIM/DMARC og branch protection

**Mål i én sætning:** Etablér et staging-miljø og luk de fire ejerposter i S5.

- Sandkasse + certifikat (S5.1), DKIM/DMARC hos Simply (S5.7), værtens backup-politik (S5.8),
  GitHub-beskyttelse (S5.9), DB-secrets til øvelsen (S5.12).
- Bevis: `docs/roadmap.md` §4c og `docs/mcp-auth.md`.
- Definition of done: `miljoe` går fra 60,3 % til 100 % med `verified: true`.

---

## M7 — Rebrand batch 4

**Mål:** Mockupserien kommer fra 0/5 t, når Gelato er forbundet og billederne findes.

### Fase 08 — Gelato-forbindelse og trykfiler

**Mål i én sætning:** Forbind Gelato, skaf 5–8 færdige billeder pr. produkt, og løft batch 4.

- Blokering: Gelato Connect kræver ejerens login; plakat-råbillederne er 848–896 px og skal op
  5,6–6,8× før tryk.
- Bevis: `docs/library/printvej-gelato-2026-11-15.md` og `batch-4-arbejdsordre-2026-11-08.md`.
- Definition of done: `rebrand` når 100 % med mockups målt, ikke antaget.

---

## M8 — Cirla C7-overvågning

**Mål:** C7's 24-timers-vindue bliver dækket af en målt serie uden tilbagefald.

### Fase 09 — bekræft vinduet

**Mål i én sætning:** Lad `tools/cirla_watch.py` samle mindst to målinger over 24 timer og afgør, om
modulet blev ved med at være tændt.

- Status: overvågningen er sat i drift 12/11; vinduet er **ikke** dækket endnu.
- Definition of done: `reports/cirla-c7-observationer.json` viser et dækket vindue uden tilbagefald.

---

## Uden for denne roadmap

- Alt der kræver en konto, et panel eller en underskrift, står i `projektstatus.json` → `blocked_by`.
  Roadmappen gentager dem ikke som agent-opgaver.
- Site-projektet (S0–S4) og SEO/links/niche/GSC er 100 % og kræver kun vedligehold.
