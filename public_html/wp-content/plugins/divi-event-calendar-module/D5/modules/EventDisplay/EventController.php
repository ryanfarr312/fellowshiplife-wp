<?php

/**
 * Validate and fix timezone format
 */
function validate_timezone($timezone) {
    // Handle common invalid formats
    if (empty($timezone)) {
        return 'UTC';
    }
    
    // Fix common timezone format issues
    $timezone = trim($timezone);
    
    // Convert UTC+0, UTC+1, etc. to proper UTC format
    if (preg_match('/^UTC\+?(\d+)$/', $timezone, $matches)) {
        $offset = intval($matches[1]);
        if ($offset == 0) {
            return 'UTC';
        } else {
            return 'UTC+' . $offset;
        }
    }
    
    // Convert UTC-1, UTC-2, etc. to proper UTC format
    if (preg_match('/^UTC-(\d+)$/', $timezone, $matches)) {
        return 'UTC-' . $matches[1];
    }
    
    // Handle timezone strings like "America/New_York", "Europe/London", etc.
    // These are valid timezone identifiers
    if (preg_match('/^[A-Za-z_]+\/[A-Za-z_]+$/', $timezone)) {
        try {
            new DateTimeZone($timezone);
            return $timezone;
        } catch (Exception $e) {
            // If invalid, return UTC as fallback
            return 'UTC';
        }
    }
    
    // If it's already a valid timezone, return as is
    try {
        new DateTimeZone($timezone);
        return $timezone;
    } catch (Exception $e) {
        // If invalid, return UTC as fallback
        return 'UTC';
    }
}

/**
 * REST arg validators for the module builder endpoints.
 * Keep these strict to prevent malformed/abusive requests.
 */
function decm_rest_validate_string_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	return is_string( $param ) && mb_strlen( $param ) <= 512;
}

function decm_rest_validate_on_off_or_empty( $param ) {
	return in_array( $param, array( '', 'on', 'off' ), true );
}

function decm_rest_validate_true_false_or_empty( $param ) {
	return in_array( $param, array( '', 'true', 'false' ), true );
}

function decm_rest_validate_non_negative_int_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( is_int( $param ) ) {
		return $param >= 0 && $param <= 1000000;
	}
	if ( ! is_string( $param ) || ! preg_match( '/^\d+$/', $param ) ) {
		return false;
	}
	$int = (int) $param;
	return $int >= 0 && $int <= 1000000;
}

function decm_rest_validate_positive_int_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( is_int( $param ) ) {
		return $param > 0 && $param <= 1000000;
	}
	if ( ! is_string( $param ) || ! preg_match( '/^\d+$/', $param ) ) {
		return false;
	}
	$int = (int) $param;
	return $int > 0 && $int <= 1000000;
}

function decm_rest_validate_float_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( is_int( $param ) || is_float( $param ) ) {
		return abs( (float) $param ) <= 100000000;
	}
	if ( ! is_string( $param ) || ! is_numeric( $param ) ) {
		return false;
	}
	return abs( (float) $param ) <= 100000000;
}

function decm_rest_validate_csv_ints_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( ! is_string( $param ) ) {
		return false;
	}
	$param = trim( $param );
	if ( $param === '' ) {
		return true;
	}
	return (bool) preg_match( '/^\d+(,\d+)*$/', $param );
}

