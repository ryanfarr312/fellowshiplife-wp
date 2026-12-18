<?php
/**
 * CSS selector helpers for Event Calendar module frontend styles.
 *
 * @package MEE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Days-of-week header cells (FC v4 .fc-day-header + FC v6 .fc-col-header-cell).
 *
 * D4 used `.fc-day-header` without a tag prefix; FC v4 daygrid can render td or th.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_days_of_week_cell_selectors( $order_class ) {
	return implode( ', ', array(
		"{$order_class} .fc-day-header",
		"{$order_class} .fc-head-container .fc-day-header",
		"{$order_class} .fc-head-container th.fc-day-header",
		"{$order_class} th.fc-col-header-cell",
	) );
}

/**
 * Days-of-week label text (FC v4 span in header + FC v6 cushion link).
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_days_of_week_font_selectors( $order_class ) {
	// Month/week/day weekday labels only. List day bars keep soft dark text on gray
	// (Design → Days of the Week defaults to white for the black month header).
	return implode( ', ', array(
		"{$order_class} .fc-day-header",
		"{$order_class} .fc-day-header span",
		"{$order_class} .fc-day-header a",
		"{$order_class} th.fc-col-header-cell",
		"{$order_class} th.fc-col-header-cell a",
		"{$order_class} .fc-scrollgrid-sync-inner a.fc-col-header-cell-cushion",
	) );
}

/**
 * Calendar event blocks (FC v4 month/week/day/list + FC v6).
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_event_style_selectors( $order_class ) {
	return implode( ', ', array(
		"{$order_class} .fc-event:not(.fc-list-event):not(.fc-list-item)",
		"{$order_class} a.fc-event:not(.fc-list-event)",
		"{$order_class} .fc-daygrid-dot-event",
		"{$order_class} .fc-h-event",
		"{$order_class} .fc-h-event .fc-event-main",
		"{$order_class} .fc-calendar-title",
		"{$order_class} .fc-calendar-title a",
	) );
}

/**
 * Events background: month/week/day chips + list rows. List dots stay the default color.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_event_background_selectors( $order_class ) {
	return implode( ', ', array(
		"{$order_class} .fc-event:not(.fc-list-event):not(.fc-list-item)",
		"{$order_class} a.fc-event:not(.fc-list-event)",
		"{$order_class} .fc-daygrid-dot-event",
		"{$order_class} .fc-h-event",
		"{$order_class} .fc-h-event .fc-event-main",
		"{$order_class} .fc-list-event > td",
		"{$order_class} .fc-list-item > td",
		"{$order_class} tr.decm-list-event-row",
		"{$order_class} tr.decm-list-event-row > td",
		"{$order_class} .fc-list-event-time",
		"{$order_class} .fc-list-event-graphic",
		"{$order_class} .fc-list-event-title",
	) );
}

/**
 * Events padding (Design → Events → Spacing). One box only so FC v6 does not double-pad.
 * Matches D4 `%%order_class%% a.fc-day-grid-event`.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_event_padding_selectors( $order_class ) {
	return implode( ', ', array(
		"{$order_class} a.fc-day-grid-event",
		"{$order_class} .fc-day-grid-event",
		"{$order_class} .fc-h-event .fc-event-main",
		"{$order_class} .fc-timegrid-event .fc-event-main",
		"{$order_class} .fc-daygrid-block-event .fc-event-main",
	) );
}

/**
 * Calendar event text (titles, times, list rows).
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_event_text_selectors( $order_class ) {
	return implode( ', ', array(
		"{$order_class} .fc-event:not(.fc-list-event):not(.fc-list-item)",
		"{$order_class} .fc-event:not(.fc-list-event) .fc-content",
		"{$order_class} .fc-event:not(.fc-list-event) .fc-title",
		"{$order_class} .fc-event:not(.fc-list-event) .fc-time",
		"{$order_class} .fc-calendar-title",
		"{$order_class} .fc-calendar-title a",
		"{$order_class} .fc-h-event .fc-event-main",
	) );
}

/**
 * EventStyle styleProps for Divi ModuleElements::style().
 *
 * @param string $order_class Module order class.
 * @return array<string, mixed>
 */
