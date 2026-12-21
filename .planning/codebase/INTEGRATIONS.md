---
last_mapped_commit: bee43bd949343e5bfb1b71a9f047430b46403b9a
last_mapped_at: 2026-12-21
---
# Eksterne integrationer

**Analysis Date:** 2026-12-21

Produktionsintegrationerne ligger primært i `plugins/steamgears-autopilot/includes/`.
Kald går normalt gennem WordPress `wp_remote_*`; credentials er WordPress-options,
OAuth tokens/transients eller GitHub Actions secrets. Et aktivt plugin/site kan være
konfigureret med færre kanaler end koden understøtter.

## Tjenester og API'er

| Tjeneste | Kode | Rolle og auth |
| --- | --- | --- |
| WordPress REST/Abilities | `includes/core.php`, `includes/abilities.php`, `includes/mcp-tools.php` | Site snapshot, kø, status, SEO, deploy/niche-operationer og AI-værktøjer under `sgap/v1`; WordPress capabilities, nonces og Application Passwords. |
| AI Engine/MCP | `includes/mcp-auth.php`, `includes/mcp-tools.php`, `wordpress/mu-plugins/sgap-mcp-schema-fix.php`, `.mcp.json` | MCP over `https://steamgears.eu/wp-json/mcp/v1/http`; Bearer-token. MU-plugins renser tool schemas for klientkompatibilitet. |
| Novamira MCP | `tools/mcp_oauth.py`, `tools/mcp_keepalive.py`, `.github/workflows/novamira-keepalive.yml` | OAuth-rute på WordPress (`/wp-json/mcp/novamira-oauth`), access-token ca. 3600 sekunder og roterende refresh-token; CI fornyer og gemmer ny secret. |
| Simply.com | `.mcp.json`, `docs/mcp-auth.md` | Separat `https://mcp.simply.com/v2` connector til host-/driftsfunktioner; credential leveres uden for repoet. |
| MWAPI | `includes/mwapi.php`, `includes/generator.php` | OpenAI-kompatibel tekst-/billedgateway på `https://api.mwapi.dev/v1`; Bearer/API key, modelkatalog cachet i transients. |
| OpenRouter | `includes/openrouter-free.php`, `includes/generator.php` | Tekstfallback/free-model rotation på `https://openrouter.ai/api/v1`; key-check, modelkatalog, cooldown og op til fire providerforsøg. |
| Gemini/Google AI Studio | `seo_agent.py`, `seo_harvester.py`, `.github/workflows/seo_audit.yml` | Separat Python-SEO-agent via `GEMINI_API_KEY`; kombineres med WordPress Application Password (`WP_USER`, `WP_APP_PASS`) for siteaudit. |
| SerpApi | `includes/studio.php` | Google keyword research via `https://serpapi.com/search.json`; `serpapi_key` i plugin-settings og resultater cachet. |
| Publer | `includes/publer.php`, `includes/rss.php`, `.mcp.json` | Publicering/workspace via Publer API/MCP og RSS feeds som `https://steamgears.eu/?sgap_feed=<channel>`; MCP bruger Bearer `PUBLER_API_KEY`, pluginet bruger separat Publer-setting. |
| Facebook/Instagram/Threads | `includes/facebook.php`, `includes/instagram.php`, `includes/threads.php`, `includes/ig-image.php` | Meta Graph/publiceringsflows, bearer/page- eller Instagram-token og user/account IDs; Instagram-billeder normaliseres lokalt før upload. Threads bruger `https://graph.threads.net/v1.0`. |
| Pinterest | `includes/pinterest.php`, `tools/pinterest_connect.py`, `.github/workflows/niche-scan.yml` | Pinterest v5 på production/sandbox; OAuth scopes for konto, boards og pins, refresh/access-token, board-cache og callback via `admin-post.php?action=sgap_pinterest_oauth`. CI scanner Pinterest Trends og roterer repository-secrets ved 401. |
| X | `includes/twitter.php` | X API v2 på `https://api.x.com/2` med bearer access token og username; aktiveres i direct publishing mode. |
| LinkedIn | `includes/linkedin.php` | LinkedIn API v2 med bearer token og author URN/account settings. |
| Bluesky | `includes/bluesky.php` | AT Protocol/XRPC via `https://bsky.social/xrpc/`; handle + app password opretter/cachet session. |
| Mastodon | `includes/mastodon.php` | Instansspecifik REST API; instans-URL og access token kommer fra kanalindstillinger. |
| Telegram | `includes/telegram.php` | Bot API på `https://api.telegram.org/`; bot token + chat ID, primært `sendMessage`. |
| YouTube | `includes/youtube.php` | Google OAuth2 (`accounts.google.com`, `oauth2.googleapis.com/token`) og YouTube Data/upload API; client ID/secret + refresh token, transient access token og resumable video upload. |
| Reddit | `includes/reddit.php`, `includes/forum.php` | Reddit OAuth (`www.reddit.com/api/v1/access_token`, `oauth.reddit.com`) til subreddit/forum-flow; app credentials og refresh/access-token er site-konfiguration. |
| GitHub Releases | `includes/updater.php`, `tools/release.py`, `.github/workflows/release.yml` | Plugin updater læser `api.github.com/repos/humle93/steamgears-site/releases/latest`, downloader versioneret ZIP og verificerer `.sha256`; GitHub Actions publicerer release assets med `GITHUB_TOKEN`. |
| IndexNow | `includes/mcp-tools.php` | Udvalgte publiceringsændringer sender URL-notifikation til `https://api.indexnow.org/indexnow`; site key-fil/URL kontrolleres som del af MCP-værktøjet. |

