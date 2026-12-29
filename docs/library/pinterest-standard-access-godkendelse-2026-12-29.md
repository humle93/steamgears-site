# Pinterest Standard Access-godkendelse — trin-for-trin, copy-paste og video-drejebog (29/12 2026)

Praktisk køreplan til at få Pinterest-appen (**Socialsteam**) opgraderet fra **Trial Access** (Sandbox) til **Standard Access** (offentlige produktions-pins) på `https://developers.pinterest.com/apps/`.

---

## 1. Hvorfor opgraderingen er nødvendig — og hvad der allerede er klar live

Under **Trial Access** er alle pins og boards, der oprettes via Pinterest API v5, isolerede **Sandbox-objekter**, som **kun er synlige for dig selv**, når du er logget ind på ejer-kontoen (`Hot Steampunk` / `cpaleadsis`), med et loft på 1.000 kald/dag. Først når appen har **Standard Access**, oprettes offentlige pins mod `https://api.pinterest.com/v5`.

Målt live **29/12 2026** er de tre tekniske forudsætninger på **steamgears.eu** allerede på plads:

1. **Privatlivspolitik (`https://steamgears.eu/privacy-policy/`):** Svarer HTTP `200` (opdateret `23/12 2026`) og indeholder allerede et færdigt engelsk afsnit under overskriften **«Pinterest integration»**, som navngiver **Socialsteam**, forklarer administrator-OAuth, brug af konto- og boarddata, oprettelse af pins, aflæsning af pin-statistik (`impressions`, `saves`, `outbound clicks`), lokal lagring af access-/refresh-tokens samt sletning via **Disconnect** i WordPress.
2. **Dedikeret OAuth- og testskærm i WordPress (`Socialsteam`):** I Steamgears Autopilot `7.123.6` ligger hele flowet klar på `https://steamgears.eu/wp-admin/admin.php?page=sgap-socialsteam` (`SGAP_Pinterest::keys_controls()` i `plugins/steamgears-autopilot/includes/pinterest.php`), med miljøskifter mellem **Sandbox (Trial testing)** (`https://api-sandbox.pinterest.com/v5`) og **Production** (`https://api.pinterest.com/v5`), **Connect Pinterest**, **Fetch boards**, **Save board** og **Publish test pin**.
3. **Aktiv Sandbox-forbindelse:** Som dokumenteret i `docs/library/social-deployment-2026-12-13.md` har `steamgears.eu` allerede haft kontakt via Sandbox med 1 synligt Sandbox-board på kontoen `cpaleadsis`.

---

## 2. Tjekliste på `developers.pinterest.com/apps/` før du klikker «Upgrade»

Åbn `https://developers.pinterest.com/apps/`, klik ind på din Trial-app, og kontroller disse fem felter **før** du optager videoen og trykker **Upgrade**:

| Felt hos Pinterest | Værdi der skal stå der | Hvorfor det er vigtigt |
| --- | --- | --- |
| **App name** | `Socialsteam` | Brug **aldrig** ordet `Pinterest` i app-navnet (afvises for varemærkebrud). `Socialsteam` matcher både overskriften `<h1>Socialsteam</h1>` i WordPress og teksten på `https://steamgears.eu/privacy-policy/`. |
| **Company / Website URL** | `https://steamgears.eu` | Skal matche det verificerede domæne på Pinterest Business-kontoen `cpaleadsis` og domænet for privatlivspolitikken. |
| **Privacy Policy URL** | `https://steamgears.eu/privacy-policy/` | Bekræftet HTTP `200` med eksplicit Pinterest OAuth- og token-oplysning. |
| **Redirect URIs** | Se de 5 linjer herunder | Én godkendt Pinterest-app kan genbruges på alle fire websites, når deres callback-URL'er registreres på samme app-kort. |
| **Konto & sikkerhed** | Business-konto + 2FA aktiv + verificeret domæne | Sørg for at `cpaleadsis` er en **Business**-konto, at `steamgears.eu` står som **Claimed / Verified website**, og at to-faktor-login (2FA) er slået til. |

### Præcise Redirect URIs (indsæt én pr. linje på app-kortet og gem)

```text
https://steamgears.eu/wp-admin/admin-post.php?action=sgap_pinterest_oauth
https://brygguiden.dk/wp-admin/admin-post.php?action=sgap_pinterest_oauth
https://warpstorm.online/wp-admin/admin-post.php?action=sgap_pinterest_oauth
https://photonsleep.com/wp-admin/admin-post.php?action=sgap_pinterest_oauth
http://127.0.0.1:8765/callback
```

---

## 3. Færdige Copy-Paste Tekster til «Upgrade to Standard Access» (Engelsk)

Kopier teksterne herunder direkte ind i Pinterests engelske ansøgningsformular. De er afstemt 1:1 med både `https://steamgears.eu/privacy-policy/` og de præcis 5 scopes, som `SGAP_Pinterest::SCOPES` anmoder om.

### A. App Purpose / Detailed Use Case Description

