# External Integrations

**Analysedato:** 2026-12-11

**Kildebaseline:** `a601eb0049c1ed14cc5a8f5a8b301c5732903745` · Steamgears Autopilot `7.119.0`.

Kortet beskriver integrationernes implementerede kontrakter. Gemte credentials, en lokal test og en vellykket produktionsforbindelse er forskellige ting; ingen konti eller produktionsendpoints er kontaktet i denne kortlægning. Når en sti nedenfor starter med `includes/`, er roden `plugins/steamgears-autopilot/`.

## AI, søgning og datagrænser

### OpenRouter og MWAPI

| Integration | Endpoint og credential-navn | Implementeret anvendelse | Kilde |
| --- | --- | --- | --- |
| OpenRouter | `https://openrouter.ai/api/v1`: `/models`, `/key`, `/chat/completions`; `openrouter_api_key` i Bearer-header | Gratis tekstmodelrotation og nøglekontrol | `includes/openrouter-free.php`, `includes/generator.php` |
| MWAPI | `https://api.mwapi.dev/v1`: `/models`, `/chat/completions`, `/images/generations`; `mwapi_api_key` i Bearer-header | Valgt tekstmodel og billedgenerering | `includes/mwapi.php`, `includes/generator.php` |
| SerpApi | `https://serpapi.com/search.json`; `serpapi_key` | Søgeresultater og emnespørgsmål til Content Studio, med transient-cache | `includes/studio.php` (`SGAP_Research`) |
| Gemini i repoets SEO-job | `GEMINI_API_KEY` | Ekstern model i Python-baseret research/audit; separat fra pluginets AI-router | `seo_agent.py`, `seo_harvester.py`, `.github/workflows/seo_audit.yml` |

`SGAP_AI::provider()` vælger OpenRouter, når en OpenRouter-nøgle er sat og `ai_text_provider` ikke er `mwapi`; ellers vælges MWAPI. Koden i `chat_completions()` følger dette valg. De ældre kommentarer i `includes/generator.php`, som siger »kun MWAPI«, beskriver ikke den aktuelle routing. Der er ikke en automatisk Groq-/Cerebras-reserve i pluginets router; Command Centers egen AI-routing hører til det andet repo.

OpenRouter-kataloget filtrerer `:free`-modeller med nul prompt-/completion-pris, caches i 12 timer og suppleres med `openrouter/free`. `sgap_openrouter_next` bevarer rotationspositionen; fejlende modeller får 10 minutters karantæne i `sgap_openrouter_cooldown`, højst fire modeller forsøges pr. kald, og 401/403 stopper straks. Det er kildekodens adfærd; aktuelle modeludbud og kontokvoter er ikke målt her. Billeder går gennem `SGAP_MWAPI::image()`, også når teksten bruger OpenRouter.

AI-kald udføres fra WordPress-serveren til en ekstern udbyder. At chatten kan udføre registrerede WordPress-abilities lokalt (`includes/chat.php`) gør ikke tekst- eller billedmodellen lokal. Prompter kan indeholde sidetekst, siteprofil og målinger fra `SGAP_Coach`; udgående data skal derfor forstås ud fra `includes/generator.php`, `includes/chat.php` og `includes/studio.php`.

### Nøglestatus og helbred

- `SGAP_KeyCheck::check_ai()` i `includes/keycheck.php` tester den faktisk valgte provider: OpenRouter `GET /key` eller MWAPI `GET /models`. Kontrollen genererer ikke tekst eller billeder.
- `run()` kontrollerer også konfigurerede øvrige AI-/Publer-nøgler, gemmer resultat og tidspunkt i `sgap_key_status` og rydder `sgap_keycheck_pending`. Publer-kontrollen kan udfylde workspace-ID, når kontoen har præcis ét workspace. Den er derfor ikke en ren lokal læsefunktion, selv om API-kaldene undersøger forbindelse.
- `SGAP_REST::snapshot()` i `includes/core.php` returnerer det **gemte** `status.key_test`. `status.ai_configured` kontrollerer nøgle/model-tilstedeværelse, ikke om udbyderen svarer nu. `last_generation` og `last_articles` er gemte kørselsrapporter; et snapshot udfører ikke en ny AI-generering.
- `includes/keys.php` rydder relevante caches ved nøgleskift og viser secrets maskeret. `includes/generator.php` standser en batch ved afvist nøgle eller manglende kredit og rapporterer årsagen.

