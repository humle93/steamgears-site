# Nøgle-guides — sådan kører Autopiloten 100 % automatisk

**Dato:** 10/12 2026 · **Plugin:** Steamgears Autopilot 7.115.x · **Gælder:** steamgears.eu, brygguiden.dk,
photonsleep.com og warpstorm (grimdarkbuilds.com)

**Ejerens beslutning (9/12):** vi satser fuldt på automatik. Koden til at poste direkte på Facebook,
Instagram og Pinterest er bygget og målt (8/12, se
[`instagram-direkte-2026-12-08.md`](instagram-direkte-2026-12-08.md) og
[`facebook-og-pinterest-direkte-2026-12-08.md`](facebook-og-pinterest-direkte-2026-12-08.md)). Det der
mangler, er nøgler, og dem kan kun ejeren hente. Denne guide er rækkefølgen og klikkene.

Ingen nøgle står i denne fil, og ingen nøgle skal skrives i chatten, i repoet eller i en mail. De indsættes
kun i WP-admin.

## 1. Hvor nøglerne bor i pluginnet

Fra 7.119.2 har hvert kort under **Keys** en **Forbind**-knap. Den åbner opsætningen i en ny fane, så du kan vende tilbage til samme kort med nøglen. Facebook åbner Graph API Explorer, og MCP åbner fanen **MCP access** i pluginnet.

| Sted i WP-admin | Hvad der står der |
| --- | --- |
| **Autopilot → Settings → Keys** (`admin.php?page=sgap-settings#keys`) | Ét kort pr. tjeneste med feltet til nøglen, et link til hvor den hentes, og status: *Saved*, *Not set* eller *wp-config.php*. Selve nøglen vises aldrig igen efter gem |
| **Autopilot → Settings → Publishing** (`#publishing`) | Konto-id'erne (side-id, Instagram-id, board-id), `publish_mode` og de tre `*_direct`-kontakter |
| **Autopilot → Settings → AI** | Tekstudbyder (`ai_text_provider`), OpenRouter- og MWAPI-nøglen og billedmodellen (`mwapi_image_model`) |
| **Dashboard → Direct social connections** | Én linje pr. kanal: hvad der mangler, eller »Account details saved« |
| **Nøgletesten** på Keys-siden | Prøver AI- og publiceringsnøglerne og viser ✓ eller fejlen. Testen slettes når en nøgle skiftes, så et gammelt ✓ aldrig står tilbage |

Hver ændring af en nøgle logges med længde og et 8-tegns fingeraftryk, aldrig værdien
([`noegler-et-sted-2026-11-08.md`](noegler-et-sted-2026-11-08.md)).

**Fra 7.116.0 (P43)** har hvert kort på Keys-siden en sammenklappelig *Step-by-step guide* med de samme trin som
nedenfor, på engelsk. Teksten står i `SGAP_Keys::GUIDES` og kan også læses som data med
`SGAP_Keys::documentation()` (feltet `steps`).

## 2. Rækkefølgen — og hvorfor

| # | Nøgle | Låser op | Tid | Fornyer sig selv |
| --- | --- | --- | --- | --- |
| 1 | AI-tekst (OpenRouter, evt. MWAPI) | at der overhovedet skrives opslag | 5 min | ja |
| 2 | Billeder (MWAPI-billedmodel eller OpenAI i AI Engine) | Instagram, Pinterest og udvalgte billeder | 10 min | ja |
| 3 | Telegram-bot | at fejl bliver sagt højt | 5 min | ja |
| 4 | Facebook Page token | direkte opslag på siden | 20 min | ja, når det laves som i §6 |
| 5 | Instagram-token (Instagram Login) | direkte opslag på kontoen | 20 min | ja, fornyes ved hver kørsel |
| 6 | Pinterest-app + refresh token | direkte pins | 30 min + ventetid på *Standard access* | ja, med refresh-tokenet |
| 7 | MCP/Novamira refresh token som GitHub-secret | at agenten kan vedligeholde sitet uden dig | 5 min | ja, den daglige keep-alive |
| 8 | Bluesky, Mastodon (valgfrit) | to gratis kanaler mere | 5 min hver | udløber ikke |

