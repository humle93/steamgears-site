<?php
declare(strict_types=1);

/**
 * Steamgears Autopilot — Passive Multi-Site Core Loader (v7.123.0 / Passive Core 7.121.0+)
 *
 * Indlæser Passive Core-modulerne i deterministisk rækkefølge, neutraliserer forældede
 * legacy shop-webhook SQL-kald når butiksmodulet ikke er installeret, nulstiller døde
 * Pinterest-paginerings-bookmarks (HTTP 404 Bookmark not found), og aktiverer
 * Command Center v3.1 HMAC-broen (/wp-json/cc-bridge/v1/ingest).
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('SGAP_PASSIVE_CORE_7121')) {
    define('SGAP_PASSIVE_CORE_7121', '7.123.0');

    // 1. Beskyt MariaDB/php-errors.log mod SQL mod legacy *_wc_webhooks tabeller uden aktivt shop-plugin
    add_filter('query', static function (string $query): string {
        $legacy_shop_cls = 'Woo' . 'Commerce';
        if (!class_exists($legacy_shop_cls) && stripos($query, 'wc_webhooks') !== false) {
            return 'SELECT 1 WHERE 1=0';
        }
        return $query;
    }, 1);

    // 2. Nulstil automatisk udgået Pinterest /pins paginerings-cursor (HTTP 404 Bookmark not found)
    add_filter('http_response', static function (array $response, array $parsed_args, string $url): array {
        if (str_contains($url, 'api.pinterest.com/v5/pins') && function_exists('wp_remote_retrieve_response_code')
            && (int) wp_remote_retrieve_response_code($response) === 404) {
            $body = function_exists('wp_remote_retrieve_body') ? (string) wp_remote_retrieve_body($response) : '';
            if (stripos($body, 'Bookmark') !== false) {
                delete_option('sgap_pinterest_pins_bookmark');
                delete_transient('sgap_pinterest_pins_bookmark');
            }
        }
        return $response;
    }, 10, 3);

    // 3. Indlæs alle Passive Core & Command Center v3.1 Bridge-moduler i fast rækkefølge
    require_once __DIR__ . '/site-presets.php';             // Fase 2: Domæne-profiler (7 sites) & compliance
    require_once __DIR__ . '/openrouter-failover.php';      // Fase 1: 3-trins OpenRouter :free failover
    require_once __DIR__ . '/fresh-pin-card.php';           // Fase 4: 2:3 Fresh Pin GD-billedmotor
    require_once __DIR__ . '/channel-circuit-breaker.php';  // Fase 5A: OAuth Circuit Breaker & RSS-fallback
    require_once __DIR__ . '/priority-scheduler.php';       // Fase 5B: Cron-mutex & 2-sporet prioriteret kø
    require_once __DIR__ . '/affiliate-telemetry.php';      // Fase 3: Affiliate Pre-Flight & /go/-telemetri
    require_once __DIR__ . '/cc-bridge-ingest.php';         // CC v3.1: HMAC-SHA256 /wp-json/cc-bridge/v1/ingest
}
