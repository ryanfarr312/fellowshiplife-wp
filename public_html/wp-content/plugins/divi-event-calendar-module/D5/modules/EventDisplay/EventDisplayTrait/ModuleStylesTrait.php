<?php
/**
 * EventDisplay::module_styles().
 *
 * @package MEE\Modules\EventDisplay
 * @since ??
 */

namespace MEE\Modules\EventDisplay\EventDisplayTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\IconLibrary\IconFont\Utils;
use ET\Builder\Packages\Module\Options\Text\TextStyle;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use MEE\Modules\EventDisplay\EventDisplay;

trait ModuleStylesTrait {

	use CustomCssTrait;
	

	/**
	 * Static Module's style components.
	 *
	 * This function is equivalent of JS function ModuleStyles located in
	 * src/components/static-module/styles.tsx.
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
		$attrs                       = $args['attrs'] ?? [];
		$elements                    = $args['elements'];
		$settings                    = $args['settings'] ?? [];
		$default_printed_style_attrs = $args['defaultPrintedStyleAttrs'] ?? [];

		// Check if layout is grid for conditional image alignment
		$saved_layout      = $attrs['layout']['innerContent']['desktop']['value'] ?? '';
		$layout_value      = '' !== $saved_layout ? $saved_layout : 'grid';
		$image_style_props = [];
		$advanced_styles = [];

		// Preset CSS is rendered from the preset's own attributes, not the module's, so a preset
		// that carries no layout would otherwise fall back to "grid" and silently drop every rule
		// guarded by a layout check. Emit those rules for all layouts instead - their selectors are
		// already scoped to the layout markup, so the extra rules never match the wrong layout.
		$style_group        = $args['styleGroup'] ?? 'module';
		$emit_all_layouts   = in_array( $style_group, [ 'preset', 'presetGroup' ], true ) && '' === $saved_layout;
		$is_not_cover_layout = $emit_all_layouts || 'cover' !== $layout_value;

		// Image alignment (grid and list — cover uses overlay layout, not .image-align).
		if ( $emit_all_layouts || 'grid' === $layout_value || 'list' === $layout_value ) {
			$advanced_styles[] = [
				'componentName' => 'divi/common',
				'props' => [
					'selector' => "{$args['orderClass']} .image-align",
					'attr' => $attrs['imageStyle']['decoration']['image']['alignment'] ?? [],
					'declarationFunction' => [ self::class, 'image_alignment_style_declaration' ],
				],
			];
		}

		// Layout-aware typography when Design font sizes are unset (grid, list, cover).
		$advanced_styles = array_merge(
			$advanced_styles,
			self::get_typography_fallback_advanced_styles( $args, $attrs, $style_group ),
			self::get_event_margin_fallback_advanced_styles( $args, $attrs ),
			self::get_cover_spacing_fallback_advanced_styles( $args, $attrs ),
			self::get_list_spacing_fallback_advanced_styles( $args, $attrs ),
			self::get_details_item_spacing_fallback_advanced_styles( $args, $attrs )
		);
		
		// List layout: per-column width grid on main-layout-container.
		if ( $emit_all_layouts || 'list' === $layout_value ) {
			$layout_type_default = function_exists( 'decm_event_display_default_list_layout_type' )
				? decm_event_display_default_list_layout_type()
				: 'callout_image_detail';
			$layout_type_value = function_exists( 'decm_event_display_normalize_list_layout_type' )
				? decm_event_display_normalize_list_layout_type(
					$attrs['layout_type']['innerContent']['desktop']['value'] ?? ''
				)
				: (string) ( $attrs['layout_type']['innerContent']['desktop']['value'] ?? '' );
			if ( '' === $layout_type_value || 'off' === $layout_type_value ) {
				$layout_type_value = $layout_type_default;
			}
			$list_include_image   = ! (
				isset( $attrs['show_feature_image']['innerContent']['desktop']['value'] )
				&& in_array( (string) $attrs['show_feature_image']['innerContent']['desktop']['value'], array( 'off', 'false', '0' ), true )
			);
			// Omit callout track when callout box is off so CSS matches PHP/AJAX markup.
			$list_include_callout = 'on' === ( $attrs['show_callout_box']['innerContent']['desktop']['value'] ?? '' );
			// Scope by .callout-enabled (not :has(.callout-column)) so callout-on-image
			// layouts still get their grid — those layouts overlay callout on the image and
			// never render a sibling .callout-column. .et_pb_module beats preset !important.
			$list_grid_selector = $list_include_callout
				? "{$args['orderClass']}.et_pb_module .events-main__container.list-container.callout-enabled .event-container .main-layout-container"
				: "{$args['orderClass']}.et_pb_module .events-main__container.list-container:not(.callout-enabled) .event-container .main-layout-container";
			$advanced_styles[] = [
				'componentName' => 'divi/common',
				'props'         => [
					// Do not require .{$layout_type} — migrated modules can still carry a D4
					// layout_type class on .event-container while styles use the normalized D5 slug.
					'selector'            => $list_grid_selector,
					// Omit the image track when featured image is off so remaining columns share the space.
					'attr'                => [
						'desktop' => [
							'value' => decm_event_display_build_list_layout_grid_columns(
								$layout_type_value,
								decm_event_display_resolve_list_layout_column_widths( $layout_type_value, $attrs, 'desktop' ),
								$list_include_image,
								$list_include_callout
							),
						],
						'tablet'  => [
							'value' => decm_event_display_build_list_layout_grid_columns(
								$layout_type_value,
								decm_event_display_resolve_list_layout_column_widths( $layout_type_value, $attrs, 'tablet' ),
								$list_include_image,
								$list_include_callout
							),
						],
						'phone'   => [
							'value' => decm_event_display_build_list_layout_grid_columns(
								$layout_type_value,
								decm_event_display_resolve_list_layout_column_widths( $layout_type_value, $attrs, 'phone' ),
								$list_include_image,
								$list_include_callout
							),
						],
					],
					'declarationFunction' => [ self::class, 'list_layout_grid_columns_style_declaration' ],
				],
			];
		}

		// Image width (only when layout is not 'cover')
		// Include the shadow-target link + wrappers so custom width stays flush (no side gaps).
		if ( $is_not_cover_layout ) {
			$advanced_styles[] = [
				'componentName' => 'divi/common',
				'props' => [
					'selector' => implode(
						', ',
						[
							"{$args['orderClass']} .tribe-events-event-image img",
							"{$args['orderClass']} .feature-image img",
							"{$args['orderClass']} .image-column img",
							"{$args['orderClass']} .image-column a.dec-image-overlay-url",
							"{$args['orderClass']} .image-column a.event__image-link",
							"{$args['orderClass']} .image-column .dec-image-overlay-url--nolink",
							"{$args['orderClass']} .image-column .feature-image",
							"{$args['orderClass']} .image-column .tribe-events-event-image",
						]
					),
					'attr' => $attrs['ImageWidth']['innerContent'] ?? [],
					'declarationFunction' => [ self::class, 'image_width_style_declaration' ],
				],
			];
		}
		
		// Image aspect ratio (always available)
		$advanced_styles[] = [
			'componentName' => 'divi/common',
			'props' => [
				'selector' => "{$args['orderClass']} .tribe-events-event-image img",
				'attr' => $attrs['imageStyle']['decoration']['image']['aspectRatio'] ?? [],
				'declarationFunction' => [ self::class, 'image_aspect_ratio_style_declaration' ],
			],
		];
		
		if ( ! empty( $advanced_styles ) ) {
			$image_style_props = [
				'advancedStyles' => $advanced_styles,
			];
		}

		$callout_selectors = "{$args['orderClass']} .callout_box, {$args['orderClass']} .callout-box-cover, {$args['orderClass']} .callout-box-list, {$args['orderClass']} .callout-box-grid, {$args['orderClass']} .callout-box-list-on-Image";
		$callout_style_props = [
			'border' => [
				'selectors' => decm_breakpoint_style_selectors( $callout_selectors ),
			],
			'spacing' => [
				'selectors' => decm_breakpoint_style_selectors( $callout_selectors ),
				'important' => true,
			],
			'boxShadow' => [
				'selectors' => decm_breakpoint_style_selectors( $callout_selectors ),
			],
			'bodyFont' => [
				'selectors' => decm_breakpoint_style_selectors( $callout_selectors ),
			],
			'advancedStyles' => [
				[
					'componentName' => 'divi/common',
					'props'         => [
						'selector'            => $callout_selectors,
						'attr'                => $attrs['calloutstyle']['decoration']['background'] ?? [],
						'declarationFunction' => [ self::class, 'callout_background_color_declaration' ],
					],
				],
				[
					'componentName' => 'divi/common',
					'props'         => [
						'selector'            => $callout_selectors,
						'attr'                => $attrs['calloutstyle']['decoration']['border'] ?? [],
						'declarationFunction' => [ self::class, 'callout_border_style_declaration' ],
					],
				],
			],
		];

		$event_padding_sel  = "{$args['orderClass']} .event-container .main-layout-container";
		$list_event_bg_sel  = "{$args['orderClass']} .events-main__container.list-container .event-container .main-layout-container";

		$event_style_props = [
			'background' => array_merge(
				[
					'important' => true,
				],
				'list' === $layout_value
					? [
						'selectors' => decm_breakpoint_style_selectors( $list_event_bg_sel ),
					]
					: []
			),
			'border' => [
				'important' => true,
			],
			'advancedStyles' => [
				[
					'componentName' => 'divi/common',
					'props'         => [
						'selector'            => decm_event_style_image_radius_selectors( $args['orderClass'] ),
						'attr'                => $attrs['eventStyle']['decoration']['border'] ?? [],
						'declarationFunction' => 'decm_event_style_image_radius_declaration',
					],
				],
			],
			'spacing' => [
				'selectors'         => decm_breakpoint_style_selectors(
					'list' === $layout_value
						? "{$args['orderClass']} .events-main__container.list-container .event-container"
						: "{$args['orderClass']} .event-container"
				),
				'propertySelectors' => [
					'desktop' => [
						'value' => [
							'padding' => $event_padding_sel,
						],
					],
					'tablet'  => [
						'value' => [
							'padding' => $event_padding_sel,
						],
					],
					'phone'   => [
						'value' => [
							'padding' => $event_padding_sel,
						],
					],
				],
				'important'         => true,
			],
		];

		// Build base styles array
		$styles = [
					// Module.
					$elements->style(
						[
							'attrName'   => 'module',
							'styleProps' => [
								'defaultPrintedStyleAttrs' => $default_printed_style_attrs['module']['decoration'] ?? [],
								'disabledOn'               => [
									'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
								],
							],
						]
					),
					TextStyle::style(
						[
							'selector' => "{$args['orderClass']} .events-main__container",
							'attr'     => $attrs['module']['advanced']['text'] ?? [],
						]
					),
					CssStyle::style(
						[
							'selector'  => $args['orderClass'],
							'attr'      => $attrs['css'] ?? [],
							'cssFields' => EventDisplay::custom_css(),
						]
					),

					$elements->style(
						[
							'attrName'   => 'eventStyle',
							'selector'     => "{$args['orderClass']} .event-container",
							'styleProps'   => $event_style_props,
						]
					),
					
					$elements->style(
						[
							'attrName'   => 'EventTitle',
							'styleProps' => [
								// Strip 0 / 0px Title sizes so Divi FontStyle cannot hide titles
								// on phone/tablet when the size slider hits its minimum.
								'attrsFilter' => static function ( $decoration_attrs ) {
									return function_exists( 'decm_event_display_sanitize_font_decoration_sizes' )
										? decm_event_display_sanitize_font_decoration_sizes( $decoration_attrs )
										: $decoration_attrs;
								},
								// Always emit Title color (incl. $variable / gcid). Native FontStyle
								// can defer resolving those tokens until Design → Title Text opens.
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$args['orderClass']} .event__title, {$args['orderClass']} .event__title a",
											'attr'                => self::get_event_title_color_style_attr( $attrs ),
											'declarationFunction' => [ self::class, 'event_title_color_style_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName' => 'ExcerptText',
						]
					),
						
					$elements->style(
						[
							'attrName' => 'CalloutDateText',
						]
					),

					$elements->style(
						[
							'attrName' => 'CalloutMonthText',
						]
					),


					$elements->style(
						[
							'attrName' => 'CalloutDayOfTheWeekText',
						]
					),


					$elements->style(
						[
							'attrName' => 'CalloutYearText',
						]
					),

					$elements->style(
						[
							'attrName' => 'CalloutTimeText',
						]
					),
					
					// TextStyle::style(
					// 	[
					// 		'selector' => "{$args['orderClass']} .event__title",
					// 		'attr'     => $attrs['module']['advanced']['text'] ?? [],
					// 	]
					// ),

				// calloutstyle (explicit selectors so list/grid callout classes receive design styles).
					$elements->style(
						[
							'attrName'   => 'calloutstyle',
							'styleProps' => $callout_style_props,
						]
					),

					$elements->style(
						[
							'attrName'   => 'calloutAlignment',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => implode(
												', ',
												[
													"{$args['orderClass']} .callout-column",
													"{$args['orderClass']} .image-column.image-only",
													"{$args['orderClass']} .imge_callout:has(.callout-box-cover)",
													"{$args['orderClass']} .imge_callout:has(.callout-box-grid)",
													"{$args['orderClass']} .imge_callout:has(.callout-box-list):not(:has(.callout-box-list-on-Image))",
													"{$args['orderClass']} .imge_callout:has(.callout-box-cover) > a.dec-image-overlay-url",
													"{$args['orderClass']} .imge_callout:has(.callout-box-grid) > a.dec-image-overlay-url",
													"{$args['orderClass']} .imge_callout:has(.callout-box-list):not(:has(.callout-box-list-on-Image)) > a.dec-image-overlay-url",
													"{$args['orderClass']} .main-layout-container:has(> .callout-box-cover)",
												]
											),
											'attr'                => $attrs['calloutAlignment']['innerContent'] ?? [
												'desktop' => [
													'value' => 'left',
												],
											],
											'declarationFunction' => [ self::class, 'callout_flow_parent_alignment_style_declaration' ],
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$args['orderClass']} .callout-box-grid, {$args['orderClass']} .callout-box-list:not(.callout-box-list-on-Image), {$args['orderClass']} .callout-box-cover, {$args['orderClass']} .cover-container .callout_box, {$args['orderClass']} .callout-column .callout_box, {$args['orderClass']} .callout-column .callout-box-list",
											'attr'                => $attrs['calloutAlignment']['innerContent'] ?? [
												'desktop' => [
													'value' => 'left',
												],
											],
											'declarationFunction' => [ self::class, 'callout_flow_alignment_style_declaration' ],
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$args['orderClass']} .imge_callout .callout_box, {$args['orderClass']} .feature-image .callout_box, {$args['orderClass']} .image-column .callout_box, {$args['orderClass']} .callout-box-list-on-Image",
											'attr'                => $attrs['calloutAlignment']['innerContent'] ?? [
												'desktop' => [
													'value' => 'left',
												],
											],
											'declarationFunction' => [ self::class, 'callout_overlay_alignment_style_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'MonthSeparator',
							'styleProps' => [
								'border' => [
									'important' => true,
								],
								'font'   => [
									'important' => true,
									'selectors' => [
										'desktop' => [
											'value' => "{$args['orderClass']} .ecs-events-list-separator-month .ecs-events-calendar-list__month-separator-text",
										],
										'tablet'  => [
											'value' => "{$args['orderClass']} .ecs-events-list-separator-month .ecs-events-calendar-list__month-separator-text",
										],
										'phone'   => [
											'value' => "{$args['orderClass']} .ecs-events-list-separator-month .ecs-events-calendar-list__month-separator-text",
										],
									],
								],
								// Resolve via elements->style() — never push raw divi/common
								// descriptors into Style::add() (null declaration fatal).
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$args['orderClass']} .ecs-events-list-separator-month",
											'attr'                => [
												'desktop' => [
													'value' => 'flex',
												],
											],
											'declarationFunction' => [ self::class, 'month_separator_layout_style_declaration' ],
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$args['orderClass']} .ecs-events-list-separator-month .ecs-events-list-separator-month__line",
											'attr'                => $attrs['MonthSeparatorLineColor']['decoration']['font']['font'] ?? [
												'desktop' => [
													'value' => [
														'color' => '#d5d5d5',
													],
												],
											],
											'declarationFunction' => [ self::class, 'month_separator_line_style_declaration' ],
										],
									],
								],
							],
						]
					),
		];

		// Cover image overlay color (cover layout only).
		// Emit via style engine so global colors resolve on PHP/frontend.
		$cover_overlay_toggle = $attrs['show_image_overlay']['innerContent']['desktop']['value'] ?? 'off';
		if ( is_array( $cover_overlay_toggle ) && isset( $cover_overlay_toggle['desktop']['value'] ) ) {
			$cover_overlay_toggle = $cover_overlay_toggle['desktop']['value'];
		}
		$cover_overlay_on = in_array( $cover_overlay_toggle, [ 'on', true, 'true', 1, '1' ], true );
		if ( ( 'cover' === $layout_value && $cover_overlay_on )
			|| ( $emit_all_layouts && ! empty( $attrs['ImageOverlayColor']['decoration']['background'] ) ) ) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'ImageOverlayColor',
					'styleProps' => [
						'background' => [
							'important' => true,
						],
					],
				]
			);
		}

		// Image Style with conditional alignment and border (only when layout is not 'cover')

		// Spacing stays on the img (module.json selector) — emit separately so it
		// never shares selectors with the image-link box-shadow target.
		$styles[] = $elements->style(
			[
				'attrName'   => 'imageStyle',
				'styleProps' => array_merge(
					$image_style_props,
					[
						'spacing' => [
							'selectors' => decm_breakpoint_style_selectors(
								"{$args['orderClass']} .image-column img, {$args['orderClass']} .tribe-events-event-image img"
							),
						],
					]
				),
			]
		);

		// Box shadow on the img — outer presets (1–5) and inset presets (6–7).
		// Inset shadows on the wrapping <a> are covered by the opaque img child.
		if ( $is_not_cover_layout ) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'imageStyle',
					'styleProps' => [
						'boxShadow' => [
							'important' => true,
							'selectors' => decm_breakpoint_style_selectors(
								implode(
									', ',
									[
										"{$args['orderClass']} .image-column img",
										"{$args['orderClass']} .tribe-events-event-image img",
										"{$args['orderClass']} .feature-image img",
									]
								)
							),
						],
					],
				]
			);
		}
		
		// Only apply border when layout is not 'cover'
		if ( $is_not_cover_layout ) {
			// Apply border to image
			$styles[] = $elements->style(
				[
					'attrName'   => 'imageStyle',
					'styleProps' => [
						'border' => [
							'selectors' => decm_breakpoint_style_selectors(
								"{$args['orderClass']} .image-column img, {$args['orderClass']} .tribe-events-event-image img"
							),
						],
					],
				]
			);
		}

		// Copy image border-radius onto the link so box-shadow follows rounded corners (D4 parity).
		if ( $is_not_cover_layout ) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'imageStyle',
					'styleProps' => [
						'border' => [
							'selectors' => decm_breakpoint_style_selectors(
								implode(
									', ',
									[
										"{$args['orderClass']} .image-column a.dec-image-overlay-url",
										"{$args['orderClass']} .image-column a.event__image-link",
										"{$args['orderClass']} .imge_callout > a.dec-image-overlay-url",
										"{$args['orderClass']} .imge_callout > a.event__image-link",
									]
								)
							),
						],
					],
				]
			);
		}
		
		// Apply border-radius to container (border width/color hidden via CSS) so overlay respects it
		// Only apply when layout is not 'cover'
		if ( $is_not_cover_layout ) {
			$styles[] = $elements->style(
				[
					'attrName' => 'imageStyle',
					'styleProps' => [
						'border' => [
							'selectors' => decm_breakpoint_style_selectors(
								"{$args['orderClass']} .tribe-events-event-image"
							),
						],
					],
				]
			);
		}

		$styles[] = $elements->style(
			[
				'attrName'   => 'detailStyle',
				'styleProps' => 'cover' === $layout_value ? [
					'spacing' => [
						'propertySelectors' => [
							'desktop' => [
								'value' => [
									'padding' => "{$args['orderClass']} .cover-container .event-container .main-layout-container",
								],
							],
							'tablet'  => [
								'value' => [
									'padding' => "{$args['orderClass']} .cover-container .event-container .main-layout-container",
								],
							],
							'phone'   => [
								'value' => [
									'padding' => "{$args['orderClass']} .cover-container .event-container .main-layout-container",
								],
							],
						],
					],
				] : [],
			]
		);

		$details_label_selector = decm_event_display_get_details_label_selectors( $args['orderClass'] );
		$styles[]               = $elements->style(
			[
				'attrName'   => 'detailsLabelsText',
				'styleProps' => [
					'font' => [
						'important' => true,
						'selectors' => [
							'desktop' => [ 'value' => $details_label_selector ],
							'tablet'  => [ 'value' => $details_label_selector ],
							'phone'   => [ 'value' => $details_label_selector ],
						],
					],
				],
			]
		);

		$details_text_selector = \decm_event_display_get_details_text_value_selectors( $args['orderClass'] );
		$details_text_line_height_selector = \decm_event_display_get_details_text_line_height_selectors( $args['orderClass'] );
		$details_text_align_selector = \function_exists( 'decm_event_display_get_details_text_align_selectors' )
			? \decm_event_display_get_details_text_align_selectors( $args['orderClass'] )
			: ( $args['orderClass'] . ' .decm-show-detail-center' );
		$details_font_attr = $attrs['DetailsText']['decoration']['font']['font'] ?? [];
		$styles[]              = $elements->style(
			[
				'attrName'   => 'DetailsText',
				'styleProps' => [
					'font' => [
						'important' => self::get_details_text_font_important(),
						'selectors' => [
							'desktop' => [ 'value' => $details_text_selector ],
							'tablet'  => [ 'value' => $details_text_selector ],
							'phone'   => [ 'value' => $details_text_selector ],
						],
					],
					// Size/color stay on value nodes; line-height targets detail rows/values
					// only (not the title). text-align targets .decm-show-detail-center (D4).
					'advancedStyles' => [
						[
							'componentName' => 'divi/common',
							'props'         => [
								'selector'            => $details_text_line_height_selector,
								'attr'                => $details_font_attr,
								'declarationFunction' => 'decm_event_display_details_text_line_height_style_declaration',
							],
						],
						[
							'componentName' => 'divi/common',
							'props'         => [
								'selector'            => $details_text_align_selector,
								'attr'                => $details_font_attr,
								'declarationFunction' => 'decm_event_display_details_font_text_align_style_declaration',
							],
						],
					],
				],
			]
		);

		// Details Link Color — declarationFunction + explicit selectors so Details Text
		// color (which used to target the same anchors with !important) cannot win.
		$details_link_selector = self::get_details_link_selectors( $args['orderClass'] );
		$styles[]              = $elements->style(
			[
				'attrName'   => 'DetailsLinkColor',
				'styleProps' => [
					'attrsFilter'    => static function ( $decoration_attrs ) {
						if ( is_array( $decoration_attrs ) ) {
							unset( $decoration_attrs['font'] );
						}

						return $decoration_attrs;
					},
					'advancedStyles' => [
						[
							'componentName' => 'divi/common',
							'props'         => [
								'selector'            => $details_link_selector,
								'attr'                => self::get_details_link_color_style_attr( $attrs ),
								'declarationFunction' => [ self::class, 'details_icon_color_style_declaration' ],
							],
						],
					],
				],
			]
		);

		$details_icon_selector = decm_event_display_get_details_icon_selectors( $args['orderClass'] );

		// Details Icon Color + Size.
		// Native FontStyle is skipped: converted modules can store a stale color at
		// decoration.font.{breakpoint}.value.color while the picker writes
		// decoration.font.font.{breakpoint}.value.color. Both emit !important, so the
		// stale color wins. Icon size stays on DetailsIconColor to avoid SizingStyle
		// fatals from DetailsIconSize on newer Divi.
		$styles[] = $elements->style(
			[
				'attrName'   => 'DetailsIconColor',
				'styleProps' => [
					'attrsFilter'    => static function ( $decoration_attrs ) {
						if ( is_array( $decoration_attrs ) ) {
							unset( $decoration_attrs['font'] );
						}

						return $decoration_attrs;
					},
					'advancedStyles' => [
						[
							'componentName' => 'divi/common',
							'props'         => [
								'selector'            => $details_icon_selector,
								'attr'                => self::get_details_icon_color_style_attr( $attrs ),
								'declarationFunction' => [ self::class, 'details_icon_color_style_declaration' ],
							],
						],
						[
							'componentName' => 'divi/common',
							'props'         => [
								'selector'            => $details_icon_selector,
								'attr'                => $attrs['DetailsIconSize']['innerContent'] ?? [],
								'declarationFunction' => [ self::class, 'details_icon_size_style_declaration' ],
							],
						],
					],
				],
			]
		);
		$styles[] = $elements->style(
			[
				'attrName' => 'NoResultsMessageText',
			]
		);

		$details_item_spacing_attr = $attrs['details_item_spacing']['innerContent'] ?? [];
		if ( ! decm_event_display_details_item_spacing_is_empty( $attrs ) ) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'details_item_spacing',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector'            => decm_event_display_get_details_item_row_selectors( $args['orderClass'] ),
									'attr'                => $details_item_spacing_attr,
									'declarationFunction' => [ self::class, 'details_item_spacing_style_declaration' ],
								],
							],
						],
					],
				]
			);
		}

		// ImageWidth CSS is already emitted via imageStyle advancedStyles (see above).

		// Overlay Icon Color — always emit so empty attrs still get module.json default (#ffffff).
		$overlay_icon_color_attr = $attrs['feature_image_overlay_icon_color']['decoration']['font']['font'] ?? [];
		if ( empty( $overlay_icon_color_attr ) || ! is_array( $overlay_icon_color_attr ) ) {
			$overlay_icon_color_attr = [
				'desktop' => [
					'value' => [
						'color' => '#ffffff',
					],
				],
			];
		}
		$styles[] = $elements->style(
			[
				'attrName'   => 'feature_image_overlay_icon_color',
				'styleProps' => [
					'advancedStyles' => [
						[
							'componentName' => 'divi/common',
							'props'         => [
								'selector'            => "{$args['orderClass']} .overlayop .event-overlay-icon, {$args['orderClass']} .event-overlay-icon",
								'attr'                => $overlay_icon_color_attr,
								'declarationFunction' => [ self::class, 'numeric_text_color_style_declaration' ],
							],
						],
					],
				],
			]
		);

		// Overlay Background Color
		$overlay_background_attr = $attrs['feature_image_overlay_background']['decoration']['background'] ?? [];
		if ( ! empty( $overlay_background_attr ) ) {
			$styles[] = $elements->style(
				[
					'attrName' => 'feature_image_overlay_background',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props' => [
									'selector'            => "{$args['orderClass']} .overlayop, {$args['orderClass']} .event-overlay-background",
									'attr'                => $overlay_background_attr,
									'declarationFunction' => [ self::class, 'numeric_background_color_style_declaration' ],
								],
							],
						],
					],
				]
			);
		}

		// Add remaining styles
		// MoreInfoButton with explicit alignment style (Sizing toggle uses decoration.sizing).
		$more_info_button_selector = decm_event_display_button_style_selector(
			$args['orderClass'],
			'.dec-more-info-button .act-view-more'
		);
		$more_info_button_style_props = array_merge(
			array(
				'selector'               => $more_info_button_selector,
				'customPostTypeSelector' => $more_info_button_selector,
			),
			self::get_button_alignment_style_props(
				$attrs['MoreInfoButton']['decoration'] ?? [],
				"{$args['orderClass']} .dec-more-info-button-item"
			)
		);
		$fullwidth_on_attr = [
			'desktop' => [ 'value' => 'on' ],
			'tablet'  => [ 'value' => 'on' ],
			'phone'   => [ 'value' => 'on' ],
		];
		$more_info_fullwidth_styles = [
			[
				'componentName' => 'divi/common',
				'props'         => [
					'selector'            => decm_event_display_button_style_selector(
						$args['orderClass'],
						array(
							'.events-main__container[data-more-info-fullwidth="on"] .dec-more-info-button .act-view-more',
							'.events-main__container[data-more-info-fullwidth="on"] .act-view-more.et_pb_button',
							'.decm-more-info-fullwidth .dec-more-info-button .act-view-more',
							'.decm-more-info-fullwidth .act-view-more.et_pb_button',
							'.act-view-more.act-view-more-fullwidth',
						)
					),
					'attr'                => $fullwidth_on_attr,
					'declarationFunction' => [ self::class, 'button_fullwidth_style_declaration' ],
				],
			],
			[
				'componentName' => 'divi/common',
				'props'         => [
					'selector'            => decm_event_display_button_style_selector(
						$args['orderClass'],
						array(
							'.events-main__container[data-more-info-fullwidth="on"] .event__show_more_if',
							'.events-main__container[data-more-info-fullwidth="on"] .dec-event-feed-buttons',
							'.events-main__container[data-more-info-fullwidth="on"] .dec-more-info-button-item',
							'.events-main__container[data-more-info-fullwidth="on"] .dec-more-info-button',
							'.events-main__container[data-more-info-fullwidth="on"] .ecs-showdetail.et_pb_button_wrapper',
							'.dec-button-item-fullwidth',
						)
					),
					'attr'                => $fullwidth_on_attr,
					'declarationFunction' => [ self::class, 'button_fullwidth_wrapper_style_declaration' ],
				],
			],
		];
		$more_info_button_style_props['advancedStyles'] = array_merge(
			$more_info_button_style_props['advancedStyles'] ?? [],
			$more_info_fullwidth_styles
		);
		$styles[] = $elements->style(
			[
				'attrName' => 'MoreInfoButton',
				'styleProps' => $more_info_button_style_props,
			]
		);

		// WebsiteButton with explicit alignment style
		$website_button_selector = decm_event_display_button_style_selector(
			$args['orderClass'],
			array(
				'.dec-website-button .act-view-website',
				'.dec-website-button > a.et_pb_button',
			)
		);
		$website_button_style_props = array(
			'selector'               => $website_button_selector,
			'customPostTypeSelector' => $website_button_selector,
		);
		$website_button_alignment_attr = $attrs['WebsiteButton']['decoration']['button'] ?? [];
		if ( ! empty( $website_button_alignment_attr ) ) {
			$website_button_style_props['advancedStyles'] = [
				[
					'componentName' => 'divi/common',
					'props' => [
						'selector' => "{$args['orderClass']} .dec-website-button.et_pb_button_wrapper",
						'attr' => $website_button_alignment_attr,
						'declarationFunction' => [ self::class, 'button_alignment_style_declaration' ],
					],
				],
			];
		}
		$styles[] = $elements->style(
			[
				'attrName' => 'WebsiteButton',
				'styleProps' => $website_button_style_props,
			]
		);

		// LoadMoreButton with explicit alignment style (Sizing toggle uses decoration.sizing).
		$load_more_button_selector = decm_event_display_button_style_selector(
			$args['orderClass'],
			array(
				'.dec-load-more > a.et_pb_button',
				'.dec-load-more > .load-more-btn',
				'.dec-load-more .load-more-btn',
			)
		);
		$load_more_button_style_props = array_merge(
			array(
				'selector'               => $load_more_button_selector,
				'customPostTypeSelector' => $load_more_button_selector,
			),
			self::get_button_alignment_style_props(
				$attrs['LoadMoreButton']['decoration'] ?? [],
				"{$args['orderClass']} .pagination-container .dec-load-more"
			)
		);
		$styles[] = $elements->style(
			[
				'attrName' => 'LoadMoreButton',
				'styleProps' => $load_more_button_style_props,
			]
		);

		$styles[] = $elements->style(
			[
				'attrName' => 'PagePaginationText',
			]
		);

		if ( ! empty( $attrs['paged_pagination_background_color']['decoration']['background'] ) ) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'paged_pagination_background_color',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector'            => "{$args['orderClass']} .dec-pagination.dec-prev-next a",
									'attr'                => $attrs['paged_pagination_background_color']['decoration']['background'],
									'declarationFunction' => [ self::class, 'numeric_background_color_style_declaration' ],
								],
							],
						],
					],
				]
			);
		}

		$styles[] = $elements->style(
			[
				'attrName' => 'paged_padding',
			]
		);

		$styles[] = $elements->style(
			[
				'attrName' => 'pagedPaginationBorder',
			]
		);

		// Pre-compute icon CSS — do not pass icon objects through CommonStyle
		// (StyleDeclarations::add requires string values; icon attrs are arrays).
		$paged_icon_styles = array_merge(
			self::build_pagination_icon_style_declarations(
				$attrs['paged_prev_button_icon']['innerContent'] ?? [],
				"{$args['orderClass']} .dec-pagination.dec-prev-next a.prev.dec-paged-custom-icon:not(.dec-paged-inline-icon):before"
			),
			self::build_pagination_icon_style_declarations(
				$attrs['paged_next_button_icon']['innerContent'] ?? [],
				"{$args['orderClass']} .dec-pagination.dec-prev-next a.next.dec-paged-custom-icon:not(.dec-paged-inline-icon):after"
			)
		);
		if ( ! empty( $paged_icon_styles ) ) {
			Style::add(
				[
					'id'            => $args['id'] . '-paged-pagination-icons',
					'name'          => $args['name'],
					'orderIndex'    => $args['orderIndex'],
					'storeInstance' => $args['storeInstance'],
					'styles'        => decm_sanitize_styles_for_style_add( $paged_icon_styles ),
				]
			);
		}

		$styles[] = $elements->style(
			[
				'attrName' => 'NumericPaginationText',
			]
		);

		$styles[] = $elements->style(
			[
				'attrName' => 'numericPaginationBorder',
			]
		);

		$styles[] = $elements->style(
			[
				'attrName' => 'numeric_padding',
			]
		);

		$pagination_align_attr = $attrs['pagination_align']['innerContent'] ?? [];
		if ( ! empty( $pagination_align_attr ) ) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'pagination_align',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector'            => "{$args['orderClass']} .dec-pagination.dec-numeric",
									'attr'                => $pagination_align_attr,
									'declarationFunction' => [ self::class, 'pagination_align_style_declaration' ],
								],
							],
						],
					],
				]
			);
		}

		$numeric_color_attrs = [
			[
				'attrName'            => 'numeric_first_button_background_color',
				'attr'                => $attrs['numeric_first_button_background_color']['decoration']['background'] ?? [],
				'declarationFunction' => [ self::class, 'numeric_background_color_style_declaration' ],
				'selector'            => "{$args['orderClass']} .dec-pagination.dec-numeric a.dec-page-text-first",
			],
			[
				'attrName'            => 'numeric_first_button_text_color',
				'attr'                => $attrs['numeric_first_button_text_color']['decoration']['font']['font'] ?? [],
				'declarationFunction' => [ self::class, 'numeric_text_color_style_declaration' ],
				'selector'            => "{$args['orderClass']} .dec-pagination.dec-numeric a.dec-page-text-first",
			],
			[
				'attrName'            => 'numeric_last_button_background_color',
				'attr'                => $attrs['numeric_last_button_background_color']['decoration']['background'] ?? [],
				'declarationFunction' => [ self::class, 'numeric_background_color_style_declaration' ],
				'selector'            => "{$args['orderClass']} .dec-pagination.dec-numeric a.dec-page-text-last",
			],
			[
				'attrName'            => 'numeric_last_button_text_color',
				'attr'                => $attrs['numeric_last_button_text_color']['decoration']['font']['font'] ?? [],
				'declarationFunction' => [ self::class, 'numeric_text_color_style_declaration' ],
				'selector'            => "{$args['orderClass']} .dec-pagination.dec-numeric a.dec-page-text-last",
			],
			[
				'attrName'            => 'numeric_page_background_color',
				'attr'                => $attrs['numeric_page_background_color']['decoration']['background'] ?? [],
				'declarationFunction' => [ self::class, 'numeric_background_color_style_declaration' ],
				'selector'            => "{$args['orderClass']} .dec-pagination.dec-numeric a.ecs-page-numbers:not(.dec-page-text-first):not(.dec-page-text-last):not(.current)",
			],
			[
				'attrName'            => 'numeric_page_text_color',
				'attr'                => $attrs['numeric_page_text_color']['decoration']['font']['font'] ?? [],
				'declarationFunction' => [ self::class, 'numeric_text_color_style_declaration' ],
				'selector'            => "{$args['orderClass']} .dec-pagination.dec-numeric a.ecs-page-numbers:not(.dec-page-text-first):not(.dec-page-text-last):not(.current)",
			],
			[
				'attrName'            => 'numeric_current_page_background_color',
				'attr'                => $attrs['numeric_current_page_background_color']['decoration']['background'] ?? [],
				'declarationFunction' => [ self::class, 'numeric_background_color_style_declaration' ],
				'selector'            => "{$args['orderClass']} .dec-pagination.dec-numeric a.ecs-page-numbers.current",
			],
			[
				'attrName'            => 'numeric_current_page_text_color',
				'attr'                => $attrs['numeric_current_page_text_color']['decoration']['font']['font'] ?? [],
				'declarationFunction' => [ self::class, 'numeric_text_color_style_declaration' ],
				'selector'            => "{$args['orderClass']} .dec-pagination.dec-numeric a.ecs-page-numbers.current",
			],
		];

		foreach ( $numeric_color_attrs as $numeric_color_attr ) {
			if ( empty( $numeric_color_attr['attr'] ) ) {
				continue;
			}

			$styles[] = $elements->style(
				[
					'attrName'   => $numeric_color_attr['attrName'],
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector'            => $numeric_color_attr['selector'],
									'attr'                => $numeric_color_attr['attr'],
									'declarationFunction' => $numeric_color_attr['declarationFunction'],
								],
							],
						],
					],
				]
			);
		}

		$numeric_icon_styles = array_merge(
			self::build_pagination_icon_style_declarations(
				$attrs['numeric_first_button_icon']['innerContent'] ?? [],
				"{$args['orderClass']} .dec-pagination.dec-numeric a.dec-page-text-first.dec-numeric-custom-icon:not(.dec-numeric-inline-icon):before"
			),
			self::build_pagination_icon_style_declarations(
				$attrs['numeric_last_button_icon']['innerContent'] ?? [],
				"{$args['orderClass']} .dec-pagination.dec-numeric a.dec-page-text-last.dec-numeric-custom-icon:not(.dec-numeric-inline-icon):after"
			)
		);
		if ( ! empty( $numeric_icon_styles ) ) {
			Style::add(
				[
					'id'            => $args['id'] . '-numeric-pagination-icons',
					'name'          => $args['name'],
					'orderIndex'    => $args['orderIndex'],
					'storeInstance' => $args['storeInstance'],
					'styles'        => decm_sanitize_styles_for_style_add( $numeric_icon_styles ),
				]
			);
		}

		$paged_layout_styles = decm_event_display_get_paged_pagination_scoped_layout_styles( $args['orderClass'] ?? '' );
		if ( ! empty( $paged_layout_styles ) ) {
			Style::add(
				[
					'id'            => $args['id'] . '-paged-pagination-layout',
					'name'          => $args['name'],
					'orderIndex'    => $args['orderIndex'],
					'storeInstance' => $args['storeInstance'],
					'styles'        => decm_sanitize_styles_for_style_add( $paged_layout_styles ),
				]
			);
		}

		$show_excerpt_visibility_styles = decm_build_show_excerpt_visibility_styles(
			$attrs['show_excerpt']['innerContent'] ?? [],
			"{$args['orderClass']} .event__des_excer, {$args['orderClass']} .ecs-excerpt, {$args['orderClass']} p.ecs-excerpt"
		);
		if ( ! empty( $show_excerpt_visibility_styles ) ) {
			Style::add(
				[
					'id'            => $args['id'] . '-show-excerpt-visibility',
					'name'          => $args['name'],
					'orderIndex'    => $args['orderIndex'],
					'storeInstance' => $args['storeInstance'],
					'styles'        => decm_sanitize_styles_for_style_add( $show_excerpt_visibility_styles ),
				]
			);
		}

		// Do NOT emit Show Pagination visibility via Style::add on orderClass/preset selectors.
		// That baked rules like:
		//   .preset--module--decm-event-display--default .pagination-container { display:none }
		// into the default preset stylesheet, so every module using that preset kept pagination
		// hidden even when the instance had Show Pagination ON.
		// Responsive hide is handled only by module classnames (decm-hide-pagination-*) +
		// excerpt-visibility.scss — those follow the instance attrs, not the preset selector.

		if ( function_exists( 'decm_build_all_details_visibility_style_batches' ) ) {
			foreach ( decm_build_all_details_visibility_style_batches( $attrs, $args['orderClass'] ?? '' ) as $batch ) {
				Style::add(
					[
						'id'            => $args['id'] . '-' . $batch['id_suffix'],
						'name'          => $args['name'],
						'orderIndex'    => $args['orderIndex'],
						'storeInstance' => $args['storeInstance'],
						'styles'        => decm_sanitize_styles_for_style_add( $batch['styles'] ),
					]
				);
			}
		}

		$button_fullwidth_override_styles = decm_event_display_get_button_fullwidth_override_styles(
			$args['orderClass'] ?? '',
			decm_event_display_read_on_off_breakpoints( $attrs['button_make_fullwidth'] ?? array() ),
			decm_event_display_read_on_off_breakpoints( $attrs['website_button_make_fullwidth'] ?? array() )
		);

		Style::add(
			[
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => decm_sanitize_styles_for_style_add( $styles ),
			]
		);

		if ( ! empty( $button_fullwidth_override_styles ) ) {
			Style::add(
				[
					'id'            => $args['id'] . '-more-info-fullwidth',
					'name'          => $args['name'],
					'orderIndex'    => $args['orderIndex'],
					'storeInstance' => $args['storeInstance'],
					'styles'        => decm_sanitize_styles_for_style_add( $button_fullwidth_override_styles ),
				]
			);
		}
	}

	/**
	 * Hide event excerpt at breakpoints where Show Excerpt is off.
	 *
	 * @param array  $inner_content Show Excerpt innerContent breakpoint map.
	 * @param string $selector      Excerpt wrapper selector.
	 * @return array<int, array<string, mixed>>
	 */
	public static function build_show_excerpt_visibility_styles( array $inner_content, string $selector ): array {
		return decm_build_show_excerpt_visibility_styles( $inner_content, $selector );
	}

