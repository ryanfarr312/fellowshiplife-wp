<?php

add_action('rest_api_init', 'register_decm_events_page_api_endpoint');

function register_decm_events_page_api_endpoint() {
    register_rest_route('decm/v1', '/events_page', array(
        'methods' => 'GET',
        'callback' => 'get_decm_events_data_page',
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
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'time_format' => array(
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
            'custom_organizer_link_target' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('_blank', '_self'));
                }
            ),
            'custom_venue_link_target' => array(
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
            'enable_venue_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'show_past' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'blog_offset' => array(
                'validate_callback' => function($param) {
                    return is_numeric($param);
                }
            ),
            'included_categories' => array(
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'organizer_email_linkable' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
            'website_link' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('custom_text', 'default_text', 'url', 'off'));
                }
            ),
            'custom_website_link_text' => array(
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
                'validate_callback' => function($param) {
                    return is_string($param);
                }
            ),
            'event_series_icon' => array(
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
                'validate_callback' => function ( $param ) {
                    if ( null === $param || '' === $param ) {
                        return true;
                    }
                    if ( is_numeric( $param ) ) {
                        return true;
                    }
                    if ( ! is_string( $param ) ) {
                        return false;
                    }
                    $s = trim( $param );
                    if ( strlen( $s ) > 32 ) {
                        return false;
                    }
                    return (bool) preg_match( '/^[\d.]+\s*(%|px|rem|em|vh|vw|ch)?$|^auto$|^inherit$/iu', $s );
                },
            ),
            'map_width' => array(
                'validate_callback' => function ( $param ) {
                    if ( null === $param || '' === $param ) {
                        return true;
                    }
                    if ( is_numeric( $param ) ) {
                        return true;
                    }
                    if ( ! is_string( $param ) ) {
                        return false;
                    }
                    $s = trim( $param );
                    if ( strlen( $s ) > 32 ) {
                        return false;
                    }
                    return (bool) preg_match( '/^[\d.]+\s*(%|px|rem|em|vh|vw|ch)?$|^auto$|^inherit$/iu', $s );
                },
            ),
            'show_timezone_abb' => array(
                'validate_callback' => function($param) {
                    return in_array($param, array('on', 'off'));
                }
            ),
        )
    ));
}

function get_decm_events_data_page(WP_REST_Request $request) {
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
        'custom_organizer_link_target' => $request->get_param('custom_organizer_link_target'),
        'custom_venue_link_target' => $request->get_param('custom_venue_link_target'),
        'category_links_target' => $request->get_param('category_links_target'),
        'enable_tag_links' => $request->get_param('enable_tag_links'),
        'custom_tag_link_target' => $request->get_param('custom_tag_link_target'),
        'venue_website_link_target' => $request->get_param('venue_website_link_target'),
        'organizer_website_link_target' => $request->get_param('organizer_website_link_target'),
        'enable_organizer_website_linkable' => $request->get_param('enable_organizer_website_linkable'),
        'enable_venue_website_link' => $request->get_param('enable_venue_website_link'),
        'hide_comma_tag' => $request->get_param('hide_comma_tag'),
        'hide_comma_cat' => $request->get_param('hide_comma_cat'),
        'enable_venue_link' => $request->get_param('enable_venue_link'),
        'show_past' => $request->get_param('show_past'),
        'blog_offset' => $request->get_param('blog_offset'),
        'included_categories' => $request->get_param('included_categories'),
        'organizer_email_linkable' => $request->get_param('organizer_email_linkable'),
        'website_link' => $request->get_param('website_link'),
        'custom_website_link_text' => $request->get_param('custom_website_link_text'),
        'custom_website_link_target' => $request->get_param('custom_website_link_target'),
        'enable_category_link' => $request->get_param('enable_category_link'),
        'event_status_notice' => $request->get_param('event_status_notice'),
        'event_canceled_notice_text' => $request->get_param('event_canceled_notice_text'),
        'event_postponed_notice_text' => $request->get_param('event_postponed_notice_text'),
        'event_virtual_hybrid_notice' => $request->get_param('event_virtual_hybrid_notice'),
        'virtual_event_notice_text' => $request->get_param('virtual_event_notice_text'),
        'hybrid_event_notice_text' => $request->get_param('hybrid_event_notice_text'),
        'event_status_reason' => $request->get_param('event_status_reason'),
        'event_series_name' => $request->get_param('event_series_name'),
        'event_series_label' => $request->get_param('event_series_label'),
        'event_series_icon' => $request->get_param('event_series_icon'),
        'enable_location_link' => $request->get_param('enable_location_link'),
        'custom_location_link_target' => $request->get_param('custom_location_link_target'),
        'map_height' => $request->get_param('map_height'),
        'map_width' => $request->get_param('map_width'),
        'show_timezone_abb' => $request->get_param('show_timezone_abb'),
    );

    // Set default values if parameters are not provided
    $defaults = array(
        'show_rsvp_feed_respond' => 'on',
        'show_rsvp_feed_left' => 'on',
        'show_ticket_feed_respond' => 'on',
        'show_ticket_feed_left' => 'on',
        'event_count' => 1,
        'date_format' => '',
        'time_format' => '',
        'show_name' => 'on',
        'enable_organizer_link' => 'on',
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
        'enable_venue_link' => 'on',
        'show_past' => 'off',
        'blog_offset' => 0,
        'included_categories' => '',
        'organizer_email_linkable' => 'on',
        'website_link' => 'default_text',
        'custom_website_link_text' => '',
        'custom_website_link_target' => '_blank',
        'enable_category_link' => 'on',
        'event_status_notice' => 'on',
        'event_canceled_notice_text' => __( 'canceled', 'decm-divi-event-calendar-module' ),
        'event_postponed_notice_text' => __( 'postponed', 'decm-divi-event-calendar-module' ),
        'event_virtual_hybrid_notice' => 'on',
        'virtual_event_notice_text' => __( 'Virtual Event', 'decm-divi-event-calendar-module' ),
        'hybrid_event_notice_text' => __( 'Hybrid Event', 'decm-divi-event-calendar-module' ),
        'event_status_reason' => 'on',
        'event_series_name' => 'on',
        'event_series_label' => '',
        'event_series_icon' => '',
        'enable_location_link' => 'on',
        'custom_location_link_target' => '_blank',
        'map_height' => 350,
        'map_width' => 800,
        'show_timezone_abb' => 'on',
    );

    // Merge provided parameters with defaults
    $atts = wp_parse_args(array_filter($atts), $defaults);

    // Get the current page data
    $current_page_id = (int) get_the_ID();
    if ( function_exists( 'decm_event_page_resolve_occurrence_post' ) ) {
        $referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
        if ( '' !== $referer ) {
            $occurrence = decm_event_page_resolve_occurrence_post( $referer );
            if ( $occurrence instanceof WP_Post ) {
                $current_page_id = (int) $occurrence->ID;
            }
        }
    }
    $current_page = array(
        'id' => $current_page_id,
    );


    $events_data = get_blog_posts_events_page($atts, $current_page);
   

    // Return the response
    return new WP_REST_Response($events_data, 200);
}

/**
 * Format a location address part; returns empty string when value is missing or invalid.
 *
 * @param mixed  $value  Address part from tribe_get_* or API.
 * @param string $suffix Optional suffix (comma, space).
 * @return string
 */
function decm_format_event_location_part( $value, $suffix = '' ) {
    if ( $value === null || $value === false ) {
        return '';
    }

    $str = trim( (string) $value );
    if ( $str === '' || $str === 'undefined' || $str === 'null' ) {
        return '';
    }

    return $str . $suffix;
}

/**
 * Province/region string for event location (state), with trailing space when non-empty.
 *
 * @param int $event_post_id Event post ID.
 * @return string
 */
function decm_get_event_location_province( $event_post_id ) {
    if ( ! function_exists( 'tribe_get_province' ) ) {
        return '';
    }

    $province = tribe_get_province( $event_post_id );
    if ( ! empty( $province ) ) {
        return $province . ' ';
    }

    if ( function_exists( 'tribe_get_region' ) ) {
        $region = tribe_get_region( $event_post_id );
        if ( ! empty( $region ) ) {
            return $region . ' ';
        }
    }

    return '';
}

/**
 * Whether the current request is a WordPress post preview (shareable preview link).
 *
 * @return bool
 */
function decm_event_page_is_shareable_preview() {
    if ( function_exists( 'is_preview' ) && is_preview() ) {
        return true;
    }

    // Guest preview URLs include preview=true (and preview_id or p).
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP core validates preview nonce.
    if ( ! empty( $_GET['preview'] ) ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! empty( $_GET['preview_id'] ) || ! empty( $_GET['p'] ) || ! empty( $_GET['page_id'] ) ) {
            return true;
        }
    }

    return false;
}

/**
 * Single-event rewrite base slugs used in TEC URLs.
 *
 * Includes the configured slug (e.g. "event"), the localized singular rewrite
 * slug (e.g. Dutch "evenement"), and TEC i18n rewrite bases when available.
 * Language prefixes like /nl/ are handled by matching anywhere in the path.
 *
 * @return string[]
 */
