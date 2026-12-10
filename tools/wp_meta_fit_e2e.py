#!/usr/bin/env python3
"""wp_meta_fit_e2e.py — P39 (60/155 SEO-meta) målt på et rigtigt WordPress + Rank Math SEO.

P39 (7.113.0) stod på 0,075 af 0,10 d med de sidste 0,025 d som «Live-verifikation:
installeret og én optimize-site-seo-kørsel, meta-audit bagefter». Dette script bygger
engangssitet via `tools/wp_e2e_env.py`, henter og aktiverer den rigtige Rank Math SEO fra
wordpress.org (`rank_math_registration_skip = true`), og måler alle fire indgange:

  1. write_article     — `SGAP_Studio::write()` med for lang dansk titel (>60 tegn, tankestreg før
                         grænsen) og for lang beskrivelse (>155 tegn, sætningsgrænse i 70..155).
  2. optimize_seo      — `SGAP_Studio::optimize()` på et publiceret indlæg med for lang titel og én
                         lang sætning >155 tegn (ordgrænse-afkortning) + live `<head>` HTML.
  3. optimize_site_seo — `SGAP_Site_SEO::scan()` + `SGAP_Site_SEO::fix()` på publiceret indlæg:
                         `postmeta`, `sgap_seo_site`-cachen, live `<head>` HTML og `SGAP_Meta_Audit`.
  4. already_fits      — `SGAP_Studio::optimize()` på et indlæg hvor titel og beskrivelse allerede
                         er inden for 60 / 70..155: gemmes og vises uændret i Rank Math `<head>`.

Kun værtsnavnet `api.mwapi.dev` omdirigeres via `pre_http_request` til den lokale HTTP-stand-in.

    python3 tools/wp_meta_fit_e2e.py
    python3 tools/wp_meta_fit_e2e.py --fresh --json /tmp/wp_meta_fit.json

Exit: 0 = alle checks PASS, 1 = en check fejlede, 2 = miljøet kunne ikke bygges.
"""

from __future__ import annotations

import argparse
import html as html_lib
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

RANKMATH_ZIP = "https://downloads.wordpress.org/plugin/seo-by-rank-math.zip"
MWAPI_KEY = "e2e-mwapi-metafit"
MODEL = "e2e-mwapi-model"

PAYLOADS = {
    "write_article": {
        "title": "Håndbrygget kaffe: den komplette guide",
        "slug": "haandbrygget-kaffe-guide",
        "excerpt": "Lær at brygge ren filterkaffe hjemme på fem minutter.",
        "content_html": (
            "<p>Håndbrygget kaffe starter med friske bønner, den rette vandtemperatur og en ren "
            "pour-over filtertragt i køkkenet. Mål altid kaffe og vand på en vægt.</p>"
        ),
        "focus_keyword": "håndbrygget kaffe",
        "meta_title": "Friske bønner og kværn til håndbrygget kaffe – den store danske bryggeguide",
        "meta_description": (
            "Håndbrygget kaffe giver en renere smag end hurtig maskinkaffe, når du måler bønner og vand nøjagtigt. "
            "Lær den præcise vandtemperatur, bryggetid og malingsgrad der får alle noter frem i koppen hver morgen."
        ),
        "tags": ["kaffe", "brygning"],
        "faq": [
            {
                "question": "Hvilken temperatur skal vandet have?",
                "answer": "Brug vand mellem 92 og 96 grader til lysristet filterkaffe.",
            }
        ],
    },
    "optimize_seo": {
        "focus_keyword": "bryg kaffe hjemme",
        "meta_title": "Bryg kaffe med præcision hjemme i eget køkken – guide til vægt, vand og malingsgrad",
        "meta_description": (
            "Opdag hvordan friskkværnede bønner, den rette vandtemperatur og en enkel køkkenvægt "
            "forvandler din daglige kop filterkaffe til en balanceret smagsoplevelse derhjemme hver eneste dag"
        ),
        "suggestions": ["Tilføj præcise gramtal for bryggeforholdet"],
    },
    "optimize_site_seo": {
        "focus_keyword": "kaffevægt",
        "meta_title": "Kaffevægt og vandtemperatur til håndbryg – sådan undgår du bitter kaffe i koppen",
        "meta_description": (
            "En præcis kaffevægt sikrer ensartet styrke hver gang du brygger filterkaffe derhjemme. "
            "Hold vandet mellem 92 og 96 grader for at undgå bitterhed, og noter dine resultater i en simpel bryggelog."
        ),
    },
    "already_fits": {
        "focus_keyword": "ren filterkaffe",
        "meta_title": "Ren filterkaffe – hurtig guide",
        "meta_description": (
            "Lær hvordan ren filterkaffe smager bedst med friskkværnede bønner, rent vand og "
            "præcist bryggeforhold i din daglige rutine."
        ),
        "suggestions": ["Tilføj bryggetid"],
    },
}

