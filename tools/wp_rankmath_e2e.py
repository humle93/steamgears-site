#!/usr/bin/env python3
"""wp_rankmath_e2e.py — P37 målt mod en rigtig Rank Math-installation.

P37 stod som «fire af fem faser verificeret: kontrakt, PHP-kode, smoke-test og
installationspakke. Liveverifikation med Rank Math udestår.» Den femte fase kræver
Rank Math — og Rank Math kan installeres fra wordpress.org, så den kan måles på et
rigtigt WordPress uden ejerens adgang (samme standard som P24/P25/P34/P36).

Scriptet bygger engangssitet fra `tools/wp_pair_e2e.py`, installerer **Rank Math SEO
1.0.28x** fra wordpress.org og kører plugin'ets egne to evner:

  `SGAP_MCP_Tools::get_blog_home_meta()` og `update_blog_home_meta()`.

Målt: at forsidens titel og beskrivelse læses fra Rank Maths egen option
(`rank-math-options-titles`), at en statisk forside afvises med 409, at forældede
forventede værdier og markup afvises, at kun de to felter ændres, at Rank Math selv
printer titlen og beskrivelsen i `<head>` på `/`, og at fortryd kan gendanne en tom
beskrivelse.

    python3 tools/wp_rankmath_e2e.py
    python3 tools/wp_rankmath_e2e.py --fresh --json /tmp/rankmath.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import json
import re
import shutil
import subprocess
import sys
import tempfile
import time
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_pair_e2e as base  # noqa: E402  — samme engangssite og samme release-pakke som de andre e2e-kørsler

RANKMATH_ZIP = "https://downloads.wordpress.org/plugin/seo-by-rank-math.zip"
RANKMATH_DIR = "seo-by-rank-math"

CHECK_PHP = """<?php
// tools/wp_rankmath_e2e.py — P37 målt i plugin'ets egne evner mod rigtig Rank Math.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

add_filter('pre_wp_mail', '__return_false');

