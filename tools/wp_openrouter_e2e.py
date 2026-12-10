#!/usr/bin/env python3
"""wp_openrouter_e2e.py — P45 (/key nøgletest) og P40-regression (OpenRouter gratis-rotation) på WordPress 7.2.

Bygger et engangs-WordPress 7.2 + SQLite med `tools/wp_e2e_env.py` og den byggede release-zip
af `Steamgears Autopilot` (7.118.1). Kun værtsnavnene `openrouter.ai` og `api.mwapi.dev`
omdirigeres via `pre_http_request` til lokal `ThreadingHTTPServer`:

  1. p45_keycheck         — `SGAP_OpenRouter::check()` + `SGAP_KeyCheck::run()` (`200`, `401`, `403`,
                            timeout, `SGAP_KeyCheck::WATCH`, `mwapi`-valg -> `/v1/models`) samt
                            HTML-kontrol af *Settings → Keys* (`#sgap-test-keys-out`, inline
                            `sgap-key-test` `Last test ✓ / ✗`-pill på OpenRouter-kortet og ingen
                            falsk `Last test ✗` på tomme kort med `ok === null`).
  2. p40_catalog          — `/api/v1/models` filtrerer ikke-`:free`/betalte fra, sorterer alfabetisk
                            med `openrouter/free` sidst, cacher 12 t i DB-transient og genbruger
                            uden nye HTTP-kald.
  3. p40_rotation         — tre `SGAP_AI::json_call()` starter på tre forskellige `:free`-modeller;
                            `sgap_openrouter_next`, `sgap_openrouter_last` og `sgap_openrouter_api_key`
                            har `autoload` `'no'`/`'off'`; renset `Bearer`-token (`SGAP_AI::bearer()`).
  4. p40_quarantine       — `429`, afvist `response_format` og tomt `200`-svar karantænerer model A
                            i 600 s og lykkes på model B; 6 fejlede modeller sender højst `MAX_TRIES=4`
                            HTTP-kald; alle i karantæne giver `429 sgap_ai_busy` med `0` HTTP-kald;
                            ny `openrouter_api_key` rydder karantæne (`SGAP_Keys::CACHE_MAP`).
  5. p40_all_consumers    — `SGAP_Generator::cron()`, `SGAP_Studio::write()`, `SGAP_Chat::reply()`
                            (med ægte `tool_calls`-trin mod `status`-ability) og `SGAP_Editor::review()`
                            kører over `openrouter.ai` med `0` kald til `api.mwapi.dev`.
  6. p40_mwapi_preserved  — med `ai_text_provider = 'mwapi'` går `SGAP_AI::json_call()` til
                            `api.mwapi.dev/v1/chat/completions`, `0` kald til `openrouter.ai`.

    python3 tools/wp_openrouter_e2e.py
    python3 tools/wp_openrouter_e2e.py --fresh --json /tmp/wp_openrouter_e2e.json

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
import time
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import wp_e2e_env as env  # noqa: E402

OR_KEY = "sk-or-v1-e2e-test-key"
OR_KEY_ROTATED = "sk-or-v1-e2e-rotated-key"
MWAPI_KEY = "e2e-mwapi-test-key"
MWAPI_MODEL = "e2e/mwapi-model"

PHASE_PHP = r"""<?php
// tools/wp_openrouter_e2e.py — P45 & P40 E2E i rigtig WordPress 7.2 + SQLite.
$_SERVER['HTTP_HOST'] = '{host}';
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/wp-load.php';
wp_set_current_user(1);

$phase = '{phase}';
add_filter('pre_wp_mail', '__return_false');
add_filter('http_allowed_safe_ports', static fn($ports) => array_merge((array) $ports, [(int) '{api_port}']));
add_filter('http_request_host_is_external', '__return_true');

$e2e_traces = [];
add_filter('pre_http_request', static function ($pre, $args, $url) use ($phase, &$e2e_traces) {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if (!in_array($host, ['openrouter.ai', 'api.mwapi.dev'], true)) {
        return $pre;
    }
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $query = (string) wp_parse_url($url, PHP_URL_QUERY);
    $target = 'http://127.0.0.1:{api_port}' . $path . ($query !== '' ? '?' . $query : '');
    $redirection = $args['redirection'] ?? null;
    if ($phase === 'p45_key_timeout') {
        $args['timeout'] = 1;
    }
    $e2e_traces[] = [
        'url' => $url,
        'host' => $host,
        'path' => $path,
        'method' => (string) ($args['method'] ?? 'GET'),
        'redirection' => $redirection,
    ];
    $args['sslverify'] = false;
    $args['headers'] = array_merge((array) ($args['headers'] ?? []), ['X-SGAP-Orig-Host' => $host]);
    return wp_remote_request($target, $args);
}, 10, 3);

$out = [
    'phase' => $phase,
    'wordpress' => get_bloginfo('version'),
    'plugin' => defined('SGAP_VERSION') ? SGAP_VERSION : null,
    'checks' => [],
    'extra' => [],
];
function e2e(string $name, bool $ok, string $detail = ''): void {
    global $out;
    $out['checks'][] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
}
function autoload_of(string $option_name): ?string {
    global $wpdb;
    $val = $wpdb->get_var($wpdb->prepare(
        "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s",
        $option_name
    ));
    return $val !== null ? (string) $val : null;
}

global $wpdb;
$dirty_or_key = "  {or_key}\u{00A0}\u{200B}\n ";

