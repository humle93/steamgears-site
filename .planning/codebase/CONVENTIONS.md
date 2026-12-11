# Konventioner

**Kortlagt:** 2026-12-11 · **Kildegrundlag:** `main` ved `a601eb0049c1ed14cc5a8f5a8b301c5732903745` · **Plugin:** `7.119.0`.

Dette er et kort over den læste kode og repoets regler. `AGENTS.md` og `docs/agent-profil.md` beskriver arbejdsformen; historiske versioner og procenter i profilens fritekst er ikke en aktuel måling.

## Sprog og filstruktur

- Commits, projektstatus og vedvarende dokumentation skrives på dansk med tekniske termer på engelsk (`AGENTS.md` §5).
- PHP-symboler, mange kommentarer og dele af brugerfladen er engelske; nyere nøgle-, forbindelses- og opsætningsflader indeholder dansk. Koden har altså ikke ét konsekvent UI-sprog (`includes/keys.php`, `includes/cc-pair.php`).
- Pluginets hovedfil er `plugins/steamgears-autopilot/steamgears-autopilot.php`. Den har WordPress-header, `ABSPATH`-værn, værn mod dobbelt indlæsning, eksplicitte `require_once` og modulernes `init()`-kald.
- Funktionalitet er overvejende samlet i statiske `SGAP_*`-klasser i `plugins/steamgears-autopilot/includes/`. Filnavne er små bogstaver med bindestreger; det er ikke PSR-4-autoloading. Cirla ligger i `modules/cirla/` og indlæses kun ved den gemte aktiveringsindstilling.
- Der er ingen sporede `composer.json`, `package.json`, PHPUnit- eller PHPCS-konfigurationer i baseline. Følg den omgivende PHP-stil; en formatter eller en package-manager er ikke en dokumenteret obligatorisk del af bygningen.
- **PHP-kontrakten har to beskrivelser:** plugin-headeren siger `Requires PHP: 8.0`, og Plugin CI har matrix 8.0–8.5; `AGENTS.md` §7.2 kræver PHP 8.2+-kompatibilitet. En ændring må derfor ikke stiltiende indføre syntaks, der bryder headerens eller CI-matricens ældre mål.

## WordPress-mønstre

- `init()` registrerer hooks; REST-ruter registreres på `rest_api_init`, adminhandlinger via `admin_post_*` eller AJAX. Brug eksisterende modulindgange frem for en ny parallel bootstrap.
- `SGAP_Install` i `includes/core.php` opretter tabeller med `dbDelta` og håndterer cron/defaults. Tabeller bruger `$wpdb->prefix . 'sgap_*'`; options og transients bruger `sgap_*`, postmeta typisk `_sgap_*`.
- Custom SQL med variable værdier bruger `$wpdb->prepare()`. Options, transients, postmeta og WordPress' post-/term-API bruges, hvor de passer til dataene (`includes/core.php`, `includes/niche-deploy.php`).
- Fejl returneres normalt som `WP_Error` med en stabil `sgap_*`-kode og HTTP-status i `data`; succes er arrays eller WordPress REST-responser. Deklarér ikke en snæver returtype, når funktionen også kan returnere `WP_Error`.
- Input normaliseres tæt ved indgangen med bl.a. `sanitize_key`, `sanitize_text_field`, `sanitize_textarea_field`, `sanitize_title` og egne bool-/dato-parserfunktioner. HTML-output escapes med `esc_html`, `esc_attr` og `esc_url` (`includes/core.php`, `includes/cc-pair.php`).
- CSS/JS ligger i `plugins/steamgears-autopilot/assets/`; `SGAP_Assets` i `includes/assets.php` registrerer og indlæser dem på de relevante adminflader. `status.css` har sin egen indlæsningsfunktion.

## Adgangskontrol: de konkrete grænser

| Indgang | Kontrol i baseline | Kilde under `plugins/steamgears-autopilot/` |
| --- | --- | --- |
| De centrale `/sgap/v1/*`-ruter, herunder kø, kladder, prioriteter, søgeord, niche og deploy-requests | `SGAP_REST::can_manage()` kræver `manage_options` | `includes/core.php`, `priorities.php`, `keywords.php`, `niche-deploy.php`, `deploy-requests.php` |
| `POST /pair` | Offentlig permission-callback; selve handleren kræver HTTPS eller localhost og en gyldig engangskode | `includes/cc-pair.php` |
| `POST /unpair` | Indlogget administrator samt sikker transport i handleren | `includes/cc-pair.php` |
| `GET /openapi` | Offentlig skemabeskrivelse; de beskrevne WordPress-ruter beholder deres egen autentifikation | `includes/ai-access.php` |
| `GET /forum/topics` / `POST /forum/share` | Offentlig liste med højst ti publicerede topics / `edit_others_posts` for deling | `includes/forum.php` |
| `GET /operations/{op_id}` | `manage_options` **eller** `edit_posts` | `includes/operations.php` |

