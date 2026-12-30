# CODEX-ROADMAP-LIVE — autonom køreplan MED live-ændringer + Codex CLI via Novamira

**Dato:** 17. dec 2026 · **Sites:** brygguiden.dk · photonsleep.com · steamgears.eu · warpstorm.online
**Erstatter ikke** `CODEX-ROADMAP-4-SITES.md` (målinger, faser, gates) — denne fil tilføjer (1) Codex CLI-opsætning mod Novamira og (2) en kørselsmodel hvor Codex selv udfører live-ændringer uden at vente, med sikkerhedsnet i stedet for spørgsmål.

Ejerens instruktion 17/12: *"Ændringer skal bare laves og testes. Ikke vente"* + *"komplet autonomt roadmap med live ændringer … inkl. Codex CLI til alle 4 websites via Novamira"*. Det er den løbende autorisation til [A-live]-batcherne nedenfor. Den dækker IKKE punkterne i §7 (hårde grænser).

## 0. RETTELSE efter batch-1-undersøgelse (17/12, read-only mod live)

`consent_check.js` kørte fra en server-IP **uden for EU** og gav derfor falske brud på Brygguiden og Steamgears. Målt i den serverede HTML + Novamira (read-only):
- **brygguiden.dk og steamgears.eu har allerede Google Consent Mode v2:** `gtag('consent','default',{ad_storage:'denied',analytics_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',region:[AT…DK…SE…GB…CH…]})` + Complianz sender `consent update`. Site Kit consent mode `enabled=true`, DK/EØS/UK/CH på regionlisten. → **BG-L5 og SG-L1 = ingen ændring nødvendig** (kun verifikation fra EU-IP, jf. §8).
- **photonsleep.com og warpstorm.online mangler consent mode og banner** (ingen `gtag('consent','default')`; GTM-WQ6Q89CT hhv. GTM-TJRRTLMH og GA ugated). → **PS-L2 og WS-L3 er de reelle consent-batches.**
- **Blokering:** Codex/Claude har her ingen Novamira-forbindelse til photonsleep.com; Warpstorm kan kun nås via Royal MCP, hvis valgmuligheder ikke tillader `googlesitekit_consent_mode` (skal tilføjes under Royal MCP → Safety → Allowlisted plugin options). Warpstorm har intet Complianz installeret (Meow Analytics + Site Kit kører).
- `consent_check.js` skal ændres til at skelne: (a) tag-kald før samtykke OG (b) om `gtag('consent','default')` med `denied` + region findes. Kun (a) uden (b) = brud.

---

## 1. Codex CLI → Novamira (alle 4 sites)

Novamira er WordPress-MCP-endpointet på hvert site: `https://<domæne>/wp-json/mcp/novamira` (Application Password-klienter). Codex taler MCP; ét server-entry pr. site.

### 1.1 Engangsopsætning [E] (≈5 min pr. site, kan ikke automatiseres)
1. WP-admin → Brugere → Din profil → **Application Passwords** → navn `codex-cli` → kopiér adgangskoden.
2. Gem som miljøvariabler på den maskine Codex kører på (aldrig i Git, aldrig i `config.toml`):
   ```
   export NOVA_BRYG_AUTH="$(printf 'BRUGER:APPPASS' | base64 -w0)"
   export NOVA_PHOTON_AUTH=…  export NOVA_STEAM_AUTH=…  export NOVA_WARP_AUTH=…
   ```
   Brug en dedikeret redaktør/administrator-bruger til Codex (ikke dit hovedlogin), så handlinger kan spores og tilbagekaldes.
3. Brygguiden: brug ikke det gamle private brugernavn; skriv som "Kaffeguiden Redaktionen".

### 1.2 `~/.codex/config.toml` (skabelon — ingen secrets)
Codex' syntaks for HTTP-MCP varierer med version → **verificér med `codex mcp add --help` først**; vælg A hvis den understøtter `url` + header-env, ellers B.
```toml
# A) native HTTP MCP
[mcp_servers.novamira_brygguiden]
url = "https://brygguiden.dk/wp-json/mcp/novamira"
http_headers = { "Authorization" = "Basic ${NOVA_BRYG_AUTH}" }   # ellers: env_http_headers

# B) via mcp-remote (stdio-bro)
[mcp_servers.novamira_brygguiden]
command = "npx"
args = ["-y","mcp-remote","https://brygguiden.dk/wp-json/mcp/novamira",
        "--header","Authorization: Basic ${NOVA_BRYG_AUTH}"]
```
Gentag for `novamira_photonsleep` (photonsleep.com), `novamira_steamgears` (steamgears.eu), `novamira_warpstorm` (warpstorm.online). Warpstorm har desuden Royal MCP (`warp`) — brug Novamira som standard; Royal MCP kun til funktioner Novamira mangler.

