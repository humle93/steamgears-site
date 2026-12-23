<?php
/**
 * The one place keys are pasted.
 *
 * Every secret the plugin uses — the MWAPI key, Publer, SerpApi, Bluesky,
 * Mastodon, Telegram and the MCP token — lives on this single screen, one
 * card per service. Nothing else in the plugin renders a key field, so the owner never has to
 * guess which tab a credential was on.
 *
 * The card layout follows the pattern WordPress itself uses for Settings → Connectors
 * (7.0+): each provider is a card with its name, what it is for, where to get it and its
 * status, and the key source (wp-config.php constant or database) is shown, never the key.
 */

if (!defined('ABSPATH')) exit;

class SGAP_Keys {
    /** Where a change is recorded: never the value, only its length, a short hash and the time. */
    const CHANGES = 'sgap_key_changes';
    /** Enough to see a rotation history without turning the option into a log that never ends. */
    const MAX_CHANGES = 120;
    /**
     * What is cached from a key and has to go when it changes: an account list, a model list or a
     * session fetched with the old key would otherwise answer 401 until it expired on its own.
     */
    const CACHE_MAP = [
        'youtube_client_id' => ['sgap_youtube_access_token'],
        'youtube_client_secret' => ['sgap_youtube_access_token'],
        'youtube_refresh_token' => ['sgap_youtube_access_token'],
        'mwapi_api_key' => ['sgap_ai_catalog_mwapi'],
        'openrouter_api_key' => ['sgap_openrouter_cooldown'],
        'publer_api_key' => ['sgap_publer_accounts'],
        'publer_workspace_id' => ['sgap_publer_accounts'],
        'bluesky_app_password' => ['sgap_bluesky_session'],
        'pinterest_access_token' => ['sgap_pinterest_boards'],
        'pinterest_refresh_token' => ['sgap_pinterest_boards']
    ];
    /** Keys written earlier in this request, so the settings hook cannot log the same write twice. */
    private static array $wrote = [];
    /** Transients the last change cleared, for the screen and for the tests. */
    private static array $flushed = [];
    /**
     * One entry per service. `keys` lists the settings each card owns; together the cards
     * must cover SGAP_Settings::SECRET_KEYS exactly once (checked by plugins/tests/keys.php).
     */
    const PROVIDERS = [
        'mwapi' => [
            'title' => 'MWAPI',
            'icon' => 'cloud',
            'keys' => ['mwapi_api_key'],
            'owner' => 'You — your own MWAPI account at api.mwapi.dev, paid with your balance there.',
            'why' => 'Leverer AI til chat, artikler, SEO og billeder.',
            'body' => 'One OpenAI-compatible key (api.mwapi.dev/v1) for chat, Claude-style messages and images. The key test only lists the models and spends nothing.',
            'links' => [['MWAPI API keys', 'https://api.mwapi.dev/keys'], ['MWAPI docs', 'https://api.mwapi.dev/docs']],
            'hint' => 'api.mwapi.dev/keys → create a key and paste it here, then pick a text model from the list under Settings → AI.',
            'test' => 'mwapi'
        ],
        'openrouter' => [
            'title' => 'OpenRouter (free models)',
            'icon' => 'randomize',
            'keys' => ['openrouter_api_key'],
            'owner' => 'You — your own OpenRouter account at openrouter.ai.',
            'why' => 'Writes posts, articles and SEO text with free models in rotation, so a refused MWAPI key does not stop the autopilot.',
            'body' => 'One key for OpenRouter\'s free models (id ending in :free, price 0). A busy model waits 10 minutes and the next one is tried; images still use MWAPI.',
            'links' => [['OpenRouter keys', 'https://openrouter.ai/keys'], ['Free models', 'https://openrouter.ai/models?max_price=0']],
            'hint' => 'openrouter.ai/keys → create a key and paste it here. Without credit the free models allow about 50 calls a day; 10 USD on the account raises it to about 1 000.',
            'test' => 'openrouter'
        ],
        'publer' => [
            'title' => 'Publer',
            'icon' => 'megaphone',
            'keys' => ['publer_api_key'],
            'owner' => 'You — your Publer workspace, where your social accounts are connected.',
            'why' => 'In API mode this is what sends each queued post out. Without it the queue stays on the site and nothing is published.',
            'body' => 'Publishes to Facebook, Instagram, Pinterest and the rest. In RSS mode Publer reads a feed instead, and no key is needed.',
            'links' => [['Publer', 'https://app.publer.com/']],
            'hint' => 'Publer → Settings → API. Needs Publer Business for direct posting.',
            'test' => 'publer'
        ],
        'search' => [
            'title' => 'SerpApi',
            'icon' => 'search',
            'keys' => ['serpapi_key'],
            'owner' => 'You — your own SerpApi subscription (the free tier is yours too).',
            'why' => 'Gives the article writer live Google data. Without it guides are still written, just without real search volumes and related questions.',
            'body' => 'Optional. Keyword research for articles and the Content Studio, so a guide is written around what people actually search for.',
            'links' => [['SerpApi', 'https://serpapi.com/manage-api-key']],
            'hint' => 'serpapi.com → Dashboard → Your API key.',
            'optional' => true
        ],
        'bluesky' => [
            'title' => 'Bluesky',
            'icon' => 'cloud',
            'keys' => ['bluesky_app_password'],
            'owner' => 'You — the account behind the @handle set under Publishing, using an app password rather than your login.',
            'why' => 'Posts to Bluesky directly instead of through Publer. Only used once both the handle and this app password are saved.',
            'body' => 'Posts to Bluesky through its API. Use an app password — never your main password.',
            'links' => [['Bluesky', 'https://bsky.app/settings/app-passwords']],
            'hint' => 'Bluesky → Settings → App passwords. The handle is set under Publishing.',
            'optional' => true
        ],
        'mastodon' => [
            'title' => 'Mastodon',
            'icon' => 'admin-comments',
            'keys' => ['mastodon_token'],
            'owner' => 'You — your own account on the instance whose address is set under Publishing.',
            'why' => 'Posts to that instance directly. The token is only valid on the server it was created on, so it travels with the instance address.',
            'body' => 'Posts to your own Mastodon instance. The token needs write access.',
            'links' => [['Mastodon servers', 'https://joinmastodon.org/servers']],
            'hint' => 'On your instance: Preferences → Development → New application.',
            'optional' => true
        ],
        'pinterest' => [
            'title' => 'Pinterest',
            'icon' => 'chart-line',
            'keys' => ['pinterest_access_token', 'pinterest_refresh_token', 'pinterest_client_secret'],
            'owner' => 'You — your Pinterest developer app, authorised by the account that owns the pins.',
            'why' => 'Creates pins directly when pinterest_direct is on, and reads impressions, saves and outbound clicks for your own pins.',
            'body' => 'Direct pins (board, title, text, alt text, image and tracking link) plus pin analytics. Needs your own app; third-party catalog-sync tokens cannot post.',
            'links' => [
                ['Pinterest apps', 'https://developers.pinterest.com/apps/'],
                ['Pinterest login', 'https://www.pinterest.com/login/'],
                ['OAuth & token guide', 'https://developers.pinterest.com/docs/getting-started/set-up-authentication-and-authorization/']
            ],
            'hint' => 'The App ID and the board id live under Settings → Publishing. Scopes: boards:read, boards:write, pins:read and pins:write. The access token lives 30 days; with the app secret and a refresh token it renews itself on every run, and the rotated token is saved here automatically.',
            'optional' => true
        ],
        'instagram' => [
            'title' => 'Instagram',
            'icon' => 'instagram',
            'keys' => ['instagram_access_token'],
            'owner' => 'You — the professional Instagram account you manage, reached through your own Meta app.',
            'why' => 'Publishes posts directly when instagram_direct is on, and reads views, likes, comments, shares and saves for your own posts.',
            'body' => 'Direct posts (image + caption, no link) and post insights. Instagram only accepts a post with a public JPEG, so an image source has to be in place first.',
            'links' => [
                ['Meta app dashboard', 'https://developers.facebook.com/apps/'],
                ['Graph API Explorer', 'https://developers.facebook.com/tools/explorer/'],
                ['Access Token Debugger', 'https://developers.facebook.com/tools/debug/accesstoken/']
            ],
            'hint' => 'The professional account id and the Graph host live under Settings → Publishing. The long-lived token lasts 60 days and refreshes itself on every run with Instagram Login; Facebook Login tokens have to be replaced by hand.',
            'optional' => true
        ],
        'facebook' => [
            'title' => 'Facebook page',
            'icon' => 'facebook-alt',
            'keys' => ['facebook_access_token'],
            'owner' => 'You — the Facebook Page you administer, through your own Meta app.',
            'why' => 'Publishes link posts to the page directly when facebook_direct is on, reads the page and its posts, and can answer or hide a comment.',
            'body' => 'Direct link posts with the tracking link, page insights and comment moderation, with one Page access token.',
            'links' => [['Graph API Explorer', 'https://developers.facebook.com/tools/explorer/'], ['Meta app dashboard', 'https://developers.facebook.com/apps/'], ['Access Token Debugger', 'https://developers.facebook.com/tools/debug/accesstoken/']],
            'hint' => 'A Page access token, not a user token. The page id and the Graph version live under Settings → Publishing. Scopes: pages_show_list, pages_read_engagement, pages_manage_posts, pages_manage_engagement.',
            'optional' => true
        ],
        'reddit' => [
            'title' => 'Reddit',
            'icon' => 'share',
            'keys' => ['reddit_client_secret', 'reddit_password', 'reddit_refresh_token'],
            'owner' => 'You — your own Reddit account and the script app you create at reddit.com/prefs/apps.',
            'why' => 'Publishes one link post per thread to the subreddit you name. The radar only reads; this card is what allows writing.',
            'body' => 'The script app\'s secret, plus either the account password or the refresh token Reddit rotates on every use. The app id and the username are not secrets and live under Forum & Reddit.',
            'links' => [['Reddit apps', 'https://www.reddit.com/prefs/apps']],
            'hint' => 'reddit.com/prefs/apps → create app → type script → redirect uri http://localhost:8080. Save the app id and username under Forum & Reddit; the plugin writes the refresh token here itself.',
            'optional' => true
        ],
        'telegram' => [
            'title' => 'Telegram',
            'icon' => 'email-alt',
            'keys' => ['telegram_bot_token'],
            'owner' => 'You — the bot you created with @BotFather, writing to a chat you control.',
            'why' => 'Sends queue notices and failure alerts to your phone. Without it the plugin fails silently; the dashboard still shows it.',
            'body' => 'A bot that sends queue notices and failure alerts to your chat.',
            'links' => [['@BotFather', 'https://t.me/BotFather']],
            'hint' => 'Message @BotFather, /newbot, and paste the token it prints.',
            'optional' => true
        ],
        'mcp' => [
            'title' => 'MCP access',
            'icon' => 'admin-links',
            'keys' => ['mcp_refresh_token'],
            'owner' => 'You — the MCP client you approved for this site; the site renews the token on your behalf.',
            'why' => 'Keeps the MCP connection alive between approvals. When it lapses, the tools cannot be used again until you approve a new client.',
            'body' => 'Lets the site renew its own MCP token so the connection does not die when the hour is up.',
            'links' => [],
            'hint' => 'Copied from the client you approved, or renewed with the button under MCP access.',
            'optional' => true
        ],
        'threads' => [
            'title' => 'Threads direct publishing',
            'icon' => 'share',
            'keys' => ['threads_access_token'],
            'owner' => 'You — your Meta Threads app authorised by the Threads account that publishes.',
            'why' => 'Publishes Threads posts directly from WordPress without routing through Publer, and lets the Channels screen verify the token.',
            'body' => 'Lets the site create and publish Threads text and image containers directly through the Threads Graph API.',
            'links' => [
                ['Meta Developers', 'https://developers.facebook.com/apps/'],
                ['Graph API Explorer', 'https://developers.facebook.com/tools/explorer/'],
                ['Access Token Debugger', 'https://developers.facebook.com/tools/debug/accesstoken/']
            ],
            'hint' => 'Set the Threads user ID under Publishing. Required scopes: threads_basic and threads_content_publish.',
            'optional' => true
        ],
        'twitter' => [
            'title' => 'X / Twitter direct publishing',
            'icon' => 'twitter',
            'keys' => ['twitter_access_token'],
            'owner' => 'You — your X / Twitter OAuth 2.0 developer app authorised by your account.',
            'why' => 'Publishes X / Twitter updates directly from WordPress via the v2 API and verifies account access on the Channels screen.',
            'body' => 'Lets the site send posts directly to X / Twitter with a reserved link budget inside 280 characters.',
            'links' => [
                ['X Developer Portal', 'https://developer.x.com/en/portal/dashboard'],
                ['Projects & Apps', 'https://developer.x.com/en/portal/projects-and-apps']
            ],
            'hint' => 'Add an OAuth 2.0 user access token with tweet.write and users.read scopes; optionally set your handle under Publishing.',
            'optional' => true
        ],
        'youtube' => [
            'title' => 'YouTube', 'icon' => 'video-alt3', 'optional' => true,
            'keys' => ['youtube_client_secret', 'youtube_refresh_token'],
            'extra' => ['youtube_client_id'],
            'owner' => 'Your Google Cloud project and the channel owner.',
            'why' => 'Upload videos and manage metadata, thumbnails and playlists.',
            'body' => 'Enable YouTube Data API v3 and create a Web application OAuth client.',
            'links' => [
                ['Google Cloud Credentials', 'https://console.cloud.google.com/apis/credentials'],
                ['OAuth consent screen', 'https://console.cloud.google.com/apis/credentials/consent'],
                ['YouTube Data API v3', 'https://console.cloud.google.com/apis/library/youtube.googleapis.com']
            ],
            'hint' => 'Register the redirect URI below, save the client ID and secret, then connect the channel.'
        ],
        'linkedin' => [
            'title' => 'LinkedIn direct publishing',
            'icon' => 'businessman',
            'keys' => ['linkedin_access_token'],
            'owner' => 'You — your LinkedIn developer app authorised by the publishing member or organisation.',
            'why' => 'Publishes LinkedIn article shares directly from WordPress via ugcPosts and verifies your member profile on the Channels screen.',
            'body' => 'Lets the site publish updates and article cards directly to LinkedIn without going through Publer.',
            'links' => [
                ['LinkedIn Developers', 'https://www.linkedin.com/developers/apps'],
                ['OAuth Token Generator', 'https://www.linkedin.com/developers/tools/oauth']
            ],
            'hint' => 'Set the LinkedIn author URN (or raw member ID) under Publishing. Required scopes: w_member_social, openid and profile.',
            'optional' => true
        ]
    ];

