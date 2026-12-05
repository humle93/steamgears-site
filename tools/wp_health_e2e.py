#!/usr/bin/env python3
"""wp_health_e2e.py — P34 og P36 målt i plugin'ets egen kode på et rigtigt WordPress.

De to poster stod begge som «IKKE målt: installeret og …» i `projektstatus.json`:
P34 skulle ses genoptage et fejlet opslag, og P36 skulle ses i det daglige selvtjek.
Dette script lukker dem med en kørsel:

  1. bygger release-pakken (samme kommando som release-workflowen) og installerer den i
     engangssitet fra `tools/wp_pair_e2e.py`,
  2. starter `php -S` på samme adresse som `wp-config.php` peger på,
  3. skriver en PHP-fejllog med to friske fatale fejl (en fra et plugin, en fra et mu-plugin)
     og en der er 30 timer gammel,
  4. kører `SGAP_PhpFatals` og `SGAP_Auto::health()` i WordPress og prøver P36: linjen skal
     navngive begge skyldige og udelade den gamle,
  5. laver en fejlet Instagram-række i `{prefix}sgap_queue` på et indlæg uden billede, kører
     selvtjekket (rækken skal blive stående), giver indlægget et fremhævet billede og kører
     igen: rækken skal nu være `queued` med billedet skrevet på, og en tredje kørsel må ikke
     sætte den i kø igen.

Alt er den udgivne kode på en rigtig WordPress — ingen stubs af plugin'ets egne funktioner.

    python3 tools/wp_health_e2e.py
    python3 tools/wp_health_e2e.py --fresh --json /tmp/health.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import json
import shutil
import subprocess
import sys
import tempfile
import time
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_pair_e2e as base  # noqa: E402  — samme miljø og samme release-pakke som parrings-testen


CHECK_PHP = """<?php
// tools/wp_health_e2e.py — P34 og P36 målt i plugin'ets egen kode på et rigtigt WordPress.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
// Der er ingen mailer i sandkassen, og mailen er ikke det der måles her.
add_filter('pre_wp_mail', '__return_false');

$out = [
    'wordpress' => get_bloginfo('version'),
    'plugin' => defined('SGAP_VERSION') ? SGAP_VERSION : null,
    'checks' => [],
];
function e2e(string $name, bool $ok, string $detail = ''): void {
    global $out;
    $out['checks'][] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
}

/* ---------- P36: PHP-fatale fejl i det daglige selvtjek ---------- */
$log = (string) ini_get('error_log');
e2e('P36: den aktive PHP-fejllog er den der læses', SGAP_PhpFatals::log_path() === $log && $log !== '', $log);
$fatals = SGAP_PhpFatals::recent();
$components = array_column($fatals, 'component');
sort($components);
e2e('P36: to friske fatale fejl, grupperet på plugin og mu-plugin',
    $components === ['mu-plugins/old-mu.php', 'plugins/old-plugin'], implode(', ', $components));
$line = SGAP_PhpFatals::problem($fatals);
e2e('P36: linjen navngiver begge skyldige og tæller dem',
    str_contains($line, '2 PHP fatal errors in the last 24 h')
    && str_contains($line, 'plugins/old-plugin') && str_contains($line, 'mu-plugins/old-mu.php'), $line);
e2e('P36: en fatal der er ældre end 24 timer ignoreres',
    !str_contains(wp_json_encode($fatals), 'themes/old-theme'), wp_json_encode($components));

$health = SGAP_Auto::health();
$fatal_lines = array_values(array_filter($health['problems'], static fn($p) => str_contains($p, 'PHP fatal error')));
e2e('P36: linjen står i det daglige selvtjek',
    count($fatal_lines) === 1 && $fatal_lines[0] === $line, $fatal_lines[0] ?? 'ingen linje');

/* ---------- P34: fejlet opslag uden billede kommer i køen igen ---------- */
global $wpdb;
$table = $wpdb->prefix . 'sgap_queue';
$post = wp_insert_post([
    'post_title' => 'P34 e2e — kaffe uden billede',
    'post_content' => 'Der er intet billede på denne side endnu.',
    'post_status' => 'publish',
    'post_type' => 'post',
]);
$fingerprint = hash('sha256', 'p34-e2e-' . $post);
$wpdb->insert($table, [
    'post_id' => (int) $post,
    'channel' => 'instagram',
    'destination_url' => home_url('/p34-e2e/'),
    'title' => 'P34 e2e',
    'status' => 'failed',
    'error' => 'needs a photo: no image found',
    'attempts' => 1,
    'fingerprint' => $fingerprint,
]);
$id = (int) $wpdb->insert_id;
$row = $wpdb->get_row($wpdb->prepare("SELECT id, status, image_url, error FROM {$table} WHERE id = %d", $id));
e2e('P34: en fejlet række står i køen', $id > 0 && ($row->status ?? '') === 'failed', 'id ' . $id . ' · ' . ($row->status ?? '?'));

$before = SGAP_Auto::health();
$still = (string) $wpdb->get_var($wpdb->prepare("SELECT status FROM {$table} WHERE id = %d", $id));
e2e('P34: uden billede bliver rækken stående som fejlet, og selvtjekket siger det',
    $still === 'failed'
    && (bool) array_filter($before['problems'], static fn($p) => str_contains($p, 'posts failed'))
    && !array_filter($before['problems'], static fn($p) => str_contains($p, 'queued again')),
    $still . ' · ' . implode(' | ', $before['problems']));

