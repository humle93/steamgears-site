#!/usr/bin/env python3
"""wp_pair_e2e.py — P24's six pairing checks on a disposable WordPress, i ét kald.

Hvad scriptet gør, i denne rækkefølge:

  1. henter WordPress (seneste) og den officielle SQLite-drop-in til et midlertidigt bibliotek,
  2. skriver en `wp-config.php` for `127.0.0.1` med `WP_ENVIRONMENT_TYPE = 'local'`
     (uden den afviser WordPress applikationsadgangskoder, og parringen kan ikke måles),
  3. installerer WordPress som «Brygguiden» og aktiverer plugin'et fra
     `plugins/steamgears-autopilot-v<version>.zip` — den zip der ligger i repoet, ikke kildemappen,
  4. starter PHPs indbyggede server med repoets router,
  5. kører de seks HTTP-checks mod `POST /?rest_route=/sgap/v1/pair`, som 29/11 blev bygget i hånden,
     og skriver hver målt status + kropstekst ud sammen med PASS/FAIL.

Intet her rører steamgears.eu, kræver en database-server eller en WordPress-konto: sitet er
«Brygguiden» på 127.0.0.1 med SQLite og forsvinder med biblioteket.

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
import base64
import json
import os
import re
import shutil
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.request
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
ROUTER = ROOT / "plugins" / "tests" / "router.php"
WP_ZIP = "https://wordpress.org/latest.zip"
SQLITE_ZIP = "https://downloads.wordpress.org/plugin/sqlite-database-integration.zip"
SITE_TITLE = "Brygguiden"
ADMIN_USER = "admin"
ADMIN_PASS = "brygguiden-e2e"  # et engangssite på 127.0.0.1, ikke en hemmelighed
ADMIN_EMAIL = "e2e@example.com"
UNKNOWN_CODE = "ZZZZ-ZZZZ-ZZZZ"
WRONG_CODE = "AAAA-AAAA-AAAA"

CONFIG_PHP = """<?php
// Skrevet af tools/wp_pair_e2e.py — et engangssite, aldrig steamgears.eu.
define('DB_NAME', 'wordpress');
define('DB_USER', 'wordpress');
define('DB_PASSWORD', 'wordpress');
define('DB_HOST', 'localhost');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');
define('AUTH_KEY', 'e2e-auth-key-not-a-secret');
define('SECURE_AUTH_KEY', 'e2e-secure-auth-key-not-a-secret');
define('LOGGED_IN_KEY', 'e2e-logged-in-key-not-a-secret');
define('NONCE_KEY', 'e2e-nonce-key-not-a-secret');
define('AUTH_SALT', 'e2e-auth-salt-not-a-secret');
define('SECURE_AUTH_SALT', 'e2e-secure-auth-salt-not-a-secret');
define('LOGGED_IN_SALT', 'e2e-logged-in-salt-not-a-secret');
define('NONCE_SALT', 'e2e-nonce-salt-not-a-secret');
$table_prefix = 'wp_';
define('WP_HOME', '{home}');
define('WP_SITEURL', '{home}');
// Applikationsadgangskoder afvises i »production«; parringen har brug for dem.
define('WP_ENVIRONMENT_TYPE', 'local');
define('FS_METHOD', 'direct');
define('WP_DEBUG', false);
define('AUTOMATIC_UPDATER_DISABLED', true);
if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}
require_once ABSPATH . 'wp-settings.php';
"""

INSTALL_PHP = """<?php
// tools/wp_pair_e2e.py — installerer WordPress én gang i engangssitet.
define('WP_INSTALLING', true);
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
if (!is_blog_installed()) {
    $made = wp_install('{title}', '{user}', '{email}', true, '', '{password}');
    if (is_wp_error($made)) {
        fwrite(STDERR, 'wp_install: ' . $made->get_error_message() . "\\n");
        exit(1);
    }
    echo "installed\\n";
} else {
    echo "already installed\\n";
}
echo 'wordpress=' . get_bloginfo('version') . ' locale=' . get_locale() . ' home=' . home_url('/') . "\\n";
"""

ACTIVATE_PHP = """<?php
// tools/wp_pair_e2e.py — aktiverer plugin'et fra zip'en og melder hvad der faktisk blev loaded.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$plugin = 'steamgears-autopilot/steamgears-autopilot.php';
if (!is_plugin_active($plugin)) {
    $made = activate_plugin($plugin);
    if (is_wp_error($made)) {
        fwrite(STDERR, 'activate_plugin: ' . $made->get_error_message() . "\\n");
        exit(1);
    }
}
echo json_encode([
    'active' => is_plugin_active($plugin),
    'version' => defined('SGAP_VERSION') ? SGAP_VERSION : null,
    'pair_class' => class_exists('SGAP_CC_Pair'),
    'app_passwords' => wp_is_application_passwords_available(),
], JSON_UNESCAPED_SLASHES) . "\\n";
"""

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


def log(line: str = "") -> None:
    print(line, flush=True)


def render(source: str, **values: str) -> str:
    """Fylder skabelonen ud uden str.format(): PHP-koden er fuld af klammer."""
    for key, value in values.items():
        source = source.replace("{" + key + "}", value)
    return source


def die(message: str) -> "NoReturn":  # noqa: F821 - dokumenterer exit-stien
    log("FEJL " + message)
    raise SystemExit(2)


def find_php(explicit: str | None) -> str:
    candidates = [explicit, os.environ.get("PHP_BIN"), shutil.which("php"),
                  str(ROOT / ".tools" / "php"), str(ROOT / "tools" / "_deps" / "bin" / "php")]
    for candidate in candidates:
        if not candidate:
            continue
        path = Path(candidate)
        if not (path.is_file() and os.access(path, os.X_OK)):
            continue
        probe = subprocess.run([str(path), "-r", "exit(extension_loaded('pdo_sqlite') ? 0 : 1);"])
        if probe.returncode == 0:
            return str(path)
        log(f"  springer {path} over: pdo_sqlite mangler (SQLite-drop-in'en kræver den)")
    die("ingen php med pdo_sqlite. Kør bash tools/setup-agent-tools.sh, eller sæt PHP_BIN.")


def zip_version(path: Path) -> str:
    match = re.search(r"-v([0-9][0-9A-Za-z.\-+]*)\.zip$", path.name)
    if not match:
        die(f"kunne ikke læse versionen ud af {path.name}")
    return match.group(1)


def plugin_package(explicit: str | None, build_dir: Path) -> tuple[Path, str, str]:
    """Den pakke der installeres: (zip, version, hvor den kom fra).

    AGENTS §7.3: der ligger **ingen** zip i `plugins/` — release-workflowen bygger pakken af den taggede
    kilde og lægger den på GitHub-releasen. Derfor bygges den her med samme kommando, så det er den
    udgivne kode (og dens versionsnummer) der måles og ikke en håndlavet kopi. En `--zip` vinder, og en
    enlig zip i `plugins/` bruges stadig, så scriptet også virker på en ældre gren.
    """
    if explicit:
        path = Path(explicit).expanduser().resolve()
        if not path.is_file():
            die(f"--zip {path} findes ikke")
        return path, zip_version(path), "--zip"
    zips = sorted((ROOT / "plugins").glob("steamgears-autopilot-v*.zip"))
    if len(zips) > 1:
        die(f"der ligger {len(zips)} zip-filer i plugins/ — reglen er højst én")
    if len(zips) == 1:
        return zips[0], zip_version(zips[0]), "plugins/"
    made = subprocess.run(
        [sys.executable, str(ROOT / "tools" / "release.py"), "--build-zip", "--out", str(build_dir)],
        capture_output=True, text=True)
    if made.returncode != 0:
        die("kunne ikke bygge release-pakken: " + (made.stderr or made.stdout).strip()[:600])
    built = sorted(build_dir.glob("steamgears-autopilot-v*.zip"))
    if len(built) != 1:
        die(f"release.py --build-zip gav {len(built)} zip-filer i {build_dir}")
    return built[0], zip_version(built[0]), "release.py --build-zip"


def free_port() -> int:
    sock = socket.socket()
    sock.bind(("127.0.0.1", 0))
    port = sock.getsockname()[1]
    sock.close()
    return port


def download(url: str, target: Path) -> None:
    log(f"  henter {url}")
    request = urllib.request.Request(url, headers={"User-Agent": "steamgears-pair-e2e"})
    try:
        with urllib.request.urlopen(request, timeout=120) as answer, open(target, "wb") as out:
            shutil.copyfileobj(answer, out)
    except (urllib.error.URLError, OSError) as error:
        die(f"kunne ikke hente {url}: {error}")


def extract_zip(archive: Path, target: Path) -> None:
    """Pakker zip'en ud og flytter et enkelt topniveau (wordpress/, plugin-mappen) op i target."""
    with tempfile.TemporaryDirectory() as staging:
        with zipfile.ZipFile(archive) as bundle:
            bundle.extractall(staging)
        entries = [Path(item) for item in Path(staging).iterdir()]
        if len(entries) == 1 and entries[0].is_dir():
            source = entries[0]
        else:
            source = Path(staging)
        target.mkdir(parents=True, exist_ok=True)
        for item in source.iterdir():
            destination = target / item.name
            if destination.exists():
                shutil.rmtree(destination) if destination.is_dir() else destination.unlink()
            shutil.move(str(item), str(destination))


