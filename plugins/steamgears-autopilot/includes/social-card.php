<?php
/**
 * Local deterministic social card generator & fallback selector (P43).
 *
 * Produces a 1080x1350 (4:5) JPEG for Instagram and a 1000x1500 (2:3) JPEG for
 * Pinterest under {uploads}/sgap-cards/post-{id}-{ig|pin}.jpg using PHP GD with
 * domain-specific palettes, so posts without featured/inline photos still have
 * clean, on-brand artwork when fallback is enabled.
 *
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_Social_Card {
    const QUALITY = 90;
    const FOLDER = 'sgap-cards';

    /** @var array<string,array<string,mixed>> */
    const PALETTES = [
        'steamgears.eu' => [
            'label'  => 'STEAMGEARS.EU',
            'bg'     => [18, 16, 15],
            'card'   => [30, 26, 22],
            'accent' => [198, 146, 74],
            'text'   => [244, 236, 220],
            'muted'  => [188, 166, 134],
        ],
        'brygguiden.dk' => [
            'label'  => 'BRYGGUIDEN.DK',
            'bg'     => [28, 21, 16],
            'card'   => [44, 33, 25],
            'accent' => [196, 122, 68],
            'text'   => [248, 241, 231],
            'muted'  => [201, 178, 152],
        ],
        'warpstorm.online' => [
            'label'  => 'WARPSTORM.ONLINE',
            'bg'     => [13, 17, 26],
            'card'   => [22, 29, 44],
            'accent' => [88, 186, 224],
            'text'   => [236, 244, 252],
            'muted'  => [158, 182, 206],
        ],
        'photonsleep.com' => [
            'label'  => 'PHOTONSLEEP.COM',
            'bg'     => [16, 18, 34],
            'card'   => [26, 30, 54],
            'accent' => [164, 150, 232],
            'text'   => [240, 240, 252],
            'muted'  => [178, 178, 214],
        ],
    ];

    /**
     * Resolves a fallback photo URL when a post has no featured/inline photos.
     * Order: default_social_image (converted via SGAP_IGImage::jpeg for IG) ->
     * deterministic GD card if social_card_fallback === 'yes' and $post_id > 0 -> ''.
     */
    public static function fallback_for_post(int $post_id, string $channel = ''): string {
        $default = trim((string) SGAP_Settings::get('default_social_image', ''));
        if ($default !== '') {
            if ($channel === 'instagram' && class_exists('SGAP_IGImage')) {
                return SGAP_IGImage::jpeg($default);
            }
            return $default;
        }
        if (!SGAP_Settings::enabled('social_card_fallback') || $post_id <= 0) {
            return '';
        }
        return self::generate($post_id, $channel);
    }

    /** @return array{int,int,string} [width, height, suffix] */
    public static function spec(string $channel): array {
        if ($channel === 'pinterest') {
            return [1000, 1500, 'pin'];
        }
        return [1080, 1350, 'ig'];
    }

    /** Palette for the active or given domain. */
    public static function palette(string $domain = ''): array {
        $host = strtolower(trim($domain !== '' ? $domain : (class_exists('SGAP_Site') ? SGAP_Site::domain() : 'steamgears.eu')));
        $host = (string) preg_replace('/^www\./', '', $host);
        if (isset(self::PALETTES[$host])) {
            return self::PALETTES[$host];
        }
        $base = self::PALETTES['steamgears.eu'];
        $base['label'] = strtoupper($host !== '' ? $host : 'STEAMGEARS.EU');
        return $base;
    }

    /** Renders and writes the deterministic social card JPEG and returns its public URL (or ''). */
    public static function generate(int $post_id, string $channel = 'instagram'): string {
        if ($post_id <= 0 || !function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            return '';
        }
        $upload = wp_upload_dir();
        $basedir = rtrim((string) ($upload['basedir'] ?? ''), '/\\');
        $baseurl = rtrim((string) ($upload['baseurl'] ?? ''), '/\\');
        if ($basedir === '' || $baseurl === '') {
            return '';
        }
        $dir = $basedir . '/' . self::FOLDER;
        if (!is_dir($dir)) {
            $ok = function_exists('wp_mkdir_p') ? wp_mkdir_p($dir) : @mkdir($dir, 0777, true);
            if (!$ok && !is_dir($dir)) {
                return '';
            }
        }

        [$width, $height, $variant] = self::spec($channel);
        $filename = 'post-' . $post_id . '-' . $variant . '.jpg';
        $path = $dir . '/' . $filename;
        $url = $baseurl . '/' . self::FOLDER . '/' . $filename;

        $domain = class_exists('SGAP_Site') ? SGAP_Site::domain() : 'steamgears.eu';
        $palette = self::palette($domain);
        $title = trim(wp_strip_all_tags(html_entity_decode((string) get_the_title($post_id), ENT_QUOTES, 'UTF-8')));
        if ($title === '') {
            $title = 'Post ' . $post_id;
        }

        $im = imagecreatetruecolor($width, $height);
        if (!$im) {
            return '';
        }
        $bg = self::color($im, $palette['bg']);
        $card = self::color($im, $palette['card']);
        $accent = self::color($im, $palette['accent']);
        $text = self::color($im, $palette['text']);
        $muted = self::color($im, $palette['muted']);

        imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $bg);

        $pad = (int) round($width * 0.065);
        imagefilledrectangle($im, $pad, $pad, $width - $pad, $height - $pad, $card);

        // Decorative double frame & top header bar.
        imagerectangle($im, $pad, $pad, $width - $pad, $height - $pad, $accent);
        imagerectangle($im, $pad + 10, $pad + 10, $width - $pad - 10, $height - $pad - 10, $muted);
        $bar_h = (int) round($height * 0.012);
        imagefilledrectangle($im, $pad, $pad, $width - $pad, $pad + $bar_h, $accent);

        $header = (string) ($palette['label'] ?? strtoupper($domain));
        $font = self::ttf_font();
        $inner_x = $pad + 48;
        $inner_w = $width - ($inner_x * 2);

        if ($font !== '') {
            $hdr_size = (int) round($width * 0.026);
            imagettftext($im, $hdr_size, 0, $inner_x, $pad + $bar_h + 76, $accent, $font, $header);
            imagefilledrectangle($im, $inner_x, $pad + $bar_h + 98, $inner_x + 140, $pad + $bar_h + 104, $accent);

            $title_size = (int) round($width * 0.052);
            $lines = self::wrap_lines($title, 20, 6);
            $y = (int) round($height * 0.34);
            $line_step = (int) round($title_size * 1.48);
            foreach ($lines as $line) {
                imagettftext($im, $title_size, 0, $inner_x, $y, $text, $font, $line);
                $y += $line_step;
            }
            $footer = class_exists('SGAP_Site') ? SGAP_Site::name() : $domain;
            imagettftext($im, (int) round($width * 0.022), 0, $inner_x, $height - $pad - 44, $muted, $font, $footer);
        } else {
            // Crisp built-in GD bitmap scaling fallback when no TrueType font is present.
            self::draw_scaled_text($im, $header, $inner_x, $pad + $bar_h + 46, $accent, 3);
            imagefilledrectangle($im, $inner_x, $pad + $bar_h + 106, $inner_x + 160, $pad + $bar_h + 112, $accent);

            $lines = self::wrap_lines($title, 18, 6);
            $y = (int) round($height * 0.30);
            foreach ($lines as $line) {
                self::draw_scaled_text($im, $line, $inner_x, $y, $text, 4);
                $y += 86;
            }
            $footer = class_exists('SGAP_Site') ? SGAP_Site::name() : $domain;
            self::draw_scaled_text($im, $footer, $inner_x, $height - $pad - 70, $muted, 2);
        }

        imagefilledrectangle($im, $pad, $height - $pad - $bar_h, $width - $pad, $height - $pad, $accent);
        $saved = imagejpeg($im, $path, self::QUALITY);
        imagedestroy($im);

        if (!$saved || !is_file($path) || filesize($path) === 0) {
            return '';
        }
        return $url;
    }

    /** @return string[] */
    private static function wrap_lines(string $text, int $width, int $max_lines): array {
        $ascii = self::ascii_fallback($text);
        $wrapped = wordwrap($ascii, $width, "\n", true);
        $lines = array_values(array_filter(explode("\n", $wrapped), static fn($l) => trim($l) !== ''));
        if (count($lines) > $max_lines) {
            $lines = array_slice($lines, 0, $max_lines);
            $last = rtrim($lines[$max_lines - 1]);
            $lines[$max_lines - 1] = substr($last, 0, max(1, $width - 3)) . '...';
        }
        return $lines;
    }

    private static function ascii_fallback(string $text): string {
        if (self::ttf_font() !== '') {
            return $text;
        }
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        return is_string($converted) && $converted !== '' ? $converted : $text;
    }

    private static function color($im, array $rgb): int {
        return (int) imagecolorallocate($im, (int) $rgb[0], (int) $rgb[1], (int) $rgb[2]);
    }

    private static function ttf_font(): string {
        if (!function_exists('imagettftext')) {
            return '';
        }
        foreach ([
            '/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSerif-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
        ] as $candidate) {
            if (is_readable($candidate)) {
                return $candidate;
            }
        }
        return '';
    }

    private static function draw_scaled_text($dst, string $text, int $x, int $y, int $color, int $scale): void {
        $text = trim($text);
        if ($text === '') {
            return;
        }
        $font = 5;
        $cw = imagefontwidth($font);
        $ch = imagefontheight($font);
        $w = max(1, strlen($text) * $cw);
        $h = max(1, $ch);
        $buf = imagecreatetruecolor($w, $h);
        if (!$buf) {
            imagestring($dst, $font, $x, $y, $text, $color);
            return;
        }
        imagealphablending($buf, false);
        $trans = imagecolorallocatealpha($buf, 0, 0, 0, 127);
        imagefilledrectangle($buf, 0, 0, $w - 1, $h - 1, $trans);
        imagesavealpha($buf, true);
        $rgba = imagecolorsforindex($dst, $color);
        $fg = imagecolorallocatealpha($buf, (int) $rgba['red'], (int) $rgba['green'], (int) $rgba['blue'], 0);
        imagestring($buf, $font, 0, 0, $text, $fg);
        imagecopyresampled($dst, $buf, $x, $y, 0, 0, $w * $scale, $h * $scale, $w, $h);
        imagedestroy($buf);
    }
}
