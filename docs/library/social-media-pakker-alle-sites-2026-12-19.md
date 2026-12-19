# Social media-pakker til alle sites og kanaler — GSD-leverance og Meta-kobling

**Dato:** 19/12 2026 · **Plugin-mål:** Steamgears Autopilot `7.120.9` · **Pakker:** `social-packages/`

## 1. Overblik og formål

Dette dokument beskriver den samlede social media-leverance bygget under GSD-workstreamet `social-pakker` (`/gsd-new-project`) på tværs af alle fire aktive WordPress-sites i porteføljen og samtlige **13 kanaler** i Steamgears Autopilot `7.120.9`.

Leverancen er bygget efter princippet «én sandhedskilde og tørkørsel før netværk»:

- **4 websites:** `steamgears.eu`, `brygguiden.dk`, `warpstorm.online` og `photonsleep.com`.
- **13 kanaler pr. website (`52` kanalkonfigurationer i alt):** 11 direkte/kø-kanaler (`facebook`, `instagram`, `pinterest`, `threads`, `twitter`, `linkedin`, `bluesky`, `mastodon`, `telegram`, `youtube`, `google`) samt `reddit` (Spor A manuel UTM + Spor B `SGAP_Reddit`) og `rss_publer` (`/feed/steamgears-autopilot` + `SGAP_Publer`).
- **164 færdigskrevne og validerede aktiver:** `132` kø-opslag (`4 × 33`), `20` Reddit community-pakker (`4 × 5`) og `12` YouTube Shorts-manuskripter (`4 × 3`, altid låst til `privacy: "private"` ved upload).

## 2. Verificeret Facebook Graph Page-ID-kobling

Ejerens tre eksisterende Facebook-sider er kodet direkte ind i `tools/meta_connect.py` (`KNOWN_SITE_PAGES`), så ingen rå tokens nogensinde skal skrives i chatten eller git:

| Website | Redaktion | Sprog | Facebook Graph Page-ID | Status |
| --- | --- | --- | --- | --- |
| `brygguiden.dk` | Kaffeguiden Redaktionen | Dansk (`da`) | `1480369375162549` (*Kaffeguiden*) | Klar til `--save-page-token` + `--push-wp` |
| `photonsleep.com` | PhotonSleep Editorial Team | Engelsk (`en`) | `1592274733962632` (*PhotonSleep*) | Klar til `--save-page-token` + `--push-wp` |
| `warpstorm.online` | Warpstorm Hobby Desk | Engelsk (`en`) | `1492291893974085` (*Warpstorm*) | Klar til `--save-page-token` + `--push-wp` |
| `steamgears.eu` | Steamgears Workshop Editorial | Engelsk (`en`) | Intet endnu (*Steamgears*) | Afventer Meta-verifikation |

### Sikker 1-kommando overførsel af Page-tokens (uden klartekst i chat eller `ps`)

Har du allerede aflæst side-tokenet i Graph API Explorer (`GET /<SIDE-ID>?fields=name,access_token`), gemmes det lokalt i `~/.config/steamgears-meta/tokens.json` (`0600`, uden for git) og rulles ud til WordPress med `dry-run` først:

```bash
# 1) Kontrollér site-til-side-ID-kortet
python3 tools/meta_connect.py --site-map

# 2) Gem hvert af de 3 Page-tokens sikkert via skjult prompt eller stdin
python3 tools/meta_connect.py --save-page-token --site brygguiden.dk
python3 tools/meta_connect.py --save-page-token --site photonsleep.com
python3 tools/meta_connect.py --save-page-token --site warpstorm.online

# 3) Tørkørsel (dry-run — 0 netværkskald, viser kun længde + SHA-256-fingeraftryk)
python3 tools/meta_connect.py --push-wp --via-novamira --site brygguiden.dk
python3 tools/meta_connect.py --push-wp --via-novamira --site photonsleep.com
python3 tools/meta_connect.py --push-wp --via-novamira --site warpstorm.online

# 4) Skriv til WordPress (tilføj --enable-direct når Publer-auto er stoppet for siden)
python3 tools/meta_connect.py --push-wp --via-novamira --site brygguiden.dk --apply
python3 tools/meta_connect.py --push-wp --via-novamira --site photonsleep.com --apply
python3 tools/meta_connect.py --push-wp --via-novamira --site warpstorm.online --apply
```

## 3. De 13 kanaler og preflight-værn i `tools/load_campaign.py`

`tools/load_campaign.py` blev tidligere bygget til kun tre kanaler (`facebook`, `instagram`, `pinterest`). Værktøjet spejler nu `SGAP_Preflight` og `SGAP_Quality` for samtlige **11 kø-kanaler** samt domæne-kontrol pr. site (`site_host`):

