# Phase 5: Forum og Reddit i drift (F6) - Context

**Gathered:** 2026-12-10 (afstemt mod `projektstatus.json` `forum`: **96,7 %**, `2,9 af 3,0 d`, kun `F6` `0 af 0,1 d` udestår)
**Status:** Ready for owner Reddit track/app gate

<domain>
## Phase Boundary

Phase 5 lukker de sidste **`0,1 d`** (`F6 — live install og første link post`) på projektet **Forum + Reddit (`P5`)**, hvor hele kode-, test- og dokumentationsbasen (`F1` forum-kerne `1,2 d`, `F2` Reddit-klient og kø `0,8 d`, `F3` radar og UTM-attribution `0,3 d`, `F4` admin/settings/REST `0,3 d`, `F5` tests/zip/PDF `0,3 d` = **`2,9 af 3,0 d`**, `96,7 %`) allerede er leveret og integreret i `Steamgears Autopilot`:

1. **Aktivering af forum-siden på `steamgears.eu`:**
   - Oprettelse/aktivering af en forum-side med `[steamgears_forum]`-shortcoden (indlæser kun `assets/forum.css` på forum-sider og udskriver gyldig `DiscussionForumPosting` JSON-LD) samt tildeling af `reddit_sub` term meta på forum-tavlerne.
2. **Ejerens sporvalg for Reddit-delingen (`Spor A` vs. `Spor B`):**
   - **Spor B (fuld API-vej — standardkravet i `ROADMAP.md` og `F6`):** Ejeren opretter en Reddit `script`-app på `reddit.com/prefs/apps` og gemmer `client_id`, `client_secret`, Reddit-brugernavn/adgangskode (eller OAuth `refresh_token`) under *Steamgears → Settings → Keys* (Reddit-kortet har trin-for-trin-guide fra `P43`). Derefter verificeres første rigtige link post i `sgap_reddit_posts` (med `utm_source=reddit&utm_medium=forum&utm_campaign=<tavle>`) og korrekt `refresh_token`-rotation over **to** kørsler.
   - **Spor A (14-dages manuel UTM-vej — `docs/library/reddit-spor-a-14-dage-2026-11-09.md`):** Hvis ejeren fravælger Reddit API / script-app (fx pga. Reddits app-godkendelseskrav) og vælger manuel deling med pluginnets færdige UTM-links fra radaren, må `F6` kun lukkes via en eksplicit `scope_change_pending` i `projektstatus.json` der dokumenterer overgangen til Spor A. Uden `scope_change` kræver `100 %` (`verified: true`) i `F6` fortsat Spor B's rigtige link post og 2 token-rotationer.

</domain>

<decisions>
## Implementation Decisions

### D-01: Ingen spam og streng respekt for subreddit-regler og backoff
- Reddit-køen i `F2` håndhæver maks. `2` posts/døgn, `90` minutters minimumsinterval, dublet-værn og eksponentiel backoff (`5 → 15 → 45 min`, terminal `failed` efter 3. forsøg). Første live link post skal sendes til et relevant/eget test- eller mål-subreddit godkendt af ejeren.

### D-02: Ærlig `verified: true`-regel (`AGENTS.md` §1 & §4)
- Vælger ejeren **Spor B**, sættes `f1`–`f6` til `verified: true` (`3,0 af 3,0 d`, `100 %`) når både `sgap_reddit_posts`-rækken og 2 målte token-rotationer foreligger.
- Vælger ejeren **Spor A**, må API-kravet ikke markeres opfyldt i stilhed; i stedet registreres scope-ændringen eksplicit i `projektstatus.json` (`scope_change_pending`) efter målt forum-side + UTM-attribution.

</decisions>

<canonical_refs>
## Canonical References

- `projektstatus.json` (`forum`: `f1`–`f6`, `blocked_by`)
- `docs/library/forum-reddit-2026-11-09.md`
- `docs/library/reddit-opsaetning-2026-11-09.md`
- `docs/library/reddit-spor-a-14-dage-2026-11-09.md`
- `plugins/steamgears-autopilot/includes/forum.php` & `includes/reddit.php`
- `plugins/steamgears-autopilot/assets/forum.css`

</canonical_refs>

---
*Phase: 05-forum-og-reddit*
*Context gathered: 2026-12-10*
