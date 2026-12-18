<?php

add_action('admin_enqueue_scripts', 'pac_dec_enqueue_admin_assets');
function pac_dec_enqueue_admin_assets() {
    global $pagenow;

    // Check page and user permission logic here
    $is_main_plugin_page = $pagenow === 'admin.php' && isset($_GET['page']) && $_GET['page'] === 'divi-events-calendar'; //phpcs:ignore
    if ( $is_main_plugin_page) {

            // Register and enqueue scripts
            wp_register_script('pac_dec_bundle_js', PAC_DEC_PLUGIN_URL . '/dashboard/build/bundle.js', [ 'jquery', 'wp-element', 'wp-i18n' ], wp_rand(), true);
            // wp_set_script_translations('pac_dec_bundle_js', PAC_DEC_PLUGIN_TEXT_DOMAIN, PAC_DEC_PLUGIN_PATH . 'languages');
            wp_enqueue_script('pac_dec_bundle_js');
            wp_enqueue_script(
                'pac_dec_changelog_highlight',
                PAC_DEC_PLUGIN_URL . '/dashboard/include/js/changelog-highlight.js',
                [ 'pac_dec_bundle_js' ],
                PAC_DEC_PLUGIN_VERSION,
                true
            );

            wp_localize_script( 'pac_dec_bundle_js', 'pacDecAppLocalizer', [
                'apiUrl'             => rtrim(rest_url(), '/'),
                'nonce'              => wp_create_nonce('wp_rest'),
                'home_url'           => untrailingslashit( home_url() ),
                'license'            => str_contains(PAC_DEC_UPDATE_URI, 'elegantthemes'),
                'PAC_DEC_PLUGIN_TEXT_DOMAIN' => PAC_DEC_PLUGIN_TEXT_DOMAIN,
                'version' => PAC_DEC_PLUGIN_VERSION
            ]);

            wp_enqueue_style('pac-dec-admin-style', plugins_url('/dashboard/include/css/dec-style.min.css', PAC_DEC_PLUGIN_FILE), [], PAC_DEC_PLUGIN_VERSION, 'all');
        
    }
}


function pac_dec_get_user_details() {
    $current_user = wp_get_current_user();
    if (!defined('PAC_DEC_CURRENT_USERLOGIN')):
        define('PAC_DEC_CURRENT_USERLOGIN', $current_user->user_login);
    endif;
    if (!defined('PAC_DEC_CURRENT_USERNAME')):
        $full_name = trim($current_user->first_name . ' ' . $current_user->last_name);
        define('PAC_DEC_CURRENT_USERNAME', $full_name !== '' ? $full_name : $current_user->display_name);
    endif;
    if (!defined('PAC_DEC_CURRENT_USER_EMAIL')):
        define('PAC_DEC_CURRENT_USER_EMAIL', $current_user->user_email);
    endif;
    if (!defined('PAC_DEC_USER_PREMISSION')):
        define('PAC_DEC_USER_PREMISSION', is_super_admin($current_user->ID) || (bool)array_intersect(['administrator'], $current_user->roles));
    endif;
}
add_action('init', 'pac_dec_get_user_details');


require_once PAC_DEC_PLUGIN_PATH . 'dashboard/include/php/pac-dec-create-admin-menu.php';
require_once PAC_DEC_PLUGIN_PATH . 'dashboard/include/php/pac-dec-routes.php';
require_once PAC_DEC_PLUGIN_PATH . 'dashboard/include/php/pac-dec-temp-login.php';
require_once PAC_DEC_PLUGIN_PATH . 'dashboard/include/php/pac-dec-helper.php';

/**
 * Delete pac_plugin_data whenever ANY plugin is activated
 */
add_action( 'activated_plugin', 'pac_dec_delete_data_on_any_plugin_change' );

/**
 * Delete pac_plugin_data whenever ANY plugin is deactivated
 */
add_action( 'deactivated_plugin', 'pac_dec_delete_data_on_any_plugin_change' );

function pac_dec_delete_data_on_any_plugin_change( $plugin ) {
    delete_option( 'pac_plugin_data' );
}