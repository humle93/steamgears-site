# SelfHostBench.com — 90-dages køreplan for n8n-piloten

**Status:** Planudkast, ikke udført · **Dato:** 20. december 2026 · **Version:** 1.0 · **Rolle:** teknisk projektleder og redaktør

**Formål:** Omsætte slutrapporten til en praktisk 90-dages køreplan for SelfHostBench.com. Planen er et beslutnings- og arbejdsdokument. Intet i planen er udført: intet er købt, publiceret eller ændret, og der er ikke ansøgt om affiliate-programmer.

**Beslutningsgrundlag (slutrapporten):** *VPS Content- & Affiliate-Projekt — Samlet Plan v3* (20.12.2026) med kilderne bag: *Strategi & Køreplan* (v1), *Samlet Masterrapport* (20.12.2026) og *SelfHostBench uafhængig research* (20.12.2026). Ingen anden slutrapport-PDF fulgte med denne opgave; v3-planen og de tre kilder er brugt som slutrapport.

**Faste rammer:**

- **Brand og domæne:** SelfHostBench.com beholdes. Intet nyt domæne, ingen større serie på forhånd.
- **Første leverance:** én n8n-pilot. 1 GiB mod 2 GiB ved samme arbejdsbelastning. Mål fejl, RAM og svartid. Bevis at backup kan gendannes på en frisk server. Derefter én engelsk artikel og én skærmvideo.
- **Alt starter som kladde.** Sitet, integrationer og testresultater antages ikke live eller verificerede.
- **Rammen for denne leverance:** ingen køb, ingen publicering, ingen ændringer på live sites, ingen affiliate-ansøgninger, ingen WooCommerce, ingen betalte SoMe-planlæggere, ingen betalte AI-kald, ingen adgangskoder eller nøgler.
- **I selve planen** sker køb og publicering først efter Hennings skriftlige godkendelse. Der er ingen affiliate-ansøgninger og ingen affiliate-links i de første 90 dage.
- **Genbrug fra byggeplanen (v3 §5.1, §5.2 og §8):** ét site på SelfHostBench.com med én YouTube-kanal; Astro eller Hugo på Cloudflare Pages (0 kr./md.) eller én WordPress-installation; cookieless analytics (Cloudflare Web Analytics og Google Search Console); /go/-redirects (neutrale i piloten, affiliate først efter godkendelse); sider som "How we test" og disclosure; testmetode-boks og versionsdato på guides; gratis e-mailværktøj (MailerLite eller Brevo). Ingen WooCommerce og ingen sporingscookies. Indholdet er kun piloten og de første kladder, ikke den store serie.
- **WordPress-kladder:** Der ligger ingen SelfHostBench-byggeplan eller WordPress-kladder i dette workspace (kontrolleret 20.12.2026). Kladderne oprettes derfor som udkast i planen: pilotartikel, forside, om, "How we test", disclosure, privatliv og cookie (uge 1 og 5–7). Findes der kladder andetsteds, indsættes de i kladdepladserne uden at antages publiceret.

**Roller:**

| Rolle | Hvem | Ansvar |
| --- | --- | --- |
| Ejer og redaktør | Henning | Godkender budget, køb, publicering og beslutninger. Ejer konti. Gennemlæser og godkender tekst og video. |
| Teknisk udførelse | Codex | Opsætning, scripts, målinger, backup og gendannelse, rådata og teknisk dokumentation. |
| Research og engelsk redaktion | Gemini | Pilotbrief, kilde- og sprogtjek, artikeludkast, videooutline, interessemåling og beslutningsnotater. |

**Sådan læses planen:** Tidsforbrug er estimater i timer (planlægningstal, ikke målte). "Færdig" betyder, at det tjekbare kriterium er opfyldt. Alle dage er relative til dag 1 (første arbejdsdag).

## Dokumenteret, uenigt og skal testes

