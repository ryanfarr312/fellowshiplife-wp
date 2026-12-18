<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

add_action('rest_api_init', 'register_decm_events_api_endpoint');

function register_decm_events_api_endpoint() {
    register_rest_route('decm/v1', '/carousel', array(
        'methods' => 'GET',
        'callback' => 'get_decm_events_data',
        // Builder preview only (frontend carousel is PHP SSR). Require editor + REST nonce.
        'permission_callback' => 'decm_rest_permission_builder_data',
        'args' => array(
            'show_rsvp_feed_respond' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'show_rsvp_feed_left' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'show_ticket_feed_respond' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'show_ticket_feed_left' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'event_count' => array(
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
            'date_format' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'time_format' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'excerpt_length' => array(
                'sanitize_callback' => 'decm_rest_sanitize_non_negative_int',
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
            'excerpt_content' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'show_name' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'enable_organizer_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'enable_series_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'custom_series_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('_blank', '_self'));
                }
            ),
            'category_links_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('_blank', '_self'));
                }
            ),
            'enable_tag_links' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'custom_tag_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('_blank', '_self'));
                }
            ),
            'venue_website_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('_blank', '_self'));
                }
            ),
            'organizer_website_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('_blank', '_self'));
                }
            ),
            'enable_organizer_website_linkable' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'enable_venue_website_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'hide_comma_tag' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'hide_comma_cat' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'hide_coma_tag' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'hide_coma_cat' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'enable_venue_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'show_past' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off', 'future_events', 'past_events', 'past_future_events', 'both'), true);
                }
            ),
            'show_postponed_canceled_event' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'show_virtual_events' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'show_hybrid_event' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'show_recurring_event' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'limit_recurring_count' => array(
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
            'cutoff_ongoing_events' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('cut_end_date_reached', 'cut_start_date_reached'), true);
                }
            ),
            'event_order' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('Ascending', 'Descending'), true);
                }
            ),
            'show_place_left_tickets' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'show_place_left_rsvp' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'show_respond_now' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'Show_purchase_now' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'blog_offset' => array(
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
            'event_ofset_number' => array(
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
            'included_categories' => array(
                'sanitize_callback' => 'decm_sanitize_csv_ints',
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'use_current_loop' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'event_selection' => array(
                'validate_callback' => function( $param ) {
                    return in_array(
                        $param,
                        array(
                            'all_event',
                            'use_current_loop',
                            'use_current_loop_series',
                            'related_event',
                            'featured_events',
                            'custom_event',
                            'specific_events',
                            '',
                        ),
                        true
                    );
                },
            ),
            'related_event_checkbox' => array(
                'validate_callback' => function( $param ) {
                    return in_array(
                        $param,
                        array(
                            'same_cate',
                            'same_tag',
                            'same_venue',
                            'same_org',
                            'same_instructor',
                            'related_event_by_series',
                            '',
                        ),
                        true
                    );
                },
            ),
            'included_event_ids' => array(
                'sanitize_callback' => function( $param ) {
                    return function_exists( 'decm_sanitize_included_event_ids_param' )
                        ? decm_sanitize_included_event_ids_param( $param )
                        : ( is_string( $param ) ? $param : '' );
                },
            ),
            'event_selection_cat' => array(
                'sanitize_callback' => 'decm_sanitize_csv_ints',
                'validate_callback' => function( $param ) {
                    return is_string( $param );
                },
            ),
            'event_selection_tag' => array(
                'sanitize_callback' => 'decm_sanitize_csv_ints',
                'validate_callback' => function( $param ) {
                    return is_string( $param );
                },
            ),
            'event_selection_org' => array(
                'sanitize_callback' => 'decm_sanitize_csv_ints',
                'validate_callback' => function( $param ) {
                    return is_string( $param );
                },
            ),
            'event_selection_instructor' => array(
                'sanitize_callback' => 'decm_sanitize_csv_ints',
                'validate_callback' => function( $param ) {
                    return is_string( $param );
                },
            ),
            'event_selection_venue' => array(
                'sanitize_callback' => 'decm_sanitize_csv_ints',
                'validate_callback' => function( $param ) {
                    return is_string( $param );
                },
            ),
            'event_selection_series' => array(
                'sanitize_callback' => 'decm_sanitize_csv_ints',
                'validate_callback' => function( $param ) {
                    return is_string( $param );
                },
            ),
            'date_selection_type' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function( $param ) {
                    return in_array( $param, array( 'none', 'date_range', '' ), true );
                },
            ),
            'startdatepicker' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function( $param ) {
                    return is_string( $param );
                },
            ),
            'enddatepicker' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function( $param ) {
                    return is_string( $param );
                },
            ),
            'organizer_email_linkable' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'website_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('custom_text', 'default_text', 'show_url', 'off'), true);
                }
            ),
            'enable_cat_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'enable_tag_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'enable_org_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'category_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('in_same_window', 'new_tab'), true);
                }
            ),
            'tag_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('in_same_window', 'new_tab'), true);
                }
            ),
            'org_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('in_same_window', 'new_tab'), true);
                }
            ),
            'venue_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('in_same_window', 'new_tab'), true);
                }
            ),
            'website_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('in_same_window', 'new_tab'), true);
                }
            ),
            'single_event_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('default', 'disable_link', 'custom_link_replace', 'redirect_website_link'), true);
                }
            ),
            'custom_event_link' => array(
                'sanitize_callback' => 'decm_rest_sanitize_url',
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'custome_single_event_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('in_same_window', 'new_tab'), true);
                }
            ),
            'disable_title_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'disable_image_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'disable_button_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'entire_event_clickable' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'), true);
                }
            ),
            'custom_web_link' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'custom_website_link_text' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'custom_website_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('_blank', '_self'));
                }
            ),
            'enable_category_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'event_status_notice' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'event_virtual_hybrid_notice' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'event_status_reason' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'event_series_name' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'event_series_label' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'event_series_icon' => array(
                'sanitize_callback' => 'decm_rest_sanitize_text_field',
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'enable_location_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'custom_location_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('_blank', '_self'));
                }
            ),
            'map_height' => array(
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
            'map_width' => array(
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
            'show_location' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'location_street_address' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'location_street_comma' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'location_locality' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'location_locality_comma' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'show_location_state' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'show_location_state_comma' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'location_postal_code' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'location_postal_code_comma' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'location_country' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'location_country_comma' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'show_postal_code_before_locality' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
        )
    ));
}

/**
 * Attribute keys for event selection (must survive shortcode_atts merge).
 *
 * @return string[]
 */
function decm_carousel_get_event_selection_attr_keys() {
	return array(
		'event_selection',
		'related_event_checkbox',
		'included_event_ids',
		'event_selection_cat',
		'event_selection_tag',
		'event_selection_org',
		'event_selection_instructor',
		'event_selection_venue',
		'event_selection_series',
		'date_selection_type',
		'startdatepicker',
		'enddatepicker',
		'cat',
	);
}

/**
 * Normalize event selection attributes (aligned with Events Feed).
 *
 * @param array<string, mixed> $atts Module attributes.
 * @return array<string, mixed>
 */
function decm_carousel_normalize_event_selection_atts( $atts ) {
	$event_selection      = $atts['event_selection'] ?? '';
	$use_current_loop_raw = $atts['use_current_loop'] ?? 'off';

	if ( '' === $event_selection ) {
		$event_selection = ( 'on' === $use_current_loop_raw || 'true' === $use_current_loop_raw )
			? 'use_current_loop'
			: 'all_event';
	}

	$atts['event_selection']  = $event_selection;
	$atts['use_current_loop'] = ( 'use_current_loop' === $event_selection ) ? 'true' : 'false';

	$is_custom_selection = ( 'custom_event' === $event_selection );
	$is_specific_events  = ( 'specific_events' === $event_selection );
	$is_all_events       = ( 'all_event' === $event_selection );

	$atts['included_event_ids'] = $is_specific_events ? (string) ( $atts['included_event_ids'] ?? '' ) : '';

	if ( ! $is_custom_selection ) {
		$atts['event_selection_cat']        = '';
		$atts['event_selection_tag']        = '';
		$atts['event_selection_org']        = '';
		$atts['event_selection_instructor'] = '';
		$atts['event_selection_venue']      = '';
		$atts['event_selection_series']     = '';
		$atts['date_selection_type']        = 'none';
		$atts['startdatepicker']            = '';
		$atts['enddatepicker']              = '';
	} elseif ( 'date_range' !== ( $atts['date_selection_type'] ?? 'none' ) ) {
		$atts['startdatepicker'] = '';
		$atts['enddatepicker']   = '';
	}

	$legacy_cat = (string) ( $atts['included_categories'] ?? '' );
	if ( $is_custom_selection ) {
		$atts['cat'] = (string) ( $atts['event_selection_cat'] ?? '' );
		if ( '' === $atts['cat'] && '' !== $legacy_cat ) {
			$atts['cat'] = $legacy_cat;
		}
	} elseif ( $is_all_events && '' !== $legacy_cat ) {
		$atts['cat'] = $legacy_cat;
	} elseif ( ! $is_all_events ) {
		$atts['cat'] = '';
	}

	return $atts;
}

/**
 * Build tribe_events tax_query from carousel selection attributes.
 *
 * @param array<string, mixed> $atts Module attributes.
 * @return array<int|string, mixed>
 */
function decm_carousel_build_event_tax_query( $atts ) {
	$tax_query_parts = array();
	$is_custom       = ( 'custom_event' === ( $atts['event_selection'] ?? '' ) );

	if ( ! empty( $atts['cat'] ) ) {
		$cats = strpos( (string) $atts['cat'], ',' ) !== false
			? array_map( 'trim', explode( ',', (string) $atts['cat'] ) )
			: array( trim( (string) $atts['cat'] ) );
		$cats = array_values( array_filter( $cats ) );

		if ( ! empty( $cats ) ) {
			$tax_query_parts[] = array(
				'taxonomy' => 'tribe_events_cat',
				'field'    => 'term_id',
				'terms'    => array_map( 'intval', $cats ),
				'operator' => 'IN',
			);
		}
	}

	if ( $is_custom && ! empty( $atts['event_selection_tag'] ) ) {
		$tags = array_values(
			array_filter(
				array_map(
					'intval',
					array_map( 'trim', explode( ',', (string) $atts['event_selection_tag'] ) )
				)
			)
		);
		if ( ! empty( $tags ) ) {
			$tax_query_parts[] = array(
				'taxonomy' => 'post_tag',
				'field'    => 'term_id',
				'terms'    => $tags,
				'operator' => 'IN',
			);
		}
	}

	if ( empty( $tax_query_parts ) ) {
		return array();
	}

	return array_merge( array( 'relation' => 'AND' ), $tax_query_parts );
}

/**
 * Apply event selection constraints to tribe_get_events query args.
 *
 * @param array<string, mixed> $args         Query args (by reference).
 * @param array<string, mixed> $atts         Module attributes.
 * @param array<string, mixed> $current_page Current page context.
 */
