<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

if ( ! function_exists( 'decm_event_display_recurrence_series_group_key' ) ) {
	/**
	 * @param int|\WP_Post|object $event Post from tribe_get_events, or ID.
	 * @return string Non-empty if this row counts toward the per-series cap.
	 */
	function decm_event_display_recurrence_series_group_key( $event ) {
		$post = null;
		if ( $event instanceof WP_Post ) {
			$post = $event;
		} elseif ( is_object( $event ) && isset( $event->ID ) ) {
			$post_id = (int) $event->ID;
			$post    = function_exists( 'tribe_get_event' ) ? tribe_get_event( $post_id ) : get_post( $post_id );
			if ( ! $post instanceof WP_Post ) {
				$post = get_post( $post_id );
			}
		} elseif ( is_numeric( $event ) ) {
			$post_id = (int) $event;
			$post    = function_exists( 'tribe_get_event' ) ? tribe_get_event( $post_id ) : get_post( $post_id );
			if ( ! $post instanceof WP_Post ) {
				$post = get_post( $post_id );
			}
		}
		if ( ! $post instanceof WP_Post || 'tribe_events' !== $post->post_type ) {
			return '';
		}
		if ( isset( $post->_tec_occurrence ) && is_object( $post->_tec_occurrence ) ) {
			$occ = $post->_tec_occurrence;
			if ( ! empty( $occ->has_recurrence ) ) {
				$key_bits = ! empty( $occ->event_id ) ? (int) $occ->event_id : ( ! empty( $occ->post_id ) ? (int) $occ->post_id : 0 );
				if ( $key_bits > 0 ) {
					return 'tec_e:' . $key_bits;
				}
			}
		}
		$parent_id = (int) $post->post_parent;
		if ( $parent_id > 0 ) {
			$parent_recurrence = get_post_meta( $parent_id, '_EventRecurrence', true );
			if ( is_array( $parent_recurrence ) && ! empty( $parent_recurrence['rules'] ) ) {
				return 'pp:' . $parent_id;
			}
		}
		$own_recurrence = get_post_meta( $post->ID, '_EventRecurrence', true );
		if ( is_array( $own_recurrence ) && ! empty( $own_recurrence['rules'] ) ) {
			return 'rules:' . (int) $post->ID;
		}
		if ( function_exists( 'tec_event_series' ) ) {
			$series_post = tec_event_series( $post->ID );
			if ( $series_post && ! empty( $series_post->ID ) ) {
				return 'tec_s:' . (int) $series_post->ID;
			}
		}
		return '';
	}
}

add_action('rest_api_init', 'register_custom_event_api_endpoint_for_cal');

function register_custom_event_api_endpoint_for_cal()
{
    register_rest_route('custom/v1', '/events_cal', array(
        'methods' => 'GET',
        'callback' => 'get_custom_event_data_cal',
        'permission_callback' => 'decm_rest_permission_builder_data',
    ));
}



