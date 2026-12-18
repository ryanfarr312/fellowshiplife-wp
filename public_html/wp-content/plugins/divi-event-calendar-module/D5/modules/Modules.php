<?php
/**
 * Register all modules with dependency tree.
 *
 * @package MEE\Modules
 * @since ??
 */

namespace MEE\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}


use MEE\Modules\EventFilterChild\EventFilterChild;
use MEE\Modules\EventFilterParent\EventFilterParent;
use MEE\Modules\EventDisplay\EventDisplay;
use MEE\Modules\EventCalendar\EventCalendar;
use MEE\Modules\EventCarousel\EventCarousel;
use MEE\Modules\EventPage\EventPage;
use MEE\Modules\EventTicket\EventTicket;
use MEE\Modules\EventSubscriber\EventSubscriber;

add_action(
	'divi_module_library_modules_dependency_tree',
	function ( $dependency_tree ) {
		$dependency_tree->add_dependency( new EventFilterParent() );
		$dependency_tree->add_dependency( new EventFilterChild() );
		$dependency_tree->add_dependency( new EventDisplay() );
		$dependency_tree->add_dependency( new EventCalendar() );
		$dependency_tree->add_dependency( new EventCarousel() );
		$dependency_tree->add_dependency( new EventPage() );
		$dependency_tree->add_dependency( new EventTicket() );
		$dependency_tree->add_dependency( new EventSubscriber() );
	}
);
