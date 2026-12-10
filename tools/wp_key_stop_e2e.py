#!/usr/bin/env python3
"""wp_key_stop_e2e.py — P38 og P42 målt på et rigtigt WordPress gennem cron, AJAX og publish-hook.

P38 (7.112.0) og P42 (7.115.1) stod begge på 0,075 af 0,10 d med de sidste 0,025 d som
«IKKE målt: installeret på et site». Dette script bygger engangssitet via `tools/wp_e2e_env.py`
og fremprovokerer afvist nøgle (HTTP 401/403) gennem pluginnets rigtige indgange:

  1. p38_mwapi_401      — daglig kørsel (`SGAP_Install::GENERATE_CRON`) med 4 ventende sider
                          og MWAPI HTTP 401: præcis 1 kald, `stop_reason === 'key'`, 3 venter,
                          besked peger på api.mwapi.dev/keys, 0 kladder, ingen nedkøling.
  2. p38_openrouter_403 — samme 4 sider med `ai_text_provider=openrouter_free` og HTTP 403:
                          præcis 1 kald (roterer IKKE over de 3 :free-modeller og prøver ikke
                          side 2–4), besked peger på openrouter.ai/keys.
  3. p38_dashboard      — «Generate now» (`wp_ajax_sgap_gen_one`) med MWAPI HTTP 401:
                          `stop: true`, `stop_reason: 'key'`, `stop_text` med `{n}` og
                          api.mwapi.dev/keys, 0 kladder og ingen nedkøling.
  4. p38_recovered      — udbyderen svarer HTTP 200: næste kørsel tager alle 4 ventende sider
                          (4 kald, 12 kladder, alle 4 får `_sgap_promoted_at`).
  5. p42_new_posts_401  — 4 nye publicerede indlæg udløser `transition_post_status` ->
                          `SGAP_Auto::on_publish()`, derefter `SGAP_Auto::NEW_CONTENT_CRON` mod
                          HTTP 401: præcis 1 kald, `credit_stop: 4`, `stop_reason: 'key'`, alle 4
                          bliver i `sgap_new_content` med den afviste først, og nyt forsøg
                          planlægges ~6 timer frem.
  6. p42_500_and_200    — mod HTTP 500 prøves begge indlæg på en 2-post-liste (2 kald, intet
                          stop); mod HTTP 200 tages alle 4 nye indlæg (4 kald, 12 kladder,
                          `sgap_new_content` tom, alle 4 har `_sgap_promoted_at`).

Kun værtsnavnene (`api.mwapi.dev` og `openrouter.ai`) omdirigeres via `pre_http_request` til en
lokal HTTP-server; URL-sti, `Authorization`-header og JSON-krop går uændret igennem.

    python3 tools/wp_key_stop_e2e.py
    python3 tools/wp_key_stop_e2e.py --fresh --json /tmp/key_stop.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import json
import re
import shutil
import sys
import tempfile
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_e2e_env as env  # noqa: E402

MWAPI_KEY = "e2e-bad-mwapi-key"
OR_KEY = "sk-or-v1-e2e-bad-key"
MODEL = "e2e-mwapi-model"
PAGES = 4
CHANNELS = ["facebook", "instagram", "pinterest"]
BUDGET = 1500 + 700 * len(CHANNELS)
ANSWER_TEXT = "Kaffen bliver bedre af at blive kværnet lige inden brygning. #kaffe"
DASH_TITLE = "Nøglestop dashboard"

HANDLER_PHP = """<?php
// tools/wp_key_stop_e2e.py — P38 og P42 målt gennem cron, AJAX og publish-hook.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';

