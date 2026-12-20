# VPS Content- & Affiliate-Projekt — Samlet Plan (v3)

**Status:** Samlet plan, 20. december 2026 · **Version:** 3.0 · **Indholdssprog:** engelsk · **Plansprog:** dansk

**Formål:** Samle alle tre kildedokumenter til én beslutnings- og eksekveringsplan for et engelsksproget autoritets-site og en ansigtsløs YouTube-kanal om VPS, self-hosting og SaaS-besparelser.

**De tre kilder, der er samlet her:**

1. *VPS Guide & Affiliate Projekt – Strategi & Køreplan* (v1, december 2026).
2. *VPS Content- & Affiliate-Projekt – Samlet Masterrapport* (20. december 2026).
3. *SelfHostBench – uafhængig research / beslutningsnotat* (20. december 2026).

Dertil kommer kontrol af udbydernes vilkår, Googles og YouTubes politikker og Forbrugerombudsmandens praksis i december 2026 (bilag B).

**Hvad v3 gør:** Den bevarer alt væsentligt fra de tre kilder og løser de steder, hvor de er uenige eller bruger forældede tal. De fem rettelser fra v2 er indarbejdet (Hostinger, Hetzner, Kinsta, YouTube AI-mærkning, Vultr), Masterrapportens nyere tal og indholdsplan er lagt ind (Hostingers 1.000-besøgs-krav, RackNerd, UpCloud, Vultr som valgfri, 10-guide-planen, de to pengesider), og SelfHostBench' anbefaling om at starte med én målbar pilot er sat som første fase. Konflikter og valg står i afsnit 2.

**Sådan læses tallene:** Beløb i DKK er omregnet groft (1 USD ≈ 6,8–7,0 DKK; 1 EUR ≈ 7,5 DKK). Provisionssatser og priser er tjekket 20. december 2026 og ændrer sig ofte — bekræft dem på udbyderens egen side ved tilmelding og hvert kvartal. Markedsnøgletal og søgeordsvolumener fra kilderne er retningsgivende, ikke facit.

---

## 1. Kort fortalt

- Der er et reelt hul i engelske, gennemtestede og opdaterede VPS-guides: både til konkrete SaaS-erstatninger (n8n, Coolify/Dokploy, Open WebUI, Immich) og til tekniske produktions-long-tails (Ubuntu 24.04 fra bunden, Docker Compose i produktion, Nginx reverse proxy med SSL). Brede Google-søgninger er i høj grad optaget af leverandørdokumentation, forumindlæg, YouTube og AI Overviews.
- **Strategien:** ét samlet engelsk autoritets-site (brand: VPSPlaybook.com eller VPSHandbook.com) drevet af ansigts- og stemmeløse YouTube-tutorials og copy-paste-guides, med en trinvis affiliate-portefølje.
- **Den vigtigste ændring i v3:** Byg ikke ti guider på forhånd. Start med **én pilot** på det samme site: en reproducerbar måling af, hvad n8n kræver af en billig VPS (1 GB mod 2 GB), inklusive en gendannelsestest. Brug målingerne til én engelsk artikel og én video. Lad de faktiske signaler — søgevisninger til artiklen, klik fra video til artikel, affiliate-klik og godkendte salg — afgøre, om og hvornår de næste guider bygges (SelfHostBench).
- **Forventning:** 3–6 måneder til første udbetalinger (på grund af godkendelse og fortrydelsesperioder) og 6–12 måneder til stabil indtægt. År 1 er et opbygningsår.

## 2. Sådan er de tre kilder forenet

| Uenighed | Kilderne siger | Beslutning i v3 |
| --- | --- | --- |
| Byg site nu, eller pilot først? | v1 og Masterrapporten: byg site med 10 guides. SelfHostBench: byg ikke endnu et VPS-site — lav én pilot, mål interessen, og sammenlign dokumenteret efterspørgsel, reproducerbare tests og regnestykket fra klik til godkendt provision | **Pilot først på samme site.** Domæne, minimal side, /go/, disclosure og samtykke sættes op i fase 0. Første pakke er piloten. Resten af indholdsplanen ligger bag en måleport ved dag 35–45. |
| Hostinger: hvornår og hvor meget? | v1: "40 %+ engangs (op til 60 % ved volumen)", ansøg dag 1–14. Masterrapporten: op til 40 %, max $300, 12+ måneders køb, kræver 1.000 besøgende/md., ansøg ved 1.000+ besøgende | **Rettet:** op til 40 % engangs (max $300 pr. salg); 60 % gælder kun AI Builder. Hostingers FAQ bekræfter kravet om mindst 1.000 besøgende/md. Ansøg først ved ca. 1.000 månedlige besøgende. |
| Hetzner | v1: kun credits i henvisning. Masterrapporten: programmet er permanent lukket | **Lukket:** ingen credits eller provision. Nævn Hetzner altid neutralt for troværdighedens skyld. |
| YouTube AI-mærkning | v1 og Masterrapporten: realistisk AI-lyd markeres ved upload | **Rettet:** AI-stemme, der læser eget script, kræver ingen AI-mærkning. Mærkning gælder kun realistisk syntetisk eller ændret indhold. "Paid promotion" skal afkrydses ved affiliate-links. |
| Vultr | v1: med ($35/salg, $100 kredit). Masterrapporten: fravalgt, indtil satserne er bekræftet skriftligt | **Valgfri:** programmet lover "op til $100", typisk $35 pr. kvalificeret referral. Brug kun Vultr som supplement, til satsen er bekræftet skriftligt. |
| Kinsta | v1: 5–10 % livstid | **Rettet:** $50–$500 engangs + 10 % månedlig livstid; 60 dages cookie. |
| Tempo og antal | v1: 2 pakker/uge, 10 pakker på 30 dage og 25–30 artikler på 75 dage. Masterrapporten: 1–2 pakker/uge. SelfHostBench: mål interessen, før du udvider | **1 pakke/uge** efter piloten og først efter måleporten. 10 pakker omkring dag 105–120. 25–30 artikler og 12–15 videoer (10 pakke-videoer + 2–5 korte opfølgere) ved dag 150. |
| Målgruppe og sprog | Alle tre: primært ikke- eller semi-tekniske brugere; engelsk. Masterrapporten: dansk er ikke et åbent hul | **Uændret:** 100 % engelsk. "Semi-teknisk" er den realistiske kernekøber. Dansk er kun en sekundær mulighed efter engelsk traktion. |

## 3. Målgruppe og sprog

### 3.1 Primær målgruppe

Små virksomhedsejere, freelancere, små bureauer og AI/no-code-brugere med et konkret økonomisk eller praktisk incitament til at købe en VPS:

- **SaaS-besparelser:** Vil spare penge på dyre månedlige abonnementer (Zapier, Make, n8n Cloud, Google Photos, ChatGPT Team, Adobe) ved at self-hoste open-source-alternativer på en billig VPS.
- **Opgradering fra delt hosting:** Vil flytte langsomme WordPress/WooCommerce-sider fra delt webhotel over på en hurtig VPS eller managed VPS.
- **Nul teknisk bøvl:** Efterspørger 100 % gennemprøvede copy-paste-guides og klare videoer uden at være Linux-ekspert.

