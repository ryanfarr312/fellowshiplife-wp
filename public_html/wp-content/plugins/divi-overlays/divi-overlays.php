<?php
/*
Plugin Name: Divi Overlays
Plugin URL: https://divilife.com/
Description: Create unlimited popup overlays using the Divi Builder.
Version: 3.2.6
Author: Divi Life — Tim Strifler
Author URI: https://divilife.com

// This file includes code from Main WordPress Formatting API, licensed GPLv2 - https://wordpress.org/about/gpl/
*/

// Make sure we don't expose any info if called directly or may someone integrates this plugin in a theme
if ( class_exists('DiviOverlays') || !defined('ABSPATH') || !function_exists( 'add_action' ) ) {
	
	return;
}

$all_plugins = apply_filters( 'active_plugins', get_option( 'active_plugins' ) );

$current_theme = wp_get_theme();

if ( ( $current_theme->get( 'Name' ) !== 'Divi' && $current_theme->get( 'Template' ) !== 'Divi' ) 
	&& ( $current_theme->get( 'Name' ) !== 'Extra' && $current_theme->get( 'Template' ) !== 'Extra' )
	&& apply_filters( 'divi_ghoster_ghosted_theme', get_option( 'agsdg_ghosted_theme' ) ) !== 'Divi' ) {
	
	if ( stripos( implode( $all_plugins ), 'divi-builder.php' ) === false ) {
		
		function dov_divibuilder_required() {
			
			$class = 'notice notice-error';
			$message = __( 'Divi Overlays requires plugin: Divi Builder', 'DiviOverlays' );
			
			printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
		}
		add_action( 'admin_notices', 'dov_divibuilder_required' );
		
		return;
	}
}

$do_is_divi_as_plugin = stripos( implode( $all_plugins ), 'divi-builder.php' ) !== false ? true : false;

if ( ! defined( 'DOV_VERSION' ) ) {
	
	define( 'DOV_VERSION', '3.2.6');
}

if ( ! defined( 'DOV_SERVER_TIMEZONE' ) ) {
	
	define( 'DOV_SERVER_TIMEZONE', 'UTC');
}

if ( ! defined( 'DOV_SCHEDULING_DATETIME_FORMAT' ) ) {
	
	define( 'DOV_SCHEDULING_DATETIME_FORMAT', 'm\/d\/Y g:i A');
}

