<?php
/**
 * P32 (7.103.0): Instagram and Pinterest get a photo the page already has when it has no
 * featured image. Required from smoke.php, so the stubs and check() are there.
 */
if (!function_exists('wp_get_attachment_image_url')) {
    function wp_get_attachment_image_url($id, $size = 'thumbnail') { return $GLOBALS['attachment_url'][(int) $id] ?? false; }
}
$p28_host = $GLOBALS['test_home_host'] ?? null;
$GLOBALS['test_home_host'] = 'brygguiden.dk';
$p28_post = fn(int $id, string $html) => $GLOBALS['post_by_id'][$id] = (object) ['ID' => $id, 'post_title' => 'Guide ' . $id, 'post_content' => $html, 'post_status' => 'publish', 'post_type' => 'post', 'post_excerpt' => ''];

$GLOBALS['thumb'][9101] = 'https://brygguiden.dk/wp-content/uploads/featured.jpg';
$GLOBALS['postmeta'][9101]['rank_math_facebook_image'] = 'https://brygguiden.dk/wp-content/uploads/og.jpg';
check('P32 photo: the featured image still comes first', SGAP_Auto::photo_for_post(9101) === 'https://brygguiden.dk/wp-content/uploads/featured.jpg');

$p28_post(9102, '<p>Tekst</p>');
$GLOBALS['postmeta'][9102]['rank_math_facebook_image'] = 'https://www.brygguiden.dk/wp-content/uploads/og.webp';
check('P32 photo: without a featured image the Rank Math social image is used (www or not)', SGAP_Auto::photo_for_post(9102) === 'https://www.brygguiden.dk/wp-content/uploads/og.webp');

$p28_post(9104, '<!-- wp:image {"id":55} --><figure><img src="https://cdn.other.test/x.jpg" class="wp-image-55"/></figure><!-- /wp:image -->');
$GLOBALS['attachment_url'][55] = 'https://brygguiden.dk/wp-content/uploads/2026/11/v60-large.jpg';
check('P32 photo: an image block in the text gives its media-library file (large size)', SGAP_Auto::photo_for_post(9104) === 'https://brygguiden.dk/wp-content/uploads/2026/11/v60-large.jpg');

$p28_post(9105, '<p><img alt="" src="https://cdn.other.test/hot.jpg"></p><p><img src="https://brygguiden.dk/wp-content/uploads/aeropress.png?ver=2&amp;x=1" alt=""></p>');
check('P32 photo: the first <img> on the site\'s own domain is used, another server is skipped',
    SGAP_Auto::photo_for_post(9105) === 'https://brygguiden.dk/wp-content/uploads/aeropress.png?ver=2&x=1');

$p28_post(9106, '<p><img src="https://cdn.other.test/only.jpg"></p><p><img src="https://brygguiden.dk/feed/"></p>');
$GLOBALS['postmeta'][9106]['rank_math_facebook_image'] = 'https://evil.test/og.jpg';
check('P32 photo: nothing usable → empty, so the queue still names the fix', SGAP_Auto::photo_for_post(9106) === '' && SGAP_Auto::photo_for_post(0) === '');
check('P32 photo: own_image wants http(s), the site\'s host and an image file',
    SGAP_Auto::own_image('https://brygguiden.dk/a.JPEG') && !SGAP_Auto::own_image('javascript:alert(1).jpg')
    && !SGAP_Auto::own_image('https://brygguiden.dk.evil.test/a.jpg') && !SGAP_Auto::own_image('https://brygguiden.dk/a.php'));
check('P32 photo: the queue filter fills a row from its post, and keeps a photo the row already has',
    SGAP_Auto::photo_for_queue_item('', ['post_id' => 9105]) === 'https://brygguiden.dk/wp-content/uploads/aeropress.png?ver=2&x=1'
    && SGAP_Auto::photo_for_queue_item('https://brygguiden.dk/own.jpg', ['post_id' => 9105]) === 'https://brygguiden.dk/own.jpg');
$p28_src = file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/core.php') . file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/evergreen.php');
check('P32 photo: an AI draft and an evergreen repost use the same photo search', substr_count($p28_src, 'SGAP_Auto::photo_for_post(') === 2);

