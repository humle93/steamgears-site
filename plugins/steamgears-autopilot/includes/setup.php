<?php
/**
 * Setup wizard, the tabbed Settings page and the "Get started" checklist.
 * Patterns from WPForms/Rank Math onboarding: one decision per step,
 * choice cards and switches, an inline key test, and a checklist that lets you
 * finish later. Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_Setup {
    const STATE = 'sgap_setup_state';

    /** Friendly labels for setting keys. */
    const LABELS = [
        'youtube_client_id' => 'YouTube Client ID', 'youtube_client_secret' => 'YouTube Client Secret',
        'youtube_refresh_token' => 'YouTube Refresh Token', 'youtube_privacy' => 'Playlist visibility',
        'youtube_direct' => 'Publish directly to YouTube',
        'autopilot_enabled' => 'Autopilot', 'full_auto_enabled' => 'Full auto (skip approval)', 'channels' => 'Channels',
        'posts_per_day' => 'Pages to promote per day',
        'mwapi_api_key' => 'MWAPI key', 'openrouter_api_key' => 'OpenRouter key (free models)', 'ai_text_provider' => 'Text AI', 'mwapi_model' => 'MWAPI text model', 'mwapi_image_model' => 'MWAPI image model',
        'content_language' => 'Article language (empty: the site language)', 'site_about' => 'What the site is about', 'site_voice' => 'Tone of voice',
        'serpapi_key' => 'SerpApi key (keyword research)', 'publish_mode' => 'Publishing method', 'publer_api_key' => 'Publer API key',
        'publer_workspace_id' => 'Publer workspace', 'publer_pinterest_board' => 'Pinterest board ID', 'daily_cap' => 'Max posts per day',
        'batch_size' => 'Posts per 15-minute run', 'quiet_start' => 'Quiet from', 'quiet_end' => 'Quiet until', 'labor_rate' => 'Your hourly rate',
        'monthly_budget' => 'Monthly budget', 'target_roi' => 'Target ROI %', 'winner_min_clicks' => 'Winner after clicks', 'loser_min_clicks' => 'Loser after clicks',
        'repost_cooldown_days' => 'Days before a page is promoted again', 'repost_max' => 'Max reposts',
        'evergreen_enabled' => 'Recycle evergreen pages', 'evergreen_after_days' => 'Days between two shares', 'evergreen_max_shares' => 'Default shares per page', 'evergreen_batch' => 'Pages recycled per day',
        'auto_seo' => 'SEO meta for new posts', 'articles_per_week' => 'SEO articles per week',
        'auto_publish_articles' => 'Publish weekly articles automatically', 'weekly_report' => 'Weekly e-mail report', 'rescue_hosts' => 'Copy images from these servers',
        'mcp_client_id' => 'MCP client ID', 'mcp_refresh_token' => 'MCP refresh token',
        'telegram_bot_token' => 'Bot token', 'bluesky_app_password' => 'App password', 'mastodon_token' => 'Access token',
        'pinterest_client_id' => 'Pinterest App ID', 'pinterest_client_secret' => 'Pinterest app secret',
        'pinterest_access_token' => 'Pinterest access token', 'pinterest_refresh_token' => 'Pinterest refresh token',
        'instagram_user_id' => 'Instagram account ID', 'instagram_graph_host' => 'Graph host',
        'instagram_access_token' => 'Instagram access token',
        'facebook_access_token' => 'Facebook page token',
        'facebook_page_id' => 'Facebook page id',
        'forum_enabled' => 'Forum', 'forum_slug' => 'Forum address', 'forum_topics_per_page' => 'Threads per page', 'forum_intro' => 'Forum intro',
        'reddit_enabled' => 'Reddit', 'reddit_auto_share' => 'Share new threads automatically', 'reddit_default_sub' => 'Default subreddit',
        'reddit_radar_subs' => 'Radar subreddits', 'reddit_keywords' => 'Radar keywords', 'reddit_daily_cap' => 'Reddit posts per day',
        'reddit_min_words' => 'Words before a thread is shared', 'reddit_min_interval' => 'Minutes between two posts',
        'reddit_client_id' => 'Reddit app id', 'reddit_client_secret' => 'Reddit app secret', 'reddit_username' => 'Reddit username',
        'reddit_password' => 'Reddit password', 'reddit_refresh_token' => 'Reddit refresh token',
        'threads_user_id' => 'Threads user ID', 'threads_access_token' => 'Threads access token', 'threads_direct' => 'Publish Threads directly',
        'twitter_username' => 'X / Twitter username', 'twitter_access_token' => 'X / Twitter access token', 'twitter_direct' => 'Publish X / Twitter directly',
        'linkedin_author_urn' => 'LinkedIn author URN / ID', 'linkedin_access_token' => 'LinkedIn access token', 'linkedin_direct' => 'Publish LinkedIn directly',
        'social_card_fallback' => 'Generate local social cards when a post has no image',
        'default_social_image' => 'Default fallback social image URL',
        'auto_indexnow' => 'Ping IndexNow automatically on publish'
    ];

    /**
     * Settings page tabs: id => [label, icon, keys].
     *
     * 7.119.0: the switches come first (Basics), then Keys, then Schedule — the three things the
     * owner changes. The keys tab owns every secret (SGAP_Settings::SECRET_KEYS); the other tabs
     * carry settings only. settings_page() strips a secret from any other panel as a guard, so a
     * key added to the wrong tab later still shows up in exactly one place. The Economics tab is
     * gone with the shop: labor_rate, monthly_budget and target_roi keep their stored values (the
     * /snapshot contract reads monthly_budget) but have no field, and the repost thresholds moved
     * to Evergreen.
     */
    const TABS = [
        'basics' => ['Basics', 'admin-home', ['autopilot_enabled', 'full_auto_enabled', 'channels', 'posts_per_day']],
        'keys' => ['Keys', 'lock', ['youtube_client_secret', 'youtube_refresh_token', 'publer_api_key', 'mwapi_api_key', 'openrouter_api_key', 'serpapi_key', 'telegram_bot_token', 'bluesky_app_password', 'mastodon_token', 'mcp_refresh_token', 'pinterest_access_token', 'pinterest_refresh_token', 'pinterest_client_secret', 'instagram_access_token', 'facebook_access_token', 'reddit_client_secret', 'reddit_password', 'reddit_refresh_token', 'threads_access_token', 'twitter_access_token', 'linkedin_access_token']],
        'schedule' => ['Schedule & limits', 'clock', ['quiet_start', 'quiet_end', 'blackout_ranges', 'daily_cap', 'batch_size', 'repost_cooldown_days']],
        'ai' => ['AI', 'superhero-alt', ['ai_profile', 'ai_text_provider', 'mwapi_model', 'mwapi_image_model', 'site_about', 'site_voice', 'content_language']],
        'publishing' => ['Publishing', 'megaphone', ['youtube_privacy', 'youtube_direct', 'publish_mode', 'publer_workspace_id', 'publer_pinterest_board', 'pinterest_client_id', 'instagram_user_id', 'instagram_graph_host', 'facebook_page_id', 'facebook_graph_version', 'facebook_direct', 'instagram_direct', 'pinterest_direct', 'pinterest_board_id', 'threads_user_id', 'threads_direct', 'twitter_username', 'twitter_direct', 'linkedin_author_urn', 'linkedin_direct', 'bluesky_handle', 'mastodon_instance', 'mastodon_limit', 'telegram_chat_id', 'social_card_fallback', 'default_social_image', 'quality_gate', 'banned_words', 'dupe_days']],
        'evergreen' => ['Evergreen', 'update', ['evergreen_enabled', 'evergreen_after_days', 'evergreen_max_shares', 'evergreen_batch', 'winner_min_clicks', 'loser_min_clicks', 'repost_max']],
        'automation' => ['Automation', 'update-alt', ['auto_seo', 'auto_indexnow', 'articles_per_week', 'auto_publish_articles', 'weekly_report', 'rescue_hosts']],
        'mcp' => ['MCP access', 'admin-links', ['mcp_client_id']],
        'forum' => ['Forum & Reddit', 'admin-comments', ['forum_enabled', 'forum_slug', 'forum_topics_per_page', 'forum_intro',
            'reddit_enabled', 'reddit_auto_share', 'reddit_default_sub', 'reddit_radar_subs', 'reddit_keywords',
            'reddit_daily_cap', 'reddit_min_words', 'reddit_min_interval', 'reddit_client_id', 'reddit_username']]
    ];

    /**
     * One line per tab: what the tab decides. Every tab has a heading of its own, so a tab is
     * never a stack of unnamed fields — the keys tab speaks for itself and is therefore absent.
     */
    const TAB_HINTS = [
        'basics' => 'What the autopilot may do on its own, where it posts, and how many pages it promotes a day.',
        'schedule' => 'When posts are released, how many per day, and the days when nothing goes out at all.',
        'ai' => 'Which MWAPI model writes the posts and the articles, how the assistant behaves, and the language it writes in.',
        'publishing' => 'How posts leave the site, which accounts they go to, and what the quality gate refuses.',
        'evergreen' => 'Pages worth sharing more than once: how long between two shares, how many each page gets, and the click counts that make a post a winner or a loser.',
        'automation' => 'What runs by itself: SEO meta on new posts, weekly articles and the image rescue.',
        'mcp' => 'The client id the site uses when it renews its own MCP token.',
        'forum' => 'A forum for the questions the site answers in public, and the Reddit account that gives the threads readers.'
    ];

    const CHANNEL_LABELS = [
        'youtube' => 'YouTube',
        'facebook' => 'Facebook', 'instagram' => 'Instagram', 'pinterest' => 'Pinterest', 'linkedin' => 'LinkedIn', 'twitter' => 'X / Twitter',
        'threads' => 'Threads', 'bluesky' => 'Bluesky', 'mastodon' => 'Mastodon', 'telegram' => 'Telegram', 'google' => 'Google Business'
    ];

    public static function init(): void {
        add_action('admin_menu', [__CLASS__, 'menu'], 19);
        add_action('admin_post_sgap_mwapi_models', [__CLASS__, 'reload_mwapi_models']);
        add_action('wp_ajax_sgap_setup_save', [__CLASS__, 'ajax_save']);
        add_action('wp_ajax_sgap_setup_test', [__CLASS__, 'ajax_test']);
    }

    public static function menu(): void {
        add_submenu_page('steamgears-autopilot', 'Setup', self::complete() ? 'Setup' : 'Setup <span class="awaiting-mod">!</span>', 'manage_options', 'sgap-setup', [__CLASS__, 'wizard'], 0);
    }

    public static function state(): array {
        $s = get_option(self::STATE);
        return is_array($s) ? $s + ['feeds_done' => [], 'finished' => false] : ['feeds_done' => [], 'finished' => false];
    }

    /* ---- checklist ---- */

    /** id => [done, title, how, link]. */
    public static function checklist(): array {
        global $wpdb;
        $keys = get_option(SGAP_KeyCheck::RESULT);
        $ai_ok = is_array($keys) && !empty($keys['ai']['ok']);
        $channels = SGAP_Publer::channels();
        $state = self::state();
        $direct = SGAP_Direct::only_mode();
        $feeds_ok = $direct ? SGAP_Direct::publer_free() : (SGAP_RSS::enabled() ? ($channels && !array_diff($channels, (array) $state['feeds_done'])) : SGAP_Publer::configured());
        $drafts = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sgap_ai_drafts");
        $published = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sgap_queue WHERE status = 'published'");
        $setup = admin_url('admin.php?page=sgap-setup');
        return [
            'ai' => [$ai_ok, 'Connect the AI', 'Add your MWAPI key, pick a model and test it.', $setup . '#step-ai'],
            'channels' => [(bool) $channels, 'Choose your channels', 'Where should posts go?', $setup . '#step-channels'],
            'publer' => [$feeds_ok, $direct ? 'Add social account details' : (SGAP_RSS::enabled() ? 'Add the feeds in Publer' : 'Connect Publer'), $direct ? 'Add an account and publishing permissions for every selected channel.' : (SGAP_RSS::enabled() ? 'One RSS feed per channel, set to Auto-post.' : 'Publer API key and workspace.'), $setup . '#step-publer'],
            'autopilot' => [SGAP_Settings::enabled('autopilot_enabled'), 'Switch the autopilot on', 'Daily writing and publishing.', $setup . '#step-schedule'],
            'drafts' => [$drafts > 0, 'Generate your first posts', 'Let the AI write drafts for your pages.', admin_url('admin.php?page=sgap-system')],
            'published' => [$published > 0, 'Approve and publish one', 'Approve a draft and release the queue.', admin_url('admin.php?page=sgap-ai')]
        ];
    }

    public static function complete(): bool {
        foreach (self::checklist() as [$done]) {
            if (!$done) {
                return false;
            }
        }
        return true;
    }

    /** Dashboard card; hidden once everything is done. */
    public static function checklist_card(): void {
        $items = self::checklist();
        $done = count(array_filter($items, fn($i) => $i[0]));
        if ($done === count($items)) {
            return;
        }
        echo '<div class="sgap-card sgap-checklist"><div class="sgap-check-head"><h2><span class="dashicons dashicons-flag"></span>Get started</h2><span class="sgap-pill brass">'
            . esc_html("{$done} of " . count($items) . ' done') . '</span></div>'
            . '<div class="sgap-bar"><span style="width:' . (int) round(100 * $done / count($items)) . '%"></span></div><ol class="sgap-steps">';
        foreach ($items as [$ok, $title, $how, $link]) {
            echo '<li class="' . ($ok ? 'done' : '') . '"><span class="sgap-dot">' . ($ok ? '✓' : '') . '</span><div><strong>' . esc_html($title) . '</strong><span>' . esc_html($how) . '</span></div>'
                . ($ok ? '' : '<a class="button button-small" href="' . esc_url($link) . '">Start</a>') . '</li>';
        }
        echo '</ol></div>';
    }

    /* ---- ajax ---- */

    private static function guard(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Forbidden', 403);
        }
        check_ajax_referer('sgap_setup', 'nonce');
    }

    public static function ajax_save(): void {
        self::guard();
        $settings = isset($_POST['settings']) && is_array($_POST['settings']) ? wp_unslash($_POST['settings']) : [];
        $state = self::state();
        if (isset($_POST['feeds_done'])) {
            $state['feeds_done'] = array_values(array_intersect(SGAP_Publer::CHANNELS, array_map('sanitize_key', (array) wp_unslash($_POST['feeds_done']))));
        }
        if (!empty($_POST['finish'])) {
            $state['finished'] = true;
        }
        update_option(self::STATE, $state, false);
        // Empty secret fields mean "keep what is saved".
        foreach (SGAP_Settings::SECRET_KEYS as $secret) {
            if (array_key_exists($secret, $settings) && trim((string) $settings[$secret]) === '') {
                unset($settings[$secret]);
            }
        }
        $result = $settings ? SGAP_AdminTools::update_settings(['settings' => $settings]) : ['changed' => []];
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        delete_transient('sgap_dashboard_stats');
        $done = 0;
        foreach (self::checklist() as [$ok]) {
            $done += $ok ? 1 : 0;
        }
        wp_send_json_success(['changed' => $result['changed'], 'done' => $done]);
    }

    public static function ajax_test(): void {
        self::guard();
        $r = SGAP_KeyCheck::run();
        wp_send_json_success(['ai' => $r['ai'], 'publer' => $r['publer']]);
    }

    /* ---- fields ---- */

    public static function switch_field(string $name, bool $on, string $label = ''): string {
        return '<label class="sgap-switch"><input type="hidden" name="' . esc_attr($name) . '" value="no"><input type="checkbox" name="' . esc_attr($name) . '" value="yes"' . checked($on, true, false) . '>'
            . '<span class="sgap-slider" aria-hidden="true"></span>' . ($label !== '' ? '<span class="sgap-switch-label">' . esc_html($label) . '</span>' : '') . '</label>';
    }

    public static function channels_field(string $name): string {
        $current = SGAP_Publer::channels();
        $html = '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr(implode(',', $current)) . '" class="sgap-channels-value"><div class="sgap-channel-grid">';
        foreach (self::CHANNEL_LABELS as $key => $label) {
            $html .= '<label class="sgap-channel-card' . (in_array($key, $current, true) ? ' on' : '') . '"><input type="checkbox" value="' . esc_attr($key) . '"' . checked(in_array($key, $current, true), true, false) . '>'
                . '<span class="dashicons dashicons-' . esc_attr(SGAP_UI::ICONS[$key] ?? 'share') . '"></span><span>' . esc_html($label) . '</span>'
                . (in_array($key, SGAP_Publer::NEEDS_PHOTO, true) ? '<small>needs a photo</small>' : '') . '</label>';
        }
        return $html . '</div>';
    }

    public static function hour_field(string $name, int $value): string {
        $html = '<select name="' . esc_attr($name) . '">';
        for ($h = 0; $h < 24; $h++) {
            $html .= '<option value="' . $h . '"' . selected($value, $h, false) . '>' . sprintf('%02d:00', $h) . '</option>';
        }
        return $html . '</select>';
    }

    /**
     * The model dropdown: only what MWAPI lists right now can be picked, so a retired or
     * guessed model name can no longer be saved. Without a list the field stays free text, so an
     * unreachable endpoint never blocks the rest of the form.
     */
    public static function model_field(string $name, string $key = 'mwapi_model'): string {
        $id = 'sgap_' . $key;
        $current = trim((string) SGAP_Settings::get($key));
        $models = SGAP_AI::catalog();
        $reload = add_query_arg('_wpnonce', wp_create_nonce('sgap_mwapi_models'), admin_url('admin-post.php?action=sgap_mwapi_models'));
        $refresh = '<p><a class="button" href="' . esc_url($reload) . '">Indlæs modeller</a></p>';
        $html = '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" class="sgap-model">'
            . '<option value=""' . selected($current, '', false) . '>Vælg en model</option>';
        if ($current !== '' && !in_array($current, $models, true)) {
            // Never hide what is saved: the owner has to see that it is gone.
            $html .= '<option value="' . esc_attr($current) . '" selected>' . esc_html($current) . ' (ikke i kataloget)</option>';
        }
        foreach (self::group_models($models) as $vendor => $ids) {
            $html .= '<optgroup label="' . esc_attr($vendor) . '">';
            foreach ($ids as $model) {
                $html .= '<option value="' . esc_attr($model) . '"' . selected($current, $model, false) . '>' . esc_html($model) . '</option>';
            }
            $html .= '</optgroup>';
        }
        return $html . '</select><p class="sgap-hint">' . count($models)
            . ' modeller fra MWAPI</p>' . ($key === 'mwapi_model' ? $refresh : '');
    }

    public static function reload_mwapi_models(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Adgang nægtet.', '', ['response' => 403]);
        }
        check_admin_referer('sgap_mwapi_models');
        $models = SGAP_MWAPI::catalog(true);
        $url = add_query_arg('sgap_models', count($models), admin_url('admin.php?page=sgap-settings'));
        wp_safe_redirect($url . '#ai');
        exit;
    }

    /** Model ids by their vendor prefix, so hundreds of ids stay navigable in one dropdown. */
    public static function group_models(array $models): array {
        $groups = [];
        foreach ($models as $model) {
            $vendor = strpos($model, '/') !== false ? (string) strstr($model, '/', true) : 'other';
            $groups[$vendor][] = $model;
        }
        ksort($groups);
        return $groups;
    }

    /** One settings field, named for options.php (sgap_<key>) or for the wizard (settings[<key>]). */
    public static function field(string $key, bool $wizard = false): string {
        $name = $wizard ? "settings[{$key}]" : 'sgap_' . $key;
        $id = 'sgap_' . $key;
        if (in_array($key, SGAP_Settings::BOOL_KEYS, true)) {
            return self::switch_field($name, SGAP_Settings::enabled($key));
        }
        if ($key === 'channels') {
            return self::channels_field($name);
        }
        if (in_array($key, SGAP_Settings::HOUR_KEYS, true)) {
            return self::hour_field($name, (int) SGAP_Settings::get($key));
        }
        if (isset(SGAP_Settings::CHOICE_KEYS[$key])) {
            $current = (string) SGAP_Settings::get($key);
            $html = '<div class="sgap-choice-row">';
            foreach (SGAP_Settings::CHOICE_KEYS[$key] as $value => $label) {
                $html .= '<label class="sgap-choice' . ($current === (string) $value ? ' on' : '') . '"><input type="radio" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"' . checked($current, (string) $value, false) . '><span>' . esc_html($label) . '</span></label>';
            }
            return $html . '</div>';
        }
        if (in_array($key, SGAP_Settings::SECRET_KEYS, true)) {
            if ($const = SGAP_Settings::constant_name($key)) {
                return '<em>Set in wp-config.php (<code>' . esc_html($const) . '</code>)</em>';
            }
            $saved = get_option('sgap_' . $key, '') !== '';
            $html = '<div class="sgap-secret"><input type="password" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="" autocomplete="new-password" placeholder="' . esc_attr($saved ? '•••••••• saved – leave empty to keep' : 'Paste the key') . '">'
                . ($saved ? '<span class="sgap-pill ok">Saved</span>' : '') . '</div>';
            if ($saved && !$wizard) {
                $html .= '<label class="sgap-clear"><input type="checkbox" name="sgap_clear[' . esc_attr($key) . ']" value="1"> Remove saved key</label>';
            }
            return $html;
        }
        if (in_array($key, ['mwapi_model', 'mwapi_image_model'], true)) {
            return self::model_field($name, $key);
        }
        if (in_array($key, SGAP_Settings::TEXTAREA_KEYS, true)) {
            return '<textarea id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" rows="4" class="sgap-text" spellcheck="false">' . esc_textarea((string) SGAP_Settings::get($key)) . '</textarea>';
        }
        $number = in_array($key, SGAP_Settings::INT_KEYS, true);
        return '<input type="' . ($number ? 'number' : 'text') . '" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr((string) SGAP_Settings::get($key)) . '"'
            . ($number ? ' min="0" class="sgap-num"' : ' class="sgap-text"') . '>';
    }

    private static function row(string $key, bool $wizard = false): string {
        $label = self::LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key));
        $help = SGAP_Settings::HELP[$key] ?? '';
        return '<div class="sgap-field"><div class="sgap-field-label"><label for="sgap_' . esc_attr($key) . '">' . esc_html($label) . '</label>'
            . ($help !== '' ? '<p>' . esc_html($help) . '</p>' : '') . '</div><div class="sgap-field-input">' . self::field($key, $wizard) . '</div></div>';
    }

    /* ---- Settings page ---- */

    public static function settings_page(): void {
        SGAP_Admin::open('Settings', 'Everything in one place. New here? Use the setup guide instead.');
        if (isset($_GET['sgap_models'])) {
            $count = absint($_GET['sgap_models']);
            echo '<div class="notice ' . ($count ? 'notice-success' : 'notice-warning') . '"><p>'
                . esc_html($count ? sprintf('%d MWAPI-modeller indlæst.', $count) : 'Ingen modeller indlæst. Kontrollér MWAPI-nøglen under Keys.')
                . '</p></div>';
        }
        if (isset($_GET['settings-updated'])) {
            echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
        }
        echo '<form method="post" action="options.php" class="sgap-settings">';
        settings_fields('sgap_settings');
        echo '<div class="sgap-tabs" role="tablist">';
        $first = true;
        foreach (self::TABS as $id => [$label, $icon]) {
            echo '<button type="button" role="tab" id="sgap-tab-' . esc_attr($id) . '" aria-controls="sgap-panel-' . esc_attr($id) . '" aria-selected="' . ($first ? 'true' : 'false') . '" tabindex="' . ($first ? '0' : '-1') . '" class="sgap-tab' . ($first ? ' on' : '') . '" data-tab="' . esc_attr($id) . '"><span class="dashicons dashicons-' . esc_attr($icon) . '" aria-hidden="true"></span>' . esc_html($label) . '</button>';
            $first = false;
        }
        echo '<a class="sgap-tab sgap-tab-link" href="' . esc_url(admin_url('admin.php?page=sgap-setup')) . '"><span class="dashicons dashicons-welcome-learn-more"></span>Setup guide</a></div>';
        $first = true;
        foreach (self::TABS as $id => $tab) {
            $keys = (array) $tab[2];
            echo '<div role="tabpanel" id="sgap-panel-' . esc_attr($id) . '" aria-labelledby="sgap-tab-' . esc_attr($id) . '" class="sgap-card sgap-panel' . ($id === 'keys' ? ' sgap-panel--keys' : '') . '" data-panel="' . esc_attr($id) . '"' . ($first ? '' : ' hidden') . '>';
            if ($id === 'keys') {
                SGAP_Keys::panel();
            } else {
                // Every tab opens with the question it answers, so the fields below have a place.
                echo '<div class="sgap-panel-head"><h2><span class="dashicons dashicons-' . esc_attr($tab[1]) . '"></span>' . esc_html($tab[0]) . '</h2>'
                    . (isset(self::TAB_HINTS[$id]) ? '<p class="sgap-section-hint">' . esc_html(self::TAB_HINTS[$id]) . '</p>' : '') . '</div>';
                // A secret belongs on the keys tab and nowhere else, even if it is listed here by mistake.
                if ($id === 'publishing') {
                    echo SGAP_Direct::connections_panel();
                }
                foreach (array_diff($keys, SGAP_Settings::SECRET_KEYS) as $key) {
                    echo self::row($key);
                }
            }
            echo '</div>';
            $first = false;
        }
        // Registered settings not on a tab keep their values (options.php only saves fields it receives).
        echo '<div class="sgap-savebar"><span class="sgap-dirty" hidden>Unsaved changes</span><span class="description">Every tab is saved at once.</span>';
        submit_button('Save settings', 'primary', 'submit', false);
        echo '</div></form>';
        // Markeringen af ugemte aendringer ligger i assets/pages/setup.js.
        SGAP_Assets::page_script('setup', 'SGAP_SETUP', ['ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('sgap_setup')]);
        SGAP_Admin::close();
    }

    /* ---- Wizard ---- */

    public static function wizard(): void {
        SGAP_Admin::open('Setup guide', 'Five short steps. Everything can be changed later under Settings.');
        $state = self::state();
        $keys = get_option(SGAP_KeyCheck::RESULT);
        $steps = [
            'ai' => ['Connect the AI', 'superhero-alt'],
            'channels' => ['Channels', 'share'],
            'publer' => ['Publishing', 'megaphone'],
            'schedule' => ['Schedule', 'clock'],
            'extras' => ['Extras', 'admin-plugins'],
            'done' => ['Done', 'yes-alt']
        ];
        echo '<div class="sgap-wizard"><ol class="sgap-rail">';
        $n = 1;
        foreach ($steps as $id => [$label, $icon]) {
            echo '<li data-step="' . esc_attr($id) . '"><span class="sgap-num">' . $n++ . '</span><span>' . esc_html($label) . '</span></li>';
        }
        echo '</ol><div class="sgap-wizard-body">';

        // 1 AI
        $ai_saved = trim((string) SGAP_Settings::get('mwapi_api_key', '')) !== '' || SGAP_Settings::constant_name('mwapi_api_key');
        echo '<form class="sgap-card sgap-step" data-step="ai"><h2>Connect MWAPI</h2>'
            . '<p class="sgap-sub">MWAPI is the one AI provider. It writes your social posts, your articles and the answers in the chat.</p>'
            . '<div class="sgap-choice-row sgap-big"><label class="sgap-choice on"><span><strong>MWAPI</strong>'
            . '<small>One key in front of hundreds of models from many providers, on one bill. Pick the model after saving.</small></span></label></div>'
            . ($ai_saved
                ? '<div class="sgap-connected">' . SGAP_UI::pill('Key saved', 'ok') . ' <span>Change it under <a href="'
                    . esc_url(admin_url('admin.php?page=sgap-settings#keys')) . '">Settings → Keys</a> — that is the only place keys are pasted.</span></div>'
                : self::row('mwapi_api_key', true))
            . '<details class="sgap-more"><summary>Model (required)</summary>' . self::row('mwapi_model', true) . '</details>'
            . '<div class="sgap-test-result">' . (is_array($keys) && isset($keys['ai']) ? SGAP_UI::pill('AI ' . ($keys['ai']['ok'] ? '✓' : '✗'), $keys['ai']['ok'] ? 'ok' : 'bad') . ' <span>' . esc_html($keys['ai']['message']) . '</span>' : '') . '</div>'
            . '<div class="sgap-step-nav"><span></span><button class="button button-primary" data-next>Save, test &amp; continue</button></div></form>';

        // 2 Channels
        echo '<form class="sgap-card sgap-step" data-step="channels" hidden><h2>Where should your posts go?</h2><p class="sgap-sub">Pick the networks you use. Instagram and Pinterest need a photo on each post: a queued post without one uses the page\'s featured image.</p>'
            . self::channels_field('settings[channels]')
            . '<div class="sgap-step-nav"><button type="button" class="button" data-back>Back</button><button class="button button-primary" data-next>Continue</button></div></form>';

        // 3 Publishing: existing sites keep their current method until it is changed.
        $mode = (string) SGAP_Settings::get('publish_mode', 'rss');
        echo '<form class="sgap-card sgap-step" data-step="publer" hidden><h2>How should posts be published?</h2><div class="sgap-choice-row sgap-big">'
            . '<label class="sgap-choice' . ($mode === 'direct' ? ' on' : '') . '"><input type="radio" name="settings[publish_mode]" value="direct"' . checked($mode, 'direct', false) . '><span><strong>Direct from this site</strong><small>Connect each account; its posts stay in the queue until account details are saved.</small></span></label>'
            . '<label class="sgap-choice' . ($mode === 'rss' ? ' on' : '') . '"><input type="radio" name="settings[publish_mode]" value="rss"' . checked($mode, 'rss', false) . '><span><strong>RSS feeds</strong><small>Publer Professional. One feed per channel that Publer auto-posts from.</small></span></label>'
            . '<label class="sgap-choice' . ($mode === 'api' ? ' on' : '') . '"><input type="radio" name="settings[publish_mode]" value="api"' . checked($mode, 'api', false) . '><span><strong>Publer API</strong><small>Publer Business. Posts are sent straight to Publer.</small></span></label></div>'
            . '<div class="sgap-mode" data-mode="rss"><ol class="sgap-howto"><li>Open Publer → <em>Explore → RSS Feeds → Add feed</em>.</li><li>Paste a feed below, open its <em>Settings</em>, turn on <strong>Auto-post</strong> and pick the account.</li><li>Tick it here when done.</li></ol><div class="sgap-feedlist">';
        foreach (SGAP_Publer::CHANNELS as $channel) {
            $url = SGAP_RSS::url($channel);
            echo '<div class="sgap-feed" data-channel="' . esc_attr($channel) . '">' . SGAP_UI::channel($channel) . '<code>' . esc_html($url) . '</code>'
                . '<button type="button" class="button button-small sgap-copy" data-url="' . esc_attr($url) . '"><span class="dashicons dashicons-admin-page"></span>Copy</button>'
                . '<label class="sgap-done-box"><input type="checkbox" name="feeds_done[]" value="' . esc_attr($channel) . '"' . checked(in_array($channel, (array) $state['feeds_done'], true), true, false) . '> Added</label></div>';
        }
        echo '</div><p><a class="button" href="https://app.publer.com/" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span>Open Publer</a></p></div>'
            . '<div class="sgap-mode" data-mode="api" hidden>' . self::row('publer_api_key', true) . self::row('publer_workspace_id', true) . self::row('publer_pinterest_board', true) . '</div>'
            . '<div class="sgap-mode" data-mode="direct" hidden>' . SGAP_Direct::connections_panel() . '</div>'
            . '<div class="sgap-step-nav"><button type="button" class="button" data-back>Back</button><button class="button button-primary" data-next>Continue</button></div></form>';

        // 4 Schedule
        echo '<form class="sgap-card sgap-step" data-step="schedule" hidden><h2>When and how much?</h2>'
            . self::row('autopilot_enabled', true) . self::row('full_auto_enabled', true) . self::row('posts_per_day', true) . self::row('daily_cap', true)
            . '<div class="sgap-field"><div class="sgap-field-label"><label>Quiet hours</label><p>Nothing is released in this window (site time).</p></div><div class="sgap-field-input sgap-inline">'
            . self::hour_field('settings[quiet_start]', (int) SGAP_Settings::get('quiet_start', 23)) . '<span>to</span>' . self::hour_field('settings[quiet_end]', (int) SGAP_Settings::get('quiet_end', 7)) . '</div></div>'
            . '<div class="sgap-step-nav"><button type="button" class="button" data-back>Back</button><button class="button button-primary" data-next>Continue</button></div></form>';

        // 5 Extras
        echo '<form class="sgap-card sgap-step" data-step="extras" hidden><h2>Extras for articles</h2><p class="sgap-sub">Optional. Make the Content Studio smarter.</p>'
            . self::row('serpapi_key', true) . self::row('content_language', true)
            . '<div class="sgap-step-nav"><button type="button" class="button" data-back>Back</button><button class="button button-primary" data-next>Finish</button></div></form>';

        // 6 Done
        echo '<div class="sgap-card sgap-step" data-step="done" hidden><h2>🎉 You are set up</h2><p class="sgap-sub">Here is what is left – the dashboard keeps this list until everything is ticked.</p><div class="sgap-done-list"></div>'
            . '<div class="sgap-actions"><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=steamgears-autopilot')) . '"><span class="dashicons dashicons-dashboard"></span>Go to the dashboard</a>'
            . '<a class="button" href="' . esc_url(admin_url('admin.php?page=sgap-studio')) . '"><span class="dashicons dashicons-edit-page"></span>Write an article</a>'
            . '<a class="button" href="' . esc_url(admin_url('admin.php?page=sgap-chat')) . '"><span class="dashicons dashicons-format-chat"></span>Ask the AI</a></div></div>';
        echo '</div></div>';

        $cfg = ['ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('sgap_setup')];
        SGAP_Assets::page_script('setup', 'SGAP_SETUP', ['ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('sgap_setup')]);
        // The "done" step lists the checklist, rendered server-side.
        ob_start();
        self::checklist_card();
        $card = ob_get_clean();
        // Skabelonen kopieres ind i listen af assets/pages/setup.js.
        echo '<template id="sgap-done-tpl">' . ($card !== '' ? $card : '<p>Everything is done. Enjoy the autopilot!</p>') . '</template>';
        SGAP_Admin::close();
    }
}