if ( ! defined( 'DOV_PLUGIN_BASENAME' ) ) {
	
	define( 'DOV_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
}

if ( ! defined( 'DOV_PLUGIN_URL' ) ) {
	
	define( 'DOV_PLUGIN_URL', plugin_dir_url( __FILE__ ));
}

if ( ! defined( 'DOV_PLUGIN_DIVI5_URL' ) ) {
	
	define( 'DOV_PLUGIN_DIVI5_URL', plugin_dir_url( __FILE__ ) . 'divi-5/' );
}

if ( ! defined( 'DOV_PLUGIN_DIR' ) ) {
	
	define( 'DOV_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'DOV_CUSTOM_POST_TYPE' ) ) {
	
	define( 'DOV_CUSTOM_POST_TYPE', 'divi_overlay' );
}


register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
register_activation_hook( __FILE__, 'divi_overlay_flush_rewrites' );
function divi_overlay_flush_rewrites() {
	
	DiviOverlays::register_cpt();
	flush_rewrite_rules();
	
	add_option( 'divi-overlays-activated', 'yes' );
}

require_once( DOV_PLUGIN_DIR . '/includes/class.globalshared-et-footer-layout.php' );

require_once( DOV_PLUGIN_DIR . '/class.divi-overlays.php' );
add_action( 'init', array( 'DiviOverlays', 'init' ) );

// Integrations and compatibility.
require_once( DOV_PLUGIN_DIR . '/includes/integrations/wp-rocket.php' );

if ( is_admin() ) {
	
	add_action( 'init', array( 'DiviOverlays_Admin_Core', 'init' ) );

	$edd_updater = DOV_PLUGIN_DIR . 'updater.php';
	$edd_updater_admin = DOV_PLUGIN_DIR . 'updater-admin.php';

	if ( file_exists( $edd_updater ) && file_exists( $edd_updater_admin ) ) {

		// Load the API Key library if it is not already loaded
		if ( ! class_exists( 'edd_divioverlays' ) ) {
			
			require_once( $edd_updater );
			require_once( $edd_updater_admin );
		}
		
		define( 'DOV_UPDATER', TRUE );
	}
	else {
		
		define( 'DOV_UPDATER', FALSE );
	}
}

require_once( DOV_PLUGIN_DIR . '/class.admin.core.php' );


function doConvertDateToUTC( $date = null, $timezone = DOV_SERVER_TIMEZONE, $format = DOV_SCHEDULING_DATETIME_FORMAT ) {
			
	if ( $date === null ) {
		
		return;
	}
	
	if ( !doValidateDate( $date, $format ) ) {
		
		return;
	}
	
	$timezone = wp_timezone();
	
	$date = new DateTime( $date, $timezone );
	$str_server_now = $date->format( $format );
	
	return $str_server_now;
}


function doConvertDateToUserTimezone( $date = null, $format = DOV_SCHEDULING_DATETIME_FORMAT ) {
			
	if ( $date === null ) {
		
		return;
	}
	
	if ( !doValidateDate( $date, $format ) ) {
		
		return;
	}
	
	$timezone = wp_timezone();
	
	$date = new DateTime( $date, $timezone );
	$str_server_now = $date->format( $format );
	
	return $str_server_now;
}

function doValidateDate( $dateStr, $format ) {
			
	$date = DateTime::createFromFormat($format, $dateStr);
	return $date && ($date->format($format) === $dateStr);
}

function showOverlay( $overlay_id = NULL, $post_data = '' ) {
	
	if ( DiviOverlays::is_divi_builder_enabled() ) {
		
		return;
	}
	
	global $wp_embed;
	
	ob_start();
	
	$is_divi5_enabled = DiviOverlays::$is_divi5_enabled;
	
	// Divi 4
	if ( ! $is_divi5_enabled ) {
	
    if ( !is_numeric( $overlay_id ) )
        return NULL;
	
	$overlay_id = (int) $overlay_id;
    
	$post_data = get_post( $overlay_id );
	
	}
	
	$post_content = $post_data->post_content;
	
	$at_type = get_post_meta( $overlay_id, 'overlay_automatictrigger', true );
	
	/* Scheduling */
	if ( $at_type !== '' && $at_type !== '0' ) {
			
		$enable_scheduling = get_post_meta( $post_data->ID, 'do_enable_scheduling' );
		
		if( !isset( $enable_scheduling[0] ) ) {
			
			$enable_scheduling[0] = 0;
		}
		
		$enable_scheduling = (int) $enable_scheduling[0];
		
		if ( $enable_scheduling ) {
			
			$timezone = DOV_SERVER_TIMEZONE;
			
			$timezone = new DateTimeZone( $timezone );
			
			$wp_timezone = wp_timezone();
			
			if ( $wp_timezone !== false ) {
				
				$timezone = $wp_timezone;
			}
			
			$date_now = current_datetime();
			
			// Start & End Time
			if ( $enable_scheduling == 1 ) {
				
				$date_start = get_post_meta( $post_data->ID, 'do_date_start', true );
				$date_end = get_post_meta( $post_data->ID, 'do_date_end', true );
				
				$date_start = doConvertDateToUserTimezone( $date_start );
				$date_start = new DateTimeImmutable( $date_start, $timezone );
				
				if ( $date_start >= $date_now ) {
					
					return;
				}
				
				if ( $date_end != '' ) {
				
					$date_end = doConvertDateToUserTimezone( $date_end );
					$date_end = new DateTimeImmutable( $date_end, $timezone );
					
					if ( $date_end <= $date_now ) {
						
						return;
					}
				}
			}
			
			
			// Recurring Scheduling
			if ( $enable_scheduling == 2 ) {
				
				$wNum = $date_now->format( 'N' );
				
				$is_today = get_post_meta( $post_data->ID, 'divioverlays_scheduling_daysofweek_' . $wNum );
				
				if ( isset( $is_today[0] ) && $is_today[0] == 1 ) {
					
					$is_today = $is_today[0];
					
					$time_start = get_post_meta( $post_data->ID, 'do_time_start', true );
					$time_end = get_post_meta( $post_data->ID, 'do_time_end', true );
					$schedule_start = null;
					$schedule_end = null;
					
					if ( $time_start != '' ) {
						
						$time_start_24 = gmdate( 'H:i', strtotime( $time_start ) );
						$time_start_24 = explode( ':', $time_start_24 );
						$time_start_now = new DateTimeImmutable( 'now', $timezone );
						$schedule_start = $time_start_now->setTime( $time_start_24[0], $time_start_24[1], 0 );
					}
					
					if ( $time_end != '' ) {
						
						$time_end_24 = gmdate( 'H:i', strtotime( $time_end ) );
						$time_end_24 = explode( ':', $time_end_24 );
						$time_end_now = new DateTimeImmutable( 'now', $timezone );
						$schedule_end = $time_end_now->setTime( $time_end_24[0], $time_end_24[1], 0 );
					}
					
					if ( ( $time_start != '' && $time_end != '' && $schedule_start >= $date_now && $schedule_end > $date_now )
						|| ( $time_start != '' && $time_end != '' && $schedule_start <= $date_now && $schedule_end < $date_now )
						|| ( $time_start != '' && $time_end == '' && $schedule_start <= $date_now )
						|| ( $time_start == '' && $time_end != '' && $schedule_end < $date_now )
						) {
						
						return;
					}
				} else {
					
					return;
				}
			}
		}
	}
	/* End Scheduling */
	
	$et_pb_divioverlay_effect_entrance = get_post_meta( $post_data->ID, 'et_pb_divioverlay_effect_entrance', true );
	$et_pb_divioverlay_effect_exit = get_post_meta( $post_data->ID, 'et_pb_divioverlay_effect_exit', true );
	$dov_effect_entrance_speed = get_post_meta( $post_data->ID, 'dov_effect_entrance_speed', true );
	$dov_effect_exit_speed = get_post_meta( $post_data->ID, 'dov_effect_exit_speed', true );
	
	if ( !empty( $dov_effect_entrance_speed ) ) {
		
		$dov_effect_entrance_speed = $dov_effect_entrance_speed;
		
	} else {
		
		$dov_effect_entrance_speed = 1;
	}
	
	if ( !empty( $dov_effect_exit_speed ) ) {
		
		$dov_effect_exit_speed = $dov_effect_exit_speed;
		
	} else {
		
		$dov_effect_exit_speed = 1;
	}
	
	$bgcolor = get_post_meta( $post_data->ID, 'post_overlay_bg_color', true );
	
	if ( !isset( $bgcolor ) || $bgcolor === '' ) { 
	
		$bgcolor = 'rgba(0,0,0,0)';
	}
	
	$do_enablebgblur = get_post_meta( $post_data->ID, 'do_enablebgblur' );
	if ( isset( $do_enablebgblur[0] ) ) {
		
		$do_enablebgblur = $do_enablebgblur[0];
		
	} else {
		
		$do_enablebgblur = 0;
	}
	
	$preventscroll = get_post_meta( $post_data->ID, 'post_do_preventscroll' );
	if ( isset( $preventscroll[0] ) ) {
		
		$preventscroll = $preventscroll[0];
		
	} else {
		
		$preventscroll = 0;
	}
	
	
	$enableesckey = get_post_meta( $post_data->ID, 'do_enableesckey' );
	if ( isset( $enableesckey[0] ) ) {
		
		$enableesckey = $enableesckey[0];
		
	} else {
		
		$enableesckey = 1;
	}
	
	
	$closebtninoverlay = get_post_meta( $post_data->ID, 'closebtninoverlay' );
	if ( isset( $closebtninoverlay[0] ) ) {
		
		$closebtninoverlay = $closebtninoverlay[0];
		
	} else {
		
		$closebtninoverlay = 0;
	}
	
	$closebtn_pointoforigin = get_post_meta( $post_data->ID, 'dov_closebtn_pointoforigin', true );
	$closebtn_pointoforigin_tablet = get_post_meta( $post_data->ID, 'dov_closebtn_pointoforigin_tablet', true );
	$closebtn_pointoforigin_phone = get_post_meta( $post_data->ID, 'dov_closebtn_pointoforigin_phone', true );
	
	if ( !isset( $closebtn_pointoforigin ) || $closebtn_pointoforigin === '' || $closebtn_pointoforigin === 0 ) { 
	
		$closebtn_pointoforigin = 'top_right';
	}
	
	if ( !isset( $closebtn_pointoforigin_tablet ) || $closebtn_pointoforigin_tablet === '' || $closebtn_pointoforigin_tablet === 0 ) { 
	
		$closebtn_pointoforigin_tablet = 'top_right';
	}
	
	if ( !isset( $closebtn_pointoforigin_phone ) || $closebtn_pointoforigin_phone === '' || $closebtn_pointoforigin_phone === 0 ) { 
	
		$closebtn_pointoforigin_phone = 'top_right';
	}
	
	$closebtnclickingoutside = get_post_meta( $post_data->ID, 'post_do_closebtnclickingoutside' );
	if ( isset( $closebtnclickingoutside[0] ) ) {
		
		$closebtnclickingoutside = $closebtnclickingoutside[0];
		
	} else {
		
		$closebtnclickingoutside = 0;
	}
	
	$hideclosebtn = get_post_meta( $post_data->ID, 'post_do_hideclosebtn' );
	if ( isset( $hideclosebtn[0] ) ) {
		
		$hideclosebtn = $hideclosebtn[0];
		
	} else {
		
		$hideclosebtn = 0;
	}
	
		$customizeclosebtn = get_post_meta( $post_data->ID, 'post_do_customizeclosebtn' );
		if( !isset( $customizeclosebtn[0] ) ) {
			
			$customizeclosebtn[0] = '0';
		}
		
		$close_cookie = get_post_meta( $post_data->ID, 'dov_closebtn_cookie', true );
		if( !isset( $close_cookie ) ) {
			
			$close_cookie = 1;
		}
		
		$enableajax = (int) get_post_meta( $post_data->ID, 'do_enableajax', true );
		if( !isset( $enableajax ) ) {
			
			$enableajax = 0;
		}
		
		$output = '';
		
		if ( $enableajax === 0 && ! $is_divi5_enabled ) {
			
			global $wp_query;
			$no_results = $wp_query->have_posts();
			
			if ( false === $no_results 
				&& class_exists( 'ET_Builder_Element' ) ) {
			
				ET_Builder_Element::clean_internal_modules_styles();
			}
			
			$DiviOverlaysCore = new DiviOverlaysCore( $post_data->ID );
			
			$et_builder_d5_enabled = false;
			if ( function_exists( 'et_builder_d5_enabled' ) ) { // Divi 5 exists?
				
				$et_builder_d5_enabled = et_builder_d5_enabled();
			}
			
			// Divi 4 CSS ref index override
			$DiviOverlaysCore->start_module_index_override();
			
			// Divi 5 CSS ref index override
			if ( $et_builder_d5_enabled ) {
				
				$DiviOverlaysCore->start_order_class_name_suffix_map();
			}
			
			if ( ( function_exists( 'et_pb_is_pagebuilder_used' ) && 
				!et_pb_is_pagebuilder_used( get_the_ID() ) 
				&& !$et_builder_d5_enabled ) 
				|| !DiviOverlays::et_pb_is_pagebuilder_used( get_the_ID() ) 
				|| ( function_exists( 'is_product' ) && is_product() ) ) {
				
				$output = do_shortcode( $post_content );
				
				$maybe_gutenberg_format = preg_match( '/<!-- wp:/', $output );
				
				if ( $maybe_gutenberg_format ) {
					
					$output = apply_filters( 'the_content', $output );
				}
				
				$output = et_builder_get_layout_opening_wrapper() . $output . et_builder_get_layout_closing_wrapper();
				
			} else {
				
				if ( !$et_builder_d5_enabled ) {
				
					add_filter( 'et_builder_layout_class', array( 'DiviOverlaysCore', 'override_builder_layout' ), 10, 3 );
				}
			
				$output = apply_filters( 'the_content', $post_content  );
				
				$maybe_gutenberg_format = preg_match( '/<!-- wp:/', $output );
				
				if ( $maybe_gutenberg_format ) {
					
					$output = do_shortcode( $post_content );
				}
				
				if ( !$et_builder_d5_enabled ) {
					
					remove_filter( 'et_builder_layout_class', array( 'DiviOverlaysCore', 'override_builder_layout' ), 10, 3 );
				}
			}
			
			// Divi 4 CSS ref index override
			$DiviOverlaysCore->end_module_index_override();
			
			// Divi 5 CSS ref index override
			if ( $et_builder_d5_enabled ) {
				
				$DiviOverlaysCore->end_order_class_name_suffix_map();
			}
			
			if ( false === $no_results
				&& class_exists( 'ET_Builder_Element' ) ) {
				
				$internal_style = ET_Builder_Element::get_style();
			
				// reset all the attributes after we retrieved styles
				ET_Builder_Element::clean_internal_modules_styles( false );
			
				// append styles to the blog content
				if ( $internal_style ) {
					
					$output = $output . sprintf(
						'<style type="text/css" class="et_divioverlays_inner_content_styles">
								%1$s
							</style>',
						et_core_esc_previously( $internal_style )
					);
				}
			}
		}
		
		$pointoforigin = get_post_meta( $post_data->ID, 'dov_pointoforigin', true );
		$pointoforigin_tablet = get_post_meta( $post_data->ID, 'dov_pointoforigin_tablet', true );
		$pointoforigin_phone = get_post_meta( $post_data->ID, 'dov_pointoforigin_phone', true );
		
		$closebtn_pointoforigin_tags = ' data-pointoforigin="' . $closebtn_pointoforigin . '" data-pointoforigin_tablet="' . $closebtn_pointoforigin_tablet . '" data-pointoforigin_phone="' . $closebtn_pointoforigin_phone . '"';
		
		print et_core_esc_previously( getOverlayDesignStyles( $post_data->ID ) );
		
		print et_core_esc_previously( getCustomizeCloseButtonStyles( $post_data->ID ) );
	?>
	<?php if ( $is_divi5_enabled ) { ?><!-- wp:paragraph --><?php } ?>
	<style class="divi-overlay-styles-<?php print et_core_esc_previously( $overlay_id ) ?>"></style>
	<div id="divi-overlay-container-<?php print et_core_esc_previously( $overlay_id ) ?>" class="divioverlay-container overlay-container" aria-hidden="true">
	<div class="divioverlay-bg animate__animated"></div>
		<div id="overlay-<?php print et_core_esc_previously( $post_data->ID ) ?>" class="divioverlay" style="display:none;"
		data-bgcolor="<?php print et_core_esc_previously( $bgcolor ) ?>" data-enablebgblur="<?php print et_core_esc_previously( $do_enablebgblur ) ?>" data-preventscroll="<?php print et_core_esc_previously( $preventscroll ) ?>" data-enableesckey="<?php print et_core_esc_previously( $enableesckey ) ?>"	
		data-scrolltop="" data-cookie="<?php print et_core_esc_previously( $close_cookie ) ?>" data-enableajax="<?php print et_core_esc_previously( $enableajax ) ?>" data-contentloaded="0" data-animationin="<?php print et_core_esc_previously( $et_pb_divioverlay_effect_entrance ) ?>" data-animationout="<?php print et_core_esc_previously( $et_pb_divioverlay_effect_exit ) ?>" data-animationspeedin="<?php print et_core_esc_previously( $dov_effect_entrance_speed ) ?>" data-animationspeedout="<?php print et_core_esc_previously( $dov_effect_exit_speed ) ?>" aria-modal="true" role="dialog" aria-labelledby="overlay-labelledby-<?php print et_core_esc_previously( $post_data->ID ) ?>" aria-describedby="overlay-describedby-<?php print et_core_esc_previously( $post_data->ID ) ?>" data-pointoforigin="<?php print et_core_esc_previously( $pointoforigin ) ?>" data-pointoforigin_tablet="<?php print et_core_esc_previously( $pointoforigin_tablet ) ?>" data-pointoforigin_phone="<?php print et_core_esc_previously( $pointoforigin_phone ) ?>" data-id="<?php print et_core_esc_previously( $overlay_id ) ?>" data-closeclickingoutside="<?php print et_core_esc_previously( $closebtnclickingoutside ) ?>">
			<span class="screen-reader-text" id="overlay-labelledby-<?php print et_core_esc_previously( $post_data->ID ) ?>"><?php esc_html_e( 'Dialog window', 'DiviOverlays' ) ?></span>
			
			<?php
			
			$css_hideclosebtn = '';
			if ( $hideclosebtn == 1 ) {
				
				$css_hideclosebtn = ' overlay-close-btn-hide';
			}
			
			?>
			
			<?php if ( $closebtninoverlay == 0 
				|| ( $closebtninoverlay == 1 && $hideclosebtn == 1 ) ) { ?>
			<div class="overlay-close-container<?php print et_core_esc_previously( $css_hideclosebtn ) ?>"<?php print et_core_esc_previously( $closebtn_pointoforigin_tags ) ?>>
				<a href="javascript:;" class="overlay-close overlay-customclose-btn-<?php print et_core_esc_previously( $overlay_id ) ?>" aria-label="Close Overlay modal" title="Close dialog window" role="button"><span class="<?php if ( $customizeclosebtn[0] == 1 ) { ?>custom_btn<?php } ?>"><svg width="7" height="7" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 7 7"><path d="m0.14,0.14a0.5,0.5 0 0 1 0.7,0l2.65,2.64l2.65,-2.64a0.5,0.5 0 0 1 0.7,0.7l-2.64,2.65l2.64,2.65a0.5,0.5 0 0 1 -0.7,0.7l-2.65,-2.64l-2.65,2.64a0.5,0.5 0 0 1 -0.7,-0.7l2.64,-2.65l-2.64,-2.65a0.5,0.5 0 0 1 0,-0.7z"></path></svg></span></a>
			</div>
			<?php } ?>
			
			<div class="overlay-entry-content et-l--footer">
				<div id="overlay-describedby-<?php print et_core_esc_previously( $post_data->ID ) ?>" class="et_builder_inner_content">
				
					<div class="post-content-wrapper et-l">
					
						<div class="post-content-animation">
						
							<?php if ( $closebtninoverlay == 1 && $hideclosebtn == 0 ) { ?>
							<div class="overlay-close-container"<?php print et_core_esc_previously( $closebtn_pointoforigin_tags ) ?>>
								<a href="javascript:;" class="overlay-close overlay-customclose-btn-<?php print et_core_esc_previously( $overlay_id ) ?>" aria-label="Close Overlay modal" title="Close dialog window" role="button"><span class="<?php if ( $customizeclosebtn[0] == 1 ) { ?>custom_btn<?php } ?>"><svg width="7" height="7" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 7 7"><path d="m0.14,0.14a0.5,0.5 0 0 1 0.7,0l2.65,2.64l2.65,-2.64a0.5,0.5 0 0 1 0.7,0.7l-2.64,2.65l2.64,2.65a0.5,0.5 0 0 1 -0.7,0.7l-2.65,-2.64l-2.65,2.64a0.5,0.5 0 0 1 -0.7,-0.7l2.64,-2.65l-2.64,-2.65a0.5,0.5 0 0 1 0,-0.7z"></path></svg></span></a>
							</div>
							<?php } ?>
						
							<div class="entry-content">
							<?php if ( $is_divi5_enabled ) { ?><!-- /wp:paragraph --><?php } ?>
							<?php 
								
								if ( $is_divi5_enabled ) {
									
									$output = $post_content;
								}
								
								print et_core_esc_previously( $output );
								
							?>
							<?php if ( $is_divi5_enabled ) { ?><!-- wp:paragraph --><?php } ?>	
							</div>
						</div>
					</div>
				</div>
			</div>
			
		</div>
	</div>
	<?php if ( $is_divi5_enabled ) { ?><!-- /wp:paragraph --><?php } ?>
	<?php
	
	$dov_content = ob_get_contents();
	ob_end_clean();
	
	if ( $is_divi5_enabled ) {
		
		return $dov_content;
	}
	
	print et_core_esc_previously( $dov_content );
}


function getOverlayDesignStyles( $post_id ) {
	
	$is_divi5_enabled = DiviOverlays::$is_divi5_enabled;
	
	$output = '';
	
	$responsive_maximum_width = DOV_RESPONSIVE_MAX_WIDTH;
	$responsive_tablet_width = DOV_RESPONSIVE_TABLET_WIDTH;
	$responsive_phone_width = DOV_RESPONSIVE_PHONE_WIDTH;
	$responsive_min_width = DOV_RESPONSIVE_MIN_WIDTH;
	
	if ( $is_divi5_enabled ) { 
	
		$output .= '<!-- wp:paragraph -->';
	}
	
	$output .= '<style class="divioverlay-design-styles">';
	
	$minwidth = get_post_meta( $post_id, 'dov_minwidth', true );
	$width = get_post_meta( $post_id, 'dov_width', true );
	$maxwidth = get_post_meta( $post_id, 'dov_maxwidth', true );
	$minheight = get_post_meta( $post_id, 'dov_minheight', true );
	$height = get_post_meta( $post_id, 'dov_height', true );
	$maxheight = get_post_meta( $post_id, 'dov_maxheight', true );
	
	$pointoforigin = get_post_meta( $post_id, 'dov_pointoforigin', true );
	
	$horizontal_offset = get_post_meta( $post_id, 'dov_horizontal_offset', true );
	$vertical_offset = get_post_meta( $post_id, 'dov_vertical_offset', true );
	$horizontal_offset = get_post_meta( $post_id, 'dov_horizontal_offset', true );
	
	$output .= '@media (min-width: ' . ( $responsive_tablet_width + 1 ) . 'px){';
	
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .post-content-animation > .et-boc {';
		
			if ( ( isset( $vertical_offset ) && $vertical_offset !== '' )
				|| ( isset( $horizontal_offset ) && $horizontal_offset !== '' ) ) {
				
				$output .= 'position:relative !important; ';
			}
		
			if ( isset( $vertical_offset ) && $vertical_offset !== '' ) {
				
				$output .= 'top:' . esc_attr( $vertical_offset ) . ' !important; ';
			}
			
			if ( isset( $horizontal_offset ) && $horizontal_offset !== '' ) {
				
				$output .= 'left:' . esc_attr( $horizontal_offset ) . ' !important; ';
			}
		
		$output .= '}';
	
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .overlay-entry-content > div {';
		
			if ( isset( $pointoforigin ) 
				&& $pointoforigin !== 'center_center'
				&& $pointoforigin !== 'top_center'
				&& $pointoforigin !== 'bottom_center' ) {
		
				if ( isset( $minwidth ) && $minwidth !== '' ) {
					
					$output .= 'min-width:' . esc_attr( $minwidth ) . ' !important; ';
				}
				
				if ( isset( $width ) && $width !== '' ) {
					
					$output .= 'width:' . esc_attr( $width ) . ' !important; ';
				}
				
				if ( isset( $maxwidth ) && $maxwidth !== '' ) {
					
					$output .= 'max-width:' . esc_attr( $maxwidth ) . ' !important; ';
				}
			}
			
			if ( isset( $pointoforigin ) && $pointoforigin !== '' ) {
				
				$output .= 'position:absolute !important; ';
			}
			
			if ( isset( $minheight ) && $minheight !== '' ) {
				
				$output .= 'min-height:' . esc_attr( $minheight ) . ' !important; ';
			}
			
			if ( isset( $height ) && $height !== '' ) {
				
				$output .= 'height:' . esc_attr( $height ) . ' !important; ';
			}
			
			if ( isset( $maxheight ) && $maxheight !== '' ) {
				
				$output .= 'max-height:' . esc_attr( $maxheight ) . ' !important; ';
			}
		
		$output .= '}';
		
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .overlay-entry-content {';
		
			if ( isset( $pointoforigin ) && (
				$pointoforigin === 'center_center'
				|| $pointoforigin === 'center_left'
				|| $pointoforigin === 'center_right' ) ) {
					
				$output .= 'align-items: center;';
			
			}
			
			if ( isset( $pointoforigin ) && (
				$pointoforigin === 'center_center'
				|| $pointoforigin === 'top_center'
				|| $pointoforigin === 'bottom_center' ) ) {
			
				$output .= 'margin-right:auto;margin-left:auto;';
		
				if ( isset( $minwidth ) && $minwidth !== '' ) {
					
					$output .= 'min-width:' . esc_attr( $minwidth ) . ' !important; ';
				}
				
				if ( isset( $width ) && $width !== '' ) {
					
					$output .= 'width:' . esc_attr( $width ) . ' !important; ';
				}
				
				if ( isset( $maxwidth ) && $maxwidth !== '' ) {
					
					$output .= 'max-width:' . esc_attr( $maxwidth ) . ' !important; ';
				}
			}
			
		$output .= '}';
		
	
	$output .= '}';
	
	
	$minwidth_tablet = get_post_meta( $post_id, 'dov_minwidth_tablet', true );
	$width_tablet = get_post_meta( $post_id, 'dov_width_tablet', true );
	$maxwidth_tablet = get_post_meta( $post_id, 'dov_maxwidth_tablet', true );
	$minheight_tablet = get_post_meta( $post_id, 'dov_minheight_tablet', true );
	$height_tablet = get_post_meta( $post_id, 'dov_height_tablet', true );
	$maxheight_tablet = get_post_meta( $post_id, 'dov_maxheight_tablet', true );
	
	$pointoforigin_tablet = get_post_meta( $post_id, 'dov_pointoforigin_tablet', true );
	
	$vertical_offset_tablet = get_post_meta( $post_id, 'dov_vertical_offset_tablet', true );
	$horizontal_offset_tablet = get_post_meta( $post_id, 'dov_horizontal_offset_tablet', true );
	
	if ( $vertical_offset_tablet === '' ) {
		
		$vertical_offset_tablet = 0;
	}
	
	if ( $horizontal_offset_tablet === '' ) {
		
		$horizontal_offset_tablet = 0;
	}
	
	$output .= '@media (max-width: ' . $responsive_tablet_width . 'px) and (min-width: ' . ($responsive_phone_width + 1) . 'px){';
	
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .post-content-animation > div {';
		
			$output .= 'padding: 0 20px; ';
		
		$output .= '}';
	
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .post-content-animation > .et-boc {';
		
			$output .= 'position:relative !important; ';
			
			$output .= 'top:' . esc_attr( $vertical_offset_tablet ) . ' !important; ';
			
			$output .= 'left:' . esc_attr( $horizontal_offset_tablet ) . ' !important; ';
		
		$output .= '}';
	
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .overlay-entry-content > div {';
		
			if ( isset( $pointoforigin_tablet ) 
				&& $pointoforigin_tablet !== 'center_center'
				&& $pointoforigin_tablet !== 'top_center'
				&& $pointoforigin_tablet !== 'bottom_center' ) {
		
				if ( isset( $minwidth_tablet ) && $minwidth_tablet !== '' ) {
					
					$output .= 'min-width:' . esc_attr( $minwidth_tablet ) . ' !important; ';
				}
				
				if ( isset( $width_tablet ) && $width_tablet !== '' ) {
					
					$output .= 'width:' . esc_attr( $width_tablet ) . ' !important; ';
				}
				
				if ( isset( $maxwidth_tablet ) && $maxwidth_tablet !== '' ) {
					
					$output .= 'max-width:' . esc_attr( $maxwidth_tablet ) . ' !important; ';
				}
			}
			
			if ( isset( $pointoforigin_tablet ) && $pointoforigin_tablet !== '' ) {
				
				$output .= 'position:absolute !important; ';
			}
			
			if ( isset( $minheight_tablet ) && $minheight_tablet !== '' ) {
				
				$output .= 'min-height:' . esc_attr( $minheight_tablet ) . ' !important; ';
			}
			
			if ( isset( $height_tablet ) && $height_tablet !== '' ) {
				
				$output .= 'height:' . esc_attr( $height_tablet ) . ' !important; ';
			}
			
			if ( isset( $maxheight_tablet ) && $maxheight_tablet !== '' ) {
				
				$output .= 'max-height:' . esc_attr( $maxheight_tablet ) . ' !important; ';
			}
		
		$output .= '}';
		
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .overlay-entry-content {';
		
			if ( isset( $pointoforigin_tablet ) && (
				$pointoforigin_tablet === 'center_center'
				|| $pointoforigin_tablet === 'center_left'
				|| $pointoforigin_tablet === 'center_right' ) ) {
					
				$output .= 'align-items: center;';
			
			}
			
			if ( isset( $pointoforigin_tablet ) && (
				$pointoforigin_tablet === 'center_center'
				|| $pointoforigin_tablet === 'top_center'
				|| $pointoforigin_tablet === 'bottom_center' ) ) {
			
				$output .= 'margin-right:auto;margin-left:auto;';
				
				if ( isset( $minwidth_tablet ) && $minwidth_tablet !== '' ) {
					
					$output .= 'min-width:' . esc_attr( $minwidth_tablet ) . ' !important; ';
				}
				
				if ( isset( $width_tablet ) && $width_tablet !== '' ) {
					
					$output .= 'width:' . esc_attr( $width_tablet ) . ' !important; ';
				}
				
				if ( isset( $maxwidth_tablet ) && $maxwidth_tablet !== '' ) {
					
					$output .= 'max-width:' . esc_attr( $maxwidth_tablet ) . ' !important; ';
				}
			}
			
		$output .= '}';
	
	$output .= '}';
	
	
	$minwidth_phone = get_post_meta( $post_id, 'dov_minwidth_phone', true );
	$width_phone = get_post_meta( $post_id, 'dov_width_phone', true );
	$maxwidth_phone = get_post_meta( $post_id, 'dov_maxwidth_phone', true );
	$minheight_phone = get_post_meta( $post_id, 'dov_minheight_phone', true );
	$height_phone = get_post_meta( $post_id, 'dov_height_phone', true );
	$maxheight_phone = get_post_meta( $post_id, 'dov_maxheight_phone', true );
	
	$pointoforigin_phone = get_post_meta( $post_id, 'dov_pointoforigin_phone', true );
	
	$vertical_offset_phone = get_post_meta( $post_id, 'dov_vertical_offset_phone', true );
	$horizontal_offset_phone = get_post_meta( $post_id, 'dov_horizontal_offset_phone', true );
	
	if ( $vertical_offset_phone === '' ) {
		
		$vertical_offset_phone = 0;
	}
	
	if ( $horizontal_offset_phone === '' ) {
		
		$horizontal_offset_phone = 0;
	}
	
	$output .= '@media (max-width: ' . $responsive_phone_width . 'px){';
	
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .post-content-animation > div {';
		
			$output .= 'padding: 0 20px; ';
		
		$output .= '}';
	
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .post-content-animation > .et-boc {';
		
			$output .= 'position:relative !important; ';
		
			$output .= 'top:' . esc_attr( $vertical_offset_phone ) . ' !important; ';
			
			$output .= 'left:' . esc_attr( $horizontal_offset_phone ) . ' !important; ';
		
		$output .= '}';
	
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .overlay-entry-content > div {';
		
			if ( isset( $pointoforigin_phone ) 
				&& $pointoforigin_phone !== 'center_center'
				&& $pointoforigin_phone !== 'top_center'
				&& $pointoforigin_phone !== 'bottom_center' ) {
		
				if ( isset( $minwidth_phone ) && $minwidth_phone !== '' ) {
					
					$output .= 'min-width:' . esc_attr( $minwidth_phone ) . ' !important; ';
				}
				
				if ( isset( $width_phone ) && $width_phone !== '' ) {
					
					$output .= 'width:' . esc_attr( $width_phone ) . ' !important; ';
				}
				
				if ( isset( $maxwidth_phone ) && $maxwidth_phone !== '' ) {
					
					$output .= 'max-width:' . esc_attr( $maxwidth_phone ) . ' !important; ';
				}
			}
			
			if ( isset( $pointoforigin_phone ) && $pointoforigin_phone !== '' ) {
				
				$output .= 'position:absolute !important; ';
			}
			
			if ( isset( $minheight_phone ) && $minheight_phone !== '' ) {
				
				$output .= 'min-height:' . esc_attr( $minheight_phone ) . ' !important; ';
			}
			
			if ( isset( $height_phone ) && $height_phone !== '' ) {
				
				$output .= 'height:' . esc_attr( $height_phone ) . ' !important; ';
			}
			
			if ( isset( $maxheight_phone ) && $maxheight_phone !== '' ) {
				
				$output .= 'max-height:' . esc_attr( $maxheight_phone ) . ' !important; ';
			}
		
		$output .= '}';
		
		$output .= '#divi-overlay-container-' . et_core_esc_previously( $post_id ) . ' .overlay-entry-content {';
		
			if ( isset( $pointoforigin_phone ) && (
				$pointoforigin_phone === 'center_center'
				|| $pointoforigin_phone === 'center_left'
				|| $pointoforigin_phone === 'center_right' ) ) {
					
				$output .= 'align-items: center;';
			
			}
			
			if ( isset( $pointoforigin_phone ) && (
				$pointoforigin_phone === 'center_center'
				|| $pointoforigin_phone === 'top_center'
				|| $pointoforigin_phone === 'bottom_center' ) ) {
			
				$output .= 'margin-right:auto;margin-left:auto;';
				
				if ( isset( $minwidth_phone ) && $minwidth_phone !== '' ) {
					
					$output .= 'min-width:' . esc_attr( $minwidth_phone ) . ' !important; ';
				}
				
				if ( isset( $width_phone ) && $width_phone !== '' ) {
					
					$output .= 'width:' . esc_attr( $width_phone ) . ' !important; ';
				}
				
				if ( isset( $maxwidth_phone ) && $maxwidth_phone !== '' ) {
					
					$output .= 'max-width:' . esc_attr( $maxwidth_phone ) . ' !important; ';
				}
			}
			
		$output .= '}';
	
	$output .= '}';
	
	$output .= '</style>';
	
	if ( $is_divi5_enabled ) { 
	
		$output .= '<!-- /wp:paragraph -->';
	}
	
	return $output;
}


function getCustomizeCloseButtonStyles( $post_id ) {
	
	$is_divi5_enabled = DiviOverlays::$is_divi5_enabled;
	
	$output = '';

	$customizeclosebtn = get_post_meta( $post_id, 'post_do_customizeclosebtn' );
	if ( isset( $customizeclosebtn[0] ) ) {
		
		$customizeclosebtn = $customizeclosebtn[0];
		
	} else {
		
		$customizeclosebtn = false;
	}
	
	$responsive_maximum_width = DOV_RESPONSIVE_MAX_WIDTH;
	$responsive_tablet_width = DOV_RESPONSIVE_TABLET_WIDTH;
	$responsive_phone_width = DOV_RESPONSIVE_PHONE_WIDTH;
	$responsive_min_width = DOV_RESPONSIVE_MIN_WIDTH;
	
	$pointoforigin = get_post_meta( $post_id, 'dov_closebtn_pointoforigin', true );
	
	if ( isset( $pointoforigin ) ) {
		
		$pointoforigin = $pointoforigin;
		
	} else {
		
		$pointoforigin = 'top_right';
	}
	
	$pointoforigin_tablet = get_post_meta( $post_id, 'dov_closebtn_pointoforigin_tablet', true );
	
	if ( isset( $pointoforigin_tablet ) ) {
		
		$pointoforigin_tablet = $pointoforigin_tablet;
		
	} else {
		
		$pointoforigin_tablet = 'top_right';
	}
	
	$pointoforigin_phone = get_post_meta( $post_id, 'dov_closebtn_pointoforigin_phone', true );
	
	if ( isset( $pointoforigin_phone ) ) {
		
		$pointoforigin_phone = $pointoforigin_phone;
		
	} else {
		
		$pointoforigin_phone = 'top_right';
	}
	
	if ( $is_divi5_enabled ) { 
	
		$output .= '<!-- wp:paragraph -->';
	}
		
	$output .= '<style class="divioverlay-customclosebutton-styles">';
	
	if ( $customizeclosebtn ) {
	
		$color = get_post_meta( $post_id, 'post_doclosebtn_text_color', true );
		$color_tablet = get_post_meta( $post_id, 'post_doclosebtn_text_color_tablet', true );
		$color_phone = get_post_meta( $post_id, 'post_doclosebtn_text_color_phone', true );
		
		$bgcolor = get_post_meta( $post_id, 'post_doclosebtn_bg_color', true );
		$bgcolor_tablet = get_post_meta( $post_id, 'post_doclosebtn_bg_color_tablet', true );
		$bgcolor_phone = get_post_meta( $post_id, 'post_doclosebtn_bg_color_phone', true );
		
		$fontsize = get_post_meta( $post_id, 'post_doclosebtn_fontsize', true );
		$fontsize_tablet = get_post_meta( $post_id, 'post_doclosebtn_fontsize_tablet', true );
		$fontsize_phone = get_post_meta( $post_id, 'post_doclosebtn_fontsize_phone', true );
		
		$borderradius = get_post_meta( $post_id, 'post_doclosebtn_borderradius', true );
		$borderradius_tablet = get_post_meta( $post_id, 'post_doclosebtn_borderradius_tablet', true );
		$borderradius_phone = get_post_meta( $post_id, 'post_doclosebtn_borderradius_phone', true );
		
		$padding = get_post_meta( $post_id, 'post_doclosebtn_padding', true );
		$padding_tablet = get_post_meta( $post_id, 'post_doclosebtn_padding_tablet', true );
		$padding_phone = get_post_meta( $post_id, 'post_doclosebtn_padding_phone', true );
		
		if ( is_numeric( $fontsize ) === TRUE ) { $fontsize = $fontsize . 'px'; }
		if ( is_numeric( $borderradius ) === TRUE ) { $borderradius = $borderradius . '%'; }
		if ( is_numeric( $padding ) === TRUE ) { $padding = $padding . 'px'; }
	}
	
	$vertical_offset = get_post_meta( $post_id, 'dov_closebtn_pointoforigindov_vertical_offset', true );
	$vertical_offset_tablet = get_post_meta( $post_id, 'dov_closebtn_pointoforigindov_vertical_offset_tablet', true );
	$vertical_offset_phone = get_post_meta( $post_id, 'dov_closebtn_pointoforigindov_vertical_offset_phone', true );
	
	$horizontal_offset = get_post_meta( $post_id, 'dov_closebtn_pointoforigindov_horizontal_offset', true );
	$horizontal_offset_tablet = get_post_meta( $post_id, 'dov_closebtn_pointoforigindov_horizontal_offset_tablet', true );
	$horizontal_offset_phone = get_post_meta( $post_id, 'dov_closebtn_pointoforigindov_horizontal_offset_phone', true );
	
	$output .= '@media (min-width: ' . ( $responsive_tablet_width + 1 ) . 'px){';
	
		$output .= '.overlay-customclose-btn-' . et_core_esc_previously( $post_id ) . ' {';
			
			if ( $customizeclosebtn ) {
				
				if ( !isset( $padding ) || $padding === '' || $padding == 0 ) { $padding = '0px'; }
				$output .= 'padding:' . esc_attr( $padding ) . ' !important; ';
				
				if ( !isset( $borderradius ) || $borderradius === '' || $borderradius == 0 ) { $borderradius = '50%'; }
				$output .= '-moz-border-radius:' . esc_attr( $borderradius ) . ' !important; ';
				$output .= '-webkit-border-radius:' . esc_attr( $borderradius ) . ' !important; ';
				$output .= '-khtml-border-radius:' . esc_attr( $borderradius ) . ' !important; ';
				$output .= 'border-radius:' . esc_attr( $borderradius ) . ' !important; ';
				
				if ( !isset( $fontsize ) || $fontsize === '' ) { $fontsize = '25px'; }
				$output .= 'font-size:' . esc_attr( $fontsize ) . ' !important; ';
				$output .= '--dov-svg-size:' . esc_attr( $fontsize ) . ' !important; ';
				
				if ( !isset( $bgcolor ) || $bgcolor === '' ) { $bgcolor = 'transparent'; }
				$output .= 'background-color:' . esc_attr( $bgcolor ) . ' !important; ';
				
				$output .= 'color:' . esc_attr( $color ) . ' !important; ';
			}
			
			
			if ( isset( $horizontal_offset ) && $horizontal_offset !== '' ) {
			
				$output .= 'left:' . esc_attr( $horizontal_offset ) . ' !important; ';
			}
			
			if ( isset( $vertical_offset ) && $vertical_offset !== '' ) {
				
				$output .= 'top:' . esc_attr( $vertical_offset ) . ' !important; ';
			}
		
		$output .= '}';
		
		$output .= getCloseButtonOriginPositionStyles( '', $pointoforigin );
	
	$output .= '}';
	
	
	$output .= '@media (max-width: ' . $responsive_tablet_width . 'px) and (min-width: ' . ($responsive_phone_width + 1) . 'px){';
	
		$output .= '.overlay-customclose-btn-' . et_core_esc_previously( $post_id ) . ' {';
	
			if ( $customizeclosebtn ) {
				
				if ( !isset( $padding_tablet ) || $padding_tablet === '' || $padding_tablet == 0 ) { $padding_tablet = '0px'; }
				$output .= 'padding:' . esc_attr( $padding_tablet ) . ' !important; ';
				
				if ( !isset( $borderradius_tablet ) || $borderradius_tablet === '' || $borderradius_tablet == 0 ) { $borderradius_tablet = '50%'; }
				$output .= '-moz-border-radius:' . esc_attr( $borderradius_tablet ) . ' !important; ';
				$output .= '-webkit-border-radius:' . esc_attr( $borderradius_tablet ) . ' !important; ';
				$output .= '-khtml-border-radius:' . esc_attr( $borderradius_tablet ) . ' !important; ';
				$output .= 'border-radius:' . esc_attr( $borderradius_tablet ) . ' !important; ';
				
				if ( !isset( $fontsize_tablet ) || $fontsize_tablet === '' ) { $fontsize_tablet = '25px'; }
				$output .= 'font-size:' . esc_attr( $fontsize_tablet ) . ' !important; ';
				$output .= '--dov-svg-size:' . esc_attr( $fontsize_tablet ) . ' !important; ';
				
				if ( !isset( $bgcolor_tablet ) || $bgcolor_tablet === '' ) { $bgcolor_tablet = 'transparent'; }
				$output .= 'background-color:' . esc_attr( $bgcolor_tablet ) . ' !important; ';
				
				$output .= 'color:' . esc_attr( $color_tablet ) . ' !important; ';
			}
			
			if ( isset( $horizontal_offset_tablet ) && $horizontal_offset_tablet !== '' ) {
			
				$output .= 'left:' . esc_attr( $horizontal_offset_tablet ) . ' !important; ';
			}
			
			if ( isset( $vertical_offset_tablet ) && $vertical_offset_tablet !== '' ) {
			
				$output .= 'top:' . esc_attr( $vertical_offset_tablet ) . ' !important; ';
			}
		
		$output .= '}';
		
		$output .= getCloseButtonOriginPositionStyles( '_tablet', $pointoforigin_tablet );
		
	$output .= '}';
	
	
	$output .= '@media (max-width: ' . $responsive_phone_width . 'px){';
	
		$output .= '.overlay-customclose-btn-' . et_core_esc_previously( $post_id ) . ' {';
		
			if ( $customizeclosebtn ) {
				
				if ( !isset( $padding_phone ) || $padding_phone === '' || $padding_phone == 0 ) { $padding_phone = '0px'; }
				$output .= 'padding:' . esc_attr( $padding_phone ) . ' !important; ';
				
				if ( !isset( $borderradius_phone ) || $borderradius_phone === '' || $borderradius_phone == 0 ) { $borderradius_phone = '50%'; }
				$output .= '-moz-border-radius:' . esc_attr( $borderradius_phone ) . ' !important; ';
				$output .= '-webkit-border-radius:' . esc_attr( $borderradius_phone ) . ' !important; ';
				$output .= '-khtml-border-radius:' . esc_attr( $borderradius_phone ) . ' !important; ';
				$output .= 'border-radius:' . esc_attr( $borderradius_phone ) . ' !important; ';
				
				if ( !isset( $fontsize_phone ) || $fontsize_phone === '' ) { $fontsize_phone = '25px'; }
				$output .= 'font-size:' . esc_attr( $fontsize_phone ) . ' !important; ';
				$output .= '--dov-svg-size:' . esc_attr( $fontsize_phone ) . ' !important; ';
				
				if ( !isset( $bgcolor_phone ) || $bgcolor_phone === '' ) { $bgcolor_phone = 'transparent'; }
				$output .= 'background-color:' . esc_attr( $bgcolor_phone ) . ' !important; ';
				
				$output .= 'color:' . esc_attr( $color_phone ) . ' !important; ';
			}
			
			if ( isset( $horizontal_offset_phone ) && $horizontal_offset_phone !== '' ) {
			
				$output .= 'left:' . esc_attr( $horizontal_offset_phone ) . ' !important; ';
			}
			
			if ( isset( $vertical_offset_phone ) && $vertical_offset_phone !== '' ) {
			
				$output .= 'top:' . esc_attr( $vertical_offset_phone ) . ' !important; ';
			}
		
		$output .= '}';
		
		$output .= getCloseButtonOriginPositionStyles( '_phone', $pointoforigin_phone );
		
	$output .= '}';
	
	$output .= '</style>';
	
	if ( $is_divi5_enabled ) { 
	
		$output .= '<!-- /wp:paragraph -->';
	}
	
	return $output;
}

function getCloseButtonOriginPositionStyles( $device, $pointoforigin_ref ) {
	
	$css[ 'top_left' ] = 'body .divioverlay .overlay-close-container[data-pointoforigin' . $device . '="top_left"] {
		left:0;
		top:0;
		-webkit-transform: none;
		   -moz-transform: none;
			-ms-transform: none;
			 -o-transform: none;
				transform: none;
	}';

	$css[ 'top_center' ] = 'body .divioverlay .overlay-close-container[data-pointoforigin' . $device . '="top_center"] {
		right: auto;
		left: 50%;
		top: 0;
		-moz-transform: translate(-50%, -50%);
		-webkit-transform: translate(-50%, -50%);
		-o-transform: translate(-50%, -50%);
		transform: translate(-50%, 0%);
	}';

	$css[ 'top_right' ] = 'body .divioverlay .overlay-close-container[data-pointoforigin' . $device . '="top_right"] {
		left:auto;
		right:0;
		top:0;
		-webkit-transform: none;
		   -moz-transform: none;
			-ms-transform: none;
			 -o-transform: none;
				transform: none;
	}';

	$css[ 'bottom_left' ] = 'body .divioverlay .overlay-close-container[data-pointoforigin' . $device . '="bottom_left"] {
		left:0;
		top:auto;
		bottom:0;
		-webkit-transform: none;
		   -moz-transform: none;
			-ms-transform: none;
			 -o-transform: none;
				transform: none;
	}';
	
	$css[ 'bottom_center' ] = 'body .divioverlay .overlay-close-container[data-pointoforigin' . $device . '="bottom_center"] {
		right: auto;
		left: 50%;
		top: auto;
		bottom:0;
		-moz-transform: translate(-50%, -50%);
		-webkit-transform: translate(-50%, -50%);
		-o-transform: translate(-50%, -50%);
		transform: translate(-50%, 0%);
	}';
	
	$css[ 'bottom_right' ] = 'body .divioverlay .overlay-close-container[data-pointoforigin' . $device . '="bottom_right"] {
		left:auto;
		right:0;
		top:auto;
		bottom:0;
		-webkit-transform: none;
		   -moz-transform: none;
			-ms-transform: none;
			 -o-transform: none;
				transform: none;
	}';
	
	if ( !isset( $css[ $pointoforigin_ref ] ) ) {
		
		return;
	}
	
	$css = $css[ $pointoforigin_ref ];
	
	return $css;
}


function setHeightWidthSrc($s, $width, $height)
{
  return preg_replace(
    '@^<iframe\s*title="(.*)"\s*width="(.*)"\s*height="(.*)"\s*src="(.*?)"\s*(.*?)</iframe>$@s',
    '<iframe title="\1" width="' . $width . '" height="' . $height . '" src="\4?wmode=transparent" \5</iframe>',
    $s
  );
}


class DiviOverlaysCore {
	
	/**
	 * @var \WP_Filesystem_Base|null
	 */
	public static $wpfs;
	
	/**
	 * @var ET_Core_Data_Utils
	 */
	public static $data_utils;
	
	private static $slug = 'divioverlays-divi-custom-styles';
	
	private static $post_id;
	
	private static $ID = 0;
	
	private static $module_index = - 1;
	
	private static $global_is_divilife_post = false;
	
	private static $added_divilife_posts = false;
	
	public function __construct( $post_id = 0 ) {
		
		self::$ID = $post_id;
	}
	
	public static function start_order_class_name_suffix_map() {
	
		add_filter( 
			'et_builder_order_class_name_suffix_map', 
			array( 'DiviOverlaysCore', 'et_builder_order_class_name_suffix_map' ) 
		);
			
		add_filter( 
			'divi_module_wrapper_classnames_value', 
			array( 'DiviOverlaysCore', 'divi_module_wrapper_classnames_value' ) 
		);
	}
	
	public static function divi_module_wrapper_classnames_value( $module_classnames_value ) {
		
		if ( strlen( $module_classnames_value ) < 1 ) {
			
			return $module_classnames_value;
		}
		
		$dmp_prefix = '-divioverlays_' . self::$ID;
		$first_ocurrence = 1;
		$classname_wrapper_ref = '_wrapper';
		$classnames = explode( ' ', $module_classnames_value );
		
		if ( is_array( $classnames ) ) {
			
			foreach ( $classnames as $index => $class ) {
				
				$wrapper_ref_exists = strpos( $class, $classname_wrapper_ref );
				
				if ( $wrapper_ref_exists !== false ) {
					
					if ( $first_ocurrence ) {
						
						$first_ocurrence = 0;
						
					} else {
					
						$class = str_replace( '_wrapper', $dmp_prefix . '_wrapper', $class );
						
						$classnames[ $index ] = $class;
					}
				}
			}
			
			$classnames = implode( ' ', $classnames );
		}
		
		return $classnames;
	}
	
	public static function et_builder_order_class_name_suffix_map( $layout_map ) {
		
		$layout_map = [
				'default'          => '-divioverlays_' . self::$ID,
				'et_header_layout' => '-divioverlays_tb_header_' . self::$ID,
				'et_body_layout'   => '-divioverlays_tb_body_' . self::$ID,
				'et_footer_layout' => '-divioverlays_tb_footer_' . self::$ID,
		];
		
		return $layout_map;
	}
	
	public static function end_order_class_name_suffix_map() {
	
		remove_filter( 
			'et_builder_order_class_name_suffix_map', 
			array( 'DiviOverlaysCore', 'et_builder_order_class_name_suffix_map' ) 
		);
			
		remove_filter( 
			'divi_module_wrapper_classnames_value', 
			array( 'DiviOverlaysCore', 'divi_module_wrapper_classnames_value' ) 
		);
	}
	
	public static function override_builder_layout( $layout_class ) {
		
		$layout_class = array_filter( $layout_class, static function ( $element ) {
			
			return $element !== 'et-l--post';
		});
		
		return $layout_class;
	}
	
	public static function start_module_index_override() {
		
		if ( class_exists( 'ET_Builder_Element' ) ) {
			
			ET_Builder_Element::begin_theme_builder_layout( self::$ID );
		}

		add_filter(
			'et_pb_module_shortcode_attributes',
			array( 'DiviOverlaysCore', 'do_module_index_override' )
		);
	}
	
	public static function end_module_index_override() {
		
		if ( class_exists( 'ET_Builder_Element' ) ) {
			
			ET_Builder_Element::end_theme_builder_layout();
		}
		
		global $et_pb_predefined_module_index;
		
		$et_pb_predefined_module_index = '';
		
		remove_filter( 
			'et_pb_module_shortcode_attributes', 
			array( 'DiviOverlaysCore', 'do_module_index_override' ) 
		);
	}
	
	public static function do_module_index_override( $value = '' ) {
		global $et_pb_predefined_module_index;

		self::$module_index ++;
		$et_pb_predefined_module_index = sprintf(
			'%2$s-divioverlays_%1$s',
			self::$ID,
			self::$module_index
		);

		return $value;
	}

	public static function getRender( $post_id = NULL ) {
		
		try {
			
			if ( !is_numeric( $post_id ) ) {
				
				throw new InvalidArgumentException( 'DiviOverlaysCore::getRender > $post_id is not numeric');
			}
			
		} catch (Exception $e) {
		
			DiviOverlays::log( $e );
		}
		
		$post_data = get_post( $post_id );
		
		$content = $post_data->post_content;
		
		$render['post_data'] = $post_data;
		$render['output'] = $content;
		
		return $render;
	}

	public static function divi_display_options() {
		
		// Strip 'validate' key from settings as it is used server-side only.
		$default_settings = et_theme_builder_get_template_settings_options();
		foreach ( $default_settings as $group_key => $group ) {
			foreach ( $group['settings'] as $setting_key => $setting ) {
				unset( $default_settings[ $group_key ]['settings'][ $setting_key ]['validate'] );
			}
		}
		
		$groups = array( 
				'displayLocations' => $default_settings,
		);
		
		return $groups;
	}
	
	
	public static function virtual_modify_layout_footer_on_pre_initial_setup() {
		
		$is_front_end_request = \ET\Builder\FrontEnd\Assets\DynamicAssetsUtils::is_dynamic_front_end_request();
		
		if ( false === $is_front_end_request ) {
			
			if ( is_paged() 
				&& ( 'on' === et_get_option( 'divi_blog_style', 'off' ) 
					|| et_is_builder_plugin_active() ) 
				) {
						
				$is_front_end_request = true;
			}
		}
		
		if ( $is_front_end_request ) {

			add_filter( 'et_theme_builder_template_layouts', [ 'DiviOverlaysCore', 'modify_layout_footer' ], 0 );
		}
	}

	public static function modify_layout_footer( $layouts ) {
		
		if ( self::$added_divilife_posts ) {
			
			return $layouts;
		}
		
		$current_layout = \dlSharedEtFooterLayout::get_layouts( $layouts );
		
		// If new site or all Theme Builder settings and all templates were deleted,
		// treat it like Divi 4 until at least 1 Theme Builder template is created.
		if ( ! $current_layout 
			|| ( is_array( $current_layout ) && empty( $current_layout ) ) ) {
			
			DiviOverlays::$divi5_resetted = true;
			
			return $layouts;
		}
		
		// If there is no custom layout footer, use old Divi 4 method
		if ( 0 === $current_layout['et_footer_layout']['id'] ) {
			
			DiviOverlays::$divi5_resetted = true;
			
			return $layouts;
		}
		
		$layouts = $current_layout;
		
		self::$added_divilife_posts = false;
		
		$render = false;
		$ids = getAllDiviOverlays( $render );
		$posts = [];
		if ( !empty( $ids ) ) {
			
			$posts = self::getPostsContent( $ids );
		}
		
		foreach( $posts as $idx => $post ) {
			
			$post_id = $post->ID;
			$render = showOverlay( $post_id, $post );
			$posts[ $idx ]->post_content = $render;
		}
		
		if ( isset( $posts[0] ) ) {
			
			$divi_footer_content = \dlSharedEtFooterLayout::get_divi_footer_content();
			
			$current_sharedpostid = \dlSharedEtFooterLayout::get_current_sharedpostid( $layouts );
			
			$all_content = '';
			
			// post_content of Divi Layout Footer
			$layoutfooter = 0;
			$layoutfooter_content = '';
			
			if ( 0 !== $layouts['et_footer_layout']['id']
				&& true === $layouts['et_footer_layout']['enabled'] ) {
				
				$layoutfooter = get_post( $layouts['et_footer_layout']['id'] );
				
				if ( $layoutfooter ) {
					
					$layoutfooter_content = $layoutfooter->post_content;
				}
			}
			$layout_post = $layoutfooter;
			
			$all_content = $layoutfooter_content;
			if ( $layoutfooter 
				 && $layoutfooter->ID === $current_sharedpostid ) {
			
				$all_content = $divi_footer_content;
			}
			else {
				
				\dlSharedEtFooterLayout::set_divi_footer_content( $layoutfooter_content );
			}
			
			// post content of all our CPT posts
			$before = '';
			$after  = '';
			$plugin_name = DOV_CUSTOM_POST_TYPE;
			\dlSharedEtFooterLayout::add_posts( $posts, $plugin_name, $before, $after );
			
			// post content of shared posts
			$all_content = $all_content . \dlSharedEtFooterLayout::get_all_posts_content();
			
			// Add our cpt post as post reference to create a shared post
			if ( ! $layoutfooter ) {
				
				$layout_post = $posts[0];
				self::$global_is_divilife_post = true;
			}
			
			// Get or Create required post to trick Divi 5 dynamic assets
			$required_post_id = \dlSharedEtFooterLayout::get_create_required_post_layout(
				$layout_post->ID,
				$layouts,
				$all_content
			);
			
			if ( $layout_post instanceof \WP_Post ) {
				
				$layouts[ ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE ]['id'] = $required_post_id;
				$layouts[ ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE ]['enabled'] = true;
				$layouts[ ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE ]['override'] = true;
				$layouts[ ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE ]['global'] = false;
				
				self::$added_divilife_posts = true;
			}
		}
		
		return $layouts;
	}

	public static function remove_action_filters_on_layout_footer() {
		
		remove_action( 'wp', [ 'DiviOverlaysCore', 'virtual_modify_layout_footer_on_pre_initial_setup' ] );
		
		remove_filter( 'et_theme_builder_template_layouts', [ 'DiviOverlaysCore', 'modify_layout_footer' ] );
		
		remove_action( 'wp', [ 'DiviOverlaysCore', 'remove_action_filters_on_layout_footer' ] );
	}
	
	protected static function getPostsContent( array $ids = [] ) {
		
		$args = array(
			'post_type' => 'divi_overlay',
			'posts_per_page' => -1,
			'post_status' => 'publish',
			'post__in' => $ids,
			'cache_results'  => false
		);
		$query = new WP_Query( $args );
		
		$posts = $query->get_posts();
		
		return $posts;
	}
}


function _do_avoidRenderTags( $content = NULL, $restore = false ) {
	
	if ( !$content ) {
		
		return '';
	}
	
	try {
		
		if ( !$restore ) {
			
			$content = str_replace( '[et_pb_video', '[et_pb_video_divioverlaystemp', $content );
			$content = str_replace( '[/et_pb_video]', '[/et_pb_video_divioverlaystemp]', $content );
			
			$content = str_replace( '[et_pb_contact_form', '[et_pb_contact_form_divioverlaystemp', $content );
			$content = str_replace( '[/et_pb_contact_form]', '[/et_pb_contact_form_divioverlaystemp]', $content );
			
			$content = str_replace( '[woocommerce_checkout]', '[woocommerce_checkout_divioverlaystemp]', $content );
			$content = str_replace( '[et_pb_wc_add_to_cart', '[et_pb_wc_add_to_cart_divioverlaystemp]', $content );
			
			$content = str_replace( '[ultimatemember', '[ultimatemember_divioverlaystemp]', $content );
		
		} else {
			
			$content = str_replace( '[et_pb_video_divioverlaystemp', '[et_pb_video', $content );
			$content = str_replace( '[/et_pb_video_divioverlaystemp]', '[/et_pb_video]', $content );
			
			$content = str_replace( '[et_pb_contact_form_divioverlaystemp', '[et_pb_contact_form', $content );
			$content = str_replace( '[/et_pb_contact_form_divioverlaystemp]', '[/et_pb_contact_form]', $content );
			
			$content = str_replace( '[woocommerce_checkout_divioverlaystemp]', '[woocommerce_checkout]', $content );
			$content = str_replace( '[et_pb_wc_add_to_cart_divioverlaystemp', '[et_pb_wc_add_to_cart]', $content );
			
			$content = str_replace( '[ultimatemember_divioverlaystemp', '[ultimatemember]', $content );
		}
	
	} catch ( Exception $e ) {
	
		DiviOverlays::log( $e );
	}
	
	return $content;
}


function searchForDiviOverlays( $content = NULL ) {
	
	$divioverlays_in_content = array();
		
	if ( !$content ) {
		
		return $divioverlays_in_content;
	}
	
	// Old patterns
	$matches = array();
	$pattern = '/id="(.*?overlay_[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_overlay_ = $matches[1];
	
	$matches = array();
	$pattern = '/id="(.*?overlay_unique_id_[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_overlay_unique_id_ = $matches[1];
	
	$matches = array();
	$pattern = '/class="(.*?divioverlay\-[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_class_overlay = $matches[1];
	
	// New patterns
	$matches = array();
	$pattern = '/.*class\s*=\s*["\'].*divioverlay\-[0-9]+/';
	preg_match_all($pattern, $content, $matches);
	
	$found_overlays_byclass_2 = $matches[0];
	
	$matches = array();
	$pattern = '/href="\#(.*?overlay\-[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$found_overlays_byhrefhash = $matches[1];
	
	$matches = array();
	$pattern = '/url="#(.*?overlay\-[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$found_overlays_byurlhash = $matches[1];
	
	$matches = array();
	$pattern = '/(?=<[^>]+(?=[\s+\"\']overlay\-[0-9]+[\s+\"\']).+)([^>]+>)/';
	preg_match_all($pattern, $content, $matches);
	
	$found_overlays_onanyattr = $matches[0];
	
	$matches = array();
	$pattern = '/module_id="(.*?overlay_unique_id_[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$found_overlays_divimoduleid = $matches[1];
	
	$matches = array();
	$pattern = '/.*module_class\s*=\s*["\'].*divioverlay\-[0-9]+/';
	preg_match_all($pattern, $content, $matches);
	
	$found_overlays_divimoduleclass = $matches[0];
	
	// Divi 5 patterns
	$matches = array();
	$pattern = '/"id":"(.*?overlay_unique_id_[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_unique_id_divi5 = $matches[1];
	
	$matches = array();
	$pattern = '/"class":"(.*?divioverlay\-[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_class_divi5 = $matches[1];
	
	$matches = array();
	$pattern = '/"class":"(.*?divioverlays\-[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_class_divi5_2 = $matches[1];
	
	$matches = array();
	$pattern = '/"id":"(.*?overlay_unique_id_[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_class_divi5_3 = $matches[1];
	
	$matches = array();
	$pattern = '/"name":"class","value":"(.*?divioverlay\-[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_class_divi5_4 = $matches[1];
	
	$matches = array();
	$pattern = '/"name":"class","value":"(.*?divioverlays\-[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_class_divi5_5 = $matches[1];
	
	$matches = array();
	$pattern = '/"name":"id","value":"(.*?overlay_unique_id_[0-9]+)"/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_class_divi5_6 = $matches[1];
	
	$matches = array();
	$pattern = '/class=\\\u0022(.*?divioverlay\-[0-9]+)\\\u0022/';
	preg_match_all($pattern, $content, $matches);
	
	$overlays_divi5_7 = $matches[1];
	
	$matches = array();
	$pattern = '/id=\\\u0022(.*?overlay_unique_id_[0-9]+)\\\u0022/';
	preg_match_all( $pattern, $content, $matches );
	
	$overlays_divi5_8 = $matches[1];
	
	$divioverlays_found = array_merge( $overlays_overlay_, $overlays_overlay_unique_id_, $overlays_class_overlay, $found_overlays_byclass_2, $found_overlays_byhrefhash, $found_overlays_byurlhash, $found_overlays_onanyattr, $found_overlays_divimoduleid, $found_overlays_divimoduleclass, $overlays_unique_id_divi5, $overlays_class_divi5, $overlays_class_divi5_2, $overlays_class_divi5_3, $overlays_class_divi5_4, $overlays_class_divi5_5, $overlays_class_divi5_6, $overlays_divi5_7, $overlays_divi5_8 );
	
	if ( is_array( $divioverlays_found ) && count( $divioverlays_found ) > 0 ) {
		
		$divioverlays_in_content = array_flip( array_filter( array_map( 'prepareOverlays', $divioverlays_found ) ) );
	}
		
	return $divioverlays_in_content;
}


function getAllDiviOverlays( $render = true ) {
	
	if ( !function_exists( 'et_builder_d5_enabled' ) // Check Divi 5
		&& !class_exists( 'DiviExtension' ) ) { // Check Divi 4
		
		return;
	}
	
	$is_divi5_enabled = DiviOverlays::$is_divi5_enabled;
	
	if ( et_core_is_fb_enabled() && $is_divi5_enabled ) {
		
		return;
	}
	
	$render = ( $render === '' ) ? true : false;
	
	if ( ! defined( 'DOV_DIVI_RESPONSIVE_PREFS' ) ) {
		
		define( 'DOV_DIVI_RESPONSIVE_PREFS', et_fb_app_preferences() );
	}
	
	add_filter( 'body_class', function ( $classes )
	{
		$classes[] = 'divioverlays-active';
		return $classes;
		
	}, 20, 2 );
	
	$divi_prefs = DOV_DIVI_RESPONSIVE_PREFS;
	
	if ( function_exists( 'et_builder_d5_enabled' ) // Divi 5
		&& class_exists( 'ET\\Builder\\Framework\\Breakpoint\\Breakpoint' ) ) {
		
		$Breakpoint = new ET\Builder\Framework\Breakpoint\Breakpoint;
		
		$breakpoints = $Breakpoint::get_style_breakpoint_settings();
		
		$defaults_breakpoints = $Breakpoint::get_default_style_breakpoint_settings();
		
		$divi_prefs['responsive_tablet_width'] = [
			'default' => $defaults_breakpoints['tablet']['maxWidth']['value'],
			'value' => $breakpoints['tablet']['maxWidth']['value']
		];
		
		$divi_prefs['responsive_phone_width'] = [
			'default' => $defaults_breakpoints['tablet']['maxWidth']['value'],
			'value' => $breakpoints['phone']['maxWidth']['value']
		];
	}
	
	$responsive_maximum_width = floatval( $divi_prefs['responsive_maximum_width']['value'] );
	$responsive_tablet_width = floatval( $divi_prefs['responsive_tablet_width']['value'] );
	$responsive_phone_width = floatval( $divi_prefs['responsive_phone_width']['value'] );
	
	if ( $responsive_maximum_width == '' ) { $responsive_maximum_width = $divi_prefs['responsive_maximum_width']['default']; }
	if ( $responsive_tablet_width == '' ) { $responsive_tablet_width = $divi_prefs['responsive_tablet_width']['default']; }
	if ( $responsive_phone_width == '' ) { $responsive_phone_width = $divi_prefs['responsive_phone_width']['default']; }
	
	$responsive_min_width = $responsive_maximum_width + 1;
	
	if ( ! defined( 'DOV_RESPONSIVE_MIN_WIDTH' ) ) {
		
		define( 'DOV_RESPONSIVE_MIN_WIDTH', $responsive_min_width );
	}
	
	if ( ! defined( 'DOV_RESPONSIVE_MAX_WIDTH' ) ) {
		
		define( 'DOV_RESPONSIVE_MAX_WIDTH', $responsive_maximum_width );
	}
	
	if ( ! defined( 'DOV_RESPONSIVE_TABLET_WIDTH' ) ) {
		
		define( 'DOV_RESPONSIVE_TABLET_WIDTH', $responsive_tablet_width );
	}
	
	if ( ! defined( 'DOV_RESPONSIVE_PHONE_WIDTH' ) ) {
		
		define( 'DOV_RESPONSIVE_PHONE_WIDTH', $responsive_phone_width );
	}
	
	if ( $render === true ) {
		
		print '<script class="divioverlays-globalresponsivevalues">';
		print et_core_esc_previously( 'var dov_globalresponsivevalues = { min_width:' . ( $responsive_tablet_width + 1 ) . ', max_width:' . $responsive_maximum_width . ', tablet_width:' . $responsive_tablet_width . ', phone_width:' . $responsive_phone_width . ' };' );
		print '</script>';
	}
	
	/* Search Divi Overlay in current post */
	global $post;
	
	$overlays_in_post = array();
	
	if ( is_object( $post ) ) {
		
		try {
			
			if ( !$post ) {
				
				throw new InvalidArgumentException( 'getAllDiviOverlays() > Required var $post');
			}
			
			if ( ! isset( $post->ID ) ) {
				
				throw new InvalidArgumentException( 'getAllDiviOverlays() > Couldn\'t find property $post->ID');
			}
			
			$content = DiviOverlaysCore::getRender( $post->ID );
			
			$content = $content['output'];
		
		} catch (Exception $e) {
		
			DiviOverlays::log( $e );
			
			$content = '';
		}
		
		$overlays_in_post = searchForDiviOverlays( $content );
	}
	
	/* Search Divi Overlay in active menus */
	$theme_locations = get_nav_menu_locations();
	
	$overlays_in_menus = array();
	
	if ( is_array( $theme_locations ) && count( $theme_locations ) > 0 ) {
		
		$overlays_in_menus = array();
		
		foreach( $theme_locations as $theme_location => $theme_location_value ) {
			
			$menu = get_term( $theme_locations[$theme_location], 'nav_menu' );
			
			// menu exists?
			if( !is_wp_error($menu) && NULL !== $menu ) {
				
				$menu_term_id = $menu->term_id;
				
				// Support WPML for menus
				if ( function_exists( 'icl_object_id' ) ) {
					$menu_term_id = icl_object_id( $menu_term_id, 'nav_menu' );
				}
				
				$menu_items = wp_get_nav_menu_items( $menu_term_id );
				
				foreach ( (array) $menu_items as $key => $menu_item ) {
					
					$url = $menu_item->url;
					
					$extract_id = prepareOverlays( $url );
					
					if ( $extract_id ) {
						
						$overlays_in_menus[ $extract_id ] = 1;
					}
					
					/* Search Divi Overlay in menu classes */
					if ( isset( $menu_item->classes[0] ) && $menu_item->classes[0] != '' && count( $menu_item->classes ) > 0 ) {
						
						foreach ( $menu_item->classes as $key => $class ) {
							
							if ( $class != '' ) {
								
								$extract_id = prepareOverlays( $class );
								
								if ( $extract_id ) {
								
									$overlays_in_menus[ $extract_id ] = 1;
								}
							}
						}
					}
					
					/* Search Divi Overlay in Link Relationship (XFN) */
					if ( !empty( $menu_item->xfn ) ) {
						
						$extract_id = prepareOverlays( $menu_item->xfn );
						
						if ( $extract_id ) {
						
							$overlays_in_menus[ $extract_id ] = 1;
						}
					}
				}
			}
		}
	}
	
	$overlays_in_menus = array_filter( $overlays_in_menus );
	
	
	/* Search CSS Triggers in all Divi Overlays */
	global $wp_query;
	
	$args = array(
		'meta_key'   => 'post_css_selector',
		'meta_value' => '',
		'meta_compare' => '!=',
		'post_type' => DOV_CUSTOM_POST_TYPE,
		'cache_results'  => false,
		'posts_per_page' => -1
	);
	$query = new WP_Query( $args );
	
	$posts = $query->get_posts();
	
	$overlays_with_css_trigger = array();
	
	if ( isset( $posts[0] ) ) {
		
		if ( $render ) {
		
			print '<script type="text/javascript">var overlays_with_css_trigger = {';
		}
		
		foreach( $posts as $dv_post ) {
			
			$post_id = $dv_post->ID;
			
			$get_css_selector = get_post_meta( $post_id, 'post_css_selector' );
				
			$css_selector = $get_css_selector[0];
			
			if ( $css_selector != '' ) {
				
				if ( $render ) {
					
					print '\'' . et_core_esc_previously( $post_id ) . '\': \'' . et_core_esc_previously( $css_selector ) . '\',';
				}
				
				$overlays_with_css_trigger[ $post_id ] = $css_selector;
			}
		}
		
		if ( $render ) {
			
			print '};</script>';
		}
	}
	
	
	/* Search URL Triggers in all Divi Overlays */
	$args = array(
		'meta_key'   => 'post_enableurltrigger',
		'meta_value' => '1',
		'meta_compare' => '=',
		'post_type' => DOV_CUSTOM_POST_TYPE,
		'cache_results'  => false,
		'posts_per_page' => -1
	);
	$query = new WP_Query( $args );
	
	$posts = $query->get_posts();
	
	$overlays_with_url_trigger = array();
	
	if ( isset( $posts[0] ) ) {
		
		$display_in_current = false;
		
		foreach( $posts as $dv_post ) {
			
			$post_id = $dv_post->ID;
			
			$overlays_with_url_trigger[ $post_id ] = 1;
		}
	}
	$overlays_with_url_trigger = array_filter( $overlays_with_url_trigger );
	
	
	/* Add Overlays with Display Locations: Force render */
	$args = array(
		'meta_key'   => 'do_forcerender',
		'meta_value' => '1',
		'meta_compare' => '=',
		'post_type' => 'divi_overlay',
		'cache_results'  => false,
		'posts_per_page' => -1
	);
	$posts = get_posts( $args );
	
	$overlays_forcerender = array();
	
	if ( isset( $posts[0] ) ) {
		
		$display_in_current = false;
		
		foreach( $posts as $dv_post ) {
			
			$post_id = $dv_post->ID;
			
			$overlays_forcerender[ $post_id ] = 1;
		}
	}
	$overlays_forcerender = array_filter( $overlays_forcerender );
	
	
	/* Search Automatic Triggers in all Divi Overlays */
	
	// Server-Side Device Detection with Browscap
	require_once( plugin_dir_path( __FILE__ ) . 'php-libraries/Browscap/Browscap.php' );
	$browscap = new Browscap( plugin_dir_path( __FILE__ ) . '/php-libraries/Browscap/Cache/' );
	$browscap->doAutoUpdate = false;
	$current_browser = $browscap->getBrowser();
	
	$isMobileDevice = $current_browser->isMobileDevice;
	$isTabletDevice = $current_browser->isTablet;
	
	$overlays_with_automatic_trigger = array();
	
	$args = array(
		'meta_key'   => 'overlay_automatictrigger',
		'meta_value' => '',
		'meta_compare' => '!=',
		'post_type' => DOV_CUSTOM_POST_TYPE,
		'cache_results'  => false,
		'posts_per_page' => -1
	);
	$query = new WP_Query( $args );
	
	$posts = $query->get_posts();
	
	if ( isset( $posts[0] ) ) {
		
		if ( $render ) {
			
			print '<script type="text/javascript">var overlays_with_automatic_trigger = {';
		}
		
		foreach( $posts as $dv_post ) {
			
			$post_id = $dv_post->ID;
			
			$at_disablemobile = get_post_meta( $post_id, 'overlay_automatictrigger_disablemobile' );
			$at_disabletablet = get_post_meta( $post_id, 'overlay_automatictrigger_disabletablet' );
			$at_disabledesktop = get_post_meta( $post_id, 'overlay_automatictrigger_disabledesktop' );
			$onceperload = get_post_meta( $post_id, 'overlay_automatictrigger_onceperload', true );
			
			if ( isset( $onceperload[0] ) ) {
				
				$onceperload = $onceperload[0];
				
			} else {
				
				$onceperload = 1;
			}
			
			if ( isset( $at_disablemobile[0] ) ) {
				
				$at_disablemobile = $at_disablemobile[0];
				
			} else {
				
				$at_disablemobile = 1;
			}
			
			if ( isset( $at_disabletablet[0] ) ) {
				
				$at_disabletablet = $at_disabletablet[0];
				
			} else {
				
				$at_disabletablet = 0;
			}
			
			if ( isset( $at_disabledesktop[0] ) ) {
				
				$at_disabledesktop = $at_disabledesktop[0];
				
			} else {
				
				$at_disabledesktop = 0;
			}
			
			$printSettings = 1;
			if ( $at_disablemobile && $isMobileDevice ) {
				
				$printSettings = 0;
			}
			
			if ( $at_disablemobile && $isMobileDevice && $isTabletDevice ) {
				
				$printSettings = 1;
			}
			
			if ( $at_disabletablet && $isTabletDevice ) {
				
				$printSettings = 0;
			}
			
			if ( $at_disabledesktop && !$isMobileDevice && !$isTabletDevice ) {
				
				$printSettings = 0;
			}
			
			if ( $printSettings ) {
				
				$at_type = get_post_meta( $post_id, 'overlay_automatictrigger', true );
				$at_timed = get_post_meta( $post_id, 'overlay_automatictrigger_timed_value', true );
				$at_scroll_from = get_post_meta( $post_id, 'overlay_automatictrigger_scroll_from_value', true );
				$at_scroll_to = get_post_meta( $post_id, 'overlay_automatictrigger_scroll_to_value', true );
				
				if ( $at_type != '' ) {
					
					switch ( $at_type ) {
						
						case 'overlay-timed':
							$at_value = $at_timed;
						break;
						
						case 'overlay-scroll':
							$at_value = $at_scroll_from . ':' . $at_scroll_to;
						break;
						
						default:
							$at_value = $at_type;
					}
					
					$at_settings = wp_json_encode( array( 'at_type' => $at_type, 'at_value' => $at_value, 'at_onceperload' => $onceperload ) );
					
					if ( $render ) {
						
						print '\'' . et_core_esc_previously( $post_id ) . '\': \'' . et_core_esc_previously( $at_settings ) . '\',';
					}
					
					$overlays_with_automatic_trigger[ $post_id ] = $at_type;
				}
			}
		}
		
		if ( $render ) {
			
			print '};</script>';
		}
	}
	$overlays_with_automatic_trigger = array_filter( $overlays_with_automatic_trigger );
	
	
	/* Search in all Divi Layouts */
	$divioverlays_in_layouts = array();
	
	if ( function_exists( 'et_theme_builder_get_template_layouts' ) 
		 && ! $is_divi5_enabled ) {
		
		$layouts = et_theme_builder_get_template_layouts();
		
		$layout = '';
		
		$content = '';
		
		if ( is_array( $layouts ) && array_filter( $layouts ) ) {
			
			foreach( $layouts as $layout_type => $layout_ ) {
				
				if ( isset( $layout_['id'] ) && $layout_['enabled'] === true && $layout_['id'] !== 0 ) {
					
					$layout_id = $layout_['id'];
			
					$layout = get_post( $layout_id );
					
					if ( null !== $layout || $layout->post_type === $layout_type ) {
						
						$layout = _do_avoidRenderTags( $layout->post_content );
						
						$content .= $layout;
					}
				}
			}
			
			$content = stripStr( $content, '<iframe', '</iframe>' );
			$content = stripStr( $content, '<script', '</script>' );
			$content = stripStr( $content, '<style', '</style>' );
			
			$divioverlays_in_layouts = searchForDiviOverlays( $content );
		}
	}
	
	/* Ignore repeated ids and print overlays */
	$overlays = $overlays_in_post + $overlays_in_menus + $overlays_with_css_trigger + $overlays_with_url_trigger + $overlays_forcerender + $overlays_with_automatic_trigger + $divioverlays_in_layouts;
	
	// Do not render others overlays when current post is an overlay
	if ( is_object( $post ) && $post->post_type === 'divi_overlay' ) {
		
		$overlays = [ $post->ID ];
	}
	
	$total_overlays = count( $overlays );
	
	if ( $render && $total_overlays > 0 ) {
		
		print '<style id="divioverlay-styles"></style>';
		print '<div id="divioverlay-links"></div>';
		print '<div id="sidebar-overlay" class="hiddenMainContainer">';
	}
	
	$overlays_in_current = renderDiviOverlays( $overlays, $render );
	
	if ( $render && $total_overlays > 0 ) {
		
		print '</div>';
	}
	
	if ( $render && $total_overlays > 0 ) {
			
		?>
		<script type="text/javascript">
		var divioverlays_ajaxurl = "<?php print esc_url( home_url( '/' ) ); ?>"
		, divioverlays_us = "<?php print wp_create_nonce( 'divilife_divioverlays' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"
		, divioverlays_loadingimg = "<?php print et_core_intentionally_unescaped( plugins_url( '/', __FILE__ ) . 'assets/img/divilife-loader.svg', 'fixed_string' ) ?>";
		</script>
		<?php
		
		$gdpr = get_option( 'divilife_divioverlays_gdpr' );
		
		if ( isset( $gdpr ) ) {
			
			if ( $gdpr === 'on' ) {
				
				$gdpr = true;
				
			} else if ( $gdpr === '' ) {
				
				$gdpr = false;
			}
		}
		else {
			
			$gdpr = false;
		}
		
		$dov_url_animate = DOV_PLUGIN_URL . 'assets/css/animate.min.css';
		
		wp_register_style( 'divi-overlays-animate-style', $dov_url_animate, array(), '4.1.1', 'all' );
		wp_enqueue_style('divi-overlays-animate-style');
		
		wp_register_style( 'divi-overlays-customanimations', DOV_PLUGIN_URL . 'assets/css/custom_animations.css', array(), DOV_VERSION, 'all' );
		wp_enqueue_style('divi-overlays-customanimations');
		
		wp_register_style('divi-overlays-custom_style_css', DOV_PLUGIN_URL . 'assets/css/style.css', array(), DOV_VERSION, 'all' );
		wp_enqueue_style('divi-overlays-custom_style_css');
		
		wp_register_script('divi-overlays-exit-intent', DOV_PLUGIN_URL . 'assets/js/jquery.exitintent.js', array("jquery"), DOV_VERSION );
		wp_enqueue_script('divi-overlays-exit-intent');
		
		wp_register_script('divi-overlays-custom-js', DOV_PLUGIN_URL . 'assets/js/custom.js', array("jquery"), DOV_VERSION, true);
		wp_enqueue_script('divi-overlays-custom-js');
		
		remove_action( 'wp_body_open', 'getAllDiviOverlays', 1 );
		
		global $do_is_divi_as_plugin;
		if ( $do_is_divi_as_plugin === true ) {
			
			remove_action( 'wp_footer', 'getAllDiviOverlays', 1 );
		}
	}
	else {
		
		return $overlays_in_current;
	}
}


function stripStr($str, $start, $end) {
	
	if ( function_exists( 'mb_stripos' ) ) {
		
		while( ( $pos = mb_stripos( $str, $start ) ) !== false ) {
			
			$aux = mb_substr($str, $pos + mb_strlen( $start ) );
			$str = mb_substr($str, 0, $pos).mb_substr( $aux, mb_stripos( $aux, $end ) + mb_strlen( $end ) );
		}
	}
	else {
		
		while( ( $pos = stripos( $str, $start ) ) !== false ) {
			
			$aux = substr( $str, $pos + strlen( $start ) );
			$str = substr( $str, 0, $pos ).substr( $aux, stripos( $aux, $end ) + strlen( $end ) );
		}
	}

    return $str;
}


function renderDiviOverlays( $overlays, $render ) {
	
	$overlays_in_current = array();
	
	$is_divi5_enabled = DiviOverlays::$is_divi5_enabled;
	
	// If all Theme Builder settings and templates were deleted, 
	// use old Divi 4 method.
	if ( true === DiviOverlays::$divi5_resetted ) {
		
		DiviOverlays::$is_divi5_enabled = $is_divi5_enabled = false;
	}
	
	if ( is_array( $overlays ) && count( $overlays ) > 0 ) {
		
		global $post;
		
		$ref_id = 0;
		
		if ( function_exists( 'get_queried_object_id' ) && get_queried_object_id() > 0 ) {
			
			$current_post_id = get_queried_object_id();
		
		} else {
			
			$current_post_id = 0;
		
			$current_home_post_id = (int) get_option( 'page_on_front' );
			
			$is_home = is_home();
			
			if ( $current_home_post_id == 0 && !$is_home ) {
				
				$current_post_id = get_the_ID();
			}
		}
		
		if ( is_category() ) {
			
			$current_category_id = (int) get_queried_object_id();
		}
		else {
			
			$current_category_id = 0;
		}
		
		if ( is_tag() ) {
			
			$current_tag_id = (int) get_queried_object_id();
		}
		else {
			
			$current_tag_id = 0;
		}
		
		$post_id = $current_post_id;
		$is_preview          = is_preview() || is_et_pb_preview();
		$forced_in_footer    = $post_id && et_builder_setting_is_on( 'et_pb_css_in_footer', $post_id );
		$forced_inline       = ! $post_id || $is_preview || $forced_in_footer || et_builder_setting_is_off( 'et_pb_static_css_file', $post_id ) || et_core_is_safe_mode_active() || ET_GB_Block_Layout::is_layout_block_preview();
		
		if ( isset( $_GET['action'] ) && $_GET['action'] == 'divioverlays_getcontent' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		
			$forced_in_footer = $forced_inline = false;
		}
		
		// Get reference for overlay Divi styles
		if ( $current_post_id > 0 ) {
			
			$ref_id = $current_post_id;
		}
		else if ( $current_category_id > 0 ) {
			
			$ref_id = $current_category_id;
		}
		else if ( $current_tag_id > 0 ) {
			
			$ref_id = $current_tag_id;
		}
		
		
		$request = ET_Theme_Builder_Request::from_current();
		
		if ( null === $request ) {
			
			return '';
		}
		
		$type = $request->get_type();
		$subtype = $request->get_subtype();
		$id = $request->get_id();
		
		if ( '' === $subtype ) {
			
			$subtype = get_post_type( $id );
		}
		
		foreach( $overlays as $overlay_id => $idx ) {
			
			$applicable_templates = array();
			
			if ( get_post_status ( $overlay_id ) == 'publish' && is_numeric( $overlay_id ) ) {
				
				$display_in_current = false;
				
				$forcerender = get_post_meta( $overlay_id, 'do_forcerender' );
				
				if ( isset( $forcerender[0] ) && $forcerender[0] == '1' ) {
					
					$forcerender = true;
					
				} else {
					
					$forcerender = false;
				}
				
				if ( $forcerender === false ) {
				
				$templates = et_theme_builder_get_theme_builder_templates( true );
				$settings  = et_theme_builder_get_flat_template_settings_options();
				
				$useon = get_post_meta( $overlay_id, 'displaylocations_useon', false );
				$useon = isset( $useon[0] ) ? $useon[0] : array();
				$useon = is_array( $useon ) ? $useon : array();
				
				// Default values for Display Locations: useon
				if ( empty( $useon ) ) {
					
					$useon[0] = 'singular:post_type:page:all';
					$useon[1] = 'singular:post_type:post:all';
					$useon[2] = 'archive:taxonomy:category:all';
					$useon[3] = 'archive:all';
					$useon[4] = 'singular:post_type:product:all';
				}
				
				$useon = array_filter( $useon );
				
				$excludefrom = get_post_meta( $overlay_id, 'displaylocations_excludefrom', false );
				$excludefrom = isset( $excludefrom[0] ) ? $excludefrom[0] : array();
				$excludefrom = is_array( $excludefrom ) ? $excludefrom : array();
				$excludefrom = array_filter( $excludefrom );
				
				foreach ( $excludefrom as $setting_id ) {
					
					if ( divioverlays_fulfills_template_setting( $settings, $setting_id, $type, $subtype, $id ) ) {
						
						$continue = true;
						
						// Support WPML post
						$a_pieces = explode( ET_THEME_BUILDER_SETTING_SEPARATOR, $setting_id );
						
						if ( isset( $a_pieces[ 4 ] ) ) {
							
							$excluded_id = (int) $a_pieces[4];
							
							if ( $id !== $excluded_id ) {
								
								$continue = false;
							}
						}
						
						if ( true === $continue ) {
							
							continue 2;
						}
					}
				}
				
				$highest_priority = '';
				
				foreach ( $useon as $setting_id ) {
					
					$fulfill_subtype = $subtype;
					if ( 'woocommerce:shop' === $setting_id ) {
						
						$fulfill_subtype = 'product';
					}
					
					if ( divioverlays_fulfills_template_setting( $settings, $setting_id, $type, $fulfill_subtype, $id ) ) {
						$highest_priority = divioverlays_get_higher_priority_template_setting( $settings, $highest_priority, $setting_id, $request );
					}
				}
				
				if ( '' !== $highest_priority ) {
					
					$applicable_templates[] = array(
						'template'       => array(),
						'top_setting_id' => $highest_priority,
					);
				}
				
				$applicable_template = array_reduce( $applicable_templates, array( $request, 'reduce_get_template' ), array() );
				
				if ( ! empty( $applicable_template ) ) {
					
					$display_in_current = true;
				}
				
				// Conditions
				$displayConditions = get_post_meta( $overlay_id, 'dov_displayConditionsJSON', true );
				$is_displayable                        = true;
				$is_display_conditions_set             = ! empty( $displayConditions );
				$is_display_conditions_as_base64_empty = 'W10=' === $displayConditions;
				$has_display_conditions                = $is_display_conditions_set && ! $is_display_conditions_as_base64_empty;

				// Check if display_conditions attribute is defined, Decode the data and check if it is displayable.
				if ( $has_display_conditions ) {
					$display_conditions_json = base64_decode( $displayConditions ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode  -- The returned data is an array and necessary validation checks are performed.
				}
				
				if ( $has_display_conditions && false !== $display_conditions_json ) {
					
					require_once ET_BUILDER_DIR . 'module/field/Base.php';
					$display_conditions = json_decode( $display_conditions_json, true );
					$is_displayable     = \ET_Builder_Module_Fields_Factory::get( 'DisplayConditions' )->is_displayable( $display_conditions );
					
					$display_in_current = ( $is_displayable ) ? true : false;
				}
				
				}
				
				if ( $forcerender === true ) {
					
					$display_in_current = true;
				}
				
				if ( $display_in_current ) {
					
					$overlays_in_current[ $overlay_id ] = $overlay_id;
					
					if ( $render ) {
						
						if ( ( is_singular() && is_main_query() )
							|| ( is_archive() 
								&& !is_singular() 
								&& !in_the_loop() )
							|| ( !is_front_page() && is_home() )
							|| ( is_front_page() && is_home() )
							|| is_404()
							|| is_search() ) {
							
							// Divi 4 only
							if ( ! $is_divi5_enabled ) {
							
								$overlayIdAjaxEnabled = DiviOverlays::checkIfOverlayHasAjaxEnabled( $overlay_id );
								
								if ( false !== $overlayIdAjaxEnabled ) {
									
									add_filter( 'the_content', function( $filter_args ) use ( $overlayIdAjaxEnabled ) {
										
										return DiviOverlays::inject_moduleshelper( $filter_args, $overlayIdAjaxEnabled );
										
									}, 1 );
								}
							
								showOverlay( $overlay_id );
							}
						}
					}
				}
			}
		}
	}
	
	return $overlays_in_current;
}


/**
 * Get $a or $b depending on which template setting has a higher priority.
 * Handles cases such as category settings with equal priority but in a ancestor-child relationship.
 * Returns an empty string if neither setting is found.
 *
 * @since 4.0
 *
 * @param array  $flat_settings Flat settings.
 * @param string $a             First template setting.
 * @param string $b             Second template setting.
 *
 * @return string
 */
function divioverlays_get_higher_priority_template_setting( $flat_settings, $a, $b, $request ) {
	$map        = array_flip( array_keys( $flat_settings ) );
	$a_ancestor = divioverlays_get_setting_ancestor( $flat_settings, $a );
	$b_ancestor = divioverlays_get_setting_ancestor( $flat_settings, $b );
	$a_found    = ! empty( $a_ancestor );
	$b_found    = ! empty( $b_ancestor );

	if ( ! $a_found || ! $b_found ) {
		if ( $a_found ) {
			return $a;
		}

		if ( $b_found ) {
			return $b;
		}

		return '';
	}

	if ( $a_ancestor['priority'] !== $b_ancestor['priority'] ) {
		// Priorities are not equal - use a simple comparison.
		return $a_ancestor['priority'] >= $b_ancestor['priority'] ? $a : $b;
	}

	if ( $a_ancestor['id'] !== $b_ancestor['id'] ) {
		// Equal priorities, but the ancestors are not the same - use the order in $flat_settings
		// so we have a deterministic result even if $a and $b are swapped.
		return $map[ $a_ancestor['id'] ] <= $map[ $b_ancestor['id'] ] ? $a : $b;
	}

	// Equal priorities, same ancestor.
	$ancestor  = $a_ancestor;
	$a_pieces  = explode( ET_THEME_BUILDER_SETTING_SEPARATOR, $a );
	$b_pieces  = explode( ET_THEME_BUILDER_SETTING_SEPARATOR, $b );
	$separator = preg_quote( ET_THEME_BUILDER_SETTING_SEPARATOR, '/' );

	// Hierarchical post types are a special case by spec since we have to take hierarchy into account.
	// Test if the ancestor matches "singular:post_type:<post_type>:children:id:".
	$id_pieces  = array( 'singular', 'post_type', '[^' . $separator . ']+', 'children', 'id', '' );
	$term_regex = '/^' . implode( $separator, $id_pieces ) . '$/';

	if ( preg_match( $term_regex, $ancestor['id'] ) && is_post_type_hierarchical( $a_pieces[2] ) ) {
		$a_post_id = (int) $a_pieces[5];
		$b_post_id = (int) $b_pieces[5];

		$a_post_ancestors = get_post_ancestors( $a_post_id );
		$b_post_ancestors = get_post_ancestors( $b_post_id );

		if ( in_array( $a_post_id, $b_post_ancestors, true ) ) {
			// $b is a child of $a so it should take priority.
			return $b;
		}

		if ( in_array( $b_post_id, $a_post_ancestors, true ) ) {
			// $a is a child of $b so it should take priority.
			return $a;
		}

		// neither $a nor $b is an ancestor to the other - continue the comparisons.
	}

	// Term archive listings are a special case by spec since we have to take hierarchy into account.
	// Test if the ancestor matches "archive:taxonomy:<taxonomy>:term:id:".
	$id_pieces  = array( 'archive', 'taxonomy', '[^' . $separator . ']+', 'term', 'id', '' );
	$term_regex = '/^' . implode( $separator, $id_pieces ) . '$/';

	if ( preg_match( $term_regex, $ancestor['id'] ) && is_taxonomy_hierarchical( $a_pieces[2] ) ) {
		$a_term_id = $a_pieces[5];
		$b_term_id = $b_pieces[5];

		if ( term_is_ancestor_of( $a_term_id, $b_term_id, $a_pieces[2] ) ) {
			// $b is a child of $a so it should take priority.
			return $b;
		}

		if ( term_is_ancestor_of( $b_term_id, $a_term_id, $a_pieces[2] ) ) {
			// $a is a child of $b so it should take priority.
			return $a;
		}

		// neither $a nor $b is an ancestor to the other - continue the comparisons.
	}

	// Find the first difference in the settings and compare it.
	// The difference should be representing an id or a slug.
	foreach ( $a_pieces as $index => $a_piece ) {
		$b_piece = $b_pieces[ $index ];

		if ( $b_piece === $a_piece ) {
			continue;
		}

		if ( is_numeric( $a_piece ) ) {
			$prioritized = (float) $a_piece <= (float) $b_piece ? $a : $b;
		} else {
			$prioritized = strcmp( $a, $b ) <= 0 ? $a : $b;
		}

		/**
		 * Filters the higher prioritized setting in a given pair that
		 * has equal built-in priority.
		 *
		 * @since 4.2
		 *
		 * @param string $prioritized_setting
		 * @param string $setting_a
		 * @param string $setting_b
		 * @param ET_Theme_Builder_Request $request
		 */
		return apply_filters( 'et_theme_builder_prioritized_template_setting', $prioritized, $a, $b, $request );
	}

	// We should only reach this point if $a and $b are equal so it doesn't
	// matter which we return.
	return $a;
}


function divioverlays_fulfills_template_setting( $flat_settings, $setting_id, $type, $subtype, $id ) {
	
	$ancestor  = divioverlays_get_setting_ancestor( $flat_settings, $setting_id );
	$fulfilled = false;

	if ( ! empty( $ancestor ) && isset( $ancestor['validate'] ) && is_callable( $ancestor['validate'] ) ) {
		// @phpcs:ignore Generic.PHP.ForbiddenFunctions.Found
		$fulfilled = call_user_func(
			$ancestor['validate'],
			$type,
			$subtype,
			$id,
			explode( ET_THEME_BUILDER_SETTING_SEPARATOR, $setting_id )
		);
	}

	return $fulfilled;
}

function divioverlays_get_setting_ancestor( $flat_settings, $setting_id ) {
	
	$id = $setting_id;

	if ( ! isset( $flat_settings[ $id ] ) ) {
		// If the setting is not found, check if a valid parent exists.
		$parent_id = explode( ET_THEME_BUILDER_SETTING_SEPARATOR, $id );
		array_pop( $parent_id );
		$parent_id[] = '';
		$parent_id   = implode( ET_THEME_BUILDER_SETTING_SEPARATOR, $parent_id );
		$id          = $parent_id;
	}

	if ( ! isset( $flat_settings[ $id ] ) ) {
		// The setting is still not found - bail.
		return array();
	}

	return $flat_settings[ $id ];
}


add_action( 'wp_head', 'divioverlays_ajax_start_override_cssDiviIndexes' );
function divioverlays_ajax_start_override_cssDiviIndexes() {
	
	if ( isset( $_GET['divioverlays_id'] ) 
		&& isset( $_GET['action'] ) 
		&& isset( $_GET['security'] ) 
		&& $_GET['action'] == 'divioverlays_getcontent' ) {
			
		check_ajax_referer( 'divilife_divioverlays', 'security' );
		
		$error_message = esc_html__( 'Something went wrong, please refresh the page.', 'DiviOverlays' );
		
		$overlay_id = intval( sanitize_text_field( wp_unslash( $_GET['divioverlays_id'] ) ) );
		
		$enableajax = (int) get_post_meta( $overlay_id, 'do_enableajax', true );
		
		if ( 1 !== $enableajax ) {
			
			wp_die( et_core_esc_previously( $error_message ) );
		}
		
		$post_status = get_post_status( $overlay_id );
		
		if ( 'publish' !== $post_status ) {
			
			wp_die( et_core_esc_previously( $error_message ) );
		}
		
		$post_data = get_post( $overlay_id );
		
		if ( ! $post_data ) {
			
			wp_die( et_core_esc_previously( $error_message ) );
		}
		
		if ( $post_data->post_type !== 'divi_overlay' ) {
			
			wp_die( et_core_esc_previously( $error_message ) );
		}
		
		$DiviOverlaysCore = new DiviOverlaysCore( $post_data->ID );
		
		$et_builder_d5_enabled = false;
		if ( function_exists( 'et_builder_d5_enabled' ) ) { // Divi 5 exists?
			
			$et_builder_d5_enabled = et_builder_d5_enabled();
		}
		
		// Divi 4 CSS ref index override
		if ( !$et_builder_d5_enabled ) {
			
			$DiviOverlaysCore->start_module_index_override();
		}
		
		// Divi 5 CSS ref index override
		if ( $et_builder_d5_enabled ) {
			
			$DiviOverlaysCore->start_order_class_name_suffix_map();
		}
	}
}

add_action( 'wp_footer', 'divioverlays_getcontent' );
function divioverlays_getcontent() {
	
	if ( isset( $_GET['divioverlays_id'] ) 
		&& isset( $_GET['action'] ) 
		&& isset( $_GET['security'] ) 
		&& $_GET['action'] == 'divioverlays_getcontent' ) {
		
		global $wp_embed;
		
		check_ajax_referer( 'divilife_divioverlays', 'security' );
		
		$overlay_id = intval( sanitize_text_field( wp_unslash( $_GET['divioverlays_id'] ) ) );
		
		$enableajax = (int) get_post_meta( $overlay_id, 'do_enableajax', true );
		
		if ( 1 !== $enableajax ) {
			
			wp_die( et_core_esc_previously( $error_message ) );
		}
		
		$post_status = get_post_status( $overlay_id );
		
		if ( 'publish' !== $post_status ) {
			
			wp_die( et_core_esc_previously( $error_message ) );
		}
		
		$post_data = get_post( $overlay_id );
		
		if ( ! $post_data ) {
			
			wp_die( et_core_esc_previously( $error_message ) );
		}
		
		if ( $post_data->post_type !== 'divi_overlay' ) {
			
			wp_die( et_core_esc_previously( $error_message ) );
		}
		
		$post_content = $post_data->post_content;
		
		$wp_embed->post_ID = $post_data->ID;
		
		// Process the [embed] shortcodes
		$wp_embed->run_shortcode( $post_content );
		
		$DiviOverlaysCore = new DiviOverlaysCore( $post_data->ID );
		
		$et_builder_d5_enabled = false;
		if ( function_exists( 'et_builder_d5_enabled' ) ) { // Divi 5 exists?
			
			$et_builder_d5_enabled = et_builder_d5_enabled();
		}
		
		if ( ( function_exists( 'et_pb_is_pagebuilder_used' ) && 
			!et_pb_is_pagebuilder_used( get_the_ID() ) 
			&& !$et_builder_d5_enabled ) 
			|| !DiviOverlays::et_pb_is_pagebuilder_used( get_the_ID() ) 
			|| ( function_exists( 'is_product' ) && is_product() ) ) {
			
			$output = do_shortcode( $post_content );
			
			$maybe_gutenberg_format = preg_match( '/<!-- wp:/', $output );
			
			if ( $maybe_gutenberg_format ) {
				
				$output = apply_filters( 'the_content', $output );
			}
			
			$output = et_builder_get_layout_opening_wrapper() . $output . et_builder_get_layout_closing_wrapper();
			
		} else {
			
			if ( !$et_builder_d5_enabled ) {
			
				add_filter( 'et_builder_layout_class', array( 'DiviOverlaysCore', 'override_builder_layout' ), 10, 3 );
			}
		
			$output = apply_filters( 'the_content', $post_content  );
			
			$maybe_gutenberg_format = preg_match( '/<!-- wp:/', $output );
			
			if ( $maybe_gutenberg_format ) {
				
				$output = do_shortcode( $post_content );
			}
			
			if ( !$et_builder_d5_enabled ) {
				
				remove_filter( 'et_builder_layout_class', array( 'DiviOverlaysCore', 'override_builder_layout' ), 10, 3 );
			}
		}
		
		// Divi 4 CSS ref index override
		if ( !$et_builder_d5_enabled ) {
			
			$DiviOverlaysCore->end_module_index_override();
		}
		
		// Divi 5 CSS ref index override
		if ( $et_builder_d5_enabled ) {
			
			$DiviOverlaysCore->end_order_class_name_suffix_map();
		}
		
		print '<div id="divioverlay-content-ajax">' . et_core_esc_previously( $output ) . '</div>';
	}
}


function get_all_wordpress_menus(){
    return get_terms( 'nav_menu', array( 'hide_empty' => true ) ); 
}


function prepareOverlays( $key = NULL )
{
    if ( !$key ) {
        return NULL;
	}
	
    if ( is_array( $key ) ) {
        return NULL;
	}
	
	$overlay_id = '';
	
	// it is an url with hash overlay?
	if ( strpos( $key, "#overlay-" ) !== false ) {
		
		$exploded_url = explode( "#", $key );
		
		if ( isset( $exploded_url[1] ) ) {
			
			$key = str_replace( 'overlay-', '', $exploded_url[1] );
			
			$overlay_id = $key;
		}
	}
	
	if ( $overlay_id === '' || $overlay_id === null ) {
		
		$pos = 0;
		$pos1 = strpos( $key, 'unique_overlay_menu_id_' );
		$pos2 = strpos( $key, 'overlay_' );
		$pos3 = strpos( $key, 'unique_id_' );
		$pos4 = strpos( $key, 'divioverlay-' );
		$pos5 = strpos( $key, 'overlay_unique_id_' );
		
		if ( $pos1 !== false || $pos2 !== false || $pos3 !== false || $pos4 !== false || $pos5 !== false ) {
			
			if ( $pos1 > 0 ) {
				
				$pos = $pos1;
			}
			
			if ( $pos2 > 0 ) {
				
				$pos = $pos2;
			}
			
			if ( $pos3 > 0 ) {
				
				$pos = $pos3;
			}
			
			if ( $pos4 > 0 ) {
				
				$pos = $pos4;
			}
			
			if ( $pos5 > 0 ) {
				
				$pos = $pos5;
			}
			
			$key = substr( $key, $pos );
			$overlay_id = preg_replace( '/[^0-9.]/', '', $key );
		}
		else {
			
			return NULL;
		}
	}
	
    if ( $overlay_id === '' ) {
		
        return NULL;
	}
	
	if ( !overlayIsPublished( $overlay_id ) ) {
		
		return NULL;
	}
	
	return $overlay_id;
}

function overlayIsPublished( $key ) {
	
	$post = get_post_status( $key );
	
	if ( $post !== 'publish' ) {
		
		return FALSE;
	}
	
	return TRUE;
}
