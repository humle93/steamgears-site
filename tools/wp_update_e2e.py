#!/usr/bin/env python3
"""wp_update_e2e.py — `Plugin_Upgrader::upgrade` målt på et rigtigt WordPress.

`docs/roadmap.md` §2c havde én post tilbage som **ikke målt**: læse-, download- og
checksum-vejen var bevist mod den levende release, men ikke **installationsklikket** —
`Plugin_Upgrader::upgrade`, som er det knappen «Opdater nu» kalder gennem
`SGAP_Updater::run()`. Scriptet lukker posten i tre faser på et engangssite:

  1. **Kanalen (rigtige releases).** Sitet starter som den udgivne **7.104.1** (zip og
     `.sha256` hentet fra GitHub-releasen, hashen efterprøvet), og `SGAP_Updater::run()`
     opdaterer til den udgivne **7.109.0** ad den rigtige vej: `releases/latest` →
     asset-URL → `.sha256` fra releasen → `verified_download` → `Plugin_Upgrader::upgrade`.
     Bagefter skal versionsheaderen være 7.109.0, plugin'et stadig aktivt, og alle
     pakkens filer byte-identiske med den udgivne zip (bl.a. `includes/deploy-requests.php`,
     som kun findes i 7.109.0).
  2. **Manglende checksum.** Med hovedgrenens kode installeret svarer `.sha256` 404:
     `run()` skal afvise **før** download og sige at pakken ikke må installeres uden.
  3. **Forkert checksum.** `.sha256` svarer 64 nuller: `run()` når ind i
     `Plugin_Upgrader`, hvor `verified_download` afviser med `sgap_checksum_mismatch` —
     og beskeden skal kunne læses, ikke kaste en fatal fejl (det gjorde den før 7.110.1;
     se posten i `CHANGELOG.md`).

Fase 2 og 3 kræver en nyere version end den installerede, og der er ikke udgivet en
sådan endnu. Derfor erstattes **kun opslaget** (`releases/latest`-svaret) af en lokal
«release» med en pakke bygget af hovedgrenens kode og et versionsnummer højere end
den installerede; zip, `.sha256`, download og `Plugin_Upgrader` er rigtige. Fase 1
bruger ingen stub.

    python3 tools/wp_update_e2e.py
    python3 tools/wp_update_e2e.py --fresh --json /tmp/update.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import re
import shutil
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.request
import zipfile
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_pair_e2e as base  # noqa: E402  — samme engangssite og samme PHP-find som de andre e2e-kørsler

RELEASES_API = "https://api.github.com/repos/humle93/steamgears-site/releases?per_page=30"
PLUGIN = "steamgears-autopilot/steamgears-autopilot.php"
FOLDER = "steamgears-autopilot"
MAIN_FILE = "steamgears-autopilot.php"

CHECK_PHP = """<?php
// tools/wp_update_e2e.py — opdateringsvejen målt i plugin'ets egen kode.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/misc.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php';

wp_set_current_user(1);
// Den lokale «release» ligger på 127.0.0.1, som WordPress' safe-request ellers afviser.
add_filter('http_request_host_is_external', '__return_true');
add_filter('http_allowed_safe_ports', static fn($ports) => array_merge((array) $ports, [80, 443, (int) '{release_port}']));

$out = [
    'mode' => '{mode}',
    'wordpress' => get_bloginfo('version'),
    'php' => PHP_VERSION,
    'installed_before' => defined('SGAP_VERSION') ? SGAP_VERSION : null,
    'checks' => [],
];
function e2e(string $name, bool $ok, string $detail = ''): void {
    global $out;
    $out['checks'][] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
}

global $wpdb;
// Hver fase skal læse release og checksum selv, ikke arve den forrige fases svar.
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_site\\_transient\\_%sgap%'");
delete_site_transient('update_plugins');

$mode = '{mode}';
$api_file = '{api_file}';
if ($api_file !== '') {
    // Kun opslaget er lokalt: zip, .sha256, download og opgradering er rigtige.
    $api_body = (string) file_get_contents($api_file);
    add_filter('pre_http_request', static function ($pre, $args, $url) use ($api_body) {
        if ($url !== SGAP_Updater::API) {
            return $pre;
        }
        return [
            'headers' => [],
            'body' => $api_body,
            'response' => ['code' => 200, 'message' => 'OK'],
            'cookies' => [],
            'filename' => null,
        ];
    }, 10, 3);
}

