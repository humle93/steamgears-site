<?php
/**
 * P47 (7.118.3): Cross-repo Command Center REST bridge contract tests.
 * Required from smoke.php, so $GLOBALS['opts'], WP stubs and check() are already here.
 */

$p47_saved_opts = $GLOBALS['opts'];
$p47_saved_autoload = $GLOBALS['autoload'] ?? [];
$p47_saved_routes = $GLOBALS['routes'] ?? [];
$p47_saved_posts = $GLOBALS['test_posts'] ?? [];
$p47_saved_post_store = $GLOBALS['test_post_store'] ?? false;
$p47_saved_term_store = $GLOBALS['test_term_store'] ?? false;
$p47_saved_terms = $GLOBALS['test_terms'] ?? [];
$p47_saved_locale = $GLOBALS['test_locale'] ?? null;
$p47_saved_app_passwords = $GLOBALS['test_app_passwords'] ?? [];
$p47_saved_insecure = $GLOBALS['p24_insecure'] ?? null;
$p47_saved_deny = $GLOBALS['deny_caps'] ?? null;
$p47_saved_logged_in = $GLOBALS['logged_in'] ?? null;

// Guarded plugin-admin stubs so SGAP_AdminTools::manage_plugin() executes end-to-end under smoke.php.
if (!function_exists('get_plugins')) {
    function get_plugins() { return $GLOBALS['p47_plugins'] ?? []; }
}
if (!function_exists('is_plugin_active')) {
    function is_plugin_active($file) { return !empty($GLOBALS['p47_active_plugins'][$file]); }
}
if (!function_exists('activate_plugin')) {
    function activate_plugin($file, $redirect = '', $network_wide = false, $silent = false) {
        $GLOBALS['p47_activate_calls'][] = $file;
        $GLOBALS['p47_active_plugins'][$file] = true;
        return null;
    }
}
if (!function_exists('deactivate_plugins')) {
    function deactivate_plugins($file) {
        unset($GLOBALS['p47_active_plugins'][$file]);
    }
}
if (!function_exists('wp_clean_plugins_cache')) {
    function wp_clean_plugins_cache($clear_update_cache = true) {}
}
if (!function_exists('wp_update_plugins')) {
    function wp_update_plugins() {}
}
if (!function_exists('plugins_api')) {
    function plugins_api($action, $args = []) {
        $slug = is_object($args) ? ($args->slug ?? '') : ($args['slug'] ?? '');
        $GLOBALS['p47_plugins_api_calls'][] = $slug;
        if (isset($GLOBALS['p47_plugins_api_map'][$slug])) {
            return $GLOBALS['p47_plugins_api_map'][$slug];
        }
        return new WP_Error('plugins_api_failed', 'Not found');
    }
}
if (!class_exists('WP_Ajax_Upgrader_Skin')) {
    class WP_Ajax_Upgrader_Skin {
        public function get_error_messages() { return ''; }
    }
}
if (!class_exists('Plugin_Upgrader')) {
    class Plugin_Upgrader {
        public function __construct($skin = null) {}
        public function install($package) {
            $GLOBALS['p47_upgrader_installs'][] = $package;
            if (!empty($GLOBALS['p47_next_install_plugin'])) {
                [$file, $data] = $GLOBALS['p47_next_install_plugin'];
                $GLOBALS['p47_plugins'][$file] = $data;
            }
            return true;
        }
        public function upgrade($plugin) { return true; }
    }
}

/* ---------------- 1. Loading & route registration ---------------- */
$p47_main_src = (string) file_get_contents(__DIR__ . '/../steamgears-autopilot/steamgears-autopilot.php');
$p47_ops_src = (string) file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/operations.php');
$p47_niche_src = (string) file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/niche-deploy.php');

check('7.118.3 P47: operations.php and niche-deploy.php are required and initialized in steamgears-autopilot.php',
    class_exists('SGAP_Operations') && class_exists('SGAP_Niche_Deploy')
    && str_contains($p47_main_src, "require_once __DIR__ . '/includes/operations.php';")
    && str_contains($p47_main_src, "require_once __DIR__ . '/includes/niche-deploy.php';")
    && str_contains($p47_main_src, 'SGAP_Operations::init();')
    && str_contains($p47_main_src, 'SGAP_Niche_Deploy::init();'));

$p47_strip_comments = static fn(string $s): string => (string) preg_replace('/\/\*.*?\*\/|\/\/[^\n]*/s', '', $s);
check('7.118.3 P47: operations and niche-deploy have ABSPATH guard and zero WooCommerce coupling',
    str_contains($p47_ops_src, "defined('ABSPATH')") && str_contains($p47_niche_src, "defined('ABSPATH')")
    && !preg_match('/woocommerce|product_cat|wc_get_product|\bwc_/i', $p47_strip_comments($p47_ops_src . $p47_niche_src)));

