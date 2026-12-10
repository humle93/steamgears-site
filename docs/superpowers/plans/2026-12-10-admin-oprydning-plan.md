# Admin-oprydning (Status + Settings) — Roadmap & Udførelsesplan (`AGENTS.md` §7.1)

**Dato:** 2026-12-10 · **Design-spec:** [`docs/superpowers/specs/2026-12-10-admin-oprydning-design.md`](../specs/2026-12-10-admin-oprydning-design.md) · **Modul:** `P46` · **Målversion:** `7.119.0`  
**Statusgrundlag på `main`:** Faser **A–C** (`0,75 af 1,50 d`) landede i `b417e57`, og **Faser D–E + lokal del af F** er nu færdige og verificerede i **`7.119.0`** (`1,40 af 1,50 d` = **`93,3 %`**); de sidste **`0,10 d`** (Fase F live) afventer live-installation på sitet.

Denne plan samler den komplette filstruktur, time-/dagsestimater (`0 % → 100 %`) og eksplicitte verifikationskriterier efter `AGENTS.md` §7.1.

---

## 1. Komplet filstruktur (`AGENTS.md` §7.1 krav 1)

### `plugins/steamgears-autopilot/includes/`
| Fil | Handling | Ansvar og ændringer |
| --- | --- | --- |
| `includes/core.php` | Modify | **Fase A (landet):** `SGAP_Settings::only_posted()` på `allowed_options` så gem på Settings ikke nulstiller registrerede indstillinger uden formularfelt (`cirla_enabled`, `quality_gate`, m.fl.). **Fase C (landet):** `SGAP_Admin::PAGES` (− `Etsy`, + `System`), nyt kompakt `dashboard()` (Status: statusbjælke, `attention_strip()`, 30-dages tal, link til `sgap-system`, setup-tjekliste), gammelt Overview → `system()`, `legacy_target('sgap-etsy')` + `redirect_legacy()` på `admin_init`, fjernede ordrer/omsætning i `stats()` og System-fliser/kanaltabel. **Fase D (udestår):** `reports()` uden ROI/ROAS/labour/»Recent Attributed Conversions« (viser udgivet + klik pr. kanal); `campaigns()` uden ordre-kriterium i »Top Winning / Underperforming Posts«. Bevar `/snapshot`- og `/stats`-kontrakternes nøgler (`orders`, `revenue`, `conversions`, `etsy_orders`). |
| `includes/admin-menu.php` | Rewrite | **Fase B (landet):** `SGAP_Menu::VISIBLE = ['steamgears-autopilot' => 'Status', 'sgap-settings' => 'Settings']`; `arrange()` beholder samtlige registrerede `sgap-*`-undermenusider så direkte URL'er og capability-tjek virker, men skjuler alt ud over Status, Settings og ufærdig Setup (`awaiting-mod`) med CSS-klassen `sgap-menu-hidden`. |
| `includes/admin-ui.php` | Modify | **Fase C (landet):** `SGAP_UI::navigation()` reduceret til `Status · Settings · System` og opdaterede genvejstekster. |
| `includes/setup.php` | Modify | **Fase A + C (landet):** `SGAP_Setup::TABS` omordnet til `basics`, `keys`, `schedule` først; `advanced` (Economics) fjernet (`monthly_budget`, `target_roi`, `labor_rate` ude af formular og defaults, men bevaret i DB til `/snapshot`); `winner_min_clicks`, `loser_min_clicks`, `repost_max` flyttet til `evergreen`; »Generate your first posts« linker til `sgap-system`. |
| `includes/coach.php` | Modify | **Fase C (delvis landet):** ordre-række i `card()` fjernet. **Fase D (udestår):** fjern `channel_zero`/`angle_zero`-advarslerne og fjern `orders`/`revenue` fra aggregering og sortering i `outcomes()`, `learn()` og `brief()`, så rangering sker på klik (bevar kontraktnøgler jf. spec §5.6). |
| `includes/automation.php` | Modify | **Fase D (udestår):** fjern `orders`-kolonnen fra ugerapport-mailen (~l. 755–764). |
| `includes/diagnostics.php` | Modify | **Fase D (udestår):** fjern ordre-referencer fra diagnostik-visningen. |
| `includes/deploy-requests.php` | Modify | **Fase C (landet):** formular og `wp_safe_redirect` peger på `page=sgap-system`. **Fase D (udestår):** fjern WooCommerce-kommentarer (l. 24–25). |
| `includes/scheduler.php` | Modify | **Fase D (udestår):** fjern WooCommerce-kommentar (l. 102), så `grep -ri woocommerce plugins/steamgears-autopilot` giver `0` træf. |
| `includes/assets.php` | Modify | **Fase B (landet):** `menu.js` udfaset. **Fase E (udestår):** `STATUS_STYLE = 'sgap-status'`, `enqueue_status()` indlæser `assets/status.css` **kun** på `toplevel_page_steamgears-autopilot` og `*_page_sgap-settings` (ikke på skjulte `sgap-*`-sider eller fremmede wp-admin-skærme). |

