<?php
/**
 * Set-and-forget: the things that run by themselves.
 *
 * - SGAP_Rescue: images hosted on other servers (e.g. a former agency CDN) are copied
 *   into the media library and every reference is rewritten – posts, pages, products,
 *   template parts, custom CSS, post meta. Runs hourly until nothing is left.
 * - SGAP_Auto: a queued post without a photo uses the page's featured image; new posts
 *   and products are promoted (and get SEO meta) right after publishing; weekly SEO
 *   articles as drafts; a daily self-check; a weekly e-mail report.
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_Rescue {
    const CRON = 'sgap_rescue';
    const MAP = 'sgap_rescue_map';
    const FAILED = 'sgap_rescue_failed';
    const DEFAULT_HOSTS = 'steamgears.juno.page';
    const POST_TYPES = ['post', 'page', 'product', 'wp_template_part', 'wp_template', 'wp_block', 'wp_global_styles', 'wp_navigation', 'custom-css-js'];

    public static function init(): void {
        add_action(self::CRON, [__CLASS__, 'cron']);
        add_action('wp_ajax_sgap_rescue', [__CLASS__, 'ajax']);
    }

    public static function hosts(): array {
        $raw = (string) SGAP_Settings::get('rescue_hosts', self::DEFAULT_HOSTS);
        return array_values(array_filter(array_map(fn($h) => strtolower(trim($h)), preg_split('/[\s,]+/', $raw ?: self::DEFAULT_HOSTS))));
    }

    public static function map(): array {
        $map = get_option(self::MAP);
        return is_array($map) ? $map : [];
    }

    /** Image/file URLs on the given hosts found in a text (plain and JSON-escaped forms). */
    public static function find_urls(string $text, array $hosts): array {
        $text = str_replace('\\/', '/', $text);
        $found = [];
        foreach ($hosts as $host) {
            if (stripos($text, $host) === false) {
                continue;
            }
            if (preg_match_all('#https?://' . preg_quote($host, '#') . '/[^\s"\'()<>\\\\]+#i', $text, $m)) {
                foreach ($m[0] as $url) {
                    $url = rtrim(html_entity_decode($url), '.,;');
                    if (preg_match('#\.(png|jpe?g|webp|gif|svg|avif|pdf|mp4|webm)(\?|$)#i', $url)) {
                        $found[$url] = true;
                    }
                }
            }
        }
        return array_keys($found);
    }

    /** Where external URLs occur: [urls => [...], posts => [id...], meta => [meta_id...]]. */
    public static function scan(): array {
        global $wpdb;
        $hosts = self::hosts();
        $urls = [];
        $posts = [];
        $meta = [];
        $types = "'" . implode("','", self::POST_TYPES) . "'"; // fixed list of slugs
        foreach ($hosts as $host) {
            $like = '%' . $wpdb->esc_like($host) . '%';
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type IN ({$types}) AND post_status NOT IN ('trash','auto-draft','inherit') AND post_content LIKE %s", $like
            ));
            foreach ($rows as $row) {
                $posts[(int) $row->ID] = true;
                foreach (self::find_urls($row->post_content, [$host]) as $u) {
                    $urls[$u] = true;
                }
            }
            $metas = $wpdb->get_results($wpdb->prepare("SELECT meta_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key NOT LIKE %s AND meta_value LIKE %s", $wpdb->esc_like('_sgap_') . '%', $like));
            foreach ($metas as $row) {
                $meta[(int) $row->meta_id] = true;
                foreach (self::find_urls((string) $row->meta_value, [$host]) as $u) {
                    $urls[$u] = true;
                }
            }
        }
        return ['hosts' => $hosts, 'urls' => array_keys($urls), 'posts' => array_keys($posts), 'meta' => array_keys($meta)];
    }

    public static function status(): array {
        $scan = self::scan();
        $map = self::map();
        $failed = (array) get_option(self::FAILED, []);
        $pending = array_values(array_filter($scan['urls'], fn($u) => !isset($map[$u])));
        return [
            'hosts' => $scan['hosts'],
            'external_files' => count($scan['urls']),
            'copied' => count(array_intersect($scan['urls'], array_keys($map))),
            'waiting' => count(array_filter($pending, fn($u) => ($failed[$u]['tries'] ?? 0) < 3)),
            'given_up' => count(array_filter($pending, fn($u) => ($failed[$u]['tries'] ?? 0) >= 3)),
            'places' => count($scan['posts']) + count($scan['meta']),
            'failed' => array_slice(array_map(fn($u, $f) => ['url' => $u, 'error' => $f['error'] ?? ''], array_keys($failed), $failed), 0, 10)
        ];
    }

    /** Copies one file into the media library. @return string|WP_Error new URL */
    public static function copy(string $url) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $tmp = download_url($url, 60);
        if (is_wp_error($tmp)) {
            return $tmp;
        }
        $name = wp_basename((string) wp_parse_url($url, PHP_URL_PATH)) ?: 'image.jpg';
        $id = media_handle_sideload(['name' => sanitize_file_name($name), 'tmp_name' => $tmp], 0);
        if (is_wp_error($id)) {
            @unlink($tmp);
            return $id;
        }
        update_post_meta($id, '_sgap_source_url', $url);
        return (string) wp_get_attachment_url($id);
    }

    /** Rewrites every mapped URL in posts and post meta. Returns how many places changed. */
    public static function rewrite(array $map): int {
        global $wpdb;
        if (!$map) {
            return 0;
        }
        $scan = self::scan();
        $pairs = [];
        foreach ($map as $old => $new) {
            $pairs[$old] = $new;
            $pairs[str_replace('/', '\\/', $old)] = str_replace('/', '\\/', $new); // block attributes / JSON
        }
        $changed = 0;
        foreach ($scan['posts'] as $id) {
            $content = (string) $wpdb->get_var($wpdb->prepare("SELECT post_content FROM {$wpdb->posts} WHERE ID = %d", $id));
            $new = strtr($content, $pairs);
            if ($new !== $content) {
                // Keep the original once, then write directly: wp_update_post would run
                // kses for cron (no user) and strip <style>/<script> from template parts.
                if (!get_post_meta($id, '_sgap_rescue_backup', true)) {
                    add_post_meta($id, '_sgap_rescue_backup', wp_slash($content), true);
                }
                $wpdb->update($wpdb->posts, ['post_content' => $new], ['ID' => $id]);
                clean_post_cache($id);
                $changed++;
            }
        }
        foreach ($scan['meta'] as $meta_id) {
            $row = $wpdb->get_row($wpdb->prepare("SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_id = %d", $meta_id));
            if (!$row) {
                continue;
            }
            $value = maybe_unserialize($row->meta_value);
            $new = self::replace_deep($value, $pairs);
            if ($new !== $value) {
                update_metadata_by_mid('post', $meta_id, $new);
                $changed++;
            }
        }
        if ($changed) {
            SGAP_AdminTools::purge_cache();
        }
        return $changed;
    }

    private static function replace_deep($value, array $pairs) {
        if (is_string($value)) {
            return strtr($value, $pairs);
        }
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = self::replace_deep($v, $pairs);
            }
        }
        return $value;
    }

    /**
     * Copies up to $limit new files, then rewrites all references.
     * @return array{copied: int, failed: int, places_updated: int, waiting: int}
     */
    public static function step(int $limit = 8): array {
        $map = self::map();
        $failed = (array) get_option(self::FAILED, []);
        $scan = self::scan();
        $todo = array_values(array_filter($scan['urls'], fn($u) => !isset($map[$u]) && ($failed[$u]['tries'] ?? 0) < 3));
        $copied = 0;
        $errors = 0;
        foreach (array_slice($todo, 0, $limit) as $url) {
            $new = self::copy($url);
            if (is_wp_error($new)) {
                $failed[$url] = ['tries' => ($failed[$url]['tries'] ?? 0) + 1, 'error' => $new->get_error_message()];
                $errors++;
            } else {
                $map[$url] = $new;
                unset($failed[$url]);
                $copied++;
            }
        }
        update_option(self::MAP, $map, false);
        update_option(self::FAILED, $failed, false);
        $places = self::rewrite($map);
        $waiting = max(0, count($todo) - $copied - $errors);
        if ($waiting > 0 && SGAP_Scheduler::next(self::CRON) === false) {
            SGAP_Scheduler::single(self::CRON, time() + 120);
        }
        return ['copied' => $copied, 'failed' => $errors, 'places_updated' => $places, 'waiting' => $waiting];
    }

    public static function cron(): void {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }
        self::step(10);
    }

    public static function ajax(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Forbidden', 403);
        }
        check_ajax_referer('sgap_rescue', 'nonce');
        wp_send_json_success(self::step(6) + self::status());
    }

    /** Dashboard card while external files remain. */
    public static function card(): void {
        $s = self::status();
        if ($s['external_files'] === 0 || ($s['waiting'] === 0 && $s['copied'] === $s['external_files'])) {
            return;
        }
        $left = $s['external_files'] - $s['copied'];
        echo '<div class="sgap-card sgap-rescue"><h2><span class="dashicons dashicons-images-alt2"></span>Images on another server</h2>'
            . '<p>' . esc_html("{$left} of {$s['external_files']} images are still loaded from " . implode(', ', $s['hosts']) . ". If that server goes away they disappear from your site. They are being copied to your media library automatically every hour.") . '</p>'
            . '<div class="sgap-bar"><span style="width:' . (int) round(100 * $s['copied'] / max(1, $s['external_files'])) . '%"></span></div>'
            . '<p id="sgap-rescue-text" class="description">' . esc_html("{$s['copied']} copied") . ($s['given_up'] ? esc_html(" · {$s['given_up']} could not be downloaded") : '') . '</p>'
            . '<button type="button" class="button button-primary" id="sgap-rescue-go"><span class="dashicons dashicons-download"></span>Copy them now</button></div>';
        $cfg = ['ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('sgap_rescue')];
        // Knappen styres af assets/pages/dashboard.js, som dashboardet selv enqueuer.
    }
}

