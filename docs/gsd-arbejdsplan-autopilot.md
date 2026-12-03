# Arbejdsplan: Steamgears Autopilot med GSD

Status 3. december 2026. Grundlag: pluginets roadmap og `projektstatus.json`. GSD er et udviklingsværktøj til Codex, ikke et WordPress-plugin. Installer fra repoets rod med `npx --yes @opengsd/gsd-core@1.24.0 --codex --local`, og genstart Codex. Dette er en selvstændig arbejdsplan, ikke en gennemført GSD-onboarding.

1. **Driftsstatus:** Aflæs aktiv pluginversion, site, kø, kanalforbindelser, API-rettigheder, scheduler og fejl uden at udskrive nøgler. Sammenhold med kode og releasepakke. Dokumentér ukendte forhold.
2. **Luk byggede opgaver:** Verificér P32 (billedvalg), P34 (genoptagelse af fejlede opslag), P33 (søgeord fra plugin til Command Center) og P31 (stop ved kreditfejl). Dokumentér tests og blokeringer. Roadmap angiver, at live-verifikation udestår.
3. **Direkte sociale udgivelser:** Kortlæg platforme, konti, scopes, tokenfornyelse og krav. Test kladde, planlægning, udgivelse, fejl og genforsøg uden dubletter. Bekræft faktisk publicering for hver kanal når konto og indhold er klar.
4. **Funktioner og SEO:** Kortlæg menupunkter, handlinger og API-ruter; test rettigheder, validering samt succes- og fejlsvar. Gennemgå SEO-kontroller mod reelle sider, herunder indeksering, metadata, billeder og links. Ret fejl med relevante regressionstests.
5. **Navigation og brugerflade:** Følg brugerens vej fra indhold til kanal og resultat. Saml beslægtede funktioner, navngiv menuer efter handlingen, ryd op i ikoner og vis tydelig status, næste skridt og fejl. Kontrollér desktop, mobil, tastatur og tilgængelige navne.
6. **Aflevering og drift:** Kør relevante tests og release-værn; dokumentér version, ændringer, målt live-status og blokeringer. Verificér opdaterings- og rollbackvejen før eventuel installation. Opdatér roadmap og beregnet projektstatus efter dokumenteret arbejde.

For hver fase: afgræns mål og acceptkriterier, undersøg eksisterende kode og data, lav små ændringer, kør relevante tests og verificér resultatet. GSD-skills kan bruges i en ny Codex-session; repoets `AGENTS.md` gælder fortsat. Ingen live-funktion regnes som verificeret uden faktisk måling.

Kilder: [pluginets roadmap](../plugins/steamgears-autopilot/ROADMAP.md), [projektstatus](projektstatus.md), [agentprofil](agent-profil.md) og [GSD Core](https://github.com/open-gsd/gsd-core).
