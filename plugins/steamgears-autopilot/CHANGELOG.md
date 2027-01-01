# Patch notes — Steamgears Autopilot

Nyeste version øverst. Hver note siger hvad der blev **tilføjet, ændret eller rettet**, hvordan det er
målt, og hvilket versionsnummer den hører til. Versionsnummeret i den øverste overskrift skal matche
`SGAP_VERSION`, plugin-headerens `Version:` og navnet på den zip, release-workflowen bygger — det tjekkes af
`python3 tools/patch_notes.py --check`.

Noterne er skrevet ud fra commit-historikken og de dokumenter der hører til hver version. Versioner før
7.65.0 er ikke backfillet; deres historik står i git og i README's afsnit pr. funktion.

<!-- patch-notes: baseline 7.65.0 -->

## 7.123.8 — 2027-01-01

- **Rettet (test, dato-forældelse):** `plugins/tests/smoke.php` brugte faste datoer (24.–27. dec. 2026) i de to checks *blackout: reschedule moves only the post inside the range* og *a moved post is not moved again on the next tick*. `SGAP_Blackout::reschedule()` ser bevidst kun på perioder, der ikke er slut, så begge checks begyndte at fejle, da datoen passerede 26/12 2026 (målt 1/1 2027: 2008 PASS, 2 FAIL). Checks bruger nu en periode relativt til dags dato (+10 til +11 dage).
- **Uændret:** ingen plugin-kode er ændret, kun versionsnummeret. `smoke.php`: 2010 PASS, 0 FAIL; `php -l` rent. Ikke verificeret: GitHub Actions kan ikke køre (betalingsfejl), så CI er ikke set.

## 7.123.7 — 2026-12-30

- **Rettet (OpenRouter-rotation, live-fund):** sidste generering på steamgears.eu (29/12 23:43) gav 3 kladder og 3 fejl: to upstream-rate-limits og "4 free models tried, last liquid/lfm-3-1.7b:free: gave an empty answer". Den samme 1,7B-model svarede tomt 23/12, 25/12 og 29/12; en times cooldown (7.123.4) fjerner den ikke, den bruger stadig ét af fire forsøg hver time. Nyt: `SGAP_OpenRouter::sized()` udelukker modeller, hvis id erklærer under 3 mia. parametre (`MIN_PARAMS_B`), fra rotationen; `suited()` kalder den først, så den gælder alle kald. Modeller uden størrelse i navnet og `openrouter/free` beholdes, kun navnet efter `/` tæller, og består kataloget kun af små modeller, bruges listen som før.
- **Test:** 5 nye checks i `plugins/tests/openrouter.php` (filter, kun modelnavnet tæller, kun-små-modeller, `suited()` på almindeligt kald, intet request til 1,7B-modellen); uden rettelsen fejler de (`sized()` findes ikke). `smoke.php`: 2010 PASS, 0 FAIL. **Ikke verificeret live**, før 7.123.7 er installeret (sitet kører 7.123.0 pr. 30/12 05:39). Størrelsen læses kun af id'et; modeller uden tal i navnet kan stadig svare tomt.

## 7.123.6 — 2026-12-29

- **Rettet (kø-tabel, live-fund):** `error-log` på steamgears.eu 29/12 viste 92 databasefejl "Unknown column 'last_error'" fra `UPDATE sgap_queue ... SET status='published', delivery_route='rss', last_error=''` (første 28/12 19:45). Tabellen oprettes med `CREATE TABLE IF NOT EXISTS`, så en eksisterende tabel aldrig får nye kolonner, og `ensure_queue_schema()` efterfyldte kun `priority`, `delivery_route`, `attempt_count` og `locked_until`. Følgen: et opslag, der blev leveret via RSS, kunne ikke markeres som `published`. Nu efterfylder `SGAP_Priority_Scheduler::missing_column_sql()` alle 16 kolonner efter `id`, og `SCHEMA_VERSION` er 7.123.6, så opgraderingen kører igen på sites, der allerede står på 7.121.0-skemaet.
- **Test:** `plugins/tests/queue-schema.php` (6 checks: fuld tabel, live-tabellen uden `last_error`, gammel tabel, store/små bogstaver, skemaversion, alle skrevne kolonner dækket). **Ikke verificeret live**, før 7.123.6 er installeret; mod en rigtig MySQL-tabel er kun SQL-sætningerne bygget, ikke kørt (ingen database her). Rækker, der fejlede 28/12, står stadig som ikke-`published`, indtil kolonnen er tilføjet; om de leveres dobbelt, er ikke målt.

## 7.123.5 — 2026-12-28

- **Rettet (OpenRouter-rotation, live-fund):** sidste generering på steamgears.eu (27/12 23:24) gav 0 kladder af 4 kilder: to fejlede med "4 free models tried ... temporarily rate-limited upstream", én med "3 free models tried ... gave an empty answer", og den fjerde fandt "every free model is busy". Tre generinger i træk (23/12, 25/12, 27/12) endte dermed på et enkelt kalds fire modeller, selv om kataloget har 15 gratis modeller. `SGAP_OpenRouter::chat()` kører nu op til **to runder** (`MAX_ROUNDS`) på hver `MAX_TRIES` modeller: svarer ingen i første runde, henter den næste runde andre klare modeller (de fejlede hviler allerede i cooldown, og ingen model prøves to gange). Der startes ingen ny runde efter 45 sekunder (`ROUND_BUDGET_SECONDS`), så et langsomt kald ikke rammer PHP's tidsgrænse. Afvist nøgle (401/403) stopper stadig med det samme, og et kald, der svarer med det samme, laver stadig kun ét request.
- **Ændret:** grænsen på fire modeller gælder nu pr. runde, ikke pr. kald (fejlbeskeden nævner det samlede antal prøvede modeller). Den gamle check *at most four models per call* er omskrevet til denne adfærd og er ikke slækket: den kræver 6 forskellige modeller i 6 kald.
- **Test:** 4 nye checks i `plugins/tests/openrouter.php` (anden runde svarer, højst 2 x MAX_TRIES kald, afvist nøgle stopper, ét kald når første model svarer); de to første fejlede uden rettelsen. `smoke.php`: 2005 PASS, 0 FAIL. **Ikke verificeret live**, før 7.123.5 er installeret (sitet kører 7.123.0 pr. 28/12 05:39, så hverken 7.123.1–7.123.4 er installeret). Tidsbudgettet er ikke testet med et rigtigt langsomt kald.

## 7.123.4 — 2026-12-25

- **Rettet (OpenRouter-rotation, live-fund):** sidste generering på steamgears.eu (25/12 03:19) gav 0 kladder af 2 kilder. Den ene fejlede med "4 free models tried, last liquid/lfm-3-1.7b:free: gave an empty answer" — samme tomme svar som 23/12. En model, der svarer tomt, lå kun i 10 minutters cooldown og kom tilbage i næste kald. `SGAP_OpenRouter::chat()` lægger nu en model med tomt svar i **1 times** cooldown (`EMPTY_COOLDOWN_SECONDS`); andre fejl er stadig 10 minutter og "not supported" et døgn. En time lånes ikke af `pick()` (kun cooldowns på højst 10 minutter lånes), så 7.123.3's mindst-to-forsøg er uændret.
- **Test:** 2 nye checks i `plugins/tests/openrouter.php` (tomt svar = 1 time, anden fejl = 10 min; en times-cooldown lånes ikke); det første fejler uden rettelsen. `smoke.php`: 2001 PASS, 0 FAIL. **Ikke verificeret live**, før 7.123.4 er installeret (sitet kører 7.123.0 pr. 25/12 05:39; GitHub-release står på 7.123.0).

## 7.123.3 — 2026-12-24

- **Rettet (OpenRouter-rotation, live-fund):** sidste generering på steamgears.eu (23/12 22:51) gav 7 kladder, men Plague Doctor-artiklen fik kun **ét** forsøg ("1 free model tried ... gave an empty answer"), selv om kataloget har 15 gratis modeller og kun én stod i cooldown ved måling 24/12 05:39. Årsag: i en kørsel med flere kald lægger hvert mislykket forsøg modellen i 10 minutters cooldown, så de sidste kald fik næsten ingen modeller. `SGAP_OpenRouter::pick()` giver nu et kald, der har mindst én klar model, mindst `MIN_TRIES` (2) forsøg ved at låne den model, hvis cooldown udløber først. Dagslange cooldowns ("not supported") lånes aldrig, og når alle modeller står i cooldown, sendes stadig intet kald.
- **Rettet (apply-preset):** `steamgears-autopilot/apply-preset` blev registreret på `init` i stedet for `wp_abilities_api_init` og uden kategori, så WordPress 7.1 skrev en notice pr. forespørgsel til `debug.log` (integrationsjobbet: `plugin wrote to debug.log`), og evnen blev slet ikke registreret. Den hænger nu på `wp_abilities_api_init` med kategori, `output_schema` og MCP-meta som de andre evner (hvem der må kalde den er uændret: `manage_options`). Antallet af evner i `tests/admin-tools.php` er derfor 46 i stedet for 45.
- **Rettet (abilities uden input):** siden 7.123.2 har alle evner et objekt-skema, så et kald helt uden input (`null`) fejlede på WordPress 7.1 og nyere med `input is not of type object` (`status`, `check-keys`, `update` i integrationsjobbet *WordPress 7.1/latest + MySQL*). Skemaer uden felter får nu `default: []`, som WordPress bruger ved manglende input; kald med `{}` er uændrede.
- **Rettet (afinstallation):** `uninstall.php` droppede ikke `sgap_affiliate_clicks` (tabellen kom med 7.123.0). Det fik jobbet *WordPress + MySQL* til at fejle med `uninstall drops tables (got '1', want '0')` på main (Plugin CI, 6010a40). Tabellen er tilføjet, og `smoke.php` tjekker nu, at hver `CREATE TABLE {$wpdb->prefix}sgap_…` i pluginet står i `uninstall.php` (fejler uden rettelsen).
- **Test:** 3 nye checks i `plugins/tests/openrouter.php` (lån, ingen lån af dagslange, fuld MAX_TRIES uden cooldown); det første fejler uden rettelsen. `smoke.php`: 0 FAIL. **Ikke verificeret live**, før Henning installerer 7.123.3; årsagen (burst-cooldown) er udledt af koden og målingen, ikke set i en live kørsel.

## 7.123.2 — 2026-12-23

- **Rettet (Abilities-inputskema):** 13 evner uden input-parametre (`get-blog-home-meta`, `list-plugins`, `list-themes`, `flush-rewrites`, `flush-caches`, `indexnow-status`, `mcp-status`, `mcp-refresh` i `mcp-tools.php`, samt `status`, `publish`, `check-keys`, `update`, `check-publer` i `abilities.php`) registreredes uden `input_schema`, fordi `register()` kun satte skemaet, når `$properties` var udfyldt. Novamira REST-laget afviser så et kald **med** input med »definerer ikke et inputschema« — målt 23/12 2026 på brygguiden.dk og haarhylden.dk: `flush-caches`/`list-plugins` fejlede med `--input`, men virkede uden. Begge `register()`-metoder sætter nu altid `input_schema` (tomt objekt-skema validerer `{}` og afviser ekstra nøgler), så alle 13 evner kan kaldes ens med og uden input.
- **Test:** `php -l` på begge filer grøn; rækkevidden fundet med statisk skanning af definitionslisten (8 + 5 evner).

## 7.123.1 — 2026-12-18

- **Rettet (OpenRouter-rotation):** JSON-kald (`response_format`) gik til tool-call-only gratis-modeller, når kataloget lå i cache uden capabilities (`sgap_openrouter_free_caps` tabt eller cachet før 7.120.5). `SGAP_OpenRouter::suited()` henter nu kataloget forfra én gang, når et kald kræver `response_format`/`tools`, og capabilities mangler. Mislykkes hentningen, huskes »ukendt« i 1 time, så der ikke hentes ved hvert kald. Målt 17.–18/12 2026 på steamgears.eu og photonsleep.com: `response_format is not supported by the toolcall model` (`scaledown/toolcall:free`), som gav tabte kladder og »held because no editor answered«.
- **Ændret:** En model, der svarer »not supported«, holdes ude af rotationen i 24 timer i stedet for 10 minutter. Andre fejl (429/5xx/timeout) har stadig 10 minutters cooldown.
- **Test:** 3 nye checks i `plugins/tests/openrouter.php` (selvhelende katalog, ingen ekstra hentning med cachede capabilities, 24 t cooldown ved »not supported«). Fixturen `p40_reset` cacher nu capabilities sammen med kataloget, som rigtig kode gør. `smoke.php`: 1993 PASS / 0 FAIL.

## 7.123.0 — 2026-12-17

- **Tilføjet (Passive Multi-Site Core Fase 0–5 fra Drive):** Integreret hele Passive Core-pakken uden navnekollision med eksisterende moduler via `includes/loader-7121.php`:
  - `includes/site-presets.php` (`SGAP_Site_Presets`): Domæne-profiler for alle passive sites (`brygguiden_dk`, `photonsleep_com`, `warpstorm_online`, `steamgears_eu`, `dk_niche_passive`), EUR/sprog- og redaktionsforfatter-vagt samt `steamgears-autopilot/apply-preset` ability.
  - `includes/openrouter-failover.php` (`SGAP_OpenRouter_Failover`): 3-trins OpenRouter `:free` failover-kæde med `banned_words`-injektion og auto-rewrite (`/sgap/v1/ai/failover-status`).
  - `includes/affiliate-telemetry.php` (`SGAP_Affiliate_Telemetry`): Affiliate Pre-Flight (`hold_unmonetized` på `AFFILIATE_URL_`-pladsholdere) og 1st-party UTM -> `/go/`-klik-telemetri i `/sgap/v1/snapshot`.
  - `includes/fresh-pin-card.php` (`SGAP_Fresh_Pin_Card`): 2:3 (`1000x1500`) og 1:1 (`1080x1080`) GD Fresh Pin-billedmotor med 4 roterende layouts og 6-ords GEO-hook.
  - `includes/channel-circuit-breaker.php` (`SGAP_Channel_Circuit_Breaker`): OAuth Circuit Breaker (`paused_auth` / `needs_scope`), Publer RSS-fallback og 7-dages token-udløbsvarsel (`/sgap/v1/channel-health/breakers`).
  - `includes/priority-scheduler.php` (`SGAP_Priority_Scheduler`): Atomar cron-mutex og 2-sporet kø (Prioritet 1 Launch Boost foran Prioritet 2 Evergreen).
- **Tilføjet (Command Center Autopilot v3.1 HMAC Bridge):** Nyt `includes/cc-bridge-ingest.php` (`SGAP_CC_Bridge_Ingest`) med `POST /wp-json/cc-bridge/v1/ingest` signeret med `X-CC-Signature: sha256=<hex>` (`CC_BRIDGE_SECRET` / `sgap_cc_bridge_secret` / parret CC-link-nøgle), idempotent slug-opdatering låst til `draft` samt valideret `@graph` JSON-LD i `_cc_json_ld` med historik i `_cc_json_ld_history`. Hertil medfølger `wp-mu-plugin/cc-media-and-schema-optimizer.php` (v3.1) i repoet.
- **Test:** Nye kontraktchecks i `plugins/tests/cc-bridge-contract.php` dækker Passive Core-indlæsning og HMAC-signeret `/cc-bridge/v1/ingest` (afvisning uden/forkert signatur, idempotent draft-opdatering og `_cc_json_ld_history`-arkivering).

## 7.122.0 — 2026-12-17

- **Tilføjet (`NIC-04`):** Ny REST-rute `POST /wp-json/sgap/v1/niche/draft` i `SGAP_Niche_Deploy` til kryds-kørsel-idempotent kladdeoprettelse for både Niche Scanner og WP Auto-Deployer i Command Center. Samme `X-Op-Id` returnerer altid det samme `post_id` — både fra `SGAP_Operations`-ringbufferen og via `_sgap_op_id` i `wp_postmeta` (så idempotens bevares efter genstart og ringbuffer-udløb). Ruten er hårdt låst til `post_status = 'draft'` (auto-publicerer aldrig), opretter/genbruger kategorier, sætter `featured_media` samt Rank Math SEO-meta (`rank_math_title`, `rank_math_description`, `rank_math_focus_keyword`) uden WooCommerce-afhængighed.
- **Tilføjet (`SEO-07`):** `SGAP_Site::consent_status()` og `/wp-json/sgap/v1/snapshot` (`status.consent`) rapporterer aktiv CMP/cookie-samtykkeløsning (`complianz`, `cookieyes`, `cookiebot` eller `none`), publiceret privatlivspolitik-side, HTTPS og `adsense_ready`, så Command Center kan tjekke AdSense- og CMP-parathed direkte uden ekstra plugin.
- **Rettet:** `SGAP_Updater::gitlab_token()` kalder nu `SGAP_Settings::get('gitlab_token', '')` med nøgleargument (med bagudkompatibelt fallback til `sgap_gitlab_token`/`sgap_settings`), så dashboard-render (`SGAP_Updater::update_available()`) kører fejlfrit uden `ArgumentCountError`.
- **Test:** 6 nye checks i `plugins/tests/cc-bridge-contract.php` dækker `/niche/draft`-validering, kladdelås, kategori- og Rank Math-meta, replay fra `SGAP_Operations`, postmeta-replay efter tømt ringbuffer samt `consent_status()` med og uden Complianz/privatlivspolitik.

## 7.121.1 — 2026-12-17

- **Tilføjet:** `SGAP_Updater` understøtter nu udgivelser og SHA-256-verificerede pakker fra **GitLab Releases & GitLab Generic Package Registry** (`gitlab.com/humle93/steamgears-site/-/releases`) ved siden af GitHub Releases. Når `SGAP_GITLAB_TOKEN` (eller `sgap_settings['gitlab_token']`) er sat, sammenlignes GitHub og GitLab, og den nyeste gyldige udgivelse med både `.zip` og `.zip.sha256` vælges (eller GitLab tager over, hvis GitHub er bagefter eller utilgængelig).
- **Værktøj:** Nyt `tools/gitlab_release.py` publicerer den deterministiske zip + `.sha256` fra `tools/release.py` direkte til GitLab Generic Package Registry og opretter den tilhørende GitLab Release.
- **Test:** 6 nye checks i `plugins/tests/updater_release.php` dækker GitLab-release-parsing, afvisning ved manglende `.sha256`, valg af nyere GitLab-version frem for ældre GitHub-release samt `PRIVATE-TOKEN`-header på checksum-hentning.

## 7.121.0 — 2026-12-17

