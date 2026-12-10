<?php
/**
 * Assets and UI — the stylesheet is a file now, not 40 KB of <head>.
 *
 * Before 7.65.2 every plugin page carried its whole stylesheet inline, plus menu CSS/JS on
 * every admin page and a submit script per page. Nothing was cacheable, and a CSS-only fix
 * still meant a byte-identical page payload. The rules below keep it that way: assets live
 * in assets/, they are enqueued only where they are used, and no include may echo a <style>.
 *
 * Run through the smoke test: php plugins/tests/smoke.php
 */

if (!function_exists('plugins_url')) {
    function plugins_url($path = '', $file = '') {
        return 'https://steamgears.eu/wp-content/plugins/steamgears-autopilot/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('wp_enqueue_style')) {
    function wp_enqueue_style($handle, $src = '', $deps = [], $ver = false, $media = 'all') {
        $GLOBALS['enqueued_styles'][$handle] = $src;
    }
}
if (!function_exists('wp_enqueue_script')) {
    function wp_enqueue_script($handle, $src = '', $deps = [], $ver = false, $footer = false) {
        $GLOBALS['enqueued_scripts'][$handle] = $src;
    }
}

$assets = SGAP_PATH . 'assets/';
$dir    = $assets;

check('assets: admin.css findes og er ikke tom', is_readable($dir . 'admin.css') && filesize($dir . 'admin.css') > 30000);
check('assets: menu.css findes', is_readable($dir . 'menu.css') && filesize($dir . 'menu.css') > 30);
check('assets 7.119: menu.js er væk — der er ingen fold at åbne', !file_exists($dir . 'menu.js'));
check('assets: admin.js findes', is_readable($dir . 'admin.js') && filesize($dir . 'admin.js') > 150);

$css = (string) file_get_contents($dir . 'admin.css');
check('assets: stylesheet() læser filen, ikke en PHP-streng', SGAP_UI::stylesheet() === $css);
check('assets: stylesheet() har ingen <style>-wrapper', !str_contains($css, '<style') && !str_contains($css, '</style>'));
check('assets: stylesheet() har ingen <script>', !str_contains($css, '<script'));
check('assets: CSS starter med .sgap', str_starts_with(ltrim($css), '.sgap'));
check('assets: kort og felter er stadig stylet', str_contains($css, '.sgap .sgap-card') && str_contains($css, '.sgap .sgap-stat'));
check('assets: synligt fokus på alle kontroller', str_contains($css, ':focus-visible'));
check('assets: smalle skærme har egne regler', str_contains($css, '@media (max-width:782px)'));
check('assets: tabeller kan scrolles på mobil', str_contains($css, 'overflow-x:auto'));
check('assets: reduceret bevægelse respekteres', str_contains($css, 'prefers-reduced-motion'));

$menu_css = (string) file_get_contents($dir . 'menu.css');
check('menu: styling rammer kun adminmenuen', str_contains($menu_css, '#adminmenu') && !str_contains($menu_css, '<style'));
check('menu 7.119: skjulte sider er skjult i menuen', str_contains($menu_css, 'li.sgap-menu-hidden') && str_contains($menu_css, 'display:none'));


$admin_js = (string) file_get_contents($dir . 'admin.js');
check('admin.js: ventetilstand på knapper', str_contains($admin_js, 'disabled=true') && str_contains($admin_js, 'admin-post.php'));
check('admin.js: ingen script-tags i filen', !str_contains($admin_js, '<script'));

// Ingen include-fil må sende CSS eller JavaScript ind i <head> igen. Det ene <script>
// der er tilbage er JSON-LD, som er data og ikke kode.
$inline_styles = [];
$inline_scripts = 0;
$ld_json = 0;
$all = '';
foreach (glob(SGAP_PATH . 'includes/*.php') as $file) {
    $body = (string) file_get_contents($file);
    $all .= $body;
    if (str_contains($body, "echo '<style")) {
        $inline_styles[] = basename($file);
    }
    $inline_scripts += substr_count($body, "echo '<script");
    $ld_json += substr_count($body, "'<script type=\"application/ld+json\">");
}
check('assets: ingen include echoer <style>', $inline_styles === []);
check('assets: ingen include echoer et <script>', $inline_scripts === 0);
check('assets: kun JSON-LD står tilbage som <script>', substr_count($all, "'<script") === $ld_json && $ld_json > 0);
check('menu: menu-CSS er ikke inline længere', !str_contains((string) file_get_contents(SGAP_PATH . 'includes/admin-menu.php'), '<style'));

// Sidernes adfærd ligger i assets/pages/ — én fil pr. side, ingen script-tags i filen.
$page_files = ['studio', 'tools', 'chat', 'dashboard', 'setup', 'seo'];
foreach ($page_files as $name) {
    $path = SGAP_PATH . 'assets/pages/' . $name . '.js';
    check("page: {$name}.js findes og har kode", is_readable($path) && filesize($path) > 400);
    check("page: {$name}.js har ingen script-tags", !str_contains((string) file_get_contents($path), '<script'));
}

// Kontrakten: filen enqueues i footeren, og konfigurationen følger med som ét objekt.
$GLOBALS['enqueued_scripts'] = [];
$GLOBALS['localized'] = [];
SGAP_Assets::page_script('demo', 'SGAP_DEMO', ['nonce' => 'abc', 'rows' => [1, 2]]);
check('page_script: enqueuer assets/pages/<navn>.js', str_ends_with((string) ($GLOBALS['enqueued_scripts']['sgap-page-demo'] ?? ''), '/assets/pages/demo.js'));
check('page_script: konfigurationen bliver et JS-objekt', ($GLOBALS['localized']['sgap-page-demo']['SGAP_DEMO']['nonce'] ?? '') === 'abc' && ($GLOBALS['localized']['sgap-page-demo']['SGAP_DEMO']['rows'] ?? []) === [1, 2]);
check('page_script: versionen er filens mtime når filen findes', ctype_digit(SGAP_Assets::version('pages/chat.js')));
$GLOBALS['enqueued_scripts'] = [];
$GLOBALS['localized'] = [];
SGAP_Assets::page_script('seo', 'SGAP_SEO');
check('page_script: uden konfiguration kommer der ingen localize', isset($GLOBALS['enqueued_scripts']['sgap-page-seo']) && !isset($GLOBALS['localized']['sgap-page-seo']));

// Skærmgenkendelsen er ren og skal ikke ramme andre sider i wp-admin.
check('screen: pluginets hovedside', SGAP_Assets::is_plugin_screen('toplevel_page_steamgears-autopilot'));
check('screen: pluginets underside', SGAP_Assets::is_plugin_screen('steamgears-autopilot_page_sgap-studio'));
check('screen: andet plugin med sgap-slug', SGAP_Assets::is_plugin_screen('admin_page_sgap-chat'));
check('screen: indlæg er ikke pluginets', !SGAP_Assets::is_plugin_screen('edit.php'));
check('screen: plugins-listen er ikke pluginets', !SGAP_Assets::is_plugin_screen('plugins.php'));
check('screen: dashboardet er ikke pluginets', !SGAP_Assets::is_plugin_screen('index.php'));
check('screen: tom hook er ikke pluginets', !SGAP_Assets::is_plugin_screen(''));

// Enqueue-kontrakten: menu overalt, side-assets kun på pluginets sider.
$GLOBALS['enqueued_styles'] = [];
$GLOBALS['enqueued_scripts'] = [];
SGAP_Assets::enqueue('edit.php');
check('enqueue: menu-CSS på en fremmed side', isset($GLOBALS['enqueued_styles'][SGAP_Assets::MENU_STYLE]));
check('enqueue 7.119: intet menu-JS længere', !isset($GLOBALS['enqueued_scripts']['sgap-menu']));
check('enqueue: ingen side-CSS på en fremmed side', !isset($GLOBALS['enqueued_styles'][SGAP_Assets::STYLE]));
check('enqueue 7.119: ingen status-CSS på en fremmed side', !isset($GLOBALS['enqueued_styles'][SGAP_Assets::STATUS_STYLE]));

$status_css_path = $dir . 'status.css';
$status_css = is_readable($status_css_path) ? (string) file_get_contents($status_css_path) : '';
$status_lines = $status_css !== '' ? count(file($status_css_path)) : 0;
check('assets 7.119: status.css findes under 150 linjer med lys/kontrast og uden HTML-tags',
    $status_css !== ''
    && $status_lines > 10
    && $status_lines < 150
    && str_contains($status_css, 'prefers-color-scheme')
    && str_contains($status_css, 'forced-colors')
    && !str_contains($status_css, '<style')
    && !str_contains($status_css, '<script')
);

$GLOBALS['enqueued_styles'] = [];
$GLOBALS['enqueued_scripts'] = [];
SGAP_Assets::enqueue('toplevel_page_steamgears-autopilot');
check('enqueue: side-CSS på pluginets side', isset($GLOBALS['enqueued_styles'][SGAP_Assets::STYLE]));
check('enqueue 7.119: status-CSS på Status', isset($GLOBALS['enqueued_styles'][SGAP_Assets::STATUS_STYLE]));
check('enqueue: side-JS på pluginets side', isset($GLOBALS['enqueued_scripts'][SGAP_Assets::SCRIPT]));
check('enqueue: CSS-version er filens mtime', ctype_digit(SGAP_Assets::version('admin.css')));
check('enqueue: URL peger på assets/admin.css', str_ends_with(SGAP_Assets::url('admin.css'), '/assets/admin.css'));

$GLOBALS['enqueued_styles'] = [];
SGAP_Assets::enqueue('steamgears_page_sgap-settings');
check('enqueue 7.119: status-CSS på Settings (steamgears_page_sgap-settings)', isset($GLOBALS['enqueued_styles'][SGAP_Assets::STATUS_STYLE]));

$GLOBALS['enqueued_styles'] = [];
SGAP_Assets::enqueue('autopilot_page_sgap-settings');
check('enqueue 7.119: status-CSS på Settings', isset($GLOBALS['enqueued_styles'][SGAP_Assets::STATUS_STYLE]));

$GLOBALS['enqueued_styles'] = [];
SGAP_Assets::enqueue('steamgears_page_sgap-queue');
check('enqueue 7.119: ingen status-CSS på Queue', !isset($GLOBALS['enqueued_styles'][SGAP_Assets::STATUS_STYLE]));

$GLOBALS['enqueued_styles'] = [];
SGAP_Assets::enqueue('autopilot_page_sgap-system');
check('enqueue 7.119: side-CSS men ikke status-CSS på System',
    isset($GLOBALS['enqueued_styles'][SGAP_Assets::STYLE])
    && !isset($GLOBALS['enqueued_styles'][SGAP_Assets::STATUS_STYLE])
);

// UI::css() må ikke længere printe noget.
ob_start();
SGAP_UI::css();
$printed = ob_get_clean();
check('ui: css() printer intet i <head>', $printed === '');