if ($phase === 'p45_key_200') {
    delete_option('sgap_openrouter_api_key');
    delete_option('sgap_mwapi_api_key');
    delete_option('sgap_mwapi_model');
    delete_option('sgap_ai_text_provider');
    delete_option(SGAP_KeyCheck::RESULT);
    delete_transient(SGAP_KeyCheck::PENDING);
    SGAP_Settings::set('publish_mode', 'rss');
    SGAP_Settings::set('ai_text_provider', 'openrouter_free');

    // Tom tilstand: ingen nøgler gemt -> ok === null med 0 HTTP-kald og ingen falsk Last test ✗-pill.
    $empty_res = SGAP_KeyCheck::run();
    ob_start();
    SGAP_Keys::panel();
    $empty_html = (string) ob_get_clean();
    $empty_cards = preg_split('/(?=<section class="sgap-keycard\b)/', $empty_html) ?: [];
    $empty_or_card = '';
    foreach ($empty_cards as $card_chunk) {
        if (str_contains($card_chunk, '<h3>OpenRouter (free models)</h3>')) {
            $empty_or_card = $card_chunk;
        }
    }
    e2e('p45 empty keys: ok=null for openrouter/mwapi/publer, 0 HTTP-kald og ingen falsk Last test ✗-pill',
        array_key_exists('ok', $empty_res['openrouter'] ?? []) && $empty_res['openrouter']['ok'] === null
        && array_key_exists('ok', $empty_res['mwapi'] ?? []) && $empty_res['mwapi']['ok'] === null
        && array_key_exists('ok', $empty_res['publer'] ?? []) && $empty_res['publer']['ok'] === null
        && count($e2e_traces) === 0
        && $empty_or_card !== ''
        && !str_contains($empty_or_card, 'class="sgap-key-test"')
        && !str_contains($empty_or_card, 'Last test'),
        wp_json_encode(['res' => $empty_res, 'calls' => count($e2e_traces)]));

    // WATCH-tjek for både openrouter_api_key og ai_text_provider
    delete_transient(SGAP_KeyCheck::PENDING);
    SGAP_Settings::set('openrouter_api_key', $dirty_or_key);
    $pending_after_key = (bool) get_transient(SGAP_KeyCheck::PENDING);

    delete_transient(SGAP_KeyCheck::PENDING);
    update_option('sgap_ai_text_provider', 'mwapi');
    $pending_after_prov = (bool) get_transient(SGAP_KeyCheck::PENDING);
    update_option('sgap_ai_text_provider', 'openrouter_free');

    e2e('p45 WATCH: openrouter_api_key og ai_text_provider sætter sgap_keycheck_pending',
        in_array('openrouter_api_key', SGAP_KeyCheck::WATCH, true)
        && in_array('ai_text_provider', SGAP_KeyCheck::WATCH, true)
        && $pending_after_key && $pending_after_prov,
        'after_key=' . ($pending_after_key ? '1' : '0') . ' after_provider=' . ($pending_after_prov ? '1' : '0'));

    $res = SGAP_KeyCheck::run();
    $ai = $res['ai'] ?? [];
    $or_res = $res['openrouter'] ?? null;
    $pending_cleared = get_transient(SGAP_KeyCheck::PENDING) === false;
    $trace0 = $e2e_traces[0] ?? [];
    e2e('p45 key 200: SGAP_KeyCheck::run() kalder GET /api/v1/key én gang med redirection=0 og genbruger resultatet i openrouter',
        ($ai['ok'] ?? null) === true
        && $or_res === $ai
        && str_contains((string) ($ai['message'] ?? ''), 'OpenRouter')
        && $pending_cleared
        && count($e2e_traces) === 1
        && ($trace0['url'] ?? '') === 'https://openrouter.ai/api/v1/key'
        && ($trace0['redirection'] ?? null) === 0,
        wp_json_encode(['ai' => $ai, 'openrouter' => $or_res, 'traces' => $e2e_traces]));

    ob_start();
    SGAP_Keys::panel();
    $keys_html = (string) ob_get_clean();
    $has_out_line = preg_match('/id=["\']sgap-test-keys-out["\'][^>]*>.*?AI:\s*OpenRouter key works/s', $keys_html) === 1;
    $cards = preg_split('/(?=<section class="sgap-keycard\b)/', $keys_html) ?: [];
    $or_card_html = '';
    $mw_card_html = '';
    $pb_card_html = '';
    foreach ($cards as $card_chunk) {
        if (str_contains($card_chunk, '<h3>OpenRouter (free models)</h3>')) {
            $or_card_html = $card_chunk;
        } elseif (str_contains($card_chunk, '<h3>MWAPI</h3>')) {
            $mw_card_html = $card_chunk;
        } elseif (str_contains($card_chunk, '<h3>Publer</h3>')) {
            $pb_card_html = $card_chunk;
        }
    }
    $or_has_inline_pill = str_contains($or_card_html, 'class="sgap-key-test"')
        && str_contains($or_card_html, 'Last test ✓')
        && str_contains($or_card_html, 'OpenRouter key works');
    $mw_has_inline_pill = str_contains($mw_card_html, 'sgap-key-test') || str_contains($mw_card_html, 'Last test');
    $pb_has_inline_pill = str_contains($pb_card_html, 'sgap-key-test') || str_contains($pb_card_html, 'Last test');
    $or_provider_test = SGAP_Keys::PROVIDERS['openrouter']['test'] ?? null;
    $mw_provider_test = SGAP_Keys::PROVIDERS['mwapi']['test'] ?? null;

    $out['extra']['keys_ui'] = [
        'test_keys_out_has_ai' => $has_out_line,
        'openrouter_provider_test' => $or_provider_test,
        'openrouter_card_has_inline_pill' => $or_has_inline_pill,
        'mwapi_card_has_inline_pill' => $mw_has_inline_pill,
        'publer_card_has_inline_pill' => $pb_has_inline_pill,
        'mwapi_provider_test' => $mw_provider_test,
    ];
    e2e('p45 Keys UI: Settings → Keys viser inline sgap-key-test (Last test ✓) på OpenRouter-kortet og ingen Last test ✗ på tom MWAPI/Publer',
        $has_out_line && $or_card_html !== '' && $or_provider_test === 'openrouter' && $or_has_inline_pill
        && $mw_provider_test === 'mwapi' && !$mw_has_inline_pill && !$pb_has_inline_pill,
        wp_json_encode($out['extra']['keys_ui']));
}

