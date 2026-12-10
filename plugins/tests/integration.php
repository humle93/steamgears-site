<?php
/**
 * Integration test, run inside a real WordPress + MySQL by integration.sh:
 *   wp eval-file plugins/tests/integration.php
 * Exits non-zero when any check fails. Leaves the created queue id in the
 * option sgap_ci_queue_id for the HTTP checks that follow in integration.sh.
 */

// wp eval-file includes this file inside a function, so shared state goes in $GLOBALS.
global $wpdb;
$GLOBALS['sgci_failed'] = false;

function sgci_check(string $name, bool $ok, $detail = null): void {
    WP_CLI::line(($ok ? 'PASS ' : 'FAIL ') . $name . ($ok || $detail === null ? '' : ' -> ' . wp_json_encode($detail)));
    if (!$ok) {
        $GLOBALS['sgci_failed'] = true;
    }
}

function sgci_rest(string $method, string $route, array $params = []): WP_REST_Response {
    $request = new WP_REST_Request($method, '/sgap/v1' . $route);
    foreach ($params as $key => $value) {
        $request->set_param($key, $value);
    }
    return rest_do_request($request);
}

/* --- install --- */
foreach (SGAP_Install::TABLES as $table) {
    $name = $wpdb->prefix . $table;
    sgci_check("table {$table} exists", $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $name)) === $name);
}
sgci_check('version stored', get_option('sgap_version') === SGAP_VERSION);
$autoload = $wpdb->get_var("SELECT autoload FROM {$wpdb->options} WHERE option_name = 'sgap_mwapi_api_key'");
sgci_check('secret option not autoloaded', in_array($autoload, ['no', 'off'], true), $autoload);
sgci_check('cleanup cron scheduled', (bool) wp_next_scheduled(SGAP_Install::CLEANUP_CRON));
sgci_check('evergreen cron scheduled', (bool) wp_next_scheduled(SGAP_Install::EVERGREEN_CRON));
sgci_check('/go/ rewrite rule registered', array_key_exists('^go/([0-9]+)/?$', (array) get_option('rewrite_rules')));
$legacy = array_filter(SGAP_Install::LEGACY_CRON, 'wp_next_scheduled');
sgci_check('no legacy cron events', !$legacy, $legacy);

/* --- REST: auth --- */
wp_set_current_user(0);
sgci_check('REST rejects anonymous', sgci_rest('GET', '/stats')->get_status() === 401);
$admin = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
wp_set_current_user((int) $admin[0]);

/* --- REST: queue --- */
sgci_check('queue: missing fields 400', sgci_rest('POST', '/queue', ['channel' => 'pinterest'])->get_status() === 400);
$item = [
    'channel' => 'pinterest',
    'title' => 'CI steampunk goggles',
    'destination_url' => home_url('/ci-goggles/'),
    'angle' => 'angle_b',
    'body' => 'Body text'
];
$res = sgci_rest('POST', '/queue', $item);
$data = $res->get_data();
$qid = (int) ($data['id'] ?? 0);
sgci_check('queue: created 201', $res->get_status() === 201 && $qid > 0, $data);
sgci_check('queue: tracking url', ($data['tracking_url'] ?? '') === home_url('/go/' . $qid . '/'), $data);
sgci_check('queue: utm url', str_contains((string) ($data['utm_url'] ?? ''), 'utm_source=pinterest'), $data);
sgci_check('utm: campaign default', str_contains((string) ($data['utm_url'] ?? ''), 'utm_campaign=steamgears_premium_evergreen'), $data);
update_option('sgap_utm_campaign', 'ci_campaign');
sgci_check('utm: setting names the campaign', str_contains(SGAP_UTM::build(['channel' => 'pinterest', 'destination_url' => home_url('/x/')]), 'utm_campaign=ci_campaign'));
sgci_check('utm: per-post campaign wins', str_contains(SGAP_UTM::build(['channel' => 'pinterest', 'campaign' => 'Clockwork Punk', 'destination_url' => home_url('/x/')]), 'utm_campaign=clockworkpunk'));
update_option('sgap_utm_campaign', 'steamgears_premium_evergreen');
sgci_check('queue: duplicate 409', sgci_rest('POST', '/queue', $item)->get_status() === 409);

// scheduled_at is site wall-clock time: a Danish 10:00 must still read 10:00 in MySQL,
// and February 31 must be refused instead of being normalised to March.
update_option('timezone_string', 'Europe/Copenhagen');
$clock = sgci_rest('POST', '/queue', [
    'channel' => 'pinterest',
    'title' => 'CI wall clock',
    'destination_url' => home_url('/ci-wall-clock/'),
    'scheduled_at' => '2026-12-25 10:00'
]);
$clock_row = $wpdb->get_row($wpdb->prepare("SELECT id, scheduled_at FROM {$wpdb->prefix}sgap_queue WHERE title = %s", 'CI wall clock'));
sgci_check('queue: scheduled_at keeps site wall-clock', $clock->get_status() === 201
    && $clock_row && $clock_row->scheduled_at === '2026-12-25 10:00:00', $clock_row);
sgci_check('queue: impossible scheduled_at 400', sgci_rest('POST', '/queue', [
    'channel' => 'pinterest',
    'title' => 'CI impossible date',
    'destination_url' => home_url('/ci-impossible-date/'),
    'scheduled_at' => '2026-02-31 10:00'
])->get_status() === 400);
if ($clock_row) {
    $wpdb->delete($wpdb->prefix . 'sgap_queue', ['id' => (int) $clock_row->id]);
}
update_option('timezone_string', '');

// A form field is a string: "false" must not become true and bypass the quality gate.
update_option('sgap_quality_gate', 'block');
update_option('sgap_banned_words', 'scam');
$false_force = sgci_rest('POST', '/queue', [
    'channel' => 'facebook',
    'title' => 'CI false force',
    'destination_url' => home_url('/ci-false-force/'),
    'body' => 'This is a scam',
    'force' => 'false'
]);
sgci_check('queue: force=false does not bypass the gate', $false_force->get_status() === 422);
$true_force = sgci_rest('POST', '/queue', [
    'channel' => 'facebook',
    'title' => 'CI true force',
    'destination_url' => home_url('/ci-true-force/'),
    'body' => 'This is a scam',
    'force' => 'true'
]);
sgci_check('queue: force=true still queues with a warning', $true_force->get_status() === 201);
if ($true_force->get_status() === 201) {
    $wpdb->delete($wpdb->prefix . 'sgap_queue', ['id' => (int) ($true_force->get_data()['id'] ?? 0)]);
}
update_option('sgap_quality_gate', 'block');
update_option('sgap_banned_words', '');

// Archive detection must look at the query keys, not merely at the presence of a query.
sgci_check('quality: utm query on a post is not an archive', !SGAP_Quality::is_archive(home_url('/ci-brass-goggles-guide/?utm_source=ci')));
sgci_check('quality: paged query is an archive', SGAP_Quality::is_archive(home_url('/?paged=2')));
sgci_check('quality: p is one post, not an archive', !SGAP_Quality::is_archive(home_url('/?p=1')));

update_option('sgap_ci_queue_id', $qid);
$status = fn() => $wpdb->get_var($wpdb->prepare("SELECT status FROM {$wpdb->prefix}sgap_queue WHERE id = %d", $qid));

update_option('sgap_autopilot_enabled', 'no');
sgci_check('due: autopilot off', (sgci_rest('GET', '/queue/due')->get_data()['reason'] ?? '') === 'autopilot_disabled');
update_option('sgap_autopilot_enabled', 'yes');
update_option('sgap_quiet_start', 0);
update_option('sgap_quiet_end', 0);
update_option('sgap_daily_cap', 8);
update_option('sgap_batch_size', 5);
$due = sgci_rest('GET', '/queue/due')->get_data();
sgci_check('due: returns queued item', in_array($qid, array_map('intval', array_column($due['items'] ?? [], 'id')), true), $due);
sgci_check('due: item claimed as sending', $status() === 'sending', $status());
sgci_check('due: second poll empty', count(sgci_rest('GET', '/queue/due')->get_data()['items'] ?? [1]) === 0);

sgci_check('status: failed is retried', sgci_rest('POST', "/queue/{$qid}/status", ['status' => 'failed', 'error' => 'CI'])->get_data()['status'] === 'queued');
$queued = sgci_rest('POST', "/queue/{$qid}/status", ['status' => 'queued']);
$reset_row = $wpdb->get_row($wpdb->prepare("SELECT status, attempts, error, remind FROM {$wpdb->prefix}sgap_queue WHERE id = %d", $qid));
sgci_check('status: queued retries and resets the row', $queued->get_status() === 200
    && ($queued->get_data()['status'] ?? '') === 'queued' && $reset_row
    && $reset_row->status === 'queued' && (int) $reset_row->attempts === 0
    && $reset_row->error === null && (int) $reset_row->remind === 0, $reset_row);
