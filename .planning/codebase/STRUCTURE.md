<!-- refreshed: 2026-12-21 -->
# Codebase Structure

**Analysis Date:** 2026-12-21

## Repository layout

```text
steamgears-site/
├── .github/workflows/              CI, release, status, SEO, and safeguard jobs
├── .planning/                      Project planning and generated codebase maps
│   ├── codebase/                   Architecture/structure and companion map docs
│   ├── codebase.previous-*/        Historical map snapshot
│   ├── phases/                     Phase plans, verification, and UAT artifacts
│   └── onboarding/                 Brownfield/onboarding material
├── adsense-kopi/                   Static HTML site copy and media assets
├── ai-chat/                        Standalone static chat page
├── css/                            Shared/design-system CSS and HTML fragments
├── data/                           SEO plans, import CSVs, and JSON data
├── deploy/nicher/                  Niche manifests, content, and Shopify CSVs
├── docs/                           Technical, SEO, operations, and research docs
├── knowledge_base/                 Harvested SEO/search source material
├── mu-plugins/                     Root-level deployable site mu-plugins
├── plugins/
│   ├── steamgears-autopilot/       Installable WordPress plugin
│   │   ├── assets/                 Admin/frontend JS and CSS
│   │   ├── includes/               Plugin modules and service adapters
│   │   └── modules/cirla/          Optional feature module
│   └── tests/                      Plugin smoke, integration, and module tests
├── posters-seo/                    Poster/content SEO material
├── reports/                        Generated reports and PDFs
├── tools/                          Python, PHP, shell, deployment, and audit tools
├── wordpress/
│   ├── mu-plugins/                 Additional WordPress mu-plugin source
│   └── tests/                      Tests for selected mu-plugins
├── AGENTS.md                       Repository operating rules
├── README.md                       Project-facing overview and workflows
├── projektstatus.json              Status source data and history
├── projektstatus.py                Status validation/calculation/rendering CLI
├── seo_agent.py                    SEO audit/plan automation entry point
├── seo_harvester.py                SEO source harvesting entry point
└── seo_sources.txt                 SEO source list
```

The repository is deliberately an operations-and-product monorepo. Not every
top-level directory is loaded by the production WordPress request. The
runtime-critical tree is `plugins/steamgears-autopilot/` plus the mu-plugin
source selected for deployment; `tools/`, `.github/`, `docs/`, and content
directories support build, maintenance, and publishing workflows.

## Key locations

### WordPress plugin

| Location | Role |
| --- | --- |
| `plugins/steamgears-autopilot/steamgears-autopilot.php` | Plugin header, duplicate-load guard, constants, explicit `require_once` list, conditional Cirla load, and module initialization |
| `plugins/steamgears-autopilot/includes/core.php` | Installation/upgrades, defaults, settings, core tables, queue and lifecycle behavior |
| `plugins/steamgears-autopilot/includes/generator.php` | AI abstraction and content-generation workflow |
| `plugins/steamgears-autopilot/includes/editor.php` | Editorial/draft workflow |
| `plugins/steamgears-autopilot/includes/quality.php` and `duplicate.php` | Quality, duplicate, cooldown, and publishing safeguards |
| `plugins/steamgears-autopilot/includes/scheduler.php` and `automation.php` | Cron scheduling and automated queue/publishing behavior |
| `plugins/steamgears-autopilot/includes/publer.php`, `direct.php`, and `rss.php` | Dispatch modes and publishing transport selection |
| `plugins/steamgears-autopilot/includes/{facebook,instagram,pinterest,reddit,telegram,threads,twitter,youtube}.php` | Channel-specific direct adapters and OAuth/verification flows where applicable |
| `plugins/steamgears-autopilot/includes/{abilities,mcp-tools,mcp-auth,public-routes}.php` | External API, Abilities, MCP, and public-route boundaries |
| `plugins/steamgears-autopilot/includes/{admin-menu,admin-ui,assets,setup}.php` | Admin navigation, rendering, asset selection, and setup/settings UI |
| `plugins/steamgears-autopilot/includes/{command-center,cc-pair,operations,niche-deploy}.php` | Command Center pairing, SSO, idempotent operations, and niche plans |
| `plugins/steamgears-autopilot/includes/{diagnostics,alerts,audit,coach,channel-health}.php` | Observability, alerts, audit history, coaching, and channel status |
| `plugins/steamgears-autopilot/assets/` | Page-specific CSS/JS and other plugin-facing assets |
| `plugins/steamgears-autopilot/modules/cirla/` | Optional Cirla classes loaded only when `sgap_cirla_enabled` is `yes` |
| `plugins/steamgears-autopilot/uninstall.php` | WordPress uninstall cleanup entry point |

### WordPress extensions and frontend assets

- `mu-plugins/sga-season.php` and `mu-plugins/sgap-layout-fix.php` are root
  mu-plugin source files for site-level presentation behavior.
- `wordpress/mu-plugins/` contains the larger deployable set: hardening,
  design system, inline CSS, payload trimming, queue hygiene, lead forms,
  OG images, MCP schema repair, cron kicking, robots, and related safeguards.
- `wordpress/tests/` contains focused tests for these mu-plugins, including
  `test-hardening.php`, `test-design-system.php`, and `test-cron-kicker.php`.
- `css/sg-design-system.css` and `css/sg-season.css` are shared design assets;
  `css/landing-page.html`, `footer-active.html`, and
  `header-dark-clockwork-active.html` are reusable HTML fragments or previews.

### Tools and automation

- `tools/release.py` is the release/package/preflight tool; `tools/test_release.py`
  and `tools/test_gsd_manager.py` test related safeguards.