| Emne | Dokumenteret | Skal testes eller afklares | Hvem |
| --- | --- | --- | --- |
| n8n på 1 og 2 GiB | n8n-dokumentation (via SelfHostBench): hukommelsen afhænger af datamængde og samtidige kørsler. En app, der starter, er ikke nødvendigvis stabil under last. Ingen test er kørt. | RAM ved tomgang og under last, svartid, fejl og genstart på begge størrelser med samme opsætning. | Codex (test), Henning (godkender) |
| Backup og gendannelse | PostgreSQL er ikke hele backupen. n8n skal have adgang til nøglen, der beskytter gemte legitimationsoplysninger. | Gendan på en frisk server. Bevis at workflow findes og kan køre med gemt testforbindelse. Mål tiden. | Codex |
| DigitalOcean-priser | Listepriser 20.12.2026: Basic 1 GiB $6/md. og 2 GiB $12/md. Ugentlig backup $7,20 og $14,40/md., før skat og domæne (SelfHostBench). | Endelig pris og timepris ved køb (afledt af månedspris; bekræft på DigitalOceans prisliste). | Henning |
| Søgevolumen og efterspørgsel | Ikke dokumenteret: SelfHostBench dokumenterer hverken søgevolumen eller efterspørgsel efter en benchmark. Masterrapportens søgetal er [S]-skøn. | Mål efter publicering: visninger (Search Console, YouTube), klik fra video til artikel, klik til udbyder. Ingen tal opfindes. | Gemini (måler), Henning (beslutter) |
| Hostinger | v1: "40 %+ op til 60 % ved volumen", ansøg dag 1–14. Masterrapporten og v3: op til 40 % engangs, max $300, 12+ måneders køb. Hostingers FAQ kræver mindst 1.000 besøgende/md. | Ikke relevant i 90 dage: målet er 0 affiliate-ansøgninger. Ved 1.000+ besøgende/md. kan Henning ansøge. | Henning (senere) |
| Hetzner | v1: credits i henvisning. Masterrapporten: programmet er lukket i 2026. | Intet at teste. Nævnes kun neutralt. | — |
| YouTube og AI-stemme | v3: AI-stemme på eget script kræver ingen AI-mærkning. Kun realistisk syntetisk eller ændret indhold mærkes. "Paid promotion" afkrydses ved affiliate-links. | Ikke i piloten: ingen betalte AI-kald. Videoen laves uden AI-stemme (skærmoptagelse med tekst eller egen stemme). | Codex (optagelse), Henning (godkender) |
| Øvrige affiliate-programmer | Satser og trin fra v3 og Masterrapporten (fx DigitalOcean 10 % i 12 mdr.; Cloudways $30 + 7 % livstid; UpCloud efter 5–10 guides). | Ikke i 90 dage: ingen affiliate-ansøgninger og ingen affiliate-links. | — |
| Trafik og indkomst | v3's scenarier (fx $500–$3.000/md. i måned 6–12) er scenarier, ikke prognoser. | Budgettet regner med 0 kr. indtægt og 0 godkendte salg. Klik, salg og udbetalinger holdes adskilt (afsnit 4). | Henning |

## 1. De første syv dage (dag 1–7)

Uge 1 kræver ingen køb og ingen publicering. Den samler alt, der skal være på plads, før testen må begynde: rammer, protokol, scripts, runbook, kladder og en købsanmodning, som Henning kan tage stilling til.

**Dag 1 — Rammer, pilotbrief og måleskema** · Ansvarlig: Henning · Estimat: Henning 2 t, Gemini 2 t

- Henning bekræfter skriftligt: brand = SelfHostBench.com, pilotens spørgsmål, budgetloft (forslag: 300 kr. for hele perioden), og at intet købes eller publiceres uden hans godkendelse.
- Gemini skriver en pilotbrief på én side: spørgsmål, måletal (fejl, RAM, svartid, gendannelsestid), hvad der ikke må påstås (ordet "Tested" bruges først, når testen er gennemført og dokumenteret), og kildehenvisninger.
- Gemini opretter også måleskema og beslutningslog efter skabelonerne i bilag A og fører budgetloftet ind.
- **Leverance:** godkendt pilotbrief, måleskema og beslutningslog med budgetloft.
- **Færdig når:** briefen er godkendt af Henning, og budgetloftet står skriftligt i loggen.

**Dag 2 — Måleprotokol** · Ansvarlig: Codex · Estimat: Codex 4 t, Gemini 1 t (review)

- Fælles opsætning for begge størrelser: samme n8n-version, samme database (PostgreSQL), samme testdata og samme arbejdsbelastning. Versioner og konfiguration dokumenteres.
- To flows: (A) et simpelt webhook-flow og (B) et flow, der behandler en større fil. Parametre (filstørrelse, antal kørsler, samtidighed, gentagelser) vælges og låses, før testen begynder.
- Måletal: RAM ved tomgang og under last, svartid pr. kørsel (median, p95, maks.), fejlrate samt OOM og genstart.
- **Leverance:** `pilot-protocol.md` som kladde.
- **Færdig når:** protokollen kan følges af en anden uden mundtlig forklaring, og Gemini har bekræftet, at begge flows og alle måletal er dækket.

**Dag 3 — Testscripts og tørkørsel uden server** · Ansvarlig: Codex · Estimat: 5 t

- Scripts: generér testdata, send webhook-kald, mål svartid og RAM, og opsummer rådata til CSV. Alle indstillinger ligger i én konfigurationsfil. Ingen adgangskoder eller nøgler i filer (brug pladsholdere og miljøvariabler).
- Tørkørsel uden køb og uden netværkskald: kør hele kæden mod mock eller lokal n8n, eller med `--dry-run`.
- **Leverance:** scripts og rådatafil fra tørkørslen.
- **Færdig når:** kæden kører ende-til-ende i tørkørsel og skriver en rådatafil med de aftalte kolonner; ingen hemmeligheder ligger i repoet.

