<?php
/**
 * 7.60.0: sidemenuen er ryddet (7.88.0: Printful er fjernet). Required fra smoke.php.
 */

// 1. 7.119.0: menuen viser kun Status og Settings; alt andet er registreret men skjult, så
//    adresserne (OAuth-tilbagekald, alarmer, notices) stadig åbner.
$rows = [];
foreach (['steamgears-autopilot' => 'Steamgears', 'sgap-settings' => 'Settings', 'sgap-queue' => 'Queue', 'sgap-ai' => 'AI Drafts', 'sgap-tools' => 'Tools',
          'sgap-log' => 'Publish log', 'sgap-setup' => 'Setup <span class="awaiting-mod">!</span>', 'sgap-chat' => 'AI Chat', 'sgap-channels' => 'Channels', 'sgap-ny' => 'Ny side'] as $slug => $title) {
    $rows[] = [$title, 'manage_options', $slug, $title];
}
$arranged = SGAP_Menu::arrange($rows, 'sgap-queue');
$slugs = array_column($arranged, 2);
$hidden = static fn(array $row): bool => str_contains((string) ($row[4] ?? ''), 'sgap-menu-hidden');
$by_slug = array_combine($slugs, $arranged);
check('menu 7.119: Status is first (WordPress needs the parent slug there)', $slugs[0] === 'steamgears-autopilot' && $arranged[0][0] === 'Status' && !$hidden($arranged[0]));
check('menu 7.119: Settings is second and visible', $slugs[1] === 'sgap-settings' && $arranged[1][0] === 'Settings' && !$hidden($arranged[1]));
check('menu 7.119: an unfinished Setup stays visible with its badge', !$hidden($by_slug['sgap-setup']) && str_contains((string) $by_slug['sgap-setup'][0], 'awaiting-mod'));
check('menu 7.119: every other page is still registered, only hidden', $hidden($by_slug['sgap-queue']) && $hidden($by_slug['sgap-channels']) && $hidden($by_slug['sgap-ny']) && $hidden($by_slug['sgap-chat']));
check('menu 7.119: nothing is lost and no labels are invented', count($arranged) === count($rows) && !array_diff(array_column($rows, 2), $slugs));
$done_rows = $rows; $done_rows[6] = ['Setup', 'manage_options', 'sgap-setup', 'Setup'];
$done = array_combine(array_column(SGAP_Menu::arrange($done_rows), 2), SGAP_Menu::arrange($done_rows));
check('menu 7.119: a finished Setup is hidden too', $hidden($done['sgap-setup']));

// 2. 7.88.0: Printful er ude: ingen nøgletest, intet kort, og de gemte felter slettes.
check('printful (7.88): the key test no longer checks Printful', !array_key_exists('printful', SGAP_KeyCheck::run()) && !method_exists('SGAP_KeyCheck', 'check_printful')
    && !in_array('printful_api_key', SGAP_KeyCheck::WATCH, true));
$GLOBALS['opts']['sgap_printful_api_key'] = 'pf-old'; $GLOBALS['opts']['sgap_printful_store_id'] = '77'; $GLOBALS['opts']['sgap_version'] = '7.87.1';
SGAP_Install::maybe_upgrade();
check('printful (7.88): the upgrade deletes the saved Printful token and store id', !isset($GLOBALS['opts']['sgap_printful_api_key']) && !isset($GLOBALS['opts']['sgap_printful_store_id'])
    && ($GLOBALS['opts']['sgap_version'] ?? '') === SGAP_VERSION);