- `tools/deploy/` contains deployment helpers such as `deploy.py`,
  `mcp_connect.py`, and `build_redirects.py`.
- `tools/wp_*_e2e.py` and `tools/wp_e2e_env.py` are WordPress E2E probes;
  `tools/db_drill*.py` covers database drills.
- `tools/test_*.py`, `tools/test_*.php`, and `plugins/tests/` are the primary
  executable test locations outside CI configuration.
- SEO growth scripts are grouped as `tools/seo_growth_*.py` with matching
  `tools/test_seo_growth_*.py` files.
- `tools/` also contains operational scripts for live state, channels, MCP,
  audits, reports, image checks, and campaign/niche processing.

### Content, data, and documentation

- `deploy/nicher/` uses JSON manifests such as `kabine.json`, `soevn.json`,
  `sensorisk.json`, and `lejebolig.json`; `indhold/` stores content payloads,
  while `*-sider.md` and `shopify-*.csv` are generated or export-oriented
  artifacts.
- `data/` contains structured planning/import inputs such as
  `seo-growth-plan.json` and `posters-50-import.csv`.
- `docs/library/` is the research/document library; `docs/daily-briefs/`,
  `docs/site-checks/`, `docs/forum/`, and other named subdirectories group
  operational material by purpose.
- `knowledge_base/` is machine-harvested SEO/search input, distinct from
  authored documentation in `docs/`.
- `reports/` contains generated PDFs and dated machine-readable outputs; the
  source or generator should be located in `docs/` or `tools/` rather than
  treating a report as the implementation source.

## Tests and fixtures by location

- `plugins/tests/smoke.php` is the broad plugin smoke entry point; neighboring
  files cover feature/module behavior with WordPress stubs.
- `plugins/tests/integration.sh` and `plugins/tests/integration.php` exercise
  the plugin against a real WordPress/MySQL environment in CI.
- `plugins/tests/fixtures/` holds test catalogs and supporting fixtures.
- `wordpress/tests/` tests mu-plugin behavior with local WordPress function
  stubs.
- `tools/test_*.py` and `tools/test_*.php` are mostly direct script tests with
  lightweight stubs; `tools/fixtures/` contains catalogs, trend data, and MCP
  tool-list fixtures.
- CI orchestration is in `.github/workflows/plugin-ci.yml`, with additional
  checks in release, status, SEO growth, and safeguard workflows.

## Naming conventions

### PHP and WordPress

- Plugin module files use lowercase kebab-case, for example
  `plugins/steamgears-autopilot/includes/channel-health.php`.
- Plugin classes use the `SGAP_` prefix and underscore-separated names, such
  as `SGAP_Generator`, `SGAP_Scheduler`, and `SGAP_PublicRoutes`.
- WordPress options, cron hooks, AJAX actions, REST routes, and related symbols
  generally use the `sgap_` prefix; site mu-plugin symbols commonly use `sga_`
  or a more specific `sgap_` prefix.
- Tests use descriptive lowercase filenames, commonly `test-*.php` under
  `wordpress/tests/` and feature names under `plugins/tests/`.

### Python and shell

- Python files use lowercase `snake_case.py`, for example `seo_harvester.py`
  and `tools/wp_health_e2e.py`.
- Python tests use `test_*.py`; shell checks use descriptive lowercase names
  with `.sh`, such as `tools/waf_check.sh`.
- Deployment helpers are grouped below `tools/deploy/`; generic reusable test
  data belongs below `tools/fixtures/`.

### Markdown, data, and generated artifacts

- Planning/codebase documents use uppercase canonical names such as
  `.planning/codebase/ARCHITECTURE.md` and `STRUCTURE.md`.
- Dated research commonly uses `<topic>-YYYY-MM-DD.md` in `docs/library/` and
  a matching basename for exports in `reports/`.
- Niche manifests are lowercase topic names in `deploy/nicher/`; generated
  page lists use the corresponding `*-sider.md` suffix and exports use the
  corresponding `shopify-*.csv` prefix.
- JSON and CSV are used for machine-readable plans/imports; Markdown remains
  the main authored planning, research, and operational format.

## Where to place new work

- Add a WordPress feature as an `includes/<feature>.php` module, load it in
  `steamgears-autopilot.php`, and add focused tests under `plugins/tests/`.
- Put page-specific admin JavaScript/CSS in
  `plugins/steamgears-autopilot/assets/` and register it through
  `includes/assets.php`.
- Put site-wide WordPress behavior in the appropriate mu-plugin source tree;
  verify whether the deployment expects `mu-plugins/` or `wordpress/mu-plugins/`
  before adding a duplicate.
- Put repository CLIs and audits in `tools/`, using `tools/deploy/` for
  deployment-specific code and `tools/fixtures/` for offline test inputs.
- Put new static pages in `adsense-kopi/` only when they belong to that static
  copy; keep standalone pages such as the chat surface under their own top-level
  directory.
- Put new research in `docs/` (usually `docs/library/`) and update its relevant
  index; put generated exports in `reports/`.
- Put niche inputs and exports in `deploy/nicher/` following the existing
  manifest/content/CSV relationship.

## Navigation rules of thumb

1. Start at `README.md` and `AGENTS.md` for repository policy and current
   operating context.
2. For runtime behavior, start at
   `plugins/steamgears-autopilot/steamgears-autopilot.php`, then follow the
   module named by the hook or feature.
3. For production safeguards, inspect the matching `.github/workflows/*.yml`
   file and its referenced `tools/` command.
4. For a generated report or PDF, find the source document/script before
   editing the generated artifact.
5. Treat `.planning/codebase.previous-20261221/` as historical context, not as
   the current source of truth.

---

*Structure analysis refreshed: 2026-12-21*
