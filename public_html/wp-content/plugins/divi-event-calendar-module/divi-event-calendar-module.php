<?php
/**
 * Plugin Name: Divi Events Calendar
 * Plugin URI:  https://peeayecreative.com
 * Description: Easily integrate The Events Calendar plugin into Divi using our custom event modules to display beautiful highly-customizable grids, calendars, lists, and single event pages with incredible options and features for selecting, displaying, and styling events in the Visual Builder.
 * Version:     3.1.9
 * Author:      Pee-Aye Creative
 * Author URI:  https://peeayecreative.com
 * Update URI:  https://elegantthemes.com
 * License:     GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: decm-divi-event-calendar-module
 * Domain Path: /languages
 *
 * Divi Event Calendar Module is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * any later version.
 *
 * Divi Event Calendar Module is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Divi Event Calendar Module. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
 */
if (!defined('ABSPATH')) {
    die('Direct access forbidden.');
}
if (!defined('PAC_DEC_UPDATE_URI')):
    define('PAC_DEC_UPDATE_URI', "https://elegantthemes.com");
endif;
if (!defined('PAC_DEC_COMBINED_FILE')):
    define('PAC_DEC_COMBINED_FILE', true);
endif;

/**
 * Whether a directory (theme or Divi Builder plugin root) ships the classic
 * Divi builder tree at includes/builder/.
 *
 * @param string $abs_dir Absolute path to theme or plugin root.
 * @return bool
 */
function decm_theme_directory_has_divi_builder($abs_dir)
{
    if (!is_string($abs_dir) || $abs_dir === '' || !is_dir($abs_dir)) {
        return false;
    }
    // Paths present in standard Divi / Extra distributions regardless of folder rename.
    return file_exists($abs_dir . '/includes/builder/functions.php')
        || file_exists($abs_dir . '/includes/builder/core.php');
}

/**
 * Whether a directory ships Divi 5 builder (filesystem signal, not theme slug).
 *
 * @param string $abs_dir Absolute path to theme or plugin root.
 * @return bool
 */
function decm_theme_directory_has_divi5_builder($abs_dir)
{
    if (!is_string($abs_dir) || $abs_dir === '' || !is_dir($abs_dir)) {
        return false;
    }

    return is_dir($abs_dir . '/includes/builder-5');
}

/**
 * Read ET_BUILDER_PRODUCT_VERSION from builder files (works before WordPress loads the theme).
 *
 * @param string $abs_dir Absolute path to theme root.
 * @return string
 */
function decm_read_builder_product_version_from_directory($abs_dir)
{
    if (!is_string($abs_dir) || $abs_dir === '' || !is_dir($abs_dir)) {
        return '';
    }

    $files = array(
        $abs_dir . '/includes/builder/functions.php',
        $abs_dir . '/includes/builder/core.php',
    );

    foreach ($files as $file) {
        if (!is_readable($file)) {
            continue;
        }

        $chunk = @file_get_contents($file, false, null, 0, 16384);
        if (!is_string($chunk) || $chunk === '') {
            continue;
        }

        if (preg_match(
            "/define\s*\(\s*['\"]ET_BUILDER_PRODUCT_VERSION['\"]\s*,\s*['\"]([^'\"]+)['\"]\s*\)/",
            $chunk,
            $matches
        )) {
            return $matches[1];
        }
    }

    return '';
}

/**
 * Read ET_BUILDER_PLUGIN_VERSION from the standalone Divi Builder plugin main file.
 *
 * @param string $abs_dir Absolute path to Divi Builder plugin root.
 * @return string
 */