class SGAP_Auto {
    const ARTICLE_CRON = 'sgap_weekly_article';
    const HEALTH_CRON = 'sgap_daily_health';
    const REPORT_CRON = 'sgap_weekly_email';
    const NEW_CONTENT_CRON = 'sgap_promote_new';
    const HEALTH = 'sgap_health';

    public static function init(): void {
        add_filter('sgap_missing_photo', [__CLASS__, 'photo_for_queue_item'], 10, 2);
        add_action('transition_post_status', [__CLASS__, 'on_publish'], 10, 3);
        add_action(self::NEW_CONTENT_CRON, [__CLASS__, 'promote_new']);
        add_action(self::ARTICLE_CRON, [__CLASS__, 'weekly_article']);
        add_action(self::HEALTH_CRON, [__CLASS__, 'health']);
        add_action(self::REPORT_CRON, [__CLASS__, 'weekly_report']);
        add_action('init', [__CLASS__, 'schedule'], 20);
        add_filter('site_status_tests', [__CLASS__, 'site_status_tests']);
    }

    /** Adds a WP-Cron check to Tools → Site Health. */
    public static function site_status_tests(array $tests): array {
        $tests['direct']['sgap_wp_cron'] = ['label' => 'Autopilot publishing cron', 'test' => [__CLASS__, 'site_health_cron']];
        return $tests;
    }

