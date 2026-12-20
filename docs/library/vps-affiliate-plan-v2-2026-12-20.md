# VPS Guide & Affiliate Projekt — Strategi, datagrundlag og eksekveringsplan (v2)

**Status:** Revideret plan, 20. december 2026 · **Version:** 2.0 · **Indholdssprog:** engelsk · **Plansprog:** dansk

**Formål:** Planen samler valgene for et engelsksproget autoritets-site og en ansigtsløs YouTube-kanal inden for VPS, self-hosting og SaaS-besparelser: målgruppe, sprog, arkitektur, affiliate-portefølje, YouTube-tragt, økonomimodel, realistisk tidsplan, compliance og de første fem "pengesider".

**Grundlag:** Version 1 af planen ("VPS Guide & Affiliate Projekt – Strategi & Køreplan", december 2026) plus kontrol af udvalgte fakta i december 2026 mod udbydernes egne vilkår, Googles og YouTubes politikker og Forbrugerombudsmandens praksis. Kilderne står i bilag B. Kun v1-PDF'en var vedhæftet i denne runde; en eventuel anden kilde-PDF er ikke indarbejdet.

**Hvad er nyt i v2:**

- Fem faktuelle rettelser (Hostinger, Hetzner, Kinsta, YouTube AI-mærkning, Vultr) — samlet i bilag A.
- Nyt afsnit 6: Økonomimodel med mål for dag 30/60/90 og beslutningsporte.
- Nyt afsnit 7: Realistisk tidsplan for én person (1 pakke om ugen i starten; 25–30 artikler flyttet til dag 91–150).
- Nyt afsnit 8: Krav til affiliate-disclosure og cookie-samtykke med konkrete tekster og tjekliste.
- Nyt afsnit 9: Risici og modforholdsregler.
- Rettet affiliate-tabel med godkendelse og udbetalingsgrænser; $ i titler for et globalt publikum; forbehold om markedsnøgletal.

**Sådan læses tallene:** Beløb i DKK er omregnet groft (1 USD ≈ 6,8–7,0 DKK; 1 EUR ≈ 7,5 DKK). Alle provisionssatser og priser er tjekket i december 2026 og ændrer sig ofte — bekræft altid på udbyderens egen side ved tilmelding og hvert kvartal. Markedsnøgletal fra leverandørrapporter og blogs er retningsgivende, ikke facit.

---

## 1. Målgruppe (databaseret valg)

**Primær målgruppe:** Små virksomhedsejere, freelancere, små bureauer og AI/no-code-brugere, som har et konkret økonomisk eller praktisk incitament til at købe en VPS:

- **SaaS-besparelser:** Vil spare penge på dyre månedlige abonnementer (Zapier, Make, n8n Cloud, Google Photos, ChatGPT Team, Adobe) ved at self-hoste open-source-alternativer på en billig VPS.
- **Opgradering fra delt hosting:** Vil flytte langsomme WordPress/WooCommerce-sider fra delt webhotel over på en hurtig VPS eller managed VPS.
- **Nul teknisk bøvl:** Efterspørger 100 % gennemprøvede copy-paste-guides og klare videoer uden at være Linux-ekspert.

**Præcisering fra evalueringen:** Den realistiske kernekøber er "semi-teknisk" — kan følge trin og kopiere kommandoer, men vil ikke lære Linux. "Ikke-teknisk" er for bredt; mange i den gruppe ser slet ikke terminalvideoer. Al kommunikation skal derfor undgå jargon og vise præcis, hvad der skrives hvor.

**Datagrundlag (fra v1, ikke uafhængigt efterprøvet her):**

- AccuWeb Hosting (VPS Trends 2026): 31 % af alle VPS-brugere er små virksomhedsejere og freelancere; 27 % af nuværende ikke-VPS-brugere planlægger at opgradere inden for 1 år; managed VPS udgør 68,4 % af omsætningen (+16,5 % årligt); 15 % af virksomheder bruger nu VPS til AI-opgaver.
- CloudLinux & WebPros (Web Hosting Trends Report 2026, 446 udbydere): 26 % af hostingudbyderne peger på VPS og dedikeret hosting som deres største vækstmulighed; 34 % ser kundeuddannelse i værdien af VPS som en af deres største udfordringer.
- Fortune Business Insights (2026–2034): Det globale webhostingmarked når $178,76 mia. i 2026, og SMV'er tegner sig for 50,18 % af efterspørgslen på cloud-baseret hosting.

**Bevidste fravalg (uændret):** Hardcore Linux-udviklere (bruger egen viden og dokumentation og køber ofte billige servere uden affiliate-udbetaling) samt unge gamere (lavere betalingsvilje og høj opsigelsesrate efter 1–2 måneder).

## 2. Sprogbeslutning: 100 % engelsk

Projektet bygges 100 % på engelsk rettet mod et globalt publikum (USA, UK, Australien samt Nordeuropa). Videoerne produceres uden dansk stemme eller ansigt, og data peger entydigt på engelsk:

| Kilde (fra v1) | Nøgletal og strategisk betydning |
| --- | --- |
| Grand View Research og Fortune Business Insights (2026) | Globalt webhostingmarked: $173,1–178,8 mia. Nordamerika står alene for 41–44,3 % ($72,9 mia., heraf $64,9 mia. i USA) mod hele Europa på $49,8 mia. |
| Cognitive Market Research, eMarketer og PMA (2025–2026) | Globalt affiliate-marked: ca. $18,4–18,5 mia., hvor Nordamerika står for ca. 40 % ($12–13,6 mia. årligt i USA). |
| W3Techs (dec. 2026) og Ethnologue (2025/2026) | Engelsk har 1,5 mia. brugere og udgør 49,4 % af alle hjemmesider mod 0,4 % for dansk. |
| EF English Proficiency Index (2026, 2,3 mio. testede) | Danmark nr. 3 i verden (score 612), Sverige 1, Østrig 2, Tyskland 4, Holland 5. Teknisk interesserede europæere søger alligevel på engelsk. |
| MilX, AIR Media-Tech og LenosTube (2025–2026) | Engelsk YouTube-indhold: ca. 60 % højere annonceværdi pr. 1.000 visninger ($10,26 CPM / $5,64 RPM på engelsk mod $6,38 / $3,51 på dansk; USA $14,67 mod DK $9,13). |

