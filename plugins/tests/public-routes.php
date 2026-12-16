<?php
/**
 * 7.120.9 checks: the self-check names a filter that refuses the site's public REST routes.
 * The refusing callback copies what steamgears.eu ran 16/12 2026 (a hotfix outside the plugin
 * answering 401 "sgap_rest_unauthorized" to every anonymous /wp-json/sgap/ request).
 * Required from smoke.php, so check() and the stubs exist. No network, no WordPress.
 */

$pr_routes = [
    '/sgap/v1/tick'                   => [['methods' => 'GET', 'permission_callback' => '__return_true']],
    '/sgap/v1/pair'                   => [['methods' => 'POST', 'permission_callback' => '__return_true']],
    '/sgap/v1/snapshot'               => [['methods' => 'GET', 'permission_callback' => ['SGAP_REST', 'can']]],
    '/sgap/v1/drafts/(?P<id>\d+)'     => [['methods' => 'GET', 'permission_callback' => '__return_true']],
    '/sgap/v1/mixed'                  => [['permission_callback' => '__return_true'], ['permission_callback' => 'is_user_logged_in']],
    '/wp/v2/posts'                    => [['permission_callback' => '__return_true']],
    '/sgap/v1/openapi'                => ['methods' => 'GET', 'permission_callback' => '__return_true'],
];
check('public-routes: only open /sgap/ routes without path parameters are probed',
    SGAP_PublicRoutes::public_paths($pr_routes) === ['/sgap/v1/openapi', '/sgap/v1/pair', '/sgap/v1/tick']);

$pr_seen = [];
$pr_hotfix = static function ($result) use (&$pr_seen) {
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $pr_seen[] = $uri;
    if (stripos($uri, '/wp-json/sgap/') !== false) {
        return new WP_Error('sgap_rest_unauthorized', 'Authentication required.', ['status' => 401]);
    }
    return $result;
};
$pr_after = static function ($result) { $GLOBALS['pr_after_ran'] = true; return $result; };
$pr_cbs = [
    ['name' => 'passes', 'fn' => static fn($r) => $r],
    ['name' => 'SGAP_Hotfix_7120::quiet_anonymous_mcp_probes in wp-content/novamira-sandbox/sgap-hotfix-7120.php:198', 'fn' => $pr_hotfix],
    ['name' => 'after', 'fn' => $pr_after],
];

$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=sgap';
$hit = SGAP_PublicRoutes::culprit($pr_cbs, '/sgap/v1/tick');
check('public-routes: the refusing callback is named with code and message',
    ($hit['by'] ?? '') === 'SGAP_Hotfix_7120::quiet_anonymous_mcp_probes in wp-content/novamira-sandbox/sgap-hotfix-7120.php:198'
    && ($hit['code'] ?? '') === 'sgap_rest_unauthorized' && ($hit['message'] ?? '') === 'Authentication required.');
check('public-routes: the filter sees the REST path an anonymous caller would send', $pr_seen === ['/wp-json/sgap/v1/tick']);
check('public-routes: callbacks after the refusal do not run', empty($GLOBALS['pr_after_ran']));
check('public-routes: REQUEST_URI is restored', $_SERVER['REQUEST_URI'] === '/wp-admin/admin.php?page=sgap');

unset($_SERVER['REQUEST_URI']);
check('public-routes: a route the filter lets through gives no culprit',
    SGAP_PublicRoutes::culprit([['name' => 'passes', 'fn' => static fn($r) => $r]], '/sgap/v1/tick') === []
    && !array_key_exists('REQUEST_URI', $_SERVER));
check('public-routes: a callback that throws does not stop the walk',
    (SGAP_PublicRoutes::culprit([['name' => 'boom', 'fn' => static function () { throw new RuntimeException('x'); }], $pr_cbs[1]], '/sgap/v1/pair')['by'] ?? '') === $pr_cbs[1]['name']);

$pr_blocked = [
    ['path' => '/sgap/v1/pair', 'code' => 'sgap_rest_unauthorized', 'message' => 'Authentication required.', 'by' => $pr_cbs[1]['name']],
    ['path' => '/sgap/v1/tick', 'code' => 'sgap_rest_unauthorized', 'message' => 'Authentication required.', 'by' => $pr_cbs[1]['name']],
];
$p = SGAP_PublicRoutes::problem($pr_blocked);
check('public-routes: the self-check line names the routes and the culprit',
    str_starts_with($p, 'Public REST routes refuse callers without a login: /sgap/v1/pair, /sgap/v1/tick (sgap_rest_unauthorized "Authentication required." from SGAP_Hotfix_7120::quiet_anonymous_mcp_probes in wp-content/novamira-sandbox/sgap-hotfix-7120.php:198).'));
check('public-routes: the line says what stops (cron tick and link code)',
    str_contains($p, 'external cron tick stops') && str_contains($p, 'Command Center cannot connect with a link code'));
check('public-routes: nothing blocked gives no line', SGAP_PublicRoutes::problem([]) === '');

$pr_five = [];
foreach (['/sgap/v1/a', '/sgap/v1/b', '/sgap/v1/c', '/sgap/v1/d', '/sgap/v1/e'] as $pth) {
    $pr_five[] = ['path' => $pth, 'code' => 'x', 'message' => 'y', 'by' => 'z'];
}
$p5 = SGAP_PublicRoutes::problem($pr_five);
check('public-routes: at most three routes are named, the rest counted', str_contains($p5, '/sgap/v1/c and 2 more') && !str_contains($p5, '/sgap/v1/d'));

check('public-routes: a named function gets its file and line', str_contains(SGAP_PublicRoutes::name('sgap_test_named_fn_7120'), 'sgap_test_named_fn_7120 in '));
check('public-routes: an internal function is named without a file', SGAP_PublicRoutes::name('strlen') === 'strlen');

// No hooked callbacks (smoke has no WP_Hook) means nothing to report.
check('public-routes: without callbacks the check stays quiet', SGAP_PublicRoutes::callbacks() === [] && SGAP_PublicRoutes::problem() === '');

$GLOBALS['wp_filter']['rest_authentication_errors'] = (object) ['callbacks' => [
    100 => [['function' => 'sgap_test_named_fn_7120']],
    5   => [['function' => 'strlen'], ['function' => 'no_such_function_7120']],
]];
$pr_order = array_map(static fn($c) => explode(' ', $c['name'])[0], SGAP_PublicRoutes::callbacks());
check('public-routes: callbacks run in priority order and unknown ones are skipped', $pr_order === ['strlen', 'sgap_test_named_fn_7120']);
unset($GLOBALS['wp_filter']['rest_authentication_errors']);

function sgap_test_named_fn_7120($r) { return $r; }
