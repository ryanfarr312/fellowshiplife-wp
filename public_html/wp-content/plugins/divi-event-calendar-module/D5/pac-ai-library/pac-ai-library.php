<?php
/**
 * PAC AI Library loader.
 *
 * Every Pee-Aye Creative plugin bundles the pac-ai-library folder and includes
 * this file, then calls pac_ai_library_register_plugin(). Each copy announces
 * its version; once all plugins have loaded, only the newest copy boots, so the
 * Divi builder shows one library window however many PAC plugins are active.
 *
 * Keep this file tiny and backward compatible: the functions below are defined
 * by whichever copy loads first, which may be an older one.
 */
if (!defined('ABSPATH')) {
    exit;
}

// Bump this whenever anything in the pac-ai-library folder changes.
$GLOBALS['pac_ai_library_candidates'][__DIR__] = '1.0.12';

if (!function_exists('pac_ai_library_register_plugin')):
    function pac_ai_library_register_plugin(string $slug, string $name): void
    {
        $GLOBALS['pac_ai_library_plugins'][sanitize_key($slug)] = $name;
    }
endif;

if (!function_exists('pac_ai_library_boot')):
    function pac_ai_library_boot(): void
    {
        $candidates = $GLOBALS['pac_ai_library_candidates'] ?? [];
        if (!is_array($candidates) || empty($candidates) || defined('PAC_AI_LIBRARY_VERSION')) {
            return;
        }
        uasort($candidates, 'version_compare');
        $dir = array_key_last($candidates);
        define('PAC_AI_LIBRARY_VERSION', $candidates[$dir]);
        define('PAC_AI_LIBRARY_DIR', $dir);
        require_once $dir.'/includes/bootstrap.php';
    }

    add_action('plugins_loaded', 'pac_ai_library_boot', 5);
endif;
