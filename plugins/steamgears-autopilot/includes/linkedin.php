<?php
/**
 * Direct publishing to LinkedIn via the UGC Posts API (P43).
 *
 * Normalises a raw member ID to urn:li:person:<id>, verifies via GET /userinfo,
 * runs SGAP_Preflight, and publishes ARTICLE shares via POST /ugcPosts with
 * X-Restli-Protocol-Version: 2.0.0.
 *
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_LinkedIn {
    const API = 'https://api.linkedin.com/v2';

    /** @var callable|null Test seam: function(string $method, string $url, array $args) */
    public static $transport = null;

    public static function author_urn(): string {
        $raw = trim((string) SGAP_Settings::get('linkedin_author_urn', ''));
        if ($raw === '') {
            return '';
        }
        return str_starts_with($raw, 'urn:li:') ? $raw : 'urn:li:person:' . $raw;
    }

    public static function token(): string {
        return trim((string) SGAP_Settings::get('linkedin_access_token', ''));
    }

    public static function configured(): bool {
        return self::author_urn() !== '' && self::token() !== '';
    }

    public static function handles(string $channel): bool {
        return $channel === 'linkedin'
            && self::configured()
            && (SGAP_Direct::only_mode() || SGAP_Settings::get('linkedin_direct', 'no') === 'yes');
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
                'X-Restli-Protocol-Version' => '2.0.0',
            ],
        ];
        if ($json !== null) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body'] = wp_json_encode($json);
        }
        $response = self::http($method, $url, $args);
        if (is_wp_error($response)) {
            return new WP_Error('sgap_linkedin_network', 'LinkedIn could not be reached: ' . $response->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $raw = (string) wp_remote_retrieve_body($response);
        $data = $raw !== '' ? json_decode($raw, true) : [];
        if ($code < 200 || $code >= 300) {
            $reason = is_array($data) ? trim((string) ($data['message'] ?? $data['error_description'] ?? '')) : '';
            return new WP_Error(
                'sgap_linkedin_http',
                'LinkedIn: ' . ($reason !== '' ? $reason : 'HTTP ' . $code),
                ['status' => $code]
            );
        }
        $restli = (string) wp_remote_retrieve_header($response, 'x-restli-id');
        if (!is_array($data)) {
            $data = [];
        }
        if ($restli !== '' && empty($data['id'])) {
            $data['id'] = $restli;
        }
        return $data;
    }

    /** Verifies token via GET /userinfo. @return array|WP_Error */
    public static function verify() {
        if (self::token() === '') {
            return new WP_Error('sgap_linkedin_setup', 'LinkedIn is not configured: add the author URN/ID and access token.');
        }
        $user = self::request('GET', '/userinfo');
        if (is_wp_error($user)) {
            return $user;
        }
        return [
            'username' => (string) ($user['name'] ?? $user['email'] ?? ''),
            'id' => (string) ($user['sub'] ?? $user['id'] ?? ''),
        ];
    }

    /** @return string|WP_Error 'linkedin:' . $id on success */
    public static function publish(array $row) {
        if (!self::configured()) {
            return new WP_Error('sgap_linkedin_setup', 'LinkedIn is not configured: add the author URN/ID and access token.');
        }
        $check = SGAP_Preflight::check('linkedin', $row);
        if (!$check['ok']) {
            return new WP_Error('sgap_linkedin_preflight', SGAP_Preflight::message($check['problems']));
        }
        $row = $check['row'];
        $url = SGAP_Text::link($row);
        $body = trim((string) ($row['body'] ?? ''));
        $title = trim((string) ($row['title'] ?? ''));
        $max = SGAP_Preflight::CAPTION['linkedin'] ?? 3000;
        $commentary = SGAP_Text::shorten($body !== '' ? $body : $title, $max);
        if ($commentary === '') {
            return new WP_Error('sgap_linkedin_text', 'LinkedIn: the post has no text.');
        }

        $share = [
            'shareCommentary' => ['text' => $commentary],
            'shareMediaCategory' => $url !== '' ? 'ARTICLE' : 'NONE',
        ];
        if ($url !== '') {
            $share['media'] = [[
                'status' => 'READY',
                'originalUrl' => $url,
                'title' => ['text' => $title !== '' ? $title : SGAP_Text::shorten($commentary, 140)],
            ]];
        }

        $payload = [
            'author' => self::author_urn(),
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => $share,
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
            ],
        ];
        $res = self::request('POST', '/ugcPosts', $payload);
        if (is_wp_error($res)) {
            return $res;
        }
        $id = (string) ($res['id'] ?? '');
        if ($id === '') {
            return new WP_Error('sgap_linkedin', 'LinkedIn published nothing (no post id in the response).');
        }
        return 'linkedin:' . $id;
    }
}