add_filter('pre_wp_mail', '__return_false');
// Hold AI-editoren slukket, så kald-antallet kun måler tekstgenereringen.
add_filter('sgap_editor_models', '__return_empty_array');
add_filter('http_allowed_safe_ports', static fn($ports) => array_merge((array) $ports, [(int) '{api_port}']));
// Kun værtsnavnet omdirigeres: pluginnets sti, Authorization-header og JSON-krop går uændret videre.
add_filter('pre_http_request', static function ($pre, $args, $url) {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if (!in_array($host, ['api.mwapi.dev', 'openrouter.ai'], true)) {
        return $pre;
    }
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $query = (string) wp_parse_url($url, PHP_URL_QUERY);
    $target = 'http://127.0.0.1:{api_port}' . $path . ($query !== '' ? '?' . $query : '');
    $args['sslverify'] = false;
    $args['headers'] = array_merge((array) ($args['headers'] ?? []), ['X-SGAP-Orig-Host' => $host]);
    return wp_remote_request($target, $args);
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
$drafts = $wpdb->prefix . 'sgap_ai_drafts';
$queue = $wpdb->prefix . 'sgap_queue';
$meta = SGAP_Generator::META;
$phase = '{phase}';

$promoted = static function (array $pages) use ($meta): array {
    return array_map(static fn($id) => (int) get_post_meta($id, $meta, true), $pages);
};

if ($phase === 'p38_mwapi_401') {
    foreach (get_posts(['post_type' => ['post', 'product'], 'post_status' => 'any', 'numberposts' => -1]) as $old) {
        wp_delete_post($old->ID, true);
    }
    $wpdb->query("DELETE FROM {$drafts}");
    $wpdb->query("DELETE FROM {$queue}");
    delete_option('sgap_last_generate');
    delete_option('sgap_last_promote_new');
    delete_option('sgap_new_content');
    wp_clear_scheduled_hook(SGAP_Auto::NEW_CONTENT_CRON);

    SGAP_Settings::set('autopilot_enabled', 'yes');
    SGAP_Settings::set('full_auto_enabled', 'no');
    SGAP_Settings::set('auto_seo', 'no');
    SGAP_Settings::set('channels', '{channels}');
    SGAP_Settings::set('posts_per_day', {pages});
    SGAP_Settings::set('repost_cooldown_days', 30);
    SGAP_Settings::set('quality_gate', 'off');
    SGAP_Settings::set('publish_mode', 'rss');
    SGAP_Settings::set('ai_text_provider', 'mwapi');
    SGAP_Settings::set('mwapi_api_key', '{mwapi_key}');
    SGAP_Settings::set('mwapi_model', '{model}');
    SGAP_Settings::set('openrouter_api_key', '');

    $ids = [];
    for ($i = 1; $i <= {pages}; $i++) {
        $ids[] = (int) wp_insert_post([
            'post_title' => 'Nøglestop side ' . $i,
            'post_content' => '<p>Side ' . $i . ' om håndbrygning af filterkaffe med nok indhold til AI-opslag.</p>',
            'post_excerpt' => 'Filterkaffe guide ' . $i . '.',
            'post_status' => 'publish',
            'post_type' => 'post',
        ]);
    }
    update_option('sgap_e2e_pages', $ids, false);

    do_action(SGAP_Install::GENERATE_CRON);
    $report = get_option('sgap_last_generate', []);
    $draft_rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$drafts}");
    $queue_rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$queue}");
    $stamps = $promoted($ids);
    $errors = array_map('strval', (array) ($report['errors'] ?? []));
    $joined = implode("\\n", $errors);
    $out['report'] = $report;
    $out['pages'] = $ids;

    e2e('p38 mwapi: kørslen stoppede ved første 401 (1 side forsøgt, 0 kladder)',
        (int) ($report['sources'] ?? -1) === 1 && (int) ($report['drafts'] ?? -1) === 0,
        'sources ' . (int) ($report['sources'] ?? -1) . ' · drafts ' . (int) ($report['drafts'] ?? -1));
    e2e('p38 mwapi: stop_reason er key og 3 sider venter stadig',
        ($report['stop_reason'] ?? '') === 'key' && (int) ($report['credit_stop'] ?? 0) === {pages} - 1,
        'stop_reason ' . wp_json_encode($report['stop_reason'] ?? null) . ' · credit_stop ' . wp_json_encode($report['credit_stop'] ?? null));
    e2e('p38 mwapi: fejlbeskeden beder om ny nøgle på api.mwapi.dev/keys, ikke kredit',
        str_contains($joined, 'MWAPI refused the AI key (HTTP 401/403)')
        && str_contains($joined, '3 more page(s) wait')
        && str_contains($joined, 'api.mwapi.dev/keys')
        && !str_contains($joined, 'too little credit'),
        $joined);
    e2e('p38 mwapi: 0 kladder, 0 kø-rækker og ingen nedkøling sat',
        $draft_rows === 0 && $queue_rows === 0 && !array_filter($stamps),
        'kladder ' . $draft_rows . ' · kø ' . $queue_rows . ' · nedkøling ' . wp_json_encode($stamps));
}

