# steamgears.eu som ren passive income-maskine: plan efter måling — 8/12 2026

**Kort:** Retningen i det foreslåede oplæg (indholds- og kurateringssite, affiliate + annoncer, Pinterest som
hovedmotor, ingen butik) er rigtig, og den er allerede valgt 2/12. Men planen går ud fra, at sitet skal bygges
forfra. Det skal det ikke: målt 8/12 har sitet **62 indlæg, 29 sider og et fungerende sitemap**, og butikken
svarer 404. Det, der mangler, er ikke et nyt site, men (1) en oprydning af de sidste butiksrester, (2) tre
manglende søjler, (3) monetisering, som sitet næsten ikke har, og (4) Pinterest. Tre påstande i oplægget er
desuden rettet mod kilderne (§3).

## 1. Hvad der er målt 8/12

| Måling | Resultat |
| --- | --- |
| Forside, `/sitemap_index.xml` | 200 |
| `/shop/`, `/cart/` | 404 (butikken er lukket) |
| Indlæg og sider | 62 indlæg, 29 sider |
| Kategorier (indlæg) | Costume Ideas 15 · Guides 14 · DIY Projects 6 · Short Stories 5 · Budget Tips 4 · **Uncategorized 18** |
| Indlæg under 800 ord | 3 af 62; medianen pr. kategori ligger på 1.300–1.850 ord |
| Links til `/shop/`, `/cart/`, `/product/` i indlæg og sider | **0** (allerede ryddet) |
| `/go/`-links | 3 forskellige (17 forekomster i 9 indlæg), **alle tre svarer 302 til forsiden** |
| Eksterne affiliate-links | **0** (kun sociale profiler) |
| Indlæg der nævner `$`, USD eller »add to cart« | 24 (skal gennemgås for forældede priser) |
| Search Console-data for sitet | **Findes ikke** i OpenSEO (kun et projekt, nutritax.dk) — trafik pr. side er ukendt |

**Det døde:** `/go/965/`, `/go/966/` og `/go/967/` var de tre plakat-produkter fra butikken. De ligger i ni indlæg
(1357, 898, 988, 989, 993, 973, 891, 751, 572) og sender hver gang læseren til forsiden. Det er et reelt
brud, ikke kosmetik, og det er det første, der skal rettes (fase 1).

## 2. Hvad der ikke skal gøres

- **Ingen »clean install«.** 62 indlæg med 1.300–1.850 ord i medianen er sitets værdi. En ny installation ville
  kræve 62 omdirigeringer og give intet tilbage. WooCommerce fjernes i stedet, hvor det ligger.
- **Ingen ny butik, intet lager, ingen kundeservice, ingen POD.** Uændret fra beslutningen 2/12.

## 3. Oplæggets påstande, tjekket mod kilder

| Påstand | Resultat |
| --- | --- |
| Etsy er med i Awin | **Rigtigt.** Etsy henviser til Awin og godkender ansøgere enkeltvis. Etsys egen amerikanske side angiver 4 % standardsats; tredjepartskilder oplyser andre tal (3,2 %, 5 %), og Etsy kan ændre satserne. Cookie 30 dage (tredjepartskilder). Gavekort giver 0 %. |
| »Etsy konverterer markant bedre end Amazon« | **Ikke dokumenteret.** Ingen kilde fundet. Behandles som hypotese og måles. |
| Journey by Mediavine »kræver ca. 10.000 sessions« | **Forældet.** Siden 15/1 2026 er kravet 1.000 sessions fra tier 1-lande på 30 dage uden omsætningskrav, ifølge Mediavines egen side og flere 2026-kilder. Ældre sider siger 5.000 eller 10.000. |
| ROKR og Ugears er »rent guld« i niche | **Delvist.** Ugears har et program via FlexOffers/Awin, men kilderne oplyser 6 % og 7 %. Til ROKR er der **ikke fundet** noget eget program; Robotime har et Awin-program med 10 %, men om det dækker ROKR er ikke bekræftet. |
| Pinterest er hurtigste vej til trafik | **Ikke målt her.** Sitet har ingen Pinterest-data, og Pinterest-vejen i pluginnet mangler tilladelsen `boards:read` (ejerpunkt). |

