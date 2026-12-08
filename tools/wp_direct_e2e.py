#!/usr/bin/env python3
"""wp_direct_e2e.py — Instagram direkte publicering målt gennem plugin'ets egen kø.

P11 (Publer udfases), P32 (billede fra sidens egne billeder) og P35 (Instagram får et
billede i rette format) stod alle som «IKKE målt: installeret på et site og et rigtigt
opslag». Denne kørsel lukker den halvdel der kan måles uden ejerens konto: hele vejen
fra en rigtig WordPress-installation til et rigtigt HTTP-svar fra en Graph-server.

Scriptet bygger engangssitet med `tools/wp_e2e_env.py`, lægger release-pakken ind,
opretter et indlæg med to rigtige billeder i mediebiblioteket — et lille fremhævet
(160×102) og et kvadratisk i teksten (1080×1080) — og lægger en kø-række **uden**
billede. Derefter kaldes `SGAP_RSS::release()`, den funktion cron'en bruger:

  1. **publish** — kø-rækken får sit billede fra `SGAP_Auto::photo_for_post()` (P32),
     som for Instagram vælger det kvadratiske billede og springer det lille fremhævede
     over (P35). `SGAP_Direct` sender det til Graph: container → status → media_publish,
     og rækken bliver `published` med medie-id'et i både rækken og publish-loggen.
  2. **token** — Graph svarer 401 med kode 190: rækken bliver `failed` med beskeden om
     at tokenet skal fornyes, og der sendes **ingen** media_publish.
  3. **processing** — containeren ender i `ERROR`: rækken fejler med besked om at
     billedet ikke kunne behandles, og intet publish-kald går ud.

Graph-serveren er en lokal HTTPS-server med selvsigneret certifikat, og WordPress
taler med den over rigtigt netværk (`instagram_graph_host` peger på 127.0.0.1). Den
henter selv billedet fra `image_url`, som Instagram gør, så målingen også beviser at
billedadressen er en offentligt læsbar JPEG. Det eneste der ikke er rigtigt, er
Instagram-kontoen bag svaret: ejerens token og et opslag på den levende konto kan
ikke køres herfra.

    python3 tools/wp_direct_e2e.py
    python3 tools/wp_direct_e2e.py --fresh --json /tmp/direct.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import json
import shutil
import ssl
import subprocess
import sys
import tempfile
import threading
import time
import urllib.error
import urllib.parse
import urllib.request
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_e2e_env as env  # noqa: E402  — samme engangssite som de fire andre e2e-kørsler

sys.path.insert(0, str(env.ROOT / "tools" / "_deps"))
try:  # Pillow ligger i tools/_deps, som PDF-rendereren også bruger.
    from PIL import Image  # noqa: E402
except ImportError:  # pragma: no cover - miljøfejl, ikke en testfejl
    env.die("Pillow mangler. Kør bash tools/setup-agent-tools.sh (den lægger tools/_deps på plads).")

ACCOUNT = "17841400000000001"
MEDIA = {"publish": "1784-media-publish", "token": "", "processing": ""}
TOKENS = {"publish": "e2e-good-token", "token": "e2e-bad-token", "processing": "e2e-pending-token"}
CAPTION = "Kaffen bliver bedre af at blive kværnet sent — og af et billede i rette format. #kaffe"

HANDLER_PHP = """<?php
// tools/wp_direct_e2e.py — P11/P32/P35 målt gennem plugin'ets egen kø-udlevering.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';