**Regel for hele guiden:** vælg altid den token-type der fornyer sig selv. En nøgle der udløber efter 30 eller
60 dage er et stop i automatikken, der venter på at ske.

**Én app til alle sites.** Lav én Meta-app og én Pinterest-app. Hvert site får sit eget side-token, sin egen
Instagram-konto og sit eget board-id, men godkendelserne skal kun laves én gang.

## 3. AI-tekst

**Status (målt 16/11 og 8/12):** OpenRouter-nøglen svarer på steamgears.eu. MWAPI svarede »out of funds«.

1. Gå til **openrouter.ai → Settings → Keys → Create key**. Giv den navnet på sitet (fx `steamgears.eu`), så
   den kan spærres alene.
2. Kopiér nøglen (begynder med `sk-or-`).
3. WP-admin → **Autopilot → Settings → Keys → OpenRouter (free models)** → indsæt → *Save*.
4. **Settings → AI → Text provider** → vælg OpenRouter.
5. Vil du hellere have MWAPI (betalt, bedre modeller): fyld saldo på **api.mwapi.dev/keys**, indsæt nøglen
   på kortet *MWAPI*, og vælg en model i `mwapi_model`. OpenRouter-kortet kan blive stående som reserve.
6. Kør nøgletesten. Ved en kreditafvisning stopper kørslen ved første side og taber intet
   ([`kreditstop-2026-12-08.md`](kreditstop-2026-12-08.md)).

Gentag på brygguiden.dk med en egen nøgle.

## 4. Billeder

**Status (målt 2/12):** ingen af sitene har en billednøgle. AI Engine svarer »No API Key provided«, og
Brygguiden har 23 fejlede Pinterest-opslag med »needs a photo«. Pluginnet tager først sitets egne billeder
(fremhævet → Rank Math social → `wp-image-<id>` → første `<img>`), så nøglen bruges kun til indlæg uden
billede.

**Vej A — MWAPI (inde i Autopiloten):** når MWAPI-nøglen har saldo, åbn **Settings → AI → Image model**
(`mwapi_image_model`) og vælg en billedmodel fra listen. Står listen kun med tekstmodeller (som 2/12), så brug
vej B.

**Vej B — OpenAI i AI Engine:**

1. **platform.openai.com → API keys → Create new secret key**, projekt `steamgears` (et projekt pr. site gør
   forbruget synligt).
2. Sæt et månedsloft under **Settings → Limits**, fx 10 USD.
3. WP-admin → **AI Engine → Settings → AI Environments** → OpenAI → indsæt → *Save*.
4. Gentag på brygguiden.dk.

## 5. Telegram — automatikkens alarm

Uden den fejler en kanal uden at nogen opdager det.

1. Åbn Telegram, skriv til **@BotFather**: `/newbot`, et navn og et brugernavn der ender på `bot`.
2. Kopiér tokenet den svarer med.
3. Skriv en besked (fx »hej«) til din nye bot.
4. Åbn `https://api.telegram.org/bot<TOKEN>/getUpdates` i browseren og find `"chat":{"id":…}`. Tallet er dit
   chat-id.
5. **Keys → Telegram** → tokenet. **Settings → Publishing → `telegram_chat_id`** → tallet.
6. Samme bot kan bruges på alle sites. Det er chat-id'et der bestemmer hvor beskederne lander.

## 6. Facebook-siden

Mål: et **Page access token der ikke udløber**.

1. **developers.facebook.com/apps → Create app → Business**. Kald den `Autopilot`. Den bruges til alle sites.
2. Tilføj produktet **Facebook Login for Business** (giver adgang til side-rettighederne).
3. Åbn **Tools → Graph API Explorer**. Vælg appen, vælg *User token*, og kryds af:
   `pages_show_list`, `pages_read_engagement`, `pages_manage_posts`, `pages_manage_engagement`. Klik
   *Generate Access Token* og godkend siden.