SETUP_PHP = """<?php
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';

if (!function_exists('activate_plugin')) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
$rm = activate_plugin('seo-by-rank-math/rank-math.php');
if (is_wp_error($rm)) {
    echo 'SGAP_METAFIT ' . wp_json_encode(['ok' => false, 'error' => $rm->get_error_message()]) . "\\n";
    exit(0);
}
update_option('rank_math_registration_skip', true);
update_option('permalink_structure', '/%postname%/');
flush_rewrite_rules();

foreach (get_posts(['post_type' => ['post', 'page', 'product'], 'post_status' => 'any', 'numberposts' => -1]) as $old) {
    wp_delete_post($old->ID, true);
}
delete_option(SGAP_Site_SEO::STORE);

SGAP_Settings::set('ai_text_provider', 'mwapi');
SGAP_Settings::set('mwapi_api_key', '{mwapi_key}');
SGAP_Settings::set('mwapi_model', '{model}');
SGAP_Settings::set('auto_seo', 'yes');

echo 'SGAP_METAFIT ' . wp_json_encode([
    'ok' => true,
    'wordpress' => get_bloginfo('version'),
    'plugin' => defined('SGAP_VERSION') ? SGAP_VERSION : null,
    'rank_math' => defined('RANK_MATH_VERSION') ? RANK_MATH_VERSION : null,
    'audit_plugin' => SGAP_Meta_Audit::audit(['scan' => 1, 'limit' => 1])['seo_plugin'] ?? null,
]) . "\\n";
"""

