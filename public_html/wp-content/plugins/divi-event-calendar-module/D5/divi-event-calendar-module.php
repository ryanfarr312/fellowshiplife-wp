<?php



if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

define( 'DIVI_EVENT_CALENDAR_MODULES_PATH', plugin_dir_path( __FILE__ ) );
define( 'DIVI_EVENT_CALENDAR_MODULES_JSON_PATH', DIVI_EVENT_CALENDAR_MODULES_PATH . 'modules-json/' );

if (!defined('PAC_DEC_PLUGIN_VERSION')) {
    define('PAC_DEC_PLUGIN_VERSION', "3.1.9");
}
if (!defined('PAC_DEC_PLUGIN_PATH')) {
    define('PAC_DEC_PLUGIN_PATH', trailingslashit(plugin_dir_path(__FILE__)));
}
if (!defined('PAC_DEC_PLUGIN_URL')) {
    define('PAC_DEC_PLUGIN_URL', trailingslashit(plugin_dir_url(__FILE__)));
}
if (!defined('PAC_DEC_PLUGIN_TEXT_DOMAIN')) {
    // Must match plugin header Text Domain so license/admin strings load from .mo files.
    define('PAC_DEC_PLUGIN_TEXT_DOMAIN', 'decm-divi-event-calendar-module');
}
if (!defined('PAC_DEC_PLUGIN_BASENAME')) {
    define('PAC_DEC_PLUGIN_BASENAME', plugin_basename(__FILE__));
}
if (!defined('PAC_DEC_PLUGIN_FILE')) {
    define('PAC_DEC_PLUGIN_FILE', __FILE__);
}
if (!defined('PAC_DEC_NETWORK_SITE_URL')):
    define('PAC_DEC_NETWORK_SITE_URL', str_replace(array ("https://" , "http://"), "", network_site_url()));
endif;
if (!defined('PAC_DEC_PRODUCT_URL')):
    define('PAC_DEC_PRODUCT_URL', 'https://www.peeayecreative.com/product/divi-events-calendar/');
endif;
if (!defined('PAC_DEC_PRODUCT_BASENAME')):
    define('PAC_DEC_PRODUCT_BASENAME', basename(__FILE__));
endif;
if (!defined('PAC_DEC_PRODUCT_SLUG')):
    define('PAC_DEC_PRODUCT_SLUG', 'divi-events-calendar');
endif;




require_once PAC_DEC_PLUGIN_PATH . 'dashboard/bootstrap.php';
// Shared Pee-Aye Creative AI Library window for the Divi 5 builder. Every PAC plugin bundles it; the newest copy runs.
require_once PAC_DEC_PLUGIN_PATH . 'pac-ai-library/pac-ai-library.php';
pac_ai_library_register_plugin(PAC_DEC_PRODUCT_SLUG, 'Divi Events Calendar');
// Shared Pee-Aye Creative Global Settings page (menu name, menu icon, AI Agent Resources roles). The newest copy runs.
require_once PAC_DEC_PLUGIN_PATH . 'pac-global-settings/pac-global-settings.php';
// Listed in the Global Settings Export / Import as having nothing to export: its settings live in the modules and Divi presets.
add_filter('pac_global_settings_transfer_parts', function ($parts) {
    $parts['divi-event-calendar-module'] = [
        'label' => 'Divi Events Calendar',
        'version' => PAC_DEC_PLUGIN_VERSION,
        'has_settings' => false,
    ];

    return $parts;
});

// This file is loaded late (plugins_loaded 99 / after_setup_theme), after the shared folders normally boot
// (plugins_loaded 5). When Divi Events Calendar is the only Pee-Aye Creative plugin, boot them now.
// Both boot functions do nothing if another plugin's copy already booted.
if (did_action('plugins_loaded')) {
    if (function_exists('pac_ai_library_boot')) {
        pac_ai_library_boot();
    }
    if (function_exists('pac_global_settings_boot')) {
        pac_global_settings_boot();
    }
}

// Add Documentation & Support Header
function pac_d5_plugin_extra_headers_divi_events_calendar($headers){
	
	if (!in_array('DocumentationURI', $headers)) {
		$headers[] = 'DocumentationURI';
	}
	return $headers;
}
function pac_d5_plugin_meta_links_divi_events_calendar( $links, $file ) {
    if ( ! in_array( $file, array( 'divi-event-calendar-module/divi-event-calendar-module.php', PAC_DEC_PLUGIN_BASENAME ), true ) ) {
        return $links;
    }

    // WordPress adds its own "View details" link once our update check reports this plugin,
    // but its details window can't load our plugin, so keep only our own link below.
    $links = array_values( array_filter( $links, static function ( $link ) {
        return false === strpos( (string) $link, 'open-plugin-details-modal' );
    } ) );


    $links[] = sprintf(
        '<a href="#" class="pac-dec-view-details" aria-label="%s">%s</a>',
        esc_attr( sprintf( __( 'More information about Divi Events Calendar %s' ), PAC_DEC_PLUGIN_VERSION ) ),
        esc_html__( 'View details' )
    );

    // The Divi 4 code adds its own "View Documentation" link when it is loaded.
    if ( ! function_exists( 'divi_event_calendar_view_documentation_links' ) ) {
    $links[] = sprintf(
        '<a href="%s" target="_blank">%s</a>',
        esc_url( 'https://www.peeayecreative.com/docs/divi-events-calendar/' ),
        esc_html__( 'Documentation & Support', PAC_DEC_PLUGIN_TEXT_DOMAIN ) // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
    );
    }

    return $links;
}
add_filter( 'extra_plugin_headers', 'pac_d5_plugin_extra_headers_divi_events_calendar' );
add_filter( 'plugin_row_meta', 'pac_d5_plugin_meta_links_divi_events_calendar', 10, 2 );

// ── Fetch & cache plugin info JSON (2-day transient) ──────────────────────
function pac_dec_get_plugin_info_data() {
    $data = get_transient( 'pac_dec_plugin_api_info' );

    if ( false === $data ) {
        $response = wp_remote_get(
            'https://www.peeayecreative.com/wp-content/uploads/pac-api/releases/divi-events-calendar.json?v=' . wp_rand( 1, 99999 ),
            [ 'timeout' => 10 ]
        );

        $data = [];

        if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( is_array( $body ) ) {
                $data = $body;
            }
        }

        set_transient( 'pac_dec_plugin_api_info', $data, 2 * DAY_IN_SECONDS );
    }

    return $data;
}

// ── Enqueue modal assets on plugins.php only ──────────────────────────────
add_action( 'admin_enqueue_scripts', 'pac_dec_enqueue_plugin_details_modal' );
function pac_dec_enqueue_plugin_details_modal( $hook ) {
    if ( 'plugins.php' !== $hook ) {
        return;
    }

    $data = pac_dec_get_plugin_info_data();

    $banners = $data['banners'] ?? [
        'low'  => 'https://www.peeayecreative.com/wp-content/uploads/2025/10/Divi-Events-Calendar-Banner-772x250-1.png',
        'high' => 'https://www.peeayecreative.com/wp-content/uploads/2025/10/Divi-Events-Calendar-Banner-1544x500-1.png',
    ];

    wp_register_script(
        'pac-dec-plugin-details-modal',
        PAC_DEC_PLUGIN_URL . 'dashboard/include/js/plugin-details-modal.min.js',
        [ 'jquery' ],
        PAC_DEC_PLUGIN_VERSION,
        true
    );

    wp_localize_script( 'pac-dec-plugin-details-modal', 'pacDecPluginInfo', [
        'name'        => 'Divi Events Calendar',
        'version'     => $data['version']      ?? PAC_DEC_PLUGIN_VERSION,
        'requires'    => $data['requires']     ?? '6.0',
        'tested'      => $data['tested']       ?? '',
        'requiresPhp' => $data['requires_php'] ?? '7.4',
        'lastUpdated' => $data['last_updated'] ?? '',
        'author'      => 'Pee-Aye Creative',
        'authorUrl'   => 'https://www.peeayecreative.com',
        'homepage'    => 'https://www.peeayecreative.com/product/divi-events-calendar/',
        'docsUrl'     => 'https://www.peeayecreative.com/docs/divi-events-calendar/',
        'bannerLow'   => esc_url( $banners['low'] ),
        'bannerHigh'  => esc_url( $banners['high'] ),
        'description' => $data['sections']['description'] ?? 'Design and display events from The Events Calendar anywhere in Divi.',
        'changelog'   => $data['sections']['changelog']   ?? '<p>Visit <a href="https://www.peeayecreative.com/product/divi-events-calendar/" target="_blank">peeayecreative.com</a> for the full changelog.</p>',
    ] );

    wp_enqueue_script( 'pac-dec-plugin-details-modal' );

    wp_register_style(
        'pac-dec-plugin-details-modal',
        PAC_DEC_PLUGIN_URL . 'dashboard/include/css/plugin-details-modal.min.css',
        [],
        PAC_DEC_PLUGIN_VERSION
    );
    wp_enqueue_style( 'pac-dec-plugin-details-modal' );
}


// ── Admin notice (plugins.php & update-core.php only) ──────────────────────

/**
 * Show a dismissable admin notice on plugins.php and update-core.php.
 * The notice is driven by pac_dec_et_license_alert_payload().
 * After dismissal it re-appears after 30 days.
 */
function pac_dec_admin_notice(): void {
    global $pagenow;

    // Limit to the two target pages.
    if ( ! in_array( $pagenow, [ 'plugins.php', 'update-core.php' ], true ) ) {
        return;
    }

    // Only show to users who can manage plugins.
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }

    // Check dismissal timestamp (stored per-user).
    $user_id      = get_current_user_id();
    $dismissed_at = get_user_meta( $user_id, 'pac_dec_notice_dismissed_at', true );

    if ( $dismissed_at ) {
        $thirty_days_ago = strtotime( '-30 days' );
        if ( (int) $dismissed_at > $thirty_days_ago ) {
            return; // Still within the 30-day cooldown.
        }
    }

    // Ask the license helper whether a notice should be shown.
    if ( ! function_exists( 'pac_dec_et_license_alert_payload' ) ) {
        return;
    }

    $payload = pac_dec_et_license_alert_payload(
        'divi-event-calendar-module/divi-event-calendar-module.php',
        'Divi Events Calendar'
    );

    if ( empty( $payload['show_alert'] ) ) {
        return;
    }

    $title       = esc_html( $payload['alert_title'] ?? '' );
    $description = esc_html( $payload['alert_description'] ?? '' );
    $nonce       = wp_create_nonce( 'pac_dec_dismiss_notice' );

    ?>
    <div class="notice notice-warning pac-dec-admin-notice" style="padding-right:38px;position:relative;">
        <?php if ( $title ) : ?>
            <h3 style="margin-top: 5px;margin-bottom: 10px;"><strong><?php echo esc_html( 'Divi Events Calendar' ); ?></strong></h3>
            <p><strong><?php echo esc_html( $title ); ?></strong></p>
        <?php endif; ?>
        <?php if ( $description ) : ?>
            <p><?php echo wp_kses_post( $description ); ?></p>
        <?php endif; ?>
        <button type="button"
                class="notice-dismiss pac-dec-notice-dismiss"
                data-nonce="<?php echo esc_attr( $nonce ); ?>"
                aria-label="<?php esc_attr_e( 'Dismiss this notice', 'decm-divi-event-calendar-module' ); ?>">
            <span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice.', 'decm-divi-event-calendar-module' ); ?></span>
        </button>
    </div>
    <script>
    (function(){
        var btn = document.querySelector('.pac-dec-notice-dismiss');
        if ( ! btn ) return;
        btn.addEventListener('click', function(){
            var notice = btn.closest('.pac-dec-admin-notice');
            if ( notice ) notice.style.display = 'none';
            var xhr = new XMLHttpRequest();
            xhr.open('POST', <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.send(
                'action=pac_dec_dismiss_notice&nonce=' +
                encodeURIComponent(btn.getAttribute('data-nonce'))
            );
        });
    })();
    </script>
    <?php
}
add_action( 'admin_notices', 'pac_dec_admin_notice' );

/**
 * AJAX handler — stores dismissal timestamp in user meta.
 */
function pac_dec_dismiss_notice_handler(): void {
    check_ajax_referer( 'pac_dec_dismiss_notice', 'nonce' );

    if ( ! current_user_can( 'activate_plugins' ) ) {
        wp_die( '', '', [ 'response' => 403 ] );
    }

    update_user_meta( get_current_user_id(), 'pac_dec_notice_dismissed_at', time() );
    wp_die(); // Required to terminate AJAX request.
}
add_action( 'wp_ajax_pac_dec_dismiss_notice', 'pac_dec_dismiss_notice_handler' );

// ── End admin notice ────────────────────────────────────────────────────────


/**
 * PSR-4 autoloader for MEE\Modules\ (does not load Composer vendor/autoload.php).
 * Other Divi 5 plugins share Composer's generated class name and would fatal.
 */
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/autoload.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/rest-api-permissions.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/input-sanitization.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/event-display-grid-typography.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/event-display-helpers.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/preset-style-fallbacks.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/event-page-helpers.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/event-calendar-frontend-config.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/event-calendar-style-selectors.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'includes/cdn-asset-urls.php';
require DIVI_EVENT_CALENDAR_MODULES_PATH . 'modules/Modules.php';
require DIVI_EVENT_CALENDAR_MODULES_PATH . 'modules/EventDisplay/EventController.php';
require DIVI_EVENT_CALENDAR_MODULES_PATH . 'modules/EventFilterChild/EventChildController.php';
require DIVI_EVENT_CALENDAR_MODULES_PATH . 'modules/EventCarousel/EventCarouselController.php';
require DIVI_EVENT_CALENDAR_MODULES_PATH . 'modules/EventPage/EventPageController.php';
require_once DIVI_EVENT_CALENDAR_MODULES_PATH . 'modules/EventTicket/EventTicketController.php';

/**
 * BBQ (Block Bad Queries) whitelist.
 * Prevents BBQ from blocking Events Feed REST/AJAX requests.
 *
 * @since 3.0.0
 */
add_filter( 'bbq_whitelist_request_uri_items', function ( $patterns ) {
	$patterns   = is_array( $patterns ) ? $patterns : [];
	$patterns[] = 'wp-json/custom/v1/events';
	$patterns[] = 'rest_route=/custom/v1/events';
	$patterns[] = 'custom/v1/events';
	$patterns[] = 'admin-ajax.php';
	$patterns[] = 'decm_get_events_action';
	return $patterns;
} );


/**
 * Resolve locale data from the D5/languages/ JSON files for the current site locale.
 *
 * Returns the JED locale_data array (keyed by original string) or null when no
 * translation file is found. Results are cached per-request (static) and via
 * object cache / transient so VB loads avoid repeated glob + file_get_contents.
 *
 * @since ??
 * @return array<string,mixed>|null
 */