$out = [
    'phase' => '{phase}',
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

/** Topniveau-nøgler i Rank Maths option, med et fingeraftryk pr. værdi. */
function rm_fingerprints($option): array {
    if (!is_array($option)) {
        return [];
    }
    $out = [];
    foreach ($option as $key => $value) {
        $out[$key] = md5((string) json_encode($value));
    }
    return $out;
}

$rm = $out['rank_math'];
e2e('Rank Math er aktiv', $rm !== '', $rm !== '' ? 'RANK_MATH_VERSION ' . $rm : 'ikke indlæst');

$phase = '{phase}';
update_option('show_on_front', 'posts');

if ($phase === 'guards') {
    // 1. En statisk forside må ikke kunne læses som »seneste indlæg«.
    update_option('show_on_front', 'page');
    $static = SGAP_MCP_Tools::get_blog_home_meta();
    e2e('statisk forside afvises med sgap_blog_home_unavailable',
        is_wp_error($static) && $static->get_error_code() === 'sgap_blog_home_unavailable',
        is_wp_error($static) ? $static->get_error_code() : 'ingen fejl');
    update_option('show_on_front', 'posts');

    $read = SGAP_MCP_Tools::get_blog_home_meta();
    $out['read'] = $read;
    e2e('forsidens titel og beskrivelse læses fra Rank Math',
        is_array($read) && is_string($read['title'] ?? null) && is_string($read['description'] ?? null) && $read['title'] !== '',
        is_array($read) ? wp_json_encode($read) : (is_wp_error($read) ? $read->get_error_message() : 'ukendt'));

    if (!is_array($read)) {
        echo 'SGAP_RM ' . wp_json_encode($out) . "\\n";
        exit(0);
    }

    $stale = SGAP_MCP_Tools::update_blog_home_meta([
        'expected_title' => 'forældet titel',
        'expected_description' => 'forældet beskrivelse',
        'title' => 'Ny titel',
    ]);
    e2e('forældede forventede værdier afvises med sgap_blog_home_changed',
        is_wp_error($stale) && $stale->get_error_code() === 'sgap_blog_home_changed',
        is_wp_error($stale) ? $stale->get_error_code() : 'ingen fejl');

    $bad = SGAP_MCP_Tools::update_blog_home_meta([
        'expected_title' => $read['title'],
        'expected_description' => $read['description'],
        'title' => '<script>alert(1)</script>',
    ]);
    $still = SGAP_MCP_Tools::get_blog_home_meta();
    e2e('markup afvises som ikke-tekst, og titlen står urørt',
        is_wp_error($bad) && $bad->get_error_code() === 'sgap_blog_home_invalid'
        && is_array($still) && $still['title'] === $read['title'],
        is_wp_error($bad) ? $bad->get_error_code() : 'ingen fejl');

    $before = rm_fingerprints(get_option('rank-math-options-titles'));
    $title = 'Steamgears testforside';
    $description = 'En beskrivelse skrevet af evnen, ikke af en formular.';
    $saved = SGAP_MCP_Tools::update_blog_home_meta([
        'expected_title' => $read['title'],
        'expected_description' => $read['description'],
        'title' => $title,
        'description' => $description,
    ]);
    e2e('opdateringen gemmer og læser begge felter tilbage',
        is_array($saved) && $saved['title'] === $title && $saved['description'] === $description,
        is_array($saved) ? wp_json_encode($saved) : (is_wp_error($saved) ? $saved->get_error_message() : 'ukendt'));

    $option = get_option('rank-math-options-titles');
    e2e('Rank Maths egen option bærer de nye værdier',
        is_array($option) && ($option['homepage_title'] ?? null) === $title
        && ($option['homepage_description'] ?? null) === $description,
        is_array($option) ? wp_json_encode([$option['homepage_title'] ?? null, $option['homepage_description'] ?? null]) : 'ingen option');

    $after = rm_fingerprints($option);
    $changed = [];
    foreach ($after as $key => $hash) {
        if (($before[$key] ?? null) !== $hash) {
            $changed[] = $key;
        }
    }
    $missing = array_diff(array_keys($before), array_keys($after));
    sort($changed);
    e2e('kun de to forsidfelter er ændret i Rank Math',
        $changed === ['homepage_description', 'homepage_title'] && $missing === [],
        'ændret: ' . implode(', ', $changed) . ' · forsvundet: ' . count($missing));
    $out['option_keys'] = is_array($option) ? count($option) : 0;
}

if ($phase === 'undo') {
    $read = SGAP_MCP_Tools::get_blog_home_meta();
    $out['read'] = $read;
    e2e('beskrivelsen står stadig som den blev skrevet',
        is_array($read) && $read['description'] === '{description}', is_array($read) ? $read['description'] : 'ukendt');

    $undone = SGAP_MCP_Tools::update_blog_home_meta([
        'expected_title' => $read['title'] ?? '',
        'expected_description' => $read['description'] ?? '',
        'description' => '',
    ]);
    e2e('fortryd gendanner en tom beskrivelse',
        is_array($undone) && $undone['description'] === '', is_array($undone) ? wp_json_encode($undone) : 'fejl');

    $restored = SGAP_MCP_Tools::update_blog_home_meta([
        'expected_title' => $read['title'] ?? '',
        'expected_description' => '',
        'title' => '{original_title}',
    ]);
    e2e('titlen kan sættes tilbage til den oprindelige',
        is_array($restored) && $restored['title'] === '{original_title}',
        is_array($restored) ? $restored['title'] : 'fejl');
}

echo 'SGAP_RM ' . wp_json_encode($out) . "\\n";
"""

ACTIVATE_PHP = """<?php
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if (!is_plugin_active('{plugin}')) {
    $made = activate_plugin('{plugin}');
    if (is_wp_error($made)) {
        fwrite(STDERR, 'activate_plugin: ' . $made->get_error_message() . "\\n");
        exit(1);
    }
}
// Rank Math printer intet i frontend før registreringen er sprunget over — det er dette
// wizardens «Skip»-knap gør (includes/admin/class-registration.php:284).
add_option('rank_math_registration_skip', true);
if (!get_option('rank_math_registration_skip')) {
    update_option('rank_math_registration_skip', true);
}
echo json_encode([
    'active' => is_plugin_active('{plugin}'),
    'registration_skipped' => (bool) get_option('rank_math_registration_skip'),
    'version' => defined('RANK_MATH_VERSION') ? RANK_MATH_VERSION : null,
    'homepage_title' => get_option('rank-math-options-titles')['homepage_title'] ?? null,
    'has_description_key' => array_key_exists('homepage_description', (array) get_option('rank-math-options-titles')),
], JSON_UNESCAPED_SLASHES) . "\\n";
"""


def log(line: str = "") -> None:
    print(line, flush=True)


def run_php(php: str, site: Path, name: str, source: str) -> dict:
    helper = base.write_helper(site, name, source)
    result = subprocess.run([php, str(helper)], capture_output=True, text=True, timeout=300)
    payload = ""
    for line in result.stdout.splitlines():
        if line.startswith("SGAP_RM "):
            payload = line[len("SGAP_RM "):]
    if not payload:
        base.die(f"{name} gav intet svar: " + (result.stderr or result.stdout).strip()[:800])
    return json.loads(payload)


def collect(payload: dict, results: list, phase: str) -> None:
    for item in payload["checks"]:
        results.append({"check": item["name"], "ok": item["ok"], "measured": item["detail"], "phase": phase})
        log(("PASS " if item["ok"] else "FAIL ") + item["name"] + " — " + item["detail"])


def main() -> int:
    parser = argparse.ArgumentParser(description="P37 målt mod en rigtig Rank Math-installation.")
    parser.add_argument("--dir", default="/tmp/sgap-rankmath-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær (ellers PHP_BIN, php, .tools/php)")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON til denne fil")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = base.find_php(args.php)
    port = args.port or base.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-rm-pkg-"))

    log(f"== Miljø: {directory}")
    if args.fresh and directory.exists():
        shutil.rmtree(directory)
    zip_path, version, source = base.plugin_package(None, build_dir)
    wordpress, plugin_version = base.install(directory, php, port, zip_path, version)
    log(f"   WordPress {wordpress} · plugin {plugin_version} fra {source} · http://127.0.0.1:{port}")

    plugins = directory / "wp-content" / "plugins"
    rankmath = plugins / RANKMATH_DIR
    if not rankmath.is_dir():
        archive = directory / "rankmath.zip"
        base.download(RANKMATH_ZIP, archive)
        base.extract_zip(archive, rankmath)
        archive.unlink()
    log(f"   Rank Math hentet fra wordpress.org: {RANKMATH_DIR}")

    host = f"127.0.0.1:{port}"
    activation = json.loads(base.run_php(php, base.write_helper(
        directory, "rm-activate.php",
        base.render(ACTIVATE_PHP, host=host, plugin=f"{RANKMATH_DIR}/rank-math.php")), "Rank Math-aktivering"))
    if not activation.get("active"):
        base.die(f"Rank Math blev ikke aktivt: {activation}")
    log(f"   Rank Math {activation['version']} aktiv · homepage_title = {activation['homepage_title']!r}"
        f" · homepage_description findes: {activation['has_description_key']}")

    process, handle = base.start_server(php, directory, port)
    results: list[dict] = []
    phases: list[dict] = []
    try:
        guards = run_php(php, directory, "rm-guards.php",
                         base.render(CHECK_PHP, host=host, phase="guards", description="", original_title=""))
        phases.append(guards)
        collect(guards, results, "guards")

        status, body = base.http("GET", f"http://127.0.0.1:{port}/")
        title = re.search(r"<title[^>]*>(.*?)</title>", body, re.S | re.I)
        title = " ".join(title.group(1).split()) if title else ""
        results.append({"check": "Rank Math printer den nye titel på forsiden", "phase": "http",
                        "ok": status == 200 and "Steamgears testforside" in title, "measured": f"{status} · <title>{title}</title>"})
        log(("PASS " if results[-1]["ok"] else "FAIL ") + results[-1]["check"] + " — " + results[-1]["measured"])

        description = re.search(r'<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)', body, re.I)
        value = description.group(1) if description else ""
        results.append({"check": "Rank Math printer den nye beskrivelse som meta description", "phase": "http",
                        "ok": value == "En beskrivelse skrevet af evnen, ikke af en formular.",
                        "measured": value or "ingen meta description"})
        log(("PASS " if results[-1]["ok"] else "FAIL ") + results[-1]["check"] + " — " + results[-1]["measured"])

        original = str((guards.get("read") or {}).get("title", ""))
        description_text = "En beskrivelse skrevet af evnen, ikke af en formular."
        undo = run_php(php, directory, "rm-undo.php",
                       base.render(CHECK_PHP, host=host, phase="undo",
                                   description=description_text.replace("'", "\\'"),
                                   original_title=original.replace("'", "\\'")))
        phases.append(undo)
        collect(undo, results, "undo")

        status, body = base.http("GET", f"http://127.0.0.1:{port}/")
        description = re.search(r'<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)', body, re.I)
        value = description.group(1) if description else ""
        results.append({"check": "efter fortryd er meta description tom igen", "phase": "http",
                        "ok": status == 200 and value == "", "measured": value or "ingen meta description"})
        log(("PASS " if results[-1]["ok"] else "FAIL ") + results[-1]["check"] + " — " + results[-1]["measured"])
    finally:
        base.stop_server(process, handle)
        shutil.rmtree(build_dir, ignore_errors=True)

    passed = sum(1 for item in results if item["ok"])
    total = len(results)
    log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · Rank Math {activation['version']} · PHP {phases[0]['php']}")
    if args.json:
        report = {
            "measured_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
            "wordpress": wordpress,
            "php": phases[0]["php"],
            "plugin": plugin_version,
            "rank_math": activation["version"],
            "passed": passed,
            "total": total,
            "checks": results,
        }
        Path(args.json).write_text(json.dumps(report, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
        log(f"   rapport: {args.json}")
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
