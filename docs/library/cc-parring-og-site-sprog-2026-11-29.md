# Command Center-parring og sitets sprog målt på en rigtig WordPress (P24 + P25)

**Kort:** De to sidste ikke-ejer-blokerede restposter i plugin'et — P24 (forbind Command Center med
linkkode) og P25 (AI-teksterne følger sitet) — stod begge på 0,05 d «live-verifikation» og var aldrig
målt uden for smoke-suiten. Nu er de målt på **WordPress 7.1.5 med SQLite**, PHP 8.3.14, plugin 7.102.1 (P25) og 7.102.2
(P24 målt igen), på et site der **hverken er steamgears.eu eller har en butik**: «Brygguiden», domæne `127.0.0.1`, locale
`da_DK`. Resultat: **P25 18/18 PASS** og **P24 6/6 PASS**. Målt 29/11 2026 kl. 03:10–03:13 UTC, og P24's
sæt gentaget kl. 03:20 efter udgivelsen af 7.102.2 (se §3). Siden 5/12 2026 kan P24's sæt køres igen med ét
kald — `python3 tools/wp_pair_e2e.py` (§5) — uden at miljøet bygges i hånden.

## 1. Miljøet (opskrift, 4 kommandoer)

Hele opskriften ligger nu som script — `python3 tools/wp_pair_e2e.py`, se §5. Den manuelle vej den erstattede
står her, fordi det er den fælderne nedenfor blev målt med:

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

## 3. P24 — forbind Command Center med linkkode (6/6 PASS)

Første måling 03:12 (plugin 7.102.1) fandt **5/6**: gentaget parring svarede 404 i stedet for 409. Fejlen blev
rettet og udgivet som **7.102.2**, og hele sættet blev målt igen 03:20 mod samme installation med 7.102.2
installeret fra den nye zip. Kaldene går over HTTP mod
`http://127.0.0.1:8088/?rest_route=/sgap/v1/pair` — pluginets rigtige REST-rute, ingen genlæsning af koden.

| Kontrol | Målt 7.102.2 |
| --- | --- |
| `SGAP_CC_Pair::make()` for administrator | kode `87WN-RXB2-6TKA`, 900 s levetid |
| **1.** `POST /pair` med koden | **200** — `site`, `rest`, `plugin_version: 7.102.2`, applikationsadgangskode på 24 tegn |
| **2.** samme kode sendt igen | **409** `{"code":"sgap_pair","message":"The link code has already been used. Make a new one.","data":{"status":409}}` |
| **3.** kode der aldrig er udstedt (`ZZZZ-ZZZZ-ZZZZ`) | **404** `No link code is waiting. Make a new one on the plugin dashboard.` |
| **4.** applikationsadgangskoden fra 1. i brug | **200** på `/sgap/v1/snapshot` med Basic auth |
| **5.** fem forkerte koder | 403, 403, 403, 403 og **429** `Too many wrong codes: the link code is gone.` |
| **6.** den rigtige kode bagefter | **404** — koden blev brændt af de fem fejl |

### Fejlen og rettelsen (7.102.2)

`pair()` læste den ventende kode først og svarede 404 hvis den ikke fandtes. Ved en gentagen parring er koden
allerede slettet, så 404-grenen ramte **før** sammenligningen med den huskede brugte kode
(`sgap_cc_pair_used`) — 409-grenen kunne derfor kun nås i det tilfælde smoke-testen dækkede, hvor en
forkert-kode-anmodning skriver den allerede indløste kode tilbage.

7.102.2 sammenligner nu den **indsendte** kodes hash med den huskede brugte kode **før** 404-grenen:

- indløst kode ⇒ **409** med den tilsigtede besked, og en tilbageskrevet række ryddes som før;
- aldrig udstedt kode ⇒ **404** som hidtil (ingen hash matcher);
- forkerte forsøg tælles uændret: 403 pr. forsøg, **429** ved det femte, og koden brændes.

To nye smoke-checks dækker netop forskellen (replay ⇒ 409 med beskeden og ingen ny adgangskode; ukendt kode
⇒ 404), og hele suiten er **1 746 PASS / 0 FAIL**.

## 4. Hvad det flytter

