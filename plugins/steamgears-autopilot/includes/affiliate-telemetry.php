<?php
declare(strict_types=1);

/**
 * Steamgears Autopilot — Fase 3: Affiliate Pre-Flight Guard & /go/ Click Telemetry
 * Kompatibilitet: PHP 8.5+ & WordPress 7.2+.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SGAP_Affiliate_Telemetry')) {

    final class SGAP_Affiliate_Telemetry
    {
        public const COOKIE_NAME    = 'sgap_att';
        public const COOKIE_TTL     = 7 * DAY_IN_SECONDS;
        public const SCHEMA_OPT     = 'sgap_aff_telemetry_schema_v';
        public const SCHEMA_VERSION = '7.121.0';

        public static function init(): void
        {
            add_action('init', [self::class, 'maybe_upgrade_schema'], 15);
            add_action('template_redirect', [self::class, 'capture_inbound_utm_session'], 5);
            add_action('init', [self::class, 'intercept_go_click_before_redirect'], 1);
            add_action('sgap_cron_tick', [self::class, 'gate_queue_before_tick'], 5);
            add_filter('sgap_preflight_check', [self::class, 'filter_preflight_check'], 10, 3);
            add_filter('rest_post_dispatch', [self::class, 'enrich_snapshot_rest_response'], 10, 3);
            add_action('rest_api_init', [self::class, 'register_rest_routes']);
        }

        public static function clicks_table(): string
        {
            global $wpdb;
            return $wpdb->prefix . 'sgap_affiliate_clicks';
        }

        public static function maybe_upgrade_schema(): void
        {
            if ((function_exists('wp_installing') && wp_installing())) {
                return;
            }
            if (get_option(self::SCHEMA_OPT, '') === self::SCHEMA_VERSION) {
                return;
            }

            global $wpdb;
            $table           = self::clicks_table();
            $charset_collate = $wpdb->get_charset_collate();

            $sql = "CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                post_id bigint(20) unsigned NOT NULL DEFAULT 0,
                channel varchar(32) NOT NULL DEFAULT 'direct',
                angle varchar(32) NOT NULL DEFAULT 'organic',
                go_slug varchar(160) NOT NULL,
                clicked_at datetime NOT NULL,
                PRIMARY KEY  (id),
                KEY idx_window (clicked_at, channel, angle),
                KEY idx_slug (go_slug, clicked_at),
                KEY idx_post (post_id, clicked_at)
            ) {$charset_collate};";

            $sql = str_replace("CREATE TABLE {$table} (", "CREATE TABLE IF NOT EXISTS {$table} (", $sql);
            $wpdb->query($sql);

            update_option(self::SCHEMA_OPT, self::SCHEMA_VERSION, true);
        }

        /**
         * @param array<string, mixed> $opts
         * @return array<string, mixed>
         */
        public static function preflight_post(int $post_id, array $opts = []): array
        {
            $post = get_post($post_id);
            if (!($post instanceof \WP_Post)) {
                return [
                    'ok'             => false,
                    'status'         => 'post_not_found',
                    'total_go_links' => 0,
                    'valid_links'    => [],
                    'issues'         => [['slug' => '', 'reason' => 'Post not found']],
                ];
            }

            $html          = (string) $post->post_content;
            $verify_remote = !empty($opts['verify_remote']);
            $allow_info    = self::is_info_only_allowed($post_id, $opts);
            $issues        = [];
            $valid_links   = [];

            if (preg_match_all('/https?:\/\/AFFILIATE_URL_[A-Za-z0-9_\-]+/i', $html, $raw_placeholders)) {
                foreach (array_unique($raw_placeholders[0]) as $ph) {
                    $issues[] = [
                        'slug'   => $ph,
                        'reason' => 'Raw placeholder URL in post HTML',
                    ];
                }
            }

            $go_slugs = self::extract_go_slugs_from_html($html);

            if ($go_slugs === [] && $issues === []) {
                if ($allow_info) {
                    return [
                        'ok'             => true,
                        'status'         => 'ready_info_only',
                        'total_go_links' => 0,
                        'valid_links'    => [],
                        'issues'         => [],
                    ];
                }

                $require_go = strtolower((string) self::get_setting('require_go_links_before_social', 'no'));
                if (in_array($require_go, ['yes', '1', 'true'], true)) {
                    return [
                        'ok'             => false,
                        'status'         => 'hold_unmonetized',
                        'total_go_links' => 0,
                        'valid_links'    => [],
                        'issues'         => [['slug' => '(none)', 'reason' => 'No /go/ affiliate links found in commercial post']],
                    ];
                }

                return [
                    'ok'             => true,
                    'status'         => 'ready',
                    'total_go_links' => 0,
                    'valid_links'    => [],
                    'issues'         => [],
                ];
            }

            $pretty_map = self::lookup_pretty_links($go_slugs);

            foreach ($go_slugs as $slug) {
                if (!array_key_exists($slug, $pretty_map)) {
                    if ($pretty_map !== ['__table_missing__' => '1']) {
                        $issues[] = [
                            'slug'   => 'go/' . $slug,
                            'reason' => 'Slug is not created in Pretty Links',
                        ];
                        continue;
                    }
                    $valid_links[] = 'go/' . $slug;
                    continue;
                }

                $target_url = trim((string) $pretty_map[$slug]);
                $problem    = self::inspect_target_url_problem($target_url, $verify_remote);

                if ($problem !== null) {
                    $issues[] = [
                        'slug'   => 'go/' . $slug,
                        'reason' => $problem,
                    ];
                } else {
                    $valid_links[] = 'go/' . $slug;
                }
            }

            $is_ok = ($issues === []);

            return [
                'ok'             => $is_ok,
                'status'         => $is_ok ? 'ready' : 'hold_unmonetized',
                'total_go_links' => count($go_slugs),
                'valid_links'    => $valid_links,
                'issues'         => $issues,
            ];
        }

        /**
         * @return array{parked: int, released: int}
         */
        public static function gate_queue_before_tick(): array
        {
            global $wpdb;

            if (!class_exists('SGAP_Scheduler')) {
                return ['parked' => 0, 'released' => 0];
            }

            $queue_table = SGAP_Priority_Scheduler::table_name();
            if (!self::table_exists($queue_table)) {
                return ['parked' => 0, 'released' => 0];
            }

            $rows = $wpdb->get_results(
                "SELECT id, post_id, status FROM `{$queue_table}` WHERE status IN ('queued', 'hold_unmonetized') ORDER BY priority ASC, id ASC LIMIT 60",
                ARRAY_A
            );

            if (!is_array($rows) || $rows === []) {
                return ['parked' => 0, 'released' => 0];
            }

            $checked_posts = [];
            $now_gmt       = current_time('mysql', true);
            $parked        = 0;
            $released      = 0;

            foreach ($rows as $row) {
                $qid     = (int) ($row['id'] ?? 0);
                $post_id = (int) ($row['post_id'] ?? 0);
                $status  = (string) ($row['status'] ?? '');

                if ($qid <= 0 || $post_id <= 0) {
                    continue;
                }

                if (!isset($checked_posts[$post_id])) {
                    $checked_posts[$post_id] = self::preflight_post($post_id, ['verify_remote' => false]);
                }

                $report = $checked_posts[$post_id];

                if (!$report['ok'] && $status === 'queued') {
                    $first_issue = $report['issues'][0] ?? ['slug' => 'go/*', 'reason' => 'Unconfigured affiliate URL'];
                    $err_note    = sprintf('hold_unmonetized: %s (%s)', $first_issue['slug'], $first_issue['reason']);

                    $wpdb->update(
                        $queue_table,
                        [
                            'status'     => 'hold_unmonetized',
                            'last_error' => mb_substr($err_note, 0, 250, 'UTF-8'),
                            'updated_at' => $now_gmt,
                        ],
                        ['id' => $qid],
                        ['%s', '%s', '%s'],
                        ['%d']
                    );
                    $parked++;
                } elseif ($report['ok'] && $status === 'hold_unmonetized') {
                    $wpdb->update(
                        $queue_table,
                        [
                            'status'     => 'queued',
                            'last_error' => '',
                            'updated_at' => $now_gmt,
                        ],
                        ['id' => $qid],
                        ['%s', '%s', '%s'],
                        ['%d']
                    );
                    $released++;
                }
            }

            return [
                'parked'   => $parked,
                'released' => $released,
            ];
        }

        /**
         * @return array<string, mixed>
         */
        public static function filter_preflight_check(mixed $current, int $post_id, string $channel = ''): array
        {
            $base   = is_array($current) ? $current : ['ok' => true, 'errors' => []];
            $report = self::preflight_post($post_id);

            if (!$report['ok']) {
                $base['ok']     = false;
                $base['status'] = 'hold_unmonetized';
                foreach ($report['issues'] as $issue) {
                    $base['errors'][] = sprintf('[Affiliate Pre-Flight] %s: %s', $issue['slug'], $issue['reason']);
                }
            }

            $base['affiliate_preflight'] = $report;
            return $base;
        }

        /**
         * @return array<int, string>
         */
        public static function extract_go_slugs_from_html(string $html): array
        {
            if ($html === '') {
                return [];
            }

            $slugs = [];
            if (preg_match_all('#(?:https?://[^"\'\s<>]+)?/go/([A-Za-z0-9_\-]+)/*#i', $html, $matches)) {
                foreach ($matches[1] as $raw_slug) {
                    $clean = trim((string) $raw_slug, '/ ');
                    // Ignorér rent numeriske interne autopilot tracking-ID'er (/go/354/)
                    if ($clean !== '' && !ctype_digit($clean) && !in_array($clean, $slugs, true)) {
                        $slugs[] = $clean;
                    }
                }
            }

            return $slugs;
        }

        /**
         * @param array<int, string> $go_slugs
         * @return array<string, string>
         */
        private static function lookup_pretty_links(array $go_slugs): array
        {
            global $wpdb;

            if ($go_slugs === []) {
                return [];
            }

            $prli_table = $wpdb->prefix . 'prli_links';
            if (!self::table_exists($prli_table)) {
                return ['__table_missing__' => '1'];
            }

            $variants = [];
            foreach ($go_slugs as $s) {
                $variants[] = $s;
                $variants[] = 'go/' . $s;
            }
            $variants = array_values(array_unique($variants));

            $placeholders = implode(', ', array_fill(0, count($variants), '%s'));
            $sql          = "SELECT slug, url FROM `{$prli_table}` WHERE slug IN ({$placeholders})";
            $rows         = $wpdb->get_results($wpdb->prepare($sql, ...$variants), ARRAY_A);

            $map = [];
            if (is_array($rows)) {
                foreach ($rows as $r) {
                    $db_slug          = ltrim((string) ($r['slug'] ?? ''), '/');
                    $normalized       = preg_replace('#^go/#i', '', $db_slug) ?? $db_slug;
                    $map[$normalized] = (string) ($r['url'] ?? '');
                }
            }

            return $map;
        }

        private static function inspect_target_url_problem(string $url, bool $verify_remote = false): ?string
        {
            if ($url === '' || $url === '#') {
                return 'Target URL is empty';
            }
            if (stripos($url, 'AFFILIATE_URL_') !== false || stripos($url, 'YOUR_AFFILIATE') !== false) {
                return 'Target URL still contains AFFILIATE_URL_ placeholder';
            }
            $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
            if ($host === '' || in_array($host, ['example.com', 'localhost', '127.0.0.1'], true)) {
                return 'Target URL points to invalid/placeholder host';
            }
            if (!str_starts_with(strtolower($url), 'https://') && !str_starts_with(strtolower($url), 'http://')) {
                return 'Target URL lacks HTTP/HTTPS scheme';
            }

            if ($verify_remote) {
                $cache_key = 'sgap_go_head_' . substr(hash('sha256', $url), 0, 16);
                $cached    = get_transient($cache_key);
                if (is_string($cached)) {
                    return $cached === 'OK' ? null : $cached;
                }

                $resp = wp_safe_remote_head($url, [
                    'timeout'            => 6,
                    'redirection'        => 3,
                    'reject_unsafe_urls' => true,
                    'sslverify'          => true,
                ]);

                if (is_wp_error($resp)) {
                    $msg = 'Network error on target URL: ' . $resp->get_error_message();
                    set_transient($cache_key, $msg, HOUR_IN_SECONDS);
                    return $msg;
                }

                $code = (int) wp_remote_retrieve_response_code($resp);
                if ($code === 404 || $code === 410) {
                    $msg = 'Target URL returned HTTP ' . $code;
                    set_transient($cache_key, $msg, 6 * HOUR_IN_SECONDS);
                    return $msg;
                }

                set_transient($cache_key, 'OK', 6 * HOUR_IN_SECONDS);
            }

            return null;
        }

        /**
         * @param array<string, mixed> $opts
         */
        private static function is_info_only_allowed(int $post_id, array $opts = []): bool
        {
            if (array_key_exists('allow_info_only', $opts)) {
                return (bool) $opts['allow_info_only'];
            }
            $post_flag = strtolower((string) get_post_meta($post_id, '_sgap_allow_info_only', true));
            if (in_array($post_flag, ['yes', '1', 'true'], true)) {
                return true;
            }
            $global_flag = strtolower((string) self::get_setting('allow_info_only', 'no'));
            return in_array($global_flag, ['yes', '1', 'true'], true);
        }

        public static function capture_inbound_utm_session(): void
        {
            if (is_admin() || (function_exists('wp_doing_cron') && wp_doing_cron()) || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
                return;
            }

            $utm_source  = isset($_GET['utm_source']) ? sanitize_key(wp_unslash((string) $_GET['utm_source'])) : '';
            $utm_content = isset($_GET['utm_content']) ? sanitize_key(wp_unslash((string) $_GET['utm_content'])) : '';

            if ($utm_source === '' && $utm_content === '') {
                return;
            }

            $channel = $utm_source !== '' ? substr($utm_source, 0, 28) : 'social';
            $angle   = self::extract_angle_from_utm_content($utm_content);
            $post_id = is_singular() ? (int) get_queried_object_id() : 0;
            $token   = implode('|', [$channel, $angle, (string) $post_id]);

            if (!headers_sent()) {
                setcookie(self::COOKIE_NAME, $token, [
                    'expires'  => time() + self::COOKIE_TTL,
                    'path'     => '/',
                    'secure'   => is_ssl(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            $_COOKIE[self::COOKIE_NAME] = $token;
        }

        public static function intercept_go_click_before_redirect(): void
        {
            if (is_admin() || (function_exists('wp_doing_cron') && wp_doing_cron())) {
                return;
            }

            $req_uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
            if ($req_uri === '' || !str_contains($req_uri, '/go/')) {
                return;
            }

            $path = (string) wp_parse_url($req_uri, PHP_URL_PATH);
            if (!preg_match('#(?:^|/)go/([A-Za-z0-9_\-]+)/?$#i', $path, $m)) {
                return;
            }

            if (ctype_digit($m[1])) {
                return;
            }

            $ua = strtolower(isset($_SERVER['HTTP_USER_AGENT']) ? (string) wp_unslash($_SERVER['HTTP_USER_AGENT']) : '');
            if ($ua === '' || preg_match('/bot|crawl|spider|slurp|facebookexternalhit|pinterestbot|headless/i', $ua)) {
                return;
            }

            $go_slug = strtolower($m[1]);
            [$channel, $angle, $post_id] = self::resolve_attribution_context();
            self::record_affiliate_click($post_id, $channel, $angle, $go_slug);
        }

        public static function record_affiliate_click(int $post_id, string $channel, string $angle, string $go_slug): void
        {
            global $wpdb;

            $table = self::clicks_table();
            if (!self::table_exists($table)) {
                return;
            }

            $wpdb->insert(
                $table,
                [
                    'post_id'    => max(0, $post_id),
                    'channel'    => sanitize_key($channel) !== '' ? sanitize_key($channel) : 'direct',
                    'angle'      => sanitize_key($angle) !== '' ? sanitize_key($angle) : 'organic',
                    'go_slug'    => substr(sanitize_file_name($go_slug), 0, 160),
                    'clicked_at' => current_time('mysql', true),
                ],
                ['%d', '%s', '%s', '%s', '%s']
            );
        }

        /**
         * @return array{0: string, 1: string, 2: int}
         */
        private static function resolve_attribution_context(): array
        {
            if (!empty($_COOKIE[self::COOKIE_NAME]) && is_string($_COOKIE[self::COOKIE_NAME])) {
                $parts = explode('|', wp_unslash($_COOKIE[self::COOKIE_NAME]));
                if (count($parts) === 3) {
                    return [
                        sanitize_key($parts[0]) ?: 'social',
                        sanitize_key($parts[1]) ?: 'guide',
                        max(0, (int) $parts[2]),
                    ];
                }
            }

            $referer = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw(wp_unslash((string) $_SERVER['HTTP_REFERER'])) : '';
            $post_id = ($referer !== '') ? (int) url_to_postid($referer) : 0;

            return ['organic', 'organic', max(0, $post_id)];
        }

        private static function extract_angle_from_utm_content(string $utm_content): string
        {
            if ($utm_content === '') {
                return 'guide';
            }
            foreach (['problem_solution', 'spec_check', 'curiosity', 'comparison', 'guide', 'angle_a', 'angle_b', 'angle_c'] as $known) {
                if (str_contains($utm_content, str_replace('_', '', $known)) || str_contains($utm_content, $known)) {
                    return $known;
                }
            }
            return substr($utm_content, 0, 28);
        }

        /**
         * @return array<string, mixed>
         */
        public static function get_telemetry_summary(int $days = 30): array
        {
            global $wpdb;

            $days  = max(1, min(365, $days));
            $since = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));
            $table = self::clicks_table();

            $summary = [
                'window_days'      => $days,
                'total_go_clicks'  => 0,
                'social_go_clicks' => 0,
                'by_channel'       => [],
                'by_angle'         => [],
                'top_slugs'        => [],
                'held_unmonetized' => 0,
            ];

            if (self::table_exists($table)) {
                $summary['total_go_clicks'] = (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM `{$table}` WHERE clicked_at >= %s",
                    $since
                ));

                $summary['social_go_clicks'] = (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM `{$table}` WHERE clicked_at >= %s AND channel <> 'organic'",
                    $since
                ));

                $by_ch = $wpdb->get_results($wpdb->prepare(
                    "SELECT channel, COUNT(*) AS clicks FROM `{$table}` WHERE clicked_at >= %s GROUP BY channel ORDER BY clicks DESC",
                    $since
                ), ARRAY_A);
                if (is_array($by_ch)) {
                    foreach ($by_ch as $row) {
                        $summary['by_channel'][(string) $row['channel']] = (int) $row['clicks'];
                    }
                }

                $by_ang = $wpdb->get_results($wpdb->prepare(
                    "SELECT angle, COUNT(*) AS clicks FROM `{$table}` WHERE clicked_at >= %s GROUP BY angle ORDER BY clicks DESC",
                    $since
                ), ARRAY_A);
                if (is_array($by_ang)) {
                    foreach ($by_ang as $row) {
                        $summary['by_angle'][(string) $row['angle']] = (int) $row['clicks'];
                    }
                }

                $top = $wpdb->get_results($wpdb->prepare(
                    "SELECT go_slug, COUNT(*) AS clicks FROM `{$table}` WHERE clicked_at >= %s GROUP BY go_slug ORDER BY clicks DESC LIMIT 10",
                    $since
                ), ARRAY_A);
                if (is_array($top)) {
                    $summary['top_slugs'] = array_map(
                        static fn(array $r): array => [
                            'slug'   => 'go/' . (string) $r['go_slug'],
                            'clicks' => (int) $r['clicks'],
                        ],
                        $top
                    );
                }
            }

            if (class_exists('SGAP_Scheduler')) {
                $q_table = SGAP_Priority_Scheduler::table_name();
                if (self::table_exists($q_table)) {
                    $summary['held_unmonetized'] = (int) $wpdb->get_var(
                        "SELECT COUNT(*) FROM `{$q_table}` WHERE status = 'hold_unmonetized'"
                    );
                }
            }

            return $summary;
        }

        public static function enrich_snapshot_rest_response(
            \WP_HTTP_Response $response,
            \WP_REST_Server $server,
            \WP_REST_Request $request
        ): \WP_HTTP_Response {
            $route = $request->get_route();
            if ($route !== '/sgap/v1/snapshot' && $route !== '/sgap/v1/health') {
                return $response;
            }

            $data = $response->get_data();
            if (is_array($data)) {
                $data['affiliate_telemetry'] = self::get_telemetry_summary(30);
                if (class_exists('SGAP_Site_Presets')) {
                    $preset              = SGAP_Site_Presets::get_active_preset();
                    $data['site_preset'] = $preset['key'] ?? '';
                }
                $response->set_data($data);
            }

            return $response;
        }

        public static function register_rest_routes(): void
        {
            register_rest_route('sgap/v1', '/affiliate/telemetry', [
                'methods'             => 'GET',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'args'                => [
                    'days' => [
                        'required'          => false,
                        'type'              => 'integer',
                        'default'           => 30,
                        'sanitize_callback' => 'absint',
                    ],
                ],
                'callback' => static fn(\WP_REST_Request $req): \WP_REST_Response => new \WP_REST_Response(
                    self::get_telemetry_summary((int) $req->get_param('days')),
                    200
                ),
            ]);

            register_rest_route('sgap/v1', '/affiliate/preflight/(?P<post_id>\d+)', [
                'methods'             => 'GET',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'args'                => [
                    'verify_remote' => [
                        'required' => false,
                        'type'     => 'boolean',
                        'default'  => false,
                    ],
                ],
                'callback' => static fn(\WP_REST_Request $req): \WP_REST_Response => new \WP_REST_Response(
                    self::preflight_post(
                        (int) $req->get_param('post_id'),
                        ['verify_remote' => (bool) $req->get_param('verify_remote')]
                    ),
                    200
                ),
            ]);
        }

        private static function table_exists(string $table_name): bool
        {
            global $wpdb;
            static $cache = [];

            if (isset($cache[$table_name])) {
                return $cache[$table_name];
            }

            $found              = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name));
            $cache[$table_name] = ($found === $table_name);
            return $cache[$table_name];
        }

        private static function get_setting(string $key, mixed $default = null): mixed
        {
            if (class_exists('SGAP_Channel_Circuit_Breaker')) {
                return SGAP_Channel_Circuit_Breaker::get_setting($key, $default);
            }
            $settings = get_option('sgap_settings', []);
            return (is_array($settings) && isset($settings[$key])) ? $settings[$key] : get_option('sgap_' . $key, $default);
        }
    }

    SGAP_Affiliate_Telemetry::init();
}
