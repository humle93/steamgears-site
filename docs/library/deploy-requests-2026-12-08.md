# Deploy-requests — 8/12 2026

P33 («søgeord fra pluginnet til Command Center») stod på 0,15 af 0,20 d. Noten sagde
«IKKE målt: installeret på et site og en rigtig anmodning gennem CC». Den halvdel der kan
måles uden den kørende Command Center-installation er nu målt på et rigtigt site:
[`tools/wp_deploy_requests_e2e.py`](../../tools/wp_deploy_requests_e2e.py) — 22/22 PASS.

## 1. Hvilken vej koden faktisk tager

Broen er **envejs** (Command Center → site). Plugin'et kalder aldrig ud; det er CC der
kommer til sitet, med en applikationsadgangskode, præcis som parringen udsteder:

| Trin | Kode | Hvad der sker |
| --- | --- | --- |
| Formular | `add_action('admin_post_sgap_deploy_request_add', …)` → `add_from_admin()` → `add()` | Søgeord, sprog og indtjeningsform gemmes i optionen `sgap_deploy_requests` med `status: pending` og id `r_<12 hex>` |
| CC's poll | `GET /wp-json/sgap/v1/deploy-requests` → `rest_list()` → `for_cc()` | Kun åbne anmodninger, kun kontraktens seks felter |
| CC's svar | `POST /wp-json/sgap/v1/deploy-requests/{id}` → `rest_report()` → `report()` | `{status, message, deployment_id}` gemmes; `{"ok": true}` retur |
| Værn | `permission_callback` = `SGAP_REST::can_manage()` → `current_user_can('manage_options')` | 401 uden credential, 403 for en abonnent |

Derfor er det i denne post **CC's kald til sitet** der måles — endpoint, `Authorization:
Basic` med app-adgangskoden, kroppen CC sender, svaret sitet giver — og ikke et udgående
kald fra plugin'et, for der er ingen.

## 2. Målt — 22/22 PASS

Formularen, gennem den rigtige admin-post (admin + nonce), med et søgeord skrevet med flere
mellemrum:

```text
PASS formularen gemte søgeordet som en anmodning med sprog og indtjeningsform
     {"id":"r_c0a9d4adc5b1","keyword":"kaffekværn guide","language":"en","monetization":"affiliate",
      "created_at":"2026-12-08T16:47:10Z","status":"pending","message":"","deployment_id":null,…}
PASS formularen rensede mellemrummene i søgeordet som add() gør
     skrevet «kaffekværn    guide» · gemt «kaffekværn guide»
PASS brugeren blev sendt tilbage til dashboardet med beskeden om hvad der sker nu
     Søgeordet venter på Command Center (tjekkes hvert 5. minut).
PASS dashboardet viser søgeordet og at det venter på Command Center
PASS samme søgeord igen afvises med beskeden, og der gemmes ingen dublet
     Søgeordet venter allerede på Command Center. · 1 anmodning
PASS grænsen på fem åbne søgeord håndhæves med den besked ejeren kan handle på
     Der venter allerede 5 søgeord. Vent til Command Center har taget dem. · 5 åbne
PASS et ukendt sprog afvises frem for at blive gættet — Ukendt sprog.
PASS de fem anmodninger har hver sit id og står klar til Command Center
```

CC's faktiske REST-kald, over HTTP med app-adgangskoden:

```text
PASS CC's poll på /wp-json/sgap/v1/deploy-requests svarer 200 med de fem åbne søgeord
     200 · 5 anmodninger · første «kaffekværn guide»
PASS svaret har præcis kontraktens seks felter — ingen interne felter lækket
     {"id": "r_c0a9d4adc5b1", "keyword": "kaffekværn guide", "language": "en",
      "monetization": "affiliate", "created_at": "2026-12-08T16:47:10Z", "status": "pending"}