if ($phase === 'p38_openrouter_403') {
    $ids = array_map('intval', (array) get_option('sgap_e2e_pages', []));
    SGAP_Settings::set('ai_text_provider', 'openrouter_free');
    SGAP_Settings::set('openrouter_api_key', '{or_key}');
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    update_option(SGAP_OpenRouter::NEXT, 0, false);
    set_transient(SGAP_OpenRouter::CATALOG, ['vendor/a:free', 'vendor/b:free', 'openrouter/free'], HOUR_IN_SECONDS);

    do_action(SGAP_Install::GENERATE_CRON);
    $report = get_option('sgap_last_generate', []);
    $errors = array_map('strval', (array) ($report['errors'] ?? []));
    $joined = implode("\\n", $errors);
    $stamps = $promoted($ids);
    $out['report'] = $report;

    e2e('p38 openrouter: stoppede straks på 403 (1 side forsøgt, 0 kladder)',
        (int) ($report['sources'] ?? -1) === 1 && (int) ($report['drafts'] ?? -1) === 0
        && ($report['stop_reason'] ?? '') === 'key' && (int) ($report['credit_stop'] ?? 0) === {pages} - 1,
        wp_json_encode($report));
    e2e('p38 openrouter: beskeden peger på openrouter.ai/keys og ikke kredit',
        str_contains($joined, 'OpenRouter refused the AI key (HTTP 401/403)')
        && str_contains($joined, 'openrouter.ai/keys')
        && !str_contains($joined, 'too little credit'),
        $joined);
    e2e('p38 openrouter: ingen af de 4 sider fik nedkøling',
        !array_filter($stamps), wp_json_encode($stamps));
}

if ($phase === 'p38_dashboard') {
    SGAP_Settings::set('ai_text_provider', 'mwapi');
    SGAP_Settings::set('openrouter_api_key', '');

    $dash = (int) wp_insert_post([
        'post_title' => '{dash_title}',
        'post_content' => '<p>Dashboard testside for P38 nøglestop.</p>',
        'post_status' => 'publish',
        'post_type' => 'post',
    ]);
    $before = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$drafts}");
    add_filter('wp_doing_ajax', '__return_true');
    $die = static function ($message = '', $title = '', $args = []) {
        throw new RuntimeException('E2E_DIE');
    };
    add_filter('wp_die_ajax_handler', static fn() => $die);
    add_filter('wp_die_handler', static fn() => $die);
    wp_set_current_user(1);
    $_POST = ['post_id' => $dash, 'nonce' => wp_create_nonce('sgap_generate')];
    $_REQUEST = $_POST;
    ob_start();
    try {
        do_action('wp_ajax_sgap_gen_one');
    } catch (Throwable $caught) {
        $out['die'] = $caught->getMessage();
    }
    $raw = trim((string) ob_get_clean());
    $answer = json_decode($raw, true);
    $after = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$drafts}");
    $dash_stamp = (int) get_post_meta($dash, $meta, true);
    wp_delete_post($dash, true);
    $out['answer'] = $answer;

    e2e('p38 dashboard: Generate now svarer stop=true med stop_reason=key og api.mwapi.dev/keys',
        is_array($answer) && ($answer['success'] ?? false) === true
        && ($answer['data']['stop'] ?? false) === true
        && ($answer['data']['stop_reason'] ?? '') === 'key'
        && str_contains((string) ($answer['data']['stop_text'] ?? ''), '{n}')
        && str_contains((string) ($answer['data']['stop_text'] ?? ''), 'api.mwapi.dev/keys'),
        wp_json_encode($answer));
    e2e('p38 dashboard: 0 nye kladder og ingen nedkøling på siden',
        $dash_stamp === 0 && $after === $before,
        'nedkøling ' . $dash_stamp . ' · kladder ' . $before . ' → ' . $after);
}