if ($mode === 'missing' || $mode === 'tamper') {
    $body = $mode === 'missing' ? 'not found' : str_repeat('0', 64);
    $code = $mode === 'missing' ? 404 : 200;
    add_filter('pre_http_request', static function ($pre, $args, $url) use ($body, $code) {
        if (!is_string($url) || !str_ends_with($url, '.sha256')) {
            return $pre;
        }
        return [
            'headers' => [],
            'body' => $body,
            'response' => ['code' => $code, 'message' => $code === 200 ? 'OK' : 'Not Found'],
            'cookies' => [],
            'filename' => null,
        ];
    }, 20, 3);
}

$release = SGAP_Updater::release(true);
$out['release'] = ['version' => $release['version'], 'error' => $release['error'], 'package' => $release['package']];
e2e('releasen læses og peger på {target}',
    $release['error'] === '' && $release['version'] === '{target}', $release['version'] . ' · ' . $release['error']);
e2e('pakken er den forventede asset-URL', $release['package'] === '{package}', $release['package']);

$active_before = is_plugin_active('{plugin}');
$report = SGAP_Updater::run();
$out['report'] = $report;
$out['installed_after'] = defined('SGAP_VERSION') ? SGAP_VERSION : null;
$data = get_plugin_data(WP_PLUGIN_DIR . '/{plugin}', false, false);
$out['header_after'] = (string) ($data['Version'] ?? '');
$out['active_after'] = is_plugin_active('{plugin}');

if ($mode === 'missing') {
    e2e('run() afviser før download: pakken må ikke installeres uden checksum',
        $report['updated'] === false
        && str_contains($report['message'], 'checksum-filen svarede HTTP 404')
        && str_contains($report['message'], 'may not be installed without a checksum'),
        $report['message']);
}

if ($mode === 'tamper') {
    e2e('run() når Plugin_Upgrader, hvor checksummen afvises',
        $report['updated'] === false && str_contains($report['message'], 'checksum matcher ikke'),
        $report['message']);
    e2e('afvisningen siger at intet er ændret — uden fatal fejl',
        str_contains($report['message'], 'Installation afbrudt, intet er ændret'), $report['message']);
}

if ($mode === 'channel') {
    e2e('run() melder opdateringen med SHA-256-verifikation',
        $report['updated'] === true
        && $report['from'] === '{base}' && $report['to'] === '{target}'
        && str_contains($report['message'], 'SHA-256 verified'),
        $report['message']);
    e2e('versionsheaderen er nu {target}', $out['header_after'] === '{target}', $out['header_after']);
    e2e('plugin’et er stadig aktivt efter opdateringen',
        $active_before && $out['active_after'], $active_before ? 'aktiv før og efter' : 'var ikke aktiv før');

    // Filerne skal være den udgivne pakke, ikke en blanding af gammelt og nyt.
    $target_dir = '{target_dir}';
    $diffs = [];
    $compared = 0;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target_dir, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        $relative = substr($file->getPathname(), strlen($target_dir) + 1);
        if (str_ends_with($relative, '.zip')) {
            continue;
        }
        $installed = WP_PLUGIN_DIR . '/{folder}/' . $relative;
        $compared++;
        if (!is_file($installed) || hash_file('sha256', $installed) !== hash_file('sha256', $file->getPathname())) {
            $diffs[] = $relative;
        }
    }
    e2e('alle ' . $compared . ' filer i pakken står byte-identisk på disken',
        $compared > 20 && $diffs === [], $compared . ' filer · afvigelser: ' . ($diffs ? implode(', ', array_slice($diffs, 0, 5)) : 'ingen'));
    e2e('den nye fil i {target} er kommet med',
        is_file(WP_PLUGIN_DIR . '/{folder}/includes/deploy-requests.php'), 'includes/deploy-requests.php');
}

