# Organisk trafik 29/11 — hvad der er ændret siden vækstplanen 17/11

**Formål:** opdatere vækstplanen af 17/11 med det, der er målt siden. Read-only: ingen CMS-, indholds-, kode- eller publiceringsændringer er udført. Butikkens tilstand er udredt i [`butik-svarer-tomt-2026-11-29.md`](butik-svarer-tomt-2026-11-29.md); dette dokument gentager ikke den måling, men bruger den.

## Kort svar

Den hurtigste organiske gevinst ligger stadig i de få sider, GSC allerede viser — men to ting spærrer for, at klik kan blive til noget: **butikken har 0 publicerede varer** (varerne er kladder efter plakat-skiftet 15/11), og **17 affiliate-links i 9 indlæg peger på en `/go/`-rute, der omdirigerer til forsiden**. Indholdet er der (46 indlæg), søgesynligheden er der (20 klik, 789 visninger i 18/10–14/11), men der er ingen fungerende vej fra en søgning til en vare.

Rækkefølgen er derfor: **publicér varerne igen** (én maskehandling i WP-admin) → **ret de 17 døde `/go/`-links** → **opdatér de tre sider med målte søgeord** → **mål 28 dage**. Nye indlæg er ikke med i den rækkefølge; de virker først om måneder.

## Verificeret grundlag

| Måling | Værdi | Kilde og hvad den ikke siger |
|---|---|---|
| Klik / visninger, 28 dage 18/10–14/11 | **20 / 789**, CTR 2,53 %, gns. position 13,74 | GSC via vækstplanen 17/11. Sammenligningsperioden havde 1 klik/9 visninger, så den er ikke en stabil baseline |
| `steampunk costume ideas` → `/steampunk-costume-ideas/` | 28 visninger, 1 klik, position **11,64** | Samme. Klikpotentialet i planen (6) er et modelskøn ved 25 % CTR, ikke en prognose |
| `inventor outfit` → `/steampunk-mad-scientist-costume/` | 13 visninger, 0 klik, position **8,38** | Samme. Bedste position i porteføljen — og nul klik |
| `dieselpunk vs steampunk` → `/steampunk-vs-dieselpunk/` | 11 visninger, 0 klik, position 12,91 | Samme |
| `steampunk goggles` | 28 visninger, position **32,68** | Samme. Størst volumen, dårligst placering: langt sigt, ikke næste uges arbejde |
| Publicerede indlæg | **46** (median 1.606 ord) | REST 29/11. 8/11 var der 33 |
| Publicerede varer | **0** — `wc/store/v1/products` giver `x-wp-total: 0`, alle produkttermer `count: 0` | Butiksdokumentet 29/11. Årsagen er indsnævret til ikke-publicerede/slettede varer, ikke »coming soon« eller cache |
| Produkt-URL'er | `/product/the-aeronaut-pocket-watch/` og `/product/brocade-tailcoat/` → **301 → `/shop/`**; `/product/raven-chronometer-print/` og `/product/astrolabe-planisphere-tee/` → **404** | Målt 29/11. De 20 URL'er, der 10/11 havde komplet merchant-schema, findes ikke længere som sider |
| Produkt-sitemap | `/product-sitemap.xml` → **404**; Rank Math lister kun post (46), page (27), category (6) | Målt 29/11. Google har ingen produktopdagelse |
| `/cart/` | **404** | Butiksdokumentet 29/11. Selv med varer publiceret kan ingen gennemføre en ordre |
| Affiliate-links | **17 `/go/`-links i 9 indlæg**; `/go/1/` og `/go/2/` → **302 → forsiden** | Målt 29/11. Klik fra indhold ender på forsiden |
| Indlæg → produktside | **0** links til `/product/` i alle 46 indlæg; 17 indlæg linker til `/shop/` eller `/steampunk-costumes/` | Regex på alle `content.rendered` 29/11. Ingen kommerciel vej fra tekst til køb |
| Indlæg opdateret 29/11 | 8 indlæg ændret 02:53–02:58, bl.a. `diy-steampunk-goggles` (2.370 ord) og `steampunk-vs-dieselpunk` (1.867) | `modified` 29/11. Refresh-arbejdet er udført i nat |
| Tynde sider | 2 indlæg under 600 ord: `steampunk-couple-costumes` (567), `curiosities-vol-3-live` (543) | REST 29/11 |

## Prioriteret plan