PHASE_PHP = """<?php
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';

add_filter('pre_wp_mail', '__return_false');
add_filter('sgap_editor_models', '__return_empty_array');
add_filter('http_allowed_safe_ports', static fn($ports) => array_merge((array) $ports, [(int) '{site_port}', (int) '{api_port}']));
add_filter('http_request_host_is_external', '__return_true');
add_filter('pre_http_request', static function ($pre, $args, $url) {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if ($host !== 'api.mwapi.dev') {
        return $pre;
    }
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $query = (string) wp_parse_url($url, PHP_URL_QUERY);
    $target = 'http://127.0.0.1:{api_port}' . $path . ($query !== '' ? '?' . $query : '');
    $args['sslverify'] = false;
    $args['headers'] = array_merge((array) ($args['headers'] ?? []), ['X-SGAP-Orig-Host' => $host]);
    return wp_remote_request($target, $args);
}, 10, 3);

$phase = '{phase}';
$out = ['phase' => $phase, 'checks' => []];

function e2e(string $name, bool $ok, string $detail = ''): void {
    global $out;
    $out['checks'][] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
}

if ($phase === 'write_article') {
    $res = SGAP_Studio::write([
        'topic' => 'Håndbrygget kaffe derhjemme',
        'keyword' => 'håndbrygget kaffe',
        'type' => 'guide',
        'length' => 'short',
        'language' => 'Danish',
        'notes' => '',
    ]);
    $out['result'] = $res;
    if (is_wp_error($res)) {
        e2e('write_article: SGAP_Studio::write lykkedes', false, $res->get_error_message());
    } else {
        $id = (int) ($res['post_id'] ?? 0);
        $rm_title = (string) get_post_meta($id, 'rank_math_title', true);
        $rm_desc = (string) get_post_meta($id, 'rank_math_description', true);
        $rm_kw = (string) get_post_meta($id, 'rank_math_focus_keyword', true);
        $out['post_id'] = $id;
        $out['meta'] = ['title' => $rm_title, 'description' => $rm_desc, 'focus_keyword' => $rm_kw];

        $saved_for = $res['seo_meta_saved_for'] ?? null;
        $has_rm = is_array($saved_for) ? in_array('Rank Math', $saved_for, true) : $saved_for === 'Rank Math';
        e2e('write_article: oprettede kladde med Rank Math SEO-meta',
            $id > 0 && ($res['status'] ?? '') === 'draft' && $has_rm,
            'id=' . $id . ' status=' . ($res['status'] ?? '') . ' seo=' . wp_json_encode($saved_for));

        $tlen = mb_strlen($rm_title, 'UTF-8');
        $raw_title = 'Friske bønner og kværn til håndbrygget kaffe – den store danske bryggeguide';
        e2e('write_article: rank_math_title afkortet ved ordgrænse til <= 60 tegn',
            $tlen > 0 && $tlen <= 60 && $tlen < mb_strlen($raw_title, 'UTF-8')
            && $rm_title === ($res['meta_title'] ?? '')
            && str_starts_with($raw_title, $rm_title)
            && !preg_match('/[\\s\\-–|:,]$/u', $rm_title),
            'len=' . $tlen . ' titel=' . wp_json_encode($rm_title));

        $dlen = mb_strlen($rm_desc, 'UTF-8');
        e2e('write_article: rank_math_description afkortet ved sætningsgrænse inden for 70..155 tegn',
            $dlen >= 70 && $dlen <= 155 && str_ends_with($rm_desc, '.') && $rm_desc === ($res['meta_description'] ?? ''),
            'len=' . $dlen . ' desc=' . wp_json_encode($rm_desc));
    }
}

if ($phase === 'optimize_seo') {
    $id = (int) wp_insert_post([
        'post_title' => 'Bryg kaffe med præcision hjemme',
        'post_content' => '<p>En guide til brygning af kaffe med vægt, termometer og friskkværnede bønner derhjemme.</p>',
        'post_excerpt' => 'Bryg kaffe hjemme.',
        'post_status' => 'publish',
        'post_type' => 'post',
    ]);
    $res = SGAP_Studio::optimize($id, true);
    $out['result'] = $res;
    if (is_wp_error($res)) {
        e2e('optimize_seo: SGAP_Studio::optimize lykkedes', false, $res->get_error_message());
    } else {
        $rm_title = (string) get_post_meta($id, 'rank_math_title', true);
        $rm_desc = (string) get_post_meta($id, 'rank_math_description', true);
        $url = (string) get_permalink($id);
        $out['post_id'] = $id;
        $out['permalink'] = $url;
        $out['meta'] = ['title' => $rm_title, 'description' => $rm_desc];

        $tlen = mb_strlen($rm_title, 'UTF-8');
        $dlen = mb_strlen($rm_desc, 'UTF-8');
        $raw_title = 'Bryg kaffe med præcision hjemme i eget køkken – guide til vægt, vand og malingsgrad';
        $raw_desc = 'Opdag hvordan friskkværnede bønner, den rette vandtemperatur og en enkel køkkenvægt forvandler din daglige kop filterkaffe til en balanceret smagsoplevelse derhjemme hver eneste dag';
        e2e('optimize_seo: rank_math_title afkortet til <= 60 tegn',
            $tlen > 0 && $tlen <= 60 && $tlen < mb_strlen($raw_title, 'UTF-8')
            && $rm_title === ($res['meta_title'] ?? '')
            && str_starts_with($raw_title, $rm_title)
            && !preg_match('/[\\s\\-–|:,]$/u', $rm_title),
            'len=' . $tlen . ' titel=' . wp_json_encode($rm_title));
        e2e('optimize_seo: lang enkelt-sætning afkortet ved ordgrænse til 70..155 tegn',
            $dlen >= 70 && $dlen <= 155 && $dlen < mb_strlen($raw_desc, 'UTF-8')
            && $rm_desc === ($res['meta_description'] ?? '')
            && str_starts_with($raw_desc, $rm_desc)
            && str_ends_with($rm_desc, 'smagsoplevelse'),
            'len=' . $dlen . ' desc=' . wp_json_encode($rm_desc));
    }
}

if ($phase === 'optimize_site_seo') {
    $id = (int) wp_insert_post([
        'post_title' => 'Kaffevægt og vandtemperatur',
        'post_content' => '<p>Brug altid en digital kaffevægt og vand mellem 92 og 96 grader når du brygger håndbrygget filterkaffe.</p>',
        'post_excerpt' => 'Kaffevægt guide.',
        'post_status' => 'publish',
        'post_type' => 'post',
    ]);
    update_post_meta($id, 'rank_math_description', str_repeat('Lang forældet beskrivelse om kaffevægt og vandtemperatur. ', 4));

    $scan_before = SGAP_Site_SEO::scan(['limit' => 50]);
    $found = false;
    foreach ((array) ($scan_before['items'] ?? []) as $item) {
        if ((int) ($item['id'] ?? 0) === $id) {
            $found = true;
            break;
        }
    }
    e2e('optimize_site_seo: scan() fandt publiceret indlæg med for lang beskrivelse',
        $found, 'scan_items=' . count((array) ($scan_before['items'] ?? [])) . ' post_id=' . $id);

    $fix = SGAP_Site_SEO::fix(['post_ids' => [$id], 'limit' => 5, 'apply' => true]);
    $out['fix'] = $fix;
    if (is_wp_error($fix)) {
        e2e('optimize_site_seo: SGAP_Site_SEO::fix lykkedes', false, $fix->get_error_message());
    } else {
        $rm_title = (string) get_post_meta($id, 'rank_math_title', true);
        $rm_desc = (string) get_post_meta($id, 'rank_math_description', true);
        $rm_kw = (string) get_post_meta($id, 'rank_math_focus_keyword', true);
        $url = (string) get_permalink($id);
        $out['post_id'] = $id;
        $out['permalink'] = $url;
        $out['meta'] = ['title' => $rm_title, 'description' => $rm_desc, 'focus_keyword' => $rm_kw];

        $stored = get_option(SGAP_Site_SEO::STORE, []);
        $cached = null;
        foreach ((array) ($stored['items'] ?? []) as $item) {
            if ((int) ($item['id'] ?? 0) === $id) {
                $cached = $item;
                break;
            }
        }
        $out['cached_item'] = $cached;

        $tlen = mb_strlen($rm_title, 'UTF-8');
        $dlen = mb_strlen($rm_desc, 'UTF-8');
        e2e('optimize_site_seo: fix() gemte tilpasset rank_math_title (<= 60) og description (70..155)',
            (int) ($fix['fixed'] ?? 0) === 1
            && ($fix['applied'] ?? false) === true
            && $tlen > 0 && $tlen <= 60
            && $dlen >= 70 && $dlen <= 155
            && str_ends_with($rm_desc, '.'),
            'fixed=' . (int) ($fix['fixed'] ?? 0) . ' tlen=' . $tlen . ' dlen=' . $dlen);

        e2e('optimize_site_seo: sgap_seo_site-cachen opdateret med de afkortede værdier',
            is_array($cached)
            && ($cached['meta_title'] ?? '') === $rm_title
            && ($cached['description'] ?? '') === $rm_desc
            && ($cached['keyword'] ?? '') === 'kaffevægt',
            'cached_title=' . wp_json_encode($cached['meta_title'] ?? null) . ' cached_desc_len=' . mb_strlen((string) ($cached['description'] ?? ''), 'UTF-8'));

        $audit = SGAP_Meta_Audit::audit(['scan' => 100, 'limit' => 20]);
        $out['audit'] = $audit;
        $counts = (array) ($audit['counts'] ?? []);
        e2e('optimize_site_seo: SGAP_Meta_Audit melder 0 for lange/korte beskrivelser og 0 for lange titler',
            (int) ($counts['checked'] ?? 0) >= 2
            && (int) ($counts['description_too_long'] ?? -1) === 0
            && (int) ($counts['description_too_short'] ?? -1) === 0
            && (int) ($counts['missing_description'] ?? -1) === 0
            && (int) ($counts['title_too_long'] ?? -1) === 0
            && (int) ($counts['clean'] ?? -1) === (int) ($counts['checked'] ?? -2),
            wp_json_encode($counts));
    }
}

if ($phase === 'already_fits') {
    $id = (int) wp_insert_post([
        'post_title' => 'Ren filterkaffe',
        'post_content' => '<p>En kort og klar vejledning om ren filterkaffe med friskkværnede bønner og rent vand.</p>',
        'post_excerpt' => 'Ren filterkaffe.',
        'post_status' => 'publish',
        'post_type' => 'post',
    ]);
    $res = SGAP_Studio::optimize($id, true);
    $out['result'] = $res;
    if (is_wp_error($res)) {
        e2e('already_fits: SGAP_Studio::optimize lykkedes', false, $res->get_error_message());
    } else {
        $rm_title = (string) get_post_meta($id, 'rank_math_title', true);
        $rm_desc = (string) get_post_meta($id, 'rank_math_description', true);
        $url = (string) get_permalink($id);
        $out['post_id'] = $id;
        $out['permalink'] = $url;
        $out['meta'] = ['title' => $rm_title, 'description' => $rm_desc];

        $expected_title = 'Ren filterkaffe – hurtig guide';
        $expected_desc = 'Lær hvordan ren filterkaffe smager bedst med friskkværnede bønner, rent vand og præcist bryggeforhold i din daglige rutine.';
        e2e('already_fits: titel og beskrivelse inden for 60/155 gemmes uændret',
            $rm_title === $expected_title && $rm_desc === $expected_desc,
            'tlen=' . mb_strlen($rm_title, 'UTF-8') . ' dlen=' . mb_strlen($rm_desc, 'UTF-8'));

        $audit = SGAP_Meta_Audit::audit(['scan' => 100, 'limit' => 20]);
        $out['audit'] = $audit;
        $counts = (array) ($audit['counts'] ?? []);
        e2e('already_fits: fuld SGAP_Meta_Audit melder 3 af 3 publicerede indlæg clean',
            (int) ($counts['checked'] ?? 0) === 3 && (int) ($counts['clean'] ?? 0) === 3,
            wp_json_encode($counts));
    }
}

echo 'SGAP_METAFIT ' . wp_json_encode($out) . "\\n";
"""


