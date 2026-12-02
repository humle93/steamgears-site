# Butikken svarer tomt udefra — målt 29/11 2026

**Kort:** steamgears.eu svarer stadig 200 på forside, indlæg og sider, men **WooCommerce har ingen
offentlige varer**: Store API melder `x-wp-total: 0`, kurven svarer 404, produktsitemappen er væk, og
forsiden indeholder nul produktlinks. Målt 29/11 kl. 03:00 UTC. Ingen procent er flyttet i dette pas —
målingen siger noget om butikken, ikke om roadmap-arbejdet — men den gør alle butikstal daterede, og den
afslørede at `tools/rebrand_audit.py` læste et tomt katalog som »om-mærkningen er ikke i effekt«.

## 1. Hvad der blev målt

Alle kald er gjort udefra med `curl` mod `https://steamgears.eu`, uden token og uden login.

| Kald | Svar | Betydning |
| --- | --- | --- |
| `GET /wp-json/wc/store/v1/products?per_page=1` | 200, `[]`, `x-wp-total: 0` | Ingen offentlige varer i kataloget |
| `GET /wp-json/wc/store/v1/products/categories` | 200, `[]` | Ingen produkttaksonomier med varer |
| `GET /wp-json/wp/v2/posts?per_page=1` | 200, `x-wp-total: 46` | Indholdet er der (33 indlæg 8/11) |
| `GET /wp-json/wp/v2/pages?per_page=1` | 200, `x-wp-total: 29` | Siderne er der |
| `GET /wp-json/wp/v2/types` | 200, 14 typer, `product` med | WooCommerce er **aktiv** — post-typen findes |
| `GET /cart/` | 404 | Kurvsiden findes ikke længere som side |
| `GET /product-sitemap.xml` | 404 | Produktsitemappen er væk |
| `GET /` (forside) | 200, 74 674 B, **0** `href="/product/…"` | Ingen varer vist |
| `GET /shop/` | 200, 68 165 B, ingen produktgrid | Butikssiden står tom |
| `GET /?p=489` | 404 (»Page Not Found«) | Kendt vare fra 8/11 er ikke længere offentlig |
| `GET /?p=1361` | 301 | Indlæg virker som før |

Supplerende: `/wp-json/` svarer 200 med 1,48 MB ruteliste, så REST-laget kører. Med browser-UA svarer
Simplys værn **454** (»Checking your browser«) og med Googlebot-UA **455** (»Security Incident Detected«),
så målingen er gjort med curlens standard-UA — den eneste der slipper igennem.

## 2. Hvad det ikke er

- **Ikke et nedbrudt site.** Forside, indlæg, sider og REST svarer 200.
- **Ikke en deaktiveret WooCommerce.** `product` er registreret i `/wp-json/wp/v2/types`.
- **Ikke et bot-værn mod målingen.** 454/455 rammer browser- og Googlebot-UA, men standard-UA slipper
  igennem og får et ægte WooCommerce-svar (`x-wp-total`-headeren er kun WooCores egen).

Det kan derimod være én af tre ting, og de kan kun skelnes indefra: varerne er **upublicerede/kladde**,
butikken står i **»Coming soon«/skjult synlighed**, eller W3TC' **database-cache** står med et tomt svar
fra et tidspunkt hvor forespørgslen fejlede. De to første er ejerens indstillinger; den tredje kræver en
cache-flush. **Målt igen 29/11 er de tre ikke lige sandsynlige — se §6, der udelukker to af dem og
navngiver den ene handling.**

## 3. Hvad det betyder for roadmap-tallene

`site` står på 100 % (20,95 d) og `rebrand` på 71,3 % (12,4 af 17,4 t), begge med butiksmålinger fra
8.–13/11 (24 varer, 20 publicerede, 22 billeder, seks kollektioner). De tal er **daterede**, ikke
forkerte: de blev målt, da varerne var der. Derfor er der ikke flyttet en procent i dette pas — hverken op
eller ned — og begge projekters `blocked_by` har fået denne måling tilføjet, så næste pas ikke gentager en
butiksmåling på et tomt katalog uden at nævne det.

## 4. Værnet der blev rettet

`tools/rebrand_audit.py` hentede `[]`, fik nul kollektioner og konkluderede »om-mærkningen er IKKE i
effekt: 6 af 6 kollektioner er tomme«. Det er samme fejlklasse som 8/11, hvor en manglende term blev læst
som en tom term: et tomt svar er ikke et bevis om om-mærkningen. Nu gælder:

