<?php
/**
 * Frontend config builder for Event Calendar module instances.
 *
 * @package MEE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Unwrap nested Divi innerContent `{ value: ... }` nodes.
 *
 * @param mixed $raw Raw breakpoint value.
 * @return mixed
 */
function decm_event_calendar_unwrap_inner_value( $raw ) {
	$guard = 0;
	while ( is_array( $raw ) && array_key_exists( 'value', $raw ) && $guard < 5 ) {
		$raw = $raw['value'];
		++$guard;
	}
	return $raw;
}

/**
 * Read one innerContent breakpoint value, or null when it is unset.
 *
 * @param array  $inner      innerContent array.
 * @param string $breakpoint desktop|tablet|phone.
 * @return mixed|null
 */
function decm_event_calendar_read_breakpoint_value( $inner, $breakpoint ) {
	if ( ! is_array( $inner ) || ! array_key_exists( $breakpoint, $inner ) ) {
		return null;
	}

	$node = $inner[ $breakpoint ];
	if ( is_array( $node ) && array_key_exists( 'value', $node ) ) {
		return decm_event_calendar_unwrap_inner_value( $node['value'] );
	}

	if ( ! is_array( $node ) ) {
		return $node;
	}

	return null;
}

/**
 * Flatten module attrs to desktop plus `_tablet` / `_phone` keys.
 *
 * Empty tablet/phone stay empty so JS/PHP can inherit like Events Count.
 *
 * @param array $attrs Module attrs.
 * @return array
 */
function decm_event_calendar_flatten_module_attrs( $attrs ) {
	$flattened = array(
		'venues'     => '',
		'organizers' => '',
		'categories' => '',
	);

	if ( ! is_array( $attrs ) ) {
		return $flattened;
	}

	foreach ( $attrs as $key => $value ) {
		if ( ! is_array( $value ) || ! isset( $value['innerContent'] ) || ! is_array( $value['innerContent'] ) ) {
			continue;
		}

		$inner   = $value['innerContent'];
		$desktop = decm_event_calendar_read_breakpoint_value( $inner, 'desktop' );
		if ( null === $desktop && array_key_exists( 'value', $inner ) ) {
			$desktop = decm_event_calendar_unwrap_inner_value( $inner['value'] );
		}
		if ( null !== $desktop ) {
			$flattened[ $key ] = $desktop;
		}

		$tablet = decm_event_calendar_read_breakpoint_value( $inner, 'tablet' );
		$phone  = decm_event_calendar_read_breakpoint_value( $inner, 'phone' );
		$flattened[ $key . '_tablet' ] = null === $tablet ? '' : $tablet;
		$flattened[ $key . '_phone' ]  = null === $phone ? '' : $phone;

		if ( 'DaysoftheWeek' === $key ) {
			if ( null !== $desktop ) {
				$flattened['day_of_the_week_name'] = $desktop;
			}
			$flattened['day_of_the_week_name_tablet'] = null === $tablet ? '' : $tablet;
			$flattened['day_of_the_week_name_phone']  = null === $phone ? '' : $phone;
		}
	}

	return $flattened;
}

/**
 * Resolve a responsive value: empty tablet/phone inherit the next larger breakpoint.
 *
 * @param mixed  $desktop     Desktop value.
 * @param mixed  $tablet      Tablet value.
 * @param mixed  $phone       Phone value.
 * @param string $device_type desktop|tablet|phone.
 * @return mixed
 */
function decm_event_calendar_resolve_responsive_value( $desktop, $tablet, $phone, $device_type ) {
	$normalize = static function ( $value ) {
		if ( is_bool( $value ) ) {
			return $value ? 'on' : 'off';
		}
		if ( is_scalar( $value ) ) {
			return trim( (string) $value );
		}
		return $value;
	};

	$desktop = $normalize( $desktop );
	$tablet  = $normalize( $tablet );
	$phone   = $normalize( $phone );
	$empty   = static function ( $value ) {
		return null === $value || '' === $value;
	};

	if ( 'phone' === $device_type ) {
		if ( ! $empty( $phone ) ) {
			return $phone;
		}
		if ( ! $empty( $tablet ) ) {
			return $tablet;
		}
		return $desktop;
	}

	if ( 'tablet' === $device_type ) {
		return $empty( $tablet ) ? $desktop : $tablet;
	}

	return $desktop;
}

/**
 * Detect tablet vs phone from the user agent (Event Display pattern).
 *
 * @return string tablet|phone|desktop
 */
function decm_event_calendar_detect_device_type_from_ua() {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';

	$is_tablet = (
		false !== strpos( $ua, 'ipad' )
		|| false !== strpos( $ua, 'tablet' )
		|| ( false !== strpos( $ua, 'android' ) && false === strpos( $ua, 'mobile' ) )
		|| false !== strpos( $ua, 'playbook' )
		|| false !== strpos( $ua, 'kindle' )
	);

	if ( $is_tablet ) {
		return 'tablet';
	}

	if ( function_exists( 'wp_is_mobile' ) && wp_is_mobile() ) {
		return 'phone';
	}

	return 'desktop';
}

/**
 * Pick desktop/tablet/phone from layout width, with a mobile UA fallback.
 *
 * Widths match Events Count: phone <= 767, tablet 768-1024, desktop > 1024.
 * Real phones sometimes report a desktop layout width; if width looks desktop
 * but the UA is mobile, use the UA so Hide Past Events can still differ.
 *
 * @param int $viewport_width CSS pixel width from the browser.
 * @return string desktop|tablet|phone
 */
function decm_event_calendar_detect_device_type( $viewport_width = 0 ) {
	$viewport_width = absint( $viewport_width );

	if ( $viewport_width > 0 ) {
		if ( $viewport_width <= 767 ) {
			return 'phone';
		}
		if ( $viewport_width <= 1024 ) {
			return 'tablet';
		}
		if ( function_exists( 'wp_is_mobile' ) && wp_is_mobile() ) {
			return decm_event_calendar_detect_device_type_from_ua();
		}
		return 'desktop';
	}

	return decm_event_calendar_detect_device_type_from_ua();
}

/**
 * Resolve Hide Past Events from desktop/tablet/phone request values.
 *
 * @param string $desktop        Desktop on/off.
 * @param string $tablet         Tablet on/off or empty inherit.
 * @param string $phone          Phone on/off or empty inherit.
 * @param int    $viewport_width Browser layout width.
 * @return string on|off
 */
function decm_event_calendar_resolve_hide_past_event( $desktop, $tablet, $phone, $viewport_width = 0 ) {
	$token = static function ( $value ) {
		if ( is_bool( $value ) || is_int( $value ) ) {
			return $value ? 'on' : 'off';
		}
		$value = strtolower( trim( (string) $value ) );
		if ( '' === $value ) {
			return '';
		}
		return in_array( $value, array( 'on', 'true', 'yes', '1' ), true ) ? 'on' : 'off';
	};

	$resolved = decm_event_calendar_resolve_responsive_value(
		$token( $desktop ),
		$token( $tablet ),
		$token( $phone ),
		decm_event_calendar_detect_device_type( $viewport_width )
	);

	return 'on' === $resolved ? 'on' : 'off';
}

/**
 * Normalize hidden weekday indices from D4 pipe-delimited or D5 array formats.
 *
 * @param mixed $hidden_day Raw hidden_day attr value.
 * @return int[]
 */