class Stand_In(BaseHTTPRequestHandler):
    """Lokal MWAPI-stand-in for SGAP_Studio og SGAP_Site_SEO."""

    mode = "write_article"
    records: list[dict] = []

    def log_message(self, format: str, *args) -> None:  # noqa: A002
        pass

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
        })
        answer = json.dumps(PAYLOADS[Stand_In.mode], ensure_ascii=False)
        resp = {
            "id": f"chatcmpl-{Stand_In.mode}",
            "object": "chat.completion",
            "model": body.get("model", MODEL),
            "choices": [{
                "index": 0,
                "message": {"role": "assistant", "content": answer},
                "finish_reason": "stop",
            }],
            "usage": {"prompt_tokens": 350, "completion_tokens": 180, "total_tokens": 530},
        }
        encoded = json.dumps(resp).encode()
        self.send_response(200)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(encoded)))
        self.end_headers()
        self.wfile.write(encoded)


def extract_head_meta(body: str) -> tuple[str, str]:
    title_match = re.search(r"<title[^>]*>(.*?)</title>", body, re.IGNORECASE | re.DOTALL)
    title_text = html_lib.unescape(" ".join(title_match.group(1).split())) if title_match else ""
    desc_text = ""
    for tag in re.finditer(r"<meta\b[^>]*>", body, re.IGNORECASE):
        raw_tag = tag.group(0)
        if re.search(r"""\bname\s*=\s*["']description["']""", raw_tag, re.IGNORECASE):
            content_match = re.search(r"""\bcontent\s*=\s*(?:"([^"]*)"|'([^']*)')""", raw_tag, re.IGNORECASE)
            if content_match:
                raw_desc = content_match.group(1) if content_match.group(1) is not None else content_match.group(2)
                desc_text = html_lib.unescape(" ".join(raw_desc.split()))
                break
    return title_text, desc_text


