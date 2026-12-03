<?php
/**
 * P36 checks: PHP fatals from the site's error log in the daily self-check.
 * Log lines are copies of what steamgears.eu's debug.log held 2–3/12 2026.
 * Required from smoke.php, so check() exists. No network, no WordPress.
 */

$now = strtotime('2026-12-03 08:00:00 UTC');
$log = <<<'LOG'
[01-Dec-2026 07:00:00 UTC] PHP Fatal error:  Uncaught Error: Call to undefined function is_woocommerce() in /var/www/steamgears/wp-content/mu-plugins/sga-payload-trim.php:134
Stack trace:
#0 /wp-includes/class-wp-hook.php(353): {closure}('')
  thrown in /var/www/steamgears/wp-content/mu-plugins/sga-payload-trim.php on line 134
[02-Dec-2026 08:25:10 UTC] PHP Fatal error:  Uncaught Error: Call to undefined function is_woocommerce() in /var/www/steamgears/wp-content/mu-plugins/sga-payload-trim.php:134
Stack trace:
#0 /wp-includes/class-wp-hook.php(353): {closure:/wp-content/mu-plugins/sga-payload-trim.php:130}('')
#1 /wp-includes/plugin.php(523): WP_Hook->do_action(Array)
  thrown in /wp-content/mu-plugins/sga-payload-trim.php on line 134
[02-Dec-2026 09:00:00 UTC] PHP Fatal error:  Uncaught Error: Call to undefined function is_woocommerce() in /var/www/steamgears/wp-content/mu-plugins/sga-payload-trim.php:134
[02-Dec-2026 14:02:44 UTC] [ERROR] Error calling tool | Context: {"tool":"mcp-adapter-execute-ability","exception":"Unknown named parameter $group"} | User ID: 1
[02-Dec-2026 20:44:06 UTC] Cron unschedule event error for hook: sgap_cron_tick, Error code: could_not_set
[02-Dec-2026 21:00:00 UTC] PHP Warning:  Undefined array key "x" in /wp-content/plugins/foo/foo.php on line 3
[03-Dec-2026 07:29:39 UTC] PHP Fatal error:  Uncaught Error: Call to a member function getPublicationId() on array in /wp-content/plugins/google-site-kit/includes/Modules/Reader_Revenue_Manager.php:566
Stack trace:
#0 [internal function]: Google\Site_Kit\Modules\Reader_Revenue_Manager->{closure}(Array)
  thrown in /wp-content/plugins/google-site-kit/includes/Modules/Reader_Revenue_Manager.php on line 566
LOG;

$f = SGAP_PhpFatals::parse($log, $now - 24 * 3600);
check('php-fatals: only fatals inside the 24 h window count (the 1/12 one is left out)', count($f) === 2 && array_sum(array_column($f, 'count')) === 3);
check('php-fatals: newest culprit first (Site Kit 3/12)', $f[0]['component'] === 'plugins/google-site-kit');
check('php-fatals: a mu-plugin is named by its file', $f[1]['component'] === 'mu-plugins/sga-payload-trim.php' && $f[1]['count'] === 2);
check('php-fatals: the message loses "Uncaught Error:" and the path', $f[1]['message'] === 'Call to undefined function is_woocommerce()');
check('php-fatals: the latest time of a group is kept', gmdate('Y-m-d H:i', $f[1]['last']) === '2026-12-02 09:00');
check('php-fatals: warnings, cron notices and MCP lines are not fatals', !in_array('plugins/foo', array_column($f, 'component'), true));

$p = SGAP_PhpFatals::problem($f);
check('php-fatals: the self-check line counts and names both culprits', str_starts_with($p, '3 PHP fatal errors in the last 24 h') && str_contains($p, 'plugins/google-site-kit (1×') && str_contains($p, 'mu-plugins/sga-payload-trim.php (2×, latest 2 Dec 09:00 UTC'));
check('php-fatals: an empty log gives no problem', SGAP_PhpFatals::problem([]) === '' && SGAP_PhpFatals::parse('', 0) === []);

check('php-fatals: core and themes get short names', SGAP_PhpFatals::component('/var/www/x/wp-includes/load.php') === 'WordPress core' && SGAP_PhpFatals::component('C:\\x\\wp-content\\themes\\extendable\\functions.php') === 'themes/extendable');

$six = [];
for ($k = 0; $k < 5; $k++) { $six[] = ['component' => "plugins/p{$k}", 'message' => 'x', 'count' => 1, 'last' => $now - $k]; }
check('php-fatals: at most three culprits are named, the rest counted', str_contains(SGAP_PhpFatals::problem($six), ' and 2 more.') && !str_contains(SGAP_PhpFatals::problem($six), 'plugins/p3'));

// The file is read from the end only, and a cut line is dropped.
$tmp = tempnam(sys_get_temp_dir(), 'sgapfatal');
file_put_contents($tmp, str_repeat("[01-Jan-2020 00:00:00 UTC] PHP Notice: filler\n", 7000) . $log . "\n");
$tail = SGAP_PhpFatals::tail($tmp);
check('php-fatals: tail() reads at most TAIL_BYTES and starts on a whole line', strlen($tail) <= SGAP_PhpFatals::TAIL_BYTES && str_starts_with($tail, '[') && str_contains($tail, 'google-site-kit'));
@unlink($tmp);
check('php-fatals: no readable log means no problem and no error', SGAP_PhpFatals::tail('/nonexistent/debug.log') === '');


// Codex #62: a long message with multibyte characters stays valid UTF-8.
$long = SGAP_PhpFatals::parse('[03-Dec-2026 07:00:00 UTC] PHP Fatal error:  Uncaught Exception: ' . str_repeat('ø', 200) . ' in /wp-content/plugins/x/x.php:1', 0);
check('php-fatals: a long message with "ø" is cut by characters and stays valid UTF-8', preg_match('//u', $long[0]['message']) === 1 && str_ends_with($long[0]['message'], '…') && mb_strlen($long[0]['message']) === SGAP_PhpFatals::MESSAGE_MAX);

// Codex #62: the active error_log comes first.
$active = tempnam(sys_get_temp_dir(), 'sgaplog');
$oldlog = ini_get('error_log');
ini_set('error_log', $active);
check('php-fatals: the active PHP error_log is the log that is read', SGAP_PhpFatals::log_path() === $active);
ini_set('error_log', '/nonexistent/php.log');
check('php-fatals: an unreadable error_log and no WP_DEBUG means no log', (defined('WP_DEBUG') && WP_DEBUG) || SGAP_PhpFatals::log_path() === '');
ini_set('error_log', (string) $oldlog);
@unlink($active);

// health() carries the line (source check: the call sits in the daily self-check).
$src = file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/automation.php');
check('php-fatals: health() asks SGAP_PhpFatals::problem()', str_contains($src, 'SGAP_PhpFatals::problem()'));
