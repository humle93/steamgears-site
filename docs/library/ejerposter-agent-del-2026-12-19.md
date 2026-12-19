# Ejerposterne og deres agent-dele — kan nogen måles uden ejerens adgang? (19/12 2026)

**Kort:** Alle **11** åbne poster bag de sidste **4,00** er gennemgået mod deres estimatkilder for at finde en
agent-del, der kan måles uden ejerens paneler, konti eller beslutninger — som forum-live-delen i F6. Svaret er,
at **ingen af dem har en dokumenteret delvægt, der kan bruges til at bogføre en ny agent-del**. Derfor er der
bogført **0,00** i denne gennemgang, og samlet status står uændret på **271,85 af 275,85 = 98,55 %**.

To poster har en **færdig og målt agent-del** (F6's forum-live-del og S5.9's releasekanal), men estimaterne
står som én linje uden fordeling. Fem poster har allerede en bogført del, hvor kun ejerens rest mangler
(S5.7, S5.8, S5.12, C7, B8). Fire poster har agent-trin, der først kan måles efter ejerens forudsætning
(S5.1, R4, R5, SP5).

## 1. Reglen der blev brugt

- **Kun dokumenterede estimater må bruges.** En delvægt skal stå i kilden som fx «0,10 af 0,15 d» eller
  «2,0 af 2,5 t».
- **Et samlet estimat må ikke deles op ad hoc.** At dele F6's 0,10 d i tre lige store trin ville være et
  opfundet tal, ikke en dokumenteret delvægt.
- **Blokeret arbejde tæller ikke som fremgang.** En målbar agent-del giver først dage, når den kan henføres
  til en dokumenteret andel af postens vægt.
- **Måling er ikke bogføring.** Et bevis kan godt vise at noget er gjort, uden at det ændrer procenten.

## 2. De 11 poster

| Post og vægt | Agent-del uden ejerens adgang | Dokumenteret delvægt | Måling 19/12 og status |
| --- | --- | --- | --- |
| **S5.1** sandkasse · 0,75 d | Ja, **efter** staging findes: databasekopi, HTTP-auth, `noindex`, `WP_ENVIRONMENT_TYPE=staging` og testnøgler (7 trin) | Nej — 0,75 d står samlet | `curl https://staging.steamgears.eu/` fejler med «no alternative certificate subject name»; DNS giver wildcard-IP `94.231.103.182` |
| **S5.7** DMARC · 0,05 d | Nej — kun eftermåling; DKIM-halvdelen er allerede bogført (0,10 af 0,15 d) | Nej — resten er ejerens DNS | `_dmarc` er CNAME → `dmarc.simply.com`; TXT har `p=reject` og Simplys `rua`/`ruf` |
| **S5.8** backup til staging · 0,05 d | Nej — selve øvelsen er bogført (0,20 af 0,25 d); resten er værtens fire svar og staging-gendannelse | Nej — de 0,20 d er allerede brugt | `db_drill_check.py --due` → OK (13/12: 285 tabeller, RTO 11 s, 0 afvigelser) |
| **S5.9** beskyttelse af `main` og `v*` · 0,25 d | **Ja, og gjort:** release-tag, release med zip + `.sha256`, promote- og preflight-workflow samt rollback-rutine | Nej — 0,25 d står som én post uden fordeling | `releases/latest` → `v7.119.3` med zip og `.sha256`; `/branches/main/protection` → 401; `/rulesets` → `[]` |
| **S5.12** automatisk backup i CI · 0,05 d | Nej — CI-øvelsen er bygget og bogført (0,10 af 0,15 d); resten er første grønne kørsel | Nej — de 0,10 d er allerede brugt | Workflow `backup-doelse.yml`: 11/12 04:20 og 00:29 failure, 10/12 success; ingen kørsel senere |
| **R4** monetisering · 1 fase | Ja, **efter** ejerens konti og valg: indsætte affiliate-links og sætte `noindex` på de valgte URL'er | Nej — fasen er udelelig i `projektstatus.json` | `ads.txt` har kun AdSense; 0 indlæg matcher `amzn.to`, `awin1.com` eller `amazon.com`; 2261, 2259, 973, 993, 994, 1347 og 1355 står `follow, index` |
| **R5** Pinterest · 1 fase | Ja, **efter** `boards:read` og billednøgle: lave 3–5 pins pr. artikel | Nej — fasen er udelelig i `projektstatus.json` | `GET https://api.pinterest.com/v5/boards` uden token → 401 |
| **B8** KABINEs juridiske sider · 0,5 t | Nej — teksterne er skrevet og bogført (2,0 af 2,5 t); resten er ejerdata, rådgiverlæsning og publicering | Nej — de 2,0 t er allerede brugt | `kabine.json` har 36 unikke `[EJER: …]` i 69 forekomster; `tools/deploy/niche_preflight.py` findes ikke; projektet er på pause |
| **SP5** push af social-pakker · 0,20 d | Ja, **efter** tokens: `meta_connect.py --push-wp --apply` og `load_campaign.py --post` | Nej — 0,20 d står samlet | `meta_connect.py --status` → `app_id: ""`, `page_count: 0`, `pages: []` |
| **F6** Reddit-app og første post · 0,10 d | **Ja, og gjort:** forum live med CPT, fire tavler, ét emne og JSON-LD. Reddit-app, post og token-rotation er ejerens | Nej — 0,10 d står som én linje uden fordeling | `/forum/` → 200; `sgap_topic` findes i `/wp-json/wp/v2/types`; 4 tavler; 1 emne (2518); emneside → 200 med `DiscussionForumPosting` |
| **C7** 24-timers-vinduet · 0,05 d | Nej — keep-alive og `cirla_watch.py` er bygget og bogført (0,55 af 0,60 d); resten er 24-timers-vinduet | Nej — de 0,55 d er allerede brugt | `cirla_watch.py --summary` → `covered: false`, `hours: 0.0`, `needed: 24`; keep-alive 19/12 07:56 sprang over |
| **I alt** · 4,00 | | | **0,00 bogført** |