**Præcisering:** Den realistiske kernekøber er "semi-teknisk" — kan følge trin og kopiere kommandoer, men vil ikke lære Linux. "Ikke-teknisk" er for bredt; mange i den gruppe ser slet ikke terminalvideoer. Al kommunikation skal derfor undgå jargon og vise præcis, hvad der skrives hvor.

**Bevidste fravalg:** Hardcore Linux-udviklere (bruger egen viden og dokumentation og køber ofte billige servere uden affiliate-udbetaling) samt unge gamere (lavere betalingsvilje og høj opsigelsesrate efter 1–2 måneder).

### 3.2 Hvorfor engelsk — fem kilder og et dansk SERP-tjek

| Kilde | Nøgletal og konsekvens |
| --- | --- |
| Grand View Research og Fortune Business Insights (2026) | Globalt webhostingmarked: $173,1–178,8 mia. Nordamerika står alene for 41–44,3 % ($72,9 mia., heraf $64,9 mia. i USA) mod hele Europa på $49,8 mia. SMV'er udgør 50,18 % af efterspørgslen. |
| Cognitive Market Research, eMarketer og PMA (2025–2026) | Globalt affiliate-marked: ca. $18,4–18,5 mia., hvor Nordamerika tegner sig for ca. 40 % ($12–13,6 mia. årligt i USA). |
| W3Techs (dec. 2026) og Ethnologue (2025/2026) | Engelsk har 1,5 mia. brugere og udgør 49,4 % af alle hjemmesider mod 0,4 % for dansk. |
| EF English Proficiency Index (2026, 2,3 mio. testede) | Danmark nr. 3 i verden (score 612, læsning 637), Sverige 1, Østrig 2, Tyskland 4, Holland 5. Teknisk interesserede nordeuropæere søger alligevel på engelsk. |
| MilX, AIR Media-Tech og LenosTube (2025–2026) | Engelsk YouTube-indhold giver ca. 60 % højere annonceværdi pr. 1.000 visninger ($10,26 CPM / $5,64 RPM på engelsk mod $6,38 / $3,51 på dansk; USA $14,67 mod DK $9,13). |
| Google.dk SERP-tjek (20. dec. 2026, fra Masterrapporten) | Dansk er ikke et bredt åbent hul: IDHosting Academy har allerede 14 opdaterede danske VPS-guides (SSH, Ubuntu, WordPress, Docker Compose), og One.com dækker basale Docker-guides. Dansk er kun en sekundær mulighed efter engelsk traktion. |

**Forbehold:** RPM-tallene kommer fra brancheblogs og estimatorer, ikke fra Googles officielle tal. Markedstallene stammer fra leverandørrapporter. De er retningsgivende. Beslutningen står dog fast: engelsk er rigtigt for et globalt publikum.

## 4. Konkurrence og søgeord (pr. 20. december 2026)

SERP-analysen i Masterrapporten viser et tydeligt mønster: Brede søgninger (fx "how to set up a vps" og "nginx reverse proxy") domineres af officiel dokumentation, udbyderblogs, Reddit, YouTube og Google AI Overviews. Kommercielle pengesider ("best vps for wordpress") er fyldt med annoncer og affiliate-lister og bør først udgives, når domænet har opbygget autoritet. Indgangen for et nyt site er konkrete, problemorienterede long-tails og SaaS-erstatninger.

| Søgeord eller kategori | Volumen og KD | Konkurrencebillede og rolle |
| --- | --- | --- |
| vps hosting / best vps hosting (USA) | 27.000 (KD 86) / 2.600 (KD 71) (KWS Trends) | For dyrt og tungt for et nyt site. Undgå som direkte mål i år 1. |
| vps setup guide / ubuntu vps setup | 100–300 (KD 15–25) / 300–700 (KD 20–30) [S] | Fragmenteret SERP uden én samlet, testet end-to-end-guide. Stærk pillar-indgang. |
| docker on vps / docker compose vps | 300–800 (KD 15–25) / 100–300 (KD 10–20) [S] | Forum og udbyderdokumentation fylder; reelt hul i en samlet produktionsguide (secrets, healthchecks, logs, rollback). |
| nginx reverse proxy docker compose | 50–200 (KD 5–15) [S] | Lav volumen, men meget specifik købs- og løsningsintention (SSL, WebSockets, 502-fejl). |
| self-host n8n / coolify vs dokploy / open webui / immich | Trenddrevet (høj GitHub- og YouTube-efterspørgsel) | Højeste købsintention: brugerne har et konkret økonomisk incitament til at købe en VPS med det samme. |
| best vps for wordpress / best vps for docker | 300–800 (KD 40–55) / 50–200 (KD 20–30) [S] | Kommercielle pengesider. Udgives først i fase 3, når de første 8 guides har bygget autoritet. |

**Forbehold:** Tal markeret med [S] er skøn fra Masterrapporten og bør valideres i Ahrefs, Semrush eller Google Keyword Planner, før den endelige prioritering låses.

**Differentiering (SelfHostBench):** En stikprøve i søgeresultaterne fandt allerede guider med Docker Compose, HTTPS, backup og gendannelse. En generisk installationsguide er derfor ikke nok i sig selv. Det, andre ikke viser, er målinger og førsthåndserfaring: RAM-forbrug ved tomgang og under last, hvor og hvornår en billig server fejler, og hvor lang tid en gendannelse tager. Det er pilotens svar i afsnit 8.

## 5. Arkitektur, stack og hardware-virkelighed

### 5.1 Ét autoritets-site

Alt indhold samles på ét stærkt .com-domæne koblet til én YouTube-kanal:

