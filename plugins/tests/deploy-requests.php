<?php
/**
 * P33 (7.105.0): a keyword typed in the plugin becomes a niche site in Command Center.
 * Contract: command-center app/modules/deployer/plugin_requests.py (v7.88.0).
 * Required from smoke.php, so $GLOBALS['opts'], the stubs and check() are already here.
 */
$p33_saved = $GLOBALS['opts'];
delete_option('sgap_deploy_requests');
check('7.105 deploy-requests: the module is loaded by the plugin', class_exists('SGAP_Deploy_Requests') && str_contains(file_get_contents(__DIR__.'/../steamgears-autopilot/steamgears-autopilot.php'), "require_once __DIR__ . '/includes/deploy-requests.php';"));
SGAP_Deploy_Requests::routes();
check('7.105 deploy-requests: GET list and POST status routes are registered', in_array('/deploy-requests', $GLOBALS['routes'][SGAP_REST::NS] ?? [], true) && in_array('/deploy-requests/(?P<id>[A-Za-z0-9_-]{1,64})', $GLOBALS['routes'][SGAP_REST::NS] ?? [], true));
$src = file_get_contents(__DIR__.'/../steamgears-autopilot/includes/deploy-requests.php');
check('7.105 deploy-requests: both routes need the administrator login (no __return_true)', substr_count($src, "'permission_callback' => [SGAP_REST::class, 'can_manage']") === 2 && !str_contains($src, '__return_true'));
check('7.105 deploy-requests: nothing calls Command Center (one-way bridge)', !preg_match('/wp_remote_(get|post|request)/', $src));

