#!/usr/bin/env python3
"""wp_channels_e2e.py — Facebook og Pinterest direkte målt gennem plugin'ets egen kø.

P11 stod på 0,53 af 0,60 d: Instagram-kanalen blev målt 8/12, men Facebook og Pinterest
havde stadig kun smoke-tests. Noten sagde «ejerens tokens og ét rigtigt opslag pr.
kanal». Denne kørsel måler den halvdel der kan måles uden ejerens konti: hele vejen fra
en rigtig WordPress-installation til et rigtigt HTTP-svar fra en Facebook- og en
Pinterest-server, med plugin'ets egen kø som indgang.

Scriptet bygger engangssitet med `tools/wp_e2e_env.py`, lægger release-pakken ind og
kalder `SGAP_RSS::release()` — cron'ens funktion — for to kø-rækker:

  1. **publish** — facebook-rækken har intet billede og skal derfor give et link-opslag
     (`POST /<side>/feed` med besked og tracking-link), mens pinterest-rækken får sit
     billede fra sidens eget kvadratiske billede og skal give en pin
     (`POST /v5/pins` med `media_source`, `link`, `title` og `alt_text`). Begge rækker
     skal ende som `published` med platformens id i rækken, i publish-loggen og — for
     Facebook — i det mapping-option der bruges til at læse sidens tal senere.
  2. **refusals** — Facebook svarer 401/190 og Pinterest afviser med «Missing:
     ['pins:write']». Rækkerne skal ikke brændes: de går retur i køen med den besked
     ejeren kan handle på.

Kun værtsnavnet er omdirigeret (`graph.facebook.com`, `api.pinterest.com`) gennem
`pre_http_request`; plugin'ets egen URL, headers og krop går uændret videre til den
lokale server, og svaret går retur gennem WordPress' HTTP-lag. Det eneste der ikke er
rigtigt, er ejerens sider og boards bag svaret.

    python3 tools/wp_channels_e2e.py
    python3 tools/wp_channels_e2e.py --fresh --json /tmp/channels.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import json
import shutil
import sys
import tempfile
import threading
import urllib.error
import urllib.parse
import urllib.request
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_e2e_env as env  # noqa: E402  — samme engangssite som de fem andre e2e-kørsler

sys.path.insert(0, str(env.ROOT / "tools" / "_deps"))
try:  # Pillow ligger i tools/_deps, som PDF-rendereren også bruger.
    from PIL import Image  # noqa: E402
except ImportError:  # pragma: no cover - miljøfejl, ikke en testfejl
    env.die("Pillow mangler. Kør bash tools/setup-agent-tools.sh (den lægger tools/_deps på plads).")

PAGE_ID = "123456789"
BOARD_ID = "987654321"
TOKENS = {"publish": "e2e-good-token", "refusals": "e2e-bad-token"}
CAPTION = "Kaffen bliver bedre af at blive kværnet sent — også som link-opslag. #kaffe"
PIN_TITLE = "Kaffe kværnet sent"

HANDLER_PHP = """<?php
// tools/wp_channels_e2e.py — P11's Facebook- og Pinterest-kanal målt gennem køen.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';

add_filter('pre_wp_mail', '__return_false');
// Kun værtsnavnet er omdirigeret: Facebook og Pinterest svarer fra den lokale server.
add_filter('http_allowed_safe_ports', static fn($ports) => array_merge((array) $ports, [(int) '{api_port}']));
add_filter('pre_http_request', static function ($pre, $args, $url) {
    $host = (string) wp_parse_url($url, PHP_URL_HOST);
    if (!in_array($host, ['graph.facebook.com', 'api.pinterest.com'], true)) {
        return $pre;
    }
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $query = (string) wp_parse_url($url, PHP_URL_QUERY);
    $args['sslverify'] = false;
    return wp_remote_request('http://127.0.0.1:{api_port}' . $path . ($query !== '' ? '?' . $query : ''), $args);
}, 10, 3);

