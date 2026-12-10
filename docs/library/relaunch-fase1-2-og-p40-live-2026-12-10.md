# Relaunch Fase 1–2 og P40 live-verificeret på steamgears.eu — 10/12 2026

Den 10/12 2026 blev både pluginnets åbne OpenRouter-post (**P40**) og relaunch-planens **Fase 1** og
**Fase 2** gennemført og verificeret direkte mod det levende **steamgears.eu** (WordPress **7.2**,
PHP **8.5.13**, Steamgears Autopilot **7.115.0**, Rank Math SEO **1.0.284**). Samtidig blev
**Fase 0** genmålt live: frisk backup findes og alle syv butiks-plugins er allerede fjernet, men 37
efterladte WooCommerce-tabeller (inkl. 7 historiske ordrerækker) er bevidst ladt urørt til ejerens
udtrykkelige godkendelse.

---

## 1. P40 — gratis AI-rotation via OpenRouter målt live (0,175 → 0,20 d)

P40 (7.114.0) manglede `0,025 d`: rigtige kald mod `https://openrouter.ai/api/v1` på et installeret
site. På `steamgears.eu` kørte plugin **7.115.0** allerede med `ai_text_provider = openrouter_free`
og gemt OpenRouter-nøgle.

| Måling | Resultat på steamgears.eu (10/12 2026) |
| --- | --- |
| Katalog (`sgap_openrouter_free_models`) | **13** gratis modeller (`:free`, pris `0/0`) hentet fra `openrouter.ai/api/v1/models` |
| Tidligere kørsel (`sgap_openrouter_last`) | `nvidia/nemotron-3.5-super-vl:free` (2026-12-09 18:42 UTC), `sgap_openrouter_next = 8` |
| Live-kald 1 (`max_tokens: 20`) | Roterede gennem 4 modeller, lagde de 4 tomme svar (`particle-ai/particle-1:free`, `recursive/flint-v1.1:free`, `scaledown/toolcall:free`, `~recursive/flint-latest:free`) i 10 min. karantæne (`sgap_openrouter_cooldown`) og rykkede `sgap_openrouter_next` `8 → 9` |
| Live-kald 2 (`max_tokens: 400`) | Sprang alle 4 karantænemodeller over, kaldte `nvidia/nemotron-3-ultra-550b-a55b:free` (`sgap_openrouter_next` `9 → 10`), svarede HTTP `200` med `"Brass"`, `cost: 0`, `188` tokens (`147` reasoning + `4` content) og opdaterede `sgap_openrouter_last` |

**Resultat:** Både kataloghentning, karantæne ved tomt svar, rotationspeger (`sgap_openrouter_next`)
og succesfuldt live-svar til `0 USD` er målt direkte mod `openrouter.ai`. **P40** lukkes til **0,20
af 0,20 d** (`verified: true`).

---

## 2. Relaunch Fase 0 — status målt live (stadig 0 af 1 fase)

| Punkt i Fase 0 | Målt på steamgears.eu 10/12 2026 |
| --- | --- |
| Frisk backup (UpdraftPlus) | **Opfyldt:** `backup_2026-12-10-0054_Steamgears_53e9d6097824-db.gz` (7,38 MB, SHA-256 verificeret) + fuld filbackup `2026-12-06-0050` |
| Slet de 7 butiks-plugins | **Opfyldt:** WooCommerce, Stripe, Gelato, Google for WooCommerce, Pinterest for WooCommerce, Printful og `sg-gelato-forward` er alle væk |
| `product`/`shop_order`-indlæg i `wp_posts` | **0 rækker** |
| Efterladte WooCommerce-tabeller | **37 tabeller** (`clk857797e3d3_wc_*` / `woocommerce_*`), heraf **7 rækker i `wc_orders`** og `18` i `woocommerce_order_items` (4 `actionscheduler_*`-tabeller bruges stadig af andre plugins og må ikke slettes) |

Fordi `wc_orders` rummer 7 historiske ordrer (bogføringspligt) og `DROP TABLE` er destruktivt, blev
tabellerne **ikke** slettet uden ejerens eksplicitte ja. Fase 0 forbliver derfor på `0/1`, indtil
ejeren beslutter om tabellerne skal droppes (backuppen fra 10/12 indeholder dem allerede) eller
arkiveres separat.

---

## 3. Relaunch Fase 1 — døde links, priser og kategorier (0 → 1 fase)