function decm_rest_validate_csv_status_or_empty( $param ) {
	$allowed = array( 'canceled', 'postponed' );
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( ! is_string( $param ) ) {
		return false;
	}
	$tokens = array_filter( array_map( 'trim', explode( ',', $param ) ) );
	foreach ( $tokens as $t ) {
		if ( ! in_array( $t, $allowed, true ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Normalize event_order for custom/v1/events (Divi module + query strings).
 * Accepts Ascending/Descending, case variants, asc/desc, and avoids rest_invalid_param from odd types.
 *
 * @param mixed $param Raw request value.
 * @return string '' | 'Ascending' | 'Descending'
 */
function decm_rest_sanitize_event_order( $param ) {
	if ( null === $param ) {
		return '';
	}
	if ( is_bool( $param ) ) {
		return $param ? 'Ascending' : 'Descending';
	}
	if ( is_array( $param ) || is_object( $param ) ) {
		return '';
	}
	$s = strtolower( trim( (string) $param ) );
	if ( '' === $s ) {
		return '';
	}
	// Divi module (Ascending/Descending), SQL-style (ASC/DESC), and short forms.
	if ( in_array( $s, array( 'ascending', 'asc', 'a' ), true ) ) {
		return 'Ascending';
	}
	if ( in_array( $s, array( 'descending', 'desc', 'd' ), true ) ) {
		return 'Descending';
	}
	return '';
}

/**
 * Validate after the same rules as sanitize so raw query values (e.g. DESC) pass even if
 * core runs validate_callback before sanitize_callback.
 *
 * @param mixed $param Raw or sanitized value.
 * @return bool
 */
function decm_rest_validate_event_order_or_empty( $param ) {
	$normalized = decm_rest_sanitize_event_order( $param );
	return in_array( $normalized, array( '', 'Ascending', 'Descending' ), true );
}

function decm_rest_validate_orderby_or_empty( $param ) {
	return in_array( $param, array( '', 'startdate', 'enddate', 'title' ), true );
}

if ( ! function_exists( 'decm_event_feed_calculate_posts_per_page' ) ) {
	/**
	 * Cap occurrence fetch size from Events Count settings (module paginates in PHP after fetch).
	 *
	 * @param array $atts Module attributes.
	 * @return int Positive limit, or -1 for unbounded.
	 */
	function decm_event_feed_calculate_posts_per_page( $atts ) {
		$events_count = (int) ( $atts['events_count'] ?? 0 );
		if ( $events_count <= 0 ) {
			$events_count = 6;
		}

		if ( (int) ( $atts['events_count'] ?? 0 ) === -1 ) {
			return -1;
		}

		$base_offset      = max( 0, (int) ( $atts['event_ofset_number'] ?? 0 ) );
		$page             = max( 1, (int) ( $atts['page'] ?? 1 ) );
		$pagination_type  = $atts['pagination_type'] ?? 'paged';
		$loadmore_perpage = max( 1, (int) ( $atts['per_page'] ?? $events_count ) );
		$already_loaded   = max( 0, (int) ( $atts['already_loaded'] ?? 0 ) );
		$max_results      = max( 50, (int) apply_filters( 'decm_event_feed_max_query_results', 500, $atts ) );

		// Paged / numeric pagination need an accurate total_pages on every request
		// (including page 1). Limiting the fetch by current page undercounts totals
		// on early pages (e.g. "of 6" until another page is clicked, then "of 8").
		//
		// Load-more WITH recurring also needs a full (capped) fetch: per-series
		// capping via limit_recurring_count runs AFTER the query. Multiplying
		// fetch size by that cap is inverted — cap=1 discards the most rows, so
		// a tiny fetch lets one weekly series fill the quota and starves other
		// events (VB looked fine because it omits pagination_type → defaults to
		// paged → max_results).
		if ( 'load_more' !== $pagination_type || ( $atts['show_recurring_event'] ?? 'on' ) !== 'off' ) {
			return $max_results;
		}

		if ( $page > 1 && $already_loaded > 0 ) {
			$needed = $base_offset + $already_loaded + $loadmore_perpage;
		} else {
			$needed = ( 1 === $page )
				? $base_offset + $events_count
				: $base_offset + $events_count + ( $page - 1 ) * $loadmore_perpage;
		}

		$limit = $needed + 10;

		return min( $max_results, max( $events_count, $limit ) );
	}
}

if ( ! function_exists( 'decm_event_feed_apply_query_limit' ) ) {
	/**
	 * Replace posts_per_page => -1 with a limit derived from Events Count settings.
	 *
	 * @param array $args tribe_get_events() arguments.
	 * @param array $atts Module attributes.
	 * @return array
	 */
	function decm_event_feed_apply_query_limit( $args, $atts ) {
		if ( ! isset( $args['posts_per_page'] ) || (int) $args['posts_per_page'] !== -1 ) {
			return $args;
		}

		$limit = decm_event_feed_calculate_posts_per_page( $atts );
		if ( $limit > 0 ) {
			$args['posts_per_page'] = $limit;
		}

		return $args;
	}
}

if ( ! function_exists( 'decm_event_feed_paginate_dataset' ) ) {
	/**
	 * Slice a sorted event dataset for paged / load-more requests.
	 *
	 * Load-more page 1 uses `events_count`. Later pages use `per_page`.
	 * When `already_loaded` is provided it is the skip offset so a smaller
	 * phone/tablet first page cannot skip events that were never shown.
	 *
	 * @param array $dataset Events after sort and base offset.
	 * @param array $atts    Module attributes.
	 * @return array{events: array, total_pages: int, current_page: int, total_events: int}
	 */
	function decm_event_feed_paginate_dataset( $dataset, $atts ) {
		$initial_events_count = (int) ( $atts['events_count'] ?? 0 );
		$loadmore_perpage     = max( (int) ( $atts['per_page'] ?? 0 ), -1 );
		$total_events         = count( $dataset );
		$requested_page       = max( 1, (int) ( $atts['page'] ?? 1 ) );
		$already_loaded       = max( 0, (int) ( $atts['already_loaded'] ?? 0 ) );
		$pagination_type      = $atts['pagination_type'] ?? 'paged';

		$total_pages      = 1;
		$paginated_events = array();
		$current_page     = $requested_page;

		if ( 'load_more' === $pagination_type ) {
			$items_first_page = $initial_events_count > 0 ? $initial_events_count : $total_events;
			$items_load_more  = $loadmore_perpage > 0 ? $loadmore_perpage : $total_events;

			if ( $items_first_page > 0 ) {
				$remaining    = max( 0, $total_events - $items_first_page );
				$pages_needed = $items_load_more > 0 ? (int) ceil( $remaining / $items_load_more ) : 1;
				$total_pages  = 1 + $pages_needed;
			}

			$use_already_loaded = ( $requested_page > 1 && $already_loaded > 0 );

			if ( ! $use_already_loaded ) {
				$current_page = max( 1, min( $requested_page, max( 1, $total_pages ) ) );
			}

			if ( $use_already_loaded ) {
				$page_offset = $already_loaded;
			} else {
				$page_offset = ( 1 === $current_page )
					? 0
					: $items_first_page + ( $current_page - 2 ) * $items_load_more;
			}

			$take = ( 1 === $current_page ) ? $items_first_page : $items_load_more;

			$paginated_events = array_slice(
				$dataset,
				$page_offset,
				$take >= 0 ? $take : null
			);

			if ( $current_page > 1 ) {
				$shown_after = $page_offset + count( $paginated_events );
				$total_pages = $shown_after < $total_events ? $current_page + 1 : $current_page;
			}
		} else {
			$per_page     = $initial_events_count > 0 ? $initial_events_count : $total_events;
			$total_pages  = $per_page > 0 ? (int) ceil( $total_events / $per_page ) : 1;
			$current_page = max( 1, min( $requested_page, max( 1, $total_pages ) ) );
			$page_offset  = ( $per_page > 0 ) ? ( $current_page - 1 ) * $per_page : 0;
			$paginated_events = array_slice(
				$dataset,
				$page_offset,
				$per_page > 0 ? $per_page : null
			);
		}

		return array(
			'events'       => $paginated_events,
			'total_pages'  => $total_pages,
			'current_page' => $current_page,
			'total_events' => $total_events,
		);
	}
}

if ( ! function_exists( 'decm_event_feed_parse_filter_ids' ) ) {
	/**
	 * @param array $atts Module attributes.
	 * @return array<string, array<int>>
	 */
	function decm_event_feed_parse_filter_ids( $atts ) {
		return array(
			'category_ids'  => ! empty( $atts['dec-eventfeed-category'] )
				? array_map( 'intval', explode( ',', $atts['dec-eventfeed-category'] ) )
				: array(),
			'tag_ids'       => ! empty( $atts['dec-eventfeed-tag'] )
				? array_map( 'intval', explode( ',', $atts['dec-eventfeed-tag'] ) )
				: array(),
			'venue_ids'     => ! empty( $atts['dec-eventfeed-venue'] )
				? array_map( 'intval', explode( ',', $atts['dec-eventfeed-venue'] ) )
				: array(),
			'organizer_ids' => ! empty( $atts['dec-eventfeed-organizer'] )
				? array_map( 'intval', explode( ',', $atts['dec-eventfeed-organizer'] ) )
				: array(),
		);
	}
}

if ( ! function_exists( 'decm_event_feed_has_unsupported_orm_filters' ) ) {
	/**
	 * Filters not yet mapped to the tribe_events() ORM path.
	 *
	 * @param array $args tribe_get_events() arguments.
	 * @param array $atts Module attributes.
	 * @return bool
	 */
	function decm_event_feed_has_unsupported_orm_filters( $args, $atts ) {
		if ( ! empty( $args['s'] ) ) {
			return true;
		}

		if ( ( $atts['show_recurring_event'] ?? 'on' ) === 'off' ) {
			return true;
		}

		if ( ( $atts['event_selection'] ?? '' ) === 'related_event' ) {
			return true;
		}

		if ( 'date_range' === ( $atts['date_selection_type'] ?? 'none' ) ) {
			if ( ! empty( $atts['startdatepicker'] ) || ! empty( $atts['enddatepicker'] ) ) {
				return true;
			}
		}

		$unsupported_atts = array(
			'dec-eventfeed-status',
			'dec-filter-search',
			'dec-eventfeed-year',
			'dec-eventfeed-month',
			'dec-eventfeed-day',
			'dec-eventfeed-time',
			'dec-eventfeed-city',
			'dec-eventfeed-state',
			'dec-eventfeed-country',
			'dec-eventfeed-address',
			'EventcostMin',
			'EventcostMax',
			'EventstartDate',
			'EventendDate',
		);

		foreach ( $unsupported_atts as $key ) {
			if ( ! empty( $atts[ $key ] ) ) {
				return true;
			}
		}

		if ( decm_event_feed_should_use_or_filter_bar( $atts ) ) {
			return true;
		}

		return false;
	}
}

if ( ! function_exists( 'decm_event_feed_apply_selection_filters_to_orm' ) ) {
	/**
	 * @param \Tribe__Repository__Interface $repo Event repository.
	 * @param array                           $atts Module attributes.
	 * @return \Tribe__Repository__Interface
	 */
	function decm_event_feed_apply_selection_filters_to_orm( $repo, $atts ) {
		$filters = decm_event_feed_parse_filter_ids( $atts );

		if ( ! empty( $filters['category_ids'] ) ) {
			$repo->where( 'category', $filters['category_ids'] );
		}

		if ( ! empty( $filters['tag_ids'] ) ) {
			$repo->where( 'tag', $filters['tag_ids'] );
		}

		if ( ! empty( $filters['venue_ids'] ) ) {
			$repo->where( 'venue', $filters['venue_ids'] );
		}

		if ( ! empty( $filters['organizer_ids'] ) ) {
			$repo->where( 'organizer', $filters['organizer_ids'] );
		}

		return $repo;
	}
}

if ( ! function_exists( 'decm_event_feed_can_use_orm_query' ) ) {
	/**
	 * Whether Custom Tables + current filters allow tribe_events() ORM fetch.
	 *
	 * @param array $args tribe_get_events() arguments.
	 * @param array $atts Module attributes.
	 * @return bool
	 */
	function decm_event_feed_can_use_orm_query( $args, $atts ) {
		if ( ! apply_filters( 'decm_event_feed_use_orm_query', true, $args, $atts ) ) {
			return false;
		}

		if ( ! function_exists( 'tribe_events' ) || ! class_exists( '\TEC\Events\Custom_Tables\V1\Tables\Occurrences' ) ) {
			return false;
		}

		global $wpdb;
		$table = \TEC\Events\Custom_Tables\V1\Tables\Occurrences::table_name( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
			return false;
		}

		$limit = isset( $args['posts_per_page'] ) ? (int) $args['posts_per_page'] : 0;
		if ( $limit <= 0 ) {
			return false;
		}

		if ( decm_event_feed_has_unsupported_orm_filters( $args, $atts ) ) {
			return false;
		}

		return true;
	}
}

if ( ! function_exists( 'decm_event_feed_set_fetched_via_orm' ) ) {
	/**
	 * @param bool $used Whether the last fetch used tribe_events() ORM.
	 */
	function decm_event_feed_set_fetched_via_orm( $used ) {
		$GLOBALS['decm_event_feed_fetched_via_orm'] = (bool) $used;
	}
}

if ( ! function_exists( 'decm_event_feed_fetched_via_orm' ) ) {
	/**
	 * @return bool
	 */
	function decm_event_feed_fetched_via_orm() {
		return ! empty( $GLOBALS['decm_event_feed_fetched_via_orm'] );
	}
}

if ( ! function_exists( 'decm_event_feed_fetch_event_ids_via_orm' ) ) {
	/**
	 * Fetch occurrence IDs via tribe_events() on Custom Tables sites.
	 *
	 * @param array       $args        tribe_get_events() arguments.
	 * @param array       $atts        Module attributes.
	 * @param string|null $time_period Upcoming, Past, or null.
	 * @param string      $now_mysql   Current time in MySQL format.
	 * @return array<int>|null
	 */
	function decm_event_feed_fetch_event_ids_via_orm( $args, $atts, $time_period, $now_mysql ) {
		if ( ! function_exists( 'tribe_events' ) ) {
			return null;
		}

		$limit  = (int) $args['posts_per_page'];
		$order  = ( isset( $args['order'] ) && 'DESC' === strtoupper( (string) $args['order'] ) ) ? 'DESC' : 'ASC';
		$cutoff = $atts['cutoff_ongoing_events'] ?? 'cut_end_date_reached';

		try {
			$repo = tribe_events()
				->per_page( $limit )
				->order_by( 'event_date', $order )
				->by_args(
					array(
						'hide_subsequent_recurrences' => false,
					)
				);

			if ( 'Upcoming' === $time_period ) {
				if ( 'cut_end_date_reached' === $cutoff ) {
					$repo->by( 'meta_gte', '_EventEndDate', $now_mysql, 'DATETIME' );
				} else {
					$repo->where( 'starts_after', $now_mysql );
				}
			} elseif ( 'Past' === $time_period ) {
				if ( 'cut_end_date_reached' === $cutoff ) {
					$repo->by( 'meta_lt', '_EventEndDate', $now_mysql, 'DATETIME' );
				} else {
					$repo->where( 'starts_before', $now_mysql );
				}
			}

			$repo = decm_event_feed_apply_selection_filters_to_orm( $repo, $atts );

			if ( ( $atts['event_selection'] ?? '' ) === 'featured_events' ) {
				$repo->where( 'featured', true );
			}

			if ( ! empty( $args['post__in'] ) && is_array( $args['post__in'] ) ) {
				$post_in = array_map( 'absint', $args['post__in'] );
				if ( array( 0 ) === $post_in ) {
					return array();
				}
				$repo->in( $post_in );
			}

			$ids = $repo->get_ids();
			if ( ! is_array( $ids ) ) {
				return null;
			}

			return array_values( array_filter( array_map( 'intval', $ids ) ) );
		} catch ( \Throwable $e ) {
			return null;
		}
	}
}

if ( ! function_exists( 'decm_event_feed_fetch_event_ids' ) ) {
	/**
	 * Fetch event IDs for the feed (ORM on Custom Tables when supported, else tribe_get_events).
	 *
	 * @param array       $args        tribe_get_events() arguments.
	 * @param array       $atts        Module attributes.
	 * @param string|null $time_period Upcoming, Past, or null.
	 * @param string      $now_mysql   Current time in MySQL format.
	 * @return array<int>
	 */
	function decm_event_feed_fetch_event_ids( $args, $atts, $time_period, $now_mysql ) {
		decm_event_feed_set_fetched_via_orm( false );

		if ( decm_event_feed_can_use_orm_query( $args, $atts ) ) {
			$ids = decm_event_feed_fetch_event_ids_via_orm( $args, $atts, $time_period, $now_mysql );
			if ( null !== $ids ) {
				decm_event_feed_set_fetched_via_orm( true );
				return $ids;
			}
		}

		return tribe_get_events( $args );
	}
}

if ( ! function_exists( 'decm_event_feed_hydrate_events' ) ) {
	/**
	 * Load full event objects from IDs returned by decm_event_feed_fetch_event_ids().
	 *
	 * @param array<int> $event_ids Event post IDs.
	 * @return array<\WP_Post|object>
	 */
	function decm_event_feed_hydrate_events( $event_ids ) {
		if ( empty( $event_ids ) ) {
			return array();
		}

		if ( decm_event_feed_fetched_via_orm() ) {
			$events = array();
			foreach ( $event_ids as $event_id ) {
				$event = function_exists( 'tribe_get_event' )
					? tribe_get_event( (int) $event_id )
					: get_post( (int) $event_id );
				if ( $event ) {
					$events[] = $event;
				}
			}
			return $events;
		}

		return tribe_get_events(
			array(
				'post__in'                    => $event_ids,
				'posts_per_page'              => count( $event_ids ),
				'orderby'                     => 'post__in',
				'post_status'                 => 'publish',
				'suppress_filters'            => false,
				'hide_subsequent_recurrences' => false,
			)
		);
	}
}

if ( ! function_exists( 'decm_event_feed_apply_search_to_args' ) ) {
	/**
	 * Apply keyword search from filter child settings to tribe_get_events() args.
	 *
	 * search_search_criteria:
	 * - search_title: post_title only
	 * - search_content_title: title, excerpt, and content (WordPress core search)
	 *
	 * search_description_logic (when search_content_title):
	 * - or: match any core search field (default, recommended)
	 * - and: also require the term in _EventDescription meta
	 *
	 * @param array  $args         tribe_get_events() arguments.
	 * @param array  $atts         Module attributes.
	 * @param string $search_query Sanitized search term.
	 */
	function decm_event_feed_apply_search_to_args( &$args, $atts, $search_query ) {
		if ( empty( $search_query ) ) {
			return;
		}

		$criteria = $atts['search_search_criteria'] ?? 'search_content_title';
		if ( ! in_array( $criteria, array( 'search_title', 'search_content_title' ), true ) ) {
			$criteria = 'search_content_title';
		}

		$description_logic = $atts['search_description_logic'] ?? 'or';
		if ( ! in_array( $description_logic, array( 'or', 'and' ), true ) ) {
			$description_logic = 'or';
		}

		$args['s'] = $search_query;

		if ( 'search_title' === $criteria ) {
			$args['search_columns'] = array( 'post_title' );
			return;
		}

		if ( 'and' === $description_logic ) {
			$args['meta_query'][] = array(
				'key'     => '_EventDescription',
				'value'   => $search_query,
				'compare' => 'LIKE',
			);
		}
	}
}

if ( ! function_exists( 'decm_event_feed_sanitize_filter_combination_logic' ) ) {
	/**
	 * @param mixed $value Filter combination logic from parent Events Filter module.
	 * @return string 'and'|'or'
	 */
	function decm_event_feed_sanitize_filter_combination_logic( $value ) {
		return ( 'or' === $value ) ? 'or' : 'and';
	}
}

if ( ! function_exists( 'decm_event_feed_filter_bar_att_keys' ) ) {
	/**
	 * Request keys controlled by the Events Filter child modules (filter bar).
	 *
	 * @return string[]
	 */
	function decm_event_feed_filter_bar_att_keys() {
		return array(
			'dec-eventfeed-category',
			'dec-eventfeed-tag',
			'dec-eventfeed-venue',
			'dec-eventfeed-organizer',
			'dec-eventfeed-instructor',
			'dec-eventfeed-status',
			'dec-filter-search',
			'dec-eventfeed-year',
			'dec-eventfeed-month',
			'dec-eventfeed-day',
			'dec-eventfeed-time',
			'dec-eventfeed-city',
			'dec-eventfeed-state',
			'dec-eventfeed-country',
			'dec-eventfeed-address',
			'dec-eventfeed-recurring',
			'dec-eventfeed-future-past',
			'EventstartDate',
			'EventendDate',
			'EventcostMin',
			'EventcostMax',
		);
	}
}

if ( ! function_exists( 'decm_event_feed_extract_filter_bar_atts' ) ) {
	/**
	 * Save and clear filter-bar values so the WP query can use module constraints only.
	 *
	 * @param array $atts Module attributes (passed by reference).
	 * @return array Saved filter-bar values.
	 */
	function decm_event_feed_extract_filter_bar_atts( array &$atts ) {
		$saved = array();
		foreach ( decm_event_feed_filter_bar_att_keys() as $key ) {
			if ( ! empty( $atts[ $key ] ) ) {
				$saved[ $key ] = $atts[ $key ];
				$atts[ $key ]  = '';
			}
		}
		return $saved;
	}
}

if ( ! function_exists( 'decm_event_feed_restore_filter_bar_atts' ) ) {
	/**
	 * @param array $atts  Module attributes (passed by reference).
	 * @param array $saved Values from decm_event_feed_extract_filter_bar_atts().
	 */
	function decm_event_feed_restore_filter_bar_atts( array &$atts, array $saved ) {
		foreach ( $saved as $key => $value ) {
			$atts[ $key ] = $value;
		}
	}
}

if ( ! function_exists( 'decm_event_feed_normalize_id_list' ) ) {
	/**
	 * @param mixed $value Comma-separated IDs.
	 * @return string
	 */
	function decm_event_feed_normalize_id_list( $value ) {
		if ( empty( $value ) ) {
			return '';
		}
		$ids = array_map( 'intval', explode( ',', (string) $value ) );
		$ids = array_values( array_filter( $ids ) );
		sort( $ids );
		return implode( ',', $ids );
	}
}

if ( ! function_exists( 'decm_event_feed_filter_value_is_module_mirror' ) ) {
	/**
	 * True when a filter-bar field duplicates a module selection constraint (not user-applied).
	 *
	 * @param array  $atts       Module attributes.
	 * @param string $filter_key Filter-bar request key.
	 * @param string $module_key Module selection key.
	 * @return bool
	 */
	function decm_event_feed_filter_value_is_module_mirror( array $atts, $filter_key, $module_key ) {
		if ( empty( $atts[ $filter_key ] ) || empty( $atts[ $module_key ] ) ) {
			return false;
		}
		return decm_event_feed_normalize_id_list( $atts[ $filter_key ] ) === decm_event_feed_normalize_id_list( $atts[ $module_key ] );
	}
}

if ( ! function_exists( 'decm_event_feed_is_active_filter_bar_value' ) ) {
	/**
	 * @param array  $atts       Module attributes.
	 * @param string $filter_key Filter-bar request key.
	 * @param string $module_key Matching module selection key, if any.
	 * @return bool
	 */
	function decm_event_feed_is_active_filter_bar_value( array $atts, $filter_key, $module_key = '' ) {
		if ( empty( $atts[ $filter_key ] ) ) {
			return false;
		}
		if ( $module_key && decm_event_feed_filter_value_is_module_mirror( $atts, $filter_key, $module_key ) ) {
			return false;
		}
		return true;
	}
}

if ( ! function_exists( 'decm_event_feed_get_active_filter_bar_dimensions' ) ) {
	/**
	 * Active filter-bar dimensions (each counts as one filter for OR/AND logic).
	 *
	 * @param array $atts Module attributes.
	 * @return string[]
	 */
	function decm_event_feed_get_active_filter_bar_dimensions( array $atts ) {
		$dimensions = array();

		if ( decm_event_feed_is_active_filter_bar_value( $atts, 'dec-eventfeed-category', 'event_selection_cat' ) ) {
			$dimensions[] = 'category';
		}
		if ( decm_event_feed_is_active_filter_bar_value( $atts, 'dec-eventfeed-tag', 'event_selection_tag' ) ) {
			$dimensions[] = 'tag';
		}
		if ( decm_event_feed_is_active_filter_bar_value( $atts, 'dec-eventfeed-venue', 'event_selection_venue' ) ) {
			$dimensions[] = 'venue';
		}
		if ( decm_event_feed_is_active_filter_bar_value( $atts, 'dec-eventfeed-organizer', 'event_selection_org' ) ) {
			$dimensions[] = 'organizer';
		}
		if ( decm_event_feed_is_active_filter_bar_value( $atts, 'dec-eventfeed-instructor', 'event_selection_instructor' ) ) {
			$dimensions[] = 'instructor';
		}
		if ( ! empty( $atts['dec-eventfeed-status'] ) ) {
			$dimensions[] = 'status';
		}
		if ( ! empty( $atts['dec-filter-search'] ) ) {
			$dimensions[] = 'search';
		}
		if ( ! empty( $atts['dec-eventfeed-year'] ) ) {
			$dimensions[] = 'year';
		}
		if ( ! empty( $atts['dec-eventfeed-month'] ) ) {
			$dimensions[] = 'month';
		}
		if ( ! empty( $atts['dec-eventfeed-day'] ) ) {
			$dimensions[] = 'day';
		}
		if ( ! empty( $atts['dec-eventfeed-time'] ) ) {
			$dimensions[] = 'time';
		}
		if ( ! empty( $atts['dec-eventfeed-city'] ) ) {
			$dimensions[] = 'city';
		}
		if ( ! empty( $atts['dec-eventfeed-state'] ) ) {
			$dimensions[] = 'state';
		}
		if ( ! empty( $atts['dec-eventfeed-country'] ) ) {
			$dimensions[] = 'country';
		}
		if ( ! empty( $atts['dec-eventfeed-address'] ) ) {
			$dimensions[] = 'address';
		}
		if ( ! empty( $atts['dec-eventfeed-recurring'] ) ) {
			$dimensions[] = 'recurring';
		}
		if ( ! empty( $atts['dec-eventfeed-future-past'] ) ) {
			$dimensions[] = 'future_past';
		}
		if ( ! empty( $atts['EventstartDate'] ) && ! empty( $atts['EventendDate'] ) ) {
			$dimensions[] = 'date_range';
		}
		if ( ! empty( $atts['EventcostMin'] ) || ! empty( $atts['EventcostMax'] ) ) {
			$dimensions[] = 'cost';
		}

		return $dimensions;
	}
}

if ( ! function_exists( 'decm_event_feed_should_use_or_filter_bar' ) ) {
	/**
	 * Whether filter-bar constraints should be combined with OR in PHP after the query.
	 *
	 * @param array $atts Module attributes.
	 * @return bool
	 */
	function decm_event_feed_should_use_or_filter_bar( array $atts ) {
		if ( 'or' !== decm_event_feed_sanitize_filter_combination_logic( $atts['filter_combination_logic'] ?? 'and' ) ) {
			return false;
		}

		return count( decm_event_feed_get_active_filter_bar_dimensions( $atts ) ) > 1;
	}
}

if ( ! function_exists( 'decm_event_feed_event_matches_search_filter' ) ) {
	/**
	 * @param int    $event_id     Event post ID.
	 * @param array  $atts         Module attributes.
	 * @param string $search_query Sanitized search term.
	 * @return bool
	 */
	function decm_event_feed_event_matches_search_filter( $event_id, array $atts, $search_query ) {
		$post = get_post( (int) $event_id );
		if ( ! $post ) {
			return false;
		}

		$criteria = $atts['search_search_criteria'] ?? 'search_content_title';
		if ( ! in_array( $criteria, array( 'search_title', 'search_content_title' ), true ) ) {
			$criteria = 'search_content_title';
		}

		$description_logic = $atts['search_description_logic'] ?? 'or';
		if ( ! in_array( $description_logic, array( 'or', 'and' ), true ) ) {
			$description_logic = 'or';
		}

		if ( 'search_title' === $criteria ) {
			return false !== stripos( $post->post_title, $search_query );
		}

		$matches_post = false !== stripos( $post->post_title, $search_query )
			|| false !== stripos( $post->post_content, $search_query )
			|| false !== stripos( $post->post_excerpt, $search_query );

		if ( 'and' === $description_logic ) {
			$description = (string) get_post_meta( $event_id, '_EventDescription', true );
			return $matches_post && false !== stripos( $description, $search_query );
		}

		if ( $matches_post ) {
			return true;
		}

		$description = (string) get_post_meta( $event_id, '_EventDescription', true );
		return false !== stripos( $description, $search_query );
	}
}

if ( ! function_exists( 'decm_event_feed_event_matches_future_past_filter' ) ) {
	/**
	 * @param int         $event_id    Event post ID.
	 * @param string      $time_period Upcoming|Past.
	 * @param string      $cutoff      cut_end_date_reached|cut_start_date_reached.
	 * @param int         $now_ts      Current timestamp.
	 * @return bool
	 */
	function decm_event_feed_event_matches_future_past_filter( $event_id, $time_period, $cutoff, $now_ts ) {
		$start = strtotime( (string) get_post_meta( $event_id, '_EventStartDate', true ) );
		$end   = strtotime( (string) get_post_meta( $event_id, '_EventEndDate', true ) );

		if ( 'Upcoming' === $time_period ) {
			if ( 'cut_end_date_reached' === $cutoff ) {
				return ! $end || $end >= $now_ts;
			}
			return $start && $start > $now_ts;
		}

		if ( 'Past' === $time_period ) {
			if ( 'cut_end_date_reached' === $cutoff ) {
				return $end && $end < $now_ts;
			}
			return $start && $start <= $now_ts;
		}

		return true;
	}
}

if ( ! function_exists( 'decm_event_feed_event_matches_filter_bar_dimension' ) ) {
	/**
	 * @param int    $event_id  Event post ID.
	 * @param string $dimension Dimension slug from decm_event_feed_get_active_filter_bar_dimensions().
	 * @param array  $atts      Module attributes.
	 * @return bool
	 */
	function decm_event_feed_event_matches_filter_bar_dimension( $event_id, $dimension, array $atts ) {
		switch ( $dimension ) {
			case 'category':
				$ids = array_map( 'intval', explode( ',', (string) $atts['dec-eventfeed-category'] ) );
				$terms = wp_get_post_terms( $event_id, 'tribe_events_cat', array( 'fields' => 'ids' ) );
				return ! empty( array_intersect( $ids, (array) $terms ) );

			case 'tag':
				$ids = array_map( 'intval', explode( ',', (string) $atts['dec-eventfeed-tag'] ) );
				$terms = wp_get_post_terms( $event_id, 'post_tag', array( 'fields' => 'ids' ) );
				return ! empty( array_intersect( $ids, (array) $terms ) );

			case 'venue':
				$ids      = array_map( 'intval', explode( ',', (string) $atts['dec-eventfeed-venue'] ) );
				$venue_id = (int) get_post_meta( $event_id, '_EventVenueID', true );
				return in_array( $venue_id, $ids, true );

			case 'organizer':
				$ids           = array_map( 'intval', explode( ',', (string) $atts['dec-eventfeed-organizer'] ) );
				$organizer_id  = (int) get_post_meta( $event_id, '_EventOrganizerID', true );
				return in_array( $organizer_id, $ids, true );

			case 'instructor':
				if ( ! function_exists( 'decm_event_display_get_instructor_meta_key' ) ) {
					return false;
				}
				$meta_key = decm_event_display_get_instructor_meta_key();
				if ( empty( $meta_key ) ) {
					return false;
				}
				$ids            = array_map( 'intval', explode( ',', (string) $atts['dec-eventfeed-instructor'] ) );
				$instructor_id  = (int) get_post_meta( $event_id, $meta_key, true );
				return in_array( $instructor_id, $ids, true );

			case 'status':
				$values = array_map( 'sanitize_text_field', explode( ',', (string) $atts['dec-eventfeed-status'] ) );
				$status = (string) get_post_meta( $event_id, '_tribe_events_status', true );
				return in_array( $status, $values, true );

			case 'search':
				return decm_event_feed_event_matches_search_filter(
					$event_id,
					$atts,
					sanitize_text_field( (string) $atts['dec-filter-search'] )
				);

			case 'year':
				$years      = array_map( 'intval', explode( ',', (string) $atts['dec-eventfeed-year'] ) );
				$start_date = (string) get_post_meta( $event_id, '_EventStartDate', true );
				foreach ( $years as $year ) {
					if ( $year && false !== strpos( $start_date, (string) $year ) ) {
						return true;
					}
				}
				return false;

			case 'month':
				$month      = (string) $atts['dec-eventfeed-month'];
				$start_date = (string) get_post_meta( $event_id, '_EventStartDate', true );
				return false !== strpos( $start_date, '-' . $month . '-' );

			case 'day':
				return decm_event_matches_day_of_week_filter(
					$event_id,
					decm_parse_day_of_week_filter( (string) $atts['dec-eventfeed-day'] )
				);

			case 'time':
				$time_filter = (string) $atts['dec-eventfeed-time'];
				$time_ranges = array(
					'morning'   => array( '06:00:00', '11:59:59' ),
					'afternoon' => array( '12:00:00', '16:59:59' ),
					'evening'   => array( '17:00:00', '20:59:59' ),
					'night'     => array( '21:00:00', '05:59:59' ),
				);
				if ( ! isset( $time_ranges[ $time_filter ] ) ) {
					return false;
				}
				$start_date = (string) get_post_meta( $event_id, '_EventStartDate', true );
				$time_part  = substr( $start_date, 11, 8 );
				if ( '' === $time_part ) {
					return false;
				}
				$range = $time_ranges[ $time_filter ];
				if ( 'night' === $time_filter ) {
					return ( $time_part >= $range[0] ) || ( $time_part <= $range[1] );
				}
				return ( $time_part >= $range[0] ) && ( $time_part <= $range[1] );

			case 'city':
			case 'state':
			case 'country':
				$venue_id = (int) get_post_meta( $event_id, '_EventVenueID', true );
				if ( ! $venue_id ) {
					return false;
				}
				$meta_key = 'city' === $dimension ? '_VenueCity' : ( 'state' === $dimension ? '_VenueStateProvince' : '_VenueCountry' );
				$values   = array_map( 'trim', explode( ',', (string) $atts[ 'dec-eventfeed-' . $dimension ] ) );
				$actual   = (string) get_post_meta( $venue_id, $meta_key, true );
				return in_array( $actual, $values, true );

			case 'address':
				$types = array_map( 'trim', explode( ',', (string) $atts['dec-eventfeed-address'] ) );
				$venue_id = (int) get_post_meta( $event_id, '_EventVenueID', true );
				$virtual  = (string) get_post_meta( $event_id, '_tribe_virtual_events_type', true );
				foreach ( $types as $type ) {
					if ( 'Virtual' === $type && 'virtual' === $virtual ) {
						return true;
					}
					if ( 'Hybrid' === $type && 'hybrid' === $virtual ) {
						return true;
					}
					if ( 'Physical' === $type && '' === $virtual && $venue_id > 0 ) {
						return true;
					}
				}
				return false;

			case 'recurring':
				if ( 'true' !== (string) $atts['dec-eventfeed-recurring'] ) {
					return true;
				}
				return ! get_post_meta( $event_id, '_EventRecurrence', true );

			case 'future_past':
				return decm_event_feed_event_matches_future_past_filter(
					$event_id,
					(string) $atts['dec-eventfeed-future-past'],
					$atts['cutoff_ongoing_events'] ?? 'cut_end_date_reached',
					current_time( 'timestamp' )
				);

			case 'date_range':
				$start_date = strtotime( (string) $atts['EventstartDate'] );
				$end_date   = strtotime( (string) $atts['EventendDate'] );
				$event_start = strtotime( (string) get_post_meta( $event_id, '_EventStartDate', true ) );
				$event_end   = strtotime( (string) get_post_meta( $event_id, '_EventEndDate', true ) );
				if ( ! $event_start || ! $event_end || ! $start_date || ! $end_date ) {
					return false;
				}
				return $event_start >= strtotime( date( 'Y-m-d', $start_date ) )
					&& $event_end <= strtotime( date( 'Y-m-d 23:59:59', $end_date ) );

			case 'cost':
				$cost = get_post_meta( $event_id, '_EventCost', true );
				if ( '' === $cost || null === $cost ) {
					return false;
				}
				$cost = (float) $cost;
				if ( ! empty( $atts['EventcostMin'] ) && $cost < (float) $atts['EventcostMin'] ) {
					return false;
				}
				if ( ! empty( $atts['EventcostMax'] ) && $cost > (float) $atts['EventcostMax'] ) {
					return false;
				}
				return true;
		}

		return false;
	}
}

if ( ! function_exists( 'decm_event_feed_event_matches_filter_bar' ) ) {
	/**
	 * @param int    $event_id Event post ID.
	 * @param array  $atts     Module attributes (with filter-bar values restored).
	 * @param string $logic    and|or
	 * @return bool
	 */
	function decm_event_feed_event_matches_filter_bar( $event_id, array $atts, $logic = 'and' ) {
		$dimensions = decm_event_feed_get_active_filter_bar_dimensions( $atts );
		if ( empty( $dimensions ) ) {
			return true;
		}

		$logic   = decm_event_feed_sanitize_filter_combination_logic( $logic );
		$results = array();
		foreach ( $dimensions as $dimension ) {
			$results[] = decm_event_feed_event_matches_filter_bar_dimension( $event_id, $dimension, $atts );
		}

		if ( 'or' === $logic ) {
			return in_array( true, $results, true );
		}

		return ! in_array( false, $results, true );
	}
}

/**
 * Parse dec-eventfeed-day into weekday names (e.g. Monday, Tuesday).
 *
 * @param string $raw Comma-separated day keys from the filter bar.
 * @return string[]
 */
function decm_parse_day_of_week_filter( $raw ) {
	if ( empty( $raw ) ) {
		return array();
	}
	$parts = array_map( 'trim', explode( ',', (string) $raw ) );
	$days  = array();
	foreach ( $parts as $part ) {
		$part = trim( str_replace( 'day-', '', $part ) );
		if ( '' !== $part ) {
			$days[] = $part;
		}
	}
	return array_values( array_unique( $days ) );
}

/**
 * Whether an event spans any of the given weekdays (matches D4 decm_dateFilter logic).
 *
 * @param int   $event_id     Event post ID.
 * @param array $days_of_week Weekday names (e.g. Monday).
 * @return bool
 */
function decm_event_matches_day_of_week_filter( $event_id, array $days_of_week ) {
	if ( empty( $days_of_week ) ) {
		return true;
	}
	$start = tribe_get_start_date( $event_id, false, 'Y-m-d' );
	$end   = tribe_get_end_date( $event_id, false, 'Y-m-d' );
	if ( ! $start ) {
		return false;
	}
	if ( ! $end ) {
		$end = $start;
	}
	try {
		$begin    = new DateTime( $start );
		$end_dt   = new DateTime( $end );
		$end_dt   = $end_dt->modify( '+1 day' );
		$interval = new DateInterval( 'P1D' );
		$period   = new DatePeriod( $begin, $interval, $end_dt );
		foreach ( $period as $date ) {
			if ( in_array( $date->format( 'l' ), $days_of_week, true ) ) {
				return true;
			}
		}
	} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		return false;
	}
	return false;
}

/**
 * Apply Events Filter "Order By" override to event_order.
 *
 * @param array $atts Query attributes (passed by reference).
 */
function decm_apply_filter_bar_event_order( array &$atts ) {
	if ( ! empty( $atts['dec-eventfeed-order'] ) ) {
		$atts['event_order'] = decm_rest_sanitize_event_order( $atts['dec-eventfeed-order'] );
	} else {
		$atts['event_order'] = decm_rest_sanitize_event_order( $atts['event_order'] ?? '' );
	}
}

if ( ! function_exists( 'decm_event_display_recurrence_series_group_key' ) ) {
	/**
	 * Stable key for "Limit Number Of Recurring Events To Show In Series" (per logical series).
	 *
	 * - ECP + Custom Tables: recurring rows use `_tec_occurrence` with `event_id` (tec_events row).
	 * - Classic recurrence: `_EventRecurrence` on parent; children may omit it (use post_parent).
	 *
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
		// Events Calendar Pro — Custom Tables provisional / occurrence posts.
		if ( isset( $post->_tec_occurrence ) && is_object( $post->_tec_occurrence ) ) {
			$occ = $post->_tec_occurrence;
			if ( ! empty( $occ->has_recurrence ) && ! empty( $occ->event_id ) ) {
				return 'tec_e:' . (int) $occ->event_id;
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

function decm_rest_validate_pagination_type_or_empty( $param ) {
	return in_array( $param, array( '', 'paged', 'load_more', 'numeric_pagination' ), true );
}

function decm_rest_validate_show_past_or_empty( $param ) {
	$allowed = array( '', 'on', 'off', 'past_events', 'future_events', 'past_future_events', 'both' );
	return in_array( $param, $allowed, true );
}

function decm_rest_validate_cutoff_ongoing_events_or_empty( $param ) {
	$allowed = array( '', 'cut_end_date_reached', 'cut_start_date_reached' );
	return in_array( $param, $allowed, true );
}

function decm_rest_validate_event_selection_or_empty( $param ) {
	$allowed = array(
		'',
		'all_event',
		'custom_event',
		'specific_events',
		'featured_events',
		'use_current_loop',
		'use_current_loop_series',
		'related_event',
	);
	return in_array( $param, $allowed, true );
}

function decm_rest_validate_date_selection_type_or_empty( $param ) {
	$allowed = array(
		'',
		'none',
		'date_range',
		'relative_date',
	);
	return in_array( $param, $allowed, true );
}

function decm_rest_validate_related_event_checkbox_or_empty( $param ) {
	$allowed = array(
		'',
		'same_venue',
		'same_org',
		'same_instructor',
		'same_tag',
		'same_cate',
		'related_event_by_series',
	);
	return in_array( $param, $allowed, true );
}

function decm_rest_validate_future_past_or_empty( $param ) {
	$allowed = array( '', 'Past', 'Upcoming' );
	return in_array( $param, $allowed, true );
}

function decm_rest_validate_link_target_or_empty( $param ) {
	return in_array( $param, array( '', '_blank', '_self' ), true );
}

function decm_rest_validate_timezone_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( ! is_string( $param ) ) {
		return false;
	}
	$param = trim( $param );
	if ( $param === '' ) {
		return true;
	}
	// Accept UTC offsets like UTC+1 / UTC-2.
	if ( preg_match( '/^UTC\+?\d+$/', $param ) || preg_match( '/^UTC-\d+$/', $param ) ) {
		return true;
	}
	// Accept PHP timezone identifiers like "America/New_York".
	if ( ! preg_match( '/^[A-Za-z_]+\/[A-Za-z_]+$/', $param ) ) {
		return false;
	}
	try {
		new DateTimeZone( $param );
		return true;
	} catch ( Exception $e ) {
		return false;
	}
}

function decm_rest_validate_month_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( ! is_string( $param ) ) {
		return false;
	}
	$param = trim( $param );
	if ( $param === '' ) {
		return true;
	}
	if ( in_array( $param, array( 'current', 'next' ), true ) ) {
		return true;
	}
	return (bool) preg_match( '/^\d{4}-\d{2}$/', $param );
}

function decm_rest_validate_day_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( ! is_string( $param ) ) {
		return false;
	}
	$param = trim( $param );
	if ( $param === '' ) {
		return true;
	}
	$valid_weekdays = array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );
	$tokens         = array_filter( array_map( 'trim', explode( ',', $param ) ) );
	foreach ( $tokens as $t ) {
		$day = trim( str_replace( 'day-', '', $t ) );
		if ( preg_match( '/^\d{1,2}$/', $day ) ) {
			continue;
		}
		if ( ! in_array( $day, $valid_weekdays, true ) ) {
			return false;
		}
	}
	return true;
}

function decm_rest_validate_time_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( ! is_string( $param ) ) {
		return false;
	}
	$param = trim( $param );
	if ( $param === '' ) {
		return true;
	}
	// Accept "HH:MM", "HH:MM:SS", and simple variants.
	return (bool) preg_match( '/^\d{1,2}(:\d{2}){0,2}(?:\s*[AaPp][Mm])?$/', $param );
}

function decm_rest_validate_date_like_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( ! is_string( $param ) ) {
		return false;
	}
	$param = trim( $param );
	if ( $param === '' ) {
		return true;
	}
	// Allow common ISO-like date strings: digits, - T : and space.
	return (bool) preg_match( '/^[0-9T:\-\s]{6,40}$/', $param );
}

/**
 * REST validator for Events Feed image_size parameter.
 *
 * @param mixed $param Request value.
 * @return bool
 */
function decm_rest_validate_image_size_or_empty( $param ) {
	if ( $param === '' || $param === null ) {
		return true;
	}
	if ( ! is_string( $param ) ) {
		return false;
	}
	$sanitized = decm_sanitize_event_image_size( $param );
	return $sanitized === sanitize_key( $param ) || 'full' === $sanitized;
}

add_action('rest_api_init', 'register_custom_event_api_endpoint');

function register_custom_event_api_endpoint()
{
    $on_off_flags = array(
        'eventdetails',
        'showtime',
        'show_timezone',
        'enable_category_links',
        'enable_tag_links',
        'enable_organizer_link',
        'enable_venue_link',
        'show_recurring_event',
        'show_postponed_canceled_event',
        'show_virtual_events',
        'show_hybrid_event',
        'featured_events',
        'venue',
        'location',
        'categories',
        'tags',
        'excerpt',
        'thumb',
        'Show_purchase_now',
        'show_place_left_tickets',
        'show_place_left_rsvp',
        'show_respond_now',
        'show_location_state',
        'show_location',
        'location_country',
        'show_postal_code_before_locality',
        'location_locality',
        'location_street_address',
        'show_location_state_comma',
        'location_street_comma',
        'location_postal_code_comma',
        'location_locality_comma',
        'location_country_comma',
        'location_postal_code',
        'month_with_heading',
        'button_make_fullwidth',
    );

    $true_false_flags = array(
        'disable_event_title_link',
        'disable_event_image_link',
        'disable_event_button_link',
        'show_pagination',
        'schema',
        'dec-eventfeed-recurring',
    );

    $csv_int_flags = array(
        'included_categories',
        'included_tags',
        'event_selection_cat',
        'event_selection_org',
        'event_selection_instructor',
        'event_selection_venue',
        'event_selection_series',
        'event_selection_tag',
        'dec-eventfeed-tag',
        'dec-eventfeed-venue',
        'dec-eventfeed-year',
        'dec-eventfeed-organizer',
        'dec-eventfeed-instructor',
    );

    $non_negative_int_flags = array(
        'events_count',
        'limit_recurring_count',
        'event_ofset_number',
        'page',
        'per_page',
        'already_loaded',
        'thumbwidth',
        'thumbheight',
        'columns',
    );

    $positive_int_flags = array(
        'thumbwidth',
        'thumbheight',
    );

    $float_flags = array(
        'EventcostMin',
        'EventcostMax',
    );

    $args = array(
        'cat' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'month' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_month_or_empty',
        ),
        'event_order' => array(
            'required'          => false,
            'sanitize_callback' => 'decm_rest_sanitize_event_order',
            'validate_callback' => 'decm_rest_validate_event_order_or_empty',
        ),
        'orderby' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_orderby_or_empty',
        ),
        'show_past' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_show_past_or_empty',
        ),
        'pagination_type' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_pagination_type_or_empty',
        ),
        'pagination_type_tablet' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_pagination_type_or_empty',
        ),
        'pagination_type_phone' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_pagination_type_or_empty',
        ),
        'pagination_type_phone_wide' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_pagination_type_or_empty',
        ),
        'pagination_type_tablet_wide' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_pagination_type_or_empty',
        ),
        'pagination_type_widescreen' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_pagination_type_or_empty',
        ),
        'pagination_type_ultra_wide' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_pagination_type_or_empty',
        ),
        'cutoff_ongoing_events' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_cutoff_ongoing_events_or_empty',
        ),
        'custom_tag_link_target' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_link_target_or_empty',
        ),
        'show_timezone_abb' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_timezone_or_empty',
        ),
        'time' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'organizer' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_csv_ints_or_empty',
        ),
        'price' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_float_or_empty',
        ),
        'date_format' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'view_more_text' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'event_selection' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_event_selection_or_empty',
        ),
        'related_event_checkbox' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_related_event_checkbox_or_empty',
        ),
        'date_selection_type' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_date_selection_type_or_empty',
        ),
        'startdatepicker' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_date_like_or_empty',
        ),
        'enddatepicker' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_date_like_or_empty',
        ),
        'EventstartDate' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_date_like_or_empty',
        ),
        'EventendDate' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_date_like_or_empty',
        ),
        'dec-eventfeed-future-past' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_future_past_or_empty',
        ),
        'dec-eventfeed-status' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_csv_status_or_empty',
        ),
        'dec-filter-search' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'search_search_criteria' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'search_description_logic' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'dec-eventfeed-month' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_month_or_empty',
        ),
        'dec-eventfeed-day' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_day_or_empty',
        ),
        'dec-eventfeed-time' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_time_or_empty',
        ),
        'dec-eventfeed-city' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'dec-eventfeed-state' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'dec-eventfeed-country' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'dec-eventfeed-address' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'location_detail_label' => array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_string_or_empty',
        ),
        'image_size' => array(
            'required'          => false,
            'sanitize_callback' => 'decm_sanitize_event_image_size',
            'validate_callback' => 'decm_rest_validate_image_size_or_empty',
        ),
        'included_event_ids' => array(
            'required'          => false,
            'sanitize_callback' => 'decm_sanitize_included_event_ids_param',
            'validate_callback' => 'decm_rest_validate_included_event_ids_or_empty',
        ),
        // Remaining keys are validated via group arrays below.
    );

    foreach ( $on_off_flags as $key ) {
        $args[ $key ] = array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_on_off_or_empty',
        );
    }

    foreach ( $true_false_flags as $key ) {
        $args[ $key ] = array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_true_false_or_empty',
        );
    }

    foreach ( $csv_int_flags as $key ) {
        $args[ $key ] = array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_csv_ints_or_empty',
        );
    }

    foreach ( $float_flags as $key ) {
        $args[ $key ] = array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_float_or_empty',
        );
    }

    foreach ( $non_negative_int_flags as $key ) {
        $args[ $key ] = array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_non_negative_int_or_empty',
        );
    }

    foreach ( $positive_int_flags as $key ) {
        $args[ $key ] = array(
            'required' => false,
            'validate_callback' => 'decm_rest_validate_positive_int_or_empty',
        );
    }

    register_rest_route('custom/v1', '/events', array(
        'methods' => 'GET',
        'callback' => 'get_custom_event_data',
        'permission_callback' => 'decm_rest_permission_builder_data',
        'args' => $args,
    ));
}
function dateTimeSeparator()
{
    if (is_plugin_active('the-events-calendar/the-events-calendar.php')) {
        return  tribe_get_option('dateTimeSeparator', __(' @ ', 'decm-divi-event-calendar-module'));
    } else {
        return "";
    }
}
add_action('rest_api_init', function () {
    register_rest_route('divi-event-calendar/v1', '/series', array(
        'methods'             => 'GET',
        'callback'            => 'decm_rest_get_event_series',
        'permission_callback' => 'decm_rest_permission_event_series',
    ));
});

