<?php
/**
 * Værn: selvopdateringen læser en GitHub-udgivelse, kræver en SHA-256 og fejler højlydt.
 *
 * Kører uden WordPress (stubs nedenfor) og uden netværk. Hver regel har sin egen prøve:
 *
 *   * udgivelsen er kilden — version, pakke og noter kommer fra releases/latest,
 *   * en udgivelse uden zip-asset giver en fejl, ikke et dødt pakkelink,
 *   * netværksfejl, HTTP-fejl og ugyldig JSON giver en fejl der kan læses af et menneske,
 *   * checksummen hentes ved siden af pakken; mangler den, eller passer den ikke,
 *     afbrydes installationen før noget røres,
 *   * en pakke der ikke er vores egen røres ikke.
 *
 * Usage: php plugins/tests/updater_release.php
 */
declare(strict_types=1);

define('ABSPATH', __DIR__.'/fixtures/');
define('HOUR_IN_SECONDS', 3600);
define('MINUTE_IN_SECONDS', 60);
define('SGAP_VERSION', '9.9.9');
define('SGAP_FILE', __DIR__.'/../steamgears-autopilot/steamgears-autopilot.php');

$GLOBALS['site_transients'] = [];
/** url => ['code' => int, 'body' => string]; en url der ikke står her svarer som netværksfejl. */
$GLOBALS['http'] = [];
$GLOBALS['requests'] = [];
$GLOBALS['download'] = null;

function plugin_basename($f) { return 'steamgears-autopilot/steamgears-autopilot.php'; }
function add_filter(...$a) {}
function add_action(...$a) {}
function current_user_can($c) { return true; }
function admin_url($p = '') { return 'https://example.test/wp-admin/'.$p; }
function get_site_transient($k) { return $GLOBALS['site_transients'][$k] ?? false; }
function set_site_transient($k, $v, $exp = 0) { $GLOBALS['site_transients'][$k] = $v; return true; }
function delete_site_transient($k) { unset($GLOBALS['site_transients'][$k]); return true; }
function delete_transient($k) { return true; }
function wp_remote_get($url, $args = []) {
    $GLOBALS['requests'][] = $url;
    if (!isset($GLOBALS['http'][$url])) {
        return new WP_Error('http_request_failed', 'cURL error 6: Could not resolve host');
    }
    $answer = $GLOBALS['http'][$url];
    return ['response' => ['code' => (int) $answer['code']], 'body' => (string) ($answer['body'] ?? '')];
}
function wp_remote_retrieve_response_code($r) { return (int) ($r['response']['code'] ?? 0); }
function wp_remote_retrieve_body($r) { return (string) ($r['body'] ?? ''); }
function is_wp_error($v) { return $v instanceof WP_Error; }
class WP_Error {
    public function __construct(public $code = '', public $message = '', public $data = []) {}
    public function get_error_message() { return (string) $this->message; }
}
function esc_html($s) { return htmlspecialchars((string) $s); }
function esc_url($s) { return (string) $s; }
/** WordPress' download_url — her en fil der allerede ligger klar. */
function download_url($package, $timeout = 300) { return $GLOBALS['download']; }

require __DIR__.'/../steamgears-autopilot/includes/updater.php';

$fail = 0;
$n = 0;
function t(string $name, bool $ok, string $detail = ''): void {
    global $fail, $n;
    $n++;
    if ($ok) {
        echo "PASS  {$name}\n";
        return;
    }
    $fail++;
    echo "FAIL  {$name}".($detail !== '' ? " — {$detail}" : '')."\n";
}

/** Et releases/latest-svar. $assets er listen af ['name'=>…, 'browser_download_url'=>…]. */
function sgu_release(string $version, ?array $assets = null, string $body = 'Release notes'): string {
    $zip = "steamgears-autopilot-v{$version}.zip";
    $base = "https://github.com/humle93/steamgears-site/releases/download/v{$version}/";
    return (string) json_encode([
        'tag_name' => 'v'.$version,
        'html_url' => "https://github.com/humle93/steamgears-site/releases/tag/v{$version}",
        'body' => $body,
        'assets' => $assets ?? [
            ['name' => $zip, 'browser_download_url' => $base.$zip],
            ['name' => $zip.'.sha256', 'browser_download_url' => $base.$zip.'.sha256'],
        ],
    ]);
}

