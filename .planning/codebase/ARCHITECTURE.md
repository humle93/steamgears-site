<!-- refreshed: 2026-12-21 -->
# Architecture

**Analysis Date:** 2026-12-21

## System overview

`steamgears-site` is a WordPress-centered monorepo with three cooperating
surfaces:

1. The installer-ready `plugins/steamgears-autopilot/` plugin runs inside a
   WordPress site and owns the main application behavior.
2. `mu-plugins/` and `wordpress/mu-plugins/` contain independently deployable
   WordPress customizations for frontend presentation, hardening, forms,
   cron, SEO, and platform integration.
3. Repository-side Python, PHP, and shell tools, GitHub Actions, static HTML,
   CSS, JSON/CSV manifests, and documentation support content production,
   auditing, release packaging, and deployment.

The plugin declares version `7.120.9` in
`plugins/steamgears-autopilot/steamgears-autopilot.php`. WordPress core and its
database are external runtime dependencies; the repository contains the plugin
source and selected mu-plugin source rather than a complete WordPress install.

```text
WordPress request/admin/cron/REST/Abilities
                    │
                    ▼
       steamgears-autopilot.php bootstrap
                    │ require_once + ::init()
                    ▼
     SGAP_* application modules and hook handlers
        │             │              │
        │             │              ├── external APIs / providers
        │             ├── WP options, custom tables, transients, cron
        │             └── admin screens, REST, MCP, public routes
        ▼
   generated drafts → validated queue → channel publisher / RSS

Repository tools / GitHub Actions ──► audits, reports, release zip, checksum
Static HTML/CSS and deploy manifests ─► site content and niche operations
```

## Architectural patterns

### WordPress hook-driven modular monolith

The application is a collection of procedural helpers and static `SGAP_*`
classes rather than a framework with a dependency-injection container. The
bootstrap explicitly loads modules in dependency order and then calls their
`init()` methods. Modules register WordPress actions, filters, admin-post
handlers, AJAX handlers, cron callbacks, REST routes, or Abilities. Examples
include `SGAP_Generator::init()` in
`plugins/steamgears-autopilot/includes/generator.php` and
`SGAP_Menu::init()` in `plugins/steamgears-autopilot/includes/admin-menu.php`.

This gives each capability a recognizable file boundary while keeping runtime
composition controlled by WordPress hooks. A new plugin module must be loaded
from `plugins/steamgears-autopilot/steamgears-autopilot.php`; merely adding a
file under `includes/` does not activate it.

### Explicit adapter modules

External channel and provider behavior is isolated behind one module per
integration. Current channel examples include
`plugins/steamgears-autopilot/includes/publer.php`, `direct.php`, `rss.php`,
`facebook.php`, `instagram.php`, `pinterest.php`, `reddit.php`, `telegram.php`,
`threads.php`, `twitter.php`, and `youtube.php`. Most adapters expose
configuration checks, verification, publishing, and a transport seam such as
the static `$transport` callable used by tests.

AI access is similarly centralized in `SGAP_AI` in
`plugins/steamgears-autopilot/includes/generator.php`, with provider-specific
support in `mwapi.php` and `openrouter-free.php`. Callers should use the shared
routing/error behavior rather than constructing provider requests directly.

### WordPress as persistence and scheduling boundary

`SGAP_Install` in `plugins/steamgears-autopilot/includes/core.php` creates and
upgrades custom tables and defaults. Settings are stored as WordPress options;
queue, event, draft, learning, publish-log, and related records live in tables
whose names are prefixed through `$wpdb`. Transients are used for short-lived
remote data, OAuth state/tokens, caches, and update metadata.

`SGAP_Scheduler` in `plugins/steamgears-autopilot/includes/scheduler.php`
abstracts scheduling and prefers available Action Scheduler behavior while
retaining WP-Cron compatibility. The core declares hooks such as
`sgap_publish_tick`, `sgap_generate`, `sgap_daily_cleanup`, and
`sgap_evergreen`.

### Guarded mutation and capability boundaries

