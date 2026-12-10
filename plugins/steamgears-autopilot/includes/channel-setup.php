<?php
/**
 * Channel setup with the owner's approval (7.100.0, P28).
 *
 * The assistant may plan a social account and ask for the keys, but it can never create the
 * account, approve it or see a key. The flow is deliberately three steps:
 *
 *   1. the chat (or an MCP client) files a request — channel, goal and which settings it needs;
 *   2. the owner approves or rejects it on Steamgears → Channels; nothing happens before that;
 *   3. the owner creates the account at the provider and pastes the keys into the form there.
 *
 * Why the provider's own page and not an API call: Meta, Pinterest, Bluesky, Mastodon and
 * Telegram all require the owner's browser session or an in-app step to create an account or an
 * app password. A plugin cannot do that on the owner's behalf, and pretending otherwise would
 * produce requests that fail silently. What the plugin can do is make the next step exact,
 * remember the decision, and store the keys without ever echoing them back.
 *
 * Keys are written with SGAP_Settings::set() (secrets are not autoloaded) and are reported only
 * as set/not set. The chat is told, in its system prompt, never to accept a key in a message.
 *
 * Loaded from steamgears-autopilot.php.
 */
if (!defined('ABSPATH')) exit;

class SGAP_Channel_Setup {
    const OPTION = 'sgap_channel_requests';
    const MAX = 20;
    const PAGE = 'sgap-channels';
    const DECIDE = 'sgap_channel_decide';
    const SAVE_KEYS = 'sgap_channel_key';
    const MARK_DONE = 'sgap_channel_done';
    const PRESET = 'sgap_channel_preset';
    const OPEN = 'sgap_channel_open';
    const NOTICE = 'sgap_channel_notice_';
    const TESTS = 'sgap_channel_tests';

    /**
     * Shape checks run the moment a key is saved: a value that cannot be a Telegram token is a
     * typo, not a connection problem, and it must not read as "set" until it is fixed.
     */
    const FORMAT = [
        'telegram_bot_token' => '/^\d{6,}:[A-Za-z0-9_-]{30,}$/',
        'telegram_chat_id' => '/^(-?\d{5,}|@[A-Za-z0-9_]{4,})$/',
        'bluesky_app_password' => '/^[a-z0-9]{4}-[a-z0-9]{4}-[a-z0-9]{4}-[a-z0-9]{4}$/',
        'bluesky_handle' => '/^[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/',
        'instagram_user_id' => '/^\d{5,}$/',
        'facebook_page_id' => '/^\d{5,}$/',
        'threads_user_id' => '/^\d{5,}$/',
        'twitter_username' => '/^@?[A-Za-z0-9_]{1,30}$/',
        'linkedin_author_urn' => '/^(urn:li:(person|organization):)?[A-Za-z0-9_-]{3,}$/',
        'mastodon_instance' => '#^https?://[A-Za-z0-9.-]+#',
    ];
    /** Keys without a fixed shape still cannot be shorter than this. */
    const MIN_LENGTH = [
        'instagram_access_token' => 40, 'facebook_access_token' => 40,
        'threads_access_token' => 20, 'twitter_access_token' => 20, 'linkedin_access_token' => 20,
        'mastodon_token' => 20, 'pinterest_access_token' => 20, 'pinterest_refresh_token' => 20,
        'pinterest_client_id' => 10, 'pinterest_client_secret' => 10, 'pinterest_board_id' => 5,
        'publer_api_key' => 20, 'publer_workspace_id' => 1,
        'reddit_client_id' => 10, 'reddit_client_secret' => 10, 'reddit_username' => 3,
        'reddit_password' => 4, 'reddit_refresh_token' => 20,
    ];

