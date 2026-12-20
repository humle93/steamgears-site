# SEO — regler, skabeloner og måling for steamgears.eu

_Dette er repoets **eneste** SEO-dokument. Følgende er slået sammen her og slettet (gendannelig med
`git show b7a0438:<sti>`): `docs/library/seo.md`,
`seo.md`, `seo.md`,
`seo.md`, `seo.md`,
`seo.md`, `seo.md`,
`knowledge_base/seo.md`, `docs/seo-regler-2026/seo.md`,
`docs/seo-handlingsplan-24-10/` (fakta-tabel + Gemini-gap-analyse) og `docs/content-plan-24-10/`
(keyword- og SERP-scan). De to sidste var 24/10-analyser; deres udfald er ført ind i
[`roadmap.md`](roadmap.md) og i projektstatus-historikken._

Sidens status og næste skridt står i [`roadmap.md`](roadmap.md) (S2 og S4). Dette dokument er reglerne.

---

## 1. Grundregler (gælder alle sider)

| Område | Regel |
| --- | --- |
| **Title + H1** | Primært søgeord inden for de første 50 tegn. Titel max 62 tegn, H1 max ~70. Kun **én H1** pr. side — den ekstra H1 i hero-sektionerne på `/`, `/free-starter-kit/` og `/steampunk-halloween/` er stadig ikke rettet, fordi det ændrer typografien og skal ses i browser først |
| **Meta description** | 140–155 tegn, søgeord først, konkret løfte eller CTA. Ingen auto-trunkerede excerpts (runde 1/11 rettede de sidste 3) |
| **Produkttekster** | Aldrig Printful-standardtekst. 150–300 ord unik tekst med materialer, pasform og cosplay-anvendelse |
| **Billeder** | Alt-tekst på alt. Beskriv motivet, ikke filnavnet. 210 billeder verificeret 2/11 |
| **Intern linking** | Hvert indlæg linker mindst ét produkt via `/go/<id>/` og mindst to guides plus den relevante hub |
| **Schema** | Product + Offer + ItemAvailability på produkter, HowTo på guides, BreadcrumbList sitebredt. Valuta i schema følger butikkens valuta — **DKK** (målt 8/11 og igen 15/11 i produktside, JSON-LD, Store API og DB), se S4.3 |
| **Canonical** | Rank Math sætter canonical = permalink. Afvig aldrig uden grund |
| **noindex** | Kun cookie- og opt-out-sider samt `digital-downloads`-kategorien |

**Slugs må ikke ændres** på publicerede produkter eller sider. Der er 39 indgående produktlinks og 24
rettede linkmål; et slug-skift brækker dem alle.

## 2. GEO-skabelon (blive citeret af AI Overviews)

Zero-click er normalen: AI Overviews står for ca. 13 % af queries. Målet er at blive **kilden** der citeres,
og at holde klikket med et tilbud AI ikke kan give — komplette looks med priser og købslinks.

1. **Quick answer-boks** øverst: 1–2 sætninger direkte på søgeordet.
2. **»In one line«** i hver hovedsektion/metode.
3. **»What we used« / »How We Tested«** — first-hand: stykliste, pris, tidsforbrug, dato. Fejl der fejlede
   er troværdighedsmarkører (fx »limer før maling var forkert«).
4. **Byline** med lokation: »styled and photographed in the Steamgears workshop, Aabenraa« + dato.
5. **About-box** med entitetstekst, sameAs (FB/Pinterest/IG/YouTube), link til `/about/` og hub.
6. **FAQ** med minimum 5–6 spørgsmål, der dækker søgeordets spørgsmål plus praktiske detaljer.
7. **Minimum 2 egne billeder** pr. guide.

Status: **18/18 poster i guide-stakken** bærer GEO-skabelonen (afsluttet 26/10). Nye guides skal bygges med
den fra dag ét, ikke tilføjes bagefter.

## 3. Guide-skabelon for nye guides (casual-sporet)

De tre regler fra research 26/10, som gælder alle nye guides:

**Regel 1 — first-hand experience (obligatorisk).** Googles AI-indholdsguide (opdateret 1/10 2026) kræver
menneskelig faktatjek og førstehåndserfaring; AI-content-mills devalueres. Min. 2 egne fotos pr.
outfit-sektion, »what we used«-boks med rigtige produkter, procesnoter, maker-profil der linker `/about/`.

