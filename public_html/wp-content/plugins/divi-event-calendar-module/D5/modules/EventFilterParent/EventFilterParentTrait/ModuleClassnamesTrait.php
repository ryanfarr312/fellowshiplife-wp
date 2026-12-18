<?php
/**
 * EventFilterParent::module_classnames().
 *
 * @package MEE\Modules\EventFilterParent
 * @since ??
 */

namespace MEE\Modules\EventFilterParent\EventFilterParentTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Packages\Module\Options\Text\TextClassnames;

trait ModuleClassnamesTrait {

	/**
	 * Module classnames function for Event Filter Parent.
	 *
	 * This function is equivalent of JS function moduleClassnames located in
	 * src/components/event-filter-parent/module-classnames.ts.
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

		$classnames_instance->add( 'decm_event_filter_parent', true );

		// Connection ID: same class Feed uses so loadFilter Method 1 can match Filter → Feed.
		$connection_id = $attrs['module_css_class']['innerContent']['desktop']['value'] ?? '';
		$connection_id = is_string( $connection_id ) ? trim( $connection_id ) : '';
		if ( '' !== $connection_id ) {
			$classnames_instance->add( 'connectionID+' . sanitize_html_class( $connection_id ), true );
		}
	}

}