## 3. De to færdige agent-dele — sådan er de målt

### F6 — forum-live-delen

Målt 19/12 uden login:

```text
GET /forum/                                  -> 200
GET /wp-json/wp/v2/types                     -> sgap_topic findes
GET /wp-json/wp/v2/sgap_board?per_page=100   -> 4 tavler
GET /wp-json/wp/v2/sgap_topic?per_page=100   -> 1 emne (id 2518)
GET /forum/steampunk-goggles-what-to-buy-and-skip/ -> 200 og DiscussionForumPosting i HTML
```

Tavlerne var *Buying advice*, *Costume & Cosplay*, *Show your build* og *Steampunk Workshop*. Emnet er fra
15/12. Live-delen er dermed gjort og kan måles uden ejerens adgang.

**Delvægt:** ingen. Plugin-roadmappet har én linje, «Live: zip installeret, Reddit-app oprettet, første link
post målt», på 0,10 d. Guiden kalder hele beløbet «den del der kræver din konto». Der findes ingen fordeling
mellem installationen og Reddit-delen, så der er ikke bogført dage.

### S5.9 — releasekanalen

Målt 19/12 uden login:

```text
GET /repos/humle93/steamgears-site/releases/latest -> v7.119.3
  assets: steamgears-autopilot-v7.119.3.zip og .zip.sha256
GET /repos/humle93/steamgears-site/branches/main/protection -> 401 uden token
GET /repos/humle93/steamgears-site/rulesets -> []
```

Release-tag, zip med checksum og rollback-rutinen er dermed gjort og målt; den første release `v7.104.1`
blev målt 2/12. Branch protection og tag-beskyttelse mangler fortsat og kræver ejerens GitHub-adgang.

**Delvægt:** ingen. Køreplanen beskriver S5.9 som «branch protection, manuelt promote-trin, release-tag,
skrevet rollback-rutine» på 0,25 d som én post. Der findes ingen fordeling, så hele 0,25 d står åben.

## 4. De fem poster med en allerede bogført del