- **Topical Authority (Graphite/theStacc, juli 2026 — 332 URL'er, 300+ SEOs):** 88 % af SEO-eksperterne vurderer tematisk autoritet som afgørende. Domæner med høj tematisk dybde når 5.000 sidevisninger ca. 20 dage hurtigere, og ranking-løftet kræver mindst 25–30 tæt sammenlinkede artikler på ét domæne.
- **Google Spam Updates (2026):** "Creating multiple sites to hide the scaled nature of the content" og "thin affiliation" straffes eksplicit i både Google Search og AI Overviews. Google nævner samtidig, hvad der gør en affiliate-side god: prismæssig merinformation, originale anmeldelser, grundig test og vurdering, navigation og sammenligninger.
- **Simply.com år-2-omkostning (fra kilderne, bekræft ved køb):** Introprisen i år 1 er lav (4,95 kr./md. + 15,75 kr. for .com), men fornyelse fra 1. januar 2026 koster 69,95 kr./md. (839,40 kr./år) + 154,69–169,00 kr./år pr. .com-domæne. 20 sites ville give en fast regning på ca. 20.000 kr./år fra år 2.

### 5.2 Teknisk stack

| Komponent | Valgt løsning | Formål og bemærkning |
| --- | --- | --- |
| Domæne | 1 stærkt .com-domæne | Køb år 1 hos Simply (~16 kr.) eller direkte hos Cloudflare Registrar (~75 kr./år). Flyt før fornyelse. Tjek ledigt YouTube-handle og varemærke. |
| Hjemmeside | Astro eller Hugo på Cloudflare Pages (0 kr./md.) | Statisk, lynhurtigt og uden servervedligeholdelse. Alternativt 1 Simply/WordPress-site i år 1. |
| /go/-redirects | Cloudflare Pages `_redirects` (302) eller WP-plugin | Centrale links som /go/digitalocean/ til sporing og nem udskiftning. Linker i artiklerne har `rel="sponsored noopener"`. |
| Tutorial- og test-VPS | 1 rigtig VPS med fuld root og Docker (~35–45 kr./md.), fx Hostinger KVM eller DigitalOcean | Nødvendig for autentiske, gennemtestede guides og skærmoptagelser. Til piloten bruges 1 GiB og 2 GiB (se 5.3). |
| Lager og backup | Ultra.cc Steel 8 TB / 50 Gbit (allerede betalt) | Har ikke root, Docker eller Proxmox. Bruges udelukkende som 6,3 TB medie- og backup-arkiv til rå 4K-optagelser og scripts. |
| E-mail | MailerLite eller Brevo (gratisplan) | Lead magnet fra dag 1: sikkerhedstjeklisten og Docker Compose-pakken. Double opt-in. |
| Analytics | Cloudflare Web Analytics og Google Search Console | Cookieless og gratis. GSC til søgevisninger; kræver ikke samtykkebanner. |

### 5.3 Hardware-virkelighed og n8n-fælder (SelfHostBench)

- **n8n er følsomt over for arbejdsbelastning.** Hukommelsesforbruget afhænger bl.a. af datamængde og samtidige kørsler. En app, der starter, er ikke nødvendigvis stabil under belastning.
- **PostgreSQL er ikke hele backupen.** n8n skal fortsat have adgang til den nøgle, der beskytter gemte legitimationsoplysninger. En gendannelse er først bestået, når et workflow både findes og faktisk kan køre med en gemt testforbindelse.
- **Kendt pris, ukendt indtjening (DigitalOcean):** Basic med 1 GiB koster $6/md. og 2 GiB $12/md. Med ugentlig serverbackup: $7,20 og $14,40/md., før eventuel skat, domæne og separat backup. Timeprisen er lav nok til, at piloten kan køre på korttidslejede servere i nogle dage. Affiliateprogrammet giver 10 % i 12 måneder: Ved $12 i provisionsberettiget månedsforbrug er det $1,20 pr. aktiv kunde pr. måned.
- **Et negativt resultat er også et resultat.** Viser testen, at 1 GB ikke er stabilt til n8n under last, er det en ærlig og nyttig konklusion — og et stærkt indhold til videoen og artiklen.

## 6. Affiliate-portefølje og indtægtstrappe (verificeret december 2026)

Porteføljen bygges trinvis: åbne programmer fra dag 1, programmer der vil se en side med indhold efter 5–10 guides, og volumenprogrammer ved 1.000+ månedlige besøgende.

| Udbyder | Satser og vilkår (dec. 2026) | Cookie og udbetaling | Hvornår | Rolle |
| --- | --- | --- | --- | --- |
| DigitalOcean (Awin) | 10 % af kundens månedlige forbrug i 12 måneder. Åbent for alle. | Via Awin. | Dag 1 | Løbende indtægt og stærkt tech-brand; $1,20/md. pr. aktiv kunde ved $12 forbrug. |
| RackNerd | 15 % løbende på KVM VPS (også fornyelser); 10 % på dedikeret. | Følger programmet. | Dag 1 | Budget-VPS og løbende provision. |
| xCloud | Op til 20 % løbende i 12 måneder på serverpaneler og managed VPS. | Min. $100. Månedlig. | Dag 1 | 1-klik n8n, Open WebUI og WordPress uden Linux-kode. |
| Contabo (CJ) | Fast engangs-CPA: €20–€170 for VPS (€20–€95 for Storage VPS). | 45 dages cookie. | Dag 1 / fase 2 | Høj-RAM og storage: Immich, Nextcloud. |
| UpCloud | €10 trial + €20 første betaling + €100 ved €150 forbrug (op til €130 pr. kunde). Brugeren får €200 i gratis kredit. | Manuel godkendelse. | Efter 5–10 guides | Stærk YouTube-krog (€200 testkredit) og EU-fokus. |
| Cloudways (in-house) | Hybrid: $30 + 7 % livstid. Eller Slab: op til $125 pr. salg. | 90 dage. Min. $250 PayPal; salget godkendes efter 2 betalte fakturaer. | Efter 5–10 guides | Ægte passiv indkomst (managed WordPress og WooCommerce). |
| Hostinger (in-house) | Op til 40 % engangs af første køb (KVM 1/2/4/8), max $300, kun 12+ måneders køb. 60 % gælder kun AI Builder-tilbud. | 30 dage; 3 godkendte salg; min. $100 PayPal; manuel godkendelse. | Ved ca. 1.000+ månedlige besøgende | Volumen-motor på pengesider og begynderguides. |
| Kinsta | $50–$500 engangs + 10 % månedlig livstid (af planens månedspris, uden add-ons). | 60 dage; PayPal. | Senere (high-ticket) | Managed WordPress. |
| Liquid Web (Impact) | Op til $1.500 pr. salg. Liquid Web oplyser typisk $100–$1.500 og et gennemsnit på $250. | 90 dage; udbetalt 15 dage efter salget er låst. | Senere (high-ticket) | Managed VPS og B2B. |
| Vultr (valgfri) | "Op til $100" pr. referral; typisk $35 pr. kvalificeret referral. Brugeren får $100 i kredit og skal være aktiv 30+ dage. | 30 dage; min. $100. | Kun hvis satsen bekræftes skriftligt | Ekstra YouTube-krog til testkredit. |

**Fravalgt som indtægtsgrundlag:** Hetzner (programmet er lukket — nævnes altid neutralt for troværdighed), Akamai/Linode (kun $25 kontokredit), OVHcloud og Scaleway (kun B2B), Kamatera (satser ikke bekræftet) samt Netcup (10 % livstid, men kun for registrerede virksomheder). Vultr står som valgfri, indtil satsen er bekræftet skriftligt.

**Sådan ansøger vi:** Dag 1–3: DigitalOcean (Awin), RackNerd, xCloud og Contabo. Efter 5–10 publicerede guides: UpCloud og Cloudways. Ved ca. 1.000 månedlige besøgende: Hostinger (Hostingers FAQ kræver en blog, social side eller YouTube-kanal om IT eller online business med mindst 1.000 besøgende). Kinsta og Liquid Web senere. Byg ikke indhold, der afhænger af et program, du ikke er godkendt til endnu — brug neutrale links og Hetzner som fallback.

**Økonomisk virkelighed:** Den løbende andel er lille pr. kunde. DigitalOcean giver $1,20/md. pr. aktiv kunde ved $12 forbrug — 50 aktive kunder giver ca. $60/md. Cloudways giver 7 % af $40 = $2,80/md. pr. kunde. 20 aktive Cloudways-kunder giver ca. $56/md. (ca. 390 kr./md.). De faste bonusser (UpCloud op til €130 pr. kunde, Hostinger ca. $60–$80 for et typisk 24-måneders køb, Contabo €20–€170) bærer indtjeningen det første halve år. Første udbetalinger tager 3–6 måneder på grund af godkendelse og fortrydelsesperioder.

## 7. Trafikmotor: ansigtsløs YouTube + copy-paste-blog

**Hvorfor YouTube først:** Når Google AI Overviews og nulklik tager en stor del af trafikken på brede søgeord, er YouTube den hurtigste genvej til de første 1.000 besøgende og de første salg — uden om Googles 6–12 måneders sandkasse. Bloggen og e-mail-listen er den økonomiske motor; YouTube er motoren, der fodrer dem.

**Format (ingen ansigt, ingen egen stemme):** 4K-skærmoptagelse i OBS Studio med auto-zoom på knapper og terminal samt en klar engelsk AI-stemme (fx ElevenLabs) eller en knivskarp "no-talk"-tutorial med tydelige tekstbokse og kapitler. Videoerne er 6–10 minutter og viser egne optagelser fra test-VPS'en.

**YouTube-regler (rettet og verificeret december 2026):**

- **Faceless og AI-stemme er tilladt.** En AI-stemme, der læser dit eget script, kræver ingen AI-mærkning. Mærkning ("altered or synthetic content") kræves kun, når indholdet er realistisk syntetisk eller ændret — fx en rigtig person, der ser ud til at sige noget, de ikke sagde. (v1 og Masterrapporten skrev, at realistisk AI-lyd altid markeres; det er for bredt.)
- **Originalitet og "inauthentic content":** YouTube-monetiseringspolitikken (omdøbt juli 2025) afviser mass-produceret, generisk, gentaget eller manipulerende indhold. Egne scripts, egne optagelser og varierede videoer er kravet.
- **Affiliate-links er tilladt**, men YouTube siger, at overdreven affiliate-posting i dedikerede konti kan være spam. Praktisk regel: videoerne skal have værdi i sig selv; 3–5 links pr. beskrivelse; ikke en kanal, der mest er en linkliste.
- **"Paid promotion" skal afkrydses** ved videoer med affiliate-links eller sponsorater (YouTube kalder det sponsorer, anbefalinger eller andre kommercielle relationer). Feltet giver en label ved starten af videoen.
- **Links i Shorts-beskrivelser og kommentarer er ikke klikbare.** Shorts skal føre til den lange video eller kanalprofilen.

**Konverteringstragt:** Læg aldrig hele `docker-compose.yml` i YouTube-beskrivelsen. Link direkte til copy-paste-guiden på eget domæne og brug centrale redirects (/go/udbyder), så affiliate-links kan spores og opdateres ét sted, når fx UpCloud, Cloudways eller Hostinger godkendes. Læg affiliate-disclosure øverst i beskrivelsen og sig det i videoen (se afsnit 11).

## 8. Indholdsplan: pilot, pillar og de ti pakker

Indholdsplanen kombinerer de stærkeste SaaS-erstatninger (højeste købsintention) med de stærkeste tekniske SEO-huller (langsigtet Google-trafik). De otte første pakker opbygger troværdighed og trafik; de to pengesider udgives bagefter. Sammenlignet med Masterrapportens 10-guide-plan er n8n-guiden gjort til en målt pilot og lagt først, og de to første pakker er byttet rundt, så målingen kommer før pillar-guiden.

| Nr. | Emne og arbejdstitel | Rolle | Primær affiliate |
| --- | --- | --- | --- |
| 1 | Can n8n Run Reliably on a $6 VPS? 1 GB vs. 2 GB Tested (pilot) | Pilot og flagskib | DigitalOcean, xCloud; Contabo |
| 2 | How to Set Up an Ubuntu 24.04 VPS from Scratch (Security, SSH, Firewall & Backups) | Pillar og lead magnet | DigitalOcean, RackNerd, xCloud |
| 3 | Dokploy vs. Coolify on a VPS: Which Free Self-Hosting Panel Should You Choose? | Sammenligning | RackNerd, DigitalOcean, xCloud |
| 4 | How to Self-Host Open WebUI on a VPS (Private ChatGPT for Your Team for $5/mo) | SaaS-erstatning | DigitalOcean, xCloud |
| 5 | Deploy Docker Compose to a VPS: Production Checklist (Secrets, Healthchecks, Logs & Rollback) | Teknisk long-tail | DigitalOcean, RackNerd |
| 6 | Nginx as a Reverse Proxy on a VPS with Docker Compose & Auto-SSL (Fixing 502 Errors) | Teknisk long-tail | DigitalOcean, RackNerd |
| 7 | Ditch Google Photos Forever: Self-Host Immich on a Cheap Storage VPS | SaaS-erstatning | Contabo (Storage VPS) |
| 8 | How to Back Up a VPS and Actually Test the Restore | Tillid og lead magnet | DigitalOcean, RackNerd, xCloud |
| 9 | Best VPS for Self-Hosting & Docker: Tested and Compared | Pengeside 1 | Hostinger, UpCloud, Cloudways, DigitalOcean |
| 10 | Best VPS for WordPress & WooCommerce (Managed vs. Unmanaged) | Pengeside 2 | Cloudways, Hostinger, UpCloud, Contabo |

### 8.1 Piloten (pakke 1)

- **Arbejdstitel:** "Can n8n Run Reliably on a $6 VPS? 1 GB vs. 2 GB Tested". Brug først "Tested", når forsøget er gennemført og dokumenteret.
- **Trin 1 — sammenlign samme opsætning på to serverstørrelser:** Brug 1 og 2 GiB med samme n8n-version, database, testdata og arbejdsbelastning. Kør et simpelt webhook-flow og et flow, der behandler en større fil. Registrér RAM ved tomgang og under belastning, vellykkede kørsler og fejl.
- **Trin 2 — gendan på en frisk server:** Gendan database og nødvendige n8n-data, inklusive nøglen til de gemte legitimationsoplysninger. Kontrollér både at et workflow findes, og at det faktisk kan køre med en gemt testforbindelse. Notér tiden fra start på gendannelsen til første vellykkede kørsel. Brug kun testdata.
- **Trin 3 — mål interesse, før du udvider:** Udgiv ét samlet forløb. Se efter søgevisninger til artiklen, klik fra video til artikel og klik til udbyder. Hold godkendte salg adskilt fra klik. Brug de faktiske signaler til at vælge næste emne.
- **Blogindhold:** Testopsætning, RAM-tabel (2 GB test, 4 GB produktion, 8 GB queue mode), færdig Docker Compose med PostgreSQL 17 + Caddy auto-SSL, opdateringskommandoer, ærlige fejlmønstre og en advarsel om, at self-hosted Business koster fra ca. €800/md. (Community Edition er gratis). n8n Cloud koster $24/md. (€24) for 2.500 kørsler og $60/md. (€60) for 10.000 kørsler; Pro 50k koster $145/md.

### 8.2 Pillar-guiden (pakke 2)

"How to Set Up an Ubuntu 24.04 VPS from Scratch (Security, SSH, Firewall & Backups)" er pillar-guiden, som alle efterfølgende videoer linker direkte til. Indhold: SSH-nøgler, deaktivering af root-login, UFW-firewall, Fail2Ban, automatiske sikkerhedsopdateringer og backup — samt en downloadbar tjekliste og et bash-script som lead magnet til e-mail-listen. Primær affiliate: DigitalOcean, RackNerd og xCloud; managed-opsalg til Cloudways, når den er godkendt ("Vil du slippe for manuel server-sikkerhed? Brug managed VPS her").

### 8.3 Pakkerne 3–10

- **3 — Dokploy vs. Coolify:** Side-by-side (RAM-forbrug, UI, backups, 1-klik-apps) og 1-linjes installationskommandoer til begge. Dokploy (600+ skabeloner, Docker Swarm + Traefik) og Coolify (poleret UI, bredt 1-klik-katalog) er årets mest omtalte Heroku/Vercel-erstatninger.
- **4 — Open WebUI:** Sikker Docker Compose, domæne + HTTPS via Caddy/Traefik, tilslutning af API-nøgler (OpenAI, Claude, Gemini) og brugerrettigheder. Vær ærlig: VPS $5/md. + egne API-omkostninger. Open WebUI har passeret 160.000+ GitHub-stjerner.
- **5 — Docker Compose i produktion:** Secrets, healthchecks, logs og rollback — et dokumenteret hul i SERP'en.
- **6 — Nginx reverse proxy med Auto-SSL:** SSL, WebSockets og fejlfinding af 502-fejl; lav volumen, men meget specifik løsningsintention.
- **7 — Immich på storage-VPS:** Færdig Docker Compose, mobil-app-tilslutning og automatisk off-site backup (Backblaze B2/Cloudflare R2, som koster ekstra). Immich har ca. 110.000+ GitHub-stjerner og matcher Contabos faste CPA på Storage VPS.
- **8 — Backup og testet gendannelse:** Opbygger tillid, genbesøg og fungerer som den anden lead magnet. Bygger videre på erfaringerne fra pilotens gendannelsestest.
- **9–10 — Pengesiderne:** "Best VPS for Self-Hosting & Docker: Tested and Compared" og "Best VPS for WordPress & WooCommerce (Managed vs. Unmanaged)". Udgives først, når de første 8 pakker har bygget autoritet. Forklar test- og rangeringskriterier (se afsnit 11).

## 9. Økonomimodel og mål for dag 30/60/90

### 9.1 Omkostninger

| Post | Beløb pr. måned |
| --- | --- |
| Domæne (.com) | ca. 6 kr. (75 kr./år hos Cloudflare Registrar; evt. ca. 16 kr. år 1 via Simply-intro) |
| Site (Astro/Hugo på Cloudflare Pages) | 0 kr. |
| Analytics (Cloudflare Web Analytics) og Search Console | 0 kr. |
| E-mail (MailerLite/Brevo gratisplan) | 0 kr. indtil ca. 500–1.000 abonnenter |
| Lab-VPS | 35–45 kr./md. — eller DigitalOcean Basic: 1 GiB $6/md., 2 GiB $12/md. Ugentlig backup: $7,20 og $14,40/md. Piloten kan køre på timepris i nogle dage. |
| AI-stemme (ElevenLabs, valgfri) | 0–150 kr. (gratisplan eller ca. $5–$22/md.) |
| Lager og backup (Ultra.cc) | 0 kr. (allerede betalt) |
| **I alt** | **ca. 40–200 kr./md.; typisk 50–110 kr./md. (ca. $7–16)** |

### 9.2 Regneeksempler pr. udbyder

Alle beløb er før skat og gebyrer og bygger på antagelser om ordreværdi. De er illustrationer, ikke løfter.

| Udbyder | Model | Regneeksempel | Beløb |
| --- | --- | --- | --- |
| DigitalOcean | 10 % i 12 mdr. | Kunde på $12/md. | $1,20/md. i 12 mdr. = ca. $14 |
| DigitalOcean | 10 % i 12 mdr. | Kunde på $24/md. | $2,40/md. i 12 mdr. = ca. $29 |
| xCloud | Op til 20 % i 12 mdr. | Kunde på $15/md. | ca. $3/md. i 12 mdr. = ca. $36 |
| Cloudways | Hybrid $30 + 7 % livstid | Kunde på $40/md. | $30 + $2,80/md. |
| Contabo | Fast CPA | Cloud VPS 8 / Storage VPS | €55 engangs / €20–€95 |
| UpCloud | Trappetrukket bonus | Kunde med €150 forbrug | op til €130 engangs |
| Hostinger | 40 % af første køb (12+ mdr.), max $300 | KVM 2, 24 mdr., første køb ca. $170 | ca. $68 engangs |
| Kinsta | $50–$500 + 10 % livstid | Plan $35/md. | fx $100 + $3,50/md. |
| Liquid Web | Op til $1.500 pr. salg | Managed VPS | typisk $100–$1.500 (gns. $250 ifølge LW) |

### 9.3 Trage-model (funnel) med antagelser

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

### 9.4 Realistiske forventninger og tid til penge

- **Sværhedsgrad og tidshorisont:** Høj. Forvent 3–6 måneder til første udbetalinger (på grund af 30–90 dages godkendelse og fortrydelsesperiode) og 6–12 måneder, før indtægten er stabil.
- **År 1 (scenarier, ikke prognoser):** Ved ren Google-SEO alene er et realistisk gulv 0–€300/md. i år 1. Lykkes YouTube-tragten på de høj-konverterende SaaS-erstatninger, er potentialet $500–$3.000/md. i måned 6–12 — med faste udgifter på under 50–200 kr./md. (Masterrapportens tal; piloten og målene i 9.5 er mere forsigtige og bruges som styringsværktøj).
- **Break-even er lav:** Ét Hostinger-salg (ca. $60–$80) dækker ca. 4–11 måneders drift (ved 50–110 kr./md.). Ét Cloudways-hybridsalg ($30 upfront) dækker 2–4 måneder. Med DigitalOcean alene ($1,20/md. pr. aktiv kunde) kræver 50 aktive kunder ca. $60/md. Flaskehalsen er ikke omkostningerne — den er at få de første salg og den første trafik.

### 9.5 Mål for dag 30, 60 og 90 (basisscenarie, kumulativt med mindre andet står)

| Måltal | Dag 30 | Dag 60 | Dag 90 |
| --- | --- | --- | --- |
| Pakker publiceret (guide + video) | 1–2 | 4–6 | 6–8 |
| Artikler i alt (inkl. pilot, pillar og støtteartikler) | 2–4 | 7–10 | 12–16 |
| YouTube-visninger, seneste 28 dage | 30–200 | 300–1.200 | 800–2.500 |
| Site-besøg, seneste 28 dage | 20–100 | 100–400 | 250–800 |
| Affiliate-klik (/go/), seneste 28 dage | 2–12 | 15–50 | 30–90 |
| Salg (kumulativt) | 0–1 | 1–3 | 2–5 |
| Provision (kumulativt, før skat) | $0–$40 | $20–$120 | $50–$300 |
| Recurring pr. md. ved dagens udgang | ca. $0 | $0–$8 | $5–$20 |
| E-mail-abonnenter | 2–15 | 20–60 | 40–120 |

Målene er sat efter pilot-først-planen (afsnit 10) og trage-modellen. Dag 90 er ikke et indtjeningsmål — det er et lærings- og retningsmål. De første penge kommer ofte i måned 3–6.

### 9.6 Beslutningsporte

| Port | Spørgsmål | Grønt lys | Justér | Stop eller pause |
| --- | --- | --- | --- | --- |
| Port 1: dag 35–45 | Virker piloten, og kommer der interesse? | Forsøget er gennemført og dokumenteret; artikelvisninger, klik fra video til artikel og /go/-klik registreret; godkendte salg holdt adskilt fra klik | Testen er gennemført, men trafikken er svag: skift titel, thumbnail og emnevalg før næste pakke | Testen kan ikke gennemføres inden for rimelig tid (fx over 30 t): vælg et enklere emne |
| Port 2: dag 60 | Kommer der klik, og holder tempoet? | Mindst 15 affiliate-klik/md. og mindst 1 salg; visninger vokser; tid pr. pakke ≤ 18 t efter 3 pakker | 8–14 klik/md.: skift titler, thumbnails og CTA; tilføj en sammenligning | Under 8 klik/md. og 0 salg: find fejlen (godkendelse, sporing, linkplacering, emne) |
| Port 3: dag 90 | Skal vi bygge pengesider og skalere? | Mindst 2 salg kumulativt, visninger stigende måned over måned, mindst 1 recurring-kunde | 1 salg: behold 1 pakke/uge, skift de 3 svageste emner, udbyg top 3 | 0 salg og under 20 klik/md. efter to justeringer: pivotér format/emne eller sæt på pause |
| Port 4: dag 120–150 | Skalere eller konsolidere? | 10 pakker inkl. begge pengesider; 12–15 videoer; 25–30 artikler; ansøg Hostinger ved 1.000+ besøgende | Færre pakker: konsolidér top 3 og udskyd pengeside 2 | Ingen vækst: skær ned til 1 artikel/uge og genbeslut om 60 dage |

**Ledende indikatorer før salg:** visningstid og klik på links (YouTube Studio), /go/-klik, sidevisninger, e-mail-tilmeldinger. **Laggende indikatorer:** salg og provision. Døm ikke projektet på salg alene før dag 60.

## 10. Realistisk tidsplan (én person)

V1-planen satte 2 komplette pakker om ugen fra dag 15 (10 pakker på 30 dage) og 25–30 artikler på 75 dage. Masterrapporten satte 1–2 pakker om ugen. SelfHostBench anbefaler at måle interessen efter én pilot, før man bygger videre. V3-planen bruger derfor 1 pakke om ugen efter piloten og flytter 25–30-artikelmålet til fase 4 (dag 121–150).

### 10.1 Tidsbudget pr. pakke

| Del | Første gang | Rutineret |
| --- | --- | --- |
| Test på lab-VPS og noter (pilotens test: 4–6 t) | 3–4 t | 2–3 t |
| Artikel (research, skrivning, skærmbilleder, interne links) | 4–6 t | 3–4 t |
| Video (manuskript, optagelse i OBS, klip, AI-stemme, undertekster) | 6–10 t | 4–6 t |
| Publicering, SEO, /go/-links og kontrol | 1–2 t | 1 t |
| **I alt pr. pakke** | **14–22 t (pilot 16–24 t)** | **10–14 t** |

Én pakke om ugen er ca. 2–3 arbejdsdage. To pakker om ugen kræver 20–44 t/uge og er først realistisk, når tid pr. pakke er målt under 12 t i mindst 4 uger.

### 10.2 Faser og leverancer

Målene for dag 30/60/90 står i afsnit 9.5. Tabellen her viser leverancerne og porten for hver fase.

| Fase | Dage | Leverancer | Port ved fasens slutning |
| --- | --- | --- | --- |
| Fase 0: Fundament og pilotforberedelse | 1–14 | Domæne valgt og købt (VPSPlaybook.com eller VPSHandbook.com — bekræft hos registrar og YouTube); site på Cloudflare Pages eller 1 WordPress; /go/-redirects; disclosure-, privatlivs- og cookiepolitik; samtykkeløsning hvis nødvendig; cookieless analytics; Google Search Console; e-mail-værktøj med lead magnet; lab-VPS med Docker; adgang til 2 GiB-server til piloten (fx timeleje); affiliate-ansøgninger sendt: DigitalOcean (Awin), RackNerd, xCloud, Contabo; long-tails valideret i Keyword Planner/Ahrefs | Site live med disclosure og samtykke; testmiljø klar; programmer ansøgt |
| Fase 1: Pilot og pillar | 15–35 (uge 3–5) | Gennemfør 1 GB vs. 2 GB-testen og gendannelsestesten; skriv artikel og lav video til piloten; publicér pillar-guiden (Ubuntu 24.04) som artikel og video; evt. 1 kort støtteartikel | 2 pakker live; målinger dokumenteret |
| Port 1: Mål interesse | 35–45 | Læs artikelvisninger, klik fra video til artikel og /go/-klik; vælg næste emne ud fra signalerne | Gate 1 i 9.6 |
| Fase 2: Udvid, 1 pakke/uge | 46–75 (uge 7–11) | 4 pakker mere fra kandidatlisten: Dokploy vs. Coolify, Open WebUI, Docker Compose i produktion, Nginx reverse proxy + Auto-SSL. Ansøg UpCloud og Cloudways efter 5–10 guides. | 6 pakker; 10–14 artikler |
| Fase 3: Pengesider og konsolidering | 76–120 (uge 12–18) | De sidste 4 pakker: Immich, backup og testet gendannelse, pengeside 9 og pengeside 10. 1–2 støtteartikler om ugen. Besparelsesberegner, hvis tiden holder. Hostinger ansøges ved 1.000+ månedlige besøgende. Optimér top 3. | 10 pakker; 18–22 artikler; gate 2 og 3 |
| Fase 4: Skalering | 121–150 (uge 19–22) | 25–30 artikler i alt (støtteartikler fra 18–22) og 2–5 korte opfølgervideoer, så totalen bliver 12–15 videoer. Opdatér de 10 vigtigste sider med versionsdato. Gennemfør port 4 og læg næste kvartalsplan. | 25–30 artikler; 12–15 videoer; gate 4 |

**Buffer:** Læg 1 uges buffer ind i fase 0/1 (jul og nytår, sygdom). Hvis en uge glider, flyttes pakken — man henter den ikke igen ved at lave to i samme uge.

**Løbende fra dag 1:** e-mail-opsamling (lead magnet), disclosure og samtykke på plads før første affiliate-link, og et lille regneark med de 9 måltal fra afsnit 9.5 udfyldt hver uge.

## 11. Krav til affiliate-disclosure og cookie-samtykke

Dette afsnit er en arbejdsvejledning, ikke juridisk rådgivning. Reglerne gælder for et globalt site med læsere i USA, UK og EU/Danmark. Få en dansk advokat eller revisor til at gennemgå siderne før lancering, og tjek reglerne igen hvert år.

### 11.1 Hvorfor det er et krav

- **Dansk markedsføringslov og Forbrugerombudsmanden:** Affiliate-links er reklame. Forbrugerombudsmanden kræver, at et reklamelink markeres tydeligt som reklame — fx "Reklamelink" eller "Annoncelink" — oven over eller i direkte forlængelse af linket. En note til sidst i artiklen eller ordet "affiliate link" alene er ikke nok.
- **USA (FTC):** Endorsement Guides kræver en klar og tydelig disclosure tæt på linket. Den skal være synlig uden at skulle scrolles forbi eller klikkes væk.
- **UK (ASA/CAP):** Affiliate-indhold skal tydeligt kunne genkendes som reklame (fx "Ad" eller "Affiliate link").
- **EU:** UCPD og Omnibus skærper kravene til gennemsigtighed. Ved ranglister og anmeldelser skal det forklares, hvordan rangeringen er lavet, og om anmeldelser er verificeret.
- **Google:** Thin affiliation og skjult kommercielt indhold er spam. Affiliate-links bør have `rel="sponsored"`. Google nævner selv original test, sammenligning og prismæssig merinformation som det, der gør en affiliate-side god.
- **GDPR og cookie-regler:** Samtykke kræves, før ikke-nødvendige cookies eller lignende lagres eller læses på brugerens enhed. Samtykket skal være frivilligt, specifikt, informeret og lige så let at trække tilbage, som det var at give.

### 11.2 Affiliate-disclosure — sådan gør vi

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

> [DigitalOcean](/go/digitalocean/) (ad link) — $6/mo for the 1 GB droplet we tested

På YouTube:

- Sig det i videoen: "Quick note: the links in the description are affiliate links. If you sign up through them, we may earn a commission at no extra cost to you."
- Vis teksten på skærmen ved det første link eller i beskrivelsen.
- Læg som de første linjer i beskrivelsen, før linkene: "Disclosure: Some links below are affiliate links. If you sign up through them, we may earn a commission at no extra cost to you. It helps fund our lab and testing."
- Afkryds "paid promotion" i YouTube Studio, når videoen indeholder affiliate-links eller sponsorater.
- Ingen affiliate-links i Shorts-kommentarer eller som skjulte kommentarlinks (de er ikke klikbare og ser spammy ud).

Ranglister og påstande: Hvis titlen siger "best", "top" eller "cheapest", skal kriterierne stå i artiklen. Sammenlign priser med dato og forbehold. Ingen garantier om besparelser eller indkomst.

Løbende kontrol: Hver ny artikel tjekkes mod tjeklisten i 11.4, før den publiceres. Hvert kvartal gennemgås affiliate-sider, priser og linklabels.

### 11.3 Cookie-samtykke og tracking — sådan gør vi

**Grundregel:** Alt, der ikke er strengt nødvendigt, kræver forudgående samtykke. Det gælder cookies, pixels, localStorage og embeds, der sætter cookies. Samtykke må ikke være forud afkrydset, og "Afvis alle" skal være lige så synlig som "Acceptér alle".

Anbefalet minimal opsætning i år 1 — uden samtykkebanner:

- **Analytics:** Cloudflare Web Analytics. Cookieless, gratis og måler sidevisninger uden cookies eller personlig data. Dermed intet samtykkebehov for analytics. Google Search Console bruges til søgevisninger; det er uden cookies på sitet.
- **Affiliate-klik:** Egne /go/-redirects tæller klik aggregat uden at gemme IP-adresser eller sætte cookies. Alternativt: brug kun UTM-tags og udbyderens dashboard det første kvartal.
- **Video-embeds:** Brug `youtube-nocookie.com` (privacy-enhanced mode) eller en klik-for-at-indlæse-løsning, så YouTube ikke sætter cookies før et klik. Skriv det i cookiepolitikken.
- **Fonte og scripts:** Selv-host fonte, og undgå tredjeparts-CDN'er og trackere. Ingen Google Fonts, ingen Facebook-pixel, ingen Google Analytics i år 1.
- **E-mail:** Double opt-in, tydeligt afmeldingslink og kun nødvendig data. MailerLite/Brevo er databehandler; nævn dem i privatlivspolitikken.

Hvis du senere tilføjer cookies, CMP eller Google-værktøjer:

- Brug en samtykkeløsning (CMP) med kategorier: Nødvendige, Statistik, Marketing. "Afvis alle" og "Acceptér alle" lige synlige. Ingen scripts kører, før der er samtykke. Valget huskes i 6–12 måneder og skal kunne ændres fra footeren.
- Bruger du Google Analytics 4 eller Google Ads mod EØS-brugere, kræves Google Consent Mode v2 og en CMP.
- Før en samtykkelog (tidspunkt, valg og version af teksten).
- Cookiepolitikken skal liste hver cookie: navn, udbyder, formål, varighed og kategori. Opdatér den, når nye affiliate-partnere eller værktøjer tilføjes.

Vigtigt om affiliate-partnernes cookies: Når brugeren klikker videre til fx DigitalOcean eller Hostinger, sætter partneren sine egne cookies på deres domæne — det er deres samtykkeansvar. Dit ansvar er de cookies og den sporing, der sker på dit eget domæne (analytics, /go/-logning, embeds, CMP). Derfor er den simple løsning med cookieless analytics og aggregat-klik i /go/ både enklere og sikrere.

### 11.4 Tjekliste før publicering (og før første affiliate-link)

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

## 12. Risici og modforholdsregler

| Risiko | Konsekvens | Modtræk |
| --- | --- | --- |
| AI Overviews og nulklik tager trafikken på brede søgeord | Få besøgende fra Google | YouTube-first, snævre stacks og gennemtestede kommandoer og skærmbilleder; long-tails frem for brede termer |
| Tidsplanen holder ikke (én person) | Færre pakker, ingen trafik | 1 pakke om ugen, bufferuge, køb skrivehjælp hvis port 1 er grøn, men tiden ikke er |
| Googles spam-politikker rammer affiliate-indhold | Mistet synlighed | Egne tests, originalt indhold, disclosure, `rel="sponsored"`, ingen tynde sider |
| Programvilkår ændres, eller ansøgning afvises (Hostinger 1.000 besøgende, UpCloud og Cloudways manuel) | Lavere provision eller ingen links | Ansøg tidligt, hvor der er åbent, central /go/-styring, spredning på 4–5 programmer, neutrale links og Hetzner som fallback |
| Piloten viser, at 1 GB ikke er stabilt | Dårlig opskrift eller skuffende test | Brug 2 GB som anbefaling, og gør målingen og fejlmønstrene til indholdet |
| Lav konvertering fra YouTube til site | Få affiliate-klik | Blog/SEO og e-mail som hovedkanal; video som motor; test titler og thumbnails |
| Indhold bliver forældet (n8n, Coolify, Open WebUI, Immich) | Faldende trafik og tillid | Versionsdato, halvårlig opdatering af top 10, månedlig timebuffer |
| Stærk konkurrence i self-hosting-nichen | Lavere vækst end håbet | Fokus på semi-tekniske brugere, copy-paste, målinger, besparelsesberegner, opdaterede 2026-guides |
| Compliance-fejl (manglende disclosure eller samtykke) | Klager, bøder, mistet tillid | Tjeklisten i 11.4, cookieless opsætning, advokat og revisor ind over |

## 13. Brand og domæne

**Topvalg (begge verificeret frie i RDAP hos Verisign 20. december 2026 — bekræft hos registrar og på YouTube før køb):** VPSPlaybook.com (handlingsorienteret, passer til opskrifter og videoer) og VPSHandbook.com (roligt, redaktionelt opslagsværk).

**Alternativer:** SelfHostStack.com, DeploySimple.com og OwnYourStack.com. Øvrige kandidater fra v1: CleanDeploy.com, StackLaunch.com, ZeroSaaSStack.com, CloudOnBudget.com, SoloVPS.com, NodePilot.com, HostCrafted.com, VPSForge.com og DockRun.com.

**SelfHostBench** er navnet på den uafhængige research og en oplagt kandidat til målelinjen, men SelfHostBench.com var allerede registreret i RDAP 20. december 2026 og er derfor ikke med i shortlisten.

**Kriterier:** Undgå billige affiliate-ord som "cheap", "review" eller "best" i domænet. Navnet skal fungere som et moderne, troværdigt tech- og self-hosting-brand på både web og YouTube. Tjek før køb: ledighed som .com hos registrar, ledigt YouTube-handle (@navn) og om navnet er et registreret varemærke i EU/US (EUIPO/USPTO).

## Bilag A: Rettelser og tilføjelser fra v1 til v3

| # | Emne | Rettet eller tilføjet i v3 |
| --- | --- | --- |
| 1 | Hostinger | Op til 40 % engangs af første køb (12+ mdr.), max $300 pr. salg. 60 % gælder kun AI Builder-tilbud. 30 dages cookie; 3 godkendte salg; min. $100 PayPal; manuel godkendelse; kræver mindst 1.000 besøgende/md. (Hostingers FAQ). Ansøges ved 1.000+ besøgende. |
| 2 | Hetzner | Referral-programmet blev lukket i 2026 (links til 15. juni, credits til 31. august). Ingen credits nu. Nævn stadig Hetzner ærligt. |
| 3 | Kinsta | $50–$500 engangs + 10 % månedlig livstid; 60 dages cookie. |
| 4 | YouTube AI-mærkning | AI-stemme, der læser eget script, kræver ingen AI-mærkning. Mærkning gælder kun realistisk syntetisk eller ændret indhold. "Paid promotion" skal afkrydses ved affiliate-links. |
| 5 | Vultr | "Op til $100" pr. referral; typisk $35 pr. kvalificeret referral; kunden skal være aktiv 30+ dage; 30 dages cookie; min. $100. Valgfri, indtil satsen er bekræftet skriftligt. |
| 6 | Affiliate-listen | Tilføjet RackNerd (15 % løbende KVM VPS), UpCloud (op til €130 pr. kunde) og DigitalOcean som dag-1-program; Contabo med Storage VPS €20–€95 og 45 dages cookie; Cloudways og UpCloud efter 5–10 guides; Hostinger først ved 1.000+ besøgende; Vultr som valgfri; Hetzner, Akamai/Linode, OVHcloud, Scaleway, Kamatera og Netcup fravalgt som indtægtsgrundlag. |
| 7 | Indholdsplan | Pilot først (n8n 1 GB vs. 2 GB med gendannelsestest), derefter pillar (Ubuntu 24.04), 8 guides og 2 pengesider; 10 pakker i alt. |
| 8 | Tempo og mål | 1 pakke om ugen efter piloten og først efter måleporten (dag 35–45); 10 pakker omkring dag 105–120; 25–30 artikler og 12–15 videoer (10 pakke-videoer + 2–5 korte opfølgere) ved dag 150; mål for dag 30/60/90 og fire beslutningsporte. |
| 9 | Økonomi | Omkostninger (inkl. DigitalOcean $6/$12 og backup $7,20/$14,40), regneeksempler, trage-model, break-even og realistiske forventninger (3–6 måneder til første udbetaling; 0–€300/md. gulv i år 1 ved ren SEO; $500–$3.000/md. som scenarie i måned 6–12). |
| 10 | Søgeord og konkurrence | SERP-analyse med søgeordsvolumen og KD, dansk SERP-tjek, [S]-skøn og krav om validering i Keyword Planner eller Ahrefs. |
| 11 | Brand | VPSPlaybook.com og VPSHandbook.com som topvalg (RDAP-tjekket 20. dec. 2026); alternativer og v1-kandidater bibeholdt. |
| 12 | Compliance | Krav til affiliate-disclosure (inkl. Forbrugerombudsmandens "Reklamelink"/"Annoncelink"-regel og "paid promotion" på YouTube) og cookie-samtykke (cookieless som standard, CMP og Consent Mode v2 hvis cookies tilføjes) med tekster og tjekliste. |

## Bilag B: Kilder

**De tre samlede kilder:** *VPS Guide & Affiliate Projekt – Strategi & Køreplan* (v1, december 2026) · *VPS Content- & Affiliate-Projekt – Samlet Masterrapport* (20. december 2026) · *SelfHostBench – uafhængig research* (20. december 2026).

- **Hostinger:** hostinger.com/legal/affiliate-program-agreement · hostinger.com/affiliates/faqs (krav om mindst 1.000 besøgende/md.) · saasaffiliate.net/programs/hostinger · affilmap.com/p/hostinger
- **Cloudways:** cloudways.com/en/affiliate-program.php · support.cloudways.com/en/articles/5134056 · saasaffiliate.net/programs/cloudways
- **xCloud:** xcloud.host/docs/how-the-xcloud-affiliate-program-works (24/11 2026)
- **Contabo:** contabo.com/en-us/affiliate-program
- **Vultr:** vultr.com/company/referral-program · affiliate.watch/affiliate/vultr · commissiondex.com/programs/vultr
- **DigitalOcean:** digitalocean.com/affiliates · digitalocean.com/pricing (1 GiB $6/md., 2 GiB $12/md. og ugentlig backup, via SelfHostBench)
- **Kinsta:** kinsta.com/docs/service-information/affiliate-program (2/6 2026) · kinsta.com/legal/affiliate-terms
- **Liquid Web:** liquidweb.com/partner-community/affiliate · liquidweb.com/blog/affiliate-marketing
- **Hetzner:** lowendtalk.com/discussion/216698 (Hetzners brev, 28/4 2026) · billops.app/blog/hetzner-reseller-program (10/12 2026) · docs.hetzner.com/accounts-panel/accounts/promo-code
- **RackNerd, UpCloud, Kamatera, Netcup:** satser og vilkår fra Masterrapporten (20. december 2026); bekræft hos udbyderen ved ansøgning.
- **n8n:** n8n.io/pricing · top10ai.com/n8n-pricing (19/12 2026) · support.n8n.io · n8n-dokumentation om hukommelsesproblemer og vedvarende data (via SelfHostBench)
- **YouTube:** support.google.com/youtube/answer/1311392 · support.google.com/youtube/blog/424874071 · support.google.com/youtube/answer/9054257 · blog.adaptivemarketers.com/youtube-affiliate-links.html (7/12 2026) · tallyreel.com/guides/does-youtube-monetize-faceless-ai-videos (25/11 2026)
- **Google Search:** developers.google.com/search/docs/essentials/spam-policies · affifeed.com/affiliate-links-seo · Google Search Central om AI-funktioner og førsthåndserfaring (via SelfHostBench)
- **Forbrugerombudsmanden:** forbrugerombudsmanden.dk/alle-emner/forbud-mod-skjult-reklame/sociale-medier · forbrugerombudsmanden.dk/find-sager/sager/markedsfoeringsloven/sager-efter-markedsfoeringsloven/skjult-reklame/affiliate-links-skulle-markeres-som-reklame
- **Markedsnøgletal og søgetal:** v1-planen og Masterrapporten (Grand View Research, Fortune Business Insights, W3Techs, EF EPI, Graphite/theStacc, AccuWeb Hosting, CloudLinux/WebPros, KWS Trends). Ikke uafhængigt efterprøvet i v3; [S]-tal er skøn.
- **RDAP-tjek af brandnavne:** rdap.verisign.com/com/v1/domain/VPSPLAYBOOK.COM og VPSHANDBOOK.COM (404 = ingen registrering) den 20. december 2026.
