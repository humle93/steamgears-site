<?php
/**
 * P40 (7.114.0): free AI rotation over OpenRouter. With an OpenRouter key the text AI rotates over
 * OpenRouter's free models (`:free`, price 0), so a refused MWAPI key (HTTP 401, measured 8/12 on
 * steamgears.eu) no longer stops the generation. Required from smoke.php (stubs and check() are there).
 */

$p40_saved = [$GLOBALS['opts'], $GLOBALS['http_queue'] ?? [], $GLOBALS['transients'] ?? [], $GLOBALS['transient_store'] ?? null];
$GLOBALS['transient_store'] = true;
$GLOBALS['transients'] = [];
$p40_ok = fn(string $model, string $text = '{"posts": []}') => sgap_http(200, ['model' => $model, 'choices' => [['message' => ['role' => 'assistant', 'content' => $text], 'finish_reason' => 'stop']]]);
$p40_catalog = sgap_http(200, ['data' => [
    ['id' => 'b/two:free', 'pricing' => ['prompt' => '0', 'completion' => '0']],
    ['id' => 'a/one:free', 'pricing' => ['prompt' => '0', 'completion' => '0']],
    ['id' => 'paid/model', 'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002']],
    ['id' => 'tricky/zero', 'pricing' => ['prompt' => '0', 'completion' => '0']],
    ['id' => 'c/three:free', 'pricing' => ['prompt' => '0', 'completion' => '0.1']],
]]);

// ---- Task 1: key and catalog ----
unset($GLOBALS['opts']['sgap_openrouter_api_key']);
check('7.114 openrouter: no key = not configured, and the AI stays on MWAPI',
    !SGAP_OpenRouter::configured() && SGAP_AI::provider() === 'mwapi' && SGAP_AI::provider_name() === 'MWAPI');
update_option('sgap_openrouter_api_key', "  sk-or-v1-fixture\n");
check('7.114 openrouter: the key is cleaned like the MWAPI key and is a secret, on its own card',
    SGAP_OpenRouter::api_key() === 'sk-or-v1-fixture' && in_array('openrouter_api_key', SGAP_Settings::SECRET_KEYS, true)
    && in_array('openrouter_api_key', SGAP_Setup::TABS['keys'][2], true) && isset(SGAP_Keys::PROVIDERS['openrouter']));

$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [$p40_catalog];
$p40_models = SGAP_OpenRouter::free_models(true);
check('7.114 openrouter: the catalog keeps only free :free models, sorted, with openrouter/free last',
    $p40_models === ['a/one:free', 'b/two:free', 'openrouter/free'], $p40_models);
$GLOBALS['http_calls'] = [];
check('7.114 openrouter: the catalog is cached (no second request)',
    SGAP_OpenRouter::free_models() === $p40_models && $GLOBALS['http_calls'] === []);
$GLOBALS['transients'] = [];
$GLOBALS['http_queue'] = [];
check('7.114 openrouter: an unreadable catalog falls back to openrouter/free alone',
    SGAP_OpenRouter::free_models(true) === ['openrouter/free']);

// ---- Task 2: rotation ----
$p40_reset = function () {
    $GLOBALS['transients'] = ['sgap_openrouter_free_models' => ['m/one:free', 'm/two:free', 'm/three:free', 'openrouter/free'],
        'sgap_openrouter_free_caps' => []];   // 7.123.1: a current catalog is always cached with its capabilities
    $GLOBALS['http_calls'] = [];
};
$p40_body = ['model' => 'ignored', 'max_tokens' => 500, 'messages' => [['role' => 'user', 'content' => 'hi']]];
$p40_sent = fn(int $i) => json_decode((string) ($GLOBALS['http_calls'][$i][1]['body'] ?? '{}'), true)['model'] ?? '';

$p40_reset();
$GLOBALS['http_queue'] = [$p40_ok('m/one:free'), $p40_ok('m/two:free')];
SGAP_OpenRouter::chat($p40_body);
SGAP_OpenRouter::chat($p40_body);
check('7.114 openrouter: each call starts at the next model',
    $p40_sent(0) !== '' && $p40_sent(1) !== '' && $p40_sent(0) !== $p40_sent(1)
    && str_starts_with((string) $GLOBALS['http_calls'][0][0], 'https://openrouter.ai/api/v1/chat/completions'), [$p40_sent(0), $p40_sent(1)]);
check('7.114 openrouter: the request carries the key, the site and no redirects',
    ($GLOBALS['http_calls'][0][1]['headers']['Authorization'] ?? '') === 'Bearer sk-or-v1-fixture'
    && ($GLOBALS['http_calls'][0][1]['redirection'] ?? 1) === 0 && isset($GLOBALS['http_calls'][0][1]['headers']['X-Title']));

