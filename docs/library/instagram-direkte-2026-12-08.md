# Instagram direkte på et rigtigt WordPress — 8/12 2026

De tre poster P11 (Publer udfases), P32 (billede fra sidens egne billeder) og P35 (Instagram får et
billede i rette format) stod alle med samme åbne hale: «IKKE målt: installeret på et site og et
rigtigt opslag». Koden var bygget og dækket af smoke-tests, men ingen kørsel havde set plugin'et
vælge et billede, sende det og skrive svaret tilbage i køen på en installeret WordPress.

Det kan måles uden ejerens konto. Det er hvad `tools/wp_direct_e2e.py` gør, og hvad dette dokument
gemmer: hvad der blev målt, de tre fælder kørslen fandt, og hvad der stadig ikke er bevist.

## 1. Hvad kørslen gør

1. Bygger engangssitet med [`wp_e2e_env.py`](../../tools/wp_e2e_env.py) (WordPress + SQLite) og
   lægger release-pakken ind — den udgivne kode, ikke kildemappen.
2. Opretter et indlæg med **to rigtige billeder** i mediebiblioteket: et lille fremhævet (160×102) og
   et kvadratisk (1080×1080) i teksten.
3. Lægger en kø-række på `instagram` **uden** `image_url` og kalder `SGAP_RSS::release()` — den
   funktion cron'en bruger, ikke en genvej ind i `SGAP_Instagram`.
4. Lytter som Graph: en lokal HTTPS-server med selvsigneret certifikat svarer på
   `/<konto>/media`, `/<container>?fields=status_code` og `/<konto>/media_publish`, og henter selv
   billedet fra `image_url`, som Instagram gør.
5. Kører tre faser: den gode vej, et afvist token (401/190) og en container der ender i `ERROR`.

## 2. Målt — 21/21 PASS to gange

```text
PASS P35 vælger det kvadratiske billede frem for det lille fremhævede
     http://127.0.0.1:…/e2e-square-publish-….jpg
PASS rækken er published med medie-id’et fra media_publish — published · 1784-media-publish
PASS publish-loggen har 200 og medie-id’et
     [{"outcome":"published","status":200,"message":"Instagram media 1784-media-publish"}]
PASS rapporten melder udleveringen som direkte på instagram
PASS Graph fik en container med kø-rækkens billede og tekst — 1 container · caption 86 tegn
PASS Graph hentede billedet som en offentligt læsbar JPEG — 200 · image/jpeg · 19125 B
PASS status blev spurgt om containeren, og media_publish sendte dens id
     /container-publish?fields=status_code · creation_id container-publish
PASS en afvist token sender rækken retur i køen med beskeden og ét forsøg brugt
     queued · forsøg 1 · Instagram refused the access token (HTTP 401) …
PASS intet blev sendt, og loggen kalder det en ny kø-dag — requeued · 401
PASS en container i ERROR gør rækken failed med det samme
     failed · Instagram could not process the image (container status ERROR). The result may be unknown …
PASS en afvist token stopper før media_publish — 1 kald · media_publish 0
PASS en container i ERROR får intet media_publish — 1 status-kald · media_publish 0
== 21/21 PASS — WordPress 7.2 · plugin 7.110.1 · PHP 8.3.14
```

Det der især er værd at bemærke: **det lille fremhævede billede blev aldrig sendt**. Kø-rækken fik
sit billede fra indlæggets tekst, fordi `photo_for_post()` for Instagram springer billeder under
320 px over — og Graph-kaldet bar præcis den valgte adresse. Det er P32 og P35 målt i samme kørsel,
ikke i en enhedstest.

## 3. Tre fælder

- **Graph-værten er et valg, ikke en indstilling man kan pege hvor som helst hen.**
  `SGAP_Instagram::host()` returnerer kun `graph.instagram.com` eller `graph.facebook.com`, uanset
  hvad der står i optionen. Det er med vilje (de to login-typer udsteder tokens til hver sin vært),
  men det betyder at en test ikke kan sætte værten til `127.0.0.1`. Testen omdirigerer derfor **kun
  værtsnavnet** gennem `pre_http_request` og sender plugin'ets egen URL, headers og krop videre til
  den lokale HTTPS-server med `wp_remote_request`. Alt andet — URL-opbygning, formularen, svarets
  JSON, fejlkoderne — er plugin'ets egen vej. En testbackdoor i produktionskoden var den anden
  mulighed og blev valgt fra.
- **Publish-loggen hedder `wp_sgap_publish_log`**, ikke `wp_sgap_audit`. Den første kørsel skrev
  derfor `[]` som bevis, selv om rækken var `published`. Tabellen hentes nu fra
  `SGAP_Audit::table()`, ikke fra en gættet streng.
- **Et afvist token brænder ikke rækken.** 401/190 er en kendt fejl: `SGAP_Direct::finish()` sender
  rækken retur i køen med ét forsøg brugt og beskeden om at tokenet skal fornyes. En container i
  `ERROR` er derimod en ukendt udgang, så rækken bliver `failed` med »The result may be unknown;
  check the social account before retrying«. Det er to forskellige veje gennem samme funktion, og
  begge er nu målt.

## 4. Hvad kørslen ikke beviser

- **Ejerens Instagram-konto er ikke brugt.** Der er intet token, og et rigtigt opslag på den
  levende konto kan ikke køres herfra. Det indgår ikke i de 0,05 og 0,02 d for P32 og P35 — samme
  afgrænsning som P37's live-spotcheck.
- **Facebook og Pinterest** er ikke målt: begge kræver ejerens tokens, og P11 står derfor på 0,53 af
  0,60 d.
- **JPEG-kopien af WebP/PNG (P30) er ikke målt her.** Den statiske PHP i sandkassen har GD **uden**
  `imagejpeg`, så `SGAP_IGImage::jpeg()` kan ikke skrive en kopi. Kørslen bruger derfor JPEG hele
  vejen igennem; konverteringen er fortsat kun dækket af smoke-testen.

## 5. Sådan køres den

```bash
python3 tools/wp_direct_e2e.py                 # genbruger engangssitet (~20 s)
python3 tools/wp_direct_e2e.py --fresh         # ny installation
python3 tools/wp_direct_e2e.py --json /tmp/direct.json
```

Exit 0 = 21/21 PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges (php uden pdo_sqlite,
Pillow i `tools/_deps`, openssl eller netværk).

## 6. Regnestykket

| Post | Før | Efter | Hvorfor |
| --- | --- | --- | --- |
| P32 — billede fra sidens egne billeder | 0,15 | **0,20 d** | kø-rækken fik billedet fra indlægget og det gik med i Graph-kaldet |
| P35 — Instagram får et billede i rette format | 0,08 | **0,10 d** | det lille fremhævede blev sprunget over, det kvadratiske valgt |
| P11 — Publer udfases | 0,50 | **0,53 d** | Instagram-kanalen målt ende-til-ende; Facebook og Pinterest mangler ejerens tokens |

Plugin: **46,63 → 46,73 af 46,95 d**, altså **99,3 % → 99,5 %** (+0,2). Tilbage i plugin'et er
0,20 d: P9.8 0,05 (et rigtigt kald fra Command Center), P11 0,05 (Facebook/Pinterest), P31 0,05 og
P33 0,05 — alle kræver ejerens adgang eller en kanal-token.