    /**
     * Step-by-step guide per card (7.116.0, P43): where the owner clicks to get the key, which
     * permissions it needs and where each part is pasted. Plain text only; the card escapes it.
     * Every card has one (checked by plugins/tests/keys.php), and the same steps are exposed by
     * documentation() so docs/library/noegle-guides-automatik-2026-12-10.md can follow the screen.
     */
    const GUIDES = [
        'youtube' => [
            'Enable YouTube Data API v3 and configure the OAuth consent screen in Google Cloud.',
            'Create a Web application client with the exact redirect URI shown here.',
            'Save the client ID and secret, then connect and authorize the intended channel.'
        ],
        'mwapi' => [
            'Sign in at api.mwapi.dev and top up the balance — a key without balance is refused, and the run stops at the first refusal without losing a post.',
            'Open api.mwapi.dev/keys, create a key named after this site, and copy it.',
            'Paste it in the MWAPI field on this card and save.',
            'Under Settings → AI pick a text model in "MWAPI text model". For images pick an image model in "MWAPI image model"; if the list only has text models, put an OpenAI key in AI Engine → Settings instead.',
            'Press "Test connections" below. The test only lists the models and spends nothing.'
        ],
        'openrouter' => [
            'Sign in at openrouter.ai and open Settings → Keys.',
            'Create a key named after this site, so it can be revoked on its own, and copy it (it starts with sk-or-).',
            'Paste it in the OpenRouter field on this card and save.',
            'Under Settings → AI set "Text AI" to OpenRouter, or keep MWAPI and let OpenRouter be the fallback.',
            'Optional: 10 USD of credit on the account raises the free-model limit from about 50 to about 1 000 calls a day.'
        ],
        'publer' => [
            'Only needed while Publer still posts for you. With facebook_direct, instagram_direct and pinterest_direct on, publish_mode can be set to direct and Publer cancelled.',
            'In Publer open Settings → API (needs Publer Business) and create a key.',
            'Paste it in the Publer field on this card; the workspace id goes under Settings → Publishing.',
            'Before switching a channel to direct, stop Publer\'s own automations for that account so nothing is posted twice.'
        ],
        'search' => [
            'Create a free account at serpapi.com.',
            'Open Dashboard → Your API key and copy the key.',
            'Paste it in the SerpApi field on this card and save. Articles are still written without it, only without live search data.'
        ],
        'bluesky' => [
            'In Bluesky open Settings → Privacy and security → App passwords and add one named after this site.',
            'Copy the app password (four groups of letters). Never use the account\'s own password.',
            'Paste it in the field on this card, and set the handle (name.bsky.social) under Settings → Publishing.',
            'An app password does not expire; revoke it in Bluesky if it ever leaks.'
        ],
        'mastodon' => [
            'On your instance open Preferences → Development → New application.',
            'Give it a name, tick the write:statuses and write:media scopes, and submit.',
            'Open the application and copy "Your access token".',
            'Paste it in the field on this card, and set the instance address under Settings → Publishing.'
        ],
        'pinterest' => [
            'Use a Pinterest business account and open developers.pinterest.com/apps. Create or select your developer app.',
            'Save the App ID under Settings → Publishing and the client secret on this card.',
            'Register the exact Redirect URI displayed below in the Pinterest developer portal for every WordPress site you connect.',
            'Choose and save Sandbox for Trial testing or Production for approved production access. Click Connect Pinterest and approve user_accounts:read, boards:read, boards:write, pins:read and pins:write.',
            'Fetch boards, select the board for this site and click Save board. Use Publish test pin only when you intend to create a pin.',
            'For direct publishing, enable pinterest_direct under Publishing. The refresh token renews the access token automatically; use Disconnect to remove the local authorization.'
        ],
        'instagram' => [
            'Make the Instagram account professional: Instagram → Settings → Account type → Business or Creator.',
            'In your Meta app (developers.facebook.com/apps) add the product Instagram → API setup with Instagram login.',
            'Under "Generate access tokens" add the account and sign in with it. Grant instagram_business_basic, instagram_business_content_publish and instagram_business_manage_insights.',
            'Copy the token and the account id (it starts with 1784).',
            'Paste the token on this card. Under Settings → Publishing set "Instagram account ID" to the id and the Graph host to graph.instagram.com — that token renews itself; a Facebook Login token does not.',
            'Make sure posts have an image source first (the post\'s own images, or an image model), then turn on instagram_direct.'
        ],
        'facebook' => [
            'At developers.facebook.com/apps create an app of type Business (one app can serve every site) and add Facebook Login for Business.',
            'In Graph API Explorer pick the app, choose a User token and tick pages_show_list, pages_read_engagement, pages_manage_posts and pages_manage_engagement. Generate and approve the page.',
            'In Access Token Debugger paste that token and choose Extend Access Token — it now lives 60 days.',
            'Back in Graph API Explorer, with the extended token, run GET /me/accounts. Each page has an access_token and an id. A page token taken from an extended user token does not expire — the debugger shows "Expires: Never".',
            'Paste the page token on this card, and the page id in "Facebook page id" under Settings → Publishing.',
            'When the first post should go out, turn on facebook_direct under Settings → Publishing.'
        ],
        'reddit' => [
            'Sign in to the Reddit account that should post and open reddit.com/prefs/apps.',
            'Choose "create app", type script, redirect uri http://localhost:8080, and create it.',
            'Copy the secret into the client secret field on this card. The app id (under the app name) and the username go under Forum & Reddit.',
            'Paste the account password here, or let the plugin write the refresh token itself after the first authorisation.'
        ],
        'telegram' => [
            'In Telegram message @BotFather, send /newbot and choose a name and a username ending in "bot".',
            'Copy the token BotFather replies with and paste it on this card.',
            'Send any message to your new bot, then open https://api.telegram.org/bot<TOKEN>/getUpdates in a browser and find "chat":{"id":…}.',
            'Save that number in "telegram_chat_id" under Settings → Publishing. One bot can serve every site.'
        ],
        'mcp' => [
            'Approve the MCP client for this site once in the browser (the client prints the address to open).',
            'Copy the refresh token from the client, or use the renew button under MCP access.',
            'Paste it on this card. For the nightly keep-alive in the site repo, save the same token as the repository secret NOVAMIRA_REFRESH_TOKEN.'
        ],
        'threads' => [
            'At developers.facebook.com/apps create or open a Meta app and add the Threads API use case.',
            'Grant the threads_basic and threads_content_publish scopes and authorise the Threads account that should publish.',
            'Copy the Threads access token into this card, and save the Threads user ID under Settings → Publishing.',
            'Run the connection test under Channels so threads_direct and channel publishing activate automatically.'
        ],
        'twitter' => [
            'At developer.x.com/en/portal/dashboard open your X Developer project and enable OAuth 2.0 with Read and Write permissions.',
            'Generate an OAuth 2.0 user access token with the tweet.write and users.read scopes.',
            'Paste the token into this card and optionally set your handle under Settings → Publishing.',
            'Run the connection test under Channels so twitter_direct activates automatically.'
        ],
        'linkedin' => [
            'At linkedin.com/developers/apps create an app and enable Share on LinkedIn plus Sign In with LinkedIn using OpenID Connect.',
            'Generate an access token with the w_member_social, openid and profile scopes.',
            'Paste the token into this card and save your LinkedIn author URN or raw member ID under Settings → Publishing.',
            'Run the connection test under Channels so linkedin_direct activates automatically.'
        ]
    ];

