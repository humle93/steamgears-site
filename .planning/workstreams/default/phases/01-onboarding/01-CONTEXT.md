# Phase 1: Onboarding og kodebasekort - Context

**Gathered:** 2026-12-02 (normaliseret til GSD-konvention 2026-12-10)
**Status:** Complete

<domain>
## Phase Boundary

Phase 1 etablerer det målte GSD-styringslag i `.planning/` for `humle93/steamgears-site` uden at ændre produktionskode eller procenter i `projektstatus.json`:

1. Kortlægning af hele kodebasen i `.planning/codebase/` (arkitektur, struktur, stack, indgange, konventioner, testlag, integrationer og bekymringer) på dansk med engelske tekniske termer.
2. Udledning af `.planning/PROJECT.md`, `.planning/REQUIREMENTS.md` (`REQ-1` til `REQ-24`), `.planning/ROADMAP.md` og `.planning/STATE.md` direkte fra målte repo-filer (`AGENTS.md`, `projektstatus.json`, `plugins/steamgears-autopilot/`, `tools/` og `.github/workflows/`) frem for antagelser.
3. Fastholdelse af repoets ufravigelige værn: `python3 projektstatus.py --check` som autoritativ statuskilde (nul håndredigering i `AUTO:`-blokke), `tools/commit_check.py` for commit-procenter, `draft-first`-politik og referencelink fra `README.md` så `.planning/` ikke er forældreløs (jf. `AGENTS.md` §5).

</domain>

<decisions>
## Implementation Decisions

### D-01: Målt sandhed frem for påstande
- `projektstatus.json` og `projektstatus.py` forbliver eneste kilde til procenter; `.planning/STATE.md` og `.planning/ROADMAP.md` gengiver de beregnede tal og opdeler aldrig fiktive procenter.
- Ejer-blokerede konti/paneler og det pausede projekt `KABINE` (`bilinterioer`) dokumenteres eksplicit som blokeringer/pauser, så agenter ikke forsøger at gætte legitimationsoplysninger eller publicere uden godkendelse.

### D-02: Ingen forældreløse dokumenter (`AGENTS.md` §5)
- `.planning/STATE.md` refereres direkte fra rod-`README.md`, og alle dokumenter skrives på dansk med tekniske termer på engelsk (`REQ-7`, `REQ-9`).

</decisions>

<canonical_refs>
## Canonical References

- `AGENTS.md` (§1–§8 arbejdsregler, procenter, værn og pluginarkitektur)
- `docs/agent-profil.md` (adgangsmatrix, verificerede fakta og opskrifter)
- `projektstatus.json` & `projektstatus.py`
- `plugins/steamgears-autopilot/steamgears-autopilot.php` & `plugins/steamgears-autopilot/ROADMAP.md`
- `tools/natlige-vaern.sh` & `tools/gsd_manager.py`

</canonical_refs>

---
*Phase: 01-onboarding*
*Context gathered: 2026-12-02 (normaliseret 2026-12-10)*