function decm_carousel_apply_event_selection_query_args( array &$args, array $atts, array $current_page = array() ) {
	if ( ! isset( $args['meta_query'] ) || ! is_array( $args['meta_query'] ) ) {
		$args['meta_query'] = array();
	}

	$post_type = get_post_type( $current_page['id'] ?? 0 );
	$cat_slug  = get_queried_object();
	$categslug = ( isset( $cat_slug->slug ) && '' !== $cat_slug->slug ) ? $cat_slug->slug : '';
	$categ_id  = ( isset( $cat_slug->term_id ) && '' !== $cat_slug->term_id ) ? $cat_slug->term_id : '';

	if ( 'true' === ( $atts['use_current_loop'] ?? 'false' ) ) {
		if ( 'tribe_events' === $post_type ) {
			$args['ID'] = $current_page['id'] ?? get_the_ID();
		}
		if ( $categslug ) {
			$args['included_categories'] = $categslug;
			$event_tax                     = array(
				array(
					'taxonomy' => 'tribe_events_cat',
					'field'    => 'term_id',
					'terms'    => $categ_id,
				),
			);
			$args['tax_query'] = $event_tax; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
	}

	if ( ( $atts['event_selection'] ?? '' ) === 'custom_event' ) {
		$venue_ids = ! empty( $atts['event_selection_venue'] )
			? array_values( array_filter( array_map( 'intval', explode( ',', (string) $atts['event_selection_venue'] ) ) ) )
			: array();
		if ( ! empty( $venue_ids ) ) {
			$args['meta_query'][] = array(
				'key'     => '_EventVenueID',
				'value'   => $venue_ids,
				'compare' => 'IN',
				'type'    => 'NUMERIC',
			);
		}

		$org_ids = ! empty( $atts['event_selection_org'] )
			? array_values( array_filter( array_map( 'intval', explode( ',', (string) $atts['event_selection_org'] ) ) ) )
			: array();
		if ( ! empty( $org_ids ) ) {
			$args['meta_query'][] = array(
				'key'     => '_EventOrganizerID',
				'value'   => $org_ids,
				'compare' => 'IN',
				'type'    => 'NUMERIC',
			);
		}

		if (
			! empty( $atts['event_selection_instructor'] )
			&& function_exists( 'decm_event_display_get_instructor_meta_key' )
		) {
			$instructor_ids = array_values(
				array_filter(
					array_map( 'intval', explode( ',', (string) $atts['event_selection_instructor'] ) )
				)
			);
			$meta_key = decm_event_display_get_instructor_meta_key();
			if ( ! empty( $instructor_ids ) && ! empty( $meta_key ) ) {
				$args['meta_query'][] = array(
					'key'     => $meta_key,
					'value'   => $instructor_ids,
					'compare' => 'IN',
					'type'    => 'NUMERIC',
				);
			}
		}

		if (
			( $atts['date_selection_type'] ?? '' ) === 'date_range'
			&& ! empty( $atts['startdatepicker'] )
			&& ! empty( $atts['enddatepicker'] )
		) {
			$start_date = gmdate( 'Y-m-d', strtotime( (string) $atts['startdatepicker'] ) );
			$end_date   = gmdate( 'Y-m-d', strtotime( (string) $atts['enddatepicker'] ) );

			$args['meta_query'][] = array(
				'key'     => '_EventStartDate',
				'value'   => $start_date,
				'compare' => '>=',
				'type'    => 'DATETIME',
			);
			$args['meta_query'][] = array(
				'key'     => '_EventEndDate',
				'value'   => $end_date,
				'compare' => '<=',
				'type'    => 'DATETIME',
			);
		}

		if ( ! empty( $atts['event_selection_series'] ) ) {
			$series_ids = array_values(
				array_filter(
					array_map( 'intval', explode( ',', (string) $atts['event_selection_series'] ) )
				)
			);
			if ( ! empty( $series_ids ) ) {
				$event_ids = function_exists( 'decm_get_event_ids_for_series_ids' )
					? decm_get_event_ids_for_series_ids( $series_ids )
					: array();
				$args['post__in'] = ! empty( $event_ids ) ? $event_ids : array( 0 );
			}
		}
	}

	if ( ( $atts['event_selection'] ?? '' ) === 'featured_events' ) {
		$args['meta_query'][] = array(
			'key'   => '_tribe_featured',
			'value' => '1',
		);
	}

	if ( function_exists( 'decm_apply_specific_event_ids_to_query_args' ) ) {
		decm_apply_specific_event_ids_to_query_args( $args, $atts );
	}

	if ( function_exists( 'decm_event_display_apply_dynamic_event_selection_args' ) ) {
		decm_event_display_apply_dynamic_event_selection_args( $args, $atts );
	}

	$series_mode = ( $atts['event_selection'] ?? '' ) === 'use_current_loop_series'
		|| (
			( $atts['event_selection'] ?? '' ) === 'related_event'
			&& ( $atts['related_event_checkbox'] ?? '' ) === 'related_event_by_series'
		);
	$series_mode_table = decm_get_series_relationships_table_name();
	if ( $series_mode && function_exists( 'tec_event_series' ) && '' !== $series_mode_table ) {
		$event_post = get_queried_object();
		$event_id   = ( $event_post instanceof WP_Post && 'tribe_events' === $event_post->post_type ) ? (int) $event_post->ID : 0;

		if ( $event_id ) {
			$series    = tec_event_series( $event_id );
			$series_id = ( ! empty( $series ) && isset( $series->ID ) ) ? (int) $series->ID : 0;

			if ( $series_id ) {
				$event_ids = function_exists( 'decm_get_event_ids_for_series_ids' )
					? decm_get_event_ids_for_series_ids( array( $series_id ) )
					: array();
				$args['post__in'] = ! empty( $event_ids ) ? $event_ids : array( 0 );
			}
		}
	}

	if ( 'related_event' === ( $atts['event_selection'] ?? '' ) ) {
		$exclude_id = 0;
		$event_post = get_queried_object();
		if ( $event_post instanceof WP_Post && 'tribe_events' === $event_post->post_type ) {
			$exclude_id = (int) $event_post->ID;
		}
		if ( $exclude_id ) {
			$args['post__not_in'] = array_unique(
				array_merge( (array) ( $args['post__not_in'] ?? array() ), array( $exclude_id ) )
			);
		}
	}

	if ( ! empty( $args['meta_query'] ) && count( $args['meta_query'] ) > 1 && ! isset( $args['meta_query']['relation'] ) ) {
		$args['meta_query'] = array_merge( array( 'relation' => 'AND' ), $args['meta_query'] );
	}
}

function get_decm_events_data(WP_REST_Request $request) {
    // Check if The Events Calendar plugin is active
    if (!function_exists('tribe_get_events')) {
        return new WP_Error('tribe_events_missing', 'The Events Calendar plugin is not active', array('status' => 404));
    }

    // Prepare the attributes array from the request parameters
    $atts = array(
        'show_rsvp_feed_respond' => $request->get_param('show_rsvp_feed_respond'),
        'show_rsvp_feed_left' => $request->get_param('show_rsvp_feed_left'),
        'show_ticket_feed_respond' => $request->get_param('show_ticket_feed_respond'),
        'show_ticket_feed_left' => $request->get_param('show_ticket_feed_left'),
        'event_count' => $request->get_param('event_count'),
        'date_format' => $request->get_param('date_format'),
        'time_format' => $request->get_param('time_format'),
        'show_name' => $request->get_param('show_name'),
        'enable_organizer_link' => $request->get_param('enable_organizer_link'),
        'enable_series_link' => $request->get_param('enable_series_link'),
        'custom_series_link_target' => $request->get_param('custom_series_link_target'),
        'category_links_target' => $request->get_param('category_links_target'),
        'enable_tag_links' => $request->get_param('enable_tag_links'),
        'custom_tag_link_target' => $request->get_param('custom_tag_link_target'),
        'venue_website_link_target' => $request->get_param('venue_website_link_target'),
        'organizer_website_link_target' => $request->get_param('organizer_website_link_target'),
        'enable_organizer_website_linkable' => $request->get_param('enable_organizer_website_linkable'),
        'enable_venue_website_link' => $request->get_param('enable_venue_website_link'),
        'hide_comma_tag' => $request->get_param('hide_comma_tag'),
        'hide_comma_cat' => $request->get_param('hide_comma_cat'),
        'hide_coma_tag' => $request->get_param('hide_coma_tag') ?: $request->get_param('hide_comma_tag'),
        'hide_coma_cat' => $request->get_param('hide_coma_cat') ?: $request->get_param('hide_comma_cat'),
        'enable_venue_link' => $request->get_param('enable_venue_link'),
        'show_past' => $request->get_param('show_past'),
        'show_postponed_canceled_event' => $request->get_param('show_postponed_canceled_event'),
        'show_virtual_events' => $request->get_param('show_virtual_events'),
        'show_hybrid_event' => $request->get_param('show_hybrid_event'),
        'show_recurring_event' => $request->get_param('show_recurring_event'),
        'limit_recurring_count' => $request->get_param('limit_recurring_count'),
        'cutoff_ongoing_events' => $request->get_param('cutoff_ongoing_events'),
        'event_order' => $request->get_param('event_order'),
        'show_place_left_tickets' => $request->get_param('show_place_left_tickets'),
        'show_place_left_rsvp' => $request->get_param('show_place_left_rsvp'),
        'show_respond_now' => $request->get_param('show_respond_now'),
        'Show_purchase_now' => $request->get_param('Show_purchase_now'),
        'blog_offset' => null !== $request->get_param('blog_offset')
            ? $request->get_param('blog_offset')
            : $request->get_param('event_ofset_number'),
        'event_ofset_number' => $request->get_param('event_ofset_number'),
        'included_categories' => $request->get_param('included_categories'),
        'use_current_loop' => $request->get_param('use_current_loop'),
        'event_selection' => $request->get_param('event_selection'),
        'related_event_checkbox' => $request->get_param('related_event_checkbox'),
        'included_event_ids' => $request->get_param('included_event_ids'),
        'event_selection_cat' => $request->get_param('event_selection_cat'),
        'event_selection_tag' => $request->get_param('event_selection_tag'),
        'event_selection_org' => $request->get_param('event_selection_org'),
        'event_selection_instructor' => $request->get_param('event_selection_instructor'),
        'event_selection_venue' => $request->get_param('event_selection_venue'),
        'event_selection_series' => $request->get_param('event_selection_series'),
        'date_selection_type' => $request->get_param('date_selection_type'),
        'startdatepicker' => $request->get_param('startdatepicker'),
        'enddatepicker' => $request->get_param('enddatepicker'),
        'organizer_email_linkable' => $request->get_param('organizer_email_linkable'),
        'website_link' => $request->get_param('website_link'),
        'custom_website_link_text' => $request->get_param('custom_website_link_text'),
        'custom_website_link_target' => $request->get_param('custom_website_link_target'),
        'enable_category_link' => $request->get_param('enable_category_link'),
        'event_status_notice' => $request->get_param('event_status_notice'),
        'event_virtual_hybrid_notice' => $request->get_param('event_virtual_hybrid_notice'),
        'event_status_reason' => $request->get_param('event_status_reason'),
        'event_series_name' => $request->get_param('event_series_name'),
        'event_series_label' => $request->get_param('event_series_label'),
        'event_series_icon' => $request->get_param('event_series_icon'),
        'enable_location_link' => $request->get_param('enable_location_link'),
        'custom_location_link_target' => $request->get_param('custom_location_link_target'),
        'map_height' => $request->get_param('map_height'),
        'map_width' => $request->get_param('map_width'),
		'excerpt'  => $request->get_param('excerpt_length'),
		'excerpt_content' => $request->get_param('excerpt_content'),
        'show_location' => $request->get_param('show_location'),
        'location_street_address' => $request->get_param('location_street_address'),
        'location_street_comma' => $request->get_param('location_street_comma'),
        'location_locality' => $request->get_param('location_locality'),
        'location_locality_comma' => $request->get_param('location_locality_comma'),
        'show_location_state' => $request->get_param('show_location_state'),
        'show_location_state_comma' => $request->get_param('show_location_state_comma'),
        'location_postal_code' => $request->get_param('location_postal_code'),
        'location_postal_code_comma' => $request->get_param('location_postal_code_comma'),
        'location_country' => $request->get_param('location_country'),
        'location_country_comma' => $request->get_param('location_country_comma'),
        'show_postal_code_before_locality' => $request->get_param('show_postal_code_before_locality'),
        'enable_cat_link' => $request->get_param('enable_cat_link'),
        'enable_tag_link' => $request->get_param('enable_tag_link'),
        'enable_org_link' => $request->get_param('enable_org_link'),
        'category_link_target' => $request->get_param('category_link_target'),
        'tag_link_target' => $request->get_param('tag_link_target'),
        'org_link_target' => $request->get_param('org_link_target'),
        'venue_link_target' => $request->get_param('venue_link_target'),
        'website_link_target' => $request->get_param('website_link_target'),
        'single_event_link' => $request->get_param('single_event_link'),
        'custom_event_link' => $request->get_param('custom_event_link'),
        'custome_single_event_link' => $request->get_param('custome_single_event_link'),
        'disable_title_link' => $request->get_param('disable_title_link'),
        'disable_image_link' => $request->get_param('disable_image_link'),
        'disable_button_link' => $request->get_param('disable_button_link'),
        'entire_event_clickable' => $request->get_param('entire_event_clickable'),
        'custom_web_link' => $request->get_param('custom_web_link'),
    );

    // Set default values if parameters are not provided
    $defaults = array(
        'show_rsvp_feed_respond' => 'on',
        'show_rsvp_feed_left' => 'on',
        'show_ticket_feed_respond' => 'on',
        'show_ticket_feed_left' => 'on',
        'event_count' => 5,
        'date_format' => '',
        'time_format' => '',
        'show_name' => 'on',
        'enable_organizer_link' => 'off',
        'enable_series_link' => 'on',
        'custom_series_link_target' => '_blank',
        'category_links_target' => '_blank',
        'enable_tag_links' => 'on',
        'custom_tag_link_target' => '_blank',
        'venue_website_link_target' => '_blank',
        'organizer_website_link_target' => '_blank',
        'enable_organizer_website_linkable' => 'on',
        'enable_venue_website_link' => 'on',
        'hide_comma_tag' => 'off',
        'hide_comma_cat' => 'off',
        'hide_coma_tag' => 'off',
        'hide_coma_cat' => 'off',
        'enable_venue_link' => 'off',
        'show_past' => 'future_events',
        'show_postponed_canceled_event' => 'off',
        'show_virtual_events' => 'off',
        'show_hybrid_event' => 'off',
        'show_recurring_event' => 'on',
        'limit_recurring_count' => 6,
        'cutoff_ongoing_events' => 'cut_end_date_reached',
        'event_order' => 'Ascending',
        'show_place_left_tickets' => 'on',
        'show_place_left_rsvp' => 'on',
        'show_respond_now' => 'on',
        'Show_purchase_now' => 'on',
        'blog_offset' => 0,
        'included_categories' => '',
        'use_current_loop' => 'off',
        'event_selection' => 'all_event',
        'related_event_checkbox' => '',
        'included_event_ids' => '',
        'event_selection_cat' => '',
        'event_selection_tag' => '',
        'event_selection_org' => '',
        'event_selection_instructor' => '',
        'event_selection_venue' => '',
        'event_selection_series' => '',
        'date_selection_type' => 'none',
        'startdatepicker' => '',
        'enddatepicker' => '',
        'organizer_email_linkable' => 'on',
        'website_link' => 'default_text',
        'custom_website_link_text' => '',
        'custom_website_link_target' => '_blank',
        'enable_category_link' => 'on',
        'event_status_notice' => 'on',
        'event_virtual_hybrid_notice' => 'on',
        'event_status_reason' => 'on',
        'event_series_name' => 'on',
        'event_series_label' => '',
        'event_series_icon' => '',
        'enable_location_link' => 'on',
        'custom_location_link_target' => '_blank',
        'map_height' => 350,
        'map_width' => 800,
		'excerpt'  => 270,
        'show_location' => 'off',
        'location_street_address' => 'on',
        'location_street_comma' => 'on',
        'location_locality' => 'on',
        'location_locality_comma' => 'on',
        'show_location_state' => 'on',
        'show_location_state_comma' => 'on',
        'location_postal_code' => 'on',
        'location_postal_code_comma' => 'on',
        'location_country' => 'on',
        'location_country_comma' => 'on',
        'show_postal_code_before_locality' => 'off',
        'enable_cat_link' => 'on',
        'enable_tag_link' => 'on',
        'enable_org_link' => 'off',
        'category_link_target' => 'in_same_window',
        'tag_link_target' => 'in_same_window',
        'org_link_target' => 'in_same_window',
        'venue_link_target' => 'in_same_window',
        'website_link_target' => 'in_same_window',
        'single_event_link' => 'default',
        'custom_event_link' => '',
        'custome_single_event_link' => 'in_same_window',
        'disable_title_link' => 'off',
        'disable_image_link' => 'off',
        'disable_button_link' => 'off',
        'entire_event_clickable' => 'off',
        'custom_web_link' => '',
    );

    // Merge provided parameters with defaults
    $atts = wp_parse_args(array_filter($atts), $defaults);
    if ( function_exists( 'decm_sanitize_module_atts' ) ) {
        $atts = decm_sanitize_module_atts( $atts );
    }
    if ( ! empty( $atts['custom_event_link'] ) && function_exists( 'decm_rest_sanitize_url' ) ) {
        $atts['custom_event_link'] = decm_rest_sanitize_url( $atts['custom_event_link'] );
    }
    $atts = decm_carousel_normalize_link_atts( $atts );

    // Get the current page data
    $current_page = array(
        'id' => get_the_ID(),
    );

    // Call the original function with the prepared parameters
    $events_data = get_blog_posts_events( $atts, array(), $current_page );

    // Return the response
    return new WP_REST_Response($events_data, 200);
}


function get_blog_posts_events(  $atts = array(), $conditional_tags = array(), $current_page = array()  ) {
	global $paged, $post, $wp_query, $et_fb_processing_shortcode_object, $et_pb_rendering_column_content;

	/**
	 * Check if events calendar plugin method exists
	 */


	if ( !function_exists( 'tribe_get_events' ) ) {
		return array();
	}

	if ( isset( $atts['event_ofset_number'] ) && ( ! isset( $atts['blog_offset'] ) || '' === $atts['blog_offset'] ) ) {
		$atts['blog_offset'] = $atts['event_ofset_number'];
	}

	// Backward compat: REST previously passed current_page as the 2nd argument.
	if ( empty( $current_page ) && ! empty( $conditional_tags ) && isset( $conditional_tags['id'] ) ) {
		$current_page      = $conditional_tags;
		$conditional_tags = array();
	}

	$incoming_atts       = is_array( $atts ) ? $atts : array();
	$preserved_selection = array();
	foreach ( decm_carousel_get_event_selection_attr_keys() as $selection_key ) {
		if ( array_key_exists( $selection_key, $incoming_atts ) ) {
			$preserved_selection[ $selection_key ] = $incoming_atts[ $selection_key ];
		}
	}

//	$atts  = array();


	
	global $post;
	$output = '';


	$atts = shortcode_atts( apply_filters( 'decm_events_atts', array(
		'cat' => $incoming_atts['cat'] ?? ( $incoming_atts['included_categories'] ?? '' ),
		'month' => '',
		'limit' => $atts['event_count'],
		'eventdetails' => 'true',
		'showtime' => 'true',
		'show_timezone' => 'true',
		'show_pagination'=>'true',
		'time' => null,
		'past' => decm_carousel_map_show_past_to_legacy( $atts['show_past'] ?? 'future_events' ),
		'show_past' => decm_carousel_normalize_show_past( $atts['show_past'] ?? 'future_events' ),
		'show_postponed_canceled_event' => $atts['show_postponed_canceled_event'] ?? 'off',
		'show_virtual_events' => $atts['show_virtual_events'] ?? 'off',
		'show_hybrid_event' => $atts['show_hybrid_event'] ?? 'off',
		'show_recurring_event' => $atts['show_recurring_event'] ?? 'on',
		'limit_recurring_count' => $atts['limit_recurring_count'] ?? 6,
		'cutoff_ongoing_events' => $atts['cutoff_ongoing_events'] ?? 'cut_end_date_reached',
		'event_order' => $atts['event_order'] ?? 'Ascending',
		'show_place_left_tickets' => $atts['show_place_left_tickets'] ?? 'on',
		'show_place_left_rsvp' => $atts['show_place_left_rsvp'] ?? 'on',
		'show_respond_now' => $atts['show_respond_now'] ?? 'on',
		'Show_purchase_now' => $atts['Show_purchase_now'] ?? 'on',
		'venue' => 'false',
		'location' => 'false',
		'organizer' => null,
		'price' => null,
		'weburl' => null,
		'categories' => 'false',
		'schema' => 'true',
		'message' => '',
		'key' => 'End Date',
		'order' => 'ASC',
		'orderby' => 'startdate',
		'viewall' => 'false',
		'excerpt' => 'false',
		'showdetail' => 'false',
		'thumb' => 'false',
		'thumbsize' => '',
		'thumbwidth' => '',
		'thumbheight' => '',
		'contentorder' => apply_filters( 'decm_details_order', ' thumbnail,title, title2, date, venue, location, organizer, price, ticket, rsvp, categories, tags, weburl, additional_fields, excerpt, showdetail', $atts ),
		'event_tax' => '',
		'date_format' => '',
		'time_format' => '',
		'layout' => '',
		'columns' => '',
		'button_align' => 'false',
		'image_align' => '',
		'cards_spacing' => '',
		'blog_offset' => '',
		'view_more_text' => 'View More',
		'columns_phone' => '',
		'columns_tablet' => '',
		'included_categories' => $atts['included_categories'] ?? '',
		'header_level' => '',
		'show_data_one_line' => '',
		'show_preposition' => '',
		'render_slug' => '',
		'use_current_loop' => ( 'on' === ( $atts['use_current_loop'] ?? 'off' ) ? 'true' : 'false' ),
		'custom_icon' => '',
		'ajax_load_more_button_icon'=>'',
		'pagination_type' =>'',
		'align'           => '',
		'show_icon_label'=>'',
		'show_location' => $atts['show_location'] ?? 'off',
		'location_street_address' => $atts['location_street_address'] ?? 'on',
		'location_street_comma' => $atts['location_street_comma'] ?? 'on',
		'location_locality' => $atts['location_locality'] ?? 'on',
		'location_locality_comma' => $atts['location_locality_comma'] ?? 'on',
		'show_location_state' => $atts['show_location_state'] ?? 'on',
		'show_location_state_comma' => $atts['show_location_state_comma'] ?? 'on',
		'location_postal_code' => $atts['location_postal_code'] ?? 'on',
		'location_postal_code_comma' => $atts['location_postal_code_comma'] ?? 'on',
		'location_country' => $atts['location_country'] ?? 'on',
		'location_country_comma' => $atts['location_country_comma'] ?? 'on',
		'show_postal_code_before_locality' => $atts['show_postal_code_before_locality'] ?? 'off',
		'hide_coma_cat' => $atts['hide_coma_cat'] ?? 'off',
		'hide_coma_tag' => $atts['hide_coma_tag'] ?? 'off',
		'enable_venue_link' => $atts['enable_venue_link'] ?? 'off',
		'enable_org_link' => $atts['enable_org_link'] ?? 'off',
		'enable_organizer_link' => $atts['enable_organizer_link'] ?? ( $atts['enable_org_link'] ?? 'off' ),
		'venue_link_target' => $atts['venue_link_target'] ?? 'in_same_window',
		'org_link_target' => $atts['org_link_target'] ?? 'in_same_window',
		'custom_venue_link_target' => $atts['custom_venue_link_target'] ?? '_self',
		'custom_organizer_link_target' => $atts['custom_organizer_link_target'] ?? '_self',
		'enable_cat_link' => $atts['enable_cat_link'] ?? 'on',
		'enable_category_link' => $atts['enable_category_link'] ?? ( $atts['enable_cat_link'] ?? 'on' ),
		'category_link_target' => $atts['category_link_target'] ?? 'in_same_window',
		'category_links_target' => $atts['category_links_target'] ?? '_blank',
		'enable_tag_link' => $atts['enable_tag_link'] ?? 'on',
		'enable_tag_links' => $atts['enable_tag_links'] ?? ( $atts['enable_tag_link'] ?? 'on' ),
		'tag_link_target' => $atts['tag_link_target'] ?? 'in_same_window',
		'custom_tag_link_target' => $atts['custom_tag_link_target'] ?? '_blank',
		'website_link' => $atts['website_link'] ?? 'default_text',
		'website_link_target' => $atts['website_link_target'] ?? 'in_same_window',
		'custom_website_link_target' => $atts['custom_website_link_target'] ?? '_blank',
		'custom_web_link' => $atts['custom_web_link'] ?? '',
		'custom_website_link_text' => $atts['custom_website_link_text'] ?? '',

	), $incoming_atts ), $incoming_atts, 'decm-events-atts' );

	$atts = array_merge( $atts, $preserved_selection );
	$atts = decm_carousel_normalize_event_selection_atts( $atts );
	$atts = decm_carousel_normalize_link_atts( $atts );

	$atts['event_tax'] = decm_carousel_build_event_tax_query( $atts );

	

	// Past/Future date filtering (aligned with Event Display).
	// Prefer TEC start_date/end_date args over meta_query — CT1 occurrence expansion
	// breaks when date filters are applied as stacked postmeta JOINs.
	$meta_date_compare = '>=';
	$meta_date_date    = current_time( 'Y-m-d H:i:s' );
	$atts['meta_date'] = array();

	// Key, used in filtering events by date
	if ( str_replace( ' ', '', trim( strtolower( $atts['key'] ) ) ) == 'startdate' ) {
		$atts['key'] = '_EventStartDate';
	} else {
		$atts['key'] = '_EventEndDate';
	}

	// Orderby
	if ( str_replace( ' ', '', trim( strtolower( $atts['orderby'] ) ) ) == 'enddate' ) {
		$atts['orderby'] = '_EventEndDate';
	} elseif ( trim( strtolower( $atts['orderby'] ) ) == 'title' ) {
		$atts['orderby'] = 'title';
	} else {
		$atts['orderby'] = '_EventStartDate';
	}

	// Specific Month
	if ( 'current' == $atts['month'] ) {
		$atts['month'] = current_time( 'Y-m' );
	}
	if ( 'next' == $atts['month'] ) {
		$atts['month'] = gmdate( 'Y-m', strtotime( '+1 months', current_time( 'timestamp' ) ) );
	}
	if ($atts['month']) {
		$month_array = explode("-", $atts['month']);
		
		$month_yearstr = $month_array[0];
		$month_monthstr = $month_array[1];
		$month_startdate = gmdate( "Y-m-d", strtotime( $month_yearstr . "-" . $month_monthstr . "-01" ) );
		$month_enddate = gmdate( "Y-m-01", strtotime( "+1 month", strtotime( $month_startdate ) ) );

		$atts['meta_date'] = array(
			'relation' => 'AND',
			array(
				'key' => $atts['key'],
				'value' => $month_startdate,
				'compare' => '>=',
				'type' => 'DATETIME'
			),
			array(
				'key' => $atts['key'],
				'value' => $month_enddate,
				'compare' => '<',
				'type' => 'DATETIME'
			)
		);
	}
	/**
	 * Hide time if $atts['showtime'] is false
	 *
	 * @author bojana
	 *
	 */

	/**
	 * Hide time if $atts['showtime'] is false
	 *
	 * @author bojana
	 *
	 */
		$atts['order'] = decm_carousel_apply_event_order( $atts );

	$atts = apply_filters( 'decm_event_calender_atts', $atts, $meta_date_date, $meta_date_compare );
	


	$meta_query_input = ! empty( $atts['meta_date'] ) ? array( $atts['meta_date'] ) : array();

	$args = apply_filters( 'decm_fetch_events_atts', array(
		'post_status' => 'publish',
		'posts_per_page' => $atts['limit'],
		'tax_query'=> $atts['event_tax'], //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		 'order' => $atts['order'],

		'offset' => max( 0, (int) $atts['blog_offset'] ),
		'included_categories' =>  $atts['cat'] ?? '',
		'meta_query' => apply_filters( 'dec_get_meta_query', $meta_query_input, $atts, $meta_date_date, $meta_date_compare ), //phpcs:ignore 	WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		// Required so show_recurring_event + limit_recurring_count can return multiple occurrences.
		'hide_subsequent_recurrences' => ( ( $atts['show_recurring_event'] ?? 'on' ) === 'off' ),
	), $atts, $meta_date_date, $meta_date_compare );

	decm_carousel_apply_time_period_query_args( $args, $atts );

	decm_carousel_apply_event_selection_query_args( $args, $atts, $current_page );

	$args = decm_carousel_apply_query_meta_filters( $args, $atts );
	$args = decm_carousel_apply_fetch_overscan( $args, $atts );
	$event_posts = tribe_get_events( $args );
	$event_posts = decm_carousel_filter_event_posts( $event_posts, $atts );
	
	$event_posts = apply_filters( 'decm_events_posts_fetch', $event_posts, $atts );

	$event_posts = decm_carousel_unique_event_rows( $event_posts );

	if ( $event_posts or apply_filters( 'decm_events_posts', false, $atts ) ) {
			
		$output = apply_filters( 'decm_start_events', $output, $event_posts, $atts );


					$columns_phone='';
					$columns_tablet='';		
				$columns_device = array('columns','columns_tablet','columns_phone');
				$columns_desktop = 'col-lg-4';
				$columns_tablet = 'col-md-12';
				$columns_phone = 'col-sm-12';
				foreach ($columns_device as $device){
					$columns_class = false;
					if (strpos($device, '_phone')){
						$breakpoint = 'sm';
					}else if (strpos($device, '_table')){
						$breakpoint = 'md';
					}else{
						$breakpoint = 'lg';
					}
					if ($atts[$device]){
						switch ($atts[$device]){
							case 1:
								$columns_class = "col-{$breakpoint}-12";
								break;
							case 2:
								$columns_class = "col-{$breakpoint}-6";
								break;
							case 3:
								$columns_class = "col-{$breakpoint}-4";
								break;
							case 4:
								$columns_class = "col-{$breakpoint}-3";
								break;
							case 5:
								$columns_class = "col-{$breakpoint}-2";
								break;
							case 6:
								$columns_class = "col-{$breakpoint}-2";
								break;
						}
						if (strpos($device, '_phone')){
							$columns_phone = $columns_class;
						}else if (strpos($device, '_table')){
							$columns_tablet = $columns_class;
						}else{
							$columns_desktop = $columns_class;
						}
					}
				}

				$dateformat = '';
				$atts['dateformat'] = $dateformat;
				$atts['posts'] = array();
		 $atts['contentorder'] = explode( ',', $atts['contentorder'] );
		$index = 0;
		foreach( (array) $event_posts as $post_index => $event_post ) {
			setup_postdata( $event_post->ID );
			++$index;
			$event_output = '';
			if ( apply_filters( 'decm_remove_events', false, $atts, $event_post ) )
				continue;
			$category_slugs = array();
			$category_list = get_the_terms( $event_post, 'tribe_events_cat' );
			/**
			 * Show Categories of every events
			 *
			 * @author bojana
			 */
			$category_names = array();
			$featured_class = ( get_post_meta( $event_post->ID, '_tribe_featured', true ) ? ' ecs-featured-event' : '' );
			
			$atts['posts'][ $index ]['ID']              = $event_post->ID;
			$atts['posts'][$index]['featured_class']    = $featured_class;
			$atts['posts'][$index]['link']              = tribe_get_event_link( $event_post->ID );
			$atts['posts'][ $index ]['post_excerpt']     = $event_post->post_excerpt;
			$atts['posts'][ $index ]['post_description'] = function_exists( 'decm_get_event_post_description' )
				? decm_get_event_post_description( $event_post->ID, false )
				: decm_carousel_get_stripped_post_text( $event_post->ID, 'content' );

			$event_start_iso = tribe_get_start_date( $event_post->ID, true, 'c' );
			$event_end_iso   = tribe_get_end_date( $event_post->ID, true, 'c' );
			$atts['posts'][ $index ]['callout_start_date'] = $event_start_iso;
			$atts['posts'][ $index ]['callout_end_date']   = $event_end_iso;
			$atts['posts'][ $index ]['year']               = tribe_get_start_date( $event_post->ID, false, 'Y' );
			$atts['posts'][ $index ]['is_all_day']         = function_exists( 'tribe_event_is_all_day' ) ? tribe_event_is_all_day( $event_post->ID ) : false;
			$atts['posts'][ $index ]['all_day_text']       = __( 'All Day Event', 'decm-divi-event-calendar-module' );
			$start_time_raw = tribe_get_start_time( $event_post->ID, 'g:i a' );
			$end_time_raw   = tribe_get_end_time( $event_post->ID, 'g:i a' );
			$atts['posts'][ $index ]['callout_start_time'] = $start_time_raw ? $start_time_raw : '';
			$atts['posts'][ $index ]['callout_end_time']   = $end_time_raw ? $end_time_raw : '';
			if ( is_array( $category_list ) ) {
				foreach ( (array) $category_list as $category ) {
					$category_slugs[] = ' ' . $category->slug . '_ecs_category';
					/**
					 * Show Categories of every events
					 *
					 * @author bojana
					 */
					$category_names[] = function_exists( 'decm_carousel_build_category_item_html' )
						? decm_carousel_build_category_item_html( $category, $atts )
						: esc_html( $category->name );
					
				}
			}

			// Put Values into $event_output
			foreach ( apply_filters( 'decm_events_contentorder', $atts['contentorder'], $atts, $event_post ) as $contentorder ) {
				switch ( trim( $contentorder ) ) {
					case 'title':
						$atts['posts'][$index]['title']= get_the_title($event_post->ID);
						break;
					case 'title2':
						$atts['posts'][$index]['title2']= get_the_title($event_post->ID);
						break;
					/**
					 * Show Author Name of every events
					 *
					 * @author bojana
					 */
					case 'price':
						$atts['posts'][$index]['price']=  " ".tribe_get_cost($event_post->ID, true );
					break;
					case 'weburl':
						$atts['posts'][ $index ]['weburl'] = function_exists( 'decm_carousel_build_website_html' )
							? decm_carousel_build_website_html( $event_post->ID, $atts )
							: '';
						$atts['posts'][ $index ]['event_website'] = tribe_get_event_website_url( $event_post->ID );
						break;
					case 'organizer':
						$organizer_html = function_exists( 'decm_carousel_build_organizer_name_html' )
							? decm_carousel_build_organizer_name_html( $event_post->ID, $atts )
							: tribe_get_organizer( $event_post->ID );
						if ( ! empty( $organizer_html ) ) {
							$atts['posts'][ $index ]['organizer'] = ' by ' . $organizer_html;
							if ( function_exists( 'tribe_get_organizer_id' ) && function_exists( 'tribe_get_organizer_link' ) ) {
								$organizer_id = tribe_get_organizer_id( $event_post->ID );
								if ( ! empty( $organizer_id ) ) {
									$atts['posts'][ $index ]['organizer_url'] = tribe_get_organizer_link( $organizer_id, false );
								}
							}
						}
						break;
							
					case 'thumbnail':
						$atts['posts'][$index]['thumb'] = get_the_post_thumbnail_url( $event_post->ID, 'full' );
						break;

					case 'excerpt':
							$excerptLength   = is_numeric( $atts['excerpt'] ) ? intval( $atts['excerpt'] ) : 270;
							$excerpt_content = decm_normalize_excerpt_content_value( $atts['excerpt_content'] ?? 'show_excerpt' );
							$excerpt_source  = decm_excerpt_content_is_description( $excerpt_content ) ? 'content' : 'excerpt';
							$atts['posts'][ $index ]['excerpt'] = get_excerpt_carousel( $event_post->ID, $excerptLength, $excerpt_source );
						break;

					case 'date':
						$atts['posts'][$index]['date'] = apply_filters( 'decm_events_date_tag_start', '<span class="duration time">', $atts, $event_post ) .apply_filters( 'decm_events_list_details', tribe_events_event_schedule_details($event_post->ID), $atts, $event_post ) .apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
							$Sdate = '';
							$Edate = '';
							$STime = '';
							$ETime = '';
							$set_timezone='';
							$set_timezone=" ".Tribe__Events__Timezones::get_event_timezone_string($event_post->ID );
							if($atts['date_format'])
							{
								$Sdate = tribe_get_start_date($event_post->ID,null,$atts['date_format']);
								$Edate = tribe_get_end_date($event_post->ID,null,$atts['date_format']);
							}
							
							if(empty($atts['date_format']))
							{
								$Sdate = tribe_get_start_date($event_post->ID,null,get_option('date_format'));
								$Edate = tribe_get_end_date($event_post->ID,null,get_option('date_format'));
							}

							if($atts['time_format'])
							{
								$STime = tribe_get_start_time($event_post->ID,$atts['time_format']);
								$ETime = tribe_get_end_time($event_post->ID,$atts['time_format']);
							}
							
							if(empty($atts['time_format']))
							{
								$STime = tribe_get_start_time($event_post->ID,get_option('time_format'));
								$ETime = tribe_get_end_time($event_post->ID,get_option('time_format'));
							}
							
							$atts['posts'][$index]['date'] =$Sdate.' @ '.$STime.'~*~'.$Edate.' @ '.$ETime.'~*~'.$set_timezone;
				
					break;

					case 'venue':
						if ( function_exists( 'tribe_has_venue' ) && tribe_has_venue( $event_post->ID ) ) {
							$atts['posts'][ $index ]['venue'] = function_exists( 'decm_carousel_build_venue_name_html' )
								? decm_carousel_build_venue_name_html( $event_post->ID, $atts )
								: tribe_get_venue( $event_post->ID );
							if ( function_exists( 'tribe_get_venue_id' ) && function_exists( 'tribe_get_venue_link' ) ) {
								$venue_id = tribe_get_venue_id( $event_post->ID );
								if ( ! empty( $venue_id ) ) {
									$atts['posts'][ $index ]['venue_url'] = tribe_get_venue_link( $venue_id, false );
								}
							}
						}
						break;
					/**
					 * Show location of venue
					 *
					 * @author bojana
					 *
					 */
					case 'location':
						$location_string = decm_carousel_build_event_location_string( $event_post->ID, $atts );
						if ( '' !== $location_string ) {
							$atts['posts'][$index]['location'] = $location_string;
						}
						break;
					/**
					 * Show categories of every events
					 *
					 * @author bojana
					 */
					case 'categories':
						$excerptLength='';
							$cat_separator = ( 'on' === ( $atts['hide_coma_cat'] ?? 'off' ) ) ? ' ' : ', ';
							$categories = implode( $cat_separator, $category_names );
							// Return category list only — VB/FE add preposition pipe dividers from settings.
							$atts['posts'][ $index ]['categories'] = apply_filters( 'decm_events_categories_tag_start', '<span class="ecs-categories">', $atts, $event_post ) .
							apply_filters( 'decm_events_categories', et_core_esc_wp( $categories ), $atts, $event_post, $excerptLength ) .
							apply_filters( 'decm_events_categories_tag_end', '</span>', $atts, $event_post );
						break;
					case 'tags':
						$atts['posts'][ $index ]['tags'] = decm_carousel_build_tags_html( $event_post->ID, $atts );
						break;
					case 'ticket':
						$ticket_rsvp = decm_carousel_build_ticket_rsvp( $event_post->ID, $atts );
						$atts['posts'][ $index ]['ticket'] = $ticket_rsvp['ticket'];
						break;
					case 'rsvp':
						if ( empty( $atts['posts'][ $index ]['rsvp'] ) ) {
							$ticket_rsvp = decm_carousel_build_ticket_rsvp( $event_post->ID, $atts );
							$atts['posts'][ $index ]['rsvp'] = $ticket_rsvp['rsvp'];
						}
						break;
					/**
					 * Show more in detail of every events
					 *
					 * @author bojana
					 */
					
					case 'date_thumb':
							$atts['posts'][$index]['date_thumb']['M'] =tribe_get_start_date( null, false, 'M' ); 
							$atts['posts'][$index]['date_thumb']['J'] =tribe_get_start_date( null, false, 'j' ); 
							
						break;
					default:
					$atts['posts'][$index]['contentorder'] = strtolower( trim( $contentorder ) );
				}
			}
			$atts['posts'][ $index ]['additional_fields'] = function_exists( 'decm_get_event_additional_fields' )
				? decm_get_event_additional_fields( $event_post->ID )
				: array();
		}
		
	}  // endif

	wp_reset_postdata();

	return isset( $atts['posts'] ) && is_array( $atts['posts'] ) ? $atts['posts'] : array();
}


function decm_carousel_get_stripped_post_text( $post_id, $source = 'excerpt' ) {
	if ( 'content' === $source ) {
		if ( function_exists( 'decm_get_event_post_description' ) ) {
			return decm_get_event_post_description( $post_id, true );
		}
		$text = get_post_field( 'post_content', $post_id );
	} else {
		// Use the stored excerpt only; do not auto-generate from post content (matches React/VB).
		$text = get_post_field( 'post_excerpt', $post_id );
	}

	$text = is_string( $text ) ? $text : '';
	$stripped_builder = preg_replace( '/\[\/?et_pb[^\]]*\]/s', '', $text );
	if ( is_string( $stripped_builder ) ) {
		$text = $stripped_builder;
	}
	$stripped_shortcodes = preg_replace( '/\[\/?[a-zA-Z][^\]]*\]/', '', $text );
	if ( is_string( $stripped_shortcodes ) ) {
		$text = $stripped_shortcodes;
	}
	$text = wp_strip_all_tags( $text, true );
	$collapsed = preg_replace( '/\s+/', ' ', $text );

	return trim( is_string( $collapsed ) ? $collapsed : $text );
}

function get_excerpt_carousel( $post_id, $limit, $source = null ) {
	$excerpt_source = 'content' === $source ? 'content' : 'excerpt';

	if ( 'content' === $excerpt_source && function_exists( 'decm_format_event_description_excerpt_html' ) ) {
		return decm_format_event_description_excerpt_html( (int) $post_id, is_numeric( $limit ) ? (int) $limit : 0 );
	}

	$text = decm_carousel_get_stripped_post_text( $post_id, $excerpt_source );

	if ( '' === $text ) {
		return '';
	}

	$limit = is_numeric( $limit ) && (int) $limit > 0 ? (int) $limit : 270;
	if ( strlen( $text ) > $limit ) {
		$text  = substr( $text, 0, $limit );
		$text .= '...';
	}

	return $text;
}

/**
 * Build event location string from granular location settings.
 *
 * @param int   $event_id Event post ID.
 * @param array $atts     Location settings.
 * @return string
 */
function decm_carousel_build_event_location_string( $event_id, $atts ) {
	if ( ! function_exists( 'tribe_has_venue' ) || ! tribe_has_venue( $event_id ) ) {
		return '';
	}

	$show_location = $atts['show_location'] ?? 'on';
	if ( 'on' !== $show_location ) {
		return '';
	}

	$dec_street_comma      = ( 'on' === ( $atts['location_street_comma'] ?? 'on' ) && 'on' === $show_location ) ? ', ' : ' ';
	$dec_locality_comma    = ( 'on' === ( $atts['location_locality_comma'] ?? 'on' ) && 'on' === $show_location ) ? ', ' : ' ';
	$dec_postal_code_comma = ( 'on' === ( $atts['location_postal_code_comma'] ?? 'on' ) && 'on' === $show_location ) ? ', ' : ' ';
	$dec_state_comma       = ( 'on' === ( $atts['show_location_state_comma'] ?? 'on' ) && 'on' === $show_location ) ? ', ' : ' ';
	$dec_country_comma     = ( 'on' === ( $atts['location_country_comma'] ?? 'on' ) && 'on' === $show_location ) ? ', ' : ' ';

	$components = array();

	if ( 'on' === ( $atts['location_street_address'] ?? 'on' ) && tribe_get_address( $event_id ) ) {
		$components[] = array( 'value' => tribe_get_address( $event_id ), 'comma' => $dec_street_comma );
	}

	if ( 'on' === ( $atts['show_postal_code_before_locality'] ?? 'off' ) ) {
		if ( 'on' === ( $atts['location_postal_code'] ?? 'on' ) && tribe_get_zip( $event_id ) ) {
			$components[] = array( 'value' => tribe_get_zip( $event_id ), 'comma' => $dec_postal_code_comma );
		}
		if ( 'on' === ( $atts['location_locality'] ?? 'on' ) && tribe_get_city( $event_id ) ) {
			$components[] = array( 'value' => tribe_get_city( $event_id ), 'comma' => $dec_locality_comma );
		}
	} else {
		if ( 'on' === ( $atts['location_locality'] ?? 'on' ) && tribe_get_city( $event_id ) ) {
			$components[] = array( 'value' => tribe_get_city( $event_id ), 'comma' => $dec_locality_comma );
		}
		if ( 'on' === ( $atts['location_postal_code'] ?? 'on' ) && tribe_get_zip( $event_id ) ) {
			$components[] = array( 'value' => tribe_get_zip( $event_id ), 'comma' => $dec_postal_code_comma );
		}
	}

	if ( 'on' === ( $atts['show_location_state'] ?? 'on' ) ) {
		$state = tribe_get_province( $event_id ) ?: tribe_get_region( $event_id );
		if ( $state ) {
			$components[] = array( 'value' => $state, 'comma' => $dec_state_comma );
		}
	}

	if ( 'on' === ( $atts['location_country'] ?? 'on' ) && tribe_get_country( $event_id ) ) {
		$country       = tribe_get_country( $event_id );
		$components[]  = array(
			'value' => $country,
			'comma' => ( 'on' === ( $atts['location_country_comma'] ?? 'on' ) ) ? $dec_country_comma : '',
		);
	}

	$location_string = '';
	foreach ( $components as $index => $component ) {
		$is_last          = ( $index === count( $components ) - 1 );
		$location_string .= $component['value'] . ( $is_last ? '' : $component['comma'] );
	}

	$location_string = preg_replace( '/,\s*$/', ( 'on' === ( $atts['location_country_comma'] ?? 'on' ) ? ',' : '' ), trim( $location_string ) );
	$location_string = preg_replace( '/\s+/', ' ', $location_string );
	$location_string = preg_replace( '/(\s,)/', ',', $location_string );

	return trim( $location_string );
}

/**
 * Resolve show_past to Event Display time_period values.
 *
 * @param string $show_past Raw show_past value.
 * @return string|null Upcoming, Past, or null for both.
 */
function decm_carousel_resolve_time_period( $show_past ) {
	$normalized = decm_carousel_normalize_show_past( $show_past );

	switch ( $normalized ) {
		case 'past_events':
			return 'Past';
		case 'future_events':
			return 'Upcoming';
		case 'past_future_events':
		default:
			return null;
	}
}

/**
 * Build date meta_query clauses for past/future filtering.
 *
 * @deprecated 3.0.5 Prefer decm_carousel_apply_time_period_query_args().
 * @param array $atts Module attributes.
 * @return array
 */
function decm_carousel_build_past_future_meta_query( $atts ) {
	// Kept for backward compatibility with external callers; carousel no longer uses this in-query.
	$time_period = decm_carousel_resolve_time_period( $atts['show_past'] ?? 'future_events' );

	if ( null === $time_period ) {
		return array();
	}

	$now_mysql = current_time( 'mysql' );
	$cutoff    = $atts['cutoff_ongoing_events'] ?? 'cut_end_date_reached';
	$clause    = array();

	if ( 'Upcoming' === $time_period ) {
		if ( 'cut_end_date_reached' === $cutoff ) {
			$clause = array(
				'key'     => '_EventEndDate',
				'value'   => $now_mysql,
				'compare' => '>=',
				'type'    => 'DATETIME',
			);
		} else {
			$clause = array(
				'key'     => '_EventStartDate',
				'value'   => $now_mysql,
				'compare' => '>',
				'type'    => 'DATETIME',
			);
		}
	} elseif ( 'Past' === $time_period ) {
		if ( 'cut_end_date_reached' === $cutoff ) {
			$clause = array(
				'key'     => '_EventEndDate',
				'value'   => $now_mysql,
				'compare' => '<',
				'type'    => 'DATETIME',
			);
		} else {
			$clause = array(
				'key'     => '_EventStartDate',
				'value'   => $now_mysql,
				'compare' => '<=',
				'type'    => 'DATETIME',
			);
		}
	}

	return ! empty( $clause ) ? array( $clause ) : array();
}

/**
 * Apply TEC-native date window args for past / future / both.
 *
 * Avoids _EventStartDate/_EventEndDate meta_query so Custom Tables can expand occurrences.
 * Windows are bounded to keep recurrence expansion from timing out.
 *
 * @param array $args Query args (by reference).
 * @param array $atts Module attributes.
 */
function decm_carousel_apply_time_period_query_args( array &$args, array $atts ) {
	$time_period = decm_carousel_resolve_time_period( $atts['show_past'] ?? 'future_events' );
	$now_ts      = current_time( 'timestamp' );
	$now_mysql   = current_time( 'mysql' );
	$past_years  = (int) apply_filters( 'decm_carousel_past_window_years', 3, $atts );
	if ( $past_years < 1 ) {
		$past_years = 3;
	}
	$past_floor = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $past_years . ' years', $now_ts ) );

	if ( null === $time_period ) {
		// Both past + future: bounded history, open future.
		$args['start_date'] = $past_floor;
		return;
	}

	if ( 'Upcoming' === $time_period ) {
		// TEC start_date includes events that are still ongoing past this instant.
		$args['start_date'] = $now_mysql;
		return;
	}

	if ( 'Past' === $time_period ) {
		$args['start_date'] = $past_floor;
		$args['end_date']   = $now_mysql;
	}
}

