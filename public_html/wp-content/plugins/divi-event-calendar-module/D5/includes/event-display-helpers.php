<?php
/**
 * Helpers for Events Feed (Event Display) module.
 *
 * @package MEE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mirror a CSS selector across Divi breakpoints (desktop, tablet, phone).
 *
 * @param string $selector CSS selector.
 * @return array<string, array<string, string>>
 */
function decm_breakpoint_style_selectors( $selector ) {
	return array(
		'desktop' => array(
			'value' => $selector,
		),
		'tablet'  => array(
			'value' => $selector,
		),
		'phone'   => array(
			'value' => $selector,
		),
	);
}

/**
 * Decode HTML entities in event detail text (organizer, venue, category, etc.).
 *
 * WordPress and TEC often store titles with entities such as &#8217; or &#038;.
 *
 * @param mixed $text Raw text.
 * @return string Decoded plain text safe for esc_html().
 */
function decm_event_display_decode_detail_text( $text ) {
	if ( ! is_string( $text ) || '' === $text ) {
		return is_string( $text ) ? $text : '';
	}

	return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Default color for event detail icons (ETmodules ::before glyphs).
 *
 * @return string Hex color.
 */
function decm_event_display_get_default_details_icon_color() {
	return '#326BFF';
}

/**
 * CSS selectors for Details Text font (value nodes only — never anchors).
 *
 * @param string $order_class Module order class (e.g. .event_displays_0).
 * @return string Comma-separated selectors.
 */
function decm_event_display_get_details_text_value_selectors( $order_class ) {
	$value_suffixes = array(
		'event__date_value',
		'event__time_value',
		'event__venue_value',
		'event__location_value',
		'event__organizer_value',
		'event__instructor_value',
		'event__price_value',
		'event__categories_value',
		'event__category_value',
		'event__tag_value',
		'event__ticket_value',
		'event__rsvp_value',
		'event__website_value',
		'event__phone_value',
		'event__email_value',
		'event__additional_field_value',
		'event__ticket_value *:not(a)',
		'event__rsvp_value *:not(a)',
		'event__additional_field_value *:not(a)',
	);

	$scopes = array(
		$order_class,
		"{$order_class} .decm-show-detail-center",
		"{$order_class} .event__details_inline",
	);
	$parts  = array();

	foreach ( $scopes as $scope ) {
		foreach ( $value_suffixes as $suffix ) {
			$parts[] = "{$scope} .{$suffix}";
		}
	}

	return implode( ', ', $parts );
}

if ( ! function_exists( 'decm_event_display_get_details_text_align_selectors' ) ) {
	/**
	 * CSS selectors for Details Text alignment (D4: .decm-show-detail-center).
	 *
	 * @param string $order_class Module order class.
	 * @return string Comma-separated selectors.
	 */
	function decm_event_display_get_details_text_align_selectors( $order_class ) {
		return "{$order_class} .decm-show-detail-center, {$order_class} .decm-show-detail-center .decm-show-data-display-block, {$order_class} .decm-show-detail-center > span, {$order_class} .decm-show-detail-center > p, {$order_class} .decm-show-detail-center > div, {$order_class} .event__details_inline";
	}
}

if ( ! function_exists( 'decm_event_display_details_font_text_align_style_declaration' ) ) {
	/**
	 * CSS declaration for Details Text text-align from FontGroup attrs.
	 *
	 * @param array $params Style declaration params (attrValue).
	 * @return string
	 */
	function decm_event_display_details_font_text_align_style_declaration( array $params ) {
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
}

if ( ! function_exists( 'decm_event_style_image_radius_selectors' ) ) {
	/**
	 * Selectors that should inherit Design → Events border-radius on the featured image.
	 *
	 * @param string $order_class Module order class.
	 * @return string
	 */
	function decm_event_style_image_radius_selectors( $order_class ) {
		return implode(
			', ',
			array(
				"{$order_class} .event-container img",
				"{$order_class} .event-container .tribe-events-event-image",
				"{$order_class} .event-container .cover_overlayop",
				"{$order_class} .act-post img.wp-post-image",
			)
		);
	}
}

if ( ! function_exists( 'decm_event_style_image_radius_declaration' ) ) {
	/**
	 * Copy Events border-radius onto the featured image without clipping box-shadow.
	 *
	 * @param array $params Style declaration params (attrValue).
	 * @return string
	 */
	function decm_event_style_image_radius_declaration( array $params ) {
		$attr_value = $params['attrValue'] ?? array();

		if ( isset( $attr_value['value'] ) && is_array( $attr_value['value'] ) ) {
			$attr_value = $attr_value['value'];
		}

		if ( ! is_array( $attr_value ) ) {
			return '';
		}

		$radius = $attr_value['radius'] ?? array();
		if ( empty( $radius ) || ! is_array( $radius ) ) {
			return '';
		}

		$format_radius = static function ( $value ) {
			if ( '' === $value || null === $value ) {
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
		};

		$top_left     = $format_radius( $radius['topLeft'] ?? '' );
		$top_right    = $format_radius( $radius['topRight'] ?? '' );
		$bottom_left  = $format_radius( $radius['bottomLeft'] ?? '' );
		$bottom_right = $format_radius( $radius['bottomRight'] ?? '' );
		$sync         = $radius['sync'] ?? 'off';
		$linked       = in_array( $sync, array( 'on', true, 'true', 1, '1' ), true );
		$declarations = array();

		if ( $linked ) {
			$uniform = $top_left ? $top_left : ( $top_right ? $top_right : ( $bottom_left ? $bottom_left : $bottom_right ) );
			if ( '' !== $uniform ) {
				$declarations[] = "border-radius: {$uniform} !important";
			}
		} else {
			if ( '' !== $top_left ) {
				$declarations[] = "border-top-left-radius: {$top_left} !important";
			}
			if ( '' !== $top_right ) {
				$declarations[] = "border-top-right-radius: {$top_right} !important";
			}
			if ( '' !== $bottom_right ) {
				$declarations[] = "border-bottom-right-radius: {$bottom_right} !important";
			}
			if ( '' !== $bottom_left ) {
				$declarations[] = "border-bottom-left-radius: {$bottom_left} !important";
			}
		}

		return implode( '; ', $declarations );
	}
}

if ( ! function_exists( 'decm_event_display_get_details_text_line_height_selectors' ) ) {
	/**
	 * CSS selectors for Details Text line-height (detail rows/values only — not title).
	 *
	 * @param string $order_class Module order class.
	 * @return string Comma-separated selectors.
	 */
	function decm_event_display_get_details_text_line_height_selectors( $order_class ) {
		$row_suffixes = array(
			'event__date',
			'event__time',
			'event__venue',
			'event__location',
			'event__organizer',
			'event__instructor',
			'event__category',
			'event__tag',
			'event__ticket',
			'event__rsvp',
			'event__price',
			'event__website',
			'event__additional_field',
		);

		$value_suffixes = array(
			'event__date_value',
			'event__time_value',
			'event__venue_value',
			'event__location_value',
			'event__organizer_value',
			'event__instructor_value',
			'event__price_value',
			'event__categories_value',
			'event__category_value',
			'event__tag_value',
			'event__ticket_value',
			'event__rsvp_value',
			'event__website_value',
			'event__phone_value',
			'event__email_value',
			'event__additional_field_value',
		);

		$parts = array(
			"{$order_class} .event__details_inline",
		);

		foreach ( $row_suffixes as $suffix ) {
			$parts[] = "{$order_class} .decm-show-detail-center > .{$suffix}";
			$parts[] = "{$order_class} .{$suffix}";
		}

		foreach ( $value_suffixes as $suffix ) {
			$parts[] = "{$order_class} .{$suffix}";
		}

		return implode( ', ', $parts );
	}
}

if ( ! function_exists( 'decm_event_display_details_text_line_height_style_declaration' ) ) {
	/**
	 * Emit line-height for Details Text. Preserves 0 / 0em so spacing can collapse.
	 *
	 * @param array $params Style declaration params.
	 * @return string CSS declaration string.
	 */
	function decm_event_display_details_text_line_height_style_declaration( array $params ) {
		$attr_value  = $params['attrValue'] ?? null;
		$line_height = null;

		$normalize = static function ( $value ) {
			if ( 0 === $value || '0' === $value ) {
				return '0';
			}
			if ( is_numeric( $value ) ) {
				return (string) $value;
			}
			if ( is_string( $value ) ) {
				$trimmed = trim( $value );
				return '' === $trimmed ? null : $trimmed;
			}
			return null;
		};

		if ( is_string( $attr_value ) || is_numeric( $attr_value ) ) {
			$line_height = $normalize( $attr_value );
		} elseif ( is_array( $attr_value ) ) {
			if ( array_key_exists( 'lineHeight', $attr_value ) ) {
				$line_height = $normalize( $attr_value['lineHeight'] );
			} elseif ( isset( $attr_value['value'] ) && is_array( $attr_value['value'] ) && array_key_exists( 'lineHeight', $attr_value['value'] ) ) {
				$line_height = $normalize( $attr_value['value']['lineHeight'] );
			} elseif ( array_key_exists( 'value', $attr_value ) && ( is_string( $attr_value['value'] ) || is_numeric( $attr_value['value'] ) ) ) {
				$line_height = $normalize( $attr_value['value'] );
			}
		}

		if ( null === $line_height ) {
			return '';
		}

		return 'line-height: ' . esc_attr( $line_height ) . ' !important;';
	}
}

if ( ! function_exists( 'decm_event_display_get_details_link_selectors' ) ) {
	/**
	 * CSS selectors for Details Link Color (anchors only).
	 *
	 * @param string $order_class Module order class.
	 * @return string Comma-separated selectors.
	 */
	function decm_event_display_get_details_link_selectors( $order_class ) {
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
}

if ( ! function_exists( 'decm_event_display_get_details_text_font_important' ) ) {
	/**
	 * Font styleProps.important for Details Text — color is not !important so
	 * Details Link Color can override on anchors.
	 *
	 * @return array<string, mixed>
	 */
	function decm_event_display_get_details_text_font_important() {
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
}

/**
 * CSS selectors for Details Labels Text font.
 *
 * @param string $order_class Module order class.
 * @return string Comma-separated selectors.
 */
function decm_event_display_get_details_label_selectors( $order_class ) {
	$label_suffixes = array(
		'ecs-detail-label',
	);

	$scopes = array(
		$order_class,
		"{$order_class} .decm-show-detail-center",
		"{$order_class} .event__details_inline",
	);
	$parts  = array();

	foreach ( $scopes as $scope ) {
		foreach ( $label_suffixes as $suffix ) {
			$parts[] = "{$scope} .{$suffix}";
		}
		$parts[] = "{$scope} [class*='__label']";
	}

	return implode( ', ', $parts );
}

/**
 * CSS selectors for Details Icon Color and Details Icon Size.
 *
 * @param string $order_class Module order class (e.g. .event_displays_0).
 * @return string Comma-separated selectors.
 */
function decm_event_display_get_details_icon_selectors( $order_class ) {
	$icon_suffixes = array(
		'event__date::before',
		'span.event__date:before',
		'event__time::before',
		'span.event__time:before',
		'event__venue::before',
		'span.event__venue:before',
		'div.event__venue::before',
		'event__location::before',
		'span.event__location:before',
		'event__organizer::before',
		'span.event__organizer:before',
		'event__instructor::before',
		'span.event__instructor:before',
		'event__price::before',
		'span.event__price:before',
		'event__ticket::before',
		'span.event__ticket:before',
		'event__rsvp::before',
		'span.event__RSVP:before',
		'event__website::before',
		'span.event__website.decm_weburl:before',
		'event__category::before',
		'span.event__category:before',
		'event__tag::before',
		'span.event__tag:before',
		'event__additional_field::before',
		'eventDate-decm-icon::before',
		'event-time-decm-icon::before',
		'event-location-decm-icon::before',
		'event-organizer-decm-icon::before',
		'event-instructor-decm-icon::before',
		'categories-decm-icon::before',
		'event-ticket-decm-icon::before',
		'event-price-decm-icon::before',
		'event-rsvp-decm-icon::before',
		'event-website-decm-icon::before',
		'event-additional-field-decm-icon::before',
		'decm-additional-field-custom-icon',
	);

	$parts = array();
	foreach ( $icon_suffixes as $suffix ) {
		if ( 0 === strpos( $suffix, 'span.' ) || 0 === strpos( $suffix, 'div.' ) ) {
			$parts[] = "{$order_class} {$suffix}";
		} else {
			$parts[] = "{$order_class} .{$suffix}";
		}
	}

	return implode( ', ', $parts );
}

/**
 * Resolve Events Feed title heading level (h1–h6) from module attrs.
 *
 * Matches D4 title_level / D5 EventTitle.decoration.font headingLevel.
 *
 * @param array  $attrs   Module attributes.
 * @param string $default Default tag when unset or invalid.
 * @return string
 */
function decm_event_display_get_title_heading_level( $attrs, $default = 'h2' ) {
	$attrs = is_array( $attrs ) ? $attrs : array();
	$candidates = array();

	if ( isset( $attrs['EventTitle']['decoration']['font'] ) && is_array( $attrs['EventTitle']['decoration']['font'] ) ) {
		$font = $attrs['EventTitle']['decoration']['font'];

		if ( isset( $font['font']['desktop']['value']['headingLevel'] ) ) {
			$candidates[] = $font['font']['desktop']['value']['headingLevel'];
		}
		if ( isset( $font['desktop']['value']['headingLevel'] ) ) {
			$candidates[] = $font['desktop']['value']['headingLevel'];
		}
		if ( isset( $font['font']['tablet']['value']['headingLevel'] ) ) {
			$candidates[] = $font['font']['tablet']['value']['headingLevel'];
		}
		if ( isset( $font['font']['phone']['value']['headingLevel'] ) ) {
			$candidates[] = $font['font']['phone']['value']['headingLevel'];
		}
	}

	foreach ( $candidates as $level ) {
		if ( is_string( $level ) && preg_match( '/^h[1-6]$/i', $level ) ) {
			return strtolower( $level );
		}
	}

	$default = is_string( $default ) && preg_match( '/^h[1-6]$/i', $default ) ? strtolower( $default ) : 'h2';

	return $default;
}

/**
 * Resolve desktop button decoration value from a D5 button attr.
 *
 * @param array $button_attr MoreInfoButton or LoadMoreButton decoration.button attr.
 * @return array
 */
function decm_event_display_get_button_desktop_value( $button_attr ) {
	if ( ! is_array( $button_attr ) ) {
		return array();
	}

	if ( isset( $button_attr['desktop']['value'] ) && is_array( $button_attr['desktop']['value'] ) ) {
		return $button_attr['desktop']['value'];
	}

	return array();
}

/**
 * CSS selector prefixes so Event Feed button styles apply on regular pages,
 * Theme Builder layouts, and the Theme Builder Visual Builder canvas.
 *
 * Theme Builder VB uses body.et-tb / et-fb and often has no body.et-db, so a
 * CPT-only selector like `body.et-db #page-container #et-boc .et-l` never matches.
 *
 * @param string       $order_class Module order class (already includes the leading dot).
 * @param string|array $target      Descendant selector, or a list of them.
 * @return string
 */
function decm_event_display_button_style_selector( $order_class, $target ) {
	$order_class = trim( (string) $order_class );
	$targets     = is_array( $target ) ? $target : array( $target );
	if ( '' === $order_class ) {
		return implode( ', ', array_map( 'trim', $targets ) );
	}

	$selectors = array();
	foreach ( $targets as $item ) {
		$item = trim( (string) $item );
		if ( '' === $item ) {
			continue;
		}
		$selectors[] = "body #page-container {$order_class} {$item}";
		$selectors[] = "body #page-container #et-boc .et-l {$order_class} {$item}";
		$selectors[] = "body.et-db #page-container #et-boc .et-l {$order_class} {$item}";
		$selectors[] = ".et-db #et-boc .et-l {$order_class} {$item}";
		$selectors[] = "body.et-tb {$order_class} {$item}";
		$selectors[] = "body.et-fb {$order_class} {$item}";
		$selectors[] = "{$order_class} {$item}";
	}

	return implode( ', ', $selectors );
}

/**
 * Beat Divi tablet/phone button CSS for Make Fullwidth on the live frontend.
 *
 * Emits apply rules only for breakpoints where the setting is on after inherit
 * (phone || tablet || desktop), matching Events Count.
 *
 * @param string               $order_class Module order class.
 * @param array<string,string>|bool $more_info More Info breakpoints or legacy bool.
 * @param array<string,string>|bool $website   Website breakpoints or legacy bool.
 * @return array<int, array<string, string>>
 */
function decm_event_display_get_button_fullwidth_override_styles( $order_class, $more_info, $website ) {
	if ( ! is_array( $more_info ) ) {
		$more_info = array(
			'desktop' => $more_info ? 'on' : 'off',
			'tablet'  => '',
			'phone'   => '',
		);
	}
	if ( ! is_array( $website ) ) {
		$website = array(
			'desktop' => $website ? 'on' : 'off',
			'tablet'  => '',
			'phone'   => '',
		);
	}

	$more_desktop = decm_event_display_normalize_on_off( $more_info['desktop'] ?? 'off', 'off' );
	$more_tablet  = decm_event_display_normalize_on_off( $more_info['tablet'] ?? '', '' );
	$more_phone   = decm_event_display_normalize_on_off( $more_info['phone'] ?? '', '' );
	$web_desktop  = decm_event_display_normalize_on_off( $website['desktop'] ?? 'off', 'off' );
	$web_tablet   = decm_event_display_normalize_on_off( $website['tablet'] ?? '', '' );
	$web_phone    = decm_event_display_normalize_on_off( $website['phone'] ?? '', '' );

	$effective = array(
		'desktop' => array(
			'more' => $more_desktop,
			'web'  => $web_desktop,
		),
		'tablet'  => array(
			'more' => '' !== $more_tablet ? $more_tablet : $more_desktop,
			'web'  => '' !== $web_tablet ? $web_tablet : $web_desktop,
		),
		'phone'   => array(
			'more' => '' !== $more_phone ? $more_phone : ( '' !== $more_tablet ? $more_tablet : $more_desktop ),
			'web'  => '' !== $web_phone ? $web_phone : ( '' !== $web_tablet ? $web_tablet : $web_desktop ),
		),
	);

	$at_rules = array(
		'desktop' => array(
			'@media only screen and (min-width: 1025px)',
		),
		'tablet'  => array(
			'@media only screen and (min-width: 768px) and (max-width: 1024px)',
		),
		'phone'   => array(
			'@media only screen and (max-width: 767px)',
			'@media only screen and (max-width: 479px)',
		),
	);

	$more_button_targets = array(
		'.dec-more-info-button .act-view-more.et_pb_button',
		'a.act-view-more.et_pb_button',
		'span.act-view-more.et_pb_button',
	);
	$more_wrap_targets   = array(
		'.button-column',
		'.event__show_more_if',
		'.dec-event-feed-buttons',
		'.dec-more-info-button-item',
		'.dec-more-info-button',
		'.ecs-showdetail.et_pb_button_wrapper',
	);
	$web_button_targets  = array(
		'.dec-website-button .act-view-website.et_pb_button',
		'a.act-view-website.et_pb_button',
	);
	$web_wrap_targets    = array(
		'.dec-website-button-item',
		'.dec-website-button',
	);

	$button_decl = 'display:block!important;width:100%!important;max-width:100%!important;min-width:100%!important;box-sizing:border-box!important;text-align:center!important;position:relative!important;';
	// Right icon only: keep beside the centered label (not pinned to the edge). Left icon untouched.
	$icon_decl   = 'position:absolute!important;top:50%!important;bottom:auto!important;transform:translateY(-50%)!important;left:auto!important;right:auto!important;margin-left:-0.3em!important;margin-top:0!important;padding-left:0.7em!important;line-height:1!important;';
	$wrap_decl   = 'display:block!important;width:100%!important;max-width:100%!important;min-width:0!important;box-sizing:border-box!important;flex:1 1 100%!important;';
	$styles      = array();

	foreach ( $at_rules as $breakpoint => $media_queries ) {
		$button_targets = array();
		$wrap_targets   = array();

		if ( 'on' === ( $effective[ $breakpoint ]['more'] ?? 'off' ) ) {
			$button_targets = array_merge( $button_targets, $more_button_targets );
			$wrap_targets   = array_merge( $wrap_targets, $more_wrap_targets );
		}
		if ( 'on' === ( $effective[ $breakpoint ]['web'] ?? 'off' ) ) {
			$button_targets = array_merge( $button_targets, $web_button_targets );
			$wrap_targets   = array_merge( $wrap_targets, $web_wrap_targets );
		}

		if ( empty( $button_targets ) ) {
			continue;
		}

		$wrap_selector   = decm_event_display_button_style_selector( $order_class, $wrap_targets );
		$button_selector = decm_event_display_button_style_selector( $order_class, $button_targets );
		// Right placement only — exclude left (.et_pb_button_icon_align).
		$icon_after_selector = decm_event_display_button_style_selector(
			$order_class,
			array_map(
				static function ( $target ) {
					return $target . '.et_pb_custom_button_icon:not(.et_pb_button_icon_align):after';
				},
				$button_targets
			)
		);
		$icon_after_hover_selector = decm_event_display_button_style_selector(
			$order_class,
			array_map(
				static function ( $target ) {
					return $target . '.et_pb_custom_button_icon:not(.et_pb_button_icon_align):hover:after';
				},
				$button_targets
			)
		);

		foreach ( (array) $media_queries as $at_rule ) {
			$styles[] = array(
				'atRules'     => $at_rule,
				'selector'    => $wrap_selector,
				'declaration' => $wrap_decl,
			);
			$styles[] = array(
				'atRules'     => $at_rule,
				'selector'    => $button_selector,
				'declaration' => $button_decl,
			);
			$styles[] = array(
				'atRules'     => $at_rule,
				'selector'    => $icon_after_selector,
				'declaration' => $icon_decl,
			);
			$styles[] = array(
				'atRules'     => $at_rule,
				'selector'    => $icon_after_hover_selector,
				'declaration' => $icon_decl,
			);
		}
	}

	return $styles;
}

/**
 * Build D4-compatible icon classes for Events Feed buttons.
 *
 * Matches D4 EventDisplay.php logic for et_pb_custom_button_icon,
 * et_pb_button_no_hover, et_pb_button_icon_align, and et_pb_ajax_align.
 *
 * @param array  $button_attr MoreInfoButton or LoadMoreButton decoration.button attr.
 * @param string $button_type Button type: more_info|load_more.
 * @return string Space-separated class names.
 */
function decm_event_display_get_button_icon_classes( $button_attr, $button_type = 'more_info' ) {
	$desktop = decm_event_display_get_button_desktop_value( $button_attr );

	$icon           = is_array( $desktop['icon'] ?? null ) ? $desktop['icon'] : array();
	$icon_enabled   = ( $icon['enable'] ?? '' ) === 'on';
	$button_enabled = ( $desktop['enable'] ?? '' ) === 'on';

	// D4 adds icon classes when custom button styling is enabled; D5 also when icon alone is enabled.
	if ( ! $button_enabled && ! $icon_enabled ) {
		return '';
	}

	$classes   = array( 'et_pb_custom_button_icon' );
	$on_hover  = $icon['onHover'] ?? 'on';
	$placement = $icon['placement'] ?? 'right';

	if ( 'more_info' === $button_type ) {
		if ( $icon_enabled && 'off' === $on_hover ) {
			$classes[] = 'et_pb_button_no_hover';
		}
		if ( $icon_enabled && 'left' === $placement ) {
			$classes[] = 'et_pb_button_icon_align';
		}
	} elseif ( 'load_more' === $button_type ) {
		if ( $icon_enabled && 'off' === $on_hover ) {
			$classes[] = 'et_pb_button_no_hover';
		}
		if ( $icon_enabled && 'left' === $placement ) {
			$classes[] = 'et_pb_ajax_align';
		}
	}

	return implode( ' ', array_filter( $classes ) );
}

/**
 * Registered WordPress image sizes for Events Feed "Image Size" setting.
 *
 * @return array<string, string> Size slug => human-readable label.
 */
function decm_get_registered_image_size_options() {
	$options = array(
		'full' => __( 'Full Size', 'decm-divi-event-calendar-module' ),
	);

	if ( function_exists( 'wp_get_registered_image_subsizes' ) ) {
		$subsizes = wp_get_registered_image_subsizes();
		foreach ( $subsizes as $name => $data ) {
			if ( 'full' === $name ) {
				continue;
			}
			$width  = isset( $data['width'] ) ? (int) $data['width'] : 0;
			$height = isset( $data['height'] ) ? (int) $data['height'] : 0;
			$label  = ucwords( str_replace( array( '-', '_' ), ' ', $name ) );

			if ( $width > 0 || $height > 0 ) {
				if ( $width > 0 && $height > 0 ) {
					$label .= sprintf( ' (%d×%d)', $width, $height );
				} elseif ( $width > 0 ) {
					$label .= sprintf( ' (%d×%s)', $width, __( 'auto', 'decm-divi-event-calendar-module' ) );
				} else {
					$label .= sprintf( ' (%s×%d)', __( 'auto', 'decm-divi-event-calendar-module' ), $height );
				}
			}

			$options[ $name ] = $label;
		}
	}

	return $options;
}

/**
 * Default Events Feed / Carousel image size (LCP-friendly).
 *
 * @return string Registered size slug.
 */
function decm_get_default_event_image_size() {
	return 'medium_large';
}

/**
 * Sanitize Events Feed image size slug; unknown values fall back to default.
 *
 * @param mixed $size Requested size slug.
 * @return string Valid size slug.
 */
function decm_sanitize_event_image_size( $size ) {
	$default = decm_get_default_event_image_size();

	if ( ! is_string( $size ) ) {
		return $default;
	}

	$size = sanitize_key( $size );
	if ( '' === $size ) {
		return $default;
	}

	if ( 'full' === $size ) {
		return 'full';
	}

	if ( function_exists( 'wp_get_registered_image_subsizes' ) ) {
		$subsizes = wp_get_registered_image_subsizes();
		if ( isset( $subsizes[ $size ] ) ) {
			return $size;
		}
	}

	return $default;
}

/**
 * Thumbnail size argument for get_the_post_thumbnail* and tribe_event_featured_image.
 *
 * @param array<string, mixed> $atts Module/request attributes.
 * @return string|int[] Registered slug or legacy [width, height] array.
 */
function decm_get_event_featured_thumbnail_size( $atts ) {
	$image_size = isset( $atts['image_size'] )
		? decm_sanitize_event_image_size( $atts['image_size'] )
		: decm_get_default_event_image_size();

	// "Full Size" must use the WordPress `full` size — not a soft-cropped [800,800].
	if ( 'full' === $image_size ) {
		return 'full';
	}

	return $image_size;
}

/**
 * Loading / priority attributes for module images.
 *
 * Only the first LCP candidate in the request receives fetchpriority=high.
 *
 * @param bool $is_lcp Whether this is a candidate for the page LCP image.
 * @return array<string, string>
 */
function decm_get_event_image_loading_attrs( $is_lcp = false ) {
	static $lcp_used = false;

	if ( $is_lcp && ! $lcp_used ) {
		$lcp_used = true;
		return array(
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'decoding'      => 'async',
		);
	}

	return array(
		'loading'  => 'lazy',
		'decoding' => 'async',
	);
}

/**
 * Inject / replace loading attributes on the first <img> in HTML.
 *
 * @param string $html   Image (or wrapper) HTML.
 * @param bool   $is_lcp Whether this is the LCP candidate.
 * @return string
 */
function decm_apply_img_loading_attrs( $html, $is_lcp = false ) {
	if ( ! is_string( $html ) || '' === $html || false === stripos( $html, '<img' ) ) {
		return $html;
	}

	$html = preg_replace( '/\s+(loading|fetchpriority|decoding)=("[^"]*"|\'[^\']*\')/i', '', $html );
	$attr = $is_lcp
		? ' loading="eager" fetchpriority="high" decoding="async"'
		: ' loading="lazy" decoding="async"';

	return preg_replace( '/<img\b/i', '<img' . $attr, $html, 1 );
}

/**
 * Convert a non-LCP <img> to Owl Carousel lazyLoad markup (data-src + owl-lazy).
 *
 * @param string $html Image HTML from get_the_post_thumbnail().
 * @return string
 */
function decm_prepare_owl_lazy_image_html( $html ) {
	if ( ! is_string( $html ) || '' === $html || false === stripos( $html, '<img' ) ) {
		return $html;
	}

	if ( ! preg_match( '/\ssrc=(["\'])([^"\']+)\1/i', $html, $m ) ) {
		return $html;
	}

	$src         = $m[2];
	$placeholder = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

	$html = preg_replace( '/\ssrc=(["\'])([^"\']+)\1/i', ' src="' . $placeholder . '" data-src="' . esc_url( $src ) . '"', $html, 1 );
	$html = preg_replace( '/\s+(loading|fetchpriority)=("[^"]*"|\'[^\']*\')/i', '', $html );
	if ( false !== stripos( $html, 'class="' ) ) {
		$html = preg_replace( '/class="/i', 'class="owl-lazy ', $html, 1 );
	} else {
		$html = preg_replace( '/<img\b/i', '<img class="owl-lazy"', $html, 1 );
	}

	return $html;
}

/**
 * Featured image HTML for an event using the configured image size.
 *
 * Prefers TEC's tribe_event_featured_image so the .tribe-events-event-image
 * wrapper exists (required by Feature Image Overlay inject + hover CSS).
 * LCP loading attrs are applied on top. Pass $atts['decm_skip_lcp']=true to force lazy.
 *
 * @param int                  $event_id Event post ID.
 * @param array<string, mixed> $atts     Module/request attributes.
 * @return string Image HTML or empty string.
 */
function decm_get_event_featured_image_html( $event_id, $atts ) {
	$event_id = (int) $event_id;
	if ( $event_id <= 0 ) {
		return '';
	}

	$size   = decm_get_event_featured_thumbnail_size( $atts );
	$is_lcp = empty( $atts['decm_skip_lcp'] );
	$attr   = decm_get_event_image_loading_attrs( $is_lcp );

	if ( function_exists( 'tribe_event_featured_image' ) ) {
		$html = tribe_event_featured_image( $event_id, $size, false );
		if ( $html ) {
			return decm_apply_img_loading_attrs( $html, $is_lcp );
		}
	}

	$html = get_the_post_thumbnail( $event_id, $size, $attr );
	if ( $html ) {
		// Bare <img> fallback: wrap so overlay markup/CSS still match.
		if ( false === stripos( $html, 'tribe-events-event-image' ) ) {
			$html = '<div class="tribe-events-event-image">' . $html . '</div>';
		}
		return $html;
	}

	return '';
}

/**
 * Featured image URL for an event using the configured image size.
 *
 * @param int                  $event_id Event post ID.
 * @param array<string, mixed> $atts     Module/request attributes.
 * @return string|false
 */
/**
 * Sanitize included_event_ids REST/AJAX parameter (allows spaces around commas).
 *
 * @param mixed $param Raw request value.
 * @return string Comma-separated post IDs without spaces.
 */
function decm_sanitize_included_event_ids_param( $param ) {
	if ( null === $param || '' === $param ) {
		return '';
	}

	if ( is_array( $param ) ) {
		$ids = array();
		foreach ( $param as $id ) {
			$id = (int) $id;
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		return implode( ',', array_values( array_unique( $ids ) ) );
	}

	if ( ! is_string( $param ) ) {
		return '';
	}

	$raw = preg_split( '/\s*,\s*/', trim( $param ) );
	$ids = array();

	foreach ( $raw as $id ) {
		$id = (int) $id;
		if ( $id > 0 ) {
			$ids[] = $id;
		}
	}

	return implode( ',', array_values( array_unique( $ids ) ) );
}

/**
 * REST validator for included_event_ids (before/without sanitize: flexible spacing).
 *
 * @param mixed $param Request value.
 * @return bool
 */
function decm_rest_validate_included_event_ids_or_empty( $param ) {
	if ( null === $param || '' === $param ) {
		return true;
	}

	if ( is_array( $param ) ) {
		foreach ( $param as $id ) {
			if ( ! is_numeric( $id ) || (int) $id <= 0 ) {
				return false;
			}
		}
		return true;
	}

	if ( ! is_string( $param ) ) {
		return false;
	}

	$param = trim( $param );
	if ( '' === $param ) {
		return true;
	}

	return (bool) preg_match( '/^\d+(?:\s*,\s*\d+)*$/', $param );
}

/**
 * Parse comma-separated event post IDs for Events Feed "Specific Events" mode.
 *
 * @param mixed $ids_string Comma-separated post IDs.
 * @return int[] Unique, order-preserved publish tribe_events IDs.
 */
function decm_parse_included_event_ids( $ids_string ) {
	if ( ! is_string( $ids_string ) || '' === trim( $ids_string ) ) {
		return array();
	}

	$raw = preg_split( '/\s*,\s*/', trim( $ids_string ) );
	$ids = array();

	foreach ( $raw as $id ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			continue;
		}

		$post = get_post( $id );
		if ( $post && 'tribe_events' === $post->post_type && 'publish' === $post->post_status ) {
			$ids[] = $id;
		}
	}

	return array_values( array_unique( $ids ) );
}

/**
 * Limit tribe_get_events args to specific event IDs (feed order matches input).
 *
 * @param array<string, mixed> $args  Query args passed by reference.
 * @param array<string, mixed> $atts  Module/request attributes.
 */
function decm_apply_specific_event_ids_to_query_args( array &$args, $atts ) {
	if ( ( $atts['event_selection'] ?? '' ) !== 'specific_events' ) {
		return;
	}

	$specific_ids = decm_parse_included_event_ids( $atts['included_event_ids'] ?? '' );

	if ( ! empty( $specific_ids ) ) {
		$args['post__in'] = $specific_ids;
		$args['orderby']  = 'post__in';
	} else {
		$args['post__in'] = array( 0 );
	}
}

/**
 * Build optional event website button HTML for Events Feed cards.
 *
 * @param array<string, mixed> $event                 Event data array.
 * @param string             $show_website_button    Module toggle (on/off).
 * @param string             $website_button_text    Button label.
 * @param string             $website_link_target    in_same_window|new_tab.
 * @param string             $website_button_make_fullwidth on/off.
 * @param string             $icon_data_attrs               Optional icon data attributes HTML.
 * @param string             $icon_classes                  Optional Divi custom button icon classes.
 * @return string Button anchor HTML or empty string.
 */
function decm_event_display_build_website_button_html( $event, $show_website_button, $website_button_text, $website_link_target, $website_button_make_fullwidth = 'off', $icon_data_attrs = '', $icon_classes = '' ) {
	if ( 'on' !== $show_website_button || empty( $event['event_website'] ) ) {
		return '';
	}

	$url = esc_url( $event['event_website'] );
	if ( '' === $url ) {
		return '';
	}

	$target = ( 'new_tab' === $website_link_target ) ? ' target="_blank" rel="noopener noreferrer"' : '';
	$label  = trim( (string) $website_button_text );
	if ( '' === $label ) {
		$label = __( 'Visit Website', 'decm-divi-event-calendar-module' );
	}

	$classes = 'act-view-website et_pb_button';
	if ( 'on' === $website_button_make_fullwidth ) {
		$classes .= ' act-view-more-fullwidth';
	}
	if ( ! empty( $icon_classes ) ) {
		$classes .= ' ' . trim( $icon_classes );
	}

	return '<a href="' . $url . '" class="' . esc_attr( $classes ) . '"' . $target . $icon_data_attrs . '>' . esc_html( $label ) . '</a>';
}

/**
 * Render More Info and Website buttons inline; each can break to full width independently.
 *
 * @param string $show_more_info                   on/off.
 * @param string $more_info_button_html            Pre-built more info button HTML.
 * @param string $button_align_desktop             More info align toggle (desktop).
 * @param string $button_align_tablet              More info align toggle (tablet).
 * @param string $button_align_phone               More info align toggle (phone).
 * @param string $button_align_bottom_class        More info bottom-align class.
 * @param string $button_make_fullwidth            More info fullwidth on/off.
 * @param string $website_button_html              Pre-built website button HTML.
 * @param string $website_button_align_desktop     Website align toggle (desktop).
 * @param string $website_button_align_tablet      Website align toggle (tablet).
 * @param string $website_button_align_phone       Website align toggle (phone).
 * @param string $website_button_align_bottom_class Website bottom-align class.
 * @param string $website_button_make_fullwidth    Website fullwidth on/off.
 * @return string Markup or empty string.
 */
function decm_event_display_render_event_buttons_group(
	$show_more_info,
	$more_info_button_html,
	$button_align_desktop,
	$button_align_tablet,
	$button_align_phone,
	$button_align_bottom_class,
	$button_make_fullwidth,
	$website_button_html,
	$website_button_align_desktop,
	$website_button_align_tablet,
	$website_button_align_phone,
	$website_button_align_bottom_class,
	$website_button_make_fullwidth
) {
	$include_more_info = ( 'on' === $show_more_info && ! empty( $more_info_button_html ) );
	$include_website   = ! empty( $website_button_html );

	if ( ! $include_more_info && ! $include_website ) {
		return '';
	}

	$outer_align_class = '';
	if (
		( is_string( $button_align_bottom_class ) && '' !== $button_align_bottom_class )
		|| ( is_string( $website_button_align_bottom_class ) && '' !== $website_button_align_bottom_class )
	) {
		$outer_align_class = 'button-align-bottom';
	}

	$more_info_item_class  = 'dec-more-info-button-item';
	$website_item_class    = 'dec-website-button-item';
	if ( 'on' === $button_make_fullwidth ) {
		$more_info_item_class .= ' dec-button-item-fullwidth';
	}
	if ( 'on' === $website_button_make_fullwidth ) {
		$website_item_class .= ' dec-button-item-fullwidth';
	}

	ob_start();
	?>
	<div class="event__show_more_if dec-event-buttons-group <?php echo esc_attr( $outer_align_class ); ?>"
		data-button-align-desktop="<?php echo esc_attr( (string) $button_align_desktop ); ?>"
		data-button-align-tablet="<?php echo esc_attr( (string) $button_align_tablet ); ?>"
		data-button-align-phone="<?php echo esc_attr( (string) $button_align_phone ); ?>"
		data-website-button-align-desktop="<?php echo esc_attr( (string) $website_button_align_desktop ); ?>"
		data-website-button-align-tablet="<?php echo esc_attr( (string) $website_button_align_tablet ); ?>"
		data-website-button-align-phone="<?php echo esc_attr( (string) $website_button_align_phone ); ?>">
		<div class="dec-event-feed-buttons">
			<?php if ( $include_more_info ) : ?>
				<div class="<?php echo esc_attr( $more_info_item_class ); ?>">
					<div class="ecs-showdetail dec-more-info-button et_pb_button_wrapper mb-2<?php echo 'on' === $button_make_fullwidth ? ' dec-button-item-fullwidth' : ''; ?>">
						<?php echo wp_kses_post( $more_info_button_html ); ?>
					</div>
				</div>
			<?php endif; ?>
			<?php if ( $include_website ) : ?>
				<div class="<?php echo esc_attr( $website_item_class ); ?>">
					<div class="ecs-showdetail dec-website-button et_pb_button_wrapper mb-2<?php echo 'on' === $website_button_make_fullwidth ? ' dec-button-item-fullwidth' : ''; ?>">
						<?php echo wp_kses_post( $website_button_html ); ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function decm_get_event_featured_image_url( $event_id, $atts ) {
	$event_id = (int) $event_id;
	if ( $event_id <= 0 ) {
		return false;
	}

	$size = decm_get_event_featured_thumbnail_size( $atts );

	return get_the_post_thumbnail_url( $event_id, $size );
}

/**
 * Post type slugs used by TEC Linked Post Type: Instructors (and common forks).
 *
 * @return string[]
 */
function decm_event_display_get_instructor_post_type_candidates() {
	return array( 'tribe_ext_instructor', 'tribe_instructor', 'instructor' );
}

/**
 * Resolved instructor linked post type, or empty when the extension is not active.
 *
 * @return string
 */
function decm_event_display_get_instructor_post_type() {
	static $resolved = null;

	if ( null !== $resolved ) {
		return $resolved;
	}

	foreach ( decm_event_display_get_instructor_post_type_candidates() as $post_type ) {
		if ( post_type_exists( $post_type ) ) {
			$resolved = $post_type;
			return $resolved;
		}
	}

	$resolved = '';

	return $resolved;
}

/**
 * Whether the Instructors linked post type extension is available.
 *
 * @return bool
 */
function decm_event_display_instructors_available() {
	return (bool) decm_event_display_get_instructor_post_type();
}

/**
 * Event Series post type slug when TEC Series is active.
 *
 * @return string
 */
function decm_event_display_get_series_post_type() {
	return post_type_exists( 'tribe_event_series' ) ? 'tribe_event_series' : '';
}

/**
 * Whether Event Series linked post type is available.
 *
 * @return bool
 */
function decm_event_display_series_available() {
	return (bool) decm_event_display_get_series_post_type();
}

/**
 * Published event series for module settings checkboxes.
 *
 * @return array<int, array{id: int, label: string}>
 */
function decm_event_display_get_series_options() {
	$post_type = decm_event_display_get_series_post_type();

	if ( '' === $post_type ) {
		return array();
	}

	$posts = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);

	$options = array();

	foreach ( $posts as $post ) {
		$options[] = array(
			'id'    => (int) $post->ID,
			'label' => decm_event_display_decode_detail_text( $post->post_title ),
		);
	}

	return $options;
}

/**
 * Event meta key linking events to instructor posts.
 *
 * @param string $post_type Optional instructor post type.
 * @return string
 */
function decm_event_display_get_instructor_meta_key( $post_type = '' ) {
	if ( '' === $post_type ) {
		$post_type = decm_event_display_get_instructor_post_type();
	}

	if ( '' === $post_type ) {
		return '';
	}

	if ( function_exists( 'tribe' ) ) {
		try {
			$linked = tribe( 'events.linked-posts' );
			if ( $linked && method_exists( $linked, 'get_meta_key' ) ) {
				return $linked->get_meta_key( $post_type );
			}
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}
	}

	return '_tribe_linked_post_' . $post_type;
}

/**
 * Instructor post IDs linked to an event.
 *
 * @param int $event_id Event post ID.
 * @return int[]
 */
function decm_event_display_get_event_instructor_ids( $event_id ) {
	$event_id = (int) $event_id;

	if ( $event_id <= 0 ) {
		return array();
	}

	$post_type = decm_event_display_get_instructor_post_type();

	if ( '' === $post_type ) {
		return array();
	}

	if ( function_exists( 'tribe_get_linked_posts_by_post_type' ) ) {
		$posts = tribe_get_linked_posts_by_post_type( $event_id, $post_type );
		if ( ! empty( $posts ) && is_array( $posts ) ) {
			return array_values( array_unique( array_map( 'intval', wp_list_pluck( $posts, 'ID' ) ) ) );
		}
	}

	if ( function_exists( 'tribe' ) ) {
		try {
			$linked = tribe( 'events.linked-posts' );
			if ( $linked && method_exists( $linked, 'find_linked_post_ids' ) ) {
				$ids = $linked->find_linked_post_ids( $event_id, $post_type );
				if ( ! empty( $ids ) ) {
					return array_values( array_unique( array_map( 'intval', (array) $ids ) ) );
				}
			}
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}
	}

	$meta_key = decm_event_display_get_instructor_meta_key( $post_type );

	if ( '' === $meta_key ) {
		return array();
	}

	$raw = get_post_meta( $event_id, $meta_key, false );

	if ( empty( $raw ) ) {
		$single = get_post_meta( $event_id, $meta_key, true );
		if ( ! empty( $single ) ) {
			$raw = is_array( $single ) ? $single : array( $single );
		}
	}

	$ids = array();

	foreach ( (array) $raw as $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $id ) {
				$id = (int) $id;
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
			continue;
		}

		$id = (int) $value;
		if ( $id > 0 ) {
			$ids[] = $id;
		}
	}

	return array_values( array_unique( $ids ) );
}

/**
 * Instructor name/url data for an event.
 *
 * @param int $event_id Event post ID.
 * @return array<int, array{id: int, name: string, url: string}>
 */
function decm_event_display_get_event_instructors( $event_id ) {
	$instructors = array();

	foreach ( decm_event_display_get_event_instructor_ids( $event_id ) as $instructor_id ) {
		$title = get_the_title( $instructor_id );
		if ( '' === $title ) {
			continue;
		}

		$instructors[] = array(
			'id'   => $instructor_id,
			'name' => decm_event_display_decode_detail_text( $title ),
			'url'  => get_permalink( $instructor_id ),
		);
	}

	return $instructors;
}

/**
 * Published instructors for module settings checkboxes.
 *
 * @return array<int, array{id: int, label: string}>
 */
function decm_event_display_get_instructor_options() {
	$post_type = decm_event_display_get_instructor_post_type();

	if ( '' === $post_type ) {
		return array();
	}

	$posts = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);

	$options = array();

	foreach ( $posts as $post ) {
		$options[] = array(
			'id'    => (int) $post->ID,
			'label' => decm_event_display_decode_detail_text( $post->post_title ),
		);
	}

	return $options;
}

/**
 * Apply Dynamic Events / Related Events query constraints.
 *
 * @param array<string, mixed> $args WP_Query / tribe_get_events args (by reference).
 * @param array<string, mixed> $atts Module request attributes.
 */
function decm_event_display_apply_dynamic_event_selection_args( array &$args, array $atts ) {
	$post_id_e = get_queried_object_id();
	$post_d    = get_post( $post_id_e );
	$event_id  = 0;

	if ( $post_d instanceof WP_Post ) {
		$event_id = ! empty( $post_d->post_parent ) ? (int) $post_d->post_parent : (int) $post_d->ID;
		if ( 'tribe_events' === $post_d->post_type ) {
			$event_id = (int) $post_d->ID;
		}
	}

	if (
		empty( $atts['event_selection'] )
		|| (
			$atts['event_selection'] !== 'use_current_loop'
			&& ! (
				$atts['event_selection'] === 'related_event'
				&& ! empty( $event_id )
				&& ! empty( $atts['related_event_checkbox'] )
			)
		)
	) {
		return;
	}

	$related_checkbox = $atts['related_event_checkbox'] ?? '';

	if ( $related_checkbox === 'same_venue' || $atts['event_selection'] === 'use_current_loop' ) {
		$venue_id = '';

		if ( is_singular( 'tribe_venue' ) || get_post_type() === 'tribe_venue' ) {
			$queried_object = get_queried_object();
			if ( $queried_object && isset( $queried_object->ID ) ) {
				$venue_id = $queried_object->ID;
			}
		} elseif ( $event_id ) {
			$venue_id = get_post_meta( $event_id, '_EventVenueID', true );
		}

		if ( ! empty( $venue_id ) ) {
			$args['meta_query'][] = array(
				'key'     => '_EventVenueID',
				'value'   => $venue_id,
				'compare' => '=',
			);
		}
	}

	if ( $related_checkbox === 'same_org' || $atts['event_selection'] === 'use_current_loop' ) {
		$org_id = '';

		if ( is_singular( 'tribe_organizer' ) || get_post_type() === 'tribe_organizer' ) {
			$queried_object = get_queried_object();
			if ( $queried_object && isset( $queried_object->ID ) ) {
				$org_id = $queried_object->ID;
			}
		} elseif ( $event_id ) {
			$org_id = get_post_meta( $event_id, '_EventOrganizerID', true );
		}

		if ( ! empty( $org_id ) ) {
			$args['meta_query'][] = array(
				'key'     => '_EventOrganizerID',
				'value'   => $org_id,
				'compare' => '=',
			);
		}
	}

	if (
		decm_event_display_instructors_available()
		&& ( $related_checkbox === 'same_instructor' || $atts['event_selection'] === 'use_current_loop' )
	) {
		$instructor_pt         = decm_event_display_get_instructor_post_type();
		$instructor_filter_ids = array();
		$instructor_meta_key   = decm_event_display_get_instructor_meta_key();

		if ( $instructor_pt && ( is_singular( $instructor_pt ) || get_post_type() === $instructor_pt ) ) {
			$queried_object = get_queried_object();
			if ( $queried_object && isset( $queried_object->ID ) ) {
				$instructor_filter_ids[] = (int) $queried_object->ID;
			}
		} elseif ( $event_id ) {
			$instructor_filter_ids = decm_event_display_get_event_instructor_ids( $event_id );
		}

		if ( ! empty( $instructor_filter_ids ) && ! empty( $instructor_meta_key ) ) {
			$args['meta_query'][] = array(
				'key'     => $instructor_meta_key,
				'value'   => array_values( array_unique( array_map( 'intval', $instructor_filter_ids ) ) ),
				'compare' => 'IN',
				'type'    => 'NUMERIC',
			);
		}
	}

	if ( $related_checkbox === 'same_tag' || $atts['event_selection'] === 'use_current_loop' ) {
		if ( is_tag() ) {
			$tag    = get_queried_object();
			$tag_id = $tag->term_id;
			$tags   = array( get_term( $tag_id, 'post_tag' ) );
		} else {
			$tags = get_the_terms( $event_id, 'post_tag' );
		}

		if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) {
			$tag_ids = array_map(
				static function ( $tag ) {
					return $tag->term_id;
				},
				$tags
			);

			$args['tax_query'][] = array(
				'taxonomy' => 'post_tag',
				'field'    => 'term_id',
				'terms'    => $tag_ids,
				'operator' => 'IN',
			);
		}
	}

	if ( $related_checkbox === 'same_cate' || $atts['event_selection'] === 'use_current_loop' ) {
		$cat_ids = array();

		if ( is_tax( 'tribe_events_cat' ) ) {
			$queried_object = get_queried_object();
			if ( $queried_object && isset( $queried_object->term_id ) ) {
				$cat_ids[] = $queried_object->term_id;
			}
		} else {
			$categories = get_the_terms( $event_id, 'tribe_events_cat' );
			if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
				$cat_ids = array_map(
					static function ( $cat ) {
						return $cat->term_id;
					},
					$categories
				);
			}
		}

		if ( ! empty( $cat_ids ) ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'tribe_events_cat',
				'field'    => 'term_id',
				'terms'    => $cat_ids,
				'operator' => 'IN',
			);
		}
	}

	if ( ! empty( $args['tax_query'] ) && count( $args['tax_query'] ) > 1 ) {
		$args['tax_query']['relation'] = 'AND';
	}
}

