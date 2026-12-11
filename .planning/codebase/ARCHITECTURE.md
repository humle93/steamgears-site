# Architecture

**Kortlagt:** 2026-12-11

**Kildebaseline:** `a601eb0049c1ed14cc5a8f5a8b301c5732903745` (`main`)

**Plugin i kilden:** `7.119.0`, aflæst i `plugins/steamgears-autopilot/steamgears-autopilot.php`.

Kortet beskriver kode og registrerede indgange ved denne baseline. Det bekræfter ikke, at samme version, indstillinger, tokens eller cronjob er aktive i produktion. Produktionsmålinger og projektprocenter hører til de daterede rapporter og `projektstatus.json`.

## Overordnet mønster

Repoet er et **plugin-, dokumentations- og kontrolrepo**, ikke en WordPress-installation. WordPress-kernen, databasen og uploads ligger på det enkelte site. Command Center er en separat applikation; dette repo indeholder dens WordPress-bro, ikke dens serverkode.

| Lag | Ansvar | Kildeplacering |
| --- | --- | --- |
| Styring og kontrol | Beregnet projektstatus, GSD-arbejdsordre, test, release og driftsmålinger | `projektstatus.json`, `projektstatus.py`, `tools/`, `.planning/`, `.github/workflows/` |
| WordPress-applikation | AI-kladder, kø, kanalpublicering, SEO, admin og CC/MCP-adgang | `plugins/steamgears-autopilot/` |
| Site-tilpasninger | Separat deploybare mu-plugins, CSS og skabelonmateriale | `wordpress/mu-plugins/`, `mu-plugins/`, `css/`, `deploy/` |
| Dokumentation og evidens | Roadmaps, beslutninger, indhold, daterede målinger og PDF-eksporter | `docs/`, `reports/`, `knowledge_base/` |

## Bootstrap og livscyklus

Indgangspunktet er `plugins/steamgears-autopilot/steamgears-autopilot.php`. Det afviser direkte adgang uden `ABSPATH`, stopper en ekstra indlæst kopi med `SGAP_VERSION`-guard, definerer `SGAP_VERSION`, `SGAP_FILE` og `SGAP_PATH` og indlæser de 66 filer i `includes/` med eksplicitte `require_once`.

Initialisering er **fordelt**: hovedfilen kalder mange klassers `::init()`, mens bl.a. `includes/core.php`, `includes/assets.php`, `includes/command-center.php` og `includes/cc-pair.php` også registrerer hooks ved indlæsning. Ved ændring af bootstrap skal både hovedfilen og de berørte filers slutninger derfor læses.

- `SGAP_Install` i `includes/core.php` registrerer activation/deactivation-hooks. `maybe_upgrade()` kører på WordPress `init` med prioritet 5 og kalder `install()`, hvis den gemte `sgap_version` afviger fra kilden.
- `install()` bruger `dbDelta`, opretter standardindstillinger, rydder gamle cron-hooks, registrerer de tilbagevendende jobs og fornyer rewrite-regler. Det er runtime-adfærd ved aktivering/opgradering, ikke noget en ændring i dette Git-repo udfører.
- `modules/cirla/class-cirla.php` indlæses kun ved `sgap_cirla_enabled === 'yes'`. Admin-klassen indlæses desuden kun i admin. Et slukket modul registrerer dermed ikke sine abilities eller sit cronjob gennem denne bootstrap.
- `uninstall.php` er en separat, destruktiv slettevej ved WordPress' **Delete**, med `WP_UNINSTALL_PLUGIN`-guard. Den rydder de oplistede tabeller, plugin-options/transients, `_sgap_`-postmeta og jobs; deaktivering bevarer data.

Filnavne uden fuld sti i plugin-afsnittene nedenfor er relative til `plugins/steamgears-autopilot/`.

## Admin og UI: P46 i 7.119.0

