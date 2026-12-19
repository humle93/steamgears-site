---
phase: 04-passive-income-relaunch
verified: 2026-12-15
status: human_needed
---

# Fase 4 · Live-verifikation

| Kriterium | Måling |
| --- | --- |
| R4 · Publicering | Verificeret via offentligt WordPress REST-opslag. Alle 20 ID'er 2399 til 2418 er publiceret. Samtlige URL'er svarer HTTP 200 med selvrefererende canonical og uden `noindex`. Alle 20 sider indeholder JSON-LD, der kunne parses. Linkkontrollen fandt ingen direkte Awin- eller Amazon-links og ingen `/go/`-links på de 20 sider. |
| R4 · Sitemap | Verificeret offentligt. robots.txt annoncerer /sitemap_index.xml; /wp-sitemap.xml viderestiller dertil. |
| R4 · Search Console og GA4 | Search Console-forbindelsen leverede 66 visninger og 0 klik for 10.–12. december. Indsendelsesstatus for sitemappet og URL Inspection er åbne. GA4-ejendommen findes, men rapportlæsning blev afvist på grund af Windsors kontogrænse. Forsidens offentlige HTML viste intet GA4-måle-ID. |
| R4 · SEO-oprydning og noindex | #2261, #2259 og Short Stories #973, #993, #994, #1347 og #1355 svarede HTTP 200 uden `noindex` i robots-meta eller HTTP-header. Ejeren valgte 15. december at beholde alle syv sider indekserbare. Godkendte affiliate-ID'er udestår. |
| R4 · SEO-mål, kontrolleret 16. december | WordPress fandt ingen poster med de gamle ID’er #292, #295 og #296. #550 og #699 er publicerede, svarer HTTP 200 og har både Rank Math-titel, beskrivelse og interne links i hovedindholdet. Der er endnu ingen verificeret erstatningsside for hvert af de tre gamle ID’er. |
| R4 · SEO-rettelser, 16. december | På #550 og #699 blev tre links til en nedlagt goggles-URL rettet, og der blev tilføjet to interne links mellem relevante kostumeguider. De almindelige URL’er svarer HTTP 200 med de nye links. Den gamle goggles-URL viderestiller med HTTP 301 til den aktuelle guide, som svarer HTTP 200. |
| R5 · Pinterest | Autopilot rapporterer et konfigureret token uden kendt udløb eller afvisning. Seneste kørsel bestod ikke, og der er ingen tilknyttede pins. Den 16. december svarede board-endpointet HTTP 200 med det gemte token i Pinterest Sandbox. Det første opslag med sidestørrelse 1 viste ingen tavler. Et komplet opslag med sidestørrelse 100 viste senere én tavle med HTTP 200 og uden næste side. Produktionstilgang og publicering af pins er stadig åbne. MWAPI har hverken gemt nøgle eller valgt billedmodel. Ingen af de 20 publicerede artikler har et fremhævet billede. |

[Komplet måling og metode](../../../docs/library/soegesynlighed-roadmap-2026-12-15.md).