$a = SGAP_Deploy_Requests::add('  Kaffekværn   <b>guide</b> ', 'da', 'affiliate', 1764700000);
check('7.105 deploy-requests: a request is stored cleaned, pending, with a safe id', is_array($a) && $a['keyword'] === 'Kaffekværn guide' && $a['status'] === 'pending' && preg_match('/^r_[0-9a-f]{12}$/', $a['id']) && $a['created_at'] === '2025-12-02T18:26:40Z');
check('7.105 deploy-requests: unknown language or monetization (also woocommerce, gone since 7.104) is refused, not guessed', is_wp_error(SGAP_Deploy_Requests::add('x y', 'fr')) && is_wp_error(SGAP_Deploy_Requests::add('x y', 'da', 'dropship')) && is_wp_error(SGAP_Deploy_Requests::add('x y', 'da', 'woocommerce')) && is_wp_error(SGAP_Deploy_Requests::add(' a ')));
$dup = SGAP_Deploy_Requests::add('KAFFEKVÆRN GUIDE');
check('7.105 deploy-requests: the same keyword cannot wait twice (409)', is_wp_error($dup) && ($dup->get_error_data()['status'] ?? 0) === 409);
$b = SGAP_Deploy_Requests::add('moon phase wall art', 'en', 'informational');
$list = SGAP_Deploy_Requests::rest_list(new WP_REST_Request([]));
check('7.105 deploy-requests: GET answers the contract {requests:[{id,keyword,language,monetization,created_at,status}]}', isset($list['requests']) && count($list['requests']) === 2 && array_keys($list['requests'][0]) === ['id','keyword','language','monetization','created_at','status'] && $list['requests'][1]['monetization'] === 'informational' && $list['requests'][1]['language'] === 'en');
$r = SGAP_Deploy_Requests::rest_report(new WP_REST_Request(['id' => $a['id'], 'status' => 'drafts', 'message' => 'Kladder klar <script>x</script>', 'deployment_id' => 12]));
$stored = SGAP_Deploy_Requests::all()[0];
check('7.105 deploy-requests: POST status stores status, cleaned message and deployment id, answers ok', $r === ['ok' => true] && $stored['status'] === 'drafts' && $stored['deployment_id'] === 12 && !str_contains($stored['message'], '<script>'));
$u = SGAP_Deploy_Requests::rest_report(new WP_REST_Request(['id' => 'r_nope', 'status' => 'live']));
$bad = SGAP_Deploy_Requests::rest_report(new WP_REST_Request(['id' => $a['id'], 'status' => 'publish']));
$trav = SGAP_Deploy_Requests::report('../x', 'live');
check('7.105 deploy-requests: unknown id → 404, unknown status → 400, odd id → 404', is_wp_error($u) && $u->get_error_data()['status'] === 404 && is_wp_error($bad) && $bad->get_error_data()['status'] === 400 && is_wp_error($trav) && $trav->get_error_data()['status'] === 404 && SGAP_Deploy_Requests::all()[0]['status'] === 'drafts');
SGAP_Deploy_Requests::report($b['id'], 'rejected', 'Domænet er allerede udrullet');
check('7.105 deploy-requests: a rejected/failed/live request is no longer offered to Command Center', array_column(SGAP_Deploy_Requests::for_cc(), 'id') === [$a['id']]);
check('7.105 deploy-requests: a finished keyword can be asked for again', is_array(SGAP_Deploy_Requests::add('moon phase wall art', 'en', 'informational')));
for ($i = 0; $i < 3; $i++) { SGAP_Deploy_Requests::add('emne ' . $i); }
$full = SGAP_Deploy_Requests::add('et emne for meget');
check('7.105 deploy-requests: at most 5 open requests (429)', is_wp_error($full) && $full->get_error_data()['status'] === 429 && count(SGAP_Deploy_Requests::for_cc()) === 5);
$form = SGAP_Deploy_Requests::dashboard_form();
check('7.105 deploy-requests: the dashboard form posts to admin-post with a nonce and shows the status', str_contains($form, 'value="sgap_deploy_request_add"') && str_contains($form, 'AdSense / annoncer') && str_contains($form, 'Venter på Command Center') && str_contains($form, 'Afvist') && str_contains($form, 'Domænet er allerede udrullet'));
$GLOBALS['deny_caps'] = ['manage_options'];
check('7.105 deploy-requests: no form for someone who is not an administrator', SGAP_Deploy_Requests::dashboard_form() === '');
unset($GLOBALS['deny_caps']);
check('7.105 deploy-requests: the form is in the Command Center card', str_contains(file_get_contents(__DIR__.'/../steamgears-autopilot/includes/core.php'), 'SGAP_Deploy_Requests::dashboard_form()'));
check('7.119 deploy-requests: the form returns to the System page, where it now lives', str_contains($src, "'page' => 'sgap-system'") && !str_contains($src, "'page' => 'steamgears-autopilot'"));
// Codex P2 on #59: trimming never drops an open request, and writes are serialized.
$keep = [['id' => 'r_old', 'keyword' => 'gammel', 'status' => 'deploying']];
for ($i = 0; $i < 60; $i++) { $keep[] = ['id' => 'r_f' . $i, 'keyword' => 'f' . $i, 'status' => 'live']; }
update_option('sgap_deploy_requests', $keep);
SGAP_Deploy_Requests::report('r_f59', 'live', 'igen');
$after = SGAP_Deploy_Requests::all();
check('7.105 deploy-requests: trimming to 50 drops the oldest finished requests, never an open one', count($after) === 50 && $after[0]['id'] === 'r_old' && array_column(SGAP_Deploy_Requests::for_cc(), 'id') === ['r_old'] && end($after)['id'] === 'r_f59');
check('7.105 deploy-requests: the lock row is gone after a write', !isset($GLOBALS['opts']['sgap_deploy_requests_lock']));
SGAP_Deploy_Requests::$lock_wait_us = 0;
update_option('sgap_deploy_requests_lock', time());
$busy = SGAP_Deploy_Requests::add('travl lås');
check('7.105 deploy-requests: a write while another holds the lock answers 503 and changes nothing', is_wp_error($busy) && $busy->get_error_data()['status'] === 503 && count(SGAP_Deploy_Requests::all()) === 50);
update_option('sgap_deploy_requests_lock', time() - 60);
check('7.105 deploy-requests: a lock left over from a crash (older than 30 s) is taken', is_array(SGAP_Deploy_Requests::add('efter nedbrud')) && !isset($GLOBALS['opts']['sgap_deploy_requests_lock']));
SGAP_Deploy_Requests::$lock_wait_us = 3000000;
$GLOBALS['opts'] = $p33_saved;
