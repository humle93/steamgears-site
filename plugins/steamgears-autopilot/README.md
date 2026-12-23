# Steamgears Autopilot (WordPress plugin)

## AI-udbyder: OpenRouter gratis-rotation eller MWAPI

Gem din **OpenRouter**-nøgle og/eller **MWAPI**-nøgle under **Settings → Keys**, og vælg aktiv udbyder under **Settings → AI**:
- **OpenRouter free (rotation):** roterer automatisk mellem gratis `:free`-modeller, filtreret efter understøttede parametre (`tools`, `response_format`), med 10 minutters karantæne ved rate-limit/fejl.
- **MWAPI:** tryk **Indlæs modeller**, vælg tekstmodel (med funktionskald til chatværktøjer) og eventuelt billedmodel, og gem. Vælg AI-profilen **Site administrator** for adgang til de registrerede administrationsværktøjer. WordPress-rettigheder og de eksisterende godkendelser gælder stadig.

Source, roadmap and releases: [github.com/humle93/steamgears-site](https://github.com/humle93/steamgears-site).

Under **Settings → Keys** åbner **Forbind** den relevante nøgle- eller kontoopsætning i en ny fane. Kopiér den nye nøgle tilbage til kortet, og gem den i WordPress.

The plugin reads its updates from that repository's latest **release**: the package and its `.sha256` are
assets on the release, not files in `main`, so nothing is installed unless the checksum matches.

The social autopilot runs inside WordPress and pairs optionally with **Command Center** (`POST /sgap/v1/pair`, `/snapshot`, `/niche`, `/operations/{op_id}`, `/priorities`, `/keywords`, `/deploy-requests` and `/cc-link` SSO):

1. **Write** – once a day the configured AI provider writes one post per
   channel for 1–2 of the site's posts that have not been promoted in
   the last `repost_cooldown_days`.
2. **Approve** – posts wait under *Steamgears → AI Drafts* (Approve / Reject), or go
   straight to the queue when **Full auto** is on.
3. **Publish** – every 15 minutes due posts follow the selected method in *Settings → Publishing*:
   - **Direct** sends Facebook, Instagram, Pinterest, Threads, X / Twitter, LinkedIn, Bluesky, Mastodon and Telegram posts from WordPress without Publer. Add each platform's account ID, token and required publishing permissions under *Steamgears → Channels* (via the preset/open buttons) or under *Settings → Publishing* and *Settings → Keys*. Pinterest needs its destination board ID and scopes `boards:read, boards:write, pins:read, pins:write`; Instagram needs a publicly accessible JPEG and a professional account (or local social card fallback). Saving keys in *Channels* runs the provider verification test automatically and enables `<channel>_direct = yes`. Google Business stays in Publer mode.
   - **RSS** and **Publer API** keep the existing Publer workflows. Before switching, stop the corresponding Publer automations to avoid posting twice. Existing feed entries and previously submitted Publer jobs remain separate.
   - In direct mode, posts wait without spending attempts while their account is not configured. A lost response or server error can mean a post was already published, so the queue stops that post for review instead of sending it again automatically. Check the platform before retrying.
4. **Measure** – every post links via `/go/<id>/`, so clicks are counted per channel.

Install: download `steamgears-autopilot-v<version>.zip` from the
[latest release](https://github.com/humle93/steamgears-site/releases/latest), then Plugins → Add New →
Upload → Activate. Verify it first if you like: `sha256sum -c steamgears-autopilot-v<version>.zip.sha256`.
On an existing install the same release arrives through the self-updater (see *Updates*), so an upload is
only needed for the first install or a recovery. To build the package yourself:
`python3 tools/release.py --build-zip --out dist`.

Patch notes: [`CHANGELOG.md`](CHANGELOG.md) says what was added, changed or fixed in every
release from 7.65.0 onwards, newest first. The top entry always matches the version in the plugin
header and the release package name, and `python3 tools/patch_notes.py --check` fails the check when a
version ships without notes.

## Status, Settings and hidden System screen (7.119)

- **Two-item admin menu:** The sidebar shows **Status** (`steamgears-autopilot`) and **Settings** (`sgap-settings`, plus **Setup** until initial setup finishes). Legacy subpages stay registered in `$submenu` behind `.sgap-menu-hidden` in `assets/menu.css` (`menu.js` removed) so deep links and capability checks keep working, and `?page=sgap-etsy` redirects to Status.
- **Status vs. System:** *Status* renders a compact status bar, attention list (`checked:` summary when healthy), 30-day clicks/published counts and a link to **System** (`sgap-system`), which keeps the full diagnostics, queue, deploy-request and tools overview.
- **Safe tab saves & click-only coaching:** `SGAP_Settings::only_posted()` filters `allowed_options` to submitted keys so saving one tab never resets fields absent from the form. Reports, Campaign tables, weekly email reports, diagnostics caveats and `SGAP_Coach` lessons rank on clicks and published posts only (without shop, order, revenue or ROI/ROAS copy in UI or prompts), while REST/ability payloads keep their existing keys for backwards compatibility.
- **Quiet dark-brass styling:** `assets/status.css` loads selectively on *Status* and *Settings* (`SGAP_Assets::STATUS_STYLE`), with `@media (prefers-color-scheme: light)`, `forced-colors: active`, and `prefers-reduced-motion: reduce`.

## AI key test follows the provider (7.118)

The key test on the dashboard, the admin notice and the status ability test the provider the AI really uses: with an OpenRouter key (and *OpenRouter free* chosen under *Settings → AI*) it asks `GET openrouter.ai/api/v1/key`, which spends nothing; with MWAPI chosen it lists MWAPI's models as before. Saving the OpenRouter key or the provider choice runs the test again.

## Public routes in the self-check (7.120.9)

The daily self-check walks the `rest_authentication_errors` filter as a caller without a login would, for each public `/sgap/v1/` route (`__return_true`), and names the first callback that refuses it (class::method, file and line). On steamgears.eu a hotfix file outside the plugin refused every anonymous `/wp-json/sgap/` request from 13/12 2026, so the external cron tick failed for three days without a word. The check is read only: no HTTP request, nothing switched off.

## Pinterest analytics after an expired cursor (7.120.8)

The pin list is read a few pages per run and remembers Pinterest's `bookmark` cursor between runs. When Pinterest no longer knows a saved cursor (HTTP 404 "Bookmark not found", or 400), the cursor is dropped and the list starts over once in the same run. Before 7.120.8 the dead cursor was sent again on every run, so the analytics stayed failed.

## Campaign name per site (7.120.7)

Links without their own campaign carry `<first part of the domain>_evergreen` (e.g. `brygguiden_evergreen`); steamgears.eu keeps `steamgears_premium_evergreen`. Before 7.120.7 every site carried Steamgears' campaign name, so GA4 could not tell the sites apart.

## Readable errors from the free rotation (7.120.6)

When every free model fails, the error now names how many were tried and the last one, and an upstream "Provider returned error" carries the provider's name and its own short message. Before 7.120.6 brygguiden.dk only showed "OpenRouter: Provider returned error", which could not tell a busy model from a refused prompt.

## Free models that fit the request (7.120.5)

The free rotation now reads each model's `supported_parameters` from OpenRouter's catalog. A request that asks for JSON (`response_format`) or tools only goes to models that list them; models without that information and `openrouter/free` are still tried. Before 7.120.5 a tool-call-only model could be picked for an article and fail it.

## OpenRouter only, and the Command Center login (7.85)

**OpenRouter is the only AI provider.** *Settings → AI* has one key card and one model dropdown; the model
list comes from OpenRouter's own `/models`, and there is deliberately no default model to fall back on, so
nothing is generated with a slug the plugin guessed. A key that does not start with `sk-or-` is named as
*not an OpenRouter key* before a request is spent. AIMLAPI, Anthropic and the custom *OpenAI-compatible*
option are gone, and so is the backup provider: one key, one model, one path through
`https://openrouter.ai/api/v1/chat/completions`. A failure is reported with the provider's own words, and
an old saved provider value in the database is simply ignored.

**No AI image generation.** The Content Studio writes text and the featured image you already set is what
the social posts use — Instagram and Pinterest reuse `get_the_post_thumbnail_url()`. There is no image key,
no image model, no `generate-image` tool and no AJAX image task, so a page without a featured image fails
its Instagram post with a message that names the fix instead of quietly buying a picture. Uploaded media,
featured images and the media library are untouched by the upgrade.

**Log ind i Command Center — one click.** Command Center 7.27+ (with `CC_PUBLIC_URL` set) sends its address and
a shared secret to `POST /sgap/v1/cc-link` on every sync. The dashboard button then signs a ticket for the
administrator who clicked — HMAC-SHA256, valid 60 seconds, a random `jti` Command Center accepts once — and
opens `{Command Center}/cc-sso`. Command Center logs in only a user with the same e-mail address. The secret is
stored without autoload and never appears in the snapshot, the abilities or the HTML; `status.command_center.sso`
only says whether the button works. Without the link the button falls back to *Open Command Center* (the address
in *Settings → General*).

## Keys in one place (7.47)

Every credential the plugin uses sits on **one** screen, *Settings → Keys*, one card per service:
the OpenRouter key, Publer, SerpApi, Bluesky, Mastodon, Telegram
and the MCP token. Each card says what the key is for, where to get it (a link to the service or to
your own Mastodon instance), whether it is saved, and whether the last test passed. Nothing else in
the plugin renders a key field: the AI, Publishing and MCP tabs carry settings only, and the
settings page strips any secret that is listed outside the Keys tab, so a key added to the wrong tab
later still appears in exactly one place.

A saved key is never printed back. The field is always empty with the placeholder *saved – leave empty
to keep*; typing a new value replaces it and ticking *Remove saved key* deletes it. A key that lives in
`wp-config.php` as `SGAP_<KEY>` replaces the field with a note naming the constant. *Test the saved keys*
runs the same check as the setup guide and shows the answer next to the button. The setup guide no longer
asks for the AI key once one is saved — it points at *Settings → Keys* instead.

The screen is built the way WordPress 7.x builds *Settings → Connectors*: a grid of cards, each with an
icon, a purpose, its source and a status pill; the tab bar and the save bar are sticky, focus rings follow
`:focus-visible`, and the layout collapses to one column below 782 px. The plugin still ships its own
stylesheet — no build step, no `@wordpress/ui` — and picks up the WordPress design tokens where they exist.

## One provider means one set of headers (7.70.1, single from 7.85)

OpenRouter keys start with `sk-or-v1-`, and a saved value that does not is named as **not an OpenRouter key**
(with its length) instead of being sent and answered with a 401 about a missing header — that is the answer a
pasted `curl` command or a masked value gets, and on 10/11 it read as “the key was rejected” when the truth was
“that is not the key”. If the value does start with `sk-or-` and OpenRouter still reports no Authorization
header, the message says so and points at a line break in the field or a host/proxy that strips the header.
Every key is trimmed before it becomes a header, so a trailing newline from a paste can no longer turn
`Bearer sk-or-…` into something no gateway parses.

`SGAP_AI::openrouter_headers()` is the only builder and `SGAP_AI::openrouter_post()` the only request, used by
the key test, the generator, the Content Studio and the AI Chat. The token is cleaned by `SGAP_AI::bearer()`:
whitespace, line breaks and invisible characters (U+200B, U+00A0, U+FEFF) are removed, because a header value
holding one is dropped by the transport and the gateway then answers *Missing Authentication header* — the same
answer a wrong key gets. And when OpenRouter still reports no header, `SGAP_AI::stripped_by()` runs the site's
own `http_request_args` filter on a copy of the request: if a plugin removes `Authorization` from outgoing
calls, the message names that filter instead of sending you to openrouter.ai/keys. Smoke checks observe the
outgoing request itself — the exact `Bearer` header, one line, no key in any message — and four of them fail if
the cleaning is removed.

## A module you can switch on: Cirla (7.71)

Cirla is the first part of the plugin that is **a module of its own**. It is off by default, and while it is
off its file is not even loaded from `steamgears-autopilot.php` — so a module that is off cannot register an
ability or a cron job. Switching it on under *Settings & keys → Cirla* takes effect on the next request.
It also gets a page of its own under **Steamgears → Create → Cirla**: the module's state, the four actions
as buttons, and its log — the same code the abilities call, so the page and MCP cannot drift apart. The log can be narrowed to one of the four actions with a tab, and
the counts in the tabs show where the rows are. A row names what it acted on —
`Draft #7 · Brass goggles`, `SEO check · page title` — and links there, but only while that target still exists.

It exposes four actions over the same MCP connection as everything else, all guarded by its own capability
`sgap_cirla_run` (administrators have it through `manage_options`):

| Action | What it does |
|---|---|
| `cirla-status` | The module's state: on/off, allowed actions, next daily job, AI calls spent today, drafts it wrote, last log rows |
| `cirla-draft` | One social post for a topic or a page, through the same AI path as the daily writer, saved as `pending` under AI Drafts with `angle = cirla` |
| `cirla-seo-check` | One page against the plugin's own meta limits (title 60, description 70–155) — reads only |
| `cirla-social-suggestions` | Up to five suggestions, one per channel, saved nowhere |

Nothing it does queues, publishes or deletes: a draft waits for approval exactly like an AI draft, and it
passes the quality gate first — a dead or unpublished link stops it. Three settings keep it small: which
actions are allowed, a **daily AI budget** (5 calls by default, `0` = none), and what its log keeps. The
daily job records that it ran and spends nothing; writing posts stays a called action, because a module that
is on must not spend the owner's credits on its own. The AI call sits behind the `sgap_cirla_generate`
filter, so a human editor or another model can replace it — the same seam as `sgap_evergreen_variation`.

## AI profiles (7.41.2)

The chat's persona and what it may touch are one setting — *Settings → AI content → AI profile* — and one
tool, `set-ai-profile`, so the assistant can switch when it is asked to:

| Profile | Who it is | Tools |
|---|---|---|
| **Autopilot assistant** (default) | The social autopilot's own assistant | Reads everything; the site-changing tools are withheld |
| **Site administration** | WordPress administrator | Every tool the site has — and **access all**: AI Engine's Dynamic REST + Abilities are switched on the moment the profile is chosen, so the whole REST surface is reachable after the MCP client reconnects |
| **WordPress SEO expert** | Technical and on-page SEO | Everything read-only, plus content, SEO fields and media; plugin and settings work is refused |

`enable-full-access` itself stays out of the chat in every profile: the profile is the switch, so the assistant
cannot quietly change its own access level. Switching away from *Site administration* leaves full REST access as
it is — turn it off on the same page if you want it off.

## Agent feedback loop (7.70)

Every writer used to start from the same fixed prompt and one page's snapshot. A channel that had burned
120 clicks without an order was still picked the next day, and a channel that had gone quiet stayed quiet.
`SGAP_Coach` closes that gap: it reads what the site has already measured and puts it in the prompt.

- **One measured brief.** `SGAP_Coach::brief()` builds a short block from `sgap_events` (clicks, orders,
  revenue and the last publish per channel and angle, 30 days), the pending drafts and WordPress' own post
  counts. It is appended to the daily writer, the campaign agent (same prompt), the Studio article writer
  and the Studio SEO editor. The block ends with the rule that only its numbers may be cited.
- **Lessons, rebuilt daily.** A cron (`sgap_coach_learn`) turns the numbers into at most 12 dated rules: an
  angle with 25+ clicks and no order, a channel that sells, a channel silent past 14 days, a draft backlog
  of 20+. They are stored in one non-autoloaded option. A rule is only drawn when the data supports it, and
  the day it was first drawn is kept.
- **Readable from outside.** The read-only ability `steamgears-autopilot/agent-brief` returns the facts, the
  outcomes, the lessons and the brief itself, and the dashboard card *What the agents have learned* shows
  the same list with its evidence.
- **Nothing is published, and nothing is guessed.** No new table, no setting and no publishing call; a
  measurement that could not be read is left out, and the brief says so.

The repo's weekly SEO agent gets the same idea from the other side: `tools/agent_brief.py` measures the live
site (posts, pages and newest post) and writes
`docs/agent-brief.md`, which `seo_agent.py` reads as its own source.

## AI editor (7.83, 7.86)

Every post the generator writes is read by an AI editor before it may reach the queue: one request per page
to OpenRouter's free models (`SGAP_Editor::MODELS`, at most 3, fastest first) scores each post 0-10 against the page it
promotes. 7 or more may be queued in Full auto, below 7 is stored as rejected with the reason, and no answer
means the post waits as a pending draft — "nobody checked it" is never treated as "it is fine".

Since 7.86 the waiting posts are asked again on the hourly `sgap_rescue` job: drafts that are `pending`
because no editor answered, from the last 3 days, at most 5 pages per hour. A score is applied as above
(queued only in Full auto), and another silence leaves them for the next hour. The row is claimed with
`UPDATE … AND status = 'pending'`, so a draft a person has edited or used meanwhile is never queued, and
campaign drafts are left out. The self-check names how many are still without an answer.

## Campaign agent (7.68)

The autopilot promotes whatever is next in line. The campaign agent starts from something you chose: a
published post or page, and a written goal — *"sell the brass goggles to cosplayers before
Halloween"*. It writes one post per configured channel for that page, runs each one through the channel
pre-flight and the quality gate, and saves them **as drafts under AI Drafts**. That is the whole of it:

- **It never queues and never publishes.** Full Auto does not change that. The agent calls neither
  `SGAP_Queue` nor `SGAP_Publer`; approving a draft is still a person pressing *Approve & Queue*.
- **The findings stay with the draft.** Whatever the channel rules and the quality gate said is stored on
  the row (`gate_report`) and printed on AI Drafts, so the warning does not vanish between writing and
  approving.
- **The campaign name travels.** The name you type (or the page slug, if you leave it empty) is stored on
  every draft and carried into the queue as `utm_campaign`, so GA4 can tell this campaign from the
  evergreen stream.
- **The goal shapes the angle, not the facts.** It goes into the prompt as a direction, with an explicit
  instruction not to state it as news or promise what the page does not say.

On the dashboard, *Campaign agent* asks for the page, the goal, the campaign name and the channels. The
same run is available as the ability `steamgears-autopilot/campaign-drafts` (so Claude can write the
drafts), and a channel that already has a pending draft for the same campaign is skipped — one run writes
at most 10 drafts.

## Feed health (7.69)

In RSS mode the plugin sends no token — Publer polls one feed per channel and posts what it finds — so the
question "can this channel send?" has a different answer than in API mode. *Feed health* is that answer:
for every configured channel it reads the same rows the feed renders and reports one state.

| State | What it means |
| --- | --- |
| `ok` | The feed carries posts with a title, text and (where the channel demands it) a photo |
| `empty` | Nothing to post — Publer sees no new item, and the channel goes quiet |
| `stale` | The newest post is older than the limit (7 days, filter `sgap_feed_stale_days`) |
| `invalid` | A post the feed carries cannot be posted as it stands: no title, no text, or no photo on Instagram/Pinterest |
| `off` | API mode is on, so no feed is in use and there is nothing to check |

Each row also carries the post count, the age of the newest post and the feed address Publer is given, so the
same answer says *why*. A summary counts the states and names the channels that need attention. It is part of
`steamgears-autopilot/channel-health` and `GET /sgap/v1/channel-health` (`feeds` and `feeds_summary`), so one
read-only call answers both halves: whether the channel *can* send, and whether its feed has anything usable
to send.

## Run it from Claude

The plugin registers WordPress *abilities* (WordPress 6.9+), exposed to MCP. A
Claude connected to the site's MCP server (the "Steam" connector) gets these tools,
all admin-only, none of them deleting anything:

| Tool | What it does |
|---|---|
| `steamgears-autopilot/status` | Switches, channels, setup state, why sending is paused, queue counts, pending drafts, recent errors, 30-day results |
| `steamgears-autopilot/channel-health` | Per channel: is a token stored, what is the next step, and which platform numbers actually landed in `sgap_events` (default 90 days). Telegram reports `no_metric` — the Bot API has no per-post numbers — and a channel that is `ready` but `empty` is a token that worked and returned nothing. Read-only; `tools/live_channels.py` uses it to verify P1.5 from outside the site |
| `steamgears-autopilot/list-drafts` | AI drafts (default: waiting for approval) with the page they promote |
| `steamgears-autopilot/review-draft` | `queue` (approve + queue), `approve` or `reject` one draft |
| `steamgears-autopilot/list-queue` | Queue items with status, attempts, errors, tracking links |
| `steamgears-autopilot/queue-post` | Queue a post Claude (or you) wrote. Takes `angle`, `content_type`, `format` and `campaign`, so a hand-written campaign post lands in the queue with the same dimensions the AI posts get (7.25) |
| `steamgears-autopilot/generate` | Run the AI writer now |
| `steamgears-autopilot/campaign-drafts` | One page + a written goal → one drafted post per channel, gated and **saved for review** (never queued or published). Takes `post_id`, `goal`, `channels` and an optional `campaign` (7.68) |
| `steamgears-autopilot/publish` | Run the Publer publisher now |
| `steamgears-autopilot/set-mode` | Autopilot / Full Auto on or off |
| `steamgears-autopilot/update` | Install the newest version from GitHub |
| `steamgears-autopilot/check-keys` | Test the Publer and AI keys (see below) |
| `steamgears-autopilot/check-publer` | Workspaces, accounts, channels without an account |
| `steamgears-autopilot/list-evergreen` | Evergreen pages with budget, expiry, last share and whether they are ready — read-only |
| `steamgears-autopilot/mark-evergreen` | Mark or unmark a post, with an optional budget and expiry date |
| `steamgears-autopilot/recycle-evergreen` | Write and queue the next variation for the due pages now |
| `steamgears-autopilot/meta-audit` | Title and meta-description audit on published posts: missing, too long, too short — read-only |
| `steamgears-autopilot/optimize-site-seo` | Whole-site SEO/AEO/GEO scan in one pass; `fix=true` also writes the missing meta |

Example: "Write today's posts and show them to me" → `generate`, then
`list-drafts`, then `review-draft` for the ones you like.

## General WordPress tools (from v7.26)

The abilities in the `steamgears-tools` category let the site be
run end to end from an MCP client instead of a browser tab. All administrator-only.

| Tool | What it does |
|---|---|
| `steamgears-tools/site-info` | WordPress, PHP, theme, permalinks, timezone, plugin versions, sitemap URLs, content and ability counts |
| `steamgears-tools/get-blog-home-meta` | Read the two Rank Math fields for a homepage showing latest posts |
| `steamgears-tools/update-blog-home-meta` | Update those fields with expected-value checks, including restoring empty fields |
| `steamgears-tools/get-option` | Read one option — refused for any name that looks like a credential |
| `steamgears-tools/update-option` | Write one option from an allowlist; dry run by default, needs `confirm`, returns a 72-hour undo token |
| `steamgears-tools/undo` | Put back the previous value using that token |
| `steamgears-tools/list-plugins` | Installed plugins with version, active state and available updates |
| `steamgears-tools/set-plugin-state` | Activate or deactivate one plugin (nothing is ever deleted) |
| `steamgears-tools/list-themes` | Installed themes and which one is active |
| `steamgears-tools/flush-rewrites` | Rebuild permalink rules |
| `steamgears-tools/flush-caches` | Object cache, Rank Math sitemap cache, LiteSpeed/WP Rocket/W3TC/Autoptimize |
| `steamgears-tools/list-cron` | Scheduled events with next run and recurrence |
| `steamgears-tools/run-cron` | Run one scheduled hook now |
| `steamgears-tools/list-posts` | Any post type with status, date and URL |
| `steamgears-tools/get-post` | One post with content and SEO meta |
| `steamgears-tools/create-post` | Create a post or page (draft by default) with SEO meta |
| `steamgears-tools/update-post` | Change content, status, slug, SEO meta or featured image |
| `steamgears-tools/trash-post` | Move to trash; permanent deletion only for something already trashed |
| `steamgears-tools/list-media` | Media library with id, MIME, URL, alt text |
| `steamgears-tools/upload-media` | Upload from a URL or base64, set alt text and featured image |
| `steamgears-tools/indexnow-submit` | Ping IndexNow with up to 100 URLs |
| `steamgears-tools/indexnow-status` | The key file URL, whether it currently serves the key, and Rank Math's log tail |
| `steamgears-tools/sitemap-audit` | Reads `sitemap_index.xml`, follows every child sitemap, counts URLs, checks one URL |
| `steamgears-tools/list-abilities` | **Every** ability on the site, from every plugin, with its input schema |
| `steamgears-tools/call-ability` | Run any ability by name, after its own permission check |
| `steamgears-tools/mcp-status` | State of this plugin's own MCP credential: client ID and refresh token saved, expiry, verified tool count, why the last renewal failed |
| `steamgears-tools/mcp-refresh` | Renew the MCP access token now, verify it with `initialize` + `tools/list` and store the rotated refresh token |

The last two are the point: `list-abilities` shows what exists — WordPress core,
Rank Math, AI Engine, this plugin — and `call-ability` runs it. New
plugins that register abilities become reachable without another code change.

### MCP access that renews itself (7.44)

The site's MCP credential is a Novamira OAuth pair: the access token lives 3600 seconds and the refresh token
is **rotated** on every renewal, so the old one is dead afterwards. 7.44 moves the renewal onto the site, so
access no longer depends on repository secrets or on a loop running in a sandbox:

- `sgap_mcp_refresh` runs every 30 minutes: it renews, proves the new token with `initialize` +
  `Mcp-Session-Id` + `tools/list`, and writes the rotated refresh token back before anything else.
- *Settings → MCP access* holds the public client ID and the refresh token. The token is a secret (autoload
  off) and is never shown again; an empty field keeps the stored value.
- A token that is issued but does not verify is **not** reported as renewed. The API's own reason
  (`invalid_grant`, `unsupported_grant_type`, an empty `tools/list`) is stored, shown by `mcp-status` and
  raised as a problem in the daily self-check — so the alarm comes from the site.
- A refresh token set in `wp-config.php` is refused with an explanation: the server rotates it, and a
  constant cannot be written back.

Approval is still one owner click: `python3 tools/mcp_oauth.py --start` prints the link, `--finish '<code>'`
saves the pair outside the repo, and the two values are pasted under *Settings → MCP access*.

### IndexNow key

`indexnow-submit` serves its own key rather than borrowing Rank Math's (that key
lives in an option no MCP client may read). The key is generated on first use and
served at `/?sgap_indexnow_key=<key>` and `/sgap-indexnow-<key>.txt`. If the host
firewall blocks the IndexNow crawler, `indexnow-status` reports the probe result
so the failure is visible instead of silent. A 202 from the API only means
"accepted, validation pending"; 200 means the key was found.

## Also in the admin (from v7.4)

Queue page with Re-queue / Delete, *Approve & Queue* / *Approve only* / *Reject*
on drafts, Campaigns (learning matrix, winners and losers), Reports (30-day ROI and
ROAS against the budget, attributed orders), **Evergreen** (mark a page, see its
budget and next share, recycle now), Etsy orders and profit, and Full Auto (suppressed
combinations, reposts).

## Whole-site SEO, GEO and AEO (7.19)

*Content Studio → **Optimise the whole site*** replaces clicking through pages one at a time:

| Button | What it does | Cost |
|---|---|---|
| **Scan the whole site** | Scores every published post and page in one pass against 20 rules, plus three whole-domain checks (llms.txt, sitemap, robots.txt) | Free — database and HTTP only |
| **Scan and fix meta** | Runs the same scan, then writes Rank Math/Yoast title, description and focus keyword for the weakest URLs | One AI call per page, default 8 per round |

Rules by group:

- **SEO** — title and meta length, missing meta, focus keyword, keyword in title, one H1, enough text for the type (post 500 / page 400 words), internal links, image alt text, featured image, slug, duplicate title and duplicate description across the site.
- **AEO** (answer engines) — question-shaped H2/H3, an FAQ block with `FAQPage` schema, a direct answer in the first paragraph, lists or tables.
- **GEO** (generative engines) — the brand named in the opening, quotable numbers, structured data, outbound citations, freshness.

The scan is stored in one option (`sgap_seo_site`) and refreshed lazily once a week when an
administrator opens wp-admin, because WP-Cron is not dependable on this cached host. Body text is
never rewritten by this screen; content suggestions stay in *Optimise SEO of a page*.

## Channel status tells a dead token from a missing one (7.61, tightened 7.64.4 and 7.64.8)

`GET /sgap/v1/channel-health` answers, per channel, which of six states it is in — `ready`,
`needs_refresh`, `missing_token`, `refused`, `needs_scope` or `no_class` — plus the sentence that says
what to do next. `no_class` means the channel's own class did not load: that is a code regression, not
an empty field, and the summary has its own `broken` counter for it so the screen never asks the owner
to paste a token to fix a missing file. Since
7.64.4 a stored token that the provider refuses is **`refused`, not `ready`**: Pinterest records the
401 with a date (`sgap_pinterest_refused`), the report shows `refused_at`, and the summary counts it on
its own line. Saving a new access token forgets the old verdict, and the next successful call clears
it. Before 7.64.4 the one channel the screen called ready answered 401 on every call.

### Article keywords from Command Center (7.92)

Command Center scans every site for new search phrases (its content feed) and sends the waiting article and
guide phrases here with `POST /keywords` once a day, still one way. The weekly article job
(*Settings → Automation → articles per week*) writes from that list **first**, in Command Center's order,
and only asks the AI for its own topics to fill the rest of the week.

- Each phrase carries Command Center's id, `article` or `guide`, an optional planned title and up to 8
  related searches, which the Studio writer answers inside the same article. At most 30, the list replaces the
  previous one, and a list older than 14 days is ignored.
- The answer lists what became a post (`written`: id, post id, status) and `status.writing`. Command Center only
  hands the phrases over (so it does not write the same article itself) when `writing` is true, i.e. articles
  per week is above 0 and the autopilot is on.
- A phrase the site already covers is not written again (7.93.2): a post or page with the same Rank Math
  focus keyword, title (the phrase or the planned title) or slug, also scheduled posts and drafts. It is reported
  under `written` with that post's id and status `exists`, so Command Center marks it done as well.
- A phrase that fails 3 times is not tried again. `/snapshot` shows `status.cc_keywords` (received, active,
  waiting, written, existing, failed).
- The same plugin runs on several sites: the AI topic prompt names the site's own domain.

### Connect Command Center with a link code (7.95)

A new site does not need its WordPress password typed into Command Center. Under Steamgears → System →
Command Center press **Forbind Command Center (linkkode)**: the plugin shows one string, `sgap1.…`, that
works once and for 15 minutes. Paste it into Command Center. Command Center calls `POST /sgap/v1/pair`
on the address inside the string, and the plugin answers once with an application password named
*Command Center* for the administrator who pressed the button, plus the site's domain, name, locale and
whether a shop plugin is active. Only a hash of the code is stored, five wrong codes burn it, and pairing
needs https (localhost excepted). The site never calls Command Center. Revoke the access under
Users → Profile → Application Passwords.

### PHP fatal errors in the self-check (7.108)

The daily self-check reads the end of the PHP error log (`WP_DEBUG_LOG` or `error_log`, at most 256 KB)
and reports the fatal errors of the last 24 hours, grouped by the plugin, mu-plugin or theme they came
from, with the count, the latest time (UTC) and the message. It only reads: nothing is switched off or
cleared. Without a readable log there is no line. Code: `includes/php-fatals.php` (`SGAP_PhpFatals`).

### Instagram gets a photo it accepts (7.107)

Instagram refuses photos narrower than 320 px and photos outside 4:5–1.91:1, so a tall 2:3 pin image or a wide
banner failed there even when the page had other photos. When a post for Instagram needs a photo, the plugin now
takes the first photo on the page that fits (in the 7.103 order: featured image, Rank Math social image, images in
the text). Pinterest and the other channels keep the first photo as before. A photo whose size cannot be read is
used as it is, and when no photo fits, the first one is kept so the queue still names the fix. Instagram posts that
failed on size or shape come back by themselves once a fitting photo is found.

### Failed photo-less posts come back by themselves (7.106)

An Instagram or Pinterest post that failed with *needs a photo* is put back in the queue by the daily health
check once its page has a photo the plugin can use (featured image, Rank Math social image or an image in the
text, see 7.103). Each post is tried again once, a post already queued or published again is skipped, and
nothing is sent outside the normal queue rules.

### A keyword becomes a niche site in Command Center (7.105)

Under Steamgears → System → Command Center, type a keyword, a language and how the site should earn
(*AdSense / annoncer* or *Affiliate*) and press **Send til Command Center**. Command Center (v7.88+) asks every
connected site every 5 minutes with `GET /sgap/v1/deploy-requests`, builds the plan and the articles as
**drafts** and reports back with `POST /sgap/v1/deploy-requests/{id}` (accepted, rejected, deploying, drafts,
live or failed, with a Danish message). The card shows the five newest requests and their status. At most five
can wait, the same keyword only once. The site never calls Command Center, and the request cannot choose a
domain or a plugin: Command Center decides both.

### AI access for ChatGPT (7.94)

*Steamgears Autopilot → AI access* gives an AI client its own login instead of yours. Pick the AI (ChatGPT, Claude,
Gemini), the role (editor or author, never administrator) and whether it may publish. The plugin creates the user
`ai-<client>` and an application password, shown once together with the ready *Basic* key for ChatGPT.

- Connect ChatGPT: *Explore GPTs → Create → Configure → Actions*, import `/wp-json/sgap/v1/openapi`, authentication
  *API key → Basic* with the key from the page. Every operation is marked not consequential, so ChatGPT asks once
  (*Always allow*). There is no delete operation.
- The site enforces the limits: no wp-admin login (the login form refuses it, a login cookie for it is ignored, and it
  cannot edit its own user), no `unfiltered_html`, settings, plugins, themes or users whatever
  the role; without publishing rights new content becomes a draft (live posts can still be edited). Rank Math's title,
  description and focus keyword are writable through the posts REST API for users who can edit posts.
- Every REST call by an AI user is logged (newest 200). *Close access* deletes the key and removes the role; a new key
  replaces the old one.

## Updates

From 7.6 the plugin updates itself from GitHub (`humle93/steamgears-site`):
a newer version shows up under *Plugins* and *Dashboard → Updates* like any plugin (auto-updates
can be switched on there), and the Steamgears dashboard has an **Update now** button. Claude can
run it too (`steamgears-autopilot/update`). Release zips live on GitHub Releases (`dist/steamgears-autopilot-v<version>.zip` locally — never commit `.zip` files under `plugins/`), so a release is: bump the version, update `CHANGELOG.md` and `ROADMAP.md`, merge to `main`, and publish the release zip — then click update. The click is the deploy; nothing changes on the site before it, because the MCP surface can read plugins but cannot install or activate them.

### Shipping a release

1. Bump `Version:` in `steamgears-autopilot.php` and `SGAP_VERSION`, and add the top entry in `CHANGELOG.md` (`python3 tools/patch_notes.py --check`).
2. Build the release archive locally into `dist/` (never in `plugins/`):
   `python3 tools/release.py --build-zip --out dist`
3. Run `php plugins/tests/smoke.php` (1800+ checks, 0 PHP warnings) and `python3 tools/fejlscan.py`. CI repeats
   both, plus `php -l` on PHP 8.0–8.5 and WordPress 6.4 / 7.1 / latest. The plugin is also exercised inside
   a real WordPress: `bash plugins/tests/integration.sh` (needs `php` with `mysqli`, `wp-cli`, `curl` and a
   reachable MySQL; 254 checks, including the model rules, the OpenRouter key checks and evergreen recycling) — it installs
   WordPress, activates the plugin, runs the in-process, admin-tool and automation suites, then hits `/go/`,
   the feeds, the REST routes and uninstall over HTTP. On WordPress 6.4 the same run passes 184 checks;
   the ability groups are skipped because the Abilities API starts at 6.9. The model dropdown is proven
   against the real catalogue with `curl -s -o /tmp/models.json https://openrouter.ai/api/v1/models` and
   `SGAP_LIVE_CATALOG=/tmp/models.json php plugins/tests/smoke.php` — every `<option>` must match an id
   OpenRouter actually offers.
4. Commit code, tests, `CHANGELOG.md`, `README.md` and `ROADMAP.md` together (without any `.zip` in git) and push to `main`.
5. **Click *Plugins → Update*** (or *Dashboard → Updates*). Auto-updates can be switched on in the same
   screen, which makes step 5 happen on its own after the next WP-Cron run.

Check that the release landed, in this order — each step can hide the previous one:

- `wp_get_plugins` reports the new version with `active: true`.
- A feature from the release answers from the site. For 7.22: a post that fails a `block` check is refused
  and the reason is named. `check-post` proves the decision without writing; a `queue-post` refusal also
  proves the gate sits inside the queue, but needs the site's MCP access to allow writes.
- A release with an ability answers too: `meta-audit` (7.23) returns the worst posts with their title and
description lengths and writes nothing.
- `steamgears-autopilot/status` shows the new setting — `quality_gate: {mode, banned_words}` for 7.22,
  `utm_campaign` under *General* for 7.24 (and `check-post` still writes nothing).

> **7.22.0 was the live release when this was written; 7.24.0 ships the campaign name (7.23.0 shipped the
> `meta-audit` ability).** The proof steps below are unchanged, and the update click is still the deploy.
>
> **7.22.0 measured live.** Measured 2026-11-02 after the update click: both `wp_list_plugins` and
> `steamgears-autopilot/status` report 7.22.0. Two owner-side settings limit what can be proven: *Banned words*
> is empty (so that check cannot fire) and AI Engine's *Drafts Only* refuses `queue-post` before the gate sees it.
> Site-side status and the measurements are in [`docs/roadmap.md`](../../docs/roadmap.md) §2b.

## Setup

1. **Publer**: on Professional keep *Publish mode = RSS feeds* and add the feeds
   (see above); steps 2–3 are only for the API mode. On Business: Settings →
   Access & Login → API Keys → create a key with the scopes `workspaces`,
   `accounts`, `posts`, `media`.
2. In WordPress: *Steamgears → Settings → Publer*: paste the API key, save, then
   click **Test Publer** on the dashboard. It lists your workspaces (copy the id
   into *Publer workspace id*, save) and then your connected accounts.
3. *Channels*: e.g. `facebook, instagram, pinterest`. For Pinterest also set the
   board id. Instagram and Pinterest need a featured image on the post.
4. *AI*: the **OpenRouter** key alone (one key in front of hundreds of models from many
   providers — the address is fixed to `https://openrouter.ai/api/v1` and there is no default
   model, so pick one from the live list).
5. *General*: switch **Autopilot** on. Leave **Full auto** off at first and approve
   the drafts by hand until you like the tone.
6. Use **Generate posts now** / **Publish queue now** on the dashboard to try it
   without waiting for the cron.

**Key test.** Saving a Publer or OpenRouter key (or the workspace, channels or model)
tests it straight away — OpenRouter with a single-token chat call to the chosen model,
because its `/models` answers without a key and would call every key valid; the result appears at the top
of the page and on the dashboard (✓/✗), and *Test API keys* repeats it. Publer: key valid, scopes,
workspace (filled in automatically when the key has only one), an account for
every channel, Pinterest board set. OpenRouter: key valid and model offered by
`/models` and answerable by `/chat/completions`.

## Real cron (publishing on time)

WP-Cron only runs when the site gets visits, so a quiet site or a full page cache
can delay the 15-minute publisher. Add a real cron job on the host (or an external
service such as cron-job.org) that calls the site every 5 minutes:

```
*/5 * * * * curl -s https://steamgears.eu/wp-cron.php?doing_wp_cron > /dev/null 2>&1
```

If `DISABLE_WP_CRON` is set in `wp-config.php`, WordPress never runs cron on page
loads, so the external job is required.

Tools → Site Health shows the check *Autopilot publishing cron*:

- **Critical** when the publisher is 30 minutes or more overdue (the same warning
  appears on the dashboard).
- **Recommended** when `DISABLE_WP_CRON` is set, as a reminder to keep the external job running.
- **Good** when the publisher is on time.

## API keys

Tokens are never shown again in Settings once saved (leave the field empty to keep
the value, tick *Clear* to remove it). They are not autoloaded on page views.

You can also keep them out of the database entirely by putting them in
`wp-config.php`. The setting is then locked in the admin:

```php
define('SGAP_PUBLER_API_KEY', '...');
define('SGAP_AI_API_KEY', '...');
define('SGAP_TELEGRAM_BOT_TOKEN', '...');
// SGAP_PINTEREST_TOKEN, SGAP_INSTAGRAM_TOKEN, SGAP_TIKTOK_TOKEN, SGAP_YOUTUBE_TOKEN,
// SGAP_ETSY_OAUTH_TOKEN, SGAP_ETSY_REFRESH_TOKEN, SGAP_MERCHANT_FEED_SECRET
```

## Click tracking

Every queue item gets a short link `https://steamgears.eu/go/<id>/`. Use that link
in the post instead of the raw URL; an id that is not a queue item falls back to the front page. A visit:

1. logs a `click` event (bots and link-preview crawlers are ignored),
2. sets a first-party cookie `sgap_click` (30 days, HttpOnly),
3. redirects to the UTM-tagged destination (only steamgears.eu and etsy.com;
   add hosts with the `sgap_redirect_hosts` filter).

Register `sgap_click` in Complianz as a statistics cookie.

## REST API — `/wp-json/sgap/v1`

Auth: an administrator's **application password** (Users → Profile → Application
Passwords), sent as HTTP Basic auth.