    /** Site Health result: critical when the publisher is 30+ min late, recommended when WP-Cron is disabled. */
    public static function site_health_cron(): array {
        $lag = self::cron_lag();
        $disabled = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON;
        if ($lag >= 30) {
            $status = 'critical';
            $desc = '<p>' . esc_html(self::cron_advice($lag)) . '</p>';
        } elseif ($disabled) {
            $status = 'recommended';
            $desc = '<p>DISABLE_WP_CRON is set, so WordPress will not run cron on page loads. Make sure a real cron job calls <code>wp-cron.php</code> every 5 minutes, or posts will be released late.</p>';
        } else {
            $status = 'good';
            $desc = '<p>' . esc_html('The 15-minute publisher is on time (' . SGAP_Scheduler::backend() . ').') . '</p>';
        }
        $badge = $status === 'critical' ? 'red' : ($status === 'recommended' ? 'orange' : 'blue');
        return [
            'label' => $status === 'good' ? 'Autopilot publishing cron is on time' : 'Autopilot publishing cron needs attention',
            'status' => $status,
            'badge' => ['label' => 'Autopilot', 'color' => $badge],
            'description' => $desc,
            'test' => 'sgap_wp_cron',
        ];
    }

    public static function schedule(): void {
        // [interval in seconds, WP-Cron recurrence name, first-run delay]
        foreach ([
            self::HEALTH_CRON => [DAY_IN_SECONDS, 'daily', 2 * HOUR_IN_SECONDS],
            self::ARTICLE_CRON => [WEEK_IN_SECONDS, 'weekly', DAY_IN_SECONDS],
            self::REPORT_CRON => [WEEK_IN_SECONDS, 'weekly', 3 * DAY_IN_SECONDS],
            SGAP_Rescue::CRON => [HOUR_IN_SECONDS, 'hourly', 15 * MINUTE_IN_SECONDS]
        ] as $hook => [$interval, $rec, $delay]) {
            SGAP_Scheduler::recurring($hook, $interval, [], $delay, $rec);
        }
    }

    public static function clear(): void {
        foreach ([self::HEALTH_CRON, self::ARTICLE_CRON, self::REPORT_CRON, self::NEW_CONTENT_CRON, SGAP_Rescue::CRON] as $hook) {
            SGAP_Scheduler::unschedule($hook);
        }
    }

    /* ---- photos for Instagram / Pinterest ---- */

    /**
     * Filter: a queued post that has no photo of its own gets the page's featured image.
     * '' when the page has none either — nothing is generated, so the queue reports it instead.
     * P35: the row's channel is passed on, so Instagram gets a photo it accepts.
     */
    public static function photo_for_queue_item(string $url, array $row): string {
        if ($url !== '') {
            return $url;
        }
        return self::photo_for_post((int) ($row['post_id'] ?? 0), (string) ($row['channel'] ?? ''));
    }

    /**
     * P32 (7.103.0): the best photo a page already has, for Instagram and Pinterest.
     * In order: the featured image, the social image the owner set in Rank Math, the first
     * media-library image in the text, and the first
     * <img> in the text on the site's own domain. Nothing is generated or downloaded, and an
     * image on another server is skipped (it can vanish; Images → Rescue copies it home).
     * Measured 2/12 2026: 22 Pinterest posts on brygguiden.dk failed with "needs a photo"
     * because the guides carry their photos in the text, not as a featured image.
     *
     * P35 (7.107.0): for Instagram the first candidate Instagram accepts wins — at least
     * 320 px wide and between 4:5 and 1.91:1. A tall 2:3 pin image or a wide banner is passed
     * over for the next photo on the page. A photo whose size is unknown counts as fitting
     * (never refused on a guess), and when none fits the first one is returned so pre-flight
     * still names the fix.
     */
    public static function photo_for_post(int $post_id, string $channel = ''): string {
        $candidates = self::photo_candidates($post_id);
        if (!$candidates) {
            return class_exists('SGAP_Social_Card') ? SGAP_Social_Card::fallback_for_post($post_id, $channel) : '';
        }
        if ($channel === 'instagram') {
            foreach ($candidates as $candidate) {
                if (self::fits_instagram($candidate)) {
                    return $candidate;
                }
            }
        }
        return $candidates[0];
    }

    /**
     * Every usable photo the page has, best first (see photo_for_post()), without duplicates.
     * @return string[]
     */
    public static function photo_candidates(int $post_id): array {
        if ($post_id <= 0) {
            return [];
        }
        $out = [];
        $thumb = (string) (get_the_post_thumbnail_url($post_id, 'large') ?: '');
        if ($thumb !== '') {
            $out[] = $thumb;
        }
        foreach (['rank_math_facebook_image', 'rank_math_twitter_image'] as $key) {
            $social = trim((string) get_post_meta($post_id, $key, true));
            if (self::own_image($social)) {
                $out[] = $social;
            }
        }
        $post = get_post($post_id);
        $html = is_object($post) ? (string) ($post->post_content ?? '') : '';
        if ($html !== '' && preg_match_all('/wp-image-(\d+)/', $html, $ids)) {
            foreach ($ids[1] as $attachment) {
                $src = self::attachment_url((int) $attachment);
                if ($src !== '') {
                    $out[] = $src;
                }
            }
        }
        if ($html !== '' && preg_match_all('/<img\b[^>]*?\ssrc=["\']([^"\']+)["\']/i', $html, $srcs)) {
            foreach ($srcs[1] as $src) {
                $src = html_entity_decode((string) $src, ENT_QUOTES);
                if (self::own_image($src)) {
                    $out[] = $src;
                }
            }
        }
        return array_values(array_unique($out));
    }

