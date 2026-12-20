---
phase: 01-kanalmotor-og-meta-kobling
plan: 01
status: complete
completed: 2026-12-19
one_liner: "Udvidet load_campaign.py til alle 11 kø-kanaler + 4 domæner (23 checks OK) og indbygget Meta Page-ID-tabel + --save-page-token i meta_connect.py (55 checks OK)."
---

# Summary 01-01

- `tools/load_campaign.py`: understøtter nu alle 11 kø-kanaler og `--site-host` / `payload.site_host` (`23/23` fixtures bestået).
- `tools/meta_connect.py`: har `KNOWN_SITE_PAGES` (`1480369375162549`, `1592274733962632`, `1492291893974085`, `steamgears.eu` afventende), `--site-map` og `--save-page-token` (`55/55` checks bestået).
