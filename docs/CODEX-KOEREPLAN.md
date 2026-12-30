# CODEX-KØREPLAN — 4 sites til "færdige" (opdateret 18. dec 2026)

Autoritative detaljer: `docs/CODEX-ROADMAP-LIVE.md` (batch-model, gate, grænser) og `docs/CODEX-ROADMAP-4-SITES.md` (målinger, faser). Denne fil er den korte, kørbare rækkefølge. Ved konflikt vinder repoets `AGENTS.md`.

## 0. Status nu (målt 17–18/12, read-only)
| Site | Samtykke | Sitemap | Næste |
|---|---|---|---|
| brygguiden.dk | Consent Mode v2 + Complianz: i orden | 200 | BG-L1 |
| steamgears.eu | Consent Mode v2 + Complianz: i orden | 200 | SG-L2 |
| warpstorm.online | Complianz 7.5.9 installeret 17/12 (undo-token 72 t). Consent Mode default=denied → `consent_check` BESTAAR. **Guide ikke gennemført → intet banner synligt** | 200 | WS-L1/L2, banner (ejer) |
| photonsleep.com | Intet consent mode, intet banner → FEJLER | `/sitemap_index.xml` 404 (tjek rigtig sti) | PS-L1 (PS-L2 kræver Novamira) |

Ingen indholdsændringer er lavet live endnu. Draft-PR'er: brygguiden #16, photonsleep #7, steamgears #109, warpstorm #7, command-center #195 (CI-jobs på photonsleep/command-center starter ikke = Actions/billing, ikke filfejl).

## 1. Forudsætninger (ejer — Codex må ikke gætte)
1. Application Password `codex-cli` pr. site (dedikeret redaktør/admin-bruger), i `~/.codex/novamira.env`; Codex-setup-scriptet er udleveret.
2. Warpstorm: gennemfør Complianz-guiden (region EU/UK, opt-in) i WP-admin.
3. Photonsleep: ægte affiliate-URL'er til 8 døde `/go/`-slugs, ellers ok til at fjerne links.
4. Brygguiden: brug aldrig det gamle private brugernavn; byline "Kaffeguiden Redaktionen".

## 2. Dag 0 (alle sites, 30–45 min)
1. `codex mcp list` → fire `novamira_*` servere. Mangler en: marker site `LIVE-BLOKERET`, spring dets [A-live] over, fortsæt.
2. Røgtest pr. site: discover-abilities → læs 1 post → skriv privat kladde "codex-smoketest" → læs → slet → bekræft revision/undo. Gem i `docs/novamira-smoketest.md` (ingen secrets).
3. Baseline før: `python3 tools/live_baseline.py <domæne> --out docs/baselines/2026-12-18` + `tools/quality_gate.py <domæne>` + `node tools/consent_check.js <domæne> /`.
4. Commit `docs/baselines/` + smoketest. Ét site ad gangen sekventielt; sites må køre parallelt.

## 3. Batch-løkke (pr. batch, ingen spørgsmål)
FØR-måling → snapshot til `docs/rollback/<batch>/` → APPLY (max 10 poster, kladde først) → EFTER-måling → forværring på noget tal? **rollback** + checkpoint `rolled-back` → ellers commit + checkpoint. Max 1 batch pr. site pr. 30 min; purge cache kun for berørte URL'er.

## 4. Rækkefølge (prioritet hvis tid mangler)
1. **BG-L1** fjern skabelonlinjen "ikke testet…anbefaler ingen" (18 sider) → ærlig metodeboks. *(direkte årsag til AdSense "Low value content")*
2. **BG-L2** 5 URL'er 404 (`arabica-vs-robusta`, `afkalkning-af-kaffemaskine`, `kaffens-formaling`, `hvorfor-smager-kaffe-sur-eller-bitter`, `kaffeabonnement-sammenligner`): publicér fra kladde hvis gate OK, ellers 301.
3. **BG-L3** 31 poster < 600 ord: udvid ærligt eller `noindex` + ud af sitemap (aldrig slet). **BG-L6** pause Indholdsmaskinen til gate er grøn.
4. **PS-L1** 8 døde `/go/` → ægte URL eller fjern link (OWNER-TODO).
5. **WS-L1** GW-IP-audit (61 URL'er) · **WS-L2** `_warpstorm_disable_ads=1` på alle 40K-poster · **WS-L3** ret `/privacy-policy-2/` 404, verificér banner når ejer har gennemført guiden.
6. **PS-L2** samtykke (GTM-WQ6Q89CT, GA G-ES62DNPMX1) — kræver Novamira til photonsleep.
7. **SG-L2…L6**, **BG-L4**, **PS-L3…L6**, **WS-L4…L7** (se LIVE-roadmap §4).
8. Til sidst: baseline + gate + consent på alle fire → `docs/STATUS.md` (dansk, før/efter-tal). Brygguiden: `OWNER-TODO.md` → "anmod om ny AdSense-gennemgang" [E].

## 5. Publiceringsgate (kladde → live)
≥ 600 ord (guides/anmeldelser; sider ≥ 150) · ingen skabelonfraser/gentagne afsnit · ≥ 2 H2/H3 · alle påstande med kilde, **ingen opfundne tests/priser/anmeldelser** · `/go/`-links 3xx + `rel="sponsored nofollow"` + disclosure · Rank Math-felter + unik titel + canonical · PhotonSleep: sundhedspåstande kun med peer-reviewed kilde (PubMed/DOI) · Warpstorm: ingen GW-navne/logoer/billeder. Bestået = publicér; ellers kladde + `OWNER-TODO.md`.

## 6. Hårde grænser
Ingen sletning (arkivér/noindex) · ingen opfundne data eller affiliate-URL'er · ingen ændring af DNS, hosting, betaling, AdSense-konto eller `ads.txt` (pub-3051998776166018) · ingen ændring af Novamira, brugere eller application passwords · max 10 poster pr. batch · ingen skrivning på tværs af sites (kun repoets egen `novamira_*`) · ingen force-push på delt historik · ingen secrets i Git/logs/config · kun OpenRouter `:free` til AI, aldrig MWAPI · Steamgears-commits: Modul/Før/Efter/Δ/Grundlag (ingen ændring: `Før: —`, `Efter: —`, `Δ: —`, `Grundlag: ingen ændring`) · Command Center: ændres `scripts/` skal docs ændres med.

## 7. Checkpoint-format (efter hver batch, i `docs/CHECKPOINT.md`)
`batch · site · status (done/rolled-back/blocked) · før→efter-tal · commit-hash · rollback-sti · næste batch · blokering+påkrævet ejerhandling`

## 8. Uverificeret (skal Codex ikke antage)
Samtykke er målt fra ikke-EU-IP; verificér fra EU-IP. Codex' HTTP-MCP-syntaks varierer pr. version (`codex mcp add --help`). Novamira-adgang til photonsleep.com er ikke testet. Rigtige AdSense-svar efter genindsendelse kendes ikke.
