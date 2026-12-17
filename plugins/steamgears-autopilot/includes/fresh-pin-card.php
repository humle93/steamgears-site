<?php
declare(strict_types=1);

/**
 * Steamgears Autopilot — Fase 4: 2:3 Fresh Pin & Social Card GD Engine
 * Kompatibilitet: PHP 8.5+ & WordPress 7.2+.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SGAP_Fresh_Pin_Card')) {

    final class SGAP_Fresh_Pin_Card
    {
        public const PIN_WIDTH    = 1000;
        public const PIN_HEIGHT   = 1500;
        public const SQ_WIDTH     = 1080;
        public const SQ_HEIGHT    = 1080;
        public const JPEG_QUALITY = 90;

        public const META_HISTORY   = '_sgap_fresh_pin_history';
        public const META_LAST_CARD = '_sgap_last_social_card';

        /** @var array<int, string> */
        public const LAYOUTS = [
            'layout_a',
            'layout_b',
            'layout_c',
            'layout_d',
        ];

        /** @var array<int, string> */
        public const ANGLES = [
            'guide',
            'problem_solution',
            'spec_check',
            'curiosity',
            'comparison',
        ];

        public static function init(): void
        {
            add_filter('sgap_resolve_social_image', [self::class, 'filter_resolve_social_image'], 10, 4);
        }

        /**
         * @param array<string, mixed> $opts
         */
        public static function filter_resolve_social_image(
            string $current_url,
            int $post_id,
            string $channel = 'pinterest',
            array $opts = []
        ): string {
            $force_fresh = !empty($opts['force_fresh']);
            $is_pin      = (strtolower($channel) === 'pinterest');

            if ($current_url !== '' && !$force_fresh && !$is_pin) {
                return $current_url;
            }

            $format = $is_pin ? 'pin' : 'square';
            $result = self::generate_for_post($post_id, [
                'format' => $format,
                'angle'  => isset($opts['angle']) ? (string) $opts['angle'] : '',
                'layout' => isset($opts['layout']) ? (string) $opts['layout'] : '',
                'rotate' => $is_pin || $force_fresh,
            ]);

            if (!empty($result['url']) && is_string($result['url'])) {
                return $result['url'];
            }

            return $current_url;
        }

        public static function ensure_for_post(int $post_id, string $channel = 'pinterest', bool $rotate = true): string
        {
            $format = (strtolower($channel) === 'pinterest') ? 'pin' : 'square';
            $res    = self::generate_for_post($post_id, [
                'format' => $format,
                'rotate' => $rotate,
            ]);

            return isset($res['url']) ? (string) $res['url'] : '';
        }

        /**
         * @param array<string, mixed> $args
         * @return array<string, mixed>
         */
        public static function generate_for_post(int $post_id, array $args = []): array
        {
            if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
                return self::fail_result('PHP GD extension is not loaded.');
            }

            $post = get_post($post_id);
            if (!($post instanceof \WP_Post)) {
                return self::fail_result('Post not found: ' . $post_id);
            }

            $format = (($args['format'] ?? 'pin') === 'square') ? 'square' : 'pin';
            $width  = ($format === 'square') ? self::SQ_WIDTH : self::PIN_WIDTH;
            $height = ($format === 'square') ? self::SQ_HEIGHT : self::PIN_HEIGHT;
            $rotate = array_key_exists('rotate', $args) ? (bool) $args['rotate'] : true;

            $req_layout = isset($args['layout']) ? sanitize_key((string) $args['layout']) : '';
            $req_angle  = isset($args['angle']) ? sanitize_key((string) $args['angle']) : '';

            [$layout, $angle] = self::pick_next_variation($post_id, $req_layout, $req_angle, $rotate);

            $palette  = self::resolve_site_palette();
            $geo_data = self::extract_geo_payload($post, $palette);
            $dir_info = self::prepare_output_dir();

            if ($dir_info === null) {
                return self::fail_result('Unable to create uploads/sgap-cards directory.');
            }

            $hash_seed = implode('|', [
                (string) $post_id,
                $format,
                $layout,
                $angle,
                $geo_data['hook'],
                (string) $post->post_modified_gmt,
            ]);
            $short_hash = substr(hash('sha256', $hash_seed), 0, 10);
            $filename   = sprintf(
                'sgap-%d-%s-%s-%s-%s.jpg',
                $post_id,
                $format,
                $layout,
                $angle,
                $short_hash
            );

            $target_path = trailingslashit($dir_info['path']) . $filename;
            $target_url  = trailingslashit($dir_info['url']) . $filename;

            if (!$rotate && is_file($target_path) && (int) filesize($target_path) > 2048) {
                return [
                    'ok'     => true,
                    'url'    => $target_url,
                    'path'   => $target_path,
                    'layout' => $layout,
                    'angle'  => $angle,
                    'hook'   => $geo_data['hook'],
                    'width'  => $width,
                    'height' => $height,
                ];
            }

            $canvas = imagecreatetruecolor($width, $height);
            if (!($canvas instanceof \GdImage)) {
                return self::fail_result('Failed to allocate GdImage canvas.');
            }

            imagealphablending($canvas, true);
            imagesavealpha($canvas, false);
            if (function_exists('imageantialias')) {
                imageantialias($canvas, true);
            }

            $source_img = self::load_featured_gd_image($post_id);
            $font_bold  = self::resolve_ttf_font(true);
            $font_reg   = self::resolve_ttf_font(false) ?? $font_bold;

            $ctx = [
                'width'      => $width,
                'height'     => $height,
                'format'     => $format,
                'angle'      => $angle,
                'palette'    => $palette,
                'geo'        => $geo_data,
                'font_bold'  => $font_bold,
                'font_reg'   => $font_reg,
                'source_img' => $source_img,
            ];

            match ($layout) {
                'layout_b' => self::render_layout_b($canvas, $ctx),
                'layout_c' => self::render_layout_c($canvas, $ctx),
                'layout_d' => self::render_layout_d($canvas, $ctx),
                default    => self::render_layout_a($canvas, $ctx),
            };

            self::render_footer_strip($canvas, $ctx);

            $saved = imagejpeg($canvas, $target_path, self::JPEG_QUALITY);
            unset($source_img, $canvas);

            if (!$saved || !is_file($target_path) || (int) filesize($target_path) < 1024) {
                return self::fail_result('Failed writing valid JPEG to disk.');
            }

            if ($rotate) {
                self::record_variation($post_id, $layout, $angle, $target_url);
            }

            update_post_meta($post_id, self::META_LAST_CARD, [
                'url'        => $target_url,
                'path'       => $target_path,
                'layout'     => $layout,
                'angle'      => $angle,
                'hook'       => $geo_data['hook'],
                'updated_at' => gmdate('c'),
            ]);

            return [
                'ok'     => true,
                'url'    => $target_url,
                'path'   => $target_path,
                'layout' => $layout,
                'angle'  => $angle,
                'hook'   => $geo_data['hook'],
                'width'  => $width,
                'height' => $height,
            ];
        }

        /**
         * @param array<string, mixed> $palette
         * @return array<string, mixed>
         */
        public static function extract_geo_payload(\WP_Post $post, array $palette): array
        {
            $html    = (string) $post->post_content;
            $geo_raw = self::extract_geo_box_inner_html($html);

            $clean_title = self::scrub_forbidden_strings(wp_strip_all_tags((string) $post->post_title), $palette);
            $focus_kw    = self::scrub_forbidden_strings((string) get_post_meta($post->ID, 'rank_math_focus_keyword', true), $palette);
            if (str_contains($focus_kw, ',')) {
                $focus_kw = trim((string) explode(',', $focus_kw)[0]);
            }

            $hook_source = '';
            if ($geo_raw !== '') {
                $hook_source = self::strip_geo_lead_labels(wp_strip_all_tags($geo_raw));
            }
            if ($hook_source === '' && $clean_title !== '') {
                $hook_source = $clean_title;
            }
            if ($hook_source === '' && $focus_kw !== '') {
                $hook_source = $focus_kw;
            }

            $hook_6w = self::make_six_word_hook($hook_source, $clean_title, $palette);

            $sub_source = '';
            if ($geo_raw !== '') {
                $sub_source = self::strip_geo_lead_labels(wp_strip_all_tags($geo_raw));
            }
            if ($sub_source === '') {
                $rm_desc    = (string) get_post_meta($post->ID, 'rank_math_description', true);
                $sub_source = $rm_desc !== '' ? $rm_desc : (string) $post->post_excerpt;
            }
            if ($sub_source === '') {
                $sub_source = wp_trim_words(wp_strip_all_tags($html), 22, '');
            }
            $subline = self::truncate_clean(self::scrub_forbidden_strings($sub_source, $palette), 110);

            $bullets = self::extract_spec_bullets($geo_raw !== '' ? $geo_raw : $html, $palette);
            if (count($bullets) < 3) {
                foreach (self::build_fallback_bullets($clean_title, $focus_kw, $palette) as $fb) {
                    if (count($bullets) >= 3) {
                        break;
                    }
                    if (!in_array($fb, $bullets, true)) {
                        $bullets[] = $fb;
                    }
                }
            }

            $category = (string) ($palette['default_category'] ?? 'BUYING GUIDE');
            $cats     = get_the_category($post->ID);
            if (is_array($cats) && !empty($cats[0]) && $cats[0] instanceof \WP_Term) {
                $cat_name = trim(wp_strip_all_tags($cats[0]->name));
                if ($cat_name !== '' && !in_array(strtolower($cat_name), ['uncategorized', 'ikke-kategoriseret'], true)) {
                    $category = mb_strtoupper(self::truncate_clean($cat_name, 24), 'UTF-8');
                }
            }

            return [
                'hook'        => $hook_6w,
                'subline'     => $subline,
                'bullets'     => array_slice($bullets, 0, 3),
                'category'    => $category,
                'angle_badge' => (string) ($palette['badge_prefix'] ?? 'SPEC GUIDE'),
            ];
        }

        private static function extract_geo_box_inner_html(string $html): string
        {
            if (trim($html) === '') {
                return '';
            }

            $target_classes = [
                'bg-brew-box',
                'geo-answer-box',
                'sg-answer-box',
                'quick-verdict',
                'verdict-box',
                'sgap-geo-box',
            ];

            if (class_exists('\DOMDocument')) {
                $prev    = libxml_use_internal_errors(true);
                $dom     = new \DOMDocument('1.0', 'UTF-8');
                $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';

                if ($dom->loadHTML($wrapped, LIBXML_NOWARNING | LIBXML_NOERROR)) {
                    $xpath = new \DOMXPath($dom);
                    foreach ($target_classes as $cls) {
                        $query = sprintf('//*[contains(concat(" ", normalize-space(@class), " "), " %s ")]', $cls);
                        $nodes = $xpath->query($query);
                        if ($nodes instanceof \DOMNodeList && $nodes->length > 0) {
                            $node = $nodes->item(0);
                            if ($node !== null) {
                                $inner = '';
                                foreach ($node->childNodes as $child) {
                                    $inner .= (string) $dom->saveHTML($child);
                                }
                                libxml_clear_errors();
                                libxml_use_internal_errors($prev);
                                return trim($inner);
                            }
                        }
                    }
                }
                libxml_clear_errors();
                libxml_use_internal_errors($prev);
            }

            $pattern = '/<(?:div|section|aside)\b[^>]*class=["\'][^"\']*(?:bg-brew-box|geo-answer-box|sg-answer-box|quick-verdict|verdict-box)[^"\']*["\'][^>]*>(.*?)<\/(?:div|section|aside)>/is';
            if (preg_match($pattern, $html, $m)) {
                return trim($m[1]);
            }

            return '';
        }

        private static function strip_geo_lead_labels(string $text): string
        {
            $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';

            $prefixes = [
                'quick verdict',
                'quick answer',
                'short answer',
                'key takeaway',
                'the short verdict',
                'kort svar',
                'hurtigt svar',
                'hurtig konklusion',
                'kort fortalt',
                'overblik',
            ];

            foreach ($prefixes as $prefix) {
                $regex = '/^' . preg_quote($prefix, '/') . '\s*[:\-–—]\s*/iu';
                $text  = preg_replace($regex, '', $text) ?? $text;
            }

            return trim($text);
        }

        /**
         * @param array<string, mixed> $palette
         */
        private static function make_six_word_hook(string $candidate, string $fallback_title, array $palette): string
        {
            $source  = trim($candidate) !== '' ? $candidate : $fallback_title;
            $source  = self::scrub_forbidden_strings($source, $palette);
            $clauses = preg_split('/[.;!?]|(?:\s+[–—-]\s+)/u', $source) ?: [$source];
            $first   = trim((string) ($clauses[0] ?? $source));

            if (str_contains($first, ':')) {
                $parts      = explode(':', $first, 2);
                $left_words = preg_split('/\s+/u', trim($parts[0])) ?: [];
                $first      = (count($left_words) >= 3) ? trim($parts[0]) : trim($parts[1]);
            }

            $words = preg_split('/\s+/u', $first, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if (count($words) < 3 && $fallback_title !== '') {
                $words = preg_split('/\s+/u', $fallback_title, -1, PREG_SPLIT_NO_EMPTY) ?: $words;
            }

            $sliced    = array_slice($words, 0, 6);
            $weak_tail = [
                'og', 'i', 'på', 'til', 'for', 'med', 'uden', 'eller', 'som', 'en', 'et', 'den', 'det',
                'and', 'or', 'to', 'in', 'on', 'with', 'without', 'the', 'a', 'an', 'of', 'by',
            ];

            while (count($sliced) > 3) {
                $last = mb_strtolower(rtrim((string) end($sliced), ',:;-–—'), 'UTF-8');
                if (in_array($last, $weak_tail, true)) {
                    array_pop($sliced);
                } else {
                    break;
                }
            }

            $hook = trim(implode(' ', $sliced), " \t\n\r\0\x0B,:;-–—");
            return $hook !== '' ? $hook : 'Practical Spec Buying Guide';
        }

        /**
         * @param array<string, mixed> $palette
         * @return array<int, string>
         */
        private static function extract_spec_bullets(string $html_fragment, array $palette): array
        {
            $items = [];

            if (preg_match_all('/<li\b[^>]*>(.*?)<\/li>/is', $html_fragment, $li_matches)) {
                foreach ($li_matches[1] as $raw_li) {
                    $clean = self::strip_geo_lead_labels(wp_strip_all_tags($raw_li));
                    $clean = self::truncate_clean(self::scrub_forbidden_strings($clean, $palette), 48);
                    if (mb_strlen($clean, 'UTF-8') >= 8 && !in_array($clean, $items, true)) {
                        $items[] = $clean;
                    }
                    if (count($items) >= 3) {
                        return $items;
                    }
                }
            }

            if (preg_match_all('/<h2\b[^>]*>(.*?)<\/h2>/is', $html_fragment, $h2_matches)) {
                foreach ($h2_matches[1] as $raw_h2) {
                    $clean = self::scrub_forbidden_strings(wp_strip_all_tags($raw_h2), $palette);
                    $clean = preg_replace('/^\d+[\.\)]\s*/u', '', $clean) ?? $clean;
                    $clean = self::truncate_clean($clean, 46);
                    if (mb_strlen($clean, 'UTF-8') >= 6 && !stripos($clean, 'faq') && !in_array($clean, $items, true)) {
                        $items[] = $clean;
                    }
                    if (count($items) >= 3) {
                        return $items;
                    }
                }
            }

            $plain     = self::strip_geo_lead_labels(wp_strip_all_tags($html_fragment));
            $sentences = preg_split('/(?<=[.!?])\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach (array_slice($sentences, 0, 4) as $sentence) {
                $clean = self::truncate_clean(self::scrub_forbidden_strings($sentence, $palette), 48);
                if (mb_strlen($clean, 'UTF-8') >= 10 && !in_array($clean, $items, true)) {
                    $items[] = $clean;
                }
                if (count($items) >= 3) {
                    break;
                }
            }

            return $items;
        }

        /**
         * @param array<string, mixed> $palette
         * @return array<int, string>
         */
        private static function build_fallback_bullets(string $title, string $focus_kw, array $palette): array
        {
            $is_da = (($palette['lang'] ?? 'en') === 'da');
            $topic = $focus_kw !== '' ? $focus_kw : self::truncate_clean($title, 28);

            if ($is_da) {
                return [
                    self::truncate_clean('Specifikationer: ' . $topic, 46),
                    'Sammenligning af pris, mål og holdbarhed',
                    'Konkrete råd før du vælger udstyr',
                ];
            }

            return [
                self::truncate_clean('Key specs: ' . $topic, 46),
                'Verified dimensions, build & materials',
                'Step-by-step selection checklist',
            ];
        }

        /**
         * @return array{0: string, 1: string}
         */
        public static function pick_next_variation(
            int $post_id,
            string $preferred_layout = '',
            string $preferred_angle = '',
            bool $rotate = true
        ): array {
            $valid_layout = in_array($preferred_layout, self::LAYOUTS, true) ? $preferred_layout : '';
            $valid_angle  = in_array($preferred_angle, self::ANGLES, true) ? $preferred_angle : '';

            if ($valid_layout !== '' && $valid_angle !== '') {
                return [$valid_layout, $valid_angle];
            }

            if (!$rotate) {
                $idx = abs($post_id) % count(self::LAYOUTS);
                return [
                    $valid_layout !== '' ? $valid_layout : self::LAYOUTS[$idx],
                    $valid_angle !== '' ? $valid_angle : self::ANGLES[0],
                ];
            }

            $raw_history = get_post_meta($post_id, self::META_HISTORY, true);
            $history     = is_array($raw_history) ? $raw_history : [];

            $used_pairs  = [];
            $last_layout = '';
            foreach ($history as $entry) {
                if (is_array($entry) && isset($entry['layout'], $entry['angle'])) {
                    $used_pairs[$entry['layout'] . ':' . $entry['angle']] = true;
                    $last_layout = (string) $entry['layout'];
                }
            }

            $ordered_layouts = self::LAYOUTS;
            if ($valid_layout !== '') {
                $ordered_layouts = [$valid_layout];
            } elseif ($last_layout !== '') {
                $pos = array_search($last_layout, $ordered_layouts, true);
                if ($pos !== false) {
                    $ordered_layouts = array_merge(
                        array_slice(self::LAYOUTS, $pos + 1),
                        array_slice(self::LAYOUTS, 0, $pos + 1)
                    );
                }
            }

            $ordered_angles = ($valid_angle !== '') ? [$valid_angle] : self::ANGLES;

            foreach ($ordered_layouts as $candidate_layout) {
                foreach ($ordered_angles as $candidate_angle) {
                    if (!isset($used_pairs[$candidate_layout . ':' . $candidate_angle])) {
                        return [$candidate_layout, $candidate_angle];
                    }
                }
            }

            delete_post_meta($post_id, self::META_HISTORY);
            return [$ordered_layouts[0], $ordered_angles[0]];
        }

        private static function record_variation(int $post_id, string $layout, string $angle, string $url): void
        {
            $raw_history = get_post_meta($post_id, self::META_HISTORY, true);
            $history     = is_array($raw_history) ? $raw_history : [];

            $history[] = [
                'layout'     => $layout,
                'angle'      => $angle,
                'url'        => $url,
                'created_at' => gmdate('c'),
            ];

            if (count($history) > 24) {
                $history = array_slice($history, -24);
            }

            update_post_meta($post_id, self::META_HISTORY, $history);
        }

        /**
         * @param array<string, mixed> $ctx
         */
        private static function render_layout_a(\GdImage $canvas, array $ctx): void
        {
            $w       = (int) $ctx['width'];
            $h       = (int) $ctx['height'];
            $palette = $ctx['palette'];
            $geo     = $ctx['geo'];
            $src     = $ctx['source_img'];

            if ($src instanceof \GdImage) {
                self::draw_cover_image($canvas, $src, 0, 0, $w, $h);
            } else {
                self::draw_procedural_backdrop($canvas, 0, 0, $w, $h, $palette, 'grid');
            }

            self::draw_vertical_gradient($canvas, 0, 0, $w, (int) round($h * 0.22), $palette['bg_dark'], 55, 127);
            $grad_top = (int) round($h * 0.36);
            self::draw_vertical_gradient($canvas, 0, $grad_top, $w, $h - $grad_top, $palette['bg_dark'], 118, 4);

            $pad = (int) round($w * 0.048);
            self::draw_rect_border($canvas, $pad, $pad, $w - ($pad * 2), $h - ($pad * 2) - 68, $palette['accent'], 2);

            $badge_text = self::angle_label((string) $ctx['angle'], (string) $palette['lang']) . '  •  ' . $geo['category'];
            self::draw_pill_badge($canvas, $pad + 26, $pad + 28, $badge_text, $palette['accent'], $palette['badge_text'], $ctx['font_bold'], 20.0);

            $hook_zone_y = (int) round($h * 0.62);
            $accent_col  = self::alloc($canvas, $palette['accent']);
            imagefilledrectangle($canvas, $pad + 30, $hook_zone_y - 26, $pad + 170, $hook_zone_y - 20, $accent_col);

            $font_size = ($ctx['format'] === 'square') ? 54.0 : 64.0;
            $next_y    = self::draw_wrapped_text(
                $canvas,
                (string) $geo['hook'],
                $pad + 30,
                $hook_zone_y,
                $w - (($pad + 30) * 2),
                $font_size,
                1.22,
                $palette['text_light'],
                $ctx['font_bold'],
                4
            );

            if ($geo['subline'] !== '' && $next_y < ($h - 190)) {
                self::draw_wrapped_text(
                    $canvas,
                    (string) $geo['subline'],
                    $pad + 30,
                    $next_y + 18,
                    $w - (($pad + 30) * 2),
                    24.0,
                    1.35,
                    $palette['text_muted'],
                    $ctx['font_reg'],
                    2
                );
            }
        }

        /**
         * @param array<string, mixed> $ctx
         */
        private static function render_layout_b(\GdImage $canvas, array $ctx): void
        {
            $w       = (int) $ctx['width'];
            $h       = (int) $ctx['height'];
            $palette = $ctx['palette'];
            $geo     = $ctx['geo'];
            $src     = $ctx['source_img'];
            $split_y = (int) round($h * 0.46);

            if ($src instanceof \GdImage) {
                self::draw_cover_image($canvas, $src, 0, 0, $w, $split_y + 40);
            } else {
                self::draw_procedural_backdrop($canvas, 0, 0, $w, $split_y + 40, $palette, 'radial');
            }

            self::draw_vertical_gradient($canvas, 0, $split_y - 90, $w, 130, $palette['bg_dark'], 120, 0);
            $bg_col = self::alloc($canvas, $palette['bg_dark']);
            imagefilledrectangle($canvas, 0, $split_y, $w, $h, $bg_col);

            $card_margin = (int) round($w * 0.055);
            $card_top    = $split_y - 36;
            $card_bottom = $h - 108;
            $surface_col = self::alloc($canvas, $palette['bg_surface']);

            imagefilledrectangle($canvas, $card_margin, $card_top, $w - $card_margin, $card_bottom, $surface_col);
            self::draw_rect_border($canvas, $card_margin, $card_top, $w - ($card_margin * 2), $card_bottom - $card_top, $palette['accent'], 3);

            $verdict_tag = (($palette['lang'] ?? 'en') === 'da') ? 'HURTIGT OVERBLIK' : 'QUICK VERDICT';
            self::draw_pill_badge(
                $canvas,
                $card_margin + 34,
                $card_top + 30,
                $verdict_tag . '  •  ' . $geo['category'],
                $palette['accent'],
                $palette['badge_text'],
                $ctx['font_bold'],
                19.0
            );

            $hook_size    = ($ctx['format'] === 'square') ? 44.0 : 54.0;
            $after_hook_y = self::draw_wrapped_text(
                $canvas,
                (string) $geo['hook'],
                $card_margin + 34,
                $card_top + 106,
                $w - (($card_margin + 34) * 2),
                $hook_size,
                1.20,
                $palette['text_light'],
                $ctx['font_bold'],
                3
            );

            $spec_y = max($after_hook_y + 22, $card_top + 305);
            $spec_h = ($ctx['format'] === 'square') ? 120 : 175;
            if (($spec_y + $spec_h) < ($card_bottom - 30)) {
                $box_bg = self::alloc($canvas, $palette['bg_dark']);
                imagefilledrectangle($canvas, $card_margin + 34, $spec_y, $w - $card_margin - 34, $spec_y + $spec_h, $box_bg);

                $accent_col = self::alloc($canvas, $palette['accent']);
                imagefilledrectangle($canvas, $card_margin + 34, $spec_y, $card_margin + 44, $spec_y + $spec_h, $accent_col);

                $primary_spec = (string) ($geo['bullets'][0] ?? $geo['subline']);
                $second_spec  = (string) ($geo['bullets'][1] ?? '');

                $line_y = self::draw_wrapped_text(
                    $canvas,
                    '✓ ' . $primary_spec,
                    $card_margin + 66,
                    $spec_y + 26,
                    $w - (($card_margin + 66) * 2),
                    24.0,
                    1.3,
                    $palette['text_light'],
                    $ctx['font_bold'],
                    2
                );

                if ($second_spec !== '' && ($line_y + 34) < ($spec_y + $spec_h)) {
                    self::draw_wrapped_text(
                        $canvas,
                        '✓ ' . $second_spec,
                        $card_margin + 66,
                        $line_y + 10,
                        $w - (($card_margin + 66) * 2),
                        22.0,
                        1.3,
                        $palette['text_muted'],
                        $ctx['font_reg'],
                        1
                    );
                }
            }
        }

        /**
         * @param array<string, mixed> $ctx
         */
        private static function render_layout_c(\GdImage $canvas, array $ctx): void
        {
            $w       = (int) $ctx['width'];
            $h       = (int) $ctx['height'];
            $palette = $ctx['palette'];
            $geo     = $ctx['geo'];

            self::draw_procedural_backdrop($canvas, 0, 0, $w, $h, $palette, 'blueprint');

            $pad = (int) round($w * 0.055);
            self::draw_rect_border($canvas, $pad, $pad, $w - ($pad * 2), $h - ($pad * 2) - 68, $palette['accent'], 3);
            self::draw_corner_rivets($canvas, $pad, $pad, $w - ($pad * 2), $h - ($pad * 2) - 68, $palette['accent']);

            $top_label = self::angle_label((string) $ctx['angle'], (string) $palette['lang']) . '  //  ' . $geo['category'];
            self::draw_pill_badge($canvas, $pad + 34, $pad + 36, $top_label, $palette['accent'], $palette['badge_text'], $ctx['font_bold'], 20.0);

            $hook_size  = ($ctx['format'] === 'square') ? 48.0 : 58.0;
            $after_hook = self::draw_wrapped_text(
                $canvas,
                (string) $geo['hook'],
                $pad + 34,
                $pad + 125,
                $w - (($pad + 34) * 2),
                $hook_size,
                1.20,
                $palette['text_light'],
                $ctx['font_bold'],
                3
            );

            $list_start_y = max($after_hook + 36, (int) round($h * 0.42));
            $avail_h      = ($h - 140) - $list_start_y;
            $row_gap      = 22;
            $row_h        = max(96, min(175, (int) floor(($avail_h - ($row_gap * 2)) / 3)));

            $surface_col = self::alloc($canvas, $palette['bg_surface']);
            $accent_col  = self::alloc($canvas, $palette['accent']);
            $badge_txt   = self::alloc($canvas, $palette['badge_text']);

            foreach (array_values($geo['bullets']) as $i => $bullet_text) {
                $ry = $list_start_y + ($i * ($row_h + $row_gap));
                if (($ry + $row_h) > ($h - 105)) {
                    break;
                }

                $rx1 = $pad + 34;
                $rx2 = $w - $pad - 34;
                imagefilledrectangle($canvas, $rx1, $ry, $rx2, $ry + $row_h, $surface_col);
                self::draw_rect_border($canvas, $rx1, $ry, $rx2 - $rx1, $row_h, $palette['muted_border'], 1);

                $num_w = 88;
                imagefilledrectangle($canvas, $rx1, $ry, $rx1 + $num_w, $ry + $row_h, $accent_col);
                self::draw_centered_short_text(
                    $canvas,
                    sprintf('0%d', $i + 1),
                    $rx1 + (int) round($num_w / 2),
                    $ry + (int) round($row_h / 2),
                    30.0,
                    $badge_txt,
                    $ctx['font_bold']
                );

                self::draw_wrapped_text(
                    $canvas,
                    (string) $bullet_text,
                    $rx1 + $num_w + 26,
                    $ry + (int) round($row_h * 0.28),
                    ($rx2 - $rx1) - $num_w - 48,
                    25.0,
                    1.28,
                    $palette['text_light'],
                    $ctx['font_bold'],
                    2
                );
            }
        }

        /**
         * @param array<string, mixed> $ctx
         */
        private static function render_layout_d(\GdImage $canvas, array $ctx): void
        {
            $w       = (int) $ctx['width'];
            $h       = (int) $ctx['height'];
            $palette = $ctx['palette'];
            $geo     = $ctx['geo'];
            $src     = $ctx['source_img'];

            self::draw_procedural_backdrop($canvas, 0, 0, $w, $h, $palette, 'diagonal');

            $banner_h   = (int) round($h * 0.14);
            $accent_col = self::alloc($canvas, $palette['accent']);
            $badge_txt  = self::alloc($canvas, $palette['badge_text']);
            imagefilledrectangle($canvas, 0, 0, $w, $banner_h, $accent_col);

            $header_title = mb_strtoupper(self::angle_label((string) $ctx['angle'], (string) $palette['lang']) . '  •  ' . $geo['category'], 'UTF-8');
            self::draw_centered_short_text(
                $canvas,
                $header_title,
                (int) round($w / 2),
                (int) round($banner_h / 2),
                26.0,
                $badge_txt,
                $ctx['font_bold']
            );

            $margin = (int) round($w * 0.065);
            $cur_y  = $banner_h + 52;

            if ($src instanceof \GdImage) {
                $thumb_h = ($ctx['format'] === 'square') ? 260 : 420;
                self::draw_cover_image($canvas, $src, $margin, $cur_y, $w - ($margin * 2), $thumb_h);
                self::draw_rect_border($canvas, $margin, $cur_y, $w - ($margin * 2), $thumb_h, $palette['accent'], 3);
                $cur_y += $thumb_h + 44;
            } else {
                $cur_y += 30;
            }

            $stage_bottom = $h - 116;
            $surface_col  = self::alloc($canvas, $palette['bg_surface']);
            imagefilledrectangle($canvas, $margin, $cur_y, $w - $margin, $stage_bottom, $surface_col);
            imagefilledrectangle($canvas, $margin, $cur_y, $w - $margin, $cur_y + 10, $accent_col);

            $hook_size  = ($ctx['format'] === 'square') ? 46.0 : 58.0;
            $after_hook = self::draw_wrapped_text(
                $canvas,
                (string) $geo['hook'],
                $margin + 38,
                $cur_y + 44,
                $w - (($margin + 38) * 2),
                $hook_size,
                1.22,
                $palette['text_light'],
                $ctx['font_bold'],
                3
            );

            if ($geo['subline'] !== '' && ($after_hook + 80) < $stage_bottom) {
                self::draw_wrapped_text(
                    $canvas,
                    (string) $geo['subline'],
                    $margin + 38,
                    $after_hook + 24,
                    $w - (($margin + 38) * 2),
                    24.0,
                    1.35,
                    $palette['text_muted'],
                    $ctx['font_reg'],
                    3
                );
            }
        }

        /**
         * @param array<string, mixed> $ctx
         */
        private static function render_footer_strip(\GdImage $canvas, array $ctx): void
        {
            $w       = (int) $ctx['width'];
            $h       = (int) $ctx['height'];
            $palette = $ctx['palette'];

            $strip_h    = !empty($palette['legal_footer']) ? 92 : 68;
            $strip_top  = $h - $strip_h;
            $footer_bg  = self::alloc($canvas, $palette['footer_bg']);
            $accent_col = self::alloc($canvas, $palette['accent']);

            imagefilledrectangle($canvas, 0, $strip_top, $w, $h, $footer_bg);
            imagefilledrectangle($canvas, 0, $strip_top, $w, $strip_top + 3, $accent_col);

            $brand_line = mb_strtoupper((string) $palette['domain_label'], 'UTF-8') . '   •   ' . (string) $palette['editorial_desk'];
            $brand_y    = !empty($palette['legal_footer']) ? $strip_top + 28 : $strip_top + (int) round($strip_h / 2);

            self::draw_centered_short_text(
                $canvas,
                $brand_line,
                (int) round($w / 2),
                $brand_y,
                19.0,
                self::alloc($canvas, $palette['accent']),
                $ctx['font_bold']
            );

            if (!empty($palette['legal_footer'])) {
                self::draw_centered_short_text(
                    $canvas,
                    (string) $palette['legal_footer'],
                    (int) round($w / 2),
                    $strip_top + 64,
                    14.0,
                    self::alloc($canvas, $palette['text_muted']),
                    $ctx['font_reg']
                );
            }
        }

        /**
         * @return array<string, mixed>
         */
        public static function resolve_site_palette(): array
        {
            $host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
            $host = preg_replace('/^www\./', '', $host) ?? $host;

            if (str_contains($host, 'brygguiden')) {
                return [
                    'domain_label'     => 'brygguiden.dk',
                    'editorial_desk'   => 'Kaffeguiden Redaktionen',
                    'lang'             => 'da',
                    'default_category' => 'KØBSGUIDE',
                    'badge_prefix'     => 'KAFFEGUIDEN',
                    'bg_dark'          => [20, 14, 11],
                    'bg_surface'       => [36, 25, 19],
                    'footer_bg'        => [14, 10, 8],
                    'accent'           => [208, 151, 88],
                    'badge_text'       => [20, 14, 11],
                    'text_light'       => [248, 243, 236],
                    'text_muted'       => [201, 186, 170],
                    'muted_border'     => [84, 62, 46],
                    'scrub_terms'      => ['humle91', 'bedst i test', 'testvinder'],
                    'legal_footer'     => '',
                ];
            }

            if (str_contains($host, 'photonsleep')) {
                return [
                    'domain_label'     => 'photonsleep.com',
                    'editorial_desk'   => 'PhotonSleep Editorial Team',
                    'lang'             => 'en',
                    'default_category' => 'SPEC GUIDE',
                    'badge_prefix'     => 'PHOTOBIOLOGY',
                    'bg_dark'          => [9, 15, 28],
                    'bg_surface'       => [18, 28, 48],
                    'footer_bg'        => [6, 10, 20],
                    'accent'           => [242, 109, 80],
                    'badge_text'       => [12, 16, 26],
                    'text_light'       => [244, 247, 252],
                    'text_muted'       => [176, 190, 214],
                    'muted_border'     => [45, 64, 98],
                    'scrub_terms'      => ['humle91', 'our lab test'],
                    'legal_footer'     => 'Educational spec comparison • Not medical advice',
                ];
            }

            if (str_contains($host, 'warpstorm')) {
                return [
                    'domain_label'     => 'warpstorm.online',
                    'editorial_desk'   => 'Warpstorm Hobby Desk',
                    'lang'             => 'en',
                    'default_category' => 'WORKBENCH',
                    'badge_prefix'     => 'HOBBY GUIDE',
                    'bg_dark'          => [11, 16, 22],
                    'bg_surface'       => [21, 30, 41],
                    'footer_bg'        => [8, 11, 16],
                    'accent'           => [56, 198, 244],
                    'badge_text'       => [9, 14, 20],
                    'text_light'       => [240, 246, 252],
                    'text_muted'       => [170, 186, 204],
                    'muted_border'     => [42, 66, 88],
                    'scrub_terms'      => ['humle91'],
                    'legal_footer'     => 'Unofficial fan site • Not affiliated with Games Workshop',
                ];
            }

            if (str_contains($host, 'steamgears')) {
                return [
                    'domain_label'     => 'steamgears.eu',
                    'editorial_desk'   => 'Steamgears Editorial',
                    'lang'             => 'en',
                    'default_category' => 'MAKER GUIDE',
                    'badge_prefix'     => 'WORKSHOP',
                    'bg_dark'          => [10, 13, 20],
                    'bg_surface'       => [22, 26, 36],
                    'footer_bg'        => [7, 9, 14],
                    'accent'           => [218, 173, 92],
                    'badge_text'       => [12, 14, 18],
                    'text_light'       => [246, 241, 230],
                    'text_muted'       => [198, 184, 158],
                    'muted_border'     => [78, 64, 42],
                    'scrub_terms'      => ['humle91', 'pirat piger', 'usd', '$', 'kr.'],
                    'legal_footer'     => '',
                ];
            }

            $is_dk = str_ends_with($host, '.dk');
            return [
                'domain_label'     => $host !== '' ? $host : 'editorial-guide',
                'editorial_desk'   => $is_dk ? 'Redaktionen' : 'Editorial Desk',
                'lang'             => $is_dk ? 'da' : 'en',
                'default_category' => $is_dk ? 'KØBSGUIDE' : 'BUYING GUIDE',
                'badge_prefix'     => $is_dk ? 'OVERBLIK' : 'SPEC CHECK',
                'bg_dark'          => [15, 23, 30],
                'bg_surface'       => [26, 39, 50],
                'footer_bg'        => [10, 16, 22],
                'accent'           => [94, 204, 156],
                'badge_text'       => [12, 20, 18],
                'text_light'       => [245, 248, 250],
                'text_muted'       => [180, 194, 204],
                'muted_border'     => [52, 74, 90],
                'scrub_terms'      => ['humle91', 'bedst i test', 'testvinder'],
                'legal_footer'     => '',
            ];
        }

        private static function angle_label(string $angle, string $lang): string
        {
            if ($lang === 'da') {
                return match ($angle) {
                    'problem_solution' => 'PROBLEMLØSER',
                    'spec_check'       => 'SPEC-TJEK',
                    'curiosity'        => 'HURTIGT SVAR',
                    'comparison'       => 'SAMMENLIGNING',
                    default            => 'KØBSGUIDE',
                };
            }

            return match ($angle) {
                'problem_solution' => 'PROBLEM & FIX',
                'spec_check'       => 'SPEC CHECK',
                'curiosity'        => 'KEY TAKEAWAY',
                'comparison'       => 'COMPARISON',
                default            => 'BUYING GUIDE',
            };
        }

        /**
         * @param array<string, mixed> $palette
         */
        private static function scrub_forbidden_strings(string $text, array $palette): string
        {
            $text  = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $terms = isset($palette['scrub_terms']) && is_array($palette['scrub_terms'])
                ? $palette['scrub_terms']
                : ['humle91'];

            foreach ($terms as $term) {
                if ($term === '$') {
                    $text = preg_replace('/\$\s*\d+(?:[.,]\d+)?/u', 'EUR', $text) ?? $text;
                    continue;
                }
                $text = preg_replace('/\b' . preg_quote((string) $term, '/') . '\b/iu', '', $text) ?? $text;
            }

            return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        }

        private static function load_featured_gd_image(int $post_id): ?\GdImage
        {
            $thumb_id = (int) get_post_thumbnail_id($post_id);
            if ($thumb_id <= 0) {
                return null;
            }

            $file_path = get_attached_file($thumb_id);
            if (!is_string($file_path) || $file_path === '' || !is_readable($file_path)) {
                return null;
            }

            $info = @getimagesize($file_path);
            if (!is_array($info) || empty($info[2])) {
                return null;
            }

            $img = match ($info[2]) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($file_path),
                IMAGETYPE_PNG  => @imagecreatefrompng($file_path),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file_path) : false,
                default        => false,
            };

            return ($img instanceof \GdImage) ? $img : null;
        }

        private static function draw_cover_image(\GdImage $dst, \GdImage $src, int $dx, int $dy, int $dw, int $dh): void
        {
            $sw = imagesx($src);
            $sh = imagesy($src);
            if ($sw <= 0 || $sh <= 0 || $dw <= 0 || $dh <= 0) {
                return;
            }

            $src_ratio = $sw / $sh;
            $dst_ratio = $dw / $dh;

            if ($src_ratio > $dst_ratio) {
                $crop_h = $sh;
                $crop_w = (int) round($sh * $dst_ratio);
                $crop_x = (int) round(($sw - $crop_w) / 2);
                $crop_y = 0;
            } else {
                $crop_w = $sw;
                $crop_h = (int) round($sw / $dst_ratio);
                $crop_x = 0;
                $crop_y = (int) round(($sh - $crop_h) / 2);
            }

            imagecopyresampled($dst, $src, $dx, $dy, $crop_x, $crop_y, $dw, $dh, max(1, $crop_w), max(1, $crop_h));
        }

        /**
         * @param array<string, mixed> $palette
         */
        private static function draw_procedural_backdrop(
            \GdImage $canvas,
            int $x,
            int $y,
            int $w,
            int $h,
            array $palette,
            string $style
        ): void {
            $bg_col   = self::alloc($canvas, $palette['bg_dark']);
            $surf_col = self::alloc($canvas, $palette['bg_surface']);
            imagefilledrectangle($canvas, $x, $y, $x + $w, $y + $h, $bg_col);

            $grid_col = self::alloc_alpha($canvas, $palette['accent'], 114);

            if ($style === 'blueprint' || $style === 'grid') {
                $step = 60;
                for ($gx = $x; $gx < ($x + $w); $gx += $step) {
                    imageline($canvas, $gx, $y, $gx, $y + $h, $grid_col);
                }
                for ($gy = $y; $gy < ($y + $h); $gy += $step) {
                    imageline($canvas, $x, $gy, $x + $w, $gy, $grid_col);
                }
            } elseif ($style === 'diagonal') {
                $step = 75;
                for ($offset = -$h; $offset < $w + $h; $offset += $step) {
                    imageline($canvas, $x + $offset, $y, $x + $offset - $h, $y + $h, $grid_col);
                }
            } else {
                $cx = $x + (int) round($w * 0.5);
                $cy = $y + (int) round($h * 0.45);
                imagefilledellipse($canvas, $cx, $cy, (int) round($w * 0.85), (int) round($w * 0.85), $surf_col);
                for ($r = 180; $r <= 820; $r += 160) {
                    imagearc($canvas, $cx, $cy, $r, $r, 0, 360, $grid_col);
                }
            }
        }

        /**
         * @param array{0: int, 1: int, 2: int} $rgb
         */
        private static function draw_vertical_gradient(
            \GdImage $canvas,
            int $x,
            int $y,
            int $w,
            int $h,
            array $rgb,
            int $alpha_start,
            int $alpha_end
        ): void {
            if ($h <= 0 || $w <= 0) {
                return;
            }
            for ($row = 0; $row < $h; $row++) {
                $progress = $row / max(1, $h - 1);
                $alpha    = max(0, min(127, (int) round($alpha_start + (($alpha_end - $alpha_start) * $progress))));
                $col      = self::alloc_alpha($canvas, $rgb, $alpha);
                imageline($canvas, $x, $y + $row, $x + $w, $y + $row, $col);
            }
        }

        /**
         * @param array{0: int, 1: int, 2: int} $rgb
         */
        private static function draw_rect_border(\GdImage $canvas, int $x, int $y, int $w, int $h, array $rgb, int $thickness = 2): void
        {
            $col = self::alloc($canvas, $rgb);
            for ($i = 0; $i < $thickness; $i++) {
                imagerectangle($canvas, $x + $i, $y + $i, $x + $w - $i, $y + $h - $i, $col);
            }
        }

        /**
         * @param array{0: int, 1: int, 2: int} $rgb
         */
        private static function draw_corner_rivets(\GdImage $canvas, int $x, int $y, int $w, int $h, array $rgb): void
        {
            $col    = self::alloc($canvas, $rgb);
            $offset = 16;
            foreach ([
                [$x + $offset, $y + $offset],
                [$x + $w - $offset, $y + $offset],
                [$x + $offset, $y + $h - $offset],
                [$x + $w - $offset, $y + $h - $offset],
            ] as [$px, $py]) {
                imagefilledellipse($canvas, $px, $py, 10, 10, $col);
            }
        }

        /**
         * @param array{0: int, 1: int, 2: int} $bg_rgb
         * @param array{0: int, 1: int, 2: int} $text_rgb
         */
        private static function draw_pill_badge(
            \GdImage $canvas,
            int $x,
            int $y,
            string $label,
            array $bg_rgb,
            array $text_rgb,
            ?string $font_path,
            float $font_size
        ): void {
            $label     = mb_strtoupper(trim($label), 'UTF-8');
            [$tw, $th] = self::measure_text($label, $font_size, $font_path);

            $bw = $tw + 44;
            $bh = max(44, $th + 28);

            imagefilledrectangle($canvas, $x, $y, $x + $bw, $y + $bh, self::alloc($canvas, $bg_rgb));
            self::draw_centered_short_text(
                $canvas,
                $label,
                $x + (int) round($bw / 2),
                $y + (int) round($bh / 2),
                $font_size,
                self::alloc($canvas, $text_rgb),
                $font_path
            );
        }

        /**
         * @param array{0: int, 1: int, 2: int} $rgb
         */
        private static function draw_wrapped_text(
            \GdImage $canvas,
            string $text,
            int $x,
            int $y,
            int $max_width,
            float $font_size,
            float $line_height_mult,
            array $rgb,
            ?string $font_path,
            int $max_lines = 4
        ): int {
            $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($words === []) {
                return $y;
            }

            $lines   = [];
            $current = '';

            foreach ($words as $word) {
                $test = ($current === '') ? $word : ($current . ' ' . $word);
                [$tw] = self::measure_text($test, $font_size, $font_path);

                if ($tw <= $max_width || $current === '') {
                    $current = $test;
                } else {
                    $lines[] = $current;
                    $current = $word;
                    if (count($lines) >= $max_lines) {
                        break;
                    }
                }
            }

            if (count($lines) < $max_lines && $current !== '') {
                $lines[] = $current;
            }

            $color  = self::alloc($canvas, $rgb);
            $step_y = (int) round($font_size * $line_height_mult);
            $cur_y  = $y;

            foreach ($lines as $line) {
                self::draw_single_line($canvas, $line, $x, $cur_y, $font_size, $color, $font_path);
                $cur_y += $step_y;
            }

            return $cur_y;
        }

        private static function draw_centered_short_text(
            \GdImage $canvas,
            string $text,
            int $center_x,
            int $center_y,
            float $font_size,
            int $color,
            ?string $font_path
        ): void {
            [$tw, $th] = self::measure_text($text, $font_size, $font_path);
            self::draw_single_line(
                $canvas,
                $text,
                $center_x - (int) round($tw / 2),
                $center_y - (int) round($th / 2),
                $font_size,
                $color,
                $font_path
            );
        }

        private static function draw_single_line(
            \GdImage $canvas,
            string $text,
            int $x,
            int $top_y,
            float $font_size,
            int $color,
            ?string $font_path
        ): void {
            if ($font_path !== null && function_exists('imagettftext')) {
                $baseline_y = $top_y + (int) round($font_size * 0.92);
                @imagettftext($canvas, $font_size, 0.0, $x, $baseline_y, $color, $font_path, $text);
                return;
            }

            $latin = self::utf8_to_latin1($text);
            $len   = strlen($latin);
            if ($len === 0) {
                return;
            }

            $base_w = imagefontwidth(5) * $len;
            $base_h = imagefontheight(5);
            $scale  = max(1.0, $font_size / 13.0);
            $out_w  = max(1, (int) round($base_w * $scale));
            $out_h  = max(1, (int) round($base_h * $scale));

            $tmp = imagecreatetruecolor($base_w, $base_h);
            if (!($tmp instanceof \GdImage)) {
                return;
            }

            $trans = imagecolorallocate($tmp, 1, 2, 3);
            if ($trans !== false) {
                imagecolortransparent($tmp, $trans);
                imagefilledrectangle($tmp, 0, 0, $base_w, $base_h, $trans);
            }

            $rgb     = imagecolorsforindex($canvas, $color);
            $fg_temp = imagecolorallocate($tmp, (int) $rgb['red'], (int) $rgb['green'], (int) $rgb['blue']);
            if ($fg_temp !== false) {
                imagestring($tmp, 5, 0, 0, $latin, $fg_temp);
                imagecopyresized($canvas, $tmp, $x, $top_y, 0, 0, $out_w, $out_h, $base_w, $base_h);
            }

            unset($tmp);
        }

        /**
         * @return array{0: int, 1: int}
         */
        private static function measure_text(string $text, float $font_size, ?string $font_path): array
        {
            if ($font_path !== null && function_exists('imagettfbbox')) {
                $box = @imagettfbbox($font_size, 0.0, $font_path, $text);
                if (is_array($box)) {
                    $w = abs((int) $box[2] - (int) $box[0]);
                    $h = abs((int) $box[7] - (int) $box[1]);
                    return [$w, max((int) round($font_size), $h)];
                }
            }

            $scale = max(1.0, $font_size / 13.0);
            $chars = mb_strlen($text, 'UTF-8');
            return [
                (int) round($chars * imagefontwidth(5) * $scale),
                (int) round(imagefontheight(5) * $scale),
            ];
        }

        private static function resolve_ttf_font(bool $bold = true): ?string
        {
            if (!function_exists('imagettftext')) {
                return null;
            }

            $upload_dir = wp_upload_dir();
            $up_base    = !empty($upload_dir['basedir']) ? (string) $upload_dir['basedir'] : '';
            $plugin_dir = dirname(__DIR__);

            $candidates = $bold
                ? [
                    defined('SGAP_FONT_BOLD') ? (string) constant('SGAP_FONT_BOLD') : '',
                    $plugin_dir . '/assets/fonts/Inter-Bold.ttf',
                    $plugin_dir . '/assets/fonts/DejaVuSans-Bold.ttf',
                    $up_base . '/sgap-cards/fonts/Inter-Bold.ttf',
                    '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
                    '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
                    '/usr/share/fonts/truetype/freefont/FreeSansBold.ttf',
                    '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
                    '/data/data/com.termux/files/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
                ]
                : [
                    defined('SGAP_FONT_REGULAR') ? (string) constant('SGAP_FONT_REGULAR') : '',
                    $plugin_dir . '/assets/fonts/Inter-Regular.ttf',
                    $plugin_dir . '/assets/fonts/DejaVuSans.ttf',
                    $up_base . '/sgap-cards/fonts/Inter-Regular.ttf',
                    '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
                    '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
                    '/usr/share/fonts/truetype/freefont/FreeSans.ttf',
                    '/usr/share/fonts/TTF/DejaVuSans.ttf',
                    '/data/data/com.termux/files/usr/share/fonts/TTF/DejaVuSans.ttf',
                ];

            foreach ($candidates as $path) {
                if ($path !== '' && is_file($path) && is_readable($path)) {
                    return $path;
                }
            }

            return null;
        }

        /**
         * @return array{path: string, url: string}|null
         */
        private static function prepare_output_dir(): ?array
        {
            $uploads = wp_upload_dir();
            if (!empty($uploads['error']) || empty($uploads['basedir']) || empty($uploads['baseurl'])) {
                return null;
            }

            $dir_path = trailingslashit((string) $uploads['basedir']) . 'sgap-cards';
            $dir_url  = trailingslashit((string) $uploads['baseurl']) . 'sgap-cards';

            if (!is_dir($dir_path) && !wp_mkdir_p($dir_path)) {
                return null;
            }

            $index_file = $dir_path . '/index.php';
            if (!is_file($index_file)) {
                @file_put_contents($index_file, "<?php\n// Silence is golden.\n");
            }

            return [
                'path' => $dir_path,
                'url'  => set_url_scheme($dir_url, 'https'),
            ];
        }

        /**
         * @param array{0: int, 1: int, 2: int} $rgb
         */
        private static function alloc(\GdImage $canvas, array $rgb): int
        {
            $col = imagecolorallocate($canvas, (int) $rgb[0], (int) $rgb[1], (int) $rgb[2]);
            return ($col !== false) ? $col : 0;
        }

        /**
         * @param array{0: int, 1: int, 2: int} $rgb
         */
        private static function alloc_alpha(\GdImage $canvas, array $rgb, int $alpha): int
        {
            $col = imagecolorallocatealpha($canvas, (int) $rgb[0], (int) $rgb[1], (int) $rgb[2], max(0, min(127, $alpha)));
            return ($col !== false) ? $col : 0;
        }

        private static function truncate_clean(string $text, int $max_chars): string
        {
            $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
            if (mb_strlen($text, 'UTF-8') <= $max_chars) {
                return $text;
            }
            $cut        = mb_substr($text, 0, $max_chars - 1, 'UTF-8');
            $last_space = mb_strrpos($cut, ' ', 0, 'UTF-8');
            if ($last_space !== false && $last_space > (int) ($max_chars * 0.6)) {
                $cut = mb_substr($cut, 0, $last_space, 'UTF-8');
            }
            return rtrim($cut, ' ,.:;-–—') . '…';
        }

        private static function utf8_to_latin1(string $text): string
        {
            $normalized = strtr($text, [
                '–' => '-',
                '—' => '-',
                '•' => '*',
                '…' => '...',
                '✓' => '+',
                '“' => '"',
                '”' => '"',
                '’' => "'",
            ]);

            if (function_exists('iconv')) {
                $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $normalized);
                if (is_string($converted) && $converted !== '') {
                    return $converted;
                }
            }

            return $normalized;
        }

        /**
         * @return array<string, mixed>
         */
        private static function fail_result(string $message): array
        {
            return [
                'ok'     => false,
                'url'    => '',
                'path'   => '',
                'layout' => '',
                'angle'  => '',
                'hook'   => '',
                'width'  => 0,
                'height' => 0,
                'error'  => $message,
            ];
        }
    }

    SGAP_Fresh_Pin_Card::init();
}


