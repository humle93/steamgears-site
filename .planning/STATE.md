# STATE — steamgears-site

Sidst opdateret: 01-12-2026

## Hvor vi er

- Aktiv milepæl: **M1 — Butikken skal kunne sælge igen**
- Aktiv fase: **01 `butik-genaabn`** — venter på ejerens beslutning om, hvilke kladder der publiceres.
- Fase 04 (`gsc-vaekstplan`) kan køre parallelt uden ejeren.

## Fakta man kan stole på (målt 01-12-2026)

- `https://steamgears.eu/` → 200, `/sitemap_index.xml` → 200.
- Store API `/wp-json/wc/store/v1/products` → `x-wp-total: 0`.
- Via Steam-MCP (AI Engine): produkter 0 publish · 93 draft · 49 trash. Kataloget er afpubliceret, ikke slettet
  — det besvarer det åbne spørgsmål i `docs/library/butik-svarer-tomt-2026-11-29.md`.
- `python3 projektstatus.py --check` → 11 projekter, 418 historik-rækker, ingen drift.

## Blokeret / kræver ejeren

- Hvilke produkter der skal sælges (posters-only-beslutningen 15-11 gav 3 publicerede; i dag 0).
- Skriveadgang til guide-copy, Simply (sandkasse, DNS), sociale tokens, Reddit.

## Log

- 01-12-2026 — GSD-onboarding: PROJECT, REQUIREMENTS, ROADMAP og STATE skrevet ud fra repoet,
  `projektstatus.py --check` og live-målinger (HTTP + Steam-MCP). Ingen live ændring.