The publisher above uses the same queue. The API is for other tools that want to
add posts or read the numbers.

| Method | Path | Purpose |
|---|---|---|
| POST | `/queue` | Add a post. Required: `channel`, `title`, `destination_url`. Optional: `body`, `image_url`, `angle`, `content_type`, `format`, `post_id`, `scheduled_at` (site wall-clock, e.g. `2026-12-25 10:00`), `campaign` (utm_campaign for this post; empty = the setting), `force` (queue despite gate findings), `remind` (hand it to the owner), `status` (`queued`/`draft`). Returns `id`, `tracking_url`, `utm_url`. Same channel + URL + title again → `409`. |
| GET | `/queue/due` | Next posts to publish (optional `?channel=`). Respects Autopilot on/off, quiet hours, daily cap and batch size. Returned items are marked `sending`. |
| POST | `/queue/<id>/status` | `status=published`, `status=failed&error=...` (retried up to 3 times, then `failed`), or `status=queued` to retry now with a reset attempt count. |
| POST | `/drafts` | Add an AI draft for approval in WP (fields as the `sgap_ai_drafts` table). |
| GET | `/drafts?status=approved` | Drafts approved in WP, ready to queue. |
| POST | `/drafts/<id>/status` | `pending` / `approved` / `rejected` / `used`. |
| GET/POST | `/keywords` | Article and guide phrases from Command Center (7.92). POST `{"items": [{"id", "keyword", "type": "article"/"guide", "title", "related": [], "score"}]}` replaces the list; the answer has `saved`, `skipped`, `written` and `status`. |
| GET | `/stats?days=30` | Events per channel, learning table, queue status counts. |
| GET | `/snapshot?days=30&limit=100` | Everything in one read-only call, for an outside dashboard (Command Center): queue, drafts, results per channel and per day, conversions, learning, suppression, reposts, Etsy orders, settings (secrets only as set/not set) and health. |
| GET/POST | `/suppression` | List, or block/reduce a channel+angle+type+format combination (Full Auto skips blocked ones). |
| GET/POST | `/reposts` | List, or record a repost of a winner (max `repost_max`). |
| POST | `/etsy/orders` | Import an Etsy order (`etsy_order_id`, `revenue`, `fees`, `shipping`, ...). |

