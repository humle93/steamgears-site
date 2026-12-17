<?php
declare(strict_types=1);

/**
 * Steamgears Autopilot — Fase 1: OpenRouter :free 3-Tier Failover & Auto-Rewrite
 * Kompatibilitet: PHP 8.5+ & WordPress 7.2+.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SGAP_OpenRouter_Failover')) {

    final class SGAP_OpenRouter_Failover
    {
        public const ENDPOINT_URL     = 'https://openrouter.ai/api/v1/chat/completions';
        public const OPT_MODEL_HEALTH = 'sgap_openrouter_model_health_v1';

        /** @var array<int, string> */
        public const DEFAULT_FREE_MODELS = [
            'deepseek/deepseek-chat-v3-0324:free',
            'meta-llama/llama-3.3-70b-instruct:free',
            'qwen/qwen-2.5-72b-instruct:free',
        ];

        /** @var array<string, array{max_chars: int, max_hashtags: int}> */
        public const CHANNEL_LIMITS = [
            'pinterest' => ['max_chars' => 480,  'max_hashtags' => 0],
            'instagram' => ['max_chars' => 1800, 'max_hashtags' => 8],
            'facebook'  => ['max_chars' => 1400, 'max_hashtags' => 4],
            'threads'   => ['max_chars' => 480,  'max_hashtags' => 2],
            'bluesky'   => ['max_chars' => 285,  'max_hashtags' => 2],
            'mastodon'  => ['max_chars' => 480,  'max_hashtags' => 4],
            'twitter'   => ['max_chars' => 260,  'max_hashtags' => 2],
            'linkedin'  => ['max_chars' => 1600, 'max_hashtags' => 4],
            'telegram'  => ['max_chars' => 950,  'max_hashtags' => 3],
        ];

        public static function init(): void
        {
            add_filter('sgap_ai_generate_social', [self::class, 'filter_generate_social'], 10, 4);
            add_action('rest_api_init', [self::class, 'register_rest_routes']);
        }

        /**
         * @param array<string, mixed> $opts
         * @return array<string, mixed>
         */
        public static function filter_generate_social(
            mixed $current,
            int $post_id,
            string $channel = 'pinterest',
            array $opts = []
        ): array {
            if (is_array($current) && !empty($current['ok'])) {
                return $current;
            }
            return self::generate_social_draft($post_id, $channel, $opts);
        }

        /**
         * @param array<string, mixed> $opts
         * @return array<string, mixed>
         */
        public static function generate_social_draft(int $post_id, string $channel = 'pinterest', array $opts = []): array
        {
            if (!self::has_api_key()) {
                return self::empty_response(
                    'missing_api_key',
                    'OpenRouter API-nøgle er endnu ikke sat ind (afventer konfiguration).'
                );
            }

            $post = get_post($post_id);
            if (!($post instanceof \WP_Post)) {
                return self::empty_response('post_not_found', 'Post ID ikke fundet: ' . $post_id);
            }

            $channel = sanitize_key(strtolower($channel));
            $angle   = sanitize_key((string) ($opts['angle'] ?? 'guide'));
            $preset  = class_exists('SGAP_Site_Presets')
                ? SGAP_Site_Presets::get_active_preset()
                : self::fallback_preset();

            $banned = class_exists('SGAP_Site_Presets')
                ? SGAP_Site_Presets::get_effective_banned_words()
                : ['humle91'];

            $limits        = self::CHANNEL_LIMITS[$channel] ?? ['max_chars' => 900, 'max_hashtags' => 4];
            $system_prompt = self::build_system_prompt($channel, $angle, $preset, $banned, $limits);
            $user_prompt   = self::build_post_prompt($post, $channel, $angle);

            $first = self::chat_completion_json($system_prompt, $user_prompt);
            if (!$first['ok']) {
                return self::empty_response(
                    $first['status'],
                    (string) ($first['error'] ?? 'OpenRouter :free modelkæde leverede intet svar.'),
                    $first['attempts']
                );
            }

            $parsed     = self::normalize_ai_payload($first['data'], $limits);
            $violations = self::validate_draft_payload($parsed, $channel, $preset, $banned, $limits);
            $rewritten  = false;
            $model_used = $first['model'];
            $attempts   = $first['attempts'];

            if ($violations !== []) {
                $rewrite_user_prompt = sprintf(
                    "Your previous JSON draft violated these strict rules:\n- %s\n\nPrevious draft JSON:\n%s\n\nRewrite the JSON now so every violation is fixed while promoting the article accurately. Return ONLY valid JSON with keys \"title\", \"caption\", \"hashtags\".",
                    implode("\n- ", $violations),
                    (string) wp_json_encode($parsed, JSON_UNESCAPED_UNICODE)
                );

                $second   = self::chat_completion_json($system_prompt, $rewrite_user_prompt);
                $attempts = array_merge($attempts, $second['attempts']);

                if ($second['ok']) {
                    $rewritten  = true;
                    $model_used = $second['model'];
                    $parsed     = self::normalize_ai_payload($second['data'], $limits);
                }
            }

            $parsed['caption'] = self::mechanical_sanitize_caption($parsed['caption'], $channel, $preset, $limits);
            $parsed['title']   = self::mechanical_sanitize_title($parsed['title'], $post, $preset);
            $final_violations  = self::validate_draft_payload($parsed, $channel, $preset, $banned, $limits);

            if ($final_violations !== []) {
                return [
                    'ok'         => false,
                    'status'     => 'rejected_quality_gate',
                    'model'      => $model_used,
                    'title'      => $parsed['title'],
                    'caption'    => $parsed['caption'],
                    'hashtags'   => $parsed['hashtags'],
                    'rewritten'  => $rewritten,
                    'violations' => $final_violations,
                    'attempts'   => $attempts,
                    'error'      => 'Kladden overholdt ikke kvalitetsgaten efter auto-rewrite: ' . implode('; ', $final_violations),
                ];
            }

            return [
                'ok'         => true,
                'status'     => 'ready',
                'model'      => $model_used,
                'title'      => $parsed['title'],
                'caption'    => $parsed['caption'],
                'hashtags'   => $parsed['hashtags'],
                'rewritten'  => $rewritten,
                'violations' => [],
                'attempts'   => $attempts,
            ];
        }

        /**
         * @return array{ok: bool, status: string, model: string, data: array<string, mixed>, attempts: array<int, array<string, mixed>>, error?: string}
         */
        public static function chat_completion_json(string $system_prompt, string $user_prompt, float $temperature = 0.35): array
        {
            $api_key = self::resolve_api_key();
            if ($api_key === '') {
                return [
                    'ok'       => false,
                    'status'   => 'missing_api_key',
                    'model'    => '',
                    'data'     => [],
                    'attempts' => [],
                    'error'    => 'OpenRouter API-nøgle mangler.',
                ];
            }

            $models   = self::get_free_model_chain();
            $attempts = [];

            foreach ($models as $idx => $model) {
                $t0 = microtime(true);

                $payload = [
                    'model'       => $model,
                    'messages'    => [
                        ['role' => 'system', 'content' => $system_prompt],
                        ['role' => 'user',   'content' => $user_prompt],
                    ],
                    'temperature' => $temperature,
                    'max_tokens'  => 700,
                ];

                $response = wp_safe_remote_post(self::ENDPOINT_URL, [
                    'timeout'            => 25,
                    'redirection'        => 0,
                    'reject_unsafe_urls' => true,
                    'sslverify'          => true,
                    'headers'            => [
                        'Authorization' => 'Bearer ' . $api_key,
                        'Content-Type'  => 'application/json; charset=utf-8',
                        'HTTP-Referer'  => home_url('/'),
                        'X-Title'       => 'Steamgears Autopilot Passive Core',
                    ],
                    'body' => (string) wp_json_encode($payload, JSON_UNESCAPED_UNICODE),
                ]);

                $elapsed_ms = (int) round((microtime(true) - $t0) * 1000);

                if (is_wp_error($response)) {
                    $err = $response->get_error_message();
                    $attempts[] = [
                        'model'      => $model,
                        'http_code'  => 0,
                        'latency_ms' => $elapsed_ms,
                        'outcome'    => 'network_error',
                        'note'       => mb_substr($err, 0, 140, 'UTF-8'),
                    ];
                    self::record_model_outcome($model, false, 0);
                    self::jitter_pause($idx);
                    continue;
                }

                $http_code = (int) wp_remote_retrieve_response_code($response);
                $raw_body  = (string) wp_remote_retrieve_body($response);

                if ($http_code === 401) {
                    $attempts[] = [
                        'model'      => $model,
                        'http_code'  => 401,
                        'latency_ms' => $elapsed_ms,
                        'outcome'    => 'invalid_api_key',
                    ];
                    return [
                        'ok'       => false,
                        'status'   => 'invalid_api_key',
                        'model'    => $model,
                        'data'     => [],
                        'attempts' => $attempts,
                        'error'    => 'OpenRouter returnerede HTTP 401 (ugyldig API-nøgle).',
                    ];
                }

                if ($http_code !== 200) {
                    $attempts[] = [
                        'model'      => $model,
                        'http_code'  => $http_code,
                        'latency_ms' => $elapsed_ms,
                        'outcome'    => 'failover_http_' . $http_code,
                    ];
                    self::record_model_outcome($model, false, $http_code);
                    self::jitter_pause($idx);
                    continue;
                }

                $decoded = json_decode($raw_body, true);
                $content = is_array($decoded)
                    ? (string) ($decoded['choices'][0]['message']['content'] ?? '')
                    : '';

                $extracted = self::extract_json_object($content);
                if ($extracted === null) {
                    $attempts[] = [
                        'model'      => $model,
                        'http_code'  => 200,
                        'latency_ms' => $elapsed_ms,
                        'outcome'    => 'failover_invalid_json',
                    ];
                    self::record_model_outcome($model, false, 200);
                    self::jitter_pause($idx);
                    continue;
                }

                $attempts[] = [
                    'model'      => $model,
                    'http_code'  => 200,
                    'latency_ms' => $elapsed_ms,
                    'outcome'    => 'success',
                ];
                self::record_model_outcome($model, true, 200);

                return [
                    'ok'       => true,
                    'status'   => 'ok',
                    'model'    => $model,
                    'data'     => $extracted,
                    'attempts' => $attempts,
                ];
            }

            return [
                'ok'       => false,
                'status'   => 'all_models_exhausted',
                'model'    => '',
                'data'     => [],
                'attempts' => $attempts,
                'error'    => 'Ingen af de 3 OpenRouter :free modeller leverede gyldigt svar.',
            ];
        }

        /**
         * @return array<int, string>
         */
        public static function get_free_model_chain(): array
        {
            $settings = get_option('sgap_settings', []);
            $raw      = is_array($settings) ? ($settings['openrouter_free_models'] ?? '') : '';

            $candidates = [];
            if (is_array($raw)) {
                $candidates = array_map('trim', array_map('strval', $raw));
            } elseif (is_string($raw) && trim($raw) !== '') {
                $candidates = array_map('trim', explode(',', $raw));
            }

            $free_only = [];
            foreach ($candidates as $m) {
                if ($m !== '' && str_ends_with(strtolower($m), ':free')) {
                    $free_only[] = $m;
                }
            }

            foreach (self::DEFAULT_FREE_MODELS as $default_model) {
                if (count($free_only) >= 3) {
                    break;
                }
                if (!in_array($default_model, $free_only, true)) {
                    $free_only[] = $default_model;
                }
            }

            return array_slice($free_only, 0, 3);
        }

        public static function has_api_key(): bool
        {
            return self::resolve_api_key() !== '';
        }

        private static function resolve_api_key(): string
        {
            if (defined('SGAP_OPENROUTER_API_KEY') && is_string(constant('SGAP_OPENROUTER_API_KEY'))) {
                $const_key = trim((string) constant('SGAP_OPENROUTER_API_KEY'));
                if ($const_key !== '') {
                    return $const_key;
                }
            }

            $env_key = getenv('OPENROUTER_API_KEY');
            if (is_string($env_key) && trim($env_key) !== '') {
                return trim($env_key);
            }

            $settings = get_option('sgap_settings', []);
            if (is_array($settings)) {
                foreach (['openrouter_api_key', 'ai_api_key'] as $k) {
                    if (!empty($settings[$k]) && is_string($settings[$k])) {
                        return trim($settings[$k]);
                    }
                }
            }

            $opt = get_option('sgap_openrouter_api_key', '');
            return is_string($opt) ? trim($opt) : '';
        }

        /**
         * @param array<string, mixed>                     $preset
         * @param array<int, string>                       $banned
         * @param array{max_chars: int, max_hashtags: int} $limits
         */
        private static function build_system_prompt(
            string $channel,
            string $angle,
            array $preset,
            array $banned,
            array $limits
        ): string {
            $lang       = (string) ($preset['language'] ?? 'en_EU');
            $currency   = (string) ($preset['currency'] ?? 'EUR');
            $desk       = (string) ($preset['author_display_name'] ?? 'Editorial Desk');
            $tone       = (string) ($preset['tone_instruction'] ?? '');
            $disclaimer = trim((string) ($preset['social_disclaimer'] ?? ''));
            $banned_str = implode(', ', $banned);

            $disclaimer_rule = $disclaimer !== ''
                ? "MANDATORY DISCLAIMER: End the caption with this exact sentence: \"{$disclaimer}\""
                : 'Do not add fake disclaimers or boilerplate signatures.';

            $hashtag_rule = $limits['max_hashtags'] === 0
                ? 'Return an empty array [] for "hashtags" (Pinterest uses natural SEO keywords, zero hashtags).'
                : sprintf('Include at most %d relevant hashtags in "hashtags" (without # prefix).', $limits['max_hashtags']);

            return <<<PROMPT
You are the senior social media editor for {$desk} (locale: {$lang}, allowed currency: {$currency}).
Target platform: {$channel} | Editorial angle: {$angle}.

{$tone}

STRICT COMPLIANCE & QUALITY RULES:
1. Create an information gap that earns clicks to the full guide without clickbait or fabricated lab claims.
2. FORBIDDEN WORDS / SYMBOLS (do NOT include any of these anywhere): {$banned_str}
3. Do NOT mention exact prices unless strictly in {$currency}; avoid raw currency symbols from other regions.
4. Keep "caption" under {$limits['max_chars']} characters and "title" under 95 characters.
5. {$hashtag_rule}
6. {$disclaimer_rule}

OUTPUT FORMAT:
Return ONLY a single valid JSON object (no markdown fences, no commentary) matching:
{"title": "Short keyword-focused headline", "caption": "Main post copy", "hashtags": ["tag1", "tag2"]}
PROMPT;
        }

        private static function build_post_prompt(\WP_Post $post, string $channel, string $angle): string
        {
            $title   = wp_strip_all_tags((string) $post->post_title);
            $excerpt = wp_strip_all_tags((string) $post->post_excerpt);
            $body    = wp_trim_words(wp_strip_all_tags((string) $post->post_content), 160, '…');
            $kw      = (string) get_post_meta($post->ID, 'rank_math_focus_keyword', true);

            return sprintf(
                "Write one %s social post using the '%s' angle for this article:\nTitle: %s\nFocus keyword: %s\nExcerpt: %s\nContent summary: %s",
                strtoupper($channel),
                $angle,
                $title,
                $kw !== '' ? $kw : 'n/a',
                $excerpt !== '' ? $excerpt : 'n/a',
                $body
            );
        }

        /**
         * @param array<string, mixed>                     $draft
         * @param array<string, mixed>                     $preset
         * @param array<int, string>                       $banned
         * @param array{max_chars: int, max_hashtags: int} $limits
         * @return array<int, string>
         */
        public static function validate_draft_payload(
            array $draft,
            string $channel,
            array $preset,
            array $banned,
            array $limits
        ): array {
            $violations = [];
            $title      = trim((string) ($draft['title'] ?? ''));
            $caption    = trim((string) ($draft['caption'] ?? ''));
            $hashtags   = is_array($draft['hashtags'] ?? null) ? $draft['hashtags'] : [];
            $combined   = $title . "\n" . $caption . "\n" . implode(' ', $hashtags);

            if (mb_strlen($caption, 'UTF-8') < 25) {
                $violations[] = 'Caption is too short (minimum 25 characters).';
            }

            if (mb_strlen($caption, 'UTF-8') > ($limits['max_chars'] + 20)) {
                $violations[] = sprintf('Caption exceeds channel limit of %d characters.', $limits['max_chars']);
            }

            if (count($hashtags) > $limits['max_hashtags']) {
                $violations[] = sprintf('Too many hashtags (%d > %d allowed for %s).', count($hashtags), $limits['max_hashtags'], $channel);
            }

            foreach ($banned as $term) {
                $term = trim((string) $term);
                if ($term === '') {
                    continue;
                }
                if ($term === '$') {
                    if (preg_match('/\$\s*\d/u', $combined)) {
                        $violations[] = 'Contains forbidden USD dollar price ($).';
                    }
                    continue;
                }
                if ($term === 'kr.') {
                    if (preg_match('/\b\d+\s*kr\.|\bkr\.\s*\d+/iu', $combined)) {
                        $violations[] = 'Contains forbidden DKK currency string (kr.).';
                    }
                    continue;
                }
                if (preg_match('/\b' . preg_quote($term, '/') . '\b/iu', $combined)) {
                    $violations[] = sprintf('Contains forbidden word/phrase: "%s".', $term);
                }
            }

            $disclaimer = trim((string) ($preset['social_disclaimer'] ?? ''));
            if ($disclaimer !== '') {
                $needle = strtolower(substr($disclaimer, 0, min(20, strlen($disclaimer))));
                if ($needle !== '' && !str_contains(strtolower($caption), $needle)) {
                    $violations[] = 'Missing mandatory disclaimer: ' . $disclaimer;
                }
            }

            return $violations;
        }

        /**
         * @return array<string, mixed>|null
         */
        private static function extract_json_object(string $raw): ?array
        {
            $clean = trim($raw);
            if ($clean === '') {
                return null;
            }
            $clean = preg_replace('/<think>.*?<\/think>/is', '', $clean) ?? $clean;
            $clean = trim($clean);

            $direct = json_decode($clean, true);
            if (is_array($direct) && isset($direct['caption'])) {
                return $direct;
            }

            if (preg_match('/\{(?:[^{}]|(?R))*\}/s', $clean, $m)) {
                $parsed = json_decode($m[0], true);
                if (is_array($parsed) && isset($parsed['caption'])) {
                    return $parsed;
                }
            }

            return null;
        }

        /**
         * @param array<string, mixed>                     $data
         * @param array{max_chars: int, max_hashtags: int} $limits
         * @return array{title: string, caption: string, hashtags: array<int, string>}
         */
        private static function normalize_ai_payload(array $data, array $limits): array
        {
            $title   = trim(wp_strip_all_tags((string) ($data['title'] ?? '')));
            $caption = trim(wp_strip_all_tags((string) ($data['caption'] ?? '')));

            $raw_tags = $data['hashtags'] ?? [];
            if (is_string($raw_tags)) {
                $raw_tags = preg_split('/[\s,]+/', $raw_tags, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }

            $hashtags = [];
            if (is_array($raw_tags) && $limits['max_hashtags'] > 0) {
                foreach ($raw_tags as $tag) {
                    $clean_tag = ltrim(trim((string) $tag), '#');
                    $clean_tag = preg_replace('/[^\p{L}\p{N}_]/u', '', $clean_tag) ?? '';
                    if ($clean_tag !== '' && !in_array($clean_tag, $hashtags, true)) {
                        $hashtags[] = $clean_tag;
                    }
                    if (count($hashtags) >= $limits['max_hashtags']) {
                        break;
                    }
                }
            }

            return [
                'title'    => $title,
                'caption'  => $caption,
                'hashtags' => $hashtags,
            ];
        }

        /**
         * @param array<string, mixed>                     $preset
         * @param array{max_chars: int, max_hashtags: int} $limits
         */
        private static function mechanical_sanitize_caption(
            string $caption,
            string $channel,
            array $preset,
            array $limits
        ): string {
            if (class_exists('SGAP_Site_Presets')) {
                $caption = SGAP_Site_Presets::enforce_caption_compliance($caption, $channel);
            }

            if (mb_strlen($caption, 'UTF-8') > $limits['max_chars']) {
                $disclaimer = trim((string) ($preset['social_disclaimer'] ?? ''));
                if ($disclaimer !== '') {
                    $body_without_disc = trim(str_ireplace($disclaimer, '', $caption));
                    $avail             = max(40, $limits['max_chars'] - mb_strlen($disclaimer, 'UTF-8') - 4);
                    $caption           = rtrim(mb_substr($body_without_disc, 0, $avail, 'UTF-8')) . "…\n" . $disclaimer;
                } else {
                    $caption = rtrim(mb_substr($caption, 0, $limits['max_chars'] - 1, 'UTF-8')) . '…';
                }
            }

            return trim($caption);
        }

        /**
         * @param array<string, mixed> $preset
         */
        private static function mechanical_sanitize_title(string $title, \WP_Post $post, array $preset): string
        {
            if ($title === '') {
                $title = wp_strip_all_tags((string) $post->post_title);
            }
            $desk  = (string) ($preset['author_display_name'] ?? 'Editorial');
            $title = preg_replace('/\bhumle91\b/iu', $desk, $title) ?? $title;

            if (mb_strlen($title, 'UTF-8') > 98) {
                $title = rtrim(mb_substr($title, 0, 97, 'UTF-8')) . '…';
            }
            return trim($title);
        }

        private static function record_model_outcome(string $model, bool $ok, int $http_code): void
        {
            $stats = get_option(self::OPT_MODEL_HEALTH, []);
            if (!is_array($stats)) {
                $stats = [];
            }

            $entry = isset($stats[$model]) && is_array($stats[$model]) ? $stats[$model] : [
                'success' => 0,
                'fail'    => 0,
            ];

            if ($ok) {
                $entry['success']    = ((int) $entry['success']) + 1;
                $entry['last_ok_at'] = gmdate('c');
            } else {
                $entry['fail']         = ((int) $entry['fail']) + 1;
                $entry['last_fail_at'] = gmdate('c');
            }
            $entry['last_http_code'] = $http_code;

            $stats[$model] = $entry;
            update_option(self::OPT_MODEL_HEALTH, $stats, false);
        }

        private static function jitter_pause(int $attempt_index): void
        {
            if ($attempt_index >= 2) {
                return;
            }
            usleep(random_int(200_000, 550_000));
        }

        /**
         * @return array<string, mixed>
         */
        private static function fallback_preset(): array
        {
            return [
                'language'            => 'en_EU',
                'currency'            => 'EUR',
                'author_display_name' => 'Steamgears Editorial',
                'social_disclaimer'   => '',
                'tone_instruction'    => 'Write practical, honest buying and workshop guides.',
            ];
        }

        /**
         * @param array<int, array<string, mixed>> $attempts
         * @return array<string, mixed>
         */
        private static function empty_response(string $status, string $error, array $attempts = []): array
        {
            return [
                'ok'         => false,
                'status'     => $status,
                'model'      => '',
                'title'      => '',
                'caption'    => '',
                'hashtags'   => [],
                'rewritten'  => false,
                'violations' => [],
                'attempts'   => $attempts,
                'error'      => $error,
            ];
        }

        public static function register_rest_routes(): void
        {
            register_rest_route('sgap/v1', '/ai/failover-status', [
                'methods'             => 'GET',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'callback'            => static fn(): \WP_REST_Response => new \WP_REST_Response([
                    'api_key_configured' => self::has_api_key(),
                    'model_chain'        => self::get_free_model_chain(),
                    'model_health'       => get_option(self::OPT_MODEL_HEALTH, []),
                ], 200),
            ]);
        }
    }

    SGAP_OpenRouter_Failover::init();
}