$p40_reset();
$GLOBALS['http_queue'] = [sgap_http(429, ['error' => ['message' => 'Rate limited']]), $p40_ok('m/two:free')];
$p40_r = SGAP_OpenRouter::chat($p40_body);
$p40_cool = $GLOBALS['transients']['sgap_openrouter_cooldown'] ?? [];
check('7.114 openrouter: 429 puts the model in cooldown and the next one answers',
    is_array($p40_r) && count($GLOBALS['http_calls']) === 2 && isset($p40_cool[$p40_sent(0)]) && $p40_sent(0) !== $p40_sent(1), [$p40_r, $p40_cool]);

$p40_reset();
$GLOBALS['http_queue'] = [sgap_http(400, ['error' => ['message' => 'response_format is not supported']]), $p40_ok('m/two:free')];
check('7.114 openrouter: a model that refuses response_format is skipped, not the whole call',
    is_array(SGAP_OpenRouter::chat($p40_body + ['response_format' => ['type' => 'json_object']])) && count($GLOBALS['http_calls']) === 2);

$p40_reset();
$GLOBALS['http_queue'] = [sgap_http(401, ['error' => ['message' => 'No auth credentials found']]), $p40_ok('m/two:free')];
$p40_r = SGAP_OpenRouter::chat($p40_body);
check('7.114 openrouter: a refused key (401) stops at once and counts as a refused key',
    is_wp_error($p40_r) && count($GLOBALS['http_calls']) === 1 && SGAP_Generator::key_refused($p40_r), $p40_r);

$p40_reset();
$GLOBALS['transients']['sgap_openrouter_cooldown'] = array_fill_keys(['m/one:free', 'm/two:free', 'm/three:free', 'openrouter/free'], time() + 600);
$p40_r = SGAP_OpenRouter::chat($p40_body);
check('7.114 openrouter: all cooling = no call', is_wp_error($p40_r) && $GLOBALS['http_calls'] === [], $p40_r);

$p40_reset();
$GLOBALS['transients']['sgap_openrouter_free_models'] = ['m/1:free', 'm/2:free', 'm/3:free', 'm/4:free', 'm/5:free', 'openrouter/free'];
$GLOBALS['http_queue'] = array_fill(0, 6, sgap_http(503, ['error' => ['message' => 'busy']]));
$p40_r = SGAP_OpenRouter::chat($p40_body);
// 7.123.5: the limit of four is per round; the two models left over are tried in the second round, none twice.
check('7.114 openrouter: at most four models per round (7.123.5: the rest in a second round, none twice)',
    is_wp_error($p40_r) && count($GLOBALS['http_calls']) === 6
    && count(array_unique(array_map($p40_sent, array_keys($GLOBALS['http_calls'])))) === 6);

// ---- Task 3: SGAP_AI uses the rotation ----
$p40_reset();
update_option('sgap_mwapi_api_key', 'mw-fixture');
update_option('sgap_mwapi_model', 'vendor/model');
unset($GLOBALS['opts']['sgap_ai_text_provider']);
$GLOBALS['http_queue'] = [$p40_ok('m/one:free', '{"answer": "ok"}')];
$p40_j = SGAP_AI::json_call('sys', 'prompt', ['type' => 'object']);
check('7.114 openrouter: with a key, json_call() goes to the free rotation and not to MWAPI',
    SGAP_AI::provider() === 'openrouter' && SGAP_AI::provider_name() === 'OpenRouter' && ($p40_j['answer'] ?? '') === 'ok'
    && count($GLOBALS['http_calls']) === 1 && str_contains((string) $GLOBALS['http_calls'][0][0], 'openrouter.ai'), $p40_j);

$p40_reset();
update_option('sgap_ai_text_provider', 'mwapi');
$GLOBALS['http_queue'] = [$p40_ok('vendor/model', '{"answer": "mw"}')];
$p40_j = SGAP_AI::json_call('sys', 'prompt', ['type' => 'object']);
check('7.114 openrouter: choosing MWAPI under Settings → AI keeps the MWAPI path',
    SGAP_AI::provider() === 'mwapi' && ($p40_j['answer'] ?? '') === 'mw' && str_contains((string) $GLOBALS['http_calls'][0][0], 'api.mwapi.dev'));
check('7.114 openrouter: the choice is a setting with exactly two values, on the AI tab',
    array_keys(SGAP_Settings::CHOICE_KEYS['ai_text_provider'] ?? []) === ['openrouter_free', 'mwapi']
    && in_array('ai_text_provider', SGAP_Setup::TABS['ai'][2], true));
