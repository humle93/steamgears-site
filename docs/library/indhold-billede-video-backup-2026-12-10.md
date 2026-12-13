# Komplet indholds-, billede- og video-backup på tværs af porteføljen (2026-12-10)

**Omfang og princip (`draft-first`):** Denne leverance samler og sikrer alt manglende tekst-, billed-, Pinterest-pin- og videoindhold på tværs af de fire indholdssites (**steamgears.eu**, **brygguiden.dk**, **photonsleep.com** og **warpstorm.online**) i lokale tar-arkiver og Google Drive — samt installerer brugerens GSD-arbejdspakke i Antigravity-miljøet. **Der er ikke udført nogen live WordPress-ændringer på noget site**, og ingen procenter i `projektstatus.json` er flyttet (live-publicering og WP-oprydning følger ejerens promote-gates).

---

## 1. GSD-pakke installeret (`antigravity-gsd-pakke.zip`)

Brugerens vedhæftede pakke `/home/antigravity/antigravity-gsd-pakke.zip` blev pakket ud, originale konfigurationer fik dato-stemplet backup (`*.bak.*`), og filerne blev installeret og verificeret uden at overskrive den globale Novamira-opsætning:

- **Global instruktion (`GEMINI.md`):** kopieret til `~/.gemini/GEMINI.md` (`2.871` bytes) og flettet ind i `/home/antigravity/.gemini/config/GEMINI.md` (`4.280` bytes) med fuld Novamira-keepalive-opsætning bevaret.
- **GSD-skill (`gsd`):** gemt til `~/.gemini/config/skills/gsd/SKILL.md` (`679` bytes) og registreret i Antigravity (`list_skills` bekræftet).

---

## 2. Artikler, guides og medieproduktion pr. site

Samlet produktion af nye/opgraderede artikler, WebP-illustrationer, redaktionelle kort, `2:3` Pinterest-pins og `12,0 s` MP4-videoer med `.srt`-undertekster (renderet via [`tools/build_portfolio_media_backup.py`](../../tools/build_portfolio_media_backup.py)):

| Site | Artikler / Guides i backup | Billeder & Kort (`1200x675` WebP) | Pinterest-pins (`1000x1500` WebP) | MP4-videoer + `.srt` (kun backup/Drive) |
| --- | --- | --- | --- | --- |
| **steamgears.eu** | `84` i `adsense-kopi/` + `20` relaunch-HTML + `10` nye opgraderinger | `21` featured WebP (`<= 120 KB`) | `21` pins (`docs/relaunch-artikler/media/pins/`) | `25` (`20` x `9:16` + `5` x `16:9`) |
| **brygguiden.dk** | `63` statiske sider + `drafts/` (`0` problemer, `31/31` tests) | `39` AI-illustrationer + `25` redaktionelle kort | `39` danske pins (`assets/pins/`) | `24` (`20` x `9:16` + `4` x `16:9`) |
| **photonsleep.com** | `45` HTML-artikler + `8` sider (`ALL PASS`) | `45` eksisterende featured WebP (`26`–`70`) | `16` live i repo (`assets/pins/`) + `45` i backup | `20` (`16` x `9:16` + `4` x `16:9`) |
| **warpstorm.online** | `19` HTML + `3` PDF-manuskripter + katalog + `2x2` backup-guides | `5` nye WebP (`<= 97 KB`) + `28` eksisterende | `14` GW-IP-fri pins (kun backup, `<= 97 KB`) | `16` (`14` x `9:16` + `2` x `16:9`) |
| **Samlet** | **Komplet korpus pr. 10/12** | **138 WebP-aktiver styret via manifester** | **119 unikke WebP-pins** | **85 MP4 + 85 `.srt`** |

### Højdepunkter i indhold og værn pr. site

