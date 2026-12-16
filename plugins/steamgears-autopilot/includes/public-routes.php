<?php
/**
 * 7.120.9: the self-check says when the site's own public REST routes refuse callers without a login.
 *
 * Measured 16/12 2026 on steamgears.eu: since 13/12 GET /wp-json/sgap/v1/tick answered HTTP 401
 * "sgap_rest_unauthorized", so the GitHub cron-tick (the site's only clock, WP-Cron is off) failed
 * every run. The route itself is public (permission __return_true); a hotfix file outside the
 * plugin hooked rest_authentication_errors and refused every anonymous /wp-json/sgap/ request.
 * Nothing on the site said so. This walks the same filter as an anonymous caller would, one
 * callback at a time, and names the first one that refuses a public route.
 *
 * Read only: no request is made, nothing is changed. The owner decides what to do with the culprit.
 */

if (!defined('ABSPATH')) {
    exit;
}

class SGAP_PublicRoutes {
    const NS_PREFIX = '/sgap/';
    /** Known public routes, used when the REST server cannot be asked. */
    const FALLBACK = ['/sgap/v1/tick', '/sgap/v1/pair', '/sgap/v1/openapi', '/sgap/v1/forum/topics'];
    /** How many routes the self-check line names. */
    const MAX_NAMED = 3;

    /**
     * The routes under /sgap/ that every handler opens to anyone (permission __return_true),
     * without path parameters. Pure function over a get_routes() array.
     *
     * @param array<string, mixed> $routes
     * @return string[]
     */
    public static function public_paths(array $routes): array {
        $out = [];
        foreach ($routes as $route => $handlers) {
            $route = (string) $route;
            if (!str_starts_with($route, self::NS_PREFIX) || str_contains($route, '(?P')) {
                continue;
            }
            $handlers = is_array($handlers) ? $handlers : [];
            if (isset($handlers['permission_callback'])) {
                $handlers = [$handlers];
            }
            $open = $handlers !== [];
            foreach ($handlers as $h) {
                if (!is_array($h) || ($h['permission_callback'] ?? null) !== '__return_true') {
                    $open = false;
                    break;
                }
            }
            if ($open) {
                $out[] = $route;
            }
        }
        sort($out);
        return $out;
    }

    /**
     * Runs the rest_authentication_errors callbacks in order for one path, as an anonymous
     * request to /wp-json<path>, and returns who refused it, or [] when it got through.
     * REQUEST_URI is restored afterwards.
     *
     * @param array<int, array{name: string, fn: callable}> $callbacks
     * @return array{path?: string, code?: string, message?: string, by?: string}
     */
    public static function culprit(array $callbacks, string $path): array {
        $had = array_key_exists('REQUEST_URI', $_SERVER);
        $old = $_SERVER['REQUEST_URI'] ?? null;
        $_SERVER['REQUEST_URI'] = '/wp-json' . $path;
        $found = [];
        $value = null;
        try {
            foreach ($callbacks as $cb) {
                try {
                    $value = ($cb['fn'])($value);
                } catch (\Throwable $e) {
                    continue;
                }
                if (is_wp_error($value)) {
                    $found = [
                        'path'    => $path,
                        'code'    => (string) $value->get_error_code(),
                        'message' => (string) $value->get_error_message(),
                        'by'      => (string) $cb['name'],
                    ];
                    break;
                }
            }
        } finally {
            if ($had) {
                $_SERVER['REQUEST_URI'] = $old;
            } else {
                unset($_SERVER['REQUEST_URI']);
            }
        }
        return $found;
    }

    /** A readable name for a callback: Class::method (file:line under wp-content). */
    public static function name($fn): string {
        try {
            if (is_array($fn) && count($fn) === 2) {
                $ref = new ReflectionMethod($fn[0], (string) $fn[1]);
                $label = (is_object($fn[0]) ? get_class($fn[0]) : (string) $fn[0]) . '::' . $fn[1];
            } elseif (is_string($fn) && str_contains($fn, '::')) {
                $ref = new ReflectionMethod($fn);
                $label = $fn;
            } elseif (is_string($fn) || $fn instanceof Closure) {
                $ref = new ReflectionFunction($fn);
                $label = is_string($fn) ? $fn : 'closure';
            } else {
                return 'callback';
            }
        } catch (\Throwable $e) {
            return 'callback';
        }
        $file = (string) $ref->getFileName();
        if ($file === '' || $ref->isInternal()) {
            return $label;
        }
        $file = str_replace('\\', '/', $file);
        $pos = strpos($file, 'wp-content/');
        if ($pos === false) {
            $pos = strpos($file, 'wp-includes/');
        }
        $short = $pos === false ? basename($file) : substr($file, $pos);
        return "{$label} in {$short}:" . (int) $ref->getStartLine();
    }

    /** The hooked rest_authentication_errors callbacks in the order WordPress runs them. */
    public static function callbacks(): array {
        $hook = $GLOBALS['wp_filter']['rest_authentication_errors'] ?? null;
        $by_priority = is_object($hook) && isset($hook->callbacks) ? (array) $hook->callbacks : [];
        ksort($by_priority);
        $out = [];
        foreach ($by_priority as $cbs) {
            foreach ((array) $cbs as $cb) {
                if (!isset($cb['function']) || !is_callable($cb['function'])) {
                    continue;
                }
                $out[] = ['name' => self::name($cb['function']), 'fn' => $cb['function']];
            }
        }
        return $out;
    }

    /**
     * Every public route an anonymous caller is refused, as the live filter stands now.
     *
     * @return array<int, array{path: string, code: string, message: string, by: string}>
     */
    public static function blocked(): array {
        $paths = self::FALLBACK;
        if (function_exists('rest_get_server')) {
            try {
                $found = self::public_paths((array) rest_get_server()->get_routes());
                if ($found !== []) {
                    $paths = $found;
                }
            } catch (\Throwable $e) {
                // keep the fallback list
            }
        }
        $callbacks = self::callbacks();
        if ($callbacks === []) {
            return [];
        }
        $user = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        $switch = $user !== 0 && function_exists('wp_set_current_user');
        if ($switch) {
            wp_set_current_user(0);
        }
        $out = [];
        try {
            foreach ($paths as $path) {
                $hit = self::culprit($callbacks, $path);
                if ($hit !== []) {
                    $out[] = $hit;
                }
            }
        } finally {
            if ($switch) {
                wp_set_current_user($user);
            }
        }
        return $out;
    }

    /** One self-check line, or '' when every public route lets anonymous callers through. */
    public static function problem(?array $blocked = null): string {
        $blocked = $blocked ?? self::blocked();
        if ($blocked === []) {
            return '';
        }
        $paths = array_map(static fn($b) => (string) $b['path'], $blocked);
        $named = array_slice($paths, 0, self::MAX_NAMED);
        $more = count($paths) - count($named);
        $first = $blocked[0];
        $line = sprintf(
            'Public REST routes refuse callers without a login: %s%s (%s "%s" from %s).',
            implode(', ', $named),
            $more > 0 ? " and {$more} more" : '',
            $first['code'],
            $first['message'],
            $first['by']
        );
        if (in_array('/sgap/v1/tick', $paths, true)) {
            $line .= ' The external cron tick stops, so scheduled jobs wait for visitors.';
        }
        if (in_array('/sgap/v1/pair', $paths, true)) {
            $line .= ' Command Center cannot connect with a link code.';
        }
        return $line . ' Let these paths through in that filter.';
    }
}
