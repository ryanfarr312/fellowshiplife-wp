<?php
/**
 * Plugin Name: Managed updates (FellowshipLIFE)
 * Description: Plugins and themes are updated through GitHub, so WordPress must not auto-update them on the server. Core security updates are not affected.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'auto_update_plugin', '__return_false', 99 );
add_filter( 'auto_update_theme', '__return_false', 99 );