## 4. Planen

### Fase 0 — Backup og butiksrester (ejeren, ca. 30 min)

1. **Tag en frisk backup** i UpdraftPlus (database + filer) og kontrollér, at den kan hentes. Den seneste backup,
   jeg har set, er fra 2/12 kl. 00:52 og er taget med butikken.
2. **Slet de 7 butiks-plugins** i WP-admin: WooCommerce, Stripe Gateway, Gelato, Google for WooCommerce,
   Pinterest for WooCommerce, Printful og sg-gelato-forward.
3. **Derefter** rydder agenten butiksdata og WooCommerce-tabeller. Det kræver Novamiras godkendelsesvej, som
   svarede »Bad Gateway« 2/12 (se `passive-income-og-novamira-2026-12-02.md`), så ejeren skal være klar til at
   godkende.

### Fase 1 — Ret det, der er i stykker (agenten, efter fase 0.1)

- Fjern eller erstat de tre døde `/go/`-links i de ni indlæg (§1).
- Gennemgå de 24 indlæg, der nævner `$`/USD, og fjern priser, der ikke længere kan dokumenteres.
- Sæt de 18 indlæg uden kategori ind i de nye søjler (§5).
- Slet ingen indlæg. Det, der skal væk fra søgning, sættes til `noindex`, og ejeren beslutter hvilke.

### Fase 2 — Søjler og artikler (agenten, ejeren godkender)

Fem søjler. Antallet af eksisterende indlæg er målt; resten er huller:

| Søjle | Findes i dag | Hul |
| --- | --- | --- |
| Outfits, cosplay og tilbehør | 15 i kategorien Costume Ideas + tilbehørsguides | Mangler »Shop the Look«-sider med kuraterede links |
| Home decor og belysning | 6 (wall decals, hanging, mural, home decor, DIY wall decor, gallery wall) | Intet om lamper og skrivebordssetup |
| Mekaniske kits og gadgets | 0 | **Hele søjlen mangler** |
| Gaveguides | 0 | **Hele søjlen mangler** (størst sæsonpotentiale, men julen 2026 er ved at være forbi) |
| Subgenrer og forklaring | 9 (what is steampunk style/art style, vs. dieselpunk, dieselpunk, gaslamp, automata, art deco-plakater m.fl.) | Atompunk mangler |

**De første 20 artikler** (arbejdstitler; søgevolumen er **ikke målt**, fordi sitet ingen Search Console-data har):

| # | Søjle | Type | Arbejdstitel |
| --- | --- | --- | --- |
| 1–6 | Mekaniske kits | Listicle og sammenligning | Best mechanical model kits for adults · Best mechanical wooden puzzles · ROKR vs. Ugears · Easiest 3D wooden puzzle kits for beginners · Mechanical kits that actually move · Best gifts for people who like building |
| 7–10 | Home decor | Listicle | Best steampunk desk lamps · Steampunk desk setup ideas · Best steampunk wall clocks · Steampunk bookshelf and shelf decor |
| 11–14 | Gaveguides | Listicle | Gifts for steampunk lovers · Steampunk gifts under $50 · Gifts for people who love clocks and gears · Gifts for mechanical-puzzle fans |
| 15–17 | Outfits | Shop the Look | Steampunk Halloween outfit: shop the look · Steampunk festival outfit on a budget · Steampunk accessories checklist with links |
| 18–19 | Subgenrer | Forklaring | What is atompunk? · Steampunk vs. dieselpunk vs. atompunk |
| 20 | Pinterest-hub | Moodboard-artikel | 25 steampunk ideas to save |

