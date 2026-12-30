# CODEX-ROADMAP-4-SITES — autonom køreplan til "færdig"

**Dato:** 17. dec 2026 · **Sites:** brygguiden.dk · photonsleep.com · steamgears.eu · warpstorm.online
**Bygger på:** `CODEX-ARBEJDSPLAN.md` (v2 — detaljerede faser B0/B-LV/B1–B5 og S0–S5 for de to første sites gælder stadig og refereres her som "se Plan v2"). Denne fil tilføjer steamgears + warpstorm, de fælles spor og selve autonomi-/exit-reglerne.
**Måleværktøj:** `CODEX-live_baseline.py` → kopiér til hvert repo som `tools/live_baseline.py` (X-1). Read-only, stdlib.

---

## 0. Autonomi-regler (gælder alt)

Roller: **[A]** Codex alene i repo/lokalt · **[A-live]** Codex via Novamira/CC/Royal MCP, KUN efter ejerens "ja" pr. batch · **[E]** kun ejeren.

1. Kør [A]-opgaver uden at spørge. Stop aldrig for at bede om lov til at fortsætte.
2. Alt live er **kladde først**. Intet udgives, ingen live-ændring uden "ja" for den konkrete batch. Foreslå batchen som én liste (URL, før/efter, rollback).
3. [E]-punkter samles i ÉN fil `OWNER-TODO.md` pr. site (opgave, hvorfor, 2-minutters-trin, hvad Codex gør bagefter). Bloker aldrig på dem; fortsæt næste uafhængige punkt.
4. Ingen opfundne tests, priser, studier, anmeldelser, forfattere eller tal. Sundhedspåstande (PhotonSleep) kræver peer-reviewed kilde med link; ellers fjern påstanden.
5. Kun OpenRouter `:free` til AI. Aldrig MWAPI. Ingen betalte tjenester, ingen nye konti.
6. Aldrig slet historik: arkivér med tidsstempel. Ingen force-push. Ingen secrets i Git/logs. Rør aldrig Novamira (må ikke deaktiveres/ændres).
7. Live-skrivning kun via Novamira/CC/Royal MCP — aldrig FTP. Warpstorm: kirurgisk deploy efter `deploy/RUNBOOK.md`, aldrig hele repo.
8. Brygguiden: aldrig det gamle private brugernavn som forfatter → "Kaffeguiden Redaktionen".
9. Warpstorm: ingen GW-navne/logoer/billeder i shop/tabeller; **ingen AdSense på 40K-indhold** (`_warpstorm_disable_ads=1`).
10. Én branch pr. repo (`claude/focused-dirac-gjsf1x` el. Codex' egen), små commits, push løbende, draft-PR. Aldrig merge på rød/uverificeret CI.
11. Fejler et trin: undersøg, dokumentér præcis årsag, gentag ikke uændret, gå videre.

### Checkpoint-format (skrives efter hver fase til `docs/CHECKPOINT.md` i repoet)
```
## <site> · <fase-id> · <dato tid>
status: done|partial|blocked
evidens: <baseline-json-sti, test-output, commit-hash>
måling: før → efter (tal fra live_baseline.py, ikke skøn)
live-ændret: ja/nej (batch-id + ejerens ja)
blokering: <årsag + hvem>
næste: <fase-id>
```

### "Færdig" pr. site = alle sande samtidig
1. `live_baseline.py` kører med exit 0 (ingen blocking findings) på produktionen.
2. Alle [A-live]-batcher er godkendt, udført og re-målt LIVE (ikke kun i repo).
3. Alle [E]-punkter er enten udført eller ligger i `OWNER-TODO.md` med klar instruktion, og intet [A] afhænger af dem.
4. Consent-bevis (spor X-A) består i rigtig browser.
5. Procent rapporteres kun som `verificeret/total` med afgrænset scope.

---

## 1. Målt udgangspunkt (17. dec, read-only)

| Site | URLs (sitemap) | Posts/Pages | Medianord (posts) | Poster <400 ord | Særligt |
|---|---|---|---|---|---|
| brygguiden.dk | 94 (alle 200) | 78 / 25 | 845 | 11 (31 <600) | AdSense-afvisning "Low value content" 17/12; skabelonlinje "ikke testet/anbefaler ingen" på 18 sider; 5 mål-URL'er 404; 35 `/go/` OK (307 → Partner-Ads) |
| photonsleep.com | 37 (alle 200) | 26 / 7 | 1028 | 10 | **8 `/go/`-slugs = 404 på 10 sider**; GTM+gtag ugated, ingen banner; 11 sider uden schema |
| steamgears.eu | 90 (alle 200) | 113 / 24 | 1304 | 5 (12 <600) | 0 `/go/`; relaunch 4/6 faser (66,7 %); 20 kladder #2399–#2418; Awin/Amazon/GSC/Pinterest = ejer |
| warpstorm.online | 61 (alle 200) | 39 / 11 | 804 | 15 (28 sider <300 ord inkl. hubs/legal) | 0 `/go/`; gtag+AdSense ugated i HTML; ingen CMP valgt; 17 kladder (231–257) + 3 poster (215–217) til oprydning; `site:` viser intet |

Forbehold: "ugated" er en statisk HTML-heuristik; kun Playwright-test (X-A) afgør om samtykke faktisk brydes. Ordtal fra REST `content.rendered` (uden script/style); sidetal fra scrape kan afvige ±5 %.

**Tværgående risiko:** alle fire sites deler `ads.txt` publisher-ID `pub-3051998776166018`. AdSense-afvisningen på Brygguiden kan være kontoniveau → de tre øvrige skal opfylde samme kvalitetsgate FØR ansøgning/gen-ansøgning (X-B).

---

## 2. Fælles spor (kør først / parallelt)

### X-1 Værktøj [A]
- Kopiér `live_baseline.py` → `tools/live_baseline.py` i alle 4 repoer; dokumentér i README. Gem baseline-JSON pr. kørsel i `docs/baselines/<dato>.json` (ingen secrets; `/go/`-ID'er er redacted af scriptet).
- Exit-gate: scriptet bruges som sidste trin i hver fase.

### X-A Consent-bevis (alle 4) [A] → fix [A-live]
1. Playwright-script `tools/consent_check.py`: åbn forside + 1 artikel pr. site med frisk context. Registrér netværkskald til `googletagmanager.com`, `google-analytics.com`, `pagead2.googlesyndication.com`, `doubleclick.net` **før** og **efter** afvis/accepter. Gem HAR-uddrag + tabel.
2. Resultat pr. site: består (intet før samtykke) / fejler. Fejler → forslag (Site Kit consent mode v2 + Complianz kategori-gating, ikke manuel tag), som [A-live]-batch.
3. PhotonSleep: GTM-container `GTM-WQ6Q89CT` ejer ukendt → [E] bekræft; indtil da ingen ændring af GTM.
4. Warpstorm: CMP ikke valgt ([E] valg: Complianz gratis anbefales); privacy-slug `/privacy-policy-2/` er 404 → ret links [A-live].
5. Opdatér privatlivspolitik/cookiepolitik så de matcher målt virkelighed (kun faktisk målte cookies).

### X-B Fælles AdSense-kvalitetsgate (alle 4) [A]
Skriv `tools/quality_gate.py` (bygger på baseline-JSON). Side består kun hvis:
- ≥ 600 ord brødtekst (utility-sider/legal undtaget og markeret), unik titel + meta, ≥ 1 egen kilde/eksempel, ingen skabelonlinjer fra blacklist ("ikke testet … anbefaler ingen", "In this article we will …", dubletafsnit),
- forfatter/ekspertise-blok med ægte, ikke opfundet info; kilder linket hvor krævet,
- ingen thin affiliate-sider (produktliste uden egen vurdering),
- annoncer ikke placeret på sider der fejler gaten.
Gaten kører på alle poster; rapport `docs/quality/<site>.md` med bestået/fejlet pr. URL. **Ingen site (re)ansøger om AdSense før eget gate-resultat er 100 % bestået for de sider der skal vise annoncer.**

### X-C Redirect/affiliate-hygiejne [A] + [A-live]
- Pr. site: liste over alle `/go/` + status (scriptet). 404/410 → fix eller fjern linket (udskift med ulænket tekst indtil ægte affiliate-URL findes).
- `rel="sponsored nofollow"` + synlig reklameoplysning på alle sider med affiliate.

### X-D Søgning/indeks [A] + [E]
- Sitemap-validering, canonical, noindex-liste pr. site. Brug OpenSEO/GSC-MCP til URL-inspektion hvor adgang findes; ellers [E] "tilføj Codex/Claude som GSC-bruger".
- Midlertidig `noindex` på tynde sider **kun** efter ejerens ja (B-LV/W-LV).

### X-E Rapportering [A]
Ugentlig `docs/STATUS.md` pr. site fra baseline-diff: ord/sider/links/consent/gate. Kort dansk, mobilvenlig.

---

## 3. Brygguiden.dk
Følg **Plan v2: B0 → B-LV (P0) → B1 → B2 → B3 → B4 → B5.** Opsummering af rækkefølge og exit:

| Fase | Indhold | Exit (målt) |
|---|---|---|
| B0 | Afstem repo↔live (64 drafts / 44 live / 20 ikke live), brand Kaffeguiden vs Brygguiden ([E]-valg) | afstemningstabel committed |
| **B-LV** | Low-value-content: fjern skabelonlinjen (18 sider), udvid/konsolider 30 poster <600 ord (16 daglige 400–500 ord, 7 buyer guides 263–363), `noindex`/301-konsolider rest, udvid utility-sider (/kontakt 86 ord, home 197), ægte testbeviser eller fjern "testet"-påstande | 0 poster <600 ord indekserbare; 0 skabelonlinjer; gate X-B 100 % |
| B1 | Consent (se X-A) | Playwright består |
| B2 | GSC/CC/keywords: 5 404-mål-URL'er oprettes eller 301; /kaffeabonnement-sammenligner/ | 29/29 keyword-mål 200 |
| B3 | Affiliate-kontrol (35 `/go/` OK; docs: ThirstyAffiliates → Pretty Links) | 0 brudte, disclosure overalt |
| B4 | Teknik (schema på 19 uden billeder, billeder alt-tekst) | baseline 0 blocking |
| B5 | Distribution + dag-90-måling | i ejerens hænder efter gen-ansøgning |

**[E]:** gen-ansøg AdSense (anmod om ny gennemgang) kun når B-LV + B1 er live-verificeret; stop Indholdsmaskinen/Autopilot-dagsposter (<500 ord) indtil gate er på plads (pause-nøgle i CC).

---

## 4. PhotonSleep.com
Følg **Plan v2: S0 → S1–S5.**

| Fase | Indhold | Exit |
|---|---|---|
| **S0 (P0)** | 8 døde `/go/`-slugs (`amazon-sleep, bon-charge, eight-sleep, higherdose-sauna, hooga-panel, loop-sleep, mito-red-light, oura-ring`) på 10 sider: opret i Pretty Links KUN hvis ejeren leverer ægte affiliate-URL ([E]); ellers fjern link, behold produktnavn som tekst | `live_baseline`: 0 broken `/go/` |
| S1 | Consent: GTM+gtag ugated → X-A; Impact ownership-meta bevares; AdSense-script er allerede cmplz-gated (korrekt) | Playwright består |
| S2 | 10 posts <400 ord (13/12-serien, 275–303 ord) → udvid til ≥ 900 med kilder, ellers noindex | 0 posts <600 |
| S3 | Sundhedspåstande: hver påstand → peer-reviewed kilde (PubMed-link) eller fjern; ingen medicinske løfter; disclaimer | claim-audit-tabel 100 % |
| S4 | Schema (11 sider), canonical på 4 kategoriarkiver (genverificér), docs-tal (26/7, ikke 16) | baseline 0 blocking |
| S5 | Affiliate-programmer ([E]: Impact/Amazon), AdSense først efter X-B | owner-todo |

---

## 5. Steamgears.eu
Kilde: `docs/projektstatus.md` (relaunch 4/6 = 66,7 %, må ikke omdøbes uden `projektstatus.py`), plugin-ROADMAP. WooCommerce/shop fjernet 2/12.

| Fase | Indhold | Rolle | Exit |
|---|---|---|---|
| SG0 | Afstem docs↔live (plugin-version 7.120.9 vs. live, Autopilot 401-problemer, MWAPI fjernet → OpenRouter `:free`) | [A] | afstemningsnote |
| SG1 | Consent: gtag+AdSense ugated (Complianz findes) → X-A | [A]→[A-live] | Playwright består |
| SG2 | Kvalitetsgate X-B på 113 posts; 12 posts <600 ord forbedres/konsolideres; 36 posts ≥1500 som reference for skabelon | [A] + [A-live] | gate 100 % |
| SG3 | **Fase 3 monetisering:** 20 kladder #2399–#2418 gennemgå mod gate; tilføj `/go/`-infrastruktur (Pretty Links) + disclosure; AdSense-placering kun på bestået indhold | [A] + [A-live] | kladder gate-bestået; 0 uden disclosure |
| SG4 | **Fase 4 Pinterest:** kladde-kø via Autopilot; scopes `boards:write/pins:write` kræver [E] | [E] + [A] | owner-todo |
| SG5 | **Fase 5/6 afslutning:** `projektstatus.py` opdateres kun med målte procenter | [A] | 6/6 verificeret eller blokeringer dokumenteret |
| SG6 | CC/GSC-forbindelse ([E]: GSC-bruger, Awin/Amazon-konti, S5 sandbox/DKIM/DMARC) | [E] | owner-todo |

Procentrapportering følger AGENTS.md §1–2 (verificeret/total, afgrænset scope).

---

## 6. Warpstorm.online
Kilde: `AGENTS.md`, `docs/ROADMAP.md`, `articles/00-status.md`, `deploy/RUNBOOK.md`. **GW-IP er hård grænse.**

| Fase | Indhold | Rolle | Exit |
|---|---|---|---|
| W0 | Oprydning: 3 poster (215–217) og 17 kladder (231–257) klassificér (udgiv-klar / udvid / slet-forslag). Intet slettes uden ja; arkivér | [A] + [A-live] | opgørelse + batch |
| W1 | **GW-IP-audit:** scan alle 61 URLs for GW-navne/logoer/billeder i shop/tabeller/affiliate; 41 sider med disclaimer-boilerplate: bevar, men sikr ikke 40K-annoncer | [A] | 0 overtrædelser |
| W2 | **Annonce-eksklusion:** verificér Site Kit-loader ikke viser annoncer på 40K-indhold (`_warpstorm_disable_ads=1` på 19–23 + øvrige 40K-sider); AdSense-plugins (v1.4.1/Setup v2.1.0) venter på manuel upload [E] | [A] + [E] | Playwright: 0 annoncekald på 40K-sider |
| W3 | Consent: ingen CMP → [E] vælg Complianz; derefter X-A; ret `/privacy-policy-2/` 404 | [E] + [A-live] | Playwright består |
| W4 | Indholdskvalitet: 28 sider <300 ord (hubs/kategorier/legal): udvid hubs med ægte intro/oversigt eller noindex tynde arkiver; 15 posts <400 ord udvid | [A] + [A-live] | X-B bestået på posts |
| W5 | Affiliate: 34 produkter i `deploy/release1-gear-sections.json` → `/go/` + disclosure (hobbyudstyr, **ikke** GW-varer); Amazon/Wayland-konti [E] | [A] + [E] | 0 brudte, disclosure |
| W6 | Indeksering: `site:` viser intet → GSC URL-inspektion ([E] GSC-adgang), sitemap indsendt | [E] + [A] | indekseret-tal målt |
| W7 | Wave-6-artikler allerede live; planlæg næste bølge som kladder i RUNBOOK-format | [A] | kladder klar |

Bemærk (ansvarsfraskrivelse i docs): GW's IP-politik nævner annonceindtægt eksplicit — AdSense på Warpstorm er ejerens bevidste valg og kun ikke-40K; revurdér politikken [E] før ansøgning.

---

## 7. Rækkefølge (afhængigheder)

```
Uge 1:  X-1 → B0, S0, SG0, W0, W1 (alle [A], parallelt)
        X-A (consent-måling alle 4) → batch-forslag til ejerens ja
Uge 1-2: B-LV (P0)  ∥  S2/S3  ∥  SG2  ∥  W4     ← X-B gate bygget først
Uge 2:  B1/S1/SG1/W3 consent-fix live (efter ja) → re-måling
Uge 2-3: B2–B4, S4, SG3, W5, W2
Uge 3:  X-D indeks, SG4/SG5, W6/W7
Slut:   baseline + gate + consent grønt på alle → OWNER-TODO leveres → ejer gen-ansøger AdSense
```
Prioritet hvis tid mangler: (1) B-LV, (2) S0, (3) X-A consent, (4) W1/W2 (GW-risiko), (5) resten.

---

## 8. Åbne spørgsmål til ejeren (blokerer ikke Codex)
1. Brand: Kaffeguiden eller Brygguiden?
2. PhotonSleep: ægte affiliate-URL'er til de 8 links, eller fjern midlertidigt?
3. Er fælles AdSense-publisher-ID tilsigtet, og gælder afvisningen hele kontoen? (Hvad står der præcist i mailen — eksempel-URL'er?)
4. Hvem ejer `GTM-WQ6Q89CT`?
5. Har Codex Novamira-session/WP-CLI (ellers er alle [A-live] kun forslag)?
6. Må Indholdsmaskinen/Autopilot pauses, og må de ~16 korte Brygguiden-poster midlertidigt sættes `noindex`?
7. Warpstorm: CMP-valg (Complianz?) og fortsat AdSense trods GW-politik?

## 9. Ikke verificeret
Consent-brud (kun HTML-heuristik indtil X-A kører), om AdSense-afvisningen er kontoniveau, rigtig GSC-indeksstatus, plugin-versioner live for steamgears/warpstorm, ordtal ±5 % (to målemetoder).