4. Åbn **Tools → Access Token Debugger**, indsæt tokenet, og klik *Extend Access Token*. Nu har du et
   bruger-token der lever 60 dage.
5. Tilbage i Explorer med det forlængede token: kør `GET /me/accounts`. Svaret har én række pr. side med
   `access_token` og `id`. **Et side-token hentet fra et forlænget bruger-token udløber ikke.** Tjek det i
   debuggeren: *Expires: Never*.
6. **Keys → Facebook page** → side-tokenet. **Settings → Publishing → `facebook_page_id`** → `id`.
   `facebook_graph_version` står på `v21.0`.
7. Slå **`facebook_direct = yes`** til, når første opslag skal ud (§10).

Brygguidens side: samme app, samme trin 5, den anden række i `/me/accounts`.

**Hurtigvej med script (fra 19/12 2026):** `tools/meta_connect.py` automatiserer trin 3–6 for alle
sider på én gang — se [`meta-forbindelse-2026-12-19.md`](meta-forbindelse-2026-12-19.md):

```bash
python3 tools/meta_connect.py --configure --app-id <APP_ID>
python3 tools/meta_connect.py --authorize --listen
python3 tools/meta_connect.py --push-wp --page <side> --via-novamira --site <domæne> --apply
```

## 7. Instagram

Mål: et token fra **Instagram Login** (`graph.instagram.com`), fordi det fornyer sig selv. Et token fra
Facebook Login kan ikke fornyes og skal skiftes i hånden.

1. Kontoen skal være **professionel** (Instagram → Indstillinger → Kontotype → Business eller Creator).
2. I samme Meta-app: **Add product → Instagram → API setup with Instagram login**.
3. Tilføj kontoen under *Generate access tokens* og log ind med den. Scopes: `instagram_business_basic`,
   `instagram_business_content_publish` og `instagram_business_manage_insights`.
4. Kopiér tokenet og konto-id'et (begynder med `1784…`).
5. **Keys → Instagram** → tokenet. **Settings → Publishing**: `instagram_user_id` → id'et,
   `instagram_graph_host` → `graph.instagram.com`.
6. Tokenet lever 60 dage og fornyes ved hver kørsel, så længe pluginnet kører mindst én gang i perioden.
7. **Ikke verificeret herfra:** om Meta kræver app-gennemgang for at poste til din *egen* konto mens appen er
   i udviklingstilstand. Efter vores viden er det nok at kontoen har en rolle på appen. Første opslag viser
   det.

Instagram poster kun med billede (offentlig JPEG), og teksten får intet link, fordi Instagram ikke gør links
klikbare. Derfor skal §4 være på plads først.

## 8. Pinterest

**Status (målt 12/11):** tokenet fra *Pinterest for WooCommerce* kan ikke poste (401
`Missing: ['boards:read', 'boards:write']`), og WooCommerce er fjernet. Der skal bruges din egen app.

1. **developers.pinterest.com/apps → Connect app** (kræver en business-konto). Redirect URI:
   den adresse `tools/pinterest_connect.py --authorize` viser.
2. Kopiér **App ID** og **App secret**.
3. **Settings → Publishing → `pinterest_client_id`** → App ID. **Keys → Pinterest** → App secret i
   `pinterest_client_secret`.
4. Autorisér med scopes `boards:read`, `boards:write`, `pins:read`, `pins:write` — enten med
   `python3 tools/pinterest_connect.py --authorize` og `--finish '<callback-URL>'` (se
   [`pinterest-genforbindelse-2026-11-09.md`](pinterest-genforbindelse-2026-11-09.md)), eller ved at bede
   agenten køre det. Resultatet er et access token og et **refresh token**. Begge gemmes på Keys-kortet.
5. Find boardets id: `python3 tools/pinterest_connect.py --verify` lister boards. Gem tallet i
   **`pinterest_board_id`**. Hvert site sit eget board.
