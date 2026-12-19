# BG3 lukket: alle 39 publicerede artikler på brygguiden.dk har et udvalgt billede

**Kort:** BG3 stod som «0 af 39 har featured image (målt 2/12); blokeret af manglende billednøgle». Målt **19/12 2026** i den **offentlige WordPress-REST** har alle **39** artikler der var publiceret før 3/12 nu et **unikt udvalgt billede**, og alle 39 er AI-illustrationer med `Illustration (AI)` i medie-captions og `AI-illustration …` i alt-teksten. Siden har i dag **81 publicerede indlæg**, og alle 81 har et udvalgt billede. **BG3 er 39 af 39 sider** og dermed lukket; brygguiden.dk er **101 af 101 sider** og **100 %** med `"verified": true`.

## 1. Målingen

```bash
curl -sD - -o posts.json "https://brygguiden.dk/wp-json/wp/v2/posts?per_page=100&_fields=id,featured_media,date,title,link"
#   HTTP/2 200 · x-wp-total: 81 · 81 rækker, 81 med featured_media > 0, 0 uden
curl -s "https://brygguiden.dk/wp-json/wp/v2/media?per_page=100&_fields=id,source_url,alt_text,caption,media_details,mime_type,date&include=<de 39 id'er>"
```

| Kontrol (19/12 2026) | Svar |
| --- | --- |
| Publicerede indlæg i alt | **81** (`x-wp-total: 81`, 37 fra november og 44 fra december) |
| Indlæg med udvalgt billede | **81 af 81** · 81 forskellige medie-id'er · 0 uden |
| Artikler publiceret før 3/12 (BG3's 39 sider, dvs. dem der blev målt 2/12) | **39** |
| Dem med udvalgt billede | **39 af 39** · 39 forskellige medie-id'er |
| Medie-caption `Illustration (AI)` | **39 af 39** |
| Alt-tekst `AI-illustration …` | **39 af 39** |
| Billedfiler | PNG, 35 stk. 1672×941, 2 stk. 1752×897, 2 stk. 1536×1024; `HEAD` svarer 200 `image/png` |
| Upload-dato for de 39 | **3/12 2026** (medie-id 401–446) |
| Filnavne | `…-illustration-ai.png` (fx `kaffekvaern-illustration-ai.png`, `espresso-illustration-ai.png`) |

Den offentlige REST giver samme svar som sitet selv: post 284 (`/billige-opgraderinger-kaffe/`) svarer 200 og har `wp-post-image` (det udvalgte billede) i HTML'en.

**Visuelt tjek:** to af de 39 er hentet og set (`kaffe-opgraderinger-illustration-ai.png` og `kaffekvaern-illustration-ai.png`): AI-illustrationer i køkkenmiljø uden varemærker eller logoer.

## 2. Hvad målingen ikke beviser

- **Billedteksten står i medie-caption-feltet, ikke i artiklens HTML.** Theme'et udskriver ikke attachment-caption på artikelsiden (målt: `Illustration (AI)` findes ikke i HTML'en for post 284). Kravet i planen §5 er opfyldt i selve billedets billedtekst; skal teksten også vises under billedet på siden, kræver det en ændring i theme'et eller i artikelindholdet.
- **«Uden mærker» er en stikprøve** (2 af 39 set). De øvrige 37 er ikke set.
- **De 42 indlæg der er kommet til efter 2/12** (og som ikke indgår i BG3's 39 sider): 30 har ligeledes en AI-illustration med caption; **12** (publiceret 13/12) har et såkaldt *launch-kort* som udvalgt billede: JPEG 1200×630 med titlen som alt-tekst og tom caption (medie-id 579–590, filnavn `…-launch-<hash>.jpg`). De 12 har altså et udvalgt billede, men ikke en AI-illustration med billedteksten.
- **Pinterest-effekten er ikke målt.** De 23 fejlede opslag med «needs a photo» kræver Pinterest-adgang at tjekke igen.

## 3. Hvorfor det først ses nu

2/12 blev billederne målt til 0 af 39, og posten blev blokeret på en billednøgle (AI Engine havde ingen OpenAI-nøgle). Billederne blev lagt på sitet **3/12** (de 39), **13/12** (launch-kortene) og **17/12** (tre WebP-illustrationer), men ingen måling har siden talt dem: `projektstatus.json` stod stadig på `0 af 39 (målt 2/12)`. Det er den samme fælde som med DKIM: en blokering der er ophævet på sitet, bliver ikke synlig før nogen måler efter.

## 4. Regnestykket

| Post | Før | Efter | Hvorfor |
| --- | --- | --- | --- |
| BG3 — udvalgt billede på publicerede artikler | 0 af 39 | **39 af 39 sider** | Alle 39 artikler publiceret før 3/12 har et unikt PNG-billede med caption `Illustration (AI)` og alt `AI-illustration …`; 81 af 81 publicerede indlæg har et udvalgt billede |

Brygguiden.dk: **62 → 101 af 101 sider**, altså **61,4 % → 100 %** (+38,6), `"verified": true`. Hele porteføljen: **84,41 % → 98,55 %** (271,85 af 275,85 sider/d). Tilbage i alt: **4,00 d** — miljø 1,15, relaunch 2, bilinterioer 0,5, social-pakker 0,2, forum 0,1 og cirla 0,05 — alle ejerens.
