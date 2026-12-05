# P34 og P36 målt på et rigtigt WordPress — begge stod som «ikke målt: installeret og …»

**Kort:** To poster i pluginnet var bygget og røgtestet, men aldrig set virke på en installeret WordPress:
**P34** (et fejlet Instagram/Pinterest-opslag uden billede skal tilbage i køen, når siden får et billede) og
**P36** (PHP-fatale fejl fra et plugin, mu-plugin eller tema skal stå i det daglige selvtjek). Begge blev målt
**5/12 2026** på **WordPress 7.1.5 + SQLite, PHP 8.3.14 og plugin 7.110.0** installeret fra den byggede
release-pakke: **12/12 PASS**, og **12/12 igen** da kørslen blev gentaget oven på det samme site. Målingen er
plugin'ets egen kode — `SGAP_Auto::health()`, `SGAP_Auto::revive_photo_failures()` og `SGAP_PhpFatals` — ikke
en kopi af den.

## 1. Miljøet og kørslen

```bash
python3 tools/wp_health_e2e.py                 # bygger engangssitet og måler P34 + P36
python3 tools/wp_health_e2e.py --fresh         # tving en ny installation
python3 tools/wp_health_e2e.py --json /tmp/health.json
```

Scriptet genbruger miljøet fra [`wp_pair_e2e.py`](../../tools/wp_pair_e2e.py): WordPress og SQLite-drop-in
hentes til `/tmp/sgap-health-e2e`, `wp-config.php` skrives med `WP_ENVIRONMENT_TYPE = 'local'`, og plugin'et
lægges ind som **den udgivne kode** — pakken bygges med `python3 tools/release.py --build-zip`, fordi
hovedgrenen ikke længere holder en zip i `plugins/`. Derefter starter `php -S` på samme adresse som
`wp-config.php` peger på, så selvtjekkets eget feed-kald rammer samme site.

Exit-koder: **0** = 12/12 PASS, **1** = en check fejlede, **2** = miljøet kunne ikke bygges.

## 2. P36 — fatale fejl i det daglige selvtjek

Loggen blev skrevet **før** processen startede, fordi `SGAP_PhpFatals::log_path()` læser `ini_get('error_log')`:
to friske fatale fejl (én fra `plugins/old-plugin/old.php`, én fra `mu-plugins/old-mu.php`) og én der var
**30 timer** gammel (`themes/old-theme`), som skal ignoreres.

| Kontrol | Målt |
| --- | --- |
| `SGAP_PhpFatals::log_path()` | `/tmp/sgap-health-e2e/php-error.log` — den log procesen faktisk skrev til |
| `recent()` | to grupper: `mu-plugins/old-mu.php`, `plugins/old-plugin` — tema-fejlen fra 30 timer siden er væk |
| `problem()` | `2 PHP fatal errors in the last 24 h: mu-plugins/old-mu.php (1×, latest 5 Dec 14:55 UTC: Call to undefined function mu_helper()); plugins/old-plugin (1×, latest 5 Dec 14:50 UTC: Call to undefined function old_helper())…` |
| `SGAP_Auto::health()` | linjen står i `problems`, ordret den samme |

Det er den adfærd posten lovede: en side der fejler, bliver nævnt ved navn i selvtjekket i stedet for kun at
stå i en logfil, og en gammel fejl holdes ude af vinduet.

## 3. P34 — et fejlet opslag uden billede kommer i køen igen

Der blev lavet et rigtigt indlæg uden billede og en rigtig række i `{prefix}sgap_queue` med
`status = failed` og `error = 'needs a photo: no image found'`. Derefter blev selvtjekket kørt tre gange.

| Kontrol | Målt |
| --- | --- |
| Første kørsel, intet billede | rækken står stadig som `failed`, og selvtjekket siger `3 posts failed – see the Queue page for the reason.` — ingen «queued again» |
| Efter et fremhævet 1200×800-billede | `get_the_post_thumbnail_url()` giver `…/uploads/2026/12/p34-e2e-1024x683.png` |
| Anden kørsel | rækken er **`queued`**, `image_url` er sat til samme billede, `error` er ryddet |
| Selvtjekket | `1 posts that failed for want of a photo now have one and are queued again.` |
| `sgap_photo_revived` | indeholder rækkens id, så den kun genoptages én gang |
| Tredje kørsel | ingen ny «queued again», og der står **1** række med samme fingerprint |

Tre ting er dermed bevist, som smoke-testen ikke kunne vise: at genoptagelsen sker på rigtige rækker og
rigtige medier, at billedet skrives på rækken **før** den sættes i kø (så de direkte udgivere læser det), og at
en gentaget kørsel hverken laver dubletter eller genoptager den samme række to gange.

## 4. Grænsen for målingen

- **Intet opslag blev sendt til Instagram eller Pinterest.** Der er ingen kanal-tokens i sandkassen, og posten
  handler om *genoptagelsen*: rækken bliver `queued`, og hvad der sker ved udgivelse er P11's og P35's poster.
- **Sitet er et engangssite**, ikke steamgears.eu eller brygguiden.dk. Det er samme målestandard som P24/P25
  brugte 29/11: en rigtig WordPress med den udgivne kode, ikke en påstand om det levende site.
- **Mail er slået fra i testen** (`pre_wp_mail` → false), fordi sandkassen ikke har `sendmail`. Det ændrer ikke
  det der måles; `SGAP_Alerts::after_health()` skriver stadig sin beslutning.

## 5. Fælder der kostede en runde

1. **`imagejpeg()` findes ikke i den statiske PHP.** `.tools/php` har GD, men **uden JPEG-støtte**
   (`gd_info()`: `JPEG Support` tom, `PNG Support` 1). Et PNG på 1200×800 virker lige så godt for
   `photo_for_post()`, og WordPress laver selv `-1024x683`-størrelsen.
2. **`wp_mail()` forsøger at kalde `/usr/sbin/sendmail`.** Uden maileren dør kørslen midt i selvtjekket med
   `sh: 1: /usr/sbin/sendmail: not found` — og fordi fejlen kommer fra et `sh`-kald, ser den ud som en
   PHP-fejl uden stack trace. `add_filter('pre_wp_mail', '__return_false')` før `health()` løser det.
3. **Fejlloggen skal være på plads før processen starter.** `log_path()` læser `ini_get('error_log')`, så
   logfilen skrives før `php -d error_log=…` startes; en fil der oprettes bagefter, bliver ikke læst.
4. **Rækken skal have et fingerprint.** Uden det kan `revive_photo_failures()` ikke afvise en dublet, og
   tredje kørsel-checket ville ikke måle noget.

## 6. Hvad det flytter

P34 går **0,08 → 0,10 d** og P36 **0,08 → 0,10 d** (begge havde 0,02 d «installeret og set» tilbage), så
plugin'et går **46,57 → 46,61 af 46,95 d** — **99,2 % → 99,3 %**. Resten af plugin'ets åbne poster kræver
ejerens kanal-tokens eller et levende site (P11, P9.8, P31, P32, P33, P35, P37), og Brygguidens
billedpost kræver både en billednøgle og skriveadgang til brygguiden.dk (MCP-tokenet i `.mcp.json` svarer
**401**, målt 5/12).

**Bevis:** kørslerne 5/12 2026 af `python3 tools/wp_health_e2e.py`, **12/12 PASS** to gange i træk på WordPress
7.1.5, PHP 8.3.14 og plugin 7.110.0 fra `steamgears-autopilot-v7.110.0.zip`.