$out = [
    'phase' => '{phase}',
    'wordpress' => get_bloginfo('version'),
    'plugin' => defined('SGAP_VERSION') ? SGAP_VERSION : null,
    'checks' => [],
];
function e2e(string $name, bool $ok, string $detail = ''): void {
    global $out;
    $out['checks'][] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
}

global $wpdb;
$queue = $wpdb->prefix . 'sgap_queue';
$audit = SGAP_Audit::table();
// Hver fase måler sin egen udlevering.
$wpdb->query("DELETE FROM {$queue}");
$wpdb->query("DELETE FROM {$audit}");

SGAP_Settings::set('publish_mode', 'rss');
SGAP_Settings::set('channels', 'facebook,pinterest');
SGAP_Settings::set('autopilot_enabled', 'yes');
SGAP_Settings::set('full_auto_enabled', 'no');
SGAP_Settings::set('quiet_start', 0);
SGAP_Settings::set('quiet_end', 0);
SGAP_Settings::set('quality_gate', 'off');
SGAP_Settings::set('batch_size', 5);
SGAP_Settings::set('daily_cap', 8);
SGAP_Settings::set('facebook_page_id', '{page}');
SGAP_Settings::set('facebook_graph_version', 'v21.0');
SGAP_Settings::set('facebook_direct', 'yes');
SGAP_Settings::set('facebook_access_token', '{token}');
SGAP_Settings::set('pinterest_board_id', '{board}');
SGAP_Settings::set('pinterest_direct', 'yes');
SGAP_Settings::set('pinterest_access_token', '{token}');
delete_option(SGAP_Facebook::POSTS);

$uploads = wp_upload_dir();
$stamp = '{phase}-' . substr(md5((string) mt_rand()), 0, 6);
$square_file = trailingslashit($uploads['path']) . 'e2e-pin-' . $stamp . '.jpg';
copy('{fixture_square}', $square_file);
$attachment = (int) wp_insert_attachment(['post_mime_type' => 'image/jpeg', 'post_title' => basename($square_file), 'post_status' => 'inherit'], $square_file, 0);
$size = @getimagesize($square_file) ?: [0, 0];
wp_update_attachment_metadata($attachment, ['width' => (int) $size[0], 'height' => (int) $size[1], 'file' => _wp_relative_upload_path($square_file), 'sizes' => []]);
$square_url = $uploads['url'] . '/' . basename($square_file);

// Facebook: et indlæg uden billeder, så link-opslaget (ikke foto-opslaget) måles.
$text_post = (int) wp_insert_post([
    'post_title' => 'Facebook link-opslag — ' . '{phase}',
    'post_content' => '<p>En side uden billeder.</p>',
    'post_status' => 'publish',
    'post_type' => 'post',
]);
// Pinterest: et indlæg med ét kvadratisk billede i teksten, som photo_for_post() finder.
$photo_post = (int) wp_insert_post([
    'post_title' => 'Pinterest-billede — ' . '{phase}',
    'post_content' => '<p>En side med et billede i teksten.</p><img src="' . esc_url($square_url) . '" alt="Kaffe" />',
    'post_status' => 'publish',
    'post_type' => 'post',
]);

$rows = [];
foreach ([
    'facebook' => ['post' => $text_post, 'title' => 'Facebook link-opslag — ' . '{phase}', 'body' => '{caption}', 'image' => ''],
    'pinterest' => ['post' => $photo_post, 'title' => '{pin_title}', 'body' => '{caption}', 'image' => ''],
] as $channel => $item) {
    $added = SGAP_Queue::add([
        'channel' => $channel,
        'title' => $item['title'],
        'body' => $item['body'],
        'destination_url' => home_url('/' . $channel . '-direkte-' . '{phase}' . '/'),
        'post_id' => $item['post'],
    ]);
    if (is_wp_error($added)) {
        fwrite(STDERR, 'SGAP_Queue::add (' . $channel . '): ' . $added->get_error_message() . "\\n");
        exit(1);
    }
    $rows[$channel] = (int) $added['id'];
}
$before = $wpdb->get_results("SELECT id, channel, image_url, status FROM {$queue} ORDER BY id");
e2e('begge kø-rækker starter uden billede',
    count($before) === 2 && !array_filter($before, static fn($row) => (string) $row->image_url !== ''),
    wp_json_encode($before));