function get_custom_event_data_cal(WP_REST_Request $params)
{
    $default_atts = array(
        'show_past' => '',
        'cat' => '',
        'event_selection' => '',
        'month' => '',
        'events_count' => '',
        'eventdetails' => 'on',
        'showtime' => 'on',
        'show_timezone' => 'on',
        'show_timezone_abb' => '',
        'disable_event_title_link' => 'false',
        'disable_event_image_link' => 'false',
        'disable_event_button_link' => 'false',
        'enable_category_links' => '',
        'enable_tag_links' => '',
        'custom_tag_link_target' => '',
        'enable_organizer_link' => '',
        'enable_venue_link' => '',
        'show_pagination' => 'true',
        'show_recurring_event' => '',
        'limit_recurring_count' => '4',
        'show_postponed_canceled_event' => 'off',
        'show_virtual_events' => 'off',
        'show_hybrid_event' => 'off',
        'time' => null,
        'featured_events' => 'off',
        'venue' => 'off',
        'location' => 'off',
        'organizer' => null,
        'price' => null,
        'categories' => 'off',
        'tags' => 'off',
        'schema' => 'true',
        'event_order' => '',
        'orderby' => 'startdate',
        'excerpt' => 'off',
        'thumb' => 'off',
        'thumbwidth' => '800',
        'thumbheight' => '800',
        'date_format' => '',
        'columns' => '',
        'view_more_text' => 'View More',
        'included_categories' => '',
        'included_tags' => '',
        'event_selection' => '',
        'event_ofset_number' => '0',
        'Show_purchase_now' => 'on',
        'show_place_left_tickets' => 'on',
        'show_place_left_rsvp' => 'on',
        'show_respond_now' => 'on',
        'page' => '',
        'per_page' => '',
        'pagination_type' => 'paged',
        'cutoff_ongoing_events' => 'cut_end_date_reached',
        'show_location_state' => 'on',
        'show_location' => 'on',
        'location_country' => 'on',
        'show_postal_code_before_locality' => 'on',
        'location_locality' => 'on',
        'location_street_address' => 'on',
        'show_location_state_comma' => 'on',
        'location_street_comma' => 'on',
        'location_postal_code_comma' => 'on',
        'location_locality_comma' => 'on',
        'location_country_comma' => 'on',
        'location_postal_code' => 'on',
        'month_with_heading' => 'on',
        'dec-eventfeed-category' => '',
        'dec-eventfeed-tag' => '',
        'dec-eventfeed-venue' => '',
        'dec-eventfeed-year' => '',
        'dec-eventfeed-month' => '',
        'dec-eventfeed-day' => '',
        'dec-eventfeed-time' => '',
        'EventstartDate' => '',
        'EventendDate' => '',
        'dec-eventfeed-city' => '',
        'dec-eventfeed-state' => '',
        'dec-eventfeed-country' => '',
        'dec-eventfeed-address' => '',
        'EventcostMin' => '',
        'EventcostMax' => '',
        'dec-eventfeed-future-past' => '',
        'dec-eventfeed-organizer' => '',
        'dec-eventfeed-status' => '',
        'dec-filter-search' => '',
        'dec-eventfeed-recurring' => '',
        'show_additional_fields' => 'off',
    );

    // Whitelist + sanitize request params (never merge raw get_params() into query atts).
    $atts = function_exists( 'decm_rest_merge_sanitized_atts' )
        ? decm_rest_merge_sanitized_atts( $default_atts, $params, array( 'start', 'end' ) )
        : array_merge( $default_atts, array() );

    $atts['orderby'] = function_exists( 'decm_sanitize_event_orderby' )
        ? decm_sanitize_event_orderby( $atts['orderby'] ?? 'startdate' )
        : ( in_array( (string) ( $atts['orderby'] ?? '' ), array( 'startdate', 'enddate', 'title' ), true ) ? $atts['orderby'] : 'startdate' );

    if ( function_exists( 'decm_rest_sanitize_event_order' ) ) {
        $atts['event_order'] = decm_rest_sanitize_event_order( $atts['event_order'] ?? '' );
    }

    $start_date = isset( $atts['start'] ) ? sanitize_text_field( (string) $atts['start'] ) : '';
    $end_date   = isset( $atts['end'] ) ? sanitize_text_field( (string) $atts['end'] ) : '';

    // If we have date range from FullCalendar, override any other date filters
    if (!empty($start_date)) {
        $atts['EventstartDate'] = $start_date;
    }
    if (!empty($end_date)) {
        $atts['EventendDate'] = $end_date;
    }
    // print_r($atts);die;
    $current_page = max(1, (int)($atts['page'] ?? 1));
    $initial_events_count = (int)$atts['events_count'];
    $loadmore_perpage = (int)$atts['per_page'];

    $category_ids = !empty($atts['dec-eventfeed-category']) ? array_map('absint', explode(',', $atts['dec-eventfeed-category'])) : [];
    $tag_ids = !empty($atts['dec-eventfeed-tag']) ? array_map('absint', explode(',', $atts['dec-eventfeed-tag'])) : [];
    $venue_ids = !empty($atts['dec-eventfeed-venue']) ? array_map('absint', explode(',', $atts['dec-eventfeed-venue'])) : [];
    $organizer_ids = ! empty( $atts['dec-eventfeed-organizer'] )
        ? array_values( array_filter( array_map( 'absint', explode( ',', (string) $atts['dec-eventfeed-organizer'] ) ) ) )
        : array();
    $status_values = !empty($atts['dec-eventfeed-status']) ? array_map('sanitize_text_field', explode(',', $atts['dec-eventfeed-status'])) : [];
    $allowed_statuses = ['canceled', 'postponed'];
    $status_values = array_intersect($status_values, $allowed_statuses);
    $search_query = !empty($atts['dec-filter-search']) ? sanitize_text_field($atts['dec-filter-search']) : '';

    $year_filters = !empty($atts['dec-eventfeed-year']) ? array_map('absint', explode(',', $atts['dec-eventfeed-year'])) : [];
    $month_filter = !empty($atts['dec-eventfeed-month']) ? sanitize_text_field( (string) $atts['dec-eventfeed-month'] ) : null;
    $day_filter = !empty($atts['dec-eventfeed-day']) ? sanitize_text_field( str_replace( 'day-', '', (string) $atts['dec-eventfeed-day'] ) ) : null;
    $time_filter = !empty($atts['dec-eventfeed-time']) ? sanitize_text_field( (string) $atts['dec-eventfeed-time'] ) : null;
    $city_filters = !empty($atts['dec-eventfeed-city']) ? array_filter( array_map( 'sanitize_text_field', array_map( 'trim', explode( ',', $atts['dec-eventfeed-city'] ) ) ) ) : [];
    $state_filters = !empty($atts['dec-eventfeed-state']) ? array_filter( array_map( 'sanitize_text_field', array_map( 'trim', explode( ',', $atts['dec-eventfeed-state'] ) ) ) ) : [];
    $country_filters = !empty($atts['dec-eventfeed-country']) ? array_filter( array_map( 'sanitize_text_field', array_map( 'trim', explode( ',', $atts['dec-eventfeed-country'] ) ) ) ) : [];
    $address_filters = !empty($atts['dec-eventfeed-address']) ? array_filter( array_map( 'sanitize_text_field', array_map( 'trim', explode( ',', $atts['dec-eventfeed-address'] ) ) ) ) : [];

    $cost_min = !empty($atts['EventcostMin']) ? floatval($atts['EventcostMin']) : null;
    $cost_max = !empty($atts['EventcostMax']) ? floatval($atts['EventcostMax']) : null;
    $time_period = ! empty( $atts['dec-eventfeed-future-past'] ) && in_array( $atts['dec-eventfeed-future-past'], array( 'Past', 'Upcoming' ), true )
        ? $atts['dec-eventfeed-future-past']
        : null;

    $args = [
        'post_status'      => 'any',
        'posts_per_page'   => -1,
        'fields'           => 'ids',
        'orderby'          => $atts['orderby'],
        'order'            => ($atts['event_order'] === 'Ascending') ? 'ASC' : 'DESC',
        'meta_query'       => [],
        'tax_query'        => [],
    ];

    $tax_queries = [];

    if (!empty($category_ids)) {
        $tax_queries[] = [
            'taxonomy' => 'tribe_events_cat',
            'field'    => 'term_id',
            'terms'    => $category_ids,
            'operator' => count($category_ids) > 1 ? 'AND' : 'IN',
        ];
    }

    if (!empty($tag_ids)) {
        $tax_queries[] = [
            'taxonomy' => 'post_tag',
            'field'    => 'term_id',
            'terms'    => $tag_ids,
            'operator' => count($tag_ids) > 1 ? 'AND' : 'IN',
        ];
    }

    if (!empty($tax_queries)) {
        if (count($tax_queries) > 1) {
            $args['tax_query']['relation'] = 'AND';
            $args['tax_query'] = array_merge($args['tax_query'], $tax_queries);
        } else {
            $args['tax_query'] = $tax_queries;
        }
    }

    // Named callback so it can be removed after tribe_get_events (avoids leaking onto later queries).
    $decm_calendar_posts_search_cb = null;
    if (!empty($search_query)) {
        $args['s'] = $search_query;
        $args['meta_query'][] = [
            'key' => '_EventDescription',
            'value' => $search_query,
            'compare' => 'LIKE'
        ];

        $decm_calendar_posts_search_cb = function ( $search, $wp_query ) {
            global $wpdb;
            if ( empty( $wp_query->query_vars['s'] ) ) {
                return $search;
            }
            $like = '%' . $wpdb->esc_like( (string) $wp_query->query_vars['s'] ) . '%';
            $search .= $wpdb->prepare(
                " OR {$wpdb->posts}.post_excerpt LIKE %s",
                $like
            );
            return $search;
        };
        add_filter( 'posts_search', $decm_calendar_posts_search_cb, 10, 2 );
    }

    if (!empty($venue_ids)) {
        $args['meta_query'][] = [
            'key'     => '_EventVenueID',
            'value'   => $venue_ids,
            'compare' => 'IN',
        ];
    }

    if (!empty($status_values)) {
        $args['meta_query'][] = [
            'key'     => '_tribe_events_status',
            'value'   => $status_values,
            'compare' => 'IN',
        ];
    }

    if (!empty($organizer_ids)) {
        $organizer_query = [
            'relation' => 'OR',
            [
                'key' => '_EventOrganizerID',
                'value' => $organizer_ids,
                'compare' => 'IN',
                'type' => 'NUMERIC'
            ]
        ];
        $args['meta_query'][] = $organizer_query;
    }

    if (!empty($year_filters)) {
        $year_queries = [];
        foreach ($year_filters as $year) {
            $year_queries[] = [
                'key' => '_EventStartDate',
                'value' => $year,
                'compare' => 'LIKE',
                'type' => 'DATETIME'
            ];
        }

        if (count($year_queries) > 1) {
            $args['meta_query'][] = [
                'relation' => 'OR',
                $year_queries
            ];
        } else {
            $args['meta_query'][] = $year_queries[0];
        }
    }

    if ($month_filter) {
        $args['meta_query'][] = [
            'key' => '_EventStartDate',
            'value' => '-' . $month_filter . '-',
            'compare' => 'LIKE',
            'type' => 'DATETIME'
        ];
    }

    if ($day_filter) {
        $args['meta_query'][] = [
            'key' => '_EventStartDate',
            'value' => $day_filter,
            'compare' => 'LIKE',
            'type' => 'DATETIME'
        ];
    }

    if ($time_filter) {
        $time_ranges = [
            'morning' => ['06:00:00', '11:59:59'],
            'afternoon' => ['12:00:00', '16:59:59'],
            'evening' => ['17:00:00', '20:59:59'],
            'night' => ['21:00:00', '05:59:59']
        ];

        if ($time_filter !== 'allDays' && isset($time_ranges[$time_filter])) {
            $range = $time_ranges[$time_filter];
            $args['meta_query'][] = [
                'key' => '_EventStartDate',
                'value' => $range[0],
                'compare' => '>=',
                'type' => 'TIME'
            ];
            $args['meta_query'][] = [
                'key' => '_EventStartDate',
                'value' => $range[1],
                'compare' => '<=',
                'type' => 'TIME'
            ];
        }
    }

    if (!empty($atts['EventstartDate']) && !empty($atts['EventendDate'])) {
        $start_date = date('Y-m-d', strtotime($atts['EventstartDate']));
        $end_date = date('Y-m-d', strtotime($atts['EventendDate']));

        $args['meta_query'][] = [
            'key' => '_EventStartDate',
            'value' => $start_date,
            'compare' => '>=',
            'type' => 'DATETIME'
        ];
        $args['meta_query'][] = [
            'key' => '_EventEndDate',
            'value' => $end_date,
            'compare' => '<=',
            'type' => 'DATETIME'
        ];
    }

    if (!empty($city_filters)) {
        $venue_ids_by_city = get_posts([
            'post_type' => 'tribe_venue',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_query' => [
                [
                    'key' => '_VenueCity',
                    'value' => $city_filters,
                    'compare' => 'IN'
                ]
            ]
        ]);

        if (!empty($venue_ids_by_city)) {
            $args['meta_query'][] = [
                'key' => '_EventVenueID',
                'value' => $venue_ids_by_city,
                'compare' => 'IN'
            ];
        } else {
            $args['meta_query'][] = [
                'key' => '_EventVenueID',
                'value' => '0',
                'compare' => '='
            ];
        }
    }

    if (!empty($state_filters)) {
        $venue_ids_by_state = get_posts([
            'post_type' => 'tribe_venue',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_query' => [
                [
                    'key' => '_VenueStateProvince',
                    'value' => $state_filters,
                    'compare' => 'IN'
                ]
            ]
        ]);

        if (!empty($venue_ids_by_state)) {
            $args['meta_query'][] = [
                'key' => '_EventVenueID',
                'value' => $venue_ids_by_state,
                'compare' => 'IN'
            ];
        } else {
            $args['meta_query'][] = [
                'key' => '_EventVenueID',
                'value' => '0',
                'compare' => '='
            ];
        }
    }

    if (!empty($country_filters)) {
        $venue_ids_by_country = get_posts([
            'post_type' => 'tribe_venue',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_query' => [
                [
                    'key' => '_VenueCountry',
                    'value' => $country_filters,
                    'compare' => 'IN'
                ]
            ]
        ]);

        if (!empty($venue_ids_by_country)) {
            $args['meta_query'][] = [
                'key' => '_EventVenueID',
                'value' => $venue_ids_by_country,
                'compare' => 'IN'
            ];
        } else {
            $args['meta_query'][] = [
                'key' => '_EventVenueID',
                'value' => '0',
                'compare' => '='
            ];
        }
    }

    if (!empty($address_filters)) {
        $address_query = ['relation' => 'OR'];

        foreach ($address_filters as $type) {
            if ($type === 'Physical') {
                $address_query[] = [
                    'relation' => 'AND',
                    [
                        'key' => '_tribe_virtual_events_type',
                        'compare' => 'NOT EXISTS'
                    ],
                    [
                        'key' => '_EventVenueID',
                        'compare' => '>',
                        'value' => 0,
                        'type' => 'NUMERIC'
                    ]
                ];
            } elseif ($type === 'Virtual') {
                $address_query[] = [
                    'key' => '_tribe_virtual_events_type',
                    'value' => 'virtual',
                    'compare' => '='
                ];
            } elseif ($type === 'Hybrid') {
                $address_query[] = [
                    'key' => '_tribe_virtual_events_type',
                    'value' => 'hybrid',
                    'compare' => '='
                ];
            }
        }

        $args['meta_query'][] = $address_query;
    }

    if ($cost_min !== null || $cost_max !== null) {
        $cost_query = [];

        if ($cost_min !== null) {
            $cost_query[] = [
                'key' => '_EventCost',
                'value' => $cost_min,
                'compare' => '>=',
                'type' => 'NUMERIC'
            ];
        }

        if ($cost_max !== null) {
            $cost_query[] = [
                'key' => '_EventCost',
                'value' => $cost_max,
                'compare' => '<=',
                'type' => 'NUMERIC'
            ];
        }

        if (!empty($cost_query)) {
            $args['meta_query'][] = $cost_query;
        }
    }

    if ($time_period) {
        $now = current_time('mysql');

        if ($time_period === 'Upcoming') {
            $args['meta_query'][] = [
                'key' => '_EventStartDate',
                'value' => $now,
                'compare' => '>=',
                'type' => 'DATETIME'
            ];
        } elseif ($time_period === 'Past') {
            $args['meta_query'][] = [
                'key' => '_EventEndDate',
                'value' => $now,
                'compare' => '<=',
                'type' => 'DATETIME'
            ];
        }
    }

    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND';
    }

    if ($atts['show_postponed_canceled_event'] === 'off') {
        $args['meta_query'][] = [
            'relation' => 'OR',
            [
                'key' => '_tribe_events_status',
                'compare' => 'NOT EXISTS'
            ],
            [
                'key' => '_tribe_events_status',
                'value' => ['postponed', 'canceled'],
                'compare' => 'NOT IN'
            ]
        ];
    }

    if ($atts['show_virtual_events'] === 'off') {
        $args['meta_query'][] = [
            'relation' => 'OR',
            [
                'key' => '_tribe_virtual_events_type',
                'compare' => 'NOT EXISTS'
            ],
            [
                'key' => '_tribe_virtual_events_type',
                'value' => 'virtual',
                'compare' => '!='
            ]
        ];
    }

    if ($atts['event_selection'] === 'featured_events') {
        $args['meta_query'][] = array(
            'key' => '_tribe_featured',
            'value' => '1'
        );
    }

    if ($atts['show_recurring_event'] === 'off' || $atts['dec-eventfeed-recurring'] == 'true') {
        $args['meta_query'][] = array(
            'key' => '_EventRecurrence',
            'compare' => 'NOT EXISTS'
        );
    }

    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND';
    }

    $event_ids = tribe_get_events($args);

    if ( null !== $decm_calendar_posts_search_cb ) {
        remove_filter( 'posts_search', $decm_calendar_posts_search_cb, 10 );
    }

    if (empty($event_ids)) {
        $events = [];
    } else {
        $events = tribe_get_events([
            'post__in' => $event_ids,
            'posts_per_page' => -1,
            'orderby' => 'post__in',
            'post_status' => 'any',
            'suppress_filters' => false,
            'hide_subsequent_recurrences' => false
        ]);
    }

    if (empty($events)) {
        global $wpdb;
        if (!empty($event_ids)) {
            $placeholders = implode(',', array_fill(0, count($event_ids), '%d'));
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            $query_template = "SELECT * FROM {$wpdb->posts} WHERE ID IN ($placeholders) AND post_type = 'tribe_events' AND post_status NOT IN ('trash', 'auto-draft')";
            // phpcs:enable
            // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
            $events = $wpdb->get_results(
                $wpdb->prepare($query_template, ...$event_ids)
            );
            // phpcs:enable
        }
    }

    $recurring_per_series_counts = array();
    $filtered_events             = array_filter($events, function ($event) use ($atts, &$recurring_per_series_counts) {
        $series_key = decm_event_display_recurrence_series_group_key( $event );
        $limit      = (int) $atts['limit_recurring_count'];
        if ( $series_key !== '' && $limit > 0 ) {
            $seen = $recurring_per_series_counts[ $series_key ] ?? 0;
            if ( $seen >= $limit ) {
                return false;
            }
            $recurring_per_series_counts[ $series_key ] = $seen + 1;
        }

        return true;
    });

    $filtered_events = array_slice($filtered_events, (int)$atts['event_ofset_number']);

    usort($filtered_events, function ($a, $b) use ($atts) {
        $a_date = get_post_meta($a->ID, '_EventStartDate', true);
        $b_date = get_post_meta($b->ID, '_EventStartDate', true);
        return ($atts['event_order'] === 'Ascending')
            ? strtotime($a_date) - strtotime($b_date)
            : strtotime($b_date) - strtotime($a_date);
    });

    $total_events = count($filtered_events);
    $total_pages = 1;
    $paginated_events = [];

    if ($atts['pagination_type'] == 'load_more') {
        $items_per_page = $initial_events_count > 0 ? $initial_events_count : $total_events;
        $loadmore_items = $loadmore_perpage > 0 ? $loadmore_perpage : $total_events;

        if ($items_per_page > 0) {
            $remaining = max(0, $total_events - $items_per_page);
            $pages_needed = $loadmore_items > 0 ? ceil($remaining / $loadmore_items) : 1;
            $total_pages = 1 + $pages_needed;
        }

        $current_page = min($current_page, $total_pages);
        $offset = ($current_page == 1) ? 0 : $items_per_page + ($current_page - 2) * $loadmore_items;
        $length = ($current_page == 1) ? $items_per_page : $loadmore_items;

        $paginated_events = array_slice(
            $filtered_events,
            $offset,
            $length >= 0 ? $length : null
        );
    } else {
        $per_page = $initial_events_count > 0 ? $initial_events_count : $total_events;
        $total_pages = $per_page > 0 ? ceil($total_events / $per_page) : 1;
        $current_page = min($current_page, $total_pages);
        $offset = ($current_page - 1) * $per_page;

        $paginated_events = array_slice(
            $filtered_events,
            $offset,
            $per_page > 0 ? $per_page : null
        );
    }

    $all_meta = [];
    foreach ($paginated_events as $event) {
        if ($event instanceof WP_Post && $event->ID) {
            $all_meta[$event->ID] = get_post_meta($event->ID);
        }
    }

    $events_data = array_map(function ($event) use ($atts, $all_meta) {
        $meta = $all_meta[$event->ID];
        $event_start_date = $meta['_EventStartDate'][0] ?? '';
        $event_end_date = $meta['_EventEndDate'][0] ?? '';
        $event_date = date('F j, Y', strtotime($event_start_date));
        $event_month_seprater = date('F Y', strtotime($event_start_date));
        $event_day = strtotime($event_start_date);
        $event_year = date('Y', strtotime($event_start_date));
        $event_month = date('F', strtotime($event_start_date));
        $event_time = date('g:i a', strtotime($event_start_date)) . ' - ' . date('g:i a', strtotime($event_end_date));
        $event_image_link = get_the_post_thumbnail_url($event->ID, array($atts['thumbwidth'], $atts['thumbheight']));

        $category_list = get_the_terms($event->ID, 'tribe_events_cat');
        $category_names = wp_list_pluck($category_list ?: array(), 'name');
        $tag_list = get_the_terms($event->ID, 'post_tag');
        $tag_names = wp_list_pluck($tag_list ?: array(), 'name');
        $tag_slugs = wp_list_pluck($tag_list ?: array(), 'slug');

        $organizers = tribe_get_organizer_ids($event->ID);
        $orgName = array_map('tribe_get_organizer', $organizers);

        $dec_street_comma = ($atts['location_street_comma'] == "on" && $atts['show_location'] == "on") ? ", " : " ";
        $dec_locality_comma = ($atts['location_locality_comma'] == "on" && $atts['show_location'] == "on") ? ", " : " ";
        $dec_postal_code_comma = ($atts['location_postal_code_comma'] == "on" && $atts['show_location'] == "on") ? ", " : " ";
        $dec_state_comma = ($atts['show_location_state_comma'] == "on" && $atts['show_location'] == "on") ? ", " : " ";
        $dec_country_comma = ($atts['location_country_comma'] == "on" && $atts['show_location'] == "on") ? ", " : " ";

        $components = [];
        $event_id = $event->ID;

        if ($atts['location_street_address'] == "on" && $atts['show_location'] == "on" && tribe_get_address($event_id)) {
            $components[] = ['value' => tribe_get_address($event_id), 'comma' => $dec_street_comma];
        }

        if ($atts['show_postal_code_before_locality'] == 'on') {
            if ($atts['location_postal_code'] == "on" && $atts['show_location'] == "on" && tribe_get_zip($event_id)) {
                $components[] = ['value' => tribe_get_zip($event_id), 'comma' => $dec_postal_code_comma];
            }
            if ($atts['location_locality'] == "on" && $atts['show_location'] == "on" && tribe_get_city($event_id)) {
                $components[] = ['value' => tribe_get_city($event_id), 'comma' => $dec_locality_comma];
            }
        } else {
            if ($atts['location_locality'] == "on" && $atts['show_location'] == "on" && tribe_get_city($event_id)) {
                $components[] = ['value' => tribe_get_city($event_id), 'comma' => $dec_locality_comma];
            }
            if ($atts['location_postal_code'] == "on" && $atts['show_location'] == "on" && tribe_get_zip($event_id)) {
                $components[] = ['value' => tribe_get_zip($event_id), 'comma' => $dec_postal_code_comma];
            }
        }

        if ($atts['show_location_state'] == "on" && $atts['show_location'] == "on") {
            $state = tribe_get_province($event_id) ?: tribe_get_region($event);
            if ($state) $components[] = ['value' => $state, 'comma' => $dec_state_comma];
        }

        if ($atts['location_country'] == "on" && $atts['show_location'] == "on" && tribe_get_country($event_id)) {
            $country = tribe_get_country($event_id);
            $components[] = ['value' => $country, 'comma' => $atts['location_country_comma'] == "on" ? $dec_country_comma : ""];
        }

        $location_string = "";
        foreach ($components as $index => $component) {
            $is_last = ($index === count($components) - 1);
            $location_string .= $component['value'] . ($is_last ? "" : $component['comma']);
        }

        $location_string = preg_replace('/,\s*$/', $atts['location_country_comma'] == "on" ? "," : '', trim($location_string));
        $location_string = preg_replace('/\s+/', ' ', $location_string);
        $location_string = preg_replace('/(\s,)/', ',', $location_string);

        $ticket = '';
        $rsvp = '';
        $set_timezone = $atts['show_timezone'] == 'on' ? ($atts['show_timezone_abb'] == 'off' ? " " . Tribe__Events__Timezones::get_event_timezone_string($event->ID) : " " . Tribe__Events__Timezones::get_event_timezone_abbr($event->ID)) : "";

        if (class_exists('Tribe__Tickets__Tickets')) {
            $ticket_data = Tribe__Tickets__Tickets::get_ticket_counts($event->ID);
            $event_cost = tribe_get_cost($event->ID, true);

            if ($event_cost && $ticket_data) {
                $price_parts = explode('–', $event_cost);
                $event_price = trim(end($price_parts)) ?: __('Free', 'decm-divi-event-calendar-module');

                if ($ticket_data['tickets']) {
                    if ($ticket_data['tickets']['count'] > 0) {
                        $available = $ticket_data['tickets']['available'];
                        $ticket_label = '';

                        if ($available === 0) {
                            $ticket_label = __('Sold Out', 'decm-divi-event-calendar-module');
                        } else {
                            $places_left = ($available === -1)
                                ? __('Unlimited', 'decm-divi-event-calendar-module')
                                : sprintf(_n('%d Place Left', '%d Places Left', $available), $available);

                            $purchase_link = ($atts['Show_purchase_now'] === 'on')
                                ? '<a href="' . esc_url( tribe_get_event_link( $event->ID ) . '#tribe-tickets__tickets-form' ) . '">' . esc_html__( 'Purchase Now', 'decm-divi-event-calendar-module' ) . '</a>'
                                : '';

                            $ticket_label = trim($purchase_link . ($atts['show_place_left_tickets'] === 'on' ? ' - ' . $places_left : ''));
                        }

                        $ticket .= $event_price . ' ' . $ticket_label;
                    }
                }
            }

            $rsvp_data = Tribe__Tickets__Tickets::get_ticket_counts($event->ID);
            $availablersvp = $rsvp_data['rsvp']['stock'] ?? 0;
            $unlimited = $rsvp_data['rsvp']['unlimited'] ?? false;

            if (($rsvp_data['rsvp']['count'] ?? 0) > 0) {
                $rsvp_label = '';
                $event_link = tribe_get_event_link($event->ID) . '#rsvp-now';

                if ($availablersvp === 0) {
                    $rsvp_label = __('Currently Full', 'decm-divi-event-calendar-module');
                } elseif ($unlimited || $availablersvp === -1) {
                    $rsvp_label = __('Unlimited', 'decm-divi-event-calendar-module');
                } else {
                    $places_left = sprintf(_n('%d Place Left', '%d Places Left', $availablersvp), $availablersvp);
                    $separator = ($atts['show_respond_now'] === 'on' && $atts['show_place_left_rsvp'] === 'on') ? ' - ' : ' ';
                    $rsvp_label = $separator . ' ' . $places_left;
                }

                $respond_link = ($availablersvp !== 0 && $atts['show_respond_now'] === 'on')
                    ? '<a href="' . esc_url( $event_link ) . '">' . esc_html__( 'Respond Now', 'decm-divi-event-calendar-module' ) . '</a>'
                    : '';

                $rsvp .= trim($respond_link . ($atts['show_place_left_rsvp'] === 'on' ? $rsvp_label : ''));
            }
        }

        $venue_ids = tribe_get_venue_ids($event->ID);
        $organizer_ids = tribe_get_organizer_ids($event->ID);

        $venues = [];
        foreach ($venue_ids as $venue_id) {
            if ($venue_id && tribe_get_venue($venue_id)) {
                $venues[] = [
                    'id' => $venue_id,
                    'name' => tribe_get_venue($venue_id),
                    'url' => get_permalink($venue_id)
                ];
            }
        }

        $organizers = [];
        foreach ($organizer_ids as $organizer_id) {
            if ($organizer_id && tribe_get_organizer($organizer_id)) {
                $organizers[] = [
                    'id' => $organizer_id,
                    'name' => tribe_get_organizer($organizer_id),
                    'url' => get_permalink($organizer_id)
                ];
            }
        }

        $event_categories = get_the_terms($event->ID, 'tribe_events_cat');
        $categories = [];
        $category_names = [];
        $category_slugs = [];
        $category_ids = [];

        if (!empty($event_categories) && !is_wp_error($event_categories)) {
            foreach ($event_categories as $category) {
                $categories[] = [
                    'id' => $category->term_id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'url' => get_term_link($category)
                ];
                $category_names[] = $category->name;
                $category_slugs[] = $category->slug;
                $category_ids[] = $category->term_id;
            }
        }

        $event_tags = get_the_terms($event->ID, 'post_tag');
        $tags = [];
        $tag_names = [];
        $tag_slugs = [];
        $tag_ids = [];

        if (!empty($event_tags) && !is_wp_error($event_tags)) {
            foreach ($event_tags as $tag) {
                $tags[] = [
                    'id' => $tag->term_id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'url' => get_term_link($tag)
                ];
                $tag_names[] = $tag->name;
                $tag_slugs[] = $tag->slug;
                $tag_ids[] = $tag->term_id;
            }
        }

        $primary_venue = !empty($venues) ? $venues[0] : null;
        $primary_organizer_names = array_column($organizers, 'name');

        $event_data = array(
            'ID' => $event->ID,
            'location_country_comma' => $dec_country_comma,
            'location_locality_comma' => $dec_locality_comma,
            'location_postal_code_comma' => $dec_postal_code_comma,
            'location_street_comma' => $dec_street_comma,
            'show_location_state_comma' => $dec_state_comma,
            'location' => $location_string,
            'event_url' => get_permalink($event->ID),
            'title' => $event->post_title,
            'price' => tribe_get_cost($event->ID, true),
            'is_recurring' => get_post_meta($event->ID, '_EventRecurrence', true),
            'post_description' => $event->post_content,
            'post_excerpt' => $event->post_excerpt,
            'post_status' => get_post_status($event->ID),
            'event_status' => get_post_meta($event->ID, '_tribe_events_status', true),
            'virtual_hybrid' => get_post_meta($event->ID, '_tribe_virtual_events_type', true),
            'date' => $event_date,
            'month_seprater' => $event_month_seprater,
            'callout_start_date' => tribe_get_start_date($event->ID),
            'callout_end_date' => tribe_get_end_date($event->ID),
            'year' => $event_year,
            'callout_date' => $event_day,
            'month' => $event_month,
            'time' => $event_time,
            'start_time' => $event_start_date,
            'end_time' => $event_end_date,
            'timeZone' => $set_timezone,
            'image' => tribe_event_featured_image($event->ID, 'full', false),
            'image_link' => $event_image_link,
            'event_website' => tribe_get_event_meta($event->ID, '_EventURL', true),
            'additional_fields' => function_exists( 'decm_get_event_additional_fields' )
                ? decm_get_event_additional_fields( $event->ID )
                : array(),
            'details' => array(
                'event_date' => $event_date,
                'event_time' => $event_time,
            ),
            'ticket' => $ticket,
            'rsvp' => $rsvp,
            'venues' => $venues,
            'venue' => $primary_venue ? $primary_venue['name'] : '',
            'venue_id' => $primary_venue ? $primary_venue['id'] : 0,
            'venue_url' => $primary_venue ? $primary_venue['url'] : '',
            'organizers' => $organizers,
            'organizer' => implode(', ', $primary_organizer_names),
            'categories' => $categories,
            'category' => implode(', ', $category_names),
            'categoryA' => $category_names,
            'tags' => $tags,
            'tag_name' => implode(', ', $tag_names),
            'tag_slug' => $tag_slugs,
            'guid' => $event->guid,
            'callout_start_time' => tribe_get_start_time($event->ID),
            'callout_end_time' => tribe_get_end_time($event->ID),
            'month_range' => tribe_get_start_date($event->ID, false, 'F') . ' - ' . tribe_get_end_date($event->ID, false, 'F'),
            'start_month' => tribe_get_start_date($event->ID),
            'end_month' => tribe_get_end_date($event->ID),
        );

        return $event_data;
    }, $paginated_events);

    $formatted_events = array_map(function ($event) use ($atts) {
        $is_virtual = !empty($event['virtual_hybrid']) && $event['virtual_hybrid'] === 'virtual';
        $is_hybrid = !empty($event['virtual_hybrid']) && $event['virtual_hybrid'] === 'hybrid';

        $category_data = [];
        foreach ($event['categories'] as $category) {
            $category_data[] = [
                'term_id' => $category['id'],
                'name' => $category['name'],
                'slug' => $category['slug'],
                'term_group' => 0,
                'term_taxonomy_id' => $category['id'],
                'taxonomy' => 'tribe_events_cat',
                'description' => '',
                'parent' => 0,
                'count' => 1,
                'filter' => 'raw'
            ];
        }

        $start_date = new DateTime($event['start_time']);
        $end_date = new DateTime($event['end_time']);

        $formatted_event = [
            'show_calendar_series_name' => '',
            'custom_event_link_url' => $event['event_url'],
            'start' => $start_date->format('Y-m-d\TH:i:s'),
            'end' => $end_date->format('Y-m-d\TH:i:s'),
            'category_data' => !empty($category_data) ? $category_data : false,
            'event_virtual' => $is_virtual ? 'true' : '',
            'event_hybrid' => $is_hybrid ? 'true' : '',
            'tooltip_category' => build_category_html($event['categories']),
            'show_tag' => build_tag_html($event['tags']),
            'view_more_button' => build_view_more_button($event, $atts),
            'custom_website_link_text' => 'View Events Website',
            'title' => build_title_html($event, $atts),
            'show_time_zone_on_calendar' => ' ',
            'show_event_venue' => ' ',
            'tooltip_title' => build_tooltip_title_html($event, $atts),
            'start' => $start_date->format('Y-m-d\TH:i'),
            'end' => $end_date->format('Y-m-d\TH:i'),
            'dateTimeSeparator' => ' @ ',
            'timeRangeSeparator' => ' - ',
            'timeRangeSeparatorEnd' => ' - ',
            'allDayEvent' => tribe_event_is_all_day($event['ID']) ? __('All Day Event', 'decm-divi-event-calendar-module') : '',
            'calallday' => tribe_event_is_all_day($event['ID']) ? __('All Day Event', 'decm-divi-event-calendar-module') : '',
            'is_all_day' => tribe_event_is_all_day($event['ID']),
            'event_stutus_tag' => $event['event_status'],
            'link_venue' => !empty($event['venue_id']) ? 1 : 0,
            'result_venue' => $event['venue_url'],
            'venue' => build_venue_html($event, $atts),
            'street' => tribe_get_address($event['ID']),
            'locality' => tribe_get_city($event['ID']),
            'state' => tribe_get_province($event['ID']) ?: tribe_get_region($event['ID']),
            'postal' => tribe_get_zip($event['ID']),
            'postal_before' => '',
            'country' => tribe_get_country($event['ID']),
            'showicon_location' => 'event-location-decm-icon',
            'showlabel_location' => '<span class=decm-detail-label>Location </span>',
            'organizer' => build_organizer_html($event, $atts),
            'event_start_date' => tribe_get_start_date($event['ID'], false, 'F j, Y'),
            'event_end_date' => tribe_get_start_date($event['ID'], false, 'Y-m-d') !== tribe_get_end_date($event['ID'], false, 'Y-m-d')
                ? tribe_get_end_date($event['ID'], false, 'F j, Y')
                : '',
            'post_event_excerpt' => $event['post_excerpt'],
            'event_start_time' => tribe_get_start_time($event['ID']),
            'event_end_time' => tribe_get_end_time($event['ID']),
            'featured_class' => get_post_meta($event['ID'], '_tribe_featured', true) ? 'tribe-featured' : '',
            'tooltip_website_url' => '',
            'showicon_weburl' => '',
            'showlabel_weburl' => '',
            'start_date' => tribe_get_start_date($event['ID'], false, 'F j, Y'),
            'end_date' => tribe_get_end_date($event['ID'], false, 'F j, Y'),
            'start_time' => tribe_get_start_time($event['ID']),
            'end_time' => tribe_get_end_time($event['ID']),
            'time_zone' => Tribe__Events__Timezones::get_event_timezone_string($event['ID']),
            'showicon_date' => 'eventDate-decm-icon',
            'showlabel_date' => '<span class=decm-detail-label>Date </span>',
            'showicon_time' => 'eventTime-decm-icon',
            'showlabel_time' => '<span class=decm-detail-label>Time </span>',
            'show_ticket' => build_ticket_html($event, $atts),
            'show_rsvp' => build_rsvp_html($event, $atts),
            'currency' => build_price_html($event, $atts),
            'feature_image' => build_feature_image_html($event, $atts),
            'feature_image_calendar' => build_calendar_image_html($event, $atts),
            'html' => build_tooltip_html($event, $atts)
        ];

        if ( function_exists( 'decm_event_calendar_get_event_category_style' ) ) {
            $formatted_event = array_merge(
                $formatted_event,
                decm_event_calendar_get_event_category_style( $event['ID'], $event['categories'] )
            );
        }

        return $formatted_event;
    }, $events_data);



    return new WP_REST_Response($formatted_events, 200);
}

