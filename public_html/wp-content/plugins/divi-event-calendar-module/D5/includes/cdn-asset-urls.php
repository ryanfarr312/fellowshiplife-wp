<?php
/**
 * CDN and locally hosted asset URLs for Divi Events Calendar (D5).
 *
 * Replace DECM_CDN_* constants below when CDN versions change.
 * Replace DECM_LOCAL_* constants when local file paths change.
 *
 * @package DiviEventCalendarModule
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

// --- CDN URLs (live files) ---
define( 'DECM_CDN_MOMENT_WITH_LOCALES', 'https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment-with-locales.min.js' );
define( 'DECM_CDN_MOMENT', 'https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js' );
define( 'DECM_CDN_DATERANGEPICKER_CSS', 'https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css' );
define( 'DECM_CDN_DATERANGEPICKER_JS', 'https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js' );
define( 'DECM_CDN_JQUERY_UI_CSS', 'https://code.jquery.com/ui/1.13.2/themes/hot-sneaks/jquery-ui.css' );
define( 'DECM_CDN_JQUERY_UI_JS', 'https://code.jquery.com/ui/1.13.2/jquery-ui.js' );
define( 'DECM_CDN_LOADFILTER_JS', 'https://cdn.jsdelivr.net/gh/peeayecreative/dec@3.1.9/scripts/loadFilter.js' );
define( 'DECM_CDN_LOADMORE_JS', 'https://cdn.jsdelivr.net/gh/peeayecreative/dec@3.1.9/scripts/loadmore.js' );
define( 'DECM_CDN_FONT_AWESOME_CSS', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css' );
define( 'DECM_CDN_JQUERY', 'https://ajax.googleapis.com/ajax/libs/jquery/3.6.3/jquery.min.js' );

define( 'DECM_CDN_FULLCALENDAR_CORE', 'https://cdn.jsdelivr.net/npm/@fullcalendar/core@4.3.1/main.min.js' );
define( 'DECM_CDN_FULLCALENDAR_DAYGRID', 'https://cdn.jsdelivr.net/npm/@fullcalendar/daygrid@4.3.0/main.min.js' );
define( 'DECM_CDN_FULLCALENDAR_TIMEGRID', 'https://unpkg.com/@fullcalendar/timegrid@4.3.0/main.min.js' );
define( 'DECM_CDN_FULLCALENDAR_LIST', 'https://cdn.jsdelivr.net/npm/@fullcalendar/list@4.3.0/main.min.js' );
define( 'DECM_CDN_CALENDAR_MAIN_6', 'https://cdn.jsdelivr.net/gh/peeayecreative/dec-cdn@2.5.3/js/EventCalendar/main_6.js' );
define( 'DECM_CDN_CALENDAR_MAIN_7', 'https://cdn.jsdelivr.net/gh/peeayecreative/dec-cdn@2.5.3/js/EventCalendar/main_7.js' );
define( 'DECM_CDN_CALENDAR_LOCALES_ALL', 'https://cdn.jsdelivr.net/gh/peeayecreative/dec-cdn@2.5.9/js/EventCalendar/locales-all.min.js' );
define( 'DECM_CDN_CALENDAR_SHOW_JS', 'https://cdn.jsdelivr.net/gh/peeayecreative/dec@3.1.9/packages/calender_show.js' );

define( 'DECM_CDN_CAROUSEL_OWL', 'https://cdn.jsdelivr.net/gh/peeayecreative/dec@3.0.8/packages/EventEc-carousel.min.js' );
define( 'DECM_CDN_CAROUSEL_JS', 'https://cdn.jsdelivr.net/gh/peeayecreative/dec@3.1.9/packages/EventCarousel.js' );

/**
 * Plugin root URL (parent of D5/).
 *
 * @return string
 */
function decm_get_plugin_root_url() {
	static $url = null;

	if ( null === $url ) {
		$url = trailingslashit( plugin_dir_url( dirname( DIVI_EVENT_CALENDAR_MODULES_PATH ) . '/divi-event-calendar-module.php' ) );
	}

	return $url;
}

/**
 * Whether show_cdn_link is enabled (use locally hosted files).
 *
 * @param string $show_cdn_link Module attribute value.
 * @return bool
 */
function decm_uses_local_assets( $show_cdn_link ) {
	return in_array( (string) $show_cdn_link, array( 'on', 'true', '1' ), true );
}

