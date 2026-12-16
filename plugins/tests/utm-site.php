<?php
/**
 * 7.120.7: utm_campaign follows the site. Measured 16/12 on brygguiden.dk: every queued link
 * carried utm_campaign=steamgears_premium_evergreen, the setting's stored default from
 * steamgears.eu. Required from smoke.php (stubs, check() and $GLOBALS['test_home_host'] are there).
 */

$utm_saved = [$GLOBALS['test_home_host'] ?? null, $GLOBALS['opts']['sgap_utm_campaign'] ?? null];

$GLOBALS['test_home_host'] = 'steamgears.eu';
$GLOBALS['opts']['sgap_utm_campaign'] = 'steamgears_premium_evergreen';
check('7.120.7 utm: steamgears.eu keeps its historical campaign',
    SGAP_UTM::campaign() === 'steamgears_premium_evergreen' && SGAP_UTM::site_default() === 'steamgears_premium_evergreen');

$GLOBALS['test_home_host'] = 'brygguiden.dk';
check('7.120.7 utm: the stored steamgears default counts as unset on brygguiden.dk',
    SGAP_UTM::campaign() === 'brygguiden_evergreen', SGAP_UTM::campaign());
$utm_link = SGAP_UTM::build(['channel' => 'facebook', 'destination_url' => 'https://brygguiden.dk/maelk-til-kaffe/']);
check('7.120.7 utm: a link on brygguiden.dk carries the site\'s own campaign',
    str_contains($utm_link, 'utm_campaign=brygguiden_evergreen') && !str_contains($utm_link, 'steamgears'), $utm_link);

unset($GLOBALS['opts']['sgap_utm_campaign']);
check('7.120.7 utm: an empty setting gives the site default, never empty',
    SGAP_UTM::campaign() === 'brygguiden_evergreen');
check('7.120.7 utm: saving an empty field stores the site default',
    SGAP_Settings::sanitize_campaign('') === 'brygguiden_evergreen');

$GLOBALS['opts']['sgap_utm_campaign'] = 'kaffe_jul_2026';
check('7.120.7 utm: the owner\'s own campaign still wins', SGAP_UTM::campaign() === 'kaffe_jul_2026');
check('7.120.7 utm: a post\'s own campaign still wins over everything',
    SGAP_UTM::campaign('steamgears_premium_evergreen') === 'steamgears_premium_evergreen' && SGAP_UTM::campaign('juleguide') === 'juleguide');

$GLOBALS['test_home_host'] = 'www.warpstorm.online';
unset($GLOBALS['opts']['sgap_utm_campaign']);
check('7.120.7 utm: www. is dropped before the domain gives the name', SGAP_UTM::site_default() === 'warpstorm_evergreen', SGAP_UTM::site_default());

$GLOBALS['test_home_host'] = '127.0.0.1:8080';
check('7.120.7 utm: an IP address keeps the historical default', SGAP_UTM::site_default() === 'steamgears_premium_evergreen', SGAP_UTM::site_default());
$GLOBALS['test_home_host'] = 'localhost';
check('7.120.7 utm: localhost keeps the historical default', SGAP_UTM::site_default() === 'steamgears_premium_evergreen');

if ($utm_saved[0] === null) { unset($GLOBALS['test_home_host']); } else { $GLOBALS['test_home_host'] = $utm_saved[0]; }
if ($utm_saved[1] === null) { unset($GLOBALS['opts']['sgap_utm_campaign']); } else { $GLOBALS['opts']['sgap_utm_campaign'] = $utm_saved[1]; }
