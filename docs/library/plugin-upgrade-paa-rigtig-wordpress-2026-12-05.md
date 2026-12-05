# `Plugin_Upgrader::upgrade` målt på et rigtigt WordPress — og den fatale fejl den afdækkede

**Kort:** `docs/roadmap.md` §2c havde én post tilbage som **ikke målt**: læse-, download- og
checksum-vejen var bevist mod den levende release, men ikke **installationsklikket**. 5/12 2026 blev
det målt på et engangssite med **WordPress 7.1.5 + SQLite, PHP 8.3.14**: `SGAP_Updater::run()` opdaterede
den udgivne **7.104.1** til den udgivne **7.109.0** ad den rigtige kanal, **77 af 77 filer** stod
byte-identisk bagefter, og siden svarede 200. Målingen fandt samtidig en **ægte fejl**: en afvist
opdatering kastede `TypeError` i stedet for at vise beskeden. Den er rettet i **7.110.1**.
Kørslen er **18/18 PASS to gange i træk**.

## 1. Kørslen

```bash
python3 tools/wp_update_e2e.py                 # genbruger engangssitet
python3 tools/wp_update_e2e.py --fresh         # ny installation
python3 tools/wp_update_e2e.py --json /tmp/update.json
```

Scriptet genbruger miljøet fra [`wp_pair_e2e.py`](../../tools/wp_pair_e2e.py) og henter de to nyeste
**publicerede** releases fra GitHub. Begge pakker og begge `.sha256` blev hentet som assets og hashen
efterprøvet før brug:

| Release | Pakke | SHA-256 |
| --- | --- | --- |
| v7.104.1 | 516 190 B | `856a7639…cb837e1` (matcher) |
| v7.109.0 | 531 083 B | `303a2a62…d0dff1` (matcher) |

`includes/updater.php` er **byte-identisk** i 7.104.1, 7.109.0 og på hovedgrenen, så den kode der blev
målt er den der ligger i repoet — ikke en ældre udgave af opdateringsvejen.

## 2. Fase 1 — den rigtige kanal (ingen stub)

Sitet blev installeret som **7.104.1** fra den udgivne zip og aktiveret. Derefter kaldte scriptet
`SGAP_Updater::run()` som administrator — den funktion knappen «Opdater nu» bruger:

```text
release/latest kan læses og peger på 7.109.0 — 7.109.0
pakken er den udgivne asset-URL — https://github.com/humle93/steamgears-site/releases/download/v7.109.0/steamgears-autopilot-v7.109.0.zip
run() melder opdateringen med SHA-256-verifikation — Updated from 7.104.1 to 7.109.0 (SHA-256 verified).
versionsheaderen er nu 7.109.0 — 7.109.0
plugin’et er stadig aktivt efter opdateringen — aktiv før og efter
alle 77 filer i pakken står byte-identisk på disken — 77 filer · afvigelser: ingen
den nye fil i 7.109.0 er kommet med — includes/deploy-requests.php
sitet svarer 200 efter opdateringen — 200 · 69260 tegn
plugin’ets REST-rute svarer (401 = findes, 404 = væk) — 401 rest_forbidden
```

Det er præcis det posten manglede: `Plugin_Upgrader::upgrade` **installerer** en udgivet pakke på et
rigtigt WordPress, plugin'et bliver ved med at være aktivt, og filerne er pakken — ikke en blanding.
At `includes/deploy-requests.php` (kun i 7.109.0) ligger der bagefter, viser at det er den nye pakke
der blev lagt ind, ikke den gamle der blev rørt.

## 3. Fase 2 og 3 — afvisningsvejene, og fejlen de fandt

En nyere version end den installerede findes ikke udgivet endnu. Derfor erstattes **kun opslaget**
(`releases/latest`-svaret) af en lokal «release» med en pakke bygget af hovedgrenens kode
(7.110.1) og versionsnummeret hævet til 7.110.2; zip, `.sha256`, download og `Plugin_Upgrader` er
rigtige. Første kørsel på den vej gav:

```text
Fatal error: Uncaught TypeError: implode(): Argument #2 ($array) must be of type ?array, string given
in …/includes/updater.php:425
```

**Fejlen:** `WP_Upgrader_Skin::get_error_messages()` returnerer en **streng**, ikke et array, og
`Plugin_Upgrader::upgrade()` returnerer `false` — ikke et `WP_Error` — når downloadet afvises. `run()`
gjorde `implode(' ', $skin->get_error_messages())` og kastede dermed en fatal fejl **netop på den vej
der skal sige »intet er ændret«**. I wp-admin ville det være en hvid side i stedet for beskeden.

**Rettelsen (7.110.1):** ny `SGAP_Updater::failure_messages($result, $skin)` samler beskeden fra et
`WP_Error` eller fra skinnen (streng **eller** array) som en liste, og `run()` imploder den liste.
Tre nye smoke-checks dækker de tre former.

Efter rettelsen, målt i samme kørsel:

```text
run() afviser før download: pakken må ikke installeres uden checksum —
  No update: 7.110.2 checksum-filen svarede HTTP 404 — the package may not be installed without a checksum.
run() når Plugin_Upgrader, hvor checksummen afvises —
  Update failed: Steamgears Autopilot: checksum matcher ikke — udgivelsen siger 000…000,
  pakken er 9a17cc82…0ec72a. Installation afbrudt, intet er ændret.
efter afvisning (missing): versionen er stadig 7.110.1 — 7.110.1 · aktiv: ja
efter afvisning (tamper): versionen er stadig 7.110.1 — 7.110.1 · aktiv: ja
```

To ting er dermed bevist, som før kun var påstande: at en manglende checksum afvises **før** der
downloades, og at en forkert checksum afvises **inde i** `Plugin_Upgrader`, med en læsbar besked og
uden at versionen eller filerne røres.

## 4. Fælder der kostede en runde

1. **`WP_Upgrader_Skin::get_error_messages()` er en streng.** Det var fejlen ovenfor — og den ses kun
   når opgraderingen faktisk afvises, ikke i en grøn kørsel.
2. **`wp_safe_remote_get` afviser `127.0.0.1`.** `download_url()` svarede »A valid URL was not
   provided«, så checksum-sammenligningen blev aldrig nået. Løst i testen med
   `http_request_host_is_external` → true og den lokale port i `http_allowed_safe_ports`.
3. **`class-wp-ajax-upgrader-skin.php` kræver `class-wp-upgrader.php` først** — ellers
   »Class Automatic_Upgrader_Skin not found«.
4. **`?rest_route=/` gav forsiden**, ikke rutelisten, så et rute-tjek skal pege på en navngivet rute
   (`/sgap/v1/channel-health`) og acceptere **401** som bevis på at ruten findes.
5. **Smoke-stubben for `WP_Error` manglede `get_error_messages()`.** Uden den døde de nye checks i
   stedet for at måle noget — stubben er nu tro mod WordPress.

## 5. Hvad det flytter

Posten i §2c var **allerede krediteret** i P0's 4,65 d, så plugin'ets procent står uændret
**99,3 % (46,61 af 46,95 d)** — dette pas gør kreditten sand i stedet for at flytte tallet, samme
standard som P24/P25-passet 29/11. Til gengæld er der en ny version: **7.110.1** med rettelsen,
patch note og tre smoke-checks (**1 713 PASS / 0 FAIL**).

**Bevis:** kørslerne 5/12 2026 af `python3 tools/wp_update_e2e.py`, **18/18 PASS to gange i træk** på
WordPress 7.1.5, PHP 8.3.14, plugin 7.104.1 → 7.109.0 (kanal) og 7.110.1 → syntetisk 7.110.2
(afvisning).