sgci_check('status: queued unknown id 404', sgci_rest('POST', '/queue/999999/status', ['status' => 'queued'])->get_status() === 404);
// A failure is retried after a back-off (5, 15, 45 min); pretend the wait is over.
$wpdb->update($wpdb->prefix . 'sgap_queue', ['scheduled_at' => wp_date('Y-m-d H:i:s', time() - 60)], ['id' => $qid]);
sgci_check('due: retried item comes back', count(sgci_rest('GET', '/queue/due')->get_data()['items'] ?? []) === 1);
sgci_check('status: published', sgci_rest('POST', "/queue/{$qid}/status", ['status' => 'published'])->get_data()['status'] === 'published');
sgci_check('status: bad value 400', sgci_rest('POST', "/queue/{$qid}/status", ['status' => 'x'])->get_status() === 400);
sgci_check('status: unknown id 404', sgci_rest('POST', '/queue/999999/status', ['status' => 'published'])->get_status() === 404);
update_option('sgap_daily_cap', 1);
sgci_check('due: daily cap reached', (sgci_rest('GET', '/queue/due')->get_data()['reason'] ?? '') === 'daily_cap_reached');
update_option('sgap_daily_cap', 8);

/* --- REST: drafts --- */
$res = sgci_rest('POST', '/drafts', ['channel' => 'instagram', 'title' => 'CI draft', 'hashtags' => ['#steampunk', '#cosplay']]);
$did = (int) ($res->get_data()['id'] ?? 0);
sgci_check('drafts: created 201', $res->get_status() === 201 && $did > 0);
sgci_check('drafts: none approved yet', count(sgci_rest('GET', '/drafts', ['status' => 'approved'])->get_data()) === 0);
sgci_check('drafts: approve', sgci_rest('POST', "/drafts/{$did}/status", ['status' => 'approved'])->get_status() === 200);
$approved = sgci_rest('GET', '/drafts', ['status' => 'approved'])->get_data();
sgci_check('drafts: listed as approved', count($approved) === 1 && $approved[0]['hashtags'] === '#steampunk #cosplay', $approved);
sgci_check('drafts: bad status 400', sgci_rest('POST', "/drafts/{$did}/status", ['status' => 'x'])->get_status() === 400);
sgci_check('drafts: unknown id 404', sgci_rest('POST', '/drafts/999999/status', ['status' => 'approved'])->get_status() === 404);

$stats = sgci_rest('GET', '/stats', ['days' => 7]);
sgci_check('stats: 200 with publish event', $stats->get_status() === 200
    && in_array('publish', array_column($stats->get_data()['events'], 'event_type'), true), $stats->get_data());

/* --- learning upsert (real MySQL ON DUPLICATE KEY) --- */
SGAP_ROI::record_event(0, 'ci_channel', 'ci_angle', 'click');
SGAP_ROI::record_event(0, 'ci_channel', 'ci_angle', 'click');
SGAP_ROI::record_event(0, 'ci_channel', 'ci_angle', 'order', 10.5);
$row = $wpdb->get_row("SELECT clicks, orders, revenue FROM {$wpdb->prefix}sgap_learning WHERE dimension = 'channel' AND dimension_value = 'ci_channel'");
sgci_check('learning: counters accumulate', $row && (int) $row->clicks === 2 && (int) $row->orders === 1 && (float) $row->revenue === 10.5, $row);