    /**
     * channel => [label, where the owner creates it, what the provider requires, settings it uses].
     * The key list is an allowlist: a request cannot ask for anything outside it.
     */
    const CHANNELS = [
        'facebook' => [
            'label' => 'Facebook Page',
            'create' => 'https://www.facebook.com/pages/create',
            'needs' => 'En side (Page), en side-token med pages_manage_posts og sidens id.',
            'keys' => ['facebook_page_id', 'facebook_access_token'],
        ],
        'instagram' => [
            'label' => 'Instagram',
            'create' => 'https://www.instagram.com/accounts/emailsignup/',
            'needs' => 'En professionel konto, et langlivet token og kontoens id (graph.instagram.com eller graph.facebook.com).',
            'keys' => ['instagram_user_id', 'instagram_access_token'],
        ],
        'pinterest' => [
            'label' => 'Pinterest',
            'create' => 'https://www.pinterest.com/business/create/',
            'needs' => 'En business-konto, en app med scopes: boards:read, boards:write, pins:read og pins:write, samt et board.',
            'keys' => ['pinterest_client_id', 'pinterest_client_secret', 'pinterest_access_token', 'pinterest_refresh_token', 'pinterest_board_id'],
        ],
        'threads' => [
            'label' => 'Threads',
            'create' => 'https://developers.facebook.com/apps/',
            'needs' => 'En Threads-konto, bruger-ID og token med scopes: threads_basic og threads_content_publish.',
            'keys' => ['threads_user_id', 'threads_access_token'],
        ],
        'twitter' => [
            'label' => 'X / Twitter',
            'create' => 'https://developer.x.com/en/portal/dashboard',
            'needs' => 'En X / Twitter OAuth 2.0-app med tweet.write og users.read, samt brugernavn og access token.',
            'keys' => ['twitter_username', 'twitter_access_token'],
        ],
        'linkedin' => [
            'label' => 'LinkedIn',
            'create' => 'https://www.linkedin.com/developers/apps',
            'needs' => 'En LinkedIn-app med w_member_social (og openid/profile), samt author-URN/ID og access token.',
            'keys' => ['linkedin_author_urn', 'linkedin_access_token'],
        ],
        'bluesky' => [
            'label' => 'Bluesky',
            'create' => 'https://bsky.app/',
            'needs' => 'En konto, dens handle og et app password fra Settings → App passwords.',
            'keys' => ['bluesky_handle', 'bluesky_app_password'],
        ],
        'mastodon' => [
            'label' => 'Mastodon',
            'create' => 'https://joinmastodon.org/servers',
            'needs' => 'En konto på en instans og et token med write:statuses.',
            'keys' => ['mastodon_instance', 'mastodon_token'],
        ],
        'telegram' => [
            'label' => 'Telegram-kanal',
            'create' => 'https://telegram.me/BotFather',
            'needs' => 'En bot fra BotFather, dens token, og chat-id på kanalen eller gruppen.',
            'keys' => ['telegram_bot_token', 'telegram_chat_id'],
        ],
        'reddit' => [
            'label' => 'Reddit',
            'create' => 'https://www.reddit.com/prefs/apps',
            'needs' => 'En Reddit-app (script), brugernavn, adgangskode og refresh-token.',
            'keys' => ['reddit_client_id', 'reddit_client_secret', 'reddit_username', 'reddit_password', 'reddit_refresh_token'],
        ],
        'publer' => [
            'label' => 'Publer',
            'create' => 'https://publer.com/',
            'needs' => 'En Publer-konto, en API-nøgle og workspace-id.',
            'keys' => ['publer_api_key', 'publer_workspace_id'],
        ],
    ];

    public static function init(): void {
        add_action('admin_menu', [__CLASS__, 'menu'], 41);
        add_action('admin_post_' . self::DECIDE, [__CLASS__, 'handle_decide']);
        add_action('admin_post_' . self::SAVE_KEYS, [__CLASS__, 'handle_keys']);
        add_action('admin_post_' . self::MARK_DONE, [__CLASS__, 'handle_done']);
        add_action('admin_post_' . self::PRESET, [__CLASS__, 'handle_preset']);
        add_action('admin_post_' . self::OPEN, [__CLASS__, 'handle_open']);
        add_action('wp_abilities_api_init', [__CLASS__, 'register']);
    }

    public static function menu(): void {
        add_submenu_page('steamgears-autopilot', 'Channels', 'Channels', 'manage_options', self::PAGE, [__CLASS__, 'page'], 31);
    }

    /* ---- the queue ---- */

    /** Every request, newest first, optionally only one status. */
    public static function requests(string $status = ''): array {
        $list = get_option(self::OPTION, []);
        if (!is_array($list)) {
            return [];
        }
        $out = [];
        foreach ($list as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            if ($status !== '' && ($row['status'] ?? '') !== $status) {
                continue;
            }
            $out[] = $row;
        }
        return $out;
    }

    public static function find(string $id): ?array {
        foreach (self::requests() as $row) {
            if ($row['id'] === $id) {
                return $row;
            }
        }
        return null;
    }

    /** Pure: the settings a request may ask for. */
    public static function allowed_keys(string $channel): array {
        return self::CHANNELS[$channel]['keys'] ?? [];
    }

    /** Keeps the newest MAX requests. */
    public static function prune(array $rows): array {
        return array_slice(array_values($rows), 0, self::MAX);
    }

    private static function store(array $rows): void {
        update_option(self::OPTION, self::prune($rows), false);
    }

