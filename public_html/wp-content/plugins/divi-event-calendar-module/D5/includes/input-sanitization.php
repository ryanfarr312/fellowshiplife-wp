<?php
/**
 * Shared input sanitization helpers for D5 REST/AJAX module endpoints.
 *
 * @package Divi_Event_Calendar_Module
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize a scalar request value as text (with wp_unslash).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function decm_sanitize_request_text( $value ) {
	if ( null === $value || is_bool( $value ) || is_array( $value ) || is_object( $value ) ) {
		return '';
	}

	return sanitize_text_field( wp_unslash( (string) $value ) );
}

/**
 * REST sanitize_callback for free-text module attributes.
 *
 * @param mixed $param Raw REST param.
 * @return string
 */
function decm_rest_sanitize_text_field( $param ) {
	return decm_sanitize_request_text( $param );
}

/**
 * REST sanitize_callback for URL module attributes.
 *
 * @param mixed $param Raw REST param.
 * @return string
 */
function decm_rest_sanitize_url( $param ) {
	if ( null === $param || '' === $param ) {
		return '';
	}

	if ( ! is_string( $param ) && ! is_numeric( $param ) ) {
		return '';
	}

	return esc_url_raw( wp_unslash( (string) $param ) );
}

/**
 * Sanitize a comma-separated list of positive integers.
 *
 * @param mixed $param Raw value.
 * @return string Comma-separated IDs (no spaces).
 */
function decm_sanitize_csv_ints( $param ) {
	if ( function_exists( 'decm_sanitize_included_event_ids_param' ) ) {
		return decm_sanitize_included_event_ids_param( $param );
	}

	if ( null === $param || '' === $param ) {
		return '';
	}

	if ( is_array( $param ) ) {
		$ids = array_filter( array_map( 'absint', $param ) );
		return implode( ',', array_values( array_unique( $ids ) ) );
	}

	if ( ! is_string( $param ) && ! is_numeric( $param ) ) {
		return '';
	}

	$parts = preg_split( '/\s*,\s*/', trim( (string) $param ) );
	$ids   = array();
	foreach ( (array) $parts as $part ) {
		$id = absint( $part );
		if ( $id > 0 ) {
			$ids[] = $id;
		}
	}

	return implode( ',', array_values( array_unique( $ids ) ) );
}

/**
 * Sanitize scalar values in a module atts array (strings → sanitize_text_field).
 * Leaves non-scalars unchanged. Does not strip unknown keys (caller should whitelist).
 *
 * @param array $atts Raw attributes.
 * @return array
 */
function decm_sanitize_module_atts( array $atts ) {
	$clean = array();

	foreach ( $atts as $key => $value ) {
		$key = is_string( $key ) ? sanitize_key( $key ) : $key;

		if ( is_array( $value ) ) {
			$clean[ $key ] = decm_sanitize_module_atts( $value );
			continue;
		}

		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) {
			$clean[ $key ] = $value;
			continue;
		}

		$clean[ $key ] = decm_sanitize_request_text( $value );
	}

	return $clean;
}

/**
 * Merge request params into defaults, allowing only known keys, with text sanitization.
 *
 * @param array           $defaults Default atts (allowed keys).
 * @param WP_REST_Request $request  REST request.
 * @param array           $extra_keys Additional allowed keys (e.g. FullCalendar start/end).
 * @return array
 */
function decm_rest_merge_sanitized_atts( array $defaults, $request, array $extra_keys = array() ) {
	$allowed = array_unique( array_merge( array_keys( $defaults ), $extra_keys ) );
	$params  = ( $request instanceof WP_REST_Request ) ? $request->get_params() : (array) $request;
	$sanitized = array();

	foreach ( $allowed as $key ) {
		if ( ! array_key_exists( $key, $params ) ) {
			continue;
		}

		$value = $params[ $key ];
		if ( is_array( $value ) ) {
			$sanitized[ $key ] = array_map( 'decm_sanitize_request_text', $value );
		} elseif ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
			$sanitized[ $key ] = $value;
		} else {
			$sanitized[ $key ] = decm_sanitize_request_text( $value );
		}
	}

	return array_merge( $defaults, $sanitized );
}

/**
 * Whitelist WP_Query orderby values used by event modules.
 *
 * @param mixed  $orderby Raw value.
 * @param string $default Default when invalid.
 * @return string
 */
function decm_sanitize_event_orderby( $orderby, $default = 'startdate' ) {
	$allowed = array( 'startdate', 'enddate', 'title' );
	$orderby = decm_sanitize_request_text( $orderby );

	if ( '' === $orderby ) {
		return '';
	}

	return in_array( $orderby, $allowed, true ) ? $orderby : $default;
}

/**
 * Sanitize optional non-negative int REST params without turning empty into 0.
 *
 * @param mixed $param Raw value.
 * @return string|int Empty string or non-negative int.
 */
function decm_rest_sanitize_non_negative_int( $param ) {
	if ( null === $param || '' === $param ) {
		return '';
	}

	return absint( $param );
}

/**
 * Sanitize optional positive int REST params without turning empty into 0.
 *
 * @param mixed $param Raw value.
 * @return string|int Empty string or positive int (0 becomes '').
 */
function decm_rest_sanitize_positive_int( $param ) {
	if ( null === $param || '' === $param ) {
		return '';
	}

	$int = absint( $param );
	return $int > 0 ? $int : '';
}
