<?php
declare(strict_types=1);

/**
 * Steamgears Autopilot — Fase 5B: Idempotent Cron-Mutex & 2-Sporet Prioriteret Kø
 * Kompatibilitet: PHP 8.5+ & WordPress 7.2+.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SGAP_Priority_Scheduler')) {

    final class SGAP_Priority_Scheduler
    {
        public const CRON_HOOK          = 'sgap_cron_tick';
        public const CRON_SCHEDULE      = 'sgap_fifteen_min';
        public const MUTEX_OPTION       = '_sgap_mutex_cron_tick';
        public const SCHEMA_VERSION_OPT = 'sgap_queue_schema_v';
        public const SCHEMA_VERSION     = '7.123.6';

        public const PRIORITY_LAUNCH    = 1;
        public const PRIORITY_EVERGREEN = 2;
        public const PRIORITY_BACKFILL  = 3;

        public const MAX_ATTEMPTS       = 3;

        public static function init(): void
        {
            add_filter('cron_schedules', [self::class, 'register_cron_interval']);
            add_action('init', [self::class, 'maybe_upgrade_schema_and_cron'], 20);
            add_action(self::CRON_HOOK, [self::class, 'run_tick']);
            add_action('transition_post_status', [self::class, 'on_post_published'], 15, 3);
            add_action('rest_api_init', [self::class, 'register_rest_routes']);
        }

        /**
         * @param array<string, array<string, mixed>> $schedules
         * @return array<string, array<string, mixed>>
         */
        public static function register_cron_interval(array $schedules): array
        {
            if (!isset($schedules[self::CRON_SCHEDULE])) {
                $schedules[self::CRON_SCHEDULE] = [
                    'interval' => 15 * MINUTE_IN_SECONDS,
                    'display'  => 'Every 15 Minutes (Steamgears Autopilot)',
                ];
            }
            return $schedules;
        }

        public static function maybe_upgrade_schema_and_cron(): void
        {
            if ((function_exists('wp_installing') && wp_installing())) {
                return;
            }
            if (get_option(self::SCHEMA_VERSION_OPT, '') !== self::SCHEMA_VERSION) {
                self::ensure_queue_schema();
                update_option(self::SCHEMA_VERSION_OPT, self::SCHEMA_VERSION, true);
            }
            self::ensure_tick_scheduled();
        }

        public static function ensure_tick_scheduled(): void
        {
            $next = wp_next_scheduled(self::CRON_HOOK);
            if ($next === false) {
                wp_schedule_event(time() + 60, self::CRON_SCHEDULE, self::CRON_HOOK, [], true);
                return;
            }
            if ($next < (time() - (2 * HOUR_IN_SECONDS)) && self::acquire_mutex('reschedule', 15)) {
                wp_clear_scheduled_hook(self::CRON_HOOK, [], true);
                wp_schedule_event(time() + 30, self::CRON_SCHEDULE, self::CRON_HOOK, [], true);
                self::release_mutex('reschedule');
            }
        }

        public static function unschedule_all(): void
        {
            if (wp_next_scheduled(self::CRON_HOOK) !== false) {
                wp_clear_scheduled_hook(self::CRON_HOOK, [], true);
            }
            if (class_exists('SGAP_Channel_Circuit_Breaker') && wp_next_scheduled(SGAP_Channel_Circuit_Breaker::CRON_DAILY_AUDIT) !== false) {
                wp_clear_scheduled_hook(SGAP_Channel_Circuit_Breaker::CRON_DAILY_AUDIT, [], true);
            }
        }

        public static function table_name(): string
        {
            global $wpdb;
            return $wpdb->prefix . 'sgap_queue';
        }

        public static function ensure_queue_schema(): void
        {
            global $wpdb;

            $table           = self::table_name();
            $charset_collate = $wpdb->get_charset_collate();

            $sql = "CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                post_id bigint(20) unsigned NOT NULL DEFAULT 0,
                channel varchar(32) NOT NULL,
                priority tinyint(3) unsigned NOT NULL DEFAULT 2,
                status varchar(24) NOT NULL DEFAULT 'queued',
                angle varchar(32) NOT NULL DEFAULT 'guide',
                caption text NOT NULL,
                image_url text NULL,
                target_url text NULL,
                delivery_route varchar(24) NOT NULL DEFAULT '',
                attempt_count tinyint(3) unsigned NOT NULL DEFAULT 0,
                last_error text NULL,
                scheduled_at datetime NOT NULL,
                locked_until datetime NULL,
                published_at datetime NULL,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                PRIMARY KEY  (id),
                KEY idx_drain (status, priority, scheduled_at),
                KEY idx_channel_pub (channel, status, published_at),
                KEY idx_post_channel (post_id, channel)
            ) {$charset_collate};";

            $sql = str_replace("CREATE TABLE {$table} (", "CREATE TABLE IF NOT EXISTS {$table} (", $sql);
            $wpdb->query($sql);

            $existing_cols = method_exists($wpdb, 'get_col') ? $wpdb->get_col("SHOW COLUMNS FROM `{$table}`", 0) : null;
            if (is_array($existing_cols)) {
                foreach (self::missing_column_sql($table, $existing_cols) as $alter) {
                    $wpdb->query($alter);
                }
            }
        }

        /**
         * ALTER-sætninger for kolonner, som en ældre sgap_queue-tabel mangler. Tabellen oprettes med
         * CREATE TABLE IF NOT EXISTS, så en eksisterende tabel aldrig får nye kolonner af sig selv.
         * Før 7.123.6 blev kun fire kolonner efterfyldt, så `last_error` manglede på steamgears.eu og
         * hver UPDATE efter en levering fejlede (92 databasefejl 28/12). Alle kolonner efter id er med her.
         *
         * @param array<int, mixed> $existing_cols
         * @return array<int, string>
         */
        public static function missing_column_sql(string $table, array $existing_cols): array
        {
            $have = array_flip(array_map(static fn($c): string => strtolower((string) $c), $existing_cols));
            $defs = [
                'post_id'        => "`post_id` BIGINT UNSIGNED NOT NULL DEFAULT 0",
                'channel'        => "`channel` VARCHAR(32) NOT NULL DEFAULT ''",
                'priority'       => "`priority` TINYINT UNSIGNED NOT NULL DEFAULT 2",
                'status'         => "`status` VARCHAR(24) NOT NULL DEFAULT 'queued'",
                'angle'          => "`angle` VARCHAR(32) NOT NULL DEFAULT 'guide'",
                'caption'        => "`caption` TEXT NULL",
                'image_url'      => "`image_url` TEXT NULL",
                'target_url'     => "`target_url` TEXT NULL",
                'delivery_route' => "`delivery_route` VARCHAR(24) NOT NULL DEFAULT ''",
                'attempt_count'  => "`attempt_count` TINYINT UNSIGNED NOT NULL DEFAULT 0",
                'last_error'     => "`last_error` TEXT NULL",
                'scheduled_at'   => "`scheduled_at` DATETIME NULL",
                'locked_until'   => "`locked_until` DATETIME NULL",
                'published_at'   => "`published_at` DATETIME NULL",
                'created_at'     => "`created_at` DATETIME NULL",
                'updated_at'     => "`updated_at` DATETIME NULL",
            ];
            $out = [];
            foreach ($defs as $name => $def) {
                if (!isset($have[$name])) {
                    $out[] = "ALTER TABLE `{$table}` ADD COLUMN {$def}";
                }
            }
            return $out;
        }

        public static function on_post_published(string $new_status, string $old_status, \WP_Post $post): void
        {
            if ($new_status !== 'publish' || $old_status === 'publish') {
                return;
            }
            if ($post->post_type !== 'post' || wp_is_post_revision($post->ID) || (function_exists('wp_is_post_autosave') && wp_is_post_autosave($post->ID))) {
                return;
            }
            if ((string) get_post_meta($post->ID, '_sg_skip_autopilot', true) === '1') {
                return;
            }

            $auto_queue = strtolower((string) self::get_setting('full_auto_enabled', 'no'));
            if (!in_array($auto_queue, ['yes', '1', 'true', 'on'], true)) {
                return;
            }

            $channels = class_exists('SGAP_Channel_Circuit_Breaker')
                ? SGAP_Channel_Circuit_Breaker::get_active_channels_list()
                : ['pinterest', 'facebook', 'instagram'];

            foreach ($channels as $ch) {
                self::enqueue_item([
                    'post_id'  => (int) $post->ID,
                    'channel'  => $ch,
                    'priority' => self::PRIORITY_LAUNCH,
                    'angle'    => 'guide',
                    'caption'  => wp_strip_all_tags((string) $post->post_title),
                ]);
            }
        }

        /**
         * @param array<string, mixed> $item
         */
        public static function enqueue_item(array $item): int
        {
            global $wpdb;

            $post_id = (int) ($item['post_id'] ?? 0);
            $channel = sanitize_key(strtolower((string) ($item['channel'] ?? '')));
            if ($post_id <= 0 || $channel === '') {
                return 0;
            }

            $is_evergreen = !empty($item['is_evergreen']);
            $priority     = isset($item['priority'])
                ? max(1, min(3, (int) $item['priority']))
                : ($is_evergreen ? self::PRIORITY_EVERGREEN : self::infer_priority_for_post($post_id));

            $table   = self::table_name();
            $now_gmt = current_time('mysql', true);

            $existing_id = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM `{$table}` WHERE post_id = %d AND channel = %s AND status IN ('queued', 'retry_wait', 'processing') LIMIT 1",
                $post_id,
                $channel
            ));

            if ($existing_id > 0) {
                if ($priority < self::PRIORITY_EVERGREEN) {
                    $wpdb->update(
                        $table,
                        ['priority' => $priority, 'updated_at' => $now_gmt],
                        ['id' => $existing_id],
                        ['%d', '%s'],
                        ['%d']
                    );
                }
                return $existing_id;
            }

            $scheduled_at = !empty($item['scheduled_at']) ? (string) $item['scheduled_at'] : $now_gmt;
            $angle        = sanitize_key((string) ($item['angle'] ?? 'guide'));
            $caption      = sanitize_textarea_field((string) ($item['caption'] ?? ''));
            $image_url    = isset($item['image_url']) ? esc_url_raw((string) $item['image_url']) : '';
            $target_url   = isset($item['target_url']) && $item['target_url'] !== ''
                ? esc_url_raw((string) $item['target_url'])
                : (string) get_permalink($post_id);

            if ($image_url === '' && class_exists('SGAP_Fresh_Pin_Card')) {
                $fallback_enabled = strtolower((string) self::get_setting('social_card_fallback', 'yes'));
                if (!in_array($fallback_enabled, ['no', '0', 'false'], true)) {
                    $image_url = SGAP_Fresh_Pin_Card::ensure_for_post($post_id, $channel, true);
                }
            }

            $inserted = $wpdb->insert(
                $table,
                [
                    'post_id'        => $post_id,
                    'channel'        => $channel,
                    'priority'       => $priority,
                    'status'         => 'queued',
                    'angle'          => $angle !== '' ? $angle : 'guide',
                    'caption'        => $caption,
                    'image_url'      => $image_url,
                    'target_url'     => $target_url,
                    'delivery_route' => '',
                    'attempt_count'  => 0,
                    'scheduled_at'   => $scheduled_at,
                    'created_at'     => $now_gmt,
                    'updated_at'     => $now_gmt,
                ],
                ['%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s']
            );

            return ($inserted !== false) ? (int) $wpdb->insert_id : 0;
        }

        private static function infer_priority_for_post(int $post_id): int
        {
            $post_time = get_post_time('U', true, $post_id);
            if (is_int($post_time) && (time() - $post_time) <= (72 * HOUR_IN_SECONDS)) {
                return self::PRIORITY_LAUNCH;
            }
            return self::PRIORITY_EVERGREEN;
        }

        /**
         * @return array<string, mixed>
         */
        public static function run_tick(bool $ignore_quiet_hours = false): array
        {
            if (!self::acquire_mutex('tick', 240)) {
                return [
                    'status' => 'skipped_locked',
                    'reason' => 'Another sgap_cron_tick worker holds the mutex.',
                    'ran_at' => gmdate('c'),
                ];
            }

            try {
                if (!$ignore_quiet_hours && self::is_in_quiet_or_blackout_window()) {
                    return [
                        'status' => 'skipped_window',
                        'reason' => 'Within configured quiet_hours or blackout_ranges.',
                        'ran_at' => gmdate('c'),
                    ];
                }

                $daily_cap       = max(1, (int) self::get_setting('daily_cap', 5));
                $batch_size      = max(1, (int) self::get_setting('batch_size', 5));
                $published_today = self::count_published_today();
                $remaining_cap   = $daily_cap - $published_today;

                $launch_boost_allowance = max(0, (int) self::get_setting('launch_boost_extra_cap', 2));
                $priority_ceiling       = 3;

                if ($remaining_cap <= 0) {
                    $launch_today = self::count_published_today(self::PRIORITY_LAUNCH);
                    if ($launch_today >= ($daily_cap + $launch_boost_allowance)) {
                        return [
                            'status'          => 'skipped_daily_cap',
                            'published_today' => $published_today,
                            'daily_cap'       => $daily_cap,
                            'ran_at'          => gmdate('c'),
                        ];
                    }
                    $priority_ceiling = self::PRIORITY_LAUNCH;
                    $remaining_cap    = ($daily_cap + $launch_boost_allowance) - $launch_today;
                }

                $limit   = min($batch_size, $remaining_cap);
                $claimed = self::claim_batch($limit, $priority_ceiling);

                $results = [
                    'status'           => 'completed',
                    'claimed'          => count($claimed),
                    'published_direct' => 0,
                    'published_rss'    => 0,
                    'held_auth'        => 0,
                    'retried'          => 0,
                    'failed'           => 0,
                    'items'            => [],
                    'ran_at'           => gmdate('c'),
                ];

                foreach ($claimed as $row) {
                    $outcome            = self::process_claimed_row($row);
                    $results['items'][] = $outcome;

                    match ($outcome['outcome']) {
                        'published_direct' => $results['published_direct']++,
                        'published_rss'    => $results['published_rss']++,
                        'held_auth'        => $results['held_auth']++,
                        'retry_scheduled'  => $results['retried']++,
                        default            => $results['failed']++,
                    };
                }

                return $results;
            } finally {
                self::release_mutex('tick');
            }
        }

        /**
         * @return array<int, array<string, mixed>>
         */
        private static function claim_batch(int $limit, int $max_priority = 3): array
        {
            global $wpdb;

            if ($limit <= 0) {
                return [];
            }

            $table      = self::table_name();
            $now_gmt    = current_time('mysql', true);
            $lock_until = gmdate('Y-m-d H:i:s', time() + 180);

            $wpdb->query($wpdb->prepare(
                "UPDATE `{$table}` SET status = 'retry_wait', locked_until = NULL WHERE status = 'processing' AND locked_until IS NOT NULL AND locked_until < %s",
                $now_gmt
            ));

            $unroutable = class_exists('SGAP_Channel_Circuit_Breaker')
                ? SGAP_Channel_Circuit_Breaker::get_unroutable_channels()
                : [];

            $not_in_sql = '';
            $params     = [$now_gmt, $max_priority];

            if ($unroutable !== []) {
                $placeholders = implode(', ', array_fill(0, count($unroutable), '%s'));
                $not_in_sql   = " AND channel NOT IN ({$placeholders}) ";
                foreach ($unroutable as $blocked_ch) {
                    $params[] = $blocked_ch;
                }
            }

            $params[] = $limit;

            $query = "SELECT * FROM `{$table}`
                      WHERE status IN ('queued', 'retry_wait')
                        AND scheduled_at <= %s
                        AND priority <= %d
                        {$not_in_sql}
                      ORDER BY priority ASC, scheduled_at ASC, id ASC
                      LIMIT %d";

            $rows = $wpdb->get_results($wpdb->prepare($query, ...$params), ARRAY_A);
            if (!is_array($rows) || $rows === []) {
                return [];
            }

            $claimed = [];
            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }

                $updated = $wpdb->query($wpdb->prepare(
                    "UPDATE `{$table}`
                     SET status = 'processing', locked_until = %s, updated_at = %s
                     WHERE id = %d AND status IN ('queued', 'retry_wait')",
                    $lock_until,
                    $now_gmt,
                    $id
                ));

                if ($updated === 1) {
                    $claimed[] = $row;
                }
            }

            return $claimed;
        }

        /**
         * @param array<string, mixed> $row
         * @return array<string, mixed>
         */
        private static function process_claimed_row(array $row): array
        {
            global $wpdb;

            $id       = (int) $row['id'];
            $post_id  = (int) $row['post_id'];
            $channel  = strtolower((string) $row['channel']);
            $priority = (int) ($row['priority'] ?? self::PRIORITY_EVERGREEN);
            $table    = self::table_name();
            $now_gmt  = current_time('mysql', true);

            $image_url = trim((string) ($row['image_url'] ?? ''));
            if ($image_url === '' && in_array($channel, ['pinterest', 'instagram'], true) && class_exists('SGAP_Fresh_Pin_Card')) {
                $image_url = SGAP_Fresh_Pin_Card::ensure_for_post($post_id, $channel, true);
                if ($image_url !== '') {
                    $row['image_url'] = $image_url;
                    $wpdb->update($table, ['image_url' => $image_url], ['id' => $id], ['%s'], ['%d']);
                }
            }

            $route = class_exists('SGAP_Channel_Circuit_Breaker')
                ? SGAP_Channel_Circuit_Breaker::resolve_delivery_mode($channel)
                : 'rss';

            if ($route === 'hold_auth') {
                $wpdb->update(
                    $table,
                    [
                        'status'         => 'queued',
                        'delivery_route' => 'hold_auth',
                        'locked_until'   => null,
                        'updated_at'     => $now_gmt,
                    ],
                    ['id' => $id],
                    ['%s', '%s', '%s', '%s'],
                    ['%d']
                );
                return ['id' => $id, 'channel' => $channel, 'priority' => $priority, 'outcome' => 'held_auth'];
            }

            if ($route === 'rss') {
                return self::release_to_rss_feed($row, 'rss');
            }

            $dispatch = self::invoke_direct_adapter($channel, $row);

            if (!empty($dispatch['ok'])) {
                if (class_exists('SGAP_Channel_Circuit_Breaker')) {
                    SGAP_Channel_Circuit_Breaker::record_success($channel);
                }

                $wpdb->update(
                    $table,
                    [
                        'status'         => 'published',
                        'delivery_route' => 'direct',
                        'last_error'     => '',
                        'locked_until'   => null,
                        'published_at'   => $now_gmt,
                        'updated_at'     => $now_gmt,
                    ],
                    ['id' => $id],
                    ['%s', '%s', '%s', '%s', '%s', '%s'],
                    ['%d']
                );

                return ['id' => $id, 'channel' => $channel, 'priority' => $priority, 'outcome' => 'published_direct'];
            }

            $http_code      = (int) ($dispatch['http_code'] ?? 0);
            $err_msg        = (string) ($dispatch['error'] ?? 'Direct dispatch failed');
            $missing_scopes = isset($dispatch['missing_scopes']) && is_array($dispatch['missing_scopes'])
                ? $dispatch['missing_scopes']
                : [];

            if (in_array($http_code, [401, 403, 429], true) && class_exists('SGAP_Channel_Circuit_Breaker')) {
                $breaker = SGAP_Channel_Circuit_Breaker::trip($channel, $http_code, $err_msg, $missing_scopes);

                if (!empty($breaker['rss_fallback_active'])) {
                    return self::release_to_rss_feed($row, 'rss_fallback');
                }

                $wpdb->update(
                    $table,
                    [
                        'status'         => 'queued',
                        'delivery_route' => 'hold_auth',
                        'last_error'     => mb_substr($err_msg, 0, 250, 'UTF-8'),
                        'locked_until'   => null,
                        'updated_at'     => $now_gmt,
                    ],
                    ['id' => $id],
                    ['%s', '%s', '%s', '%s', '%s'],
                    ['%d']
                );

                return ['id' => $id, 'channel' => $channel, 'priority' => $priority, 'outcome' => 'held_auth', 'error' => $err_msg];
            }

            $attempts = ((int) ($row['attempt_count'] ?? 0)) + 1;
            if ($attempts >= self::MAX_ATTEMPTS) {
                $wpdb->update(
                    $table,
                    [
                        'status'        => 'failed',
                        'attempt_count' => $attempts,
                        'last_error'    => mb_substr($err_msg, 0, 250, 'UTF-8'),
                        'locked_until'  => null,
                        'updated_at'    => $now_gmt,
                    ],
                    ['id' => $id],
                    ['%s', '%d', '%s', '%s', '%s'],
                    ['%d']
                );
                return ['id' => $id, 'channel' => $channel, 'priority' => $priority, 'outcome' => 'failed_dead_letter', 'attempts' => $attempts];
            }

            $backoff_minutes = match ($attempts) {
                1       => 5,
                2       => 30,
                default => 120,
            };
            $next_try = gmdate('Y-m-d H:i:s', time() + ($backoff_minutes * MINUTE_IN_SECONDS));

            $wpdb->update(
                $table,
                [
                    'status'        => 'retry_wait',
                    'attempt_count' => $attempts,
                    'scheduled_at'  => $next_try,
                    'last_error'    => mb_substr($err_msg, 0, 250, 'UTF-8'),
                    'locked_until'  => null,
                    'updated_at'    => $now_gmt,
                ],
                ['id' => $id],
                ['%s', '%d', '%s', '%s', '%s', '%s'],
                ['%d']
            );

            return ['id' => $id, 'channel' => $channel, 'priority' => $priority, 'outcome' => 'retry_scheduled', 'next_try' => $next_try];
        }

        /**
         * @param array<string, mixed> $row
         * @return array<string, mixed>
         */
        private static function release_to_rss_feed(array $row, string $route_label): array
        {
            global $wpdb;

            $id       = (int) $row['id'];
            $channel  = strtolower((string) $row['channel']);
            $priority = (int) ($row['priority'] ?? self::PRIORITY_EVERGREEN);
            $now_gmt  = current_time('mysql', true);

            $wpdb->update(
                self::table_name(),
                [
                    'status'         => 'published',
                    'delivery_route' => $route_label,
                    'last_error'     => '',
                    'locked_until'   => null,
                    'published_at'   => $now_gmt,
                    'updated_at'     => $now_gmt,
                ],
                ['id' => $id],
                ['%s', '%s', '%s', '%s', '%s', '%s'],
                ['%d']
            );

            delete_transient('sgap_rss_cache_' . $channel);
            delete_transient('sgap_cached_snapshot_v1');
            do_action('sgap_rss_item_released', $channel, $id, $row);

            return ['id' => $id, 'channel' => $channel, 'priority' => $priority, 'route' => $route_label, 'outcome' => 'published_rss'];
        }

        /**
         * @param array<string, mixed> $row
         * @return array<string, mixed>
         */
        private static function invoke_direct_adapter(string $channel, array $row): array
        {
            $filtered = apply_filters('sgap_dispatch_direct_item', null, $channel, $row);
            if (is_array($filtered) && array_key_exists('ok', $filtered)) {
                return $filtered;
            }

            if (class_exists('SGAP_Direct') && method_exists('SGAP_Direct', 'dispatch')) {
                $res = \SGAP_Direct::dispatch($channel, $row);
                if (is_wp_error($res)) {
                    $data = $res->get_error_data();
                    $code = is_array($data) && isset($data['status']) ? (int) $data['status'] : 0;
                    return ['ok' => false, 'http_code' => $code, 'error' => $res->get_error_message()];
                }
                if (is_array($res)) {
                    return [
                        'ok'        => !empty($res['ok']),
                        'http_code' => (int) ($res['http_code'] ?? ($res['code'] ?? 200)),
                        'error'     => (string) ($res['error'] ?? ''),
                    ];
                }
            }

            return ['ok' => false, 'http_code' => 401, 'error' => 'Direct adapter not configured for channel: ' . $channel];
        }

        private static function count_published_today(?int $only_priority = null): int
        {
            global $wpdb;

            $table       = self::table_name();
            $today_start = gmdate('Y-m-d 00:00:00');

            if ($only_priority !== null) {
                return (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM `{$table}` WHERE status = 'published' AND published_at >= %s AND priority = %d",
                    $today_start,
                    $only_priority
                ));
            }

            return (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM `{$table}` WHERE status = 'published' AND published_at >= %s",
                $today_start
            ));
        }

        private static function is_in_quiet_or_blackout_window(): bool
        {
            $tz_str = wp_timezone_string();
            try {
                $tz = new \DateTimeZone($tz_str !== '' ? $tz_str : 'Europe/Copenhagen');
            } catch (\Throwable) {
                $tz = new \DateTimeZone('UTC');
            }

            $now  = new \DateTimeImmutable('now', $tz);
            $hour = (int) $now->format('G');
            $ymd  = $now->format('Y-m-d');

            $q_start = self::get_setting('quiet_start', null);
            $q_end   = self::get_setting('quiet_end', null);
            if ($q_start !== null && $q_end !== null && ($q_start !== $q_end)) {
                $sh = (int) $q_start;
                $eh = (int) $q_end;
                if ($sh > $eh && ($hour >= $sh || $hour < $eh)) {
                    return true;
                }
                if ($sh < $eh && ($hour >= $sh && $hour < $eh)) {
                    return true;
                }
            } else {
                $quiet = trim((string) self::get_setting('quiet_hours', '23-07'));
                if (preg_match('/^(\d{1,2})\s*-\s*(\d{1,2})$/', $quiet, $m)) {
                    $start_h = (int) $m[1];
                    $end_h   = (int) $m[2];
                    if ($start_h > $end_h && ($hour >= $start_h || $hour < $end_h)) {
                        return true;
                    }
                    if ($start_h < $end_h && ($hour >= $start_h && $hour < $end_h)) {
                        return true;
                    }
                }
            }

            $blackouts = trim((string) self::get_setting('blackout_ranges', ''));
            if ($blackouts !== '') {
                $lines = preg_split('/[\r\n,;]+/', $blackouts, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($lines as $line) {
                    $token = trim((string) (preg_split('/\s+/', trim($line))[0] ?? ''));
                    if (str_contains($token, '..')) {
                        [$from, $to] = explode('..', $token, 2);
                        if ($ymd >= trim($from) && $ymd <= trim($to)) {
                            return true;
                        }
                    } elseif ($ymd === $token) {
                        return true;
                    }
                }
            }

            return false;
        }

        private static function acquire_mutex(string $name, int $ttl_seconds = 180): bool
        {
            $key     = self::MUTEX_OPTION . '_' . sanitize_key($name);
            $expires = time() + max(5, $ttl_seconds);

            if (add_option($key, (string) $expires, '', false)) {
                return true;
            }

            $current = (int) get_option($key, 0);
            if ($current > 0 && $current < time()) {
                delete_option($key);
                return add_option($key, (string) $expires, '', false);
            }

            return false;
        }

        private static function release_mutex(string $name): void
        {
            delete_option(self::MUTEX_OPTION . '_' . sanitize_key($name));
        }

        /**
         * @return array<string, mixed>
         */
        public static function get_queue_overview(): array
        {
            global $wpdb;

            $table = self::table_name();
            $rows  = $wpdb->get_results(
                "SELECT status, priority, COUNT(*) AS cnt FROM `{$table}` GROUP BY status, priority",
                ARRAY_A
            );

            $stats = [
                'queued_launch'      => 0,
                'queued_evergreen'   => 0,
                'held_unmonetized'   => 0,
                'retry_wait'         => 0,
                'published_today'    => self::count_published_today(),
                'failed_dead_letter' => 0,
            ];

            if (is_array($rows)) {
                foreach ($rows as $r) {
                    $st   = (string) ($r['status'] ?? '');
                    $prio = (int) ($r['priority'] ?? 2);
                    $cnt  = (int) ($r['cnt'] ?? 0);

                    if ($st === 'queued') {
                        if ($prio === self::PRIORITY_LAUNCH) {
                            $stats['queued_launch'] += $cnt;
                        } else {
                            $stats['queued_evergreen'] += $cnt;
                        }
                    } elseif ($st === 'hold_unmonetized') {
                        $stats['held_unmonetized'] += $cnt;
                    } elseif ($st === 'retry_wait') {
                        $stats['retry_wait'] += $cnt;
                    } elseif ($st === 'failed') {
                        $stats['failed_dead_letter'] += $cnt;
                    }
                }
            }

            return $stats;
        }

        public static function register_rest_routes(): void
        {
            register_rest_route('sgap/v1', '/queue/overview', [
                'methods'             => 'GET',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'callback'            => static fn(): \WP_REST_Response => new \WP_REST_Response(self::get_queue_overview(), 200),
            ]);

            register_rest_route('sgap/v1', '/queue/tick', [
                'methods'             => 'POST',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'callback'            => static fn(): \WP_REST_Response => new \WP_REST_Response(self::run_tick(true), 200),
            ]);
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

    SGAP_Priority_Scheduler::init();
}
