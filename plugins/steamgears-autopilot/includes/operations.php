<?php
/**
 * SGAP_Operations — persistent idempotency log for Command Center bridge operations (7.118.3, P47).
 *
 * Stores completed operation results keyed by X-Op-Id in option `sgap_cc_operations`
 * (autoload = false) as a 100-entry ring buffer with a 7-day TTL, and exposes:
 *   GET /wp-json/sgap/v1/operations/{op_id}
 *
 * @package Steamgears_Autopilot
 */

if (!defined('ABSPATH')) {
    exit;
}

class SGAP_Operations {
    const OPTION = 'sgap_cc_operations';
    const MAX_ENTRIES = 100;
    const TTL = 7 * DAY_IN_SECONDS;
    const OP_ID_PATTERN = '/^[A-Za-z0-9._:-]{1,96}$/';

    public static function init(): void {
        add_action('rest_api_init', [__CLASS__, 'routes']);
    }

    public static function can_read(): bool {
        return current_user_can('manage_options') || current_user_can('edit_posts');
    }

    public static function routes(): void {
        register_rest_route(SGAP_REST::NS, '/operations/(?P<op_id>[A-Za-z0-9._:-]{1,96})', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'rest_get'],
            'permission_callback' => [__CLASS__, 'can_read']
        ]);
    }

    public static function valid_op_id(string $op_id): bool {
        if ($op_id === '' || str_contains($op_id, "\n") || str_contains($op_id, "\r")) {
            return false;
        }
        return preg_match(self::OP_ID_PATTERN, $op_id) === 1;
    }

    /**
     * Reads X-Op-Id from WP_REST_Request::get_header('x_op_id'), $_SERVER['HTTP_X_OP_ID'],
     * or $request['op_id'] / string $request when valid. Returns '' when missing or invalid.
     */
    public static function header_op_id($request = null): string {
        if (is_object($request) && method_exists($request, 'get_header')) {
            $header = trim((string) $request->get_header('x_op_id'));
            if (self::valid_op_id($header)) {
                return $header;
            }
        }
        if (isset($_SERVER['HTTP_X_OP_ID'])) {
            $raw_server = function_exists('wp_unslash') ? wp_unslash((string) $_SERVER['HTTP_X_OP_ID']) : (string) $_SERVER['HTTP_X_OP_ID'];
            $header = trim($raw_server);
            if (self::valid_op_id($header)) {
                return $header;
            }
        }
        $param = '';
        if (is_string($request)) {
            $param = trim($request);
        } elseif (is_array($request)) {
            $param = trim((string) ($request['op_id'] ?? ''));
        } elseif (is_object($request)) {
            if (method_exists($request, 'get_param')) {
                $param = trim((string) $request->get_param('op_id'));
            } elseif ($request instanceof ArrayAccess) {
                $param = trim((string) ($request['op_id'] ?? ''));
            }
        }
        return self::valid_op_id($param) ? $param : '';
    }

    /** Returns non-expired stored entries ordered oldest → newest. */
    private static function load_valid(?int $now = null): array {
        $now = $now ?? time();
        $raw = get_option(self::OPTION, []);
        if (!is_array($raw)) {
            return [];
        }
        $valid = [];
        foreach ($raw as $key => $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $op_id = (string) ($entry['op_id'] ?? $key);
            if (!self::valid_op_id($op_id)) {
                continue;
            }
            $ts = isset($entry['recorded_ts']) ? (int) $entry['recorded_ts'] : (int) strtotime((string) ($entry['recorded_at'] ?? ''));
            if ($ts <= 0 || ($now - $ts) > self::TTL) {
                continue;
            }
            $valid[$op_id] = $entry;
        }
        return $valid;
    }

    public static function get(string $op_id, ?int $now = null): ?array {
        if (!self::valid_op_id($op_id)) {
            return null;
        }
        $entries = self::load_valid($now);
        if (!isset($entries[$op_id])) {
            return null;
        }
        $entry = $entries[$op_id];
        return [
            'op_id' => $op_id,
            'action' => (string) ($entry['action'] ?? ''),
            'status' => (string) ($entry['status'] ?? ''),
            'recorded_at' => (string) ($entry['recorded_at'] ?? ''),
            'result' => is_array($entry['result'] ?? null) ? $entry['result'] : []
        ];
    }

    public static function record(string $op_id, string $action, string $status, array $result = [], ?int $now = null): void {
        if (!self::valid_op_id($op_id)) {
            return;
        }
        $now = $now ?? time();
        $entries = self::load_valid($now);
        unset($entries[$op_id]);
        $entries[$op_id] = [
            'op_id' => $op_id,
            'action' => sanitize_key($action),
            'status' => sanitize_key($status),
            'recorded_at' => gmdate('Y-m-d\TH:i:s\Z', $now),
            'recorded_ts' => $now,
            'result' => $result
        ];
        if (count($entries) > self::MAX_ENTRIES) {
            $entries = array_slice($entries, -self::MAX_ENTRIES, null, true);
        }
        update_option(self::OPTION, $entries, false);
    }

    public static function rest_get(WP_REST_Request $request) {
        $op_id = trim((string) $request->get_param('op_id'));
        if (!self::valid_op_id($op_id)) {
            return new WP_Error('sgap_invalid_op_id', 'Invalid operation id.', ['status' => 400]);
        }
        $entry = self::get($op_id);
        if ($entry === null) {
            return [
                'ok' => true,
                'found' => false,
                'op_id' => $op_id,
                'status' => 'unknown'
            ];
        }
        return [
            'ok' => true,
            'found' => true,
            'op_id' => $op_id,
            'status' => $entry['status'],
            'action' => $entry['action'],
            'recorded_at' => $entry['recorded_at'],
            'result' => $entry['result']
        ];
    }
}
