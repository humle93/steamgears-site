# Risici og åbne punkter

**Kortlagt:** 2026-12-11 · **Kildegrundlag:** `main` ved `a601eb0049c1ed14cc5a8f5a8b301c5732903745` · **Plugin:** `7.119.0`.

Kortet skelner mellem direkte observerede kode-/dokumentationsforhold, dokumenterede restpunkter og risici, der endnu ikke er reproduceret. Der er ikke udført en ny liveaudit eller rettet produktionskode i dette kortlægningspas.

## 1. Status og verifikation er ikke samme størrelse

Modulerne i `projektstatus.json` summerer pluginplanen til **49,56/49,85 d = 99,4 %**. Resten er **0,29 d i planens egne estimater**; det er ikke et nyt løfte om kalender- eller implementeringstid. `verified: false` kræver særskilt opmærksomhed, selv hvis `done == total`.

| Modul | Observeret rest/verifikation | Konkret manglende bevis ifølge modulets note |
| --- | --- | --- |
| P9.8 (`p98`) | 0,35/0,40 d; ikke verificeret | Faktisk prioritetsudveksling fra det kørende Command Center |
| P41 | 0,075/0,10 d; ikke verificeret | Klik fra plugin til det rigtige nøglemål i Command Center |
| P43 | 0,255/0,30 d; ikke verificeret | Nøgleguider vist på en installeret version med funktionen |
| P44 | 0,35/0,40 d; ikke verificeret | Direkte kanaler, social-kort og opsætning kontrolleret på de fire navngivne sites |
| P45 | 0,09/0,10 d; ikke verificeret | Den korrekte udbyders nøgletest vist på det installerede site |
| P33 | 0,19/0,20 d; ikke verificeret | Ét rigtigt poll gennem Command Center; sitets HTTP-halvdel har tidligere E2E-bevis |
| P46 | 1,40/1,50 d; ikke verificeret | Installation og livekontrol af adminoprydningen i 7.119.0 |
| P27 | 0,30/0,30 d, men `verified: false` | Modulnoten siger, at rigtigt AI-kald, git-skrivning og wp-admin-visning ikke er målt |