Admin mutations generally pass through nonce and capability checks. REST,
Abilities, MCP, and public routes have their own permission and validation
boundaries. `SGAP_Operations` in
`plugins/steamgears-autopilot/includes/operations.php` supplies operation
identity/idempotency behavior for Command Center-style mutations, while
`SGAP_Niche_Deploy` in `niche-deploy.php` keeps niche deployment in a
plan/draft-first flow.

Cross-cutting protections are implemented as hooks in modules such as
`wordpress/mu-plugins/sgap-hardening.php`,
`wordpress/mu-plugins/sga-payload-trim.php`, and
`wordpress/mu-plugins/sgap-queue-hygiene.php`, rather than as a separate
middleware framework.

## Layers and responsibilities

| Layer | Responsibility | Main locations |
| --- | --- | --- |
| Runtime bootstrap | Duplicate-load guard, constants, explicit module loading, conditional Cirla loading, `init()` calls | `plugins/steamgears-autopilot/steamgears-autopilot.php` |
| WordPress integration | Hooks, admin pages, AJAX, admin-post, REST routes, Abilities, MCP, permissions | `plugins/steamgears-autopilot/includes/core.php`, `admin-menu.php`, `abilities.php`, `mcp-tools.php`, `public-routes.php` |
| Domain/application flows | Generation, editing, quality, duplicate suppression, queueing, automation, engagement, SEO, diagnostics | `plugins/steamgears-autopilot/includes/` |
| Infrastructure/adapters | AI providers, social networks, Publer, RSS, OAuth, updater, Git/remote calls | `plugins/steamgears-autopilot/includes/{mwapi,openrouter-free,publer,direct,facebook,instagram,pinterest,reddit,telegram,threads,twitter,youtube,updater}.php` |
| Persistence/scheduling | Options, custom tables, transients, cron and scheduler abstraction | `plugins/steamgears-autopilot/includes/core.php`, `scheduler.php`, `automation.php` |
| Site extensions | Hardening, design system, inline CSS, lead form, OG images, cron kicker, robots and queue hygiene | `wordpress/mu-plugins/`, `mu-plugins/` |
| Repository operations | Release checks, E2E probes, deployment, SEO measurement, reports, database drills | `tools/`, `tools/deploy/`, `.github/workflows/` |
| Static/content artifacts | Static landing pages, style sheets, niche manifests, CSV imports, research and reports | `adsense-kopi/`, `ai-chat/`, `css/`, `deploy/nicher/`, `data/`, `docs/`, `reports/` |

## Primary data flows

### Content generation to publishing

1. A cron event or admin AJAX action enters `SGAP_Generator` in
   `plugins/steamgears-autopilot/includes/generator.php`.
2. The generator selects WordPress content/site context through `site.php`,
   priorities, evergreen rules, and duplicate/cooldown checks.
3. `SGAP_AI` routes the prompt to the configured provider through
   `mwapi.php` or `openrouter-free.php` and returns a draft/result. Credit,
   key, and stop conditions are surfaced rather than silently continuing.
4. `SGAP_Editor`, `SGAP_Quality`, and `SGAP_Preflight` apply editorial and
   channel checks. Draft-first flows may retain the result in the draft table
   until an explicit approval.
5. Queue operations in `core.php` persist scheduled rows, enforce duplicate and
   calendar rules, and claim work so overlapping cron requests do not publish
   the same row twice.
6. `SGAP_Auto`, `SGAP_Publer`, `SGAP_Direct`, or `SGAP_RSS` dispatches the row.
   Direct channel adapters compose platform-safe text and translate remote
   failures to `WP_Error` values.
7. Publish logs, events, audit data, alerts, and channel/engagement metrics are
   written back to WordPress tables/options for admin dashboards and coaching.

### Admin, REST, MCP, and Command Center

Admin screens are registered by `admin-menu.php` and rendered through
`admin-ui.php` plus page-specific assets selected by `assets.php`. Form actions
use WordPress `admin-post_*` or `wp_ajax_*` hooks. REST routes and WordPress
Abilities are registered in `public-routes.php`, `abilities.php`, and
`mcp-tools.php`; `mcp-auth.php` and `mcp-auth`-related modules handle access
control and token state.

