<?php
/**
 * Tests the Publer and AI API keys as soon as they are saved, and shows the
 * result as an admin notice. Also available as a dashboard button and a
 * Claude/MCP ability. The checks only read; none of them costs AI tokens.
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_KeyCheck {
    /** Saving any of these settings triggers a check. */
    const WATCH = ['publer_api_key', 'publer_workspace_id', 'channels', 'mwapi_api_key', 'mwapi_model',
        'openrouter_api_key', 'ai_text_provider'];
    const PENDING = 'sgap_keycheck_pending';
    const RESULT = 'sgap_key_status';

    public static function init(): void {
        foreach (self::WATCH as $key) {
            add_action('update_option_sgap_' . $key, [__CLASS__, 'flag']);
            add_action('add_option_sgap_' . $key, [__CLASS__, 'flag']);
        }
        add_action('admin_notices', [__CLASS__, 'notices']);
    }

    /** A watched setting changed: check on the next admin page (after the settings redirect). */
    public static function flag(): void {
        set_transient(self::PENDING, 1, HOUR_IN_SECONDS);
    }

    public static function notices(): void {
        if (!get_transient(self::PENDING) || !current_user_can('manage_options')) {
            return;
        }
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || (!str_contains((string) $screen->id, 'sgap') && !str_contains((string) $screen->id, 'steamgears-autopilot'))) {
            return;
        }
        $result = self::run();
        foreach (['publer' => 'Publer', 'ai' => SGAP_AI::provider_name(), 'mwapi' => 'MWAPI', 'openrouter' => 'OpenRouter'] as $part => $label) {
            if ($part === 'mwapi' && SGAP_AI::provider() === 'mwapi') {
                continue; // already reported as the AI check
            }
            if ($part === 'openrouter' && SGAP_AI::provider() === 'openrouter') {
                continue; // already reported as the AI check
            }
            $check = $result[$part] ?? ['ok' => null, 'message' => ''];
            if ($check['ok'] === null) {
                continue; // no key saved: nothing to report
            }
            printf(
                '<div class="notice notice-%s is-dismissible"><p><strong>%s key test:</strong> %s</p></div>',
                $check['ok'] ? 'success' : 'error',
                esc_html($label),
                esc_html($check['message'])
            );
        }
    }

    /** Runs all key checks, stores the result for the dashboard and status tool, and returns it. */
    public static function run(): array {
        $ai = self::check_ai();
        $result = [
            'publer' => self::check_publer(),
            'ai' => $ai,
            'mwapi' => class_exists('SGAP_MWAPI') ? SGAP_MWAPI::check() : ['ok' => null, 'message' => ''],
            'openrouter' => SGAP_AI::provider() === 'openrouter'
                ? $ai
                : (class_exists('SGAP_OpenRouter') ? SGAP_OpenRouter::check() : ['ok' => null, 'message' => '']),
            'checked_at' => current_time('mysql')
        ];
        update_option(self::RESULT, $result, false);
        // Clear last: auto-filling the workspace id above flags a new check.
        delete_transient(self::PENDING);
        return $result;
    }

    /** @return array{ok: ?bool, message: string} ok is null when no key is saved. */
    public static function check_publer(): array {
        if (SGAP_Direct::only_mode()) {
            return ['ok' => null, 'message' => 'Direct mode: no Publer connection is required.'];
        }
        if (SGAP_RSS::enabled()) {
            return ['ok' => null, 'message' => 'RSS mode: no Publer API key needed. Add the feeds shown on the dashboard in Publer.'];
        }
        if (SGAP_Settings::get('publer_api_key') === '') {
            return ['ok' => null, 'message' => 'No Publer API key saved.'];
        }
        $workspaces = SGAP_Publer::workspaces();
        if (is_wp_error($workspaces)) {
            $status = (int) ($workspaces->get_error_data()['status'] ?? 0);
            $why = $status === 401 ? 'the key is invalid or revoked'
                : ($status === 403 ? 'the key lacks the "workspaces" scope (needs workspaces, accounts, posts, media)'
                : $workspaces->get_error_message());
            return ['ok' => false, 'message' => 'Publer refused the key: ' . $why . '.'];
        }
        $workspaces = array_values(array_filter((array) $workspaces, fn($w) => is_array($w) && !empty($w['id'])));
        $notes = [];
        if (SGAP_Settings::get('publer_workspace_id') === '') {
            if (count($workspaces) === 1) {
                SGAP_Settings::set('publer_workspace_id', (string) $workspaces[0]['id']);
                $notes[] = 'Workspace id filled in automatically (' . ($workspaces[0]['name'] ?? $workspaces[0]['id']) . ').';
            } else {
                $list = implode(', ', array_map(fn($w) => ($w['name'] ?? '?') . ' = ' . $w['id'], $workspaces));
                return ['ok' => false, 'message' => 'Key works, but choose a workspace id in Settings: ' . ($list ?: 'no workspaces found') . '.'];
            }
        } elseif (!in_array(SGAP_Settings::get('publer_workspace_id'), array_column($workspaces, 'id'), true)) {
            return ['ok' => false, 'message' => 'Key works, but the workspace id is not one of this key\'s workspaces.'];
        }
        $accounts = SGAP_Publer::accounts(true);
        if (is_wp_error($accounts)) {
            return ['ok' => false, 'message' => 'Could not list accounts: ' . $accounts->get_error_message() . ' (the key needs the "accounts" scope).'];
        }
        $providers = array_values(array_unique(array_column($accounts, 'provider')));
        $missing = array_values(array_diff(SGAP_Publer::channels(), $providers));
        $notes[] = count($accounts) . ' connected account(s): ' . ($providers ? implode(', ', $providers) : 'none') . '.';
        if ($missing) {
            return ['ok' => false, 'message' => 'Key works. ' . implode(' ', $notes) . ' No Publer account for: ' . implode(', ', $missing) . ' – connect it in Publer or remove it from Channels.'];
        }
        if (in_array('pinterest', SGAP_Publer::channels(), true) && SGAP_Settings::get('publer_pinterest_board') === '') {
            return ['ok' => false, 'message' => 'Key works. ' . implode(' ', $notes) . ' Set the Pinterest board id to post to Pinterest.'];
        }
        return ['ok' => true, 'message' => 'Key works. ' . implode(' ', $notes)];
    }

    /** @return array{ok: ?bool, message: string} ok is null when no key is saved. */
    public static function check_ai(): array {
        // 7.118.0 (P45): test the provider the AI actually uses, not always MWAPI.
        if (SGAP_AI::provider() === 'openrouter') {
            return SGAP_OpenRouter::check();
        }
        return SGAP_MWAPI::check();
    }
}
