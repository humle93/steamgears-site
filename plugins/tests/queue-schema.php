<?php
/**
 * 7.123.6: sgap_queue får alle manglende kolonner, ikke kun fire. Live 28/12 2026: steamgears.eu havde
 * en kø-tabel uden `last_error`, og 92 UPDATE efter levering fejlede ("Unknown column 'last_error'").
 * Kør: php plugins/tests/queue-schema.php
 */
define('ABSPATH', __DIR__ . '/');
function add_filter(...$a) {}
function add_action(...$a) {}
function is_admin() { return false; }
require __DIR__ . '/../steamgears-autopilot/includes/priority-scheduler.php';

$fail = 0;
function qs_check(string $name, bool $ok): void {
    global $fail;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n";
    if (!$ok) { $fail++; }
}

$all = ['id','post_id','channel','priority','status','angle','caption','image_url','target_url','delivery_route',
        'attempt_count','last_error','scheduled_at','locked_until','published_at','created_at','updated_at'];
$S = 'SGAP_Priority_Scheduler';

qs_check('7.123.6 queue: a full table needs no ALTER', $S::missing_column_sql('t', $all) === []);

$live = array_values(array_diff($all, ['last_error']));
$sql = $S::missing_column_sql('t', $live);
qs_check('7.123.6 queue: the live table without last_error gets exactly that column',
    count($sql) === 1 && str_contains($sql[0], 'ADD COLUMN `last_error` TEXT NULL'));

$old = ['id','post_id','channel','status','caption','scheduled_at','created_at','updated_at'];
$sql = $S::missing_column_sql('t', $old);
$names = array_map(static fn($q) => preg_match('/ADD COLUMN `(\w+)`/', $q, $m) ? $m[1] : '', $sql);
qs_check('7.123.6 queue: an old table gets every missing column, including last_error',
    in_array('last_error', $names, true) && in_array('priority', $names, true) && in_array('locked_until', $names, true)
    && in_array('published_at', $names, true) && !in_array('id', $names, true) && !in_array('status', $names, true));

qs_check('7.123.6 queue: column names match case-insensitively',
    $S::missing_column_sql('t', array_map('strtoupper', $all)) === []);

qs_check('7.123.6 queue: the schema version is bumped so existing sites re-run the upgrade',
    version_compare($S::SCHEMA_VERSION, '7.123.6', '>='));

// Hver kolonne, som UPDATE-kaldene i klassen skriver, skal være dækket af migreringen.
$src = file_get_contents(__DIR__ . '/../steamgears-autopilot/includes/priority-scheduler.php');
preg_match_all("/'(last_error|delivery_route|locked_until|published_at|attempt_count|updated_at)'\s*=>/", $src, $m);
$written = array_unique($m[1]);
$covered = array_map(static fn($q) => preg_match('/`(\w+)`/', substr($q, 20), $x) ? $x[1] : '', $S::missing_column_sql('t', []));
qs_check('7.123.6 queue: every column the class writes is covered by the migration',
    array_diff($written, $covered) === []);

exit($fail ? 1 : 0);
