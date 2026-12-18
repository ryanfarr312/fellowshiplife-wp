<?php
/**
 * Module: Event Filter Child class.
 *
 * @package MEE\Modules\EventFilterChild
 * @since ??
 */

namespace MEE\Modules\EventFilterChild;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use MEE\Modules\EventFilterChild\EventFilterChildTrait;

/**
 * `EventFilterChild` is consisted of functions used for Event Filter Child such as Front-End rendering, REST API Endpoints etc.
 *
 * This is a dependency class and can be used as a dependency for `DependencyTree`.
 *
 * @since ??
 */
class EventFilterChild implements DependencyInterface {
	use EventFilterChildTrait\RenderCallbackTrait;
	use EventFilterChildTrait\ModuleClassnamesTrait;
	use EventFilterChildTrait\ModuleStylesTrait;

	/**
	 * Loads `EventFilterChild` and registers Front-End render callback and REST API Endpoints.
	 *
	 * @since ??
	 *
	 * @return void
	 */
	public function load() {
		$module_json_folder_path = DIVI_EVENT_CALENDAR_MODULES_JSON_PATH . 'child-module/';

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
							'render_callback' => [ EventFilterChild::class, 'render_callback' ],
						]
					);

					// Register custom value expansion functions for conversion
					add_filter( 'divi.moduleLibrary.conversion.valueExpansionFunctionMap', [ EventFilterChild::class, 'register_value_expansion_functions' ], 10, 1 );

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
				} catch ( \Exception $e ) {
					// Log error but don't break the site
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( 'DECM EventFilterChild: Module registration failed: ' . $e->getMessage() );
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
		// Register custom function to convert filter option names from D4 to D5 format
		$value_expansion_function_map['convertFilterOptionNames'] = [ EventFilterChild::class, 'convert_filter_option_names' ];
		
		return $value_expansion_function_map;
	}

	/**
	 * Convert filter option names from Divi 4 format to Divi 5 format.
	 * 
	 * D4 uses 'Date Range' and 'Order By' (with spaces), D5 uses 'DateRange' and 'OrderBy' (without spaces).
	 *
	 * @since ??
	 *
	 * @param string $value The filter option value from D4 (e.g., 'Date Range', 'Order By').
	 * @param array  $context Conversion context containing attrs, moduleName, desktopName, etc.
	 *
	 * @return string Converted filter option value (e.g., 'DateRange', 'OrderBy').
	 */
	public static function convert_filter_option_names( string $value, array $context = [] ): string {
		// Only process for this module
		$module_name = $context['moduleName'] ?? '';
		if ( 'decm_event_filter_child' !== $module_name && 'decm/child-module' !== $module_name ) {
			return $value;
		}

		// Map D4 filter option names to D5 format
		$filter_option_map = [
			'Date Range' => 'DateRange',
			'Order By' => 'OrderBy',
		];

		// Return converted value if mapping exists, otherwise return original value
		return $filter_option_map[ $value ] ?? $value;
	}
}
