<?php
/**
 * EventFilterParent::custom_css().
 *
 * @package MEE\Modules\EventFilterParent
 * @since ??
 */

namespace MEE\Modules\EventFilterParent\EventFilterParentTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

trait CustomCssTrait {

	/**
	 * Custom CSS fields
	 *
	 * This function is equivalent of JS const cssFields located in
	 * src/components/event-filter-parent/custom-css.ts.
	 *
	 * A minor difference with the JS const cssFields, this function did not have `label` property on each array item.
	 *
	 * @since ??
	 */
	public static function custom_css() {
		return \WP_Block_Type_Registry::get_instance()->get_registered( 'decm/event-filter-parent' )->customCssFields;
	}

}
