<?php
/**
 * Shared filter style helpers for parent/child cascade (child first, parent second).
 *
 * @package MEE\Modules\EventFilterParent
 * @since ??
 */

namespace MEE\Modules\EventFilterParent\EventFilterParentTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use WP_Block_Type_Registry;

trait FilterStylesTrait {

	/**
	 * CSS selectors for parent Filters design settings.
	 *
	 * @param string $order_class Parent module order class.
	 *
	 * @return string
	 */
	public static function filters_style_selector( string $order_class ): string {
		return "{$order_class} .dec-filter-bar .dec-filter-label, {$order_class} .dec-filter-header .dec-filter-search__input, {$order_class} .dec-filter-event-category-inline";
	}

	/**
	 * Style props for parent Filters decoration groups.
	 *
	 * @param string $order_class Parent module order class.
	 *
	 * @return array
	 */
	private static function parent_filters_style_props( string $order_class ): array {
		$selector = self::filters_style_selector( $order_class );

		return [
			'spacing'    => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
			'font'       => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
			'background' => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
			'border'     => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
			'boxShadow'  => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
		];
	}

	/**
	 * Keep Reset inline on the left. Center and right shift only that control.
	 *
	 * @param array $params Style declaration parameters.
	 *
	 * @return string
	 */
	public static function reset_button_alignment_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? null;
		$alignment  = '';

		if ( is_array( $attr_value ) && ! empty( $attr_value['textAlign'] ) && is_string( $attr_value['textAlign'] ) ) {
			$alignment = $attr_value['textAlign'];
		} elseif ( is_string( $attr_value ) ) {
			$alignment = $attr_value;
		}

		switch ( $alignment ) {
			case 'left':
				return 'display: inline-block !important; width: auto !important; margin-left: 0 !important; margin-right: 0 !important;';
			case 'center':
				return 'display: block !important; width: fit-content !important; margin-left: auto !important; margin-right: auto !important;';
			case 'right':
				return 'display: block !important; width: fit-content !important; margin-left: auto !important; margin-right: 0 !important;';
			case 'justify':
				return 'display: block !important; width: 100% !important; margin-left: 0 !important; margin-right: 0 !important;';
			default:
				return '';
		}
	}

	/**
	 * Style props for the Reset Button font group.
	 *
	 * @param string $order_class Parent module order class.
	 *
	 * @return array
	 */
	private static function reset_button_style_props( string $order_class ): array {
		$selector = "{$order_class} .dec-filter-remove_class";

		return [
			'font' => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
		];
	}

	/**
	 * Style props for parent Filter Search Button spacing.
	 *
	 * @param string $order_class Parent module order class.
	 *
	 * @return array
	 */
	private static function parent_filter_search_button_style_props( string $order_class ): array {
		$selector = "{$order_class} .dec-search-filter-button";

		return [
			'spacing'    => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
			'font'       => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
			'background' => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
			'border'     => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
			'boxShadow'  => [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $selector ],
					'tablet'  => [ 'value' => $selector ],
					'phone'   => [ 'value' => $selector ],
				],
			],
		];
	}

	/**
	 * Build ModuleElements instance for parent attrs (used from child styles).
	 *
	 * @param array $args                       Child module_styles args.
	 * @param array $parent_attrs_with_default  Merged parent attrs.
	 *
	 * @return ModuleElements|null
	 */
	private static function create_parent_module_elements( array $args, array $parent_attrs_with_default ): ?ModuleElements {
		$parent_order_class = $args['parentOrderClass'] ?? '';

		if ( empty( $parent_order_class ) || empty( $parent_attrs_with_default ) ) {
			return null;
		}

		$parent_block_type = WP_Block_Type_Registry::get_instance()->get_registered( 'decm/event-filter-parent' );

		if ( ! $parent_block_type ) {
			return null;
		}

		$parent_elements = new ModuleElements(
			[
				'id'             => $args['id'] ?? '',
				'name'           => 'decm/event-filter-parent',
				'moduleAttrs'    => $parent_attrs_with_default,
				'moduleMetadata' => $parent_block_type,
				'orderIndex'     => $args['orderIndex'] ?? null,
				'storeInstance'  => $args['storeInstance'] ?? null,
			]
		);

		$parent_elements->set_order_class( $parent_order_class );

		if ( ! empty( $args['selectorPrefix'] ) && preg_match( '/(\.[a-zA-Z0-9_-]+)$/', $parent_order_class, $matches ) ) {
			$parent_elements->set_base_order_class( $matches[1] );
		}

		return $parent_elements;
	}

	/**
	 * Parent Filters + FilterSearchButton style components (render after child styles).
	 *
	 * @param ModuleElements $parent_elements    Parent module elements instance.
	 * @param string         $parent_order_class Parent order class.
	 *
	 * @return array
	 */
	public static function parent_filter_style_components( ModuleElements $parent_elements, string $parent_order_class ): array {
		return [
			$parent_elements->style(
				[
					'attrName'   => 'Filters',
					'important'  => true,
					'styleProps' => self::parent_filters_style_props( $parent_order_class ),
				]
			),
			$parent_elements->style(
				[
					'attrName'   => 'FilterSearchButton',
					'important'  => true,
					'styleProps' => self::parent_filter_search_button_style_props( $parent_order_class ),
				]
			),
		];
	}

	/**
	 * Parent filter styles for child module_styles (child settings first, parent overrides second).
	 *
	 * @param array $args                      Child module_styles args.
	 * @param array $parent_attrs_with_default Merged parent attrs.
	 *
	 * @return array
	 */
	public static function child_cascade_parent_filter_styles( array $args, array $parent_attrs_with_default ): array {
		$parent_elements = self::create_parent_module_elements( $args, $parent_attrs_with_default );

		if ( ! $parent_elements ) {
			return [];
		}

		$parent_order_class = $args['parentOrderClass'] ?? '';

		return self::parent_filter_style_components( $parent_elements, $parent_order_class );
	}
}