update_option('sgap_ai_text_provider', 'openrouter_free');
check('7.114 openrouter: a refused OpenRouter key names OpenRouter in the stop line',
    str_contains(SGAP_Generator::key_stop_message('2'), 'openrouter.ai/keys'));

// ---- P45 (7.118.0): the AI key test follows the provider ----
// Measured live 10/12 on steamgears.eu: provider openrouter, but key_test.ai said "MWAPI refused the key (HTTP 401)".
$p40_reset();
update_option('sgap_ai_text_provider', 'openrouter_free');
$GLOBALS['http_queue'] = [sgap_http(200, ['data' => ['label' => 'sk-or-v1-fix...', 'limit' => null, 'usage' => 0, 'is_free_tier' => true]])];
$p45 = SGAP_KeyCheck::check_ai();
check('7.118 keycheck: with OpenRouter as provider the AI key test asks OpenRouter /key, not MWAPI',
    ($p45['ok'] ?? null) === true && count($GLOBALS['http_calls']) === 1
    && ($GLOBALS['http_calls'][0][0] ?? '') === 'https://openrouter.ai/api/v1/key'
    && str_contains((string) ($p45['message'] ?? ''), 'OpenRouter'), [$p45, $GLOBALS['http_calls']]);
check('7.118 keycheck: the OpenRouter key test sends the key, no redirects',
    ($GLOBALS['http_calls'][0][1]['headers']['Authorization'] ?? '') === 'Bearer sk-or-v1-fixture'
    && ($GLOBALS['http_calls'][0][1]['redirection'] ?? 1) === 0);
$p40_reset();
$GLOBALS['http_queue'] = [sgap_http(401, ['error' => ['message' => 'No auth credentials found']])];
$p45 = SGAP_KeyCheck::check_ai();
check('7.118 keycheck: a refused OpenRouter key names OpenRouter and openrouter.ai/keys',
    ($p45['ok'] ?? null) === false && str_contains((string) $p45['message'], 'OpenRouter refused the key (HTTP 401)')
    && str_contains((string) $p45['message'], 'openrouter.ai/keys') && !str_contains((string) $p45['message'], 'MWAPI'), $p45);
$p40_reset();
$GLOBALS['http_queue'] = [];
$p45 = SGAP_KeyCheck::check_ai();
check('7.118 keycheck: an unreachable OpenRouter is "could not check", not a refused key',
    ($p45['ok'] ?? null) === false && str_contains((string) $p45['message'], 'Could not check the OpenRouter key'), $p45);
$p40_reset();
update_option('sgap_ai_text_provider', 'mwapi');
$GLOBALS['http_queue'] = [sgap_http(401, ['message' => 'Missing Authentication header'])];
$p45 = SGAP_KeyCheck::check_ai();
check('7.118 keycheck: with MWAPI chosen the AI key test still asks MWAPI',
    ($p45['ok'] ?? null) === false && str_contains((string) $p45['message'], 'MWAPI refused the key')
    && str_contains((string) ($GLOBALS['http_calls'][0][0] ?? ''), 'api.mwapi.dev'), $p45);
update_option('sgap_ai_text_provider', 'openrouter_free');
check('7.118 keycheck: saving the OpenRouter key or the provider choice triggers a new key test',
    in_array('openrouter_api_key', SGAP_KeyCheck::WATCH, true) && in_array('ai_text_provider', SGAP_KeyCheck::WATCH, true));

// ---- 7.118.1: inline Last test pill on OpenRouter card and no false badge on ok === null ----
check('7.118.1 keys: OpenRouter card registers inline test slot',
    (SGAP_Keys::PROVIDERS['openrouter']['test'] ?? '') === 'openrouter');

$p45_card = static function (string $heading): string {
    ob_start();
    SGAP_Keys::panel();
    $html = (string) ob_get_clean();
    foreach (preg_split('/(?=<section class="sgap-keycard\b)/', $html) ?: [] as $chunk) {
        if (str_contains($chunk, '<h3>' . $heading . '</h3>')) {
            return $chunk;
        }
    }
    return '';
};

