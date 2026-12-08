#!/usr/bin/env python3
"""wp_deploy_requests_e2e.py — P33's plugin-halvdel: formularen og de to REST-ruter, målt rigtigt.

P33 stod på 0,15 af 0,20 d. Koden (7.105.0) lader ejeren skrive et søgeord på
System → Command Center, hvorefter Command Center (v7.88.0, `plugin_requests.py`) poller
sitet hvert 5. minut:

    GET  /wp-json/sgap/v1/deploy-requests        → {"requests": [{id, keyword, language,
                                                     monetization, created_at, status}]}
    POST /wp-json/sgap/v1/deploy-requests/{id}   {status, message, deployment_id} → {"ok": true}

Begge ruter kræver `manage_options`, og Command Center kalder dem med en
applikationsadgangskode — samme slags credential parringen udsteder. Det, der ikke var målt,
var netop den kæde på et rigtigt site: formularens admin-post, det gemte søgeord, CC's
REST-kald med application password, og den tilstand og besked ejeren ser bagefter.

Der er **ingen udgående HTTP fra plugin'et** i denne post — broen er envejs
(Command Center → site). Derfor er det CC's faktiske kald til sitet der måles: endpointet,
`Authorization: Basic` med app-adgangskoden, kroppen CC sender, svaret sitet giver, og
fejlvejene 401/403/404/400.

    python3 tools/wp_deploy_requests_e2e.py
    python3 tools/wp_deploy_requests_e2e.py --fresh --json /tmp/deploy.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import json
import re
import shutil
import sys
import tempfile
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_e2e_env as env  # noqa: E402  — samme engangssite som de syv andre e2e-kørsler

KEYWORD = "kaffekværn guide"
KEYWORD_TYPED = "kaffekværn    guide"  # flere mellemrum: skal gemmes som ét
MORE = ["espresso maskine", "mælkekande", "tamper", "kaffebønner"]
LIMIT_KEYWORD = "grinder"
CONTRACT = ["id", "keyword", "language", "monetization", "created_at", "status"]

SETUP_PHP = """<?php
// tools/wp_deploy_requests_e2e.py — P33: rigtigt site, rigtig option, rigtig app-adgangskode.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if (!class_exists('WP_Application_Passwords')) {
    require_once ABSPATH . WPINC . '/class-wp-application-passwords.php';
}

// Pretty permalinks, så Command Centers egen URL (/wp-json/...) er den der måles.
update_option('permalink_structure', '/%postname%/');
flush_rewrite_rules(false);
delete_option(SGAP_Deploy_Requests::OPTION);
delete_option(SGAP_Deploy_Requests::OPTION . '_lock');

$reader = get_user_by('login', '{reader}');
if (!$reader) {
    $made = wp_insert_user([
        'user_login' => '{reader}',
        'user_pass' => wp_generate_password(24, true),
        'user_email' => '{reader}@example.com',
        'role' => 'subscriber',
    ]);
    if (is_wp_error($made)) {
        fwrite(STDERR, 'wp_insert_user: ' . $made->get_error_message() . "\\n");
        exit(1);
    }
    $reader = get_user_by('id', (int) $made);
}

WP_Application_Passwords::delete_all_application_passwords(1);
WP_Application_Passwords::delete_all_application_passwords((int) $reader->ID);
$admin = WP_Application_Passwords::create_new_application_password(1, ['name' => 'Command Center (e2e)']);
$sub = WP_Application_Passwords::create_new_application_password((int) $reader->ID, ['name' => 'Command Center reader (e2e)']);
if (is_wp_error($admin) || is_wp_error($sub)) {
    fwrite(STDERR, 'app password: ' . (is_wp_error($admin) ? $admin : $sub)->get_error_message() . "\\n");
    exit(1);
}

echo json_encode([
    'admin_password' => $admin[0],
    'reader' => $reader->user_login,
    'reader_password' => $sub[0],
    'rest' => rest_url('sgap/v1/deploy-requests'),
    'app_passwords' => wp_is_application_passwords_available(),
], JSON_UNESCAPED_SLASHES) . "\\n";
"""

FORM_PHP = """<?php
// tools/wp_deploy_requests_e2e.py — formularen på System → Command Center, gennem admin-post.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=steamgears-autopilot';
require dirname(__DIR__) . '/wp-load.php';
wp_set_current_user(1);

