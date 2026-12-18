<?php
/**
 * Shared helpers for the Events Page module.
 *
 * @package DiviEventCalendarModule
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

/**
 * CSS selectors for Events Page Details Text font and alignment (values only).
 *
 * @param string $order_class   Module order class (e.g. .event_page_module_0).
 * @param bool   $include_links When true, include anchor selectors (Details Link Color not set).
 * @return string Comma-separated selectors.
 */
function decm_event_page_get_details_text_value_selectors( $order_class, $include_links = false ) {
	$value_suffixes = array(
		'decm_date',
		'decm_time',
		'decm_venue',
		'decm_location',
		'decm_organizer',
		'decm_price',
		'decm_weburl',
		'decm_orgaizer_email',
		'decm_venue_phone',
		'decm_venue_google_link',
		'decm_venue_weburl',
		'decm_organizer_email',
		'decm_organizer_weburl',
		'decm_organizer_phone',
		'decm_categories',
		'decm_series_name',
		'decm_tag',
	);

	$scopes = array(
		$order_class,
		"{$order_class} .decm-show-detail-center",
	);
	$parts  = array();

	foreach ( $scopes as $scope ) {
		foreach ( $value_suffixes as $suffix ) {
			$parts[] = "{$scope} span.{$suffix}:not(:has(> .ecs-detail-label))";
			$parts[] = "{$scope} .{$suffix}:not(:has(> .ecs-detail-label))";
		}

		if ( $include_links ) {
			$link_suffixes = array(
				'decm_location a',
				'decm_venue a',
				'decm_organizer a',
				'decm_weburl a',
				'decm_venue_google_link a',
				'decm_venue_weburl a',
				'decm_organizer_email a',
				'decm_organizer_weburl a',
				'ecs-weburl a',
				'ecs-categories a',
				'ecs-event-tag a',
				'ecs-tags a',
				'decm_tag a',
				'decm_series_name a',
				'ecs-venue a',
				'ecs-organizer a',
				'ecs-venue-google-link a',
				'ecs-venue-weburl a',
				'ecs-organizer-email a',
				'ecs-organizer-weburl a',
				'price_link_ticket',
				'show_rsvp_feed_custom',
			);

			foreach ( $link_suffixes as $suffix ) {
				$parts[] = "{$scope} .{$suffix}";
				$parts[] = "{$scope} span.{$suffix}";
				$parts[] = "{$scope} p.{$suffix}";
			}
		}
	}

	return implode( ', ', $parts );
}

/**
 * Whether a font color attr value is user-set (string, hex, or global color).
 *
 * @param mixed $color_value Color attr leaf value.
 * @return bool
 */