$GLOBALS['routes'] = [];
SGAP_Operations::routes();
SGAP_Niche_Deploy::routes();
SGAP_CC_Pair::routes();
$p47_routes = $GLOBALS['routes'][SGAP_REST::NS] ?? [];
check('7.118.3 P47: all bridge routes registered on sgap/v1',
    in_array('/operations/(?P<op_id>[A-Za-z0-9._:-]{1,96})', $p47_routes, true)
    && in_array('/niche', $p47_routes, true)
    && in_array('/niche/draft', $p47_routes, true)
    && in_array('/niche/rollback', $p47_routes, true)
    && in_array('/niche/runs', $p47_routes, true)
    && in_array('/unpair', $p47_routes, true));

/* ---------------- 2. SGAP_Operations idempotency log ---------------- */
delete_option(SGAP_Operations::OPTION);
unset($_SERVER['HTTP_X_OP_ID']);

check('7.118.3 operations: validates op_id regex and rejects bad ids',
    SGAP_Operations::valid_op_id('cc-op_1.2:abc')
    && !SGAP_Operations::valid_op_id('')
    && !SGAP_Operations::valid_op_id('bad space')
    && !SGAP_Operations::valid_op_id('../etc/passwd')
    && !SGAP_Operations::valid_op_id(str_repeat('a', 97)));

$req_hdr = new WP_REST_Request(['op_id' => 'from-param'], ['X-Op-Id' => 'from-header']);
$_SERVER['HTTP_X_OP_ID'] = 'from-server';
check('7.118.3 operations: header_op_id prefers WP_REST_Request header, then $_SERVER, then param',
    SGAP_Operations::header_op_id($req_hdr) === 'from-header'
    && SGAP_Operations::header_op_id(new WP_REST_Request(['op_id' => 'from-param'])) === 'from-server'
    && (function () {
        unset($_SERVER['HTTP_X_OP_ID']);
        return SGAP_Operations::header_op_id(new WP_REST_Request(['op_id' => 'from-param'])) === 'from-param'
            && SGAP_Operations::header_op_id(['op_id' => 'arr-op']) === 'arr-op'
            && SGAP_Operations::header_op_id('str-op') === 'str-op'
            && SGAP_Operations::header_op_id('bad op!') === '';
    })());

SGAP_Operations::record('op-ttl-1', 'niche', 'completed', ['ok' => true, 'run_id' => 'r1'], 10000);
check('7.118.3 operations: stored non-autoloaded and expires after 7 days',
    ($GLOBALS['autoload'][SGAP_Operations::OPTION] ?? null) === false
    && SGAP_Operations::get('op-ttl-1', 10000 + SGAP_Operations::TTL)['action'] === 'niche'
    && SGAP_Operations::get('op-ttl-1', 10000 + SGAP_Operations::TTL + 1) === null);

delete_option(SGAP_Operations::OPTION);
for ($i = 1; $i <= 105; $i++) {
    SGAP_Operations::record('ring-' . $i, 'niche', 'completed', ['idx' => $i], 20000 + $i);
}
$p47_ring = get_option(SGAP_Operations::OPTION);
check('7.118.3 operations: ring buffer caps at 100 entries keeping newest',
    is_array($p47_ring) && count($p47_ring) === 100
    && !isset($p47_ring['ring-1'], $p47_ring['ring-5'])
    && isset($p47_ring['ring-6'], $p47_ring['ring-105']));

delete_option(SGAP_Operations::OPTION);
SGAP_Operations::record('op-rest-1', 'niche', 'completed', ['ok' => true, 'run_id' => 'n1']);
$op_found = SGAP_Operations::rest_get(new WP_REST_Request(['op_id' => 'op-rest-1']));
$op_missing = SGAP_Operations::rest_get(new WP_REST_Request(['op_id' => 'op-none']));
check('7.118.3 operations: GET /operations/{op_id} returns found and unknown shapes',
    $op_found['ok'] === true && $op_found['found'] === true && $op_found['status'] === 'completed'
    && $op_found['action'] === 'niche' && ($op_found['result']['run_id'] ?? '') === 'n1'
    && $op_missing === ['ok' => true, 'found' => false, 'op_id' => 'op-none', 'status' => 'unknown']);

$GLOBALS['deny_caps'] = ['manage_options'];
check('7.118.3 operations: edit_posts alone is allowed for read', SGAP_Operations::can_read() === true);
$GLOBALS['deny_caps'] = ['manage_options', 'edit_posts'];
check('7.118.3 operations: denied when lacking both manage_options and edit_posts', SGAP_Operations::can_read() === false);
unset($GLOBALS['deny_caps']);

/* ---------------- 3. SGAP_Niche_Deploy dry-run, apply, replay, rollback ---------------- */
$GLOBALS['test_post_store'] = true;
$GLOBALS['test_term_store'] = true;
$GLOBALS['test_posts'] = [];
$GLOBALS['test_terms'] = ['category' => [
    1 => (object) ['term_id' => 1, 'name' => 'Existing Cat', 'slug' => 'existing-cat', 'description' => 'Old desc', 'taxonomy' => 'category']
]];
$GLOBALS['updated_terms'] = [];
$GLOBALS['deleted_terms'] = [];
$GLOBALS['deleted_posts'] = [];
delete_option(SGAP_Niche_Deploy::DESIGN_OPTION);
delete_option(SGAP_Niche_Deploy::RUNS_OPTION);
delete_option(SGAP_Operations::OPTION);
update_option('blogname', 'Old Site');
update_option('blogdescription', 'Old Tagline');
$GLOBALS['test_locale'] = 'da_DK';