function decm_resolve_vb_locale_data() {
	static $memo = array();

	$domain = 'decm-divi-event-calendar-module';
	$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	$memo_key = (string) $locale;

	if ( array_key_exists( $memo_key, $memo ) ) {
		return $memo[ $memo_key ];
	}

	$cache_key = 'decm_vb_i18n_' . md5( $memo_key );
	$cached    = wp_cache_get( $cache_key, 'decm' );
	if ( false === $cached ) {
		$cached = get_transient( $cache_key );
		if ( false !== $cached ) {
			wp_cache_set( $cache_key, $cached, 'decm', HOUR_IN_SECONDS );
		}
	}

	if ( false !== $cached ) {
		// Empty string sentinel = no locale file for this locale.
		$memo[ $memo_key ] = ( is_array( $cached ) && ! empty( $cached ) ) ? $cached : null;
		return $memo[ $memo_key ];
	}

	$lang_dir   = plugin_dir_path( __FILE__ ) . 'languages/';
	$candidates = array_values(
		array_unique(
			array_filter(
				[
					$locale,
					get_locale(),
					strtok( (string) $locale, '_-' ),
				]
			)
		)
	);

	$locale_data = null;
	foreach ( $candidates as $candidate ) {
		$files = glob( $lang_dir . $domain . '-' . $candidate . '-*.json' );
		if ( empty( $files ) ) {
			continue;
		}
		$raw     = file_get_contents( $files[0] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$decoded = json_decode( $raw, true );
		if ( empty( $decoded['locale_data'] ) ) {
			continue;
		}

		$found = isset( $decoded['locale_data'][ $domain ] )
			? $decoded['locale_data'][ $domain ]
			: ( isset( $decoded['locale_data']['messages'] ) ? $decoded['locale_data']['messages'] : null );

		if ( $found ) {
			$found['']['domain'] = $domain;
			$locale_data         = $found;
			break;
		}
	}

	$store = is_array( $locale_data ) ? $locale_data : '';
	wp_cache_set( $cache_key, $store, 'decm', HOUR_IN_SECONDS );
	set_transient( $cache_key, $store, HOUR_IN_SECONDS );

	$memo[ $memo_key ] = $locale_data;
	return $locale_data;
}

/**
 * Output window.__decmI18n in <head> for the Divi 5 Visual Builder only.
 *
 * PackageBuildManager loads VB scripts into an iframe via Divi's own script system,
 * bypassing WordPress's $wp_scripts queue. This means wp_add_inline_script() and
 * wp_set_script_translations() have no effect on those handles. The inline script
 * calls setLocaleData() for the plugin domain and the older builder domains as
 * soon as vendor.wp.i18n is available. The bundle also applies the same payload
 * before its modules call __().
 *
 * Frontend visitors do not need this payload — the React bundle only runs in VB.
 * Gate to visual-builder / app-window requests so public pages skip glob, disk I/O,
 * and ~2KB of inline JSON on every request.
 *
 * @since ??
 */
function decm_output_vb_i18n_head() {
	if ( ! decm_is_visual_builder_request() ) {
		return;
	}

	$locale_data = decm_resolve_vb_locale_data();
	if ( ! $locale_data ) {
		return;
	}

	$json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS;
	$payload = wp_json_encode(
		array(
			'domain'     => 'decm-divi-event-calendar-module',
			'localeData' => $locale_data,
		),
		$json_flags
	);
	$legacy_domains = wp_json_encode(
		array(
			'event-calendar-modules',
			'divi-event-calendar-modules',
		),
		$json_flags
	);

	// The builder bundle is loaded by PackageBuildManager after this head
	// script, outside $wp_scripts. Apply the catalog to every domain the
	// bundle has shipped with, and retry until vendor.wp.i18n exists.
	echo "<script>window.__decmI18n={$payload};(function(){var legacy={$legacy_domains};function apply(){var i18n=(window.vendor&&window.vendor.wp&&window.vendor.wp.i18n)||(window.wp&&window.wp.i18n);var payload=window.__decmI18n;if(!i18n||typeof i18n.setLocaleData!==\"function\"||!payload||!payload.localeData){return false;}i18n.setLocaleData(payload.localeData,payload.domain);legacy.forEach(function(domain){if(domain!==payload.domain){i18n.setLocaleData(payload.localeData,domain);}});return true;}if(!apply()){var tries=0;var timer=setInterval(function(){if(apply()||++tries>240){clearInterval(timer);}},25);}})();</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'decm_output_vb_i18n_head', 0 );
add_action( 'admin_head', 'decm_output_vb_i18n_head', 0 );

/**
 * @deprecated Kept only to avoid fatal errors if called from a cached page.
 *             wp_add_inline_script() has no effect for PackageBuildManager handles
 *             because those scripts are loaded in the VB iframe, outside $wp_scripts.
 */
function decm_inject_vb_bundle_locale_data() {
	// no-op: replaced by decm_output_vb_i18n_head().
}

/**
 * Enqueue style and scripts of Divi Event Calender Module for Visual Builder.
 *
 * @since ??
 */
function divi_event_calendar_modules_enqueue_vb_scripts() {
	// et_core_is_fb_enabled() stays false on the events archive app window because Divi
	// caches that decision before the calendar query exists. The conditions filter is
	// already true there, and that is what actually loads this module into the builder.
	$vb_enabled = function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled();
	if ( ! $vb_enabled && class_exists( '\ET\Builder\Framework\Utility\Conditions' ) ) {
		$vb_enabled = \ET\Builder\Framework\Utility\Conditions::is_vb_enabled();
	}
	if ( function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled() && $vb_enabled ) {
		$plugin_dir_url = plugin_dir_url( __FILE__ );
		$bundle_path    = plugin_dir_path( __FILE__ ) . 'scripts/bundle.js';
		$bundle_version = file_exists( $bundle_path ) ? (string) filemtime( $bundle_path ) : '1.0.0';
		$bundle_src     = add_query_arg( 'ver', $bundle_version, "{$plugin_dir_url}scripts/bundle.js" );

		\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
			[
				'name'    => 'divi-event-calendar-modules-builder-bundle-script',
				'version' => $bundle_version,
				'script'  => [
					'src'                => $bundle_src,
					'deps'               => [
						'divi-module-library',
						'divi-vendor-wp-hooks',
					],
					'enqueue_top_window' => false,
					'enqueue_app_window' => true,
				],
			]
		);

		// Register standard WP script translations for this handle (seeds window.wp.i18n).
		wp_set_script_translations(
			'divi-event-calendar-modules-builder-bundle-script',
			'decm-divi-event-calendar-module',
			plugin_dir_path( __FILE__ ) . 'languages/'
		);

		// Also inject locale data into vendor.wp.i18n used by the Divi 5 VB React bundle.
		decm_inject_vb_bundle_locale_data();

		if ( defined( 'DECM_CDN_FONT_AWESOME_CSS' ) ) {
			wp_register_style( 'font-awesome', DECM_CDN_FONT_AWESOME_CSS, array(), '4.7.0' );
			wp_enqueue_style( 'font-awesome' );
			decm_enqueue_divi_fontawesome( 'font-awesome' );
		}

		$bundle_css_path      = plugin_dir_path( __FILE__ ) . 'styles/bundle.css';
		$vb_bundle_css_path   = plugin_dir_path( __FILE__ ) . 'styles/vb-bundle.css';
		$bundle_css_version   = file_exists( $bundle_css_path ) ? (string) filemtime( $bundle_css_path ) : '1.0.4';
		$vb_bundle_css_version = file_exists( $vb_bundle_css_path ) ? (string) filemtime( $vb_bundle_css_path ) : '1.0.4';

		\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
			[
				'name'    => 'divi-event-calendar-modules-builder-frontend-bundle-style',
				'version' => $bundle_css_version,
				'style'   => [
					'src'                 => "{$plugin_dir_url}styles/bundle.css",
					'deps'                => defined( 'DECM_CDN_FONT_AWESOME_CSS' ) ? array( 'font-awesome' ) : array(),
					'enqueue_top_window'  => false,
					'enqueue_app_window'  => true,
				],
			]
		);

		\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
			[
				'name'   => 'divi-event-calendar-modules-builder-vb-bundle-style',
				'version' => $vb_bundle_css_version,
				'style' => [
					'src' => "{$plugin_dir_url}styles/vb-bundle.css",
					'deps'               => [ 'divi-event-calendar-modules-builder-frontend-bundle-style' ],
					'enqueue_top_window' => false,
					'enqueue_app_window' => true,
				],
			]
		);

	\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
    [
      'name'    => 'add-folder-to-module-script',
      'version' => '1.0.0',
      'script'  => [
        'src'                => "{$plugin_dir_url}scripts/add-events-modules-script.js",
        'deps'               => [
          'divi-module-library',
        ],
        'enqueue_top_window' => false,
        'enqueue_app_window' => true,
        'args'               => [
          'in_footer' => true,
        ],
      ],
    ]
  );

  \ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
    [
      'name'    => 'assign-folder-to-module-script',
      'version' => '1.0.0',
      'script'  => [
        'src'                => "{$plugin_dir_url}scripts/assign-events-to-module.js",
        'deps'               => [
          'lodash',
          'divi-vendor-wp-hooks',
        ],
        'enqueue_top_window' => false,
        'enqueue_app_window' => true,
        'args'               => [
          'in_footer' => false,
        ],
      ],
    ]
  );
	}
}
add_action( 'divi_visual_builder_assets_before_enqueue_scripts', 'divi_event_calendar_modules_enqueue_vb_scripts' );

/**
 * Load ETmodules font for icons.
 *
 * @since ??
 */
function decm_load_etmodules_font() {
	// Check if Divi theme is active
	if ( 'Divi' !== get_template() ) {
		return;
	}
	
	// Get Divi theme directory URL
	$divi_theme_url = get_template_directory_uri();
	
	// Add inline CSS for ETmodules font
	$etmodules_css = "
	@font-face {
		font-family: 'ETmodules';
		src: url('{$divi_theme_url}/core/admin/fonts/modules/all/modules.eot');
		src: url('{$divi_theme_url}/core/admin/fonts/modules/all/modules.eot?#iefix') format('embedded-opentype'),
			 url('{$divi_theme_url}/core/admin/fonts/modules/all/modules.woff') format('woff'),
			 url('{$divi_theme_url}/core/admin/fonts/modules/all/modules.ttf') format('truetype'),
			 url('{$divi_theme_url}/core/admin/fonts/modules/all/modules.svg#ETmodules') format('svg');
		font-weight: normal;
		font-style: normal;
		font-display: swap;
	}
	";
	
	wp_add_inline_style( 'divi-event-calendar-modules-builder-bundle-style', $etmodules_css );
}

/**
 * Load Divi's Font Awesome faces (solid 900, regular 400, brands 400).
 *
 * CDN Font Awesome 4.7 only ships one weight-400 face. Overlaying Divi's FA5
 * faces is required for additional-field icons selected from Divi's FA picker.
 *
 * @param string $handle Stylesheet handle to attach the @font-face CSS to.
 * @return void
 */
function decm_enqueue_divi_fontawesome( $handle = 'divi-event-calendar-modules-builder-bundle-style' ) {
	static $enqueued_handles = array();

	if ( isset( $enqueued_handles[ $handle ] ) ) {
		return;
	}

	if ( 'Divi' !== get_template() ) {
		return;
	}

	$fa_css_file = get_template_directory() . '/includes/builder/feature/dynamic-assets/assets/css/icons_fa_all.css';
	if ( ! file_exists( $fa_css_file ) ) {
		return;
	}

	$css_content = file_get_contents( $fa_css_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_string( $css_content ) || '' === $css_content ) {
		return;
	}

	$product_dir   = get_template_directory_uri();
	$processed_css = preg_replace( '/#dynamic-product-dir/i', $product_dir, $css_content );
	if ( ! is_string( $processed_css ) || '' === $processed_css ) {
		return;
	}

	if ( ! wp_style_is( $handle, 'registered' ) && ! wp_style_is( $handle, 'enqueued' ) ) {
		wp_register_style( $handle, false, array(), PAC_DEC_PLUGIN_VERSION );
	}

	wp_enqueue_style( $handle );
	wp_add_inline_style( $handle, $processed_css );
	$enqueued_handles[ $handle ] = true;
}

/**
 * D5 module block names used for conditional asset loading.
 *
 * @return string[]
 */
function decm_d5_module_block_names() {
	return array(
		'decm/event-display',
		'decm/event-calendar',
		'decm/event-carousel',
		'decm/event-filter-parent',
		'decm/child-module',
		'decm/event-page',
		'decm/event-ticket',
		'decm/event-subscriber',
	);
}

/**
 * Whether the current request is the Divi Visual Builder (or TB preview).
 *
 * @return bool
 */
function decm_is_visual_builder_request() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- URL shape only.
	if ( ! empty( $_GET['et_fb'] ) || ! empty( $_GET['app_window'] ) || ! empty( $_GET['et_tb'] ) ) {
		return true;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) {
		return true;
	}

	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	return is_string( $request_uri ) && false !== strpos( $request_uri, 'et_body_layout' );
}

/**
 * Map content markers → frontend CSS chunk slugs.
 *
 * @return array<string, string> needle => fe-* slug (without fe- prefix in value for module key).
 */
function decm_d5_module_css_marker_map() {
	return array(
		'decm/event-display'       => 'event-display',
		'decm_event_display'       => 'event-display',
		'decm/event-calendar'      => 'event-calendar',
		'decm_divi_event_calendar' => 'event-calendar',
		'decm/event-carousel'      => 'event-carousel',
		'decm_event_carousel'      => 'event-carousel',
		'decm/event-filter-parent' => 'event-filter',
		'decm/child-module'        => 'event-filter',
		'decm_event_filter'        => 'event-filter',
		'decm/event-page'          => 'event-page',
		'decm_event_page'          => 'event-page',
		'decm/event-ticket'        => 'event-ticket',
		'decm_event_ticket'        => 'event-ticket',
		'decm/event-subscriber'    => 'event-subscriber',
		'decm_event_subscriber'    => 'event-subscriber',
	);
}

/**
 * Detect which DECM frontend CSS chunks a content string needs.
 *
 * @param string $content Post or layout content.
 * @return string[] Unique slugs: event-display, event-calendar, …
 */
function decm_get_d5_modules_in_content( $content ) {
	$found = array();
	if ( ! is_string( $content ) || '' === $content ) {
		return $found;
	}

	foreach ( decm_d5_module_css_marker_map() as $needle => $slug ) {
		if ( false !== strpos( $content, $needle ) ) {
			$found[ $slug ] = true;
		}
	}

	return array_keys( $found );
}

/**
 * Collect DECM modules present on the current frontend request (post + TB layouts).
 *
 * @return string[]
 */
function decm_collect_page_d5_modules() {
	static $cached = array();

	$found = array();
	foreach ( $cached as $slug ) {
		$found[ $slug ] = true;
	}

	global $post;
	if ( $post instanceof WP_Post ) {
		foreach ( decm_get_d5_modules_in_content( $post->post_content ) as $slug ) {
			$found[ $slug ] = true;
		}
	}

	if ( function_exists( 'et_theme_builder_get_template_layouts' ) ) {
		$layouts = et_theme_builder_get_template_layouts();
		if ( is_array( $layouts ) ) {
			foreach ( $layouts as $layout ) {
				$layout_id = 0;
				if ( is_array( $layout ) && ! empty( $layout['id'] ) ) {
					$layout_id = absint( $layout['id'] );
				} elseif ( is_numeric( $layout ) ) {
					$layout_id = absint( $layout );
				}
				if ( $layout_id <= 0 ) {
					continue;
				}
				$layout_post = get_post( $layout_id );
				if ( $layout_post instanceof WP_Post ) {
					foreach ( decm_get_d5_modules_in_content( $layout_post->post_content ) as $slug ) {
						$found[ $slug ] = true;
					}
				}
			}
		}
	}

	if ( isset( $GLOBALS['decm_extra_d5_modules'] ) && is_array( $GLOBALS['decm_extra_d5_modules'] ) ) {
		foreach ( array_keys( $GLOBALS['decm_extra_d5_modules'] ) as $slug ) {
			$found[ sanitize_key( (string) $slug ) ] = true;
		}
	}

	$cached = array_keys( $found );
	return $cached;
}

/**
 * Register a module CSS slug discovered at render time (Theme Builder safety net).
 *
 * @param string $slug Module CSS slug (e.g. event-display).
 * @return void
 */
function decm_register_page_d5_module( $slug ) {
	$slug = sanitize_key( (string) $slug );
	if ( '' === $slug ) {
		return;
	}
	$GLOBALS['decm_extra_d5_modules'] = isset( $GLOBALS['decm_extra_d5_modules'] ) && is_array( $GLOBALS['decm_extra_d5_modules'] )
		? $GLOBALS['decm_extra_d5_modules']
		: array();
	$GLOBALS['decm_extra_d5_modules'][ $slug ] = true;
}

/**
 * Detect DECM module markers in serialized post/layout content.
 *
 * @param string $content Post or layout content.
 * @return bool
 */
function decm_content_contains_d5_modules( $content ) {
	return ! empty( decm_get_d5_modules_in_content( $content ) );
}

/**
 * Whether Font Awesome CDN is needed for this page’s DECM modules.
 *
 * Filter reset uses `fa fa-undo`; tickets/additional icons often use FA.
 *
 * @param string[] $modules Module CSS slugs from decm_collect_page_d5_modules().
 * @return bool
 */