def main() -> int:
    parser = argparse.ArgumentParser(description="P39 målt på WordPress + Rank Math SEO.")
    parser.add_argument("--dir", default="/tmp/sgap-meta-fit-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S")
    parser.add_argument("--php", default=None, help="php-binær")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    port = args.port or env.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-metafit-pkg-"))

    env.log(f"== Miljø: {directory}")
    zip_path, version, source = env.plugin_package(None, build_dir)
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)

    rm_dir = directory / "wp-content" / "plugins" / "seo-by-rank-math"
    if not rm_dir.is_dir():
        rm_zip = directory / "rank-math.zip"
        env.download(RANKMATH_ZIP, rm_zip)
        env.extract_zip(rm_zip, rm_dir)
        rm_zip.unlink()

    setup = env.json_helper(
        php, directory, "metafit-setup.php",
        env.render(SETUP_PHP, host=f"127.0.0.1:{port}", mwapi_key=MWAPI_KEY, model=MODEL),
        marker="SGAP_METAFIT ", timeout=180,
    )
    if not setup.get("ok"):
        env.die(f"setup fejlede: {setup}")
    env.log(
        f"   WordPress {wordpress} · plugin {plugin_version} fra {source} · "
        f"Rank Math {setup.get('rank_math')} · http://127.0.0.1:{port}"
    )

    stand_in = ThreadingHTTPServer(("127.0.0.1", 0), Stand_In)
    api_port = int(stand_in.server_address[1])
    thread = threading.Thread(target=stand_in.serve_forever, daemon=True)
    thread.start()
    env.log(f"   AI stand-in: http://127.0.0.1:{api_port} (kun api.mwapi.dev omdirigeres)")

    phases_order = ("write_article", "optimize_seo", "optimize_site_seo", "already_fits")
    results: list[dict] = []
    payloads: dict[str, dict] = {}
    head_snapshots: dict[str, dict] = {}

    def add(name: str, ok: bool, measured: str, phase: str) -> None:
        results.append({"check": name, "ok": ok, "measured": measured, "phase": phase})
        env.log(("PASS " if ok else "FAIL ") + name + " — " + measured)

    try:
        with env.server(php, directory, port):
            for phase in phases_order:
                Stand_In.mode = phase
                payload = env.json_helper(
                    php, directory, f"metafit-{phase}.php",
                    env.render(
                        PHASE_PHP,
                        host=f"127.0.0.1:{port}",
                        site_port=str(port),
                        api_port=str(api_port),
                        phase=phase,
                    ),
                    marker="SGAP_METAFIT ",
                    timeout=180,
                )
                payloads[phase] = payload
                for item in payload["checks"]:
                    add(item["name"], bool(item["ok"]), str(item["detail"]), phase)

                url = payload.get("permalink")
                meta = payload.get("meta") or {}
                if url:
                    status, body = env.http("GET", url)
                    head_title, head_desc = extract_head_meta(body)
                    head_snapshots[phase] = {
                        "status": status,
                        "url": url,
                        "head_title": head_title,
                        "head_description": head_desc,
                    }
                    expected_title = meta.get("title", "")
                    expected_desc = meta.get("description", "")
                    add(
                        f"{phase} HTML: Rank Math viser tilpasset <title> og <meta description> på HTTP {status}",
                        status == 200
                        and expected_title in head_title
                        and head_desc == expected_desc
                        and 70 <= len(head_desc) <= 155,
                        f"title={head_title!r} desc_len={len(head_desc)}",
                        phase,
                    )
    finally:
        stand_in.shutdown()
        stand_in.server_close()
        thread.join(timeout=5)

    by_mode = {m: [r for r in Stand_In.records if r["mode"] == m] for m in phases_order}
    for phase in phases_order:
        add(
            f"HTTP {phase}: præcis 1 kald til api.mwapi.dev med MWAPI-nøgle",
            len(by_mode[phase]) == 1
            and by_mode[phase][0]["orig_host"] == "api.mwapi.dev"
            and by_mode[phase][0]["token"] == MWAPI_KEY,
            f"kald={len(by_mode[phase])}",
            phase,
        )

    passed = sum(1 for r in results if r["ok"])
    total = len(results)
    env.log(
        f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} "
        f"· Rank Math {setup.get('rank_math')} · PHP {env.php_version(php)}"
    )
    if args.json:
        env.write_report(args.json, {
            "wordpress": wordpress,
            "plugin": plugin_version,
            "rank_math": setup.get("rank_math"),
            "php": env.php_version(php),
            "api_port": api_port,
            "phases": payloads,
            "head": head_snapshots,
            "http_counts": {k: len(v) for k, v in by_mode.items()},
            "passed": passed,
            "total": total,
            "checks": results,
        })
    shutil.rmtree(build_dir, ignore_errors=True)
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