function sgu_forget(): void {
    $GLOBALS['site_transients'] = [];
    $GLOBALS['http'] = [];
    $GLOBALS['requests'] = [];
}

function sgu_sha_of(string $payload): string {
    return hash('sha256', $payload);
}

// 1. Udgivelsen er kilden: version, pakke og noter.
sgu_forget();
$GLOBALS['http'][SGAP_Updater::API] = ['code' => 200, 'body' => sgu_release('7.104.0', null, 'Fixed **checksum** and `release` reading')];
$release = SGAP_Updater::release(true);
t('version kommer fra udgivelsens tag', $release['version'] === '7.104.0', $release['version']);
t('pakken er udgivelsens zip-asset', $release['package'] === SGAP_Updater::package_url('7.104.0'), $release['package']);
t('noterne kommer fra udgivelsen', str_contains($release['notes'], '<strong>checksum</strong>') && str_contains($release['notes'], '<code>release</code>'), $release['notes']);
t('ingen fejl på en læsbar udgivelse', $release['error'] === '', $release['error']);
t('remote_version giver samme tal', SGAP_Updater::remote_version() === '7.104.0');

// 2. En udgivelse uden zip-asset er en fejl — ikke et dødt pakkelink.
sgu_forget();
$GLOBALS['http'][SGAP_Updater::API] = ['code' => 200, 'body' => sgu_release('7.105.0', [['name' => 'notes.txt', 'browser_download_url' => 'https://example.test/notes.txt']])];
$release = SGAP_Updater::release(true);
t('udgivelse uden pakke giver en fejl', str_contains($release['error'], 'ingen pakke'), $release['error']);
t('fejlen navngiver den manglende fil', str_contains($release['error'], 'steamgears-autopilot-v7.105.0.zip'), $release['error']);

// 2b. Zip uden .sha256-asset (halvt uploadet): fejl, ingen opdatering annonceres (Codex P2 på #54).
sgu_forget();
$GLOBALS['http'][SGAP_Updater::API] = ['code' => 200, 'body' => sgu_release('7.105.1', [['name' => 'steamgears-autopilot-v7.105.1.zip', 'browser_download_url' => 'https://example.test/steamgears-autopilot-v7.105.1.zip']])];
$release = SGAP_Updater::release(true);
t('udgivelse uden checksum-asset giver en fejl', str_contains($release['error'], 'mangler sin checksum'), $release['error']);
t('fejlen navngiver checksum-filen', str_contains($release['error'], 'steamgears-autopilot-v7.105.1.zip.sha256'), $release['error']);

// 3. Kilden kan ikke læses: netværk, HTTP og ugyldig JSON.
sgu_forget();
$release = SGAP_Updater::release(true);
t('netværksfejl siges højt', str_contains($release['error'], 'kunne ikke nås'), $release['error']);
t('netværksfejl giver ingen version', $release['version'] === '');

sgu_forget();
$GLOBALS['http'][SGAP_Updater::API] = ['code' => 500, 'body' => ''];
$release = SGAP_Updater::release(true);
t('HTTP 500 siges højt', str_contains($release['error'], 'HTTP 500'), $release['error']);

sgu_forget();
$GLOBALS['http'][SGAP_Updater::API] = ['code' => 403, 'body' => '{"message":"API rate limit exceeded for 1.2.3.4"}'];
$release = SGAP_Updater::release(true);
t('GitHubs egen fejlbesked følger med', str_contains($release['error'], 'HTTP 403') && str_contains($release['error'], 'API rate limit exceeded'), $release['error']);