function decm_page_needs_font_awesome( $modules = null ) {
	if ( null === $modules ) {
		$modules = decm_collect_page_d5_modules();
	}
	$modules = (array) $modules;

	foreach ( array( 'event-filter', 'event-ticket', 'event-subscriber', 'event-page' ) as $slug ) {
		if ( in_array( $slug, $modules, true ) ) {
			return true;
		}
	}

	global $post;
	if ( $post instanceof WP_Post && is_string( $post->post_content ) ) {
		if ( false !== strpos( $post->post_content, 'fa fa-' ) || false !== strpos( $post->post_content, 'class="fa ' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Whether frontend base CSS/fonts should load early (wp_enqueue_scripts).
 *
 * @return bool
 */
function decm_should_enqueue_frontend_base_assets_early() {
	if ( decm_is_visual_builder_request() ) {
		return true;
	}

	global $post;
	if ( $post instanceof WP_Post && decm_content_contains_d5_modules( $post->post_content ) ) {
		return true;
	}

	// Best-effort Theme Builder layout scan (avoids missing TB-only modules).
	if ( function_exists( 'et_theme_builder_get_template_layouts' ) ) {
		$layouts = et_theme_builder_get_template_layouts();
		if ( is_array( $layouts ) ) {
			foreach ( $layouts as $layout ) {
				$layout_id = 0;
				if ( is_array( $layout ) && ! empty( $layout['id'] ) ) {
					$layout_id = absint( $layout['id'] );
				} elseif ( is_numeric( $layout ) ) {
					$layout_id = absint( $layout );
				}
				if ( $layout_id <= 0 ) {
					continue;
				}
				$layout_post = get_post( $layout_id );
				if ( $layout_post instanceof WP_Post && decm_content_contains_d5_modules( $layout_post->post_content ) ) {
					return true;
				}
			}
		}
	}

	return false;
}

/**
 * Primary stylesheet handle used for shared inline CSS (loaders, pagination, FC popover).
 *
 * @return string
 */
function decm_frontend_style_handle() {
	return 'divi-event-calendar-modules-builder-bundle-style';
}

/**
 * Whether per-module frontend CSS chunks are built and usable.
 *
 * @return bool
 */
function decm_frontend_css_split_available() {
	$path = plugin_dir_path( __FILE__ ) . 'styles/fe-shared.css';
	return file_exists( $path );
}

/**
 * Enqueue per-module frontend CSS chunks for the current page.
 *
 * Falls back to monolithic bundle.css when chunks are missing or in VB.
 *
 * @param string[] $modules Module slugs.
 * @return string Style handle used for inline CSS.
 */
function decm_enqueue_frontend_module_styles( $modules ) {
	static $mode          = null; // 'split' | 'bundle'
	static $chunked_slugs = array();

	$plugin_dir_url = plugin_dir_url( __FILE__ );
	$styles_dir     = plugin_dir_path( __FILE__ ) . 'styles/';
	$handle         = decm_frontend_style_handle();

	$want_split = decm_frontend_css_split_available() && ! decm_is_visual_builder_request();

	if ( null === $mode ) {
		if ( ! $want_split ) {
			$mode               = 'bundle';
			$bundle_css_path    = $styles_dir . 'bundle.css';
			$bundle_css_version = file_exists( $bundle_css_path ) ? (string) filemtime( $bundle_css_path ) : '1.0.7';
			wp_enqueue_style( $handle, "{$plugin_dir_url}styles/bundle.css", array(), $bundle_css_version );
			return $handle;
		}

		$mode        = 'split';
		$shared_path = $styles_dir . 'fe-shared.css';
		wp_enqueue_style( $handle, "{$plugin_dir_url}styles/fe-shared.css", array(), (string) filemtime( $shared_path ) );
	}

	if ( 'bundle' === $mode ) {
		return $handle;
	}

	foreach ( (array) $modules as $slug ) {
		$slug = sanitize_key( (string) $slug );
		if ( '' === $slug || isset( $chunked_slugs[ $slug ] ) ) {
			continue;
		}
		$file = 'fe-' . $slug . '.css';
		$path = $styles_dir . $file;
		if ( ! file_exists( $path ) ) {
			continue;
		}
		wp_enqueue_style(
			'decm-fe-' . $slug,
			"{$plugin_dir_url}styles/{$file}",
			array( $handle ),
			(string) filemtime( $path )
		);
		$chunked_slugs[ $slug ] = true;
	}

	return $handle;
}

/**
 * Enqueue shared frontend CSS (bundle or split chunks, Font Awesome, ETmodules).
 *
 * Called early when modules are detected on the page, and again from module
 * render callbacks as a safety net for Theme Builder / dynamic placements.
 *
 * @since ??
 * @return void
 */
function decm_enqueue_frontend_base_assets() {
	static $base_inlines_done = false;
	static $fa_done           = false;

	$modules      = decm_collect_page_d5_modules();
	$style_handle = decm_enqueue_frontend_module_styles( $modules );

	if ( $base_inlines_done ) {
		if ( ! $fa_done && ( decm_is_visual_builder_request() || decm_page_needs_font_awesome( $modules ) ) ) {
			wp_enqueue_style( 'font-awesome', DECM_CDN_FONT_AWESOME_CSS, array(), '4.7.0' );
			decm_enqueue_divi_fontawesome( 'font-awesome' );
			$fa_done = true;
		}
		return;
	}
	$base_inlines_done = true;

	wp_add_inline_style(
		$style_handle,
		'@keyframes decm-et-loader{0%{background-size:0 4px,4px 0,0 4px,4px 0}12.5%{background-size:100% 4px,4px 0,0 4px,4px 0}25%{background-size:100% 4px,4px 100%,0 4px,4px 0}37.5%{background-size:100% 4px,4px 100%,100% 4px,4px 0}45%,55%{background-size:100% 4px,4px 100%,100% 4px,4px 100%}62.5%{background-size:0 4px,4px 100%,100% 4px,4px 100%}75%{background-size:0 4px,4px 0,100% 4px,4px 100%}87.5%{background-size:0 4px,4px 0,0 4px,4px 100%}100%{background-size:0 4px,4px 0,0 4px,4px 0}}'
		. '@keyframes decm-et-loader-2{0%,49.9%{background-position:0 0,100% 0,100% 100%,0 100%}50%,100%{background-position:100% 0,100% 100%,0 100%,0 0}}'
		. '.decm-calendar-loader-host{position:relative!important}'
		. '.decm-events-loader--overlay[data-decm-calendar-loader]{position:absolute;inset:0;z-index:99999;display:flex;justify-content:center;align-items:center;min-height:200px;width:100%;background:rgba(255,255,255,.7);pointer-events:all}'
		. '.decm-events-loader--overlay .et-vb-loader-wrapper{display:flex;justify-content:center;align-items:center}'
		. '.decm-events-loader--overlay .et-vb-loader{box-sizing:border-box;display:block;width:35px;height:35px;background:no-repeat linear-gradient(#326bff 0 0) 0 0,no-repeat linear-gradient(#326bff 0 0) 100% 0,no-repeat linear-gradient(#326bff 0 0) 100% 100%,no-repeat linear-gradient(#326bff 0 0) 0 100%;animation:decm-et-loader 2s infinite,decm-et-loader-2 2s infinite}'
	);
	// Structural only — do not hardcode day-header / list colors or borders here.
	// Those must come from Design (ModuleStyles) + per-mount inline CSS so FE matches VB.
	wp_add_inline_style(
		$style_handle,
		'.decm-calendar-mount .fc-day-header,.decm-calendar-mount .fc-day-header span,.decm-calendar-mount .fc-day-header a,.decm-calendar-mount th.fc-col-header-cell,.decm-calendar-mount th.fc-col-header-cell a,.decm-calendar-mount a.fc-col-header-cell-cushion{text-transform:none;color:inherit!important;text-decoration:none!important}'
		. '.decm-calendar-mount .fc-list-heading td,.decm-calendar-mount .fc-unthemed .fc-list-heading td{font-weight:700;padding:8px 14px}'
		. '.decm-calendar-mount .fc-list-heading-main,.decm-calendar-mount .fc-list-heading-alt{font-weight:700}'
	);
	if ( function_exists( 'decm_event_calendar_enqueue_category_color_css' ) ) {
		decm_event_calendar_enqueue_category_color_css();
	}
	wp_add_inline_style(
		$style_handle,
		'.dec-pagination.dec-prev-next a.prev,.dec-pagination.dec-prev-next a.next{float:none!important;clear:none!important}'
		. '.dec-pagination.dec-prev-next.dec-paged-split-mixed{display:grid!important;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);width:100%;gap:1em;align-items:center}'
		. '.dec-pagination.dec-prev-next.dec-paged-split-mixed.dec-paged-prev-align-left .prev{grid-column:1;grid-row:1;justify-self:start}'
		. '.dec-pagination.dec-prev-next.dec-paged-split-mixed.dec-paged-prev-align-center .prev{grid-column:2;grid-row:1;justify-self:center}'
		. '.dec-pagination.dec-prev-next.dec-paged-split-mixed.dec-paged-prev-align-right .prev{grid-column:3;grid-row:1;justify-self:end}'
		. '.dec-pagination.dec-prev-next.dec-paged-split-mixed.dec-paged-next-align-left .next{grid-column:1;grid-row:1;justify-self:start}'
		. '.dec-pagination.dec-prev-next.dec-paged-split-mixed.dec-paged-next-align-center .next{grid-column:2;grid-row:1;justify-self:center}'
		. '.dec-pagination.dec-prev-next.dec-paged-split-mixed.dec-paged-next-align-right .next{grid-column:3;grid-row:1;justify-self:end}'
		. '.dec-pagination.dec-prev-next.dec-paged-group-left{justify-content:flex-start}'
		. '.dec-pagination.dec-prev-next.dec-paged-group-center{justify-content:center}'
		. '.dec-pagination.dec-prev-next.dec-paged-group-right{justify-content:flex-end}'
		. '.dec-pagination.dec-prev-next.dec-paged-split-lr{justify-content:space-between}'
		. '.dec-pagination.dec-prev-next.dec-paged-split-rl{justify-content:space-between;flex-direction:row-reverse}'
		. '.fc-more-popover{z-index:4;width:280px;max-width:calc(100vw - 24px);box-sizing:border-box}'
		. '.fc-more-popover .fc-event-container{padding:8px 10px 10px;display:flex;flex-direction:column;gap:4px;max-height:320px;overflow-y:auto}'
		. '.fc-more-popover .fc-day-grid-event,.fc-more-popover .fc-event{display:block;margin:0!important;padding:6px 8px!important;height:auto!important;line-height:1.35;white-space:normal!important;overflow:visible!important;box-sizing:border-box}'
		. '.fc-more-popover .fc-content,.fc-more-popover .fc-title{white-space:normal!important;overflow:visible!important;height:auto!important;line-height:1.35}'
		. '.fc-more-popover .fc-calendar-time,.fc-more-popover .fc-calendar-title{display:block;white-space:normal}'
		. '.fc-more-popover .fc-header{padding:8px 10px}'
		. '.entry-content .fc-more-popover tr td,.et-l.et-l--body .fc-more-popover tr td,.fc-more-popover tr td,.fc-more-popover td{padding:0!important}'
		. '.fc-day-grid .fc-content-skeleton td.fc-event-container{vertical-align:top;overflow:visible}'
		. '.fc-day-grid .fc-content-skeleton a.fc-more,.fc-day-grid .fc-content-skeleton .decm-more-wrap{display:block;margin-top:2px}'
		. '.fc-day-grid .fc-content-skeleton tr.decm-more-row td{padding:0;vertical-align:top}'
		. '@media only screen and (max-width:767px){.fc-more-popover{width:220px!important;max-width:calc(100vw - 24px)}}'
	);

	if ( decm_is_visual_builder_request() || decm_page_needs_font_awesome( $modules ) ) {
		wp_enqueue_style( 'font-awesome', DECM_CDN_FONT_AWESOME_CSS, array(), '4.7.0' );
		decm_enqueue_divi_fontawesome( 'font-awesome' );
		$fa_done = true;
	}
	decm_load_etmodules_font();
}

/**
 * Conditionally enqueue frontend base assets on wp_enqueue_scripts.
 *
 * @return void
 */
function divi_event_calendar_modules_enqueue_frontend_scripts() {
	if ( ! decm_should_enqueue_frontend_base_assets_early() ) {
		return;
	}
	decm_enqueue_frontend_base_assets();
}
add_action( 'wp_enqueue_scripts', 'divi_event_calendar_modules_enqueue_frontend_scripts' );

/**
 * Check that a .mo file is actually parseable before handing it to WordPress.
 *
 * load_textdomain() cannot be trusted on its own: WP_Translation_File::create()
 * only tests is_readable() and defers parsing, so error() is still null when
 * load_textdomain() inspects it. A corrupt .mo therefore reports success and
 * silently yields zero translations, which also stops any later fallback from
 * being tried. Checking the magic number up front keeps a damaged pack from
 * winning the lookup.
 *
 * @param string $mo_path Absolute path to a .mo file.
 * @return bool
 */
function decm_d5_is_usable_mo( $mo_path ) {
	if ( ! is_readable( $mo_path ) || filesize( $mo_path ) < 24 ) {
		return false;
	}

	$handle = fopen( $mo_path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( false === $handle ) {
		return false;
	}

	$magic = fread( $handle, 4 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
	fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	if ( ! is_string( $magic ) || 4 !== strlen( $magic ) ) {
		return false;
	}

	// Little-endian 0x950412de or big-endian 0xde120495.
	return "\xde\x12\x04\x95" === $magic || "\x95\x04\x12\xde" === $magic;
}

/**
 * WordPress 6.5+ prefers a sibling .l10n.php over the .mo file.
 * An exported file with an empty messages array loads successfully and
 * then hides every translation in that language.
 *
 * @param string $mo_path Absolute path to a .mo file.
 * @return bool
 */
function decm_d5_l10n_php_is_empty( $mo_path ) {
	$php_path = substr( $mo_path, 0, -3 ) . '.l10n.php';
	if ( ! is_readable( $php_path ) ) {
		return false;
	}

	$contents = file_get_contents( $php_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_string( $contents ) ) {
		return false;
	}

	return (bool) preg_match( '/[\'"]messages[\'"]\s*=>\s*\[\s*\]/', $contents );
}

/**
 * Load one catalog, skipping an empty .l10n.php that would shadow it.
 *
 * @param string $domain  Text domain.
 * @param string $mo_path Absolute path to a usable .mo file.
 * @return bool
 */
function decm_d5_load_mo_file( $domain, $mo_path ) {
	if ( ! decm_d5_l10n_php_is_empty( $mo_path ) ) {
		return load_textdomain( $domain, $mo_path );
	}

	$tmp = wp_tempnam( 'decm-mo' );
	if ( ! $tmp ) {
		return false;
	}

	$tmp_mo = $tmp . '.mo';
	$copied = copy( $mo_path, $tmp_mo );
	wp_delete_file( $tmp );
	if ( ! $copied ) {
		return false;
	}

	$loaded = load_textdomain( $domain, $tmp_mo );
	wp_delete_file( $tmp_mo );
	return $loaded;
}

/**
 * Load frontend PHP translations for D5.
 * D5/languages/ is checked before D4/languages/ so the D5 layer stays
 * self-sufficient, and every candidate is validated before use.
 */
function decm_d5_load_textdomain() {
	$domain = 'decm-divi-event-calendar-module';
	$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	$candidates = array_values(
		array_unique(
			array_filter(
				[
					$locale,
					get_locale(),
					strtok( (string) $locale, '_-' ),
				]
			)
		)
	);

	$mo_paths = [];
	foreach ( $candidates as $candidate ) {
		$mo_paths[] = WP_LANG_DIR . '/plugins/' . $domain . '-' . $candidate . '.mo';
		$mo_paths[] = plugin_dir_path( __FILE__ ) . 'languages/' . $domain . '-' . $candidate . '.mo';
		$mo_paths[] = plugin_dir_path( __FILE__ ) . '../D4/languages/' . $domain . '-' . $candidate . '.mo';
		$mo_paths[] = plugin_dir_path( __FILE__ ) . '../languages/' . $domain . '-' . $candidate . '.mo';
	}

	// Pass true so the domain stays reloadable — WP 6.7+ marks it permanently
	// unloadable otherwise, which causes all load_textdomain() calls to return false.
	unload_textdomain( $domain, true );
	foreach ( $mo_paths as $mo_path ) {
		if ( decm_d5_is_usable_mo( $mo_path ) && decm_d5_load_mo_file( $domain, $mo_path ) ) {
			return;
		}
	}

	// Fallback: use dynamic path so it works regardless of plugin folder name.
	load_plugin_textdomain(
		$domain,
		false,
		plugin_basename( plugin_dir_path( __FILE__ ) . '../D4/languages' )
	);
}
add_action( 'init', 'decm_d5_load_textdomain' );
/**
 * Force-load JS translation JSON for our script handle from languages/ if present.
 */
add_filter( 'load_script_translation_file', function( $file, $handle, $domain ) {
	$handled_scripts = [
		'my-ajax-script',
		'divi-event-calendar-module',
		'divi-event-calendar-modules-builder-bundle-script', // D5 VB React bundle
	];

	if ( in_array( $handle, $handled_scripts, true ) && 'decm-divi-event-calendar-module' === $domain ) {
		$locale      = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$site_locale = get_locale();
		$locale_candidates = array_values(
			array_unique(
				array_filter(
					[
						$locale,
						$site_locale,
						strtok( (string) $locale, '_-' ),
						strtok( (string) $site_locale, '_-' ),
					]
				)
			)
		);
		$language_dirs = [
			plugin_dir_path( __FILE__ ) . '../languages/',
			plugin_dir_path( __FILE__ ) . 'languages/',
		];

		foreach ( $language_dirs as $language_dir ) {
			foreach ( $locale_candidates as $candidate ) {
				$base             = $language_dir . 'decm-divi-event-calendar-module-' . $candidate;
				$direct_candidates = [
					// Handle-specific JSON files (standard WP naming).
					$base . '-divi-event-calendar-modules-builder-bundle-script.json',
					$base . '-my-ajax-script.json',
					$base . '-divi-event-calendar-module.json',
				];

				foreach ( $direct_candidates as $direct_file ) {
					if ( file_exists( $direct_file ) ) {
						return $direct_file;
					}
				}

				// Fall back to any hashed JSON for this locale (e.g. Poedit-generated).
				$hashed_files = glob( $base . '-*.json' );
				if ( ! empty( $hashed_files ) ) {
					return $hashed_files[0];
				}
			}
		}
	}
	return $file;
}, 10, 3 );

/**
 * Register a no-src script handle so inline globals always print (not tied to jQuery order).
 */
function decm_register_inline_globals_script_handle() {
	wp_register_script(
		'decm-inline-globals',
		false,
		array(),
		PAC_DEC_PLUGIN_VERSION,
		false
	);
}
add_action( 'wp_enqueue_scripts', 'decm_register_inline_globals_script_handle', 0 );
add_action( 'admin_enqueue_scripts', 'decm_register_inline_globals_script_handle', 0 );

/**
 * Avoid serving cached Theme Builder iframe HTML without per-user REST nonces.
 */
function decm_prevent_caching_builder_previews() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	if ( ! is_string( $uri ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- URL shape only.
	if ( strpos( $uri, 'et_body_layout' ) === false && empty( $_GET['et_fb'] ) && empty( $_GET['app_window'] ) && empty( $_GET['et_tb'] ) ) {
		return;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	nocache_headers();
}
add_action( 'template_redirect', 'decm_prevent_caching_builder_previews', 0 );

/**
 * Let the Divi 5 Visual Builder boot on The Events Calendar archives.
 *
 * Divi caches "builder disabled" for an empty post ID while the main query is still
 * being set up. The calendar archive never has a global post at that point, so Divi
 * prints the builder shell and then never loads the builder app. The page stays blank.
 * This restores the enabled flag once the query shows a Theme Builder layout is in use.
 *
 * @param bool $enabled Whether Divi currently considers the Visual Builder enabled.
 * @return bool
 */
function decm_enable_visual_builder_on_events_archive( $enabled ) {
	if ( $enabled || is_admin() || wp_doing_ajax() || is_singular() ) {
		return $enabled;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only builder URL flag.
	if ( empty( $_GET['et_fb'] ) || ! current_user_can( 'edit_posts' ) ) {
		return $enabled;
	}
	if ( ! function_exists( 'et_pb_is_allowed' ) || ! et_pb_is_allowed( 'use_visual_builder' ) || ! et_pb_is_allowed( 'theme_builder' ) ) {
		return $enabled;
	}
	if ( ! function_exists( 'et_fb_is_theme_builder_used_on_page' ) || ! et_fb_is_theme_builder_used_on_page() ) {
		return $enabled;
	}

	$is_events_archive = is_post_type_archive( 'tribe_events' );
	if ( ! $is_events_archive && function_exists( 'tribe_is_event_query' ) ) {
		$is_events_archive = tribe_is_event_query();
	}
	if ( ! $is_events_archive ) {
		return $enabled;
	}

	return true;
}
add_filter( 'divi_framework_conditions_is_vb_enabled', 'decm_enable_visual_builder_on_events_archive' );

/**
 * Print window.MyGlobalData (+ REST nonce when applicable). Idempotent per request.
 *
 * @return void
 */
function decm_enqueue_frontend_globals() {
	static $printed = false;

	if ( $printed ) {
		return;
	}
	$printed = true;

	wp_enqueue_script( 'jquery' );
	wp_enqueue_script( 'decm-inline-globals' );

	$my_global = array(
		'siteUrl' => home_url(),
	);
	// Event Ticket VB reads this instead of hitting a missing TEC REST route.
	if ( function_exists( 'decm_event_ticket_gateways_active_count' ) ) {
		$my_global['ticketsCommerceGatewaysActive'] = decm_event_ticket_gateways_active_count();
	} else {
		$my_global['ticketsCommerceGatewaysActive'] = 0;
	}
	if ( function_exists( 'decm_get_registered_image_size_options' ) ) {
		$my_global['imageSizes'] = decm_get_registered_image_size_options();
	}
	if ( function_exists( 'decm_event_display_instructors_available' ) ) {
		$my_global['instructorsAvailable'] = decm_event_display_instructors_available();
	} else {
		$my_global['instructorsAvailable'] = false;
	}
	if ( function_exists( 'decm_event_display_series_available' ) ) {
		$my_global['seriesAvailable'] = decm_event_display_series_available();
	} else {
		$my_global['seriesAvailable'] = false;
	}
	// fetch_Events admin-ajax requires this nonce when the user is logged in (see fetchEvents()).
	if ( is_user_logged_in() ) {
		$my_global['decm_fetch_events_nonce'] = wp_create_nonce( 'decm_fetch_events' );
	}
	$rest_nonce = '';
	$rest_url   = esc_url_raw( get_rest_url() );
	if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		$rest_nonce             = wp_create_nonce( 'wp_rest' );
		$my_global['restNonce'] = $rest_nonce;
		// Alias for tutorials / code that expects MyGlobalData.nonce for REST.
		$my_global['nonce']     = $rest_nonce;
	}
	$js = 'window.MyGlobalData=' . wp_json_encode( $my_global ) . ';';
	if ( '' !== $rest_nonce ) {
		$js .= 'window.wpApiSettings=window.wpApiSettings||{};window.wpApiSettings.nonce=' . wp_json_encode( $rest_nonce ) . ';window.wpApiSettings.root=' . wp_json_encode( $rest_url ) . ';';
	}
	wp_add_inline_script( 'decm-inline-globals', $js, 'after' );
}

/**
 * Conditionally enqueue MyGlobalData on the frontend; always on admin screens.
 *
 * @return void
 */
function myplugin_global_variable_script() {
	if ( is_admin() ) {
		decm_enqueue_frontend_globals();
		return;
	}

	if ( ! decm_should_enqueue_frontend_base_assets_early() ) {
		return;
	}

	decm_enqueue_frontend_globals();
}
add_action( 'wp_enqueue_scripts', 'myplugin_global_variable_script' );
add_action( 'admin_enqueue_scripts', 'myplugin_global_variable_script' );

/**
 * Output wp_rest nonce early in head for Divi Visual / Theme Builder previews (meta + inline).
 */
function decm_print_wp_api_settings_for_rest_preview() {
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$request_uri        = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$looks_like_tb_body = ( strpos( $request_uri, 'et_body_layout' ) !== false );
	$is_builder_preview = ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() )
		|| ! empty( $_GET['et_fb'] )
		|| ! empty( $_GET['app_window'] )
		|| ( ! empty( $_GET['et_tb'] ) && ! empty( $_GET['app_window'] ) )
		|| $looks_like_tb_body;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( ! $is_builder_preview ) {
		return;
	}
	$nonce = wp_create_nonce( 'wp_rest' );
	$root  = esc_url_raw( get_rest_url() );
	printf( '<meta name="decm-wp-rest-nonce" content="%s" />' . "\n", esc_attr( $nonce ) );
	printf(
		'<script>window.wpApiSettings=window.wpApiSettings||{};window.wpApiSettings.nonce=%s;window.wpApiSettings.root=%s;</script>' . "\n",
		wp_json_encode( $nonce ),
		wp_json_encode( $root )
	);
}
add_action( 'wp_head', 'decm_print_wp_api_settings_for_rest_preview', 0 );

function convertTimeFormat($time, $format) {
    // Guard against null/empty to avoid deprecated warnings in PHP 8.1+
    if ($time === null || $time === '') {
        return '';
    }
    try {
        $dateTime = ($time instanceof DateTime)
            ? $time
            : new DateTime(is_string($time) ? $time : (string) $time);
        return $dateTime->format($format);
    } catch (Exception $e) {
        return '';
    }
}



/**
 * Register custom meta field for More Info Button Text
 */
function decm_register_more_info_button_meta() {
    // Register meta field for tribe_events post type
    register_post_meta('tribe_events', '_ecm_more_info_button_text', array(
        'type' => 'string',
        'description' => __('Custom text for the More Info button in Event Feed module', 'decm-divi-event-calendar-module'),
        'single' => true,
        'show_in_rest' => true,
        'sanitize_callback' => 'sanitize_text_field',
        'auth_callback' => function() {
            return current_user_can('edit_posts');
        }
    ));
}
add_action('init', 'decm_register_more_info_button_meta');

/**
 * Add meta box for More Info Button Text
 */
function decm_add_more_info_button_meta_box() {
    add_meta_box(
        'decm_more_info_button_text',
        __('More Info Button Text', 'decm-divi-event-calendar-module'),
        'decm_more_info_button_meta_box_callback',
        'tribe_events',
        'normal',
        'default'
    );
}
add_action('add_meta_boxes', 'decm_add_more_info_button_meta_box');

/**
 * Meta box callback function
 */
function decm_more_info_button_meta_box_callback($post) {
    wp_nonce_field('decm_more_info_button_meta_box', 'decm_more_info_button_meta_box_nonce');
    $value = get_post_meta($post->ID, '_ecm_more_info_button_text', true);
    ?>
    <p>
        <label for="decm_more_info_button_text"><?php esc_html_e('Enter custom text for the More Info button:', 'decm-divi-event-calendar-module'); ?></label><br>
        <input type="text" id="decm_more_info_button_text" name="decm_more_info_button_text" value="<?php echo esc_attr($value); ?>" style="width: 100%; max-width: 500px;" />
        <br><small><?php esc_html_e('This text will be used for the More Info button in the Event Feed module. If left empty, the module setting will be used.', 'decm-divi-event-calendar-module'); ?></small>
    </p>
    <?php
}

/**
 * Save meta box data
 */
function decm_save_more_info_button_meta_box($post_id) {
    // Check nonce
    $nonce = isset($_POST['decm_more_info_button_meta_box_nonce'])
        ? sanitize_text_field(wp_unslash($_POST['decm_more_info_button_meta_box_nonce']))
        : '';
    if (empty($nonce) || !wp_verify_nonce($nonce, 'decm_more_info_button_meta_box')) {
        return;
    }

    // Check autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // Check permissions
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Check post type
    if (get_post_type($post_id) !== 'tribe_events') {
        return;
    }

    // Save meta field
    if (isset($_POST['decm_more_info_button_text'])) {
        update_post_meta(
            $post_id,
            '_ecm_more_info_button_text',
            sanitize_text_field(wp_unslash($_POST['decm_more_info_button_text']))
        );
    } else {
        delete_post_meta($post_id, '_ecm_more_info_button_text');
    }
}
add_action('save_post', 'decm_save_more_info_button_meta_box');

if (! function_exists('decm_translate_more_info_button_text')) {
	/**
	 * Translate More Info button text when it matches plugin defaults (for AJAX/global use).
	 *
	 * @param mixed $text Raw label from module/request.
	 * @return string
	 */
	function decm_translate_more_info_button_text($text)
	{
		$str        = is_string($text) ? $text : (string) $text;
		$normalized = strtolower(trim($str));

		if ('' === $normalized) {
			return __('More Info', 'decm-divi-event-calendar-module');
		}
		if ('more info' === $normalized) {
			return __('More Info', 'decm-divi-event-calendar-module');
		}
		if ('view more' === $normalized) {
			return __('View More', 'decm-divi-event-calendar-module');
		}

		return $str;
	}
}

if (! function_exists('decm_translate_country_name')) {
	/**
	 * Translate a country name for display while keeping the stored value for filtering.
	 *
	 * @param mixed $country Country name or ISO code from venue meta.
	 * @return string
	 */
	function decm_translate_country_name($country)
	{
		$country = is_string($country) ? trim($country) : (string) $country;

		if ('' === $country) {
			return $country;
		}

		$code = null;

		if (class_exists('TEC\Common\Lists\Country') && function_exists('tribe')) {
			$country_list = tribe(\TEC\Common\Lists\Country::class);
			$code         = $country_list->find_country_by_value($country);

			if (! $code && 2 === strlen($country)) {
				$iso_code = strtoupper($country);
				if ($country_list->find_country_by_key($iso_code)) {
					$code = $iso_code;
				}
			}
		}

		if ($code) {
			if (function_exists('WC') && class_exists('WC_Countries')) {
				$wc_countries = WC()->countries->get_countries();
				if (! empty($wc_countries[$code])) {
					return $wc_countries[$code];
				}
			}

			if (function_exists('locale_get_display_region')) {
				$locale     = function_exists('get_user_locale') ? get_user_locale() : get_locale();
				$translated = locale_get_display_region($code, $locale);
				if ($translated && $translated !== $code) {
					return $translated;
				}
			}
		}

		if (function_exists('wc')) {
			$wc_translated = __($country, 'woocommerce'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			if ($wc_translated !== $country) {
				return $wc_translated;
			}
		}

		$translated = __($country, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText

		return $translated !== $country ? $translated : $country;
	}
}

if ( ! function_exists( 'decm_calendar_fc_event_id' ) ) {
	/**
	 * Unique FullCalendar event id so TEC occurrences are not collapsed or duplicated.
	 *
	 * @param object $event     Event post from tribe_get_events().
	 * @param string $start_ymd Y-m-d start date.
	 * @param string $start_t   H:i start time.
	 * @return string
	 */
	function decm_calendar_fc_event_id( $event, $start_ymd = '', $start_t = '' ) {
		$post_id = isset( $event->ID ) ? (int) $event->ID : 0;
		if ( isset( $event->_tec_occurrence ) && is_object( $event->_tec_occurrence ) ) {
			$occ = $event->_tec_occurrence;
			if ( ! empty( $occ->occurrence_id ) ) {
				return (string) $post_id . '-' . (int) $occ->occurrence_id;
			}
			if ( ! empty( $occ->ID ) ) {
				return (string) $post_id . '-' . (int) $occ->ID;
			}
			if ( ! empty( $occ->start_date ) ) {
				return (string) $post_id . '-' . preg_replace( '/[^0-9]/', '', (string) $occ->start_date );
			}
		}
		$suffix = preg_replace( '/[^0-9]/', '', (string) $start_ymd . (string) $start_t );
		return '' !== $suffix ? (string) $post_id . '-' . $suffix : (string) $post_id;
	}
}

// D5: avoid colliding with legacy D4 global functions when both are loaded.
add_action( 'wp_ajax_fetch_Events', 'decm_fetchEvents_d5' );
add_action( 'wp_ajax_nopriv_fetch_Events', 'decm_fetchEvents_d5' );
// function smpl_load_icon_assets( $assets_list, $assets_args ) {
// 	if ( ! isset( $assets_list['et_icons_all'] ) ) {
// 		$assets_list['et_icons_all'] = array(
// 			'css' => "{$assets_args['assets_prefix']}/css/icons_all.css",
// 		);
// 	}
// 	return $assets_list;
// }
// add_filter( 'et_global_assets_list', 'smpl_load_icon_assets', 10, 2 );
// add_filter( 'et_late_global_assets_list', 'smpl_load_icon_assets', 10, 2 );

function decm_fetchEvents_d5( $atts, $conditional_tags = array(), $current_page = array() ){
	global $paged, $post, $wp_query, $et_fb_processing_shortcode_object, $et_pb_rendering_column_content,$wpdb;
	// CSRF protection for authenticated requests to this AJAX endpoint.
	// Anonymous requests are allowed (nopriv action); a nonce is not meaningful there.
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() && is_user_logged_in() ) {
		$nonce = isset( $_REQUEST['decm_fetch_events_nonce'] )
			? sanitize_text_field( wp_unslash( $_REQUEST['decm_fetch_events_nonce'] ) )
			: '';
		if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'decm_fetch_events' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid request.', 'decm-divi-event-calendar-module' ) ),
				403
			);
		}
	}
			$post_type = get_post_type();
			$query_args['paged'] = $paged;
//	require_once plugin_dir_path( __FILE__ ) .'check_function.php';
	// global $paged, $post, $wp_query, $et_fb_processing_shortcode_object, $et_pb_rendering_column_content;
	// 		$post_type = get_post_type();
	// 		print_r($wp_qu ery);
	$_GET['event_tax']="";
	$search_search_criteria = isset($_REQUEST['search_search_criteria']) ? sanitize_text_field( wp_unslash( $_REQUEST['search_search_criteria']) ) : ""; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended , WordPress.Security.NonceVerification.Recommended
$categories = isset($_GET['categories']) ? sanitize_text_field( wp_unslash( $_GET['categories'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended , WordPress.Security.NonceVerification.Recommended , WordPress.Security.NonceVerification.Recommended
$included_organizer = isset($_GET['included_organizer']) ? sanitize_text_field( wp_unslash( $_GET['included_organizer'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended ,WordPress.Security.NonceVerification.Recommended ,WordPress.Security.NonceVerification.Recommended
$included_organizer_check = isset($_GET['included_organizer_check']) ? sanitize_text_field( wp_unslash( $_GET['included_organizer_check'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended ,WordPress.Security.NonceVerification.Recommended , WordPress.Security.NonceVerification.Recommended
$included_venue = isset($_GET['included_venue']) ? sanitize_text_field( wp_unslash( $_GET['included_venue'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended	,WordPress.Security.NonceVerification.Recommended , WordPress.Security.NonceVerification.Recommended
$included_venue_check = isset($_GET['included_venue_check']) ? sanitize_text_field( wp_unslash( $_GET['included_venue_check'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended ,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended

$included_series = isset($_GET['included_series']) ? decm_sanitize_csv_ints( wp_unslash( $_GET['included_series'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended
$included_series_check = isset($_GET['included_series_check']) ? sanitize_text_field( wp_unslash( $_GET['included_series_check'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,	WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended
$event_tax = isset($_GET['event_tax']) ? sanitize_text_field( wp_unslash( $_GET['event_tax'] ) ) : '';         //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended,	WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended
$dateformat = isset($_GET['dateformat']) ? sanitize_text_field( wp_unslash( $_GET['dateformat'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended
$event_time_format = isset($_GET['event_time_format']) ? sanitize_text_field( wp_unslash( $_GET['event_time_format'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended,	WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended
$timeformat = isset($_GET['timeformat']) ? sanitize_text_field( wp_unslash( $_GET['timeformat'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended
$show_title=isset($_GET['show_title']) ? sanitize_text_field( wp_unslash( $_GET['show_title'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended
$show_excerpt=isset($_GET['show_excerpt']) ? sanitize_text_field( wp_unslash( $_GET['show_excerpt'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended,	WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended
$show_icon_label=isset($_GET['show_icon_label']) ? sanitize_text_field( wp_unslash( $_GET['show_icon_label'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended	,WordPress.Security.NonceVerification.Recommended
$stack_label_icon=isset($_GET['stack_label_icon']) ? sanitize_text_field( wp_unslash( $_GET['stack_label_icon'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Recommended
$stack_event_d=isset($_GET['stack_event_d']) ? sanitize_text_field( wp_unslash( $_GET['stack_event_d'] ) ) : 'on';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended
$show_preposition_dividr=isset($_GET['show_preposition_dividr']) ? sanitize_text_field( wp_unslash( $_GET['show_preposition_dividr'] ) ) : 'off';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended
$show_colon=isset($_GET['show_colon']) ? sanitize_text_field( wp_unslash( $_GET['show_colon'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended	 , WordPress.Security.NonceVerification.Recommended ,WordPress.Security.NonceVerification.Recommended
$show_date=isset($_GET['show_date']) ? sanitize_text_field( wp_unslash( $_GET['show_date'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$timezone=isset($_GET['timezone']) ? sanitize_text_field( wp_unslash( $_GET['timezone'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_time_zone_on_calendar=isset($_GET['show_time_zone_on_calendar']) ? sanitize_text_field( wp_unslash( $_GET['show_time_zone_on_calendar'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_time_zone_abb_on_calender=isset($_GET['show_time_zone_abb_on_calender']) ? sanitize_text_field( wp_unslash( $_GET['show_time_zone_abb_on_calender'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_rsvp=isset($_GET['show_rsvp']) ? sanitize_text_field( wp_unslash( $_GET['show_rsvp'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_event_venue=isset($_GET['show_event_venue']) ? sanitize_text_field( wp_unslash( $_GET['show_event_venue'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended

$timezone_abb=isset($_GET['timezone_abb']) ? sanitize_text_field( wp_unslash( $_GET['timezone_abb'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended

$venue=isset($_GET['venue']) ? sanitize_text_field( wp_unslash( $_GET['venue'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$location=isset($_GET['location']) ? sanitize_text_field( wp_unslash( $_GET['location'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,	WordPress.Security.NonceVerification.Recommended
$street=isset($_GET['street']) ? sanitize_text_field( wp_unslash( $_GET['street'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$locality=isset($_GET['locality']) ? sanitize_text_field( wp_unslash( $_GET['locality'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$state=isset($_GET['state']) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$postal=isset($_GET['postal']) ? sanitize_text_field( wp_unslash( $_GET['postal'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,	WordPress.Security.NonceVerification.Recommended
$country=isset($_GET['country']) ? sanitize_text_field( wp_unslash( $_GET['country'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended


$street_comma=isset($_GET['street_comma']) ? sanitize_text_field( wp_unslash( $_GET['street_comma'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,	WordPress.Security.NonceVerification.Recommended
$locality_comma=isset($_GET['locality_comma']) ? sanitize_text_field( wp_unslash( $_GET['locality_comma'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$state_comma=isset($_GET['state_comma']) ? sanitize_text_field( wp_unslash( $_GET['state_comma'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$postal_comma=isset($_GET['postal_comma']) ? sanitize_text_field( wp_unslash( $_GET['postal_comma'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$country_comma=isset($_GET['country_comma']) ? sanitize_text_field( wp_unslash( $_GET['country_comma'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$show_postal_code_before_locality=isset($_GET['show_postal_code_before_locality']) ? sanitize_text_field( wp_unslash( $_GET['show_postal_code_before_locality'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended

$organizer=isset($_GET['organizer']) ? sanitize_text_field( wp_unslash( $_GET['organizer'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended
if ( $organizer === '' && isset( $_GET['show_organizer'] ) ) {
	$organizer = sanitize_text_field( wp_unslash( $_GET['show_organizer'] ) ); //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,WordPress.Security.NonceVerification.Recommended
}
$show_time=isset($_GET['show_time']) ? sanitize_text_field( wp_unslash( $_GET['show_time'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_end_time=isset($_GET['show_end_time']) ? sanitize_text_field( wp_unslash( $_GET['show_end_time'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended

//$show_end_time=isset($_GET['show_end_time']) ? sanitize_text_field( wp_unslash( $_GET['show_end_time'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_price=isset($_GET['show_price']) ? sanitize_text_field( wp_unslash( $_GET['show_price'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
// $show_RSVP=isset($_GET['show_RSVP']) ? sanitize_text_field( wp_unslash( $_GET['show_RSVP'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_image=isset($_GET['show_image']) ? sanitize_text_field( wp_unslash( $_GET['show_image'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_image_tablet=isset($_GET['show_image_tablet']) ? sanitize_text_field( wp_unslash( $_GET['show_image_tablet'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_image_phone=isset($_GET['show_image_phone']) ? sanitize_text_field( wp_unslash( $_GET['show_image_phone'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$categslug=isset($_GET['categslug']) ? sanitize_text_field( wp_unslash( $_GET['categslug'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$categId=isset($_GET['categId']) ? ( function_exists( 'decm_sanitize_csv_ints' ) ? decm_sanitize_csv_ints( wp_unslash( $_GET['categId'] ) ) : sanitize_text_field( wp_unslash( $_GET['categId'] ) ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$event_selection=isset($_GET['event_selection']) ? sanitize_text_field( wp_unslash( $_GET['event_selection'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$show_tooltip_category=isset($_GET['show_tooltip_category']) ? sanitize_text_field( wp_unslash( $_GET['show_tooltip_category'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$hide_comma_tag=isset($_GET['hide_comma_tag']) ? sanitize_text_field( wp_unslash( $_GET['hide_comma_tag'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$show_tag=isset($_GET['show_tag']) ? sanitize_text_field( wp_unslash( $_GET['show_tag'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,	WordPress.Security.NonceVerification.Recommended
$limit_event_title_length=isset($_GET['limit_event_title_length']) ? sanitize_text_field( wp_unslash( $_GET['limit_event_title_length'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,	WordPress.Security.NonceVerification.Recommended
$event_title_length=isset($_GET['event_title_length']) ? sanitize_text_field( wp_unslash( $_GET['event_title_length'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification,	WordPress.Security.NonceVerification.Recommended
$show_postponed_canceled_event = sanitize_text_field(
	wp_unslash(
		(string) ( filter_input( INPUT_GET, 'show_postponed_canceled_event', FILTER_UNSAFE_RAW ) ?? '' )
	)
);
$show_recurring_event = sanitize_text_field(
	wp_unslash(
		(string) ( filter_input( INPUT_GET, 'show_recurring_event', FILTER_UNSAFE_RAW ) ?? '' )
	)
);
$show_tooltip_weburl=isset($_GET['show_tooltip_weburl']) ? sanitize_text_field( wp_unslash( $_GET['show_tooltip_weburl'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$show_additional_fields = isset( $_GET['show_additional_fields'] )
	? sanitize_text_field( wp_unslash( $_GET['show_additional_fields'] ) )
	: 'off';
// JSON payload: sanitize_text_field satisfies PHPCS at the input boundary; structure
// validation and per-field sanitize_text_field() run in decm_parse_additional_field_settings_param().
$additional_field_settings_raw = isset( $_GET['additional_field_settings'] )
	? sanitize_text_field( wp_unslash( $_GET['additional_field_settings'] ) )
	: '';
$additional_field_display_settings = function_exists( 'decm_parse_additional_field_settings_param' )
	? decm_parse_additional_field_settings_param( $additional_field_settings_raw )
	: array();

// Fix: Support ISO 8601 and strip time/timezone for start/end
// Always use the same start/end as React (raw sanitized value)
$calendar_start = isset($_GET['start']) ? sanitize_text_field( wp_unslash( $_GET['start']) ) : '';
$calendar_end = isset($_GET['end']) ? sanitize_text_field( wp_unslash( $_GET['end']) ) : '';
// Always force to Y-m-d format, strip time and timezone, even if input is malformed
if (!empty($calendar_start)) {
	// Remove everything after first space or T (covers both 'T' and ' ' as separator)
	$calendar_start = preg_replace('/[T\s].*$/', '', $calendar_start);
	$calendar_start = date('Y-m-d', strtotime($calendar_start));
}
if (!empty($calendar_end)) {
	$calendar_end = preg_replace('/[T\s].*$/', '', $calendar_end);
	$calendar_end = date('Y-m-d', strtotime($calendar_end));
}
$limit_event=isset($_GET['limit_event']) ? sanitize_text_field( wp_unslash( $_GET['limit_event'] ) ) : '';     //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$event_start_date=isset($_GET['event_start_date']) ? sanitize_text_field( wp_unslash( $_GET['event_start_date'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$event_end_date=isset($_GET['event_end_date']) ? sanitize_text_field( wp_unslash( $_GET['event_end_date'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$single_event_page_link=isset($_GET['single_event_page_link']) ? sanitize_text_field( wp_unslash( $_GET['single_event_page_link'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , 	WordPress.Security.NonceVerification.Recommended
$disable_event_title_link=isset($_GET['disable_event_title_link']) ? sanitize_text_field( wp_unslash( $_GET['disable_event_title_link'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$disable_event_image_link=isset($_GET['disable_event_image_link']) ? sanitize_text_field( wp_unslash( $_GET['disable_event_image_link'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$disable_event_calendar_title_link=isset($_GET['disable_event_calendar_title_link']) ? sanitize_text_field( wp_unslash( $_GET['disable_event_calendar_title_link'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification, WordPress.Security.NonceVerification.Recommended
$custom_event_link_url=isset($_GET['custom_event_link_url']) ? esc_url_raw( wp_unslash( $_GET['custom_event_link_url'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$custom_event_link_target=isset($_GET['custom_event_link_target']) ? sanitize_text_field( wp_unslash( $_GET['custom_event_link_target'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$website_link=isset($_GET['website_link']) ? sanitize_text_field( wp_unslash( $_GET['website_link'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$custom_website_link_text=isset($_GET['custom_website_link_text']) ? sanitize_text_field( wp_unslash( $_GET['custom_website_link_text'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,  WordPress.Security.NonceVerification.Recommended
$custom_website_link_target=isset($_GET['custom_website_link_target']) ? sanitize_text_field( wp_unslash( $_GET['custom_website_link_target'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$enable_category_link=isset($_GET['enable_category_link']) ? sanitize_text_field( wp_unslash( $_GET['enable_category_link'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended

$enable_organizer_link=isset($_GET['enable_organizer_link']) ? sanitize_text_field( wp_unslash( $_GET['enable_organizer_link'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$enable_venue_link=isset($_GET['enable_venue_link']) ? sanitize_text_field( wp_unslash( $_GET['enable_venue_link'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$custom_category_link_target=isset($_GET['custom_category_link_target']) ? sanitize_text_field( wp_unslash( $_GET['custom_category_link_target'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , 	WordPress.Security.NonceVerification.Recommended

$custom_organizer_link_target=isset($_GET['custom_organizer_link_target']) ? sanitize_text_field( wp_unslash( $_GET['custom_organizer_link_target'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$custom_venue_link_target=isset($_GET['custom_venue_link_target']) ? sanitize_text_field( wp_unslash( $_GET['custom_venue_link_target'] ) ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$organizer_id_raw = isset( $_GET['organizer_id'] ) ? wp_unslash( $_GET['organizer_id'] ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification, WordPress.Security.NonceVerification.Recommended
$organizer_id     = ( '' !== $organizer_id_raw && null !== $organizer_id_raw ) ? (string) absint( $organizer_id_raw ) : '';
$venue_id_raw     = isset( $_GET['venue_id'] ) ? wp_unslash( $_GET['venue_id'] ) : ''; //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification, WordPress.Security.NonceVerification.Recommended
$venue_id         = ( '' !== $venue_id_raw && null !== $venue_id_raw ) ? (string) absint( $venue_id_raw ) : '';
$show_hybrid_event = isset($_GET['show_hybrid_event']) ? sanitize_text_field( wp_unslash( $_GET['show_hybrid_event'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , 	WordPress.Security.NonceVerification.Recommended
$show_virtual_event = isset($_GET['show_virtual_event']) ? sanitize_text_field( wp_unslash( $_GET['show_virtual_event'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$button_classes = isset($_GET['button_classes']) ? sanitize_text_field( wp_unslash( $_GET['button_classes'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended

$custom_icon = isset($_GET['custom_icon']) ? sanitize_text_field( wp_unslash( $_GET['custom_icon'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$custom_icon_tablet = isset($_GET['custom_icon_tablet']) ? sanitize_text_field( wp_unslash( $_GET['custom_icon_tablet'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$custom_icon_phone = isset($_GET['custom_icon_phone']) ? sanitize_text_field( wp_unslash( $_GET['custom_icon_phone'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$view_more_text = isset($_GET['view_more_text']) ? sanitize_text_field( wp_unslash( $_GET['view_more_text'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$view_more_text = decm_translate_more_info_button_text($view_more_text);
$hide_past_event = isset($_GET['hide_past_event']) ? sanitize_text_field( wp_unslash( $_GET['hide_past_event'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$hide_past_event_tablet = isset($_GET['hide_past_event_tablet']) ? sanitize_text_field( wp_unslash( $_GET['hide_past_event_tablet'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$hide_past_event_phone = isset($_GET['hide_past_event_phone']) ? sanitize_text_field( wp_unslash( $_GET['hide_past_event_phone'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$viewport_width = isset($_GET['viewport_width']) ? absint( wp_unslash( $_GET['viewport_width'] ) ) : 0;    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
if ( function_exists( 'decm_event_calendar_resolve_hide_past_event' ) ) {
	$hide_past_event = decm_event_calendar_resolve_hide_past_event(
		$hide_past_event,
		$hide_past_event_tablet,
		$hide_past_event_phone,
		$viewport_width
	);
}
$cutoff_ongoing_events = isset($_GET['cutoff_ongoing_events']) ? sanitize_text_field( wp_unslash( $_GET['cutoff_ongoing_events'] ) ) : 'cut_end_date_reached';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
if ( ! in_array( $cutoff_ongoing_events, array( 'cut_end_date_reached', 'cut_start_date_reached' ), true ) ) {
	$cutoff_ongoing_events = 'cut_end_date_reached';
}
$enable_tag_links = isset($_GET['enable_tag_links']) ? sanitize_text_field( wp_unslash( $_GET['enable_tag_links'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , 	WordPress.Security.NonceVerification.Recommended
$custom_tag_link_target = isset($_GET['custom_tag_link_target']) ? sanitize_text_field( wp_unslash( $_GET['custom_tag_link_target'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , 	WordPress.Security.NonceVerification.Recommended
$hide_comma_cat = isset($_GET['hide_comma_cat']) ? sanitize_text_field( wp_unslash( $_GET['hide_comma_cat'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$category_detail_label = isset($_GET['category_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['category_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification ,WordPress.Security.NonceVerification.Recommended
$event_series_label = isset($_GET['event_series_label']) ? sanitize_text_field( wp_unslash( $_GET['event_series_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$event_series_name = isset($_GET['event_series_name']) ? sanitize_text_field( wp_unslash( $_GET['event_series_name'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$custom_series_link_target = isset($_GET['custom_series_link_target']) ? sanitize_text_field( wp_unslash( $_GET['custom_series_link_target'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification, WordPress.Security.NonceVerification.Recommended
$enable_series_link = isset($_GET['enable_series_link']) ? sanitize_text_field( wp_unslash( $_GET['enable_series_link'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$time_detail_label = isset($_GET['time_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['time_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$date_detail_label = isset($_GET['date_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['date_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , 	WordPress.Security.NonceVerification.Recommended
$venue_detail_label = isset($_GET['venue_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['venue_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , 	WordPress.Security.NonceVerification.Recommended
$location_detail_label = isset($_GET['location_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['location_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$organizer_detail_label = isset($_GET['organizer_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['organizer_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$price_detail_label = isset($_GET['price_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['price_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$rsvp_detail_label = isset($_GET['rsvp_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['rsvp_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$tag_detail_label = isset($_GET['tag_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['tag_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$website_detail_label = isset($_GET['website_detail_label']) ? sanitize_text_field( wp_unslash( $_GET['website_detail_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$module_class = isset($_GET['module_class']) ? sanitize_text_field( wp_unslash( $_GET['module_class'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , 	WordPress.Security.NonceVerification.Recommended
$price_ticket_label = isset($_GET['price_ticket_label']) ? sanitize_text_field( wp_unslash( $_GET['price_ticket_label'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$show_tooltip_ticket = isset($_GET['show_tooltip_ticket']) ? sanitize_text_field( wp_unslash( $_GET['show_tooltip_ticket'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$show_rsvp_feed_respond = isset($_GET['show_rsvp_feed_respond']) ? sanitize_text_field( wp_unslash( $_GET['show_rsvp_feed_respond'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$show_rsvp_feed_left = isset($_GET['show_rsvp_feed_left']) ? sanitize_text_field( wp_unslash( $_GET['show_rsvp_feed_left'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$show_ticket_feed_respond = isset($_GET['show_ticket_feed_respond']) ? sanitize_text_field( wp_unslash( $_GET['show_ticket_feed_respond'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended
$show_ticket_feed_left = isset($_GET['show_ticket_feed_left']) ? sanitize_text_field( wp_unslash( $_GET['show_ticket_feed_left'] ) ) : '';    //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification , WordPress.Security.NonceVerification.Recommended

$time_custom_label = __('Time','decm-divi-event-calendar-module');
if(!empty($time_detail_label)){
	$time_custom_label =  __($time_detail_label,'decm-divi-event-calendar-module');//phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

$date_custom_label = __('Date','decm-divi-event-calendar-module');
if(!empty($date_detail_label)){
	$date_custom_label =  __($date_detail_label,'decm-divi-event-calendar-module');//phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

$venue_custom_label = __('Venue','decm-divi-event-calendar-module');
if(!empty($venue_detail_label)){
	$venue_custom_label =  __($venue_detail_label,'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

$tag_custom_label = __('Tags','decm-divi-event-calendar-module');
if(!empty($tag_detail_label)){
$tag_custom_label =  __($tag_detail_label,'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

$category_custom_label = __('Category','decm-divi-event-calendar-module');
if(!empty($category_detail_label)){
		$category_custom_label =  __($category_detail_label,'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

$website_custom_label = __('Website','decm-divi-event-calendar-module');
if(!empty($website_detail_label)){
		$website_custom_label =  __($website_detail_label,'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}


$price_custom_label = __('Price','decm-divi-event-calendar-module');
	if(!empty($price_detail_label)){
			$price_custom_label =  __($price_detail_label,'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	}

	$ticket_custom_label = __('Ticket','decm-divi-event-calendar-module');
	if(!empty($price_ticket_label)){
			$ticket_custom_label =  __($price_ticket_label,'decm-divi-event-calendar-module');  //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	}

			

$rsvp_custom_label = __('RSVP','decm-divi-event-calendar-module');
	if(!empty($rsvp_detail_label)){
			$rsvp_custom_label =  __($rsvp_detail_label,'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	}

$organizer_custom_label = __('Organizer','decm-divi-event-calendar-module');
if(!empty($organizer_detail_label)){
		$organizer_custom_label =  __($organizer_detail_label,'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

$location_custom_label = __('Location','decm-divi-event-calendar-module');
if(!empty($location_detail_label)){
	$location_custom_label =  __($location_detail_label,'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

$series_custom_label = __('Event Series','decm-divi-event-calendar-module');
		if(!empty($event_series_label)){
		   $series_custom_label =  __($event_series_label,'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		}

$show_one_month_ahead = 1;
// print_r($button_classes);
$event_end_date = $show_one_month_ahead;
$venue_page_id=tribe_get_venue_id();
$orgnizer_page_id=tribe_get_organizer_id();
//print_r($orgnizer_page_id);
if ( $categories ) {
	if ( strpos( $categories, "," ) !== false ) {
		$categories = explode( ",", $categories );
		$categories  = array_map( 'trim',$categories );
	} else {
		$categories = array( trim( $categories ) );
	}

	$event_tax = array(
		'relation' => 'OR',
	);

	foreach ( $categories  as $cat ) {
		$event_tax[] = array(
				'taxonomy' => 'tribe_events_cat',
				'field' => 'term_id',
				'terms' => $cat,
			);
			
	}
}
//print_r($cat);
if($event_selection=="show_dynamic_content"){
	if($categslug==""){
		if ($venue_page_id ) {
			unset( $args['tax_query'] );
			$args['meta_query'] = array( $atts['meta_date'],[ //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query ,WordPress.DB.SlowDBQuery.slow_db_query_meta_query ,WordPress.DB.SlowDBQuery.slow_db_query_meta_query ,	WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'AND',
				[
				  'key' => '_EventVenueID',
				  'value' => $venue_page_id,
				  'compare' => '=',
				]
				]);
		  }
		  if ( $orgnizer_page_id ) {
			unset( $args['tax_query'] );
			$args['meta_query'] = array( $atts['meta_date'],[ //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query, WordPress.Security.EscapeOutput.OutputNotEscaped ,WordPress.DB.SlowDBQuery.slow_db_query_meta_query ,WordPress.DB.SlowDBQuery.slow_db_query_meta_query ,	WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			  'relation' => 'AND',
			  [
				'key' => '_EventOrganizerID',
				'value' => $orgnizer_page_id,
				'compare' => '=',
			  ]
			]);
		  }
		}
	if($categslug){
	unset($event_tax);
	$event_tax[] = array(
		'taxonomy' => 'tribe_events_cat',
		'field' => 'term_id',
		'terms' => $categId,
	);
}
}
$meta_query_status="";
if($show_postponed_canceled_event=='off'){
	$meta_query_status = array('relation' => 'OR',
		array(
			'key' => '_tribe_events_status',
			'value' => 'postponed',
			'compare' => '=',
			'type' => 'Text'
		),
			array(
				'key' => '_tribe_events_status',
				'value' => 'canceled',
				'compare' => '=',
				'type' => 'Text'
			)
		);
	}

		$filter_event_status = array(
		
			'post_type' => 'tribe_events',
			'meta_query' => array($meta_query_status), //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		  );
		  $filter_event_status = tribe_get_events($filter_event_status);
	

		  $filter_event_status = $show_postponed_canceled_event=='off'? wp_list_pluck($filter_event_status, 'ID'):array(0);

		  if($show_hybrid_event=='off' && $show_virtual_event=='off'){
			$meta_query_status_virtual = array(
				'relation' => 'OR',
			  array(
				'key' => '_tribe_virtual_events_type',
				'value' => 'virtual',
				'compare' => '=',
				'type' => 'Text'
			  ),
		  
			  array(
				  'key' => '_tribe_virtual_events_type',
				  'value' => 'hybrid',
				  'compare' => '=',
				  'type' => 'Text'
		
				)
			  );
		  } 
	
		  if($show_hybrid_event=='on' && $show_virtual_event=='off'){
			$meta_query_status_virtual =
			 
			  array(
				'key' => '_tribe_virtual_events_type',
				'value' => 'virtual',
				'compare' => '=',
				'type' => 'Text'
			
		  
			  );
		  }
		  if($show_hybrid_event=='off' && $show_virtual_event=='on'){
			$meta_query_status_virtual =
			
				array(
				  'key' => '_tribe_virtual_events_type',
				  'value' => 'hybrid',
				  'compare' => '=',
				  'type' => 'Text'	
			  );
		  } 

		    if($show_hybrid_event=='on'  && $show_virtual_event=='on'){
		     $meta_query_status_virtual = "";
	      }


		//  $meta_query_status_virtual=array_merge($meta_query_status_virtual,$meta_query_status_hybrid);
		  $filter_event_status_virtual = array(
			'posts_per_page' => (int) apply_filters( 'decm_event_calendar_status_query_cap', 200 ),
			'post_type' => 'tribe_events',
			'meta_query' =>array($meta_query_status_virtual), //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		  );
		  $filter_event_status_virtual = tribe_get_events($filter_event_status_virtual);
		  $filter_event_status_virtual = $show_virtual_event=='off' || $show_hybrid_event=='off'?wp_list_pluck($filter_event_status_virtual, 'ID'):array(0);
		  $filter_event_status=array_merge($filter_event_status,$filter_event_status_virtual);
//	print_r(is_singular( Tribe__Events__Main::ORGANIZER_POST_TYPE ));
		  $event_data = array();
		  $decm_seen_fc_events = array();
		  $meta_date_compare = '>=';
		  $meta_date_date = current_time( 'Y-m-d H:i:s');
		  // 'cut_end_date_reached' keeps an ongoing event visible until it ends, so a
		  // multi-day event spanning the current date must be matched on its end date.
		  $hide_past_meta_key = ( 'cut_start_date_reached' === $cutoff_ongoing_events ) ? '_EventStartDate' : '_EventEndDate';
		  $meta_date = array(
			array(
				'key' => $hide_past_meta_key,
				'value' => $meta_date_date,
				'compare' => $meta_date_compare,
				'type' => 'DATETIME'
			)
		);

		$included_venue=explode(",",$included_venue);
		$included_organizer=explode(",",$included_organizer);
		$included_series=explode(",",$included_series);
		$decm_series_update = array();
		$get_start_dateEvent=gmdate("y-m-d H:i:s",strtotime("last day of this month"."+".$event_end_date." month"));
		if(function_exists('tribe_is_event_series')) {
			// Force integer IDs only — never interpolate raw request strings into SQL.
			$included_series = array_values(
				array_filter( array_map( 'absint', (array) $included_series ) )
			);

			if ( $event_selection == 'custom_event' && ! empty( $included_series ) ) {
				$decm_series_update = function_exists( 'decm_get_event_ids_for_series_ids' )
					? decm_get_event_ids_for_series_ids( $included_series )
					: array();
			}
		}
		
		
// Determine start_date and end_date for tribe_get_events
// Strategy: Always load 6 months before and 6 months after the requested date range
// This preloads events for adjacent months so navigation is instant
$default_start_date = '';
$default_end_date = '';
$filter_start_date = '';
$filter_end_date = '';

// Use calendar dates if provided (from FullCalendar AJAX requests)
if (!empty($calendar_start) && !empty($calendar_end)) {
	// Store the actual requested range for reference
	$filter_start_date = $calendar_start;
	$filter_end_date = $calendar_end;
	
	// Expand the query range significantly to capture events that start before/after but overlap
	// We need to include events that might start years before but end during our range
	// or start during our range but end years after
	$requested_start = strtotime($calendar_start);
	$requested_end = strtotime($calendar_end);
	
	// Get the first day of the requested start month for consistent calculations
	$requested_month_start = strtotime(gmdate("Y-m-01", $requested_start));
	
	// Calculate start: 1 year before the requested start (to catch long events)
	$query_start = gmdate("Y-m-01", strtotime("-12 months", $requested_month_start));
	
	// Calculate end: 1 year after the requested end (to catch long events)
	$query_end_month = gmdate("Y-m-01", strtotime("+12 months", $requested_end));
	$query_end = gmdate("Y-m-t", strtotime($query_end_month));
	
	$default_start_date = $query_start . " 00:00:00";
	$default_end_date = $query_end . " 23:59:59";
	
	// For AJAX requests (when calendar dates are provided), always load wide range
	// without applying limit_event restrictions to allow smooth navigation between months
	// limit_event restrictions are only applied on initial PHP page load below
	// The meta_query will handle the actual overlap filtering
} else {
	// Initial PHP load: Load 6 months before and 6 months after current month
	$current_month_start = gmdate("Y-m-01");
	$start_6_months_ago = gmdate("Y-m-01", strtotime("-6 months", strtotime($current_month_start)));
	$end_6_months_later = gmdate("Y-m-t", strtotime("+6 months", strtotime($current_month_start)));
	
	$default_start_date = $start_6_months_ago . " 00:00:00";
	$default_end_date = $end_6_months_later . " 23:59:59";
	
	// If limit_event is enabled, apply those limits to the date range
	if ($limit_event == "on") {
		$limit_start = gmdate("Y-m-d H:i:s", strtotime("first day of this month-" . $event_start_date . " month"));
		$limit_end = gmdate('Y-m-d H:i:s', strtotime($get_start_dateEvent . ' +1 month'));
		
		// Use the more restrictive date range (intersection of 6-month range and limit range)
		if (strtotime($limit_start) > strtotime($default_start_date)) {
			$default_start_date = $limit_start;
		}
		if (strtotime($limit_end) < strtotime($default_end_date)) {
			$default_end_date = $limit_end;
		}
	}
}

$calendar_query_cap = (int) apply_filters( 'decm_event_calendar_max_query_results', 300 );
if ( $calendar_query_cap < 50 ) {
	$calendar_query_cap = 50;
}
$args = array(  
	'posts_per_page' => $calendar_query_cap,
	'tax_query'=> $event_tax, //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	'included_categories' =>$categslug=="" && $event_selection=="show_dynamic_content"?$categories:$categslug,
	'hide_subsequent_recurrences'=>$show_recurring_event=="on"?false:true,
//	'post__not_in'		=>$show_postponed_canceled_event=='off'?$filter_event_status:($show_virtual_event=='off'?$filter_event_status:($show_virtual_event=='off'?$filter_event_status:"")),
    'post__in'=>$event_selection=="custom_event"&&$included_series_check!=""?$decm_series_update:"",	
    'post__not_in'		=> $show_postponed_canceled_event=='off'?$filter_event_status:($show_virtual_event=='off' &&  $show_hybrid_event=='off'?$filter_event_status:$filter_event_status), //phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
	 //'organizer'=>$atts['included_organizer_check']!=""?$atts['included_organizer']:"",
	//  'venue'=>$atts['included_venue_check']==""?"":$atts['included_venue'],
	  'organizer'=>$event_selection=="show_dynamic_content" &&tribe_has_organizer(get_the_id())==true&& $organizer_id!=""?$organizer_id:(($event_selection=='custom_event' && $included_organizer_check !="")?$included_organizer:""),
	  'venue'=>$event_selection=="show_dynamic_content" &&tribe_has_venue(get_the_id())==true&& $venue_id!=""?$venue_id:(($event_selection=='custom_event' && $included_venue_check !="")?$included_venue:""),
	  //  'venue'=>$show_dynamic_content=="on" && $venue_id!=""?$venue_id:"",
	// 'venue'=>$venue_id,
	 // 'eventDisplay' => 'list',
	// 'ends_after' => 'now',
	//  'end_date'  =>  strstr($calendar_end, 'T', true),
	// 'lazyFatcheing'=>true,
	//'meta_query' => array($atts['meta_date'] ),
);
// Only use start_date/end_date for initial PHP load (not for AJAX requests)
// For AJAX requests with calendar dates, we rely on meta_query for proper overlap filtering
// This ensures long-running events are included even if they start outside the date range
if (empty($calendar_start)) {
	$args['start_date'] = $default_start_date;
	$args['end_date'] = $default_end_date;
}

if($event_selection=="featured_events"){
	$args['featured']="true";
}
else{}

// Build meta_query array for date filtering
$meta_query_items = array();

// Add hide_past_event filter if enabled.
// This should apply to both initial load and AJAX requests; otherwise the builder
// (which always sends calendar_start/calendar_end) will never hide past events.
if ( $hide_past_event === 'on' ) {
	$meta_query_items[] = $meta_date[0]; // Extract the actual query array from meta_date
}

// Add explicit date range filtering for calendar view to include multi-day events
// Events should be included if they overlap with the requested date range
// This ensures long-running events (e.g., start 2025, end 2026) are included
if (!empty($calendar_start) && !empty($calendar_end)) {
	// Convert calendar dates to datetime format for comparison
	$range_start = $calendar_start . ' 00:00:00';
	$range_end = $calendar_end . ' 23:59:59';
	
	// Event overlaps if: EventEndDate >= range_start AND EventStartDate <= range_end
	// This captures events that start before, during, or after the range but overlap it
	$meta_query_items[] = array(
		'relation' => 'AND',
		array(
			'key'     => '_EventEndDate',
			'value'   => $range_start,
			'compare' => '>=',
			'type'    => 'DATETIME'
		),
		array(
			'key'     => '_EventStartDate',
			'value'   => $range_end,
			'compare' => '<=',
			'type'    => 'DATETIME'
		),
	);
}

// Set meta_query if we have any items
if (!empty($meta_query_items)) {
	$args['meta_query'] = array();
	if (count($meta_query_items) > 1) {
		$args['meta_query']['relation'] = 'AND';
	}
	foreach ($meta_query_items as $item) {
		$args['meta_query'][] = $item;
	}
}

$events=tribe_get_events($args);


//calendar start=30-7-2021 and event start date 10-8-2021
// calendar end 4-7-2021 and event end date 6-8-2021
// Loop through the events, displaying the title and content for each
//print_r($show_icon_label);
// $janii=get_divi_event_calendar_paramenter();
//print_r($janii['show_icon_label']);

// Note: We load a wider date range (6 months before/after) in the database query above
// This preloads events for adjacent months. FullCalendar will automatically filter
// events to show only those in the visible date range, while caching the rest for instant navigation

$decm_image_class_phone=""; 
$decm_image_class_tablet="";
$decm_image_class="";
if ($show_image == "on") {}
if (($show_image_tablet == "off" || ($show_image_tablet == "" && $show_image == "off"))){
$decm_image_class_tablet="decm_image_class_tablet";
}
if (($show_image_phone == "off" || ($show_image_phone == "" && $show_image == "off"))) {
	$decm_image_class_phone="decm_image_class_phone";
}
$show_colon= $show_colon=="on"?":":"";

$stack_event_d = ( $stack_event_d === 'on' ) ? 'on' : 'off';
$show_preposition = ( $show_preposition_dividr === 'on' );
// Labels/icons only apply when event details are stacked (Feed/Carousel parity).
if ( $stack_event_d !== 'on' ) {
	$show_icon_label  = 'none';
	$stack_label_icon = 'off';
}
$stacked_class = ( $stack_event_d === 'on' && $stack_label_icon === 'on' ) ? ' stacked' : '';
$inline_class  = ( $stack_event_d === 'on' ) ? '' : ' decm-details-inline';
$prep_at       = $show_preposition ? ' <em>' . esc_html__( 'at', 'decm-divi-event-calendar-module' ) . '</em> ' : '';
$prep_in       = $show_preposition ? ' <em>' . esc_html__( 'in', 'decm-divi-event-calendar-module' ) . '</em> ' : '';
$prep_at_time  = $show_preposition ? ' @ ' : ' ';
$prep_pipe     = $show_preposition ? ' | ' : '';
$icon_venue    = ( $show_icon_label === 'label_icon' || $show_icon_label === 'icon' ) ? '<span class="ecs-icon venue-decm-icon"></span>' : '';
$icon_organizer = ( $show_icon_label === 'label_icon' || $show_icon_label === 'icon' ) ? '<span class="ecs-icon organizer-decm-icon"></span>' : '';
$icon_price    = ( $show_icon_label === 'label_icon' || $show_icon_label === 'icon' ) ? '<span class="ecs-icon price-decm-icon"></span>' : '';

$showicon_series = ($show_icon_label==="label_icon" || $show_icon_label==="icon") && $event_series_name == "on" ? 'diem-events-series-relationship-single-marker__icon':"";
$showlabel_series = ($show_icon_label==="label_icon" || $show_icon_label ==="label") && $event_series_name == "on" ? '<span class=decm-detail-label-calendar>'.$series_custom_label.$show_colon."</span>":"";
$showicon_organizer= ($show_icon_label==="label_icon" || $show_icon_label==="icon") && $organizer=="on"?"organizer-decm-icon":"";
$showlabel_organizer = ($show_icon_label==="label_icon" || $show_icon_label ==="label")&& $organizer=="on" ?'<span class=decm-detail-label-calendar>'.$organizer_custom_label.$show_colon." </span>":"";
$showicon_venue= ($show_icon_label==="label_icon" || $show_icon_label==="icon")&&$venue=="on" ?"venue-decm-icon":"";
$showlabel_venue = ($show_icon_label==="label_icon" || $show_icon_label ==="label")&&$venue=="on" ?'<span class=decm-detail-label-calendar>'.$venue_custom_label.$show_colon." </span>":"";
$showicon_location= ($show_icon_label==="label_icon" || $show_icon_label==="icon") ?"event-location-decm-icon":"";
$showlabel_location = ($show_icon_label==="label_icon" || $show_icon_label ==="label") ?'<span class=decm-detail-label-calendar>'.$location_custom_label.$show_colon." </span>":"";
$showicon_category= ($show_icon_label==="label_icon" || $show_icon_label==="icon") ?"categories-decm-icon":"";
$showlabel_category = ($show_icon_label==="label_icon" || $show_icon_label ==="label") ?'<span class=decm-detail-label-calendar>'.$category_custom_label.$show_colon." </span>":"";
$showicon_tag= ($show_icon_label==="label_icon" || $show_icon_label==="icon") ?"categories-decm-icon":"";
$showlabel_tag = ($show_icon_label==="label_icon" || $show_icon_label ==="label") ?'<span class=decm-detail-label-calendar>'.$tag_custom_label.$show_colon." </span>":"";
$showicon_price= ($show_icon_label==="label_icon" || $show_icon_label==="icon")  ?"price-decm-icon":"";
$showlabel_price = ($show_icon_label==="label_icon" || $show_icon_label==="label") ?'<span class=ecs-detail-label>'.$price_custom_label.$show_colon." </span>":"";
$showlabel_rsvp = ($show_icon_label==="label_icon" || $show_icon_label==="label") ?'<span class=ecs-detail-label>'.$rsvp_custom_label.$show_colon." </span>":"";
$dec_country_comma=$country_comma == "on" && $location == "on"?", ":" ";
$dec_locality_comma=$locality_comma == "on" && $location == "on"?", ":" ";
$dec_postal_code_comma=$postal_comma == "on" && $location == "on"?", ":" ";
$dec_street_comma=$street_comma == "on" && $location == "on"?", ":" ";
$dec_state_comma=$state_comma == "on" && $location == "on"?", ":" ";
$showicon_ticket= ($show_icon_label==="label_icon" || $show_icon_label==="icon")  ?"price-decm-icon":"";
$showicon_rsvp = ($show_icon_label==="label_icon" || $show_icon_label==="icon")  ?"price-decm-icon":"";
$showlabel_ticket = ($show_icon_label==="label_icon" || $show_icon_label==="label") ?'<span class=ecs-detail-label>'.$ticket_custom_label.$show_colon." </span>":"";

foreach ( $events as $event ) {
	$e = array();
	$category_names = array();
	$category_list = get_the_terms( $event->ID, 'tribe_events_cat' );
	if ( is_array( $category_list ) ) {
		foreach ( (array) $category_list as $category ) {
			/**
			 * Show Categories of every events
			 *
			 * @author bojana
			 */
			$categories_link =$show_tooltip_category=="on"? $enable_category_link=="on" ?'<a href="'.esc_url(get_category_link( $category->term_id )).'" target="'.esc_attr($custom_category_link_target).'" >'.esc_html($category->name).'</a>' : esc_html($category->name):"";
			$category_names[] = $categories_link;
		}
	}


	$tag_names = array();
	$tag_slugs = array();
    $tag_list =  get_the_terms( $event->ID, 'post_tag' );
			//	$featured_class = ( get_post_meta( $event_post->ID , '_tribe_featured', true ) ? ' ecs-featured-event ' : '' );
				//print_r($featured_class);
	if ( is_array( $tag_list ) ) {
					foreach ( (array) $tag_list as $tag ) {
						$tag_slugs[] = ' ' . $tag->slug . '_ecs_tag';
						/**
						 * Show Categories of every events
						 *
						 * @author bojana
						 */

						$tag_term_link = get_term_link( $tag->term_id );
						$tag_term_link = is_wp_error( $tag_term_link ) ? '' : $tag_term_link;
						$tag_enable_link = $enable_tag_links == 'on' ? '<a href="'.esc_url( $tag_term_link ).'" target="'.esc_attr($custom_tag_link_target).'" >'.esc_html($tag->name).'</a>' : '<span>'.esc_html($tag->name).'</span>';
						$tag_names[] = '<span class= "decm_tag ecs_tag_'.esc_attr($tag->slug).'" >'.$tag_enable_link.'</span>';
					}
    }

  $link = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_event_website_link($event->ID) ?? '', $result);
  $result=tribe_get_event_website_link($event->ID)!=null?$result['href'][0]:tribe_get_event_link($event->ID);
 // print_r(($single_event_page_link=="default"?tribe_get_event_link($event->ID):$custom_event_link_url=="")?tribe_get_event_link($event->ID):$single_event_page_link=="redirect_link"?$result: $custom_event_link_url);
//print_r(tribe_get_event_categories( $event->ID, array('echo' => '','before' => '','sep'=> ', ','after'=> '','label'=> '','label_before' => '','label_after' => '','wrap_before' => '<div class ="event_category_style">','wrap_after' => '</div>',) ));
$organizers = tribe_get_organizer_ids($event->ID);
$orgName = array();
foreach ($organizers as $key => $organizerId) {
	$link_organizer = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_organizer_link($organizerId) ?? '', $result_organizer);
	$result_organizer =  isset($result_organizer['href'][0]) ? sanitize_text_field( wp_unslash($result_organizer['href'][0]) ) : sanitize_text_field( wp_unslash("") );
  $orgName[$key] = $enable_organizer_link=="on"
	? '<a href="'.esc_url( $result_organizer ).'" target="'.esc_attr( $custom_organizer_link_target ).'">'.esc_html( tribe_get_organizer( $organizerId ) ).'</a>'
	: esc_html( tribe_get_organizer( $organizerId ) );
} 

$orgNames	= implode(', ', $orgName); 
// print_r($orgNames);

		$url = $event->guid;	
		preg_match("/&?p=([^&]+)/", $url, $matches);
		//  $series_id = $matches[1]; 
		if(!empty($matches[1])){
			$series_id = $matches[1]; 
		}else{
			$series_id = $event->ID;
		}

		if( function_exists("tec_event_series") && !empty(tec_event_series(  $series_id ))) {
				$enable_series_links = $enable_series_link == 'on' ? '<a href="'.esc_url(tec_event_series( $series_id )->guid).'" class="diec-events-series-relationship-single-marker__title tribe-common-cta--alt" target="'.esc_attr($custom_series_link_target).'"><span class="diec_series_marker__title">'.esc_html(tec_event_series( $series_id )->post_title).'</span></a>': '<span class="diec_series_marker__title">'.esc_html(tec_event_series( $series_id )->post_title).'</span>';
			$e['show_calendar_series_name'] = $event_series_name =='on'? '<div class="tooltip_event_series'.$stacked_class.'"><span class="'.$showicon_series.'"><span class="decm_series_name">'.$showlabel_series." ".$enable_series_links.'</span></span></div>':"";
			
		 }else{
			$e['show_calendar_series_name'] = "";
		}
$event_virtual_type = esc_html(tribe_get_event_meta($event->ID, '_tribe_virtual_events_type', true));
$e['custom_event_link_url']=$single_event_page_link=="default" || ($single_event_page_link=="replace_link" &&$custom_event_link_url=="")?tribe_get_event_link($event->ID):(($single_event_page_link=="redirect_link")?$result: $custom_event_link_url);
$e["category_data"] = get_the_terms($event->ID,'tribe_events_cat');
if ( function_exists( 'decm_event_calendar_get_event_category_style' ) ) {
	$e = array_merge( $e, decm_event_calendar_get_event_category_style( $event->ID, $e['category_data'] ) );
}
$e['event_virtual'] = $event_virtual_type === "virtual" ? '<div class="ecs_event_type_virtual">
        <svg class="tribe-common-c-svgicon tribe-common-c-svgicon--virtual tribe-events-virtual-virtual-event__icon-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 26 16" style="font-size: 5px !important;margin: 0px !important;width: 24px;height: 12px;">
            <g fill-rule="evenodd" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" transform="translate(1 1)">
                <path d="M18 10.7333333c2.16-2.09999997 2.16-5.44444441 0-7.46666663M21.12 13.7666667c3.84-3.7333334 3.84-9.80000003 0-13.53333337M6 10.7333333C3.84 8.63333333 3.84 5.28888889 6 3.26666667M2.88 13.7666667C-.96 10.0333333-.96 3.96666667 2.88.23333333" class="tribe-common-c-svgicon__svg-stroke"></path>
                <ellipse cx="12" cy="7" rx="2.4" ry="2.33333333" class="tribe-common-c-svgicon__svg-stroke"></ellipse>
            </g>
        </svg>
        <span class="ecs_event_type_'.esc_attr($event_virtual_type).'" style="display:inline;font-size:15px">'.esc_html__('Virtual Event', 'decm-divi-event-calendar-module').'</span>
    </div>'
    : "";
$e['event_hybrid'] = $event_virtual_type === "hybrid"?'
<div class="ecs_event_type_hybrid"><svg class="tribe-common-c-svgicon tribe-common-c-svgicon--hybrid tribe-events-virtual-hybrid-event__icon-svg" viewBox="0 0 15 13" fill="none" style="width: 24px;height: 12px;" xmlns="http://www.w3.org/2000/svg">
<circle cx="3.661" cy="9.515" r="2.121" transform="rotate(-45 3.661 9.515)" stroke="#0F0F30" stroke-width="1.103"></circle><circle cx="7.54" cy="3.515" r="2.121" transform="rotate(-45 7.54 3.515)" stroke="#0F0F30" stroke-width="1.103"></circle>
<path d="M4.54 7.929l1.964-2.828" stroke="#0F0F30"></path><circle r="2.121" transform="scale(-1 1) rotate(-45 5.769 18.558)" stroke="#0F0F30" stroke-width="1.103"></circle>
<path d="M10.554 7.929L8.59 5.1" stroke="#0F0F30"></path></svg> <span  class="ecs_event_type_'.esc_attr($event_virtual_type).'" style="display:inline;font-size:15px">'.__('Hybrid Event','decm-divi-event-calendar-module').' </span></div>':"";

 // $e["tooltip_category"]=$show_tooltip_category=="on"?$enable_category_link=="on"?tribe_get_event_categories( $event->ID, array('echo' => '','before' => '','sep'=> ', ','after'=> '','label'=> '','label_before' => '','label_after' => '','wrap_before' => '<div class ="event_category_style">','wrap_after' => '</div>',) ):'<div class ="event_category_style">'.$category->name.' </div>':"";
  $cats_comma_hide = $hide_comma_cat == 'off' ? implode(", ", $category_names): implode(" ", $category_names);
  $e["tooltip_category"]= $show_tooltip_category=="on" && $category_names!=null?'<div class ="event_category_style '.$showicon_category.$stacked_class.'">'.$prep_pipe.$showlabel_category.'<span>'.$cats_comma_hide.'</span></div>':"";
//   $e['joshi']= implode(", ", $category_names)

  $tags_comma_hide = $hide_comma_tag == 'off' ? implode(", ", $tag_names): implode(" ", $tag_names);
  $e["show_tag"] = $show_tag=="on" && $tag_names!=null?'<div class ="event_category_style '.$showicon_tag.$stacked_class.'">'.$prep_pipe.$showlabel_tag.'<span>'.$tags_comma_hide.'</span></div>':"";
  $e['view_more_button']='<p class="ecs-showdetail et_pb_button_wrapper "><a class="'.esc_attr($button_classes." ".$module_class).' " href="' .esc_url($e['custom_event_link_url']). '" rel="bookmark" target="'.esc_attr($custom_event_link_target).'" data-icon="'.esc_attr($custom_icon).'" data-icon-tablet="'.esc_attr($custom_icon_tablet).'" data-icon-phone="'.esc_attr($custom_icon_phone).'">' . esc_html($view_more_text).'</a></p>';
  $e['custom_website_link_text']=$custom_website_link_text==""?__("View Events Website",'decm-divi-event-calendar-module'):$custom_website_link_text;
//   $e["title"]='<a class="'.$disable_event_calendar_title_link.'" href="'.$e['custom_event_link_url'].'" target="'.$custom_event_link_target.'">'.$event->post_title .'</a>';
//   $e["tooltip_title"]=$show_title=="on"?'<div class="event_title_style '.$disable_event_title_link.'"><h3 class="title_text"> <a calss="'.$disable_event_title_link.'" href="' . $e['custom_event_link_url'].'" target="'.$custom_event_link_target.'">'.$event->post_title.'</a></h3></div>':"";

$limit_event = $limit_event_title_length == 'on'  ? wp_html_excerpt($event->post_title, $event_title_length, ' ...' ) : $event->post_title;
 
$e["title"]='<a class="'.esc_attr($disable_event_calendar_title_link).'" href="'.esc_url($e['custom_event_link_url']).'" target="'.esc_attr($custom_event_link_target).'">'.esc_html( apply_filters('tribe_get_event_cm_title',$limit_event,$event) ).'</a>';
$e["show_time_zone_on_calendar"] = $show_time_zone_on_calendar=="on" ? $show_time_zone_abb_on_calender == "off" ? " ".Tribe__Events__Timezones::get_event_timezone_string($event->ID ):" ".Tribe__Events__Timezones::get_event_timezone_abbr( $event->ID ):" ";
  
//   $e["show_rsvp"] = ( tribe_events_has_tickets($event->ID))  ? '<a style="text-decoration: underline; color: #2EA3F2; font-size: 14px;" href="'. tribe_get_event_link($event->ID).'#rsvp-now">RSVP</a>' : ""; 
// if ( is_plugin_active( 'event-tickets/event-tickets.php' ) ) {
// 	$e["show_rsvp"] = ($show_rsvp =="on" && tribe_events_has_tickets($event->ID))  ? '<a style="text-decoration: underline; color: #2EA3F2; font-size: 14px;" href="'. tribe_get_event_link($event->ID).'#rsvp-now">RSVP</a>' : "";
// }else{
// 	$e["show_rsvp"] = "";
// }	
 
  $e["show_event_venue"]=$show_event_venue=="on"? tribe_get_venue($event->ID) : " ";
  $e["event_venue_C"]=tribe_get_venue($event->ID);
 
  $e["tooltip_title"]=$show_title=="on"?'<div class="event_title_style '.esc_attr($disable_event_title_link).'"><h3 class="title_text"> <a class="'.esc_attr($disable_event_title_link).'" href="' .esc_url($e['custom_event_link_url']).'" target="'.esc_attr($custom_event_link_target).'">'.esc_html( apply_filters('tribe_get_event_cm_title',$event->post_title,$event) ).'</a></h3></div>':"";
  // Pass the occurrence object (not $event->ID) so TEC 6 recurring rows keep their own dates.
  $start_ymd    = tribe_get_start_date( $event, false, 'Y-m-d' );
  $end_ymd      = tribe_get_end_date( $event, false, 'Y-m-d' );
  $start_t      = tribe_get_start_time( $event, 'H:i' );
  $end_t        = tribe_get_end_time( $event, 'H:i' );
  $start_t      = is_string( $start_t ) ? trim( $start_t ) : '';
  $end_t        = is_string( $end_t ) ? trim( $end_t ) : '';
  $is_all_day   = tribe_event_is_all_day( $event );
  $e['ID']      = (int) $event->ID;
  $e['id']      = decm_calendar_fc_event_id( $event, $start_ymd, $start_t );
  // Timed inclusive range so the last calendar day stays filled (matches React).
  // FullCalendar `allDay` treats date-only `end` as exclusive.
  $e['allDay']  = false;
  if ( $is_all_day ) {
		$e['start'] = $start_ymd . 'T' . ( $start_t !== '' ? $start_t : '00:00' );
		$e['end']   = $end_ymd . 'T' . ( $end_t !== '' ? $end_t : '23:59' );
  } else {
		$e['start'] = ( $start_t !== '' ) ? ( $start_ymd . 'T' . $start_t ) : $start_ymd;
		$e['end']   = ( $end_t !== '' ) ? ( $end_ymd . 'T' . $end_t ) : $end_ymd;
  }
  $e['is_all_day'] = $is_all_day;
  $e['dateTimeSeparator']=tribe_get_option( 'dateTimeSeparator', ' @ ' );
  $e['timeRangeSeparator']=(tribe_get_start_date($event->ID,null,get_option( 'date_format' ))!= tribe_get_end_date($event->ID,null,get_option( 'date_format' )))&&$show_date!="off" ?tribe_get_option( 'timeRangeSeparator', ' - ' ):"";
  $e['timeRangeSeparatorEnd']=$show_end_time==="on" &&(tribe_get_start_time( $event->ID,"H:i")!=tribe_get_end_time( $event->ID,"H:i"))?tribe_get_option( 'timeRangeSeparator', '-' ):"";
  $e['allDayEvent']=__('All Day Event','decm-divi-event-calendar-module');
  $e['all_day_text']=__('All Day Event','decm-divi-event-calendar-module'); // snake_case key read by loadmore.js event.all_day_text
  $e['calallday']=__('All Day Event','decm-divi-event-calendar-module');

  if(tribe_get_event_meta($event->ID,'_tribe_events_status', true) == 'postponed'){
	$e['event_stutus_tag']=tribe_get_event_meta($event->ID,'_tribe_events_status', true)?'<span  class="ecs_event_status_'.esc_attr(tribe_get_event_meta($event->ID,'_tribe_events_status', true)).'" style="display:inline">'.__('postponed','decm-divi-event-calendar-module').' </span>':"";
  }

  elseif(tribe_get_event_meta($event->ID,'_tribe_events_status', true) == 'canceled'){
	  $e['event_stutus_tag']=tribe_get_event_meta($event->ID,'_tribe_events_status', true)?'<span  class="ecs_event_status_'.esc_attr(tribe_get_event_meta($event->ID,'_tribe_events_status', true)).'" style="display:inline">'.__('canceled','decm-divi-event-calendar-module').' </span>':"";
  }
  else{
	$e['event_stutus_tag']="";
  }
 // $e['event_stutus_tag']=tribe_get_event_meta($event->ID,'_tribe_events_status', true)?'<span  class="ecs_event_status_'.tribe_get_event_meta($event->ID,'_tribe_events_status', true).'" style="display:inline">'.tribe_get_event_meta($event->ID,'_tribe_events_status', true).' </span>':"";
  $e['link_venue'] = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_venue_link($event->ID) ?? '', $result_venue);
  $e['result_venue'] =  isset($result_venue['href'][0]) ? sanitize_text_field( wp_unslash($result_venue['href'][0]) ) : sanitize_text_field( wp_unslash("") );
	$e["venue"]=$venue=="on" && tribe_get_venue($event->ID)!=null
		? $enable_venue_link=="on"
			? '<div class="event_venue_style'.$stacked_class.'">'.$icon_venue.$showlabel_venue.$prep_at.'<span> <a href="'.esc_url($e['result_venue']).'" target="'.esc_attr($custom_venue_link_target).'">'.esc_html(tribe_get_venue($event->ID)).'</a> </span></div>'
			: '<div class="event_venue_style'.$stacked_class.'">'.$icon_venue.$showlabel_venue.$prep_at.'<span> '.esc_html(tribe_get_venue($event->ID)).' </span></div>'
		: "";
  $e["street"]=$street=="on"&& $location=="on" && tribe_get_address($event->ID)!=null?esc_html(tribe_get_address($event->ID)).$dec_street_comma:"";
  $e["locality"]=$locality=="on"&& $location=="on" && tribe_get_city($event->ID)!=null?" ".esc_html(tribe_get_city($event->ID)).$dec_locality_comma:""; 
  $e["state"]=$state=="on"&& $location=="on" && tribe_get_province($event->ID)!=null?esc_html(tribe_get_province($event->ID)).$dec_state_comma:(($state=="on" && $location == "on" &&tribe_get_region($event->ID)!=null)?esc_html(tribe_get_region($event->ID)).$dec_state_comma:"");
 
  //$e["state"]=$atts['show_tooltip_state']=="on" && $atts['show_tooltip_location']=="on" &&tribe_get_province($event_post->ID)!=null?tribe_get_province($event_post->ID).$dec_state_comma:(($atts['show_tooltip_state']=="on" && $atts['show_tooltip_location'] == "on" &&tribe_get_region($event_post)!=null)?tribe_get_region($event_post).$dec_state_comma:""); 
  
  $e["postal"]=$show_postal_code_before_locality=='off'&&$postal=="on"&& $location=="on" && tribe_get_zip($event->ID)!=null?esc_html(tribe_get_zip($event->ID)).$dec_postal_code_comma:""; 
  $e["postal_before"]=$show_postal_code_before_locality=='on'&&$postal=="on"&& $location=="on" && tribe_get_zip($event->ID)!=null?esc_html(tribe_get_zip($event->ID)).$dec_postal_code_comma:""; 
  $e["country"]=$country=="on" && $location=="on" && tribe_get_country($event->ID)!=null?esc_html(tribe_get_country($event->ID)).$dec_country_comma:""; 
  $e['showicon_location']= ($show_icon_label==="label_icon" || $show_icon_label==="icon")&&tribe_get_address($event->ID)!=null && $location=="on"?"event-location-decm-icon":"";
  $e['showlabel_location'] = ($show_icon_label==="label_icon" || $show_icon_label ==="label") &&tribe_get_address($event->ID)!=null && $location=="on"?'<span class=decm-detail-label-calendar>'.$location_custom_label.$show_colon." </span>":"";
	$e["organizer"]=$organizer=="on" && tribe_get_organizer_link($event->ID)!=null
		? '<div class="event_organizer_style'.$stacked_class.'">'.$icon_organizer.$showlabel_organizer.'<span>'. $orgNames.'</span></div>'
		: "";
 //$e['gg'] = tribe_get_organizer_link($event->ID);
  $e["event_start_date"] = tribe_get_start_date( $event->ID,null,get_option('date_format'));
  $e['event_end_date'] = tribe_get_start_date( $event->ID, null, get_option( 'date_format' ) ) !== tribe_get_end_date( $event->ID, null, get_option( 'date_format' ) )
		? tribe_get_end_date( $event->ID, null, get_option( 'date_format' ) )
		: '';
//   $e["post_event_excerpt"] =$show_excerpt=="on"?'<div class="event_excerpt_style"><span>'.$event->post_excerpt.'</span></div>':"";
$e["post_event_excerpt"] = ($show_excerpt == "on" && !empty($event->post_excerpt)) ? '<div class="event_excerpt_style"><span>' . esc_html( $event->post_excerpt ) . '</span></div>' : "";
 
$e["event_start_time"] = tribe_get_start_time( $event->ID, $event_time_format ) ?: '';
  $e["event_end_time"] = tribe_get_start_time( $event->ID, get_option( 'time_format' ) ) != tribe_get_end_time( $event->ID, get_option( 'time_format' ) ) ? esc_html( tribe_get_end_time( $event->ID, $event_time_format ) ) : '';
  $e['featured_class'] = ( get_post_meta( $event->ID , '_tribe_featured', true ) ? ' decm-featured-event ' : '' );
  $e['tooltip_website_url']=$show_tooltip_weburl=="on" && tribe_get_event_website_link($event->ID)!=null?($website_link=='custom_text' || $website_link=='default_text') ?'<a href="'.esc_url($result).'" target="'.esc_attr($custom_website_link_target).'">'.esc_attr($e['custom_website_link_text']).'</a>':'<a href="'.esc_url($result).'" target="'.esc_attr($custom_website_link_target).'">'.esc_url(tribe_get_event_website_url($event->ID)).'</a>':"";
  //$atts['website_link']=='custom_text'?'<a href="'.tribe_get_event_meta($event->ID, '_EventURL', true ).'" target="'.$custom_website_link_target.'">'.$custom_website_link_text.'</a>':tribe_get_event_website_link($event_post); 
  $e['showicon_weburl']= ($show_icon_label==="label_icon" || $show_icon_label==="icon") && $e['tooltip_website_url']!=""?"weburl-decm-icon":"";
  $e['showlabel_weburl'] = ($show_icon_label==="label_icon" || $show_icon_label ==="label") && $e['tooltip_website_url']!=""?'<span class=decm-detail-label-calendar>'.$website_custom_label.$show_colon." </span>":"";
  if(tribe_get_start_date( $event->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event->ID,get_option( 'time_format' ))!= tribe_get_end_time($event->ID,get_option( 'time_format' )))
  { 
  $e["start_date"]=$show_date=="on"?$dateformat == ""? tribe_get_start_date( $event->ID,null,get_option('date_format')):tribe_get_start_date( $event->ID,null,$dateformat):"";
  
  // For all-day events: only show end_date if dates are different (multi-day event)
  // For regular events: show end_date if dates are different
  $is_all_day = tribe_event_is_all_day($event->ID);
  $start_date_formatted = tribe_get_start_date($event->ID, false, 'Y-m-d');
  $end_date_formatted = tribe_get_end_date($event->ID, false, 'Y-m-d');
  $dates_are_same = ($start_date_formatted === $end_date_formatted);
  
  // Only hide end_date if it's all-day AND dates are the same (single day event)
  $show_end_date = !($is_all_day && $dates_are_same);
  $e["end_date"]= ($show_date=="on" && $show_end_date) ? ($dateformat == ""? tribe_get_end_date( $event->ID,null,get_option('date_format')):tribe_get_end_date( $event->ID,null,$dateformat)) : "";
  $e["start_time"]=!tribe_event_is_all_day($event->ID)?($show_time=="on"?$timeformat == ""?" ".esc_html(tribe_get_start_time( $event->ID,get_option('time_format'))) :" ".esc_html(tribe_get_start_time($event->ID,$timeformat)):""):"";
  $e["end_time"]=!tribe_event_is_all_day($event->ID)?($show_time=="on"&& $show_end_time=="on"?$timeformat == ""?" ".esc_html(tribe_get_end_time( $event->ID,get_option('time_format'))):" ".esc_html(tribe_get_end_time($event->ID,$timeformat)):""):__('All Day Event','decm-divi-event-calendar-module') ;
  $e["time_zone"]=!empty($timezone == 'off')|| tribe_event_is_all_day($event->ID)?"":(($timezone_abb == 'off')?Tribe__Events__Timezones::get_event_timezone_string($event->ID ):Tribe__Events__Timezones::get_event_timezone_abbr($event->ID )); //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification
 
}
  if(tribe_get_start_date( $event->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event->ID,get_option( 'time_format' ))== tribe_get_end_time($event->ID,get_option( 'time_format' )))
  {
	$e["start_date"]=$show_date=="on"?$dateformat == ""? tribe_get_start_date( $event->ID,null,get_option('date_format')):tribe_get_start_date( $event->ID,null,$dateformat):"";
	$e["end_date"]= "";
	$e["start_time"]= "";
	$e["end_time"]=!tribe_event_is_all_day($event->ID)?($show_time=="on" && $show_end_time=="on"?$timeformat == ""?" ".esc_html(tribe_get_end_time( $event->ID,get_option('time_format'))):" ".esc_html(tribe_get_end_time($event->ID,$timeformat)):""):__('All Day Event','decm-divi-event-calendar-module');
	$e["time_zone"]=!empty($timezone == 'off')|| tribe_event_is_all_day($event->ID)?"":(($timezone_abb == 'off')?Tribe__Events__Timezones::get_event_timezone_string($event->ID ):Tribe__Events__Timezones::get_event_timezone_abbr($event->ID )); //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification
  }
  if(tribe_get_start_date( $event->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event->ID,get_option( 'time_format' ))!= tribe_get_end_time($event->ID,get_option( 'time_format' )))
{
	$e["start_date"]=$show_date=="on"?$dateformat == ""? tribe_get_start_date( $event->ID,null,get_option('date_format')):tribe_get_start_date( $event->ID,null,$dateformat):"";
	$e["end_date"]= "";
	$e["start_time"]=!tribe_event_is_all_day($event->ID)?($show_time=="on"? $timeformat == ""?" ".esc_html(tribe_get_start_time( $event->ID,get_option('time_format'))) :" ".esc_html(tribe_get_start_time($event->ID,$timeformat)):""):"";
	$e["end_time"]=!tribe_event_is_all_day($event->ID)?($show_time=="on" && $show_end_time=="on"?$timeformat == ""? esc_html(tribe_get_end_time( $event->ID,get_option('time_format'))):esc_html(tribe_get_end_time($event->ID,$timeformat)):""):__('All Day Event','decm-divi-event-calendar-module') ;
	$e["time_zone"]=!empty($timezone == 'off')|| tribe_event_is_all_day($event->ID)?"":Tribe__Events__Timezones::get_event_timezone_string($event->ID ); //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification
	}
	if(tribe_get_start_date( $event->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event->ID,get_option( 'time_format' ))== tribe_get_end_time($event->ID,get_option( 'time_format' )))
	{
		$e["start_date"]=$show_date=="on"?$dateformat == ""? tribe_get_start_date( $event->ID,null,get_option('date_format')):tribe_get_start_date( $event->ID,null,$dateformat):"";
		// For all-day events: only show end_date if dates are different (multi-day event)
		// For regular events: show end_date if dates are different
		$is_all_day = tribe_event_is_all_day($event->ID);
		$start_date_formatted = tribe_get_start_date($event->ID, false, 'Y-m-d');
		$end_date_formatted = tribe_get_end_date($event->ID, false, 'Y-m-d');
		$dates_are_same = ($start_date_formatted === $end_date_formatted);
		
		// Only hide end_date if it's all-day AND dates are the same (single day event)
		$show_end_date = !($is_all_day && $dates_are_same);
		$e["end_date"]= ($show_date=="on" && $show_end_date) ? ($dateformat == ""? tribe_get_end_date( $event->ID,null,get_option('date_format')):tribe_get_end_date( $event->ID,null,$dateformat)) : "";
		$e["start_time"]=!tribe_event_is_all_day($event->ID)?($show_time=="on"? $timeformat == ""?" ".esc_html(tribe_get_start_time( $event->ID,get_option('time_format'))) :" ".esc_html(tribe_get_start_time($event->ID,$timeformat)):""):"";
		$e["end_time"]=!tribe_event_is_all_day($event->ID)?($show_time=="on" && $show_end_time=="on"?$timeformat == ""?" ".esc_html(tribe_get_end_time( $event->ID,get_option('time_format'))):" ".esc_html(tribe_get_end_time($event->ID,$timeformat)):""):__('All Day Event','decm-divi-event-calendar-module') ;
		$e["time_zone"]=!empty($timezone == 'off')|| tribe_event_is_all_day($event->ID)?"":(($timezone_abb == 'off')?Tribe__Events__Timezones::get_event_timezone_string($event->ID ):Tribe__Events__Timezones::get_event_timezone_abbr($event->ID )); //phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification
		}
		$e['showicon_date']= ($show_icon_label==="label_icon" || $show_icon_label==="icon")&&$e["start_date"]!=""?" eventDate-decm-icon ":"";
		$e['showlabel_date'] = ($show_icon_label==="label_icon" || $show_icon_label ==="label")&&$e["start_date"]!="" ?'<span class=decm-detail-label-calendar>'.$date_custom_label.$show_colon." </span>":"";
		$e['showicon_time']= ($show_icon_label==="label_icon" || $show_icon_label==="icon")&&(tribe_get_start_time($event->ID)!=""||tribe_event_is_all_day($event->ID)) ?"eventTime-decm-icon":"";
		$e['showlabel_time'] = ($show_icon_label==="label_icon" || $show_icon_label ==="label")&&(tribe_get_start_time($event->ID)!=""||tribe_event_is_all_day($event->ID)) ?'<span class=decm-detail-label-calendar>'.$time_custom_label.$show_colon." </span>":"";
		
		$ticket__label = '';
		$event__price = '';
		$e["show_ticket"]= '';
		if (is_plugin_active('event-tickets/event-tickets.php')) {

			$get_event_link = tribe_get_event_link($event->ID);
			$event_link = $get_event_link . '#tribe-tickets__tickets-form';

			if (tribe_get_cost($event->ID, true) != null) {
				
				$Tickets_data = Tribe__Tickets__Tickets::get_ticket_counts($event->ID);
			
				if($Tickets_data['tickets']['available'] > 0){
					$available_tickets = $Tickets_data['tickets']['available'];
					$isPrice__free = tribe_get_cost($event->ID, true);
					$raw__price = explode('–', $isPrice__free);
					$priceArray = array_map('trim', $raw__price);
					$is__price_exists = array_key_exists(1, $priceArray);

					// print_r($is__price_exists);

					$is__price__onFirstIndex = array_key_exists(0, $priceArray);
				
					if ($is__price_exists) {
						$event__price = $priceArray[1];					
					}elseif($is__price__onFirstIndex){
						$event__price = $priceArray[0];
					}else {
						$event__price = "Free";					
					}
					
					if ($Tickets_data['tickets']['count'] > 0) {


						if ($available_tickets == 0) {
							$ticket__label =  __('- Sold Out', 'decm-divi-event-calendar-module');                            
						}else{
							if($available_tickets == -1) {
								$Place_left =  __('Unlimited', 'decm-divi-event-calendar-module');                                
							}elseif($available_tickets > 1 ){
								$Place_left  =	esc_html($available_tickets).' '.__('Places Left', 'decm-divi-event-calendar-module');
							 }else{
								 $Place_left  =	esc_html($available_tickets).' '.__('Place Left', 'decm-divi-event-calendar-module');
							 }
							
							 $Purchase_Now = $show_ticket_feed_respond == 'on' ? ' '.'<a href="' . esc_url($event_link) . '" class="price_link_ticket price_link_custom__a" >'.__('Purchase Now', 'decm-divi-event-calendar-module').'</a> '  : '';
							 $spaceRespond = $show_ticket_feed_respond == 'on' && $show_ticket_feed_left == 'on' ? ' - ' : ' ';	
							 $show_ticket_feed_lefts = $show_ticket_feed_left == 'on'  ? esc_html($Place_left) :'';
							 $ticket__label = $Purchase_Now.esc_html($spaceRespond) . ' ' . esc_html($show_ticket_feed_lefts);
						}
					}
	
						// $event_output .= apply_filters('decm_event_price_tag_start', '<span class=" '.$classShowDataOneLine.' ecs-price '.$showicon.'">', $atts, $event_post) .
						// 	apply_filters('decm_event_price', $showlabel . $stacklabel . " " . '<span class="decm_price">' . $event__price, $atts, $event_post, $excerptLength) .
						// 	' <span class="ticket-label ">'.$ticket__label.'</span>' .
						// 	apply_filters('decm_event_price_tag_end', '</span></span>', $atts, $event_post);
					
						$e["show_ticket"] = $show_tooltip_ticket=="on" ? 
						'<div class="event_price_style '.$showicon_ticket.$stacked_class.'">'.$showlabel_ticket.'<span>'. esc_html($event__price) . $ticket__label .'</span></div>':"";
				}	
			}else{
				$e["show_ticket"]= '';
			}
		}


	//	$e["currency"]=  $atts['show_tooltip_price']=="off" && tribe_get_cost($event->ID,null,false)!=null ?tribe_get_cost($event->ID,null,false)=="Free"?'<div class="event_price_style '.$showicon_price.'">'.$showlabel_price.'<span>'.tribe_get_cost($event->ID,null,false).'</span></div>':'<div class="event_price_style '.$showicon_price.'">'.$showlabel_price.'<span>'.tribe_get_cost($event->ID,true).'</span></div>':"Null";

  $available_rsvp = 0;
  $unlimited_rsvp = false;
  $rsvp__label = '';
  $respond_now_label ='';
  $e["show_rsvp"] = '';

  if (is_plugin_active('event-tickets/event-tickets.php')) {
	// $event_link = tribe_get_event_link($event->ID);

	$get_event_link = tribe_get_event_link($event->ID);
	$event_link = $get_event_link . '#rsvp-now';

	$rsvp_data = Tribe__Tickets__Tickets::get_ticket_counts($event->ID);

	if (isset($rsvp_data['rsvp'])) {
		$available_rsvp = isset($rsvp_data['rsvp']['stock']) ? $rsvp_data['rsvp']['stock'] : 0;
		$unlimited_rsvp = isset($rsvp_data['rsvp']['unlimited']) ? $rsvp_data['rsvp']['unlimited'] : false;
	}
	if (isset($rsvp_data['rsvp']['count']) && $rsvp_data['rsvp']['count'] > 0) {
		
		if ($available_rsvp == 0) {
			$rsvp__label =  __('Currently Full', 'decm-divi-event-calendar-module');                            
		} elseif ($available_rsvp == -1 && $unlimited_rsvp) {
			$rsvp__label =  __('Unlimited', 'decm-divi-event-calendar-module');                                
		} else {

			if($available_rsvp > 1 ){
			   $Place_left  =	esc_html($available_rsvp) . ' ' .__('Places Left', 'decm-divi-event-calendar-module');
			}else{
				$Place_left  =	esc_html($available_rsvp) . ' ' .__('Place Left', 'decm-divi-event-calendar-module');
			}
				
			$spaceRespond = $show_rsvp_feed_respond == 'on' && $show_rsvp_feed_left == 'on' ? ' - ' : ' ';
			$Purchase_Now = $show_rsvp_feed_respond == 'on' ? '<a class="show_rsvp_feed_custom"  href="' . esc_url($event_link). '" >' . __('Respond Now', 'decm-divi-event-calendar-module') . '</a>' : '';
			$show_rsvp_feed_lefts = $show_rsvp_feed_left == 'on'  ? esc_html($Place_left) :'';
			$rsvp__label =  $Purchase_Now.esc_html($spaceRespond).esc_html($show_rsvp_feed_lefts);
		}
		
		$e["show_rsvp"]= $show_rsvp == "on"   ?
		'<div class="event_price_style event_rsvp_style '.$showicon_rsvp.$stacked_class.'">'.$showlabel_rsvp.'<span>' . $rsvp__label . '</span></div>': "";

	}
	
	}else{
		$e["show_rsvp"] = '';
	}
		
	$e["currency"]=$show_price=="on" && tribe_get_cost($event->ID,null,false)!=null
		? tribe_get_cost($event->ID,null,false)=="Free"
			? '<div class="event_price_style'.$stacked_class.'">'.$icon_price.$showlabel_price.'<span>'.esc_html(tribe_get_cost($event->ID,null,false)).'</span></div>'
			: '<div class="event_price_style'.$stacked_class.'">'.$icon_price.$showlabel_price.'<span>'.wp_kses_post(tribe_get_cost($event->ID,true)).'</span></div>'
		: "";
		// $e["rsvp"]=$show_RSVP=="on" && tribe_get_cost($event->ID,null,false)!=null ?tribe_get_cost($event->ID,null,false)=="Free"?'<div class="event_price_style '.$showicon_price.'">'.$showlabel_price.'<span>'.tribe_get_cost($event->ID,null,false).'</span></div>':'<div class="event_price_style '.$showicon_price.'">'.$showlabel_price.'<span>'.tribe_get_cost($event->ID,true).'</span></div>':"";
  $tooltip_img_attrs = function_exists( 'decm_get_event_image_loading_attrs' )
	  ? array_merge( decm_get_event_image_loading_attrs( false ), array() )
	  : array( 'loading' => 'lazy', 'decoding' => 'async' );
  $calendar_thumb_attrs = array_merge(
	  $tooltip_img_attrs,
	  array( 'class' => 'ecs_calendar_thumbnail_inner' )
  );
  $tooltip_size = function_exists( 'decm_get_default_event_image_size' ) ? decm_get_default_event_image_size() : 'medium_large';
  $e['feature_image']=$show_image=="on"?'<div class="feature_img '.esc_attr($decm_image_class_tablet." ".$decm_image_class_phone).'"><a class="'.esc_attr($disable_event_image_link).'"  href="' . esc_url($e['custom_event_link_url']).'" target="'.esc_attr($custom_event_link_target).'">'.get_the_post_thumbnail( $event->ID, $tooltip_size, $tooltip_img_attrs ).'</a></div>':"";
  $e['feature_image_calendar']='<div class="ecs_calendar_thumbnail"><a class="'.esc_attr($disable_event_image_link).'"  href="' . esc_url($e['custom_event_link_url']).'" target="'.esc_attr($custom_event_link_target).'">'.get_the_post_thumbnail( $event->ID, 'medium', $calendar_thumb_attrs ).'</a></div>';


				$tooltip_html = '<div class="tooltip_main">' . $e['feature_image'] . '<div class="event_detail_style' . $inline_class . '">';
				$tooltip_html .= $e['event_stutus_tag'] . $e['event_virtual'] . $e['event_hybrid'] . $e['tooltip_title'] . $e['show_calendar_series_name'];
				$tooltip_html .= '<div class="tooltip_event_time' . $inline_class . '">';
				// Date
				if (!empty($e['start_date'])) {
					$date_icon = ! empty( $e['showicon_date'] ) ? '<span class="ecs-icon eventDate-decm-icon"></span>' : '';
					$tooltip_html .= '<div class="ecs_tooltip_date' . $stacked_class . '">' . $date_icon . $e['showlabel_date'] . '<span>' . esc_html($e["start_date"]) . esc_html($e['timeRangeSeparator']) . ' ' . esc_html($e["end_date"]) . ' </span></div>';
				}
				// Time
				if (!empty($e['start_time']) || !empty($e['end_time'])) {
					$time_icon = ! empty( $e['showicon_time'] ) ? '<span class="ecs-icon eventTime-decm-icon"></span>' : '';
					$tooltip_html .= '<div class="ecs_tooltip_time' . $stacked_class . '">' . $time_icon . $e['showlabel_time'] . '<span>' . $prep_at_time . esc_html($e["start_time"]) . esc_html($e['timeRangeSeparatorEnd']) . ' ' . esc_html($e["end_time"]) . ' ' . esc_attr($e['time_zone']) . '</span></div>';
				}
				$tooltip_html .= '</div>';
				// Venue
				if (!empty($e['venue'])) {
					$tooltip_html .= $e['venue'];
				}
				// Location (address)
				$address = $e["street"] . $e["postal_before"] . $e["locality"] . $e["state"] . $e["postal"] . $e["country"];
				if (!empty(trim($address))) {
					$location_icon = ! empty( $e['showicon_location'] ) ? '<span class="ecs-icon event-location-decm-icon"></span>' : '';
					$tooltip_html .= '<div class="event_address_style' . $stacked_class . '">' . $location_icon . $e['showlabel_location'] . $prep_in . '<span>' . $address . '</span></div>';
				}
				// Organizer
				if (!empty($e['organizer'])) {
					$tooltip_html .= $e['organizer'];
				}
				// Price
				if (!empty($e['currency'])) {
					$tooltip_html .= $e['currency'];
				}
				// Ticket
				if (!empty($e['show_ticket'])) {
					$tooltip_html .= $e['show_ticket'];
				}
				// RSVP
				if (!empty($e['show_rsvp'])) {
					$tooltip_html .= $e['show_rsvp'];
				}
				// Category
				$cat = trim($e["tooltip_category"], ":");
				if (!empty($cat)) {
					$tooltip_html .= $cat;
				}
				// Tag
				$tag = trim($e["show_tag"], ":");
				if (!empty($tag)) {
					$tooltip_html .= $tag;
				}
				// Website
				if (!empty($e['tooltip_website_url'])) {
					$weburl_icon = ! empty( $e['showicon_weburl'] ) ? '<span class="ecs-icon weburl-decm-icon"></span>' : '';
					$tooltip_html .= '<div class="event_website_url_style' . $stacked_class . '">' . $weburl_icon . $e['showlabel_weburl'] . $e['tooltip_website_url'] . '</div>';
				}
				if ( function_exists( 'decm_is_additional_fields_enabled' ) && decm_is_additional_fields_enabled( $show_additional_fields, 'off' ) && function_exists( 'decm_get_event_additional_fields' ) ) {
					$af_render_args = function_exists( 'decm_additional_fields_render_args_from_module_atts' )
						? decm_additional_fields_render_args_from_module_atts(
							array(
								'stack_event_d'    => $stack_event_d,
								'stack_label_icon' => $stack_label_icon,
								'show_icon_label'  => $show_icon_label,
								'show_colon'       => $show_colon,
							),
							$additional_field_display_settings
						)
						: array();
					$af_fields = decm_get_event_additional_fields( $event->ID );
					if ( function_exists( 'decm_render_calendar_tooltip_additional_fields' ) ) {
						$tooltip_html .= decm_render_calendar_tooltip_additional_fields( $af_fields, $af_render_args );
					} elseif ( function_exists( 'decm_render_event_additional_fields' ) ) {
						$tooltip_html .= decm_render_event_additional_fields( $af_fields, $af_render_args );
					}
				}
				// Excerpt
				if (!empty($e['post_event_excerpt'])) {
					$tooltip_html .= $e['post_event_excerpt'];
				}
				$tooltip_html .= '</div></div>';
				$e["html"] = $tooltip_html;
 // $eve_price = isset($e['price']) ? $e['price'] : '';
 // $post_event_permalink = isset($e["post_event_permalink"]) ? $e["post_event_permalink"] : '';


//   $e["html"] = '
// <div class="tooltip_main">
//     <div class="feature_img">'.$e["feature_image"].'</div>
//     <div class="event_detail_style">
//         <div class="event_title_style">
//             <h3 class="title_text">
//                 <a href="'.$post_event_permalink.'">'.$e['event_stutus_tag'].$e['event_virtual'].$e['event_hybrid'].$e["tooltip_title"].'</a>
//             </h3>
//         </div>
//         '.$e['show_calendar_series_name'].'
//         <div class="tooltip_event_time">
//             <div class="ecs_tooltip_date'.$e['showicon_date'].' ">'.$e['showlabel_date'].'<span>'.$e["start_date"].$e['timeRangeSeparator'].' '.$e["end_date"].' </span></div>
//             <div class="ecs_tooltip_time '.$e['showicon_time'].'">'.$e['showlabel_time'].'<span>' .$e["start_time"].$e['timeRangeSeparatorEnd'].' '.$e["end_time"].' '.esc_attr($e['time_zone']).'</span></div>
//         </div>
//         '.$e["venue"].'
//         <div class="event_address_style '.$e['showicon_location'].'">'.$e['showlabel_location'].'<span>'.$e["street"].$e["postal_before"].$e["locality"].$e["state"].$e["postal"].$e["country"].'</span></div>
//         '.$e["organizer"].'
//         <div class="event_price_style"><span>'.$e["currency"].$eve_price.'</span></div>'.trim($e["tooltip_category"],":").trim($e["show_tag"],":").'<div class="event_website_url_style '.$e['showicon_weburl'].'">'.$e['showlabel_weburl'].$e['tooltip_website_url'].'</div>'.$e["post_event_excerpt"];
        
// 		if (!empty($e["show_rsvp"])) {
// 			$html .= '<div class="rsvp" style="padding-top: 10px;"><span>' . $e["show_rsvp"] . '</span></div>';
// 		}
// 		$html .= '</div>'; 
// 		$html .= '</div>';
  $dedupe_key = $e['id'] . '|' . $e['start'] . '|' . $e['end'];
  if ( isset( $decm_seen_fc_events[ $dedupe_key ] ) ) {
	continue;
  }
  $decm_seen_fc_events[ $dedupe_key ] = true;
  array_push($event_data, $e);
	// }
	// else{}
}

echo json_encode($event_data); //phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
     exit;
}