**Regel 2 — design mod zero-click.** Guiden skal tilbyde det AI ikke kan: komplette outfit-kombinationer med
priser og direkte købslinks, »Complete this look«-sektion med shop-row pr. hovedsektion, konkrete tal
(budget, tid, hvor hvert produkt købes), og en unik vinkel pr. guide (fx »casual steampunk under $80«) i
stedet for generisk »hvad er casual steampunk«.

**Regel 3 — schema fra dag ét.** HowTo på hele guiden, Product + Offer + ItemAvailability på linkede
produkter, AggregateRating kun hvor der findes reelle tal, valideret i Rank Math før publish.

Fast struktur: H1 + hook med tal → hurtigsvar-boks → outfit-breakdown (foto + »what we used« + buy-link) →
»Complete this look« → budget-tabel → FAQ (min. 4, med FAQPage) → intern linkning (min. 2 guides + hub).

## 4. Schema-tjek før og efter publicering

- **Ét HowTo-schema pr. side.** Tjek hvad der allerede ligger, før du indsætter — dublet-modstridende skemaer
  er en reel faldgrube.
- **FAQPage skal matche den synlige FAQ 1:1.** Udvider du FAQ, skal schema opdateres i samme handling.
- **Dublet-tjek:** tæl forekomster af spørgsmålet i hele sidens HTML (schema + body) efter hver indsættelse.
  Hvert spørgsmål skal stå præcis **2×**: synligt og i schema.
- **Verificér i API-output**, ikke i editoren: `context=edit` eller rendered HTML via REST.

## 5. Cache- og WAF-fælder (Simply + W3TC)

- **Front-cachen har TTL.** Et screenshot kan vise en forældet version. **API-diff er sandheden** — læs
  `?rest_route=`/`wp/v2/...` med rendered content, ikke browseren.
- **curl-bursts udløser `454 Checking your browser`.** Vent 5–10 min eller brug en browser-session. Dette
  workspace rammer 454 på alle HTML-visninger, men REST-svarer 200 — brug REST til verifikation.
- **Pacing:** 5–6 sekunder mellem skrivende kald. Ved 429/454: stop, vent, genoptag — aldrig retry-spam.
- **Payload:** byg JSON i en fil, valider den, send ét enkelt POST med inline `--data "$(jq -c . fil)"`.
  `--data @fil` fejler med `rest_invalid_json` på denne opsætning.
- Purge W3TC efter hver batch og verificér i rendered HTML.

## 6. Måling

**Baseline (GA4-property 559297232, 13–26/10 2026).** Guide-landingsider: 32 sessions, 54 sidevisninger,
3 shop-besøg, **0 add_to_cart, 0 key events**. Sitebredt ~3.333 session_starts, hvoraf 3.075 landede på `/`.
Guide-andelen er ca. 1 % af trafikken. To forbehold: GEO-opdateringen blev rullet 26/10, så hele vinduet er
baseline, og 25–26/10 havde et trafikspike (1.874 + 1.267 sessions, 97 % på `/`) der forurener gennemsnit.

**GSC-baseline (12–24/10).** goggles 5 klik/73 visninger/pos 7,58 · how-to-make 2/28/8,46 · ideas 2/45/13 ·
budget 0/15/6,33 · beginners 0/16/9,5 · diy-vs-buy 0/1/7 · under-100 0 visninger. 25–31/10: 3 klik, ~110
visninger, goggles pos 8,7 og how-to-make pos 9,3 — de første side-1-positioner er ved at etablere sig.

**Faste tjek.** GSC `query_stats` ugentligt (drift efter volatiliteten 20–21/10). AI-citationssignalet er
impressions på spørgeords-keywords 2–3 uger efter en GEO-runde. GA4-udtrækket genkøres med samme filtre
(mod `/workspace/tmp/ga4_b1.json`) for at kunne sammenligne.

**Instrumenteringen, målt 15/11 2026:** forsiden bærer **to** id'er — `GT-PL9L67B4` (2 forekomster) og
`AW-18518250875` (3 forekomster, Google Ads). Det er **én** GA4-destination plus Ads, ikke to GA4-properties.
De tre id'er den tidligere dobbeltfyring blev målt med (`G-0HC9BLQ88R`, `G-3MYLFKY8MY`, `G-GE85RJJKD1`) giver
**0 træf** i HTML'en nu, så fejlen kan ikke genfindes. Den var reel 7/11 (to `g/collect` pr. pageview) og
kommer tilbage hvis et af de gamle tags indsættes igen — mål derfor `g/collect` efter enhver ændring i
GTM/Site Kit, og fjern den ene af to GA4-destinationer hvis der igen står to.

