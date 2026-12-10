# SEO-vækstplan — udførelsespakke (2026-12-10)

**Formål:** gøre [GSC-vækstplanen fra 17/11](gsc-seo-growth-plan-2026-11-17.md) klar til at blive lagt på
sitet med ét pas, så snart der er skriveadgang. Dokumentet skelner mellem **målt** (offentlig REST 10/12) og
**foreslået** (ændringer der endnu ikke er lagt på).

**Status:** ingen ændring på live-sitet. Skriveadgangen er **blokeret**: `novamira` var ikke installeret i
sandkassen (nu installeret i `~/.local/bin`, `@novamira/cli` 1.4.0), og tre device-login-forsøg
(`novamira auth login https://steamgears.eu --name steamgears.eu --device`) udløb uden godkendelse.
Koden udløber i praksis efter **ca. 5 minutter**, ikke de 10 CLI'en skriver.

## 1. Målt 10/12 (offentlig læsning)

| Måling | Resultat | Kilde |
| --- | --- | --- |
| HTML med browser-UA | `454 Checking your browser` på alle 9 testede URL'er | Simply-WAF (kendt, se `waf-diagnose-2026-11-02.md`); ikke omgået |
| `site_logo` / `site_icon` i `/wp-json/` | **0 / 0** | WordPress-indstillingerne er tomme |
| Logo-fil i mediebiblioteket | `logo-mark.png`, media-id **1028** | `/wp-json/wp/v2/media?search=logo` |
| `/steampunk-costume-ideas/` | indlæg 15, 1.783 ord, ændret 9/12 | `/wp-json/wp/v2/posts?slug=` |
| `/steampunk-mad-scientist-costume/` | indlæg 1361, 1.887 ord, ændret 9/12, »inventor outfit« 5× i teksten | samme |
| `/steampunk-vs-dieselpunk/` | indlæg 798, 1.836 ord, ændret 9/12, »Dieselpunk vs steampunk« 2× | samme |
| Rank Math-meta over REST | ikke eksponeret (`meta` har kun 3 andre nøgler; `rankmath/v1/getHead` = 404) | kræver MCP |
| Fuld-site audit (62 indlæg + 22 sider) | **0** legacy WC/shop-links, **0** døde interne links, **0** billeder uden alt-tekst | `python3 tools/seo_growth_apply.py --audit` |
| Resterende on-page-huller | 1 indlæg uden `featured_media` (`#2306`), 3 korte indlæg <600 ord (`#898`, `#891`, `#791`), 3 guides uden FAQ (`#1816`, `#1774`, `#1773`) | samme |

Alle tre sider har allerede et svar-først-afsnit (»Quick answer«/»Short answer«), FAQ og hub-links.
Det er altså **ikke** her gevinsten ligger; den ligger i titel/løfte og schema. Fuld-site-auditten bekræfter
samtidig at vækstplanens prio 4 (manglende alt-tekster) allerede er **0 af 84 publicerede URL'er**, og at
Fase 1 af relaunchen har ryddet alle `/product/`-, `/product-category/`- og `/go/`-links i brødteksten.

## 2. Fund der skal rettes

1. **Organization-schema mangler logo** (vækstplanens prio 1). Sandsynlig årsag målt: `site_logo` og
   `site_icon` er 0. Rank Maths Knowledge Graph-logo er ikke målt (kræver admin).
2. **Løftebrud i titlen på `/steampunk-costume-ideas/`:** titlen lover »**30+** Steampunk Costume Ideas«,
   men teksten siger »15+ characters« / »15 looks«. En søger der klikker på 30+ og tæller 15, går tilbage
   til SERP — det trækker CTR og engagement ned for den side der har flest visninger (28, pos. 11,6).
   Desuden står »Last updated: October 26, 2026« selvom indlægget er ændret 9/12.
