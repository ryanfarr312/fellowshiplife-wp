<?php
/**
 * EventFilterChild::module_styles().
 *
 * @package Builder\Packages\ModuleLibrary
 * @since ??
 */

namespace MEE\Modules\EventFilterChild\EventFilterChildTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Options\Text\TextStyle;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Layout\Components\StyleCommon\CommonStyle;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use MEE\Modules\EventFilterChild\EventFilterChild;
use MEE\Modules\EventFilterParent\EventFilterParentTrait\FilterStylesTrait;

trait ModuleStylesTrait {

	use CustomCssTrait;
	use FilterStylesTrait;
	use StyleDeclarationTrait;

	/**
	 * Event Filter Child's style components.
	 *
	 * This function is equivalent of JS function ModuleStyles located in
	 * src/components/child-module/styles.tsx.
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
		$order_class  = $args['orderClass'];
		$elements     = $args['elements'];
		$settings     = $args['settings'] ?? [];
		$parent_attrs = $args['parentAttrs'] ?? [];

		$parent_default_attributes = ModuleRegistration::get_default_attrs( 'decm/event-filter-parent' );
		$parent_attrs_with_default = array_replace_recursive( $parent_default_attributes, $parent_attrs );

		$content_container_selector = "{$order_class} .event_filter_child__content-container";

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
								'background' => [
									'important' => false,
								],
								'spacing'    => [
									'important' => false,
								],
								'border'     => [
									'important' => false,
								],
								'advancedStyles' => [
									[
										'props'         => [
											'selector' => $content_container_selector,
											'attr'     => $attrs['module']['defaultPrintedStyle']['decoration']['back'] ?? [],
										]
									]
								]
							],
						]
					),

				

					// Title.
					$elements->style(
						[
							'attrName' => 'title',
						]
					),

					// Title.
					$elements->style(
						[
							'attrName' => 'FilterText',
						]
					),

					// Content.
					$elements->style(
						[
							'attrName' => 'content',
						]
					),

					$elements->style(
						[
							'attrName'   => 'dateRangeCalendarBackground',
							'styleProps' => [
								'background' => [ 'important' => true ],
								'border'     => [ 'important' => true ],
								'boxShadow'  => [ 'important' => true ],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'dateRangeCalendarText',
							'styleProps' => [
								'font'           => [
									'important' => true,
								],
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => '.daterangepicker.decm-event-filter-daterangepicker .calendar-table .next span, .daterangepicker.decm-event-filter-daterangepicker .calendar-table .prev span',
											'attr'                => $attrs['dateRangeCalendarText']['decoration']['font']['font'] ?? [],
											'declarationFunction' => [ self::class, 'date_range_calendar_nav_arrow_style_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'dateRangeNavLeft',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => '.daterangepicker.decm-event-filter-daterangepicker .calendar-table .prev span',
											'attr'                => $attrs['dateRangeNavLeft']['decoration']['font']['font'] ?? [],
											'declarationFunction' => [ self::class, 'date_range_calendar_nav_arrow_style_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'dateRangeNavRight',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => '.daterangepicker.decm-event-filter-daterangepicker .calendar-table .next span',
											'attr'                => $attrs['dateRangeNavRight']['decoration']['font']['font'] ?? [],
											'declarationFunction' => [ self::class, 'date_range_calendar_nav_arrow_style_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'  => 'dateRangePastFutureDatesBackground',
							'important' => true,
						]
					),

					$elements->style(
						[
							'attrName'  => 'dateRangePastFutureDatesText',
							'important' => true,
						]
					),

					$elements->style(
						[
							'attrName'  => 'dateRangeSelectedRange',
							'important' => true,
						]
					),

					$elements->style(
						[
							'attrName'  => 'dateRangeSelectedRangeHighlight',
							'important' => true,
						]
					),

					$elements->style(
						[
							'attrName'  => 'dateRangeCancelButton',
							'important' => true,
						]
					),

					$elements->style(
						[
							'attrName'  => 'dateRangeApplyButton',
							'important' => true,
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
											'attr'                => $attrs['icon']['innerContent'] ?? $parent_attrs_with_default['icon']['innerContent'] ?? [],
											'declarationFunction' => [EventFilterChild::class, 'icon_font_declaration'],
										]
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'attr'     => $attrs['icon']['advanced']['color'] ?? $parent_attrs_with_default['icon']['advanced']['color'] ?? [],
											'property' => 'color',
										]
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'attr'     => $attrs['icon']['advanced']['size'] ?? $parent_attrs_with_default['icon']['advanced']['size'] ?? [],
											'property' => 'font-size',
										]
									],
								]
							]
						]
					),

					// Parent Filters + search button (after child settings for correct cascade).
					...self::child_cascade_parent_filter_styles( $args, $parent_attrs_with_default ),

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
	 * Date range calendar prev/next arrow border color (arrows are CSS triangles).
	 *
	 * @param array $params Style declaration parameters.
	 *
	 * @return string CSS declaration string.
	 */
	public static function date_range_calendar_nav_arrow_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		$color      = '';

		if ( is_string( $attr_value ) ) {
			$color = $attr_value;
		} elseif ( is_array( $attr_value ) ) {
			if ( isset( $attr_value['color'] ) && is_string( $attr_value['color'] ) ) {
				$color = $attr_value['color'];
			} elseif ( isset( $attr_value['desktop']['value']['color'] ) && is_string( $attr_value['desktop']['value']['color'] ) ) {
				$color = $attr_value['desktop']['value']['color'];
			} elseif ( isset( $attr_value['desktop']['value'] ) && is_string( $attr_value['desktop']['value'] ) ) {
				$color = $attr_value['desktop']['value'];
			}
		}

		if ( '' === $color || ! is_string( $color ) ) {
			return '';
		}

		// Allow hex, rgb/rgba, and named CSS colors from the Divi color picker.
		$color = preg_replace( '/[^a-zA-Z0-9#(),.%\s-]/', '', $color );

		if ( '' === $color ) {
			return '';
		}

		return "border-color: {$color} !important;";
	}

}
