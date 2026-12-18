<?php
/**
 * Module: Events Display class.
 *
 * @package MEE\Modules\EventCalendar
 * @since ??
 */

namespace MEE\Modules\EventCalendar;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use MEE\Modules\EventCalendar\EventCalendarTrait;

/**
 * `EventCalendar` is consisted of functions used for Events Display such as Front-End rendering, REST API Endpoints etc.
 *
 * This is a dependency class and can be used as a dependency for `DependencyTree`.
 *
 * @since ??
 */
class EventCalendar implements DependencyInterface {
	use EventCalendarTrait\RenderCallbackTrait;
	use EventCalendarTrait\ModuleClassnamesTrait;
	use EventCalendarTrait\ModuleStylesTrait;
	use EventCalendarTrait\ModuleScriptDataTrait;

	/**
	 * Loads `EventCalendar` and registers Front-End render callback and REST API Endpoints.
	 *
	 * @since ??
	 *
	 * @return void
	 */
	public function load() {
		$module_json_folder_path = DIVI_EVENT_CALENDAR_MODULES_JSON_PATH . 'event-calendar/';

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
							'render_callback' => [ EventCalendar::class, 'render_callback' ],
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

						add_filter( 'divi.conversion.moduleLibrary.conversionMap', [ EventCalendar::class, 'filter_conversion_map' ], 10, 1 );
					}
				} catch ( \Exception $e ) {
					// Log error but don't break the site
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( 'DECM EventCalendar: Module registration failed: ' . $e->getMessage() );
					}
				}
			}
		);
	}

	/**
	 * Ensure D4 Event Calendar shortcodes always map to the D5 module during migration.
	 *
	 * @since 3.1.9
	 *
	 * @param array $conversion_map Conversion map.
	 * @return array
	 */
	public static function filter_conversion_map( array $conversion_map ): array {
		if ( ! isset( $conversion_map['decm_divi_event_calendar'] ) ) {
			$conversion_map['decm_divi_event_calendar'] = [
				'to'   => 'decm/event-calendar',
				'from' => [ 'decm_divi_event_calendar' ],
			];
		} elseif ( empty( $conversion_map['decm_divi_event_calendar']['to'] ) ) {
			$conversion_map['decm_divi_event_calendar']['to'] = 'decm/event-calendar';
		}

		return $conversion_map;
	}
}

