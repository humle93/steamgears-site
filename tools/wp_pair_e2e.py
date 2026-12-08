#!/usr/bin/env python3
"""wp_pair_e2e.py — P24's six pairing checks on a disposable WordPress, i ét kald.

Hvad scriptet gør, i denne rækkefølge:

  1. bygger engangssitet med [`wp_e2e_env.py`](wp_e2e_env.py): WordPress (seneste),
     SQLite-drop-in'en, `wp-config.php` for `127.0.0.1` med `WP_ENVIRONMENT_TYPE = 'local'`
     (uden den afviser WordPress applikationsadgangskoder, og parringen kan ikke måles),
  2. installerer WordPress som «Brygguiden» og aktiverer plugin'et fra release-pakken
     (`release.py --build-zip`; `--zip` kan pege på en release-asset),
  3. starter PHPs indbyggede server med repoets router,
  4. kører de seks HTTP-checks mod `POST /?rest_route=/sgap/v1/pair`, som 29/11 blev bygget i hånden,
     og skriver hver målt status + kropstekst ud sammen med PASS/FAIL.

Intet her rører steamgears.eu, kræver en database-server eller en WordPress-konto: sitet er
«Brygguiden» på 127.0.0.1 med SQLite og forsvinder med biblioteket. Miljøet selv ligger i
`tools/wp_e2e_env.py`, som de fire e2e-kørsler deler.

    python3 tools/wp_pair_e2e.py                 # første kørsel henter og installerer (~1 min)
    python3 tools/wp_pair_e2e.py                 # næste kørsel genbruger miljøet
    python3 tools/wp_pair_e2e.py --fresh         # tving en ny installation
    python3 tools/wp_pair_e2e.py --json /tmp/pair.json

Exit-koder: 0 = 6/6 PASS, 1 = en eller flere checks fejlede, 2 = miljøet kunne ikke bygges
(mangler php med pdo_sqlite, netværk, zip eller drop-in).

Baggrund og de målte svar: docs/library/cc-parring-og-site-sprog-2026-11-29.md.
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
import wp_e2e_env as env  # noqa: E402  — engangssitet og release-pakken, delt med de tre andre kørsler

UNKNOWN_CODE = "ZZZZ-ZZZZ-ZZZZ"
WRONG_CODE = "AAAA-AAAA-AAAA"

MAKE_PHP = """<?php
// tools/wp_pair_e2e.py — laver én linkkode som administratoren, som dashboard-knappen gør det.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
$user = get_user_by('login', '{user}');
if (!$user) {
    fwrite(STDERR, "admin user missing\\n");
    exit(1);
}
$made = SGAP_CC_Pair::make($user);
if (is_wp_error($made)) {
    fwrite(STDERR, 'SGAP_CC_Pair::make: ' . $made->get_error_message() . "\\n");
    exit(1);
}
echo json_encode($made, JSON_UNESCAPED_SLASHES) . "\\n";
"""


def make_code(php: str, site: Path, port: int) -> str:
    out = env.json_helper(php, site, "make.php",
                          env.render(MAKE_PHP, host=f"127.0.0.1:{port}", user=env.ADMIN_USER))
    return str(out["code"])


def main() -> int:
    parser = argparse.ArgumentParser(description="P24's seks parrings-checks på et engangssite.")
    parser.add_argument("--dir", default="/tmp/sgap-pair-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær (ellers PHP_BIN, php, .tools/php)")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv hele målingen som JSON til denne fil")
    parser.add_argument("--zip", default=None, help="installér denne pakke (fx en release-asset) i stedet for den byggede")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    package_dir = Path(tempfile.mkdtemp(prefix="sgap-pair-pkg-"))
    zip_path, version, package_source = env.plugin_package(args.zip, package_dir)
    port = args.port or env.free_port()

    env.log(f"== Miljø: {directory}")
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)
    env.log(f"   WordPress {wordpress} · PHP {env.php_version(php)}"
            f" · plugin {plugin_version} fra {package_source} ({zip_path.name}) · http://127.0.0.1:{port}")

    results: list[dict] = []
    shutil.rmtree(package_dir, ignore_errors=True)
    with env.server(php, directory, port) as base:
        pair_url = base + "/?rest_route=/sgap/v1/pair"
        snapshot_url = base + "/?rest_route=/sgap/v1/snapshot"

        def record(name: str, ok: bool, measured: str, expected: str) -> None:
            results.append({"check": name, "ok": ok, "measured": measured, "expected": expected})
            env.log(("PASS " if ok else "FAIL ") + name + " — " + measured)

        # 1. En frisk kode giver 200 med en applikationsadgangskode på 24 tegn.
        code = make_code(php, directory, port)
        status, body = env.http("POST", pair_url, {"code": code, "cc_url": "https://cc.example.dk/", "cc_version": "7.102.2"})
        paired = {}
        try:
            paired = json.loads(body)
        except json.JSONDecodeError:
            pass
        password = str(paired.get("app_password", ""))
        # WordPress' create_new_application_password() giver 24 tegn uden gruppering
        # (grupperingen med mellemrum laves først til visning i admin).
        record("1. POST /pair med en frisk kode",
               status == 200 and str(paired.get("plugin_version")) == plugin_version
               and re.fullmatch(r"[A-Za-z0-9]{24}", password) is not None,
               f"{status} · plugin_version {paired.get('plugin_version')} · app password {len(password)} tegn",
               "200 · plugin_version = zip'ens version · 24-tegns app password")

        # 2. Samme kode igen: 409 med den tilsigtede besked og ingen ny adgangskode.
        status, body = env.http("POST", pair_url, {"code": code, "cc_url": "", "cc_version": ""})
        record("2. samme kode sendt igen",
               status == 409 and '"code":"sgap_pair"' in body.replace(" ", "")
               and "already been used" in body and "app_password" not in body,
               f"{status} · {env.snippet(body)}",
               '409 · {"code":"sgap_pair", … "already been used", uden app_password}')

        # 3. En kode der aldrig er udstedt: 404 (ikke 409).
        status, body = env.http("POST", pair_url, {"code": UNKNOWN_CODE, "cc_url": "", "cc_version": ""})
        record("3. kode der aldrig er udstedt",
               status == 404 and "No link code is waiting" in body,
               f"{status} · {env.snippet(body)}", "404 · No link code is waiting")

        # 4. Applikationsadgangskoden fra 1. virker mod en beskyttet REST-rute.
        status, body = env.http("GET", snapshot_url, auth=(env.ADMIN_USER, password))
        record("4. app password mod /snapshot", status == 200 and body.strip().startswith("{"),
               f"{status} · {len(body)} tegn JSON", "200 med JSON")

        # 5. Fem forkerte koder: 403 fire gange, derefter 429, og koden brændes.
        burned = make_code(php, directory, port)
        statuses = []
        last = ""
        for _ in range(5):
            status, last = env.http("POST", pair_url, {"code": WRONG_CODE, "cc_url": "", "cc_version": ""})
            statuses.append(status)
        record("5. fem forkerte koder",
               statuses == [403, 403, 403, 403, 429] and "Too many wrong codes" in last,
               " · ".join(str(item) for item in statuses) + " · " + env.snippet(last, 90),
               "403, 403, 403, 403, 429 · Too many wrong codes")

        # 6. Den rigtige kode bagefter: 404, fordi de fem fejl brændte den.
        status, body = env.http("POST", pair_url, {"code": burned, "cc_url": "", "cc_version": ""})
        record("6. den rigtige kode efter de fem fejl",
               status == 404 and "No link code is waiting" in body,
               f"{status} · {env.snippet(body)}", "404 · No link code is waiting")

    passed = sum(1 for item in results if item["ok"])
    total = len(results)
    env.log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · PHP {env.php_version(php)}")
    if args.json:
        env.write_report(args.json, {
            "wordpress": wordpress,
            "plugin_version": plugin_version,
            "zip": zip_path.name,
            "package_source": package_source,
            "php": env.php_version(php),
            "site": "http://127.0.0.1:%d" % port,
            "passed": passed,
            "total": total,
            "checks": results,
        })
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
