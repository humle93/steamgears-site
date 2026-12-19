---
phase: 01-onboarding
plan: 01-01
subsystem: gsd-onboarding
tags: [onboarding, codebase-map, projektstatus, requirements, roadmap, state]
completed: 2026-12-02
normalized: 2026-12-10
status: complete
provides:
  - .planning/PROJECT.md
  - .planning/REQUIREMENTS.md
  - .planning/ROADMAP.md
  - .planning/STATE.md
  - .planning/config.json
  - .planning/codebase/ARCHITECTURE.md
  - .planning/codebase/STACK.md
  - .planning/codebase/STRUCTURE.md
  - .planning/codebase/CONVENTIONS.md
  - .planning/codebase/TESTING.md
  - .planning/codebase/INTEGRATIONS.md
  - .planning/codebase/CONCERNS.md
  - .planning/phases/01-onboarding/SUMMARY.md
---

# Fase 01 — onboarding

_(Normaliseret kopi af [`SUMMARY.md`](SUMMARY.md) med GSD-frontmatter, så `gsd-tools.cjs` registrerer `01-01-SUMMARY.md` mod `01-01-PLAN.md`; den oprindelige `SUMMARY.md` fra 2026-12-02 er bevaret uændret, og `.planning/codebase/` blev den 2026-12-10 synkroniseret til de 7 kanoniske GSD-dokumenter og `7.118.0`/`7.119.0`.)_

**Mål:** Kortlæg repoet i `.planning/codebase/` og byg PROJECT / REQUIREMENTS / ROADMAP / STATE ud fra
det målte indhold — ikke ud fra README's påstande.

**Status:** færdig 2026-12-02 (opdateret og GSD-normaliseret 2026-12-10).

## Hvad der blev lavet

| Fil | Indhold |
| --- | --- |
| `.planning/PROJECT.md` | Hvad repoet er, hvem det er for, hvad det ikke er, verificeret tilstand |
| `.planning/REQUIREMENTS.md` | 23–24 nummererede krav med værn og kilde |
| `.planning/ROADMAP.md` | Milestones og GSD-faser, ordnet efter sitets og pluginnets målte tilstand |
| `.planning/STATE.md` | Position, status, blokeringer og genoptagelseskommandoer |
| `.planning/config.json` | Sprog, workflow-konfiguration og GSD-skemanøgler |
| `.planning/codebase/OVERVIEW.md` | Repoets tre lag, grænser og størrelse |
| `.planning/codebase/ARCHITECTURE.md` | Arkitektur, dataflow og grænser mellem repo, CI og live WordPress |
| `.planning/codebase/STACK.md` | Python 3 stdlib, PHP 8.2+/8.3+, SQLite E2E og GitHub Actions |
| `.planning/codebase/STRUCTURE.md` | Mappekort og plugin-moduler |
| `.planning/codebase/ENTRYPOINTS.md` | Status, værn, plugin, release, workflows, måling |
| `.planning/codebase/CONVENTIONS.md` | Sprog, procenter, AUTO-blokke, plugin- og git-regler |
| `.planning/codebase/TESTING.md` & `TESTS.md` | Testlag (`smoke.php`, WP 7.2 SQLite E2E, Python unittests) |
| `.planning/codebase/BUILD-AND-RUN.md` | Miljø, setup og de faktiske kommandoer |
| `.planning/codebase/INTEGRATIONS.md` | Eksterne API'er, Command Center REST-bro, MCP og OAuth |
| `.planning/codebase/CONCERNS.md` | Teknisk gæld, driftsrisici og sikkerhedsværn |
| `README.md` | Én række, så `.planning/STATE.md` ikke er forældreløs (AGENTS.md §5) |

## Hvad der blev målt (oprindelig baseline 2026-12-02)

- `python3 projektstatus.py --check` → **OK for 11 projekter, 407 historik-rækker, ingen drift** (pr. 2026-12-10: **13 projekter**, **0 drift**).
- Plugin i repo ved onboarding: **7.102.2** (pr. 2026-12-10: **7.119.0**, `1 895` smoke-checks PASS).
- `plugins/` indeholdt 97 PHP-filer ved onboarding; ingen `package.json`/`composer.json`.
- Butikken udefra: tom målt 29/11 — butiksdelen blev efterfølgende fjernet fra repoet 2/12 og fra live-DB (`37` tabeller) 10/12.

## Hvad der ikke blev kørt ved onboarding 2/12

- `php -l`, `plugins/tests/smoke.php`, `gelato-order.php` og `integration.sh`: PHP fandtes ikke i onboarding-sandkassen 2/12 og blev derfor ærligt markeret som ikke-kørt (efterfølgende kørt og verificeret grøn på PHP `8.3.6` den 10/12).
- Ingen browser, Lighthouse eller uautoriseret live-måling under onboarding.

## Beslutninger

1. **Butikkens tilstand kommer før alle andre spor**, fordi den blokerede enhver katalogmåling (løst ved butiksfjernelse og Relaunch-plan 8/12–10/12).
2. **Plugin-versionen på live er sit eget tidlige milestone** — repo og live holdes adskilt indtil eksplicit live-opgradering.
3. **Ejer-blokerede poster står som blokeringer, ikke som faser agenten kan udføre uden gate.**
4. **`.planning/` er føjet til README**, så den nye dokumentation ikke er forældreløs.