### 1.3 Røgtest (skal bestå før noget live) [A]
For hvert site, i rækkefølge: `codex mcp list` → server vises · `mcp-adapter-discover-abilities` returnerer abilities · læsekald (hent 1 post + `wp_get_site_info`) · **skriv-test på en kladde** (opret privat testkladde "codex-smoketest", læs den, slet den) · bekræft revision/undo findes (`mcp_list_changes`/revisions). Gem resultatet i `docs/novamira-smoketest.md` (uden secrets). Fejler et site → fortsæt med de andre; site'et markeres `LIVE-BLOKERET` i checkpoint, og dets [A-live]-batcher springes over.

### 1.4 `AGENTS.md`-tillæg pr. repo (committes af Codex i første kørsel)
- Hvilket Novamira-server-navn der hører til repoet, og at KUN den må bruges (krydssite-skrivning forbudt).
- Hårde grænser fra §7.
- Kommandoen til baseline: `python3 tools/live_baseline.py <domæne> --out docs/baselines/<dato>`.
Brug eksisterende `AGENTS.md` — tilføj kun en sektion; slet ikke eksisterende regler.

---

## 2. Live-kørselsmodel (erstatter "vent på ja")

Hver live-ændring kører som **batch** med dette skema. Ingen spørgsmål undervejs; sikkerhedsnettet er teknisk.

```
1. FØR   : tools/live_baseline.py + quality_gate.py + consent_check.js → docs/baselines/<batch>-before.json
2. SNAP  : eksportér berørte posts/options/meta til docs/rollback/<batch>/ (id, før-indhold, før-meta). Tjek at Novamira-revision findes.
3. APPLY : max 10 poster pr. batch via Novamira. Nye/ændrede indholdsposter skrives som kladde → derefter publiceres KUN hvis gate (§3) er bestået for netop den post.
4. VERIFY: samme tre værktøjer igen → -after.json; diff.
5. GATE  : ingen forværring på nogen målt dimension (blocking-tal, 404-links, consent-brud, gate-bestået-antal, HTTP-status på sitemap-URL'er). Ellers:
6. ROLLBACK: gendan fra docs/rollback/<batch>/ (revision/undo), re-mål, skriv checkpoint status=rolled-back + årsag, gå til næste batch.
7. LOG   : checkpoint-blok (jf. ROADMAP-4-SITES §0) + commit af rollback-filer og målinger.
```
Rate: højst 1 live-batch pr. site pr. 30 min; efter hver batch ventetid til cache er purged (W3TC/Rank Math cache) og målingen er stabil. Brug `purge`-værktøj kun for berørte URL'er.

---

## 3. Publicerings-gate (kladde → live uden menneske)
En post må publiceres af Codex KUN hvis alle er sande (ellers forbliver den kladde og går i `OWNER-TODO.md`):
- `quality_gate.py`: ≥ 600 ord (guides/anmeldelser), ingen skabelonfraser, ingen gentagne afsnit, ≥ 2 H2/H3.
- Alle påstande har kilde; ingen opfundne tests/priser/anmeldelser (jf. AGENTS.md pr. site).
- Affiliate: kun `/go/`-links der returnerer 3xx fra målingen; `rel="sponsored nofollow"` + disclosure.
- Forfatter: "Kaffeguiden Redaktionen" (Brygguiden) / sitets eksisterende redaktionelle byline.
- Rank Math-felter (titel/meta/fokussøgeord) sat; unik titel; canonical rigtig.
- PhotonSleep: ingen sundhedspåstande uden peer-reviewed kilde (PubMed/DOI-link i teksten).
- Warpstorm: ingen GW-navne/logoer/billeder i shop/tabeller; `_warpstorm_disable_ads=1` på alle 40K-poster.
Opdateringer af **eksisterende** live-poster (udvidelse, fjern skabelonlinje, ret link) følger samme gate og rulles tilbage ved forværring.

---

## 4. Batches pr. site (rækkefølge = udførelsesrækkefølge)

