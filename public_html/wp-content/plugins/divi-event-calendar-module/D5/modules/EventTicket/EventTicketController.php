<?php
/**
 * REST endpoints for Event Ticket Visual Builder helpers.
 *
 * @package MEE\Modules\EventTicket
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

/**
 * Active Tickets Commerce gateways count (0 when Tickets Commerce is unavailable).
 *
 * @return int
 */
function decm_event_ticket_gateways_active_count() {
	if ( ! class_exists( '\TEC\Tickets\Commerce\Shortcodes\Checkout_Shortcode' ) ) {
		return 0;
	}

	try {
		$shortcode = new \TEC\Tickets\Commerce\Shortcodes\Checkout_Shortcode();
		if ( ! method_exists( $shortcode, 'get_gateways_active' ) ) {
			return 0;
		}
		return (int) $shortcode->get_gateways_active();
	} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		return 0;
	}
}

/**
 * REST: ticket / checkout status for the Event Ticket module in VB.
 *
 * Replaces the old non-existent `/tec/v1/ticket-status` call.
 *
 * @return void
 */
function decm_register_event_ticket_rest_routes() {
	register_rest_route(
		'divi-event-calendar/v1',
		'/ticket-status',
		array(
			'methods'             => 'GET',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'callback'            => static function () {
				return rest_ensure_response(
					array(
						'gateways_active' => decm_event_ticket_gateways_active_count(),
						'events'          => array(),
					)
				);
			},
		)
	);
}
add_action( 'rest_api_init', 'decm_register_event_ticket_rest_routes' );
