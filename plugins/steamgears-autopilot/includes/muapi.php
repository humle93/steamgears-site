<?php
/**
 * MuAPI (muapi.ai): one key for text models through an OpenAI-compatible endpoint and for
 * image models (Flux, Midjourney, GPT-4o Image and others). Added in 7.97.0 so the owner can
 * paste a MuAPI key under Settings → Keys and choose MuAPI as the AI provider instead of
 * OpenRouter, and so the site has an image provider at all (OpenRouter-only had none).
 *
 * Endpoints (muapi.ai/docs, read 28/11 2026):
 *   - OpenAI-compatible: https://api.muapi.ai/v1  (Authorization: Bearer <key>)
 *       GET /models?type=text, POST /chat/completions, POST /images/generations
 *   - Account balance:   GET https://api.muapi.ai/api/v1/account/balance (x-api-key: <key>)
 *
 * Loaded from steamgears-autopilot.php. No AI tokens are spent by the key test.
 */

if (!defined('ABSPATH')) exit;

class SGAP_MuAPI {
    const BASE = 'https://api.muapi.ai';
    const OPENAI_URL = 'https://api.muapi.ai/v1';
    const DEFAULT_IMAGE_MODEL = 'flux-schnell';
    const CATALOG = 'sgap_ai_catalog_muapi';

    /** The saved key, cleaned the same way as the OpenRouter key. */
    public static function api_key(): string {
        return SGAP_AI::bearer((string) SGAP_Settings::get('muapi_api_key'));
    }

    public static function configured(): bool {
        return self::api_key() !== '';
    }

    /** Text model for MuAPI. Empty = nothing picked yet. */
    public static function model(): string {
        return trim((string) SGAP_Settings::get('muapi_model', ''));
    }

    public static function image_model(): string {
        $model = trim((string) SGAP_Settings::get('muapi_image_model', ''));
        return $model !== '' ? $model : self::DEFAULT_IMAGE_MODEL;
    }

    public static function headers(string $key): array {
        return [
            'Authorization' => 'Bearer ' . SGAP_AI::bearer($key),
            'x-api-key' => SGAP_AI::bearer($key),
            'Content-Type' => 'application/json'
        ];
    }

    /**
     * Text model ids MuAPI lists for this key, cached for 12 hours.
     * @return string[]
     */
    public static function catalog(bool $fresh = false): array {
        $key = self::api_key();
        if ($key === '') {
            return [];
        }
        $cached = get_site_transient(self::CATALOG);
        if (!$fresh && is_array($cached)) {
            return $cached;
        }
        $response = wp_remote_get(self::OPENAI_URL . '/models?type=text', ['timeout' => 20, 'headers' => self::headers($key)]);
        $ids = [];
        if (!is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200) {
            $body = json_decode((string) wp_remote_retrieve_body($response), true);
            $ids = is_array($body) ? SGAP_AI::catalog_ids($body) : [];
        }
        set_site_transient(self::CATALOG, $ids, $ids !== [] ? 12 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS);
        return $ids;
    }

    /**
     * Account balance, or a WP_Error. Reads only: costs nothing.
     * @return float|WP_Error
     */
    public static function balance(?string $key = null) {
        $key = SGAP_AI::bearer($key ?? self::api_key());
        if ($key === '') {
            return new WP_Error('sgap_muapi_key', 'No MuAPI key saved.');
        }
        $response = wp_remote_get(self::BASE . '/api/v1/account/balance', ['timeout' => 20, 'headers' => self::headers($key)]);
        if (is_wp_error($response)) {
            return $response;
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code !== 200 || !is_array($body)) {
            $detail = '';
            if (is_array($body)) {
                $raw = $body['detail'] ?? $body['error']['message'] ?? $body['message'] ?? $body['error'] ?? '';
                $detail = is_string($raw) ? $raw : '';
            }
            return new WP_Error('sgap_muapi_http', 'MuAPI answered HTTP ' . $code . ($detail !== '' ? ': ' . $detail : '.'), ['status' => $code]);
        }
        return (float) ($body['balance'] ?? 0);
    }

    /**
     * Key test for the dashboard, the notices and the status ability.
     * @return array{ok: ?bool, message: string}
     */
    public static function check(): array {
        $key = self::api_key();
        if ($key === '') {
            return ['ok' => null, 'message' => 'No MuAPI key saved.'];
        }
        $balance = self::balance($key);
        if (is_wp_error($balance)) {
            $status = (int) ($balance->get_error_data()['status'] ?? 0);
            if ($status === 401 || $status === 403) {
                return ['ok' => false, 'message' => 'MuAPI refused the key (HTTP ' . $status . '). Create a new key under muapi.ai → Dashboard → API Keys and paste it alone.'];
            }
            return ['ok' => false, 'message' => 'Could not check the MuAPI key: ' . $balance->get_error_message()];
        }
        if ($balance <= 0) {
            return ['ok' => false, 'message' => 'MuAPI key works, but the balance is 0. Add credits at muapi.ai before it can write or draw.'];
        }
        $message = 'MuAPI key works, balance ' . number_format($balance, 2) . ' credits. Image model: ' . self::image_model() . '.';
        if (SGAP_AI::provider() === 'muapi' && self::model() === '') {
            return ['ok' => false, 'message' => $message . ' Pick a MuAPI text model under Settings → AI.'];
        }
        return ['ok' => true, 'message' => $message];
    }

    /**
     * Generates one image and returns its URL (or a data: URI when MuAPI answers with base64).
     * @return string|WP_Error
     */
    public static function image(string $prompt, string $size = '1024x1024', string $model = '') {
        $key = self::api_key();
        if ($key === '') {
            return new WP_Error('sgap_muapi_key', 'Add a MuAPI key under Settings → Keys.');
        }
        $prompt = trim($prompt);
        if ($prompt === '') {
            return new WP_Error('sgap_muapi_prompt', 'An image needs a prompt.');
        }
        $response = wp_remote_post(self::OPENAI_URL . '/images/generations', [
            'timeout' => 180,
            'headers' => self::headers($key),
            'body' => wp_json_encode([
                'model' => $model !== '' ? $model : self::image_model(),
                'prompt' => $prompt,
                'n' => 1,
                'size' => preg_match('/^\d{2,4}x\d{2,4}$/', $size) ? $size : '1024x1024'
            ])
        ]);
        $decoded = SGAP_AI::decode($response, 'MuAPI');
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
        return new WP_Error('sgap_muapi_empty', 'MuAPI returned no image.');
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
                return new WP_Error('sgap_muapi_image', 'MuAPI sent an image that could not be decoded.');
            }
            $tmp = wp_tempnam('muapi');
            file_put_contents($tmp, $bytes);
        } else {
            $tmp = download_url($url, 120);
            if (is_wp_error($tmp)) {
                return $tmp;
            }
        }
        $name = sanitize_title(wp_trim_words($alt !== '' ? $alt : $prompt, 8, '')) ?: 'muapi-image';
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