    /** The steps for one card, or [] when the card has none. */
    public static function guide(string $id): array {
        return array_values(array_map('strval', (array) (self::GUIDES[$id] ?? [])));
    }

    public static function init(): void {
        // The Settings form and the wizard write through options.php, not through SGAP_Settings::set(),
        // so the change log watches the options themselves; set() records directly for paths the
        // hook cannot see (the abilities, the REST tools, the token renewals).
        foreach (SGAP_Settings::SECRET_KEYS as $key) {
            add_action('update_option_sgap_' . $key, function ($old, $new) use ($key): void {
                self::record((string) $key, (string) $old, (string) $new);
            }, 10, 2);
            add_action('add_option_sgap_' . $key, function ($name, $new) use ($key): void {
                self::record((string) $key, '', (string) $new);
            }, 10, 2);
        }
    }

    /**
     * Records that a key changed, without ever keeping the key: length, a short hash and the time
     * are enough to see that a rotation happened and that it is the same value as before.
     * @return bool true when a new entry was written
     */
    public static function record(string $key, string $old, string $new): bool {
        if ($old === $new || !in_array($key, SGAP_Settings::SECRET_KEYS, true)) {
            return false;
        }
        // A constant in wp-config.php wins over the database, so a write there does not change
        // which key the plugin uses and must not look like a rotation on this screen.
        if (SGAP_Settings::constant_name($key) !== '') {
            return false;
        }
        $stamp = $new === '' ? 'cleared' : self::fingerprint($new);
        if ((self::$wrote[$key] ?? '') === $stamp) {
            unset(self::$wrote[$key]);
            return false;
        }
        self::$wrote[$key] = $stamp;
        $log = self::changes();
        $log[] = [
            'key' => $key,
            'at' => current_time('mysql'),
            'action' => $new === '' ? 'cleared' : ($old === '' ? 'set' : 'changed'),
            'chars' => strlen($new),
            'fingerprint' => self::fingerprint($new),
            'by' => self::actor()
        ];
        if (count($log) > self::MAX_CHANGES) {
            $log = array_slice($log, -self::MAX_CHANGES);
        }
        update_option(self::CHANGES, $log, false);
        delete_option(SGAP_KeyCheck::RESULT);
        self::flush($key);
        return true;
    }

