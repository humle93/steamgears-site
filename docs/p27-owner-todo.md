# P27 — ejerafhængige handlinger

Denne liste er vedvarende og må kun lukkes med konkret bevis. Ingen handling her giver tilladelse til livepublicering, udgifter eller produktionsudrulning.

## På mobil

- [ ] **GitHub-adgang:** Opret eller vælg en GitHub App til humle93/steamgears-site. Indtil branch-write-værnet er færdigt, giv kun read-adgang. Når branch-write er gennemgået, begræns Contents: Read and write og Pull requests: Read and write til dette repository; giv ikke Administration, Secrets eller Actions: write.
- [ ] **AI-provider:** Vælg MWAPI-model og indsæt en gyldig API-nøgle i WordPress → Steamgears Autopilot → Settings → Keys. Bekræft saldo/forbrug før en betalt model bruges.
- [ ] **Live-verifikation:** Når release-zip og CI er grønne, installer kun efter særskilt godkendelse via WordPress → Plugins. Kontrollér versionsnummer og status-endpoints bagefter.
- [ ] **Skrivehandlinger:** Godkend særskilt hvilke branches agenten må oprette/ændre, og hvilke filstier der må ændres. Produktion, secrets, workflow-filer og branch protection skal forblive uden for agentens skriveadgang.

## Teknisk rest — agenten fortsætter uden ejerens credentials

- [ ] Branch-only GitHub writes med allowlist, branch-prefix, filsti-værn og server-side afvisning af main/protected refs.
- [ ] Mobil fremdrift, annullering og genoptagelse med holdbar jobtilstand.
- [ ] Memory export/deletion med isolering pr. bruger og tests for cross-user access.
- [ ] Regressionstest for provider timeouts, GitHub pagination, pagination error paths og token-redaction.
- [ ] CI, security review, versionskorrekt ZIP og live-verifikation separat.

## Denne kørsel

- Rettet GitHub-issues-læsning, så den paginerer forbi pull requests og finder op til 15 faktiske issues.
- Tilføjet regressionstest med en PR-only første side og et issue på næste side.
- Kontrolleret at AI-kaldet på den aktuelle P27-branch allerede bruger op til 120 sekunders provider-timeout og et 165 sekunders turn-budget.
- CI-resultat og lokal PHP-test er endnu ikke verificeret; ingen ZIP eller liveudrulning udført.


## Teknisk leverance — 29/11/2026

- [x] Hukommelseseksport for den aktuelle WordPress-bruger via `project-memory(action=export)`.
- [x] Slet al projekt-/samtalehukommelse for den aktuelle bruger via `project-memory(action=delete_all)`; andre brugeres metadata berøres ikke.
- [x] Regressionstests for eksport, sletning og brugeradskillelse i `plugins/tests/smoke.php`.
- [x] PHP-lint og fuld smoke-suite verificeret i GitHub Actions på PHP 8.0–8.5; WordPress-integration bestod på 6.4, 7.1 og latest. ZIP-paritet er fortsat åben (se CI-opfølgning nedenfor).


## CI-opfølgning — 29/11/2026 kl. 16:42

- GitHub Actions run [46274531207](https://github.com/humle93/steamgears-site/actions/runs/46274531207) er afsluttet med **failure**.
- PHP-lint + smoke-test bestod på PHP 8.0–8.5; WordPress-integrationen bestod på 6.4, 7.1 og latest.
- ZIP-paritetsjobbet fejlede: den versionspakkede `plugins/steamgears-autopilot-v7.98.1.zip` svarer ikke længere til kildemappen. Afvigelserne omfatter `ROADMAP.md` og `includes/chat.php` (P27-ændringer). ZIP skal bygges på ny fra hele plugin-mappen og kontrolleres med samme `diff -r`-værn før den må markeres færdig.
- Pakkebygning er ikke gennemført i denne kørsel. Ingen ny release eller liveinstallation er godkendt.
- Ingen procent er ændret: der foreligger ikke et reproducerbart lokalt estimat-/statuskørselsgrundlag i denne GitHub-only kontrol.