// P34 (7.106.0): failed photo-less posts are queued again once the page has a photo.
global $wpdb;
$p34_rows = $GLOBALS['rows'] ?? null;
$p34_next = $wpdb->next ?? null;
unset($GLOBALS['opts'][SGAP_Auto::PHOTO_REVIVED], $GLOBALS['opts'][SGAP_Auto::PHOTO_CURSOR]);
$GLOBALS['rows'] = [
    (object) ['id' => 301, 'post_id' => 9105, 'fingerprint' => 'fp-a'],
    (object) ['id' => 302, 'post_id' => 9106, 'fingerprint' => 'fp-b'],
    (object) ['id' => 303, 'post_id' => 9105, 'fingerprint' => 'fp-c'],
];
$wpdb->log = [];
$wpdb->next = [0, 301, 1]; // 301: no twin, row exists · 303: a twin is queued
$p34 = SGAP_Auto::revive_photo_failures();
$p34_log = implode("\n", $wpdb->log);
check('P34 revive: only failed rows with the "needs a photo:" error are read',
    str_contains($p34_log, "status = 'failed' AND error LIKE '%needs a photo:%'"));
check('P34 revive: a row whose page now has a photo is queued again with fresh attempts',
    $p34['revived'] === [301] && str_contains($p34_log, '"status":"queued","attempts":0'));
check('P34 revive: the photo found is written on the row first, so direct/Publer publishing sees it (Codex #60)',
    str_contains($p34_log, 'UPDATE wp_sgap_queue {"image_url":"https:\\/\\/brygguiden.dk\\/wp-content\\/uploads\\/aeropress.png?ver=2&x=1"}')
    && strpos($p34_log, '"image_url"') < strpos($p34_log, '"status":"queued"'));
check('P34 revive: a short scan wraps the cursor back to the newest failures', (int) ($GLOBALS['opts'][SGAP_Auto::PHOTO_CURSOR] ?? -1) === 0);
check('P34 revive: a page still without a photo stays failed', $p34['no_photo'] === 1);
check('P34 revive: a row whose post is queued again under the same fingerprint is left alone',
    $p34['duplicate'] === 1 && str_contains($p34_log, "fingerprint = 'fp-c'"));
check('P34 revive: revived ids are remembered', ($GLOBALS['opts'][SGAP_Auto::PHOTO_REVIVED] ?? []) === [301]);
$wpdb->log = [];
$wpdb->next = [1];
$p34b = SGAP_Auto::revive_photo_failures();
check('P34 revive: a row is revived at most once, so a post that fails again does not loop',
    $p34b['revived'] === [] && $p34b['already'] === 1 && !str_contains(implode("\n", $wpdb->log), 'UPDATE'));
$wpdb->log = [];
$wpdb->next = [1];
SGAP_Auto::revive_photo_failures(3);
check('P34 revive: a full page of skipped rows moves the cursor to older failures (Codex #60)', (int) ($GLOBALS['opts'][SGAP_Auto::PHOTO_CURSOR] ?? 0) === 301);
$wpdb->log = [];
$wpdb->next = [1];
SGAP_Auto::revive_photo_failures(3);
$p34_log = implode("\n", $wpdb->log);
check('P34 revive: the next scan starts below the cursor and leaves revived ids out',
    str_contains($p34_log, 'AND id < 301 AND id NOT IN (301) ORDER BY id DESC LIMIT 3'));
unset($GLOBALS['opts'][SGAP_Auto::PHOTO_CURSOR]);
$p34_src = file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/automation.php');
check('P34 revive: the daily health check runs it', preg_match('/function health\(\): array \{.*?self::revive_photo_failures\(\)/s', $p34_src) === 1);
unset($GLOBALS['opts'][SGAP_Auto::PHOTO_REVIVED]);
if ($p34_rows === null) { unset($GLOBALS['rows']); } else { $GLOBALS['rows'] = $p34_rows; }
$wpdb->next = $p34_next;

if ($p28_host === null) { unset($GLOBALS['test_home_host']); } else { $GLOBALS['test_home_host'] = $p28_host; }
