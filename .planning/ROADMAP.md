# ROADMAP — steamgears-site (GSD)

Skrevet 01-12-2026. Ordnet efter forventet værdi. Procenterne står i `docs/projektstatus.md`; her
står kun rækkefølgen og definitionen af færdig.

## Milepæl M1 — Luk butikken rent (beslutning 01-12-2026: kun passiv indtægt)

Ejeren publicerer ingen produkter igen. Tilbage står de løse ender: sitet må ikke love køb, det ikke kan
levere, og må ikke sende et tomt katalog til annoncekanaler.

| # | Fase | Mål | Færdig når | Hvem |
| --- | --- | --- | --- | --- |
| 01 | `butik-loese-ender` | Ingen links til shop, kurv, kollektioner eller produkter (REQ-15). | En crawl af alle publicerede sider og indlæg finder 0 links til butiks-URL'er; gamle URL'er giver 301 til en guide eller 410 | Agent kortlægger og foreslår, ejer siger ja før live |
| 02 | `feeds-og-plugins` | Produktfeeds og ordrekanaler gennemgået (REQ-16). | Tabel i `docs/library/`: plugin → beholdt/slået fra → begrundelse; ejerens ja til hver deaktivering | Agent + ejer |
| 03 | `status-sandhed` | `projektstatus.json` afspejler beslutningen (REQ-18). | `next` for `site`/`rebrand` siger lukket; `projektstatus.py --check` består | Agent |

## Milepæl M2 — Passiv indtægt

| # | Fase | Mål | Færdig når | Hvem |
| --- | --- | --- | --- | --- |
| 04 | `annoncekonto` | Én godkendt AdSense-konto eller et bevidst fravalg (REQ-17). | Ejeren bekræfter publisher-ID; `ads.txt` og Site Kit bruger samme ID; annoncer vises efter samtykke | Ejer, agent verificerer |

## Milepæl M3 — Trafik

| # | Fase | Mål | Færdig når | Hvem |
| --- | --- | --- | --- | --- |
| 05 | `gsc-vaekstplan` | Prioriteringerne i `docs/library/gsc-seo-growth-plan-2026-11-17.md` er implementeret. | Hver post i planen har et live-bevis; GSC-måling planlagt 28 dage frem | Agent (ingen blokering) |
| 06 | `guide-copy` | Guide-copyen er live i 292/296/295, 550 og 699. | `python3 tools/guide_check.py` består mod live | Agent med skriveadgang |
| 07 | `forum-spor-a` | Reddit spor A poster manuelt med UTM. | Første opslag med UTM målt i GA4 | Ejer |

## Milepæl M4 — Miljø og automatisering

| # | Fase | Mål | Færdig når | Hvem |
| --- | --- | --- | --- | --- |
| 08 | `sandkasse-og-mail` | Sandkasse (S5.1) og DKIM/DMARC (S5.7). | Subdomæne med gyldigt certifikat; DMARC-record med egen `rua` | Ejer hos Simply |
| 09 | `autopilot-sidste-led` | P9.8 og P11 lukket. | Kald fra CC logget; ét opslag pr. kanal; Publer kan opsiges | Ejer leverer nøgler, agent verificerer |
| 10 | `kabine-et-sted` | KABINE spores kun i `humle93/kabine`. | Projektet her peger på kabine-repoet; tallene er afstemt i begge repos samme dag | Agent |

## Værdirangering (opdateret 01-12-2026)

| Rang | Punkt | Hvorfor |
| --- | --- | --- |
| 1 | Butikkens løse ender | Links til en tom butik og feeds med 0 produkter skader brugere og konti; at lukke dem kræver ingen ny indtægtskilde. |
| 2 | GSC-vækstplanen | Trafik er grundlaget for al passiv indtægt, og fasen har ingen ejerblokering. |
| 3 | Annoncekonto | Uden en godkendt konto giver trafikken ingen indtægt. |