/**
 * Assets that only exist in the plugin (no CDN counterpart for the GDPR toggle).
 *
 * @return string[]
 */
function decm_always_local_asset_keys() {
	return array(
		'responsive_layout_js',
	);
}

/**
 * Get asset URL by key.
 *
 * Respects Use Locally Hosted Files (GDPR): off = CDN, on = plugin files.
 *
 * @param string $key       Asset identifier.
 * @param bool   $use_local Whether to return the locally hosted URL.
 * @return string
 */
function decm_get_asset_url( $key, $use_local = false ) {
	$root = decm_get_plugin_root_url();

	$bundled_loadfilter_js = $root . 'D5/scripts/loadFilter.js';
	$bundled_loadmore_js   = $root . 'D5/scripts/loadmore.js';

	$cdn_urls = array(
		'moment_with_locales'   => DECM_CDN_MOMENT_WITH_LOCALES,
		'moment'                => DECM_CDN_MOMENT,
		'daterangepicker_css'   => DECM_CDN_DATERANGEPICKER_CSS,
		'daterangepicker_js'    => DECM_CDN_DATERANGEPICKER_JS,
		'jquery_ui_css'         => DECM_CDN_JQUERY_UI_CSS,
		'jquery_ui_js'          => DECM_CDN_JQUERY_UI_JS,
		'loadfilter_js'         => DECM_CDN_LOADFILTER_JS,
		'responsive_layout_js'  => $root . 'D5/scripts/decm-event-display-responsive-layout.js',
		'loadmore_js'           => DECM_CDN_LOADMORE_JS,
		'font_awesome_css'      => DECM_CDN_FONT_AWESOME_CSS,
		'jquery'                => DECM_CDN_JQUERY,
		'fullcalendar_core'     => DECM_CDN_FULLCALENDAR_CORE,
		'fullcalendar_daygrid'  => DECM_CDN_FULLCALENDAR_DAYGRID,
		'fullcalendar_timegrid' => DECM_CDN_FULLCALENDAR_TIMEGRID,
		'fullcalendar_list'     => DECM_CDN_FULLCALENDAR_LIST,
		'calendar_main_6'       => DECM_CDN_CALENDAR_MAIN_6,
		'calendar_main_7'       => DECM_CDN_CALENDAR_MAIN_7,
		'calendar_locales_all'  => DECM_CDN_CALENDAR_LOCALES_ALL,
		'calendar_show_js'      => DECM_CDN_CALENDAR_SHOW_JS,
		'carousel_owl'          => DECM_CDN_CAROUSEL_OWL,
		'carousel_js'           => DECM_CDN_CAROUSEL_JS,
	);

	$local_urls = array(
		'moment_with_locales'   => $root . 'D4/includes/packages/moment.min.js',
		'moment'                => $root . 'D4/includes/packages/moment.min.js',
		'daterangepicker_css'   => $root . 'D4/includes/packages/daterangepicker.min.css',
		'daterangepicker_js'    => $root . 'D4/includes/packages/daterangepicker.min.js',
		'jquery_ui_css'         => $root . 'D4/includes/packages/jquery-ui.min.css',
		'jquery_ui_js'          => $root . 'D4/includes/packages/jquery-ui.js',
		'loadfilter_js'         => $bundled_loadfilter_js,
		'responsive_layout_js'  => $root . 'D5/scripts/decm-event-display-responsive-layout.js',
		'loadmore_js'           => $bundled_loadmore_js,
		'jquery'                => includes_url( 'js/jquery/jquery.min.js' ),
		'fullcalendar_core'     => $root . 'D4/includes/packages/core/main.min.js',
		'fullcalendar_daygrid'  => $root . 'D4/includes/packages/daygrid/main.min.js',
		'fullcalendar_timegrid' => $root . 'D4/includes/packages/timegrid/main.min.js',
		'fullcalendar_list'     => $root . 'D4/includes/packages/list/main.min.js',
		'calendar_main_6'       => $root . 'D4/includes/packages/main_6.js',
		'calendar_main_7'       => $root . 'D4/includes/packages/main_7.js',
		'calendar_locales_all'  => $root . 'D4/includes/packages/core/locales-all.min.js',
		'calendar_show_js'      => $root . 'D5/packages/calender_show.js',
		'carousel_owl'          => $root . 'D5/assets/js/owl.carousel.js',
		'carousel_js'           => $root . 'D5/packages/EventCarousel.js',
	);

	if ( in_array( $key, decm_always_local_asset_keys(), true ) ) {
		$use_local = true;
	}

	$map = $use_local ? $local_urls : $cdn_urls;

	return $map[ $key ] ?? '';
}