function build_category_html($categories)
{
    if (empty($categories)) return '';

    $links = array_map(function ($cat) {
        return sprintf(
            '<a href="%s" target="_self">%s</a>',
            esc_url( $cat['url'] ),
            esc_html( $cat['name'] )
        );
    }, $categories);

    return sprintf(
        '<div class="event_category_style categories-decm-icon">' .
            '<span class="decm-detail-label">%s </span>%s</div>',
        esc_html__( 'Category', 'decm-divi-event-calendar-module' ),
        implode(', ', $links)
    );
}

function build_tag_html($tags)
{
    if (empty($tags)) return '';

    $links = array_map(function ($tag) {
        return sprintf(
            '<span class="decm_tag ecs_tag_%s"><a href="%s" target="_self">%s</a></span>',
            esc_attr( sanitize_title( $tag['name'] ) ),
            esc_url( $tag['url'] ),
            esc_html( $tag['name'] )
        );
    }, $tags);

    return sprintf(
        '<div class="event_category_style categories-decm-icon">' .
            '<span class="decm-detail-label">%s </span>%s</div>',
        esc_html__( 'Tags', 'decm-divi-event-calendar-module' ),
        implode(', ', $links)
    );
}

function build_view_more_button($event, $atts)
{
    return sprintf(
        '<p class="ecs-showdetail et_pb_button_wrapper">' .
            '<a class="undefined et_pb_module decm_divi_event_calendar decm_divi_event_calendar_0" ' .
            'href="%s" rel="bookmark" target="_self" data-icon="undefined" ' .
            'data-icon-tablet="undefined" data-icon-phone="undefined">undefined</a></p>',
        esc_url( $event['event_url'] )
    );
}

