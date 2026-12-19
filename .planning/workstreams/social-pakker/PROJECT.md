# Social Media-pakker — Alle 4 Websites × Alle 13 Kanaler i Steamgears Autopilot

## Hvad dette projekt er

Et komplet, maskinvalideret social media-leveranceprojekt initialiseret med `/gsd-new-project` (`--ws social-pakker`) for hele den aktive WordPress-portefølje, der kører **Steamgears Autopilot (`v7.120.9`)**:

1. **`steamgears.eu`** (`Steamgears Workshop Editorial`, engelsk, Steampunk DIY / Clockwork / Retrofuturism — 0 butiks-/DKK-rester)
2. **`brygguiden.dk`** (`Kaffeguiden Redaktionen`, 100 % dansk, kaffebrygning og udstyr — Facebook Graph Page-ID `1480369375162549`)
3. **`warpstorm.online`** (`Warpstorm Hobby Desk`, engelsk, miniature painting & Dune/grimdark tabletop hobby — Facebook Graph Page-ID `1492291893974085`)
4. **`photonsleep.com`** (`PhotonSleep Editorial Team`, engelsk, døgnrytme, rødt/ravfarvet lys & søvnhygiejne m. *Educational only — not medical advice* — Facebook Graph Page-ID `1592274733962632`)

## Core Value

Én samlet, deterministisk sandhedskilde (`social-packages/` + `tools/build_social_packages.py` + `tools/load_campaign.py` + `tools/meta_connect.py`), hvor samtlige 52 site×kanal-konfigurationer, 132 kø-opslag, 20 Reddit-pakker og 12 YouTube Shorts-manuskripter er forhåndsvalideret mod pluginnets egne preflight- og kvalitetsværn *før* ét eneste netværkskald sendes.

## Requirements

### Validated (eksisterende i `7.120.9`)

- ✓ Direkte publicerings- og kø-adaptere i Steamgears Autopilot (`SGAP_Facebook`, `SGAP_Instagram`, `SGAP_Pinterest`, `SGAP_Threads`, `SGAP_Twitter`, `SGAP_LinkedIn`, `SGAP_Bluesky`, `SGAP_Mastodon`, `SGAP_Telegram`, `SGAP_YouTube` med `privacy='private'`, `SGAP_Publer`, `SGAP_Reddit`, `SGAP_RSS`) — existing
- ✓ 1-kliks Meta OAuth og sikker nøgleudrulning (`tools/meta_connect.py`, `0700`/`0600` uden for git) — existing

### Active

- [x] `REQ-SOC-01`: Udvid `tools/load_campaign.py` fra 3 til alle 11 kø-kanaler i `SGAP_Publer::CHANNELS` med nøjagtige `SGAP_Preflight`-budgetter (Threads maks. 1 hashtag, X 255-tegns tekstbudget, `LINK_IN_CAPTION`, YouTube `private` default og `site_host` pr. domæne).
- [x] `REQ-SOC-02`: Indbyg verificeret Facebook Graph Page-ID-kobling (`1480369375162549`, `1592274733962632`, `1492291893974085`, `steamgears.eu` afventende) samt `--site-map` og `--save-page-token` i `tools/meta_connect.py`.
- [x] `REQ-SOC-03`: Lever komplette profil- og opsætningspakker for alle 4 sites × alle 13 kanaler (`52` kombinationer i `social-packages/channel-profiles-4sites.json`).
- [x] `REQ-SOC-04`: Lever `132` kø-klare opslag (`4 × 33`), `20` Reddit community-pakker (`4 × 5`) og `12` YouTube Shorts-manuskripter (`4 × 3`) mod verificerede live-URL'er og live-billeder på alle 4 sites.
- [x] `REQ-SOC-05`: Kobling på `tools/natlige-vaern.sh`, dokumentation i `docs/library/` + visuelt verificeret PDF i `reports/` og registrering i `projektstatus.json`.
- [ ] `REQ-SOC-06`: Ejerens indsættelse af de 3 Facebook Page-tokens (samt øvrige kanal-tokens) og første live `--apply` / `--post` på de 4 sites.

### Out of Scope

- Rå tokens eller API-hemmeligheder i git eller chat — forbudt jf. sikkerhedsreglerne (`~/.config/steamgears-meta/` `0600` eller `<credential-card>`).
- Offentlig YouTube-auto-udgivelse uden gennemsyn — `SGAP_YouTube` låser altid nye uploads til `private`.
- Direkte TikTok-API-adapter — udgår indtil TikTok Direct Post app-audit foreligger (kan eventuelt rutes manuelt eller via Publer senere).

## Key Decisions

| Beslutning | Begrundelse | Status |
| --- | --- | --- |
| Eget GSD-workstream (`social-pakker`) | Bevarer eksisterende relaunch-/drift-roadmap i `.planning/workstreams/default/` uden datatab | ✓ Gennemført |
| Deterministisk pakkebygger (`tools/build_social_packages.py`) | Sikrer at drift, tegnlofter, dubletter og compliance (sprog, disclaimer, 0 DKK/shop) fanges automatisk i `natlige-vaern.sh` | ✓ Gennemført |
| Forudindlæst Meta Page-ID-tabel i `tools/meta_connect.py` | Gør udrulning af ejerens 3 eksisterende Facebook-sider (`Kaffeguiden`, `PhotonSleep`, `Warpstorm`) til en 1-linjes kommando uden at gætte ID'er | ✓ Gennemført |