unset($GLOBALS['opts']['sgap_openrouter_api_key'], $GLOBALS['opts']['sgap_mwapi_api_key'], $GLOBALS['opts']['sgap_publer_api_key'], $GLOBALS['opts'][SGAP_KeyCheck::RESULT]);
update_option('sgap_publish_mode', 'rss');
$p40_reset();
$GLOBALS['http_queue'] = [];
$p45_run = SGAP_KeyCheck::run();
$p45_or_empty = $p45_card('OpenRouter (free models)');
$p45_mw_empty = $p45_card('MWAPI');
check('7.118.1 keys: without an OpenRouter key run() sets ok=null with 0 HTTP calls and no Last test ✗ pill',
    array_key_exists('openrouter', $p45_run) && $p45_run['openrouter']['ok'] === null
    && $p45_run['mwapi']['ok'] === null && $p45_run['publer']['ok'] === null
    && $GLOBALS['http_calls'] === []
    && $p45_or_empty !== '' && !str_contains($p45_or_empty, 'sgap-key-test') && !str_contains($p45_or_empty, 'Last test')
    && $p45_mw_empty !== '' && !str_contains($p45_mw_empty, 'sgap-key-test') && !str_contains($p45_mw_empty, 'Last test'),
    [$p45_run, $GLOBALS['http_calls']]);

update_option('sgap_openrouter_api_key', 'sk-or-v1-fixture');
update_option('sgap_ai_text_provider', 'openrouter_free');
$p40_reset();
$GLOBALS['http_queue'] = [sgap_http(200, ['data' => ['label' => 'sk-or-v1-fix...', 'limit' => 10, 'usage' => 2.5, 'is_free_tier' => true]])];
$p45_run = SGAP_KeyCheck::run();
$p45_or_ok = $p45_card('OpenRouter (free models)');
$p45_mw_none = $p45_card('MWAPI');
check('7.118.1 keys: saved OpenRouter key (200) calls /api/v1/key once, populates openrouter, and renders Last test ✓',
    count($GLOBALS['http_calls']) === 1
    && ($GLOBALS['http_calls'][0][0] ?? '') === 'https://openrouter.ai/api/v1/key'
    && ($p45_run['openrouter'] ?? null) === ($p45_run['ai'] ?? null)
    && ($p45_run['openrouter']['ok'] ?? null) === true
    && str_contains($p45_or_ok, 'sgap-key-test') && str_contains($p45_or_ok, 'Last test ✓')
    && str_contains($p45_or_ok, 'OpenRouter key works')
    && !str_contains($p45_mw_none, 'Last test'),
    [$p45_run, $GLOBALS['http_calls']]);

$p40_reset();
$GLOBALS['http_queue'] = [sgap_http(401, ['error' => ['message' => 'No auth credentials found']])];
$p45_run = SGAP_KeyCheck::run();
$p45_or_bad = $p45_card('OpenRouter (free models)');
check('7.118.1 keys: refused OpenRouter key (401) calls /api/v1/key once and renders Last test ✗',
    count($GLOBALS['http_calls']) === 1
    && ($p45_run['openrouter'] ?? null) === ($p45_run['ai'] ?? null)
    && ($p45_run['openrouter']['ok'] ?? null) === false
    && str_contains($p45_or_bad, 'sgap-key-test') && str_contains($p45_or_bad, 'Last test ✗')
    && str_contains($p45_or_bad, 'OpenRouter refused the key (HTTP 401)'),
    [$p45_run, $GLOBALS['http_calls']]);

update_option('sgap_ai_text_provider', 'mwapi');
update_option('sgap_mwapi_api_key', 'mw-fixture');
update_option('sgap_mwapi_model', 'vendor/model');
$p40_reset();
$GLOBALS['http_queue'] = [
    sgap_http(200, ['data' => [['id' => 'vendor/model']]]),
    sgap_http(200, ['data' => [['id' => 'vendor/model']]]),
    sgap_http(200, ['data' => ['label' => 'sk-or-v1-fix...', 'limit' => null, 'usage' => 0, 'is_free_tier' => true]]),
];
$p45_run = SGAP_KeyCheck::run();
$p45_or_mw_mode = $p45_card('OpenRouter (free models)');
check('7.118.1 keys: when ai_text_provider=mwapi with a saved OpenRouter key, run() tests OpenRouter too and renders Last test ✓',
    count($GLOBALS['http_calls']) === 3
    && ($GLOBALS['http_calls'][2][0] ?? '') === 'https://openrouter.ai/api/v1/key'
    && ($p45_run['ai']['ok'] ?? null) === true
    && ($p45_run['openrouter']['ok'] ?? null) === true
    && str_contains($p45_or_mw_mode, 'Last test ✓'),
    [$p45_run, $GLOBALS['http_calls']]);

