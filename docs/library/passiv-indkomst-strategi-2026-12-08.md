# Passiv indkomst på steamgears.eu — datadrevet strategi og modelvalg (2026-12-08)

**Formål:** At afdække den mest optimale måde at udnytte domænet `steamgears.eu` til passiv indkomst efter ejerens beslutning 2/12 2026 om at lukke webshoppen. Rapporten kombinerer **friske førstehåndsmålinger fra det levende site 8/12 2026** (via Novamira CLI og WP REST) med verificerede 2026-satser og adgangskrav fra annonce-, affiliate- og digitalprodukt-platforme. Ingen live-ændringer er foretaget i dette pas.

---

## 1. Hovedkonklusion

Den mest optimale passive indkomstmodel for `steamgears.eu` er **ikke** en ren reklameblog og **ikke** et rent Amazon-kostumesite, men en **tre-lags "Maker & Aesthetic Media-hub"** bygget på det eksisterende indhold:

1. **Lag 1 — Helårs- og high-ticket affiliate (indtægt fra første relevante klik):** Skift fra 0 affiliate-links i dag til et fokuseret 4-netværks-setup (**Awin** til Etsy, Bambu Lab, EMP og Punk Design; **Amazon Associates** med geo-routing via OneLink/Geniuslink; **Impact/direkte** til ROKR, UGEARS, Elegoo og xTool; **Bookshop.org** til bøger). Udvid indholdet fra sæsonprægede Halloween-kostumer til fire helårs-, høj-AOV-søjler, der matcher domænenavnet `steamgears`: **mekaniske 3D-modeller/puslespil**, **maker-værktøj (3D-print, laser, læder/EVA-foam)**, **dark academia/steampunk indretning, ure og bøger**, samt de stærkeste eksisterende **DIY-kostumeguides**.
2. **Lag 2 — Programmatiske display-annoncer (passiv skalering med trafik):** Kør **Google AdSense** først (efter kvalitetsoprydning), installér **Mediavine Grow** med det samme for at starte 30-dages-tælleren, og opgradér til **Journey by Mediavine** ved den nye 2026-grænse på **1.000 Tier-1 sessioner/30 dage** (US/CA/UK/AU) — og videre til **Raptive** ved **25.000 sidevisninger/md**.
3. **Lag 3 — Digitale DIY-skabeloner og printables via Merchant of Record (højeste margin, nul lager/momsbøvl):** Omdan de 2 eksisterende gratis PDF-sider til rigtig e-mail-opsamling, og sælg 2–4 gennemprøvede digitale pakker (EVA-foam/pap-mønstre, laser-cut SVG-tandhjul, printable wall art) via **Lemon Squeezy** (Merchant of Record håndterer EU/UK/US-moms automatisk) eller **Etsy Digital**.

**Afgørende forudsætning før vækst:** Sitet har i dag **0 kr./md i aktiv monetisering**, **0 affiliate-links i 62 indlæg**, **17 `/go/`-links der ender på forsiden**, og **alvorlig indholdsstøj fra en AI-batch 29.–30/11** (bl.a. en artikel om amerikansk øl og en fejlfortolket videospil-genstand) samt **7 forældede butikssider**. Oprydning i uge 1 er vigtigere end at skrive én eneste ny artikel — både for Googles kvalitetsvurdering og for at få AdSense godkendt.

---

## 2. Verificeret nul-punkt — målt live på steamgears.eu (8/12 2026)

Alle tal i tabellen er hentet direkte fra det levende site 8/12 2026 via Novamira CLI (read-only) og offentlig WordPress REST.

