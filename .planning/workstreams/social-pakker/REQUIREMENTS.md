# Requirements — Social Media-pakker (4 Sites × 13 Kanaler)

**Defineret:** 2026-12-19
**Core Value:** Maskinvaliderede, køreklar social media-pakker til alle 4 portefølje-websites og alle 13 kanaler i Steamgears Autopilot `7.120.9`.

## v1 Requirements

### Kanalmotor & Meta-kobling

- [x] **REQ-SOC-01**: `tools/load_campaign.py` validerer alle 11 kø-kanaler (`facebook`, `instagram`, `pinterest`, `threads`, `twitter`, `linkedin`, `bluesky`, `mastodon`, `telegram`, `youtube`, `google`) med `SGAP_Preflight`-budgetter og `site_host` pr. domæne (`23/23` selftests).
- [x] **REQ-SOC-02**: `tools/meta_connect.py` kender de verificerede Facebook Graph Page-ID'er (`brygguiden.dk`=`1480369375162549`, `photonsleep.com`=`1592274733962632`, `warpstorm.online`=`1492291893974085`, `steamgears.eu`=afventer Meta-verifikation) og tilbyder `--site-map` + `--save-page-token` (`55/55` selftests).

### Indholdspakker (4 Sites × 13 Kanaler)

- [x] **REQ-SOC-03**: `social-packages/channel-profiles-4sites.json` leverer bio, handle-forslag, UTM-skabelon, nøgleliste (`SGAP_Channel_Setup`), Pinterest-boards, YouTube OAuth callback og RSS/Publer-bro for alle `52` site×kanal-kombinationer.
- [x] **REQ-SOC-04**: Hvert af de 4 sites har `33` kø-opslag (3 bølger × 11 kø-kanaler = `132` i alt), `5` Reddit community-pakker (`20` i alt) og `3` YouTube Shorts-manuskripter (`12` i alt) mod levende HTTPS-artikler og levende HTTPS-billeder (`0` fejl i `load_campaign.py`).

### Værn, Dokumentation & Live-aktivering

- [x] **REQ-SOC-05**: `tools/build_social_packages.py --selftest` er koblet på `tools/natlige-vaern.sh`, dokumenteret i `docs/library/social-media-pakker-alle-sites-2026-12-19.md`, eksporteret til PDF i `reports/` og ført i `projektstatus.json`.
- [ ] **REQ-SOC-06**: Live indsættelse af ejerens 3 Meta Page-tokens (og øvrige kanal-tokens) samt kørsel af `--push-wp --apply` og `load_campaign.py --post`.

## Traceability

| Requirement | Phase | Status |
| --- | --- | --- |
| `REQ-SOC-01`, `REQ-SOC-02` | Phase 1 | Complete (`verified`) |
| `REQ-SOC-03`, `REQ-SOC-04` | Phase 2 | Complete (`verified`) |
| `REQ-SOC-05` | Phase 3 | Complete (`verified`) |
| `REQ-SOC-06` | Phase 4 | Pending owner tokens (`human_needed`) |
