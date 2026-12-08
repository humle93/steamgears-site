# Facebook og Pinterest direkte — 8/12 2026

P11 («Publer udfases») stod på 0,53 af 0,60 d efter Instagram-kørslen tidligere samme dag.
Facebook og Pinterest havde kun smoke-tests, og noten sagde «ejerens tokens og ét rigtigt
opslag pr. kanal». Den halvdel der kan måles uden ejerens konti er nu målt: plugin'ets egen
kø på en rigtig WordPress, med en Facebook- og en Pinterest-server som modpart.

## 1. Hvad kørslen gør

1. Bygger engangssitet med [`wp_e2e_env.py`](../../tools/wp_e2e_env.py) og lægger release-pakken ind.
2. Opretter to indlæg: et **uden billeder** (til Facebooks link-opslag) og et med et
   **1080×1080-billede i teksten** (til Pinterest, hvor `photo_for_post()` skal finde det).
3. Lægger to kø-rækker — `facebook` og `pinterest` — og kalder `SGAP_RSS::release()`, altså
   cron'ens funktion, ikke en genvej ind i kanalmodulerne.
4. Omdirigerer **kun værtsnavnet** for `graph.facebook.com` og `api.pinterest.com` gennem
   `pre_http_request` og sender plugin'ets egen URL, headers og krop videre til en lokal
   HTTP-server, som svarer som platformene og optager hvad den fik.
5. Kører en afvisningsfase: Facebook svarer 401/190, Pinterest svarer
   `401 Missing: ['pins:write']`.

## 2. Målt — 14/14 PASS tre gange

```text
PASS begge kø-rækker starter uden billede
PASS facebook-rækken er published med sidens post-id — published · 123456789_1
PASS facebook-rækken har intet billede — link-opslaget blev brugt — image_url ""
PASS pinterest-rækken fik sidens eget billede og er published med pin-id — published · pin-1
PASS publish-loggen har 200 og platformens id for begge kanaler
     [{"outcome":"published","status":200,"message":"Facebook post 123456789_1"}]
     [{"outcome":"published","status":200,"message":"Pinterest pin pin-1"}]
PASS facebook-opslaget er husket til insights, knyttet til kø-rækken
     {"123456789_1":{"queue":1,"synced_at":0,"at":"2026-12-08 16:29:44"}}
PASS rapporten melder begge kanaler som direkte
     [{"id":1,…,"direct":"facebook"},{"id":2,…,"job_id":"pin-1","direct":"pinterest"}]
PASS Facebook fik et link-opslag med besked og tracking-link
     /v21.0/123456789/feed · link http://127.0.0.1:…/go/1/
PASS Pinterest fik en pin med billede, board, link og alt-tekst
     /v5/pins · board 987654321 · billede e2e-pin-publish-….jpg · link http://127.0.0.1:…/go/2/
PASS en afvist Facebook-token sender rækken retur i køen med beskeden
     queued · forsøg 1 · Facebook refused the access token (HTTP 401) …
PASS en pins:write-afvisning navngiver de manglende scopes
     queued · forsøg 1 · Pinterest refused the pin: Missing: ['pins:write'] …
PASS intet blev sendt, og loggen har begge fejl med platformens status — requeued · 401
PASS de to afvisninger ramte hver sit endpoint, og intet blev oprettet — 2 kald · sendt 0
== 14/14 PASS — WordPress 7.2 · plugin 7.110.1 · PHP 8.3.14
```

Værd at bemærke: Facebook-rækken havde **intet** billede og gik derfor til `/feed`, ikke
`/photos` — begge grene i `SGAP_Facebook::publish()` er dermed prøvet, og linket i opslaget
er `/go/<kø-id>/`, så klik kan tælles. Pinterest-rækken fik sit billede fra indlægget, og
pinden bar board-id, `media_source` som `image_url`, `link` og `alt_text` = titlen.

## 3. Hvad der stadig ikke er bevist

- **Ejerens egne sider og boards** er ikke brugt. Der er ingen tokens i sandkassen, og et
  opslag på den levende side/konto kan ikke køres herfra. Det indgår ikke i de 0,60 d —
  samme afgrænsning som P37's live-spotcheck og Instagram-kørslen.
- **Publer er ikke opsagt.** Det er en ejerhandling, og den skal først ske når de tre kanaler
  har postet rigtigt fra den levende konto.
- **Insights-læsningen** (fan_count, pin-impressions) er ikke målt her; kørslen stopper ved
  publiceringen og det mapping-option Facebook bruger senere.

## 4. Sådan køres den

```bash
python3 tools/wp_channels_e2e.py                # genbruger engangssitet (~20 s)
python3 tools/wp_channels_e2e.py --fresh        # ny installation
python3 tools/wp_channels_e2e.py --json /tmp/channels.json
```

Exit 0 = 14/14 PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges (php uden
pdo_sqlite, Pillow i `tools/_deps` eller netværk).

## 5. Regnestykket

| Post | Før | Efter | Hvorfor |
| --- | --- | --- | --- |
| P11 — Publer udfases | 0,53 | **0,60 d** | Facebook- og Pinterest-kanalen målt ende-til-ende, inkl. begge afvisningsveje |

Plugin: **46,73 → 46,80 af 46,95 d**, altså **99,5 % → 99,7 %** (+0,2). Tilbage i plugin'et er
0,15 d: P9.8 0,05 (et rigtigt kald fra Command Center, kræver CC's `.env`), P31 0,05 (stop ved
første kreditafvisning mod den levende AI-udbyder) og P33 0,05 (en rigtig anmodning gennem CC).
Alle tre kræver ejerens credential eller den kørende Command Center-installation.
