---
phase: 05-forum-og-reddit
verified: 2026-12-17T20:03:00Z
status: passed
score: 2/2 must-haves verified
---

# Phase 5: Forum og Reddit i drift (`F6`) — Verification

## Observable Truths

| # | Truth | Status | Evidence |
| ---: | --- | --- | --- |
| 1 | Forum-siden med `[steamgears_forum]` er aktiv på `steamgears.eu` (`7.119.0+`), indlæser kun `assets/forum.css` på forum-sider, udskriver gyldig `DiscussionForumPosting` JSON-LD på tråde og har `reddit_sub` term meta på tavlerne. | **VERIFIED** | `Autopilot 7.119.5` aktiv; WP Page `2512` (`/forum/`, `publish`) har `[steamgears_forum]`; alle 4 tavler (`215–218`) har `reddit_sub = "steampunk"`; `.sgf-boards`/`.sgf-thread` CSS indlæses kun på `/forum/` og `/forum/<tråd>/` (`False` på `/` og `/what-is-gaslamp-fantasy/`); tråd `ID 2518` (`/forum/steampunk-goggles-what-to-buy-and-skip/`) udskriver gyldig `DiscussionForumPosting` JSON-LD. |
| 2 | Spor A (valgt af ejeren 2026-12-10): Reddit REST-ruter og UTM-delingslinks (`utm_source=reddit&utm_medium=forum&utm_campaign=<tavle>`) er verificeret live uden Reddit API-nøgler og uden eksponerede hemmeligheder, og `F6` lukkes med eksplicit `scope_change_pending` i `projektstatus.json`. | **VERIFIED** | UTM-link `?utm_source=reddit&utm_medium=forum&utm_campaign=workshop` svarer HTTP `200` med ren canonical; REST-ruterne `/sgap/v1/forum/topics`, `/reddit/status` og `/reddit/radar` afviser offentlig adgang med `401` og svarer `200` autentificeret med `0` secret-læk; `F6` (`0,1/0,1 d`) lukket med `scope_change: true` til `3,0/3,0 d` (`100 %`, `verified: true`). |

## Required Artifacts

- [`docs/library/forum-reddit-f6-live-2026-12-17.md`](../../../docs/library/forum-reddit-f6-live-2026-12-17.md) — komplet live-målerapport
- [`reports/forum-reddit-f6-live-2026-12-17.pdf`](../../../reports/forum-reddit-f6-live-2026-12-17.pdf) — PDF renderet med `tools/md_to_pdf.py`
- [`projektstatus.json`](../../../projektstatus.json) — `forum` på `3,0 af 3,0 d` (`100 %`, `verified: true`)
