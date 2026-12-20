---
phase: 05-forum-og-reddit
verified: 2026-12-20
status: passed
---

# Fase 5 · Live-verifikation

| Kriterium | Måling |
| --- | --- |
| Forumside | WordPress-side #2512 indeholder `[steamgears_forum]`. `/forum/` og workshopvisningen returnerer HTTP 200 og viser tråd #2518. |
| Stylesheet | `assets/forum.css` indlæses på forummet. Det blev ikke fundet på forsiden eller på tre kontrolsider. |
| Tråd | Tråd #2518 returnerer HTTP 200 og udsender JSON-LD af typen `DiscussionForumPosting` med trådens canonical-URL og tavlen Steampunk Workshop. |
| Tavler og UTM | Alle fire tavler har `reddit_sub=steampunk`. Pluginet genererer et UTM-link med `reddit`, `forum` og `workshop`, og den offentlige URL bevarer alle tre parametre. Automatisk Reddit-deling er slået fra. |
| Reddit-radar | Ruten er registreret. Der er ingen cachede resultater eller konfigureret Reddit API-adgang. Spor A bruger manuel deling uden API-nøgler. |
| Første deling | Et offentligt Reddit-opslag og målt trafik fra Spor A er endnu ikke dokumenteret. |

[Offentlig tråd med verificeret UTM-link](https://steamgears.eu/forum/steampunk-goggles-what-to-buy-and-skip/?utm_source=reddit&utm_medium=forum&utm_campaign=workshop)

## Afslutning 20/12

Teknisk Spor A-scope bestået efter ejerens scopevalg. Første Reddit-deling, trafik og API-radar er flyttet til REDDIT-OPS-01, ikke verificeret som udført. [Aktuelle livebeviser og drift](../../../docs/library/forum-fase5-afslutning-2026-12-20.md).
