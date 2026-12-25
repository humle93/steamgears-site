# Meta-forbindelsen: 1-kliks OAuth og permanente Page-tokens

**Dato:** 19/12 2026 · **Værktøj:** `tools/meta_connect.py` · **Gælder:** `steamgears.eu`,
`brygguiden.dk`, `warpstorm.online` og `photonsleep.com`

## 1. Baggrund

Den 18/12 2026 forsøgte en browser-agent i fjern-sandkassen at åbne
`https://developers.facebook.com/tools/explorer/`. Den blev viderestillet direkte til Metas
login-side på `business.facebook.com` (HTTP 200). Interaktivt browser-login, 2FA og
brugerovertagelse er ikke tilgængeligt i fjern-sessioner, og adgangstoken-feltet var stadig tomt
på alle fire sites (jf. [`social-deployment-2026-12-13.md`](social-deployment-2026-12-13.md)).

For at spare de manuelle trin i Graph API Explorer og Access Token Debugger er
`tools/meta_connect.py` bygget efter samme mønster som `tools/pinterest_connect.py` og
`tools/mcp_oauth.py`. Ét OAuth-klik i ejerens egen browser veksler automatisk koden til et
60-dages bruger-token, henter alle administrerede Facebook-sider via `/me/accounts`, kontrollerer
hvert side-token via `/debug_token` og gemmer de permanente tokens (`expires_at == 0`,
*Expires: Never*) lokalt uden for git.

## 2. Hurtig 3-trins kørsel (én Meta-app til alle fire sites)

Forudsætning: Én Meta Business-app (`Autopilot`) med produktet **Facebook Login for Business** og
følgende redirect URI tilføjet under *Valid OAuth Redirect URIs*:

```text
http://localhost:8765/callback
```

### Trin 1 — Gem App ID og App Secret lokalt (mode 0600, uden for git)

```bash
python3 tools/meta_connect.py --configure --app-id <DIT_META_APP_ID>
```

Scriptet spørger om `App Secret` via skjult prompt (`getpass`), eller læser fra miljøvariablen
`META_APP_SECRET` / `--secret-stdin`. Hemmeligheden må aldrig sendes som kommandolinje-argument.

### Trin 2 — Hent permanente Page-tokens med ét browser-klik (understøtter flere konti i samme profil)

```bash
# Saml sider fra både humle91@hotmail.com og cpaleadsis i samme tokens.json uden at overskrive hinanden:
python3 tools/meta_connect.py --authorize --listen --account humle91@hotmail.com
python3 tools/meta_connect.py --authorize --listen --account cpaleadsis
```

Tilføj `--with-instagram`, hvis du også vil have `instagram_basic`, `instagram_content_publish`,
`instagram_manage_insights` og `business_management` med på samme login. Kører du på en maskine
uden lokal browser på `localhost`, udelades `--listen`:

```bash
python3 tools/meta_connect.py --authorize --account humle91@hotmail.com
python3 tools/meta_connect.py --finish '<hele callback-adressen>'
```

Har du allerede et kortlivet bruger-token fra Graph API Explorer, kan trin 2 erstattes af:

```bash
python3 tools/meta_connect.py --exchange-token --token-stdin --account cpaleadsis
```

Kontrollér gemte sider, `never_expires` og manglende scopes:

```bash
python3 tools/meta_connect.py --status
python3 tools/meta_connect.py --verify
```

### Trin 3 — Udrul sikkert til WordPress (`dry-run` som standard)

Uden `--apply` vises kun en maskeret forhåndsvisning (`<redacted len=... sha256=...>`) uden
netværkskald. Med `--apply` skrives indstillingerne via pluginnets eksisterende
`steamgears-autopilot/update-settings`-ability (ingen ændringer i plugin-koden):

```bash
# Forhåndsvisning (dry-run, ændrer intet)
python3 tools/meta_connect.py --push-wp --page steamgears --via-novamira --site steamgears.eu

# Skriv til sitet (tænder ikke facebook_direct uden --enable-direct)
python3 tools/meta_connect.py --push-wp --page steamgears --via-novamira --site steamgears.eu --apply

# Alternativt direkte over WP REST (læser WP_USER og WP_APP_PASSWORD fra miljøet)
python3 tools/meta_connect.py --push-wp --page brygguiden --wp-url https://brygguiden.dk --apply

# Alternativt via tools/mcp_rest.py in-process
python3 tools/meta_connect.py --push-wp --page steamgears --via-mcp --apply
```

Tilføj `--enable-direct`, når første opslag er klar til at gå direkte uden om Publer (husk at
stoppe Publers egne automatikker for kontoen først).

## 3. Alle understøttede kommandoer