Command Center pairing and SSO are implemented by `cc-pair.php` and
`command-center.php`. Repeatable state-changing operations pass through
`operations.php`; niche deployment uses `niche-deploy.php` to report a plan and
apply bounded operations rather than bypassing the plugin's mutation boundary.

### Static and niche content deployment

`deploy/nicher/*.json` manifests, their `indhold/` content, and generated CSV
files describe niche batches. `tools/deploy/deploy.py` and related deploy
helpers consume those artifacts. `adsense-kopi/` is a static HTML site copy
with `style.css` and `media/`; `ai-chat/index.html` is a separate static entry
point. These surfaces do not share the plugin's runtime object model, but they
share repository content, CSS conventions, SEO tooling, and deployment scripts.

### Release and operational verification

`tools/release.py` validates version/tag/tree conditions and can build the
plugin zip plus SHA-256 checksum. `.github/workflows/plugin-ci.yml` performs PHP
syntax checks, smoke tests, updater tests, package comparison, and WordPress
integration tests. `.github/workflows/release.yml` creates the tagged release
assets. `SGAP_Updater` in `includes/updater.php` reads GitHub Releases and
verifies the checksum before installation.

## Key abstractions

- `SGAP_Install` / `SGAP_Settings` / queue logic in `core.php`: schema,
  defaults, settings, lifecycle, persistence, and queue state.
- `SGAP_Scheduler`: scheduling facade for cron/Action Scheduler and cleanup of
  legacy hooks.
- `SGAP_Generator` and `SGAP_AI`: content selection, provider routing, and
  generation lifecycle.
- `SGAP_Quality`, `SGAP_Duplicate`, `SGAP_Preflight`, and `SGAP_Text`: reusable
  validation and platform-safe content preparation.
- `SGAP_Publer`, `SGAP_Direct`, and channel classes: dispatch policy and
  per-network API adapters.
- `SGAP_Operations`: idempotent operation identity and result reuse for remote
  callers.
- `SGAP_Assets` and `SGAP_UI`: admin presentation and asset loading boundaries.
- Static `$transport` callables in channel adapters: deterministic test seams
  around `wp_remote_*` calls.

## Entry points

- WordPress plugin loader: `plugins/steamgears-autopilot/steamgears-autopilot.php`.
- Plugin uninstall lifecycle: `plugins/steamgears-autopilot/uninstall.php`.
- WordPress mu-plugin discovery: files deployed from `mu-plugins/` or
  `wordpress/mu-plugins/` into the host's mu-plugin directory.
- Plugin admin/AJAX/admin-post entry points: hooks registered in
  `plugins/steamgears-autopilot/includes/`.
- REST/Abilities/MCP entry points: `public-routes.php`, `abilities.php`, and
  `mcp-tools.php`.
- Local release and operational CLI: `tools/release.py`,
  `tools/natlige-vaern.sh`, `tools/mcp_rest.py`, `tools/live_state.py`, and
  the other `tools/` scripts.
- SEO automation entry points: `seo_harvester.py` and `seo_agent.py`.
- Static web entry points: `adsense-kopi/home.html` and `ai-chat/index.html`.
- CI/CD entry points: `.github/workflows/plugin-ci.yml`,
  `.github/workflows/release.yml`, and the other workflow files.

## Architectural constraints

- The plugin must be safe to load in WordPress PHP 8.0+ and must not redeclare
  classes when another copy is active; the bootstrap's `SGAP_VERSION` guard is
  the first protection.
- WordPress hooks are the runtime contract. Initialization order and hook
  names matter, so module additions require an explicit bootstrap change.
- Queue claims and token locks are required for concurrent cron/admin work.
- Credentials belong in WordPress settings/secrets or CI secrets, not in
  generated reports, logs, static content, or committed source.
- The deployable plugin is produced from source by the release workflow; a
  committed zip is intentionally rejected by CI.
- The repository is currently a dirty worktree with pre-existing changes and
  deletions; this document describes source as inspected on 2026-12-21 and
  does not assume a clean commit baseline.

---

*Architecture analysis refreshed: 2026-12-21*