Parringskoden oprettes af en administrator med nonce, gemmes som hash, gælder i 15 minutter og brændes efter fem forkerte forsøg. Indløsning sletter den ventende kode før oprettelse af applikationsadgangskoden og husker den brugte hash. Den returnerede WordPress-adgangskode tilhører administratoren; den skal ikke forveksles med den begrænsede AI-bruger.

`SGAP_AI_Access` opretter særskilte editor-/author-brugere, nægter bl.a. plugin-, bruger- og indstillingsrettigheder og tillader kun deres applikationsadgangskode som login. `drafts_only()` stopper overgangen fra ikke-live til live, medmindre publicering er tilladt; allerede publiceret indhold kan stadig redigeres. Det er en konkret kodekontrakt, ikke et generelt løfte om, at alle agentændringer bliver kladder.

Adminformularer skal have både capability-check og nonce. En offentlig `permission_callback` må kun forstås sammen med dens handler; `/pair` er eksempelvis kodeautentificeret, ikke en ubeskyttet administrativ rute.

## Hemmeligheder og eksterne kald

- `SGAP_Settings::SECRET_KEYS` og `SGAP_Keys::PROVIDERS` samler nøglefelterne. Nøglehistorikken gemmer længde, fingerprint, tidspunkt og aktør, ikke nøglens værdi (`includes/keys.php`).
- `SGAP_AI::bearer()` fjerner skjulte tegn fra header-værdier. Udbydervalg sker gennem `SGAP_AI::provider()`; OpenRouter eller MWAPI vælges ud fra de aktuelle indstillinger (`includes/generator.php`).
- De læste AI-kald anvender WordPress HTTP-API, eksplicit timeout og `redirection => 0`. Fejlsvar skal forblive synlige; gamle kommentarers udsagn om “kun MWAPI” beskriver ikke den aktuelle `provider()`-funktion.
- Ingen credentials, produktionssvar med hemmeligheder eller tokenværdier skal ind i kodekort, tests, commits eller rapporter. Fejlscanneren er et mønsterværn, ikke et bevis for, at alle mulige hemmeligheder er opdaget.

## Test- og ændringskonventioner

- PHP-regressioner placeres i den eksisterende testdel under `plugins/tests/` og skal nås fra `smoke.php`, eller have en selvstændig dokumenteret indgang. `check($navn, $bool)` printer PASS/FAIL og sætter slutkodens fejllag.
- Testnavne indeholder ofte versions-/fasepræfiks og beskriver observerbar adfærd. WordPress-stubs og `$GLOBALS` bruges eksplicit i denne suite; HTTP/admin-post-adfærd skal vurderes separat gennem de rigtige WordPress-tests.
- Python-værn bruger både `unittest`-filer og værktøjernes `--selftest`; kommandolinjens exitkode afgør resultatet. Negative fixtures må gerne udskrive en forventet fejltekst (`tools/natlige-vaern.sh`).
- Skrivning og dens efterkontrol køres i adskilte kald. Dokumentationskortlægning ændrer ikke i sig selv pluginversion, funktionsstatus eller `verified` (`AGENTS.md` §6).

## Projektstatus, commit og release

`projektstatus.json` er talgrundlaget. `projektstatus.py` beregner AUTO-blokkene; de må ikke håndredigeres. Brug modulernes `done`, `total`, `unit` og verifikationsflag frem for et gammelt procenttal i en README. Et no-change-arbejdspas kan dokumenteres sådan:

```text
Modul: GSD-kodebasekortlægning
Før: —  →  Efter: —  (Δ —)
Grundlag: ingen ændring
```

`tools/commit_check.py` kontrollerer form, regnestykke og relevante statusrækker. Procentfald kræver begrundet scope-ændring; 100 % er ikke en erstatning for verificerede acceptkriterier. Repoets hovedregel er, at arbejdet skal ende på `main`; en opgaves branch-/PR-afgrænsning skal følges under review frem til integration.

Ved et faktisk versionsbump skal header, `SGAP_VERSION` og den øverste note i `plugins/steamgears-autopilot/CHANGELOG.md` stemme. `tools/patch_notes.py --check` og `tools/release.py --check` er indgangene. Releasepakken bygges af kilde til `dist/` med SHA-256 og hører på GitHub Releases. Plugin CI afviser sporede ZIP-filer under `plugins/`; `fejlscan.py` har en særskilt lokal ZIP-konsistenskontrol og er ikke alene håndhævelsen af nul ZIP i Git.

Nye audits/fund følger bibliotekets indeks-/PDF-regler i `AGENTS.md`; `.planning/codebase/` er det eksisterende GSD-kort. `tools/fejlscan.py` kontrollerer bl.a. includes, konstanter, markører, nøglemønstre og dokumentindeks. Includes-kontrollen accepterer indlæsning fra andre include-filer, ikke kun direkte fra hovedfilen.
