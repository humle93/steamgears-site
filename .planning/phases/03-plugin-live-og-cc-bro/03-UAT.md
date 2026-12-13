---
status: testing
phase: 03-plugin-live-og-cc-bro
source: [03-VERIFICATION.md]
started: 2026-12-13T00:00:00Z
updated: 2026-12-13T20:44:04+01:00
---

## Current Test

number: 1
name: Live plugin-version and cache verification
expected: |
  Confirm the already deployed Steamgears Autopilot release remains active on steamgears.eu and sister sites, with no downgrade from the current deployed versions, and verify the corresponding live snapshot and cache state.
awaiting: user response

## Tests

### 1. Live plugin-version and cache verification
expected: Confirm current live versions and cache state on all four sites; keep the deployed hotfix versions and do not downgrade to the older 7.119.0 target in this plan.
result: [pending]

**Delvis evidens 2026-12-13:** De installerede versioner er registreret i STATE.md. Det offentlige snapshot på Steamgears returnerede HTTP 401. Autoriserede snapshots og W3TC-kontroller udestår.

### 2. Command Center bridge polls and REST contract
expected: Verify the already configured HTTPS Command Center bridge, P47 X-Op-Id dry-run and operations lookup, one priorities poll, and one draft-first deploy-request poll. The WordPress SSO redirect and secure session cookie were already verified on 2026-12-13.
result: [pending]

**Delvis evidens 2026-12-13:** `/cc/health` returnerede HTTP 200 med `version: 7.118.0` og `status: ok`. Den dokumenterede WordPress-SSO-test dækkede en rigtig billet og sikker sessionscookie. Landing på Forbindelser, genbrugsafvisning og de øvrige brotests udestår.

### 3. Live admin UI, channels, OpenRouter, and Rank Math
expected: Verify P46 admin menu and absence of shop remnants, all 15 P43 guide cards, P45 OpenRouter Last test state, P44 channel setup and presets across four sites, and the 7.118.2 Rank Math home-page bridge.
result: [pending]

## Summary

total: 3
passed: 0
issues: 0
pending: 3
skipped: 0
blocked: 0

## Gaps