### `plugins/steamgears-autopilot/assets/` & roden
| Fil | Handling | Ansvar og ændringer |
| --- | --- | --- |
| `assets/status.css` | Create | **Fase E (udestår):** `< 150` linjer CSS med mørk baggrund, messing-accent (*Dark Clockwork*), systemfont, CSS-statusprikker uden dashicons, `prefers-color-scheme` og `forced-colors` (`0` `<style>`-tags i PHP). |
| `assets/menu.css` | Modify | **Fase B (landet):** `li.sgap-menu-hidden { display: none; }` under `#adminmenu`. |
| `assets/menu.js` | Delete | **Fase B (landet):** slettet — ingen »More«-fold tilbage. |
| `steamgears-autopilot.php`, `CHANGELOG.md`, `README.md`, `ROADMAP.md` | Modify | **Fase F (udestår):** versionsbump til `7.119.0`, patch note i `CHANGELOG.md` (`patch_notes.py --check`), opdateret skærmdokumentation i `README.md` og `ROADMAP.md`. |

### `plugins/tests/` & `tools/`
| Fil | Handling | Ansvar og ændringer |
| --- | --- | --- |
| `plugins/tests/smoke.php` | Modify | **Fase A+C (landet):** tests for `SGAP_Settings::only_posted()`, `SGAP_Setup::TABS`, `legacy_target('sgap-etsy')`, Status (`sgap-statusbar`, `sgap-attn`, `Last 30 days`, `checked:`), System (`page_sgap-system`). **Fase D (udestår):** tests for opdateret `page_sgap-reports` (`Clicks`, ingen `ROAS`/`Revenue`), `page_sgap-campaigns` uden `order`, ugerapport uden `orders`, og `0` `woocommerce`-forekomster i `plugins/steamgears-autopilot`. |
| `plugins/tests/menu.php` | Modify | **Fase B (landet):** `Status` nr. 1, `Settings` nr. 2, ufærdig `Setup` synlig med badge, færdig `Setup` + øvrige registrerede sider bevaret i `$submenu` med `sgap-menu-hidden` i `[4]`. |
| `plugins/tests/assets.php` | Modify | **Fase B (landet):** `menu.css` skjuler `sgap-menu-hidden`, `menu.js` findes ikke. **Fase E (udestår):** `status.css` `< 150` linjer, `prefers-color-scheme`, `forced-colors`, kun enqueuet på `toplevel_page_steamgears-autopilot` og `*_page_sgap-settings` (ikke `sgap-queue` eller `edit.php`). |
| `plugins/tests/coach.php` | Modify | **Fase C (delvis) + Fase D (udestår):** `SGAP_Coach::draw()` / `learn()` med `200` klik og `0` ordrer må **ikke** udstede `channel_zero` eller `angle_zero`; `brief()` må ikke indeholde `order`; rangering af kanaler/vinkler sker på klik. |
| `plugins/tests/roi.php` | Modify/Rewrite | **Fase D (udestår):** erstatter gamle `labor_rate`/`ROI`-assertions med verifikation af at `page_sgap-reports` viser 30-dages `published` + `clicks` pr. kanal uden `ROAS`, `Revenue` eller `Recent Attributed Conversions` (bevarer REST `/stats`-kontrakt). |
| `plugins/tests/deploy-requests.php` | Modify | **Fase C (landet):** verificerer at formularen returnerer til `page=sgap-system`. |
| `tools/wp_deploy_requests_e2e.py` | Modify | **Fase C (landet):** henter og poster formularen fra `/wp-admin/admin.php?page=sgap-system`. |
| `tools/wp_cc_keys_e2e.py` | Modify | **Rettet i `7.118.2`:** opdateret til at inspicere `SGAP_CC::dashboard_button()` på `page=sgap-system` efter Fase C's flytning af `cc_card()`, samtidig med `403`-kontrol på både Status og System. |

---

## 2. Estimat og procentvis opdeling (`0 % → 100 %`)

**Samlet estimat for `P46`:** **1,50 developer-dage** (**11,25 timer** ved 7,5 t/d).