function decm_event_calendar_normalize_hidden_days( $hidden_day ) {
	if ( is_string( $hidden_day ) ) {
		$maybe_json = json_decode( $hidden_day, true );
		if ( is_array( $maybe_json ) ) {
			$hidden_day = $maybe_json;
		}
	}

	if ( is_array( $hidden_day ) ) {
		$as_flags = 7 === count( $hidden_day );
		if ( $as_flags ) {
			foreach ( $hidden_day as $flag ) {
				$normalized = strtolower( trim( (string) $flag ) );
				if ( ! in_array( $normalized, array( 'on', 'off', '1', '0', '' ), true ) ) {
					$as_flags = false;
					break;
				}
			}
		}
		if ( $as_flags ) {
			$result = array();
			foreach ( $hidden_day as $index => $flag ) {
				$normalized = strtolower( trim( (string) $flag ) );
				if ( in_array( $normalized, array( 'on', '1' ), true ) ) {
					$result[] = (int) $index;
				}
			}
			return $result;
		}

		return array_values(
			array_map(
				'intval',
				array_filter( $hidden_day, static function ( $day ) {
					return is_numeric( $day );
				} )
			)
		);
	}

	if ( ! is_string( $hidden_day ) || '' === $hidden_day ) {
		return array();
	}

	if ( false !== strpos( $hidden_day, '|' ) ) {
		$flags  = explode( '|', $hidden_day );
		$result = array();
		foreach ( $flags as $index => $flag ) {
			if ( in_array( (string) $flag, array( '1', 'on' ), true ) ) {
				$result[] = (int) $index;
			}
		}
		return $result;
	}

	$parts = array_map( 'trim', explode( ',', $hidden_day ) );
	return array_values(
		array_map(
			'intval',
			array_filter( $parts, 'is_numeric' )
		)
	);
}

/**
 * Read a responsive decoration color (background or font) from module attrs.
 *
 * @param array  $decoration_attr Decoration attr tree.
 * @param string $path            'color' for background, or font leaf key.
 * @return string
 */
function decm_event_calendar_get_responsive_decoration_color( $decoration_attr, $path = 'color' ) {
	if ( ! is_array( $decoration_attr ) ) {
		return '';
	}

	$breakpoints = array( 'desktop', 'tablet', 'phone' );
	foreach ( $breakpoints as $breakpoint ) {
		if ( ! isset( $decoration_attr[ $breakpoint ]['value'] ) ) {
			continue;
		}
		$value = $decoration_attr[ $breakpoint ]['value'];
		if ( 'color' === $path && is_array( $value ) && ! empty( $value['color'] ) && is_string( $value['color'] ) ) {
			return $value['color'];
		}
		if ( is_array( $value ) && ! empty( $value['color'] ) && is_string( $value['color'] ) ) {
			return $value['color'];
		}
		if ( is_string( $value ) && '' !== $value ) {
			return $value;
		}
	}

	return '';
}

/**
 * Read a decoration background color from a named module attr.
 *
 * @param array  $module_attrs Full module attrs.
 * @param string $attr_name    Attribute key.
 * @return string
 */
function decm_event_calendar_get_attr_background_color( $module_attrs, $attr_name ) {
	$decoration = $module_attrs[ $attr_name ]['decoration']['background'] ?? array();
	$color = decm_event_calendar_get_responsive_decoration_color( is_array( $decoration ) ? $decoration : array(), 'color' );
	return decm_event_calendar_sanitize_design_color( $color );
}

/**
 * Read a decoration font color from a named module attr.
 *
 * @param array  $module_attrs Full module attrs.
 * @param string $attr_name    Attribute key.
 * @return string
 */
function decm_event_calendar_get_attr_font_color( $module_attrs, $attr_name ) {
	$font_attr = $module_attrs[ $attr_name ]['decoration']['font'] ?? array();
	$font_attr = is_array( $font_attr ) ? $font_attr : array();

	$font_color = '';
	if ( isset( $font_attr['font'] ) && is_array( $font_attr['font'] ) ) {
		$font_color = decm_event_calendar_get_responsive_decoration_color( $font_attr['font'], 'color' );
	}
	if ( '' === $font_color ) {
		$font_color = decm_event_calendar_get_responsive_decoration_color( $font_attr, 'color' );
	}

	return decm_event_calendar_sanitize_design_color( $font_color );
}

/**
 * Read border width + color from a decoration.border attr (all sides / desktop).
 *
 * @param array  $module_attrs Full module attrs.
 * @param string $attr_name    Attribute key.
 * @return array{width: string, color: string}
 */
function decm_event_calendar_get_attr_border_styles( $module_attrs, $attr_name ) {
	$border = $module_attrs[ $attr_name ]['decoration']['border'] ?? array();
	$border = is_array( $border ) ? $border : array();
	$width  = '';
	$color  = '';
	$radius = array(
		'topLeft'     => '',
		'topRight'    => '',
		'bottomRight' => '',
		'bottomLeft'  => '',
	);

	$breakpoints = array( 'desktop', 'tablet', 'phone' );
	foreach ( $breakpoints as $breakpoint ) {
		$value  = $border[ $breakpoint ]['value'] ?? null;
		$styles = is_array( $value ) ? ( $value['border'] ?? $value ) : null;
		if ( ! is_array( $styles ) ) {
			continue;
		}
		// Divi 5 shape: styles.all.width / styles.all.color
		$all = $styles['styles']['all'] ?? $styles['all'] ?? null;
		if ( ! is_array( $all ) ) {
			$all = $styles;
		}
		if ( '' === $width && ! empty( $all['width'] ) && is_string( $all['width'] ) ) {
			$width = $all['width'];
		}
		if ( '' === $color && ! empty( $all['color'] ) && is_string( $all['color'] ) ) {
			$color = decm_event_calendar_sanitize_design_color( $all['color'] );
		}
		// Radius lives on value.radius (BorderGroup) — required for FE/VB day-cell rounding.
		$radius_node = array();
		if ( is_array( $value ) && isset( $value['radius'] ) && is_array( $value['radius'] ) ) {
			$radius_node = $value['radius'];
		} elseif ( isset( $styles['radius'] ) && is_array( $styles['radius'] ) ) {
			$radius_node = $styles['radius'];
		}
		foreach ( array( 'topLeft', 'topRight', 'bottomRight', 'bottomLeft' ) as $corner ) {
			if ( '' !== $radius[ $corner ] ) {
				continue;
			}
			if ( ! isset( $radius_node[ $corner ] ) || ( ! is_string( $radius_node[ $corner ] ) && ! is_numeric( $radius_node[ $corner ] ) ) ) {
				continue;
			}
			$raw = is_numeric( $radius_node[ $corner ] ) ? $radius_node[ $corner ] . 'px' : trim( (string) $radius_node[ $corner ] );
			if ( '' === $raw || '0' === $raw || '0px' === $raw ) {
				// Treat unset / zero radius as empty so we don't force separate-only for 0px.
				continue;
			}
			$radius[ $corner ] = preg_match( '/^\d+(\.\d+)?$/', $raw ) ? $raw . 'px' : sanitize_text_field( $raw );
		}
		if ( '' !== $width || '' !== $color || '' !== $radius['topLeft'] || '' !== $radius['topRight'] || '' !== $radius['bottomRight'] || '' !== $radius['bottomLeft'] ) {
			break;
		}
	}

	return array(
		'width'  => is_string( $width ) ? $width : '',
		'color'  => is_string( $color ) ? $color : '',
		'radius' => $radius,
	);
}

/**
 * Days-of-week design values for frontend JS + scoped inline CSS.
 *
 * @param array $module_attrs Full module attrs from the block.
 * @return array{week_background_color: string, week_font_color: string, week_border_width: string, week_border_color: string, week_border_radius: array}
 */
function decm_event_calendar_get_days_of_week_design_for_frontend( $module_attrs ) {
	$module_attrs = is_array( $module_attrs ) ? $module_attrs : array();
	$border       = decm_event_calendar_get_attr_border_styles( $module_attrs, 'DaysoftheWeek' );

	return array(
		'week_background_color' => decm_event_calendar_get_attr_background_color( $module_attrs, 'DaysoftheWeek' ),
		'week_font_color'       => decm_event_calendar_get_attr_font_color( $module_attrs, 'DaysoftheWeek' ),
		'week_border_width'     => $border['width'],
		'week_border_color'     => $border['color'],
		'week_border_radius'    => $border['radius'],
	);
}

/**
 * Build one CSS rule when declarations exist.
 *
 * @param array|string $selectors    CSS selectors (array, or a single selector string).
 * @param array        $declarations Property:value strings (already include !important).
 * @return string
 */
function decm_event_calendar_build_css_rule( $selectors, $declarations ) {
	if ( is_string( $selectors ) ) {
		$selectors = array( $selectors );
	}
	if ( ! is_array( $selectors ) || ! is_array( $declarations ) ) {
		return '';
	}

	$selectors    = array_filter( array_map( 'strval', $selectors ) );
	$declarations = array_filter( array_map( 'strval', $declarations ) );
	if ( empty( $selectors ) || empty( $declarations ) ) {
		return '';
	}

	return implode( ',', $selectors ) . '{' . implode( ';', $declarations ) . ';}';
}