    /** @return array<int,array{key:string,at:string,action:string,chars:int,fingerprint:string,by:string}> */
    public static function changes(): array {
        $log = get_option(self::CHANGES, []);
        return is_array($log) ? array_values(array_filter($log, 'is_array')) : [];
    }

    /** The most recent change for one key, or [] when it has never changed since it was saved. */
    public static function last_change(string $key): array {
        $found = [];
        foreach (self::changes() as $entry) {
            if ((string) ($entry['key'] ?? '') === $key) {
                $found = $entry;
            }
        }
        return $found;
    }

    /** First 8 hex characters of the value's hash: comparable without being the value. */
    public static function fingerprint(string $value): string {
        return $value === '' ? '' : substr(hash('sha256', $value), 0, 8);
    }

    /** Whose change it was, for the history line; never guessed beyond what the request knows. */
    private static function actor(): string {
        if (function_exists('wp_get_current_user')) {
            $user = wp_get_current_user();
            if (is_object($user) && !empty($user->user_login)) {
                return (string) $user->user_login;
            }
        }
        return function_exists('wp_doing_cron') && wp_doing_cron() ? 'cron' : 'system';
    }

    /**
     * Drops what was cached from the old value. Runs on every change, because a stale account list
     * or model list is how a rotation turns into a 401 that looks like a broken key.
     * @return string[] the transients that were cleared
     */
    public static function flush(string $key): array {
        $names = self::CACHE_MAP[$key] ?? [];
        foreach ($names as $name) {
            if (function_exists('delete_site_transient')) {
                delete_site_transient($name);
            }
            delete_transient($name);
        }
        delete_transient('sgap_dashboard_stats');
        self::$flushed = $names;
        return $names;
    }