/**
 * Resolve sort order for carousel event queries.
 *
 * @param array $atts Module attributes.
 * @return string ASC or DESC.
 */
function decm_carousel_apply_event_order( $atts ) {
	if ( ! empty( $atts['event_order'] ) ) {
		return ( 'Descending' === $atts['event_order'] ) ? 'DESC' : 'ASC';
	}

	if ( 'past_events' === decm_carousel_normalize_show_past( $atts['show_past'] ?? '' ) ) {
		return 'DESC';
	}

	return 'ASC';
}

/**
 * Normalize show_past values for carousel queries.
 *
 * @param string $show_past Raw show_past value.
 * @return string
 */
function decm_carousel_normalize_show_past( $show_past ) {
	$show_past = is_string( $show_past ) ? strtolower( trim( $show_past ) ) : '';

	if ( '' === $show_past || 'off' === $show_past ) {
		return 'future_events';
	}
	if ( 'on' === $show_past ) {
		return 'past_events';
	}
	if ( in_array( $show_past, array( 'future_events', 'past_events', 'past_future_events', 'both' ), true ) ) {
		return ( 'both' === $show_past ) ? 'past_future_events' : $show_past;
	}

	return 'future_events';
}

/**
 * Map show_past to legacy yes/no past flag.
 *
 * @param string $show_past Raw show_past value.
 * @return string
 */
