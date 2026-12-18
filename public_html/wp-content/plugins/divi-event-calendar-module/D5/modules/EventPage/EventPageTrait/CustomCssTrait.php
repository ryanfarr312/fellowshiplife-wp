<?php
/**
 * EventPage::custom_css().
 *
 * @package MEE\Modules\EventPage
 * @since ??
 */

namespace MEE\Modules\EventPage\EventPageTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

trait CustomCssTrait {

	/**
	 * Custom CSS fields
	 *
	 * This function is equivalent of JS const cssFields located in
	 * src/components/event-page/custom-css.ts.
	 *
	 * @since ??
	 *
	 * @return array
	 */
	public static function custom_css() {
		$block_type_registry = \WP_Block_Type_Registry::get_instance();
		$block_type          = $block_type_registry->get_registered( 'decm/event-page' );

		if ( ! $block_type || ! isset( $block_type->customCssFields ) ) {
			return [];
		}

		return $block_type->customCssFields;
	}

}
