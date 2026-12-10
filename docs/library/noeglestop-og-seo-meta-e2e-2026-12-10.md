# Nøglestop og SEO-meta målt på WordPress — 10/12 2026

Tre poster i pluginnets arbejdskø stod på 75 % med den sidste fjerdedel (hver `0,025 d`) som
ubekræftet WordPress-afprøvning: **P38** (7.112.0, nøglestop i daglig kørsel og dashboard),
**P42** (7.115.1, nøglestop for nyudgivne indlæg i `SGAP_Auto::promote_new()`) og **P39**
(7.113.0, 60/155-grænserne på AI-skrevet SEO-meta). Alle tre er nu kørt ende-til-ende på et
rigtigt installeret WordPress **7.2** med SQLite og plugin **7.115.1** bygget direkte fra
release-pakken (`tools/release.py --build-zip`), og for P39 sammen med den rigtige **Rank Math SEO
1.0.284** fra wordpress.org.

Kørslerne ligger i [`tools/wp_key_stop_e2e.py`](../../tools/wp_key_stop_e2e.py) (**26/26 PASS**,
to gange inkl. `--fresh`) og [`tools/wp_meta_fit_e2e.py`](../../tools/wp_meta_fit_e2e.py)
(**18/18 PASS**, to gange inkl. `--fresh`).

---

## 1. Afgrænsning og metode

Begge målinger bruger den delte WordPress-opsætning i [`tools/wp_e2e_env.py`](../../tools/wp_e2e_env.py)
(WordPress **7.2** · `sqlite-database-integration` · PHP **8.3.6**) og installerer pluginnet fra den
byggede zip-pakke i stedet for direkte fra arbejdstræet.

Kun værtsnavnene (`api.mwapi.dev` og `openrouter.ai`) omdirigeres i WordPress' `pre_http_request` til
en lokal HTTP-server (`ThreadingHTTPServer`): pluginnets egen URL-sti, `Authorization`-header og
JSON-krop sendes uændret igennem, og svarkoderne `401`, `403`, `500` og `200` returneres gennem
samme HTTP-lag. AI-redaktøren (`sgap_editor_models`) holdes slukket, så kaldtællerne kun måler de
undersøgte funktioner.

For P39 installeres og aktiveres `seo-by-rank-math/rank-math.php` (**1.0.284**) med
`rank_math_registration_skip = true`, så Rank Math selv skriver `<title>` og `<meta name="description">`
på de udgivne indlægs permalinks over `php -S`.

---

## 2. P38 og P42 — nøglestop (`wp_key_stop_e2e.py`, 26/26 PASS)

Syv faser kørte på samme engangssite (`7.115.1`, PHP `8.3.6`):

| Fase | Indgang og modpart | Målt resultat |
| --- | --- | --- |
| `p38_mwapi_401` | `do_action(SGAP_Install::GENERATE_CRON)` mod MWAPI `401` (4 ventende sider) | Præcis **1** HTTP-kald med `e2e-bad-mwapi-key` (`max_tokens: 3600`); `sources: 1`, `drafts: 0`, `stop_reason: "key"`, `credit_stop: 3`; fejlbesked peger på `api.mwapi.dev/keys` (ikke kredit); 0 kladder, 0 kø-rækker, `[0,0,0,0]` nedkøling |
| `p38_openrouter_403` | Samme 4 sider med `ai_text_provider=openrouter_free` mod OpenRouter `403` | Præcis **1** HTTP-kald til `openrouter.ai/api/v1/chat/completions` (ingen rotation over de 3 `:free`-modeller og ingen forsøg på side 2–4); peger på `openrouter.ai/keys`; `[0,0,0,0]` nedkøling |
| `p38_dashboard` | `wp_ajax_sgap_gen_one` (admin + `sgap_generate`-nonce) mod MWAPI `401` | Præcis **1** kald; JSON svarer `stop: true`, `stop_reason: "key"`, `stop_text` med `{n}` og `api.mwapi.dev/keys`; 0 nye kladder og ingen nedkøling |
| `p38_recovered` | Næste cron-kørsel efter udbyderen svarer `200` | Alle **4** ventende sider tages (**4** kald, **12** kladder over facebook/instagram/pinterest, `errors: []`, alle 4 sider får `_sgap_promoted_at`) |
| `p42_new_posts_401` | 4 `wp_insert_post()` udløser `transition_post_status` → `on_publish()` → `NEW_CONTENT_CRON` mod `401` | Hooken samler `[id1..id4]` og planlægger kørsel +300 s; ved `401` sendes præcis **1** HTTP-kald, `sources: 1`, `stop_reason: "key"`, `credit_stop: 4`; alle 4 id'er bevares i `sgap_new_content` med det afviste indlæg først; nyt forsøg planlægges 6 timer frem (`retry_delta_s: 21600`) |
| `p42_non_key_500` | 2 nye indlæg mod MWAPI `500` | Ikke-nøglefejl stopper ikke løkken: begge indlæg prøves (**2** kald, `sources: 2`, 0 kladder) |
| `p42_recovered_200` | Næste `NEW_CONTENT_CRON` mod `200` for alle 4 nye indlæg | Alle **4** indlæg behandles (**4** kald, **12** kladder, `errors: []`, `sgap_new_content` tom, alle 4 har `_sgap_promoted_at`) |

