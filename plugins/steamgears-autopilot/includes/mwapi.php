<?php
/**
 * MWAPI (api.mwapi.dev, "MWAPI - AI API Gateway"): one key for text models through an
 * OpenAI-compatible endpoint and for image models. Added in 7.97.0 against the wrong service;
 * 7.98.0 points it at the gateway the owner meant.
 *
 * Endpoints (measured from steamgears.eu 28/11 2026, all answer 401 API_KEY_REQUIRED without a key):
 *   - https://api.mwapi.dev/v1  (Authorization: Bearer <key>; x-api-key and x-goog-api-key also accepted)
 *       GET /models, POST /chat/completions, POST /messages, POST /responses, POST /images/generations
 *   - GET /v1beta/models (Gemini-style) also exists.
 * There is no documented balance endpoint, so the key test lists the models: it costs nothing.
 *
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_MWAPI {
    const OPENAI_URL = 'https://api.mwapi.dev/v1';
    const CATALOG = 'sgap_ai_catalog_mwapi';

    /** The saved key, cleaned the same way as the MWAPI key. */
    public static function api_key(): string {
        return SGAP_AI::bearer((string) SGAP_Settings::get('mwapi_api_key'));
    }

    public static function configured(): bool {
        return self::api_key() !== '';
    }

    /** Text model for MWAPI. Empty = nothing picked yet. */
    public static function model(): string {
        return trim((string) SGAP_Settings::get('mwapi_model', ''));
    }

    /** Image model. Empty = none picked: MWAPI has no documented default. */
    public static function image_model(): string {
        return trim((string) SGAP_Settings::get('mwapi_image_model', ''));
    }

    public static function headers(string $key): array {
        return [
            'Authorization' => 'Bearer ' . SGAP_AI::bearer($key),
            'Content-Type' => 'application/json'
        ];
    }

    /**
     * GET /v1/models for this key. Reads only: costs nothing.
     * @return string[]|WP_Error
     */
    public static function models(?string $key = null) {
        $key = SGAP_AI::bearer($key ?? self::api_key());
        if ($key === '') {
            return new WP_Error('sgap_mwapi_key', 'No MWAPI key saved.');
        }
        $response = wp_remote_get(self::OPENAI_URL . '/models', ['timeout' => 20, 'redirection' => 0, 'headers' => self::headers($key)]);
        if (is_wp_error($response)) {
            return $response;
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code !== 200 || !is_array($body)) {
            $detail = '';
            if (is_array($body)) {
                $raw = $body['message'] ?? $body['error']['message'] ?? $body['error'] ?? $body['code'] ?? '';
                $detail = is_string($raw) ? $raw : '';
            }
            return new WP_Error('sgap_mwapi_http', 'MWAPI answered HTTP ' . $code . ($detail !== '' ? ': ' . $detail : '.'), ['status' => $code]);
        }
        return SGAP_AI::catalog_ids($body);
    }

    /**
     * Model ids MWAPI lists for this key, cached for 12 hours.
     * @return string[]
     */
    public static function catalog(bool $fresh = false): array {
        if (self::api_key() === '') {
            return [];
        }
        $cached = get_site_transient(self::CATALOG);
        if (!$fresh && is_array($cached)) {
            return $cached;
        }
        $ids = self::models();
        $ids = is_wp_error($ids) ? [] : $ids;
        set_site_transient(self::CATALOG, $ids, $ids !== [] ? 12 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS);
        return $ids;
    }

    /**
     * Key test for the dashboard, the notices and the status ability.
     * @return array{ok: ?bool, message: string}
     */
    public static function check(): array {
        $key = self::api_key();
        if ($key === '') {
            return ['ok' => null, 'message' => 'No MWAPI key saved.'];
        }
        $ids = self::models($key);
        if (is_wp_error($ids)) {
            $status = (int) ($ids->get_error_data()['status'] ?? 0);
            if ($status === 401 || $status === 403) {
                return ['ok' => false, 'message' => 'MWAPI refused the key (HTTP ' . $status . '). Create a new key at api.mwapi.dev/keys and paste it alone.'];
            }
            return ['ok' => false, 'message' => 'Could not check the MWAPI key: ' . $ids->get_error_message()];
        }
        set_site_transient(self::CATALOG, $ids, 12 * HOUR_IN_SECONDS);
        $message = 'MWAPI key works, ' . count($ids) . ' models available.';
        if (SGAP_AI::provider() === 'mwapi') {
            $model = self::model();
            if ($model === '') {
                return ['ok' => false, 'message' => $message . ' Pick a MWAPI text model under Settings → AI.'];
            }
            if ($ids !== [] && !in_array($model, $ids, true)) {
                return ['ok' => false, 'message' => $message . ' The text model "' . $model . '" is not in the list for this key.'];
            }
        }
        return ['ok' => true, 'message' => $message];
    }

    /**
     * Generates one image and returns its URL (or a data: URI when MWAPI answers with base64).
     * @return string|WP_Error
     */
    public static function image(string $prompt, string $size = '1024x1024', string $model = '') {
        $key = self::api_key();
        if ($key === '') {
            return new WP_Error('sgap_mwapi_key', 'Add a MWAPI key under Settings → Keys.');
        }
        $model = $model !== '' ? $model : self::image_model();
        if ($model === '') {
            return new WP_Error('sgap_mwapi_image_model', 'Pick a MWAPI image model under Settings → AI.');
        }
        $prompt = trim($prompt);
        if ($prompt === '') {
            return new WP_Error('sgap_mwapi_prompt', 'An image needs a prompt.');
        }
        $response = wp_remote_post(self::OPENAI_URL . '/images/generations', [
            'timeout' => 180,
            'redirection' => 0,
            'headers' => self::headers($key),
            'body' => wp_json_encode([
                'model' => $model,
                'prompt' => $prompt,
                'n' => 1,
                'size' => preg_match('/^\d{2,4}x\d{2,4}$/', $size) ? $size : '1024x1024'
            ])
        ]);
        $decoded = SGAP_AI::decode($response, 'MWAPI');
        if (is_wp_error($decoded)) {
            return $decoded;
        }
        $item = $decoded['data'][0] ?? [];
        if (!empty($item['url'])) {
            return (string) $item['url'];
        }
        if (!empty($item['b64_json'])) {
            return 'data:image/png;base64,' . $item['b64_json'];
        }
        return new WP_Error('sgap_mwapi_empty', 'MWAPI returned no image.');
    }

    /**
     * Generates an image and saves it in the media library. Returns the attachment id.
     * @return int|WP_Error
     */
    public static function image_to_media(string $prompt, string $size = '1024x1024', string $alt = '', int $parent = 0) {
        $url = self::image($prompt, $size);
        if (is_wp_error($url)) {
            return $url;
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        if (str_starts_with($url, 'data:')) {
            $bytes = base64_decode((string) substr($url, strpos($url, ',') + 1), true);
            if ($bytes === false) {
                return new WP_Error('sgap_mwapi_image', 'MWAPI sent an image that could not be decoded.');
            }
            $tmp = wp_tempnam('mwapi');
            file_put_contents($tmp, $bytes);
        } else {
            $tmp = download_url($url, 120);
            if (is_wp_error($tmp)) {
                return $tmp;
            }
        }
        $name = sanitize_title(wp_trim_words($alt !== '' ? $alt : $prompt, 8, '')) ?: 'mwapi-image';
        $id = media_handle_sideload(['name' => $name . '.png', 'tmp_name' => $tmp], $parent);
        if (is_wp_error($id)) {
            @unlink($tmp);
            return $id;
        }
        if ($alt !== '') {
            update_post_meta($id, '_wp_attachment_image_alt', sanitize_text_field($alt));
        }
        return (int) $id;
    }
}