$out = ['checks' => [], 'notes' => [], 'requests' => [], 'for_cc' => [], 'html' => '',
        'wordpress' => get_bloginfo('version'), 'plugin' => defined('SGAP_VERSION') ? SGAP_VERSION : null];
function e2e(string $name, bool $ok, string $detail = ''): void {
    global $out;
    $out['checks'][] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
}

/** Sender formularen som browseren gør: admin-post med nonce, og fanger redirecten før exit. */
function sgap_submit(array $fields): array {
    static $wired = false;
    if (!$wired) {
        $wired = true;
        add_filter('wp_redirect', static function ($location) {
            throw new RuntimeException('REDIRECT:' . $location);
        });
        add_filter('wp_die_handler', static function () {
            return static function ($message = '', $title = '', $args = []) {
                throw new RuntimeException('DIE:' . wp_strip_all_tags((string) $message));
            };
        });
    }
    $_POST = array_merge([
        'action' => SGAP_Deploy_Requests::ADD_ACTION,
        '_wpnonce' => wp_create_nonce(SGAP_Deploy_Requests::ADD_ACTION),
    ], $fields);
    $_REQUEST = $_POST;
    $raw = '';
    try {
        do_action('admin_post_' . SGAP_Deploy_Requests::ADD_ACTION);
        $raw = 'NO-EXIT: formularen vendte tilbage uden redirect';
    } catch (Throwable $caught) {
        $raw = $caught->getMessage();
    }
    $answer = ['raw' => $raw, 'note' => '', 'location' => ''];
    if (str_starts_with($raw, 'REDIRECT:')) {
        $answer['location'] = substr($raw, 9);
        parse_str((string) parse_url($answer['location'], PHP_URL_QUERY), $query);
        $answer['note'] = sanitize_text_field(rawurldecode((string) ($query['sgap_deploy_note'] ?? '')));
    }
    return $answer;
}

/** Det dashboardet ville vise, med beskeden sat som formularen sender den. */
function sgap_dashboard(string $note): string {
    $_GET = ['page' => 'steamgears-autopilot', 'sgap_deploy_note' => rawurlencode($note)];
    $_REQUEST = $_GET;
    return SGAP_Deploy_Requests::dashboard_form();
}

$first = sgap_submit(['keyword' => '{typed}', 'language' => 'en', 'monetization' => 'affiliate']);
$items = SGAP_Deploy_Requests::all();
$out['notes']['første'] = $first;
$out['requests'] = $items;
$stored = $items[0] ?? [];
$out['html'] = sgap_dashboard($first['note']);

e2e('formularen gemte søgeordet som en anmodning med sprog og indtjeningsform',
    count($items) === 1 && ($stored['keyword'] ?? '') === '{keyword}'
    && ($stored['language'] ?? '') === 'en' && ($stored['monetization'] ?? '') === 'affiliate'
    && ($stored['status'] ?? '') === 'pending' && preg_match('/^r_[0-9a-f]{12}$/', (string) ($stored['id'] ?? '')) === 1
    && preg_match('/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}:\\d{2}Z$/', (string) ($stored['created_at'] ?? '')) === 1,
    wp_json_encode($stored, JSON_UNESCAPED_UNICODE));
e2e('formularen rensede mellemrummene i søgeordet som add() gør',
    ($stored['keyword'] ?? '') === '{keyword}' && '{typed}' !== '{keyword}',
    'skrevet «{typed}» · gemt «' . ($stored['keyword'] ?? '') . '»');
e2e('brugeren blev sendt tilbage til dashboardet med beskeden om hvad der sker nu',
    $first['note'] === 'Søgeordet venter på Command Center (tjekkes hvert 5. minut).'
    && str_contains($first['location'], 'page=steamgears-autopilot'),
    $first['note'] . ' · ' . substr($first['location'], 0, 120));