**Dag 4 — Backup- og gendannelsesrunbook** · Ansvarlig: Codex · Estimat: Codex 4 t, Henning 1 t (review)

- Runbook for backup (PostgreSQL + n8n-data inkl. nøgle til legitimationsoplysninger), gendannelse på en frisk server og verifikation: workflow findes, OG det kører med gemt testforbindelse.
- Tidsmåling: fra start af gendannelse til første vellykkede kørsel. Kun testdata.
- **Leverance:** `restore-runbook.md` som kladde.
- **Færdig når:** Henning har gennemlæst runbooken, og det tydeligt fremgår, hvilke komponenter der skal med i backup, og hvordan gendannelsen verificeres.

**Dag 5 — Artikel-, video- og WordPress-kladde** · Ansvarlig: Gemini · Estimat: Gemini 4 t, Henning 1 t

- Arbejdstitel: "Can n8n Run Reliably on a $6 VPS? 1 GB vs. 2 GB Tested". Ordet "Tested" bruges i den publicerede titel først, når testen er gennemført og dokumenteret.
- Engelsk artikeloutline: spørgsmål, opsætning, metode, resultattabeller som pladsholdere, begrænsninger, hvad læseren selv kan prøve, samt pladser til disclosure og "How we test".
- WordPress-kladde oprettes som **udkast** (ingen publicering): titel, slug, meta-beskrivelse, struktur og pladsholdere for tal. Disclosure-, "How we test"-, privatlivs- og cookietekster som udkast; cookieless som standard.
- Videooutline: 6–10 min. skærmvideo med kapitler og skærmpunkter. Ingen optagelse endnu.
- **Leverance:** WordPress-udkast og videooutline.
- **Færdig når:** udkastet kan modtage målte tal fra Codex uden at ændre struktur, og det indeholder ingen påstande uden data.

**Dag 6 — Købsanmodning og oprydningstjekliste** · Ansvarlig: Codex · Estimat: Henning 1 t, Codex 2 t

- Codex laver købsanmodningen: to DigitalOcean-droplets (1 GiB og 2 GiB), Ubuntu 24.04 LTS, samme region, ugentlig backup slået til (fravælges den, noteres hvorfor), listepriser ($6 + $12 pr. md.; backup $7,20 + $14,40 pr. md.), estimat for 3 uger, dag 8–28 (ca. 190 kr.), loft 300 kr. samt tjekliste for sletning eller slukning efter testen.
- Henning godkender eller afviser skriftligt. Intet købes i denne uge.
- **Leverance:** købsanmodning med Hennings ja eller nej, maksbeløb og navn på den, der køber (Henning på egen konto).
- **Færdig når:** beslutningen ligger i loggen, og ingen adgangskoder eller nøgler er skrevet ind i planen eller repoet.

**Dag 7 — Samlet gennemgang og uge-1-port** · Ansvarlig: Henning · Estimat: Henning 1,5 t, Codex 1 t, Gemini 1 t

- Gennemgang på tværs: brief, protokol, scripts, runbook, artikeludkast, videooutline og købsanmodning skal passe sammen. Ret huller, og lås versioner.
- **Leverance:** versionslåst uge-1-pakke.
- **Færdig når:** alle seks leverancer findes som filer eller udkast, og Henning har kvitteret for, at uge 2 kan begynde (først derefter eventuelt køb).

| Dag | Fokus | Henning | Codex | Gemini | I alt |
| --- | --- | --- | --- | --- | --- |
| 1 | Rammer og pilotbrief | 2 | — | 2 | 4 |
| 2 | Måleprotokol | — | 4 | 1 | 5 |
| 3 | Scripts og tørkørsel | — | 5 | — | 5 |
| 4 | Runbook | 1 | 4 | — | 5 |
| 5 | Artikel-, video- og WP-kladde | 1 | — | 4 | 5 |
| 6 | Købsanmodning | 1 | 2 | — | 3 |
| 7 | Gennemgang og port | 1,5 | 1 | 1 | 3,5 |
| **I alt** | | **6,5** | **16** | **8** | **30,5** |

## 2. Ugeplan frem til dag 90

Tabellen er arbejdsplanen for uge 1–13. Det første navn i kolonnen "Ansvarlig og timer" er ugens ansvarlige; de øvrige navne er timer. Timetal er estimater. Hver uge afsluttes med, at Henning kvitterer for ugens leverance i loggen. Køb og publicering sker kun efter hans skriftlige godkendelse.

