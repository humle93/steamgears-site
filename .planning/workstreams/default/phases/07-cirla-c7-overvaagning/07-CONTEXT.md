# Phase 7: Cirla C7-overvågning - Context

**Gathered:** 2026-12-10 (afstemt mod `projektstatus.json` `cirla`: **98,3 %**, `2,95 af 3,0 d` — **slukket af ejeren 28/11 2026**)
**Status:** Betinget / i bero — må **kun** udføres hvis ejeren aktivt beslutter at genaktivere Cirla

<domain>
## Phase Boundary

Phase 7 dækker de allersidste **`0,05 d`** af `C7 — fra test til produktion (§9.6)` (`0,55 af 0,6 d`; samlet projekt `2,95 af 3,0 d`, **98,3 %**) på **Cirla — AI-indholdsmodul**:

- **Hård forudsætning (ejer-beslutning 28/11 2026):** Ejeren slukkede Cirla den 28/11 2026. Ingen agent, cron eller CI-kørsel må tænde Cirla igen uden en **udtrykkelig ny ordre fra ejeren**. Ønsker ejeren fortsat at holde Cirla slukket, forbliver Cirla urørt på `98,3 %` (`2,95 af 3,0 d`), og intet ændres på sitet.
- **Hvad der allerede er målt (`2,95 af 3,0 d`):**
  - Rolle `cirla_operator` (`read` + `sgap_cirla_run`), sikkerhedsafgrænsning (`403`/`409`/`429`), de 4 MCP-abilities, et rigtigt AI-kald (`cirla-social-suggestions` over OpenRouter uden auto-publicering) og MCP-kald med brugerens eget token blev målt live 11/11 og 16/11 2026 (`docs/library/cirla-c7-produktion-2026-11-11.md`).
  - Overvågningsscriptet `tools/cirla_watch.py` (med 12 offline-fixtures) er koblet på `.github/workflows/novamira-keepalive.yml` og skriver til `reports/cirla-c7-observationer.json`.
- **Hvad de sidste `0,05 d` kræver (hvis og kun hvis ejeren genaktiverer Cirla):**
  1. Opgraderet plugin (`7.119.0+`, Phase 3) samt gyldige `NOVAMIRA_REFRESH_TOKEN` og `NOVAMIRA_SECRETS_TOKEN` i GitHub Secrets (eller tilsvarende autoriseret 24-timers målekørsel).
  2. Ejerens eksplicitte genaktivering af Cirla-modulet og et sammenhængende **24-timers live-vindue** med mindst **to** observationer (`>= 24 t` mellemrum) i `reports/cirla-c7-observationer.json`, hvor Cirla forbliver tændt med planlagt cron, synlige abilities og `0` uforklarede tilbagefald/deaktiveringer.

</domain>

<decisions>
## Implementation Decisions

### D-01: Opt-in ejer-gate (slukket som standard)
- Planens første task er en eksplicit `checkpoint:decision`-gate: siger ejeren *"lad Cirla forblive slukket"*, afsluttes intet kunstigt i `projektstatus.json`, og Cirla forbliver ærligt stående på `98,3 %` uden sideeffekter på `steamgears.eu`.

### D-02: Bevarelse af `draft-first` og dagligt kreditloft
- Selv ved en eventuel 24-timers C7-overvågning kører Cirla udelukkende inden for sit daglige kreditloft og med `draft-first`-garanti (ingen automatisk udgivelse af indlæg eller sociale opslag).

</decisions>

<canonical_refs>
## Canonical References

- `projektstatus.json` (`cirla`: `c1`–`c7`)
- `.planning/STATE.md` (`Cirla (C7, 98,3 %): slukket af ejeren 28/11`)
- `docs/library/cirla-c7-produktion-2026-11-11.md`
- `docs/library/cirla-modul-2026-11-10.md`
- `tools/cirla_watch.py`
- `.github/workflows/novamira-keepalive.yml`
- `reports/cirla-c7-observationer.json`

</canonical_refs>

---
*Phase: 07-cirla-c7-overvaagning*
*Context gathered: 2026-12-10*
