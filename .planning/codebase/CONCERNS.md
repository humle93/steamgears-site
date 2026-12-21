---
last_mapped_commit: bee43bd
last_mapped_at: 2026-12-21
---

# Concerns

**Analysis Date:** 2026-12-21  
<!-- refreshed: 2026-12-21 -->

This review covers the current repository state, with emphasis on deployable WordPress code, the Steamgears Autopilot plugin, MU-plugins, automation, and the CI/release path. The repository is primarily a source-and-operations repository; WordPress core and the production database are external to it. Findings are evidence-based from the checked-in source and reports, and live behavior is called out separately where it was not re-verified here.

## Priority summary

| Priority | Concern | Main evidence | Recommended first action |
| --- | --- | --- | --- |
| P0 | Public lead endpoint has no abuse control and stores unbounded PII in one option | `wordpress/mu-plugins/sgap-lead-form.php:9-31` | Add rate limiting, honeypot/nonce-or-origin strategy, bounded storage, retention, export/delete, and privacy-consent handling before promoting the form |
| P0 | The public cron route can execute due scheduled work, while the production route was documented as returning 401 | `wordpress/mu-plugins/sgap-cron-kicker.php:87-90`, `plugins/steamgears-autopilot/includes/public-routes.php:4-12`, `.github/workflows/cron-tick.yml:28-43` | Make the route authentication contract explicit, test it from CI, and fail loudly when the production route is unavailable |
| P1 | Backup automation can silently skip the real production exercise when `DB_*` secrets are absent | `.github/workflows/backup-doelse.yml:64-78`, `tools/db_drill_check.py`, `reports/db-drill-history.json` | Treat missing production credentials as an operational alert with an owner/SLA, and keep the restore freshness gate red until a production run exists |
| P1 | Release/live/source versions can drift across several independently verified surfaces | `plugins/steamgears-autopilot/steamgears-autopilot.php:5,29`, `.planning/STATE.md`, `tools/release.py`, `.github/workflows/release.yml` | Create one release manifest and compare source, GitHub release, installed live version, and required MU-plugins in one authenticated check |
| P1 | The plugin has very large, high-churn modules with broad responsibilities | `plugins/steamgears-autopilot/includes/core.php` (2,835 lines), `plugins/steamgears-autopilot/includes/mcp-tools.php` (1,328 lines), `plugins/steamgears-autopilot/includes/pinterest.php` (1,434 lines) | Split by bounded domain and add contract tests around the extracted seams before further feature work |
| P1 | External API and scheduler failures can accumulate work or spend credits without a single durable circuit breaker | `plugins/steamgears-autopilot/includes/automation.php:546-612`, `plugins/steamgears-autopilot/includes/scheduler.php:54-91`, `plugins/steamgears-autopilot/includes/generator.php` | Add queue backoff/dead-letter states, provider budgets, and an operator-visible retry/cost dashboard |
| P2 | CI has strong offline coverage but limited authenticated live and browser coverage | `.github/workflows/plugin-ci.yml:18-113`, `plugins/tests/smoke.php`, `plugins/tests/integration.sh` | Add a small post-deploy smoke suite for REST auth, cron, lead capture, pairing, and one real provider per environment |

## Technical debt

### Monolithic plugin modules

The main plugin is feature-rich but not strongly modularized. `plugins/steamgears-autopilot/includes/core.php` contains queue, REST, tracking, post, and site behavior in 2,835 lines. `plugins/steamgears-autopilot/includes/mcp-tools.php` combines tool registration, policy, option writes, undo storage, content operations, and indexing in 1,328 lines. Pinterest, automation, and the smoke harness are also unusually large. This raises the cost of review and makes a small change more likely to affect unrelated behavior.

Recommendation: define domain interfaces for queue state, provider transport, scheduler, and credential access; move each REST family into a small controller; retain the current static APIs temporarily through adapters. Add mutation tests for permission and idempotency boundaries before deleting old paths.

### Multiple generations of site assets

The repository contains live template fragments in `css/`, a large static mirror under `adsense-kopi/`, separate `posters-seo/` pages, deploy data, MU-plugins, and a WordPress plugin. The naming and content indicate several migration/relaunch generations. That is useful history, but it is easy to edit a non-live copy or publish an asset with inconsistent navigation, schema, analytics, or legal text.

