<?php
/**
 * EventSubscriber::module_styles().
 *
 * @package MEE\Modules\EventSubscriber
 * @since ??
 */

namespace MEE\Modules\EventSubscriber\EventSubscriberTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;

trait ModuleStylesTrait {

	/**
	 * Event Calendar's style components.
	 *
	 * This function is equivalent of JS function ModuleStyles located in
	 * src/components/calendar-module/styles.tsx.
	 *
	 * @since ??
	 *
	 * @param array $args {
	 *     An array of arguments.
	 *
	 *      @type string $id                Module ID. In VB, the ID of module is UUIDV4. In FE, the ID is order index.
	 *      @type string $name              Module name.
	 *      @type string $attrs             Module attributes.
	 *      @type string $parentAttrs       Parent attrs.
	 *      @type string $orderClass        Selector class name.
	 *      @type string $parentOrderClass  Parent selector class name.
	 *      @type string $wrapperOrderClass Wrapper selector class name.
	 *      @type string $settings          Custom settings.
	 *      @type string $state             Attributes state.
	 *      @type string $mode              Style mode.
	 *      @type ModuleElements $elements  ModuleElements instance.
	 * }
	 */
	public static function module_styles( $args ) {
		$elements                    = $args['elements'];
		$settings                    = $args['settings'] ?? [];
		$default_printed_style_attrs = $args['defaultPrintedStyleAttrs'] ?? [];
		$attrs                       = $args['attrs'] ?? [];
		$order_class                 = $args['orderClass'] ?? '';

		$event_subscribe_button_style_props = self::get_button_alignment_style_props(
			$attrs['EventSubscribeButton']['decoration'] ?? [],
			$order_class
		);

		Style::add(
			[
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => decm_sanitize_styles_for_style_add( [
					$elements->style(
						[
							'attrName'   => 'module',
							'styleProps' => [
								'defaultPrintedStyleAttrs' => $default_printed_style_attrs['module']['decoration'] ?? [],
								'disabledOn'               => [
									'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
								],
								'advancedStyles'           => [
									[
										'componentName' => 'divi/text',
										'props'         => [
											'selector' => $order_class . ' .divi_events_calendar_module__inner',
											'attr'     => $attrs['module']['advanced']['text'] ?? [],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'EventSubscribeButton',
							'styleProps' => array_merge(
								[
									'defaultPrintedStyleAttrs' => $default_printed_style_attrs['EventSubscribeButton'] ?? [],
									'disabledOn'               => [
										'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
									],
								],
								$event_subscribe_button_style_props
							),
						]
					),
				] ),
			]
		);
	}

	/**
	 * Builds button alignment styles from sizing or migrated button attrs.
	 *
	 * @param array  $element_decoration Element decoration attrs.
	 * @param string $selector           CSS selector for the button wrapper.
	 *
	 * @return array
	 */
	public static function get_button_alignment_style_props( array $element_decoration, string $selector ): array {
		if ( empty( $element_decoration ) ) {
			return [];
		}

		$sizing = $element_decoration['sizing'] ?? [];
		if ( ! empty( $sizing ) && ! empty( self::get_alignment_from_breakpoint_values( $sizing ) ) ) {
			return [
				'advancedStyles' => [
					[
						'componentName' => 'divi/common',
						'props'         => [
							'selector'            => $selector,
							'attr'                => $sizing,
							'declarationFunction' => [ self::class, 'button_alignment_style_declaration' ],
						],
					],
				],
			];
		}

		$alignment_attr = self::get_button_alignment_attr( $element_decoration );
		if ( empty( $alignment_attr ) ) {
			return [];
		}

		return [
			'advancedStyles' => [
				[
					'componentName' => 'divi/common',
					'props'         => [
						'selector'            => $selector,
						'attr'                => $alignment_attr,
						'declarationFunction' => [ self::class, 'button_alignment_style_declaration' ],
					],
				],
			],
		];
	}

	/**
	 * Resolves button alignment from decoration.sizing or decoration.button.
	 *
	 * @param array $element_decoration Element decoration attrs.
	 *
	 * @return array
	 */
	public static function get_button_alignment_attr( array $element_decoration ): array {
		if ( empty( $element_decoration ) ) {
			return [];
		}

		$sizing_alignment = self::get_alignment_from_breakpoint_values( $element_decoration['sizing'] ?? [] );
		if ( ! empty( $sizing_alignment ) ) {
			return $sizing_alignment;
		}

		return self::get_alignment_from_breakpoint_values( $element_decoration['button'] ?? [] );
	}

	/**
	 * Reads alignment from desktop.value.alignment or nested alignment attr.
	 *
	 * @param array $source Sizing or button decoration attrs.
	 *
	 * @return array
	 */
	public static function get_alignment_from_breakpoint_values( array $source ): array {
		if ( empty( $source ) ) {
			return [];
		}

		if ( ! empty( $source['alignment'] ) && is_array( $source['alignment'] ) ) {
			return $source['alignment'];
		}

		$alignment_attr = [];
		$breakpoints    = [ 'desktop', 'tablet', 'phone' ];

		foreach ( $breakpoints as $breakpoint ) {
			$breakpoint_value = $source[ $breakpoint ]['value'] ?? null;

			if (
				is_array( $breakpoint_value )
				&& ! empty( $breakpoint_value['alignment'] )
				&& is_string( $breakpoint_value['alignment'] )
			) {
				$alignment_attr[ $breakpoint ] = [
					'value' => $breakpoint_value['alignment'],
				];
			}
		}

		return $alignment_attr;
	}

	/**
	 * Button alignment style declaration for the subscribe button wrapper.
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string
	 */
	public static function button_alignment_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? [];
		$alignment  = '';

		if ( is_string( $attr_value ) ) {
			$alignment = $attr_value;
		} elseif ( is_array( $attr_value ) ) {
			if ( ! empty( $attr_value['alignment'] ) && is_string( $attr_value['alignment'] ) ) {
				$alignment = $attr_value['alignment'];
			} elseif ( isset( $attr_value['desktop']['value'] ) && is_string( $attr_value['desktop']['value'] ) ) {
				$alignment = $attr_value['desktop']['value'];
			} elseif ( isset( $attr_value['value'] ) && is_string( $attr_value['value'] ) ) {
				$alignment = $attr_value['value'];
			}
		}

		if ( empty( $alignment ) || ! is_string( $alignment ) ) {
			return '';
		}

		return "text-align: {$alignment} !important; margin-left: 0 !important; margin-right: 0 !important;";
	}

}