`tools/gsd_manager.py` behandler verifikationsgates; en fuldt udfyldt `done`-værdi må ikke automatisk lukke P27. Den læste [PR #91](https://github.com/humle93/steamgears-site/pull/91) er et særskilt P27-spor og er ikke indeholdt i kortets main-baseline. Dens Plugin CI var grøn, mens [Promote-værnet](https://github.com/humle93/steamgears-site/actions/runs/48671911580) var rødt på den observerede head. Kortet drager ikke en udokumenteret konklusion om årsagen til det røde job.

## 2. Bekræftet drift i beskrivelser

- `projektstatus.json` har et ældre `plugin.next`-afsnit, der siger 0,085 d tilbage, og et topfelt `plugin.total` på 41,85. De aktuelle modulers summer er 49,56/49,85 d. Brug værktøjets modulberegning frem for disse historiske fritekst-/topfelter.
- `docs/agent-profil.md` indeholder udtrykkeligt historiske målinger fra november, herunder gamle versionsnumre, antal klasser og butikstal. De må ikke genbruges som aktuelle målinger af den kørende installation.
- `includes/generator.php` har stadig kommentarer om kun én udbyder/MWAPI; den faktiske `SGAP_AI::provider()` kan vælge OpenRouter. Følg funktionerne og de aktuelle tests ved en ændring.
- Det tidligere kodekort påstod, at OpenRouter-kortet manglede sit inline-testfelt. I denne baseline har `SGAP_Keys::PROVIDERS['openrouter']` allerede `'test' => 'openrouter'`; det er derfor ikke et åbent kodefund.
- PHP-minimum er forskelligt formuleret: headeren siger 8.0, CI tester 8.0–8.5, og `AGENTS.md` siger kompatibel med 8.2+. Dette er en dokumentationskontrakt, der skal afstemmes før en ændring af understøttede runtimeversioner.

Kilder: `projektstatus.json`, `docs/agent-profil.md`, `plugins/steamgears-autopilot/steamgears-autopilot.php`, `includes/generator.php`, `includes/keys.php`, `.github/workflows/plugin-ci.yml`.

## 3. Følsomme adgangsgrænser

**CC-pairing udsteder en administrativ WordPress-adgang.** `includes/cc-pair.php` kræver administrator/nonce for at oprette koden, HTTPS for indløsning, udløb, hashkontrol og engangsforbrug. Den nye applikationsadgangskode knyttes til den administrator, der oprettede koden. Den er derfor ikke udskiftelig med en begrænset editor-/author-adgang fra `includes/ai-access.php`. Bevar HTTPS-, replay- og capabilitykontroller ved ændringer; en offentlig `/pair`-permission-callback er ikke alene en påvist autentifikationsfejl.

**“Drafts only” beskytter nye publiceringer, men ikke alle liveændringer.** `SGAP_AI_Access::draft_status()` lader allerede live indhold blive live ved redigering. OpenAPI-generatoren markerer alle operationer med `x-openai-isConsequential: false`, også oprettelse/opdatering. WordPress-capabilities og den konkrete publiceringsindstilling er den faktiske adgangsgrænse; metadataflaget garanterer ikke en godkendelsespause. Dette er observeret adfærd, ikke en konstateret uautoriseret publicering.

**Operationslæsning har en bredere capability end operationsskrivning.** `includes/operations.php` giver `edit_posts` eller `manage_options` adgang til `GET /operations/{op_id}`. `get()` returnerer det gemte resultat uden filtrering efter den bruger, der udførte operationen. Det bør vurderes mod den ønskede rollemodel, hvis loggen senere får mere følsomme resultater. Der er ikke her påvist læk af credentials; den læste log bruges til niche-/pluginresultater.

## 4. Idempotens og samtidighed: afgrænset risikopunkt

`SGAP_Operations` gemmer fuldførte resultater i én ikke-autoloadet option med **højst 100 poster og syv dages TTL**. `SGAP_Niche_Deploy::rest_niche()` og `SGAP_AdminTools::manage_plugin()` læser et tidligere fuldført resultat før arbejdet og skriver resultatet efter arbejdet.

Det giver dokumenteret sekventielt replay, men der er ikke en atomisk reservation af `op_id` før arbejdet i disse funktioner. To samtidige kald kan derfor ikke ud fra denne mekanisme alene garanteres kun at udføre arbejdet én gang. Selve optionsloggens read-modify-write har heller ikke en særskilt lås. **Dette er en kodebaseret risiko, ikke en reproduceret dobbeltudførelse i produktion.**

`plugins/tests/cc-bridge-contract.php` afprøver sekventielt replay, udløb og ringbuffer. En senere ændring af samtidighed bør måles med samtidige requests på rigtig WordPress/database. Genbrug ikke garantien fra `includes/deploy-requests.php`: det modul har sin egen `add_option`-baserede lås og har en anden skrivevej.

Resultater ældre end TTL eller udskubbet af ringbufferen bliver “unknown”. Command Center bør derfor ikke fortolke et manglende operationsresultat som bevis for, at handlingen aldrig fandt sted.

## 5. Test- og releasebegrænsninger

- Smoke-harnessen stubber WordPress, HTTP og nonce/capabilityfunktioner. Den dokumenterer ikke selv reelle logins, databasekonkurrence, browserlayout eller udbydernes liveaccept. Se `TESTING.md` for de konkrete lag.
- De 13 SQLite-E2E-scripts er ikke en del af almindelig `plugin-ci.yml`. Hjælperen downloader WordPress `latest.zip`; et historisk grønt resultat gælder den dengang målte version.
- Plugin CI's path-filter omfatter `plugins/**` og workflowfilen. Rene værktøjs-, `wordpress/`- eller dokumentationsændringer udløser ikke automatisk dette workflow, selv om nogle værktøjer understøtter pluginnet.
- `.github/workflows/natlig-push.yml` kører den brede suite **efter** statuspushet. Et rødt natligt job er ikke en pre-push-blokering; GitHub-branchregler skal vurderes særskilt fra workflowets eksistens.
- PHP er ikke kørt lokalt i dette dokumentationspas. Den grønne [v7.119.0 Plugin CI](https://github.com/humle93/steamgears-site/actions/runs/48597463637) dækker samme plugintræ som baseline, men er hverken en ny branchkørsel eller et liveinstallationsbevis.

## 6. Vedligeholdelse og kobling

`plugins/steamgears-autopilot/includes/core.php` er **2.790 linjer** og samler installation, indstillinger, tracking, kø, REST og adminflader. `includes/mcp-tools.php` er **1.328 linjer**. Sammen med eksplicitte includes, statiske klasser og globale WordPress-hooks betyder det, at en lokal ændring kan påvirke flere indgange. Det er en observeret vedligeholdelsesrisiko, ikke bevis for en aktuel funktionsfejl.

Den brede smoke-suite er værdifuld ved regressionsarbejde, men der findes ingen målt linje-/branch-coverage i repoet. Prioritér eksisterende konkrete regressionscases og HTTP-kontrakter ved ændringer; antallet af PASS-linjer alene må ikke bruges som dækningsprocent.

## 7. Afhængigheder uden for dette repo

P33 og P9.8 kræver det kørende Command Center, og kanalverifikation kræver de relevante konti/tokens. Et GitHub-push installerer ikke automatisk pluginnet på WordPress. De daterede produktionsnoter er historik, indtil version, rute og resultat er målt igen på den konkrete installation.

Miljø-/serverplanen, Forum/Reddit, Cirlas driftsvindue og relaunchens monetisering/Pinterest har egne restpunkter i `projektstatus.json`. De er ikke lukket af en kodekortlægning. Nøgler, kontogodkendelser, DNS-ændringer, publicering og aktivering af pausede moduler må ikke antages afgjort ud fra en gammel note.

**Næste tekniske afklaring:** hold main-kortet adskilt fra P27-PR'en, få den konkrete releasegate forklaret, og verificér de åbne modulers acceptkriterier på deres faktiske indgange. Kortet ændrer ingen af de eksisterende status- eller verifikationsflag.
