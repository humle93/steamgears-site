# Issue #19: kladde til planversion v2 (20/12 2026)

**Dato:** 20. december 2026 · **Issue:** [#19](https://github.com/humle93/steamgears-site/issues/19) ·
**Status:** historisk kladde; ejeren valgte v2 samme dag, og planen er nu `active` — se
[aktiveringsnotatet](issue-19-plan-v2-aktivering-2026-12-20.md).

Kladden er den konkrete udgave af **Vej B — ny planversion (v2)** fra
[beslutningsoplægget 19/12](issue-19-beslutningsoplaeg-2026-12-19.md). Den ændrer ikke live-sitet. Den kan
vælges i stedet for at gendanne, og den samler de rettede titler, beskrivelser, indholdsregler og
schemaforventninger i én kørbar plan.

**Planfil:** [`data/seo-growth-plan-v2-draft.json`](../../data/seo-growth-plan-v2-draft.json) ·
**`plan_sha256`:** `48b0e1f006ceb07dc3ffb0d50cf087a957cb1de83cb0b73af586ec62988a58e0` ·
**Indlæg:** 45 (de 44 publicerede indlæg ændret 17.–19/12 + post 798 fra v1) ·
**Schemaforventninger:** forside + 45 indlægssider.

V1-planen [`data/seo-growth-plan.json`](../../data/seo-growth-plan.json) er ikke ændret. Issue #19 står
fortsat på **1,10 af 1,20 d = 91,7 %** (0,00 d bogført). Der findes ingen dokumenteret vægt for v2-arbejdet.

## 1. Hvad kladden indeholder

- **45 indlæg** med forventet `rank_math_title` og `rank_math_description`. De 44 indlæg fra batchen bruger
  deres målte 19/12-værdier som baseline, rettet hvor de bryder 60/155-grænsen eller planens minimum på 120
  tegn. Post 798 beholder v1-reglerne.
- **8 rettede titler** (alle ≤ 60 tegn) og **4 rettede beskrivelser** (alle 120–155 tegn). Den fjerde er post
  2573, hvis beskrivelse var 110 tegn og dermed under planens minimum.
- **Schemaforventninger** til forsiden og alle 45 indlægssider. Kontrollen er bygget ind i
  `tools/seo_growth_verify.py` og kører kun, når planen har feltet `schema_expectations`.
- **Indholdsregler:** 7 regler fjerner førstepersons-testpåstande i post 14; 1 regel retter den forældede
  «Last updated» i post 10; 6 regler dækker post 15 (den nye dato og 5 v1-regler, der stadig matcher).
  Post 1361 beholder 2 v1-regler, og post 798 beholder 15 v1-regler. I alt 31 regler.

## 2. Rettede titler

| ID | Før (tegn) | Efter (tegn) | Bemærkning |
| ---: | --- | --- | --- |
| 988 | Best Steampunk Books & Novels: Essential Reading Guide (2026) (61) | Best Steampunk Books & Novels: Essential Reading Guide (54) | «(2026)» fjernet |
| 2446 | How To Age Brass, Copper & Leather For Authentic Steampunk Patina (65) | How to Age Brass, Copper & Leather for Steampunk Patina (55) | forkortet |
| 2445 | Steampunk Industrial Desk Setup: Lighting, Wood & Brass Gear Guide (66) | Steampunk Industrial Desk Setup: Lighting, Wood & Brass (55) | «Gear Guide» fjernet |
| 10 | DIY Steampunk Goggles (Step-by-Step): Foam, Cardboard & Brass Finish (68) | DIY Steampunk Goggles: Foam, Cardboard & Brass Finish (53) | «(Step-by-Step)» fjernet |
| 14 | Steampunk Cosplay For Beginners: 6-Step First Outfit Blueprint (62) | Steampunk Cosplay for Beginners: 6-Step Outfit Blueprint (56) | «First» fjernet |
| 15 | Steampunk Costume Ideas (2027 Guide): 15 DIY Outfits, Brass & Layering (70) | Steampunk Costume Ideas: 15 DIY Outfits & Brass Layering (56) | «(2027 Guide)» fjernet; teksten nævner ikke 2027 |
| 1361 | Steampunk Mad Scientist Costume: 10 Victorian Inventor Outfit Ideas (67) | Steampunk Inventor Outfit: 10 Mad Scientist Costume Ideas (57) | matcher H1 og v1-titlen |
| 2124 | Art Deco & Dieselpunk Posters: Machine-Age Wall Art Buying & Framing Guide (74) | Art Deco & Dieselpunk Posters: Machine-Age Wall Art Guide (57) | «Buying & Framing» fjernet |

## 3. Rettede beskrivelser

| ID | Før | Efter (tegn) |
| ---: | --- | --- |
| 2445 | 156 tegn (for lang) | Design a steampunk industrial desk setup with warm Edison lighting, dark walnut surfaces, cable-hiding brass conduits, and ergonomic layout tips. (145) |
| 10 | 167 tegn (for lang) | Make DIY steampunk goggles in one evening using EVA foam, cardboard, or welding frames — with template sizing, rivet placement, and antique brass patina. (153) |
| 15 | 161 tegn (for lang) | Build a steampunk costume on any budget: 15 character outfit blueprints, Victorian thrift layering, brass goggles, leather gear, and weathering steps. (150) |
| 2573 | 110 tegn (under minimum 120) | Discover steampunk garden decor ideas with DIY brass planters, gear trellises and recycled metal accents for a striking spring garden. (134) |

Øvrige 40 beskrivelser er uændrede. Post 2443 (`diy-steampunk-top-hat-leather-hatband`, 70/156 tegn) ligger
uden for 17.–19/12-batchen og er ikke med i kladden.

## 4. Schemaforventninger

Planen kræver på **forsiden og alle 45 indlægssider**:

```json
{
  "organization_id": "https://steamgears.eu/#organization",
  "organization_definitions": 1,
  "website_id": "https://steamgears.eu/#website",
  "website_definitions": 1,
  "forbidden_organization_ids": [
    "https://steamgears.eu/#editorial-organization"
  ]
}
```

Det betyder:

- Præcis **én** site-Organization-definition med `@id` `https://steamgears.eu/#organization`, og den skal
  have logoet `https://steamgears.eu/wp-content/uploads/2026/11/logo-mark.png` (media 1028, 512 × 512).
- Ingen `#editorial-organization`, og ingen tredje Organization uden `@id`.
- Præcis **én** WebSite-definition med `@id` `https://steamgears.eu/#website` (ingen gentaget `#website`).

Den eksisterende `organization_logo`-kontrol på forsiden er uændret. Den nye `schema_expectations`-kontrol
fejler, hvis en side har flere site-Organization-definitioner, en ekstra WebSite-definition eller et forbudt
`@id`. V1-planen uden `schema_expectations` opfører sig som før. Selve schema-koden ligger i live 7.123.x
(`wp-mu-plugin/cc-media-and-schema-optimizer.php`), ikke i repoet; rettelsen kræver derfor live-adgang.

## 5. Indholdsregler og ændret brødtekst

- **Post 14:** 7 erstatningsregler fjerner «How We Tested This Starter Route (Steamgears Workshop, October
  2026)», «What we used», «We assembled …» og de øvrige førstepersons-testpåstande. Budgettet på ca. $44
  bevares som et regnestykke, ikke som en udført test. FAQ-svaret om «about three hours» er også neutraliseret
  (2 forekomster: synlig tekst og JSON-LD).
- **Post 10 og 15:** «Last updated: December 11, 2026» erstattes med `{{updated_date}}`, og samtidig ændres
  en kort sætning, så datoen kun opdateres ved en reel tekstændring. Post 15 accepterer batchens nye brødtekst
  som baseline; v1-reglerne 3, 5, 6, 7, 8 og 9 er udgået, fordi den gamle tekst ikke findes længere.
- **Post 1361 og 798:** v1-reglerne er uændrede og matcher fortsat.

## 6. Kontrol 20/12 (kun læsning)

- `python3 tools/seo_growth_verify.py --plan data/seo-growth-plan-v2-draft.json` → **exit 1, `failed`**, som
  forventet før live-ændringer. 46 sider fejler `schema_expectations` (forside + 45 indlæg). 9 indlæg har
  desuden de planlagte metadata- eller indholdsafvigelser; 3 af dem har også indholdsændringer (10, 14, 15).
  De 3 udgåede butiksadresser består deres redirect- og schema-kontroller. Rå måling:
  [`plan-v2-draft-check-2026-12-20.json`](../../reports/seo-growth-2026-12-11/plan-v2-draft-check-2026-12-20.json).
- `python3 tools/seo_growth_apply.py --selftest` → 31 tests består (1 sprunget over).
- `python3 -m unittest test_seo_growth_verify` (i `tools/`) → 29 tests består.
- `python3 tools/seo_growth_apply.py --dry-run --plan data/seo-growth-plan-v2-draft.json` → exit 0.

Ingen live-skrivning er udført. Kladden har `"status": "draft"`.

## 7. Næste skridt, hvis v2 vælges

1. Ejerens valg: brug v2 i stedet for at gendanne.
2. Ret schemaet i live 7.123.x: fjern `#editorial-organization` og den tredje Organization, og sørg for ét
   `#website`-id. Det kræver live-adgang.
3. Sæt kladdens `"status"` til `"active"` (eller bekræft den som den nye plan), og kør
   `python3 tools/seo_growth_apply.py --apply --plan data/seo-growth-plan-v2-draft.json --output-dir <ny privat mappe>`.
   Apply opdaterer de 9 indlægs metadata og de 3 indlægs brødtekst og kræver Novamira-adgang.
4. Kør `python3 tools/seo_growth_verify.py --plan data/seo-growth-plan-v2-draft.json --manifest <manifest.json>`
   og gem det nye manifest og en ny dato. Flyt GSC-efterperioden til 28 hele dage efter den verificerede
   v2-dato, og flyt opfølgningen 11/1/2027 tilsvarende.
5. Tag stilling til de åbne punkter, der ikke er ændret i kladden: `/go/`-links (13 indlæg, 7 mål), kvalitetshuller
   (20 uden udvalgt billede, 3 under 600 ord, 3 uden FAQ), post 2443 og en eventuel særskilt vægt for v2-arbejdet.

## Kilder

- [`data/seo-growth-plan-v2-draft.json`](../../data/seo-growth-plan-v2-draft.json) — kladden.
- [`reports/seo-growth-2026-12-11/post-review-2026-12-19.json`](../../reports/seo-growth-2026-12-11/post-review-2026-12-19.json) — målingen af de 44 indlæg.
- [`reports/seo-growth-2026-12-11/plan-v2-draft-check-2026-12-20.json`](../../reports/seo-growth-2026-12-11/plan-v2-draft-check-2026-12-20.json) — offentlig kontrol af kladden 20/12.
- [`docs/library/issue-19-beslutningsoplaeg-2026-12-19.md`](issue-19-beslutningsoplaeg-2026-12-19.md) — beslutningsoplægget med Vej A og Vej B.
