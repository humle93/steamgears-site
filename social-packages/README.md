# Social Media-pakker — Alle 4 Websites × Alle 13 Kanaler i Steamgears Autopilot

Genereret og maskinvalideret med `tools/build_social_packages.py` og `tools/load_campaign.py` mod plugin `7.120.9`.

## 1. Portefølje- og Meta Page-ID-oversigt

| Website | Sprog | Facebook Graph Page-ID | Kø-opslag (11 kanaler) | Reddit-pakker | YouTube Shorts | Mappe |
| --- | --- | --- | ---: | ---: | ---: | --- |
| `steamgears.eu` | `en` | *Afventer Meta-verifikation* | 33 | 5 | 3 | [`steamgears.eu/`](steamgears.eu/PAKKE.md) |
| `brygguiden.dk` | `da` | `1480369375162549` (Kaffeguiden) | 33 | 5 | 3 | [`brygguiden.dk/`](brygguiden.dk/PAKKE.md) |
| `warpstorm.online` | `en` | `1492291893974085` (Warpstorm) | 33 | 5 | 3 | [`warpstorm.online/`](warpstorm.online/PAKKE.md) |
| `photonsleep.com` | `en` | `1592274733962632` (PhotonSleep) | 33 | 5 | 3 | [`photonsleep.com/`](photonsleep.com/PAKKE.md) |
| **I alt (4 sites)** | `da` + `en` | **3 verificerede side-ID'er + 1 afventende** | **132** | **20** | **12** | [`channel-profiles-4sites.json`](channel-profiles-4sites.json) |

## 2. Alle 13 kanaler dækket pr. website (`4 × 13 = 52` kanalkonfigurationer)

1. **Facebook Page** (`facebook` — `SGAP_Facebook` / `tools/meta_connect.py`)
2. **Instagram Professional** (`instagram` — `SGAP_Instagram` + `SGAP_IG_Image`)
3. **Pinterest Business** (`pinterest` — `SGAP_Pinterest`, titel <= 100, board-mapping)
4. **Threads** (`threads` — `SGAP_Threads`, maks. 1 hashtag, link i tekstbudget)
5. **X / Twitter** (`twitter` — `SGAP_Twitter`, 255-tegns tekstbudget + 25 tegn til link)
6. **LinkedIn** (`linkedin` — `SGAP_LinkedIn`, faglig vinkel + artikelkort)
7. **Bluesky** (`bluesky` — `SGAP_Bluesky`, 300 tegn inkl. link + rich-text facet)
8. **Mastodon** (`mastodon` — `SGAP_Mastodon`, 500 tegn inkl. link)
9. **Telegram-kanal** (`telegram` — `SGAP_Telegram`, BotFather + kanal chat-ID)
10. **YouTube Shorts & Video** (`youtube` — `SGAP_YouTube`, altid `privacy='private'` ved upload)
11. **Google Business Profile** (`google` — `SGAP_Publer` + `SGAP_Preflight`, 1.500 tegn inkl. link)
12. **Reddit & Forum** (`reddit` — `SGAP_Reddit` + `SGAP_Forum`, Spor A manuel UTM + Spor B script-app)
13. **RSS-feed & Publer-bro** (`rss_publer` — `SGAP_RSS` `/feed/steamgears-autopilot` + `SGAP_Publer`)

## 3. Hurtig verifikation (0 netværkskald)

```bash
python3 tools/build_social_packages.py --check
for s in steamgears.eu brygguiden.dk warpstorm.online photonsleep.com; do
  python3 tools/load_campaign.py "social-packages/$s/queue-all-channels.json"
done
python3 tools/meta_connect.py --site-map
```
