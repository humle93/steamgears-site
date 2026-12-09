<?php
/**
 * P42 (7.115.1): new-post promotion (SGAP_Auto::promote_new) stops at the first refused key or
 * credit refusal, like the daily run does since P31/P38. Before, each of up to 5 new posts sent one
 * more call that was refused the same way. Required from smoke.php after key-stop.php ($p31_page is there).
 */

$p42_saved = [$GLOBALS['opts'], $GLOBALS['http_queue'] ?? [], $GLOBALS['postmeta'] ?? [], $GLOBALS['single_events'] ?? [], $GLOBALS['as'] ?? null];
update_option('sgap_ai_model', 'vendor/model');
update_option('sgap_ai_api_key', 'sk-or-v1-fixture');
update_option('sgap_channels', 'facebook,instagram,pinterest');
update_option('sgap_autopilot_enabled', '1');
update_option('sgap_auto_seo', '0');

$p42_ids = [9801, 9802, 9803, 9804];
foreach ($p42_ids as $p42_n => $p42_id) {
    $p42_p = $p31_page($p42_id, 'New ' . $p42_n);
    $p42_p->post_status = 'publish';
}
update_option('sgap_new_content', $p42_ids);
$GLOBALS['http_calls'] = [];
$GLOBALS['single_events'] = [];
$GLOBALS['as'] = ['next' => false, 'single' => []];
$GLOBALS['http_queue'] = array_fill(0, 4, sgap_http(401, ['error' => ['message' => 'Invalid API key']]));
$p42_r = SGAP_Auto::promote_new();
check('7.115.1 new posts: four new posts and a refused key = one call, not four',
    count($GLOBALS['http_calls']) === 1 && $p42_r['sources'] === 1 && ($p42_r['stop_reason'] ?? '') === 'key', $p42_r);
check('7.115.1 new posts: the report says the 4 posts wait and to paste a new key',
    ($p42_r['credit_stop'] ?? 0) === 4 && str_contains((string) end($p42_r['errors']), '4 more page(s) wait')
    && str_contains((string) end($p42_r['errors']), 'refused the AI key'), $p42_r);
check('7.115.1 new posts: the waiting posts stay on the list, the refused one first',
    array_values((array) get_option('sgap_new_content', [])) === $p42_ids, get_option('sgap_new_content'));
check('7.115.1 new posts: a retry is scheduled, so they do not wait for the next publish',
    in_array(SGAP_Auto::NEW_CONTENT_CRON, array_merge(array_map(fn($e) => $e[0] ?? '', (array) $GLOBALS['single_events']), array_map(fn($e) => $e[1] ?? '', (array) ($GLOBALS['as']['single'] ?? []))), true), $GLOBALS['as']);
check('7.115.1 new posts: no post got the cooldown',
    empty($GLOBALS['postmeta'][9801][SGAP_Generator::META]) && empty($GLOBALS['postmeta'][9802][SGAP_Generator::META]));

// Codex P2 on #82: run by Action Scheduler, as_next_scheduled_action() is `true` for the action
// that is running right now. That is not a retry, so one must still be scheduled.
update_option('sgap_new_content', [9801, 9802]);
$GLOBALS['as'] = ['next' => true, 'single' => []];
$GLOBALS['http_queue'] = [sgap_http(401, ['error' => ['message' => 'Invalid API key']])];
SGAP_Auto::promote_new();
check('7.115.1 new posts: the running action itself does not count as a scheduled retry',
    count($GLOBALS['as']['single']) === 1 && ($GLOBALS['as']['single'][0][1] ?? '') === SGAP_Auto::NEW_CONTENT_CRON, $GLOBALS['as']);
update_option('sgap_new_content', [9801, 9802]);
$GLOBALS['as'] = ['next' => time() + 3600, 'single' => []];
$GLOBALS['http_queue'] = [sgap_http(401, ['error' => ['message' => 'Invalid API key']])];
SGAP_Auto::promote_new();
check('7.115.1 new posts: a retry already waiting later is not doubled',
    $GLOBALS['as']['single'] === [], $GLOBALS['as']);

$GLOBALS['http_calls'] = [];
update_option('sgap_new_content', [9801, 9802]);
$GLOBALS['http_queue'] = [sgap_http(500, ['error' => ['message' => 'Upstream down']]), sgap_http(500, ['error' => ['message' => 'Upstream down']])];
$p42_r2 = SGAP_Auto::promote_new();
check('7.115.1 new posts: other errors still try the next post and do not stop',
    count($GLOBALS['http_calls']) === 2 && $p42_r2['sources'] === 2 && !isset($p42_r2['credit_stop']), $p42_r2);

foreach ($p42_ids as $p42_id) {
    unset($GLOBALS['post_by_id'][$p42_id]);
}
[$GLOBALS['opts'], $GLOBALS['http_queue'], $GLOBALS['postmeta'], $GLOBALS['single_events'], $p42_as] = $p42_saved;
if ($p42_as === null) { unset($GLOBALS['as']); } else { $GLOBALS['as'] = $p42_as; }
$GLOBALS['http_calls'] = [];
