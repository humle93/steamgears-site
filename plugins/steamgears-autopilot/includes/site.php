<?php
/**
 * SGAP_Site — what site the plugin is installed on (7.96.0, P25; first built as 7.92.0 on p18-flere-sites).
 *
 * Before 7.96 every AI prompt said "steamgears.eu, a steampunk shop" and "Write in English", so the
 * plugin wrote steampunk posts in English on any other site it was installed on (it runs on
 * brygguiden.dk, a Danish coffee guide, too). This class reads the site instead: name, domain,
 * language, and two optional texts the owner can set
 * (site_about, site_voice). steamgears.eu keeps its exact old wording as its default, so nothing
 * changes there.
 *
 * @package Steamgears_Autopilot
 */

if (!defined('ABSPATH')) {
    exit;
}

class SGAP_Site {
    /** The site the plugin was written for. Its defaults are the wording the prompts had before 7.96. */
    const HOME_DOMAIN = 'steamgears.eu';
    const HOME_ABOUT = 'a blog for steampunk costumes, accessories and DIY guides';
    const HOME_VOICE = 'enthusiastic, knowledgeable, a touch of Victorian flair, never cheesy or pushy';
    const DEFAULT_VOICE = 'friendly, knowledgeable and practical, never cheesy or pushy';

    /** WordPress locale prefix => language name the AI understands. */
    const LANGUAGES = [
        'da' => 'Danish', 'en' => 'English', 'de' => 'German', 'sv' => 'Swedish', 'nb' => 'Norwegian',
        'nn' => 'Norwegian', 'fi' => 'Finnish', 'nl' => 'Dutch', 'fr' => 'French', 'es' => 'Spanish',
        'it' => 'Italian', 'pt' => 'Portuguese', 'pl' => 'Polish', 'is' => 'Icelandic',
    ];

    /** Host of the site without "www.", e.g. "brygguiden.dk". */
    public static function domain(): string {
        $host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
        return (string) preg_replace('/^www\./', '', $host);
    }

    public static function is_home(): bool {
        return self::domain() === self::HOME_DOMAIN;
    }

    /** The site title, or the domain when the title is empty. */
    public static function name(): string {
        $name = trim(wp_strip_all_tags(html_entity_decode((string) get_bloginfo('name'), ENT_QUOTES, 'UTF-8')));
        return $name !== '' ? $name : self::domain();
    }

    /** "Kaffeguiden (brygguiden.dk)"; just the domain when the title is the domain. */
    public static function label(): string {
        $name = self::name();
        return strcasecmp($name, self::domain()) === 0 ? $name : $name . ' (' . self::domain() . ')';
    }

    /** One line on what the site is about: the owner's text, else the old text on steamgears.eu, else the tagline. */
    public static function about(): string {
        $own = trim((string) SGAP_Settings::get('site_about', ''));
        if ($own !== '') {
            return $own;
        }
        if (self::is_home()) {
            return self::HOME_ABOUT;
        }
        $tagline = trim(wp_strip_all_tags(html_entity_decode((string) get_bloginfo('description'), ENT_QUOTES, 'UTF-8')));
        return $tagline !== '' ? 'a website: ' . $tagline : 'a website';
    }

    public static function voice(): string {
        $own = trim((string) SGAP_Settings::get('site_voice', ''));
        if ($own !== '') {
            return $own;
        }
        return self::is_home() ? self::HOME_VOICE : self::DEFAULT_VOICE;
    }

    /** Content language: the setting when it is filled in, else the WordPress locale (da_DK => Danish). */
    public static function language(): string {
        $own = trim((string) SGAP_Settings::get('content_language', ''));
        if ($own !== '') {
            return $own;
        }
        return self::language_of_locale(function_exists('get_locale') ? (string) get_locale() : 'en_US');
    }

    public static function language_of_locale(string $locale): string {
        $prefix = strtolower(substr($locale, 0, 2));
        return self::LANGUAGES[$prefix] ?? 'English';
    }

