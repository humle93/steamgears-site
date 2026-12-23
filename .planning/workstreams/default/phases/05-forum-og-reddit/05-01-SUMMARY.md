---
phase: 05-forum-og-reddit
plan: 01
subsystem: forum-reddit
tags:
  - forum
  - reddit
  - spor-a
  - json-ld
  - novamira-mcp
provides:
  - Live-verificeret [steamgears_forum] (Page 2512) og tråd 2518 på steamgears.eu (Autopilot 7.119.5)
  - Verificeret CSS-isolering af assets/forum.css og DiscussionForumPosting JSON-LD på trådsiden
  - Verificeret Spor A REST-sikkerhed (401 offentligt, 200 autentificeret, 0 secret-læk) og UTM-delingslinks med ren canonical
  - Arkiveret rapport + A4-PDF og lukket Forum + Reddit (P5) på 3,0 af 3,0 d (100 %, verified: true) med eksplicit scope_change
key-files:
  created:
    - docs/library/forum-reddit-f6-live-2026-12-17.md
    - reports/forum-reddit-f6-live-2026-12-17.pdf
    - .planning/phases/05-forum-og-reddit/05-VERIFICATION.md
    - .planning/phases/05-forum-og-reddit/05-01-SUMMARY.md
  modified:
    - projektstatus.json
    - docs/projektstatus.md
    - docs/samtalepunkter.md
    - docs/library/README.md
    - .planning/STATE.md
    - .planning/ROADMAP.md
completed: 2026-12-17
status: completed
---

# Phase 5 Plan 01: Forum og Reddit i drift (`F6`, Spor A) — Summary

**`Forum + Reddit — trafikaccelerator (P5)` er verificeret i fuld live-drift på `steamgears.eu` (`Autopilot 7.119.5`) og lukket fra `2,9 af 3,0 d` (`96,7 %`) til `3,0 af 3,0 d` (`100 %`, `verified: true`) på det ejer-valgte Spor A (manuel UTM-deling uden Reddit API-nøgler).**

## Leveret og målt live (17/12 2026)

1. **Live forum & tavler (`[steamgears_forum]`):**
   - WP Page `2512` (`/forum/`, `status: publish`) og første tråd `ID 2518` (`/forum/steampunk-goggles-what-to-buy-and-skip/`, `workshop`) svarer begge HTTP `200`.
   - Samtlige 4 `sgap_board`-tavler (`215` `cosplay`, `216` `workshop`, `217` `buying`, `218` `builds`) har `reddit_sub = "steampunk"`, `reddit_default_sub = "steampunk"` og `reddit_auto_share = false`.
2. **CSS-isolering & Schema.org `DiscussionForumPosting`:**
   - Forum-CSS (`.sgf-boards`, `.sgf-thread`) indlæses kun på `/forum/` og `/forum/<tråd>/` og er bekræftet fraværende (`False`) på både `/` og almindelige artikler (`/what-is-gaslamp-fantasy/`).
   - Gyldig `DiscussionForumPosting` JSON-LD udskrives kun på trådsiden (`ID 2518`), ikke på forsiden eller `/forum/`-indekset.
3. **Spor A UTM-flow, REST-værn og repo-afslutning:**
   - UTM-delingslinket `?utm_source=reddit&utm_medium=forum&utm_campaign=workshop` svarer HTTP `200` og bevarer ren canonical URL uden query-streng.
   - REST-ruterne (`/wp-json/sgap/v1/forum/topics`, `/reddit/status`, `/reddit/radar`) kræver autentificering (`401` offentligt, `200` via MCP med `0` secret-læk).
   - Rapport ([`docs/library/forum-reddit-f6-live-2026-12-17.md`](../../../docs/library/forum-reddit-f6-live-2026-12-17.md)) og PDF ([`reports/forum-reddit-f6-live-2026-12-17.pdf`](../../../reports/forum-reddit-f6-live-2026-12-17.pdf)) er genereret, og `F6` (`0,1 / 0,1 d`) er lukket med `scope_change: true` i `projektstatus.json`.