/**
 * REST: event series for module settings checkboxes.
 *
 * @return WP_REST_Response
 */
function decm_rest_get_event_series() {
    if ( ! function_exists( 'decm_event_display_series_available' ) || ! decm_event_display_series_available() ) {
        return rest_ensure_response(
            array(
                'available' => false,
                'series'    => array(),
            )
        );
    }

    $series = array();

    foreach ( decm_event_display_get_series_options() as $option ) {
        $series[] = array(
            'id'    => $option['id'],
            'title' => $option['label'],
        );
    }

    return rest_ensure_response(
        array(
            'available' => ! empty( $series ),
            'series'    => $series,
        )
    );
}

/**
 * Get all venue IDs associated with an event
 * 
 * @param int $event_id The event ID
 * @return array Array of venue IDs
 */
function tribe_get_venue_ids($event_id)
{
    $venue_ids = [];

    // First check the primary venue (standard TEC field)
    $primary_venue_id = tribe_get_venue_id($event_id);
    if ($primary_venue_id) {
        $venue_ids[] = $primary_venue_id;
    }

    // Check for additional venues (used in some add-ons like Events Calendar Pro)
    $additional_venues = get_post_meta($event_id, '_EventVenueID', false);

    // Combine and remove duplicates
    if (is_array($additional_venues)) {
        $venue_ids = array_merge($venue_ids, $additional_venues);
    }

    // Filter out empty values and ensure unique IDs
    $venue_ids = array_filter(array_unique(array_map('intval', $venue_ids)));

    return $venue_ids;
}
// function timeRangeSeparator()
// {
//     if (is_plugin_active('the-events-calendar/the-events-calendar.php')) {
//         return  tribe_get_option('timeRangeSeparator', ' - ');
//     } else {
//         return "";
//     }
// }


// function get_icon_list($icon_list = array())
// {
//     $escapedHtmlAttr = array();
//     foreach ((array) $icon_list as $icon_html) {
//         $escapedHtmlAttr[] = esc_attr($icon_html);
//     }
//     return json_encode($escapedHtmlAttr); //phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
// }
// function get_organizer_data_id()
// {
//     $decm_organizerDataID = array();
//     $organizers = tribe_get_organizers();
//     foreach ((array) $organizers as $organizer) {
//         $decm_organizerDataID[] = $organizer->ID;
//     }
//     return $decm_organizerDataID;
// };
// function get_organizer_data_name()
// {
//     if (is_plugin_active('the-events-calendar/the-events-calendar.php')) {
//         $decm_organizerDataName = array();
//         $organizers = tribe_get_organizers();
//         foreach ((array) $organizers as $organizer) {
//             $decm_organizerDataName[] = $organizer->post_title;
//         }
//         return $decm_organizerDataName;
//     } else {
//         return "";
//     }
// }
// function get_venue_data_id()
// {
//     if (is_plugin_active('the-events-calendar/the-events-calendar.php')) {
//         $decm_venueDataID = array();
//         $venues = tribe_get_venues();
//         foreach ((array) $venues as $venue) {
//             $decm_venueDataID[] = $venue->ID;
//         }
//         return $decm_venueDataID;
//     } else {
//         return "";
//     }
// }
// function isValid($prop)
// {
//     return ($prop !== 'false');
// }
// function get_venue_data_name()
// {
//     if (is_plugin_active('the-events-calendar/the-events-calendar.php')) {
//         $decm_venueData = array();
//         $venues = tribe_get_venues();
//         foreach ((array) $venues as $venue) {
//             $venue_status = $venue->post_status;
//             if ($venue_status == 'publish') {
//                 $decm_venueData[] = $venue->post_title;
//             }
//         }
//         return $decm_venueData;
//     } else {
//         return "";
//     }
// }

// function get_location_data_id()
// {
//     if (is_plugin_active('the-events-calendar/the-events-calendar.php')) {
//         $decm_locationDataID = array();
//         $venues = tribe_get_venues();
//         foreach ((array) $venues as $venue) {
//             $decm_venueData[] = $venue->ID;
//         }
//         return $decm_venueData;
//     } else {
//         return "";
//     }
// }
// function get_eventSeries_data_id()
// {
//     $decm_venueData = array();
//     $decm_locationDataID = array(
//         'posts_per_page' => -1,

//         'post_type' => 'tribe_events',
//     );

//     $venues = tribe_get_events($decm_locationDataID);
//     $decm_venueData1 = array();
//     foreach ((array) $venues as $venue) {

//         $url = $venue->guid;
//         preg_match("/&?p=([^&]+)/", $url, $matches);
//         //  $series_id = $matches[1]; 
//         if (!empty($matches[1])) {
//             $series_id = $matches[1];
//         } else {
//             $series_id = $venue->ID;
//         }

//         $decm_venueData[] = !function_exists('tribe_is_event_series') ? "" : ((tec_event_series($series_id) != null) ? tec_event_series($series_id) : "");
//     }
//     foreach ((array) $decm_venueData as $venue2) {

//         $decm_venueData1[] = $venue2 != null ? $venue2->ID : "";
//     }
//     $decm_venueData1 = array_filter(array_unique($decm_venueData1));
//     $decm_venueData1 = implode("|", $decm_venueData1);
//     return explode("|", $decm_venueData1);


//     //return tec_event_series(15286);

// }
// function get_content($post_id, $limit, $source = null)
// {

//     //$excerpt = tribe_get_the_content( $more_link_text = null,$strip_teaser = false, $post_id );
//     $excerpt = preg_replace('/\[\/?et_pb.*?\]/', '', get_the_content($more_link_text = null, $strip_teaser = false, $post_id));
//     //	echo $excerpt;
//     //	print_r($excerpt);
//     if ($source == "content") {

//         tribe_get_the_content($more_link_text = null, $strip_teaser = false, $post_id);
//     }

//     if (strlen($excerpt) > $limit) {
//         $excerpt = substr($excerpt, 0, $limit);
//         $excerpt .= '...';
//     }

//     $description = $excerpt;

//     return $description;
// }

// function get_excerpt($post_id, $limit, $source = null)
// {

//     $excerpt = get_the_excerpt($post_id);
//     if ($source == "content") {
//         get_the_content($more_link_text = null, $strip_teaser = false, $post_id);
//     }

//     if (strlen($excerpt) > $limit) {
//         $excerpt = substr($excerpt, 0, $limit);
//         $excerpt .= '...';
//     }

//     return $excerpt;
// }
// function get_events_by_context()
// {
//     $context = 'default';
//     if (is_tax('tribe_events_cat')) {
//         $context = 'category';
//         $term = get_queried_object();
//     } elseif (is_tax('tribe_venue')) {
//         $context = 'venue';
//         $term = get_queried_object();
//     } elseif (is_tax('tribe_organizer')) {
//         $context = 'organizer';
//         $term = get_queried_object();
//     }

//     $args = array(
//         'posts_per_page' => 10,
//     );

//     switch ($context) {
//         case 'category':
//             $args['tax_query'] = array(
//                 array(
//                     'taxonomy' => 'tribe_events_cat',
//                     'field'    => 'term_id',
//                     'terms'    => $term->term_id,
//                 ),
//             );
//             break;

//         case 'venue':
//             $args['venue'] = $term->term_id;
//             break;

//         case 'organizer':
//             $args['organizer'] = $term->term_id;
//             break;

//         default:
//             break;
//     }

//     return tribe_get_events($args);
// }