/**
 * Prefix selectors with a calendar mount id.
 *
 * @param string $mount_id Sanitized mount id (no leading #).
 * @param array  $suffixes Descendant selectors.
 * @return array
 */
function decm_event_calendar_prefix_mount_selectors( $mount_id, array $suffixes ) {
	$prefixed = array();
	foreach ( $suffixes as $suffix ) {
		$suffix     = ltrim( (string) $suffix );
		$prefixed[] = '#' . $mount_id . ' ' . $suffix;
	}
	return $prefixed;
}

/**
 * Scoped inline CSS for calendar chrome + events (FC v4 renders after page load).
 *
 * @param array  $module_attrs      Full module attrs.
 * @param string $calendar_mount_id Unique mount element id.
 * @return string Safe CSS rules (no style tag wrapper).
 */
function decm_event_calendar_get_days_of_week_inline_css( $module_attrs, $calendar_mount_id ) {
	$module_attrs = is_array( $module_attrs ) ? $module_attrs : array();
	$mount_id     = sanitize_html_class( (string) $calendar_mount_id );
	if ( '' === $mount_id ) {
		return '';
	}

	$css = '';

	$dow           = decm_event_calendar_get_days_of_week_design_for_frontend( $module_attrs );
	$dow_bg        = $dow['week_background_color'];
	$dow_fg        = $dow['week_font_color'];
	$dow_border_w  = $dow['week_border_width'];
	$dow_border_c  = $dow['week_border_color'];
	// DOW colors come from Design → Days of the Week (module.json defaults).
	// Only print when Design values are present — never hardcode brand colors here.
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array(
				'.fc-day-header',
				'.fc-head-container .fc-day-header',
				'th.fc-col-header-cell',
			)
		),
		array_filter(
			array(
				'padding:9px 0!important',
				'vertical-align:middle!important',
				'' !== $dow_bg ? 'background-color:' . $dow_bg . '!important' : '',
				'' !== $dow_bg ? 'background-image:none!important' : '',
				'' !== $dow_border_w ? 'border-width:' . $dow_border_w . '!important' : '',
				( '' !== $dow_border_w || '' !== $dow_border_c ) ? 'border-style:solid!important' : '',
				'' !== $dow_border_c ? 'border-color:' . $dow_border_c . '!important' : '',
			)
		)
	);
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array(
				'.fc-day-header',
				'.fc-day-header span',
				'.fc-day-header a',
				'th.fc-col-header-cell',
				'th.fc-col-header-cell a',
				'a.fc-col-header-cell-cushion',
			)
		),
		array_filter(
			array(
				'' !== $dow_fg ? 'color:' . $dow_fg . '!important' : '',
			)
		)
	);
	// List day bars keep soft dark text on gray — do not inherit Days of the Week
	// white (month header) font color or list headings go invisible.
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array(
				'.fc-list-heading td',
				'.fc-list-heading-main',
				'.fc-list-heading-alt',
				'a.fc-list-heading-main',
				'a.fc-list-heading-alt',
				'.fc-list-day-text',
				'.fc-list-day-side-text',
				'.fc-list-day-cushion',
			)
		),
		array(
			'font-weight:700!important',
		)
	);
	// Days of the Week: collapse for soft 1px product grid; separate when DOW radius is set.
	$dow_radius     = is_array( $dow['week_border_radius'] ?? null ) ? $dow['week_border_radius'] : array();
	$dow_has_radius = '' !== ( $dow_radius['topLeft'] ?? '' )
		|| '' !== ( $dow_radius['topRight'] ?? '' )
		|| '' !== ( $dow_radius['bottomRight'] ?? '' )
		|| '' !== ( $dow_radius['bottomLeft'] ?? '' );
	$dow_has_border = '' !== $dow_border_w || '' !== $dow_border_c || $dow_has_radius;
	$css           .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array(
				'.fc-head table',
				'.fc-head .fc-row > table',
				'table.fc-col-header',
			)
		),
		array(
			$dow_has_radius
				? 'border-collapse:separate!important'
				: 'border-collapse:collapse!important',
			$dow_has_radius
				? 'border-spacing:4px!important'
				: 'border-spacing:0!important',
			'margin:0!important',
		)
	);
	if ( $dow_has_border ) {
		$dow_cell_decls = array_filter(
			array(
				'' !== $dow_border_c ? 'border-color:' . $dow_border_c . '!important' : '',
				( '' !== $dow_border_w || '' !== $dow_border_c ) ? 'border-style:solid!important' : '',
			)
		);
		if ( '' !== $dow_border_w ) {
			$dow_cell_decls[] = 'border-top-width:0!important';
			$dow_cell_decls[] = 'border-left-width:0!important';
			$dow_cell_decls[] = 'border-right-width:' . $dow_border_w . '!important';
			$dow_cell_decls[] = 'border-bottom-width:' . $dow_border_w . '!important';
		}
		if ( $dow_has_radius ) {
			$dow_cell_decls[] = 'overflow:hidden';
			if ( '' !== ( $dow_radius['topLeft'] ?? '' ) ) {
				$dow_cell_decls[] = 'border-top-left-radius:' . $dow_radius['topLeft'] . '!important';
			}
			if ( '' !== ( $dow_radius['topRight'] ?? '' ) ) {
				$dow_cell_decls[] = 'border-top-right-radius:' . $dow_radius['topRight'] . '!important';
			}
			if ( '' !== ( $dow_radius['bottomRight'] ?? '' ) ) {
				$dow_cell_decls[] = 'border-bottom-right-radius:' . $dow_radius['bottomRight'] . '!important';
			}
			if ( '' !== ( $dow_radius['bottomLeft'] ?? '' ) ) {
				$dow_cell_decls[] = 'border-bottom-left-radius:' . $dow_radius['bottomLeft'] . '!important';
			}
		}
		$css .= decm_event_calendar_build_css_rule(
			decm_event_calendar_prefix_mount_selectors(
				$mount_id,
				array( '.fc-day-header', '.fc-head-container th.fc-day-header', 'th.fc-col-header-cell' )
			),
			$dow_cell_decls
		);
		if ( '' !== $dow_border_w ) {
			$css .= decm_event_calendar_build_css_rule(
				decm_event_calendar_prefix_mount_selectors(
					$mount_id,
					array(
						'.fc-day-header:first-child',
						'.fc-head-container th.fc-day-header:first-child',
						'th.fc-col-header-cell:first-child',
					)
				),
				array( 'border-left-width:' . $dow_border_w . '!important' )
			);
			$css .= decm_event_calendar_build_css_rule(
				decm_event_calendar_prefix_mount_selectors(
					$mount_id,
					array( '.fc-day-header', '.fc-head-container th.fc-day-header', 'th.fc-col-header-cell' )
				),
				array( 'border-top-width:' . $dow_border_w . '!important' )
			);
		}
	}

	// Calendar day cell backgrounds + borders (D4 calendar_border_* parity).
	$days_bg     = decm_event_calendar_get_attr_background_color( $module_attrs, 'CalendarsDaysBackgroundColor' );
	$past_bg     = decm_event_calendar_get_attr_background_color( $module_attrs, 'PastCalendarsDaysBackgroundColor' );
	$current_bg  = decm_event_calendar_get_attr_background_color( $module_attrs, 'CurrentCalendarsDaysBackgroundColor' );
	$days_font   = decm_event_calendar_get_attr_font_color( $module_attrs, 'CalendarDays' );
	$days_border = decm_event_calendar_get_attr_border_styles( $module_attrs, 'CalendarsDaysBackgroundColor' );

	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array(
				'td.fc-day.fc-past',
				'td.fc-day.fc-future',
				'td.fc-day.fc-day-past',
				'td.fc-day.fc-day-future',
			)
		),
		array_filter(
			array(
				'' !== $days_bg ? 'background-color:' . $days_bg . '!important' : '',
			)
		)
	);
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array( 'td.fc-day.fc-past', 'td.fc-day.fc-day-past' )
		),
		array_filter(
			array(
				'' !== $past_bg ? 'background-color:' . $past_bg . '!important' : '',
			)
		)
	);
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array( 'td.fc-day.fc-today', 'td.fc-day.fc-day-today' )
		),
		array_filter(
			array(
				'' !== $current_bg ? 'background-color:' . $current_bg . '!important' : '',
			)
		)
	);
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array( '.fc-day-number', '.fc-daygrid-day-number', '.fc-day-top' )
		),
		array_filter(
			array(
				'' !== $days_font ? 'color:' . $days_font . '!important' : '',
			)
		)
	);
	// Day-cell borders (D4 calendar_border_* parity).
	// Soft default / no radius: collapse for thin 1px product grid.
	// With radius: separate + spacing + full border box so stroke follows rounded cells.
	$days_radius       = is_array( $days_border['radius'] ?? null ) ? $days_border['radius'] : array();
	$days_has_radius   = '' !== ( $days_radius['topLeft'] ?? '' )
		|| '' !== ( $days_radius['topRight'] ?? '' )
		|| '' !== ( $days_radius['bottomRight'] ?? '' )
		|| '' !== ( $days_radius['bottomLeft'] ?? '' );
	$days_has_border   = '' !== $days_border['width'] || '' !== $days_border['color'] || $days_has_radius;
	if ( $days_has_border ) {
		$css    .= decm_event_calendar_build_css_rule(
			decm_event_calendar_prefix_mount_selectors(
				$mount_id,
				array( '.fc-bg table', '.fc-scrollgrid-sync-table', 'table.fc-scrollgrid-sync-table' )
			),
			array(
				$days_has_radius
					? 'border-collapse:separate!important'
					: 'border-collapse:collapse!important',
				$days_has_radius
					? 'border-spacing:4px!important'
					: 'border-spacing:0!important',
			)
		);

		$cell_decls = array_filter(
			array(
				'' !== $days_border['color'] ? 'border-color:' . $days_border['color'] . '!important' : '',
				( '' !== $days_border['width'] || '' !== $days_border['color'] ) ? 'border-style:solid!important' : '',
			)
		);
		if ( '' !== $days_border['width'] ) {
			$w = $days_border['width'];
			if ( $days_has_radius ) {
				// Full box so border follows border-radius on every corner.
				$cell_decls[] = 'border-width:' . $w . '!important';
			} else {
				$cell_decls[] = 'border-top-width:0!important';
				$cell_decls[] = 'border-left-width:0!important';
				$cell_decls[] = 'border-right-width:' . $w . '!important';
				$cell_decls[] = 'border-bottom-width:' . $w . '!important';
			}
		}
		if ( $days_has_radius ) {
			$cell_decls[] = 'overflow:hidden';
			if ( '' !== ( $days_radius['topLeft'] ?? '' ) ) {
				$cell_decls[] = 'border-top-left-radius:' . $days_radius['topLeft'] . '!important';
			}
			if ( '' !== ( $days_radius['topRight'] ?? '' ) ) {
				$cell_decls[] = 'border-top-right-radius:' . $days_radius['topRight'] . '!important';
			}
			if ( '' !== ( $days_radius['bottomRight'] ?? '' ) ) {
				$cell_decls[] = 'border-bottom-right-radius:' . $days_radius['bottomRight'] . '!important';
			}
			if ( '' !== ( $days_radius['bottomLeft'] ?? '' ) ) {
				$cell_decls[] = 'border-bottom-left-radius:' . $days_radius['bottomLeft'] . '!important';
			}
		}
		$css .= decm_event_calendar_build_css_rule(
			decm_event_calendar_prefix_mount_selectors(
				$mount_id,
				array( '.fc-bg td.fc-day', 'td.fc-daygrid-day' )
			),
			$cell_decls
		);
		if ( '' !== $days_border['width'] && ! $days_has_radius ) {
			$w = $days_border['width'];
			$css .= decm_event_calendar_build_css_rule(
				decm_event_calendar_prefix_mount_selectors(
					$mount_id,
					array(
						'.fc-bg td.fc-day:first-child',
						'td.fc-daygrid-day:first-child',
					)
				),
				array( 'border-left-width:' . $w . '!important' )
			);
			$css .= decm_event_calendar_build_css_rule(
				decm_event_calendar_prefix_mount_selectors(
					$mount_id,
					array(
						'.fc-row.fc-week:first-child .fc-bg td.fc-day',
						'.fc-daygrid-body tr:first-child td.fc-daygrid-day',
					)
				),
				array( 'border-top-width:' . $w . '!important' )
			);
		}
		// Never put border-width on .fc-week — it stacks with cell borders.
		$css .= decm_event_calendar_build_css_rule(
			decm_event_calendar_prefix_mount_selectors(
				$mount_id,
				array( '.fc-week', '.fc-row.fc-week' )
			),
			array_filter(
				array(
					'border-width:0!important',
					'' !== $days_border['color'] ? 'border-color:' . $days_border['color'] . '!important' : '',
				)
			)
		);
	}

	// Structural FE ↔ VB chrome (does not force Design colors).
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array( '.fc-ltr .fc-dayGrid-view .fc-day-top .fc-day-number' )
		),
		array( 'float:left' )
	);
	// Fade other-month numbers only — never force transparent cell bg (Design Past Days / borders must apply).
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array( 'td.fc-other-month' )
		),
		array( 'opacity:1' )
	);
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array( 'td.fc-other-month .fc-day-number', '.fc-day-top.fc-other-month' )
		),
		array( 'opacity:0.35' )
	);

	$nav_bg = decm_event_calendar_get_attr_background_color( $module_attrs, 'NavigationButtons' );
	$nav_fg = decm_event_calendar_get_attr_font_color( $module_attrs, 'NavigationButtons' );
	// Expose Design nav colors as CSS vars on the mount (no brand hardcode); buttons consume vars.
	if ( '' !== $nav_bg || '' !== $nav_fg ) {
		$css .= decm_event_calendar_build_css_rule(
			array( '#' . $mount_id . '.decm-calendar-mount', '#' . $mount_id ),
			array_filter(
				array(
					'' !== $nav_bg ? '--decm-nav-btn-bg:' . $nav_bg : '',
					'' !== $nav_bg ? '--decm-nav-btn-border:' . $nav_bg : '',
					'' !== $nav_bg ? '--fc-button-bg-color:' . $nav_bg : '',
					'' !== $nav_bg ? '--fc-button-border-color:' . $nav_bg : '',
					'' !== $nav_fg ? '--decm-nav-btn-fg:' . $nav_fg : '',
					'' !== $nav_fg ? '--fc-button-text-color:' . $nav_fg : '',
				)
			)
		);
	}
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array( '.fc-today-button', '.fc-prev-button', '.fc-next-button' )
		),
		array_filter(
			array(
				'' !== $nav_bg ? 'background-color:' . $nav_bg . '!important' : '',
				'' !== $nav_fg ? 'color:' . $nav_fg . '!important' : '',
			)
		)
	);

	$view_bg       = decm_event_calendar_get_attr_background_color( $module_attrs, 'ViewButtons' );
	$view_fg       = decm_event_calendar_get_attr_font_color( $module_attrs, 'ViewButtons' );
	$view_suffixes = array(
		'.fc-dayGridMonth-button',
		'.fc-timeGridWeek-button',
		'.fc-timeGridDay-button',
		'.fc-listWeek-button',
		'.fc-listMonth-button',
		'.fc-listYear-button',
	);
	// Button colors come from Design (module.json defaults). Only set vars when Design has values.
	$current_bg = decm_event_calendar_get_attr_background_color( $module_attrs, 'CurrentViewButtons' );
	$current_fg = decm_event_calendar_get_attr_font_color( $module_attrs, 'CurrentViewButtons' );
	$css       .= decm_event_calendar_build_css_rule(
		array( '#' . $mount_id ),
		array_filter(
			array(
				'' !== $view_bg ? '--decm-view-btn-bg:' . $view_bg : '',
				'' !== $view_fg ? '--decm-view-btn-fg:' . $view_fg : '',
				'' !== $current_bg ? '--decm-current-view-btn-bg:' . $current_bg : '',
				'' !== $current_fg ? '--decm-current-view-btn-fg:' . $current_fg : '',
				'' !== $nav_bg ? '--decm-nav-btn-bg:' . $nav_bg : '',
				'' !== $nav_fg ? '--decm-nav-btn-fg:' . $nav_fg : '',
			)
		)
	);
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors( $mount_id, $view_suffixes ),
		array_filter(
			array(
				'' !== $view_bg ? 'background-color:' . $view_bg . '!important' : '',
				'' !== $view_fg ? 'color:' . $view_fg . '!important' : '',
			)
		)
	);

	$current_suffixes = array();
	foreach ( $view_suffixes as $suffix ) {
		$current_suffixes[] = $suffix . '.fc-button-active';
		$current_suffixes[] = $suffix . '.fc-button-primary.fc-button-active';
	}
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors( $mount_id, $current_suffixes ),
		array_filter(
			array(
				'' !== $current_bg ? 'background-color:' . $current_bg . '!important' : '',
				'' !== $current_fg ? 'color:' . $current_fg . '!important' : '',
				'' !== $current_bg ? 'border-color:' . $current_bg . '!important' : '',
			)
		)
	);

	$event_bg = decm_event_calendar_get_attr_background_color( $module_attrs, 'eventStyle' );
	$event_fg = decm_event_calendar_get_attr_font_color( $module_attrs, 'eventStyle' );
	$css     .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array(
				'.fc-event:not(.fc-list-event):not(.fc-list-item)',
				'a.fc-event:not(.fc-list-event)',
				'.fc-h-event',
				'.fc-h-event .fc-event-main',
			)
		),
		array_filter(
			array(
				'' !== $event_bg ? 'background-color:' . $event_bg . '!important' : '',
				'' !== $event_bg ? 'border-color:' . $event_bg . '!important' : '',
			)
		)
	);
	$css     .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array(
				'.fc-list-event > td',
				'.fc-list-item > td',
				'tr.decm-list-event-row',
				'tr.decm-list-event-row > td',
				'.fc-list-event-time',
				'.fc-list-event-graphic',
				'.fc-list-event-title',
			)
		),
		array_filter(
			array(
				'' !== $event_bg ? 'background-color:' . $event_bg . '!important' : '',
			)
		)
	);
	if ( '' !== $event_bg || '' !== $event_fg ) {
		$css .= decm_event_calendar_build_css_rule(
			array( '#' . $mount_id, '#' . $mount_id . ' .fc' ),
			array_filter(
				array(
					'' !== $event_bg ? '--fc-event-bg-color:' . $event_bg . '!important' : '',
					'' !== $event_bg ? '--fc-event-border-color:' . $event_bg . '!important' : '',
					'' !== $event_bg ? '--decm-list-event-row-bg:' . $event_bg . '!important' : '',
					'' !== $event_bg ? '--decm-list-event-row-hover-bg:' . $event_bg . '!important' : '',
					'' !== $event_fg ? '--fc-event-text-color:' . $event_fg . '!important' : '',
				)
			)
		);
	}
	$css .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array(
				'.fc-event:not(.fc-list-event):not(.fc-list-item)',
				'.fc-event:not(.fc-list-event) .fc-content',
				'.fc-event:not(.fc-list-event) .fc-title',
				'.fc-event:not(.fc-list-event) .fc-time',
				'.fc-calendar-title',
				'.fc-calendar-title a',
				'.fc-h-event .fc-event-main',
			)
		),
		array_filter(
			array(
				'' !== $event_fg ? 'color:' . $event_fg . '!important' : '',
			)
		)
	);

	$heading_fg = decm_event_calendar_get_attr_font_color( $module_attrs, 'HeadingText' );
	$css       .= decm_event_calendar_build_css_rule(
		decm_event_calendar_prefix_mount_selectors(
			$mount_id,
			array( '.fc-center h2', '.fc-toolbar-title' )
		),
		array_filter(
			array(
				'' !== $heading_fg ? 'color:' . $heading_fg . '!important' : '',
			)
		)
	);

	return $css;
}