/**
 * D4 default space between events: margin-bottom 2em on each event card.
 */
function decm_event_display_get_default_event_margin_bottom() {
	return '2em';
}

/**
 * True when eventStyle has no custom margin on any side/breakpoint.
 *
 * @param array  $attrs     Module attrs.
 * @param string $attr_name Attribute key (eventStyle).
 * @return bool
 */
function decm_event_display_event_margin_is_empty( $attrs, $attr_name = 'eventStyle' ) {
	if ( empty( $attrs[ $attr_name ]['decoration']['spacing'] ) ) {
		return true;
	}

	$spacing = $attrs[ $attr_name ]['decoration']['spacing'];

	foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
		if ( empty( $spacing[ $breakpoint ]['value']['margin'] ) ) {
			continue;
		}

		$margin = $spacing[ $breakpoint ]['value']['margin'];

		if ( is_string( $margin ) ) {
			$trimmed = trim( $margin );
			if ( '' !== $trimmed && '|||' !== $trimmed ) {
				return false;
			}
			continue;
		}

		if ( is_array( $margin ) ) {
			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
				if ( ! empty( $margin[ $side ] ) ) {
					return false;
				}
			}
		}
	}

	return true;
}

/**
 * D4 details_padding_overlay default (cover layout).
 *
 * @return string
 */