e2e('dashboardet viser søgeordet og at det venter på Command Center',
    str_contains($out['html'], '{keyword}') && str_contains($out['html'], 'Venter på Command Center')
    && str_contains($out['html'], 'Send til Command Center'),
    'HTML ' . strlen($out['html']) . ' tegn · «Venter på Command Center» ' . (str_contains($out['html'], 'Venter på Command Center') ? 'ja' : 'nej'));

$dupe = sgap_submit(['keyword' => '{keyword}', 'language' => 'da', 'monetization' => 'informational']);
$out['notes']['dublet'] = $dupe;
e2e('samme søgeord igen afvises med beskeden, og der gemmes ingen dublet',
    $dupe['note'] === 'Søgeordet venter allerede på Command Center.'
    && count(SGAP_Deploy_Requests::all()) === 1,
    $dupe['note'] . ' · ' . count(SGAP_Deploy_Requests::all()) . ' anmodning');

foreach ({more} as $keyword) {
    sgap_submit(['keyword' => $keyword, 'language' => 'da', 'monetization' => 'informational']);
}
$full = sgap_submit(['keyword' => '{limit}', 'language' => 'da', 'monetization' => 'informational']);
$out['notes']['grænse'] = $full;
e2e('grænsen på fem åbne søgeord håndhæves med den besked ejeren kan handle på',
    $full['note'] === 'Der venter allerede ' . SGAP_Deploy_Requests::MAX_OPEN . ' søgeord. Vent til Command Center har taget dem.'
    && count(SGAP_Deploy_Requests::all()) === SGAP_Deploy_Requests::MAX_OPEN,
    $full['note'] . ' · ' . count(SGAP_Deploy_Requests::all()) . ' åbne');

$bad_lang = sgap_submit(['keyword' => 'ukendt sprog', 'language' => 'xx', 'monetization' => 'informational']);
$out['notes']['sprog'] = $bad_lang;
e2e('et ukendt sprog afvises frem for at blive gættet',
    $bad_lang['note'] === 'Ukendt sprog.' && count(SGAP_Deploy_Requests::all()) === SGAP_Deploy_Requests::MAX_OPEN,
    $bad_lang['note'] . ' · ' . count(SGAP_Deploy_Requests::all()) . ' anmodninger');

$items = SGAP_Deploy_Requests::all();
$ids = array_map(static fn($r) => (string) $r['id'], $items);
$out['requests'] = $items;
$out['for_cc'] = SGAP_Deploy_Requests::for_cc();
e2e('de fem anmodninger har hver sit id og står klar til Command Center',
    count(array_unique($ids)) === SGAP_Deploy_Requests::MAX_OPEN && count($out['for_cc']) === SGAP_Deploy_Requests::MAX_OPEN,
    implode(', ', $ids));

echo 'SGAP_DEPLOY_FORM ' . wp_json_encode($out, JSON_UNESCAPED_UNICODE) . "\\n";
"""

STATE_PHP = """<?php
// tools/wp_deploy_requests_e2e.py — tilstanden og det dashboardet viser efter CC's kald.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=steamgears-autopilot';
require dirname(__DIR__) . '/wp-load.php';
wp_set_current_user(1);