if ($phase === 'p45_key_401' || $phase === 'p45_key_403') {
    $expected_code = $phase === 'p45_key_401' ? 401 : 403;
    $res = SGAP_KeyCheck::run();
    $ai = $res['ai'] ?? [];
    $or_res = $res['openrouter'] ?? null;
    $msg = (string) ($ai['message'] ?? '');
    ob_start();
    SGAP_Keys::panel();
    $keys_html = (string) ob_get_clean();
    $or_card_html = '';
    foreach (preg_split('/(?=<section class="sgap-keycard\b)/', $keys_html) ?: [] as $card_chunk) {
        if (str_contains($card_chunk, '<h3>OpenRouter (free models)</h3>')) {
            $or_card_html = $card_chunk;
        }
    }
    e2e("p45 key {$expected_code}: ai.ok=false, 1 /api/v1/key-kald, openrouter matcher ai og viser inline Last test ✗",
        ($ai['ok'] ?? null) === false
        && $or_res === $ai
        && count($e2e_traces) === 1
        && str_contains($msg, "OpenRouter refused the key (HTTP {$expected_code})")
        && str_contains($msg, 'openrouter.ai/keys')
        && !str_contains($msg, 'MWAPI')
        && str_contains($or_card_html, 'class="sgap-key-test"')
        && str_contains($or_card_html, 'Last test ✗')
        && str_contains($or_card_html, "OpenRouter refused the key (HTTP {$expected_code})"),
        $msg);
}

if ($phase === 'p45_key_timeout') {
    $res = SGAP_KeyCheck::run();
    $ai = $res['ai'] ?? [];
    $msg = (string) ($ai['message'] ?? '');
    e2e('p45 key timeout: ai.ok=false og besked indeholder Could not check the OpenRouter key',
        ($ai['ok'] ?? null) === false && str_contains($msg, 'Could not check the OpenRouter key'),
        $msg);
}

if ($phase === 'p45_switch_mwapi') {
    SGAP_Settings::set('mwapi_api_key', '{mwapi_key}');
    SGAP_Settings::set('mwapi_model', '{mwapi_model}');
    SGAP_Settings::set('ai_text_provider', 'mwapi');
    $ai_only = SGAP_KeyCheck::check_ai();
    $urls_check_ai = array_column($e2e_traces, 'url');
    $e2e_traces = [];
    $res = SGAP_KeyCheck::run();
    $ai = $res['ai'] ?? [];
    $or_with_key = $res['openrouter'] ?? [];
    $urls_run_with_or = array_column($e2e_traces, 'url');

    // Uden gemt OpenRouter-nøgle giver run() 0 kald til openrouter.ai og openrouter.ok === null.
    delete_option('sgap_openrouter_api_key');
    $e2e_traces = [];
    $res_no_or = SGAP_KeyCheck::run();
    $urls_run_no_or = array_column($e2e_traces, 'url');
    e2e('p45 mwapi-skift: check_ai() kalder kun MWAPI, run() tester OpenRouter-kortet hvis nøgle findes og ellers 0 openrouter-kald',
        ($ai_only['ok'] ?? null) === true
        && ($ai['ok'] ?? null) === true
        && ($or_with_key['ok'] ?? null) === true
        && $urls_check_ai === ['https://api.mwapi.dev/v1/models']
        && $urls_run_with_or === ['https://api.mwapi.dev/v1/models', 'https://api.mwapi.dev/v1/models', 'https://openrouter.ai/api/v1/key']
        && array_key_exists('ok', $res_no_or['openrouter'] ?? []) && $res_no_or['openrouter']['ok'] === null
        && $urls_run_no_or === ['https://api.mwapi.dev/v1/models', 'https://api.mwapi.dev/v1/models'],
        wp_json_encode(['ai' => $ai, 'or_with_key' => $or_with_key, 'check_ai_urls' => $urls_check_ai, 'run_with_or' => $urls_run_with_or, 'run_no_or' => $urls_run_no_or]));
}

if ($phase === 'p40_catalog') {
    SGAP_Settings::set('ai_text_provider', 'openrouter_free');
    SGAP_Settings::set('openrouter_api_key', $dirty_or_key);
    delete_transient(SGAP_OpenRouter::CATALOG);

    $fresh_list = SGAP_OpenRouter::free_models(true);
    $expected = ['alpha/model:free', 'beta/model:free', 'zeta/model:free', 'openrouter/free'];
    $traces_after_fresh = count($e2e_traces);
    $cached_list = SGAP_OpenRouter::free_models(false);
    $traces_after_cached = count($e2e_traces);

    $timeout_val = (int) get_option('_transient_timeout_' . SGAP_OpenRouter::CATALOG, 0);
    $ttl_left = $timeout_val - time();
    $out['extra']['catalog'] = ['fresh' => $fresh_list, 'ttl_left' => $ttl_left];

    e2e('p40 katalog: filtrerer :free/0-pris, sorterer med openrouter/free sidst og cacher 12 t uden nyt kald',
        $fresh_list === $expected
        && $cached_list === $expected
        && $traces_after_fresh === 1
        && $traces_after_cached === 1
        && $ttl_left >= 11 * HOUR_IN_SECONDS && $ttl_left <= 12 * HOUR_IN_SECONDS + 60,
        'list=' . wp_json_encode($fresh_list) . ' calls=' . $traces_after_fresh . '->' . $traces_after_cached . ' ttl=' . $ttl_left);
}