Tre faste skabeloner (listicle, shop the look, produktsammenligning) bruges som i oplægget. Regler fra
sitets arbejdsregler gælder: kun kladder, ingen opdigtede specifikationer, priser eller tests, og affiliate-link
under en kort oplysning med `rel="nofollow sponsored noopener"`.

### Fase 3 — Monetisering (ejeren tilmelder, agenten indsætter)

1. **Awin:** opret konto, søg Etsy, Ugears og Robotime. Vent på godkendelse; Etsy godkender enkeltvis.
2. **Amazon Associates** til det, Awin ikke dækker. Amazons vilkår skal læses, før links sættes på sitet.
3. **Annoncer:** ansøg om Journey by Mediavine, når sitet har **1.000 sessions fra tier 1-lande på 30 dage**.
   Det kan ikke måles i dag (ingen Search Console-data), så første skridt er at forbinde Search Console/GA4.
4. **Indtil videre direkte, godkendte affiliate-links** (med `rel="nofollow sponsored noopener"`). Pluginnets
   `/go/` kan ikke bruges til dem endnu: `SGAP_Tracking` matcher kun tal-id'er fra `sgap_queue`, og dens
   tilladte mål er kun sitets eget domæne og Etsy, så et Amazon- eller Awin-link ville ende på forsiden.
   Navngivne `/go/<navn>/`-links med klikoptælling kræver først en ny redirect-funktion i pluginnet
   (eget roadmap-punkt).

### Fase 4 — Pinterest (efter fase 3)

- 3–5 pins pr. artikel som kladder, 1000×1500. Pluginnets Pinterest-vej virker ikke, før ejeren giver
  `boards:read`, og før der er et billedmiljø med nøgle (se `passive-income-og-novamira-2026-12-02.md` §3).

## 5. Tidsplan

| Uge | Hvem | Hvad | Færdig når |
| --- | --- | --- | --- |
| 8–14/12 | Ejer | Backup, slet 7 plugins, tilmeld Awin og Amazon, forbind Search Console/GA4 | Backup kan hentes; plugins væk; ansøgninger sendt |
| 8–14/12 | Agent | Fase 1: ret 3 døde links i 9 indlæg, gennemgå 24 prisindlæg, kategorisér 18 | `/go/`-links svarer ikke 302 til forsiden; 0 indlæg uden kategori |
| 15–21/12 | Agent | Artikel 1–10 som kladder (mekaniske kits og home decor) | 10 kladder med kilder; ejeren har læst dem |
| 22–31/12 | Agent | Artikel 11–20 som kladder; links sættes, når Awin har godkendt | 20 kladder; links kun til godkendte programmer |
| januar | Begge | Pinterest-pins, første tal fra Search Console, vælg 1–2 vindere | Tal pr. søjle |

## 6. Det, der kræver ejeren

1. Frisk backup og sletning af de 7 butiks-plugins.
2. Awin- og Amazon-konti (og Search Console/GA4).
3. Beslutning: skal de 5 Short Stories blive indekseret, eller er de uden for søjlerne?
4. Pinterest-tilladelsen `boards:read` og en billednøgle.

## Kilder

- Etsy, [The Affiliate Programme](https://help.etsy.com/hc/en-gb/articles/360000335987-The-Affiliate-Programme) og [Affiliates terms](https://www.etsy.com/affiliates/terms) (Awin, ansøgning og satser).
- Mediavine, [Mediavine and Journey by Mediavine Requirements](https://www.mediavine.com/?p=19304) (1.000 sessions fra tier 1-lande); [Productive Blogging, 2026](https://www.productiveblogging.com/everything-you-need-to-know-about-journey-by-mediavine/) om ændringen 15/1 2026.
- Ugears: [FlexOffers](https://www.flexoffers.com/affiliate-programs/ugears-affiliate-program/) (6 %) og [RevShare](https://www.revshare.so/programs/advertiser/ugears) (7 %); satserne skal bekræftes i programmet. Robotime: et Awin-program med 10 % er set i en søgning, men profilen er ikke bekræftet, og om det dækker ROKR er uafklaret — tjek det i Awin.