| Del | Implementering | Adfærd i kilden |
| --- | --- | --- |
| WordPress-menu | `includes/core.php` → `SGAP_Admin::menu()`; `includes/admin-menu.php` → `SGAP_Menu::tidy()` | Menuen viser **Status** og **Settings**. Andre registrerede sider får CSS-klassen `sgap-menu-hidden`; de afregistreres ikke. Setup-guiden kan forblive synlig med sin ufærdig-badge. |
| Status | `SGAP_Admin::dashboard()` i `includes/core.php` | Viser autopilot/full-auto, publiceringsmåde, AI-nøgletest, opmærksomhedspunkter og 30-dages publiceringer/klik. Linker til System. |
| System | `SGAP_Admin::system()` i `includes/core.php` | Samler manuelle kørsler, chat, kampagner, coach, diagnostik, joboversigt, kanaler, opdatering og CC-forbindelse på `sgap-system`. |
| Settings | `includes/setup.php` → `SGAP_Setup::TABS` og `settings_page()` | Fanerne er Basics, Keys, Schedule & limits, AI, Publishing, Evergreen, Automation, MCP access og Forum & Reddit. Secrets vises kun under Keys. |
| Formularlagring | `includes/core.php` → `SGAP_Settings::only_posted()` | Filtrerer `allowed_options`, så `options.php` kun gemmer felter, formularen faktisk sendte. Skjulte/udeladte indstillinger nulstilles derfor ikke ved et normalt Settings-save. |
| Fælles navigation | `includes/admin-ui.php` → `SGAP_UI::navigation()` | Genveje til Status, Settings og System bevarer eksisterende admin-URL'er. Et gammelt `sgap-etsy`-bogmærke omdirigeres til Status af `redirect_legacy()`. |
| Assets | `includes/assets.php` → `SGAP_Assets` | `assets/menu.css` indlæses i admin for `manage_options`; `assets/admin.css` og `admin.js` kun på plugin-skærme. `assets/status.css` tilføjes kun på Status/Settings. Side-JS ligger under `assets/pages/`. Der er ikke længere en `assets/menu.js`. |

Økonomi-/butiksvisninger er fjernet fra den almindelige brugerflade, men nogle historiske datafelter, tabellen `sgap_etsy_orders`, REST-ruten `/etsy/orders` og snapshot-felter findes stadig af hensyn til kontrakter. Et skjult menupunkt er ikke i sig selv en adgangsbegrænsning; WordPress' capabilities og handlernes kontroller afgør adgangen.

## Domænelag og data

**Kernen** i `includes/core.php` rummer `SGAP_Settings`, `SGAP_Queue`, `SGAP_REST`, `SGAP_Tracking`, statistik/læring, installation og de fælles admin-sider. Den store fil er en fælles afhængighed, ikke kun bootstrap.

`SGAP_Install::TABLES` oplister ti tabeller med WordPress' aktuelle `$wpdb->prefix`:

| Data | Tabeller / lagring |
| --- | --- |
| Genererede kladder og publiceringskø | `sgap_ai_drafts`, `sgap_queue` |
| Hændelser og publiceringsjournal | `sgap_events`, `sgap_publish_log` |
| Genbrug, stopregler og læring | `sgap_reposts`, `sgap_suppression`, `sgap_learning`, `sgap_cro` |
| Reddit og historisk ordreimport | `sgap_reddit_posts`, `sgap_etsy_orders` |
| Settings og forbindelser | WordPress options; bl.a. `sgap_cc_link`, `sgap_cc_seen`, `sgap_cc_operations`, `sgap_niche_runs` og `sgap_niche_design` |
| Indhold og tilstand | WordPress posts/terms, `_sgap_`-postmeta, brugerens chatmetadata samt transients til cache og kortvarige resultater |

### AI og generering

`includes/generator.php` indeholder både providerfacaden `SGAP_AI` og batchstyringen `SGAP_Generator`. `SGAP_AI::chat_completions()` vælger OpenRouter via `includes/openrouter-free.php` eller MWAPI via `includes/mwapi.php`; provider-valget afhænger af indstillinger og konfiguration. At klienten findes i koden er ikke dokumentation for en fungerende nøgle.

