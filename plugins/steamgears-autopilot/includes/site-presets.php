<?php
declare(strict_types=1);

/**
 * Steamgears Autopilot — Fase 2: Multi-Site Domain Presets & Compliance Guard
 * Kompatibilitet: PHP 8.5+ & WordPress 7.2+.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SGAP_Site_Presets')) {

    final class SGAP_Site_Presets
    {
        public const OPT_ACTIVE_PRESET = 'sgap_active_site_preset';

        public static function init(): void
        {
            add_filter('the_author', [self::class, 'filter_author_display_name'], 20);
            add_filter('get_the_author_display_name', [self::class, 'filter_author_display_name'], 20);
            add_filter('sgap_format_social_caption', [self::class, 'enforce_caption_compliance'], 20, 2);
            add_action('rest_api_init', [self::class, 'register_rest_routes']);
            // 7.123.3: abilities may only be registered on this action (WP 7.1 logged a notice on every request).
            add_action('wp_abilities_api_init', [self::class, 'register_wp_ability']);
        }

        /**
         * @return array<string, array<string, mixed>>
         */
        public static function get_all_presets(): array
        {
            return [
                'brygguiden_dk' => [
                    'key'                  => 'brygguiden_dk',
                    'label'                => 'Brygguiden.dk (Kaffeguiden — DK)',
                    'domains'              => ['brygguiden.dk'],
                    'language'             => 'da_DK',
                    'lang_short'           => 'da',
                    'currency'             => 'DKK',
                    'author_display_name'  => 'Kaffeguiden Redaktionen',
                    'banned_words'         => [
                        'humle91',
                        'bedst i test',
                        'testvinder',
                        'vi har testet i laboratoriet',
                        'vores laboratorietest',
                    ],
                    'forbidden_currencies' => ['USD', '$'],
                    'affiliate_disclosure' => 'Siden indeholder affiliate-links. Køber du via dem, får vi en lille provision. Det koster ikke dig noget ekstra.',
                    'social_disclaimer'    => '',
                    'tone_instruction'     => 'Skriv på naturligt, præcist dansk. Fokusér på bryggeforhold, kværnegrad, temperatur og verificerbare specifikationer. Kald udstyrsartikler for købsguides — påstå ikke egne fysiske tests.',
                    'allow_info_only'      => 'no',
                ],
                'photonsleep_com' => [
                    'key'                  => 'photonsleep_com',
                    'label'                => 'PhotonSleep.com (EN Tier-1)',
                    'domains'              => ['photonsleep.com'],
                    'language'             => 'en_US',
                    'lang_short'           => 'en',
                    'currency'             => 'USD',
                    'author_display_name'  => 'PhotonSleep Editorial Team',
                    'banned_words'         => [
                        'humle91',
                        'our lab test',
                        'tested in our lab',
                        'cures insomnia',
                        'guaranteed cure',
                        'medical treatment',
                    ],
                    'forbidden_currencies' => ['DKK', 'kr.'],
                    'affiliate_disclosure' => 'This guide contains affiliate links. We may earn a commission at no extra cost to you. Educational content only — not medical advice.',
                    'social_disclaimer'    => 'Educational spec guide (not medical advice).',
                    'tone_instruction'     => 'Write in clear US English focused on measurable photobiology and sleep tech specs (660nm/850nm wavelengths, irradiance mW/cm2, flicker, thermal control). Label comparisons as Spec Buying Guides without claiming hands-on lab testing or medical cures.',
                    'allow_info_only'      => 'no',
                ],
                'warpstorm_online' => [
                    'key'                  => 'warpstorm_online',
                    'label'                => 'Warpstorm.online (EN 40K Hobby Fan)',
                    'domains'              => ['warpstorm.online'],
                    'language'             => 'en_US',
                    'lang_short'           => 'en',
                    'currency'             => 'EUR',
                    'author_display_name'  => 'Warpstorm Hobby Desk',
                    'banned_words'         => [
                        'humle91',
                        'official games workshop',
                        'endorsed by games workshop',
                        'our lab test',
                    ],
                    'forbidden_currencies' => ['DKK', 'kr.'],
                    'affiliate_disclosure' => 'Free, unofficial fan site. NOT affiliated with or endorsed by Games Workshop. Warhammer 40,000 is a trademark of Games Workshop.',
                    'social_disclaimer'    => 'Unofficial fan site. Not affiliated with Games Workshop.',
                    'tone_instruction'     => 'Write in practical, beginner-friendly English for miniature painters and tabletop hobbyists. Label kit and tool comparisons as Buying Guides and include the unofficial fan disclaimer.',
                    'allow_info_only'      => 'no',
                ],
                'steamgears_eu' => [
                    'key'                  => 'steamgears_eu',
                    'label'                => 'Steamgears.eu (EN / EU Maker & DIY)',
                    'domains'              => ['steamgears.eu'],
                    'language'             => 'en_EU',
                    'lang_short'           => 'en',
                    'currency'             => 'EUR',
                    'author_display_name'  => 'Steamgears Editorial',
                    'banned_words'         => [
                        'humle91',
                        '$',
                        'usd',
                        'kr.',
                        'dkk',
                        'pirat piger',
                        'thrin-store',
                        'in stock',
                        'add to cart',
                        'our webshop',
                    ],
                    'forbidden_currencies' => ['USD', '$', 'DKK', 'kr.'],
                    'affiliate_disclosure' => 'Steamgears.eu is funded through display ads and EU affiliate links at no extra cost to you.',
                    'social_disclaimer'    => '',
                    'tone_instruction'     => 'Write in crisp English for European steampunk makers, leatherworkers, and brass builders. Use EUR only when referencing budgets — no USD ($), no Danish words, and no webshop or poster sales CTAs.',
                    'allow_info_only'      => 'no',
                ],
                'dk_niche_passive' => [
                    'key'                  => 'dk_niche_passive',
                    'label'                => 'Dansk Passiv Niche-Profil (Walking Pads / Drivhuse / Affugtere)',
                    'domains'              => [],
                    'language'             => 'da_DK',
                    'lang_short'           => 'da',
                    'currency'             => 'DKK',
                    'author_display_name'  => 'Redaktionen',
                    'banned_words'         => [
                        'humle91',
                        'bedst i test',
                        'testvinder',
                        'vores eget testlaboratorium',
                    ],
                    'forbidden_currencies' => ['USD', '$'],
                    'affiliate_disclosure' => 'Siden indeholder reklamelinks til danske forhandlere. Køber du via vores links, modtager vi en mindre provision uden merpris for dig.',
                    'social_disclaimer'    => '',
                    'tone_instruction'     => 'Skriv på sagligt, hjælpsomt dansk med fokus på fysiske mål, støjniveau (dB), wattforbrug og totaløkonomi. Undgå opdigtede tests og kald oversigter for købsguides.',
                    'allow_info_only'      => 'no',
                ],
            ];
        }

        /**
         * @return array<string, mixed>
         */
        public static function get_active_preset(): array
        {
            $presets = self::get_all_presets();
            $saved   = sanitize_key((string) get_option(self::OPT_ACTIVE_PRESET, ''));

            if ($saved !== '' && isset($presets[$saved])) {
                return $presets[$saved];
            }

            $detected = self::detect_preset_key_from_host();
            return $presets[$detected] ?? $presets['steamgears_eu'];
        }

        public static function detect_preset_key_from_host(?string $url = null): string
        {
            $target = $url !== null && $url !== '' ? $url : home_url('/');
            $host   = strtolower((string) wp_parse_url($target, PHP_URL_HOST));
            $host   = preg_replace('/^www\./', '', $host) ?? $host;

            foreach (self::get_all_presets() as $key => $preset) {
                $domains = isset($preset['domains']) && is_array($preset['domains']) ? $preset['domains'] : [];
                foreach ($domains as $domain) {
                    if ($host === strtolower((string) $domain) || str_contains($host, explode('.', (string) $domain)[0])) {
                        return $key;
                    }
                }
            }

            if (str_ends_with($host, '.dk')) {
                return 'dk_niche_passive';
            }

            return 'steamgears_eu';
        }

        /**
         * @return array{ok: bool, preset_key: string, applied_settings: array<string, mixed>, error?: string}
         */
        public static function apply_preset(string $preset_key = ''): array
        {
            $presets = self::get_all_presets();
            $key     = sanitize_key($preset_key);

            if ($key === '' || $key === 'auto') {
                $key = self::detect_preset_key_from_host();
            }

            if (!isset($presets[$key])) {
                return [
                    'ok'               => false,
                    'preset_key'       => $key,
                    'applied_settings' => [],
                    'error'            => 'Ukendt preset_key. Gyldige nøgler: ' . implode(', ', array_keys($presets)),
                ];
            }

            $preset   = $presets[$key];
            $settings = get_option('sgap_settings', []);
            if (!is_array($settings)) {
                $settings = [];
            }

            $existing_banned = [];
            if (!empty($settings['banned_words'])) {
                $raw_bw = is_array($settings['banned_words'])
                    ? $settings['banned_words']
                    : preg_split('/[\r\n,]+/', (string) $settings['banned_words'], -1, PREG_SPLIT_NO_EMPTY);
                if (is_array($raw_bw)) {
                    $existing_banned = array_map('trim', array_map('strval', $raw_bw));
                }
            }

            $merged_banned = array_values(array_unique(array_filter(array_merge(
                $existing_banned,
                $preset['banned_words']
            ), static fn(string $w): bool => $w !== '')));

            if (($preset['currency'] ?? '') === 'USD') {
                $merged_banned = array_values(array_filter(
                    $merged_banned,
                    static fn(string $w): bool => !in_array(strtolower($w), ['$', 'usd', 'from $'], true)
                ));
            }
            if (($preset['currency'] ?? '') === 'DKK') {
                $merged_banned = array_values(array_filter(
                    $merged_banned,
                    static fn(string $w): bool => !in_array(strtolower($w), ['kr.', 'dkk'], true)
                ));
            }

            $updates = [
                'site_preset'          => $key,
                'content_language'     => (string) $preset['language'],
                'currency'             => (string) $preset['currency'],
                'author_display_name'  => (string) $preset['author_display_name'],
                'banned_words'         => implode("\n", $merged_banned),
                'mandatory_disclaimer' => (string) $preset['social_disclaimer'],
                'affiliate_disclosure' => (string) $preset['affiliate_disclosure'],
                'ai_text_provider'     => 'openrouter_free',
                'social_card_fallback' => 'yes',
                'full_auto_enabled'    => (string) ($settings['full_auto_enabled'] ?? 'no'),
                'allow_info_only'      => (string) ($settings['allow_info_only'] ?? $preset['allow_info_only']),
            ];

            $new_settings = array_merge($settings, $updates);
            update_option('sgap_settings', $new_settings, false);
            update_option(self::OPT_ACTIVE_PRESET, $key, true);
            delete_transient('sgap_cached_snapshot_v1');

            return [
                'ok'               => true,
                'preset_key'       => $key,
                'applied_settings' => $updates,
            ];
        }

        /**
         * @return array<int, string>
         */
        public static function get_effective_banned_words(): array
        {
            $preset   = self::get_active_preset();
            $settings = get_option('sgap_settings', []);
            $words    = is_array($preset['banned_words'] ?? null) ? $preset['banned_words'] : [];

            if (is_array($settings) && !empty($settings['banned_words'])) {
                $extra = is_array($settings['banned_words'])
                    ? $settings['banned_words']
                    : (preg_split('/[\r\n,]+/', (string) $settings['banned_words'], -1, PREG_SPLIT_NO_EMPTY) ?: []);
                foreach ($extra as $item) {
                    $clean = trim((string) $item);
                    if ($clean !== '') {
                        $words[] = $clean;
                    }
                }
            }

            $currency = strtoupper((string) ($preset['currency'] ?? 'EUR'));
            $filtered = [];
            foreach ($words as $w) {
                $lw = mb_strtolower(trim((string) $w), 'UTF-8');
                if ($lw === '') {
                    continue;
                }
                if ($currency === 'USD' && in_array($lw, ['$', 'usd', 'from $'], true)) {
                    continue;
                }
                if ($currency === 'DKK' && in_array($lw, ['kr.', 'dkk'], true)) {
                    continue;
                }
                $filtered[$lw] = $lw;
            }

            $filtered['humle91'] = 'humle91';
            return array_values($filtered);
        }

        public static function filter_author_display_name(string $display_name): string
        {
            if ($display_name === '' || stripos($display_name, 'humle91') !== false) {
                $preset = self::get_active_preset();
                return (string) ($preset['author_display_name'] ?? 'Editorial Desk');
            }
            return $display_name;
        }

        public static function enforce_caption_compliance(string $caption, string $channel = ''): string
        {
            $preset = self::get_active_preset();
            $desk   = (string) ($preset['author_display_name'] ?? 'Editorial');
            $clean  = preg_replace('/\bhumle91\b/iu', $desk, trim($caption)) ?? trim($caption);

            $disclaimer = trim((string) ($preset['social_disclaimer'] ?? ''));
            if ($disclaimer === '') {
                return $clean;
            }

            $needle = strtolower(substr($disclaimer, 0, min(22, strlen($disclaimer))));
            if ($needle !== '' && str_contains(strtolower($clean), $needle)) {
                return $clean;
            }

            $short_limit = match (strtolower($channel)) {
                'twitter', 'x' => 260,
                'bluesky'      => 285,
                default        => 2000,
            };

            $combined = $clean . "\n\n" . $disclaimer;
            if (mb_strlen($combined, 'UTF-8') > $short_limit) {
                $avail = max(40, $short_limit - mb_strlen($disclaimer, 'UTF-8') - 5);
                $clean = rtrim(mb_substr($clean, 0, $avail, 'UTF-8')) . '…';
                return $clean . "\n" . $disclaimer;
            }

            return $combined;
        }

        public static function register_wp_ability(): void
        {
            if (!function_exists('wp_register_ability')) {
                return;
            }

            wp_register_ability('steamgears-autopilot/apply-preset', [
                'label'               => 'Apply Site Preset',
                'category'            => class_exists('SGAP_Abilities') ? SGAP_Abilities::CATEGORY : 'steamgears-autopilot',
                'output_schema'       => ['type' => 'object'],
                'meta'                => class_exists('SGAP_Abilities') ? SGAP_Abilities::meta(false, true) : [],
                'description'         => 'Applies a domain preset (brygguiden_dk, photonsleep_com, warpstorm_online, steamgears_eu, dk_niche_passive, or auto) locking language, currency, editorial author, banned words, and disclaimers.',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'input_schema'        => [
                    'type'       => 'object',
                    'properties' => [
                        'preset_key' => [
                            'type'        => 'string',
                            'description' => 'Preset key or "auto" to detect from site domain.',
                        ],
                    ],
                ],
                'execute_callback'    => static function (array $input = []): array {
                    $key = isset($input['preset_key']) ? (string) $input['preset_key'] : 'auto';
                    return self::apply_preset($key);
                },
            ]);
        }

        public static function register_rest_routes(): void
        {
            register_rest_route('sgap/v1', '/presets', [
                'methods'             => 'GET',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'callback'            => static fn(): \WP_REST_Response => new \WP_REST_Response([
                    'active'  => self::get_active_preset(),
                    'catalog' => self::get_all_presets(),
                ], 200),
            ]);

            register_rest_route('sgap/v1', '/presets/apply', [
                'methods'             => 'POST',
                'permission_callback' => static fn(): bool => current_user_can('manage_options'),
                'args'                => [
                    'preset_key' => [
                        'required'          => false,
                        'type'              => 'string',
                        'default'           => 'auto',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                ],
                'callback' => static function (\WP_REST_Request $req): \WP_REST_Response {
                    $res  = self::apply_preset((string) $req->get_param('preset_key'));
                    $code = !empty($res['ok']) ? 200 : 400;
                    return new \WP_REST_Response($res, $code);
                },
            ]);
        }
    }

    SGAP_Site_Presets::init();
}
