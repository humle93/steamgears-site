<?php
/**
 * Direct publishing to X / Twitter via API v2 (P43).
 *
 * Reserves 25 characters for the t.co-wrapped tracking link inside the 280-character
 * budget, runs SGAP_Preflight, and posts via POST /2/tweets.
 *
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_Twitter {
    const API = 'https://api.x.com/2';
    const MAX = 280;
    const LINK_COST = 25;

    /** @var callable|null Test seam: function(string $method, string $url, array $args) */
    public static $transport = null;

    public static function username(): string {
        return ltrim(trim((string) SGAP_Settings::get('twitter_username', '')), '@');
    }

    public static function token(): string {
        return trim((string) SGAP_Settings::get('twitter_access_token', ''));
    }

    public static function configured(): bool {
        return self::token() !== '';
    }

    public static function handles(string $channel): bool {
        return $channel === 'twitter'
            && self::configured()
            && (SGAP_Direct::only_mode() || SGAP_Settings::get('twitter_direct', 'no') === 'yes');
    }

    private static function http(string $method, string $url, array $args = []) {
        if (is_callable(self::$transport)) {
            return call_user_func(self::$transport, $method, $url, $args);
        }
        return wp_remote_request($url, array_merge(['method' => $method, 'timeout' => 25], $args));
    }

    private static function request(string $method, string $path, ?array $json = null) {
        $url = self::API . '/' . ltrim($path, '/');
        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . self::token(),
                'Accept' => 'application/json',
            ],
        ];
        if ($json !== null) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body'] = wp_json_encode($json);
        }
        $response = self::http($method, $url, $args);
        if (is_wp_error($response)) {
            return new WP_Error('sgap_twitter_network', 'X / Twitter could not be reached: ' . $response->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code < 200 || $code >= 300 || !is_array($data)) {
            $reason = is_array($data) ? trim((string) ($data['detail'] ?? $data['title'] ?? $data['error'] ?? '')) : '';
            return new WP_Error(
                'sgap_twitter_http',
                'X / Twitter: ' . ($reason !== '' ? $reason : 'HTTP ' . $code),
                ['status' => $code]
            );
        }
        return $data;
    }

    /** Verifies credentials via GET /users/me. @return array|WP_Error */
    public static function verify() {
        if (!self::configured()) {
            return new WP_Error('sgap_twitter_setup', 'X / Twitter is not configured: add an access token.');
        }
        $res = self::request('GET', '/users/me');
        if (is_wp_error($res)) {
            return $res;
        }
        $user = is_array($res['data'] ?? null) ? $res['data'] : $res;
        return [
            'username' => (string) ($user['username'] ?? self::username()),
            'id' => (string) ($user['id'] ?? ''),
        ];
    }

    /** Composes tweet text inside 280 chars, reserving 25 chars for the link when present. */
    public static function compose(array $row, string $url): string {
        $body = trim((string) ($row['body'] ?? ''));
        if ($body === '') {
            $body = trim((string) ($row['title'] ?? ''));
        }
        if ($body === '') {
            return '';
        }
        if ($url === '') {
            return SGAP_Text::shorten($body, self::MAX);
        }
        $room = self::MAX - self::LINK_COST;
        if ($room < 1) {
            return '';
        }
        return SGAP_Text::shorten($body, $room) . "\n\n" . $url;
    }

    /** @return string|WP_Error 'twitter:' . $id on success */
    public static function publish(array $row) {
        if (!self::configured()) {
            return new WP_Error('sgap_twitter_setup', 'X / Twitter is not configured: add an access token.');
        }
        $check = SGAP_Preflight::check('twitter', $row);
        if (!$check['ok']) {
            return new WP_Error('sgap_twitter_preflight', SGAP_Preflight::message($check['problems']));
        }
        $row = $check['row'];
        $url = SGAP_Text::link($row);
        $text = self::compose($row, $url);
        if ($text === '') {
            return new WP_Error('sgap_twitter_text', 'X / Twitter: the post has no text.');
        }

        $res = self::request('POST', '/tweets', ['text' => $text]);
        if (is_wp_error($res)) {
            return $res;
        }
        $id = (string) ($res['data']['id'] ?? $res['id'] ?? '');
        if ($id === '') {
            return new WP_Error('sgap_twitter', 'X / Twitter published nothing (no tweet id in the response).');
        }
        return 'twitter:' . $id;
    }
}