function get_custom_event_data(WP_REST_Request $request)
{
    $default_atts = array(
        'show_past' => '',
        'cat' => '',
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
        'image_size' => 'full',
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
        'already_loaded' => '0',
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
        'event_selection_cat' => '',
        'event_selection_org' => '',
        'event_selection_instructor' => '',
        'event_selection_venue' => '',
        'event_selection_series' => '',
        'event_selection_tag' => '',
        'included_event_ids' => '',
        'dec-eventfeed-tag' => '',
        'dec-eventfeed-venue' => '',
        'dec-eventfeed-year' => '',
        'dec-eventfeed-month' => '',
        'dec-eventfeed-day' => '',
        'dec-eventfeed-time' => '',
        'EventstartDate' => '',
        'EventendDate' => '',
        'dec-eventfeed-city' => '',        // Filter by city (e.g. "Lahore,Islamabad")
        'dec-eventfeed-state' => '',       // Filter by state (e.g. "Punjab,Sindh")
        'dec-eventfeed-country' => '',       // Filter by state (e.g. "Punjab,Sindh")
        'dec-eventfeed-address' => '',     // Filter by address type ("physical,virtual,hybrid")
        'EventcostMin' => '',              // Minimum event cost (integer)
        'EventcostMax' => '',              // Maximum event cost (integer)
        'dec-eventfeed-future-past' => '', // Filter by time ("Upcoming" or "Past")
        'dec-eventfeed-organizer' => '', // Filter by time ("Upcoming" or "Past")
        'dec-eventfeed-instructor' => '',
        'dec-eventfeed-status' => '', // Filter by time ("Upcoming" or "Past")
        'dec-filter-search' => '', // Filter by time ("Upcoming" or "Past")
        'search_search_criteria' => 'search_content_title',
        'search_description_logic' => 'or',
        'filter_combination_logic' => 'and',
        'dec-eventfeed-recurring' => '', // Filter by time ("Upcoming" or "Past")
        'startdatepicker' => '', // Filter by time ("Upcoming" or "Past")
        'enddatepicker' => '', // Filter by time ("Upcoming" or "Past")
        'date_selection_type' => '', // Filter by time ("Upcoming" or "Past")
        'related_event_checkbox' => '',
        'location_detail_label' => '',
        'button_make_fullwidth' => 'off',

    );

    $atts = [];
    foreach ($default_atts as $key => $value) {
        $atts[$key] = $request->get_param($key) ?? $value;
    }

    // Empty month_with_heading must keep the D4/D5 list default (on), not disable separators.
    if ( '' === (string) ( $atts['month_with_heading'] ?? '' ) || null === $atts['month_with_heading'] ) {
        $atts['month_with_heading'] = 'on';
    } elseif ( function_exists( 'decm_event_display_is_on' ) && decm_event_display_is_on( $atts['month_with_heading'] ) ) {
        $atts['month_with_heading'] = 'on';
    } else {
        $atts['month_with_heading'] = 'off';
    }

    // If module is not in custom selection mode, ignore any saved custom filters.
    // This prevents stale category/tag/venue/org/series values from leaking when switching back to "All Events".
    if ( empty($atts['event_selection']) || $atts['event_selection'] !== 'custom_event' ) {
        $atts['event_selection_cat'] = '';
        $atts['event_selection_tag'] = '';
        $atts['event_selection_org'] = '';
        $atts['event_selection_instructor'] = '';
        $atts['event_selection_venue'] = '';
        $atts['event_selection_series'] = '';
        $atts['dec-eventfeed-category'] = '';
        $atts['dec-eventfeed-tag'] = '';
        $atts['dec-eventfeed-venue'] = '';
        $atts['dec-eventfeed-organizer'] = '';
        $atts['dec-eventfeed-instructor'] = '';
    }

    if ( empty( $atts['event_selection'] ) || 'specific_events' !== $atts['event_selection'] ) {
        $atts['included_event_ids'] = '';
    }

    // event_order: module default, or filter-bar override via dec-eventfeed-order.
    decm_apply_filter_bar_event_order( $atts );
    // Normalize order and image size after filter-bar override.
    $atts['event_order'] = decm_rest_sanitize_event_order( $atts['event_order'] );
    $atts['image_size']  = decm_sanitize_event_image_size( $atts['image_size'] ?? 'full' );

    // Empty show_past must match module default (future only / hide past), not "all events".
    if ( '' === $atts['show_past'] || null === $atts['show_past'] ) {
        $atts['show_past'] = 'future_events';
    }

    $use_or_filter_bar     = decm_event_feed_should_use_or_filter_bar( $atts );
    $saved_filter_bar_atts = $use_or_filter_bar ? decm_event_feed_extract_filter_bar_atts( $atts ) : array();
    
    // Debug: Log the offset parameter specifically
    // Debug logging removed for production
    // error_log("API Request - event_ofset_number: " . $request->get_param('event_ofset_number'));
    // error_log("API Request - atts[event_ofset_number]: " . $atts['event_ofset_number']);
    // error_log("API Request - offset will be: " . (int)$atts['event_ofset_number']);
    // Use event_selection_cat if dec-eventfeed-category is empty or not set
    if (empty($atts['dec-eventfeed-category']) && !empty($atts['event_selection_cat'])) {
        $atts['dec-eventfeed-category'] = $atts['event_selection_cat'];
    }
    // Use event_selection_org if dec-eventfeed-organizer is empty or not set
    if (empty($atts['dec-eventfeed-organizer']) && !empty($atts['event_selection_org'])) {
        $atts['dec-eventfeed-organizer'] = $atts['event_selection_org'];
    }
    if (empty($atts['dec-eventfeed-instructor']) && !empty($atts['event_selection_instructor'])) {
        $atts['dec-eventfeed-instructor'] = $atts['event_selection_instructor'];
    }
    // Use event_selection_venue if dec-eventfeed-venue is empty or not set
    if (empty($atts['dec-eventfeed-venue']) && !empty($atts['event_selection_venue'])) {
        $atts['dec-eventfeed-venue'] = $atts['event_selection_venue'];
    }
    // Use event_selection_tag if dec-eventfeed-tag is empty or not set
    if (empty($atts['dec-eventfeed-tag']) && !empty($atts['event_selection_tag'])) {
        $atts['dec-eventfeed-tag'] = $atts['event_selection_tag'];
    }

    $current_page = max(1, (int)($atts['page'] ?? 1));
    $initial_events_count = (int)$atts['events_count'];
    $loadmore_perpage = (int)$atts['per_page'];

    // Process filter parameters for IDs
    $category_ids = !empty($atts['dec-eventfeed-category'])
        ? array_map('intval', explode(',', $atts['dec-eventfeed-category']))
        : [];

    $tag_ids = !empty($atts['dec-eventfeed-tag'])
        ? array_map('intval', explode(',', $atts['dec-eventfeed-tag']))
        : [];

    $venue_ids = !empty($atts['dec-eventfeed-venue'])
        ? array_map('intval', explode(',', $atts['dec-eventfeed-venue']))
        : [];

    $organizer_ids = !empty($atts['dec-eventfeed-organizer'])
        ? array_map('intval', explode(',', $atts['dec-eventfeed-organizer']))
        : [];
    $instructor_ids = ! empty( $atts['dec-eventfeed-instructor'] )
        ? array_map( 'intval', explode( ',', $atts['dec-eventfeed-instructor'] ) )
        : array();
    $series_ids = !empty($atts['event_selection_series'])
        ? array_map('intval', explode(',', $atts['event_selection_series']))
        : [];

    $status_values = !empty($atts['dec-eventfeed-status'])
        ? array_map('sanitize_text_field', explode(',', $atts['dec-eventfeed-status']))
        : [];
    $allowed_statuses = ['canceled', 'postponed'];
    $status_values = array_intersect($status_values, $allowed_statuses);

    $search_query = !empty($atts['dec-filter-search'])
        ? sanitize_text_field($atts['dec-filter-search'])
        : '';

    $year_filters = !empty($atts['dec-eventfeed-year']) ? array_map('intval', explode(',', $atts['dec-eventfeed-year'])) : [];
    $month_filter = !empty($atts['dec-eventfeed-month']) ? $atts['dec-eventfeed-month'] : null;
    $day_filter_days = decm_parse_day_of_week_filter( $atts['dec-eventfeed-day'] ?? '' );
    $time_filter = !empty($atts['dec-eventfeed-time']) ? $atts['dec-eventfeed-time'] : null;
    $city_filters = !empty($atts['dec-eventfeed-city']) ? array_map('trim', explode(',', $atts['dec-eventfeed-city'])) : [];
    $state_filters = !empty($atts['dec-eventfeed-state']) ? array_map('trim', explode(',', $atts['dec-eventfeed-state'])) : [];
    $country_filters = !empty($atts['dec-eventfeed-country']) ? array_map('trim', explode(',', $atts['dec-eventfeed-country'])) : [];
    $address_filters = !empty($atts['dec-eventfeed-address']) ? array_map('trim', explode(',', $atts['dec-eventfeed-address'])) : [];

    // print_r($address_filters) ;die;
    $cost_min = !empty($atts['EventcostMin']) ? floatval($atts['EventcostMin']) : null;
    $cost_max = !empty($atts['EventcostMax']) ? floatval($atts['EventcostMax']) : null;
    
    // Process show_past parameter and map it to time_period logic
    // Priority: Filter value first, then module setting
    $time_period = null;
    if (!empty($atts['dec-eventfeed-future-past'])) {
        $time_period = $atts['dec-eventfeed-future-past'];
    } elseif ( ! empty( $atts['show_past'] ) ) {
        switch ( $atts['show_past'] ) {
            case 'past_events':
                $time_period = 'Past';
                break;
            case 'future_events':
                $time_period = 'Upcoming';
                break;
            case 'off':
                // Legacy yes/no: hide past = upcoming only.
                $time_period = 'Upcoming';
                break;
            case 'on':
            case 'past_future_events':
            case 'both':
            default:
                $time_period = null; // Show both past and future
                break;
        }
    }

    // Normalize "now" once (site timezone, not server)
    $now_ts    = current_time('timestamp');   // integer epoch in WP tz
    $now_mysql = current_time('mysql');       // 'Y-m-d H:i:s' in WP tz
    $cutoff    = $atts['cutoff_ongoing_events'] ?: 'cut_end_date_reached'; // default
    
    // $date_range_filter = !empty($atts['dec-eventfeed-date-range']) ? explode(',', $atts['dec-eventfeed-date-range']) : [];

    $args = [
        'post_status'      => 'publish',
        'posts_per_page'   => -1,
        'fields'           => 'ids',
        'orderby'          => $atts['orderby'],
        'order'            => ($atts['event_order'] === 'Ascending') ? 'ASC' : 'DESC',
        'meta_query'       => [],
        'tax_query'        => [],

    ];

    // 1. Build tax_query with strict AND logic for multiple taxonomies
    $tax_queries = [];

    // Categories
    if (!empty($category_ids)) {
        $tax_queries[] = [
            'taxonomy' => 'tribe_events_cat',
            'field'    => 'term_id',
            'terms'    => $category_ids,
            'operator' => 'IN', // Always use IN to show events with ANY of the selected categories
        ];
    }

    // Tags
    if (!empty($tag_ids)) {
        $tax_queries[] = [
            'taxonomy' => 'post_tag',
            'field'    => 'term_id',
            'terms'    => $tag_ids,
            'operator' => 'IN', // Always use IN to show events with ANY of the selected tags
        ];
    }

    // Add tax_query with AND relation if multiple taxonomies
    if (!empty($tax_queries)) {
        if (count($tax_queries) > 1) {
            $args['tax_query']['relation'] = 'AND';
            $args['tax_query'] = array_merge($args['tax_query'], $tax_queries);
        } else {
            $args['tax_query'] = $tax_queries;
        }
    }

    // 2. Venue Filter (meta_query)
    if (!empty($venue_ids)) {
        $args['meta_query'][] = [
            'key'     => '_EventVenueID',
            'value'   => $venue_ids,
            'compare' => 'IN', // Use IN for multiple venue IDs
        ];
    }
    if (!empty($status_values)) {
        $args['meta_query'][] = [
            'key'     => '_tribe_events_status',
            'value'   => $status_values,
            'compare' => 'IN', // Use IN for multiple venue IDs
        ];
    }
    if (!empty($search_query)) {
        decm_event_feed_apply_search_to_args( $args, $atts, $search_query );
    }

    // Organizer Filter (ADD THIS SECTION)
    if (!empty($organizer_ids)) {
        // Create a dedicated sub-query for organizers
        $organizer_query = [
            'relation' => 'OR',
            [
                'key' => '_EventOrganizerID',
                'value' => $organizer_ids,
                'compare' => 'IN',
                'type' => 'NUMERIC'
            ]
        ];

        // Add it as a top-level condition
        $args['meta_query'][] = $organizer_query;
    }

    if ( ! empty( $instructor_ids ) && function_exists( 'decm_event_display_get_instructor_meta_key' ) ) {
        $instructor_meta_key = decm_event_display_get_instructor_meta_key();
        if ( ! empty( $instructor_meta_key ) ) {
            $args['meta_query'][] = array(
                'relation' => 'OR',
                array(
                    'key'     => $instructor_meta_key,
                    'value'   => $instructor_ids,
                    'compare' => 'IN',
                    'type'    => 'NUMERIC',
                ),
            );
        }
    }

    // Status filter (add this with your other meta queries)
    // if (!empty($status_values)) {
    //     $status_query = [
    //         'relation' => 'OR',
    //         [
    //             'key' => '_tribe_events_status',
    //             'value' => $status_values,
    //             'compare' => 'IN'
    //         ]
    //     ];

    //     // Only include NOT EXISTS if we're looking for scheduled events
    //     if (in_array('scheduled', $status_values)) {
    //         $status_query[] = [
    //             'key' => '_tribe_events_status',
    //             'compare' => 'NOT EXISTS'
    //         ];
    //     }

    //     $args['meta_query'][] = $status_query;
    // }

    // 1. Year Filter (supports multiple years)
    if (!empty($year_filters)) {
        $year_queries = [];
        foreach ($year_filters as $year) {
            $year_queries[] = [
                'key'     => '_EventStartDate',
                'value'   => $year,
                'compare' => 'LIKE',
                'type'    => 'DATETIME',
            ];
        }
        $args['meta_query'][] = count($year_queries) > 1
            ? array_merge(['relation' => 'OR'], $year_queries)
            : $year_queries[0];
    }

    // 2. Month Filter (01-12)
    if ($month_filter) {
        $args['meta_query'][] = [
            'key' => '_EventStartDate',
            'value' => '-' . $month_filter . '-', // Format as -MM-
            'compare' => 'LIKE',
            'type' => 'DATETIME'
        ];
    }

    // Day-of-week filter is applied in PHP after the query (see array_filter below).

    // 4. Time of Day Filter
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

    // 5. Date Range Filter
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
    // 5. Date Range Filter using startdatepicker and enddatepicker
    if ( ! empty( $atts['startdatepicker'] ) && ! empty( $atts['enddatepicker'] ) && ( $atts['date_selection_type'] ?? '' ) === 'date_range' ) {
        $start_date = date('Y-m-d', strtotime($atts['startdatepicker']));
        $end_date   = date('Y-m-d', strtotime($atts['enddatepicker']));

        $args['meta_query'][] = [
            'key'     => '_EventStartDate',
            'value'   => $start_date,
            'compare' => '>=',
            'type'    => 'DATETIME',
        ];

        $args['meta_query'][] = [
            'key'     => '_EventEndDate',
            'value'   => $end_date,
            'compare' => '<=',
            'type'    => 'DATETIME',
        ];
    }

    // 1. City Filter (updated to work with venue relationship)
    if (!empty($city_filters)) {
        // First get venue IDs that match the cities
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
            // If no venues match, return no events
            $args['meta_query'][] = [
                'key' => '_EventVenueID',
                'value' => '0',
                'compare' => '='
            ];
        }
    }

    // 2. State Filter (updated to work with venue relationship)
    if (!empty($state_filters)) {
        // First get venue IDs that match the states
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
            // If no venues match, return no events
            $args['meta_query'][] = [
                'key' => '_EventVenueID',
                'value' => '0',
                'compare' => '='
            ];
        }
    }
    // 2. country Filter (updated to work with venue relationship)
    if (!empty($country_filters)) {
        // First get venue IDs that match the states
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
            // If no venues match, return no events
            $args['meta_query'][] = [
                'key' => '_EventVenueID',
                'value' => '0',
                'compare' => '='
            ];
        }
    }

    // 3. Address Type Filter (physical/virtual/hybrid)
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

    // 4. Cost Range Filter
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

    // 5. Upcoming/Past Filter (respect cutoff properly)
    if ($time_period) {
        if ($time_period === 'Upcoming') {
            if ($cutoff === 'cut_end_date_reached') {
                // Show future + ongoing (until they end)
                $args['meta_query'][] = [
                    'key'     => '_EventEndDate',
                    'value'   => $now_mysql,
                    'compare' => '>=',
                    'type'    => 'DATETIME',
                ];
            } else { // cut_start_date_reached
                // Only events that haven't started yet
                $args['meta_query'][] = [
                    'key'     => '_EventStartDate',
                    'value'   => $now_mysql,
                    'compare' => '>',
                    'type'    => 'DATETIME',
                ];
            }
        } elseif ($time_period === 'Past') {
            if ($cutoff === 'cut_end_date_reached') {
                // Only events that have ended
                $args['meta_query'][] = [
                    'key'     => '_EventEndDate',
                    'value'   => $now_mysql,
                    'compare' => '<',
                    'type'    => 'DATETIME',
                ];
            } else { // cut_start_date_reached
                // Consider event "past" once it starts
                $args['meta_query'][] = [
                    'key'     => '_EventStartDate',
                    'value'   => $now_mysql,
                    'compare' => '<=',
                    'type'    => 'DATETIME',
                ];
            }
        }
    }

    // Update the meta query relation if needed
    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND';
    }

    // if ($atts['show_past'] === 'past_events') {
    //     // Divi 4 logic: Past events include ended and ongoing (if cutoff allows)
    //     if ($atts['cutoff_ongoing_events'] === 'cut_end_date_reached') {
    //         // Show events that ended in the past or are ongoing (start <= now <= end)
    //         $args['meta_query'][] = [
    //             'relation' => 'OR',
    //             [
    //                 'key'     => '_EventEndDate',
    //                 'value'   => $now,
    //                 'compare' => '<=',
    //                 'type'    => 'DATETIME'
    //             ],
    //             [
    //                 'relation' => 'AND',
    //                 [
    //                     'key'     => '_EventStartDate',
    //                     'value'   => $now,
    //                     'compare' => '<=',
    //                     'type'    => 'DATETIME'
    //                 ],
    //                 [
    //                     'key'     => '_EventEndDate',
    //                     'value'   => $now,
    //                     'compare' => '>=',
    //                     'type'    => 'DATETIME'
    //                 ]
    //             ]
    //         ];
    //     } else {
    //         // cut_start_date_reached: Only show events that ended before now
    //         $args['meta_query'][] = [
    //             'key'     => '_EventEndDate',
    //             'value'   => $now,
    //             'compare' => '<=',
    //             'type'    => 'DATETIME'
    //         ];
    //     }
    // } elseif ($atts['show_past'] === 'future_events') {
    //     // Divi 4 logic: Future events include not started and ongoing (if cutoff allows)
    //     if ($atts['cutoff_ongoing_events'] === 'cut_end_date_reached') {
    //         // Show events that will end in the future or are ongoing (start <= now <= end)
    //         $args['meta_query'][] = [
    //             'relation' => 'OR',
    //             [
    //                 'key'     => '_EventEndDate',
    //                 'value'   => $now,
    //                 'compare' => '>',
    //                 'type'    => 'DATETIME'
    //             ],
    //             [
    //                 'relation' => 'AND',
    //                 [
    //                     'key'     => '_EventStartDate',
    //                     'value'   => $now,
    //                     'compare' => '<=',
    //                     'type'    => 'DATETIME'
    //                 ],
    //                 [
    //                     'key'     => '_EventEndDate',
    //                     'value'   => $now,
    //                     'compare' => '>=',
    //                     'type'    => 'DATETIME'
    //                 ]
    //             ]
    //         ];
    //     } else {
    //         // cut_start_date_reached: Only show events that have not started yet
    //         $args['meta_query'][] = [
    //             'key'     => '_EventStartDate',
    //             'value'   => $now,
    //             'compare' => '>',
    //             'type'    => 'DATETIME'
    //         ];
    //     }
    // }
    // For 'past_future_events', do not filter in meta_query, filter after fetching events below

    // 4. Other meta queries (postponed, virtual, etc.)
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

    // if ($atts['show_hybrid_event'] === 'off') {
    //     $args['meta_query'][] = array(
    //         'relation' => 'OR',
    //         array(
    //             'key' => '_tribe_virtual_events_type',
    //             'compare' => 'NOT EXISTS'
    //         ),
    //         array(
    //             'key' => '_tribe_virtual_events_type',
    //             'value' => 'hybrid',
    //             'compare' => '!='
    //         )
    //     );
    // }

    if ($atts['event_selection'] === 'featured_events') {
        $args['meta_query'][] = array(
            'key' => '_tribe_featured',
            'value' => '1'
        );
    }

    if ($atts['show_recurring_event'] === 'off') {
        $args['meta_query'][] = array(
            'key' => '_EventRecurrence',
            'compare' => 'NOT EXISTS'
        );
    }
    if ($series_ids) {
        global $wpdb;
        // Series are Events Calendar Pro only; the table is absent on free installs.
        $table = decm_get_series_relationships_table_name();

        // or wherever your IDs come from
        $event_ids = [];

        if (!empty($series_ids) && '' !== $table) {
            // Create a placeholder string for SQL IN clause
            $placeholders = implode(',', array_fill(0, count($series_ids), '%d'));

            // Table name comes from trusted source (class method), validate and escape
            $table_escaped = esc_sql($table);
            // Build query with placeholders - placeholders are safe (generated from array_fill)
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            $prepared_query = $wpdb->prepare(
                "SELECT event_post_id FROM {$table_escaped} WHERE series_post_id IN ($placeholders)",
                ...$series_ids
            );
            // phpcs:enable
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $results = $wpdb->get_results($prepared_query);

            $event_ids = array_column($results, 'event_post_id');
        }

        if (!empty($event_ids)) {
            $args['post__in'] = $event_ids;
        } else {
            $args['post__in'] = [0]; // fallback to no results
        }
    }

    decm_apply_specific_event_ids_to_query_args( $args, $atts );

    if ( function_exists( 'decm_event_display_apply_dynamic_event_selection_args' ) ) {
        decm_event_display_apply_dynamic_event_selection_args( $args, $atts );
    }

    // $eventid = get_the_ID();
    // if ($atts['event_selection'] === 'related_event' && !empty($atts['related_event_checkbox']) && !empty($eventid)) {
    //     $event_id = get_the_ID();
    //     $related_checkbox = $atts['related_event_checkbox'];

    //     if ($related_checkbox === 'same_venue') {
    //         $venue_id = get_post_meta($event_id, '_EventVenueID', true);
    //         if ($venue_id) {
    //             $args['meta_query'][] = [
    //                 'key'     => '_EventVenueID',
    //                 'value'   => $venue_id,
    //                 'compare' => '='
    //             ];
    //         }
    //     } elseif ($related_checkbox === 'same_org') {
    //         $org_id = get_post_meta($event_id, '_EventOrganizerID', true);
    //         if ($org_id) {
    //             $args['meta_query'][] = [
    //                 'key'     => '_EventOrganizerID',
    //                 'value'   => $org_id,
    //                 'compare' => '='
    //             ];
    //         }
    //     } elseif ($related_checkbox === 'same_tag') {
    //         $tags = get_the_terms($event_id, 'post_tag');
    //         if (!empty($tags) && !is_wp_error($tags)) {
    //             $tag_ids = array_map(function($tag) {
    //                 return $tag->term_id;
    //             }, $tags);

    //             $args['tax_query'][] = [
    //                 'taxonomy' => 'post_tag',
    //                 'field'    => 'term_id',
    //                 'terms'    => $tag_ids,
    //                 'operator' => 'IN'
    //             ];

    //             // Ensure proper relation if needed
    //             if (!empty($args['tax_query']) && count($args['tax_query']) > 1) {
    //                 $args['tax_query']['relation'] = 'AND';
    //             }
    //         }
    //     }
    // }

    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND'; // Explicitly set top-level relation
    }

    $args      = decm_event_feed_apply_query_limit( $args, $atts );
    $event_ids = decm_event_feed_fetch_event_ids( $args, $atts, $time_period, $now_mysql );

    if (empty($event_ids)) {
        $events = [];
    } else {
        $events = decm_event_feed_hydrate_events( $event_ids );
    }

    // If still empty, use direct ID mapping
    if (empty($events) && !empty($event_ids)) {
        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($event_ids), '%d'));
        // Build query with placeholders - placeholders are safe (generated from array_fill)
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        $prepared_query = $wpdb->prepare(
            "SELECT * FROM {$wpdb->posts} WHERE ID IN ($placeholders) AND post_type = 'tribe_events' AND post_status NOT IN ('trash','auto-draft')",
            ...$event_ids
        );
        // phpcs:enable
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $events = $wpdb->get_results($prepared_query);
    }
    if (empty($events)) {
        $events = [];
    }
    // print_r($events);
    // die;

    // Only post-filter ongoing events in "both" mode (no time_period)
    if ( $use_or_filter_bar ) {
        decm_event_feed_restore_filter_bar_atts( $atts, $saved_filter_bar_atts );
    }

    $recurring_per_series_counts = array();

    $filtered_events = array_filter($events, function ($event) use ($atts, &$recurring_per_series_counts, $now_ts, $time_period, $cutoff, $day_filter_days, $use_or_filter_bar) {
        // Recurring cap: per logical series (CT event_id or classic parent), not one global count.
        $series_key = decm_event_display_recurrence_series_group_key( $event );
        $limit      = (int) $atts['limit_recurring_count'];
        if ( $series_key !== '' && $limit > 0 ) {
            $seen = $recurring_per_series_counts[ $series_key ] ?? 0;
            if ( $seen >= $limit ) {
                return false;
            }
            $recurring_per_series_counts[ $series_key ] = $seen + 1;
        }

        $start = strtotime(get_post_meta($event->ID, '_EventStartDate', true));
        $end   = strtotime(get_post_meta($event->ID,   '_EventEndDate',   true));

        // Enforce Upcoming/Past in PHP as well — tribe_get_events/ORM may not always apply meta_query dates.
        if ( $time_period === 'Upcoming' ) {
            $cut = $cutoff ?: 'cut_end_date_reached';
            if ( $cut === 'cut_end_date_reached' ) {
                if ( $end && $end < $now_ts ) {
                    return false;
                }
            } elseif ( $start && $start <= $now_ts ) {
                return false;
            }
        } elseif ( $time_period === 'Past' ) {
            $cut = $cutoff ?: 'cut_end_date_reached';
            if ( $cut === 'cut_end_date_reached' ) {
                if ( $end && $end >= $now_ts ) {
                    return false;
                }
            } elseif ( ! $start || $start > $now_ts ) {
                return false;
            }
        } elseif ( $atts['cutoff_ongoing_events'] === 'cut_start_date_reached' ) {
            // BOTH mode: only apply cutoff if we want to HIDE ongoing once they start.
            if ( $start && $end && $start <= $now_ts && $now_ts <= $end ) {
                return false;
            }
        }

        if ( $use_or_filter_bar ) {
            if ( ! decm_event_feed_event_matches_filter_bar( $event->ID, $atts, 'or' ) ) {
                return false;
            }
        } elseif ( ! decm_event_matches_day_of_week_filter( $event->ID, $day_filter_days ) ) {
            return false;
        }

        return true;
    });

    // === FINAL SORT → BASE OFFSET → PAGINATE (correct order) ===

    // 1) Sort FIRST (by EventStartDate) using your event_order
    usort($filtered_events, function ($a, $b) use ($atts) {
        $a_date = get_post_meta($a->ID, '_EventStartDate', true);
        $b_date = get_post_meta($b->ID, '_EventStartDate', true);

        $a_ts = $a_date ? strtotime($a_date) : 0;
        $b_ts = $b_date ? strtotime($b_date) : 0;

        if ($atts['event_order'] === 'Ascending') {
            return $a_ts <=> $b_ts;
        }
        return $b_ts <=> $a_ts;
    });

    // 2) Apply the base offset AFTER sorting (pre-pagination)
    $base_offset = max(0, (int) $atts['event_ofset_number']); // keep misspelling to match front-end param
    $error_context = "After sort: " . count($filtered_events) . ", base_offset: " . $base_offset;
    // Debug logging removed for production
    // error_log($error_context);

    $dataset = $base_offset > 0
        ? array_slice($filtered_events, $base_offset)
        : $filtered_events;

    // Debug logging removed for production
    // error_log("Dataset after base offset: " . count($dataset));

    // 3) Paginate on the already-offset dataset
    $initial_events_count = (int) $atts['events_count'];  // first page (or per-page for 'paged')
    $paged                = decm_event_feed_paginate_dataset( $dataset, $atts );
    $paginated_events     = $paged['events'];
    $total_pages          = $paged['total_pages'];
    $current_page         = $paged['current_page'];
    $total_events         = $paged['total_events'];

    // Debug logging removed for production
    // error_log(sprintf(
    //     "Paging summary — total(after offset): %d | total_pages: %d | current_page: %d | page_count: %d",
    //     $total_events, $total_pages, $current_page, count($paginated_events)
    // ));

    // Get meta data for paginated events
    $all_meta = [];
    foreach ($paginated_events as $event) {
        if ($event instanceof WP_Post && $event->ID) {
            $all_meta[$event->ID] = get_post_meta($event->ID);
        }
    }


    $events_data = array_map(function ($event) use ($atts, $all_meta) {
        $meta = $all_meta[$event->ID];
    
        // ---- RAW META DATES (no TEC functions) ----
        $event_start_raw = $meta['_EventStartDate'][0] ?? '';
        $event_end_raw   = $meta['_EventEndDate'][0] ?? '';
        
        // If meta is empty, try direct get_post_meta as fallback
        if (empty($event_start_raw)) {
            $event_start_raw = get_post_meta($event->ID, '_EventStartDate', true);
        }
        if (empty($event_end_raw)) {
            $event_end_raw = get_post_meta($event->ID, '_EventEndDate', true);
        }
    
        // Timestamps from meta (no localization)
        $start_ts = $event_start_raw ? strtotime($event_start_raw) : null;
        $end_ts   = $event_end_raw ? strtotime($event_end_raw) : null;
    
        // Human labels — month_seprater stays English (used as sort/group key)
        $event_date           = $start_ts ? date_i18n('F j, Y', $start_ts) : '';
        $event_month_seprater = $start_ts ? date('F Y', $start_ts) : '';
        $event_day            = $start_ts ?: 0;                    // numeric timestamp
        $event_year           = $start_ts ? date('Y', $start_ts) : '';
        $event_month          = $start_ts ? date_i18n('F', $start_ts) : '';
        $event_time           = ($start_ts && $end_ts)
            ? date('g:i a', $start_ts) . ' - ' . date('g:i a', $end_ts)
            : '';

        // ISO strings for JS (Moment/Day.js-friendly)
        $event_start_iso = $start_ts ? date('c', $start_ts) : '';
        $event_end_iso   = $end_ts ? date('c', $end_ts) : '';
    
        // Timezone label — use exact same logic as original template
        $set_timezone = '';
        if (class_exists('Tribe__Events__Timezones')) {
            // Use the same logic as the original template
            if ($atts['show_timezone_abb'] == 'off') {
                $set_timezone = ' ' . Tribe__Events__Timezones::get_event_timezone_string($event->ID);
            } else {
                $set_timezone = ' ' . Tribe__Events__Timezones::get_event_timezone_abbr($event->ID);
            }
        }
    
        // (Leave everything else from your original function unchanged below this line)
        $event_image_link = decm_get_event_featured_image_url( $event->ID, $atts );
    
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
    
                // ----- TICKETS/RSVP (kept as-is; uses TEC) -----
        $ticket = '';
        $rsvp   = '';
        if (class_exists('Tribe__Tickets__Tickets')) {
            $ticket_data = Tribe__Tickets__Tickets::get_ticket_counts($event->ID);
            $event_cost  = tribe_get_cost($event->ID, true);

            if ($event_cost && $ticket_data && !empty($ticket_data['tickets'])) {
                if ($ticket_data['tickets']['count'] > 0) {
                    $available   = $ticket_data['tickets']['available'];
                    $unlimited   = isset($ticket_data['tickets']['unlimited']) ? $ticket_data['tickets']['unlimited'] : false;
                    
                    // Check individual tickets for unlimited status if not set at top level
                    if (!$unlimited && isset($ticket_data['tickets']['items']) && is_array($ticket_data['tickets']['items'])) {
                        foreach ($ticket_data['tickets']['items'] as $ticket_item) {
                            if (isset($ticket_item['unlimited']) && $ticket_item['unlimited']) {
                                $unlimited = true;
                                break;
                            }
                            // Also check if stock is -1 or null which indicates unlimited
                            if (isset($ticket_item['stock']) && ($ticket_item['stock'] === -1 || $ticket_item['stock'] === null)) {
                                $unlimited = true;
                                break;
                            }
                        }
                    }
                    
                    // If available is -1, it's definitely unlimited
                    if ($available === -1) {
                        $unlimited = true;
                    }
                    
                    $price_parts = explode('–', $event_cost);
                    $event_price = trim(end($price_parts)) ?: __('Free', 'decm-divi-event-calendar-module');

                    if ($available === 0 && !$unlimited) {
                        $ticket = $event_price . ' ' . __('Sold Out', 'decm-divi-event-calendar-module');
                    } else {
                        $places_left = ($unlimited || $available === -1)
                            ? __('Unlimited', 'decm-divi-event-calendar-module')
                            : sprintf(_n('%d Place Left', '%d Places Left', $available), $available);

                        $purchase_link = ($atts['Show_purchase_now'] === 'on')
                            ? '<a href="' . get_permalink($event->ID) . '#tribe-tickets__tickets-form">' . __('Purchase Now', 'decm-divi-event-calendar-module') . '</a>'
                            : '';

                        $ticket = trim($event_price . ' ' . $purchase_link . ($atts['show_place_left_tickets'] === 'on' ? ' - ' . $places_left : ''));
                    }
                }
            }

            $rsvp_data    = Tribe__Tickets__Tickets::get_ticket_counts($event->ID);
            $availablersvp = $rsvp_data['rsvp']['stock'] ?? 0;
            $unlimited     = $rsvp_data['rsvp']['unlimited'] ?? false;

            if (($rsvp_data['rsvp']['count'] ?? 0) > 0) {
                $event_link = get_permalink($event->ID) . '#rsvp-now';
                if ($availablersvp === 0) {
                    $rsvp = __('Currently Full', 'decm-divi-event-calendar-module');
                } elseif ($unlimited || $availablersvp === -1) {
                    $rsvp = __('Unlimited', 'decm-divi-event-calendar-module');
                } else {
                    $places_left = sprintf(_n('%d Place Left', '%d Places Left', $availablersvp), $availablersvp);
                    $separator   = ($atts['show_respond_now'] === 'on' && $atts['show_place_left_rsvp'] === 'on') ? ' - ' : ' ';
                    $rsvp        = ($atts['show_respond_now'] === 'on' ? '<a href="' . esc_url( $event_link ) . '">' . esc_html( __( 'Respond Now', 'decm-divi-event-calendar-module' ) ) . '</a>' : '');
                    if ($atts['show_place_left_rsvp'] === 'on') {
                        $rsvp = trim($rsvp . $separator . $places_left);
                    }
                }
            }
        }
    
        $venue_ids = tribe_get_venue_ids($event->ID);
        $organizer_ids = tribe_get_organizer_ids($event->ID);
    
        $venues = [];
        foreach ($venue_ids as $venue_id) {
            if ($venue_id && tribe_get_venue($venue_id)) {
                $venues[] = [
                    'id' => $venue_id,
                    'name' => decm_event_display_decode_detail_text( tribe_get_venue( $venue_id ) ),
                    'url' => get_permalink($venue_id)
                ];
            }
        }
    
        $organizers = [];
        foreach ($organizer_ids as $organizer_id) {
            if ($organizer_id && tribe_get_organizer($organizer_id)) {
                $organizers[] = [
                    'id' => $organizer_id,
                    'name' => decm_event_display_decode_detail_text( tribe_get_organizer( $organizer_id ) ),
                    'url' => get_permalink($organizer_id)
                ];
            }
        }

        $instructors = function_exists( 'decm_event_display_get_event_instructors' )
            ? decm_event_display_get_event_instructors( $event->ID )
            : array();
        $primary_instructor_names = array_column( $instructors, 'name' );
    
        $event_categories = get_the_terms($event->ID, 'tribe_events_cat');
        $categories = [];
        $category_names = [];
        $category_slugs = [];
        $category_ids = [];
    
        if (!empty($event_categories) && !is_wp_error($event_categories)) {
            foreach ($event_categories as $category) {
                $categories[] = [
                    'id' => $category->term_id,
                    'name' => decm_event_display_decode_detail_text( $category->name ),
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
                    'name' => decm_event_display_decode_detail_text( $tag->name ),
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
    
        // Check if event is all-day
        $is_all_day = false;
        $all_day_text = __('All Day Event', 'decm-divi-event-calendar-module');
        if (function_exists('tribe_event_is_all_day')) {
            $is_all_day = tribe_event_is_all_day($event->ID);
        }
    
        // ---- RETURN (dates/times are all TEC-free) ----
        $event_data = array(
            'ID' => $event->ID,
            'location_country_comma'   => $dec_country_comma,
            'location_locality_comma'  => $dec_locality_comma,
            'location_postal_code_comma' => $dec_postal_code_comma,
            'location_street_comma'    => $dec_street_comma,
            'show_location_state_comma'=> $dec_state_comma,
            'location'   => decm_event_display_decode_detail_text( $location_string ),
    
            'event_url'  => get_permalink($event->ID),
            'title'      => decm_event_display_decode_detail_text( $event->post_title ),
            'price'      => tribe_get_cost($event->ID, true),
            'is_recurring' => get_post_meta($event->ID, '_EventRecurrence', true),
            'post_description' => function_exists( 'decm_get_event_post_description' )
                ? decm_get_event_post_description( $event->ID )
                : wp_kses_post( strip_shortcodes( $event->post_content ) ),
            'post_excerpt'     => $event->post_excerpt,
            'post_status'      => get_post_status($event->ID),
            'event_status'     => get_post_meta($event->ID, '_tribe_events_status', true),
            'virtual_hybrid'   => get_post_meta($event->ID, '_tribe_virtual_events_type', true),
    
            // Dates & times (no TEC formatting)
            'date'            => $event_date,            // "August 21, 2025"
            'month_seprater'  => $event_month_seprater,  // "August 2025"
            'callout_start_date' => $event_start_iso,    // ISO 8601
            'callout_end_date'   => $event_end_iso,      // ISO 8601
            'year'           => $event_year,
            'callout_date'   => $event_day,              // timestamp
            'month'          => $event_month,
            'time'           => $event_time,
            'start_time'     => $event_start_iso,        // ISO for JS
            'end_time'       => $event_end_iso,          // ISO for JS
            'timeZone'       => $set_timezone,
            'is_all_day'     => $is_all_day,
            'all_day_text'   => $all_day_text,
    
            'image'       => decm_get_event_featured_image_html( $event->ID, $atts ),
            'image_link'  => $event_image_link,
            'event_website' => tribe_get_event_meta($event->ID, '_EventURL', true),
    
            'details' => array(
                'event_date' => $event_date,
                'event_time' => $event_time,
            ),
    
            'ticket' => $ticket,
            'rsvp'   => $rsvp,
    
            // Venue data
            'venues'   => $venues,
            'venue'    => $primary_venue ? $primary_venue['name'] : '',
            'venue_id' => $primary_venue ? $primary_venue['id'] : 0,
            'venue_url'=> $primary_venue ? $primary_venue['url'] : '',
    
            // Organizer data
            'organizers' => $organizers,
            'organizer'  => implode(', ', $primary_organizer_names),

            // Instructor data
            'instructors' => $instructors,
            'instructor'  => implode( ', ', $primary_instructor_names ),
    
            // Category/Tag data
            'categories' => $categories,
            'category'   => implode(', ', $category_names),
            'categoryA'  => $category_names,
            'tags'       => $tags,
            'tag_name'   => implode(', ', $tag_names),
            'tag_slug'   => $tag_slugs,
    
            'guid' => get_permalink($event->ID),
    
            // Custom More Info Button Text (from meta field)
            'more_info_button_text' => get_post_meta($event->ID, '_ecm_more_info_button_text', true),
    
            // No TEC month helpers:
            'callout_start_time' => $start_ts ? date('g:i a', $start_ts) : '',
            'callout_end_time'   => $end_ts ? date('g:i a', $end_ts) : '',
            'month_range'        => ($start_ts && $end_ts) ? (date('F', $start_ts) . ' - ' . date('F', $end_ts)) : '',
            'start_month'        => $event_start_iso,
            'end_month'          => $event_end_iso,

            'additional_fields'  => decm_get_event_additional_fields( $event->ID ),
        );

        $event_data = array_merge( $event_data, decm_event_feed_localized_dates( $start_ts, $end_ts, $atts, (int) $event->ID ) );
    
        return $event_data;
    }, $paginated_events);
    



    if ($atts['month_with_heading'] === 'on') {
        $temp_grouping = [];
        foreach ($events_data as $event) {
            $month_key = $event['month_seprater'];
            if (!isset($temp_grouping[$month_key])) {
                $temp_grouping[$month_key] = [];
            }
            $temp_grouping[$month_key][] = $event;
        }

        uksort($temp_grouping, function ($a, $b) use ($atts) {
            $comparison = strtotime($a) <=> strtotime($b);
            return ($atts['event_order'] === 'Descending') ? -$comparison : $comparison;
        });

        $sorted_events = [];
        foreach ($temp_grouping as $month => $events) {
            $month_ts = strtotime($month);
            $heading_format = $request->get_param('month_separator_heading_format') ?: 'F Y';
            $sorted_events[] = [
                'month_separator' => true,
                'month_heading' => $month,
                'month_heading_format' => $month_ts ? date_i18n($heading_format, $month_ts) : $month,
            ];
            $sorted_events = array_merge($sorted_events, $events);
        }

        $events_data = $sorted_events;
    }

    return new WP_REST_Response(array(
        'events' => $events_data,
        'pagination' => array(
            'current_page' => $current_page,
            'total_pages' => $total_pages,
            'total_events' => $total_events,
            'per_page' => $initial_events_count,
            'pagination_type' => $atts['pagination_type']
        ),
        'filters' => array(
            'category_ids' => $category_ids,
            'tag_ids' => $tag_ids,
            'venue_ids' => $venue_ids
        ),
        'settings' => array(
            'button_make_fullwidth' => $atts['button_make_fullwidth'] ?? 'off',
        )
    ), 200);
}

add_action('rest_api_init', 'register_custom_event_api_endpoint2');

function register_custom_event_api_endpoint2()
{
    register_rest_route('custom/v1', '/event-categories', array(
        'methods'  => 'GET',
        'callback' => 'get_event_categories',
        'permission_callback' => 'decm_rest_permission_builder_data',
    ));

    register_rest_route(
        'custom/v1',
        '/event-instructors',
        array(
            'methods'             => 'GET',
            'callback'            => 'decm_rest_get_event_instructors',
            'permission_callback' => 'decm_rest_permission_event_instructors',
        )
    );

    register_rest_route(
        'custom/v1',
        '/additional-field-definitions',
        array(
            'methods'             => 'GET',
            'callback'            => 'decm_rest_get_additional_field_definitions',
            'permission_callback' => 'decm_rest_permission_builder_data',
        )
    );
}

/**
 * REST: TEC Pro additional field definitions for module settings.
 *
 * @return WP_REST_Response
 */
function decm_rest_get_additional_field_definitions() {
    $definitions = function_exists( 'decm_get_additional_field_definitions' )
        ? decm_get_additional_field_definitions()
        : array(
            'available' => false,
            'fields'    => array(),
        );

    return rest_ensure_response( $definitions );
}

/**
 * REST: instructor linked posts for Events Feed builder settings.
 *
 * @return WP_REST_Response
 */
function decm_rest_get_event_instructors() {
    if ( ! function_exists( 'decm_event_display_instructors_available' ) || ! decm_event_display_instructors_available() ) {
        return rest_ensure_response(
            array(
                'available'   => false,
                'instructors' => array(),
            )
        );
    }

    $instructors = array();

    foreach ( decm_event_display_get_instructor_options() as $option ) {
        $instructors[] = array(
            'id'         => $option['id'],
            'instructor' => $option['label'],
        );
    }

    return rest_ensure_response(
        array(
            'available'   => ! empty( $instructors ),
            'instructors' => $instructors,
        )
    );
}

// function get_event_categories()
// {
//     // Get all event categories (assuming 'event_category' is the taxonomy name)
//     $categories = get_terms([
//         'taxonomy'   => 'tribe_events_cat', // Change this if your categories have a different taxonomy
//         'hide_empty' => false, // Include empty categories
//     ]);

//     if (is_wp_error($categories)) {
//         return new WP_Error('no_categories', 'No categories found', ['status' => 404]);
//     }

//     // Format response
//     $response = [];
//     foreach ($categories as $category) {
//         $response[] = [
//             'id'    => $category->term_id,
//             'name'  => $category->name,
//             'slug'  => $category->slug,
//             'count' => $category->count, // Number of posts in this category
//         ];
//     }

//     return rest_ensure_response($response);
// }


function get_custom_event_data1($params = [])
{
    $post_idE = get_queried_object_id();
    $postD    = $post_idE ? get_post( $post_idE ) : null;
    $event_id = ( $postD instanceof WP_Post ) ? ( ! empty( $postD->D_parent ) ? $postD->D_parent : $postD->ID ) : 0;
    $default_atts = array(
        'show_past' => '',
        'date_selection_type' => '',
        'startdatepicker' => '',
        'enddatepicker' => '',
        'cat' => '',
        'event_selection' => '',
        'related_event_checkbox' => '',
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
        'image_size' => 'full',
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
        'already_loaded' => '0',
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
        'dec-eventfeed-instructor' => '',
        'dec-eventfeed-order' => '',
        'dec-eventfeed-status' => '',
        'dec-filter-search' => '',
        'search_search_criteria' => 'search_content_title',
        'search_description_logic' => 'or',
        'filter_combination_logic' => 'and',
        'dec-eventfeed-recurring' => '',
        'event_selection_cat' => '',
        'event_selection_tag' => '',
        'event_selection_org' => '',
        'event_selection_instructor' => '',
        'event_selection_series' => '',
        'included_event_ids' => '',
        'location_detail_label' => '',
        'button_make_fullwidth' => 'off',

    );

    // Merge provided params with defaults
    $atts = array_merge($default_atts, $params);

    // Empty month_with_heading must keep the D4/D5 list default (on), not disable separators.
    if ( '' === (string) ( $atts['month_with_heading'] ?? '' ) || null === $atts['month_with_heading'] ) {
        $atts['month_with_heading'] = 'on';
    } elseif ( function_exists( 'decm_event_display_is_on' ) && decm_event_display_is_on( $atts['month_with_heading'] ) ) {
        $atts['month_with_heading'] = 'on';
    } else {
        $atts['month_with_heading'] = 'off';
    }

    // Keep load-more sorting behavior consistent with REST initial load.
    decm_apply_filter_bar_event_order( $atts );
    $atts['event_order'] = decm_rest_sanitize_event_order( $atts['event_order'] );
    $atts['image_size']  = decm_sanitize_event_image_size( $atts['image_size'] ?? 'full' );

    if ( '' === $atts['show_past'] || null === $atts['show_past'] ) {
        $atts['show_past'] = 'future_events';
    }

    $use_or_filter_bar     = decm_event_feed_should_use_or_filter_bar( $atts );
    $saved_filter_bar_atts = $use_or_filter_bar ? decm_event_feed_extract_filter_bar_atts( $atts ) : array();

    // Normalize the cutoff choice so only recognized values get through
    $cutoff_choice = $atts['cutoff_ongoing_events'] ?? '';
    if (is_string($cutoff_choice)) {
        $cutoff_choice = trim($cutoff_choice);
    }

    if (!in_array($cutoff_choice, ['cut_end_date_reached', 'cut_start_date_reached'], true)) {
        $cutoff_choice = 'cut_end_date_reached';
    }

    // $atts['cutoff_ongoing_events'] = $cutoff_choice;

    $current_page = max(1, (int)($atts['page'] ?? 1));
    $initial_events_count = (int)$atts['events_count'];
    $loadmore_perpage = (int)$atts['per_page'];

    // Use event_selection_cat if dec-eventfeed-category is empty or not set
    if (empty($atts['dec-eventfeed-category']) && !empty($atts['event_selection_cat'])) {
        $atts['dec-eventfeed-category'] = $atts['event_selection_cat'];
    }
    // Use event_selection_org if dec-eventfeed-organizer is empty or not set
    if (empty($atts['dec-eventfeed-organizer']) && !empty($atts['event_selection_org'])) {
        $atts['dec-eventfeed-organizer'] = $atts['event_selection_org'];
    }
    if (empty($atts['dec-eventfeed-instructor']) && !empty($atts['event_selection_instructor'])) {
        $atts['dec-eventfeed-instructor'] = $atts['event_selection_instructor'];
    }
    // Use event_selection_venue if dec-eventfeed-venue is empty or not set
    if (empty($atts['dec-eventfeed-venue']) && !empty($atts['event_selection_venue'])) {
        $atts['dec-eventfeed-venue'] = $atts['event_selection_venue'];
    }
    // Use event_selection_tag if dec-eventfeed-tag is empty or not set
    if (empty($atts['dec-eventfeed-tag']) && !empty($atts['event_selection_tag'])) {
        $atts['dec-eventfeed-tag'] = $atts['event_selection_tag'];
    }

    if ( empty( $atts['event_selection'] ) || 'specific_events' !== $atts['event_selection'] ) {
        $atts['included_event_ids'] = '';
    }

    // Process filter parameters for IDs
    $category_ids = !empty($atts['dec-eventfeed-category'])
        ? array_map('intval', explode(',', $atts['dec-eventfeed-category']))
        : [];
    $tag_ids = !empty($atts['dec-eventfeed-tag'])
        ? array_map('intval', explode(',', $atts['dec-eventfeed-tag']))
        : [];
    $venue_ids = !empty($atts['dec-eventfeed-venue'])
        ? array_map('intval', explode(',', $atts['dec-eventfeed-venue']))
        : [];
    $organizer_ids = !empty($atts['dec-eventfeed-organizer'])
        ? array_map('intval', explode(',', $atts['dec-eventfeed-organizer']))
        : [];
    $instructor_ids = ! empty( $atts['dec-eventfeed-instructor'] )
        ? array_map( 'intval', explode( ',', $atts['dec-eventfeed-instructor'] ) )
        : array();
    $series_ids = !empty($atts['event_selection_series'])
        ? array_map('intval', explode(',', $atts['event_selection_series']))
        : [];
    $status_values = !empty($atts['dec-eventfeed-status'])
        ? array_map('sanitize_text_field', explode(',', $atts['dec-eventfeed-status']))
        : [];
    $allowed_statuses = ['canceled', 'postponed'];
    $status_values = array_intersect($status_values, $allowed_statuses);
    $search_query = !empty($atts['dec-filter-search'])
        ? sanitize_text_field($atts['dec-filter-search'])
        : '';
    $year_filters = !empty($atts['dec-eventfeed-year']) ? array_map('intval', explode(',', $atts['dec-eventfeed-year'])) : [];
    $month_filter = !empty($atts['dec-eventfeed-month']) ? $atts['dec-eventfeed-month'] : null;
    $day_filter_days = decm_parse_day_of_week_filter( $atts['dec-eventfeed-day'] ?? '' );
    $time_filter = !empty($atts['dec-eventfeed-time']) ? $atts['dec-eventfeed-time'] : null;
    $city_filters = !empty($atts['dec-eventfeed-city']) ? array_map('trim', explode(',', $atts['dec-eventfeed-city'])) : [];
    $state_filters = !empty($atts['dec-eventfeed-state']) ? array_map('trim', explode(',', $atts['dec-eventfeed-state'])) : [];
    $country_filters = !empty($atts['dec-eventfeed-country']) ? array_map('trim', explode(',', $atts['dec-eventfeed-country'])) : [];
    $address_filters = !empty($atts['dec-eventfeed-address']) ? array_map('trim', explode(',', $atts['dec-eventfeed-address'])) : [];
    $cost_min = !empty($atts['EventcostMin']) ? floatval($atts['EventcostMin']) : null;
    $cost_max = !empty($atts['EventcostMax']) ? floatval($atts['EventcostMax']) : null;

    // --- Unified show_past/cutoff logic ---
    $time_period = null;
    if (!empty($atts['dec-eventfeed-future-past'])) {
        $time_period = $atts['dec-eventfeed-future-past'];
    } elseif ( ! empty( $atts['show_past'] ) ) {
        switch ( $atts['show_past'] ) {
            case 'past_events':
                $time_period = 'Past';
                break;
            case 'future_events':
                $time_period = 'Upcoming';
                break;
            case 'off':
                $time_period = 'Upcoming';
                break;
            case 'on':
            case 'past_future_events':
            case 'both':
            default:
                $time_period = null;
                break;
        }
    }

    // Normalize "now" once (site timezone, not server)
    $now_ts    = current_time('timestamp');
    $now_mysql = current_time('mysql');
    $cutoff    = $atts['cutoff_ongoing_events'] ?: 'cut_end_date_reached';

    $args = [
        'post_status'      => 'publish',
        'posts_per_page'   => -1,
        'fields'           => 'ids',
        'orderby'          => $atts['orderby'],
        'order'            => ($atts['event_order'] === 'Ascending') ? 'ASC' : 'DESC',
        'meta_query'       => [],
        'tax_query'        => [],
    ];

    // ...existing code for tax_query, venue, status, search, etc...

    // --- Unified cutoff meta_query logic ---
    // if ($time_period) {
    //     if ($time_period === 'Upcoming') {
    //         if ($cutoff === 'cut_end_date_reached') {
    //             $args['meta_query'][] = [
    //                 'key'     => '_EventEndDate',
    //                 'value'   => $now_mysql,
    //                 'compare' => '>=',
    //                 'type'    => 'DATETIME',
    //             ];
    //         } else { // cut_start_date_reached
    //             $args['meta_query'][] = [
    //                 'key'     => '_EventStartDate',
    //                 'value'   => $now_mysql,
    //                 'compare' => '>',
    //                 'type'    => 'DATETIME',
    //             ];
    //         }
    //     } elseif ($time_period === 'Past') {
    //         if ($cutoff === 'cut_end_date_reached') {
    //             $args['meta_query'][] = [
    //                 'key'     => '_EventEndDate',
    //                 'value'   => $now_mysql,
    //                 'compare' => '<',
    //                 'type'    => 'DATETIME',
    //             ];
    //         } else { // cut_start_date_reached
    //             $args['meta_query'][] = [
    //                 'key'     => '_EventStartDate',
    //                 'value'   => $now_mysql,
    //                 'compare' => '<=',
    //                 'type'    => 'DATETIME',
    //             ];
    //         }
    //     }
    // }
    // For 'both', do not filter in meta_query, filter after fetching events below

    // Build tax_query
    $tax_queries = [];

    // Categories
    if (!empty($category_ids)) {
        $tax_queries[] = [
            'taxonomy' => 'tribe_events_cat',
            'field'    => 'term_id',
            'terms'    => $category_ids,
            'operator' => 'IN', // Always use IN to show events with ANY of the selected categories
        ];
    }

    // Tags
    if (!empty($tag_ids)) {
        $tax_queries[] = [
            'taxonomy' => 'post_tag',
            'field'    => 'term_id',
            'terms'    => $tag_ids,
            'operator' => 'IN', // Always use IN to show events with ANY of the selected tags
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
    if (!empty($search_query)) {
        decm_event_feed_apply_search_to_args( $args, $atts, $search_query );
    }

    // Venue Filter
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
            'compare' => 'IN', // Use IN for multiple venue IDs
        ];
    }
    // Organizer Filter (ADD THIS SECTION)
    if (!empty($organizer_ids)) {
        // Create a dedicated sub-query for organizers
        $organizer_query = [
            'relation' => 'OR',
            [
                'key' => '_EventOrganizerID',
                'value' => $organizer_ids,
                'compare' => 'IN',
                'type' => 'NUMERIC'
            ]
        ];

        // Add it as a top-level condition
        $args['meta_query'][] = $organizer_query;
    }

    if ( ! empty( $instructor_ids ) && function_exists( 'decm_event_display_get_instructor_meta_key' ) ) {
        $instructor_meta_key = decm_event_display_get_instructor_meta_key();
        if ( ! empty( $instructor_meta_key ) ) {
            $args['meta_query'][] = array(
                'relation' => 'OR',
                array(
                    'key'     => $instructor_meta_key,
                    'value'   => $instructor_ids,
                    'compare' => 'IN',
                    'type'    => 'NUMERIC',
                ),
            );
        }
    }



    // Year Filter
    if (!empty($year_filters)) {
        $year_queries = [];
        foreach ($year_filters as $year) {
            $year_queries[] = [
                'key'     => '_EventStartDate',
                'value'   => $year,
                'compare' => 'LIKE',
                'type'    => 'DATETIME',
            ];
        }
        $args['meta_query'][] = count($year_queries) > 1
            ? array_merge(['relation' => 'OR'], $year_queries)
            : $year_queries[0];
    }

    // Month Filter
    if ($month_filter) {
        $args['meta_query'][] = [
            'key' => '_EventStartDate',
            'value' => '-' . $month_filter . '-',
            'compare' => 'LIKE',
            'type' => 'DATETIME'
        ];
    }

    // Day-of-week filter is applied in PHP after the query (see array_filter below).

    // Time of Day Filter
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

    // Date Range Filter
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
    // 5. Date Range Filter using startdatepicker and enddatepicker
    if ( ! empty( $atts['startdatepicker'] ) && ! empty( $atts['enddatepicker'] ) && ( $atts['date_selection_type'] ?? '' ) === 'date_range' ) {
        $start_date = date('Y-m-d H:i:s', strtotime($atts['startdatepicker']));
        $end_date   = date('Y-m-d H:i:s', strtotime($atts['enddatepicker']));

        $args['meta_query'][] = [
            'key'     => '_EventStartDate',
            'value'   => $start_date,
            'compare' => '>=',
            'type'    => 'DATETIME',
        ];

        $args['meta_query'][] = [
            'key'     => '_EventEndDate',
            'value'   => $end_date,
            'compare' => '<=',
            'type'    => 'DATETIME',
        ];
    }

    // City Filter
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

    // State Filter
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

    // Country Filter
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

    // Address Type Filter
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

    // Cost Range Filter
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

    // --- Unified cutoff meta_query logic ---
    if ($time_period) {
        if ($time_period === 'Upcoming') {
            if ($cutoff === 'cut_end_date_reached') {
                // Show future + ongoing (until they end)
                $args['meta_query'][] = [
                    'key'     => '_EventEndDate',
                    'value'   => $now_mysql,
                    'compare' => '>=',
                    'type'    => 'DATETIME',
                ];
            } else { // cut_start_date_reached
                // Only events that haven't started yet
                $args['meta_query'][] = [
                    'key'     => '_EventStartDate',
                    'value'   => $now_mysql,
                    'compare' => '>',
                    'type'    => 'DATETIME',
                ];
            }
        } elseif ($time_period === 'Past') {
            if ($cutoff === 'cut_end_date_reached') {
                // Only events that have ended
                $args['meta_query'][] = [
                    'key'     => '_EventEndDate',
                    'value'   => $now_mysql,
                    'compare' => '<',
                    'type'    => 'DATETIME',
                ];
            } else { // cut_start_date_reached
                // Consider event "past" once it starts
                $args['meta_query'][] = [
                    'key'     => '_EventStartDate',
                    'value'   => $now_mysql,
                    'compare' => '<=',
                    'type'    => 'DATETIME',
                ];
            }
        }
    }

    // Update the meta query relation if needed
    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND';
    }

    // Other filters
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



    if ( function_exists( 'decm_event_display_apply_dynamic_event_selection_args' ) ) {
        decm_event_display_apply_dynamic_event_selection_args( $args, $atts );
    }
    if ($series_ids) {
        global $wpdb;
        // Series are Events Calendar Pro only; the table is absent on free installs.
        $table = decm_get_series_relationships_table_name();

        // or wherever your IDs come from
        $event_ids = [];

        if (!empty($series_ids) && '' !== $table) {
            // Create a placeholder string for SQL IN clause
            $placeholders = implode(',', array_fill(0, count($series_ids), '%d'));

            // Table name comes from trusted source (class method), validate and escape
            $table_escaped = esc_sql($table);
            // Build query with placeholders - placeholders are safe (generated from array_fill)
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            $prepared_query = $wpdb->prepare(
                "SELECT event_post_id FROM {$table_escaped} WHERE series_post_id IN ($placeholders)",
                ...$series_ids
            );
            // phpcs:enable
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $results = $wpdb->get_results($prepared_query);

            $event_ids = array_column($results, 'event_post_id');
        }

        if (!empty($event_ids)) {
            $args['post__in'] = $event_ids;
        } else {
            $args['post__in'] = [0]; // fallback to no results
        }
    }

    if ($atts['related_event_checkbox'] === 'related_event_by_series') {
        // Get current event object
        $event_post = get_queried_object();

        if ($event_post && $event_post->post_type === 'tribe_events') {
            // Make sure to use post ID, not object
            $event_id = $event_post->ID;

            // Get the actual event object (handles recurrence)
            $event = tribe_get_event($event_id);

            // Use the actual parent post ID for recurring events
            $main_event_id = $event->post_parent ? $event->post_parent : $event->ID;

            // Get series object by correct event ID
            if (function_exists('tec_event_series')) {
                $series = tec_event_series($main_event_id);

                if (!empty($series) && isset($series->ID)) {
                    $series_id = $series->ID;
                    $atts['included_series'] = [$series_id];

                    global $wpdb;
                    // Series are Events Calendar Pro only; the table is absent on free installs.
                    $table = decm_get_series_relationships_table_name();

                    if ('' !== $table) {
                        // Table name comes from trusted source (class method), validate and escape
                        $table_escaped = esc_sql($table);
                        // Build query with table name escaped - table name is safe (from trusted class method)
                        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                        $prepared_query = $wpdb->prepare(
                            "SELECT event_post_id FROM {$table_escaped} WHERE series_post_id = %d",
                            $series_id
                        );
                        // phpcs:enable
                        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                        $results = $wpdb->get_results($prepared_query);

                        $args['post__in'] = array_column($results, 'event_post_id');
                    } else {
                        $args['post__in'] = [0]; // fallback
                    }
                } else {
                    $args['post__in'] = [0]; // fallback
                }
            }
        }
    }



    if ($atts['event_selection'] === 'use_current_loop_series') {

        // Step 1: Get current event post (even inside Divi template)
        $event_post = get_queried_object();

        if ($event_post instanceof WP_Post && $event_post->post_type === 'tribe_events') {
            $event_id = $event_post->ID;

            // 🔍 Directly use recurring instance ID to fetch series
            if (function_exists('tec_event_series')) {
                $series = tec_event_series($event_id); // this can work even if it's an instance

                if (!empty($series) && isset($series->ID)) {
                    $series_id = $series->ID;
                }
            }
        }

        // Step 2: Get all events from that series
        if ($series_id) {
            $atts['included_series'] = [$series_id];

            if (function_exists('tribe_is_event_series')) {
                global $wpdb;
                // Series are Events Calendar Pro only; the table is absent on free installs.
                $table   = decm_get_series_relationships_table_name();
                $results = array();

                if ('' !== $table) {
                    // Table name comes from trusted source (class method), validate and escape
                    $table_escaped = esc_sql($table);
                    // Build query with table name escaped - table name is safe (from trusted class method)
                    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    $prepared_query = $wpdb->prepare(
                        "SELECT event_post_id FROM {$table_escaped} WHERE series_post_id = %d",
                        $series_id
                    );
                    // phpcs:enable
                    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                    $results = $wpdb->get_results($prepared_query);
                }

                if (!empty($results)) {
                    $args['post__in'] = array_column($results, 'event_post_id');
                } else {
                    $args['post__in'] = [0]; // fallback
                }
            }
        } else {
            $args['post__in'] = [0]; // fallback
        }
    }

    decm_apply_specific_event_ids_to_query_args( $args, $atts );

    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND'; // Explicitly set top-level relation
    }
    

    $args      = decm_event_feed_apply_query_limit( $args, $atts );
    $event_ids = decm_event_feed_fetch_event_ids( $args, $atts, $time_period, $now_mysql );

    if (empty($event_ids)) {
        $events = [];
    } else {
        $events = decm_event_feed_hydrate_events( $event_ids );
    }

    // If still empty, use direct ID mapping
    if (empty($events) && !empty($event_ids)) {
        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($event_ids), '%d'));
        // Build query with placeholders - placeholders are safe (generated from array_fill)
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        $prepared_query = $wpdb->prepare(
            "SELECT * FROM {$wpdb->posts} WHERE ID IN ($placeholders) AND post_type = 'tribe_events' AND post_status NOT IN ('trash','auto-draft')",
            ...$event_ids
        );
        // phpcs:enable
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $events = $wpdb->get_results($prepared_query);
    }
    if (empty($events)) {
        $events = [];
    }

    if ( $use_or_filter_bar ) {
        decm_event_feed_restore_filter_bar_atts( $atts, $saved_filter_bar_atts );
    }

    $recurring_per_series_counts = array();
    $filtered_events             = array_filter($events, function ($event) use ($atts, &$recurring_per_series_counts, $now_ts, $time_period, $cutoff, $day_filter_days, $use_or_filter_bar) {
        $series_key = decm_event_display_recurrence_series_group_key( $event );
        $limit      = (int) $atts['limit_recurring_count'];
        if ( $series_key !== '' && $limit > 0 ) {
            $seen = $recurring_per_series_counts[ $series_key ] ?? 0;
            if ( $seen >= $limit ) {
                return false;
            }
            $recurring_per_series_counts[ $series_key ] = $seen + 1;
        }

        $start = strtotime(get_post_meta($event->ID, '_EventStartDate', true));
        $end   = strtotime(get_post_meta($event->ID, '_EventEndDate', true));

        if ( $time_period === 'Upcoming' ) {
            $cut = $cutoff ?: 'cut_end_date_reached';
            if ( $cut === 'cut_end_date_reached' ) {
                if ( $end && $end < $now_ts ) {
                    return false;
                }
            } elseif ( $start && $start <= $now_ts ) {
                return false;
            }
        } elseif ( $time_period === 'Past' ) {
            $cut = $cutoff ?: 'cut_end_date_reached';
            if ( $cut === 'cut_end_date_reached' ) {
                if ( $end && $end >= $now_ts ) {
                    return false;
                }
            } elseif ( ! $start || $start > $now_ts ) {
                return false;
            }
        } elseif ( $cutoff === 'cut_start_date_reached' ) {
            // BOTH mode: only apply cutoff if we want to HIDE ongoing once they start.
            if ( $start && $end && $start <= $now_ts && $now_ts <= $end ) {
                return false;
            }
        }

        if ( $use_or_filter_bar ) {
            if ( ! decm_event_feed_event_matches_filter_bar( $event->ID, $atts, 'or' ) ) {
                return false;
            }
        } elseif ( ! decm_event_matches_day_of_week_filter( $event->ID, $day_filter_days ) ) {
            return false;
        }

        return true;
    });

    // === FINAL SORT → BASE OFFSET → PAGINATE (correct order) ===

    // 1) Sort FIRST (by EventStartDate) using your event_order
    usort($filtered_events, function ($a, $b) use ($atts) {
        $a_date = get_post_meta($a->ID, '_EventStartDate', true);
        $b_date = get_post_meta($b->ID, '_EventStartDate', true);

        $a_ts = $a_date ? strtotime($a_date) : 0;
        $b_ts = $b_date ? strtotime($b_date) : 0;

        if ($atts['event_order'] === 'Ascending') {
            return $a_ts <=> $b_ts;
        }
        return $b_ts <=> $a_ts;
    });

    // 2) Apply the base offset AFTER sorting (pre-pagination)
    $base_offset = max(0, (int) $atts['event_ofset_number']); // keep misspelling to match front-end param
    $error_context = "After sort (function 2): " . count($filtered_events) . ", base_offset: " . $base_offset;
    // Debug logging removed for production
    // error_log($error_context);

    $dataset = $base_offset > 0
        ? array_slice($filtered_events, $base_offset)
        : $filtered_events;

    // Debug logging removed for production
    // error_log("Dataset after base offset (function 2): " . count($dataset));

    // 3) Paginate on the already-offset dataset
    $initial_events_count = (int) $atts['events_count'];  // first page (or per-page for 'paged')
    $paged                = decm_event_feed_paginate_dataset( $dataset, $atts );
    $paginated_events     = $paged['events'];
    $total_pages          = $paged['total_pages'];
    $current_page         = $paged['current_page'];
    $total_events         = $paged['total_events'];

    // Debug logging removed for production
    // error_log(sprintf(
    //     "Paging summary (function 2) — total(after offset): %d | total_pages: %d | current_page: %d | page_count: %d",
    //     $total_events, $total_pages, $current_page, count($paginated_events)
    // ));

    // Get meta data for paginated events
    $all_meta = [];
    foreach ($paginated_events as $event) {
        if ($event instanceof WP_Post && $event->ID) {
            $all_meta[$event->ID] = get_post_meta($event->ID);
        }
    }

    $events_data = array_map(function ($event) use ($atts, $all_meta) {
        $meta = $all_meta[$event->ID] ?? [];
    
        // ---- RAW META DATES (NO TEC HELPERS) ----
        $event_start_raw = $meta['_EventStartDate'][0] ?? '';
        $event_end_raw   = $meta['_EventEndDate'][0] ?? '';
        
        // If meta is empty, try direct get_post_meta as fallback
        if (empty($event_start_raw)) {
            $event_start_raw = get_post_meta($event->ID, '_EventStartDate', true);
        }
        if (empty($event_end_raw)) {
            $event_end_raw = get_post_meta($event->ID, '_EventEndDate', true);
        }
    
        $start_ts = $event_start_raw ? strtotime($event_start_raw) : null;
        $end_ts   = $event_end_raw ? strtotime($event_end_raw) : null;
        if ($start_ts && !$end_ts) { $end_ts = $start_ts; } // fallback
    
        // Human labels — month_seprater stays English (used as sort/group key)
        $event_date           = $start_ts ? date_i18n('F j, Y', $start_ts) : '';
        $event_month_seprater = $start_ts ? date('F Y', $start_ts) : '';
        $event_day            = $start_ts ?: 0;                    // timestamp
        $event_year           = $start_ts ? date('Y', $start_ts) : '';
        $event_month          = $start_ts ? date_i18n('F', $start_ts) : '';
        $event_time           = ($start_ts && $end_ts)
            ? date('g:i a', $start_ts) . ' - ' . date('g:i a', $end_ts)
            : '';
    
        // ISO strings for JS (Moment/Day.js-friendly)
        $event_start_iso = $start_ts ? date('c', $start_ts) : '';
        $event_end_iso   = $end_ts ? date('c', $end_ts) : '';
    
        $event_image_link = decm_get_event_featured_image_url( $event->ID, $atts );
    
        // ----- TAXONOMIES -----
        $category_list  = get_the_terms($event->ID, 'tribe_events_cat');
        $category_names = wp_list_pluck($category_list ?: [], 'name');
    
        $tag_list  = get_the_terms($event->ID, 'post_tag');
        $tag_names = wp_list_pluck($tag_list ?: [], 'name');
        $tag_slugs = wp_list_pluck($tag_list ?: [], 'slug');
    
        // Keep TEC for organizer/venue lookups (dates only are TEC-free)
        $organizers = tribe_get_organizer_ids($event->ID);
        $orgName    = array_map('tribe_get_organizer', $organizers);
    
        // ----- LOCATION STRING (unchanged logic) -----
        $dec_street_comma   = ($atts['location_street_comma']   == "on" && $atts['show_location'] == "on") ? ", " : " ";
        $dec_locality_comma = ($atts['location_locality_comma'] == "on" && $atts['show_location'] == "on") ? ", " : " ";
        $dec_postal_code_comma = ($atts['location_postal_code_comma'] == "on" && $atts['show_location'] == "on") ? ", " : " ";
        $dec_state_comma    = ($atts['show_location_state_comma'] == "on" && $atts['show_location'] == "on") ? ", " : " ";
        $dec_country_comma  = ($atts['location_country_comma']  == "on" && $atts['show_location'] == "on") ? ", " : " ";
    
        $components = [];
        $event_id   = $event->ID;
    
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
            $components[] = ['value' => $country, 'comma' => ($atts['location_country_comma'] == "on" ? $dec_country_comma : "")];
        }
    
        $location_string = "";
        foreach ($components as $index => $component) {
            $is_last = ($index === count($components) - 1);
            $location_string .= $component['value'] . ($is_last ? "" : $component['comma']);
        }
        $location_string = preg_replace('/,\s*$/', ($atts['location_country_comma'] == "on" ? "," : ''), trim($location_string));
        $location_string = preg_replace('/\s+/', ' ', $location_string);
        $location_string = preg_replace('/(\s,)/', ',', $location_string);
    
        // ----- TIMEZONE LABEL - use exact same logic as original template -----
        $set_timezone = '';
        if (class_exists('Tribe__Events__Timezones')) {
            // Use the same logic as the original template
            if ($atts['show_timezone_abb'] == 'off') {
                $set_timezone = ' ' . Tribe__Events__Timezones::get_event_timezone_string($event->ID);
            } else {
                $set_timezone = ' ' . Tribe__Events__Timezones::get_event_timezone_abbr($event->ID);
            }
        }
    
        // ----- TICKETS/RSVP (kept as-is; uses TEC) -----
        $ticket = '';
        $rsvp   = '';
        if (class_exists('Tribe__Tickets__Tickets')) {
            $ticket_data = Tribe__Tickets__Tickets::get_ticket_counts($event->ID);
            $event_cost  = tribe_get_cost($event->ID, true);
    
            if ($event_cost && $ticket_data && !empty($ticket_data['tickets'])) {
                if ($ticket_data['tickets']['count'] > 0) {
                    $available   = $ticket_data['tickets']['available'];
                    $unlimited   = isset($ticket_data['tickets']['unlimited']) ? $ticket_data['tickets']['unlimited'] : false;
                    $price_parts = explode('–', $event_cost);
                    $event_price = trim(end($price_parts)) ?: __('Free', 'decm-divi-event-calendar-module');
    
                    if ($available === 0) {
                        $ticket = $event_price . ' ' . __('Sold Out', 'decm-divi-event-calendar-module');
                    } else {
                        $places_left = ($unlimited || $available === -1)
                            ? __('Unlimited', 'decm-divi-event-calendar-module')
                            : sprintf(_n('%d Place Left', '%d Places Left', $available), $available);
    
                        $purchase_link = ($atts['Show_purchase_now'] === 'on')
                            ? '<a href="' . get_permalink($event->ID) . '#tribe-tickets__tickets-form">' . __('Purchase Now', 'decm-divi-event-calendar-module') . '</a>'
                            : '';
    
                        $ticket = trim($event_price . ' ' . $purchase_link . ($atts['show_place_left_tickets'] === 'on' ? ' - ' . $places_left : ''));
                    }
                }
            }
    
            $rsvp_data    = Tribe__Tickets__Tickets::get_ticket_counts($event->ID);
            $availablersvp = $rsvp_data['rsvp']['stock'] ?? 0;
            $unlimited     = $rsvp_data['rsvp']['unlimited'] ?? false;
    
            if (($rsvp_data['rsvp']['count'] ?? 0) > 0) {
                $event_link = get_permalink($event->ID) . '#rsvp-now';
                if ($availablersvp === 0) {
                    $rsvp = __('Currently Full', 'decm-divi-event-calendar-module');
                } elseif ($unlimited || $availablersvp === -1) {
                    $rsvp = __('Unlimited', 'decm-divi-event-calendar-module');
                } else {
                    $places_left = sprintf(_n('%d Place Left', '%d Places Left', $availablersvp), $availablersvp);
                    $separator   = ($atts['show_respond_now'] === 'on' && $atts['show_place_left_rsvp'] === 'on') ? ' - ' : ' ';
                    $rsvp        = ($atts['show_respond_now'] === 'on' ? '<a href="' . esc_url( $event_link ) . '">' . esc_html( __( 'Respond Now', 'decm-divi-event-calendar-module' ) ) . '</a>' : '');
                    if ($atts['show_place_left_rsvp'] === 'on') {
                        $rsvp = trim($rsvp . $separator . $places_left);
                    }
                }
            }
        }
    
        // ----- VENUES / ORGANIZERS (kept) -----
        $venue_ids      = tribe_get_venue_ids($event->ID);
        $organizer_ids2 = tribe_get_organizer_ids($event->ID);
    
        $venues = [];
        foreach ($venue_ids as $venue_id) {
            if ($venue_id && tribe_get_venue($venue_id)) {
                $venues[] = [
                    'id'   => $venue_id,
                    'name' => decm_event_display_decode_detail_text( tribe_get_venue( $venue_id ) ),
                    'url'  => get_permalink($venue_id)
                ];
            }
        }
    
        $organizers_full = [];
        foreach ($organizer_ids2 as $organizer_id) {
            if ($organizer_id && tribe_get_organizer($organizer_id)) {
                $organizers_full[] = [
                    'id'   => $organizer_id,
                    'name' => decm_event_display_decode_detail_text( tribe_get_organizer( $organizer_id ) ),
                    'url'  => get_permalink($organizer_id)
                ];
            }
        }

        $instructors_full = function_exists( 'decm_event_display_get_event_instructors' )
            ? decm_event_display_get_event_instructors( $event->ID )
            : array();
        $primary_instructor_names = array_column( $instructors_full, 'name' );
    
        // ----- CATEGORIES / TAGS (kept) -----
        $event_categories = get_the_terms($event->ID, 'tribe_events_cat');
        $categories       = [];
        $category_names   = [];
        $category_slugs   = [];
        $category_ids     = [];
    
        if (!empty($event_categories) && !is_wp_error($event_categories)) {
            foreach ($event_categories as $category) {
                $categories[]     = [
                    'id'   => $category->term_id,
                    'name' => decm_event_display_decode_detail_text( $category->name ),
                    'slug' => $category->slug,
                    'url'  => get_term_link($category)
                ];
                $category_names[] = $category->name;
                $category_slugs[] = $category->slug;
                $category_ids[]   = $category->term_id;
            }
        }
    
        $event_tags = get_the_terms($event->ID, 'post_tag');
        $tags       = [];
        $tag_names2 = [];
        $tag_slugs2 = [];
        $tag_ids2   = [];
    
        if (!empty($event_tags) && !is_wp_error($event_tags)) {
            foreach ($event_tags as $tag) {
                $tags[]      = [
                    'id'   => $tag->term_id,
                    'name' => decm_event_display_decode_detail_text( $tag->name ),
                    'slug' => $tag->slug,
                    'url'  => get_term_link($tag)
                ];
                $tag_names2[] = $tag->name;
                $tag_slugs2[] = $tag->slug;
                $tag_ids2[]   = $tag->term_id;
            }
        }
    
        $primary_venue           = !empty($venues) ? $venues[0] : null;
        $primary_organizer_names = array_column($organizers_full, 'name');
    
        // Check if event is all-day
        $is_all_day = false;
        $all_day_text = __('All Day Event', 'decm-divi-event-calendar-module');
        if (function_exists('tribe_event_is_all_day')) {
            $is_all_day = tribe_event_is_all_day($event->ID);
        }
    
        // ---- RETURN (dates/times are all TEC-free) ----
        $event_data = array(
            'ID' => $event->ID,
    
            'location_country_comma'     => $dec_country_comma,
            'location_locality_comma'    => $dec_locality_comma,
            'location_postal_code_comma' => $dec_postal_code_comma,
            'location_street_comma'      => $dec_street_comma,
            'show_location_state_comma'  => $dec_state_comma,
            'location' => decm_event_display_decode_detail_text( $location_string ),
    
            'event_url' => get_permalink($event->ID),
            'title'     => decm_event_display_decode_detail_text( $event->post_title ),
            'price'     => tribe_get_cost($event->ID, true),
            'is_recurring'   => get_post_meta($event->ID, '_EventRecurrence', true),
            'post_description' => function_exists( 'decm_get_event_post_description' )
                ? decm_get_event_post_description( $event->ID )
                : wp_kses_post( strip_shortcodes( $event->post_content ) ),
            'post_excerpt'     => $event->post_excerpt,
            'post_status'      => get_post_status($event->ID),
            'event_status'     => get_post_meta($event->ID, '_tribe_events_status', true),
            'virtual_hybrid'   => get_post_meta($event->ID, '_tribe_virtual_events_type', true),
    
            // Dates & times (TEC-free)
            'date'              => $event_date,            // "August 21, 2025"
            'month_seprater'    => $event_month_seprater,  // "August 2025"
            'callout_start_date'=> $event_start_iso,       // ISO 8601
            'callout_end_date'  => $event_end_iso,         // ISO 8601
            'year'              => $event_year,
            'callout_date'      => $event_day,             // timestamp
            'month'             => $event_month,
            'time'              => $event_time,
            'start_time'        => $event_start_iso,       // ISO for JS
            'end_time'          => $event_end_iso,         // ISO for JS
            'timeZone'          => $set_timezone,
            'is_all_day'        => $is_all_day,
            'all_day_text'      => $all_day_text,
    
            'image'       => decm_get_event_featured_image_html( $event->ID, $atts ),
            'image_link'  => $event_image_link,
            'event_website' => tribe_get_event_meta($event->ID, '_EventURL', true),
    
            'details' => array(
                'event_date' => $event_date,
                'event_time' => $event_time,
            ),
    
            'ticket' => $ticket,
            'rsvp'   => $rsvp,
    
            // Venue data
            'venues'    => $venues,
            'venue'     => $primary_venue ? $primary_venue['name'] : '',
            'venue_id'  => $primary_venue ? $primary_venue['id']  : 0,
            'venue_url' => $primary_venue ? $primary_venue['url'] : '',
    
            // Organizer data
            'organizers' => $organizers_full,
            'organizer'  => implode(', ', $primary_organizer_names),

            // Instructor data
            'instructors' => $instructors_full,
            'instructor'  => implode( ', ', $primary_instructor_names ),
    
            // Category/Tag data
            'categories' => $categories,
            'category'   => implode(', ', $category_names),
            'categoryA'  => $category_names,
            'tags'       => $tags,
            'tag_name'   => implode(', ', $tag_names2),
            'tag_slug'   => $tag_slugs2,
    
            'guid' => get_permalink($event->ID),
    
            // Custom More Info Button Text (from meta field)
            'more_info_button_text' => get_post_meta($event->ID, '_ecm_more_info_button_text', true),
    
            // No TEC month helpers:
            'callout_start_time' => $start_ts ? date('g:i a', $start_ts) : '',
            'callout_end_time'   => $end_ts   ? date('g:i a', $end_ts)   : '',
            'month_range'        => ($start_ts && $end_ts) ? (date('F', $start_ts) . ' - ' . date('F', $end_ts)) : '',
            'start_month'        => $event_start_iso,
            'end_month'          => $event_end_iso,

            'additional_fields'  => decm_get_event_additional_fields( $event->ID ),
        );

        $event_data = array_merge( $event_data, decm_event_feed_localized_dates( $start_ts, $end_ts, $atts, (int) $event->ID ) );
    
        return $event_data;
    }, $paginated_events);
    

    // Group by month if needed
    if ($atts['month_with_heading'] === 'on') {
        $temp_grouping = [];
        foreach ($events_data as $event) {
            $month_key = $event['month_seprater'];
            if (!isset($temp_grouping[$month_key])) {
                $temp_grouping[$month_key] = [];
            }
            $temp_grouping[$month_key][] = $event;
        }

        uksort($temp_grouping, function ($a, $b) use ($atts) {
            $comparison = strtotime($a) <=> strtotime($b);
            return ($atts['event_order'] === 'Descending') ? -$comparison : $comparison;
        });

        $sorted_events = [];
        foreach ($temp_grouping as $month => $events) {
            $month_ts = strtotime($month);
            $heading_format = $params['month_separator_heading_format'] ?? 'F Y';
            $sorted_events[] = [
                'month_separator' => true,
                'month_heading' => $month,
                'month_heading_format' => $month_ts ? date_i18n($heading_format, $month_ts) : $month,
            ];
            $sorted_events = array_merge($sorted_events, $events);
        }

        $events_data = $sorted_events;
    }

    return array(
        'events' => $events_data,
        'pagination' => array(
            'current_page' => $current_page,
            'total_pages' => $total_pages,
            'total_events' => $total_events,
            'per_page' => $initial_events_count,
            'pagination_type' => $atts['pagination_type']
        ),
        'filters' => array(
            'category_ids' => $category_ids,
            'tag_ids' => $tag_ids,
            'venue_ids' => $venue_ids
        ),
        'settings' => array(
            'button_make_fullwidth' => $atts['button_make_fullwidth'] ?? 'off',
        )
    );
}