/* Et rigtigt fremhævet billede: 1200×800 PNG i mediebiblioteket (den statiske PHP har GD uden JPEG). */
$uploads = wp_upload_dir();
$file = trailingslashit($uploads['path']) . 'p34-e2e.png';
$image = imagecreatetruecolor(1200, 800);
imagefill($image, 0, 0, imagecolorallocate($image, 122, 92, 70));
imagepng($image, $file);
imagedestroy($image);
$attachment = wp_insert_attachment([
    'post_mime_type' => 'image/png',
    'post_title' => 'P34 e2e billede',
    'post_status' => 'inherit',
], $file, $post);
wp_update_attachment_metadata($attachment, wp_generate_attachment_metadata($attachment, $file));
set_post_thumbnail($post, $attachment);
e2e('P34: indlægget har nu et fremhævet billede', get_the_post_thumbnail_url($post, 'large') !== '',
    (string) get_the_post_thumbnail_url($post, 'large'));

$after = SGAP_Auto::health();
$row = $wpdb->get_row($wpdb->prepare("SELECT status, image_url, error FROM {$table} WHERE id = %d", $id));
e2e('P34: rækken er sat i kø igen med billedet skrevet på',
    ($row->status ?? '') === 'queued' && (string) ($row->image_url ?? '') !== '' && ($row->error ?? null) === null,
    ($row->status ?? '?') . ' · ' . ($row->image_url ?? ''));
e2e('P34: selvtjekket siger at opslaget er genoptaget',
    in_array('1 posts that failed for want of a photo now have one and are queued again.', $after['problems'], true),
    implode(' | ', $after['problems']));
e2e('P34: id’et huskes, så rækken kun genoptages én gang',
    in_array($id, array_map('intval', (array) get_option(SGAP_Auto::PHOTO_REVIVED, [])), true),
    wp_json_encode(get_option(SGAP_Auto::PHOTO_REVIVED)));

$third = SGAP_Auto::health();
$count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE fingerprint = %s", $fingerprint));
e2e('P34: en tredje kørsel sætter den ikke i kø igen og laver ingen dublet',
    !array_filter($third['problems'], static fn($p) => str_contains($p, 'queued again')) && $count === 1,
    'rækker med fingerprint: ' . $count);

echo 'SGAP_E2E ' . wp_json_encode($out) . "\\n";
"""


def main() -> int:
    parser = argparse.ArgumentParser(description="P34 og P36 målt på et rigtigt WordPress.")
    parser.add_argument("--dir", default="/tmp/sgap-health-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær (ellers PHP_BIN, php, .tools/php)")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON til denne fil")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = base.find_php(args.php)
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-health-pkg-"))
    zip_path, version, package_source = base.plugin_package(None, build_dir)
    port = args.port or base.free_port()

    base.log(f"== Miljø: {directory}")
    if args.fresh and directory.exists():
        shutil.rmtree(directory)
    wordpress, plugin_version = base.install(directory, php, port, zip_path, version)
    base.log(f"   WordPress {wordpress} · plugin {plugin_version} fra {package_source} · http://127.0.0.1:{port}")

    # Fejlloggen skal ligge før processen starter: SGAP_PhpFatals læser ini error_log.
    log_path = directory / "php-error.log"
    now = int(time.time())
    stamp = lambda when: time.strftime("%d-%b-%Y %H:%M:%S UTC", time.gmtime(when))
    log_path.write_text(
        f"[{stamp(now - 30 * 3600)}] PHP Fatal error:  Uncaught Error: old theme helper is gone in "
        f"{directory}/wp-content/themes/old-theme/functions.php:44\n"
        f"[{stamp(now - 600)}] PHP Fatal error:  Uncaught Error: Call to undefined function old_helper() in "
        f"{directory}/wp-content/plugins/old-plugin/old.php:12\n"
        f"[{stamp(now - 300)}] PHP Fatal error:  Uncaught Error: Call to undefined function mu_helper() in "
        f"{directory}/wp-content/mu-plugins/old-mu.php:7\n",
        encoding="utf-8")

    process, handle = base.start_server(php, directory, port)
    try:
        site = directory
        helper = base.write_helper(site, "health-check.php", base.render(CHECK_PHP, host=f"127.0.0.1:{port}"))
        result = subprocess.run([php, "-d", f"error_log={log_path}", str(helper)],
                                capture_output=True, text=True, timeout=180)
        marker = "SGAP_E2E "
        payload = ""
        for line in result.stdout.splitlines():
            if line.startswith(marker):
                payload = line[len(marker):]
        if not payload:
            base.die("check-scriptet gav intet svar: " + (result.stderr or result.stdout).strip()[:600])
        report = json.loads(payload)
    finally:
        base.stop_server(process, handle)
        shutil.rmtree(build_dir, ignore_errors=True)

    passed = 0
    for check in report["checks"]:
        base.log(("PASS " if check["ok"] else "FAIL ") + check["name"] + " — " + (check["detail"] or "")[:200])
        passed += 1 if check["ok"] else 0
    total = len(report["checks"])
    base.log(f"== {passed}/{total} PASS — WordPress {report['wordpress']} · plugin {report['plugin']}")

    if args.json:
        report.update({
            "measured_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
            "py": sys.version.split()[0],
            "zip": zip_path.name,
            "package_source": package_source,
            "passed": passed,
            "total": total,
        })
        Path(args.json).write_text(json.dumps(report, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
        base.log(f"   rapport: {args.json}")
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