if ($phase === 'p40_rotation') {
    set_transient(SGAP_OpenRouter::CATALOG, ['m/one:free', 'm/two:free', 'm/three:free', 'openrouter/free'], 12 * HOUR_IN_SECONDS);
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    update_option(SGAP_OpenRouter::NEXT, 0, false);
    delete_option('sgap_openrouter_last');

    $r1 = SGAP_AI::json_call('sys', 'prompt 1', ['type' => 'object']);
    $r2 = SGAP_AI::json_call('sys', 'prompt 2', ['type' => 'object']);
    $r3 = SGAP_AI::json_call('sys', 'prompt 3', ['type' => 'object']);

    $next_val = (int) get_option(SGAP_OpenRouter::NEXT, -1);
    $last_val = get_option('sgap_openrouter_last', []);
    $auto_next = autoload_of(SGAP_OpenRouter::NEXT);
    $auto_last = autoload_of('sgap_openrouter_last');
    $auto_key = autoload_of('sgap_openrouter_api_key');

    $out['extra']['rotation'] = [
        'next' => $next_val,
        'last' => $last_val,
        'autoload' => ['next' => $auto_next, 'last' => $auto_last, 'api_key' => $auto_key],
    ];
    e2e('p40 rotation: 3 json_call() lykkes på openrouter_free, autoload=no/off på next/last/api_key',
        ($r1['answer'] ?? '') === 'ok'
        && ($r2['answer'] ?? '') === 'ok'
        && ($r3['answer'] ?? '') === 'ok'
        && $next_val === 3
        && ($last_val['model'] ?? '') === 'm/three:free'
        && in_array($auto_next, ['no', 'off'], true)
        && in_array($auto_last, ['no', 'off'], true)
        && in_array($auto_key, ['no', 'off'], true),
        wp_json_encode($out['extra']['rotation']));
}

if ($phase === 'p40_q_429') {
    set_transient(SGAP_OpenRouter::CATALOG, ['m/a:free', 'm/b:free', 'm/c:free', 'openrouter/free'], 12 * HOUR_IN_SECONDS);
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    update_option(SGAP_OpenRouter::NEXT, 0, false);
    $res = SGAP_AI::json_call('sys', 'prompt', ['type' => 'object']);
    $cool = get_transient(SGAP_OpenRouter::COOLDOWN);
    $ttl = is_array($cool) && isset($cool['m/a:free']) ? ((int) $cool['m/a:free'] - time()) : -1;
    e2e('p40 karantæne 429: model A i 600s karantæne i DB og svar fra model B',
        ($res['answer'] ?? '') === 'ok_b' && $ttl >= 540 && $ttl <= 610 && !isset($cool['m/b:free']),
        'res=' . wp_json_encode($res) . ' cool_ttl=' . $ttl);
}

if ($phase === 'p40_q_respfmt') {
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    update_option(SGAP_OpenRouter::NEXT, 0, false);
    $res = SGAP_AI::json_call('sys', 'prompt', ['type' => 'object']);
    $cool = get_transient(SGAP_OpenRouter::COOLDOWN);
    e2e('p40 karantæne response_format: afvist 400 karantænerer model A og lykkes på model B',
        ($res['answer'] ?? '') === 'ok_b' && is_array($cool) && isset($cool['m/a:free']),
        'res=' . wp_json_encode($res) . ' cooled=' . wp_json_encode(array_keys((array) $cool)));
}

if ($phase === 'p40_q_empty') {
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    update_option(SGAP_OpenRouter::NEXT, 0, false);
    $res = SGAP_AI::json_call('sys', 'prompt', ['type' => 'object']);
    $cool = get_transient(SGAP_OpenRouter::COOLDOWN);
    e2e('p40 karantæne tomt 200: tomt svar karantænerer model A og lykkes på model B',
        ($res['answer'] ?? '') === 'ok_b' && is_array($cool) && isset($cool['m/a:free']),
        'res=' . wp_json_encode($res) . ' cooled=' . wp_json_encode(array_keys((array) $cool)));
}

if ($phase === 'p40_q_max_tries') {
    $six = ['m/1:free', 'm/2:free', 'm/3:free', 'm/4:free', 'm/5:free', 'openrouter/free'];
    set_transient(SGAP_OpenRouter::CATALOG, $six, 12 * HOUR_IN_SECONDS);
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    update_option(SGAP_OpenRouter::NEXT, 0, false);
    $body = ['model' => 'ignored', 'max_tokens' => 400, 'messages' => [['role' => 'user', 'content' => 'hi']]];
    $err = SGAP_OpenRouter::chat($body);
    $cool = get_transient(SGAP_OpenRouter::COOLDOWN);

    // Alle 6 i karantæne => 429 sgap_ai_busy med 0 HTTP-kald
    set_transient(SGAP_OpenRouter::COOLDOWN, array_fill_keys($six, time() + 600), 600);
    $calls_before_busy = count($e2e_traces);
    $busy = SGAP_OpenRouter::chat($body);
    $calls_after_busy = count($e2e_traces);
    $busy_data = is_wp_error($busy) ? $busy->get_error_data() : [];

    // Ny openrouter_api_key rydder karantæne via SGAP_Keys::CACHE_MAP
    SGAP_Settings::set('openrouter_api_key', '{or_key_rotated}');
    $cool_after_rotate = get_transient(SGAP_OpenRouter::COOLDOWN);
    $flushed = SGAP_Keys::flushed();
    // Gendan test-nøglen til næste fase
    SGAP_Settings::set('openrouter_api_key', $dirty_or_key);

    e2e('p40 MAX_TRIES=4, alle i karantæne -> 429 sgap_ai_busy, og ny nøgle rydder karantæne',
        is_wp_error($err)
        && $calls_before_busy === SGAP_OpenRouter::MAX_TRIES
        && count((array) $cool) === SGAP_OpenRouter::MAX_TRIES
        && is_wp_error($busy)
        && $busy->get_error_code() === 'sgap_ai_busy'
        && (int) ($busy_data['status'] ?? 0) === 429
        && $calls_after_busy === $calls_before_busy
        && $cool_after_rotate === false
        && in_array(SGAP_OpenRouter::COOLDOWN, $flushed, true),
        'tries=' . $calls_before_busy . ' busy=' . ($busy instanceof WP_Error ? $busy->get_error_code() . '/' . ($busy_data['status'] ?? '?') : 'none') . ' flushed=' . wp_json_encode($flushed));
}