Recommendation: document a single source-of-truth matrix for each public page family and add a CI check that rejects links to retired copies unless explicitly marked archival. Keep generated/static mirrors in a clearly separated directory with a manifest and generation timestamp.

### Configuration and state are dispersed

Credentials are intended to live in WordPress options or `wp-config.php`, CI secrets, local `.env`, GitHub releases, and external MCP/Command Center state. Runtime state also spans options, transients, Action Scheduler, custom tables, and reports. The source documents the intended ownership, but no single machine-readable inventory proves that every consumer, retention rule, and rotation path agrees.

Recommendation: maintain a versioned capability/secret inventory containing owner, source, scope, rotation, failure mode, and last verified date; generate the admin/CI checks from that inventory where practical.

## Bugs and correctness risks

### Public cron contract is fragile

`wordpress/mu-plugins/sgap-cron-kicker.php` deliberately exposes `GET /wp-json/sgap/v1/tick` with `permission_callback => '__return_true'` because GitHub is the external clock. `plugins/steamgears-autopilot/includes/public-routes.php` records that the production route answered 401 after another authentication filter was installed, and `.github/workflows/cron-tick.yml` retries the same public URL every 15 minutes. A route that is public in source but denied in production is a high-impact correctness failure: scheduled publishing, health checks, cleanup, and token refresh can all stop while the workflow appears to be the clock.

Recommendation: use a narrowly scoped signed request or a dedicated secret header rather than anonymous execution where possible. If anonymous execution is retained, add an authenticated canary that verifies status, JSON body, and a fresh `sgap_cron_kicker` timestamp; fail the operational gate when the route returns 401/403 or stale state.

### Lead capture is not bounded

`wordpress/mu-plugins/sgap-lead-form.php:10-28` accepts unauthenticated POSTs, stores every new address and user-supplied name/source in the single `sgap_leads` option, and returns the total count. There is no rate limit, bot control, field-length limit at the endpoint, duplicate normalization, retention job, consent record, export/delete path, or transactional storage. Repeated requests can grow one serialized option indefinitely and make the endpoint a low-cost storage/PII abuse target.

Recommendation: add a bounded custom table or provider-backed queue, normalize and hash the deduplication key, cap input sizes, throttle by IP/fingerprint, add a honeypot and consent version, do not disclose the total lead count publicly, and provide documented retention and subject-access/deletion operations.

### Cron and queue concurrency rely on options/transients

Several workflows use WordPress options/transients as locks and bounded logs. `SGAP_Cron_Kicker` uses a transient lock and executes up to 8 or 12 hooks for up to 30/40 seconds; `plugins/steamgears-autopilot/includes/mcp-tools.php:652-661` keeps only 50 undo records in one option. These are practical guards, but option updates are not a general-purpose compare-and-swap queue. Concurrent PHP workers, cache behavior, or a worker dying after claiming work can still create duplicate work or leave an expired operation without an operator-visible recovery state.

Recommendation: use a dedicated row with an owner token and expiry for critical locks, make every external publish idempotent by provider/request ID, and record `claimed`, `started`, `finished`, and `retry_after` states in durable tables.

### Pairing is deliberately public but has a narrow threat model

`plugins/steamgears-autopilot/includes/cc-pair.php:49-58` exposes `/pair` publicly because the one-time code is the credential. The code is short enough to be user-entered and is protected by expiry and five attempts, which is sensible, but successful pairing creates a WordPress application password. A leaked code/link during the 15-minute window therefore has account-level impact for the selected administrator. The response also returns the newly created password once, so proxy, log, or browser handling is security-critical.

Recommendation: bind the code to a second channel or owner confirmation when practical, record pairing audit events without the secret, rate-limit by source, and make the Command Center caller prove its identity before accepting the password response.

## Security and privacy risks

### Public endpoints need an explicit abuse budget

The lead form and cron tick are anonymous, while `/pair` is anonymous by design. Each has a different rationale, but the codebase does not show a common rate-limit, WAF rule, replay policy, or monitoring contract for public `sgap/v1` routes. `wordpress/mu-plugins/sgap-lead-form.php` is the clearest direct abuse surface; the cron route is an execution surface.

Recommendation: inventory every `permission_callback => '__return_true'` route, classify it as read-only, write, or execution, and require a route-specific limit, audit event, and alert threshold for every write/execution route.

### Personal data has weak lifecycle controls