// ---- 7.120.5: only models that support what the request needs ----
$GLOBALS['transients'] = [];
$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(200, ['data' => [
    ['id' => 'json/ok:free', 'pricing' => ['prompt' => '0', 'completion' => '0'], 'supported_parameters' => ['max_tokens', 'response_format', 'tools']],
    ['id' => 'tool/only:free', 'pricing' => ['prompt' => '0', 'completion' => '0'], 'supported_parameters' => ['max_tokens', 'tools']],
    ['id' => 'plain/text:free', 'pricing' => ['prompt' => '0', 'completion' => '0'], 'supported_parameters' => ['max_tokens']],
    ['id' => 'unknown/caps:free', 'pricing' => ['prompt' => '0', 'completion' => '0']],
]])];
$p120_all = SGAP_OpenRouter::free_models(true);
$p120_caps = $GLOBALS['transients']['sgap_openrouter_free_caps'] ?? null;
check('7.120.5 openrouter: the catalog keeps each free model\'s supported parameters',
    is_array($p120_caps) && ($p120_caps['tool/only:free'] ?? null) === ['max_tokens', 'tools'] && !isset($p120_caps['unknown/caps:free']), $p120_caps);
$p120_json = SGAP_OpenRouter::suited($p120_all, ['response_format' => ['type' => 'json_object']]);
check('7.120.5 openrouter: a JSON request skips models without response_format, keeps unknown ones and openrouter/free',
    $p120_json === ['json/ok:free', 'unknown/caps:free', 'openrouter/free'], $p120_json);
check('7.120.5 openrouter: a tools request needs tools',
    SGAP_OpenRouter::suited($p120_all, ['tools' => [['type' => 'function']]]) === ['json/ok:free', 'tool/only:free', 'unknown/caps:free', 'openrouter/free']);
check('7.120.5 openrouter: a plain request uses every model',
    SGAP_OpenRouter::suited($p120_all, ['messages' => []]) === $p120_all);
check('7.120.5 openrouter: when no listed model fits, the full list is used as before',
    SGAP_OpenRouter::suited(['tool/only:free', 'openrouter/free'], ['response_format' => ['type' => 'json_object']]) === ['tool/only:free', 'openrouter/free']);
$GLOBALS['transients']['sgap_openrouter_cooldown'] = [];
$p120_sent = [];
for ($i = 0; $i < 4; $i++) {
    $GLOBALS['http_calls'] = [];
    $GLOBALS['http_queue'] = [$p40_ok('x')];
    SGAP_OpenRouter::chat($p40_body + ['response_format' => ['type' => 'json_object']]);
    $p120_sent[] = $p40_sent(0);
}
check('7.120.5 openrouter: JSON calls never go to a tool-call-only or plain model (measured 15/12 on steamgears.eu)',
    !array_intersect($p120_sent, ['tool/only:free', 'plain/text:free']) && in_array('json/ok:free', $p120_sent, true), $p120_sent);
unset($GLOBALS['transients']['sgap_openrouter_free_caps']);
check('7.123.1 openrouter: a catalog without capabilities is fetched once; when that fails it is used unfiltered',
    SGAP_OpenRouter::suited($p120_all, ['response_format' => ['type' => 'json_object']]) === $p120_all);

// ---- 7.123.1: a catalog without capabilities heals itself; "not supported" cools for a day ----
// Measured 17-18/12 2026 on steamgears.eu and photonsleep.com: JSON calls reached scaledown/toolcall:free.
$GLOBALS['transients']['sgap_openrouter_free_models'] = ['tool/only:free', 'json/ok:free', 'openrouter/free'];
unset($GLOBALS['transients']['sgap_openrouter_free_caps']);
$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(200, ['data' => [
    ['id' => 'json/ok:free', 'pricing' => ['prompt' => '0', 'completion' => '0'], 'supported_parameters' => ['response_format']],
    ['id' => 'tool/only:free', 'pricing' => ['prompt' => '0', 'completion' => '0'], 'supported_parameters' => ['tools']],
]])];
$p1231_json = SGAP_OpenRouter::suited(['tool/only:free', 'json/ok:free', 'openrouter/free'], ['response_format' => ['type' => 'json_object']]);
check('7.123.1 openrouter: a JSON call on a catalog without capabilities fetches it once and skips tool-call-only models',
    count($GLOBALS['http_calls']) === 1 && is_array($GLOBALS['transients']['sgap_openrouter_free_caps'] ?? null)
    && $p1231_json === ['json/ok:free', 'openrouter/free'], [$p1231_json, $GLOBALS['http_calls']]);