$dry_req = new WP_REST_Request([
    'apply' => false,
    'site_name' => 'Kaffe Univers',
    'tagline' => 'Alt om hjemmebryg',
    'categories' => [
        ['name' => 'Espressomaskiner', 'slug' => 'espressomaskiner', 'description' => 'Test og guides']
    ],
    'design' => [
        'primary_color' => '#2c1810',
        'secondary_color' => '#c89b3c',
        'background_color' => '#faf6f0',
        'text_color' => '#1a1a1a',
        'heading_font' => 'Playfair Display',
        'body_font' => 'Inter'
    ]
], ['X-Op-Id' => 'niche-dry-1']);
$dry_res = SGAP_Niche_Deploy::rest_niche($dry_req);
check('7.118.3 niche: dry-run returns preview without modifying options, terms, posts or operations',
    $dry_res['ok'] === true && $dry_res['applied'] === false && $dry_res['site_name'] === 'Kaffe Univers'
    && count($dry_res['categories']) === 1 && count($dry_res['pages']) === 3
    && get_option('blogname') === 'Old Site'
    && get_option(SGAP_Niche_Deploy::DESIGN_OPTION) === false
    && count($GLOBALS['test_terms']['category']) === 1
    && $GLOBALS['test_posts'] === []
    && SGAP_Operations::get('niche-dry-1') === null);

// Pre-create one Danish trust page so we verify idempotency does not duplicate or overwrite it.
$pre_about_id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Eksisterende Om Os', 'post_name' => 'om-os', 'post_content' => 'Bevar mig']);

$apply_req = new WP_REST_Request([
    'apply' => true,
    'site_name' => 'Kaffe Univers',
    'tagline' => 'Alt om hjemmebryg',
    'categories' => [
        ['name' => 'Existing Cat', 'slug' => 'existing-cat', 'description' => 'Updated desc'],
        ['name' => 'Kaffekværne', 'slug' => 'kaffekvaerne', 'description' => 'Kværne til hjemmet']
    ],
    'design' => [
        'primary_color' => '#2c1810',
        'secondary_color' => 'invalid;injection:url(x)',
        'background_color' => '#faf6f0',
        'text_color' => '#1a1a1a',
        'heading_font' => 'Playfair Display',
        'body_font' => 'Inter'
    ]
], ['X-Op-Id' => 'niche-apply-1']);
$apply_res = SGAP_Niche_Deploy::rest_niche($apply_req);

$saved_design = get_option(SGAP_Niche_Deploy::DESIGN_OPTION);
$created_pids = $apply_res['created_page_ids'] ?? [];
$all_created_drafts = count($created_pids) === 2 && !in_array($pre_about_id, $created_pids, true)
    && ($GLOBALS['test_posts'][$created_pids[0]]->post_status ?? '') === 'draft'
    && ($GLOBALS['test_posts'][$created_pids[1]]->post_status ?? '') === 'draft';

check('7.118.3 niche: apply updates site metadata, sanitizes design (no autoload), creates/updates categories, creates missing DA trust pages strictly as drafts',
    $apply_res['ok'] === true && $apply_res['applied'] === true && !empty($apply_res['run_id'])
    && $apply_res['site_name'] === 'Kaffe Univers'
    && get_option('blogname') === 'Kaffe Univers'
    && get_option('blogdescription') === 'Alt om hjemmebryg'
    && ($GLOBALS['autoload'][SGAP_Niche_Deploy::DESIGN_OPTION] ?? null) === false
    && ($saved_design['primary_color'] ?? '') === '#2c1810' && !isset($saved_design['secondary_color'])
    && $apply_res['categories_created'] === 1 && $apply_res['categories_existing'] === 1
    && $GLOBALS['test_terms']['category'][1]->description === 'Updated desc'
    && $apply_res['pages_created'] === 2 && $apply_res['pages_existing'] === 1
    && $apply_res['pages_status'] === 'draft' && $all_created_drafts
    && ($GLOBALS['test_posts'][$pre_about_id]->post_content ?? '') === 'Bevar mig'
    && ($GLOBALS['autoload'][SGAP_Niche_Deploy::RUNS_OPTION] ?? null) === false
    && $apply_res['op_id'] === 'niche-apply-1');

$posts_count_before_replay = count($GLOBALS['test_posts']);
$replay_res = SGAP_Niche_Deploy::rest_niche($apply_req);
check('7.118.3 niche: replay with same X-Op-Id returns cached result with replayed=true and mutates nothing',
    ($replay_res['replayed'] ?? false) === true && $replay_res['run_id'] === $apply_res['run_id']
    && count($GLOBALS['test_posts']) === $posts_count_before_replay
    && count(SGAP_Niche_Deploy::rest_runs(new WP_REST_Request([]))['runs']) === 1);

