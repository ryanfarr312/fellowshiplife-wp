<?php
/**
 * EventTicket::module_styles().
 *
 * @package MEE\Modules\EventTicket
 * @since ??
 */

namespace MEE\Modules\EventTicket\EventTicketTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;

trait ModuleStylesTrait {

	use TicketStylesTrait;

	/**
	 * Event Ticket style components.
	 *
	 * This function is equivalent of JS function ModuleStyles located in
	 * src/components/event-ticket/styles.tsx.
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

		$ticket_styles = [];

		foreach ( self::ticket_style_attr_names() as $attr_name ) {
			$style_props = self::ticket_element_style_props( $order_class, $attr_name );

			if ( ! empty( $default_printed_style_attrs[ $attr_name ] ) ) {
				$style_props['defaultPrintedStyleAttrs'] = $default_printed_style_attrs[ $attr_name ];
			}

			// Flex footer Quantity/Total: map font textAlign → margin auto (VB + FE parity).
			if ( in_array( $attr_name, [ 'ticketFooterQuantity', 'ticketFooterTotal' ], true ) ) {
				$font_attr = $attrs[ $attr_name ]['decoration']['font']['font'] ?? [];
				if ( ! empty( $font_attr ) ) {
					$style_props['advancedStyles'] = [
						[
							'componentName' => 'divi/common',
							'props'         => [
								'selector'            => self::ticket_style_selector( $order_class, $attr_name ),
								'attr'                => $font_attr,
								'declarationFunction' => [ self::class, 'footer_text_alignment_style_declaration' ],
							],
						],
					];
				}
			}

			$ticket_styles[] = $elements->style(
				[
					'attrName'   => $attr_name,
					'styleProps' => $style_props,
				]
			);
		}

		Style::add(
			[
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => array_merge(
					[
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
					],
					$ticket_styles
				),
			]
		);
	}

	/**
	 * Font textAlign → flex-friendly margins for footer Quantity/Total text.
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string
	 */
	public static function footer_text_alignment_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? null;
		$alignment  = '';

		if ( is_array( $attr_value ) && ! empty( $attr_value['textAlign'] ) && is_string( $attr_value['textAlign'] ) ) {
			$alignment = $attr_value['textAlign'];
		} elseif ( is_string( $attr_value ) ) {
			$alignment = $attr_value;
		}

		if ( '' === $alignment ) {
			return '';
		}

		switch ( $alignment ) {
			case 'left':
				return 'margin-left: 0 !important; margin-right: auto !important; text-align: left !important;';
			case 'center':
				return 'margin-left: auto !important; margin-right: auto !important; text-align: center !important;';
			case 'right':
				return 'margin-left: auto !important; margin-right: 0 !important; text-align: right !important;';
			default:
				return '';
		}
	}

}