    /** Transients cleared by the last change in this request. */
    public static function flushed(): array {
        return self::$flushed;
    }

    /**
     * Every key with the account it belongs to and why it exists — one row per key, the same text
     * the screen shows. The docs and the screen therefore cannot drift apart.
     * @return array<int,array{key:string,label:string,provider:string,title:string,owner:string,why:string,optional:bool,state:string,source:string}>
     */
    public static function documentation(): array {
        $rows = [];
        foreach (self::PROVIDERS as $id => $provider) {
            $state = self::status((string) $provider['keys'][0]);
            foreach ((array) $provider['keys'] as $key) {
                $rows[] = [
                    'key' => (string) $key,
                    'label' => (string) (SGAP_Setup::LABELS[$key] ?? $key),
                    'provider' => (string) $id,
                    'title' => (string) $provider['title'],
                    'owner' => trim((string) ($provider['owner'] ?? '')),
                    'why' => trim((string) ($provider['why'] ?? '')),
                    'optional' => !empty($provider['optional']),
                    'steps' => self::guide((string) $id),
                    'state' => $state['state'],
                    'source' => $state['state'] === 'empty' ? 'not set' : ($state['state'] === 'constant' ? 'wp-config.php' : 'database')
                ];
            }
        }
        return $rows;
    }