// Publish one of the created draft pages before rollback: rollback must only delete still-draft pages.
$draft_kept_id = $created_pids[0];
$draft_delete_id = $created_pids[1];
$GLOBALS['test_posts'][$draft_kept_id]->post_status = 'publish';
$GLOBALS['poststatus'][$draft_kept_id] = 'publish';

$rb_res = SGAP_Niche_Deploy::rest_rollback(new WP_REST_Request(['run_id' => $apply_res['run_id']], ['X-Op-Id' => 'niche-rb-1']));
check('7.118.3 niche: rollback restores options, deletes only created terms and still-draft pages, keeps published and pre-existing',
    $rb_res['ok'] === true && $rb_res['rolled_back'] === true
    && get_option('blogname') === 'Old Site' && get_option('blogdescription') === 'Old Tagline'
    && get_option(SGAP_Niche_Deploy::DESIGN_OPTION) === false
    && isset($GLOBALS['test_terms']['category'][1])
    && count($GLOBALS['test_terms']['category']) === 1
    && isset($GLOBALS['test_posts'][$pre_about_id], $GLOBALS['test_posts'][$draft_kept_id])
    && !isset($GLOBALS['test_posts'][$draft_delete_id])
    && $rb_res['deleted_page_ids'] === [$draft_delete_id]
    && !empty(SGAP_Niche_Deploy::runs()[0]['rolled_back']));

$rb_replay = SGAP_Niche_Deploy::rest_rollback(new WP_REST_Request(['run_id' => $apply_res['run_id']], ['X-Op-Id' => 'niche-rb-1']));
check('7.118.3 niche: rollback replay with same X-Op-Id returns cached result with replayed=true',
    ($rb_replay['replayed'] ?? false) === true && $rb_replay['run_id'] === $apply_res['run_id']);

// Verify English locale default trust pages + explicit pages cap & max 10 runs ring buffer.
$GLOBALS['test_locale'] = 'en_US';
$en_preview = SGAP_Niche_Deploy::rest_niche(new WP_REST_Request(['apply' => false]));
check('7.118.3 niche: non-Danish locale uses about/privacy-policy/contact trust pages',
    array_column($en_preview['pages'], 'slug') === ['about', 'privacy-policy', 'contact']);
$explicit_res = SGAP_Niche_Deploy::rest_niche(new WP_REST_Request([
    'apply' => true,
    'pages' => [['title' => 'Editorial Policy', 'slug' => 'editorial-policy', 'content' => '<p>Draft only</p>', 'status' => 'publish']]
]));
$exp_pid = $explicit_res['created_page_ids'][0] ?? 0;
check('7.118.3 niche: explicit pages always created as draft even if status=publish requested',
    $exp_pid > 0 && ($GLOBALS['test_posts'][$exp_pid]->post_status ?? '') === 'draft');
for ($r = 0; $r < 12; $r++) {
    SGAP_Niche_Deploy::rest_niche(new WP_REST_Request(['apply' => true, 'site_name' => 'Site ' . $r, 'pages' => [['slug' => 'editorial-policy']]]));
}
check('7.118.3 niche: sgap_niche_runs keeps at most 10 runs', count(SGAP_Niche_Deploy::runs()) === 10);

/* ---------------- 4. SGAP_CC_Pair::unpair & POST /unpair ---------------- */
$GLOBALS['test_app_passwords'] = [
    7 => [
        ['uuid' => 'cc-1', 'name' => SGAP_CC_Pair::APP_NAME],
        ['uuid' => 'cc-2', 'name' => SGAP_CC_Pair::APP_NAME],
        ['uuid' => 'other-1', 'name' => 'Other Integration']
    ]
];
SGAP_Settings::set('command_center_url', 'https://cc.example.dk');
update_option('sgap_cc_sso_secret', 'secret-val', false);
update_option(SGAP_CC::LINK, ['url' => 'https://cc.example.dk', 'secret' => str_repeat('a', 32)], false);
update_option(SGAP_CC_Pair::CODE, ['hash' => 'abc', 'user' => 7, 'exp' => time() + 600], false);

$GLOBALS['p24_insecure'] = true;
$http_unpair = SGAP_CC_Pair::rest_unpair(new WP_REST_Request([]));
check('7.118.3 unpair: plain http is refused with 403 and revokes nothing',
    $http_unpair instanceof WP_Error && ($http_unpair->data['status'] ?? 0) === 403
    && count($GLOBALS['test_app_passwords'][7]) === 3
    && get_option('sgap_command_center_url') === 'https://cc.example.dk');
unset($GLOBALS['p24_insecure']);

$GLOBALS['logged_in'] = false;
check('7.118.3 unpair: permission callback rejects logged-out user', !SGAP_CC_Pair::can_unpair());
$GLOBALS['logged_in'] = true;
$GLOBALS['deny_caps'] = ['manage_options'];
check('7.118.3 unpair: permission callback rejects non-admin', !SGAP_CC_Pair::can_unpair());
unset($GLOBALS['deny_caps']);