function decm_event_display_get_default_cover_details_padding() {
	return '32px 28px';
}

/**
 * Default callout box bottom spacing for cover layout.
 *
 * @return string
 */
function decm_event_display_get_default_cover_callout_margin_bottom() {
	return '14px';
}

/**
 * Default vertical spacing between stacked event detail items.
 *
 * @return string
 */
function decm_event_display_get_default_details_item_spacing() {
	return '6px';
}

/**
 * Comma-separated selectors for stacked detail item rows.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_display_get_details_item_row_selectors( $order_class ) {
	$rows = array(
		'event__date',
		'event__time',
		'event__venue',
		'event__location',
		'event__organizer',
		'event__instructor',
		'event__category',
		'event__tag',
		'event__ticket',
		'event__rsvp',
		'event__price',
		'event__website',
		'event__additional_field',
	);

	$selectors = array();
	foreach ( $rows as $row ) {
		$selectors[] = "{$order_class} .decm-show-detail-center > .{$row}";
	}

	return implode( ', ', $selectors );
}

/**
 * True when detail item spacing is unset on all breakpoints.
 *
 * @param array  $attrs     Module attrs.
 * @param string $attr_name Attribute key.
 * @return bool
 */
function decm_event_display_details_item_spacing_is_empty( $attrs, $attr_name = 'details_item_spacing' ) {
	if ( empty( $attrs[ $attr_name ]['innerContent'] ) ) {
		return true;
	}

	foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
		$value = $attrs[ $attr_name ]['innerContent'][ $breakpoint ]['value'] ?? '';
		if ( ! empty( $value ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Default inner padding for list layout event cards.
 *
 * @return string
 */
function decm_event_display_get_default_list_event_padding() {
	return '20px';
}

/**
 * D4 callout_margin default bottom offset.
 *
 * @return string
 */
function decm_event_display_get_default_callout_margin_bottom() {
	return '10px';
}

/**
 * True when the given style attr has no custom padding on any side/breakpoint.
 *
 * @param array  $attrs     Module attrs.
 * @param string $attr_name Attribute key.
 * @return bool
 */
function decm_event_display_spacing_padding_is_empty( $attrs, $attr_name ) {
	if ( empty( $attrs[ $attr_name ]['decoration']['spacing'] ) ) {
		return true;
	}

	$spacing = $attrs[ $attr_name ]['decoration']['spacing'];

	foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
		if ( empty( $spacing[ $breakpoint ]['value']['padding'] ) ) {
			continue;
		}

		$padding = $spacing[ $breakpoint ]['value']['padding'];

		if ( is_string( $padding ) ) {
			$trimmed = trim( $padding );
			if ( '' !== $trimmed && '|||' !== $trimmed ) {
				return false;
			}
			continue;
		}

		if ( is_array( $padding ) ) {
			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
				if ( ! empty( $padding[ $side ] ) ) {
					return false;
				}
			}
		}
	}

	return true;
}

/**
 * Stable settings key for a TEC additional field meta name.
 *
 * @param string $name TEC field meta name (e.g. _ecp_custom_1).
 * @return string
 */
function decm_additional_field_settings_key( $name ) {
	$key = sanitize_key( (string) $name );
	return ltrim( $key, '_' );
}

/**
 * Get configured TEC Pro additional field definitions (site-wide).
 *
 * @return array{available: bool, fields: array<int, array{name: string, key: string, label: string, slug: string, type: string}>}
 */
function decm_get_additional_field_definitions() {
	$custom_defs = array();

	if ( function_exists( 'tribe_get_option' ) ) {
		$option_defs = tribe_get_option( 'custom-fields', false );
		if ( is_array( $option_defs ) && ! empty( $option_defs ) ) {
			$custom_defs = $option_defs;
		}
	}

	// Fallback when tribe_get_option() is empty (caching, early bootstrap, or option shape changes).
	if ( empty( $custom_defs ) ) {
		$tribe_options = get_option( 'tribe_events_calendar_options', array() );
		if ( is_array( $tribe_options ) && ! empty( $tribe_options['custom-fields'] ) && is_array( $tribe_options['custom-fields'] ) ) {
			$custom_defs = $tribe_options['custom-fields'];
		}
	}

	$fields = array();
	foreach ( $custom_defs as $def ) {
		if ( ! is_array( $def ) ) {
			continue;
		}

		$name  = '';
		$label = '';

		if ( ! empty( $def['name'] ) ) {
			$name = (string) $def['name'];
		} elseif ( ! empty( $def['id'] ) ) {
			$name = (string) $def['id'];
		}

		if ( ! empty( $def['label'] ) ) {
			$label = (string) $def['label'];
		} elseif ( ! empty( $def['title'] ) ) {
			$label = (string) $def['title'];
		}

		if ( '' === $label ) {
			continue;
		}

		$key = $name ? decm_additional_field_settings_key( $name ) : sanitize_title( $label );

		$fields[] = array(
			'name'  => $name,
			'key'   => $key,
			'label' => $label,
			'slug'  => sanitize_title( $label ),
			'type'  => isset( $def['type'] ) ? (string) $def['type'] : 'text',
		);
	}

	// Last resort: infer labels from events that already have additional field values.
	if ( empty( $fields ) && function_exists( 'tribe_get_events' ) && function_exists( 'tribe_get_custom_fields' ) ) {
		$sample_events = tribe_get_events(
			array(
				'posts_per_page' => 10,
				'eventDisplay'   => 'custom',
				'orderby'        => 'event_date',
				'order'          => 'DESC',
			)
		);

		$seen_labels = array();
		foreach ( $sample_events as $event ) {
			if ( empty( $event->ID ) ) {
				continue;
			}

			$raw_fields = tribe_get_custom_fields( $event->ID );
			if ( empty( $raw_fields ) || ! is_array( $raw_fields ) ) {
				continue;
			}

			foreach ( array_keys( $raw_fields ) as $field_label ) {
				if ( ! is_string( $field_label ) || '' === $field_label || isset( $seen_labels[ $field_label ] ) ) {
					continue;
				}

				$seen_labels[ $field_label ] = true;
				$fields[]                    = array(
					'name'  => '',
					'key'   => sanitize_title( $field_label ),
					'label' => $field_label,
					'slug'  => sanitize_title( $field_label ),
					'type'  => 'text',
				);
			}
		}
	}

	return array(
		'available' => ! empty( $fields ),
		'fields'    => $fields,
	);
}

/**
 * Collect per-field label/icon overrides from module attrs.
 *
 * @param array<string, mixed> $attrs Module attributes.
 * @return array<string, array{label?: string, icon?: array<string, mixed>}>
 */
function decm_collect_additional_field_display_settings( $attrs ) {
	$settings = array();
	if ( ! is_array( $attrs ) ) {
		return $settings;
	}

	foreach ( $attrs as $attr_name => $attr_value ) {
		if ( ! is_string( $attr_name ) || ! is_array( $attr_value ) ) {
			continue;
		}

		if ( preg_match( '/^af_label_(.+)$/', $attr_name, $matches ) ) {
			$key   = $matches[1];
			$label = $attr_value['innerContent']['desktop']['value'] ?? '';
			if ( is_string( $label ) && '' !== $label ) {
				if ( ! isset( $settings[ $key ] ) ) {
					$settings[ $key ] = array();
				}
				$settings[ $key ]['label'] = $label;
			}
			continue;
		}

		if ( preg_match( '/^af_icon_(.+)$/', $attr_name, $matches ) ) {
			$key  = $matches[1];
			$icon = $attr_value['innerContent']['desktop']['value'] ?? null;
			if ( is_array( $icon ) && ! empty( $icon ) ) {
				if ( ! isset( $settings[ $key ] ) ) {
					$settings[ $key ] = array();
				}
				$settings[ $key ]['icon'] = $icon;
			}
		}
	}

	return $settings;
}

/**
 * Get Events Calendar Pro Additional Fields for an event.
 *
 * Requires `tribe_get_custom_fields()` from Events Calendar Pro.
 *
 * @param int $event_id Event post ID.
 * @return array<int, array{label: string, slug: string, key: string, name: string, value: string, html: string, type: string}>
 */
function decm_get_event_additional_fields( $event_id ) {
	$event_id = absint( $event_id );
	if ( ! $event_id || ! function_exists( 'tribe_get_custom_fields' ) ) {
		return array();
	}

	$raw_fields = tribe_get_custom_fields( $event_id );
	if ( empty( $raw_fields ) || ! is_array( $raw_fields ) ) {
		return array();
	}

	$field_types  = array();
	$field_names  = array();
	$custom_defs  = function_exists( 'tribe_get_option' ) ? tribe_get_option( 'custom-fields', false ) : false;
	if ( is_array( $custom_defs ) ) {
		foreach ( $custom_defs as $def ) {
			if ( ! empty( $def['label'] ) ) {
				$field_types[ $def['label'] ] = isset( $def['type'] ) ? (string) $def['type'] : 'text';
				if ( ! empty( $def['name'] ) ) {
					$field_names[ $def['label'] ] = (string) $def['name'];
				}
			}
		}
	}

	$fields = array();
	foreach ( $raw_fields as $label => $value ) {
		if ( ! is_string( $label ) || '' === $label ) {
			continue;
		}

		$type = $field_types[ $label ] ?? 'text';
		$name = $field_names[ $label ] ?? '';
		$key  = $name ? decm_additional_field_settings_key( $name ) : sanitize_title( $label );
		$slug = sanitize_title( $label );
		$text = is_string( $value ) ? $value : (string) $value;

		if ( 'url' === $type ) {
			$fields[] = array(
				'label' => $label,
				'name'  => $name,
				'key'   => $key,
				'slug'  => $slug,
				'value' => wp_strip_all_tags( $text ),
				'html'  => wp_kses_post( $text ),
				'type'  => 'url',
			);
		} else {
			$fields[] = array(
				'label' => $label,
				'name'  => $name,
				'key'   => $key,
				'slug'  => $slug,
				'value' => $text,
				'html'  => esc_html( $text ),
				'type'  => $type,
			);
		}
	}

	return apply_filters( 'decm_event_additional_fields', $fields, $event_id );
}

/**
 * Whether an icon picker value should use the Font Awesome font.
 *
 * @param mixed $icon Icon picker value.
 * @return bool
 */
function decm_icon_is_font_awesome( $icon ) {
	if ( ! is_array( $icon ) ) {
		return false;
	}

	$type   = isset( $icon['type'] ) ? strtolower( (string) $icon['type'] ) : '';
	$weight = isset( $icon['weight'] ) ? (string) $icon['weight'] : '';

	if ( in_array( $type, array( 'fa', 'fontawesome', 'font-awesome' ), true ) ) {
		return true;
	}

	if ( class_exists( '\ET\Builder\Packages\IconLibrary\IconFont\Utils' ) && method_exists( '\ET\Builder\Packages\IconLibrary\IconFont\Utils', 'is_fa_icon' ) ) {
		return (bool) \ET\Builder\Packages\IconLibrary\IconFont\Utils::is_fa_icon( $icon );
	}

	return '900' === $weight && ! in_array( $type, array( 'divi', 'et' ), true );
}

/**
 * Repair mangled icon unicode strings before decode/render.
 *
 * Saved attrs sometimes store `u0026#x27;` instead of `&#x27;` when JSON hex-escaping
 * for `&` loses its backslash. ETmodules then draws every character as a separate glyph.
 *
 * @param string $unicode Raw unicode field from the icon picker.
 * @return string
 */
function decm_normalize_icon_unicode_string( $unicode ) {
	$unicode = is_string( $unicode ) ? $unicode : '';
	if ( '' === $unicode ) {
		return '';
	}

	// \u0026 / u0026 → & ; \u0027 / u0027 → '
	$unicode = str_replace( array( '\\u0026', 'u0026', '\\U0026', 'U0026' ), '&', $unicode );
	$unicode = str_replace( array( '\\u0027', 'u0027', '\\U0027', 'U0027' ), "'", $unicode );

	// Short Divi codes: ue08a / e08a → &#xe08a;
	if ( preg_match( '/^u?([eE][0-9a-fA-F]{3,4})$/', $unicode, $matches ) ) {
		return '&#x' . strtolower( $matches[1] ) . ';';
	}

	return $unicode;
}

/**
 * Decode an icon picker value to a renderable glyph.
 *
 * @param mixed $icon Icon picker value.
 * @return string
 */
function decm_process_additional_field_icon_char( $icon ) {
	if ( is_string( $icon ) ) {
		$decoded = json_decode( $icon, true );
		if ( is_array( $decoded ) ) {
			$icon = $decoded;
		}
	}

	if ( ! is_array( $icon ) ) {
		return '';
	}

	if ( ! empty( $icon['unicode'] ) && is_string( $icon['unicode'] ) ) {
		$icon['unicode'] = decm_normalize_icon_unicode_string( $icon['unicode'] );
	}

	$char = '';
	if ( class_exists( '\ET\Builder\Packages\IconLibrary\IconFont\Utils' ) ) {
		$processed = \ET\Builder\Packages\IconLibrary\IconFont\Utils::process_font_icon( $icon );
		if ( is_string( $processed ) && '' !== $processed ) {
			$char = $processed;
		}
	}

	if ( '' === $char && ! empty( $icon['unicode'] ) && is_string( $icon['unicode'] ) ) {
		$char = html_entity_decode( $icon['unicode'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	// Still looks like the mangled literal — never paint it as ETmodules text.
	if ( is_string( $char ) && preg_match( '/u0026|#x[0-9a-f]+;?/i', $char ) && false === strpos( $char, '&#' ) ) {
		$repaired = html_entity_decode( decm_normalize_icon_unicode_string( $char ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( is_string( $repaired ) && '' !== $repaired ) {
			$char = $repaired;
		}
	}

	return is_string( $char ) ? $char : '';
}

/**
 * Font family, weight, and CSS class for a Divi icon picker value.
 *
 * Divi Font Awesome uses weight 900 for solid and 400 for regular/brands.
 * Forcing 900 on every FA icon makes regular and brand glyphs render as empty squares.
 *
 * @param mixed $icon Icon picker value.
 * @return array{family: string, weight: string, class: string}
 */
function decm_get_icon_font_style( $icon ) {
	$is_fa  = decm_icon_is_font_awesome( $icon );
	$weight = '400';

	if ( is_array( $icon ) && isset( $icon['weight'] ) && is_numeric( $icon['weight'] ) ) {
		$parsed = (string) absint( $icon['weight'] );
		if ( in_array( $parsed, array( '400', '900' ), true ) ) {
			$weight = $parsed;
		}
	} elseif ( $is_fa ) {
		$weight = '900';
	}

	return array(
		'family' => $is_fa ? 'FontAwesome' : 'ETmodules',
		'weight' => $weight,
		'class'  => $is_fa ? 'decm-af-icon-font-fa' : 'decm-af-icon-font-et',
	);
}

/**
 * HTML span for a custom additional-field icon.
 *
 * @param mixed  $icon        Icon picker value.
 * @param string $extra_class Extra CSS classes.
 * @return string
 */
function decm_render_additional_field_icon_html( $icon, $extra_class = '' ) {
	$icon_char = decm_process_additional_field_icon_char( $icon );
	if ( '' === $icon_char ) {
		return '';
	}

	$style       = decm_get_icon_font_style( $icon );
	$extra_class = is_string( $extra_class ) ? trim( $extra_class ) : '';
	$classes     = trim( 'decm-additional-field-custom-icon ' . $style['class'] . ' ' . $extra_class );

	return '<span class="' . esc_attr( $classes ) . '" style="font-family:' . esc_attr( $style['family'] ) . ';font-weight:' . esc_attr( $style['weight'] ) . ';" aria-hidden="true">' . esc_html( $icon_char ) . '</span>';
}

/**
 * Render TEC Pro Additional Fields in Events Feed detail markup.
 *
 * @param array<int, array{label: string, slug: string, value: string, html: string, type: string}> $additional_fields Fields from decm_get_event_additional_fields().
 * @param array<string, mixed>                                                                      $args            Rendering options.
 * @return string HTML fragment.
 */
function decm_render_event_additional_fields( $additional_fields, $args = array() ) {
	$defaults = array(
		'stack_event_d'     => 'on',
		'stack_label_icon'  => 'off',
		'show_label_icon'   => 'none',
		'show_colon_label'  => 'off',
		'display_settings'  => array(),
	);
	$args = wp_parse_args( $args, $defaults );

	if ( empty( $additional_fields ) || ! is_array( $additional_fields ) ) {
		return '';
	}

	$display_settings = is_array( $args['display_settings'] ) ? $args['display_settings'] : array();
	$show_icons       = in_array( $args['show_label_icon'], array( 'icon', 'label_icon' ), true );
	$html             = '';

	foreach ( $additional_fields as $field ) {
		if ( empty( $field['label'] ) ) {
			continue;
		}

		$display = isset( $field['html'] ) ? (string) $field['html'] : '';
		if ( '' === $display && isset( $field['value'] ) ) {
			$display = esc_html( (string) $field['value'] );
		}
		if ( '' === $display && '0' !== ( $field['value'] ?? null ) ) {
			continue;
		}

		$slug    = ! empty( $field['slug'] ) ? $field['slug'] : sanitize_title( $field['label'] );
		$key     = ! empty( $field['key'] ) ? $field['key'] : $slug;
		$setting = $display_settings[ $key ] ?? array();
		$label   = ! empty( $setting['label'] ) ? (string) $setting['label'] : $field['label'];

		$custom_icon_html = '';
		$has_custom_icon  = false;
		if ( $show_icons && ! empty( $setting['icon'] ) && is_array( $setting['icon'] ) ) {
			$custom_icon_html = decm_render_additional_field_icon_html( $setting['icon'] );
			$has_custom_icon  = '' !== $custom_icon_html;
		}

		$default_icon_class = ( $show_icons && ! $has_custom_icon ) ? ' event-additional-field-decm-icon' : '';
		$custom_icon_class  = $has_custom_icon ? ' has-custom-icon' : '';

		if ( 'off' === $args['stack_event_d'] ) {
			$html .= '<span class="event__additional_field_value event__additional_field_value--' . esc_attr( $slug ) . '">' . $display . '</span>';
			continue;
		}

		$html .= '<div class="event__additional_field event__additional_field--' . esc_attr( $slug );
		$html .= ( 'on' === $args['stack_label_icon'] ? ' stacked' : '' );
		$html .= ' ' . esc_attr( $args['show_label_icon'] ) . $default_icon_class . $custom_icon_class . '">';
		if ( $custom_icon_html ) {
			$html .= $custom_icon_html;
		}
		if ( in_array( $args['show_label_icon'], array( 'label', 'label_icon' ), true ) ) {
			$html .= '<span class="event__additional_field_label ecs-detail-label">';
			$html .= esc_html( $label );
			$html .= ( 'on' === $args['show_colon_label'] ? ':' : '' );
			$html .= '</span>';
		}
		$html .= '<span class="event__additional_field_value event__additional_field_value--' . esc_attr( $slug ) . '"> ' . $display . '</span>';
		$html .= '</div>';
	}

	return $html;
}

/**
 * Render TEC Pro Additional Fields as Event Calendar tooltip rows.
 *
 * Calendar tooltips use label/value rows (Date, Venue, Website) rather than
 * Events Feed `.event__additional_field` markup, whose ::before icon CSS
 * hides labels and values in the tooltip.
 *
 * @param array<int, array{label: string, slug: string, value: string, html: string, type: string}> $additional_fields Fields from decm_get_event_additional_fields().
 * @param array<string, mixed>                                                                      $args            Rendering options from decm_additional_fields_render_args_from_module_atts().
 * @return string HTML fragment.
 */
function decm_render_calendar_tooltip_additional_fields( $additional_fields, $args = array() ) {
	$defaults = array(
		'stack_label_icon' => 'off',
		'show_label_icon'  => 'none',
		'show_colon_label' => 'off',
		'display_settings' => array(),
	);
	$args = wp_parse_args( $args, $defaults );

	if ( empty( $additional_fields ) || ! is_array( $additional_fields ) ) {
		return '';
	}

	$display_settings = is_array( $args['display_settings'] ) ? $args['display_settings'] : array();
	$show_icons       = in_array( $args['show_label_icon'], array( 'icon', 'label_icon' ), true );
	$show_labels      = in_array( $args['show_label_icon'], array( 'label', 'label_icon' ), true );
	$colon            = ( 'on' === $args['show_colon_label'] ) ? ':' : '';
	$stacked_class    = ( 'on' === $args['stack_label_icon'] ) ? ' stacked' : '';
	$html             = '';

	foreach ( $additional_fields as $field ) {
		if ( empty( $field['label'] ) ) {
			continue;
		}

		$display = isset( $field['html'] ) ? (string) $field['html'] : '';
		if ( '' === $display && isset( $field['value'] ) ) {
			$display = esc_html( (string) $field['value'] );
		}
		if ( '' === $display && '0' !== ( $field['value'] ?? null ) ) {
			continue;
		}

		$slug    = ! empty( $field['slug'] ) ? $field['slug'] : sanitize_title( $field['label'] );
		$key     = ! empty( $field['key'] ) ? $field['key'] : $slug;
		$setting = $display_settings[ $key ] ?? array();
		$label   = ! empty( $setting['label'] ) ? (string) $setting['label'] : $field['label'];

		$icon_html = '';
		if ( $show_icons ) {
			if ( ! empty( $setting['icon'] ) && is_array( $setting['icon'] ) ) {
				$icon_html = decm_render_additional_field_icon_html( $setting['icon'], 'ecs-icon' );
			}
			if ( '' === $icon_html ) {
				$icon_html = '<span class="ecs-icon event-additional-field-decm-icon"></span>';
			}
		}

		$label_html = '';
		if ( $show_labels ) {
			$label_html = '<span class="decm-detail-label-calendar">' . esc_html( $label ) . $colon . ' </span>';
		}

		$html .= '<div class="event_additional_field_style' . $stacked_class . '">';
		$html .= $icon_html . $label_html . '<span>' . $display . '</span>';
		$html .= '</div>';
	}

	return $html;
}

/**
 * Whether Additional Fields should render for a module.
 *
 * Accepts a Divi attr tree, a string toggle ('on'/'off'/'true'), or null.
 *
 * @param mixed  $value   Attr tree or string toggle.
 * @param string $default Fallback when the value is missing ('on' or 'off').
 * @return bool
 */
function decm_is_additional_fields_enabled( $value, $default = 'off' ) {
	if ( is_array( $value ) ) {
		if ( isset( $value['innerContent']['desktop']['value'] ) ) {
			$value = $value['innerContent']['desktop']['value'];
		} elseif ( isset( $value['innerContent']['value'] ) ) {
			$value = $value['innerContent']['value'];
		} else {
			$value = $default;
		}
	}

	if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
		$value = $default;
	}

	$value = (string) $value;
	if ( '' === $value ) {
		$value = $default;
	}

	return in_array( $value, array( 'on', 'true', '1' ), true );
}

/**
 * Sanitize a Divi icon-picker value used for additional-field icons.
 *
 * Whitelists known keys and sanitizes string values.
 *
 * @param mixed $icon Icon picker value.
 * @return array<string, string>
 */
function decm_sanitize_additional_field_icon( $icon ) {
	if ( ! is_array( $icon ) ) {
		return array();
	}

	$clean = array();

	if ( isset( $icon['unicode'] ) && is_scalar( $icon['unicode'] ) ) {
		$clean['unicode'] = sanitize_text_field( (string) $icon['unicode'] );
	}

	if ( isset( $icon['type'] ) && is_scalar( $icon['type'] ) ) {
		$type = sanitize_key( (string) $icon['type'] );
		if ( '' !== $type ) {
			$clean['type'] = $type;
		}
	}

	if ( isset( $icon['weight'] ) && is_scalar( $icon['weight'] ) && is_numeric( $icon['weight'] ) ) {
		$weight = (string) absint( $icon['weight'] );
		if ( in_array( $weight, array( '400', '900' ), true ) ) {
			$clean['weight'] = $weight;
		}
	}

	return $clean;
}

/**
 * Sanitize a decoded additional-field display settings map.
 *
 * @param mixed $settings Decoded settings (field key => label/icon overrides).
 * @return array<string, array{label?: string, icon?: array<string, string>}>
 */
function decm_sanitize_additional_field_settings_array( $settings ) {
	if ( ! is_array( $settings ) ) {
		return array();
	}

	$clean = array();

	foreach ( $settings as $key => $setting ) {
		if ( ! is_string( $key ) || ! is_array( $setting ) ) {
			continue;
		}

		$safe_key = sanitize_key( $key );
		if ( '' === $safe_key ) {
			continue;
		}

		$entry = array();

		if ( isset( $setting['label'] ) && is_scalar( $setting['label'] ) ) {
			$label = sanitize_text_field( (string) $setting['label'] );
			if ( '' !== $label ) {
				$entry['label'] = $label;
			}
		}

		if ( isset( $setting['icon'] ) && is_array( $setting['icon'] ) ) {
			$icon = decm_sanitize_additional_field_icon( $setting['icon'] );
			if ( ! empty( $icon['unicode'] ) ) {
				$entry['icon'] = $icon;
			}
		} elseif ( isset( $setting['unicode'] ) ) {
			// Compact AJAX shape: { label, unicode, type, weight }.
			$icon = decm_sanitize_additional_field_icon( $setting );
			if ( ! empty( $icon['unicode'] ) ) {
				$entry['icon'] = $icon;
			}
		}

		if ( ! empty( $entry ) ) {
			$clean[ $safe_key ] = $entry;
		}
	}

	return $clean;
}

/**
 * Parse additional-field display settings from a JSON string or array.
 *
 * Validates structure and sanitizes labels/icons. Used for public AJAX input.
 *
 * @param mixed $raw JSON string, array, or empty.
 * @return array<string, array{label?: string, icon?: array<string, string>}>
 */
function decm_parse_additional_field_settings_param( $raw ) {
	if ( is_array( $raw ) ) {
		return decm_sanitize_additional_field_settings_array( $raw );
	}

	if ( ! is_string( $raw ) || '' === $raw ) {
		return array();
	}

	$decoded = json_decode( wp_unslash( $raw ), true );
	if ( ! is_array( $decoded ) ) {
		return array();
	}

	return decm_sanitize_additional_field_settings_array( $decoded );
}

/**
 * Map page/carousel/calendar atts onto decm_render_event_additional_fields() args.
 *
 * @param array<string, mixed> $atts              Module atts (mixed on/off and true/false).
 * @param mixed                $display_settings  Per-field label/icon overrides.
 * @return array<string, mixed>
 */
function decm_additional_fields_render_args_from_module_atts( $atts, $display_settings = array() ) {
	$atts = is_array( $atts ) ? $atts : array();

	$stack = $atts['show_data_one_line'] ?? $atts['stack_event_d'] ?? 'on';
	$stack = in_array( (string) $stack, array( 'true', 'on', '1' ), true ) ? 'on' : 'off';

	$stack_label = $atts['stack_label_icon'] ?? $atts['stack_lable_icon'] ?? 'off';
	$stack_label = in_array( (string) $stack_label, array( 'true', 'on', '1' ), true ) ? 'on' : 'off';

	$show_colon = $atts['show_colon_label'] ?? $atts['show_colon_lable'] ?? $atts['show_colon'] ?? 'off';
	if ( ':' === $show_colon ) {
		$show_colon = 'on';
	} else {
		$show_colon = in_array( (string) $show_colon, array( 'true', 'on', '1' ), true ) ? 'on' : 'off';
	}

	$show_label_icon = $atts['show_icon_label'] ?? $atts['show_label_icon'] ?? 'none';
	if ( '' === (string) $show_label_icon ) {
		$show_label_icon = 'none';
	}

	if ( is_string( $display_settings ) ) {
		$display_settings = decm_parse_additional_field_settings_param( $display_settings );
	}
	if ( ! is_array( $display_settings ) ) {
		$display_settings = array();
	}

	return array(
		'stack_event_d'    => $stack,
		'stack_label_icon' => $stack_label,
		'show_label_icon'  => $show_label_icon,
		'show_colon_label' => $show_colon,
		'display_settings' => $display_settings,
	);
}

/**
 * Map legacy D4 list_layout / layout_type slugs to D5 layout_type values.
 *
 * D4 used names like calloutleftimage_rightdetailButton; D5 uses callout_image_detail_button.
 * Conversion and runtime both call this so already-migrated presets keep working.
 *
 * @param mixed $value Legacy or current layout type value.
 * @return string Normalized D5 layout_type slug (empty string when input is empty).
 */
function decm_event_display_default_list_layout_type() {
	return 'callout_image_detail';
}

/**
 * Whether a yes/no style flag should be treated as enabled.
 *
 * Accepts D5 on/off plus legacy true/false/1/yes from D4 AJAX/conversion.
 *
 * @param mixed $value Raw attribute or request value.
 * @return bool
 */
function decm_event_display_is_on( $value ) {
	return in_array( strtolower( trim( (string) $value ) ), array( 'on', 'true', '1', 'yes' ), true );
}

function decm_event_display_normalize_list_layout_type( $value ) {
	$normalized = trim( (string) $value );

	if ( '' === $normalized || 'off' === $normalized ) {
		return '';
	}

	$map = array(
		'leftimage_rightdetail'              => 'image_detail',
		'rightimage_leftdetail'              => 'detail_image',
		'calloutimage_rightdetail'           => 'calloutOnImage_Datail',
		'calloutimage_rightdetailButton'     => 'calloutOnImage_Datail_button',
		'calloutleftimage_rightdetail'       => 'callout_image_detail',
		'calloutleftimage_rightdetailButton' => 'callout_image_detail_button',
		'calloutrightimage_leftdetail'       => 'callout_detail_image',
		'calloutrightimage_leftdetailButton' => 'callout_detail_image_button',
	);

	if ( isset( $map[ $normalized ] ) ) {
		return $map[ $normalized ];
	}

	return $normalized;
}

/**
 * Column order for list layout types (left-to-right).
 *
 * @param string $layout_type Layout type slug.
 * @return string[]
 */
function decm_event_display_get_list_layout_column_order( $layout_type, $include_image = true, $include_callout = true ) {
	$layout_type = decm_event_display_normalize_list_layout_type( $layout_type );
	$map = array(
		'image_detail'                  => array( 'image', 'details' ),
		'detail_image'                  => array( 'details', 'image' ),
		'calloutOnImage_Datail'         => array( 'image', 'details' ),
		'callout_image_detail'          => array( 'callout', 'image', 'details' ),
		'callout_detail_image'          => array( 'callout', 'details', 'image' ),
		'callout_image_detail_button'   => array( 'callout', 'image', 'details', 'button' ),
		'callout_detail_image_button'   => array( 'callout', 'details', 'image', 'button' ),
		'calloutOnImage_Datail_button'  => array( 'image', 'details', 'button' ),
	);

	$order = $map[ $layout_type ] ?? array( 'image', 'details' );

	if ( ! $include_image ) {
		$order = array_values(
			array_filter(
				$order,
				static function( $column ) {
					return 'image' !== $column;
				}
			)
		);

		// Callout-on-image layouts promote callout to its own column when image is hidden.
		if (
			$include_callout
			&& in_array( $layout_type, array( 'calloutOnImage_Datail', 'calloutOnImage_Datail_button' ), true )
			&& ! in_array( 'callout', $order, true )
		) {
			array_unshift( $order, 'callout' );
		}
	}

	if ( ! $include_callout ) {
		$order = array_values(
			array_filter(
				$order,
				static function( $column ) {
					return 'callout' !== $column;
				}
			)
		);
	}

	return ! empty( $order ) ? $order : array( 'details' );
}

/**
 * Default list layout column widths (12-column grid units).
 *
 * @param string $layout_type Layout type slug.
 * @return array<string, string>
 */
function decm_event_display_get_list_layout_default_widths( $layout_type ) {
	$layout_type = decm_event_display_normalize_list_layout_type( $layout_type );
	$map = array(
		'image_detail'                  => array( 'image' => '4', 'details' => '8' ),
		'detail_image'                  => array( 'details' => '8', 'image' => '4' ),
		'calloutOnImage_Datail'         => array( 'image' => '4', 'details' => '8' ),
		'callout_image_detail'          => array( 'callout' => '2', 'image' => '4', 'details' => '6' ),
		'callout_detail_image'          => array( 'callout' => '2', 'details' => '6', 'image' => '4' ),
		'callout_image_detail_button'   => array( 'callout' => '2', 'image' => '3', 'details' => '5', 'button' => '2' ),
		'callout_detail_image_button'   => array( 'callout' => '2', 'details' => '5', 'image' => '3', 'button' => '2' ),
		'calloutOnImage_Datail_button'  => array( 'image' => '4', 'details' => '6', 'button' => '2' ),
	);

	return $map[ $layout_type ] ?? array( 'image' => '4', 'details' => '8' );
}

/**
 * Normalize a list layout column width to 1–12 grid units.
 *
 * @param mixed  $value    Raw value.
 * @param string $fallback Fallback when empty/invalid.
 * @return string
 */
function decm_event_display_normalize_list_layout_column_width( $value, $fallback ) {
	// Migrated / Range values may be "8px", 8, or array( 'value' => '8', 'unit' => 'px' ).
	if ( is_array( $value ) ) {
		$value = $value['value'] ?? $value['desktop']['value'] ?? '';
		if ( is_array( $value ) ) {
			$value = $value['value'] ?? '';
		}
	}

	$parsed = absint( preg_replace( '/[^\d.-]/', '', (string) $value ) );
	if ( $parsed < 1 || $parsed > 12 ) {
		$parsed = absint( preg_replace( '/[^\d.-]/', '', (string) $fallback ) );
	}
	if ( $parsed < 1 || $parsed > 12 ) {
		$parsed = 4;
	}
	return (string) $parsed;
}

/**
 * Build grid-template-columns value for list layout.
 *
 * @param string               $layout_type     Layout type slug.
 * @param array<string, mixed> $widths          Optional width overrides.
 * @param bool                 $include_image   When false, omit the image track (feature image off).
 * @param bool                 $include_callout When false, omit the callout track (callout box off).
 * @return string
 */
function decm_event_display_build_list_layout_grid_columns( $layout_type, $widths = array(), $include_image = true, $include_callout = true ) {
	$defaults   = decm_event_display_get_list_layout_default_widths( $layout_type );
	$order      = decm_event_display_get_list_layout_column_order( $layout_type, $include_image, $include_callout );
	$full_order = decm_event_display_get_list_layout_column_order( $layout_type, true, true );
	$parts      = array();

	$unit_for = static function( $column ) use ( $widths, $defaults ) {
		if ( isset( $defaults[ $column ] ) ) {
			$fallback = $defaults[ $column ];
		} elseif ( 'callout' === $column || 'button' === $column ) {
			$fallback = '2';
		} elseif ( 'details' === $column ) {
			$fallback = '8';
		} else {
			$fallback = '4';
		}
		$raw = isset( $widths[ $column ] ) ? $widths[ $column ] : '';
		return (int) decm_event_display_normalize_list_layout_column_width( $raw, $fallback );
	};

	// When callout is off, fold its fr into the image track (or details if no image)
	// so the featured image keeps visual weight instead of staying in a narrow strip.
	$absorbed_callout = 0;
	if ( ! $include_callout && in_array( 'callout', $full_order, true ) ) {
		$absorbed_callout = $unit_for( 'callout' );
	}

	foreach ( $order as $column ) {
		$unit = $unit_for( $column );
		if ( $absorbed_callout > 0 ) {
			if ( $include_image && 'image' === $column ) {
				$unit             = min( 12, $unit + $absorbed_callout );
				$absorbed_callout = 0;
			} elseif ( ! $include_image && 'details' === $column ) {
				$unit             = min( 12, $unit + $absorbed_callout );
				$absorbed_callout = 0;
			}
		}
		$parts[] = $unit . 'fr';
	}

	return implode( ' ', $parts );
}

/**
 * Resolve list layout column widths from module attrs for a breakpoint.
 *
 * @param string               $layout_type Layout type slug.
 * @param array<string, mixed> $attrs       Module attrs.
 * @param string               $breakpoint  desktop|tablet|phone.
 * @return array<string, string>
 */
function decm_event_display_resolve_list_layout_column_widths( $layout_type, $attrs, $breakpoint = 'desktop' ) {
	$defaults = decm_event_display_get_list_layout_default_widths( $layout_type );
	$keys     = array(
		'callout' => 'list_callout_column_width',
		'image'   => 'list_image_column_width',
		'details' => 'list_details_column_width',
		'button'  => 'list_button_column_width',
	);
	$resolved = array();

	foreach ( $keys as $column => $attr_key ) {
		$node     = $attrs[ $attr_key ] ?? array();
		$inner    = array();
		if ( isset( $node['innerContent'] ) && is_array( $node['innerContent'] ) ) {
			$inner = $node['innerContent'];
		} elseif ( isset( $node['desktop'] ) || isset( $node['tablet'] ) || isset( $node['phone'] ) ) {
			// Flattened migrated shape without innerContent wrapper.
			$inner = $node;
		}
		$desktop  = $inner['desktop']['value'] ?? '';
		$tablet   = $inner['tablet']['value'] ?? '';
		$phone    = $inner['phone']['value'] ?? '';
		$fallback = $defaults[ $column ] ?? '4';
		$value    = $desktop;

		if ( 'tablet' === $breakpoint && '' !== $tablet ) {
			$value = $tablet;
		} elseif ( 'tablet' === $breakpoint ) {
			$value = $desktop;
		} elseif ( 'phone' === $breakpoint ) {
			if ( '' !== $phone ) {
				$value = $phone;
			} elseif ( '' !== $tablet ) {
				$value = $tablet;
			} else {
				$value = $desktop;
			}
		}

		$resolved[ $column ] = decm_event_display_normalize_list_layout_column_width( $value, $fallback );
	}

	return $resolved;
}

/**
 * Resolve Events Feed layout for a breakpoint (grid|list|cover).
 *
 * @param array<string, mixed> $attrs       Module attrs.
 * @param string               $breakpoint desktop|tablet|phone.
 * @return string
 */
function decm_event_display_resolve_layout( $attrs, $breakpoint = 'desktop' ) {
	$desktop = strtolower( (string) ( $attrs['layout']['innerContent']['desktop']['value'] ?? 'grid' ) );
	$tablet  = strtolower( (string) ( $attrs['layout']['innerContent']['tablet']['value'] ?? '' ) );
	$phone   = strtolower( (string) ( $attrs['layout']['innerContent']['phone']['value'] ?? '' ) );

	if ( 'phone' === $breakpoint ) {
		if ( '' !== $phone ) {
			return $phone;
		}
		if ( '' !== $tablet ) {
			return $tablet;
		}
		return $desktop;
	}

	if ( 'tablet' === $breakpoint ) {
		return '' !== $tablet ? $tablet : $desktop;
	}

	return $desktop;
}

/**
 * Resolve Events Feed list layout type for a breakpoint.
 *
 * @param array<string, mixed> $attrs       Module attrs.
 * @param string               $breakpoint desktop|tablet|phone.
 * @return string
 */
function decm_event_display_resolve_layout_type( $attrs, $breakpoint = 'desktop' ) {
	$default = decm_event_display_default_list_layout_type();
	$desktop = decm_event_display_normalize_list_layout_type(
		$attrs['layout_type']['innerContent']['desktop']['value'] ?? ''
	);
	$tablet  = decm_event_display_normalize_list_layout_type(
		$attrs['layout_type']['innerContent']['tablet']['value'] ?? ''
	);
	$phone   = decm_event_display_normalize_list_layout_type(
		$attrs['layout_type']['innerContent']['phone']['value'] ?? ''
	);

	if ( 'phone' === $breakpoint ) {
		if ( '' !== $phone ) {
			return $phone;
		}
		if ( '' !== $tablet ) {
			return $tablet;
		}
		return '' !== $desktop ? $desktop : $default;
	}

	if ( 'tablet' === $breakpoint ) {
		if ( '' !== $tablet ) {
			return $tablet;
		}
		return '' !== $desktop ? $desktop : $default;
	}

	return '' !== $desktop ? $desktop : $default;
}

/**
 * Build container layout classes for Events Feed markup.
 *
 * @param string $layout              grid|list|cover.
 * @param mixed  $columns_desktop     Grid column count.
 * @param mixed  $list_columns_desktop List column count.
 * @return string
 */
function decm_event_display_get_layout_container_class( $layout, $columns_desktop = '3', $list_columns_desktop = '1' ) {
	$layout = strtolower( (string) ( $layout ?: 'grid' ) );

	if ( 'cover' === $layout ) {
		$class = 'grid-container cover-container';
		$class .= ' ' . decm_event_display_get_cover_columns_class( $columns_desktop );
	} else {
		$class = $layout . '-container';
	}

	if ( 'grid' === $layout ) {
		$class .= ' ' . decm_event_display_get_grid_columns_class( $columns_desktop );
	} elseif ( 'list' === $layout ) {
		$class .= ' ' . decm_event_display_get_list_columns_class( $list_columns_desktop );
	}

	return trim( $class );
}

/**
 * Derive shortened multi-day start date format from the details date format.
 *
 * Preserves full month (F) vs abbreviated (M) from the user's format instead of
 * always forcing abbreviated months.
 *
 * @param string $date_details_format Details date format (PHP date() tokens).
 * @param bool   $include_year        Whether the start date should include the year.
 * @return string
 */
function decm_event_display_derive_shortened_start_format( $date_details_format, $include_year = false ) {
	$format = '' !== trim( (string) $date_details_format ) ? trim( (string) $date_details_format ) : (string) get_option( 'date_format' );

	if ( $include_year ) {
		if ( false !== strpos( $format, 'F' ) ) {
			return 'F j, Y';
		}
		if ( false !== strpos( $format, 'M' ) ) {
			return 'M j, Y';
		}
		if ( false !== strpos( $format, 'm' ) ) {
			return 'm/j/Y';
		}

		$short = preg_replace( '/,?\s*[Yy]/', '', $format );
		return '' !== $short ? $short . ', Y' : 'M j, Y';
	}

	if ( false !== strpos( $format, 'F' ) ) {
		return 'F j';
	}
	if ( false !== strpos( $format, 'M' ) ) {
		return 'M j';
	}
	if ( false !== strpos( $format, 'm' ) ) {
		return 'm/j';
	}

	$short = preg_replace( '/,?\s*[Yy]/', '', $format );
	return '' !== $short ? $short : 'M j';
}

/**
 * Format event start/end date strings with optional multi-day shortening (D4 parity).
 *
 * @param int                  $event_id Event post ID.
 * @param array<string, mixed> $atts     shorten_multidate, start_date_format, date_details_format, show_end_date_details.
 * @return array{start: string, end: string}
 */
function decm_event_display_format_event_dates( $event_id, $atts ) {
	$event_id = (int) $event_id;
	if ( $event_id <= 0 ) {
		return array(
			'start' => '',
			'end'   => '',
		);
	}

	$shorten_raw = $atts['shorten_multidate'] ?? 'on';
	if ( $shorten_raw === '' || null === $shorten_raw ) {
		$shorten_raw = 'on';
	}
	$shorten             = in_array( $shorten_raw, array( 'on', 'true', '1', 1, true ), true );
	$start_date_format   = isset( $atts['start_date_format'] ) ? (string) $atts['start_date_format'] : '';
	$date_details_format = isset( $atts['date_details_format'] ) ? (string) $atts['date_details_format'] : '';
	$show_end_raw        = $atts['show_end_date_details'] ?? 'on';
	if ( $show_end_raw === '' || null === $show_end_raw ) {
		$show_end_raw = 'on';
	}
	$show_end            = in_array( $show_end_raw, array( 'on', 'true', '1', 1, true ), true );

	$wp_date_format          = get_option( 'date_format' );
	$default_format          = '' !== $date_details_format ? $date_details_format : $wp_date_format;
	$start_date_format_check = $default_format;

	$wp_start    = tribe_get_start_date( $event_id, null, $wp_date_format );
	$wp_end      = tribe_get_end_date( $event_id, null, $wp_date_format );
	$is_multiday = $wp_start !== $wp_end;

	if ( $shorten && '' !== $start_date_format && $is_multiday ) {
		$start_date = tribe_get_start_date( $event_id, null, $start_date_format );
	} elseif ( $shorten && '' === $start_date_format ) {
		if ( tribe_get_start_date( $event_id, null, 'Y' ) === tribe_get_end_date( $event_id, null, 'Y' ) ) {
			$start_date = $is_multiday
				? tribe_get_start_date( $event_id, null, decm_event_display_derive_shortened_start_format( $date_details_format, false ) )
				: tribe_get_start_date( $event_id, null, $start_date_format_check );
		} else {
			$start_date = $is_multiday
				? tribe_get_start_date( $event_id, null, decm_event_display_derive_shortened_start_format( $date_details_format, true ) )
				: tribe_get_start_date( $event_id, null, decm_event_display_derive_shortened_start_format( $date_details_format, true ) );
		}
	} else {
		$start_date = tribe_get_start_date( $event_id, null, $default_format );
	}

	$end_date = '';
	if ( $is_multiday && $show_end ) {
		if ( tribe_get_start_date( $event_id, null, 'M Y' ) === tribe_get_end_date( $event_id, null, 'M Y' ) ) {
			$end_format = '' !== $date_details_format ? $date_details_format : 'j, Y';
		} else {
			$end_format = '' !== $date_details_format ? $date_details_format : 'M j, Y';
		}

		if ( ! $shorten ) {
			$end_date = tribe_get_end_date( $event_id, null, $default_format );
		} else {
			$end_date = tribe_get_end_date( $event_id, null, $end_format );
		}
	}

	return array(
		'start' => $start_date,
		'end'   => $end_date,
	);
}

/**
 * Format one event date token with The Events Calendar locale (same as the first page render).
 *
 * @param int    $event_id Event post ID.
 * @param string $format   PHP date() format.
 * @param string $which    start|end.
 * @return string
 */
function decm_event_display_format_token( $event_id, $format, $which = 'start' ) {
	$event_id = (int) $event_id;
	$format   = is_string( $format ) ? trim( $format ) : '';
	if ( $event_id <= 0 || '' === $format ) {
		return '';
	}

	if ( 'end' === $which && function_exists( 'tribe_get_end_date' ) ) {
		return (string) tribe_get_end_date( $event_id, false, $format );
	}

	if ( function_exists( 'tribe_get_start_date' ) ) {
		return (string) tribe_get_start_date( $event_id, false, $format );
	}

	return '';
}

/**
 * Localized date strings for AJAX filter and load-more markup.
 *
 * Moment.js on the front end has no site locale, so weekday and month names
 * would otherwise fall back to English after a filter request.
 *
 * @param int                  $event_id Event post ID.
 * @param array<string, mixed> $atts     Module format settings from the request.
 * @return array<string, string>
 */
function decm_event_display_localized_date_payload( $event_id, $atts ) {
	$event_id = (int) $event_id;
	$atts     = is_array( $atts ) ? $atts : array();

	$pick = static function ( $key, $fallback ) use ( $atts ) {
		$value = isset( $atts[ $key ] ) ? $atts[ $key ] : '';
		$value = is_string( $value ) ? trim( $value ) : '';
		return '' !== $value ? $value : $fallback;
	};

	$dates = decm_event_display_format_event_dates( $event_id, $atts );

	return array(
		'localized_callout_start_date'  => decm_event_display_format_token( $event_id, $pick( 'date_format', 'd' ), 'start' ),
		'localized_callout_end_date'    => decm_event_display_format_token( $event_id, $pick( 'date_format', 'd' ), 'end' ),
		'localized_callout_start_month' => decm_event_display_format_token( $event_id, $pick( 'callout_month_format', 'F' ), 'start' ),
		'localized_callout_end_month'   => decm_event_display_format_token( $event_id, $pick( 'callout_month_format', 'F' ), 'end' ),
		'localized_callout_start_day'   => decm_event_display_format_token( $event_id, $pick( 'callout_week_format', 'D' ), 'start' ),
		'localized_callout_end_day'     => decm_event_display_format_token( $event_id, $pick( 'callout_week_format', 'D' ), 'end' ),
		'localized_callout_start_year'  => decm_event_display_format_token( $event_id, $pick( 'callout_year_format', 'Y' ), 'start' ),
		'localized_callout_end_year'    => decm_event_display_format_token( $event_id, $pick( 'callout_year_format', 'Y' ), 'end' ),
		'localized_callout_start_time'  => decm_event_display_format_token( $event_id, $pick( 'callout_time_format', 'g:i a' ), 'start' ),
		'localized_callout_end_time'    => decm_event_display_format_token( $event_id, $pick( 'callout_time_format', 'g:i a' ), 'end' ),
		'localized_details_start_date'  => isset( $dates['start'] ) ? (string) $dates['start'] : '',
		'localized_details_end_date'    => isset( $dates['end'] ) ? (string) $dates['end'] : '',
		'localized_details_start_time'  => decm_event_display_format_token( $event_id, $pick( 'details_time_format', 'g:i a' ), 'start' ),
		'localized_details_end_time'    => decm_event_display_format_token( $event_id, $pick( 'details_time_format', 'g:i a' ), 'end' ),
	);
}

/**
 * Normalize paged pagination button alignment value.
 *
 * @param mixed  $align        Raw alignment value.
 * @param string $default_align Default when invalid.
 * @return string left|center|right
 */
function decm_event_display_normalize_paged_button_align( $align, $default_align = 'left' ) {
	$align = is_string( $align ) ? strtolower( trim( $align ) ) : '';

	if ( in_array( $align, array( 'left', 'center', 'right' ), true ) ) {
		return $align;
	}

	return in_array( $default_align, array( 'left', 'center', 'right' ), true ) ? $default_align : 'left';
}

/**
 * Read paged prev/next button alignment from module attrs.
 *
 * @param array  $attrs  Module attributes.
 * @param string $button Either prev or next.
 * @return string
 */
function decm_event_display_get_paged_button_align_from_attrs( array $attrs, $button = 'prev' ) {
	$default = 'prev' === $button ? 'left' : 'right';
	$key     = 'prev' === $button ? 'paged_prev_button_align' : 'paged_next_button_align';
	$value   = decm_event_display_read_attr_inner_content_value( $attrs[ $key ] ?? array() );

	if ( ! empty( $value ) ) {
		return decm_event_display_normalize_paged_button_align( $value, $default );
	}

	$legacy = decm_event_display_read_attr_inner_content_value( $attrs['paged_pagination_align'] ?? array() );

	if ( ! empty( $legacy ) ) {
		return decm_event_display_normalize_paged_button_align( $legacy, $default );
	}

	return $default;
}

/**
 * Whether a yes/no attr value should be treated as on.
 *
 * @param mixed $value Raw toggle value.
 * @return bool
 */
function decm_event_display_value_is_on( $value ) {
	if ( true === $value || 1 === $value || '1' === $value ) {
		return true;
	}
	if ( ! is_string( $value ) ) {
		return false;
	}

	return in_array( strtolower( trim( $value ) ), array( 'on', 'true', 'yes' ), true );
}

/**
 * True when a yes/no innerContent toggle is on at any breakpoint.
 *
 * @param mixed $attr Module attr array or raw value.
 * @return bool
 */
function decm_event_display_inner_content_toggle_is_on( $attr ) {
	if ( ! is_array( $attr ) ) {
		return decm_event_display_value_is_on( $attr );
	}

	$inner = isset( $attr['innerContent'] ) && is_array( $attr['innerContent'] ) ? $attr['innerContent'] : $attr;

	foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
		$raw = null;
		if ( isset( $inner[ $breakpoint ]['value'] ) ) {
			$raw = $inner[ $breakpoint ]['value'];
		} elseif ( isset( $inner[ $breakpoint ] ) && ! is_array( $inner[ $breakpoint ] ) ) {
			$raw = $inner[ $breakpoint ];
		}
		if ( is_array( $raw ) && isset( $raw['value'] ) ) {
			$raw = $raw['value'];
		}
		if ( decm_event_display_value_is_on( $raw ) ) {
			return true;
		}
	}

	if ( isset( $inner['value'] ) && decm_event_display_value_is_on( $inner['value'] ) ) {
		return true;
	}

	return false;
}

/**
 * Read desktop / tablet / phone innerContent strings from a module attr.
 *
 * Empty tablet/phone mean inherit (same as Events Count).
 *
 * @param mixed $attr Module attr array or raw value.
 * @return array{desktop: string, tablet: string, phone: string}
 */
function decm_event_display_read_inner_content_breakpoints( $attr ) {
	$desktop = '';
	$tablet  = '';
	$phone   = '';

	if ( ! is_array( $attr ) ) {
		$desktop = is_string( $attr ) ? trim( $attr ) : '';
		return array(
			'desktop' => $desktop,
			'tablet'  => '',
			'phone'   => '',
		);
	}

	$inner = isset( $attr['innerContent'] ) && is_array( $attr['innerContent'] ) ? $attr['innerContent'] : $attr;

	$read_breakpoint = static function ( $breakpoint ) use ( $inner ) {
		$raw = null;
		if ( isset( $inner[ $breakpoint ]['value'] ) ) {
			$raw = $inner[ $breakpoint ]['value'];
		} elseif ( isset( $inner[ $breakpoint ] ) && ! is_array( $inner[ $breakpoint ] ) ) {
			$raw = $inner[ $breakpoint ];
		}
		if ( is_array( $raw ) && isset( $raw['value'] ) ) {
			$raw = $raw['value'];
		}
		if ( is_bool( $raw ) || is_int( $raw ) ) {
			return $raw ? 'on' : 'off';
		}
		return is_string( $raw ) ? trim( $raw ) : '';
	};

	$desktop = $read_breakpoint( 'desktop' );
	$tablet  = $read_breakpoint( 'tablet' );
	$phone   = $read_breakpoint( 'phone' );

	if ( '' === $desktop && isset( $inner['value'] ) && is_string( $inner['value'] ) ) {
		$desktop = trim( $inner['value'] );
	}

	return array(
		'desktop' => $desktop,
		'tablet'  => $tablet,
		'phone'   => $phone,
	);
}

/**
 * Normalize a yes/no innerContent value.
 *
 * @param mixed  $value         Raw value.
 * @param string $empty_default Value when empty ('' keeps inherit).
 * @return string
 */
function decm_event_display_normalize_on_off( $value, $empty_default = '' ) {
	if ( is_bool( $value ) || is_int( $value ) ) {
		return $value ? 'on' : 'off';
	}

	$value = trim( (string) $value );
	if ( '' === $value ) {
		return $empty_default;
	}

	return decm_event_display_value_is_on( $value ) ? 'on' : 'off';
}

/**
 * Resolve a responsive innerContent value for a device (phone || tablet || desktop).
 *
 * @param array<string, string> $breakpoints desktop/tablet/phone map.
 * @param string                $device_type desktop|tablet|phone.
 * @return string
 */
function decm_event_display_resolve_responsive_value( $breakpoints, $device_type = 'desktop' ) {
	$desktop = (string) ( $breakpoints['desktop'] ?? '' );
	$tablet  = (string) ( $breakpoints['tablet'] ?? '' );
	$phone   = (string) ( $breakpoints['phone'] ?? '' );

	if ( 'phone' === $device_type ) {
		if ( '' !== $phone ) {
			return $phone;
		}
		if ( '' !== $tablet ) {
			return $tablet;
		}
		return $desktop;
	}

	if ( 'tablet' === $device_type ) {
		return '' !== $tablet ? $tablet : $desktop;
	}

	return $desktop;
}

/**
 * Read a yes/no attr as desktop/tablet/phone, with desktop defaulting to off.
 *
 * @param mixed $attr Module attr array or raw value.
 * @return array{desktop: string, tablet: string, phone: string}
 */
function decm_event_display_read_on_off_breakpoints( $attr ) {
	$raw = decm_event_display_read_inner_content_breakpoints( $attr );

	return array(
		'desktop' => decm_event_display_normalize_on_off( $raw['desktop'], 'off' ),
		'tablet'  => decm_event_display_normalize_on_off( $raw['tablet'], '' ),
		'phone'   => decm_event_display_normalize_on_off( $raw['phone'], '' ),
	);
}

/**
 * Read a Divi 5 innerContent value from module attrs.
 *
 * @param mixed $attr Attribute array.
 * @return string
 */
function decm_event_display_read_attr_inner_content_value( $attr ) {
	if ( ! is_array( $attr ) ) {
		return is_string( $attr ) ? trim( $attr ) : '';
	}

	$inner = $attr['innerContent'] ?? $attr;

	if ( ! is_array( $inner ) ) {
		return is_string( $inner ) ? trim( $inner ) : '';
	}

	foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
		if ( isset( $inner[ $breakpoint ]['value'] ) && is_string( $inner[ $breakpoint ]['value'] ) && '' !== $inner[ $breakpoint ]['value'] ) {
			return trim( $inner[ $breakpoint ]['value'] );
		}
	}

	if ( isset( $inner['value'] ) && is_string( $inner['value'] ) && '' !== $inner['value'] ) {
		return trim( $inner['value'] );
	}

	return '';
}

/**
 * Resolve paged pagination layout mode.
 *
 * @param string $prev_align Prev alignment.
 * @param string $next_align Next alignment.
 * @param bool   $has_prev   Whether prev is visible.
 * @param bool   $has_next   Whether next is visible.
 * @return string
 */
function decm_event_display_get_paged_pagination_layout_mode( $prev_align, $next_align, $has_prev, $has_next ) {
	$prev = decm_event_display_normalize_paged_button_align( $prev_align, 'left' );
	$next = decm_event_display_normalize_paged_button_align( $next_align, 'right' );

	if ( $has_prev && $has_next ) {
		if ( $prev === $next ) {
			return 'group-' . $prev;
		}
		if ( 'left' === $prev && 'right' === $next ) {
			return 'split-lr';
		}
		if ( 'right' === $prev && 'left' === $next ) {
			return 'split-rl';
		}
		return 'split-mixed';
	}

	if ( $has_next && ! $has_prev ) {
		return 'single-' . $next;
	}

	if ( $has_prev && ! $has_next ) {
		return 'single-' . $prev;
	}

	return 'empty';
}

/**
 * Inline container style for paged pagination layout.
 *
 * @param string $prev_align Prev alignment.
 * @param string $next_align Next alignment.
 * @param bool   $has_prev   Whether prev is visible.
 * @param bool   $has_next   Whether next is visible.
 * @return string
 */
function decm_event_display_get_paged_pagination_container_style( $prev_align, $next_align, $has_prev, $has_next ) {
	$mode   = decm_event_display_get_paged_pagination_layout_mode( $prev_align, $next_align, $has_prev, $has_next );
	$styles = array(
		'width:100%',
		'gap:1em',
		'align-items:center',
		'float:none',
		'clear:both',
	);

	switch ( $mode ) {
		case 'group-left':
			$styles[] = 'display:flex !important';
			$styles[] = 'flex-wrap:wrap';
			$styles[] = 'justify-content:flex-start';
			break;
		case 'group-center':
			$styles[] = 'display:flex !important';
			$styles[] = 'flex-wrap:wrap';
			$styles[] = 'justify-content:center';
			break;
		case 'group-right':
			$styles[] = 'display:flex !important';
			$styles[] = 'flex-wrap:wrap';
			$styles[] = 'justify-content:flex-end';
			break;
		case 'split-lr':
			$styles[] = 'display:flex !important';
			$styles[] = 'flex-wrap:wrap';
			$styles[] = 'justify-content:space-between';
			break;
		case 'split-rl':
			$styles[] = 'display:flex !important';
			$styles[] = 'flex-wrap:wrap';
			$styles[] = 'justify-content:space-between';
			$styles[] = 'flex-direction:row-reverse';
			break;
		case 'split-mixed':
			$styles[] = 'display:grid !important';
			$styles[] = 'grid-template-columns:minmax(0,1fr) auto minmax(0,1fr)';
			break;
		case 'single-left':
			$styles[] = 'display:flex !important';
			$styles[] = 'justify-content:flex-start';
			break;
		case 'single-center':
			$styles[] = 'display:flex !important';
			$styles[] = 'justify-content:center';
			break;
		case 'single-right':
			$styles[] = 'display:flex !important';
			$styles[] = 'justify-content:flex-end';
			break;
		default:
			break;
	}

	return implode( ';', $styles );
}

/**
 * Inline link style for mixed-grid paged pagination placement.
 *
 * @param string $align Button alignment.
 * @return string
 */
function decm_event_display_get_paged_pagination_link_style( $align ) {
	$align = decm_event_display_normalize_paged_button_align( $align, 'left' );
	$col   = 'left' === $align ? '1' : ( 'center' === $align ? '2' : '3' );
	$self  = 'left' === $align ? 'start' : ( 'center' === $align ? 'center' : 'end' );

	return 'grid-column:' . $col . ';grid-row:1;justify-self:' . $self . ';float:none !important;clear:none !important;margin:0 !important;';
}

/**
 * Build paged pagination layout attributes for HTML output.
 *
 * @param string $prev_align Prev alignment.
 * @param string $next_align Next alignment.
 * @param bool   $has_prev   Whether prev is visible.
 * @param bool   $has_next   Whether next is visible.
 * @return array{class:string,container_style:string,prev_style:string,next_style:string,prev_data:string,next_data:string}
 */
function decm_event_display_get_paged_pagination_layout_attributes( $prev_align, $next_align, $has_prev, $has_next ) {
	$prev = decm_event_display_normalize_paged_button_align( $prev_align, 'left' );
	$next = decm_event_display_normalize_paged_button_align( $next_align, 'right' );
	$mode = decm_event_display_get_paged_pagination_layout_mode( $prev, $next, $has_prev, $has_next );

	return array(
		'class'            => decm_event_display_get_paged_pagination_align_classes( $prev, $next, $has_prev, $has_next ),
		'container_style'  => decm_event_display_get_paged_pagination_container_style( $prev, $next, $has_prev, $has_next ),
		'prev_style'       => ( 'split-mixed' === $mode && $has_prev ) ? decm_event_display_get_paged_pagination_link_style( $prev ) : 'float:none !important;clear:none !important;margin:0 !important;',
		'next_style'       => ( 'split-mixed' === $mode && $has_next ) ? decm_event_display_get_paged_pagination_link_style( $next ) : 'float:none !important;clear:none !important;margin:0 !important;',
		'prev_data'        => $prev,
		'next_data'        => $next,
	);
}

/**
 * Build layout classes for paged prev/next pagination container.
 *
 * @param string $prev_align Prev button alignment.
 * @param string $next_align Next button alignment.
 * @param bool   $has_prev   Whether prev link is rendered.
 * @param bool   $has_next   Whether next link is rendered.
 * @return string Space-separated class names.
 */
function decm_event_display_get_paged_pagination_align_classes( $prev_align, $next_align, $has_prev, $has_next ) {
	$prev = decm_event_display_normalize_paged_button_align( $prev_align, 'left' );
	$next = decm_event_display_normalize_paged_button_align( $next_align, 'right' );

	$classes = array(
		'dec-paged-prev-align-' . $prev,
		'dec-paged-next-align-' . $next,
	);

	if ( $has_prev && $has_next ) {
		if ( $prev === $next ) {
			$classes[] = 'dec-paged-group-' . $prev;
		} elseif ( 'left' === $prev && 'right' === $next ) {
			$classes[] = 'dec-paged-split-lr';
		} elseif ( 'right' === $prev && 'left' === $next ) {
			$classes[] = 'dec-paged-split-rl';
		} else {
			$classes[] = 'dec-paged-split-mixed';
		}
	} elseif ( $has_next && ! $has_prev ) {
		$classes[] = 'dec-paged-single';
		$classes[] = 'dec-paged-single-next';
		$classes[] = 'dec-paged-single-' . $next;
	} elseif ( $has_prev && ! $has_next ) {
		$classes[] = 'dec-paged-single';
		$classes[] = 'dec-paged-single-prev';
		$classes[] = 'dec-paged-single-' . $prev;
	}

	return implode( ' ', $classes );
}

/**
 * Build orderClass-scoped CSS declarations for paged pagination layout.
 *
 * @param string $order_class Module order class (e.g. .et_pb_decm_event_display_0).
 * @return array<int, array<string, mixed>>
 */
function decm_event_display_get_paged_pagination_scoped_layout_styles( $order_class ) {
	$base = trim( $order_class ) . ' .dec-pagination.dec-prev-next';
	$link = $base . ' a.prev, ' . $base . ' a.next';

	$styles = array(
		array(
			'atRules'     => false,
			'selector'    => $link,
			'declaration' => 'float:none !important;clear:none !important;margin-left:0 !important;margin-right:0 !important;',
		),
		array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-group-left',
			'declaration' => 'display:flex !important;flex-wrap:wrap;justify-content:flex-start;width:100%;gap:1em;align-items:center;',
		),
		array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-group-center',
			'declaration' => 'display:flex !important;flex-wrap:wrap;justify-content:center;width:100%;gap:1em;align-items:center;',
		),
		array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-group-right',
			'declaration' => 'display:flex !important;flex-wrap:wrap;justify-content:flex-end;width:100%;gap:1em;align-items:center;',
		),
		array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-split-lr',
			'declaration' => 'display:flex !important;flex-wrap:wrap;justify-content:space-between;width:100%;gap:1em;align-items:center;',
		),
		array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-split-rl',
			'declaration' => 'display:flex !important;flex-wrap:wrap;justify-content:space-between;flex-direction:row-reverse;width:100%;gap:1em;align-items:center;',
		),
		array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-single-left',
			'declaration' => 'display:flex !important;justify-content:flex-start;width:100%;gap:1em;align-items:center;',
		),
		array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-single-center',
			'declaration' => 'display:flex !important;justify-content:center;width:100%;gap:1em;align-items:center;',
		),
		array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-single-right',
			'declaration' => 'display:flex !important;justify-content:flex-end;width:100%;gap:1em;align-items:center;',
		),
		array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-split-mixed',
			'declaration' => 'display:grid !important;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);width:100%;gap:1em;align-items:center;',
		),
	);

	$mixed_prev = array(
		'left'   => 'grid-column:1;grid-row:1;justify-self:start;',
		'center' => 'grid-column:2;grid-row:1;justify-self:center;',
		'right'  => 'grid-column:3;grid-row:1;justify-self:end;',
	);
	$mixed_next = $mixed_prev;

	foreach ( $mixed_prev as $align => $declaration ) {
		$styles[] = array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-split-mixed.dec-paged-prev-align-' . $align . ' .prev',
			'declaration' => $declaration . 'float:none !important;clear:none !important;',
		);
	}

	foreach ( $mixed_next as $align => $declaration ) {
		$styles[] = array(
			'atRules'     => false,
			'selector'    => $base . '.dec-paged-split-mixed.dec-paged-next-align-' . $align . ' .next',
			'declaration' => $declaration . 'float:none !important;clear:none !important;',
		);
	}

	return $styles;
}

