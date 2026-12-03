<?php
/**
 * SGAP_Deploy_Requests — a keyword typed here becomes a niche site in Command Center (7.105.0, P33).
 *
 * The owner types a keyword, a language and how the site should earn (AdSense/ads or affiliate). Command Center (v7.88.0, plugin_requests.py) asks every connected site every 5 minutes:
 *
 *   GET  /wp-json/sgap/v1/deploy-requests        → {"requests": [{id, keyword, language, monetization, created_at, status}]}
 *   POST /wp-json/sgap/v1/deploy-requests/{id}   {status, message, deployment_id} → {"ok": true}; unknown id → 404
 *
 * The bridge stays one-way (Command Center → site): nothing here calls Command Center, and both
 * routes need the same administrator login as the other sgap routes. The request carries only the
 * keyword, the language and the monetization type. Command Center picks the domain (its own
 * connection) and the plugins itself, and it only ever makes drafts.
 */
if (!defined('ABSPATH')) {
    exit;
}

class SGAP_Deploy_Requests {
    const OPTION = 'sgap_deploy_requests';
    const ADD_ACTION = 'sgap_deploy_request_add';
    const LANGUAGES = ['da' => 'Dansk', 'en' => 'English', 'de' => 'Deutsch', 'sv' => 'Svenska', 'no' => 'Norsk'];
    /**
     * AdSense first (decision 29/11: all sites go AdSense). Command Center also knows "woocommerce",
     * but WooCommerce left the plugin in 7.104.0, so a shop cannot be asked for from here.
     */
    const MONETIZATION = [
        'informational' => 'AdSense / annoncer',
        'affiliate' => 'Affiliate'
    ];
    /** The statuses Command Center reports (plugin_bridge.REQUEST_STATUSES). */
    const STATUSES = ['accepted', 'rejected', 'deploying', 'drafts', 'live', 'failed'];
    /** Nothing more will happen to these: they are no longer offered to Command Center. */
    const FINAL = ['rejected', 'failed', 'live'];
    /** Command Center starts at most one deployment per site at a time; more open requests only wait. */
    const MAX_OPEN = 5;
    const KEEP = 50;
    const ID_PATTERN = '/^[A-Za-z0-9_-]{1,64}$/';

    public static function init(): void {
        add_action('rest_api_init', [__CLASS__, 'routes']);
        add_action('admin_post_' . self::ADD_ACTION, [__CLASS__, 'add_from_admin']);
    }