/* --- maintenance --- */
$wpdb->insert($wpdb->prefix . 'sgap_events', ['queue_id' => 0, 'channel' => 'ci_old', 'angle' => 'a', 'event_type' => 'click', 'value' => 0, 'created_at' => '2000-01-01 00:00:00']);
$wpdb->insert($wpdb->prefix . 'sgap_cro', ['queue_id' => 0, 'angle' => 'a', 'click_id' => 'ci_old_click', 'clicked_at' => '2000-01-01 00:00:00']);
$wpdb->insert($wpdb->prefix . 'sgap_queue', ['channel' => 'ci_stuck', 'destination_url' => home_url('/'), 'title' => 'stuck', 'status' => 'sending']);
$stuck = (int) $wpdb->insert_id;
SGAP_Maintenance::daily();
sgci_check('cleanup: old events pruned', !$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sgap_events WHERE channel = 'ci_old'"));
sgci_check('cleanup: old clicks pruned', !$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sgap_cro WHERE click_id = 'ci_old_click'"));
sgci_check('cleanup: recent events kept', (bool) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sgap_events WHERE channel = 'ci_channel'"));
sgci_check('cleanup: stuck item requeued', $wpdb->get_var($wpdb->prepare("SELECT status FROM {$wpdb->prefix}sgap_queue WHERE id = %d", $stuck)) === 'queued');
$wpdb->delete($wpdb->prefix . 'sgap_queue', ['id' => $stuck]);

/* --- settings sanitising --- */
SGAP_Settings::register();
update_option('sgap_mwapi_api_key', 'ci-secret');
update_option('sgap_mwapi_api_key', '');
sgci_check('settings: empty secret keeps value', get_option('sgap_mwapi_api_key') === 'ci-secret');
$autoload = $wpdb->get_var("SELECT autoload FROM {$wpdb->options} WHERE option_name = 'sgap_mwapi_api_key'");
sgci_check('settings: secret still not autoloaded', in_array($autoload, ['no', 'off'], true), $autoload);
update_option('sgap_full_auto_enabled', 'maybe');
sgci_check('settings: on/off sanitised', get_option('sgap_full_auto_enabled') === 'no');
update_option('sgap_quiet_start', 99);
sgci_check('settings: hour clamped', (int) get_option('sgap_quiet_start') === 23);
update_option('sgap_quiet_start', 0);

/* --- AI generation + Publer publishing, with Anthropic and Publer mocked --- */
$GLOBALS['sgci_http'] = [];
$GLOBALS['sgci_job_state'] = 'working';
// A real JPEG: Instagram's preflight only accepts JPEG, so a PNG would keep those posts out of the run.
// A realistic 1080x1080 JPEG: since 7.102.1 the Instagram checks read the real size of a local file,
// and the old 160 px fixture is (rightly) too small for Instagram.
$ci_im = imagecreatetruecolor(1080, 1080);
imagefill($ci_im, 0, 0, imagecolorallocate($ci_im, 120, 80, 40));
ob_start();
imagejpeg($ci_im, null, 80);
$png = (string) ob_get_clean();
imagedestroy($ci_im);
add_filter('pre_http_request', function ($pre, $args, $url) use ($png) {
    $reply = fn(int $code, $body, string $type = 'application/json') => [
        'headers' => ['content-type' => $type],
        'body' => is_string($body) ? $body : wp_json_encode($body),
        'response' => ['code' => $code, 'message' => 'OK'],
        'cookies' => [],
        'filename' => null
    ];
    // The model field is a dropdown over what OpenRouter offers, so the catalogue is answered
    // before the request log, and no test run reaches the real openrouter.ai.
    if (str_starts_with($url, 'https://api.mwapi.dev/v1/models')) {
        return $reply(200, ['data' => [['id' => 'vendor/model'], ['id' => 'vendor/other']]]);
    }
    $GLOBALS['sgci_http'][] = ['url' => $url, 'args' => $args];
    if ($url === 'https://api.mwapi.dev/v1/chat/completions') {
        $request = json_decode($args['body'], true);
        $prompt = (string) ($request['messages'][1]['content'] ?? '');
        preg_match_all('/^- ([a-z]+):/m', $prompt, $m);
        $channels = $m[1] ?: ['facebook'];
        $posts = array_map(fn($c) => ['channel' => $c, 'title' => "CI {$c}", 'text' => "CI text for {$c}", 'hashtags' => ['steampunk'], 'alt_text' => 'alt'], $channels);
        return $reply(200, ['choices' => [['message' => ['role' => 'assistant', 'content' => wp_json_encode(['posts' => $posts])], 'finish_reason' => 'stop']]]);
    }
    if ($url === 'https://app.publer.com/api/v1/accounts') {
        return $reply(200, [
            ['id' => 'acc_fb', 'provider' => 'facebook', 'name' => 'SG FB'],
            ['id' => 'acc_ig', 'provider' => 'instagram', 'name' => 'SG IG'],
            ['id' => 'acc_pin', 'provider' => 'pinterest', 'name' => 'SG Pin']
        ]);
    }
    if ($url === 'https://app.publer.com/api/v1/media') {
        return $reply(200, ['id' => 'media_1', 'type' => 'photo']);
    }
    if ($url === 'https://app.publer.com/api/v1/posts/schedule/publish') {
        $GLOBALS['sgci_jobs'] = ($GLOBALS['sgci_jobs'] ?? 0) + 1;
        return $reply(200, ['job_id' => 'job_' . $GLOBALS['sgci_jobs']]);
    }
    if (str_starts_with($url, 'https://app.publer.com/api/v1/job_status/')) {
        return $reply(200, ['success' => true, 'data' => ['status' => $GLOBALS['sgci_job_state'], 'result' => ['payload' => ['failures' => []]]]]);
    }
    if (str_contains($url, '/ci-image')) {
        return $reply(200, $png, 'image/jpeg');
    }
    return $pre;
}, 10, 3);
$requests_to = fn(string $prefix) => array_values(array_filter($GLOBALS['sgci_http'], fn($r) => str_starts_with($r['url'], $prefix)));

// Every existing post counts as recently promoted, so only the CI posts get picked.
foreach (get_posts(['post_type' => 'any', 'posts_per_page' => -1, 'fields' => 'ids']) as $existing) {
    update_post_meta($existing, SGAP_Generator::META, time());
}
$make_post = function (string $title) use ($png) {
    $post_id = wp_insert_post(['post_title' => $title, 'post_content' => 'Brass goggles with leather straps. ' . str_repeat('Steam. ', 50), 'post_status' => 'publish']);
    $upload = wp_upload_bits('ci-image.jpg', null, $png);
    $attachment = wp_insert_attachment(['post_mime_type' => 'image/jpeg', 'post_title' => 'ci', 'post_status' => 'inherit'], $upload['file'], $post_id);
    set_post_thumbnail($post_id, $attachment);
    return $post_id;
};
$post_a = $make_post('CI Brass Goggles Guide');

update_option('sgap_mwapi_api_key', 'sk-or-v1-ci');
update_option('sgap_mwapi_model', 'vendor/model');
add_filter('sgap_editor_models', fn() => []); // the AI editor has its own tests; keep this run to one call per page
update_option('sgap_channels', 'facebook, instagram, pinterest, myspace');
update_option('sgap_posts_per_day', 1);
update_option('sgap_full_auto_enabled', 'no');
update_option('sgap_publish_mode', 'api');
update_option('sgap_publer_api_key', 'ci-publer-key');
update_option('sgap_publer_workspace_id', 'ws_1');
update_option('sgap_publer_pinterest_board', 'board_1');

$report = SGAP_Generator::run();
sgci_check('generate: 3 drafts for the picked post, none queued', $report['sources'] === 1 && $report['drafts'] === 3 && $report['queued'] === 0 && !$report['errors'], $report);
$ai = $requests_to('https://api.mwapi.dev/v1/chat/completions');
$ai_body = json_decode($ai[0]['args']['body'] ?? '{}', true);
sgci_check('generate: MWAPI headers carry the key without attribution', ($ai[0]['args']['headers']['Authorization'] ?? '') === 'Bearer sk-or-v1-ci'
    && !isset($ai[0]['args']['headers']['HTTP-Referer']), $ai[0]['args']['headers'] ?? null);
sgci_check('generate: the picked model, JSON mode, no provider-specific fallback', ($ai_body['model'] ?? '') === 'vendor/model'
    && ($ai_body['response_format']['type'] ?? '') === 'json_object' && !isset($ai_body['fallbacks'], $ai_body['reasoning_effort']), $ai_body);
sgci_check('generate: prompt contains the post title', str_contains($ai_body['messages'][1]['content'] ?? '', 'CI Brass Goggles Guide'));
$drafts = $wpdb->get_results($wpdb->prepare("SELECT id, channel, hashtags, status FROM {$wpdb->prefix}sgap_ai_drafts WHERE post_id = %d ORDER BY id", $post_a));
sgci_check('generate: drafts pending with hashtags', count($drafts) === 3 && $drafts[0]->status === 'pending' && $drafts[0]->hashtags === '#steampunk', $drafts);
sgci_check('generate: cooldown stops a second pick', SGAP_Generator::run()['sources'] === 0);

$queued = SGAP_Queue::from_draft((int) $drafts[0]->id);
$row = is_wp_error($queued) ? null : $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}sgap_queue WHERE id = %d", $queued['id']));
sgci_check('approve: draft becomes a queue item', $row && $row->destination_url === get_permalink($post_a)
    && str_contains((string) $row->image_url, '/ci-image') && str_contains((string) $row->body, '#steampunk'), $row);
sgci_check('approve: draft marked used', $wpdb->get_var($wpdb->prepare("SELECT status FROM {$wpdb->prefix}sgap_ai_drafts WHERE id = %d", $drafts[0]->id)) === 'used');
SGAP_Queue::from_draft((int) $drafts[1]->id);
SGAP_Queue::from_draft((int) $drafts[2]->id);

$post_b = $make_post('CI Top Hat Product');
update_option('sgap_full_auto_enabled', 'yes');
$report = SGAP_Generator::run();
sgci_check('full auto: posts go straight to the queue', $report['drafts'] === 3 && $report['queued'] === 3, $report);

update_option('sgap_autopilot_enabled', 'yes');
update_option('sgap_quiet_start', 0);
update_option('sgap_quiet_end', 0);
update_option('sgap_daily_cap', 50);
update_option('sgap_batch_size', 10);
SGAP_Publer::tick();
$sending = $wpdb->get_results("SELECT id, channel, external_id FROM {$wpdb->prefix}sgap_queue WHERE status = 'sending'");
sgci_check('publish: 6 posts handed to Publer', count($sending) === 6 && !in_array('', array_column($sending, 'external_id'), true), $sending);
$sent = $requests_to('https://app.publer.com/api/v1/posts/schedule/publish');
$first = $sent[0]['args']['headers'] ?? [];
sgci_check('publish: Publer auth headers', ($first['Authorization'] ?? '') === 'Bearer-API ci-publer-key' && ($first['Publer-Workspace-Id'] ?? '') === 'ws_1', $first);
$by_network = [];
foreach ($sent as $request) {
    $post = json_decode($request['args']['body'], true)['bulk']['posts'][0];
    $by_network[array_key_first($post['networks'])] = $post;
}
$fb = $by_network['facebook'] ?? [];
sgci_check('publish: facebook link post uses the /go/ link', ($fb['networks']['facebook']['type'] ?? '') === 'link'
    && preg_match('#/go/\d+/$#', $fb['networks']['facebook']['link']['url'] ?? '') && ($fb['accounts'][0]['id'] ?? '') === 'acc_fb', $fb);
$pin = $by_network['pinterest'] ?? [];
sgci_check('publish: pinterest pin on the board with uploaded photo', ($pin['accounts'][0]['album_id'] ?? '') === 'board_1'
    && ($pin['networks']['pinterest']['media'][0]['id'] ?? '') === 'media_1', $pin);
sgci_check('publish: each post image uploaded once, for instagram + pinterest only', count($requests_to('https://app.publer.com/api/v1/media')) === 2, count($requests_to('https://app.publer.com/api/v1/media')));
$jobs_before = count($sent);
SGAP_Publer::tick();
sgci_check('publish: working jobs are not sent twice', count($requests_to('https://app.publer.com/api/v1/posts/schedule/publish')) === $jobs_before);
$GLOBALS['sgci_job_state'] = 'complete';
SGAP_Publer::tick();
sgci_check('publish: completed jobs marked published', (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sgap_queue WHERE status = 'published' AND external_id LIKE 'job_%'") === 6);

$no_photo = SGAP_Queue::add(['channel' => 'instagram', 'title' => 'CI no photo', 'destination_url' => home_url('/no-photo/'), 'body' => 'x']);
SGAP_Publer::tick();
$failed = $wpdb->get_row($wpdb->prepare("SELECT status, attempts, error FROM {$wpdb->prefix}sgap_queue WHERE id = %d", $no_photo['id']));
sgci_check('publish: instagram without photo is retried with a clear error', $failed && $failed->status === 'queued'
    && (int) $failed->attempts === 1 && str_contains((string) $failed->error, 'needs a photo'), $failed);
$wpdb->delete($wpdb->prefix . 'sgap_queue', ['id' => $no_photo['id']]);
update_option('sgap_autopilot_enabled', 'no');
remove_all_filters('pre_http_request');

/* --- v7.4 features: suppression, Etsy orders, product feed --- */
$res = sgci_rest('POST', '/suppression', ['channel' => 'pinterest', 'angle' => 'angle_a', 'content_type' => 'post', 'format' => 'pin', 'level' => 'blocked', 'reason' => 'CI']);
sgci_check('suppression: saved', $res->get_status() === 200 && ($res->get_data()['level'] ?? '') === 'blocked', $res->get_data());
update_option('sgap_full_auto_enabled', 'yes');
$blocked = SGAP_Queue::add(['channel' => 'pinterest', 'title' => 'CI suppressed', 'destination_url' => home_url('/s/')]);
sgci_check('suppression: full auto refuses a blocked combination', is_wp_error($blocked) && $blocked->get_error_code() === 'sgap_suppressed');
update_option('sgap_full_auto_enabled', 'no');
$allowed = SGAP_Queue::add(['channel' => 'pinterest', 'title' => 'CI suppressed', 'destination_url' => home_url('/s/')]);
sgci_check('suppression: manual mode still allows it', is_array($allowed));
if (is_array($allowed)) {
    $wpdb->delete($wpdb->prefix . 'sgap_queue', ['id' => $allowed['id']]);
}
$wpdb->query("DELETE FROM {$wpdb->prefix}sgap_suppression WHERE reason = 'CI'");
$res = sgci_rest('POST', '/etsy/orders', ['etsy_order_id' => 123456, 'revenue' => 50, 'fees' => 5, 'shipping' => 7.5]);
sgci_check('etsy: order imported with profit', $res->get_status() === 200 && (float) ($res->get_data()['profit'] ?? 0) === 37.5, $res->get_data());
wp_set_current_user(0);
// 7.104.0: the product feed left with the shop; the route must be gone, not open.
sgci_check('feed: product feed route removed', sgci_rest('GET', '/feed')->get_status() === 404);
wp_set_current_user((int) $admin[0]);

/* --- Claude / MCP abilities (WordPress 6.9+ only) --- */
if (function_exists('wp_get_ability')) {
    $names = ['status', 'list-drafts', 'review-draft', 'list-queue', 'queue-post', 'generate', 'publish', 'set-mode', 'update', 'check-keys', 'check-publer'];
    $missing = array_values(array_filter($names, fn($n) => !wp_get_ability('steamgears-autopilot/' . $n)));
    sgci_check('abilities: all 11 registered', !$missing, $missing);
    $status_ability = wp_get_ability('steamgears-autopilot/status');
    $meta = $status_ability && method_exists($status_ability, 'get_meta') ? $status_ability->get_meta() : [];
    sgci_check('abilities: exposed to MCP, read-only status', ($meta['mcp']['public'] ?? false) === true && ($meta['annotations']['readonly'] ?? null) === true, $meta);
    $status = $status_ability ? $status_ability->execute() : null;
    sgci_check('abilities: status runs', is_array($status) && $status['version'] === SGAP_VERSION && isset($status['queue']['published']), $status);
    $mode = wp_get_ability('steamgears-autopilot/set-mode')->execute(['autopilot' => true, 'full_auto' => false]);
    sgci_check('abilities: set-mode switches autopilot', is_array($mode) && $mode['autopilot'] === true && $mode['full_auto'] === false
        && get_option('sgap_autopilot_enabled') === 'yes', $mode);
    wp_get_ability('steamgears-autopilot/set-mode')->execute(['autopilot' => false]);
    $queued = wp_get_ability('steamgears-autopilot/queue-post')->execute([
        'channel' => 'facebook', 'title' => 'CI from Claude', 'text' => 'Hello from the ability', 'destination_url' => home_url('/claude/')
    ]);
    sgci_check('abilities: queue-post adds to the queue', is_array($queued) && !empty($queued['id']) && str_contains($queued['tracking_url'], '/go/'), $queued);
    $listed = wp_get_ability('steamgears-autopilot/list-queue')->execute(['status' => 'queued', 'limit' => 5]);
    sgci_check('abilities: list-queue shows it', is_array($listed) && in_array((int) $queued['id'], array_map('intval', array_column($listed['items'], 'id')), true), $listed);
    $drafts = wp_get_ability('steamgears-autopilot/list-drafts')->execute(['status' => 'used', 'limit' => 3]);
    sgci_check('abilities: list-drafts shows the promoted page', is_array($drafts) && count($drafts['drafts']) === 3 && !empty($drafts['drafts'][0]['promotes']['url']), $drafts);
    sgci_check('abilities: review of unknown draft is an error', is_wp_error(wp_get_ability('steamgears-autopilot/review-draft')->execute(['draft_id' => 999999, 'decision' => 'reject'])));
    $wpdb->delete($wpdb->prefix . 'sgap_queue', ['id' => (int) $queued['id']]);
    wp_set_current_user(0);
    sgci_check('abilities: anonymous users are refused', is_wp_error(wp_get_ability('steamgears-autopilot/status')->execute()));
    wp_set_current_user((int) $admin[0]);
} else {
    WP_CLI::line('SKIP abilities: this WordPress has no Abilities API');
}

/* --- API key test after saving (Publer + Anthropic mocked) --- */
add_filter('pre_http_request', function ($pre, $args, $url) {
    $auth = (string) ($args['headers']['Authorization'] ?? '');
    $reply = fn(int $code, $body) => ['headers' => ['content-type' => 'application/json'], 'body' => wp_json_encode($body), 'response' => ['code' => $code, 'message' => ''], 'cookies' => [], 'filename' => null];
    if (str_starts_with($url, 'https://app.publer.com/')) {
        if (str_contains($auth, 'bad-key')) {
            return $reply(401, ['errors' => ['Invalid API key']]);
        }
        if (str_ends_with($url, '/workspaces')) {
            return $reply(200, [['id' => 'ws_only', 'name' => 'Steamgears']]);
        }
        if (str_ends_with($url, '/accounts')) {
            return $reply(200, [['id' => 'a1', 'provider' => 'facebook', 'name' => 'FB'], ['id' => 'a2', 'provider' => 'instagram', 'name' => 'IG']]);
        }
    }
    // The catalogue the settings dropdown and the save-time check read.
    if (str_starts_with($url, 'https://api.mwapi.dev/v1/models')) {
        $GLOBALS['sgci_models'][] = ['url' => $url, 'args' => $args];
        return $auth === 'Bearer sk-or-good' ? $reply(200, ['data' => [['id' => 'vendor/model'], ['id' => 'vendor/other']]]) : $reply(401, []);
    }
    if ($url === 'https://api.mwapi.dev/v1/chat/completions') {
        $sent_body = json_decode((string) $args['body'], true);
        $GLOBALS['sgci_or'][] = $sent_body;
        if ($auth !== 'Bearer sk-or-good') {
            return $reply(401, ['error' => ['message' => 'User not found.']]);
        }
        if (($sent_body['model'] ?? '') === 'vendor/gone') {
            return $reply(404, ['error' => ['message' => 'No endpoints found for model vendor/gone.']]);
        }
        $content = "```json\n" . wp_json_encode(['posts' => [['channel' => 'facebook', 'title' => 'Goggles', 'text' => 'Brass goggles, polished by hand.', 'hashtags' => ['#steampunk'], 'alt_text' => 'Goggles']]]) . "\n```";
        return $reply(200, ['choices' => [['message' => ['role' => 'assistant', 'content' => $content], 'finish_reason' => 'stop']]]);
    }
    return $pre;
}, 10, 3);
SGAP_Settings::register();
delete_transient(SGAP_KeyCheck::PENDING);
update_option('sgap_publer_workspace_id', '');
update_option('sgap_channels', 'facebook, instagram');
update_option('sgap_publer_api_key', 'good-key');
sgci_check('keycheck: saving a key flags a test', (bool) get_transient(SGAP_KeyCheck::PENDING));
update_option('sgap_mwapi_api_key', 'sk-or-good');
update_option('sgap_mwapi_model', 'vendor/model');
$GLOBALS['sgci_or'] = [];
$r = SGAP_KeyCheck::run();
sgci_check('keycheck: good Publer key passes', $r['publer']['ok'] === true, $r['publer']);
sgci_check('keycheck: single workspace filled in', get_option('sgap_publer_workspace_id') === 'ws_only');
sgci_check('keycheck: good OpenRouter key + model passes', $r['ai']['ok'] === true && str_contains($r['ai']['message'], '2 models'), $r['ai']);
sgci_check('keycheck: model catalog lookup makes no completion calls', $GLOBALS['sgci_or'] === [], $GLOBALS['sgci_or']);
sgci_check('keycheck: result stored, flag cleared', is_array(get_option(SGAP_KeyCheck::RESULT)) && !get_transient(SGAP_KeyCheck::PENDING));
update_option('sgap_channels', 'facebook, instagram, pinterest');
$r = SGAP_KeyCheck::run();
sgci_check('keycheck: channel without Publer account is reported', $r['publer']['ok'] === false && str_contains($r['publer']['message'], 'pinterest'), $r['publer']);
update_option('sgap_publer_api_key', 'bad-key');
$r = SGAP_KeyCheck::run();
sgci_check('keycheck: invalid Publer key is reported', $r['publer']['ok'] === false && str_contains($r['publer']['message'], 'invalid'), $r['publer']);
// A name the live list does not offer cannot be saved: the save-time check keeps the model that works.
// The catalogue is cached for 12 hours, so clear it: a cached list from another phase would
// decide this check instead of the stub above.
delete_site_transient('sgap_ai_catalog_mwapi');
update_option('sgap_mwapi_model', 'vendor/gone');
sgci_check('model: a name the list does not offer is refused at save', get_option('sgap_mwapi_model') === 'vendor/model', get_option('sgap_mwapi_model'));
// A site can still have one stored from before the check existed: written straight into the
// options table, the way such a site has it, because the save above now refuses it.
$wpdb->update($wpdb->options, ['option_value' => 'vendor/gone'], ['option_name' => 'sgap_mwapi_model']);
wp_cache_delete('sgap_mwapi_model', 'options');
wp_cache_delete('alloptions', 'options');
$r = SGAP_KeyCheck::run();
sgci_check('keycheck: unknown model is reported', $r['ai']['ok'] === false && str_contains($r['ai']['message'], 'vendor/gone'), $r['ai']);
update_option('sgap_mwapi_model', 'vendor/model');
update_option('sgap_mwapi_api_key', 'sk-or-wrong');
$r = SGAP_KeyCheck::run();
sgci_check('keycheck: invalid OpenRouter key is reported', $r['ai']['ok'] === false && str_contains($r['ai']['message'], 'refused'), $r['ai']);
update_option('sgap_mwapi_api_key', 'not-an-openrouter-key');
$r = SGAP_KeyCheck::run();
sgci_check('keycheck: a value without sk-or- is named before a request is spent', $r['ai']['ok'] === false && str_contains($r['ai']['message'], 'refused'), $r['ai']);
update_option('sgap_mwapi_api_key', 'sk-or-good');
update_option('sgap_mwapi_model', '');
$r = SGAP_KeyCheck::run();
sgci_check('keycheck: a saved key without a model asks for a model', $r['ai']['ok'] === false && str_contains(strtolower($r['ai']['message']), 'pick a mwapi text model'), $r['ai']);
// OpenRouter alone: a one-token test, then a real generation through /chat/completions.
update_option('sgap_mwapi_api_key', 'sk-or-good');
update_option('sgap_mwapi_model', 'vendor/model');
$GLOBALS['sgci_or'] = [];
$posts = SGAP_AI::generate(['title' => 'Brass goggles', 'type' => 'product', 'summary' => 'Hand-polished goggles.'], ['facebook']);
$sent = end($GLOBALS['sgci_or']);
sgci_check('openrouter: generates posts (fenced JSON parsed)', is_array($posts) && count($posts) === 1 && $posts[0]['channel'] === 'facebook', $posts);
sgci_check('openrouter: request uses the picked model and JSON mode, with no provider-specific field',
    ($sent['model'] ?? '') === 'vendor/model' && ($sent['response_format']['type'] ?? '') === 'json_object' && !isset($sent['reasoning_effort']), $sent);

/* --- the model rules, checked against this WordPress instead of a stub --- */
// A site whose stored model was retired underneath it: written straight into the options table,
// because the save-time check below refuses new writes of it.
$retire = function (string $name) use ($wpdb) {
    $wpdb->update($wpdb->options, ['option_value' => $name], ['option_name' => 'sgap_mwapi_model']);
    wp_cache_delete('sgap_mwapi_model', 'options');
    wp_cache_delete('alloptions', 'options');
};
update_option('sgap_mwapi_api_key', 'sk-or-good');
// (1) the stored name stays visible as retired, and (3) only offered models are pickable.
$retire('vendor/gone');
sgci_check('model: a stored name that is gone is marked, not hidden',
    str_contains(SGAP_Setup::field('mwapi_model'), 'vendor/gone (ikke i kataloget)'));
$html = SGAP_Setup::field('mwapi_model');
sgci_check('model: dropdown groups by vendor, starts with an empty choice, only offered ids',
    substr_count($html, '<option') === 4
    && strpos($html, 'Vælg en model') < strpos($html, '<optgroup')
    && str_contains($html, '<optgroup label="vendor">') && str_contains($html, 'vendor/gone (ikke i kataloget)'), $html);
// (2) there is no default to fall back on: a rejected name is reported as it is, after one call.
$GLOBALS['sgci_or'] = [];
$answer = SGAP_Chat::reply([], 'Hvordan går det?');
sgci_check('model: a rejected name is reported as it is, after one call and with no retry',
    $answer instanceof WP_Error && count($GLOBALS['sgci_or']) === 1
    && str_contains($answer->get_error_message(), 'No endpoints found') && get_option('sgap_mwapi_model') === 'vendor/gone');
// (4) an empty choice stays empty, and the dropdown says what to do.
update_option('sgap_mwapi_model', '');
sgci_check('model: an empty choice stays empty, because OpenRouter has no default',
    get_option('sgap_mwapi_model') === '' && SGAP_AI::model() === '');
update_option('sgap_mwapi_model', 'vendor/other');
update_option('sgap_mwapi_model', 'vendor/gone');
sgci_check('model: a name that is not offered cannot be saved again', get_option('sgap_mwapi_model') === 'vendor/other', get_option('sgap_mwapi_model'));
update_option('sgap_mwapi_api_key', 'sk-or-wrong');
if (function_exists('wp_get_ability')) {
    $r = wp_get_ability('steamgears-autopilot/check-keys')->execute();
    sgci_check('keycheck: available as Claude tool', is_array($r) && isset($r['publer'], $r['ai']), $r);
}
remove_all_filters('pre_http_request');

/* --- Direct-only publishing: no Publer fallback, real queue and simulated platform --- */
update_option('sgap_publish_mode', 'direct');
update_option('sgap_autopilot_enabled', 'yes');
update_option('sgap_quiet_start', 0); update_option('sgap_quiet_end', 0);
update_option('sgap_daily_cap', 100); update_option('sgap_batch_size', 10);
update_option('sgap_channels', 'telegram,linkedin');
update_option('sgap_telegram_bot_token', 'ci-token'); update_option('sgap_telegram_chat_id', 'ci-chat');
$GLOBALS['sgci_direct_requests'] = []; $GLOBALS['sgci_direct_fail'] = false;
$direct_http = function ($pre, $args, $url) {
    $GLOBALS['sgci_direct_requests'][] = $url;
    if ($GLOBALS['sgci_direct_fail'] === 'timeout') return new WP_Error('http_request_failed', 'simulated timeout');
    if ($GLOBALS['sgci_direct_fail'] === 'rate') return ['headers'=>[], 'body'=>wp_json_encode(['ok'=>false,'description'=>'rate limit','error_code'=>429]), 'response'=>['code'=>429,'message'=>'Too Many Requests'], 'cookies'=>[], 'filename'=>null];
    return ['headers'=>['content-type'=>'application/json'], 'body'=>wp_json_encode(['ok'=>true,'result'=>['message_id'=>501]]), 'response'=>['code'=>200,'message'=>'OK'], 'cookies'=>[], 'filename'=>null];
};
add_filter('pre_http_request', $direct_http, 10, 3);
$make_direct_row = function ($channel, $title) use ($wpdb) {
    $wpdb->insert($wpdb->prefix . 'sgap_queue', ['channel'=>$channel,'title'=>$title,'destination_url'=>home_url('/direct-test/'),'body'=>'A test caption','status'=>'queued','attempts'=>0]);
    return (int) $wpdb->insert_id;
};
$direct_id = $make_direct_row('telegram', 'CI direct');
$waiting_id = $make_direct_row('linkedin', 'CI unavailable');
$direct_report = SGAP_Publer::tick();
$direct_row = $wpdb->get_row($wpdb->prepare("SELECT status,external_id FROM {$wpdb->prefix}sgap_queue WHERE id=%d", $direct_id));
$waiting_row = $wpdb->get_row($wpdb->prepare("SELECT status,attempts FROM {$wpdb->prefix}sgap_queue WHERE id=%d", $waiting_id));
sgci_check('direct-only: configured channel publishes directly', $direct_row && $direct_row->status === 'published' && $direct_row->external_id === 'telegram:501', $direct_report);
sgci_check('direct-only: unsupported channel remains queued without an attempt', $waiting_row && $waiting_row->status === 'queued' && (int) $waiting_row->attempts === 0 && in_array('linkedin', $direct_report['waiting_for_connection'], true), $direct_report);
sgci_check('direct-only: no Publer publish request', !array_filter($GLOBALS['sgci_direct_requests'], fn($u) => str_contains($u, 'app.publer.com/api/v1/posts/schedule/publish')), $GLOBALS['sgci_direct_requests']);
$GLOBALS['sgci_direct_fail'] = 'timeout';
$uncertain_id = $make_direct_row('telegram', 'CI uncertain'); SGAP_Publer::tick();
$uncertain_row = $wpdb->get_row($wpdb->prepare("SELECT status,error FROM {$wpdb->prefix}sgap_queue WHERE id=%d", $uncertain_id));
sgci_check('direct-only: unknown platform outcome is not automatically retried', $uncertain_row && $uncertain_row->status === 'failed' && str_contains((string) $uncertain_row->error, 'check the social account'), $uncertain_row);
$GLOBALS['sgci_direct_fail'] = 'rate';
$rate_id = $make_direct_row('telegram', 'CI rate limit'); SGAP_Publer::tick();
$rate_row = $wpdb->get_row($wpdb->prepare("SELECT status,attempts FROM {$wpdb->prefix}sgap_queue WHERE id=%d", $rate_id));
sgci_check('direct-only: a definite rate-limit response is retried with backoff', $rate_row && $rate_row->status === 'queued' && (int) $rate_row->attempts === 1, $rate_row);
foreach ([$direct_id, $waiting_id, $uncertain_id, $rate_id] as $test_id) $wpdb->delete($wpdb->prefix . 'sgap_queue', ['id'=>$test_id]);
remove_filter('pre_http_request', $direct_http, 10);

/* --- RSS mode for Publer Professional --- */
update_option('sgap_publish_mode', 'rss');
update_option('sgap_autopilot_enabled', 'yes');
update_option('sgap_quiet_start', 0);
update_option('sgap_quiet_end', 0);
update_option('sgap_daily_cap', 50);
update_option('sgap_batch_size', 10);
update_option('sgap_channels', 'facebook, instagram');
$rss_fb = SGAP_Queue::add(['channel' => 'facebook', 'title' => 'CI RSS post', 'body' => "Line one\nLine two #steampunk",
    'destination_url' => home_url('/rss-post/'), 'image_url' => home_url('/wp-content/uploads/ci-rss.png')]);
$rss_ig = SGAP_Queue::add(['channel' => 'instagram', 'title' => 'CI RSS no photo', 'body' => 'x', 'destination_url' => home_url('/rss-ig/')]);
$r = SGAP_Publer::tick();
sgci_check('rss: tick releases into the feed instead of calling Publer', ($r['mode'] ?? '') === 'rss'
    && in_array((int) $rss_fb['id'], array_column($r['sent'], 'id'), true), $r);
sgci_check('rss: instagram without photo fails with a reason', in_array((int) $rss_ig['id'], array_column($r['failed'], 'id'), true));
$row = $wpdb->get_row($wpdb->prepare("SELECT status, external_id, published_at FROM {$wpdb->prefix}sgap_queue WHERE id = %d", $rss_fb['id']));
sgci_check('rss: released post is published and marked rss', $row && $row->status === 'published' && $row->external_id === 'rss' && $row->published_at, $row);
$xml = SGAP_RSS::xml('facebook');
$parsed = simplexml_load_string($xml);
sgci_check('rss: feed is valid XML with the item', $parsed !== false && count($parsed->channel->item) >= 1, $xml);
sgci_check('rss: item links to the /go/ tracking link', str_contains($xml, '<link>' . SGAP_Tracking::url((int) $rss_fb['id']) . '</link>'));
sgci_check('rss: line breaks as literal \n, image enclosure', str_contains($xml, 'Line one\nLine two #steampunk') && str_contains($xml, '<enclosure url="' . home_url('/wp-content/uploads/ci-rss.png')));
sgci_check('rss: other channels stay empty', !str_contains(SGAP_RSS::xml('instagram'), 'CI RSS post'));
sgci_check('rss: key check needs no Publer key', SGAP_KeyCheck::check_publer()['ok'] === null);
update_option('sgap_ci_rss_id', (int) $rss_fb['id']);
$wpdb->delete($wpdb->prefix . 'sgap_queue', ['id' => (int) $rss_ig['id']]);
update_option('sgap_autopilot_enabled', 'no');

/* --- Evergreen recycling: mark, AI variation, budget, cooldown and the real queue --- */
$GLOBALS['sgci_evergreen_http'] = [];
$GLOBALS['sgci_evergreen_n'] = 0;
add_filter('pre_http_request', function ($pre, $args, $url) {
    $reply = fn(int $code, $body) => ['headers' => ['content-type' => 'application/json'], 'body' => wp_json_encode($body), 'response' => ['code' => $code, 'message' => 'OK'], 'cookies' => [], 'filename' => null];
    // Updating the model asks OpenRouter what it offers; answer that before the chat call.
    if (str_starts_with($url, 'https://api.mwapi.dev/v1/models')) {
        return $reply(200, ['data' => [['id' => 'vendor/model']]]);
    }
    if ($url !== 'https://api.mwapi.dev/v1/chat/completions') {
        return $pre;
    }
    $body = json_decode((string) $args['body'], true);
    $prompt = (string) ($body['messages'][1]['content'] ?? '');
    $GLOBALS['sgci_evergreen_n']++;
    preg_match('/^Page: (.+?) \([^)]+\)$/m', $prompt, $match);
    $title = $match[1] ?? 'Evergreen page';
    // Three genuinely different captions: the quality gate compares them on the same channel.
    $texts = [
        "The workshop returns to {$title} with a closer look at the hand-finished brass. Every scratch and rivet is part of the story, and the full notes show how it is made.",
        "Why does {$title} still matter? Because the silhouette does the work. This guide walks through the fit, the leather and the small details that turn an outfit into a character.",
        "A quieter take on {$title}: start with one piece, then let the rest follow. The guide covers materials, care and the choices that keep the look coherent."
    ];
    $answer = [
        'title' => 'A second look at ' . $title,
        'text' => $texts[($GLOBALS['sgci_evergreen_n'] - 1) % 3],
        'hashtags' => ['steampunk', 'evergreen'],
        'alt_text' => 'Brass goggles on a workbench'
    ];
    $GLOBALS['sgci_evergreen_http'][] = ['body' => $body, 'prompt' => $prompt, 'answer' => $answer];
    return $reply(200, ['choices' => [['message' => ['role' => 'assistant', 'content' => wp_json_encode($answer)], 'finish_reason' => 'stop']]]);
}, 10, 3);

update_option('sgap_mwapi_model', 'vendor/model');
update_option('sgap_mwapi_api_key', 'sk-or-v1-evergreen');
update_option('sgap_channels', 'facebook, instagram');
update_option('sgap_evergreen_enabled', 'yes');
update_option('sgap_evergreen_after_days', 60);
update_option('sgap_evergreen_max_shares', 2);
update_option('sgap_evergreen_batch', 2);
$ever_a = wp_insert_post([
    'post_title' => 'CI Evergreen One',
    'post_content' => 'A guide to brass goggles, hand-finished leather and the small details that make a steampunk outfit hold together.',
    'post_status' => 'publish'
]);
$ever_b = wp_insert_post([
    'post_title' => 'CI Evergreen Two',
    'post_content' => 'A guide to corset fitting, silhouette and the materials that keep a dark academia look coherent all day.',
    'post_status' => 'publish'
]);
$a_status = SGAP_Evergreen::mark($ever_a, ['max' => 2]);
$b_status = SGAP_Evergreen::mark($ever_b, ['max' => 2]);
sgci_check('evergreen: marking real posts makes them ready', !is_wp_error($a_status) && !is_wp_error($b_status)
    && $a_status['marked'] && $a_status['max'] === 2 && $a_status['eligible'] && $b_status['eligible'], [$a_status, $b_status]);
sgci_check('evergreen: the cron hook is wired', has_action(SGAP_Install::EVERGREEN_CRON, [SGAP_Evergreen::class, 'cron']) !== false);
$summary = SGAP_Evergreen::summary();
sgci_check('evergreen: the summary counts two marked and two ready', $summary['enabled'] && $summary['marked'] === 2
    && $summary['ready'] === 2 && $summary['shares_used'] === 0, $summary);
if (function_exists('wp_get_ability')) {
    $missing = array_values(array_filter(['list-evergreen', 'mark-evergreen', 'recycle-evergreen'], fn($n) => !wp_get_ability('steamgears-autopilot/' . $n)));
    sgci_check('evergreen: all three abilities are registered', !$missing, $missing);
    $listed = wp_get_ability('steamgears-autopilot/list-evergreen')->execute(['limit' => 10]);
    sgci_check('evergreen: the ability lists both marked pages', is_array($listed) && count($listed['items'] ?? []) === 2
        && in_array($ever_a, array_map('intval', array_column($listed['items'], 'post_id')), true), $listed);
}

$report = SGAP_Evergreen::run(2);
sgci_check('evergreen: the run recycles both due pages', $report['recycled'] === 2 && count($report['items']) === 2 && !$report['errors'], $report);
$rows = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}sgap_queue WHERE post_id IN (%d, %d) ORDER BY id",
    $ever_a, $ever_b
));
sgci_check('evergreen: both shares are queued on the first channel and angle', count($rows) === 2
    && array_column($rows, 'channel') === ['facebook', 'facebook'] && array_column($rows, 'angle') === ['angle_a', 'angle_a']
    && array_column($rows, 'content_type') === ['guide', 'guide'] && array_column($rows, 'format') === ['post', 'post'], $rows);
$ever_destinations = array_column($rows, 'destination_url');
$expected_destinations = [get_permalink($ever_a), get_permalink($ever_b)];
sort($ever_destinations);
sort($expected_destinations);
sgci_check('evergreen: caption, hashtags and destination reach the queue', count($rows) === 2
    && count(array_filter($rows, fn($row) => str_contains($row->body, '#steampunk #evergreen'))) === 2
    && $ever_destinations === $expected_destinations, $rows);
sgci_check('evergreen: the share is counted and dated on the page', SGAP_Evergreen::shares($ever_a) === 1
    && SGAP_Evergreen::shares($ever_b) === 1 && SGAP_Evergreen::last_share($ever_a) > 0 && SGAP_Evergreen::last_share($ever_b) > 0);
$calls = $GLOBALS['sgci_evergreen_http'];
sgci_check('evergreen: one structured AI call per share', count($calls) === 2
    && ($calls[0]['body']['model'] ?? '') === 'vendor/model'
    && ($calls[0]['body']['max_tokens'] ?? 0) === 1200
    && ($calls[0]['body']['response_format']['type'] ?? '') === 'json_object'
    && !isset($calls[0]['body']['output_config'], $calls[0]['body']['reasoning_effort']), $calls);
sgci_check('evergreen: the prompt asks for a new angle and forbids invented offers', count($calls) === 2
    && str_contains($calls[0]['prompt'], 'genuinely different angle')
    && str_contains($calls[0]['prompt'], 'do not invent a discount')
    && str_contains($calls[0]['prompt'], 'CI Evergreen One'), $calls);

$waiting = SGAP_Evergreen::run(1);
sgci_check('evergreen: a page waits between shares, so a second run does nothing', $waiting['recycled'] === 0
    && str_contains($waiting['note'] ?? '', 'No evergreen page is due'), $waiting);

// The first share is out, so the next one may run; mark the queue rows published to close them.
$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}sgap_queue SET status = 'published' WHERE post_id IN (%d, %d)", $ever_a, $ever_b));
update_post_meta($ever_a, SGAP_Evergreen::LAST, time() - 61 * DAY_IN_SECONDS);
$next = SGAP_Evergreen::run(1);
$next_row = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}sgap_queue WHERE post_id = %d AND channel = 'instagram' ORDER BY id DESC LIMIT 1",
    $ever_a
));
sgci_check('evergreen: after the waiting period the share rotates channel and angle', $next['recycled'] === 1
    && ($next['items'][0]['channel'] ?? '') === 'instagram' && ($next['items'][0]['share'] ?? 0) === 2
    && $next_row && $next_row->angle === 'angle_b', [$next, $next_row]);