## Sociale kanaler og distribution

`SGAP_Channel_Setup::CHANNELS` i `includes/channel-setup.php` har **11 opsætningsvalg**, inklusive Reddit og Publer. `SGAP_Direct::MODULES` i `includes/direct.php` har **9 direkte publiceringsadaptere**. Det er ikke et bevis for 11 aktive konti. `connection_status()` skelner selv mellem gemt konfiguration og verificeret publiceringstilladelse.

| Kanal/tjeneste | Implementeret forbindelse | Kilde |
| --- | --- | --- |
| Publer | `https://app.publer.com/api/v1/`, workspace/account-opslag og publiceringsjobs; alternativt kanal-RSS under `/wp-json/sgap/v1/feed/…` | `includes/publer.php`, `includes/rss.php` |
| Facebook Page | `graph.facebook.com`; Graph-version fra indstilling, standard `v21.0`; Page-token og Page-ID | `includes/facebook.php` |
| Instagram | `graph.instagram.com` eller `graph.facebook.com`; konto-/tokenvalg, container/publicering, billedkontrol | `includes/instagram.php`, `includes/ig-image.php` |
| Pinterest | `https://api.pinterest.com/v5`; pins, boards, analytics og OAuth-fornyelse | `includes/pinterest.php`, `tools/pinterest_connect.py` |
| Threads | `https://graph.threads.net/v1.0`; tekst-/billedcontainer og publicering | `includes/threads.php` |
| X / Twitter | `https://api.x.com/2`; bruger-token og tweet-oprettelse | `includes/twitter.php` |
| LinkedIn | `https://api.linkedin.com/v2`; `ugcPosts`, author-URN og Rest.li-header | `includes/linkedin.php` |
| Bluesky | `https://bsky.social/xrpc/`; app-password, session og AT Protocol-opslag | `includes/bluesky.php` |
| Mastodon | Valgt instans, access-token og REST API | `includes/mastodon.php` |
| Telegram | `https://api.telegram.org/`; bot-token og chat-ID | `includes/telegram.php` |
| Reddit | OAuth hos `www.reddit.com`, API hos `oauth.reddit.com`; særskilt forum-/linkkø og radar | `includes/reddit.php`, `includes/forum.php` |

`publish_mode = direct` holder kanaler uden direkte forbindelse tilbage; Publer er ikke fallback i denne tilstand. I RSS/API-tilstand vælger routeren direkte adapter for de kanaler, hvor `handles()` er aktiv, og bruger ellers Publer. Ukendt resultat fra en direkte publicering stoppes til gennemgang i `SGAP_Direct::finish()`; en mistet kvittering må ikke udløse blind genpublicering.

Opsætning, verifikation og aktiv publicering er særskilte handlinger i `includes/channel-setup.php`. Lokale social-kort fra `includes/social-card.php` er en billedfallback, ikke en erstatning for platformens konto, scopes eller billedkrav. TikTok/YouTube er ikke adaptere i `SGAP_Direct::MODULES` ved denne baseline.

## Command Center-broen og P47

Serverkald går **Command Center → WordPress**; pluginets CC-bro poller ikke den eksterne server. Login-knappen kan sende ejerens browser til Command Center. REST-præfikset er `/wp-json/sgap/v1`.

### Authentication og kontrakter