    /** Every key a card owns, in card order. */
    public static function covered(): array {
        $keys = [];
        foreach (self::PROVIDERS as $provider) {
            foreach ((array) $provider['keys'] as $key) {
                $keys[] = $key;
            }
        }
        return $keys;
    }

    /**
     * What is stored for one key. The value itself is never part of this: the screen can say
     * that a key is saved without ever putting it back in the HTML.
     * @return array{state:string,label:string,kind:string,detail:string}
     */
    public static function status(string $key): array {
        if ($const = SGAP_Settings::constant_name($key)) {
            return ['state' => 'constant', 'label' => 'wp-config.php', 'kind' => 'brass', 'detail' => 'Set as ' . $const . ' — edit it there, not here.'];
        }
        if (trim((string) SGAP_Settings::get($key, '')) !== '') {
            return ['state' => 'saved', 'label' => 'Saved', 'kind' => 'ok', 'detail' => 'Stored. Paste a new value to replace it, or leave the field empty to keep it.'];
        }
        return ['state' => 'empty', 'label' => 'Not set', 'kind' => '', 'detail' => ''];
    }

    /** How many keys are saved, for the summary line. */
    public static function tally(): array {
        $saved = 0;
        $total = 0;
        foreach (self::covered() as $key) {
            $total++;
            if (self::status($key)['state'] !== 'empty') {
                $saved++;
            }
        }
        return ['saved' => $saved, 'total' => $total];
    }