sgci_check('evergreen: the rotated AI answer is what reaches the queue', $next_row && str_contains($next_row->body, 'A quieter take on CI Evergreen One'), $next_row);
$prompt3 = $GLOBALS['sgci_evergreen_http'][2]['prompt'] ?? '';
$first_a = '';
foreach (array_slice($GLOBALS['sgci_evergreen_http'], 0, 2) as $call) {
    if (str_contains($call['prompt'], 'CI Evergreen One')) {
        $first_a = $call['answer']['text'] ?? '';
    }
}
sgci_check('evergreen: the next prompt carries the earlier captions as a do-not-repeat list', $first_a !== ''
    && str_contains($prompt3, 'These captions already ran') && str_contains($prompt3, 'Do not reuse their hook')
    && str_contains($prompt3, $first_a), $prompt3);
$full = SGAP_Evergreen::status($ever_a);
sgci_check('evergreen: the budget closes the page with a reason', $full['shares'] === 2 && !$full['eligible']
    && str_contains($full['reason'], 'all 2 shares used'), $full);
$paused = SGAP_Evergreen::status($ever_b);
sgci_check('evergreen: the other page is waiting for its next share', $paused['shares'] === 1 && !$paused['eligible']
    && str_contains($paused['reason'], 'next share from'), $paused);