- **Rettet:** `SGAP_CC::status()` (og `/sgap/v1/snapshot` under `status.command_center`) returnerer nu Unix-tidsstemplet `ts` for sidste kald fra Command Center (`null` før første kald). Før gemte `SGAP_CC::note_call()` `ts` i `sgap_cc_seen`, men udelod feltet i svaret, så Command Centers `sgap_sync()` kasserede `command_center`-blokken og viste forbindelsen som *ukendt*.
- **Dokumentation:** Pluginnets `README.md` er ajourført, så AI-udbydervalget (OpenRouter gratis-rotation eller MWAPI) og den aktive Command Center-bro beskrives konsistent.
- **Test:** Nye smoke-checks i `plugins/tests/cc-login.php` bekræfter `ts === null` før første kald og `ts` som heltals-tidsstempel i både `SGAP_CC::status()` og `SGAP_REST::snapshot()`.

## 7.120.9 — 2026-12-16

- **Tilføjet:** Selvtjekket melder, når pluginnets offentlige REST-ruter (`/sgap/v1/tick`, `/sgap/v1/pair`, `/sgap/v1/openapi`, `/sgap/v1/forum/topics` — alle med `__return_true`) afvises for kaldere uden login, og navngiver det filter på `rest_authentication_errors`, der afviser (klasse::metode, fil og linje). Målt 16/12 på steamgears.eu: `cron-tick` på GitHub har fejlet siden 13/12 med HTTP 401 `sgap_rest_unauthorized`; årsagen er `SGAP_Hotfix_7120::quiet_anonymous_mcp_probes` i `wp-content/novamira-sandbox/sgap-hotfix-7120.php` (skrevet 13/12 17:19 UTC), som afviser alle anonyme `/wp-json/sgap/`-kald — også link-koden til Command Center.
- **Uændret:** Tjekket kun læser: ingen HTTP-kald, intet ændres eller slås fra. Kaldes kun i det daglige selvtjek.
- **Test:** 15 nye checks i `plugins/tests/public-routes.php` (modulet findes ikke på 7.120.8). Ikke målt live, før Henning installerer 7.120.9.

## 7.120.8 — 2026-12-16

- **Rettet:** Pinterest-analysens pinliste starter forfra, når Pinterest ikke længere kender den gemte side-markør (HTTP 404 "Bookmark not found"). Før blev den døde markør sendt igen hver kørsel, så analysen fejlede for altid. Målt 16/12 10:05 på steamgears.eu (7.119.5): selvtjekket meldte "Pinterest answered HTTP 404 for /pins: Bookmark not found".
- **Uændret:** En 404 uden gemt markør er stadig en fejl og prøves ikke igen; genstarten sker højst én gang pr. kørsel.
- **Test:** 4 nye checks i `plugins/tests/pinterest.php` (2 fejler på 7.120.7). Ikke målt mod det rigtige Pinterest.

## 7.120.7 — 2026-12-16

- **Rettet:** `utm_campaign` følger sitet. Uden egen kampagne får et site `<første del af domænet>_evergreen` (fx `brygguiden_evergreen`); steamgears.eu beholder `steamgears_premium_evergreen`. Den gemte standardværdi `steamgears_premium_evergreen` tæller som "ikke sat" på andre sites. Målt 16/12 på brygguiden.dk: alle køede links bar Steamgears' kampagnenavn, så GA4 blandede sitene sammen.
- **Uændret:** Ejerens egen kampagne og et opslags egen kampagne vinder stadig. Allerede køede opslag beholder deres link.
- **Uændret:** En IP-adresse eller vært uden punktum (fx `localhost`, CI) beholder `steamgears_premium_evergreen`.
- **Test:** 10 nye checks i `plugins/tests/utm-site.php` (fejler på 7.120.6). Ikke målt live.

## 7.120.6 — 2026-12-16

- **Rettet:** Fejl fra den gratis OpenRouter-rotation siger nu, hvor mange modeller der blev prøvet, hvilken der fejlede sidst, og — når OpenRouter svarer "Provider returned error" — hvilken udbyder og hvad den selv svarede (højst 160 tegn, uden tags). Målt 15/12 23:39 på brygguiden.dk: 0 af 2 artikler, begge kun med "OpenRouter: Provider returned error".
- **Uændret:** Fejlkode, HTTP-status og den oprindelige tekst bevares, så kredit- og nøglestoppet genkender dem som før.
- **Test:** 6 nye checks i `plugins/tests/openrouter.php` (fejler på 7.120.5). Ikke målt mod det rigtige OpenRouter.

## 7.120.5 — 2026-12-15