1. `SGAP_Generator::pick()` tager CC-prioriteter fra `SGAP_Priorities` og øvrige relevante posts/pages med hensyn til cooldown.
2. `write_for()` kalder `SGAP_AI::generate()` med kildeindhold; prompts kan bruge siteprofilen og coachens målte kontekst fra `includes/site.php` og `includes/coach.php`.
3. `SGAP_Editor::review()` i `includes/editor.php` bedømmer resultatet, når editoren er aktiveret. Kladden gemmes i `sgap_ai_drafts`; afviste resultater får `rejected`, øvrige starter som `pending`.
4. Kun hvis Full Auto er aktiv, og verdict er `approve`, kalder denne vej `SGAP_Queue::from_draft()`. Ellers kræves en senere godkendelse.
5. Kredit-/nøglefejl klassificeres af `stop_reason()` og stopper batchen. `SGAP_Auto::promote_new()` i `includes/automation.php` bevarer de ventende indholds-ID'er ved sådan et stop.

`includes/campaign-agent.php` skriver kampagnekladder som `pending`; Cirla har sin egen begrænsede modulvej. Content Studio (`includes/studio.php`), site-SEO (`includes/site-seo.php`), meta-audit (`includes/meta-audit.php`) og chat/tool-loop (`includes/chat.php`) er særskilte indgange til beslægtede services. Derfor må en egenskab ved kampagnekladder ikke overføres til al publicering: systemet har også eksplicit Full Auto og artikelpubliceringsindstillinger.

### Kø og kanalpublicering

`SGAP_Queue` tager imod manuelt indhold og godkendte kladder. `includes/quality.php`, `preflight.php`, `blackout.php` og `duplicate.php` fordeler kontrol af indhold, kanalformat, tidsvinduer og dubletter. Kørsel afhænger desuden af autopilot-indstillingen, stille timer, dagligt loft og batchstørrelse.

- `includes/direct.php` vælger en direkte kanalimplementering. Der er moduler for Facebook, Instagram, Pinterest, Threads, X/Twitter, LinkedIn, Bluesky, Mastodon og Telegram. I ren `direct`-tilstand er Publer ikke fallback.
- `includes/publer.php` og `includes/rss.php` håndterer henholdsvis API- og RSS-vejen. En køpost markeret `published` med `external_id = rss` betyder **frigivet til feed**, ikke bekræftet publiceret på det sociale netværk; `SGAP_UI::queue_status()` viser dette særskilt.
- `SGAP_Direct::finish()` skelner mellem en sikker afvisning og et usikkert udfald. Et tabt svar eller serverproblem må ikke automatisk sende samme opslag igen som ved en almindelig, sikker afvisning.
- `includes/engagement.php`, `channel-health.php` og de enkelte kanalmoduler læser resultater. `includes/audit.php` og `alerts.php` gemmer/viser fejl. Gemte kontooplysninger dokumenterer ikke i sig selv en ekstern platforms publiceringsrettigheder.

## Command Center, REST og MCP: P47

`SGAP_REST::NS` er `sgap/v1`. De grundlæggende ruter ligger i `includes/core.php`; flere moduler registrerer egne ruter på `rest_api_init`. Broens normale serverretning er **Command Center → WordPress**. SSO-knappen sender brugerens browser til Command Center og er en separat strøm.

| Kontrakt | Kilde | Relevant afgrænsning |
| --- | --- | --- |
| `/snapshot`, `/drafts`, `/queue` m.fl. | `includes/core.php` → `SGAP_REST` | De almindelige administrationsruter kræver `manage_options`. Snapshot inkluderer `site_url` og requestens `X-Request-Id` som `request_id`. |
| `POST /pair`, `POST /unpair` | `includes/cc-pair.php` | Pairing bruger en 15-minutters engangskode og kræver sikker transport (lokal udvikling undtaget). En indløst kode opretter et application password til den administrator, der lavede koden. Unpair kræver login + `manage_options` og rydder den tilhørende forbindelse. |
| `POST /cc-link` og admin-login | `includes/command-center.php` | CC gemmer URL og fælles secret. Admin-post-handleren kræver capability + nonce og udsteder en 60-sekunders HMAC-SHA256-billet med `jti`; browseren omdirigeres med HTTP 303. Modtagerens billet-/replaykontrol ligger i det separate CC-repo. |
| `GET /operations/{op_id}` | `includes/operations.php` | Læser gemte operationsresultater; tillader `manage_options` **eller** `edit_posts`. Loggen i en ikke-autoloaded option er begrænset til 100 entries og syv dage. Den er ikke en baggrundsarbejder. |
| `POST /niche`, `POST /niche/rollback`, `GET /niche/runs` | `includes/niche-deploy.php` | Kræver `manage_options`. Understøtter preview med `apply=false`, WordPress-kategorier, tillidssider som `draft`, designdata og afgrænset rollback. `X-Op-Id` kan genafspille et færdigt resultat. |
| `manage-plugin`-ability | `includes/admin-tools.php` | Pluginadministration med `slug`-/`op_id`-understøttelse og gemte resultater via `SGAP_Operations`. Dette er en ability, ikke en ny `/manage-plugin`-rute i `SGAP_REST`. |
| Prioriteter og deployønsker | `includes/priorities.php`, `includes/deploy-requests.php` | CC kan levere prioriteter og hente/behandle site-oprettede ønsker; serverens videre behandling ligger uden for dette repo. |

