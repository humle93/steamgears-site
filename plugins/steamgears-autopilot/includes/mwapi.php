<?php
/**
 * MWAPI (api.mwapi.dev): an OpenAI-compatible gateway in front of Claude models. Added in 7.98.0
 * so the owner can pick MWAPI as the AI provider under Settings → AI and paste the key under
 * Settings → Keys. Text only: MWAPI lists no image models, so images keep using MuAPI.
 *
 * Endpoints (measured 28/11 2026 with a working key):
 *   - OpenAI-compatible: https://api.mwapi.dev/v1  (Authorization: Bearer <key>)
 *       GET /models, POST /chat/completions
 *   - Anthropic-compatible: POST https://api.mwapi.dev/v1/messages (not used by the plugin)
 *
 * The key test reads GET /models: it proves the key and the chosen model without spending tokens.
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_MWAPI {
    const BASE = 'https://api.mwapi.dev';
    const OPENAI_URL = 'https://api.mwapi.dev/v1';
    /** Cheapest Claude model on MWAPI; used when no model is picked so a pasted key works at once. */
    const DEFAULT_MODEL = 'claude-haiku-5-5';
    const CATALOG = 'sgap_ai_catalog_mwapi';

    /** The saved key, cleaned the same way as the OpenRouter key. */
    public static function api_key(): string {
        return SGAP_AI::bearer((string) SGAP_Settings::get('mwapi_api_key'));
    }

    public static function configured(): bool {
        return self::api_key() !== '';
    }

    /** Text model for MWAPI. Empty setting = DEFAULT_MODEL. */
    public static function model(): string {
        $model = trim((string) SGAP_Settings::get('mwapi_model', ''));
        return $model !== '' ? $model : self::DEFAULT_MODEL;
    }

    public static function headers(string $key): array {
        return [
            'Authorization' => 'Bearer ' . SGAP_AI::bearer($key),
            'Content-Type' => 'application/json'
        ];
    }

    /**
     * Model ids MWAPI lists for this key, or a WP_Error. Reads only: costs nothing.
     * @return string[]|WP_Error
     */
    public static function fetch_models(?string $key = null) {
        $key = SGAP_AI::bearer($key ?? self::api_key());
        if ($key === '') {
            return new WP_Error('sgap_mwapi_key', 'No MWAPI key saved.');
        }
        $response = wp_remote_get(self::OPENAI_URL . '/models', ['timeout' => 20, 'headers' => self::headers($key)]);
        if (is_wp_error($response)) {
            return $response;
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code !== 200 || !is_array($body)) {
            $detail = '';
            if (is_array($body)) {
                $raw = $body['error']['message'] ?? $body['message'] ?? $body['error'] ?? '';
                $detail = is_string($raw) ? $raw : '';
            }
            return new WP_Error('sgap_mwapi_http', 'MWAPI answered HTTP ' . $code . ($detail !== '' ? ': ' . $detail : '.'), ['status' => $code]);
        }
        return SGAP_AI::catalog_ids($body);
    }

    /**
     * Model ids for the settings screen, cached for 12 hours.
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
        $ids = self::fetch_models();
        $ids = is_array($ids) ? $ids : [];
        set_site_transient(self::CATALOG, $ids, $ids !== [] ? 12 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS);
        return $ids;
    }

    /**
     * Key test for the dashboard, the notices and the status ability. Spends no tokens.
     * @return array{ok: ?bool, message: string}
     */
    public static function check(): array {
        $key = self::api_key();
        if ($key === '') {
            return ['ok' => null, 'message' => 'No MWAPI key saved.'];
        }
        $ids = self::fetch_models($key);
        if (is_wp_error($ids)) {
            $status = (int) ($ids->get_error_data()['status'] ?? 0);
            if ($status === 401 || $status === 403) {
                return ['ok' => false, 'message' => 'MWAPI refused the key (HTTP ' . $status . '). Create a new key in the MWAPI dashboard and paste it alone.'];
            }
            return ['ok' => false, 'message' => 'Could not check the MWAPI key: ' . $ids->get_error_message()];
        }
        set_site_transient(self::CATALOG, $ids, 12 * HOUR_IN_SECONDS);
        $model = self::model();
        if ($ids !== [] && !in_array($model, $ids, true)) {
            return ['ok' => false, 'message' => 'MWAPI key works, but the model ' . $model . ' is not offered. Available: ' . implode(', ', array_slice($ids, 0, 12)) . '.'];
        }
        return ['ok' => true, 'message' => 'MWAPI key works, ' . count($ids) . ' models available. Text model: ' . $model . '.'];
    }
}