/**
 * Build per-calendar AJAX/settings payload for calender_show.js.
 *
 * @param array  $flattened       Module attrs flattened to desktop values.
 * @param array  $hidden_day      Hidden weekday indices.
 * @param mixed  $venue_id        Current venue id (single event context).
 * @param mixed  $organizer_id    Current organizer id.
 * @param string $multiday_cutoff TEC multi-day cutoff option.
 * @param string $calendar_mount_id Unique mount element id for this module instance.
 * @param array  $module_attrs    Full module attrs (for design colors).
 * @return array
 */
function decm_event_calendar_build_frontend_config( $flattened, $hidden_day, $venue_id, $organizer_id, $multiday_cutoff, $calendar_mount_id = '', $module_attrs = array() ) {
	$flattened = is_array( $flattened ) ? $flattened : array();

	$list_option = isset( $flattened['calendar_list_view_option'] )
		? str_replace( ',', '', (string) $flattened['calendar_list_view_option'] )
		: 'listWeek';
	if ( ! in_array( $list_option, array( 'listWeek', 'listMonth', 'listYear', 'listDay' ), true ) ) {
		$list_option = 'listWeek';
	}

	$default_view = isset( $flattened['calendar_default_view'] ) ? $flattened['calendar_default_view'] : 'dayGridMonth';
	if ( in_array( $default_view, array( 'listWeek', 'listMonth', 'listYear' ), true ) ) {
		$default_view = $list_option ? $list_option : 'listWeek';
	}

	$tablet_default = isset( $flattened['calendar_default_view_tablet'] ) ? $flattened['calendar_default_view_tablet'] : '';
	if ( in_array( $tablet_default, array( 'listWeek', 'listMonth', 'listYear' ), true ) ) {
		$tablet_default = $list_option ? $list_option : 'listWeek';
	}

	$phone_default = isset( $flattened['calendar_default_view_phone'] ) ? $flattened['calendar_default_view_phone'] : '';
	if ( in_array( $phone_default, array( 'listWeek', 'listMonth', 'listYear' ), true ) ) {
		$phone_default = $list_option ? $list_option : 'listWeek';
	}

	$config = array(
		'ajaxurl'                              => admin_url( 'admin-ajax.php' ),
		'decm_fetch_events_nonce'              => is_user_logged_in() ? wp_create_nonce( 'decm_fetch_events' ) : '',
		'date_format'                          => $flattened['date_format'] ?? '',
		'time_format'                          => $flattened['time_format'] ?? '',
		'category_detail_label'                => $flattened['category_detail_label'] ?? '',
		'time_detail_label'                    => $flattened['details_time_label'] ?? '',
		'date_detail_label'                    => $flattened['date_detail_label'] ?? '',
		'venue_detail_label'                   => $flattened['venue_detail_label'] ?? '',
		'location_detail_label'              => $flattened['location_detail_label'] ?? '',
		'organizer_detail_label'               => $flattened['organizer_detail_label'] ?? '',
		'price_detail_label'                   => $flattened['price_detail_label'] ?? '',
		'price_ticket_label'                   => $flattened['price_ticket_label'] ?? '',
		'rsvp_detail_label'                    => $flattened['rsvp_detail_label'] ?? '',
		'tag_detail_label'                     => $flattened['tag_detail_label'] ?? '',
		'website_detail_label'                 => $flattened['website_detail_label'] ?? '',
		'show_time_zone'                       => $flattened['show_time_zone'] ?? '',
		'show_time_zone_abb'                   => $flattened['show_time_zone_abb'] ?? '',
		'show_time_zone_on_calendar'           => $flattened['show_time_zone_on_calendar'] ?? '',
		'show_time_zone_abb_on_calender'       => $flattened['show_time_zone_abb_on_calender'] ?? '',
		'show_rsvp'                            => $flattened['show_rsvp'] ?? '',
		'show_event_venue'                     => $flattened['show_event_venue'] ?? '',
		'limit_event_title_length'             => $flattened['limit_event_title_length'] ?? '',
		'event_title_length'                   => $flattened['event_title_length'] ?? '',
		'hide_pre_nxt_event'                   => $flattened['hide_pre_nxt_event'] ?? '',
		'included_categories'                  => $flattened['categories'] ?? '',
		'included_organizer'                   => $flattened['organizers'] ?? '',
		'included_venue'                       => $flattened['venues'] ?? '',
		'show_tooltip'                         => $flattened['show_tooltip'] ?? '',
		'show_rsvp_feed_respond'               => $flattened['show_rsvp_feed_respond'] ?? '',
		'show_rsvp_feed_left'                  => $flattened['show_rsvp_feed_left'] ?? '',
		'show_ticket_feed_respond'             => $flattened['show_ticket_feed_respond'] ?? '',
		'show_ticket_feed_left'                => $flattened['show_ticket_feed_left'] ?? '',
		'show_tooltip_ticket'                  => $flattened['show_tooltip_ticket'] ?? '',
		'show_image'                           => $flattened['show_feature_image'] ?? '',
		'show_excerpt'                         => $flattened['show_tooltip_excerpt'] ?? '',
		'show_price'                           => $flattened['show_tooltip_price'] ?? '',
		'show_title'                           => $flattened['show_tooltip_title'] ?? '',
		'show_date'                            => $flattened['show_tooltip_date'] ?? '',
		'event_series_label'                   => $flattened['event_series_label'] ?? '',
		'event_series_name'                    => $flattened['event_series_name'] ?? '',
		'show_time'                            => $flattened['show_tooltip_time'] ?? '',
		'show_venue'                           => $flattened['show_tooltip_venue'] ?? '',
		'show_location'                        => $flattened['show_tooltip_location'] ?? '',
		'show_address'                         => $flattened['show_tooltip_street'] ?? '',
		'show_locality'                        => $flattened['show_tooltip_locality'] ?? '',
		'show_state'                           => $flattened['show_tooltip_state'] ?? '',
		'show_postal'                          => $flattened['show_tooltip_postal'] ?? '',
		'show_country'                         => $flattened['show_tooltip_country'] ?? '',
		'show_address_comma'                   => $flattened['show_tooltip_street_comma'] ?? '',
		'show_locality_comma'                  => $flattened['show_tooltip_locality_comma'] ?? '',
		'show_state_comma'                     => $flattened['show_tooltip_state_comma'] ?? '',
		'show_postal_comma'                    => $flattened['show_tooltip_postal_comma'] ?? '',
		'show_country_comma'                   => $flattened['show_tooltip_country_comma'] ?? '',
		'show_postal_code_before_locality'     => $flattened['show_postal_code_before_locality'] ?? '',
		'show_organizer'                       => $flattened['show_tooltip_organizer'] ?? '',
		'show_icon_label'                      => $flattened['show_icon_label'] ?? '',
		'stack_label_icon'                     => $flattened['stack_label_icon'] ?? '',
		'stack_event_d'                        => $flattened['stack_event_d'] ?? 'on',
		'show_preposition_dividr'              => $flattened['show_preposition_dividr'] ?? 'off',
		'show_colon'                           => $flattened['show_colon'] ?? '',
		'calendar_eventorder'                  => $flattened['calendar_eventorder'] ?? '',
		'calendar_list_view_option'            => $list_option,
		'show_calendar_thumbnail'              => $flattened['show_calendar_thumbnail'] ?? '',
		'start_point'                          => $flattened['starting_point'] ?? '',
		'end_point'                            => $flattened['ending_point'] ?? '',
		'hide_time_range_in_week_day'          => $flattened['hide_time_range_in_week_day'] ?? '',
		'show_specific_month'                  => $flattened['show_specific_month'] ?? '',
		'specific_month_start'                 => $flattened['specific_month_start'] ?? '',
		'specific_years_start'                 => $flattened['specific_years_start'] ?? '',
		'calendar_default_view'                => $default_view,
		'calendar_default_view_tablet'         => $tablet_default,
		'calendar_default_view_phone'          => $phone_default,
		'venue_id'                             => $venue_id,
		'organizer_id'                         => $organizer_id,
		'show_month_view_button'               => $flattened['show_month_view_button'] ?? '',
		'show_month_view_button_tablet'        => $flattened['show_month_view_button_tablet'] ?? '',
		'show_month_view_button_phone'         => $flattened['show_month_view_button_phone'] ?? '',
		'show_list_view_button'                => $flattened['show_list_view_button'] ?? '',
		'show_list_view_button_tablet'         => $flattened['show_list_view_button_tablet'] ?? '',
		'show_list_view_button_phone'          => $flattened['show_list_view_button_phone'] ?? '',
		'show_week_view_button'                => $flattened['show_week_view_button'] ?? '',
		'show_week_view_button_tablet'         => $flattened['show_week_view_button_tablet'] ?? '',
		'show_week_view_button_phone'          => $flattened['show_week_view_button_phone'] ?? '',
		'show_day_view_button'                 => $flattened['show_day_view_button'] ?? '',
		'show_day_view_button_tablet'          => $flattened['show_day_view_button_tablet'] ?? '',
		'show_day_view_button_phone'           => $flattened['show_day_view_button_phone'] ?? '',
		'event_selection'                      => $flattened['event_selection'] ?? '',
		'show_tooltip_category'                => $flattened['show_tooltip_category'] ?? '',
		'hide_comma_cat'                       => $flattened['hide_comma_cat'] ?? '',
		'custom_category_link_target'          => $flattened['category_link_target'] ?? '',
		'enable_organizer_link'                => $flattened['enable_org_link'] ?? '',
		'custom_organizer_link_target'         => $flattened['org_link_target'] ?? '',
		'enable_venue_link'                    => $flattened['enable_venue_link'] ?? '',
		'custom_venue_link_target'             => $flattened['venue_link_target'] ?? '',
		'show_tooltip_weburl'                  => $flattened['show_tooltip_weburl'] ?? '',
		'show_additional_fields'               => $flattened['show_additional_fields'] ?? 'off',
		'additional_field_settings'            => function_exists( 'decm_collect_additional_field_display_settings' )
			? decm_collect_additional_field_display_settings( $module_attrs )
			: array(),
		'show_tag'                             => $flattened['show_tag'] ?? '',
		'hide_comma_tag'                       => $flattened['hide_comma_tag'] ?? '',
		'hidden_day'                           => $hidden_day,
		'week_start_on'                        => $flattened['week_start_on'] ?? '',
		'show_calendar_event_date'             => $flattened['show_calendar_event_date'] ?? '',
		'timeRangeSeparator'                   => ' - ',
		'calender_end_time'                    => $flattened['calender_end_time'] ?? '',
		'show_postponed_canceled_event'        => $flattened['show_postponed_canceled_event'] ?? '',
		'show_virtual_event'                   => $flattened['show_virtual_event'] ?? '',
		'show_hybrid_event'                    => $flattened['show_hybrid_event'] ?? '',
		'show_recurring_event'                 => $flattened['show_recurring_event'] ?? '',
		'hide_past_event'                      => $flattened['hide_past_event'] ?? '',
		'hide_past_event_tablet'               => $flattened['hide_past_event_tablet'] ?? '',
		'hide_past_event_phone'                => $flattened['hide_past_event_phone'] ?? '',
		'cutoff_ongoing_events'                => $flattened['cutoff_ongoing_events'] ?? 'cut_end_date_reached',
		'cutoff_ongoing_events_tablet'         => $flattened['cutoff_ongoing_events_tablet'] ?? '',
		'cutoff_ongoing_events_phone'          => $flattened['cutoff_ongoing_events_phone'] ?? '',
		'number_event_day'                     => $flattened['number_event_day'] ?? '',
		'limit_event'                          => $flattened['limit_event'] ?? '',
		'hide_month_range'                     => $flattened['hide_month_range'] ?? '',
		'event_start_date'                     => $flattened['event_start_date'] ?? '',
		'event_end_date'                       => $flattened['event_end_date'] ?? '',
		'day_of_the_week_name'                 => ! empty( $flattened['DaysoftheWeek'] )
			? (string) $flattened['DaysoftheWeek']
			: ( ! empty( $flattened['day_of_the_week_name'] ) ? (string) $flattened['day_of_the_week_name'] : 'short' ),
		'day_of_the_week_name_tablet'          => $flattened['day_of_the_week_name_tablet'] ?? '',
		'day_of_the_week_name_phone'           => $flattened['day_of_the_week_name_phone'] ?? '',
		'single_event_page_link'               => $flattened['single_event_page_link'] ?? '',
		'disable_event_title_link'             => $flattened['disable_event_title_link'] ?? '',
		'disable_event_image_link'             => $flattened['disable_event_image_link'] ?? '',
		'disable_event_calendar_title_link'    => $flattened['disable_event_calendar_title_link'] ?? '',
		'custom_event_link_url'                => $flattened['custom_event_link_url'] ?? '',
		'custom_event_link_target'             => $flattened['custom_event_link_target'] ?? '',
		'show_end_time'                        => $flattened['show_end_time'] ?? '',
		'enable_category_link'                 => $flattened['enable_category_link'] ?? '',
		'custom_tag_link_target'               => $flattened['tag_link_target'] ?? '',
		'enable_tag_link'                      => $flattened['enable_tag_link'] ?? '',
		'website_link'                         => $flattened['website_link'] ?? '',
		'custom_website_link_text'             => $flattened['custom_website_link_text'] ?? '',
		'custom_website_link_target'           => $flattened['website_link_target'] ?? '',
		'disable_event_button_link'            => $flattened['disable_event_button_link'] ?? '',
		'event_time_format'                    => $flattened['event_time_format'] ?? '',
		'hide_calendar_event_multi_days'       => $flattened['hide_calendar_event_multi_days'] ?? '',
		'hide_calendar_event_all_day'          => $flattened['hide_calendar_event_all_day'] ?? '',
		'multidaycutoff'                       => $multiday_cutoff,
		'timezone'                             => $flattened['show_time_zone'] ?? '',
		'timezone_abb'                         => $flattened['show_time_zone_abb_on_calender'] ?? '',
		'enable_org_link'                      => $flattened['enable_org_link'] ?? '',
		'org_link_target'                      => $flattened['org_link_target'] ?? '',
		'enable_venue_link'                    => $flattened['enable_venue_link'] ?? '',
		'calendar_mount_id'                    => $calendar_mount_id,
		'module_class'                         => 'et_pb_module decm_divi_event_calendar ' . sanitize_html_class( $calendar_mount_id ),
	);

	return decm_event_calendar_copy_responsive_config_keys(
		array_merge(
			$config,
			decm_event_calendar_get_days_of_week_design_for_frontend( $module_attrs ),
			array(
				'nav_background_color'          => decm_event_calendar_get_attr_background_color( $module_attrs, 'NavigationButtons' ),
				'nav_font_color'                => decm_event_calendar_get_attr_font_color( $module_attrs, 'NavigationButtons' ),
				'view_background_color'         => decm_event_calendar_get_attr_background_color( $module_attrs, 'ViewButtons' ),
				'view_font_color'               => decm_event_calendar_get_attr_font_color( $module_attrs, 'ViewButtons' ),
				'current_view_background_color' => decm_event_calendar_get_attr_background_color( $module_attrs, 'CurrentViewButtons' ),
				'current_view_font_color'       => decm_event_calendar_get_attr_font_color( $module_attrs, 'CurrentViewButtons' ),
				'events_background_color'       => decm_event_calendar_get_attr_background_color( $module_attrs, 'eventStyle' ),
				'events_font_color'             => decm_event_calendar_get_attr_font_color( $module_attrs, 'eventStyle' ),
				'days_background_color'         => decm_event_calendar_get_attr_background_color( $module_attrs, 'CalendarsDaysBackgroundColor' ),
				'past_days_background_color'    => decm_event_calendar_get_attr_background_color( $module_attrs, 'PastCalendarsDaysBackgroundColor' ),
				'current_day_background_color'  => decm_event_calendar_get_attr_background_color( $module_attrs, 'CurrentCalendarsDaysBackgroundColor' ),
				'days_font_color'               => decm_event_calendar_get_attr_font_color( $module_attrs, 'CalendarDays' ),
				'days_border_width'             => decm_event_calendar_get_attr_border_styles( $module_attrs, 'CalendarsDaysBackgroundColor' )['width'],
				'days_border_color'             => decm_event_calendar_get_attr_border_styles( $module_attrs, 'CalendarsDaysBackgroundColor' )['color'],
				'days_border_radius'            => decm_event_calendar_get_attr_border_styles( $module_attrs, 'CalendarsDaysBackgroundColor' )['radius'],
			)
		),
		$flattened
	);
}

