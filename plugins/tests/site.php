<?php
/**
 * P25 (7.96.0): the AI prompts are written for the site the plugin runs on (SGAP_Site), not for
 * steamgears.eu. Ported from p18-flere-sites. Required from smoke.php, so the stubs and check() are here.
 */

if (!function_exists('get_locale')) {
    function get_locale() { return $GLOBALS['test_locale'] ?? 'en_US'; }
}
$p25_saved = $GLOBALS['opts'];
unset($GLOBALS['opts']['sgap_site_about'], $GLOBALS['opts']['sgap_site_voice'], $GLOBALS['opts']['sgap_content_language']);

check('7.96 site: the module is loaded by the plugin',
    str_contains(file_get_contents(__DIR__ . '/../steamgears-autopilot/steamgears-autopilot.php'), "require_once __DIR__ . '/includes/site.php';"));
check('7.96 site: the domain is read from home_url without www', SGAP_Site::domain() === 'steamgears.eu' && SGAP_Site::is_home());
check('7.96 site: steamgears.eu keeps the old about and voice text as its default',
    SGAP_Site::about() === SGAP_Site::HOME_ABOUT && SGAP_Site::voice() === SGAP_Site::HOME_VOICE);
$p25_home = SGAP_AI::system();
check('7.96 site: on steamgears.eu the social prompt keeps its old wording (Victorian voice, English)',
    str_contains($p25_home, 'steampunk costumes') && str_contains($p25_home, 'Victorian') && str_contains($p25_home, 'Write in English'));
check('7.96 site: the locale gives the language (da_DK = Danish, nb_NO = Norwegian, unknown = English)',
    SGAP_Site::language_of_locale('da_DK') === 'Danish' && SGAP_Site::language_of_locale('nb_NO') === 'Norwegian'
    && SGAP_Site::language_of_locale('xx') === 'English');

// brygguiden.dk: a Danish coffee site without WooCommerce and without the owner's own texts.
$GLOBALS['test_home_host'] = 'www.brygguiden.dk';
$GLOBALS['test_bloginfo'] = ['name' => 'Kaffeguiden', 'description' => 'Find det rigtige kaffegrej'];
$GLOBALS['test_locale'] = 'da_DK';
check('7.96 site: another site is recognised by its own domain', SGAP_Site::domain() === 'brygguiden.dk' && !SGAP_Site::is_home()
    && SGAP_Site::label() === 'Kaffeguiden (brygguiden.dk)');
check('7.96 site: without a setting the language is the WordPress locale', SGAP_Site::language() === 'Danish');
$p25_sys = SGAP_AI::system();
check('7.96 site: on another site the social prompt names that site, its tagline and its language, nothing about steampunk',
    str_contains($p25_sys, 'Kaffeguiden (brygguiden.dk)') && str_contains($p25_sys, 'Find det rigtige kaffegrej')
    && str_contains($p25_sys, 'Write in Danish') && !str_contains($p25_sys, 'steampunk') && !str_contains($p25_sys, 'Victorian')
    && !str_contains($p25_sys, 'steamgears.eu'));
check('7.96 site: the translator and the article prompt name the site',
    str_contains(SGAP_Locales::system(), 'Kaffeguiden (brygguiden.dk)')
    && str_contains(SGAP_Studio::prompt(['type' => 'article', 'topic' => 'Kaffekværn', 'keyword' => '', 'length' => 'medium', 'language' => 'Danish', 'notes' => ''], []), 'brygguiden.dk')
    && !str_contains(SGAP_Studio::prompt(['type' => 'article', 'topic' => 'Kaffekværn', 'keyword' => '', 'length' => 'medium', 'language' => 'Danish', 'notes' => ''], []), 'steamgears.eu'));
$GLOBALS['opts']['sgap_site_about'] = 'a Danish guide to coffee at home';
$GLOBALS['opts']['sgap_site_voice'] = 'friendly and practical';
$GLOBALS['opts']['sgap_content_language'] = 'English';
check('7.96 site: the owner\'s texts and language setting win over the defaults',
    SGAP_Site::about() === 'a Danish guide to coffee at home' && SGAP_Site::voice() === 'friendly and practical' && SGAP_Site::language() === 'English'
    && str_contains(SGAP_AI::system(), 'friendly and practical'));
check('7.96 site: info() has domain, language and shop for /snapshot',
    ['domain', 'name', 'about', 'voice', 'language', 'shop', 'home'] === array_keys(SGAP_Site::info()) && SGAP_Site::info()['domain'] === 'brygguiden.dk');
unset($GLOBALS['test_home_host'], $GLOBALS['test_bloginfo'], $GLOBALS['test_locale']);

$p25_src = '';
foreach (['generator', 'editor', 'locales', 'evergreen', 'studio', 'site-seo', 'automation', 'chat', 'profiles'] as $p25_f) {
    $p25_src .= file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/' . $p25_f . '.php');
}
check('7.96 site: no AI prompt has steamgears.eu or "Write in English" written in any more',
    !preg_match('/(on|for) steamgears\.eu/', $p25_src) && !str_contains($p25_src, 'Write in English') && !str_contains($p25_src, 'small Danish POD shop')
    && !str_contains($p25_src, 'SGAP_AI::SYSTEM'));
check('7.96 site: the settings know site_about and site_voice, with help text',
    in_array('site_about', SGAP_Settings::TEXT_KEYS, true) && in_array('site_voice', SGAP_Settings::SECTIONS['AI'], true)
    && isset(SGAP_Settings::HELP['site_about'], SGAP_Settings::HELP['site_voice']));
check('7.96 site: /snapshot carries the site info', str_contains(file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/core.php'), "'site' => SGAP_Site::info(),"));
$GLOBALS['opts'] = $p25_saved;

// Codex P2 on #34: the translation source follows the language the captions are written in.
$p25_saved = $GLOBALS['opts'];
unset($GLOBALS['opts']['sgap_content_language']);
$GLOBALS['opts']['sgap_locale_source'] = 'en';
$GLOBALS['test_locale'] = 'da_DK';
check('7.96 site: on a Danish site the translation source is Danish, not the saved default en',
    SGAP_Site::language_code() === 'da' && SGAP_Locales::source() === 'da' && SGAP_Locales::codes('en,de') === ['en', 'de']);
$GLOBALS['test_locale'] = 'en_US';
check('7.96 site: on an English site English stays the source and is not its own variant',
    SGAP_Locales::source() === 'en' && SGAP_Locales::codes('en,de') === ['de']);
$GLOBALS['opts']['sgap_content_language'] = 'Klingon';
$GLOBALS['opts']['sgap_locale_source'] = 'sv';
check('7.96 site: an unknown language name falls back to the saved source setting',
    SGAP_Site::language_code() === '' && SGAP_Locales::source() === 'sv');
unset($GLOBALS['test_locale']);
$GLOBALS['opts'] = $p25_saved;
