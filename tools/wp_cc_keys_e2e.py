#!/usr/bin/env python3
"""wp_cc_keys_e2e.py — P41 (Command Center keys-knap og HMAC-SSO) målt over rigtig HTTP i WordPress 7.2.

P41 (7.115.0) står på 0,075 af 0,10 d med de sidste 0,025 d afventende et live-klik mod Command
Center 7.98+. Dette script måler hele plugin- og WordPress-halvdelen ende-til-ende gennem
WordPress' egne HTTP-indgange (`php -S`, `/wp-login.php` cookies, `/wp-admin/admin.php`,
`/wp-admin/admin-post.php` uden redirect-following, og `/?rest_route=/sgap/v1/...` med
applikationsadgangskode):

  1. fallback_without_link   — uden `sgap_cc_link` (kun `command_center_url`) viser dashboardet
                               *Open Command Center* og fallback-linket *Command Center keys*
                               (`https://cc.example.dk/?tab=moduler#forbindelser`) uden `cc-sso`
                               eller `sgap_cc_login`.
  2. register_link_rest      — `POST /?rest_route=/sgap/v1/cc-link` gemmer linket (`linked: true`),
                               `sgap_cc_link` har `autoload` `'no'`/`'off'` i `wp_options`, og
                               `GET /?rest_route=/sgap/v1/snapshot` melder `command_center.sso: true`
                               uden at lække `secret`.
  3. dashboard_form_markup   — admin-dashboardet indeholder præcis én `<form method="post"
                               action=".../admin-post.php" target="_blank">` med `sgap_cc_login`,
                               gyldigt `_wpnonce`, *Log ind i Command Center*, sekundærknappen
                               `name="to" value="forbindelser"` (*Command Center keys*), og hverken
                               udstedt billet eller secret i HTML'en.
  4. post_303_hmac_ticket    — `POST /wp-admin/admin-post.php` med cookie, nonce og `to=forbindelser`
                               svarer HTTP `303` med `Location: https://cc.example.dk/app/cc-sso?t=...&to=forbindelser`;
                               billetten verificeres kryptografisk i Python (`HMAC-SHA256`), `v=1`,
                               lower-case `email`, `login`, `site`, `exp - iat === 60`, 32-hex `jti`,
                               og gentaget `POST` udsteder ny unik `jti`.
  5. security_gates          — `to=https://evil.example/` og `to=cockpit` udsteder `303` uden
                               `&to=`; `subscriber` får HTTP `403` på både dashboard-siden og
                               `admin-post.php` og ser aldrig knappen; ugyldigt `_wpnonce` giver `403`.
  6. reset_link_fallback     — `POST /?rest_route=/sgap/v1/cc-link` med `{"secret": ""}` sletter
                               `sgap_cc_link`, `POST` til `admin-post.php` svarer `409` med
                               forklaring, og dashboardet falder tilbage til fallback-linket.

    python3 tools/wp_cc_keys_e2e.py
    python3 tools/wp_cc_keys_e2e.py --fresh --json /tmp/wp_cc_keys_e2e.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import base64
import hashlib
import hmac
import http.cookiejar
import json
import re
import shutil
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_e2e_env as env  # noqa: E402

CC_FALLBACK_URL = "https://cc.example.dk"
CC_LINK_URL = "https://cc.example.dk/app"
CC_SECRET = "e2e_cc_link_shared_secret_32chars_ok"
CC_VERSION = "7.98.0"
ADMIN_MIXED_EMAIL = "Admin.E2E@Example.COM"
SUBSCRIBER_USER = "cc-subscriber"
SUBSCRIBER_PASS = "subscriber-e2e-pass"

SETUP_PHP = """<?php
// tools/wp_cc_keys_e2e.py — klargør engangssitet til P41 HTTP/admin E2E.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
if (!class_exists('WP_Application_Passwords')) {
    require_once ABSPATH . WPINC . '/class-wp-application-passwords.php';
}

global $wpdb;
// Blandet store/små bogstaver på admin-e-mail så lowercase-normaliseringen i billetten prøves rigtigt.
$wpdb->update($wpdb->users, ['user_email' => '{admin_email}'], ['ID' => 1]);
clean_user_cache(1);