function decm_carousel_map_show_past_to_legacy( $show_past ) {
	return ( 'past_events' === decm_carousel_normalize_show_past( $show_past ) ) ? 'yes' : '';
}

/**
 * Whether carousel needs PHP post-filters for status/virtual/hybrid/recurring.
 *
 * These used to be meta_query NOT EXISTS clauses. Stacking multiple OR/NOT EXISTS
 * joins on postmeta (especially virtual + hybrid on the same key) can take 30–60s+
 * and trigger gateway 504s. Filter in PHP after a bounded fetch instead.
 *
 * @param array $atts Module attributes.
 * @return bool
 */
function decm_carousel_needs_php_status_filters( $atts ) {
	return ( $atts['show_postponed_canceled_event'] ?? 'off' ) === 'off'
		|| ( $atts['show_virtual_events'] ?? 'off' ) === 'off'
		|| ( $atts['show_hybrid_event'] ?? 'off' ) === 'off'
		|| ( $atts['show_recurring_event'] ?? 'on' ) === 'off';
}

/**
 * Stable row key for a tribe event / occurrence (keeps recurring instances distinct).
 *
 * @param mixed $event_post Event post or ID.
 * @return string
 */
function decm_carousel_event_row_key( $event_post ) {
	if ( is_numeric( $event_post ) ) {
		return 'id:' . (int) $event_post;
	}
	if ( ! is_object( $event_post ) ) {
		return '';
	}

	if ( isset( $event_post->_tec_occurrence ) && is_object( $event_post->_tec_occurrence ) ) {
		$occ = $event_post->_tec_occurrence;
		if ( ! empty( $occ->occurrence_id ) ) {
			return 'occ:' . (int) $occ->occurrence_id;
		}
		if ( ! empty( $occ->ID ) ) {
			return 'occ:' . (int) $occ->ID;
		}
		if ( ! empty( $occ->start_date ) && ! empty( $event_post->ID ) ) {
			return 'occ:' . (int) $event_post->ID . '|' . (string) $occ->start_date;
		}
	}

	$event_id = isset( $event_post->ID ) ? (int) $event_post->ID : 0;
	if ( ! $event_id ) {
		return '';
	}

	$start = '';
	if ( function_exists( 'tribe_get_start_date' ) ) {
		$start = (string) tribe_get_start_date( $event_post, true, 'Y-m-d H:i:s' );
	}
	if ( '' === $start ) {
		$start = (string) get_post_meta( $event_id, '_EventStartDate', true );
	}

	return '' !== $start ? ( 'id:' . $event_id . '|' . $start ) : ( 'id:' . $event_id );
}

