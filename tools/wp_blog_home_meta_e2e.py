#!/usr/bin/env python3
"""wp_blog_home_meta_e2e.py — 7.118.2 E2E for forside-Rank Math-bro på frisk WordPress 7.2.

Bygger et engangs-WordPress 7.2 + SQLite med `tools/wp_e2e_env.py` og den byggede release-zip
af `Steamgears Autopilot` (7.118.2+) og tester `site-info`, `get-blog-home-meta` og
`update-blog-home-meta` mod friske WordPress/Rank Math-tilstande:

  1. without_rank_math     — `show_on_front` slettet / sat til '' normaliseres til `'posts'`
                             i `SGAP_MCP_Tools::site_info()` (og `steamgears-tools/site-info`),
                             mens `get-blog-home-meta` afviser med `sgap_blog_home_unavailable`.
  2. fresh_rank_math_unset — Rank Math-stub aktiv (`RANK_MATH_VERSION`) og optionen
                             `rank-math-options-titles` slet ikke oprettet endnu (`false`) samt
                             `show_on_front = ''`: `get-blog-home-meta` returnerer
                             `{'title': '', 'description': ''}` uden 409.
  3. apply_and_undo        — `update-blog-home-meta` opretter `rank-math-options-titles` fra tom
                             tilstand, afviser stale `expected_*` med `sgap_blog_home_changed` (409),
                             afviser markup med `sgap_blog_home_invalid` (400), og fortryd
                             gendanner tilbage til `''` / `''`.
  4. partial_and_guards    — Delvist array med `null` manglende felter normaliseres til `''`
                             mens øvrige nøgler bevares; ikke-array skalar og ugyldig felttype
                             giver `sgap_blog_home_missing` (409); statisk forside (`'page'`)
                             rapporteres som `'page'` i `site-info` og afvises med 409 i
                             `get-blog-home-meta`; REST-abilities og permission-callback tjekkes.

    python3 tools/wp_blog_home_meta_e2e.py
    python3 tools/wp_blog_home_meta_e2e.py --fresh --json /tmp/wp_blog_home_meta.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import json
import shutil
import sys
import tempfile
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_e2e_env as env  # noqa: E402

RANKMATH_STUB_MU = """<?php
// Rank Math stub for wp_blog_home_meta_e2e.py — simulerer aktiv Rank Math uden at gemme optionen.
if (!defined('RANK_MATH_VERSION')) {
    define('RANK_MATH_VERSION', '1.0.284-e2e');
}
"""

PHASE_PHP = r"""<?php
// tools/wp_blog_home_meta_e2e.py — 7.118.2: site-info, get-blog-home-meta & update-blog-home-meta i WP 7.2.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
if (!class_exists('WP_Application_Passwords')) {
    require_once ABSPATH . WPINC . '/class-wp-application-passwords.php';
}

$phase = '{phase}';
$out = [
    'phase' => $phase,
    'wordpress' => get_bloginfo('version'),
    'php' => PHP_VERSION,
    'plugin' => defined('SGAP_VERSION') ? SGAP_VERSION : null,
    'rank_math' => defined('RANK_MATH_VERSION') ? RANK_MATH_VERSION : null,
    'checks' => [],
];
function e2e(string $name, bool $ok, string $detail = ''): void {
    global $out;
    $out['checks'][] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
}

wp_set_current_user(1);

if ($phase === 'no_rank_math') {
    delete_option('rank-math-options-titles');
    delete_option('show_on_front');
    $info_deleted = SGAP_MCP_Tools::site_info();
    update_option('show_on_front', '');
    $info_empty = SGAP_MCP_Tools::site_info();
    $ability_info = function_exists('wp_get_ability') ? wp_get_ability('steamgears-tools/site-info') : null;
    $via_ability = $ability_info ? $ability_info->execute([]) : null;
    $no_rm = SGAP_MCP_Tools::get_blog_home_meta();

    e2e('without_rm: slettet show_on_front giver posts i site_info()',
        ($info_deleted['front_page']['show_on_front'] ?? null) === 'posts',
        wp_json_encode($info_deleted['front_page'] ?? null));
    e2e('without_rm: tom show_on_front giver posts i site_info() og ability',
        ($info_empty['front_page']['show_on_front'] ?? null) === 'posts'
        && is_array($via_ability) && ($via_ability['front_page']['show_on_front'] ?? null) === 'posts',
        wp_json_encode($via_ability['front_page'] ?? null));
    e2e('without_rm: get-blog-home-meta kræver Rank Math (sgap_blog_home_unavailable)',
        is_wp_error($no_rm) && $no_rm->get_error_code() === 'sgap_blog_home_unavailable',
        is_wp_error($no_rm) ? $no_rm->get_error_code() : wp_json_encode($no_rm));
}

