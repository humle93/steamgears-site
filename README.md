# steamgears-site

> **Arkiveret 20/12 2026.** Ejeren har arkiveret projektet. Repoet er read-only på GitHub, og automationen er stoppet. Status står stille på **98,55 %** (271,85 af 275,85); de sidste 4,00 d er de 11 ejerposter i [`docs/roadmap.md`](docs/roadmap.md) §4d. Vil arbejdet fortsætte, skal repoet genåbnes på GitHub først.

Versionstyring for **steamgears.eu**-assets. WordPress-kernen og databasen ligger hos Simply — repoet holder
design/CSS, backup-data, dokumentation og status.

## Læs først

| Dokument | Hvad det er |
| --- | --- |
| [`docs/library/README.md`](docs/library/README.md) | **Dokumentindeks** — indgangen til hvert audit-, research- og driftsdokument. Start her. |
| [`docs/library/samlet-roadmap-aabne-projekter-2026-12-10.md`](docs/library/samlet-roadmap-aabne-projekter-2026-12-10.md) | **Samlet portefølje-roadmap (10/12)** — alle åbne projekter, akutte frister og samlet ejer-tjekliste (PDF i `reports/`) |
| [`docs/library/dublet-oprydningsliste-2026-12-20.md`](docs/library/dublet-oprydningsliste-2026-12-20.md) | **Dublet-oprydningsliste for alle fire sites (20/12)** — rækkefølge, kontrolpunkter og rollback; klar til udførelse når skriveadgangen er klar (PDF i `reports/`) |
| [`docs/library/sitewide-audit-2026-11-03.md`](docs/library/sitewide-audit-2026-11-03.md) | Sitewide audit: prioriterede P0–P2-risici og anbefalede funktioner |
| [`docs/library/deploy-roadmap-2026-11-03.md`](docs/library/deploy-roadmap-2026-11-03.md) | Deployment-roadmap: faser, estimater, porte for backup/rollback og testliste før og efter live |
| [`docs/library/deploy-playbook-2026-11-08.md`](docs/library/deploy-playbook-2026-11-08.md) | **Deploy-playbook for den næste side** — syv faser, kontrolscript, 15-punkts Definition of Done, fældekatalog og rollback pr. flade (PDF i `reports/`) |
| [`docs/library/website-guide-2026-11-08.md`](docs/library/website-guide-2026-11-08.md) | **Guide til nye WordPress-sites** — Git/staging sammenlignet med vores metode, produktbrief, kritisk brugerrejse, server- og sandbox-forhold, målbare release-gates og 30-dages opfølgning (PDF i `reports/`) |
| [`docs/roadmap.md`](docs/roadmap.md) | Optimeringsplanen for sitet, S0–S4 med tidestimater og blokeringer |
| [`design.md`](design.md) | **Den visuelle identitet** — typografi, farver, komponenter og det lag `css/sg-design-system.css` lægger på siden (§14) |
| [`docs/seo.md`](docs/seo.md) | SEO-regler, GEO-skabelon og måling |
| [`reports/seo-growth-2026-12-11/implementation.md`](reports/seo-growth-2026-12-11/implementation.md) | **Issue #19: implementeret og verificeret live** — tre guides, Rank Math-logo og mobil-CrUX kontrolleret. 91,7 % af arbejdspakkerne udført; GSC-eftermåling afventer 11/12–7/1. PDF i `reports/` |
| [`docs/library/seo-audit-2026-11-02.md`](docs/library/seo-audit-2026-11-02.md) | **Bred SEO-audit 2/11** — score 56,5/100, 21 fund med bevis, roadmap og tid til 100 % (PDF i `reports/seo-audit-2026-11-02.pdf`) |
| [`docs/library/gsc-seo-growth-plan-2026-11-17.md`](docs/library/gsc-seo-growth-plan-2026-11-17.md) | **GSC-baseret SEO-vækstplan 17/11** — 20-klik-baseline, query→landingsside-mapping, verificerede on-page-fund og prioriteret 1,20 d-plan; PDF i `reports/` |
| [`docs/projektstatus.md`](docs/projektstatus.md) | Daglig procentstatus pr. projekt, beregnet af `projektstatus.py` |
| [`docs/samtalepunkter.md`](docs/samtalepunkter.md) | Samtalens vigtigste punkter — beslutninger, fund og næste skridt, opdateret ved ~95 % context af `tools/samtalepunkter.py` |
| [`AGENTS.md`](AGENTS.md) | Arbejdsregler: hvert pass melder % før → efter med grundlag, og §7 dækker plugin-arbejdet |
| [`.planning/STATE.md`](.planning/STATE.md) | GSD-loopets navigationslag — aktiv fase, næste skridt og de blokeringer der kræver ejeren |
| [`docs/agent-profil.md`](docs/agent-profil.md) | **Agentprofil** — alt en bot skal vide: fakta, adgang, opskrifter, fælder. Kan også hentes over MCP |
| [`docs/steamgears-autopilot-projektbeskrivelse-2026-11-06.md`](docs/steamgears-autopilot-projektbeskrivelse-2026-11-06.md) | **Projektbeskrivelse af Autopilot-pluginnet** (7.38.2): filstruktur, roadmap, AIMLAPI- og nøglehåndtering — copy-paste-klar til et eksternt AI-værktøj |
| [`docs/plan-openrouter-backup-2026-11-09.md`](docs/plan-openrouter-backup-2026-11-09.md) | **Bygget 10/11 som 7.67.1: OpenRouter som automatisk backup for AIMLAPI** — bygger oven på 7.67.0's `openrouter`-udbyder: egen nøgle og eget model-felt, failover kun ved udbyderfejl (transport, 401/403, 402, 429, 5xx), fælles request-vej for generator, Studio og chat, 30 nye smoke-checks (0,35 d) |

