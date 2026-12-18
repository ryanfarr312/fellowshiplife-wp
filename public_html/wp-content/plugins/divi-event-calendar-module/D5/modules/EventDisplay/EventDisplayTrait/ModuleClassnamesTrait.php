<?php
/**
 * EventDisplay::module_classnames().
 *
 * @package MEE\Modules\EventDisplay
 * @since ??
 */

namespace MEE\Modules\EventDisplay\EventDisplayTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Packages\Module\Options\Text\TextClassnames;

trait ModuleClassnamesTrait {

	/**
	 * Module classnames function for Events Display.
	 *
	 * This function is equivalent of JS function moduleClassnames located in
	 * src/components/event-display/module-classnames.ts.
	 *
	 * @since ??
	 *
	 * @param array $args {
	 *     An array of arguments.
	 *
	 *     @type object $classnamesInstance Instance of ET\Builder\Packages\Module\Layout\Components\Classnames.
	 *     @type array  $attrs              Block attributes data that being rendered.
	 * }
	 */
	public static function module_classnames( $args ) {
		$classnames_instance = $args['classnamesInstance'];
		$attrs               = $args['attrs'];

		$text_options_classnames = TextClassnames::text_options_classnames( $attrs['module']['advanced']['text'] ?? [] );

		if ( $text_options_classnames ) {
			$classnames_instance->add( $text_options_classnames, true );
		}

		$classnames_instance->add( 'decm_event_display', true );

		foreach ( decm_get_show_excerpt_hide_classnames( $attrs ) as $hide_class ) {
			$classnames_instance->add( $hide_class, true );
		}

		foreach ( decm_get_show_pagination_hide_classnames( $attrs ) as $hide_class ) {
			$classnames_instance->add( $hide_class, true );
		}

		if ( function_exists( 'decm_get_all_details_hide_classnames' ) ) {
			foreach ( decm_get_all_details_hide_classnames( $attrs ) as $hide_class ) {
				$classnames_instance->add( $hide_class, true );
			}
		}
	}

}