    /** Language tag of language() ("Danish" => "da"), or '' when the name is not a known language. */
    public static function language_code(): string {
        $code = array_search(strtolower(self::language()), array_map('strtolower', self::LANGUAGES), true);
        return is_string($code) ? $code : '';
    }

    /** "Kaffeguiden (brygguiden.dk), a website: Find det rigtige kaffegrej" — the subject of most prompts. */
    public static function intro(): string {
        return self::label() . ', ' . self::about();
    }

    /** Recommended defaults per site domain (P43). */
    const PRESETS = [
        'steamgears.eu' => [
            'language' => 'English',
            'about' => self::HOME_ABOUT,
            'voice' => self::HOME_VOICE,
            'channels' => ['pinterest', 'instagram', 'facebook', 'threads', 'bluesky'],
            'reddit_default_sub' => 'steampunk',
            'reddit_radar_subs' => 'steampunk,cosplay',
            'reddit_keywords' => 'steampunk,cosplay,goggles,top hat,brass',
        ],
        'brygguiden.dk' => [
            'language' => 'Danish',
            'about' => 'en dansk guide og testblog om kaffe, kaffemaskiner, kværne og bryggeudstyr til hjemmebaristaer',
            'voice' => 'saglig, nørdet på den rolige måde og jordnær på dansk, uden tom reklamesnak',
            'channels' => ['pinterest', 'instagram', 'facebook', 'threads', 'linkedin'],
            'reddit_default_sub' => 'espresso',
            'reddit_radar_subs' => 'espresso,Coffee,pourover',
            'reddit_keywords' => 'espresso,kaffekværn,kaffemaskine,pour over,bønner',
        ],
        'warpstorm.online' => [
            'language' => 'English',
            'about' => 'a miniatures, tabletop wargaming, lore, hobby painting and sci-fi gaming guide site',
            'voice' => 'sharp, practical and enthusiastic like an experienced tabletop hobbyist, never cheesy or clickbaity',
            'channels' => ['pinterest', 'instagram', 'twitter', 'threads', 'bluesky'],
            'reddit_default_sub' => 'Warhammer40k',
            'reddit_radar_subs' => 'Warhammer40k,minipainting,killteam',
            'reddit_keywords' => 'miniatures,painting,terrain,army list,tabletop,sci-fi',
        ],
        'photonsleep.com' => [
            'language' => 'English',
            'about' => 'an evidence-based sleep science, circadian lighting, red light therapy and bedroom recovery guide',
            'voice' => 'calm, clear, evidence-grounded and practical without medical hype or exaggerated claims',
            'channels' => ['pinterest', 'instagram', 'facebook', 'threads', 'linkedin'],
            'reddit_default_sub' => 'sleep',
            'reddit_radar_subs' => 'sleep,insomnia,HubermanLab',
            'reddit_keywords' => 'sleep,circadian,red light,melatonin,blue light,recovery',
        ],
    ];

    /** Returns the preset for the active or given domain, or [] when unknown. */
    public static function preset(?string $domain = null): array {
        $host = strtolower(trim((string) ($domain !== null && $domain !== '' ? $domain : self::domain())));
        $host = (string) preg_replace('/^www\./', '', $host);
        if ($host === '' || !isset(self::PRESETS[$host])) {
            return [];
        }
        return ['domain' => $host] + self::PRESETS[$host];
    }