**Forbehold:** RPM-tallene kommer fra brancheblogs og estimatorer, ikke fra Googles officielle tal. De er retningsgivende. Beslutningen står dog fast: engelsk er rigtigt for et globalt publikum.

## 3. Arkitektur: 1 autoritets-site (ikke 12–25 små sites)

Alt indhold samles på ét stærkt .com-domæne koblet til én YouTube-kanal:

- **Topical Authority Study (Graphite/theStacc, juli 2026 — 332 URL'er, 300+ SEOs, via v1):** 88 % af SEO-eksperterne vurderer tematisk autoritet som meget vigtigt. Domæner med høj tematisk dybde når 5.000 sidevisninger ca. 20 dage hurtigere. Minimumstærsklen for ranking-løft er 25–30 tæt internt linkede artikler på ét domæne.
- **Googles spam-politikker (verificeret december 2026):** "Creating multiple sites to hide the scaled nature of the content" og "thin affiliation" er eksplicitte brud på politikken for scaled content abuse og thin affiliation. Google nævner også, hvad der gør en affiliate-side god: prismæssig merinformation, originale anmeldelser, grundig test og vurdering, navigation og produkt-sammenligninger. Det er præcis planens linje: egne tests og sammenligninger.
- **Simply.com-prisrealitet (fra v1, bekræft ved køb):** Introprisen i år 1 er lav (4,95 kr./md. Basic Suite + 9 kr. for .dk / 15,75 kr. for .com), men fornyelse fra 1. januar 2026 koster 69,95 kr./md. (839,40 kr./år) + 154,69–169,00 kr./år pr. .com-domæne. 20 sites giver en fornyelsesregning på ca. 20.000 kr./år fra år 2.

### Anbefalet teknisk stack

| Komponent | Valgt løsning | Formål og bemærkning |
| --- | --- | --- |
| Domæne | 1 stærkt .com-domæne | Køb evt. år 1 hos Simply (~16 kr.) og flyt før fornyelse til Cloudflare Registrar (~75 kr./år). Tjek ledigt YouTube-handle og varemærke samtidig. |
| Hjemmeside | Astro eller Hugo på Cloudflare Pages (0 kr./md.) | Statisk, lynhurtigt site uden vedligeholdelse. Alternativt 1 Simply/WordPress-site i år 1. |
| /go/-redirects | Cloudflare Pages `_redirects` (302) eller WP-plugin | Centrale links som /go/hostinger/ til sporing og nem udskiftning. Linker i artiklerne har `rel="sponsored noopener"`. |
| Tutorial- og lab-VPS | 1 rigtig VPS (~35–45 kr./md.) | Fuld root-adgang og Docker (Hostinger KVM / Hetzner) til at gennemteste og optage autentiske guides. |
| Lager og backup | Ultra.cc Steel 8 TB / 50 Gbit (allerede betalt) | Ingen root, Docker eller Proxmox. Bruges udelukkende som 6,3 TB lager- og backup-arkiv til rå 4K-optagelser og scripts. |
| E-mail | MailerLite eller Brevo (gratisplan) | Lead magnet fra dag 1: sikkerhedstjeklisten. Double opt-in. |
| Analytics | Cloudflare Web Analytics | Cookieless og gratis. Kræver ikke samtykkebanner. |

## 4. Affiliate-portefølje (tjekket december 2026)

Indtjeningen bygger på en balanceret portefølje: høj volumen til begyndere, løbende indkomst og high-ticket til erhvervskunder. Tabellen erstatter v1's tal og tilføjer godkendelse og udbetaling, fordi det afgør, hvornår pengene faktisk kommer.

| Udbyder | Provision (dec. 2026) | Cookie | Godkendelse og udbetaling | Rolle |
| --- | --- | --- | --- | --- |
| Hostinger (in-house) | Op til 40 % engangs af første køb af 12+ måneder (VPS KVM 1/2/4/8, cloud og shared), max $300 pr. salg. 60 % gælder kun AI Builder-tilbud. Ingen provision på 1-måneds-planer, fornyelser eller upgrades. | 30 dage | Manuel godkendelse (op til 5 hverdage). 3 godkendte salg før udbetaling. Min. $100 PayPal / $500 bank. Refundering inden 45 dage annullerer salget. | Volumen-motor til begyndere: KVM-planer og 1-klik-skabeloner |
| Cloudways (in-house) | Slab: op til $125 pr. salg (tier efter månedens salg: $50, $75, $100, $125; nulstilles 1. i måneden). Hybrid: $30 + 7 % livstid. Kan skiftes frit. | 90 dage | Åben tilmelding. Salget godkendes, når kunden har betalt 2 fakturaer. Udbetaling sidste uge i måneden. PayPal min. $250 (wire $1.000, kontokredit $100). | Managed WordPress og WooCommerce; ægte recurring |
| xCloud | Op til 20 % af hver betaling i 12 måneder (panel, lifetime og Cloud VPS). Managed-servere giver lavere sats; add-ons giver intet. | Ikke oplyst | Min. $100. Månedlig udbetaling. | 1-klik n8n og Open WebUI; managed |
| Contabo | Fast CPA pr. nyt køb: Cloud VPS €20–€115; Cloud VPS Plus €40–€170. | Ikke oplyst | Følger programmet. | Pris, RAM og storage: Immich, Nextcloud |
| Vultr | "Op til $100" pr. referral; typisk $35 pr. kvalificeret referral. Kunden får $100 i kredit og skal være aktiv 30+ dage. | 30 dage | Min. $100. Månedlig udbetaling. | YouTube-krog: gratis testkredit |
| DigitalOcean (Awin) | 10 % af kundens månedlige forbrug i 12 måneder. | Følger Awin | Via Awin. | Kendt og enkelt til n8n og Open WebUI |
| Kinsta | $50–$500 engangs + 10 % månedlig livstid (af planens månedspris, uden add-ons). | 60 dage | Månedlig udbetaling via PayPal. | High-ticket WordPress |
| Liquid Web (Impact) | Op til $1.500 pr. salg. Liquid Web oplyser typisk $100–$1.500 og et gennemsnit på $250. | 90 dage | Udbetalt 15 dage efter salget er låst. | High-ticket B2B og større webshops |
| Hetzner | Ingen. Referral-programmet blev lukket i 2026 (links gyldige til 15. juni, credits til 31. august; gamle credits kan bruges til 31. december 2027). | — | — | Troværdighed: nævnes ærligt, men giver ingen indtægt |

**Hetzner-reglen (rettet):** Nævn altid Hetzner ærligt, fordi de ofte vinder på rå pris og ydelse. Men de giver hverken provision eller credits længere. Hostinger (1-klik og nemhed) og Cloudways/xCloud (managed og nul bøvl) fremhæves som hovedvalg for målgruppen.

**Ansøg tidligt (dag 1–3):** Hostinger (manuel godkendelse), Cloudways (åben), xCloud, Vultr, DigitalOcean via Awin og Contabo. Kinsta og Liquid Web kan vente, til de første 3–5 sider er live. Byg ikke indhold, der afhænger af et program, du ikke er godkendt til endnu — brug neutrale links og Hetzner som fallback.

**Økonomisk virkelighed:** Den løbende andel er lille pr. kunde. 7 % af $40/md. er $2,80/md. 20 aktive Cloudways-kunder giver ca. $56/md. (ca. 390 kr./md.). 10 xCloud-kunder à $15/md. giver ca. $30/md. i 12 måneder. De faste bonusser (Hostinger, Vultr, Contabo, Kinsta, Liquid Web) bærer indtjeningen det første halve år.

## 5. Ansigts- og stemmeløs YouTube + blog-tragt

**Videoformat (uændret):** 4K-skærmoptagelse i OBS Studio med auto-zoom på knapper og terminal samt en klar engelsk AI-stemme (fx ElevenLabs) — alternativt "no-talk"-tutorials med tekstbobler og kapitler.

**YouTube-regler (rettet og verificeret december 2026):**

- **Faceless og AI-stemme er tilladt.** YouTube nævner ikke AI-stemmer som et problem. En AI-stemme, der læser dit eget script, kræver ingen AI-mærkning. Mærkning ("altered or synthetic content") kræves kun, når indholdet er realistisk syntetisk eller ændret — fx en rigtig person, der ser ud til at sige noget, de ikke sagde.
- **Originalitet og "inauthentic content":** YouTube-monetiseringspolitikken (omdøbt juli 2025) afviser mass-produceret, generisk, gentaget eller manipulerende indhold. Egne scripts, egne optagelser og varierede videoer er kravet.
- **Affiliate-links er tilladt**, men YouTube siger, at overdreven affiliate-posting i dedikerede konti kan være spam. Praktisk regel: videoerne skal have værdi i sig selv; 3–5 links pr. beskrivelse; ikke en kanal, der mest er en linkliste.
- **"Paid promotion" skal afkrydses** ved videoer med affiliate-links eller sponsorater (YouTube kalder det sponsorer, anbefalinger eller andre kommercielle relationer). Feltet giver en label ved starten af videoen.
- **Links i Shorts-beskrivelser og kommentarer er ikke klikbare.** Shorts skal føre til den lange video eller kanalprofilen.

**Tragt (uændret):** Læg aldrig hele `docker-compose.yml` i YouTube-beskrivelsen. Link direkte til copy-paste-guiden på eget domæne og brug centrale redirects (/go/udbyder) til sporing og nem udskiftning af affiliate-links. Læg affiliate-disclosure øverst i beskrivelsen og sig det i videoen (se afsnit 8).

## 6. Økonomimodel og mål for dag 30/60/90

### 6.1 Omkostninger

| Post | Beløb pr. måned |
| --- | --- |
| Domæne (.com) | ca. 6 kr. (75 kr./år hos Cloudflare Registrar; evt. ca. 16 kr. år 1 via Simply-intro) |
| Site (Astro/Hugo på Cloudflare Pages) | 0 kr. |
| Analytics (Cloudflare Web Analytics) | 0 kr. |
| E-mail (MailerLite/Brevo gratisplan) | 0 kr. indtil ca. 500–1.000 abonnenter |
| Lab-VPS (Hostinger KVM / Hetzner) | 35–45 kr. |
| AI-stemme (ElevenLabs, valgfri) | 0–150 kr. (gratisplan eller ca. $5–$22/md.) |
| Lager og backup (Ultra.cc) | 0 kr. (allerede betalt) |
| **I alt** | **ca. 45–200 kr./md.; typisk 50–110 kr./md. (ca. $7–16)** |

**Break-even er lav, men ikke pointen:** Ét Hostinger-salg (ca. $60–$80 for et typisk 12–24-måneders køb) dækker ca. 4–11 måneders drift (ved 50–110 kr./md.). Ét Cloudways-hybridsalg ($30 upfront) dækker 2–4 måneder. Flaskehalsen er ikke omkostningerne — den er at få de første salg og den første trafik.

### 6.2 Sådan tjener planen penge — regneeksempler

Alle beløb er før skat og gebyrer og bygger på antagelser om ordreværdi. De er illustrationer, ikke løfter.

| Udbyder | Model | Regneeksempel | Beløb |
| --- | --- | --- | --- |
| Hostinger | 40 % af første køb (12+ mdr.), max $300 | KVM 2, 24 mdr., første køb ca. $170 | ca. $68 engangs |
| Cloudways | Hybrid $30 + 7 % livstid | Kunde på $40/md. | $30 + $2,80/md. |
| xCloud | Op til 20 % i 12 mdr. | Kunde på $15/md. | ca. $3/md. i 12 mdr. = ca. $36 |
| DigitalOcean | 10 % i 12 mdr. | Kunde på $24/md. | $2,40/md. i 12 mdr. = ca. $29 |
| Vultr | Fast pr. kvalificeret referral | 1 referral | $35 (op til $100 ved kampagner) |
| Contabo | Fast CPA | Cloud VPS 8 | €55 engangs |
| Kinsta | $50–$500 + 10 % livstid | Plan $35/md. | fx $100 + $3,50/md. |
| Liquid Web | Op til $1.500 pr. salg | Managed VPS | typisk $100–$1.500 (gennemsnit $250 ifølge LW) |

### 6.3 Trage-model (funnel) med antagelser

Tallene er antagelser, der skal måles og justeres. De er ikke garanterede konverteringsrater.

| Trin | Lav | Base | Høj | Måles hvor |
| --- | --- | --- | --- | --- |
| YouTube-visninger til klik til sitet | 1,0 % | 1,5 % | 2,5 % | YouTube Studio, klik på links |
| Site-besøg til affiliate-klik | 8 % | 12 % | 18 % | /go/-redirects |
| Affiliate-klik til salg | 1,0 % | 2,0 % | 3,0 % | Udbyderens dashboard |
| Engangsprovision pr. salg (gns.) | $35 | $50 | $65 | Dashboard |
| Recurring-værdi første 12 mdr. pr. salg | $8 | $15 | $25 | Dashboard |

**Hvad modellen viser:**

- 1.000 YouTube-visninger giver i basisscenariet ca. 15 besøg på sitet, ca. 1,8 affiliate-klik og ca. 0,036 salg — en forventet værdi på ca. $2,3 (spænd ca. $0,3–$12).
- 1.000 besøg på sitet (fra Google, sociale medier eller e-mail) giver i basisscenariet ca. 120 affiliate-klik og ca. 2,4 salg — ca. $155 (spænd ca. $35–$485).
- Derfor er bloggen/SEO og e-mail-listen den økonomiske motor, mens YouTube er trafikmotoren, der fodrer den. Sats på at få seere fra video til site — ikke på AdSense.

### 6.4 Mål for dag 30, 60 og 90 (basisscenarie, kumulativt med mindre andet står)

| Måltal | Dag 30 | Dag 60 | Dag 90 |
| --- | --- | --- | --- |
| Pakker publiceret (guide + video) | 2–3 | 5–6 | 8–10 |
| Artikler i alt (inkl. pillar og støtteartikler) | 4–6 | 9–12 | 14–18 |
| YouTube-visninger, seneste 28 dage | 100–400 | 500–2.000 | 1.000–4.000 |
| Site-besøg, seneste 28 dage | 50–200 | 150–500 | 300–1.000 |
| Affiliate-klik (/go/), seneste 28 dage | 5–25 | 20–60 | 40–120 |
| Salg (kumulativt) | 0–1 | 1–3 | 2–6 |
| Provision (kumulativt, før skat) | $0–$60 | $30–$150 | $60–$350 |
| Recurring pr. md. ved dagens udgang | ca. $0 | $0–$10 | $5–$25 |
| E-mail-abonnenter | 5–25 | 25–75 | 50–150 |

Målene er sat efter "1 pakke om ugen" (afsnit 7) og trage-modellen. De er ambitiøse men ikke urealistiske for en ny kanal. Dag 90 er ikke et indtjeningsmål — det er et lærings- og retningsmål. De første penge kommer ofte i måned 3–6.

### 6.5 Beslutningsporte

| Port | Spørgsmål | Grønt lys | Justér | Stop eller pause |
| --- | --- | --- | --- | --- |
| Dag 30 | Holder produktionen? | 2–3 pakker live; tid pr. pakke ≤ 22 t for første pakke og ≤ 18 t efter 3 pakker; site, disclosure og samtykke live | 1–2 pakker live: skær ned til 1 pakke hver anden uge eller køb skrivehjælp | Ingen pakker live: ret fokus, undgå at skrive flere emner |
| Dag 60 | Kommer der klik? | Mindst 20 affiliate-klik/md. og mindst 1 salg; visninger vokser | 10–19 klik/md.: skift titler, thumbnails og CTA; tilføj en "best/top"-sammenligning | Under 10 klik/md. og 0 salg: find fejlen (godkendelse, sporing, linkplacering, emne) |
| Dag 90 | Skal vi skalere? | Mindst 2 salg kumulativt, visninger stigende måned over måned, mindst 1 recurring-kunde | 1 salg: behold 1 pakke/uge, skift de 3 svageste emner, udbyg top 3 | 0 salg og under 20 klik/md. efter to justeringer: pivotér format/emne eller sæt på pause |

**Ledende indikatorer før salg:** visningstid og klik på links (YouTube Studio), /go/-klik, sidevisninger, e-mail-tilmeldinger. **Laggende indikatorer:** salg og provision. Døm ikke projektet på salg alene før dag 60.

## 7. Realistisk tidsplan (én person)

V1-planen satte 2 komplette pakker om ugen fra dag 15 (10 pakker på 30 dage) og 25–30 artikler på 75 dage. Det er for stramt for én person ved siden af læring af video- og artikelproduktion. V2-planen bruger 1 pakke om ugen i starten og flytter 25–30-artikelmålet til dag 91–150.

### 7.1 Tidsbudget pr. pakke

| Del | Første gang | Rutineret |
| --- | --- | --- |
| Test på lab-VPS og noter | 3–4 t | 2–3 t |
| Artikel (research, skrivning, skærmbilleder, interne links) | 4–6 t | 3–4 t |
| Video (manuskript, optagelse i OBS, klip, AI-stemme, undertekster) | 6–10 t | 4–6 t |
| Publicering, SEO, /go/-links og kontrol | 1–2 t | 1 t |
| **I alt pr. pakke** | **14–22 t** | **10–14 t** |

Én pakke om ugen er ca. 2–3 arbejdsdage. To pakker om ugen kræver 20–44 t/uge og er først realistisk, når tid pr. pakke er målt under 12 t i mindst 4 uger.

### 7.2 Faser og leverancer

Målene for dag 30/60/90 står i afsnit 6.4. Tabellen her viser leverancerne og porten for hver fase.

| Fase | Dage | Leverancer | Port ved fasens slutning |
| --- | --- | --- | --- |
| Fase 0: Fundament | 1–14 | Domæne valgt og købt (med ledigt YouTube-handle og varemærketjek); site på Cloudflare Pages eller 1 WordPress; /go/-redirects; disclosure-, privatlivs- og cookiepolitik; samtykkeløsning hvis nødvendig; cookieless analytics; e-mail-værktøj med lead magnet (sikkerhedstjeklisten); lab-VPS testet med Docker; affiliate-ansøgninger sendt (Hostinger, Cloudways, xCloud, Vultr, DigitalOcean, Contabo) | Site live med pillar-artikel og e-mail-formular; mindst 2 programmer godkendt eller ansøgt |
| Fase 1: Første pakker | 15–49 (uge 3–7) | 5 pakker, 1 pr. uge: (1) Sikkerheds-pillar med video, (2) n8n self-hosting, (3) Dokploy vs. Coolify, (4) Open WebUI, (5) Immich på storage-VPS. Evt. 1 kort støtteartikel pr. pakke (fejlfinding/FAQ). | 4–5 pakker live; målt tid pr. pakke ≤ 18 t |
| Fase 2: Udvid | 50–90 (uge 8–13) | 4–5 pakker mere (i alt 8–10): 1 køberguide ("Best VPS for n8n"), opfølgeremner fra kommentarer og søgning, 1–2 kortere sammenligninger. Ansøg Kinsta, Liquid Web og Contabo, hvis ikke allerede. Byg besparelsesberegneren, hvis tiden holder. Optimér top 3 efter klik. | 8–10 pakker, 14–18 artikler, 2–6 salg (base), første recurring-kunde |
| Fase 3: Konsolidér | 91–150 | 1 pakke om ugen + 1–2 skrivepas: 12–15 videoer og 25–30 artikler i alt. Opdatér de 10 vigtigste sider med versionsdato. Gennemfør 90-dages-evalueringen og læg næste kvartalsplan. | 25–30 artikler; gate-beslutning ved dag 90 og dag 150 |

**Buffer:** Læg 1 uges buffer ind i fase 0/1 (jul og nytår, sygdom). Hvis en uge glider, flyttes pakken — man henter den ikke igen ved at lave to i samme uge.

**Løbende fra dag 1:** e-mail-opsamling (lead magnet), disclosure og samtykke på plads før første affiliate-link, og et lille regneark med de 9 måltal fra afsnit 6.4 udfyldt hver uge.

## 8. Krav til affiliate-disclosure og cookie-samtykke

Dette afsnit er en arbejdsvejledning, ikke juridisk rådgivning. Reglerne gælder for et globalt site med læsere i USA, UK og EU/Danmark. Få en dansk advokat eller revisor til at gennemgå siderne før lancering, og tjek reglerne igen hvert år.

### 8.1 Hvorfor det er et krav

- **Dansk markedsføringslov og Forbrugerombudsmanden:** Affiliate-links er reklame. Forbrugerombudsmanden kræver, at et reklamelink markeres tydeligt som reklame — fx "Reklamelink" eller "Annoncelink" — oven over eller i direkte forlængelse af linket. En note til sidst i artiklen eller ordet "affiliate link" alene er ikke nok. (Forbrugerombudsmanden, sag om affiliate-links og vejledning om skjult reklame.)
- **USA (FTC):** Endorsement Guides kræver en klar og tydelig disclosure tæt på linket. Den skal være synlig uden at skulle scrolles forbi eller klikkes væk.
- **UK (ASA/CAP):** Affiliate-indhold skal tydeligt kunne genkendes som reklame (fx "Ad" eller "Affiliate link").
- **EU:** UCPD og Omnibus skærper kravene til gennemsigtighed. Ved ranglister og anmeldelser skal det forklares, hvordan rangeringen er lavet, og om anmeldelser er verificeret.
- **Google:** Thin affiliation og skjult kommercielt indhold er spam. Affiliate-links bør have `rel="sponsored"`. Google nævner selv original test, sammenligning og prismæssig merinformation som det, der gør en affiliate-side god.
- **GDPR og cookie-regler:** Samtykke kræves, før ikke-nødvendige cookies eller lignende lagres eller læses på brugerens enhed. Samtykket skal være frivilligt, specifikt, informeret og lige så let at trække tilbage, som det var at give.

### 8.2 Affiliate-disclosure — sådan gør vi

På hver side med affiliate-links:

1. En tydelig disclosure-blok øverst i artiklen, før det første affiliate-link. Ikke kun i footeren.
2. Hvert affiliate-link markeres direkte med "ad link" eller "advertising link" (engelsk modstykke til "Reklamelink"), fx som lille label i selve linkteksten eller i tabellen.
3. Alle affiliate-links får `rel="sponsored noopener"` og `target="_blank"`.
4. En fast side "Affiliate Disclosure" og en side "How We Make Money" (metode, test og rangering), linket fra header/footer og fra disclosure-blokken.
5. En "How We Test"-side med versionsdato og ærlige kriterier: hvad vi har testet, på hvilken VPS, og hvad vi ikke har testet.
6. Ingen skjulte links, ingen "klik her" uden label, ingen bunker af links i én artikel. 3–5 udvalgte anbefalinger er nok.

Eksempel på disclosure-blok (engelsk):

> **Disclosure:** This page contains affiliate links. If you buy through them, we may earn a commission at no extra cost to you. We only recommend services we have tested ourselves. [How we test](/how-we-test/) · [How we make money](/how-we-make-money/)

Eksempel på link i en tabel eller tekst:

> [Hostinger KVM 2](/go/hostinger/) (ad link) — 1-click Docker and n8n templates

På YouTube:

- Sig det i videoen: "Quick note: the links in the description are affiliate links. If you sign up through them, we may earn a commission at no extra cost to you."
- Vis teksten på skærmen ved det første link eller i beskrivelsen.
- Læg som de første linjer i beskrivelsen, før linkene: "Disclosure: Some links below are affiliate links. If you sign up through them, we may earn a commission at no extra cost to you. It helps fund our lab and testing."
- Afkryds "paid promotion" i YouTube Studio, når videoen indeholder affiliate-links eller sponsorater.
- Ingen affiliate-links i Shorts-kommentarer eller som skjulte kommentarlinks (de er ikke klikbare og ser spammy ud).

Ranglister og påstande: Hvis titlen siger "best", "top" eller "cheapest", skal kriterierne stå i artiklen. Sammenlign priser med dato og forbehold. Ingen garantier om besparelser eller indkomst.

Løbende kontrol: Hver ny artikel tjekkes mod tjeklisten i 8.4, før den publiceres. Hvert kvartal gennemgås affiliate-sider, priser og linklabels.

### 8.3 Cookie-samtykke og tracking — sådan gør vi

**Grundregel:** Alt, der ikke er strengt nødvendigt, kræver forudgående samtykke. Det gælder cookies, pixels, localStorage og embeds, der sætter cookies. Samtykke må ikke være forud afkrydset, og "Afvis alle" skal være lige så synlig som "Acceptér alle".

Anbefalet minimal opsætning i år 1 — uden samtykkebanner:

- **Analytics:** Cloudflare Web Analytics. Cookieless, gratis og måler sidevisninger uden cookies eller personlig data. Dermed intet samtykkebehov for analytics.
- **Affiliate-klik:** Egne /go/-redirects tæller klik aggregat uden at gemme IP-adresser eller sætte cookies. Alternativt: brug kun UTM-tags og udbyderens dashboard det første kvartal.
- **Video-embeds:** Brug `youtube-nocookie.com` (privacy-enhanced mode) eller en klik-for-at-indlæse-løsning, så YouTube ikke sætter cookies før et klik. Skriv det i cookiepolitikken.
- **Fonte og scripts:** Selv-host fonte, og undgå tredjeparts-CDN'er og trackere. Ingen Google Fonts, ingen Facebook-pixel, ingen Google Analytics i år 1.
- **E-mail:** Double opt-in, tydeligt afmeldingslink og kun nødvendig data. MailerLite/Brevo er databehandler; nævn dem i privatlivspolitikken.

Hvis du senere tilføjer cookies, CMP eller Google-værktøjer:

- Brug en samtykkeløsning (CMP) med kategorier: Nødvendige, Statistik, Marketing. "Afvis alle" og "Acceptér alle" lige synlige. Ingen scripts kører, før der er samtykke. Valget huskes i 6–12 måneder og skal kunne ændres fra footeren.
- Bruger du Google Analytics 4 eller Google Ads mod EØS-brugere, kræves Google Consent Mode v2 og en CMP.
- Før en samtykkelog (tidspunkt, valg og version af teksten).
- Cookiepolitikken skal liste hver cookie: navn, udbyder, formål, varighed og kategori. Opdatér den, når nye affiliate-partnere eller værktøjer tilføjes.

Vigtigt om affiliate-partnernes cookies: Når brugeren klikker videre til fx Hostinger eller Cloudways, sætter partneren sine egne cookies på deres domæne — det er deres samtykkeansvar. Dit ansvar er de cookies og den sporing, der sker på dit eget domæne (analytics, /go/-logning, embeds, CMP). Derfor er den simple løsning med cookieless analytics og aggregat-klik i /go/ både enklere og sikrere.

### 8.4 Tjekliste før publicering (og før første affiliate-link)

- [ ] Disclosure-blok øverst i artiklen, før første affiliate-link.
- [ ] Hvert affiliate-link har en synlig "ad link"-label og `rel="sponsored noopener"`.
- [ ] "Affiliate Disclosure", "How We Make Money" og "How We Test" findes og er linket fra header/footer.
- [ ] YouTube: disclosure i tale, på skærm og øverst i beskrivelsen; "paid promotion" afkrydset.
- [ ] Privatlivspolitik og cookiepolitik er offentlige og nævner affiliate-partnere, e-mail-værktøj og analytics.
- [ ] Ingen ikke-nødvendige cookies eller trackere uden samtykke; cookieless analytics valgt, eller CMP og Consent Mode v2 sat op.
- [ ] YouTube-embeds bruger `youtube-nocookie.com` eller click-to-load.
- [ ] E-mail: double opt-in, afmeldingslink og link til privatlivspolitik.
- [ ] Versionsdato og "last tested" står på guiden.
- [ ] Ingen garantier om pris, besparelse eller indkomst; priser og satser har dato.

**Praktisk drift:** Overvej enkeltmandsvirksomhed med CVR, momsregistrering når omsætningen når grænsen, og regnskab med bilag for domæne, VPS og AI-abonnementer. Det er ikke juridisk rådgivning — tag en kort snak med en revisor, før de første udbetalinger kommer.

## 9. Risici og modforholdsregler

| Risiko | Konsekvens | Modtræk |
| --- | --- | --- |
| Tidsplanen holder ikke (én person) | Færre pakker, ingen trafik | 1 pakke om ugen, bufferuge, køb skrivehjælp hvis dag 30-porten er grøn, men tiden ikke er |
| Googles spam-politikker rammer affiliate-indhold | Mistet synlighed | Egne tests, originalt indhold, disclosure, `rel="sponsored"`, ingen tynde sider |
| Programvilkår ændres, eller ansøgning afvises | Lavere provision eller ingen links | Ansøg tidligt, tjek vilkår hvert kvartal, neutrale links og Hetzner som fallback |
| Lav konvertering fra YouTube til site | Få affiliate-klik | Blog/SEO og e-mail som hovedkanal; video som motor; test titler og thumbnails |
| Indhold bliver forældet (n8n, Coolify, Open WebUI, Immich) | Faldende trafik og tillid | Versionsdato, kvartalsvis gennemgang af top 10, månedlig timebuffer |
| Stærk konkurrence i self-hosting-nichen | Lavere vækst end håbet | Fokus på semi-tekniske brugere, copy-paste, besparelsesberegner, opdaterede 2026-guides |
| Compliance-fejl (manglende disclosure eller samtykke) | Klager, bøder, mistet tillid | Tjeklisten i 8.4, cookieless opsætning, advokat og revisor ind over |

## 10. Første 5 video- og guide-emner ("pengesider")

### Emne 1: n8n Self-Hosting (flagskib, højeste købsintention)

- **Titel:** "Stop Paying $24–$60/mo for n8n Cloud: Self-Host n8n on a $5 VPS in 8 Minutes (2026 Copy-Paste Guide)"
- **Baggrund:** n8n Cloud koster $24/md. (€24) for 2.500 kørsler og $60/md. (€60) for 10.000 kørsler; årligt ca. $20/$50. Pro 50k koster $145/md. Self-hosted Community Edition er gratis; Business-versionen koster fra ca. €800/md. Vær ærlig om den forskel.
- **Primær affiliate:** Hostinger KVM 2 (tjek at n8n/Docker-skabelonen faktisk findes på planen), xCloud (1-klik managed n8n), DigitalOcean/Vultr.
- **Indhold på bloggen:** RAM/vCPU-tabel (2 GB test, 4 GB produktion, 8 GB queue mode), færdig Docker Compose med PostgreSQL 17 + Caddy auto-SSL, opdateringskommandoer og advarsel om Business-prisen.

### Emne 2: Dokploy vs. Coolify (sammenligning + opsætning)

- **Titel:** "Dokploy vs. Coolify on a VPS (2026): Which Free Self-Hosting Control Panel Should You Choose?"
- **Baggrund:** Dokploy (600+ skabeloner, Docker Swarm + Traefik) og Coolify (poleret UI, bredt 1-klik-katalog) er årets mest omtalte Heroku/Vercel-erstatninger. Begyndere mangler hjælp til valget og en VPS til opsætningen.
- **Primær affiliate:** Hostinger KVM, Vultr (op til $100 i testkredit) og Contabo.
- **Indhold på bloggen:** Side-by-side sammenligning (RAM-forbrug, UI, backups, 1-klik-apps) og 1-linjes installationskommandoer til begge.

### Emne 3: Privat ChatGPT til teams og freelancere (Open WebUI på VPS)

- **Titel:** "How to Self-Host Open WebUI on a VPS (Private ChatGPT Interface for $5/mo – 2026 Docker Guide)"
- **Baggrund:** Open WebUI har passeret 160.000+ GitHub-stjerner. Små teams og freelancere vil have ét samlet interface til API-nøgler (OpenAI, Claude, Gemini) i stedet for $25–$30/bruger/md. i faste abonnementer. Vær ærlig: VPS $5/md. + egne API-omkostninger.
- **Primær affiliate:** Hostinger, DigitalOcean og xCloud (1-klik Open WebUI).
- **Indhold på bloggen:** Sikker Docker Compose, domæne + HTTPS via Caddy/Traefik, tilslutning af API-nøgler og brugerrettigheder.

### Emne 4: Google Photos-erstatning (Immich på storage-VPS)

- **Titel:** "Ditch Google Photos Forever: Self-Host Immich on a Cheap Storage VPS (Complete 2026 Setup)"
- **Baggrund:** Immich (~110.000+ GitHub-stjerner) trækker brugere væk fra iCloud/Google One. Kræver stor diskplads og matcher storage-VPS-udbydere. Nævn at off-site backup (Backblaze B2/Cloudflare R2) koster ekstra.
- **Primær affiliate:** Contabo (fast CPA €20–€170) og Hostinger KVM.
- **Indhold på bloggen:** Færdig Immich Docker Compose, mobil-app-tilslutning og automatisk off-site backup.

### Emne 5: VPS-sikkerhedstjekliste (pillar-guide og lead magnet)

- **Titel:** "First 10 Minutes on a New Ubuntu VPS: 7 Security Steps Before Installing Anything (Copy-Paste Script)"
- **Baggrund:** Alle fire andre videoer henviser hertil ("Gør dette først, før du installerer n8n/Coolify"). Opbygger stærk intern linkstruktur og fungerer som lead magnet til e-mail-listen.
- **Primær affiliate:** Vultr, Hostinger og Cloudways ("Vil du slippe for manuel server-sikkerhed? Brug managed VPS her").
- **Indhold på bloggen:** SSH-nøgler, deaktivering af root-login, UFW-firewall, Fail2Ban, automatiske sikkerhedsopdateringer samt downloadbar tjekliste/bash-script.

## 11. Shortlist: globale .com-brandnavne

**Kriterier:** Undgå billige affiliate-ord som "cheap", "review" eller "best" i domænet. Navnet skal fungere som et moderne, troværdigt tech- og self-hosting-brand på både web og YouTube.

- **Stack og deploy:** SelfHostStack.com, DeploySimple.com, VPSPlaybook.com, CleanDeploy.com, StackLaunch.com
- **SaaS-besparelse og kontrol:** OwnYourStack.com, ZeroSaaSStack.com, CloudOnBudget.com, SoloVPS.com
- **Korte og YouTube-venlige:** NodePilot.com, HostCrafted.com, VPSForge.com, DockRun.com

**Tjek før køb:** Ledighed som .com hos Cloudflare Registrar, ledigt YouTube-handle (@navn), og om navnet er et registreret varemærke i EU/US (EUIPO/USPTO). Køb først, når alle tre er grønne.

## Bilag A: Ændringslog v1 til v2

| # | Emne | V1 (fejl eller upræcist) | V2 (rettet, december 2026) |
| --- | --- | --- | --- |
| 1 | Hostinger | "40 %+ engangs (op til 60 % ved volumen)" | Op til 40 % engangs af første køb (12+ mdr.), max $300 pr. salg. 60 % gælder kun AI Builder-tilbud. 30 dages cookie; 3 godkendte salg; min. $100 PayPal; manuel godkendelse. |
| 2 | Hetzner | "kun giver server-credits i henvisning" | Referral-programmet blev lukket i 2026 (links til 15. juni, credits til 31. august). Ingen credits nu. Nævn stadig Hetzner ærligt. |
| 3 | Kinsta | "5–10 % livstid" | $50–$500 engangs + 10 % månedlig livstid; 60 dages cookie. |
| 4 | YouTube AI-mærkning | "realistisk AI markeres ved upload" | AI-stemme, der læser eget script, kræver ingen AI-mærkning. Mærkning gælder kun realistisk syntetisk eller ændret indhold. "Paid promotion" skal afkrydses ved affiliate-links. |
| 5 | Vultr | "$35/salg ($100 gratis kredit)" | "Op til $100" pr. referral; typisk $35 pr. kvalificeret referral; kunden skal være aktiv 30+ dage; 30 dages cookie; min. $100. |

Øvrige ændringer: Affiliate-tabellen har fået godkendelse, udbetalingstærskler og præcise satser for Cloudways, xCloud, Contabo, DigitalOcean og Liquid Web. YouTube-afsnittet er rettet (originalitet, paid promotion, Shorts-links). Titler bruger nu $ for et amerikansk og globalt publikum. Markedsnøgletal er markeret som retningsgivende.

## Bilag B: Kilder (tjekket december 2026)

- **Hostinger:** hostinger.com/legal/affiliate-program-agreement · hostinger.com/affiliates/faqs · saasaffiliate.net/programs/hostinger · affilmap.com/p/hostinger
- **Cloudways:** cloudways.com/en/affiliate-program.php · support.cloudways.com/en/articles/5134056 · saasaffiliate.net/programs/cloudways · azkmedia.net/networks/cloudways-affiliates
- **xCloud:** xcloud.host/docs/how-the-xcloud-affiliate-program-works (24/11 2026)
- **Contabo:** contabo.com/en-us/affiliate-program
- **Vultr:** vultr.com/company/referral-program · affiliate.watch/affiliate/vultr · commissiondex.com/programs/vultr
- **DigitalOcean:** digitalocean.com/affiliates
- **Kinsta:** kinsta.com/docs/service-information/affiliate-program (2/6 2026) · kinsta.com/legal/affiliate-terms
- **Liquid Web:** liquidweb.com/partner-community/affiliate · liquidweb.com/blog/affiliate-marketing
- **Hetzner:** lowendtalk.com/discussion/216698 (Hetzners brev, 28/4 2026) · billops.app/blog/hetzner-reseller-program (10/12 2026) · docs.hetzner.com/accounts-panel/accounts/promo-code
- **n8n:** n8n.io/pricing · top10ai.com/n8n-pricing (19/12 2026) · support.n8n.io
- **YouTube:** support.google.com/youtube/answer/1311392 · support.google.com/youtube/blog/424874071 · support.google.com/youtube/answer/9054257 · blog.adaptivemarketers.com/youtube-affiliate-links.html (7/12 2026) · tallyreel.com/guides/does-youtube-monetize-faceless-ai-videos (25/11 2026)
- **Google Search:** developers.google.com/search/docs/essentials/spam-policies · affifeed.com/affiliate-links-seo
- **Forbrugerombudsmanden:** forbrugerombudsmanden.dk/alle-emner/forbud-mod-skjult-reklame/sociale-medier · forbrugerombudsmanden.dk/find-sager/sager/markedsfoeringsloven/sager-efter-markedsfoeringsloven/skjult-reklame/affiliate-links-skulle-markeres-som-reklame
- **Øvrige markedsnøgletal:** v1-planen (Grand View Research, Fortune Business Insights, W3Techs, EF EPI, Graphite/theStacc, AccuWeb Hosting, CloudLinux/WebPros). Ikke uafhængigt efterprøvet i v2.
