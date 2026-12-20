# Issue #19: gennemgang af 44 ændrede indlæg og beslutningsoplæg

**Dato:** 19. december 2026 · **Issue:** [#19](https://github.com/humle93/steamgears-site/issues/19)

## Beslutning

Ejeren skal vælge mellem to veje for GSC-vækstplanen:

- **Vej A — Gendan:** før post 15 og 1361 tilbage til planens 11/12-tilstand, og ret schemaet.
- **Vej B — Ny planversion (v2):** godkend 17.–19/12-batchen som ny baseline, ret fejlene, og udgiv en ny dateret plan.

Begge veje kræver ejerens live-adgang eller live-kilde. Schemafejlen skal rettes i begge veje. Ingen dage er
bogført: issue #19 står fortsat på **1,10 af 1,20 d = 91,7 %** (0,10 d GSC-eftermåling udestår), og den samlede
projektstatus er uændret **98,55 %** (271,85 af 275,85).

**Anbefaling:** Vælg **B**, hvis batchen var tilsigtet. Den ligner en planlagt indholdsoprydning: 58
`[[AFFILIATE: …]]`-pladsholdere er fjernet fra 11 relaunch-udkast, 8 artikler har fået en Amazon-boks med
`/go/`-link, og 41 af 44 indlæg har en ny Rank Math-titel. Vælg **A**, hvis 11/12-teksterne på de tre guider
skal stå uændret.

## 1. Hvad der er målt 19/12

Kilden er offentlig WordPress REST og offentlig HTML, målt 19/12 2026 kl. 23:13 UTC. Der er ikke brugt login
eller live-skrivning. Fuld maskinlæsbar måling ligger i
[post-review-2026-12-19.json](../../reports/seo-growth-2026-12-11/post-review-2026-12-19.json).

- **44 publicerede indlæg** har `modified` efter 17/12 00:00 UTC (af 119 publicerede indlæg).
- **`python3 tools/seo_growth_verify.py`:** exit 1, `"status": "failed"`, 11 fejl. Rå måling:
  [public-html-check-2026-12-19.json](../../reports/seo-growth-2026-12-11/public-html-check-2026-12-19.json).
- **`python3 tools/seo_growth_apply.py --audit --json`:** 119 indlæg, 24 sider, 0 gamle butikslinks,
  0 billeder uden alt-tekst. De to ubestemte interne mål ligger på forum-siden #2512, ikke i de 44 indlæg.

| Batch (UTC) | Antal indlæg | Bemærkning |
| --- | ---: | --- |
| 17/12 12:42–12:43 | 3 | 2306, 1816, 699 |
| 17/12 16:45 | 14 | bl.a. 12 relaunch-artikler og 1359 |
| 18/12 01:40 | 1 | 988 |
| 18/12 03:00 | 2 | 2446, 2445 |
| 18/12 03:21 | 11 | 10 relaunch-artikler + 2439 |
| 18/12 13:13 | 12 | bl.a. 15, 1361, 14, 10, 2124 og 7 nye indlæg |
| 19/12 04:39 | 1 | 1349 |
| **I alt** | **44** | |

## 2. Afvigelser fra SEO-planen

### 2.1 De tre planindlæg og schemaet

| Område | Plan 11/12 | Live 19/12 | Udfald |
| --- | --- | --- | --- |
| Organization-logo | Én site-Organization `#organization` med `logo-mark.png` | Tre Organization-definitioner: `#organization` (logo), `#editorial-organization` (uden logo) og en tredje uden `@id` (uden logo). Blok 1 gentager `#website`-id'et | `organization_logo` fejler på forsiden; blokken findes på alle 44 indlægssider |
| Post 15 · titel | `15 Steampunk Costume Ideas: Captains, Inventors & Explorers` (59 tegn) | `Steampunk Costume Ideas (2027 Guide): 15 DIY Outfits, Brass & Layering` (70 tegn) | `rank_math_title` fejler; over 60 tegn |
| Post 15 · beskrivelse | Planens 11/12-beskrivelse | 161 tegn, ny ordlyd | `rank_math_description` fejler; over 155 tegn |
| Post 15 · brødtekst | 12 erstatningsregler | 6 mangler: #3, #5, #6, #7, #8 og #9. «Last updated: December 11, 2026.» står uændret | 6 `content_replacement`-checks fejler |
| Post 1361 · titel | `Steampunk Inventor Outfit: 10 Mad Scientist Costume Ideas` (57 tegn) | `Steampunk Mad Scientist Costume: 10 Victorian Inventor Outfit Ideas` (67 tegn) | `rank_math_title` fejler; over 60 tegn |
| Post 1361 · beskrivelse | Planens 11/12-beskrivelse | 151 tegn, ny ordlyd | `rank_math_description` fejler |
| Post 1361 · brødtekst | 2 erstatningsregler | Begge findes | Består |
| Post 798 · alle checks | 15 erstatningsregler + beskrivelse | Ikke ændret siden 11/12 | Alle 23 checks består |

Blok 1 på forsiden står efter stilblokken `cc-zero-cls-media`. Live-sitet kører 7.123.0, og live-CHANGELOG'en
nævner `wp-mu-plugin/cc-media-and-schema-optimizer.php` (v3.1). Kilden til 7.123.0 ligger ikke i repoet, så
tilskrivningen bygger på modulnavn og placering, ikke på læst kildekode.

Post 15's nye titel lover en «2027 Guide», men brødteksten indeholder ikke «2027», og datoen siger
11. december 2026. Post 15's H1 og de 15 nummererede ideer består fortsat.

### 2.2 De øvrige 42 indlæg

**Teknik og portefølje — bestået:**

- Alle 44 har præcis én H1, selvhenvisende canonical og `index, follow`.
- Alle 44 har gyldig JSON-LD uden parsefejl og uden `Product`/`Offer`.
- Alle 44 har billeder med ikke-tom alt-tekst (0 manglende).
- Ingen af de 44 har links til `/shop/` eller de gamle produktkategorier.
- Ingen dublet-titler eller dublet-beskrivelser blandt alle 119 publicerede indlæg.

**Afvigelser og opmærksomhedspunkter:**

- **Planens scope:** Planen siger «Redigér kun de målrettede sider». 44 indlæg (og 3 sider) er ændret efter
  11/12. Det er den største afvigelse fra planen som aftale.
- **Rank Math-titler over 60 tegn (8 af 44):** 2446 (65), 2445 (66), 2124 (74), 1361 (67), 988 (61),
  15 (70), 14 (62), 10 (68). Ét indlæg uden for batchen, 2443, har også 70 tegn. Grænsen er den samme
  60/155-grænse, som 11/12-implementeringen og plugin P39 bruger.
- **Meta-beskrivelser over 155 tegn (3 af 44):** 2445 (156), 15 (161), 10 (167). 2443 uden for batchen har
  156 tegn.
- **Ny Rank Math-titel i forhold til H1:** 41 af 44. Det er ikke i sig selv en fejl, men viser at batchen
  har skrevet meta for næsten alle 44.
- **Schema uden logo:** alle 44 sider indeholder `#editorial-organization` uden logo og det gentagne
  `#website`-id.
- **Affiliate-links:** 13 af 44 har `/go/`-links (7 unikke mål). Alle 7 svarer HTTP 307 til Amazon-søgninger
  med tag `warpstormhq20-20`. Otte af dem er tilføjet relaunch-artikler, der havde 0 `/go/`-links 10/12.
  Planens portefølje tillader affiliate, så det er ikke et brud, men tag og omfang bør bekræftes af ejeren.
- **Førstepersons-testpåstande:** post 14 indeholder «How We Tested This Starter Route (Steamgears
  Workshop, October 2026)», «our own boots» og et regnestykke på «about $44». Det ligner de udokumenterede
  testpåstande, som 11/12-planen fjernede fra de tre guider. Post 14 var ikke en planpost, og om afsnittet er
  nyt kan ikke afgøres uden et snapshot før 17/12; posten er ændret 18/12 13:13:23.
- **Forældede datoer:** post 15 og post 10 siger begge «Last updated: December 11, 2026.» efter ændringen
  18/12 13:13:23.
- **Kvalitetshuller uden for planens krav:** 20 af 44 mangler udvalgt billede (35 af 119 i alt); 3 af 44 har
  under 600 ord (2392: 477, 2446: 428, 2445: 442; 12 af 119 i alt); 3 af 44 står i audit'ens liste over
  guides uden FAQ (2390, 2392, 1816; 8 af 119 i alt).

### 2.3 Hvad batchen har ændret

Batchen ligner en planlagt indholdsoprydning, ikke en tilfældig overskrivning:

- 13 af de 20 relaunch-artikler i `docs/relaunch-artikler/` er ændret.
- I 11 af dem er 58 `[[AFFILIATE: …]]`-pladsholdere fra de gemte udkast væk i live-indholdet.
- 8 af dem har fået en «Recommended Gear & Current Availability»-boks med et `/go/`-link til Amazon.
- 2407 og 2418 har fået nye krydslinks; 2408 har en ny sætning om at kilder ikke er egne målinger.
- Typografi er normaliseret (typografiske anførselstegn og tankestreger).

Ingen af de 119 publicerede indlæg viser `[[AFFILIATE` i live-indholdet.

## 3. Konsekvens for GSC-eftermålingen

Den planlagte efterperiode er **11/12/2026–7/1/2027** i Pacific Time, med opfølgning **11/1/2027**. Batchen
ligger inde i den periode, og 7.123.0's schema-modul kom 17/12. Derfor gælder:

- Eftermålingen 11/12–7/1 kan ikke uden videre tilskrives 11/12-ændringerne. Den kan højst bruges som
  beskrivende sammenligning med de samtidige ændringer skrevet ind.
- En ren effektmåling kræver 28 hele dage efter den sidste verificerede ændring. Datoen afhænger af, hvornår
  ejeren vælger vej og får ændringen gennemført og verificeret. Opfølgningen 11/1 skal flyttes tilsvarende.
- Issue #19 forbliver åben i begge veje, indtil en eftermåling er dokumenteret.

## 4. Vej A — Gendan

**Hvad der skal gøres (kræver ejerens live-adgang):**

1. Post 15: gendan Rank Math-titel og -beskrivelse til planens værdier; gendan de 6 manglende
   erstatningsregler eller hele brødteksten fra 11/12-readback; ret «Last updated».
2. Post 1361: gendan Rank Math-titel og -beskrivelse til planens værdier. Brødteksten er intakt.
3. Schema: fjern eller ret `#editorial-organization` og den tredje Organization uden `@id`; giv
   site-Organization logo, og sørg for ét `#website`-id. Koden ligger i live 7.123.x, ikke i repoet.
4. Valgfrit: rul hele 17.–19/12-batchen tilbage (44 indlæg + 3 sider) fra backup, hvis ændringerne ikke var
   ønsket. Det er en større beslutning og kræver, at backup og gendannelsesvej er bekræftet.
5. Kør `python3 tools/seo_growth_verify.py` og registrér den nye ændringsdato. Flyt efterperioden.

**Konsekvenser:** `plan_sha256` er uændret, og 11/12-verifikationen gælder igen. 91,7 % står uændret.
Eftermålingen 11/12–7/1 er stadig påvirket af de øvrige 42 indlæg og schemaændringen, med mindre hele batchen
rulles tilbage. Nyt live-arbejde skal estimeres særskilt, hvis det skal ind i procentregnskabet.

## 5. Vej B — Ny planversion (v2)

**Hvad der skal gøres (kræver ejerens beslutning og live-adgang):**

1. Beslut at 17.–19/12-batchen er den ønskede tilstand for de 44 indlæg.
2. Ret de målte fejl: 8 titler over 60 tegn, 3 beskrivelser over 155 tegn, schemaet, post 14's testpåstande
   og de forældede datoer i post 15 og 10. Beslut også om `/go/`-links og kvalitetshullerne (billede, FAQ,
   ordtal) skal ind i v2.
3. Skriv en ny dateret plan med ny `plan_sha256`: nye forventede Rank Math-værdier for post 15 og 1361, og
   de nye brødtekstregler for post 15. Beslut om «2027 Guide» og 161-tegnsbeskrivelsen skal forkortes eller
   godkendes.
4. Anvend via WordPress, verificér med `tools/seo_growth_verify.py`, gem nyt manifest, og flyt efterperioden
   til 28 hele dage efter den verificerede v2-dato.

**Konsekvenser:** v1's 11/12-resultat bevares som historik, og v2 bliver ny baseline. 0,10 d eftermåling er
stadig åben. Der findes ingen dokumenteret vægt for v2-arbejdet; den skal estimeres særskilt, hvis arbejdet
skal ind i procentregnskabet.

## 6. Sammenligning

| | Vej A — Gendan | Vej B — Ny planversion |
| --- | --- | --- |
| Bevarer 11/12-planen | Ja, uændret `plan_sha256` | Nej, ny dateret version og ny hash |
| Bevarer 17.–19/12-arbejdet | Nej på post 15 og 1361 (evt. hele batchen rulles tilbage) | Ja, som ny baseline |
| Verifikation | Kan blive grøn på v1 efter gendannelse og schemafix | Bliver grøn på v2 efter rettelser og schemafix |
| Eftermåling | Ny 28-dagesperiode efter gendannelse | Ny 28-dagesperiode efter v2-verifikation |
| Live-adgang | Kræves | Kræves |
| Passer når | Batchen var utilsigtet, eller 11/12-teksten skal stå | Batchen var tilsigtet |

## 7. Anbefaling og næste skridt

**Anbefalet: Vej B**, fordi batchen har tydelige tegn på at være tilsigtet, og fordi en gendannelse ville
overskrive nyt arbejde på post 15 og 1361. Vej B bør dog først rette schemaet, metadata-længderne, post 14's
testpåstande og datoerne, før den nye plan fryses.

**Spørgsmål til ejeren:** Var ændringerne 17.–19/12 tilsigtet, og skal issue #19 derfor følge **A (gendan)**
eller **B (ny planversion)**?

Schemafejlen skal rettes under begge veje. Ingen af vejene kan udføres uden ejerens live-adgang eller
kildekoden til live 7.123.x, som ikke findes i repoet.

## 8. Udkast til kommentar på issue #19

```text
Status 19/12 2026: den offentlige kontrol fejler med 11 checks efter 44 ændrede indlæg (17.–19/12) og nyt
schema på live 7.123.0. Planen står fortsat på 1,10 af 1,20 d = 91,7 %; 0,00 d er bogført.

Gennemgang af de 44 indlæg: post 15 og 1361 afviger fra planen (nye Rank Math-titler/beskrivelser; 6 af 12
erstatningsregler på post 15 mangler). Schemaet har tre Organization-definitioner, hvoraf to mangler logo,
og #website gentages. 8 titler er over 60 tegn, 3 beskrivelser over 155 tegn. Ingen Product/Offer-schema,
ingen gamle butikslinks, ingen manglende alt-tekster og ingen dubletter blandt 119 indlæg.

Beslutning til ejeren: A) gendan 11/12-tilstanden på post 15 og 1361 + schema, eller B) godkend batchen som
ny planversion v2 med rettelser? Under begge veje flyttes GSC-eftermålingen til 28 hele dage efter den nye
verificerede ændring.

Fuld gennemgang med tabel over alle 44 indlæg: docs/library/issue-19-beslutningsoplaeg-2026-12-19.md (+ PDF).
```

## Bilag — de 44 indlæg

Flag: **T** = `<title>` over 60 tegn · **D** = meta-beskrivelse over 155 tegn · **G** = `/go/`-link ·
**P** = planpost med afvigelse · **K** = førstepersons-testpåstand · **U** = forældet «Last updated» ·
**M** = intet udvalgt billede · **S** = under 600 ord. Tallene under Titel og Beskr. er længder i tegn.
«Ændret» er UTC. Rækkerne er sorteret efter ændringstidspunkt.

| ID | Slug | Ændret | Titel | Beskr. | Ord | Flag |
| ---: | --- | --- | ---: | ---: | ---: | --- |
| 2306 | babbage-difference-engine-steampunk | 17/12 12:42 | 56 | 153 | 1939 | M |
| 1816 | steampunk-home-decor | 17/12 12:43 | 55 | 149 | 1067 | – |
| 699 | steampunk-outfit-ideas-for-women | 17/12 12:43 | 51 | 124 | 1074 | – |
| 1985 | clockwork-automata-history | 17/12 16:45 | 49 | 135 | 1645 | – |
| 2244 | how-to-draw-steampunk-art | 17/12 16:45 | 53 | 145 | 1740 | – |
| 2390 | posters-for-man-cave | 17/12 16:45 | 49 | 142 | 654 | M |
| 2392 | steam-train-posters | 17/12 16:45 | 55 | 121 | 477 | M S |
| 2407 | gifts-for-steampunk-lovers | 17/12 16:45 | 45 | 139 | 1330 | M |
| 2416 | steampunk-ideas-to-save | 17/12 16:45 | 58 | 147 | 998 | M |
| 2417 | steampunk-vs-dieselpunk-vs-atompunk | 17/12 16:45 | 59 | 139 | 1219 | M |
| 2418 | what-is-atompunk | 17/12 16:45 | 52 | 152 | 1240 | M |
| 2436 | steampunk-christmas-tree | 17/12 16:45 | 53 | 146 | 1607 | M |
| 2470 | dieselpunk-movies | 17/12 16:45 | 52 | 151 | 1621 | M |
| 2514 | a-clockwork-orange-artwork | 17/12 16:45 | 49 | 144 | 1356 | – |
| 1359 | steampunk-utility-belt | 17/12 16:45 | 49 | 154 | 1884 | – |
| 2565 | steampunk-leather-bracer-build-a-gear-topped-wrist-cuff | 17/12 16:45 | 52 | 139 | 791 | – |
| 2412 | steampunk-desk-setup-ideas | 17/12 16:45 | 57 | 149 | 1258 | M |
| 988 | best-steampunk-books | 18/12 01:40 | 61 | 153 | 1232 | T |
| 2446 | how-to-age-brass-copper-leather-patina | 18/12 03:00 | 65 | 149 | 731 | T G S |
| 2445 | steampunk-industrial-desk-setup | 18/12 03:00 | 66 | 156 | 722 | T D G S |
| 2399 | best-gifts-for-people-who-like-building | 18/12 03:21 | 46 | 150 | 1108 | G M |
| 2400 | best-mechanical-model-kits-for-adults | 18/12 03:21 | 46 | 143 | 1245 | G M |
| 2401 | best-mechanical-wooden-puzzles | 18/12 03:21 | 51 | 150 | 1219 | G M |
| 2402 | best-steampunk-desk-lamps | 18/12 03:21 | 52 | 136 | 1471 | G M |
| 2403 | best-steampunk-wall-clocks | 18/12 03:21 | 56 | 146 | 1194 | G M |
| 2404 | easiest-3d-wooden-puzzle-kits-for-beginners | 18/12 03:21 | 53 | 141 | 1395 | G M |
| 2408 | mechanical-kits-that-actually-move | 18/12 03:21 | 54 | 142 | 1274 | G M |
| 2409 | rokr-vs-ugears | 18/12 03:21 | 49 | 137 | 1426 | G M |
| 2439 | steampunk-lamp-diy | 18/12 03:21 | 54 | 153 | 998 | G |
| 2440 | steampunk-diy-crafts | 18/12 03:21 | 41 | 148 | 1674 | G M |
| 2467 | steampunk-christmas-ornaments-diy | 18/12 03:21 | 58 | 148 | 1610 | G M |
| 10 | diy-steampunk-goggles | 18/12 13:13 | 68 | 167 | 2373 | T D U |
| 14 | steampunk-cosplay-for-beginners | 18/12 13:13 | 62 | 149 | 1563 | T K |
| 15 | steampunk-costume-ideas | 18/12 13:13 | 70 | 161 | 1917 | T D P U |
| 1361 | steampunk-mad-scientist-costume | 18/12 13:13 | 67 | 151 | 1886 | T P |
| 2124 | dieselpunk-art-deco-posters | 18/12 13:13 | 74 | 146 | 1869 | T |
| 2485 | what-is-retrofuturism | 18/12 13:13 | 49 | 148 | 1575 | – |
| 2516 | cardboard-foam-steampunk-goggles | 18/12 13:13 | 51 | 149 | 1071 | – |
| 2517 | miniature-steam-engine-model-plans | 18/12 13:13 | 51 | 135 | 1477 | – |
| 2562 | what-is-an-orrery | 18/12 13:13 | 51 | 153 | 2110 | – |
| 2568 | steampunk-cane-diy-add-a-gear-topped-handle-to-a-plain-stick | 18/12 13:13 | 49 | 136 | 618 | – |
| 2573 | steampunk-garden-decor-ideas-brass-planters-gear-trellis | 18/12 13:13 | 59 | 110 | 948 | – |
| 2574 | steampunk-diy-gift-ideas-6-gear-themed-presents | 18/12 13:13 | 50 | 147 | 778 | – |
| 1349 | how-to-make-steampunk-goggles | 19/12 04:39 | 52 | 152 | 1764 | – |

## Kilder

- `reports/seo-growth-2026-12-11/post-review-2026-12-19.json` — alle 44 rækker og opsummering.
- `reports/seo-growth-2026-12-11/public-html-check-2026-12-19.json` — `seo_growth_verify.py`.
- `data/seo-growth-plan.json`, `reports/seo-growth-2026-12-11/progress.json`, `implementation.md` — planen og 11/12-status.
- `reports/seo-growth-2026-12-11/wordpress-ui-readback.json` — 11/12-readback.
- Offentlig REST og HTML for de 44 indlæg, målt 19/12 2026.
- `docs/relaunch-artikler/` — de 20 gemte relaunch-udkast.
- `python3 tools/seo_growth_apply.py --audit --json` — site-dækkende læsende audit.
- `docs/library/gsc-vaekstplan-live-drift-2026-12-19.md` — første fund 19/12.