$p47_unpaired_hook = null;
add_action('sgap_cc_unpaired', static function ($uid, $revoked) use (&$p47_unpaired_hook) {
    $p47_unpaired_hook = [$uid, $revoked];
});
$unpair_res = SGAP_CC_Pair::unpair(7);
check('7.118.3 unpair: revokes only Command Center app passwords, clears options, fires sgap_cc_unpaired',
    $unpair_res === ['ok' => true, 'revoked' => 2, 'site' => home_url('/')]
    && count($GLOBALS['test_app_passwords'][7]) === 1
    && $GLOBALS['test_app_passwords'][7][0]['uuid'] === 'other-1'
    && get_option('sgap_command_center_url') === ''
    && get_option('sgap_cc_sso_secret') === false
    && get_option(SGAP_CC::LINK) === false
    && get_option(SGAP_CC_Pair::CODE) === false
    && $p47_unpaired_hook === [7, 2]);

/* ---------------- 5. SGAP_AdminTools::manage_plugin slug alias & idempotency ---------------- */
delete_option(SGAP_Operations::OPTION);
unset($_SERVER['HTTP_X_OP_ID']);
$GLOBALS['p47_plugins'] = [];
$GLOBALS['p47_active_plugins'] = [];
$GLOBALS['p47_activate_calls'] = [];
$GLOBALS['p47_plugins_api_calls'] = [];
$GLOBALS['p47_upgrader_installs'] = [];
$GLOBALS['p47_plugins_api_map'] = [
    'rank-math' => (object) ['name' => 'Rank Math SEO', 'version' => '1.0.200', 'download_link' => 'https://downloads.wordpress.org/plugin/rank-math.zip'],
    'hello-dolly' => (object) ['name' => 'Hello Dolly', 'version' => '1.7.2', 'download_link' => 'https://downloads.wordpress.org/plugin/hello-dolly.zip']
];

$bad_act = SGAP_AdminTools::manage_plugin(['action' => 'nuke', 'plugin' => 'rank-math']);
$empty_act = SGAP_AdminTools::manage_plugin([]);
check('7.118.3 manage-plugin: rejects invalid or empty action/plugin with sgap_invalid_plugin_action',
    $bad_act instanceof WP_Error && $bad_act->get_error_code() === 'sgap_invalid_plugin_action'
    && $empty_act instanceof WP_Error && $empty_act->get_error_code() === 'sgap_invalid_plugin_action');

// Fresh install via {slug, activate: true, op_id}
$GLOBALS['p47_next_install_plugin'] = ['rank-math/rank-math.php', ['Name' => 'Rank Math SEO', 'Version' => '1.0.200']];
$_SERVER['HTTP_X_OP_ID'] = 'plugin-install-1';
$inst_res = SGAP_AdminTools::manage_plugin(['slug' => 'rank-math', 'activate' => true]);
check('7.118.3 manage-plugin: {slug, activate: true} installs, activates and returns ok/status/active',
    is_array($inst_res) && ($inst_res['ok'] ?? false) === true && ($inst_res['status'] ?? '') === 'active'
    && ($inst_res['installed'] ?? '') === 'rank-math/rank-math.php'
    && ($inst_res['name'] ?? '') === 'Rank Math SEO' && ($inst_res['version'] ?? '') === '1.0.200'
    && ($inst_res['active'] ?? false) === true);

$inst_replay = SGAP_AdminTools::manage_plugin(['slug' => 'rank-math', 'activate' => true]);
check('7.118.3 manage-plugin: X-Op-Id replay returns cached result with replayed=true without reinstalling',
    ($inst_replay['replayed'] ?? false) === true && ($inst_replay['installed'] ?? '') === 'rank-math/rank-math.php'
    && count($GLOBALS['p47_upgrader_installs']) === 1);
unset($_SERVER['HTTP_X_OP_ID']);

// Already-installed without X-Op-Id: activate=false preserves sgap_installed WP_Error; activate=true activates idempotently
$GLOBALS['p47_active_plugins']['rank-math/rank-math.php'] = false;
$dup_err = SGAP_AdminTools::manage_plugin(['action' => 'install', 'plugin' => 'rank-math', 'activate' => false]);
check('7.118.3 manage-plugin: already installed with activate=false preserves WP_Error(sgap_installed)',
    $dup_err instanceof WP_Error && $dup_err->get_error_code() === 'sgap_installed');

$GLOBALS['p47_activate_calls'] = [];
$already_ok = SGAP_AdminTools::manage_plugin(['slug' => 'rank-math', 'activate' => true]);
check('7.118.3 manage-plugin: already installed with activate=true activates idempotently',
    $already_ok === ['ok' => true, 'status' => 'active', 'installed' => 'rank-math/rank-math.php', 'active' => true, 'already_installed' => true]
    && $GLOBALS['p47_activate_calls'] === ['rank-math/rank-math.php']);

// Fresh install with activate=false returns status='installed' and active=false
$GLOBALS['p47_next_install_plugin'] = ['hello-dolly/hello.php', ['Name' => 'Hello Dolly', 'Version' => '1.7.2']];
$inst_no_act = SGAP_AdminTools::manage_plugin(['action' => 'install', 'plugin' => 'hello-dolly']);
check('7.118.3 manage-plugin: fresh install without activate returns ok=true, status=installed, active=false',
    is_array($inst_no_act) && ($inst_no_act['ok'] ?? false) === true && ($inst_no_act['status'] ?? '') === 'installed'
    && ($inst_no_act['active'] ?? true) === false && ($inst_no_act['installed'] ?? '') === 'hello-dolly/hello.php');