sgci_check('evergreen: the summary counts three used shares and none ready', SGAP_Evergreen::summary()['shares_used'] === 3
    && SGAP_Evergreen::summary()['ready'] === 0);
sgci_check('evergreen: the run leaves a report on the option', is_array(get_option('sgap_last_evergreen'))
    && (get_option('sgap_last_evergreen')['recycled'] ?? -1) === 1, get_option('sgap_last_evergreen'));

SGAP_Evergreen::unmark($ever_a);
SGAP_Evergreen::unmark($ever_b);
sgci_check('evergreen: unmark clears the mark, the budget and the share count', !SGAP_Evergreen::status($ever_a)['marked']
    && get_post_meta($ever_a, SGAP_Evergreen::MARK, true) === '' && get_post_meta($ever_a, SGAP_Evergreen::MAX, true) === ''
    && get_post_meta($ever_a, SGAP_Evergreen::SHARES, true) === '', SGAP_Evergreen::status($ever_a));
$wpdb->delete($wpdb->prefix . 'sgap_queue', ['post_id' => $ever_a]);
$wpdb->delete($wpdb->prefix . 'sgap_queue', ['post_id' => $ever_b]);
wp_delete_post($ever_a, true);
wp_delete_post($ever_b, true);
update_option('sgap_evergreen_enabled', 'no');
remove_all_filters('pre_http_request');