    /**
     * Files a request. It is always pending: approval is the owner's, never the assistant's.
     * @return array|WP_Error
     */
    public static function add(array $input) {
        $channel = (string) ($input['channel'] ?? '');
        if (!isset(self::CHANNELS[$channel])) {
            return new WP_Error('sgap_channel', 'Unknown channel. Use one of: ' . implode(', ', array_keys(self::CHANNELS)) . '.');
        }
        $wanted = array_values(array_unique(array_map('strval', (array) ($input['fields'] ?? []))));
        $allowed = self::allowed_keys($channel);
        $wanted = $wanted ?: $allowed;
        $unknown = array_values(array_diff($wanted, $allowed));
        if ($unknown) {
            return new WP_Error('sgap_channel_fields', 'These settings do not belong to ' . $channel . ': ' . implode(', ', $unknown) . '.');
        }
        $goal = trim(sanitize_text_field((string) ($input['goal'] ?? '')));
        $row = [
            'id' => 'ch_' . substr(md5(uniqid((string) mt_rand(), true)), 0, 8),
            'channel' => $channel,
            'goal' => $goal !== '' ? (function_exists('mb_substr') ? mb_substr($goal, 0, 300) : substr($goal, 0, 300)) : '',
            'fields' => $wanted,
            'status' => 'pending',
            'at' => current_time('mysql'),
            'by' => get_current_user_id(),
            'decided_at' => '',
            'decided_by' => 0,
            'done_at' => '',
        ];
        $rows = self::requests();
        array_unshift($rows, $row);
        self::store($rows);
        return $row;
    }

    /** The owner's decision. Approving unlocks the key form; it never creates anything itself. */
    public static function decide(string $id, bool $approve, int $user_id = 0): ?array {
        $rows = self::requests();
        foreach ($rows as $i => $row) {
            if ($row['id'] !== $id) {
                continue;
            }
            $rows[$i]['status'] = $approve ? 'approved' : 'rejected';
            $rows[$i]['decided_at'] = current_time('mysql');
            $rows[$i]['decided_by'] = $user_id ?: get_current_user_id();
            self::store($rows);
            return $rows[$i];
        }
        return null;
    }

    /** The owner confirms the account exists. Only an approved request can be marked done. */
    public static function mark_done(string $id): ?array {
        $rows = self::requests();
        foreach ($rows as $i => $row) {
            if ($row['id'] !== $id || $row['status'] !== 'approved') {
                continue;
            }
            $rows[$i]['status'] = 'done';
            $rows[$i]['done_at'] = current_time('mysql');
            self::store($rows);
            return $rows[$i];
        }
        return null;
    }

    /**
     * 'not set', 'set' or 'set — test failed' per setting — never the value. A key that failed the
     * test on save is not reported as a working credential.
     */
    public static function keys_state(string $channel): array {
        $test = self::last_test($channel);
        $failed = is_array($test) && ($test['ok'] ?? null) === false;
        $out = [];
        foreach (self::allowed_keys($channel) as $key) {
            $set = (string) SGAP_Settings::get($key) !== '';
            $out[$key] = !$set ? 'not set' : ($failed ? 'set — test failed' : 'set');
        }
        return $out;
    }

    /** The last test of a channel, or null. Never contains a key. */
    public static function last_test(string $channel): ?array {
        $all = get_option(self::TESTS, []);
        $row = is_array($all) ? ($all[$channel] ?? null) : null;
        return is_array($row) ? $row : null;
    }

    /**
     * Pure shape check: what is wrong with the saved values, as [key => why]. An empty array means
     * they look like the real thing. Only settings that are set are checked.
     * @return array<string,string>
     */
    public static function shape_problems(string $channel): array {
        $problems = [];
        foreach (self::allowed_keys($channel) as $key) {
            $value = (string) SGAP_Settings::get($key);
            if ($value === '') {
                continue;
            }
            if (isset(self::FORMAT[$key]) && !preg_match(self::FORMAT[$key], $value)) {
                $problems[$key] = 'does not have the shape the provider uses';
            } elseif (isset(self::MIN_LENGTH[$key]) && strlen($value) < self::MIN_LENGTH[$key]) {
                $problems[$key] = 'is shorter than ' . self::MIN_LENGTH[$key] . ' characters';
            }
        }
        return $problems;
    }