$p47_tools_src = (string) file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/admin-tools.php');
check('7.118.3 manage-plugin: ability schema has slug alias and empty required array',
    str_contains($p47_tools_src, "'slug' => ['type' => 'string'")
    && preg_match("/'manage-plugin'\s*=>\s*\[.*?],\s*\[\],\s*\[__CLASS__,\s*'manage_plugin'\]/s", $p47_tools_src) === 1);

/* ---------------- 6. SGAP_REST::snapshot() site_url & request_id ---------------- */
$snap_req = new WP_REST_Request(['days' => 7, 'limit' => 5], ['X-Request-Id' => 'req-cc-42']);
$p47_snap = SGAP_REST::snapshot($snap_req);
$p47_snap_empty = SGAP_REST::snapshot(new WP_REST_Request(['days' => 7, 'limit' => 5]));
check('7.118.3 snapshot: exposes top-level site_url and sanitized request_id while keeping existing sections',
    ($p47_snap['site_url'] ?? '') === home_url('/')
    && ($p47_snap['request_id'] ?? '') === 'req-cc-42'
    && ($p47_snap_empty['request_id'] ?? null) === ''
    && isset($p47_snap['generated_at'], $p47_snap['site'], $p47_snap['version'], $p47_snap['status'], $p47_snap['counts'], $p47_snap['settings']));

/* ---------------- 7. 7.122.0 NIC-04 /niche/draft & SEO-07 consent snapshot ---------------- */
$p7122_saved_postmeta = $GLOBALS['postmeta'] ?? [];
$p7122_saved_post_by_id = $GLOBALS['post_by_id'] ?? [];
$p7122_saved_poststatus = $GLOBALS['poststatus'] ?? [];
$p7122_saved_object_terms = $GLOBALS['object_terms'] ?? [];

$GLOBALS['test_post_store'] = true;
$GLOBALS['test_term_store'] = true;
$GLOBALS['test_posts'] = [];
$GLOBALS['post_by_id'] = [];
$GLOBALS['postmeta'] = [];
$GLOBALS['object_terms'] = [];
$GLOBALS['test_terms'] = ['category' => []];
delete_option(SGAP_Operations::OPTION);

$draft_err = SGAP_Niche_Deploy::rest_draft(new WP_REST_Request(['content' => '<p>Missing title</p>']));
check('7.122.0 niche/draft: rejects empty title and slug with 400 WP_Error',
    $draft_err instanceof WP_Error && ($draft_err->data['status'] ?? 0) === 400);

$draft_req = new WP_REST_Request([
    'title' => 'Bedste Kaffekværn 2026',
    'slug' => 'bedste-kaffekvaern-2026',
    'content' => '<p>Grundig gennemgang af kværne.</p>',
    'excerpt' => 'Kort resumé.',
    'status' => 'publish', // Must be ignored — hard-locked to draft
    'category_slug' => 'kaffekvaerne',
    'category_name' => 'Kaffekværne',
    'featured_media' => 777,
    'meta_title' => 'Bedste Kaffekværn — Test',
    'meta_description' => 'Se vores test af kværne.',
    'focus_keyword' => 'bedste kaffekværn'
], ['X-Op-Id' => 'nic04-op-alpha']);
$draft_resp = SGAP_Niche_Deploy::rest_draft($draft_req);
$draft_data = $draft_resp instanceof WP_REST_Response ? $draft_resp->data : $draft_resp;
$draft_pid = (int) ($draft_data['post_id'] ?? 0);
check('7.122.0 niche/draft: creates draft (status=draft even when publish requested), category, Rank Math meta and _sgap_op_id',
    $draft_resp instanceof WP_REST_Response && $draft_resp->status === 201
    && ($draft_data['ok'] ?? false) === true && ($draft_data['created'] ?? false) === true
    && $draft_pid > 0 && ($draft_data['status'] ?? '') === 'draft'
    && ($GLOBALS['test_posts'][$draft_pid]->post_status ?? '') === 'draft'
    && ($draft_data['deployed']['hub_post_id'] ?? 0) === $draft_pid
    && ($GLOBALS['postmeta'][$draft_pid][SGAP_Niche_Deploy::OP_META_KEY] ?? '') === 'nic04-op-alpha'
    && ($GLOBALS['postmeta'][$draft_pid]['rank_math_title'] ?? '') === 'Bedste Kaffekværn — Test'
    && ($GLOBALS['postmeta'][$draft_pid]['rank_math_focus_keyword'] ?? '') === 'bedste kaffekværn'
    && count($draft_data['categories'] ?? []) === 1);

