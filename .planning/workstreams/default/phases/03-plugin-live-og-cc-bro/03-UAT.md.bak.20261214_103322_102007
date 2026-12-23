---
status: testing
phase: 03-plugin-live-og-cc-bro
source: [03-VERIFICATION.md]
started: 2026-12-13T00:00:00Z
updated: 2026-12-14T02:44:15+01:00
---

## Current Test

number: 2
name: Command Center-bro, polling og REST-kontrakt
expected: |
  Afklar P47-kontrakten for skrivefri forhåndsvisning. Verificér et priorities-poll og et deploy-request-poll med statusopdatering på et egnet testsite.
awaiting: user response

## Tests

### 1. Live plugin-version and cache verification
expected: Confirm current live versions and cache state on all four sites; keep the deployed hotfix versions and do not downgrade to the older 7.119.0 target in this plan.
result: pass

**Brugerbekræftelse 2026-12-13:** De fire autentificerede snapshots er bekræftet via accepttesten.

**Delvis evidens 2026-12-13:** Den autentificerede Autopilot-status gav samme aktive version som pluginlisten på alle fire sites. Novamiras pluginliste viste følgende cachetilstand.

| Site | Autopilot | W3 Total Cache |
| --- | --- | --- |
| steamgears.eu | `7.119.5` | `2.11.1`, inaktiv |
| brygguiden.dk | `7.120.3` | `2.11.1`, aktiv |
| photonsleep.com | `7.119.3` | Fremgår ikke af pluginlisten |
| warpstorm.online | `7.119.3` | `2.11.1`, aktiv |

Autopilot-status har ikke felterne `site_url` og `request_id`. Ved denne delmåling udestod det autentificerede Command Center-snapshot på `/sgap/v1/snapshot` på alle fire sites.

### 2. Command Center bridge polls and REST contract
expected: Verify the already configured HTTPS Command Center bridge, P47 X-Op-Id dry-run and operations lookup, one priorities poll, and one draft-first deploy-request poll. The WordPress SSO redirect and secure session cookie were already verified on 2026-12-13.
result: [pending]

**Delvis evidens 2026-12-13:** `/cc/health` returnerede HTTP 200 med `version: 7.118.0` og `status: ok`. Den dokumenterede WordPress-SSO-test dækkede en rigtig billet og sikker sessionscookie. Landing på Forbindelser, genbrugsafvisning og de øvrige brotests udestår.

### 3. Live admin UI, channels, OpenRouter, and Rank Math
expected: Verify P46 admin menu and absence of shop remnants, all 15 P43 guide cards, P45 OpenRouter Last test state, P44 channel setup and presets across four sites, and the 7.118.2 Rank Math home-page bridge.
result: [pending]

## Summary

total: 3
passed: 1
issues: 0
pending: 2
skipped: 0
blocked: 0

## Gaps

Live 14/12. P41, P43 og P45 bestod. P47-snapshot returnerede det sendte request-ID. Forhåndsvisning gav HTTP 200 og applied=false begge gange. Operationsopslaget gav found=false. Ingen prioriteter var gemt, og deploy-køen var tom. Status, Settings og Socialsteam var alle uden menuklassen sgap-menu-hidden. Se [livekontrol og kontrakt](../../../docs/library/gsd-livekontrol-2026-12-14.md).