    /**
     * Tests a channel's saved values after a save: shape first, then the provider's own check when
     * the channel has one. ok=null means the shape is right but nothing could be verified.
     * @return array{ok: ?bool, message: string, at: string, checked: string[]}
     */
    public static function test(string $channel): array {
        $problems = self::shape_problems($channel);
        $checked = array_keys(array_filter(self::keys_state($channel), static fn($s) => $s !== 'not set'));
        if ($problems) {
            $parts = [];
            foreach ($problems as $key => $why) {
                $parts[] = $key . ' ' . $why;
            }
            $result = ['ok' => false, 'message' => 'Looks like a typo: ' . implode('; ', $parts) . '.', 'at' => current_time('mysql'), 'checked' => $checked];
            self::remember_test($channel, $result);
            return $result;
        }
        if (!$checked) {
            $result = ['ok' => null, 'message' => 'Nothing saved yet.', 'at' => current_time('mysql'), 'checked' => []];
            self::remember_test($channel, $result);
            return $result;
        }
        $provider = null;
        $verifiers = [
            'pinterest' => ['SGAP_Pinterest', 'Pinterest'],
            'instagram' => ['SGAP_Instagram', 'Instagram'],
            'facebook'  => ['SGAP_Facebook',  'Facebook'],
            'threads'   => ['SGAP_Threads',   'Threads'],
            'twitter'   => ['SGAP_Twitter',   'X / Twitter'],
            'linkedin'  => ['SGAP_LinkedIn',  'LinkedIn'],
            'bluesky'   => ['SGAP_Bluesky',   'Bluesky'],
            'mastodon'  => ['SGAP_Mastodon',  'Mastodon'],
            'telegram'  => ['SGAP_Telegram',  'Telegram'],
            'reddit'    => ['SGAP_Reddit',    'Reddit'],
        ];
        if (isset($verifiers[$channel])) {
            [$class, $label] = $verifiers[$channel];
            if (class_exists($class) && method_exists($class, 'verify')) {
                $who = call_user_func([$class, 'verify']);
                $provider = is_wp_error($who)
                    ? ['ok' => false, 'message' => $label . ' refused the token: ' . $who->get_error_message()]
                    : ['ok' => true, 'message' => $label . ' accepted the token' . (!empty($who['username']) ? ' as ' . $who['username'] : '') . '.'];
            }
        } elseif ($channel === 'publer' && class_exists('SGAP_KeyCheck')) {
            // The same guard as "Test connections", run now: it stores its result for the Keys screen.
            $run = SGAP_KeyCheck::run();
            $check = $run['publer'] ?? ['ok' => null, 'message' => ''];
            $provider = ['ok' => $check['ok'], 'message' => (string) $check['message']];
        }
        if ($provider === null) {
            $result = ['ok' => null, 'message' => 'The format looks right, but this channel has no key test — nothing was sent to the provider.', 'at' => current_time('mysql'), 'checked' => $checked];
        } else {
            $result = ['ok' => $provider['ok'], 'message' => $provider['message'], 'at' => current_time('mysql'), 'checked' => $checked];
        }
        self::remember_test($channel, $result);
        return $result;
    }

    private static function remember_test(string $channel, array $result): void {
        $all = get_option(self::TESTS, []);
        $all = is_array($all) ? $all : [];
        $all[$channel] = $result;
        update_option(self::TESTS, array_slice($all, -20, null, true), false);
    }

    /**
     * What the dashboard's "Needs you" line should add: pending approvals and failed key tests.
     * Each row is [text, pill kind, button label, url], the same shape the strip uses.
     * @return array<int, array{0:string,1:string,2:string,3:string}>
     */
    public static function attention(): array {
        $items = [];
        // One row per request, each linking to that request's own card on the page (its id is the anchor).
        foreach (self::requests('pending') as $row) {
            $channel = (string) ($row['channel'] ?? '');
            $label = self::CHANNELS[$channel]['label'] ?? $channel;
            $items[] = [$label . ' request waiting for your approval', 'brass', 'Approve ' . $label, self::url((string) $row['id'])];
        }
        $failed = [];
        $first_failed = '';
        foreach (array_keys(self::CHANNELS) as $channel) {
            $test = self::last_test($channel);
            if ($test && ($test['ok'] ?? null) === false) {
                $failed[] = self::CHANNELS[$channel]['label'];
                $first_failed = $first_failed !== '' ? $first_failed : $channel;
            }
        }
        if ($failed) {
            $items[] = [implode(', ', $failed) . ' failed the key test', 'bad', 'Fix keys', self::url(self::anchor_for($first_failed))];
        }
        return $items;
    }

    /** The Channels page, optionally scrolled to one request card. */
    public static function url(string $request_id = ''): string {
        return admin_url('admin.php?page=' . self::PAGE . ($request_id !== '' ? '#' . $request_id : ''));
    }

    /**
     * Anchor of the newest approved request for a channel: that is the only card with the key
     * form, so "Fix keys" lands where the keys can actually be fixed. A newer rejected or already
     * created request has no form and is skipped; without an approved request there is no anchor.
     */
    public static function anchor_for(string $channel): string {
        foreach (self::requests() as $row) {
            if ((string) ($row['channel'] ?? '') === $channel && ($row['status'] ?? '') === 'approved') {
                return (string) $row['id'];
            }
        }
        return '';
    }