| Fase | Beskrivelse | Dage | Timer | Andel | Kumulativ % | Status pr. 2026-12-10 |
| --- | --- | --- | --- | --- | --- | --- |
| **Fase A** | Settings gem-værn (`only_posted()`) & omordnede faner uden Economics | `0,20 d` | `1,50 t` | `13,3 %` | **13 %** | **Færdig** (`b417e57`) |
| **Fase B** | Menu-oprydning (`Status`, `Settings`, ufærdig `Setup`, skjulte sider i DOM) | `0,15 d` | `1,13 t` | `10,0 %` | **23 %** | **Færdig** (`b417e57`) |
| **Fase C** | Status-side, System-side (`sgap-system`), Etsy-redirect, fliser/kanaltabel uden ordrer, E2E-stier | `0,40 d` | `3,00 t` | `26,7 %` | **50 %** | **Færdig** (`b417e57` + `wp_cc_keys_e2e.py` i `7.118.2`) |
| **Fase D** | Slet butiksrester i Reports, Campaigns, Coach (`channel_zero`/`angle_zero`), ugerapport-mail, diagnostics og kommentarer | `0,35 d` | `2,63 t` | `23,3 %` | **73 %** | **Færdig** (`7.119.0`) |
| **Fase E** | Opret `assets/status.css` (`< 150` linjer, Dark Clockwork-messing) & `SGAP_Assets::enqueue_status()` | `0,20 d` | `1,50 t` | `13,3 %` | **87 %** | **Færdig** (`7.119.0`) |
| **Fase F** | Versionsbump `7.119.0`, `CHANGELOG.md`/docs, fulde værn/E2E (`0,10 d`) + live-verifikation efter opgradering (`0,10 d`) | `0,20 d` | `1,50 t` | `13,3 %` | **100 %** | **0,10 / 0,20 d** (lokal del færdig i `7.119.0`; live udestår) |
| **Total** | **P46 — Admin-oprydning (Status + Settings)** | **`1,50 d`** | **`11,25 t`** | **`100 %`** | **100 %** | **93,3 % (`1,40 / 1,50 d`)** |

> **Sandhedsgate (`AGENTS.md` §1):** `100 %` (`verified: true`) må først meldes i `projektstatus.json`, når `7.119.0` er bygget via `tools/release.py`, installeret live på WordPress og verificeret visuelt på Status, Settings og System. Uden live-installation slutter Fase F på `0,10 / 0,20 d` (`93,3 %` af `P46`).

---

## 3. Verifikationskriterier pr. testsuite

| Suite / værn | Obligatoriske acceptkriterier (skal alle bestå med exit `0`) |
| --- | --- |
| `find plugins -name "*.php" ... -exec php -l {} +` | `0` syntaksfejl på tværs af alle PHP-filer efter hver redigering. |
| `php plugins/tests/smoke.php` | `0 FAIL` · verificerer `SGAP_Settings::only_posted()`, `TABS`, `legacy_target('sgap-etsy')`, Status (`sgap-statusbar`, `sgap-attn`, `Last 30 days`, `checked:`), System (`page_sgap-system`), Reports/Campaigns/ugemail uden ordrer, og `0` `woocommerce`-træf i `plugins/steamgears-autopilot/`. |
| `plugins/tests/menu.php` (via `smoke.php`) | Status nr. 1, Settings nr. 2, ufærdig Setup synlig med badge, færdig Setup + øvrige registrerede sider har `sgap-menu-hidden` i `[4]` uden tabte sider. |
| `plugins/tests/coach.php` (via `smoke.php`) | `SGAP_Coach::draw()` / `learn()` med `200` klik og `0` ordrer genererer **ingen** `channel_zero`- eller `angle_zero`-regel; `brief()` indeholder ikke `order`; rangering følger klik; `/snapshot` + `agent-brief` bevarer kontraktnøgler. |
| `plugins/tests/roi.php` (via `smoke.php`) | `page_sgap-reports` viser `published` og `clicks` pr. kanal og indeholder hverken `ROAS`, `Revenue` eller `Recent Attributed Conversions`. |
| `plugins/tests/assets.php` (via `smoke.php`) | `assets/status.css` `< 150` linjer med `prefers-color-scheme` + `forced-colors`; enqueues kun på `toplevel_page_steamgears-autopilot` og `*_page_sgap-settings` (aldrig på `sgap-queue` eller `edit.php`); `0` inline `<style>`. |
| `python3 tools/wp_deploy_requests_e2e.py --fresh` | `22/22 PASS` mod `page=sgap-system` + pretty REST `/wp-json/sgap/v1/deploy-requests`. |
| `python3 tools/wp_cc_keys_e2e.py --fresh` | `17/17 PASS` mod `page=sgap-system` + `403` for `subscriber` på både Status og System. |
| `tools/patch_notes.py --check`, `tools/fejlscan.py`, `tools/release.py --check --guards`, `projektstatus.py --check`, `tools/samtalepunkter.py --check` | Alle `0` fejl og `0` `.zip`-filer i `plugins/`. |