$report = SGAP_RSS::release();
$after = [];
foreach ($rows as $channel => $id) {
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$queue} WHERE id = %d", $id));
    $after[$channel] = [
        'id' => $id,
        'status' => (string) ($row->status ?? ''),
        'image_url' => (string) ($row->image_url ?? ''),
        'external_id' => (string) ($row->external_id ?? ''),
        'error' => (string) ($row->error ?? ''),
        'attempts' => (int) ($row->attempts ?? 0),
        'log' => array_map(static fn($item) => ['outcome' => $item->outcome, 'status' => (int) $item->http_status, 'message' => (string) $item->message],
            $wpdb->get_results($wpdb->prepare("SELECT outcome, http_status, message FROM {$audit} WHERE queue_id = %d ORDER BY id", $id))),
    ];
}
$out['rows'] = $after;
$out['report'] = ['sent' => $report['sent'] ?? [], 'failed' => $report['failed'] ?? []];
$out['mapping'] = SGAP_Facebook::mapping();
$out['square_url'] = $square_url;

$direct = array_values(array_filter($report['sent'] ?? [], static fn($item) => in_array($item['direct'] ?? '', ['facebook', 'pinterest'], true)));

if ('{phase}' === 'publish') {
    e2e('facebook-rækken er published med sidens post-id',
        $after['facebook']['status'] === 'published' && $after['facebook']['external_id'] !== '',
        $after['facebook']['status'] . ' · ' . $after['facebook']['external_id']);
    e2e('facebook-rækken har intet billede — link-opslaget blev brugt',
        $after['facebook']['image_url'] === '', 'image_url ' . wp_json_encode($after['facebook']['image_url']));
    e2e('pinterest-rækken fik sidens eget billede og er published med pin-id',
        $after['pinterest']['status'] === 'published' && $after['pinterest']['external_id'] !== ''
        && str_contains($after['pinterest']['image_url'], 'e2e-pin-'),
        $after['pinterest']['status'] . ' · ' . $after['pinterest']['external_id'] . ' · ' . $after['pinterest']['image_url']);
    e2e('publish-loggen har 200 og platformens id for begge kanaler',
        ($after['facebook']['log'][0]['outcome'] ?? '') === 'published' && ($after['facebook']['log'][0]['status'] ?? 0) === 200
        && str_contains($after['facebook']['log'][0]['message'] ?? '', $after['facebook']['external_id'])
        && ($after['pinterest']['log'][0]['outcome'] ?? '') === 'published' && ($after['pinterest']['log'][0]['status'] ?? 0) === 200
        && str_contains($after['pinterest']['log'][0]['message'] ?? '', $after['pinterest']['external_id']),
        wp_json_encode([$after['facebook']['log'], $after['pinterest']['log']]));
    e2e('facebook-opslaget er husket til insights, knyttet til kø-rækken',
        isset($out['mapping'][$after['facebook']['external_id']])
        && (int) ($out['mapping'][$after['facebook']['external_id']]['queue'] ?? 0) === $after['facebook']['id'],
        wp_json_encode($out['mapping']));
    e2e('rapporten melder begge kanaler som direkte',
        count($direct) === 2 && array_column($direct, 'direct') === ['facebook', 'pinterest'],
        wp_json_encode($report['sent'] ?? []));
}