### 4.1 Brygguiden.dk
| Batch | Live-ændring (via Novamira) | Måles |
|---|---|---|
| BG-L1 | Fjern skabelonlinjen "ikke testet … anbefaler ingen" fra 18 sider (erstat med ærlig metodeboks: hvad der er/ikke er testet, ingen opfundne tests) | 0 forekomster |
| BG-L2 | 5 mål-URL'er der er 404 (`arabica-vs-robusta`, `afkalkning-af-kaffemaskine`, `kaffens-formaling`, `hvorfor-smager-kaffe-sur-eller-bitter`, `kaffeabonnement-sammenligner`): publicér fra repo-kladder hvis gate bestået; ellers 301 til nærmeste eksisterende side | 29/29 mål-URL'er 200 |
| BG-L3 | Udvid de 7 buyer-guides (263–363 ord) og 16 daglige poster (400–500 ord) til ≥ 600 med reel værdi; kan ikke udvides ærligt → `noindex` + fjern fra sitemap (aldrig slet) | 0 indekserbare poster < 600 |
| BG-L4 | Utility-sider: `/kontakt/` (83→≥150 ord m. formål/svartid), `/om-kaffeguiden/`, `/privatlivspolitik/` (ret `/go/`-oplysning) | gate: 0 sider med fund |
| BG-L5 | Samtykke: Site Kit + Complianz → consent mode, gate GTM/gtag/AdSense bag kategori-samtykke; verificér med `consent_check.js` | `BESTAAR` |
| BG-L6 | Pause Indholdsmaskinen/Autopilot-dagsposter via CC til gate er grøn (CC-indstilling, ikke sletning) | ingen nye poster < 600 |
Afslut: `OWNER-TODO.md` → "anmod om ny AdSense-gennemgang" [E].

### 4.2 PhotonSleep.com
| Batch | Live-ændring | Måles |
|---|---|---|
| PS-L1 | 8 døde `/go/`-slugs (`amazon-sleep, bon-charge, eight-sleep, higherdose-sauna, hooga-panel, loop-sleep, mito-red-light, oura-ring`): hvis ægte affiliate-URL findes i repo/CC/Pretty Links-eksport → opret; ellers fjern linket, behold produktnavn som ren tekst + marker i `OWNER-TODO.md` | 0 `/go/` = 404 |
| PS-L2 | Samtykke: GTM `GTM-WQ6Q89CT` + gtag bag samtykke; installér/aktivér CMP (Complianz, gratis) med banner; AdSense-script forbliver gated | `BESTAAR` |
| PS-L3 | 10 poster < 400 ord (13/12-serien): udvid til ≥ 900 m. kilder, ellers `noindex` | 0 poster < 600 indekserbare |
| PS-L4 | Sundhedspåstande: claim-audit; fjern/ret hver påstand uden peer-reviewed kilde; tilføj disclaimer | claim-tabel 100 % |
| PS-L5 | Schema på 11 sider; canonical på 4 kategoriarkiver; ret docs-tal (26 posts/7 sider) | baseline 0 blocking |
| PS-L6 | Legal-sider (`/contact`, `/about`, `/affiliate-disclosure`, `/privacy-policy` 54–94 ord): komplet, sandfærdigt indhold | gate OK |

### 4.3 Steamgears.eu
| Batch | Live-ændring | Måles |
|---|---|---|
| SG-L1 | Samtykke: Complianz-kategorier gater gtag/AdSense/doubleclick (banner findes, men fyrer før samtykke) | `BESTAAR` |
| SG-L2 | 12 poster < 600 ord og 242-ords-lignende tynde poster: udvid eller `noindex`; 36 poster ≥ 1500 ord = skabelon | gate ≥ 95 % |
| SG-L3 | Fase 3: 20 kladder #2399–#2418 → gate; bestået = publicér, ellers kladde | kladder behandlet 20/20 |
| SG-L4 | Pretty Links + disclosure-infrastruktur (`/go/`), kun hvor ægte affiliate-URL findes; ellers ingen links | 0 links uden disclosure |
| SG-L5 | Tynde sider (`/journal/` 0 ord, `/opt-out-preferences/`, `/forum/`, `/about-steamgears/`, `/contact/`): udfyld eller `noindex` | 0 tomme sider |
| SG-L6 | `projektstatus.py` kun med målte tal; commit-beskeder med Modul/Før/Efter/Δ/Grundlag (repoets værn) | CI grøn |

