# Issue #19 — SEO-vækstplan implementeret og verificeret live

**Dato:** 11. december 2026. **Site:** steamgears.eu. **Status:** de tre guides og Organization-logoet er opdateret i WordPress, genlæst og kontrolleret offentligt. CrUX er kontrolleret for mobil; der er utilstrækkelige feltdata. Issue [#19](https://github.com/humle93/steamgears-site/issues/19) forbliver åben indtil den fulde GSC-eftermåling. Koden er leveret i [PR #92](https://github.com/humle93/steamgears-site/pull/92).

## 1. Beslutning og afgrænsning

Den oprindelige plan fra 17/11 omfatter 1,20 developer-dage. Butikken blev lukket af ejeren 2/12, som dokumenteret i [agentprofilen](../../docs/agent-profil.md). Derfor skal `/shop/` ikke have nye Product- eller Offer-data. De tre tidligere butiksadresser nedenfor ender allerede på forsiden. Implementeringen bevarer slugs, canonical-felter og redirects og forbedrer de eksisterende informationsguider.

Den gamle strategipost `gscseo` er fortsat 100 % for selve strategien. Udførelsen registreres i [opgavens egen statusfil](progress.json) som `gscgrowth`: **1,10 af 1,20 d = 91,7 % verificeret**, mod 12,5 % før livearbejdet. Procenten er vægtet efter planens fem arbejdspakker; den beskriver gennemførelse, ikke trafikvækst.

| Arbejdspakke | Vægt | Verificeret | Resterende betingelse |
| --- | --- | --- | --- |
| Organization-logo og schema | 0,20 d | 0,20 d | Gemt i Rank Math og kontrolleret i offentlig JSON-LD |
| Tre guides | 0,60 d | 0,60 d | Gemt, genlæst i WordPress og kontrolleret offentligt |
| Query-/sideroller og intern linking | 0,15 d | 0,15 d | Kontrolleret 11/12; eksisterende redirects bevares |
| Alt-tekster og betinget CrUX | 0,15 d | 0,15 d | Alt kontrolleret; mobil-CrUX melder utilstrækkelige feltdata |
| Fuld GSC-eftermåling | 0,10 d | 0 d | 28 hele dage efter verificeret offentlig ændring, afklarede data |

## 2. Konkrete ændringer

Den kørbare sandhed er [data/seo-growth-plan.json](../../data/seo-growth-plan.json). Den rummer 29 præcist afgrænsede erstatningsregler og de nye metadata. FAQ-spørgsmålet erstattes to steder, så reglerne omfatter 30 konkrete forekomster. Der tilføjes ikke dublerede introduktioner eller FAQ-afsnit.

| Indlæg | Titel/H1 efter ændringen | Hvad der rettes |
| --- | --- | --- |
| 15 · `/steampunk-costume-ideas/` | 15 Steampunk Costume Ideas: Captains, Inventors & Explorers | Løftet om 30+ matcher nu de 15 nummererede ideer. Beskrivelse og relevante teksthenvisninger tilpasses. Udokumenterede egne fotos, fittings og produkttests erstattes med konkrete planlægningsråd. |
| 1361 · `/steampunk-mad-scientist-costume/` | Steampunk Inventor Outfit: 10 Mad Scientist Costume Ideas | Queryen `inventor outfit` indgår i titel/H1; de 10 eksisterende ideer bevares. Beskrivelse og linktekst til 15-ideersguiden rettes. |
| 798 · `/steampunk-vs-dieselpunk/` | Eksisterende titel/H1 bevares | Sammenligningsoverskrift og beskrivelse præciseres. FAQ-spørgsmålet ændres både synligt og i eksisterende JSON-LD. Påstanden om lagerførte goggles, en tom salgsoverskrift og udokumenterede egne tests fjernes. |

De to nye SEO-titler er 59 og 57 tegn; beskrivelserne er 133, 135 og 146 tegn. Antallet kontrolleres mod nummererede H2/H3/H4-overskrifter, så almindelige overskrifter med et tal ikke tælles som ideer. Datoen i indlæg 15 ændres kun, når der faktisk sker en indholdsændring; en ny kørsel dagen efter skal være byte-identisk.

Logoet er den eksisterende mediefil **1028**, `wp-content/uploads/2026/11/logo-mark.png`, 512 × 512 pixels. Det er valgt under Rank Math → Titles & Meta → Local SEO og læst tilbage efter genindlæsning. Den automatiske runner bruger felterne `knowledgegraph_logo` og `knowledgegraph_logo_id` i WordPress-optionen **`rank-math-options-titles`**. Temaets logo og favicon er uændrede.

## 3. Hvad der er målt på det offentlige site

Før-billedet ligger i [evidensmappen](../../reports/seo-growth-2026-12-11/), især `public-observations.json` og `rest-audit.json`.

- Offentlig REST indeholder **62 indlæg og 22 sider**. Kontrollen fandt 0 links til de udgåede butiksadresser, 0 billeder uden alt-attribut og 0 ukendte interne stier i dette indhold. En sti i REST-kataloget er ikke i sig selv bevis for en korrekt HTTP-respons.
- Forsiden og alle tre guides har en selvhenvisende canonical. Alle tre guider har eksisterende FAQ; scientist-guiden har også eksisterende HowTo. De genoprettes ikke som nye schema-blokke.
- De tre guiders fulde DOM indeholder samlet 12 billeder, alle med ikke-tom alt-tekst, og ingen links til de udgåede butiksadresser.
- Rank Maths Organization manglede `logo` før ændringen. Efter ændringen finder den offentlige kontrol logoet på forsiden og alle tre guides og validerer PNG-filens integritet og størrelse. REST-værdierne `site_logo = 0` og `site_icon = 0` blev ikke brugt som bevis for årsagen.
- `/shop/`, `/product-category/steampunk-goggles/` og `/product-category/accessories/` ender alle på `https://steamgears.eu/`. Forsidens canonical peger samme sted, og den indeholder ikke Product/Offer. Browsermålingen fastslår slutadressen. Den efterfølgende læsende HTTP-kontrol i `public-html-before.json` dokumenterer én direkte 301 fra hver af de tre adresser til forsiden. Kontrollen som helhed er ufuldstændig, fordi den direkte forespørgsel til forsiden fejlede med en transportfejl; de tre guides svarer 200 og viser de gamle værdier før apply.

Separat observeret i Organization: en ældre beskrivelse med posters/tees/hoodies og en email-værdi uden mailformat. De er dokumenteret som efterfølgende oprydning; denne ændring gætter ikke på kontaktoplysninger eller overskriver ubekræftede indstillingsfelter.

Den afsluttende måling ligger i [public-html-after.json](public-html-after.json). Forsiden og de tre guides returnerer 200 med de forventede metadata, canonical, indekseringsdirektiver og indhold. Alle tre tidligere butiksadresser bevarer deres direkte 301 til forsiden. Der er fortsat ingen Product/Offer på den lukkede butik.

### Mobilhastighed og CrUX

Google Site Kit → Speed → **In the Field / Mobile** viste 11/12: **Field data unavailable**, fordi der ikke er tilstrækkelige reelle brugerdata for forsiden. Det er en aktuel kontrol, ikke den gamle `notConfigured`-status. Der kan derfor ikke angives CrUX-percentiler eller en bestået Core Web Vitals-vurdering. Den separate mobil-labmåling viste LCP **1,4 s**, CLS **0** og TBT **90 ms**. TBT er ikke INP, og laboratorietallene er ikke feltdata. Afgrænsning og observation ligger i [crux-status.json](crux-status.json).

### Sideroller for `steampunk gears`

| Side | Rolle | Beslutning |
| --- | --- | --- |
| `/` | Brand og indgang til guides/DIY | Bevar som forside og eksisterende slutmål for udgåede butiksadresser |
| `/journal/` | Kronologisk artikeloversigt | Bevar indeks; ingen ny konkurrerende salgsside |
| `/steampunk-accessories/` | Guide til at sammensætte accessories | Bevar informativt formål og eksisterende URL |
| `/build/tools-and-materials/` | Praktiske materialer og værktøj | Relevant informationsside; ingen tvungen canonical eller redirect |

Den aktuelle query har kun 15 synlige visninger fordelt på journal (10), forsiden (4) og tools/materials (1), alle uden klik. Det er for lidt til at konkludere skadelig kannibalisering eller vælge en ny eneside. Der er ingen forældede interne butikslinks at omskrive i den kontrollerede publicerede tekst.

## 4. Ny GSC-baseline

Kilde: **GSC SEO & Content Planner (SMEPost)**, ejendom `https://steamgears.eu/`, hentet 11/12. Udbyderen angiver afklarede data. [Baselineoversigten](../../reports/seo-growth-2026-12-11/gsc-baseline-summary-2026-12-11.json) indeholder afgrænsninger og de udvalgte tal for issue #19; fulde kontoudtræk publiceres ikke. GSC Wizard afviste adgang på grund af abonnement; den uafhængige forbindelse gav nedenstående data.

| Mål | 14/10–10/11 | 11/11–8/12 | Forskel |
| --- | --- | --- | --- |
| Klik | 18 | 12 | −6 |
| Visninger | 678 | 742 | +64 |
| CTR | 2,65 % | 1,62 % | −1,04 procentpoint |
| Gennemsnitlig position | 13,49 | 14,28 | 0,79 dårligere |

| Guide | Klik før → nu | Visninger før → nu | Position før → nu |
| --- | --- | --- | --- |
| Costume ideas | 2 → 4 | 110 → 142 | 11,69 → 10,70 |
| Mad scientist / inventor | 0 → 2 | 7 → 64 | 9,43 → 8,56 |
| Steampunk vs dieselpunk | 1 → 0 | 25 → 1 | 9,80 → 1,00 |

Én visning på position 1 er ikke dokumentation for stabil fremgang. Queryen `dieselpunk vs steampunk` vises i det aktuelle udsnit på `/steampunk-vs-dieselpunk-vs-victorian/`, ikke på den prioriterede to-stils-guide. Queryrækker summeres ikke til ejendomstotaler; skjulte/anonymiserede queries og udsnit kan give forskel.

Vinduet slutter **før indholdsændringerne 9/12**, og det indeholder butikkens lukning 2/12. Det beskriver udgangspunktet og kan ikke bruges til at tilskrive effekt til denne implementering. Den oprindelige 20-klik-baseline fra 17/11 bevares som historik i [den oprindelige rapport](../../docs/library/gsc-seo-growth-plan-2026-11-17.md).

## 5. Kørsel og verificering

Liveændringerne blev udført i den godkendte **WordPress-administration**. Hver erstatnings forventede antal blev kontrolleret før gemning. Alle tre indlægs rå HTML blev læst tilbage efter genindlæsning og var identisk med det tilsigtede indhold; titel, Rank Math-felter, slugs og logo blev også læst tilbage. Før/efter-hashes og de observerede felter ligger i [wordpress-ui-readback.json](wordpress-ui-readback.json). Rank Math gengiver `&` som `&amp;` i titelfeltet; den offentlige titel er kontrolleret efter HTML-afkodning.

[deployment-manifest.json](deployment-manifest.json) angiver metoden `wordpress_admin_ui`. Første mulige skrivning er 00:53:51 UTC, sidste gemning 00:58:32 UTC og sidste WordPress-readback 00:58:35 UTC. Manifestet indeholder den særskilte offentlige verifikations tid. Der påstås ikke en CLI-kørsel eller en CLI-genereret backup for denne udrulning.

[seo_growth_apply.py](../../tools/seo_growth_apply.py) er også klar som genanvendelig, automatisk vej. Den validerer hele planen før første skrivning og kræver en autentificeret Novamira CLI-session. Offentlig audit og dry-run kræver ingen skriveadgang:

```bash
python3 tools/seo_growth_apply.py --dry-run
python3 tools/seo_growth_apply.py --audit --json
SEO_RUN="${XDG_STATE_HOME:-$HOME/.local/state}/steamgears/seo-growth/$(date -u +%Y%m%dT%H%M%SZ)"
python3 tools/seo_growth_apply.py --apply --output-dir "$SEO_RUN"
python3 tools/seo_growth_verify.py --manifest "$SEO_RUN/manifest.json"
```

Ved brug af CLI-vejen skal mappen være ny. Backup og før/efter-data gemmes privat, med mappeadgang 0700 og filer 0600. De skal ikke committes. Runneren bruger en WordPress-lås, afviser et ændret før-billede, bevarer andre Rank Math-indstillinger og genlæser resultatet. Delvise fejl medfører fejlstatus. Første mulige skrivning registreres som `applied_at`, og afsluttet serverkald som `apply_completed_at`.

[seo_growth_verify.py](../../tools/seo_growth_verify.py) læser den offentlige HTML: canonical, titel, meta, H1, indholdsændringer, antal ideer, den ændrede FAQs synlige/schema-spørgsmål, indekseringsdirektiver, Organization-logo, logoets billedintegritet og de eksisterende redirects. Et WAF-svar eller et utilgængeligt URL giver en ufuldstændig kontrol. Kun en fuld bestået kontrol kan sætte `public_html = true` og `live_verified_at` i et korrekt, tidligere genlæst manifest med samme planhash.

CLI-backup er genopretningsgrundlag, ikke en automatisk rollback. Ved genopretning sammenholdes den aktuelle WordPress-version med det dokumenterede før/efter-billede; kun de berørte felter gendannes. Senere redigeringer fra andre må ikke overskrives.

### Test og kontrol

**81/81 regressionstests består**: 33 for apply/backup/readback og PHP-fixtures, 21 for GSC-afgrænsning/eksport og 27 for offentlig verifikation. De består også med den sidste tilføjede erstatningsregel. PHP-lint, dry-run og transformation af de tre gemte REST-snapshots består; næste dags genkørsel er idempotent. Fixtures er kodekontrol; WordPress- og offentlig evidens er dokumenteret separat. Den fælles projektstatus er uændret; opgavens egen status står i `progress.json`.

Fællesværnet `bash tools/natlige-vaern.sh` gav **33/36 grønne**. Efter generering af PDF-en består bibliotekskontrollen også. To forhold står åbne: **plugin-smoke** mangler lokal JPEG-understøttelse (`imagejpeg()`); **backupøvelsen** 9/11 er 32 dage gammel mod frist 31. Disse pluginfiler og backuphistorikken er uændrede. S5-livekontrollen består: 19 opfyldt, 0 mangler, 1 uafklaret sandkassekontrol. Detaljer: `reports/seo-growth-2026-12-11/validation.json`.

CI-workflowen [seo-growth.yml](../../.github/workflows/seo-growth.yml) kører regressionerne med Python 3.12 og PHP 8.3 samt dry-run ved relevante pull requests og pushes. Den ændrer ikke WordPress.

## 6. Eftermålingen og åbne afhængigheder

[seo_growth_measure.py](../../tools/seo_growth_measure.py) kræver et deploymentmanifest med både WordPress-readback og offentlig verifikation. Baseline er de 28 hele GSC-dage før første mulige skrivning. Efterperioden starter dagen efter den offentlige verifikation og varer 28 hele dage. Hele overgangsperioden udelades. Datoer beregnes i **America/Los_Angeles**, som GSC API bruger.

```bash
python3 tools/seo_growth_measure.py \
  --manifest "$SEO_RUN/manifest.json" \
  --settled-through YYYY-MM-DD
```

`YYYY-MM-DD` skal erstattes med udbyderens faktiske seneste afklarede dato. Værktøjet udskriver de præcise requests for ejendomstotaler og prioriterede query/page-par. `--before` og `--after` accepterer kun eksportfiler med matchende ejendom, datoer, filtre og dimensionsafgrænsning samt `dataState: final`. CTR forbliver en brøk i data og omregnes kun ved visning. Manglende data bliver ikke til opdigtede nuller. En manuelt indtastet `--deployed-at` er kun planlægning og kan ikke godkende en effektmåling.

De verificerede tidspunkter giver følgende GSC-vinduer:

| Periode | GSC-datoer i Pacific Time |
| --- | --- |
| Førperiode til den kommende sammenligning | 12. november–9. december 2026 |
| Overgangsdag, udelades | 10. december 2026 |
| Efterperiode | 11. december 2026–7. januar 2027 |

Førperioden ovenfor skal hentes særskilt; den er ikke identisk med den allerede hentede beskrivende baseline i §4. Efterperioden er kalenderfærdig **8. januar 2027 kl. 09.00 dansk tid**, men kan først analyseres, når udbyderen bekræfter endelige data til og med 7/1. Der antages ingen fast forsinkelse. En engangsopfølgning er oprettet til **11. januar 2027 om morgenen, Europe/Copenhagen**, for at hente og sammenligne de præcise perioder. En planlagt opgave er ikke en udført eftermåling.

**Resterende afhængighed:** den fulde efterperiode findes endnu ikke. Livekontrollerne og CrUX-afklaringen er gennemført. Issue #19 lukkes først, når efterperioden er hentet og sammenlignet med de samme filtre. Ændringer i trafikken skal vurderes sammen med andre samtidige ændringer og er ikke alene bevis for årsagssammenhæng.

## 7. Primære kilder

- [Google: Organization structured data](https://developers.google.com/search/docs/appearance/structured-data/organization) — logo skal kunne crawles og være mindst 112 × 112.
- [Google: Product snippets](https://developers.google.com/search/docs/appearance/structured-data/product-snippet) — Product-data skal beskrive relevante produkter; den lukkede butik genoprettes ikke som produktside.
- [Google: Search Analytics query](https://developers.google.com/webmaster-tools/v1/searchanalytics/query) — Pacific Time, afklarede data, CTR-enhed og begrænsninger i rækker.
- [Rank Math: Titles & Meta-option](https://github.com/rankmath/seo-by-rank-math/blob/master/includes/class-installer.php).