if ('{phase}' === 'refusals') {
    e2e('en afvist Facebook-token sender rækken retur i køen med beskeden',
        $after['facebook']['status'] === 'queued' && $after['facebook']['attempts'] === 1
        && str_contains($after['facebook']['error'], 'refused the access token')
        && str_contains($after['facebook']['error'], 'HTTP 401'),
        $after['facebook']['status'] . ' · forsøg ' . $after['facebook']['attempts'] . ' · ' . $after['facebook']['error']);
    e2e('en pins:write-afvisning navngiver de manglende scopes',
        $after['pinterest']['status'] === 'queued' && $after['pinterest']['attempts'] === 1
        && str_contains($after['pinterest']['error'], 'Missing:') && str_contains($after['pinterest']['error'], 'pins:write'),
        $after['pinterest']['status'] . ' · forsøg ' . $after['pinterest']['attempts'] . ' · ' . $after['pinterest']['error']);
    e2e('intet blev sendt, og loggen har begge fejl med platformens status',
        $direct === [] && ($after['facebook']['log'][0]['status'] ?? 0) === 401
        && ($after['pinterest']['log'][0]['status'] ?? 0) === 401,
        wp_json_encode([$after['facebook']['log'], $after['pinterest']['log']]));
}

echo 'SGAP_CHANNELS ' . wp_json_encode($out) . "\\n";
"""


class Api(BaseHTTPRequestHandler):
    """Facebook- og Pinterest-stand-in: svarer på de endpoints plugin'et kalder."""

    records: list[dict] = []

    def log_message(self, format: str, *args) -> None:  # noqa: A002 - stille server
        pass

    def _token(self) -> str:
        header = self.headers.get("Authorization", "")
        return header[len("Bearer "):] if header.startswith("Bearer ") else ""

    def _answer(self, code: int, payload: dict) -> None:
        body = json.dumps(payload).encode()
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self) -> None:  # noqa: N802 - http.server-navnet
        self._record({})

    def do_POST(self) -> None:  # noqa: N802 - http.server-navnet
        length = int(self.headers.get("Content-Length") or 0)
        raw = self.rfile.read(length).decode("utf-8", "replace")
        content_type = self.headers.get("Content-Type", "")
        if "json" in content_type:
            try:
                body = json.loads(raw) if raw else {}
            except json.JSONDecodeError:
                body = {"_raw": raw}
        else:
            body = dict(urllib.parse.parse_qsl(raw, keep_blank_values=True))
        token = self._token()
        self._record(body)
        if self.path.startswith("/v5/pins"):
            if token == TOKENS["refusals"]:
                self._answer(401, {"code": 1, "message": "Missing: ['pins:write']"})
                return
            self._answer(201, {"id": "pin-1", "board_id": body.get("board_id", "")})
            return
        if token == TOKENS["refusals"]:
            self._answer(401, {"error": {"message": "Invalid OAuth access token", "code": 190}})
            return
        self._answer(200, {"id": PAGE_ID + "_1", "post_id": PAGE_ID + "_1"})

    def _record(self, body) -> None:
        Api.records.append({
            "token": self._token(),
            "method": self.command,
            "path": self.path,
            "body": body,
            "content_type": self.headers.get("Content-Type", ""),
        })


def fixture_image(work: Path) -> Path:
    square = work / "square.jpg"
    Image.new("RGB", (1080, 1080), (52, 74, 60)).save(square, "JPEG", quality=90)
    return square