| Område | Målt tilstand 8/12 2026 | Konsekvens for passiv indkomst |
| --- | --- | --- |
| Publiceret indhold | **62 indlæg** (median 1.649 ord, min. 543, maks. 2.370) og **30 sider** (`post-sitemap.xml`: 62, `page-sitemap.xml`: 28) | Stort grundlag, men spredt kvalitet og overlappende emner |
| Affiliate-links i indlæg | **0 af 62 indlæg** har Amazon- eller andre affiliate-links; kun 4 sociale domæner (`facebook`, `pinterest`, `instagram`, `youtube`, 19 gange hver) findes som eksterne links | **0 kr. i affiliate-indtægt**, selv om `Affiliate Disclosure` (ID 2078) lover Amazon Associates-links |
| `/go/`-redirects | **17 links i 9 indlæg**; `/go/2/` omdirigerer `302 → https://steamgears.eu/` | Alle købsklare klik fra de 9 indlæg smides tilbage på forsiden |
| Display-annoncer (AdSense) | Site Kit har `adsense` aktivt (`pub-3051998776166018`) og `ads.txt` (ID 623) oprettet 8/12, men **`accountStatus: client-getting-ready`**, **`siteStatus: getting-ready`**, `siteSetupComplete: false` | **0 kr. i annonceindtægt**; godkendelse risikerer afslag uden oprydning i off-topic- og butikssider |
| Reader Revenue Manager | Aktivt i Site Kit, men `ONBOARDING_ACTION_REQUIRED`, `paymentOption: noPayment` | Ubrugt modul uden indtægt |
| Lead-magnets & e-mail | 2 live PDF-sider (`/free-starter-kit/`, `/free-steampunk-thrifting-hacks/`), begge markeret «no sign-up required» | **0 e-mails opsamlet** trods færdige PDF-ressourcer |
| Organisk trafik (GSC / Rank Math) | 18/10–14/11 (Halloween-vindue): **20 klik / 789 visninger / CTR 2,53 %**. Seneste 30 dage (Rank Math pr. 8/12): **1 synligt søgeords-klik** (`steampunk costume ideas`, 26 visninger, pos. 17); enkelte top-10-placeringer med 0 klik (`diy goggles` pos. 1, `steampunk aviator goggles` pos. 1, `how to make steampunk goggles out of cardboard` pos. 2, `best steampunk novels` pos. 4, `inventor outfit` pos. 8) | Ekstrem sæsonafhængighed omkring Halloween + for lav CTR på side 1/2 |
| Sociale kanaler (Autopilot 7.109.0) | 3 friske RSS-feeds (`facebook`, `instagram`, `pinterest`: 20 poster hver, alder 0 dage), men **0 målte analytics-rækker** på alle 6 kanaler | Trafikmotoren mangler direkte Pinterest-token (`boards:read` / `pins:write`) og effektmåling |
| Forældede butiksrester | **7 publicerede butikssider** (`returns`, `shipping`, `right-of-withdrawal`, `size-guide`, `delivery`, `terms`, `refund_returns`), t-shirt-indlægget `curiosities-vol-3-live`, 107 aktive redirects (flere til tom `/shop/`), 7 deaktiverede WC-plugins + **TikTok for WooCommerce stadig aktivt** | Skader troværdighed, crawl-budget, AdSense-gennemgang og ydeevne |
| Off-topic & kannibalisering | Batch 29.–30/11 indeholder **4 fejlskudte AI-indlæg** (`dieselpunk-porter-beer-near-me`, `artificed-spare-clockwork-component`, `show-me-a-picture-of-steampunk`, `clock-worksheet-for-beginners`) samt flere næsten-dubletter (`how-to-draw-steampunk` vs. `how-to-draw-steampunk-art`, `what-is-steampunk-style` vs. `what-is-steampunk-art-style`, `how-to-weather-props` vs. `/build/weathering/`) | Direkte risiko for Google Helpful Content-/kvalitetsnedgradering og intern konkurrence |

---

## 3. Domænets strukturelle vilkår: styrker og begrænsninger

