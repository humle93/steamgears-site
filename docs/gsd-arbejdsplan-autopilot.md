# Arbejdsplan: Steamgears Autopilot med GSD

Status 10. december 2026. Grundlag: pluginets roadmap, [projektstatus](projektstatus.md) og `projektstatus.json`. Plugin-kilden på `main` er **7.115.1** (**99,8 %**, `47,44 af 47,55 d`). Nedenfor står den oprindelige plan fra 3/12 fulgt af den målte status pr. 10/12.

1. **Driftsstatus:** Aflæs aktiv pluginversion, site, kø, kanalforbindelser, API-rettigheder, scheduler og fejl uden at udskrive nøgler. Sammenhold med kode og releasepakke. Dokumentér ukendte forhold.
2. **Luk byggede opgaver:** Verificér P32 (billedvalg), P34 (genoptagelse af fejlede opslag), P33 (søgeord fra plugin til Command Center) og P31 (stop ved kreditfejl). Dokumentér tests og blokeringer. Roadmap angiver, at live-verifikation udestår.
3. **Direkte sociale udgivelser:** Kortlæg platforme, konti, scopes, tokenfornyelse og krav. Test kladde, planlægning, udgivelse, fejl og genforsøg uden dubletter. Bekræft faktisk publicering for hver kanal når konto og indhold er klar.
4. **Funktioner og SEO:** Kortlæg menupunkter, handlinger og API-ruter; test rettigheder, validering samt succes- og fejlsvar. Gennemgå SEO-kontroller mod reelle sider, herunder indeksering, metadata, billeder og links. Ret fejl med relevante regressionstests.
5. **Navigation og brugerflade:** Følg brugerens vej fra indhold til kanal og resultat. Saml beslægtede funktioner, navngiv menuer efter handlingen, ryd op i ikoner og vis tydelig status, næste skridt og fejl. Kontrollér desktop, mobil, tastatur og tilgængelige navne.
6. **Aflevering og drift:** Kør relevante tests og release-værn; dokumentér version, ændringer, målt live-status og blokeringer. Verificér opdaterings- og rollbackvejen før eventuel installation. Opdatér roadmap og beregnet projektstatus efter dokumenteret arbejde.

For hver fase: afgræns mål og acceptkriterier, undersøg eksisterende kode og data, lav små ændringer, kør relevante tests og verificér resultatet. GSD-skills kan bruges i en ny Codex-session; repoets `AGENTS.md` gælder fortsat. Ingen live-funktion regnes som verificeret uden faktisk måling.

Kilder: [pluginets roadmap](../plugins/steamgears-autopilot/ROADMAP.md), [projektstatus](projektstatus.md), [agentprofil](agent-profil.md) og [GSD Core](https://github.com/open-gsd/gsd-core).

## E2E- og driftsstatus 10. december 2026

- **Lukket via WordPress E2E (`tools/wp_*_e2e.py`):** **P31** (`wp_credit_stop_e2e.py` 18/18), **P32/P35/P11** (`wp_direct_e2e.py` 21/21 + `wp_channels_e2e.py` 14/14), **P34/P36** (`wp_health_e2e.py` 12/12), **P37** + Rank Math (`wp_rankmath_e2e.py` 15/15), **P38/P42** (`wp_key_stop_e2e.py` 26/26), **P39** + Rank Math (`wp_meta_fit_e2e.py` 18/18), **P24/P25** (`wp_pair_e2e.py` 6/6) og **P0** self-update (`wp_update_e2e.py` 18/18), samt **P33**'s site-halvdel (`wp_deploy_requests_e2e.py` 22/22, `0,19 af 0,20 d`). Se [noeglestop-og-seo-meta-e2e-2026-12-10.md](library/noeglestop-og-seo-meta-e2e-2026-12-10.md).
- **Tilbage i pluginnet (`0,11 d`):** **P9.8** (`0,05 d`) og **P33** (`0,01 d`) mod et kørende Command Center, **P40** (`0,025 d`, rigtige OpenRouter-kald) og **P41** (`0,025 d`, live klik mod CC 7.98+). Alle fire kræver ejerens miljø, API-nøgle eller live klik.
- **Direkte kanaler på live site:** Afventer fortsat ejerens Pinterest `boards:read`-scope, 5 kanal-tokens samt gyldige AI-nøgler og backup/butiksoprydning under relaunch-planens Fase 0.