if ($phase === 'with_rank_math') {
    // Opsæt subscriber + app-password til REST/permission-verifikation.
    $sub = get_user_by('login', 'rm-sub');
    if (!$sub) {
        $sid = wp_insert_user(['user_login' => 'rm-sub', 'user_pass' => 'sub-pass-e2e', 'user_email' => 'rm-sub@example.com', 'role' => 'subscriber']);
        $sub = get_user_by('id', (int) $sid);
    }
    WP_Application_Passwords::delete_all_application_passwords(1);
    $app_pw = WP_Application_Passwords::create_new_application_password(1, ['name' => 'BlogHome E2E']);
    $out['admin_password'] = is_array($app_pw) ? $app_pw[0] : '';

    // 1. Frisk tilstand: show_on_front = '' og rank-math-options-titles slet ikke sat (false).
    delete_option('rank-math-options-titles');
    update_option('show_on_front', '');

    $ab_info = wp_get_ability('steamgears-tools/site-info');
    $ab_get = wp_get_ability('steamgears-tools/get-blog-home-meta');
    $ab_upd = wp_get_ability('steamgears-tools/update-blog-home-meta');
    $info = $ab_info ? $ab_info->execute([]) : null;
    $read0 = $ab_get ? $ab_get->execute() : null;
    e2e('fresh_rm: site-info normaliserer tom show_on_front til posts',
        is_array($info) && ($info['front_page']['show_on_front'] ?? null) === 'posts' && ($info['versions']['rank_math'] ?? null) === '1.0.284-e2e',
        wp_json_encode($info['front_page'] ?? null));
    e2e('fresh_rm: unset rank-math-options-titles med tom show_on_front returnerer tomme strenge',
        $read0 === ['title' => '', 'description' => ''],
        is_wp_error($read0) ? $read0->get_error_code() : wp_json_encode($read0));

    // 2. Apply fra helt tom/unset option + verify DB + stale lock + undo tilbage til ''.
    $applied = $ab_upd ? $ab_upd->execute([
        'expected_title' => '',
        'expected_description' => '',
        'title' => 'Steamgears Fresh Home',
        'description' => 'Steampunk crafts and guides from the workshop.',
    ]) : null;
    $opt_after_apply = get_option('rank-math-options-titles');
    e2e('apply: skriver title+description rent fra unset option og verificerer DB',
        $applied === ['title' => 'Steamgears Fresh Home', 'description' => 'Steampunk crafts and guides from the workshop.']
        && is_array($opt_after_apply)
        && ($opt_after_apply['homepage_title'] ?? null) === 'Steamgears Fresh Home'
        && ($opt_after_apply['homepage_description'] ?? null) === 'Steampunk crafts and guides from the workshop.',
        wp_json_encode($applied));

    $stale = $ab_upd ? $ab_upd->execute([
        'expected_title' => '',
        'expected_description' => '',
        'title' => 'Stale overwrite',
    ]) : null;
    e2e('stale: forældet expected_title afvises med sgap_blog_home_changed (409)',
        is_wp_error($stale) && $stale->get_error_code() === 'sgap_blog_home_changed' && ($stale->get_error_data()['status'] ?? 0) === 409,
        is_wp_error($stale) ? $stale->get_error_code() : 'ingen fejl');

    $bad_html = $ab_upd ? $ab_upd->execute([
        'expected_title' => 'Steamgears Fresh Home',
        'expected_description' => 'Steampunk crafts and guides from the workshop.',
        'title' => '<script>alert(1)</script>',
    ]) : null;
    e2e('invalid: HTML-markup afvises med sgap_blog_home_invalid (400)',
        is_wp_error($bad_html) && $bad_html->get_error_code() === 'sgap_blog_home_invalid' && ($bad_html->get_error_data()['status'] ?? 0) === 400,
        is_wp_error($bad_html) ? $bad_html->get_error_code() : 'ingen fejl');

    $undone = $ab_upd ? $ab_upd->execute([
        'expected_title' => 'Steamgears Fresh Home',
        'expected_description' => 'Steampunk crafts and guides from the workshop.',
        'title' => '',
        'description' => '',
    ]) : null;
    $read_after_undo = $ab_get ? $ab_get->execute() : null;
    e2e('undo: fortryd gendanner begge felter tilbage til tom streng',
        $undone === ['title' => '', 'description' => ''] && $read_after_undo === ['title' => '', 'description' => ''],
        wp_json_encode($read_after_undo));

    // 3. Delvis/null option bevarer øvrige felter; ugyldige typer giver 409 sgap_blog_home_missing.
    update_option('rank-math-options-titles', ['homepage_title' => null, 'keep_flag' => 'stay']);
    $read_partial = $ab_get ? $ab_get->execute() : null;
    $upd_partial = $ab_upd ? $ab_upd->execute([
        'expected_title' => '',
        'expected_description' => '',
        'title' => 'Partial Title',
    ]) : null;
    $opt_partial = get_option('rank-math-options-titles');
    e2e('partial: null/manglende felt normaliseres og keep_flag bevares ved opdatering',
        $read_partial === ['title' => '', 'description' => '']
        && $upd_partial === ['title' => 'Partial Title', 'description' => '']
        && ($opt_partial['keep_flag'] ?? null) === 'stay'
        && ($opt_partial['homepage_description'] ?? null) === '',
        wp_json_encode($opt_partial));

    update_option('rank-math-options-titles', 'corrupt-scalar');
    $err_scalar = $ab_get ? $ab_get->execute() : null;
    update_option('rank-math-options-titles', ['homepage_title' => 42, 'homepage_description' => 'ok']);
    $err_nonstring = $ab_get ? $ab_get->execute() : null;
    e2e('guards: ikke-array skalar og non-string felt returnerer sgap_blog_home_missing (409)',
        is_wp_error($err_scalar) && $err_scalar->get_error_code() === 'sgap_blog_home_missing' && ($err_scalar->get_error_data()['status'] ?? 0) === 409
        && is_wp_error($err_nonstring) && $err_nonstring->get_error_code() === 'sgap_blog_home_missing' && ($err_nonstring->get_error_data()['status'] ?? 0) === 409,
        (is_wp_error($err_scalar) ? $err_scalar->get_error_code() : 'ok') . '/' . (is_wp_error($err_nonstring) ? $err_nonstring->get_error_code() : 'ok'));

    // 4. Statisk forside ('page') afvises i blog_home_settings(), men site-info rapporterer 'page'.
    update_option('rank-math-options-titles', ['homepage_title' => 'T', 'homepage_description' => 'D']);
    update_option('show_on_front', 'page');
    $info_page = $ab_info ? $ab_info->execute([]) : null;
    $static_err = $ab_get ? $ab_get->execute() : null;
    e2e('static_page: site-info viser page og get-blog-home-meta giver 409 unavailable',
        ($info_page['front_page']['show_on_front'] ?? null) === 'page'
        && is_wp_error($static_err) && $static_err->get_error_code() === 'sgap_blog_home_unavailable',
        wp_json_encode($info_page['front_page'] ?? null));

    // 5. Subscriber nægtes adgang af ability permission_callback.
    wp_set_current_user($sub ? (int) $sub->ID : 0);
    $sub_allowed = $ab_upd && method_exists($ab_upd, 'check_permissions') ? $ab_upd->check_permissions([]) : SGAP_MCP_Tools::can_manage();
    wp_set_current_user(1);
    $adm_allowed = $ab_upd && method_exists($ab_upd, 'check_permissions') ? $ab_upd->check_permissions([]) : SGAP_MCP_Tools::can_manage();
    e2e('permissions: admin tilladt og subscriber afvist for blog-home abilities',
        $adm_allowed === true && $sub_allowed === false,
        'adm=' . ($adm_allowed ? '1' : '0') . ' sub=' . ($sub_allowed ? '1' : '0'));

    // Nulstil tilbage til tom frisk tilstand før evt. HTTP REST-check.
    delete_option('rank-math-options-titles');
    update_option('show_on_front', '');
}

