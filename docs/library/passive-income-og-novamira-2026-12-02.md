# Passive income-omlægningen og Novamiras godkendelsesvej — målt 2/12 2026

**Kort:** Ejeren besluttede 2/12, at alt i porteføljen er passive income undtagen Command Center. Butikken på
steamgears.eu er lukket, KABINE er på pause, og brygguiden.dk er gjort færdig, så langt det kan uden ejerens
nøgler. Undervejs blev der fundet to fælder, som koster en runde, hvis man ikke kender dem: Novamiras
godkendelsesvej svarer »Bad Gateway«, og ingen af sitene har en billednøgle.

## 1. Beslutningen

| Projekt | Beslutning 2/12 | Konsekvens |
| --- | --- | --- |
| steamgears.eu | Webshoppen lukkes, sitet er passive income | WooCommerce og butiksposter er ude af scope; 7 ugedagskørsler er skrevet om fra butik til guides |
| KABINE | På pause | Butiksdelen (14 t) er taget ud af scope; projektet står på 97,5 % og venter på, at ejeren genåbner det |
| Command Center | Undtaget | Er ikke passive income og behandles som før |
| Steamgears Autopilot | Regnes som passivt | Uændret |

## 2. Fælde 1: Novamiras godkendelsesvej svarer »Bad Gateway«

Alle Novamira-kald, der skal godkendes af en person, svarede `Bad Gateway` fra MCP-gatewayen 2/12 — på begge
sites. Der blev ikke oprettet nogen anmodning (`open_requests: []`), og intet blev ændret. Almindelige
læsninger og små ændringer virkede hele dagen.

| Kald | Resultat |
| --- | --- |
| Læsning med enkel PHP (`get_option`, `$wpdb->get_results`) | Virker |
| Opdatering af 12 publicerede indlæg (`wp_update_post`), uden closures | Virker |
| Oprettelse af 14 planlagte indlæg fra en uploadet JSON-fil | Virker |
| `delete_plugins()` for WooCommerce (sletning, kan ikke fortrydes) | Bad Gateway, intet ændret |
| `wp plugin delete` for 6 deaktiverede butiks-plugins | Bad Gateway, intet ændret |
| Tørkørsel med et kald gennem en funktionsvariabel (`$wrap(...)`) | Bad Gateway |
| Læsning med `new ReflectionMethod(...)` | Bad Gateway |

**Sådan undgås den:**

- Skriv PHP uden closures og uden funktionsvariabler. Novamiras kodetjek sender den slags til en person, og
  den vej er det, der fejler.
- Store tekster sendes ikke direkte gennem kaldet. Læg dem som én JSON-fil med `novamira/create-upload-link`
  + `PUT`, og lad et kort PHP-kald læse filen fra en fast sti, tjekke checksummen og slette filen bagefter.
- Destruktive handlinger (sletning af plugins og data) må ejeren lave i WP-admin, indtil godkendelsesvejen
  virker igen.
- Når et kald svarer Bad Gateway: læs tilstanden på sitet, før noget sendes igen. Gentag ikke i blinde.

## 3. Fælde 2: ingen billednøgle på nogen af sitene

| Sted | Målt 2/12 |
| --- | --- |
| AI Engine på brygguiden.dk | OpenAI-miljøet har ingen nøgle (`apikey` tom) |
| AI Engine på steamgears.eu | `mwai_image` svarer »No API Key provided« |
| MWAPI (`api.mwapi.dev`) | 10 modeller, alle tekstmodeller; ingen billedmodel |

Konsekvens: 0 af 39 publicerede brygguiden-artikler har et udvalgt billede, og 23 Pinterest-opslag fejler med
»needs a photo«. Lukkes af én ejerhandling: en OpenAI-nøgle i AI Engine → Settings.

## 4. Steamgears.eu: butikken målt indefra

Målt 1/12 før beslutningen: 0 publicerede varer, 93 kladder, 49 i papirkurven. Præcis de 20 varer fra 8/11 og
siderne Cart (23) og Checkout (24) var sat til kladde; de 69 øvrige kladder var plakatserier uden trykvej.
Vejledningen »markér alle og publicér« ville have publiceret alle 93.

Målt 2/12 efter beslutningen: WooCommerce er deaktiveret, men 142 varer, 324 varianter, 7 ordre-pladsholdere,
36 WooCommerce-tabeller og 7 butiks-plugins ligger stadig. Sletningen blev ikke udført (fælde 1). Vejen
tilbage er UpdraftPlus-backuppen `backup_2026-12-02-0052` (database, 5,9 MB).

## 5. Brygguiden.dk: hvad der blev gjort

| Handling | Resultat |
| --- | --- |
| Affiliate-oplysning og `/go/`-knap i 12 artikler uden link | 39 af 39 publicerede har nu et mærket link |
| 14 guides fra batch 2 planlagt | Indlæg 380–393, én om dagen 18.–31. dec. kl. 8 |
| 6 færdige kladder planlagt med affiliate-link | Indlæg 311–316, kl. 14 hver anden dag 3.–13. dec. |
| Roadmappen i brygguiden-repoet | 26 → 29 af 39 punkter (67 → 74 %) |

**Hvorfor 6 af batch 2 ikke blev udrullet:** emnet fandtes allerede live (Chemex, cortado/macchiato, flat
white/latte/cappuccino, mælk til kaffe, kaffe i fryseren, koffeinfri kaffe), så de ville konkurrere med
siden selv om samme søgning. To andre kladder var under repoets krav på 800 ord.

**Målt live:** `/go/`-links svarer 302 til Partner-Ads (partner-id 58095) med KitchenOne, Freehand og
Kaffekoncept. Lighthouse mobil (lab, version 12.6.1): `/kaffekvaern/` 85 (LCP 2,2 s, CLS 0, TBT 460 ms),
forsiden 94 (LCP 1,1 s, CLS 0, TBT 280 ms). `ads.txt` svarer 404.

## 6. Hvad ejeren skal gøre

1. **steamgears.eu:** slet de 7 butiks-plugins under *Plugins* i WP-admin (WooCommerce, Stripe Gateway,
   Gelato, Google for WooCommerce, Pinterest for WooCommerce, Printful, sg-gelato-forward).
2. **brygguiden.dk:** læg en OpenAI-nøgle i AI Engine → Settings; ansøg om AdSense og send udgiver-id'et.
3. **photonsleep.com:** tilføj en Novamira-forbindelse, og læs de 23 artikler igennem.
