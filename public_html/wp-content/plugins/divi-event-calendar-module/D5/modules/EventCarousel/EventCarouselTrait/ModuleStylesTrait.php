<?php
/**
 * EventCarousel::module_styles().
 *
 * @package MEE\Modules\EventCarousel
 * @since ??
 */

namespace MEE\Modules\EventCarousel\EventCarouselTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Options\Text\TextStyle;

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
		$layout_raw                  = $attrs['layout']['innerContent']['desktop']['value'] ?? 'list';
		if ( 'cover' === $layout_raw ) {
			$layout_value = 'cover';
		} elseif ( in_array( $layout_raw, array( 'grid', 'standard' ), true ) ) {
			$layout_value = 'grid';
		} else {
			$layout_value = 'list';
		}
		$layout_type_value           = $attrs['layout_type']['innerContent']['desktop']['value'] ?? 'image_detail';
		$show_feature_image_value    = $attrs['show_feature_image']['innerContent']['desktop']['value'] ?? 'on';
		$list_include_image          = 'off' !== $show_feature_image_value;
		$event_image_radius_style    = [
			'componentName' => 'divi/common',
			'props'         => [
				'selector'            => function_exists( 'decm_event_style_image_radius_selectors' )
					? decm_event_style_image_radius_selectors( $order_class )
					: "{$order_class} .event-container img, {$order_class} .event-container .tribe-events-event-image, {$order_class} .event-container .cover_overlayop",
				'attr'                => $attrs['eventStyleCarousel']['decoration']['border'] ?? [],
				'declarationFunction' => 'decm_event_style_image_radius_declaration',
			],
		];

		$callout_selectors = "{$order_class} .callout_box, {$order_class} .callout-box-cover, {$order_class} .callout-box-list, {$order_class} .callout-box-grid, {$order_class} .callout-box-list-on-Image";
		$callout_font_style_props = [
			'font' => [
				'important' => true,
			],
		];
		$callout_date_selectors = "{$order_class} .callout_box .event-day, {$order_class} .callout-box-cover .event-day, {$order_class} .callout-box-list .event-day, {$order_class} .callout-box-grid .event-day, {$order_class} .callout-box-list-on-Image .event-day";
		$callout_month_selectors = "{$order_class} .callout_box .event-month, {$order_class} .callout-box-cover .event-month, {$order_class} .callout-box-list .event-month, {$order_class} .callout-box-grid .event-month, {$order_class} .callout-box-list-on-Image .event-month";
		$callout_day_of_week_selectors = "{$order_class} .callout_box .event-day-of-week, {$order_class} .callout-box-cover .event-day-of-week, {$order_class} .callout-box-list .event-day-of-week, {$order_class} .callout-box-grid .event-day-of-week, {$order_class} .callout-box-list-on-Image .event-day-of-week";
		$callout_year_selectors = "{$order_class} .callout_box .event-year, {$order_class} .callout-box-cover .event-year, {$order_class} .callout-box-list .event-year, {$order_class} .callout-box-grid .event-year, {$order_class} .callout-box-list-on-Image .event-year";
		$callout_time_selectors = "{$order_class} .callout_box .event-time, {$order_class} .callout-box-cover .event-time, {$order_class} .callout-box-list .event-time, {$order_class} .callout-box-grid .event-time, {$order_class} .callout-box-list-on-Image .event-time";
		$details_text_selectors   = "{$order_class} span.duration, {$order_class} span.ecs-eventDate, {$order_class} span.ecs-eventTime, {$order_class} span.ecs-duration, {$order_class} span.ecs-event-time, {$order_class} span.ecs-venue, {$order_class} span.location, {$order_class} span.ecs-organizer, {$order_class} span.ecs-price, {$order_class} span.ecs-weburl, {$order_class} p.ecs-weburl, {$order_class} span.ecs-tags, {$order_class} span.ecs-categories, {$order_class} span.ecs-ticket, {$order_class} span.ecs-rsvp, {$order_class} span.ecs-location";
		$details_text_align_selector = \function_exists( 'decm_event_display_get_details_text_align_selectors' )
			? \decm_event_display_get_details_text_align_selectors( $order_class )
			: "{$order_class} .decm-show-detail-center, {$order_class} .decm-show-detail-center > span, {$order_class} .decm-show-detail-center > p, {$order_class} .decm-show-detail-center > div";
		$details_font_attr = $attrs['DetailsText']['decoration']['font']['font'] ?? [];
		$details_text_style_props = [
			'font' => [
				'important' => \function_exists( 'decm_event_display_get_details_text_font_important' )
					? \decm_event_display_get_details_text_font_important()
					: array(
						'font' => array(
							'desktop' => array(
								'value' => array(
									'size'           => true,
									'lineHeight'     => true,
									'letterSpacing'  => true,
									'fontWeight'     => true,
									'fontStyle'      => true,
									'textTransform'  => true,
									'textDecoration' => true,
									'color'          => false,
								),
							),
							'tablet'  => array(
								'value' => array(
									'size'           => true,
									'lineHeight'     => true,
									'letterSpacing'  => true,
									'fontWeight'     => true,
									'fontStyle'      => true,
									'textTransform'  => true,
									'textDecoration' => true,
									'color'          => false,
								),
							),
							'phone'   => array(
								'value' => array(
									'size'           => true,
									'lineHeight'     => true,
									'letterSpacing'  => true,
									'fontWeight'     => true,
									'fontStyle'      => true,
									'textTransform'  => true,
									'textDecoration' => true,
									'color'          => false,
								),
							),
						),
					),
				'selectors' => [
					'desktop' => [ 'value' => $details_text_selectors ],
					'tablet'  => [ 'value' => $details_text_selectors ],
					'phone'   => [ 'value' => $details_text_selectors ],
				],
			],
			'advancedStyles' => [
				[
					'componentName' => 'divi/common',
					'props'         => [
						'selector'            => $details_text_align_selector,
						'attr'                => $details_font_attr,
						'declarationFunction' => 'decm_event_display_details_font_text_align_style_declaration',
					],
				],
			],
		];
		$callout_style_props = [
			'border' => [
				'important' => true,
				'selectors' => decm_breakpoint_style_selectors( $callout_selectors ),
			],
			'spacing' => [
				'important' => true,
				'selectors' => decm_breakpoint_style_selectors( $callout_selectors ),
			],
			'boxShadow' => [
				'important' => true,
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

		// Prepare button alignment styles (Sizing toggle uses decoration.sizing).
		$more_info_button_style_props = self::get_button_alignment_style_props(
			$attrs['MoreInfoButton']['decoration'] ?? [],
			"{$order_class} p.ecs-showdetail"
		);

		$event_title_selector = 'cover' === $layout_value
			? $order_class . ' .cover-container .event-container .entry-title, ' . $order_class . ' .cover-container .event-container .entry-title a'
			: $order_class . ' .ecs-event-list:not(.cover-container) .entry-title, ' . $order_class . ' .ecs-event-list:not(.cover-container) .entry-title a';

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
								'advancedStyles'           => array_merge(
									[
										[
											'componentName' => 'divi/text',
											'props'         => [
												'selector' => $order_class . ' .divi_events_calendar_module__inner',
												'attr'     => $attrs['module']['advanced']['text'] ?? [],
											],
										],
									],
									self::get_carousel_typography_fallback_advanced_styles( $args, $attrs ),
									self::get_cover_title_color_fallback_advanced_styles( $args, $attrs ),
									self::get_cover_details_spacing_fallback_advanced_styles( $args, $attrs )
								),
							],
						]
					),
					$elements->style(
						[
							'attrName'   => 'EventTitle',
							'selector'   => $event_title_selector,
							'styleProps' => [
								'font' => [
									'important' => true,
								],
							],
						]
					),
					$elements->style(
						[
							'attrName' => 'eventStyleCarousel',
						] + (
							'cover' === $layout_value
								? [
									'selector'   => "{$order_class} .cover-container .event-container",
									'styleProps' => [
										'background' => [
											'important' => true,
											'selectors' => decm_breakpoint_style_selectors( "{$order_class} .cover-container .event-container" ),
										],
										'border'     => [
											'important' => true,
											'selectors' => decm_breakpoint_style_selectors( "{$order_class} .cover-container .event-container" ),
										],
										'boxShadow'  => [
											'important' => true,
											'selectors' => decm_breakpoint_style_selectors( "{$order_class} .cover-container .event-container" ),
										],
										'spacing'    => [
											'important'         => true,
											'selectors'         => decm_breakpoint_style_selectors( "{$order_class} .cover-container .event-container" ),
											'propertySelectors' => [
												'desktop' => [
													'value' => [
														'padding' => "{$order_class} .cover-container .event-container .main-layout-container",
													],
												],
												'tablet'  => [
													'value' => [
														'padding' => "{$order_class} .cover-container .event-container .main-layout-container",
													],
												],
												'phone'   => [
													'value' => [
														'padding' => "{$order_class} .cover-container .event-container .main-layout-container",
													],
												],
											],
										],
										'advancedStyles' => [
											$event_image_radius_style,
										],
									],
								]
								: [
									'selector'   => $order_class . ' .act-post',
									'styleProps' => [
										'advancedStyles' => [
											$event_image_radius_style,
										],
									],
								]
						)
					),

					// Image style — Feed parity: border/shadow on img (not full-width .dec-image-overlay-url).
					...( 'cover' !== $layout_value ? [
						$elements->style(
							[
								'attrName'   => 'imageStyle',
								'styleProps' => array_merge(
									[
										'border' => [
											'selectors' => decm_breakpoint_style_selectors(
												"{$order_class} .image-column img, {$order_class} .tribe-events-event-image img, {$order_class} .feature-image img, {$order_class} .ecs-event-list .act-post img.wp-post-image"
											),
										],
										'boxShadow' => [
											'selectors' => decm_breakpoint_style_selectors(
												"{$order_class} .image-column img, {$order_class} .tribe-events-event-image img, {$order_class} .feature-image img, {$order_class} .ecs-event-list .act-post img.wp-post-image"
											),
										],
										'spacing' => [
											'selectors' => decm_breakpoint_style_selectors(
												"{$order_class} .image-column img, {$order_class} .tribe-events-event-image img, {$order_class} .feature-image img, {$order_class} .ecs-event-list .act-post img.wp-post-image"
											),
										],
									],
									in_array( $layout_value, array( 'grid', 'list' ), true ) ? [
										'advancedStyles' => [
											[
												'componentName' => 'divi/common',
												'props'         => [
													'selector'            => "{$order_class} .image-align",
													'attr'                => $attrs['imageStyle']['decoration']['image']['alignment'] ?? [],
													'declarationFunction' => [ self::class, 'image_alignment_style_declaration' ],
												],
											],
										],
									] : []
								),
							]
						),
						$elements->style(
							[
								'attrName'   => 'imageStyle',
								'styleProps' => [
									'border' => [
										'selectors' => decm_breakpoint_style_selectors(
											"{$order_class} .tribe-events-event-image, {$order_class} .feature-image"
										),
									],
								],
							]
						),
					] : [] ),

					// Aspect ratio for all layouts (Feed applies this for cover too; border is NOT applied on cover).
					$elements->style(
						[
							'attrName'   => 'imageStyle',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$order_class} .tribe-events-event-image img, {$order_class} .image-column img, {$order_class} .feature-image img",
											'attr'                => $attrs['imageStyle']['decoration']['image']['aspectRatio'] ?? [],
											'declarationFunction' => [ self::class, 'image_aspect_ratio_style_declaration' ],
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'detailStyle',
							'styleProps' => 'cover' === $layout_value ? [
								'spacing' => [
									'propertySelectors' => [
										'desktop' => [
											'value' => [
												'padding' => "{$order_class} .cover-container .event-container .main-layout-container",
											],
										],
										'tablet'  => [
											'value' => [
												'padding' => "{$order_class} .cover-container .event-container .main-layout-container",
											],
										],
										'phone'   => [
											'value' => [
												'padding' => "{$order_class} .cover-container .event-container .main-layout-container",
											],
										],
									],
								],
							] : [],
						]
					),

					...( 'cover' === $layout_value ? [
						$elements->style(
							[
								'attrName'   => 'ImageOverlayColor',
								'selector'   => $order_class . ' .cover_overlayop',
								'styleProps' => [
									'background' => [
										'important' => true,
										// Overlay ignores pointer events and sits under details — apply
										// hover styles when the event card is hovered (VB uses et_vb_hover).
										'selectors' => [
											'desktop' => [
												'value' => $order_class . ' .cover_overlayop',
												'hover' => $order_class . ' .event-container:hover .cover_overlayop',
											],
											'tablet'  => [
												'value' => $order_class . ' .cover_overlayop',
												'hover' => $order_class . ' .event-container:hover .cover_overlayop',
											],
											'phone'   => [
												'value' => $order_class . ' .cover_overlayop',
												'hover' => $order_class . ' .event-container:hover .cover_overlayop',
											],
										],
									],
								],
							]
						),
					] : [] ),

					$elements->style(
						[
							'attrName'   => 'navigationBorder',
							'selector'   => $order_class .' .owl-prev:before, '.$order_class .' .owl-next:before',
							'styleProps' => [
								'border'    => [
									'important' => true,
								],
								'boxShadow' => [
									'important' => true,
								],
							],
						]
					),


					$elements->style(
						[
							'attrName'   => 'DetailsText',
							'selector'   => $details_text_selectors,
							'styleProps' => $details_text_style_props,
						]
					),

					$elements->style(
						[
							'attrName'   => 'detailsLabelsText',
							'selector'   => $order_class . ' .decm-show-detail-center .ecs-detail-label',
							'styleProps' => [
								'font' => [
									'important' => true,
									'selectors' => [
										'desktop' => [ 'value' => "{$order_class} .ecs-event-list .decm-show-detail-center .ecs-detail-label, {$order_class} .cover-container .decm-show-detail-center .ecs-detail-label, {$order_class} .decm-show-detail-center .ecs-detail-label" ],
										'tablet'  => [ 'value' => "{$order_class} .ecs-event-list .decm-show-detail-center .ecs-detail-label, {$order_class} .cover-container .decm-show-detail-center .ecs-detail-label, {$order_class} .decm-show-detail-center .ecs-detail-label" ],
										'phone'   => [ 'value' => "{$order_class} .ecs-event-list .decm-show-detail-center .ecs-detail-label, {$order_class} .cover-container .decm-show-detail-center .ecs-detail-label, {$order_class} .decm-show-detail-center .ecs-detail-label" ],
									],
								],
							],
						]
					),

					// MoreInfoButton with explicit alignment style
					$elements->style(
						[
							'attrName'   => 'MoreInfoButton',
							'selector'   => $order_class . ' .act-view-more',
							'styleProps' => array_merge(
								[
									'background' => [
										'important' => true,
									],
									'border'     => [
										'important' => true,
									],
									'font'       => [
										'important' => true,
									],
									'spacing'    => [
										'important' => true,
									],
								],
								$more_info_button_style_props
							),
						]
					),

					$elements->style(
						[
							'attrName'   => 'ExcerptText',
							'selector'   => $order_class . ' p.ecs-excerpt',
							'styleProps' => [
								'font' => [
									'important' => true,
									'selectors' => [
										'desktop' => [ 'value' => "{$order_class} p.ecs-excerpt" ],
										'tablet'  => [ 'value' => "{$order_class} p.ecs-excerpt" ],
										'phone'   => [ 'value' => "{$order_class} p.ecs-excerpt" ],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName'   => 'CalloutDateText',
							'selector'   => $callout_date_selectors,
							'styleProps' => $callout_font_style_props,
						]
					),

					$elements->style(
						[
							'attrName'   => 'CalloutMonthText',
							'selector'   => $callout_month_selectors,
							'styleProps' => $callout_font_style_props,
						]
					),

					$elements->style(
						[
							'attrName'   => 'CalloutDayOfTheWeekText',
							'selector'   => $callout_day_of_week_selectors,
							'styleProps' => $callout_font_style_props,
						]
					),

					$elements->style(
						[
							'attrName'   => 'CalloutYearText',
							'selector'   => $callout_year_selectors,
							'styleProps' => $callout_font_style_props,
						]
					),

					$elements->style(
						[
							'attrName'   => 'CalloutTimeText',
							'selector'   => $callout_time_selectors,
							'styleProps' => $callout_font_style_props,
						]
					),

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
													"{$order_class} .callout-column",
													"{$order_class} .image-column.image-only",
													"{$order_class} .imge_callout:has(.callout-box-cover)",
													"{$order_class} .imge_callout:has(.callout-box-grid)",
													"{$order_class} .imge_callout:has(.callout-box-list):not(:has(.callout-box-list-on-Image))",
													"{$order_class} .imge_callout:has(.callout-box-cover) > a.dec-image-overlay-url",
													"{$order_class} .imge_callout:has(.callout-box-grid) > a.dec-image-overlay-url",
													"{$order_class} .imge_callout:has(.callout-box-list):not(:has(.callout-box-list-on-Image)) > a.dec-image-overlay-url",
													"{$order_class} .main-layout-container:has(> .callout-box-cover)",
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
											'selector'            => "{$order_class} .callout-box-grid, {$order_class} .callout-box-list:not(.callout-box-list-on-Image), {$order_class} .callout-box-cover, {$order_class} .cover-container .callout_box, {$order_class} .callout-column .callout_box, {$order_class} .callout-column .callout-box-list",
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
											'selector'            => "{$order_class} .imge_callout .callout_box, {$order_class} .feature-image .callout_box, {$order_class} .image-column .callout_box, {$order_class} .callout-box-list-on-Image",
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
							'attrName' => 'ArrowBackgoundColor',
							'selector' => $order_class .' .owl-prev:before,.owl-next:before',		
						]
					),

					$elements->style(
						[
							'attrName' => 'navigationArrowBackgroundColor',
							'selector' => $order_class .' .owl-prev:before,.owl-next:before',		
						]
					),


					// Dot backgrounds — same divi/common + background_color_declaration path as navigationStyleCarousel.
					$elements->style(
						[
							'attrName' => 'DotBackgroundColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props' => [
											'selector' => "{$order_class} .owl-carousel .owl-dots .owl-dot",
											'attr' => $attrs['DotBackgroundColor']['decoration']['background'] ?? [],
											'declarationFunction' => [ self::class, 'background_color_declaration' ],
											'property'            => 'background-color',
										],
									],
								],
							],
						]
					),

					$elements->style(
						[
							'attrName' => 'ActiveDotColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props' => [
											'selector' => "{$order_class} .owl-carousel .owl-dots .owl-dot.active",
											'attr' => $attrs['ActiveDotColor']['decoration']['background'] ?? [],
											'declarationFunction' => [ self::class, 'background_color_declaration' ],
											'property'            => 'background-color',
										],
									],
								],
							],
						]
					),

					// Navigation Font Size.
					$elements->style(
						[
							'attrName'   => 'navigationFontSize',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$order_class} .owl-prev:before, {$order_class} .owl-next:before",
											'attr'                => $attrs['navigationFontSize']['innerContent'] ?? [],
											'declarationFunction' => [ self::class, 'navigation_font_size_declaration' ],
										],
									],
								],
							],
						]
					),


					// Details Link Color — color_declaration adds !important (cover SCSS used to force revert).
					$elements->style(
						[
							'attrName'   => 'DetailsLinkColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$order_class} span.ecs-venue a, {$order_class} span.ecs-organizer a, {$order_class} span.ecs-weburl a, {$order_class} p.ecs-weburl a, {$order_class} span.ecs-tags a, {$order_class} span.ecs-categories a, {$order_class} span.ecs-ticket a, {$order_class} span.ecs-rsvp a, {$order_class} .price_link_ticket, {$order_class} .show_rsvp_feed_custom",
											'attr'                => $attrs['DetailsLinkColor']['decoration']['font'] ?? [],
											'declarationFunction' => [ self::class, 'color_declaration' ],
											'property'            => 'color',
										],
									],
								],
							],
						]
					),

					// Navigation Arrow Color — explicit divi/common so color wins over bundle.css defaults.
					$elements->style(
						[
							'attrName'   => 'NavigationArrowColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector' => "{$order_class} .owl-prev:before, {$order_class} .owl-next:before",
											'attr'     => $attrs['NavigationArrowColor']['decoration']['font'] ?? [],
											'declarationFunction' => [ self::class, 'color_declaration' ],
											'property'            => 'color',
										],
									],
								],
							],
						]
					),

					// Details Icon Color + Size — never attrName DetailsIconSize (Divi Sizing fatal).
					$elements->style(
						[
							'attrName'   => 'DetailsIconColor',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$order_class} .categories-ecs-icon:before, {$order_class} .eventTime-ecs-icon:before, {$order_class} .eventDate-ecs-icon:before, {$order_class} .weburl-ecs-icon:before, {$order_class} .price-ecs-icon:before, {$order_class} .event-location-ecs-icon:before, {$order_class} .venue-ecs-icon:before, {$order_class} .organizer-ecs-icon:before, {$order_class} .tags-ecs-icon:before, {$order_class} .event-ticket-decm-icon:before, {$order_class} .event-rsvp-decm-icon:before, {$order_class} .event-additional-field-decm-icon:before, {$order_class} .event__additional_field::before, {$order_class} .decm-additional-field-custom-icon",
											'attr'                => $attrs['DetailsIconColor']['decoration']['font'] ?? [],
											'declarationFunction' => [ self::class, 'color_declaration' ],
											'property'            => 'color',
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector'            => "{$order_class} .categories-ecs-icon:before, {$order_class} .eventTime-ecs-icon:before, {$order_class} .eventDate-ecs-icon:before, {$order_class} .weburl-ecs-icon:before, {$order_class} .price-ecs-icon:before, {$order_class} .event-location-ecs-icon:before, {$order_class} .venue-ecs-icon:before, {$order_class} .organizer-ecs-icon:before, {$order_class} .tags-ecs-icon:before, {$order_class} .event-ticket-decm-icon:before, {$order_class} .event-rsvp-decm-icon:before, {$order_class} .event-additional-field-decm-icon:before, {$order_class} .event__additional_field::before, {$order_class} .decm-additional-field-custom-icon",
											'attr'                => $attrs['DetailsIconSize']['innerContent'] ?? [],
											'declarationFunction' => [ self::class, 'details_icon_size_style_declaration' ],
										],
									],
								],
							],
						]
					),

					// Navigation background (use navigationStyleCarousel field).
					$elements->style(
						[
							'attrName' => 'navigationStyleCarousel',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props' => [
											'selector' => "{$order_class} .owl-prev:before, {$order_class} .owl-next:before",
											'attr' => $attrs['navigationStyleCarousel']['decoration']['background'] ?? [],
											'declarationFunction' => [ self::class, 'background_color_declaration' ],
											'property'            => 'background-color',
										],
									],
								],
							],
						]
					),

					// Dot backgrounds are handled by DotBackgroundColor / ActiveDotBackgroundColor.


					$elements->style(
						[
							'attrName'   => 'image',
							'selector'   => $order_class . ' img.wp-post-image',
							'styleProps' => in_array( $layout_value, array( 'grid', 'list' ), true )
								? [
									'advancedStyles' => [
										[
											'componentName' => 'divi/common',
											'props'         => [
												'selector'            => "{$order_class} .tribe-events-event-image img, {$order_class} .feature-image img, {$order_class} .image-column img, {$order_class} .ecs-event-list .act-post .wp-post-image",
												'attr'                => $attrs['ImageWidth']['innerContent'] ?? [],
												'declarationFunction' => [ self::class, 'image_width_style_declaration' ],
											],
										],
									],
								]
								: [],
						]
					),
					$elements->style(
						[
							'attrName' => 'NoResultsMessageText',
						]
					),

					...( 'list' === $layout_value ? [
						$elements->style(
							[
								'attrName'   => 'layout_type',
								'styleProps' => [
									'advancedStyles' => [
										[
											'componentName' => 'divi/common',
											'props'         => [
												'selector'            => "{$order_class} .events-main__container.list-container .event-container.{$layout_type_value} .main-layout-container, {$order_class} .ecs-event-list.list-container .event-container.{$layout_type_value} .main-layout-container",
												'attr'                => [
													'desktop' => [
														'value' => decm_event_display_build_list_layout_grid_columns(
															$layout_type_value,
															decm_event_display_resolve_list_layout_column_widths( $layout_type_value, $attrs, 'desktop' ),
															$list_include_image
														),
													],
													'tablet'  => [
														'value' => decm_event_display_build_list_layout_grid_columns(
															$layout_type_value,
															decm_event_display_resolve_list_layout_column_widths( $layout_type_value, $attrs, 'tablet' ),
															$list_include_image
														),
													],
													'phone'   => [
														'value' => decm_event_display_build_list_layout_grid_columns(
															$layout_type_value,
															decm_event_display_resolve_list_layout_column_widths( $layout_type_value, $attrs, 'phone' ),
															$list_include_image
														),
													],
												],
												'declarationFunction' => [ self::class, 'list_layout_grid_columns_style_declaration' ],
											],
										],
									],
								],
							]
						),
					] : [] ),
		
				] ),
			]
		);

		$show_excerpt_visibility_styles = decm_build_show_excerpt_visibility_styles(
			$attrs['show_excerpt']['innerContent'] ?? [],
			"{$order_class} .event__des_excer, {$order_class} .ecs-excerpt, {$order_class} p.ecs-excerpt"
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
	 * Navigation font-size declaration for carousel arrows.
	 *
	 * Divi's responsive system will call this for each breakpoint.
	 *
	 * @param array $params Declaration params including attrValue.
	 *
	 * @return string CSS declaration string.
	 */
	public static function details_icon_size_style_declaration( array $params ): string {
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

	public static function navigation_font_size_declaration( array $params ): string {
		$value = $params['attrValue'] ?? '';

		// In some contexts Divi may pass the whole responsive object; extract common shapes safely.
		if ( is_array( $value ) ) {
			if ( isset( $value['value'] ) && is_string( $value['value'] ) ) {
				$value = $value['value'];
			} elseif ( isset( $value['desktop']['value'] ) && is_string( $value['desktop']['value'] ) ) {
				$value = $value['desktop']['value'];
			} else {
				$value = '';
			}
		}

		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value ) {
			return '';
		}

		return "font-size: {$value} !important;";
	}

	/**
	 * Extract a CSS color string and output `color: ...`.
	 *
	 * @param array $params Declaration params (attrValue, property, etc).
	 */
	public static function color_declaration( array $params ): string {
		$color = self::extract_color_string( $params['attrValue'] ?? '' );
		if ( '' === $color ) {
			return '';
		}

		$property = isset( $params['property'] ) && is_string( $params['property'] ) ? $params['property'] : 'color';
		$declaration = "{$property}: {$color} !important;";
		if ( 'color' === $property ) {
			$declaration .= " -webkit-text-fill-color: {$color} !important;";
		}
		return $declaration;
	}

	/**
	 * Image alignment (Feed parity) — margins on .image-align.
	 *
	 * @param array $params Declaration params.
	 */
	public static function image_alignment_style_declaration( array $params ): string {
		$alignment = $params['attrValue'] ?? 'left';
		if ( is_array( $alignment ) ) {
			$alignment = $alignment['desktop']['value'] ?? $alignment['value'] ?? 'left';
		}
		$alignment = is_string( $alignment ) ? $alignment : 'left';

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
	 * Image width with max-width clamp (prevents list/grid column clipping).
	 *
	 * @param array $params Declaration params.
	 */
	public static function image_width_style_declaration( array $params ): string {
		$attr_value = $params['attrValue'] ?? '';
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
	 * Image aspect ratio (Feed parity).
	 *
	 * @param array $params Declaration params.
	 */
	public static function image_aspect_ratio_style_declaration( array $params ): string {
		$aspect_ratio = $params['attrValue'] ?? 'unset';
		if ( is_array( $aspect_ratio ) ) {
			$aspect_ratio = $aspect_ratio['desktop']['value'] ?? $aspect_ratio['value'] ?? 'unset';
		}
		if ( empty( $aspect_ratio ) || 'unset' === $aspect_ratio ) {
			return '';
		}
		if ( '16/8' === $aspect_ratio ) {
			$aspect_ratio = '16/9';
		}

		return "aspect-ratio: {$aspect_ratio}; object-fit: cover;";
	}

	/**
	 * Extract a CSS color string and output `background-color: ...`.
	 *
	 * Divi often passes background attrValue as `['color' => '#hex']`.
	 *
	 * @param array $params Declaration params (attrValue, property, etc).
	 */
	public static function background_color_declaration( array $params ): string {
		$color = self::extract_color_string( $params['attrValue'] ?? '' );
		if ( '' === $color ) {
			return '';
		}

		$property = isset( $params['property'] ) && is_string( $params['property'] ) ? $params['property'] : 'background-color';
		return "{$property}: {$color} !important;";
	}

	/**
	 * Normalize Divi attrValue shapes into a CSS color string.
	 *
	 * @param mixed $value Attr value string or array (e.g. ['color' => '#ff2525']).
	 */
	/**
	 * Carousel typography fallback styles when the user has not set custom font sizes.
	 *
	 * @param array $args  Style args.
	 * @param array $attrs Module attrs.
	 * @return array
	 */
	private static function get_carousel_typography_fallback_advanced_styles( array $args, array $attrs ): array {
		$columns_desktop = $attrs['columns']['innerContent']['desktop']['value'] ?? '1';
		$sizes           = decm_event_display_get_grid_typography_sizes( $columns_desktop );
		$order_class     = $args['orderClass'];
		$styles          = [];

		$title_heading_level = $attrs['EventTitle']['decoration']['font']['font']['desktop']['value']['headingLevel'] ?? 'h4';
		$title_size          = decm_event_carousel_get_title_size_for_heading( $title_heading_level );

		$definitions = [
			[
				'attr'     => 'EventTitle',
				'selector' => 'cover' === ( $attrs['layout']['innerContent']['desktop']['value'] ?? 'list' )
					? "{$order_class} .cover-container .event-container .entry-title, {$order_class} .cover-container .event-container .entry-title a"
					: "{$order_class} .ecs-event-list:not(.cover-container) .entry-title, {$order_class} .ecs-event-list:not(.cover-container) .entry-title a",
				'size'     => $title_size,
			],
			[
				'attr'     => 'detailsLabelsText',
				'selector' => "{$order_class} .ecs-event-list .decm-show-detail-center .ecs-detail-label",
				'size'     => $sizes['labels'],
			],
			[
				'attr'     => 'DetailsText',
				'selector' => "{$order_class} .ecs-event-list span.duration, {$order_class} .ecs-event-list span.ecs-eventDate, {$order_class} .ecs-event-list span.ecs-eventTime, {$order_class} .ecs-event-list span.ecs-duration, {$order_class} .ecs-event-list span.ecs-event-time, {$order_class} .ecs-event-list span.ecs-venue, {$order_class} .ecs-event-list span.location, {$order_class} .ecs-event-list span.ecs-organizer, {$order_class} .ecs-event-list span.ecs-price, {$order_class} .ecs-event-list span.ecs-weburl, {$order_class} .ecs-event-list p.ecs-weburl, {$order_class} .ecs-event-list span.ecs-tags, {$order_class} .ecs-event-list span.ecs-categories, {$order_class} .ecs-event-list span.ecs-ticket, {$order_class} .ecs-event-list span.ecs-rsvp, {$order_class} .ecs-event-list span.ecs-location",
				'size'     => $sizes['details'],
			],
			[
				'attr'     => 'ExcerptText',
				'selector' => "{$order_class} .ecs-event-list p.ecs-excerpt",
				'size'     => $sizes['excerpt'],
			],
		];

		foreach ( $definitions as $definition ) {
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
					'declarationFunction' => [ self::class, 'carousel_typography_fallback_declaration' ],
				],
			];
		}

		return $styles;
	}

	/**
	 * Cover layout title color fallback (white) when Design title color is unset.
	 *
	 * @param array $args  Style args.
	 * @param array $attrs Module attrs.
	 * @return array
	 */
	private static function get_cover_title_color_fallback_advanced_styles( array $args, array $attrs ): array {
		$layout = $attrs['layout']['innerContent']['desktop']['value'] ?? 'list';

		if ( 'cover' !== $layout || self::carousel_event_title_has_font_color( $attrs ) ) {
			return array();
		}

		$order_class = $args['orderClass'];
		$selector    = "{$order_class} .cover-container .event-container .entry-title, {$order_class} .cover-container .event-container .entry-title a";

		return array(
			array(
				'componentName' => 'divi/common',
				'props'         => array(
					'selector'            => $selector,
					'attr'                => array(
						'desktop' => array(
							'value' => '#ffffff',
						),
					),
					'declarationFunction' => array( self::class, 'carousel_cover_title_color_fallback_declaration' ),
				),
			),
		);
	}

	/**
	 * Whether EventTitle has a user-selected font color on any breakpoint.
	 *
	 * @param array $attrs Module attrs.
	 * @return bool
	 */
	private static function carousel_event_title_has_font_color( array $attrs ): bool {
		$font_decoration = $attrs['EventTitle']['decoration']['font'] ?? array();

		if ( ! is_array( $font_decoration ) ) {
			return false;
		}

		if ( decm_event_page_breakpoint_has_font_color( $font_decoration ) ) {
			return true;
		}

		$nested_font = $font_decoration['font'] ?? array();

		return decm_event_page_breakpoint_has_font_color( $nested_font );
	}

	/**
	 * CSS declaration for cover title default color fallback.
	 *
	 * @param array $params Declaration params.
	 * @return string
	 */
	public static function carousel_cover_title_color_fallback_declaration( array $params ): string {
		$value = $params['attrValue'] ?? '';

		if ( empty( $value ) ) {
			return '';
		}

		return 'color: ' . esc_attr( (string) $value ) . ';';
	}

	/**
	 * Cover layout details padding fallback (D4 details_padding_overlay default).
	 *
	 * @param array $args  Style args.
	 * @param array $attrs Module attrs.
	 * @return array
	 */
	private static function get_cover_details_spacing_fallback_advanced_styles( array $args, array $attrs ): array {
		$layout = $attrs['layout']['innerContent']['desktop']['value'] ?? 'list';

		if ( 'cover' !== $layout ) {
			return array();
		}

		if (
			! decm_event_display_spacing_padding_is_empty( $attrs, 'detailStyle' )
			|| ! decm_event_display_spacing_padding_is_empty( $attrs, 'eventStyleCarousel' )
		) {
			return array();
		}

		return array(
			array(
				'componentName' => 'divi/common',
				'props'         => array(
					'selector'            => "{$args['orderClass']} .cover-container .event-container .main-layout-container",
					'attr'                => array(
						'desktop' => array(
							'value' => decm_event_display_get_default_cover_details_padding(),
						),
					),
					'declarationFunction' => array( \MEE\Modules\EventDisplay\EventDisplayTrait\ModuleStylesTrait::class, 'cover_details_padding_fallback_declaration' ),
				),
			),
		);
	}

	/**
	 * Carousel typography fallback font-size declaration.
	 *
	 * @param array $params Style declaration params.
	 * @return string
	 */
	/**
	 * List layout grid column declaration for carousel list layout.
	 *
	 * @param array $params Style declaration params.
	 * @return string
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

	public static function carousel_typography_fallback_declaration( array $params ): string {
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

		return 'font-size: ' . $size . ';';
	}

	public static function callout_background_color_declaration( array $params ): string {
		$declaration = self::background_color_declaration( $params );
		if ( '' === $declaration ) {
			return '';
		}
		return $declaration;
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
			$top_left     = self::format_callout_radius_value( $radius['topLeft'] ?? '' );
			$top_right    = self::format_callout_radius_value( $radius['topRight'] ?? '' );
			$bottom_left  = self::format_callout_radius_value( $radius['bottomLeft'] ?? '' );
			$bottom_right = self::format_callout_radius_value( $radius['bottomRight'] ?? '' );
			$sync         = $radius['sync'] ?? 'off';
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
				if ( ! empty( $bottom_left ) ) {
					$declarations[] = "border-bottom-left-radius: {$bottom_left} !important";
				}
				if ( ! empty( $bottom_right ) ) {
					$declarations[] = "border-bottom-right-radius: {$bottom_right} !important";
				}
			}
		}

		if ( ! empty( $border_all ) && is_array( $border_all ) ) {
			if ( ! empty( $border_all['width'] ) ) {
				$declarations[] = 'border-width: ' . $border_all['width'] . ' !important';
			}
			if ( ! empty( $border_all['color'] ) ) {
				$declarations[] = 'border-color: ' . $border_all['color'] . ' !important';
			}
			if ( ! empty( $border_all['style'] ) ) {
				$declarations[] = 'border-style: ' . $border_all['style'] . ' !important';
			}
		}

		return implode( '; ', $declarations );
	}

	private static function extract_color_string( $value ): string {
		if ( is_string( $value ) ) {
			return trim( $value );
		}

		if ( is_array( $value ) ) {
			// Common: ['color' => '#fff'].
			if ( isset( $value['color'] ) && is_string( $value['color'] ) ) {
				return trim( $value['color'] );
			}

			// Some font attrs: ['font' => ['desktop' => ['value' => ['color' => '...']]]]
			if ( isset( $value['desktop']['value']['color'] ) && is_string( $value['desktop']['value']['color'] ) ) {
				return trim( $value['desktop']['value']['color'] );
			}
		}

		return '';
	}

}