## 7. Research — hvad der er værd at huske

- **23/10:** rygter om oktober-opdatering; AI Overviews dominerende i US; skærpede krav om førstehåndserfaring
  i produktindhold. Kilder: Google Search Status Dashboard, Search Engine Watch.
- **26/10 (Gemini 3.8 Flash):** AI-indholdsguiden opdateret 1/10 med krav om menneskeligt faktatjek ·
  **Universal Cart/UCP** — agentic checkout i AI Mode gør Merchant Center-feeds til en salgskanal, ikke bare
  synlighed · ingen bekræftet core update, men kraftig volatilitet 20–21/10.
- **Konsekvens for os:** guides skal bære first-hand-signaler; produktfeeds (pris, lager, fragt, retur) bliver
  konverteringskritiske; tynde generiske artikler skal beriges eller fjernes.

## 8. Kendte, ikke-løste punkter

1. ~~**To H1** på `/`, `/free-starter-kit/`, `/steampunk-halloween/`~~ — **lukket 8/11:** målt 2 → **1** på begge sider (indholdets blok-H1 gjort til H2 på 801 og 713), alle 200.
2. ~~**`robots.txt` har to `User-agent: *`-grupper**~~ — **lukket 8/11:** målt 3 grupper → **1** via `sgap-robots-consolidation.php`, alle 14 `Disallow`/1 `Allow`/1 `Sitemap` bevaret, 200.
3. ~~**Navigationen er `wp:page-list`**~~ — **lukket 8/11 som verificeret:** `page-list` er 0 forekomster, nav viser de 11 tilsigtede punkter og ingen kurv/kasse. Specen i [`library/navigation-spec-2026-11-02.md`](library/navigation-spec-2026-11-02.md) er altså anvendt.
4. ~~**Performance: W3TC's minify, lazy load og database-cache var slået fra**~~ — **lukket 8/11 som udført og målt:** `minify.enabled`, `dbcache.enabled` og `lazyload.enabled` står nu `true` i `wp-content/w3tc-config/master.php` (backup gemt i uploads), og drop-in'en `wp-content/db.php` blev lagt på plads — uden den havde database-cachen været virkningsløs. Testordren blev lagt tre gange gennem butikkens egen checkout (1528/1529/1530, alle annulleret med note), også efter cachen blev slået til. Målt udefra: **157** minificerede filer, produktsiden har **33** script-tags med `src` (var 88) samlet i 19 JS-filer og **12** minificerede stylesheets, **28/28** lokale assets svarer 200, **22** `data-src` bærer lazy load, og **33/33** sider svarer 200. Database-cachen er tændt, men W3TC afviser den pr. request med `modification query`, så dens effekt kan ikke måles her. Detaljer og rollback: `library/w3tc-og-valuta-2026-11-08.md`.
5. ⛔ **Ejer-blokeret — GPSR-blokken mangler postadresse** på alle produkter (24 i kataloget 8/11: 20 publiceret, 4 kladde). **Ejeren skal levere CVR-nummer, registreret firmanavn og postadresse** (samme oplysninger som roadmap S4.2); så snart de findes, indsættes de i `sgap-product-schema` på under en time.
6. ~~**Printful kan overskrive titler og tekster**~~ — **lukket 8/11 som verificeret:** ingen POD-connector installeret (hverken Printful eller Printify), `printify_settings` tom, så der er ingen sync der kan overskrive.
7. ~~**`/steampunk-costumes/` hub**~~ — **lukket 8/11:** målt 200, `robots` = `follow, index` og med i `page-sitemap.xml`; der er ingen fejl på sitet. Den eneste opfølgning er GSC's indekseringsstatus, som ligger hos ejeren under S0.6.

## 9. Kilder