| Uge (dag) | Fokus | Ansvarlig og timer | Afhængigheder | Leverance | Færdig når |
| --- | --- | --- | --- | --- | --- |
| Uge 1 (1–7) | Forberedelse uden køb (detaljeret i afsnit 1) | **Henning** (5,5 t) · Codex 16 t · Gemini 8 t | Ingen | Seks leverancer jf. afsnit 1 | Alle seks leverancer findes, og Henning har kvitteret for start på uge 2 |
| Uge 2 (8–14) | Efter Hennings skriftlige godkendelse: lej 2 droplets og ugentlig backup inden for loftet. Sæt identisk n8n, PostgreSQL og testdata op. Kør tørkørsel og start målinger. | **Codex** (10 t) · Henning 3 t · Gemini 2 t | Uge 1; Hennings købsgodkendelse | Opsætningslog (versioner, konfiguration), første rådatafil, kvittering for køb | Begge størrelser svarer med samme n8n-version og konfiguration; tørkørsel af begge flows har skrevet rådata; ingen hemmeligheder i repo. **Dag 14-port** |
| Uge 3 (15–21) | Belastningstest: simpelt webhook-flow og stor-fil-flow på begge størrelser med aftalte gentagelser. Mål RAM ved tomgang og last, svartid og fejl. | **Codex** (10 t) · Gemini 2 t · Henning 1 t | Uge 2 | Rådatafil (CSV/JSON), kørselslog, foreløbig opsummering | Alle planlagte kørsler er gennemført; rådata har ingen huller; fejl, OOM og genstart er logget pr. kørsel |
| Uge 4 (22–28) | Gendannelsestest på frisk server: tag backup (PostgreSQL + n8n-data inkl. nøgle), gendan, verificér workflow med gemt testforbindelse, mål tiden. | **Codex** (8 t) · Henning 2 t | Uge 3; backup fra kørende 2 GiB-opsætning | Gendannelsesrapport med tid fra start til første vellykkede kørsel | En frisk server er gendannet fra backup, og et workflow har kørt med gemt testforbindelse; tiden er logget |
| Uge 5 (29–35) | Dag 30-port først i ugen: analysér data. Hvis porten er grøn: skriv resultatafsnit i WordPress-kladden, færdiggør engelsk udkast, og skriv video-manuskript og optagelsesplan. | **Gemini** (6 t) · Codex 3 t · Henning 2 t | Uge 3–4 | Artikeludkast (draft) med måletabel; video-manuskript | Alle tal i artiklen kan spores til rådatafilen; ingen påstande ud over testen; Henning har læst udkastet |
| Uge 6 (36–42) | Optag skærmvideo af den faktiske test, klip og læg tekst eller undertekster på. Ingen betalt AI-stemme. | **Codex** (6 t) · Gemini 2 t · Henning 2 t | Uge 5 manuskript og data | Videoudkast (6–10 min.) med undertekster | Videoen viser den faktiske test og de målte tal, varer 6–10 min., og Henning har godkendt den til publicering |
| Uge 7 (43–49) | Publiceringspakke: færdiggør WordPress-udkast (artikel, forside, om), disclosure-, "How we test"-, privatlivs- og cookiekladder, titel/meta og interne links. Neutrale links, ingen affiliate. | **Gemini** (4 t) · Codex 2 t · Henning 2 t | Uge 6; Hennings skriftlige OK til publicering | Godkendt artikel og video publiceret, eller bevidst udskudt med ny dato | Artiklen er live på SelfHostBench.com, videoen er offentliggjort, og begge er godkendt skriftligt af Henning; ingen affiliate-links findes |
| Uge 8 (50–56) | Første interessemåling: artikelvisninger (Search Console), klik fra video til artikel, klik til udbyder via neutrale links/UTM. | **Gemini** (3 t) · Henning 1 t | Uge 7 publicering | Interesserapport 1 (rå tal med dato) | Tallene er ført i måleskemaet for alle kanaler; ingen konklusioner og ingen indtægt bogført |
| Uge 9 (57–63) | Analysér signaler. Beslut næste emne ud fra data. Ret evt. titel og thumbnail. Opdatér artikel med spørgsmål fra læsere. | **Gemini** (4 t) · Henning 2 t | Uge 8 data | Beslutningsnotat "næste emne" og evt. rettelser (publiceres kun efter godkendelse) | Notatet henviser til konkrete tal i interesserapporten, og Henning har godkendt valget |
| Uge 10 (64–70) | Næste indholdspakke som kladde (guide eller lettere emne valgt ud fra data), eller forbedringsliste for pakke 1, hvis signalet er svagt. Kun udkast. | **Gemini** (5 t) · Codex 2 t | Uge 9-beslutning; dag 30-port var grøn | Udkast til næste artikel/video eller forbedringsliste | Udkastet eller listen findes som kladde og er godkendt af Henning; intet er publiceret uden godkendelse |
| Uge 11 (71–77) | Opfølgning på pakke 1: opdateringer, svar på kommentarer, evt. kort video/Shorts som kladde. Mål nye tal. | **Gemini** (3 t) · Henning 1 t | Uge 10 | Opdateret artikel og interesserapport 2 | Opdateringer er publiceret efter Hennings godkendelse, og nye tal er ført i måleskemaet |
| Uge 12 (78–84) | Saml datapakke til dag 90: trafik, klik, godkendte salg (0), udbetalinger (0), timer og kroner brugt. | **Gemini** (3 t) · Codex 2 t · Henning 1 t | Uge 8–11 data; budgetlog | Datapakke og udkast til dag-90-evaluering | Alle tal har kilde og dato; timer og kroner stemmer med budgetloggen |
| Uge 13 (85–91) | Dag 90-beslutning: fortsæt, justér eller vent. Kort skitse for dag 91–180. Sluk eller behold servere inden for loftet. | **Henning** (2 t) · Gemini 2 t | Uge 12 | Skriftlig beslutning med begrundelse og næste skridt | Beslutningen følger reglerne i afsnit 3.3 og ligger i beslutningsloggen |