/**
 * Deduplicate event rows without collapsing distinct recurring occurrences.
 *
 * @param array $events Event posts.
 * @return array
 */
function decm_carousel_unique_event_rows( $events ) {
	$unique = array();
	foreach ( (array) $events as $event_post ) {
		$key = decm_carousel_event_row_key( $event_post );
		if ( '' === $key || isset( $unique[ $key ] ) ) {
			continue;
		}
		$unique[ $key ] = $event_post;
	}
	return array_values( $unique );
}

/**
 * Raise posts_per_page when PHP status/recurrence filters may discard rows after fetch.
 *
 * @param array $args Query args.
 * @param array $atts Module attributes.
 * @return array
 */
function decm_carousel_apply_fetch_overscan( $args, $atts ) {
	$requested = isset( $args['posts_per_page'] ) ? (int) $args['posts_per_page'] : (int) ( $atts['limit'] ?? 5 );
	if ( $requested <= 0 ) {
		$requested = 5;
	}

	$max_fetch = (int) apply_filters( 'decm_carousel_max_query_results', 150, $atts );
	if ( $max_fetch < 50 ) {
		$max_fetch = 50;
	}

	$needs_overscan = decm_carousel_needs_php_status_filters( $atts )
		|| ( ( $atts['show_recurring_event'] ?? 'on' ) === 'on' );

	if ( ! $needs_overscan ) {
		$args['posts_per_page'] = $requested;
		return $args;
	}

	// Recurring caps run AFTER fetch. A low limit_recurring_count discards MORE
	// chronological occurrences (e.g. weekly series floods the first N rows), so
	// never scale fetch size by that cap — cap=1 under-fetches and starves other
	// events (same bug as Events Feed before the max_results fix).
	if ( ( $atts['show_recurring_event'] ?? 'on' ) === 'on' ) {
		$args['posts_per_page'] = $max_fetch;
		return $args;
	}

	// Status filters only: modest buffer.
	$overscan                   = $requested * 4;
	$args['posts_per_page']     = min( $max_fetch, max( $requested, $overscan ) );

	return $args;
}