/**
 * Weekday and month names for Moment, in the current site language.
 *
 * Moment is switched to a custom locale that only received month names, so
 * weekday tokens such as PHP "l" stayed in English after a filter.
 *
 * @return array<string, array<int, string>>
 */
function decm_events_feed_moment_locale() {
	$sunday  = strtotime( '2023-01-01 12:00:00 UTC' );
	$labels  = array(
		'weekdays'      => array(),
		'weekdaysShort' => array(),
		'weekdaysMin'   => array(),
		'months'        => array(),
		'monthsShort'   => array(),
	);

	for ( $i = 0; $i < 7; $i++ ) {
		$timestamp = $sunday + ( $i * DAY_IN_SECONDS );
		$full      = wp_date( 'l', $timestamp );
		$short     = wp_date( 'D', $timestamp );
		$labels['weekdays'][]      = is_string( $full ) ? $full : '';
		$labels['weekdaysShort'][] = is_string( $short ) ? $short : '';
		$labels['weekdaysMin'][]   = is_string( $short ) ? $short : '';
	}

	for ( $month = 1; $month <= 12; $month++ ) {
		$timestamp = strtotime( sprintf( '2023-%02d-15 12:00:00 UTC', $month ) );
		$full      = wp_date( 'F', $timestamp );
		$short     = wp_date( 'M', $timestamp );
		$labels['months'][]      = is_string( $full ) ? $full : '';
		$labels['monthsShort'][] = is_string( $short ) ? $short : '';
	}

	return $labels;
}

/**
 * Localized data for the Events Feed filter and load-more scripts.
 *
 * rest_url is the guest-safe endpoint. admin-ajax.php stays as a fallback.
 *
 * @return array<string, mixed>
 */
function decm_events_feed_ajax_object() {
	return array(
		'ajax_url'      => admin_url( 'admin-ajax.php' ),
		'rest_url'      => esc_url_raw( rest_url( 'divi-event-calendar/v1/events-feed' ) ),
		'ajax_nonce'    => wp_create_nonce( 'my_ajax_nonce' ),
		'moment_locale' => decm_events_feed_moment_locale(),
	);
}

/**
 * Enqueue Events Feed responsive layout helper (no filter / CDN libs).
 *
 * @return void
 */
function decm_enqueue_event_display_responsive_layout() {
	static $enqueued = false;

	if ( $enqueued ) {
		return;
	}

	$responsive_layout_path = DIVI_EVENT_CALENDAR_MODULES_PATH . 'scripts/decm-event-display-responsive-layout.js';
	$responsive_layout_ver  = file_exists( $responsive_layout_path ) ? (string) filemtime( $responsive_layout_path ) : '1.0.0';
	wp_enqueue_script(
		'decm-event-display-responsive-layout',
		decm_get_asset_url( 'responsive_layout_js', true ),
		array(),
		$responsive_layout_ver,
		true
	); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

	$enqueued = true;
}

/**
 * Enqueue Events Filter assets (daterangepicker, moment, jQuery UI, loadFilter).
 * Call only from Events Filter Parent — never from Events Feed alone.
 *
 * @param string $show_cdn_link Module show_cdn_link value ('on' = local for optional CDN libs).
 * @return void
 */
