<?php
/**
 * EventFilterParent::module_styles().
 *
 * @package MEE\Modules\EventFilterParent
 * @since ??
 */

namespace MEE\Modules\EventFilterParent\EventFilterParentTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\StyleCommon\CommonStyle;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use MEE\Modules\EventFilterChild\EventFilterChild;

trait ModuleStylesTrait {

	use CustomCssTrait;
	use FilterStylesTrait;

	/**
	 * Event Filter Child's style components.
	 *
	 * This function is equivalent of JS function ModuleStyles located in
	 * src/components/event-filter-parent/styles.tsx.
	 *
	 * @param array $args {
	 *     An array of arguments.
	 *
	 * @type string $id Module ID. In VB, the ID of module is UUIDV4. In FE, the ID is order index.
	 * @type string $name Module name.
	 * @type string $attrs Module attributes.
	 * @type string $parentAttrs Parent attrs.
	 * @type string $orderClass Selector class name.
	 * @type string $parentOrderClass Parent selector class name.
	 * @type string $wrapperOrderClass Wrapper selector class name.
	 * @type string $settings Custom settings.
	 * @type string $state Attributes state.
	 * @type string $mode Style mode.
	 * @type ModuleElements $elements ModuleElements instance.
	 * }
	 * @since ??
	 */
	public static function module_styles( $args ) {
		$attrs        = $args['attrs'] ?? [];
		$parent_attrs = $args['parentAttrs'] ?? [];
		$order_class  = $args['orderClass'];
		$elements     = $args['elements'];
		$settings     = $args['settings'] ?? [];

		Style::add(
			[
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => [
					// Module.
					$elements->style(
						[
							'attrName'   => 'module',
							'styleProps' => [
								'disabledOn' => [
									'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
								],
							],
						]
					),

					// Title.
					$elements->style(
						[
							'attrName' => 'title',
						]
					),

					// Content.
					$elements->style(
						[
							'attrName' => 'content',
						]
					),

					// filterDropdown.
					$elements->style(
						[
							'attrName'  => 'filterDropdown',
							'important' => true,
						]
					),

					// Parent Filters + search button (VB + frontend when editing parent).
					$elements->style(
						[
							'attrName'   => 'Filters',
							'styleProps' => self::parent_filters_style_props( $order_class ),
						]
					),

					$elements->style(
						[
							'attrName'   => 'FilterSearchButton',
							'styleProps' => self::parent_filter_search_button_style_props( $order_class ),
						]
					),

					// filterDropdown.
					$elements->style(
						[
							'attrName' => 'ActiveFilters',
						]
					),

					$elements->style(
						[
							'attrName'   => 'collapseFiltersIconColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'attr'     => $attrs['collapseFiltersIconColor']['decoration']['font'] ?? [],
											'property' => 'fill',
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'collapseFiltersIconSize',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$order_class} #collapse_filters_svg",
											'attr'                => $attrs['collapseFiltersIconSize']['innerContent'] ?? [],
											'declarationFunction' => [ self::class, 'collapse_filters_icon_size_style_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'  => 'collapseFilters',
							'important' => true,
						]
					),

					
					// filterDropdown.
					$elements->style(
						[
							'attrName'  => 'filterDropdownText',
							'important' => true,
						]
					),

					$elements->style(
						[
							'attrName'   => 'resetButton',
							'styleProps' => self::reset_button_style_props( $order_class ),
						]
					),

					$elements->style(
						[
							'attrName'   => 'resetButton',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$order_class} .dec-filter-remove_class",
											'attr'                => $attrs['resetButton']['decoration']['font']['font'] ?? [],
											'declarationFunction' => [ self::class, 'reset_button_alignment_style_declaration' ],
										],
									],
								],
							],
						]
					),

					// Icon.
					$elements->style(
						[
							'attrName'   => 'icon',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'attr'                => $attrs['icon']['innerContent'] ?? [],
											'declarationFunction' => [EventFilterChild::class, 'icon_font_declaration'],
										]
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'attr'     => $attrs['icon']['advanced']['color'] ?? [],
											'property' => 'color',
										]
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'attr'     => $attrs['icon']['advanced']['size'] ?? [],
											'property' => 'font-size',
										]
									],
								]
							]
						]
					),

					/*
					 * We need to add CssStyle at the very bottom of other
					 * components so that custom css can override module styles
					 * till we find a more elegant solution.
					 */
					CssStyle::style(
						[
							'selector'  => $args['orderClass'],
							'attr'      => $attrs['css'] ?? [],
							'cssFields' => self::custom_css(),
						]
					),

					// ATTENTION: The code is intentionally added and commented in FE only as an  of expected value format.
					// If you have custom style processing, the style output should be passed as an `array` of style declarations
					// to the `styles` property of the `Style::add` method. For :
					// [
					// 	[
					// 		'atRules'     => false,
					// 		'selector'    => $icon_selector,
					// 		'declaration' => 'color: red;'
					// 	],
					// 	[
					// 		'atRules'     => '@media only screen and (max-width: 767px)',
					// 		'selector'    => $icon_selector,
					// 		'declaration' => 'color: green;'
					// 	],
					// ],

					// The code below is an  of how to use the `CssStyle::style` method to generate CSS style.
					CssStyle::style(
						[
							'selector'  => $args['orderClass'],
							'attr'      => $attrs['css'] ?? [],
							'cssFields' => self::custom_css(),
						]
					),
				],
			]
		);
	}

	/**
	 * Collapse filters icon size style declaration.
	 *
	 * @param array $params Style declaration parameters.
	 *
	 * @return string CSS declaration string.
	 */
	public static function collapse_filters_icon_size_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';

		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$size = $attr_value['desktop']['value'];
		} elseif ( is_string( $attr_value ) ) {
			$size = $attr_value;
		} else {
			$size = '';
		}

		if ( empty( $size ) ) {
			return '';
		}

		return "height: {$size} !important; width: {$size} !important;";
	}

}