/**
 * Apply query meta filters that remain safe in SQL.
 *
 * Postponed/virtual/hybrid/recurring exclusions are applied in
 * decm_carousel_filter_event_posts() to avoid catastrophic postmeta JOINs.
 *
 * @param array $args Query args.
 * @param array $atts Module attributes.
 * @return array
 */
function decm_carousel_apply_query_meta_filters( $args, $atts ) {
	if ( ! isset( $args['meta_query'] ) || ! is_array( $args['meta_query'] ) ) {
		$args['meta_query'] = array();
	}

	// Intentionally no postponed/virtual/hybrid/recurring meta_query here.
	// See decm_carousel_needs_php_status_filters() / decm_carousel_filter_event_posts().

	if ( count( $args['meta_query'] ) > 1 && ! isset( $args['meta_query']['relation'] ) ) {
		$args['meta_query'] = array_merge( array( 'relation' => 'AND' ), $args['meta_query'] );
	}

	return $args;
}

/**
 * Whether an event should be excluded by postponed/canceled/virtual/hybrid/recurring toggles.
 *
 * @param int   $event_id Event post ID.
 * @param array $atts     Module attributes.
 * @return bool True when the event must be skipped.
 */
function decm_carousel_event_fails_status_filters( $event_id, $atts ) {
	$event_id = (int) $event_id;
	if ( ! $event_id ) {
		return true;
	}

	if ( ( $atts['show_postponed_canceled_event'] ?? 'off' ) === 'off' ) {
		$status = (string) get_post_meta( $event_id, '_tribe_events_status', true );
		if ( in_array( $status, array( 'postponed', 'canceled' ), true ) ) {
			return true;
		}
	}

	$virtual_type = (string) get_post_meta( $event_id, '_tribe_virtual_events_type', true );
	if ( ( $atts['show_virtual_events'] ?? 'off' ) === 'off' && 'virtual' === $virtual_type ) {
		return true;
	}
	if ( ( $atts['show_hybrid_event'] ?? 'off' ) === 'off' && 'hybrid' === $virtual_type ) {
		return true;
	}

	if ( ( $atts['show_recurring_event'] ?? 'on' ) === 'off' ) {
		$series_key = function_exists( 'decm_event_display_recurrence_series_group_key' )
			? decm_event_display_recurrence_series_group_key( $event_id )
			: (string) get_post_meta( $event_id, '_EventRecurrence', true );
		if ( '' !== (string) $series_key ) {
			return true;
		}
	}

	return false;
}