function decm_read_builder_plugin_version_from_directory($abs_dir)
{
    if (!is_string($abs_dir) || $abs_dir === '' || !is_dir($abs_dir)) {
        return '';
    }

    $file = $abs_dir . '/divi-builder.php';
    if (!is_readable($file)) {
        return '';
    }

    $chunk = @file_get_contents($file, false, null, 0, 8192);
    if (!is_string($chunk) || $chunk === '') {
        return '';
    }

    if (preg_match(
        "/define\s*\(\s*['\"]ET_BUILDER_PLUGIN_VERSION['\"]\s*,\s*['\"]([^'\"]+)['\"]\s*\)/",
        $chunk,
        $matches
    )) {
        return $matches[1];
    }

    return '';
}

/**
 * Whether the standalone Divi Builder plugin is active (not Divi/Extra theme builder).
 *
 * @return bool
 */
function decm_is_divi_builder_plugin_active()
{
    // Divi Builder plugin self-disables when Divi/Extra theme builder is present.
    if (defined('ET_BUILDER_THEME') && ET_BUILDER_THEME) {
        return false;
    }
    if (function_exists('et_divi_fonts_url')) {
        return false;
    }

    if (defined('ET_BUILDER_PLUGIN_ACTIVE') && ET_BUILDER_PLUGIN_ACTIVE) {
        return true;
    }

    if (!function_exists('is_plugin_active')) {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
    }

    if (!function_exists('is_plugin_active')) {
        return false;
    }

    if (is_plugin_active('divi-builder/divi-builder.php')) {
        return true;
    }

    if (!function_exists('get_plugins')) {
        return false;
    }

    foreach (get_plugins() as $basename => $data) {
        if (!is_plugin_active($basename)) {
            continue;
        }

        if (
            (isset($data['Name']) && $data['Name'] === 'Divi Builder')
            || substr($basename, -strlen('divi-builder.php')) === 'divi-builder.php'
        ) {
            return true;
        }
    }

    return false;
}

/**
 * Locate the Divi Builder plugin directory when the plugin (not Divi/Extra theme) is active.
 *
 * @return string Absolute path or empty string.
 */
