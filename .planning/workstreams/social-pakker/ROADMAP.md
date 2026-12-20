# Roadmap — Social Media-pakker (4 Sites × 13 Kanaler)

## Milestone M1: Komplette Social Media-pakker til Steamgears Autopilot `7.120.9`

| Phase | Navn | Krav | Estimat | Status |
| --- | --- | --- | --- | --- |
| Phase 1 | Kanalmotor, 11-kanals preflight & Meta Page-ID-kobling | `REQ-SOC-01`, `REQ-SOC-02` | `0,8 d` | Complete ✓ |
| Phase 2 | Komplette pakker til 4 sites × 13 kanaler (`132` kø + `20` Reddit + `12` Shorts) | `REQ-SOC-03`, `REQ-SOC-04` | `0,8 d` | Complete ✓ |
| Phase 3 | Natligt værn, biblioteksrapport, PDF & projektstatus | `REQ-SOC-05` | `0,2 d` | Complete ✓ |
| Phase 4 | Live token-indsættelse (`meta_connect.py --apply`) & kø-indlæsning (`--post`) | `REQ-SOC-06` | `0,2 d` | Ready (afventer ejer-tokens) |

---

### Phase 1: Kanalmotor, 11-kanals preflight & Meta Page-ID-kobling
- **Goal:** Udvid `tools/load_campaign.py` til alle 11 kø-kanaler og 4 domæner, og kod ejerens 3 verificerede Facebook Graph Page-ID'er ind i `tools/meta_connect.py`.
- **Plans:** `01-01-PLAN.md` (1/1 complete)

### Phase 2: Komplette pakker til 4 sites × 13 kanaler
- **Goal:** Byg og valider `social-packages/` for `steamgears.eu`, `brygguiden.dk`, `warpstorm.online` og `photonsleep.com` på tværs af alle 13 kanaler i pluginnet.
- **Plans:** `02-01-PLAN.md` (1/1 complete)

### Phase 3: Natligt værn, biblioteksrapport, PDF & projektstatus
- **Goal:** Kobl `build_social_packages.py --selftest` på `tools/natlige-vaern.sh`, udgiv rapport + PDF i `docs/library/` og `reports/`, og opdatér `projektstatus.json`.
- **Plans:** `03-01-PLAN.md` (1/1 complete)

### Phase 4: Live token-indsættelse & kø-indlæsning
- **Goal:** Modtag ejerens 3 Meta Page-tokens sikkert (uden rå tekst i chat), skriv dem til WordPress på `brygguiden.dk`, `photonsleep.com` og `warpstorm.online`, og indlæs køpakkerne med `load_campaign.py --post`.
- **Plans:** `04-01-PLAN.md` (`autonomous: false`, ejer-gate)
