<?php
/**
 * SGAP_Niche_Deploy — WooCommerce-free, draft-first niche site provisioning & rollback (7.118.3, P47).
 *
 * Exposes admin-only REST routes under sgap/v1:
 *   POST /wp-json/sgap/v1/niche
 *   POST /wp-json/sgap/v1/niche/rollback
 *   GET  /wp-json/sgap/v1/niche/runs
 *
 * Supports X-Op-Id idempotency via SGAP_Operations, dry-run previews (apply=false),
 * core WordPress category terms, draft-only trust pages, design token storage,
 * and surgical rollback (restoring site metadata and removing only created terms and still-draft pages).
 *
 * @package Steamgears_Autopilot
 */

if (!defined('ABSPATH')) {
    exit;
}

class SGAP_Niche_Deploy {
    const DESIGN_OPTION = 'sgap_niche_design';
    const RUNS_OPTION = 'sgap_niche_runs';
    const MAX_RUNS = 10;

    public static function init(): void {
        add_action('rest_api_init', [__CLASS__, 'routes']);
    }

    public static function routes(): void {
        register_rest_route(SGAP_REST::NS, '/niche', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'rest_niche'],
            'permission_callback' => [SGAP_REST::class, 'can_manage']
        ]);
        register_rest_route(SGAP_REST::NS, '/niche/rollback', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'rest_rollback'],
            'permission_callback' => [SGAP_REST::class, 'can_manage']
        ]);
        register_rest_route(SGAP_REST::NS, '/niche/runs', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'rest_runs'],
            'permission_callback' => [SGAP_REST::class, 'can_manage']
        ]);
    }

    private static function flag($value): bool {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private static function clean_text(string $value, int $max): string {
        $cleaned = trim((string) preg_replace('/\s+/', ' ', sanitize_text_field($value)));
        return function_exists('mb_substr') ? mb_substr($cleaned, 0, $max) : substr($cleaned, 0, $max);
    }

    private static function sanitize_color(string $value): string {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value) === 1) {
            return strtolower($value);
        }
        if (preg_match('/^[a-zA-Z]{3,20}$/', $value) === 1) {
            return strtolower($value);
        }
        return '';
    }

    private static function sanitize_font(string $value): string {
        $cleaned = self::clean_text($value, 100);
        $cleaned = (string) preg_replace('/[^A-Za-z0-9 ,\'"_-]/', '', $cleaned);
        return trim($cleaned);
    }

    public static function sanitize_design($raw): array {
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach (['primary_color', 'secondary_color', 'background_color', 'text_color'] as $key) {
            if (array_key_exists($key, $raw)) {
                $color = self::sanitize_color((string) $raw[$key]);
                if ($color !== '') {
                    $out[$key] = $color;
                }
            }
        }
        foreach (['heading_font', 'body_font'] as $key) {
            if (array_key_exists($key, $raw)) {
                $font = self::sanitize_font((string) $raw[$key]);
                if ($font !== '') {
                    $out[$key] = $font;
                }
            }
        }
        return $out;
    }

    private static function normalize_categories($raw): array {
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        $seen = [];
        foreach (array_slice($raw, 0, 50) as $item) {
            if (is_string($item)) {
                $item = ['name' => $item];
            }
            if (!is_array($item)) {
                continue;
            }
            $name = self::clean_text((string) ($item['name'] ?? ''), 200);
            $raw_slug = (string) ($item['slug'] ?? '');
            $slug = sanitize_title($raw_slug !== '' ? $raw_slug : $name);
            if ($name === '' && $slug === '') {
                continue;
            }
            if ($name === '') {
                $name = ucwords(str_replace('-', ' ', $slug));
            }
            if (isset($seen[$slug])) {
                continue;
            }
            $seen[$slug] = true;
            $out[] = [
                'name' => $name,
                'slug' => $slug,
                'description' => sanitize_textarea_field((string) ($item['description'] ?? ''))
            ];
        }
        return $out;
    }

    public static function default_trust_pages(): array {
        $locale = function_exists('get_locale') ? strtolower((string) get_locale()) : 'en_us';
        if (str_starts_with($locale, 'da')) {
            return [
                ['slug' => 'om-os', 'title' => 'Om os', 'content' => '<p>Om os — kladde til redigering.</p>'],
                ['slug' => 'privatlivspolitik', 'title' => 'Privatlivspolitik', 'content' => '<p>Privatlivspolitik — kladde til redigering.</p>'],
                ['slug' => 'kontakt', 'title' => 'Kontakt', 'content' => '<p>Kontakt — kladde til redigering.</p>']
            ];
        }
        return [
            ['slug' => 'about', 'title' => 'About', 'content' => '<p>About — draft for review.</p>'],
            ['slug' => 'privacy-policy', 'title' => 'Privacy Policy', 'content' => '<p>Privacy Policy — draft for review.</p>'],
            ['slug' => 'contact', 'title' => 'Contact', 'content' => '<p>Contact — draft for review.</p>']
        ];
    }

    private static function normalize_pages($raw): array {
        if (!is_array($raw) || $raw === []) {
            return self::default_trust_pages();
        }
        $out = [];
        $seen = [];
        foreach (array_slice($raw, 0, 25) as $item) {
            if (is_string($item)) {
                $item = ['slug' => $item];
            }
            if (!is_array($item)) {
                continue;
            }
            $title = self::clean_text((string) ($item['title'] ?? $item['post_title'] ?? $item['name'] ?? ''), 200);
            $raw_slug = (string) ($item['slug'] ?? '');
            $slug = sanitize_title($raw_slug !== '' ? $raw_slug : $title);
            if ($slug === '') {
                continue;
            }
            if ($title === '') {
                $title = ucwords(str_replace('-', ' ', $slug));
            }
            if (isset($seen[$slug])) {
                continue;
            }
            $seen[$slug] = true;
            $raw_content = (string) ($item['content'] ?? $item['post_content'] ?? '');
            $content = function_exists('wp_kses_post') ? wp_kses_post($raw_content) : sanitize_textarea_field($raw_content);
            $out[] = [
                'slug' => $slug,
                'title' => $title,
                'content' => $content
            ];
        }
        return $out;
    }

    private static function find_category_id(string $slug, string $name): int {
        if (function_exists('get_term_by')) {
            $by_slug = get_term_by('slug', $slug, 'category');
            if ($by_slug && !is_wp_error($by_slug) && !empty($by_slug->term_id)) {
                return (int) $by_slug->term_id;
            }
            $by_name = get_term_by('name', $name, 'category');
            if ($by_name && !is_wp_error($by_name) && !empty($by_name->term_id)) {
                return (int) $by_name->term_id;
            }
        }
        if (function_exists('term_exists')) {
            $exists = term_exists($slug, 'category') ?: term_exists($name, 'category');
            if (is_array($exists) && !empty($exists['term_id'])) {
                return (int) $exists['term_id'];
            }
            if (is_numeric($exists) && (int) $exists > 0) {
                return (int) $exists;
            }
        }
        return 0;
    }

    private static function find_page_by_slug(string $slug) {
        if (!function_exists('get_page_by_path')) {
            return null;
        }
        $page = get_page_by_path($slug, defined('OBJECT') ? OBJECT : 'OBJECT', 'page');
        return is_object($page) && !empty($page->ID) ? $page : null;
    }

    public static function runs(): array {
        $stored = get_option(self::RUNS_OPTION, []);
        if (!is_array($stored)) {
            return [];
        }
        return array_values(array_filter($stored, static fn($r) => is_array($r) && !empty($r['run_id'])));
    }

    private static function save_runs(array $runs): void {
        $runs = array_values($runs);
        if (count($runs) > self::MAX_RUNS) {
            $runs = array_slice($runs, -self::MAX_RUNS);
        }
        update_option(self::RUNS_OPTION, $runs, false);
    }

    public static function rest_runs(WP_REST_Request $request) {
        return [
            'ok' => true,
            'runs' => array_reverse(self::runs())
        ];
    }

    public static function rest_niche(WP_REST_Request $request) {
        $op_id = class_exists('SGAP_Operations') ? SGAP_Operations::header_op_id($request) : '';
        if ($op_id !== '' && class_exists('SGAP_Operations')) {
            $existing_op = SGAP_Operations::get($op_id);
            if (is_array($existing_op) && ($existing_op['status'] ?? '') === 'completed' && ($existing_op['action'] ?? '') === 'niche') {
                return array_merge((array) ($existing_op['result'] ?? []), ['replayed' => true, 'op_id' => $op_id]);
            }
        }

        $apply = self::flag($request->get_param('apply'));
        $site_name = self::clean_text((string) ($request->get_param('site_name') ?? ''), 200);
        $tagline = self::clean_text((string) ($request->get_param('tagline') ?? ''), 300);
        $categories = self::normalize_categories($request->get_param('categories'));
        $raw_design = $request->get_param('design');
        $design = self::sanitize_design($raw_design);
        $pages = self::normalize_pages($request->get_param('pages'));

        if (!$apply) {
            $preview_cats = [];
            foreach ($categories as $cat) {
                $term_id = self::find_category_id($cat['slug'], $cat['name']);
                $preview_cats[] = [
                    'name' => $cat['name'],
                    'slug' => $cat['slug'],
                    'description' => $cat['description'],
                    'exists' => $term_id > 0,
                    'term_id' => $term_id > 0 ? $term_id : null
                ];
            }
            $preview_pages = [];
            foreach ($pages as $page) {
                $existing = self::find_page_by_slug($page['slug']);
                $preview_pages[] = [
                    'slug' => $page['slug'],
                    'title' => $page['title'],
                    'exists' => $existing !== null,
                    'status' => $existing ? (string) ($existing->post_status ?? 'existing') : 'draft'
                ];
            }
            return [
                'ok' => true,
                'applied' => false,
                'site_name' => $site_name !== '' ? $site_name : (string) get_option('blogname', get_bloginfo('name')),
                'tagline' => $tagline !== '' ? $tagline : (string) get_option('blogdescription', get_bloginfo('description')),
                'design' => $design,
                'categories' => $preview_cats,
                'pages' => $preview_pages,
                'pages_status' => 'draft',
                'op_id' => $op_id
            ];
        }

        $previous = [
            'blogname' => get_option('blogname', null),
            'blogdescription' => get_option('blogdescription', null),
            'design' => get_option(self::DESIGN_OPTION, null)
        ];

        if ($site_name !== '') {
            update_option('blogname', $site_name);
        }
        if ($tagline !== '') {
            update_option('blogdescription', $tagline);
        }
        if (is_array($raw_design) || $previous['design'] === null) {
            update_option(self::DESIGN_OPTION, $design, false);
        }

        $categories_created = 0;
        $categories_existing = 0;
        $created_term_ids = [];
        $cat_results = [];

        foreach ($categories as $cat) {
            $term_id = self::find_category_id($cat['slug'], $cat['name']);
            if ($term_id > 0) {
                if (function_exists('wp_update_term')) {
                    wp_update_term($term_id, 'category', [
                        'name' => $cat['name'],
                        'slug' => $cat['slug'],
                        'description' => $cat['description']
                    ]);
                }
                $categories_existing++;
                $cat_results[] = [
                    'term_id' => $term_id,
                    'name' => $cat['name'],
                    'slug' => $cat['slug'],
                    'status' => 'existing'
                ];
                continue;
            }
            $inserted = wp_insert_term($cat['name'], 'category', [
                'slug' => $cat['slug'],
                'description' => $cat['description']
            ]);
            if (is_wp_error($inserted)) {
                if ($inserted->get_error_code() === 'term_exists') {
                    $existing_id = (int) $inserted->get_error_data();
                    if ($existing_id > 0) {
                        if (function_exists('wp_update_term')) {
                            wp_update_term($existing_id, 'category', [
                                'name' => $cat['name'],
                                'slug' => $cat['slug'],
                                'description' => $cat['description']
                            ]);
                        }
                        $categories_existing++;
                        $cat_results[] = [
                            'term_id' => $existing_id,
                            'name' => $cat['name'],
                            'slug' => $cat['slug'],
                            'status' => 'existing'
                        ];
                        continue;
                    }
                }
                return new WP_Error('sgap_niche_term', 'Could not create category "' . $cat['name'] . '": ' . $inserted->get_error_message(), ['status' => 500]);
            }
            $new_id = is_array($inserted) ? (int) ($inserted['term_id'] ?? 0) : (int) $inserted;
            if ($new_id > 0) {
                $created_term_ids[] = $new_id;
            }
            $categories_created++;
            $cat_results[] = [
                'term_id' => $new_id,
                'name' => $cat['name'],
                'slug' => $cat['slug'],
                'status' => 'created'
            ];
        }

        $pages_created = 0;
        $pages_existing = 0;
        $created_page_ids = [];
        $page_results = [];

        foreach ($pages as $page) {
            $existing = self::find_page_by_slug($page['slug']);
            if ($existing !== null) {
                $pages_existing++;
                $page_results[] = [
                    'post_id' => (int) $existing->ID,
                    'slug' => $page['slug'],
                    'title' => (string) ($existing->post_title ?? $page['title']),
                    'status' => (string) ($existing->post_status ?? 'draft'),
                    'created' => false
                ];
                continue;
            }
            $post_id = wp_insert_post([
                'post_type' => 'page',
                'post_status' => 'draft',
                'post_title' => $page['title'],
                'post_name' => $page['slug'],
                'post_content' => $page['content']
            ], true);
            if (is_wp_error($post_id) || (int) $post_id <= 0) {
                $msg = is_wp_error($post_id) ? $post_id->get_error_message() : 'insert failed';
                return new WP_Error('sgap_niche_page', 'Could not create trust page "' . $page['slug'] . '": ' . $msg, ['status' => 500]);
            }
            $pid = (int) $post_id;
            $created_page_ids[] = $pid;
            $pages_created++;
            $page_results[] = [
                'post_id' => $pid,
                'slug' => $page['slug'],
                'title' => $page['title'],
                'status' => 'draft',
                'created' => true
            ];
        }

        $run_id = 'niche_' . bin2hex(random_bytes(6));
        $effective_site_name = (string) get_option('blogname', $site_name !== '' ? $site_name : get_bloginfo('name'));
        $effective_tagline = (string) get_option('blogdescription', $tagline !== '' ? $tagline : get_bloginfo('description'));

        $runs = self::runs();
        $runs[] = [
            'run_id' => $run_id,
            'op_id' => $op_id,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z', time()),
            'site_name' => $effective_site_name,
            'tagline' => $effective_tagline,
            'previous' => $previous,
            'created_term_ids' => $created_term_ids,
            'created_page_ids' => $created_page_ids,
            'categories_created' => $categories_created,
            'categories_existing' => $categories_existing,
            'pages_created' => $pages_created,
            'pages_existing' => $pages_existing,
            'rolled_back' => false,
            'rolled_back_at' => null
        ];
        self::save_runs($runs);

        $res = [
            'ok' => true,
            'applied' => true,
            'run_id' => $run_id,
            'site_name' => $effective_site_name,
            'tagline' => $effective_tagline,
            'categories' => $cat_results,
            'categories_created' => $categories_created,
            'categories_existing' => $categories_existing,
            'created_term_ids' => $created_term_ids,
            'pages' => $page_results,
            'pages_created' => $pages_created,
            'pages_existing' => $pages_existing,
            'created_page_ids' => $created_page_ids,
            'pages_status' => 'draft',
            'op_id' => $op_id
        ];

        if ($op_id !== '' && class_exists('SGAP_Operations')) {
            SGAP_Operations::record($op_id, 'niche', 'completed', $res);
        }
        return $res;
    }

    public static function rest_rollback(WP_REST_Request $request) {
        $op_id = class_exists('SGAP_Operations') ? SGAP_Operations::header_op_id($request) : '';
        if ($op_id !== '' && class_exists('SGAP_Operations')) {
            $existing_op = SGAP_Operations::get($op_id);
            if (is_array($existing_op) && ($existing_op['status'] ?? '') === 'completed' && ($existing_op['action'] ?? '') === 'niche_rollback') {
                return array_merge((array) ($existing_op['result'] ?? []), ['replayed' => true, 'op_id' => $op_id]);
            }
        }

        $runs = self::runs();
        $target_id = trim((string) ($request->get_param('run_id') ?? ''));
        $target_idx = null;

        if ($target_id !== '') {
            foreach ($runs as $idx => $run) {
                if ((string) ($run['run_id'] ?? '') === $target_id) {
                    $target_idx = $idx;
                    break;
                }
            }
            if ($target_idx === null) {
                return new WP_Error('sgap_niche_run_not_found', 'Unknown niche deploy run.', ['status' => 404]);
            }
            if (!empty($runs[$target_idx]['rolled_back'])) {
                return new WP_Error('sgap_niche_already_rolled_back', 'This niche deploy run has already been rolled back.', ['status' => 409]);
            }
        } else {
            for ($i = count($runs) - 1; $i >= 0; $i--) {
                if (empty($runs[$i]['rolled_back'])) {
                    $target_idx = $i;
                    break;
                }
            }
            if ($target_idx === null) {
                return new WP_Error('sgap_niche_nothing_to_rollback', 'No active niche deploy run to roll back.', ['status' => 404]);
            }
        }

        $run = $runs[$target_idx];
        $prev = is_array($run['previous'] ?? null) ? $run['previous'] : [];

        if (array_key_exists('blogname', $prev)) {
            if ($prev['blogname'] === null) {
                delete_option('blogname');
            } else {
                update_option('blogname', (string) $prev['blogname']);
            }
        }
        if (array_key_exists('blogdescription', $prev)) {
            if ($prev['blogdescription'] === null) {
                delete_option('blogdescription');
            } else {
                update_option('blogdescription', (string) $prev['blogdescription']);
            }
        }
        if (array_key_exists('design', $prev)) {
            if ($prev['design'] === null) {
                delete_option(self::DESIGN_OPTION);
            } else {
                update_option(self::DESIGN_OPTION, $prev['design'], false);
            }
        }

        $deleted_terms = [];
        foreach ((array) ($run['created_term_ids'] ?? []) as $tid) {
            $tid = (int) $tid;
            if ($tid > 0 && function_exists('wp_delete_term')) {
                $deleted = wp_delete_term($tid, 'category');
                if ($deleted === true || $deleted === 1) {
                    $deleted_terms[] = $tid;
                }
            }
        }

        $deleted_pages = [];
        $skipped_pages = [];
        foreach ((array) ($run['created_page_ids'] ?? []) as $pid) {
            $pid = (int) $pid;
            if ($pid <= 0) {
                continue;
            }
            $status = function_exists('get_post_status') ? (string) get_post_status($pid) : '';
            if ($status === 'draft') {
                if (function_exists('wp_delete_post')) {
                    wp_delete_post($pid, true);
                }
                $deleted_pages[] = $pid;
            } else {
                $skipped_pages[] = ['post_id' => $pid, 'status' => $status];
            }
        }

        $runs[$target_idx]['rolled_back'] = true;
        $runs[$target_idx]['rolled_back_at'] = gmdate('Y-m-d\TH:i:s\Z', time());
        self::save_runs($runs);

        $res = [
            'ok' => true,
            'rolled_back' => true,
            'run_id' => (string) $run['run_id'],
            'deleted_term_ids' => $deleted_terms,
            'deleted_page_ids' => $deleted_pages,
            'skipped_page_ids' => $skipped_pages,
            'op_id' => $op_id
        ];

        if ($op_id !== '' && class_exists('SGAP_Operations')) {
            SGAP_Operations::record($op_id, 'niche_rollback', 'completed', $res);
        }
        return $res;
    }
}