| Post | Bogført | Rest | Hvad resten kræver |
| --- | ---: | ---: | --- |
| S5.7 | 0,10 af 0,15 d | 0,05 d | Ejerens DNS-panel: slet CNAME, opret TXT med egen `rua`/`ruf` |
| S5.8 | 0,20 af 0,25 d | 0,05 d | Værtens fire svar og gendannelse til staging |
| S5.12 | 0,10 af 0,15 d | 0,05 d | Fire `DB_*`-secrets, fjernadgang og første grønne CI-kørsel |
| B8 | 2,0 af 2,5 t | 0,5 t | Ejerens 36 unikke felter, rådgiverlæsning og publicering |
| C7 | 0,55 af 0,60 d | 0,05 d | To secrets, så keep-alive kan måle et helt døgn |

For hver af dem er agent-delen allerede regnet med. Resten kan ikke måles færdig uden ejerens handling.

## 5. De fire poster hvor agent-delen venter på ejeren

- **S5.1:** subdomænet og certifikatet skal findes først. Derefter kan agenten lave databasekopi, HTTP-auth,
  `noindex`, miljøtype og testnøgler og måle med `curl`, `openssl` og `s5_measure.py --strict`. Estimatet
  0,75 d har ingen fordeling mellem ejerens og agentens trin.
- **R4:** ejeren skal levere Awin-/Amazon-konti, Search Console/GA4 og `noindex`-valget. Derefter kan agenten
  indsætte links og sætte `noindex` og måle med `ads.txt`, REST-søgning og `<meta name="robots">`. Fasen er
  1 hel fase i `projektstatus.json`.
- **R5:** ejeren skal levere `boards:read` og billednøglen. Derefter kan agenten lave pins og måle dem mod
  Pinterest-API'et. Fasen er 1 hel fase.
- **SP5:** ejeren skal indsætte Page-tokens og øvrige kanal-tokens. Derefter kan agenten køre `--push-wp
  --apply` og `load_campaign.py --post` og måle med `meta_connect.py --status`. Estimatet 0,20 d har ingen
  fordeling; tørkørsler og selftests er allerede bogført under SP1–SP4.

## 6. Fund uden vægt: KABINEs README og preflight-værktøj

`docs/kabine/juridik/README.md` er fra 14/11 og siger 29 unikke felter i 57 forekomster. `kabine.json` har
19/12 **36 unikke felter i 69 forekomster**. README'en henviser også til `tools/deploy/niche_preflight.py`,
som ikke findes i repoet. Det er dokumentfejl, ikke en del af B8's 0,5 t, og B8 er desuden sat på pause af
ejeren. De er derfor ikke rettet eller bogført her.

## 7. Regnestykket

| | Før | Efter | Ændring |
| --- | ---: | ---: | ---: |
| Samlet status | 271,85 af 275,85 = 98,55 % | 271,85 af 275,85 = 98,55 % | 0,00 |
| Åbne poster | 11 | 11 | 0 |
| Rest til 100 % | 4,00 | 4,00 | 0,00 |
| Bogført i denne gennemgang | — | 0,00 | 0,00 |

**Konklusion:** ingen af de 11 poster har en dokumenteret delvægt for en agent-del, der kan måles uden
ejerens adgang. F6's forum-live-del og S5.9's releasekanal er gjort og målt, men de er ikke bogført, fordi
estimatet ikke indeholder en fordeling. Status er uændret **98,55 %**.

## Kilder

- `projektstatus.json` — moduler, `done`/`total` og `blocked_by`.
- `docs/roadmap.md` §4d–§4e — de 11 ejerposter.
- `plugins/steamgears-autopilot/ROADMAP.md` — P5/F6 og S5.9-kilderne.
- `docs/dns-og-miljoe-pakke-2026-11-14.md` — S5.1, S5.7, S5.8 og S5.9.
- `docs/library/steamgears-relaunch-plan-2026-12-08.md` — R4 og R5.
- `.planning/workstreams/social-pakker/ROADMAP.md` og `phases/04-live-token-indsat-og-koe-push/04-01-PLAN.md` — SP5.
- `docs/library/cirla-c7-produktion-2026-11-11.md` — C7.
- `docs/library/kabine-jura-2026-11-10.md` og `docs/kabine/juridik/README.md` — B8.