/**
 * Format a timestamp with the site language (weekdays and months).
 *
 * @param int|null $timestamp Unix timestamp.
 * @param string   $format    PHP date format.
 * @return string
 */
function decm_event_feed_i18n_format( $timestamp, $format ) {
    $timestamp = is_numeric( $timestamp ) ? (int) $timestamp : 0;
    $format    = is_string( $format ) ? trim( $format ) : '';
    if ( $timestamp <= 0 || '' === $format ) {
        return '';
    }

    $formatted = function_exists( 'wp_date' ) ? wp_date( $format, $timestamp ) : date_i18n( $format, $timestamp );
    return is_string( $formatted ) ? $formatted : '';
}

/**
 * Read a date format string from the feed request.
 *
 * @param array<string, mixed> $atts     Request attributes.
 * @param string               $key      Attribute key.
 * @param string               $fallback Format used when the attribute is empty.
 * @return string
 */
function decm_event_feed_format_from_atts( $atts, $key, $fallback ) {
    $value = ( is_array( $atts ) && isset( $atts[ $key ] ) ) ? $atts[ $key ] : '';
    $value = is_string( $value ) ? trim( $value ) : '';
    return '' !== $value ? $value : $fallback;
}

/**
 * Localized callout and detail dates for one event.
 *
 * Moment.js does not ship weekday names for the site language, so these
 * strings are formatted in PHP the same way as the first page render.
 *
 * @param int|null             $start_ts Event start timestamp.
 * @param int|null             $end_ts   Event end timestamp.
 * @param array<string, mixed> $atts     Feed format settings.
 * @param int                  $event_id Event post ID.
 * @return array<string, string>
 */