/**
 * Resolve Show Excerpt toggle for a breakpoint (on|off).
 *
 * Empty tablet/phone values inherit from the next larger breakpoint.
 *
 * @param array<string, mixed> $attrs      Module attrs.
 * @param string               $breakpoint desktop|tablet|phone.
 * @return string on|off
 */
function decm_event_display_read_show_excerpt_value( $raw ): string {
	if ( is_array( $raw ) ) {
		if ( isset( $raw['value'] ) ) {
			$raw = $raw['value'];
		} elseif ( isset( $raw['innerContent'] ) ) {
			$raw = $raw['innerContent'];
		}
		if ( is_array( $raw ) ) {
			$raw = $raw['value'] ?? $raw['innerContent'] ?? '';
		}
	}

	if ( true === $raw || 1 === $raw || '1' === $raw ) {
		return 'on';
	}

	$normalized = strtolower( trim( (string) $raw ) );
	if ( in_array( $normalized, array( 'on', 'true', 'yes' ), true ) ) {
		return 'on';
	}
	if ( in_array( $normalized, array( 'off', 'false', 'no', '0' ), true ) ) {
		return 'off';
	}

	return '';
}

/**
 * Resolve Show Excerpt for a breakpoint.
 *
 * Empty tablet/phone values inherit from the next larger breakpoint.
 * Unset desktop matches module.json default ("on") — Visual Builder merges
 * that default, but PHP frontend attrs only include saved values.
 *
 * @param array<string, mixed> $attrs      Module attrs.
 * @param string               $breakpoint desktop|tablet|phone.
 * @return string on|off
 */