- **steamgears.eu (`docs/relaunch-artikler/opgraderinger/`):** `10` butiksfri HTML-guides (`>= 1.100` ord pr. artikel, `5` FAQ-spørgsmål pr. side, `0` `<h1>`-tags, `0` `/shop/`-, `/product/`- eller `/go/<num>`-links og `0` døde interne links), plus `21` WebP featured + pins med `MANIFEST.json` og `MANIFEST.md`.
- **brygguiden.dk (`assets/illustrations/` & `assets/pins/`):** De `11` eksisterende JPG-illustrationer fra `wip/ai-illustrations-pakke1` blev kombineret med `28` nygenererede skandinaviske kaffefotografier (`39` i alt, RGB WebP `<= 120 KB`), `25` danske redaktionelle kort til resterende sider (`assets/illustrations/cards/`) samt `39` danske `1000x1500` pins. Lokal branch `wip/ai-illustrations-pakke1` er bevaret urørt.
- **warpstorm.online (`docs/digital-products-catalog.md`, `docs/digital-guides/`, `docs/backup-guides/`):** `8` tekstfiler (`WS-PDF-01/02/03`, katalog og 2 Workbench-guides til baser og malingafrensning), samt `5` nye `1200x675` WebP (`<= 97 KB`, strikt GW-IP-fri uden brug af den kasserede kriger-variant) og `14` GW-IP-fri pins i backup-træet. Alle `27` `GW_FORBIDDEN_PATTERNS` har **0 træf** på de nye docs, pins og video-storyboards; intet auto-40K på `ID 231`.
- **photonsleep.com (`assets/pins/`):** `16` pins for de live publicerede indlæg (`26, 28–31, 33–36, 38, 40–45`) ligger i repoet med strikt `PhotonSleep`-casing, mens alle `29` kladde-pins (`27, 32, 37, 39` + `46–70`) udelukkende ligger i backup-mappen og Drive-arkivet.

---

## 3. Videoproduktion (`85` MP4 + `85` `.srt`) og teknisk verifikation

- Ingen `.mp4`-binærfiler er lagt i nogen af de fire git-repos — samtlige `85` videoer, `85` `.srt`-filer og `VIDEO-STORYBOARDS.json` / `.md` ligger i `/home/antigravity/portfolio-content-backup-2026-12-10/<site>/videos/` og på Google Drive.
- Specifikation pr. fil: `12,0` s varighed (`3` storyboard-slides a `4,0 s` med bløde `0,4 s` crossfades), `30 fps`, H.264 (`libx264`, `yuv420p`, `+faststart`), stereo `AAC` (`44,1 kHz`, `128 kbps`) med rolig ambient treklang ved ca. `-28 dBFS`.
- Offline selftest (`python3 -B tools/build_portfolio_media_backup.py --selftest`) bestod `6/6` fixtures, og `--verify` bekræftede **85/85** MP4-filer med `ffprobe` (`1080x1920` for `70` Shorts, `1280x720` for `15` Hub-videoer, varighed `>= 11,5 s`, størrelse `> 50 KB`) og non-empty `.srt`.

**Efterprøvet 13/12 2026 på FFmpeg 9.1.** JPEG-slides bevarede fuldt farveområde gennem overblændingen, så `ffprobe` rapporterede `yuvj420p` trods `-pix_fmt yuv420p`. Eksporten konverterer nu hver slide til begrænset farveområde med `scale=…:out_range=tv` før overblændingen. `ffprobe` målte `yuv420p` og `color_range=tv` efter rettelsen. Medieselvtesten bestod 6 af 6 kontroller.

---

## 4. Lokal tar.gz-pakke og Google Drive-upload

Alle fire sites blev samlet i `/home/antigravity/portfolio-content-backup-2026-12-10/` (`1.515` kildefiler, `168.448.774` bytes), pakket som `tar -tzf`-verificerede `.tar.gz`-arkiver, hash-beregnet i `SHA256SUMS.txt` og uploadet til Google Drive-mappen **2026-12-10-komplet-indhold-billede-video-backup** (ID `1OnGKygDBgFoNvpuZQ5-5dX4gmtbYELlF`, under **Steamgears – backup** `1z8XGJDGSU1yk7Li2bfvGusH4i4aphMf-`).