function decm_event_page_is_font_color_value_set( $color_value ) {
	if ( null === $color_value || '' === $color_value ) {
		return false;
	}

	if ( is_string( $color_value ) ) {
		return true;
	}

	if ( is_array( $color_value ) ) {
		if ( ! empty( $color_value['type'] ) && false !== strpos( (string) $color_value['type'], 'global' ) ) {
			return true;
		}

		if ( ! empty( $color_value['value'] ) && decm_event_page_is_font_color_value_set( $color_value['value'] ) ) {
			return true;
		}

		if ( ! empty( $color_value['color'] ) && decm_event_page_is_font_color_value_set( $color_value['color'] ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Font styleProps.important for Details Text — color is not !important.
 *
 * @return array<string, mixed>
 */
function decm_event_page_get_details_text_font_important() {
	$font_props = array(
		'size'            => true,
		'lineHeight'      => true,
		'letterSpacing'   => true,
		'fontWeight'      => true,
		'fontStyle'       => true,
		'textTransform'   => true,
		'textDecoration'  => true,
		'color'           => false,
	);

	return array(
		'font' => array(
			'desktop' => array( 'value' => $font_props ),
			'tablet'  => array( 'value' => $font_props ),
			'phone'   => array( 'value' => $font_props ),
		),
	);
}

/**
 * Extract a CSS color string from Divi font attr shapes.
 *
 * @param mixed $value Attr value.
 * @return string
 */
function decm_event_page_extract_font_color_string( $value ) {
	if ( is_string( $value ) ) {
		return trim( $value );
	}

	if ( is_array( $value ) ) {
		if ( isset( $value['color'] ) && is_string( $value['color'] ) ) {
			return trim( $value['color'] );
		}

		if ( isset( $value['desktop']['value'] ) && is_string( $value['desktop']['value'] ) ) {
			return trim( $value['desktop']['value'] );
		}

		if ( isset( $value['desktop']['value']['color'] ) && is_string( $value['desktop']['value']['color'] ) ) {
			return trim( $value['desktop']['value']['color'] );
		}
	}

	return '';
}

/**
 * Details Link Color declaration with !important.
 *
 * @param array $params Declaration params.
 * @return string
 */
function decm_event_page_details_link_color_declaration( array $params ) {
	$color = decm_event_page_extract_font_color_string( $params['attrValue'] ?? '' );

	if ( '' === $color ) {
		return '';
	}

	return 'color: ' . esc_attr( $color ) . ' !important;';
}

/**
 * Details Icon Color declaration — applies to ET :before icons and Additional Field glyphs.
 *
 * @param array $params Declaration params.
 * @return string
 */
function decm_event_page_details_icon_color_declaration( array $params ) {
	$color = decm_event_page_extract_font_color_string( $params['attrValue'] ?? '' );

	if ( '' === $color ) {
		return '';
	}

	$color = esc_attr( $color );
	return "color: {$color} !important; -webkit-text-fill-color: {$color} !important;";
}

/**
 * CSS selectors for Event Page detail icons, including Additional Field custom icons.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_page_get_details_icon_selectors( $order_class ) {
	$suffixes = array(
		'.categories-ecs-icon:before',
		'.eventTime-ecs-icon:before',
		'.eventDate-ecs-icon:before',
		'.weburl-ecs-icon:before',
		'.price-ecs-icon:before',
		'.event-location-ecs-icon:before',
		'.venue-ecs-icon:before',
		'.organizer-ecs-icon:before',
		'.organizer-email-ecs-icon:before',
		'.organizer-phone-ecs-icon:before',
		'.organizer-weburl-ecs-icon:before',
		'.venue-phone-ecs-icon:before',
		'.venue-weburl-ecs-icon:before',
		'.event-tag-ecs-icon:before',
		'.tags-ecs-icon:before',
		'.google-link-ecs-icon:before',
		'.diec-events-series-relationship-single-marker__icon:before',
		'.event-additional-field-decm-icon:before',
		'.event__additional_field::before',
		'.decm-additional-field-custom-icon',
	);

	$parts = array();
	foreach ( $suffixes as $suffix ) {
		$parts[] = $order_class . ' ' . $suffix;
	}

	return implode( ', ', $parts );
}

/**
 * True when Details Link Color has a user-selected color on any breakpoint.
 *
 * @param array $attrs Module attrs.
 * @return bool
 */
function decm_event_page_has_details_link_color( $attrs ) {
	$font_decoration = $attrs['DetailsLinkColor']['decoration']['font'] ?? array();

	if ( ! is_array( $font_decoration ) ) {
		return false;
	}

	if ( decm_event_page_breakpoint_has_font_color( $font_decoration ) ) {
		return true;
	}

	$nested_font = $font_decoration['font'] ?? array();

	return decm_event_page_breakpoint_has_font_color( $nested_font );
}

/**
 * Whether a responsive font attr has a color on any breakpoint.
 *
 * @param array $candidate Font decoration or nested font attr.
 * @return bool
 */
function decm_event_page_breakpoint_has_font_color( $candidate ) {
	if ( ! is_array( $candidate ) ) {
		return false;
	}

	foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
		$value = $candidate[ $breakpoint ]['value'] ?? null;

		if ( is_string( $value ) && '' !== $value ) {
			return true;
		}

		if ( is_array( $value ) && isset( $value['color'] ) && decm_event_page_is_font_color_value_set( $value['color'] ) ) {
			return true;
		}
	}

	return false;
}

/**
 * CSS selectors for Events Page Details Link Color (anchors only).
 *
 * @param string $order_class Module order class (e.g. .event_page_module_0).
 * @return string Comma-separated selectors.
 */
function decm_event_page_get_details_link_selectors( $order_class ) {
	$link_suffixes = array(
		'decm_location a',
		'decm_venue a',
		'decm_organizer a',
		'decm_weburl a',
		'decm_venue_google_link a',
		'decm_venue_weburl a',
		'decm_organizer_email a',
		'decm_organizer_weburl a',
		'ecs-weburl a',
		'ecs-categories a',
		'ecs-event-tag a',
		'ecs-tags a',
		'decm_tag a',
		'decm_series_name a',
		'ecs-venue a',
		'ecs-organizer a',
		'ecs-venue-google-link a',
		'ecs-venue-weburl a',
		'ecs-organizer-email a',
		'ecs-organizer-weburl a',
		'price_link_ticket',
		'show_rsvp_feed_custom',
	);

	$scopes = array(
		$order_class,
		"{$order_class} .decm-show-detail-center",
	);
	$parts  = array();

	foreach ( $scopes as $scope ) {
		foreach ( $link_suffixes as $suffix ) {
			$parts[] = "{$scope} .{$suffix}";
			$parts[] = "{$scope} span.{$suffix}";
			$parts[] = "{$scope} p.{$suffix}";
		}
	}

	return implode( ', ', $parts );
}

/**
 * CSS selectors for Events Page Details Text alignment.
 *
 * @param string $order_class Module order class (e.g. .event_page_module_0).
 * @return string Comma-separated selectors.
 */
function decm_event_page_get_details_text_align_selectors( $order_class ) {
	return "{$order_class} .decm-show-detail-center, {$order_class} .decm-show-detail-center .decm-show-data-display-block, {$order_class} .decm-show-detail-center > span, {$order_class} .decm-show-detail-center > p, {$order_class} .decm-show-detail-center > div";
}

/**
 * Label title nodes only for Details Labels Text alignment.
 *
 * @param string $order_class Module order class (e.g. .event_page_module_0).
 * @return string Comma-separated selectors.
 */
function decm_event_page_get_details_label_align_selectors( $order_class ) {
	return decm_event_page_get_details_label_selectors( $order_class );
}

/**
 * CSS selectors for Events Page Details Labels Text font.
 *
 * @param string $order_class Module order class (e.g. .event_page_module_0).
 * @return string Comma-separated selectors.
 */
function decm_event_page_get_details_label_selectors( $order_class ) {
	$scopes = array(
		$order_class,
		"{$order_class} .decm-show-detail-center",
	);
	$parts  = array();

	foreach ( $scopes as $scope ) {
		$parts[] = "{$scope} .ecs-detail-label";
	}

	return implode( ', ', $parts );
}

/**
 * Events Page description body text selectors.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_page_get_description_text_selectors( $order_class ) {
	$suffixes = array(
		'.ecs-event-description',
		'.ecs-event-description p',
		'.ecs-event-description li',
		'.ecs-event-description blockquote',
		'.ecs-event-description a',
	);

	$parts = array();
	foreach ( $suffixes as $suffix ) {
		$parts[] = "{$order_class} {$suffix}";
	}

	return implode( ', ', $parts );
}

/**
 * Whether HTML contains Divi layout / module chrome that should not sit
 * inside Event Page "Show Event Description".
 *
 * @param string $html Markup to inspect.
 * @return bool
 */
function decm_event_page_html_has_divi_layout_wrappers( $html ): bool {
	if ( ! is_string( $html ) || '' === $html ) {
		return false;
	}

	return (bool) preg_match(
		'/\bet_pb_(?:section|row|column|text_inner|module|text)\b/',
		$html
	);
}

/**
 * Unwrap Divi section/row/column markup into readable description HTML.
 *
 * Events built with Divi Builder (especially D5 blocks via do_blocks()) render
 * nested et_pb_section / et_pb_row / et_pb_column wrappers. Show Event Description
 * is meant for simple text, so we keep text-module (or paragraph) content only.
 *
 * @param string $html Markup that may include Divi layout wrappers.
 * @return string
 */
function decm_event_page_unwrap_divi_layout_description( $html ): string {
	if ( ! is_string( $html ) || '' === $html ) {
		return '';
	}

	if ( ! decm_event_page_html_has_divi_layout_wrappers( $html ) ) {
		return $html;
	}

	$extracted = '';

	if ( class_exists( 'DOMDocument' ) ) {
		$previous = libxml_use_internal_errors( true );
		$dom      = new DOMDocument();
		$wrapped  = '<!DOCTYPE html><html><body><div id="decm-desc-root">' . $html . '</div></body></html>';
		$loaded   = @$dom->loadHTML( '<?xml encoding="utf-8">' . $wrapped ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		if ( $loaded ) {
			$xpath = new DOMXPath( $dom );

			// Prefer Divi Text module inner content (matches classic descriptions).
			$inners = $xpath->query(
				'//*[contains(concat(" ", normalize-space(@class), " "), " et_pb_text_inner ")]'
			);
			if ( $inners instanceof DOMNodeList && $inners->length > 0 ) {
				$parts = array();
				foreach ( $inners as $node ) {
					$inner_html = '';
					foreach ( $node->childNodes as $child ) {
						$inner_html .= $dom->saveHTML( $child );
					}
					$inner_html = trim( $inner_html );
					if ( '' !== $inner_html ) {
						$parts[] = $inner_html;
					}
				}
				if ( ! empty( $parts ) ) {
					$extracted = implode( "\n", $parts );
				}
			}

			// Fallback: keep common content nodes if no text modules found.
			if ( '' === $extracted ) {
				$nodes = $xpath->query( '//p|//h1|//h2|//h3|//h4|//h5|//h6|//ul|//ol|//blockquote' );
				if ( $nodes instanceof DOMNodeList && $nodes->length > 0 ) {
					$parts = array();
					foreach ( $nodes as $node ) {
						// Skip nodes nested inside another matched content node.
						$parent = $node->parentNode;
						$skip   = false;
						while ( $parent instanceof DOMElement ) {
							$tag = strtolower( $parent->tagName );
							if ( in_array( $tag, array( 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote', 'li' ), true ) ) {
								$skip = true;
								break;
							}
							if ( 'div' === $tag && 'decm-desc-root' === $parent->getAttribute( 'id' ) ) {
								break;
							}
							$parent = $parent->parentNode;
						}
						if ( $skip ) {
							continue;
						}
						$parts[] = $dom->saveHTML( $node );
					}
					if ( ! empty( $parts ) ) {
						$extracted = implode( "\n", $parts );
					}
				}
			}
		}
	}

	// Regex fallback when DOM is unavailable or found nothing.
	if ( '' === $extracted
		&& preg_match_all( '/<div[^>]*class="[^"]*\bet_pb_text_inner\b[^"]*"[^>]*>(.*?)<\/div>/is', $html, $matches )
		&& ! empty( $matches[1] )
	) {
		$extracted = implode( "\n", array_map( 'trim', $matches[1] ) );
	}

	if ( '' === trim( $extracted ) ) {
		// Last resort: strip layout chrome but keep line breaks (D4-compatible).
		// wp_strip_all_tags( ..., true ) would collapse newlines and wipe formatting.
		$extracted = wp_strip_all_tags( $html, false );
		$collapsed_spaces = preg_replace( '/[ \t]+/u', ' ', $extracted );
		$extracted        = is_string( $collapsed_spaces ) ? $collapsed_spaces : $extracted;
		$extracted        = trim( $extracted );
		if ( '' !== $extracted ) {
			$extracted = esc_html( $extracted );
			$extracted = str_replace( array( "\r\n", "\r", "\n" ), '<br>', $extracted );
			$extracted = '<p>' . $extracted . '</p>';
		}
	}

	return trim( $extracted );
}

/**
 * Event Page description HTML — unwraps Divi layout chrome from builder events.
 *
 * @param int  $post_id Event post ID.
 * @param bool $plain   When true, return whitespace-collapsed plain text.
 * @return string
 */
function decm_event_page_get_post_description( $post_id, $plain = false ): string {
	$post_id = absint( $post_id );
	if ( $post_id < 1 ) {
		return '';
	}

	$description = function_exists( 'decm_get_event_post_description' )
		? decm_get_event_post_description( $post_id, false )
		: (string) get_post_field( 'post_content', $post_id );

	if ( '' === $description ) {
		return '';
	}

	$description = decm_event_page_unwrap_divi_layout_description( $description );

	if ( $plain ) {
		$description = wp_strip_all_tags( $description, true );
		$collapsed   = preg_replace( '/\s+/', ' ', $description );
		return trim( is_string( $collapsed ) ? $collapsed : $description );
	}

	// Classic / plain content: preserve line breaks like D4 Feed (nl → <br>).
	if ( is_string( $description ) && '' !== $description
		&& ! preg_match( '/<(p|div|br|li|h[1-6]|ul|ol|blockquote)\b/i', $description )
	) {
		$description = str_replace( array( "\r\n", "\r", "\n" ), '<br>', $description );
	}

	return trim( wp_kses_post( $description ) );
}

/**
 * Events Page description heading selectors.
 *
 * @param string $order_class Module order class.
 * @return string
 */
function decm_event_page_get_description_heading_selectors( $order_class ) {
	$parts = array();
	foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $tag ) {
		$parts[] = "{$order_class} .ecs-event-description {$tag}";
	}

	return implode( ', ', $parts );
}

/**
 * Wrap event time text for Details Text typography selectors.
 *
 * @param string $time_content Time string (may include separator and end time).
 * @return string
 */
function decm_event_page_wrap_time_details( $time_content ) {
	$time_content = (string) $time_content;

	if ( '' === $time_content ) {
		return '';
	}

	return '<span class="decm_time">' . $time_content . '</span>';
}

/**
 * Resolve the TEC Event Series post for an event, including recurring occurrences.
 *
 * tec_event_series() looks up Series_Relationships by the real wp_posts ID and does
 * not normalize provisional occurrence IDs used on /event/slug/YYYY-MM-DD/ URLs.
 *
 * @param int|WP_Post|object $event Event post, occurrence, or ID.
 * @return WP_Post|null
 */
if ( ! function_exists( 'decm_get_event_series_post' ) ) {
function decm_get_event_series_post( $event ) {
	if ( empty( $event ) || ! function_exists( 'tec_event_series' ) ) {
		return null;
	}

	$ids = array();

	$collect = static function ( $post ) use ( &$ids ) {
		if ( ! is_object( $post ) ) {
			return;
		}

		$occ = null;
		$vars = get_object_vars( $post );
		if ( isset( $vars['_tec_occurrence'] ) && is_object( $vars['_tec_occurrence'] ) ) {
			$occ = $vars['_tec_occurrence'];
		} elseif ( isset( $post->_tec_occurrence ) && is_object( $post->_tec_occurrence ) ) {
			$occ = $post->_tec_occurrence;
		} elseif ( ! empty( $post->ID ) ) {
			$meta_occ = get_post_meta( (int) $post->ID, '_tec_occurrence', true );
			if ( is_object( $meta_occ ) ) {
				$occ = $meta_occ;
			}
		}

		if ( $occ ) {
			if ( ! empty( $occ->post_id ) ) {
				$ids[] = (int) $occ->post_id;
			}
			if ( ! empty( $occ->event_id ) ) {
				$ids[] = (int) $occ->event_id;
			}
		}

		if ( ! empty( $post->post_parent ) ) {
			$ids[] = (int) $post->post_parent;
		}
		if ( ! empty( $post->guid ) && preg_match( '/[?&]p=(\d+)/', (string) $post->guid, $matches ) ) {
			$ids[] = (int) $matches[1];
		}
		if ( ! empty( $post->post_name ) ) {
			global $wpdb;
			$by_slug = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = %s AND post_status NOT IN ('auto-draft','inherit') ORDER BY ID ASC LIMIT 1",
					$post->post_name,
					'tribe_events'
				)
			);
			if ( $by_slug > 0 ) {
				$ids[] = $by_slug;
			}
		}
		if ( ! empty( $post->ID ) ) {
			$ids[] = (int) $post->ID;
		}
	};

	if ( is_numeric( $event ) ) {
		$ids[] = (int) $event;
		$collect( function_exists( 'tribe_get_event' ) ? tribe_get_event( (int) $event ) : get_post( (int) $event ) );
	} else {
		$collect( $event );
		if ( function_exists( 'tribe_get_event' ) ) {
			$collect( tribe_get_event( $event ) );
		}
	}

	if ( function_exists( 'decm_calendar_event_source_post_id' ) ) {
		$from_calendar = (int) decm_calendar_event_source_post_id( $event );
		if ( $from_calendar > 0 ) {
			array_unshift( $ids, $from_calendar );
		}
	}

	// Recurring date URLs use provisional IDs (e.g. 10000201). tec_event_series()
	// looks up Series_Relationships.event_post_id, which is the real wp_posts ID.
	$provisional_classes = array(
		'\TEC\Events_Pro\Custom_Tables\V1\Models\Provisional_Post',
		'\TEC\Events\Custom_Tables\V1\Models\Provisional_Post',
	);
	foreach ( $provisional_classes as $provisional_class ) {
		if ( ! class_exists( $provisional_class ) || ! function_exists( 'tribe' ) ) {
			continue;
		}
		try {
			$provisional = tribe( $provisional_class );
			if ( ! is_object( $provisional ) || ! method_exists( $provisional, 'is_provisional_post_id' ) || ! method_exists( $provisional, 'get_occurrence_post_id' ) ) {
				continue;
			}
			foreach ( $ids as $id ) {
				if ( $provisional->is_provisional_post_id( $id ) ) {
					$real_id = (int) $provisional->get_occurrence_post_id( $id );
					if ( $real_id > 0 ) {
						array_unshift( $ids, $real_id );
					}
				}
			}
		} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Try the next Provisional_Post class.
		}
	}

	if ( class_exists( '\TEC\Events\Custom_Tables\V1\Tables\Occurrences' ) ) {
		try {
			global $wpdb;
			$occ_table = \TEC\Events\Custom_Tables\V1\Tables\Occurrences::table_name( true );
			$base      = (int) get_option( 'tec_custom_tables_v1_provisional_post_base_provisional_id', 10000000 );
			if ( $base < 1 ) {
				$base = 10000000;
			}
			foreach ( $ids as $id ) {
				$occurrence_ids = array( $id );
				if ( $id > $base ) {
					$occurrence_ids[] = $id - $base;
				}
				foreach ( $occurrence_ids as $occurrence_id ) {
					$from_occ = (int) $wpdb->get_var(
						$wpdb->prepare(
							"SELECT post_id FROM {$occ_table} WHERE occurrence_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							$occurrence_id
						)
					);
					if ( $from_occ > 0 ) {
						array_unshift( $ids, $from_occ );
					}
				}
			}
		} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Occurrences table may be unavailable.
		}
	}

	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	foreach ( $ids as $id ) {
		$series = tec_event_series( $id );
		if ( $series instanceof WP_Post && ! empty( $series->post_title ) ) {
			return $series;
		}
	}

	if ( empty( $ids ) ) {
		return null;
	}

	$table_classes = array(
		'\TEC\Events_Pro\Custom_Tables\V1\Tables\Series_Relationships',
		'\TEC\Events\Custom_Tables\V1\Tables\Series_Relationships',
	);
	global $wpdb;
	foreach ( $table_classes as $table_class ) {
		if ( ! class_exists( $table_class ) || ! method_exists( $table_class, 'table_name' ) ) {
			continue;
		}
		try {
			$table = $table_class::table_name( true );
			if ( empty( $table ) || ! decm_series_relationships_table_exists( $table ) ) {
				continue;
			}
			$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			$sql          = $wpdb->prepare(
				"SELECT series_post_id FROM {$table} WHERE event_post_id IN ({$placeholders}) LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				...$ids
			);
			$series_id    = (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( $series_id > 0 ) {
				$series = get_post( $series_id );
				if ( $series instanceof WP_Post && ! empty( $series->post_title ) ) {
					return $series;
				}
			}
		} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Try the next Series_Relationships class.
		}
	}

	return null;
}
}

/**
 * Series name/url for Events Feed and Event Page JSON payloads.
 *
 * @param int|WP_Post|object $event Event post, occurrence, or ID.
 * @return array{name:string,url:string,id:int}
 */
if ( ! function_exists( 'decm_get_event_series_display_data' ) ) {
	function decm_get_event_series_display_data( $event ) {
		$empty = array(
			'name' => '',
			'url'  => '',
			'id'   => 0,
		);

		$series_post = function_exists( 'decm_get_event_series_post' ) ? decm_get_event_series_post( $event ) : null;
		if ( ! ( $series_post instanceof WP_Post ) || empty( $series_post->post_title ) ) {
			return $empty;
		}

		$name = $series_post->post_title;
		if ( function_exists( 'decm_event_display_decode_detail_text' ) ) {
			$name = decm_event_display_decode_detail_text( $name );
		}

		return array(
			'name' => $name,
			'url'  => get_permalink( $series_post ),
			'id'   => (int) $series_post->ID,
		);
	}
}

if ( ! function_exists( 'decm_series_relationships_table_exists' ) ) {
	/**
	 * Whether the series relationships table is actually present in the database.
	 *
	 * Event Series ship with Events Calendar Pro only. On free installs the table is
	 * never created, so querying it emits a "Table doesn't exist" WordPress database
	 * error on the front end. The class can also be loadable while the table is still
	 * missing (Pro installed but custom tables not yet created), so check the schema.
	 *
	 * @param string $table Prefixed table name.
	 * @return bool
	 */
	function decm_series_relationships_table_exists( $table ) {
		$table = trim( (string) $table );
		if ( '' === $table ) {
			return false;
		}

		static $cache = array();
		if ( isset( $cache[ $table ] ) ) {
			return $cache[ $table ];
		}

		global $wpdb;
		$found = (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$cache[ $table ] = ( $found === $table );

		return $cache[ $table ];
	}
}

if ( ! function_exists( 'decm_get_series_relationships_table_name' ) ) {
	/**
	 * Series relationships table name, or empty when Events Calendar Pro is inactive.
	 *
	 * @return string
	 */
	function decm_get_series_relationships_table_name() {
		$classes = array(
			'\TEC\Events_Pro\Custom_Tables\V1\Tables\Series_Relationships',
			'\TEC\Events\Custom_Tables\V1\Tables\Series_Relationships',
		);
		foreach ( $classes as $class ) {
			if ( ! class_exists( $class ) || ! method_exists( $class, 'table_name' ) ) {
				continue;
			}
			try {
				$table = $class::table_name( true );
				if ( ! empty( $table ) && decm_series_relationships_table_exists( $table ) ) {
					return (string) $table;
				}
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
				// Try the next class.
			}
		}
		return '';
	}
}
