#!/usr/bin/env python3
"""wp_credit_stop_e2e.py — P31: stop ved første kreditafvisning, målt gennem plugin'ets egne indgange.

P31 stod på 0,10 af 0,15 d. Det der manglede var ikke koden (7.102.3 byggede stopperen
28/11), men beviset: «Målt live 4 kald, 623 tokens til rådighed» var en iagttagelse fra en
rigtig kørsel, ikke en kørsel der kan gentages. Denne kørsel fremprovokerer afvisningen på
et rigtigt WordPress med et rigtigt indlæg, en rigtig option og plugin'ets egen cron-krog.

AI-kaldet kan ikke flyttes med en option: `SGAP_AI::base_url()` returnerer
`SGAP_MWAPI::OPENAI_URL`, en konstant. Derfor omdirigeres **kun værtsnavnet**
(`api.mwapi.dev`) gennem `pre_http_request` til en lokal HTTP-server; plugin'ets egen URL,
`Authorization`-header og JSON-krop går uændret videre, og 402-svaret går retur gennem
WordPress' HTTP-lag. Ingen ændring i produktionskoden.

Tre faser på samme site:

  1. **refusal** — fire publicerede sider venter; udbyderen svarer 402 med «You requested
     3600 tokens, but can only afford 623». Kørslen skal stoppe ved den **første** side:
     ét HTTP-kald, ingen kladder, ingen nedkøling på nogen af de fire, og en rapport der
     siger hvor mange sider der venter og hvad ejeren skal gøre.
  2. **recovered** — udbyderen svarer nu med gyldige opslag. Den næste kørsel skal tage
     alle fire sider, fordi afvisningen ikke satte nedkøling: intet indlæg er tabt.
  3. **dashboard** — «Generate now» (wp_ajax_sgap_gen_one) rammer den anden afvisningsform
     («requires more credits», uden tal) og skal svare dashboard.js stop + besked, uden at
     efterlade siden som kørt.

    python3 tools/wp_credit_stop_e2e.py
    python3 tools/wp_credit_stop_e2e.py --fresh --json /tmp/credit_stop.json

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
import wp_e2e_env as env  # noqa: E402  — samme engangssite som de seks andre e2e-kørsler

KEY = "e2e-mwapi-key"
MODEL = "e2e-mwapi-model"
PAGES = 4
CHANNELS = ["facebook", "instagram", "pinterest"]
BUDGET = 1500 + 700 * len(CHANNELS)  # SGAP_AI::token_budget(3) = 3600, som den målte kørsel 28/11
ANSWER_TEXT = "Kaffen bliver bedre af at blive kværnet sent — skrevet af modellen. #kaffe"
REFUSAL_MESSAGE = ("This request requires more credits, or fewer max_tokens. "
                   "You requested 3600 tokens, but can only afford 623.")
PLAIN_REFUSAL = "This request requires more credits."
DASH_TITLE = "Kredit-stop dashboard"

HANDLER_PHP = """<?php
// tools/wp_credit_stop_e2e.py — P31: kreditstop målt gennem cron-krogen og dashboardet.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';

