<?php
/**
 * P26 (7.97.0): a generation run stops at the first OpenRouter credit refusal instead of sending
 * the same refused call for every picked page. Measured live 28/11: 4 pages, each 3 600 tokens
 * asked and 623 affordable, 4 refused calls. Required from smoke.php (stubs and check() are there).
 */

$p26_saved = [$GLOBALS['opts'], $GLOBALS['http_queue'] ?? [], $GLOBALS['postmeta'] ?? []];
update_option('sgap_ai_model', 'vendor/model');
update_option('sgap_ai_api_key', 'sk-or-v1-fixture');

$p26_msg = 'This request requires more credits, or fewer max_tokens. You requested up to 3600 tokens, but can only afford 623. To increase, visit https://openrouter.ai/workspaces/default/keys/x and adjust the key\'s monthly limit';
$p26_err = fn($m) => new WP_Error('sgap_ai', 'OpenRouter: ' . $m, ['status' => 402]);

check('7.97 credit: the live refusal (623 affordable) counts as out of credit',
    SGAP_Generator::out_of_credit($p26_err($p26_msg)) && SGAP_Generator::out_of_credit($p26_err('Insufficient credits')));
check('7.97 credit: other errors, and an answer, do not stop the run',
    !SGAP_Generator::out_of_credit($p26_err('The model answer contained no usable posts.'))
    && !SGAP_Generator::out_of_credit($p26_err('Rate limit exceeded')) && !SGAP_Generator::out_of_credit(['posts' => []]));

$p26_page = function (int $id, string $title): WP_Post {
    $p = new WP_Post();
    $p->ID = $id;
    $p->post_title = $title;
    $p->post_type = 'post';
    $p->post_content = 'Brass gears and steam.';
    $p->post_excerpt = '';
    $GLOBALS['post_by_id'][$id] = $p;
    return $p;
};
$p26_pages = [$p26_page(9601, 'Page one'), $p26_page(9602, 'Page two'), $p26_page(9603, 'Page three'), $p26_page(9604, 'Page four')];

$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = array_fill(0, 4, sgap_http(402, ['error' => ['message' => $p26_msg]]));
$p26_report = ['sources' => 0, 'drafts' => 0, 'queued' => 0, 'errors' => []];
SGAP_Generator::write_pages($p26_pages, ['facebook', 'instagram', 'pinterest'], false, $p26_report);
check('7.97 credit: four pages and no credit = one call to OpenRouter, not four',
    count($GLOBALS['http_calls']) === 1 && $p26_report['sources'] === 1, $p26_report);
check('7.97 credit: the report says how many pages wait and where to top up',
    ($p26_report['credit_stop'] ?? 0) === 3 && count($p26_report['errors']) === 2
    && str_contains($p26_report['errors'][0], 'Page one: OpenRouter:') && str_contains($p26_report['errors'][1], '3 more page(s) wait')
    && str_contains($p26_report['errors'][1], 'openrouter.ai/settings/credits'));
check('7.97 credit: no page got the cooldown, so the next run picks them again',
    empty($GLOBALS['postmeta'][9601][SGAP_Generator::META]) && empty($GLOBALS['postmeta'][9604][SGAP_Generator::META]));

$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(500, ['error' => ['message' => 'Upstream error']]), sgap_http(500, ['error' => ['message' => 'Upstream error']])];
$p26_report = ['sources' => 0, 'drafts' => 0, 'queued' => 0, 'errors' => []];
SGAP_Generator::write_pages([$p26_pages[0], $p26_pages[1]], ['facebook'], false, $p26_report);
check('7.97 credit: any other failure still tries the next page',
    $p26_report['sources'] === 2 && !isset($p26_report['credit_stop']) && count($p26_report['errors']) === 2, $p26_report);

$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(402, ['error' => ['message' => $p26_msg]])];
$p26_report = ['sources' => 0, 'drafts' => 0, 'queued' => 0, 'errors' => []];
SGAP_Generator::write_pages([$p26_pages[3]], ['facebook'], false, $p26_report);
check('7.97 credit: the last page failing on credit adds no "pages wait" line',
    !isset($p26_report['credit_stop']) && count($p26_report['errors']) === 1);
// Codex P2 on #36: the dashboard's "Generate now" calls sgap_gen_one page by page, so it must stop too.
if (!class_exists('P26_Json')) { class P26_Json extends Exception { public $payload; public $ok; function __construct($ok, $p) { parent::__construct('json'); $this->ok = $ok; $this->payload = $p; } } }
if (!function_exists('wp_send_json_success')) { function wp_send_json_success($d = null) { throw new P26_Json(true, $d); } }
if (!function_exists('wp_send_json_error')) { function wp_send_json_error($d = null, $c = 0) { throw new P26_Json(false, $d); } }
if (!function_exists('check_ajax_referer')) { function check_ajax_referer($a = -1, $q = false) { return true; } }
$p26_ajax = function (int $id) { $_POST['post_id'] = $id; try { SGAP_Generator::ajax_one(); } catch (P26_Json $j) { return $j; } finally { unset($_POST['post_id']); } return null; };
$p26_pages[0]->post_status = 'publish';
$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(402, ['error' => ['message' => $p26_msg]])];
$p26_j = $p26_ajax(9601);
check('7.97 credit: the dashboard page call answers stop and a text with {n} for the pages left',
    $p26_j && $p26_j->ok && ($p26_j->payload['stop'] ?? false) === true
    && str_contains((string) ($p26_j->payload['stop_text'] ?? ''), '{n} more page(s) wait'), $p26_j ? $p26_j->payload : null);
$GLOBALS['http_queue'] = [sgap_http(500, ['error' => ['message' => 'Upstream error']])];
$p26_j = $p26_ajax(9601);
check('7.97 credit: another failure in the dashboard call does not stop the batch', $p26_j && $p26_j->ok && !isset($p26_j->payload['stop']));
$p26_js = file_get_contents(__DIR__ . '/../steamgears-autopilot/assets/pages/dashboard.js');
check('7.97 credit: dashboard.js ends the batch on stop and fills in the pages left',
    str_contains($p26_js, 'if(r.stop){var left=pages.length-i-1;') && str_contains($p26_js, '.replace("{n}",left)') && str_contains($p26_js, 'i=pages.length-1;'));
check('7.97 credit: run() goes through write_pages',
    str_contains(file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/generator.php'), 'self::write_pages(self::pick('));

foreach ([9601, 9602, 9603, 9604] as $p26_id) {
    unset($GLOBALS['post_by_id'][$p26_id]);
}
[$GLOBALS['opts'], $GLOBALS['http_queue'], $GLOBALS['postmeta']] = $p26_saved;
$GLOBALS['http_calls'] = [];
