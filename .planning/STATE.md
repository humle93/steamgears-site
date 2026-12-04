# STATE

_Sidst opdateret: 2026-12-04, afstemt mod projektstatus.json og plugin-headeren; live er ikke genmålt. Læs denne fil først; den
siger hvor arbejdet står, ikke hvad der er sandt om verden — det gør `projektstatus.json` og de målte
dokumenter._

## Position

- **Aktivt milestone:** M1 — Grundlag og styring
- **Aktiv fase:** `01-onboarding` — **færdig og verificeret 2026-12-02**
- **Næste fase:** `02-plugin-pa-live` (M2) — **blokeret** indtil ejeren har uploadet zip'en eller godkendt
  MCP-vejen.

## Status lige nu (beregnet, ikke skrevet i hånden)

Kilde: `projektstatus.json` (opdateret 2026-12-04). Summer beregnet fra done/total; lokal --check er ikke kørt i denne session.

| Projekt | % | Grundlag |
| --- | --- | --- |
| Forum + Reddit (P5) | 96,7 % | 2,9 af 3 d |
| Site-optimering | 100 % | 20,95 af 20,95 d (verified) — historik, butiksdelen er fjernet |
| Miljø, server og sandbox (S5) | 60,3 % | 1,9 af 3,15 d |
| Steamgears Autopilot | 99,2 % | 46,57 af 46,95 d |
| Dark academia-rebrand | 100 % | 12,4 af 12,4 t — historik, mockup-delen er fjernet |
| SEO-indholdsproduktion | 100 % | 15 af 15 guides (verified) |
| Døde internlinks | 100 % | 39 af 39 links (verified) |
| Niche-butik (P4) | 100 % | 1 af 1 d (verified) — historik, modulet er slettet |
| KABINE | 97,5 % | 19,5 af 20 t — på pause |
| Cirla | 98,3 % | 2,95 af 3 d |
| GSC SEO-strategi | 100 % | 0,5 af 0,5 d (verified) |

Butikkens tre projekter står stadig i filen, fordi historikken ikke må skrives om. De er **historik**, ikke
åbent arbejde.

## Seneste GSD-pas

- Release-gate: commit `ac32ce05897110a11778637f14ef44bf28574fe9`, begge push-workflows grønne (47390712951 og 47390713009).
- C7: gammel observation må ikke lukke et nyt 24-timersvindue. Værn og regressionstests opdateret; live-dækning fortsat uverificeret.

## Næste skridt

Live-version og WooCommerce-status skal genmåles før ændring. Rapporten `reports/live-tilstand-2026-12-04.json` blev ikke fundet. Cirla-rapporten indeholder kun én observation (12/11); 24-timerskravet er ikke dokumenteret. Ingen live-ændringer er udført i denne session.


1. **Ejer:** fjern WooCommerce på det levende site — *Plugins → Deaktiver → Slet* — og slet siderne
   Shop/Kurv/Kasse/Min konto samt butikspunkterne i menuen. Repoet kan ikke gøre det: der er ingen
   MCP-credential i sandkassen.
2. **Ejer:** læg release-asset `steamgears-autopilot-v7.109.0.zip` fra GitHub-tagget på live via *Plugins → Tilføj nyt → Upload*
   (eller godkend MCP-vejen), og verificér at versionen matcher repoet (7.88.2 er en historisk live-måling).
3. Derefter M3: Reddit script-app og første post, spring M4 (KABINE på pause) over, og fortsæt med M5 og M6.

## Blokeringer (ikke agent-arbejde)

- **WooCommerce på live** — ejerens klik i WP-admin; repoet er ryddet, sitet er ikke.
- **Plugin live 7.88.2 mod repo 7.109.0** — ejerens upload/opdateringsklik eller MCP-godkendelse.
- **Reddit** — script-app: app-id, secret, brugernavn, adgangskode.
- **Kanaler** — Pinterest `boards:read` + fem kanal-tokens.
- **KABINE** — på pause; ingen aktive butikshandlinger.
- **Miljø** — subdomæne/certifikat, DNS-panel, GitHub Pro, fire `DB_*`-secrets.
- **Cirla C7** — 24-timers-vinduet er ikke dækket endnu.

## Sådan genoptages

```bash
# 1. Læs rækkefølgen
cat .planning/STATE.md .planning/PROJECT.md .planning/ROADMAP.md

# 2. Bekræft at status ikke er drevet
python3 projektstatus.py --check

# 3. Kør værnene, hvis arbejdet rører plugin, dokumenter eller status
bash tools/natlige-vaern.sh
```

- Kodebasekortet ligger i `.planning/codebase/` — læs `OVERVIEW.md` og `BUILD-AND-RUN.md`, før du
  kører kommandoer.
- En fase får først sin `VERIFICATION.md`, når der er noget at verificere; onboardingens bevis står i
  `phases/01-onboarding/SUMMARY.md`.
- Retter du et tal, retter du `projektstatus.json` og kører `--update`; du skriver **aldrig** i en
  AUTO-blok.
