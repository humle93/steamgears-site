<?php
/**
 * P31 (7.102.3): a generation run stops at the first MWAPI credit refusal instead of sending
 * the same refused call for every picked page. Measured live 28/11: 4 pages, each 3 600 tokens
 * asked and 623 affordable, 4 refused calls. Required from smoke.php (stubs and check() are there).
 */

$p31_saved = [$GLOBALS['opts'], $GLOBALS['http_queue'] ?? [], $GLOBALS['postmeta'] ?? []];
update_option('sgap_ai_model', 'vendor/model');
update_option('sgap_ai_api_key', 'sk-or-v1-fixture');

$p31_msg = 'This request requires more credits, or fewer max_tokens. You requested up to 3600 tokens, but can only afford 623. To increase, visit https://mwapi.dev/keys/x and adjust the key\'s monthly limit';
$p31_err = fn($m) => new WP_Error('sgap_ai', 'MWAPI: ' . $m, ['status' => 402]);

check('7.102.3 credit: the live refusal (623 affordable) counts as out of credit',
    SGAP_Generator::out_of_credit($p31_err($p31_msg)) && SGAP_Generator::out_of_credit($p31_err('Insufficient credits')));
check('7.102.3 credit: other errors, and an answer, do not stop the run',
    !SGAP_Generator::out_of_credit($p31_err('The model answer contained no usable posts.'))
    && !SGAP_Generator::out_of_credit($p31_err('Rate limit exceeded')) && !SGAP_Generator::out_of_credit(['posts' => []]));

$p31_page = function (int $id, string $title): WP_Post {
    $p = new WP_Post();
    $p->ID = $id;
    $p->post_title = $title;
    $p->post_type = 'post';
    $p->post_content = 'Brass gears and steam.';
    $p->post_excerpt = '';
    $GLOBALS['post_by_id'][$id] = $p;
    return $p;
};
$p31_pages = [$p31_page(9601, 'Page one'), $p31_page(9602, 'Page two'), $p31_page(9603, 'Page three'), $p31_page(9604, 'Page four')];

$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = array_fill(0, 4, sgap_http(402, ['error' => ['message' => $p31_msg]]));
$p31_report = ['sources' => 0, 'drafts' => 0, 'queued' => 0, 'errors' => []];
SGAP_Generator::write_pages($p31_pages, ['facebook', 'instagram', 'pinterest'], false, $p31_report);
check('7.102.3 credit: four pages and no credit = one call to MWAPI, not four',
    count($GLOBALS['http_calls']) === 1 && $p31_report['sources'] === 1, $p31_report);
check('7.102.3 credit: the report says how many pages wait and where to top up',
    ($p31_report['credit_stop'] ?? 0) === 3 && count($p31_report['errors']) === 2
    && str_contains($p31_report['errors'][0], 'Page one: MWAPI:') && str_contains($p31_report['errors'][1], '3 more page(s) wait')
    && str_contains($p31_report['errors'][1], 'Add credit to the MWAPI key'));
check('7.102.3 credit: no page got the cooldown, so the next run picks them again',
    empty($GLOBALS['postmeta'][9601][SGAP_Generator::META]) && empty($GLOBALS['postmeta'][9604][SGAP_Generator::META]));

$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(500, ['error' => ['message' => 'Upstream error']]), sgap_http(500, ['error' => ['message' => 'Upstream error']])];
$p31_report = ['sources' => 0, 'drafts' => 0, 'queued' => 0, 'errors' => []];
SGAP_Generator::write_pages([$p31_pages[0], $p31_pages[1]], ['facebook'], false, $p31_report);
check('7.102.3 credit: any other failure still tries the next page',
    $p31_report['sources'] === 2 && !isset($p31_report['credit_stop']) && count($p31_report['errors']) === 2, $p31_report);

$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(402, ['error' => ['message' => $p31_msg]])];
$p31_report = ['sources' => 0, 'drafts' => 0, 'queued' => 0, 'errors' => []];
SGAP_Generator::write_pages([$p31_pages[3]], ['facebook'], false, $p31_report);
check('7.102.3 credit: the last page failing on credit adds no "pages wait" line',
    !isset($p31_report['credit_stop']) && count($p31_report['errors']) === 1);
// Codex P2 on #36: the dashboard's "Generate now" calls sgap_gen_one page by page, so it must stop too.
if (!class_exists('P31_Json')) { class P31_Json extends Exception { public $payload; public $ok; function __construct($ok, $p) { parent::__construct('json'); $this->ok = $ok; $this->payload = $p; } } }
if (!function_exists('wp_send_json_success')) { function wp_send_json_success($d = null) { throw new P31_Json(true, $d); } }
if (!function_exists('wp_send_json_error')) { function wp_send_json_error($d = null, $c = 0) { throw new P31_Json(false, $d); } }
if (!function_exists('check_ajax_referer')) { function check_ajax_referer($a = -1, $q = false) { return true; } }
$p31_ajax = function (int $id) { $_POST['post_id'] = $id; try { SGAP_Generator::ajax_one(); } catch (P31_Json $j) { return $j; } finally { unset($_POST['post_id']); } return null; };
$p31_pages[0]->post_status = 'publish';
$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(402, ['error' => ['message' => $p31_msg]])];
$p31_j = $p31_ajax(9601);
check('7.102.3 credit: the dashboard page call answers stop and a text with {n} for the pages left',
    $p31_j && $p31_j->ok && ($p31_j->payload['stop'] ?? false) === true
    && str_contains((string) ($p31_j->payload['stop_text'] ?? ''), '{n} more page(s) wait'), $p31_j ? $p31_j->payload : null);
$GLOBALS['http_queue'] = [sgap_http(500, ['error' => ['message' => 'Upstream error']])];
$p31_j = $p31_ajax(9601);
check('7.102.3 credit: another failure in the dashboard call does not stop the batch', $p31_j && $p31_j->ok && !isset($p31_j->payload['stop']));
$p31_js = file_get_contents(__DIR__ . '/../steamgears-autopilot/assets/pages/dashboard.js');
check('7.102.3 credit: dashboard.js ends the batch on stop and fills in the pages left',
    str_contains($p31_js, 'if(r.stop){var left=pages.length-i-1;') && str_contains($p31_js, '.replace("{n}",left)') && str_contains($p31_js, 'i=pages.length-1;'));
check('7.102.3 credit: afforded() is the one parser of "can only afford N", and affordable_tokens() still retries on it',
    SGAP_AI::afforded($p31_err($p31_msg)) === 623 && SGAP_AI::afforded($p31_err('Rate limit')) === -1 && SGAP_AI::afforded(['x' => 1]) === -1
    && SGAP_AI::affordable_tokens($p31_err('can only afford 3015'), 3600) === 2924 && SGAP_AI::affordable_tokens($p31_err($p31_msg), 3600) === 0);
check('7.102.3 credit: run() goes through write_pages',
    str_contains(file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/generator.php'), 'self::write_pages(self::pick('));

foreach ([9601, 9602, 9603, 9604] as $p31_id) {
    unset($GLOBALS['post_by_id'][$p31_id]);
}
[$GLOBALS['opts'], $GLOBALS['http_queue'], $GLOBALS['postmeta']] = $p31_saved;
$GLOBALS['http_calls'] = [];