function decm_event_feed_localized_dates( $start_ts, $end_ts, $atts, $event_id ) {
    $date_format   = decm_event_feed_format_from_atts( $atts, 'date_format', 'd' );
    $month_format  = decm_event_feed_format_from_atts( $atts, 'callout_month_format', 'F' );
    $week_format   = decm_event_feed_format_from_atts( $atts, 'callout_week_format', 'D' );
    $year_format   = decm_event_feed_format_from_atts( $atts, 'callout_year_format', 'Y' );
    $time_format   = decm_event_feed_format_from_atts( $atts, 'callout_time_format', 'g:i a' );
    $detail_time   = decm_event_feed_format_from_atts( $atts, 'details_time_format', 'g:i a' );

    $dates = array(
        'localized_callout_start_date'  => decm_event_feed_i18n_format( $start_ts, $date_format ),
        'localized_callout_end_date'    => decm_event_feed_i18n_format( $end_ts, $date_format ),
        'localized_callout_start_month' => decm_event_feed_i18n_format( $start_ts, $month_format ),
        'localized_callout_end_month'   => decm_event_feed_i18n_format( $end_ts, $month_format ),
        'localized_callout_start_day'   => decm_event_feed_i18n_format( $start_ts, $week_format ),
        'localized_callout_end_day'     => decm_event_feed_i18n_format( $end_ts, $week_format ),
        'localized_callout_start_year'  => decm_event_feed_i18n_format( $start_ts, $year_format ),
        'localized_callout_end_year'    => decm_event_feed_i18n_format( $end_ts, $year_format ),
        'localized_callout_start_time'  => decm_event_feed_i18n_format( $start_ts, $time_format ),
        'localized_callout_end_time'    => decm_event_feed_i18n_format( $end_ts, $time_format ),
        'localized_details_start_time'  => decm_event_feed_i18n_format( $start_ts, $detail_time ),
        'localized_details_end_time'    => decm_event_feed_i18n_format( $end_ts, $detail_time ),
    );

    if ( function_exists( 'decm_event_display_format_event_dates' ) ) {
        $details = decm_event_display_format_event_dates( (int) $event_id, is_array( $atts ) ? $atts : array() );
        $dates['localized_details_start_date'] = isset( $details['start'] ) ? (string) $details['start'] : '';
        $dates['localized_details_end_date']   = isset( $details['end'] ) ? (string) $details['end'] : '';
    }

    return $dates;
}