$GLOBALS['http_calls'] = [];
SGAP_OpenRouter::suited(['tool/only:free', 'json/ok:free', 'openrouter/free'], ['response_format' => ['type' => 'json_object']]);
check('7.123.1 openrouter: with capabilities cached the catalog is not fetched again', $GLOBALS['http_calls'] === []);
$GLOBALS['transients']['sgap_openrouter_cooldown'] = [];
$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [
    sgap_http(400, ['error' => ['message' => 'response_format is not supported by the toolcall model', 'code' => 400]]),
    sgap_http(502, ['error' => ['message' => 'Provider returned error', 'code' => 502]]),
];
update_option('sgap_openrouter_next', 0);
SGAP_OpenRouter::chat($p40_body, 5);
$p1231_cool = $GLOBALS['transients']['sgap_openrouter_cooldown'] ?? [];
$p1231_first = $p40_sent(0);
$p1231_second = $p40_sent(1);
check('7.123.1 openrouter: "not supported" keeps the model out for a day, other errors for 10 minutes',
    isset($p1231_cool[$p1231_first], $p1231_cool[$p1231_second])
    && $p1231_cool[$p1231_first] - time() > 23 * HOUR_IN_SECONDS
    && $p1231_cool[$p1231_second] - time() <= 600, [$p1231_cool, $p1231_first, $p1231_second]);

// ---- 7.123.3: a call with one ready model still gets two attempts ----
$p1233_models = ['m/a:free', 'm/b:free', 'm/c:free', 'm/d:free'];
$GLOBALS['transients']['sgap_openrouter_cooldown'] = ['m/a:free' => time() + 500, 'm/b:free' => time() + 100, 'm/c:free' => time() + 300];
update_option('sgap_openrouter_next', 0);
$p1233 = SGAP_OpenRouter::pick($p1233_models);
check('7.123.3 openrouter: one ready model borrows the soonest-expiring cooled one (2 attempts, not 1)',
    $p1233 === ['m/d:free', 'm/b:free'], $p1233);
$GLOBALS['transients']['sgap_openrouter_cooldown'] = ['m/a:free' => time() + DAY_IN_SECONDS, 'm/b:free' => time() + DAY_IN_SECONDS, 'm/c:free' => time() + DAY_IN_SECONDS];
update_option('sgap_openrouter_next', 0);
check('7.123.3 openrouter: day-long cooldowns ("not supported") are never borrowed',
    SGAP_OpenRouter::pick($p1233_models) === ['m/d:free']);
$GLOBALS['transients']['sgap_openrouter_cooldown'] = [];
update_option('sgap_openrouter_next', 0);
check('7.123.3 openrouter: with nothing cooling the call still gets MAX_TRIES models',
    count(SGAP_OpenRouter::pick(['m/a:free', 'm/b:free', 'm/c:free', 'm/d:free', 'm/e:free'])) === SGAP_OpenRouter::MAX_TRIES);

// ---- 7.123.4: a model that answers nothing rests an hour, a busy one 10 minutes ----
// Measured 23/12 and 25/12 2026 on steamgears.eu: "last liquid/lfm-3-1.7b:free: gave an empty answer" in two runs.
$GLOBALS['transients']['sgap_openrouter_cooldown'] = [];
$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [$p40_ok('x', ''), sgap_http(502, ['error' => ['message' => 'Provider returned error', 'code' => 502]]), $p40_ok('x')];
update_option('sgap_openrouter_next', 0);
SGAP_OpenRouter::chat($p40_body, 5);
$p1234_cool = $GLOBALS['transients']['sgap_openrouter_cooldown'] ?? [];
$p1234_first = $p40_sent(0);
$p1234_second = $p40_sent(1);
check('7.123.4 openrouter: an empty answer cools the model for an hour, another error for 10 minutes',
    isset($p1234_cool[$p1234_first], $p1234_cool[$p1234_second])
    && $p1234_cool[$p1234_first] - time() > 55 * MINUTE_IN_SECONDS
    && $p1234_cool[$p1234_first] - time() <= HOUR_IN_SECONDS
    && $p1234_cool[$p1234_second] - time() <= 600, [$p1234_cool, $p1234_first, $p1234_second]);
$GLOBALS['transients']['sgap_openrouter_cooldown'] = [$p1234_first => time() + HOUR_IN_SECONDS];
update_option('sgap_openrouter_next', 0);
check('7.123.4 openrouter: a model resting for an hour is not borrowed to reach two attempts',
    !in_array($p1234_first, SGAP_OpenRouter::pick([$p1234_first, 'm/other:free']), true));

