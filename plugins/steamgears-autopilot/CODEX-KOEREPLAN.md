# Steamgears Autopilot · Sociale medier og tokens

18. december 2026 · Køreplan til WordPress-pluginet og Command Center (CC)

## Mål og afgrænsning

Facebook-sider, TikTok, Pinterest og YouTube skal kunne styres under **Steamgears → Sociale medier**. Brug direkte API-forbindelser og valgfri RSS uden ekstern udgivelsestjeneste. Fjern Publer fra aktiv kode, brugerflade, planlagte job, netværkskald og installationskrav. Bevar historik og gamle indstillinger inaktive. Ingen betalt tjeneste er en forudsætning.

Kildegrundlaget er ~/steamgears-site/plugins/steamgears-autopilot/includes og ~/command-center. Kontrollér installeret version før ændringer. Den lokale ZIP i ~/steamgears-plugin er en delpakke. CC-grenen origin/codex/social-tokens-per-site-1216 indeholder projektbundne felter i app/parts/04_auth.py. Bekræft at de findes i det aktive miljø før import.

## 1. Afvikl den gamle udgivelsesvej

- [ ] Tag tidsstemplede sikkerhedskopier af berørte filer og databaser. Registrér køstatus, eksisterende feedadresser og eksterne abonnementer pr. site.
- [ ] Sæt ekstern levering på pause. Frakobl gamle abonnementer hos modtageren før nye udgivelser. Flyt eventuel delt kølogik ud af publer.php, og fjern aktiv indlæsning, nøgler i UI, rutekald, valg, hjælpetekster og afhængigheder. Gennemgå også CC og tests.
- [ ] Bevar kladder, godkendelser, kø-ID’er, log og tidligere leverancer. Sæt poster med ukendt leveringsstatus til manuel afklaring. Ingen automatisk genafsendelse.
- [ ] Kontrollér på testsite at opstart, cron og kø fungerer uden den gamle integration. Netværkstesten skal vise nul kald til den gamle tjeneste.

## 2. Én kanal ad gangen

Vis konto, site, miljø, kilde, udløb, seneste kontrol, næste forsøg og fejlårsag. Skeln mellem manglende adgang, kræver login, klar til læsning og klar til udgivelse. Genbrug keys.php, keycheck.php, channel-setup.php og channel-health.php.

| Kanal | Felt i CC | Krav og test i pluginet |
| --- | --- | --- |
| Facebook | SOCIAL_FACEBOOK_GRAPH_TOKEN | Brug facebook_access_token. Kontrollér side-ID og rettigheder. rest_refresh() kalder sync(). Verificér særskilt om ny sideadgang kan hentes, ellers vis login. |
| Pinterest | SOCIAL_PINTEREST_TOKEN | Brug pinterest_access_token og eksisterende refresh(). Kontrollér board, app og miljø. Sandbox må aldrig markeres som klar til produktion. |
| YouTube | Nyt felt til OAuth-forbindelse | CC-grenen mangler YouTube. Registrér kanal-ID og OAuth-klient. Genbrug youtube.php og access_token(true) ved lokal fornyelse. Test kanal og uploadadgang separat. |
| TikTok | SOCIAL_TIKTOK_TOKEN | Tilføj adapter, konto-ID, udløb og OAuth-fornyelse. Kontrollér godkendte rettigheder og synlighed før direkte udgivelse. Tilbyd manuel aflevering ved begrænsninger. |

- [ ] **Indsæt token** åbner et tomt maskeret felt. Vis kun relevante supplerende felter til konto, klient og fornyelse. Test kandidaten server-side før lagring. Tomt felt bevarer nuværende værdi. Ved kontoskift kræves særskilt bekræftelse.
- [ ] **Test forbindelse** læser konto og rettigheder uden opslag. **Forbind igen** åbner platformens login med valideret OAuth-state og PKCE hvor understøttet.

## 3. Import og automatisk hentning fra Command Center

- [ ] **Hent fra Command Center** viser kun metadata for det tilknyttede projekt. Vælg kanal og konto, kontrollér ændringer og importér. Afvis forkert site, konto, miljø, manglende adgang og ældre versioner.
- [ ] Udvid app/parts/08_social.py og includes/command-center.php med en afgrænset serverforbindelse. Brug eksisterende projektkontekst, social_site_id() og forseglede værdier. CC skal selv validere sitebindingen. Ingen global reservekonto eller direkte databaselæsning fra WordPress.
- [ ] Foreslået POST /social/token/import over HTTPS med autentificeret site, kanal, konto, kendt version, tidsstempel og engangsværdi. Afvis genbrug og omdirigeringer. Returnér kun nødvendig adgang, udløb og version til serveren med no-store. Ingen hemmeligheder i browser, URL, log, RSS eller statusrapport.
- [ ] **Hent automatisk fra Command Center** er et tilvalg pr. kanal. Kontrollér ved aktivering, hvert 15. minut og før planlagt levering ved behov. Hent kun nyere gyldig adgang. En manuelt valgt kilde overskrives aldrig automatisk.
- [ ] Giv kun autoriserede administratorer adgang til ændringer. Kontrollér WordPress-rettighed og nonce. Krypter lagrede hemmeligheder med nøgle adskilt fra databasen. Log aktør, tidspunkt, projekt, kanal og resultat uden tokenværdi.