/**
 * Copy tablet/phone values onto frontend config keys without changing desktop values.
 *
 * @param array $config    Built frontend config (desktop keys already set).
 * @param array $flattened Flattened attrs including `_tablet` / `_phone` suffixes.
 * @return array
 */
function decm_event_calendar_copy_responsive_config_keys( $config, $flattened ) {
	$config    = is_array( $config ) ? $config : array();
	$flattened = is_array( $flattened ) ? $flattened : array();
	$aliases   = array(
		'show_image'                         => 'show_feature_image',
		'show_excerpt'                       => 'show_tooltip_excerpt',
		'show_price'                         => 'show_tooltip_price',
		'show_title'                         => 'show_tooltip_title',
		'show_date'                          => 'show_tooltip_date',
		'show_time'                          => 'show_tooltip_time',
		'show_venue'                         => 'show_tooltip_venue',
		'show_location'                      => 'show_tooltip_location',
		'show_address'                       => 'show_tooltip_street',
		'show_locality'                      => 'show_tooltip_locality',
		'show_state'                         => 'show_tooltip_state',
		'show_postal'                        => 'show_tooltip_postal',
		'show_country'                       => 'show_tooltip_country',
		'show_address_comma'                 => 'show_tooltip_street_comma',
		'show_locality_comma'                => 'show_tooltip_locality_comma',
		'show_state_comma'                   => 'show_tooltip_state_comma',
		'show_postal_comma'                  => 'show_tooltip_postal_comma',
		'show_country_comma'                 => 'show_tooltip_country_comma',
		'show_organizer'                     => 'show_tooltip_organizer',
		'time_detail_label'                  => 'details_time_label',
		'enable_organizer_link'              => 'enable_org_link',
		'custom_organizer_link_target'       => 'org_link_target',
		'custom_venue_link_target'           => 'venue_link_target',
		'custom_category_link_target'        => 'category_link_target',
		'custom_tag_link_target'             => 'tag_link_target',
		'custom_website_link_target'         => 'website_link_target',
		'start_point'                        => 'starting_point',
		'end_point'                          => 'ending_point',
		'included_categories'                => 'categories',
		'included_organizer'                 => 'organizers',
		'included_venue'                     => 'venues',
		'timezone'                           => 'show_time_zone',
		'timezone_abb'                       => 'show_time_zone_abb_on_calender',
	);

	foreach ( array_keys( $config ) as $key ) {
		if ( substr( $key, -7 ) === '_tablet' || substr( $key, -6 ) === '_phone' ) {
			continue;
		}
		$src = isset( $aliases[ $key ] ) ? $aliases[ $key ] : $key;
		if ( ! array_key_exists( $key . '_tablet', $config ) ) {
			if ( array_key_exists( $src . '_tablet', $flattened ) ) {
				$config[ $key . '_tablet' ] = $flattened[ $src . '_tablet' ];
			} elseif ( array_key_exists( $key . '_tablet', $flattened ) ) {
				$config[ $key . '_tablet' ] = $flattened[ $key . '_tablet' ];
			} else {
				$config[ $key . '_tablet' ] = '';
			}
		}
		if ( ! array_key_exists( $key . '_phone', $config ) ) {
			if ( array_key_exists( $src . '_phone', $flattened ) ) {
				$config[ $key . '_phone' ] = $flattened[ $src . '_phone' ];
			} elseif ( array_key_exists( $key . '_phone', $flattened ) ) {
				$config[ $key . '_phone' ] = $flattened[ $key . '_phone' ];
			} else {
				$config[ $key . '_phone' ] = '';
			}
		}
	}

	return $config;
}

