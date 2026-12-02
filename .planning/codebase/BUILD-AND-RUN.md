# Build and run

_Repoet har intet build. "Kør" betyder: kør et Python-værktøj, en PHP-test eller en CI-workflow._

## Miljø

| Krav | Status |
| --- | --- |
| Python 3 | findes (bruges af `projektstatus.py` og `tools/`) |
| PHP | **findes ikke** i en frisk sandkasse; hentes til `.tools/php` |
| Node/npm | ikke nødvendigt — der er ingen `package.json` |
| Composer | ikke nødvendigt — der er ingen `composer.json` |
| MySQL/WordPress | kun i CI |
| Browser | ikke tilgængelig |

## Første gang i en sandkasse

```bash
bash tools/setup-agent-tools.sh
# → PHP 8.5 i tools/_deps/bin/php (eller .tools/php) + fpdf2/pypdf/pypdfium2 i tools/_deps
```

`tools/_deps/` og `.tools/` er gitignored og skal genskabes; de overlever ikke en arkivering.

## De kommandoer der faktisk bruges

```bash
# 1. Er status konsistent?
python3 projektstatus.py --check

# 2. Ret et tal: ret done/total i projektstatus.json, derefter
python3 projektstatus.py --update

# 3. Kør alle værn (samme som nattekørslen)
bash tools/natlige-vaern.sh

# 4. PHP-syntaks (statisk binær)
./.tools/php -l plugins/steamgears-autopilot/steamgears-autopilot.php
# eller, hvis php er i PATH:
find plugins -name '*.php' -print0 | xargs -0 -n1 php -l

# 5. Plugin-tests
php plugins/tests/smoke.php
php plugins/tests/gelato-order.php
bash plugins/tests/integration.sh        # kræver WP + MySQL, kun CI

# 6. Release-kontrol
python3 tools/release.py --check --guards
python3 tools/patch_notes.py --check

# 7. Dokument → PDF
PYTHONPATH=tools/_deps python3 tools/md_to_pdf.py docs/library/<emne>-<dato>.md \
    reports/<emne>-<dato>.pdf --kicker "STEAMGEARS.EU · <EMNE>"
```

## Miljøvariabler

`.env.example` viser navnene: `GEMINI_API_KEY`, `WP_USER`, `WP_APP_PASS`,
`PINTEREST_ACCESS_TOKEN`, `MCP_ACCESS_TOKEN`, `PUBLER_API_KEY`. `.env` er gitignored.
CI bruger repository-secrets med samme navne, plus `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`
og `NOVAMIRA_REFRESH_TOKEN` / `NOVAMIRA_SECRETS_TOKEN`.

**Læs ikke `.env`, og skriv ikke nøgler i filer, commits eller svar.**

## Ting der ikke findes (og ikke skal opfindes)

- Ingen `npm install`, `npm run build`, bundler eller dev-server.
- Intet `make`, ingen Dockerfile, intet test-runner-rammeværk.
- Ingen lokal WordPress — site-ændringer kræver MCP/admin.