PASS uden credential svarer ruten 401 og lækker ingen søgeord
PASS en abonnents app-adgangskode giver 403 — ruten kræver manage_options
PASS CC's status-POST på /deploy-requests/<id> svarer {'ok': true} — 200 · {"ok":true}
PASS dashboardet viser «Kladder klar til godkendelse» og CC's besked på søgeordet
PASS den rapporterede status, besked og deployment-id står i optionen
     {"status": "drafts", "deployment_id": 42, "updated_at": "2026-12-08T16:47:11Z"}
     besked 300 tegn, HTML strippet
PASS en anmodning med status drafts bliver stadig tilbudt CC
PASS en afsluttet anmodning (live) forsvinder fra listen CC ser — 4 tilbage, den er væk
PASS en ukendt id svarer 404 med beskeden, ikke 200 — "Unknown request."
PASS en ukendt status svarer 400 med beskeden — "Unknown status."
PASS en skrivning uden credential afvises med 401
PASS WordPress registrerede at app-adgangskoden blev brugt — credential-vejen er ægte
     [{"name": "Command Center (e2e)", "last_used": 1796748430, "last_ip": "127.0.0.1"}]
PASS dashboardet viser «Udgivet», og en senere status uden besked rydder den gamle
== 22/22 PASS — WordPress 7.2 · plugin 7.110.1 · PHP 8.3.14
```

Kørslen bruger permalinks, så URL'en er præcis den CC kalder (`/wp-json/...`), og
`last_used`/`last_ip` på app-adgangskoden beviser at det var credentialen — ikke en cookie —
der lukkede ruten op.

## 3. To fund undervejs

- **En senere status uden besked rydder den gamle.** `report()` skriver altid `message` fra
  parametren, også når den er tom. Efter `{"status":"drafts","message":"Plan klar…"}` står
  beskeden på dashboardet; efter `{"status":"live"}` uden `message` er den væk og linjen
  skifter til «Udgivet». Det er fornuftigt nok (CC's sidste ord gælder), men det betyder at
  CC skal sende beskeden med, hvis den skal blive stående — og det er værd at huske, hvis
  ejeren en dag savner en besked på et udgivet søgeord.
- **`drafts` er ikke en afsluttet status.** Kun `rejected`, `failed` og `live` fjerner
  anmodningen fra listen CC ser (`SGAP_Deploy_Requests::FINAL`), så et søgeord der er på
  vej (`deploying`, `drafts`) bliver ved med at blive tilbudt, indtil det slutter.

## 4. Hvad der stadig ikke er bevist

- **Ét rigtigt poll fra den kørende Command Center-installation.** Kørslen beviser sitets
  halvdel: formularen, optionen, begge ruter, auth, fejlveje og den tilstand ejeren ser. Den
  beviser ikke at CC's `plugin_requests.py` kalder dem med de rigtige felter i praksis. Det
  kræver CC kørende med et parret site — uden for denne sandkasse.
- Derfor er P33 0,19 af 0,20 d: 0,04 af de 0,05 d rest er målt her, 0,01 d er det ene poll
  gennem CC.

## 5. Sådan køres den

```bash
python3 tools/wp_deploy_requests_e2e.py            # genbruger engangssitet
python3 tools/wp_deploy_requests_e2e.py --fresh    # ny installation, --json <fil> gemmer målingen
```

Exit 0 = 22/22 PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.

## 6. Regnestykket

| Post | Før | Efter | Hvorfor |
| --- | --- | --- | --- |
| P33 — søgeord fra pluginnet til Command Center | 0,15 | **0,19 d** | Formular → option → begge REST-ruter → auth og fejlveje målt på et rigtigt site; kun ét poll gennem den kørende CC mangler |

Plugin: **46,85 → 46,89 af 46,95 d**, altså **99,8 % → 99,9 %** (+0,1). Tilbage i plugin'et er
0,06 d: P9.8 0,05 (et rigtigt kald fra Command Center, kræver CC's `.env`) og P33's sidste
0,01 (et rigtigt poll gennem den kørende CC).