function decm_event_page_get_single_event_base_slugs() {
	static $slugs = null;

	if ( null !== $slugs ) {
		return $slugs;
	}

	$slugs = array( 'event' );

	// Common TEC localized singular bases (WPML / translated sites).
	$slugs = array_merge(
		$slugs,
		array(
			'evenement', // Dutch / French
			'evento',    // Spanish / Italian / Portuguese
			'veranstaltung', // German
			'wydarzenie', // Polish
		)
	);

	if ( function_exists( 'tribe_get_option' ) ) {
		$configured = tribe_get_option( 'singleEventSlug', 'event' );
		if ( is_string( $configured ) && '' !== $configured ) {
			$slugs[] = $configured;
		}
	}

	if ( class_exists( 'Tribe__Events__Main' ) ) {
		$tec = Tribe__Events__Main::instance();
		if ( is_object( $tec ) && method_exists( $tec, 'getRewriteSlugSingular' ) ) {
			$singular = $tec->getRewriteSlugSingular();
			if ( is_string( $singular ) && '' !== $singular ) {
				$slugs[] = $singular;
			}
		}
	}

	// Pull TEC rewrite slugs (WPML / translated variants such as "evenement").
	// Never call get_bases( 'raw' ): TEC caches the first get_bases() result on
	// $this->bases for every later call. Raw arrays then fatal in
	// get_localized_matchers() when Series Views V2 injects into the_content.
	if ( function_exists( 'tribe_cache' ) ) {
		try {
			$cache     = tribe_cache();
			$cache_key = 'tec_rewrite_default_bases_' . get_locale();
			$cached    = $cache[ $cache_key ];
			if ( is_array( $cached ) && ! empty( $cached['single'] ) && is_array( $cached['single'] ) ) {
				foreach ( $cached['single'] as $base_slug ) {
					if ( is_string( $base_slug ) && '' !== $base_slug ) {
						$slugs[] = $base_slug;
					}
				}
			}
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Keep default/configured slugs when the rewrite cache is unavailable.
		}
	}

	if ( class_exists( 'Tribe__Events__Rewrite' ) ) {
		try {
			$rewrite = Tribe__Events__Rewrite::instance();
			if ( is_object( $rewrite ) && method_exists( $rewrite, 'get_bases' ) ) {
				$bases = $rewrite->get_bases();
				if ( is_object( $bases ) && isset( $bases->single ) ) {
					$single_parts = is_array( $bases->single ) ? $bases->single : array( $bases->single );
					foreach ( $single_parts as $base_slug ) {
						if ( ! is_string( $base_slug ) || '' === $base_slug ) {
							continue;
						}
						if ( preg_match( '/^\(\?:(.+)\)$/', $base_slug, $regex_parts ) ) {
							foreach ( explode( '|', $regex_parts[1] ) as $part ) {
								$part = str_replace( array( '\-', '\\' ), array( '-', '' ), $part );
								if ( '' !== $part ) {
									$slugs[] = $part;
								}
							}
						} else {
							$slugs[] = $base_slug;
						}
					}
				}
			}
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Keep default/configured slugs when rewrite bases are unavailable.
		}
	}

	$slugs = array_values(
		array_unique(
			array_filter(
				array_map(
					static function ( $slug ) {
						return sanitize_title( (string) $slug );
					},
					$slugs
				)
			)
		)
	);

	/**
	 * Filter the single-event URL base slugs used for Pee-Aye Event Page detection.
	 *
	 * @param string[] $slugs Base path segments (e.g. event, evenement).
	 */
	$slugs = apply_filters( 'decm_event_page_single_event_base_slugs', $slugs );

	return is_array( $slugs ) ? $slugs : array( 'event' );
}

/**
 * Regex alternation of single-event base slugs, e.g. `(?:event|evenement)`.
 *
 * @return string
 */
function decm_event_page_get_single_event_base_regex() {
	$slugs = decm_event_page_get_single_event_base_slugs();
	$quoted = array_map(
		static function ( $slug ) {
			return preg_quote( $slug, '#' );
		},
		$slugs
	);

	return '(?:' . implode( '|', $quoted ) . ')';
}

/**
 * Parse a single-event / occurrence request URI into slug + optional date.
 *
 * Supports localized bases and language prefixes, e.g.:
 * - /event/my-event/
 * - /event/my-event/2026-08-04/
 * - /nl/evenement/maandelijkse-borrel/2026-08-06/
 *
 * @param string $request_uri Optional. Defaults to current REQUEST_URI.
 * @return array{slug:string,date:string} Empty strings when not matched.
 */
function decm_event_page_parse_occurrence_request( $request_uri = '' ) {
	if ( '' === $request_uri ) {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	}

	$result = array(
		'slug' => '',
		'date' => '',
	);

	$base = decm_event_page_get_single_event_base_regex();

	if ( preg_match( '#/' . $base . '/([^/]+)/(\d{4}-\d{2}-\d{2})(?:/|\?|$)#i', $request_uri, $matches ) ) {
		$result['slug'] = sanitize_title( $matches[1] );
		$result['date'] = sanitize_text_field( $matches[2] );
		return $result;
	}

	if ( preg_match( '#/' . $base . '/([^/]+)/?(?:\?|$)#i', $request_uri, $matches ) ) {
		$result['slug'] = sanitize_title( $matches[1] );
	}

	return $result;
}

/**
 * Normalize an occurrence date value to `Y-m-d H:i:s` string.
 *
 * @param mixed $value Raw occurrence date value.
 * @return string
 */
function decm_event_page_normalize_occurrence_datetime( $value ) {
	if ( $value instanceof DateTimeInterface ) {
		return $value->format( 'Y-m-d H:i:s' );
	}
	if ( is_string( $value ) && '' !== $value ) {
		return $value;
	}
	return '';
}

/**
 * Resolve the WP_Post for a recurring occurrence date URL.
 *
 * Prefers TEC's main-query occurrence post when available, then falls back to
 * slug + date lookup via Custom Tables / tribe_get_events (Theme Builder / i18n).
 *
 * @param string $request_uri Optional. Defaults to current REQUEST_URI.
 * @return WP_Post|null
 */
function decm_event_page_resolve_occurrence_post( $request_uri = '' ) {
	$parsed = decm_event_page_parse_occurrence_request( $request_uri );

	// Prefer TEC query vars when rewrite rules populated them.
	$query_slug = sanitize_title( (string) get_query_var( 'name' ) );
	$query_date = sanitize_text_field( (string) get_query_var( 'eventDate' ) );
	if ( '' === $parsed['slug'] && '' !== $query_slug ) {
		$parsed['slug'] = $query_slug;
	}
	if ( '' === $parsed['date'] && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $query_date ) ) {
		$parsed['date'] = $query_date;
	}

	// Fast path: main query already has the correct tribe_events (occurrence) post.
	$queried = get_queried_object();
	if ( $queried instanceof WP_Post && 'tribe_events' === $queried->post_type ) {
		if ( '' === $parsed['date'] ) {
			return $queried;
		}
		$occ = get_post_meta( $queried->ID, '_tec_occurrence', true );
		if ( is_object( $occ ) && ! empty( $occ->start_date ) ) {
			$occ_start = decm_event_page_normalize_occurrence_datetime( $occ->start_date );
			if ( 0 === strpos( $occ_start, $parsed['date'] ) ) {
				return $queried;
			}
		}
		// Still prefer the queried occurrence post on date URLs — TEC hydrated it for this request.
		if ( is_object( $occ ) && ! empty( $occ->has_recurrence ) ) {
			return $queried;
		}
		// Provisional IDs are occurrence-specific even without a hydrated meta object yet.
		if ( class_exists( '\TEC\Events_Pro\Custom_Tables\V1\Models\Provisional_Post' ) ) {
			try {
				$provisional = tribe( \TEC\Events_Pro\Custom_Tables\V1\Models\Provisional_Post::class );
				if ( is_object( $provisional ) && method_exists( $provisional, 'is_provisional_post_id' )
					&& $provisional->is_provisional_post_id( $queried->ID )
				) {
					return $queried;
				}
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
				// Continue with slug/date lookup.
			}
		}
	}

	if ( '' === $parsed['slug'] ) {
		return null;
	}

	$parent = get_page_by_path( $parsed['slug'], OBJECT, 'tribe_events' );
	if ( ! ( $parent instanceof WP_Post ) && function_exists( 'tribe_get_events' ) ) {
		$found = tribe_get_events(
			array(
				'name'           => $parsed['slug'],
				'posts_per_page' => 1,
				'eventDisplay'   => 'custom',
			)
		);
		if ( ! empty( $found[0] ) && $found[0] instanceof WP_Post ) {
			$parent = $found[0];
		}
	}

	if ( ! ( $parent instanceof WP_Post ) ) {
		return null;
	}

	$parent_id = (int) $parent->ID;
	if ( class_exists( '\TEC\Events\Custom_Tables\V1\Models\Occurrence' ) ) {
		$parent_id = (int) \TEC\Events\Custom_Tables\V1\Models\Occurrence::normalize_id( $parent_id );
	}

	// Non-date single event URL: return the parent/real post.
	if ( '' === $parsed['date'] ) {
		$post = get_post( $parent_id );
		return ( $post instanceof WP_Post ) ? $post : $parent;
	}

	$range_start = gmdate( 'Y-m-d H:i:s', strtotime( $parsed['date'] . ' 00:00:00' ) - DAY_IN_SECONDS );
	$range_end   = gmdate( 'Y-m-d H:i:s', strtotime( $parsed['date'] . ' 23:59:59' ) + DAY_IN_SECONDS );

	if ( class_exists( '\TEC\Events\Custom_Tables\V1\Models\Occurrence' ) ) {
		try {
			$candidates = \TEC\Events\Custom_Tables\V1\Models\Occurrence::where( 'post_id', $parent_id )
				->where( 'start_date', '>=', $range_start )
				->where( 'start_date', '<=', $range_end )
				->order_by( 'start_date', 'ASC' )
				->get();

			// `all()` yields a Generator; `get()` returns Model[]. Normalize either shape.
			if ( $candidates instanceof \Traversable ) {
				$candidates = iterator_to_array( $candidates, false );
			} elseif ( ! is_array( $candidates ) ) {
				$candidates = array();
			}

			$occurrence       = null;
			$first_candidate  = null;
			foreach ( $candidates as $candidate ) {
				if ( ! is_object( $candidate ) ) {
					continue;
				}
				if ( null === $first_candidate ) {
					$first_candidate = $candidate;
				}
				$start_local = decm_event_page_normalize_occurrence_datetime( $candidate->start_date ?? '' );
				$start_utc   = decm_event_page_normalize_occurrence_datetime( $candidate->start_date_utc ?? '' );
				if ( 0 === strpos( $start_local, $parsed['date'] ) || 0 === strpos( $start_utc, $parsed['date'] ) ) {
					$occurrence = $candidate;
					break;
				}
			}
			// If no exact day match, use the closest candidate in the buffered window.
			if ( ! $occurrence && $first_candidate ) {
				$occurrence = $first_candidate;
			}

			if ( $occurrence ) {
				$occurrence_post_id = ! empty( $occurrence->provisional_id )
					? (int) $occurrence->provisional_id
					: (int) $occurrence->post_id;
				$occurrence_post = get_post( $occurrence_post_id );
				if ( $occurrence_post instanceof WP_Post ) {
					return $occurrence_post;
				}
			}
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Fall through to tribe_get_events lookup.
		}
	}

	if ( function_exists( 'tribe_get_events' ) ) {
		$day_events = tribe_get_events(
			array(
				'start_date'                  => $range_start,
				'end_date'                    => $range_end,
				'posts_per_page'              => 100,
				'eventDisplay'                => 'custom',
				'hide_subsequent_recurrences' => false,
			)
		);

		foreach ( (array) $day_events as $day_event ) {
			if ( ! ( $day_event instanceof WP_Post ) ) {
				continue;
			}
			$candidate_id = (int) $day_event->ID;
			if ( class_exists( '\TEC\Events\Custom_Tables\V1\Models\Occurrence' ) ) {
				$candidate_id = (int) \TEC\Events\Custom_Tables\V1\Models\Occurrence::normalize_id( $candidate_id );
			}
			if ( $candidate_id === $parent_id ) {
				$occ_start = tribe_get_start_date( $day_event->ID, false, 'Y-m-d' );
				if ( $occ_start === $parsed['date'] || '' === $occ_start ) {
					return $day_event;
				}
			}
		}

		// Second pass: return first matching parent occurrence in the window.
		foreach ( (array) $day_events as $day_event ) {
			if ( ! ( $day_event instanceof WP_Post ) ) {
				continue;
			}
			$candidate_id = (int) $day_event->ID;
			if ( class_exists( '\TEC\Events\Custom_Tables\V1\Models\Occurrence' ) ) {
				$candidate_id = (int) \TEC\Events\Custom_Tables\V1\Models\Occurrence::normalize_id( $candidate_id );
			}
			if ( $candidate_id === $parent_id ) {
				return $day_event;
			}
		}
	}

	return get_post( $parent_id ) instanceof WP_Post ? get_post( $parent_id ) : $parent;
}