if ($phase === 'p38_recovered') {
    $ids = array_map('intval', (array) get_option('sgap_e2e_pages', []));
    do_action(SGAP_Install::GENERATE_CRON);
    $report = get_option('sgap_last_generate', []);
    $stamps = $promoted($ids);
    $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$drafts}");
    $out['report'] = $report;

    e2e('p38 recovered: næste kørsel tog alle 4 ventende sider (12 kladder, 0 fejl)',
        (int) ($report['sources'] ?? -1) === {pages}
        && (int) ($report['drafts'] ?? -1) === 12
        && $total === 12
        && !isset($report['credit_stop'])
        && ($report['errors'] ?? []) === [],
        wp_json_encode($report));
    e2e('p38 recovered: alle 4 sider fik nedkøling efter 200-svar',
        count($stamps) === {pages} && !in_array(0, $stamps, true),
        wp_json_encode($stamps));
}

if ($phase === 'p42_new_posts_401') {
    foreach (get_posts(['post_type' => ['post', 'product'], 'post_status' => 'any', 'numberposts' => -1]) as $old) {
        wp_delete_post($old->ID, true);
    }
    $wpdb->query("DELETE FROM {$drafts}");
    $wpdb->query("DELETE FROM {$queue}");
    delete_option('sgap_last_promote_new');
    delete_option('sgap_new_content');
    wp_clear_scheduled_hook(SGAP_Auto::NEW_CONTENT_CRON);

    SGAP_Settings::set('autopilot_enabled', 'yes');
    SGAP_Settings::set('full_auto_enabled', 'no');
    SGAP_Settings::set('auto_seo', 'no');
    SGAP_Settings::set('ai_text_provider', 'mwapi');
    SGAP_Settings::set('mwapi_api_key', '{mwapi_key}');
    SGAP_Settings::set('mwapi_model', '{model}');

    $new_ids = [];
    for ($i = 1; $i <= {pages}; $i++) {
        $new_ids[] = (int) wp_insert_post([
            'post_title' => 'Nyt indlæg P42-' . $i,
            'post_content' => '<p>Nyt publiceret indlæg ' . $i . ' der udløser transition_post_status.</p>',
            'post_status' => 'publish',
            'post_type' => 'post',
        ]);
    }
    update_option('sgap_e2e_new_pages', $new_ids, false);

    $queued_ids = array_values(array_map('intval', (array) get_option('sgap_new_content', [])));
    $initial_next = SGAP_Scheduler::next(SGAP_Auto::NEW_CONTENT_CRON);
    e2e('p42 hook: on_publish samlede alle 4 nye indlæg og planlagde første kørsel',
        $queued_ids === $new_ids && is_int($initial_next) && $initial_next > time(),
        'ids=' . wp_json_encode($queued_ids) . ' next=' . wp_json_encode($initial_next));

    wp_clear_scheduled_hook(SGAP_Auto::NEW_CONTENT_CRON);
    do_action(SGAP_Auto::NEW_CONTENT_CRON);

    $report = get_option('sgap_last_promote_new', []);
    $remaining = array_values(array_map('intval', (array) get_option('sgap_new_content', [])));
    $retry_next = SGAP_Scheduler::next(SGAP_Auto::NEW_CONTENT_CRON);
    $stamps = $promoted($new_ids);
    $draft_rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$drafts}");
    $errors = array_map('strval', (array) ($report['errors'] ?? []));
    $joined = implode("\\n", $errors);
    $out['report'] = $report;
    $out['remaining'] = $remaining;
    $out['retry_next'] = $retry_next;

    e2e('p42 refusal: 4 nye indlæg mod HTTP 401 = 1 forsøgt kilde og stop_reason=key',
        (int) ($report['sources'] ?? -1) === 1 && (int) ($report['drafts'] ?? -1) === 0
        && ($report['stop_reason'] ?? '') === 'key' && (int) ($report['credit_stop'] ?? 0) === {pages},
        wp_json_encode($report));
    e2e('p42 refusal: rapporten siger at 4 sider venter og nøglen blev afvist',
        str_contains($joined, '4 more page(s) wait') && str_contains($joined, 'refused the AI key'),
        $joined);
    e2e('p42 refusal: alle 4 indlæg bliver i sgap_new_content med det afviste først',
        $remaining === $new_ids, wp_json_encode($remaining));
    e2e('p42 refusal: nyt forsøg planlagt ca. 6 timer frem uden kladder eller nedkøling',
        is_int($retry_next) && $retry_next >= time() + 5 * HOUR_IN_SECONDS
        && $draft_rows === 0 && !array_filter($stamps),
        'retry_delta_s=' . (is_int($retry_next) ? ($retry_next - time()) : 'none') . ' kladder=' . $draft_rows);
}

