---
last_mapped_commit: 9fd68aed8a25747b0d008d2ed129da877f8b61d7
last_mapped_at: 2026-12-13
---
# Eksterne integrationer

**Analysis Date:** 2026-12-13

Stier under `includes/` er relative til `plugins/steamgears-autopilot/`. Kortet beskriver integrationskoden i **7.119.4**. Aktiv version, rettigheder og kontoopsætning varierer mellem WordPress-installationerne.

## API'er og eksterne tjenester

| Tjeneste | Klient | Anvendelse og adgang |
| --- | --- | --- |
| OpenRouter | `includes/openrouter-free.php`, `includes/generator.php`, `includes/keycheck.php` | Tekst via gratis modelrotation, transient-cache af modelkatalog og cooldown ved providerfejl. Bruges ved sat `openrouter_api_key`, medmindre MWAPI er valgt eksplicit. Nøgletjek bruger providerens key-endpoint. |
| MWAPI | `includes/mwapi.php`, `includes/generator.php` | Katalog, chat completions og billedgenerering. `mwapi_api_key` bruges som bearer. Billedgenerering bruger MWAPI, og tekst kan vælges til. |
| SerpApi | `includes/studio.php` | Søgeresearch med `serpapi_key` og cache af resultater. |
| Gemini | `seo_agent.py`, `.github/workflows/seo_audit.yml` | Separat Python-SEO-agent via `GEMINI_API_KEY`. |
| Publer | `includes/publer.php`, `includes/rss.php` | API-publicering via workspace og nøgle eller læsning af kanalspecifikke RSS-feeds. |
| Facebook Page, Instagram og Threads | `includes/facebook.php`, `includes/instagram.php`, `includes/threads.php` | Meta-API'er til publicering og relevante kanaldata. Identitet, tokens og scopes er kanalafhængige. Instagram har billednormalisering i `includes/ig-image.php`. |
| Pinterest | `includes/pinterest.php`, `tools/pinterest_connect.py`, `.github/workflows/niche-scan.yml` | Pin-publicering, boards, analytics og en separat CI-scanning. Pluginets OAuth-forbindelse har Sandbox/Production, boardvælger, test-pin og frakobling. Den roterer tokenpar og forsøger en almindelig pin-401 igen efter refresh. Scopefejl og live-adgang vurderes separat. |
| X, LinkedIn, Bluesky, Mastodon og Telegram | `includes/twitter.php`, `includes/linkedin.php`, `includes/bluesky.php`, `includes/mastodon.php`, `includes/telegram.php` | Direkte adaptere med kanalens adgangsform, herunder bearer, instanstoken, app-adgangskode eller bot-token. Routing og opsætning ligger i `includes/direct.php` og `includes/channel-setup.php`. |
| Reddit | `includes/reddit.php`, `includes/forum.php` | OAuth, publiceringskø og subreddit-radar. Eksisterende plan angiver script-app eller valg af manuel rute som driftsbeslutning. Se `.planning/STATE.md`. |
| Rank Math og Yoast | `includes/site-seo.php`, `includes/meta-audit.php`, `includes/studio.php` | WordPress-integration til titler, beskrivelser, søgeord og relevante forsidefelter. `tools/wp_meta_fit_e2e.py` og `tools/wp_blog_home_meta_e2e.py` dækker Rank Math-fladen i lokalt WordPress. |
| Simply.com | `docs/mcp-auth.md`, `docs/agent-profil.md` | Hosting og separat OAuth-connector til hostfunktioner som DNS, databaser og logs. |

**Command Center** ligger uden for dette repository. WordPress-siden af kontrakten ligger i `includes/core.php`, `includes/cc-pair.php`, `includes/command-center.php`, `includes/keywords.php`, `includes/priorities.php`, `includes/deploy-requests.php`, `includes/operations.php` og `includes/niche-deploy.php`. Command Center poller `sgap/v1` med WordPress Application Password. Site-snapshot, prioriteter, deploy-requests og operationer er REST-kontrakter. Niche-ruter understøtter dry-run, draft-first, idempotens og rollback. Admin kan åbne Command Center via en tidsbegrænset HMAC-signeret SSO-billet.

## Dataopbevaring

- **MySQL under WordPress** nås via `$wpdb` og WordPress Options API. `includes/core.php` installerer egne tabeller via `dbDelta()` for kø, publiceringslog, events, AI-kladder og øvrige pluginregistreringer. `includes/operations.php` og `includes/niche-deploy.php` gemmer afgrænsede operations- og kørselslogs i options.
- **WordPress Media Library** opbevarer medie- og vedhæftningsobjekter. `includes/ig-image.php` og `includes/social-card.php` håndterer lokale afledte billeder før distribution.
- **Repository-filer** indeholder status, historik, rapporter og dokumenter. `projektstatus.py` læser og skriver atomisk omkring `projektstatus.json`. Backupøvelsernes historik ligger i `reports/db-drill-history.json`.
- **Transients og options** bruges til bl.a. Pinterest-boardlisten, OpenRouter-katalog og SerpApi-cache. WordPress-cache er et eksternt driftslag. Plugin-opdateringskortets statuscache testes særskilt i `plugins/tests/updater_cache.php`.

