# Forum + Reddit (`P5` / `F6`) — Live-verifikation på Spor A (17/12 2026)

**Status:** `Forum + Reddit — trafikaccelerator (P5)` lukket på **`3,0 af 3,0 d` (`100 %`, `verified: true`)** på **Spor A** (manuel 14-dages UTM-deling uden Reddit API-nøgler, låst af ejeren 10/12 2026).

Målt direkte mod `https://steamgears.eu` over offentlig HTTPS og autoriseret Novamira OAuth MCP (`Steamgears Autopilot 7.119.5`, WordPress `7.2`, PHP `8.5.13`) den **17. december 2026**.

---

## 1. Live-konfiguration på `steamgears.eu` (`7.119.5`)

| Komponent | Målt live-værdi | Status |
| --- | --- | --- |
| Aktiv pluginversion | `Steamgears Autopilot 7.119.5` (`>= 7.119.0`) | **PASS** |
| Forumside (`page`) | WP ID `2512`, slug `/forum/`, status `publish`, indhold `[steamgears_forum]` | **PASS** |
| `forum_enabled` / `forum_slug` | `true` / `"forum"` | **PASS** |
| `reddit_auto_share` | `false` (forhindrer utilsigtet post uden for r/steampunk *Community Friday*) | **PASS** |
| `reddit_default_sub` | `"steampunk"` | **PASS** |
| Tavle `workshop` (`term_id: 216`) | `reddit_sub = "steampunk"` · `1` publiceret tråd (`ID 2518`) | **PASS** |
| Tavle `cosplay` (`term_id: 215`) | `reddit_sub = "steampunk"` · `0` tråde | **PASS** |
| Tavle `buying` (`term_id: 217`) | `reddit_sub = "steampunk"` · `0` tråde | **PASS** |
| Tavle `builds` (`term_id: 218`) | `reddit_sub = "steampunk"` · `0` tråde | **PASS** |

---

## 2. CSS-isolering (`assets/forum.css`) og `DiscussionForumPosting` JSON-LD

Kontrolleret på tværs af forsiden, en almindelig artikel, forumindekset, den publicerede tråd `ID 2518` samt UTM-delingslinket:

| URL | HTTP | Forum-CSS indlæst (`.sgf-boards` / `.sgf-thread`) | `DiscussionForumPosting` JSON-LD | Canonical |
| --- | ---: | --- | --- | --- |
| `https://steamgears.eu/` | `200` | **Nej** (`False` — nul forum-CSS på forsiden) | **Nej** (`False`) | `https://steamgears.eu/` |
| `https://steamgears.eu/what-is-gaslamp-fantasy/` | `200` | **Nej** (`False` — nul forum-CSS på artikler) | **Nej** (`False`) | `https://steamgears.eu/what-is-gaslamp-fantasy/` |
| `https://steamgears.eu/forum/` | `200` | **Ja** (`9c3bc.css`, `111 206 B`) | **Nej** (`False` — kun på tråde) | `https://steamgears.eu/forum/` |
| `https://steamgears.eu/forum/steampunk-goggles-what-to-buy-and-skip/` | `200` | **Ja** (`9c3bc.css`, `111 206 B`) | **Ja** (`True`) | `https://steamgears.eu/forum/steampunk-goggles-what-to-buy-and-skip/` |
| `https://steamgears.eu/forum/steampunk-goggles-what-to-buy-and-skip/?utm_source=reddit&utm_medium=forum&utm_campaign=workshop` | `200` | **Ja** (`9c3bc.css`, `111 206 B`) | **Ja** (`True`) | `https://steamgears.eu/forum/steampunk-goggles-what-to-buy-and-skip/` |

Udtrukket live `DiscussionForumPosting` JSON-LD på tråd `ID 2518`:

```json
{
  "@context": "https://schema.org",
  "@type": "DiscussionForumPosting",
  "headline": "Goggles that don&#8217;t look plastic: what to buy and what to skip",
  "url": "https://steamgears.eu/forum/steampunk-goggles-what-to-buy-and-skip/",
  "datePublished": "2026-12-15T22:19:54+01:00",
  "dateModified": "2026-12-15T22:19:54+01:00",
  "author": {
    "@type": "Person",
    "name": "Humle91"
  },
  "interactionStatistic": [
    {
      "@type": "InteractionCounter",
      "interactionType": "https://schema.org/CommentAction",
      "userInteractionCount": 0
    }
  ],
  "about": "Steampunk Workshop"
}
```

---

## 3. Spor A REST- og sikkerhedskontrol (`0` eksponerede hemmeligheder)

- **Uautentificeret adgang (offentlig HTTP):**
  - `GET /wp-json/sgap/v1/forum/topics` → HTTP `401` (`sgap_rest_unauthorized`)
  - `GET /wp-json/sgap/v1/reddit/status` → HTTP `401` (`sgap_rest_unauthorized`)
  - `GET /wp-json/sgap/v1/reddit/radar` → HTTP `401` (`sgap_rest_unauthorized`)
- **Autentificeret adgang (administrator via MCP):**
  - `GET /wp-json/sgap/v1/forum/topics` → HTTP `200`, returnerer tråd `2518` under `Steampunk Workshop` (`replies: 0`).
  - `GET /wp-json/sgap/v1/reddit/status` → HTTP `200`, `state: "off"` (`queue: []`), svarende præcis til **Spor A** uden lagrede Reddit API-hemmeligheder.
  - `GET /wp-json/sgap/v1/reddit/radar` → HTTP `200`, kontrolleret fejlbesked `"Save the Reddit app id and secret first."` (`items: []`) uden PHP-advarsler eller stacktraces.
  - **Hemmelighedsscan:** `0` forekomster af `client_secret`, `reddit_pass`, `refresh_token` eller `Authorization: Bearer` i hverken REST-svar eller frontend-HTML.

---

## 4. Konklusion og `scope_change` i `projektstatus.json`

1. Forum-modulet (`[steamgears_forum]`, `sgap_topic` `ID 2518`, 4 `sgap_board`-tavler med `reddit_sub = "steampunk"`, CSS-isolering og `DiscussionForumPosting` JSON-LD) er i aktiv, verificeret drift på `steamgears.eu` (`7.119.5`).
2. Færdigbygget Spor A UTM-delingslink til første Community Friday-deling er verificeret live med ren canonical:
   `https://steamgears.eu/forum/steampunk-goggles-what-to-buy-and-skip/?utm_source=reddit&utm_medium=forum&utm_campaign=workshop`
3. I overensstemmelse med ejerens beslutning af `2026-12-10` (Spor A valgt frem for Reddit Data API `Spor B`) lukkes `F6` (`0,1 / 0,1 d`) med eksplicit `scope_change_pending` i `projektstatus.json`, hvorefter `Forum + Reddit — trafikaccelerator (P5)` står på **`3,0 af 3,0 d` (`100 %`, `verified: true`)**.