echo 'SGAP_UPD ' . wp_json_encode($out) . "\\n";
"""


def log(line: str = "") -> None:
    print(line, flush=True)


def version_key(version: str) -> tuple:
    return tuple(int(part) if part.isdigit() else 0 for part in re.split(r"[.\-+]", version))


def bump(version: str) -> str:
    parts = version_key(version)
    return ".".join(str(part) for part in parts[:-1] + (parts[-1] + 1,))


def fetch(url: str) -> bytes:
    request = urllib.request.Request(url, headers={
        "User-Agent": "steamgears-update-e2e",
        "Accept": "application/vnd.github+json",
    })
    with urllib.request.urlopen(request, timeout=120) as answer:
        return answer.read()


def published_releases() -> tuple[dict, dict]:
    """De to nyeste publicerede releases der har **både** zip og `.sha256`."""
    try:
        listing = json.loads(fetch(RELEASES_API))
    except (urllib.error.URLError, OSError, json.JSONDecodeError) as error:
        base.die(f"kunne ikke læse GitHub-releases: {error}")
    usable = []
    for release in listing:
        assets = {asset["name"]: asset["browser_download_url"] for asset in release.get("assets", [])}
        zips = [name for name in assets if re.fullmatch(r"steamgears-autopilot-v[0-9][0-9A-Za-z.\-]*\.zip", name)]
        if not zips or zips[0] + ".sha256" not in assets:
            continue
        usable.append({
            "version": release["tag_name"].lstrip("v"),
            "zip": assets[zips[0]],
            "sha256": assets[zips[0] + ".sha256"],
            "zip_name": zips[0],
            "published": release.get("published_at", ""),
        })
    usable.sort(key=lambda item: version_key(item["version"]), reverse=True)
    if len(usable) < 2:
        base.die(f"der er kun {len(usable)} brugbare releases — der skal to til at måle en opdatering")
    return usable[1], usable[0]


def fetch_asset(item: dict, package_dir: Path, what: str) -> Path:
    package_dir.mkdir(parents=True, exist_ok=True)
    zip_path = package_dir / item["zip_name"]
    if not zip_path.is_file():
        log(f"  henter {item['zip']}")
        zip_path.write_bytes(fetch(item["zip"]))
    published = re.search(rb"\b([a-f0-9]{64})\b", fetch(item["sha256"]))
    if not published:
        base.die(f"{what}: .sha256 fra releasen indeholder ingen hash")
    actual = hashlib.sha256(zip_path.read_bytes()).hexdigest()
    if published.group(1).decode() != actual:
        base.die(f"{what}: pakken matcher ikke den publicerede checksum")
    log(f"   {what} {item['version']}: {zip_path.name} · {zip_path.stat().st_size} B · sha256 {actual[:16]}… ✓")
    return zip_path


def extract_plugin(zip_path: Path, site: Path) -> None:
    """Lægger pakken på plads som WordPress ville gøre det (samme mappe)."""
    plugins = site / "wp-content" / "plugins"
    target = plugins / FOLDER
    if target.exists():
        shutil.rmtree(target)
    with zipfile.ZipFile(zip_path) as bundle:
        if not all(name.startswith(FOLDER + "/") for name in bundle.namelist()):
            base.die(f"{zip_path.name} har ikke {FOLDER}/ som topniveau")
        bundle.extractall(plugins)


def extract_copy(zip_path: Path, into: Path) -> Path:
    if into.exists():
        shutil.rmtree(into)
    into.mkdir(parents=True)
    with zipfile.ZipFile(zip_path) as bundle:
        bundle.extractall(into)
    return into / FOLDER


def make_synthetic_release(built_zip: Path, version: str, serve: Path) -> tuple[str, str]:
    """Bygger en «nyere udgivelse» af hovedgrenens pakke, så afvisningsgrenen kan måles."""
    higher = bump(version)
    staging = Path(tempfile.mkdtemp(prefix="sgap-upd-bump-"))
    tree = extract_copy(built_zip, staging)
    main = tree / MAIN_FILE
    source = main.read_text(encoding="utf-8")
    source = re.sub(r"(\*\s*Version:\s*)[0-9][0-9A-Za-z.\-]*", r"\g<1>" + higher, source, count=1)
    source = re.sub(r"(define\('SGAP_VERSION',\s*')[0-9][0-9A-Za-z.\-]*(',)", r"\g<1>" + higher + r"\g<2>", source, count=1)
    main.write_text(source, encoding="utf-8")

    out_dir = serve / "releases" / "download" / f"v{higher}"
    out_dir.mkdir(parents=True, exist_ok=True)
    zip_path = out_dir / f"steamgears-autopilot-v{higher}.zip"
    with zipfile.ZipFile(zip_path, "w", zipfile.ZIP_DEFLATED) as bundle:
        for file in sorted(tree.rglob("*")):
            if file.is_file():
                bundle.write(file, str(file.relative_to(tree.parent)))
    digest = hashlib.sha256(zip_path.read_bytes()).hexdigest()
    (out_dir / (zip_path.name + ".sha256")).write_text(f"{digest}  {zip_path.name}\n", encoding="utf-8")
    shutil.rmtree(staging, ignore_errors=True)
    log(f"   syntetisk udgivelse {higher}: {zip_path.name} · {zip_path.stat().st_size} B (kun opslaget er lokalt)")
    return higher, digest


def write_api(answer: Path, version: str, host: str) -> Path:
    """Et GitHub-formet `releases/latest`-svar med pakken på den lokale server."""
    zip_name = f"steamgears-autopilot-v{version}.zip"
    root = f"{host}/releases/download/v{version}/{zip_name}"
    answer.write_text(json.dumps({
        "tag_name": "v" + version,
        "html_url": f"https://github.com/humle93/steamgears-site/releases/tag/v{version}",
        "body": "Syntetisk testudgivelse til tools/wp_update_e2e.py — kun opslaget er lokalt.",
        "assets": [
            {"name": zip_name, "browser_download_url": root},
            {"name": zip_name + ".sha256", "browser_download_url": root + ".sha256"},
        ],
    }), encoding="utf-8")
    return answer


def run_phase(php: str, site: Path, name: str, results: list, **values: str) -> dict:
    helper = base.write_helper(site, f"update-{name}.php", base.render(CHECK_PHP, **values))
    result = subprocess.run([php, str(helper)], capture_output=True, text=True, timeout=300)
    payload = ""
    for line in result.stdout.splitlines():
        if line.startswith("SGAP_UPD "):
            payload = line[len("SGAP_UPD "):]
    if not payload:
        base.die(f"fasen «{name}» gav intet svar: " + (result.stderr or result.stdout).strip()[:800])
    data = json.loads(payload)
    for item in data["checks"]:
        results.append({"check": item["name"], "ok": item["ok"], "measured": item["detail"], "phase": name})
        log(("PASS " if item["ok"] else "FAIL ") + item["name"] + " — " + item["detail"])
    return data


def main() -> int:
    parser = argparse.ArgumentParser(description="Plugin_Upgrader::upgrade målt på et rigtigt WordPress.")
    parser.add_argument("--dir", default="/tmp/sgap-update-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær (ellers PHP_BIN, php, .tools/php)")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON til denne fil")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = base.find_php(args.php)
    port = args.port or base.free_port()
    package_dir = directory / "packages"

    log(f"== Miljø: {directory}")
    if args.fresh and directory.exists():
        shutil.rmtree(directory)
    directory.mkdir(parents=True, exist_ok=True)

    old, new = published_releases()
    log(f"   udgivet: {old['version']} → {new['version']} (GitHub-releasen, {new['published'][:10]})")
    old_zip = fetch_asset(old, package_dir, "fra")
    new_zip = fetch_asset(new, package_dir, "til")
    target_dir = extract_copy(new_zip, directory / "release-target")

    build_dir = Path(tempfile.mkdtemp(prefix="sgap-upd-build-"))
    local_zip, local_version, _ = base.plugin_package(None, build_dir)
    log(f"   hovedgrenen: {local_zip.name} · {local_version} fra release.py --build-zip")
    serve = directory / "serve"
    if serve.exists():
        shutil.rmtree(serve)
    higher, digest = make_synthetic_release(local_zip, local_version, serve)

    wordpress, installed = base.install(directory, php, port, old_zip, old["version"])
    log(f"   WordPress {wordpress} · plugin {installed} installeret fra den udgivne pakke · http://127.0.0.1:{port}")

    static_port = base.free_port()
    static = subprocess.Popen([php, "-S", f"127.0.0.1:{static_port}", "-t", str(serve)],
                              stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, start_new_session=True)
    process, handle = base.start_server(php, directory, port)
    results: list[dict] = []
    phases: list[dict] = []
    try:
        for _ in range(40):
            try:
                with urllib.request.urlopen(f"http://127.0.0.1:{static_port}/releases/download/v{higher}/", timeout=2):
                    break
            except (urllib.error.URLError, OSError):
                time.sleep(0.25)

        common = dict(host=f"127.0.0.1:{port}", plugin=PLUGIN, folder=FOLDER, target_dir=str(target_dir),
                      release_port=str(static_port))
        phases.append(run_phase(php, directory, "channel", results,
                                mode="channel", base=old["version"], target=new["version"],
                                package=new["zip"], api_file="", **common))

        status, body = base.http("GET", f"http://127.0.0.1:{port}/")
        results.append({"check": "sitet svarer 200 efter opdateringen", "phase": "channel",
                        "ok": status == 200 and len(body) > 1000, "measured": f"{status} · {len(body)} tegn"})
        log(("PASS " if results[-1]["ok"] else "FAIL ") + results[-1]["check"] + " — " + results[-1]["measured"])
        status, body = base.http("GET", f"http://127.0.0.1:{port}/?rest_route=/sgap/v1/channel-health")
        results.append({"check": "plugin’ets REST-rute svarer (401 = findes, 404 = væk)", "phase": "channel",
                        "ok": status in (200, 401, 403) and body.strip().startswith("{"),
                        "measured": f"{status} · {body.strip()[:80]}"})
        log(("PASS " if results[-1]["ok"] else "FAIL ") + results[-1]["check"] + " — " + results[-1]["measured"])

        api_file = write_api(directory / ".sgap-e2e" / "release.json", higher,
                             f"http://127.0.0.1:{static_port}")
        local = dict(base=local_version, target=higher,
                     package=f"http://127.0.0.1:{static_port}/releases/download/v{higher}/steamgears-autopilot-v{higher}.zip",
                     api_file=str(api_file), **common)

        extract_plugin(local_zip, directory)
        phases.append(run_phase(php, directory, "missing", results, mode="missing", **local))

        extract_plugin(local_zip, directory)
        phases.append(run_phase(php, directory, "tamper", results, mode="tamper", **local))

        for payload in phases[1:]:
            ok = payload["header_after"] == local_version and payload["active_after"]
            results.append({"check": f"efter afvisning ({payload['mode']}): versionen er stadig {local_version}",
                            "phase": payload["mode"], "ok": ok,
                            "measured": payload["header_after"] + " · aktiv: " + ("ja" if payload["active_after"] else "nej")})
            log(("PASS " if ok else "FAIL ") + results[-1]["check"] + " — " + results[-1]["measured"])
    finally:
        base.stop_server(process, handle)
        try:
            import os
            os.killpg(os.getpgid(static.pid), 15)
        except (ProcessLookupError, PermissionError):
            static.terminate()
        shutil.rmtree(build_dir, ignore_errors=True)

    passed = sum(1 for item in results if item["ok"])
    total = len(results)
    log(f"== {passed}/{total} PASS — WordPress {wordpress} · {old['version']} → {new['version']} "
        f"· hovedgrenen {local_version} → syntetisk {higher} · PHP {phases[0]['php']}")
    if args.json:
        report = {
            "measured_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
            "wordpress": wordpress,
            "php": phases[0]["php"],
            "channel": {"from": old, "to": new},
            "local": {"version": local_version, "synthetic": higher, "sha256": digest},
            "passed": passed,
            "total": total,
            "checks": results,
            "reports": [{"mode": item["mode"], "report": item.get("report"), "header_after": item.get("header_after")}
                        for item in phases],
        }
        Path(args.json).write_text(json.dumps(report, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
        log(f"   rapport: {args.json}")
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