## 4. Forny token

- [ ] **Forny token** og automatisk fornyelse bruger samme funktion. Ved CC som kilde fornyer CC og returnerer den nye adgang. Ved lokal kilde fornyer pluginet. Kun én ejer må rotere et refresh-token.
- [ ] Gem udløb i UTC. Planlæg fornyelse før udløb med margen tilpasset levetiden. Brug lås pr. site og konto. Gem roteret refresh-token og adgang samlet og sikkert. Bevar seneste fungerende adgang ved fejl.
- [ ] Ved 401 forsøges én fornyelse. Ved manglende samtykke vis **Forbind igen**. Ved 429 respekteres Retry-After. Ved driftsfejl øges ventetiden gradvist. Vis overskredne cron-kørsler. Gentag aldrig en usikker udgivelse blindt.
- [ ] Test dobbeltklik, samtidige job, tilbagekaldt adgang, manglende refresh-token, utilgængeligt CC og udløbet adgang. Første login kræver brugerens samtykke.

## 5. Selvstændig RSS

- [ ] Genbrug rss.php og SGAP_RSS::url(). Vis **Kopiér RSS-link**, **Vis eksempel** og **Test feed** for hver understøttet kanal. Eksempel på eksisterende format er /?sgap_feed=facebook.
- [ ] Udgiv kun godkendte, frigivne og offentlige poster. Brug stabil GUID, titel, kanonisk link, dato, beskrivelse og mediefil med korrekt MIME-type. Kontrollér XML, tidszone, dubletter og tomt feed.
- [ ] Vælg én leveringsvej pr. køpost og kanal. Direkte API, RSS eller manuel aflevering. RSS kræver en kompatibel modtager for videre udgivelse. Vis **Tilgængelig i RSS** indtil faktisk udgivelse er bekræftet. Undgå automatisk skift ved API-fejl.

## 6. Sikker drift før første aktive kanal

De syv krav i denne fase skal være testet før første produktionskørsel. Implementér kanalstyring sammen med fase 5. Genbrug SGAP_Queue i core.php, SGAP_RSS i rss.php og rapporterne i channel-health.php.

- [ ] **Individuel kanalstyring.** Gem valget Direkte API, RSS, Manuel eller Deaktiveret pr. site og kanal. Erstat det globale valg i SGAP_RSS::enabled() og afgræns release() og køens claim() til den valgte leveringsvej. Fasthold leveringsvejen på køposten. Ved ændring sættes berørte ventende poster på pause til gennemgang. Test alle fire tilstande samtidigt på ét site og kontrollér at et andet site er uændret.
- [ ] **Kontovalidering.** Bind godkendelsen til site, kanal, eksternt konto-ID og relevant side, board eller kanal-ID. Kontrollér bindingen igen før levering. Test et kontoskift efter godkendelse. Den gamle køpost skal blokeres indtil ny godkendelse.
- [ ] **Dubletbeskyttelse.** Gem et stabilt leverings-ID pr. site, destination og godkendt opslag. Brug atomisk reservation og gem eksternt ID ved succes. Ved timeout efter afsendelse skal status afklares hos platformen eller manuelt før genforsøg. Test to samtidige cron-job og et tabt svar. Der må højst ske én udgivelse.
- [ ] **Nødstop.** Udvid køens eksisterende blokering med stop pr. kanal og for hele sitet. Kontrollér stoppet igen umiddelbart før API-kald og RSS-frigivelse. Test stop efter reservation, mens en anden kanal fortsætter. Bevar køen og vis ventende poster før genstart. Allerede afleverede opslag og hentede feeds kan ikke kaldes tilbage med stoppet.
- [ ] **Tokenovervågning.** Vis udløb og seneste vellykkede fornyelse. Varsl én gang ved 7, 3 og 1 dag for langlivede tokens, når fornyelse kræver handling. For kortlivede tokens varsles ved mislykket fornyelse. Vis ukendt udløb særskilt. Test med simuleret tid og nulstil varsler efter fornyelse.
- [ ] **Automatisk genforbindelse.** Ved midlertidigt CC-udfald fortsætter direkte levering med gyldig lokal adgang og verificeret kontobinding. Når adgang udløber, holdes kun berørte poster tilbage. Genoptag efter vellykket kontrol, hvis kanalen fortsat er aktiv og ikke manuelt stoppet. Test både udfald og tilbagekaldt samtykke. Sidstnævnte skal kræve nyt login.
- [ ] **Diagnostik.** Tilføj knappen Test alle forbindelser. Vis pr. kanal resultat, tidspunkt og næste handling for CC, konto, token, rettigheder, mediekrav, RSS, kø og cron. Test med et udløbet token og en forsinket cron-kørsel. Begge fejl skal vises uden at ændre køen, offentliggøre indhold eller afsløre hemmeligheder.

