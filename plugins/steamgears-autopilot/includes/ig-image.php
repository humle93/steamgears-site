<?php
/**
 * Instagram only takes JPEG. A featured image is often WebP or PNG, and until 7.102.0 that
 * only produced a warning ("Instagram only accepts JPEG") and a post that failed later.
 * This makes a JPEG copy next to the original (`name-webp-ig.jpg`, quality 90) and swaps the
 * queue item's image URL to it. The original is never touched; a copy that already exists
 * is reused.
 *
 * Only images in this site's own uploads folder are converted (nothing is downloaded), and
 * a conversion that fails leaves the URL as it was, so the pre-flight warning still says why.
 * Preflight itself stays pure: all file writing lives here.
 */

if (!defined('ABSPATH')) exit;

class SGAP_IGImage {
    const SUFFIX = '-ig.jpg';
    const QUALITY = 90;

    /** The extension that decides it (lower case, query string ignored), '' when there is none. */
    public static function ext(string $url): string {
        return strtolower((string) pathinfo((string) wp_parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    }

    /** True for a local image that is not already a JPEG and can be converted to one. */
    public static function needs_jpeg(string $url): bool {
        return in_array(self::ext($url), ['webp', 'png', 'gif'], true) && self::local_path($url) !== '';
    }

    /** The file path for an URL inside this site's uploads folder, or '' when it is somewhere else. */
    public static function local_path(string $url): string {
        $up = wp_upload_dir();
        $base = rtrim((string) ($up['baseurl'] ?? ''), '/');
        $dir = rtrim((string) ($up['basedir'] ?? ''), '/');
        $clean = (string) strtok($url, '?#');
        if ($base === '' || $dir === '' || strpos($clean, $base . '/') !== 0) {
            return '';
        }
        $relative = substr($clean, strlen($base));
        return strpos($relative, '..') === false ? $dir . $relative : '';
    }

    /**
     * `…/name.webp` → `…/name-webp-ig.jpg`, in the same folder. The source extension is part of
     * the name so `design.png` and `design.webp` never share a copy, and an upload that happens
     * to be called `design-ig.jpg` is never reused or overwritten.
     */
    public static function sibling(string $path_or_url): string {
        return (string) preg_replace('/\.(webp|png|gif)$/i', '-$1' . self::SUFFIX, (string) strtok($path_or_url, '?#'));
    }

    /** Width and height of a local image file (0, 0 when it is not local or cannot be read). */
    public static function dimensions(string $url): array {
        $path = self::local_path($url);
        $size = ($path !== '' && is_readable($path)) ? @getimagesize($path) : false;
        return is_array($size) ? [(int) $size[0], (int) $size[1]] : [0, 0];
    }

    /**
     * A JPEG URL for this image: the same URL when it already is a JPEG or lives elsewhere,
     * the converted copy otherwise, and the same URL again when the conversion fails.
     */
    public static function jpeg(string $url): string {
        if (!self::needs_jpeg($url)) {
            return $url;
        }
        $path = self::local_path($url);
        $target = self::sibling($path);
        if ($target === $path || !is_readable($path)) {
            return $url;
        }
        if (!is_file($target) || filesize($target) === 0 || filemtime($target) < filemtime($path)) {
            if (!function_exists('wp_get_image_editor')) {
                require_once ABSPATH . 'wp-includes/media.php';
            }
            $editor = wp_get_image_editor($path);
            if (is_wp_error($editor)) {
                return $url;
            }
            $editor->set_quality(self::QUALITY);
            $saved = $editor->save($target, 'image/jpeg');
            if (is_wp_error($saved) || !is_file($target)) {
                return $url;
            }
        }
        return self::sibling((string) strtok($url, '?#'));
    }

    /** Applies jpeg() to a queue row when it is for Instagram. */
    public static function row(array $row): array {
        if (($row['channel'] ?? '') === 'instagram' && !empty($row['image_url'])) {
            $row['image_url'] = self::jpeg((string) $row['image_url']);
        }
        return $row;
    }
}
