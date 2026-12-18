<?php
/**
 * Module: Event Calendar class.
 *
 * @package MEE\Modules\EventSubscriber
 * @since ??
 */

namespace MEE\Modules\EventSubscriber;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use MEE\Modules\EventSubscriber\EventSubscriberTrait;

/**
 * `EventSubscriber` is consisted of functions used for Event Calendar such as Front-End rendering, REST API Endpoints etc.
 *
 * This is a dependency class and can be used as a dependency for `DependencyTree`.
 *
 * @since ??
 */
class EventSubscriber implements DependencyInterface {
	use EventSubscriberTrait\RenderCallbackTrait;

	/**
	 * Loads `EventSubscriber` and registers Front-End render callback and REST API Endpoints.
	 *
	 * @since ??
	 *
	 * @return void
	 */
	public function load() {
		$module_json_folder_path = DIVI_EVENT_CALENDAR_MODULES_JSON_PATH . 'event-subscriber/';

		add_action(
			'init',
			function() use ( $module_json_folder_path ) {
				ModuleRegistration::register_module(
					$module_json_folder_path,
					[
						'render_callback' => [ EventSubscriber::class, 'render_callback' ],
					]
				);
			}
		);
	}
}
