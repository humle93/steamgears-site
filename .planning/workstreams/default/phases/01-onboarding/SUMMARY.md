# Fase 01 — onboarding

**Mål:** Kortlæg repoet i `.planning/codebase/` og byg PROJECT / REQUIREMENTS / ROADMAP / STATE ud fra
det målte indhold — ikke ud fra README's påstande.

**Status:** færdig 2026-12-02.

## Hvad der blev lavet

| Fil | Indhold |
| --- | --- |
| `.planning/PROJECT.md` | Hvad repoet er, hvem det er for, hvad det ikke er, verificeret tilstand |
| `.planning/REQUIREMENTS.md` | 23 nummererede krav med værn og kilde |
| `.planning/ROADMAP.md` | 8 milestones / 9 faser, ordnet efter butikkens tilstand |
| `.planning/STATE.md` | Position, status, blokeringer og genoptagelseskommandoer |
| `.planning/config.json` | Sprog, commit-konvention, værn-kommando, statuskilde |
| `.planning/codebase/OVERVIEW.md` | Repoets tre lag, grænser og størrelse |
| `.planning/codebase/STRUCTURE.md` | Mappekort og plugin-moduler |
| `.planning/codebase/ENTRYPOINTS.md` | Status, værn, plugin, release, workflows, måling |
| `.planning/codebase/TESTS.md` | Testlag, kommandoer og hvad der ikke kan køres her |
| `.planning/codebase/BUILD-AND-RUN.md` | Miljø, setup og de faktiske kommandoer |
| `.planning/codebase/CONVENTIONS.md` | Sprog, procenter, AUTO-blokke, plugin- og git-regler |
| `README.md` | Én række, så `.planning/STATE.md` ikke er forældreløs (AGENTS.md §5) |

## Hvad der blev målt

- `python3 projektstatus.py --check` → **OK for 11 projekter, 407 historik-rækker, ingen drift**.
  (Bemærkning: status er fra 2026-11-29; `--update` skriver dagens række.)
- Plugin i repo: **7.102.2** (header + zip). Live: **7.88.2** (målt 16/11 i `docs/samtalepunkter.md`).
- `plugins/` indeholder 97 PHP-filer (64 i pluginnet); `plugins/tests/` 34 filer.
- 14 workflows; ingen `package.json`/`composer.json`.
- Butikken udefra: tom målt 29/11 — derfor er M2 førsteprioritet.

## Hvad der ikke blev kørt

- `php -l`, `plugins/tests/smoke.php`, `gelato-order.php` og `integration.sh`: **PHP findes ikke i
  sandkassen**, og `.tools/php` var ikke hentet. De må ikke rapporteres som grønne.
- Ingen browser, Lighthouse eller live-måling: butikken svarer tomt, og der er ingen credential.

## Beslutninger

1. **Butikkens tilstand kommer før alle andre spor**, fordi den blokerer enhver katalogmåling.
2. **Plugin-versionen på live er sit eget tidlige milestone** — repo og live er 14 versioner fra
   hinanden.
3. **Ejer-blokerede poster står som blokeringer, ikke som faser agenten kan udføre.** Roadmappen
   gentager dem ikke som arbejde.
4. **`.planning/` er føjet til README**, så den nye dokumentation ikke er forældreløs.