Lead email/name/source are retained in `sgap_leads`, and the plugin and reports also store publish logs, social engagement, AI access logs, and operational errors. The source includes privacy pages in `adsense-kopi/`, but the lead endpoint itself does not connect a consent version, retention deadline, deletion workflow, or privacy notice URL to the record. This creates a compliance and incident-response gap even if the data is never sent to a third party.

Recommendation: define the data inventory and retention schedule in code and documentation, add an erasure/export routine, and verify that logs and backups follow the same retention policy.

### AI and provider data egress is broad

The plugin sends content, prompts, SEO data, and channel data to configured AI and social providers through modules such as `plugins/steamgears-autopilot/includes/generator.php`, `plugins/steamgears-autopilot/includes/studio.php`, `plugins/steamgears-autopilot/includes/facebook.php`, and `plugins/steamgears-autopilot/includes/pinterest.php`. The repository has key-handling safeguards, but provider allowlists, prompt/data classification, redaction, and per-provider retention are not enforced centrally.

Recommendation: put outbound requests behind a policy layer that records provider/model, data class, user approval, and spend; redact emails, access tokens, and private post metadata before logging or sending where not required.

## Performance and scaling risks

### Full scans and serialized option growth

`plugins/steamgears-autopilot/includes/automation.php:58-85` scans posts and post meta for external URLs, and later rewrites matching content. `wordpress/mu-plugins/sgap-lead-form.php:18-26` reads and rewrites the complete lead option on every new address. Both approaches become increasingly expensive as content grows. The automation path also runs from scheduled/rescue flows and can compete with publishing work.

Recommendation: process work in bounded batches with indexed cursors, persist a resumable job ID, and move high-cardinality data from options into tables. Measure query count, wall time, memory, and lock wait for a representative production-sized dataset.

### External calls are serial and timeout-heavy

The plugin has many provider modules using WordPress HTTP calls with timeouts commonly between 8 and 40 seconds. `SGAP_Auto::weekly_article()` can plan and write several AI articles in one run, while direct publishing and engagement refreshes call providers sequentially. A slow provider can consume the whole cron budget and cause later tasks to be retried.

Recommendation: enqueue one provider operation per job, set per-provider deadlines and retry budgets, record latency/error classes, and stop scheduling new work when a daily credit or request budget is exhausted.

### CSS and static payload weight

`css/header-dark-clockwork-active.html`, `css/landing-page.html`, `css/sg-season.css`, and `css/sg-design-system.css` contain large inline/style payloads and external font dependencies. The repository also contains multiple page copies. This increases first-load cost and creates a risk that performance fixes applied to one template do not reach the live variant.

Recommendation: measure Core Web Vitals per template, extract/minify shared CSS, self-host only the fonts that are actually needed, and add a size budget for above-the-fold assets.

## Operational risks

### Backup freshness is a gate, not a guarantee of production recovery

`tools/db_drill_check.py` requires a recent green restore report, but `.github/workflows/backup-doelse.yml` explicitly skips the production exercise when `DB_HOST`, `DB_NAME`, `DB_USER`, or `DB_PASSWORD` is missing. The checked-in operational history and `.planning/STATE.md` show that production credentials and other environment gates have previously blocked automation. Fixture tests prove the tool, not the current production backup, network, permissions, or restore destination.

Recommendation: page the owner when the production exercise is skipped, keep the freshness status `unknown/red` rather than green, and run a scheduled restore into an isolated staging target with an independently stored report.

### Nightly auto-push has broad write scope

`.github/workflows/natlig-push.yml` runs `git add -A`, commits all changes, and pushes to `main`. It is an intentional safety net, but it can publish generated files, unrelated local artifacts, or an accidental secret if another process places them in the worktree. The job runs the main guard after the push, so a failed guard does not prevent the bad commit from reaching `main`.

Recommendation: replace the broad add with an allowlist of generated paths, run secret scanning and all release/status guards before commit, and require a clean diff review for non-generated paths. Keep the current broad behavior only as a documented emergency fallback.

### No reliable branch/release protection is visible in the repository

The workflows contain preflight gates and the release workflow requires a manual `TAG` confirmation, but repository settings are external and cannot be proven from source. `AGENTS.md` and `.planning/STATE.md` describe branch-protection gaps as an operational concern. A green local or GitHub workflow is not equivalent to protected `main` or a reviewed production promote.

