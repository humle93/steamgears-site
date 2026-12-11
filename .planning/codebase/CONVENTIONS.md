---
last_mapped_commit: a601eb0049c1ed14cc5a8f5a8b301c5732903745
last_mapped_at: 2026-12-11
---
# Conventions

**Analysedato:** 2026-12-11

_Reglerne nedenfor håndhæves maskinelt af `projektstatus.py`, `tools/commit_check.py`, `tools/fejlscan.py`, `tools/patch_notes.py`, `tools/release.py` og GitHub Actions (`AGENTS.md` §1–§8)._

## Sprog

- Dokumentation, GSD-filer og commits: **dansk**, med tekniske termer på engelsk.
- Sitet (`steamgears.eu`) og kodekommentarer/UI i pluginnet: engelsk (dansk UI i pluginnets nyere beskrivelser hvor angivet).

## Procenter og `projektstatus.json` (obligatorisk)

Hvert arbejdspas og hver commit skal melde sin fremgang i det præcise format:

```text
Modul: <navn>
Før: 99,6 %  →  Efter: 99,8 %  (Δ +0,2)
Grundlag: 47,44 af 47,55 d
```

- Et pas uden ændring i `projektstatus.json` bruger:
  ```text
  Modul: <navn>
  Før: —  →  Efter: —  (Δ —)
  Grundlag: ingen ændring
  ```
- `tools/commit_check.py` validerer format, `Δ = Efter − Før` og krydstjekker mod `projektstatus.json` (både som lokal `commit-msg`-hook og i CI via `commit-vaern.yml`).
- `projektstatus.json` er eneste sandhedskilde til procenter (`done`/`total`/`unit`). Manuel redigering i `AUTO:`-blokke i `docs/projektstatus.md` eller `docs/samtalepunkter.md` afvises af `--check`.
- `100 %` kræver `"verified": true`. Procent må ikke falde uden `"scope_change": true` + forklaring.

## Dokumenter og PDF-eksport

- Audits, E2E-rapporter og ny viden lægges i `docs/library/` med dato i filnavnet og skal indekseres i `docs/library/README.md` (`tools/fejlscan.py` afviser forældreløse dokumenter fra `2026-11-01` og frem).
- Ny viden renderes til PDF i `reports/` via `PYTHONPATH=tools/_deps python3 tools/md_to_pdf.py ...`. Brug `###` i stedet for `####` i Markdown (rendereren understøtter ikke `####`).

## WordPress-plugin (`plugins/steamgears-autopilot/`)

- **PHP 8.2+-kompatibilitet:** OOP/statiske `SGAP_*`-klasser, `if (!defined('ABSPATH')) exit;` i hoved- og include-filer.
- **Sikkerhed (`AGENTS.md` §7.2):** `current_user_can('manage_options')`, `check_admin_referer()` / `check_ajax_referer()`, `sanitize_*` på input, `esc_html()` / `esc_attr()` / `esc_url()` på output, `$wpdb->prepare()` ved custom SQL.
- **Ingen døde markører eller hemmeligheder:** `tools/fejlscan.py` afviser `TODO`/`FIXME`/`XXX` i PHP-filer og token-mønstre i sporede tekstfiler.
- **Includes-konsistens:** Alle filer i `includes/` skal indlæses fra `steamgears-autopilot.php`, og alle `SGAP_*::KONSTANT`-referencer verificeres statisk af `fejlscan.py`.
- **Ingen zip i `plugins/`:** `tools/release.py --check` og `tools/fejlscan.py` kræver **0** zip-filer i `plugins/` ved commit/push; release-zip bygges deterministisk med `tools/release.py --build-zip` til GitHub Releases.
- **Patch notes ved hvert versionsbump:** Øverste overskrift i `plugins/steamgears-autopilot/CHANGELOG.md` skal matche `SGAP_VERSION` og header `Version:` (`python3 tools/patch_notes.py --check`).

## Git og agent-workflow (`AGENTS.md` §5–§6)

1. **Læs `AGENTS.md` i første værktøjs-batch** af hver tur (instruktions-gate).
2. **Skriv først, verificér i næste kald** — kør aldrig filskrivning og dens efterkontrol parallelt.
3. **Commit og push til `main` i samme tur** (aldrig force-push, aldrig hemmeligheder eller `.tools/`/`tools/_deps/` i git).
4. **Draft-first:** Agenten må aldrig publicere live-indhold eller ændre produktionssitet uden eksplicit autorisation.

## Kompatibilitet ved ændringer

- Bevar REST- og ability-felter til eksisterende integrationer, når adminvisninger udfases.
- Settings gemmer de eksplicit indsendte felter via `SGAP_Settings::only_posted()`. Medtag regressionskontrol af skjulte indstillinger ved ændringer af formularen.

---

*Konventionsanalyse: 2026-12-11 · plugin 7.119.0*