def main() -> int:
    parser = argparse.ArgumentParser(description="Facebook og Pinterest direkte målt gennem plugin'ets kø.")
    parser.add_argument("--dir", default="/tmp/sgap-channels-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær (ellers PHP_BIN, php, .tools/php)")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON til denne fil")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    port = args.port or env.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-channels-pkg-"))
    work = Path(tempfile.mkdtemp(prefix="sgap-channels-fixtures-"))

    env.log(f"== Miljø: {directory}")
    zip_path, version, source = env.plugin_package(None, build_dir)
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)
    env.log(f"   WordPress {wordpress} · plugin {plugin_version} fra {source} · http://127.0.0.1:{port}")

    square = fixture_image(work)
    api = ThreadingHTTPServer(("127.0.0.1", 0), Api)
    api_port = int(api.server_address[1])
    thread = threading.Thread(target=api.serve_forever, daemon=True)
    thread.start()
    env.log(f"   Facebook/Pinterest-stand-in: http://127.0.0.1:{api_port} (kun værtsnavnet er omdirigeret)")

    results: list[dict] = []
    payloads: dict[str, dict] = {}
    try:
        with env.server(php, directory, port):
            for phase in ("publish", "refusals"):
                payload = env.json_helper(
                    php, directory, f"channels-{phase}.php",
                    env.render(HANDLER_PHP, host=f"127.0.0.1:{port}", api_port=str(api_port), phase=phase,
                               token=TOKENS[phase], page=PAGE_ID, board=BOARD_ID, caption=CAPTION,
                               pin_title=PIN_TITLE, fixture_square=str(square)),
                    marker="SGAP_CHANNELS ", timeout=300)
                payloads[phase] = payload
                for item in payload["checks"]:
                    results.append({"check": item["name"], "ok": item["ok"], "measured": item["detail"], "phase": phase})
                    env.log(("PASS " if item["ok"] else "FAIL ") + item["name"] + " — " + item["detail"])
    finally:
        api.shutdown()
        api.server_close()
        thread.join(timeout=5)

    def add(name: str, ok: bool, measured: str, phase: str) -> None:
        results.append({"check": name, "ok": ok, "measured": measured, "phase": phase})
        env.log(("PASS " if ok else "FAIL ") + name + " — " + measured)

    good = [r for r in Api.records if r["token"] == TOKENS["publish"]]
    feed = [r for r in good if "/feed" in r["path"]]
    pins = [r for r in good if r["path"].startswith("/v5/pins")]
    pin_body = pins[0]["body"] if pins else {}
    feed_body = feed[0]["body"] if feed else {}
    facebook_row = payloads.get("publish", {}).get("rows", {}).get("facebook", {})
    pinterest_row = payloads.get("publish", {}).get("rows", {}).get("pinterest", {})
    add("Facebook fik et link-opslag med besked og tracking-link",
        len(feed) == 1 and feed[0]["path"].endswith(f"/{PAGE_ID}/feed")
        and feed_body.get("message") == CAPTION and "/go/" in str(feed_body.get("link", ""))
        and f"/go/{facebook_row.get('id', 0)}/" in str(feed_body.get("link", "")),
        f"{feed[0]['path'] if feed else '—'} · link {feed_body.get('link', '—')}",
        "publish")
    add("Pinterest fik en pin med billede, board, link og alt-tekst",
        len(pins) == 1 and pin_body.get("board_id") == BOARD_ID
        and (pin_body.get("media_source") or {}).get("source_type") == "image_url"
        and str((pin_body.get("media_source") or {}).get("url", "")).endswith(".jpg")
        and f"/go/{pinterest_row.get('id', 0)}/" in str(pin_body.get("link", ""))
        and pin_body.get("title") == PIN_TITLE and pin_body.get("alt_text") == PIN_TITLE,
        f"{pins[0]['path'] if pins else '—'} · board {pin_body.get('board_id', '—')} · billede {str((pin_body.get('media_source') or {}).get('url', '—'))[-18:]} · link {pin_body.get('link', '—')}",
        "publish")

    bad = [r for r in Api.records if r["token"] == TOKENS["refusals"]]
    add("de to afvisninger ramte hver sit endpoint, og intet blev oprettet",
        len([r for r in bad if "/feed" in r["path"]]) == 1 and len([r for r in bad if r["path"].startswith("/v5/pins")]) == 1
        and not payloads.get("refusals", {}).get("report", {}).get("sent"),
        f"{len(bad)} kald · sendt {len(payloads.get('refusals', {}).get('report', {}).get('sent', []))}",
        "refusals")

    passed = sum(1 for item in results if item["ok"])
    total = len(results)
    env.log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · PHP {env.php_version(php)} · stand-in 127.0.0.1:{api_port}")
    if args.json:
        env.write_report(args.json, {
            "wordpress": wordpress,
            "plugin": plugin_version,
            "php": env.php_version(php),
            "api_port": api_port,
            "phases": {name: {"rows": data.get("rows"), "report": data.get("report"), "mapping": data.get("mapping")}
                       for name, data in payloads.items()},
            "api": Api.records,
            "passed": passed,
            "total": total,
            "checks": results,
        })
    shutil.rmtree(build_dir, ignore_errors=True)
    shutil.rmtree(work, ignore_errors=True)
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