/**
 * Whether the request URI is a recurring occurrence date URL.
 *
 * Matches localized TEC single-event bases and optional language prefixes, e.g.:
 * - /event/my-event/2026-08-04/
 * - /nl/evenement/maandelijkse-borrel/2026-08-06/
 *
 * @param string $request_uri Optional. Defaults to current REQUEST_URI.
 * @return bool
 */
function decm_event_page_is_recurring_occurrence_request( $request_uri = '' ) {
	$parsed = decm_event_page_parse_occurrence_request( $request_uri );
	return ( '' !== $parsed['slug'] && '' !== $parsed['date'] );
}

/**
 * Whether the request URI is an Event Tickets (or similar) sub-route under a single event URL.
 *
 * Examples: /event/my-event/tickets/, /nl/evenement/my-event/checkout/
 *
 * @param string $request_uri Optional. Defaults to current REQUEST_URI.
 * @return bool
 */
function decm_event_page_is_event_sub_route_request( $request_uri = '' ) {
	if ( '' === $request_uri ) {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	}

	$base = decm_event_page_get_single_event_base_regex();

	return (bool) preg_match( '#/' . $base . '/[^/]+/(?:\d{4}-\d{2}-\d{2}/)?(tickets|checkout|rsvp|order|attendees)(/|\?|$)#i', $request_uri );
}

/**
 * Whether the current request is the Event Tickets management view.
 *
 * @return bool
 */
function decm_event_page_is_tickets_view() {
	if ( decm_event_page_is_event_sub_route_request() ) {
		return true;
	}

	return 'tickets' === get_query_var( 'eventDisplay', false );
}

/**
 * Prevent Divi from dumping debug output when post content is an array on tickets pages.
 *
 * Divi's et_fb_process_shortcode() prints a backtrace and exits when $content is an array,
 * which breaks output buffering and blocks Event Tickets POST redirects after "Update RSVP".
 *
 * @param mixed $content Post content or layout data.
 * @return mixed
 */
function decm_normalize_divi_content_on_tickets_view( $content ) {
	if ( ! is_array( $content ) || ! decm_event_page_is_tickets_view() ) {
		return $content;
	}

	return '';
}

/**
 * Ensure my-tickets title template has ticket_type (orders-rsvp omits it).
 *
 * @param array<string,mixed> $context Template context.
 * @param string              $file    Template file path.
 * @param string|array        $name    Template name.
 * @param Tribe__Template     $template Template instance.
 * @return array<string,mixed>
 */
function decm_event_tickets_template_context( $context, $file, $name, $template ) {
	unset( $template );

	if ( false === strpos( $file, 'my-tickets' ) || false === strpos( $file, 'title.php' ) ) {
		return $context;
	}

	if ( empty( $context['ticket_type'] ) ) {
		$context['ticket_type'] = 'rsvp';
	}

	return $context;
}

/**
 * Capture output from TEC's tribe_events_single_event_after_the_meta hook.
 *
 * Event Tickets uses this hook for the "View RSVPs" link and the RSVP/ticket forms
 * on single event pages (see the-events-calendar/src/views/single-event.php).
 * Pee-Aye Event Page layouts must call it because they replace the default TEC template.
 *
 * @return string Buffered HTML from hooked callbacks, or empty string.
 */
function decm_event_page_render_tribe_after_meta_hooks() {
	static $rendered = false;

	if ( $rendered || decm_event_page_is_tickets_view() ) {
		return '';
	}

	if ( ! class_exists( 'Tribe__Tickets__Main' ) ) {
		return '';
	}

	/**
	 * Allow disabling TEC after-meta ticket output on Pee-Aye event pages.
	 *
	 * @param bool $should_render Whether to render hooked ticket/RSVP markup.
	 */
	if ( ! apply_filters( 'decm_event_page_render_tribe_after_meta_hooks', true ) ) {
		return '';
	}

	$rendered = true;

	ob_start();
	do_action( 'tribe_events_single_event_after_the_meta' );
	$html = ob_get_clean();

	if ( '' === $html ) {
		return '';
	}

	return '<div class="tribe-events-after-meta-tickets decm-tec-after-meta-hooks">' . $html . '</div>';
}

/**
 * Resolve the tribe_events post ID for Event Tickets sub-routes (/event/{slug}/tickets/).
 *
 * Divi Theme Builder can set the main query queried object to a layout template instead of
 * the event, which breaks orders.php (get_queried_object_id) while orders-rsvp may still use
 * get_the_ID() from a different global post — causing missing attendee meta and static RSVP UI.
 *
 * @return int Event post ID, or 0 if not found.
 */
function decm_event_page_resolve_tickets_event_id() {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$queried_id  = get_queried_object_id();

	// Prefer TEC's already-resolved main query post (provisional occurrence ID on date URLs).
	if ( $queried_id && 'tribe_events' === get_post_type( $queried_id ) ) {
		return (int) $queried_id;
	}

	// Theme Builder may lose the queried event; resolve from the request URI.
	if ( function_exists( 'decm_event_page_resolve_occurrence_post' ) ) {
		$occurrence_post = decm_event_page_resolve_occurrence_post( $request_uri );
		if ( $occurrence_post instanceof WP_Post ) {
			return (int) $occurrence_post->ID;
		}
	}

	$base = decm_event_page_get_single_event_base_regex();

	if ( ! preg_match( '#/' . $base . '/([^/]+)/(?:(?:\d{4}-\d{2}-\d{2})/)?(?:tickets|checkout|rsvp|order|attendees)#i', $request_uri, $matches ) ) {
		if ( ! preg_match( '#/' . $base . '/([^/]+?)(?:/\d{4}-\d{2}-\d{2})?/?(?:\?|$)#i', $request_uri, $matches ) ) {
			return 0;
		}
	}

	$slug = sanitize_title( $matches[1] );

	$event = get_page_by_path( $slug, OBJECT, 'tribe_events' );
	if ( $event instanceof WP_Post ) {
		return (int) $event->ID;
	}

	if ( function_exists( 'tribe_get_events' ) ) {
		$events = tribe_get_events(
			array(
				'name'           => $slug,
				'posts_per_page' => 1,
				'eventDisplay'   => 'custom',
			)
		);
		if ( ! empty( $events[0]->ID ) ) {
			return (int) $events[0]->ID;
		}
	}

	return 0;
}