    /**
     * P35: true when Instagram's size and shape rules allow this photo, or when its size cannot
     * be read. The format is not judged here: a WebP/PNG is converted to JPEG on the way out
     * (SGAP_IGImage), so only width and ratio can still make Instagram refuse it.
     */
    public static function fits_instagram(string $url): bool {
        if (!class_exists('SGAP_Preflight')) {
            return true;
        }
        $info = SGAP_Preflight::image_info($url);
        $w = (int) ($info['width'] ?? 0);
        $h = (int) ($info['height'] ?? 0);
        if ($w > 0 && $w < SGAP_Preflight::IG_MIN_WIDTH) {
            return false;
        }
        if ($w > 0 && $h > 0) {
            $ratio = $w / $h;
            return $ratio >= SGAP_Preflight::IG_MIN_RATIO && $ratio <= SGAP_Preflight::IG_MAX_RATIO;
        }
        return true;
    }

    const PHOTO_REVIVED = 'sgap_photo_revived';
    const PHOTO_CURSOR = 'sgap_photo_revive_cursor';

    /**
     * P34 (7.106.0): failed Instagram/Pinterest posts whose only fault was a missing photo go
     * back in the queue once photo_for_post() finds one (P32 did not restart them; measured
     * 3/12 2026: 27 failed on brygguiden.dk). Runs from the daily health check.
     * Each row is revived at most once (option PHOTO_REVIVED), a row whose post is
     * queued or published again under the same fingerprint is left alone, and nothing is sent here:
     * the row is only queued, so quiet hours, the daily cap and the quality gate still apply.
     * @return array{revived: int[], no_photo: int, duplicate: int, already: int}
     */
    public static function revive_photo_failures(int $limit = 50): array {
        global $wpdb;
        $out = ['revived' => [], 'no_photo' => 0, 'duplicate' => 0, 'already' => 0];
        $q = $wpdb->prefix . 'sgap_queue';
        $limit = max(1, min(200, $limit));
        $done = array_map('intval', (array) get_option(self::PHOTO_REVIVED, []));
        // Codex #60: a scan cursor walks back through older failures, so rows that keep being
        // skipped (still no photo, a twin) cannot hide older ones; it wraps to the newest at the end.
        $cursor = (int) get_option(self::PHOTO_CURSOR, 0);
        // P35: Instagram's size/shape refusals are revived too, once the page has a photo that fits.
        $where = "status = 'failed' AND (error LIKE %s OR error LIKE %s OR error LIKE %s)" . ($cursor > 0 ? ' AND id < %d' : '');
        if ($done) {
            $where .= ' AND id NOT IN (' . implode(',', array_map('intval', $done)) . ')';
        }
        $errors = ['%needs a photo:%', '%Instagram needs a photo between%', '%Instagram needs an image at least%'];
        $args = $cursor > 0 ? array_merge($errors, [$cursor, $limit]) : array_merge($errors, [$limit]);
        $rows = (array) $wpdb->get_results($wpdb->prepare("SELECT id, post_id, fingerprint, channel, image_url FROM {$q} WHERE {$where} ORDER BY id DESC LIMIT %d", $args));
        $lowest = 0;
        foreach ($rows as $row) {
            $id = (int) ($row->id ?? 0);
            if ($id <= 0) {
                continue;
            }
            $lowest = $lowest === 0 ? $id : min($lowest, $id);
            if (in_array($id, $done, true)) {
                $out['already']++;
                continue;
            }
            $channel = (string) ($row->channel ?? '');
            $photo = self::photo_for_post((int) ($row->post_id ?? 0), $channel);
            // P35: the same photo again, or one Instagram still refuses, would only fail again.
            if ($photo === '' || $photo === (string) ($row->image_url ?? '')
                || ($channel === 'instagram' && !self::fits_instagram($photo))) {
                $out['no_photo']++;
                continue;
            }
            $fingerprint = (string) ($row->fingerprint ?? '');
            if ($fingerprint !== '' && (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$q} WHERE fingerprint = %s AND id <> %d AND status <> 'failed'", $fingerprint, $id
            )) > 0) {
                $out['duplicate']++;
                continue;
            }
            // Codex #60: the direct and Publer API publishers read image_url as stored, without the
            // sgap_missing_photo filter RSS uses, so the photo is written on the row first.
            if ($wpdb->update($q, ['image_url' => esc_url_raw($photo)], ['id' => $id]) === false) {
                continue;
            }
            if (SGAP_Queue::retry($id)) {
                $out['revived'][] = $id;
                $done[] = $id;
            }
        }
        update_option(self::PHOTO_CURSOR, count($rows) < $limit ? 0 : $lowest, false);
        if ($out['revived']) {
            update_option(self::PHOTO_REVIVED, array_slice($done, -500), false);
        }
        return $out;
    }

    /** A media-library image's large size, '' when it is not an image. */
    private static function attachment_url(int $attachment): string {
        if ($attachment <= 0 || !function_exists('wp_get_attachment_image_url')) {
            return '';
        }
        return (string) (wp_get_attachment_image_url($attachment, 'large') ?: '');
    }

    /** An http(s) image file (jpg/jpeg/png/webp/gif) on this site's own domain, www or not. */
    public static function own_image(string $url): bool {
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return false;
        }
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        $home = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
        $strip = static fn(string $h): string => preg_replace('/^www\./', '', $h);
        if ($host === '' || $strip($host) !== $strip($home)) {
            return false;
        }
        $path = strtolower((string) wp_parse_url($url, PHP_URL_PATH));
        return (bool) preg_match('/\.(jpe?g|png|webp|gif)$/', $path);
    }

    /* ---- new posts and products ---- */

    public static function on_publish($new, $old, $post): void {
        if ($new !== 'publish' || $old === 'publish' || !in_array($post->post_type, ['post', 'product'], true)) {
            return;
        }
        if (SGAP_Settings::enabled('auto_indexnow')) {
            $url = (string) get_permalink($post->ID);
            if ($url !== '' && class_exists('SGAP_MCP_Tools') && method_exists('SGAP_MCP_Tools', 'indexnow_submit')) {
                SGAP_MCP_Tools::indexnow_submit(['urls' => [$url]]);
            }
        }
        if (!SGAP_Settings::enabled('autopilot_enabled')) {
            return;
        }
        $pending = (array) get_option('sgap_new_content', []);
        $pending[] = (int) $post->ID;
        update_option('sgap_new_content', array_values(array_unique($pending)), false);
        if (SGAP_Scheduler::next(self::NEW_CONTENT_CRON) === false) {
            SGAP_Scheduler::single(self::NEW_CONTENT_CRON, time() + 5 * MINUTE_IN_SECONDS);
        }
    }

    /** Writes social posts (and SEO meta when missing) for freshly published content. */
    public static function promote_new(): array {
        $ids = (array) get_option('sgap_new_content', []);
        delete_option('sgap_new_content');
        $report = ['sources' => 0, 'drafts' => 0, 'queued' => 0, 'errors' => [], 'seo' => 0];
        $channels = SGAP_Publer::channels();
        $batch = array_values(array_slice($ids, 0, 5));
        foreach ($batch as $i => $id) {
            $post = get_post((int) $id);
            if (!$post || $post->post_status !== 'publish' || get_post_meta($post->ID, SGAP_Generator::META, true)) {
                continue;
            }
            if (SGAP_Settings::enabled('auto_seo') && !get_post_meta($post->ID, 'rank_math_description', true)) {
                $seo = SGAP_Studio::optimize((int) $post->ID, true);
                $report['seo'] += is_wp_error($seo) ? 0 : 1;
            }
            // 7.115.1 (P42): a refused key or no credit stops here like the daily run (P31/P38) does.
            // Before, each new post sent one more call that was refused the same way. The pages that
            // were not reached go back on the list, so the next run picks them up once the key works.
            if ($channels && SGAP_Generator::write_for($post, $channels, SGAP_Settings::enabled('full_auto_enabled'), $report)) {
                $rest = array_merge([(int) $post->ID], array_slice($batch, $i + 1), (array) get_option('sgap_new_content', []));
                $rest = array_values(array_unique(array_map('intval', $rest)));
                update_option('sgap_new_content', $rest, false);
                // Action Scheduler reports the action that is running right now as `true` (1), so
                // only a run later than now counts as an existing retry (Codex P2 on #82).
                $next = SGAP_Scheduler::next(self::NEW_CONTENT_CRON);
                if ($next === false || $next <= time()) {
                    SGAP_Scheduler::single(self::NEW_CONTENT_CRON, time() + 6 * HOUR_IN_SECONDS);
                }
                $left = count($rest);
                $report['credit_stop'] = $left;
                $report['errors'][] = SGAP_Generator::stop_message((string) ($report['stop_reason'] ?? 'credit'), (string) $left);
                break;
            }
        }
        update_option('sgap_last_promote_new', ['at' => current_time('mysql')] + $report, false);
        return $report;
    }

    /* ---- weekly article ---- */

    /** Picks a topic the site does not cover yet and writes it as a draft (or publishes). */
    public static function weekly_article(): array {
        $per_week = (int) SGAP_Settings::get('articles_per_week', 0);
        if ($per_week < 1 || !SGAP_Settings::enabled('autopilot_enabled')) {
            return ['skipped' => 'articles_per_week is 0 or the autopilot is off'];
        }
        $done = [];
        // 7.92: Command Center's measured search phrases for this site come first.
        $from_cc = class_exists('SGAP_Keywords') ? SGAP_Keywords::next($per_week) : [];
        foreach ($from_cc as $item) {
            $notes = $item['related'] ? 'Related searches on the same topic, answer them inside this article: ' . implode('; ', $item['related']) . '.' : '';
            $topic = $item['title'] !== '' ? $item['title'] : $item['keyword'];
            $r = SGAP_Studio::write(['topic' => $topic, 'keyword' => $item['keyword'], 'type' => $item['type'], 'notes' => $notes]);
            $done[] = self::article_result($topic, $r, 'command-center');
            SGAP_Keywords::record($item, $r);
        }
        $missing = $per_week - count($from_cc);
        if ($missing > 0) {
            $titles = array_map(fn($p) => get_the_title($p), get_posts(['post_type' => 'post', 'post_status' => ['publish', 'draft', 'future'], 'posts_per_page' => 80, 'no_found_rows' => true]));
            $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['topics'], 'properties' => ['topics' => ['type' => 'array', 'items' => [
                'type' => 'object', 'additionalProperties' => false, 'required' => ['topic', 'keyword', 'type'],
                'properties' => ['topic' => ['type' => 'string'], 'keyword' => ['type' => 'string'], 'type' => ['type' => 'string', 'enum' => array_keys(SGAP_Studio::TYPES)]]
            ]]]];
            $ideas = SGAP_AI::json_call(
                SGAP_AI::system() . ' You plan SEO content for the blog.',
                "Suggest {$missing} new article or guide topics for " . SGAP_Site::intro() . " that people search for and the site does not cover yet. Write the topics in " . SGAP_Site::language() . ". "
                . "Prefer seasonal or evergreen searches with buying intent. Existing titles:\n- " . implode("\n- ", $titles),
                $schema, 4000
            );
            if (is_wp_error($ideas)) {
                if (!$done) {
                    return ['error' => $ideas->get_error_message()];
                }
                $done[] = ['topic' => '(AI topic ideas)', 'error' => $ideas->get_error_message(), 'source' => 'ai'];
            } else {
                foreach (array_slice((array) ($ideas['topics'] ?? []), 0, $missing) as $idea) {
                    $r = SGAP_Studio::write(['topic' => $idea['topic'] ?? '', 'keyword' => $idea['keyword'] ?? '', 'type' => $idea['type'] ?? 'article']);
                    $done[] = self::article_result((string) ($idea['topic'] ?? ''), $r, 'ai');
                }
            }
        }
        update_option('sgap_last_articles', ['at' => current_time('mysql'), 'articles' => $done], false);
        return ['articles' => $done];
    }

    /** Publishes when auto-publish is on and shapes one line of the run report. */
    private static function article_result(string $topic, &$r, string $source): array {
        if (!is_wp_error($r) && SGAP_Settings::enabled('auto_publish_articles')) {
            wp_publish_post($r['post_id']);
            $r['status'] = 'publish';
        }
        return is_wp_error($r)
            ? ['topic' => $topic, 'error' => $r->get_error_message(), 'source' => $source]
            : ['topic' => $topic, 'post_id' => $r['post_id'], 'status' => $r['status'], 'source' => $source];
    }

    /* ---- self-check and report ---- */

    /** Daily: retries failed posts once, checks the feed and the AI key, records problems. */
    /**
     * Problems with what the autopilot puts out: the latest AI run wrote nothing, or
     * queued posts wait for channels that are switched off. Part of health().
     * @return string[]
     */
    public static function output_problems(): array {
        $out = [];
        // A run that wrote nothing (no AI credit, a refused model) used to show up only as
        // an emptying queue days later.
        $last = get_option('sgap_last_generate');
        if (is_array($last) && (int) ($last['drafts'] ?? 0) === 0 && !empty($last['errors'])) {
            $first = (string) (is_array($last['errors']) ? reset($last['errors']) : $last['errors']);
            $out[] = 'The latest AI run (' . (string) ($last['at'] ?? '?') . ') wrote no drafts: ' . mb_substr($first, 0, 160);
        }
        if (is_array($last) && (int) ($last['rejected'] ?? 0) + (int) ($last['held'] ?? 0) > 0) {
            $out[] = 'The latest AI run (' . (string) ($last['at'] ?? '?') . '): the editor rejected ' . (int) ($last['rejected'] ?? 0)
                . ' posts and ' . (int) ($last['held'] ?? 0) . ' were held because no editor answered. Held posts are asked again every hour for '
                . SGAP_Editor::RETRY_DAYS . ' days; after that they wait for you under AI Drafts.';
        }
        $retry = get_option(SGAP_Editor::LAST_RETRY);
        if (is_array($retry) && (int) ($retry['still_held'] ?? 0) > 0) {
            $out[] = 'Editor asked again (' . (string) ($retry['at'] ?? '?') . '): ' . (int) ($retry['approved'] ?? 0) . ' approved, '
                . (int) ($retry['rejected'] ?? 0) . ' rejected, ' . (int) $retry['still_held'] . ' still without an answer.';
        }
        $parked = SGAP_Queue::parked();
        if ($parked) {
            $parts = [];
            foreach ($parked as $channel => $n) {
                $parts[] = "{$channel} {$n}";
            }
            $out[] = array_sum($parked) . ' queued posts wait for channels that are switched off (' . implode(', ', $parts) . '). Switch the channel on in Settings → Publer, or clear them on the Queue page.';
        }
        return $out;
    }

    public static function health(): array {
        global $wpdb;
        $problems = [];
        $q = $wpdb->prefix . 'sgap_queue';
        $revived = self::revive_photo_failures();
        if ($revived['revived']) {
            $problems[] = count($revived['revived']) . ' posts that failed for want of a photo now have one and are queued again.';
        }
        $failed = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$q} WHERE status = 'failed'");
        if ($failed > 0) {
            $problems[] = "{$failed} posts failed – see the Queue page for the reason.";
        }
        if (SGAP_RSS::enabled()) {
            foreach (SGAP_Publer::channels() as $channel) {
                $r = wp_remote_get(SGAP_RSS::url($channel), ['timeout' => 15]);
                if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200 || stripos((string) wp_remote_retrieve_header($r, 'content-type'), 'xml') === false) {
                    $problems[] = "The {$channel} feed does not answer as RSS.";
                }
            }
        }
        if (SGAP_Direct::only_mode()) {
            $waiting = SGAP_Direct::split()['publer'];
            if ($waiting) {
                $problems[] = 'Direct publishing needs account details or support for: ' . implode(', ', $waiting) . '. Their posts stay in the queue.';
            }
        }
        if (SGAP_AI::api_key() === '') {
            $problems[] = 'No AI key: nothing new is written.';
        } elseif ((int) wp_date('N') === 1) {
            $keys = SGAP_KeyCheck::run(); // weekly
            if (empty($keys['ai']['ok'])) {
                $problems[] = 'AI key: ' . $keys['ai']['message'];
            }
        }
        if (!SGAP_Settings::enabled('autopilot_enabled')) {
            $problems[] = 'The autopilot is off.';
        }
        $problems = array_merge($problems, self::output_problems());
        $lag = self::cron_lag();
        if ($lag >= 30) {
            $problems[] = self::cron_advice($lag);
        }
        $pending = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sgap_ai_drafts WHERE status = 'pending'");
        if (!SGAP_Settings::enabled('full_auto_enabled') && $pending >= 12) {
            $problems[] = "{$pending} drafts are waiting for approval – nothing goes out until you approve them (or switch on Full auto).";
        }
        if (class_exists('SGAP_CC') && ($cc = SGAP_CC::problem()) !== '') {
            $problems[] = $cc;
        }
        // The MCP credential is renewed by this plugin; a refused renewal is a
        // problem the owner has to act on, not something to discover by accident.
        if (class_exists('SGAP_MCP_Auth') && ($mcp = SGAP_MCP_Auth::problem()) !== '') {
            $problems[] = $mcp;
        }
        // A Pinterest token that expired, or a run the API refused, is a problem the
        // owner has to act on; silence would look like "no pins were seen this month".
        if (class_exists('SGAP_Pinterest') && ($pinterest = SGAP_Pinterest::problem()) !== '') {
            $problems[] = $pinterest;
        }
        if (class_exists('SGAP_Instagram') && ($instagram = SGAP_Instagram::problem()) !== '') {
            $problems[] = $instagram;
        }
        // A page that was connected but cannot be read looks exactly like a quiet week.
        if (class_exists('SGAP_Facebook') && ($facebook = SGAP_Facebook::problem()) !== '') {
            $problems[] = $facebook;
        }
        // The channel lines above describe the state right now. A failure that the next run
        // fixed is only in the log, and that is the one worth walking back to.
        if (class_exists('SGAP_Diagnostics') && ($logged = SGAP_Diagnostics::problem()) !== '') {
            $problems[] = $logged;
        }
        // P36: a fatal from any plugin, mu-plugin or theme breaks pages without telling anyone.
        if (class_exists('SGAP_PhpFatals') && ($fatal = SGAP_PhpFatals::problem()) !== '') {
            $problems[] = $fatal;
        }
        // 7.120.9: a filter outside the plugin refused /sgap/v1/tick for 3 days (16/12) without a word.
        if (class_exists('SGAP_PublicRoutes') && ($routes = SGAP_PublicRoutes::problem()) !== '') {
            $problems[] = $routes;
        }
        $rescue = SGAP_Rescue::status();
        if ($rescue['given_up'] > 0) {
            $problems[] = "{$rescue['given_up']} images on another server could not be copied.";
        }
        $result = ['at' => current_time('mysql'), 'problems' => $problems];
        update_option(self::HEALTH, $result, false);
        if (class_exists('SGAP_Alerts')) {
            SGAP_Alerts::after_health($result);
        }
        return $result;
    }

    /** Weekly e-mail to the admin: what went out, what worked, what needs you. */
    public static function weekly_report(): bool {
        if (!SGAP_Settings::enabled('weekly_report')) {
            return false;
        }
        global $wpdb;
        $since = wp_date('Y-m-d H:i:s', time() - WEEK_IN_SECONDS);
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT channel, SUM(event_type = 'publish') AS published, SUM(event_type = 'click') AS clicks
             FROM {$wpdb->prefix}sgap_events WHERE created_at >= %s GROUP BY channel ORDER BY clicks DESC", $since
        ));
        $pending = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sgap_ai_drafts WHERE status = 'pending'");
        $health = get_option(self::HEALTH);
        $lines = ['Steamgears Autopilot – the last 7 days', ''];
        if ($rows) {
            foreach ($rows as $r) {
                $lines[] = sprintf('%-10s %3d posts · %4d clicks', $r->channel, $r->published, $r->clicks);
            }
        } else {
            $lines[] = 'Nothing was published this week.';
        }
        $lines[] = '';
        $lines[] = "Drafts waiting for you: {$pending}";
        $articles = get_option('sgap_last_articles');
        if (is_array($articles) && !empty($articles['articles'])) {
            $lines[] = 'New articles: ' . implode(', ', array_map(fn($a) => $a['topic'] . (isset($a['error']) ? ' (failed)' : ''), $articles['articles']));
        }
        if (is_array($health) && $health['problems']) {
            $lines[] = '';
            $lines[] = 'Needs your attention:';
            foreach ($health['problems'] as $p) {
                $lines[] = '- ' . $p;
            }
        }
        $lines[] = '';
        $lines[] = 'Dashboard: ' . admin_url('admin.php?page=steamgears-autopilot');
        return wp_mail(get_option('admin_email'), 'Steamgears weekly: ' . (array_sum(array_map(fn($r) => (int) $r->clicks, $rows)) . ' clicks'), implode("\n", $lines));
    }

    /**
     * Minutes the 15-minute publisher is overdue (0 when on time). WP-Cron only runs when
     * WordPress handles a request; a full page cache plus quiet hours of traffic can stop it.
     */
    public static function cron_lag(): int {
        $next = SGAP_Scheduler::next(SGAP_Install::PUBLISH_CRON);
        if (!$next || (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON && $next > time() - 1800)) {
            return 0;
        }
        return max(0, (int) floor((time() - $next) / 60));
    }

    public static function cron_advice(int $lag): string {
        if (SGAP_Scheduler::backend() === 'action-scheduler') {
            return "Action Scheduler is {$lag} minutes behind, so posts are released late. Check the scheduled actions screen; from a shell, `wp action-scheduler run --group=sgap` runs the queue now.";
        }
        return "WP-Cron is {$lag} minutes behind, so posts are released late. Set up a free external cron that calls "
            . site_url('wp-cron.php') . ' every 5 minutes (e.g. cron-job.org or your host\'s cron), or add the feeds in Publer – its polling also keeps cron running.';
    }

    /** Dashboard card for the active scheduler and the publishing tick. Read-only: it never runs a job. */
    public static function scheduler_card(): void {
        $health = SGAP_Scheduler::health();
        $next = SGAP_Scheduler::next(SGAP_Install::PUBLISH_CRON);
        $lag = self::cron_lag();
        $using_as = $health['backend'] === 'action-scheduler';

        SGAP_UI::card_open('Scheduler', 'clock');
        echo '<p>' . SGAP_UI::pill($using_as ? 'Action Scheduler' : 'WP-Cron', $using_as ? 'ok' : 'brass');
        if ($using_as && $health['as_version'] !== '') {
            echo ' ' . SGAP_UI::pill('v' . $health['as_version']);
        }
        echo '</p>';

        if ($next === false) {
            echo '<p>' . SGAP_UI::pill('Publish tick not scheduled', 'bad') . '</p>'
                . '<p class="description">The publishing hook has no next run in the active scheduler.</p>';
        } else {
            echo '<p class="description">' . esc_html('Next publish tick: ' . wp_date('Y-m-d H:i:s', $next)) . '</p>';
            if ($lag >= 30) {
                echo '<p>' . SGAP_UI::pill(sprintf('Late by %d min', $lag), 'bad') . '</p>';
            } elseif ($lag > 0) {
                echo '<p>' . SGAP_UI::pill(sprintf('Overdue by %d min', $lag), 'warn') . '</p>';
            } else {
                echo '<p>' . SGAP_UI::pill('Publish tick scheduled', 'ok') . '</p>';
            }
        }

        $rows = SGAP_Scheduler::overview();
        if ($rows) {
            echo '<table class="sgap-table sgap-jobs"><thead><tr><th>Opgave</th><th>Næste kørsel</th><th>Tid tilbage</th><th>Forløbet</th></tr></thead><tbody>';
            foreach ($rows as $row) {
                $tone = $row['state'] === 'due' ? 'bad' : ($row['percent'] >= 100 ? 'warn' : 'ok');
                $when = $row['state'] === 'due' ? 'nu' : wp_date('Y-m-d H:i', $row['next']);
                echo '<tr><td>' . esc_html($row['label']) . '</td>'
                    . '<td>' . esc_html($when) . '</td>'
                    . '<td>' . esc_html($row['state'] === 'due' ? '0 s' : $row['eta']) . '</td>'
                    . '<td><span class="sgap-jobbar"><span class="sgap-jobfill ' . esc_attr($tone) . '" style="width:' . (int) $row['percent'] . '%"></span></span>'
                    . ' <span class="sgap-jobpct">' . (int) $row['percent'] . ' %</span>'
                    . ' <span class="sgap-jobhours">' . esc_html(number_format_i18n($row['hours'], 1) . ' t') . '</span></td></tr>';
            }
            echo '</tbody></table>'
                . '<p class="description">Forløbet er andelen af ventetiden til næste kørsel; tid tilbage er den samme ventetid som timer og minutter.</p>';
        }
        if (!$using_as && defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) {
            echo '<p class="description">DISABLE_WP_CRON is active; a host cron must call wp-cron.php.</p>';
        }
        SGAP_UI::card_close();
    }

    /** Dashboard card with the last self-check (plus a live cron check). */
    public static function health_card(): void {
        $h = get_option(self::HEALTH);
        $lag = self::cron_lag();
        if (!is_array($h)) {
            $h = ['at' => '–', 'problems' => []];
        }
        if ($lag >= 30) {
            array_unshift($h['problems'], self::cron_advice($lag));
        }
        if ($h['at'] === '–' && !$h['problems']) {
            return;
        }
        SGAP_UI::card_open('Self-check', 'heart');
        if (!$h['problems']) {
            echo '<p>' . SGAP_UI::pill('All good', 'ok') . ' <span class="description">' . esc_html('Checked ' . $h['at']) . '</span></p>';
        } else {
            echo '<ul class="sgap-problems">';
            foreach ($h['problems'] as $p) {
                echo '<li>' . SGAP_UI::pill('!', 'warn') . ' ' . esc_html($p) . '</li>';
            }
            echo '</ul><p class="description">' . esc_html('Checked ' . $h['at']) . '</p>';
        }
        if (class_exists('SGAP_CC') && ($cc = SGAP_CC::line()) !== '') {
            echo '<p>' . $cc . '</p>';
        }
        SGAP_UI::card_close();
    }
}