sgu_forget();
$GLOBALS['http'][SGAP_Updater::API] = ['code' => 200, 'body' => '<html>not json</html>'];
$release = SGAP_Updater::release(true);
t('ugyldig JSON siges højt', str_contains($release['error'], 'JSON'), $release['error']);

// 4. WordPress må ikke få »up to date« ud af en kilde der ikke kan læses.
$transient = (object) ['response' => ['x' => 1], 'no_update' => ['x' => 2]];
$name = SGAP_Updater::basename();
$transient->response[$name] = 'old';
$transient->no_update[$name] = 'old';
$after = SGAP_Updater::inject_update($transient);
t('en ulæselig kilde fjerner både response og no_update',
    !isset($after->response[$name]) && !isset($after->no_update[$name]),
    json_encode(array_keys((array) $after->no_update)));

// 5. Checksummen hentes ved siden af pakken.
sgu_forget();
$package = SGAP_Updater::package_url('7.106.0');
$GLOBALS['http'][$package.'.sha256'] = ['code' => 200, 'body' => sgu_sha_of('payload')."  steamgears-autopilot-v7.106.0.zip\n"];
$check = SGAP_Updater::checksum_for($package);
t('checksummen læses fra .sha256-filen', $check['sha256'] === sgu_sha_of('payload') && $check['error'] === '', $check['error']);

sgu_forget();
$GLOBALS['http'][$package.'.sha256'] = ['code' => 404, 'body' => ''];
$check = SGAP_Updater::checksum_for($package);
t('manglende checksum er en fejl', $check['sha256'] === '' && str_contains($check['error'], 'HTTP 404'), $check['error']);

sgu_forget();
$GLOBALS['http'][$package.'.sha256'] = ['code' => 200, 'body' => 'no hash here'];
$check = SGAP_Updater::checksum_for($package);
t('en checksum-fil uden hash er en fejl', str_contains($check['error'], 'ingen SHA-256'), $check['error']);

// 6. Installationen afbrydes før noget røres, når checksummen mangler eller ikke passer.
$file = (string) tempnam(sys_get_temp_dir(), 'sgap');
file_put_contents($file, 'payload');

sgu_forget();
$GLOBALS['http'][$package.'.sha256'] = ['code' => 200, 'body' => sgu_sha_of('payload')];
$GLOBALS['download'] = $file;
$reply = SGAP_Updater::verified_download(false, $package);
t('en pakke med rigtig checksum gives videre til WordPress', $reply === $file, is_string($reply) ? $reply : 'WP_Error');

sgu_forget();
$GLOBALS['http'][$package.'.sha256'] = ['code' => 200, 'body' => sgu_sha_of('noget andet')];
$GLOBALS['download'] = $file;
$reply = SGAP_Updater::verified_download(false, $package);
t('en pakke med forkert checksum afvises',
    is_wp_error($reply) && $reply->code === 'sgap_checksum_mismatch' && str_contains($reply->get_error_message(), 'intet er ændret'),
    is_object($reply) ? ($reply->code ?? '?') : (string) $reply);
t('den forkert hashede fil slettes', !file_exists($file));

sgu_forget();
$reply = SGAP_Updater::verified_download(false, $package);
t('uden checksum installeres intet', is_wp_error($reply) && $reply->code === 'sgap_checksum_missing', is_object($reply) ? ($reply->code ?? '?') : (string) $reply);

$foreign = 'https://example.test/another-plugin.zip';
t('en fremmed pakke røres ikke', SGAP_Updater::verified_download(false, $foreign) === false);
t('kun release-assets med vores navn er vores', SGAP_Updater::is_own_package($package)
    && !SGAP_Updater::is_own_package('https://example.test/steamgears-autopilot-v1.0.0.zip'));