    /** What the assistant (and the owner) should do next with a request. */
    public static function next_step(?array $row): array {
        if (!$row) {
            return ['state' => 'missing', 'text' => 'No request with that id.'];
        }
        $channel = (string) $row['channel'];
        $label = self::CHANNELS[$channel]['label'] ?? $channel;
        switch ($row['status']) {
            case 'pending':
                return ['state' => 'awaiting_approval', 'text' => 'Waiting for the owner to approve ' . $label . ' on Steamgears → Channels. Nothing has been created or saved.'];
            case 'rejected':
                return ['state' => 'rejected', 'text' => 'The owner rejected this request. Do not try again unless the owner asks.'];
            case 'approved':
                return [
                    'state' => 'approved',
                    'text' => 'Approved. Create the account at the provider, then paste the keys on the Channels page.',
                    'open' => self::CHANNELS[$channel]['create'] ?? '',
                    'needs' => self::CHANNELS[$channel]['needs'] ?? '',
                    'keys' => self::keys_state($channel),
                    'form' => admin_url('admin.php?page=' . self::PAGE . '#' . $row['id']),
                ];
            case 'done':
                $missing = array_keys(array_filter(self::keys_state($channel), static fn($s) => $s !== 'set'));
                return [
                    'state' => $missing ? 'keys_missing' : 'ready',
                    'text' => $missing ? 'The account is marked as created, but these settings are still empty: ' . implode(', ', $missing) . '.' : 'Ready: the account exists and every key is saved.',
                    'keys' => self::keys_state($channel),
                ];
        }
        return ['state' => 'unknown', 'text' => 'Unknown state.'];
    }

    /* ---- chat / MCP surface ---- */

    public static function register(): void {
        if (!function_exists('wp_register_ability')) {
            return;
        }
        wp_register_ability(SGAP_Abilities::CATEGORY . '/channel-setup', [
            'label' => 'Set up a social channel',
            'description' => 'Plans a social account or asks for its keys. plan files a request that the OWNER must approve on Steamgears → Channels: this tool cannot approve, create an account, or save a key, and it must never be given a key in the conversation. status lists requests, next says what the owner does now, withdraw cancels a pending one.',
            'category' => SGAP_Abilities::CATEGORY,
            'input_schema' => SGAP_Abilities::object([
                'action' => ['type' => 'string', 'enum' => ['plan', 'status', 'next', 'withdraw']],
                'channel' => ['type' => 'string', 'enum' => array_keys(self::CHANNELS)],
                'goal' => ['type' => 'string', 'maxLength' => 300, 'description' => 'What the channel is for, in one sentence.'],
                'fields' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Settings the request needs; defaults to everything the channel uses.'],
                'id' => ['type' => 'string', 'description' => 'Request id for next and withdraw.'],
            ], ['action']),
            'output_schema' => ['type' => 'object'],
            'execute_callback' => [__CLASS__, 'execute'],
            'permission_callback' => [SGAP_Abilities::class, 'can_manage'],
            'meta' => SGAP_Abilities::meta(false, false, false),
        ]);
    }

    public static function execute($input = null) {
        $input = is_array($input) ? $input : [];
        $action = (string) ($input['action'] ?? '');
        if ($action === 'plan') {
            $row = self::add($input);
            if (is_wp_error($row)) {
                return $row;
            }
            return ['request' => self::public_row($row), 'next' => self::next_step($row)];
        }
        if ($action === 'status') {
            return ['requests' => array_map([__CLASS__, 'public_row'], self::requests())];
        }
        if ($action === 'next') {
            return self::next_step(self::find((string) ($input['id'] ?? '')));
        }
        if ($action === 'withdraw') {
            $row = self::find((string) ($input['id'] ?? ''));
            if (!$row || $row['status'] !== 'pending') {
                return new WP_Error('sgap_channel_withdraw', 'Only a pending request can be withdrawn.');
            }
            return ['request' => self::public_row(self::decide($row['id'], false)), 'next' => self::next_step(self::find($row['id']))];
        }
        return new WP_Error('sgap_channel_action', 'Unknown action; use plan, status, next or withdraw.');
    }

    /** A request as the model may see it: never a key, only set/not set. */
    public static function public_row(array $row): array {
        return [
            'id' => (string) $row['id'],
            'channel' => (string) $row['channel'],
            'label' => self::CHANNELS[$row['channel']]['label'] ?? $row['channel'],
            'goal' => (string) ($row['goal'] ?? ''),
            'status' => (string) $row['status'],
            'at' => (string) ($row['at'] ?? ''),
            'fields' => array_values((array) ($row['fields'] ?? [])),
            'keys' => self::keys_state((string) $row['channel']),
            'test' => (function (string $channel) {
                $t = self::last_test($channel);
                return $t ? ['ok' => $t['ok'] ?? null, 'message' => (string) ($t['message'] ?? ''), 'at' => (string) ($t['at'] ?? '')] : null;
            })((string) $row['channel']),
        ];
    }