function decm_event_calendar_get_event_style_props( $order_class ) {
	$event_selectors   = decm_event_calendar_get_event_style_selectors( $order_class );
	$background_selectors = decm_event_calendar_get_event_background_selectors( $order_class );
	$text_selectors    = decm_event_calendar_get_event_text_selectors( $order_class );
	$padding_selectors = decm_event_calendar_get_event_padding_selectors( $order_class );

	return array(
		'background' => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $background_selectors ),
		),
		'font'       => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $text_selectors ),
		),
		'border'     => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $event_selectors ),
		),
		'boxShadow'  => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $event_selectors ),
		),
		'spacing'    => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $padding_selectors ),
		),
	);
}

/**
 * Extract background-color declaration from Divi background attr (desktop/tablet/phone).
 *
 * @param array $params Style declaration params from divi/common.
 * @return string
 */
function decm_event_calendar_days_of_week_background_declaration( array $params ) {
	$attr_value = $params['attrValue'] ?? null;

	if ( empty( $attr_value ) ) {
		return '';
	}

	$color_value = null;

	if ( is_array( $attr_value ) && isset( $attr_value['color'] ) ) {
		$color_value = $attr_value['color'];
	} elseif ( is_string( $attr_value ) ) {
		$color_value = $attr_value;
	}

	if ( ! is_string( $color_value ) || '' === $color_value ) {
		return '';
	}

	return "background-color: {$color_value} !important;";
}

/**
 * FullCalendar event color CSS variables (month/week/day chips + list row background).
 * List dots stay the default color and do not use these variables.
 *
 * @param array $params Style declaration params from divi/common.
 * @return string
 */
function decm_event_calendar_event_color_vars_declaration( array $params ) {
	$attr_value = $params['attrValue'] ?? null;

	if ( empty( $attr_value ) ) {
		return '';
	}

	$color_value = null;

	if ( is_array( $attr_value ) && isset( $attr_value['color'] ) ) {
		$color_value = $attr_value['color'];
	} elseif ( is_string( $attr_value ) ) {
		$color_value = $attr_value;
	}

	if ( ! is_string( $color_value ) || '' === $color_value ) {
		return '';
	}

	if ( function_exists( 'decm_event_calendar_sanitize_design_color' ) ) {
		$color_value = decm_event_calendar_sanitize_design_color( $color_value );
		if ( '' === $color_value ) {
			return '';
		}
	}

	return "--fc-event-bg-color: {$color_value} !important; --fc-event-border-color: {$color_value} !important; --decm-list-event-row-bg: {$color_value} !important; --decm-list-event-row-hover-bg: {$color_value} !important;";
}