add_action('wp_abilities_api_init', function () {
    if (!function_exists('wp_register_ability')) {
        return;
    }
    $defs = [
        'rescue-images' => ['Copy external images to the media library',
            'Images loaded from another server (default steamgears.juno.page; Settings → Automation) are copied into the media library and every reference is rewritten (posts, pages, products, templates, CSS, meta). dry_run=true only reports what is left. Runs hourly by itself too.',
            ['dry_run' => ['type' => 'boolean', 'default' => false], 'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 30, 'default' => 10]],
            fn($i) => !empty($i['dry_run']) ? SGAP_Rescue::status() : SGAP_Rescue::step((int) ($i['limit'] ?? 10)) + SGAP_Rescue::status()],
        'self-check' => ['Run the self-check',
            'Runs the daily self-check now: feeds answer as RSS, the MWAPI key works, autopilot on, drafts piling up, failed posts, images on other servers. Returns the problems found.',
            [], fn($i) => SGAP_Auto::health()],
        'write-weekly-articles' => ['Write this week\'s articles now',
            'Plans new SEO topics the site does not cover yet and writes them (Settings → Automation → articles per week; drafts unless auto-publish is on). Takes a few minutes per article.',
            [], fn($i) => SGAP_Auto::weekly_article()]
    ];
    foreach ($defs as $name => [$label, $description, $props, $cb]) {
        $args = [
            'label' => $label, 'description' => $description, 'category' => SGAP_Abilities::CATEGORY,
            'output_schema' => ['type' => 'object'], 'execute_callback' => static fn($input = null) => call_user_func($cb, $input),
            'permission_callback' => [SGAP_Abilities::class, 'can_manage'], 'meta' => SGAP_Abilities::meta(false, false, false)
        ];
        if ($props) {
            $args['input_schema'] = SGAP_Abilities::object($props);
        }
        wp_register_ability(SGAP_Abilities::CATEGORY . '/' . $name, $args);
    }
});
