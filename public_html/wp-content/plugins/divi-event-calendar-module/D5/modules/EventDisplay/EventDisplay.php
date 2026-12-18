<?php
/**
 * Module: Events Display class.
 *
 * @package MEE\Modules\EventDisplay
 * @since ??
 */

namespace MEE\Modules\EventDisplay;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use MEE\Modules\EventDisplay\EventDisplayTrait;

/**
 * `EventDisplay` is consisted of functions used for Events Display such as Front-End rendering, REST API Endpoints etc.
 *
 * This is a dependency class and can be used as a dependency for `DependencyTree`.
 *
 * @since ??
 */
class EventDisplay implements DependencyInterface {
	use EventDisplayTrait\RenderCallbackTrait;
	use EventDisplayTrait\ModuleClassnamesTrait;
	use EventDisplayTrait\ModuleStylesTrait;
	use EventDisplayTrait\ModuleScriptDataTrait;

	/**
	 * Loads `EventDisplay` and registers Front-End render callback and REST API Endpoints.
	 *
	 * @since ??
	 *
	 * @return void
	 */
	public function load() {
		$module_json_folder_path = DIVI_EVENT_CALENDAR_MODULES_JSON_PATH . 'event-display/';

		add_action(
			'init',
			function() use ( $module_json_folder_path ) {
				// Verify module files exist before registration
				if ( ! file_exists( $module_json_folder_path ) || ! file_exists( $module_json_folder_path . 'module.json' ) ) {
					return;
				}

				try {
					// Register the module
					$registered_module = ModuleRegistration::register_module(
						$module_json_folder_path,
						[
							'render_callback' => [ EventDisplay::class, 'render_callback' ],
						]
					);

					// Ensure conversion outline is processed early for backward compatibility detection
					// This is critical for Divi 5 to recognize the module as convertible
					if ( $registered_module ) {
						$metadata_file = $module_json_folder_path . 'module.json';
						$metadata = wp_json_file_decode( $metadata_file, [ 'associative' => true ] );
						
						if ( $metadata && isset( $metadata['name'] ) ) {
							$conversion_outline_file = $module_json_folder_path . 'conversion-outline.json';
							
							// Process conversion outline immediately to register it in the conversion map
							// This ensures Divi 5 detects the module as convertible
							if ( file_exists( $conversion_outline_file ) ) {
								ModuleRegistration::process_conversion_outline( $metadata, $conversion_outline_file );
							}
						}
					}

					// Add filter to automatically enable button icon when view_more_icon is set
					// Register custom value expansion function for view_more_use_icon
					add_filter( 'divi.moduleLibrary.conversion.valueExpansionFunctionMap', [ EventDisplay::class, 'register_value_expansion_functions' ], 10, 1 );
					// Filter conversion map
					add_filter( 'divi.conversion.moduleLibrary.conversionMap', [ EventDisplay::class, 'filter_conversion_map' ], 10, 1 );
				} catch ( \Exception $e ) {
					// Log error but don't break the site
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( 'DECM EventDisplay: Module registration failed: ' . $e->getMessage() );
					}
				}
			}
		);
	}

	/**
	 * Register custom value expansion functions for conversion.
	 *
	 * @since ??
	 *
	 * @param array $value_expansion_function_map Value expansion function map.
	 *
	 * @return array Filtered value expansion function map.
	 */
	public static function register_value_expansion_functions( array $value_expansion_function_map ): array {
		// Register custom function to enable icon when view_more_icon is present
		$value_expansion_function_map['enableIconWhenIconPresent'] = [ EventDisplay::class, 'enable_icon_when_icon_present' ];
		// Normalize legacy D4 checkbox strings (e.g. "12|34") into D5 array values.
		$value_expansion_function_map['convertLegacyCheckboxValuesToArray'] = [ EventDisplay::class, 'convert_legacy_checkbox_values_to_array' ];
		// Map legacy D4 excerpt content values to D5 values.
		$value_expansion_function_map['convertLegacyExcerptContentValue'] = [ EventDisplay::class, 'convert_legacy_excerpt_content_value' ];
		// Normalize legacy D4 excerpt length values.
		$value_expansion_function_map['convertLegacyExcerptLengthValue'] = [ EventDisplay::class, 'convert_legacy_excerpt_length_value' ];
		// D4 left image_aspect_ratio empty when unset; map to D5 "Original As Uploaded".
		$value_expansion_function_map['convertLegacyImageAspectRatioValue'] = [ EventDisplay::class, 'convert_legacy_image_aspect_ratio_value' ];
		// Normalize legacy D4 event selection values (including hidden use_current_loop toggle).
		$value_expansion_function_map['convertLegacyEventSelectionValue'] = [ EventDisplay::class, 'convert_legacy_event_selection_value' ];
		// Map D4 list_layout / layout_type slugs to D5 layout_type values.
		$value_expansion_function_map['convertLegacyListLayoutValue'] = [ EventDisplay::class, 'convert_legacy_list_layout_value' ];

		return $value_expansion_function_map;
	}

	/**
	 * Convert legacy D4 list_layout / layout_type values to D5 layout_type slugs.
	 *
	 * @param mixed $value Legacy value from D4 attributes or presets.
	 *
	 * @return string
	 */
	public static function convert_legacy_list_layout_value( $value ): string {
		$normalized = function_exists( 'decm_event_display_normalize_list_layout_type' )
			? decm_event_display_normalize_list_layout_type( $value )
			: ( is_string( $value ) ? $value : '' );

		if ( '' === $normalized || 'off' === $normalized ) {
			return function_exists( 'decm_event_display_default_list_layout_type' )
				? decm_event_display_default_list_layout_type()
				: 'callout_image_detail';
		}

		return $normalized;
	}

	/**
	 * Convert legacy D4 checkbox values (pipe/comma/json formats) into an array for D5.
	 *
	 * @param mixed $value Legacy value from D4 attributes.
	 *
	 * @return array|string
	 */
	public static function convert_legacy_checkbox_values_to_array( $value ) {
		if ( is_array( $value ) ) {
			return array_values( array_filter( array_map( 'strval', $value ), static function ( $item ) {
				return '' !== trim( (string) $item );
			} ) );
		}

		if ( null === $value ) {
			return [];
		}

		$string_value = trim( (string) $value );
		if ( '' === $string_value ) {
			return [];
		}

		$decoded = json_decode( $string_value, true );
		if ( is_array( $decoded ) ) {
			return array_values( array_filter( array_map( 'strval', $decoded ), static function ( $item ) {
				return '' !== trim( (string) $item );
			} ) );
		}

		$normalized = str_replace( '|', ',', $string_value );
		$parts      = array_map( 'trim', explode( ',', $normalized ) );

		return array_values( array_filter( $parts, static function ( $item ) {
			return '' !== $item;
		} ) );
	}

	/**
	 * Convert legacy D4 excerpt_content values to D5 equivalents.
	 *
	 * D4: excerpt_show | _show
	 * D5: show_excerpt | show_desc
	 *
	 * @param string $value Legacy value from D4 attributes.
	 *
	 * @return string
	 */
	public static function convert_legacy_excerpt_content_value( string $value ): string {
		$normalized = trim( $value );

		if ( 'excerpt_show' === $normalized ) {
			return 'show_excerpt';
		}

		if ( '_show' === $normalized ) {
			return 'show_desc';
		}

		return $normalized;
	}

	/**
	 * Convert legacy excerpt length values to a valid D5 excerpt length string.
	 *
	 * Legacy "excerpt" values may be numeric or boolean-like flags.
	 *
	 * @param mixed $value Legacy excerpt value.
	 *
	 * @return string
	 */
	public static function convert_legacy_excerpt_length_value( $value ): string {
		if ( is_numeric( $value ) ) {
			return (string) absint( $value );
		}

		$normalized = strtolower( trim( (string) $value ) );
		if ( '' === $normalized || in_array( $normalized, [ 'false', 'off', '0', 'no' ], true ) ) {
			return '';
		}

		if ( in_array( $normalized, [ 'true', 'on', '1', 'yes' ], true ) ) {
			return '270';
		}

		return $normalized;
	}

	/**
	 * Convert legacy D4 image_aspect_ratio values to D5 equivalents.
	 *
	 * D4 had no default; an empty value meant no fixed aspect ratio (original upload size).
	 *
	 * @param string $value Legacy value from D4 attributes.
	 *
	 * @return string
	 */
	public static function convert_legacy_image_aspect_ratio_value( string $value ): string {
		$normalized = trim( $value );

		if ( '' === $normalized ) {
			return 'unset';
		}

		return $normalized;
	}

	/**
	 * Normalize legacy D4 event_selection values for D5 migration.
	 *
	 * Handles empty event_selection with legacy use_current_loop / featured_events toggles,
	 * and maps legacy "true" to featured_events.
	 *
	 * @param string $value   Legacy event_selection value from D4.
	 * @param array  $context Conversion context containing attrs.
	 *
	 * @return string
	 */
	public static function convert_legacy_event_selection_value( string $value, array $context = [] ): string {
		$attrs      = $context['attrs'] ?? [];
		$normalized = trim( $value );

		if ( 'true' === $normalized ) {
			return 'featured_events';
		}

		$allowed = array(
			'all_event',
			'custom_event',
			'specific_events',
			'featured_events',
			'use_current_loop',
			'use_current_loop_series',
			'related_event',
		);

		if ( '' !== $normalized && in_array( $normalized, $allowed, true ) ) {
			return $normalized;
		}

		$use_current_loop = $attrs['use_current_loop'] ?? '';
		if ( in_array( $use_current_loop, array( 'on', 'true', '1', 1, true ), true ) ) {
			return 'use_current_loop';
		}

		$featured_events = $attrs['featured_events'] ?? '';
		if ( in_array( $featured_events, array( 'on', 'true', '1', 1, true ), true ) ) {
			return 'featured_events';
		}

		// D4 default when nothing was saved explicitly.
		return 'use_current_loop';
	}

	/**
	 * Value expansion function to enable button icon when icon is set.
	 * This function is called during conversion when processing button icon enable toggles.
	 * It checks if the corresponding icon field is set in the original D4 attributes and returns 'on' if it is.
	 *
	 * @since ??
	 *
	 * @param string $value The value of the icon enable toggle from D4 (may be empty).
	 * @param array  $context Conversion context containing attrs, moduleName, desktopName, etc.
	 *
	 * @return string 'on' if icon is set, otherwise returns the original value.
	 */
	public static function enable_icon_when_icon_present( string $value, array $context = [] ): string {
		// Only process for this module
		$module_name = $context['moduleName'] ?? '';
		if ( 'decm_event_display' !== $module_name && 'decm/event-display' !== $module_name ) {
			return $value;
		}

		// If value is already set (not empty), return it
		if ( ! empty( $value ) && 'on' === $value ) {
			return $value;
		}

		// Get the field name being converted to determine which icon field to check
		$desktop_name = $context['desktopName'] ?? '';
		$attrs = $context['attrs'] ?? [];
		
		// Check which button icon field to look for based on the field being converted
		if ( 'view_more_use_icon' === $desktop_name ) {
			// In D4, custom_view_more='on' enables the button customization including icon
			// If custom_view_more is 'on', the icon toggle should be enabled
			$custom_view_more = $attrs['custom_view_more'] ?? '';
			if ( 'on' === $custom_view_more ) {
				// Check if icon is actually set
				$icon_value = $attrs['view_more_icon'] ?? $attrs['view_more_icons_list'] ?? '';
				if ( ! empty( $icon_value ) ) {
					return 'on';
				}
			}
			// Also check if icon was set directly (even if custom_view_more is off)
			$icon_value = $attrs['view_more_icon'] ?? $attrs['view_more_icons_list'] ?? '';
			if ( ! empty( $icon_value ) ) {
				return 'on';
			}
		} elseif ( 'ajax_load_more_button_use_icon' === $desktop_name ) {
			// In D4, custom_ajax_load_more_button='on' enables the button customization including icon
			// If custom_ajax_load_more_button is 'on', the icon toggle should be enabled
			$custom_ajax_load_more = $attrs['custom_ajax_load_more_button'] ?? '';
			if ( 'on' === $custom_ajax_load_more ) {
				// Check if icon is actually set
				$icon_value = $attrs['ajax_load_more_button_icon'] ?? $attrs['ajax_load_more_icons_list'] ?? '';
				if ( ! empty( $icon_value ) ) {
					return 'on';
				}
			}
			// Also check if icon was set directly (even if custom_ajax_load_more_button is off)
			$icon_value = $attrs['ajax_load_more_button_icon'] ?? $attrs['ajax_load_more_icons_list'] ?? '';
			if ( ! empty( $icon_value ) ) {
				return 'on';
			}
		} else {
			// Unknown field, return original value
			return $value;
		}

		// Otherwise return the original value (may be empty or 'off')
		return $value;
	}

	/**
	 * Filter conversion map.
	 * Note: We use value expansion function and direct attribute modification
	 * instead of post-conversion processor since that's not supported.
	 *
	 * @since ??
	 *
	 * @param array $conversion_map Conversion map.
	 *
	 * @return array Filtered conversion map.
	 */
	public static function filter_conversion_map( array $conversion_map ): array {
		return $conversion_map;
	}
}