    public static function routes(): void {
        register_rest_route(SGAP_REST::NS, '/deploy-requests', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'rest_list'],
            'permission_callback' => [SGAP_REST::class, 'can_manage']
        ]);
        register_rest_route(SGAP_REST::NS, '/deploy-requests/(?P<id>[A-Za-z0-9_-]{1,64})', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'rest_report'],
            'permission_callback' => [SGAP_REST::class, 'can_manage']
        ]);
    }

    /** All stored requests, newest last. */
    public static function all(): array {
        $stored = get_option(self::OPTION);
        if (!is_array($stored)) {
            return [];
        }
        return array_values(array_filter($stored, fn($r) => is_array($r) && isset($r['id'], $r['keyword'])));
    }

    /**
     * Keeps every open request and the newest finished ones up to KEEP in all. An open request is
     * never dropped by age (Codex P2 on #59): Command Center would stop seeing it.
     */
    private static function store(array $items): void {
        $items = array_values($items);
        $drop = count($items) - self::KEEP;
        if ($drop > 0) {
            $kept = [];
            foreach ($items as $r) {
                if ($drop > 0 && !self::is_open($r)) {
                    $drop--;
                    continue;
                }
                $kept[] = $r;
            }
            $items = $kept;
        }
        update_option(self::OPTION, $items, false);
    }

    /** How long a write waits for another one (microseconds). Tests set 0. */
    public static $lock_wait_us = 3000000;

    /**
     * Runs one read-modify-write of the option at a time (Codex P2 on #59): the dashboard form and a
     * Command Center status POST can arrive together. add_option() is an INSERT on a unique key, so
     * only one request gets the lock row. A lock older than 30 s is left over from a crash and is taken.
     * @return mixed what $fn returns, or WP_Error 503 when the lock stays busy
     */
    private static function locked(callable $fn) {
        $key = self::OPTION . '_lock';
        $waited = 0;
        while (!add_option($key, time(), '', false)) {
            $held = (int) get_option($key);
            if ($held > 0 && $held < time() - 30) {
                delete_option($key);
                continue;
            }
            if ($waited >= self::$lock_wait_us) {
                return new WP_Error('sgap_deploy_request', 'Prøv igen om lidt: en anden ændring af anmodningerne er i gang.', ['status' => 503]);
            }
            usleep(100000);
            $waited += 100000;
        }
        try {
            if (function_exists('wp_cache_delete')) {
                wp_cache_delete(self::OPTION, 'options'); // read what the other request just wrote
            }
            return $fn();
        } finally {
            delete_option($key);
        }
    }

    private static function is_open(array $r): bool {
        return !in_array((string) ($r['status'] ?? 'pending'), self::FINAL, true);
    }

    private static function clean_keyword(string $keyword): string {
        return mb_substr(trim((string) preg_replace('/\s+/', ' ', sanitize_text_field($keyword))), 0, 120);
    }

    /**
     * A new request. Unknown language or monetization is refused (not guessed), and the same
     * keyword cannot wait twice.
     * @return array|WP_Error the stored request
     */
    public static function add(string $keyword, string $language = 'da', string $monetization = 'informational', ?int $now = null) {
        return self::locked(fn() => self::add_unlocked($keyword, $language, $monetization, $now));
    }

    private static function add_unlocked(string $keyword, string $language, string $monetization, ?int $now) {
        $keyword = self::clean_keyword($keyword);
        if (mb_strlen($keyword) < 2) {
            return new WP_Error('sgap_deploy_request', 'Skriv et søgeord på mindst 2 tegn.', ['status' => 400]);
        }
        if (!isset(self::LANGUAGES[$language])) {
            return new WP_Error('sgap_deploy_request', 'Ukendt sprog.', ['status' => 400]);
        }
        if (!isset(self::MONETIZATION[$monetization])) {
            return new WP_Error('sgap_deploy_request', 'Ukendt indtjeningsform.', ['status' => 400]);
        }
        $items = self::all();
        $open = array_filter($items, [__CLASS__, 'is_open']);
        foreach ($open as $r) {
            if (mb_strtolower((string) $r['keyword']) === mb_strtolower($keyword)) {
                return new WP_Error('sgap_deploy_request', 'Søgeordet venter allerede på Command Center.', ['status' => 409]);
            }
        }
        if (count($open) >= self::MAX_OPEN) {
            return new WP_Error('sgap_deploy_request', 'Der venter allerede ' . self::MAX_OPEN . ' søgeord. Vent til Command Center har taget dem.', ['status' => 429]);
        }
        $now = $now ?? time();
        $item = [
            'id' => 'r_' . bin2hex(random_bytes(6)),
            'keyword' => $keyword,
            'language' => $language,
            'monetization' => $monetization,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z', $now),
            'status' => 'pending',
            'message' => '',
            'deployment_id' => null,
            'updated_at' => gmdate('Y-m-d\TH:i:s\Z', $now)
        ];
        $items[] = $item;
        self::store($items);
        return $item;
    }

    /** What Command Center gets: open requests only, and only the fields of the contract. */
    public static function for_cc(): array {
        $out = [];
        foreach (self::all() as $r) {
            if (!self::is_open($r)) {
                continue;
            }
            $out[] = [
                'id' => (string) $r['id'],
                'keyword' => (string) $r['keyword'],
                'language' => (string) ($r['language'] ?? 'da'),
                'monetization' => (string) ($r['monetization'] ?? 'informational'),
                'created_at' => (string) ($r['created_at'] ?? ''),
                'status' => (string) ($r['status'] ?? 'pending')
            ];
        }
        return $out;
    }

    /**
     * Command Center reports how a request is going.
     * @return array|WP_Error the updated request
     */
    public static function report(string $id, string $status, string $message = '', $deployment_id = null, ?int $now = null) {
        return self::locked(fn() => self::report_unlocked($id, $status, $message, $deployment_id, $now));
    }

    private static function report_unlocked(string $id, string $status, string $message, $deployment_id, ?int $now) {
        if (!preg_match(self::ID_PATTERN, $id)) {
            return new WP_Error('sgap_deploy_request', 'Unknown request.', ['status' => 404]);
        }
        if (!in_array($status, self::STATUSES, true)) {
            return new WP_Error('sgap_deploy_request', 'Unknown status.', ['status' => 400]);
        }
        $items = self::all();
        foreach ($items as $i => $r) {
            if ((string) $r['id'] !== $id) {
                continue;
            }
            $items[$i]['status'] = $status;
            $items[$i]['message'] = mb_substr(sanitize_text_field($message), 0, 300);
            if ($deployment_id !== null && $deployment_id !== '' && (int) $deployment_id > 0) {
                $items[$i]['deployment_id'] = (int) $deployment_id;
            }
            $items[$i]['updated_at'] = gmdate('Y-m-d\TH:i:s\Z', $now ?? time());
            self::store($items);
            return $items[$i];
        }
        return new WP_Error('sgap_deploy_request', 'Unknown request.', ['status' => 404]);
    }

    public static function rest_list($request) {
        return ['requests' => self::for_cc()];
    }

    public static function rest_report($request) {
        $done = self::report(
            (string) $request->get_param('id'),
            (string) $request->get_param('status'),
            (string) ($request->get_param('message') ?? ''),
            $request->get_param('deployment_id')
        );
        return is_wp_error($done) ? $done : ['ok' => true];
    }

    /** admin-post: the form on the dashboard. */
    public static function add_from_admin(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Only administrators can ask Command Center for a site.', 403);
        }
        check_admin_referer(self::ADD_ACTION);
        $made = self::add(
            (string) wp_unslash($_POST['keyword'] ?? ''),
            sanitize_key((string) wp_unslash($_POST['language'] ?? 'da')),
            sanitize_key((string) wp_unslash($_POST['monetization'] ?? 'informational'))
        );
        $note = is_wp_error($made) ? $made->get_error_message() : 'Søgeordet venter på Command Center (tjekkes hvert 5. minut).';
        wp_safe_redirect(add_query_arg(['page' => 'steamgears-autopilot', 'sgap_deploy_note' => rawurlencode($note)], admin_url('admin.php')));
        exit;
    }

    private static function status_label(string $status): string {
        return [
            'pending' => 'Venter på Command Center',
            'accepted' => 'Modtaget',
            'rejected' => 'Afvist',
            'deploying' => 'Udrulles',
            'drafts' => 'Kladder klar til godkendelse',
            'live' => 'Udgivet',
            'failed' => 'Fejlede'
        ][$status] ?? $status;
    }

    /** The form and the latest requests (System → Command Center). */
    public static function dashboard_form(): string {
        if (!current_user_can('manage_options')) {
            return '';
        }
        $lang = '';
        foreach (self::LANGUAGES as $k => $label) {
            $lang .= '<option value="' . esc_attr($k) . '">' . esc_html($label) . '</option>';
        }
        $money = '';
        foreach (self::MONETIZATION as $k => $label) {
            $money .= '<option value="' . esc_attr($k) . '">' . esc_html($label) . '</option>';
        }
        $html = '<h4 style="margin:12px 0 4px">Nyt niche-site fra et søgeord</h4>'
            . '<p class="description" style="margin-top:0">Command Center henter søgeordet, laver plan og artikler som <strong>kladder</strong> på et forbundet site og melder status her. Intet udgives automatisk.</p>';
        $note = isset($_GET['sgap_deploy_note']) ? sanitize_text_field(rawurldecode((string) wp_unslash($_GET['sgap_deploy_note']))) : '';
        if ($note !== '') {
            $html .= '<p><em>' . esc_html($note) . '</em></p>';
        }
        $html .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><p>'
            . '<input type="hidden" name="action" value="' . esc_attr(self::ADD_ACTION) . '">'
            . wp_nonce_field(self::ADD_ACTION, '_wpnonce', true, false)
            . '<input type="text" name="keyword" maxlength="120" required placeholder="fx kaffekværn guide" style="min-width:220px"> '
            . '<select name="language">' . $lang . '</select> '
            . '<select name="monetization">' . $money . '</select> '
            . '<button class="button button-secondary">Send til Command Center</button></p></form>';
        $recent = array_slice(array_reverse(self::all()), 0, 5);
        if ($recent !== []) {
            $html .= '<ul style="margin:4px 0 0">';
            foreach ($recent as $r) {
                $line = '<strong>' . esc_html((string) $r['keyword']) . '</strong> · ' . esc_html(self::status_label((string) ($r['status'] ?? 'pending')));
                if ((string) ($r['message'] ?? '') !== '') {
                    $line .= ' — ' . esc_html((string) $r['message']);
                }
                $html .= '<li>' . $line . '</li>';
            }
            $html .= '</ul>';
        }
        return $html;
    }
}

SGAP_Deploy_Requests::init();