function decm_event_display_resolve_show_excerpt( $attrs, $breakpoint = 'desktop' ) {
	$inner = $attrs['show_excerpt']['innerContent'] ?? array();
	if ( is_string( $inner ) && '' !== $inner ) {
		$decoded = json_decode( $inner, true );
		if ( is_array( $decoded ) ) {
			$inner = $decoded;
		}
	}
	if ( ! is_array( $inner ) ) {
		return 'on';
	}

	$direct = decm_event_display_read_show_excerpt_value( $inner[ $breakpoint ] ?? '' );
	if ( '' !== $direct ) {
		return $direct;
	}

	$inherit_from = array(
		'phone'      => array( 'phoneWide', 'tablet', 'tabletWide', 'desktop' ),
		'phoneWide'  => array( 'tablet', 'tabletWide', 'desktop' ),
		'tablet'     => array( 'tabletWide', 'desktop' ),
		'tabletWide' => array( 'desktop' ),
		'desktop'    => array(),
		'widescreen' => array( 'desktop' ),
		'ultraWide'  => array( 'widescreen', 'desktop' ),
	);

	$chain = $inherit_from[ $breakpoint ] ?? array( 'desktop' );
	foreach ( $chain as $parent ) {
		$inherited = decm_event_display_read_show_excerpt_value( $inner[ $parent ] ?? '' );
		if ( '' !== $inherited ) {
			return $inherited;
		}
	}

	$desktop = decm_event_display_read_show_excerpt_value( $inner['desktop'] ?? '' );
	return '' !== $desktop ? $desktop : 'on';
}