	/**
	 * Month separator flex layout (keeps divider visible in VB).
	 *
	 * @since ??
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function month_separator_layout_style_declaration( $params = [] ): string {
		return 'display: flex !important; align-items: center; width: 100% !important; max-width: 100%; box-sizing: border-box; overflow: visible !important; grid-column: 1 / -1;';
	}

	/**
	 * Month separator divider line styles.
	 *
	 * @since ??
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function month_separator_line_style_declaration( $params = [] ): string {
		$color = self::extract_font_color_value( $params['attrValue'] ?? [] );
		if ( empty( $color ) ) {
			$color = '#d5d5d5';
		}

		return 'display: block !important; flex: 1 1 0% !important; min-width: 0 !important; width: auto !important; height: 1px !important; margin-left: 20px; background-color: ' . esc_attr( $color ) . ' !important; --decm-month-separator-line-color: ' . esc_attr( $color ) . ';';
	}

	/**
	 * Callout background color (list/grid/cover callout classes).
	 *
	 * @since ??
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function callout_background_color_declaration( array $params ): string {
		$declaration = self::overlay_background_color_declaration( $params );

		if ( empty( $declaration ) ) {
			return '';
		}

		return $declaration . ' !important;';
	}

	/**
	 * Absolute/overlay callout horizontal alignment.
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function callout_overlay_alignment_style_declaration( array $params ): string {
		$alignment = $params['attrValue'] ?? 'left';
		if ( is_array( $alignment ) ) {
			$alignment = $alignment['desktop']['value'] ?? $alignment['value'] ?? 'left';
		}
		$alignment = is_string( $alignment ) ? $alignment : 'left';

		switch ( $alignment ) {
			case 'center':
				return 'position: absolute !important; left: 50% !important; right: auto !important; transform: translateX(-50%) !important;';
			case 'right':
				return 'position: absolute !important; left: auto !important; right: 15px !important; transform: none !important;';
			case 'left':
			default:
				return 'position: absolute !important; left: 15px !important; right: auto !important; transform: none !important;';
		}
	}

	/**
	 * Full-width flex parents so in-flow callout alignment works without a featured image.
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function callout_flow_parent_alignment_style_declaration( array $params ): string {
		$alignment = $params['attrValue'] ?? 'left';
		if ( is_array( $alignment ) ) {
			$alignment = $alignment['desktop']['value'] ?? $alignment['value'] ?? 'left';
		}
		$alignment = is_string( $alignment ) ? $alignment : 'left';

		switch ( $alignment ) {
			case 'center':
				$align_items = 'center';
				break;
			case 'right':
				$align_items = 'flex-end';
				break;
			case 'left':
			default:
				$align_items = 'flex-start';
				break;
		}

		return sprintf(
			'width: 100%% !important; max-width: 100%% !important; box-sizing: border-box !important; display: flex !important; flex-direction: column !important; align-items: %s !important;',
			$align_items
		);
	}

	/**
	 * In-flow callout horizontal alignment.
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function callout_flow_alignment_style_declaration( array $params ): string {
		$alignment = $params['attrValue'] ?? 'left';
		if ( is_array( $alignment ) ) {
			$alignment = $alignment['desktop']['value'] ?? $alignment['value'] ?? 'left';
		}
		$alignment = is_string( $alignment ) ? $alignment : 'left';

		switch ( $alignment ) {
			case 'center':
				return 'position: relative !important; left: auto !important; right: auto !important; transform: none !important; justify-self: center !important; align-self: center !important;';
			case 'right':
				return 'position: relative !important; left: auto !important; right: auto !important; transform: none !important; justify-self: end !important; align-self: flex-end !important;';
			case 'left':
			default:
				return 'position: relative !important; left: auto !important; right: auto !important; transform: none !important; justify-self: start !important; align-self: flex-start !important;';
		}
	}

	/**
	 * Callout border + radius (list/grid/cover callout classes).
	 *
	 * @since ??
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function normalize_callout_border_attr_value( $attr_value ) {
		if ( ! is_array( $attr_value ) ) {
			return array();
		}

		if ( isset( $attr_value['radius'] ) || isset( $attr_value['styles'] ) ) {
			return $attr_value;
		}

		if ( isset( $attr_value['value'] ) && is_array( $attr_value['value'] ) ) {
			return self::normalize_callout_border_attr_value( $attr_value['value'] );
		}

		return $attr_value;
	}

	/**
	 * Format radius values from the border control.
	 *
	 * @param mixed $value Radius value.
	 *
	 * @return string
	 */
	public static function format_callout_radius_value( $value ) {
		if ( $value === '' || $value === null ) {
			return '';
		}

		if ( is_numeric( $value ) ) {
			return $value . 'px';
		}

		$string_value = trim( (string) $value );

		if ( preg_match( '/^\d+(\.\d+)?$/', $string_value ) ) {
			return $string_value . 'px';
		}

		return $string_value;
	}