delete_option(SGAP_CC::LINK);
delete_option(SGAP_CC::SEEN);
SGAP_Settings::set('command_center_url', '{fallback_url}');

$sub = get_user_by('login', '{sub_user}');
if (!$sub) {
    $made = wp_insert_user([
        'user_login' => '{sub_user}',
        'user_pass' => '{sub_pass}',
        'user_email' => '{sub_user}@example.com',
        'role' => 'subscriber',
    ]);
    if (is_wp_error($made)) {
        fwrite(STDERR, 'wp_insert_user: ' . $made->get_error_message() . "\\n");
        exit(1);
    }
    $sub = get_user_by('id', (int) $made);
} else {
    wp_set_password('{sub_pass}', (int) $sub->ID);
    $sub->set_role('subscriber');
}

WP_Application_Passwords::delete_all_application_passwords(1);
$app_pw = WP_Application_Passwords::create_new_application_password(1, ['name' => 'Command Center P41 (e2e)']);
if (is_wp_error($app_pw)) {
    fwrite(STDERR, 'app password: ' . $app_pw->get_error_message() . "\\n");
    exit(1);
}

$admin = get_user_by('id', 1);
echo json_encode([
    'admin_login' => $admin ? $admin->user_login : '',
    'admin_email' => $admin ? $admin->user_email : '',
    'admin_password' => $app_pw[0],
    'subscriber_login' => $sub ? $sub->user_login : '',
    'subscriber_id' => $sub ? (int) $sub->ID : 0,
    'home_url' => home_url('/'),
    'wordpress' => get_bloginfo('version'),
    'plugin' => defined('SGAP_VERSION') ? SGAP_VERSION : null,
], JSON_UNESCAPED_SLASHES) . "\\n";
"""

INSPECT_PHP = """<?php
// tools/wp_cc_keys_e2e.py — læser wp_options.autoload og subscriber-knap direkte fra WP/SQLite.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
global $wpdb;

$row = $wpdb->get_row($wpdb->prepare(
    "SELECT option_name, option_value, autoload FROM {$wpdb->options} WHERE option_name = %s",
    SGAP_CC::LINK
), ARRAY_A);

$sub = get_user_by('login', '{sub_user}');
$prev = get_current_user_id();
if ($sub) {
    wp_set_current_user((int) $sub->ID);
}
$sub_button = SGAP_CC::dashboard_button();
wp_set_current_user($prev);