/* --- Command Center link (one-way: CC calls us with X-Command-Center) --- */
delete_option(SGAP_CC::SEEN);
sgci_check('cc: never seen before any call', SGAP_CC::status()['state'] === 'never' && SGAP_CC::problem() === '');
$req = new WP_REST_Request('GET', '/sgap/v1/snapshot');
$req->set_param('days', 7);
$res = rest_do_request($req);
sgci_check('cc: a call without the header is not counted', $res->get_status() === 200 && get_option(SGAP_CC::SEEN) === false);
$req = new WP_REST_Request('GET', '/sgap/v1/snapshot');
$req->set_header('X-Command-Center', '7.19.0');
$res = rest_do_request($req);
$cc = SGAP_CC::status();
sgci_check('cc: snapshot call with the header marks it connected', $res->get_status() === 200 && $cc['state'] === 'connected' && $cc['version'] === '7.19.0' && $cc['last_route'] === '/sgap/v1/snapshot', $cc);
sgci_check('cc: snapshot reports the link', ($res->get_data()['status']['command_center']['state'] ?? '') === 'connected');
sgci_check('cc: dashboard line shows it', str_contains(SGAP_CC::line(), 'connected'));
wp_set_current_user(0);
delete_option(SGAP_CC::SEEN);
$req = new WP_REST_Request('GET', '/sgap/v1/snapshot');
$req->set_header('X-Command-Center', '7.19.0');
sgci_check('cc: an anonymous call is refused and not counted', rest_do_request($req)->get_status() === 401 && get_option(SGAP_CC::SEEN) === false);
wp_set_current_user((int) $admin[0]);
update_option(SGAP_CC::SEEN, ['ts' => time() - 5 * HOUR_IN_SECONDS, 'version' => '7.19.0', 'route' => '/sgap/v1/snapshot'], false);
sgci_check('cc: silent for 5 h is stale', SGAP_CC::status()['state'] === 'stale' && str_contains(SGAP_CC::problem(), 'has not called for 5 h'));
sgci_check('cc: self-check reports the silence', in_array(SGAP_CC::problem(), SGAP_Auto::health()['problems'], true));
delete_option(SGAP_CC::SEEN);

