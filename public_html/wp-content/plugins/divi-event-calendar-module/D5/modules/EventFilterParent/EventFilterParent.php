<?php
/**
 * Module: Event Filter Parent class.
 *
 * @package MEE\Modules\EventFilterParent
 * @since ??
 */

namespace MEE\Modules\EventFilterParent;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}


use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use MEE\Modules\EventFilterParent\EventFilterParentTrait;

/**
 * `EventFilterParent` is consisted of functions used for Event Filter Parent such as Front-End rendering, REST API Endpoints etc.
 *
 * This is a dependency class and can be used as a dependency for `DependencyTree`.
 *
 * @since ??
 */
class EventFilterParent implements DependencyInterface {
	use EventFilterParentTrait\RenderCallbackTrait;
	use EventFilterParentTrait\ModuleClassnamesTrait;
	use EventFilterParentTrait\ModuleStylesTrait;
	use EventFilterParentTrait\ModuleScriptDataTrait;

	/**
	 * Loads `EventFilterParent` and registers Front-End render callback and REST API Endpoints.
	 *
	 * @since ??
	 *
	 * @return void
	 */
	public function load() {
		$module_json_folder_path = DIVI_EVENT_CALENDAR_MODULES_JSON_PATH . 'event-filter-parent/';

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
							'render_callback' => [ EventFilterParent::class, 'render_callback' ],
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
				} catch ( \Exception $e ) {
					// Log error but don't break the site
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( 'DECM EventFilterParent: Module registration failed: ' . $e->getMessage() );
					}
				}
			}
		);
	}
}
