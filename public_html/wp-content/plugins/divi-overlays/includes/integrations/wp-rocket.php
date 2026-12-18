<?php
/**
 * Provide compatibility with other plugins.
 *
 * Integrates with: WP Rocket
 * Scope: Fix compatibility with code minification and "Remove Unused CSS"
 *
 */

defined( 'ABSPATH' ) || exit;


/**
 * Instructs Caching plugins to NOT combine our script.
 *
 * @since 3.1
 *
 * @param array $exclude_list Default exclude list.
 *
 * @return array Extended exclude list.
 */
function dov_integration_wp_rocket_exclude_inline_content( $exclude_list ) {
	
	$exclude_list[] = 'var dov_globalresponsivevalues = {';
	$exclude_list[] = 'var overlays_with_css_trigger = {';
	$exclude_list[] = 'var overlays_with_automatic_trigger = {';
	$exclude_list[] = 'var divioverlays_ajaxurl';

	return $exclude_list;
}

// Do not combine the popup loader script with other scripts,
// to preserve the script position.
add_filter(
	'rocket_excluded_inline_js_content',
	'dov_integration_wp_rocket_exclude_inline_content'
);

// Do not delay our script.
add_filter(
	'rocket_delay_js_exclusions',
	'dov_integration_wp_rocket_exclude_inline_content'
);

/**
 * CSS safelist to exclude from WP Rocket's 'Unused CSS' option.
 * The array may contain CSS filenames, IDs or classes.
 *
 * @since 3.1
 *
 * @param array[] $css_safelist list of CSS filenames, IDs or classes.
 *
 * @return array[]with-close
 */
function dov_rocket_css_safelist( $css_safelist ) {
	
	$dov_css_safelist = array(
		'body .divioverlay',
		'.divioverlay',
		'.overlay-entry-content'
	);

	return array_merge( $css_safelist, $dov_css_safelist );
}
add_filter( 'rocket_rucss_safelist', 'dov_rocket_css_safelist', 10, 1 );

add_filter( 'rocket_rucss_inline_atts_exclusions', 'dov_rocket_css_safelist', 10, 1 );


/**
 * Filters the styles attributes to be skipped (blocked) by RemoveUnusedCSS.
 *
 * @since 3.1
 *
 * @param array $skipped_attr Array of safelist values.
 *
 * @return array[]
 */
function dov_rocket_rucss_skip_styles_with_attr( $skipped_attr ) {
	
	$pfd_skipped_attr = array(
		'id="divioverlay-styles"',
		"id='divioverlay-styles'",
		'class="divioverlay-design-styles"',
		"class='divioverlay-design-styles'",
		'class="divioverlay-customclosebutton-styles"',
		"class='divioverlay-customclosebutton-styles'",
		'class="et_divioverlays_inner_content_styles"',
		"class='et_divioverlays_inner_content_styles'"
	);
	
	return array_merge( $skipped_attr, $pfd_skipped_attr );
}

add_filter( 'rocket_rucss_skip_styles_with_attr', 'dov_rocket_rucss_skip_styles_with_attr' );


/**
 * Excludes scripts from WP Rocket
 *
 * @since 3.1
 *
 * @param Array $excluded_js An array of JS handles enqueued in WordPress.
 * @return Array the updated array of handles
 */
function dov_rocket_exclude_js( $excluded_js ) {
	
	$excluded_js[] = str_replace( home_url(), '', plugins_url( '/divi-overlays/assets/js/custom.js' ) );
	$excluded_js[] = str_replace( home_url(), '', plugins_url( '/divi-overlays/assets/js/jquery.exitintent.js' ) );

	return $excluded_js;
}
add_filter( 'rocket_exclude_js', 'dov_rocket_exclude_js', 10, 1 );
