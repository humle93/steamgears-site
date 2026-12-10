<?php
/**
 * P44 (7.117.0): Social channels (Threads, X/Twitter, LinkedIn + verify() on all 11 channels),
 * Instagram Direct Insights mapping, local GD social cards + fallbacks, domain presets,
 * direct channel-setup buttons without chat, and auto_indexnow on publish.
 *
 * Run via: php plugins/tests/smoke.php
 */

$p43_saved_opts = $GLOBALS['opts'];
$p43_saved_http = $GLOBALS['http_queue'] ?? [];
$p43_saved_calls = $GLOBALS['http_calls'] ?? [];
$p43_saved_post_by_id = $GLOBALS['post_by_id'] ?? [];
$p43_saved_postmeta = $GLOBALS['postmeta'] ?? [];
$p43_saved_home = $GLOBALS['test_home'] ?? 'https://steamgears.eu';

// ------------------------------------------------------------------
// 1. Settings & Keys hygiene (no pinterest_token_source, new settings present)
// ------------------------------------------------------------------
check('7.116 settings: pinterest_token_source removed cleanly',
    !array_key_exists('sgap_pinterest_token_source', SGAP_Install::DEFAULTS)
    && !in_array('pinterest_token_source', SGAP_Settings::SECTIONS['Publer'], true)
    && !isset(SGAP_Setup::LABELS['pinterest_token_source'])
    && !in_array('pinterest_token_source', SGAP_Setup::TABS['publishing'][2], true));

check('7.116 settings: social_card_fallback, default_social_image and auto_indexnow registered',
    in_array('social_card_fallback', SGAP_Settings::BOOL_KEYS, true)
    && in_array('auto_indexnow', SGAP_Settings::BOOL_KEYS, true)
    && in_array('default_social_image', SGAP_Settings::TEXT_KEYS, true)
    && in_array('social_card_fallback', SGAP_Setup::TABS['publishing'][2], true)
    && in_array('default_social_image', SGAP_Setup::TABS['publishing'][2], true)
    && in_array('auto_indexnow', SGAP_Setup::TABS['automation'][2], true));

foreach (['threads_access_token', 'twitter_access_token', 'linkedin_access_token'] as $p43_sk) {
    check("7.116 keys: $p43_sk in SECRET_KEYS and TABS[keys]",
        in_array($p43_sk, SGAP_Settings::SECRET_KEYS, true)
        && in_array($p43_sk, SGAP_Setup::TABS['keys'][2], true)
        && !empty(SGAP_Setup::LABELS[$p43_sk]));
}

// ------------------------------------------------------------------
// 2. SGAP_Social_Card (GD generation + fallback_for_post + Auto integration)
// ------------------------------------------------------------------
check('7.116 social-card: class and 4 domain palettes exist',
    class_exists('SGAP_Social_Card')
    && isset(
        SGAP_Social_Card::PALETTES['steamgears.eu'],
        SGAP_Social_Card::PALETTES['brygguiden.dk'],
        SGAP_Social_Card::PALETTES['warpstorm.online'],
        SGAP_Social_Card::PALETTES['photonsleep.com']
    ));

