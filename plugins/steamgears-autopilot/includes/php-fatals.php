<?php
/**
 * P36: PHP fatal errors from any code on the site show up in the daily self-check.
 *
 * Measured 2–3/12 2026: steamgears.eu had a fatal in an old copy of the mu-plugin
 * sga-payload-trim.php and one in Google Site Kit, both only visible in debug.log. The
 * self-check said nothing, so a broken page could sit for days. This reads the tail of
 * the PHP error log (read only, at most TAIL_BYTES), keeps the fatals from the last
 * WINDOW_HOURS hours and groups them by the plugin, mu-plugin or theme they came from.
 *
 * Nothing is changed or deleted: the owner decides what to do with the culprit.
 */

if (!defined('ABSPATH')) {
    exit;
}

class SGAP_PhpFatals {
    /** Only the end of the log is read, so a huge debug.log costs nothing. */
    const TAIL_BYTES = 262144;
    const WINDOW_HOURS = 24;
    /** How many culprits the self-check line names. */
    const MAX_NAMED = 3;
    const MESSAGE_MAX = 140;

    /**
     * The log PHP writes errors to right now, or '' when there is none we may read.
     * WordPress points error_log at debug.log only when WP_DEBUG and WP_DEBUG_LOG are both on,
     * so the active ini value comes first; the debug.log path is only a fallback (Codex #62).
     */
    public static function log_path(): string {
        $candidates = [(string) ini_get('error_log')];
        if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            $candidates[] = is_string(WP_DEBUG_LOG) ? WP_DEBUG_LOG : (defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/debug.log' : '');
        }
        foreach ($candidates as $path) {
            if ($path !== '' && @is_file($path) && @is_readable($path)) {
                return $path;
            }
        }
        return '';
    }

    /** The last TAIL_BYTES of a file, starting at a whole line. */
    public static function tail(string $path): string {
        $size = (int) @filesize($path);
        $fh = @fopen($path, 'rb');
        if (!$fh || $size <= 0) {
            return '';
        }
        $start = max(0, $size - self::TAIL_BYTES);
        fseek($fh, $start);
        $text = (string) stream_get_contents($fh);
        fclose($fh);
        if ($start > 0) {
            $nl = strpos($text, "\n");
            $text = $nl === false ? '' : substr($text, $nl + 1);
        }
        return $text;
    }

    /**
     * Where a fatal came from, as a short name: "mu-plugins/sga-payload-trim.php",
     * "plugins/google-site-kit", "themes/extendable", or the path itself.
     */
    public static function component(string $file): string {
        $file = str_replace('\\', '/', $file);
        if (preg_match('~/(mu-plugins)/([^/]+)~', $file, $m)) {
            return $m[1] . '/' . $m[2];
        }
        if (preg_match('~/(plugins|themes)/([^/]+)~', $file, $m)) {
            return $m[1] . '/' . $m[2];
        }
        if (str_contains($file, '/wp-includes/') || str_contains($file, '/wp-admin/')) {
            return 'WordPress core';
        }
        return $file === '' ? 'unknown file' : basename($file);
    }

    /**
     * The fatals in a log text since $since (unix time), grouped by component, newest first.
     * @return array<int, array{component:string, message:string, count:int, last:int}>
     */
    public static function parse(string $text, int $since): array {
        $lines = preg_split('/\r?\n/', $text) ?: [];
        $groups = [];
        $n = count($lines);
        for ($i = 0; $i < $n; $i++) {
            if (!preg_match('/^\[([^\]]+)\]\s+PHP Fatal error:\s+(.*)$/', $lines[$i], $m)) {
                continue;
            }
            $ts = strtotime($m[1]);
            if ($ts === false || $ts < $since) {
                continue;
            }
            $message = trim($m[2]);
            $file = '';
            if (preg_match('/ in (\S+?)(?::(\d+)| on line (\d+))\s*$/', $message, $f)) {
                $file = $f[1];
            }
            // An uncaught exception names the file on its "thrown in" line, after the trace.
            for ($j = $i + 1; $j < $n && $j <= $i + 60; $j++) {
                if (preg_match('/^\[[^\]]+\]/', $lines[$j])) {
                    break;
                }
                if (preg_match('/^\s*thrown in (\S+) on line \d+/', $lines[$j], $t)) {
                    $file = $file !== '' ? $file : $t[1];
                    break;
                }
            }
            $short = preg_replace('/ in \S+?(?::\d+| on line \d+)\s*$/', '', $message);
            $short = preg_replace('/^Uncaught (Error|\w*Exception|TypeError|ArgumentCountError):\s*/', '', (string) $short);
            $short = trim((string) $short);
            // Cut by characters, not bytes: half a "ø" makes esc_html() drop the whole line (Codex #62).
            $len = function_exists('mb_strlen') ? mb_strlen($short, 'UTF-8') : strlen($short);
            if ($len > self::MESSAGE_MAX) {
                $cut = function_exists('mb_substr') ? mb_substr($short, 0, self::MESSAGE_MAX - 1, 'UTF-8') : substr($short, 0, self::MESSAGE_MAX - 1);
                $short = rtrim($cut) . '…';
            }
            $key = self::component($file);
            if (!isset($groups[$key])) {
                $groups[$key] = ['component' => $key, 'message' => $short, 'count' => 0, 'last' => 0];
            }
            $groups[$key]['count']++;
            if ($ts >= $groups[$key]['last']) {
                $groups[$key]['last'] = $ts;
                $groups[$key]['message'] = $short;
            }
        }
        $out = array_values($groups);
        usort($out, static fn($a, $b) => $b['last'] <=> $a['last']);
        return $out;
    }

    /** The fatals in the site's own log in the last WINDOW_HOURS hours. */
    public static function recent(?int $now = null): array {
        $path = self::log_path();
        if ($path === '') {
            return [];
        }
        $now = $now ?? time();
        return self::parse(self::tail($path), $now - self::WINDOW_HOURS * 3600);
    }

    /** One self-check line, or '' when the log has no recent fatal. */
    public static function problem(?array $fatals = null): string {
        $fatals = $fatals ?? self::recent();
        if (!$fatals) {
            return '';
        }
        $total = array_sum(array_column($fatals, 'count'));
        $parts = [];
        foreach (array_slice($fatals, 0, self::MAX_NAMED) as $f) {
            $parts[] = $f['component'] . ' (' . (int) $f['count'] . '×, latest ' . gmdate('j M H:i', (int) $f['last']) . ' UTC: ' . $f['message'] . ')';
        }
        $more = count($fatals) > self::MAX_NAMED ? ' and ' . (count($fatals) - self::MAX_NAMED) . ' more' : '';
        return $total . ' PHP fatal error' . ($total === 1 ? '' : 's') . ' in the last ' . self::WINDOW_HOURS . ' h: '
            . implode('; ', $parts) . $more . '. A page that hits one of these answers with an error; update or switch off the code named.';
    }
}