### 4.4 Warpstorm.online
| Batch | Live-ændring | Måles |
|---|---|---|
| WS-L1 | GW-IP-audit på 61 URL'er; fjern/erstat GW-navne/logoer/billeder i shop/tabeller | 0 fund |
| WS-L2 | Annonce-eksklusion: `_warpstorm_disable_ads=1` på ALLE 40K-poster; Site Kit-loader må ikke ramme dem | `consent_check`/netværkstest: 0 annoncekald på 40K-sider |
| WS-L3 | Samtykke: installér Complianz (gratis) + banner; gate gtag/AdSense; ret `/privacy-policy-2/` 404 → korrekt sti + links | `BESTAAR` |
| WS-L4 | Oprydning 3 poster (215–217) + 17 kladder (231–257): gate → publicér/udvid; forældede arkiveres (status `draft` + arkivtag, aldrig slet) | opgørelse |
| WS-L5 | Hubs/kategorier/legal < 300 ord (28 sider): udvid hubs med ægte introduktion, `noindex` tynde arkiver | 0 sider < 150 ord indekserbare |
| WS-L6 | 15 poster < 400 ord: udvid til ≥ 900 eller `noindex` | gate ≥ 95 % |
| WS-L7 | Affiliate: 34 produkter fra `deploy/release1-gear-sections.json` via `/go/` (kun hobbyudstyr, ikke GW-varer), disclosure | 0 brudte |
RUNBOOK: kirurgisk deploy pr. `deploy/RUNBOOK.md`; aldrig hele repo live.

---

## 5. Rækkefølge og parallelisme
1. Dag 0: §1.3 røgtest alle 4 → baseline-før for alle.
2. **Pr. site sekventielt, sites parallelt.** Rækkefølge inden for site: consent-batch (X-A) → tekniske/links → indhold.
3. Prioritet hvis tid mangler: BG-L1/L3 → PS-L1 → WS-L1/L2 → consent på alle → resten.
4. Efter sidste batch: kør baseline + gate + consent igen på alle fire; skriv `docs/STATUS.md` (kort, dansk) med før/efter-tal.

## 6. "Færdig" (live-verificeret)
Pr. site: `live_baseline.py` exit 0 · `consent_check.js` BESTAAR (testet også fra EU-IP, jf. forbehold) · `quality_gate.py` ≥ 95 % af poster, 100 % af sider der viser annoncer · 0 brudte `/go/` · alle [E] i `OWNER-TODO.md` med 2-minutters-trin. Rapporter kun `verificeret/total` med afgrænset scope.

## 7. Hårde grænser (gælder også med fuld autonomi)
- **Aldrig** deaktivér, slet eller konfigurér Novamira om; aldrig rør brugere/roller/application passwords (undtagen `codex-cli`-brugerens egen).
- **Aldrig** slet indhold, medier eller historik — arkivér (draft/noindex + tidsstemplet note). Sletning kun af egne `codex-smoketest`-kladder.
- **Aldrig** opfind tests, priser, anmeldelser, forfatterprofiler, studier, affiliate-URL'er eller sporings-ID'er.
- **Aldrig** ændr DNS, hosting, betalinger, WooCommerce/Stripe/Gelato, AdSense-konto/ads.txt-ID eller tag-ejerskab (GTM/GA-konti) — kun site-side gating.
- **Aldrig** AdSense/annoncer på Warpstorm 40K-indhold. **Aldrig** GW-materiale.
- **Aldrig** MWAPI; kun OpenRouter `:free`. Ingen betalte tjenester/nye konti.
- **Aldrig** secrets i Git, logs, config.toml eller eksempler.
- **Aldrig** bulk > 10 poster/batch, krydssite-skrivning, eller force-push/rewrite af delt historik.
- Forværring på en målt dimension = automatisk rollback (§2 trin 6), ikke "prøv igen uændret".
- AdSense-ansøgning/gen-gennemgang, GSC-brugeradgang, affiliate-konti, Pinterest-scopes: altid [E].

## 8. Ikke verificeret
Codex CLI's præcise MCP-konfigurationssyntaks i den installerede version (verificeres med `codex mcp add --help` — §1.2), hvilke Novamira-abilities der er slået til pr. site, om Novamira kan oprette/slette Pretty Links og styre Complianz-indstillinger (røgtest §1.3 afgør), samtykkebrud fra EU-IP.