if (class_exists('SGAP_Social_Card')) {
    $GLOBALS['opts']['sgap_default_social_image'] = '';
    $GLOBALS['opts']['sgap_social_card_fallback'] = 'no';

    $p43_card_post_id = 4301;
    $p43_p = new stdClass();
    $p43_p->ID = $p43_card_post_id;
    $p43_p->post_title = 'Brass Clockwork Goggles for Victorian Conventions and Cosplay';
    $p43_p->post_content = '<p>A guide without any images in the body.</p>';
    $p43_p->post_status = 'publish';
    $p43_p->post_type = 'post';
    $GLOBALS['post_by_id'][$p43_card_post_id] = $p43_p;
    $GLOBALS['postmeta'][$p43_card_post_id] = [];

    check('7.116 social-card: fallback_for_post returns empty when disabled',
        SGAP_Social_Card::fallback_for_post($p43_card_post_id, 'instagram') === ''
        && SGAP_Auto::photo_for_post($p43_card_post_id, 'instagram') === '');

    $GLOBALS['opts']['sgap_social_card_fallback'] = 'yes';
    check('7.116 social-card: fallback_for_post returns empty for post_id <= 0',
        SGAP_Social_Card::fallback_for_post(0, 'instagram') === '');

    $p43_ig_url = SGAP_Social_Card::fallback_for_post($p43_card_post_id, 'instagram');
    $p43_pin_url = SGAP_Social_Card::fallback_for_post($p43_card_post_id, 'pinterest');
    $p43_up = wp_upload_dir();
    $p43_ig_file = rtrim($p43_up['basedir'], '/\\') . '/sgap-cards/post-' . $p43_card_post_id . '-ig.jpg';
    $p43_pin_file = rtrim($p43_up['basedir'], '/\\') . '/sgap-cards/post-' . $p43_card_post_id . '-pin.jpg';
    $p43_ig_size = is_file($p43_ig_file) ? @getimagesize($p43_ig_file) : false;
    $p43_pin_size = is_file($p43_pin_file) ? @getimagesize($p43_pin_file) : false;

    check('7.116 social-card: generates 1080x1350 JPEG for Instagram',
        str_ends_with($p43_ig_url, '/sgap-cards/post-' . $p43_card_post_id . '-ig.jpg')
        && is_array($p43_ig_size) && $p43_ig_size[0] === 1080 && $p43_ig_size[1] === 1350 && $p43_ig_size[2] === IMAGETYPE_JPEG);

    check('7.116 social-card: generates 1000x1500 JPEG for Pinterest',
        str_ends_with($p43_pin_url, '/sgap-cards/post-' . $p43_card_post_id . '-pin.jpg')
        && is_array($p43_pin_size) && $p43_pin_size[0] === 1000 && $p43_pin_size[1] === 1500 && $p43_pin_size[2] === IMAGETYPE_JPEG);

    check('7.116 social-card: SGAP_Auto::photo_for_post uses social card when enabled',
        SGAP_Auto::photo_for_post($p43_card_post_id, 'instagram') === $p43_ig_url
        && SGAP_Auto::photo_for_post($p43_card_post_id, 'pinterest') === $p43_pin_url);

    // default_social_image wins over GD card and runs through SGAP_IGImage::jpeg for instagram
    if (!function_exists('wp_get_image_editor')) {
        function wp_get_image_editor($path) {
            return new class((string) $path) {
                private string $src;
                public function __construct(string $src) { $this->src = $src; }
                public function set_quality($q): void {}
                public function save($dest, $mime = null) {
                    $raw = @file_get_contents($this->src);
                    $im = $raw !== false ? @imagecreatefromstring($raw) : false;
                    if (!$im) {
                        return new WP_Error('img', 'bad');
                    }
                    imagejpeg($im, (string) $dest, 85);
                    imagedestroy($im);
                    return ['path' => (string) $dest];
                }
            };
        }
    }
    $p43_png_path = rtrim($p43_up['basedir'], '/\\') . '/sgap-default-test.png';
    if (!is_dir($p43_up['basedir'])) {
        @mkdir($p43_up['basedir'], 0777, true);
    }
    if (function_exists('imagecreatetruecolor')) {
        $p43_im = imagecreatetruecolor(600, 600);
        imagepng($p43_im, $p43_png_path);
        imagedestroy($p43_im);
    }
    $p43_default_png_url = rtrim($p43_up['baseurl'], '/\\') . '/sgap-default-test.png';
    $GLOBALS['opts']['sgap_default_social_image'] = $p43_default_png_url;
    $p43_fb_ig = SGAP_Social_Card::fallback_for_post($p43_card_post_id, 'instagram');
    $p43_fb_pin = SGAP_Social_Card::fallback_for_post($p43_card_post_id, 'pinterest');
    check('7.116 social-card: default_social_image wins and converts via IGImage for IG',
        str_ends_with($p43_fb_ig, 'sgap-default-test-png-ig.jpg')
        && $p43_fb_pin === $p43_default_png_url);

    $GLOBALS['opts']['sgap_default_social_image'] = '';
    $GLOBALS['opts']['sgap_social_card_fallback'] = 'no';
}