WordPress Abilities registreres gennem `includes/abilities.php` og funktionsmodulerne. `includes/mcp-tools.php` eksponerer yderligere WordPress-værktøjer; `includes/mcp-auth.php` og `includes/ai-access.php` håndterer tilknyttede adgangsveje. Registration, rettighedskontrol og en eksternt fungerende MCP-session er tre forskellige forhold. En WordPress-installation uden Abilities API får ikke denne flade blot ved, at PHP-filerne er indlæst.

## Scheduling og eksterne driftsjob

`includes/scheduler.php` er adapteren `SGAP_Scheduler`. Hvis Action Scheduler allerede er tilgængelig, bruges gruppen `sgap`; ellers bruges WordPress cron. Action Scheduler bundtes ikke som en separat afhængighed her. `SGAP_SCHEDULER_WP_CRON` eller filteret `sgap_scheduler_action_scheduler` kan tvinge WP-Cron.

`SGAP_Install` registrerer bl.a. publicering hvert 15. minut, daglig generering/cleanup/evergreen og MCP-fornyelse hvert 30. minut. `includes/automation.php` tilføjer sundhedskontrol, artikler, rapportering og promovering af nyt indhold. Flere kanaler har egne jobs. Et registreret hook er ikke bevis for rettidig udførelse; den faktiske backend og tidsforsinkelse skal måles på sitet.

`wordpress/mu-plugins/sgap-cron-kicker.php` og `.github/workflows/cron-tick.yml` er separate driftskomponenter. GitHub-workflows for status, backup og Novamira-fornyelse kører uden for pluginprocessen og er afhængige af deres egne credentials og runneradgang.

## Tværgående kontrakter og grænser

- **Settings og secrets:** `SGAP_Settings::SECRET_KEYS` bestemmer secretfelterne. Koden støtter `SGAP_<KEY>`-konstanter og holder secretoptions uden for autoload, hvor WordPress tilbyder den relevante funktion; normale skriveveje bruger også `autoload=false`. Det er ikke kryptering af databasen. Snapshot/UI viser afledt status frem for secretværdier.
- **Adgang:** Capability-/noncekontrol findes på handlerniveau. Der er bevidste afvigelser fra `manage_options`, eksempelvis den kodebaserede pairing og læsning af operationsresultater. Ingen generel påstand om, at alle ruter er administratorruter, er dækkende.
- **Release:** `tools/release.py` bygger den distribuerbare pluginmappe; `.github/workflows/release.yml` publicerer release-artifacts. `includes/updater.php` læser GitHub Releases og kontrollerer SHA-256 før installation. Et Git-push installerer ikke pluginversionen på WordPress-sites.
- **Status:** `projektstatus.json` er kilde til beregnede procenter; `projektstatus.py` ejer de genererede `AUTO:`-blokke. Dette kodekort ændrer hverken dem, live-status eller roadmapens færdiggørelsesgrad.

*Metode: statisk læsning af bootstrap, hooks, serviceklasser, UI, datalagring og CC-kontrakter ved den angivne Git-baseline; ingen produktionskald i dette kortlægningspas.*