$user = get_user_by('id', 1);
$passwords = (array) get_user_meta(1, '_application_passwords', true);
$reader = get_user_by('login', '{reader}');
echo json_encode([
    'requests' => SGAP_Deploy_Requests::all(),
    'for_cc' => SGAP_Deploy_Requests::for_cc(),
    'html' => SGAP_Deploy_Requests::dashboard_form(),
    'passwords' => array_values(array_map(static fn($p) => [
        'name' => (string) ($p['name'] ?? ''),
        'last_used' => (int) ($p['last_used'] ?? 0),
        'last_ip' => (string) ($p['last_ip'] ?? ''),
    ], $passwords)),
    'reader' => $reader ? $reader->user_login : null,
    'reader_passwords' => $reader ? (int) count((array) get_user_meta((int) $reader->ID, '_application_passwords', true)) : 0,
], JSON_UNESCAPED_UNICODE) . "\\n";
"""


def main() -> int:
    parser = argparse.ArgumentParser(description="P33: formularen og de to REST-ruter målt på et rigtigt site.")
    parser.add_argument("--dir", default="/tmp/sgap-deploy-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær (ellers PHP_BIN, php, .tools/php)")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON til denne fil")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    port = args.port or env.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-deploy-pkg-"))

    env.log(f"== Miljø: {directory}")
    zip_path, version, source = env.plugin_package(None, build_dir)
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)
    env.log(f"   WordPress {wordpress} · plugin {plugin_version} fra {source} · http://127.0.0.1:{port}")

    results: list[dict] = []
    payloads: dict[str, dict] = {}

    def record(name: str, ok: bool, measured: str) -> None:
        results.append({"check": name, "ok": ok, "measured": measured})
        env.log(("PASS " if ok else "FAIL ") + name + " — " + measured)

    reader = "cc-reader"
    with env.server(php, directory, port):
        setup = env.json_helper(php, directory, "deploy-setup.php", env.render(
            SETUP_PHP, host=f"127.0.0.1:{port}", reader=reader))
        payloads["setup"] = setup
        api = f"http://127.0.0.1:{port}/wp-json/sgap/v1/deploy-requests"
        auth = (env.ADMIN_USER, str(setup["admin_password"]))

        form = env.json_helper(php, directory, "deploy-form.php", env.render(
            FORM_PHP, host=f"127.0.0.1:{port}", keyword=KEYWORD, typed=KEYWORD_TYPED,
            more="[" + ", ".join("'" + word + "'" for word in MORE) + "]", limit=LIMIT_KEYWORD),
            marker="SGAP_DEPLOY_FORM ", timeout=180)
        payloads["form"] = form
        for item in form["checks"]:
            record(item["name"], item["ok"], item["detail"])

        first_id = str(form["requests"][0]["id"])
        status, body = env.http("GET", api, auth=auth)
        listed = {}
        try:
            listed = json.loads(body)
        except json.JSONDecodeError:
            pass
        requests = listed.get("requests") or []
        record("CC's poll på /wp-json/sgap/v1/deploy-requests svarer 200 med de fem åbne søgeord",
               status == 200 and len(requests) == 5 and [r.get("keyword") for r in requests][0] == KEYWORD,
               f"{status} · {len(requests)} anmodninger · første «{(requests[0].get('keyword') if requests else '—')}»")
        record("svaret har præcis kontraktens seks felter — ingen interne felter lækket",
               bool(requests) and all(sorted(r.keys()) == sorted(CONTRACT) for r in requests)
               and not any("message" in r or "deployment_id" in r for r in requests),
               json.dumps(requests[0], ensure_ascii=False) if requests else "—")

        status, body = env.http("GET", api)
        record("uden credential svarer ruten 401 og lækker ingen søgeord",
               status == 401 and KEYWORD not in body, f"{status} · {env.snippet(body)}")

        status, body = env.http("GET", api, auth=(reader, str(setup["reader_password"])))
        record("en abonnents app-adgangskode giver 403 — ruten kræver manage_options",
               status == 403 and KEYWORD not in body, f"{status} · {env.snippet(body)}")

        status, body = env.http("POST", api + "/" + first_id, {
            "status": "drafts",
            "message": "<b>Plan klar</b> " + "x" * 300,
            "deployment_id": 42,
        }, auth=auth)
        record("CC's status-POST på /deploy-requests/<id> svarer {'ok': true}",
               status == 200 and body.strip().startswith("{") and json.loads(body or "{}").get("ok") is True,
               f"{status} · {env.snippet(body)}")

        drafts_state = env.json_helper(php, directory, "deploy-state.php", env.render(
            STATE_PHP, host=f"127.0.0.1:{port}", reader=reader))
        best = {}
        for item in drafts_state["requests"]:
            if str(item["id"]) == first_id:
                best = item
        record("dashboardet viser «Kladder klar til godkendelse» og CC's besked på søgeordet",
               "Kladder klar til godkendelse" in drafts_state["html"] and "Plan klar" in drafts_state["html"]
               and KEYWORD in drafts_state["html"],
               "HTML " + str(len(drafts_state["html"])) + " tegn · «Kladder klar til godkendelse» "
               + ("ja" if "Kladder klar til godkendelse" in drafts_state["html"] else "nej"))
        record("den rapporterede status, besked og deployment-id står i optionen",
               best.get("status") == "drafts" and int(best.get("deployment_id") or 0) == 42
               and len(str(best.get("message") or "")) == 300 and "<b>" not in str(best.get("message") or "")
               and str(best.get("updated_at") or "") != str(best.get("created_at") or ""),
               json.dumps({k: best.get(k) for k in ("status", "deployment_id", "updated_at")}, ensure_ascii=False)
               + f" · besked {len(str(best.get('message') or ''))} tegn, HTML strippet")

        status, body = env.http("GET", api, auth=auth)
        after_drafts = json.loads(body or "{}").get("requests") or []
        record("en anmodning med status drafts bliver stadig tilbudt CC",
               status == 200 and len(after_drafts) == 5 and any(r["id"] == first_id for r in after_drafts),
               f"{status} · {len(after_drafts)} anmodninger · {first_id} "
               + ("med" if any(r["id"] == first_id for r in after_drafts) else "uden"))

        status, body = env.http("POST", api + "/" + first_id, {"status": "live"}, auth=auth)
        status_after, body_after = env.http("GET", api, auth=auth)
        live_left = json.loads(body_after or "{}").get("requests") or []
        record("en afsluttet anmodning (live) forsvinder fra listen CC ser",
               status == 200 and status_after == 200 and len(live_left) == 4
               and not any(r["id"] == first_id for r in live_left),
               f"{status} → {status_after} · {len(live_left)} tilbage · {first_id} væk")

        status, body = env.http("POST", api + "/r_doesnotexist", {"status": "drafts"}, auth=auth)
        record("en ukendt id svarer 404 med beskeden, ikke 200",
               status == 404 and "Unknown request." in body, f"{status} · {env.snippet(body)}")

        status, body = env.http("POST", api + "/" + str(live_left[0]["id"]) if live_left else api, {"status": "banana"}, auth=auth)
        record("en ukendt status svarer 400 med beskeden",
               status == 400 and "Unknown status." in body, f"{status} · {env.snippet(body)}")

        status, body = env.http("POST", api + "/" + (str(live_left[0]["id"]) if live_left else "r_none"), {"status": "drafts"})
        record("en skrivning uden credential afvises med 401",
               status == 401, f"{status} · {env.snippet(body)}")

        state = env.json_helper(php, directory, "deploy-state.php", env.render(
            STATE_PHP, host=f"127.0.0.1:{port}", reader=reader))
        payloads["state"] = state
        best_after = {}
        for item in state["requests"]:
            if str(item["id"]) == first_id:
                best_after = item
        admin_pass = [p for p in state["passwords"] if "Command Center (e2e)" == p["name"]]
        record("WordPress registrerede at app-adgangskoden blev brugt — credential-vejen er ægte",
               bool(admin_pass) and int(admin_pass[0]["last_used"]) > 0 and admin_pass[0]["last_ip"] != "",
               json.dumps(admin_pass, ensure_ascii=False))
        record("dashboardet viser «Udgivet», og en senere status uden besked rydder den gamle",
               "Udgivet" in state["html"] and KEYWORD in state["html"] and "Plan klar" not in state["html"]
               and str(best_after.get("message") or "") == "",
               "HTML " + str(len(state["html"])) + " tegn · besked efter «live»: "
               + json.dumps(best_after.get("message"), ensure_ascii=False))

    passed = sum(1 for item in results if item["ok"])
    total = len(results)
    env.log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · PHP {env.php_version(php)}")
    if args.json:
        env.write_report(args.json, {
            "wordpress": wordpress,
            "plugin": plugin_version,
            "php": env.php_version(php),
            "phases": payloads,
            "passed": passed,
            "total": total,
            "checks": results,
        })
    shutil.rmtree(build_dir, ignore_errors=True)
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