$posts_before_op_replay = count($GLOBALS['test_posts']);
$replay_op = SGAP_Niche_Deploy::rest_draft($draft_req);
check('7.122.0 niche/draft: replay via SGAP_Operations returns exact same post_id without creating a duplicate',
    is_array($replay_op) && ($replay_op['replayed'] ?? false) === true
    && (int) ($replay_op['post_id'] ?? 0) === $draft_pid
    && count($GLOBALS['test_posts']) === $posts_before_op_replay);

// Evict SGAP_Operations ring buffer to prove cross-run postmeta _sgap_op_id idempotency!
delete_option(SGAP_Operations::OPTION);
$replay_meta = SGAP_Niche_Deploy::rest_draft(new WP_REST_Request([
    'title' => 'Changed Title On Retry',
    'slug' => 'different-slug-on-retry',
    'content' => '<p>Retry payload</p>'
], ['X-Op-Id' => 'nic04-op-alpha']));
check('7.122.0 niche/draft: cross-run replay via _sgap_op_id postmeta survives SGAP_Operations eviction and returns same post_id',
    is_array($replay_meta) && ($replay_meta['replayed'] ?? false) === true
    && (int) ($replay_meta['post_id'] ?? 0) === $draft_pid
    && count($GLOBALS['test_posts']) === $posts_before_op_replay
    && SGAP_Operations::get('nic04-op-alpha') !== null);

// Consent readiness (SEO-07): active Complianz + published privacy policy + HTTPS => adsense_ready=true
update_option('active_plugins', ['complianz-gdpr/complianz-gpdr.php']);
$priv_id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Privatlivspolitik', 'post_name' => 'privatlivspolitik']);
update_option('wp_page_for_privacy_policy', $priv_id);
$consent_ok = SGAP_Site::consent_status();
$snap_consent = SGAP_REST::snapshot(new WP_REST_Request(['days' => 1, 'limit' => 1]));
check('7.122.0 consent: detects Complianz + published privacy policy + HTTPS as adsense_ready in snapshot',
    ($consent_ok['provider'] ?? '') === 'complianz'
    && ($consent_ok['active'] ?? false) === true
    && ($consent_ok['privacy_policy_published'] ?? false) === true
    && ($consent_ok['https'] ?? false) === true
    && ($consent_ok['adsense_ready'] ?? false) === true
    && ($snap_consent['status']['consent']['adsense_ready'] ?? false) === true);

update_option('active_plugins', []);
delete_option('wp_page_for_privacy_policy');
$GLOBALS['test_posts'] = [];
$consent_missing = SGAP_Site::consent_status();
check('7.122.0 consent: reports provider=none and adsense_ready=false when CMP or privacy page is absent',
    ($consent_missing['provider'] ?? '') === 'none'
    && ($consent_missing['active'] ?? true) === false
    && ($consent_missing['adsense_ready'] ?? true) === false);

/* ---------------- 8. 7.123.0 Passive Multi-Site Core & CC v3.1 HMAC /cc-bridge/v1/ingest ---------------- */
check('7.123.0 passive-core: all Passive Core + CC v3.1 Bridge classes loaded without colliding with existing classes',
    defined('SGAP_PASSIVE_CORE_7121')
    && class_exists('SGAP_Site_Presets')
    && class_exists('SGAP_OpenRouter_Failover')
    && class_exists('SGAP_Affiliate_Telemetry')
    && class_exists('SGAP_Fresh_Pin_Card')
    && class_exists('SGAP_Channel_Circuit_Breaker')
    && class_exists('SGAP_Priority_Scheduler')
    && class_exists('SGAP_CC_Bridge_Ingest')
    && class_exists('SGAP_Channel_Health') && method_exists('SGAP_Channel_Health', 'report')
    && class_exists('SGAP_Scheduler') && method_exists('SGAP_Scheduler', 'recurring')
    && class_exists('SGAP_Social_Card') && method_exists('SGAP_Social_Card', 'fallback_for_post'));

$GLOBALS['routes'] = [];
SGAP_CC_Bridge_Ingest::routes();
check('7.123.0 cc-bridge: POST /cc-bridge/v1/ingest route registered',
    in_array('/ingest', $GLOBALS['routes']['cc-bridge/v1'] ?? [], true));

delete_option(SGAP_CC_Bridge_Ingest::OPT_SECRET);
delete_option(SGAP_CC::LINK);
$unconf_res = SGAP_CC_Bridge_Ingest::rest_ingest(new WP_REST_Request(['slug' => 'test', 'title' => 'Test']));
check('7.123.0 cc-bridge: fails closed with 503 when CC_BRIDGE_SECRET is unconfigured',
    $unconf_res instanceof WP_Error && ($unconf_res->data['status'] ?? 0) === 503);

$bridge_secret = 'cc-v31-test-bridge-secret-key-998877';
update_option(SGAP_CC_Bridge_Ingest::OPT_SECRET, $bridge_secret, false);
$ingest_payload_1 = [
    'slug' => 'faux-brass-patina-eva-foam',
    'title' => 'Faux Brass Patina Guide',
    'content' => '<p class="cc-affiliate-disclosure"><em>Disclosure</em></p><p>Guide body.</p>',
    'status' => 'publish', // Must be ignored — hard-locked to draft
    'author_display' => 'Steamgears Workshop Editorial',
    'json_ld' => ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => 'Faux Brass v1'],
];
$raw_json_1 = (string) wp_json_encode($ingest_payload_1);

