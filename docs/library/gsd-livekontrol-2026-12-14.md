# Livekontrol af relaunch og drift

14. december 2026. Steamgears Autopilot 7.119.5 på steamgears.eu og Command Center 7.118.0. Fase 1 og 2 er afsluttet. Tre pluginmoduler blev verificeret i fase 3.

## Beståede acceptkriterier

- **P41.** Knappen Command Center keys gav HTTP 303 til Command Center. Moduler åbnede med fragmentet forbindelser, og siden med det tilsvarende element svarede HTTP 200. Genbrug af den samme engangsbillet i en frisk klient førte til login uden en sessionscookie.
- **P43.** Settings indeholdt 15 nøglekort. Alle 15 havde en fold-ud-guide med nummererede trin. Facebook, Instagram og Pinterest beskrev direkte publicering.
- **P45.** Test connections blev kørt fra System. OpenRouter-kortet viste en grøn Last test og en bekræftet nøgle. Ingen tomme kort viste en fejlet test.
- **P47, snapshot.** Et autentificeret snapshot gav HTTP 200 med korrekt siteadresse og præcis det request-ID, som klienten sendte.

## Hvor fase 3 står åben

Samme operations-ID blev brugt til to POST-kald med apply=false. Begge returnerede applied=false. Et mellemliggende opslag på operations-ruten samt kontrolopslaget bagefter gav HTTP 200. Kontrolopslaget viste found=false og status unknown. Gentagelsen havde intet replayed-felt. Det matcher pluginnets kontrakttest for skrivefri forhåndsvisning. Den aktuelle faseplan forventer derimod en gemt operation. Gemte operationer og gentagelse af apply er dækket i den lokale smoke-suite. Hele suiten bestod med 1.924 checks i arbejdstræet.

WordPress havde ingen gemt sgap_cc_priorities, og deploy-requests returnerede en tom liste. Ingen af aflæsningerne beviser et poll fra Command Center. En rigtig deploy-anmodning kan ændre det parrede domænes navn, undertitel og kategorier. En prøve med tilbagemelding kræver et egnet mål. I adminmenuen manglede skjuleklassen på tre links: Status, Settings og Socialsteam. Planens P46-kriterium angiver to links. P44 på fire domæner og en Rank Math-skriveprøve på en frisk installation udestår.

## Fase 4 til 7

- **Fase 4.** Det autentificerede WordPress-opslag returnerede alle 20 ID'er 2399 til 2418 med status draft. Publicerings- og indekseringsbeslutningen udestår.
- **Fase 5.** Den offentlige forumadresse svarede HTTP 200 uden DiscussionForumPosting eller forum.css. En autentificeret sidesøgning efter shortcoden fandt ingen match. Reddit-radaren returnerede en tom liste og efterspurgte app-ID og secret. Spor A er valgt til manuel deling.
- **Fase 6.** Den manuelle gendannelse fra 13/12 holder fristen med 285 tabeller, 11 sekunders RTO og nul afvigelser. Staging-certifikatet matchede fortsat ikke værtsnavnet. GitHub viste main som ubeskyttet, nul aktive branch rules og nul DB_-secrets.
- **Fase 7.** Ejerens beslutning om at holde Cirla slukket gælder fortsat. Der er intet nyt 24-timers observationsvindue.
