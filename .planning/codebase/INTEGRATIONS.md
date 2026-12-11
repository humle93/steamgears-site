---
last_mapped_commit: a601eb0049c1ed14cc5a8f5a8b301c5732903745
last_mapped_at: 2026-12-11
---
# External Integrations

**Analysedato:** 2026-12-11

_Eksterne API'er, udgivelseskanaler, WordPress-integrationer og driftsforbindelser for `steamgears-site` og pluginnet `Steamgears Autopilot` `7.119.0`._

## AI-udbydere og søgedata

**OpenRouter — gratis model-rotation & nøgletest (`P40` lukket live 10/12 + `P45` `7.118.0`, `includes/openrouter-free.php`):**
- Endpoints: `GET https://openrouter.ai/api/v1/models` (12 t transient `sgap_openrouter_free_models`), `POST https://openrouter.ai/api/v1/chat/completions`, samt `GET https://openrouter.ai/api/v1/key` (`SGAP_OpenRouter::check()`, tilføjet i `7.118.0`).
- Godkendelse: `openrouter_api_key` (`SGAP_Settings::SECRET_KEYS`, `Bearer`-header via `SGAP_AI::bearer()`).
- Adfærd: filtrerer modeller med `:free` og `pricing.prompt == 0` / `pricing.completion == 0`, sætter `openrouter/free` sidst, roterer via `sgap_openrouter_next`, sætter fejlede modeller (402/408/429/5xx/afvist `response_format`/tomt svar) i 10 min. karantæne (`sgap_openrouter_cooldown`), max `4` forsøg pr. kald; `401`/`403` stopper straks (føder `P38`/`P42` nøglestop).
- Routing & live-måling: standard i `SGAP_AI::provider()` når `openrouter_api_key` er sat og `ai_text_provider !== 'mwapi'`. **Målt live 10/12 på `steamgears.eu` (`7.115.0`):** `13` gratis `:free`-modeller i kataloget, `4` tomme svar lagt i karantæne, efterfølgende kald svarede `HTTP 200` `"Brass"` på `nvidia/nemotron-3-ultra-550b-a55b:free` (`cost: 0`). Fra `7.118.0` (`P45`) router `SGAP_KeyCheck::check_ai()` til `SGAP_OpenRouter::check()` (afventer live-installation på site).

**MWAPI (`includes/mwapi.php`, `P26`, `7.97.0`/`7.98.0`):**
- Endpoint: `https://api.mwapi.dev/v1` (`/models`, `/chat/completions`, `/images/generations`).
- Godkendelse: `mwapi_api_key` (`Bearer`-header). Bruges altid til billeder (`SGAP_MWAPI::image()`) og til tekst når `ai_text_provider = 'mwapi'` eller `openrouter_api_key` er tom (`SGAP_KeyCheck::check_ai()` tester da `SGAP_MWAPI::check()`).

**SerpApi (`includes/studio.php` `SGAP_Research`) & Google Gemini (`seo_agent.py`):**
- `https://serpapi.com/search.json` (ugentlig transient-cache `sgap_serp_*`, `serpapi_key`).
- `seo_agent.py` kalder Gemini API via `GEMINI_API_KEY` i `.github/workflows/seo_audit.yml`.

## Sociale medier og distributionskanaler (`11` i `SGAP_Channel_Setup`, `9` direkte i `SGAP_Direct`)

| Kanal / tjeneste | Fil i plugin | Tilstand og funktion | Status / gate |
| --- | --- | --- | --- |
| **Publer** | `includes/publer.php`, `includes/rss.php` | API-tilstand (`api.publer.com`) eller RSS-feeds (`/wp-json/sgap/v1/feed/<kanal>` + `SGAP_RSS::health()`) | Ejerens konto / Publer-feeds |
| **Direct Routing** | `includes/direct.php`, `includes/channel-setup.php`, `includes/social-card.php` | `SGAP_Direct` for `9` direkte kanaler + ægte `verify()` på alle `11` i `SGAP_Channel_Setup`, `apply_preset()` for `4` domæner, lokale GD social-kort (`1080×1350` IG, `1000×1500` Pinterest) og `auto_indexnow` (`P44`, `7.117.0`) | Smoke-testet (`channel-setup-all.php`); `P44` live på 4 sites udestår |
| **Facebook Page** | `includes/facebook.php` | Graph API `v21.0` (`facebook_page_id`, `facebook_access_token`, `facebook_direct`), insights + kommentarer + `verify()` | E2E (`wp_channels_e2e.py`); mangler live-token |
| **Instagram** | `includes/instagram.php`, `includes/ig-image.php` | Graph API (`graph.instagram.com` / `graph.facebook.com`), `DIRECT_MAP` (`sgap_instagram_direct_map`), JPEG-konvertering + formatkontrol + `verify()` | E2E (`wp_direct_e2e.py`); mangler live-token |
| **Pinterest** | `includes/pinterest.php`, `tools/pinterest_connect.py` | API `v5` (`/pins`, `/boards`, Pin Analytics), direkte nøglekort (legacy `pinterest_token_source` fjernet i `7.117.0`), `verify()` | E2E (`wp_channels_e2e.py`); mangler `boards:read` |
| **Threads (`7.117.0`)** | `includes/threads.php` | Meta Threads Graph API (`graph.threads.net/v1.0`), tekst/billede-containers + `verify()` | Smoke-testet; mangler live-token (`P44`) |
| **X / Twitter (`7.117.0`)** | `includes/twitter.php` | X API v2 (`api.x.com/2`) med `25` tegns link-budget i `280`-tegns grænse + `verify()` | Smoke-testet; mangler live-token (`P44`) |
| **LinkedIn (`7.117.0`)** | `includes/linkedin.php` | `api.linkedin.com/v2` `ugcPosts` (`X-Restli-Protocol-Version: 2.0.0`, `urn:li:person:`) + `verify()` | Smoke-testet; mangler live-token (`P44`) |
| **Bluesky** | `includes/bluesky.php` | AT Protocol session + app password (`sgap_bluesky_session`) + `verify()` | Smoke-testet; mangler live-nøgle |
| **Mastodon** | `includes/mastodon.php` | Instans-specifikt REST API (`mastodon_instance`, `mastodon_token`) + `verify()` | Smoke-testet; mangler live-nøgle |
| **Telegram** | `includes/telegram.php` | Bot API (`telegram_bot_token`, `telegram_chat_id`) + `verify()` | Smoke-testet; mangler live-nøgle |
| **Reddit** | `includes/reddit.php`, `includes/forum.php` | OAuth (`client_credentials`, `password`, roterende `refresh_token`), `sgap_reddit_posts`-kø, subreddit-radar + `verify()` | `96,7 %` (`F6` `0,1 d` afventer script-app) |