// ------------------------------------------------------------------
// 3. Direct channels: Threads, Twitter/X, LinkedIn + verify() on all
// ------------------------------------------------------------------
check('7.116 threads: class exists with HOST and transport',
    class_exists('SGAP_Threads') && SGAP_Threads::HOST === 'https://graph.threads.net/v1.0');
if (class_exists('SGAP_Threads')) {
    SGAP_Settings::set('threads_user_id', '99887766');
    SGAP_Settings::set('threads_access_token', str_repeat('t', 32));
    SGAP_Settings::set('threads_direct', 'yes');
    check('7.116 threads: configured and handles when direct=yes',
        SGAP_Threads::configured() && SGAP_Threads::handles('threads') && !SGAP_Threads::handles('twitter'));

    $p43_calls = [];
    SGAP_Threads::$transport = static function ($method, $url, $args) use (&$p43_calls) {
        $p43_calls[] = [$method, $url, $args];
        if (str_contains($url, 'fields=')) {
            return sgap_http(200, ['id' => '99887766', 'username' => 'steamgears']);
        }
        if (str_ends_with($url, '/threads_publish')) {
            return sgap_http(200, ['id' => 'th_pub_99']);
        }
        return sgap_http(200, ['id' => 'th_cont_11']);
    };
    $p43_tv = SGAP_Threads::verify();
    check('7.116 threads: verify calls GET /{user_id}?fields=id,username',
        is_array($p43_tv) && ($p43_tv['username'] ?? '') === 'steamgears'
        && ($p43_calls[0][0] ?? '') === 'GET'
        && str_contains($p43_calls[0][1] ?? '', '/99887766')
        && str_contains($p43_calls[0][1] ?? '', 'fields=id'));

    $p43_calls = [];
    $p43_tp = SGAP_Threads::publish([
        'id' => 431,
        'channel' => 'threads',
        'title' => 'Clockwork Guide',
        'body' => 'Build your own brass goggles.',
        'tracking_url' => 'https://steamgears.eu/?sgap_r=431',
        'image_url' => 'https://steamgears.eu/wp-content/uploads/goggles.jpg',
    ]);
    check('7.116 threads: publish creates IMAGE container and publishes it',
        $p43_tp === 'threads:th_pub_99'
        && count($p43_calls) === 2
        && str_ends_with($p43_calls[0][1], '/99887766/threads')
        && str_ends_with($p43_calls[1][1], '/99887766/threads_publish'));

    $p43_calls = [];
    $p43_tp_txt = SGAP_Threads::publish([
        'id' => 432,
        'channel' => 'threads',
        'title' => 'Text Only',
        'body' => 'A short note for Threads.',
        'tracking_url' => 'https://steamgears.eu/?sgap_r=432',
        'image_url' => '',
    ]);
    check('7.116 threads: publish supports TEXT container when image_url is empty',
        $p43_tp_txt === 'threads:th_pub_99' && str_contains(json_encode($p43_calls[0]), 'TEXT'));
    SGAP_Threads::$transport = null;
}

check('7.116 twitter: class exists with API',
    class_exists('SGAP_Twitter') && SGAP_Twitter::API === 'https://api.x.com/2');
