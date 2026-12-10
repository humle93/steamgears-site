<?php
/**
 * Direct publishing to Threads via Meta's Threads Graph API (P43).
 *
 * Uses the two-step container flow (POST /{user_id}/threads -> POST /{user_id}/threads_publish),
 * supports both IMAGE (when image_url is provided) and TEXT containers, and honors the
 * shared threads_direct opt-in switch unless publish_mode=direct.
 *
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_Threads {
    const HOST = 'https://graph.threads.net/v1.0';

    /** @var callable|null Test seam: function(string $method, string $url, array $args) */
    public static $transport = null;

    public static function user_id(): string {
        return trim((string) SGAP_Settings::get('threads_user_id', ''));
    }

    public static function token(): string {
        return trim((string) SGAP_Settings::get('threads_access_token', ''));
    }

    public static function configured(): bool {
        return self::user_id() !== '' && self::token() !== '';
    }

    public static function handles(string $channel): bool {
        return $channel === 'threads'
            && self::configured()
            && (SGAP_Direct::only_mode() || SGAP_Settings::get('threads_direct', 'no') === 'yes');
    }

    private static function http(string $method, string $url, array $args = []) {
        if (is_callable(self::$transport)) {
            return call_user_func(self::$transport, $method, $url, $args);
        }
        return wp_remote_request($url, array_merge(['method' => $method, 'timeout' => 25], $args));
    }

    private static function request(string $method, string $path, array $params = []) {
        $url = self::HOST . '/' . ltrim($path, '/');
        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . self::token(),
                'Accept' => 'application/json',
            ],
        ];
        if ($method === 'GET') {
            if ($params) {
                $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
            }
        } else {
            $args['body'] = $params;
        }
        $response = self::http($method, $url, $args);
        if (is_wp_error($response)) {
            return new WP_Error('sgap_threads_network', 'Threads could not be reached: ' . $response->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code < 200 || $code >= 300 || !is_array($data)) {
            $reason = is_array($data['error'] ?? null) ? trim((string) ($data['error']['message'] ?? '')) : '';
            return new WP_Error(
                'sgap_threads_http',
                'Threads: ' . ($reason !== '' ? $reason : 'HTTP ' . $code),
                ['status' => $code]
            );
        }
        return $data;
    }

    /** Verifies credentials via GET /{user_id}?fields=id,username. @return array|WP_Error */
    public static function verify() {
        if (!self::configured()) {
            return new WP_Error('sgap_threads_setup', 'Threads is not configured: add the user ID and access token.');
        }
        $account = self::request('GET', '/' . rawurlencode(self::user_id()), ['fields' => 'id,username']);
        if (is_wp_error($account)) {
            return $account;
        }
        return [
            'username' => (string) ($account['username'] ?? ''),
            'id' => (string) ($account['id'] ?? self::user_id()),
        ];
    }

    /** @return string|WP_Error 'threads:' . $id on success */
    public static function publish(array $row) {
        if (!self::configured()) {
            return new WP_Error('sgap_threads_setup', 'Threads is not configured: add the user ID and access token.');
        }
        $check = SGAP_Preflight::check('threads', $row);
        if (!$check['ok']) {
            return new WP_Error('sgap_threads_preflight', SGAP_Preflight::message($check['problems']));
        }
        $row = $check['row'];
        $url = SGAP_Text::link($row);
        $limit = SGAP_Preflight::CAPTION['threads'] ?? 500;
        $text = SGAP_Text::compose($row, $url, $limit);
        if ($text === '') {
            return new WP_Error('sgap_threads_text', 'Threads: the post has no text, or the link leaves no room inside 500 characters.');
        }

        $image = trim((string) ($row['image_url'] ?? ''));
        $payload = [
            'media_type' => $image !== '' ? 'IMAGE' : 'TEXT',
            'text' => $text,
        ];
        if ($image !== '') {
            $payload['image_url'] = $image;
        }
        $container = self::request('POST', '/' . rawurlencode(self::user_id()) . '/threads', $payload);
        if (is_wp_error($container)) {
            return $container;
        }
        $creation_id = (string) ($container['id'] ?? '');
        if ($creation_id === '') {
            return new WP_Error('sgap_threads', 'Threads returned no container id.');
        }

        $published = self::request('POST', '/' . rawurlencode(self::user_id()) . '/threads_publish', [
            'creation_id' => $creation_id,
        ]);
        if (is_wp_error($published)) {
            return $published;
        }
        $id = (string) ($published['id'] ?? '');
        if ($id === '') {
            return new WP_Error('sgap_threads', 'Threads published nothing (no post id in the response).');
        }
        return 'threads:' . $id;
    }
}