/**
 * Sanitize a block id into a unique HTML id for a calendar mount node.
 *
 * @param string $block_id Block id from Divi parser.
 * @return string
 */
function decm_event_calendar_get_mount_id( $block_id ) {
	$sanitized = sanitize_html_class( str_replace( array( '/', '\\', ' ' ), '-', (string) $block_id ) );
	if ( '' === $sanitized ) {
		$sanitized = 'decm-calendar-' . wp_generate_password( 8, false, false );
	}
	return 'decm-calendar-' . $sanitized;
}

/**
 * Sanitize a TEC category color value (hex or rgb/hsl).
 *
 * @param mixed $color Raw term meta color.
 * @return string
 */
function decm_event_calendar_sanitize_category_color( $color ) {
	if ( ! is_string( $color ) ) {
		return '';
	}

	$color = trim( $color );
	if ( '' === $color ) {
		return '';
	}

	$hex = sanitize_hex_color( $color );
	if ( $hex ) {
		return $hex;
	}

	if ( preg_match( '/^(?:rgb|rgba|hsl|hsla)\(/i', $color ) ) {
		$clean = preg_replace( '/[^a-z0-9(),.%#\s.-]/i', '', $color );
		return is_string( $clean ) ? $clean : '';
	}

	return '';
}

/**
 * Sanitize a Design-tab color for inline CSS (hex, rgb/hsl, or Divi CSS variables).
 *
 * @param mixed $color Raw attr color.
 * @return string
 */