add_filter('pre_wp_mail', '__return_false');
// Graph-stand-in'en: kun værtsnavnet er omdirigeret. Plugin'ets egen URL, headers og
// krop går uændret videre til en lokal HTTPS-server, og svaret går retur gennem
// WordPress' HTTP-lag, så alt andet end selve Instagram-kontoen er rigtigt.
add_filter('https_ssl_verify', '__return_false');
add_filter('http_allowed_safe_ports', static fn($ports) => array_merge((array) $ports, [(int) '{graph_port}']));
add_filter('pre_http_request', static function ($pre, $args, $url) {
    if (wp_parse_url($url, PHP_URL_HOST) !== SGAP_Instagram::HOST_IG) {
        return $pre;
    }
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $query = (string) wp_parse_url($url, PHP_URL_QUERY);
    $args['sslverify'] = false;
    return wp_remote_request('https://127.0.0.1:{graph_port}' . $path . ($query !== '' ? '?' . $query : ''), $args);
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
// Hver fase måler sin egen udlevering, ikke rester fra den forrige.
$wpdb->query("DELETE FROM {$queue}");
$wpdb->query("DELETE FROM {$audit}");

SGAP_Settings::set('publish_mode', 'rss');
SGAP_Settings::set('channels', 'instagram');
SGAP_Settings::set('autopilot_enabled', 'yes');
SGAP_Settings::set('full_auto_enabled', 'no');
SGAP_Settings::set('quiet_start', 0);
SGAP_Settings::set('quiet_end', 0);
SGAP_Settings::set('quality_gate', 'off');
SGAP_Settings::set('batch_size', 5);
SGAP_Settings::set('daily_cap', 8);
SGAP_Settings::set('instagram_direct', 'yes');
SGAP_Settings::set('instagram_user_id', '{account}');
SGAP_Settings::set('instagram_graph_host', '127.0.0.1:{graph_port}');
SGAP_Settings::set('instagram_access_token', '{token}');

/* To rigtige billeder i mediebiblioteket: et lille fremhævet og et kvadratisk i teksten. */
$uploads = wp_upload_dir();
$stamp = '{phase}-' . substr(md5((string) mt_rand()), 0, 6);
$small_file = trailingslashit($uploads['path']) . 'e2e-small-' . $stamp . '.jpg';
$square_file = trailingslashit($uploads['path']) . 'e2e-square-' . $stamp . '.jpg';
copy('{fixture_small}', $small_file);
copy('{fixture_square}', $square_file);

$attach = static function (string $file): int {
    $id = (int) wp_insert_attachment(['post_mime_type' => 'image/jpeg', 'post_title' => basename($file), 'post_status' => 'inherit'], $file, 0);
    $size = @getimagesize($file) ?: [0, 0];
    wp_update_attachment_metadata($id, [
        'width' => (int) $size[0],
        'height' => (int) $size[1],
        'file' => _wp_relative_upload_path($file),
        'sizes' => [],
    ]);
    return $id;
};
$small_id = $attach($small_file);
$square_id = $attach($square_file);
$square_url = $uploads['url'] . '/' . basename($square_file);
$small_url = $uploads['url'] . '/' . basename($small_file);

$post = (int) wp_insert_post([
    'post_title' => 'Instagram direkte — ' . '{phase}',
    'post_content' => '<p>En side med to billeder: det lille er fremhævet, det kvadratiske står i teksten.</p>'
        . '<img src="' . esc_url($square_url) . '" alt="Kaffe i en kop" />',
    'post_status' => 'publish',
    'post_type' => 'post',
]);
set_post_thumbnail($post, $small_id);
e2e('indlægget har et lille fremhævet billede og et kvadratisk i teksten',
    get_the_post_thumbnail_url($post, 'large') !== '' && get_post_thumbnail_id($post) === $small_id,
    $small_url . ' · ' . $square_url);

$added = SGAP_Queue::add([
    'channel' => 'instagram',
    'title' => 'Instagram direkte — ' . '{phase}',
    'body' => '{caption}',
    'destination_url' => home_url('/instagram-direkte-' . '{phase}' . '/'),
    'post_id' => $post,
]);
if (is_wp_error($added)) {
    fwrite(STDERR, 'SGAP_Queue::add: ' . $added->get_error_message() . "\\n");
    exit(1);
}
$id = (int) $added['id'];
$before = $wpdb->get_row($wpdb->prepare("SELECT image_url, status FROM {$queue} WHERE id = %d", $id));
e2e('kø-rækken starter uden billede, så det skal findes på siden',
    ($before->status ?? '') === 'queued' && (string) ($before->image_url ?? '') === '',
    'status ' . ($before->status ?? '?') . ' · image_url ' . wp_json_encode($before->image_url ?? null));

$report = SGAP_RSS::release();
$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$queue} WHERE id = %d", $id));
$attempts = (int) ($row->attempts ?? 0);
$log = $wpdb->get_results($wpdb->prepare("SELECT outcome, http_status, message FROM {$audit} WHERE queue_id = %d ORDER BY id", $id));
$out['row'] = ['id' => $id, 'status' => (string) ($row->status ?? ''), 'image_url' => (string) ($row->image_url ?? ''),
    'external_id' => (string) ($row->external_id ?? ''), 'error' => (string) ($row->error ?? ''),
    'body' => (string) ($row->body ?? ''), 'scheduled_at' => (string) ($row->scheduled_at ?? ''), 'attempts' => $attempts];
$out['audit'] = array_map(static fn($item) => ['outcome' => $item->outcome, 'status' => (int) $item->http_status, 'message' => (string) $item->message], $log);
$out['report'] = ['sent' => $report['sent'] ?? [], 'failed' => $report['failed'] ?? [], 'blocked' => $report['blocked'] ?? ''];
$out['small_url'] = $small_url;
$out['square_url'] = $square_url;

$phase = '{phase}';
$direct = array_values(array_filter($report['sent'] ?? [], static fn($item) => ($item['direct'] ?? '') === 'instagram'));

if ($phase === 'publish') {
    e2e('P35 vælger det kvadratiske billede frem for det lille fremhævede',
        str_contains($out['row']['image_url'], 'e2e-square-') && !str_contains($out['row']['image_url'], 'e2e-small-'),
        $out['row']['image_url']);
    e2e('rækken er published med medie-id’et fra media_publish',
        $out['row']['status'] === 'published' && $out['row']['external_id'] === '{media}',
        $out['row']['status'] . ' · ' . $out['row']['external_id']);
    e2e('publish-loggen har 200 og medie-id’et',
        count($out['audit']) === 1 && $out['audit'][0]['outcome'] === 'published'
        && $out['audit'][0]['status'] === 200 && str_contains($out['audit'][0]['message'], 'Instagram media {media}'),
        wp_json_encode($out['audit']));
    e2e('rapporten melder udleveringen som direkte på instagram',
        count($direct) === 1 && $direct[0]['job_id'] === '{media}', wp_json_encode($report['sent'] ?? []));
}

if ($phase === 'token') {
    // Et afvist token er en kendt fejl: rækken går retur i køen med ét forsøg brugt,
    // så et nyt token kan sende den senere — den brændes ikke som en ukendt fejl.
    e2e('en afvist token sender rækken retur i køen med beskeden og ét forsøg brugt',
        $out['row']['status'] === 'queued' && $out['row']['attempts'] === 1 && $out['row']['error'] !== ''
        && $out['row']['external_id'] === '',
        $out['row']['status'] . ' · forsøg ' . $out['row']['attempts'] . ' · ' . $out['row']['error']);
    e2e('beskeden siger at tokenet skal fornyes, og hvilken HTTP-status der kom',
        str_contains($out['row']['error'], 'refused the access token') && str_contains($out['row']['error'], 'HTTP 401'),
        $out['row']['error']);
    e2e('intet blev sendt, og loggen kalder det en ny kø-dag',
        $direct === [] && ($out['audit'][0]['outcome'] ?? '') === 'requeued' && ($out['audit'][0]['status'] ?? 0) === 401,
        wp_json_encode($out['audit']));
}

if ($phase === 'processing') {
    e2e('en container i ERROR gør rækken failed med det samme',
        $out['row']['status'] === 'failed' && $out['row']['external_id'] === '',
        $out['row']['status'] . ' · forsøg ' . $out['row']['attempts'] . ' · ' . $out['row']['error']);
    e2e('beskeden navngiver container-status, så fejlen kan handles',
        str_contains($out['row']['error'], 'could not process the image (container status ERROR)'),
        $out['row']['error']);
    e2e('intet media_publish blev sendt for en container der ikke er klar',
        $direct === [] && ($out['audit'][0]['outcome'] ?? '') === 'failed', wp_json_encode($out['audit']));
}

echo 'SGAP_DIRECT ' . wp_json_encode($out) . "\\n";
"""


class Graph(BaseHTTPRequestHandler):
    """Graph-stand-in: svarer som Instagrams content publishing-endpoints."""

    records: list[dict] = []

    def log_message(self, format: str, *args) -> None:  # noqa: A002 - stille server
        pass

    def _token(self) -> str:
        header = self.headers.get("Authorization", "")
        return header[len("Bearer "):] if header.startswith("Bearer ") else ""

    def _record(self, **fields) -> None:
        Graph.records.append({"token": self._token(), **fields})

    def _answer(self, code: int, payload: dict) -> None:
        body = json.dumps(payload).encode()
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_POST(self) -> None:  # noqa: N802 - http.server-navnet
        length = int(self.headers.get("Content-Length") or 0)
        raw = self.rfile.read(length).decode("utf-8", "replace")
        form = dict(urllib.parse.parse_qsl(raw, keep_blank_values=True))
        token = self._token()
        self._record(method="POST", path=self.path, form=form)
        if token == TOKENS["token"]:
            self._answer(401, {"error": {"message": "Invalid OAuth access token", "type": "OAuthException", "code": 190}})
            return
        if self.path.endswith("/media_publish"):
            self._answer(200, {"id": MEDIA["publish"]})
            return
        # Containeren: Instagram henter selv billedet fra image_url.
        image = form.get("image_url", "")
        fetched = {"status": 0, "type": "", "bytes": 0}
        try:
            with urllib.request.urlopen(image, timeout=20) as answer:
                data = answer.read()
                fetched = {"status": answer.status, "type": answer.headers.get("Content-Type", ""), "bytes": len(data)}
        except (urllib.error.URLError, OSError) as error:
            fetched = {"status": 0, "type": str(error)[:80], "bytes": 0}
        self._record(method="FETCH", path=image, form=fetched)
        label = next((name for name, value in TOKENS.items() if value == token), "unknown")
        self._answer(200, {"id": "container-" + label})

    def do_GET(self) -> None:  # noqa: N802 - http.server-navnet
        token = self._token()
        self._record(method="GET", path=self.path, form={})
        if token == TOKENS["processing"]:
            self._answer(200, {"status_code": "ERROR", "status": "Error: Media processing failed"})
            return
        self._answer(200, {"status_code": "FINISHED", "status": "Finished"})


def graph_server(work: Path) -> tuple[ThreadingHTTPServer, int, threading.Thread, Path]:
    """Lokal HTTPS-server med selvsigneret certifikat; returnerer (server, port, tråd, cert)."""
    key, cert = work / "graph-key.pem", work / "graph-cert.pem"
    made = subprocess.run(
        ["openssl", "req", "-x509", "-newkey", "rsa:2048", "-nodes", "-days", "1",
         "-keyout", str(key), "-out", str(cert), "-subj", "/CN=127.0.0.1"],
        capture_output=True, text=True)
    if made.returncode != 0:
        env.die("kunne ikke lave et certifikat til Graph-serveren: " + (made.stderr or made.stdout).strip()[:400])
    server = ThreadingHTTPServer(("127.0.0.1", 0), Graph)
    context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.load_cert_chain(certfile=str(cert), keyfile=str(key))
    server.socket = context.wrap_socket(server.socket, server_side=True)
    thread = threading.Thread(target=server.serve_forever, daemon=True)
    thread.start()
    return server, int(server.server_address[1]), thread, cert


def fixture_images(work: Path) -> tuple[Path, Path]:
    small = work / "small.jpg"
    square = work / "square.jpg"
    Image.new("RGB", (160, 102), (122, 92, 70)).save(small, "JPEG", quality=90)
    top = Image.new("RGB", (1080, 1080), (52, 74, 60))
    top.save(square, "JPEG", quality=90)
    return small, square


def main() -> int:
    parser = argparse.ArgumentParser(description="Instagram direkte publicering målt gennem plugin'ets kø.")
    parser.add_argument("--dir", default="/tmp/sgap-direct-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær (ellers PHP_BIN, php, .tools/php)")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON til denne fil")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    port = args.port or env.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-direct-pkg-"))
    work = Path(tempfile.mkdtemp(prefix="sgap-direct-fixtures-"))

    env.log(f"== Miljø: {directory}")
    zip_path, version, source = env.plugin_package(None, build_dir)
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)
    env.log(f"   WordPress {wordpress} · plugin {plugin_version} fra {source} · http://127.0.0.1:{port}")

    small, square = fixture_images(work)
    server, graph_port, thread, cert = graph_server(work)
    env.log(f"   Graph-stand-in: https://127.0.0.1:{graph_port} (selvsigneret certifikat)")

    results: list[dict] = []
    payloads: dict[str, dict] = {}
    try:
        with env.server(php, directory, port):
            for phase in ("publish", "token", "processing"):
                payload = env.json_helper(
                    php, directory, f"direct-{phase}.php",
                    env.render(HANDLER_PHP, host=f"127.0.0.1:{port}", graph_port=str(graph_port),
                               phase=phase, token=TOKENS[phase], account=ACCOUNT, caption=CAPTION,
                               media=MEDIA["publish"], fixture_small=str(small), fixture_square=str(square)),
                    marker="SGAP_DIRECT ", timeout=300)
                payloads[phase] = payload
                for item in payload["checks"]:
                    results.append({"check": item["name"], "ok": item["ok"], "measured": item["detail"], "phase": phase})
                    env.log(("PASS " if item["ok"] else "FAIL ") + item["name"] + " — " + item["detail"])
    finally:
        server.shutdown()
        server.server_close()
        thread.join(timeout=5)

    def record(token: str, method: str, suffix: str = "") -> list[dict]:
        return [r for r in Graph.records if r["token"] == token and r["method"] == method
                and (suffix == "" or r["path"].endswith(suffix) or suffix in r["path"])]

    def add(name: str, ok: bool, measured: str, phase: str) -> None:
        results.append({"check": name, "ok": ok, "measured": measured, "phase": phase})
        env.log(("PASS " if ok else "FAIL ") + name + " — " + measured)

    good = TOKENS["publish"]
    containers = record(good, "POST", "/media") 
    containers = [r for r in containers if not r["path"].endswith("/media_publish")]
    publishes = record(good, "POST", "/media_publish")
    statuses = record(good, "GET")
    fetches = [r for r in Graph.records if r["method"] == "FETCH" and r["token"] == good]
    container = containers[0] if containers else {"form": {}, "path": ""}
    add("Graph fik en container med kø-rækkens billede og tekst",
        len(containers) == 1 and container["form"].get("image_url", "").find("e2e-square-") != -1
        and container["form"].get("caption", "") == CAPTION,
        f"{len(containers)} container · image_url {container['form'].get('image_url', '—')[-28:]} · caption {len(container['form'].get('caption', ''))} tegn",
        "publish")
    add("Graph hentede billedet som en offentligt læsbar JPEG",
        len(fetches) == 1 and fetches[0]["form"].get("status") == 200
        and fetches[0]["form"].get("type", "").startswith("image/jpeg") and fetches[0]["form"].get("bytes", 0) > 2000,
        f"{fetches[0]['form'].get('status') if fetches else '—'} · {fetches[0]['form'].get('type') if fetches else '—'} · {fetches[0]['form'].get('bytes') if fetches else 0} B",
        "publish")
    add("status blev spurgt om containeren, og media_publish sendte dens id",
        len(statuses) == 1 and "fields=status_code" in statuses[0]["path"]
        and len(publishes) == 1 and publishes[0]["form"].get("creation_id") == "container-publish",
        (statuses[0]["path"] if statuses else "—") + " · creation_id " + (publishes[0]["form"].get("creation_id", "—") if publishes else "—"),
        "publish")

    bad = TOKENS["token"]
    add("en afvist token stopper før media_publish",
        len([r for r in record(bad, "POST", "/media") if not r["path"].endswith("/media_publish")]) == 1
        and record(bad, "POST", "/media_publish") == [],
        f"{len(record(bad, 'POST'))} kald · media_publish {len(record(bad, 'POST', '/media_publish'))}",
        "token")

    pending = TOKENS["processing"]
    add("en container i ERROR får intet media_publish",
        len([r for r in record(pending, "POST", "/media") if not r["path"].endswith("/media_publish")]) == 1
        and record(pending, "POST", "/media_publish") == [] and len(record(pending, "GET")) == 1,
        f"{len(record(pending, 'GET'))} status-kald · media_publish {len(record(pending, 'POST', '/media_publish'))}",
        "processing")

    passed = sum(1 for item in results if item["ok"])
    total = len(results)
    env.log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · PHP {env.php_version(php)} · Graph-stand-in 127.0.0.1:{graph_port}")
    if args.json:
        env.write_report(args.json, {
            "wordpress": wordpress,
            "plugin": plugin_version,
            "php": env.php_version(php),
            "graph_port": graph_port,
            "phases": {name: {"row": data.get("row"), "audit": data.get("audit"), "report": data.get("report")}
                       for name, data in payloads.items()},
            "graph": Graph.records,
            "passed": passed,
            "total": total,
            "checks": results,
        })
    shutil.rmtree(build_dir, ignore_errors=True)
    shutil.rmtree(work, ignore_errors=True)
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