function decm_events_feed_allowed_request_keys()
{
    return [
        'show_past',
        'date_selection_type',
        'startdatepicker',
        'enddatepicker',
        'cat',
        'event_selection',
        'included_event_ids',
        'date_format',
        'show_feature_image',
        'image_size',
        'show_postponed_canceled_event',
        'show_virtual_events',
        'show_hybrid_event',
        'show_title',
        'show_more_info',
        'show_more_info_btn_text',
        'show_website_button',
        'website_button_text',
        'website_button_make_fullwidth',
        'website_button_make_fullwidth_tablet',
        'website_button_make_fullwidth_phone',
        'website_button_align',
        'website_button_align_tablet',
        'website_button_align_phone',
        'website_button_icon_desktop',
        'website_button_icon_tablet',
        'website_button_icon_phone',
        'limit_recurring_count',
        'show_past',
        'cutoff_ongoing_events',
        'event_order',
        'event_ofset_number',
        'events_count',
        'show_callout_box',
        'show_callout_box_date',
        'show_callout_box_date_range',
        'show_callout_box_month',
        'show_callout_month_range',
        'callout_month_format',
        'callout_day_of_the_week',
        'show_callout_day_of_week_range',
        'callout_week_format',
        'show_callout_box_year',
        'callout_year_format',
        'show_callout_year_range',
        'callout_time_format',
        'show_callout_time_range',
        'show_date_details',
        'show_date_details_tablet',
        'show_date_details_phone',
        'show_date_details_phone_wide',
        'show_date_details_tablet_wide',
        'show_date_details_widescreen',
        'show_date_details_ultra_wide',
        'show_date_details_render',
        'show_end_date_details',
        'date_detail_label',
        'date_detail_label_tablet',
        'date_detail_label_phone',
        'date_detail_label_phone_wide',
        'date_detail_label_tablet_wide',
        'date_detail_label_widescreen',
        'date_detail_label_ultra_wide',
        'date_details_format',
        'shorten_multidate',
        'start_date_format',
        'show_time_details',
        'show_time_details_tablet',
        'show_time_details_phone',
        'show_time_details_phone_wide',
        'show_time_details_tablet_wide',
        'show_time_details_widescreen',
        'show_time_details_ultra_wide',
        'show_time_details_render',
        'details_time_label',
        'details_time_label_tablet',
        'details_time_label_phone',
        'details_time_label_phone_wide',
        'details_time_label_tablet_wide',
        'details_time_label_widescreen',
        'details_time_label_ultra_wide',
        'details_time_format',
        'show_end_time_details',
        'show_venue_details',
        'show_venue_details_tablet',
        'show_venue_details_phone',
        'show_venue_details_phone_wide',
        'show_venue_details_tablet_wide',
        'show_venue_details_widescreen',
        'show_venue_details_ultra_wide',
        'show_venue_details_render',
        'show_organizer_details',
        'show_organizer_details_tablet',
        'show_organizer_details_phone',
        'show_organizer_details_phone_wide',
        'show_organizer_details_tablet_wide',
        'show_organizer_details_widescreen',
        'show_organizer_details_ultra_wide',
        'show_organizer_details_render',
        'show_instructor_details',
        'show_instructor_details_tablet',
        'show_instructor_details_phone',
        'show_instructor_details_phone_wide',
        'show_instructor_details_tablet_wide',
        'show_instructor_details_widescreen',
        'show_instructor_details_ultra_wide',
        'show_instructor_details_render',
        'venue_detail_label',
        'venue_detail_label_tablet',
        'venue_detail_label_phone',
        'venue_detail_label_phone_wide',
        'venue_detail_label_tablet_wide',
        'venue_detail_label_widescreen',
        'venue_detail_label_ultra_wide',
        'organizer_detail_label',
        'organizer_detail_label_tablet',
        'organizer_detail_label_phone',
        'organizer_detail_label_phone_wide',
        'organizer_detail_label_tablet_wide',
        'organizer_detail_label_widescreen',
        'organizer_detail_label_ultra_wide',
        'instructor_detail_label',
        'instructor_detail_label_tablet',
        'instructor_detail_label_phone',
        'instructor_detail_label_phone_wide',
        'instructor_detail_label_tablet_wide',
        'instructor_detail_label_widescreen',
        'instructor_detail_label_ultra_wide',
        'Show_purchase_now',
        'show_place_left_tickets',
        'show_place_left_rsvp',
        'show_rsvp',
        'show_rsvp_tablet',
        'show_rsvp_phone',
        'show_rsvp_phone_wide',
        'show_rsvp_tablet_wide',
        'show_rsvp_widescreen',
        'show_rsvp_ultra_wide',
        'show_rsvp_render',
        'rsvp_label',
        'rsvp_label_tablet',
        'rsvp_label_phone',
        'rsvp_label_phone_wide',
        'rsvp_label_tablet_wide',
        'rsvp_label_widescreen',
        'rsvp_label_ultra_wide',
        'show_respond_now',
        'show_cat',
        'show_cat_tablet',
        'show_cat_phone',
        'show_cat_phone_wide',
        'show_cat_tablet_wide',
        'show_cat_widescreen',
        'show_cat_ultra_wide',
        'show_cat_render',
        'cat_label',
        'cat_label_tablet',
        'cat_label_phone',
        'cat_label_phone_wide',
        'cat_label_tablet_wide',
        'cat_label_widescreen',
        'cat_label_ultra_wide',
        'hide_coma_cat',
        'show_tags',
        'show_tags_tablet',
        'show_tags_phone',
        'show_tags_phone_wide',
        'show_tags_tablet_wide',
        'show_tags_widescreen',
        'show_tags_ultra_wide',
        'show_tags_render',
        'tags_label',
        'tags_label_tablet',
        'tags_label_phone',
        'tags_label_phone_wide',
        'tags_label_tablet_wide',
        'tags_label_widescreen',
        'tags_label_ultra_wide',
        'hide_coma_tag',
        'show_website',
        'show_website_tablet',
        'show_website_phone',
        'show_website_phone_wide',
        'show_website_tablet_wide',
        'show_website_widescreen',
        'show_website_ultra_wide',
        'show_website_render',
        'website_label',
        'website_label_tablet',
        'website_label_phone',
        'website_label_phone_wide',
        'website_label_tablet_wide',
        'website_label_widescreen',
        'website_label_ultra_wide',
        'show_preposition_dividr',
        'stack_event_d',
        'show_label_icon',
        'stack_label_icon',
        'show_price',
        'show_price_tablet',
        'show_price_phone',
        'show_price_phone_wide',
        'show_price_tablet_wide',
        'show_price_widescreen',
        'show_price_ultra_wide',
        'show_price_render',
        'price_detail_label',
        'price_detail_label_tablet',
        'price_detail_label_phone',
        'price_detail_label_phone_wide',
        'price_detail_label_tablet_wide',
        'price_detail_label_widescreen',
        'price_detail_label_ultra_wide',
        'show_price_ticket',
        'show_price_ticket_tablet',
        'show_price_ticket_phone',
        'show_price_ticket_phone_wide',
        'show_price_ticket_tablet_wide',
        'show_price_ticket_widescreen',
        'show_price_ticket_ultra_wide',
        'show_price_ticket_render',
        'price_ticket_label',
        'price_ticket_label_tablet',
        'price_ticket_label_phone',
        'price_ticket_label_phone_wide',
        'price_ticket_label_tablet_wide',
        'price_ticket_label_widescreen',
        'price_ticket_label_ultra_wide',
        'columns',
        'pagination_type',
        'prv_link_btn',
        'next_link_btn',
        'load_more_text',
        'excerpt_length',
        'excerpt_content',
        'show_excerpt',
        'show_excerpt_tablet',
        'show_excerpt_phone',
        'show_excerpt_phone_wide',
        'show_excerpt_tablet_wide',
        'show_excerpt_widescreen',
        'show_excerpt_ultra_wide',
        'pagination_type',
        'pagination_type_tablet',
        'pagination_type_phone',
        'pagination_type_phone_wide',
        'pagination_type_tablet_wide',
        'pagination_type_widescreen',
        'pagination_type_ultra_wide',
        'show_pagination',
        'show_pagination_tablet',
        'show_pagination_phone',
        'show_pagination_phone_wide',
        'show_pagination_tablet_wide',
        'show_pagination_widescreen',
        'show_pagination_ultra_wide',
        'show_pagination_render',
        'page',
        'per_page',
        'already_loaded',
        'layout',
        'layout_desktop',
        'layout_tablet',
        'layout_phone',
        'layout_type',
        'layout_type_desktop',
        'layout_type_tablet',
        'layout_type_phone',
        'show_callout_box_starttime',
        'show_colon_label',
        'dec-eventfeed-category',
        'dec-eventfeed-tag',
        'dec-eventfeed-venue',
        'dec-eventfeed-organizer',
        'dec-eventfeed-year',
        'dec-eventfeed-month',
        'dec-eventfeed-day',
        'dec-eventfeed-time',
        'EventstartDate',
        'EventendDate',
        'dec-eventfeed-city',
        'dec-eventfeed-state',
        'dec-eventfeed-country',
        'dec-eventfeed-address',
        'EventcostMin',
        'EventcostMax',
        'dec-eventfeed-future-past',
        'dec-eventfeed-status',
        'dec-filter-search',
        'search_search_criteria',
        'search_description_logic',
        'filter_combination_logic',
        'dec-eventfeed-recurring',
        'event_selection_cat',
        'event_selection_tag',
        'event_selection_org',
        'event_selection_instructor',
        'event_selection_series',
        'button_make_fullwidth',
        'button_make_fullwidth_tablet',
        'button_make_fullwidth_phone',
        'show_location',
        'show_location_tablet',
        'show_location_phone',
        'show_location_phone_wide',
        'show_location_tablet_wide',
        'show_location_widescreen',
        'show_location_ultra_wide',
        'show_location_render',
        'location_detail_label',
        'location_street_address',
        'location_locality',
        'show_location_state',
        'location_street_comma',
        'location_locality_comma',
        'show_location_state_comma',
        'location_postal_code',
        'location_postal_code_comma',
        'location_country',
        'location_country_comma',
        'show_postal_code_before_locality',

    ];
}