function build_title_html($event, $atts)
{
    return sprintf(
        '<a class="" href="%s" target="_self">%s</a>',
        esc_url( $event['event_url'] ),
        esc_html( $event['title'] )
    );
}

function build_tooltip_title_html($event, $atts)
{
    return sprintf(
        '<div class="event_title_style">' .
            '<h3 class="title_text"> <a class="" href="%s" target="_self">%s</a></h3></div>',
        esc_url( $event['event_url'] ),
        esc_html( $event['title'] )
    );
}

function build_venue_html($event, $atts)
{
    if (empty($event['venue'])) return '';

    return sprintf(
        '<div class="event_venue_style venue-decm-icon">' .
            '<span class="decm-detail-label">%s </span><span> %s </span></div>',
        esc_html__( 'Venue', 'decm-divi-event-calendar-module' ),
        esc_html( $event['venue'] )
    );
}

function build_organizer_html($event, $atts)
{
    if (empty($event['organizers'])) return '';

    $organizer_names = array_map(function ($org) {
        return esc_html( $org['name'] );
    }, $event['organizers']);

    return sprintf(
        '<div class="event_organizer_style organizer-decm-icon">' .
            '<span class="decm-detail-label">%s </span><span>%s</span></div>',
        esc_html__( 'Organizer', 'decm-divi-event-calendar-module' ),
        implode(', ', $organizer_names)
    );
}

