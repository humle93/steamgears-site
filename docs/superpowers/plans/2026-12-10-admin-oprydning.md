# Admin-oprydning (Status + Settings) — Implementation Plan / roadmap (AGENTS.md §7.1)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Steamgears-menuen viser kun Status og Settings; alt andet kører videre bag skjulte sider, og butiksrester er væk fra visninger og prompter.

**Architecture:** Undermenu-punkter skjules med en CSS-klasse på `<li>` (samme mekanik som den nuværende »More«-fold), så WordPress' egen side-registrering og capability-tjek er urørt. Det gamle Overview flyttes uændret til en ny skjult side `sgap-system`; et nyt, lille `dashboard()` tegner Status. Settings beholder faner; et `allowed_options`-filter sørger for at kun felter der faktisk blev sendt gemmes.

**Tech Stack:** PHP 8.2+, WordPress admin, `plugins/tests/smoke.php` (php CLI, ingen WP).

**Spec:** `docs/superpowers/specs/2026-12-10-admin-oprydning-design.md`

## Global Constraints

- PHP 8.2+, `if (!defined('ABSPATH')) exit;`, `manage_options` + nonce på handlinger, `esc_*` på output.
- `php -l` på hver ændret PHP-fil; `php plugins/tests/smoke.php` grøn (baseline 10/12: 1761 PASS · 0 FAIL).
- Version **7.119.0** i header + `SGAP_VERSION`; patch note øverst i `CHANGELOG.md` i samme commit.
- REST/ability-nøgler (`orders`, `revenue`, `conversions`, `etsy_orders`, `learning.*`) bevares.
- Labels på engelsk. Ingen `// TODO`, ingen placeholders.
- Commit-beskeder med Modul/Før/Efter/Δ/Grundlag (tjekkes af `tools/commit_check.py`).

## Review Focus

1. Et gem på Settings må ikke nulstille en registreret indstilling der ikke står i formularen (fx `cirla_enabled`) → test i Task 1.
2. En skjult side (fx `sgap-queue`, `sgap-channels`) skal stadig være i `$submenu`, så URL'en åbner → test i Task 2.
3. `page=sgap-etsy` skal lande på Status, ikke på »Sorry, you are not allowed« → test i Task 3.
4. Statussiden uden problemer skal sige hvad den tjekkede → test i Task 3.
5. Coach-briefen må ikke længere nævne »order« for en travl kanal → test i Task 4.

## Filstruktur

| Fil | Ændring | Ansvar |
|---|---|---|
| `includes/core.php` | Modify | `SGAP_Settings::only_posted()`; `SGAP_Admin::PAGES` (− Etsy, + System); nyt `dashboard()`, gammelt → `system()`; `redirect_legacy()`; Reports/Campaigns uden ordrer; fliser/kanaltabel uden ordrer |
| `includes/admin-menu.php` | Rewrite | `SGAP_Menu::arrange()`: Status, Settings, (Setup), resten med klassen `sgap-menu-hidden` |
| `includes/admin-ui.php` | Modify | `navigation()`: Status · Settings · System |
| `includes/setup.php` | Modify | `TABS`: rækkefølge, Economics-fanen ud, winner/loser/repost_max → Evergreen; »first posts«-link → `sgap-system` |
| `includes/coach.php` | Modify | ordre-aggregering, sortering og `*_zero`-advarsler ud |
| `includes/automation.php` | Modify | orders-kolonnen ud af ugerapporten |
| `includes/diagnostics.php` | Modify | ordre-visning ud |
| `includes/deploy-requests.php` | Modify | formularen poster/redirecter til `sgap-system`; WooCommerce-kommentarer |
| `includes/scheduler.php` | Modify | WooCommerce-kommentar |
| `includes/assets.php` | Modify | `status.css` på Status + Settings |
| `assets/status.css` | Create | nyt udseende (< 150 linjer) |
| `assets/menu.css`, `assets/menu.js` | Rewrite | skjul `.sgap-menu-hidden`; ingen fold |
| `steamgears-autopilot.php` | Modify | version 7.119.0 |
| `CHANGELOG.md`, `README.md`, `ROADMAP.md` | Modify | patch note, beskrivelse, status |
| `plugins/tests/{smoke,menu,assets,coach,roi}.php` | Modify | nye forventninger |
| `tools/wp_deploy_requests_e2e.py` | Modify | `page=sgap-system` |
| `projektstatus.json` | Modify | modul P46 admin-oprydning |