function decm_enqueue_filter_feed_assets( $show_cdn_link = 'off' ) {
	static $enqueued = false;

	if ( $enqueued ) {
		return;
	}

	$use_local = decm_uses_local_assets( $show_cdn_link );

	wp_enqueue_style( 'dec-date-picker-style', decm_get_asset_url( 'daterangepicker_css', $use_local ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

	$decm_drp_override_path = DIVI_EVENT_CALENDAR_MODULES_PATH . 'assets/css/decm-event-filter-daterangepicker.css';
	$decm_drp_override_ver  = file_exists( $decm_drp_override_path ) ? (string) filemtime( $decm_drp_override_path ) : '1.0.0';
	wp_enqueue_style(
		'decm-event-filter-daterangepicker',
		decm_get_plugin_root_url() . 'D5/assets/css/decm-event-filter-daterangepicker.css',
		array( 'dec-date-picker-style' ),
		$decm_drp_override_ver
	);

	wp_enqueue_style( 'cost-silder', decm_get_asset_url( 'jquery_ui_css', $use_local ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'date-range-picker-js', decm_get_asset_url( 'moment', $use_local ), array( 'jquery' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'date-range-2-js', decm_get_asset_url( 'daterangepicker_js', $use_local ), array( 'jquery', 'date-range-picker-js' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

	wp_enqueue_script( 'cost-picker-2-js', decm_get_asset_url( 'jquery_ui_js', $use_local ), array( 'jquery' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

	decm_enqueue_event_display_responsive_layout();

	$loadfilter_path = DIVI_EVENT_CALENDAR_MODULES_PATH . 'scripts/loadFilter.js';
	$loadfilter_ver  = file_exists( $loadfilter_path ) ? (string) filemtime( $loadfilter_path ) : '1.0.1';

	wp_enqueue_script(
		'loadfilter-js',
		decm_get_asset_url( 'loadfilter_js', $use_local ),
		array( 'date-range-2-js', 'decm-event-display-responsive-layout' ),
		$loadfilter_ver,
		true
	); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

	wp_localize_script( 'loadfilter-js', 'ajax_object', decm_events_feed_ajax_object() );

	wp_add_inline_script(
		'loadfilter-js',
		"jQuery(function($){function decmTagEventFilterDateRangePicker(){var drp=$('#reportrange').data('daterangepicker');if(drp&&drp.container){drp.container.addClass('decm-event-filter-daterangepicker');}}$(document).on('show.daterangepicker','#reportrange',decmTagEventFilterDateRangePicker);decmTagEventFilterDateRangePicker();});",
		'after'
	);

	$enqueued = true;
}

/**
 * Enqueue Events Feed load-more script (moment + loadmore only — no filter CDN pack).
 *
 * @param string $show_cdn_link       Module show_cdn_link value ('on' = local for optional CDN libs).
 * @param bool   $needs_feed_loadmore Whether pagination / load-more is enabled.
 * @return void
 */
function decm_enqueue_event_feed_loadmore( $show_cdn_link = 'off', $needs_feed_loadmore = true ) {
	$use_local = decm_uses_local_assets( $show_cdn_link );

	// Feed always needs responsive helpers; filter libs stay on Events Filter Parent only.
	decm_enqueue_event_display_responsive_layout();

	if ( ! $needs_feed_loadmore ) {
		return;
	}

	// loadmore.js formats dates with moment — enqueue local moment, not daterangepicker / jQuery UI.
	wp_enqueue_script(
		'date-range-picker-js',
		decm_get_asset_url( 'moment', $use_local ),
		array( 'jquery' ),
		null,
		true
	); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

	$loadmore_path = DIVI_EVENT_CALENDAR_MODULES_PATH . 'scripts/loadmore.js';
	$loadmore_ver  = file_exists( $loadmore_path ) ? (string) filemtime( $loadmore_path ) : '1.0.3';

	wp_enqueue_script(
		'my-ajax-script',
		decm_get_asset_url( 'loadmore_js', $use_local ),
		array( 'jquery', 'wp-i18n', 'decm-event-display-responsive-layout', 'date-range-picker-js' ),
		$loadmore_ver,
		true
	); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

	if ( ! wp_script_is( 'my-ajax-script', 'done' ) ) {
		wp_localize_script( 'my-ajax-script', 'ajax_object', decm_events_feed_ajax_object() );

		wp_set_script_translations(
			'my-ajax-script',
			'decm-divi-event-calendar-module',
			DIVI_EVENT_CALENDAR_MODULES_PATH . 'languages/'
		);
	}
}

/**
 * Keep the shared calendar_show handle on the D5 CDN or local file.
 * D4 render() can re-register the same handle to a D4 URL.
 *
 * @param bool|null $use_local Optional. Persist CDN vs local choice for later print hooks.
 * @return void
 */
function decm_lock_d5_calendar_show_script( $use_local = null ) {
	static $lock_local = false;

	if ( null !== $use_local ) {
		$lock_local = (bool) $use_local;
	}

	if ( ! function_exists( 'wp_scripts' ) ) {
		return;
	}

	$scripts = wp_scripts();
	if ( ! $scripts || empty( $scripts->registered['calendar_show'] ) ) {
		return;
	}

	$scripts->registered['calendar_show']->src = decm_get_asset_url( 'calendar_show_js', $lock_local );
	$path = DIVI_EVENT_CALENDAR_MODULES_PATH . 'packages/calender_show.js';
	$scripts->registered['calendar_show']->ver = $lock_local && file_exists( $path )
		? (string) filemtime( $path )
		: null;
}

/**
 * Enqueue Events Calendar frontend assets.
 *
 * @param string $show_cdn_link Module show_cdn_link value ('on' = local).
 * @return void
 */
function decm_enqueue_event_calendar_assets( $show_cdn_link = 'off' ) {
	static $enqueued = false;

	if ( $enqueued ) {
		return;
	}

	$use_local = decm_uses_local_assets( $show_cdn_link );

	wp_enqueue_script( 'main_1', decm_get_asset_url( 'fullcalendar_core', $use_local ), array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'main_2', decm_get_asset_url( 'fullcalendar_daygrid', $use_local ), array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'main_3', decm_get_asset_url( 'fullcalendar_timegrid', $use_local ), array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'main_4', decm_get_asset_url( 'fullcalendar_list', $use_local ), array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'main_6', decm_get_asset_url( 'calendar_main_6', $use_local ), array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'main_7', decm_get_asset_url( 'calendar_main_7', $use_local ), array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

	$calendar_show_deps = array( 'main_7' );
	if ( get_locale() !== 'en_US' ) {
		wp_enqueue_script( 'main_8', decm_get_asset_url( 'calendar_locales_all', $use_local ), array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		$calendar_show_deps[] = 'main_8';
	}

	$calendar_show_path = DIVI_EVENT_CALENDAR_MODULES_PATH . 'packages/calender_show.js';
	$calendar_show_ver  = $use_local && file_exists( $calendar_show_path )
		? (string) filemtime( $calendar_show_path )
		: null;
	wp_deregister_script( 'calendar_show' );
	wp_enqueue_script( 'calendar_show', decm_get_asset_url( 'calendar_show_js', $use_local ), $calendar_show_deps, $calendar_show_ver, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
	decm_lock_d5_calendar_show_script( $use_local );
	if ( false === has_action( 'wp_print_scripts', 'decm_lock_d5_calendar_show_script' ) ) {
		add_action( 'wp_print_scripts', 'decm_lock_d5_calendar_show_script', 1 );
		add_action( 'wp_print_footer_scripts', 'decm_lock_d5_calendar_show_script', 1 );
	}

	wp_localize_script(
		'calendar_show',
		'decmCalendarShared',
		array(
			'ajaxurl'                 => admin_url( 'admin-ajax.php' ),
			'decm_fetch_events_nonce' => is_user_logged_in() ? wp_create_nonce( 'decm_fetch_events' ) : '',
		)
	);

	wp_localize_script(
		'calendar_show',
		'calendar_show_url',
		array(
			'pluginsUrl'     => plugin_dir_url( __FILE__ ),
			'WpworpdressUrl' => get_home_path() . 'wp-load.php',
		)
	);

	if ( function_exists( 'decm_event_calendar_enqueue_category_color_css' ) ) {
		decm_event_calendar_enqueue_category_color_css();
	}

	$enqueued = true;
}

/**
 * Enqueue Events Carousel scripts.
 *
 * @param string $show_cdn_link Module show_cdn_link value ('on' = local).
 * @return void
 */
function decm_enqueue_event_carousel_assets( $show_cdn_link = 'off' ) {
	$use_local = decm_uses_local_assets( $show_cdn_link );

	if ( ! wp_script_is( 'jquery', 'enqueued' ) ) {
		wp_enqueue_script( 'jquery' );
	}

	wp_enqueue_script( 'owl_show', decm_get_asset_url( 'carousel_owl', $use_local ), array( 'jquery' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'carousel_show', decm_get_asset_url( 'carousel_js', $use_local ), array( 'jquery', 'owl_show' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

	wp_enqueue_style( 'bootstrap_style', decm_get_plugin_root_url() . 'D5/assets/css/bootstrap.min.css' ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
}