if (class_exists('SGAP_Twitter')) {
    SGAP_Settings::set('twitter_username', 'steamgears_eu');
    SGAP_Settings::set('twitter_access_token', str_repeat('x', 32));
    SGAP_Settings::set('twitter_direct', 'yes');
    check('7.116 twitter: configured and handles when direct=yes',
        SGAP_Twitter::configured() && SGAP_Twitter::handles('twitter') && !SGAP_Twitter::handles('threads'));

    $p43_calls = [];
    SGAP_Twitter::$transport = static function ($method, $url, $args) use (&$p43_calls) {
        $p43_calls[] = [$method, $url, $args];
        if (str_ends_with($url, '/users/me')) {
            return sgap_http(200, ['data' => ['id' => '223344', 'username' => 'steamgears_eu']]);
        }
        return sgap_http(201, ['data' => ['id' => 'tw_7788']]);
    };
    $p43_xv = SGAP_Twitter::verify();
    check('7.116 twitter: verify calls GET /users/me',
        is_array($p43_xv) && ($p43_xv['username'] ?? '') === 'steamgears_eu'
        && ($p43_calls[0][0] ?? '') === 'GET'
        && str_ends_with($p43_calls[0][1] ?? '', '/users/me'));

    $p43_calls = [];
    $p43_xp = SGAP_Twitter::publish([
        'id' => 433,
        'channel' => 'twitter',
        'title' => 'Long X post',
        'body' => str_repeat('Brass gears turn quietly in the workshop. ', 12),
        'tracking_url' => 'https://steamgears.eu/long-article-slug-that-tco-shortens/?sgap_r=433',
    ]);
    $p43_x_body = json_decode((string) ($p43_calls[0][2]['body'] ?? '{}'), true);
    $p43_x_text = (string) ($p43_x_body['text'] ?? '');
    $p43_x_without_url = str_replace('https://steamgears.eu/long-article-slug-that-tco-shortens/?sgap_r=433', '', $p43_x_text);
    check('7.116 twitter: publish reserves 25 chars for link inside 280 budget and returns twitter:id',
        $p43_xp === 'twitter:tw_7788'
        && str_ends_with($p43_calls[0][1] ?? '', '/tweets')
        && mb_strlen(trim($p43_x_without_url)) <= (280 - 25)
        && str_contains($p43_x_text, 'https://steamgears.eu/long-article-slug-that-tco-shortens/?sgap_r=433'));
    SGAP_Twitter::$transport = null;
}

check('7.116 linkedin: class exists with API',
    class_exists('SGAP_LinkedIn') && SGAP_LinkedIn::API === 'https://api.linkedin.com/v2');
if (class_exists('SGAP_LinkedIn')) {
    SGAP_Settings::set('linkedin_author_urn', 'abc12345');
    SGAP_Settings::set('linkedin_access_token', str_repeat('l', 32));
    SGAP_Settings::set('linkedin_direct', 'yes');
    check('7.116 linkedin: prefixes raw id with urn:li:person:',
        SGAP_LinkedIn::author_urn() === 'urn:li:person:abc12345'
        && SGAP_LinkedIn::configured()
        && SGAP_LinkedIn::handles('linkedin'));

    SGAP_Settings::set('linkedin_author_urn', 'urn:li:organization:999');
    check('7.116 linkedin: keeps explicit urn:li: prefix',
        SGAP_LinkedIn::author_urn() === 'urn:li:organization:999');
    SGAP_Settings::set('linkedin_author_urn', 'abc12345');

    $p43_calls = [];
    SGAP_LinkedIn::$transport = static function ($method, $url, $args) use (&$p43_calls) {
        $p43_calls[] = [$method, $url, $args];
        if (str_ends_with($url, '/userinfo')) {
            return sgap_http(200, ['sub' => 'abc12345', 'name' => 'Steamgears Studio']);
        }
        return ['headers' => ['x-restli-id' => 'urn:li:share:555'], 'response' => ['code' => 201], 'body' => json_encode(['id' => 'urn:li:share:555'])];
    };
    $p43_lv = SGAP_LinkedIn::verify();
    check('7.116 linkedin: verify calls GET /userinfo',
        is_array($p43_lv) && ($p43_lv['id'] ?? '') === 'abc12345'
        && str_ends_with($p43_calls[0][1] ?? '', '/userinfo'));

    $p43_calls = [];
    $p43_lp = SGAP_LinkedIn::publish([
        'id' => 434,
        'channel' => 'linkedin',
        'title' => 'Designing Modular Brass Hardware',
        'body' => 'Notes from the workshop.',
        'tracking_url' => 'https://steamgears.eu/?sgap_r=434',
    ]);
    $p43_l_headers = $p43_calls[0][2]['headers'] ?? [];
    $p43_l_payload = json_decode((string) ($p43_calls[0][2]['body'] ?? '{}'), true);
    check('7.116 linkedin: publish sends X-Restli-Protocol-Version 2.0.0 and ARTICLE share',
        $p43_lp === 'linkedin:urn:li:share:555'
        && str_ends_with($p43_calls[0][1] ?? '', '/ugcPosts')
        && ($p43_l_headers['X-Restli-Protocol-Version'] ?? '') === '2.0.0'
        && ($p43_l_payload['author'] ?? '') === 'urn:li:person:abc12345'
        && ($p43_l_payload['specificContent']['com.linkedin.ugc.ShareContent']['shareMediaCategory'] ?? '') === 'ARTICLE');
    SGAP_LinkedIn::$transport = null;
}