/* --- Self-update from GitHub (GitHub mocked; the "new" version is this plugin relabelled 9.9.9) --- */
$plugin_dir = WP_PLUGIN_DIR . '/steamgears-autopilot';
$new_zip = wp_tempnam('sgap-update.zip');
$zip = new ZipArchive();
$zip->open($new_zip, ZipArchive::OVERWRITE);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin_dir, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    $local = 'steamgears-autopilot/' . ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($plugin_dir))), '/');
    $body = file_get_contents($file->getPathname());
    if ($local === 'steamgears-autopilot/steamgears-autopilot.php') {
        $body = preg_replace('/^\s*\* Version: .*$/m', ' * Version: 9.9.9', $body);
    }
    $zip->addFromString($local, $body);
}
$zip->close();
$GLOBALS['sgci_update_zip'] = $new_zip;
$sgci_package = SGAP_Updater::package_url('9.9.9');
$sgci_sha = hash_file('sha256', $new_zip);
add_filter('pre_http_request', function ($pre, $args, $url) use ($sgci_package, $sgci_sha) {
    if ($url === SGAP_Updater::API) {
        $body = json_encode([
            'tag_name' => 'v9.9.9',
            'html_url' => 'https://github.com/humle93/steamgears-site/releases/tag/v9.9.9',
            'body' => 'Test release: the package is this plugin relabelled 9.9.9.',
            'assets' => [
                ['name' => 'steamgears-autopilot-v9.9.9.zip', 'browser_download_url' => $sgci_package],
                ['name' => 'steamgears-autopilot-v9.9.9.zip.sha256', 'browser_download_url' => $sgci_package . '.sha256'],
            ],
        ]);
        return ['headers' => [], 'body' => $body, 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => [], 'filename' => null];
    }
    if ($url === $sgci_package . '.sha256') {
        return ['headers' => [], 'body' => $sgci_sha . "  steamgears-autopilot-v9.9.9.zip\n", 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => [], 'filename' => null];
    }
    if ($url === $sgci_package) {
        if (!empty($args['stream']) && !empty($args['filename'])) {
            copy($GLOBALS['sgci_update_zip'], $args['filename']);
        }
        return ['headers' => ['content-type' => 'application/zip'], 'body' => '', 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => [], 'filename' => $args['filename'] ?? null];
    }
    return $pre;
}, 10, 3);
delete_site_transient(SGAP_Updater::CACHE);
sgci_check('update: GitHub version read', SGAP_Updater::remote_version(true) === '9.9.9');
$transient = SGAP_Updater::inject_update((object) ['response' => [], 'no_update' => []]);
$entry = $transient->response[SGAP_Updater::basename()] ?? null;
sgci_check('update: shown in WordPress updates with the GitHub package', $entry && $entry->new_version === '9.9.9'
    && $entry->package === SGAP_Updater::package_url('9.9.9'), $entry);
$info = SGAP_Updater::plugin_info(false, 'plugin_information', (object) ['slug' => 'steamgears-autopilot']);
sgci_check('update: "View details" info', is_object($info) && $info->version === '9.9.9');
$report = SGAP_Updater::run();
$installed = get_file_data($plugin_dir . '/steamgears-autopilot.php', ['Version' => 'Version']);
sgci_check('update: Update now installs the GitHub version', $report['updated'] === true && $installed['Version'] === '9.9.9', [$report, $installed]);
sgci_check('update: plugin still active afterwards', is_plugin_active(SGAP_Updater::basename()));
sgci_check('update: all plugin files still there', file_exists($plugin_dir . '/includes/updater.php') && file_exists($plugin_dir . '/uninstall.php'));
if (function_exists('wp_get_ability')) {
    $r = wp_get_ability('steamgears-autopilot/update')->execute();
    sgci_check('update: available as Claude tool', is_array($r) && ($r['to'] ?? '') === '9.9.9' && isset($r['message']), $r);
}
remove_all_filters('pre_http_request');

