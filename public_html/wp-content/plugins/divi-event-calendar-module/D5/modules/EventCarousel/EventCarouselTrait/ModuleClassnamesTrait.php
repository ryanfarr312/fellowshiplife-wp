<?php
/**
 * EventCarousel::module_classnames().
 *
 * @package MEE\Modules\EventCarousel
 * @since ??
 */

namespace MEE\Modules\EventCarousel\EventCarouselTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Packages\Module\Options\Text\TextClassnames;

trait ModuleClassnamesTrait {

	/**
	 * Module classnames function for Dynamic module.
	 *
	 * This function is equivalent of JS function moduleClassnames located in
	 * src/components/calendar-module/module-classnames.ts.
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

		$columns_desktop = $attrs['columns']['innerContent']['desktop']['value'] ?? '1';
		$classnames_instance->add( decm_event_carousel_get_columns_class( $columns_desktop ), true );

		foreach ( decm_get_show_excerpt_hide_classnames( $attrs ) as $hide_class ) {
			$classnames_instance->add( $hide_class, true );
		}
	}

}
