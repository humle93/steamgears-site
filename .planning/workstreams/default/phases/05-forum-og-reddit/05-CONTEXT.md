# Phase 5: Forum og Reddit i drift (F6) - Context

**Gathered:** 2026-12-10 (afstemt mod `projektstatus.json` `forum`: **96,7 %**, `2,9 af 3,0 d`, kun `F6` `0 af 0,1 d` udestår)
**Status:** Spor A låst af ejeren 2026-12-10 — afventer kun live-aktivering af `[steamgears_forum]` på `7.119.0+`

<domain>
## Phase Boundary

Phase 5 lukker de sidste **`0,1 d`** (`F6 — live install og første UTM-deling`) på projektet **Forum + Reddit (`P5`)**, hvor hele kode-, test- og dokumentationsbasen (`F1` forum-kerne `1,2 d`, `F2` Reddit-klient og kø `0,8 d`, `F3` radar og UTM-attribution `0,3 d`, `F4` admin/settings/REST `0,3 d`, `F5` tests/zip/PDF `0,3 d` = **`2,9 af 3,0 d`**, `96,7 %`) allerede er leveret og integreret i `Steamgears Autopilot`:

1. **Aktivering af forum-siden på `steamgears.eu`:**
   - Oprettelse/aktivering af forum-siden med `[steamgears_forum]`-shortcoden (indlæser kun `assets/forum.css` på forum-sider og udskriver gyldig `DiscussionForumPosting` JSON-LD) samt tildeling af `reddit_sub` term meta på forum-tavlerne.
2. **Låst ejerbeslutning (2026-12-10): `Spor A` (manuel 14-dages UTM-deling uden Reddit API-nøgler):**
   - Ejeren har d. **2026-12-10** valgt **Spor A** (`docs/library/reddit-spor-a-14-dage-2026-11-09.md`): der oprettes **ingen** Reddit `script`-app og indsættes ingen Reddit API-nøgler. I stedet bruges pluginnets radar og færdigbyggede UTM-delingslinks (`utm_source=reddit&utm_medium=forum&utm_campaign=<tavle>`).
   - Jf. `AGENTS.md` §1 & §4 registreres overgangen fra API-kørsel til Spor A ved live-afslutningen med en eksplicit `scope_change_pending` i `projektstatus.json`.

</domain>

<decisions>
## Implementation Decisions

### D-01 (Låst 2026-12-10): Spor A valgt frem for Reddit Data API (`Spor B`)
- Ejeren har valgt **Spor A (manuel 14-dages UTM-deling uden Reddit API-nøgler)** — nul API-ansøgning, nul `refresh_token`-vedligeholdelse.

### D-02: Ærlig `verified: true`-regel med eksplicit `scope_change_pending` (`AGENTS.md` §1 & §4)
- Når `[steamgears_forum]`-siden, `DiscussionForumPosting` JSON-LD og radar/UTM-delingslinks er verificeret live på `steamgears.eu` (`7.119.0+`), lukkes `F6` (`3,0 af 3,0 d`, `100 %`, `verified: true`) sammen med en eksplicit `scope_change_pending`-sætning i `projektstatus.json`, der dokumenterer ejerens valg af Spor A frem for Reddit API.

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