```text
Socialsteam is an internal, first-party WordPress publishing and analytics integration used exclusively by our own site administrators to publish original editorial content from our verified website (https://steamgears.eu) to our official Pinterest Business account.

How the integration works:
1. Authentication: A logged-in WordPress administrator initiates the standard 3-legged Pinterest OAuth 2.0 Authorization Code flow from our WordPress admin panel (Socialsteam) and explicitly grants permissions on Pinterest's official consent screen. We never collect or handle Pinterest usernames, passwords, or session cookies, and website visitors never log in with Pinterest.
2. Board selection & Pin publishing: Administrators fetch our account's boards via GET /v5/boards, assign a target board for editorial guides and DIY tutorials, and publish curated Pins with original vertical graphics, descriptive titles, alt text, and canonical links via POST /v5/pins. All publishing respects Pinterest API rate limits and community guidelines without bulk spamming or automated scraping.
3. Performance analytics: Once per day, our WordPress server queries GET /v5/pins and GET /v5/pins/{pin_id}/analytics (IMPRESSION, SAVE, OUTBOUND_CLICK) for our own published Pins so editors can see which DIY guides and articles resonate with readers.
4. Token security & revocation: Access and continuous refresh tokens are stored securely on our HTTPS WordPress server and can be deleted immediately by clicking Disconnect in WordPress.
```

### B. Intended Audience / Who will use this app?

```text
Internal / First-party business use only. Only authorized WordPress administrators of our own editorial websites use Socialsteam to manage and measure Pins on our own Pinterest Business account. No external third-party end users log in to this app.
```

### C. Scope-by-Scope Justification (alle 5 scopes i `SGAP_Pinterest::SCOPES`)

Hvis formularen har et separat felt til begrundelse for scopes (eller spørger til permissions), indsættes denne blok:

```text
We request only the five scopes strictly required by our WordPress integration:
- user_accounts:read (GET /v5/user_account): Used to verify which Pinterest Business account is currently connected in our WordPress connection health check.
- boards:read (GET /v5/boards): Used to list our account's boards in the WordPress admin dropdown so the administrator can select the destination board, and required alongside pins:write when creating Pins.
- boards:write (POST /v5/pins): Required by Pinterest API v5 alongside pins:write and boards:read to save newly published Pins onto the selected board_id.
- pins:write (POST /v5/pins): Used to publish original editorial Pins (image URL, title, description, alt text, and article URL) from our WordPress articles to our selected Pinterest board.
- pins:read (GET /v5/pins and GET /v5/pins/{pin_id}/analytics): Used to map our own published Pins and retrieve 90-day summary metrics (impressions, saves, and outbound clicks) in our internal editorial dashboard.
```

---

## 4. Drejebog til den obligatoriske 60–90 sekunders Demo-Video (Screencast)

Pinterest kræver **altid** en skærmoptagelse — også til interne værktøjer med kun én bruger. Over 90 % af alle afvisninger skyldes, at videoen springer OAuth-samtykkeskærmen over, skjuler browserens adresselinje eller ikke viser et levende API-kald.

### Regler for selve optagelsen

- Optag i **fuldt browservindue med synlig URL-/adresselinje** øverst i hele videoen (`.mp4` eller `.mov`, 1080p, uden klip midt i flowet).
- Vær allerede logget ind i både `https://steamgears.eu/wp-admin/` og `https://www.pinterest.com/` (`cpaleadsis`) i samme browser før du starter optagelsen.
- Undgå at vise åbne kodefiler eller faner med rå Client Secrets — på **Socialsteam**-siden vises ingen hemmeligheder i klartekst.
- Lyd/voiceover er **ikke** et krav hos Pinterest, så længe klik og skærmtekster er rolige og lette at følge (hold musen stille i 2–3 sekunder ved hvert skridt).

### Klik-for-klik drejebog (ca. 75 sekunder i én sammenhængende optagelse)

1. **0:00–0:12 — Start på Socialsteam i WordPress (`wp-admin`):**
   - Start optagelsen på `https://steamgears.eu/wp-admin/admin.php?page=sgap-socialsteam`, så overskriften **Socialsteam** og URL'en ses tydeligt.
   - Sørg for at dropdown-feltet **Environment** står på **`Sandbox (Trial testing)`** (hvis den stod på `Production`, skift til `Sandbox (Trial testing)`, klik **`Save environment`** og bekræft dialogboksen).
   - Klik på den blå knap **`Connect Pinterest`**.

2. **0:12–0:25 — Pinterests officielle OAuth-samtykkeskærm:**
   - Browseren åbner `https://www.pinterest.com/oauth/?client_id=...`
   - **Vigtigt:** Vent **3 hele sekunder** her, så anmelderen tydeligt kan læse `pinterest.com/oauth` i adresselinjen, app-navnet **Socialsteam** og de anmodede tilladelser.
   - Klik **`Give access`**.