## Tidsestimat og procentfordeling (1,5 d i alt)

| Fase | Task | Estimat | Kumulativ |
|---|---|---|---|
| A | Task 1 — Settings-gem-værn + faner | 0,2 d | 13 % |
| B | Task 2 — Menu | 0,15 d | 23 % |
| C | Task 3 — Status + System + Etsy-redirect | 0,4 d | 50 % |
| D | Task 4 — Butiksrester (Reports, Campaigns, Coach, mail, diagnostics) | 0,35 d | 73 % |
| E | Task 5 — status.css + assets | 0,2 d | 87 % |
| F | Task 6 — Version, docs, e2e, release + live-verifikation | 0,2 d | 100 % |

100 % kræver at 7.119.0 er installeret og målt live; uden site-adgang bliver F stående på 0,1/0,2.

---

### Task 1: Settings — gem kun det der blev sendt, og ryd fanerne

**Files:** Modify `includes/core.php` (`SGAP_Settings::init/register`), `includes/setup.php:51-64`; Test `plugins/tests/smoke.php` (ny blok efter linje ~122).

**Interfaces:** Produces `SGAP_Settings::only_posted(array $allowed): array` (filter på `allowed_options`).

- [x] Test: med `$_POST = ['option_page'=>'sgap_settings','sgap_daily_cap'=>'5']` og `$allowed=['sgap_settings'=>['sgap_daily_cap','sgap_cirla_enabled'],'general'=>['blogname']]` giver `only_posted()` `['sgap_settings'=>['sgap_daily_cap'],'general'=>['blogname']]`; uden `option_page=sgap_settings` returneres input uændret.
- [x] Test: `SGAP_Setup::TABS` nøgler starter `['basics','keys','schedule']`, har ikke `advanced`, og `evergreen`-fanen indeholder `winner_min_clicks`, `loser_min_clicks`, `repost_max`; ingen fane indeholder `labor_rate|monthly_budget|target_roi`.
- [x] Kør smoke → FAIL på de nye checks.
- [x] Implementér `only_posted()` + `add_filter('allowed_options', …)` i `init()`; omordn `TABS`.
- [x] Kør `php -l` + smoke → PASS. Commit.

### Task 2: Menuen — to synlige punkter

**Files:** Rewrite `includes/admin-menu.php`, `assets/menu.css`, `assets/menu.js`; Test `plugins/tests/menu.php`, `plugins/tests/assets.php:33-53`.

**Interfaces:** `SGAP_Menu::arrange(array $rows, string $current = ''): array` — samme signatur. `SGAP_Menu::VISIBLE = ['steamgears-autopilot' => 'Status', 'sgap-settings' => 'Settings']`.

- [x] Test (menu.php, erstatter blok 1): første række er `steamgears-autopilot` med label `Status`; `sgap-settings` er nr. 2 med label `Settings`; Setup med badge er synlig (ingen `sgap-menu-hidden`); Setup uden badge og alle andre rækker har `sgap-menu-hidden` i `[4]`; antal rækker ind = antal ud (ingen grupper/labels tilføjes, intet tabt).
- [x] Test (assets.php): `menu.css` indeholder `#adminmenu` og `sgap-menu-hidden`; `menu.js`-checks fjernes eller ændres til at filen ikke længere kræves.
- [x] Kør → FAIL. Implementér. Kør → PASS. Commit.

### Task 3: Statussiden, System-siden og Etsy-redirect

**Files:** Modify `includes/core.php` (PAGES, `dashboard()`, ny `system()`, `attention_strip()`, `redirect_legacy()`), `includes/admin-ui.php` (`navigation`), `includes/deploy-requests.php`, `includes/setup.php:122`, `tools/wp_deploy_requests_e2e.py`; Test `plugins/tests/smoke.php:115-122, 1546-1580`, `plugins/tests/deploy-requests.php`.

