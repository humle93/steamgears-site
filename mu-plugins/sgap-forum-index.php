<?php
if (!defined('ABSPATH')) { exit; }

add_filter('request', static function (array $vars): array {
    global $wp;
    if (($vars['post_type'] ?? '') !== 'sgap_topic' || ($wp->request ?? '') !== 'forum'
        || isset($vars['feed']) || !shortcode_exists('steamgears_forum')) {
        return $vars;
    }

    $page = get_page_by_path('forum');
    if (!$page || $page->post_status !== 'publish' || !has_shortcode($page->post_content, 'steamgears_forum')) {
        return $vars;
    }

    unset($vars['post_type']);
    $vars['page_id'] = $page->ID;
    return $vars;
});

add_filter('shortcode_atts_steamgears_forum', static function (array $attributes): array {
    if (!is_page('forum') || !empty($attributes['board']) || !is_string($_GET['board'] ?? null)) {
        return $attributes;
    }

    $board = sanitize_key(wp_unslash($_GET['board']));
    if (defined('SGAP_Forum::BOARDS') && isset(SGAP_Forum::BOARDS[$board])) {
        $attributes['board'] = $board;
    }
    return $attributes;
});