def prepare(directory: Path, php: str, port: int, fresh: bool) -> Path:
    """Bygger (eller genbruger) engangssitet og returnerer stien til WordPress-roden."""
    if fresh and directory.exists():
        shutil.rmtree(directory)
    directory.mkdir(parents=True, exist_ok=True)
    home = f"http://127.0.0.1:{port}"

    if not (directory / "wp-load.php").is_file():
        archive = directory / "wordpress.zip"
        download(WP_ZIP, archive)
        extract_zip(archive, directory)
        archive.unlink()
        if not (directory / "wp-load.php").is_file():
            die("WordPress-zip'en indeholdt ingen wp-load.php")

    plugins = directory / "wp-content" / "plugins"
    sqlite_dir = plugins / "sqlite-database-integration"
    if not sqlite_dir.is_dir():
        archive = directory / "sqlite.zip"
        download(SQLITE_ZIP, archive)
        extract_zip(archive, sqlite_dir)
        archive.unlink()
    dropin = sqlite_dir / "db.copy"
    if not dropin.is_file():
        die(f"{dropin} mangler — SQLite-drop-in'en kan ikke lægges på plads")
    shutil.copyfile(dropin, directory / "wp-content" / "db.php")

    # Porten kan skifte mellem kørsler, så adressen skrives hver gang.
    (directory / "wp-config.php").write_text(render(CONFIG_PHP, home=home), encoding="utf-8")
    return directory


