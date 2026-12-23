<?php
/**
 * Plugin Name: Command Center Bridge Ingest (MU-Plugin v3.1)
 * Description: Standalone HMAC-SHA256 bridge (/wp-json/cc-bridge/v1/ingest) for Command Center Autopilot v3.1 across all 7 sites. Safe alongside Steamgears Autopilot (guarded by class_exists). Hard-locked to post_status=draft with slug idempotency and _cc_json_ld_history.
 * Version: 3.1.0
 * Author: Command Center
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SGAP_CC_Bridge_Ingest')) {
    final class SGAP_CC_Bridge_Ingest
    {
        public const NS = 'cc-bridge/v1';
        public const OPT_SECRET = 'sgap_cc_bridge_secret';
        public const META_JSON_LD = '_cc_json_ld';
        public const META_JSON_LD_HISTORY = '_cc_json_ld_history';
        public const META_AUTHOR_DISPLAY = '_sgap_editorial_author';

        public static function init(): void
        {
            add_action('rest_api_init', [self::class, 'routes']);
            add_action('init', [self::class, 'register_meta'], 15);
        }

        public static function register_meta(): void
        {
            if (!function_exists('register_post_meta')) {
                return;
            }
            register_post_meta('', self::META_JSON_LD, [
                'show_in_rest' => true,
                'single' => true,
                'type' => 'string',
                'sanitize_callback' => [self::class, 'sanitize_json_ld'],
                'auth_callback' => static fn(): bool => current_user_can('edit_posts'),
            ]);
        }

        public static function routes(): void
        {
            register_rest_route(self::NS, '/ingest', [
                'methods' => 'POST',
                'callback' => [self::class, 'rest_ingest'],
                'permission_callback' => '__return_true',
            ]);
        }

        public static function bridge_secret(): string
        {
            foreach (['CC_BRIDGE_SECRET', 'SGAP_CC_BRIDGE_SECRET', 'BRIDGE_SECRET'] as $const) {
                if (defined($const) && is_string(constant($const)) && trim((string) constant($const)) !== '') {
                    return trim((string) constant($const));
                }
            }
            foreach ([self::OPT_SECRET, 'cc_bridge_secret'] as $opt_name) {
                $opt = get_option($opt_name, '');
                if (is_string($opt) && trim($opt) !== '') {
                    return trim($opt);
                }
            }
            if (class_exists('SGAP_CC') && defined('SGAP_CC::LINK')) {
                $link = get_option(SGAP_CC::LINK, []);
                if (is_array($link) && !empty($link['secret']) && is_string($link['secret'])) {
                    return trim($link['secret']);
                }
            }
            return '';
        }

        public static function verify_signature(string $raw_body, string $header_sig, ?string $secret = null): bool
        {
            $sec = $secret !== null ? trim($secret) : self::bridge_secret();
            if ($sec === '' || $raw_body === '' || $header_sig === '') {
                return false;
            }
            $given = trim($header_sig);
            if (str_starts_with(strtolower($given), 'sha256=')) {
                $given = substr($given, 7);
            }
            if (strlen($given) !== 64 || !ctype_xdigit($given)) {
                return false;
            }
            $expected = hash_hmac('sha256', $raw_body, $sec);
            return hash_equals($expected, strtolower($given));
        }

        public static function sanitize_json_ld(mixed $raw_value): string
        {
            if ($raw_value === null || $raw_value === '' || $raw_value === []) {
                return '';
            }
            $clean = is_string($raw_value)
                ? (string) preg_replace('#^\s*<script[^>]*>|</script>\s*$#i', '', trim($raw_value))
                : $raw_value;
            $decoded = is_string($clean) ? json_decode($clean, true) : $clean;
            if (empty($decoded) || !is_array($decoded)) {
                return '';
            }
            $encoded = function_exists('wp_json_encode')
                ? (string) wp_json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : (string) json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return str_replace('</', '<\/', $encoded);
        }

        private static function find_existing_post_by_slug(string $slug): ?object
        {
            if ($slug === '' || !function_exists('get_page_by_path')) {
                return null;
            }
            $found = get_page_by_path($slug, defined('OBJECT') ? OBJECT : 'OBJECT', 'post');
            if (is_object($found) && !empty($found->ID) && ($found->post_status ?? '') !== 'trash') {
                return $found;
            }
            return null;
        }

        public static function rest_ingest(\WP_REST_Request $request)
        {
            $secret = self::bridge_secret();
            if ($secret === '') {
                return new \WP_Error('cc_bridge_unconfigured', 'CC_BRIDGE_SECRET is not configured on this site.', ['status' => 503]);
            }

            $raw_body = method_exists($request, 'get_body') ? (string) $request->get_body() : '';
            if ($raw_body === '') {
                $params = $request->get_json_params();
                if (is_array($params) && $params !== []) {
                    $raw_body = (string) wp_json_encode($params);
                }
            }
            $sig = method_exists($request, 'get_header') ? (string) $request->get_header('x_cc_signature') : '';
            if ($sig === '' && isset($_SERVER['HTTP_X_CC_SIGNATURE'])) {
                $sig = (string) $_SERVER['HTTP_X_CC_SIGNATURE'];
            }

            if (!self::verify_signature($raw_body, $sig, $secret)) {
                return new \WP_Error('cc_bridge_bad_signature', 'Invalid or missing X-CC-Signature.', ['status' => 401]);
            }

            $data = json_decode($raw_body, true);
            if (!is_array($data)) {
                $data = $request->get_params();
            }
            $title = trim(sanitize_text_field((string) ($data['title'] ?? '')));
            $raw_slug = trim((string) ($data['slug'] ?? ''));
            $slug = sanitize_title($raw_slug !== '' ? $raw_slug : $title);
            if ($title === '' && $slug === '') {
                return new \WP_Error('cc_bridge_invalid_payload', 'Ingest requires title or slug.', ['status' => 400]);
            }
            if ($title === '') {
                $title = ucwords(str_replace('-', ' ', $slug));
            }
            $raw_content = (string) ($data['content'] ?? '');
            $content = function_exists('wp_kses_post') ? wp_kses_post($raw_content) : $raw_content;
            $author_display = trim(sanitize_text_field((string) ($data['author_display'] ?? '')));

            $existing = self::find_existing_post_by_slug($slug);
            $updated = false;
            if ($existing !== null) {
                $pid = (int) $existing->ID;
                $current_status = (string) ($existing->post_status ?? 'draft');
                if ($current_status === 'draft' && function_exists('wp_update_post')) {
                    wp_update_post([
                        'ID' => $pid,
                        'post_title' => $title,
                        'post_content' => $content,
                        'post_status' => 'draft',
                    ]);
                    $updated = true;
                }
            } else {
                $inserted = wp_insert_post([
                    'post_type' => 'post',
                    'post_status' => 'draft',
                    'post_title' => $title,
                    'post_name' => $slug,
                    'post_content' => $content,
                    'comment_status' => 'closed',
                    'ping_status' => 'closed',
                ], true);
                if (is_wp_error($inserted) || (int) $inserted <= 0) {
                    $msg = is_wp_error($inserted) ? $inserted->get_error_message() : 'insert failed';
                    return new \WP_Error('cc_bridge_insert_failed', 'Could not save draft: ' . $msg, ['status' => 500]);
                }
                $pid = (int) $inserted;
            }

            if ($author_display !== '') {
                update_post_meta($pid, self::META_AUTHOR_DISPLAY, $author_display);
            }

            if (array_key_exists('json_ld', $data) && !empty($data['json_ld'])) {
                $san = self::sanitize_json_ld($data['json_ld']);
                if ($san !== '') {
                    $prev = (string) get_post_meta($pid, self::META_JSON_LD, true);
                    if ($prev !== '' && $prev !== $san && function_exists('add_post_meta')) {
                        add_post_meta($pid, self::META_JSON_LD_HISTORY, (string) wp_json_encode([
                            'archived_at' => gmdate('c'),
                            'json_ld' => $prev,
                        ]));
                    }
                    update_post_meta($pid, self::META_JSON_LD, $san);
                }
            }

            $url = function_exists('get_permalink') ? (string) get_permalink($pid) : home_url('/' . $slug . '/');
            return new \WP_REST_Response([
                'ok' => true,
                'post_id' => $pid,
                'id' => $pid,
                'slug' => $slug,
                'status' => $existing !== null ? (string) ($existing->post_status ?? 'draft') : 'draft',
                'updated' => $updated,
                'created' => $existing === null,
                'url' => $url,
            ], $existing === null ? 201 : 200);
        }
    }

    SGAP_CC_Bridge_Ingest::init();
}