**Samlet estimat, uge 1–13:** ca. 128,5 t — Henning ca. 25,5 t, Codex ca. 59 t og Gemini ca. 44 t. Estimatet er et planlægningstal (usikkerhed ca. ±30 %) og er ikke målt. Der er ikke lagt buffer ind: glider en uge, flyttes den næste leverance, og indholdet udvides ikke.

## 3. Beslutningspunkter ved dag 14, 30 og 90

Ved dag 14 og dag 30 findes der ingen interessedata. "Vent" der handler om forudsætninger og testkvalitet, ikke om interesse. Interesse vurderes først ved dag 90.

### 3.1 Dag 14 — Er måleopstillingen klar?

| Resultat | Beslutning | Næste skridt |
| --- | --- | --- |
| Hennings køb er godkendt og gennemført inden for loftet. Begge størrelser kører samme n8n-version og konfiguration. Tørkørsel af begge flows har skrevet rådata. Ingen hemmeligheder i repo. | Fortsæt | Uge 3: belastningstest |
| Opsætningen afviger (version, database eller konfiguration), eller tørkørslen mangler data | Justér | Ret opsætningen og gentag uge 2-opgaven. Udskyd uge 3 tilsvarende |
| Køb er ikke godkendt, eller serveradgang mangler | Vent | Ingen flere udgifter. Vent på Hennings beslutning, og gennemfør kun uge 1-arbejde, der ikke kræver server |

### 3.2 Dag 30 — Er piloten dokumenteret nok til at publicere?

Porten ligger på dag 30. Artikeludkast og video-manuskript laves først i uge 5–6 efter porten og indgår derfor ikke i portens kriterier.

| Resultat | Beslutning | Næste skridt |
| --- | --- | --- |
| Begge flows er kørt på begge størrelser med aftalt antal gentagelser. RAM, svartid og fejl er logget. Gendannelse på frisk server er bestået med mindst én kørsel via gemt testforbindelse. Alle tal kan spores til rådata. | Fortsæt | Uge 5: analysér data og skriv artikeludkast og video-manuskript. Uge 6: optag video. Uge 7: publicer efter Hennings skriftlige godkendelse |
| Data mangler gentagelser, eller gendannelsen bestod ikke | Justér | Gentag den del af testen (estimat: +3–5 t Codex, +2–3 dage, ca. 9 kr. pr. dag). Udskyd artikel, video og publicering tilsvarende |
| Ugerne er skredet mere end 7 dage (fx ferie eller manglende adgang) | Vent | Fastlæg en ny dato. Udvid ikke indholdet |
| Artiklen blev publiceret før dag 30 (hurtig vej) | Fortsæt | De første dages få visninger er lavt datagrundlag, ikke mangel på interesse. Mål først efter 14–21 dage |

### 3.3 Dag 90 — Er der nok interesse til at fortsætte?

Grænserne nedenfor er valgt på forhånd som styringsregler. De er ikke trafikprognoser, og ingen af dem bygger på målte tal. **Gyldigt datagrundlag** betyder, at alle tre punkter er opfyldt: (1) artiklen og videoen har været publiceret i mindst 21 dage, (2) artiklen er vist i Google Search Console, eller videoen har dokumenterede visninger, og (3) måleskemaet har ugentlige målinger uden huller over 7 dage. Ved publicering i uge 7 ligger dag 90 ca. 6 uger efter, så der er som udgangspunkt data nok.