// ------------------------------------------------------------------
// 4. Instagram Direct Insights mapping (DIRECT_MAP + remember_direct + scan)
// ------------------------------------------------------------------
check('7.116 instagram: DIRECT_MAP constant exists',
    defined('SGAP_Instagram::DIRECT_MAP') && SGAP_Instagram::DIRECT_MAP === 'sgap_instagram_direct_map');
if (defined('SGAP_Instagram::DIRECT_MAP')) {
    $GLOBALS['opts']['sgap_instagram_user_id'] = '17841400001';
    $GLOBALS['opts']['sgap_instagram_access_token'] = str_repeat('i', 50);
    $GLOBALS['opts']['sgap_instagram_direct'] = 'yes';
    delete_option(SGAP_Instagram::DIRECT_MAP);
    delete_option(SGAP_Instagram::MEDIA);

    SGAP_Instagram::$transport = static function ($method, $url, $args) {
        if (str_contains($url, '/media_publish')) {
            return sgap_http(200, ['id' => 'ig_direct_901']);
        }
        if (str_ends_with($url, '/media') && $method === 'POST') {
            return sgap_http(200, ['id' => 'ig_container_1']);
        }
        if (str_contains($url, 'ig_container_1')) {
            return sgap_http(200, ['status_code' => 'FINISHED']);
        }
        if (str_contains($url, '/media') && $method === 'GET') {
            return sgap_http(200, ['data' => [[
                'id' => 'ig_direct_901',
                'caption' => 'Clean Instagram caption without tracking query parameter',
                'permalink' => 'https://www.instagram.com/p/DIRECT901/',
                'timestamp' => '2026-12-10T01:00:00+0000',
            ]]]);
        }
        return sgap_http(200, ['id' => '17841400001', 'username' => 'steamgears.eu']);
    };

    $p43_ig_pub = SGAP_Instagram::publish([
        'id' => 901,
        'channel' => 'instagram',
        'title' => 'Brass Lamp',
        'body' => 'Clean caption',
        'image_url' => 'https://steamgears.eu/wp-content/uploads/lamp.jpg',
        'tracking_url' => 'https://steamgears.eu/?sgap_r=901',
    ]);
    $p43_dmap = get_option(SGAP_Instagram::DIRECT_MAP, []);
    check('7.116 instagram: publish records direct media id in DIRECT_MAP',
        $p43_ig_pub === 'ig_direct_901' && (int) ($p43_dmap['ig_direct_901'] ?? 0) === 901);

    $p43_scan = SGAP_Instagram::scan(1);
    $p43_media_opt = get_option(SGAP_Instagram::MEDIA, []);
    check('7.116 instagram: scan falls back to DIRECT_MAP when caption has no queue_id',
        !is_wp_error($p43_scan) && (int) ($p43_media_opt['ig_direct_901']['queue'] ?? 0) === 901);
    SGAP_Instagram::$transport = null;
}

// ------------------------------------------------------------------
// 5. SGAP_Site::PRESETS, preset() and apply_preset()
// ------------------------------------------------------------------
check('7.116 site: preserves legacy constants and adds PRESETS',
    SGAP_Site::HOME_DOMAIN === 'steamgears.eu'
    && str_contains(SGAP_Site::HOME_ABOUT, 'steampunk')
    && defined('SGAP_Site::PRESETS')
    && count(SGAP_Site::PRESETS) >= 4);