def write_helper(directory: Path, name: str, source: str) -> Path:
    helper = directory / ".sgap-e2e"
    helper.mkdir(exist_ok=True)
    path = helper / name
    path.write_text(source, encoding="utf-8")
    return path


def run_php(php: str, script: Path, what: str) -> str:
    result = subprocess.run([php, str(script)], capture_output=True, text=True, timeout=180)
    if result.returncode != 0:
        die(f"{what} fejlede (exit {result.returncode}): {(result.stderr or result.stdout).strip()[:600]}")
    return result.stdout.strip()


def install(directory: Path, php: str, port: int, zip_path: Path, version: str) -> tuple[str, str]:
    """Installerer WordPress + plugin'et fra zip'en. Returnerer (wordpress-version, plugin-version)."""
    host = f"127.0.0.1:{port}"
    site = prepare(directory, php, port, fresh=False)
    install_out = run_php(php, write_helper(site, "install.php", render(
        INSTALL_PHP, host=host, title=SITE_TITLE, user=ADMIN_USER, email=ADMIN_EMAIL, password=ADMIN_PASS)),
        "wp_install")
    wordpress = ""
    for line in install_out.splitlines():
        if line.startswith("wordpress="):
            wordpress = line.split("locale=")[0].replace("wordpress=", "").strip()

    # Plugin'et lægges ind som zip'en folder ud, så det er udgivelsen der måles — ikke kildemappen.
    plugins = site / "wp-content" / "plugins"
    target = plugins / "steamgears-autopilot"
    if target.exists():
        shutil.rmtree(target)
    with zipfile.ZipFile(zip_path) as bundle:
        names = bundle.namelist()
        if not all(name.startswith("steamgears-autopilot/") for name in names):
            die(f"{zip_path.name} har ikke steamgears-autopilot/ som topniveau")
        bundle.extractall(plugins)
    active = json.loads(run_php(php, write_helper(site, "activate.php", render(ACTIVATE_PHP, host=host)), "aktivering"))
    if not active.get("active") or not active.get("pair_class"):
        die(f"plugin'et blev ikke aktivt: {active}")
    if active.get("version") != version:
        die(f"zip'en er {version}, men SGAP_VERSION er {active.get('version')}")
    if not active.get("app_passwords"):
        die("applikationsadgangskoder er slået fra — WP_ENVIRONMENT_TYPE er ikke 'local'?")
    return wordpress, str(active["version"])