## Command Center-broen (envejs mod WordPress + SSO-billet)

Pluginnet kalder **aldrig** Command Center af egen drift; Command Center poller pluginnets REST-ruter med applikationsadgangskode og `X-Command-Center`-header:

- **Parring (`includes/cc-pair.php`, `P24`):** Admin genererer engangskode → CC kalder `POST /sgap/v1/pair` → modtager 24-tegns WP application password (`wp_pair_e2e.py` 6/6 PASS).
- **Snapshot (`includes/core.php`):** `GET /sgap/v1/snapshot` leverer status, kø, kanaler, `command_center.sso`, `cc_keywords`, `priorities`.
- **Søgeord og prioriteter (`includes/keywords.php`, `includes/priorities.php`):** `POST /sgap/v1/keywords` (`P18`), `POST /sgap/v1/priorities` (`P9.8` afventer live CC-poll `0,05 d`).
- **Deploy-requests (`includes/deploy-requests.php`, `P33`):** `GET /sgap/v1/deploy-requests`, `POST /sgap/v1/deploy-requests/{id}` (`wp_deploy_requests_e2e.py` 22/22 PASS; mangler `0,01 d` live CC-poll).
- **SSO & direkte nøgle-knap (`includes/command-center.php`, `P10` & `P41` `7.115.0`):** CC registrerer `url` + `secret` via `POST /sgap/v1/cc-link`. Dashboard-knapperne *Log ind i Command Center* og *Command Center keys* (`name="to" value="forbindelser"`) poster med admin-nonce til `admin-post.php?action=sgap_cc_login`, som udsteder 60 s HMAC-SHA256-billet (`jti` 128-bit) til `{cc}/cc-sso?t=<billet>(&to=forbindelser)` (fallback link: `{cc}/?tab=moduler#forbindelser`). **Live-klik mod CC `7.98+` udestår (`P41`: `0,075/0,1 d`).**

## WordPress, SEO, MCP og hosting

- **Rank Math SEO & Yoast (`includes/site-seo.php`, `includes/studio.php`, `includes/meta-audit.php`):** Læser/skriver `rank_math_title`, `rank_math_description`, `rank_math_focus_keyword` (samt Yoast-tilsvarende og forside-metadata `7.109.0`). Verificeret E2E mod **Rank Math SEO 1.0.284** (`tools/wp_meta_fit_e2e.py`, 18/18 PASS).
- **MCP-flader (`includes/mcp-auth.php`, `includes/mcp-tools.php`, `includes/abilities.php`, `includes/ai-access.php`):**
  - AI Engine (`/wp-json/mcp/v1/http`) og Novamira OAuth (`/wp-json/mcp/novamira-oauth`).
  - `SGAP_AI_Access` udsteder applikationsadgangskode og OpenAPI-skema (`GET /sgap/v1/openapi`) til ChatGPT Actions.
  - `wordpress/mu-plugins/sgap-mcp-schema-fix.php` og `aimlapi-tool-schema-sanitizer.php` normaliserer JSON-skemaer.
- **Simply.com & GitHub Actions:**
  - `novamira-keepalive.yml`: roterer Novamira-token dagligt kl. 03 og skriver `reports/live-tilstand-<dato>.md/.json`.
  - `backup-doelse.yml` + `tools/db_drill_ci.py`: MySQL-backup/restore-øvelse over TCP (kræver 4 `DB_*`-secrets).
  - `release.yml`: bygger zip + `.sha256` til GitHub Releases.

## Aktuelle grænseflader

- Command Center kan hente operationsstatus og kalde niche- og unpair-ruterne. Koden ligger i `includes/operations.php`, `includes/niche-deploy.php` og `includes/cc-pair.php`.
- Novamira CLI `1.4.0` gennemførte device-login og et læsekald i Codex Cloud den 11. december. Adgangen er lokal for den autoriserede instans.
- Backupworkflowets kørsel den 11. december sprang databaseøvelsen over, fordi workflowet manglede databaseoplysninger.

---

*Integrationsanalyse: 2026-12-11 · plugin 7.119.0*
