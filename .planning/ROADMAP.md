# ROADMAP — steamgears-site (GSD)

Skrevet 01-12-2026. Ordnet efter forventet værdi. Procenterne står i `docs/projektstatus.md`; her
står kun rækkefølgen og definitionen af færdig.

## Milepæl M1 — Butikken skal kunne sælge igen

En butik med 0 publicerede produkter tjener 0 kr. uanset hvor god resten er.

| # | Fase | Mål | Færdig når | Hvem |
| --- | --- | --- | --- | --- |
| 01 | `butik-genaabn` | De produkter ejeren vil sælge er publiceret igen. | `wp_count_posts(product)` viser publish > 0; Store API `x-wp-total` > 0; produkt-sitemap findes | Ejeren beslutter hvilke af de 93 kladder; agent kan publicere via MCP efter et skriftligt ja |
| 02 | `kurv-og-kasse` | Kurv, kasse og betaling virker. | `/cart/` og `/checkout/` → 200; én testordre gennemført og refunderet | Agent måler, ejer betaler testordren |
| 03 | `kollektioner` | Rebrandets kollektioner har varer; witchy-tarot afgjort. | Hver kollektion > 0 varer, målt live | Agent efter fase 01 + ejerens ja til 567 |

## Milepæl M2 — Trafik

| # | Fase | Mål | Færdig når | Hvem |
| --- | --- | --- | --- | --- |
| 04 | `gsc-vaekstplan` | Prioriteringerne i `docs/library/gsc-seo-growth-plan-2026-11-17.md` er implementeret. | Hver post i planen har et live-bevis; GSC-måling planlagt 28 dage frem | Agent (ingen blokering) |
| 05 | `guide-copy` | Guide-copyen er live i 292/296/295, 550 og 699. | `python3 tools/guide_check.py` består mod live | Agent med skriveadgang |
| 06 | `forum-spor-a` | Reddit spor A poster manuelt med UTM. | Første opslag med UTM målt i GA4 | Ejer |

## Milepæl M3 — Miljø og automatisering

| # | Fase | Mål | Færdig når | Hvem |
| --- | --- | --- | --- | --- |
| 07 | `sandkasse-og-mail` | Sandkasse (S5.1) og DKIM/DMARC (S5.7). | Subdomæne med gyldigt certifikat; DMARC-record med egen `rua` | Ejer hos Simply |
| 08 | `autopilot-sidste-led` | P9.8 og P11 lukket. | Kald fra CC logget; ét opslag pr. kanal; Publer kan opsiges | Ejer leverer nøgler, agent verificerer |
| 09 | `kabine-et-sted` | KABINE spores kun i `humle93/kabine`. | Projektet her peger på kabine-repoet; tallene er afstemt i begge repos samme dag | Agent |

## Værdirangering (01-12-2026)

| Rang | Punkt | Hvorfor |
| --- | --- | --- |
| 1 | Genåbn butikken | 0 publicerede produkter = ingen omsætning; varerne findes som kladder, så det er en publiceringsbeslutning, ikke en genopbygning. |
| 2 | Kurv og kasse | Publicerede varer uden kasse giver heller ingen ordrer. |
| 3 | GSC-vækstplanen | Den eneste fase uden ejerblokering — en agent kan starte i dag. |