## Data og persistence

- WordPress MySQL er den primære produktionsdatabase. `$wpdb` og `dbDelta()` håndterer
  pluginets egne tabeller for kø, publiceringslog, events, AI-kladder og relaterede
  registreringer (`includes/core.php`). WordPress Options gemmer indstillinger,
  provider credentials, OAuth-state/refresh data og operations-/diagnostiklogs.
- WordPress transients bruges til kortlevende data som OAuth access tokens, provider-
  modelkataloger, cooldowns, SerpApi-resultater, Pinterest boards og updater-cache.
- WordPress Media Library og pluginets `sgap-cards`-upload bruges til genererede
  social/Instagram-billeder; eksterne kanaler får derefter en URL eller upload.
- Repoet er persistence for status, rapporter og driftsbevis. `projektstatus.json`,
  `reports/` og `knowledge_base/` opdateres af GitHub Actions; lokal runtime- og
  secretdata er ignoreret.

## Auth, callbacks og webhooks

- WordPress-admin bruger login-cookie, capability checks og nonces. REST-klienter
  bruger Application Passwords; Command Center-parring i `includes/cc-pair.php`
  opretter en engangs-/brændt parring og en særskilt Command Center Application
  Password over HTTPS.
- AI/MCP-adgang bruger Bearer tokens. `includes/ai-access.php` kan oprette en
  begrænset AI-bruger/Application Password, og `includes/mcp-tools.php` filtrerer
  secretfelter ud af tool-output.
- Pinterest- og YouTube-OAuth returnerer til WordPress `admin-post.php` actions
  (`sgap_pinterest_oauth` og `sgap_youtube_oauth`), med state/nonce og tokenudveksling.
- Der er ikke en generel indgående webhook-server i repoet. De vigtigste indgående
  HTTP-kontrakter er WordPress REST-ruter, MCP-ruter og OAuth callbacks. Udgående
  publicering sker via provider-API-kald; Publer kan scrape site-RSS.
- `https://steamgears.eu/wp-json/sgap/v1/tick` er et offentligt, rate-begrænset cron-
  kicker-endpoint. `.github/workflows/cron-tick.yml` kalder det hvert 15. minut,
  fordi hostingens `DISABLE_WP_CRON` og cache ellers kan holde Action Scheduler-køen
  stille.

## Database-/backupintegration

- `tools/wp_db_drill.py` kører en MySQL dump/restore-paritetsøvelse gennem den
  autoriserede site/MCP-vej og bruger `mysqldump`/`mysql` med midlertidig config.
- `tools/db_drill_ci.py` er den direkte CI-vej over TCP og bruger `DB_HOST`,
  `DB_NAME`, `DB_USER`, `DB_PASSWORD` samt valgfrie `DB_PORT`/`DB_PREFIX`.
  `.github/workflows/backup-doelse.yml` skriver resultatet til
  `reports/db-drill-history.json` og `tools/db_drill_check.py` håndhæver alder,
  paritet, oprydning og RTO-gate.

## Deployment og drift

- Simply.com hoster WordPress/MySQL, men dette repo deployer ikke automatisk hele
  sitet. Plugin-release er separat: manuel `release.yml` bygger deterministisk ZIP,
  checksummer den og opretter GitHub Release; WordPress updateren henter kun den
  publicerede release. MU-plugins/design assets installeres via den dokumenterede
  WordPress/MCP/admin-procedure.
- GitHub Actions er den eksterne driftsplatform for CI, release, statuscommit,
  natlig push, SEO-audit, cron-tick, Pinterest niche scan, Novamira token-keepalive,
  PDF-eksport og backupøvelse. Jobs bruger repository secrets/variables og skriver
  ikke credentials til tracked filer.
- Observation sker gennem pluginets status-/diagnostic-/health-flader
  (`includes/diagnostics.php`, `includes/channel-health.php`, `includes/audit.php`,
  `includes/php-fatals.php`) samt CI-rapporter i `reports/`. Workflowfiler skal
  læses som deklarerede flows; de beviser ikke alene at en ekstern credential eller
  integration aktuelt virker.

*Integration audit: 2026-12-21*
