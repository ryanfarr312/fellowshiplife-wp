<?php
/**
 * Module: Event Calendar class.
 *
 * @package MEE\Modules\EventPage
 * @since ??
 */

namespace MEE\Modules\EventPage;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use MEE\Modules\EventPage\EventPageTrait;

/**
 * `EventPage` is consisted of functions used for Event Calendar such as Front-End rendering, REST API Endpoints etc.
 *
 * This is a dependency class and can be used as a dependency for `DependencyTree`.
 *
 * @since ??
 */
class EventPage implements DependencyInterface {
	use EventPageTrait\RenderCallbackTrait;

	/**
	 * Loads `EventPage` and registers Front-End render callback and REST API Endpoints.
	 *
	 * @since ??
	 *
	 * @return void
	 */
	public function load() {
		$module_json_folder_path = DIVI_EVENT_CALENDAR_MODULES_JSON_PATH . 'event-page/';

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
							'render_callback' => [ EventPage::class, 'render_callback' ],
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

					// Register custom value expansion functions
					add_filter( 'divi.moduleLibrary.conversion.valueExpansionFunctionMap', [ EventPage::class, 'register_value_expansion_functions' ], 10, 1 );
					// Filter conversion map
					add_filter( 'divi.conversion.moduleLibrary.conversionMap', [ EventPage::class, 'filter_conversion_map' ], 10, 1 );
				} catch ( \Exception $e ) {
					// Log error but don't break the site
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( 'DECM EventPage: Module registration failed: ' . $e->getMessage() );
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
		$value_expansion_function_map['enableIconWhenIconPresent'] = [ EventPage::class, 'enable_icon_when_icon_present' ];
		
		return $value_expansion_function_map;
	}

	/**
	 * Value expansion function to enable button icon when icon is set.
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
		if ( 'diec_event_page' !== $module_name && 'decm/event-page' !== $module_name ) {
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
			// Check if icon is actually set
			$icon_value = $attrs['view_more_icon'] ?? '';
			if ( ! empty( $icon_value ) ) {
				return 'on';
			}
		} elseif ( 'add_to_calendar_button_use_icon' === $desktop_name ) {
			// Check if add to calendar button icon is set
			$icon_value = $attrs['add_to_calendar_button_icon'] ?? '';
			if ( ! empty( $icon_value ) ) {
				return 'on';
			}
		} elseif ( 'virtual_event_button_use_icon' === $desktop_name ) {
			// Check if virtual event button icon is set
			$icon_value = $attrs['virtual_event_button_icon'] ?? '';
			if ( ! empty( $icon_value ) ) {
				return 'on';
			}
		}

		// Otherwise return the original value (may be empty or 'off')
		return $value;
	}

	/**
	 * Filter conversion map.
	 *
	 * @since ??
	 *
	 * @param array $conversion_map Conversion map.
	 *
	 * @return array Filtered conversion map.
	 */
	public static function filter_conversion_map( array $conversion_map ): array {
		// Ensure D4 shortcode always maps to this D5 module.
		// Some migrations build the conversion map before all module outlines are discovered,
		// which can cause instances to fall back to "Shortcode Module".
		if ( ! isset( $conversion_map['diec_event_page'] ) ) {
			$conversion_map['diec_event_page'] = [
				'to'   => 'decm/event-page',
				'from' => [ 'diec_event_page' ],
			];
		} else {
			// Normalize to expected D5 module name.
			if ( empty( $conversion_map['diec_event_page']['to'] ) ) {
				$conversion_map['diec_event_page']['to'] = 'decm/event-page';
			}
		}

		return $conversion_map;
	}
}
