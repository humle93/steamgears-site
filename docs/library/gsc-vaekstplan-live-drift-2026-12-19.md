# GSC-vækstplanen: offentlig efterkontrol fejler 19/12 efter live-drift

**Dato:** 19. december 2026 · **Issue:** [#19](https://github.com/humle93/steamgears-site/issues/19)

Den offentlige efterkontrol af GSC-vækstplanen bestod 11/12 2026. Den 19/12 2026 fejler den med **11 checks**.
Årsagen er ændringer på live-sitet efter 11/12: tre Organization-definitioner på forsiden (to uden logo),
nye Rank Math-titler og -beskrivelser på post 15 og 1361, og en omskrevet brødtekst på post 15.

Planens arbejdspakker står fortsat på **1,10 af 1,20 d = 91,7 %** verificeret 11/12. Denne kontrol bogfører
**0,00 d**. Den samlede projektstatus er uændret **98,55 %** (271,85 af 275,85).

## 1. Hvad efterkontrollen målte

Kommando: `python3 tools/seo_growth_verify.py` (plan: `data/seo-growth-plan.json`, samme `plan_sha256`
`3ec0e14f01d5e3719db14916336061d297f9eedda8cea643a805b63a4fdba880`). Kørt 19/12 2026 23:02 UTC.
Exitkode 1, `"status": "failed"`. Rå JSON: [public-html-check-2026-12-19.json](../../reports/seo-growth-2026-12-11/public-html-check-2026-12-19.json).

| URL | HTTP | Checks | Udfald |
| --- | ---: | ---: | --- |
| `/` | 200 | 7 | 1 fejl: `organization_logo` |
| `/steampunk-costume-ideas/` | 200 | 22 | 8 fejl: `rank_math_title`, `rank_math_description`, `content_replacement_3`, `_5`, `_6`, `_7`, `_8`, `_9` |
| `/steampunk-mad-scientist-costume/` | 200 | 12 | 2 fejl: `rank_math_title`, `rank_math_description` |
| `/steampunk-vs-dieselpunk/` | 200 | 23 | Alle bestået |
| `/shop/`, `/product-category/steampunk-goggles/`, `/product-category/accessories/` | 200 | 8 hver | Alle bestået (redirect til forsiden) |

Logo-URL'en `.../uploads/2026/11/logo-mark.png` svarede 200 som PNG 512×512 og bestod `logo`-kontrollen.
Planens 12 erstatningsregler på post 15, 2 på post 1361 og 15 på post 798 tælles i alt 29; kun post 15 har
fejl i denne kontrol.

## 2. Forsiden: tre Organization-definitioner, to uden logo

Forsidens JSON-LD havde 11/12 kun én site-Organization: `#organization` med logoet `logo-mark.png`
(bevist i [public-html-after.json](../../reports/seo-growth-2026-12-11/public-html-after.json)). 19/12
indeholder forsiden tre Organization-definitioner i tre separate `application/ld+json`-blokke:

| Blok | Organization | Logo | Udfald |
| ---: | --- | --- | --- |
| 0 | `https://steamgears.eu/#organization` (Rank Math, navn Steamgears) | `logo-mark.png` | Består |
| 1 | `https://steamgears.eu/#editorial-organization` (navn SteamGears EU) | Mangler | Fejler |
| 2 | Ingen `@id`; navn Steamgears, url `https://steamgears.eu/`, samme social-links | Mangler | Fejler |

Blok 1 gentager også `WebSite`-id'et `https://steamgears.eu/#website`, som blok 0 allerede ejer.
Blok 1 står umiddelbart efter stilblokken `cc-zero-cls-media` og bruger klassen `cc-opt-img`. Live-sitet
kører 7.123.0, og live-CHANGELOG'en for 7.123.0 nævner `wp-mu-plugin/cc-media-and-schema-optimizer.php`
(v3.1) under Command Center Autopilot v3.1. Kilden til 7.123.0 ligger ikke i repoet, så tilskrivningen
bygger på modulnavn og placering, ikke på læst kildekode. Blok 2's kilde er ikke fastslået.

Bemærkning: Rank Math-blokken bærer fortsat `"email":"Humle91"` (uden mailformat). Det var kendt 11/12 og
er ikke årsagen til, at `organization_logo` fejler nu.

## 3. Post 15 og 1361: nye Rank Math-titler og -beskrivelser

| Post | Felt | Plan fra 11/12 | Live 19/12 |
| ---: | --- | --- | --- |
| 15 | Rank Math-titel | `15 Steampunk Costume Ideas: Captains, Inventors & Explorers` | `Steampunk Costume Ideas (2027 Guide): 15 DIY Outfits, Brass & Layering` |
| 15 | Rank Math-beskrivelse | `15 steampunk costume ideas with the key pieces for each — airship captain, mad scientist, sky pirate and more, plus budget shortcuts.` | `Build an authentic steampunk costume on any budget: 15 character outfit blueprints, Victorian thrift layering, brass goggles, leather gear, and weathering steps.` |
| 1361 | Rank Math-titel | `Steampunk Inventor Outfit: 10 Mad Scientist Costume Ideas` | `Steampunk Mad Scientist Costume: 10 Victorian Inventor Outfit Ideas` |
| 1361 | Rank Math-beskrivelse | `Build a steampunk inventor outfit: the four core pieces, 10 mad scientist looks, props that tell your story and step-by-step finishing.` | `Put together a standout steampunk mad scientist costume: lab apron modifications, brass loupe goggles, leather tool belts, and safe glowing vial props.` |

Målt i offentlig REST 19/12: begge indlæg har `modified = 2026-12-18T13:13:23`. REST-feltet `title` er
stadig 11/12-titlen; det er Rank Math-felterne, der er skiftet i HTML'en. Post 15's brødtekst indeholder
ikke længere 6 af de 12 erstatningstekster fra planen (`content_replacement_3`, `_5`, `_6`, `_7`, `_8`,
`_9`); linjen «Last updated: December 11, 2026.» står uændret. Post 1361's 2 erstatningstekster og post
798's 15 er stadig i HTML'en, og post 798 er ikke ændret siden 11/12.

Ændringen er en del af en batch. Tolv indlæg har samme `modified`-sekund 18/12 13:13:23–25 UTC (id 10,
14, 15, 1361, 2124, 2485, 2516, 2517, 2562, 2568, 2573, 2574). I alt **44 indlæg** er ændret efter 17/12
00:00 UTC: 3 den 17/12 omkring 12:43, 14 kl. 16:45, 1 den 18/12 kl. 01:40, 2 kl. 03:00, 11 kl. 03:21,
12 kl. 13:13 og 1 den 19/12 kl. 04:39. Repoet har ingen note om, hvem eller hvad der udførte batchen.

## 4. Betydning for issue #19 og den sidste måling

- 11/12-verifikationen gælder fortsat som historisk måling: 1,10 af 1,20 d = 91,7 %.
- Live-tilstanden matcher ikke længere `data/seo-growth-plan.json`. Efterperioden 11/12/2026–7/1/2027
  (Pacific Time) rummer derfor både 11/12-ændringerne og live-ændringerne 17.–18/12 (plus 7.123.0 fra 17/12).
  En GSC-eftermåling kan ikke uden videre tilskrives de 29 regler fra 11/12.
- Den sidste arbejdspakke på 0,10 d (fuld GSC-eftermåling) kan ikke udføres eller bogføres nu.

Før eftermålingen 11/1 2027 kræves ejerens beslutning eller adgang:

1. Var batch-opdateringen 17.–18/12 tilsigtet? Skal de nye titler, beskrivelser og brødteksten stå?
2. Skal 11/12-planen gendannes på post 15 og 1361, eller skal planen have en ny dateret version med de nye
   værdier (ny `plan_sha256`)?
3. Skal `#editorial-organization` have samme logo som `#organization`, eller skal den slås sammen med den,
   så `#website` kun har ét id? Koden ligger i live 7.123.x, som ikke findes i repoet.

Når ejeren har svaret, opdateres planen og anvendes/verificeres med `tools/seo_growth_apply.py` og
`tools/seo_growth_verify.py`. Først derefter giver eftermålingen 11/1 mening.

**Fælden:** `seo_growth_verify.py` er et præcist værn mod afvigelser fra den godkendte plan. En grøn kørsel
11/12 er ikke en garanti senere. Kør kontrollen igen lige før eftermålingen.

## 5. Regnestykket

| | Før | Efter | Ændring |
| --- | ---: | ---: | ---: |
| Issue #19, fem arbejdspakker | 1,10 af 1,20 d = 91,7 % | 1,10 af 1,20 d = 91,7 % | 0,00 |
| Bogført i dette pas | — | 0,00 d | 0,00 |
| Samlet projektstatus (14 projekter) | 271,85 af 275,85 = 98,55 % | 271,85 af 275,85 = 98,55 % | 0,00 |

**Konklusion:** Fundet er en blokering for den sidste måling, ikke fremgang. 0,00 d bogført; 91,7 % og
98,55 % står uændret.

## Kilder

- `reports/seo-growth-2026-12-11/public-html-check-2026-12-19.json` — rå kontrol 19/12.
- `reports/seo-growth-2026-12-11/progress.json`, `public-html-after.json`, `implementation.md` — status og bevis 11/12.
- `data/seo-growth-plan.json` — planen og `plan_sha256`.
- Offentlig REST: `/wp-json/wp/v2/posts?modified_after=2026-12-17T00:00:00`, post 15 og post 1361.
- Live HTML: `/`, `/steampunk-costume-ideas/`, `/steampunk-mad-scientist-costume/`; live `CHANGELOG.md` 7.123.0.
- `docs/roadmap.md` §11, `docs/seo.md` §10.
