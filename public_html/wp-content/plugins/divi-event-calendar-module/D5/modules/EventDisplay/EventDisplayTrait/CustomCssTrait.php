<?php
/**
 * EventDisplay::custom_css().
 *
 * @package MEE\Modules\EventDisplay
 * @since ??
 */

namespace MEE\Modules\EventDisplay\EventDisplayTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

trait CustomCssTrait {

	/**
	 * Custom CSS fields
	 *
	 * This function is equivalent of JS const cssFields located in
	 * src/components/event-display/custom-css.ts.
	 *
	 * A minor difference with the JS const cssFields, this function did not have `label` property on each array item.
	 *
	 * @since ??
	 */
	public static function custom_css() {
		$block_type_registry = \WP_Block_Type_Registry::get_instance();
		$block_type = $block_type_registry->get_registered( 'decm/event-display' );
		
		// Check if block type is registered (plugin might be deactivated)
		if ( ! $block_type || ! isset( $block_type->customCssFields ) ) {
			// Return empty array if block is not registered to prevent fatal errors
			// This happens when the plugin is deactivated but the module is still referenced
			return [];
		}
		
		return $block_type->customCssFields;
	}

}
