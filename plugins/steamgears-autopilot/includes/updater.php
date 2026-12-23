<?php
/**
 * Self-update from GitHub Releases (humle93/steamgears-site).
 *
 * A release is the only source. `.github/workflows/release.yml` builds
 * `steamgears-autopilot-v<version>.zip` from the source tree and attaches it to
 * the GitHub release together with `<zip>.sha256`. Nothing is read from main's
 * working tree any more, so a commit that bumps the plugin header without a
 * release can no longer point at a package that does not exist.
 *
 * Two rules make it durable:
 *   1. A package is only installed when its SHA-256 matches the published
 *      checksum (checked before WordPress unpacks it; nothing is changed when
 *      it does not match).
 *   2. A source that cannot be read is a visible error — on the dashboard card,
 *      as an admin notice, in the update report and in the Claude/MCP ability —
 *      never a silent "no update".
 *
 * Hooks into WordPress' own update system, so a newer release shows up under
 * Plugins and Dashboard → Updates (and auto-updates work), and adds an
 * "Update now" button on the Steamgears dashboard. Loaded from
 * steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_Updater {
    /** Latest published release on GitHub (default) and GitLab mirror/primary when configured. */
    const API = 'https://api.github.com/repos/humle93/steamgears-site/releases/latest';
    const GITLAB_API = 'https://gitlab.com/api/v4/projects/humle93%2Fsteamgears-site/releases/permalink/latest';
    /** Canonical asset address; the release listing may point elsewhere (it does not). */
    const DOWNLOAD = 'https://github.com/humle93/steamgears-site/releases/download/v%1$s/%2$s';
    const REPO = 'https://github.com/humle93/steamgears-site/releases';
    const GITLAB_REPO = 'https://gitlab.com/humle93/steamgears-site/-/releases';
    const SLUG = 'steamgears-autopilot';
    const ZIP = 'steamgears-autopilot-v%s.zip';
    const CACHE = 'sgap_remote_release';
    const ADMIN_CACHE = 'sgap_remote_release_admin';
    const CHECKSUM_PREFIX = 'sgap_release_checksum_';

    public static function init(): void {
        add_filter('pre_set_site_transient_update_plugins', [__CLASS__, 'inject_update']);
        add_filter('plugins_api', [__CLASS__, 'plugin_info'], 10, 3);
        add_filter('upgrader_pre_download', [__CLASS__, 'verified_download'], 10, 4);
        add_action('admin_post_sgap_self_update', [__CLASS__, 'admin_update']);
        add_action('admin_notices', [__CLASS__, 'error_notice']);
    }

    public static function basename(): string {
        return plugin_basename(SGAP_FILE);
    }

    /** Optional GitLab token (from SGAP_GITLAB_TOKEN constant, sgap_gitlab_token option, or sgap_settings['gitlab_token']). */
    public static function gitlab_token(): string {
        if (defined('SGAP_GITLAB_TOKEN') && is_string(SGAP_GITLAB_TOKEN)) {
            return trim(SGAP_GITLAB_TOKEN);
        }
        if (!empty($GLOBALS['sgap_gitlab_token']) && is_string($GLOBALS['sgap_gitlab_token'])) {
            return trim($GLOBALS['sgap_gitlab_token']);
        }
        if (class_exists('SGAP_Settings') && method_exists('SGAP_Settings', 'get')) {
            try {
                $ref = new ReflectionMethod('SGAP_Settings', 'get');
                $val = $ref->getNumberOfRequiredParameters() >= 1
                    ? SGAP_Settings::get('gitlab_token', '')
                    : SGAP_Settings::get();
                if (is_string($val) && trim($val) !== '') {
                    return trim($val);
                }
                if (is_array($val) && !empty($val['gitlab_token']) && is_string($val['gitlab_token'])) {
                    return trim($val['gitlab_token']);
                }
            } catch (Throwable $e) {
                // Ignore reflection/stub mismatch and check raw WP option below.
            }
        }
        if (function_exists('get_option')) {
            $opt = get_option('sgap_gitlab_token', '');
            if (is_string($opt) && trim($opt) !== '') {
                return trim($opt);
            }
            $legacy = get_option('sgap_settings', []);
            if (is_array($legacy) && !empty($legacy['gitlab_token']) && is_string($legacy['gitlab_token'])) {
                return trim($legacy['gitlab_token']);
            }
        }
        return '';
    }

    /** True when a URL points to GitLab API / Package Registry for our project. Pure function. */
    public static function is_gitlab_package(string $package): bool {
        return (
            str_contains($package, '://gitlab.com/api/v4/projects/')
            && str_contains($package, '/packages/generic/steamgears-autopilot/')
        ) || str_contains($package, '://gitlab.com/humle93/steamgears-site/-/releases/');
    }

    /** "Version: x.y.z" from a plugin header. Pure function. */
    public static function parse_version(string $header): string {
        return preg_match('/^[\s\*#@]*Version:\s*([0-9][0-9A-Za-z.\-]*)\s*$/mi', $header, $m) ? $m[1] : '';
    }

    /** Release asset address for a version. Pure function. */
    public static function package_url(string $version): string {
        return sprintf(self::DOWNLOAD, rawurlencode($version), sprintf(self::ZIP, rawurlencode($version)));
    }

    /** True for a package this plugin is allowed to install (GitHub Releases or GitLab Package Registry). Pure function. */
    public static function is_own_package(string $package): bool {
        $valid_source = str_contains($package, '/releases/download/') || self::is_gitlab_package($package);
        return $valid_source
            && (bool) preg_match('#/steamgears-autopilot-v[0-9][0-9A-Za-z.\-]*\.zip$#', $package);
    }

    /**
     * Release notes for the update modal, from the roadmap's changelog table. Pure function:
     * the newest rows first, HTML-escaped, with the two bits of markdown the table uses.
     */
    public static function changelog_notes(string $markdown, int $limit = 3): string {
        $rows = [];
        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            if (!preg_match('/^\|\s*(\d{4}-\d{2}-\d{2})\s*\|\s*([0-9][0-9A-Za-z.\-]*)\s*\|\s*(.+?)\s*\|\s*$/', trim($line), $m)) {
                continue;
            }
            $rows[] = $m;
            if (count($rows) >= max(1, $limit)) {
                break;
            }
        }
        if (!$rows) {
            return '';
        }
        $out = '<ul class="sgap-release-notes">';
        foreach ($rows as $m) {
            $out .= '<li><strong>' . esc_html($m[2]) . '</strong> <span class="description">' . esc_html($m[1]) . '</span><br>'
                . self::note_html($m[3]) . '</li>';
        }
        return $out . '</ul>';
    }

    /** Escapes a changelog cell and turns **bold** and `code` into markup. */
    private static function note_html(string $text): string {
        $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', esc_html($text));
        return (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', (string) $html);
    }

    /** Escapes a GitHub/GitLab release body and keeps line breaks. Pure function. */
    public static function body_html(string $markdown, int $limit = 4000): string {
        $text = trim($markdown);
        if ($text === '') {
            return '';
        }
        if (strlen($text) > $limit) {
            $text = substr($text, 0, $limit) . '…';
        }
        $html = (string) preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', esc_html($text));
        $html = (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', $html);
        return nl2br($html);
    }

    /** GitHub/GitLab's own message ("API rate limit exceeded", …), or ''. Pure function. */
    private static function api_message(string $body): string {
        $data = json_decode($body, true);
        $message = is_array($data) ? (string) ($data['message'] ?? '') : '';
        return $message !== '' ? ': ' . substr($message, 0, 180) : '';
    }

    /** Parses a GitLab Releases API v4 JSON response into the canonical release array. */
    public static function parse_gitlab_release(array $data): array {
        $release = ['version' => '', 'package' => '', 'notes' => '', 'url' => self::GITLAB_REPO, 'error' => ''];
        $tag = is_string($data['tag_name'] ?? null) ? ltrim(trim($data['tag_name']), 'vV') : '';
        if (!preg_match('/^[0-9][0-9A-Za-z.\-]*$/', $tag)) {
            $release['error'] = 'GitLab-svaret har ingen udgivelse med et læsbart versionsnummer (tag).';
            return $release;
        }
        $release['version'] = $tag;
        $links_meta = is_array($data['_links'] ?? null) ? $data['_links'] : [];
        $release['url'] = is_string($links_meta['self'] ?? null) ? $links_meta['self'] : self::GITLAB_REPO;
        $release['notes'] = self::body_html((string) ($data['description'] ?? ''));

        $zip = sprintf(self::ZIP, $tag);
        $found = '';
        $has_sum = false;
        $assets = is_array($data['assets'] ?? null) ? $data['assets'] : [];
        $asset_links = is_array($assets['links'] ?? null) ? $assets['links'] : [];
        foreach ($asset_links as $asset) {
            if (!is_array($asset)) {
                continue;
            }
            $name = (string) ($asset['name'] ?? '');
            $url = (string) ($asset['url'] ?? $asset['direct_asset_url'] ?? '');
            if ($name === $zip . '.sha256') {
                $has_sum = true;
            } elseif ($name === $zip) {
                $found = $url;
            }
        }
        if ($found !== '' && !$has_sum) {
            $release['error'] = sprintf(
                'udgivelsen %s på GitLab mangler sin checksum (%s.sha256) — pakken installeres ikke uden.',
                $tag,
                $zip
            );
        } elseif ($found !== '') {
            $release['package'] = $found;
        } else {
            $release['error'] = sprintf(
                'udgivelsen %s på GitLab har ingen pakke (%s) — der er intet at installere.',
                $tag,
                $zip
            );
        }
        return $release;
    }

    /** Queries GitLab's latest release when a GitLab token (or explicit flag) is configured. */
    public static function fetch_gitlab_release(): array {
        $empty = ['version' => '', 'package' => '', 'notes' => '', 'url' => self::GITLAB_REPO, 'error' => ''];
        $headers = [
            'Accept' => 'application/json',
            'User-Agent' => 'Steamgears-Autopilot/' . SGAP_VERSION,
        ];
        $token = self::gitlab_token();
        if ($token !== '') {
            $headers['PRIVATE-TOKEN'] = $token;
        }
        $response = wp_remote_get(self::GITLAB_API, [
            'timeout' => 10,
            'headers' => $headers,
        ]);
        if (is_wp_error($response)) {
            $empty['error'] = 'GitLab kunne ikke nås: ' . $response->get_error_message();
            return $empty;
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $body = (string) wp_remote_retrieve_body($response);
        if ($code !== 200) {
            $empty['error'] = sprintf('GitLab svarede HTTP %d%s', $code, self::api_message($body));
            return $empty;
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            $empty['error'] = 'GitLab-svaret kunne ikke læses som JSON.';
            return $empty;
        }
        return self::parse_gitlab_release($data);
    }

    /**
     * The latest published release, cached for 6 hours. A failure is cached too
     * (30 minutes, with its reason) so an unreachable GitHub cannot slow every
     * admin page — but it is returned as an error, never as "up to date".
     *
     * When a GitLab token is configured (`SGAP_GITLAB_TOKEN` or `gitlab_token`), GitLab
     * Releases are also checked and win whenever GitLab has a newer valid release than GitHub
     * or when GitHub cannot provide a valid release.
     *
     * @return array{version: string, package: string, notes: string, url: string, error: string}
     */
    public static function release(bool $fresh = false): array {
        $empty = ['version' => '', 'package' => '', 'notes' => '', 'url' => self::REPO, 'error' => ''];
        $cached = get_site_transient(self::CACHE);
        if (!$fresh && is_array($cached) && isset($cached['version'])) {
            return $cached + $empty;
        }

        $release = $empty;
        $response = wp_remote_get(self::API, [
            'timeout' => 10,
            'headers' => [
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'Steamgears-Autopilot/' . SGAP_VERSION,
            ],
        ]);

        if (is_wp_error($response)) {
            $release['error'] = 'GitHub kunne ikke nås: ' . $response->get_error_message();
        } else {
            $code = (int) wp_remote_retrieve_response_code($response);
            $body = (string) wp_remote_retrieve_body($response);
            $data = $code === 200 ? json_decode($body, true) : null;

            if ($code !== 200) {
                $release['error'] = sprintf('GitHub svarede HTTP %d%s', $code, self::api_message($body));
            } elseif (!is_array($data)) {
                $release['error'] = 'GitHub-svaret kunne ikke læses som JSON.';
            } else {
                $tag = is_string($data['tag_name'] ?? null) ? ltrim(trim($data['tag_name']), 'vV') : '';
                if (!preg_match('/^[0-9][0-9A-Za-z.\-]*$/', $tag)) {
                    $release['error'] = 'GitHub-svaret har ingen udgivelse med et læsbart versionsnummer (tag).';
                } else {
                    $release['version'] = $tag;
                    $release['package'] = self::package_url($tag);
                    $release['url'] = is_string($data['html_url'] ?? null) ? $data['html_url'] : self::REPO;
                    $release['notes'] = self::body_html((string) ($data['body'] ?? ''));

                    $zip = sprintf(self::ZIP, $tag);
                    $found = '';
                    $has_sum = false;
                    foreach (is_array($data['assets'] ?? null) ? $data['assets'] : [] as $asset) {
                        $name = is_array($asset) ? (string) ($asset['name'] ?? '') : '';
                        if ($name === $zip . '.sha256') {
                            $has_sum = true;
                        } elseif ($name === $zip) {
                            $found = (string) ($asset['browser_download_url'] ?? '');
                        }
                    }
                    if ($found !== '' && !$has_sum) {
                        // A half-uploaded release: the zip is there, the checksum is not.
                        // Advertising it would offer an update the installer must refuse.
                        $release['error'] = sprintf(
                            'udgivelsen %s mangler sin checksum (%s.sha256) — pakken installeres ikke uden. '
                            . 'Læg checksum-filen på releasen.',
                            $tag,
                            $zip
                        );
                    } elseif ($found !== '') {
                        $release['package'] = $found;
                    } else {
                        // The release exists but has no package: installing it is impossible,
                        // and that must be said out loud instead of showing "no update".
                        $release['error'] = sprintf(
                            'udgivelsen %s har ingen pakke (%s) — der er intet at installere. '
                            . 'Release-workflowen skal bygge zip og checksum og lægge dem som assets.',
                            $tag,
                            $zip
                        );
                    }
                }
            }
        }

        $use_gitlab = self::gitlab_token() !== '' || !empty($GLOBALS['sgap_enable_gitlab_releases']);
        if ($use_gitlab) {
            $gl = self::fetch_gitlab_release();
            if ($gl['error'] === '' && $gl['version'] !== '') {
                if ($release['error'] !== '' || $release['version'] === '' || version_compare($gl['version'], $release['version'], '>=')) {
                    $release = $gl;
                }
            } elseif ($release['error'] !== '') {
                $release['error'] .= ' · GitLab: ' . $gl['error'];
            }
        }

        set_site_transient(
            self::CACHE,
            $release,
            $release['error'] === '' ? 6 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS
        );
        return $release;
    }

    /** Latest published version. '' when the source cannot be read (use release()['error'] for why). */
    public static function remote_version(bool $fresh = false): string {
        return self::release($fresh)['version'];
    }

    /** Why the source cannot be read, or ''. */
    public static function error(bool $fresh = false): string {
        return self::release($fresh)['error'];
    }

    /**
     * SHA-256 published next to the package, cached for 6 hours. An empty hash
     * always comes with an error, so a missing checksum can never be mistaken
     * for "nothing to check".
     *
     * @return array{sha256: string, error: string}
     */
    public static function checksum_for(string $package): array {
        $key = self::CHECKSUM_PREFIX . md5($package);
        $cached = get_site_transient($key);
        if (is_array($cached) && isset($cached['error'])) {
            return $cached + ['sha256' => '', 'error' => ''];
        }

        $out = ['sha256' => '', 'error' => ''];
        $headers = ['User-Agent' => 'Steamgears-Autopilot/' . SGAP_VERSION];
        if (self::is_gitlab_package($package)) {
            $token = self::gitlab_token();
            if ($token !== '') {
                $headers['PRIVATE-TOKEN'] = $token;
            }
        }
        $response = wp_remote_get($package . '.sha256', [
            'timeout' => 10,
            'headers' => $headers,
        ]);
        if (is_wp_error($response)) {
            $out['error'] = 'checksummen kunne ikke hentes: ' . $response->get_error_message();
        } else {
            $code = (int) wp_remote_retrieve_response_code($response);
            $body = (string) wp_remote_retrieve_body($response);
            if ($code !== 200) {
                $out['error'] = sprintf('checksum-filen svarede HTTP %d', $code);
            } elseif (preg_match('/\b([a-f0-9]{64})\b/i', $body, $m)) {
                $out['sha256'] = strtolower($m[1]);
            } else {
                $out['error'] = 'checksum-filen indeholder ingen SHA-256';
            }
        }

        set_site_transient($key, $out, $out['error'] === '' ? 6 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS);
        return $out;
    }

    /**
     * Downloads the package ourselves, verifies its SHA-256 and hands WordPress the
     * local file. A missing or mismatching checksum returns a WP_Error, so the
     * upgrader stops before anything is unpacked or replaced.
     *
     * @param mixed $reply
     * @param mixed $package
     * @param mixed $upgrader
     * @param mixed $hook_extra
     * @return mixed
     */
    public static function verified_download($reply, $package, $upgrader = null, $hook_extra = []) {
        if ($reply !== false || !is_string($package) || !self::is_own_package($package)) {
            return $reply;
        }

        $check = self::checksum_for($package);
        if ($check['error'] !== '') {
            return new WP_Error(
                'sgap_checksum_missing',
                'Steamgears Autopilot: installation afvist — ' . $check['error'] . '. Intet er ændret.'
            );
        }

        if (!function_exists('download_url')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $gl_filter = null;
        if (self::is_gitlab_package($package)) {
            $token = self::gitlab_token();
            if ($token !== '' && function_exists('add_filter')) {
                $gl_filter = static function ($args, $url) use ($package, $token) {
                    if ($url === $package && is_array($args)) {
                        $args['headers'] = is_array($args['headers'] ?? null) ? $args['headers'] : [];
                        $args['headers']['PRIVATE-TOKEN'] = $token;
                    }
                    return $args;
                };
                add_filter('http_request_args', $gl_filter, 10, 2);
            }
        }
        try {
            $file = download_url($package, 300);
        } finally {
            if ($gl_filter !== null && function_exists('remove_filter')) {
                remove_filter('http_request_args', $gl_filter, 10);
            }
        }
        if (is_wp_error($file)) {
            return new WP_Error(
                'sgap_download',
                'Steamgears Autopilot: pakken kunne ikke hentes — ' . $file->get_error_message() . '. Intet er ændret.'
            );
        }

        $actual = strtolower((string) hash_file('sha256', $file));
        if (!hash_equals($check['sha256'], $actual)) {
            @unlink($file);
            return new WP_Error(
                'sgap_checksum_mismatch',
                sprintf(
                    'Steamgears Autopilot: checksum matcher ikke — udgivelsen siger %s, pakken er %s. Installation afbrudt, intet er ændret.',
                    $check['sha256'],
                    $actual
                )
            );
        }
        return $file;
    }

    public static function update_available(bool $fresh = false): bool {
        $remote = self::remote_version($fresh);
        return $remote !== '' && version_compare($remote, SGAP_VERSION, '>');
    }

    /** Adds this plugin to WordPress' update list when the latest release is newer. */
    public static function inject_update($transient) {
        if (!is_object($transient)) {
            return $transient;
        }
        $release = self::release();
        $name = self::basename();
        if ($release['error'] !== '' || $release['version'] === '') {
            // No claim either way: WordPress must not say "up to date" about a source it cannot read.
            unset($transient->response[$name], $transient->no_update[$name]);
            return $transient;
        }
        $item = (object) [
            'id' => self::REPO,
            'slug' => self::SLUG,
            'plugin' => $name,
            'new_version' => $release['version'],
            'url' => self::REPO,
            'package' => $release['package'],
            'requires' => '6.4',
            'requires_php' => '8.0'
        ];
        if (version_compare($release['version'], SGAP_VERSION, '>')) {
            $transient->response[$name] = $item;
        } else {
            unset($transient->response[$name]);
            $transient->no_update[$name] = $item; // lets the auto-update toggle show
        }
        return $transient;
    }

    /** "View details" popup on the Plugins page. */
    public static function plugin_info($result, $action, $args) {
        if ($action !== 'plugin_information' || ($args->slug ?? '') !== self::SLUG) {
            return $result;
        }
        $release = self::release();
        $version = $release['version'] !== '' ? $release['version'] : SGAP_VERSION;
        if ($release['notes'] !== '') {
            $notes = $release['notes'];
        } elseif ($release['error'] !== '') {
            $notes = '<p>Release notes could not be read: ' . esc_html($release['error']) . '</p>';
        } else {
            $notes = 'Release notes live on the <a href="' . esc_url(self::REPO) . '">releases page</a>.';
        }
        return (object) [
            'name' => 'Steamgears Autopilot',
            'slug' => self::SLUG,
            'version' => $version,
            'author' => 'Steamgears.eu',
            'homepage' => self::REPO,
            'requires' => '6.4',
            'requires_php' => '8.0',
            'download_link' => self::package_url($version),
            'sections' => [
                'description' => 'Social media autopilot for steamgears.eu: AI drafts, publishing via Publer, click tracking and results.',
                'changelog' => $notes
            ]
        ];
    }

    /**
     * Why an upgrade attempt failed, as a list of strings.
     *
     * `Plugin_Upgrader::upgrade()` returns `false` (not a `WP_Error`) when the download
     * is refused, and `WP_Upgrader_Skin::get_error_messages()` returns a **string** —
     * imploding that was a fatal error on the very path that must say "intet er ændret"
     * (målt 5/12 2026 med `tools/wp_update_e2e.py`).
     *
     * @param mixed $result what upgrade() returned
     * @param mixed $skin   the skin that collected the messages
     * @return string[]
     */
    public static function failure_messages($result, $skin): array {
        if (is_wp_error($result)) {
            return array_values(array_filter($result->get_error_messages(), 'strlen'));
        }
        $raw = ($skin && method_exists($skin, 'get_error_messages')) ? $skin->get_error_messages() : [];
        if (is_string($raw)) {
            $raw = [$raw];
        }
        if (!is_array($raw)) {
            return [];
        }
        return array_values(array_filter(array_map('strval', $raw), 'strlen'));
    }

    /**
     * Installs the latest release over this one. The plugin stays active (same
     * folder name). Returns what happened; never throws.
     * @return array{updated: bool, from: string, to: string, message: string}
     */
    public static function run(): array {
        $report = ['updated' => false, 'from' => SGAP_VERSION, 'to' => SGAP_VERSION, 'message' => ''];
        if (!current_user_can('update_plugins')) {
            $report['message'] = 'You are not allowed to update plugins.';
            return $report;
        }
        $release = self::release(true);
        if ($release['error'] !== '') {
            $report['message'] = 'No update: ' . $release['error'];
            return $report;
        }
        $report['to'] = $release['version'];
        if (!version_compare($release['version'], SGAP_VERSION, '>')) {
            $report['message'] = 'Already up to date (' . SGAP_VERSION . ').';
            return $report;
        }
        // Refuse before touching anything when the release has no checksum: an
        // unverifiable package is not an update, it is an unknown.
        $check = self::checksum_for($release['package']);
        if ($check['error'] !== '') {
            $report['message'] = sprintf(
                'No update: %s %s — the package may not be installed without a checksum.',
                $release['version'],
                $check['error']
            );
            return $report;
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/misc.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        // Refresh WordPress' update list so Plugin_Upgrader finds the release package.
        delete_site_transient('update_plugins');
        wp_update_plugins();
        $was_active = is_plugin_active(self::basename());
        $skin = new WP_Ajax_Upgrader_Skin();
        $upgrader = new Plugin_Upgrader($skin);
        $result = $upgrader->upgrade(self::basename());
        if ($was_active && !is_plugin_active(self::basename())) {
            activate_plugin(self::basename(), '', is_multisite() && is_plugin_active_for_network(self::basename()), true);
        }
        if ($result === true) {
            delete_site_transient(self::CACHE);
            delete_site_transient(self::CHECKSUM_PREFIX . md5($release['package']));
            $report['updated'] = true;
            $report['message'] = "Updated from {$report['from']} to {$release['version']} (SHA-256 verified).";
        } else {
            $errors = self::failure_messages($result, $skin);
            $report['message'] = 'Update failed: ' . ($errors ? implode(' ', $errors) : 'unknown error');
        }
        return $report;
    }

    public static function admin_update(): void {
        if (!current_user_can('update_plugins')) {
            wp_die('Forbidden', 403);
        }
        check_admin_referer('sgap_self_update');
        $r = self::run();
        delete_transient('sgap_dashboard_stats');
        set_transient('sgap_run_result_' . get_current_user_id(), $r['message'], 5 * MINUTE_IN_SECONDS);
        wp_safe_redirect(admin_url('admin.php?page=steamgears-autopilot'));
        exit;
    }

    /**
     * Fresh version check for the dashboard card — a release must never hide behind the
     * 6-hour cache in release(). At most one GitHub request per minute, and when the
     * source has something newer than the installed version, WordPress' own update list
     * is invalidated so the Plugins screen offers the same version straight away.
     */
    public static function refresh_for_admin(): string {
        $version = get_site_transient(self::ADMIN_CACHE);
        if (!is_string($version) || $version === '') {
            $version = self::remote_version(true);
            if ($version !== '') {
                set_site_transient(self::ADMIN_CACHE, $version, MINUTE_IN_SECONDS);
            }
        }
        if ($version !== '' && version_compare($version, SGAP_VERSION, '>')) {
            // Without this the Plugins screen can keep saying "no update" for up to 12 hours.
            delete_site_transient('update_plugins');
        }
        return $version;
    }

    /** A source that cannot be read is an error on every admin screen, not a silent "no update". */
    public static function error_notice(): void {
        if (!current_user_can('update_plugins')) {
            return;
        }
        $release = self::release();
        if ($release['error'] === '') {
            return;
        }
        echo '<div class="notice notice-error"><p><strong>Steamgears Autopilot does not update itself:</strong> '
            . esc_html($release['error'])
            . ' <a href="' . esc_url(self::REPO) . '">Releases</a></p></div>';
    }

    /** Dashboard card: installed vs. latest release, with the button. */
    public static function panel(): void {
        $remote = self::refresh_for_admin();
        $release = self::release();
        // A newer tag whose release is unusable (no zip or no checksum) is not an update:
        // offering "Update now" would only lead to a refused install.
        $blocked = $release['error'] !== '';
        $newer = !$blocked && $remote !== '' && version_compare($remote, SGAP_VERSION, '>');
        SGAP_UI::card_open('Plugin update', 'update');
        echo '<p>' . SGAP_UI::pill('Installed ' . SGAP_VERSION) . ' '
            . SGAP_UI::pill('Release ' . ($remote !== '' ? $remote : 'unreadable'), $remote === '' ? 'warn' : ($newer || $blocked ? 'warn' : 'ok'))
            . ' ' . ($newer ? '<strong>Update available</strong>' : ($remote === '' || $blocked ? '<strong>Source unavailable</strong>' : '<span class="description">Up to date</span>')) . '</p>';
        if ($release['error'] !== '') {
            echo '<p><strong>The update source could not be read:</strong> ' . esc_html($release['error']) . '</p>'
                . '<p class="description">Nothing is installed while the source is unreadable. Check that the release has a zip and a checksum, then try again.</p>';
        } else {
            echo '<p class="description">Every package is installed only when its SHA-256 matches the checksum published with the release.</p>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">'
            . '<input type="hidden" name="action" value="sgap_self_update">'
            . wp_nonce_field('sgap_self_update', '_wpnonce', true, false)
            . '<button class="button' . ($newer ? ' button-primary' : '') . '"><span class="dashicons dashicons-update"></span>' . ($newer ? 'Update now' : 'Check again and update') . '</button></form>'
            . '<p class="description">Releases, checksums and release notes: <a href="' . esc_url(self::REPO) . '" target="_blank" rel="noopener">github.com/humle93/steamgears-site/releases</a></p>';
        SGAP_UI::card_close();
    }
}