if (defined('SGAP_Site::PRESETS') && method_exists('SGAP_Site', 'preset') && method_exists('SGAP_Site', 'apply_preset')) {
    $p43_bryg = SGAP_Site::preset('www.brygguiden.dk');
    check('7.116 site: preset resolves all 4 domains cleanly',
        ($p43_bryg['language'] ?? '') === 'Danish'
        && !empty($p43_bryg['channels'])
        && !empty($p43_bryg['reddit_default_sub'])
        && SGAP_Site::preset('warpstorm.online') !== []
        && SGAP_Site::preset('photonsleep.com') !== []
        && SGAP_Site::preset('steamgears.eu') !== []
        && SGAP_Site::preset('nonexistent.example') === []);

    $p43_prev_host = $GLOBALS['test_home_host'] ?? null;
    $GLOBALS['test_home_host'] = 'brygguiden.dk';
    $GLOBALS['opts']['sgap_site_about'] = 'Custom coffee notes';
    $GLOBALS['opts']['sgap_content_language'] = '';
    $GLOBALS['opts']['sgap_site_voice'] = '';
    $GLOBALS['opts']['sgap_channels'] = SGAP_Install::DEFAULTS['sgap_channels'];
    $GLOBALS['opts']['sgap_reddit_default_sub'] = SGAP_Install::DEFAULTS['sgap_reddit_default_sub'];

    $p43_res1 = SGAP_Site::apply_preset(false);
    check('7.116 site: apply_preset(false) fills empty/default and preserves custom about',
        SGAP_Settings::get('site_about') === 'Custom coffee notes'
        && SGAP_Settings::get('content_language') === 'Danish'
        && SGAP_Settings::get('reddit_default_sub') === ($p43_bryg['reddit_default_sub'] ?? '')
        && !empty($p43_res1['applied']));

    $p43_res2 = SGAP_Site::apply_preset(true);
    check('7.116 site: apply_preset(true) overwrites custom settings too',
        SGAP_Settings::get('site_about') === ($p43_bryg['about'] ?? '')
        && !empty($p43_res2['applied']));
    if ($p43_prev_host === null) {
        unset($GLOBALS['test_home_host']);
    } else {
        $GLOBALS['test_home_host'] = $p43_prev_host;
    }
}

// ------------------------------------------------------------------
// 6. All 11 channels verify() + Channel Setup + Direct + Channel Health
// ------------------------------------------------------------------
check('7.116 channel-setup: all 11 channels defined + Pinterest write scopes',
    count(SGAP_Channel_Setup::CHANNELS) === 11
    && isset(SGAP_Channel_Setup::CHANNELS['threads'], SGAP_Channel_Setup::CHANNELS['twitter'], SGAP_Channel_Setup::CHANNELS['linkedin'])
    && str_contains(SGAP_Channel_Setup::CHANNELS['pinterest']['needs'], 'boards:write')
    && str_contains(SGAP_Channel_Setup::CHANNELS['pinterest']['needs'], 'pins:write'));

check('7.116 direct & health: new channels wired into SGAP_Direct and SGAP_Channel_Health',
    isset(SGAP_Direct::MODULES['SGAP_Threads'], SGAP_Direct::MODULES['SGAP_Twitter'], SGAP_Direct::MODULES['SGAP_LinkedIn'])
    && isset(SGAP_Channel_Health::CHANNELS['threads'], SGAP_Channel_Health::CHANNELS['twitter'], SGAP_Channel_Health::CHANNELS['linkedin'], SGAP_Channel_Health::CHANNELS['reddit']));