if ($phase === 'p40_consumer_generator') {
    add_filter('sgap_editor_models', '__return_empty_array');
    foreach (get_posts(['post_type' => ['post', 'product'], 'post_status' => 'any', 'numberposts' => -1]) as $old) {
        wp_delete_post($old->ID, true);
    }
    $drafts_table = $wpdb->prefix . 'sgap_ai_drafts';
    $wpdb->query("DELETE FROM {$drafts_table}");
    delete_option('sgap_last_generate');
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    set_transient(SGAP_OpenRouter::CATALOG, ['m/gen:free', 'openrouter/free'], 12 * HOUR_IN_SECONDS);
    update_option(SGAP_OpenRouter::NEXT, 0, false);

    SGAP_Settings::set('autopilot_enabled', 'yes');
    SGAP_Settings::set('full_auto_enabled', 'no');
    SGAP_Settings::set('auto_seo', 'no');
    SGAP_Settings::set('channels', 'facebook,instagram,pinterest');
    SGAP_Settings::set('posts_per_day', 1);
    SGAP_Settings::set('repost_cooldown_days', 30);
    SGAP_Settings::set('quality_gate', 'off');
    SGAP_Settings::set('ai_text_provider', 'openrouter_free');

    wp_insert_post([
        'post_title' => 'Filterkaffe i køkkenet',
        'post_content' => '<p>Mal bønnerne lige inden brygning med håndkværn og frisk vand.</p>',
        'post_excerpt' => 'Filterkaffe hjemme.',
        'post_status' => 'publish',
        'post_type' => 'post',
    ]);

    do_action(SGAP_Install::GENERATE_CRON);
    $report = get_option('sgap_last_generate', []);
    $rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$drafts_table}");
    $hosts = array_unique(array_column($e2e_traces, 'host'));
    e2e('forbruger 1 (SGAP_Generator::cron): 3 kladder over openrouter.ai og 0 kald til api.mwapi.dev',
        (int) ($report['sources'] ?? -1) === 1
        && (int) ($report['drafts'] ?? -1) === 3
        && $rows === 3
        && ($report['errors'] ?? []) === []
        && $hosts === ['openrouter.ai'],
        wp_json_encode(['report' => $report, 'hosts' => $hosts]));
}

if ($phase === 'p40_consumer_studio') {
    SGAP_Settings::set('serpapi_key', '');
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    $res = SGAP_Studio::write([
        'topic' => 'Pour over brygning derhjemme',
        'keyword' => 'pour over kaffe',
        'type' => 'guide',
        'length' => 'short',
        'language' => 'Danish',
    ]);
    $hosts = array_unique(array_column($e2e_traces, 'host'));
    e2e('forbruger 2 (SGAP_Studio::write): opretter SEO-kladde over openrouter.ai og 0 kald til api.mwapi.dev',
        is_array($res) && (int) ($res['post_id'] ?? 0) > 0 && ($res['status'] ?? '') === 'draft' && $hosts === ['openrouter.ai'],
        wp_json_encode(['result' => is_wp_error($res) ? $res->get_error_message() : ['post_id' => $res['post_id'] ?? 0, 'status' => $res['status'] ?? ''], 'hosts' => $hosts]));
}

if ($phase === 'p40_consumer_chat') {
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    $res = SGAP_Chat::reply([], 'Hvad er autopilotens status?');
    $hosts = array_unique(array_column($e2e_traces, 'host'));
    e2e('forbruger 3 (SGAP_Chat::reply med tool_calls): kører ability status og svarer over openrouter.ai',
        is_array($res)
        && ($res['tools'] ?? []) === ['status']
        && str_contains((string) ($res['text'] ?? ''), 'Autopiloten har')
        && count($e2e_traces) === 2
        && $hosts === ['openrouter.ai'],
        wp_json_encode(['reply' => is_wp_error($res) ? $res->get_error_message() : $res, 'calls' => count($e2e_traces), 'hosts' => $hosts]));
}

if ($phase === 'p40_consumer_editor') {
    delete_transient(SGAP_OpenRouter::COOLDOWN);
    $res = SGAP_Editor::review(
        [['channel' => 'facebook', 'title' => 'Kaffe', 'text' => 'Mal bønnerne lige inden brygning.', 'hashtags' => ['#kaffe']]],
        ['title' => 'Filterkaffe i køkkenet', 'summary' => 'Mal bønnerne lige inden brygning med håndkværn og frisk vand.']
    );
    $hosts = array_unique(array_column($e2e_traces, 'host'));
    e2e('forbruger 4 (SGAP_Editor::review): returnerer score over openrouter.ai og 0 kald til api.mwapi.dev',
        ($res['ok'] ?? false) === true
        && (float) ($res['by_channel']['facebook']['score'] ?? 0) === 8.5
        && $hosts === ['openrouter.ai'],
        wp_json_encode(['review' => $res, 'hosts' => $hosts]));
}

if ($phase === 'p40_mwapi_preserved') {
    SGAP_Settings::set('mwapi_api_key', '{mwapi_key}');
    SGAP_Settings::set('mwapi_model', '{mwapi_model}');
    SGAP_Settings::set('ai_text_provider', 'mwapi');
    $res = SGAP_AI::json_call('sys', 'prompt mwapi', ['type' => 'object']);
    $hosts = array_unique(array_column($e2e_traces, 'host'));
    e2e('p40 mwapi-valg bevares: json_call() går til api.mwapi.dev/v1/chat/completions og ikke openrouter.ai',
        SGAP_AI::provider() === 'mwapi' && ($res['answer'] ?? '') === 'mwapi_ok' && $hosts === ['api.mwapi.dev'],
        wp_json_encode(['provider' => SGAP_AI::provider(), 'res' => $res, 'hosts' => $hosts]));
}