add_filter('pre_wp_mail', '__return_false');
// Uden AI-editor: den ville kalde samme endepunkt én gang mere pr. side og sløre kald-antallet.
add_filter('sgap_editor_models', '__return_empty_array');
add_filter('http_allowed_safe_ports', static fn($ports) => array_merge((array) $ports, [(int) '{api_port}']));
// Kun værtsnavnet er omdirigeret: plugin'ets URL, headers og krop går uændret videre.
add_filter('pre_http_request', static function ($pre, $args, $url) {
    if ((string) wp_parse_url($url, PHP_URL_HOST) !== 'api.mwapi.dev') {
        return $pre;
    }
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $args['sslverify'] = false;
    return wp_remote_request('http://127.0.0.1:{api_port}' . $path, $args);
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

if ($phase === 'refusal') {
    foreach (get_posts(['post_type' => ['post', 'product'], 'post_status' => 'any', 'numberposts' => -1]) as $old) {
        wp_delete_post($old->ID, true);
    }
    $wpdb->query("DELETE FROM {$drafts}");
    $wpdb->query("DELETE FROM {$queue}");
    delete_option('sgap_last_generate');

    SGAP_Settings::set('autopilot_enabled', 'yes');
    SGAP_Settings::set('full_auto_enabled', 'no');
    SGAP_Settings::set('channels', '{channels}');
    SGAP_Settings::set('posts_per_day', {pages});
    SGAP_Settings::set('repost_cooldown_days', 30);
    SGAP_Settings::set('quality_gate', 'off');
    SGAP_Settings::set('publish_mode', 'rss');
    SGAP_Settings::set('mwapi_api_key', '{key}');
    SGAP_Settings::set('mwapi_model', '{model}');

    $ids = [];
    for ($i = 1; $i <= {pages}; $i++) {
        $ids[] = (int) wp_insert_post([
            'post_title' => 'Kreditstop side ' . $i,
            'post_content' => '<p>Side ' . $i . ' om at kværne kaffe sent på dagen, med nok tekst til at AI-ledet har noget at skrive om.</p>',
            'post_excerpt' => 'Kaffe kværnet sent — side ' . $i . '.',
            'post_status' => 'publish',
            'post_type' => 'post',
        ]);
    }
    update_option('sgap_e2e_pages', $ids, false);
}

$ids = array_map('intval', (array) get_option('sgap_e2e_pages', []));
$promoted = static function (array $pages) use ($meta): array {
    return array_map(static fn($id) => (int) get_post_meta($id, $meta, true), $pages);
};

if ($phase === 'refusal') {
    do_action(SGAP_Install::GENERATE_CRON);
    $report = get_option('sgap_last_generate', []);
    $draft_rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$drafts}");
    $queue_rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$queue}");
    $stamps = $promoted($ids);
    $errors = array_map('strval', (array) ($report['errors'] ?? []));
    $error = (string) ($errors[0] ?? '');
    $joined = implode("\n", $errors);
    $out['report'] = $report;
    $out['errors'] = $errors;
    $out['pages'] = $ids;

    e2e('fire publicerede sider står klar uden nedkøling',
        count($ids) === {pages} && !array_filter($stamps), count($ids) . ' sider · nedkøling ' . wp_json_encode($stamps));
    e2e('kørslen stoppede ved den første afvisning: 1 side forsøgt, 0 kladder',
        (int) ($report['sources'] ?? -1) === 1 && (int) ($report['drafts'] ?? -1) === 0,
        'sources ' . (int) ($report['sources'] ?? -1) . ' · drafts ' . (int) ($report['drafts'] ?? -1));
    e2e('rapporten siger hvor mange sider der venter — ikke et gæt',
        (int) ($report['credit_stop'] ?? 0) === {pages} - 1, 'credit_stop ' . wp_json_encode($report['credit_stop'] ?? null));
    e2e('linjen er den ejeren kan handle på',
        count($errors) === 2 && str_contains($joined, 'too little credit')
        && str_contains($joined, '{left}' . ' more page(s) wait')
        && str_contains($joined, 'Settings → AI') && str_contains($joined, 'next run'),
        $joined);
    e2e('udbyderens egne ord står i fejllinjen, ikke en gættet tekst',
        str_contains($error, 'MWAPI:') && str_contains($error, 'can only afford 623'),
        substr($error, 0, 200));
    e2e('intet blev skrevet: 0 kladder, 0 kø-rækker, ingen af de fire sider har nedkøling',
        $draft_rows === 0 && $queue_rows === 0 && !array_filter($stamps),
        'kladder ' . $draft_rows . ' · kø ' . $queue_rows . ' · nedkøling ' . wp_json_encode($stamps));
}

if ($phase === 'recovered') {
    do_action(SGAP_Install::GENERATE_CRON);
    $report = get_option('sgap_last_generate', []);
    $stamps = $promoted($ids);
    $rows = $wpdb->get_results("SELECT channel, COUNT(*) AS n, MIN(ai_model) AS model, MIN(body) AS body, MIN(status) AS status FROM {$drafts} GROUP BY channel ORDER BY channel");
    $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$drafts}");
    $out['report'] = $report;
    $out['draft_rows'] = $rows;
    $out['pages'] = $ids;

    e2e('den næste kørsel tog alle fire ventende sider — intet indlæg gik tabt',
        (int) ($report['sources'] ?? -1) === {pages}, 'sources ' . (int) ($report['sources'] ?? -1));
    e2e('den skrev 12 kladder og rapporterede ingen stop',
        (int) ($report['drafts'] ?? -1) === 12 && $total === 12 && !isset($report['credit_stop'])
        && ($report['errors'] ?? []) === [],
        'drafts ' . (int) ($report['drafts'] ?? -1) . ' · rækker ' . $total . ' · credit_stop ' . wp_json_encode($report['credit_stop'] ?? null)
        . ' · fejl ' . wp_json_encode($report['errors'] ?? []));
    e2e('alle fire sider fik deres nedkøling sat — først efter et rigtigt svar',
        count($stamps) === {pages} && !in_array(0, $stamps, true),
        wp_json_encode($stamps));
    e2e('kladde-rækkerne bærer kanal, model og teksten fra modellens svar',
        count($rows) === 3 && array_map(static fn($r) => $r->channel, $rows) === ['facebook', 'instagram', 'pinterest']
        && array_map(static fn($r) => (int) $r->n, $rows) === [4, 4, 4]
        && array_unique(array_map(static fn($r) => (string) $r->model, $rows)) === ['{model}']
        && array_unique(array_map(static fn($r) => (string) $r->status, $rows)) === ['pending'],
        wp_json_encode($rows));
}