echo 'SGAP_BH ' . wp_json_encode($out) . "\n";
"""


def run_phase(php: str, site: Path, host: str, phase: str) -> dict:
    payload = env.run_helper(
        php,
        site,
        f"blog-home-{phase}.php",
        env.render(PHASE_PHP, host=host, phase=phase),
        marker="SGAP_BH ",
        timeout=180,
    )
    return json.loads(payload)


def main() -> int:
    parser = argparse.ArgumentParser(description="7.118.2 E2E: site-info og forside-Rank Math-bro på frisk WordPress 7.2.")
    parser.add_argument("--dir", default="/tmp/sgap-blog-home-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON")
    parser.add_argument("--zip", default=None, help="installér denne zip i stedet for release.py --build-zip")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    port = args.port or env.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-bh-pkg-"))

    env.log(f"== Miljø: {directory}")
    zip_path, version, source = env.plugin_package(args.zip, build_dir)
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)
    env.log(f"   WordPress {wordpress} · plugin {plugin_version} fra {source} ({zip_path.name}) · http://127.0.0.1:{port}")

    mu_dir = directory / "wp-content" / "mu-plugins"
    mu_dir.mkdir(parents=True, exist_ok=True)
    mu_stub = mu_dir / "rank-math-e2e-stub.php"
    if mu_stub.exists():
        mu_stub.unlink()

    results: list[dict] = []

    def collect(payload: dict) -> None:
        phase = payload.get("phase", "")
        for item in payload.get("checks", []):
            results.append({"phase": phase, "check": item["name"], "ok": item["ok"], "measured": item["detail"]})
            env.log(("PASS " if item["ok"] else "FAIL ") + f"[{phase}] {item['name']} — {item['detail']}")

    host = f"127.0.0.1:{port}"
    try:
        # Fase 1: uden Rank Math aktiv
        p1 = run_phase(php, directory, host, "no_rank_math")
        collect(p1)

        # Fase 2: med Rank Math aktiv (mu-plugin stub) på frisk WP 7.2 + REST HTTP-kald
        mu_stub.write_text(RANKMATH_STUB_MU, encoding="utf-8")
        p2 = run_phase(php, directory, host, "with_rank_math")
        collect(p2)

        admin_auth = (env.ADMIN_USER, str(p2.get("admin_password", "")))
        with env.server(php, directory, port) as base:
            # Test også over rigtig HTTP REST Abilities API (WP 6.9+/7.2) hvis eksponeret, samt /wp-json/sgap/v1/snapshot
            st_ab, body_ab = env.http("GET", f"{base}/?rest_route=/wp-abilities/v1/abilities/steamgears-tools/site-info", auth=admin_auth)
            has_ab_rest = st_ab == 200
            if has_ab_rest:
                st_info, body_info = env.http(
                    "GET",
                    f"{base}/?rest_route=/wp-abilities/v1/abilities/steamgears-tools/site-info/run&input%5Binclude_plugins%5D=0",
                    auth=admin_auth,
                )
                ok_info = False
                try:
                    info_json = json.loads(body_info)
                    ok_info = st_info == 200 and (info_json.get("front_page") or {}).get("show_on_front") == "posts"
                except json.JSONDecodeError:
                    ok_info = False
                results.append({"phase": "http_rest", "check": "HTTP GET wp-abilities/v1 site-info/run normaliserer show_on_front=posts", "ok": ok_info, "measured": f"HTTP {st_info} · {env.snippet(body_info, 120)}"})
                env.log(("PASS " if ok_info else "FAIL ") + f"[http_rest] site-info/run — HTTP {st_info} · {env.snippet(body_info, 120)}")

                st_get, body_get = env.http(
                    "GET",
                    f"{base}/?rest_route=/wp-abilities/v1/abilities/steamgears-tools/get-blog-home-meta/run",
                    auth=admin_auth,
                )
                ok_get = False
                try:
                    ok_get = st_get == 200 and json.loads(body_get) == {"title": "", "description": ""}
                except json.JSONDecodeError:
                    ok_get = False
                results.append({"phase": "http_rest", "check": "HTTP GET wp-abilities/v1 get-blog-home-meta/run på frisk WP+RM", "ok": ok_get, "measured": f"HTTP {st_get} · {env.snippet(body_get)}"})
                env.log(("PASS " if ok_get else "FAIL ") + f"[http_rest] get-blog-home-meta/run — HTTP {st_get} · {env.snippet(body_get)}")

                st_post, body_post = env.http(
                    "POST",
                    f"{base}/?rest_route=/wp-abilities/v1/abilities/steamgears-tools/update-blog-home-meta/run",
                    {"input": {"expected_title": "", "expected_description": "", "title": "HTTP Rest Title", "description": "HTTP Rest Desc"}},
                    auth=admin_auth,
                )
                ok_post = False
                try:
                    ok_post = st_post == 200 and json.loads(body_post) == {"title": "HTTP Rest Title", "description": "HTTP Rest Desc"}
                except json.JSONDecodeError:
                    ok_post = False
                results.append({"phase": "http_rest", "check": "HTTP POST wp-abilities/v1 update-blog-home-meta/run apply", "ok": ok_post, "measured": f"HTTP {st_post} · {env.snippet(body_post)}"})
                env.log(("PASS " if ok_post else "FAIL ") + f"[http_rest] update-blog-home-meta/run apply — HTTP {st_post} · {env.snippet(body_post)}")

                st_undo, body_undo = env.http(
                    "POST",
                    f"{base}/?rest_route=/wp-abilities/v1/abilities/steamgears-tools/update-blog-home-meta/run",
                    {"input": {"expected_title": "HTTP Rest Title", "expected_description": "HTTP Rest Desc", "title": "", "description": ""}},
                    auth=admin_auth,
                )
                ok_undo = False
                try:
                    ok_undo = st_undo == 200 and json.loads(body_undo) == {"title": "", "description": ""}
                except json.JSONDecodeError:
                    ok_undo = False
                results.append({"phase": "http_rest", "check": "HTTP POST wp-abilities/v1 update-blog-home-meta/run undo", "ok": ok_undo, "measured": f"HTTP {st_undo} · {env.snippet(body_undo)}"})
                env.log(("PASS " if ok_undo else "FAIL ") + f"[http_rest] update-blog-home-meta/run undo — HTTP {st_undo} · {env.snippet(body_undo)}")
            else:
                # Bekræft pluginets egen REST-flade svarer 200 med rettet plugin-version.
                st_snap, body_snap = env.http("GET", f"{base}/?rest_route=/sgap/v1/snapshot", auth=admin_auth)
                ok_snap = st_snap == 200 and plugin_version in body_snap
                results.append({"phase": "http_rest", "check": "HTTP GET /?rest_route=/sgap/v1/snapshot svarer 200", "ok": ok_snap, "measured": f"HTTP {st_snap} (abilities_rest={st_ab})"})
                env.log(("PASS " if ok_snap else "FAIL ") + f"[http_rest] snapshot HTTP {st_snap} (abilities_rest={st_ab})")
    finally:
        shutil.rmtree(build_dir, ignore_errors=True)

    passed = sum(1 for r in results if r["ok"])
    total = len(results)
    php_ver = env.php_version(php)
    env.log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · PHP {php_ver}")
    if args.json:
        env.write_report(
            args.json,
            {
                "wordpress": wordpress,
                "plugin": plugin_version,
                "php": php_ver,
                "zip": zip_path.name,
                "package_source": source,
                "site": f"http://127.0.0.1:{port}",
                "passed": passed,
                "total": total,
                "checks": results,
            },
        )
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
