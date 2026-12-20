# Dublet-oprydningsliste for alle fire sites — 20. december 2026

**Status:** Klar til udførelse. **Ingen live-ændring er udført.** Denne tur har kun skrevet dokumentet
og eksporteret PDF'en. Alle fire sites står uændret.

**Grundlag:** Grundig dublet-scan 20. december 2026 af alle fire WordPress-sites via offentlig REST
(`/wp-json/wp/v2/posts`, `/pages`) og sitemaps. I alt **346 poster og sider** gennemgået
(steamgears.eu 119 + 24, brygguiden.dk 81 + 21, photonsleep.com 26 + 7, warpstorm.online 56 + 12).
Sitemap-URL'er: **151 / 100 / 37 / 71**. Hver kandidat er kontrolleret for HTTP-status, canonical,
meta robots og om URL'en står i sitemap.

**Rækkefølgen i listen er arbejdsrækkefølgen.** Hvert punkt har et ID fra WordPress-databasen og et
kontrolpunkt, der skal bestå, før næste punkt begynder.

---

## 1. Blokering — hvad der mangler før start

Målt 20. december 2026 i denne sandkasse: der er **ingen skriveadgang** til nogen af de fire sites.

| Kontrol | Resultat |
| --- | --- |
| `https://steamgears.eu/wp-admin/` | Redirecter til `wp-login.php` |
| `~/.config`-tokens (Novamira/MCP) | Findes ikke |
| MCP-/Novamira-miljøvariabler | Ingen sat |
| `.env` i worktreen | Findes ikke |
| `novamira`-CLI | Findes ikke |
| Connected MCP-servere | Ingen WordPress-værktøj (kun GitKraken, gsd, playwright, filesystem-documents, memory, sequential-thinking, context7) |

**Adgangsveje, når ejeren er klar:**

| Site | Dokumenteret vej |
| --- | --- |
| steamgears.eu | AI Engine `/wp-json/mcp/v1/http` eller Novamira OAuth-flow, se [docs/mcp-auth.md](../mcp-auth.md) |
| brygguiden.dk | Novamira `/wp-json/mcp/novamira` + OAuth-flow, se [docs/mcp-auth.md](../mcp-auth.md) |
| photonsleep.com | Ingen opsat vej i repoet — enten wp-admin-login i browseren eller samme Novamira-opsætning som brygguiden |
| warpstorm.online | Ingen opsat vej i repoet — enten wp-admin-login i browseren eller samme Novamira-opsætning som brygguiden |

Enkleste vej til at komme i gang: ejeren logger ind i `wp-admin` for de fire sites i browserpanelet.
Derefter kan agenten arbejde i den allerede åbne session. Alternativet er at opsætte MCP-/Novamira-adgang
for alle fire sites.

---

## 2. Fælles arbejdsrækkefølge (gælder hver site)

Arbejd én site ad gangen, og følg faserne i denne rækkefølge. Skriv ikke redirects, før indholdet er
flettet — ellers peger 301'en på en side der endnu ikke har det færdige indhold.

### Fase 0 — Læs og snapshot før første skrivning

1. Læs listen over poster og sider igen (REST eller MCP). Bekræft at ID'erne stadig findes, og at
   slug og status er som angivet i denne liste.
2. Tag et snapshot af de berørte poster/sider (titel, slug, status, indhold, meta). Gem det uden for
   repoet eller i `reports/` som dateret JSON.
3. **Kontrolpunkt F0:** alle ID'er i listen findes, og snapshottet er gemt. Afviger et ID, stop og
   mål igen — listen er dateret 20/12 2026.

### Fase 1 — Flet indhold på dubletpar (behold-siden får det bedste fra den anden)

For hvert par: læs begge tekster, flet unikke afsnit, links og billeder ind i **behold-siden**, og gem.
Skift ikke URL på behold-siden. Opdatér ikke den anden side endnu.

**Kontrolpunkt F1:** behold-siden indeholder al unik tekst fra begge, har stadig samme slug og svarer 200.
Den anden side er endnu uændret (så den kan bruges til at sammenligne).

### Fase 2 — Redirects og 410

1. **301:** skriv redirect fra den overflødige URL til behold-URL'en (eller det angivne mål).
   Brug én-hop-301, ikke kæder. Redirectet skal være permanent (301), ikke 302.
2. **410:** sæt siden til 410 Gone for de sider der ikke skal have et mål (kun steamgears.eu, se §3).
3. For dubletter der allerede har `noindex, follow`, men stadig står i sitemap: behold `noindex`,
   og lad redirectet pege på den kanoniske side, eller fjern dem fra sitemap som angivet.