/**
 * Active event post context while rendering tickets/orders.php (Divi TB resets global $post).
 *
 * @var array{event_id:int,post:WP_Post}|null
 */
$decm_event_page_tickets_render_context = null;

/**
 * @return array{event_id:int,post:WP_Post}|null
 */
function decm_event_page_get_tickets_render_context() {
	global $decm_event_page_tickets_render_context;
	return $decm_event_page_tickets_render_context;
}

/**
 * Keep global $post on the event during nested Tribe template includes (orders-rsvp uses get_the_ID()).
 *
 * @param string          $file     Template file path.
 * @param string|array    $name     Template name.
 * @param Tribe__Template $template Template instance.
 */
function decm_event_page_sync_tickets_global_post( $file, $name, $template ) {
	unset( $file, $name, $template );

	$context = decm_event_page_get_tickets_render_context();
	if ( empty( $context['post'] ) ) {
		return;
	}

	global $post;
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Temporary $post for Tribe Tickets template includes; restored by caller after render.
	$post = $context['post'];
	setup_postdata( $post );
}

/**
 * Render Event Tickets "My Tickets" / attendee management markup (orders.php).
 *
 * Used on /event/{slug}/tickets/ when the Pee-Aye Event Page module is on the
 * Theme Builder body — TEC normally replaces the_content via intercept_content,
 * but Divi module output bypasses that filter.
 *
 * @return string
 */
function decm_event_page_render_tickets_orders_markup() {
	if ( ! class_exists( 'Tribe__Tickets__Templates' ) ) {
		return '';
	}

	$event_id = decm_event_page_resolve_tickets_event_id();

	if ( ! $event_id ) {
		return '';
	}

	$event_post = get_post( $event_id );
	if ( ! $event_post instanceof WP_Post ) {
		return '';
	}

	if ( function_exists( 'tribe_asset_enqueue_group' ) ) {
		tribe_asset_enqueue_group( 'tribe-tickets-page-assets' );
	}

	global $wp_query, $post, $decm_event_page_tickets_render_context;
	$previous_queried_object    = $wp_query->queried_object ?? null;
	$previous_queried_object_id = $wp_query->queried_object_id;
	$previous_post              = $post;

	$decm_event_page_tickets_render_context = array(
		'event_id' => $event_id,
		'post'     => $event_post,
	);

	$wp_query->queried_object    = $event_post;
	$wp_query->queried_object_id = $event_id;
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Temporary $post so Tribe Tickets orders.php / get_the_ID() resolve to the event; restored below.
	$post = $event_post;
	setup_postdata( $event_post );

	add_action( 'tribe_template_before_include', 'decm_event_page_sync_tickets_global_post', 0, 3 );

	ob_start();
	$file = Tribe__Tickets__Templates::get_template_hierarchy( 'tickets/orders.php' );
	if ( ! empty( $file ) && is_readable( $file ) ) {
		include $file;
	}
	$html = ob_get_clean();

	remove_action( 'tribe_template_before_include', 'decm_event_page_sync_tickets_global_post', 0 );

	wp_reset_postdata();
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore previous $post after temporary Tribe Tickets render context.
	$post                                   = $previous_post;
	$decm_event_page_tickets_render_context = null;
	$wp_query->queried_object                = $previous_queried_object;
	$wp_query->queried_object_id             = $previous_queried_object_id;

	return $html;
}

/**
 * Whether the request targets a single event URL (/event/{slug}/ or localized equivalents).
 *
 * @return bool
 */
function decm_event_page_is_single_event_request() {
    if ( is_singular( 'tribe_events' ) ) {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( decm_event_page_is_event_sub_route_request( $request_uri ) ) {
			return false;
		}
        return true;
    }

    $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

	if ( decm_event_page_is_event_sub_route_request( $request_uri ) ) {
		return false;
	}

	$base = decm_event_page_get_single_event_base_regex();

    return (bool) preg_match( '#/' . $base . '/[^/]+(?:/\d{4}-\d{2}-\d{2})?/?(\?|$)#i', $request_uri );
}

/**
 * Post statuses used when the Event Page module queries events.
 *
 * - List/archive views: published only for guests.
 * - Single event URL: pending/scheduled allowed for client approval links.
 * - Logged-in editors and preview links: all relevant statuses.
 *
 * @return string|string[]
 */
function decm_event_page_query_post_statuses() {
    $preview_statuses = array( 'publish', 'private', 'draft', 'pending', 'future' );
    $guest_event_statuses = array( 'publish', 'pending', 'future' );
    $is_logged_in         = is_user_logged_in();
    $is_preview           = decm_event_page_is_shareable_preview();
    $is_single_event      = decm_event_page_is_single_event_request();

    if ( $is_logged_in || $is_preview ) {
        $result = apply_filters( 'decm_event_page_query_post_statuses', $preview_statuses );
    } elseif ( $is_single_event ) {
        $result = apply_filters( 'decm_event_page_query_post_statuses', $guest_event_statuses );
    } else {
        $result = 'publish';
    }

    return $result;
}

/**
 * Allow logged-out visitors to load single pending/scheduled tribe_events URLs.
 *
 * WordPress core only resolves published posts for guests, which causes 404 on
 * /event/{slug}/ when status is pending or future.
 *
 * @param WP_Query $query The main WP_Query instance.
 */
function decm_event_page_allow_guest_single_event_query( $query ) {
    if ( is_admin() || ! $query->is_main_query() ) {
        return;
    }

    $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

	// Do not alter Event Tickets sub-routes (tickets, checkout, etc.).
	if ( decm_event_page_is_event_sub_route_request( $request_uri ) ) {
		return;
	}

	$event_display = $query->get( 'eventDisplay' );
	if ( is_string( $event_display ) && in_array( $event_display, array( 'tickets', 'checkout', 'order', 'attendees' ), true ) ) {
		return;
	}

	$base                = decm_event_page_get_single_event_base_regex();
    $is_single_event_url = (bool) preg_match( '#/' . $base . '/[^/]+(?:/\d{4}-\d{2}-\d{2})?/?(\?|$)#i', $request_uri );
    $is_preview_request  = decm_event_page_is_shareable_preview();
    $event_slug          = $query->get( 'name' );

    if ( empty( $event_slug ) && preg_match( '#/' . $base . '/([^/]+)(?:/\d{4}-\d{2}-\d{2})?/?(\?|$)#i', $request_uri, $slug_match ) ) {
        $event_slug = $slug_match[1];
        $query->set( 'name', $event_slug );
        $query->set( 'post_type', 'tribe_events' );
    }

    $is_single_event_query = ( 'tribe_events' === $query->get( 'post_type' ) && ! empty( $event_slug ) );

    if ( ! $is_single_event_query && ! $is_single_event_url && ! $is_preview_request ) {
        return;
    }

    if ( is_user_logged_in() ) {
        return;
    }

    $statuses = array( 'publish', 'pending', 'future' );
    if ( $is_preview_request ) {
        $statuses = array( 'publish', 'pending', 'future', 'draft', 'private' );
    }

    $statuses = apply_filters( 'decm_event_page_guest_view_post_statuses', $statuses, $query );
    $query->set( 'post_status', $statuses );
}
add_action( 'pre_get_posts', 'decm_event_page_allow_guest_single_event_query', 5 );

add_filter( 'the_content', 'decm_normalize_divi_content_on_tickets_view', 0 );
add_filter( 'et_builder_render_layout', 'decm_normalize_divi_content_on_tickets_view', 0 );
add_filter( 'tribe_template_context', 'decm_event_tickets_template_context', 10, 4 );