- **Rettet:** Den gratis OpenRouter-rotation sender kun JSON-kald (`response_format`) og værktøjskald til modeller, hvis katalog siger, at de understøtter det. Målt 15/12 på steamgears.eu: 2 af 4 artikler fejlede med "response_format is not supported by the toolcall model" og et tomt svar fra en ræsonnerende model.
- **Uændret:** Modeller uden oplysninger og `openrouter/free` bruges stadig; passer ingen, bruges hele listen som før. Et katalog gemt før 7.120.5 bruges ufiltreret, til det fornyes (højst 12 timer).
- **Test:** 7 nye checks i `plugins/tests/openrouter.php` (fejler på 7.120.2). Ikke målt mod det rigtige OpenRouter.
- **Rettet i repoet:** Konfliktmarkører fra Termux-synk 14/12 er fjernet (PR #103), og smoke afviser nu konfliktmarkører i pluginmappen.

## 7.120.4 — 2026-12-13

- **Ikke udgivet:** Lokal kandidat fra Termux (eksplicit offentlig YouTube-synlighed). Den kom kun på `main` som konfliktmarkører i `ec582b2` og er droppet til fordel for 7.120.2's private uploads (PR #103).

## 7.120.2 — 2026-12-14

- **Sikkerhed:** Nye YouTube-videoer uploades kun privat, også med en tidligere gemt offentlig standard. Offentlig/ulistet synlighed og planlagt udgivelse kræver manuel godkendelse i YouTube Studio. MCP og direkte API-kald afviser disse statusændringer.
- **Test:** Offline-regressioner for gamle indstillinger, direkte omgåelsesforsøg og afvisning før netværkskald. Produktionsupload er ikke udført.

## 7.120.1 — 2026-12-13

- **Tilføjet:** Socialsteam samler Pinterest OAuth, miljøvalg, boardvalg og test-Pin på en separat administrationsside.
- **Tilføjet:** YouTube Data API v3 med OAuth, kanalstatus, videoupload, metadata, thumbnails og playlister via fem MCP-værktøjer.
- **Ændret:** Graphite & Emerald følger systemets lyse eller mørke tema i administrationen.

## 7.119.4 — 2026-12-12

- **Rettet:** Pinterest-kortet synkroniserer det gemte board med hovedformularen under Settings. Et efterfølgende klik på **Save settings** bevarer det nye board og gendanner ikke et board, der er ryddet ved miljøskift eller frakobling.

## 7.119.3 — 2026-12-12

- **Tilføjet:** Pinterest Connect OAuth 2.0 med per-administrator state, dynamisk redirect URI og Sandbox/Production-valg under Settings → Keys.
- **Tilføjet:** Boardvælger med pagination og fem minutters cache, manuel test-pin og Disconnect. Tokenfornyelse gemmer roterede credentials; en almindelig HTTP 401 ved oprettelse af pins udløser ét refresh-forsøg og retry, ikke ved scope-fejl.
- **Rettet:** Miljøskift rydder gamle 401/scope-verdicts, cache og valgt board.
- **Målt:** Plugin CI på OAuth-ændringerne før versionsløft: PHP 8.0–8.5 lint/smoke, tre WordPress/MySQL-jobs og pakkevalidering bestået. Live OAuth og Sandbox API-verifikation udestår. En afbrudt tokenoperation kan kræve manuel fjernelse af en stale refresh-lås.

## 7.119.2 — 2026-12-12

- **Tilføjet:** Alle nøglekort under **Settings → Keys** har nu en **Forbind**-knap. Den åbner tjenestens nøgle- eller kontoopsætning i en ny fane. Facebook åbner Graph API Explorer, Mastodon bruger den gemte instans eller serveroversigten, og MCP åbner pluginnets egen adgangsfane.

## 7.119.1 — 2026-12-11

**Rettet: fjernet ugyldigt `--no-color`-argument fra `git push` i P27 Git-evnen (`SGAP_Git`).**

- **Runtime-rettelse i `SGAP_Git::command()` (`includes/git.php`):** `action: "push"` byggede `['push', '--no-color', $remote, $branch]`, men Git-klientens `push`-subkommando understøtter ikke `--no-color` og afviser kaldet med `exit_code: 129` (`error: unknown option 'no-color'`). Argumentlisten er nu `['push', $remote, $branch]`, mens `branch`, `log`, `diff` og `show` bevarer deres gyldige `--no-color`-flag.
- **Regressionstests (`plugins/tests/smoke.php`):** Tilføjet 3 nye checks for `SGAP_Git::command(['action' => 'push', ...])` (eksakt argumentarray, fravær af `--no-color` og standard-`remote` `origin`).
- **Målt lokalt:** `smoke.php` `1 898 PASS, 0 FAIL`, samt verifikation af alle 7 `SGAP_Git`-handlinger mod rigtig `git`-binær og lokalt bare-remote (`exit_code: 0` på `status`, `branch`, `log`, `diff`, `show`, `commit` og `push`).

## 7.119.0 — 2026-12-10

**Tilføjet, ændret og rettet: admin-oprydning til Status + Settings, skjult System-side, stille mørkt messing-tema og fjernelse af butiksrester fra visninger og prompter (P46).**

- **Settings-værn og faneoprydning:** `SGAP_Settings::only_posted()` på `allowed_options` gemmer kun de felter der faktisk blev indsendt (så skjulte registrerede nøgler som `cirla_enabled` ikke nulstilles), `SGAP_Setup::TABS` starter nu med `basics`, `keys`, `schedule`, flytter genudgivelsestærskler (`winner_min_clicks`, `loser_min_clicks`, `repost_max`) til `evergreen` og fjerner `Economics`/ROI-felterne fra formularen.
- **Menu, Status og System:** `SGAP_Menu::arrange()` viser kun *Status* og *Settings* (samt *Setup* mens opsætningen mangler), skjuler øvrige undersider med `.sgap-menu-hidden` i `assets/menu.css` (uden at fjerne dem fra `$submenu`) og sletter `assets/menu.js`. Ny kompakt `SGAP_Admin::dashboard()` (*Status*) viser statuspiller, opmærksomhedsliste (`checked: ...` når alt er grønt) og 30-dages klik/publiceringer; det tidligere overblik er flyttet til den skjulte `sgap-system`, og `page=sgap-etsy` viderestiller nu til *Status*.
- **Butiksrester fjernet fra UI og prompter:** Ordre-, omsætnings-, ROI/ROAS- og WooCommerce-referencer er fjernet fra `SGAP_Admin::reports()`, `campaigns()`, `SGAP_Coach` (`channel_best`/`angle_best` på klik uden `*_zero`-ordreregler og uden ordretal i briefen), `SGAP_Auto::weekly_report()`, `SGAP_Diagnostics` (`clicks`-forbehold i stedet for `roi`), `SGAP_Chat`, `SGAP_Settings::HELP`, `includes/keys.php`, `includes/scheduler.php` og `includes/deploy-requests.php`, mens alle REST-/ability-nøgler bevares af hensyn til bagudkompatibilitet.
- **Stille mørkt messing-tema:** Ny `assets/status.css` (`141` linjer, under 150 linjer, mørk messing med `prefers-color-scheme: light`, `forced-colors: active` og `prefers-reduced-motion: reduce`) enqueues selektivt på *Status* og *Settings* (`SGAP_Assets::STATUS_STYLE`).
- **Målt lokalt:** `smoke.php` `1 895 PASS, 0 FAIL`, `updater_cache.php` `10/10 PASS`, `tools/wp_deploy_requests_e2e.py` `22/22 PASS`, `tools/wp_cc_keys_e2e.py` `17/17 PASS`, `tools/wp_openrouter_e2e.py` `26/26 PASS` og `tools/wp_blog_home_meta_e2e.py` `17/17 PASS` på WordPress `7.2` (PHP `8.3.6`). Ikke målt: installation og visning på det levende site (`0,10 d` af P46 udestår).

## 7.118.3 — 2026-12-10

**Tilføjet og udvidet: P47 tværgående Command Center REST-bro (`/operations`, `/niche`, `/unpair`, `manage-plugin` slug-alias og `snapshot` `site_url`/`request_id`).**

- Ny `SGAP_Operations` (`includes/operations.php`): persistent idempotenslog i `sgap_cc_operations` (`autoload = false`, maks. 100 poster i ringbuffer, 7 dages TTL), validering af `op_id` (`/^[A-Za-z0-9._:-]{1,96}$/`), `header_op_id()` og `GET /wp-json/sgap/v1/operations/{op_id}` (adgang for `manage_options` eller `edit_posts`).
- Ny `SGAP_Niche_Deploy` (`includes/niche-deploy.php`): WooCommerce-fri, draft-first niche-udrulning på `POST /wp-json/sgap/v1/niche`, `POST /wp-json/sgap/v1/niche/rollback` og `GET /wp-json/sgap/v1/niche/runs` med dry-run (`apply: false`), snapshot + rollback i `sgap_niche_runs` (maks. 10 kørsler, `autoload = false`), sanerede designtokens i `sgap_niche_design` (`autoload = false`), idempotente `category`-termer, tillidssider strengt som `draft` (dansk/engelsk efter `get_locale()` eller eksplicit `pages`), `X-Op-Id`-replay og sikker rollback der kun sletter nyoprettede termer og sider der stadig er `draft`.
- Udvidet `SGAP_CC_Pair` (`includes/cc-pair.php`): `POST /wp-json/sgap/v1/unpair` med HTTPS-krav (`403` over ren HTTP), `SGAP_CC_Pair::unpair()` der kun tilbagekalder application passwords med navnet `Command Center`, rydder `command_center_url`, `sgap_cc_sso_secret`, `sgap_cc_link` og ventende kode, samt fyrer `sgap_cc_unpaired`.
- Udvidet `SGAP_AdminTools::manage_plugin()` (`includes/admin-tools.php`): valgfrit `slug`- og `op_id`-alias i `manage-plugin`-skemaet (`required = []`), validering af gyldige handlinger (`sgap_invalid_plugin_action`), `SGAP_Operations`-replay, idempotent aktivering når pluginnet allerede er installeret og `activate=true` (mens `activate=false` bevarer `WP_Error('sgap_installed')`), samt `ok` og `status` ved frisk installation.
- Udvidet `SGAP_REST::snapshot()` (`includes/core.php`): topniveau-felterne `site_url` og saneret `request_id` fra `X-Request-Id` uden at ændre eksisterende felter.
- Målt lokalt: `+30` smoke-checks i `plugins/tests/cc-bridge-contract.php` (`plugins/tests/smoke.php` `1 884 PASS, 0 FAIL`), PHP-syntakstjek (`php -l`), `tools/patch_notes.py --check`, `tools/fejlscan.py`, `tools/release.py --build-zip` og P47-integrationstjek tilføjet i `plugins/tests/integration.php`. Ikke målt lokalt: live-installation på WordPress-sites.

## 7.118.2 — 2026-12-10

**Rettet: `SGAP_MCP_Tools` forside-Rank Math-bro på friske WordPress-installationer + planer for admin-oprydning og Phase 3.**

- Normalisering af `show_on_front` til `'posts'` i `SGAP_MCP_Tools::site_info()` og `blog_home_settings()` på friske WordPress-installationer, hvor *Settings → Reading* endnu ikke er gemt eksplicit (eller returnerer tom/unset).
- Fallback til `''` i `SGAP_MCP_Tools::blog_home_settings()` og `update_blog_home_meta()` når `rank-math-options-titles` endnu ikke eksisterer (`false`) eller mangler `homepage_title`/`homepage_description` (inkl. `null`), så Command Centers 1-klik titel/meta på forsiden kan læse, skrive (via `array_replace($settings ?: [], $changes)`) og fortryde tilbage til `''` på friske sites — mens ugyldige ikke-array skalarer og ikke-streng/ikke-null værdier fortsat afvises med `sgap_blog_home_missing` (`409`).
- Designplan [`docs/superpowers/plans/2026-12-10-admin-oprydning-plan.md`](../../docs/superpowers/plans/2026-12-10-admin-oprydning-plan.md) og Phase 3-plan (`.planning/phases/03-plugin-live-og-cc-bro/CONTEXT.md` + `03-01-PLAN.md`) klargjort uden at ændre admin-UI i denne version (eksisterende `P46` Fase A–C fra `b417e57` er bevaret urørt, og `tools/wp_cc_keys_e2e.py` opdateret til `page=sgap-system`).
- Målt lokalt: `+10` smoke-checks i `plugins/tests/smoke.php` (`1 854 PASS, 0 FAIL`), `tools/wp_blog_home_meta_e2e.py --fresh` (`17/17 PASS` på WordPress `7.2` inkl. `/wp-abilities/v1/.../run` over HTTP), `tools/wp_cc_keys_e2e.py --fresh` (`17/17 PASS`) og `tools/wp_openrouter_e2e.py --fresh` (`26/26 PASS`). Ikke målt: live-installation på `steamgears.eu` eller friske søstersites med `7.118.2`.

## 7.118.1 — 2026-12-10

**Tilføjet og rettet: inline `Last test ✓ / ✗`-statuspille på OpenRouter-kortet under *Settings → Keys* og skjul af falsk `Last test ✗` på tomme nøglekort (P45).**

- Tilføjet inline `Last test ✓ / ✗`-statuspille (`sgap-key-test`) på OpenRouter-kortet under *Settings → Keys* (`SGAP_Keys::PROVIDERS['openrouter']['test'] = 'openrouter'`), svarende til MWAPI og Publer.
- `SGAP_KeyCheck::run()` gemmer nu `'openrouter'` sammen med `'mwapi'`, `'ai'` og `'publer'`, og genbruger det aktive AI-tjek når `ai_text_provider` er `openrouter_free` (`SGAP_AI::provider() === 'openrouter'`), så `GET /api/v1/key` aldrig kaldes to gange i samme nøgletest; `SGAP_KeyCheck::notices()` melder ligeledes `'openrouter'` når `mwapi` er valgt.
- `SGAP_Keys::card()` ignorerer `ok === null` (`No ... key saved` samt RSS-/Direct-tilstand), så ukonfigurerede kort aldrig viser en falsk rød `Last test ✗`-pille.
- Målt lokalt: `7` nye smoke-checks i `plugins/tests/openrouter.php` og `plugins/tests/keys.php` (`smoke.php` `1 828 PASS, 0 FAIL`), `tools/wp_openrouter_e2e.py --fresh` (`26/26 PASS` på WordPress `7.2`) og `tools/wp_cc_keys_e2e.py --fresh` (`17/17 PASS`). Ikke målt: installation og visning på et levende site med `7.118.1`.

## 7.118.0 — 2026-12-10

**Rettet: AI-nøgletesten tester den udbyder, AI'en faktisk bruger (P45).**

- Målt live 10/12 2026 på steamgears.eu (7.115.0, kun læsning): udbyderen er OpenRouter (`openrouter/free`), men `key_test.ai` sagde »MWAPI refused the key (HTTP 401)«. `SGAP_KeyCheck::check_ai()` spurgte altid MWAPI, så dashboardet, admin-beskeden og status-evnen pegede på den forkerte nøgle.
- Ny `SGAP_OpenRouter::check()`: `GET https://openrouter.ai/api/v1/key` med nøglen, ingen redirects, bruger ingen tokens. 401/403 siger »OpenRouter refused the key« og peger på openrouter.ai/keys; en værtsfejl siger »Could not check«, ikke afvist nøgle. Med MWAPI valgt under *Settings → AI* testes MWAPI som før.
- At gemme OpenRouter-nøglen eller udbydervalget starter nu også en ny nøgletest (`SGAP_KeyCheck::WATCH`).
- 6 nye checks i `plugins/tests/openrouter.php` (5 fejler på 7.117.0). Hele `smoke.php`: 1821 PASS, 0 FAIL. Ikke målt: installation og nøgletesten på et site med 7.118.0.

## 7.117.0 — 2026-12-10

**Tilføjet: Threads, X / Twitter og LinkedIn som direkte kanaler, lokalt GD social-kort fallback, 4-domæne presets, ægte nøgletest på alle 11 kanaler og automatisk IndexNow-ping ved publicering (P44).**

- **Tre nye direkte publiceringsmoduler:** `SGAP_Threads` (`graph.threads.net/v1.0`), `SGAP_Twitter` (`api.x.com/2` med 25 tegns link-reserve inden for 280 tegn) og `SGAP_LinkedIn` (`api.linkedin.com/v2` `ugcPosts` med `X-Restli-Protocol-Version: 2.0.0` og automatisk `urn:li:person:`-præfiks), alle tilsluttet `SGAP_Direct`, `SGAP_Channel_Health`, `SGAP_Keys` (inkl. trin-for-trin guides) og `SGAP_Setup`.
- **Ægte `verify()` og direkte kanal-opsætning uden chat:** Tilføjet `$transport`-testseam og `verify()` på Bluesky, Mastodon, Telegram, Instagram, Facebook, Reddit, Threads, X / Twitter og LinkedIn; `SGAP_Channel_Setup::test()` kører nu rigtig provider-verificering på alle 11 kanaler. Når nøgler består testen i *Channels*, slås `<channel>_direct = yes` til og kanalen tilføjes til `sgap_channels`. Ny knap *Klargør alle anbefalede kanaler for dette site* (`admin_post_sgap_channel_preset`) samt direkte åbn-knapper for alle 11 kanaler.
- **Instagram Direct Insights-mapping:** `SGAP_Instagram::publish()` gemmer nu `media_id => queue_id` i `sgap_instagram_direct_map` (`DIRECT_MAP`), så `scan()` genfinder kø-ID'et selv når caption ikke bærer `r=<id>`.
- **Lokale sociale billedkort og domæne-presets:** Ny `SGAP_Social_Card` genererer deterministiske JPEG-kort (`1080×1350` til IG, `1000×1500` til Pinterest) med særskilte farvepaletter for `steamgears.eu`, `brygguiden.dk`, `warpstorm.online` og `photonsleep.com` når `social_card_fallback` er slået til (eller bruger `default_social_image`). Ny `SGAP_Site::PRESETS`, `preset()` og `apply_preset()` samt `auto_indexnow`-ping i `SGAP_Auto::on_publish()`.
- **Oprydning og PHP 8.2/8.3-advarsler:** Fjernet dødt `pinterest_token_source`, rettet array/object-advarsler i `SGAP_Queue::from_draft()` og `SGAP_REST::snapshot()` (0 PHP warnings i hele `smoke.php`), samt tilføjet `plugins/tests/channel-setup-all.php` (bevarer P43 nøgleguides på alle 15 kort).

## 7.116.0 — 2026-12-10

**Tilføjet: trin-for-trin-guide på hvert nøglekort (P43). Rettet: Facebook-, Instagram- og Pinterest-kortene beskriver direkte udgivelse.**

- Ejeren 9/12: »vi fokuserer 100 % på automatik … lav guides til nøglerne i pluginnet«. Hvert af de 12 kort under *Settings → Keys* har nu en sammenklappelig *Step-by-step guide (N steps)*: hvor nøglen hentes, hvilke rettigheder den skal have, og hvor hver del indsættes. Teksten står i `SGAP_Keys::GUIDES`, hentes med `SGAP_Keys::guide($id)`, escapes ved visning og udstilles også i `documentation()` (`steps`), så skærm og `docs/library/noegle-guides-automatik-2026-12-10.md` følger samme kilde.
- Guiderne vælger de tokens der fornyer sig selv: Facebook-sidetoken fra et forlænget brugertoken (udløber ikke), Instagram Login (`graph.instagram.com`, fornyes ved hver kørsel) og egen Pinterest-app med refresh token og `boards:read`/`boards:write`/`pins:read`/`pins:write`.
- Rettet: kortene for Facebook, Instagram og Pinterest sagde stadig at Publer står for udgivelsen (»Publishing stays with Publer«, »publishes nothing«). Det har ikke passet siden 7.84.0 (P11); de siger nu at kanalen poster direkte, når `*_direct` er slået til. Titlerne er »Instagram« og »Pinterest« i stedet for »… insights/analytics«, og Facebook-kortet linker også til Graph API Explorer og Access Token Debugger.
- Felthenvisningerne i hints og guides peger på fanen *Publishing* og bruger feltnavnene på skærmen (fx »Pinterest App ID«, »Instagram account ID«).
- 11 nye smoke-checks i `plugins/tests/keys.php` (fejler på 7.115.1); én eksisterende check peger på den nye Pinterest-tekst. Hele `smoke.php`: 1772 PASS, 0 FAIL. Ikke målt: siden vist på et site med 7.116.0.

## 7.115.1 — 2026-12-09

**Rettet: nye indlæg stopper ved afvist AI-nøgle eller manglende kredit (P42).**

- Fundet ved gennemgang efter live-status 9/12 (kun læsning): brygguiden.dk afviser stadig MWAPI-nøglen (HTTP 401). P31/P38 stopper den daglige kørsel og dashboardets knap, men *nye indlæg* (`SGAP_Auto::promote_new()`, kører 5 min. efter en udgivelse) sendte stadig ét kald pr. indlæg, op til 5, der alle blev afvist.
- Nu stopper den ved første afvisning med samme besked som den daglige kørsel (ny nøgle eller mere kredit). Indlæggene, der ikke blev nået, bliver på listen, og et nyt forsøg planlægges om 6 timer. Andre fejl (fx 500) prøver stadig det næste indlæg.
- 6 nye smoke-checks i `plugins/tests/promote-stop.php`; 4 fejler på 7.115.0. Hele `smoke.php`: 1759 PASS, 0 FAIL. Ikke målt: installation og en kørsel på et site.
- Codex P2 på #82 (rettet): under Action Scheduler melder `as_next_scheduled_action()` den kørende handling som `true`, så nyt forsøg blev aldrig planlagt. Kun en kørsel senere end nu tæller nu som eksisterende forsøg. 2 nye checks (det ene fejler uden rettelsen); `smoke.php` 1761 PASS, 0 FAIL.

## 7.115.0 — 2026-12-09

**Tilføjet: knappen *Command Center keys* direkte til Command Centers nøgler (P41).**

- Ejeren: "Tilføj link i Steamgears pluginnet der linker direkte til command center nøgle input".
- Ved siden af *Log ind i Command Center* på dashboardet: samme engangsbillet, men `to=forbindelser`, så Command Center 7.98+ åbner *Moduler → Forbindelser*. Et ældre Command Center ignorerer `to` og åbner Cockpit.
- Kun det faste mål sendes videre; en ændret `to` i formularen ignoreres. Uden login-link (Command Center har ikke forbundet knappen) er det et almindeligt link til *Command Center URL* + `/?tab=moduler#forbindelser`.
- 6 nye smoke-checks i `plugins/tests/cc-login.php`, som fejler på 7.114.0. Hele `smoke.php`: 1753 PASS, 0 FAIL. Ikke målt: et klik på et site med 7.115.0.

## 7.114.0 — 2026-12-09

**Tilføjet: gratis AI-rotation via OpenRouter (P40).**

- Målt live 8/12 2026 på steamgears.eu: seneste generering gav 0 af 3 kladder, alle `MWAPI: HTTP 401`. Ejeren valgte OpenRouters gratis modeller i rotation i stedet for MWAPI (9/12).
- Ny `SGAP_OpenRouter` (`includes/openrouter-free.php`): nøglen `openrouter_api_key` på sit eget kort under *Settings → Keys*. Listen over gratis modeller (id med `:free`, pris 0/0) gemmes 12 timer, med `openrouter/free` sidst. Kan listen ikke læses, bruges den sidste liste eller kun `openrouter/free`.
- Rotation: hvert kald starter ved den næste model. 402/408/429/5xx, en afvist forespørgsel (fx `response_format`) eller et tomt svar giver modellen 10 minutters karantæne, og den næste prøves. Højst 4 modeller pr. kald. 401/403 stopper med det samme og tæller som afvist nøgle i P38's stop.
- `SGAP_AI::chat_completions()` bruger rotationen, når en OpenRouter-nøgle er gemt, og *Settings → AI → Text AI* ikke står på MWAPI. Generering, Content Studio, chat og editor skifter dermed med. Billeder bruger stadig MWAPI. Stoplinjen ved en afvist nøgle peger på openrouter.ai/keys.
- 17 nye smoke-checks i `plugins/tests/openrouter.php`, som fejler på 7.113.0. Guarden "no backup" er rettet til at tillade rotationens egen nøgle. Model og backup-kort er stadig forbudt. Ikke målt: rigtige kald mod openrouter.ai eller installation på et site.

## 7.113.0 — 2026-12-08

**Rettet: AI-skrevne SEO-titler og -beskrivelser holdes inden for 60/155 tegn (P39).**

- Målt live 8/12 2026 på brygguiden.dk (meta-audit, kun læsning): 30 af 74 sider havde en beskrivelse over 155 tegn og 18 en titel over 60, selv om alle prompter beder om 140-155/60.
- Ny `SGAP_Meta_Audit::fit()`/`fit_meta()`: klipper ved sidste hele sætning (mindst 70 tegn), ellers ved sidste hele ord, og fjerner kommaer, koloner og tankestreger i enden. Tekst inden for grænsen gemmes uændret.
- `SGAP_Studio::set_seo_meta()` bruger den, så *write-article*, *optimize-seo* og *optimize-site-seo* gemmer den tilpassede tekst, og svarene viser den.
- 10 nye smoke-checks i `plugins/tests/meta-fit.php` (fejler på 7.112.0). Ikke målt: installeret på et site. Eksisterende for lange beskrivelser rettes ikke af sig selv; kør *optimize-site-seo* bagefter.

## 7.112.0 — 2026-12-08

**Rettet: en afvist AI-nøgle stopper kørslen ved første kald (P38).**

- Målt live 8/12 2026: MWAPI svarede HTTP 401 på hvert kald, så steamgears.eu sendte 3 og brygguiden.dk 2 afviste kald i samme kørsel. Nu stopper kørslen ved første 401/403 som ved manglende kredit (P31), og de øvrige sider venter uden nedkøling.
- Ny `SGAP_Generator::key_refused()`/`stop_reason()`/`stop_message()`; rapporten siger »MWAPI refused the AI key … Create a new key at api.mwapi.dev/keys« i stedet for at bede om kredit. Dashboardets *Generate now* stopper også.
- 7 nye smoke-checks i `plugins/tests/key-stop.php` (fejler på 7.110.1). Ikke målt: installeret på et site.
- Versionsnummeret springer 7.111.0 over, fordi åben PR #72 bruger det.

## 7.110.1 — 2026-12-05

**Rettet: en afvist selvopdatering gav en fatal fejl i stedet for beskeden.**

- `SGAP_Updater::run()` formede fejlen med `implode()` over `WP_Upgrader_Skin::get_error_messages()`, som returnerer en **streng**. Når `Plugin_Upgrader::upgrade()` afviste en pakke — fx fordi SHA-256 ikke matchede — kastede det `TypeError`, netop på den vej der skal sige »intet er ændret«. Målt 5/12 2026: `implode(): Argument #2 ($array) must be of type ?array, string given`.
- Ny `SGAP_Updater::failure_messages()` samler beskeden fra `WP_Error` eller skinnen som en liste; 3 nye smoke-checks.
- Målt i `tools/wp_update_e2e.py`: afvisningen giver nu »Update failed: … checksum matcher ikke … Installation afbrudt, intet er ændret.«, og versionen står urørt.

## 7.110.0 — 2026-12-04

**Tilføjet: direkte hjælp fra fejlsøgning.**

- Advarsler og kendte modulfejl linker til relevante indstillinger, køen eller WordPress sidetilstand. Ukendte moduler får intet gættet link.
- PHP-syntaks og smoke-tests er kontrolleret lokalt.

## 7.109.0 — 2026-12-03

**Tilføjet: Rank Math-metadata på forsider med seneste indlæg.**

- Command Center kan læse og opdatere forsidens titel og beskrivelse via to afgrænsede abilities. Pluginet kontrollerer forsidetypen og afviser ændrede forventede værdier.
- Fortryd kan gendanne en tom beskrivelse. Andre Rank Math-indstillinger bevares.
- PHP-syntaks og smoke-tests er verificeret med en lokal WordPress-erstatning.

## 7.108.0 — 2026-12-03

**Tilføjet: PHP-fatale fejl fra hele sitet står i det daglige selvtjek (P36).**

### Tilføjet
- `includes/php-fatals.php` (`SGAP_PhpFatals`): læser de sidste 256 KB af PHP-fejlloggen (`WP_DEBUG_LOG` eller `error_log`), finder `PHP Fatal error`-linjer fra de sidste 24 timer og samler dem pr. kilde (`mu-plugins/<fil>`, `plugins/<mappe>`, `themes/<mappe>`, WordPress core). Filen ved en uncaught exception tages fra `thrown in`-linjen.
- `SGAP_Auto::health()` tilføjer én linje: antal, op til tre kilder med antal, seneste tidspunkt (UTC) og fejlbesked, og at en side, der rammer fejlen, svarer med en fejl.

### Baggrund
- Målt 2.–3/12 2026 på steamgears.eu: en gammel kopi af mu-pluginnet `sga-payload-trim.php` (kalder `is_woocommerce()`) og Google Site Kit (`getPublicationId()` on array) gav fatale fejl, som kun stod i `debug.log`. Selvtjekket sagde intet.

### Valg
- Kun læsning: intet slås fra, slettes eller ryddes. Ejeren vælger, hvad der skal ske med koden.
- Uden en læsbar log er der ingen linje og ingen fejl.
- Den aktive `error_log` læses først; `debug.log` kun som reserve, når `WP_DEBUG` er slået til (Codex #62). Beskeden afkortes efter tegn, ikke bytes, så `esc_html()` ikke smider linjen væk.

### Test
- 16 smoke-checks i `plugins/tests/php-fatals.php` med kopier af de rigtige loglinjer; de fejler på 7.107.0 (klassen findes ikke).
- Ikke verificeret live: installeret på et site og linjen set i selvtjekket.

## 7.107.0 — 2026-12-03

**Rettet: Instagram får et billede i et format, Instagram tager imod, når siden har et (P35).**

### Ændret
- `SGAP_Auto::photo_for_post($post_id, $channel = '')` i `includes/automation.php`: til Instagram vælges det første billede på siden, der er mindst 320 px bredt og mellem 4:5 og 1.91:1 (Metas regler, de samme som `SGAP_Preflight`). Et højt 2:3-pinbillede eller et bredt banner springes over til fordel for næste billede i P32-rækkefølgen. Pinterest og de øvrige kanaler får det første billede som før.
- Nye `SGAP_Auto::photo_candidates()` (alle brugbare billeder, bedste først, uden dubletter) og `SGAP_Auto::fits_instagram()`.
- Køfilteret (`sgap_missing_photo`), AI-kladder (`SGAP_Core`) og evergreen-genbrug sender nu deres kanal med.
- `revive_photo_failures()` (P34) genoptager også Instagram-fejlene »needs a photo between 4:5 and 1.91:1« og »needs an image at least 320 px«, når siden har et andet billede, der passer; samme billede igen eller et, der stadig ikke passer, lader posten stå som fejlet.

### Valg
- Et billede, hvis størrelse ikke kan aflæses, tæller som passende — der afvises aldrig på et gæt.
- Passer intet billede, bruges det første stadig, så pre-flight fortsat skriver, hvad der skal rettes.
- Formatet (WebP/PNG) vurderes ikke her: det konverteres allerede til JPEG på vej ud (`SGAP_IGImage`, 7.102.0).
- Der beskæres ikke automatisk (det ville ændre motivet uden ejerens øje).

### Målt
- 10 nye smoke-checks i `plugins/tests/photo.php` (1 684 PASS / 0 FAIL); de fejler på 7.106.0 (`photo_candidates()` findes ikke, og Instagram fik pinbilledet). `php -l` på de tre ændrede filer.
- Ikke målt live: pluginnet er ikke installeret på noget site, og intet rigtigt Instagram-opslag er sendt.

## 7.106.0 — 2026-12-03

**Tilføjet: Instagram/Pinterest-opslag, der fejlede for mangel på billede, kommer i køen igen, når siden har et billede (P34).**

### Tilføjet
- `SGAP_Auto::revive_photo_failures()` i `includes/automation.php`: fejlede køposter med fejlen »… needs a photo:« sættes tilbage til `queued` (med nye forsøg via `SGAP_Queue::retry()`), når `photo_for_post()` (P32) nu finder et billede på siden. Kører fra det daglige helbredstjek, højst 50 pr. kørsel, og helbredsrapporten siger, hvor mange der blev genoptaget.
- Intet sendes herfra: posten står bare i køen igen, så stille timer, dagligt loft og kvalitetsgaten gælder som før.

### Valg
- Hver post genoptages højst én gang (option `sgap_photo_revived`, de 500 seneste id'er), så et opslag der fejler igen ikke går i ring.
- En post springes over, hvis samme opslag (samme fingerprint) allerede står i køen eller er udgivet, og hvis siden stadig ikke har noget billede.
- Instagram-fejlen om billedformat (»needs a photo between 4:5 and 1.91:1«) er ikke med: den rettes ikke af et andet billede-opslag.
- Codex på #60 (rettet): billedet skrives på køposten (`image_url`) før den genoptages, fordi direkte publicering og Publer-API'et læser posten uden RSS-vejens billedfilter; og en scanningsmarkør (option `sgap_photo_revive_cursor`) går videre til ældre fejl, så poster der bliver ved med at blive sprunget over ikke skjuler dem. Allerede genoptagne id'er udelades i forespørgslen.

### Målt
- Live 3/12 (kun læsning): 27 fejlede opslag på brygguiden.dk og ventende Instagram/Pinterest-fejl på steamgears.eu, alle »needs a photo«. P32 (7.103.0) genstartede dem ikke.
- 11 nye smoke-checks i `plugins/tests/photo.php`; de fejler på 7.105.0 (metoden findes ikke). `php plugins/tests/smoke.php` grøn.
- **Ikke målt:** installeret på et site og et rigtigt genoptaget opslag.

## 7.105.0 — 2026-12-03

**Tilføjet: et søgeord skrevet i pluginnet bliver til et niche-site i Command Center (P33). Pluginnets halvdel af kontrakten fra Command Center v7.88.0.**

### Tilføjet
- `includes/deploy-requests.php` (`SGAP_Deploy_Requests`): `GET /sgap/v1/deploy-requests` svarer `{"requests": [{id, keyword, language, monetization, created_at, status}]}` med de åbne anmodninger, og `POST /sgap/v1/deploy-requests/{id}` tager `{status, message, deployment_id}` fra Command Center (`accepted`, `rejected`, `deploying`, `drafts`, `live`, `failed`) og svarer `{"ok": true}`; ukendt id → 404, ukendt status → 400. Begge ruter kræver administrator-login som de øvrige sgap-ruter.
- Formular under System → Command Center: søgeord, sprog (da/en/de/sv/no) og indtjening (*AdSense / annoncer* som standard eller *Affiliate*), plus de 5 seneste anmodninger med den status og besked, Command Center har meldt.
- Broen er stadig envejs: pluginnet kalder ikke Command Center. Domæne og plugins vælges af Command Center; anmodningen bærer kun søgeord, sprog og indtjeningstype. Command Center laver kun kladder.

### Valg
- Højst 5 åbne anmodninger, og samme søgeord kan ikke vente to gange. `rejected`, `failed` og `live` tilbydes ikke længere Command Center, og søgeordet kan derefter bestilles igen. De 50 nyeste gemmes (option `sgap_deploy_requests`, ikke autoload).
- `woocommerce` kan ikke vælges, selv om Command Center kender typen: WooCommerce forlod pluginnet i 7.104.0, og beslutningen 29/11 er AdSense på alle sites.
- Codex på #59 (rettet): oprydningen til 50 fjerner kun afsluttede anmodninger, aldrig en åben; og formularen og Command Centers status-POST skriver én ad gangen (lås-række via `add_option`, 3 s ventetid, 503 hvis den stadig er optaget, en lås ældre end 30 s overtages).

### Målt
- 20 nye smoke-checks (`plugins/tests/deploy-requests.php`); de fejler på 7.104.1 (klassen findes ikke). `php plugins/tests/smoke.php` grøn.
- **Ikke målt:** et rigtigt kald fra Command Center mod et site med 7.105.0.

## 7.104.1 — 2026-12-02

**Ændret: selvopdateringen læser nu en GitHub-udgivelse med SHA-256 i stedet for en zip i gits arbejdstræ — og en kilde, der ikke kan læses, er en synlig fejl i stedet for »no update«. Pakken bygges af release-workflowen, ikke af en zip i git.**

Oven på 7.104.0 (WooCommerce-fjernelsen) er dette den eneste ændring: selvopdateringen og
release-vejen. Butiksmodulerne er væk, og zippen `main` genindlagde som `v7.104.0.zip` er fjernet igen.

### Ændret
- `SGAP_Updater` henter `releases/latest` fra GitHub API. `Version:`-headeren, `ROADMAP.md` og zip'en på `main` er ikke længere kilden, så en commit der bumper versionen uden at udgive kan ikke længere pege på en pakke, der ikke findes.
- `upgrader_pre_download` henter pakken selv, sammenligner SHA-256 med `<zip>.sha256` fra udgivelsen og giver først derefter WordPress filen. Mangler checksummen, eller passer den ikke, afbrydes installationen med en `WP_Error`, og intet på sitet røres. Det gælder også WordPress' egen auto-opdatering.
- Kildefejl (netværk, HTTP-fejl, ugyldigt JSON, udgivelse uden pakke) vises på dashboardkortet, som admin-notice, i opdateringsrapporten og i Claude/MCP-evnen. WordPress får hverken »up to date« eller et tomt pakkelink at vide.
- `plugins/steamgears-autopilot-v<version>.zip` ligger ikke længere i git. `.github/workflows/release.yml` bygger pakken af den taggede kilde, lægger zip og `.sha256` på releasen, og `plugin-ci` afviser et commit med en zip i `plugins/`.
- Codex på #54 (rettet): en udgivelse med zip men uden `.sha256`-asset (halvt uploadet) er nu en synlig kildefejl, så WordPress ikke får tilbudt en opdatering, som installationen alligevel må afvise; og release-workflowen opretter altid releasen (valget `write_release` er fjernet), fordi pluginnet kun ser `releases/latest`, og et tag uden release ikke kan genbruges.
- `python3 tools/release.py --build-zip` bygger samme pakke lokalt, byte-stabilt (faste tidsstempler, sorteret rækkefølge), og skriver SHA-256 — så en pakke kan genskabes og sammenlignes uden at hente den.

### Målt
- `php plugins/tests/updater_release.php`: udgivelses-JSON, manglende pakke, HTTP 403/500, netværksfejl, ugyldig JSON, checksum-match, checksum-afvigelse og fremmed pakke.
- `php plugins/tests/updater_cache.php`: dashboardkortet henter frisk og rydder `update_plugins`, også når kilden svarer.
## 7.104.0 — 2026-12-02

**WooCommerce er ude af pluginnet: butiksmodulerne, shop-værktøjerne, shop-indstillingerne og shop-menuen er fjernet.**

### Fjernet
- `includes/mcp-woo.php` (woo-catalog, woo-propose, woo-queue, woo-apply, woo-discard, margin-gulv og kostprisfeltet `_sgap_cost`), `includes/niche-shop.php` (nicheplan, kladde-udrulning, rollback, fire niche-abilities, REST-ruter og admin-siden *Niche shop*) og `includes/gelato.php` (Gelato-ordreafsendelse og siden *Gelato print orders*).
- MCP-værktøjerne `list-products`, `get-product` og `update-product`, WooCommerce-optionerne i den skrivbare allowlist, produktfelterne i post-værktøjerne og `woocommerce` i site-info/Command Center-parringen.
- Shop-indstillingerne `woo_min_margin` og `merchant_feed_secret`, fanen *Shop & feeds*, XML-produktfeedet (`GET /sgap/v1/feed`) og Google Merchant-siden.
- WooCommerce-ordre-attributionen (`woocommerce_checkout_create_order`, `woocommerce_store_api_checkout_update_order_meta`, `woocommerce_order_status_changed`), produktlink-fallbacken på `/go/<id>/` og produkt-tips i forum-tråde.
- Pinterest-tokenet kan ikke længere læses fra *Pinterest for WooCommerce*; egne app-credentials, wp-config-konstanten og et indsat token er de eneste kilder.
- Testfilerne `mcp-woo.php`, `niche-shop.php`, `gelato-order.php` og `gelato-woocommerce.php`, Gelato-blokken i smoke, produktværktøjerne i værktøjskataloget og Woo-forløbet i `integration.sh`.

### Ændret
- Køens `content_type` falder nu tilbage til `post`; site-beskrivelsen siger »a blog …« og `SGAP_Site::info()` har ikke længere et `shop`-felt.
- README og ROADMAP beskriver ikke længere butiksmodulerne; release-historikken før 7.103.0 står urørt.
- `php -l` er ren på alle PHP-filer, smoke er **1 642 PASS / 0 FAIL** oven på P32 (7.103.0), `updater_cache` 9/9, og zip'en er bygget på ny som `steamgears-autopilot-v7.104.0.zip`.

## 7.103.0 — 2026-12-02

**Tilføjet: Instagram og Pinterest finder selv et billede, sitet allerede har, når opslaget mangler et fremhævet
billede (P32).**

### Tilføjet
- `SGAP_Auto::photo_for_post()` leder i rækkefølge: fremhævet billede → Rank Maths sociale billede
  (`rank_math_facebook_image`/`rank_math_twitter_image`) → første WooCommerce-galleribillede → første billede fra
  mediebiblioteket i teksten (`wp-image-<id>`, størrelse *large*) → første `<img>` i teksten på sitets eget domæne.
  Intet genereres eller hentes, og et billede på en anden server springes over (det kan forsvinde; *Images → Rescue*
  kopierer det hjem).
- Bruges af køens `sgap_missing_photo`-filter ved frigivelse, af AI-kladder der lægges i køen og af evergreen-genopslag,
  så preflight-advarslen ved kø-tilføjelse passer til det, der faktisk sendes.

### Rettet
- `SGAP_Scheduler::unschedule()` rydder WP-Cron først og fanger en undtagelse fra Action Scheduler. Med
  WooCommerce 11.3.1 kunne deaktivering ikke gennemføres i CI (pluginnet stod stadig som aktivt, og alle
  WP-Cron-jobs overlevede), og `WordPress latest + MySQL` var rød på `main`. Integrationstesten tjekker nu, at
  deaktiveringen faktisk lykkes, og skriver de overlevende events ud, hvis ikke.

### Baggrund
- Målt 2/12 2026 (kun læsning): brygguiden.dk havde **22 fejlede** Pinterest-opslag og steamgears.eu flere ventende
  Instagram/Pinterest-opslag med fejlen »needs a photo: give the post a featured image«. Guiderne har billederne i
  teksten, ikke som fremhævet billede.

### Målt
- `php -l` rent; 9 nye smoke-checks i `plugins/tests/photo.php` (fejler på 7.102.2: metoden findes ikke), hele
  smoke-suiten grøn. IKKE målt: et rigtigt Pinterest/Instagram-opslag med et billede fundet i teksten, og om de
  allerede fejlede opslag skal genstartes (de bliver stående som fejlet; *Retry* i køen sender dem igen).

## 7.102.3 — 2026-12-02

**Rettet: en AI-kørsel stopper ved første kreditafvisning fra MWAPI i stedet for at sende det samme afviste kald for hver side.**

### Rettet
- Målt live 28/11 på steamgears.eu: én kørsel valgte 4 sider, og hver bad om 3 600 tokens, når nøglen kun havde råd til 623 (under P19's genforsøgsgrænse på 1 000). Alle fire kald blev afvist. Nu stopper `SGAP_Generator::run()` (gennem den nye `write_pages()`) efter første kreditafvisning (`out_of_credit()`).
- Dashboardets **Generate now** (side for side via `sgap_gen_one`) stopper på samme måde: svaret har `stop` og en tekst med `{n}`, og `dashboard.js` afslutter rækken.
- Rapporten får `credit_stop` og én linje om, hvor mange sider der venter, og at MWAPI-nøglen skal have mere kredit. Siderne får ikke nedkøling, så næste kørsel tager dem igen.
- *can only afford N* læses nu ét sted, `SGAP_AI::afforded()`, som både `affordable_tokens()` (P19) og kreditstoppet bruger.
- Andre fejl (5xx, ugyldigt svar) prøver stadig næste side som før.

### Målt
- 12 nye smoke-checks i `plugins/tests/credit-stop.php` (fejler på 7.102.2: `out_of_credit()` findes ikke); smoke 1 758 PASS / 0 FAIL. Ikke målt live: pluginnet er ikke installeret på nogen site.

## 7.102.2 — 2026-11-29

**Rettet: en allerede brugt linkkode svarede 404 i stedet for 409 — P24's «husk den brugte kode»-gren var
uopnåelig ved en gentagen parring.**

### Rettet
- `SGAP_CC_Pair::pair()` sammenligner nu den indsendte kode med den huskede brugte kode (`sgap_cc_pair_used`)
  **før** den svarer »No link code is waiting«. En indløst kode giver derfor **409** med beskeden »The link
  code has already been used. Make a new one.« — også efter at den ventende kode-række er slettet. En kode der
  aldrig har eksisteret giver fortsat **404**, og optællingen af forkerte forsøg (403, og 429 ved det femte)
  er uændret. Skrives en indløst kode tilbage af en forældet anmodning, ryddes rækken som før.
- Fælden blev målt 29/11 på den lokale WordPress (7.1.5, SQLite, PHP 8.3.14, `WP_ENVIRONMENT_TYPE=local`),
  hvor en gentagen parring svarede 404. Smoke-testen har to nye checks: replay af en brugt kode giver 409 med
  den tilsigtede besked og ingen ny adgangskode, og en aldrig-udstedt kode giver 404.

### Målt
- `php -l` rent; smoke-suiten grøn med de to nye checks; ende-til-ende på den lokale WordPress: parring 200
  med applikationsadgangskode, gentagelse 409, ukendt kode 404, fem forkerte forsøg 429. `patch_notes --check`
  og `fejlscan` grønne.

## 7.102.1 — 2026-11-29

**Rettet: to fejl i Instagram-JPEG-kopien fra 7.102.0 (fundet af Codex-review af PR #45).**

### Rettet
- **Navnekollision:** `design.png` og `design.webp` fik begge `design-ig.jpg`, så et opslag kunne få det andet billede, og en JPEG du selv havde uploadet med det navn kunne blive genbrugt eller overskrevet. Kopien hedder nu `navn-<endelse>-ig.jpg` (`design-png-ig.jpg`, `design-webp-ig.jpg`). Kopier lavet af 7.102.0 virker stadig; de står som almindelige JPEG-URL'er i køen.
- **Manglende billedtjek:** JPEG-kopien ligger ikke i mediebiblioteket og har derfor ingen metadata, så Instagram-preflight sprang tjekket af mindstebredde og 4:5–1,91:1 over (et 600×1200 PNG slap igennem). `SGAP_Preflight::image_info()` læser nu målene fra selve filen, når metadata mangler.

### Målt
- `php -l` rent, smoke-test med ny check for målene og for at to endelser får hvert sit filnavn; integrationstesten (rigtig WordPress) kontrollerer nu at kopien er 1200×800 og at preflight ser det. **Ikke målt:** et rigtigt Instagram-opslag med en konverteret JPEG.

## 7.102.0 — 2026-11-29

**Rettet: Instagram-opslag fejler ikke længere på et WebP- eller PNG-billede.**

### Rettet
- Instagram tager kun JPEG. Hidtil gav et WebP/PNG-billede bare advarslen »Instagram only accepts JPEG« og et opslag, der fejlede senere (set 28/11: to opslag i køen). Nu laver pluginnet selv en JPEG-kopi ved siden af originalen (`navn-ig.jpg`, kvalitet 90) og lægger den i opslaget. Originalen røres ikke, en kopi der allerede findes genbruges, og kun billeder i sitets egen uploads-mappe konverteres (der hentes intet udefra).
- Konverteringen sker, når et Instagram-opslag kommer i køen, når RSS-feedet frigiver det, og lige før en direkte afsendelse (Instagram API og Publer). Går konverteringen galt, står billedet, som det var, så preflight-advarslen stadig siger hvorfor.
- Andre kanaler får deres billede uændret: Facebook og Pinterest har tidligere klaret WebP.

### Målt
- `php -l` rent og `php plugins/tests/smoke.php` (6 nye checks, rene funktioner: hvad der skal konverteres, hvad der aldrig hentes, filnavnet). I rigtig WordPress tester `tests/integration.php` nu hele kæden: en PNG bliver til en 1200×800 JPEG, originalen er urørt, en Instagram-kø-række gemmes med JPEG'en uden advarsel, og en Facebook-række beholder PNG'en.
- **Ikke målt:** et rigtigt Instagram-opslag via Publer med en konverteret JPEG.

## 7.101.1 — 2026-11-29

**Rettet: plugin-headerens `Version:`-linje var indrykket, så main's CI var rød.**

### Rettet
- I 7.101.0 stod headeren som ` * Version: 7.101.0` (med et mellemrum foran). WordPress læser den stadig, men CI's zip-tjek (`^\* Version: <version>$`) og integrationstesten af selvopdateringen (som omdøber linjen til 9.9.9) fandt den ikke: *Zip matches source* og *WordPress 6.4/7.1/latest + MySQL* fejlede på main. Linjen står nu som de andre header-linjer.

- Integrationstesten `admin-tools.php` forventede stadig 42 abilities; P27 (`git`) og P28 (`channel-setup`) gør dem til 44. Tallet er rettet, og testen kræver nu de to navne.

### Tilføjet
- Smoke-check `header:` kræver at headeren har præcis `* Version: <SGAP_VERSION>`, så en indrykket linje fanges lokalt før CI. Den fejler på 7.101.0's header.

### Målt
- 1 738 smoke-checks PASS / 0 FAIL (1 ny), `php -l` rent. Integrationstesten mod rigtig WordPress kører kun i CI.

## 7.101.0 — 2026-11-29

**Ændret: nøgler testes når de gemmes, og ventende kanal-anmodninger står i »Needs you«.**

### Tilføjet
- Dashboardets **Needs you**-linje viser nu også kanaler: **én række pr. ventende anmodning** med knappen *Approve &lt;kanal&gt;*, der fører direkte til den anmodnings kort på Channels (`…&page=sgap-channels#ch_…`), og en række for kanaler hvis seneste nøgletest dumpede med **Fix keys**, der lander på den kanals formular.
- `SGAP_Channel_Setup::attention()` samler rækkerne, og `url()`/`anchor_for()` giver de præcise ankre, så dashboardet og testene læser samme kilde.

### Ændret
- Når nøgler gemmes på **Channels**, køres testen straks: formattjek pr. nøgle (Telegram-token og chat-id, Bluesky-handle og appadgangskode, numeriske Instagram- og Facebook-id'er, Mastodon-instans, minimumslængder på tokens) og derefter udbyderens egen kontrol, hvor den findes. Publer kører det eksisterende værn `SGAP_KeyCheck::run()` (samme som *Test connections*, og resultatet gemmes til Keys-siden), Pinterest kører `verify()`. Resultatet gemmes pr. kanal og vises som pille med tidspunkt.
- En nøgle der dumper testen vises som **set — test failed** i stedet for **set**, så en tastefejl ikke kan se ud som en gyldig nøgle. Gemmes den rigtige værdi, forsvinder markeringen.
- Kanaler uden en udbyder-test (Instagram, Facebook, Bluesky, Mastodon, Telegram, Reddit) vises som **not verified**: formatet er tjekket, men intet blev sendt til udbyderen — det siges ærligt i stedet for at kalde det verificeret.
- **Rettet:** knappen **Fix keys** i »Needs you« peger nu på den nyeste **godkendte** anmodning for kanalen, fordi kun dens kort har nøgleformularen. En nyere afvist eller allerede oprettet anmodning springes over, og findes der ingen godkendt anmodning, fører knappen til Channels uden anker i stedet for til et kort uden formular.

### Målt
- 1 737 smoke-checks PASS / 0 FAIL, heraf 10 nye: en nøgle med forkert form dumpede, en dumpet test står ikke som »set«, en velformet nøgle uden udbyder-test er »unverified«, hver ventende anmodning får sin egen Needs you-række, linket går til `#ch_…` og det anker findes faktisk på siden, et gemt Publer-nøgle kører keycheck med det samme (`sgap_key_status` skrives), og **Fix keys** springer en nyere afvist/oprettet anmodning over, lander på den godkendte anmodnings `#ch_…` hvor `name="key[bluesky_app_password]"` faktisk findes i HTML'en, og falder tilbage til Channels uden anker når intet er godkendt. `php -l` er rent på de ændrede filer.
- **Ikke målt:** testen er ikke kørt på det levende site, så ingen rigtig udbyder har svaret; Pinterest- og Publer-grenen er derfor kun dækket af formattjekket i smoke-suiten.

## 7.100.0 — 2026-11-29

**Tilføjet: chatten kan forberede sociale kanaler — men kun ejeren godkender kontoen og indtaster nøglerne.**

### Tilføjet
- Nyt værktøj `channel-setup` (Facebook, Instagram, Pinterest, Bluesky, Mastodon, Telegram, Reddit, Publer) med handlingerne `plan`, `status`, `next` og `withdraw`. `plan` opretter en **anmodning**, ikke en konto.
- Ny side **Steamgears → Channels**: hver anmodning vises med kanal, formål, hvilke indstillinger den kræver og deres tilstand (sat / ikke sat), med **Godkend** og **Afvis**. Først efter godkendelse kan nøgler gemmes i formularen, og kontoen kan markeres som oprettet.
- Nøgler gemmes gennem `SGAP_Settings::set()` (ikke autoloadet) og vises kun som sat/ikke sat. Hverken chatten eller værktøjet kan læse en værdi tilbage.

### Ændret
- Chatprompten kræver, at kontoopsætning går gennem `channel-setup`, at ejeren godkender på Channels-siden, og at der aldrig bedes om eller gentages en nøgle i chatten.

### Målt
- 1 726 smoke-checks PASS / 0 FAIL, heraf 10 nye: anmodningen er altid `pending`, ukendte kanaler og fremmede indstillinger afvises, værktøjet har ingen `approve`-handling, godkendelse åbner udbyderlinket, og en gemt nøgle kan ikke læses ud af værktøjets svar. `php -l` er rent.
- **Ikke muligt med en API:** selve kontooprettelsen sker hos udbyderen (Meta, Pinterest, Bluesky, Mastodon, BotFather), fordi de kræver ejerens browser eller et trin i deres egen app. Pluginnet gør derfor næste skridt præcist og husker beslutningen i stedet for at påstå, at det kan oprette kontoen selv.

## 7.99.0 — 2026-11-29

**Ændret: AI-chatten er hurtigere og husker gamle samtaler — og den har fået et git-værktøj.**

### Ændret
- `SGAP_Chat::MAX_ROUNDS` er hævet fra 6 til 500, så et langt forløb med mange værktøjskald kan gøres færdigt i ét svar i stedet for at stoppe med »I stopped after 6 tool steps«.
- Chatten sender kun de sidste 12 ture med i konteksten (før 20) og højst 240 tegn af hver værktøjsbeskrivelse (den fulde tekst fås stadig gennem `describe-tool`). Det gør hvert kald mindre og hurtigere uden at fjerne et værktøj.
- Samtaler gemmes nu hver for sig: den nye venstrekolonne på AI Chat viser de 30 nyeste med titel, tid og antal trin, og et klik åbner den igen. *Ny samtale* starter en tom; den gamle ryddeknap er væk.

### Tilføjet
- Nyt git-værktøj (`includes/git.php`, abilityen `steamgears-autopilot/git`) i WordPress-roden: `status`, `log`, `diff`, `show` og `branch` læser checkouten; `commit` og `push` kræver `confirm: true`. Git startes med et argument-array uden shell, en ref der begynder med `-` og en sti ud af repoet afvises, og en rod uden `.git` svarer med en klar fejl. Værktøjet bliver bundet til chatten automatisk og kan også kaldes gennem `run-tool`.
- **Procent, timer og tid tilbage på de planlagte opgaver:** Scheduler-kortet har fået en tabel pr. job med næste kørsel, forløbet andel af ventetiden som procent og en linje, hvor mange timer og minutter der er tilbage (`SGAP_Scheduler::progress()`, `::overview()` og `::duration()`).

### Målt
- 1 716 smoke-checks er grønne, heraf 25 nye: grænsen, roden, argument-arrayet, confirm-kravene, ref- og sti-værnet, svaret uden repository, abilityens skema, samtale-oversigten (30 samtaler, titler, hex-id, 12 ture, 240 tegn) og jobfremdriften (50 % ved halv ventetid, `30 min`, `2 t 30 min`, `3 d 4 t`). `php -l` er rent på de ændrede filer, og `node --check` på `chat.js`.
- **Ikke målt:** git findes ikke i sandkassen, så intet rigtigt commit/push er kørt, og 500 runder er ikke afprøvet mod et rigtigt AI-kald.

## 7.98.1 — 2026-11-28

### Tilføjet
- **Indlæs modeller** henter MWAPI-kataloget i WordPress. Vælg tekstmodel og eventuelt billedmodel i to dropdowns.

### Ændret
- Chat, artikler, SEO og redaktør bruger MWAPI. Tidligere OpenRouter-nøgler og udbydervalg ignoreres.
- Chatten bruger de eksisterende WordPress-værktøjer og kontrollerer fortsat deres rettigheder.

## 7.98.0 — 2026-11-28

**Rettet: den anden AI-udbyder er MWAPI (api.mwapi.dev), ikke MuAPI (muapi.ai).**

### Rettet
- 7.97.0 byggede integrationen mod den forkerte tjeneste (MuAPI). Den peger nu på **MWAPI – AI API Gateway**: `https://api.mwapi.dev/v1` med `Authorization: Bearer <nøgle>`. Målt fra steamgears.eu 28/11: `/models`, `/chat/completions`, `/messages`, `/responses` og `/images/generations` svarer alle 401 `API_KEY_REQUIRED` uden nøgle.
- Klassen hedder `SGAP_MWAPI` (`includes/mwapi.php`), indstillingerne `mwapi_api_key`, `mwapi_model`, `mwapi_image_model` og `ai_provider = mwapi`. Kortet under Keys hedder *MWAPI* og linker til api.mwapi.dev/keys.
- Nøgletesten lister modellerne (`GET /v1/models`) i stedet for at læse en saldo — MWAPI har ingen dokumenteret saldo-adresse. Den bruger ingen kreditter og melder, hvis den valgte tekstmodel ikke findes for nøglen.
- Intet billedmodel-standardvalg (`flux-schnell` var MuAPIs): billeder kræver, at en model er valgt under Settings → AI.

### Målt
- `php -l` og `php plugins/tests/smoke.php`. 7.97.0 blev aldrig installeret på et site, og ingen MuAPI-nøgle blev gemt, så der er intet at flytte. **Ikke målt:** et rigtigt kald med en MWAPI-nøgle.

## 7.97.0 — 2026-11-28

**Tilføjet: MuAPI (muapi.ai) som anden AI-udbyder — én nøgle til tekst og billeder.**

### Tilføjet
- Nyt kort *MuAPI* under Indstillinger → Keys med `muapi_api_key` (hemmelig, kan også sættes som `SGAP_MUAPI_API_KEY` i wp-config.php). Nøgletesten læser kun saldoen (`GET /api/v1/account/balance`) og bruger ingen kreditter.
- Ny indstilling *AI provider* (`ai_provider`: `openrouter`|`muapi`, standard `openrouter`). Med MuAPI går alle tekstkald (generator, Content Studio, chat) til MuAPIs OpenAI-kompatible `/v1/chat/completions` med `muapi_model`. OpenRouter-nøglen og -modellen røres ikke.
- `SGAP_MuAPI::image()` og `image_to_media()` (ny `includes/muapi.php`): billeder via `POST /v1/images/generations` (standard `flux-schnell`, indstilling `muapi_image_model`), gemt direkte i mediebiblioteket.

### Ændret
- Fejltekster og nøgletjek siger nu den valgte udbyders navn i stedet for altid "OpenRouter".

### Målt
- Lavet først direkte på steamgears.eu som en server-version "7.95.0" (repoet var ikke tilgængeligt i den session), her flettet oven på repoets 7.95.0 og 7.96.0. `php -l` på alle filer og `php plugins/tests/smoke.php`. **Ikke målt:** et rigtigt kald mod MuAPI — der er endnu ingen nøgle.

## 7.96.0 — 2026-11-28

**Rettet: AI-teksterne skrives til det site, pluginnet kører på, ikke til steamgears.eu.**

### Rettet
- Alle AI-prompter (sociale opslag, oversættelse, kvalitetsredaktør, evergreen, artikler/guider, SEO-meta, ugentlige emner, chat, adminprofil) sagde fast "steamgears.eu, a steampunk shop" og "Write in English". På brygguiden.dk (dansk kaffeguide) og warpstorm.online ville pluginnet derfor skrive engelske steampunk-opslag. Nu læses sitet af `SGAP_Site` (ny `includes/site.php`): domæne, navn, sprog fra WordPress-sproget (`da_DK` = Danish), om WooCommerce findes, og tagline.
- steamgears.eu beholder præcis den gamle tekst (steampunk-beskrivelsen og den viktorianske tone) som standard, så intet ændres dér.
- Oversættelsernes kildesprog (`locale_source`) følger nu det sprog, opslagene skrives på, når det er et kendt sprog (Codex P2 på #34): på et dansk site med standardværdien `en` blev engelsk ellers sprunget over som "kildesprog", og danske tekster blev beskrevet som engelske.
- Ugeplanens emneforslag skrives på sitets sprog, og "kan linke til butikken" nævnes kun, når WooCommerce findes.

### Tilføjet
- To nye indstillinger under AI: *What the site is about* (`site_about`) og *Tone of voice* (`site_voice`). Tom = taglinen og en neutral tone. *Article language* (`content_language`) er nu sproget for alt AI-indhold; tom = sitets WordPress-sprog (før: engelsk).
- `/snapshot` har `status.site` (`domain`, `name`, `about`, `voice`, `language`, `shop`, `home`), så Command Center kan se, hvad pluginnet tror sitet er.
- Porteret fra den ikke-flettede branch `p18-flere-sites` (bygget som 7.92.0); login fra Command Center til wp-admin er stadig ikke med.

### Målt
- 17 nye smoke-checks i `plugins/tests/site.php` (bl.a. en brygguiden.dk-situation: dansk sprog, Kaffeguidens navn og tagline, intet om steampunk), én eksisterende kildetjek rettet til den nye form. `php plugins/tests/smoke.php` 1 699 PASS / 0 FAIL, `php -l` på alle filer. **Ikke målt:** installeret på brygguiden.dk og warpstorm.online og en rigtig AI-generering dér.

## 7.95.0 — 2026-11-28

**Tilføjet: forbind Command Center med en linkkode, så et nyt site kan kobles på uden at kopiere kodeord.**

### Tilføjet
- Knappen *Forbind Command Center (linkkode)* på Command Center-kortet under System. Den står der altid, også på et nyt site, der aldrig har været forbundet. Den laver en engangskode (15 minutter, 60 tilfældige bit, kun en sha256-hash gemmes) og viser én streng til at kopiere: `sgap1.<base64url({"u": sitets adresse, "c": koden})>`.
- `POST /sgap/v1/pair {code, cc_url, cc_version}`: den rigtige kode brændes og giver én applikationsadgangskode med navnet *Command Center* til den administrator, der lavede koden. Svaret har `site`, `rest`, `user`, `app_password`, `plugin_version` og `info` (`domain`, `name`, `locale`, `woocommerce`), så Command Center kan oprette projektet selv. Command Centers adresse gemmes, hvis den er https.
- Første trin i planen *nye sites udrulles via pluginnet* (Command Center-roadmappen 28/11). Porteret fra den ikke-flettede branch `p18-flere-sites` uden dens login-fra-CC-del og uden `SGAP_Site`.

### Sikkerhed
- `/pair` afviser et kald over almindelig http (403), før koden røres, så applikationsadgangskoden aldrig sendes ukrypteret. Koden forbruges med ét `delete_option()`: taber et samtidigt kald kapløbet, får det 409 og intet kodeord, og en brugt kodes hash huskes, så et samtidigt forkert-kode-kald ikke kan skrive den tilbage. Fem forkerte koder brænder koden; en udløbet kode fjernes (410); koden virker én gang (404 bagefter). Kun administratorer kan lave en kode, og kun når applikationsadgangskoder er slået til og sitet kører https (localhost undtaget). Sitet kalder aldrig Command Center.

### Målt
- 22 nye smoke-checks i `plugins/tests/cc-pair.php`, `php plugins/tests/smoke.php` 1 682 PASS / 0 FAIL, `php -l` på de ændrede filer. **Ikke målt:** installeret på et site og et rigtigt kald fra Command Center (CC-siden er næste trin).

## 7.94.0 — 2026-11-28

**Tilføjet: AI-adgang. ChatGPT (eller Claude/Gemini) får sit eget login til sitet, og du godkender kun én gang.**

### Tilføjet
- Ny side *Steamgears Autopilot → AI access*: vælg AI, rolle (redaktør eller forfatter, aldrig administrator) og om den må udgive. Pluginnet opretter brugeren `ai-chatgpt` (osv.) og en applikationsadgangskode, der vises én gang sammen med den færdige *Basic*-nøgle til ChatGPT. En ny nøgle erstatter den gamle, og *Close access* sletter nøglen og fjerner rollen med ét klik.
- `GET /sgap/v1/openapi`: et OpenAPI 3.1-skema til ChatGPT Actions (læs og skriv indlæg og sider, kategorier og tags, Rank Math-titel, -beskrivelse og -fokussøgeord). Alle handlinger er markeret `x-openai-isConsequential: false`, så ChatGPT tilbyder *Always allow* i stedet for at spørge før hvert kald. Der er ingen slette-handling.
- Rank Maths tre SEO-felter kan læses og skrives i posts-REST'et af brugere, der kan redigere indlægget; for alle andre fjernes de fra svaret, så anonyme besøgende ikke ser fokussøgeordene.

### Sikkerhed (håndhævet af sitet)
- AI-brugeren kan ikke logge ind i wp-admin: login-formularen afviser den, en login-cookie for den ignoreres (den logges kun ind med sin applikationsadgangskode), og den kan ikke rette sin egen bruger (ny adgangskode, e-mail eller rolle via `/wp/v2/users/me`). En ny nøgle og *Close access* afslutter også dens sessioner. Den har aldrig `unfiltered_html`, indstillinger, plugins, temaer eller brugere, uanset rolle. Et script i indholdet bliver derfor renset væk.
- Uden udgivelsesret bliver nyt indhold kladder (også *planlagt* og *privat*). Indlæg, der allerede er live, kan stadig rettes og forbliver live.
- En eksisterende bruger med samme navn, som ikke er en AI-bruger, bliver aldrig overtaget. Hvert REST-kald logges (de nyeste 200) og vises på siden.

### Målt
- 20 nye smoke-checks (1 660 PASS / 0 FAIL) og et forløb i `plugins/tests/automation.php` mod rigtig WordPress (oprettelse, ny nøgle, login, rettigheder, kladder, log, skema, lukning). En rigtig Custom GPT er ikke forbundet.

## 7.93.2 — 2026-11-28

**Rettet: et søgeord fra Command Center, som sitet allerede har et indlæg om, skrives ikke igen.**

### Rettet
- Før den ugentlige artikel skriver et søgeord fra Command Center, ser `SGAP_Keywords::existing_post()` efter et indlæg, en side eller et produkt, der allerede dækker det: samme Rank Math-fokussøgeord (også det første af flere), samme titel (søgeordet eller Command Centers planlagte titel) eller samme slug. Udgivne, planlagte, kladder, afventende og private tæller; papirkurven gør ikke. Baggrund: 20 artikler blev planlagt direkte på brygguiden.dk 27/11, og Command Centers indholdsplan har nogle af de samme emner.
- Et søgeord med et eksisterende indlæg gemmes med indlæggets id og status `exists` og står under `written` i svaret til Command Center, så Command Center markerer det som lavet og heller ikke selv skriver det.
- `status` (og `/snapshot` → `cc_keywords`) har det nye tal `existing`.

### Uændret
- Rækkefølgen, levetiden på 14 dage, de 3 forsøg og `articles_per_week` er som før. Opslagene genbruges inden for samme kørsel og nulstilles, når et nyt indlæg er skrevet. Målt med 8 nye checks i `plugins/tests/smoke.php` (1 624 PASS / 0 FAIL) og et nyt trin i `plugins/tests/automation.php` (kører i WordPress-CI).

## 7.93.1 — 2026-11-27

**Rettet: et selvstændigt Pinterest-token kan nu bruges sammen med WooCommerce-forbindelsen.**

### Rettet
- Nyt valg *Pinterest connection to use*: standarden bevarer WooCommerce-forbindelsen først; vælg *Steamgears token* for at bruge pluginets eget token med publiceringstilladelser. Et token i wp-config.php har fortsat forrang.
- Vælges pluginets eget token, falder det ikke lydløst tilbage til en anden konto. Status og automatisk fornyelse følger den valgte kilde.

### Målt
- 1.632 smoke-checks bestod på PHP 8.0 og 8.3, inklusive kildevalg og manglende token. Et rigtigt Pinterest-token med de nødvendige tilladelser er endnu ikke tilgængeligt til live-test.

## 7.93.0 — 2026-11-27

**Tilføjet: direkte publicering fra WordPress uden Publer.**

### Tilføjet
- Ny tilstand *Direct* og en forbindelsesoversigt i opsætningen og på dashboardet. Facebook, Instagram, Pinterest, Bluesky, Mastodon og Telegram bruger pluginets egne adaptere; manglende konti og ikke-understøttede kanaler bliver i køen uden at bruge forsøg.
- Gemte kontooplysninger vises ikke som verificerede tilladelser. Eksisterende RSS- og Publer-indstillinger ændres ikke automatisk; skift først, når kontiene er forbundet, og Publer-automatikken er stoppet.

### Rettet
- Et tabt eller usikkert svar fra en social platform stopper opslaget til kontrol i stedet for automatisk at risikere et dobbeltopslag. En eksplicit afvisning, som rate-limit, kan stadig prøves igen.
- Instagram beder ikke længere om publicering, før billedcontaineren er færdigbehandlet. Direkte Pinterest bruger sit eget board-id i kontrollen.

### Målt
- 1.627 smoke-checks lokalt på PHP 8.0 og 8.3, samt køtest i lokal WordPress/MariaDB med simulerede platformssvar. Indstillinger og opsætning er prøvet i Chromium på 320 og 1440 pixels.
- Livepublicering er ikke prøvet: sitets Facebook- og Instagram-konti mangler direkte adgang, og Pinterest mangler board-adgang og board-id.

## 7.92.2 — 2026-11-27

### Rettet
- Spring søgeord over, når WordPress allerede har indhold, der dækker dem. Ændringen blev udgivet i 7.93.2.

## 7.92.1 — 2026-11-27

**Rettet: et kald der kun afvises på max_tokens prøves én gang igen med det beløb, der er råd til.**

### Rettet
- Når OpenRouter svarer *"You requested up to N tokens, but can only afford M"*, sendes samme kald én gang til med `max_tokens` = 97 % af M — kun når det er mindst 1 000 tokens og mindst 60 % af det ønskede. Ellers står fejlen som før, og der kommer aldrig et tredje kald. Målt live 26/11: generering med 3 kanaler bad om 3 600 tokens, kontoen havde råd til 3 015, og alle 4 sider gav 0 kladder.
- Kvalitetseditoren (`SGAP_Editor::review()`) går nu gennem samme `SGAP_AI::chat_completions()`, så den får samme genforsøg.

### Uændret
- En for lav saldo skjules ikke: et svar der bliver skåret af, giver stadig `sgap_ai_truncated`, og en artikel (16 000 tokens) prøves ikke igen med 3 000. Målt med 8 nye checks i `plugins/tests/smoke.php` (1 616 PASS / 0 FAIL).

## 7.92.0 — 2026-11-25

**Tilføjet: artikler skrives ud fra Command Centers søgeord.**

### Tilføjet
- `POST /sgap/v1/keywords` (og `GET`) tager imod sitets artikel- og guide-søgeord fra Command Centers indholdsfoder (højst 30, listen erstattes ved hvert kald og ignoreres efter 14 dage). Svaret fortæller, hvilke søgeord der allerede er blevet til indlæg (`written`), og om pluginnet selv skriver artikler (`status.writing`).
- Den ugentlige artikel tager Command Centers søgeord først (planlagt titel, artikel/guide og relaterede søgninger går med til Studio-skribenten) og fylder kun op med AI-idéer, når listen er tom. Et søgeord der fejler 3 gange, prøves ikke igen.
- `/snapshot` har `status.cc_keywords` (modtaget, aktive, venter, skrevet, fejlet). Målt med 14 nye checks i `plugins/tests/smoke.php` og et forløb i `plugins/tests/automation.php`.

### Ændret
- AI-idéerne nævner sitets eget domæne i stedet for den faste tekst "steamgears.eu", så samme plugin kan køre på flere sites.
- `articles_per_week`, kladde/udgiv og kvalitetsgaten er uændrede: står `articles_per_week` på 0, skrives der intet.

## 7.91.2 — 2026-11-20

**Rettet: sikrere Gelato-ordrer ved samtidige kald og usikre svar.**

### Rettet
- Efter låsen kontrolleres betalingsstatus igen, og gemte Gelato-data genlæses, så et andet kald ikke sender en allerede oprettet ordre igen. Automatiske genforsøg sender ikke længere annullerede eller ubetalte ordrer.
- Ved timeout, serverfejl eller andet ukendt svar standses genafsendelse; ordrehandlingen tillader først genåbning efter kontrol i Gelato. Kun rate-limit-svar prøves automatisk igen. En aktiv lås kan ikke genåbnes.
- Testpakken kører et isoleret ordreflow med simuleret WooCommerce og HTTP, uden at oprette rigtige ordrer.

### Målt
- 1.594 smoke-checks og 15 isolerede ordrechecks bestod lokalt på PHP 8.0 og 8.3. Et lokalt WordPress 7.1.5/WooCommerce 11.3-forløb bestod med simulerede Gelato-svar. Ingen rigtig betalt ordre eller produktion er testet.

## 7.91.1 — 2026-11-19

**Rettet: siden *Gelato print orders* gav en PHP-fejl.**

### Rettet
- Siden brugte `SGAP_Admin::card_open()`, som ikke findes; kortene hedder `SGAP_UI::card_open()`/`card_close()`. Fundet live lige efter opdateringen til 7.91.0. Selve videresendelsen af ordrer var ikke berørt.

### Målt
- 1.594 smoke-checks bestod. Tre nye viser siden og tjekker de 19 plakater, markeringen af manglende trykfiler og trykfilens adresse; det første fejler på 7.91.0.

## 7.91.0 — 2026-11-19

**Tilføjet: Gelato-tryk af de 19 plakater direkte fra betalte ordrer.**

### Tilføjet
- Nyt modul *Gelato print orders* (`includes/gelato.php`, menu *Shop*). Betalte ordrer med variant-SKU `SG-DA|SG-CC|SG-AC-NN-3040|5070` sendes til Gelatos ordre-API (`POST /v4/orders`, 200 g mat, `flat_product_pf_300x400-mm…`/`500x700-mm…`) med trykfilen fra `uploads/<sggf_print_dir>/`. Andre varer røres ikke, og ingen produkter skal kobles i Gelatos egen app.
- Tilstand *Off* (standard), *Draft* (kladdeordre i Gelato, godkendes dér) og *Live*. Én Gelato-ordre pr. WooCommerce-ordre (option-lås + `_sggf_gelato_order_id`). Timeout, 429 og 5xx prøves igen efter 15 og 30 minutter; 4xx bliver en ordrenote. Ordrehandlingen *Send posters to Gelato* sender manuelt.
- Flyttet ind fra det selvstændige plugin `sg-gelato-forward` 1.0.0. Option- og meta-nøglerne er de samme (`sggf_*`), så nøgle, tilstand og trykfilmappe følger med. Mens det gamle plugin er aktivt, sender modulet intet og siger det på siden.

### Rettet
- En manglende indstilling gav tom tilstand i stedet for *Off* (også rettet i kildekoden til det selvstændige plugin).

### Målt
- 1.591 smoke-checks bestod, heraf 10 nye for Gelato (SKU-genkendelse, filnavne, produkter, genforsøg, standardtilstand, ordrehandling, menu).
- Samme JSON som modulet bygger, blev sendt som kladde til Gelato 19/11: HTTP 200, Gelato hentede begge trykfiler (samme bytestørrelse), og kladden er slettet igen.
- En rigtig betalt ordre gennem WooCommerce er ikke ende-til-ende-testet.

## 7.90.0 — 2026-11-18

**Ændret: enklere navigation og tydeligere status; rettet fejl i kø og administration.**

### Ændret
- Genveje forbinder overblik, kladder, kø, resultater og indstillinger. Menuer, ikoner og layout er ryddet op, og smalle skærme er understøttet.
- RSS-opslag vises som frigivet til feedet, ikke som bekræftet offentliggjort på en social platform.
- Indstillingsfaner kan bruges med tastatur og viser korrekt valgt tilstand for hjælpeteknologi.

### Rettet
- To samtidige publiceringsprocesser kan ikke længere begge overtage samme køpost.
- En mislykket plugininstallation kan rapportere fejlen uden en PHP-fatal, når WordPress returnerer en streng.
- Overblik og indstillinger kaster ikke længere JavaScript-fejl, når valgfrie elementer mangler.

### Målt
- 1.581 smoke-checks og integrationstest med WordPress 7.1.5 og MariaDB bestod.
- 19 administrationssider åbnet i Chromium ved 1440 og 320 pixels. Faner og opsætningsguide er prøvet interaktivt.
- Eksterne publicerings- og AI-tjenester er ikke ende-til-ende-testet i denne version.

## 7.89.0 — 2026-11-17

**Tilføjet: dashboardets advarsler viser nu det næste konkrete skridt.**

### Tilføjet
- En fejlet AI-nøgletest linker til *Settings → Keys*, og self-check-problemer linker til *Fejlsøgning*.
- Ventende kladder linker til *Drafts to approve*. Alle fire publiceringsblokeringer (autopilot slået fra, quiet hours, dagligt loft og blackout) linker til *Setup → Schedule*.
- Handlingslinks vises kun ved den relevante advarsel; *All clear* forbliver uden ekstra knapper. Handlingsrækken kan ombrydes på smalle skærme.

### Målt
- `plugins/tests/smoke.php`: alle checks grønne, inkl. otte nye destinations-/tilstandschecks for P16.
- PHP-lint, `tools/patch_notes.py --check` og `tools/fejlscan.py` bestod. Den samlede natlige suite havde én urelateret fejl i `guide-copy` (tre døde `/go/`-links).

## 7.88.2 — 2026-11-16

**Rettet: `call-ability` kunne ikke køre abilities uden input-skema (fx `cirla-status`).**

### Rettet
- `SGAP_MCP_Tools::call_ability()` sendte altid et tomt array videre. WordPress afviser ethvert input, der ikke
  er `null`, til en ability uden input-skema (`ability_missing_input_schema`), så `cirla-status` og lignende
  svarede med en fejl gennem escape-hatchen. Uden argumenter sendes nu `null`.

### Målt
- Fejlen genskabt live over MCP 16/11 07.14 (7.88.1). To nye smoke-checks med en ability der opfører sig som
  WordPress: kald uden input kører, rigtigt input går stadig igennem. 1 566 PASS / 0 FAIL.
- Samme dag live: Cirla tændt igen (stod slukket), `cirla-social-suggestions` på post 1361 gav tre rigtige
  AI-forslag via OpenRouter (intet gemt, intet i kø).

## 7.88.1 — 2026-11-16

**Rettet: kanal-sundheden (`channel-health`) gav en fatal fejl på det levende site.**

### Rettet
- `SGAP_Channel_Health::analytics()` brugte SQL-aliasset `rows`, som er et reserveret ord i MySQL 8.
  Forespørgslen fejlede, og wpdb kastede `mysqli_num_fields(): Argument #1 ($result) must be of type
  mysqli_result, false given`. Både abilityen `channel-health` og `/sgap/v1/channel-health` var derfor
  døde. Aliasset hedder nu `rows_count`, som i Facebook-, Instagram- og engagement-modulerne.

### Målt
- Fejlen genskabt live over MCP 16/11 kl. 06.57 (7.88.0).
- Ny smoke-check afviser reserverede ord som SQL-alias i forespørgslen; den fejler mod den gamle kode og
  består mod den nye. 1 564 PASS / 0 FAIL. Testdataen brugte selv `rows`, og derfor fangede mock'en ikke fejlen.
- Ikke målt: den rettede forespørgsel mod sitets rigtige database (kræver installation af 7.88.1).

## 7.88.0 — 2026-11-15

**Fjernet: Printful. Gelato er printvejen, og pluginet beder ikke længere om et Printful-token.**

### Fjernet
- Printful-kortet under *Settings → Keys*, Printful-nøgletesten (`SGAP_KeyCheck::check_printful()`) og
  felterne `printful_api_key` og `printful_store_id` (indstillinger, etiketter, hjælpetekster, *Shop & feeds*).
- Kostpris-importen fra Printfuls sync-varianter: abilityen `woo-cost-import`, `printful_cost()`,
  sync-produktopslaget, indekset og prischachen. Kataloget har nu 35 værktøjer (før 36).
- Ved opgradering slettes de gemte Printful-indstillinger og prischachen fra sitet.

### Ændret
- Kostprisen kommer kun fra produktets eget felt `_sgap_cost`, fx Gelato-prisen. En note i
  `_sgap_cost_source` vises ved tallet. Uden kostpris afvises et forslag stadig, og fejlteksten nævner feltet
  og Gelato.
- Nichebutikken skriver produktion, fragt og størrelsesskema med Gelato, og første ejertrin er
  "Connect Gelato (wp-admin → Gelato) and enter each product's cost".
- *Test connections* tester AI og Publer.

### Målt
- Live 15/11 svarede nøgletesten "The token works, but it sees no store" for et Printful-token, som ingen
  skal bruge. Ejeren 15/11: "Printful er ude ligesom Printify, vi kører kun Gelato".
- `plugins/tests/smoke.php`: 1 563 PASS / 0 FAIL. De 27 Printful-import- og nøgletest-checks er erstattet af
  8 checks for, at Printful er væk, at kosten kun læses fra feltet, og at opgraderingen sletter indstillingerne.
  `tools/deploy/niche_preflight.py --check`: 4 nicher, 0 fejl efter `--build`.

### Ikke målt
- Gelato-forbindelsen selv. Den sker i det officielle Gelato-plugin og er ikke gennemført (S4.7).

## 7.87.1 — 2026-11-15

**Ændret: skribenten får listen over forbudte ord, så kvalitetsporten ikke skal stoppe opslaget bagefter.**

### Ændret
- `SGAP_AI::prompt()` nævner ordene fra *Settings → General → Banned words* (højst 40) med en klar instruks
  om aldrig at bruge dem. Uden forbudte ord kommer linjen ikke med.

### Målt
- Live 14/11: et Pinterest-opslag fik 8/10 af redaktøren, men blev holdt tilbage af kvalitetsporten, fordi
  det indeholdt "price" fra listen. Kladden ventede derfor på et menneske.
- `plugins/tests/smoke.php`: 1 586 PASS / 0 FAIL (2 nye checks).

## 7.87.0 — 2026-11-15

**Ændret: færre hashtags, en egen åbning pr. kanal og den hurtigste gratis model først hos AI-redaktøren.**

### Ændret
- Instagram beder om 3-5 konkrete hashtags (før 8-15) og Pinterest om 2-4 (før 3-6), og Pinterest-teksten
  bruger hovedsøgeordet én gang i stedet for at være "keyword-rich".
- Prompten kræver en egen åbningslinje og vinkel pr. kanal.
- `SGAP_AI::parse_posts()` håndhæver loftet (`TAG_CAP`), også når en model ignorerer reglen. Dubletter
  fjernes før loftet, og Telegram og Google får ingen hashtags.
- AI-redaktøren spørger Nemotron Super før Nemotron Ultra. Ultra er stadig på listen.

### Målt
- Live 14/11: genbedømmelsen (7.86.0) afviste 3 af 6 opslag, alle for hashtag-stuffing (15 tags på Instagram)
  og/eller samme åbning på alle kanaler. Nemotron Ultra svarede ikke inden for 52 s, mens Super svarede på
  ca. 20 s.
- `plugins/tests/smoke.php`: 1 584 PASS / 0 FAIL (3 nye `7.87`-checks).

### Ikke målt
- Om de nye regler giver højere redaktørscorer på sitet. Det viser de næste kørsler.

## 7.86.0 — 2026-11-14

**Tilføjet: opslag, som AI-redaktøren ikke nåede at bedømme, bliver spurgt igen hver time i stedet for at vente på et menneske.**

### Tilføjet
- `SGAP_Editor::rereview()` kører på det timelige `sgap_rescue`-job. Den læser kun kladder med status `pending`
  og noten *Editor: not checked* eller *Editor: no score* fra de sidste 3 dage (`RETRY_DAYS`), højst 5 sider
  pr. time (`RETRY_PAGES`, ét redaktørkald pr. side), så en ophobning ikke oversvømmer de gratis modeller.
- 7/10 eller mere køes i Full auto (uden Full auto forbliver det en kladde), under 7 afvises med grunden, og
  ny tavshed lader kladden ligge til næste time. Noten får *(asked again)* på.
- Rækken låses med `UPDATE … AND status = 'pending'`, så en kladde, som et menneske har redigeret eller brugt
  i mellemtiden, aldrig bliver køet af genbedømmelsen.

### Ændret
- Selvtjekket siger nu, at tilbageholdte opslag spørges igen hver time i 3 dage, og efter en genbedømmelse
  hvor mange der stadig mangler svar.

### Målt
- Live 14/11 kl. 01:21: 6 opslag fra kørslen 13/11 19:47 ventede, fordi ingen gratis model svarede. Et nyt
  redaktørkald fra sitet svarede på 9,3 s (`nemotron-3.5-super-vl:free`) og var strengt: 7/10 med en note
  om en påstand, der ikke stod på siden.
- `plugins/tests/smoke.php`: 1 581 PASS / 0 FAIL (11 nye `7.86`-checks: krog, SQL-filter, ét kald pr. side,
  kø/afvisning, låsning, tavshed, uden Full auto, loft på 5 sider, uden redaktør og selvtjekkets tekst).

### Ikke målt
- En rigtig time-kørsel på sitet efter installation.

## 7.85.1 — 2026-11-13

**Rettet: to fejlbeskeder pegede på den gamle fane — og integrationstesten er nu faktisk kørt mod et rigtigt WordPress.**

### Rettet
- `SGAP_AI::json_call()` og `SGAP_Generator::generate()` siger nu *Settings → AI* (ikke *AI & images*), når der
  ikke er valgt en model.
- `plugins/tests/integration.php` indeholdt fra 7.85.0-arbejdet både den nye OpenRouter-blok og en kopi af den
  gamle keycheck-blok, og evergreen-afsnittet brugte stadig Anthropic-formatet. Dubletten er fjernet, og alle
  mocks matcher nu OpenRouters `/models` med query-parametre samt `/chat/completions` i OpenAI-format.
- `plugins/tests/automation.php` slår AI-redaktøren fra i dette forløb (den har sin egen suite) og rydder
  `sgap_new_content` før testindlægget, så kun det publicerede indlæg promoveres — 2 kladder, ikke 4.

### Målt
- `plugins/tests/integration.sh` mod WordPress 7.1.4, MariaDB 10.11 og PHP 8.3: **254 PASS / 0 FAIL** —
  in-process 155, admin-tools 45, automation 27, HTTP 18 og 9 uninstall-checks; ingen plugin-notitser i
  `debug.log`.
- Smoke: 1 570 PASS / 0 FAIL.
- Opsætningen uden root (apt-get download + dpkg -x, portabel MariaDB, wp-cli-phar) står i
  `docs/library/integrationstest-wordpress-2026-11-13.md`.

## 7.85.0 — 2026-11-13

**OpenRouter er nu den eneste AI-udbyder, og AI-billedgenerering er væk.**

### Fjernet
- AIMLAPI, Anthropic og *Other OpenAI-compatible* som valg. `SGAP_AI::provider()` svarer altid
  `openrouter`, `base_url()` er den faste `https://openrouter.ai/api/v1`, og en gammel gemt
  `ai_provider`-værdi læses ikke længere.
- Reserve-udbyderen (egen nøgle, eget model-felt, failover) og gratis-model-forsøget ved kreditfejl.
  En fejl fra OpenRouter rapporteres med providerens egne ord i stedet for at blive prøvet igen på en
  anden model.
- Al AI-billedgenerering: `SGAP_Images`, `image_api_key`, `image_model`, `openrouter_image_model`,
  `auto_images`, `generate-image`-abilityen, AJAX-billedopgaven og billedfelterne i guiden, opsætningen
  og Content Studio. `includes/openrouter.php` (flytte-knappen) er slettet.
- Standardmodel. Der findes ingen gættet slug: et tomt modelvalg er tomt, og nøgletesten beder om et valg.

### Ændret
- Content Studio skriver tekst. Instagram og Pinterest bruger sidens eksisterende featured image
  (`get_the_post_thumbnail_url()`); mangler den, fejler opslaget med en besked der navngiver rettelsen.
  Uploadede medier og featured images røres ikke.
- Fanen *Settings → AI & images* heder nu *Settings → AI*, og alle henvisninger peger på *Settings → AI*
  og *Settings → Keys*. Nøglesiden har ét OpenRouter-kort; guiden har ét AI-trin.
- Selvtjek og RSS-forhåndstjek nævner ikke længere AI-fotos eller en reserve-udbyder.
- Modelfeltet er stadig en dropdown over OpenRouters live `/models`, med en synlig markering af et navn
  der ikke længere udbydes, og ingen *Provider default*.

### Målt
- `plugins/tests/smoke.php`: 1 570 PASS, 0 FAIL (AI- og billedafsnittene er skrevet om til
  OpenRouter-only, inkl. checks for at reserve-API'et, `SGAP_Images` og `generate-image` er væk).
- `plugins/tests/cc-login.php`, `keys.php`, `automation.php`, `integration.php` og `admin-tools.php` er
  opdateret til samme virkelighed (OpenRouter-mocks, featured image i stedet for genereret foto,
  42 abilities i stedet for 43).

### Ikke målt
- Intet kald er gået til den rigtige OpenRouter, og intet WordPress er kørt her: der findes ingen nøgle
  i sandkassen, og integrationstesten kræver MySQL + wp-cli.

## 7.84.1 — 2026-11-12

**Rettet: et Pinterest-token til at oprette pins skal have begge board-scopes.**

### Rettet
- Målt live mod Pinterest: `POST /v5/pins` med *Pinterest for WooCommerce*-tokenet, som har `pins:write`,
  svarer 401 `Missing: ['boards:read', 'boards:write']`. Tokenet fra WooCommerce kan derfor ikke poste.
- Indstillingshjælpen og fejlbeskeden siger nu `pins:write, boards:read og boards:write`.
- `tools/pinterest_connect.py` beder om `boards:read,boards:write,pins:read,pins:write,user_accounts:read`.
- Guiden `docs/library/publer-udfasning-2026-11-12.md` er rettet efter målingen:
  - App ID mangler på sitet.
  - Det gamle eget token er udløbet.
  - Der ligger et kandidat-board i `sg_pinterest_board`.
  - TikTok-nøglerne fra WooCommerce (`tt4b_*`) er til annoncer, ikke til at poste opslag.

## 7.84.0 — 2026-11-12

**Publer kan udfases kanal for kanal: pluginnet poster nu selv til Instagram og Pinterest, og direkte kanaler virker også i RSS-tilstand og uden Publer-nøgle.**

### Tilføjet
- `includes/direct.php` (`SGAP_Direct`) bestemmer, hvilke kanaler pluginnet poster selv, og bogfører
  udfaldet som Publer-vejen: backoff ved fejl, publiceret med platformens id ved succes.
  - `split()` viser, hvilke kanaler der er direkte, og hvilke der stadig går til Publer.
  - `publer_free()` er sand, når ingen tændt kanal længere behøver Publer.
- **Instagram** (`instagram_direct`): container → statustjek til `FINISHED` → `media_publish`. Kræver
  `instagram_business_content_publish` og en offentlig JPEG.
- **Pinterest** (`pinterest_direct` + `pinterest_board_id`): `POST /v5/pins` med board, titel, tekst,
  alt-tekst, billede og sporingslink. Kræver `pins:write` og `boards:read`. Preflightens board-tjek godtager
  den direkte board, så Publers board-indstilling ikke længere er nødvendig.
- Guide: `docs/library/publer-udfasning-2026-11-12.md` (+ PDF) med tokens hos Meta og Pinterest,
  rækkefølgen og hvornår Publer kan opsiges.
- 19 nye checks i `plugins/tests/direct.php` (1 613 → 1 632 PASS, 0 FAIL).

### Ændret
- RSS-tilstanden poster en direkte kanal selv i stedet for at lægge opslaget i feedet. Feed-sundheden
  viser `direct` for den.
- API-tilstanden kører uden Publer-nøgle, når mindst én kanal er direkte. Et opslag til en kanal, der
  hverken er direkte eller har Publer, fejler med en forklaring.
- De fire eksisterende direkte kanaler (Bluesky, Mastodon, Telegram, Facebook) går gennem samme
  `SGAP_Direct`. Adfærden er uændret.
- Instagram-modulets transport kan nu også sende POST.

### Bemærk
- Alle tre direkte kanaler er **slået fra som standard**. Uden ejerens tokens ændrer installationen intet.

## 7.83.2 — 2026-11-12

**Rettet: redaktørens svar blev skåret af, før det kom.**

### Rettet
- De gratis modeller ræsonnerer, før de svarer. Med `max_tokens` 1 200 gik alt til ræsonnementet
  (`finish_reason=length`, tomt svar, målt live). Redaktøren holdt derfor sikkert alle opslag
  tilbage. Loftet er nu 4 000, hvilket er gratis på `:free`-modeller.
- Målt live efter rettelsen med `nemotron-3-ultra:free` (ca. 10 s):
  - Rigtige opslag: Facebook 8/10 (godkendt), Instagram 5/10 (afvist for 15 hashtags og for mange
    emoji), Pinterest 9/10 (godkendt).
  - Et bevidst dårligt opslag med opdigtet »70% OFF«, »free worldwide shipping«, klichéer og
    gentagne hashtags: 1/10, med alle fire grunde.
- Smoke-checket kræver nu loftet (1 613 PASS, 0 FAIL).

## 7.83.1 — 2026-11-12

**Rettet: AI-redaktøren og den gratis reserve sendte for mange modeller til OpenRouter.**

### Rettet
- OpenRouter afviser mere end 3 modeller i `models`. Målt live med 7.83.0: »'models' array must have 3
  items or fewer«.
  - `SGAP_Editor::MODELS` er nu `nemotron-3-ultra:free`, `nemotron-3.5-super-vl:free` og
    `openrouter/free`.
  - Både `SGAP_Editor::models()` og `SGAP_AI::free_models()` skærer en filtreret liste ned til 3.
- Fejlen var sikker. Uden et svar holdt redaktøren alle opslag tilbage som `pending`, og intet kom i
  køen.
- 1 nyt smoke-check (1 612 → 1 613 PASS, 0 FAIL).

## 7.83.0 — 2026-11-12

**En AI-redaktør læser hvert socialt opslag, før det må komme i køen. Svage opslag afvises med grunden, og når ingen redaktør svarer, venter opslagene på dig, også i Full auto.**

### Tilføjet
- `includes/editor.php` (`SGAP_Editor`). Hver side får ét gratis kald til OpenRouter (kun `:free`-modeller
  og `openrouter/free`), der giver sidens opslag en score fra 0 til 10 ud fra selve siden.
  - Der trækkes hårdt for priser, rabatter, fragtløfter og påstande, der ikke står på siden, og for
    AI-klichéer, ens indledninger på tværs af kanaler, hashtag-fyld og forkert tone.
- `write_for()` bruger dommen:
  - **≥ 7:** kladden kan sættes i kø som før.
  - **< 7:** kladden gemmes som `rejected` med begrundelsen i *Checks*.
  - **Ingen svar eller ikke-læsbar JSON:** kladden bliver `pending` og sættes **ikke** i kø
    automatisk.
- Kørselsrapporten tæller `rejected` og `held`, og selvtjekket nævner dem.
- Redaktøren kører kun med en OpenRouter-nøgle (hoved- eller reservenøgle). Anthropic-opsætninger
  er uændrede.
  - Filtrene `sgap_editor_min_score` og `sgap_editor_models` ændrer grænse og modeller.
  - En tom modelliste slår redaktøren fra.
- 12 nye smoke-checks (1 600 → 1 612 PASS, 0 FAIL).

### Bemærk
- Billeder til artikler laves og kvalitetssikres nu af Command Center (v7.34.0) og kommer med
  artiklen som udvalgt billede. Pluginnets egne sociale opslag bruger sidens udvalgte billede som
  før.

## 7.82.0 — 2026-11-12

**Command Center fortæller nu autopiloten, hvilke sider der er tæt på toppen af Google, og for hvilket søgeord. De sider får sociale opslag først, og søgeordet bruges i opslaget.**

### Tilføjet
- `includes/priorities.php` (`SGAP_Priorities`) og ruten `POST/GET /sgap/v1/priorities` (kræver
  `manage_options`, som resten af API'et). Command Center sender op til 30 sider: `url`, `keyword`,
  `position` og `reason`.
  - Kun publicerede indlæg, sider og produkter gemmes. Ukendte sider, kladder og dubletter afvises
    med en grund i svaret.
  - Listen gælder i 14 dage.
- `SGAP_Generator::pick()` tager de prioriterede sider først, i Command Centers rækkefølge. Derefter
  følger den gamle regel: aldrig promoveret først, ellers længst siden.
  - En prioriteret side kan komme igen efter 7 dage. Den normale pause er `repost_cooldown_days`.
  - Dagens antal, køen, kanalerne, lofterne og kvalitetsgaten er uændrede.
- `source()` og `prompt()` tager søgeordet med. AI'en bruger det naturligt én gang og som hashtag,
  hvis det passer, uden at proppe det ind.
- `/snapshot` har `cc_priorities` (`received_at`, `active`, `due`), så Command Center kan se, hvad der
  kom frem.
- 13 nye smoke-checks (1 587 → 1 600 PASS, 0 FAIL).

## 7.81.1 — 2026-11-12

**Den gratis reserve prøver nu Nemotron Ultra først.**

### Ændret
- `SGAP_AI::FREE_MODELS` er nu `nvidia/nemotron-3-ultra-550b-a55b:free` → `google/gemma-4-31b-it:free` →
  `openrouter/free` (ejerens valg 12/11). Nemotron Ultra (550B) skrev det bedste gratis svar i testen
  fra sitet, mens Gemma ikke svarede, og `openrouter/free` valgte en model på 2,6B. Er Nemotron optaget,
  går OpenRouter selv videre ned ad listen.
- Smoke-checket for rækkefølgen er rettet (1 587 PASS, 0 FAIL).

## 7.81.0 — 2026-11-12

**Løber OpenRouter-kreditten tør, skriver autopiloten videre med en gratis model i stedet for at stå stille.**

### Tilføjet
- `SGAP_AI::free_retry()`: afviser OpenRouter den betalte model for manglende kredit (402, eller
  »requires more credits« / »can only afford«), prøver genereringen én gang til på gratis modeller med
  OpenRouters `models`-liste: `google/gemma-4-31b-it:free` og derefter `openrouter/free`, som er
  OpenRouters egen router over de gratis modeller. Målt fra steamgears.eu 12/11, mens den betalte model
  blev afvist (»can only afford 405 tokens«): `openrouter/free` svarede med `cost: 0`, og listen faldt
  videre til `nvidia/nemotron-3-ultra-550b-a55b:free` med brugbar tekst.
- Kvalitetsgaten bedømmer de gratis svar ligesom alle andre.
- Kører kun ved kreditfejl hos OpenRouter. 401, 404 og andre udbydere er uændrede. Nøgletestet og
  Content Studio er ikke berørt.
- Filteret `sgap_free_models` ændrer listen, og en tom liste slår reserven fra.
- Kørselsrapporten tæller `free` og `free_model`. Selvtjekket melder, når sider blev skrevet af den gratis
  model, så skiftet ikke er skjult.
- Fejler de gratis modeller også (fx dagsgrænsen for gratis kald), står begge grunde i fejlen.
- 9 nye smoke-checks (1 578 → 1 587 PASS, 0 FAIL).

## 7.80.0 — 2026-11-12

**Opslag til slukkede kanaler venter i køen i stedet for at blive "udgivet" ud i ingenting, AI-kaldet beder kun om de tokens det skal bruge, og selvtjekket siger til, når den seneste AI-kørsel ikke skrev noget.**

### Rettet
- `SGAP_Queue::claim()` frigav alle køens opslag, også til kanaler der er slukket under
  *Settings → Publer → Channels*. I RSS-tilstand blev de markeret `published` i et feed som Publer ikke
  læser. Målt på steamgears.eu 12/11: 22 opslag stod som udgivet på 7 slukkede kanaler. Nu frigives kun
  opslag til tændte kanaler. Påmindelser (`remind = 1`) er mail og går stadig ud. Uden nogen kanal i
  indstillingen filtreres der ikke, så intet fryses ved en fejl, og et REST-træk med en bestemt kanal
  er uændret.

### Ændret
- `SGAP_AI::token_budget()` sætter `max_tokens` til 1 500 + 700 pr. kanal (mindst 2 500, højst 8 000).
  Før var den fast 8 000 (chat completions) og 16 000 (Anthropic). OpenRouter reserverer kredit for hele
  `max_tokens` på forhånd, så en lav saldo afviste kald, der kun brugte en tiendedel. Med 3 kanaler er
  loftet nu 3 600.

### Tilføjet
- Selvtjekket (`SGAP_Auto::output_problems()`, en del af `health()`) melder to nye problemer:
  - Når den seneste AI-kørsel skrev 0 kladder og havde fejl, vises tidspunktet og den første fejl,
    fx manglende kredit. Før så man det først, når køen løb tør dage senere.
  - Når der står opslag i kø til slukkede kanaler, vises antallet pr. kanal (`SGAP_Queue::parked()`).
- 10 nye smoke-checks i `plugins/tests/smoke.php` (1 568 → 1 578 PASS, 0 FAIL).

## 7.79.0 — 2026-11-12

**Cirla kan nu gives til en rolle der kun har Cirla — uden at give rollen hele sitet — og en afvist handling svarer med en fejlkode i stedet for en exception.**

### Rettet
- `SGAP_Cirla::map_cap()` sendte `sgap_cirla_run` videre til `manage_options` uanset hvad, så en
  begrænset rolle (fx redaktør med kun `read` + `sgap_cirla_run`) blev afvist med 403, selv om rollen
  havde capabilityen. Målt på steamgears.eu 11/11: `current_user_can('sgap_cirla_run')` var `false` for
  en rolle med kun de to rettigheder, mens administrator var `true`. Nu vinder en direkte tildeling
  (`['exist']`), og uden den går capabilityen stadig gennem `manage_options`, så administratorer er
  uændrede. Det er forudsætningen for C7 i `projektstatus.json` (Cirla-bruger med begrænset rolle).
- `SGAP_Cirla::seo_check()` og `social_suggestions()` var deklareret `: array`, men returnerer
  `WP_Error` når modulet er slukket, rettigheden mangler eller det daglige loft er brugt. Målt på
  steamgears.eu 11/11 gav et social-kald med brugt budget **»Return value must be of type array,
  WP_Error returned«** i stedet for 429. Begge er nu `array|WP_Error`, så 403/409/429 når klienten
  som tilsigtet.
- 6 nye smoke-checks i `plugins/tests/cirla.php` (1 550 → 1 556 PASS, 0 FAIL).

## 7.76.1 — 2026-11-12

**REST-datoer, falske boolske felter og oprydningen efter pluginnet er rettet.**

### Rettet
- `scheduled_at` er site-wall-clock, ikke et tidspunkt: en lokal `2026-12-25 10:00` blev sendt gennem
  `strtotime()`/`wp_date()` og flyttet med sitets UTC-offset; `2026-02-31` blev normaliseret til en anden dag.
  `SGAP_Queue::schedule()` validerer nu dato og tid og bevarer værdien; en umulig dato giver **400** i REST i
  stedet for at falde tilbage til “nu”.
- `force=false` og `remind=false` blev læst som sande, fordi `(bool) "false"` er true. `SGAP_REST::flag()`
  accepterer kun `true`, `1`, `yes` og `on`; et form-request kan ikke længere omgå quality-gaten eller sende en
  reminder som en almindelig post.
- `POST /drafts/<id>/status` svarede **200** på et ukendt id. Den slår id op først og svarer **404**.
- `POST /queue/<id>/status` accepterer nu `status=queued`; det genbruger `SGAP_Queue::retry()` og nulstiller
  attempts, error, external id og reminder. Admin-knappen bruger samme metode.
- Kvalitetsgaten behandlede **enhver** query-streng som et arkiv. Nu er kun rigtige arkiv-parametre (`s`,
  `paged`, `page`, `orderby`, …) arkiver; `?utm_source=…` og `?p=123` går gennem linkkontrollen.
- Uninstall sletter nu alle `_sgap_*`-postmeta via `LIKE` og rydder også `sgap_evergreen`, `sgap_coach_learn`,
  `sgap_rescue` og `sgap_cirla_daily`. `SGAP_Install::TABLES` og `/snapshot` kender `sgap_publish_log` og
  `sgap_reddit_posts`.

### Målt
- 12 nye smoke-checks (1550 → **1562 PASS**, 0 FAIL); `php -l` på de ændrede filer. Ingen live- eller
  integrationstest i denne kørsel — releasen kræver ejerens *Plugins → Update*.

## 7.76.0 — 2026-11-11

**OpenRouter er standard, billeder kan laves via OpenRouter, og »Log ind i Command Center« logger ind med ét klik (P10).**

### Tilføjet
- `includes/openrouter.php`: en advarsel på pluginnets sider, mens AIMLAPI er valgt, og knappen
  **Switch to OpenRouter now**, når OpenRouter-reserven har nøgle og model. Den gør OpenRouter til
  hovedudbyder med præcis den nøgle og model; AIMLAPI-nøglen røres ikke.
- Indstillingen **OpenRouter image model** (*Settings → AI content*). Med en OpenRouter-nøgle (hoved eller
  reserve) laves billeder via OpenRouter (`chat/completions`, `modalities: image`, data-URL); uden den bruges
  AIMLAPI som før. Ingen standardmodel, fordi OpenRouters katalog skifter.
- `POST /sgap/v1/cc-link` (kræver `manage_options`): Command Center 7.27+ lægger sin adresse og en fælles
  nøgle her (option `sgap_cc_link`, ikke autoload). Knappen **Log ind i Command Center** laver en
  HMAC-SHA256-billet (60 s, 128-bit `jti`) og sender browseren til `{Command Center}/cc-sso`.

### Ændret
- OpenRouter er standardudbyder, når intet er gemt, og står først og anbefalet i guiden, indstillingerne og
  nøglesiden. AIMLAPI er markeret *being phased out*; et gemt AIMLAPI-valg virker stadig.
- Uden forbindelse fra Command Center hedder knappen **Open Command Center** og åbner adressen fra
  indstillingerne som før.

### Rettet
- Command Centers gamle engangslink sendte til `POST /sgap/v1/login-link`, en rute pluginnet aldrig har haft,
  så knappen i Command Center kunne ikke virke. Den nye vej erstatter den.

### Målt
- `plugins/tests/cc-login.php`: 45 nye checks (billet, signatur, udløb, rettigheder, ruten, billed-backend og
  flytte-knappen). Nøglen står hverken i status, snapshot, knappens HTML eller billetten.

## 7.75.0 — 2026-11-11

**Log-rækkerne på Cirla-siden siger nu hvad målet hedder, ikke kun hvor det ligger.**

### Tilføjet
- `SGAP_Cirla::pending_draft($id)` svarer på begge spørgsmål i én query: findes kladden stadig under
  AI Drafts, og hvad hedder den. `draft_exists()` bygger nu på den, så der er **én** eksistens-kontrol.
- En *draft*-række læses som **»Draft #7 · Brass goggles«** med link til den konkrete kladde
  (`#sgap-draft-7`); en *seo*- eller *social*-række læses som **»SEO check · sidens titel«** /
  **»Suggestions · sidens titel«** med link til sidens editor.
- `SGAP_Cirla_Admin::row_target()` giver url og titel samlet, så de to altid følges ad;
  `row_url()` er bevaret som tynd wrapper.

### Sikkerhed mod døde links
- Titel og link kommer fra samme kontrol: en kladde der er godkendt, afvist eller slettet, en slettet
  side, en gammel række uden id og en række uden naturligt mål giver **hverken** link **eller** titel —
  rækken står som ren tekst med sit oprindelige resultat.
- Titel og resultat escapes ved rendering, så en kladdetitel med markup ikke bliver HTML.
- Filteret fra 7.73.0 og begge tomme tilstande er uændrede.

### Målt
- Smoke: **1 505 PASS, 0 FAIL** (1 504 → 1 505; link- og titel-checks omskrevet, én ny).
  `php -l` rent, fejlscan uden fund.

## 7.74.0 — 2026-11-11

**Log-rækkerne på Cirla-siden peger nu på det de handler om.**

### Tilføjet
- `SGAP_Cirla::log($action, $result, $meta)` gemmer id'et på den kladde eller side rækken handler om,
  så loggen kan bruges som indgang og ikke kun som historik.
- En *draft*-række linker til kladden på **AI Drafts** (`admin.php?page=sgap-ai#sgap-draft-<id>`); hver
  kladde har fået et anker i `includes/core.php`.
- En *seo*- eller *social*-række linker til sidens editor.
- `SGAP_Cirla::draft_exists()` er nu offentlig og dokumenteret; den svarer kun ja for kladder der stadig
  venter under AI Drafts.

### Sikkerhed mod døde links
- Der linkes kun når målet stadig findes: en kladde der er godkendt, afvist eller slettet, og en side der
  er slettet, giver **ingen** link — rækken står som ren tekst. Gamle rækker uden id og rækker uden
  naturligt mål (status, cron, toggle) er også ren tekst.
- Filteret fra 7.73.0 og begge tomme tilstande er uændrede.

### Målt
- 8 nye smoke-checks (1 496 → 1 504 PASS, 0 FAIL), `php -l` rent, fejlscan uden fund.

## 7.73.0 — 2026-11-11

**Loggen på Cirla-siden kan ses én handling ad gangen.**

### Tilføjet
- `SGAP_Cirla::entries($limit, $action)` kan nu læse én handling; uden filter er svaret som før.
- Faner øverst i log-kortet — *All*, *Read the status*, *Write one draft*, *Run the SEO check*,
  *Suggest social posts* — med antal rækker i hver, så det er synligt hvor loggen har noget at vise.
  Den valgte fane er tekst med `aria-current="page"`, de andre er links (`?page=sgap-cirla&cirla_log=draft`).
- Ukendte eller opdigtede filtre falder tilbage til *All* i stedet for at give en tom side.

### Bevaret
- Den oprindelige tomme tilstand, når loggen slet ikke har rækker.
- En ny tom tilstand for et filter uden rækker: »No *Write one draft* rows in the last 20« med et link
  tilbage til alle rækker.

### Målt
- 6 nye smoke-checks (1 490 → 1 496 PASS, 0 FAIL), `php -l` rent, fejlscan uden fund.

## 7.72.0 — 2026-11-11

**Cirla har fået sin egen side i Steamgears-menuen — den kan bruges uden MCP.**

### Tilføjet
- `modules/cirla/class-cirla-admin.php`: en Cirla-side under **Create** med modulets tilstand (til/fra, næste
  daglige job, AI-budget brugt i dag, kladder under AI Drafts), de fire handlinger som knapper og modulets log.
  Siden indlæses kun sammen med modulet, så et slukket modul ikke har en side.
- Knapperne kalder præcis de samme funktioner som abilities (`status`, `draft`, `seo_check`,
  `social_suggestions`) via `admin-post.php` med nonce og `manage_options`, viser resultatet som en tabel og
  redirecter tilbage — en genindlæsning kører ikke handlingen igen.
- Emne, kanal, side-id og antal forslag valideres og saniteres i `SGAP_Cirla_Admin::input()`, så siden ikke
  kan sende noget abilities ikke også ville acceptere.

### Målt
- 15 nye smoke-checks (1 475 → 1 490 PASS, 0 FAIL), `php -l` rent, fejlscan uden fund, zip byte-identisk.

## 7.71.2 — 2026-11-11

**Cirla svarer nu med de rigtige HTTP-statuskoder — målt på et rigtigt WordPress.**

### Rettet
- Alle 13 `WP_Error` i modulet bærer `['status' => …]`, som resten af plugin'et gør: dagligt loft **429**,
  kvalitetsgate **422**, slukket modul **409**, manglende rettighed **403**, dårligt input **400**, ukendt
  indhold **404** og gemmefejl **500**. Før blev et budgetafslag og en gate-blokering sendt som HTTP 500,
  så en klient ikke kunne se forskel på «din kvote er brugt» og «serveren fejlede».
- Fundet ved at køre modulet på en rigtig WordPress-installation, ikke i sandkassen.

### Målt
- WordPress 7.1.4 med SQLite-driver, plugin installeret fra zip: kvalitetsgaten blokerede linket til en kladde
  (500 → **422**, ingen ny række), det daglige loft stoppede kald 6 (500 → **429**), en subscriber blev afvist
  (**403**), og et slukket modul gav **404** på ability-ruten. Bevis:
  `docs/library/cirla-wordpress-roegtest-2026-11-11.md`.

## 7.71.1 — 2026-11-11

**Patch notes er nu en fast del af hver udgivelse.** Ingen PHP-adfærd er ændret.

### Tilføjet
- `CHANGELOG.md` i pluginnet: patch notes for 7.65.0 og frem, og fra nu af en note ved hver version.
- `tools/patch_notes.py`: `--check` (nyeste note matcher versionen, ingen huller i historikken),
  `--latest` (noten klar til svaret), `--version X` og `--selftest` med fixtures.
- Værnet kører i `tools/natlige-vaern.sh` og i `tools/release.py --check --guards`.
- Regel i AGENTS.md §7.4: en version uden patch note er ikke en udgivelse.

### Målt
- `php -l`, smoke og `fejlscan` uændret grønne; zip'en er genopbygget med `CHANGELOG.md` i og er
  byte-identisk med kilden.

## 7.71.0 — 2026-11-10

**P9: Cirla er et modul, der kan slås til og fra, og som er slukket som standard.**

### Tilføjet
- `modules/cirla/class-cirla.php` indlæses kun, når `sgap_cirla_enabled` er `yes` — slået fra betyder
  ingen klasse, altså ingen ability og intet cron-job.
- Fire handlinger bag capabilityen `sgap_cirla_run`: `cirla-status`, `cirla-draft`, `cirla-seo-check`
  og `cirla-social-suggestions`.
- Dagligt AI-loft (`sgap_cirla_daily_calls`, standard 5), modul-log, dagligt cron-job og filteret
  `sgap_cirla_generate`; indstillingerne ligger under *Settings & keys → Cirla*.
- En kladde gemmes som `pending` i `sgap_ai_drafts` med `angle = cirla` — den køes eller publiceres aldrig.

### Målt
- 1 471 PASS / 0 FAIL (28 nye checks), fra → til → fra igen, `php -l` rent, fejlscan uden fund, zip
  byte-identisk.

## 7.70.1 — 2026-11-10

**OpenRouter-headeren bygges nu ét sted — den der blev testet, er den der bliver sendt.**

### Rettet
- `SGAP_AI::bearer()` renser tokenet (linjeskift og usynlige tegn inde i værdien fjernes) i stedet for
  kun `trim()`.
- `openrouter_headers()` / `openrouter_post()` er nu den eneste vej til `/chat/completions` for
  nøgletest, failover og generator.
- `stripped_by()` kører sitets eget `http_request_args`-filter på en kopi af requesten, så et plugin der
  fjerner headeren bliver navngivet i stedet for at sende ejeren til `openrouter.ai/keys`.

### Målt
- 11 nye smoke-checks ser på de argumenter plugin'et giver WordPress' HTTP-lag; med `bearer()` sat tilbage
  til `trim()` fejler 4 af dem. 1 443 PASS / 0 FAIL.

## 7.70.0 — 2026-11-10

**P8: agenterne læser sidens målte tal i stedet for en fast antagelse.**

### Tilføjet
- `SGAP_Coach`: et målt brief fra `sgap_events`, kladdebeholdningen og WordPress' egne tællinger går ind i
  prompten hos den daglige forfatter, kampagne-agenten, Studio-artiklen og Studio-SEO-redaktøren.
- Dagligt cron der omsætter tallene til højst 12 daterede regler med bevis (25+ klik, 14+ dage uden
  publicering, 20+ ventende kladder).
- Read-only ability `agent-brief` og et kort på dashboardet; `tools/agent_brief.py` måler det levende
  katalog og skriver `docs/agent-brief.md`, som `seo_agent.py` læser før den planlægger.

### Målt
- 44 nye coach-checks (1 383 → 1 427 PASS, efter rebase 1 432), 13 Python-tests, fejlscan uden fund.

## 7.69.1 — 2026-11-10

**Nøgletesten siger nu hvad der er galt med nøglen.**

### Rettet
- Formen tjekkes før der bruges en request: en OpenRouter-nøgle skal starte med `sk-or-v1-`; alt andet
  navngives med sin længde og en henvisning til `openrouter.ai/keys`.
- `SGAP_AI::api_key()` trimmer nøglen for generator, Studio, AI Chat og nøgletest, så et linjeskift fra en
  indsættelse ikke ødelægger Bearer-tokenet.

### Målt
- 5 nye smoke-checks (1 432 → 1 437 PASS).

## 7.69.0 — 2026-11-10

**P7: RSS-tilstanden kan måles — »kan kanalen sende?« og »har dens feed noget brugbart?«**

### Tilføjet
- `SGAP_RSS::health()` giver hver konfigureret kanal én tilstand: `ok`, `empty`, `stale` (ældre end 7
  dage, filter `sgap_feed_stale_days`), `invalid` (post uden titel/tekst/foto hvor Instagram og Pinterest
  kræver det) eller `off` (API-tilstand) — med antal poster, alder og feed-adresse.
- `health_summary()` tæller tilstandene og navngiver de kanaler der kræver handling; felterne
  `feeds`/`feeds_summary` ligger i abilityen `channel-health` og i `/sgap/v1/channel-health`.

### Målt
- 89 checks i `plugins/tests/feed-health.php`, ingen ny tabel, indstilling eller side.

## 7.68.0 — 2026-11-10

**P6: kampagne-agenten skriver kladder, men publicerer aldrig.**

### Tilføjet
- `SGAP_Campaign_Agent`: en publiceret side, et skrevet mål (8–160 tegn) og de konfigurerede kanaler giver
  ét udkast pr. kanal — altid `pending` i `sgap_ai_drafts`, også med Full Auto slået til. Agenten kalder
  hverken `SGAP_Queue` eller `SGAP_Publer`.
- To nye kolonner: `gate_report` bærer preflightens og kvalitetsgatens fund med kladden, og `campaign`
  følger kladden gennem `from_draft()` til `utm_campaign`.
- Abilityen `campaign-drafts` og et dashboardkort med formular.

### Målt
- 42 nye smoke-checks (1 316 → 1 358 PASS).

## 7.67.1 — 2026-11-10

**P1.24: OpenRouter som automatisk backup for AIMLAPI.**

### Tilføjet
- Backuppen har sin egen nøgle og sit eget model-felt, så en rotation af den ene ikke peger backuppen på
  den anden.
- Kun udbyderfejl starter den (transport, 401/403, 402, 429, 5xx); et 2xx-svar gør aldrig, heller ikke når
  det er tomt eller afkortet. 400/404/422 rapporteres uændret som vores egen fejl.
- `SGAP_AI::chat_completions()` er nu den eneste vej til `/chat/completions`, så generator, Content Studio
  og AI Chat deler samme failover; hver failover giver én række i fejlloggen og en sætning i chat-svaret.

### Målt
- 30 nye smoke-checks (1 286 → 1 316 PASS). Live er intet målt — der findes ingen OpenRouter-nøgle i
  sandkassen.

## 7.67.0 — 2026-11-09

**P1.23: OpenRouter som egen tekst-provider.**

### Tilføjet
- `openrouter` er et eget valg: adressen er fast (`SGAP_AI::OPENROUTER_URL`), og `base_url()` ignorerer det
  håndskrevne felt for den provider.
- `SGAP_KeyCheck::check_openrouter()` beviser nøglen med ét token mod den valgte model og skelner afvist
  nøgle (401/403), tom konto (402), ukendt model (404/400) og rate limit (429).
- Ingen standardmodel: kataloget læses fra `/models` og caches under `sgap_ai_catalog_openrouter`, som
  ryddes ved rotation.

### Målt
- 9 nye smoke-checks (1 277 → 1 286). Alle kald er mocket — ingen nøgle findes i sandkassen.

## 7.66.0 — 2026-11-09

**P5: forum og Reddit som trafikaccelerator.**

### Tilføjet
- Tråde som CPT med native kommentarer og `DiscussionForumPosting`; svar kræver login, nonce og honeypot,
  højst 3 tråde i timen, og alt fra ikke-moderatorer lander som `pending`.
- Reddit får kun link posts gennem en egen kø: 2 i døgnet, 90 minutters interval og 5 → 15 → 45 minutters
  backoff, med `utm_source=reddit` og `utm_campaign=<tavle>`; tråden fører videre til produkter gennem `/go/`.
- Radar der læser hot i op til fem subreddits og rangerer `score + 2 × kommentarer`. Modulet kommenterer
  aldrig selv.

### Målt
- 1 277 PASS / 0 FAIL, `php -l` rent på 67 filer, zip byte-identisk. Intet er kaldt mod Reddit endnu;
  klienten er testet gennem transport-seamet.

## 7.65.5 — 2026-11-09

**S5.8: backup og gendannelse øvet — kun versionsnummeret er ændret i plugin-filen.**

### Ændret
- `tools/wp_db_drill.py` dumper databasen med `mysqldump`, gendanner den under scratch-prefixet `sgtest_`
  og sammenligner rækkeantal pr. tabel: 269 af 269 tabeller identiske, RTO 6 s, intet tilbage.

## 7.65.4 — 2026-11-09

**Femten inline side-scripts er blevet syv filer og et localize-objekt.**

### Ændret
- Syv filer i `assets/pages/` (dashboard, studio, seo, chat, tools, niche, setup) enqueues af
  `SGAP_Assets::page_script()` med filens mtime som version; konfigurationen sendes med
  `wp_localize_script`, så nonces, chat-historik og værktøjskatalog stadig beregnes pr. request.
- `site-seo`-ens nowdoc blev sin egen fil, og `script()` er væk. Det ene `<script>` tilbage i `includes/`
  er JSON-LD, som er data.

### Målt
- JS-teksten er byte-identisk med det HEAD printede (kontrolleret for alle syv filer) og `node --check`-ren.

## 7.65.3 — 2026-11-09

**Dokumentations-patch: §8 pkt. 8 og changelog.**

### Ændret
- Kun versionsnummer og dokumentation; zip'en blev genopbygget fra den merged kilde, så den matcher træet.

## 7.65.2 — 2026-11-08

**Admin-UI: CSS og JS ud af `<head>` — 41,8 KB mindre pr. side.**

### Ændret
- Fire filer i `assets/` enqueues af `SGAP_Assets`: menu-assets overalt, side-assets kun på pluginets egne
  skærme (`is_plugin_screen()`), begge kun for `manage_options`. Versionen er filens mtime, så en
  CSS-rettelse ikke serveres fra cachen.
- UI: `:focus-visible` på alle kontroller, scrollbare tabeller under 782 px, ét-kolonne-grid og mindre
  padding på mobil, `prefers-reduced-motion` slukker animationer, og tal står i `tabular-nums`.

### Målt
- 36 nye smoke-checks i `plugins/tests/assets.php` (1 172 PASS / 0 FAIL).

## 7.65.1 — 2026-11-08

**Dokumentations-patch: roadmap-måling og tretten ejerpunkter navngivet.**

### Ændret
- Kun versionsnummer og dokumentation; ingen pris, produkt, gateway, zone, Complianz-indstilling eller
  kanal-token blev rørt.

## 7.65.0 — 2026-11-08

**Kø-siden viser sprog og kilde.**

### Tilføjet
- En `Language`-kolonne med sproget og original/translation samt en `Source`-kolonne, der linker en
  oversættelse til den kø-post den kom fra og viser dens titel; hver række har fået et id, så linket
  hopper direkte til originalen.
- Ét opslag med self-join på `source_id`; en slettet kilde viser sit id i stedet for et gæt, og titler
  escapes som alle andre felter.

### Målt
- 8 nye smoke-checks i `plugins/tests/queue-page.php` (1 128 → 1 136 PASS).