Det afgørende er tallet **1** mod både `401` og `403` i både cron, OpenRouter `:free`-kæden,
dashboardet og `SGAP_Auto::promote_new()`, kombineret med at kø og nedkøling efterlades urørte så
efterfølgende `200`-kørsler samler samtlige ventende sider og nye indlæg op uden tab.

---

## 3. P39 — SEO-meta 60/155 med Rank Math (`wp_meta_fit_e2e.py`, 18/18 PASS)

Fire faser på et frisk engangssite med WordPress **7.2**, plugin **7.115.1** og Rank Math **1.0.284**:

| Fase | Vej og rå AI-tekst | Gemt meta og live Rank Math HTML |
| --- | --- | --- |
| `write_article` | `SGAP_Studio::write()`: 72-tegns `meta_title`, 205-tegns 2-sætnings `meta_description` | Kladde oprettet (`seo_meta_saved_for: ["Rank Math"]`); `rank_math_title` afkortet ved ordgrænse til **56 tegn** (`<= 60`); `rank_math_description` afkortet ved sætningsgrænse til **101 tegn** (ender på `.`, i `70..155`) |
| `optimize_seo` | `SGAP_Studio::optimize($id, true)`: 83-tegns `meta_title`, 181-tegns én-sætnings `meta_description` | Gemt `rank_math_title` på **57 tegn** og ordafkortet `rank_math_description` på **155 tegn**; live HTTP GET `200` på permalinket viser nøjagtig `<title>Bryg kaffe med præcision hjemme i eget køkken – guide til</title>` og den 155-tegns `<meta name="description">` |
| `optimize_site_seo` | `SGAP_Site_SEO::scan()` + `SGAP_Site_SEO::fix()` på indlæg med forældet lang beskrivelse | `fixed: 1`, `applied: true`; `rank_math_title` **58 tegn** og `rank_math_description` **86 tegn**; `sgap_seo_site`-cachen opdateret med samme værdier; HTTP GET `200` viser dem i `<head>`; `SGAP_Meta_Audit::audit()` giver `checked: 2, clean: 2` (`0` fejl i alle kategorier) |
| `already_fits` | `SGAP_Studio::optimize($id, true)` med 30-tegns titel og 123-tegns beskrivelse | Begge værdier gemmes og vises uændret af Rank Math på HTTP `200`; samlet `SGAP_Meta_Audit::audit()` over alle 3 udgivne indlæg melder `checked: 3, clean: 3` |

Alle fire faser sendte præcis **1** kald til `api.mwapi.dev` med `Bearer`-nøglen.

---

## 4. Hvad der stadig ikke er bevist (og én iagttagelse)

- **Ingen rigtige kald til levende AI-udbydere.** Begge scripts beviser pluginnets adfærd mod ægte
  WordPress, SQLite, Rank Math, cron, AJAX, publish-hooks og databasetabeller; den levende MWAPI- og
  OpenRouter-nøgle afhænger fortsat af ejerens nøgleindsættelse.
- **`SGAP_Meta_Audit` måler indlægstitlen mod 60 tegn.** Ved audit over sider tjekker
  `SGAP_Meta_Audit::rows()` indlæggets egen `post_title` (`get_the_title()`), mens
  `SGAP_Studio::set_seo_meta()` og Rank Math bruger `rank_math_title` i `<head>`. Indlægsoverskrifter
  over 60 tegn klippes altså bevidst ikke i databasen — men SEO-meta-titlen gør.
- **Åbent i plugin-køen bagefter:** P40 (`0,175 af 0,20 d`, rigtige kald til `openrouter.ai`) og P41
  (`0,075 af 0,10 d`, et klik mod et kørende Command Center 7.98+) samt P9.8 (`0,05 d`) og P33
  (`0,01 d`) kræver ejerens miljø eller nøgle og forbliver uafsluttede.

---

## 5. Sådan køres målingerne

```bash
python3 tools/wp_key_stop_e2e.py --fresh --json /tmp/wp_key_stop.json
python3 tools/wp_meta_fit_e2e.py --fresh --json /tmp/wp_meta_fit.json
```

Exit `0` = alle checks PASS, `1` = mindst én check fejlede, `2` = WordPress-miljøet kunne ikke bygges.

---

## 6. Regnestykket

| Modul | Før | Efter | Grundlag |
| --- | --- | --- | --- |
| **P38** — stop ved første afviste AI-nøgle | 0,075 | **0,10 d** | 26/26 i `wp_key_stop_e2e.py`: MWAPI `401`, OpenRouter `403`, dashboard AJAX og `200`-genoptagelse målt på WordPress 7.2 (`7.115.1`) |
| **P39** — SEO-meta inden for 60/155 tegn | 0,075 | **0,10 d** | 18/18 i `wp_meta_fit_e2e.py`: `write`, `optimize`, `Site_SEO::scan/fix`, live Rank Math `<head>` og `SGAP_Meta_Audit` 3/3 clean |
| **P42** — nye opslag stopper ved afvist AI-nøgle | 0,075 | **0,10 d** | 26/26 i `wp_key_stop_e2e.py`: `on_publish` → `NEW_CONTENT_CRON`, 1 kald ved `401`, 6 timers genforsøg, `500`-fortsættelse og `200`-tømning |

**Steamgears Autopilot — plugin:** **47,37 → 47,44 af 47,55 d**, altså **99,6 % → 99,8 %** (+0,2).
Tilbage i pluginnet er **0,11 d** (`P9.8` 0,05, `P40` 0,025, `P41` 0,025, `P33` 0,01), alle afventende
enten ejerens nøgle/CC eller et live klik.