$bad_sig_res = SGAP_CC_Bridge_Ingest::rest_ingest(new WP_REST_Request($ingest_payload_1, ['X-CC-Signature' => 'sha256=' . str_repeat('0', 64)]));
check('7.123.0 cc-bridge: rejects bad HMAC signature with 401',
    $bad_sig_res instanceof WP_Error && ($bad_sig_res->data['status'] ?? 0) === 401);

$good_sig_1 = 'sha256=' . hash_hmac('sha256', $raw_json_1, $bridge_secret);
$GLOBALS['test_posts'] = [];
$GLOBALS['post_by_id'] = [];
$GLOBALS['postmeta'] = [];
$GLOBALS['postmeta_history'] = [];
$ok_ingest_1 = SGAP_CC_Bridge_Ingest::rest_ingest(new WP_REST_Request($ingest_payload_1, ['X-CC-Signature' => $good_sig_1]));
$ok_data_1 = $ok_ingest_1 instanceof WP_REST_Response ? $ok_ingest_1->data : [];
$ing_pid = (int) ($ok_data_1['post_id'] ?? 0);
check('7.123.0 cc-bridge: valid HMAC creates draft, stores _cc_json_ld and editorial author',
    $ok_ingest_1 instanceof WP_REST_Response && $ok_ingest_1->status === 201
    && $ing_pid > 0 && ($ok_data_1['status'] ?? '') === 'draft'
    && ($GLOBALS['test_posts'][$ing_pid]->post_status ?? '') === 'draft'
    && str_contains((string) ($GLOBALS['postmeta'][$ing_pid]['_cc_json_ld'] ?? ''), 'Faux Brass v1')
    && ($GLOBALS['postmeta'][$ing_pid]['_sgap_editorial_author'] ?? '') === 'Steamgears Workshop Editorial');

// Second ingest with same slug updates existing draft in-place and archives previous JSON-LD in _cc_json_ld_history
$ingest_payload_2 = $ingest_payload_1;
$ingest_payload_2['title'] = 'Faux Brass Patina Guide v2';
$ingest_payload_2['json_ld'] = ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => 'Faux Brass v2'];
$raw_json_2 = (string) wp_json_encode($ingest_payload_2);
$good_sig_2 = 'sha256=' . hash_hmac('sha256', $raw_json_2, $bridge_secret);
$ok_ingest_2 = SGAP_CC_Bridge_Ingest::rest_ingest(new WP_REST_Request($ingest_payload_2, ['X-CC-Signature' => $good_sig_2]));
$ok_data_2 = $ok_ingest_2 instanceof WP_REST_Response ? $ok_ingest_2->data : [];
check('7.123.0 cc-bridge: same slug updates draft idempotently without duplicate and archives previous JSON-LD',
    $ok_ingest_2 instanceof WP_REST_Response && $ok_ingest_2->status === 200
    && (int) ($ok_data_2['post_id'] ?? 0) === $ing_pid
    && ($ok_data_2['updated'] ?? false) === true
    && count($GLOBALS['test_posts']) === 1
    && str_contains((string) ($GLOBALS['postmeta'][$ing_pid]['_cc_json_ld'] ?? ''), 'Faux Brass v2')
    && count($GLOBALS['postmeta_history'][$ing_pid] ?? []) === 1);
unset($GLOBALS['postmeta_history']);

$GLOBALS['postmeta'] = $p7122_saved_postmeta;
$GLOBALS['post_by_id'] = $p7122_saved_post_by_id;
$GLOBALS['poststatus'] = $p7122_saved_poststatus;
$GLOBALS['object_terms'] = $p7122_saved_object_terms;

// Restore global test state cleanly
unset($_SERVER['HTTP_X_OP_ID']);
$GLOBALS['opts'] = $p47_saved_opts;
$GLOBALS['autoload'] = $p47_saved_autoload;
$GLOBALS['routes'] = $p47_saved_routes;
$GLOBALS['test_posts'] = $p47_saved_posts;
$GLOBALS['test_post_store'] = $p47_saved_post_store;
$GLOBALS['test_term_store'] = $p47_saved_term_store;
$GLOBALS['test_terms'] = $p47_saved_terms;
if ($p47_saved_locale === null) { unset($GLOBALS['test_locale']); } else { $GLOBALS['test_locale'] = $p47_saved_locale; }
$GLOBALS['test_app_passwords'] = $p47_saved_app_passwords;
if ($p47_saved_insecure === null) { unset($GLOBALS['p24_insecure']); } else { $GLOBALS['p24_insecure'] = $p47_saved_insecure; }
if ($p47_saved_deny === null) { unset($GLOBALS['deny_caps']); } else { $GLOBALS['deny_caps'] = $p47_saved_deny; }
if ($p47_saved_logged_in === null) { unset($GLOBALS['logged_in']); } else { $GLOBALS['logged_in'] = $p47_saved_logged_in; }