if ($phase === 'dashboard') {
    $dash = (int) wp_insert_post([
        'post_title' => '{dash_title}',
        'post_content' => '<p>En side der kun skal bruges af dashboardets Generate now.</p>',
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
    $out['answer'] = $answer;
    $out['raw'] = substr($raw, 0, 300);
    $out['dash_post'] = $dash;

    e2e('dashboardets Generate now svarer stop med beskeden dashboard.js skal vise',
        is_array($answer) && ($answer['success'] ?? false) === true
        && ($answer['data']['stop'] ?? false) === true
        && str_contains((string) ($answer['data']['stop_text'] ?? ''), '{n}')
        && str_contains((string) ($answer['data']['stop_text'] ?? ''), 'too little credit'),
        wp_json_encode($answer));
    e2e('dashboard-kaldet efterlod siden uden nedkøling og uden kladde',
        (int) get_post_meta($dash, $meta, true) === 0 && $after === $before,
        'nedkøling ' . (int) get_post_meta($dash, $meta, true) . ' · kladder ' . $before . ' → ' . $after);
}

echo 'SGAP_CREDIT ' . wp_json_encode($out) . "\\n";
"""


class Stand_In(BaseHTTPRequestHandler):
    """api.mwapi.dev som modpart: svarer 402 eller 200 efter fasen Python sætter."""

    mode = "refusal"
    records: list[dict] = []

    def log_message(self, format: str, *args) -> None:  # noqa: A002 - stille server
        pass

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
        try:
            body = json.loads(raw) if raw else {}
        except json.JSONDecodeError:
            body = {"_raw": raw}
        header = self.headers.get("Authorization", "")
        Stand_In.records.append({
            "mode": Stand_In.mode,
            "token": header[len("Bearer "):] if header.startswith("Bearer ") else "",
            "path": self.path,
            "body": body,
        })
        if Stand_In.mode == "dashboard":
            self._answer(402, {"error": {"message": PLAIN_REFUSAL}})
            return
        if Stand_In.mode == "refusal":
            self._answer(402, {"error": {"message": REFUSAL_MESSAGE}})
            return
        posts = [{"channel": channel, "title": "Kaffe kværnet sent", "text": ANSWER_TEXT,
                  "hashtags": ["#kaffe"], "alt_text": "Kaffe i en mørk kop"} for channel in CHANNELS]
        self._answer(200, {
            "id": "chatcmpl-e2e",
            "object": "chat.completion",
            "model": body.get("model", ""),
            "choices": [{
                "index": 0,
                "message": {"role": "assistant", "content": json.dumps({"posts": posts}, ensure_ascii=False)},
                "finish_reason": "stop",
            }],
            "usage": {"prompt_tokens": 400, "completion_tokens": 120, "total_tokens": 520},
        })


def titles(records: list[dict]) -> list[str]:
    found = []
    for record in records:
        prompt = ""
        for message in (record["body"].get("messages") or []):
            if message.get("role") == "user":
                prompt = str(message.get("content", ""))
        match = re.search(r"Title: (.+)", prompt)
        found.append(match.group(1).strip() if match else "")
    return found


def main() -> int:
    parser = argparse.ArgumentParser(description="Kreditstop målt gennem plugin'ets cron-krog og dashboard.")
    parser.add_argument("--dir", default="/tmp/sgap-credit-stop-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær (ellers PHP_BIN, php, .tools/php)")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON til denne fil")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    port = args.port or env.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-credit-pkg-"))

    env.log(f"== Miljø: {directory}")
    zip_path, version, source = env.plugin_package(None, build_dir)
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)
    env.log(f"   WordPress {wordpress} · plugin {plugin_version} fra {source} · http://127.0.0.1:{port}")

    stand_in = ThreadingHTTPServer(("127.0.0.1", 0), Stand_In)
    api_port = int(stand_in.server_address[1])
    thread = threading.Thread(target=stand_in.serve_forever, daemon=True)
    thread.start()
    env.log(f"   api.mwapi.dev-stand-in: http://127.0.0.1:{api_port} (kun værtsnavnet er omdirigeret)")

    results: list[dict] = []
    payloads: dict[str, dict] = {}
    try:
        with env.server(php, directory, port):
            for phase in ("refusal", "recovered", "dashboard"):
                Stand_In.mode = phase
                payload = env.json_helper(
                    php, directory, f"credit-{phase}.php",
                    env.render(HANDLER_PHP, host=f"127.0.0.1:{port}", api_port=str(api_port), phase=phase,
                               channels=",".join(CHANNELS), pages=str(PAGES), key=KEY, model=MODEL,
                               left=str(PAGES - 1), dash_title=DASH_TITLE),
                    marker="SGAP_CREDIT ", timeout=300)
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

    refused = [r for r in Stand_In.records if r["mode"] == "refusal"]
    recovered = [r for r in Stand_In.records if r["mode"] == "recovered"]
    dashboard = [r for r in Stand_In.records if r["mode"] == "dashboard"]

    def shape(record: dict | None) -> tuple[bool, str]:
        if record is None:
            return False, "intet kald"
        body = record["body"]
        return (
            record["path"] == "/v1/chat/completions"
            and record["token"] == KEY
            and body.get("model") == MODEL
            and int(body.get("max_tokens", 0)) == BUDGET
            and (body.get("response_format") or {}).get("type") == "json_object"
            and len(body.get("messages") or []) == 2,
            f"{record['path']} · model {body.get('model')} · max_tokens {body.get('max_tokens')} · "
            f"Authorization {'Bearer ' + KEY if record['token'] == KEY else '—'}",
        )

    first_ok, first_measured = shape(refused[0] if refused else None)
    add("afvisningen kostede præcis ét kald — ikke fire", len(refused) == 1,
        f"{len(refused)} kald til api.mwapi.dev", "refusal")
    add("kaldet er plugin'ets eget: /v1/chat/completions med nøgle, model, 3600 tokens og JSON-mode",
        first_ok, first_measured, "refusal")
    add("prompten er den rigtige side, ikke en tom streng",
        bool(refused) and titles(refused)[0].startswith("Kreditstop side "),
        f"Title: {titles(refused)[0] if refused else '—'}", "refusal")

    got = titles(recovered)
    add("den næste kørsel kaldte udbyderen fire gange — én pr. ventende side", len(recovered) == 4,
        f"{len(recovered)} kald · sider {', '.join(got) if got else '—'}", "recovered")
    add("hvert af de fire kald spurgte om sin egen side med samme 3600-token-budget",
        len(set(got)) == 4 and all(str(t).startswith("Kreditstop side ") for t in got)
        and all(int((r["body"].get("max_tokens") or 0)) == BUDGET for r in recovered),
        f"{len(set(got))} forskellige sider · max_tokens {sorted({r['body'].get('max_tokens') for r in recovered})}",
        "recovered")

    add("dashboard-kaldet gik gennem samme AI-sti og spurgte om dashboardets side",
        len(dashboard) == 1 and titles(dashboard)[0] == DASH_TITLE,
        f"{len(dashboard)} kald · Title: {titles(dashboard)[0] if dashboard else '—'}", "dashboard")

    passed = sum(1 for item in results if item["ok"])
    total = len(results)
    env.log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · PHP {env.php_version(php)} · stand-in 127.0.0.1:{api_port}")
    if args.json:
        env.write_report(args.json, {
            "wordpress": wordpress,
            "plugin": plugin_version,
            "php": env.php_version(php),
            "api_port": api_port,
            "phases": {name: {"report": data.get("report"), "draft_rows": data.get("draft_rows"),
                              "answer": data.get("answer"), "pages": data.get("pages")}
                       for name, data in payloads.items()},
            "api": Stand_In.records,
            "passed": passed,
            "total": total,
            "checks": results,
        })
    shutil.rmtree(build_dir, ignore_errors=True)
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