// verify() seam checks for Bluesky, Mastodon, Telegram, Instagram, Facebook, Reddit
if (property_exists('SGAP_Bluesky', 'transport') && method_exists('SGAP_Bluesky', 'verify')) {
    SGAP_Settings::set('bluesky_handle', 'steamgears.bsky.social');
    SGAP_Settings::set('bluesky_app_password', 'abcd-efgh-ijkl-mnop');
    SGAP_Bluesky::$transport = static fn($m, $u, $a) => sgap_http(200, ['did' => 'did:plc:99', 'handle' => 'steamgears.bsky.social', 'accessJwt' => 'jwt']);
    $p43_bs = SGAP_Channel_Setup::test('bluesky');
    check('7.116 verify: bluesky test() runs provider verify()', ($p43_bs['ok'] ?? null) === true && str_contains($p43_bs['message'], 'steamgears.bsky.social'));
    SGAP_Bluesky::$transport = null;
} else {
    check('7.116 verify: bluesky has transport + verify()', false);
}

if (property_exists('SGAP_Mastodon', 'transport') && method_exists('SGAP_Mastodon', 'verify')) {
    SGAP_Settings::set('mastodon_instance', 'https://mastodon.social');
    SGAP_Settings::set('mastodon_token', str_repeat('m', 30));
    SGAP_Mastodon::$transport = static fn($m, $u, $a) => sgap_http(200, ['id' => '77', 'acct' => 'steamgears']);
    $p43_ma = SGAP_Channel_Setup::test('mastodon');
    check('7.116 verify: mastodon test() runs provider verify()', ($p43_ma['ok'] ?? null) === true && str_contains($p43_ma['message'], 'steamgears'));
    SGAP_Mastodon::$transport = null;
} else {
    check('7.116 verify: mastodon has transport + verify()', false);
}

if (property_exists('SGAP_Telegram', 'transport') && method_exists('SGAP_Telegram', 'verify')) {
    SGAP_Settings::set('telegram_chat_id', '@steamgears');
    SGAP_Telegram::$transport = static fn($m, $u, $a) => sgap_http(200, ['ok' => true, 'result' => ['id' => 123456, 'username' => 'steamgears_bot']]);
    $p43_tg_v = SGAP_Telegram::verify();
    SGAP_Telegram::$transport = null;
    check('7.116 verify: telegram verify() calls getMe via transport',
        is_array($p43_tg_v) && ($p43_tg_v['username'] ?? '') === 'steamgears_bot');
} else {
    check('7.116 verify: telegram has transport + verify()', false);
}

if (method_exists('SGAP_Instagram', 'verify') && method_exists('SGAP_Facebook', 'verify') && method_exists('SGAP_Reddit', 'verify')) {
    SGAP_Settings::set('instagram_user_id', '17841400001');
    SGAP_Settings::set('instagram_access_token', str_repeat('i', 50));
    SGAP_Instagram::$transport = static fn($m, $u, $a) => sgap_http(200, ['id' => '17841400001', 'username' => 'steamgears_ig']);
    $p43_ig = SGAP_Channel_Setup::test('instagram');
    SGAP_Instagram::$transport = null;

    SGAP_Settings::set('facebook_page_id', '1122334455');
    SGAP_Settings::set('facebook_access_token', str_repeat('f', 50));
    SGAP_Facebook::$transport = static fn($m, $u, $a) => sgap_http(200, ['id' => '1122334455', 'name' => 'Steamgears Page']);
    $p43_fb = SGAP_Channel_Setup::test('facebook');
    SGAP_Facebook::$transport = null;

    SGAP_Settings::set('reddit_client_id', 'rdclientid12');
    SGAP_Settings::set('reddit_client_secret', 'rdsecret1234');
    SGAP_Settings::set('reddit_username', 'steamgears_u');
    SGAP_Settings::set('reddit_password', 'secretpass');
    SGAP_Reddit::$transport = static function ($m, $u, $a) {
        if (str_contains($u, 'access_token')) {
            return sgap_http(200, ['access_token' => 'rd_tok_1', 'expires_in' => 3600]);
        }
        return sgap_http(200, ['id' => 't2_1', 'name' => 'steamgears_u']);
    };
    $p43_rd = SGAP_Channel_Setup::test('reddit');
    SGAP_Reddit::$transport = null;

    check('7.116 verify: instagram, facebook and reddit test() run provider verify()',
        ($p43_ig['ok'] ?? null) === true && ($p43_fb['ok'] ?? null) === true && ($p43_rd['ok'] ?? null) === true);
} else {
    check('7.116 verify: instagram, facebook and reddit verify() exist', false);
}

