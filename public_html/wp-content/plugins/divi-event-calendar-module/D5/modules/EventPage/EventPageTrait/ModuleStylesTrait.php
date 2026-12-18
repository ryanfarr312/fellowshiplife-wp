<?php
/**
 * EventPage::module_styles().
 *
 * @package MEE\Modules\EventPage
 * @since ??
 */

namespace MEE\Modules\EventPage\EventPageTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Options\Text\TextStyle;
use ET\Builder\Packages\Module\Options\Css\CssStyle;

trait ModuleStylesTrait {

	use CustomCssTrait;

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

		// Prepare button alignment styles (Sizing toggle uses decoration.sizing).
		$more_info_button_style_props = self::get_button_alignment_style_props(
			$attrs['MoreInfoButton']['decoration'] ?? [],
			"{$order_class} p.ecs-showdetail"
		);

		$add_to_calendar_button_style_props = self::get_button_alignment_style_props(
			$attrs['addToCalendarButton']['decoration'] ?? [],
			"{$order_class} .diec_add_to_calendar"
		);

		$virtual_event_button_style_props = self::get_button_alignment_style_props(
			$attrs['VirtualEventButton']['decoration'] ?? [],
			"{$order_class} .ecs-events-virtual-single-button-details-link-button"
		);

		$stack_labels_icons = (
			( $attrs['stack_lable_icon']['innerContent']['desktop']['value'] ?? '' ) === 'on'
			&& ( $attrs['stack_event_d']['innerContent']['desktop']['value'] ?? '' ) === 'on'
		);