// 7. Opdateringsdialogen siger sandheden, når noterne ikke kan læses.
sgu_forget();
$GLOBALS['http'][SGAP_Updater::API] = ['code' => 500, 'body' => ''];
$info = SGAP_Updater::plugin_info(null, 'plugin_information', (object) ['slug' => 'steamgears-autopilot']);
t('dialogen viser kildefejlen i changelog-feltet',
    isset($info->sections['changelog']) && str_contains($info->sections['changelog'], 'HTTP 500'),
    (string) ($info->sections['changelog'] ?? ''));

// 8. GitLab Releases & Generic Package Registry paritet (7.121.1).
function sgu_gitlab_release(string $version, bool $include_sha = true): string {
    $zip = "steamgears-autopilot-v{$version}.zip";
    $pkg_base = "https://gitlab.com/api/v4/projects/90418404/packages/generic/steamgears-autopilot/{$version}/";
    $links = [
        ['name' => $zip, 'url' => $pkg_base.$zip],
    ];
    if ($include_sha) {
        $links[] = ['name' => $zip.'.sha256', 'url' => $pkg_base.$zip.'.sha256'];
    }
    return (string) json_encode([
        'tag_name' => 'v'.$version,
        'description' => "GitLab **release** `{$version}`",
        '_links' => ['self' => "https://gitlab.com/humle93/steamgears-site/-/releases/v{$version}"],
        'assets' => ['links' => $links],
    ]);
}

sgu_forget();
$GLOBALS['sgap_gitlab_token'] = 'glpat-test-token';
$GLOBALS['http'][SGAP_Updater::API] = ['code' => 200, 'body' => sgu_release('7.119.3')];
$GLOBALS['http'][SGAP_Updater::GITLAB_API] = ['code' => 200, 'body' => sgu_gitlab_release('7.121.1', true)];
$gl_rel = SGAP_Updater::release(true);
t('GitLab vinder når GitLab-udgivelsen er nyere end GitHub', $gl_rel['version'] === '7.121.1', $gl_rel['version']);
t('GitLab-pakke fra Generic Package Registry anerkendes som vores egen', SGAP_Updater::is_own_package($gl_rel['package']), $gl_rel['package']);
t('GitLab-udgivelsesnoter formateres med HTML', str_contains($gl_rel['notes'], '<strong>release</strong>'), $gl_rel['notes']);

sgu_forget();
$GLOBALS['sgap_gitlab_token'] = 'glpat-test-token';
$GLOBALS['http'][SGAP_Updater::API] = ['code' => 500, 'body' => ''];
$GLOBALS['http'][SGAP_Updater::GITLAB_API] = ['code' => 200, 'body' => sgu_gitlab_release('7.121.1', true)];
$gl_fallback = SGAP_Updater::release(true);
t('GitLab fungerer som fallback når GitHub fejler', $gl_fallback['error'] === '' && $gl_fallback['version'] === '7.121.1', $gl_fallback['error']);

$gl_missing_sha = SGAP_Updater::parse_gitlab_release(json_decode(sgu_gitlab_release('7.121.2', false), true));
t('GitLab-udgivelse uden .sha256 afvises med tydelig fejl', str_contains($gl_missing_sha['error'], 'mangler sin checksum'), $gl_missing_sha['error']);

$gl_pkg_url = 'https://gitlab.com/api/v4/projects/90418404/packages/generic/steamgears-autopilot/7.121.1/steamgears-autopilot-v7.121.1.zip';
$GLOBALS['http'][$gl_pkg_url.'.sha256'] = ['code' => 200, 'body' => sgu_sha_of('gl-payload')."  steamgears-autopilot-v7.121.1.zip\n"];
$gl_chk = SGAP_Updater::checksum_for($gl_pkg_url);
t('GitLab-pakkes checksum læses og valideres', $gl_chk['sha256'] === sgu_sha_of('gl-payload') && $gl_chk['error'] === '', $gl_chk['error']);
unset($GLOBALS['sgap_gitlab_token']);

echo $fail === 0 ? "\nOK: {$n} checks\n" : "\n{$fail} af {$n} checks fejlede\n";
exit($fail === 0 ? 0 : 1);