// Channel setup preset + direct open buttons + auto-enable direct on save
check('7.116 channel-setup: preset action hook registered',
    !empty($GLOBALS['actions']['admin_post_sgap_channel_preset']) || has_action('admin_post_sgap_channel_preset'));

if (method_exists('SGAP_Channel_Setup', 'prepare_preset') && method_exists('SGAP_Channel_Setup', 'open_direct')) {
    $GLOBALS['opts']['sgap_channel_requests'] = [];
    $GLOBALS['test_home'] = 'https://steamgears.eu';
    $p43_prep = SGAP_Channel_Setup::prepare_preset('steamgears.eu', true);
    ob_start();
    SGAP_Channel_Setup::page();
    $p43_page_html = ob_get_clean();
    check('7.116 channel-setup: page shows preset button and direct channel open buttons',
        str_contains($p43_page_html, 'Klargør alle anbefalede kanaler for dette site')
        && str_contains($p43_page_html, 'sgap_channel_preset')
        && str_contains($p43_page_html, 'Threads')
        && str_contains($p43_page_html, 'X / Twitter')
        && str_contains($p43_page_html, 'LinkedIn')
        && !empty($p43_prep['opened']));
    $GLOBALS['test_home'] = $p43_saved_home;
} else {
    check('7.116 channel-setup: prepare_preset and open_direct exist', false);
}

if (method_exists('SGAP_Channel_Setup', 'save_keys_for_request')) {
    $GLOBALS['opts']['sgap_channel_requests'] = [];
    $GLOBALS['opts']['sgap_threads_direct'] = 'no';
    $GLOBALS['opts']['sgap_channels'] = 'facebook,pinterest';
    $p43_opened = SGAP_Channel_Setup::open_direct('threads');
    SGAP_Threads::$transport = static fn($m, $u, $a) => sgap_http(200, ['id' => '55667788', 'username' => 'steamgears']);
    $p43_save_res = SGAP_Channel_Setup::save_keys_for_request((string) $p43_opened['id'], [
        'threads_user_id' => '55667788',
        'threads_access_token' => str_repeat('t', 32),
    ]);
    SGAP_Threads::$transport = null;
    $p43_ch_list = array_map('trim', explode(',', (string) SGAP_Settings::get('channels', '')));
    check('7.116 channel-setup: valid key save enables <channel>_direct=yes and adds to sgap_channels',
        ($p43_save_res['test']['ok'] ?? null) === true
        && SGAP_Settings::get('threads_direct') === 'yes'
        && in_array('threads', $p43_ch_list, true));
} else {
    check('7.116 channel-setup: save_keys_for_request exists', false);
}

// ------------------------------------------------------------------
// 7. Auto IndexNow on publish
// ------------------------------------------------------------------
$GLOBALS['opts']['sgap_auto_indexnow'] = 'yes';
$GLOBALS['opts']['sgap_autopilot_enabled'] = 'yes';
$GLOBALS['opts']['sgap_new_content'] = [];
$GLOBALS['http_calls'] = [];
$GLOBALS['http_queue'] = [sgap_http(200, '')];
$p43_idx_post = new stdClass();
$p43_idx_post->ID = 4399;
$p43_idx_post->post_type = 'post';
SGAP_Auto::on_publish('publish', 'draft', $p43_idx_post);
$p43_idx_urls = array_map(fn($c) => (string) ($c[0] ?? ''), (array) $GLOBALS['http_calls']);
check('7.116 indexnow: on_publish submits URL when auto_indexnow=yes',
    in_array('https://api.indexnow.org/indexnow', $p43_idx_urls, true));

// Restore clean state
$GLOBALS['opts'] = $p43_saved_opts;
$GLOBALS['http_queue'] = $p43_saved_http;
$GLOBALS['http_calls'] = $p43_saved_calls;
$GLOBALS['post_by_id'] = $p43_saved_post_by_id;
$GLOBALS['postmeta'] = $p43_saved_postmeta;
$GLOBALS['test_home'] = $p43_saved_home;