**Kontrolpunkt F2:** `curl -sI` (uden browser-UA, se §7) på hver gammel URL giver **én** 301 direkte til
slutmålet (eller 410). Slutmålet svarer **200**. Ingen redirect-kæde over to hop.

### Fase 3 — Opdater interne links

Søg efter gamle slugs i alt publiceret indhold (indlæg, sider, menuer, widgets, blokke). Ret hvert
internt link til behold-URL'en, så brugeren ikke møder en 301.

**Kontrolpunkt F3:** 0 forekomster af de gamle slugs i publiceret indhold på sitet. De gamle URL'er
svarer stadig 301/410 (redirectene er ikke slettet).

### Fase 4 — Sitemap og indeksering

1. Opdater/genindlæs sitemap (WordPress' sitemap eller Rank Math/Yoast efter hvad sitet kører).
2. Fjern 301- og 410-URL'er fra sitemap. `noindex`-sider må ikke stå i sitemap.
3. Tjek at behold-siderne har selv-canonical, `index, follow` og står i sitemap.

**Kontrolpunkt F4:** sitemap indeholder hverken gamle 301/410-URL'er eller `noindex`-URL'er.
Behold-siderne står i sitemap med selv-canonical og `index, follow`.

### Fase 5 — Search Console (kræver ejerens login)

1. Bed om genindlæsning af sitemap og af de ændrede URL'er i Search Console for sitet.
2. Overvåg 404/soft-404 og "Page with redirect"-rapporterne i 14 dage.
3. **Kontrolpunkt F5:** sitemap er genindlæst uden fejl, og der kommer ingen nye 404'er på de gamle
   URL'er.

---

## 3. steamgears.eu

**Sitemap:** `sitemap_index.xml`, 151 URL'er. Alle nedenstående kandidater svarede 200, `index, follow`,
selv-canonical og stod i sitemap ved scanningen.

### 3.1 Flet og 301 (dubletpar — gør i denne rækkefølge)

| # | Overflødig URL (ID) | Behold-URL (ID) | Handling | Kontrolpunkt |
| --- | --- | --- | --- | --- |
| S1 | `/how-to-draw-steampunk-art/` (#2244) | `/how-to-draw-steampunk/` (#2246) | Flet unikt indhold ind i #2246, 301 #2244 → #2246 | #2246 har begge teksters unikke indhold, 200; #2244 giver 301 ét hop |
| S2 | `/what-is-steampunk-art-style/` (#2240) | `/what-is-steampunk-style/` (#2257) | Flet ind i #2257, 301 #2240 → #2257 | Samme som S1 |
| S3 | `/build/weathering/` (side #1217) | `/how-to-weather-props/` (#1341) | Flet unikt sideindhold ind i #1341, 301 side #1217 → #1341 | Side #1217 giver 301 til #1341; #1341 står i sitemap |
| S4 | `/about-steamgears/` (#2453, 51 ord) | `/about/` (#35, 204 ord, linket fra forside/start-here) | Flet eventuel unik tekst ind i side #35, 301 #2453 → `/about/` | `/about/` er linket fra forside og start-here; `/about-steamgears/` giver 301 |

### 3.2 301 til eksisterende anden side (ingen fletning)

| # | URL (ID) | Handling | Mål | Kontrolpunkt |
| --- | --- | --- | --- | --- |
| S5 | `/show-me-a-picture-of-steampunk/` (#2265) | 301 | `/what-is-steampunk-style/` (#2257) | 301 ét hop, mål 200 |
| S6 | `/clock-worksheet-for-beginners/` (#2254) | 301 | `/clock-plans-woodworking-beginners/` (#2252) | 301 ét hop, mål 200 |

### 3.3 410 Gone (off-topic indlæg, skal ikke have et mål)

| # | URL (ID) | Handling | Kontrolpunkt |
| --- | --- | --- | --- |
| S7 | `/dieselpunk-porter-beer-near-me/` (#2261) | 410 | Svarer 410, står ikke i sitemap, ingen interne links peger på den |
| S8 | `/artificed-spare-clockwork-component/` (#2259) | 410 | Samme som S7 |

### 3.4 Kandidater — ikke rettet nu, kun til gennemsyn

Disse er **ikke** med i arbejdsordren. De kræver en beslutning først:

- **Goggles-kluster:** `how-to-make-steampunk-goggles/` (#1349, 19/12, ikke i sitemap),
  `cardboard-foam-steampunk-goggles/` (#2516, 17/12), `diy-steampunk-goggles/` (#10). Tre indlæg om
  samme søgeintention. Afklar om ét skal være hovedside med 301 fra de to andre.
- **Dieselpunk-par:** `what-is-dieselpunk/` (#974) mod `what-is-dieselpunk-genre/` (#2488). Ikke
  bekræftet som dublet ved denne scanning.
- **Bevidst kobling:** `steampunk-industrial-desk-setup/` (#2445) linker til
  `steampunk-desk-setup-ideas/` (#2412) — ikke en dublet.
- **Affiliate-boilerplate:** #2442, #2443 og #2444 deler 66 fælles 8-shingles (ca. 27 %), men kun
  boilerplate. Ikke en dublet.

---

## 4. brygguiden.dk

**Sitemap:** `sitemap_index.xml`, 100 URL'er. Bemærk at to af dubletterne er **sider** (ikke indlæg).

### 4.1 Aktive dubletpar (begge parter `index, follow` og i sitemap)

| # | Overflødig URL (ID) | Behold-URL (ID) | Handling | Kontrolpunkt |
| --- | --- | --- | --- | --- |
| B1 | `/afkalkning-kaffemaskine-med-citronsyre/` (indlæg #576) | `/afkalkning-af-kaffemaskine/` (side #759) | Flet unikt indhold fra #576 ind i #759, 301 #576 → siden #759 | Side #759 200 med begge teksters unikke indhold; #576 giver 301 ét hop |
| B2 | `/abonnement-sammenligner/` (side #539, 272 ord) | `/kaffeabonnement-sammenligner/` (side #756, 989 ord) | Flet unikt fra #539 ind i #756, 301 side #539 → side #756 | Side #756 200; #539 giver 301. Begge er linket sitewide, så opdater menuer/widgets til #756 i fase 3 |

### 4.2 Allerede `noindex, follow` — men står stadig i sitemap

Disse seks er allerede afbødet med `noindex, follow`. De er **ikke** dubletter der mangler et redirect;
de mangler kun at komme ud af sitemap og (valgfrit) at få et redirect til den kanoniske side.
Rør ikke `noindex`-status.

| # | URL | Kanonisk/mål |
| --- | --- | --- |
| B3 | `bitter-kaffe` | `hvorfor-smager-kaffe-sur-eller-bitter` |
| B4 | `cortado-flat-white-cappuccino` | `flat-white-latte-cappuccino` |
| B5 | `vand-til-kaffe` | `vandkvalitet-til-kaffe` |
| B6 | `cold-brew-latte` | `cold-brew` |
| B7 | `kaffekvaern-koebsguide` | `kaffekvaern` |
| B8 | `espressomaskine-begyndere-koebsguide` | `espressomaskine` |

**Kontrolpunkt B3–B8:** URL'erne står ikke længere i sitemap, har fortsat `noindex, follow`, og de
kanoniske mål svarer 200 og står i sitemap. Vælger ejeren 301 i stedet, gælder kontrolpunkt F2.

---

## 5. photonsleep.com

**Sitemap:** `wp-sitemap.xml`, 37 URL'er. Sitet har **ingen `noindex`/canonical-afbødning** på
dubletterne — begge parter er indekseret.

### 5.1 Dubletpar

| # | Overflødig URL (ID) | Behold-URL (ID) | Handling | Kontrolpunkt |
| --- | --- | --- | --- | --- |
| P1 | `/660nm-vs-850nm-red-light-therapy-sleep/` (#149, 297 ord) | `/660nm-vs-850nm/` (#28, 1581 ord) | Flet unik tekst fra #149 ind i #28, 301 #149 → #28 | #28 200 med begge teksters unikke indhold; #149 giver 301 ét hop; #149 ikke i sitemap |
| P2 | `/90-minute-circadian-wind-down-protocol/` (#156, 527 ord) | `/evening-wind-down-protocol/` (#41, 2648 ord) | Flet unik tekst fra #156 ind i #41, 301 #156 → #41 | Samme som P1 |

### 5.2 Undtagelse — ikke en dublet

`best-red-light-therapy-panels-deep-sleep/` (#147) og `best-full-body-red-light-therapy-panels/`
(#148) deler 33 % boilerplate, men dækker forskellige produktsegmenter. **Rør dem ikke.**

---

## 6. warpstorm.online

**Sitemap:** `sitemap_index.xml`, 71 URL'er. Ingen tekstkopier, ens slugs eller ens titler fundet.

### 6.1 Kandidat til fletning

| # | Overflødig URL (ID) | Behold-URL (ID) | Handling | Kontrolpunkt |
| --- | --- | --- | --- | --- |
| W1 | `/miniature-basing-guide/` (#242, 283 ord) | `/how-to-base-miniatures/` (#216, 1701 ord) | Flet unik tekst fra #242 ind i #216, 301 #242 → #216 | #216 200 med begge teksters unikke indhold; #242 giver 301 ét hop og står ikke i sitemap |

### 6.2 Side uden for sitemap

`/dune/` (side #568) er live (200), men står **ikke** i sitemap. Afklar om siden skal indekseres
(læg i sitemap) eller ej (behold uden for sitemap). Ikke en dublet.

---

## 7. Fælder målt ved scanningen

- **WAF svarer 454 på browser-UA.** Almindeligt `curl` med browser-UA mod Simply.com-hostede sider
  giver HTTP 454. Brug `curl -A ''` eller browserens samme-origin fetch. Efterlign ikke en browser.
- **`/wp-sitemap.xml` er en indeksfil.** URL-antal skal tælles i undersitemapsne, ikke i indekset.
- **`/?p=<id>` giver 301.** Læs med `curl -L`, ellers måler man en tom krop.
- **301-kæder.** Skriv redirectet direkte til slutmålet. To hop giver dårligere signal og kan give
  løkker, hvis mål-URL'en selv redirecter.
- **`noindex` + sitemap.** En `noindex`-side i sitemap sender modstridende signaler. Fjern den fra
  sitemap i fase 4.
- **Complianz/Consent Mode** er ikke berørt af disse ændringer. Rør ikke cookiebanner-indstillinger.
- **Cachen.** Efter hver ændring: tjek at siden svarer korrekt både med og uden cache (WordPress-
  cachenavn kan variere pr. site). Ryd kun sitets egen cache, ikke serverkonfigurationen.

---

## 8. Rollback

- **Fletning (fase 1):** gendan den gemte snapshot-fil for den berørte post/side. Indholdet på
  behold-siden kan også gendannes fra WordPress' revisionshistorik.
- **Redirects (fase 2):** slet redirect-reglen i det plugin der håndterer den (Rank Math / Redirection
  eller hvad sitet kører). Den gamle URL svarer så igen 200 (eller 404, hvis indholdet er skjult).
- **410 (fase 2):** fjern 410-reglen; siden bliver 200 igen.
- **Interne links (fase 3):** gendan fra snapshottet eller revisionshistorikken.
- **Rækkefølge ved rollback:** rul altid fase 3 → 2 → 1 tilbage i omvendt rækkefølge, så ingen
  redirect peger på noget der er rullet tilbage.

---

## 9. Sådan gentages scanningen

Læsende kald, ingen credential og ingen browser-UA:

```bash
# indlæg og sider pr. site (eksempel steamgears.eu; gentag pr. site med egne URL'er)
curl -sA '' 'https://steamgears.eu/wp-json/wp/v2/posts?per_page=100&page=1&_fields=id,slug,status,link,title,modified'
curl -sA '' 'https://steamgears.eu/wp-json/wp/v2/pages?per_page=100&page=1&_fields=id,slug,status,link,title,modified'

# sitemaps
curl -sA '' 'https://steamgears.eu/sitemap_index.xml'
curl -sA '' 'https://photonsleep.com/wp-sitemap.xml'
curl -sA '' 'https://brygguiden.dk/sitemap_index.xml'
curl -sA '' 'https://warpstorm.online/sitemap_index.xml'

# kontrol af en URL efter ændring: status og Location
curl -sI -A '' 'https://steamgears.eu/show-me-a-picture-of-steampunk/' | head -5
```

Genkør hele scanningen før fase 0, hvis mere end et par dage er gået, eller hvis der er publiceret
nye indlæg siden 20. december 2026.

---

## 10. Samlet tæller

| Site | Poster + sider scannet | Sitemap-URL'er | Flet + 301 | 301 | 410 | Allerede `noindex` (kun sitemap) | Kandidater |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| steamgears.eu | 119 + 24 | 151 | 4 | 2 | 2 | 0 | 3 grupper |
| brygguiden.dk | 81 + 21 | 100 | 2 | 0 | 0 | 6 | 0 |
| photonsleep.com | 26 + 7 | 37 | 2 | 0 | 0 | 0 | 0 |
| warpstorm.online | 56 + 12 | 71 | 1 | 0 | 0 | 0 | 0 |
| **I alt** | **346** | **359** | **9** | **2** | **2** | **6** | **3 grupper** |

Alle tal er fra scanningen 20. december 2026. Ingen live-ændring er udført, og ingen procentsats i
projektstatus er flyttet ved dette pas.