- **0 produkter ⇒ »kunne ikke måle« med exit 2**, og beskeden peger på de tre mulige årsager.
- Ny ren funktion `unmeasurable(count)` med to fixtures i `--selftest` (10 i alt).
- Exit-koderne i docstringen er opdateret: 2 dækker nu også tomt katalog.

Målt efter rettelsen: `--selftest` → `[OK] rebrand_audit: 10 fixtures …` (exit 0), rigtig kørsel →
»kunne ikke måle: butikken svarer med 0 produkter …« (exit 2). Før rettelsen gav samme kørsel exit 1 med
en dom der lød som en måling.

## 5. Hvad ejeren skal gøre

1. **WooCommerce → Status** og **Produkter**: står de 24 varer som publiceret, kladde eller i papirkurven?
2. **WooCommerce → Indstillinger → Site visibility**: står butikken i »Coming soon«?
3. **W3TC → Empty all caches** (især database-cache), hvis 1 og 2 ser rigtige ud.
4. **Kurv- og kassesiden**: `/cart/` svarer 404 — siden skal findes og indeholde `[woocommerce_cart]`,
   ellers kan ingen gennemføre en ordre, heller ikke når varerne er tilbage.

Målingen gentages med:

```bash
python3 tools/rebrand_audit.py            # exit 0 = alt i effekt, 1 = mangler, 2 = kan ikke måle
curl -sD- -o /dev/null 'https://steamgears.eu/wp-json/wc/store/v1/products?per_page=1' | grep -i x-wp-total
```

**Bevis i dette dokument:** de 11 kald i tabellen i §1, alle kørt 29/11 2026 kl. 03:00–03:05 UTC.

## 6. Årsagen indsnævret — målt igen 29/11 kl. 03:05 UTC

De tre muligheder i §2 er ikke lige sandsynlige. Fire uafhængige forespørgselsveje blev målt, og de peger
alle samme vej:

| Måling | Svar | Udelukker |
| --- | --- | --- |
| `/wp-json/wp/v2/product?per_page=1` | 200, **`x-wp-total: 0`** | At varerne er publicerede men skjult af WooCommerce |
| `/wp-json/wp/v2/product_cat?per_page=100` | alle termer svarer **`count: 0`** (accessories, airship, atelier, …) | At der ligger publicerede varer i kollektionerne |
| `/sitemap_index.xml` (Rank Math) | kun `post-`, `page-` og `category-sitemap.xml` — **intet produkt-sitemap** | At varerne er publicerede |
| `/shop/` | 200, men **0** WooCommerce-markører (ingen `product_type_`, `add_to_cart_button`, `wc-block-product-template`, ingen »No products were found«) | At butikssiden blot viser et tomt WooCommerce-loop |

**Hvad det udelukker med sikkerhed:**

- **»Coming soon«/skjult butik er ude.** Den tilstand skjuler butikssiden for gæster, men varerne er stadig
  *publicerede*: `wp/v2/product` ville svare dem, `product-sitemap.xml` ville findes, og
  kategori-tællingerne ville ikke være 0. Målt er det modsatte på alle tre.
- **En tom W3TC-database-cache er ude.** Indlæg (46), sider (29), `/feed/` og REST-roden svarer korrekt, så
  cachen er ikke tom; og term-tællingerne er gemte tællere i databasen, ikke cachede forespørgsler, så de
  ville ikke være 0 for et cache-problem.

**Hvad der er tilbage, og hvad der ikke kan skelnes udefra:** varerne er **ikke publicerede** — de står som
kladde, i papirkurven eller er slettet. Alle tre er usynlige for en anonym klient, så forskellen kan **ikke**
afgøres udefra uden at gætte. Det kræver WP-admin.

### Den ene handling

**Åbn WooCommerce → Produkter i WP-admin og læs statuslinjen øverst** (»Alle (n) · Publiceret (0) ·
Kladde (n) · Papirkurv (n)«). Står varerne under **Kladde** eller **Papirkurv**, så markér dem alle og vælg
**Publicér** i massehandlingen — så er butikken tilbage uden yderligere fejlfinding. Er begge tællinger 0,
er kataloget slettet og skal gendannes fra en backup (S5.8-øvelsen viste 9/11 at et dump kan afspilles).
Denne ene handling erstatter rækkefølgen i §5 punkt 1–3; **`/cart/` skal stadig tjekkes bagefter** (den
svarer 404, og uden kurvsiden kan ingen gennemføre en ordre, heller ikke når varerne er publiceret).

