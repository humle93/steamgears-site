<?php
// Loaded by smoke.php with synthetic options and a transport that never uses the network.
if (!function_exists('wp_check_filetype')) {
    function wp_check_filetype($path) {
        return ['type' => str_ends_with($path, '.mp4') ? 'video/mp4' : false];
    }
}
(function () {
    foreach (['status', 'upload', 'update-video', 'set-thumbnail', 'playlists'] as $action) {
        $ability = $GLOBALS['abilities']['steamgears-autopilot/youtube-' . $action] ?? [];
        check('youtube: registered admin tool ' . $action, ($ability['permission_callback'] ?? []) === [SGAP_Abilities::class, 'can_manage']);
    }
    ob_start();
    SGAP_Admin::socialsteam();
    $page = ob_get_clean();
    check('socialsteam: Pinterest controls available', str_contains($page, 'Connect Pinterest') && str_contains($page, 'Publish test pin'));
    check('youtube: client ID only in keys', !in_array('youtube_client_id', SGAP_Setup::TABS['publishing'][2], true)
        && SGAP_Keys::PROVIDERS['youtube']['extra'] === ['youtube_client_id']);
    check('youtube: reject path outside uploads', is_wp_error(SGAP_Abilities::youtube_upload(['file_path' => __FILE__, 'title' => 'Test'])));
    $opts = $GLOBALS['opts'];
    $transients = $GLOBALS['transients'];
    foreach (['client_id', 'client_secret', 'refresh_token'] as $key) {
        $GLOBALS['opts']['sgap_youtube_' . $key] = 'fixture';
    }
    $GLOBALS['transients'][SGAP_YouTube::TRANSIENT] = 'fixture';
    $requests = [];
    SGAP_YouTube::$transport = static function ($method, $url, $args) use (&$requests) {
        $requests[] = [$method, $url, $args];
        $data = ['id' => 'mock-video'];
        if ($method === 'GET') {
            $data = ['items' => [['snippet' => ['title' => 'Original', 'categoryId' => '22', 'tags' => ['kept']],
                'status' => ['privacyStatus' => 'private']]]];
        }
        return ['response' => ['code' => 200], 'body' => json_encode($data),
            'headers' => ['location' => 'https://www.googleapis.com/upload/youtube/v3/videos?upload_id=test']];
    };
    SGAP_Abilities::youtube_update_video(['video_id' => 'mock-video', 'title' => 'Edited']);
    $body = json_decode($requests[1][2]['body'] ?? '{}', true);
    check('youtube: partial update preserves metadata and excludes status', ($body['snippet'] ?? []) ===
        ['title' => 'Edited', 'categoryId' => '22', 'tags' => ['kept']] && !isset($body['status']));
    $base = wp_upload_dir()['basedir'];
    if (!is_dir($base)) mkdir($base, 0700, true);
    $file = $base . '/' . bin2hex(random_bytes(8)) . '.mp4';
    file_put_contents($file, 'mock');
    try {
        $GLOBALS['opts']['sgap_youtube_privacy'] = 'public';
        check('youtube: legacy public setting cannot authorize upload', SGAP_YouTube::default_privacy() === 'private');
        foreach ([['privacy' => 'public'], ['privacy' => 'unlisted'], ['privacy' => 'invalid'], ['publish_at' => '2030-01-01T10:00:00Z']] as $unsafe) {
            $before = count($requests);
            check('youtube: unsafe upload blocked before network ' . json_encode($unsafe),
                is_wp_error(SGAP_Abilities::youtube_upload(['file_path' => $file, 'title' => 'Fixture'] + $unsafe))
                && count($requests) === $before);
            check('youtube: unsafe update blocked before network ' . json_encode($unsafe),
                is_wp_error(SGAP_Abilities::youtube_update_video(['video_id' => 'mock-video'] + $unsafe))
                && count($requests) === $before);
        }
        check('youtube: direct request cannot bypass visibility gate',
            is_wp_error(SGAP_YouTube::request('PUT', '/videos', ['id' => 'mock-video', 'status' => ['privacyStatus' => 'public']]))
            && count($requests) === 2);
        $result = SGAP_Abilities::youtube_upload(['file_path' => $file, 'title' => 'Fixture']);
        $init = json_decode($requests[2][2]['body'] ?? '{}', true);
        check('youtube: new video is private with no automatic release',
            ($init['status']['privacyStatus'] ?? '') === 'private' && !isset($init['status']['publishAt']));
        check('youtube: upload uses the session URL and correct byte range', !is_wp_error($result)
            && $result['video_id'] === 'mock-video' && $requests[3][0] === 'PUT'
            && $requests[3][2]['headers']['Content-Range'] === 'bytes 0-3/4');
        $GLOBALS['opts']['sgap_youtube_privacy'] = 'public';
        $requests = [];
        $result = SGAP_Abilities::youtube_upload(['file_path' => $file, 'title' => 'Fixture']);
        $init = json_decode($requests[0][2]['body'] ?? '{}', true);
        check('youtube: omission keeps a manual upload private despite a legacy public setting',
            !is_wp_error($result) && ($init['status']['privacyStatus'] ?? '') === 'private'
            && !isset($init['status']['publishAt']));

        $requests = [];
        $result = SGAP_YouTube::publish(['video_path' => $file, 'title' => 'Fixture']);
        $init = json_decode($requests[0][2]['body'] ?? '{}', true);
        check('youtube: queued video stays private despite a legacy public setting',
            !is_wp_error($result) && ($init['status']['privacyStatus'] ?? '') === 'private'
            && !isset($init['status']['publishAt']));

        $requests = [];
        $result = SGAP_Abilities::youtube_upload(['file_path' => $file, 'title' => 'Fixture', 'privacy' => 'public']);
        $init = json_decode($requests[0][2]['body'] ?? '{}', true);
        check('youtube: an explicitly public upload retains the requested visibility',
            !is_wp_error($result) && ($init['status']['privacyStatus'] ?? '') === 'public');
    } finally {
        unlink($file);
        SGAP_YouTube::$transport = null;
        $GLOBALS['opts'] = $opts;
        $GLOBALS['transients'] = $transients;
    }
})();
