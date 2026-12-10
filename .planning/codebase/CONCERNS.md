# Concerns

**Analysedato:** 2026-12-10

_Teknisk gæld, kendte risici, udestående acceptkriterier og ejer-afhængige blokeringer pr. `2026-12-10` (plugin `7.118.0`, **99,6 %**)._

## 1. Plugin-rest (`0,19 d` tilbage af `48,35 d` i `projektstatus.json`)

`P38`, `P39`, `P40` (live på `steamgears.eu`) og `P42` er lukket 10/12 2026. Tilbage står fire `review`-poster (`P41`, `P43`, `P44`, `P45`) og to CC-blokerede poster (`P9.8`, `P33`):

| Modul | Status | Rest | Næste konkrete afklaring / blokering |
| --- | --- | --- | --- |
| **P41** — knap direkte til Command Centers nøgler (`7.115.0`) | `0,075/0,1 d` (`review`, **Næste**) | `0,025 d` | Live-klik med plugin `7.115.0+` (sæt `command_center_url` / CC-link) mod Command Center `7.98+` / `7.103.0`. WP HTTP `admin-post.php`-forløbet kan måles lokalt via `tools/wp_cc_keys_e2e.py`, mens `/cc-sso?to=forbindelser`-landing kræver CC. |
| **P43** — trin-for-trin-guide på hvert nøglekort (`7.116.0`) | `0,255/0,3 d` (`review`) | `0,045 d` | Kode og `11` smoke-checks (`plugins/tests/keys.php`) er færdige; mangler at *Settings → Keys* vises live på et site opgraderet til `7.116.0+`. |
| **P44** — direkte kanaler, social-kort, presets & kanalopsætning (`7.117.0`) | `0,35/0,4 d` (`review`) | `0,05 d` | Kode og `plugins/tests/channel-setup-all.php` er færdige; mangler live-kørsel / verifikation på de `4` sites (`steamgears.eu`, `brygguiden.dk`, `warpstorm.online`, `photonsleep.com`). |
| **P45** — AI-nøgletesten følger valgt udbyder (`7.118.0`) | `0,09/0,1 d` (`review`) | `0,01 d` | Lukkede `SGAP_KeyCheck::check_ai()`-gappet med `SGAP_OpenRouter::check()` + `6` smoke-checks; mangler installation af `7.118.0` og live-visning af nøgletest på sitet. |
| **P9.8** — prioriteter fra Command Center | `0,35/0,4 d` (`blocked`) | `0,05 d` | Kræver kørende Command Center der sender `POST /sgap/v1/priorities`. |
| **P33** — deploy-requests til Command Center | `0,19/0,2 d` (`blocked`) | `0,01 d` | Site-halvdel verificeret 8/12 (`wp_deploy_requests_e2e.py` 22/22 PASS); mangler ét rigtigt poll fra Command Center. |

## 2. Kendte kode- og dokumentationsnuancer opdaget ved inspektion

- **OpenRouter-kortets inline `Last test`-pill (`includes/keys.php:53-62` vs `keycheck.php:120-126`):** `P45` (`7.118.0`) rettede `SGAP_KeyCheck::check_ai()`, `WATCH` og statuslinjen nederst under *Test connections* (`keys.php:603`), så OpenRouter testes mod `GET /api/v1/key`. Selve kortdefinitionen `SGAP_Keys::PROVIDERS['openrouter']` mangler dog stadig et `'test'`-felt til inline-pillen på kortet (hvor `'mwapi'` har `'test' => 'mwapi'`).
- **Live-version halter bag repoet:** `steamgears.eu` kører målt `7.115.0` (10/12), mens repoet nu er `7.118.0` (`P43`–`P45`). Opgradering af live-sitet er forudsætning for at lukke `P43`, `P44` og `P45`.
- **Ældre README/ROADMAP-toptekst i pluginnet:** Toppen af `plugins/steamgears-autopilot/ROADMAP.md` (linje 3–8) og `README.md` har historiske afsnit fra `7.65.5` / `7.76.1` / `7.85` stående over de nyere P41–P45-afsnit.

## 3. Site relaunch (`steamgears.eu` — `4 af 6 faser`, `66,7 %`)

- **Fase 0–2 lukket 10/12 2026:** `37` WooCommerce-tabeller er droppet, `/go/` og `Uncategorized` er `0`, og `20/20` kladder (`#2399–#2418`) ligger klar med Rank Math-meta.
- **R4 (Fase 3) og R5 (Fase 4):** Afventer ejerens Awin- og Amazon Associates-konti, Search Console/GA4-tilkobling, Pinterest `boards:read`-scope + billednøgle samt `noindex`-afklaring for `#2261`, `#2259` og 5 *Short Stories*.
- **Affiliate-tracking (`R4`):** `SGAP_Tracking` matcher stadig numeriske kø-ID'er (`/go/<id>/`) — Awin/Amazon-links bruger `rel="nofollow sponsored noopener"` indtil eventuelle navngivne redirects bygges.

## 4. Øvrige miljø-, drifts- og kanalblokeringer

- **Kanaler & medier:** Pinterest mangler `boards:read`-scope og App ID; flere direkte kanaler mangler live-tokens; Reddit (`P5`, `96,7 %`) mangler script-app.
- **Brygguiden (`BG3`, `0/39`):** Mangler OpenAI-billednøgle i AI Engine på `brygguiden.dk`.
- **Miljø (`S5`, `60,3 %`):** Staging (`S5.1`), DNS DKIM/DMARC (`S5.7`), backup-politik/staging-restore (`S5.8`), GitHub Pro branch protection (`S5.9`) og `DB_*`-secrets til månedlig CI backup-øvelse (`S5.12`) afventer ejerens paneler.
- **Cirla C7 (`98,3 %`) & KABINE (`97,5 %`):** Cirla er slukket af ejeren 28/11 (tændes ikke uden ejerønske), og KABINE er på pause (2/12).
- **Historisk gæld i repoet:** `01-onboarding/SUMMARY.md` mangler `01-01-PLAN.md` (`C003` i `gsd-tools validate consistency`).

---

*Risikoanalyse: 2026-12-10 · plugin 7.118.0 (99,6 %)*
