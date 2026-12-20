# Komplet Social Media-pakke — PhotonSleep (`photonsleep.com`)

- **Redaktion:** PhotonSleep Editorial Team · **Sprog:** `en`
- **Compliance:** 100 % engelsk · evidensbaseret · Educational only — not medical advice · ingen WooCommerce
- **Facebook Graph Page-ID:** `1592274733962632` (PhotonSleep) — klar til `tools/meta_connect.py --save-page-token --site photonsleep.com`
- **Autopilot RSS-feed:** `https://photonsleep.com/feed/steamgears-autopilot`
- **YouTube OAuth Callback:** `https://photonsleep.com/wp-admin/admin-post.php?action=sgap_youtube_oauth` (`privacy='private'` som standard)
- **Kø-opslag i `queue-all-channels.json`:** **33** (3 bølger × 11 kø-kanaler, valideret med `tools/load_campaign.py`)
- **Reddit community-opslag i `reddit-spor-a.json`:** **5**
- **YouTube Shorts-manuskripter i `youtube-shorts-scripts.md`:** **3**

## 1. Profiltekster & kanalkonfiguration (alle 13 kanaler)

- **Kort bio (X, Bluesky, Threads, Pinterest):** Circadian lighting, red & amber wavelength guides, and sleep environment specs. Educational only.
- **Lang bio (Facebook, Instagram, LinkedIn, Mastodon, YouTube, Google, Telegram):** Evidence-informed guides to evening light hygiene, 660nm/850nm wavelength specs, flicker-free amber bulbs, and circadian wind-down routines. Educational only — not medical advice.
- **Pinterest-boards:** `Circadian Lighting & Evening Wind-Down`, `Red & Amber Night Light Guides`, `Sleep Environment & Spec Comparisons`

| Kanal | Adapter i Autopilot | Nøglefelter (`SGAP_Channel_Setup`) | Budget / Værn |
| --- | --- | --- | --- |
| **Facebook Page** (`facebook`) | `SGAP_Facebook (direkte) / SGAP_Publer` | `facebook_page_id, facebook_access_token` | Op til 63.206 tegn · dedikeret linkfelt · ingen stille-timer 23–07 |
| **Instagram Professional** (`instagram`) | `SGAP_Instagram + SGAP_IG_Image (direkte) / SGAP_Publer` | `instagram_user_id, instagram_access_token` | Op til 2.200 tegn · maks. 30 hashtags · kræver billede (>= 320 px, ratio 0,8–1,91) |
| **Pinterest Business** (`pinterest`) | `SGAP_Pinterest (direkte) / SGAP_Publer` | `pinterest_client_id, pinterest_client_secret, pinterest_access_token, pinterest_refresh_token, pinterest_board_id` | Titel <= 100 tegn · beskrivelse <= 500 tegn · kræver billede + board |
| **Threads** (`threads`) | `SGAP_Threads (direkte) / SGAP_Publer` | `threads_user_id, threads_access_token` | 500 tegn inkl. link+2 · præcis maks. 1 hashtag (SGAP_Preflight::HASHTAGS) |
| **X / Twitter** (`twitter`) | `SGAP_Twitter (direkte) / SGAP_Publer` | `twitter_username, twitter_access_token` | 280 tegn total · 255 tegn tekstbudget efter 25 tegn reserveret til link |
| **LinkedIn** (`linkedin`) | `SGAP_LinkedIn (direkte) / SGAP_Publer` | `linkedin_author_urn, linkedin_access_token` | Op til 3.000 tegn · artikelkort med eget linkfelt |
| **Bluesky** (`bluesky`) | `SGAP_Bluesky (direkte) / SGAP_Publer` | `bluesky_handle, bluesky_app_password` | 300 tegn inkl. link+2 · rich-text link-facet |
| **Mastodon** (`mastodon`) | `SGAP_Mastodon (direkte) / SGAP_Publer` | `mastodon_instance, mastodon_token` | 500 tegn inkl. link+2 · instansspecifikt write:statuses-token |
| **Telegram-kanal** (`telegram`) | `SGAP_Telegram (direkte) / SGAP_Publer` | `telegram_bot_token, telegram_chat_id` | 4.096 tegn inkl. link+2 · BotFather-token + kanal/gruppe chat-ID |
| **YouTube (Shorts & Video)** (`youtube`) | `SGAP_YouTube (OAuth2 direkte, private default) / SGAP_Publer` | `youtube_client_id, youtube_client_secret, youtube_refresh_token` | Titel <= 100 tegn · beskrivelse <= 5.000 tegn · starter ALTID som privacy='private' |
| **Google Business Profile** (`google`) | `SGAP_Publer (provider 'google') + SGAP_Preflight` | `publer_api_key, publer_workspace_id` | 1.500 tegn inkl. link+2 · udgives via Publer-arbejdsrum |
| **Reddit & Forum** (`reddit`) | `SGAP_Reddit + SGAP_Forum (Spor A manuel UTM / Spor B script-app)` | `reddit_client_id, reddit_client_secret, reddit_username, reddit_password, reddit_refresh_token` | Maks. 2 link-posts/døgn, 90 min interval · Spor A bruger manuel UTM uden API-nøgle |
| **RSS-feed & Publer-bro** (`rss_publer`) | `SGAP_RSS (/feed/steamgears-autopilot) + SGAP_Publer` | `publer_api_key, publer_workspace_id` | Automatisk RSS-fallback; sluk Publer-auto pr. kanal før *_direct sættes til 'yes' |

## 2. Verifikation og kø-indlæsning (`dry-run` som standard)

```bash
# 1) Tørkørsel / kvalitets- og preflight-kontrol (0 netværkskald)
python3 tools/load_campaign.py social-packages/photonsleep.com/queue-all-channels.json

# 2) Indlæs i køen på photonsleep.com (kræver aktiv MCP/OAuth-forbindelse til photonsleep.com)
SGAP_SITE_HOST=photonsleep.com python3 tools/load_campaign.py social-packages/photonsleep.com/queue-all-channels.json --post

# 3) Gem og udrul Facebook Page-token (PhotonSleep · 1592274733962632)
python3 tools/meta_connect.py --save-page-token --site photonsleep.com --token-stdin
python3 tools/meta_connect.py --push-wp --via-novamira --site photonsleep.com          # dry-run
python3 tools/meta_connect.py --push-wp --via-novamira --site photonsleep.com --apply  # skriv til WP
```

## 3. Indholdsoversigt (3 bølger × 11 kø-kanaler + 5 Reddit + 3 Shorts)

| Bølge | Artikel | Datoer | Kanaler |
| --- | --- | --- | --- |
| Bølge 1 | [90-Minute Circadian Wind-Down Protocol](https://photonsleep.com/90-minute-circadian-wind-down-protocol/) | `2027-01-05` – `2027-01-06` | Alle 11 kø-kanaler |
| Bølge 2 | [660nm vs 850nm Wavelength & Dosing Specs](https://photonsleep.com/660nm-vs-850nm-red-light-therapy-sleep/) | `2027-01-08` – `2027-01-09` | Alle 11 kø-kanaler |
| Bølge 3 | [Blue Light Blocking Glasses: Spectrum Buying Guide](https://photonsleep.com/best-blue-light-blocking-glasses-melatonin/) | `2027-01-12` – `2027-01-13` | Alle 11 kø-kanaler |