// ---- 7.123.5: a second round when the first four free models all fail fast ----
// Measured 27/12 2026 on steamgears.eu: 4 of 4 sources failed ("4 free models tried ... temporarily rate-limited upstream",
// "3 free models tried ... empty answer") and the run wrote 0 drafts, although the catalog had 15 free models.
$p1235_reset = function () {
    $GLOBALS['transients'] = ['sgap_openrouter_free_models' => ['m/a:free', 'm/b:free', 'm/c:free', 'm/d:free', 'm/e:free', 'm/f:free', 'm/g:free', 'm/h:free', 'm/i:free', 'openrouter/free'],
        'sgap_openrouter_free_caps' => [], 'sgap_openrouter_cooldown' => []];
    $GLOBALS['http_calls'] = [];
    update_option('sgap_openrouter_next', 0);
};
$p1235_bad = fn() => sgap_http(429, ['error' => ['message' => 'Provider returned error', 'code' => 429]]);
$p1235_reset();
$GLOBALS['http_queue'] = [$p1235_bad(), $p1235_bad(), $p1235_bad(), $p1235_bad(), $p40_ok('m/e:free', 'hello')];
$p1235_res = SGAP_OpenRouter::chat($p40_body, 5);
$p1235_seen = array_map(fn($i) => $p40_sent($i), array_keys($GLOBALS['http_calls']));
check('7.123.5 openrouter: when the first four models fail, a second round of other models answers',
    !is_wp_error($p1235_res) && count($GLOBALS['http_calls']) === 5 && count(array_unique($p1235_seen)) === 5, [$p1235_seen, is_wp_error($p1235_res) ? $p1235_res->get_error_message() : 'ok']);

$p1235_reset();
$GLOBALS['http_queue'] = array_fill(0, 12, $p1235_bad());
$p1235_res = SGAP_OpenRouter::chat($p40_body, 5);
check('7.123.5 openrouter: at most two rounds (2 x MAX_TRIES calls), then the error names every model tried',
    is_wp_error($p1235_res) && count($GLOBALS['http_calls']) === 2 * SGAP_OpenRouter::MAX_TRIES
    && str_contains($p1235_res->get_error_message(), (2 * SGAP_OpenRouter::MAX_TRIES) . ' free models tried'),
    [count($GLOBALS['http_calls']), is_wp_error($p1235_res) ? $p1235_res->get_error_message() : 'ok']);

$p1235_reset();
$GLOBALS['http_queue'] = [sgap_http(401, ['error' => ['message' => 'No auth', 'code' => 401]]), $p40_ok('m/b:free')];
$p1235_res = SGAP_OpenRouter::chat($p40_body, 5);
check('7.123.5 openrouter: a refused key still stops at once (no second round)',
    is_wp_error($p1235_res) && count($GLOBALS['http_calls']) === 1);

$p1235_reset();
$GLOBALS['http_queue'] = [$p40_ok('m/a:free', 'first try')];
SGAP_OpenRouter::chat($p40_body, 5);
check('7.123.5 openrouter: a call that answers at once still makes exactly one request',
    count($GLOBALS['http_calls']) === 1);

// ---- 7.123.7: models that declare under 3B parameters are left out ----
$p1237_all = ['liquid/lfm-3-1.7b:free', 'google/gemma-4-31b-it:free', 'meta/llama-3.2-1b-instruct:free', 'z-ai/glm-latest:free', 'nvidia/nemotron-3-nano-30b-a3b:free', 'x/tiny-0.5b:free', 'openrouter/free'];
check('7.123.7 openrouter: models declaring under 3B parameters are dropped, unknown sizes and big ones kept',
    SGAP_OpenRouter::sized($p1237_all) === ['google/gemma-4-31b-it:free', 'z-ai/glm-latest:free', 'nvidia/nemotron-3-nano-30b-a3b:free', 'openrouter/free'], SGAP_OpenRouter::sized($p1237_all));
check('7.123.7 openrouter: the size in the provider part of the id does not count (only the model name)',
    SGAP_OpenRouter::sized(['liquid-1b/model:free', 'm/two:free']) === ['liquid-1b/model:free', 'm/two:free']);
check('7.123.7 openrouter: when only small models are left, the list is used as before',
    SGAP_OpenRouter::sized(['liquid/lfm-3-1.7b:free', 'openrouter/free']) === ['liquid/lfm-3-1.7b:free', 'openrouter/free']);
check('7.123.7 openrouter: suited() applies the size filter even for a plain request',
    SGAP_OpenRouter::suited($p1237_all, ['messages' => []]) === ['google/gemma-4-31b-it:free', 'z-ai/glm-latest:free', 'nvidia/nemotron-3-nano-30b-a3b:free', 'openrouter/free']);