| Kommando | Formål |
| --- | --- |
| `--configure --app-id <id> [--secret-stdin] [--graph-version v21.0]` | Gemmer App ID, App Secret og Graph-version i `~/.config/steamgears-meta/app.json` (0600) |
| `--status` | Viser konfigurationsstatus og alle gemte sider uden rå tokens |
| `--authorize [--listen] [--redirect <url>] [--with-instagram] [--timeout 300]` | Bygger OAuth-link med tilfældig `state` (0600); med `--listen` fanges callbacket lokalt |
| `--finish '<callback-URL eller kode>'` | Fjerner `#_=_`, tjekker `state`, veksler til 60-dages user token, henter `/me/accounts` og verificerer via `/debug_token` |
| `--exchange-token [--token-stdin]` | Veksler et eksisterende kortlivet bruger-token til 60-dages user token og permanente Page-tokens |
| `--verify` | Genmåler alle gemte side-tokens mod `/{page_id}` og `/debug_token` |
| `--push-wp [--page <id/navn>] --via-novamira --site <d>` (eller `--wp-url <u>` eller `--via-mcp`) `[--enable-direct] [--with-instagram] [--apply]` | `dry-run` som standard; `--apply` gemmer nøglerne via `update-settings` |
| `--selftest` | 51 offline-checks i midlertidig mappe uden netværk eller rigtige tokens |

## 4. Sikkerhedsværn

- **Lager uden for repoet:** Alt gemmes i `~/.config/steamgears-meta/` (mappe `0700`, filer
  `0600`, atomisk skrivning via `mkstemp` + `os.replace`). `META_CONFIG_DIR` afvises med exit 2,
  hvis stien ligger inde i `steamgears-site`.
- **Ingen secrets på `argv`:** `--app-secret`, `--secret`, `--token` og `--access-token` afvises
  straks med exit 2, så intet ender i proceslisten (`ps`).
- **Ingen secrets i URL-querystrings:** Kode- og tokenveksling mod
  `graph.facebook.com/{version}/oauth/access_token` sendes som `POST` med form-encoded body.
  Kald til `/me/accounts`, `/{page_id}` og `/debug_token` bruger `Authorization: Bearer`-header.
- **Maskering i output og fejl:** Rå tokens og secrets printes aldrig; output og fejlbeskeder
  bruger `redact_secrets()` (både rå og URL-encodet) og viser kun længde samt 8-tegns
  SHA-256-fingeraftryk.
- **Temp-fil til Novamira:** `--via-novamira --apply` skriver `{"settings": ...}` til en `0600`
  temp-fil uden for git, sender `--input @<fil>` og sletter filen i `finally:` — også ved fejl.
- **Paging-værn:** `paging.next` fra `/me/accounts` følges op til 5 sider, men kun mod
  `https://graph.facebook.com/`.
- **WAF-værn:** Alle HTTP-kald bruger `User-Agent: steamgears-agent/1.0`.

## 5. Kendte fælder

- **`#_=_` i redirect-URL'en:** Meta hænger ofte `#_=_` på callbacket efter login.
  `extract_callback()` fjerner fragmentet før `code` og `state` læses.
- **Et Page-token fra et kortlivet bruger-token udløber hurtigt:** Derfor veksler scriptet altid
  først via `grant_type=fb_exchange_token` (60 dage), før `/me/accounts` kaldes, og verificerer
  `expires_at == 0` via `/debug_token`.
- **`expires_at == 0` vs. `data_access_expires_at`:** Side-tokenet selv udløber ikke, men Metas
  *data access*-vindue (typisk 90 dage uden brugeraktivitet i appen) rapporteres særskilt som
  `data_access_expires_at`.
- **Instagram Login vs. Facebook Login:** Med `--with-instagram` sendes
  `instagram_graph_host = graph.facebook.com` med. Pluginnet (`SGAP_Instagram::refreshable()`)
  kan kun selvfornye tokens fra **Instagram Login** (`graph.instagram.com`), så til fuld
  automatik bør Instagram-tokenet stadig hentes via `noegle-guides-automatik-2026-12-10.md` §7.

## 6. Verificeringsstatus (19/12 2026)

- **Verificeret offline:** `python3 tools/meta_connect.py --selftest` (`51 checks OK`) dækker
  OAuth-URL, `#_=_`-udtræk, OAuth-afslag, `argv`-afvisning, repo-sti-afvisning, `0700`/`0600`,
  `redact_secrets`, 4-trins kode- og tokenveksling med paginering, POST-body uden URL-secrets,
  `state_mismatch`/`state_expired`, `expires_at == 0` vs. manglende scopes, Meta-fejlhints
  (`190`, `100`, `10`/`200`, `invalid_client`), `--verify`, samt `--push-wp` i `dry-run` og
  `--apply` for alle tre transporter (`--via-novamira` inkl. oprydning af temp-fil, `--wp-url` og
  `--via-mcp`). Koblet på `tools/natlige-vaern.sh` som `meta-forbindelse-selftest`.
- **Ikke verificeret live:** Der er ikke udført et rigtigt kald mod `graph.facebook.com` eller
  WordPress, fordi ejerens Meta App ID og App Secret endnu ikke findes i miljøet. Første live-kørsel
  udføres af ejeren med kommandoerne i §2.