| Situation ved dag 90 | Type | Beslutning | Næste skridt |
| --- | --- | --- | --- |
| Under 21 dages publiceret data, ingen indeksering eller visninger i Search Console, ingen dokumenterede video-visninger, eller manglende målinger | Lavt datagrundlag (ikke mangel på interesse) | Vent | Mål videre i 14–21 dage. Tjek indeksering og visning. Beslut igen derefter |
| Gyldigt data. Artiklen har visninger i Search Console eller videoen har visninger, og mindst ét handlingssignal er dokumenteret: klik fra video til artikel, klik til udbyder via neutralt link/UTM eller e-mail-tilmelding | Interesse | Fortsæt | Næste pakke som kladde. Overvej senere affiliate-ansøgning efter Hennings beslutning (uden for denne plan) |
| Gyldigt data. Der er visninger, men ingen handlingssignaler (0 klik videre, 0 tilmeldinger) | Svag interesse | Justér | Skift titel, thumbnail, intro og CTA. Vælg et lettere næste emne. Mål igen efter 21 dage |
| Gyldigt data efter én justering. Der er fortsat ingen visninger, eller visninger uden ét eneste handlingssignal | Manglende interesse | Vent (ingen nye pakker) | Byg ikke flere pakker. Behold siden som den er, eller sæt den på pause. Beslut med Henning |

**Lavt datagrundlag** betyder, at målingen ikke er gyldig endnu: for kort tid efter publicering, manglende indeksering eller visning, eller huller i måleskemaet. Det siger intet om interessen, og beslutningen er at vente og måle igen. **Manglende interesse** er en konklusion på gyldigt data efter mindst én justering, hvor indholdet har været vist, men ikke giver visninger eller handlinger. Forskellen er: lavt datagrundlag er et spørgsmål om at måle færdigt; manglende interesse er et svar på et gyldigt datagrundlag.

Dag 90 er ikke en indtjeningsvurdering: der er 0 affiliate-ansøgninger og 0 affiliate-links i planen, og budgetteret indtægt er 0 kr. Beslutningen handler om opmærksomhed og handlinger.

## 4. Budget

Budgetloftet er 300 kr. for hele 90-dages perioden. Beløbene nedenfor er enten dokumenterede listepriser fra slutrapporten (ikke købt) eller antagelser, der skal bekræftes, før der bruges penge. Der er regnet med 1 USD ≈ 6,9 kr. (antagelse).

### 4.1 Bekræftede listepriser (dokumenteret, ikke købt)

| Post | Listepris | Note |
| --- | --- | --- |
| DigitalOcean Basic, 1 GiB | $6/md. | SelfHostBench 20.12.2026. Timepris ca. $0,009 (beregnet: månedspris delt med 672 timer; antagelse om 672 timer pr. md., bekræft ved køb) |
| DigitalOcean Basic, 2 GiB | $12/md. | Samme. Timepris ca. $0,018 |
| Ugentlig backup | 1 GiB: $7,20/md. 2 GiB: $14,40/md. | Samme kilde. 20 % af dropletprisen, før skat og domæne |
| n8n Community Edition, selvhostet | 0 kr. | Gratis og selvhostet (dokumenteret i kilderne). n8n Cloud bruges ikke |

### 4.2 Antagelser (skal bekræftes)

| Antagelse | Betydning | Hvem bekræfter |
| --- | --- | --- |
| SelfHostBench.com er allerede ejet | 0 kr. til domæne i 90 dage. Fornyelsespris er ikke undersøgt | Henning (dag 1) |
| Sitehosting koster 0 kr. | Enten Cloudflare Pages jf. byggeplanen eller eksisterende WordPress-hosting, som allerede er betalt. Ingen ny udgift | Henning (dag 1) |
| Analytics og e-mail-værktøj er på gratisplan | Cookieless analytics og gratis e-mailværktøj. 0 kr. | Henning (dag 1) |
| Testen varer 3 uger med begge droplets (dag 8–28) | Evt. testforlængelse koster ca. 9 kr. pr. dag. Evt. 2 GiB + backup i 7 dage mere, kun hvis der er en aftalt grund | Henning (dag 30-port) |
| Arbejdstid jf. afsnit 2 (ca. 128,5 t, estimat ±30 %) | Ingen timeløn er aftalt. Arbejdstid opgøres i timer, ikke i kroner | Henning (dag 1) |
| Ingen betalte AI-kald og ingen betalte API'er | Testdata er lokale, og testflows bruger ingen eksterne betalte tjenester. 0 kr. | Henning (dag 1) |
| Ingen affiliate-ansøgninger i 90 dage | 0 kr. i provision og 0 kr. i udbetalinger | Henning |
| Betaling sker i USD på Hennings konto | Kort- og kontodata holdes uden for planen og repoet | Henning |

### 4.3 Budget for 90 dage

