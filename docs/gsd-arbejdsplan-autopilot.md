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

## Driftsmåling 3. december 2026

- Steamgears.eu: aktiv pluginversion 7.101.0; kildekoden på main har 7.108.0. Novamira doctor og de læsende plugin-kald virker. Opdatering og efterfølgende live-verifikation er ikke udført.
- Autopilot og Full Auto er aktive i RSS-tilstand med Publer. Status oplyser 66 i kø og dagsloft 5 nået; RSS-feeds for Facebook, Instagram og Pinterest indeholder opslag. Feed-udgivelse er ikke bevis for, at et opslag er publiceret på den sociale platform.
- Direkte kanaler: 0 af 6 klar ifølge kanalstatus. Pinterest har gemt token, som udbyderen afviste 2/12 (HTTP 401), og ingen fornyelse er konfigureret; Instagram, Bluesky, Mastodon, Telegram og Facebook mangler tokens. Nye godkendelser skal til før direkte publicering kan verificeres.
- Command Center blev ifølge pluginet sidst set 1/12 kl. 11:11 og står som stale. WordPress' `sgap_cron_tick` er planlagt hvert femte minut. Verifikation af CC og andre sites udestår.
- P32–P36 og P31 kræver fortsat deres dokumenterede live-tests. Repoet oplyser, at udgivelsespakken bygges til GitHub Releases; der ligger ingen zip under `plugins/` i den kontrollerede kildekode. Undersøg aktuel release og rollback før installation.