/**
 * Read sanitized Events Feed filter params from a request array.
 *
 * @param array<string, mixed> $source Raw request values.
 * @return array<string, string|null>
 */
function decm_events_feed_params_from_array( $source ) {
    $filtered_params = array();
    if ( ! is_array( $source ) ) {
        return $filtered_params;
    }

    foreach ( decm_events_feed_allowed_request_keys() as $param ) {
        if ( ! array_key_exists( $param, $source ) ) {
            continue;
        }

        $value = $source[ $param ];
        if ( is_array( $value ) ) {
            $value = implode(
                ',',
                array_map(
                    static function ( $item ) {
                        return sanitize_text_field( wp_unslash( (string) $item ) );
                    },
                    $value
                )
            );
        } else {
            $value = sanitize_text_field( wp_unslash( (string) $value ) );
        }

        $filtered_params[ $param ] = ( '' === $value ) ? null : $value;
    }

    return $filtered_params;
}

/**
 * Public Events Feed filter and load-more.
 *
 * Logged-in requests still require the nonce. Logged-out requests are public
 * catalog reads; a user nonce is not stable for anonymous visitors, and some
 * hosts block guest access to admin-ajax.php entirely.
 */
function decm_get_events_action() {
    if ( is_user_logged_in() ) {
        check_ajax_referer( 'my_ajax_nonce', 'security' );
    }

    $filtered_params = decm_events_feed_params_from_array( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
    $data            = get_custom_event_data1( $filtered_params );
    // $queryString = http_build_query($filtered_params);

    // $queryString = preg_replace('/=&/', '&', $queryString);
    // $queryString = rtrim($queryString, '=');

    // $baseUrl = "http://localhost/divi-5.2divi-5.1/wp-json/custom/v1/events";
    // $fullUrl = $baseUrl . '?' . $queryString;

    // $url = str_replace(' ', '%20', trim($fullUrl));
    // if (strpos($url, 'http:/') === 0 && strpos($url, 'http://') !== 0) {
    //     $url = 'http://' . substr($url, 6);
    // }
    // if (!filter_var($url, FILTER_VALIDATE_URL)) {
    //     wp_send_json_error([
    //         'message' => 'Invalid URL generated',
    //         'url' => $url,
    //         'params' => $filtered_params
    //     ], 400);
    // }

    // $response = wp_remote_get(esc_url_raw($url), [
    //     'timeout' => 30,
    // ]);

    // if (is_wp_error($response)) {
    //     wp_send_json_error([
    //         'message' => 'Failed to fetch events',
    //         'error' => $response->get_error_message(),
    //         'url' => $url
    //     ], 500);
    // }

    // $body = wp_remote_retrieve_body($response);
    // $data = json_decode($body, true);

    // if (json_last_error() !== JSON_ERROR_NONE || !$data) {
    //     wp_send_json_error([
    //         'message' => 'Invalid JSON response from API',
    //         'error' => json_last_error_msg(),
    //         'response' => substr($body, 0, 200)
    //     ], 500);
    // }

    wp_send_json_success($data);
}

/**
 * Public REST feed used by the filter and load-more scripts.
 *
 * Guest requests to admin-ajax.php are blocked on some hosts. This route
 * returns the same payload without going through wp-admin.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function decm_rest_get_public_events_feed( WP_REST_Request $request ) {
    $source = $request->get_params();
    $body   = $request->get_body_params();
    if ( is_array( $body ) && ! empty( $body ) ) {
        $source = array_merge( is_array( $source ) ? $source : array(), $body );
    }
    $json = $request->get_json_params();
    if ( is_array( $json ) && ! empty( $json ) ) {
        $source = array_merge( is_array( $source ) ? $source : array(), $json );
    }

    $data = get_custom_event_data1( decm_events_feed_params_from_array( $source ) );

    return rest_ensure_response(
        array(
            'success' => true,
            'data'    => $data,
        )
    );
}

add_action(
    'rest_api_init',
    static function () {
        register_rest_route(
            'divi-event-calendar/v1',
            '/events-feed',
            array(
                'methods'             => 'GET, POST',
                'callback'            => 'decm_rest_get_public_events_feed',
                'permission_callback' => '__return_true',
            )
        );
    }
);

add_action('wp_ajax_decm_get_events_action', 'decm_get_events_action');
add_action('wp_ajax_nopriv_decm_get_events_action', 'decm_get_events_action');