$p40_reset();
$GLOBALS['transients']['sgap_openrouter_free_models'] = ['liquid/lfm-3-1.7b:free', 'm/one:free', 'm/two:free', 'openrouter/free'];
$GLOBALS['opts']['sgap_openrouter_next'] = 0;
$GLOBALS['http_queue'] = [$p40_ok('m/one:free'), $p40_ok('m/two:free')];
SGAP_OpenRouter::chat($p40_body);
check('7.123.7 openrouter: a chat call never sends a request to the 1.7B model', !str_contains(json_encode($GLOBALS['http_calls']), 'lfm-3-1.7b'), $p40_sent(0));

[$GLOBALS['opts'], $GLOBALS['http_queue'], $GLOBALS['transients'], $GLOBALS['transient_store']] = $p40_saved;
$GLOBALS['http_calls'] = [];
// ---- 7.120.6: say which provider and how many models failed ----
// Measured 15/12 2026 on brygguiden.dk: 0 of 2 articles, both only "OpenRouter: Provider returned error".
$p406_key = $GLOBALS['opts']['sgap_openrouter_api_key'] ?? null;
update_option('sgap_openrouter_api_key', 'sk-or-v1-fixture');
$p406_upstream = fn(string $raw) => sgap_http(502, ['error' => ['message' => 'Provider returned error', 'code' => 502,
    'metadata' => ['provider_name' => 'Chutes', 'raw' => $raw]]]);
$p406_d = SGAP_AI::decode($p406_upstream('{"error":{"message":"model overloaded, try later"}}'), 'OpenRouter');
check('7.120.6 openrouter: "Provider returned error" names the provider and its own message',
    is_wp_error($p406_d) && $p406_d->get_error_message() === 'OpenRouter: Provider returned error (Chutes: model overloaded, try later)', $p406_d);
check('7.120.6 openrouter: the provider text is stripped of tags and cut to 160 characters',
    SGAP_AI::provider_detail(['raw' => '<b>' . str_repeat('x', 300) . "</b>\n"]) === str_repeat('x', 159) . '…'
    && SGAP_AI::provider_detail(null) === '' && SGAP_AI::provider_detail(['provider_name' => '', 'raw' => '']) === '');
check('7.120.6 openrouter: an error without metadata reads as before',
    SGAP_AI::decode(sgap_http(429, ['error' => ['message' => 'Rate limited']]), 'OpenRouter')->get_error_message() === 'OpenRouter: Rate limited');

$p40_reset();
$GLOBALS['http_queue'] = [$p406_upstream('boom'), $p406_upstream('boom'), $p406_upstream('busy'), $p406_upstream('busy')];
$p406_r = SGAP_OpenRouter::chat($p40_body);
check('7.120.6 openrouter: when every model fails, the error says how many were tried and which failed last',
    is_wp_error($p406_r) && count($GLOBALS['http_calls']) === 4
    && str_starts_with($p406_r->get_error_message(), 'OpenRouter: 4 free models tried, last ' . $p40_sent(3) . ': Provider returned error (Chutes: busy)')
    && ($p406_r->get_error_data()['status'] ?? 0) === 502 && $p406_r->get_error_code() === 'sgap_ai_http', $p406_r);

$p40_reset();
$GLOBALS['transients']['sgap_openrouter_free_models'] = ['m/one:free'];
$GLOBALS['http_queue'] = [$p40_ok('m/one:free', '')];
$p406_r = SGAP_OpenRouter::chat($p40_body);
check('7.120.6 openrouter: an empty answer names the model once',
    is_wp_error($p406_r) && $p406_r->get_error_message() === 'OpenRouter: 1 free model tried, last m/one:free: gave an empty answer', $p406_r);

$p40_reset();
$GLOBALS['transients']['sgap_openrouter_free_models'] = ['m/one:free'];
$GLOBALS['http_queue'] = [sgap_http(402, ['error' => ['message' => 'This request requires more credits, or fewer max_tokens. You requested up to 4000 tokens, but can only afford 623.']])];
$p406_r = SGAP_OpenRouter::chat($p40_body);
check('7.120.6 openrouter: the credit text survives the summary, so the credit stop still sees it',
    is_wp_error($p406_r) && (bool) preg_match('/can only afford (\d+)/i', $p406_r->get_error_message())
    && (bool) preg_match('/requires more credits/i', $p406_r->get_error_message()), $p406_r);

if ($p406_key === null) {
    unset($GLOBALS['opts']['sgap_openrouter_api_key']);
} else {
    $GLOBALS['opts']['sgap_openrouter_api_key'] = $p406_key;
}

check('7.114 openrouter: the module is loaded by the plugin', str_contains(file_get_contents(__DIR__.'/../steamgears-autopilot/steamgears-autopilot.php'), "require_once __DIR__ . '/includes/openrouter-free.php';") && class_exists('SGAP_OpenRouter'));
