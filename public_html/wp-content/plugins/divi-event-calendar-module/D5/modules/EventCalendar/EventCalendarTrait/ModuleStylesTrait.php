<?php
/**
 * EventCalendar::module_styles().
 *
 * @package MEE\Modules\EventCalendar
 * @since ??
 */

namespace MEE\Modules\EventCalendar\EventCalendarTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Options\Text\TextStyle;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use MEE\Modules\EventCalendar\EventCalendar;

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
		$attrs    = $args['attrs'] ?? [];
		$elements = $args['elements'];
		$settings = $args['settings'] ?? [];

		// Prepare button alignment styles
		$more_info_button_style_props = [];
		$more_info_button_alignment_attr = $attrs['MoreInfoButton']['decoration']['button'] ?? [];
		if ( ! empty( $more_info_button_alignment_attr ) ) {
			$more_info_button_style_props['advancedStyles'] = [
				[
					'componentName' => 'divi/common',
					'props' => [
						'selector' => "{$args['orderClass']} .ecs-showdetail",
						'attr' => $more_info_button_alignment_attr,
						'declarationFunction' => [ self::class, 'button_alignment_style_declaration' ],
					],
				],
			];
		}

		$load_more_button_style_props = [];
		$load_more_button_alignment_attr = $attrs['LoadMoreButton']['decoration']['button'] ?? [];
		if ( ! empty( $load_more_button_alignment_attr ) ) {
			$load_more_button_style_props['advancedStyles'] = [
				[
					'componentName' => 'divi/common',
					'props' => [
						'selector' => "{$args['orderClass']} .dec-load-more",
						'attr' => $load_more_button_alignment_attr,
						'declarationFunction' => [ self::class, 'button_alignment_style_declaration' ],
					],
				],
			];
		}

		$days_of_week_style_props = [
			'font'      => [
				'important' => true,
				'selectors' => [
					'desktop' => [
						'value' => decm_event_calendar_get_days_of_week_font_selectors( $args['orderClass'] ),
					],
					'tablet'  => [
						'value' => decm_event_calendar_get_days_of_week_font_selectors( $args['orderClass'] ),
					],
					'phone'   => [
						'value' => decm_event_calendar_get_days_of_week_font_selectors( $args['orderClass'] ),
					],
				],
			],
			'border'    => [
				'important' => true,
				'selectors' => [
					'desktop' => [
						'value' => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
					],
					'tablet'  => [
						'value' => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
					],
					'phone'   => [
						'value' => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
					],
				],
			],
			'spacing'   => [
				'important' => true,
				'selectors' => [
					'desktop' => [
						'value' => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
					],
					'tablet'  => [
						'value' => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
					],
					'phone'   => [
						'value' => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
					],
				],
			],
			'boxShadow' => [
				'important' => true,
				'selectors' => [
					'desktop' => [
						'value' => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
					],
					'tablet'  => [
						'value' => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
					],
					'phone'   => [
						'value' => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
					],
				],
			],
		];

		$days_of_week_background_attr = $attrs['DaysoftheWeek']['decoration']['background'] ?? [];
		if ( ! empty( $days_of_week_background_attr ) ) {
			$days_of_week_style_props['advancedStyles'] = [
				[
					'componentName' => 'divi/common',
					'props'         => [
						'selector'            => decm_event_calendar_get_days_of_week_cell_selectors( $args['orderClass'] ),
						'attr'                => $days_of_week_background_attr,
						'declarationFunction' => [ self::class, 'days_of_week_background_color_declaration' ],
					],
				],
			];
		}

		Style::add(
			[
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => decm_sanitize_styles_for_style_add( [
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
					TextStyle::style(
						[
							'selector' => "{$args['orderClass']} .event_display_module_container",
							'attr'     => $attrs['module']['advanced']['text'] ?? [],
						]
					),
					CssStyle::style(
						[
							'selector'  => $args['orderClass'],
							'attr'      => $attrs['css'] ?? [],
							'cssFields' => EventCalendar::custom_css(),
						]
					),

					$elements->style(
						[
							'attrName'   => 'eventStyle',
							'selector'   => decm_event_calendar_get_event_style_selectors( $args['orderClass'] ),
							'styleProps' => array_merge(
								decm_event_calendar_get_event_style_props( $args['orderClass'] ),
								[
									'advancedStyles' => [
										[
											'componentName' => 'divi/common',
											'props'         => [
												'selector'            => "{$args['orderClass']}, {$args['orderClass']} .fc",
												'attr'                => $attrs['eventStyle']['decoration']['background'] ?? [],
												'declarationFunction' => [ self::class, 'event_color_vars_declaration' ],
											],
										],
									],
								]
							),
						]
					),
					
					$elements->style(
						[
							'attrName'   => 'EventTitle',
							'styleProps' => [
								'font' => [
									'important' => true,
									'selectors' => [
										'desktop' => [
											'value' => "{$args['orderClass']} .tooltip_main .event_title_style, {$args['orderClass']} .tooltip_main .title_text, {$args['orderClass']} .tooltip_main .event_title_style a, {$args['orderClass']} .tooltip_main .title_text a",
										],
										'tablet'  => [
											'value' => "{$args['orderClass']} .tooltip_main .event_title_style, {$args['orderClass']} .tooltip_main .title_text, {$args['orderClass']} .tooltip_main .event_title_style a, {$args['orderClass']} .tooltip_main .title_text a",
										],
										'phone'   => [
											'value' => "{$args['orderClass']} .tooltip_main .event_title_style, {$args['orderClass']} .tooltip_main .title_text, {$args['orderClass']} .tooltip_main .event_title_style a, {$args['orderClass']} .tooltip_main .title_text a",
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

				// calloutstyle.
					$elements->style(
						[
							'attrName' => 'calloutstyle',
						]
					),

					$elements->style(
						[
							'attrName' => 'MonthSeparator',
						]
					),

					
					$elements->style(
						[
							'attrName' => 'imageStyle',
						]
					),

					$elements->style(
						[
							'attrName' => 'detailStyle',
						]
					),

					$elements->style(
						[
							'attrName'   => 'detailsLabelsText',
							'styleProps' => [
								'font' => [
									'important' => true,
									'selectors' => [
										'desktop' => [
											'value' => decm_event_calendar_get_tooltip_details_label_selectors( $args['orderClass'] ),
										],
										'tablet'  => [
											'value' => decm_event_calendar_get_tooltip_details_label_selectors( $args['orderClass'] ),
										],
										'phone'   => [
											'value' => decm_event_calendar_get_tooltip_details_label_selectors( $args['orderClass'] ),
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'DetailsText',
							'styleProps' => [
								'font' => [
									'important' => true,
									'selectors' => [
										'desktop' => [
											'value' => decm_event_calendar_get_tooltip_details_text_selectors( $args['orderClass'] ),
										],
										'tablet'  => [
											'value' => decm_event_calendar_get_tooltip_details_text_selectors( $args['orderClass'] ),
										],
										'phone'   => [
											'value' => decm_event_calendar_get_tooltip_details_text_selectors( $args['orderClass'] ),
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'DetailsLinkColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector' => decm_event_calendar_get_tooltip_link_selectors( $args['orderClass'] ),
											'attr'     => $attrs['DetailsLinkColor']['decoration']['font'] ?? [],
											'property' => 'color',
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'DetailsIconColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => decm_event_calendar_get_tooltip_icon_selectors( $args['orderClass'] ),
											'attr'                => $attrs['DetailsIconColor']['decoration']['font'] ?? [],
											'declarationFunction' => [ self::class, 'details_icon_color_declaration' ],
										],
									],
									// Icon size via advancedStyles only — never attrName DetailsIconSize (Divi Sizing fatal).
									[
										'componentName' => 'divi/common',
										'props'         => [
											'attr'                => $attrs['DetailsIconSize']['innerContent'] ?? [],
											'selector'            => decm_event_calendar_get_tooltip_icon_selectors( $args['orderClass'] ),
											'declarationFunction' => [ self::class, 'details_icon_size_inner_content_declaration' ],
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'attr'                => $attrs['DetailsIconSize']['decoration']['sizing'] ?? [],
											'selector'            => decm_event_calendar_get_tooltip_icon_selectors( $args['orderClass'] ),
											'declarationFunction' => [ self::class, 'details_icon_size_sizing_declaration' ],
										],
									],
								],
							],
						]
					),

					// MoreInfoButton with explicit alignment style
					$elements->style(
						[
							'attrName' => 'MoreInfoButton',
							'styleProps' => $more_info_button_style_props,
						]
					),

					// LoadMoreButton with explicit alignment style
					$elements->style(
						[
							'attrName' => 'LoadMoreButton',
							'styleProps' => $load_more_button_style_props,
						]
					),

					$elements->style(
						[
							'attrName' => 'PagePaginationText',
						]
					),

					// Calendar-specific styles
					$elements->style(
						[
							'attrName' => 'HeadingText',
						]
					),

					// Days of week — FC v4 (.fc-day-header) on frontend, FC v6 (.fc-col-header-cell) in VB.
					$elements->style(
						[
							'attrName'   => 'DaysoftheWeek',
							'styleProps' => $days_of_week_style_props,
						]
					),

					// Calendar day numbers / cell text color (Design → Calendar Days)
					$elements->style(
						[
							'attrName'   => 'CalendarDays',
							'styleProps' => [
								'font' => [
									'important' => true,
									'selectors' => [
										'desktop' => [
											'value' => decm_event_calendar_get_calendar_days_selectors( $args['orderClass'] ),
										],
										'tablet'  => [
											'value' => decm_event_calendar_get_calendar_days_selectors( $args['orderClass'] ),
										],
										'phone'   => [
											'value' => decm_event_calendar_get_calendar_days_selectors( $args['orderClass'] ),
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'CalendarDaysCurrentTextColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector' => "{$args['orderClass']} .fc-today > .fc-day-number, {$args['orderClass']} .fc-day-today > .fc-daygrid-day-number, {$args['orderClass']} .fc-day.fc-today .fc-day-number",
											'attr'     => $attrs['CalendarDaysCurrentTextColor']['advanced']['color'] ?? [],
											'property' => 'color',
										],
									],
								],
							],
						]
					),

					// Calendar days background/border. FC collapse ignores radius on td.
					// With radius: spacing + full border box so border color follows the round.
					$elements->style(
						[
							'attrName'   => 'CalendarsDaysBackgroundColor',
							'styleProps' => [
								'background'     => [
									'important' => true,
									'selectors' => [
										'desktop' => [
											'value' => "{$args['orderClass']} td.fc-day, {$args['orderClass']} td.fc-daygrid-day",
										],
										'tablet'  => [
											'value' => "{$args['orderClass']} td.fc-day, {$args['orderClass']} td.fc-daygrid-day",
										],
										'phone'   => [
											'value' => "{$args['orderClass']} td.fc-day, {$args['orderClass']} td.fc-daygrid-day",
										],
									],
								],
								'border'         => [
									'important' => true,
									'selectors' => [
										'desktop' => [
											'value' => "{$args['orderClass']} td.fc-day, {$args['orderClass']} td.fc-daygrid-day",
										],
										'tablet'  => [
											'value' => "{$args['orderClass']} td.fc-day, {$args['orderClass']} td.fc-daygrid-day",
										],
										'phone'   => [
											'value' => "{$args['orderClass']} td.fc-day, {$args['orderClass']} td.fc-daygrid-day",
										],
									],
								],
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$args['orderClass']} .fc-bg table, {$args['orderClass']} .decm-calendar-mount .fc-bg table, {$args['orderClass']} .fc-scrollgrid-sync-table, {$args['orderClass']} table.fc-scrollgrid-sync-table",
											'attr'                => $attrs['CalendarsDaysBackgroundColor']['decoration']['border'] ?? [],
											'declarationFunction' => [ self::class, 'calendar_days_border_layout_declaration' ],
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$args['orderClass']} td.fc-day, {$args['orderClass']} td.fc-daygrid-day",
											'attr'                => $attrs['CalendarsDaysBackgroundColor']['decoration']['border'] ?? [],
											'declarationFunction' => [ self::class, 'calendar_days_border_box_declaration' ],
										],
									],
								],
							],
						]
					),

					// Current day background
					$elements->style(
						[
							'attrName' => 'CurrentCalendarsDaysBackgroundColor',
						]
					),

					// Past days background
					$elements->style(
						[
							'attrName' => 'PastCalendarsDaysBackgroundColor',
						]
					),

					$elements->style(
						[
							'attrName'   => 'Tooltip',
							'styleProps' => [
								'background' => [
									'selectors' => [
										'desktop' => [
											'value' => decm_event_calendar_get_tooltip_container_selectors( $args['orderClass'] ),
										],
										'tablet'  => [
											'value' => decm_event_calendar_get_tooltip_container_selectors( $args['orderClass'] ),
										],
										'phone'   => [
											'value' => decm_event_calendar_get_tooltip_container_selectors( $args['orderClass'] ),
										],
									],
								],
								'border'     => [
									'selectors' => decm_breakpoint_style_selectors(
										decm_event_calendar_get_tooltip_container_selectors( $args['orderClass'] )
									),
								],
								'sizing'         => [
									'selector' => '.decm-disabled-tooltip-width-sizing',
								],
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => $args['orderClass'] . ' .dec-tooltip, ' . $args['orderClass'] . ' .tooltip',
											'attr'                => ! empty( $attrs['Tooltip']['decoration']['sizing'] )
												? $attrs['Tooltip']['decoration']['sizing']
												: [
													'desktop' => [
														'value' => [
															'width' => '20%',
														],
													],
												],
											'declarationFunction' => [ self::class, 'tooltip_width_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'NavigationButtons',
							'styleProps' => decm_event_calendar_get_button_decoration_style_props(
								decm_event_calendar_get_navigation_button_selectors( $args['orderClass'] )
							),
						]
					),

					$elements->style(
						[
							'attrName'   => 'ViewButtons',
							'styleProps' => decm_event_calendar_get_button_decoration_style_props(
								decm_event_calendar_get_view_button_selectors( $args['orderClass'] )
							),
						]
					),

					// Current view button
					$elements->style(
						[
							'attrName'   => 'CurrentViewButtons',
							'styleProps' => decm_event_calendar_get_current_view_button_style_props(
								decm_event_calendar_get_current_view_button_selectors( $args['orderClass'] )
							),
						]
					),

					$elements->style(
						[
							'attrName'   => 'Thumbnails',
							'styleProps' => [
								'sizing'         => [
									'selector' => '.decm-disabled-calendar-thumbnail-sizing',
								],
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => $args['orderClass'] . ' .ecs_calendar_thumbnail, ' . $args['orderClass'] . ' .ecs_calendar_thumbnail .ecs_calendar_thumbnail_inner, ' . $args['orderClass'] . ' .ecs_calendar_thumbnail img, ' . $args['orderClass'] . ' .fc-event .ecs_calendar_thumbnail img',
											'attr'                => ! empty( $attrs['Thumbnails']['decoration']['sizing'] )
												? $attrs['Thumbnails']['decoration']['sizing']
												: [
													'desktop' => [
														'value' => [
															'width' => '100%',
														],
													],
												],
											'declarationFunction' => [ self::class, 'calendar_thumbnail_sizing_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'DetailsImage',
							'styleProps' => [
								'sizing'         => [
									'selector' => '.decm-disabled-details-image-sizing',
								],
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => '.tooltip_main .feature_img .wp-post-image, .tooltip_main .feature_img img, .dec-tooltip .feature_img img, .tooltip .feature_img img, .tooltip-inner .feature_img img, ' . $args['orderClass'] . ' .tooltip_main .feature_img img',
											'attr'                => ! empty( $attrs['DetailsImage']['decoration']['sizing'] )
												? $attrs['DetailsImage']['decoration']['sizing']
												: [
													'desktop' => [
														'value' => [
															'width'  => '400px',
															'height' => '400px',
														],
													],
												],
											'declarationFunction' => [ self::class, 'details_image_sizing_declaration' ],
										],
									],
								],
							],
						]
					),

				] ),
			]
		);
	}

	/**
	 * Days of the Week background color (frontend FC v4 + VB FC v6).
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function days_of_week_background_color_declaration( array $params ): string {
		return decm_event_calendar_days_of_week_background_declaration( $params );
	}

	/**
	 * Whether a border-radius corner value is meaningfully set.
	 *
	 * @param mixed $value Raw corner value.
	 * @return bool
	 */
	private static function calendar_days_radius_corner_is_set( $value ): bool {
		if ( null === $value || '' === $value ) {
			return false;
		}
		$raw = trim( (string) $value );
		return '' !== $raw && '0' !== $raw && '0px' !== $raw;
	}

	/**
	 * True when Design → Calendar Days has any non-zero border radius.
	 *
	 * @param mixed $attr_value Border decoration value for the current breakpoint.
	 * @return bool
	 */
	private static function calendar_days_border_has_radius( $attr_value ): bool {
		if ( ! is_array( $attr_value ) ) {
			return false;
		}
		$radius = $attr_value['radius'] ?? null;
		if ( ! is_array( $radius ) ) {
			return false;
		}
		foreach ( array( 'topLeft', 'topRight', 'bottomLeft', 'bottomRight' ) as $corner ) {
			if ( self::calendar_days_radius_corner_is_set( $radius[ $corner ] ?? null ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Day-grid table layout: collapse for soft 1px product grid; separate + spacing
	 * when radius is set so border color and radius paint on the same rounded cell.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function calendar_days_border_layout_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? $params['attr'] ?? null;
		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$attr_value = $attr_value['desktop']['value'];
		}
		if ( self::calendar_days_border_has_radius( $attr_value ) ) {
			return 'border-collapse: separate !important; border-spacing: 4px !important;';
		}
		return 'border-collapse: collapse !important; border-spacing: 0 !important;';
	}

	/**
	 * When radius is set, force full border-width on the day cell so the stroke
	 * follows the rounded corners (side-zeroing creates a square grid).
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function calendar_days_border_box_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? $params['attr'] ?? null;
		if ( is_array( $attr_value ) && isset( $attr_value['desktop']['value'] ) ) {
			$attr_value = $attr_value['desktop']['value'];
		}
		if ( ! self::calendar_days_border_has_radius( $attr_value ) || ! is_array( $attr_value ) ) {
			return '';
		}
		$width = $attr_value['styles']['all']['width'] ?? '';
		$decls = array( 'overflow: hidden !important' );
		if ( is_string( $width ) && '' !== $width ) {
			$decls[] = 'border-width: ' . $width . ' !important';
			$decls[] = 'border-style: solid !important';
		}
		return implode( '; ', $decls );
	}

	/**
	 * Events background color as FullCalendar CSS variables (chips + list dots).
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function event_color_vars_declaration( array $params ): string {
		return decm_event_calendar_event_color_vars_declaration( $params );
	}

	/**
	 * Treat RangeContainer min leftovers (1px / 1%) as unset.
	 *
	 * @param mixed $value Raw width/height value.
	 * @return string
	 */
	private static function sanitize_image_dimension( $value ): string {
		if ( is_numeric( $value ) && (float) $value > 1 ) {
			return (string) $value . 'px';
		}
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = trim( $value );
		if ( '' === $value || preg_match( '/^1(px|%)$/i', $value ) ) {
			return '';
		}
		if ( preg_match( '/^[\d.]+$/', $value ) ) {
			return $value . 'px';
		}
		return $value;
	}

	/**
	 * @param mixed $attr_value Sizing attr for the current breakpoint or full attr tree.
	 * @return array{0:string,1:string}
	 */
	private static function extract_image_width_height( $attr_value ): array {
		if ( is_string( $attr_value ) || is_numeric( $attr_value ) ) {
			return array( self::sanitize_image_dimension( $attr_value ), '' );
		}
		if ( ! is_array( $attr_value ) ) {
			return array( '', '' );
		}

		$sources = array( $attr_value );
		if ( isset( $attr_value['value'] ) && is_array( $attr_value['value'] ) ) {
			$sources[] = $attr_value['value'];
		}
		if ( isset( $attr_value['desktop'] ) && is_array( $attr_value['desktop'] ) ) {
			$sources[] = $attr_value['desktop'];
			if ( isset( $attr_value['desktop']['value'] ) && is_array( $attr_value['desktop']['value'] ) ) {
				$sources[] = $attr_value['desktop']['value'];
			}
		}

		$width  = '';
		$height = '';
		foreach ( $sources as $source ) {
			if ( '' === $width ) {
				$width = self::sanitize_image_dimension( $source['width'] ?? '' );
			}
			if ( '' === $height ) {
				$height = self::sanitize_image_dimension( $source['height'] ?? '' );
			}
		}

		return array( $width, $height );
	}

	/**
	 * Width comes from Design settings; height is kept proportional via aspect-ratio (no stretch).
	 *
	 * @param mixed  $attr_value Sizing attr for the current breakpoint.
	 * @param string $fallback_width Default width from D4.
	 * @param string $fallback_height Default height from D4 (aspect ratio only).
	 * @return string
	 */
	private static function image_dimension_sizing_declaration( $attr_value, string $fallback_width, string $fallback_height, bool $max_width_of_parent = true, bool $remap_oversized = false, string $cap_percent_at = '' ): string {
		list( $width, $height ) = self::extract_image_width_height( $attr_value );

		if ( $remap_oversized ) {
			if ( '300px' === $width ) {
				$width = '';
			}
			if ( '200px' === $height ) {
				$height = '';
			}
		}

		$width  = '' !== $width ? $width : $fallback_width;
		$height = '' !== $height ? $height : $fallback_height;

		$is_percent   = ( '%' === substr( $width, -1 ) );
		$cap_percent  = ( '' !== $cap_percent_at && $is_percent ) ? $cap_percent_at : '';

		$css  = 'display: block !important;';
		$css .= ' --decm-cal-thumb-width: ' . $width . ';';
		$css .= '' !== $cap_percent
			? ' width: min(' . $width . ', ' . $cap_percent . ') !important;'
			: ' width: ' . $width . ' !important;';
		if ( '' !== $cap_percent ) {
			$css .= ' max-width: min(100%, ' . $cap_percent . ') !important;';
		} else {
			$css .= $max_width_of_parent
				? ' max-width: 100% !important;'
				: ' max-width: ' . $width . ' !important;';
		}
		$css .= ' min-width: 0 !important;';
		$css .= ' height: auto !important;';
		$css .= ' object-fit: cover !important;';

		$width_num   = (float) $width;
		$height_num  = (float) $height;
		$width_unit  = ( '%' === substr( $width, -1 ) ) ? '%' : 'px';
		$height_unit = ( '%' === substr( $height, -1 ) ) ? '%' : 'px';
		if ( $width_num > 0 && $height_num > 0 && $width_unit === $height_unit ) {
			$css .= ' aspect-ratio: ' . $width_num . ' / ' . $height_num . ' !important;';
		}

		return $css;
	}

	/**
	 * Calendar event thumbnail width from Design → Calendar Thumbnail Width.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function calendar_thumbnail_sizing_declaration( array $params ): string {
		return self::image_dimension_sizing_declaration( $params['attrValue'] ?? '', '100%', '', true, true, '8rem' );
	}

	/**
	 * Tooltip width from Design → Tooltip Width.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function tooltip_width_declaration( array $params ): string {
		list( $width ) = self::extract_image_width_height( $params['attrValue'] ?? '' );
		$width         = '' !== $width ? $width : '20%';

		return '--decm-tooltip-width: ' . $width . '; width: ' . $width . ' !important; max-width: 100% !important; box-sizing: border-box !important;';
	}

	/**
	 * Tooltip featured image width from Design → Image Width.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function details_image_sizing_declaration( array $params ): string {
		return self::image_dimension_sizing_declaration( $params['attrValue'] ?? '', '400px', '400px', true, false );
	}

	/**
	 * Details icon size from decoration.sizing (RangeContainer width).
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function details_icon_size_sizing_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';

		if ( is_array( $attr_value ) ) {
			if ( ! empty( $attr_value['width'] ) ) {
				$size = $attr_value['width'];
			} elseif ( ! empty( $attr_value['height'] ) ) {
				$size = $attr_value['height'];
			} elseif ( isset( $attr_value['value']['width'] ) && $attr_value['value']['width'] ) {
				$size = $attr_value['value']['width'];
			} else {
				$size = '';
			}
		} elseif ( is_string( $attr_value ) ) {
			$size = $attr_value;
		} else {
			$size = '';
		}

		if ( empty( $size ) ) {
			return '';
		}

		return "font-size: {$size} !important;";
	}

	/**
	 * Details icon size from innerContent (D4 migrated layouts).
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function details_icon_size_inner_content_declaration( array $params ): string {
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

		return "font-size: {$size} !important;";
	}

	/**
	 * Tooltip detail icon color, including Additional Field custom icons.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	public static function details_icon_color_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
		$color      = '';

		if ( is_string( $attr_value ) ) {
			$color = $attr_value;
		} elseif ( is_array( $attr_value ) ) {
			if ( ! empty( $attr_value['color'] ) && is_string( $attr_value['color'] ) ) {
				$color = $attr_value['color'];
			} elseif ( ! empty( $attr_value['value'] ) && is_string( $attr_value['value'] ) ) {
				$color = $attr_value['value'];
			}
		}

		$color = is_string( $color ) ? trim( $color ) : '';
		if ( '' === $color ) {
			return '';
		}

		$color = esc_attr( $color );
		return "color: {$color} !important; -webkit-text-fill-color: {$color} !important;";
	}

	public static function button_alignment_style_declaration( array $params ): string {
		// Get alignment value - the system passes the current breakpoint's value
		$alignment_attr = $params['attrValue'] ?? [];
		
		// Extract alignment from nested structure: button.decoration.button.*.alignment
		$alignment = '';
		if ( is_array( $alignment_attr ) ) {
			// Try to get alignment from desktop value first
			if ( isset( $alignment_attr['desktop']['value']['alignment'] ) ) {
				$alignment = $alignment_attr['desktop']['value']['alignment'];
			} elseif ( isset( $alignment_attr['desktop']['alignment'] ) ) {
				$alignment = $alignment_attr['desktop']['alignment'];
			} elseif ( isset( $alignment_attr['alignment'] ) ) {
				$alignment = $alignment_attr['alignment'];
			} elseif ( isset( $alignment_attr['value']['alignment'] ) ) {
				$alignment = $alignment_attr['value']['alignment'];
			}
		} elseif ( is_string( $alignment_attr ) ) {
			$alignment = $alignment_attr;
		}
		
		if ( empty( $alignment ) || ! is_string( $alignment ) ) {
			return '';
		}
		
		// Return text-align CSS declaration
		return "text-align: {$alignment} !important;";
	}
}