/**
 * Whether excerpt HTML should be output (visible on at least one breakpoint).
 *
 * @param array<string, mixed> $attrs Module attrs.
 * @return bool
 */
function decm_event_display_show_excerpt_on_any_breakpoint( $attrs ) {
	$breakpoints = array( 'desktop', 'tablet', 'phone', 'phoneWide', 'tabletWide', 'widescreen', 'ultraWide' );
	foreach ( $breakpoints as $breakpoint ) {
		if ( 'on' === decm_event_display_resolve_show_excerpt( $attrs, $breakpoint ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Module classnames that hide the excerpt at breakpoints where it is off.
 *
 * @param array<string, mixed> $attrs Module attrs.
 * @return array<int, string>
 */
function decm_get_show_excerpt_hide_classnames( $attrs ) {
	$breakpoints = array( 'desktop', 'tablet', 'phone', 'phoneWide', 'tabletWide', 'widescreen', 'ultraWide' );
	$classes     = array();

	foreach ( $breakpoints as $breakpoint ) {
		if ( 'on' !== decm_event_display_resolve_show_excerpt( $attrs, $breakpoint ) ) {
			$classes[] = 'decm-hide-excerpt-' . $breakpoint;
		}
	}

	return $classes;
}

/**
 * Build a CSS media query from optional min/max widths.
 *
 * @param string|null $min_width Min width including unit, or empty.
 * @param string|null $max_width Max width including unit, or empty.
 * @return string|false
 */
function decm_build_show_excerpt_media_query( $min_width, $max_width ) {
	$parts = array();
	if ( is_string( $min_width ) && '' !== $min_width ) {
		$parts[] = '(min-width: ' . $min_width . ')';
	}
	if ( is_string( $max_width ) && '' !== $max_width ) {
		$parts[] = '(max-width: ' . $max_width . ')';
	}
	if ( empty( $parts ) ) {
		return false;
	}
	return '@media only screen and ' . implode( ' and ', $parts );
}

/**
 * CSS declarations that hide the excerpt on each breakpoint where the toggle is off.
 *
 * Uses Divi's live breakpoint ranges when available so extra devices
 * (phoneWide, tabletWide, widescreen, ultraWide) are included.
 *
 * @param array  $inner_content Show Excerpt innerContent map.
 * @param string $selector      CSS selector.
 * @return array<int, array<string, mixed>>
 */
function decm_build_show_excerpt_visibility_styles( array $inner_content, string $selector ) {
	if ( '' === $selector ) {
		return array();
	}

	$attrs  = array( 'show_excerpt' => array( 'innerContent' => $inner_content ) );
	$settings = array();

	if ( class_exists( '\ET\Builder\Framework\Breakpoint\Breakpoint' ) ) {
		$settings = \ET\Builder\Framework\Breakpoint\Breakpoint::get_style_breakpoint_settings();
	}

	if ( empty( $settings ) ) {
		$settings = array(
			'phone'   => array(
				'maxWidth' => array( 'value' => '767px' ),
			),
			'tablet'  => array(
				'minWidth' => array( 'value' => '768px' ),
				'maxWidth' => array( 'value' => '980px' ),
			),
			'desktop' => array(
				'minWidth' => array( 'value' => '981px' ),
			),
		);
	}

	$declarations = array();

	foreach ( $settings as $breakpoint => $config ) {
		if ( in_array( $breakpoint, array( 'desktopAbove', 'tabletOnly' ), true ) ) {
			continue;
		}
		if ( ! is_array( $config ) ) {
			continue;
		}

		if ( 'on' === decm_event_display_resolve_show_excerpt( $attrs, $breakpoint ) ) {
			continue;
		}

		$min      = isset( $config['minWidth']['value'] ) ? (string) $config['minWidth']['value'] : '';
		$max      = isset( $config['maxWidth']['value'] ) ? (string) $config['maxWidth']['value'] : '';
		$at_rules = decm_build_show_excerpt_media_query( $min, $max );

		// A rule with no media query applies at every viewport and would hide
		// the excerpt on breakpoints where Show Excerpt is still on.
		if ( false === $at_rules ) {
			continue;
		}

		$declarations[] = array(
			'atRules'     => $at_rules,
			'selector'    => $selector,
			'declaration' => 'display: none !important;',
		);
	}

	return $declarations;
}

/**
 * Resolve Show Pagination for a breakpoint (inherit chain). Unset → off.
 *
 * @param array<string, mixed> $attrs      Module attrs.
 * @param string               $breakpoint desktop|tablet|phone|...
 * @return string on|off
 */
function decm_event_display_resolve_show_pagination( $attrs, $breakpoint = 'desktop' ) {
	$inner = $attrs['show_pagination']['innerContent'] ?? array();
	if ( is_string( $inner ) && '' !== $inner ) {
		$decoded = json_decode( $inner, true );
		if ( is_array( $decoded ) ) {
			$inner = $decoded;
		}
	}
	if ( ! is_array( $inner ) ) {
		return 'off';
	}

	$direct = decm_event_display_read_show_excerpt_value( $inner[ $breakpoint ] ?? '' );
	if ( '' !== $direct ) {
		return $direct;
	}

	$inherit_from = array(
		'phone'      => array( 'phoneWide', 'tablet', 'tabletWide', 'desktop' ),
		'phoneWide'  => array( 'tablet', 'tabletWide', 'desktop' ),
		'tablet'     => array( 'tabletWide', 'desktop' ),
		'tabletWide' => array( 'desktop' ),
		'desktop'    => array(),
		'widescreen' => array( 'desktop' ),
		'ultraWide'  => array( 'widescreen', 'desktop' ),
	);

	$chain = $inherit_from[ $breakpoint ] ?? array( 'desktop' );
	foreach ( $chain as $parent ) {
		$inherited = decm_event_display_read_show_excerpt_value( $inner[ $parent ] ?? '' );
		if ( '' !== $inherited ) {
			return $inherited;
		}
	}

	$desktop = decm_event_display_read_show_excerpt_value( $inner['desktop'] ?? '' );
	return '' !== $desktop ? $desktop : 'off';
}

/**
 * Whether pagination HTML should be output (visible on at least one breakpoint).
 *
 * @param array<string, mixed> $attrs Module attrs.
 * @return bool
 */
function decm_event_display_show_pagination_on_any_breakpoint( $attrs ) {
	$breakpoints = array( 'desktop', 'tablet', 'phone', 'phoneWide', 'tabletWide', 'widescreen', 'ultraWide' );
	foreach ( $breakpoints as $breakpoint ) {
		if ( 'on' === decm_event_display_resolve_show_pagination( $attrs, $breakpoint ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Module classnames that hide pagination at breakpoints where it is off.
 *
 * @param array<string, mixed> $attrs Module attrs.
 * @return array<int, string>
 */
function decm_get_show_pagination_hide_classnames( $attrs ) {
	$breakpoints = array( 'desktop', 'tablet', 'phone', 'phoneWide', 'tabletWide', 'widescreen', 'ultraWide' );
	$classes     = array();

	foreach ( $breakpoints as $breakpoint ) {
		if ( 'on' !== decm_event_display_resolve_show_pagination( $attrs, $breakpoint ) ) {
			$classes[] = 'decm-hide-pagination-' . $breakpoint;
		}
	}

	return $classes;
}

/**
 * CSS declarations that hide pagination on each breakpoint where the toggle is off.
 *
 * Intentionally returns an empty list. Emitting these rules via Style::add onto the
 * module/preset orderClass poisoned the default Events Feed preset
 * (`.preset--module--decm-event-display--default .pagination-container { display:none }`),
 * which hid pagination for every consumer of that preset even when the instance toggle
 * was ON. Use `decm_get_show_pagination_hide_classnames()` + excerpt-visibility.scss instead.
 *
 * @param array  $inner_content Show Pagination innerContent map.
 * @param string $selector      CSS selector.
 * @return array<int, array<string, mixed>>
 */
function decm_build_show_pagination_visibility_styles( array $inner_content, string $selector ) {
	unset( $inner_content, $selector );
	return array();
}

/**
 * Style-engine declaration for Show Excerpt (on/off) at the current breakpoint.
 *
 * @param array $params Style declaration params.
 * @return string
 */
function decm_show_excerpt_visibility_style_declaration( $params ) {
	$value = $params['attrValue'] ?? '';
	if ( is_array( $value ) ) {
		$value = $value['value'] ?? '';
	}
	$value = (string) $value;

	if ( 'off' === $value ) {
		return 'display: none !important;';
	}

	// Never emit display:block for "on" — a desktop rule without a media query
	// would keep the excerpt visible on tablet and phone.
	return '';
}

/**
 * Normalize Excerpt Content to a D5 value.
 *
 * D4 used excerpt_show | _show. D5 uses show_excerpt | show_desc.
 *
 * @param mixed $value excerpt_content setting (string or nested array).
 * @return string show_desc or show_excerpt.
 */
function decm_normalize_excerpt_content_value( $value ): string {
	$token = decm_find_excerpt_content_token( $value );
	if ( in_array( $token, array( 'show_desc', '_show', 'show_description', 'description' ), true ) ) {
		return 'show_desc';
	}

	return 'show_excerpt';
}

/**
 * Recursively find a saved Excerpt Content token in nested Divi attr shapes.
 *
 * @param mixed $value Attr fragment.
 * @return string Lowercase token or empty.
 */
function decm_find_excerpt_content_token( $value ): string {
	if ( is_string( $value ) || is_numeric( $value ) ) {
		return strtolower( trim( (string) $value ) );
	}

	if ( ! is_array( $value ) ) {
		return '';
	}

	foreach ( array( 'value', 'innerContent', 'desktop' ) as $key ) {
		if ( ! array_key_exists( $key, $value ) ) {
			continue;
		}
		$found = decm_find_excerpt_content_token( $value[ $key ] );
		if ( in_array( $found, array( 'show_desc', '_show', 'show_description', 'description', 'show_excerpt', 'excerpt_show' ), true ) ) {
			return $found;
		}
	}

	foreach ( $value as $item ) {
		$found = decm_find_excerpt_content_token( $item );
		if ( in_array( $found, array( 'show_desc', '_show', 'show_description', 'description', 'show_excerpt', 'excerpt_show' ), true ) ) {
			return $found;
		}
	}

	return '';
}

/**
 * Excerpt Content setting from module attrs (Show Excerpt vs Show Description).
 *
 * @param array<string, mixed> $attrs Module attrs.
 * @return string show_desc or show_excerpt.
 */
function decm_get_excerpt_content_from_attrs( $attrs ): string {
	if ( ! is_array( $attrs ) ) {
		return 'show_excerpt';
	}

	return decm_normalize_excerpt_content_value( $attrs['excerpt_content'] ?? 'show_excerpt' );
}

/**
 * Whether Excerpt Content is set to the event description (not the WP excerpt).
 *
 * @param mixed $value excerpt_content setting.
 * @return bool
 */
function decm_excerpt_content_is_description( $value ): bool {
	return 'show_desc' === decm_normalize_excerpt_content_value( $value );
}

/**
 * Event description HTML from post_content.
 *
 * Divi Builder stores the whole description as [et_pb_*] shortcodes.
 * strip_shortcodes() would remove that inner text, so builder tags are
 * stripped first (same approach as D4 get_content()).
 *
 * @param int  $post_id Event post ID.
 * @param bool $plain   When true, return whitespace-collapsed plain text.
 * @return string
 */
function decm_get_event_post_description( $post_id, $plain = false ): string {
	$post_id = absint( $post_id );
	if ( $post_id < 1 ) {
		return '';
	}

	$text = get_post_field( 'post_content', $post_id );
	if ( ! is_string( $text ) || '' === $text ) {
		return '';
	}

	// Gutenberg blocks → HTML so paragraph text is visible on the frontend.
	// Strip this plugin's dynamic blocks first — rendering them via do_blocks()
	// while Event Page is already rendering causes infinite recursion / OOM.
	if ( false !== strpos( $text, '<!-- wp:' ) && function_exists( 'do_blocks' ) ) {
		$text = preg_replace( '/<!--\s+wp:decm\/[a-z0-9-]+(?:\s+\{.*?\})?\s+\/-->/s', '', $text );
		$text = preg_replace( '/<!--\s+wp:(decm\/[a-z0-9-]+)(?:\s+\{.*?\})?\s+-->.*?<!--\s+\/wp:\1\s+-->/s', '', $text );
		$text = do_blocks( is_string( $text ) ? $text : '' );
	}

	// D4 get_content(): strip Divi *tags* only. strip_shortcodes() would also
	// delete the inner text of enclosing [et_pb_*]...[/et_pb_*] modules.
	$stripped_builder = preg_replace( '/\[\/?et_pb[^\]]*\]/s', '', $text );
	if ( is_string( $stripped_builder ) ) {
		$text = $stripped_builder;
	}

	$stripped_shortcodes = preg_replace( '/\[\/?[a-zA-Z][^\]]*\]/', '', $text );
	if ( is_string( $stripped_shortcodes ) ) {
		$text = $stripped_shortcodes;
	}

	if ( $plain ) {
		$text = wp_strip_all_tags( $text, true );
		$collapsed = preg_replace( '/\s+/', ' ', $text );
		return trim( is_string( $collapsed ) ? $collapsed : $text );
	}

	return trim( wp_kses_post( $text ) );
}

/**
 * Format event description HTML for Feed/Carousel "Show Description" excerpt.
 *
 * Matches D4: keep safe HTML (paragraphs, breaks, lists), strip Divi shortcodes,
 * optionally truncate by character length, and convert bare newlines to <br>.
 *
 * @param int    $post_id      Event post ID.
 * @param int    $limit        Character limit (0 = no truncate). Applied to HTML string like D4.
 * @param string $fallback_html Optional HTML already loaded (e.g. API post_description).
 * @return string Safe HTML ready to echo (may be empty).
 */
function decm_format_event_description_excerpt_html( $post_id, $limit = 0, $fallback_html = '' ): string {
	$post_id = absint( $post_id );
	$html    = '';

	if ( $post_id > 0 && function_exists( 'decm_get_event_post_description' ) ) {
		$html = decm_get_event_post_description( $post_id, false );
	}

	if ( '' === trim( wp_strip_all_tags( (string) $html ) ) && is_string( $fallback_html ) && '' !== $fallback_html ) {
		$html = $fallback_html;
		$stripped_builder = preg_replace( '/\[\/?et_pb[^\]]*\]/s', '', $html );
		if ( is_string( $stripped_builder ) ) {
			$html = $stripped_builder;
		}
		$html = wp_kses_post( $html );
	}

	if ( function_exists( 'decm_event_page_unwrap_divi_layout_description' ) && '' !== $html ) {
		$unwrapped = decm_event_page_unwrap_divi_layout_description( $html );
		if ( '' !== trim( wp_strip_all_tags( (string) $unwrapped ) ) ) {
			$html = $unwrapped;
		}
	}

	$html = is_string( $html ) ? trim( $html ) : '';
	if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
		return '';
	}

	// D4: bare newlines → <br> when there are no block-level tags yet.
	if ( ! preg_match( '/<(p|div|br|li|h[1-6]|ul|ol|blockquote)\b/i', $html ) ) {
		$html = str_replace( array( "\r\n", "\r", "\n" ), '<br>', $html );
	}

	$limit = (int) $limit;
	if ( $limit > 0 && strlen( $html ) > $limit ) {
		$html = substr( $html, 0, $limit ) . '...';
		if ( function_exists( 'force_balance_tags' ) ) {
			$html = force_balance_tags( $html );
		}
	}

	return trim( wp_kses_post( $html ) );
}

/**
 * Details toggle map: attr key => hide-class slug, CSS selector, default.
 *
 * @return array<string, array{slug:string,selector:string,default:string}>
 */
function decm_event_display_details_toggle_map() {
	return array(
		'show_date_details' => array( 'slug' => 'date-details', 'selector' => '.event__date, .event__date_value', 'default' => 'on' ),
		'show_time_details' => array( 'slug' => 'time-details', 'selector' => '.event__time, .event__time_value', 'default' => 'on' ),
		'show_venue_details' => array( 'slug' => 'venue-details', 'selector' => '.event__venue, .event__venue_value', 'default' => 'on' ),
		'show_location' => array( 'slug' => 'location', 'selector' => '.event__location, .event__location_value', 'default' => 'off' ),
		'show_organizer_details' => array( 'slug' => 'organizer-details', 'selector' => '.event__organizer, .event__organizer_value', 'default' => 'on' ),
		'show_instructor_details' => array( 'slug' => 'instructor-details', 'selector' => '.event__instructor, .event__instructor_value', 'default' => 'off' ),
		'show_price' => array( 'slug' => 'price', 'selector' => '.event__price, .event__price_value', 'default' => 'on' ),
		'show_price_ticket' => array( 'slug' => 'price-ticket', 'selector' => '.event__ticket, .event__ticket_value', 'default' => 'on' ),
		'show_rsvp' => array( 'slug' => 'rsvp', 'selector' => '.event__rsvp, .event__rsvp_value', 'default' => 'on' ),
		'show_cat' => array( 'slug' => 'cat', 'selector' => '.event__category, .event__category_value', 'default' => 'on' ),
		'show_tags' => array( 'slug' => 'tags', 'selector' => '.event__tag, .event__tag_value', 'default' => 'on' ),
		'show_website' => array( 'slug' => 'website', 'selector' => '.event__website, .event__website_value', 'default' => 'on' ),
	);
}

/**
 * Resolve an on/off attr for a breakpoint with inherit chain.
 *
 * @param array<string,mixed> $attrs Module attrs.
 * @param string              $attr_key Attr name (e.g. show_price).
 * @param string              $breakpoint desktop|tablet|phone|...
 * @param string              $default on|off when unset.
 * @return string on|off
 */
function decm_event_display_resolve_on_off_attr( $attrs, $attr_key, $breakpoint = 'desktop', $default = 'off' ) {
	$inner = $attrs[ $attr_key ]['innerContent'] ?? array();
	if ( is_string( $inner ) && '' !== $inner ) {
		$decoded = json_decode( $inner, true );
		if ( is_array( $decoded ) ) {
			$inner = $decoded;
		}
	}
	if ( ! is_array( $inner ) ) {
		return $default;
	}

	$direct = decm_event_display_read_show_excerpt_value( $inner[ $breakpoint ] ?? '' );
	if ( '' !== $direct ) {
		return $direct;
	}

	$inherit_from = array(
		'phone'      => array( 'phoneWide', 'tablet', 'tabletWide', 'desktop' ),
		'phoneWide'  => array( 'tablet', 'tabletWide', 'desktop' ),
		'tablet'     => array( 'tabletWide', 'desktop' ),
		'tabletWide' => array( 'desktop' ),
		'desktop'    => array(),
		'widescreen' => array( 'desktop' ),
		'ultraWide'  => array( 'widescreen', 'desktop' ),
	);

	$chain = $inherit_from[ $breakpoint ] ?? array( 'desktop' );
	foreach ( $chain as $parent ) {
		$inherited = decm_event_display_read_show_excerpt_value( $inner[ $parent ] ?? '' );
		if ( '' !== $inherited ) {
			return $inherited;
		}
	}

	$desktop = decm_event_display_read_show_excerpt_value( $inner['desktop'] ?? '' );
	return '' !== $desktop ? $desktop : $default;
}

/**
 * Whether an on/off attr is on at any breakpoint.
 *
 * @param array<string,mixed> $attrs Module attrs.
 * @param string              $attr_key Attr name.
 * @param string              $default Default when unset.
 * @return bool
 */
function decm_event_display_on_off_attr_on_any_breakpoint( $attrs, $attr_key, $default = 'off' ) {
	$breakpoints = array( 'desktop', 'tablet', 'phone', 'phoneWide', 'tabletWide', 'widescreen', 'ultraWide' );
	foreach ( $breakpoints as $breakpoint ) {
		if ( 'on' === decm_event_display_resolve_on_off_attr( $attrs, $attr_key, $breakpoint, $default ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Hide classnames for one Details toggle.
 *
 * @param array<string,mixed> $attrs Module attrs.
 * @param string              $attr_key Attr name.
 * @param string              $slug Hide-class slug.
 * @param string              $default Default when unset.
 * @return array<int,string>
 */
function decm_get_on_off_attr_hide_classnames( $attrs, $attr_key, $slug, $default = 'off' ) {
	$breakpoints = array( 'desktop', 'tablet', 'phone', 'phoneWide', 'tabletWide', 'widescreen', 'ultraWide' );
	$classes     = array();
	foreach ( $breakpoints as $breakpoint ) {
		if ( 'on' !== decm_event_display_resolve_on_off_attr( $attrs, $attr_key, $breakpoint, $default ) ) {
			$classes[] = 'decm-hide-' . $slug . '-' . $breakpoint;
		}
	}
	return $classes;
}

/**
 * All Details toggle hide classnames for the module wrapper.
 *
 * @param array<string,mixed> $attrs Module attrs.
 * @return array<int,string>
 */
function decm_get_all_details_hide_classnames( $attrs ) {
	$classes = array();
	foreach ( decm_event_display_details_toggle_map() as $attr_key => $meta ) {
		$classes = array_merge(
			$classes,
			decm_get_on_off_attr_hide_classnames( $attrs, $attr_key, $meta['slug'], $meta['default'] )
		);
	}
	return $classes;
}

/**
 * CSS declarations that hide a Details row when the toggle is off for a breakpoint.
 *
 * @param array  $inner_content Attr innerContent.
 * @param string $selector      CSS selector (scoped).
 * @param string $attr_key      Attr name (for resolve).
 * @param string $default       Default when unset.
 * @return array<int, array<string,mixed>>
 */
function decm_build_on_off_attr_visibility_styles( array $inner_content, string $selector, string $attr_key, string $default = 'off' ) {
	if ( '' === $selector ) {
		return array();
	}

	$attrs    = array( $attr_key => array( 'innerContent' => $inner_content ) );
	$settings = array();

	if ( class_exists( '\ET\Builder\Framework\Breakpoint\Breakpoint' ) ) {
		$settings = \ET\Builder\Framework\Breakpoint\Breakpoint::get_style_breakpoint_settings();
	}

	if ( empty( $settings ) ) {
		$settings = array(
			'phone'   => array( 'maxWidth' => array( 'value' => '767px' ) ),
			'tablet'  => array(
				'minWidth' => array( 'value' => '768px' ),
				'maxWidth' => array( 'value' => '980px' ),
			),
			'desktop' => array( 'minWidth' => array( 'value' => '981px' ) ),
		);
	}

	$declarations = array();
	foreach ( $settings as $breakpoint => $config ) {
		if ( in_array( $breakpoint, array( 'desktopAbove', 'tabletOnly' ), true ) || ! is_array( $config ) ) {
			continue;
		}
		if ( 'on' === decm_event_display_resolve_on_off_attr( $attrs, $attr_key, $breakpoint, $default ) ) {
			continue;
		}
		$min      = isset( $config['minWidth']['value'] ) ? (string) $config['minWidth']['value'] : '';
		$max      = isset( $config['maxWidth']['value'] ) ? (string) $config['maxWidth']['value'] : '';
		$at_rules = decm_build_show_excerpt_media_query( $min, $max );
		if ( false === $at_rules ) {
			continue;
		}
		$declarations[] = array(
			'atRules'     => $at_rules,
			'selector'    => $selector,
			'declaration' => 'display: none !important;',
		);
	}
	return $declarations;
}

/**
 * Build Style::add batches for every Details toggle.
 *
 * @param array<string,mixed> $attrs Module attrs.
 * @param string              $order_class Module order class.
 * @return array<int, array{id_suffix:string,styles:array}>
 */
function decm_build_all_details_visibility_style_batches( $attrs, $order_class ) {
	$batches = array();
	if ( '' === $order_class ) {
		return $batches;
	}
	foreach ( decm_event_display_details_toggle_map() as $attr_key => $meta ) {
		$inner = $attrs[ $attr_key ]['innerContent'] ?? array();
		if ( ! is_array( $inner ) ) {
			$inner = array();
		}
		$parts = array_filter( array_map( 'trim', explode( ',', (string) $meta['selector'] ) ) );
		$scoped = array();
		foreach ( $parts as $part ) {
			$scoped[] = $order_class . ' ' . $part;
		}
		$selector = implode( ', ', $scoped );
		$styles   = decm_build_on_off_attr_visibility_styles( $inner, $selector, $attr_key, $meta['default'] );
		if ( ! empty( $styles ) ) {
			$batches[] = array(
				'id_suffix' => 'show-' . $meta['slug'] . '-visibility',
				'styles'    => $styles,
			);
		}
	}
	return $batches;
}

/**
 * Read raw innerContent string for a breakpoint (labels / text).
 *
 * @param array<string,mixed> $attrs Module attrs.
 * @param string              $attr_key Attr name.
 * @param string              $breakpoint Breakpoint key.
 * @return string
 */
function decm_event_display_read_inner_content_raw( $attrs, $attr_key, $breakpoint = 'desktop' ) {
	$inner = $attrs[ $attr_key ]['innerContent'] ?? array();
	if ( ! is_array( $inner ) ) {
		return '';
	}
	$bucket = $inner[ $breakpoint ] ?? null;
	if ( is_array( $bucket ) && isset( $bucket['value'] ) ) {
		return is_string( $bucket['value'] ) ? $bucket['value'] : (string) $bucket['value'];
	}
	if ( is_string( $bucket ) ) {
		return $bucket;
	}
	return '';
}

/**
 * Params keys for responsive on/off attrs (desktop + suffixes) for AJAX hidden fields.
 *
 * @param array<string,mixed> $attrs Module attrs.
 * @param string              $attr_key Attr name.
 * @param string              $default Default desktop when empty.
 * @return array<string,string>
 */
function decm_event_display_responsive_on_off_params( $attrs, $attr_key, $default = 'off' ) {
	$desktop = decm_event_display_resolve_on_off_attr( $attrs, $attr_key, 'desktop', $default );
	$any     = decm_event_display_on_off_attr_on_any_breakpoint( $attrs, $attr_key, $default );
	return array(
		$attr_key                    => $desktop,
		$attr_key . '_tablet'         => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'tablet' ),
		$attr_key . '_phone'          => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'phone' ),
		$attr_key . '_phone_wide'     => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'phoneWide' ),
		$attr_key . '_tablet_wide'    => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'tabletWide' ),
		$attr_key . '_widescreen'     => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'widescreen' ),
		$attr_key . '_ultra_wide'     => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'ultraWide' ),
		$attr_key . '_render'         => $any ? 'on' : 'off',
	);
}

/**
 * Params keys for responsive text labels.
 *
 * @param array<string,mixed> $attrs Module attrs.
 * @param string              $attr_key Attr name.
 * @param string              $desktop_value Already-resolved desktop display value.
 * @return array<string,string>
 */
function decm_event_display_responsive_label_params( $attrs, $attr_key, $desktop_value = '' ) {
	return array(
		$attr_key                 => $desktop_value,
		$attr_key . '_tablet'      => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'tablet' ),
		$attr_key . '_phone'       => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'phone' ),
		$attr_key . '_phone_wide'  => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'phoneWide' ),
		$attr_key . '_tablet_wide' => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'tabletWide' ),
		$attr_key . '_widescreen'  => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'widescreen' ),
		$attr_key . '_ultra_wide'  => decm_event_display_read_inner_content_raw( $attrs, $attr_key, 'ultraWide' ),
	);
}
