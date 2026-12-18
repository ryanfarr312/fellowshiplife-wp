<?php
/**
 * PAC Global Settings loader.
 *
 * Every Pee-Aye Creative plugin bundles the pac-global-settings folder and
 * includes this file. Each copy announces its version; once all plugins have
 * loaded, only the newest copy boots, so the site gets one "Global Settings"
 * page and one saved set of settings however many PAC plugins are active.
 *
 * Keep this file tiny and backward compatible: the function below is defined
 * by whichever copy loads first, which may be an older one.
 */
if (!defined('ABSPATH')) {
    exit;
}

// Bump this whenever anything in the pac-global-settings folder changes.
$GLOBALS['pac_global_settings_candidates'][__DIR__] = '1.1.0';

if (!function_exists('pac_global_settings_boot')):
    function pac_global_settings_boot(): void
    {
        $candidates = $GLOBALS['pac_global_settings_candidates'] ?? [];
        if (!is_array($candidates) || empty($candidates) || defined('PAC_GLOBAL_SETTINGS_VERSION')) {
            return;
        }
        uasort($candidates, 'version_compare');
        $dir = array_key_last($candidates);
        define('PAC_GLOBAL_SETTINGS_VERSION', $candidates[$dir]);
        define('PAC_GLOBAL_SETTINGS_DIR', $dir);
        require_once $dir.'/includes/class-pac-global-settings.php';
        PAC_Global_Settings::init();
    }

    add_action('plugins_loaded', 'pac_global_settings_boot', 5);
endif;
