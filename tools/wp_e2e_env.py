#!/usr/bin/env python3
"""wp_e2e_env.py — engangssitet de fire e2e-kørsler måler på, ét sted.

`wp_pair_e2e.py`, `wp_health_e2e.py`, `wp_update_e2e.py` og `wp_rankmath_e2e.py`
målte alle på det samme miljø: WordPress + SQLite-drop-in'en i et midlertidigt
bibliotek, en `wp-config.php` for `127.0.0.1`, release-pakken lagt ind som
WordPress ville gøre det, og PHPs indbyggede server på en fri port. Indtil nu lå
opsætningen i `wp_pair_e2e.py`, og de tre andre importerede den derfra — så en
ændring i miljøet (en ny WordPress-version, en anden drop-in, en anden
`wp-config`) skulle findes i parrings-testen, ikke i det der beskriver miljøet.

Her ligger den nu:

  * `find_php` / `php_version` — hvilken php der kan bruges (kræver pdo_sqlite)
  * `plugin_package` — release-pakken fra `plugins/`, `--zip` eller `release.py --build-zip`
  * `prepare` / `install` — WordPress, SQLite-drop-in, `wp-config.php` og aktiveret plugin
  * `start_server` / `server` / `stop_server` — `php -S` med `plugins/tests/router.php`
  * `run_helper` / `json_helper` — PHP-hjælpefiler i `.sgap-e2e/` og deres svar
  * `http` / `download` / `extract_zip` / `write_report` — resten af det de fire deler

Intet her rører steamgears.eu, kræver en database-server eller en WordPress-konto:
sitet er «Brygguiden» på 127.0.0.1 med SQLite og forsvinder med biblioteket.

    from wp_e2e_env import install, server, json_helper

Exit-koderne bliver i det enkelte script: `die()` rejser `SystemExit(2)`, som
betyder «miljøet kunne ikke bygges».
"""

from __future__ import annotations

import base64
import contextlib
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

CONFIG_PHP = """<?php
// Skrevet af tools/wp_e2e_env.py — et engangssite, aldrig steamgears.eu.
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
// tools/wp_e2e_env.py — installerer WordPress én gang i engangssitet.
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
// tools/wp_e2e_env.py — aktiverer plugin'et fra zip'en og melder hvad der faktisk blev loaded.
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


def utcnow() -> str:
    return time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime())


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


def php_version(php: str) -> str:
    return subprocess.run([php, "-r", "echo PHP_VERSION;"], capture_output=True, text=True).stdout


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
    request = urllib.request.Request(url, headers={"User-Agent": "steamgears-e2e"})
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


def prepare(directory: Path, php: str, port: int, fresh: bool = False) -> Path:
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


def run_helper(php: str, site: Path, name: str, source: str, marker: str | None = None,
               php_args: tuple[str, ...] = (), timeout: int = 180) -> str:
    """Skriver hjælpefilen, kører den og giver stdout — eller linjen efter `marker`."""
    helper = write_helper(site, name, source)
    result = subprocess.run([php, *php_args, str(helper)], capture_output=True, text=True, timeout=timeout)
    if marker:
        payload = ""
        for line in result.stdout.splitlines():
            if line.startswith(marker):
                payload = line[len(marker):]
        if not payload:
            die(f"{name} gav intet svar: " + (result.stderr or result.stdout).strip()[:800])
        return payload
    if result.returncode != 0:
        die(f"{name} fejlede (exit {result.returncode}): {(result.stderr or result.stdout).strip()[:600]}")
    return result.stdout.strip()


def json_helper(php: str, site: Path, name: str, source: str, marker: str | None = None,
                php_args: tuple[str, ...] = (), timeout: int = 180) -> dict:
    return json.loads(run_helper(php, site, name, source, marker=marker, php_args=php_args, timeout=timeout))


def install(directory: Path, php: str, port: int, zip_path: Path, version: str,
            fresh: bool = False) -> tuple[str, str]:
    """Installerer WordPress + plugin'et fra zip'en. Returnerer (wordpress-version, plugin-version)."""
    host = f"127.0.0.1:{port}"
    site = prepare(directory, php, port, fresh=fresh)
    install_out = run_helper(php, site, "install.php", render(
        INSTALL_PHP, host=host, title=SITE_TITLE, user=ADMIN_USER, email=ADMIN_EMAIL, password=ADMIN_PASS))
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
    active = json_helper(php, site, "activate.php", render(ACTIVATE_PHP, host=host), timeout=180)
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


@contextlib.contextmanager
def server(php: str, site: Path, port: int):
    """`php -S` på engangssitet, der altid lukkes igen. Giver sitets basis-URL."""
    process, handle = start_server(php, site, port)
    try:
        yield f"http://127.0.0.1:{port}"
    finally:
        stop_server(process, handle)


def snippet(body: str, limit: int = 240) -> str:
    return " ".join(body.split())[:limit]


def write_report(path: str, payload: dict) -> None:
    payload.setdefault("measured_at", utcnow())
    Path(path).write_text(json.dumps(payload, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    log(f"   rapport: {path}")