Nye audits og research lægges i `docs/library/` og skrives ind i [dokumentindekset](docs/library/README.md),
så de ikke bliver forældreløse (`AGENTS.md` §5).

## Struktur

| Sti | Indhold |
| --- | --- |
| `docs/` | Syv hoveddokumenter: roadmap, seo, projektstatus, mcp-auth, adsense-setup, competitors, command-center-kilde — plus `agent-profil.md` til botter |
| `docs/library/` | Daterede audits, research, specs og driftslogger — historik, ikke planer. Kun det der stadig gælder |
| `docs/library/arkiv/` | Afløst materiale med afløseren noteret i indekset — tæller ikke som status |
| `docs/daily-briefs/` | Én brief pr. dag (`AUTO:PROJEKTSTATUS` skrives af CI) |
| `docs/site-checks/` | Rutine-tjek af den live side: PageSpeed, GSC, meta, alt-tekster |
| `reports/` | PDF-projektrapport pr. projekt: status med regnestykket, roadmap-indeks, udviklingsvej og hvad der virker/ikke virker |
| `wordpress/mu-plugins/` | Deploybare mu-plugins til sitet — i dag `sgap-product-schema.php` (brand, returret, leveringstid) og `sgap-mcp-schema-fix.php` + `aimlapi-tool-schema-sanitizer.php` (folder oneOf/anyOf/allOf ud af ability-skemaer) |
| `plugins/steamgears-autopilot/` | Autopilot-pluginnet og dets egen `ROADMAP.md` — kilden til release-pakken, der ligger på GitHub-releasen (ikke i git) |
| `css/` | Live template part `extendable//header` (Dark Clockwork Theatre v3) |
| `knowledge_base/` | Høstede Google-kilder; læses af `seo_agent.py` sammen med `docs/seo.md` |
| `backup-2026-10-23/` | Fuld WP REST-backup taget lige før genopbygningen |

## Værktøjer

| Værktøj | Hvad det gør |
| --- | --- |
| `tools/project_reports.py` | Genererer rapporterne i `reports/` ud fra `projektstatus.json` og roadmap'erne |
| `tools/roadmap_pdf.py` | Én samlet PDF med status, tid til 100 %, alle roadmaps og Command Centers dokumentation |
| `tools/md_to_pdf.py` | Renderer en Markdown-fil fra `docs/library` som A4-PDF i husstilen |
| `tools/mcp_project_profile.py` | Lokal MCP-server (stdio) der serverer profilen, status og roadmap'erne — registreret som `steamgears-profil` |

| `tools/waf_check.sh` | WAF/UA-check: neutral klient skal give 200; spoofede bot-UA'er giver 455 (forventet) |
| `tools/setup-agent-tools.sh` | Genskaber PHP og PDF-bibliotekerne i `tools/_deps` (gitignored) — ingen root nødvendig |

`tools/_deps/` er gitignored og skal genskabes med `tools/setup-agent-tools.sh` før PDF-rendering virker i et
frisk miljø.

## Automation

- `.github/workflows/projektstatus.yml` — dagligt: selftest → check → update → efterkontrol, committer kun ved ændring.
- `.github/workflows/natlig-push.yml` — natligt kl. 02 dansk tid: opdaterer daglig status + brief, committer alt i
  træet, pusher til `main` og kører derefter alle værn via `tools/natlige-vaern.sh`.
- `.github/workflows/seo_audit.yml` — ugentligt: høster kilder, kører `seo_agent.py`, committer planen. Kræver
  `GEMINI_API_KEY`, `WP_USER` og `WP_APP_PASS` som repo-secrets.
- `.github/workflows/plugin-ci.yml` — lint + smoke/integration for pluginnet.

Workflowstatus og de tilhørende secrets skal verificeres i GitHub Actions; et dokumenteret workflow er ikke i sig
selv bevis for en vellykket kørsel. Den samme værns-kommando kan køres lokalt: `bash tools/natlige-vaern.sh`.

## Lokalt miljø

`cp .env.example .env` og udfyld nøglerne, koden læser — `GEMINI_API_KEY`, `WP_USER`, `WP_APP_PASS`,
`PINTEREST_ACCESS_TOKEN`, `MCP_ACCESS_TOKEN` (MCP mod sitet, hentes med `tools/mcp_oauth.py`) og `PUBLER_API_KEY`.
`.env` er gitignored; skabelonen er det ikke, og den indeholder kun navne. Til CI lægges de samme navne som
repo-secrets. Hvilke credentials der faktisk virker, står i [`docs/agent-profil.md`](docs/agent-profil.md) og
[`docs/mcp-auth.md`](docs/mcp-auth.md).

Ændringer på selve sitet sker over godkendt WordPress-adgang/MCP eller WordPress-admin, ikke ved at pushe dette
dokumentationsrepo til produktion. Plugin-udgivelse og installering er en egen releasevej; se plugin'ets
[README](plugins/steamgears-autopilot/README.md) og site-roadmappens [§2b](docs/roadmap.md).