| Rute/flade | Adgang | Data og adfærd | Kilde |
| --- | --- | --- | --- |
| `POST /pair` | Engangskoden er credential; routens permission-callback er offentlig, men callbacken validerer kode og HTTPS | Opretter WordPress Application Password for administratoren bag koden og returnerer den én gang | `includes/cc-pair.php` |
| `POST /unpair` | Logget ind + `manage_options`, HTTPS/localhost | Tilbagekalder brugerens app-passwords med navnet `Command Center`; rydder CC-URL, SSO-link og ventende parringskode | `includes/cc-pair.php` |
| `GET /snapshot` | `manage_options` | Site/version, `site_url`, `site.url`, ekko af `X-Request-Id`, kø, kladder, cached nøglestatus og CC-status | `includes/core.php` |
| `GET/POST /keywords`, `GET/POST /priorities` | `manage_options` | Emner, dublet-/forbrugsstatus og prioriteter, lagret lokalt i WordPress | `includes/keywords.php`, `includes/priorities.php` |
| `GET /deploy-requests`, `POST /deploy-requests/{id}` | `manage_options` | CC henter ønsker og rapporterer accepted/deploying/drafts/live/failed; pluginet kontakter ikke CC for at starte jobbet | `includes/deploy-requests.php` |
| `POST /niche`, `GET /niche/runs`, `POST /niche/rollback` | `manage_options` | P47: preview som standard; `apply=true` ændrer metadata/kategorier/design og opretter trust-sider som kladder | `includes/niche-deploy.php` |
| `GET /operations/{op_id}` | `manage_options` **eller** `edit_posts` | P47: læser gemt operationsresultat; ukendt/udløbet ID giver `found=false`, `status=unknown` | `includes/operations.php` |
| `POST /cc-link` og admin-post `sgap_cc_login` | Administrator; loginformularen kræver desuden nonce | Registrerer SSO-link og udsteder browserbillet | `includes/command-center.php` |

WordPress står for brugerautentifikationen, normalt Application Passwords over HTTPS i CC-forbindelsen. `X-Command-Center` er **ikke** en autentifikationsmekanisme: `SGAP_CC::note_call()` bruger den til versions-/senest-set-observation efter capability-kontrollen. `X-Request-Id` er korrelation, mens `X-Op-Id` identificerer genkørsel.

Parringskoden har 15 minutters levetid, gemmes som hash, forbruges før app-password-oprettelse og brændes efter fem forkerte forsøg. `sgap1.`-strengen indeholder sitets URL og engangskoden. `SGAP_CC_Pair::unpair()` rydder ikke hele operationsjournalen eller alle historiske målinger; den tilbagekalder den konkrete brugers CC-adgang og forbindelsesindstillinger.

### Operationsjournal, rollback og grænser

- `SGAP_Operations` gemmer op til **100** poster i `sgap_cc_operations` med **7 dages TTL**, `autoload=false`, operation-ID på 1–96 tilladte tegn samt handling, status og resultat. Et afsluttet `niche`- eller `manage-plugin`-resultat kan returneres som `replayed` ved genkørsel.
- `manage-plugin` er en WordPress **ability** fra `includes/admin-tools.php`; dens transport afhænger af den aktive Abilities/MCP-flade. Den skal ikke forveksles med en særskilt `/sgap/v1/manage-plugin`-rute. `SGAP_Operations::header_op_id()` understøtter HTTP-header og inputparameter.
- Journalen er resultatbaseret genafspilning med begrænset retention; koden etablerer ikke en generel atomisk joblease eller distribueret exactly-once-garanti. Ukendt operation efter timeout/udløb beviser ikke, at ingen ændring fandt sted.
- `SGAP_Niche_Deploy` gemmer `sgap_niche_design` og op til ti kørsler i `sgap_niche_runs`. Rollback gendanner tidligere site-metadata/design og fjerner registrerede nye kategorier og stadig-kladde-sider. Den er ikke en fuld databasebackup eller en transaktion, der ophæver enhver delvist udført ændring.
- P47-kontrakten har lokale assertions i `plugins/tests/cc-bridge-contract.php`. Dette dokument påstår ikke, at kontrakten er liveverificeret mod en opdateret CC-server.

### SSO

`includes/command-center.php` opbevarer `sgap_cc_link`, kræver HTTPS bortset fra localhost og udsteder en **60 sekunders HMAC-SHA256-billet** med tilfældigt `jti`. Admin-post-handleren kræver `manage_options` og nonce og omdirigerer med HTTP 303 til `/cc-sso?t=…`. Kun det faste mål `forbindelser` tilføjes som `to` for nøgleknappen. Modtagelse, replaybeskyttelse og login på CC-siden kan ikke verificeres fra pluginrepoet alene.

## WordPress, SEO og eksterne AI-klienter