function build_ticket_html($event, $atts)
{
    if (empty($event['ticket'])) return '';

    return $event['ticket'];
}

function build_rsvp_html($event, $atts)
{
    if (empty($event['rsvp'])) return '';

    return $event['rsvp'];
}

function build_price_html($event, $atts)
{
    if (empty($event['price'])) return '';

    return sprintf(
        '<div class="event_price_style price-decm-icon">' .
            '<span class="ecs-detail-label">%s </span><span>%s</span></div>',
        esc_html__( 'Price', 'decm-divi-event-calendar-module' ),
        wp_kses_post( $event['price'] )
    );
}

function build_feature_image_html($event, $atts)
{
    if (empty($event['image_link'])) {
        return sprintf(
            '<div class="feature_img"><a class="" href="%s" target="_self"></a></div>',
            esc_url( $event['event_url'] )
        );
    }

    return sprintf(
        '<div class="feature_img"><a class="" href="%s" target="_self">' .
            '<img width="221" height="102" src="%s" class="attachment-post-thumbnail size-post-thumbnail wp-post-image" ' .
            'alt="" decoding="async" loading="lazy" /></a></div>',
        esc_url( $event['event_url'] ),
        esc_url( $event['image_link'] )
    );
}

function build_calendar_image_html($event, $atts)
{
    if (empty($event['image_link'])) {
        return sprintf(
            '<div class="ecs_calendar_thumbnail"><a class="" href="%s" target="_self"></a></div>',
            esc_url( $event['event_url'] )
        );
    }

    return sprintf(
        '<div class="ecs_calendar_thumbnail"><a class="" href="%s" target="_self">' .
            '<img src="%s" class="ecs_calendar_thumbnail_inner wp-post-image" ' .
            'alt="" decoding="async" loading="lazy" /></a></div>',
        esc_url( $event['event_url'] ),
        esc_url( $event['image_link'] )
    );
}

