<?php
/**
 * Direct publishing, OAuth2 connect flow, and channel control for YouTube via YouTube Data API v3.
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_YouTube {
    const API_BASE    = 'https://www.googleapis.com/youtube/v3';
    const UPLOAD_BASE = 'https://www.googleapis.com/upload/youtube/v3';
    const AUTH_URL    = 'https://accounts.google.com/o/oauth2/v2/auth';
    const TOKEN_URL   = 'https://oauth2.googleapis.com/token';
    const TRANSIENT   = 'sgap_youtube_access_token';
    const STATE_KEY   = 'sgap_youtube_oauth_state';
    const NOTICE_KEY  = 'sgap_youtube_oauth_notice';
    const CHANNEL_KEY = 'sgap_youtube_channel_cache';
    const SCOPES      = 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.force-ssl';

    /** @var callable|null Test seam */
    public static $transport = null;

    public static function init(): void {
        add_action('admin_post_sgap_youtube_oauth_start', [__CLASS__, 'oauth_start']);
        add_action('admin_post_sgap_youtube_oauth', [__CLASS__, 'oauth_callback']);
        add_action('admin_post_sgap_youtube_disconnect', [__CLASS__, 'oauth_disconnect']);
        add_action('admin_notices', [__CLASS__, 'oauth_notice']);
    }

    public static function client_id(): string {
        return trim((string) SGAP_Settings::get('youtube_client_id', ''));
    }

    public static function client_secret(): string {
        return trim((string) SGAP_Settings::get('youtube_client_secret', ''));
    }

    public static function refresh_token(): string {
        return trim((string) SGAP_Settings::get('youtube_refresh_token', ''));
    }

    public static function default_privacy(): string {
<<<<<<< Updated upstream
        // Saved legacy visibility settings must never authorize disclosure.
        return 'private';
=======
        $v = trim((string) SGAP_Settings::get('youtube_privacy', 'private'));
        return in_array($v, ['public', 'unlisted', 'private'], true) ? $v : 'private';
>>>>>>> Stashed changes
    }

    public static function configured(): bool {
        return self::client_id() !== ''
            && self::client_secret() !== ''
            && self::refresh_token() !== '';
    }

    public static function handles(string $channel): bool {
        return $channel === 'youtube'
            && self::configured()
            && (SGAP_Direct::only_mode() || SGAP_Settings::get('youtube_direct', 'no') === 'yes');
    }

    public static function redirect_uri(): string {
        return admin_url('admin-post.php?action=sgap_youtube_oauth');
    }

    public static function keys_controls(): string {
        $has_app   = self::client_id() !== '' && self::client_secret() !== '';
        $connected = self::configured();
        $redirect  = self::redirect_uri();

        $html  = '<div class="sgap-yt-controls" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--sg-line,#cbd5e1);">';
        $html .= '<p class="description" style="margin-bottom:8px;"><strong>Authorized redirect URI (Google Cloud):</strong><br>'
            . '<code style="user-select:all;">' . esc_html($redirect) . '</code></p>';

        if (!$has_app) {
            $html .= '<p class="description">Gem <strong>Client ID</strong> og <strong>Client Secret</strong> først for at aktivere Forbind-knappen.</p>';
            return $html . '</div>';
        }

        if ($connected) {
            $ch = get_option(self::CHANNEL_KEY, []);
            if (is_array($ch) && !empty($ch['title'])) {
                $html .= '<p style="margin:0 0 8px;">'
                    . SGAP_UI::pill('Forbundet', 'ok') . ' '
                    . '<strong>' . esc_html((string) $ch['title']) . '</strong>'
                    . ' <code>' . esc_html((string) ($ch['id'] ?? '')) . '</code></p>';
            }
        }

        $start_url = wp_nonce_url(admin_url('admin-post.php?action=sgap_youtube_oauth_start'), 'sgap_youtube_oauth_start');
        $btn_label = $connected ? 'Forny YouTube-forbindelse' : 'Forbind YouTube';
        $html .= '<p style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0;">'
            . '<a class="button button-primary" href="' . esc_url($start_url) . '">' . esc_html($btn_label) . '</a>';

        if ($connected) {
            $disc_url = wp_nonce_url(admin_url('admin-post.php?action=sgap_youtube_disconnect'), 'sgap_youtube_disconnect');
            $html .= '<a class="button" href="' . esc_url($disc_url) . '" onclick="return confirm(\'Afbryd YouTube-forbindelsen?\');">Afbryd</a>';
        }

        $html .= '</p></div>';
        return $html;
    }

    public static function oauth_start(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Ingen adgang.', '', ['response' => 403]);
        }
        check_admin_referer('sgap_youtube_oauth_start');

        if (self::client_id() === '' || self::client_secret() === '') {
            self::redirect_with_notice('error', 'Indtast og gem YouTube Client ID og Client Secret først.');
        }

        $state = bin2hex(random_bytes(24));
        set_transient(self::STATE_KEY . '_' . get_current_user_id(), $state, 10 * MINUTE_IN_SECONDS);

        $url = add_query_arg([
            'client_id'              => self::client_id(),
            'redirect_uri'           => rawurlencode(self::redirect_uri()),
            'response_type'          => 'code',
            'scope'                  => rawurlencode(self::SCOPES),
            'access_type'            => 'offline',
            'prompt'                 => 'consent',
            'include_granted_scopes' => 'true',
            'state'                  => $state,
        ], self::AUTH_URL);

        wp_redirect($url);
        exit;
    }

    public static function oauth_callback(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Ingen adgang.', '', ['response' => 403]);
        }

        $error = isset($_GET['error']) ? sanitize_text_field(wp_unslash($_GET['error'])) : '';
        if ($error !== '') {
            self::redirect_with_notice('error', 'Google afviste godkendelsen: ' . $error);
        }

        $code  = isset($_GET['code']) ? trim((string) wp_unslash($_GET['code'])) : '';
        $state = isset($_GET['state']) ? trim((string) wp_unslash($_GET['state'])) : '';
        $key   = self::STATE_KEY . '_' . get_current_user_id();
        $saved = (string) get_transient($key);
        delete_transient($key);

        if ($code === '' || $state === '' || $saved === '' || !hash_equals($saved, $state)) {
            self::redirect_with_notice('error', 'Ugyldig eller udløbet OAuth state. Prøv igen.');
        }

        $res = self::http('POST', self::TOKEN_URL, [
            'body' => [
                'code'          => $code,
                'client_id'     => self::client_id(),
                'client_secret' => self::client_secret(),
                'redirect_uri'  => self::redirect_uri(),
                'grant_type'    => 'authorization_code',
            ],
        ]);
        if (is_wp_error($res)) {
            self::redirect_with_notice('error', 'Kunne ikke kontakte Google OAuth: ' . $res->get_error_message());
        }

        $http_code = (int) wp_remote_retrieve_response_code($res);
        $data = json_decode((string) wp_remote_retrieve_body($res), true);
        if ($http_code < 200 || $http_code >= 300 || !is_array($data) || empty($data['access_token'])) {
            $msg = is_array($data) ? (string) ($data['error_description'] ?? $data['error'] ?? '') : '';
            self::redirect_with_notice('error', 'Token-udveksling fejlede: ' . ($msg !== '' ? $msg : 'HTTP ' . $http_code));
        }

        $refresh = trim((string) ($data['refresh_token'] ?? ''));
        if ($refresh !== '') {
            SGAP_Settings::set('youtube_refresh_token', $refresh);
        } else {
            self::redirect_with_notice('error', 'Google sendte intet refresh_token. Fjern app-adgang i myaccount.google.com/permissions og prøv igen.');
        }

        $ttl = max(60, ((int) ($data['expires_in'] ?? 3600)) - 120);
        set_transient(self::TRANSIENT, (string) $data['access_token'], $ttl);

        $info = self::verify();
        if (is_wp_error($info)) {
            self::redirect_with_notice('warning', 'Token gemt, men kanal-tjek fejlede: ' . $info->get_error_message());
        }

        update_option(self::CHANNEL_KEY, $info, false);
        self::redirect_with_notice('success', 'YouTube forbundet til kanalen: ' . $info['title'] . ' (' . $info['id'] . ').');
    }

    public static function oauth_disconnect(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Ingen adgang.', '', ['response' => 403]);
        }
        check_admin_referer('sgap_youtube_disconnect');

        SGAP_Settings::set('youtube_refresh_token', '');
        delete_option(self::CHANNEL_KEY);
        delete_transient(self::TRANSIENT);

        self::redirect_with_notice('success', 'YouTube-forbindelsen er afbrudt.');
    }

    private static function redirect_with_notice(string $type, string $message): void {
        set_transient(self::NOTICE_KEY . '_' . get_current_user_id(), ['type' => $type, 'message' => $message], 60);
        wp_safe_redirect(admin_url('admin.php?page=sgap-settings#keys'));
        exit;
    }

    public static function oauth_notice(): void {
        if (!current_user_can('manage_options')) {
            return;
        }
        $key = self::NOTICE_KEY . '_' . get_current_user_id();
        $notice = get_transient($key);
        if (!is_array($notice) || empty($notice['message'])) {
            return;
        }
        delete_transient($key);
        $type = in_array($notice['type'] ?? '', ['success', 'warning', 'error'], true) ? $notice['type'] : 'info';
        echo '<div class="notice notice-' . esc_attr($type) . ' is-dismissible"><p><strong>Steamgears YouTube:</strong> '
            . esc_html((string) $notice['message']) . '</p></div>';
    }

    private static function http(string $method, string $url, array $args = []) {
        if (is_callable(self::$transport)) {
            return call_user_func(self::$transport, $method, $url, $args);
        }
        return wp_remote_request($url, array_merge(['method' => $method, 'timeout' => 60, 'redirection' => 0], $args));
    }

    public static function access_token(bool $force_refresh = false) {
        if (!self::configured()) {
            return new WP_Error('sgap_youtube_setup', 'YouTube er ikke konfigureret: mangler Client ID, Client Secret eller Refresh Token.');
        }
        if (!$force_refresh) {
            $cached = get_transient(self::TRANSIENT);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $res = self::http('POST', self::TOKEN_URL, [
            'body' => [
                'client_id'     => self::client_id(),
                'client_secret' => self::client_secret(),
                'refresh_token' => self::refresh_token(),
                'grant_type'    => 'refresh_token',
            ],
        ]);
        if (is_wp_error($res)) {
            return new WP_Error('sgap_youtube_oauth', 'YouTube OAuth-fejl: ' . $res->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $data = json_decode((string) wp_remote_retrieve_body($res), true);
        if ($code < 200 || $code >= 300 || empty($data['access_token'])) {
            $msg = is_array($data) ? (string) ($data['error_description'] ?? $data['error'] ?? '') : '';
            return new WP_Error('sgap_youtube_oauth', 'YouTube token-fornyelse fejlede: ' . ($msg !== '' ? $msg : 'HTTP ' . $code), ['status' => $code]);
        }

        $ttl = max(60, ((int) ($data['expires_in'] ?? 3600)) - 120);
        set_transient(self::TRANSIENT, (string) $data['access_token'], $ttl);
        return (string) $data['access_token'];
    }

    public static function request(string $method, string $path, ?array $json = null, array $query = []) {
        // Public/unlisted visibility and scheduled release require manual action in YouTube Studio.
        if (strtoupper($method) !== 'GET' && trim($path, '/') === 'videos' && isset($json['status'])) {
            $status = $json['status'];
            if (!is_array($status) || (isset($status['privacyStatus']) && $status['privacyStatus'] !== 'private')
                || array_key_exists('publishAt', $status)) {
                return new WP_Error('sgap_youtube_approval', 'Change visibility or schedule publication manually in YouTube Studio.');
            }
        }
        $token = self::access_token();
        if (is_wp_error($token)) {
            return $token;
        }
        $url = self::API_BASE . '/' . ltrim($path, '/');
        if ($query !== []) {
            $url = add_query_arg($query, $url);
        }
        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept'        => 'application/json',
            ],
        ];
        if ($json !== null) {
            $args['headers']['Content-Type'] = 'application/json; charset=UTF-8';
            $args['body'] = wp_json_encode($json);
        }

        $res = self::http($method, $url, $args);
        if (is_wp_error($res)) {
            return new WP_Error('sgap_youtube_network', 'YouTube kunne ikke nås: ' . $res->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $data = json_decode((string) wp_remote_retrieve_body($res), true);
        if ($code < 200 || $code >= 300 || !is_array($data)) {
            $reason = is_array($data) ? (string) ($data['error']['message'] ?? '') : '';
            return new WP_Error('sgap_youtube_http', 'YouTube: ' . ($reason !== '' ? $reason : 'HTTP ' . $code), ['status' => $code]);
        }
        return $data;
    }

    public static function verify() {
        $res = self::request('GET', '/channels', null, ['part' => 'snippet,statistics', 'mine' => 'true']);
        if (is_wp_error($res)) {
            return $res;
        }
        $item = $res['items'][0] ?? null;
        if (!is_array($item)) {
            return new WP_Error('sgap_youtube_channel', 'Ingen YouTube-kanal fundet på den godkendte Google-konto.');
        }
        return [
            'id'          => (string) ($item['id'] ?? ''),
            'title'       => (string) ($item['snippet']['title'] ?? ''),
            'subscribers' => (int) ($item['statistics']['subscriberCount'] ?? 0),
            'videos'      => (int) ($item['statistics']['videoCount'] ?? 0),
        ];
    }

    public static function get_video(string $video_id) {
        $res = self::request('GET', '/videos', null, ['part' => 'snippet,status', 'id' => $video_id]);
        if (is_wp_error($res)) {
            return $res;
        }
        $item = $res['items'][0] ?? null;
        if (!is_array($item)) {
            return new WP_Error('sgap_youtube_not_found', 'YouTube-video ikke fundet: ' . $video_id);
        }
        return $item;
    }

    public static function list_videos(int $limit = 10) {
        $res = self::request('GET', '/search', null, [
            'part'       => 'snippet',
            'forMine'    => 'true',
            'type'       => 'video',
            'order'      => 'date',
            'maxResults' => min(25, max(1, $limit)),
        ]);
        if (is_wp_error($res)) {
            return $res;
        }
        $out = [];
        foreach ((array) ($res['items'] ?? []) as $item) {
            $vid = (string) ($item['id']['videoId'] ?? '');
            if ($vid === '') continue;
            $out[] = [
                'video_id'     => $vid,
                'url'          => 'https://youtu.be/' . $vid,
                'title'        => (string) ($item['snippet']['title'] ?? ''),
                'published_at' => (string) ($item['snippet']['publishedAt'] ?? ''),
            ];
        }
        return $out;
    }

    public static function upload_video(string $file_path, array $meta) {
        if ((array_key_exists('privacy', $meta) && $meta['privacy'] !== 'private')
            || array_key_exists('publish_at', $meta)) {
            return new WP_Error('sgap_youtube_approval', 'Upload privately, then approve publication in YouTube Studio.');
        }
        if (!is_readable($file_path)) {
            return new WP_Error('sgap_youtube_file', 'Videofilen kan ikke læses: ' . $file_path);
        }
        $token = self::access_token();
        if (is_wp_error($token)) {
            return $token;
        }

        $size    = filesize($file_path);
        $mime = (string) wp_check_filetype($file_path)['type'];
        if (!$size || !str_starts_with($mime, 'video/')) {
            return new WP_Error('sgap_youtube_file', 'Select a non-empty video file.');
        }
<<<<<<< Updated upstream
        $status = ['privacyStatus' => 'private', 'selfDeclaredMadeForKids' => false];
=======
        $privacy = $meta['privacy'] ?? 'private';
        if (!in_array($privacy, ['public', 'unlisted', 'private'], true)) {
            return new WP_Error('sgap_youtube_privacy', 'Select a valid YouTube visibility.');
        }
        $status = ['privacyStatus' => $privacy, 'selfDeclaredMadeForKids' => false];
        if (!empty($meta['publish_at'])) {
            $status['privacyStatus'] = 'private';
            $status['publishAt'] = (string) $meta['publish_at'];
        }
>>>>>>> Stashed changes

        $payload = [
            'snippet' => [
                'title'       => mb_substr(trim((string) ($meta['title'] ?? 'Steamgears')), 0, 100),
                'description' => mb_substr(trim((string) ($meta['description'] ?? '')), 0, 5000),
                'tags'        => array_values(array_filter(array_map('trim', (array) ($meta['tags'] ?? [])))),
                'categoryId'  => (string) ($meta['category_id'] ?? '22'),
            ],
            'status' => $status,
        ];

        $init_url = add_query_arg(['uploadType' => 'resumable', 'part' => 'snippet,status'], self::UPLOAD_BASE . '/videos');
        $init = self::http('POST', $init_url, [
            'headers' => [
                'Authorization'           => 'Bearer ' . $token,
                'Content-Type'            => 'application/json; charset=UTF-8',
                'X-Upload-Content-Length' => (string) $size,
                'X-Upload-Content-Type'   => $mime,
            ],
            'body' => wp_json_encode($payload),
        ]);
        if (is_wp_error($init)) {
            return $init;
        }
        $location = (string) wp_remote_retrieve_header($init, 'location');
        if ((int) wp_remote_retrieve_response_code($init) !== 200
            || !preg_match('~^https://(?:www|youtube)\.googleapis\.com/upload/youtube/v3/videos\?~', $location)) {
            return new WP_Error('sgap_youtube_upload_init', 'YouTube returnerede ingen upload-URL (HTTP ' . wp_remote_retrieve_response_code($init) . ').');
        }

        // A WordPress worker should never have to buffer the whole video.
        $stream = fopen($file_path, 'rb');
        if (!$stream) return new WP_Error('sgap_youtube_file', 'Could not open video.');
        try {
            $offset = 0;
            while ($offset < $size) {
                $length = min(8 * 1024 * 1024, $size - $offset);
                $chunk = fread($stream, $length);
                if ($chunk === false || strlen($chunk) !== $length) {
                    return new WP_Error('sgap_youtube_read', 'Could not read the entire video.');
                }
                $end = $offset + $length - 1;
                $put = self::http('PUT', $location, [
                    'timeout' => 300,
                    'headers' => [
                        'Authorization' => 'Bearer ' . $token,
                        'Content-Type' => $mime,
                        'Content-Length' => (string) $length,
                        'Content-Range' => "bytes $offset-$end/$size",
                    ],
                    'body' => $chunk,
                ]);
                if (is_wp_error($put)) return $put;
                $code = (int) wp_remote_retrieve_response_code($put);
                $offset += $length;
                if ($offset < $size && ($code !== 308 || wp_remote_retrieve_header($put, 'range') !== "bytes=0-$end")) {
                    return new WP_Error('sgap_youtube_chunk', 'YouTube did not confirm the entire video segment.');
                }
            }
        } finally {
            fclose($stream);
        }
        $data = json_decode((string) wp_remote_retrieve_body($put), true);
        if ($code < 200 || $code >= 300 || empty($data['id'])) {
            $reason = is_array($data) ? (string) ($data['error']['message'] ?? '') : '';
            return new WP_Error('sgap_youtube_upload', 'YouTube upload fejlede: ' . ($reason !== '' ? $reason : 'HTTP ' . $code), ['status' => $code]);
        }

        return (string) $data['id'];
    }

    public static function update_video(string $video_id, array $snippet, ?array $status = null) {
        $parts = ['snippet'];
        $body = ['id' => $video_id, 'snippet' => $snippet];
        if ($status !== null) {
            $parts[] = 'status';
            $body['status'] = $status;
        }
        return self::request('PUT', '/videos', $body, ['part' => implode(',', $parts)]);
    }

    public static function set_thumbnail(string $video_id, string $image_path) {
        if (!is_readable($image_path)) {
            return new WP_Error('sgap_youtube_thumb', 'Thumbnail-fil ikke fundet.');
        }
        $token = self::access_token();
        if (is_wp_error($token)) {
            return $token;
        }
        $mime = wp_check_filetype($image_path)['type'] ?: 'image/jpeg';
        $url = add_query_arg(['videoId' => $video_id, 'uploadType' => 'media'], self::UPLOAD_BASE . '/thumbnails/set');
        $res = self::http('POST', $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => $mime,
            ],
            'body' => file_get_contents($image_path),
        ]);
        if (is_wp_error($res)) {
            return $res;
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        if ($code < 200 || $code >= 300) {
            return new WP_Error('sgap_youtube_thumb', 'Thumbnail upload fejlede (HTTP ' . $code . ').', ['status' => $code]);
        }
        return true;
    }

    public static function list_playlists(int $limit = 25) {
        $res = self::request('GET', '/playlists', null, [
            'part'       => 'snippet,status,contentDetails',
            'mine'       => 'true',
            'maxResults' => min(50, max(1, $limit)),
        ]);
        if (is_wp_error($res)) {
            return $res;
        }
        $items = [];
        foreach ((array) ($res['items'] ?? []) as $pl) {
            $items[] = [
                'playlist_id' => (string) ($pl['id'] ?? ''),
                'title'       => (string) ($pl['snippet']['title'] ?? ''),
                'privacy'     => (string) ($pl['status']['privacyStatus'] ?? ''),
                'item_count'  => (int) ($pl['contentDetails']['itemCount'] ?? 0),
            ];
        }
        return ['playlists' => $items, 'count' => count($items)];
    }

    public static function create_playlist(string $title, string $description = '', string $privacy = 'public') {
        $privacy = in_array($privacy, ['public', 'unlisted', 'private'], true) ? $privacy : 'public';
        $res = self::request('POST', '/playlists', [
            'snippet' => [
                'title'       => mb_substr($title, 0, 150),
                'description' => mb_substr($description, 0, 5000),
            ],
            'status' => ['privacyStatus' => $privacy],
        ], ['part' => 'snippet,status']);
        if (is_wp_error($res)) {
            return $res;
        }
        $id = (string) ($res['id'] ?? '');
        return [
            'playlist_id' => $id,
            'url'         => 'https://www.youtube.com/playlist?list=' . $id,
            'title'       => (string) ($res['snippet']['title'] ?? $title),
            'privacy'     => $privacy,
        ];
    }

    public static function add_to_playlist(string $playlist_id, string $video_id) {
        return self::request('POST', '/playlistItems', [
            'snippet' => [
                'playlistId' => $playlist_id,
                'resourceId' => [
                    'kind'    => 'youtube#video',
                    'videoId' => $video_id,
                ],
            ],
        ], ['part' => 'snippet']);
    }

    public static function publish(array $row) {
        if (!self::configured()) {
            return new WP_Error('sgap_youtube_setup', 'YouTube er ikke konfigureret.');
        }
        $video_path = trim((string) ($row['video_path'] ?? ''));
        if ($video_path === '' && !empty($row['image_url'])) {
            // Queue posts store their media URL in image_url, including video attachments.
            $attachment = attachment_url_to_postid($row['image_url']);
            if ($attachment) $video_path = (string) get_attached_file($attachment);
        }
        $uploads = wp_upload_dir();
        $base = empty($uploads['basedir']) ? false : realpath($uploads['basedir']);
        $video_path = $video_path !== '' ? realpath($video_path) : false;
        if (!$base || !$video_path || !str_starts_with($video_path, $base . DIRECTORY_SEPARATOR)) {
            return new WP_Error('sgap_youtube_video', 'YouTube kræver en videofil (video_path mangler i kø-rækken).');
        }
        $url = SGAP_Text::link($row);
        $desc = trim((string) ($row['body'] ?? ''));
        if ($url !== '') {
            $desc = ($desc !== '' ? $desc . "\n\n" : '') . $url;
        }
        $id = self::upload_video($video_path, [
            'title'       => (string) ($row['title'] ?? 'Steamgears'),
            'description' => $desc,
            'tags'        => array_filter(array_map('trim', explode(',', (string) ($row['hashtags'] ?? '')))),
        ]);
        if (is_wp_error($id)) {
            return $id;
        }
        return 'youtube:' . $id;
    }
}