/**
 * Calendar day number / cell text (FC v4 + v6 class names).
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_calendar_days_selectors( $order_class ) {
	$selectors = array(
		"{$order_class} .fc-daygrid-day-number",
		"{$order_class} .fc-day-number",
		"{$order_class} .fc-day-top",
		"{$order_class} td.fc-day",
		"{$order_class} .fc-dayGrid-view .fc-day-number",
	);

	return implode( ', ', $selectors );
}

/**
 * Tooltip detail text (Details → Text Color).
 * Value nodes only — never row wrappers, labels, or icons.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_tooltip_details_text_selectors( $order_class ) {
	$rows = array(
		'.ecs_tooltip_date',
		'.ecs_tooltip_time',
		'.event_price_style',
		'.event_category_style',
		'.event_website_url_style',
		'.event_additional_field_style',
		'.event_venue_style',
		'.event_organizer_style',
		'.event_address_style',
		'.event__additional_field',
	);

	$not_label_or_icon = ':not(.decm-detail-label):not(.decm-detail-label-calendar):not(.ecs-detail-label):not(.ecs-icon)';
	$parts             = array();

	foreach ( $rows as $row ) {
		$base    = "{$order_class} .tooltip_main .event_detail_style {$row}";
		$parts[] = "{$base} > span{$not_label_or_icon}";
		$parts[] = "{$base} > span{$not_label_or_icon} *:not(a)";
		$parts[] = "{$base} > em";
	}

	$parts[] = "{$order_class} .tooltip_main .event_detail_style .event__additional_field_value";
	$parts[] = "{$order_class} .tooltip_main .event_detail_style .event__additional_field_value *:not(a)";

	return implode( ', ', $parts );
}

/**
 * Tooltip detail labels (Details → Labels Text Color).
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_tooltip_details_label_selectors( $order_class ) {
	$labels = array(
		'.tooltip_main .decm-detail-label',
		'.tooltip_main .decm-detail-label-calendar',
		'.tooltip_main .ecs-detail-label',
		'.decm-detail-label',
		'.decm-detail-label-calendar',
		'.ecs-detail-label',
	);

	$parts = array();
	foreach ( $labels as $label ) {
		$parts[] = "{$order_class} {$label}";
	}

	return implode( ', ', $parts );
}

/**
 * Tooltip detail link color selectors.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_tooltip_link_selectors( $order_class ) {
	$targets = array(
		'.tooltip_main .event_category_style a',
		'.tooltip_main .event_website_url_style a',
		'.tooltip_main .event_additional_field_style a',
		'.tooltip_main .decm_series_name a',
		'.decm_series_name a',
		'.event_website_url_style a',
		'.event_additional_field_style a',
		'.price_link_ticket',
		'.show_rsvp_feed_custom',
		'.event__additional_field_value a',
	);

	$parts = array();
	foreach ( $targets as $target ) {
		$parts[] = "{$order_class} {$target}";
	}

	return implode( ', ', $parts );
}

/**
 * Tooltip detail icon color selectors.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_tooltip_icon_selectors( $order_class ) {
	$icons = array(
		'.categories-decm-icon:before',
		'.tags-decm-icon:before',
		'.eventTime-decm-icon:before',
		'.eventDate-decm-icon:before',
		'.weburl-decm-icon:before',
		'.price-decm-icon:before',
		'.event-location-decm-icon:before',
		'.venue-decm-icon:before',
		'.organizer-decm-icon:before',
		'.diem-events-series-relationship-single-marker__icon:before',
		'.event-additional-field-decm-icon:before',
		'.event__additional_field::before',
		'.decm-additional-field-custom-icon',
	);

	$parts = array();
	foreach ( $icons as $icon ) {
		$parts[] = "{$order_class} {$icon}";
	}

	return implode( ', ', $parts );
}

/**
 * Tooltip container selectors (background, border, width).
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_tooltip_container_selectors( $order_class ) {
	return implode( ', ', array(
		"{$order_class} .dec-tooltip",
		"{$order_class} .tooltip",
		"{$order_class} .tooltip_main",
	) );
}

/**
 * Inactive calendar view switcher buttons (month/week/day/list).
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_view_button_selectors( $order_class ) {
	$button_classes = array(
		'fc-dayGridMonth-button',
		'fc-timeGridWeek-button',
		'fc-timeGridDay-button',
		'fc-listWeek-button',
		'fc-listMonth-button',
		'fc-listYear-button',
	);

	$selectors = array();

	foreach ( $button_classes as $button_class ) {
		$selectors[] = "{$order_class} .{$button_class}.fc-button-primary";
		$selectors[] = "{$order_class} .{$button_class}";
	}

	return implode( ', ', $selectors );
}

/**
 * Active calendar view switcher button (higher specificity than ViewButtons).
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_current_view_button_selectors( $order_class ) {
	$button_classes = array(
		'fc-dayGridMonth-button',
		'fc-timeGridWeek-button',
		'fc-timeGridDay-button',
		'fc-listWeek-button',
		'fc-listMonth-button',
		'fc-listYear-button',
	);

	$selectors = array();

	foreach ( $button_classes as $button_class ) {
		$selectors[] = "{$order_class} .{$button_class}.fc-button-primary.fc-button-active";
		$selectors[] = "{$order_class} .{$button_class}.fc-button-active";
	}

	return implode( ', ', $selectors );
}

/**
 * Current view button styleProps (background + optional text color override).
 *
 * @param string $selectors CSS selectors.
 * @return array<string, mixed>
 */