def http(method: str, url: str, payload: dict | None = None, auth: tuple[str, str] | None = None):
    data = None
    request = urllib.request.Request(url, method=method)
    if payload is not None:
        data = json.dumps(payload).encode()
        request.data = data
        request.add_header("Content-Type", "application/json")
    if auth:
        token = base64.b64encode(f"{auth[0]}:{auth[1]}".encode()).decode()
        request.add_header("Authorization", "Basic " + token)
    try:
        with urllib.request.urlopen(request, timeout=60) as answer:
            return answer.status, answer.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as error:
        return error.code, error.read().decode("utf-8", "replace")
    except urllib.error.URLError as error:
        die(f"kunne ikke nå {url}: {error}")


def probe(url: str) -> int | None:
    """Stille forbindelsesprøve til opstart: ingen fejltekst mens serveren varmer op."""
    try:
        with urllib.request.urlopen(url, timeout=5) as answer:
            return answer.status
    except (urllib.error.URLError, OSError):
        return None


def start_server(php: str, site: Path, port: int) -> tuple[subprocess.Popen, "object"]:
    log_path = site / "php-server.log"
    handle = open(log_path, "wb")
    process = subprocess.Popen(
        [php, "-S", f"127.0.0.1:{port}", "-t", str(site), str(ROUTER)],
        stdout=handle, stderr=subprocess.STDOUT, start_new_session=True)
    base = f"http://127.0.0.1:{port}"
    for _ in range(80):
        if process.poll() is not None:
            handle.close()
            die(f"php -S stoppede med exit {process.returncode}; se {log_path}")
        try:
            if probe(base + "/") == 200:
                return process, handle
        except SystemExit:
            pass
        time.sleep(0.5)
    handle.close()
    die(f"serveren svarede ikke på {base}/ inden for 40 s; se {log_path}")


def stop_server(process: subprocess.Popen, handle) -> None:
    try:
        os.killpg(os.getpgid(process.pid), 15)
    except (ProcessLookupError, PermissionError):
        process.terminate()
    try:
        process.wait(timeout=10)
    except subprocess.TimeoutExpired:
        process.kill()
    handle.close()


def snippet(body: str, limit: int = 240) -> str:
    return " ".join(body.split())[:limit]