P24 og P25 stod begge på `0,25 af 0,30 d` med resten «live-verifikation». Den er nu udført på en rigtig
WordPress med et site der ikke er steamgears.eu, og P24 er målt **6/6** efter fejlretningen i 7.102.2, så
begge går til **0,30 af 0,30 d** — plugin'et fra 45,75 til **45,85 af 46 d** (99,5 % → **99,7 %**). Det der stadig ikke er målt i projektet er ejer-blokeret:
P9.8 (CC's `.env`), P11 (kanal-tokens) og den ægte CC-forbindelse.

**Bevis:** de 24 kontroller i §2 og §3, kørt 29/11 2026 kl. 03:10–03:13 UTC mod WordPress 7.1.5 + SQLite,
plugin 7.102.1. Opskriften står i §1, gentagelsen i §5, og de målte svar ordret i §2 og §3. Engangssitet
ligger uden for repoet i `/tmp/sgap-pair-e2e` og kan slettes når som helst; scriptet bygger det igen.

## 5. Kør igen — `tools/wp_pair_e2e.py`

Sættet blev bygget i hånden 29/11 og kunne ikke gentages uden de fire trin og de fire fælder i §1. Nu ligger
hele opskriften i repoet:

```bash
python3 tools/wp_pair_e2e.py                  # første kørsel henter og installerer (~50 s)
python3 tools/wp_pair_e2e.py                  # næste kørsel genbruger miljøet (~5 s)
python3 tools/wp_pair_e2e.py --fresh          # tving en ny installation
python3 tools/wp_pair_e2e.py --json /tmp/pair.json
```

Scriptet gør det samme som §1 og §3: henter WordPress og SQLite-drop-in'en til `/tmp/sgap-pair-e2e`, skriver
`wp-config.php` med `WP_ENVIRONMENT_TYPE = 'local'`, installerer «Brygguiden» med `wp_install()` (med
`WP_INSTALLING` sat, som fælde 2 kræver), **bygger release-pakken med `python3 tools/release.py --build-zip`**
og lægger den ind — så det er den udgivne kode og dens versionsnummer der måles, ikke en håndlavet kopi. En
`--zip <sti>` vinder over det (fx en asset fra GitHub-releasen), og en enlig zip i `plugins/` bruges stadig, så
scriptet også virker på en ældre gren. Derefter aktiveres plugin'et, `php -S` startes med
`plugins/tests/router.php`, og de seks checks køres over HTTP. Hver check skrives med den målte status og
kropsteksten, så beviset er svaret og ikke en genlæsning af koden. Exit-koden er **0** ved 6/6, **1** ved en
fejlende check og **2** når miljøet ikke kan bygges (php uden `pdo_sqlite`, ingen netværk, ingen zip).

**Målt 5/12 2026:** første kørsel byggede miljøet og gav **6/6 PASS** på WordPress 7.1.5, PHP 8.3.14 og plugin
7.102.2 fra den daværende zip; anden kørsel genbrugte miljøet og gav **6/6 PASS på 4,4 s** med de samme seks
svar som §3 (200 · 409 · 404 · 200 · 403×4+429 · 404). Efter at hovedgrenen flyttede pakken til GitHub-releasen
(ingen zip i `plugins/`, AGENTS §7.3) blev sættet kørt igen på den byggede pakke: **6/6 PASS på 7.110.0** —
samme seks svar, med `plugin_version: 7.110.0` i svaret fra 1.

Tre ting scriptet fandt, som den håndlavede kørsel ikke havde skrevet ned:

1. **`create_new_application_password()` giver 24 tegn uden gruppering.** Mellemrummene mellem grupperne af
   fire laves først til visning i admin, så en check på `xxxx xxxx …` ville fejle på det rigtige svar.
   Scriptet prøver `[A-Za-z0-9]{24}` og bruger derefter koden mod `/snapshot`.
2. **Hjælpefilerne skal bede om `dirname(__DIR__) . '/wp-load.php'`.** De lægges i en undermappe af docroot
   (`.sgap-e2e/`), så `__DIR__` peger et niveau for dybt, og `wp-load.php` bliver ikke fundet.
3. **Pakken ligger ikke i `plugins/` længere.** Siden releasekanalen (2/12) bygger `release.yml` pakken af den
   taggede kilde med `tools/release.py --build-zip` og lægger zip + `.sha256` på GitHub-releasen, og
   `plugin-ci` afviser en zip i `plugins/`. Scriptet bygger derfor selv pakken med samme kommando; ellers
   ville det lede efter en fil der med vilje ikke findes.
