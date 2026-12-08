<?php
/**
 * P38 (7.112.0): a generation run stops at the first refused AI key (HTTP 401/403), like P31 does
 * for credit. Measured live 8/12 2026: steamgears.eu sent 3 calls and brygguiden.dk 2 in one run,
 * each answered "MWAPI: HTTP 401". Required from smoke.php (stubs, check() and $p31_pages are there).
 */

$p37_saved = [$GLOBALS['opts'], $GLOBALS['http_queue'] ?? [], $GLOBALS['postmeta'] ?? []];
update_option('sgap_ai_model', 'vendor/model');
update_option('sgap_ai_api_key', 'sk-or-v1-fixture');

$p37_http = fn(int $status, string $msg = '') => new WP_Error('sgap_ai_http', 'MWAPI: ' . ($msg !== '' ? $msg : 'HTTP ' . $status), ['status' => $status]);
check('7.112.0 key: HTTP 401 and 403 from the AI count as a refused key',
    SGAP_Generator::key_refused($p37_http(401)) && SGAP_Generator::key_refused($p37_http(403, 'Forbidden'))
    && SGAP_Generator::stop_reason($p37_http(401)) === 'key');
check('7.112.0 key: other statuses, other error codes and an answer do not stop the run',
    !SGAP_Generator::key_refused($p37_http(500)) && !SGAP_Generator::key_refused($p37_http(429))
    && !SGAP_Generator::key_refused(new WP_Error('sgap_ai_key', 'Add your key', ['status' => 401]))
    && !SGAP_Generator::key_refused(['posts' => []]) && SGAP_Generator::stop_reason($p37_http(500)) === '');
check('7.112.0 key: a credit refusal still reads as credit, not key',
    SGAP_Generator::stop_reason(new WP_Error('sgap_ai_http', 'MWAPI: Insufficient credits', ['status' => 402])) === 'credit');

$p37_pages = [$p31_page(9701, 'Key one'), $p31_page(9702, 'Key two'), $p31_page(9703, 'Key three'), $p31_page(9704, 'Key four')];
$p37_pages[0]->post_status = 'publish';
$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = array_fill(0, 4, sgap_http(401, ['error' => ['message' => 'Invalid API key']]));
$p37_report = ['sources' => 0, 'drafts' => 0, 'queued' => 0, 'errors' => []];
SGAP_Generator::write_pages($p37_pages, ['facebook', 'instagram', 'pinterest'], false, $p37_report);
check('7.112.0 key: four pages and a refused key = one call to MWAPI, not four',
    count($GLOBALS['http_calls']) === 1 && $p37_report['sources'] === 1 && ($p37_report['stop_reason'] ?? '') === 'key', $p37_report);
check('7.112.0 key: the report says how many pages wait and to paste a new key, not to add credit',
    ($p37_report['credit_stop'] ?? 0) === 3 && count($p37_report['errors']) === 2
    && str_contains($p37_report['errors'][1], '3 more page(s) wait') && str_contains($p37_report['errors'][1], 'api.mwapi.dev/keys')
    && !str_contains($p37_report['errors'][1], 'Add credit'), $p37_report);
check('7.112.0 key: no page got the cooldown, so the next run picks them again',
    empty($GLOBALS['postmeta'][9701][SGAP_Generator::META]) && empty($GLOBALS['postmeta'][9702][SGAP_Generator::META]));

$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(401, ['error' => ['message' => 'Invalid API key']])];
$p37_j = $p31_ajax(9701);
check('7.112.0 key: the dashboard page call stops the batch with the key text',
    $p37_j && $p37_j->ok && ($p37_j->payload['stop'] ?? false) === true
    && str_contains((string) ($p37_j->payload['stop_text'] ?? ''), '{n} more page(s) wait')
    && str_contains((string) ($p37_j->payload['stop_text'] ?? ''), 'refused the AI key'), $p37_j ? $p37_j->payload : null);

foreach ([9701, 9702, 9703, 9704] as $p37_id) {
    unset($GLOBALS['post_by_id'][$p37_id]);
}
[$GLOBALS['opts'], $GLOBALS['http_queue'], $GLOBALS['postmeta']] = $p37_saved;
$GLOBALS['http_calls'] = [];