		$include_details_links_in_text = ! decm_event_page_has_details_link_color( $attrs );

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
							'attrName' => 'title',
						]
					),
					$elements->style(
						[
							'attrName' => 'postTitle',
						]
					),

					$elements->style(
						[
							'attrName' => 'organizer_thumbnail_width',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => $order_class . ' img.wp-feature-organizer-image',
											'attr'                => $attrs['organizer_thumbnail_width']['innerContent'] ?? [],
											'declarationFunction' => [ self::class, 'thumbnail_width_style_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName' => 'venue_thumbnail_width',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => $order_class . ' img.wp-feature-venue-image',
											'attr'                => $attrs['venue_thumbnail_width']['innerContent'] ?? [],
											'declarationFunction' => [ self::class, 'thumbnail_width_style_declaration' ],
										],
									],
								],
							],
						]
					),

								
					$elements->style(
						[
							'attrName' => 'PastEventNotice',
						//	'selector' => $order_class .' img.wp-feature-venue-image',
						]
					),

						$elements->style(
						[
							'attrName' => 'eventStatusNotice',
						//	'selector' => $order_class .' img.wp-feature-venue-image',
						]
					),

					// MoreInfoButton with explicit alignment style
					$elements->style(
						[
							'attrName' => 'MoreInfoButton',
							'styleProps' => $more_info_button_style_props,
						]
					),

					// addToCalendarButton with explicit alignment style
					$elements->style(
						[
							'attrName' => 'addToCalendarButton',
							'styleProps' => $add_to_calendar_button_style_props,
						]
					),

					// VirtualEventButton with explicit alignment style
					$elements->style(
						[
							'attrName' => 'VirtualEventButton',
							'styleProps' => $virtual_event_button_style_props,
						]
					),

					$elements->style(
						[
							'attrName'   => 'VenueFeaturedImage',
							'styleProps' => [
								'spacing'   => [
									'important'         => true,
									'propertySelectors' => [
										'desktop' => [
											'value' => [
												'padding' => "{$order_class} a.decm-venue-image-link",
												'margin'  => "{$order_class} img.wp-feature-venue-image",
											],
										],
										'tablet'  => [
											'value' => [
												'padding' => "{$order_class} a.decm-venue-image-link",
												'margin'  => "{$order_class} img.wp-feature-venue-image",
											],
										],
										'phone'   => [
											'value' => [
												'padding' => "{$order_class} a.decm-venue-image-link",
												'margin'  => "{$order_class} img.wp-feature-venue-image",
											],
										],
									],
								],
								'border'    => [ 'important' => true ],
								'boxShadow' => [ 'important' => true ],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'OrganizerFeaturedImage',
							'styleProps' => [
								'spacing'   => [
									'important'         => true,
									'propertySelectors' => [
										'desktop' => [
											'value' => [
												'padding' => "{$order_class} a.decm-organizer-image-link",
												'margin'  => "{$order_class} img.wp-feature-organizer-image",
											],
										],
										'tablet'  => [
											'value' => [
												'padding' => "{$order_class} a.decm-organizer-image-link",
												'margin'  => "{$order_class} img.wp-feature-organizer-image",
											],
										],
										'phone'   => [
											'value' => [
												'padding' => "{$order_class} a.decm-organizer-image-link",
												'margin'  => "{$order_class} img.wp-feature-organizer-image",
											],
										],
									],
								],
								'border'    => [ 'important' => true ],
								'boxShadow' => [ 'important' => true ],
							],
						]
					),

					$elements->style(
						[
							'attrName' => 'MapContainer',
						]
					),

					$elements->style(
						[
							'attrName'   => 'DescriptionText',
							'styleProps' => [
								'font' => [
									'important' => true,
									'selectors' => function_exists( 'decm_breakpoint_style_selectors' )
										? decm_breakpoint_style_selectors( decm_event_page_get_description_text_selectors( $order_class ) )
										: [
											'desktop' => [ 'value' => decm_event_page_get_description_text_selectors( $order_class ) ],
											'tablet'  => [ 'value' => decm_event_page_get_description_text_selectors( $order_class ) ],
											'phone'   => [ 'value' => decm_event_page_get_description_text_selectors( $order_class ) ],
										],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'DescriptionHeadingText',
							'styleProps' => [
								'font' => [
									'important' => true,
									'selectors' => function_exists( 'decm_breakpoint_style_selectors' )
										? decm_breakpoint_style_selectors( decm_event_page_get_description_heading_selectors( $order_class ) )
										: [
											'desktop' => [ 'value' => decm_event_page_get_description_heading_selectors( $order_class ) ],
											'tablet'  => [ 'value' => decm_event_page_get_description_heading_selectors( $order_class ) ],
											'phone'   => [ 'value' => decm_event_page_get_description_heading_selectors( $order_class ) ],
										],
								],
							],
						]
					),

					// Map grayscale filter amount.
					$elements->style(
						[
							'attrName'   => 'grayscale_filter_amount',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$order_class} .ecs_google_map",
											'attr'                => $attrs['grayscale_filter_amount']['innerContent'] ?? [],
											'declarationFunction' => [ self::class, 'grayscale_filter_style_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'DetailsText',
							'styleProps' => array_merge(
								[
									'font' => [
										'important' => decm_event_page_get_details_text_font_important(),
										'selectors' => [
											'desktop' => [ 'value' => decm_event_page_get_details_text_value_selectors( $order_class, $include_details_links_in_text ) ],
											'tablet'  => [ 'value' => decm_event_page_get_details_text_value_selectors( $order_class, $include_details_links_in_text ) ],
											'phone'   => [ 'value' => decm_event_page_get_details_text_value_selectors( $order_class, $include_details_links_in_text ) ],
										],
									],
								],
								self::get_details_font_text_align_style_props(
									$attrs['DetailsText']['decoration']['font']['font'] ?? [],
									decm_event_page_get_details_text_align_selectors( $order_class )
								)
							),
						]
					),

					$elements->style(
						[
							'attrName'   => 'DescriptionLabelsText',
							'styleProps' => array_merge(
								[
									'font' => [
										'important' => true,
										'selectors' => [
											'desktop' => [ 'value' => decm_event_page_get_details_label_selectors( $order_class ) ],
											'tablet'  => [ 'value' => decm_event_page_get_details_label_selectors( $order_class ) ],
											'phone'   => [ 'value' => decm_event_page_get_details_label_selectors( $order_class ) ],
										],
									],
								],
								self::get_details_label_text_align_style_props(
									$attrs['DescriptionLabelsText']['decoration']['font']['font'] ?? [],
									decm_event_page_get_details_label_align_selectors( $order_class ),
									$stack_labels_icons
								)
							),
						]
					),

					$elements->style(
						[
							'attrName' => 'addToCalendarButtonLinks',
						]
					),


					// Details Link Color — !important so it wins over Details Text color on anchors.
					$elements->style(
						[
							'attrName' => 'DetailsLinkColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props' => [
											'selector'            => decm_event_page_get_details_link_selectors( $order_class ),
											'attr'                => $attrs['DetailsLinkColor']['decoration']['font'] ?? [],
											'declarationFunction' => 'decm_event_page_details_link_color_declaration',
										],
									],
								],
							],
						]
					),

					// Details Icon Color + Size.
					// Never call $elements->style(attrName => DetailsIconSize): Divi SizingStyle
					// fatals when decoration.sizing is a RangeContainer string (newer Divi).
					$elements->style(
						[
							'attrName'   => 'DetailsIconColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => decm_event_page_get_details_icon_selectors( $order_class ),
											'attr'                => $attrs['DetailsIconColor']['decoration']['font'] ?? [],
											'declarationFunction' => 'decm_event_page_details_icon_color_declaration',
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => decm_event_page_get_details_icon_selectors( $order_class ),
											'attr'                => $attrs['DetailsIconSize']['innerContent'] ?? [],
											'declarationFunction' => [ self::class, 'details_icon_size_style_declaration' ],
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => decm_event_page_get_details_icon_selectors( $order_class ),
											'attr'                => $attrs['DetailsIconSize']['decoration']['sizing'] ?? [],
											'declarationFunction' => [ self::class, 'details_icon_size_style_declaration' ],
										],
									],
								],
							],
						]
					),

					/*
					 * Request free-form / Advanced Custom CSS so it is printed on the frontend.
					 * Keep this last so module custom CSS can override generated design styles.
					 */
					CssStyle::style(
						[
							'selector'  => $order_class,
							'attr'      => $attrs['css'] ?? [],
							'cssFields' => self::custom_css(),
						]
					),
				] ),
			]
		);
	}

	/**
	 * Details icon size from innerContent or legacy decoration.sizing (string / width).
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function details_icon_size_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		$size       = '';

		if ( is_string( $attr_value ) ) {
			$size = trim( $attr_value );
		} elseif ( is_array( $attr_value ) ) {
			if ( ! empty( $attr_value['width'] ) && is_string( $attr_value['width'] ) ) {
				$size = $attr_value['width'];
			} elseif ( isset( $attr_value['value'] ) && is_string( $attr_value['value'] ) ) {
				$size = $attr_value['value'];
			} elseif ( isset( $attr_value['desktop']['value'] ) ) {
				$desktop = $attr_value['desktop']['value'];
				if ( is_string( $desktop ) ) {
					$size = $desktop;
				} elseif ( is_array( $desktop ) && ! empty( $desktop['width'] ) && is_string( $desktop['width'] ) ) {
					$size = $desktop['width'];
				} elseif ( is_array( $desktop ) && isset( $desktop['value'] ) && is_string( $desktop['value'] ) ) {
					$size = $desktop['value'];
				}
			} elseif ( isset( $attr_value['sizing']['desktop']['value']['width'] ) && is_string( $attr_value['sizing']['desktop']['value']['width'] ) ) {
				$size = $attr_value['sizing']['desktop']['value']['width'];
			}
		}

		$size = is_string( $size ) ? trim( $size ) : '';

		// Empty or the previous 14px default must not print font-size: 14px !important.
		if ( '' === $size || '14px' === $size || '14' === $size ) {
			return '';
		}

		return "font-size: {$size} !important;";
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
	 * Resolves alignment stored on decoration.button.
	 *
	 * @param array $button_decoration Button decoration attrs.
	 *
	 * @return array
	 */
	public static function get_button_alignment_from_button_decoration( array $button_decoration ): array {
		return self::get_alignment_from_breakpoint_values( $button_decoration );
	}

	/**
	 * Advanced styles for Details / Details Labels font text-align.
	 *
	 * @param array  $font_attr Font breakpoint attrs.
	 * @param string $selector  CSS selector.
	 * @return array
	 */
	public static function get_details_font_text_align_style_props( array $font_attr, string $selector ): array {
		if ( empty( $font_attr ) ) {
			return [];
		}

		return [
			'advancedStyles' => [
				[
					'componentName' => 'divi/common',
					'props'         => [
						'selector'            => $selector,
						'attr'                => $font_attr,
						'declarationFunction' => [ self::class, 'details_font_text_align_style_declaration' ],
					],
				],
			],
		];
	}

	/**
	 * Advanced styles for Details Labels title-only text-align.
	 *
	 * @param array  $font_attr           Font breakpoint attrs.
	 * @param string $selector            CSS selector.
	 * @param bool   $stack_labels_icons  Whether Stack Labels/Icons is enabled.
	 * @return array
	 */
	public static function get_details_label_text_align_style_props( array $font_attr, string $selector, bool $stack_labels_icons = false ): array {
		if ( empty( $font_attr ) ) {
			return [];
		}

		$declaration = $stack_labels_icons
			? 'details_label_text_align_stacked_style_declaration'
			: 'details_label_text_align_inline_style_declaration';

		return [
			'advancedStyles' => [
				[
					'componentName' => 'divi/common',
					'props'         => [
						'selector'            => $selector,
						'attr'                => $font_attr,
						'declarationFunction' => [ self::class, $declaration ],
					],
				],
			],
		];
	}

	/**
	 * CSS declaration for font text-align on detail typography selectors.
	 *
	 * @param array $params An array of arguments.
	 * @return string
	 */
	public static function details_font_text_align_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? [];

		if ( ! is_array( $attr_value ) ) {
			return '';
		}

		$align = $attr_value['textAlign'] ?? '';

		if ( empty( $align ) || ! is_string( $align ) ) {
			return '';
		}

		return "text-align: {$align} !important;";
	}

	/**
	 * CSS declaration for stacked Details Labels title-only text-align.
	 *
	 * @param array $params An array of arguments.
	 * @return string
	 */
	public static function details_label_text_align_stacked_style_declaration( array $params ): string {
		$align = self::get_details_label_text_align_value( $params );

		if ( '' === $align ) {
			return '';
		}

		return "text-align: {$align} !important; display: inline-block !important; width: 100% !important;";
	}

	/**
	 * CSS declaration for inline Details Labels text-align (no forced stacking).
	 *
	 * @param array $params An array of arguments.
	 * @return string
	 */
	public static function details_label_text_align_inline_style_declaration( array $params ): string {
		$align = self::get_details_label_text_align_value( $params );

		if ( '' === $align ) {
			return '';
		}

		return "text-align: {$align} !important;";
	}

	/**
	 * Resolves text-align value from Details Labels font attrs.
	 *
	 * @param array $params Declaration params.
	 * @return string
	 */
	public static function get_details_label_text_align_value( array $params ): string {
		$attr_value = $params['attrValue'] ?? [];

		if ( ! is_array( $attr_value ) ) {
			return '';
		}

		$align = $attr_value['textAlign'] ?? '';

		if ( empty( $align ) || ! is_string( $align ) ) {
			return '';
		}

		return $align;
	}

	/**
	 * Button alignment style declaration.
	 *
	 * This function will declare button alignment style based on alignment value.
	 * Divi's responsive system will call this function for each breakpoint automatically.
	 *
	 * @since ??
	 *
	 * @param array $params An array of arguments.
	 *
	 * @return string CSS declaration string.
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

	/**
	 * Grayscale filter style declaration for map.
	 *
	 * This function will declare the CSS filter based on the grayscale amount value.
	 *
	 * @since ??
	 *
	 * @param array $params An array of arguments.
	 *
	 * @return string CSS declaration string.
	 */
	public static function grayscale_filter_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';

		// Handle innerContent structure: could be string or array with desktop.value.
		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$raw_value = $attr_value['desktop']['value'];
		} elseif ( is_string( $attr_value ) ) {
			$raw_value = $attr_value;
		} else {
			$raw_value = '';
		}

		if ( '' === $raw_value ) {
			return '';
		}

		// Extract numeric portion and clamp between 0 and 100.
		$numeric = (int) filter_var( $raw_value, FILTER_SANITIZE_NUMBER_INT );

		if ( $numeric < 0 ) {
			$numeric = 0;
		} elseif ( $numeric > 100 ) {
			$numeric = 100;
		}

		// If zero, no visible effect but keep declaration consistent with JS behavior.
		return sprintf( 'filter: grayscale(%d%%);', $numeric );
	}

	/**
	 * Featured image width style declaration for organizer/venue thumbnails.
	 *
	 * @since ??
	 *
	 * @param array $params An array of arguments.
	 *
	 * @return string CSS declaration string.
	 */
	public static function thumbnail_width_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';

		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$width = $attr_value['desktop']['value'];
		} elseif ( is_string( $attr_value ) ) {
			$width = $attr_value;
		} else {
			$width = '';
		}

		if ( empty( $width ) ) {
			return '';
		}

		return "width: {$width} !important;";
	}

}
