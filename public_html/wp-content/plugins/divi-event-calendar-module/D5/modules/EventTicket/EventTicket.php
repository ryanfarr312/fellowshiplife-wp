<?php
/**
 * Module: Event Calendar class.
 *
 * @package MEE\Modules\EventTicket
 * @since ??
 */

namespace MEE\Modules\EventTicket;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use MEE\Modules\EventTicket\EventTicketTrait;

/**
 * `EventTicket` is consisted of functions used for Event Calendar such as Front-End rendering, REST API Endpoints etc.
 *
 * This is a dependency class and can be used as a dependency for `DependencyTree`.
 *
 * @since ??
 */
class EventTicket implements DependencyInterface {
	use EventTicketTrait\RenderCallbackTrait;

	/**
	 * Loads `EventTicket` and registers Front-End render callback and REST API Endpoints.
	 *
	 * @since ??
	 *
	 * @return void
	 */
	public function load() {
		$module_json_folder_path = DIVI_EVENT_CALENDAR_MODULES_JSON_PATH . 'event-ticket/';

		add_action(
			'init',
			function() use ( $module_json_folder_path ) {
				ModuleRegistration::register_module(
					$module_json_folder_path,
					[
						'render_callback' => [ EventTicket::class, 'render_callback' ],
					]
				);
			}
		);
	}
}