- **Rank Math og Yoast:** `includes/site-seo.php`, `includes/studio.php` og `includes/meta-audit.php` læser/skriver SEO-felter. `includes/mcp-tools.php` har forsidekontrakt for global blogforside og statisk forside samt forventede gamle værdier ved ændringer. Det dokumenterer kodevejen, ikke en aktuel installeret Rank Math-version.
- **IndexNow:** `SGAP_MCP_Tools::indexnow_submit()` i `includes/mcp-tools.php` sender til `https://api.indexnow.org/indexnow`; `includes/automation.php` kan udløse det via `auto_indexnow`.
- **AI Engine/Novamira MCP:** `includes/mcp-auth.php` og repoets `tools/mcp_*.py` håndterer eksterne OAuth-/MCP-flader. `includes/abilities.php` og `includes/mcp-tools.php` registrerer lokale abilities; `wordpress/mu-plugins/sgap-mcp-schema-fix.php` og `aimlapi-tool-schema-sanitizer.php` tilpasser skemaer. Udbuddet afhænger af installerede plugins, credentials og capabilities.
- **ChatGPT Actions/AI access:** `includes/ai-access.php` udstiller offentligt OpenAPI-skema under `/sgap/v1/openapi`, men indholdsoperationer kræver klientens egen Application Password. Klientrollen er author/editor, aldrig administrator; capabilities til plugins, indstillinger, brugere og rå scripts fjernes. Ny publicering kræver klientens særskilte `sgap_ai_may_publish`-tilladelse.
- **Adminchattens profiler:** `includes/profiles.php` og `includes/chat.php` styrer synlige/eksekverbare abilities. `site_admin` kan aktivere AI Engines Dynamic REST/Abilities via `SGAP_AdminTools`; det er et andet adgangsniveau end de begrænsede AI-access-brugere.

## Publiceringsgrænser

- `SGAP_Studio::write()` opretter WordPress-artikler som kladder, og P47-nicheopsætning opretter trust-sider som kladder. Campaign Agent skriver sociale kladder til gennemgang. Kilder: `includes/studio.php`, `includes/niche-deploy.php`, `includes/campaign-agent.php`.
- Koden indeholder **opt-in til automatisk publicering**: `full_auto_enabled` lader godkendte sociale kladder gå til køen i `SGAP_Generator::write_for()`, og `auto_publish_articles` lader `SGAP_Auto::article_result()` publicere skrevne artikler. Derfor er »pluginnet kan aldrig publicere automatisk« forkert; faktisk adfærd afhænger af gemte indstillinger.
- Køen anvender preflight, kvalitet, dubletkontrol, pause/quiet hours og kapacitetsgrænser. Konti/scopes og en grøn modelnøgletest tilsidesætter ikke disse gates. Kilder: `includes/core.php`, `includes/preflight.php`, `includes/quality.php`, `includes/duplicate.php`, `includes/blackout.php`, `includes/publer.php`.
- Ejerens draft-first-projektpolitik i `.planning/PROJECT.md` er bredere end standardværdier i enkelte kodeveje. En statusforespørgsel eller denne kortlægning giver ikke anledning til at aktivere publicering.

## Hosting, CI og eksternt værktøj

- `.github/workflows/novamira-keepalive.yml` og `tools/mcp_keepalive.py` beskriver tokenfornyelse og `tools/live_state.py`-rapporter; et eksisterende workflow beviser ikke en aktuel autoriseret session.
- `.github/workflows/backup-doelse.yml` og `tools/db_drill_ci.py` kræver eksterne database-secrets og netværksadgang. `.github/workflows/niche-scan.yml` og `tools/niche_scanner.py` afhænger tilsvarende af Pinterest-adgang. Ingen af disse kontroller er kørt mod produktion her.
- GitHub Releases bruges af `includes/updater.php`; `.github/workflows/release.yml` bygger ZIP og checksum. Et lokalt source-commit er ikke en installeret release.
- Den eksterne GSD CLI følger ikke med pluginet; se `STACK.md` for `.agents/gsd-core/`-afhængigheden. STATE bruger nu den lokale Python-manager som portabel læsende genoptagelseskommando; dette installerer ikke den eksterne CLI.

*Kortlagt fra kildefiler 2026-12-11; integrationernes livefunktion og kontotilladelser er ikke genmålt.*
