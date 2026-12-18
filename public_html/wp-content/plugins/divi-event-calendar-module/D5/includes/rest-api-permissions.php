<?php
/**
 * REST permission callbacks for module endpoints (Visual Builder / editors).
 *
 * These routes are not public catalog APIs; they expose aggregated event and filter data
 * for module previews. Access is limited to users who can edit posts, with standard
 * WP REST cookie authentication (X-WP-Nonce) on the client.
 *
 * @package Divi_Event_Calendar_Module
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current user may call DECM module REST endpoints.
 *
 * @return bool|WP_Error
 */
function decm_rest_permission_builder_data() {
	if ( ! is_user_logged_in() ) {
		return new WP_Error(
			'rest_forbidden',
			__( 'You must be logged in to access this endpoint.', 'decm-divi-event-calendar-module' ),
			array( 'status' => 401 )
		);
	}

	if ( ! current_user_can( 'edit_posts' ) ) {
		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to access this resource.', 'decm-divi-event-calendar-module' ),
			array( 'status' => 403 )
		);
	}

	return true;
}

/**
 * Instructor options for Events Feed builder settings (published titles only).
 *
 * @return bool
 */
function decm_rest_permission_event_instructors() {
	return true;
}

/**
 * Event Series options for Events Feed builder settings (published titles only).
 *
 * @return bool
 */
function decm_rest_permission_event_series() {
	return true;
}