if ($phase === 'p42_non_key_500') {
    $new_ids = array_map('intval', (array) get_option('sgap_e2e_new_pages', []));
    update_option('sgap_new_content', array_slice($new_ids, 0, 2), false);
    wp_clear_scheduled_hook(SGAP_Auto::NEW_CONTENT_CRON);

    do_action(SGAP_Auto::NEW_CONTENT_CRON);
    $report = get_option('sgap_last_promote_new', []);
    $out['report'] = $report;

    e2e('p42 500: ikke-nøglefejl prøver begge indlæg og stopper ikke',
        (int) ($report['sources'] ?? -1) === 2 && !isset($report['credit_stop']) && ($report['stop_reason'] ?? '') === '',
        wp_json_encode($report));
}

if ($phase === 'p42_recovered_200') {
    $new_ids = array_map('intval', (array) get_option('sgap_e2e_new_pages', []));
    update_option('sgap_new_content', $new_ids, false);
    wp_clear_scheduled_hook(SGAP_Auto::NEW_CONTENT_CRON);

    do_action(SGAP_Auto::NEW_CONTENT_CRON);
    $report = get_option('sgap_last_promote_new', []);
    $remaining = get_option('sgap_new_content', []);
    $stamps = $promoted($new_ids);
    $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$drafts}");
    $out['report'] = $report;

    e2e('p42 200: alle 4 nye indlæg tog imod (12 kladder, 0 fejl, tom kø)',
        (int) ($report['sources'] ?? -1) === {pages} && (int) ($report['drafts'] ?? -1) === 12
        && $total === 12 && empty($remaining) && ($report['errors'] ?? []) === [],
        wp_json_encode($report));
    e2e('p42 200: alle 4 nye indlæg har nu _sgap_promoted_at',
        count($stamps) === {pages} && !in_array(0, $stamps, true),
        wp_json_encode($stamps));
}