### 3.1 `.eu`-domænet er IKKE låst til Europa i Google Search
En udbredt bekymring for et engelsksproget `.eu`-domæne er, om Google begrænser synligheden i USA, Storbritannien, Canada og Australien (Tier-1 markederne med de højeste annonce-RPM'er). Google Search Centrals officielle dokumentation (*Managing Multi-Regional and Multilingual Sites*) fastslår det modsatte:

> «Generic regional top-level domains: Although these domains are associated with a geographical region, they are generally treated as generic top-level domains (much like `.com` or `.org`): `.eu`, `.asia`.»

**Strategisk konsekvens:** `steamgears.eu` behøver **ikke** at flyttes til et `.com`-domæne for at ranke i USA og UK. Til gengæld må sitet ikke sende modstridende geo-signaler — gamle danske fragt-/DKK-sider og en dansk butiksadresse bør fjernes eller erstattes af international engelsk redaktionel praksis (USD/EUR-intervaller og geo-routede affiliate-links).

### 3.2 Domænenavnet afgrænser nichen — men bredere end kostumer
Navnet `steamgears` rummer både **steampunk-æstetik** og **mekaniske tandhjul/grej**. Det giver høj tematisk sammenhæng inden for:

- Mekaniske byggesæt og 3D-puslespil (tandhjul, ure, luftskibe, lokomotiver)
- Cosplay, DIY-props, 3D-print og lasercutting
- Retrofuturistisk/dark academia hjemmeindretning, belysning, lommeure og litteratur

Omvendt ville det udvande domænets troværdighed at bruge det til helt urelaterede nicher (fx generisk tech eller økonomi).

### 3.3 Sæsonfælden ved ren kostume-strategi
GSC-tallene bekræfter mønsteret: synligheden toppede op til Halloween (oktober–midt november) og faldt derefter kraftigt. Et indholdssite, der næsten udelukkende handler om kostumer, har 9–10 sløve måneder om året. **Løsningen er ikke at opgive kostumerne** — de er gode til Q3/Q4-toppe og Pinterest — men at bygge helårs- og julegave-søjler ved siden af.

---

## 4. Sammenligning af 5 passive indkomstmodeller for steamgears.eu

| Model | Passivitet (efter opsætning) | Tid til første krone | Realistisk RPM pr. 1.000 besøg | Sæson-robusthed | Dom for steamgears.eu |
| --- | --- | --- | --- | --- | --- |
| **A. Hybrid Media-hub (Affiliate + Display + Digitale MoR-pakker)** | Høj (80–90 % automatiserbar) | 2–6 uger (affiliate) / 3–6 md. (Journey) | **$25–$75+** (kombineret) | **Høj** (4 helårs-søjler + Q4-peak) | **ANBEFALET VINDER** |
| **B. Kun display-annoncer (AdSense → Journey → Raptive)** | Meget høj (95 %) | 6–18 måneder | $3–$6 (AdSense) / $12–$35 (Journey/Raptive) | Middel | For langsom alene; skal være **Lag 2** |
| **C. Kun Amazon-/kostume-affiliate** | Høj (85 %) | 2–6 uger | $8–$20 (lav 3–4,5 % sats, 24 t cookie) | Lav (Halloween-tung) | For sårbar over for Google-opdateringer og sæson |
| **D. Kun digitale produkter (skabeloner/printables)** | Middel–høj (kræver skabelon-kvalitet) | 1–3 måneder (via Etsy + blog) | $15–$60 (ved målrettet DIY-trafik) | Middel–høj | Stærk som **Lag 3**, men kræver trafikmotor først |
| **E. Domænesalg / parkering / fuldt nicheskift** | — | — | Nær 0 (lav DA, <30 klik/md.) | — | Dårlig udnyttelse af de 62 indlæg og Autopilot-stacken |

---

## 5. Den anbefalede 3-lags indtjeningsarkitektur (Model A)

### Lag 1: Helårs- og high-ticket affiliate-stak (2026-satser)

I stedet for kun at linke til billige Halloween-briller ($15 × 4 % = $0,60 pr. salg) bør sitet prioritere programmer med enten **høj ordreværdi (AOV)**, **høj kommission (7–15 %)** eller **30 dages cookie**:

| Indholdssøjle | Primære programmer / netværk (2026) | Vejledende sats & cookie | Typisk ordreværdi | Hvorfor den passer til steamgears.eu |
| --- | --- | --- | --- | --- |
| **1. Mekaniske 3D-modeller & byggesæt** (ny helårs- + Q4-søjle) | **ROKR** (Impact), **Robotime** (direkte), **UGEARS** (FlexOffers), Amazon | **7 %** (ROKR), **10 %** (Robotime), 3–4 % (Amazon) | $40–$250 | 100 % match med tandhjul/clockwork; kæmpe julegave- og helårsefterspørgsel |
| **2. Maker-værktøj til cosplay & props** (højeste kr./salg) | **Bambu Lab** (Awin), **Elegoo** (Awin/Impact), **Anycubic** (direkte), **xTool** (direkte/EU) | **5 %** (Bambu/Elegoo), **3–8 %** (xTool) | $300–$1.500 | Én 3D-printer eller lasercutter giver **$15–$100+ i kommission**; bygger direkte videre på `3d-print-steampunk-parts` |
| **3. Håndlavede kostumer, ure & alternativ mode** | **Etsy** (Awin), **EMP** (Awin EU/UK/DK), **Punk Design** (Awin) | **~4 % / 30d** (Etsy), **7 % nye / 4 % eks.** (EMP) | $35–$220 | Perfekt til eksisterende kostume-, korset-, hatte- og smykkeguides; dækker EU-læsere |
| **4. Dark academia indretning, bøger & daglig gear** | **Bookshop.org** (bøger), **Amazon Associates** (US/UK/DE via **OneLink** eller **Geniuslink**) | **10–15 %** (Bookshop.org), **3–4,5 %** (Amazon) | $15–$180 | Gør `best-steampunk-books` og væg-/indretningssiderne direkte indtægtsgivende |

**Vigtig teknisk detalje for `.eu`:** Brug **Amazon OneLink** (gratis) fra start og skift til **Geniuslink**, når udgående klik passerer ~1.000/md. Uden geo-routing mister et globalt engelsksproget site 40–60 % af Amazon-provisionen, fordi europæiske eller amerikanske læsere lander i den forkerte butik.

### Lag 2: Programmatisk annoncetrappestige (2026-krav)

Display-annoncerne skal planlægges som en tretrins-raket, fordi adgangskravene ændrede sig markant i 2025–2026:

1. **0–1.000 Tier-1 sessioner/md — Google AdSense (allerede påbegyndt):** Fuldfør opsætningen efter uge 1's indholdsoprydning. Forvent beskedent afkast (~$2–$6 RPM), men brug fasen til at etablere ren compliance (Complianz EU-samtykke + `ads.txt` + nul policy-fejl).
2. **1.000+ Tier-1 sessioner/30 dage — Journey by Mediavine:** Kravet er i 2026 sænket til **1.000 sessioner på 30 dage fra US, CA, UK eller AU** plus mindst 30 dages historik med Mediavines gratis **Grow**-plugin (og ~4 måneders domænealder). Revenue share er 70 % (Net 65). Installér **Grow allerede nu**, så tælleren løber med fra dag 1, og brug Grows indbyggede bogmærke-/subscribe-funktioner.
3. **25.000+ sidevisninger/md — Raptive (eller fuld Mediavine ved $5.000/år ad revenue):** Raptive har sænket indgangskravet fra 100.000 til **25.000 sidevisninger/md** (Net 45) og rapporterer i mange hobby-/livsstilsnicher markant højere RPM ($20–$35+ i gennemsnit på tværs af netværket, med kraftig Q4-top).

### Lag 3: Digitale produkter og e-mail-loop (nul logistik, nul EU-moms-administration)

Da webshoppen med fysiske varer blev lukket 2/12, må digitale produkter **ikke** genindføre WooCommerce, manuel EU-OSS-moms eller kundeservice-tung drift.

- **Platformvalg:** Brug **Lemon Squeezy** (5 % + $0,50, **Merchant of Record** — de står juridisk som sælger og indberetter EU/UK/US-moms automatisk) koblet med rene købsknapper fra WordPress. Som supplement kan samme filer lægges på **Etsy Digital** (håndterer også moms + giver gratis markedsplads-søgning).
- **Dokumenteret efterspørgsel:** På Etsy sælger digitale steampunk-skabeloner (EVA-foam maske-/goggle-mønstre, sy- og lædermønstre, printable junk-journal/ephemera-pakker) typisk til **$6–$16** med hundredvis til over 1.500 favoritter pr. enkeltlisting.
- **Konkrete 1. generations-produkter til `steamgears.eu`:**
  1. *Printable Steampunk Goggles & Mask EVA-Foam Pattern Pack (A4 + US Letter PDF)* — linkes direkte fra `diy-steampunk-goggles` og `steampunk-cosplay-on-a-budget`.
  2. *Clockwork Gears & Dial SVG/DXF Laser-Cut Bundle* — linkes fra `clock-plans-woodworking-beginners`, `3d-print-steampunk-parts` og `steampunk-wall-decor-diy`.
  3. *Dark Academia & Victorian Blueprint Printable Wall Art Set (12 højtopløselige filer)* — genbruger hele det visuelle plakat- og rebrand-arbejde uden tryk-, fragt- eller Gelato-omkostninger.
- **E-mail-opsamling på eksisterende sider:** Sæt en letvægts e-mail-formular (fx Brevo/MailerLite/Kit gratis tier) på `/free-starter-kit/` og `/free-steampunk-thrifting-hacks/`, efterfulgt af en **4-mails evergreen velkomstserie** (100 % passiv efter opsætning) der fører til de mest indtægtsgivende guides og digitale pakker.

---

## 6. Trafikmotoren: Pinterest + SEO-oprydning slår nye AI-artikler

At producere flere tilfældige artikler er **den forkerte håndtag** i dag. Det viser dataene fra 29.–30/11 tydeligt: volumen skabte off-topic støj og kannibalisering, ikke trafik.

1. **Pinterest som primær Tier-1 trafikaccelerator (60–90 dage):**
   - Steampunk-outfits, DIY-props, mekaniske 3D-modeller og dark academia-indretning er kernekategorier på Pinterest, hvor brugerbasen er tungt vægtet mod **US/UK/CA** — præcis den trafik, der åbner **Journey by Mediavine** og konverterer på Etsy/Amazon/ROKR.
   - `Steamgears Autopilot` (7.109.0) har allerede både RSS-feeds og direkte Pinterest-publicering bygget. Luk ejer-blokeringen på Pinterest-tokenet (`boards:read` + `pins:write`), opret 6–8 søgeordsnavngivne boards (fx *Steampunk Costume Ideas*, *DIY Steampunk Props & Goggles*, *Mechanical Wooden Models*, *Dark Academia Home Decor*), og publicér 3–5 vertikale 2:3-pins dagligt mod de 20 vigtigste indlæg.
2. **Kirurgisk SEO-oprydning på eksisterende 62 indlæg (2–6 uger):**
   - **Afpublicér / 301-redirect fejlskud:** `dieselpunk-porter-beer-near-me` (410/slet), `artificed-spare-clockwork-component` (410/slet), `show-me-a-picture-of-steampunk` (301 → `what-is-steampunk-style`), `clock-worksheet-for-beginners` (301 → `clock-plans-woodworking-beginners`), `curiosities-vol-3-live` (301 → `/inspiration/`).
   - **Fjern de 7 døde butikssider** (`returns`, `shipping`, `right-of-withdrawal`, `size-guide`, `delivery`, `terms`, `refund_returns`) fra sitemap/publicering og ryd `Affiliate Disclosure` for henvisninger til egne plakater.
   - **Konsolidér dubletter:** Flet `how-to-draw-steampunk-art` ind i `how-to-draw-steampunk`; flet `what-is-steampunk-art-style` ind i `what-is-steampunk-style`; afklar roller mellem `how-to-weather-props` og `/build/weathering/`.
   - **CTR-løft på målte top-15-søgeord:** Opdatér titler, meta og indledninger på `/steampunk-costume-ideas/`, `/steampunk-mad-scientist-costume/`, `/diy-steampunk-goggles/` og `/best-steampunk-books/`.
3. **Målrettet nyt indhold (kun høj-kommercielle helårs-emner):** Skriv først nye artikler, når oprydning og affiliate-links er live — og kun til de nye high-ticket-søjler (fx *Best Mechanical Wooden Model Kits for Adults (UGEARS vs. ROKR)*, *Best 3D Printers for Cosplay Props & Steampunk Gears*, *Best Skeleton Pocket Watches Under $200*, *Dark Academia Desk & Copper Lighting Setup Guide*).

---

## 7. Realistiske indtjeningsscenarier (antagelser eksplicit angivet)

Tallene nedenfor er **modelskøn**, ikke løfter. De bygger på konservative 2026-intervaller (display RPM $4–$6 for AdSense, $12–$20 for Journey, $20–$35 for Raptive/Mediavine; 2–3 % klikrate på affiliate-bokse; 4–6 % købskonvertering; 0,15–0,25 % digitalprodukt-konvertering på DIY-besøg; kurs 7,0 DKK/USD).

| Scenarie & horisont | Trafik (md.) | Display-annoncer | Affiliate (blandet + high-ticket) | Digitale pakker (MoR netto) | Samlet skøn (USD / DKK pr. md.) |
| --- | --- | ---: | ---: | ---: | --- |
| **1. Validering (Dag 90)** (AdSense + Affiliate + Pinterest i gang) | 1.500 sessioner | $6–$15 | $15–$50 | $0–$14 | **$21–$79/md.** (~150–550 kr.) |
| **2. Vækst (Md. 6–12)** (Journey aktiv + 4 søjler + e-mail) | 10.000 sessioner (~15k PV) | $120–$200 | $100–$300 | $80–$180 | **$300–$680/md.** (~2.100–4.750 kr.) |
| **3. Modent aktiv (Md. 12–24)** (Raptive/Mediavine + fuld stak) | 25.000–40.000 PV | $500–$1.400 | $350–$900 | $250–$700 | **$1.100–$3.000/md.** (~7.700–21.000 kr.) |

**Portefølje-realitet (ærlig sammenligning med `brygguiden.dk`):** Et dansk affiliate-site i en købstung kategori (`brygguiden.dk`) har kortere vej til første affiliate-salg pr. 1.000 danske søgninger. Til gengæld har `steamgears.eu` på engelsk et **langt højere display-ad- og digitalprodukt-loft** (Tier-1 RPM + globalt marked + Pinterest-skalering), så de to domæner supplerer hinanden godt i en samlet passiv portefølje.

---

## 8. Prioriteret 90-dages eksekveringsplan

| Fase | Tid | Agenten udfører (over Novamira) | Ejeren udfører (konti/godkendelser) | Målelig gate |
| --- | --- | --- | --- | --- |
| **0. Oprydning & compliance** | Uge 1 | Afpublicér/410/301 de 4 off-topic AI-indlæg + `curiosities-vol-3-live` + de 7 gamle butikssider; konsolidér 3 dublet-par; ret `Affiliate Disclosure`; fjern/omdirigér de 17 døde `/go/`-links | Slet de 7 deaktiverede WC-plugins + `TikTok for WooCommerce` i WP-admin; gennemfør AdSense-tjek i Site Kit efter oprydning | 0 off-topic AI-sider, 0 gamle butikssider i sitemap, 0 døde `/go/`-links |
| **1. Tænd Lag 1 & Grow** | Uge 2–4 | Indsæt mærkede affiliate-produktbokse i de 15 vigtigste indlæg; byg central `/go/`-styring; sæt e-mail-formular + 4-mails velkomstserie på de 2 gratis PDF-sider; installér Mediavine Grow | Opret **Awin** (Etsy, Bambu Lab, EMP, Punk Design), **Amazon Associates** (US/UK/DE + OneLink), **Impact** (ROKR, Elegoo) og **Bookshop.org** | ≥ 15 artikler med aktive affiliate-links, Grow aktivt, første e-mail-tilmeldinger |
| **2. Helårs-søjler & Pinterest** | Md. 2 | Skriv 10–12 høj-værdi helårsguides (UGEARS/ROKR, 3D-print/laser til props, skeleture, dark academia lighting/desk); klargør 2:3-pin-skabeloner og boards | Genforbind Pinterest med `boards:read` + `pins:write` (eller bekræft Publer-flow + analytics) | 3–5 pins/dag live, 10+ high-ticket guides publiceret, stigende Tier-1 sessioner |
| **3. Lag 3 (MoR) & Journey** | Md. 3 | Integrér købsknapper til 2–3 digitale PDF/SVG-pakker i top-DIY-guider og velkomst-e-mails; 90-dages gennemgang af EPC pr. søjle | Opret **Lemon Squeezy**-konto (MoR) + evt. Etsy Digital; ansøg **Journey by Mediavine** ved ≥ 1.000 Tier-1 sessioner/30 d | Første digitale salg, ≥ 1.000 Tier-1 sessioner/md. eller datadrevet pivot mod bedste søjle |

---

## 9. Risici, fælder og forbehold

1. **AI-indhold uden redaktionel gate:** Batch-publiceringen 29.–30/11 beviste, at ufiltreret søgeords-generering skaber absurde sider (`dieselpunk-porter-beer-near-me`, `artificed-spare-clockwork-component`). Slå fuldautomatisk artikelpublicering fra uden emnegodkendelse.
2. **Amazon Associates 180-dages krav:** Amazon lukker nye konti, der ikke har mindst **3 kvalificerede salg inden for 180 dage**. Sæt først Amazon-links live, når oprydning + Pinterest-trafik er startet, og prioritér sider med direkte købsintention (bøger, modeller, værktøj, goggles).
3. **AdSense-afslag på "thin/unhelpful content":** Ansøg ikke om fornyet gennemgang, før de 4 off-topic indlæg, dubletterne og de 7 døde butikssider er fjernet.
4. **Hvad der ikke er målt i dette pas:** Live GA4-trafik fordelt på lande (US/UK/EU-andel), domæneautoritet/backlink-profil (Ahrefs/Semrush) og faktisk klikrate i Publer/Pinterest. Landefordelingen i GA4 bør trækkes som første tjek i Fase 1, før OneLink-landene opsættes.

---

## 10. Kilder

- **Førstehåndsmålinger på `steamgears.eu` (8/12 2026):** Novamira CLI (`rank-math/get-sitemap-status`, `rank-math/get-link-report`, `rank-math/get-top-keywords`, `rank-math/get-redirections`, `steamgears-autopilot/channel-health`, `steamgears-autopilot/list-plugins`, `steamgears-autopilot/site-health`, `steamgears-tools/list-posts`, `steamgears-tools/get-post`, `steamgears-tools/get-option`) samt `/wp-json/wp/v2/posts?per_page=100`.
- **Projektets egne dokumenter:** [`passive-income-og-novamira-2026-12-02.md`](passive-income-og-novamira-2026-12-02.md), [`organisk-trafik-2026-11-29.md`](organisk-trafik-2026-11-29.md), [`gsc-seo-growth-plan-2026-11-17.md`](gsc-seo-growth-plan-2026-11-17.md), [`affiliate-niche-plan-2026-11-12.md`](affiliate-niche-plan-2026-11-12.md).
- **Eksterne 2026-kilder (verificeret 8/12 2026):**
  - Google Search Central — *Managing Multi-Regional and Multilingual Sites* (`.eu` behandles som generisk regional gTLD).
  - Mediavine / Journey & Raptive 2026-krav — *Outrank* (okt. 2026) og *Productive Blogging* (jan./nov. 2026): Journey 1.000 Tier-1 sessioner/30 d + Grow 30 d; Raptive 25.000 PV/md.; fuld Mediavine $5.000/år ad revenue.
  - Affiliate-satser 2026 — Awin (Etsy ~4 % / 30 d cookie, Bambu Lab ~5 %, EMP 7 % nye / 4 % eksisterende, Punk Design), Impact/ROKR (7 %), Robotime (10 %), xTool (3–8 %), Bookshop.org (10–15 %), Amazon Associates Standard Commission Income Statement (US/UK/DE, 2026).
  - Merchant of Record / digitale produkter 2026 — Lemon Squeezy (5 % + $0,50 inkl. global VAT/moms) vs. Gumroad (10 % + betalingsgebyr) samt Etsy digitale steampunk-skabeloner ($6–$16).