/**
 * Post-filter events for status toggles, past/future windows, and recurring caps.
 *
 * @param array $events Event posts.
 * @param array $atts   Module attributes.
 * @return array
 */
function decm_carousel_filter_event_posts( $events, $atts ) {
	if ( empty( $events ) || ! is_array( $events ) ) {
		return array();
	}

	$show_past = decm_carousel_normalize_show_past( $atts['show_past'] ?? 'future_events' );
	$cutoff    = $atts['cutoff_ongoing_events'] ?? 'cut_end_date_reached';
	$now_ts    = current_time( 'timestamp' );
	$limit     = isset( $atts['limit_recurring_count'] ) ? (int) $atts['limit_recurring_count'] : 0;
	$series_counts = array();
	$seen_rows     = array();
	$requested = isset( $atts['limit'] ) ? max( 0, (int) $atts['limit'] ) : 0;

	$filtered = array();
	foreach ( $events as $event_post ) {
		$event_id = is_object( $event_post ) ? (int) $event_post->ID : (int) $event_post;
		if ( ! $event_id ) {
			continue;
		}

		$row_key = decm_carousel_event_row_key( $event_post );
		if ( '' === $row_key || isset( $seen_rows[ $row_key ] ) ) {
			continue;
		}

		if ( decm_carousel_event_fails_status_filters( $event_id, $atts ) ) {
			continue;
		}

		$series_key = function_exists( 'decm_event_display_recurrence_series_group_key' )
			? decm_event_display_recurrence_series_group_key( $event_post )
			: (string) get_post_meta( $event_id, '_EventRecurrence', true );
		if ( $series_key && $limit > 0 && ( $atts['show_recurring_event'] ?? 'on' ) === 'on' ) {
			$seen = $series_counts[ $series_key ] ?? 0;
			if ( $seen >= $limit ) {
				continue;
			}
			$series_counts[ $series_key ] = $seen + 1;
		}

		$start = 0;
		$end   = 0;
		if ( function_exists( 'tribe_get_start_date' ) ) {
			$start = strtotime( (string) tribe_get_start_date( $event_post, true, 'Y-m-d H:i:s' ) );
		}
		if ( function_exists( 'tribe_get_end_date' ) ) {
			$end = strtotime( (string) tribe_get_end_date( $event_post, true, 'Y-m-d H:i:s' ) );
		}
		if ( ! $start ) {
			$start = strtotime( (string) get_post_meta( $event_id, '_EventStartDate', true ) );
		}
		if ( ! $end ) {
			$end = strtotime( (string) get_post_meta( $event_id, '_EventEndDate', true ) );
		}
		// Prefer occurrence start/end when Custom Tables attached them.
		if ( is_object( $event_post ) && isset( $event_post->_tec_occurrence ) && is_object( $event_post->_tec_occurrence ) ) {
			$occ = $event_post->_tec_occurrence;
			if ( ! empty( $occ->start_date ) ) {
				$start = strtotime( (string) $occ->start_date );
			}
			if ( ! empty( $occ->end_date ) ) {
				$end = strtotime( (string) $occ->end_date );
			}
		}

		if ( 'future_events' === $show_past ) {
			if ( 'cut_start_date_reached' === $cutoff ) {
				if ( $start && $start <= $now_ts ) {
					continue;
				}
			} elseif ( $end && $end < $now_ts ) {
				continue;
			}
		} elseif ( 'past_events' === $show_past ) {
			if ( 'cut_start_date_reached' === $cutoff ) {
				if ( ! $start || $start > $now_ts ) {
					continue;
				}
			} elseif ( $end && $end >= $now_ts ) {
				continue;
			}
		} elseif ( 'cut_start_date_reached' === $cutoff && $start && $end && $start <= $now_ts && $now_ts <= $end ) {
			continue;
		}

		$seen_rows[ $row_key ] = true;
		$filtered[]            = $event_post;

		// Stop once we have enough distinct rows for the carousel page.
		if ( $requested > 0 && count( $filtered ) >= $requested ) {
			break;
		}
	}

	return $filtered;
}

/**
 * Build ticket and RSVP HTML for carousel output.
 *
 * @param int   $event_id Event post ID.
 * @param array $atts     Module attributes.
 * @return array{ticket:string,rsvp:string}
 */
function decm_carousel_build_ticket_rsvp( $event_id, $atts ) {
	$ticket = '';
	$rsvp   = '';

	if ( ! class_exists( 'Tribe__Tickets__Tickets' ) ) {
		return compact( 'ticket', 'rsvp' );
	}

	$ticket_data = Tribe__Tickets__Tickets::get_ticket_counts( $event_id );
	$event_cost  = tribe_get_cost( $event_id, true );

	if ( $event_cost && $ticket_data && ! empty( $ticket_data['tickets'] ) && ( $ticket_data['tickets']['count'] ?? 0 ) > 0 ) {
		$available = $ticket_data['tickets']['available'];
		$unlimited = ! empty( $ticket_data['tickets']['unlimited'] );
		if ( $available === -1 ) {
			$unlimited = true;
		}

		$price_parts = explode( '–', $event_cost );
		$event_price = trim( end( $price_parts ) ) ?: __( 'Free', 'decm-divi-event-calendar-module' );

		if ( 0 === $available && ! $unlimited ) {
			$ticket = esc_html( $event_price ) . ' ' . esc_html__( 'Sold Out', 'decm-divi-event-calendar-module' );
		} else {
			$places_left = ( $unlimited || -1 === $available )
				? __( 'Unlimited', 'decm-divi-event-calendar-module' )
				: sprintf( _n( '%d Place Left', '%d Places Left', $available, 'decm-divi-event-calendar-module' ), $available );

			$purchase_link = ( ( $atts['Show_purchase_now'] ?? 'on' ) === 'on' )
				? '<a href="' . esc_url( get_permalink( $event_id ) . '#tribe-tickets__tickets-form' ) . '">' . esc_html__( 'Purchase Now', 'decm-divi-event-calendar-module' ) . '</a>'
				: '';

			$ticket = trim(
				esc_html( $event_price ) . ' ' .
				$purchase_link .
				( ( ( $atts['show_place_left_tickets'] ?? 'on' ) === 'on' ) ? ' - ' . esc_html( $places_left ) : '' )
			);
		}
	}

	$rsvp_data     = Tribe__Tickets__Tickets::get_ticket_counts( $event_id );
	$availablersvp = $rsvp_data['rsvp']['stock'] ?? 0;
	$unlimited     = ! empty( $rsvp_data['rsvp']['unlimited'] );

	if ( ( $rsvp_data['rsvp']['count'] ?? 0 ) > 0 ) {
		$event_link = get_permalink( $event_id ) . '#rsvp-now';
		if ( 0 === $availablersvp ) {
			$rsvp = esc_html__( 'Currently Full', 'decm-divi-event-calendar-module' );
		} elseif ( $unlimited || -1 === $availablersvp ) {
			$rsvp = esc_html__( 'Unlimited', 'decm-divi-event-calendar-module' );
		} else {
			$places_left = sprintf( _n( '%d Place Left', '%d Places Left', $availablersvp, 'decm-divi-event-calendar-module' ), $availablersvp );
			$separator   = ( ( $atts['show_respond_now'] ?? 'on' ) === 'on' && ( $atts['show_place_left_rsvp'] ?? 'on' ) === 'on' ) ? ' - ' : ' ';
			$rsvp        = ( ( $atts['show_respond_now'] ?? 'on' ) === 'on' )
				? '<a href="' . esc_url( $event_link ) . '">' . esc_html__( 'Respond Now', 'decm-divi-event-calendar-module' ) . '</a>'
				: '';
			if ( ( $atts['show_place_left_rsvp'] ?? 'on' ) === 'on' ) {
				$rsvp = trim( $rsvp . $separator . esc_html( $places_left ) );
			}
		}
	}

	return compact( 'ticket', 'rsvp' );
}

/**
 * Normalize D5 and legacy REST link attribute names/target formats.
 *
 * @param array $atts Module or REST attributes.
 * @return array
 */