| Kontrolpunkt | Før (målt 8/12) | Efter (målt live 10/12) |
| --- | --- | --- |
| Døde `/go/`-links i publicerede indlæg | 17 i 9 indlæg | **0** (allerede ryddet; verificeret over alle 62 indlæg) |
| Links til `/shop/`, `/cart/`, `/checkout/`, `/product/` | 0 | **0** |
| Indlæg med `$`/USD eller butiks-CTA | 24 anmærket | **18** indeholder `$`-beløb — alle 18 gennemgået live: udelukkende generelle DIY-/genbrugsbudgetter (`Under $100`, `$40 Full Outfit Formula`, `$7` DIY-goggles), **0** døde butikspriser eller `add to cart`/`shop now`-CTA'er |
| Publicerede indlæg i `Uncategorized` | 18 (19 pr. 10/12) | **0** — alle 19 tildelt søjlekategori (`Home Decor` 4, `Subgenres & History` 7, `DIY Projects` +8, `Costume Ideas` +1) |

Ingen indlæg blev slettet. De to skæve AI-indlæg fra 29.–30/11 (`#2261 dieselpunk-porter-beer-near-me`
og `#2259 artificed-spare-clockwork-component`) er kategoriseret foreløbigt og flagget til ejerens
beslutning om `noindex` (sammen med de 5 `Short Stories`).

---

## 4. Relaunch Fase 2 — 5 søjler og alle 20 artikelkladder (0 → 1 fase)

Fire manglende søjlekategorier blev oprettet på `steamgears.eu`:

- **Home Decor** (`home-decor`, ID `289`)
- **Mechanical Kits** (`mechanical-kits`, ID `290`)
- **Gift Guides** (`gift-guides`, ID `291`)
- **Subgenres & History** (`subgenres`, ID `292`)
- **Søjle 5 (Outfits):** ligger på eksisterende `Costume Ideas` (ID `9`), så eksisterende arkiv-URL'er bevares.

PR #83 (artikler 11–13) blev flettet ind, og de sidste 7 artikler (`14–20`) blev skrevet i
[`docs/relaunch-artikler/`](../relaunch-artikler/README.md) uden opdigtede priser, specifikationer
eller fiktive tests. Alle **151 interne links** på tværs af de 20 artikler er tjekket mod de 84
publicerede URL'er på `steamgears.eu` (**0 brudte links**), og alle 20 meta-titler (`<= 60` tegn) og
meta-beskrivelser (`70–155` tegn) er inden for Rank Maths grænser.

Samtlige **20 af 20** artikler blev derefter oprettet som **kladder (`draft`)** på `steamgears.eu`
(ID `#2399–#2418`) med søjlekategori og Rank Math-felter (`rank_math_title`, `rank_math_description`,
`rank_math_focus_keyword`) og efterprøvet live via read-only-opslag: **20/20 verificeret, 0 fejl**.

---

## 5. Regnestykket og det der stadig afventer ejeren

| Projekt / Modul | Før | Efter | Grundlag |
| --- | --- | --- | --- |
| **Steamgears Autopilot — P40** | 0,175 | **0,20 d** | Live OpenRouter `:free`-rotation målt på `steamgears.eu` (`7.115.0`): 13 modeller, karantæne + `200` (`cost: 0`) |
| **Steamgears Autopilot — samlet** | 99,8 % (47,44 d) | **99,8 % (47,47 af 47,55 d)** | +0,025 d (`47,465 / 47,55 = 99,82 %`, runder fortsat til 99,8 %) |
| **Relaunch — Fase 1 (`r2`)** | 0 | **1 fase** | `0` `/go/`-links, `0` butikspriser, `0` `Uncategorized` på live `steamgears.eu` |
| **Relaunch — Fase 2 (`r3`)** | 0 | **1 fase** | 5 søjler + 20/20 kladder i repo og som `draft` (`#2399–#2418`) på `steamgears.eu` |
| **Relaunch — samlet** | **16,7 %** (1/6) | **50,0 %** (3 af 6 faser, +33,3 pp) | Plan + Fase 1 + Fase 2 lukket og verificeret live |

**Afventer fortsat ejeren på tværs af roadmaps:**

- **Relaunch Fase 0 (`r1`):** Godkendelse til at droppe de 37 efterladte WooCommerce-tabeller (inkl. 7 historiske ordrer, allerede sikret i UpdraftPlus-backuppen fra 10/12 00:54).
- **Relaunch Fase 3–4 (`r4`, `r5`):** Awin- og Amazon Associates-konti, Search Console/GA4-tilkobling, `boards:read`-scope til Pinterest og billednøgle (samt `noindex`-valg for `#2261`, `#2259` og `Short Stories`).
- **Plugin (`0,085 d` tilbage):** `P9.8` (`0,05 d`), `P33` (`0,01 d`) og `P41` (`0,025 d`) kræver kørende Command Center med `command_center_url` sat og live-klik/poll.
- **Øvrige projekter:** Reddit script-app (**F6**), Simply DNS/staging + GitHub Pro + `DB_*`-secrets (**S5**), OpenAI-billednøgle på `brygguiden.dk` (**BG3**), `Cirla C7` (ejeren slukkede modulet 28/11) og **KABINE** (på pause).