echo json_encode([
    'exists' => is_array($row),
    'autoload' => is_array($row) ? (string) $row['autoload'] : null,
    'link' => SGAP_CC::link(),
    'sub_button' => $sub_button,
], JSON_UNESCAPED_SLASHES) . "\\n";
"""


class _NoRedirect(urllib.request.HTTPRedirectHandler):
    """Returnerer 301/302/303/307/308 direkte som HTTPError i stedet for at følge dem."""

    def redirect_request(self, req, fp, code, msg, headers, newurl):  # noqa: ARG002
        return None


def make_opener() -> tuple[urllib.request.OpenerDirector, http.cookiejar.CookieJar]:
    jar = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(_NoRedirect(), urllib.request.HTTPCookieProcessor(jar))
    return opener, jar


def opener_http(
    opener: urllib.request.OpenerDirector,
    method: str,
    url: str,
    form: dict[str, str] | None = None,
) -> tuple[int, dict[str, str], str]:
    data = urllib.parse.urlencode(form).encode("utf-8") if form is not None else None
    req = urllib.request.Request(url, data=data, method=method)
    if form is not None:
        req.add_header("Content-Type", "application/x-www-form-urlencoded")
    try:
        with opener.open(req, timeout=60) as resp:
            hdrs = {k.lower(): v for k, v in resp.headers.items()}
            return resp.status, hdrs, resp.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as err:
        hdrs = {k.lower(): v for k, v in err.headers.items()}
        body = err.read().decode("utf-8", "replace")
        err.close()
        return err.code, hdrs, body
    except urllib.error.URLError as err:
        env.die(f"HTTP-kald til {url} fejlede: {err}")


def wp_login(base: str, username: str, password: str) -> tuple[urllib.request.OpenerDirector, http.cookiejar.CookieJar, int, str]:
    opener, jar = make_opener()
    status_get, _hdrs_get, _body_get = opener_http(opener, "GET", f"{base}/wp-login.php")
    if status_get != 200:
        env.die(f"GET /wp-login.php svarede {status_get} for {username}")
    status_post, hdrs_post, body_post = opener_http(
        opener,
        "POST",
        f"{base}/wp-login.php",
        form={
            "log": username,
            "pwd": password,
            "wp-submit": "Log In",
            "testcookie": "1",
            "redirect_to": f"{base}/wp-admin/admin.php?page=steamgears-autopilot",
        },
    )
    return opener, jar, status_post, hdrs_post.get("location", "") + "|" + env.snippet(body_post, 120)


def b64url_decode(token: str) -> bytes:
    pad = "=" * ((4 - len(token) % 4) % 4)
    return base64.urlsafe_b64decode(token + pad)


def verify_ticket(location: str, secret: str, expected_email: str, expected_login: str, expected_site: str, expect_to: str | None) -> tuple[bool, dict, str]:
    parsed = urllib.parse.urlparse(location)
    qs = urllib.parse.parse_qs(parsed.query, keep_blank_values=True)
    base_ok = f"{parsed.scheme}://{parsed.netloc}{parsed.path}" == f"{CC_LINK_URL}/cc-sso"
    if not base_ok:
        return False, {}, f"uventet URL-base i Location: {location}"
    if expect_to is None:
        if "to" in qs:
            return False, {}, f"forventede ingen 'to'-parameter, fik {qs['to']}"
    else:
        if qs.get("to") != [expect_to]:
            return False, {}, f"forventede to={expect_to!r}, fik {qs.get('to')!r}"
    tickets = qs.get("t") or []
    if len(tickets) != 1 or "." not in tickets[0]:
        return False, {}, f"mangler gyldig 't'-billet i {location}"
    payload_b64, sig_b64 = tickets[0].split(".", 1)
    expected_sig = hmac.new(secret.encode("utf-8"), payload_b64.encode("ascii"), hashlib.sha256).digest()
    try:
        actual_sig = b64url_decode(sig_b64)
        payload_raw = b64url_decode(payload_b64).decode("utf-8")
        payload = json.loads(payload_raw)
    except Exception as exc:  # noqa: BLE001
        return False, {}, f"kunne ikke dekode billet: {exc}"

    sig_ok = hmac.compare_digest(expected_sig, actual_sig)
    now = int(time.time())
    jti = str(payload.get("jti", ""))
    checks = [
        ("hmac", sig_ok),
        ("v==1", payload.get("v") == 1),
        ("email_lower", payload.get("email") == expected_email.lower() and payload.get("email") == str(payload.get("email", "")).lower()),
        ("login", payload.get("login") == expected_login),
        ("site", payload.get("site") == expected_site),
        ("ttl==60", isinstance(payload.get("iat"), int) and isinstance(payload.get("exp"), int) and payload["exp"] - payload["iat"] == 60),
        ("iat_recent", isinstance(payload.get("iat"), int) and abs(payload["iat"] - now) <= 30),
        ("jti_32hex", re.fullmatch(r"[0-9a-f]{32}", jti) is not None),
        ("no_secret", secret not in payload_raw),
    ]
    failed = [name for name, ok in checks if not ok]
    detail = f"hmac={sig_ok} v={payload.get('v')} email={payload.get('email')} site={payload.get('site')} ttl={int(payload.get('exp', 0)) - int(payload.get('iat', 0))} jti={jti}"
    return (not failed), payload, (detail if not failed else f"fejl {failed}: {detail}")


def extract_cc_form(html: str) -> tuple[list[str], str | None]:
    """Finder alle <form method="post" action="...admin-post.php" target="_blank"> og udtrækker _wpnonce."""
    forms = re.findall(
        r'<form\b[^>]*method=["\']post["\'][^>]*action=["\'][^"\']*admin-post\.php["\'][^>]*target=["\']_blank["\'][^>]*>.*?</form>',
        html,
        flags=re.IGNORECASE | re.DOTALL,
    )
    if not forms:
        # Tillad vilkårlig attributrækkefølge i <form>
        candidates = re.findall(r"<form\b[^>]*>.*?</form>", html, flags=re.IGNORECASE | re.DOTALL)
        forms = [
            f
            for f in candidates
            if re.search(r'\bmethod=["\']post["\']', f, re.I)
            and re.search(r'\baction=["\'][^"\']*admin-post\.php["\']', f, re.I)
            and re.search(r'\btarget=["\']_blank["\']', f, re.I)
        ]
    nonce = None
    if len(forms) == 1:
        m = re.search(r'<input\b[^>]*\bname=["\']_wpnonce["\'][^>]*\bvalue=["\']([^"\']+)["\']', forms[0], re.I)
        if not m:
            m = re.search(r'<input\b[^>]*\bvalue=["\']([^"\']+)["\'][^>]*\bname=["\']_wpnonce["\']', forms[0], re.I)
        if m:
            nonce = m.group(1)
    return forms, nonce


def main() -> int:
    parser = argparse.ArgumentParser(description="P41: Command Center keys-knap og HMAC-billet i WordPress 7.2.")
    parser.add_argument("--dir", default="/tmp/sgap-cc-keys-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON")
    parser.add_argument("--zip", default=None, help="installér denne zip i stedet for release.py --build-zip")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    port = args.port or env.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-cckeys-pkg-"))

    env.log(f"== Miljø: {directory}")
    zip_path, version, source = env.plugin_package(args.zip, build_dir)
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)
    env.log(f"   WordPress {wordpress} · plugin {plugin_version} fra {source} ({zip_path.name}) · http://127.0.0.1:{port}")

    results: list[dict] = []
    details: dict[str, object] = {}

    def record(name: str, ok: bool, measured: str, scenario: str) -> None:
        results.append({"scenario": scenario, "check": name, "ok": ok, "measured": measured})
        env.log(("PASS " if ok else "FAIL ") + f"[{scenario}] {name} — {measured}")

    host = f"127.0.0.1:{port}"
    try:
        with env.server(php, directory, port) as base:
            setup = env.json_helper(
                php,
                directory,
                "cc-keys-setup.php",
                env.render(
                    SETUP_PHP,
                    host=host,
                    admin_email=ADMIN_MIXED_EMAIL,
                    fallback_url=CC_FALLBACK_URL,
                    sub_user=SUBSCRIBER_USER,
                    sub_pass=SUBSCRIBER_PASS,
                ),
            )
            details["setup"] = {k: v for k, v in setup.items() if k != "admin_password"}
            admin_auth = (env.ADMIN_USER, str(setup["admin_password"]))
            expected_site = f"{base}/"
            status_url = f"{base}/wp-admin/admin.php?page=steamgears-autopilot"
            system_url = f"{base}/wp-admin/admin.php?page=sgap-system"
            admin_post_url = f"{base}/wp-admin/admin-post.php"
            cc_link_rest = f"{base}/?rest_route=/sgap/v1/cc-link"
            snapshot_rest = f"{base}/?rest_route=/sgap/v1/snapshot"

            # Log ind som admin og subscriber via rigtig /wp-login.php
            admin_opener, admin_jar, admin_login_code, admin_login_info = wp_login(base, env.ADMIN_USER, env.ADMIN_PASS)
            admin_cookie_names = [c.name for c in admin_jar]
            record(
                "admin-login via /wp-login.php sætter session-cookies",
                admin_login_code == 302 and any(n.startswith("wordpress_logged_in_") for n in admin_cookie_names),
                f"HTTP {admin_login_code} · cookies={len(admin_cookie_names)} ({admin_login_info[:80]})",
                "setup",
            )

            sub_opener, sub_jar, sub_login_code, _sub_info = wp_login(base, SUBSCRIBER_USER, SUBSCRIBER_PASS)
            record(
                "subscriber-login via /wp-login.php sætter session-cookies",
                sub_login_code == 302 and any(c.name.startswith("wordpress_logged_in_") for c in sub_jar),
                f"HTTP {sub_login_code} · cookies={len(list(sub_jar))}",
                "setup",
            )

            # ---- Scenarie 1: Fallback uden CC-link ----
            st, _hdrs, dash_fallback = opener_http(admin_opener, "GET", system_url)
            expected_href = f'href="{CC_FALLBACK_URL}/?tab=moduler#forbindelser"'
            record(
                "fallback-systemside viser Open Command Center og Command Center keys uden cc-sso/sgap_cc_login",
                st == 200
                and "Open Command Center" in dash_fallback
                and "Command Center keys" in dash_fallback
                and expected_href in dash_fallback
                and "cc-sso" not in dash_fallback
                and "sgap_cc_login" not in dash_fallback,
                f"HTTP {st} · href_match={expected_href in dash_fallback} · cc_sso={dash_fallback.count('cc-sso')} · sgap_cc_login={dash_fallback.count('sgap_cc_login')}",
                "1_fallback_without_link",
            )

            # ---- Scenarie 2: Link-registrering via POST /?rest_route=/sgap/v1/cc-link ----
            st_link, body_link = env.http(
                "POST",
                cc_link_rest,
                {"url": CC_LINK_URL, "secret": CC_SECRET, "version": CC_VERSION},
                auth=admin_auth,
            )
            link_json = {}
            try:
                link_json = json.loads(body_link)
            except json.JSONDecodeError:
                pass
            record(
                "POST /?rest_route=/sgap/v1/cc-link gemmer link med HTTP 200 og linked=true",
                st_link == 200 and link_json.get("linked") is True and link_json.get("url") == CC_LINK_URL,
                f"HTTP {st_link} · {env.snippet(body_link)}",
                "2_register_link_rest",
            )

            inspect_linked = env.json_helper(
                php,
                directory,
                "cc-keys-inspect-linked.php",
                env.render(INSPECT_PHP, host=host, sub_user=SUBSCRIBER_USER),
            )
            details["inspect_linked"] = {
                "exists": inspect_linked.get("exists"),
                "autoload": inspect_linked.get("autoload"),
                "url": (inspect_linked.get("link") or {}).get("url"),
                "version": (inspect_linked.get("link") or {}).get("version"),
            }
            record(
                "sgap_cc_link ligger i wp_options med autoload='no'/'off'",
                inspect_linked.get("exists") is True and inspect_linked.get("autoload") in ("no", "off"),
                f"exists={inspect_linked.get('exists')} · autoload={inspect_linked.get('autoload')!r}",
                "2_register_link_rest",
            )

            st_snap, body_snap = env.http("GET", snapshot_rest, auth=admin_auth)
            snap_json = {}
            try:
                snap_json = json.loads(body_snap)
            except json.JSONDecodeError:
                pass
            cc_status = (snap_json.get("status") or {}).get("command_center") or {}
            record(
                "GET /?rest_route=/sgap/v1/snapshot viser command_center.sso=true og lækker aldrig secret",
                st_snap == 200 and cc_status.get("sso") is True and CC_SECRET not in body_snap,
                f"HTTP {st_snap} · sso={cc_status.get('sso')} · secret_leaked={CC_SECRET in body_snap}",
                "2_register_link_rest",
            )

            # ---- Scenarie 3: Admin-systemside-formular med link ----
            st_dash, _hdrs, dash_linked = opener_http(admin_opener, "GET", system_url)
            forms, extracted_nonce = extract_cc_form(dash_linked)
            form_html = forms[0] if forms else ""
            has_primary = "Log ind i Command Center" in form_html
            has_keys_btn = bool(
                re.search(
                    r'<button\b[^>]*\bname=["\']to["\'][^>]*\bvalue=["\']forbindelser["\'][^>]*>.*?Command Center keys.*?</button>',
                    form_html,
                    re.I | re.S,
                )
            )
            has_action = bool(re.search(r'<input\b[^>]*\bname=["\']action["\'][^>]*\bvalue=["\']sgap_cc_login["\']', form_html, re.I))
            record(
                "systemside indeholder præcis én SSO-formular med nonce, primærknap og Command Center keys (to=forbindelser)",
                st_dash == 200
                and len(forms) == 1
                and bool(extracted_nonce)
                and has_action
                and has_primary
                and has_keys_btn
                and "cc-sso" not in dash_linked
                and CC_SECRET not in dash_linked,
                f"HTTP {st_dash} · forms={len(forms)} · nonce={bool(extracted_nonce)} · action={has_action} · primary={has_primary} · keys_btn={has_keys_btn} · leak={CC_SECRET in dash_linked or 'cc-sso' in dash_linked}",
                "3_dashboard_form_markup",
            )

            # ---- Scenarie 4: Rigtig HTTP POST /wp-admin/admin-post.php med to=forbindelser ----
            nonce_val = extracted_nonce or ""
            st_p1, hdrs_p1, _body_p1 = opener_http(
                admin_opener,
                "POST",
                admin_post_url,
                form={"action": "sgap_cc_login", "_wpnonce": nonce_val, "to": "forbindelser"},
            )
            loc1 = hdrs_p1.get("location", "")
            ok1, payload1, detail1 = verify_ticket(
                loc1, CC_SECRET, ADMIN_MIXED_EMAIL, env.ADMIN_USER, expected_site, "forbindelser"
            )
            record(
                "POST /wp-admin/admin-post.php (to=forbindelser) giver 303 + gyldig HMAC-SHA256-billet",
                st_p1 == 303 and ok1,
                f"HTTP {st_p1} · {detail1}",
                "4_post_303_hmac_ticket",
            )

            st_p2, hdrs_p2, _body_p2 = opener_http(
                admin_opener,
                "POST",
                admin_post_url,
                form={"action": "sgap_cc_login", "_wpnonce": nonce_val, "to": "forbindelser"},
            )
            loc2 = hdrs_p2.get("location", "")
            ok2, payload2, detail2 = verify_ticket(
                loc2, CC_SECRET, ADMIN_MIXED_EMAIL, env.ADMIN_USER, expected_site, "forbindelser"
            )
            jti1 = str(payload1.get("jti", ""))
            jti2 = str(payload2.get("jti", ""))
            record(
                "gentaget POST udsteder ny unik 32-hex jti",
                st_p2 == 303 and ok2 and bool(jti1) and bool(jti2) and jti1 != jti2,
                f"HTTP {st_p2} · jti1={jti1} · jti2={jti2} · {detail2}",
                "4_post_303_hmac_ticket",
            )

            # ---- Scenarie 5: Sikkerhed mod manipulation og manglende rettigheder ----
            for bad_to in ("https://evil.example/", "cockpit"):
                st_bad, hdrs_bad, _body_bad = opener_http(
                    admin_opener,
                    "POST",
                    admin_post_url,
                    form={"action": "sgap_cc_login", "_wpnonce": nonce_val, "to": bad_to},
                )
                loc_bad = hdrs_bad.get("location", "")
                ok_bad, _p_bad, det_bad = verify_ticket(
                    loc_bad, CC_SECRET, ADMIN_MIXED_EMAIL, env.ADMIN_USER, expected_site, None
                )
                record(
                    f"manipuleret to={bad_to} giver 303 uden &to= i Location",
                    st_bad == 303 and ok_bad and "&to=" not in loc_bad,
                    f"HTTP {st_bad} · {det_bad}",
                    "5_security_gates",
                )

            st_sub_status, _hdrs_ss, body_sub_status = opener_http(sub_opener, "GET", status_url)
            st_sub_dash, _hdrs_sd, body_sub_dash = opener_http(sub_opener, "GET", system_url)
            st_sub_idx, _hdrs_si, body_sub_idx = opener_http(sub_opener, "GET", f"{base}/wp-admin/")
            sub_btn = str(inspect_linked.get("sub_button", ""))
            record(
                "subscriber blokeres på Status/System (403) og ser ikke SSO-knappen",
                st_sub_status == 403
                and st_sub_dash == 403
                and "sgap_cc_login" not in body_sub_status
                and "sgap_cc_login" not in body_sub_dash
                and "Command Center keys" not in body_sub_dash
                and st_sub_idx == 200
                and "sgap_cc_login" not in body_sub_idx
                and "sgap_cc_login" not in sub_btn
                and "Log ind i Command Center" not in sub_btn
                and "cc-sso" not in sub_btn,
                f"status={st_sub_status} · system={st_sub_dash} · index={st_sub_idx} · sso_in_btn={'sgap_cc_login' in sub_btn}",
                "5_security_gates",
            )

            st_sub_post, hdrs_sp, body_sub_post = opener_http(
                sub_opener,
                "POST",
                admin_post_url,
                form={"action": "sgap_cc_login", "_wpnonce": nonce_val, "to": "forbindelser"},
            )
            record(
                "POST /wp-admin/admin-post.php som subscriber returnerer 403",
                st_sub_post == 403 and "location" not in hdrs_sp and "Only administrators" in body_sub_post,
                f"HTTP {st_sub_post} · location={hdrs_sp.get('location')!r} · {env.snippet(body_sub_post, 90)}",
                "5_security_gates",
            )

            st_bad_nonce, hdrs_bn, body_bad_nonce = opener_http(
                admin_opener,
                "POST",
                admin_post_url,
                form={"action": "sgap_cc_login", "_wpnonce": "invalid-e2e-nonce", "to": "forbindelser"},
            )
            record(
                "POST /wp-admin/admin-post.php med ugyldig _wpnonce returnerer 403",
                st_bad_nonce == 403 and "location" not in hdrs_bn,
                f"HTTP {st_bad_nonce} · location={hdrs_bn.get('location')!r} · {env.snippet(body_bad_nonce, 90)}",
                "5_security_gates",
            )

            # ---- Scenarie 6: Nulstilling af link ----
            st_reset, body_reset = env.http("POST", cc_link_rest, {"secret": ""}, auth=admin_auth)
            reset_json = {}
            try:
                reset_json = json.loads(body_reset)
            except json.JSONDecodeError:
                pass
            inspect_after = env.json_helper(
                php,
                directory,
                "cc-keys-inspect-reset.php",
                env.render(INSPECT_PHP, host=host, sub_user=SUBSCRIBER_USER),
            )
            record(
                "POST /cc-link med tom secret sletter sgap_cc_link",
                st_reset == 200
                and reset_json.get("linked") is False
                and inspect_after.get("exists") is False
                and inspect_after.get("link") is None,
                f"HTTP {st_reset} · {env.snippet(body_reset)} · exists={inspect_after.get('exists')}",
                "6_reset_link_fallback",
            )

            st_409, hdrs_409, body_409 = opener_http(
                admin_opener,
                "POST",
                admin_post_url,
                form={"action": "sgap_cc_login", "_wpnonce": nonce_val, "to": "forbindelser"},
            )
            record(
                "POST til admin-post.php uden link returnerer 409 med forklaring",
                st_409 == 409
                and "location" not in hdrs_409
                and "Command Center has not connected the login button yet" in body_409,
                f"HTTP {st_409} · {env.snippet(body_409, 120)}",
                "6_reset_link_fallback",
            )

            st_fb2, _hdrs_fb2, dash_fb2 = opener_http(admin_opener, "GET", system_url)
            record(
                "systemside falder efter nulstilling tilbage til fallback-linket uden cc-sso/sgap_cc_login",
                st_fb2 == 200
                and "Open Command Center" in dash_fb2
                and "Command Center keys" in dash_fb2
                and expected_href in dash_fb2
                and "cc-sso" not in dash_fb2
                and "sgap_cc_login" not in dash_fb2,
                f"HTTP {st_fb2} · href_match={expected_href in dash_fb2} · cc_sso={dash_fb2.count('cc-sso')}",
                "6_reset_link_fallback",
            )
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
                "details": details,
                "passed": passed,
                "total": total,
                "checks": results,
            },
        )
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