/* --- 7.102.0: Instagram gets a JPEG copy of a PNG/WebP image --- */
$ig_up = wp_upload_dir();
$ig_png = trailingslashit($ig_up['path']) . 'sgci-ig-test.png';
$ig_im = imagecreatetruecolor(1200, 800);
imagefill($ig_im, 0, 0, imagecolorallocate($ig_im, 180, 120, 40));
imagepng($ig_im, $ig_png);
imagedestroy($ig_im);
$ig_url = trailingslashit($ig_up['url']) . 'sgci-ig-test.png';
$ig_jpeg = SGAP_IGImage::jpeg($ig_url);
$ig_path = SGAP_IGImage::local_path($ig_jpeg);
sgci_check('ig-image: a PNG gets a -ig.jpg copy', $ig_jpeg === trailingslashit($ig_up['url']) . 'sgci-ig-test-png-ig.jpg' && is_file($ig_path), $ig_jpeg);
$ig_info = is_file($ig_path) ? getimagesize($ig_path) : [];
sgci_check('ig-image: the copy really is a 1200×800 JPEG', ($ig_info['mime'] ?? '') === 'image/jpeg' && ($ig_info[0] ?? 0) === 1200 && ($ig_info[1] ?? 0) === 800, $ig_info);
sgci_check('ig-image: the copy keeps the real size for the Instagram checks', SGAP_IGImage::dimensions($ig_jpeg) === [1200, 800] && SGAP_Preflight::image_info($ig_jpeg)['width'] === 1200);
sgci_check('ig-image: the original is untouched', is_file($ig_png) && (getimagesize($ig_png)['mime'] ?? '') === 'image/png');
$ig_again = SGAP_IGImage::jpeg($ig_url);
sgci_check('ig-image: a second call reuses the copy', $ig_again === $ig_jpeg);
$ig_q = SGAP_Queue::add(['channel' => 'instagram', 'title' => 'CI ig jpeg', 'destination_url' => home_url('/ig-jpeg/'), 'body' => 'x', 'image_url' => $ig_url]);
$ig_row = is_array($ig_q) ? $wpdb->get_row($wpdb->prepare("SELECT image_url FROM {$wpdb->prefix}sgap_queue WHERE id = %d", (int) $ig_q['id']), ARRAY_A) : [];
sgci_check('ig-image: an Instagram queue item is saved with the JPEG and no JPEG warning', is_array($ig_q) && ($ig_row['image_url'] ?? '') === $ig_jpeg && !preg_grep('/only accepts JPEG/', (array) ($ig_q['warnings'] ?? [])), $ig_q);
$fb_q = SGAP_Queue::add(['channel' => 'facebook', 'title' => 'CI fb keeps png', 'destination_url' => home_url('/fb-png/'), 'body' => 'x', 'image_url' => $ig_url]);
$fb_row = is_array($fb_q) ? $wpdb->get_row($wpdb->prepare("SELECT image_url FROM {$wpdb->prefix}sgap_queue WHERE id = %d", (int) $fb_q['id']), ARRAY_A) : [];
sgci_check('ig-image: other channels keep their image as it was', ($fb_row['image_url'] ?? '') === $ig_url, $fb_row);
@unlink($ig_png);
@unlink($ig_path);

/* --- P47 (7.118.3): Command Center REST bridge contract on real WordPress + MySQL --- */
wp_set_current_user((int) $admin[0]);
$p47_prev_blogname = get_option('blogname');
$p47_prev_blogdesc = get_option('blogdescription');

$p47_op_missing = sgci_rest('GET', '/operations/nonexistent-op-1');
sgci_check('p47 operations: unknown op returns found=false', $p47_op_missing->get_status() === 200
    && ($p47_op_missing->get_data()['found'] ?? true) === false
    && ($p47_op_missing->get_data()['status'] ?? '') === 'unknown', $p47_op_missing->get_data());

$p47_dry = sgci_rest('POST', '/niche', [
    'apply' => false,
    'site_name' => 'CI Niche Dry',
    'categories' => [['name' => 'CI Dry Cat', 'slug' => 'ci-dry-cat']]
]);
sgci_check('p47 niche: dry-run does not modify site name or terms', $p47_dry->get_status() === 200
    && ($p47_dry->get_data()['applied'] ?? true) === false
    && get_option('blogname') === $p47_prev_blogname
    && !get_term_by('slug', 'ci-dry-cat', 'category'), $p47_dry->get_data());

$p47_niche_req = new WP_REST_Request('POST', '/sgap/v1/niche');
$p47_niche_req->set_header('X-Op-Id', 'ci-niche-op-1');
$p47_niche_req->set_param('apply', true);
$p47_niche_req->set_param('site_name', 'CI Niche Live');
$p47_niche_req->set_param('tagline', 'CI Niche Tagline');
$p47_niche_req->set_param('categories', [['name' => 'CI Niche Cat', 'slug' => 'ci-niche-cat', 'description' => 'CI desc']]);
$p47_niche_req->set_param('design', ['primary_color' => '#123456', 'heading_font' => 'Georgia']);
$p47_niche_res = rest_do_request($p47_niche_req);
$p47_nd = $p47_niche_res->get_data();
$p47_pid0 = (int) ($p47_nd['created_page_ids'][0] ?? 0);
sgci_check('p47 niche: apply creates category + draft trust pages and records operation', $p47_niche_res->get_status() === 200
    && ($p47_nd['applied'] ?? false) === true && ($p47_nd['categories_created'] ?? 0) === 1
    && (($p47_nd['pages_created'] ?? 0) + ($p47_nd['pages_existing'] ?? 0)) === 3
    && ($p47_nd['pages_created'] ?? 0) >= 2 && ($p47_nd['pages_status'] ?? '') === 'draft'
    && $p47_pid0 > 0 && get_post_status($p47_pid0) === 'draft'
    && get_option('blogname') === 'CI Niche Live', $p47_nd);

$p47_replay_req = new WP_REST_Request('POST', '/sgap/v1/niche');
$p47_replay_req->set_header('X-Op-Id', 'ci-niche-op-1');
$p47_replay_req->set_param('apply', true);
$p47_replay_res = rest_do_request($p47_replay_req);
sgci_check('p47 niche: X-Op-Id replay returns cached response with replayed=true', ($p47_replay_res->get_data()['replayed'] ?? false) === true
    && ($p47_replay_res->get_data()['run_id'] ?? '') === ($p47_nd['run_id'] ?? 'x'), $p47_replay_res->get_data());

$p47_op_found = sgci_rest('GET', '/operations/ci-niche-op-1');
sgci_check('p47 operations: GET /operations/ci-niche-op-1 returns completed status', $p47_op_found->get_status() === 200
    && ($p47_op_found->get_data()['found'] ?? false) === true && ($p47_op_found->get_data()['status'] ?? '') === 'completed', $p47_op_found->get_data());

$p47_runs = sgci_rest('GET', '/niche/runs');
sgci_check('p47 niche: GET /niche/runs lists the run', $p47_runs->get_status() === 200
    && count((array) ($p47_runs->get_data()['runs'] ?? [])) >= 1, $p47_runs->get_data());

$p47_rb = sgci_rest('POST', '/niche/rollback', ['run_id' => $p47_nd['run_id'] ?? '']);
sgci_check('p47 niche: rollback restores blogname and deletes created term + draft pages', $p47_rb->get_status() === 200
    && ($p47_rb->get_data()['rolled_back'] ?? false) === true
    && get_option('blogname') === $p47_prev_blogname
    && get_option('blogdescription') === $p47_prev_blogdesc
    && !get_term_by('slug', 'ci-niche-cat', 'category')
    && !get_post($p47_pid0), $p47_rb->get_data());

$p47_snap_req = new WP_REST_Request('GET', '/sgap/v1/snapshot');
$p47_snap_req->set_header('X-Request-Id', 'ci-snap-99');
$p47_snap_res = rest_do_request($p47_snap_req);
sgci_check('p47 snapshot: returns top-level site_url and request_id', $p47_snap_res->get_status() === 200
    && ($p47_snap_res->get_data()['site_url'] ?? '') === home_url('/')
    && ($p47_snap_res->get_data()['request_id'] ?? '') === 'ci-snap-99', $p47_snap_res->get_status());

if (class_exists('WP_Application_Passwords')) {
    $cc_pw = WP_Application_Passwords::create_new_application_password((int) $admin[0], ['name' => SGAP_CC_Pair::APP_NAME]);
    $other_pw = WP_Application_Passwords::create_new_application_password((int) $admin[0], ['name' => 'CI Keep Me']);
    $unpair_res = sgci_rest('POST', '/unpair');
    $remaining = WP_Application_Passwords::get_user_application_passwords((int) $admin[0]);
    $names_left = array_column($remaining, 'name');
    sgci_check('p47 unpair: revokes Command Center password and preserves others', $unpair_res->get_status() === 200
        && ($unpair_res->get_data()['revoked'] ?? 0) >= 1
        && !in_array(SGAP_CC_Pair::APP_NAME, $names_left, true)
        && in_array('CI Keep Me', $names_left, true), $unpair_res->get_data());
    if (is_array($other_pw) && !empty($other_pw[1]['uuid'])) {
        WP_Application_Passwords::delete_application_password((int) $admin[0], (string) $other_pw[1]['uuid']);
    }
}

if (function_exists('wp_get_ability')) {
    $mp_ability = wp_get_ability('steamgears-autopilot/manage-plugin');
    $mp_idemp = $mp_ability ? $mp_ability->execute(['slug' => 'steamgears-autopilot', 'activate' => true]) : null;
    sgci_check('p47 manage-plugin: {slug, activate: true} passes ability schema and returns idempotent active', is_array($mp_idemp)
        && ($mp_idemp['ok'] ?? false) === true && ($mp_idemp['already_installed'] ?? false) === true
        && ($mp_idemp['status'] ?? '') === 'active', $mp_idemp);
    $mp_err = $mp_ability ? $mp_ability->execute(['action' => 'install', 'plugin' => 'steamgears-autopilot', 'activate' => false]) : null;
    sgci_check('p47 manage-plugin: already installed with activate=false preserves sgap_installed error', is_wp_error($mp_err)
        && $mp_err->get_error_code() === 'sgap_installed');
}

if ($GLOBALS['sgci_failed']) {
    WP_CLI::error('Integration checks failed.');
}
WP_CLI::success('All integration checks passed.');