function decm_event_calendar_get_current_view_button_style_props( $selectors ) {
	return array(
		'background' => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $selectors ),
		),
		'font'       => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $selectors ),
		),
	);
}

/**
 * Calendar navigation buttons (today, prev, next).
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_calendar_get_navigation_button_selectors( $order_class ) {
	return implode( ', ', array(
		"{$order_class} .fc-today-button",
		"{$order_class} .fc-prev-button",
		"{$order_class} .fc-next-button",
	) );
}

/**
 * Standard button decoration styleProps with responsive/hover selectors.
 *
 * @param string $selectors CSS selectors.
 * @return array<string, mixed>
 */
function decm_event_calendar_get_button_decoration_style_props( $selectors ) {
	return array(
		'background' => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $selectors ),
		),
		'border'     => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $selectors ),
		),
		'font'       => array(
			'important' => true,
			'selectors' => decm_breakpoint_style_selectors( $selectors ),
		),
	);
}

/**
 * Sanitize a styles payload before Divi Style::add().
 *
 * Divi Style::add() fatals when a rule has a selector but a missing/null
 * `declaration` (TypeError in _merge_keyed_selector_declaration_strings).
 * Also drops unresolved `divi/common` component descriptors that must be
 * resolved via ModuleElements::style() / advancedStyles first.
 *
 * Accepts either:
 * - Groups of rules: [ [ rule, rule ], [ rule ] ]
 * - A flat list of rules: [ rule, rule ] (normalized into groups)
 *
 * @param array $styles Styles passed to Style::add()['styles'].
 * @return array Sanitized style groups safe for Style::add().
 */
function decm_sanitize_styles_for_style_add( array $styles ) {
	$sanitized = array();

	foreach ( $styles as $item ) {
		if ( ! is_array( $item ) || array() === $item ) {
			continue;
		}

		// Unresolved style component descriptors are never valid Style::add input.
		if ( isset( $item['componentName'] ) || ( isset( $item['props'] ) && ! isset( $item['selector'] ) ) ) {
			continue;
		}

		// Flat single rule → wrap as a one-rule group.
		if ( isset( $item['selector'] ) || array_key_exists( 'declaration', $item ) ) {
			$rule = decm_sanitize_style_rule_for_style_add( $item );
			if ( null !== $rule ) {
				$sanitized[] = array( $rule );
			}
			continue;
		}

		$group = array();
		foreach ( $item as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}

			if ( isset( $rule['componentName'] ) || ( isset( $rule['props'] ) && ! isset( $rule['selector'] ) ) ) {
				continue;
			}

			$clean = decm_sanitize_style_rule_for_style_add( $rule );
			if ( null !== $clean ) {
				$group[] = $clean;
			}
		}

		if ( ! empty( $group ) ) {
			$sanitized[] = $group;
		}
	}

	return $sanitized;
}

/**
 * Keep a style rule only when selector + declaration are Style::add-safe.
 *
 * @param array $rule Candidate style rule.
 * @return array|null
 */
function decm_sanitize_style_rule_for_style_add( array $rule ) {
	if ( ! isset( $rule['selector'] ) || ! is_string( $rule['selector'] ) ) {
		return null;
	}

	if ( ! array_key_exists( 'declaration', $rule ) || ! is_string( $rule['declaration'] ) ) {
		return null;
	}

	return $rule;
}