    /** The last key test, when there is one. */
    private static function last_test(): array {
        $result = get_option(SGAP_KeyCheck::RESULT);
        return is_array($result) ? $result : [];
    }

    /** One card: service, state, field, and where the key comes from. */
    private static function card(string $id, array $provider): string {
        $keys = (array) $provider['keys'];
        $state = self::status((string) $keys[0]);
        $empty = $state['state'] === 'empty';
        $pill = $empty
            ? ($provider['optional'] ?? false ? SGAP_UI::pill('Optional', '') : SGAP_UI::pill('Needed', 'warn'))
            : SGAP_UI::pill($state['label'], $state['kind']);
        $html = '<section class="sgap-keycard sgap-keycard--' . esc_attr($state['state']) . '">'
            . '<header class="sgap-key-head"><span class="sgap-key-icon"><span class="dashicons dashicons-' . esc_attr($provider['icon']) . '"></span></span>'
            . '<div class="sgap-key-title"><h3>' . esc_html($provider['title']) . '</h3><p>' . esc_html($provider['body']) . '</p></div>'
            . $pill . '</header>';
        $html .= '<div class="sgap-key-body">';
        foreach ($keys as $key) {
            $html .= '<div class="sgap-key-field"><label for="sgap_' . esc_attr($key) . '">' . esc_html(SGAP_Setup::LABELS[$key] ?? $key) . '</label>'
                . SGAP_Setup::field((string) $key) . '</div>';
        }
        foreach ((array) ($provider['extra'] ?? []) as $extra) {
            $html .= '<div class="sgap-key-field"><label for="sgap_' . esc_attr($extra) . '">' . esc_html(SGAP_Setup::LABELS[$extra] ?? $extra) . '</label>'
                . SGAP_Setup::field((string) $extra) . '</div>';
        }
        if ($id === 'pinterest') {
            $html .= SGAP_Pinterest::keys_controls();
        } elseif ($id === 'youtube') {
            $html .= SGAP_YouTube::keys_controls();
        }
        $test = $provider['test'] ?? '';
        if ($test !== '') {
            $result = self::last_test()[$test] ?? null;
            if (is_array($result) && ($result['ok'] ?? null) !== null) {
                $ok = !empty($result['ok']);
                $html .= '<p class="sgap-key-test">' . SGAP_UI::pill('Last test ' . ($ok ? '✓' : '✗'), $ok ? 'ok' : 'bad')
                    . ' <span>' . esc_html((string) ($result['message'] ?? '')) . '</span></p>';
            }
        }
        $destinations = $provider['links'];
        if ($id === 'mcp') {
            $destinations[] = ['MCP access', admin_url('admin.php?page=sgap-settings#mcp')];
        }
        if ($id === 'mastodon') {
            $instance = SGAP_Mastodon::instance();
            if ($instance !== '') {
                array_unshift($destinations, ['Your instance', $instance . '/settings/applications']);
            }
        }
        $connect = array_shift($destinations);
        $links = [];
        foreach ($destinations as [$label, $url]) {
            $links[] = '<a href="' . esc_url($url) . '" target="_blank" rel="noopener">' . esc_html($label) . ' <span class="dashicons dashicons-external" aria-hidden="true"></span></a>';
        }
        $steps = self::guide($id);
        if ($steps) {
            $html .= '<details class="sgap-key-guide"><summary>' . esc_html('Step-by-step guide (' . count($steps) . ' steps)') . '</summary><ol class="sgap-key-steps">';
            foreach ($steps as $step) {
                $html .= '<li>' . esc_html($step) . '</li>';
            }
            $html .= '</ol></details>';
        }
        $owner = trim((string) ($provider['owner'] ?? ''));
        $why = trim((string) ($provider['why'] ?? ''));
        if ($owner !== '' || $why !== '') {
            $html .= '<dl class="sgap-key-owner">'
                . ($owner !== '' ? '<dt>Belongs to</dt><dd>' . esc_html($owner) . '</dd>' : '')
                . ($why !== '' ? '<dt>Why it is here</dt><dd>' . esc_html($why) . '</dd>' : '')
                . '</dl>';
        }
        // A card can own several fields (Pinterest has three): show the newest change of them.
        $change = [];
        foreach ($keys as $owned) {
            $entry = self::last_change((string) $owned);
            if ($entry !== [] && (string) ($entry['at'] ?? '') >= (string) ($change['at'] ?? '')) {
                $change = $entry;
            }
        }
        if ($change !== []) {
            $when = (string) ($change['at'] ?? '');
            $history = ($change['action'] ?? '') === 'cleared'
                ? 'Removed ' . $when
                : 'Changed ' . $when . ' · ' . (int) ($change['chars'] ?? 0) . ' characters · fingerprint ' . (string) ($change['fingerprint'] ?? '');
            $html .= '<p class="sgap-key-history">' . SGAP_UI::pill('Key history', 'brass')
                . ' <span>' . esc_html($history . '. The fingerprint is a hash, never the key itself.') . '</span></p>';
        }
        $detail = $state['detail'] !== '' ? $state['detail'] : (string) ($provider['hint'] ?? '');
        $html .= '<footer class="sgap-key-foot"><p>' . esc_html($detail) . '</p>'
            . '<a class="button button-primary sgap-key-connect" href="' . esc_url($connect[1]) . '" target="_blank" rel="noopener"'
            . ' aria-label="' . esc_attr('Forbind til ' . $provider['title']) . '">Forbind</a>'
            . ($links ? '<nav class="sgap-key-links">' . implode('', $links) . '</nav>' : '') . '</footer>';
        return $html . '</div></section>';
    }

