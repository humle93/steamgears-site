# STATE — steamgears-site

Sidst opdateret: 01-12-2026

## Hvor vi er

- **Ejerens beslutning 01-12-2026: ingen produkter publiceres igen — steamgears.eu skal kun give passiv indtægt.**
- Aktiv milepæl: **M1 — Luk butikken rent**
- Aktiv fase: **01 `butik-loese-ender`** — ikke startet (kortlægningen kræver ingen live-ændring).
- Fase 05 (`gsc-vaekstplan`) kan køre parallelt uden ejeren.

## Fakta man kan stole på (målt 01-12-2026)

- `https://steamgears.eu/` → 200, `/sitemap_index.xml` → 200.
- Store API `/wp-json/wc/store/v1/products` → `x-wp-total: 0`.
- Via Steam-MCP (AI Engine): produkter 0 publish · 93 draft · 49 trash. Kataloget er afpubliceret, ikke slettet
  — det besvarer det åbne spørgsmål i `docs/library/butik-svarer-tomt-2026-11-29.md`.
- `python3 projektstatus.py --check` → 11 projekter, 418 historik-rækker, ingen drift.

## Blokeret / kræver ejeren

- Hvilket AdSense-publisher-ID der er aktivt (`ads.txt` viser `pub-8388762344150338`; docs nævner den deaktiverede `pub-3051998776166018`).
- Ja til hver plugin-deaktivering og hver omdirigering af butiks-URL'er.
- Skriveadgang til guide-copy, Simply (sandkasse, DNS), sociale tokens, Reddit.

## Log

- 01-12-2026 — GSD-onboarding: PROJECT, REQUIREMENTS, ROADMAP og STATE skrevet ud fra repoet,
  `projektstatus.py --check` og live-målinger (HTTP + Steam-MCP). Ingen live ændring.
- 01-12-2026 — Ejeren besluttede: ingen produkter igen, kun passiv indtægt. Butiksfaserne (genåbn, kurv/kasse,
  kollektioner) er droppet; M1 er nu en ren lukning, og en annoncekonto-fase er tilføjet. `projektstatus.json`
  er ikke ændret endnu (fase 03).