- [Google Search Essentials / SEO Starter Guide](https://developers.google.com/search/docs/fundamentals/seo-starter-guide)
- [Using generative AI content](https://developers.google.com/search/docs/fundamentals/using-gen-ai-content) (opdateret 1/10 2026)
- [Ecommerce SEO](https://developers.google.com/search/docs/specialty/ecommerce/overview) · [URL-struktur](https://developers.google.com/search/docs/specialty/ecommerce/designing-a-url-structure-for-ecommerce-sites) · [Product structured data](https://developers.google.com/search/docs/appearance/structured-data/product)
- [Google Search Status Dashboard](https://status.search.google.com/) · [Universal Cart](https://blog.google/products-and-platforms/products/shopping/universal-cart-launch/)
- Høstede kilder ligger i [`knowledge_base/`](../knowledge_base/) — de læses automatisk af `seo_agent.py`
  sammen med dette dokument.

## 10. Seneste GSC-baseline og implementering — 11/12 2026

[Issue #19-rapporten](../reports/seo-growth-2026-12-11/implementation.md) dokumenterer den nye baseline fra GSC SEO & Content Planner: **12 klik / 742 visninger / CTR 1,62 % / position 14,28** i 11/11–8/12 mod **18 / 678 / 2,65 % / 13,49** i 14/10–10/11. Vinduet slutter før 9/12-indholdsændringerne og indeholder butikkens lukning 2/12; det er ikke en effektmåling af den nye kode.

`data/seo-growth-plan.json` er den afgrænsede plan til de tre guides og det eksisterende Organization-logo. Alle 29 erstatningsregler og metadata er anvendt via WordPress-administrationen, læst tilbage og kontrolleret offentligt. [Deploymentmanifestet](../reports/seo-growth-2026-12-11/deployment-manifest.json) angiver UI-metoden; CLI-backup er ikke påstået for denne kørsel. `tools/seo_growth_apply.py` er den genanvendelige vej med privat backup og readback; `tools/seo_growth_verify.py` kontrollerer offentlig HTML og redirects; `tools/seo_growth_measure.py` afgrænser den kommende måling. Mobil-CrUX blev kontrolleret via Site Kit: utilstrækkelige feltdata, ingen bestået CWV-vurdering. Udførelsen er **91,7 %** i [opgavens statusfil](../reports/seo-growth-2026-12-11/progress.json). Efterperioden er 11/12/2026–7/1/2027 i Pacific Time; engangsopfølgning er oprettet til 11/1 om morgenen dansk tid. Issue #19 forbliver åben indtil målingen er dokumenteret.

**Efterkontrol 19/12 2026 — fejlet efter live-drift.** `python3 tools/seo_growth_verify.py` gav exit 1 med 11 fejl: forsiden har tre Organization-definitioner, hvoraf `#editorial-organization` og en tredje uden `@id` mangler logo (blok 1 gentager også `#website`-id'et); post 15 og 1361 har nye Rank Math-titler og -beskrivelser; og 6 af post 15's 12 erstatningsregler matcher ikke længere. Begge indlæg er ændret 18/12 13:13:23 UTC i en batch på 12 indlæg, og 44 indlæg er ændret siden 17/12. Efterperioden 11/12–7/1 kan derfor ikke uden videre tilskrives 11/12-ændringerne. Planen står fortsat på 1,10 af 1,20 d = 91,7 % (0,00 d bogført). Se [library/gsc-vaekstplan-live-drift-2026-12-19.md](library/gsc-vaekstplan-live-drift-2026-12-19.md) (+ PDF) og [public-html-check-2026-12-19.json](../reports/seo-growth-2026-12-11/public-html-check-2026-12-19.json).

**Gennemgang 19/12 af de 44 ændrede indlæg:** 44 af 119 publicerede indlæg er ændret 17.–19/12 i otte batches. Ud over post 15 og 1361 har alle 44 sider `#editorial-organization` uden logo og et gentaget `#website`-id; 8 titler er over 60 tegn, 3 beskrivelser over 155 tegn, og 13 indlæg har `/go/`-affiliatelinks. Post 14 har førstepersons-testpåstande, og post 15 og 10 har forældet «Last updated». Ingen Product/Offer, ingen gamle butikslinks, ingen manglende alt-tekster og ingen dubletter blandt de 119 indlæg. Beslutningsoplæg med vejene gendan eller ny planversion: [library/issue-19-beslutningsoplaeg-2026-12-19.md](library/issue-19-beslutningsoplaeg-2026-12-19.md) (+ PDF) og [post-review-2026-12-19.json](../reports/seo-growth-2026-12-11/post-review-2026-12-19.json).

**Kladde til planversion v2 (20/12 2026, ingen live-ændring):** [`data/seo-growth-plan-v2-draft.json`](../data/seo-growth-plan-v2-draft.json) samler Vej B i 45 indlæg (44 fra batchen + post 798) med 8 rettede titler, 4 rettede beskrivelser (120–155 tegn), 31 indholdsregler og schemaforventninger til forside + 45 sider: præcis én site-Organization `#organization` med logo, én `#website` og ingen `#editorial-organization`. `tools/seo_growth_verify.py` kontrollerer nu `schema_expectations`, når planen har feltet. Offentlig kontrol af kladden giver exit 1 som forventet (46 sider på schema, 9 indlæg på metadata/indhold); apply- og verify-regressionerne består. Kladden har `status: draft` og `plan_sha256` `48b0e1f0…`; næste skridt og åbne punkter står i [library/issue-19-plan-v2-kladde-2026-12-20.md](library/issue-19-plan-v2-kladde-2026-12-20.md) (+ PDF) og [plan-v2-draft-check-2026-12-20.json](../reports/seo-growth-2026-12-11/plan-v2-draft-check-2026-12-20.json). Issue #19 står fortsat på 1,10 af 1,20 d = 91,7 % (0,00 d bogført).

**Aktivering 20/12 2026 — v2 valgt; live-anvendelse blokeret.** Ejeren valgte planversion v2, og `data/seo-growth-plan-v2-draft.json` har nu `status: active` og `plan_sha256` `1923ddd3d3e796c2e70b9acf37ebf0335181b13d2aeb91d8b912dd9af6e39eb2`. `tools/seo_growth_apply.py --apply` afviser planer med `status: draft`, før nogen site-læsning eller -skrivning; `--dry-run` virker fortsat på en kladde. 35 apply-tests (1 sprunget over) og 29 verify-tests består. Live-forsøget gav exit 2 (`site_not_found`: ingen godkendt Novamira-profil i sandkassen), så 0 site-kald, 0 skrivninger og intet backup/manifest. Offentlig kontrol 20/12 giver exit 1: 46 af 49 sider fejler (schema på 46, logo på forsiden), og 9 indlæg mangler planens metadata/indhold (8 titler, 4 beskrivelser, post 10/14/15). Næste skridt og bevis: [library/issue-19-plan-v2-aktivering-2026-12-20.md](library/issue-19-plan-v2-aktivering-2026-12-20.md) (+ PDF), [plan-v2-check-2026-12-20.json](../reports/seo-growth-2026-12-11/plan-v2-check-2026-12-20.json) og [plan-v2-apply-attempt-2026-12-20.json](../reports/seo-growth-2026-12-11/plan-v2-apply-attempt-2026-12-20.json). Issue #19 står fortsat på 1,10 af 1,20 d = 91,7 % (0,00 d bogført).

Butikken er lukket: `/shop/` og de gamle produktkategorier ender på forsiden. Der tilføjes ikke Product/Offer-schema eller nye salgsløfter. `site_logo = 0` i REST er ikke alene bevis for årsagen til Rank Maths manglende Organization-logo; manglen er bekræftet direkte i offentlig JSON-LD.

Den [offentlige kontrol 15/12](library/soegesynlighed-roadmap-2026-12-15.md) fandt 90 af 90 tilgængelige sitemap-URL'er og 20 af 20 offentlige relaunch-indlæg. De offentlige domænesøgninger viste ingen SteamGears-sider. Den daterede GSC-baseline dokumenterer historisk søgetrafik. Indekseringsstatus for udvalgte URL'er udestår.

### Historisk baseline — 17/11 2026

GSC Wizards 20-klik-milepæl er analyseret i [`library/gsc-seo-growth-plan-2026-11-17.md`](library/gsc-seo-growth-plan-2026-11-17.md) (+ PDF), og prioriteringen står i [`roadmap.md`](roadmap.md) §11. Vinduet er 18/10–14/11 2026, før posters-only-skiftet 15/11. Brug den som dateret baseline; den er ikke bevis for, at anbefalingerne er implementeret. Næste GSC-sammenligning skal dække én fuld, afklaret 28-dagesperiode efter eventuelle ændringer.
