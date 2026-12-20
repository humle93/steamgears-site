# Autopilot 7.123.0 — offentlig gråzone-debug (19/12 2026)

**Målt 19/12 2026 fra sandkassen, uden credential og uden skrivning til live.** Alle fire sites
(`steamgears.eu`, `brygguiden.dk`, `warpstorm.online`, `photonsleep.com`) kører Steamgears Autopilot
**7.123.0**, mens repoet på `main` (`9d7c7e4`) står på **7.120.9**. Kilden til 7.123.0 findes ikke i repoet,
på nogen GitHub-branch eller tag, i nogen GitHub-release (nyeste er `v7.119.3`) eller i et offentligt
GitLab-projekt (`gitlab.com/humle93/steamgears-site` svarer 404 anonymt).

## Hvad der kunne læses uden login

Live-installationen udstiller tre dokumentfiler under `/wp-content/plugins/steamgears-autopilot/`:

| Fil | HTTP | Størrelse |
| --- | --- | --- |
| `CHANGELOG.md` | 200 | 118 577 B |
| `README.md` | 200 | 50 215 B |
| `ROADMAP.md` | 200 | 235 737 B |

`readme.txt` giver 455 (Simplys WAF-side), og PHP-filer svarer 0 bytes (bliver eksekveret, ikke vist).
Live-changelogen har fire versioner som repoet mangler: **7.121.0, 7.121.1, 7.122.0 og 7.123.0**.

- **7.121.0** — `SGAP_CC::status()` og `/sgap/v1/snapshot` (`status.command_center`) returnerer `ts`.
- **7.121.1** — `SGAP_Updater` læser også GitLab Releases + Generic Package Registry; nyt `tools/gitlab_release.py`.
- **7.122.0** — `POST /sgap/v1/niche/draft` (idempotent via `X-Op-Id`, låst til `draft`), `SGAP_Site::consent_status()` i snapshot, samt rettelse af `SGAP_Updater::gitlab_token()` (`ArgumentCountError`).
- **7.123.0** — Passive Multi-Site Core fase 0–5 via `includes/loader-7121.php` (`site-presets.php`, `openrouter-failover.php`, `affiliate-telemetry.php`, `fresh-pin-card.php`, `channel-circuit-breaker.php`, `priority-scheduler.php`), HMAC-signeret `POST /wp-json/cc-bridge/v1/ingest` (`cc-bridge-ingest.php`), og `wp-mu-plugin/cc-media-and-schema-optimizer.php` (v3.1).

Live-README afviger fra repoets README (20 diff-linjer): live beskriver både OpenRouter gratis-rotation og
MWAPI samt valgfri Command Center-parring, mens repoets README stadig siger at Command Center er lukket og
kun nævner MWAPI. Live-ROADMAP har 7.121.1 og 7.121.0 øverst, men ikke 7.122.0/7.123.0.

## Gråzone-målinger på de fire sites

- **Namespaces i `/wp-json/`:** `sgap/v1` og `cc-bridge/v1` på alle fire.
- **Ruteantal:** `steamgears.eu` 51, de tre øvrige 48. Forskellen er `/sgap/v1/tick`, `/sgap/v1/lead` og `/sgap/v1/withdrawal`, som kun findes på `steamgears.eu`.
- **Alle 7.123-ruter er registreret på alle fire:** `/sgap/v1/presets`, `/sgap/v1/presets/apply`, `/sgap/v1/priorities`, `/sgap/v1/affiliate/preflight/(?P<post_id>\d+)`, `/sgap/v1/affiliate/telemetry`, `/sgap/v1/ai/failover-status`, `/sgap/v1/channel-health/breakers`, `/sgap/v1/channel-health/reset`, `/sgap/v1/niche/draft` samt `/cc-bridge/v1` og `/cc-bridge/v1/ingest`.
- **Offentlige ruter:** `/sgap/v1/openapi` svarer 200 med `info.version = 7.123.0` på alle fire; `/sgap/v1/forum/topics` svarer 200 på alle fire. `/sgap/v1/tick` svarer 200 på `steamgears.eu` med `{"ok":true,...,"source":"tick"}` og 404 `rest_no_route` på de tre øvrige.
- **Beskyttede ruter:** 401 overalt. `steamgears.eu` bruger `sgap_rest_unauthorized`; de tre øvrige bruger WordPress' `rest_forbidden`.
- **HMAC-ruten `/cc-bridge/v1/ingest`:** POST med `{}` uden signatur, med `X-CC-Signature: sha256=0000`, med tom nøgle, og med nøglerne `secret`, `sgap` og `test` gav alle 401 `cc_bridge_bad_signature`. Ingen omgåelse fundet. Uautoriseret `POST /sgap/v1/niche/draft` gav 401 `sgap_rest_unauthorized`.
- **cron-tick på GitHub:** fejlede gentagne gange 14/12–19/12 (senest 08:44 UTC 19/12). De seneste to kørsler (14:41 og 18:48 UTC) var grønne, og en manuel `GET /sgap/v1/tick` kl. 21:08 UTC gav 200 `ok:true`. Mønstret ligner den kendte periodiske 401 fra `SGAP_Hotfix_7120` uden for repoet.

## Konklusion og næste skridt

Ingen anonym forespørgsel gav en fatal fejl eller en åben barriere på nogen af de fire sites. De nye moduler i
7.123.0 indlæses og registrerer deres ruter på alle fire sites. Det, der ikke kan afgøres herfra, er koden bag
7.121–7.123 (PHP-kilden kan ikke hentes uden login, og GitLab-projektet er privat), om `/sgap/v1/lead` og
`/withdrawal` mangler med vilje på de tre øvrige sites, og hvorfor `cron-tick` stadig fejler periodisk.

For at debugge 7.123.0 videre skal ejeren lægge 7.123.0-zip'en eller kildekoden i workspace, eller gemme
adgang til GitLab/live som projekt-secret. Repoets egen 7.120.9-kode er uændret og består stadig alle 38 værn
(1 976 PASS / 0 FAIL, målt tidligere 19/12).