echo 'SGAP_KEYSTOP ' . wp_json_encode($out) . "\\n";
"""


class Stand_In(BaseHTTPRequestHandler):
    """Lokal modpart for api.mwapi.dev og openrouter.ai per fase."""

    mode = "p38_mwapi_401"
    records: list[dict] = []

    def log_message(self, format: str, *args) -> None:  # noqa: A002
        pass

    def _answer(self, code: int, payload: dict) -> None:
        body = json.dumps(payload).encode()
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_POST(self) -> None:  # noqa: N802
        length = int(self.headers.get("Content-Length") or 0)
        raw = self.rfile.read(length).decode("utf-8", "replace")
        try:
            body = json.loads(raw) if raw else {}
        except json.JSONDecodeError:
            body = {"_raw": raw}
        header = self.headers.get("Authorization", "")
        Stand_In.records.append({
            "mode": Stand_In.mode,
            "orig_host": self.headers.get("X-SGAP-Orig-Host", ""),
            "token": header[len("Bearer "):] if header.startswith("Bearer ") else "",
            "path": self.path,
            "body": body,
        })
        if Stand_In.mode in ("p38_mwapi_401", "p38_dashboard", "p42_new_posts_401"):
            self._answer(401, {"error": {"message": "Invalid API key"}})
            return
        if Stand_In.mode == "p38_openrouter_403":
            self._answer(403, {"error": {"message": "Key disabled"}})
            return
        if Stand_In.mode == "p42_non_key_500":
            self._answer(500, {"error": {"message": "Upstream down"}})
            return
        posts = [{
            "channel": ch,
            "title": "Håndbrygget kaffe — " + ch,
            "text": ANSWER_TEXT,
            "hashtags": ["#kaffe"],
            "alt_text": "Kaffe i en keramikkop"
        } for ch in CHANNELS]
        self._answer(200, {
            "id": "chatcmpl-keystop-e2e",
            "object": "chat.completion",
            "model": body.get("model", ""),
            "choices": [{
                "index": 0,
                "message": {"role": "assistant", "content": json.dumps({"posts": posts}, ensure_ascii=False)},
                "finish_reason": "stop",
            }],
            "usage": {"prompt_tokens": 400, "completion_tokens": 120, "total_tokens": 520},
        })


def main() -> int:
    parser = argparse.ArgumentParser(description="P38 og P42 målt mod et rigtigt WordPress.")
    parser.add_argument("--dir", default="/tmp/sgap-key-stop-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S")
    parser.add_argument("--php", default=None, help="php-binær")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    port = args.port or env.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-keystop-pkg-"))

    env.log(f"== Miljø: {directory}")
    zip_path, version, source = env.plugin_package(None, build_dir)
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)
    env.log(f"   WordPress {wordpress} · plugin {plugin_version} fra {source} · http://127.0.0.1:{port}")

    stand_in = ThreadingHTTPServer(("127.0.0.1", 0), Stand_In)
    api_port = int(stand_in.server_address[1])
    thread = threading.Thread(target=stand_in.serve_forever, daemon=True)
    thread.start()
    env.log(f"   AI stand-in: http://127.0.0.1:{api_port} (kun api.mwapi.dev / openrouter.ai omdirigeres)")

    phases_order = (
        "p38_mwapi_401",
        "p38_openrouter_403",
        "p38_dashboard",
        "p38_recovered",
        "p42_new_posts_401",
        "p42_non_key_500",
        "p42_recovered_200",
    )
    results: list[dict] = []
    payloads: dict[str, dict] = {}
    try:
        with env.server(php, directory, port):
            for phase in phases_order:
                Stand_In.mode = phase
                payload = env.json_helper(
                    php, directory, f"keystop-{phase}.php",
                    env.render(
                        HANDLER_PHP,
                        host=f"127.0.0.1:{port}",
                        api_port=str(api_port),
                        phase=phase,
                        channels=",".join(CHANNELS),
                        pages=str(PAGES),
                        mwapi_key=MWAPI_KEY,
                        or_key=OR_KEY,
                        model=MODEL,
                        dash_title=DASH_TITLE,
                    ),
                    marker="SGAP_KEYSTOP ",
                    timeout=300,
                )
                payloads[phase] = payload
                for item in payload["checks"]:
                    results.append({"check": item["name"], "ok": item["ok"], "measured": item["detail"], "phase": phase})
                    env.log(("PASS " if item["ok"] else "FAIL ") + item["name"] + " — " + item["detail"])
    finally:
        stand_in.shutdown()
        stand_in.server_close()
        thread.join(timeout=5)

    def add(name: str, ok: bool, measured: str, phase: str) -> None:
        results.append({"check": name, "ok": ok, "measured": measured, "phase": phase})
        env.log(("PASS " if ok else "FAIL ") + name + " — " + measured)

    by_mode = {m: [r for r in Stand_In.records if r["mode"] == m] for m in phases_order}
    add("HTTP p38_mwapi_401: præcis 1 kald til api.mwapi.dev med MWAPI-nøgle",
        len(by_mode["p38_mwapi_401"]) == 1
        and by_mode["p38_mwapi_401"][0]["orig_host"] == "api.mwapi.dev"
        and by_mode["p38_mwapi_401"][0]["token"] == MWAPI_KEY
        and int(by_mode["p38_mwapi_401"][0]["body"].get("max_tokens", 0)) == BUDGET,
        f"kald={len(by_mode['p38_mwapi_401'])}", "p38_mwapi_401")

    add("HTTP p38_openrouter_403: præcis 1 kald til openrouter.ai (ingen rotation gennem de 3 :free-modeller)",
        len(by_mode["p38_openrouter_403"]) == 1
        and by_mode["p38_openrouter_403"][0]["orig_host"] == "openrouter.ai"
        and by_mode["p38_openrouter_403"][0]["token"] == OR_KEY
        and by_mode["p38_openrouter_403"][0]["path"] == "/api/v1/chat/completions",
        f"kald={len(by_mode['p38_openrouter_403'])}", "p38_openrouter_403")

    add("HTTP p38_dashboard: præcis 1 kald til api.mwapi.dev for dashboardets side",
        len(by_mode["p38_dashboard"]) == 1 and by_mode["p38_dashboard"][0]["orig_host"] == "api.mwapi.dev",
        f"kald={len(by_mode['p38_dashboard'])}", "p38_dashboard")

    add("HTTP p38_recovered: 4 kald ved 200-svar",
        len(by_mode["p38_recovered"]) == 4,
        f"kald={len(by_mode['p38_recovered'])}", "p38_recovered")

    add("HTTP p42_new_posts_401: præcis 1 kald til api.mwapi.dev for 4 nye indlæg",
        len(by_mode["p42_new_posts_401"]) == 1 and by_mode["p42_new_posts_401"][0]["orig_host"] == "api.mwapi.dev",
        f"kald={len(by_mode['p42_new_posts_401'])}", "p42_new_posts_401")

    add("HTTP p42_non_key_500: 2 kald ved HTTP 500",
        len(by_mode["p42_non_key_500"]) == 2,
        f"kald={len(by_mode['p42_non_key_500'])}", "p42_non_key_500")

    add("HTTP p42_recovered_200: 4 kald ved 200-svar for alle 4 nye indlæg",
        len(by_mode["p42_recovered_200"]) == 4,
        f"kald={len(by_mode['p42_recovered_200'])}", "p42_recovered_200")

    passed = sum(1 for r in results if r["ok"])
    total = len(results)
    env.log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · PHP {env.php_version(php)}")
    if args.json:
        env.write_report(args.json, {
            "wordpress": wordpress,
            "plugin": plugin_version,
            "php": env.php_version(php),
            "api_port": api_port,
            "phases": payloads,
            "http_counts": {k: len(v) for k, v in by_mode.items()},
            "passed": passed,
            "total": total,
            "checks": results,
        })
    shutil.rmtree(build_dir, ignore_errors=True)
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