## Godkendelse og identitet

- **WordPress** håndhæver capabilities og admin-nonces på brugerhandlinger. REST og Command Center bruger capabilities og Application Passwords, med HTTPS-krav på de relevante parring- og tilbagekaldsruter. Se `includes/core.php`, `includes/cc-pair.php` og `includes/command-center.php`.
- **MCP** bruger AI Engine (`/wp-json/mcp/v1/http`) og Novamira OAuth (`/wp-json/mcp/novamira-oauth`). Opsætning og runtime-forskelle står i `docs/mcp-auth.md`, `tools/mcp_oauth.py`, `tools/mcp_rest.py` og `tools/mcp_keepalive.py`. `includes/ai-access.php` håndterer Application Password og OpenAPI for Actions. `includes/mcp-tools.php` og mu-plugins under `wordpress/mu-plugins/` tilpasser værktøjer og skemaer.
- **Pinterest OAuth** bruger administratorbundet state, dynamisk callback og separat valg af API-miljø. Et miljøskift rydder providerens gemte verdicts, boardcache og valgte board. Settings-formularen synkroniserer boardet med de særskilte OAuth-kontroller. Se `includes/pinterest.php` og `plugins/steamgears-autopilot/CHANGELOG.md`.

## Overvågning og observability

- Pluginets status og diagnoser bruger `includes/audit.php`, `includes/diagnostics.php`, `includes/php-fatals.php`, `includes/channel-health.php` og `includes/alerts.php`. Kanalstatus skal måles separat fra adapterens tilstedeværelse i kildekoden.
- `.github/workflows/novamira-keepalive.yml` og `tools/live_state.py` kontrollerer OAuth og måler live-tilstand. `reports/novamira-keepalive-status.json` holder seneste keep-alive-status. `tools/fejlscan.py` og `tools/natlige-vaern.sh` dækker repository-kontroller.
- Databaseøvelsen kører via autoriseret MCP (`tools/wp_db_drill.py`) eller fra GitHub Actions over TCP (`tools/db_drill_ci.py`). `tools/db_drill_check.py` tjekker seneste verificerede resultat, alder, paritet og RTO.

## CI/CD og deploy

- WordPress, MySQL og hosting ligger hos Simply.com. Repoet leverer plugin-kilde, deploybare assets og driftsværktøjer. Siteændringer udføres over de autoriserede flader i `docs/mcp-auth.md`.
- `.github/workflows/plugin-ci.yml` kører PHP-lint, smoke, WordPress/MySQL-integration og pakkevalidering. `.github/workflows/release.yml` udgiver taggede ZIP-artefakter og `.sha256` til GitHub Releases. WordPress-pluginets updater verificerer checksummen via `includes/updater.php`.
- `.github/workflows/projektstatus.yml`, `.github/workflows/natlig-push.yml`, `.github/workflows/niche-scan.yml`, `.github/workflows/novamira-keepalive.yml` og `.github/workflows/backup-doelse.yml` dækker den planlagte drift.

## Miljøkonfiguration

- CI forventer kun de secrets, der bruges af det enkelte job. Novamira keep-alive læser `NOVAMIRA_REFRESH_TOKEN` og bruger separat Secrets-adgang til rotation. DB-øvelsen over TCP bruger `DB_HOST`, `DB_NAME`, `DB_USER` og `DB_PASSWORD` med valgfrie `DB_PORT` og `DB_PREFIX`. SEO- og Pinterest-jobs har egne credential-inputs i workflowfilerne.
- Lokal opsætning findes som navne og forklaringer i `.env.example` og `docs/mcp-auth.md`. WordPress kan læse integrationsnøgler via ikke-autoloadede secrets-options eller `SGAP_*`-konstanter. OAuth-persistens og CI-secrets opbevares uden for trackede filer.

## Webhooks og callbacks

- **Indgående**: Pinterest callback håndteres af `admin-post.php?action=sgap_pinterest_oauth` i `includes/pinterest.php`. `sgap/v1` håndterer Command Center og andre autoriserede REST-kald. RSS læses af Publer via feed-ruterne i `includes/rss.php`.
- **Udgående**: distributionsadapterne sender HTTP-kald til de valgte platforme. WordPress-admin initierer Command Center SSO via en browser-redirect. CI fornyer OAuth og måler availability via de respektive workflows.

*Integration audit: 2026-12-13*
