# Conventions

_Reglerne er ikke stilvalg; de er håndhævet af scripts eller CI. Kilden er `AGENTS.md`._

## Sprog

- Dokumentation og commits: **dansk**, med tekniske termer på engelsk.
- Sitet selv er på engelsk. Kodekommentarer i pluginnet er engelske.

## Procenter (hårdt krav)

Hvert pas melder:

```
Modul: <navn>
Før: 55,4 %  →  Efter: 56,3 %  (Δ +0,9)
Grundlag: 12,25 af 21,75 d (...)
```

- Første måling: `% før: —`.
- Δ skal være `Efter − Før`.
- Grundlaget skal kunne genberegnes (tal eller `ingen ændring`).
- Blokeret arbejde tæller ikke som fremgang.

## Statusfiler

- `projektstatus.json` er sandheden; `docs/projektstatus.md` skrives kun mellem `AUTO:`-markører.
- 100 % kræver `"verified": true`.
- Procent må ikke falde uden `scope_change: true` + forklaring.
- `--check` melder med vilje **drift** efter en manuel JSON-ændring, indtil `--update` er kørt.

## Dokumenter

- Nye dokumenter i `docs/`, audits/research i `docs/library/`.
- De skal i `docs/library/README.md` (eller refereres fra README/roadmap), ellers er de forældreløse.
- Viden skal også ud som PDF i `reports/`, og **begge** skal stå i indekset.
- `####` renderer ikke i husets PDF-renderer — brug `###`.
- Slet filer med `git rm`, ikke `rm`.

## Plugin

- PHP 8.2+, namespacede klasser eller klar OO-struktur.
- `if ( ! defined( 'ABSPATH' ) ) exit;` i hovedfilen.
- Nonce/capability på handlers; `sanitize_*` ind, `esc_*` ud; `$wpdb->prepare()` ved custom SQL.
- Ingen placeholders eller `// TODO` i en leveret fil.
- Præcis én zip i `plugins/`, byte-identisk med kilden, navngivet `steamgears-autopilot-v<version>.zip`.
- Patch note i `CHANGELOG.md` i samme commit som versionsbumpet.

## Git

- Commit-beskeden skal indeholde `Modul:`, `Før:`, `Efter:`, `Δ:` og `Grundlag:` — også når felterne
  står på én linje.
- `tools/commit_check.py` krydstjekker tallene mod `projektstatus.json`; et opdigtet regnestykke afvises.
- Et pas der ikke flytter noget kan skrive `ingen ændring` uden en historik-række.
- Alt arbejde skal ende på `main`, pushet i samme tur. Natlig auto-push er sikkerhedsnet.
- Commit-fod: `🤖 Generated with Codebuff` + `Co-Authored-By` (repoet har ikke frabedt sig det).

## Rækkefølgen i et pas (fra AGENTS.md §6)

1. Læs `AGENTS.md` i samme batch som det første arbejde.
2. **Skriv først, verificér i næste kald** — en skrivning og dens efterkontrol må ikke køre parallelt.
3. Kør den mindste relevante kontrol, ikke hele suiten, medmindre ændringen rører flere lag.

## Sikkerhed

- Rør ikke site-data, nøgler eller `.mcp.json`-hemmeligheder.
- Nøgler hører i miljøvariabler eller secrets — aldrig i repo, commit eller svar.
- Publicér aldrig ejerafhængige data på et gæt.
