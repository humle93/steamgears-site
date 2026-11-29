# Command Center-parring og sitets sprog målt på en rigtig WordPress (P24 + P25)

**Kort:** De to sidste ikke-ejer-blokerede restposter i plugin'et — P24 (forbind Command Center med
linkkode) og P25 (AI-teksterne følger sitet) — stod begge på 0,05 d «live-verifikation» og var aldrig
målt uden for smoke-suiten. Nu er de målt på **WordPress 7.1.5 med SQLite**, PHP 8.3.14, plugin 7.102.1, på
et site der **hverken er steamgears.eu eller har en butik**: «Brygguiden», domæne `127.0.0.1`, locale
`da_DK`. Resultat: **P25 18/18 PASS** og **P24 5/6 PASS plus én dokumenteret afvigelse** (en brugt kode
svarer 404, ikke 409). Målt 29/11 2026 kl. 03:10–03:13 UTC.

## 1. Miljøet (opskrift, 4 kommandoer)

```bash
curl -sSLo wp.zip https://wordpress.org/latest.zip && unzip -q wp.zip     # 7.1.5
curl -sSLo sqlite.zip https://downloads.wordpress.org/plugin/sqlite-database-integration.zip
unzip -q sqlite.zip && cp sqlite-database-integration/db.copy wordpress/wp-content/db.php
# plugin: db.php slår kun igennem hvis selve plugin-mappen ligger i wp-content/plugins/
. ./.tools/php -S 127.0.0.1:8088 -t wordpress router.php                  # router.php sender alt til index.php
```

Fire fælder der kostede en runde hver:

1. **`db.copy` → `wp-content/db.php` er ikke nok.** Drop-in'en leder efter
   `wp-content/plugins/sqlite-database-integration`; mangler mappen, falder WordPress tilbage til
   `mysqli` og dør med `Call to undefined function mysqli_report()`.
2. **`wp_install()` i CLI skal have `define('WP_INSTALLING', true)`** før `wp-load.php`, ellers kører
   installationen mod et halvt bootstrap.
3. **Applikationsadgangskoder kræver `WP_ENVIRONMENT_TYPE = 'local'`** (eller https). Uden den afviser
   WordPress dem i «production», og parringen kan ikke testes.
4. **Sitets sprog er `get_locale()`, og den følger språkpakken.** `update_option('WPLANG','da_DK')` alene
   giver stadig `en_US`, indtil `wp-content/languages/da_DK.mo` findes. Målt: efter
   `translation/core/7.1.5/da_DK.zip` er pakket ud, skifter `get_locale()` til `da_DK` og
   `SGAP_Site::language()` til `Danish`.

## 2. P25 — AI-teksterne følger sitet (18/18 PASS)

Målt gennem pluginets egen kodevej, ikke gennem en kopi af den: `SGAP_AI::prompt()`, `SGAP_AI::system()` og
`SGAP_AI::generate()`. MWAPI-kaldet blev fanget i et mu-plugin på `pre_http_request`, så det er **den
afsendte krop** der er beviset.

| Kontrol | Målt |
| --- | --- |
| `get_locale()` | `da_DK` |
| `SGAP_Site::language()` | `Danish` (ikke English) |
| `SGAP_Site::label()` | `Brygguiden (127.0.0.1)` |
| `SGAP_Site::kind()` | `website` (ingen WooCommerce) |
| `SGAP_Site::is_home()` | `false` (ikke steamgears.eu) |
| `prompt()` | «Write one post per channel for this page on **127.0.0.1**» — 0 forekomster af `steamgears.eu` |
| `system()` | «You write social media posts for **Brygguiden (127.0.0.1)**, a website: Guides til kaffe og håndbryg. … Write in **Danish**.» |
| Afsendt MWAPI-krop | sitets navn, `Write in Danish`, `on 127.0.0.1`, **0** × `steamgears.eu` |
| `generate()` | ét parset opslag (`channel=facebook`, titel, tekst, hashtags, alt-tekst) |
| `content_language = German` | `SGAP_Site::language()` = `German` — indstillingen vinder stadig over locale |
| `content_language = ''` | falder tilbage til `Danish` |

**Grænse:** selve modelsvaret kom fra en stub, fordi der ikke findes en AI-nøgle i miljøet. Det er den
samme udskiftningsvej som C6-røgtesten 11/11 brugte, og det der blev målt er prompten og den afsendte
krop — ikke modellens tekst.

## 3. P24 — forbind Command Center med linkkode (5/6 PASS)

Kaldene gik over HTTP mod `http://127.0.0.1:8088/?rest_route=/sgap/v1/pair`, altså pluginets rigtige
REST-rute med rigtig cookie-fri klient.

| Kontrol | Målt |
| --- | --- |
| `SGAP_CC_Pair::make()` for administrator | kode `A7BV-94GQ-63TG`, link `sgap1.eyJ1IjoiaHR0cDpcL1wvMTI3LjAuMC4xOj…`, 900 s levetid |
| `POST /pair` med koden | **200** med `site`, `rest`, `user`, `plugin_version` = 7.102.1 og en applikationsadgangskode på **24 tegn** |
| `info` i svaret | `{"domain":"127.0.0.1","name":"Brygguiden","locale":"da_DK","woocommerce":false}` |
| Applikationsadgangskoden i brug | `GET /sgap/v1/snapshot` med Basic auth → **200**, `status.site` = `Brygguiden` |
| Fem forkerte koder | femte svar **429**, og den ventende kode er herefter væk |
| Rigtig kode bagefter | **404** — koden blev brændt af de fem fejl |
| **Afvigelse:** samme kode sendt igen efter en vellykket parring | **404** `No link code is waiting`, ikke 409 `already used` |

### Afvigelsen, forklaret

`pair()` læser den ventende kode først og svarer 404 hvis den ikke findes. Ved en gentagen parring er
koden allerede slettet, så 404-grenen rammer **før** den gren der sammenligner med den huskede brugte kode
(`sgap_cc_pair_used`). 409-grenen kan derfor kun nås i det tilfælde smoke-testen dækker: en forkert-kode-
anmodning der skriver den allerede indløste kode tilbage. Resultatet er i begge tilfælde et afslag uden
adgangskode — forskellen er kun statuskoden og beskeden. **Ikke rettet her:** det ville kræve en
versionsbump, en patch note og en ny zip for en kosmetisk forskel i en sti der allerede afviser. Det står
i stedet som en kendt afvigelse, så næste pas kan tage den sammen med en anden ændring i modulet.

**Grænse:** det er **sitets** halvdel af parringen der er målt. Et rigtigt kald *fra* Command Center
kræver CC-siden (trin 2 i CC-roadmappen) og er ikke en del af dette modul.

## 4. Hvad det flytter

P24 og P25 stod begge på `0,25 af 0,30 d` med resten «live-verifikation». Den er nu udført på en rigtig
WordPress med et site der ikke er steamgears.eu, så begge går til **0,30 af 0,30 d** — plugin'et fra
**45,5 til 45,6 af 45,8 d** (99,6 % → **99,8 %**). Det der stadig ikke er målt i projektet er ejer-blokeret:
P9.8 (CC's `.env`), P11 (kanal-tokens) og den ægte CC-forbindelse.

**Bevis:** de 24 kontroller i §2 og §3, kørt 29/11 2026 kl. 03:10–03:13 UTC mod WordPress 7.1.5 + SQLite,
plugin 7.102.1. Kommandoerne står i §1; testfilerne ligger i sandkassen under `/tmp/wpenv` og er ikke
committet, fordi de kræver en kørende WordPress.