3. **`inventor outfit` (pos. 8,4) står ikke i titlen** på mad scientist-siden, kun i brødteksten.
4. **`dieselpunk vs steampunk` (pos. 12,9):** titlen bruger den omvendte rækkefølge. Rækkefølgen betyder
   lidt for matchet, men en H2/FAQ med søgerens egen formulering er billig.
5. **`steampunk gears`-kannibalisering** (prio 3): to af de fem URL'er er bekræftet publiceret
   (`/steampunk-accessories/` id 30, `/journal/` id 41). `/product-category/accessories/` er en
   WooCommerce-rest; WooCommerce er fjernet 2/12, og 0 interne links peger længere på den i brødteksten.
6. **Nye on-page-fund fra fuld-site-auditten:** `#2306` (`babbage-difference-engine-steampunk`) mangler
   udvalgt billede; `#898`, `#891` og `#791` er under 600 ord (510–576); `#1816`, `#1774` og `#1773` mangler
   FAQ-sektion.

## 3. Ændringer klar til at lægge på (foreslået)

| # | Mål | Felt | Foreslået værdi |
| --- | --- | --- | --- |
| 1a | Site | `site_logo` + `site_icon` | media 1028 (`logo-mark.png`) — kontrollér at den er ≥ 112×112 og kvadratisk til ikon |
| 1b | Rank Math | Titles & Meta → Local SEO → Logo (`knowledgegraph_logo`) | samme fil, hvis tom |
| 2a | Indlæg 15 | Rank Math-titel | `15 Steampunk Costume Ideas: Captains, Inventors & Explorers` (58 tegn) |
| 2b | Indlæg 15 | Post-titel/H1 | samme talløfte som 2a (15, ikke 30+) |
| 2c | Indlæg 15 | »Last updated«-linjen | dagens dato for ændringen |
| 2d | Indlæg 15 | Meta description | `15 steampunk costume ideas with the key pieces for each — airship captain, mad scientist, sky pirate and more, plus budget shortcuts.` (137 tegn) |
| 3a | Indlæg 1361 | Rank Math-titel | `Steampunk Inventor Outfit: 10 Mad Scientist Costume Ideas` (57 tegn) |
| 3b | Indlæg 1361 | Meta description | `Build a steampunk inventor outfit: the four core pieces, 10 mad scientist looks, props that tell your story and step-by-step finishing.` (136 tegn) |
| 4a | Indlæg 798 | Ny FAQ-post | »Dieselpunk vs steampunk: what is the difference?« med det eksisterende korte svar |
| 4b | Indlæg 798 | Meta description | `Dieselpunk vs steampunk: Victorian brass and clockwork vs. 1920s–40s riveted steel and aviation gear. Compare eras, materials and how to mix both.` (146 tegn) |
| 5a | Indlæg 2306 | `featured_media` | tilknyt udvalgt billede |

Slugs og canonicals røres ikke (vækstplanens §5 regel 2). Brødteksten ændres kun i 2b–2c og 4a.

## 4. Efterkontrol

- JSON-LD på `/` og et indlæg: `Organization.logo` sat (via MCP eller GSC Wizard `audit_onpage_seo`,
  da HTML er WAF-blokeret for sandkassen).
- Rank Math-titler ≤ 60 tegn, beskrivelser 120–155 (tjekkes automatisk af `tools/seo_growth_apply.py --selftest`).
- `w3tc_flush_all()` efter ændringerne (cache-fælden i `seo.md` §5).
- Genmål efter én fuld 28-dagesperiode (prio 5), med baseline fra 17/11-rapporten.

## 5. Hvad der kræves for at fortsætte

Ejeren godkender device-koden på `https://steamgears.eu/wp-admin/admin.php?page=novamira-oauth-device`
inden for ca. 5 minutter efter at login er startet. Derefter køres ét samlet pas:

```bash
python3 tools/seo_growth_apply.py --apply
python3 tools/seo_growth_apply.py --audit
```
