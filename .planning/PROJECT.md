# PROJECT — steamgears-site

Startet 01-12-2026 (GSD-onboarding af et eksisterende, stort repo).

## Hvad det er

Versionstyring for **steamgears.eu** — en WooCommerce-butik med steampunk-plakater, print og vægkunst
(WordPress 7.1.4, Extendable, Simply.com) — plus Autopilot-pluginnet (`plugins/steamgears-autopilot/`),
mu-plugins, design, SEO-værktøjer, daglige briefs og en stor dokumentsamling i `docs/library/`.

## Hvem det er til

Købere af steampunk-/dark academia-vægkunst i Europa; butikken sælger i DKK.

## Hvad det skal kunne

1. Have et katalog, der kan købes fra — produkter publiceret, kollektioner fyldt, kurv og kasse virker.
2. Hente organisk trafik via guides, GSC-planen og forum/Reddit-sporet.
3. Køre driften med så få ejertimer som muligt (Autopilot, Cirla, natlige værn).

## Begrænsninger (fra AGENTS.md — læs hele filen før arbejde)

- Hvert arbejdspas melder **Modul / % før / % efter / Δ / Grundlag**; procenter beregnes af
  `projektstatus.py` ud fra `projektstatus.json` og tastes aldrig ind i Markdown.
- Commit-beskeder kontrolleres af `tools/commit_check.py` (blokken skal matche en historik-række;
  docs-only skrives `Før: — → Efter: — (Δ —)` med `Grundlag: ingen ændring`).
- Plugin-arbejde: roadmap før kode (§7.1), PHP-arkitektur (§7.2), syntakstjek og zip (§7.3), patch notes (§7.4).
- Live-ændringer går via MCP (AI Engine / Novamira) og kræver ejerens ja til udgivelse.

## Sandhedskilder

| Ting | Hvor sandheden er |
| --- | --- |
| Procentstatus pr. projekt | `projektstatus.json` → `docs/projektstatus.md` (AUTO-blokke) |
| Site-roadmap (S0–S5) | `docs/roadmap.md` |
| Plugin-roadmap | `plugins/steamgears-autopilot/ROADMAP.md` |
| Ejerens næste handlinger | `docs/publiceringskoersel-2026-11-09.md` |
| Fase-arbejde (GSD) | denne `.planning/`-mappe — grupperer de åbne punkter, gentager ikke procenterne |