Recommendation: verify branch rules, required checks, signed tags, release permissions, and environment access through an authenticated periodic control; store only the resulting evidence and date in the repository.

### External dependencies can fail independently

The system depends on GitHub Releases, WordPress REST, Action Scheduler/WP-Cron, AI APIs, Pinterest/social APIs, MCP/Command Center, DNS/TLS, and provider credentials. `plugins/steamgears-autopilot/includes/updater.php` correctly requires release assets/checksums, but this still leaves availability, rate-limit, account-scope, and token-rotation failures that are not all covered by one operator dashboard.

Recommendation: expose dependency health with last-success, next retry, credential expiry, and current circuit state; alert on stale success rather than only on a failed request.

## Fragile areas and testing gaps

### Smoke tests can overstate production confidence

`plugins/tests/smoke.php` is broad and valuable, but it uses WordPress stubs and mocked HTTP. `plugins/tests/integration.sh` exercises a temporary WordPress/MySQL environment, while many real paths still depend on external accounts, installed plugins, WAF/cache behavior, and live REST authentication. The local environment here also has no `php` executable, so syntax and smoke execution could not be independently rerun during this mapping pass.

Recommendation: report test classes separately as `stubbed`, `local integration`, and `authenticated live`; add a small canary suite after each deploy for the public route, REST permission boundary, scheduler freshness, one provider, and lead-form abuse controls.

### Public route and authentication filters are easy to desynchronize

`plugins/steamgears-autopilot/includes/public-routes.php` exists specifically to inspect a route that source code says is public but another filter rejects. This is a sign that authentication behavior is distributed across plugin, MU-plugin, WAF, cache, and host layers. Similar drift can affect the AI OpenAPI route, Command Center link, and REST endpoints.

Recommendation: generate an expected route matrix from registration tests and verify it anonymously and as an administrator against the live host, including status code, cache headers, and JSON shape.

### Error handling is not uniformly durable

Many provider methods return `WP_Error` and the automation loop records a failure, but the operational behavior varies by module: some failures are retried, some stay queued, and some are only visible in admin state. Without a common error taxonomy, operators cannot distinguish a bad credential from a permanent content error, a provider quota, or a transient network failure.

Recommendation: standardize error classes (`auth`, `quota`, `validation`, `transient`, `permanent`), max attempts, next retry, and human action; test each class through the queue and health dashboard.

## Prioritized recommendations

1. **P0 — Harden lead capture.** Add abuse controls and a bounded, privacy-aware data model before using `sgap_lead_form` on a public campaign page.
2. **P0 — Restore a verifiable scheduler contract.** Authenticate or sign the cron trigger, then add a live canary that proves the cron state advances and alerts on 401/403, stale timestamps, or cached responses.
3. **P1 — Close the production-backup gap.** Provision the required CI secrets or a safer restore runner, perform a current isolated production restore, and make skipped exercises red/unknown in the status model.
4. **P1 — Add a source-to-live release manifest.** Tie plugin version, release tag/checksum, MU-plugin set, Command Center contract, and authenticated live snapshot to one immutable report.
5. **P1 — Introduce queue/provider guardrails.** Add durable idempotency keys, bounded retries, dead-letter states, provider budgets, and latency/error metrics.
6. **P1 — Decompose the largest modules.** Split `core.php`, `mcp-tools.php`, `pinterest.php`, and `automation.php` around testable domain seams without changing public contracts.
7. **P2 — Improve live verification.** Add anonymous/admin route checks, cache/WAF checks, one-provider checks, and browser-level checks to release or post-deploy verification.
8. **P2 — Control repository automation.** Restrict `git add -A` in `.github/workflows/natlig-push.yml`, add secret scanning, and run all guards before committing.
9. **P2 — Establish performance budgets.** Measure queue throughput, option size, scan duration, HTTP latency, CSS payload, and Core Web Vitals at realistic content volume.

## Analysis limitations

- This mapping was performed against repository source and checked-in evidence at commit `bee43bd`; it did not change WordPress, the production database, GitHub settings, or external provider accounts.
- Live state, workflow success, credentials, DNS/TLS, and current installed plugin versions require authenticated external checks and should not be inferred solely from source.
- PHP syntax/smoke tests were not rerun in this environment because the `php` executable is unavailable; the CI definitions remain the declared verification path.

---

*Risk analysis refreshed: 2026-12-21*