function decm_carousel_normalize_link_atts( $atts ) {
	if ( ! is_array( $atts ) ) {
		return array();
	}

	if ( isset( $atts['enable_category_link'] ) && ! isset( $atts['enable_cat_link'] ) ) {
		$atts['enable_cat_link'] = $atts['enable_category_link'];
	}
	if ( isset( $atts['enable_tag_links'] ) && ! isset( $atts['enable_tag_link'] ) ) {
		$atts['enable_tag_link'] = $atts['enable_tag_links'];
	}
	if ( isset( $atts['enable_organizer_link'] ) && ! isset( $atts['enable_org_link'] ) ) {
		$atts['enable_org_link'] = $atts['enable_organizer_link'];
	}

	$map_legacy_target = static function ( $legacy_value ) {
		return '_blank' === $legacy_value ? 'new_tab' : 'in_same_window';
	};

	if ( isset( $atts['category_links_target'] ) && ! isset( $atts['category_link_target'] ) ) {
		$atts['category_link_target'] = $map_legacy_target( $atts['category_links_target'] );
	}
	if ( isset( $atts['custom_tag_link_target'] ) && ! isset( $atts['tag_link_target'] ) ) {
		$atts['tag_link_target'] = $map_legacy_target( $atts['custom_tag_link_target'] );
	}
	if ( isset( $atts['custom_website_link_target'] ) && ! isset( $atts['website_link_target'] ) ) {
		$atts['website_link_target'] = $map_legacy_target( $atts['custom_website_link_target'] );
	}
	if ( isset( $atts['custom_organizer_link_target'] ) && ! isset( $atts['org_link_target'] ) ) {
		$atts['org_link_target'] = $map_legacy_target( $atts['custom_organizer_link_target'] );
	}
	if ( isset( $atts['custom_venue_link_target'] ) && ! isset( $atts['venue_link_target'] ) ) {
		$atts['venue_link_target'] = $map_legacy_target( $atts['custom_venue_link_target'] );
	}

	if ( isset( $atts['custom_website_link_text'] ) && ! isset( $atts['custom_web_link'] ) ) {
		$atts['custom_web_link'] = $atts['custom_website_link_text'];
	}

	return $atts;
}

/**
 * Whether a carousel link target should open in a new tab.
 *
 * @param array  $atts     Module attributes.
 * @param string $d5_key   D5 target key.
 * @param string $legacy_key Legacy REST target key.
 * @return bool
 */
function decm_carousel_link_opens_new_tab( $atts, $d5_key, $legacy_key = '' ) {
	if ( ! empty( $atts[ $d5_key ] ) ) {
		return 'new_tab' === $atts[ $d5_key ];
	}
	if ( $legacy_key && ! empty( $atts[ $legacy_key ] ) ) {
		return '_blank' === $atts[ $legacy_key ];
	}
	return false;
}

/**
 * Whether a carousel link toggle is enabled.
 *
 * @param array  $atts        Module attributes.
 * @param string $d5_key      D5 toggle key.
 * @param string $legacy_key  Legacy REST toggle key.
 * @param string $default     Default when unset.
 * @return bool
 */
function decm_carousel_link_toggle_on( $atts, $d5_key, $legacy_key = '', $default = 'on' ) {
	$value = $atts[ $d5_key ] ?? ( $legacy_key ? ( $atts[ $legacy_key ] ?? $default ) : $default );
	return 'on' === $value;
}

/**
 * Resolve carousel single-event link settings for a post.
 *
 * @param int   $event_post_id Event post ID.
 * @param array $atts          Module attributes.
 * @return array{url:string,target:string,enabled:bool}
 */
function decm_carousel_resolve_event_link( $event_post_id, $atts ) {
	$atts = decm_carousel_normalize_link_atts( $atts );
	$default_url       = tribe_get_event_link( $event_post_id );
	$single_event_link = $atts['single_event_link'] ?? 'default';
	$result            = array(
		'url'     => $default_url,
		'target'  => '',
		'enabled' => true,
	);

	if ( 'disable_link' === $single_event_link ) {
		// URL stays available; per-element disable_* toggles control title/image/button links.
		return $result;
	}

	if ( 'custom_link_replace' === $single_event_link ) {
		if ( ! empty( $atts['custom_event_link'] ) ) {
			$result['url'] = $atts['custom_event_link'];
		}
		if ( ! empty( $atts['custome_single_event_link'] ) && 'new_tab' === $atts['custome_single_event_link'] ) {
			$result['target'] = ' target="_blank" rel="noopener noreferrer"';
		}
		return $result;
	}

	if ( 'redirect_website_link' === $single_event_link ) {
		$website_url = tribe_get_event_website_url( $event_post_id );
		if ( ! empty( $website_url ) ) {
			$result['url'] = $website_url;
		}
		if ( ! empty( $atts['custome_single_event_link'] ) && 'new_tab' === $atts['custome_single_event_link'] ) {
			$result['target'] = ' target="_blank" rel="noopener noreferrer"';
		}
	}

	return $result;
}

/**
 * Whether the carousel title should link to the event.
 *
 * @param array $atts Module attributes.
 * @return bool
 */
function decm_carousel_should_show_title_link( $atts ) {
	if ( ( $atts['single_event_link'] ?? 'default' ) !== 'disable_link' ) {
		return true;
	}
	$disable = $atts['disable_title_link'] ?? 'off';
	return empty( $disable ) || 'off' === $disable;
}

/**
 * Whether the carousel image should link to the event.
 *
 * @param array $atts Module attributes.
 * @return bool
 */
function decm_carousel_should_show_image_link( $atts ) {
	if ( ( $atts['single_event_link'] ?? 'default' ) !== 'disable_link' ) {
		return true;
	}
	$disable = $atts['disable_image_link'] ?? 'off';
	return empty( $disable ) || 'off' === $disable;
}

/**
 * Whether the carousel more-info button should link to the event.
 *
 * @param array $atts Module attributes.
 * @return bool
 */
function decm_carousel_should_show_button_link( $atts ) {
	if ( ( $atts['single_event_link'] ?? 'default' ) !== 'disable_link' ) {
		return true;
	}
	$disable = $atts['disable_button_link'] ?? 'off';
	return empty( $disable ) || 'off' === $disable;
}

/**
 * Build category term HTML respecting link settings.
 *
 * @param WP_Term $category Category term.
 * @param array   $atts     Module attributes.
 * @return string
 */
function decm_carousel_build_category_item_html( $category, $atts ) {
	$atts = decm_carousel_normalize_link_atts( $atts );
	$name   = esc_html( $category->name );
	if ( decm_carousel_link_toggle_on( $atts, 'enable_cat_link', 'enable_category_link', 'on' ) ) {
		$target = decm_carousel_link_opens_new_tab( $atts, 'category_link_target', 'category_links_target' )
			? ' target="_blank" rel="noopener noreferrer"'
			: '';
		return '<a href="' . esc_url( get_term_link( $category ) ) . '"' . $target . '>' . $name . '</a>';
	}
	return $name;
}

/**
 * Build website link HTML for carousel output.
 *
 * @param int   $event_id Event post ID.
 * @param array $atts     Module attributes.
 * @return string
 */
function decm_carousel_build_website_html( $event_id, $atts ) {
	$atts = decm_carousel_normalize_link_atts( $atts );
	$event_website_url = tribe_get_event_website_url( $event_id );
	if ( empty( $event_website_url ) ) {
		return '';
	}

	$link_text = __( 'View Events Website', 'decm-divi-event-calendar-module' );
	$website_link = $atts['website_link'] ?? 'default_text';
	if ( 'show_url' === $website_link ) {
		$link_text = $event_website_url;
	} elseif ( 'custom_text' === $website_link ) {
		$custom_text = $atts['custom_web_link'] ?? $atts['custom_website_link_text'] ?? '';
		if ( ! empty( $custom_text ) ) {
			$link_text = $custom_text;
		}
	}

	$target = decm_carousel_link_opens_new_tab( $atts, 'website_link_target', 'custom_website_link_target' )
		? ' target="_blank" rel="noopener noreferrer"'
		: '';

	return '<a href="' . esc_url( $event_website_url ) . '"' . $target . '>' . esc_html( $link_text ) . '</a>';
}

/**
 * Build venue name HTML respecting link settings.
 *
 * @param int   $event_id Event post ID.
 * @param array $atts     Module attributes.
 * @return string
 */
function decm_carousel_build_venue_name_html( $event_id, $atts ) {
	$atts = decm_carousel_normalize_link_atts( $atts );
	$venue_name = tribe_get_venue( $event_id );
	if ( empty( $venue_name ) ) {
		return '';
	}

	if ( decm_carousel_link_toggle_on( $atts, 'enable_venue_link', '', 'off' ) && function_exists( 'tribe_get_venue_id' ) ) {
		$venue_id = tribe_get_venue_id( $event_id );
		if ( ! empty( $venue_id ) && function_exists( 'tribe_get_venue_link' ) ) {
			$venue_url = tribe_get_venue_link( $venue_id, false );
			if ( ! empty( $venue_url ) ) {
				$target = decm_carousel_link_opens_new_tab( $atts, 'venue_link_target', 'custom_venue_link_target' )
					? ' target="_blank" rel="noopener noreferrer"'
					: '';
				return '<a href="' . esc_url( $venue_url ) . '"' . $target . '>' . esc_html( $venue_name ) . '</a>';
			}
		}
	}

	return esc_html( $venue_name );
}

/**
 * Build organizer name HTML respecting link settings.
 *
 * @param int   $event_id Event post ID.
 * @param array $atts     Module attributes.
 * @return string
 */
function decm_carousel_build_organizer_name_html( $event_id, $atts ) {
	$atts = decm_carousel_normalize_link_atts( $atts );
	$organizer_name = tribe_get_organizer( $event_id );
	if ( empty( $organizer_name ) ) {
		return '';
	}

	if ( decm_carousel_link_toggle_on( $atts, 'enable_org_link', 'enable_organizer_link', 'off' ) && function_exists( 'tribe_get_organizer_id' ) ) {
		$organizer_id = tribe_get_organizer_id( $event_id );
		if ( ! empty( $organizer_id ) && function_exists( 'tribe_get_organizer_link' ) ) {
			$organizer_url = tribe_get_organizer_link( $organizer_id, false );
			if ( ! empty( $organizer_url ) ) {
				$target = decm_carousel_link_opens_new_tab( $atts, 'org_link_target', 'custom_organizer_link_target' )
					? ' target="_blank" rel="noopener noreferrer"'
					: '';
				return '<a href="' . esc_url( $organizer_url ) . '"' . $target . '>' . esc_html( $organizer_name ) . '</a>';
			}
		}
	}

	return esc_html( $organizer_name );
}

/**
 * Build tags HTML for carousel output.
 *
 * @param int   $event_id Event post ID.
 * @param array $atts     Module attributes.
 * @return string
 */
function decm_carousel_build_tags_html( $event_id, $atts ) {
	$atts = decm_carousel_normalize_link_atts( $atts );
	$event_tags = get_the_terms( $event_id, 'post_tag' );
	if ( empty( $event_tags ) || is_wp_error( $event_tags ) ) {
		return '';
	}

	$tag_links = array();
	foreach ( $event_tags as $tag ) {
		if ( decm_carousel_link_toggle_on( $atts, 'enable_tag_link', 'enable_tag_links', 'on' ) ) {
			$target = decm_carousel_link_opens_new_tab( $atts, 'tag_link_target', 'custom_tag_link_target' )
				? ' target="_blank" rel="noopener noreferrer"'
				: '';
			$tag_links[] = '<a href="' . esc_url( get_term_link( $tag ) ) . '"' . $target . '>' . esc_html( $tag->name ) . '</a>';
		} else {
			$tag_links[] = esc_html( $tag->name );
		}
	}

	$hide_coma_tag = $atts['hide_coma_tag'] ?? $atts['hide_comma_tag'] ?? 'off';
	$separator     = ( 'on' === $hide_coma_tag ) ? ' ' : ', ';
	return implode( $separator, $tag_links );
}