    /* ---- admin page ---- */

    public static function handle_decide(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Forbidden');
        }
        check_admin_referer(self::DECIDE);
        $id = sanitize_text_field(wp_unslash((string) ($_POST['id'] ?? '')));
        $approve = (string) ($_POST['decision'] ?? '') === 'approve';
        $row = self::decide($id, $approve);
        self::notice($row ? ($approve ? 'approved' : 'rejected') : 'missing');
        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE));
        exit;
    }

    /**
     * Saves non-empty allowed keys for an approved request, runs test(), and automatically enables
     * <channel>_direct = 'yes' plus adds $channel to sgap_channels when verification passes.
     */
    public static function save_keys_for_request(string $id, array $raw_keys): array {
        $row = self::find($id);
        if (!$row || $row['status'] !== 'approved') {
            return ['status' => 'denied', 'saved' => 0, 'test' => ['ok' => null], 'channel' => ''];
        }
        $channel = (string) $row['channel'];
        $saved = 0;
        foreach (self::allowed_keys($channel) as $key) {
            $value = trim(sanitize_text_field(wp_unslash((string) ($raw_keys[$key] ?? ''))));
            if ($value !== '') {
                SGAP_Settings::set($key, $value);
                $saved++;
            }
        }
        $test = $saved ? self::test($channel) : ['ok' => null];
        if ($saved > 0 && ($test['ok'] ?? null) === true) {
            $direct_key = $channel . '_direct';
            if (isset(SGAP_Settings::CHOICE_KEYS[$direct_key])) {
                SGAP_Settings::set($direct_key, 'yes');
            }
            if (class_exists('SGAP_Publer') && in_array($channel, SGAP_Publer::CHANNELS, true)) {
                $existing = array_values(array_filter(array_map('trim', explode(',', strtolower((string) SGAP_Settings::get('channels', ''))))));
                if (!in_array($channel, $existing, true)) {
                    $existing[] = $channel;
                    SGAP_Settings::set('channels', implode(',', $existing));
                }
            }
        }
        $status = !$saved ? 'empty' : (($test['ok'] ?? null) === false ? 'tested-fail' : 'saved');
        return ['status' => $status, 'saved' => $saved, 'test' => $test, 'channel' => $channel];
    }

    /** Opens (or approves) a channel setup card directly from wp-admin without needing a chat request. */
    public static function open_direct(string $channel, string $goal = '', int $user_id = 0): ?array {
        $channel = strtolower(trim($channel));
        if (!isset(self::CHANNELS[$channel])) {
            return null;
        }
        $rows = self::requests();
        foreach ($rows as $row) {
            if (($row['channel'] ?? '') !== $channel) {
                continue;
            }
            if (($row['status'] ?? '') === 'approved') {
                return $row;
            }
            if (($row['status'] ?? '') === 'pending') {
                return self::decide((string) $row['id'], true, $user_id);
            }
        }
        $now = current_time('mysql');
        $row = [
            'id' => 'ch_' . substr(md5($channel . '|' . microtime(true) . '|' . (function_exists('wp_rand') ? wp_rand() : mt_rand())), 0, 8),
            'channel' => $channel,
            'goal' => trim(sanitize_text_field($goal)),
            'fields' => self::CHANNELS[$channel]['keys'],
            'status' => 'approved',
            'at' => $now,
            'by' => $user_id,
            'decided_at' => $now,
            'decided_by' => $user_id,
            'done_at' => '',
        ];
        $all = get_option(self::OPTION, []);
        $all = is_array($all) ? $all : [];
        $all[] = $row;
        update_option(self::OPTION, array_slice(self::prune($all), -self::MAX), false);
        return $row;
    }

    /** Applies the current domain's site preset and opens approved cards for recommended channels. */
    public static function prepare_preset(?string $domain = null, bool $overwrite = false, int $user_id = 0): array {
        $site = class_exists('SGAP_Site') ? SGAP_Site::apply_preset($overwrite, $domain) : ['domain' => '', 'applied' => [], 'skipped' => [], 'channels' => []];
        $targets = (array) ($site['channels'] ?? []);
        $preset = class_exists('SGAP_Site') ? SGAP_Site::preset($domain) : [];
        if (!empty($preset['reddit_default_sub'])) {
            $targets[] = 'reddit';
        }
        if (!$targets) {
            $targets = ['pinterest', 'instagram', 'facebook', 'threads', 'bluesky'];
        }
        $opened = [];
        $goal = 'Anbefalet kanal fra site-preset' . (!empty($site['domain']) ? ' (' . $site['domain'] . ')' : '');
        foreach (array_values(array_unique($targets)) as $ch) {
            if (!isset(self::CHANNELS[$ch])) {
                continue;
            }
            $existing_done = false;
            foreach (self::requests('done') as $r) {
                if (($r['channel'] ?? '') === $ch) {
                    $existing_done = true;
                    break;
                }
            }
            if ($existing_done) {
                continue;
            }
            $card = self::open_direct($ch, $goal, $user_id);
            if ($card) {
                $opened[] = $ch;
            }
        }
        return ['site' => $site, 'opened' => $opened];
    }

    public static function handle_keys(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Forbidden');
        }
        check_admin_referer(self::SAVE_KEYS);
        $id = sanitize_text_field(wp_unslash((string) ($_POST['id'] ?? '')));
        $res = self::save_keys_for_request($id, (array) ($_POST['key'] ?? []));
        if ($res['status'] === 'denied') {
            self::notice('denied');
            wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE));
            exit;
        }
        self::notice((string) $res['status']);
        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE . '#' . $id));
        exit;
    }

    public static function handle_preset(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Forbidden');
        }
        check_admin_referer(self::PRESET);
        self::prepare_preset(null, false, get_current_user_id());
        self::notice('preset');
        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE));
        exit;
    }

    public static function handle_open(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Forbidden');
        }
        check_admin_referer(self::OPEN);
        $channel = sanitize_key(wp_unslash((string) ($_POST['channel'] ?? '')));
        $row = self::open_direct($channel, '', get_current_user_id());
        self::notice($row ? 'opened' : 'missing');
        $anchor = $row && !empty($row['id']) ? '#' . (string) $row['id'] : '';
        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE . $anchor));
        exit;
    }

    public static function handle_done(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Forbidden');
        }
        check_admin_referer(self::MARK_DONE);
        $id = sanitize_text_field(wp_unslash((string) ($_POST['id'] ?? '')));
        $row = self::mark_done($id);
        self::notice($row ? 'done' : 'denied');
        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE . '#' . $id));
        exit;
    }

    /** A one-shot notice code in the URL, so a refresh does not repeat the message. */
    private static function notice(string $code): void {
        set_transient(self::NOTICE . get_current_user_id(), $code, MINUTE_IN_SECONDS);
    }

    public static function page(): void {
        SGAP_Admin::open('Channels', 'Opret og forbind sociale konti. Klargør direkte med knapperne herunder — eller lad chatten foreslå en kanal.');
        $flash = (string) get_transient(self::NOTICE . get_current_user_id());
        if ($flash !== '') {
            delete_transient(self::NOTICE . get_current_user_id());
            $text = [
                'approved' => 'Godkendt. Opret kontoen hos udbyderen, og indsæt derefter nøglerne nedenfor.',
                'rejected' => 'Afvist. Der er ikke oprettet eller gemt noget.',
                'saved' => 'Nøglerne er gemt og testet. Direct publishing er slået til for kanalen.',
                'tested-fail' => 'Nøglerne er gemt, men testen dumpede — se fejlen ved den pågældende nøgle. Den står ikke som »set«, før den rettes.',
                'empty' => 'Ingen felter var udfyldt — der er ikke gemt noget.',
                'done' => 'Kontoen er markeret som oprettet.',
                'denied' => 'Det kan kun gøres for en godkendt anmodning.',
                'missing' => 'Anmodningen findes ikke.',
                'preset' => 'Site-preset og anbefalede kanaler er klargjort herunder.',
                'opened' => 'Kanalkortet er åbnet og klar til nøgler.',
            ][$flash] ?? '';
            if ($text !== '') {
                echo '<div class="notice notice-info is-dismissible"><p>' . esc_html($text) . '</p></div>';
            }
        }
        $rows = self::requests();
        echo '<p class="description">Du kan klargøre kanaler direkte her på siden uden at gå gennem chatten, eller lade chatten foreslå dem med <code>channel-setup</code>. Nøgler gemmes kun lokalt efter test og vises aldrig i chatten.</p>';

        SGAP_UI::card_open('Hurtig opsætning af kanaler', 'admin-plugins');
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="sgap-inline">'
            . '<input type="hidden" name="action" value="' . esc_attr(self::PRESET) . '">'
            . wp_nonce_field(self::PRESET, '_wpnonce', true, false)
            . '<button class="button button-primary">Klargør alle anbefalede kanaler for dette site</button>'
            . '</form>';
        echo '<p class="description">Eller åbn et enkelt kanalkort direkte:</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="sgap-inline">'
            . '<input type="hidden" name="action" value="' . esc_attr(self::OPEN) . '">'
            . wp_nonce_field(self::OPEN, '_wpnonce', true, false);
        foreach (self::CHANNELS as $ch => $def) {
            echo '<button class="button" name="channel" value="' . esc_attr($ch) . '">' . esc_html((string) $def['label']) . '</button> ';
        }
        echo '</form>';
        SGAP_UI::card_close();

        if (!$rows) {
            echo '<div class="sgap-card"><p>Ingen åbne kanalkort endnu. Klik på knappen ovenfor for at klargøre de anbefalede kanaler — eller forbind dem under <a href="' . esc_url(admin_url('admin.php?page=sgap-settings')) . '">Settings → Keys</a>.</p></div>';
            SGAP_Admin::close();
            return;
        }
        echo '<div class="sgap-grid">';
        foreach ($rows as $row) {
            $channel = (string) $row['channel'];
            $label = self::CHANNELS[$channel]['label'] ?? $channel;
            $state = (string) $row['status'];
            $tone = $state === 'approved' ? 'ok' : ($state === 'pending' ? 'warn' : ($state === 'done' ? 'brass' : 'bad'));
            SGAP_UI::card_open($label, 'admin-users');
            echo '<p id="' . esc_attr((string) $row['id']) . '">' . SGAP_UI::pill($label, 'brass') . ' ' . SGAP_UI::pill($state, $tone) . '</p>';
            if (!empty($row['goal'])) {
                echo '<p class="description">' . esc_html((string) $row['goal']) . '</p>';
            }
            echo '<p class="description">' . esc_html(self::CHANNELS[$channel]['needs'] ?? '') . '</p>';
            $keys = self::keys_state($channel);
            echo '<table class="sgap-table"><tbody>';
            foreach ($keys as $key => $value) {
                $tone = $value === 'set' ? 'ok' : (str_contains($value, 'failed') ? 'bad' : 'warn');
                echo '<tr><td><code>' . esc_html($key) . '</code></td><td>' . SGAP_UI::pill($value, $tone) . '</td></tr>';
            }
            echo '</tbody></table>';
            $test = self::last_test($channel);
            if ($test) {
                $ok = $test['ok'] ?? null;
                echo '<p>' . SGAP_UI::pill($ok === true ? 'Key test ✓' : ($ok === false ? 'Key test ✗' : 'Key test — not verified'), $ok === true ? 'ok' : ($ok === false ? 'bad' : 'brass'))
                    . ' <span class="description">' . esc_html((string) ($test['message'] ?? '')) . ' (' . esc_html((string) ($test['at'] ?? '')) . ')</span></p>';
            }
            if ($state === 'pending') {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="sgap-inline">'
                    . '<input type="hidden" name="action" value="' . esc_attr(self::DECIDE) . '">'
                    . '<input type="hidden" name="id" value="' . esc_attr((string) $row['id']) . '">'
                    . wp_nonce_field(self::DECIDE, '_wpnonce', true, false)
                    . '<button class="button button-primary" name="decision" value="approve">Godkend</button>'
                    . '<button class="button" name="decision" value="reject">Afvis</button></form>';
            }
            if ($state === 'approved' || $state === 'done') {
                echo '<p><a class="button" href="' . esc_url(self::CHANNELS[$channel]['create'] ?? '') . '" target="_blank" rel="noopener">Åbn ' . esc_html($label) . ' og opret kontoen</a></p>';
            }
            if ($state === 'approved') {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">'
                    . '<input type="hidden" name="action" value="' . esc_attr(self::SAVE_KEYS) . '">'
                    . '<input type="hidden" name="id" value="' . esc_attr((string) $row['id']) . '">'
                    . wp_nonce_field(self::SAVE_KEYS, '_wpnonce', true, false)
                    . '<table class="sgap-table"><tbody>';
                foreach ($keys as $key => $value) {
                    echo '<tr><td><label for="' . esc_attr($row['id'] . '-' . $key) . '"><code>' . esc_html($key) . '</code></label></td>'
                        . '<td><input type="password" autocomplete="new-password" class="regular-text" id="' . esc_attr($row['id'] . '-' . $key) . '" name="key[' . esc_attr($key) . ']" value="" placeholder="' . esc_attr($value === 'set' ? 'sat — lad stå tomt for at beholde' : 'ikke sat') . '"></td></tr>';
                }
                echo '</tbody></table><p><button class="button button-primary">Gem nøgler</button></p></form>'
                    . '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="sgap-inline">'
                    . '<input type="hidden" name="action" value="' . esc_attr(self::MARK_DONE) . '">'
                    . '<input type="hidden" name="id" value="' . esc_attr((string) $row['id']) . '">'
                    . wp_nonce_field(self::MARK_DONE, '_wpnonce', true, false)
                    . '<button class="button">Kontoen er oprettet</button></form>';
            }
            SGAP_UI::card_close();
        }
        echo '</div>';
        SGAP_Admin::close();
    }
}
