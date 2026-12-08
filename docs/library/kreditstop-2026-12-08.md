# Kreditstop — 8/12 2026

P31 («stop ved første kreditafvisning») stod på 0,10 af 0,15 d. Koden var bygget 28/11
(7.102.3), og noten havde en iagttagelse fra den levende kørsel: «4 kald, 623 tokens til
rådighed». Det var netop adfærden **før** rettelsen — hver side blev forsøgt og afvist på
samme måde. Det, der manglede, var en kørsel der viser at stopperen holder, og at den ikke
taber indlæg. Den findes nu: [`tools/wp_credit_stop_e2e.py`](../../tools/wp_credit_stop_e2e.py).

## 1. Hvordan afvisningen blev fremprovokeret

`SGAP_AI::base_url()` returnerer `SGAP_MWAPI::OPENAI_URL` — en konstant, ikke en option. Der
er derfor **ingen** indstilling, filter eller provider at pege på. Det eneste sted uden at
ændre produktionskoden er WordPress' eget HTTP-lag: `pre_http_request` fanger kaldet til
`api.mwapi.dev` og sender **plugin'ets egen URL, `Authorization`-header og JSON-krop** videre
til en lokal server, som svarer som udbyderen. 402-svaret går retur gennem samme lag.

Det er den samme afgrænsning som Facebook/Pinterest-kørslen: kun værtsnavnet er omdirigeret,
og det eneste der ikke er rigtigt, er svaret bag det. To ting holdes ude af målingen med
vilje: AI-editoren slås fra via `sgap_editor_models` (den ville kalde samme endepunkt én gang
mere pr. side og sløre kald-antallet), og kvalitetsgaten står på `off`.

Tre faser på samme site, hver sin indgang:

1. **refusal** — fire publicerede sider venter. Udbyderen svarer 402 med «You requested 3600
   tokens, but can only afford 623». Indgang: `do_action(SGAP_Install::GENERATE_CRON)`.
2. **recovered** — udbyderen svarer nu med gyldige opslag til alle tre kanaler. Samme indgang.
3. **dashboard** — «Generate now» (`wp_ajax_sgap_gen_one`) rammer den anden afvisningsform
   («requires more credits», uden tal), så begge grene af `out_of_credit()` er prøvet.

## 2. Målt — 18/18 PASS, to gange (anden gang med `--fresh`)

```text
PASS fire publicerede sider står klar uden nedkøling — 4 sider · nedkøling [0,0,0,0]
PASS kørslen stoppede ved den første afvisning: 1 side forsøgt, 0 kladder — sources 1 · drafts 0
PASS rapporten siger hvor mange sider der venter — ikke et gæt — credit_stop 3
PASS linjen er den ejeren kan handle på
     Kreditstop side 4: MWAPI: This request requires more credits, or fewer max_tokens. You requested 3600 tokens, but can only afford 623.
     Stopped: the MWAPI key has too little credit, so 3 more page(s) wait for the next run. Add credit to the MWAPI key (Settings → AI) or raise its limit.
PASS udbyderens egne ord står i fejllinjen, ikke en gættet tekst
PASS intet blev skrevet: 0 kladder, 0 kø-rækker, ingen af de fire sider har nedkøling
PASS den næste kørsel tog alle fire ventende sider — intet indlæg gik tabt — sources 4
PASS den skrev 12 kladder og rapporterede ingen stop — drafts 12 · rækker 12 · credit_stop null · fejl []
PASS alle fire sider fik deres nedkøling sat — først efter et rigtigt svar
PASS kladde-rækkerne bærer kanal, model og teksten fra modellens svar
     facebook 4 · instagram 4 · pinterest 4 · model e2e-mwapi-model · status pending
PASS dashboardets Generate now svarer stop med beskeden dashboard.js skal vise
     {"success":true,"data":{"sources":1,"drafts":0,"queued":0,"stop":true,"stop_text":"Stopped: the MWAPI key has too little credit, so {n} more page(s) wait …"}}
PASS dashboard-kaldet efterlod siden uden nedkøling og uden kladde — nedkøling 0 · kladder 12 → 12
PASS afvisningen kostede præcis ét kald — ikke fire — 1 kald til api.mwapi.dev
PASS kaldet er plugin'ets eget: /v1/chat/completions med nøgle, model, 3600 tokens og JSON-mode
     model e2e-mwapi-model · max_tokens 3600 · Authorization Bearer e2e-mwapi-key
PASS prompten er den rigtige side, ikke en tom streng — Title: Kreditstop side 4
PASS den næste kørsel kaldte udbyderen fire gange — én pr. ventende side
     Kreditstop side 4, side 3, side 2, side 1 — alle med 3600 tokens
PASS dashboard-kaldet gik gennem samme AI-sti og spurgte om dashboardets side — 1 kald
== 18/18 PASS — WordPress 7.2 · plugin 7.110.1 · PHP 8.3.14
```

Det centrale tal er **1 kald**: før 7.102.3 kostede samme situation fire kald, fordi hver side
blev forsøgt og afvist ens. Nu stopper kørslen ved den første, rapporten siger at tre sider
venter, og — vigtigst — **ingen af de fire sider får nedkøling**, fordi den kun sættes efter et
rigtigt svar. Næste kørsel tager derfor alle fire, hvilket fase 2 måler: 12 kladder, tre
kanaler pr. side, med modellens tekst og `pending` som status.

Dashboard-halvdelen er målt gennem den rigtige AJAX-handler (admin, nonce `sgap_generate`):
svaret er `success` med `stop: true` og `stop_text` indeholdende `{n}`, som `dashboard.js`
selv fylder ud med antallet af resterende sider. Siden efterlades ukørt — den kan tages igen.

## 3. Hvad der stadig ikke er bevist

- **Den levende udbyder.** Kørslen beviser plugin'ets håndtering af et 402-svar, ikke at
  MWAPI's saldo lige nu er lav. En ægte afvisning kræver at nøglens kredit løber op; det er
  ikke nødvendigt for at vide hvad plugin'et gør, og det er ikke målt her.
- **AI-editoren** var slået fra i målingen. Den kalder samme sti og arver samme stop, men
  dens egne kald er ikke talt med.
- **P31's sidste hundrededel var ikke kode** — den var et bevis. Med denne kørsel er posten
  lukket.

## 4. Sådan køres den

```bash
python3 tools/wp_credit_stop_e2e.py                 # genbruger engangssitet
python3 tools/wp_credit_stop_e2e.py --fresh         # ny installation
python3 tools/wp_credit_stop_e2e.py --json /tmp/credit_stop.json
```

Exit 0 = 18/18 PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.

## 5. Regnestykket

| Post | Før | Efter | Hvorfor |
| --- | --- | --- | --- |
| P31 — stop ved første kreditafvisning | 0,10 | **0,15 d** | Kørslen viser 1 kald i stedet for 4, rapporten med `credit_stop`, ingen nedkøling, og at næste kørsel tager alle fire sider — plus dashboardets stop-svar |

Plugin: **46,80 → 46,85 af 46,95 d**, altså **99,7 % → 99,8 %** (+0,1). Tilbage i plugin'et er
0,10 d: P9.8 0,05 (et rigtigt kald fra Command Center, kræver CC's `.env`) og P33 0,05 (en
rigtig anmodning gennem CC).