- **Drive-link:** `https://drive.google.com/drive/folders/1OnGKygDBgFoNvpuZQ5-5dX4gmtbYELlF`

| Filnavn på Google Drive | Drive File ID | Størrelse (bytes) | Medlemmer (`tar -tzf`) | SHA-256 |
| --- | --- | ---: | ---: | --- |
| `steamgears.eu-backup-2026-12-10.tar.gz` | `1LSXnZOehsA3HRmIgTxrYZ3Rj8QCzncGm` | `46.476.314` | `710` | `0a38166a812607a7a5f7c1c1ab37ed239e2ba51c549a23ad06786f7d5fa20b5f` |
| `brygguiden.dk-backup-2026-12-10.tar.gz` | `1o4zQ6pwezHVnWq3zXnEr7BpwjNs3KcrZ` | `49.333.933` | `576` | `7e4c77a4f389a8b3d2288e1d08ef19370636a43eb96dddedb53ba393931e9090` |
| `photonsleep.com-backup-2026-12-10.tar.gz` | `1nIZdtrHM44uCS-GDkOKc9vH3T2Q4XCcm` | `36.071.478` | `216` | `fb44af0338565c4062b41b8531dcc3867b3961af9ec495c67b882eed3277900a` |
| `warpstorm.online-backup-2026-12-10.tar.gz` | `1_xUUyU6MQ61eF_mu1wjUYBdvRxhZgRiG` | `24.473.009` | `137` | `4670895e8729604be97cf6ee1e973258bc1bd27f9afefc6697cc534ca5465fb3` |
| `BACKUP-MANIFEST.json` | `19hNZ5W61tstOuipyYhwlBjquGuSmYuYA` | `297.932` | — | genereret af `--pack` |
| `BACKUP-MANIFEST.md` | `1Fli_lV9FyVVKHCoreJr3ldV8LmLfMml3` | `894` | — | genereret af `--pack` |
| `VIDEO-STORYBOARDS.json` | `1HKQrDcxwfAWhyZ4Ge3w25DDjFlavsLuq` | `106.629` | — | genereret af `--build` |
| `VIDEO-STORYBOARDS.md` | `1Q5ClDOrqjapDVTLx8w2SVD2mZo0_f_Z7` | `10.907` | — | genereret af `--build` |
| `SHA256SUMS.txt` | `1yiDpX2KaB8FLNdsKlwnAezqVs4P062gJ` | `193.282` | — | samtlige kilde- + tar-hashes |

Verifikation via `gdrive readonly ls 1OnGKygDBgFoNvpuZQ5-5dX4gmtbYELlF --max 50 --json` bekræfter samtlige `9` filer byte-identisk i mappen.

---

## 5. Værn og næste ejer-handlinger

- Samtlige offline repo-værn bestået på alle fire repositories (`brygguiden.dk/tools/verify.py` `7/7` + `31/31` tests, `photonsleep.com/tools/verify.py` `ALL PASS`, `warpstorm-site/tools/verify.py` `ALL VERIFY CHECKS PASSED` + `preflight_wave5.py --offline`, samt `steamgears-site`: `projektstatus.py`, `samtalepunkter.py`, `fejlscan.py`, `byg_adsense_kopi.py --check`, `patch_notes.py --check` og `commit_check.py`).
- **Hvad stadig mangler (kræver ejerens paneler/promote-gate):** udrulning af kladder/billeder/pins til live WordPress (`brygguiden.dk` App Password + billednøgle, `photonsleep.com` Sync-kø, `steamgears.eu` `#2399–#2418` samt Awin/Amazon/Pinterest, `warpstorm.online` manual upload af `adsense` + `setup` zip og `DB_*`-secrets til `S5.12` backup-øvelsen hvis frist rammer dag 31 den 10/12).