function build_tooltip_html($event, $atts)
{
    $html_parts = [
        build_feature_image_html($event, $atts),
        '<div class="event_detail_style">',
        build_tooltip_title_html($event, $atts),
        build_tooltip_time_html($event, $atts),
        build_venue_html($event, $atts),
        build_location_html($event, $atts),
        build_price_html($event, $atts),
        build_rsvp_section_html($event, $atts),
        build_category_html($event['categories'], $atts),
        build_tag_html($event['tags'], $atts),
        build_website_url_html($event, $atts),
        build_additional_fields_html($event, $atts),
        '</div>'
    ];

    return sprintf('<div class="tooltip_main">%s</div>', implode('', $html_parts));
}

function build_tooltip_time_html($event, $atts)
{
    $time_zone = !empty($event['time_zone']) ? ' ' . esc_html( $event['time_zone'] ) : '';
    $date_range = esc_html( $event['event_start_date'] ) . ( $event['event_end_date'] ? ' - ' . esc_html( $event['event_end_date'] ) : '' );
    $time_range = esc_html( $event['event_start_time'] ) . ( $event['event_end_time'] ? ' - ' . esc_html( $event['event_end_time'] ) : '' );

    return sprintf(
        '<div class="tooltip_event_time">' .
            '<div class="ecs_tooltip_date eventDate-decm-icon">' .
            '<span class="decm-detail-label">%s </span><span>%s</span></div>' .
            '<div class="ecs_tooltip_time eventTime-decm-icon">' .
            '<span class="decm-detail-label">%s </span><span>%s%s</span></div></div>',
        esc_html__( 'Date', 'decm-divi-event-calendar-module' ),
        $date_range,
        esc_html__( 'Time', 'decm-divi-event-calendar-module' ),
        $time_range,
        $time_zone
    );
}

