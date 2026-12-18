<?php
/**
 * Grid layout typography defaults by column count (Events Feed / Event Display).
 *
 * @package MEE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize grid column count to 1–4.
 *
 * @param mixed $columns Column value.
 * @return string
 */
function decm_event_display_normalize_grid_columns( $columns ) {
	$value = (string) ( $columns ?? '3' );
	return in_array( $value, array( '1', '2', '3', '4' ), true ) ? $value : '3';
}

/**
 * Typography sizes for grid layout by column count.
 *
 * @param mixed $columns Column value.
 * @return array{title:string,details:string,labels:string,excerpt:string}
 */
function decm_event_display_get_grid_typography_sizes( $columns ) {
	return array(
		// Title size stays empty — heading level (or Design Title size) controls it.
		'title'   => '',
		'details' => '18px',
		'labels'  => '18px',
		'excerpt' => '18px',
	);
}

/**
 * CSS class for grid column typography on the events container.
 *
 * @param mixed $columns Column value.
 * @return string
 */
function decm_event_display_get_grid_columns_class( $columns ) {
	return 'decm-grid-cols-' . decm_event_display_normalize_grid_columns( $columns );
}

/**
 * Normalize list layout column count to 1–2.
 *
 * @param mixed $columns Column value.
 * @return string
 */
function decm_event_display_normalize_list_columns( $columns ) {
	$value = (string) ( $columns ?? '1' );
	return in_array( $value, array( '1', '2' ), true ) ? $value : '1';
}

/**
 * CSS class for list layout column count on the events container.
 *
 * @param mixed $columns Column value.
 * @return string
 */
function decm_event_display_get_list_columns_class( $columns ) {
	return 'decm-list-cols-' . decm_event_display_normalize_list_columns( $columns );
}

/**
 * Typography sizes for cover layout by column count.
 *
 * @param mixed $columns Column value.
 * @return array{title:string,details:string,labels:string,excerpt:string}
 */
function decm_event_display_get_cover_typography_sizes( $columns ) {
	return array(
		// Title size stays empty — heading level (or Design Title size) controls it.
		'title'   => '',
		'details' => '15px',
		'labels'  => '15px',
		'excerpt' => '15px',
	);
}

/**
 * CSS class for cover column typography on the events container.
 *
 * @param mixed $columns Column value.
 * @return string
 */
function decm_event_display_get_cover_columns_class( $columns ) {
	return 'decm-cover-cols-' . decm_event_display_normalize_grid_columns( $columns );
}

/**
 * Typography sizes for the active layout (grid scales by columns; cover scales title; list uses 18px details).
 *
 * @param string $layout  grid|list|cover.
 * @param mixed  $columns Column count for grid layout.
 * @return array{title:string,details:string,labels:string,excerpt:string}
 */
function decm_event_display_get_typography_sizes( $layout, $columns = '3' ) {
	$layout = is_string( $layout ) ? $layout : 'grid';

	if ( 'grid' === $layout ) {
		return decm_event_display_get_grid_typography_sizes( $columns );
	}

	if ( 'cover' === $layout ) {
		return decm_event_display_get_cover_typography_sizes( $columns );
	}

	return array(
		'title'   => '',
		'details' => '18px',
		'labels'  => '18px',
		'excerpt' => '18px',
	);
}

/**
 * Default Events Feed title font size for a heading level (when Design font size is unset).
 *
 * @param mixed $heading_level h1–h6.
 * @return string
 */
function decm_event_display_get_title_size_for_heading( $heading_level ) {
	return decm_event_carousel_get_title_size_for_heading( $heading_level );
}

/**
 * CSS class for Events Carousel column-based typography.
 *
 * @param mixed $columns Column value.
 * @return string
 */
function decm_event_carousel_get_columns_class( $columns ) {
	$value = (string) ( $columns ?? '1' );
	if ( ! in_array( $value, array( '1', '2', '3', '4' ), true ) ) {
		$value = '1';
	}
	return 'decm-carousel-cols-' . $value;
}

/**
 * Default Events Carousel title font size for a heading level (when font size is unset).
 *
 * @param mixed $heading_level h1–h6.
 * @return string
 */
function decm_event_carousel_get_title_size_for_heading( $heading_level ) {
	$map = array(
		'h1' => '30px',
		'h2' => '26px',
		'h3' => '22px',
		'h4' => '18px',
		'h5' => '14px',
		'h6' => '10px',
	);

	$level = strtolower( (string) ( $heading_level ?? 'h4' ) );

	return $map[ $level ] ?? $map['h4'];
}

/**
 * Whether a font-size value is usable (not empty / not zero).
 *
 * Divi's Title size slider allows 0 — `0px` on phone emits `font-size:0` and
 * the event title disappears.
 *
 * @param mixed $size Font size value.
 * @return bool
 */
function decm_event_display_is_usable_font_size( $size ) {
	if ( null === $size || false === $size ) {
		return false;
	}

	$trimmed = strtolower( trim( (string) $size ) );
	if ( '' === $trimmed ) {
		return false;
	}

	if ( preg_match( '/^0+(px|em|rem|%|vh|vw)?$/', $trimmed ) ) {
		return false;
	}

	return true;
}

/**
 * Whether a font size is unset (or unusable) for a typography element attribute.
 *
 * @param array  $attrs     Module attrs.
 * @param string $attr_name Attribute key.
 * @return bool
 */
function decm_event_display_font_size_is_empty( $attrs, $attr_name ) {
	$font_paths = array();

	if ( ! empty( $attrs[ $attr_name ]['decoration']['font']['font'] ) ) {
		$font_paths[] = $attrs[ $attr_name ]['decoration']['font']['font'];
	}

	if ( decm_event_display_is_usable_font_size( $attrs[ $attr_name ]['decoration']['font']['desktop']['value']['size'] ?? '' ) ) {
		return false;
	}

	foreach ( $font_paths as $font ) {
		foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
			$size = $font[ $breakpoint ]['value']['size'] ?? '';
			if ( decm_event_display_is_usable_font_size( $size ) ) {
				return false;
			}
		}
	}

	return true;
}

/**
 * Strip unusable font-size values from EventTitle (etc.) decoration attrs.
 *
 * @param array $decoration_attrs Decoration attrs for an element style.
 * @return array
 */
function decm_event_display_sanitize_font_decoration_sizes( $decoration_attrs ) {
	if ( ! is_array( $decoration_attrs ) ) {
		return array();
	}

	if ( empty( $decoration_attrs['font']['font'] ) || ! is_array( $decoration_attrs['font']['font'] ) ) {
		return $decoration_attrs;
	}

	foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
		if ( ! isset( $decoration_attrs['font']['font'][ $breakpoint ]['value']['size'] ) ) {
			continue;
		}

		$size = $decoration_attrs['font']['font'][ $breakpoint ]['value']['size'];
		if ( ! decm_event_display_is_usable_font_size( $size ) ) {
			unset( $decoration_attrs['font']['font'][ $breakpoint ]['value']['size'] );
		}
	}

	return $decoration_attrs;
}