6. Sæt `pinterest_token_source` til det egne token, hvis der stadig ligger et gammelt integrationstoken.
7. **Søg om Standard access med det samme** under appens side. Nye apps starter på *Trial access*, og efter
   vores viden kan pins oprettet på trial være begrænsede. **Ikke verificeret herfra.**

Access-tokenet lever 30 dage. Med app-secret og refresh token fornyer pluginnet det ved hver kørsel og gemmer
det roterede par selv. Den natlige niche-scanning bruger samme app via repository-secrets
([`pinterest-token-fornyelse-2026-11-03.md`](pinterest-token-fornyelse-2026-11-03.md)).

## 9. MCP-adgang — så agenten kan vedligeholde

**Status (målt 5/12):** MCP-tokenet svarer 401 på både steamgears.eu og brygguiden.dk.

1. Godkend en ny MCP-klient i browseren én gang ([`../mcp-auth.md`](../mcp-auth.md) → Novamira).
2. Gem refresh-tokenet som repository-secret `NOVAMIRA_REFRESH_TOKEN` (GitHub → repoet → Settings → Secrets
   and variables → Actions), sammen med en PAT der har *Secrets: write*.
3. Keep-alive-kørslen kl. 03 fornyer og gemmer det roterede token hver dag
   ([`novamira-keepalive.yml`](../../.github/workflows/novamira-keepalive.yml)).

## 10. Slå automatikken til — én kanal ad gangen

| Skridt | Handling | Bevis før næste skridt |
| --- | --- | --- |
| 1 | Nøgletesten på Keys-siden er grøn for AI | ✓ på kortet |
| 2 | `facebook_direct = yes` | Et opslag på siden og `external_id` i køen |
| 3 | `instagram_direct = yes` | Et opslag på kontoen og media-id i køen |
| 4 | `pinterest_direct = yes` | En pin på boardet og pin-id i køen |
| 5 | Kanaler der ikke kan postes direkte, slås fra under *Settings → Publishing → Channels* | Dashboardet viser kun direkte kanaler |
| 6 | `publish_mode = direct` | Et døgns opslag går ud, og Telegram har været stille |
| 7 | Fjern feedsene i Publer og opsig abonnementet | `SGAP_Direct::publer_free()` er sand |

Stop Publers egne automatikker for en konto, **før** dens `*_direct` slås til, ellers kommer opslagene to
gange. Når Autopiloten er tændt, kan planlagte opslag gå ud så snart kontooplysningerne er gemt.

## 11. Status pr. site

| Site | Pluginnet | Næste nøgle |
| --- | --- | --- |
| steamgears.eu | installeret, autopilot og full-auto tændt (16/11) | billeder (§4), derefter §5–8 |
| brygguiden.dk | installeret, 39 publicerede artikler | billeder (§4) fjerner 23 fejlede pins; derefter §5–8 |
| photonsleep.com | **ikke installeret** / ingen forbindelse herfra | installér pluginnet og par med Command Center; derefter §3–8 |
| warpstorm (grimdarkbuilds.com) | **ikke installeret** / ingen forbindelse herfra | som photonsleep |

På de to sidste: installér release-pakken under *Plugins → Tilføj nyt → Upload* (eller lad agenten gøre det
over MCP, se [`plugin-installation-via-mcp-2026-11-09.md`](plugin-installation-via-mcp-2026-11-09.md)), og
sæt sitets navn og sprog under *Settings → AI*. Pluginnet bruger sitets eget navn i prompterne, ikke
steamgears.eu (målt 29/11, [`cc-parring-og-site-sprog-2026-11-29.md`](cc-parring-og-site-sprog-2026-11-29.md)).

## 12. Hvad denne guide ikke har målt

- Intet rigtigt opslag er sendt til Facebook, Instagram eller Pinterest med ejerens konti. Kørslerne 8/12 brugte
  lokale servere i platformenes sted.
- Meta-app-gennemgang og Pinterest Trial-begrænsninger er ikke prøvet.
- Om MWAPI i dag har en billedmodel, er ikke målt siden 2/12.