function decm_event_calendar_sanitize_design_color( $color ) {
	if ( ! is_string( $color ) ) {
		return '';
	}

	$color = trim( $color );
	if ( '' === $color ) {
		return '';
	}

	$sanitized = decm_event_calendar_sanitize_category_color( $color );
	if ( '' !== $sanitized ) {
		return $sanitized;
	}

	if ( preg_match( '/^var\(\s*--[A-Za-z0-9_-]+\s*\)$/', $color ) ) {
		return $color;
	}

	return '';
}

/**
 * Highest-priority TEC category colors for a FullCalendar event.
 *
 * @param int $event_id Event post ID.
 * @return array<string, string>
 */
function decm_event_calendar_get_event_category_colors( $event_id ) {
	$event_id = absint( $event_id );
	if ( $event_id <= 0 ) {
		return array();
	}

	$primary   = '';
	$secondary = '';
	$text      = '';

	if ( function_exists( 'tribe' ) && class_exists( '\TEC\Events\Category_Colors\Repositories\Category_Color_Priority_Category_Provider' ) ) {
		try {
			$event = get_post( $event_id );
			if ( $event instanceof WP_Post ) {
				$provider = tribe( \TEC\Events\Category_Colors\Repositories\Category_Color_Priority_Category_Provider::class );
				if ( is_object( $provider ) && method_exists( $provider, 'get_highest_priority_category_with_meta' ) ) {
					$data = $provider->get_highest_priority_category_with_meta( $event );
					if ( is_array( $data ) && ! empty( $data['meta']['primary'] ) ) {
						$primary   = (string) $data['meta']['primary'];
						$secondary = isset( $data['meta']['secondary'] ) ? (string) $data['meta']['secondary'] : '';
						$text      = isset( $data['meta']['text'] ) ? (string) $data['meta']['text'] : '';
					}
				}
			}
		} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Fall through to term meta.
		}
	}

	if ( '' === $primary ) {
		$categories = get_the_terms( $event_id, 'tribe_events_cat' );
		if ( is_array( $categories ) ) {
			$best_priority = -1;
			foreach ( $categories as $category ) {
				$cat_primary = get_term_meta( $category->term_id, 'tec-events-cat-colors-primary', true );
				if ( ! is_string( $cat_primary ) || '' === $cat_primary ) {
					continue;
				}
				$priority = get_term_meta( $category->term_id, 'tec-events-cat-colors-priority', true );
				$priority = is_numeric( $priority ) ? (int) $priority : -1;
				if ( $priority >= $best_priority ) {
					$best_priority = $priority;
					$primary       = $cat_primary;
					$secondary     = (string) get_term_meta( $category->term_id, 'tec-events-cat-colors-secondary', true );
					$text          = (string) get_term_meta( $category->term_id, 'tec-events-cat-colors-text', true );
				}
			}
		}
	}

	$primary = decm_event_calendar_sanitize_category_color( $primary );
	if ( '' === $primary ) {
		return array();
	}

	$colors = array(
		'color'           => $primary,
		'borderColor'     => $primary,
		'backgroundColor' => $primary,
	);

	$secondary = decm_event_calendar_sanitize_category_color( $secondary );
	if ( '' !== $secondary ) {
		$colors['backgroundColor'] = $secondary;
	}

	$text = decm_event_calendar_sanitize_category_color( $text );
	if ( '' !== $text ) {
		$colors['textColor'] = $text;
	}

	return $colors;
}