echo 'SGAP_OPENROUTER ' . wp_json_encode($out, JSON_UNESCAPED_UNICODE) . "\n";
"""


class Stand_In(BaseHTTPRequestHandler):
    """Lokal modpart for openrouter.ai og api.mwapi.dev."""

    mode = "p45_key_200"
    records: list[dict] = []

    def log_message(self, format: str, *args) -> None:  # noqa: A002
        pass

    def _answer(self, code: int, payload: dict) -> None:
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        try:
            self.send_response(code)
            self.send_header("Content-Type", "application/json")
            self.send_header("Content-Length", str(len(body)))
            self.end_headers()
            self.wfile.write(body)
        except BrokenPipeError:
            pass

    def _capture(self, method: str, body: dict) -> None:
        auth = self.headers.get("Authorization", "")
        Stand_In.records.append({
            "mode": Stand_In.mode,
            "method": method,
            "orig_host": self.headers.get("X-SGAP-Orig-Host", ""),
            "path": self.path,
            "token": auth[len("Bearer "):] if auth.startswith("Bearer ") else "",
            "auth_raw": auth,
            "http_referer": self.headers.get("HTTP-Referer", ""),
            "x_title": self.headers.get("X-Title", ""),
            "body": body,
        })

    def do_GET(self) -> None:  # noqa: N802
        self._capture("GET", {})
        if Stand_In.mode == "p45_key_200" and self.path == "/api/v1/key":
            self._answer(200, {"data": {"label": "e2e-key", "limit": 10, "usage": 1.25, "is_free_tier": True}})
            return
        if Stand_In.mode == "p45_key_401" and self.path == "/api/v1/key":
            self._answer(401, {"error": {"message": "No auth credentials found"}})
            return
        if Stand_In.mode == "p45_key_403" and self.path == "/api/v1/key":
            self._answer(403, {"error": {"message": "Key disabled"}})
            return
        if Stand_In.mode == "p45_key_timeout" and self.path == "/api/v1/key":
            time.sleep(1.5)
            self._answer(200, {"data": {"label": "too-late"}})
            return
        if Stand_In.mode == "p45_switch_mwapi" and self.path == "/v1/models":
            self._answer(200, {"data": [{"id": MWAPI_MODEL}, {"id": "e2e/other-model"}]})
            return
        if Stand_In.mode == "p45_switch_mwapi" and self.path == "/api/v1/key":
            self._answer(200, {"data": {"label": "e2e-key", "limit": 10, "usage": 1.25, "is_free_tier": True}})
            return
        if Stand_In.mode == "p40_catalog" and self.path == "/api/v1/models":
            self._answer(200, {
                "data": [
                    {"id": "zeta/model:free", "pricing": {"prompt": "0", "completion": "0"}},
                    {"id": "alpha/model:free", "pricing": {"prompt": "0", "completion": "0"}},
                    {"id": "openrouter/free", "pricing": {"prompt": "0", "completion": "0"}},
                    {"id": "paid/model", "pricing": {"prompt": "0.0001", "completion": "0.0002"}},
                    {"id": "zero-nosuffix/model", "pricing": {"prompt": "0", "completion": "0"}},
                    {"id": "beta/model:free", "pricing": {"prompt": "0", "completion": "0"}},
                    {"id": "nonzero/model:free", "pricing": {"prompt": "0", "completion": "0.01"}},
                ]
            })
            return
        self._answer(404, {"error": {"message": f"Unexpected GET {self.path} in mode {Stand_In.mode}"}})

    def do_POST(self) -> None:  # noqa: N802
        length = int(self.headers.get("Content-Length") or 0)
        raw = self.rfile.read(length).decode("utf-8", "replace")
        try:
            body = json.loads(raw) if raw else {}
        except json.JSONDecodeError:
            body = {"_raw": raw}
        self._capture("POST", body)
        model = str(body.get("model", ""))

        if Stand_In.mode == "p40_rotation":
            self._chat_ok(model, json.dumps({"answer": "ok"}))
            return
        if Stand_In.mode == "p40_q_429":
            if model == "m/a:free":
                self._answer(429, {"error": {"message": "Rate limited"}})
            else:
                self._chat_ok(model, json.dumps({"answer": "ok_b"}))
            return
        if Stand_In.mode == "p40_q_respfmt":
            if model == "m/a:free":
                self._answer(400, {"error": {"message": "response_format is not supported by this model"}})
            else:
                self._chat_ok(model, json.dumps({"answer": "ok_b"}))
            return
        if Stand_In.mode == "p40_q_empty":
            if model == "m/a:free":
                self._chat_ok(model, "   ")
            else:
                self._chat_ok(model, json.dumps({"answer": "ok_b"}))
            return
        if Stand_In.mode == "p40_q_max_tries":
            self._answer(503, {"error": {"message": "Model busy"}})
            return
        if Stand_In.mode == "p40_consumer_generator":
            posts = [
                {
                    "channel": ch,
                    "title": f"Filterkaffe {ch}",
                    "text": "Mal bønnerne lige inden brygning for renere smag.",
                    "hashtags": ["#kaffe"],
                    "alt_text": "Håndkværnet filterkaffe",
                }
                for ch in ("facebook", "instagram", "pinterest")
            ]
            self._chat_ok(model, json.dumps({"posts": posts}, ensure_ascii=False))
            return
        if Stand_In.mode == "p40_consumer_studio":
            article = {
                "title": "Pour over brygning derhjemme",
                "slug": "pour-over-brygning",
                "meta_title": "Pour over brygning derhjemme",
                "meta_description": "Lær at brygge ren pour over filterkaffe derhjemme med præcist vandforhold, friskkværnede bønner og rolig hældeteknik hver morgen.",
                "focus_keyword": "pour over kaffe",
                "excerpt": "Komplet guide til pour over filterkaffe.",
                "content_html": "<h2>Pour over trin for trin</h2><p>Brug friskkværnede bønner og varmt vand mellem 92 og 96 grader.</p>",
                "faq": [{"question": "Hvilken malingsgrad passer?", "answer": "Medium-fin som fint bordsalt."}],
                "tags": ["pour over", "kaffe"],
            }
            self._chat_ok(model, json.dumps(article, ensure_ascii=False))
            return
        if Stand_In.mode == "p40_consumer_chat":
            msgs = body.get("messages") or []
            has_tool_reply = any(isinstance(m, dict) and m.get("role") == "tool" for m in msgs)
            if not has_tool_reply:
                self._answer(200, {
                    "id": "chatcmpl-e2e-tool",
                    "object": "chat.completion",
                    "model": model,
                    "choices": [{
                        "index": 0,
                        "message": {
                            "role": "assistant",
                            "content": "",
                            "tool_calls": [{
                                "id": "call_e2e_status_1",
                                "type": "function",
                                "function": {"name": "status", "arguments": "{}"},
                            }],
                        },
                        "finish_reason": "tool_calls",
                    }],
                })
            else:
                self._chat_ok(model, "Autopiloten har 3 ventende kladder.")
            return
        if Stand_In.mode == "p40_consumer_editor":
            self._chat_ok(model, json.dumps({"reviews": [{"channel": "facebook", "score": 8.5, "problems": []}]}))
            return
        if Stand_In.mode == "p40_mwapi_preserved":
            self._chat_ok(model, json.dumps({"answer": "mwapi_ok"}))
            return
        self._answer(404, {"error": {"message": f"Unexpected POST {self.path} in mode {Stand_In.mode}"}})

    def _chat_ok(self, model: str, content: str) -> None:
        self._answer(200, {
            "id": "chatcmpl-or-e2e",
            "object": "chat.completion",
            "model": model,
            "choices": [{
                "index": 0,
                "message": {"role": "assistant", "content": content},
                "finish_reason": "stop",
            }],
            "usage": {"prompt_tokens": 120, "completion_tokens": 45, "total_tokens": 165},
        })


def main() -> int:
    parser = argparse.ArgumentParser(description="P45 og P40-regression på rigtigt WordPress 7.2.")
    parser.add_argument("--dir", default="/tmp/sgap-openrouter-e2e", help="bibliotek til engangssitet")
    parser.add_argument("--port", type=int, default=0, help="port til php -S (0 = vælg en fri)")
    parser.add_argument("--php", default=None, help="php-binær")
    parser.add_argument("--fresh", action="store_true", help="slet miljøet og installer forfra")
    parser.add_argument("--json", default=None, help="skriv målingen som JSON")
    parser.add_argument("--zip", default=None, help="installér denne zip i stedet for release.py --build-zip")
    args = parser.parse_args()

    directory = Path(args.dir).expanduser().resolve()
    php = env.find_php(args.php)
    port = args.port or env.free_port()
    build_dir = Path(tempfile.mkdtemp(prefix="sgap-or-pkg-"))

    env.log(f"== Miljø: {directory}")
    zip_path, version, source = env.plugin_package(args.zip, build_dir)
    wordpress, plugin_version = env.install(directory, php, port, zip_path, version, fresh=args.fresh)
    env.log(f"   WordPress {wordpress} · plugin {plugin_version} fra {source} ({zip_path.name}) · http://127.0.0.1:{port}")

    Stand_In.records = []
    stand_in = ThreadingHTTPServer(("127.0.0.1", 0), Stand_In)
    api_port = int(stand_in.server_address[1])
    thread = threading.Thread(target=stand_in.serve_forever, daemon=True)
    thread.start()
    env.log(f"   AI stand-in: http://127.0.0.1:{api_port} (kun openrouter.ai og api.mwapi.dev omdirigeres)")

    phases_order = (
        "p45_key_200",
        "p45_key_401",
        "p45_key_403",
        "p45_key_timeout",
        "p45_switch_mwapi",
        "p40_catalog",
        "p40_rotation",
        "p40_q_429",
        "p40_q_respfmt",
        "p40_q_empty",
        "p40_q_max_tries",
        "p40_consumer_generator",
        "p40_consumer_studio",
        "p40_consumer_chat",
        "p40_consumer_editor",
        "p40_mwapi_preserved",
    )
    results: list[dict] = []
    payloads: dict[str, dict] = {}
    host = f"127.0.0.1:{port}"
    try:
        with env.server(php, directory, port):
            for phase in phases_order:
                Stand_In.mode = phase
                payload = env.json_helper(
                    php,
                    directory,
                    f"or-{phase}.php",
                    env.render(
                        PHASE_PHP,
                        host=host,
                        api_port=str(api_port),
                        phase=phase,
                        or_key=OR_KEY,
                        or_key_rotated=OR_KEY_ROTATED,
                        mwapi_key=MWAPI_KEY,
                        mwapi_model=MWAPI_MODEL,
                    ),
                    marker="SGAP_OPENROUTER ",
                    timeout=300,
                )
                payloads[phase] = payload
                for item in payload["checks"]:
                    results.append({"phase": phase, "check": item["name"], "ok": item["ok"], "measured": item["detail"]})
                    env.log(("PASS " if item["ok"] else "FAIL ") + item["name"] + " — " + item["detail"])
    finally:
        stand_in.shutdown()
        stand_in.server_close()
        thread.join(timeout=5)
        shutil.rmtree(build_dir, ignore_errors=True)

    def add(name: str, ok: bool, measured: str, phase: str) -> None:
        results.append({"phase": phase, "check": name, "ok": ok, "measured": measured})
        env.log(("PASS " if ok else "FAIL ") + name + " — " + measured)

    by_mode = {m: [r for r in Stand_In.records if r["mode"] == m] for m in phases_order}

    r200 = by_mode["p45_key_200"]
    add(
        "HTTP p45_key_200: 1 GET /api/v1/key med renset Bearer-nøgle, 0 chat-kald",
        len(r200) == 1
        and r200[0]["method"] == "GET"
        and r200[0]["orig_host"] == "openrouter.ai"
        and r200[0]["path"] == "/api/v1/key"
        and r200[0]["token"] == OR_KEY,
        f"kald={len(r200)} host={r200[0]['orig_host'] if r200 else '-'} token_clean={r200[0]['token'] == OR_KEY if r200 else False}",
        "p45_key_200",
    )

    r401 = by_mode["p45_key_401"]
    add(
        "HTTP p45_key_401: præcis 1 GET /api/v1/key (ingen dobbelt-test)",
        len(r401) == 1
        and r401[0]["method"] == "GET"
        and r401[0]["orig_host"] == "openrouter.ai"
        and r401[0]["path"] == "/api/v1/key",
        f"kald={len(r401)}",
        "p45_key_401",
    )

    rmw = by_mode["p45_switch_mwapi"]
    rmw_mw = [r for r in rmw if r["orig_host"] == "api.mwapi.dev"]
    rmw_or = [r for r in rmw if r["orig_host"] == "openrouter.ai"]
    add(
        "HTTP p45_switch_mwapi: 5 GET /v1/models til api.mwapi.dev og kun 1 GET /api/v1/key (kun mens OR-nøgle er gemt)",
        len(rmw) == 6
        and len(rmw_mw) == 5
        and all(r["method"] == "GET" and r["path"] == "/v1/models" and r["token"] == MWAPI_KEY for r in rmw_mw)
        and len(rmw_or) == 1
        and rmw_or[0]["method"] == "GET"
        and rmw_or[0]["path"] == "/api/v1/key"
        and rmw_or[0]["token"] == OR_KEY,
        f"kald={len(rmw)} mw={len(rmw_mw)} or={len(rmw_or)}",
        "p45_switch_mwapi",
    )

    rcat = by_mode["p40_catalog"]
    add(
        "HTTP p40_catalog: præcis 1 GET /api/v1/models ved fresh+cached",
        len(rcat) == 1 and rcat[0]["method"] == "GET" and rcat[0]["orig_host"] == "openrouter.ai" and rcat[0]["path"] == "/api/v1/models",
        f"kald={len(rcat)}",
        "p40_catalog",
    )

    rrot = by_mode["p40_rotation"]
    rot_models = [str(r["body"].get("model", "")) for r in rrot]
    add(
        "HTTP p40_rotation: 3 kald starter på 3 forskellige :free-modeller med renset Bearer + referer/X-Title",
        len(rrot) == 3
        and len(set(rot_models)) == 3
        and rot_models == ["m/one:free", "m/two:free", "m/three:free"]
        and all(
            r["orig_host"] == "openrouter.ai"
            and r["path"] == "/api/v1/chat/completions"
            and r["token"] == OR_KEY
            and r["x_title"] == "Steamgears Autopilot"
            and r["http_referer"] == f"http://{host}/"
            for r in rrot
        ),
        f"modeller={rot_models}",
        "p40_rotation",
    )

    rgen = by_mode["p40_consumer_generator"]
    rstd = by_mode["p40_consumer_studio"]
    rcht = by_mode["p40_consumer_chat"]
    redt = by_mode["p40_consumer_editor"]
    add(
        "HTTP p40_all_consumers: alle 4 forbrugere ramte openrouter.ai (0 api.mwapi.dev)",
        len(rgen) == 1
        and len(rstd) == 1
        and len(rcht) == 2
        and len(redt) == 1
        and any(m.get("role") == "tool" for m in (rcht[1]["body"].get("messages") or []))
        and all(r["orig_host"] == "openrouter.ai" for r in rgen + rstd + rcht + redt),
        f"gen={len(rgen)} studio={len(rstd)} chat={len(rcht)} editor={len(redt)}",
        "p40_all_consumers",
    )

    rmp = by_mode["p40_mwapi_preserved"]
    add(
        "HTTP p40_mwapi_preserved: 1 POST /v1/chat/completions til api.mwapi.dev med MWAPI-model",
        len(rmp) == 1
        and rmp[0]["orig_host"] == "api.mwapi.dev"
        and rmp[0]["path"] == "/v1/chat/completions"
        and rmp[0]["token"] == MWAPI_KEY
        and rmp[0]["body"].get("model") == MWAPI_MODEL,
        f"kald={len(rmp)} host={rmp[0]['orig_host'] if rmp else '-'} model={rmp[0]['body'].get('model') if rmp else '-'}",
        "p40_mwapi_preserved",
    )

    passed = sum(1 for r in results if r["ok"])
    total = len(results)
    php_ver = env.php_version(php)
    env.log(f"== {passed}/{total} PASS — WordPress {wordpress} · plugin {plugin_version} · PHP {php_ver}")
    if args.json:
        env.write_report(
            args.json,
            {
                "wordpress": wordpress,
                "plugin": plugin_version,
                "php": php_ver,
                "zip": zip_path.name,
                "package_source": source,
                "api_port": api_port,
                "phases": payloads,
                "http_counts": {k: len(v) for k, v in by_mode.items()},
                "passed": passed,
                "total": total,
                "checks": results,
            },
        )
    return 0 if passed == total else 1


if __name__ == "__main__":
    sys.exit(main())