## 7. Redaktion og opfølgning

De fem udvidelser kan leveres enkeltvis efter fase 6. Kør de relevante test fra fase 8 ved hver levering.

- [ ] **Automatisk medietilpasning.** Kontrollér filtype, størrelse, format, tekstlængde og hashtags mod kanalens krav. Gem varianter ved siden af originalen. Vis beskæring og tekstændringer før godkendelse. Test et bredt billede og en video i et ugyldigt format. Hvis konvertering mangler, skal brugeren kunne vælge en anden fil uden tab af originalen.
- [ ] **Udgivelseskalender.** Vis kladder, godkendelser, planlagte og blokerede opslag med filtre for site og kanal. Gem UTC og vis sitets tidszone. Test flytning over sommertid og samtidig redigering. Der må kun være én gyldig reservation efter flytning.
- [ ] **Statistikdashboard.** Genbrug kanalernes analysefunktioner og knyt klik, rækkevidde og engagement til eksternt opslag, periode og datakilde. Vis seneste opdatering. Test at manglende adgang og RSS uden kvittering vises som ukendte værdier, mens et målt nul vises som nul.
- [ ] **Command Center-synkronisering.** Send kanalstatus, fejlkode og leveringsresultat med unikt hændelses-ID og projektbinding. Hold statusdata adskilt fra tokenimporten. Gem usendte hændelser lokalt ved udfald. Test genafspilning efter afbrudt forbindelse. CC skal registrere hver hændelse én gang på korrekt projekt uden tokenværdier.
- [ ] **Notifikationer.** Vis udløbsvarsler, vedvarende fejl og blokerede opslag i WordPress og CC. Tilbyd e-mail som tilvalg pr. site. Saml gentagne hændelser og send én besked ved genoprettelse. Test at tre identiske fejl giver ét åbent varsel, og at en anden hjemmeside ingen besked modtager.

## 8. Godkendelse og udrulning

- [ ] Kør PHP-syntakskontrol, pluginets kanal- og køtests samt CC-tests med kunstige tokens og to adskilte projekter. Test at hverken forkert projekt eller gamle svar kan ændre en konto.
- [ ] Gennemfør manuel indsættelse, import, automatisk hentning, fornyelse og RSS-test for hver kanal på staging. Registrér resultat og eventuelle platformbegrænsninger. Ingen offentlige testopslag.
- [ ] Aktivér én kanal ad gangen efter godkendt test. Ved fejl stoppes nye leverancer og automatisk hentning. Gendan seneste fungerende kode og konfiguration uden at rulle køhistorik tilbage. Kontrollér roterede tokens hos kilden før genstart.

Køreplanens kontrolpunkter er åbne indtil implementering og test er dokumenteret.

## Overdragelse til næste chatbot

Start med at læse denne fil fra top til bund og kontrollér GitLab-issue for aktuel status. Arbejd i GitLab-projektet `humle93/steamgears-site`, branch `main`, under `plugins/steamgears-autopilot/`. Den lokale mappe `~/steamgears-plugin` rummer køreplan og pakke, men er ikke Git-repository.

Før kodeændringer: læs repoets `AGENTS.md`, `docs/agent-profil.md`, pluginets `ROADMAP.md` og relevante filer i `includes/`. Kontrollér den aktuelle `main` og arbejdstræets ændringer. Tag tidsstemplet backup før ændring af eksisterende filer.

Næste tekniske leverance er fase 1, afvikling af Publer. Kortlæg først alle indlæsninger, indstillinger, REST-ruter, cron-job og køafhængigheder. Fjern kun Publer-specifikke dele, og bevar kø, kladder, godkendelser, historik og RSS. Ret køreplanens afkrydsninger først, når den beskrevne kontrol er udført og dokumenteret.

Følg derefter fase 2 kanal for kanal. Rækkefølgen er Facebook, Pinterest, YouTube og TikTok. Udvid Command Center-import, sikker tokenlagring og fornyelse før produktionsudgivelse. Implementér individuel leveringsvej pr. kanal før parallel drift med RSS. Brug staging og kunstige tokens. Foretag ingen offentlige testopslag.

Opdatér issue med fremskridt og blokeringer. Commit ændringerne afgrænset, og push til GitLab. Medtag ikke andre lokale ændringer eller sikkerhedskopier.