    /**
     * Applies the preset for the current site. With $overwrite = false only empty or untouched
     * install-default fields are written so existing custom owner edits are preserved.
     */
    public static function apply_preset(bool $overwrite = false, ?string $domain = null): array {
        $preset = self::preset($domain);
        if (!$preset) {
            return ['domain' => self::domain(), 'applied' => [], 'skipped' => [], 'channels' => []];
        }
        $map = [
            'content_language' => (string) $preset['language'],
            'site_about' => (string) $preset['about'],
            'site_voice' => (string) $preset['voice'],
            'channels' => implode(',', (array) $preset['channels']),
            'reddit_default_sub' => (string) $preset['reddit_default_sub'],
            'reddit_radar_subs' => (string) $preset['reddit_radar_subs'],
            'reddit_keywords' => (string) $preset['reddit_keywords'],
        ];
        $defaults = class_exists('SGAP_Install') ? SGAP_Install::DEFAULTS : [];
        $applied = [];
        $skipped = [];
        foreach ($map as $key => $value) {
            $current = trim((string) SGAP_Settings::get($key, ''));
            $default = trim((string) ($defaults['sgap_' . $key] ?? ''));
            if ($overwrite || $current === '' || $current === $default) {
                SGAP_Settings::set($key, $value);
                $applied[] = $key;
            } else {
                $skipped[] = $key;
            }
        }
        return [
            'domain' => (string) $preset['domain'],
            'applied' => $applied,
            'skipped' => $skipped,
            'channels' => (array) $preset['channels'],
        ];
    }

    /**
     * Read-only Cookie Consent / CMP & AdSense preflight readiness (Complianz, CookieYes, etc.).
     * Never guesses: checks active CMP constants/plugins, published privacy policy page, and HTTPS.
     */
    public static function consent_status(): array {
        $active_plugins = get_option('active_plugins', []);
        $plugin_list = is_array($active_plugins) ? implode(' ', array_map('strval', $active_plugins)) : '';
        $provider = 'none';
        $cmp_active = false;

        if (defined('cmplz_version') || class_exists('COMPLIANZ') || str_contains($plugin_list, 'complianz-gdpr/')) {
            $provider = 'complianz';
            $cmp_active = true;
        } elseif (defined('CKY_APP_URL') || str_contains($plugin_list, 'cookie-law-info/') || str_contains($plugin_list, 'cookieyes')) {
            $provider = 'cookieyes';
            $cmp_active = true;
        } elseif (defined('COOKIEBOT_ADDONS_DIR') || str_contains($plugin_list, 'cookiebot/')) {
            $provider = 'cookiebot';
            $cmp_active = true;
        } elseif (function_exists('is_plugin_active')) {
            if (is_plugin_active('complianz-gdpr/complianz-gpdr.php') || is_plugin_active('complianz-gdpr-premium/complianz-gpdr-premium.php')) {
                $provider = 'complianz';
                $cmp_active = true;
            } elseif (is_plugin_active('cookie-law-info/cookie-law-info.php')) {
                $provider = 'cookieyes';
                $cmp_active = true;
            }
        }

        $privacy_page_id = (int) get_option('wp_page_for_privacy_policy', 0);
        $privacy_published = false;
        if ($privacy_page_id > 0 && function_exists('get_post_status')) {
            $privacy_published = get_post_status($privacy_page_id) === 'publish';
        }
        if (!$privacy_published && function_exists('get_page_by_path')) {
            foreach (['privatlivspolitik', 'privacy-policy', 'cookiepolitik', 'cookie-policy'] as $slug) {
                $page = get_page_by_path($slug, defined('OBJECT') ? OBJECT : 'OBJECT', 'page');
                if (is_object($page) && !empty($page->ID) && ($page->post_status ?? '') === 'publish') {
                    $privacy_published = true;
                    break;
                }
            }
        }

        $https = (function_exists('is_ssl') && is_ssl()) || str_starts_with(strtolower((string) home_url('/')), 'https://');
        return [
            'provider' => $provider,
            'active' => $cmp_active,
            'privacy_policy_published' => $privacy_published,
            'https' => $https,
            'adsense_ready' => $cmp_active && $privacy_published && $https,
        ];
    }

    /** Snapshot for the self-check, the REST snapshot and Command Center. */
    public static function info(): array {
        return [
            'domain' => self::domain(), 'name' => self::name(), 'about' => self::about(), 'voice' => self::voice(),
            'language' => self::language(), 'home' => self::is_home(),
        ];
    }
}
