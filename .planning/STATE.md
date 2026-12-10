# STATE

_Sidst opdateret: 2026-12-10, afstemt mod `projektstatus.json`, plugin-kilden (`7.115.1`) og live-måling på `steamgears.eu` (WordPress `7.2`, PHP `8.5.13`, plugin `7.115.0`)._

## Position

- **Aktivt milestone:** Relaunch & drift (`steamgears.eu`)
- **Aktiv fase:** Relaunch Fase 0, 1 og 2 samt plugin **P38, P39, P40, P42** lukket og verificeret 2026-12-10 (`Steamgears Autopilot` **99,8 %**, `47,47 af 47,55 d`; `Relaunch` **66,7 %**, `4 af 6 faser`)
- **Næste fase:** Alle resterende åbne poster på tværs af samtlige roadmaps kræver ejerens konti, nøgler eller Command Center

## Status lige nu (beregnet, ikke skrevet i hånden)

Kilde: `projektstatus.json` (opdateret 2026-12-10). Summer beregnet fra `done`/`total` med `projektstatus.py`.

| Projekt | % | Grundlag |
| --- | --- | --- |
| Forum + Reddit (P5) | 96,7 % | 2,9 af 3 d |
| Site-optimering | 100 % | 20,95 af 20,95 d (verified) — historik, butiksdelen er fjernet |
| Miljø, server og sandbox (S5) | 60,3 % | 1,9 af 3,15 d |
| Steamgears Autopilot | 99,8 % | 47,47 af 47,55 d (live `7.115.0`, repo `7.115.1`) |
| Dark academia-rebrand | 100 % | 12,4 af 12,4 t — historik, butiksdelen er fjernet |
| SEO-indholdsproduktion | 100 % | 14 af 14 guides |
| Døde internlinks | 100 % | 39 af 39 links |
| Niche-butik (P4) | 100 % | 1 af 1 d — historik, modulet er slettet |
| KABINE | 97,5 % | 19,5 af 20 t — på pause |
| Cirla | 98,3 % | 2,95 af 3 d (slukket af ejeren 28/11) |
| GSC SEO-strategi | 100 % | 0,5 af 0,5 d |
| Brygguiden.dk | 61,4 % | 62 af 101 sider |
| steamgears.eu — passive income-relaunch, plan 8/12 | 66,7 % | 4 af 6 faser (Plan + Fase 0 + Fase 1 + Fase 2 lukket) |

## Seneste pas (10/12 2026)

- **Relaunch Fase 0 (live på `steamgears.eu`):** Efter ejerens godkendelse og verifikation af UpdraftPlus-backuppen på disk (`backup_2026-12-10-0054_Steamgears_53e9d6097824-db.gz`, 7,38 MB) blev alle 37 efterladte WooCommerce-tabeller droppet (`0` fejl, `0` WC-tabeller tilbage, 4 `actionscheduler_*`-tabeller bevaret, HTTP `200` på `/` og sitemap).
- **P40 + Relaunch Fase 1 & 2 (live på `steamgears.eu`):** P40 OpenRouter `:free`-rotation målt direkte mod `openrouter.ai/api/v1` (13 gratis modeller, karantæne + HTTP `200` `"Brass"` på `nvidia/nemotron-3-ultra-550b-a55b:free`, `cost: 0`). Relaunch Fase 1 lukket (`0` `/go/`-links, `0` `/shop/`-links, 18 `$`-indlæg bekræftet som DIY-budgetter, 19/19 `Uncategorized`-indlæg kategoriseret → `0` tilbage). Relaunch Fase 2 lukket (4 nye søjlekategorier oprettet, PR #83 flettet, sidste 7 artikler skrevet → `20/20` i `docs/relaunch-artikler/`, 151/151 interne links gyldige, alle 20 oprettet + verificeret live som `draft` `#2399–#2418` med Rank Math-meta). Rapport + PDF: `docs/library/relaunch-fase1-2-og-p40-live-2026-12-10.md`.
- **P38, P39 og P42 (WordPress E2E, PR #84):** `tools/wp_key_stop_e2e.py` (**26/26 PASS** ×2) og `tools/wp_meta_fit_e2e.py` (**18/18 PASS** ×2 med Rank Math `1.0.284`). Rapport + PDF: `docs/library/noeglestop-og-seo-meta-e2e-2026-12-10.md`.

## Blokeringer (afventer ejeren / eksterne konti)

- **Relaunch Fase 3–4 (`r4`, `r5`):** Awin- og Amazon Associates-konti, Search Console/GA4-tilkobling, Pinterest `boards:read`-scope + billednøgle (samt `noindex`-valg for `#2261`, `#2259` og 5 `Short Stories`).
- **Plugin (`0,085 d` tilbage):** `P41` (`0,025 d`, sæt `command_center_url` + live-klik mod CC `7.103.0`), `P9.8` (`0,05 d`) og `P33` (`0,01 d`) mod kørende Command Center.
- **Reddit (P5 `0,1 d`):** script-app (`app-id`, `secret`, brugernavn, adgangskode) + live-kørsel.
- **Brygguiden (`BG3` `0/39`):** mangler OpenAI-billednøgle på `brygguiden.dk`.
- **Miljø (`S5`):** Simply subdomæne/certifikat, DNS-panel (`_dmarc`/DKIM), GitHub Pro, fire `DB_*`-secrets.
- **Cirla (`C7`):** slukket af ejeren 28/11 (må ikke tændes igen uden ejerens ønske).
- **KABINE:** på pause efter ejerens beslutning 2/12.

## Sådan genoptages

```bash
python3 projektstatus.py --check
python3 tools/gsd_manager.py
bash tools/natlige-vaern.sh
```