    /** The whole panel, rendered inside the settings form so options.php saves it as usual. */
    public static function panel(): void {
        $tally = self::tally();
        $result = self::last_test();
        echo '<div class="sgap-keys-top"><div><h2>Keys</h2><p class="sgap-sub">Every key the plugin uses, in one place. Each card says whose account it is and what stops working without it. Nothing is ever shown again after it is saved — paste a new value to replace it, or leave the field empty to keep what is stored.</p></div>'
            . '<div class="sgap-keys-tally">' . SGAP_UI::pill($tally['saved'] . ' of ' . $tally['total'] . ' saved', $tally['saved'] === $tally['total'] ? 'ok' : 'brass') . '</div></div>';
        echo '<div class="sgap-keys">';
        foreach (self::PROVIDERS as $id => $provider) {
            echo self::card((string) $id, $provider);
        }
        echo '</div>';
        echo '<details class="sgap-key-owners"><summary>Who owns each key — and why it is here</summary>'
            . '<p class="sgap-sub">Every account below is yours: the plugin never creates an account, never borrows one and never shares one between sites. A key is stored on this site only — in the database, or in <code>wp-config.php</code> when you prefer that — and the screen can tell you that it is saved without ever showing it again.</p>'
            . '<table class="widefat striped"><thead><tr><th>Key</th><th>Belongs to</th><th>Why it is here</th><th>Required</th></tr></thead><tbody>';
        foreach (self::documentation() as $row) {
            echo '<tr class="sgap-key-owner-row"><td><strong>' . esc_html($row['label']) . '</strong><br><code>' . esc_html($row['key']) . '</code></td>'
                . '<td>' . esc_html($row['owner']) . '</td><td>' . esc_html($row['why']) . '</td>'
                . '<td>' . ($row['optional'] ? 'Optional' : 'Yes') . '</td></tr>';
        }
        echo '</tbody></table></details>';
        echo '<div class="sgap-key-testbar"><button type="button" class="button" id="sgap-test-keys"><span class="dashicons dashicons-yes-alt"></span>Test connections</button>'
            . '<span class="sgap-key-testout" id="sgap-test-keys-out">'
            . (isset($result['ai']['message']) ? esc_html('AI: ' . $result['ai']['message']) : '')
            . (isset($result['publer']['message']) ? ' ' . esc_html('Publer: ' . $result['publer']['message']) : '')
            . '</span></div>';
        $cfg = ['ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('sgap_setup')];
        // "Test connections" ligger i assets/pages/setup.js sammen med resten af siden.
    }
}