| # | Handling | Indsats | Mulig tid til signal | Begrundelse og måling |
|---|---|---:|---|---|
| **1** | **Publicér varerne igen** (ejer): WooCommerce → Produkter, læs statuslinjen, maskehandling »Publicér«. Ret derefter `/cart/` (404) og bekræft at `/product/<slug>/` svarer 200 med schema. | 15–30 min | Gen-indeksering: dage til uger | Butikken er ikke nede — varerne er ikke publicerede. Uden dette kan ingen søgning føre til en vare, og alle 20 produkt-URL'er forbliver 301/404. Mål: 20/20 svarer 200, produkt-sitemap tilbage |
| **2** | **Ret de 17 døde `/go/`-links** i 9 indlæg: peg på en levende plakat, kategori eller relevant guide — eller fjern linket. | 30–45 min | Straks | 302 til forsiden kaster klik væk og giver meningsløs ankertekst. Mål: 0 `/go/`-links der ikke ender på 200 |
| **3** | **Opdatér de tre sider med målte søgeord** — `/steampunk-costume-ideas/` (pos 11,64), `/steampunk-mad-scientist-costume/` (8,38), `/steampunk-vs-dieselpunk/` (12,91) — mod den søgeintention, de faktisk får visninger på. Bevar slugs, og rør ikke titler for længdens skyld. | 1,5–2 t | 2–6 uger efter gen-crawl | Det er de eneste tre sider med både relevante visninger og en position, hvor et snippet-løft kan give klik. `inventor outfit` på 8,38 med nul klik er den billigste enkeltmulighed |
| **4** | **Mål 28 dage fra 29/11** for de 8 indlæg, der blev opdateret i nat, og for de tre sider i punkt 3. Skriv ikke dem igen i perioden. | 30 min + ventetid | 28 dage | Refresh er allerede kørt. En ny omskrivning før data gør det umuligt at se, hvad der virkede |
| **5** | **Flet eller udbyg de to sider under 600 ord** ind i nærmeste stærke side. | 1–2 t | Uger | De er tyndest på et site med 1.606 ord i median og konkurrerer med sitets egne sider |
| **6** | **Ingen nye indlæg nu.** Bagefter: kun emner hvor GSC viser visninger uden en dækkende side — og kun hvis emnet kan føre til en plakat eller et affiliate-produkt, der findes. | — | Måneder | 46 indlæg på 83 URL'er betyder, at ny tekst konkurrerer med egen tekst. Plakat-skiftet gør desuden kostume-søgninger sværere at omsætte |

**Rækkefølgen er ikke en holdning.** Punkt 1–2 kan give effekt inden for dage, fordi de fjerner en spærring, ikke tilføjer indhold. Punkt 3 er den eneste indholdsindsats med en målt position at løfte fra. Punkt 4–6 kan først måles over en fuld 28-dagesperiode.

## Redaktionel konsekvens af plakat-skiftet

Sitet sælger nu plakater, ikke kostumer. Det betyder, at kostume- og DIY-indlæggene skal behandles som informationsindhold, der måske kan føre til en plakat med passende motiv — ikke som sider, der lover et kostumeprodukt. Konkret: undgå nye sætninger som »køb dette kostume«, og lad være med at gøre en plakat til en kunstig erstatning for et kostumeprodukt på sider som `/steampunk-costume-ideas/`.

## Måling

1. **Baseline gemmes:** GSC Pages + Queries for 18/10–14/11 (de 20 klik/789 visninger) og samme felter for 15/11–29/11, når perioden er afklaret.
2. **Teknisk gate:** 20/20 produkt-URL'er 200, produkt-sitemap i indekset, `/cart/` 200, 0 døde `/go/`-links, 0 produkt-URL'er i 404-loggen.
3. **Indholdsgate:** hver ændret side måles 28 dage efter redigeringsdatoen — klik, visninger, CTR og position for den konkrete query, ikke kun sitets total.
4. **Adskil kilder:** Merchant Center-, Pinterest- og GSC-klik lægges aldrig sammen til »organisk trafik«.

## Hypoteser og mangler

- **Hypotese:** de tre sider i punkt 3 kan løfte CTR fra ~0–3,6 % til noget højere ved position 8–13, hvis snippet og første afsnit svarer direkte på queryen. Ikke testet.
- **Hypotese:** de 17 døde `/go/`-links koster klik hver måned. 404-loggen viser efterspørgsel (`product` 24 hits), men ikke om det er brugere eller crawlere.
- **Mangler:** GSC-data for 15–29/11, Merchant Center-status, organic-only GA4, CrUX (nøgle mangler ifølge vækstplanen) og en SERP-inspektion.
- **Ikke målt:** trafikeffekt af nogen ændring.

## Kilder

**Førstehåndsdata 29/11:** `wc/store/v1/products` (0), `wp/v2/posts` (46, median 1.606 ord), `post-sitemap.xml` (50), `page-sitemap.xml` (27), `product-sitemap.xml` (404), HTTP-status på fire produkt-URL'er og `/go/1/`–`/go/2/`, Rank Math 404-log, `steamgears-tools_list-products`, `rank-math_get-sitemap-status`.

**Projektets tidligere målinger:** [`gsc-seo-growth-plan-2026-11-17.md`](gsc-seo-growth-plan-2026-11-17.md) (GSC 18/10–14/11), [`butik-svarer-tomt-2026-11-29.md`](butik-svarer-tomt-2026-11-29.md) (tom butik, årsag indsnævret), [`posters-only-butik-2026-11-15.md`](posters-only-butik-2026-11-15.md) (plakat-skiftet), [`organisk-trafik-live-prioritering-2026-11-10.md`](organisk-trafik-live-prioritering-2026-11-10.md).

**Google Search Central:** [Performance report](https://support.google.com/webmasters/answer/7576553), [Merchant listings](https://developers.google.com/search/docs/appearance/structured-data/merchant-listing), [Ask Google to recrawl](https://developers.google.com/search/docs/crawling-indexing/ask-google-to-recrawl).