| Kanal | Adapter i Autopilot | Tekst- og formatværn håndhævet før kø |
| --- | --- | --- |
| `facebook` | `SGAP_Facebook` | Op til 63.206 tegn, eget linkfelt, >= 8 ord, < 0,85 ord-overlap |
| `instagram` | `SGAP_Instagram` + `SGAP_IG_Image` | Op til 2.200 tegn, maks. 30 hashtags, kræver HTTPS-billede (ratio 0,8–1,91) |
| `pinterest` | `SGAP_Pinterest` | Titel <= 100 tegn, tekst <= 500 tegn, kræver HTTPS-billede og board |
| `threads` | `SGAP_Threads` | 500 tegn fratrukket `len(url) + 2`, **højst 1 hashtag** |
| `twitter` | `SGAP_Twitter` | **255 tegn** tekstbudget (280 minus 25 tegn reserveret til link) |
| `linkedin` | `SGAP_LinkedIn` | Op til 3.000 tegn, faglig artikelkort-deling med eget linkfelt |
| `bluesky` | `SGAP_Bluesky` | 300 tegn fratrukket `len(url) + 2`, rich-text link-facet |
| `mastodon` | `SGAP_Mastodon` | 500 tegn fratrukket `len(url) + 2` |
| `telegram` | `SGAP_Telegram` | 4.096 tegn fratrukket `len(url) + 2` |
| `youtube` | `SGAP_YouTube` | Titel <= 100 tegn, tekst <= 5.000 tegn, **kræver `privacy: "private"`** |
| `google` | `SGAP_Publer` (`google`) | 1.500 tegn fratrukket `len(url) + 2` |
| `reddit` | `SGAP_Reddit` + `SGAP_Forum` | 5 community-opslag pr. site i `reddit-spor-a.json` med UTM |
| `rss_publer` | `SGAP_RSS` + `SGAP_Publer` | `/feed/steamgears-autopilot` pr. site + udrulningsregel ved direkte skift |

## 4. Indhold og compliance pr. website

Alle destinations-URL'er og fremhævede billeder i `social-packages/` blev hentet direkte fra de fire levende WordPress REST-flader den 19/12 2026 (alle billeder målt til bredde `1200–1672 px` og højde/bredde-forhold `1,50–1,90`, inden for Instagrams `0,8–1,91`-krav):

1. **`steamgears.eu` (`social-packages/steamgears.eu/`):** 3 bølger over *How to Make Steampunk Goggles*, *Steampunk Pipe Lamp DIY* og *What Is an Orrery?* (`33` kø-opslag, `5` Reddit-oplæg, `3` Shorts). 100 % engelsk, `0` forekomster af `/shop/`, `/go/` eller `DKK`/`kr.`.
2. **`brygguiden.dk` (`social-packages/brygguiden.dk/`):** 3 bølger over *Ristretto, espresso og lungo*, *Ristedato på kaffe* og *Rengøring af mælkeskummer* (`33` kø-opslag, `5` Reddit-oplæg, `3` Shorts). 100 % dansk kaffefagligt indhold, koblet til side-ID `1480369375162549`.
3. **`warpstorm.online` (`social-packages/warpstorm.online/`):** 3 bølger over «Painting Stillsuits and Desert Robes», «5-Step Desert Basing» og «Painting Dune: War for Arrakis Miniatures» (`33` kø-opslag, `5` Reddit-oplæg, `3` Shorts). Uofficiel hobby-/fanramme uden officielle GW-påstande, koblet til side-ID `1492291893974085`.
4. **`photonsleep.com` (`social-packages/photonsleep.com/`):** 3 bølger over «90-Minute Circadian Wind-Down», «660nm vs 850nm Specs» og «Blue-Blocking Glasses Cutoff Guide» (`33` kø-opslag, `5` Reddit-oplæg, `3` Shorts). Samtlige kø-opslag bærer eksplicit «Educational only — not medical advice»-markering, koblet til side-ID `1592274733962632`.

## 5. Bekræftet verifikationsstatus vs. manglende live-kørsel

- **Bekræftet lokalt (19/12 2026):**
  - `python3 tools/load_campaign.py --selftest`: **23/23 fixtures bestået**.
  - `python3 tools/meta_connect.py --selftest`: **55/55 checks bestået**.
  - `python3 tools/build_social_packages.py --selftest`: **4 sites · 52 kanalkonfigurationer · 132 kø-opslag · 20 Reddit-pakker · 12 YouTube Shorts · 0 fejl**.
  - Tørkørsel af `python3 tools/load_campaign.py social-packages/<site>/queue-all-channels.json` på alle 4 sites: **0 fejl** (`<= 6` poster pr. dag mod loft på `8`, alle tidspunkter i `08:30–19:45` uden for stille-timerne `23–07`).
- **Mangler live-kørsel (ejer-gate `SP5` / `REQ-SOC-06`):**
  - Indsættelse af de 3 Facebook Page-tokens (samt øvrige kanal-tokens pr. site) og afvikling af `--push-wp --apply` + `load_campaign.py --post`. Intet er sendt til eksterne sociale platforme i denne kørsel.