def make_code(php: str, site: Path, port: int) -> str:
    out = run_php(php, write_helper(site, "make.php", render(MAKE_PHP, host=f"127.0.0.1:{port}", user=ADMIN_USER)),
                  "SGAP_CC_Pair::make")
    return str(json.loads(out)["code"])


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
    php = find_php(args.php)
    package_dir = Path(tempfile.mkdtemp(prefix="sgap-pair-pkg-"))
    zip_path, version, package_source = plugin_package(args.zip, package_dir)
    port = args.port or free_port()

    log(f"== Miljø: {directory}")
    wordpress, plugin_version = install(directory, php, port, zip_path, version)
    log(f"   WordPress {wordpress} · PHP {subprocess.run([php, '-r', 'echo PHP_VERSION;'], capture_output=True, text=True).stdout}"
        f" · plugin {plugin_version} fra {package_source} ({zip_path.name}) · http://127.0.0.1:{port}")

    process, handle = start_server(php, directory, port)
    results: list[dict] = []
    shutil.rmtree(package_dir, ignore_errors=True)
    try:
        base = f"http://127.0.0.1:{port}"
        pair_url = base + "/?rest_route=/sgap/v1/pair"
        snapshot_url = base + "/?rest_route=/sgap/v1/snapshot"

        def record(name: str, ok: bool, measured: str, expected: str) -> None:
            results.append({"check": name, "ok": ok, "measured": measured, "expected": expected})
            log(("PASS " if ok else "FAIL ") + name + " — " + measured)

        # 1. En frisk kode giver 200 med en applikationsadgangskode på 24 tegn.
        code = make_code(php, directory, port)
        status, body = http("POST", pair_url, {"code": code, "cc_url": "https://cc.example.dk/", "cc_version": "7.102.2"})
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
        status, body = http("POST", pair_url, {"code": code, "cc_url": "", "cc_version": ""})
        record("2. samme kode sendt igen", 
               status == 409 and '"code":"sgap_pair"' in body.replace(" ", "")
               and "already been used" in body and "app_password" not in body,
               f"{status} · {snippet(body)}",
               '409 · {"code":"sgap_pair", … "already been used", uden app_password}')

        # 3. En kode der aldrig er udstedt: 404 (ikke 409).
        status, body = http("POST", pair_url, {"code": UNKNOWN_CODE, "cc_url": "", "cc_version": ""})
        record("3. kode der aldrig er udstedt", 
               status == 404 and "No link code is waiting" in body,
               f"{status} · {snippet(body)}", "404 · No link code is waiting")

        # 4. Applikationsadgangskoden fra 1. virker mod en beskyttet REST-rute.
        status, body = http("GET", snapshot_url, auth=(ADMIN_USER, password))
        record("4. app password mod /snapshot", status == 200 and body.strip().startswith("{"),
               f"{status} · {len(body)} tegn JSON", "200 med JSON")

        # 5. Fem forkerte koder: 403 fire gange, derefter 429, og koden brændes.
        burned = make_code(php, directory, port)
        statuses = []
        last = ""
        for _ in range(5):
            status, last = http("POST", pair_url, {"code": WRONG_CODE, "cc_url": "", "cc_version": ""})
            statuses.append(status)
        record("5. fem forkerte koder", 
               statuses == [403, 403, 403, 403, 429] and "Too many wrong codes" in last,
               " · ".join(str(item) for item in statuses) + " · " + snippet(last, 90),
               "403, 403, 403, 403, 429 · Too many wrong codes")

        # 6. Den rigtige kode bagefter: 404, fordi de fem fejl brændte den.
        status, body = http("POST", pair_url, {"code": burned, "cc_url": "", "cc_version": ""})
        record("6. den rigtige kode efter de fem fejl", 
               status == 404 and "No link code is waiting" in body,
               f"{status} · {snippet(body)}", "404 · No link code is waiting")
    finally:
        stop_server(process, handle)

    passed = sum(1 for item in results if item["ok"])
    total = len(results)
    log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · PHP {subprocess.run([php, '-r', 'echo PHP_VERSION;'], capture_output=True, text=True).stdout}")
    if args.json:
        report = {
            "measured_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
            "wordpress": wordpress,
            "plugin_version": plugin_version,
            "zip": zip_path.name,
            "package_source": package_source,
            "php": subprocess.run([php, "-r", "echo PHP_VERSION;"], capture_output=True, text=True).stdout,
            "site": "http://127.0.0.1:%d" % port,
            "passed": passed,
            "total": total,
            "checks": results,
        }
        Path(args.json).write_text(json.dumps(report, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
        log(f"   rapport: {args.json}")
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