## 7. Målt indefra 1/12 kl. ~11 UTC — varerne er kladder, intet er slettet

Målt gennem AI Engine-MCP'en (`wp_count_posts`, `wp_get_posts`, `wp_get_option`) med ejerens egne
rettigheder. Kun læsning — intet er ændret på sitet i dette pas.

| Måling | Svar 1/12 | Svar 8/11 |
| --- | --- | --- |
| `product` publiceret | **0** | 20 |
| `product` kladde | **93** | 4 |
| `product` papirkurv | **49** | 92 |
| Side 23 »Cart« (`woocommerce_cart_page_id = 23`) | **kladde** | publiceret (kurv svarede 200) |
| Side 24 »Checkout« | **kladde** | publiceret |
| `woocommerce_coming_soon` | tom (ikke slået til) | — |

**De 93 kladder falder i to grupper, og det er præcis to grupper:**

1. **24 kladder med id under 1559.** Fire af dem var kladder allerede 8/11 (942, 765, 766, 767). De
   øvrige **20** er netop de 20 varer der var publiceret 8/11:
   `399, 401, 403, 413, 477, 483, 489, 491, 493, 495, 557, 940, 941, 954, 965, 966, 967, 970, 1255, 1282`.
2. **69 kladder med id 1559–1873** — plakatserierne (Sky Armada, Clockwork Bestiary, Railway, Neodeco,
   Dieselpunk m.fl.). De har aldrig været publiceret, og de har ingen trykvej (Gelato er ikke forbundet,
   råbillederne er 848–896 px).

Kataloget er altså **ikke slettet**: de 20 butiksvarer og kurv/kasse-siderne er sat fra *publiceret* til
*kladde*. Hvem der gjorde det, kan ikke ses: AI Engines ændringslog viser 50 agent-kørsler
(`novamira_execute-php`, `run-wp-cli`) 28/11 kl. 21:03–01:55 UTC — lige før målingen 29/11 kl. 03:00 — men
loggen gemmer ikke hvad PHP-koden gjorde. Repoet indeholder **ingen** beslutning om at lukke butikken; det
nærmeste er AdSense-kopien (`adsense-kopi/`, 29/11), hvor `cart.html` blev fjernet fra den statiske kopi —
ikke fra sitet.

### Rettet handling (erstatter §6 »markér alle og vælg Publicér«)

**Markér ikke alle.** »Alle« ville også publicere de 69 plakatkladder uden trykvej. Hvis butikken skal åbne
igen, er det præcis:

1. **Sider → Cart (23) og Checkout (24) → Publicér.**
2. **Produkter → de 20 id'er i gruppe 1 → Massehandling → Rediger → Status: Publiceret.**
3. Kontrol udefra: `curl -sD- -o /dev/null 'https://steamgears.eu/wp-json/wc/store/v1/products?per_page=1' | grep -i x-wp-total`
   skal give `20`, og `/cart/` skal svare 200. Kør derefter `python3 tools/rebrand_audit.py`.

Var det et bevidst valg at lukke butikken (fx for AdSense-sporet), skal det i stedet skrives ind i
`projektstatus.json` som scope-ændring for `site` og `rebrand`, så næste pas ikke prøver at genåbne den.

## 8. Afgjort 2/12 — lukningen er bevidst

Ejeren har bekræftet 2/12 2026: **butikken er lukket med vilje**, og alle sider på steamgears.eu skal være
*passive income* (guides, annoncer, affiliate). Det afgør spørgsmålet i §7:

- De 20 varer og siderne Cart (23) og Checkout (24) bliver stående som **kladde**. Den rettede handling i §7
  skal **ikke** udføres, og en tom Store API er nu forventet, ikke en fejl.
- Butiksposterne fra 8/11 er bortfaldet: CVR/telefon, MobilePay/PayPal, fragtzoner til EU/UK/RoW, Gelato,
  5–8 billeder pr. produkt og ja/nej for 942/765/766/767.
- `rebrand` lukker på 100 %: Batch 4-mockups (5 t) er taget ud af scope med `scope_change` (71,3 → 100 %,
  12,4 af 12,4 t), fordi produktbilleder ikke har en modtager. `site` står uændret på 100 %.
- `tools/rebrand_audit.py` vil fortsat svare exit 2 (»kunne ikke måle«) på det tomme katalog — det er den
  korrekte dom og ikke en regression.
