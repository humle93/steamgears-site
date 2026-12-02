# PROJECT — steamgears-site

_Skrevet ved GSD-onboarding 2026-12-02. Kilder: `AGENTS.md`, `docs/agent-profil.md`,
`projektstatus.json`, `docs/roadmap.md`, `plugins/steamgears-autopilot/ROADMAP.md` og filsystemet.
Hvor dokumenterne er uenige, vinder den målte fil — ikke README's påstand._

## Hvad dette er

Et **dokumentations-, asset- og værktøjsrepo** for webshoppen **steamgears.eu** — en lille dansk
print-on-demand-butik i steampunk/dark academia-stil, bygget på WordPress + WooCommerce hos Simply.
Repoet indeholder også kildekoden til og release-zip'en for WordPress-pluginnet **Steamgears Autopilot**.

Repoet er **ikke** den kørende WordPress-installation. Kernen, databasen og de aktive plugins ligger hos
Simply. Ændringer på selve sitet sker over MCP eller WordPress-admin, ikke ved at pushe dette repo.

## Hvem det er for

Ejeren af steamgears.eu (og de øvrige sites pluginnet kører på: brygguiden.dk, warpstorm.online).
Arbejdet udføres af ejeren og af AI-agenter, ofte i friske sandkasser uden hukommelse om tidligere
samtaler. Derfor er dokumentation, målte tal og automatiserede værn en del af produktet.

## Hvad det skal gøre

1. **Holde status sand**: procenter beregnes af `projektstatus.py` ud fra `projektstatus.json`, skrives i
   `docs/projektstatus.md` og kan ikke håndredigeres i AUTO-blokke.
2. **Bevare viden**: audits, diagnoser og opskrifter i `docs/library/`, med PDF-eksport i `reports/` og en
   post i dokumentindekset.
3. **Levevere pluginnet sikkert**: én zip i `plugins/`, byte-identisk med kilden, med patch notes og
   grønne smoke-/integrations-tests.
4. **Automatisere driften**: natlig status, push, værn, niche-scanning, MCP keep-alive og månedlig
   backup-øvelse via GitHub Actions.
5. **Måle før det påstås**: live-tal hentes fra sitet eller REST; et dokumenteret workflow er ikke bevis
   for en vellykket kørsel.

## Hvad det ikke er

- Ikke et deployments-repo: et push rører ikke det levende site.
- Ikke en app med en build: der er **ingen** `package.json` eller `composer.json`, ingen bundler og intet
  Node-build. Runtime er Python 3 (stdlib) og PHP.
- Ikke et sted for hemmeligheder: `.env` og tokens er gitignored og hører i miljøvariabler eller
  repository-secrets.
- Ikke en kilde til ejerens forretningsdata: CVR, priser, tokens og aftaler må ikke gættes.

## Verificeret tilstand 2026-12-02

| Måling | Værdi |
| --- | --- |
| Aktive projekter i `projektstatus.json` | **11** (opdateret 2026-11-29) |
| Historik-rækker | 407, ingen drift (`projektstatus.py --check` = OK) |
| Plugin i repo | **7.102.2** (header og zip `plugins/steamgears-autopilot-v7.102.2.zip`) |
| Plugin live | **7.88.2**, målt 16/11 2026 — repoet er foran det installerede site |
| Butikken udefra | **tom målt 29/11**: Store API `x-wp-total: 0`, `/cart/` 404, intet produkt-sitemap |
| PHP-filer i `plugins/` | 97 (heraf 64 i pluginnet) |
| GitHub Actions | 14 workflows |
| PHP i denne sandkasse | findes ikke som standard; brug `tools/setup-agent-tools.sh` → `.tools/php` |

Butikkens tomme svar betyder, at alle katalogtal fra 8.–15/11 er **daterede**, indtil ejeren har set
`WooCommerce → Produkter` efter i WP-admin.

## Succeskriterier

Et arbejdspas er kun færdigt, når:

- den relevante kommando er kørt, og dens exit-kode er grøn (ikke kun "koden er skrevet"),
- procenterne i svaret kan genberegnes ud fra et grundlag,
- nye dokumenter står i indekset og har en PDF, hvis de er viden,
- ændringer er committet og pushet til `main` i samme tur.
