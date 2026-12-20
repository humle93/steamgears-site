---
phase: 02-social-pakker-4-sites-13-kanaler
status: passed
verified: 2026-12-19
score: 4/4
---

# Verification — Phase 2

- `python3 tools/build_social_packages.py --selftest` → `4 sites · 52 kanalkonfigurationer · 132 kø-opslag · 20 Reddit-pakker · 12 YouTube Shorts · 0 fejl`.
- `python3 tools/load_campaign.py social-packages/<site>/queue-all-channels.json` → `OK` (`0` fejl) på alle 4 sites.
