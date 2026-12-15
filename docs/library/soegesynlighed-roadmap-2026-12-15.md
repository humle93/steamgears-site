# Søgesynlighed og roadmap-kontrol

15. december 2026. Fire aktive WordPress-domæner blev kontrolleret med offentlige domænesøgninger, HTTP GET, robots.txt og alle offentlige sitemap-URL'er. Optællingen bruger XML-elementerne for side-URL'er, så billed-URL'er ikke tæller med.

| Domæne | Annonceret sitemap | Slutstatus HTTP 200 | Afvigelse |
| --- | --- | --- | --- |
| steamgears.eu | /sitemap_index.xml | 90 af 90 | Alle 90 har selvrefererende canonical |
| brygguiden.dk | /sitemap_index.xml | 91 af 91 | /om-kaffeguiden/ viderestiller til /om-brygguiden/ |
| photonsleep.com | /wp-sitemap.xml | 37 af 37 | Fire kategoriarkiver mangler canonical i HTML |
| warpstorm.online | /sitemap_index.xml | 31 af 32 | /privacy-policy-2/ svarer 404. /privacy-policy/ svarer 200 |

Robots-reglerne tillod Googlebot og Bingbot for de afprøvede sitemap-URL'er. De fungerende dokumenter havde ingen noindex i svarheader eller robots-meta. Status for Googles indeks afgøres pr. URL i Search Console.

## SteamGears · fase 4 til 6

- **Fase 4, R4.** Det offentlige WordPress REST-opslag viste status publish for samtlige ID'er 2399 til 2418. Det afklarer publiceringspunktet. Kontroller Search Console-ejendommen og indsendelsesstatus for /sitemap_index.xml, som robots.txt annoncerer. /wp-sitemap.xml viderestiller til det samme indeks. Den historiske Search Console-baseline for 11/11–8/12 registrerede 12 klik og 742 visninger. Denne dags offentlige søgninger viste ingen sider fra domænet. Indeksstatus for de enkelte URL'er, noindex-beslutningen, GA4 og affiliate-konti kræver deres egne kontroller. R5's Pinterest-forudsætninger udestår.
- **Fase 5, F6.** /forum/ svarede 200 og indlæste sgap-forum-css. HTML indeholdt ikke DiscussionForumPosting. Dette er en delvis måling. JSON-LD og Reddit-radarens kontrol er stadig åbne.
- **Fase 6, S5.** Due-kontrollen bestod med 285 tabeller, 11 sekunders RTO og frist 13. januar 2027 for næste gendannelsesprøve.

## Hvad offentlige resultater viste

De offentlige søgninger viste ingen sider fra de fire sites. PhotonSleep og Warpstorm optrådte i tredjepartsoversigter. Google anbefaler URL Inspection til kontrol af enkelte URL'er, fordi site:-søgninger kun kan returnere et udsnit.

Kilder: [Google Search Central om site:-operatoren](https://developers.google.com/search/docs/monitor-debug/search-operators/all-search-site), [URL Inspection](https://support.google.com/webmasters/answer/12482179) og [SteamGears’ dokumenterede GSC-baseline](../seo.md).