function get_blog_posts_events_page(  $atts = array(), $current_page = array()  ) {
    global $paged, $post, $wp_query, $et_fb_processing_shortcode_object, $et_pb_rendering_column_content;

    /**
     * Check if events calendar plugin method exists
     */


    if ( !function_exists( 'tribe_get_events' ) ) {
        return array();
    }

//	$atts  = array();

      
    global $post;
    $output = '';
  //   if (!  class_exists( 'Tribe__Tickets__Main' ) ) {
  // 	return '\'Event Tickets\' plugin should exist';
  // }
    $atts = shortcode_atts( apply_filters( 'decm_events_atts', array(
        'cat' => $atts['included_categories'],
        'month' => '',
        'limit' => $atts['event_count'],
        'map_height' => $atts['map_height'],
        'map_width' => $atts['map_width'],
        'eventdetails' => 'true',
        'showtime' => 'true',
        'show_timezone' => 'true',
        'show_timezone_abb' => $atts['show_timezone_abb'],
        'website_link'=> $atts['website_link'],
        'organizer_email_linkable'=>$atts['organizer_email_linkable'],
        'custom_website_link_text'=>$atts['custom_website_link_text'],
        'custom_website_link_target'=>$atts['custom_website_link_target'],
        'event_status_notice'=> $atts['event_status_notice'],
        'event_canceled_notice_text' => $atts['event_canceled_notice_text'],
        'event_postponed_notice_text' => $atts['event_postponed_notice_text'],
        'event_virtual_hybrid_notice'=> $atts['event_virtual_hybrid_notice'],
        'virtual_event_notice_text' => $atts['virtual_event_notice_text'],
        'hybrid_event_notice_text' => $atts['hybrid_event_notice_text'],
        'event_status_reason'=>$atts['event_status_reason'],
        'time' => null,
        'show_google_map'=>'true',
        'past' => ($atts['show_past'] === 'on' ? 'yes' : ''),
        'venue' => 'false',
        'enable_venue_link'=>$atts['enable_venue_link'],
        'google_link'=>'false',
        'venue_phone'=>'false',
        'venue_weburl'=>'false',
        'location' => 'true',
        'street' => 'true',
        'locality'=>'true',
        'postal'=>'true',
        'country'=>'true',
        'organizer' => null,
        'show_rsvp_feed_respond' =>$atts['show_rsvp_feed_respond'],
        'show_rsvp_feed_left' =>$atts['show_rsvp_feed_left'],
        'show_ticket_feed_respond' =>$atts['show_ticket_feed_respond'],
        'show_ticket_feed_left' =>$atts['show_ticket_feed_left'],
        'enable_organizer_link'=>$atts['enable_organizer_link'],
        'enable_series_link' => $atts['enable_series_link'],
        'event_series_label' => $atts['event_series_label'],
        'event_series_icon' => $atts['event_series_icon'],
        'event_series_name' => $atts['event_series_name'],
        'custom_series_link_target'=>$atts['custom_series_link_target'],
        'custom_organizer_link_target'=>$atts['custom_organizer_link_target'],
        'custom_venue_link_target'=>$atts['custom_venue_link_target'],
        'custom_tag_link_target'=>$atts['custom_tag_link_target'],
        'organizer_phone'=>'false',
        'organizer_email'=>'false',
        'organizer_weburl'=>'false',
        'price' => null,
        'show_rsvp_feed' => null,
        'weburl' => null,
        'categories' => 'false',
        'enable_category_link'=>$atts['enable_category_link'],
        'enable_location_link'=>$atts['enable_location_link'],
        'custom_location_link_target'=>$atts['custom_location_link_target'],
        'category_link_target' => $atts['category_links_target'],
        'venue_website_link_target' => $atts['venue_website_link_target'],
        'organizer_website_link_target' => $atts['organizer_website_link_target'],
        'enable_organizer_website_linkable' => $atts['enable_organizer_website_linkable'],
        'enable_venue_website_link' => $atts['enable_venue_website_link'],
        'event_tag' =>'false',
        'hide_comma_tag' => $atts['hide_comma_tag'],
        'hide_comma_cat' => $atts['hide_comma_cat'],
        'enable_tag_links' => $atts['enable_tag_links'],
        'schema' => 'true',
        'message' => 'This event has passed.',
        'key' => 'End Date',
        'order' => 'ASC',
        'orderby' => 'startdate',
        'viewall' => 'false',
        'excerpt' => 'false',
        'showdetail' => 'false',
        'thumb' => 'false',
        'organizer_thumb' => 'false',
        'venue_thumb' => 'false',
        'thumbsize' => '',
        'thumbsizeOrg' => '',
        'thumbsizeVenue' => '',
        'thumbwidth' => '800',
        'thumbheight' => '800',
        'contentorder' => apply_filters( 'decm_details_order', ' thumbnail, venue_thumbnail,pass_message,title, title2,description, event_series_name, date, venue, location, google_link,google_link_check, venue_phone, venue_weburl, organizer_thumbnail, organizer, organizer_phone, organizer_email, organizer_weburl, categories, event_tag, price, show_rsvp_feed , show_price_ticket,  excerpt,weburl,additional_fields,checkgooglemaplink,googlemap,dateTimeSeparator,timeRangeSeparator, showdetail, event_status_check', $atts ),
        'event_tax' => '',
        'date_format' => $atts['date_format'],
        'time_format' => $atts['time_format'],
        'layout' => '',
        'columns' => '',
        'button_align' => 'false',
        'image_align' => '',
        'cards_spacing' => '',
        'blog_offset' => '',
        'view_more_text' => 'View More',
        'columns_phone' => '',
        'columns_tablet' => '',
        'included_categories' => '',
        'header_level' => '',
        'show_data_one_line' => '',
        'show_preposition' => '',
        'render_slug' => '',
        'use_current_loop' => 'false',
        'custom_icon' => '',
        //'ajax_load_more_button_icon'=>'',
        //'pagination_type' =>'',
        'align'    => '',
        'show_icon_label'=>'',
        'google_api_key_customize'=>'',
        'add_url'=>'',
         

    ), $atts ), $atts, 'decm-events-atts' );


    // $object = new DECM_EventDisplay;
    // $atts['render_slug'] = $object->module_classname( 'decm_event_display' );
    // Category
    if ( $atts['cat'] ) {
        if ( strpos( $atts['cat'], "," ) !== false ) {
            $atts['cats'] = explode( ",", $atts['cat'] );
            $atts['cats'] = array_map( 'trim', $atts['cats'] );
        } else {
            $atts['cats'] = array( trim( $atts['cat'] ) );
        }

        $atts['event_tax'] = array(
            'relation' => 'OR',
        );

        foreach ( $atts['cats'] as $cat ) {
            $atts['event_tax'][] = array(
                    'taxonomy' => 'tribe_events_cat',
                    'field' => 'term_id',
                    'terms' => $cat,
                );
                
        }
    }

    

    // Past Event
    $meta_date_compare = '>=';
    $meta_date_date = current_time( 'Y-m-d H:i:s' );

    if ( $atts['time'] == 'past' || !empty( $atts['past'] ) ) {
        $meta_date_compare = '<';
        $atts['order'] = 'ASC';
        $atts['key'] = 'meta_value';
        $atts['orderby'] = '_EventEndDate';
        
    }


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

    // Date
    $atts['meta_date'] = array(
        array(
            'key' => $atts['key'],
            'value' => $meta_date_date,
            'compare' => $meta_date_compare,
            'type' => 'DATETIME'
        )
    );
    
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
        //$atts['past']='';
        if($atts['past']=='yes'){
            $atts['order']="DESC";
        }
        else{
            $atts['order']='ASC';
        }

    $atts = apply_filters( 'decm_event_calender_atts', $atts, $meta_date_date, $meta_date_compare );
    

    

    $post_type = get_post_type( $current_page['id'] );
    
    $args = apply_filters( 'decm_fetch_events_atts', array(
        'post_status' => decm_event_page_query_post_statuses(),
        'posts_per_page' => $atts['limit'],
        'tax_query'=> $atts['event_tax'],//phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
       
         'order' => $atts['order'],
        'offset' => $atts['blog_offset'],
        'included_categories' =>  $atts['included_categories'],
        'meta_query' => apply_filters( 'dec_get_meta_query', array( $atts['meta_date'] ), $atts, $meta_date_date, $meta_date_compare ),//phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

    ), $atts, $meta_date_date, $meta_date_compare );
    //et_body_layout
    if($atts['use_current_loop'] == "false"){
    if($post_type == 'tribe_events')
    {
        $args['ID'] = $current_page['id'];
        // A specific event ID must not be collapsed to the first Series event.
        $args['hide_subsequent_recurrences'] = false;
    }
}
    $event_posts = tribe_get_events( $args );
    $virtual_event_object = '';
    if (isset($first_event_post->ID)) {
      $virtual_event_object = tribe_get_event($first_event_post->ID) ? tribe_get_event($first_event_post->ID) : '';
  } else {
      $virtual_event_object = '';
  }
  //   $virtual_event_object =	tribe_get_event($event_posts->ID) ? tribe_get_event($event_posts->ID) : '' ;
    $event_posts = apply_filters( 'decm_events_posts_fetch', $event_posts, $atts );
    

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
            
            $atts['posts'][$index]['featured_class'] =$featured_class;
            if ( is_array( $category_list ) ) {
                foreach ( (array) $category_list as $category ) {
                    $category_slugs[] = ' ' . $category->slug . '_ecs_category';
                    /**
                     * Show Categories of every events
                     *
                     * @author bojana
                     */
                    $category_names[] = $atts['enable_category_link']=="on"?'<a href="'.get_category_link( $category->term_id ).'" target="'.$atts['category_link_target'].'">'.$category->name.'</a>':$category->name;
                    
                }
            }


                /**
           * Show Tags of every events
           *
           * @author bojana
           */
          //echo "<pre>";
          //print_r($category_list);
          $tag_names = array();
          $tag_slugs = array();
          $tag_list =  get_the_terms( $event_post, 'post_tag' );
      //	$featured_class = ( get_post_meta( $event_post->ID , '_tribe_featured', true ) ? ' ecs-featured-event ' : '' );
          //print_r($featured_class);
          if ( is_array( $tag_list ) ) {
              foreach ( (array) $tag_list as $tag ) {
                  $tag_slugs[] = ' ' . $tag->slug . '_ecs_tag';
                  $tag_enable_link = $atts['enable_tag_links'] == 'on' ? '<a href="'.get_term_link( $tag->term_id ).'" target="'.esc_attr($atts['custom_tag_link_target']).'" >'.esc_attr($tag->name).'</a>' : '<span>'.esc_attr($tag->name).'</span>';
                  $tag_names[] = '<span class= "decm_tag ecs_tag_'.esc_attr($tag->slug).'" >'.$tag_enable_link.'</span>';
              }
          }
            $get_end_time_offset=Tribe__Events__Timezones::event_end_timestamp( $event_post->ID);

            $get_current_time_offset=strtotime( gmdate('Y-m-d H:i:s')) + get_option( 'gmt_offset' ) * 3600 ;
           
            $custom_website_link_text=($atts['website_link']=='custom_text'&& $atts['custom_website_link_text']=="") || $atts['website_link']=='default_text'?__("View Events Website",'decm-divi-event-calendar-module'):$atts['custom_website_link_text'];


            foreach ( apply_filters( 'decm_events_contentorder', $atts['contentorder'], $atts, $event_post ) as $contentorder ) {
                switch ( trim( $contentorder ) ) {
                  case'pass_message':
                      // if($get_end_time_offset < $get_current_time_offset) {
                          $atts['posts'][$index]['pass_message'] =$atts['message'];
                      //}
                      break;  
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

                      case 'show_rsvp_feed':
                      if (is_plugin_active('event-tickets/event-tickets.php')) {
                          $event_link = tribe_get_event_link($event_post->ID);
                          $rsvp_data = Tribe__Tickets__Tickets::get_ticket_counts($event_post->ID);
                  
                          if (isset($rsvp_data['rsvp'])) { // Check if 'rsvp' key exists
                              $available_rsvp = $rsvp_data['rsvp']['stock'];
                              $unlimited_rsvp = $rsvp_data['rsvp']['unlimited'];
                  
                              $rsvp__label = '';
                              if ($rsvp_data['rsvp']['count'] > 0) {
                                  if ($available_rsvp == 0) {
                                      $rsvp__label = "Currently Full";
                                  } elseif ($available_rsvp == -1 && $unlimited_rsvp != null) {
                                      $rsvp__label = " - Unlimited";
                                  } else {

                                      if($available_rsvp > 1 ){
                                          $Place_left  =	__('Places Left', 'decm-divi-event-calendar-module');
                                       }else{
                                           $Place_left  =	__('Place Left', 'decm-divi-event-calendar-module');
                                       }
                                           
                                       $spaceRespond = $atts['show_rsvp_feed_respond'] == 'on' && $atts['show_rsvp_feed_left'] == 'on' ? ' - ' : ' ';
                                       $rsvp__label = esc_html($spaceRespond) . esc_html($available_rsvp) . ' ' . esc_html($Place_left);
                                  }
                  
                                  $atts['posts'][$index]['show_rsvp_feed'] = '<span class="decm_price">' . 
                                  (
                                      $available_rsvp != 0 && $atts['show_rsvp_feed_respond'] == 'on'
                                          ? '<span class="decm_price"><a class="show_rsvp_feed_custom" href="' . $event_link . '">'.' '. __('Respond Now', 'decm-divi-event-calendar-module') . '</a></span>'
                                          : '').(
                                      !empty($rsvp__label) && $atts['show_rsvp_feed_left'] == 'on'
                                          ? '<span class="ticket-label">' . $rsvp__label . '</span>'
                                          : ''
                                  );
                              }
                          } else {
                              // Handle the case where 'rsvp' key does not exist, if necessary
                              $atts['posts'][$index]['show_rsvp_feed'] = ''; // Or some default value
                          }
                      }
                      break;
                    case 'show_price_ticket':
                      //   $atts['posts'][$index]['price']= " ".tribe_get_cost($event_post->ID, true );
                      if (is_plugin_active('event-tickets/event-tickets.php')) {
                          $Tickets_data = Tribe__Tickets__Tickets::get_ticket_counts($event_post->ID);
                  
                          if($Tickets_data['tickets']['available'] > 0){
                              if (isset($Tickets_data['tickets'])) {
                                  $available_tickets = $Tickets_data['tickets']['available'];
                                  $ticket__label = '';
                                  $event__price = '';
                                  $isPrice__free = tribe_get_cost($event_post->ID, true);
                                  $raw__price = explode('–', $isPrice__free);
                                  $priceArray = array_map('trim', $raw__price);
                                  $is__price_exists = array_key_exists(1, $priceArray);
                      
                                  $is__price__onFirstIndex = array_key_exists(0, $priceArray);
          
                                      if ($is__price_exists) {
                                      $event__price = $priceArray[1];
                                      
                                  }elseif($is__price__onFirstIndex){
                                      $event__price = $priceArray[0];
                                      if($event__price === 'Free'){
                                          $event__price =__('Free', 'decm-divi-event-calendar-module');
                                      }


                                      
                                  }else {
                                      // $event__price = "Free";
                                      $event__price =  __('Free', 'decm-divi-event-calendar-module');
                                      
                                  }
                                  if ($Tickets_data['tickets']['count'] > 0) {


                                      if ($available_tickets == 0) {
                                          $ticket__label =  __('Sold Out', 'decm-divi-event-calendar-module');                            
                                      }else{
                                          if($available_tickets == -1) {
                                              $Place_left =  __('Unlimited', 'decm-divi-event-calendar-module');                                
                                          }elseif($available_tickets > 1 ){
                                              $Place_left  =	$available_tickets.' '.__('Places Left', 'decm-divi-event-calendar-module');
                                           }else{
                                               $Place_left  =	$available_tickets.' '.__('Place Left', 'decm-divi-event-calendar-module');
                                           }
                                          
                                           $Purchase_Now = $atts['show_ticket_feed_respond'] == 'on' ? '<a href="' . $event_link . '" class="price_link_ticket price_link_custom__a" >'.' '.__('Purchase Now', 'decm-divi-event-calendar-module').'</a> '  : '';
                                           $spaceRespond = $atts['show_ticket_feed_respond'] == 'on' && $atts['show_ticket_feed_left'] == 'on' ? ' - ' : ' ';	
                                           $show_ticket_feed_left = $atts['show_ticket_feed_left'] == 'on'  ? esc_html($Place_left) :'';
                                           $ticket__label = $Purchase_Now.esc_html($spaceRespond) . ' ' . esc_html($show_ticket_feed_left);
                                      }
                                  }
                              }else {
                                  // If 'tickets' key does not exist, set default values
                                  // $event__price = "Free"; // Assume free if no ticket data
                                  $event__price =  __('Free', 'decm-divi-event-calendar-module');
                                  $ticket__label = ''; // No additional label
                              }
                              $atts['posts'][$index]['show_price_ticket'] = '<span class="decm_price Tciket_Custom__a">' . " " . $event__price . $ticket__label . '</span>';
                          }else{
                              $atts['posts'][$index]['show_price_ticket'] = '';
                          }	
                      }		
                    break;

                    case 'price':
                      $atts['posts'][$index]['price']= " ".tribe_get_cost($event_post->ID, true );
                  break;

                    case 'weburl':
                        
                        $atts['posts'][$index]['weburl' ]=($atts['website_link']=='custom_text' || $atts['website_link']=='default_text') ?'<a href="'.tribe_get_event_meta($event_post->ID, '_EventURL', true ).'" target="'.$atts['custom_website_link_target'].'">'.$custom_website_link_text.'</a>':tribe_get_event_website_link($event_post);
                    break;

                  //   case 'organizer':

                  // 	$organizers = tribe_get_organizer_ids($event_post->ID );
                  //         $orgName = array();
                  // 		foreach ($organizers as $key => $organizerId) {
                  // 			$orgName[$key] =$atts['enable_organizer_link']=="on"? tribe_get_organizer_link($organizerId):tribe_get_organizer($organizerId);
                  // 	}

                  // //	$orgNames	= implode(', ', $orgName);

                  // 	$atts['posts'][$index]['organizer'] ='<span class="decm_organizer">'. $orgName.'</span>';
                  // 		//$event_output.='</div>';
                  // 	break;
                  
                      case 'organizer':
                          $organizers = tribe_get_organizer_ids( $event_post->ID );
                          $orgName = array();
                          foreach ( $organizers as $key => $organizerId ) {
                              $link_organizer = preg_match_all( '/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_organizer_link( $organizerId ), $result_organizer );
                              $result_organizer = isset( $result_organizer['href'][0] ) ? sanitize_text_field( wp_unslash( $result_organizer['href'][0] ) ) : '';
                              $orgName[ $key ] = ( 'on' === $atts['enable_organizer_link'] )
                                  ? '<a href="' . esc_url( $result_organizer ) . '" target="' . esc_attr( $atts['custom_organizer_link_target'] ) . '">' . esc_html( tribe_get_organizer( $organizerId ) ) . '</a>'
                                  : esc_html( tribe_get_organizer( $organizerId ) );
                          }
                          $atts['posts'][$index]['organizer'] = $orgName;
                          break;

                        case 'organizer_phone':
                            $organizer_phones = array();
                            foreach ( tribe_get_organizer_ids( $event_post->ID ) as $organizer_id ) {
                                $organizer_phones[] = tribe_get_organizer_phone( $organizer_id );
                            }
                            $atts['posts'][$index]['organizer_phone'] = $organizer_phones;
                        break;
                    case 'organizer_weburl':
                            $organizer_weburls = array();
                            foreach ( tribe_get_organizer_ids( $event_post->ID ) as $organizer_id ) {
                                $website_url = function_exists( 'tribe_get_organizer_website_url' ) ? tribe_get_organizer_website_url( $organizer_id ) : '';
                                if ( empty( $website_url ) ) {
                                    $organizer_weburls[] = '';
                                    continue;
                                }
                                $organizer_weburls[] = ( 'on' === $atts['enable_organizer_website_linkable'] )
                                    ? '<a href="' . esc_url( $website_url ) . '" target="' . esc_attr( $atts['organizer_website_link_target'] ) . '">' . esc_html__( 'View Organizer Website', 'decm-divi-event-calendar-module' ) . '</a>'
                                    : '<span>' . esc_html__( 'View Organizer Website', 'decm-divi-event-calendar-module' ) . '</span>';
                            }
                            $atts['posts'][$index]['organizer_weburl'] = $organizer_weburls;
                        break;
                    case 'organizer_email':
                            $organizer_emails = array();
                            foreach ( tribe_get_organizer_ids( $event_post->ID ) as $organizer_id ) {
                                $email_raw = tribe_get_organizer_email( $organizer_id, false );
                                if ( empty( $email_raw ) ) {
                                    $organizer_emails[] = '';
                                    continue;
                                }
                                $email_display = tribe_get_organizer_email( $organizer_id );
                                $organizer_emails[] = ( 'on' === $atts['organizer_email_linkable'] )
                                    ? '<a href="mailto:' . esc_attr( $email_raw ) . '">' . esc_html( $email_display ) . '</a>'
                                    : esc_html( $email_display );
                            }
                            $atts['posts'][$index]['organizer_email'] = $organizer_emails;
                        break;
                    case 'event_tag':
                      $excerptLength='';
                      $tags = $atts['hide_comma_tag'] == 'off' ? implode(", ", $tag_names): implode(" ", $tag_names);
                          $atts['posts'][$index]['event_tag'] = apply_filters( 'decm_events_tag_start', '<span class="ecs-tag">', $atts, $event_post ) .
                          apply_filters( 'decm_events_tags', et_core_esc_wp( $tags ), 
                          $atts, $event_post, $excerptLength ) .
                          apply_filters( 'decm_events_tags_end', '</span>', $atts, $event_post );
                        //    $sep =  $atts['hide_comma_tag'] == "off" ? ', ': ' ';
                          //  $atts['posts'][$index]['event_tag'] =" ".get_the_term_list( $event_post->ID, 'post_tag',$before = '', $sep, $after = '' );
                
                        break;	  
                            
                    case 'thumbnail':
                        $thumbWidth = is_numeric($atts['thumbwidth']) ? $atts['thumbwidth'] : substr($atts['thumbwidth'],0,strlen($atts['thumbwidth']) - 2);
                        $thumbHeight = is_numeric($atts['thumbheight']) ? $atts['thumbheight'] : '';

                        $atts['posts'][$index]['thumb'] = get_the_post_thumbnail_url($event_post->ID,array( 800, $thumbHeight ));
                        break;

                     case 'organizer_thumbnail':
                          $thumbWidth = is_numeric($atts['thumbwidth']) ? $atts['thumbwidth'] : substr($atts['thumbwidth'],0,strlen($atts['thumbwidth']) - 2);
                          $thumbHeight = is_numeric($atts['thumbheight']) ? $atts['thumbheight'] : '';
                          $organizer_thumbs = array();
                          foreach ( tribe_get_organizer_ids( $event_post->ID ) as $organizer_id ) {
                              $organizer_thumbs[] = get_the_post_thumbnail_url( $organizer_id, array( 400, $thumbHeight ) );
                          }
                          $atts['posts'][$index]['organizer_thumb'] = $organizer_thumbs;
                          break;
                      case 'venue_thumbnail':
                          $thumbWidth = is_numeric($atts['thumbwidth']) ? $atts['thumbwidth'] : substr($atts['thumbwidth'],0,strlen($atts['thumbwidth']) - 2);
                          $thumbHeight = is_numeric($atts['thumbheight']) ? $atts['thumbheight'] : '';
                          $ven_id = tribe_get_venue_id($event_post->ID);

                          $atts['posts'][$index]['venue_thumb'] = get_the_post_thumbnail_url($ven_id,array( 400, $thumbHeight ));
                          break;

                    case 'excerpt':
                            $excerptLength = is_numeric( $atts['excerpt'] ) ? intval( $atts['excerpt'] ) : 270;
                            $atts['posts'][$index]['excerpt'] = get_excerpt($event_post->ID, $excerptLength ); 
                        break;



                    case 'date':
                        $atts['posts'][$index]['date'] = apply_filters( 'decm_events_date_tag_start', '<span class="duration time">', $atts, $event_post ) .apply_filters( 'decm_events_list_details', tribe_events_event_schedule_details($event_post->ID), $atts, $event_post ) .apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
                            $Sdate = '';
                            $Edate = '';
                            $STime = '';
                            $ETime = '';
                            $set_timezone='';
                            $set_timezone = $atts['show_timezone_abb'] == 'off'?" ".Tribe__Events__Timezones::get_event_timezone_string($event_post->ID ):" ".Tribe__Events__Timezones::get_event_timezone_abbr($event_post->ID );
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
                            
                            $atts['posts'][$index]['date'] =  $Sdate.' @ '.$STime.'~*~'.$Edate.' @ '.$ETime.'~*~'.$set_timezone;
              
                    break;

                    case 'venue':
                        if ( function_exists( 'tribe_has_venue' ) && tribe_has_venue( $event_post->ID ) ) {
                            $link_venue = preg_match_all( '/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_venue_link( $event_post->ID ) ? tribe_get_venue_link( $event_post->ID ) : '', $result_venue );
                            $result_venue = isset( $result_venue['href'][0] ) ? sanitize_text_field( wp_unslash( $result_venue['href'][0] ) ) : '';
                            $venue_name = tribe_get_venue( $event_post->ID );
                            $atts['posts'][$index]['venue'] = ( 'on' === $atts['enable_venue_link'] )
                                ? '<a href="' . esc_url( $result_venue ) . '" target="' . esc_attr( $atts['custom_venue_link_target'] ) . '">' . esc_html( $venue_name ) . '</a>'
                                : $venue_name;
                        }
                        break;
                    case 'venue_phone':
                       
                        $atts['posts'][$index]['venue_phone'] =" ".tribe_get_phone($event_post->ID);
                      
                        break;
                        case 'venue_weburl':
 
                            $link_venue_website = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_venue_website_link($event_post->ID), $result_venue_website);
                             $result_venue_website =  isset($result_venue_website['href'][0]) ? sanitize_text_field( wp_unslash($result_venue_website['href'][0]) ) : sanitize_text_field( wp_unslash("") );
                             $enable_venue_web_link = $atts['enable_venue_website_link']=="on"?'<a href="'.$result_venue_website.'" target="'.$atts['venue_website_link_target'].'">'.__('View Venue Website','decm-divi-event-calendar-module').'</a>':'<a>'.__('View Venue Website','decm-divi-event-calendar-module').'</span>';
                          
                               $atts['posts'][$index]['venue_weburl'] =" ".$enable_venue_web_link;
                          
                           break;
                      case 'google_link':
                        
                        $atts['posts'][$index]['google_link'] =" ".tribe_get_map_link_html( $event_post->ID,$atts['map_width'],$atts['map_height']);
                      
                        break;
                        case 'google_link_check':
                        
                          $atts['posts'][$index]['google_link_check'] = get_post_meta( $event_post->ID, '_EventShowMapLink', true );
                        
                          break;
                       
                    /**
                     * Show location of venue
                     *
                     * @author bojana
                     *
                     */
                    case 'location':
                        if ( function_exists( 'tribe_get_full_address' ) and tribe_get_full_address($event_post->ID)) {
                          $atts['posts'][$index]['location'] = $atts['enable_location_link']=="on"? '<a href="#" target="'.$atts['custom_location_link_target'].'">'.tribe_get_address($event_post->ID).','.tribe_get_city($event_post->ID).','.tribe_get_zip($event_post->ID).','.tribe_get_country($event_post->ID).'</a>' : tribe_get_address($event_post->ID).','.tribe_get_city($event_post->ID).','.tribe_get_zip($event_post->ID).','.tribe_get_country($event_post->ID);
                          $location_province = decm_get_event_location_province( $event_post->ID );
                          if ( $location_province !== '' ) {
                              $atts['posts'][$index]['location_province'] = $location_province;
                          }
                        }
                        break;
                  case 'location_province':
                          if ( function_exists( 'tribe_get_full_address' ) and  (tribe_get_address($event_post->ID) != "" || tribe_get_city($event_post->ID) != "" || tribe_get_zip($event_post->ID) != "" || tribe_get_country($event_post->ID) != "" || tribe_get_province($event_post->ID)!="") ) {
                              $location_province = decm_get_event_location_province( $event_post->ID );
                              if ( $location_province !== '' ) {
                                  $atts['posts'][$index]['location_province'] = $location_province;
                              }
                          }
                          break;
                    /**
                     * Show categories of every events
                     *
                     * @author bojana
                     */
                    case 'categories':
                        $excerptLength='';
                        $categories = $atts['hide_comma_cat'] == 'off' ? implode(", ", $category_names): implode(" ", $category_names);
                            $atts['posts'][$index]['categories'] = apply_filters( 'decm_events_categories_tag_start', '<span class="ecs-categories ecs-categories_tag">', $atts, $event_post ) .
                            apply_filters( 'decm_events_categories', et_core_esc_wp( $categories ), 
                            $atts, $event_post, $excerptLength ) .
                            apply_filters( 'decm_events_categories_tag_end', '</span>', $atts, $event_post );
                        break;
                    /**
                     * Show more in detail of every events
                     *
                     * @author bojana
                     */
                      case 'checkgooglemaplink':
                          $atts['posts'][$index]['checkgooglemaplink']=get_post_meta( $event_post->ID, '_EventShowMap', true );
                          break;

                    case 'googlemap':
                      $atts['posts'][$index]['googlemap']=get_post_meta( $event_post->ID, '_EventShowMap', true )=="1"? str_replace(' ','+',tribe_get_address( $event_post->ID)).'+'.str_replace(' ','+',tribe_get_city($event_post->ID)).'+'.str_replace(' ','+',tribe_get_region($event_post->ID)).'+'.str_replace(' ','+',tribe_get_zip($event_post->ID)):"";
                      //$atts['posts'][$index]['googlemap'] =tribe_get_embedded_map($event_post->ID); 
                      //$atts['posts'][$index]['googlemap'] ='<iframe width="100%" height="350px" frameborder="0" style="border:0" src="https://www.google.com/maps/embed/v1/place?key='.$atts['google_api_key_customize'].'&q=Johar+town+lahore+punjab+5200+" allowfullscreen="">
                      //	</iframe>'; 		
                  break; 
                  case 'dateTimeSeparator':
                      $atts['posts'][$index]['dateTimeSeparator'] =tribe_get_option( 'dateTimeSeparator', ' @ ' );		
                  break; 
                  case 'timeRangeSeparator':
                      $atts['posts'][$index]['timeRangeSeparator'] =tribe_get_option( 'timeRangeSeparator', ' - ' );		
                  break; 
                  case 'description':
                      $atts['posts'][$index]['description'] = function_exists( 'decm_event_page_get_post_description' )
                          ? decm_event_page_get_post_description( $event_post->ID )
                          : ( function_exists( 'decm_get_event_post_description' )
                              ? decm_get_event_post_description( $event_post->ID )
                              : get_post_field( 'post_content', $event_post->ID ) );
                  break;  
                  case 'date_thumb':
                            $atts['posts'][$index]['date_thumb']['M'] =tribe_get_start_date( null, false, 'M' ); 
                            $atts['posts'][$index]['date_thumb']['J'] =tribe_get_start_date( null, false, 'j' ); 
                            
                        break;
                  case 'event_series_name':
                      $series_post = function_exists( 'decm_get_event_series_post' ) ? decm_get_event_series_post( $event_post ) : null;
                      if ( $series_post instanceof WP_Post && in_array( $atts['event_series_name'], array( 'on', 'true' ), true ) && ! empty( $series_post->post_title ) ) {
                          $series_title = esc_html( $series_post->post_title );
                          $enable_series_link = ( $atts['enable_series_link'] === 'on' || $atts['enable_series_link'] === 'true' )
                              ? '<a href="'.esc_url( get_permalink( $series_post ) ).'" class="diec-events-series-relationship-single-marker__title tribe-common-cta--alt" target="'.esc_attr( $atts['custom_series_link_target'] ).'"><span class="diec_series_marker__title">'.$series_title.'</span></a>'
                              : '<span class="diec_series_marker__title">'.$series_title.'</span>';
                          $atts['posts'][$index]['event_series_name'] = $enable_series_link;
                      } else {
                          $atts['posts'][$index]['event_series_name'] = '';
                      }
                      break;
                        case 'event_status_check':
                          $virtual_notice_label = ! empty( $atts['virtual_event_notice_text'] ) ? $atts['virtual_event_notice_text'] : __( 'Virtual Event', 'decm-divi-event-calendar-module' );
                          $hybrid_notice_label  = ! empty( $atts['hybrid_event_notice_text'] ) ? $atts['hybrid_event_notice_text'] : __( 'Hybrid Event', 'decm-divi-event-calendar-module' );
                          $event_virtual=tribe_get_event_meta($event_post->ID,'_tribe_virtual_events_type',true)=="virtual"?'
                          <svg class="tribe-common-c-svgicon tribe-common-c-svgicon--virtual tribe-events-virtual-virtual-event__icon-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 26 16" style="font-size: 5px !important;margin: 0px !important;width: 24px;height: 12px;/* display: flex; */">
                          <g fill-rule="evenodd" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" transform="translate(1 1)">
                          <path d="M18 10.7333333c2.16-2.09999997 2.16-5.44444441 0-7.46666663M21.12 13.7666667c3.84-3.7333334 3.84-9.80000003 0-13.53333337M6 10.7333333C3.84 8.63333333 3.84 5.28888889 6 3.26666667M2.88 13.7666667C-.96 10.0333333-.96 3.96666667 2.88.23333333" class="tribe-common-c-svgicon__svg-stroke"></path><ellipse cx="12" cy="7" rx="2.4" ry="2.33333333" class="tribe-common-c-svgicon__svg-stroke"></ellipse></g></svg> <span  class="ecs_event_status_'.esc_attr( tribe_get_event_meta( $event_post->ID, '_tribe_virtual_events_type', true ) ).'" style="display:inline">'.esc_html( $virtual_notice_label ).' </span>':"";
                          $event_hybrid=tribe_get_event_meta($event_post->ID,'_tribe_virtual_events_type',true)=="hybrid"?'
                          <svg class="tribe-common-c-svgicon tribe-common-c-svgicon--hybrid tribe-events-virtual-hybrid-event__icon-svg" viewBox="0 0 15 13" fill="none" style="width: 24px;height: 12px;" xmlns="http://www.w3.org/2000/svg">
                          <circle cx="3.661" cy="9.515" r="2.121" transform="rotate(-45 3.661 9.515)" stroke="#0F0F30" stroke-width="1.103"></circle><circle cx="7.54" cy="3.515" r="2.121" transform="rotate(-45 7.54 3.515)" stroke="#0F0F30" stroke-width="1.103"></circle>
                          <path d="M4.54 7.929l1.964-2.828" stroke="#0F0F30"></path><circle r="2.121" transform="scale(-1 1) rotate(-45 5.769 18.558)" stroke="#0F0F30" stroke-width="1.103"></circle>
                          <path d="M10.554 7.929L8.59 5.1" stroke="#0F0F30"></path></svg> <span  class="ecs_event_status_'.esc_attr( tribe_get_event_meta( $event_post->ID, '_tribe_virtual_events_type', true ) ).'" style="display:inline">'.esc_html( $hybrid_notice_label ).' </span>':"";
                          
                          $event_virtual_hybrid_notice_tag = $atts['event_virtual_hybrid_notice']=='on' && tribe_get_event_meta($event_post->ID,'_tribe_virtual_events_type', true) ?'<div  class="ecs_event_status_virtual_hybrid">'.$event_virtual.$event_hybrid.' </div>':"";
                          $event_stutus_tag = '';
                          $event_status = tribe_get_event_meta( $event_post->ID, '_tribe_events_status', true );
                          if ( $atts['event_status_notice'] == 'on' && $event_status ) {
                              if ( 'canceled' === $event_status ) {
                                  $status_label = ! empty( $atts['event_canceled_notice_text'] ) ? $atts['event_canceled_notice_text'] : __( 'canceled', 'decm-divi-event-calendar-module' );
                                  $event_stutus_tag = '<div class="ecs_event_status_' . esc_attr( $event_status ) . '">' . esc_html( $status_label ) . ' </div>';
                              } elseif ( 'postponed' === $event_status ) {
                                  $status_label = ! empty( $atts['event_postponed_notice_text'] ) ? $atts['event_postponed_notice_text'] : __( 'postponed', 'decm-divi-event-calendar-module' );
                                  $event_stutus_tag = '<div class="ecs_event_status_' . esc_attr( $event_status ) . '">' . esc_html( $status_label ) . ' </div>';
                              }
                          }
                          $event_status_reason = $atts['event_status_reason']=='on' && tribe_get_event_meta($event_post->ID,'_tribe_events_status_reason', true)?'<div  class="ecs_event_status_reason">'.esc_html( tribe_get_event_meta( $event_post->ID, '_tribe_events_status_reason', true ) ).' </div>':"";
                          $atts['posts'][$index]['event_status_check']= $event_stutus_tag.$event_status_reason.$event_virtual_hybrid_notice_tag;
                      // case 'total_count':							
                      // 	$atts['total_events'] = $total_events;							
                      break;
                    default:
                    $atts['posts'][$index]['contentorder'] = strtolower( trim( $contentorder ) );
                }
            }
            $atts['posts'][$index]['additional_fields'] = function_exists( 'decm_get_event_additional_fields' )
                ? decm_get_event_additional_fields( $event_post->ID )
                : array();
        }
        

    }  // endif

    wp_reset_postdata();

    return ($atts['posts']);
}

function get_excerpt( $post_id,$limit, $source = null )
{
	$excerpt = get_the_excerpt($post_id);
	if( $source == "content" ) {
		get_the_content($more_link_text = null,$strip_teaser = false,$post_id);
	}

	$excerpt = preg_replace( " (\[.*?\])", '', $excerpt );
	$excerpt = wp_strip_all_tags( strip_shortcodes($excerpt) );
	$excerpt = trim( preg_replace( '/\s+/', ' ', $excerpt ) );
	if ( strlen( $excerpt ) > $limit ) {
		$excerpt = substr( $excerpt, 0, $limit );
		$excerpt .= '...';
	}
	
	return $excerpt;
	
}