	public static function callout_border_style_declaration( array $params ): string {
		$attr_value = self::normalize_callout_border_attr_value( $params['attrValue'] ?? array() );

		if ( empty( $attr_value ) ) {
			return '';
		}

		$declarations = array();
		$radius       = $attr_value['radius'] ?? array();
		$border_all   = isset( $attr_value['styles']['all'] ) ? $attr_value['styles']['all'] : array();

		if ( ! empty( $radius ) && is_array( $radius ) ) {
			$top_left       = self::format_callout_radius_value( $radius['topLeft'] ?? '' );
			$top_right      = self::format_callout_radius_value( $radius['topRight'] ?? '' );
			$bottom_left    = self::format_callout_radius_value( $radius['bottomLeft'] ?? '' );
			$bottom_right   = self::format_callout_radius_value( $radius['bottomRight'] ?? '' );
			$sync           = $radius['sync'] ?? 'off';
			$corners_linked = in_array( $sync, array( 'on', true, 'true', 1, '1' ), true );

			if ( $corners_linked ) {
				$uniform_radius = $top_left ?: $top_right ?: $bottom_left ?: $bottom_right;
				if ( ! empty( $uniform_radius ) ) {
					$declarations[] = "border-radius: {$uniform_radius} !important";
					$declarations[] = 'overflow: hidden !important';
				}
			} else {
				if ( ! empty( $top_left ) ) {
					$declarations[] = "border-top-left-radius: {$top_left} !important";
				}
				if ( ! empty( $top_right ) ) {
					$declarations[] = "border-top-right-radius: {$top_right} !important";
				}
				if ( ! empty( $bottom_right ) ) {
					$declarations[] = "border-bottom-right-radius: {$bottom_right} !important";
				}
				if ( ! empty( $bottom_left ) ) {
					$declarations[] = "border-bottom-left-radius: {$bottom_left} !important";
				}
				if ( ! empty( $top_left ) || ! empty( $top_right ) || ! empty( $bottom_left ) || ! empty( $bottom_right ) ) {
					$declarations[] = 'overflow: hidden !important';
				}
			}
		}

		if ( ! empty( $border_all ) && is_array( $border_all ) ) {
			if ( ! empty( $border_all['width'] ) ) {
				$declarations[] = "border-width: {$border_all['width']} !important";
			}
			if ( ! empty( $border_all['style'] ) ) {
				$declarations[] = "border-style: {$border_all['style']} !important";
			}
			if ( ! empty( $border_all['color'] ) ) {
				$declarations[] = "border-color: {$border_all['color']} !important";
			}
		}

		return implode( '; ', $declarations );
	}