Example:

```bash
curl -u "juno:xxxx xxxx xxxx xxxx" -X POST https://steamgears.eu/wp-json/sgap/v1/queue \
  -d channel=pinterest -d title="Steampunk goggles" \
  -d destination_url=https://steamgears.eu/steampunk-goggles/
```

## Maintenance

A daily WP-Cron job (`sgap_daily_cleanup`) puts posts claimed through the REST API
but never reported back in the queue and deletes raw events and unconverted clicks older than 180 days
(`sgap_event_retention_days` filter). Totals are kept in `sgap_learning`.

Deleting the plugin (not just deactivating) removes all its tables and settings.

## Roadmap and known gaps

The audit behind this release and the prioritised roadmap with effort estimates live in
[ROADMAP.md](ROADMAP.md). Two things worth knowing before you rely on this
unattended:

- A post that fails is retried with backoff (5 → 15 → 45 minutes) and then stays `failed` in the queue.
  Settings → Alerts mails you when that happens and when the queue is running dry; `daily` mode collects
  both into one digest after the self-check. Give a channel its own cap (`channel_caps`, e.g.
  `pinterest=2, facebook=3`) and it gets its own runway, so a quiet channel is named even when the total
  looks healthy. The cap is also a ceiling: once a channel has published or started sending its cap for the
  day, the publisher skips that channel and the rest of the queue still goes out.
- Every attempt is also written to the **Publish log**: channel, outcome, HTTP status, a response excerpt and
  the actor (cron, admin, REST, WP-CLI). The queue shows the current state; the log keeps the history the
  `error` column overwrites. Rows are kept for `audit_keep_days` (default 90, `0` = forever) and pruned by
  the daily maintenance job.
- Etsy is a manual import: there is no Etsy API client, and the five Etsy fields were removed from Settings
  in 7.33.4. Publishing goes through Publer (RSS feeds or API), and `/etsy/orders` takes the import.