function build_location_html($event, $atts)
{
    if (empty($event['location'])) return '<div class="event_address_style"><span></span></div>';

    return sprintf(
        '<div class="event_address_style event-location-decm-icon">' .
            '<span class="decm-detail-label">%s </span><span>%s</span></div>',
        esc_html__( 'Location', 'decm-divi-event-calendar-module' ),
        esc_html( $event['location'] )
    );
}

function build_rsvp_section_html($event, $atts)
{
    return '<div class="rsvp"><span></span></div>';
}

function build_website_url_html($event, $atts)
{
    return '<div class="event_website_url_style"></div>';
}

if ( ! function_exists( 'build_additional_fields_html' ) ) {
function build_additional_fields_html($event, $atts)
{
    $show = $atts['show_additional_fields'] ?? 'off';
    if ( ! function_exists( 'decm_is_additional_fields_enabled' ) || ! decm_is_additional_fields_enabled( $show, 'off' ) ) {
        return '';
    }
    $fields = $event['additional_fields'] ?? array();
    if ( empty( $fields ) && ! empty( $event['ID'] ) && function_exists( 'decm_get_event_additional_fields' ) ) {
        $fields = decm_get_event_additional_fields( (int) $event['ID'] );
    }
    if ( empty( $fields ) ) {
        return '';
    }

    $render_args = function_exists( 'decm_additional_fields_render_args_from_module_atts' )
        ? decm_additional_fields_render_args_from_module_atts(
            $atts,
            $atts['additional_field_settings'] ?? array()
        )
        : array();

    if ( function_exists( 'decm_render_calendar_tooltip_additional_fields' ) ) {
        return decm_render_calendar_tooltip_additional_fields( $fields, $render_args );
    }
    if ( function_exists( 'decm_render_event_additional_fields' ) ) {
        return decm_render_event_additional_fields( $fields, $render_args );
    }

    return '';
}
}