	/**
	 * Image alignment style declaration.
	 *
	 * This function will declare image alignment style based on alignment value.
	 * Divi's responsive system will call this function for each breakpoint automatically.
	 *
	 * @since ??
	 *
	 * @param array $params An array of arguments.
	 *
	 * @return string CSS declaration string.
	 */
	public static function image_alignment_style_declaration( array $params ): string {
		// Get alignment value - the system passes the current breakpoint's value
		$alignment = $params['attrValue'] ?? 'left';

		// Flex alignment keeps fixed Image Width values alignable inside a full-width wrapper.
		$style_declarations = [
			'display: flex',
			'width: 100%',
			'max-width: 100%',
		];
		
		switch ( $alignment ) {
			case 'center':
				$style_declarations[] = 'justify-content: center';
				break;
			case 'right':
				$style_declarations[] = 'justify-content: flex-end';
				break;
			case 'left':
			default:
				$style_declarations[] = 'justify-content: flex-start';
				break;
		}

		return implode( '; ', $style_declarations );
	}

	/**
	 * Image width style declaration.
	 *
	 * This function will declare image width style based on width value.
	 *
	 * @since ??
	 *
	 * @param array $params An array of arguments.
	 *
	 * @return string CSS declaration string.
	 */
	public static function list_layout_grid_columns_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';

		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$columns = $attr_value['desktop']['value'];
		} elseif ( is_string( $attr_value ) ) {
			$columns = $attr_value;
		} else {
			$columns = '';
		}

		if ( empty( $columns ) ) {
			return '';
		}

		return "grid-template-columns: {$columns} !important;";
	}

	public static function image_width_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		
		// Handle innerContent structure: could be string or array with desktop.value
		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$width = $attr_value['desktop']['value'];
		} elseif ( is_string( $attr_value ) ) {
			$width = $attr_value;
		} else {
			$width = '';
		}

		$width = is_string( $width ) ? trim( $width ) : '';
		if ( '' === $width ) {
			return 'width: 100% !important; max-width: 100% !important; height: auto;';
		}

		return "width: {$width} !important; max-width: 100% !important; height: auto;";
	}

	/**
	 * Image aspect ratio style declaration.
	 *
	 * This function will declare image aspect ratio style based on aspect ratio value.
	 *
	 * @since ??
	 *
	 * @param array $params An array of arguments.
	 *
	 * @return string CSS declaration string.
	 */
	public static function image_aspect_ratio_style_declaration( array $params ): string {
		$aspect_ratio = $params['attrValue'] ?? 'unset';
		
		if ( empty( $aspect_ratio ) || 'unset' === $aspect_ratio ) {
			return '';
		}

		if ( '16/8' === $aspect_ratio ) {
			$aspect_ratio = '16/9';
		}
		
		return "aspect-ratio: {$aspect_ratio}; object-fit: cover;";
	}

	/**
	 * Details icon size style declaration.
	 *
	 * This function will declare details icon size style based on font-size value.
	 *
	 * @since ??
	 *
	 * @param array $params An array of arguments.
	 *
	 * @return string CSS declaration string.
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

		// Empty or module.json default must not print font-size: 14px !important —
		// that overrides default-preset CSS (e.g. 52px) on .preset--… selectors.
		if ( '' === $size || '14px' === $size || '14' === $size ) {
			return '';
		}

		return "font-size: {$size} !important;";
	}

	/**
	 * Detail item spacing style declaration.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function details_item_spacing_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		$size       = '';

		if ( is_array( $attr_value ) ) {
			if ( isset( $attr_value['value'] ) ) {
				$size = (string) $attr_value['value'];
			} elseif ( isset( $attr_value['desktop']['value'] ) ) {
				$size = (string) $attr_value['desktop']['value'];
			}
		} elseif ( is_string( $attr_value ) ) {
			$size = $attr_value;
		}

		$size = trim( $size );

		if ( '' === $size ) {
			return '';
		}

		return "margin-bottom: {$size} !important;";
	}

	/**
	 * Overlay background color style declaration.
	 *
	 * This function will declare overlay background color style based on color value.
	 * Handles both simple colors and global colors.
	 *
	 * @since ??
	 *
	 * @param array $params An array of arguments.
	 *
	 * @return string CSS declaration string.
	 */
	public static function overlay_background_color_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? null;

		if ( empty( $attr_value ) ) {
			return '';
		}

		$color_value = '';

		if ( is_string( $attr_value ) ) {
			$color_value = $attr_value;
		} elseif ( is_array( $attr_value ) ) {
			if ( isset( $attr_value['color'] ) ) {
				if ( is_string( $attr_value['color'] ) ) {
					$color_value = $attr_value['color'];
				} elseif ( is_array( $attr_value['color'] ) ) {
					$color_value = self::extract_font_color_value( $attr_value['color'] );
				}
			} else {
				$color_value = self::extract_font_color_value( $attr_value );
			}
		}

		if ( empty( $color_value ) || ! is_string( $color_value ) ) {
			return '';
		}

		$color_value = self::normalize_global_color_token( $color_value );

		return "background-color: {$color_value}";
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
	/**
	 * Numeric pagination alignment style declaration.
	 *
	 * @since ??
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function pagination_align_style_declaration( array $params ): string {
		$alignment = $params['attrValue'] ?? '';

		if ( is_array( $alignment ) ) {
			if ( isset( $alignment['desktop']['value'] ) && is_string( $alignment['desktop']['value'] ) ) {
				$alignment = $alignment['desktop']['value'];
			} elseif ( isset( $alignment['value'] ) && is_string( $alignment['value'] ) ) {
				$alignment = $alignment['value'];
			} else {
				$alignment = '';
			}
		}

		if ( empty( $alignment ) || ! is_string( $alignment ) ) {
			return '';
		}

		if ( 'center' === $alignment ) {
			return 'margin-left: auto !important; margin-right: auto !important;';
		}

		if ( 'left' === $alignment ) {
			return 'margin-left: 0 !important; margin-right: auto !important;';
		}

		return 'margin-left: auto !important; margin-right: 0 !important;';
	}

	/**
	 * Numeric pagination icon pseudo-element declaration.
	 *
	 * @since ??
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	/**
	 * Extract a font color from the color picker attr structure.
	 *
	 * @param mixed $attr_value Font attr value.
	 *
	 * @return string
	 */
	public static function extract_font_color_value( $attr_value ): string {
		if ( empty( $attr_value ) ) {
			return '';
		}

		if ( is_string( $attr_value ) ) {
			return self::normalize_global_color_token( $attr_value );
		}

		if ( ! is_array( $attr_value ) ) {
			return '';
		}

		// Global / Divi color object: [ 'type' => 'global-color'|'color', 'value' => 'gcid-...'|['name'=>...] ]
		if ( isset( $attr_value['type'] ) && is_string( $attr_value['type'] ) && isset( $attr_value['value'] ) ) {
			$type = strtolower( $attr_value['type'] );
			if ( false !== strpos( $type, 'global' ) || 'color' === $type ) {
				if ( is_string( $attr_value['value'] ) ) {
					return self::normalize_global_color_token( $attr_value['value'] );
				}
				if ( is_array( $attr_value['value'] ) ) {
					if ( isset( $attr_value['value']['name'] ) && is_string( $attr_value['value']['name'] ) ) {
						return self::normalize_global_color_token( $attr_value['value']['name'] );
					}
					if ( isset( $attr_value['value']['id'] ) && is_string( $attr_value['value']['id'] ) ) {
						return self::normalize_global_color_token( $attr_value['value']['id'] );
					}
				}
			}
		}

		if ( isset( $attr_value['color'] ) ) {
			if ( is_string( $attr_value['color'] ) ) {
				return self::normalize_global_color_token( $attr_value['color'] );
			}
			if ( is_array( $attr_value['color'] ) ) {
				$nested = self::extract_font_color_value( $attr_value['color'] );
				if ( '' !== $nested ) {
					return $nested;
				}
			}
		}

		if ( isset( $attr_value['font']['desktop']['value']['color'] ) ) {
			$nested = self::extract_font_color_value( $attr_value['font']['desktop']['value']['color'] );
			if ( '' !== $nested ) {
				return $nested;
			}
		}

		if ( isset( $attr_value['desktop']['value']['color'] ) ) {
			$nested = self::extract_font_color_value( $attr_value['desktop']['value']['color'] );
			if ( '' !== $nested ) {
				return $nested;
			}
		}

		if ( isset( $attr_value['desktop']['value'] ) && is_string( $attr_value['desktop']['value'] ) ) {
			$nested = self::extract_font_color_value( $attr_value['desktop']['value'] );
			if ( '' !== $nested ) {
				return $nested;
			}
		}

		if ( isset( $attr_value['desktop']['value'] ) && is_array( $attr_value['desktop']['value'] ) ) {
			$nested = self::extract_font_color_value( $attr_value['desktop']['value'] );
			if ( '' !== $nested ) {
				return $nested;
			}
		}

		// Phone/tablet-only Title colors (user set white on mobile, not desktop).
		foreach ( array( 'tabletWide', 'tablet', 'phoneWide', 'phone' ) as $breakpoint ) {
			if ( ! isset( $attr_value[ $breakpoint ] ) || ! is_array( $attr_value[ $breakpoint ] ) ) {
				continue;
			}

			$bp_value = $attr_value[ $breakpoint ]['value'] ?? $attr_value[ $breakpoint ];
			if ( is_array( $bp_value ) && isset( $bp_value['color'] ) ) {
				$nested = self::extract_font_color_value( $bp_value['color'] );
			} else {
				$nested = self::extract_font_color_value( $bp_value );
			}

			if ( '' !== $nested ) {
				return $nested;
			}
		}

		return '';
	}

	/**
	 * Normalize Divi global color tokens to usable CSS values.
	 *
	 * @param string $value Raw color token.
	 * @return string
	 */
	public static function normalize_global_color_token( string $value ): string {
		$value = trim( $value );

		if ( '' === $value ) {
			return '';
		}

		if ( 0 === strpos( $value, 'var(' ) ) {
			return $value;
		}

		if ( 0 === strpos( $value, 'gcid-' ) ) {
			return 'var(--' . $value . ')';
		}

		// Divi 5: $variable({"type":"color","value":{"name":"gcid-...","settings":{}}})$
		// Without this, Title Text Color stays unresolved until the VB Title Text group
		// mounts — FE/VB show theme blue, then jump to the saved global color.
		if ( 0 === strpos( $value, '$variable(' ) && ')$' === substr( $value, -2 ) ) {
			$json_part = trim( substr( $value, strlen( '$variable(' ), -2 ) );
			$parsed    = json_decode( $json_part, true );

			if ( is_array( $parsed ) && isset( $parsed['value'] ) ) {
				if ( is_string( $parsed['value'] ) ) {
					return self::normalize_global_color_token( $parsed['value'] );
				}
				if ( is_array( $parsed['value'] ) ) {
					$name = '';
					if ( isset( $parsed['value']['name'] ) && is_string( $parsed['value']['name'] ) ) {
						$name = $parsed['value']['name'];
					} elseif ( isset( $parsed['value']['id'] ) && is_string( $parsed['value']['id'] ) ) {
						$name = $parsed['value']['id'];
					}
					if ( '' !== $name ) {
						return self::normalize_global_color_token( $name );
					}
				}
			}

			if ( preg_match( '/"name"\s*:\s*"(gcid-[^"]+)"/', $value, $matches ) ) {
				return 'var(--' . $matches[1] . ')';
			}

			return '';
		}

		return $value;
	}

	/**
	 * Numeric pagination element text color with !important override.
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function numeric_text_color_style_declaration( array $params ): string {
		$color = self::extract_font_color_value( $params['attrValue'] ?? [] );

		if ( empty( $color ) ) {
			return '';
		}

		return "color: {$color} !important; -webkit-text-fill-color: {$color} !important;";
	}

	/**
	 * Font styleProps.important for Details Text — color is not !important so
	 * Details Link Color can override on anchors.
	 *
	 * Lives on the trait so module_styles() cannot fatal if the global helper
	 * is missing (namespace lookup / stale deploy).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_details_text_font_important() {
		if ( \function_exists( 'decm_event_display_get_details_text_font_important' ) ) {
			return \decm_event_display_get_details_text_font_important();
		}

		$font_props = array(
			'size'           => true,
			'lineHeight'     => false,
			'letterSpacing'  => true,
			'fontWeight'     => true,
			'fontStyle'      => true,
			'textTransform'  => true,
			'textDecoration' => true,
			'color'          => false,
		);

		return array(
			'font' => array(
				'desktop' => array( 'value' => $font_props ),
				'tablet'  => array( 'value' => $font_props ),
				'phone'   => array( 'value' => $font_props ),
			),
		);
	}

	/**
	 * CSS selectors for Details Link Color (anchors only).
	 *
	 * @param string $order_class Module order class.
	 * @return string
	 */
	public static function get_details_link_selectors( $order_class ) {
		if ( \function_exists( 'decm_event_display_get_details_link_selectors' ) ) {
			return \decm_event_display_get_details_link_selectors( $order_class );
		}

		$link_suffixes = array(
			'event__website a',
			'event__website_value a',
			'event__venue a',
			'event__venue_value a',
			'event__organizer a',
			'event__organizer_value a',
			'event__instructor_value a',
			'event__category a',
			'event__category_value a',
			'event__tag a',
			'event__tag_value a',
			'event__ticket_value a',
			'event__rsvp_value a',
			'event__additional_field_value a',
		);

		$scopes = array(
			$order_class,
			"{$order_class} .decm-show-detail-center",
			"{$order_class} .event__details_inline",
		);
		$parts  = array();

		foreach ( $scopes as $scope ) {
			foreach ( $link_suffixes as $suffix ) {
				$parts[] = "{$scope} .{$suffix}";
			}
		}

		return implode( ', ', $parts );
	}

	/**
	 * Font attr for Details Icon Color.
	 *
	 * Prefers the color picker path (decoration.font.font.*) over a stale converted
	 * path (decoration.font.{breakpoint}.value.color).
	 *
	 * @param array $attrs Module attributes.
	 *
	 * @return array
	 */
	public static function get_details_icon_color_style_attr( array $attrs ): array {
		return self::get_font_picker_color_style_attr( $attrs, 'DetailsIconColor' );
	}

	/**
	 * Font attr for Details Link Color.
	 *
	 * Prefers the color picker path (decoration.font.font.*) over a stale converted
	 * path (decoration.font.{breakpoint}.value.color).
	 *
	 * @param array $attrs Module attributes.
	 *
	 * @return array
	 */
	public static function get_details_link_color_style_attr( array $attrs ): array {
		return self::get_font_picker_color_style_attr( $attrs, 'DetailsLinkColor' );
	}

	/**
	 * Font attr for a Design color picker stored at decoration.font.font.*.
	 *
	 * @param array  $attrs     Module attributes.
	 * @param string $attr_name Attribute name (DetailsIconColor, DetailsLinkColor).
	 *
	 * @return array
	 */
	public static function get_font_picker_color_style_attr( array $attrs, $attr_name ): array {
		$font = $attrs[ $attr_name ]['decoration']['font'] ?? [];

		if ( ! is_array( $font ) ) {
			return [];
		}

		$picker = $font['font'] ?? [];
		if ( is_array( $picker ) && '' !== self::extract_font_color_value( $picker ) ) {
			return self::normalize_font_picker_color_attr( $picker );
		}

		$promoted = [];
		foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
			if ( isset( $font[ $breakpoint ] ) && is_array( $font[ $breakpoint ] ) ) {
				$promoted[ $breakpoint ] = $font[ $breakpoint ];
			}
		}

		return self::normalize_font_picker_color_attr( $promoted );
	}

	/**
	 * Promote converted color strings at desktop.value into desktop.value.color.
	 *
	 * Some D4→D5 conversions store the hex on value itself instead of value.color.
	 *
	 * @param array $font_attr Font picker or promoted breakpoint attr.
	 * @return array
	 */
	public static function normalize_font_picker_color_attr( array $font_attr ): array {
		foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
			if ( ! isset( $font_attr[ $breakpoint ]['value'] ) ) {
				continue;
			}

			$value = $font_attr[ $breakpoint ]['value'];
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				$font_attr[ $breakpoint ]['value'] = array(
					'color' => trim( $value ),
				);
			}
		}

		return $font_attr;
	}

	/**
	 * Details icon color. Empty when unset so bundle.css default can apply.
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function details_icon_color_style_declaration( array $params ): string {
		$color = self::extract_font_color_value( $params['attrValue'] ?? [] );

		if ( empty( $color ) ) {
			return '';
		}

		// Skip module.json default blue so assigned/default preset icon color can win
		// (same cascade as DetailsIconSize skipping 14px).
		$default_color = function_exists( 'decm_event_display_get_default_details_icon_color' )
			? decm_event_display_get_default_details_icon_color()
			: '#326BFF';
		if ( 0 === strcasecmp( (string) $color, (string) $default_color ) ) {
			return '';
		}

		return 'color: ' . esc_attr( $color ) . ' !important; -webkit-text-fill-color: ' . esc_attr( $color ) . ' !important;';
	}

	/**
	 * Event title color from Design → Title Text Color (incl. $variable / gcid).
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function event_title_color_style_declaration( array $params ): string {
		$color = self::extract_font_color_value( $params['attrValue'] ?? [] );

		if ( empty( $color ) ) {
			return '';
		}

		$safe = esc_attr( $color );

		return "color: {$safe} !important; -webkit-text-fill-color: {$safe} !important;";
	}

	/**
	 * Pre-resolve EventTitle font colors per breakpoint (phone-only white included).
	 *
	 * Returns plain CSS color strings so Divi CommonStyle emits them on first paint
	 * instead of waiting for Design → Title Text to mount.
	 *
	 * @param array $attrs Module attributes.
	 *
	 * @return array<string, array{value: string}>
	 */
	public static function get_event_title_color_style_attr( array $attrs ): array {
		$font = $attrs['EventTitle']['decoration']['font']['font'] ?? null;

		if ( ! is_array( $font ) ) {
			// Fallback: converted path decoration.font.{breakpoint}.value.color
			$font = $attrs['EventTitle']['decoration']['font'] ?? [];
		}

		if ( ! is_array( $font ) ) {
			return [];
		}

		$resolved  = [];
		$breakpoints = array( 'desktop', 'tabletWide', 'tablet', 'phoneWide', 'phone' );

		foreach ( $breakpoints as $breakpoint ) {
			if ( ! isset( $font[ $breakpoint ] ) || ! is_array( $font[ $breakpoint ] ) ) {
				continue;
			}

			$bp    = $font[ $breakpoint ];
			$value = $bp['value'] ?? null;
			$color = '';

			if ( is_array( $value ) ) {
				$color = self::extract_font_color_value( $value['color'] ?? $value );
			} elseif ( is_string( $value ) ) {
				$color = self::extract_font_color_value( $value );
			}

			if ( '' === $color && isset( $bp['color'] ) ) {
				$color = self::extract_font_color_value( $bp['color'] );
			}

			if ( '' !== $color ) {
				$resolved[ $breakpoint ] = array(
					'value' => $color,
				);
			}
		}

		return $resolved;
	}

	/**
	 * Numeric pagination element background color with !important override.
	 *
	 * @param array $params Style declaration params.
	 *
	 * @return string CSS declaration string.
	 */
	public static function numeric_background_color_style_declaration( array $params ): string {
		$declaration = self::overlay_background_color_declaration( $params );

		if ( empty( $declaration ) ) {
			return '';
		}

		return $declaration . ' !important;';
	}

	public static function numeric_pagination_icon_style_declaration( array $params ): string {
		$icon_attr = $params['attrValue'] ?? [];

		if ( empty( $icon_attr ) || ! is_array( $icon_attr ) ) {
			return '';
		}

		return self::pagination_icon_css_declaration( $icon_attr );
	}

	/**
	 * Build a CSS declaration string from an icon attribute value.
	 *
	 * @param array $icon_attr Icon picker value (unicode/type/weight).
	 *
	 * @return string
	 */
	public static function pagination_icon_css_declaration( array $icon_attr ): string {
		if ( empty( $icon_attr ) ) {
			return '';
		}

		// Match Divi Icon::style_declaration — unicode escape form for CSS content.
		$processed_icon = Utils::process_font_icon( $icon_attr, false, true );

		if ( empty( $processed_icon ) || ! is_string( $processed_icon ) ) {
			// Fallback: decoded glyph when icon list lookup is unavailable.
			$processed_icon = Utils::process_font_icon( $icon_attr );
		}

		if ( empty( $processed_icon ) || ! is_string( $processed_icon ) ) {
			return '';
		}

		$escaped_icon = Utils::escape_font_icon( $processed_icon );
		if ( empty( $escaped_icon ) || ! is_string( $escaped_icon ) ) {
			$escaped_icon = $processed_icon;
		}

		$font_family = Utils::is_fa_icon( $icon_attr ) ? 'FontAwesome' : 'ETmodules';
		$font_weight = isset( $icon_attr['weight'] ) ? (string) $icon_attr['weight'] : '400';

		return sprintf(
			'content: \'%s\' !important; font-family: "%s" !important; font-weight: %s !important;',
			$escaped_icon,
			esc_attr( $font_family ),
			esc_attr( $font_weight )
		);
	}

	/**
	 * Pre-compute resolved style declarations for a pagination icon attr.
	 *
	 * Avoids passing icon arrays through CommonStyle / StyleDeclarations::add().
	 *
	 * @param array  $icon_inner_content Icon innerContent breakpoint map.
	 * @param string $selector           CSS selector for the pseudo-element.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function build_pagination_icon_style_declarations( array $icon_inner_content, string $selector ): array {
		if ( empty( $icon_inner_content ) || '' === $selector ) {
			return [];
		}

		$declarations = [];

		foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
			$icon_value = $icon_inner_content[ $breakpoint ]['value'] ?? null;

			if ( ! is_array( $icon_value ) ) {
				continue;
			}

			$css = self::pagination_icon_css_declaration( $icon_value );

			if ( '' === $css ) {
				continue;
			}

			$at_rules = false;
			if ( 'tablet' === $breakpoint ) {
				$at_rules = '@media only screen and (max-width: 980px)';
			} elseif ( 'phone' === $breakpoint ) {
				$at_rules = '@media only screen and (max-width: 767px)';
			}

			$declarations[] = [
				'atRules'     => $at_rules,
				'selector'    => $selector,
				'declaration' => $css,
			];
		}

		// Fallback: raw value without breakpoint wrapper.
		if ( empty( $declarations ) && isset( $icon_inner_content['unicode'] ) ) {
			$css = self::pagination_icon_css_declaration( $icon_inner_content );
			if ( '' !== $css ) {
				$declarations[] = [
					'atRules'     => false,
					'selector'    => $selector,
					'declaration' => $css,
				];
			}
		}

		return $declarations;
	}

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

	public static function button_alignment_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? [];
		$alignment  = '';

		if ( is_string( $attr_value ) ) {
			$alignment = $attr_value;
		} elseif ( is_array( $attr_value ) ) {
			if ( ! empty( $attr_value['alignment'] ) && is_string( $attr_value['alignment'] ) ) {
				$alignment = $attr_value['alignment'];
			} elseif ( isset( $attr_value['desktop']['value']['alignment'] ) ) {
				$alignment = $attr_value['desktop']['value']['alignment'];
			} elseif ( isset( $attr_value['desktop']['alignment'] ) ) {
				$alignment = $attr_value['desktop']['alignment'];
			} elseif ( isset( $attr_value['value']['alignment'] ) ) {
				$alignment = $attr_value['value']['alignment'];
			} elseif ( isset( $attr_value['desktop']['value'] ) && is_string( $attr_value['desktop']['value'] ) ) {
				$alignment = $attr_value['desktop']['value'];
			} elseif ( isset( $attr_value['value'] ) && is_string( $attr_value['value'] ) ) {
				$alignment = $attr_value['value'];
			}
		}

		if ( empty( $alignment ) || ! is_string( $alignment ) ) {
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

	public static function button_fullwidth_style_declaration( array $params ): string {
		unset( $params );

		// Block + centered text (not flex) so Divi ::after icons keep left/right placement.
		return 'display:block!important;width:100%!important;max-width:100%!important;min-width:100%!important;box-sizing:border-box!important;text-align:center!important;position:relative!important;';
	}

	public static function button_fullwidth_wrapper_style_declaration( array $params ): string {
		unset( $params );

		return 'display:block!important;width:100%!important;max-width:100%!important;min-width:0!important;box-sizing:border-box!important;';
	}

	/**
	 * Typography fallback styles when the user has not set custom font sizes.
	 *
	 * @param array  $args        Style args.
	 * @param array  $attrs       Module attrs.
	 * @param string $style_group module|preset|presetGroup.
	 * @return array
	 */
	private static function get_typography_fallback_advanced_styles( array $args, array $attrs, string $style_group = 'module' ): array {
		$layout          = $attrs['layout']['innerContent']['desktop']['value'] ?? 'grid';
		$columns_desktop = $attrs['columns']['innerContent']['desktop']['value'] ?? '3';
		$sizes           = decm_event_display_get_typography_sizes( $layout, $columns_desktop );
		$order_class     = $args['orderClass'];
		$styles          = [];
		$is_preset_group = in_array( $style_group, array( 'preset', 'presetGroup' ), true );

		$title_heading_level = function_exists( 'decm_event_display_get_title_heading_level' )
			? decm_event_display_get_title_heading_level( $attrs, 'h2' )
			: ( $attrs['EventTitle']['decoration']['font']['font']['desktop']['value']['headingLevel'] ?? 'h2' );
		$title_size = function_exists( 'decm_event_display_get_title_size_for_heading' )
			? decm_event_display_get_title_size_for_heading( $title_heading_level )
			: '26px';

		$definitions = [
			[
				'attr'     => 'detailsLabelsText',
				'selector' => decm_event_display_get_details_label_selectors( $order_class ),
				'size'     => $sizes['labels'],
			],
			[
				'attr'     => 'DetailsText',
				'selector' => decm_event_display_get_details_text_value_selectors( $order_class ),
				'size'     => $sizes['details'],
			],
			[
				'attr'     => 'ExcerptText',
				'selector' => "{$order_class} .event__des_excer .ecs-excerpt, {$order_class} .ecs-excerpt",
				'size'     => $sizes['excerpt'],
			],
		];

		// Title fallback only on module instance — never bake font-size onto preset CSS
		// (blocks live Title Text Size overrides when preset styles re-inject after instance).
		if ( ! $is_preset_group ) {
			array_unshift(
				$definitions,
				[
					'attr'     => 'EventTitle',
					'selector' => "{$order_class} .event__title, {$order_class} .event__title a",
					'size'     => $title_size,
				]
			);
		}

		foreach ( $definitions as $definition ) {
			if ( empty( $definition['size'] ) ) {
				continue;
			}

			if ( ! decm_event_display_font_size_is_empty( $attrs, $definition['attr'] ) ) {
				continue;
			}

			$styles[] = [
				'componentName' => 'divi/common',
				'props'         => [
					'selector'            => $definition['selector'],
					'attr'                => [
						'desktop' => [
							'value' => $definition['size'],
						],
					],
					'declarationFunction' => [ self::class, 'grid_typography_fallback_declaration' ],
				],
			];
		}

		// Instance only: usable Title sizes + counter for font-size:0 (slider min).
		if ( ! $is_preset_group ) {
			$title_font = $attrs['EventTitle']['decoration']['font']['font'] ?? null;
			if ( is_array( $title_font ) && function_exists( 'decm_event_display_is_usable_font_size' ) ) {
				$desktop_size   = $title_font['desktop']['value']['size'] ?? null;
				$desktop_usable = decm_event_display_is_usable_font_size( $desktop_size )
					? $desktop_size
					: $title_size;
				$size_attr      = array();
				foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
					$size = $title_font[ $breakpoint ]['value']['size'] ?? null;
					if ( null === $size || '' === $size ) {
						continue;
					}
					$size_attr[ $breakpoint ] = array(
						'value' => decm_event_display_is_usable_font_size( $size )
							? $size
							: $desktop_usable,
					);
				}
				if ( ! empty( $size_attr ) ) {
					$styles[] = array(
						'componentName' => 'divi/common',
						'props'         => array(
							'selector'            => "{$order_class} .event__title, {$order_class} .event__title a",
							'attr'                => $size_attr,
							'declarationFunction' => array( self::class, 'event_title_size_important_declaration' ),
						),
					);
				}
			}
		}

		return $styles;
	}

	/**
	 * Title font-size with !important so instance overrides beat preset CSS.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function event_title_size_important_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		$size       = '';

		if ( is_string( $attr_value ) ) {
			$size = $attr_value;
		} elseif ( is_array( $attr_value ) ) {
			if ( isset( $attr_value['size'] ) && is_scalar( $attr_value['size'] ) ) {
				$size = (string) $attr_value['size'];
			} elseif ( isset( $attr_value['value'] ) && is_scalar( $attr_value['value'] ) ) {
				$size = (string) $attr_value['value'];
			} elseif ( isset( $attr_value['desktop']['value'] ) ) {
				$desktop_value = $attr_value['desktop']['value'];
				$size          = is_array( $desktop_value )
					? (string) ( $desktop_value['size'] ?? '' )
					: (string) $desktop_value;
			}
		}

		if ( function_exists( 'decm_event_display_is_usable_font_size' ) ) {
			if ( ! decm_event_display_is_usable_font_size( $size ) ) {
				return '';
			}
		} elseif ( '' === trim( (string) $size ) ) {
			return '';
		}

		return 'font-size: ' . esc_attr( $size ) . ' !important;';
	}

	/**
	 * D4 default event card spacing: margin-bottom 2em when Event Margin is unset.
	 *
	 * @param array $args  Style args.
	 * @param array $attrs Module attrs.
	 * @return array
	 */
	private static function get_event_margin_fallback_advanced_styles( array $args, array $attrs ): array {
		// List layout has no default event margin; spacing is controlled via Design → Events → Event Margin only.
		return array();
	}

	/**
	 * List layout spacing fallbacks (default inner padding when unset).
	 *
	 * @param array $args  Style args.
	 * @param array $attrs Module attrs.
	 * @return array
	 */
	private static function get_list_spacing_fallback_advanced_styles( array $args, array $attrs ): array {
		$layout = $attrs['layout']['innerContent']['desktop']['value'] ?? 'grid';

		if ( 'list' !== $layout ) {
			return array();
		}

		if (
			! decm_event_display_spacing_padding_is_empty( $attrs, 'eventStyle' )
			|| ! decm_event_display_spacing_padding_is_empty( $attrs, 'detailStyle' )
		) {
			return array();
		}

		return array(
			array(
				'componentName' => 'divi/common',
				'props'         => array(
					'selector'            => "{$args['orderClass']} .events-main__container.list-container .event-container .main-layout-container",
					'attr'                => array(
						'desktop' => array(
							'value' => decm_event_display_get_default_list_event_padding(),
						),
					),
					'declarationFunction' => array( self::class, 'cover_details_padding_fallback_declaration' ),
				),
			),
		);
	}

	/**
	 * Cover layout spacing fallbacks (D4 details_padding_overlay + callout_margin defaults).
	 *
	 * @param array $args  Style args.
	 * @param array $attrs Module attrs.
	 * @return array
	 */
	private static function get_cover_spacing_fallback_advanced_styles( array $args, array $attrs ): array {
		$layout = $attrs['layout']['innerContent']['desktop']['value'] ?? 'grid';

		if ( 'cover' !== $layout ) {
			return array();
		}

		$styles = array();

		if (
			decm_event_display_spacing_padding_is_empty( $attrs, 'detailStyle' )
			&& decm_event_display_spacing_padding_is_empty( $attrs, 'eventStyle' )
		) {
			$styles[] = array(
				'componentName' => 'divi/common',
				'props'         => array(
					'selector'            => "{$args['orderClass']} .cover-container .event-container .main-layout-container",
					'attr'                => array(
						'desktop' => array(
							'value' => decm_event_display_get_default_cover_details_padding(),
						),
					),
					'declarationFunction' => array( self::class, 'cover_details_padding_fallback_declaration' ),
				),
			);
		}

		if ( decm_event_display_event_margin_is_empty( $attrs, 'calloutstyle' ) ) {
			$styles[] = array(
				'componentName' => 'divi/common',
				'props'         => array(
					'selector'            => "{$args['orderClass']} .cover-container .callout-box-cover",
					'attr'                => array(
						'desktop' => array(
							'value' => decm_event_display_get_default_cover_callout_margin_bottom(),
						),
					),
					'declarationFunction' => array( self::class, 'callout_margin_bottom_fallback_declaration' ),
				),
			);
		}

		return $styles;
	}

	/**
	 * Detail item spacing fallback when Design spacing is unset.
	 *
	 * @param array $args  Style args.
	 * @param array $attrs Module attrs.
	 * @return array
	 */
	private static function get_details_item_spacing_fallback_advanced_styles( array $args, array $attrs ): array {
		if ( ! decm_event_display_details_item_spacing_is_empty( $attrs ) ) {
			return array();
		}

		return array(
			array(
				'componentName' => 'divi/common',
				'props'         => array(
					'selector'            => decm_event_display_get_details_item_row_selectors( $args['orderClass'] ),
					'attr'                => array(
						'desktop' => array(
							'value' => decm_event_display_get_default_details_item_spacing(),
						),
					),
					'declarationFunction' => array( self::class, 'details_item_spacing_style_declaration' ),
				),
			),
		);
	}

	/**
	 * Event margin fallback declaration.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function event_margin_fallback_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		$size       = '';

		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$size = $attr_value['desktop']['value'];
		} elseif ( is_string( $attr_value ) ) {
			$size = $attr_value;
		}

		if ( empty( $size ) ) {
			return '';
		}

		return "margin-bottom: {$size};";
	}

	/**
	 * Cover details padding fallback declaration.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function cover_details_padding_fallback_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		$size       = '';

		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$size = $attr_value['desktop']['value'];
		} elseif ( is_string( $attr_value ) ) {
			$size = $attr_value;
		}

		if ( empty( $size ) ) {
			return '';
		}

		return "padding: {$size};";
	}

	/**
	 * Callout margin-bottom fallback declaration.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function callout_margin_bottom_fallback_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		$size       = '';

		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$size = $attr_value['desktop']['value'];
		} elseif ( is_string( $attr_value ) ) {
			$size = $attr_value;
		}

		if ( empty( $size ) ) {
			return '';
		}

		return "margin-bottom: {$size};";
	}

	/**
	 * Grid typography fallback font-size declaration.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function grid_typography_fallback_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		$size       = '';

		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$size = $attr_value['desktop']['value'];
		} elseif ( is_string( $attr_value ) ) {
			$size = $attr_value;
		}

		if ( empty( $size ) ) {
			return '';
		}

		// No !important — preset-printed fallback must not lock over instance Title size.
		return 'font-size: ' . $size . ';';
	}
}