3. **0:25–0:45 — Tilbage i WordPress + hentning af Sandbox-boards (`boards:read`):**
   - Pinterest sender dig tilbage til `https://steamgears.eu/wp-admin/admin.php?page=sgap-settings#keys` med den grønne top-besked: **`Pinterest connected. Fetch boards and select the board for this site.`**
   - Scroll ned til boksen **Pinterest OAuth 2.0** på samme side (eller klik på **Socialsteam** i venstremenuen — begge viser præcis samme kontrolpanel).
   - Klik **`Fetch boards`** → vent 1–2 sekunder til statuslinjen nederst skriver **`1 boards loaded.`** (eller antallet af dine Sandbox-boards).
   - Vælg Sandbox-boardet i **Board**-dropdownen og klik **`Save board`** → statuslinjen skriver **`Board saved: <board_id>`**.

4. **0:45–1:05 — Opret en ægte Sandbox-pin via API (`pins:write` + `boards:write`):**
   - Lad feltet «Test image URL (optional)» stå tomt (pluginnet vælger automatisk et offentligt artikelbillede fra `steamgears.eu`), eller indsæt et offentligt `https://steamgears.eu/...`-billede.
   - Klik **`Publish test pin`** og tryk **OK** i bekræftelsesboksen (`Create one test pin in sandbox on the saved board?`).
   - Vent 2–3 sekunder til statuslinjen skriver: **`Test pin created: <pin_id> (sandbox). Open pin`**.

5. **1:05–1:20 — Vis den nyoprettede Sandbox-pin på Pinterest.com:**
   - Klik på linket **`Open pin`** lige ved siden af statusbeskeden.
   - Den nye browserfane åbner `https://www.pinterest.com/pin/<pin_id>/` på Pinterest og viser den netop oprettede Sandbox-pin med billede, titel (`Pinterest integration test`) og link til `steamgears.eu`.
   - Hold skærmen på pinnen i 3 sekunder og stop optagelsen.

**Tip:** Hvis `Fetch boards` mod forventning skulle vise `0 boards loaded.` i Sandbox: Pinterests Sandbox filtrerer almindelige produktions-boards fra, så mindst ét board skal være oprettet i Sandbox. På `steamgears.eu` fandtes der allerede 1 Sandbox-board ved målingen 13/12. Skulle det mangle, kan et Sandbox-board oprettes på 5 sekunder under «API Explorer / Sandbox» på app-kortet hos Pinterest med `POST /v5/boards` og `{"name":"Steampunk Sandbox Test"}`.

---

## 5. De 5 hyppigste afvisningsfælder — hurtigt tjek før indsendelse

1. **«Pinterest» i app-navnet:** Appen må **ikke** hedde fx `Steamgears Pinterest Autopilot`. Brug **`Socialsteam`**.
2. **Klippet eller manglende OAuth-skærm i videoen:** Hele rejsen fra knappen **Connect Pinterest** → `pinterest.com/oauth` → klik på **Give access** → redirect tilbage til `steamgears.eu` skal være i ét uklippet stræk med synlig adresselinje.
3. **Privatlivspolitik uden API-/OAuth-omtale:** Allerede løst på `https://steamgears.eu/privacy-policy/` (opdateret 23/12 2026) — brug nøjagtig den URL med afsluttende skråstreg.
4. **Ubrugte ekstra scopes (fx `ads:read` eller `catalogs:read`):** Anmod aldrig om annonce- eller katalog-scopes, når videoen viser organisk Pin-publicering. Pluginnet anmoder kun om de 5 kerne-scopes (`user_accounts:read`, `boards:read`, `boards:write`, `pins:read`, `pins:write`).
5. **Tom eller låst Pinterest-profil:** Kontoen `cpaleadsis` har allerede `12` offentlige boards, `228` følgere og link til `steamgears.eu`. Sørg blot for at profilen ikke står på «Private», mens Pinterest behandler ansøgningen (typisk **2–5 hverdage**).

---

## 6. Vigtigt efter godkendelsen: skift fra `Sandbox` til `Production`

Når Pinterest sender mailen om, at **Socialsteam** er godkendt til **Standard Access**, sker skiftet til offentlige pins **ikke** af sig selv — fordi et Sandbox-token og et Sandbox-`board_id` **ikke** må bruges mod `https://api.pinterest.com/v5`:

1. Åbn `https://steamgears.eu/wp-admin/admin.php?page=sgap-socialsteam`.
2. Skift **Environment** fra `Sandbox (Trial testing)` til **`Production`** og klik **`Save environment`** (pluginnet rydder automatisk Sandbox-boardet og cachen, så intet sendes til et forkert miljø).
3. Klik **`Connect Pinterest`** og klik **`Give access`** én gang — nu udsteder Pinterest et ægte **Production**-token med automatisk 60-dages `continuous_refresh`.
4. Klik **`Fetch boards`** — nu dukker alle dine 12 rigtige produktions-boards fra `cpaleadsis` op! Vælg fx `Steampunk` (eller det omdøbte `Steampunk Clockwork & Mechanical Kits`) og klik **`Save board`**.
5. Gentag punkt 2–4 på `brygguiden.dk`, `warpstorm.online` og `photonsleep.com` med samme `App ID` og `Client Secret` under «Settings → Keys».
