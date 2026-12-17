<?php
declare(strict_types=1);

/**
 * Steamgears Autopilot — Fase 5A: OAuth Circuit Breaker, Scope Validator & RSS Fallback
 * Kompatibilitet: PHP 8.5+ & WordPress 7.2+.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SGAP_Channel_Circuit_Breaker')) {

    final class SGAP_Channel_Circuit_Breaker
    {
        public const OPT_BREAKERS      = 'sgap_circuit_breakers_v1';
        public const OPT_EXPIRY_ALERTS = 'sgap_token_expiry_alerts_v1';
        public const CRON_DAILY_AUDIT  = 'sgap_daily_auth_audit';

        public const STATE_READY        = 'ready';
        public const STATE_RSS_ONLY     = 'rss_only';
        public const STATE_RSS_FALLBACK = 'rss_fallback';
        public const STATE_PAUSED_AUTH  = 'paused_auth';
        public const STATE_NEEDS_SCOPE  = 'needs_scope';
        public const STATE_RATE_LIMITED = 'rate_limited';
        public const STATE_UNCONFIGURED = 'unconfigured';

        /** @var array<int, string> */
        public const SUPPORTED_CHANNELS = [
            'pinterest',
            'facebook',
            'instagram',
            'bluesky',
            'mastodon',
            'telegram',
            'threads',
            'twitter',
            'linkedin',
        ];

        /** @var array<int, string> */
        public const RSS_CAPABLE_CHANNELS = [
            'pinterest',
            'facebook',
            'instagram',
            'threads',
            'twitter',
            'linkedin',
            'bluesky',
            'mastodon',
        ];

        /** @var array<string, array<int, string>> */
        public const REQUIRED_SCOPES = [
            'pinterest' => [
                'boards:read',
                'boards:write',
                'pins:read',
                'pins:write',
                'user_accounts:read',
            ],
            'facebook' => [
                'pages_manage_posts',
                'pages_read_engagement',
            ],
            'instagram' => [
                'instagram_basic',
                'instagram_content_publish',
            ],
            'threads' => [
                'threads_basic',
                'threads_content_publish',
            ],
            'linkedin' => [
                'w_member_social',
            ],
        ];

        public static function init(): void
        {
            add_action(self::CRON_DAILY_AUDIT, [self::class, 'audit_expiring_tokens']);
            add_action('updated_option', [self::class, 'on_option_updated'], 10, 3);
            add_action('rest_api_init', [self::class, 'register_rest_routes']);
            add_action('init', [self::class, 'ensure_daily_audit_scheduled'], 25);
        }

        public static function ensure_daily_audit_scheduled(): void
        {
            if ((function_exists('wp_installing') && wp_installing())) {
                return;
            }
            if (wp_next_scheduled(self::CRON_DAILY_AUDIT) === false) {
                wp_schedule_event(time() + 300, 'daily', self::CRON_DAILY_AUDIT);
            }
        }

        /**
         * @param array<int, string> $missing_scopes
         * @return array<string, mixed>
         */
        public static function trip(
            string $channel,
            int $http_code,
            string $raw_error = '',
            array $missing_scopes = []
        ): array {
            $channel  = self::normalize_channel($channel);
            $safe_err = self::redact_secrets($raw_error);
            $now      = time();
            $breakers = self::get_all_breakers();
            $prev     = isset($breakers[$channel]) && is_array($breakers[$channel]) ? $breakers[$channel] : [];

            $state          = self::STATE_PAUSED_AUTH;
            $cooldown_until = 0;

            if ($http_code === 429) {
                $state          = self::STATE_RATE_LIMITED;
                $hits           = ((int) ($prev['consecutive_429'] ?? 0)) + 1;
                $backoff_min    = min(360, 15 * (2 ** min(4, $hits - 1)));
                $cooldown_until = $now + ($backoff_min * MINUTE_IN_SECONDS);
            } elseif ($http_code === 403 || $missing_scopes !== [] || self::looks_like_scope_error($safe_err)) {
                $state = self::STATE_NEEDS_SCOPE;
                if ($missing_scopes === []) {
                    $missing_scopes = self::REQUIRED_SCOPES[$channel] ?? [];
                }
            }

            $rss_fallback_active = self::is_rss_fallback_available($channel);
            $already_tripped     = in_array((string) ($prev['state'] ?? ''), [
                self::STATE_PAUSED_AUTH,
                self::STATE_NEEDS_SCOPE,
            ], true);

            $entry = [
                'channel'             => $channel,
                'state'               => $state,
                'http_code'           => $http_code,
                'error'               => $safe_err,
                'missing_scopes'      => array_values(array_unique(array_map('strval', $missing_scopes))),
                'tripped_at'          => (string) ($prev['tripped_at'] ?? gmdate('c', $now)),
                'updated_at'          => gmdate('c', $now),
                'cooldown_until'      => $cooldown_until,
                'consecutive_429'     => ($http_code === 429) ? (((int) ($prev['consecutive_429'] ?? 0)) + 1) : 0,
                'rss_fallback_active' => $rss_fallback_active,
                'reconnect_guide'     => self::build_reconnect_guide($channel, $state, $missing_scopes),
                'alert_sent_at'       => (string) ($prev['alert_sent_at'] ?? ''),
            ];

            if ($state !== self::STATE_RATE_LIMITED && (!$already_tripped || $entry['alert_sent_at'] === '')) {
                $entry['alert_sent_at'] = gmdate('c', $now);
                $breakers[$channel]     = $entry;
                update_option(self::OPT_BREAKERS, $breakers, false);

                self::dispatch_single_alert($channel, $entry);
                return $entry;
            }

            $breakers[$channel] = $entry;
            update_option(self::OPT_BREAKERS, $breakers, false);

            return $entry;
        }

        public static function record_success(string $channel): void
        {
            self::reset_breaker($channel);
        }

        public static function reset_breaker(string $channel): bool
        {
            $channel  = self::normalize_channel($channel);
            $breakers = self::get_all_breakers();

            if (!isset($breakers[$channel])) {
                return false;
            }

            unset($breakers[$channel]);
            update_option(self::OPT_BREAKERS, $breakers, false);

            $alerts = get_option(self::OPT_EXPIRY_ALERTS, []);
            if (is_array($alerts) && isset($alerts[$channel])) {
                unset($alerts[$channel]);
                update_option(self::OPT_EXPIRY_ALERTS, $alerts, false);
            }

            return true;
        }

        public static function resolve_delivery_mode(string $channel): string
        {
            $channel      = self::normalize_channel($channel);
            $publish_mode = strtolower((string) self::get_setting('publish_mode', 'rss'));
            $report       = self::evaluate_channel($channel);
            $state        = (string) ($report['state'] ?? self::STATE_UNCONFIGURED);

            if ($publish_mode === 'rss' && !self::is_direct_enabled_for_channel($channel)) {
                return in_array($channel, self::RSS_CAPABLE_CHANNELS, true) ? 'rss' : 'hold_auth';
            }

            if ($state === self::STATE_READY) {
                return self::is_direct_enabled_for_channel($channel) ? 'direct' : 'rss';
            }

            if ($state === self::STATE_RSS_ONLY || $state === self::STATE_RSS_FALLBACK) {
                return 'rss';
            }

            if (in_array($state, [self::STATE_PAUSED_AUTH, self::STATE_NEEDS_SCOPE, self::STATE_RATE_LIMITED], true)) {
                return self::is_rss_fallback_available($channel) ? 'rss' : 'hold_auth';
            }

            return self::is_rss_fallback_available($channel) ? 'rss' : 'hold_auth';
        }

        /**
         * @return array<int, string>
         */
        public static function get_unroutable_channels(): array
        {
            $blocked = [];
            foreach (self::SUPPORTED_CHANNELS as $ch) {
                if (self::resolve_delivery_mode($ch) === 'hold_auth') {
                    $blocked[] = $ch;
                }
            }
            return $blocked;
        }

        /**
         * @return array<string, mixed>
         */
        public static function check_all(): array
        {
            $channels = [];
            $summary  = [
                'ready'        => 0,
                'rss_only'     => 0,
                'rss_fallback' => 0,
                'paused_auth'  => 0,
                'needs_scope'  => 0,
                'rate_limited' => 0,
                'unconfigured' => 0,
            ];

            $has_critical = false;

            foreach (self::SUPPORTED_CHANNELS as $ch) {
                $status        = self::evaluate_channel($ch);
                $channels[$ch] = $status;
                $st            = (string) $status['state'];
                $summary[$st]  = ($summary[$st] ?? 0) + 1;

                if (in_array($st, [self::STATE_PAUSED_AUTH, self::STATE_NEEDS_SCOPE], true)) {
                    $has_critical = true;
                }
            }

            return [
                'ok'         => !$has_critical,
                'summary'    => $summary,
                'channels'   => $channels,
                'checked_at' => gmdate('c'),
            ];
        }

        /**
         * @return array<string, mixed>
         */
        public static function evaluate_channel(string $channel): array
        {
            $channel        = self::normalize_channel($channel);
            $now            = time();
            $breakers       = self::get_all_breakers();
            $direct_enabled = self::is_direct_enabled_for_channel($channel);
            $rss_available  = self::is_rss_fallback_available($channel);
            $token_info     = self::inspect_channel_credentials($channel);

            if (isset($breakers[$channel]) && is_array($breakers[$channel])) {
                $b        = $breakers[$channel];
                $b_state  = (string) ($b['state'] ?? self::STATE_PAUSED_AUTH);
                $cooldown = (int) ($b['cooldown_until'] ?? 0);

                if ($b_state === self::STATE_RATE_LIMITED && $cooldown > 0 && $cooldown <= $now) {
                    self::reset_breaker($channel);
                } else {
                    return [
                        'channel'             => $channel,
                        'state'               => $b_state,
                        'healthy_for_direct'  => false,
                        'effective_delivery'  => $rss_available ? 'rss' : 'hold_auth',
                        'rss_fallback_active' => $rss_available,
                        'http_code'           => (int) ($b['http_code'] ?? 0),
                        'error'               => (string) ($b['error'] ?? ''),
                        'missing_scopes'      => $b['missing_scopes'] ?? [],
                        'cooldown_until'      => $cooldown > 0 ? gmdate('c', $cooldown) : null,
                        'expires_in_days'     => $token_info['expires_in_days'],
                        'reconnect_guide'     => (string) ($b['reconnect_guide'] ?? self::build_reconnect_guide($channel, $b_state, [])),
                    ];
                }
            }

            if ($direct_enabled) {
                if (!$token_info['has_token']) {
                    return [
                        'channel'             => $channel,
                        'state'               => $rss_available ? self::STATE_RSS_FALLBACK : self::STATE_UNCONFIGURED,
                        'healthy_for_direct'  => false,
                        'effective_delivery'  => $rss_available ? 'rss' : 'hold_auth',
                        'rss_fallback_active' => $rss_available,
                        'error'               => 'Direct mode enabled, men OAuth access token mangler.',
                        'missing_scopes'      => self::REQUIRED_SCOPES[$channel] ?? [],
                        'expires_in_days'     => null,
                        'reconnect_guide'     => self::build_reconnect_guide($channel, self::STATE_PAUSED_AUTH, []),
                    ];
                }

                if ($token_info['is_expired']) {
                    return [
                        'channel'             => $channel,
                        'state'               => self::STATE_PAUSED_AUTH,
                        'healthy_for_direct'  => false,
                        'effective_delivery'  => $rss_available ? 'rss' : 'hold_auth',
                        'rss_fallback_active' => $rss_available,
                        'error'               => 'OAuth access token er udløbet og skal genforbindes.',
                        'missing_scopes'      => [],
                        'expires_in_days'     => $token_info['expires_in_days'],
                        'reconnect_guide'     => self::build_reconnect_guide($channel, self::STATE_PAUSED_AUTH, []),
                    ];
                }

                if ($token_info['missing_scopes'] !== []) {
                    return [
                        'channel'             => $channel,
                        'state'               => self::STATE_NEEDS_SCOPE,
                        'healthy_for_direct'  => false,
                        'effective_delivery'  => $rss_available ? 'rss' : 'hold_auth',
                        'rss_fallback_active' => $rss_available,
                        'error'               => 'Token mangler påkrævede OAuth-scopes: ' . implode(', ', $token_info['missing_scopes']),
                        'missing_scopes'      => $token_info['missing_scopes'],
                        'expires_in_days'     => $token_info['expires_in_days'],
                        'reconnect_guide'     => self::build_reconnect_guide($channel, self::STATE_NEEDS_SCOPE, $token_info['missing_scopes']),
                    ];
                }

                return [
                    'channel'             => $channel,
                    'state'               => self::STATE_READY,
                    'healthy_for_direct'  => true,
                    'effective_delivery'  => 'direct',
                    'rss_fallback_active' => $rss_available,
                    'error'               => '',
                    'missing_scopes'      => [],
                    'expires_in_days'     => $token_info['expires_in_days'],
                    'reconnect_guide'     => '',
                ];
            }

            if ($rss_available) {
                return [
                    'channel'             => $channel,
                    'state'               => self::STATE_RSS_ONLY,
                    'healthy_for_direct'  => false,
                    'effective_delivery'  => 'rss',
                    'rss_fallback_active' => true,
                    'error'               => '',
                    'missing_scopes'      => [],
                    'expires_in_days'     => $token_info['expires_in_days'],
                    'reconnect_guide'     => '',
                ];
            }

            return [
                'channel'             => $channel,
                'state'               => self::STATE_UNCONFIGURED,
                'healthy_for_direct'  => false,
                'effective_delivery'  => 'hold_auth',
                'rss_fallback_active' => false,
                'error'               => 'Hverken Direct token eller RSS-feed er aktivt for kanalen.',
                'missing_scopes'      => [],
                'expires_in_days'     => null,
                'reconnect_guide'     => '',
            ];
        }

        /**
         * @return array<string, mixed>
         */
        public static function audit_expiring_tokens(): array
        {
            $sent_alerts = get_option(self::OPT_EXPIRY_ALERTS, []);
            if (!is_array($sent_alerts)) {
                $sent_alerts = [];
            }

            $warnings = [];
            foreach (self::SUPPORTED_CHANNELS as $channel) {
                $creds = self::inspect_channel_credentials($channel);
                if (!$creds['has_token'] || $creds['expires_at'] === null) {
                    continue;
                }

                $days_left = (float) $creds['expires_in_days'];

                if ($creds['is_expired']) {
                    self::trip($channel, 401, 'Token udløbet ved daglig kontrol.');
                    continue;
                }

                $bucket = null;
                if ($days_left <= 1.0) {
                    $bucket = '24h_' . (string) $creds['expires_at'];
                } elseif ($days_left <= 7.0) {
                    $bucket = '7d_' . (string) $creds['expires_at'];
                }

                if ($bucket === null || ($sent_alerts[$channel] ?? '') === $bucket) {
                    continue;
                }

                $sent_alerts[$channel] = $bucket;
                $warnings[$channel]    = [
                    'expires_at'      => gmdate('c', (int) $creds['expires_at']),
                    'expires_in_days' => round($days_left, 1),
                    'guide'           => self::build_reconnect_guide($channel, self::STATE_PAUSED_AUTH, []),
                ];
            }

            if ($warnings !== []) {
                update_option(self::OPT_EXPIRY_ALERTS, $sent_alerts, false);
                self::dispatch_expiry_digest($warnings);
            }

            return [
                'checked_at' => gmdate('c'),
                'warnings'   => $warnings,
            ];
        }

        public static function on_option_updated(string $option, mixed $old_value, mixed $new_value): void
        {
            if ($option === self::OPT_BREAKERS || $option === self::OPT_EXPIRY_ALERTS) {
                return;
            }

            foreach (self::SUPPORTED_CHANNELS as $ch) {
                if (str_contains($option, $ch) && (str_contains($option, 'token') || str_contains($option, 'oauth') || str_contains($option, 'key'))) {
                    if ($old_value !== $new_value && !empty($new_value)) {
                        self::reset_breaker($ch);
                    }
                }
            }

            if ($option === 'sgap_settings' && is_array($new_value)) {
                $old_arr = is_array($old_value) ? $old_value : [];
                foreach (self::SUPPORTED_CHANNELS as $ch) {
                    foreach (['_access_token', '_refresh_token', '_app_password', '_bot_token'] as $suffix) {
                        $k = $ch . $suffix;
                        if (!empty($new_value[$k]) && ($new_value[$k] !== ($old_arr[$k] ?? null))) {
                            self::reset_breaker($ch);
                        }
                    }
                }
            }
        }

        public static function register_rest_routes(): void
        {
            register_rest_route('sgap/v1', '/channel-health/breakers', [
                'methods'             => 'GET',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'callback'            => static fn(): \WP_REST_Response => new \WP_REST_Response(self::check_all(), 200),
            ]);

            register_rest_route('sgap/v1', '/channel-health/reset', [
                'methods'             => 'POST',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'args'                => [
                    'channel' => [
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                ],
                'callback' => static function (\WP_REST_Request $req): \WP_REST_Response {
                    $ch    = (string) $req->get_param('channel');
                    $reset = self::reset_breaker($ch);
                    return new \WP_REST_Response([
                        'reset'  => $reset,
                        'status' => self::evaluate_channel($ch),
                    ], 200);
                },
            ]);
        }

        /**
         * @return array{has_token: bool, expires_at: ?int, expires_in_days: ?float, is_expired: bool, missing_scopes: array<int, string>}
         */
        private static function inspect_channel_credentials(string $channel): array
        {
            $token_candidates = [
                self::get_setting($channel . '_access_token', ''),
                self::get_setting($channel . '_bot_token', ''),
                self::get_setting($channel . '_app_password', ''),
                get_option('sgap_' . $channel . '_access_token', ''),
            ];

            $oauth_blob = get_option('sgap_oauth_' . $channel, []);
            if (is_array($oauth_blob) && !empty($oauth_blob['access_token'])) {
                $token_candidates[] = (string) $oauth_blob['access_token'];
            }

            $has_token = false;
            foreach ($token_candidates as $cand) {
                if (is_string($cand) && trim($cand) !== '' && trim($cand) !== 'not set') {
                    $has_token = true;
                    break;
                }
            }

            $raw_exp = $oauth_blob['expires_at']
                ?? self::get_setting($channel . '_token_expires_at', null)
                ?? get_option('sgap_' . $channel . '_expires_at', null);

            $expires_at = null;
            if (is_numeric($raw_exp) && (int) $raw_exp > 0) {
                $expires_at = (int) $raw_exp;
            } elseif (is_string($raw_exp) && trim($raw_exp) !== '') {
                $parsed = strtotime($raw_exp);
                if ($parsed !== false && $parsed > 0) {
                    $expires_at = $parsed;
                }
            }

            $now             = time();
            $is_expired      = ($expires_at !== null && $expires_at <= $now);
            $expires_in_days = ($expires_at !== null) ? round(($expires_at - $now) / DAY_IN_SECONDS, 2) : null;

            $granted_raw = $oauth_blob['scope']
                ?? $oauth_blob['scopes']
                ?? self::get_setting($channel . '_scopes', '');

            $missing_scopes = [];
            $required       = self::REQUIRED_SCOPES[$channel] ?? [];

            if ($required !== [] && !empty($granted_raw)) {
                $granted = is_array($granted_raw)
                    ? array_map('trim', array_map('strval', $granted_raw))
                    : (preg_split('/[\s,]+/', strtolower(trim((string) $granted_raw)), -1, PREG_SPLIT_NO_EMPTY) ?: []);

                foreach ($required as $req_scope) {
                    if (!in_array(strtolower($req_scope), array_map('strtolower', $granted), true)) {
                        $missing_scopes[] = $req_scope;
                    }
                }
            }

            return [
                'has_token'       => $has_token,
                'expires_at'      => $expires_at,
                'expires_in_days' => $expires_in_days,
                'is_expired'      => $is_expired,
                'missing_scopes'  => $missing_scopes,
            ];
        }

        private static function is_direct_enabled_for_channel(string $channel): bool
        {
            $flag = strtolower(trim((string) self::get_setting($channel . '_direct', 'no')));
            if (in_array($flag, ['yes', '1', 'true', 'on'], true)) {
                return true;
            }

            $publish_mode = strtolower(trim((string) self::get_setting('publish_mode', 'rss')));
            if ($publish_mode === 'direct' && !in_array($channel, self::RSS_CAPABLE_CHANNELS, true)) {
                return true;
            }

            return false;
        }

        public static function is_rss_fallback_available(string $channel): bool
        {
            if (!in_array($channel, self::RSS_CAPABLE_CHANNELS, true)) {
                return false;
            }

            $fallback_opt = strtolower(trim((string) self::get_setting('rss_fallback_on_auth_fail', 'yes')));
            if (in_array($fallback_opt, ['no', '0', 'false', 'off'], true)) {
                return false;
            }

            return in_array($channel, self::get_active_channels_list(), true);
        }

        /**
         * @return array<int, string>
         */
        public static function get_active_channels_list(): array
        {
            $raw = self::get_setting('channels', 'pinterest,facebook,instagram');
            if (is_array($raw)) {
                $list = array_map('sanitize_key', array_map('strval', $raw));
            } else {
                $list = array_map('sanitize_key', explode(',', (string) $raw));
            }

            $filtered = array_values(array_intersect($list, self::SUPPORTED_CHANNELS));
            return $filtered !== [] ? $filtered : ['pinterest', 'facebook', 'instagram'];
        }

        /**
         * @param array<int, string> $missing_scopes
         */
        private static function build_reconnect_guide(string $channel, string $state, array $missing_scopes): string
        {
            $scopes    = $missing_scopes !== [] ? $missing_scopes : (self::REQUIRED_SCOPES[$channel] ?? []);
            $scope_str = implode(',', $scopes);

            return match ($channel) {
                'pinterest' => sprintf(
                    'WP Admin -> Steamgears Autopilot -> Channels -> klik "Reconnect Pinterest" med scopes: %s',
                    $scope_str !== '' ? $scope_str : 'boards:read,boards:write,pins:read,pins:write,user_accounts:read'
                ),
                'facebook', 'instagram' => sprintf(
                    'Opdatér langlivet Meta Page Access Token + Instagram Business ID i Channels (påkrævede scopes: %s).',
                    $scope_str !== '' ? $scope_str : 'pages_manage_posts,pages_read_engagement,instagram_basic,instagram_content_publish'
                ),
                default => sprintf(
                    'Genforbind %s under Steamgears Autopilot -> Channels%s.',
                    ucfirst($channel),
                    ($state === self::STATE_NEEDS_SCOPE && $scope_str !== '') ? ' med scopes: ' . $scope_str : ''
                ),
            };
        }

        /**
         * @param array<string, mixed> $entry
         */
        private static function dispatch_single_alert(string $channel, array $entry): void
        {
            $host  = (string) wp_parse_url(home_url('/'), PHP_URL_HOST);
            $route = !empty($entry['rss_fallback_active']) ? 'Publer RSS-fallback AKTIV' : 'Kø sat på hold_auth';
            $text  = sprintf(
                "[SGAP Circuit Breaker] %s -> %s (%s, HTTP %d)\nRute: %s\nFejl: %s\nHandling: %s",
                $host,
                strtoupper($channel),
                (string) $entry['state'],
                (int) $entry['http_code'],
                $route,
                (string) $entry['error'],
                (string) $entry['reconnect_guide']
            );

            self::ping_telegram($text);
            self::ping_command_center('circuit_breaker_tripped', [
                'site'    => home_url('/'),
                'channel' => $channel,
                'breaker' => $entry,
            ]);
        }

        /**
         * @param array<string, array<string, mixed>> $warnings
         */
        private static function dispatch_expiry_digest(array $warnings): void
        {
            $host  = (string) wp_parse_url(home_url('/'), PHP_URL_HOST);
            $lines = ["[SGAP Token Varsel] {$host}:"];

            foreach ($warnings as $ch => $info) {
                $lines[] = sprintf(
                    '- %s udløber om %s dage (%s). %s',
                    strtoupper($ch),
                    (string) $info['expires_in_days'],
                    (string) $info['expires_at'],
                    (string) $info['guide']
                );
            }

            self::ping_telegram(implode("\n", $lines));
            self::ping_command_center('token_expiry_warning', [
                'site'     => home_url('/'),
                'warnings' => $warnings,
            ]);
        }

        private static function ping_telegram(string $message): void
        {
            $bot_token = trim((string) self::get_setting('telegram_bot_token', ''));
            $chat_id   = trim((string) self::get_setting('telegram_alert_chat_id', self::get_setting('telegram_chat_id', '')));

            if ($bot_token === '' || $bot_token === 'not set' || $chat_id === '') {
                return;
            }

            $url = sprintf('https://api.telegram.org/bot%s/sendMessage', rawurlencode($bot_token));
            wp_safe_remote_post($url, [
                'timeout'            => 10,
                'redirection'        => 0,
                'reject_unsafe_urls' => true,
                'sslverify'          => true,
                'headers'            => ['Content-Type' => 'application/json; charset=utf-8'],
                'body'               => (string) wp_json_encode([
                    'chat_id'                  => $chat_id,
                    'text'                     => $message,
                    'disable_web_page_preview' => true,
                ]),
            ]);
        }

        /**
         * @param array<string, mixed> $payload
         */
        private static function ping_command_center(string $event, array $payload): void
        {
            $cc_base = rtrim(trim((string) self::get_setting('command_center_url', '')), '/');
            if ($cc_base === '' || !str_starts_with($cc_base, 'https://')) {
                return;
            }

            $secret  = (string) self::get_setting('webhook_secret', self::get_setting('cc_secret', ''));
            $body    = (string) wp_json_encode(['event' => $event, 'sent_at' => gmdate('c'), 'payload' => $payload]);
            $headers = ['Content-Type' => 'application/json; charset=utf-8'];
            if ($secret !== '') {
                $headers['X-SGAP-Signature'] = hash_hmac('sha256', $body, $secret);
            }

            wp_safe_remote_post($cc_base . '/api/social-hook', [
                'timeout'            => 10,
                'redirection'        => 0,
                'reject_unsafe_urls' => true,
                'sslverify'          => true,
                'headers'            => $headers,
                'body'               => $body,
            ]);
        }

        private static function looks_like_scope_error(string $err): bool
        {
            $lower = strtolower($err);
            foreach (['scope', 'permission', 'boards:write', 'pins:write', 'insufficient', 'not authorized for'] as $needle) {
                if (str_contains($lower, $needle)) {
                    return true;
                }
            }
            return false;
        }

        private static function redact_secrets(string $text): string
        {
            $clean = preg_replace('/Bearer\s+[A-Za-z0-9\-._~+\/]+=*/i', 'Bearer [REDACTED]', $text) ?? $text;
            $clean = preg_replace('/(access_token|refresh_token|client_secret|api_key)=([^&\s"\']+)/i', '$1=[REDACTED]', $clean) ?? $clean;
            return mb_substr(trim(wp_strip_all_tags($clean)), 0, 280, 'UTF-8');
        }

        /**
         * @return array<string, array<string, mixed>>
         */
        public static function get_all_breakers(): array
        {
            $raw = get_option(self::OPT_BREAKERS, []);
            return is_array($raw) ? $raw : [];
        }

        public static function get_setting(string $key, mixed $default = null): mixed
        {
            $settings = get_option('sgap_settings', []);
            if (is_array($settings) && array_key_exists($key, $settings) && $settings[$key] !== '' && $settings[$key] !== null) {
                return $settings[$key];
            }
            $standalone = get_option('sgap_' . $key, null);
            if ($standalone !== null && $standalone !== '') {
                return $standalone;
            }
            return $default;
        }

        private static function normalize_channel(string $channel): string
        {
            $clean = sanitize_key(strtolower(trim($channel)));
            return ($clean === 'x') ? 'twitter' : $clean;
        }
    }

    SGAP_Channel_Circuit_Breaker::init();
}


