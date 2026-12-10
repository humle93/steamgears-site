<?php
/**
 * The Steamgears side menu: two entries, Status and Settings (7.119.0).
 *
 * The owner only looks at the status bar, so every other page is hidden from the menu — but not
 * unregistered. Each page keeps its row in $submenu with the class `sgap-menu-hidden` on its <li>,
 * which assets/menu.css hides. WordPress therefore still finds the page, its hook and its
 * capability check, and every address that points at one (OAuth callbacks to sgap-channels, alert
 * mails to sgap-diagnostics, notices to sgap-queue …) keeps opening. An unfinished setup guide stays
 * visible with its badge so a fresh install can still be set up.
 * Loaded from steamgears-autopilot.php.
 */

if (!defined('ABSPATH')) exit;

class SGAP_Menu {
    const PARENT = 'steamgears-autopilot';

    /** slug => label, in menu order. The first slug is the parent page WordPress opens. */
    const VISIBLE = ['steamgears-autopilot' => 'Status', 'sgap-settings' => 'Settings'];

    const HIDDEN_CLASS = 'sgap-menu-hidden';

    public static function init(): void {
        add_action('admin_menu', [__CLASS__, 'tidy'], 999);
    }

    /**
     * The new order, as a list of submenu rows. Pure, so the tests can run it without WordPress.
     * $current is accepted for the old signature; the menu no longer depends on the open page.
     */
    public static function arrange(array $rows, string $current = ''): array {
        $visible = [];
        $setup = [];
        $hidden = [];
        $by = [];
        foreach ($rows as $row) {
            $by[(string) $row[2]] = $row;
        }
        foreach (self::VISIBLE as $slug => $label) {
            if (isset($by[$slug])) {
                $row = $by[$slug];
                $row[0] = $label;
                $visible[] = $row;
                unset($by[$slug]);
            }
        }
        foreach ($by as $slug => $row) {
            // The setup guide carries an "awaiting-mod" badge until it is finished.
            if ($slug === 'sgap-setup' && str_contains((string) $row[0], 'awaiting-mod')) {
                $setup[] = $row;
                continue;
            }
            $row[4] = trim(($row[4] ?? '') . ' ' . self::HIDDEN_CLASS);
            $hidden[] = $row;
        }
        return array_merge($visible, $setup, $hidden);
    }

    public static function tidy(): void {
        global $submenu;
        if (empty($submenu[self::PARENT]) || !is_array($submenu[self::PARENT])) {
            return;
        }
        $submenu[self::PARENT] = self::arrange(array_values($submenu[self::PARENT]));
    }

    /**
     * Menu styling lives in assets/menu.css.
     *
     * Kept so the tests and any third-party call still work; nothing is printed into <head>.
     */
    public static function assets(): void {
        if (class_exists('SGAP_Assets')) {
            SGAP_Assets::enqueue_menu();
        }
    }
}