| Post | Beløb (90 dage) | Note |
| --- | --- | --- |
| DigitalOcean 1 GiB + 2 GiB i 3 uger (dag 8–28) | ca. $12,60 (ca. 87 kr.) | Dokumenteret listepris, beregnet: ($6 + $12) × 21/30 |
| Ugentlig backup, begge, 3 uger | ca. $15,12 (ca. 104 kr.) | Dokumenteret listepris, beregnet: ($7,20 + $14,40) × 21/30 |
| Frisk server til gendannelsen (1 GiB i 1–2 døgn) | ca. $0,22–$0,43 (ca. 1,50–3 kr.) | Timepris ca. $0,009 (dokumenteret månedspris / 672 t, antagelse). Kan også være 1 GiB-dropletten, der genoprettes |
| Evt. testforlængelse | ca. 9 kr. pr. dag | Begge droplets + backup: ca. $1,32 pr. dag |
| Evt. forlængelse efter testen: 2 GiB + backup i 7 dage | ca. $6,16 (ca. 43 kr.) | Kun hvis der er en aftalt grund |
| Domæne | 0 kr. | Antagelse: allerede ejet |
| Sitehosting | 0 kr. | Antagelse: Cloudflare Pages eller eksisterende WordPress-hosting |
| Analytics og e-mail | 0 kr. | Antagelse: gratisplan |
| AI/API-forbrug | 0 kr. | Beslutning: ingen betalte kald i piloten |
| **Kontant i alt** | **ca. 190–195 kr. for testen (3 uger); op til ca. 265–270 kr. med testforlængelse (3 dage) og 7 dages ekstra 2 GiB** | **Loft: 300 kr. (ca. $43)** |
| Arbejdstid | ca. 128,5 t (Henning ca. 25,5 · Codex ca. 59 · Gemini ca. 44) | Estimat, ikke målt. Ikke en kontantudgift |

Kører begge droplets en hel måned i stedet for 3 uger, koster det ca. $39,60 (ca. 275 kr.) inkl. backup. Det ligger stadig under loftet, men anbefales ikke uden en faglig grund. Efter testen slukkes 1 GiB-dropletten; 2 GiB beholdes kun, hvis der er en aftalt grund (fx gendannelse af testen eller en opfølgning).

### 4.4 Affiliate: klik, godkendte salg og udbetalinger holdes adskilt

I de første 90 dage er der ingen affiliate-links og ingen affiliate-ansøgninger. Derfor er både godkendte salg og udbetalinger 0. Klik kan måles på neutrale links (uden affiliate-ID) og er ikke indtægt. De tre størrelser må aldrig lægges sammen eller indregnes i budgettet som sikker indtægt.

| Størrelse | Definition | Pilot (90 dage) | Hvor det ses |
| --- | --- | --- | --- |
| Klik | Et klik på et link, fx et neutralt /go/-link eller UTM-link uden affiliate-ID | Måles evt. 0 kr. | Egen redirect-log eller analytics |
| Godkendte salg | Et salg, som udbyderen har godkendt efter sine vilkår | 0 (ingen affiliate-links) | Udbyderens dashboard, når der er et program |
| Udbetalinger | Penge, der faktisk er modtaget | 0 kr. | Bank eller udbyderens udbetalingsside |

Dokumenteret sats til senere brug: DigitalOcean 10 % i 12 mdr. (Awin). Ved $12/md. forbrug giver det $1,20/md. pr. aktiv kunde. Det er et regneeksempel, ikke en prognose. En godkendt ansøgning og et salg er ikke det samme som en udbetaling.

## 5. De næste fem opgaver og Codex-opgaven

Opgaverne står i prioriteret rækkefølge og følger dag 1–7 i afsnit 1.

| # | Opgave | Ansvarlig | Estimat | Afhængighed | Færdig når |
| --- | --- | --- | --- | --- | --- |
| 1 | Rammer, pilotbrief, måleskema og beslutningslog: bekræft brand, budgetloft og måltal | Henning | 4 t (Henning 2, Gemini 2) | Ingen | Briefen er godkendt, og budgetloftet står i loggen |
| 2 | Måleprotokol og testscripts med tørkørsel. Første tekniske opgave, se Codex-opgaven nedenfor | Codex | 9–11 t | Opgave 1 | Protokol og scripts findes; tørkørslen har skrevet rådatafil; protokollen kan følges af en anden |
| 3 | Backup- og gendannelsesrunbook inkl. nøgle til legitimationsoplysninger og verifikation med gemt testforbindelse | Codex | 4 t | Opgave 2 og testdata | Runbook gennemlæst af Henning; det fremgår, hvad backup indeholder, og hvordan gendannelsen verificeres |
| 4 | Artikel-, video- og WordPress-kladde: engelsk artikeloutline, WordPress-udkast (draft), disclosure- og "How we test"-kladder samt videooutline | Gemini | 5 t (Gemini 4, Henning 1) | Opgave 1 og protokollen fra opgave 2 | Udkastet kan modtage målte tal uden at ændre struktur; ingen påstande uden data; Henning har læst det |
| 5 | Købsanmodning til DigitalOcean og oprydningstjekliste: 2 droplets, ugentlig backup, 3 uger (dag 8–28), loft 300 kr. | Codex | 3 t (Codex 2, Henning 1) | Opgave 2 og budget i afsnit 4 | Hennings skriftlige ja eller nej med maksbeløb og navn på den, der køber |

### 5.1 Kort Codex-opgave: første tekniske opgave (opgave 2)