function decm_locate_divi_builder_plugin_directory()
{
    if (!decm_is_divi_builder_plugin_active()) {
        return '';
    }

    if (defined('ET_BUILDER_PLUGIN_DIR')) {
        $dir = wp_normalize_path(untrailingslashit(ET_BUILDER_PLUGIN_DIR));
        if (decm_theme_directory_has_divi_builder($dir)) {
            return $dir;
        }
    }

    if (!function_exists('get_plugins')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $candidates = array('divi-builder/divi-builder.php');
    foreach (get_plugins() as $basename => $data) {
        if (
            (isset($data['Name']) && $data['Name'] === 'Divi Builder')
            || substr($basename, -strlen('divi-builder.php')) === 'divi-builder.php'
        ) {
            $candidates[] = $basename;
        }
    }

    $candidates = array_unique($candidates);
    foreach ($candidates as $basename) {
        if (!function_exists('is_plugin_active') || !is_plugin_active($basename)) {
            continue;
        }

        $dir = wp_normalize_path(dirname(WP_PLUGIN_DIR . '/' . $basename));
        if (decm_theme_directory_has_divi_builder($dir)) {
            return $dir;
        }
    }

    return '';
}

/**
 * Locate Divi builder files from the active theme (Divi/Extra) or Divi Builder plugin.
 *
 * @return string Absolute path or empty string.
 */
function decm_locate_divi_builder_directory()
{
    $theme_dir = decm_locate_divi_builder_theme_directory();
    if ($theme_dir !== '') {
        return $theme_dir;
    }

    return decm_locate_divi_builder_plugin_directory();
}

/**
 * Locate the theme directory that contains Divi builder files (parent theme when a child is active).
 *
 * @return string Absolute path or empty string.
 */
function decm_locate_divi_builder_theme_directory()
{
    if (!function_exists('wp_get_theme')) {
        return '';
    }

    $theme = wp_get_theme();
    if (!$theme || !$theme->exists()) {
        return '';
    }

    $candidates = array($theme);
    $parent = $theme->parent();
    if ($parent && $parent->exists()) {
        $candidates[] = $parent;
    }

    foreach ($candidates as $t) {
        // Parent template path first so child themes resolve to Divi/Extra, not the child folder.
        $dirs = array_unique(array_filter(array(
            $t->get_template_directory(),
            $t->get_stylesheet_directory(),
        )));

        foreach ($dirs as $dir) {
            if (decm_theme_directory_has_divi_builder($dir)) {
                return $dir;
            }
        }
    }

    return '';
}

/**
 * Theme object whose style.css Version matches the directory that owns the builder.
 *
 * @param string $builder_dir Absolute path to theme root containing includes/builder.
 * @return WP_Theme|null
 */
function decm_get_theme_for_builder_directory($builder_dir)
{
    if (!function_exists('wp_get_theme') || !is_string($builder_dir) || $builder_dir === '') {
        return null;
    }

    $builder_dir = wp_normalize_path($builder_dir);
    $theme = wp_get_theme();

    if (!$theme || !$theme->exists()) {
        return null;
    }

    $to_check = array($theme);
    $parent = $theme->parent();
    if ($parent && $parent->exists()) {
        $to_check[] = $parent;
    }

    foreach ($to_check as $t) {
        $dirs = array_unique(array_filter(array(
            wp_normalize_path($t->get_stylesheet_directory()),
            wp_normalize_path($t->get_template_directory()),
        )));

        if (in_array($builder_dir, $dirs, true)) {
            // Builder files live on the parent template path for child themes.
            if ($builder_dir === wp_normalize_path($t->get_template_directory()) && $t->parent()) {
                return $t->parent();
            }

            return $t;
        }
    }

    return $parent && $parent->exists() ? $parent : $theme;
}

/**
 * Resolve Divi / Divi Builder product version without relying on theme directory slug
 * ("motion", "motion-child"), stylesheet slug, or the child theme Version header.
 *
 * @return string Version string (e.g. 4.27.4, 5.5.1) or empty string if not applicable.
 */
function decm_get_divi_compatible_builder_version()
{
    if (defined('ET_BUILDER_PRODUCT_VERSION')) {
        $product = ET_BUILDER_PRODUCT_VERSION;
        if (is_string($product) && $product !== '') {
            return $product;
        }
    }

    if (defined('ET_BUILDER_PLUGIN_VERSION')) {
        $plugin = ET_BUILDER_PLUGIN_VERSION;
        if (is_string($plugin) && $plugin !== '') {
            return $plugin;
        }
    }

    $builder_dir = decm_locate_divi_builder_directory();
    if ($builder_dir === '') {
        return '';
    }

    $from_builder = decm_read_builder_product_version_from_directory($builder_dir);
    if ($from_builder !== '') {
        return $from_builder;
    }

    $from_plugin = decm_read_builder_plugin_version_from_directory($builder_dir);
    if ($from_plugin !== '') {
        return $from_plugin;
    }

    $owner = decm_get_theme_for_builder_directory($builder_dir);
    if ($owner) {
        $ver = $owner->get('Version');
        if (is_string($ver) && $ver !== '') {
            return $ver;
        }
    }

    return '';
}

/**
 * Whether the active environment should load the Divi 5 (D5) module package.
 *
 * @param string $product_version From decm_get_divi_compatible_builder_version().
 * @param string $builder_dir     From decm_locate_divi_builder_directory().
 * @return bool
 */
function decm_should_load_divi5_modules($product_version, $builder_dir = '')
{
    if (is_string($product_version) && $product_version !== '') {
        if (strpos($product_version, '5.') === 0) {
            return true;
        }
        if (strpos($product_version, '4.') === 0) {
            return false;
        }
    }

    if ($builder_dir === '') {
        $builder_dir = decm_locate_divi_builder_directory();
    }

    return $builder_dir !== '' && decm_theme_directory_has_divi5_builder($builder_dir);
}

/**
 * Load D4/D5 integration once a supported Divi builder version is detected.
 */
function decm_bootstrap_divi_events_calendar_modules()
{
    static $bootstrapped = false;
    if ($bootstrapped) {
        return;
    }

    $builder_dir = decm_locate_divi_builder_directory();
    if ($builder_dir === '') {
        return;
    }

    $product_version = decm_get_divi_compatible_builder_version();
    $load_d5 = decm_should_load_divi5_modules($product_version, $builder_dir);

    if (!$load_d5 && $product_version !== '' && strpos($product_version, '4.') !== 0) {
        // Unknown version string and no D5 filesystem markers — do not guess.
        if (!decm_theme_directory_has_divi5_builder($builder_dir)) {
            return;
        }
        $load_d5 = true;
    }

    if (!$load_d5 && $product_version === '' && decm_theme_directory_has_divi5_builder($builder_dir)) {
        $load_d5 = true;
    }

    $base = plugin_dir_path(__FILE__);

    if ($load_d5) {
        require_once $base . 'D5/divi-event-calendar-module.php';
        if (!function_exists('decm_register_module')) {
            /**
             * Boot D4 module classes for Divi 5 leftover shortcodes / shortcode-module fallbacks.
             *
             * DiviExtension hooks module loading on et_builder_ready / divi_extensions_init.
             * On Divi 5 those actions often already ran before this file is required, so we
             * must explicitly initialize the extension and load modules when late.
             */
            function decm_register_module()
            {
                require_once plugin_dir_path(__FILE__) . 'D4/divi-event-calendar-module.php';

                // Extension normally boots on divi_extensions_init — force it if that already passed.
                if (function_exists('decm_initialize_extension') && !class_exists('DECM_DiviEventCalendarModule', false)) {
                    decm_initialize_extension();
                }

                // Modules normally load on et_builder_ready via DiviExtension::hook_et_builder_ready().
                if (class_exists('ET_Builder_Element') && !class_exists('DECM_DiviEventCalendar', false)) {
                    $loader = plugin_dir_path(__FILE__) . 'D4/includes/loader.php';
                    if (is_readable($loader)) {
                        require_once $loader;
                    }
                }
            }
        }
        add_action('et_builder_ready', 'decm_register_module');
        // Divi 5 only lazy-registers a subset of third-party D4 slugs (e.g. decm_event_display).
        // Unregistered leftovers like [decm_divi_event_calendar] print as raw text after migration.
        decm_register_d5_legacy_shortcode_compat();
        $bootstrapped = true;
        return;
    }

    require_once $base . 'D4/divi-event-calendar-module.php';
    $bootstrapped = true;
}

/**
 * D4 shortcode slugs that must remain renderable on Divi 5 front-end / shortcode-module fallbacks.
 *
 * @return string[]
 */
function decm_get_d4_module_shortcode_slugs()
{
    return [
        'decm_divi_event_calendar',
        'decm_event_display',
        'decm_event_filter',
        'decm_event_filter_child',
        'diec_event_page',
        'diec_event_carousel',
        'dcet_event_ticket',
        'decs_event_subscriber',
    ];
}

/**
 * Keep Divi's third-party shortcode slug cache aware of every DECM D4 module.
 */
function decm_sync_third_party_shortcode_slugs()
{
    if (!function_exists('et_get_option') || !function_exists('et_update_option')) {
        return;
    }

    $slugs  = decm_get_d4_module_shortcode_slugs();
    $stored = et_get_option('all_third_party_shortcode_slugs', [], '', true);
    if (!is_array($stored)) {
        $stored = [];
    }

    $missing = array_values(array_diff($slugs, $stored));
    if ($missing === []) {
        return;
    }

    et_update_option('all_third_party_shortcode_slugs', array_values(array_unique(array_merge($stored, $slugs))));
}

/**
 * Lazy-render a D4 module shortcode after loading the Divi shortcode framework.
 *
 * @param array|string $atts    Shortcode attributes.
 * @param string|null  $content Enclosed content.
 * @param string       $tag     Shortcode tag.
 * @return string
 */
function decm_render_d4_shortcode_compat($atts, $content, $tag)
{
    static $loading = [];

    $tag = (string) $tag;
    if ($tag === '' || !empty($loading[$tag])) {
        return '';
    }

    $loading[$tag] = true;

    if (function_exists('et_load_shortcode_framework')) {
        et_load_shortcode_framework($tag);
    }

    // et_builder_ready may already have fired without our modules; force D4 load.
    if (function_exists('decm_register_module')) {
        decm_register_module();
    }

    $loading[$tag] = false;

    global $shortcode_tags;
    $callback = isset($shortcode_tags[$tag]) ? $shortcode_tags[$tag] : null;
    if (
        !$callback
        || $callback === 'decm_render_d4_shortcode_compat'
        || $callback === '__return_empty_string'
    ) {
        return '';
    }

    $attr_string = '';
    if (is_array($atts)) {
        foreach ($atts as $name => $value) {
            if (is_int($name)) {
                $attr_string .= ' ' . $value;
                continue;
            }
            $attr_string .= sprintf(' %s="%s"', $name, esc_attr((string) $value));
        }
    }

    $inner = (string) $content;
    $shortcode = $inner !== ''
        ? "[{$tag}{$attr_string}]{$inner}[/{$tag}]"
        : "[{$tag}{$attr_string}]";

    return do_shortcode($shortcode);
}

/**
 * Register placeholders so leftover D4 shortcodes still execute on Divi 5.
 */
function decm_register_d4_shortcode_placeholders()
{
    global $shortcode_tags;

    foreach (decm_get_d4_module_shortcode_slugs() as $slug) {
        $callback = isset($shortcode_tags[$slug]) ? $shortcode_tags[$slug] : null;
        // Replace missing or Divi lazy placeholders so leftover shortcodes actually render.
        if (!$callback || $callback === '__return_empty_string') {
            add_shortcode($slug, 'decm_render_d4_shortcode_compat');
        }
    }
}

/**
 * Re-process leftover D4 shortcodes if a first do_shortcode pass left them raw.
 *
 * @param string $content Rendered content.
 * @return string
 */
function decm_reprocess_legacy_shortcodes_in_content($content)
{
    if (!is_string($content) || $content === '') {
        return $content;
    }

    $needs_reprocess = false;
    foreach (decm_get_d4_module_shortcode_slugs() as $slug) {
        if (false !== strpos($content, '[' . $slug)) {
            $needs_reprocess = true;
            break;
        }
    }

    if (!$needs_reprocess) {
        return $content;
    }

    decm_register_d4_shortcode_placeholders();
    return do_shortcode($content);
}

/**
 * Wire Divi 5 front-end compatibility for unconverted D4 shortcodes.
 */
function decm_register_d5_legacy_shortcode_compat()
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    add_action('init', 'decm_sync_third_party_shortcode_slugs', 5);
    add_action('et_builder_module_lazy_shortcodes_registered', 'decm_register_d4_shortcode_placeholders', 20);
    // Fallback when shortcode manager never fires (forced framework off + no lazy pass).
    add_action('wp', 'decm_register_d4_shortcode_placeholders', 5);
    add_filter('divi_shortcode_module_rendered_content', 'decm_reprocess_legacy_shortcodes_in_content', 20);
    // Safety nets for leftover D4 shortcodes outside shortcode-module wrappers.
    add_filter('the_content', 'decm_reprocess_legacy_shortcodes_in_content', 12);
    add_filter('et_builder_render_layout', 'decm_reprocess_legacy_shortcodes_in_content', 12);
}

// plugins_loaded: builder constants may be undefined; filesystem detection still works for child themes.
add_action('plugins_loaded', 'decm_bootstrap_divi_events_calendar_modules', 99);
// after_setup_theme: ET_BUILDER_PRODUCT_VERSION is defined once the theme loads.
add_action('after_setup_theme', 'decm_bootstrap_divi_events_calendar_modules', 20);
