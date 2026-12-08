<?php
/**
 * P39 (7.113.0): AI-written meta is fitted to the audit limits before it is saved.
 * Measured live 8/12 on brygguiden.dk (meta-audit, read-only): 30 of 74 descriptions over 155
 * characters and 18 titles over 60, although every prompt asks for 140-155 / 60.
 * Required from smoke.php after RANK_MATH_VERSION is defined.
 */

$p39_len = fn(string $s) => SGAP_Meta_Audit::length($s);
$p39_desc = 'Hvorfor smager 96 °C anderledes end 85 °C? Vi forklarer, hvordan vandtemperatur påvirker ekstraktion, syre og bitterhed i din kop. Se hvad du skal vælge til filter, espresso og stempelkande.';
$p39_title = 'Vandtemperatur til kaffe: derfor smager 96 °C anderledes end 85 °C i koppen';

check('7.113.0 meta: the fixtures are really too long (over 155 / 60 characters)',
    $p39_len($p39_desc) > 155 && $p39_len($p39_title) > 60);

$p39_d = SGAP_Meta_Audit::fit($p39_desc, 155, 70);
check('7.113.0 meta: a long description is cut to at most 155 characters, counted as characters (æ, °)',
    $p39_len($p39_d) <= 155 && $p39_len($p39_d) >= 70);
check('7.113.0 meta: the description ends on a whole sentence when one fits above the minimum',
    substr($p39_d, -1) === '.' && strpos($p39_desc, $p39_d) === 0);

$p39_t = SGAP_Meta_Audit::fit($p39_title, 60);
check('7.113.0 meta: a long title is cut at a word, not inside one, with no trailing colon or dash',
    $p39_len($p39_t) <= 60 && strpos($p39_title, $p39_t . ' ') === 0 && !preg_match('/[\s,;:\-–—]$/u', $p39_t));

check('7.113.0 meta: text inside the limits comes back unchanged',
    SGAP_Meta_Audit::fit('Kort titel om kaffe', 60) === 'Kort titel om kaffe'
    && SGAP_Meta_Audit::fit(str_repeat('a', 155), 155, 70) === str_repeat('a', 155));

$p39_one = 'Én lang sætning uden punktum der bare fortsætter om kværne, bønner, vand, temperatur, ristning, filtre, kander, maskiner og alt det andet man kan tænke på i et køkken';
$p39_o = SGAP_Meta_Audit::fit($p39_one, 155, 70);
check('7.113.0 meta: no sentence end → cut at the last whole word, never mid-word, valid UTF-8',
    $p39_len($p39_o) <= 155 && strpos($p39_one, $p39_o . ' ') === 0 && mb_check_encoding($p39_o, 'UTF-8'));

$p39_short = 'Kort. ' . str_repeat('ord ', 45);
$p39_s = SGAP_Meta_Audit::fit($p39_short, 155, 70);
check('7.113.0 meta: a sentence below the minimum is not used — the cut falls on a word instead',
    $p39_s !== 'Kort.' && $p39_len($p39_s) >= 70 && $p39_len($p39_s) <= 155);

check('7.113.0 meta: the dash before a cut is dropped (no "kaffe –" at the end)',
    SGAP_Meta_Audit::fit('Kaffekværn til filterkaffe – de bedste modeller i 2026 testet og sammenlignet', 30) === 'Kaffekværn til filterkaffe');

// The save path: set_seo_meta() is what write-article, optimize-seo and optimize-site-seo all call.
$p39_saved_meta = $GLOBALS['postmeta'] ?? [];
SGAP_Studio::set_seo_meta(9391, $p39_title, $p39_desc, 'vandtemperatur kaffe');
$p39_rm = $GLOBALS['postmeta'][9391] ?? [];
check('7.113.0 meta: set_seo_meta() saves the fitted title and description, not the raw AI text',
    ($p39_rm['rank_math_title'] ?? '') === $p39_t && ($p39_rm['rank_math_description'] ?? '') === $p39_d
    && ($p39_rm['rank_math_focus_keyword'] ?? '') === 'vandtemperatur kaffe');

SGAP_Studio::set_seo_meta(9392, 'Titel', 'En beskrivelse der allerede er kort nok og derfor skal gemmes præcis som AI skrev den uden ændringer.', 'k');
check('7.113.0 meta: meta that already fits is saved exactly as written',
    ($GLOBALS['postmeta'][9392]['rank_math_description'] ?? '') === 'En beskrivelse der allerede er kort nok og derfor skal gemmes præcis som AI skrev den uden ændringer.'
    && ($GLOBALS['postmeta'][9392]['rank_math_title'] ?? '') === 'Titel');

$GLOBALS['postmeta'] = $p39_saved_meta;