```
OPPGAVE TIL CODEX — MÅLEPROTOKOL OG TESTSCRIPTS TIL n8n-PILOTEN (SelfHostBench.com)

Formål: Gør n8n-piloten klar til at måle 1 GiB mod 2 GiB ved samme arbejdsbelastning.
Alt er kladde. Ingen server, ingen adgangskoder eller nøgler i filer, ingen betalte API-kald.

Leverancer i docs/selfhostbench/pilot/:
1. pilot-protocol.md — fælles opsætning for begge størrelser (n8n-version, PostgreSQL,
   testdata), to flows (A: simpelt webhook; B: større fil), låste parametre
   (filstørrelse, antal kørsler, samtidighed, gentagelser), måletal (RAM ved tomgang
   og under last, svartid median/p95/maks., fejlrate, OOM/genstart) og trin-for-trin.
2. generate_testdata.py og send_workload.py — laver testdata og sender kaldene.
   Alle indstillinger i én konfigurationsfil. Pladsholdere/miljøvariabler, ingen nøgler.
3. measure.py — sampler RAM og svartid og skriver rådata til CSV med kolonnerne:
   timestamp, size, flow, run_id, ram_mb, latency_ms, status, error.
4. summarize.py — læser CSV og laver tabel pr. størrelse og flow (median/p95/maks.
   svartid, maks. RAM, fejl).
5. dryrun/ — kørsel af hele kæden mod mock eller lokal n8n (eller --dry-run) uden
   server og uden netværkskald. Output lægges her.

Rammer: ingen køb, ingen publicering, ingen ændringer på live sites. Estimat: 9–11 t.
Færdig når: alle filer findes; tørkørslen er kørt og har skrevet en rådatafil med de
aftalte kolonner; protokollen kan følges af en anden uden mundtlig forklaring.
```

## Bilag A: Måleskema og logskabeloner

Skabelonerne er tomme. De udfyldes først, når der findes målte data. Klik, godkendte salg og udbetalinger står i hver sin log.

**Ugemåling (én række pr. uge fra publicering):**

| Felt | Hvad der skrives |
| --- | --- |
| Uge og dato | Ugenummer og dato for målingen |
| Artikelvisninger | Visninger fra Google Search Console for artiklen |
| Video-visninger | Visninger fra YouTube Studio for videoen |
| Klik video→artikel | Klik fra videoens beskrivelse eller kort til artiklen |
| Klik til udbyder | Klik via neutrale links eller UTM (uden affiliate-ID) |
| E-mail-tilmeldinger | Antal tilmeldinger, hvis der findes et tilmeldingsfelt |
| Timer brugt | Timer i ugen fordelt på Henning, Codex og Gemini |
| Note | Kort bemærkning om fx indeksering, fejl eller rettelser |

**Affiliate-log (adskilt fra ugemålingen):**

| Felt | Hvad der skrives |
| --- | --- |
| Dato og kilde | Dato og hvilken side eller hvilket link, der er tale om |
| Klik | Klik registreret på affiliate-linket (0 i piloten) |
| Godkendte salg | Salg, som udbyderen har godkendt (0 i piloten) |
| Udbetalinger (kr.) | Penge, der faktisk er modtaget (0 kr. i piloten) |
| Status og note | Fx afventer godkendelse, afvist eller udbetalt |

**Beslutningslog:**

| Felt | Hvad der skrives |
| --- | --- |
| Dato og port | Dato og dag 14, 30 eller 90 |
| Datagrundlag | Hvilke tal eller hvilken hændelse beslutningen bygger på |
| Beslutning | Fortsæt, justér eller vent |
| Begrundelse | Kort begrundelse, gerne med henvisning til afsnit 3 |
| Ansvarlig | Hvem der godkendte beslutningen (Henning) |

## Bilag B: Kilder og forbehold

- *VPS Content- & Affiliate-Projekt — Samlet Plan v3* (20.12.2026), herunder §5.1 (arkitektur), §5.2 (stack), §8 (indhold), §11 (disclosure og cookie-samtykke) og bilag B (kilder).
- *SelfHostBench uafhængig research* (20.12.2026): n8n-forbehold, DigitalOcean-priser og pilotdesign (1 mod 2 GiB, gendannelse på frisk server, mål interesse før udvidelse, ordet "Tested" først efter dokumenteret test).
- *Samlet Masterrapport* (20.12.2026) og *Strategi & Køreplan* (v1).
- **Forbehold:** Ingen anden slutrapport-PDF end v3-planen og de tre kilder fulgte med opgaven. Der ligger ingen SelfHostBench-byggeplan eller WordPress-kladder i workspace (kontrolleret 20.12.2026); de oprettes som kladder jf. planen. Sitet, integrationer og testresultater er ikke antaget live eller verificerede. Intet er købt, publiceret, ændret eller ansøgt, og ingen adgangskoder eller nøgler er brugt.