**Interfaces:** `SGAP_Admin::system(): void` (det gamle dashboard, uden piller/attention/fliser); `SGAP_Admin::redirect_legacy(): void` på `admin_init`; `SGAP_Admin::legacy_target(string $page): string` (ren: `'sgap-etsy'` → `'steamgears-autopilot'`, ellers `''`).

- [x] Test: `page_steamgears-autopilot` indeholder `sgap-pills`, `sgap-attn`, `Last 30 days`, et link til `page=sgap-system`, og **ikke** `Scheduler</h2>`, `Plugin update` eller `Orders`.
- [x] Test: alle-grønt-linjen indeholder `checked:` og nævner `AI key`; P16-checks bevares.
- [x] Test: `page_sgap-system` indeholder de tidligere 7.52-sektioner (Now/Channels/System) — de eksisterende 7.52-checks peges om til `page_sgap-system`.
- [x] Test: `legacy_target('sgap-etsy') === 'steamgears-autopilot'`, `legacy_target('sgap-queue') === ''`; render-løkken (smoke:115) har `sgap-system` i stedet for `sgap-etsy`; etsy-sidechecket fjernes, credential-checket bevares.
- [x] Test: deploy-formularen (`deploy-requests.php`-testen) poster til `page=sgap-system`.
- [x] Kør → FAIL. Implementér. Kør → PASS. Commit.

### Task 4: Butiksrester ud

**Files:** Modify `includes/core.php` (`reports()`, `campaigns()`, `render_rows`-kolonner), `includes/coach.php`, `includes/automation.php:~755`, `includes/diagnostics.php`, `includes/scheduler.php:102`, `includes/deploy-requests.php:24-25`; Test `plugins/tests/coach.php`, `plugins/tests/roi.php`, smoke.

- [x] Test: `page_sgap-reports` indeholder ikke `ROAS`, `Attributed Conversions` eller `Revenue`, men viser `Clicks` pr. kanal; `page_sgap-campaigns` nævner ikke `order`.
- [x] Test (coach.php): `SGAP_Coach::draw()` med en kanal med 200 klik og 0 ordrer giver ingen regel med id `channel_zero`/`angle_zero`, og briefen indeholder ikke `order`; rangering sker på klik.
- [x] Test: ugerapportens mailtekst indeholder ikke `orders`.
- [x] Test: `grep -ri woocommerce plugins/steamgears-autopilot` = 0 (som smoke-check via `file_get_contents`-løkke).
- [x] Kør → FAIL. Implementér (REST/ability-nøgler bevares). Kør → PASS. Commit.

### Task 5: Udseende

**Files:** Create `assets/status.css`; Modify `includes/assets.php`, `includes/core.php` (`dashboard()` markup-klasser); Test `plugins/tests/assets.php`.

**Interfaces:** `SGAP_Assets::STATUS_STYLE = 'sgap-status'`; `SGAP_Assets::enqueue_status(): void`; enqueue når hook slutter på `_page_sgap-settings` eller er `toplevel_page_steamgears-autopilot`.

- [x] Test: `status.css` findes, < 150 linjer, indeholder `prefers-color-scheme` og `forced-colors`, ingen `<style`; `enqueue('toplevel_page_steamgears-autopilot')` og `enqueue('steamgears_page_sgap-settings')` enqueuer `sgap-status`; `enqueue('steamgears_page_sgap-queue')` gør ikke.
- [x] Kør → FAIL. Implementér. Kør → PASS. Commit.

### Task 6: Version, docs, e2e, release

**Files:** `steamgears-autopilot.php`, `CHANGELOG.md`, `README.md`, `ROADMAP.md`, `projektstatus.json`, `docs/samtalepunkter.md` (via værktøj).

- [x] Bump 7.119.0; patch note; `python3 tools/patch_notes.py --check` OK.
- [x] `bash tools/natlige-vaern.sh` (eller de relevante værn) grøn; `python3 tools/release.py --check`.
- [x] `projektstatus.json`: P46 med `done`/`total` 1,5 d og `scope_change_pending`; `python3 projektstatus.py --update`.
- [x] Commit + push til `main`; tag `v7.119.0` hvis release-flowet bruger tags (tjek `release.yml` — intet tag sat lokalt: manuel S5.9 promote-gate).
- [ ] Live-verifikation hvis MCP-adgang findes; ellers noteres blokeringen.