/**
 * FullCalendar class names plus TEC category colors for an event.
 *
 * @param int   $event_id   Event post ID.
 * @param mixed $categories Term objects, slug arrays, or null to load terms.
 * @return array<string, mixed>
 */
function decm_event_calendar_get_event_category_style( $event_id, $categories = null ) {
	$class_names = array();

	if ( null === $categories ) {
		$terms      = get_the_terms( $event_id, 'tribe_events_cat' );
		$categories = is_array( $terms ) ? $terms : array();
	}

	if ( is_array( $categories ) ) {
		foreach ( $categories as $category ) {
			$slug = '';
			if ( is_object( $category ) && ! empty( $category->slug ) ) {
				$slug = (string) $category->slug;
			} elseif ( is_array( $category ) && ! empty( $category['slug'] ) ) {
				$slug = (string) $category['slug'];
			}
			if ( '' !== $slug ) {
				$class_names[] = sanitize_html_class( $slug ) . '_dec_category';
			}
		}
	}

	$style = array(
		'classNames' => $class_names,
		'className'  => implode( ' ', $class_names ),
	);

	return array_merge( $style, decm_event_calendar_get_event_category_colors( $event_id ) );
}

/**
 * CSS rules that color FullCalendar events by TEC category slug.
 *
 * @return string
 */
function decm_event_calendar_get_category_color_css() {
	if ( ! taxonomy_exists( 'tribe_events_cat' ) ) {
		return '';
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'tribe_events_cat',
			'hide_empty' => false,
		)
	);

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return '';
	}

	$css = '';
	foreach ( $terms as $term ) {
		$primary = decm_event_calendar_sanitize_category_color(
			get_term_meta( $term->term_id, 'tec-events-cat-colors-primary', true )
		);
		if ( '' === $primary ) {
			continue;
		}

		$secondary = decm_event_calendar_sanitize_category_color(
			get_term_meta( $term->term_id, 'tec-events-cat-colors-secondary', true )
		);
		$text = decm_event_calendar_sanitize_category_color(
			get_term_meta( $term->term_id, 'tec-events-cat-colors-text', true )
		);
		$bg   = '' !== $secondary ? $secondary : $primary;
		$slug = sanitize_html_class( $term->slug );

		$css .= sprintf(
			'.fc-event.%1$s_dec_category,.fc-h-event.%1$s_dec_category,.fc-h-event.%1$s_dec_category .fc-event-main{background-color:%2$s;border-color:%3$s;',
			$slug,
			esc_attr( $bg ),
			esc_attr( $primary )
		);
		if ( '' !== $text ) {
			$css .= sprintf( 'color:%s;', esc_attr( $text ) );
		}
		$css .= '}';
		$css .= sprintf(
			'.fc-list-item.%1$s_dec_category .fc-event-dot,.fc-list-event.%1$s_dec_category .fc-list-event-dot,.fc-event-dot.%1$s_dec_category{background-color:%2$s;}',
			$slug,
			esc_attr( $primary )
		);
	}

	return $css;
}

/**
 * Enqueue inline CSS so `{slug}_dec_category` classes match TEC category colors.
 *
 * @return void
 */
function decm_event_calendar_enqueue_category_color_css() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	$css = decm_event_calendar_get_category_color_css();
	if ( '' === $css ) {
		return;
	}

	$handle = 'decm-event-calendar-category-colors';
	if ( ! wp_style_is( $handle, 'registered' ) ) {
		wp_register_style( $handle, false, array(), defined( 'PAC_DEC_PLUGIN_VERSION' ) ? PAC_DEC_PLUGIN_VERSION : '1.0.0' );
	}
	wp_enqueue_style( $handle );
	wp_add_inline_style( $handle, $css );
}
