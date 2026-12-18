<?php
/**
 * EventCarousel::render_callback()
 *
 * @package MEE\Modules\EventCarousel
 * @since ??
 */

namespace MEE\Modules\EventCarousel\EventCarouselTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

// phpcs:disable ET.Sniffs.ValidVariableName.UsedPropertyNotSnakeCase -- WP use snakeCase in \WP_Block_Parser_Block

use ET\Builder\Packages\Module\Module;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Options\Element\ElementComponents;
use ET\Builder\Packages\IconLibrary\IconFont\Utils;

trait RenderCallbackTrait {

	
	/**
	 * Dynamic module render callback which outputs server side rendered HTML on the Front-End.
	 *
	 * @since ??
	 *
	 * @param array          $attrs    Block attributes that were saved by VB.
	 * @param string         $content  Block content.
	 * @param \WP_Block      $block    Parsed block object that being rendered.
	 * @param ModuleElements $elements ModuleElements instance.
	 *
	 * @return string HTML rendered of Dynamic module.
	 */
	public static function render_callback( $attrs, $content, $block, $elements ) {

		// echo "<pre>";
		// print_r($attrs);
		// echo "</pre>";

		// Checkbox array attrs (categories, tags, venues, etc.) may live in parsed block attrs.
		if ( isset( $block->parsed_block['attrs'] ) && is_array( $block->parsed_block['attrs'] ) ) {
			$attrs = array_merge( $block->parsed_block['attrs'], $attrs );
		}

		$safe_get_attr = static function ( $attrs, $key, $default = '' ) {
			if ( ! isset( $attrs[ $key ] ) ) {
				return $default;
			}

			if ( in_array( $key, array( 'categories', 'tags', 'organizers', 'instructors', 'venues', 'series' ), true ) ) {
				$value = null;

				if ( isset( $attrs[ $key ]['innerContent']['desktop']['value'] ) ) {
					$value = $attrs[ $key ]['innerContent']['desktop']['value'];
				} elseif ( isset( $attrs[ $key ]['innerContent']['value'] ) ) {
					$value = $attrs[ $key ]['innerContent']['value'];
				} elseif ( isset( $attrs[ $key ]['value'] ) ) {
					$value = $attrs[ $key ]['value'];
				}

				if ( null !== $value ) {
					if ( is_array( $value ) ) {
						if ( ! empty( $value ) && is_object( $value[0] ?? null ) ) {
							return array_map(
								static function ( $item ) {
									if ( is_object( $item ) && isset( $item->value ) ) {
										return $item->value;
									}
									if ( is_array( $item ) && isset( $item['value'] ) ) {
										return $item['value'];
									}
									return $item;
								},
								$value
							);
						}

						return $value;
					}

					if ( is_string( $value ) && '' !== $value ) {
						$decoded = json_decode( $value, true );
						if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
							return $decoded;
						}
						if ( false !== strpos( $value, ',' ) ) {
							return array_map( 'trim', explode( ',', $value ) );
						}

						return array( $value );
					}
				}

				return array();
			}

			if ( isset( $attrs[ $key ]['innerContent']['desktop']['value'] ) ) {
				return $attrs[ $key ]['innerContent']['desktop']['value'];
			}
			if ( isset( $attrs[ $key ]['innerContent']['value'] ) ) {
				return $attrs[ $key ]['innerContent']['value'];
			}

			return $default;
		};

		$post_heading_level = $attrs['EventTitle']['decoration']['font']['font']['desktop']['value']['headingLevel'];
	//	$posts_per_page     = $attrs['postItems']['innerContent']['desktop']['value']['postsNumber'];
		$show_cdn_link     = $attrs['show_cdn_link']['innerContent']['desktop']['value'] ?? 'off';
		$get_legacy_responsive_value = static function ( $legacy_attr ) {
			if ( is_string( $legacy_attr ) || is_numeric( $legacy_attr ) ) {
				return (string) $legacy_attr;
			}
			if ( ! is_array( $legacy_attr ) ) {
				return '';
			}
			return (string) (
				$legacy_attr['innerContent']['desktop']['value']
				?? $legacy_attr['innerContent']['value']
				?? $legacy_attr['desktop']['value']
				?? $legacy_attr['value']
				?? ''
			);
		};

		$columns = (string) (
			$attrs['columns']['innerContent']['desktop']['value']
			?? $get_legacy_responsive_value( $attrs['columns'] ?? [] )
			?? '3'
		);
		$column_tablet = (string) (
			$attrs['columns']['innerContent']['tablet']['value']
			?? $get_legacy_responsive_value( $attrs['columns_tablet'] ?? [] )
			?? $columns
		);
		$column_phone = (string) (
			$attrs['columns']['innerContent']['phone']['value']
			?? $get_legacy_responsive_value( $attrs['columns_phone'] ?? [] )
			?? $column_tablet
		);
		$list_columns = (string) (
			$attrs['list_columns']['innerContent']['desktop']['value'] ?? '1'
		);
		$list_column_tablet = (string) (
			$attrs['list_columns']['innerContent']['tablet']['value'] ?? $list_columns
		);
		$list_column_phone = (string) (
			$attrs['list_columns']['innerContent']['phone']['value'] ?? $list_column_tablet
		);
		$events_count = $attrs['events_count']['innerContent']['desktop']['value'] ?? 5;
		$results_message_raw = $attrs['result_message']['innerContent']['desktop']['value'] ?? '';
		$default_message     = 'There are no upcoming events at this time.';
		$no_results_message  = ( '' === $results_message_raw || $default_message === $results_message_raw )
			? __( 'There are no upcoming events at this time.', 'decm-divi-event-calendar-module' )
			: $results_message_raw;
		$show_past = $attrs['show_past']['innerContent']['desktop']['value'] ?? 'future_events';
		$get_attr_value = static function ( $key, $fallback_key = '', $default = '' ) use ( $attrs ) {
			if ( isset( $attrs[ $key ]['innerContent']['desktop']['value'] ) ) {
				return $attrs[ $key ]['innerContent']['desktop']['value'];
			}
			if ( $fallback_key && isset( $attrs[ $fallback_key ]['innerContent']['desktop']['value'] ) ) {
				return $attrs[ $fallback_key ]['innerContent']['desktop']['value'];
			}
			return $default;
		};
		$translate_if_default = static function ( $raw_value, array $defaults, $translated_value ) {
			$raw_string = is_string( $raw_value ) ? $raw_value : (string) $raw_value;
			$normalized = strtolower( trim( $raw_string ) );
			if ( '' === $normalized ) {
				return $translated_value;
			}
			foreach ( $defaults as $default ) {
				if ( $normalized === strtolower( trim( (string) $default ) ) ) {
					return $translated_value;
				}
			}
			return $raw_string;
		};
		$show_postponed_canceled_event = $get_attr_value( 'show_postponed_canceled_event', '', 'off' );
		$show_virtual_events = $get_attr_value( 'show_virtual_events', '', 'off' );
		$show_hybrid_event = $get_attr_value( 'show_hybrid_event', '', 'off' );
		$show_recurring_event = $get_attr_value( 'show_recurring_event', '', 'on' );
		$limit_recurring_count = $get_attr_value( 'limit_recurring_count', '', '6' );
		$cutoff_ongoing_events = $get_attr_value( 'cutoff_ongoing_events', '', 'cut_end_date_reached' );
		$event_order = $get_attr_value( 'event_order', '', 'Ascending' );
		$event_ofset_number = $get_attr_value( 'event_ofset_number', '', '0' );
		$show_tags = $get_attr_value( 'show_tags', '', 'on' );
		$show_rsvp = $get_attr_value( 'show_rsvp', '', 'on' );
		$show_price_ticket = $get_attr_value( 'show_price_ticket', '', 'on' );
		$show_place_left_tickets = $get_attr_value( 'show_place_left_tickets', '', 'on' );
		$show_place_left_rsvp = $get_attr_value( 'show_place_left_rsvp', '', 'on' );
		$show_respond_now = $get_attr_value( 'show_respond_now', '', 'on' );
		$Show_purchase_now = $get_attr_value( 'Show_purchase_now', '', 'on' );
		$hide_coma_tag = $get_attr_value( 'hide_coma_tag', '', 'off' );
		$hide_coma_cat = $get_attr_value( 'hide_coma_cat', '', 'off' );
		$tags_label = $translate_if_default(
			$get_attr_value( 'tags_label', '', 'Tags' ),
			array( 'Tags', 'Tag' ),
			__( 'Tags', 'decm-divi-event-calendar-module' )
		);
		$price_ticket_label = $translate_if_default(
			$get_attr_value( 'price_ticket_label', '', 'Ticket' ),
			array( 'Ticket' ),
			__( 'Ticket', 'decm-divi-event-calendar-module' )
		);
		$rsvp_label = $translate_if_default(
			$get_attr_value( 'rsvp_label', '', 'RSVP' ),
			array( 'RSVP' ),
			__( 'RSVP', 'decm-divi-event-calendar-module' )
		);
		$show_date = $get_attr_value( 'show_date_details', 'show_date', 'on' );
		$show_time = $get_attr_value( 'show_time_details', 'show_time', 'on' );
		$show_end_date_details = $get_attr_value( 'show_end_date_details', '', 'on' );
		$show_end_time_details = $get_attr_value( 'show_end_time_details', '', 'on' );
		$show_timezone = $attrs['show_timezone']['innerContent']['desktop']['value'] ?? 'off';
		$show_venue = $get_attr_value( 'show_venue_details', 'show_venue', 'on' );
		$show_location = $attrs['show_location']['innerContent']['desktop']['value'] ?? 'off';
		$show_name = $get_attr_value( 'show_organizer_details', 'show_organizer', 'on' );
		$show_title = $attrs['show_title']['innerContent']['desktop']['value'] ?? 'on';
		$show_price = $attrs['show_price']['innerContent']['desktop']['value'] ?? 'on';
		$show_weburl = $attrs['show_website']['innerContent']['desktop']['value'] ?? 'on';
		$show_additional_fields = $attrs['show_additional_fields']['innerContent']['desktop']['value'] ?? 'off';
		$additional_field_display_settings = function_exists( 'decm_collect_additional_field_display_settings' )
			? decm_collect_additional_field_display_settings( $attrs )
			: array();
		$show_category = $get_attr_value( 'show_cat', 'show_category', 'on' );
		$button_align = $attrs['button_align']['innerContent']['desktop']['value'] ?? 'off';
		$show_data_one_line = $attrs['stack_event_d']['innerContent']['desktop']['value'] ?? 'off';
		$show_preposition = $get_attr_value( 'show_preposition_dividr', 'show_preposition', 'off' );
		$show_colon_label = $get_attr_value( 'show_colon_lable', '', 'off' );
		$stack_lable_icon = $get_attr_value( 'stack_lable_icon', '', 'off' );
		$date_detail_label = $translate_if_default(
			$get_attr_value( 'date_detail_label', '', 'Date' ),
			array( 'Date' ),
			__( 'Date', 'decm-divi-event-calendar-module' )
		);
		$details_time_label = $translate_if_default(
			$get_attr_value( 'details_time_label', '', 'Time' ),
			array( 'Time' ),
			__( 'Time', 'decm-divi-event-calendar-module' )
		);
		$venue_detail_label = $translate_if_default(
			$get_attr_value( 'venue_detail_label', '', 'Venue' ),
			array( 'Venue' ),
			__( 'Venue', 'decm-divi-event-calendar-module' )
		);
		$organizer_detail_label = $translate_if_default(
			$get_attr_value( 'organizer_detail_label', '', 'Organizer' ),
			array( 'Organizer' ),
			__( 'Organizer', 'decm-divi-event-calendar-module' )
		);
		$price_detail_label = $translate_if_default(
			$get_attr_value( 'price_detail_label', '', 'Price' ),
			array( 'Price' ),
			__( 'Price', 'decm-divi-event-calendar-module' )
		);
		$website_label = $translate_if_default(
			$get_attr_value( 'website_label', '', 'Website' ),
			array( 'Website' ),
			__( 'Website', 'decm-divi-event-calendar-module' )
		);
		$cat_label = $translate_if_default(
			$get_attr_value( 'cat_label', '', 'Category' ),
			array( 'Category' ),
			__( 'Category', 'decm-divi-event-calendar-module' )
		);
		$location_detail_label = $translate_if_default(
			$get_attr_value( 'location_detail_label', '', 'Location' ),
			array( 'Location', 'location' ),
			__( 'Location', 'decm-divi-event-calendar-module' )
		);
		$location_street_address = $get_attr_value( 'location_street_address', '', 'on' );
		$location_street_comma = $get_attr_value( 'location_street_comma', '', 'on' );
		$location_locality = $get_attr_value( 'location_locality', '', 'on' );
		$location_locality_comma = $get_attr_value( 'location_locality_comma', '', 'on' );
		$show_location_state = $get_attr_value( 'show_location_state', '', 'on' );
		$show_location_state_comma = $get_attr_value( 'show_location_state_comma', '', 'on' );
		$location_postal_code = $get_attr_value( 'location_postal_code', '', 'on' );
		$location_postal_code_comma = $get_attr_value( 'location_postal_code_comma', '', 'on' );
		$location_country = $get_attr_value( 'location_country', '', 'on' );
		$location_country_comma = $get_attr_value( 'location_country_comma', '', 'on' );
		$show_postal_code_before_locality = $get_attr_value( 'show_postal_code_before_locality', '', 'off' );
		$show_excerpt = $attrs['show_excerpt']['innerContent']['desktop']['value'] ?? 'on';
		$show_excerpt_any = decm_event_display_show_excerpt_on_any_breakpoint( $attrs );
		$excerpt_content = decm_get_excerpt_content_from_attrs( $attrs );
		$show_feature_image = $attrs['show_feature_image']['innerContent']['desktop']['value'] ?? 'on';
		$show_image_overlay = $attrs['show_image_overlay']['innerContent']['desktop']['value'] ?? 'on';
		// Cover overlay background is emitted by ModuleStylesTrait via the style engine
		// on .cover_overlayop — do not inline color here (breaks global colors / clear).
		$show_callout_box              = $attrs['show_callout_box']['innerContent']['desktop']['value'] ?? 'off';
		$show_callout_box_class        = 'off' === $show_callout_box ? 'hide_callout_box' : '';
		$show_callout_box_date         = $attrs['show_callout_box_date']['innerContent']['desktop']['value'] ?? 'on';
		$show_callout_box_date_class   = 'off' === $show_callout_box_date ? 'hide_callout_box_date' : '';
		$show_callout_box_date_range   = $attrs['show_callout_box_date_range']['innerContent']['desktop']['value'] ?? 'off';
		$show_callout_box_month        = $attrs['show_callout_box_month']['innerContent']['desktop']['value'] ?? 'on';
		$show_callout_month_range      = $attrs['show_callout_month_range']['innerContent']['desktop']['value'] ?? 'off';
		$show_callout_month_format     = $attrs['callout_month_format']['innerContent']['desktop']['value'] ?? 'F';
		$show_callout_box_month_class  = 'off' === $show_callout_box_month ? 'hide_callout_box_month' : '';
		$callout_day_of_the_week       = $attrs['callout_day_of_the_week']['innerContent']['desktop']['value'] ?? 'off';
		$show_callout_day_of_week_range = $attrs['show_callout_day_of_week_range']['innerContent']['desktop']['value'] ?? 'off';
		$callout_week_format           = $attrs['callout_week_format']['innerContent']['desktop']['value'] ?? 'D';
		$show_callout_box_year         = $attrs['show_callout_box_year']['innerContent']['desktop']['value'] ?? 'off';
		$show_callout_box_year_class   = 'off' === $show_callout_box_year ? 'hide_callout_box_year' : '';
		$callout_year_format           = $attrs['callout_year_format']['innerContent']['desktop']['value'] ?? 'Y';
		$show_callout_year_range       = $attrs['show_callout_year_range']['innerContent']['desktop']['value'] ?? 'off';
		$show_callout_box_starttime    = $attrs['show_callout_box_starttime']['innerContent']['desktop']['value'] ?? 'off';
		$show_callout_time_range       = $attrs['show_callout_time_range']['innerContent']['desktop']['value'] ?? 'off';
		$show_callout_box_stime_class  = 'off' === $show_callout_box_starttime ? 'hide_callout_box_Stime' : '';
		$callout_time_format           = $attrs['callout_time_format']['innerContent']['desktop']['value'] ?? 'g:i a';
		$callout_date_format           = $attrs['show_callout_box_date_format']['innerContent']['desktop']['value'] ?? 'd';
		$thumbnail_width = $attrs['thumbnail_width']['innerContent']['desktop']['value'] ?? 'on';
		$date_format = $get_attr_value( 'date_details_format', 'date_format', '' );
		$time_format = $get_attr_value( 'details_time_format', 'time_format', '' );
		$excerpt_length = $attrs['excerpt_length']['innerContent']['desktop']['value'] ?? '270';
		$show_arrows = $attrs['show_arrows']['innerContent']['desktop']['value']?? 'on';
		$touch_drag = $attrs['touch_drag']['innerContent']['desktop']['value']?? 'on';
		$show_control = $attrs['show_control']['innerContent']['desktop']['value']?? 'on';
		$mouse_drag = $attrs['mouse_drag']['innerContent']['desktop']['value']?? 'on';
		$image_align = $attrs['alignment']['innerContent']['desktop']['value'] ?? 'leftimage_rightdetail';
		$show_detail = $attrs['show_more_info_btn']['innerContent']['desktop']['value'] ?? 'on';
		$show_icon_label = $attrs['show_label_icon']['innerContent']['desktop']['value'] ?? 'none';
		$show_more_info_btn_text = $attrs['show_more_info_btn_text']['innerContent']['desktop']['value'] ?? 'More Info';
		$included_categories = $attrs['included_categories']['innerContent']['desktop']['value'] ?? '';
		$use_current_loop = $attrs['use_current_loop']['innerContent']['desktop']['value'] ?? 'off';
		$event_selection = $attrs['event_selection']['innerContent']['desktop']['value'] ?? '';
		$included_event_ids = $safe_get_attr( $attrs, 'included_event_ids', '' );
		if ( is_array( $included_event_ids ) ) {
			$included_event_ids = implode( ',', array_filter( array_map( 'intval', $included_event_ids ) ) );
		}
		$included_event_ids = is_string( $included_event_ids ) ? trim( $included_event_ids ) : '';
		$related_event_checkbox = $attrs['related_event_checkbox']['innerContent']['desktop']['value'] ?? '';
		$date_selection_type = $attrs['date_selection_type']['innerContent']['desktop']['value'] ?? 'none';
		$startdatepicker = $attrs['startdatepicker']['innerContent']['desktop']['value'] ?? '';
		$enddatepicker = $attrs['enddatepicker']['innerContent']['desktop']['value'] ?? '';

		$event_selection_catold        = $safe_get_attr( $attrs, 'categories', array() );
		$event_selection_tagold        = $safe_get_attr( $attrs, 'tags', array() );
		$event_selection_orgold        = $safe_get_attr( $attrs, 'organizers', array() );
		$event_selection_instructorold = $safe_get_attr( $attrs, 'instructors', array() );
		$event_selection_venueold      = $safe_get_attr( $attrs, 'venues', array() );
		$event_selection_seriesold     = $safe_get_attr( $attrs, 'series', array() );

		$event_selection_cat = is_array( $event_selection_catold ) ? implode( ',', array_filter( $event_selection_catold ) ) : '';
		$event_selection_tag = is_array( $event_selection_tagold ) ? implode( ',', array_filter( $event_selection_tagold ) ) : '';
		$event_selection_org = is_array( $event_selection_orgold ) ? implode( ',', array_filter( $event_selection_orgold ) ) : '';
		$event_selection_instructor = is_array( $event_selection_instructorold ) ? implode( ',', array_filter( $event_selection_instructorold ) ) : '';
		$event_selection_venue = is_array( $event_selection_venueold ) ? implode( ',', array_filter( $event_selection_venueold ) ) : '';
		$event_selection_series = is_array( $event_selection_seriesold ) ? implode( ',', array_filter( $event_selection_seriesold ) ) : '';

		if ( '' === $event_selection ) {
			$event_selection = ( 'on' === $use_current_loop ) ? 'use_current_loop' : 'all_event';
		}
		$use_current_loop = ( 'use_current_loop' === $event_selection ) ? 'on' : 'off';

		if ( 'custom_event' !== $event_selection ) {
			$event_selection_cat        = '';
			$event_selection_tag        = '';
			$event_selection_org        = '';
			$event_selection_instructor = '';
			$event_selection_venue      = '';
			$event_selection_series     = '';
		}
		$single_event_link = $get_attr_value( 'single_event_link', '', 'default' );
		$custome_single_event_link = $get_attr_value( 'custome_single_event_link', '', 'in_same_window' );
		$entire_event_clickable = $get_attr_value( 'entire_event_clickable', '', 'off' );
		$enable_cat_link = $get_attr_value( 'enable_cat_link', '', 'on' );
		$category_link_target = $get_attr_value( 'category_link_target', '', 'in_same_window' );
		$enable_tag_link = $get_attr_value( 'enable_tag_link', '', 'on' );
		$tag_link_target = $get_attr_value( 'tag_link_target', '', 'in_same_window' );
		$enable_org_link = $get_attr_value( 'enable_org_link', '', 'off' );
		$org_link_target = $get_attr_value( 'org_link_target', '', 'in_same_window' );
		$enable_venue_link = $get_attr_value( 'enable_venue_link', '', 'off' );
		$venue_link_target = $get_attr_value( 'venue_link_target', '', 'in_same_window' );
		$website_link = $get_attr_value( 'website_link', '', 'default_text' );
		$website_link_target = $get_attr_value( 'website_link_target', '', 'in_same_window' );
		$custom_web_link = $get_attr_value( 'custom_web_link', '', '' );
		$disable_title_link = $get_attr_value( 'disable_title_link', '', 'off' );
		$disable_button_link = $get_attr_value( 'disable_button_link', '', 'off' );
		$disable_image_link = $get_attr_value( 'disable_image_link', '', 'off' );
		$custom_event_link = $get_attr_value( 'custom_event_link', '', '' );

		// Extract More Info button icon data from D5 decoration (MoreInfoButton.decoration.button.*.icon)
		$more_info_button_icon_desktop = '';
		$more_info_button_icon_tablet  = '';
		$more_info_button_icon_phone   = '';

		if ( isset( $attrs['MoreInfoButton']['decoration']['button'] ) ) {
			$more_info_decoration = $attrs['MoreInfoButton']['decoration']['button'];

			// Desktop icon.
			if (
				isset( $more_info_decoration['desktop']['value']['icon']['enable'] )
				&& 'on' === $more_info_decoration['desktop']['value']['icon']['enable']
				&& isset( $more_info_decoration['desktop']['value']['icon']['settings'] )
			) {
				$icon_settings = $more_info_decoration['desktop']['value']['icon']['settings'];
				// Check if unicode is not 0 (0 means no icon selected)
				if ( isset( $icon_settings['unicode'] ) && $icon_settings['unicode'] !== '0' && $icon_settings['unicode'] !== 0 ) {
					$processed = Utils::process_font_icon( $icon_settings );
					if ( ! empty( $processed ) ) {
						$more_info_button_icon_desktop = $processed;
					}
				}
			}

			// Tablet icon.
			if (
				isset( $more_info_decoration['tablet']['value']['icon']['enable'] )
				&& 'on' === $more_info_decoration['tablet']['value']['icon']['enable']
				&& isset( $more_info_decoration['tablet']['value']['icon']['settings'] )
			) {
				$icon_settings = $more_info_decoration['tablet']['value']['icon']['settings'];
				// Check if unicode is not 0 (0 means no icon selected)
				if ( isset( $icon_settings['unicode'] ) && $icon_settings['unicode'] !== '0' && $icon_settings['unicode'] !== 0 ) {
					$processed = Utils::process_font_icon( $icon_settings );
					if ( ! empty( $processed ) ) {
						$more_info_button_icon_tablet = $processed;
					}
				}
			}

			// Phone icon.
			if (
				isset( $more_info_decoration['phone']['value']['icon']['enable'] )
				&& 'on' === $more_info_decoration['phone']['value']['icon']['enable']
				&& isset( $more_info_decoration['phone']['value']['icon']['settings'] )
			) {
				$icon_settings = $more_info_decoration['phone']['value']['icon']['settings'];
				// Check if unicode is not 0 (0 means no icon selected)
				if ( isset( $icon_settings['unicode'] ) && $icon_settings['unicode'] !== '0' && $icon_settings['unicode'] !== 0 ) {
					$processed = Utils::process_font_icon( $icon_settings );
					if ( ! empty( $processed ) ) {
						$more_info_button_icon_phone = $processed;
					}
				}
			}
		}

		$more_info_button_icon_classes = decm_event_display_get_button_icon_classes(
			$attrs['MoreInfoButton']['decoration']['button'] ?? array(),
			'more_info'
		);

		$autoplay = $attrs['Autoplay']['innerContent']['desktop']['value'] ?? 'on';
		$autoplay_speed = $attrs['autoplay_speed']['innerContent']['desktop']['value'] ?? '5000';
		$align = $attrs['imageStyle']['decoration']['image']['alignment']['desktop']['value'] ?? 'left';
		$autoplay_hoverpause = $attrs['autoplay_hoverpause']['innerContent']['desktop']['value'] ?? 'off';
		$layout_raw = $attrs['layout']['innerContent']['desktop']['value'] ?? 'list';
		if ( 'cover' === $layout_raw ) {
			$layout = 'cover';
		} elseif ( in_array( $layout_raw, array( 'grid', 'standard' ), true ) ) {
			$layout = 'grid';
		} else {
			$layout = 'list';
		}
		$layout_type = $attrs['layout_type']['innerContent']['desktop']['value'] ?? 'image_detail';
		if ( 'list' !== $layout ) {
			$layout_type = '';
		}
		$columns_tablet = '';

		if (is_array($included_categories)) {
			$included_categories = implode(',', $included_categories);
		} else {
			$included_categories = strval($included_categories);
		}

		$is_custom_selection = ( 'custom_event' === $event_selection );
		$is_all_events       = ( 'all_event' === $event_selection );
		$is_specific_events  = ( 'specific_events' === $event_selection );

		$cat_for_shortcode = '';
		if ( $is_custom_selection ) {
			$cat_for_shortcode = '' !== $event_selection_cat ? $event_selection_cat : $included_categories;
		} elseif ( $is_all_events ) {
			// Legacy behavior: keep filtering by included_categories when set.
			$cat_for_shortcode = $included_categories;
		}

		$included_event_ids = $is_specific_events ? (string) $included_event_ids : '';

		
		$details_content_order = 'title, title2, date, venue, location, organizer, price, ticket, rsvp, categories, tags, weburl, additional_fields, excerpt';
		$contentorder          = $details_content_order . ', showdetail';
		$include_list_image    = ( 'on' === $show_feature_image );
		if ( 'list' === $layout ) {
			switch ( $layout_type ) {
				case 'detail_image':
					$contentorder = ( $include_list_image ? 'thumbnail, ' : '' ) . $details_content_order . ', showdetail';
					break;
				case 'callout_image_detail':
				case 'callout_image_detail_button':
				case 'callout_detail_image':
				case 'callout_detail_image_button':
					// Match React: callout column stays when image is hidden; only drop thumbnail.
					$contentorder = 'callout, ' . ( $include_list_image ? 'thumbnail, ' : '' ) . $details_content_order . ', showdetail';
					break;
				case 'calloutOnImage_Datail':
				case 'calloutOnImage_Datail_button':
					// Match React: overlay callout on image when shown; promote to callout column when image off.
					if ( $include_list_image ) {
						$contentorder = 'thumbnail, ' . $details_content_order . ', showdetail';
					} else {
						$contentorder = 'callout, ' . $details_content_order . ', showdetail';
					}
					break;
				case 'image_detail':
				default:
					$contentorder = ( $include_list_image ? 'thumbnail, ' : '' ) . $details_content_order . ', showdetail';
					break;
			}
		} elseif ( 'cover' === $layout ) {
			$contentorder = 'callout, ' . $details_content_order . ', showdetail';
		} elseif ( 'grid' === $layout ) {
			$contentorder = 'thumbnail,' . $contentorder;
		} elseif ( $image_align == 'rightimage_leftdetail' ) {
			$contentorder .= ',thumbnail';
		} else {
			$contentorder = 'thumbnail,' . $contentorder;
		}
			
			$attr = array(
				'cat' => $cat_for_shortcode,
				'month' => '',
				'limit' => $events_count,
				'eventdetails' => $show_date == 'on' ? 'true' : 'false',
				'showtime' => $show_time == 'on' ? 'true' : 'false',
				'show_timezone' =>$show_timezone == 'on' ? 'true' : 'false',
				//'show_pagination'=>$show_pagination == 'on' ? 'true' : 'false',
				'showtitle' => $show_title == 'on' ? 'true' : 'false',
				'time' => null,
				'past' => function_exists( 'decm_carousel_map_show_past_to_legacy' ) ? decm_carousel_map_show_past_to_legacy( $show_past ) : ( $show_past === 'on' ? 'yes' : '' ),
				'show_past' => function_exists( 'decm_carousel_normalize_show_past' ) ? decm_carousel_normalize_show_past( $show_past ) : $show_past,
				'show_postponed_canceled_event' => $show_postponed_canceled_event,
				'show_virtual_events' => $show_virtual_events,
				'show_hybrid_event' => $show_hybrid_event,
				'show_recurring_event' => $show_recurring_event,
				'limit_recurring_count' => $limit_recurring_count,
				'cutoff_ongoing_events' => $cutoff_ongoing_events,
				'event_order' => $event_order,
				'show_place_left_tickets' => $show_place_left_tickets,
				'show_place_left_rsvp' => $show_place_left_rsvp,
				'show_respond_now' => $show_respond_now,
				'Show_purchase_now' => $Show_purchase_now,
				'hide_coma_tag' => $hide_coma_tag,
				'hide_coma_cat' => $hide_coma_cat,
				'event_selection' => $event_selection,
				'related_event_checkbox' => $related_event_checkbox,
				'included_event_ids' => $included_event_ids,
				'event_selection_cat' => $event_selection_cat,
				'event_selection_tag' => $event_selection_tag,
				'event_selection_org' => $event_selection_org,
				'event_selection_instructor' => $event_selection_instructor,
				'event_selection_venue' => $event_selection_venue,
				'event_selection_series' => $event_selection_series,
				'date_selection_type' => $date_selection_type,
				'startdatepicker' => $startdatepicker,
				'enddatepicker' => $enddatepicker,
				'tags_label' => $tags_label,
				'price_ticket_label' => $price_ticket_label,
				'rsvp_label' => $rsvp_label,
				'show_tags' => $show_tags,
				'show_rsvp' => $show_rsvp,
				'show_price_ticket' => $show_price_ticket,
				'venue' => ($show_venue === 'on' ? 'true' : 'false'),
				'location' => ($show_location === 'on' ? 'true' : 'false'),
				'organizer' => $show_name == 'on' ? 'true' : 'false',
				'price' => $show_price == 'on' ? 'true' : 'false',
				'weburl' => $show_weburl == 'on' ? 'true' : 'false',
				'additional_fields' => $show_additional_fields == 'on' ? 'true' : 'false',
				'additional_field_settings' => $additional_field_display_settings,
				'categories' => $show_category == 'on' ? 'true' : 'false',
				'button_align' => ($button_align === 'on' ? 'true' : 'false'),
				'show_data_one_line' => ($show_data_one_line=== 'on' ? 'true' : 'false'),
				'show_preposition' => ($show_preposition=== 'on' ? 'true' : 'false'),
				'schema' => 'true',
				'message' => $no_results_message,
				'key' => 'End Date',
				'order' => 'ASC',
				'orderby' => 'meta_value',
				'viewall' => 'false',
				'excerpt' => ( $show_excerpt_any
							? ( '' !== $excerpt_length ? $excerpt_length : '270' )
							: 'false' ),
				'excerpt_content' => $excerpt_content,
				'showdetail' => ($show_detail === 'on' ? 'true' : 'false'),
				'thumb' => ($show_feature_image === 'on' ? 'true' : 'false'),
				'thumbsize' => 'full',
				'thumbwidth' => 'full',
				'thumbheight' => '',
				'contentorder' => apply_filters( 'decm_details_order', $contentorder ),
				'event_tax' => '',
				'blog_offset' => max( 0, (int) $event_ofset_number ),
				'event_ofset_number' => $event_ofset_number,
				'dateformat' => $date_format,
				'timeformat' => $time_format, 
				'layout' => $layout,
				'list_layout' => $layout_type,
				'list_columns' => $list_columns,
				'list_column_tablet' => $list_column_tablet,
				'list_column_phone' => $list_column_phone,
				'columns' => $columns,
				'column_tablet' => $column_tablet,
				'column_phone' => $column_phone,
				'image_align' => $image_align,
				'event_inner_spacing' =>'',
				'view_more_text' => $show_more_info_btn_text,
				'open_toggle_background_color' =>  '',
				'details_link_color' =>  '',
				'details_icon_color' => '',
				'details_label_color' =>  '',
				'included_categories' => $included_categories,
				'header_level'  => $post_heading_level,
				// Bridge D5 MoreInfoButton icons into legacy custom_icon fields so existing
				// D4 output (data-icon, data-icon-tablet, data-icon-phone) continues to work.
				'custom_icon'         => $more_info_button_icon_desktop,
				'use_current_loop' => ($use_current_loop === 'on' ? 'true' : 'false'),
				//'custom_icon' => $custom_icon,
				'custom_icon_tablet' => $more_info_button_icon_tablet,
				'custom_icon_phone' => $more_info_button_icon_phone,
				'more_info_button_icon_classes' => $more_info_button_icon_classes,
				// 'custom_icon_font_weight' => $custom_icon_font_weight[4],
				'custom_view_more' => '',
				'view_more_on_hover'=> '',
				'autoplay'  => $autoplay,
				'align'           => $align,
				'show_icon_label'=> $show_icon_label,
				'show_end_date_details' => $show_end_date_details,
				'show_end_time_details' => $show_end_time_details,
				'date_detail_label' => $date_detail_label,
				'details_time_label' => $details_time_label,
				'venue_detail_label' => $venue_detail_label,
				'organizer_detail_label' => $organizer_detail_label,
				'price_detail_label' => $price_detail_label,
				'website_label' => $website_label,
				'cat_label' => $cat_label,
				'location_detail_label' => $location_detail_label,
				'location_street_address' => $location_street_address,
				'location_street_comma' => $location_street_comma,
				'location_locality' => $location_locality,
				'location_locality_comma' => $location_locality_comma,
				'show_location_state' => $show_location_state,
				'show_location_state_comma' => $show_location_state_comma,
				'location_postal_code' => $location_postal_code,
				'location_postal_code_comma' => $location_postal_code_comma,
				'location_country' => $location_country,
				'location_country_comma' => $location_country_comma,
				'show_postal_code_before_locality' => $show_postal_code_before_locality,
				'show_location' => $show_location,
				'show_colon_label' => $show_colon_label,
				'stack_label_icon' => ( 'on' === $stack_lable_icon ? 'true' : 'false' ),
				'autoplay_hoverpause'=> $autoplay_hoverpause,
				'autoplay_Speed'   => $autoplay_speed,
				'view_more_icon_placement'=>'',
				'show_arrows' => $show_arrows,
				'touch_drag' => $touch_drag,
				'show_control' => $show_control,
				'mouse_drag' => $mouse_drag,
				'pagination_type' =>  '',
				'show_image_overlay'            => $show_image_overlay,
				'show_callout_box'              => $show_callout_box,
				'show_callout_box_class'        => $show_callout_box_class,
				'show_callout_box_date'         => $show_callout_box_date,
				'show_callout_box_date_class'   => $show_callout_box_date_class,
				'show_callout_box_date_range'   => $show_callout_box_date_range,
				'show_callout_box_month'        => $show_callout_box_month,
				'show_callout_month_range'      => $show_callout_month_range,
				'callout_month_format'          => $show_callout_month_format,
				'show_callout_box_month_class'  => $show_callout_box_month_class,
				'callout_day_of_the_week'       => $callout_day_of_the_week,
				'show_callout_day_of_week_range' => $show_callout_day_of_week_range,
				'callout_week_format'           => $callout_week_format,
				'show_callout_box_year'         => $show_callout_box_year,
				'show_callout_box_year_class'   => $show_callout_box_year_class,
				'callout_year_format'           => $callout_year_format,
				'show_callout_year_range'       => $show_callout_year_range,
				'show_callout_box_starttime'    => $show_callout_box_starttime,
				'show_callout_time_range'       => $show_callout_time_range,
				'show_callout_box_stime_class'  => $show_callout_box_stime_class,
				'callout_time_format'           => $callout_time_format,
				'callout_date_format'           => $callout_date_format,
				'single_event_link'             => $single_event_link,
				'custome_single_event_link'     => $custome_single_event_link,
				'entire_event_clickable'        => $entire_event_clickable,
				'enable_cat_link'               => $enable_cat_link,
				'category_link_target'          => $category_link_target,
				'enable_tag_link'               => $enable_tag_link,
				'tag_link_target'               => $tag_link_target,
				'enable_org_link'               => $enable_org_link,
				'org_link_target'               => $org_link_target,
				'enable_venue_link'             => $enable_venue_link,
				'venue_link_target'             => $venue_link_target,
				'website_link'                  => $website_link,
				'website_link_target'           => $website_link_target,
				'custom_web_link'               => $custom_web_link,
				'disable_title_link'            => $disable_title_link,
				'disable_button_link'             => $disable_button_link,
				'disable_image_link'            => $disable_image_link,
				'custom_event_link'             => $custom_event_link,
			);

		$attr = function_exists( 'decm_carousel_normalize_link_atts' )
			? decm_carousel_normalize_link_atts( $attr )
			: $attr;

		if ( function_exists( 'decm_register_page_d5_module' ) ) {
			decm_register_page_d5_module( 'event-carousel' );
		}
		decm_enqueue_event_carousel_assets( $show_cdn_link );



		$background_component = ElementComponents::component(
			[
				'attrs'         => $attrs['module']['decoration'] ?? [],
				'id'            => $block->parsed_block['id'],

				// FE only.
				'orderIndex'    => $block->parsed_block['orderIndex'],
				'storeInstance' => $block->parsed_block['storeInstance'],
			]
		);
	

		$parent       = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );
		$parent_attrs = $parent->attrs ?? [];

		$calendar_content = self::decm_events_calender_gets( $attr, $attrs );

		return Module::render(
			[
				// FE only.
				'orderIndex'          => $block->parsed_block['orderIndex'],
				'storeInstance'       => $block->parsed_block['storeInstance'],

				// VB equivalent.
				'id'                  => $block->parsed_block['id'],
				'name'                => $block->block_type->name,
				'moduleCategory'      => $block->block_type->category,
				'attrs'               => $attrs,
				'elements'            => $elements,
				'classnamesFunction'  => [ self::class, 'module_classnames' ],
				'stylesComponent'     => [ self::class, 'module_styles' ],
				'scriptDataComponent' => [ self::class, 'module_script_data' ],
				'parentAttrs'         => $parent_attrs,
				'parentId'            => $parent->id ?? '',
				'parentName'          => $parent->blockName ?? '',
				'children'            => [
					$background_component,
					HTMLUtility::render(
						[
							'tag'               => 'div',
							'attributes'        => [
								'class' => 'divi_events_calendar_module__inner',
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children'          => [$calendar_content],
						]
					),
				],
			]
		);
	}


		/**
		 * Render the no-results message markup (matches Events Feed).
		 *
		 * @param string $message Custom message text.
		 * @param array  $atts    Module attributes passed to filters.
		 * @return string
		 */
		private static function get_carousel_no_events_message_html( $message, $atts ) {
			$results_message = ! empty( $message )
				? $message
				: __( 'There are no upcoming events at this time.', 'decm-divi-event-calendar-module' );

			return apply_filters(
				'dec_no_events_found_message',
				HTMLUtility::render(
					[
						'tag'               => 'div',
						'attributes'        => [
							'class' => 'ecs-event-list event-display_stylecover',
						],
						'childrenSanitizer' => 'et_core_esc_previously',
						'children'          => [
							HTMLUtility::render(
								[
									'tag'        => 'div',
									'attributes' => [
										'class' => 'events-results-message',
									],
									'children'   => esc_html( $results_message ),
								]
							),
						],
					]
				),
				$atts
			);
		}

		/**
		 * Fetch and return required events.
	 * @param  array $atts         Shortcode attributes.
	 * @param  array $module_attrs D5 module block attrs (column widths, etc.).
	 * @return string              Shortcode output.
	 */
	public static function decm_events_calender_gets( $atts, $module_attrs = array() ) {
		global $paged, $post, $wp_query, $et_fb_processing_shortcode_object, $et_pb_rendering_column_content;

		// return "in function";
	/**
	 * Check if events calendar plugin method exists
	 */
	if ( !function_exists( 'tribe_get_events' ) ) {
		return 'Divi Events Calendar requires The Events Calendar to be installed and active.';
	}

	$atts = function_exists( 'decm_carousel_normalize_event_selection_atts' )
		? decm_carousel_normalize_event_selection_atts( $atts )
		: $atts;

	

	$output = '';

$custom_icon='';
$custom_icon_load='';
	
	$atts['event_tax'] = function_exists( 'decm_carousel_build_event_tax_query' )
		? decm_carousel_build_event_tax_query( $atts )
		: array();

	// echo '<pre>';
	//  print_r($atts['event_tax']);
	//  exit;

	// Past/Future date filtering (aligned with Event Display).
	// Prefer TEC start_date/end_date args over meta_query (see decm_carousel_apply_time_period_query_args).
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
	if ( self::isValid( $atts['eventdetails'] ) ) {
		
		if ( !self::isValid( $atts['showtime'] ) ) {
			add_filter( 'tribe_events_event_schedule_details_formatting', 'tribe_events_event_schedule_details_formatting_hidetime');
		}
	}

	/**
	 * Hide time if $atts['showtime'] is false
	 *
	 * @author bojana
	 *
	 */

	if ( ! empty( $atts['dateformat'] ) ) {
		self::setDateFormat( $atts['dateformat'] );
		add_filter( 'tribe_date_format', array( __CLASS__, 'getDateFormat' ) );
	}



	$atts['order'] = function_exists( 'decm_carousel_apply_event_order' )
		? decm_carousel_apply_event_order( $atts )
		: ( ( ! empty( $atts['past'] ) ) ? 'DESC' : 'ASC' );
// print_r($atts['past']);
// $atts = apply_filters( 'decm_event_calender_atts', $atts, $meta_date_date, $meta_date_compare );
	

	$event_id = get_the_ID();

	$meta_query_input = ! empty( $atts['meta_date'] ) ? array( $atts['meta_date'] ) : array();

	$args = apply_filters( 'decm_fetch_events_atts', array(
		'post_status' => 'publish',
		'posts_per_page' => $atts['limit'],
		'tax_query'=> $atts['event_tax'], //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		'order' => $atts['order'],
		//'orderby' => $atts['orderby'],
		'offset' => max( 0, (int) $atts['blog_offset'] ),
		'included_categories' => $atts['cat'] ?? ( $atts['included_categories'] ?? '' ),
		'meta_query' => apply_filters( 'dec_get_meta_query', $meta_query_input, $atts, $meta_date_date, $meta_date_compare ), //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		'hide_subsequent_recurrences' => ( ( $atts['show_recurring_event'] ?? 'on' ) === 'off' ),
	), $atts, $meta_date_date, $meta_date_compare );

	if ( function_exists( 'decm_carousel_apply_time_period_query_args' ) ) {
		decm_carousel_apply_time_period_query_args( $args, $atts );
	}
	
	if ( function_exists( 'decm_carousel_apply_event_selection_query_args' ) ) {
		decm_carousel_apply_event_selection_query_args(
			$args,
			$atts,
			array( 'id' => $event_id )
		);
	}
// 	echo '<pre>';
//  print_r($args);
//  exit;
	$max_pages = 1;
	if ( (int) $atts['limit'] > 0 ) {
		// Cap page discovery — never use posts_per_page => -1 (gateway timeouts).
		$max_page_find_args                   = $args;
		$max_page_find_args['posts_per_page'] = (int) apply_filters( 'decm_carousel_max_query_results', 150, $atts );
		if ( function_exists( 'decm_carousel_apply_query_meta_filters' ) ) {
			$max_page_find_args = decm_carousel_apply_query_meta_filters( $max_page_find_args, $atts );
		}
		$max_page_events = tribe_get_events( $max_page_find_args );
		if ( function_exists( 'decm_carousel_filter_event_posts' ) ) {
			// Do not early-stop on requested limit while estimating total pages.
			$page_atts          = $atts;
			$page_atts['limit'] = 0;
			$max_page_events    = decm_carousel_filter_event_posts( $max_page_events, $page_atts );
		}
		$max_pages = max( 1, (int) ceil( count( $max_page_events ) / (int) $atts['limit'] ) );
	}

	if ( function_exists( 'decm_carousel_apply_query_meta_filters' ) ) {
		$args = decm_carousel_apply_query_meta_filters( $args, $atts );
	}
	if ( function_exists( 'decm_carousel_apply_fetch_overscan' ) ) {
		$args = decm_carousel_apply_fetch_overscan( $args, $atts );
	}
	$event_posts = tribe_get_events( $args );
	if ( function_exists( 'decm_carousel_filter_event_posts' ) ) {
		$event_posts = decm_carousel_filter_event_posts( $event_posts, $atts );
	}

	$event_posts = apply_filters( 'decm_events_posts_fetch', $event_posts, $atts );

	$event_posts = array_values(
		array_filter(
			(array) $event_posts,
			static function ( $event_post ) use ( $atts, $post ) {
				return $event_post && ! apply_filters( 'decm_remove_events', false, $atts, $event_post );
			}
		)
	);
	$event_posts = function_exists( 'decm_carousel_unique_event_rows' )
		? decm_carousel_unique_event_rows( $event_posts )
		: array_values(
			array_reduce(
				$event_posts,
				static function ( $unique_events, $event_post ) {
					$event_id = is_object( $event_post ) && isset( $event_post->ID ) ? (int) $event_post->ID : 0;
					if ( $event_id && ! isset( $unique_events[ $event_id ] ) ) {
						$unique_events[ $event_id ] = $event_post;
					}
					return $unique_events;
				},
				array()
			)
		);

	if ( ! empty( $event_posts ) || apply_filters( 'decm_events_posts', false, $atts ) ) {
			
		$output = apply_filters( 'decm_start_events', $output, $event_posts, $atts );

				$cardoverStyle = '';
				$excerptLength = '';
				
				$columns_device = array('columns','columns_tablet','columns_phone');
				$columns_desktop = 'col-lg-4';
				$columns_tablet = 'col-md-12';
				$columns_phone = 'col-sm-12';

				foreach ($columns_device as $device){
					$columns_class = false;
					
					if (strpos($device, '_phone')){
						$breakpoint = 'sm';
					} elseif (strpos($device, '_tablet')){
						$breakpoint = 'md';
					} else {
						$breakpoint = 'lg';
					}

					if (isset($atts[$device]) && $atts[$device]){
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
							case 6:
								$columns_class = "col-{$breakpoint}-2";
								break;
						}

						if (strpos($device, '_phone')){
							$columns_phone = $columns_class;
						} elseif (strpos($device, '_tablet')){
							$columns_tablet = $columns_class;
						} else {
							$columns_desktop = $columns_class;
						}
					}
				}

				$layout_attr = isset( $atts['layout'] ) ? (string) $atts['layout'] : 'list';
				if ( in_array( $layout_attr, array( 'grid', 'standard' ), true ) ) {
					$layout_attr = 'grid';
				} elseif ( 'cover' !== $layout_attr ) {
					$layout_attr = 'list';
				}

				$items = '3';
				if ( 'list' === $layout_attr ) {
					$list_cols_desktop = in_array( (string) ( $atts['list_columns'] ?? '1' ), array( '1', '2' ), true )
						? (string) $atts['list_columns']
						: '1';
					$items = $list_cols_desktop;
				} elseif ( in_array( (string) $atts['columns'], array( '1', '2', '3', '4' ), true ) ) {
					$items = (string) $atts['columns'];
				}
				$carousel_items_tablet = $items;
				$carousel_items_phone  = $items;
				if ( 'list' === $layout_attr ) {
					$carousel_items_tablet = in_array( (string) ( $atts['list_column_tablet'] ?? $atts['list_columns'] ?? '1' ), array( '1', '2' ), true )
						? (string) ( $atts['list_column_tablet'] ?? $atts['list_columns'] ?? '1' )
						: '1';
					$carousel_items_phone = in_array( (string) ( $atts['list_column_phone'] ?? $carousel_items_tablet ), array( '1', '2' ), true )
						? (string) ( $atts['list_column_phone'] ?? $carousel_items_tablet )
						: '1';
				} else {
					$carousel_items_tablet = (string) ( $atts['column_tablet'] ?? $items );
					$carousel_items_phone  = (string) ( $atts['column_phone'] ?? $carousel_items_tablet );
				}
				$event_posts_count = count( (array) $event_posts );
				$loopStatus        = $event_posts_count > (int) $items ? '1' : '';

					
		$carousel_cols_class = 'decm-carousel-cols-' . esc_attr( (string) $atts['columns'] );
		$layout_wrapper_class = '';
		$list_cols_class      = '';
		if ( 'cover' === $layout_attr ) {
			$layout_wrapper_class = 'grid-container cover-container';
		} elseif ( in_array( $layout_attr, array( 'grid', 'standard' ), true ) ) {
			$layout_attr          = 'grid';
			$layout_wrapper_class = 'grid-container decm-grid-cols-' . esc_attr( (string) ( $atts['columns'] ?? '3' ) );
		} else {
			$layout_wrapper_class = 'list-container';
			$list_cols_class      = ' decm-list-cols-' . esc_attr( (string) ( $atts['list_columns'] ?? '1' ) );
		}
		$allowed_image_aligns = array( 'leftimage_rightdetail', 'topimage_bottomdetail', 'rightimage_leftdetail', 'centerimage_bottomdetail', 'blog_layout' );
		$image_align_class   = in_array( $atts['image_align'], $allowed_image_aligns, true ) ? $atts['image_align'] : 'leftimage_rightdetail';
		$button_align_class  = ( ( $atts['button_align'] ?? '' ) === 'true' ) ? ' button-align-enabled' : '';
		$feature_image_class = self::isValid( $atts['thumb'] ?? '' ) ? ' feature-image-enabled' : '';
		$callout_enabled_class = ( ( $atts['show_callout_box'] ?? '' ) === 'on' ) ? ' callout-enabled' : '';

		$carousel_columns_type = ( 'list' === $layout_attr ) ? $items : (string) ( $atts['columns'] ?? '3' );

		$list_cols_data_attrs = '';
		if ( 'list' === $layout_attr ) {
			$list_cols_data_attrs = sprintf(
				' data-list-columns-desktop="%1$s" data-list-columns-tablet="%2$s" data-list-columns-phone="%3$s"',
				esc_attr( decm_event_display_normalize_list_columns( $atts['list_columns'] ?? '1' ) ),
				esc_attr( decm_event_display_normalize_list_columns( $atts['list_column_tablet'] ?? $atts['list_columns'] ?? '1' ) ),
				esc_attr( decm_event_display_normalize_list_columns( $atts['list_column_phone'] ?? $atts['list_column_tablet'] ?? '1' ) )
			);
		}

		$output .= apply_filters(
			'decm_eventss_wrapper_div',
			'<div class="ecs-event-list events-main__container event-display_style decm-event-carousel ' . $layout_wrapper_class . $list_cols_class . ' ' . $carousel_cols_class . $button_align_class . $feature_image_class . $callout_enabled_class . ( ( $atts['show_arrows'] ?? 'on' ) === 'on' ? ' decm-carousel-nav-on' : '' ) . '"' . $list_cols_data_attrs . '>',
			$atts
		);
		static $carousel_a11y_seq = 0;
		$carousel_a11y_seq++;
		$carousel_region_label = sprintf(
			/* translators: %d: carousel instance number on the page */
			__( 'Events carousel %d', 'decm-divi-event-calendar-module' ),
			$carousel_a11y_seq
		);
		$output .= apply_filters(
			'decm_eventss_div',
			'<div role="region" aria-label="' . esc_attr( $carousel_region_label ) . '" class="owl-carousel diec_event_carousel_style_class append_events row_equal ' . $image_align_class . '" data-layout="' . esc_attr( $layout_attr ) . '" data-button-align="' . esc_attr( $atts['button_align'] ?? 'false' ) . '" data-autoplay="' . $atts['autoplay'] . '" show_arrows="' . $atts['show_arrows'] . '" show_arrows_tablet="' . $atts['show_arrows'] . '" show_arrows_phone="' . $atts['show_arrows'] . '" show_control="' . $atts['show_control'] . '" show_control_tablet="' . $atts['show_control'] . '" show_control_phone="' . $atts['show_control'] . '" data-mouse-drag="' . $atts['mouse_drag'] . '" data-touch-drag="' . $atts['touch_drag'] . '" data-autoplaytimeout="' . $atts['autoplay_Speed'] . '" data-hoverpause="' . $atts['autoplay_hoverpause'] . '" columns_type="' . esc_attr( $carousel_columns_type ) . '" data-items-tablet="' . esc_attr( $carousel_items_tablet ) . '" data-items-phone="' . esc_attr( $carousel_items_phone ) . '" data="' . $items . '" image_align="' . $atts['image_align'] . '" loopstatus="' . $loopStatus . '">',
			$atts
		);
		$atts['contentorder'] = explode( ',', $atts['contentorder'] );

		foreach( (array) $event_posts as $post_index => $event_post ) {
			
	//		setup_postdata( $event_post->ID );
			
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
			$featured_class = ( get_post_meta( $event_post->ID , '_tribe_featured', true ) ? ' ecs-featured-event' : '' );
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
			// style="'.$eventInnerStyle.'"

			$resolved_event_link = function_exists( 'decm_carousel_resolve_event_link' )
				? decm_carousel_resolve_event_link( $event_post->ID, $atts )
				: array(
					'url'     => tribe_get_event_link( $event_post->ID ),
					'target'  => '',
					'enabled' => true,
				);
			$entire_event_overlay = '';
			if (
				'on' === ( $atts['entire_event_clickable'] ?? 'off' )
				&& 'disable_link' !== ( $atts['single_event_link'] ?? 'default' )
				&& ! empty( $resolved_event_link['enabled'] )
				&& ! empty( $resolved_event_link['url'] )
			) {
				$overlay_link_label = sprintf(
					/* translators: %s: event title */
					__( 'View event: %s', 'decm-divi-event-calendar-module' ),
					get_the_title( $event_post->ID )
				);
				$entire_event_overlay = '<a class="ecs_event_clickable" href="' . esc_url( $resolved_event_link['url'] ) . '" aria-label="' . esc_attr( $overlay_link_label ) . '" rel="bookmark"' . ( $resolved_event_link['target'] ?? '' ) . ' style="position:absolute;top:0;left:0;width:100%;height:100%;z-index:5;"></a>';
			}

			$button_align_enabled  = ( ( $atts['button_align'] ?? '' ) === 'true' );
			$act_post_align_class  = $button_align_enabled ? ' button-align-enabled' : '';
			$details_col_extra     = $button_align_enabled ? ' carousel-details-column button-align-enabled' : '';
			$details_column_class  = 'details-column' . $details_col_extra;
			$list_layout_mode      = 'list' === ( $atts['layout'] ?? '' );
			$event_container_class = '';
			$event_container_style = '';
			$inner_layout_class    = 'row';
			$list_inner_wrapper_class = '';
			if ( $list_layout_mode ) {
				$list_layout_slug         = sanitize_html_class( (string) ( $atts['list_layout'] ?? 'image_detail' ) );
				$list_inner_wrapper_class = 'event-container ' . $list_layout_slug . ( $button_align_enabled ? ' button-align-enabled' : '' );
				$inner_layout_class       = 'main-layout-container';
			} elseif ( 'grid' === ( $atts['layout'] ?? '' ) || 'cover' === ( $atts['layout'] ?? '' ) ) {
				$event_container_class = ' event-container' . ( $button_align_enabled ? ' button-align-enabled' : '' );
				$inner_layout_class    = 'main-layout-container' . ( $button_align_enabled ? ' button-align-enabled' : '' );
			}
			// Feed parity: cover uses a real .tribe-events-event-image node (not CSS background-image)
			// so Design → Image border / shadow / aspect ratio can target it.
			$cover_image_markup = '';
			if ( 'cover' === ( $atts['layout'] ?? '' ) && self::isValid( $atts['thumb'] ?? '' ) ) {
				$cover_size = function_exists( 'decm_get_default_event_image_size' ) ? decm_get_default_event_image_size() : 'medium_large';
				$is_lcp_cover = ( 0 === (int) $post_index );
				$cover_attrs  = function_exists( 'decm_get_event_image_loading_attrs' )
					? array_merge(
						decm_get_event_image_loading_attrs( $is_lcp_cover ),
						array( 'class' => 'attachment-medium_large size-medium_large wp-post-image' )
					)
					: array(
						'class'    => 'attachment-medium_large size-medium_large wp-post-image',
						'loading'  => $is_lcp_cover ? 'eager' : 'lazy',
						'decoding' => 'async',
					);
				$cover_html = get_the_post_thumbnail( $event_post->ID, $cover_size, $cover_attrs );
				if ( $cover_html && ! $is_lcp_cover && function_exists( 'decm_prepare_owl_lazy_image_html' ) ) {
					$cover_html = decm_prepare_owl_lazy_image_html( $cover_html );
				}
				if ( $cover_html ) {
					$cover_image_markup = '<div class="tribe-events-event-image">' . $cover_html . '</div>';
				}
			}
			$cover_overlay_markup = '';
			if (
				'cover' === ( $atts['layout'] ?? '' )
				&& in_array( (string) ( $atts['show_image_overlay'] ?? 'on' ), array( 'on', 'true', '1' ), true )
			) {
				// Background (solid / global / gradient / image) comes from ModuleStylesTrait.
				$cover_overlay_markup = '<div class="cover_overlayop"></div>';
			}

			$list_grid_columns   = '';
			$list_article_style  = 'position:relative;';
			$inner_layout_style  = '';
			if ( $list_layout_mode && function_exists( 'decm_event_display_build_list_layout_grid_columns' ) ) {
				$list_layout_type   = (string) ( $atts['list_layout'] ?? 'image_detail' );
				// Match React: image track follows the Show Feature Image setting, not whether this event has a thumb.
				// When setting is on but no image exists, an empty image-column is still rendered so details stay in the right track.
				$list_include_image = self::isValid( $atts['thumb'] ?? '' );
				$list_grid_columns  = decm_event_display_build_list_layout_grid_columns(
					$list_layout_type,
					! empty( $module_attrs )
						? decm_event_display_resolve_list_layout_column_widths( $list_layout_type, $module_attrs, 'desktop' )
						: array(),
					$list_include_image
				);
				if ( ! empty( $list_grid_columns ) ) {
					$list_has_separate_button = in_array(
						$list_layout_type,
						array( 'callout_image_detail_button', 'callout_detail_image_button', 'calloutOnImage_Datail_button' ),
						true
					);
					$list_stretch_rows   = $list_has_separate_button || $button_align_enabled;
					$list_article_style .= 'display:grid;align-items:' . ( $list_stretch_rows ? 'stretch' : 'start' ) . ';gap:20px;grid-template-columns:' . $list_grid_columns . ';';
				}
			}

			if ( $list_layout_mode ) {
				$event_start_markup = '<div class="ecs-event ecs-event-posts clearfix' . implode( '', $category_slugs ) . $featured_class . apply_filters( 'decm_events_classes', '', $atts, $post ) . '"><div class="' . esc_attr( $list_inner_wrapper_class ) . '"><article id="event_article_' . $event_post->ID . '" class="act-post et_pb_with_border main-layout-container' . $act_post_align_class . '" style="' . esc_attr( $list_article_style ) . '">' . $entire_event_overlay;
			} else {
				$event_start_markup = '<div class="ecs-event ecs-event-posts clearfix' . $event_container_class . implode( '', $category_slugs ) . $featured_class . apply_filters( 'decm_events_classes', '', $atts, $post ) . '"' . $event_container_style . ' >' . $cover_image_markup . $cover_overlay_markup . '<article id="event_article_' . $event_post->ID . '" class="act-post et_pb_with_border' . $act_post_align_class . '" style="position:relative;z-index:3;">' . $entire_event_overlay . '<div class="' . esc_attr( $inner_layout_class ) . '"' . $inner_layout_style . ' > ';
			}

			$event_output .= apply_filters( 'decm_events_start_tag', $event_start_markup, $atts, $post );

			// Put Values into $event_output
			if ( self::isValid( $atts['thumb'] ) ){
					
			}
			else{
// 					$event_output .= '<div class="col-md-12">';
			}
			
		   $classShowDataOneLine ='';
		   $classShowDataOneLine = $atts['show_data_one_line'] == 'true' ? ' decm-show-data-display-block ' : ' ';
		   if ( 'true' === ( $atts['show_data_one_line'] ?? '' ) && 'true' === ( $atts['stack_label_icon'] ?? '' ) ) {
			   $classShowDataOneLine .= 'stacked ';
		   }
		 $start_time='';
		 $end_time ='';
		 $set_timezone='';
		 $set_timezone=  '';//$atts['show_timezone']=='true'?" ".Tribe__Events__Timezones::get_event_timezone_string($event_post->ID ):"";
		 $start_time=$atts['timeformat']==''? tribe_get_start_time($event_post->ID,get_option( 'time_format' )):tribe_get_start_time($event_post->ID,$atts['timeformat']);  
		 $end_time=$atts['timeformat']==''? tribe_get_end_time($event_post->ID,get_option( 'time_format' )).$set_timezone:tribe_get_end_time($event_post->ID,$atts['timeformat']).$set_timezone;
		 $same_date_for_time = tribe_get_start_date( $event_post->ID, null, get_option( 'date_format' ) ) === tribe_get_end_date( $event_post->ID, null, get_option( 'date_format' ) );
		 $same_time_for_time = tribe_get_start_time( $event_post->ID, get_option( 'time_format' ) ) === tribe_get_end_time( $event_post->ID, get_option( 'time_format' ) );
		 $show_end_time_in_output = ( 'on' === ( $atts['show_end_time_details'] ?? 'on' ) ) && ! ( $same_date_for_time && $same_time_for_time );
		 $is_all_day_event = function_exists( 'tribe_event_is_all_day' ) && tribe_event_is_all_day( $event_post->ID );
		 $has_displayable_time = $is_all_day_event || ! is_null( tribe_get_start_time( $event_post->ID ) );
		 $time_preposition_on = ! $is_all_day_event && ( ( $atts['show_preposition'] ?? '' ) === 'true' );
		 if ( $is_all_day_event ) {
			 $start_time = __( 'All Day Event', 'decm-divi-event-calendar-module' );
			 $end_time   = '';
			 $show_end_time_in_output = false;
		 }
		 $carousel_end_time_detail = static function( $prefix ) use ( $show_end_time_in_output, $end_time, $atts, $event_post ) {
			 if ( ! $show_end_time_in_output || '' === trim( (string) $end_time ) ) {
				 return '';
			 }
			 return apply_filters( 'decm_events_list_details', $prefix . $end_time, $atts, $event_post );
		 };
		 $start_date='';
		 $end_date ='';
		 $showicondate ="";
		 $showicontime="";
		 $showicon="";
		 $showlabel="";
		 $showlabeldate="";
		 $showlabeltime="";
		$start_date= $atts['dateformat']==""? tribe_get_start_date( $event_post->ID,null,get_option( 'date_format' )):tribe_get_start_date( $event_post->ID,null,$atts['dateformat']);
		$end_date = '';
		if ( 'on' === ( $atts['show_end_date_details'] ?? 'on' ) ) {
			$end_date = $atts['dateformat'] == '' ? ' - ' . tribe_get_end_date( $event_post->ID, null, get_option( 'date_format' ) ) : ' - ' . tribe_get_end_date( $event_post->ID, null, $atts['dateformat'] );
		}  
		$image_center="";
		if($atts['align']=="center"){
			$image_center="decm-show-image-center";
		}
		if($atts['align']=="left"){
			$image_center="decm-show-image-left";
		}
		if($atts['align']=="right"){
			$image_center="decm-show-image-right";
		}
	
		
		if ( !empty( $atts['dateformat'] ) ) {

			$showdate=""; //setDateFormat($atts['dateformat']);
			
		}
		else{
			$showdate = get_option('date_format');
		}

		// echo "Hello";
		
			$details_column_open = false;
			$detail_center_open  = false;
			$inline_details_open = false;
			$list_layouts_separate_image = array( 'detail_image', 'callout_detail_image', 'callout_detail_image_button' );

			foreach ( apply_filters( 'decm_events_contentorder', $atts['contentorder'], $atts, $event_post ) as $contentorder ) {
				
				switch ( trim( $contentorder ) ) {
					case 'callout':
						$callout_atts = $atts;
						if ( 'cover' === ( $atts['layout'] ?? '' ) ) {
							$callout_atts['callout_box_layout_class'] = 'callout-box-cover';
							// React cover: CalloutOnImage is a direct child of .main-layout-container.
							$event_output .= self::render_image_callout_box( $event_post, $callout_atts );
							break;
						} elseif ( 'list' === ( $atts['layout'] ?? '' ) ) {
							$callout_atts['callout_box_layout_class'] = 'callout-box-list';
						} else {
							$callout_atts['callout_box_layout_class'] = 'callout_box';
						}
						$event_output .= '<div class="callout-column seprate_col">' . self::render_image_callout_box( $event_post, $callout_atts ) . '</div>';
						break;
					
					case 'title':
						$event_output .= '<div class="' . esc_attr( $details_column_class ) . '">';
						$details_column_open = true;
						self::open_carousel_detail_center( $event_output, $atts, $detail_center_open );
						if ( self::isValid( $atts['showtitle'] ) ) {
							$title_link_start = '';
							$title_link_end   = '';
							if (
								! empty( $resolved_event_link['enabled'] )
								&& function_exists( 'decm_carousel_should_show_title_link' )
								&& decm_carousel_should_show_title_link( $atts )
							) {
								$title_link_start = apply_filters( 'decm_events_list_title_link_start', '<a href="' . esc_url( $resolved_event_link['url'] ) . '" rel="bookmark"' . ( $resolved_event_link['target'] ?? '' ) . '>', $atts, $event_post );
								$title_link_end   = apply_filters( 'decm_events_list_title_link_end', '</a>', $atts, $event_post );
							}
							$header_tag = in_array( (string) ( $atts['header_level'] ?? '' ), array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $atts['header_level'] : 'h2';
							$event_output .= apply_filters( 'decm_events_details_start', '<'.$header_tag.' class="entry-title title1 summary">', $atts, $event_post ) . $title_link_start . esc_html( apply_filters( 'decm_events_list_title', get_the_title($event_post->ID), $atts, $post ) ) . $title_link_end .apply_filters( 'decm_events_title_tag_end', '</'.$header_tag.'>', $atts, $event_post );
						}
						break;
					case 'title2':
						$title2_link_start = '';
						$title2_link_end   = '';
						if (
							! empty( $resolved_event_link['enabled'] )
							&& function_exists( 'decm_carousel_should_show_title_link' )
							&& decm_carousel_should_show_title_link( $atts )
						) {
							$title2_link_start = apply_filters( 'decm_events_list_title_link_start', '<a href="' . esc_url( $resolved_event_link['url'] ) . '" rel="bookmark"' . ( $resolved_event_link['target'] ?? '' ) . '>', $atts, $event_post );
							$title2_link_end   = apply_filters( 'decm_events_list_title_link_end', '</a>', $atts, $event_post );
						}
						$event_output .= apply_filters( 'decm_events_details_start', '<h4 class="entry-title title2 summary">', $atts, $event_post ) .
										$title2_link_start . esc_html( apply_filters( 'decm_events_list_title', get_the_title($event_post->ID), $atts, $event_post ) ) . $title2_link_end .
								   apply_filters( 'decm_events_title_tag_end', '</h4>', $atts, $event_post );
						break;
					/**
					 * Show Author Name of every events
					 *
					 * @author bojana
					 */
					
					case 'organizer':
						self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
						if ( self::isValid( $atts['organizer'] ) ) {
							if(tribe_get_organizer($event_post->ID) != null){
								$showicon = self::get_carousel_detail_icon_class( $atts, 'organizer-ecs-icon' );
								$showlabel = self::build_carousel_detail_label( $atts, $atts['organizer_detail_label'] ?? __( 'Organizer', 'decm-divi-event-calendar-module' ) );
		
							$organizer_name_html = function_exists( 'decm_carousel_build_organizer_name_html' )
								? decm_carousel_build_organizer_name_html( $event_post->ID, $atts )
								: tribe_get_organizer( $event_post->ID );
							$event_output .= apply_filters( 'decm_events_organizer_tag_start', '<span class="'.$classShowDataOneLine.' ecs-organizer '.$showicon.'">', $atts, $event_post ) .
									   apply_filters( 'decm_events_organizer', ( 'true' === ( $atts['show_preposition'] ?? '' ) ? $showlabel . __( ' by ', 'decm-divi-event-calendar-module' ) : $showlabel ) . $organizer_name_html, $atts, $event_post, $excerptLength ) .
									   apply_filters( 'decm_events_organizer_tag_end', '</span>', $atts, $event_post );
						}
						//else{}
					}
						
						
						break;
						case 'price':
							self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
							if ( self::isValid( $atts['price'] ) ) {
								if(tribe_get_cost( $event_post->ID, true )!=null){
									$showicon = self::get_carousel_detail_icon_class( $atts, 'price-ecs-icon' );
								$showlabel = self::build_carousel_detail_label( $atts, $atts['price_detail_label'] ?? __( 'Price', 'decm-divi-event-calendar-module' ) );
								$event_output .= apply_filters( 'decm_events_price_tag_start', '<span class=" '.$classShowDataOneLine.' ecs-price '.$showicon.'">', $atts, $event_post ) .
										   apply_filters( 'decm_events_price', " ".$showlabel . tribe_get_cost( $event_post->ID, true ), $atts, $event_post, $excerptLength ) .
										   apply_filters( 'decm_events_price_tag_end', '</span>', $atts, $event_post );
							}
							//else{}
						}
							
							break;
						case 'ticket':
							self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
							if ( 'on' === ( $atts['show_price_ticket'] ?? 'on' ) && function_exists( 'decm_carousel_build_ticket_rsvp' ) ) {
								$ticket_rsvp = decm_carousel_build_ticket_rsvp( $event_post->ID, $atts );
								if ( ! empty( $ticket_rsvp['ticket'] ) ) {
									$showicon  = self::get_carousel_detail_icon_class( $atts, 'event-ticket-decm-icon' );
									$showlabel = self::build_carousel_detail_label( $atts, $atts['price_ticket_label'] ?? __( 'Ticket', 'decm-divi-event-calendar-module' ) );
									$event_output .= apply_filters( 'decm_events_ticket_tag_start', '<span class="' . $classShowDataOneLine . ' ecs-ticket ' . $showicon . '">', $atts, $event_post ) .
										apply_filters( 'decm_events_ticket', $showlabel . $ticket_rsvp['ticket'], $atts, $event_post ) .
										apply_filters( 'decm_events_ticket_tag_end', '</span>', $atts, $event_post );
								}
							}
							break;
						case 'rsvp':
							self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
							if ( 'on' === ( $atts['show_rsvp'] ?? 'on' ) && function_exists( 'decm_carousel_build_ticket_rsvp' ) ) {
								$ticket_rsvp = decm_carousel_build_ticket_rsvp( $event_post->ID, $atts );
								if ( ! empty( $ticket_rsvp['rsvp'] ) ) {
									$showicon  = self::get_carousel_detail_icon_class( $atts, 'event-rsvp-decm-icon' );
									$showlabel = self::build_carousel_detail_label( $atts, $atts['rsvp_label'] ?? __( 'RSVP', 'decm-divi-event-calendar-module' ) );
									$event_output .= apply_filters( 'decm_events_rsvp_tag_start', '<span class="' . $classShowDataOneLine . ' ecs-rsvp ' . $showicon . '">', $atts, $event_post ) .
										apply_filters( 'decm_events_rsvp', $showlabel . $ticket_rsvp['rsvp'], $atts, $event_post ) .
										apply_filters( 'decm_events_rsvp_tag_end', '</span>', $atts, $event_post );
								}
							}
							break;
					case 'thumbnail':
						if ( 'cover' === ( $atts['layout'] ?? '' ) ) {
							// Cover photo is already output as a sibling of <article>.
							break;
						}
						if (
							'list' === ( $atts['layout'] ?? '' )
							&& $details_column_open
							&& in_array( $atts['list_layout'] ?? '', $list_layouts_separate_image, true )
						) {
							self::close_carousel_detail_center( $event_output, $detail_center_open, $inline_details_open );
							$event_output         .= '</div>';
							$details_column_open   = false;
						}
						if ( self::isValid( $atts['thumb'] ) ) {
							$thumb_size = function_exists( 'decm_get_default_event_image_size' ) ? decm_get_default_event_image_size() : 'medium_large';
							if ( ! empty( $atts['thumbwidth'] ) && 'full' !== $atts['thumbwidth'] ) {
								$thumbWidth  = is_numeric( $atts['thumbwidth'] ) ? (int) $atts['thumbwidth'] : (int) substr( $atts['thumbwidth'], 0, strlen( $atts['thumbwidth'] ) - 2 );
								$thumbHeight = is_numeric( $atts['thumbheight'] ) ? (int) $atts['thumbheight'] : 9999;
								if ( $thumbWidth > 0 ) {
									$thumb_size = array( $thumbWidth, $thumbHeight );
								}
							}
							$is_lcp_thumb = ( 0 === (int) $post_index ) && 'cover' !== ( $atts['layout'] ?? '' );
							$thumb_attrs  = function_exists( 'decm_get_event_image_loading_attrs' )
								? decm_get_event_image_loading_attrs( $is_lcp_thumb )
								: array(
									'loading'  => $is_lcp_thumb ? 'eager' : 'lazy',
									'decoding' => 'async',
								);
							$thumb = get_the_post_thumbnail(
								$event_post->ID,
								apply_filters( 'decm_events_thumbnail_size', $thumb_size, $atts, $event_post ),
								$thumb_attrs
							);
							if ( $thumb && ! $is_lcp_thumb && function_exists( 'decm_prepare_owl_lazy_image_html' ) ) {
								$thumb = decm_prepare_owl_lazy_image_html( $thumb );
							}

							// React keeps the image column when Show Feature Image is on even if thumb URL is missing
							// (API sets thumb:false; JS checks !== undefined). Empty shell preserves list grid placement.
							$is_list_or_grid = ( 'list' === ( $atts['layout'] ?? '' ) || 'grid' === ( $atts['layout'] ?? '' ) );
							if ( ! $thumb && $is_list_or_grid ) {
								if ( 'grid' === ( $atts['layout'] ?? '' ) ) {
									// No image: keep the callout in-flow (callout-box-cover). Overlay callout_box
									// is position:absolute and disappears when the empty image shell has no height.
									if ( ! empty( $atts['show_callout_box'] ) && 'off' !== $atts['show_callout_box'] ) {
										$image_callout_atts = $atts;
										$image_callout_atts['callout_box_layout_class'] = 'callout-box-cover';
										$event_output .= '<div class="image-column image-only"><div class="image-align ' . esc_attr( $image_center ) . ' img-width imge_callout">';
										$event_output .= self::render_image_callout_box( $event_post, $image_callout_atts );
										$event_output .= '</div></div>';
									}
									break;
								}

								$image_column_class = self::carousel_list_callout_overlays_image( $atts['list_layout'] ?? '' )
									? 'image-column with-callout-overlay'
									: 'image-column image-only';
								$event_output .= '<div class="' . esc_attr( $image_column_class ) . '"><div class="image-align ' . esc_attr( $image_center ) . ' img-width imge_callout">';
								$event_output .= '<div class="feature-image" style="position:relative;">';
								// Match React callout-on-image: still overlay callout inside the empty feature-image shell.
								if ( self::carousel_list_callout_overlays_image( $atts['list_layout'] ?? '' ) ) {
									$image_callout_atts = $atts;
									$image_callout_atts['callout_box_layout_class'] = 'callout-box-list callout-box-list-on-Image';
									$event_output .= self::render_image_callout_box( $event_post, $image_callout_atts );
								}
								$event_output .= '</div></div></div>';
								break;
							}

							if ( ! $thumb ) {
								break;
							}

							if ( $is_list_or_grid ) {
								$overlays_image = ( 'grid' === ( $atts['layout'] ?? '' ) )
									|| ( 'list' === ( $atts['layout'] ?? '' ) && self::carousel_list_callout_overlays_image( $atts['list_layout'] ?? '' ) );
								$image_column_class = $overlays_image
									? 'image-column with-callout-overlay'
									: 'image-column image-only';
								$event_output .= '<div class="' . esc_attr( $image_column_class ) . '"><div class="image-align ' . esc_attr( $image_center ) . ' img-width imge_callout">';
							} elseif($atts['image_align'] == 'topimage_bottomdetail' &&  ($atts['columns'] == 1 || $atts['columns'] == 2)){
								$event_output.='<div class="'.$image_center.' col-md-'.($atts['columns'] == 1 ? '12' : '12').'">';
							} elseif($atts['image_align'] == 'centerimage_bottomdetail' &&  ($atts['columns'] == 1 || $atts['columns'] == 2)){
								$event_output.='<div class="decm-show-image-center col-md-'.($atts['columns'] == 1 ? '12' : '12').'">';
							} else{
								$event_output.='<div class="'.$image_center.' col-md-'.($atts['columns'] > 2 ? '12' : '4').'">';
							}
							if ( 'list' !== ( $atts['layout'] ?? '' ) && 'grid' !== ( $atts['layout'] ?? '' ) ) {
								$event_output .= '<div class="img-width imge_callout with-callout-overlay">';
							}
							$image_link_start = '';
							$image_link_end   = '';
							if (
								! empty( $resolved_event_link['enabled'] )
								&& function_exists( 'decm_carousel_should_show_image_link' )
								&& decm_carousel_should_show_image_link( $atts )
							) {
								$image_link_label = sprintf(
									/* translators: %s: event title */
									__( 'View event: %s', 'decm-divi-event-calendar-module' ),
									get_the_title( $event_post->ID )
								);
								$image_link_start = apply_filters( 'decm_events_thumbnail_link_start', '<a class="dec-image-overlay-url" href="' . esc_url( $resolved_event_link['url'] ) . '" aria-label="' . esc_attr( $image_link_label ) . '"' . ( $resolved_event_link['target'] ?? '' ) . '>', $atts, $event_post );
								$image_link_end   = apply_filters( 'decm_events_thumbnail_link_end', '</a>', $atts, $event_post );
							}
							// Keep callout outside the image <a> so overflow/stacking cannot cover it (React parity).
							$event_output .= $image_link_start;
							$event_output .= '<div class="feature-image" style="position:relative;">';
							$event_output .= apply_filters( 'decm_events_thumbnail', $thumb, $atts, $event_post );
							$event_output .= '</div>';
							$event_output .= $image_link_end;
							$image_callout_atts = $atts;
							if ( 'cover' === ( $atts['layout'] ?? '' ) ) {
								$image_callout_atts['callout_box_layout_class'] = 'callout-box-cover';
							} elseif ( 'list' === ( $atts['layout'] ?? '' ) ) {
								$image_callout_atts['callout_box_layout_class'] = self::carousel_list_callout_overlays_image( $atts['list_layout'] ?? '' )
									? 'callout-box-list callout-box-list-on-Image'
									: 'callout-box-list';
							} else {
								$image_callout_atts['callout_box_layout_class'] = 'callout_box';
							}
							$should_render_image_callout = 'list' !== ( $atts['layout'] ?? '' )
								|| self::carousel_list_callout_overlays_image( $atts['list_layout'] ?? '' );
							if ( $should_render_image_callout ) {
								$event_output .= self::render_image_callout_box( $event_post, $image_callout_atts );
							}
							if ( 'list' !== ( $atts['layout'] ?? '' ) && 'grid' !== ( $atts['layout'] ?? '' ) ) {
								$event_output .= '</div>';
							}
							$event_output .= $is_list_or_grid ? '</div></div>' : '</div>';
						} elseif (
							'list' === ( $atts['layout'] ?? '' )
							&& self::carousel_list_callout_overlays_image( $atts['list_layout'] ?? '' )
						) {
							// Thumb setting off but contentorder still has thumbnail: promote callout (React parity).
							$fallback_callout_atts = $atts;
							$fallback_callout_atts['callout_box_layout_class'] = 'callout-box-list';
							$event_output .= '<div class="callout-column seprate_col">' . self::render_image_callout_box( $event_post, $fallback_callout_atts ) . '</div>';
						}
						break;

					case 'excerpt':
						self::close_carousel_inline_details( $event_output, $inline_details_open );
						if ( self::isValid( $atts['excerpt'] ) ) {
							$excerpt_length_setting = is_numeric( $atts['excerpt'] ) ? intval( $atts['excerpt'] ) : 270;
							$excerpt_content        = $atts['excerpt_content'] ?? 'show_excerpt';

							if ( function_exists( 'decm_excerpt_content_is_description' ) && decm_excerpt_content_is_description( $excerpt_content ) ) {
								$html_desc = function_exists( 'decm_format_event_description_excerpt_html' )
									? decm_format_event_description_excerpt_html( (int) $event_post->ID, $excerpt_length_setting )
									: '';
								if ( '' !== $html_desc ) {
									$event_output .= '<div class="event__des_excer">';
									$event_output .= apply_filters( 'decm_events_excerpt_tag_start', '<div class="' . $classShowDataOneLine . ' ecs-excerpt">', $atts, $event_post ) .
										apply_filters( 'decm_events_excerpt', wp_kses_post( $html_desc ), $atts, $event_post, $excerpt_length_setting ) .
										apply_filters( 'decm_events_excerpt_tag_end', '</div>', $atts, $event_post );
									$event_output .= '</div>';
								}
							} else {
								$excerpt_text = self::get_excerpt( $event_post->ID, $excerpt_length_setting, 'excerpt' );
								if ( '' !== $excerpt_text ) {
									$event_output .= '<div class="event__des_excer">';
									$event_output .= apply_filters( 'decm_events_excerpt_tag_start', '<p class="' . $classShowDataOneLine . ' ecs-excerpt">', $atts, $event_post ) .
										apply_filters( 'decm_events_excerpt', esc_html( $excerpt_text ), $atts, $event_post, $excerpt_length_setting ) .
										apply_filters( 'decm_events_excerpt_tag_end', '</p>', $atts, $event_post );
									$event_output .= '</div>';
								}
							}
						}
						break;
					
						case 'weburl':
							self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
							if ( self::isValid( $atts['weburl'] ) ) {
								$website_link_html = function_exists( 'decm_carousel_build_website_html' )
									? decm_carousel_build_website_html( $event_post->ID, $atts )
									: '';
								if ( ! empty( $website_link_html ) ) {
									$showicon  = self::get_carousel_detail_icon_class( $atts, 'weburl-ecs-icon' );
									$showlabel = self::build_carousel_detail_label( $atts, $atts['website_label'] ?? __( 'Website', 'decm-divi-event-calendar-module' ) );
									$event_output  .= apply_filters( 'decm_events_weburl_tag_start', '<span class="' . $classShowDataOneLine . ' ecs-weburl ' . $showicon . '">', $atts, $event_post ) .
										apply_filters( 'decm_events_weburl', $showlabel . $website_link_html, $atts, $event_post ) .
										apply_filters( 'decm_events_weburl_tag_end', '</span>', $atts, $event_post );
								}
							}
							break; 
						case 'additional_fields':
							self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
							if ( self::isValid( $atts['additional_fields'] ?? '' ) && function_exists( 'decm_get_event_additional_fields' ) ) {
								$fields = decm_get_event_additional_fields( $event_post->ID );
								if ( ! empty( $fields ) ) {
									// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in decm_render_event_additional_fields().
									$event_output .= decm_render_event_additional_fields(
										$fields,
										decm_additional_fields_render_args_from_module_atts(
											$atts,
											$atts['additional_field_settings'] ?? array()
										)
									);
								}
							}
							break;
						case 'date':
							self::open_carousel_detail_center( $event_output, $atts, $detail_center_open );
							self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );

							if ( self::isValid( $atts['eventdetails'] ) || $atts['showtime']== 'true' ) {
								if($atts['showtime']== 'true'){
								if($atts['show_data_one_line'] == 'true'){
									$showlabeltime = $has_displayable_time ? self::build_carousel_detail_label( $atts, $atts['details_time_label'] ?? __( 'Time', 'decm-divi-event-calendar-module' ) ) : '';
									$showlabeldate = self::build_carousel_detail_label( $atts, $atts['date_detail_label'] ?? __( 'Date', 'decm-divi-event-calendar-module' ) );
									$showicontime = $has_displayable_time ? self::get_carousel_detail_icon_class( $atts, 'eventTime-ecs-icon' ) : '';
									$showicondate = self::get_carousel_detail_icon_class( $atts, 'eventDate-ecs-icon' );
									//	if($atts['show_icon_label']=="label" && $atts['show_data_one_line'] == 'true'){$showlabeldate="<span class=ecs-detail-label>Date: </span>";$showlabeltime="<span class=ecs-detail-label>Time: </span>";}
								//elseif($atts['show_icon_label']=="icon" && $atts['show_data_one_line'] == 'true'){$showicondate="eventDate-ecs-icon"; $showicontime="eventTime-ecs-icon"; }
								if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))!= tribe_get_end_time($event_post->ID,get_option( 'time_format' )))
					{
								if ( self::isValid( $atts['eventdetails'] ) ) {
									$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$showlabeldate.$start_date, $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
								if($atts['showtime']== 'true' && $has_displayable_time){
									$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details', $time_preposition_on ?$showlabeltime." @ ".$start_time : $showlabeltime.$start_time, $atts, $event_post ) .
									$carousel_end_time_detail( $time_preposition_on ? '- @ ' : ' - ' ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
					}
					if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))== tribe_get_end_time($event_post->ID,get_option( 'time_format' )))
					{
								if ( self::isValid( $atts['eventdetails'] ) ) {
									$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$showlabeldate.$start_date, $atts, $event_post ) .
									//apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
								if($atts['showtime']== 'true' && $has_displayable_time){
									$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details', $time_preposition_on ? $showlabeltime . ' @ ' . $start_time : $showlabeltime . $start_time, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
					}
					if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))!= tribe_get_end_time($event_post->ID,get_option( 'time_format' )))
					{
								if ( self::isValid( $atts['eventdetails'] ) ) {
									$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$showlabeldate.$start_date, $atts, $event_post ) .
									//apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
								if($atts['showtime']== 'true' && $has_displayable_time){
									$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details', $time_preposition_on ?$showlabeltime." @ ".$start_time : $showlabeltime.$start_time, $atts, $event_post ) .
									$carousel_end_time_detail( $time_preposition_on ? '- @ ' : ' - ' ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
					}
					if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))== tribe_get_end_time($event_post->ID,get_option( 'time_format' )))
					{
								if ( self::isValid( $atts['eventdetails'] ) ) {
									$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$showlabeldate.$start_date, $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
								if($atts['showtime']== 'true' && $has_displayable_time){
									$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details', $time_preposition_on ?$showlabeltime." @ ".$start_time : $showlabeltime.$start_time, $atts, $event_post ) .
									$carousel_end_time_detail( $time_preposition_on ? '- @ ' : ' - ' ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
					}
				}
								
								elseif($atts['show_data_one_line']=="false"){
									if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))!= tribe_get_end_time($event_post->ID,get_option( 'time_format' ))){
								if ( self::isValid( $atts['eventdetails'] ) ) {
									$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
								if($atts['showtime']== 'true' && $has_displayable_time){
									$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$time_preposition_on ? " @ ".$start_time:" ".$start_time,  $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );	
								}
							
								if ( self::isValid( $atts['eventdetails'] ) ) {
									$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
								if($atts['showtime']== 'true' && $has_displayable_time){
									$event_output.=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time">', $atts, $event_post ) .
									$carousel_end_time_detail( $time_preposition_on ? ' @ ' : ' ' ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								}
							}
								if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))== tribe_get_end_time($event_post->ID,get_option( 'time_format' ))){
									if ( self::isValid( $atts['eventdetails'] ) ) {
										$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
										apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
										apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
									}
									if($atts['showtime']== 'true' && $has_displayable_time){
										$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time">', $atts, $event_post ) .
										apply_filters( 'decm_events_list_details', $time_preposition_on ? ' @ ' . $start_time : ' ' . $start_time, $atts, $event_post ) .
										apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
									}
								}
									if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))== tribe_get_end_time($event_post->ID,get_option( 'time_format' ))){
										if ( self::isValid( $atts['eventdetails'] ) ) {
											$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
											apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
											apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
										}
										if($atts['showtime']== 'true' && $has_displayable_time){	
											$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time">', $atts, $event_post ) .
											apply_filters( 'decm_events_list_details',$time_preposition_on ? " @ ".$start_time:" ".$start_time,  $atts, $event_post ) .
											apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );	
										}
										if ( self::isValid( $atts['eventdetails'] ) ) {
											$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
											apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
											apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
										}
										if($atts['showtime']== 'true' && $has_displayable_time){
											$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time">', $atts, $event_post ) .
											$carousel_end_time_detail( $time_preposition_on ? ' @ ' : ' ' ) .
											apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
										}
										}
										if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))!= tribe_get_end_time($event_post->ID,get_option( 'time_format' ))){
											if ( self::isValid( $atts['eventdetails'] ) ) {
												$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
												apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
												apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
											}
											if($atts['showtime']== 'true' && $has_displayable_time){	
												$event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time">', $atts, $event_post ) .
												apply_filters( 'decm_events_list_details',$time_preposition_on ? " @ ".$start_time:" ".$start_time,  $atts, $event_post ) .
												$carousel_end_time_detail( ' - ' ) .
												apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
											}
										}
								}
							}
								elseif($atts['showtime']=="false"){
								if($atts['show_data_one_line'] == 'true'){
									if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))){
									$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
									}
									if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))){
										$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
										apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
										apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
										}
									}
									
									elseif($atts['show_data_one_line']=="false"){
										if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))){
									$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post ).
									apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
									apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
									}
									if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))){
										$event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time">', $atts, $event_post ) .
										apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
										apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
										}
									}

								}
							
							}
							// $event_output.='</div>';
							break;					

							case 'venue':
								self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
								if ( self::isValid( $atts['venue'] ) and function_exists( 'tribe_has_venue' ) and tribe_has_venue($event_post->ID) ) {
									if(tribe_get_venue($event_post->ID)!=null){
										$showicon = self::get_carousel_detail_icon_class( $atts, 'venue-ecs-icon' );
										$showlabel = self::build_carousel_detail_label( $atts, $atts['venue_detail_label'] ?? __( 'Venue', 'decm-divi-event-calendar-module' ) );
									$event_output .= apply_filters( 'decm_events_venue_tag_start', '<span class="'.$classShowDataOneLine.'ecs-venue duration venue '.$showicon.'">', $atts, $event_post ) .
											   apply_filters( 'decm_events_venue_at_tag_start', '', $atts, $event_post ) .
											   apply_filters( 'decm_events_venue_at_text',($atts['show_preposition'] == 'true' ? $showlabel . ' ' . __( 'at', 'decm-divi-event-calendar-module' ) . ' ' : $showlabel), $atts, $event_post ) .
											   apply_filters( 'decm_events_venue_at_tag_end', '', $atts, $event_post ) .
											   apply_filters( 'decm_events_list_venue', function_exists( 'decm_carousel_build_venue_name_html' ) ? decm_carousel_build_venue_name_html( $event_post->ID, $atts ) : tribe_get_venue( $event_post->ID ), $atts, $event_post ) .
											   apply_filters( 'decm_events_venue_tag_end', '</span>', $atts, $event_post );		   
									 
								}
								//else{}
							}
	
								
								break;
					/**
					 * Show location of venue
					 *
					 * @author bojana
					 *
					 */
					case 'location':
						self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
						if ( self::isValid( $atts['location'] ) && function_exists( 'decm_carousel_build_event_location_string' ) ) {
							$location_string = decm_carousel_build_event_location_string( $event_post->ID, $atts );
							if ( '' !== $location_string ) {
								$showicon  = self::get_carousel_detail_icon_class( $atts, 'event-location-ecs-icon' );
								$showlabel = self::build_carousel_detail_label( $atts, $atts['location_detail_label'] ?? __( 'Location', 'decm-divi-event-calendar-module' ) );
								$event_output .= apply_filters( 'decm_events_venue_tag_start', '<span class="' . $classShowDataOneLine . 'ecs-location duration venue ' . $showicon . '">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_location_int_tag_start', '', $atts, $event_post ) .
									apply_filters( 'decm_events_venue_in_text', ( 'true' === $atts['show_preposition'] ? $showlabel . ' ' . __( 'in', 'decm-divi-event-calendar-module' ) . ' ' : $showlabel ), $atts, $event_post ) .
									apply_filters( 'decm_events_list_location_int_tag_end', '', $atts, $event_post ) .
									apply_filters( 'decm_events_list_location', esc_html( $location_string ), $atts, $event_post ) .
									apply_filters( 'decm_events_venue_tag_end', '</span>', $atts, $event_post );
							}
						}
						break;
					/**
					 * Show categories of every events
					 *
					 * @author bojana
					 */
					case 'categories':
						self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
						if ( self::isValid( $atts['categories'] ) ) {
							$cat_separator = ( 'on' === ( $atts['hide_coma_cat'] ?? 'off' ) ) ? ' ' : ', ';
							$categories = implode( $cat_separator, $category_names );
							$categories_separator = $categories ? ' | ' : '';
						if(et_core_esc_wp( $categories )!=null){
								$showicon = self::get_carousel_detail_icon_class( $atts, 'categories-ecs-icon' );
										$showlabel = self::build_carousel_detail_label( $atts, $atts['cat_label'] ?? __( 'Category', 'decm-divi-event-calendar-module' ) );
							$event_output .= apply_filters( 'decm_events_categories_tag_start', '<span class="'.$classShowDataOneLine.'ecs-categories '.$showicon.'">', $atts, $event_post ) .
										et_core_intentionally_unescaped($showlabel. ($atts['show_preposition'] == 'true' ? $categories_separator  : " "), 'fixed_string' ) .
										apply_filters( 'decm_events_categories', et_core_esc_wp( $categories ), 
										$atts, $event_post, $excerptLength ) .
										et_core_intentionally_unescaped( ( $atts['show_preposition'] == 'true' ? $categories_separator : '' ), 'fixed_string' ) .
										apply_filters( 'decm_events_categories_tag_end', '</span>', $atts, $event_post );
						}
						else{}
					}
						break;
					case 'tags':
						self::maybe_open_carousel_inline_details( $event_output, $atts, $inline_details_open );
						if ( 'on' === ( $atts['show_tags'] ?? 'on' ) && function_exists( 'decm_carousel_build_tags_html' ) ) {
							$tags_html = decm_carousel_build_tags_html( $event_post->ID, $atts );
							if ( '' !== $tags_html ) {
								$showicon  = self::get_carousel_detail_icon_class( $atts, 'tags-ecs-icon' );
								$showlabel = self::build_carousel_detail_label( $atts, $atts['tags_label'] ?? __( 'Tags', 'decm-divi-event-calendar-module' ) );
								$tags_separator = ( 'true' === ( $atts['show_preposition'] ?? '' ) ) ? ' | ' : ' ';
								$event_output .= apply_filters( 'decm_events_tags_tag_start', '<span class="' . $classShowDataOneLine . ' ecs-tags ' . $showicon . '">', $atts, $event_post ) .
									et_core_intentionally_unescaped( $showlabel . $tags_separator, 'fixed_string' ) .
									apply_filters( 'decm_events_tags', $tags_html, $atts, $event_post ) .
									et_core_intentionally_unescaped( ( 'true' === ( $atts['show_preposition'] ?? '' ) ) ? $tags_separator : '', 'fixed_string' ) .
									apply_filters( 'decm_events_tags_tag_end', '</span>', $atts, $event_post );
							}
						}

						break;
						
					/**
					 * Show more in detail of every events
					 *
					 * @author bojana
					 */
					case 'showdetail':
						self::close_carousel_inline_details( $event_output, $inline_details_open );
						if ( self::isValid( $atts['showdetail']) ) {
							$button_classes = trim(
								'act-view-more et_pb_button'
								. ( ! empty( $atts['more_info_button_icon_classes'] ) ? ' ' . $atts['more_info_button_icon_classes'] : '' )
							);

							$button_icon_attrs = '';
							if ( ! empty( $atts['custom_icon'] ) ) {
								$button_icon_attrs .= ' data-icon="' . esc_attr( $atts['custom_icon'] ) . '"';
							}
							if ( ! empty( $atts['custom_icon_tablet'] ) ) {
								$button_icon_attrs .= ' data-icon-tablet="' . esc_attr( $atts['custom_icon_tablet'] ) . '"';
							}
							if ( ! empty( $atts['custom_icon_phone'] ) ) {
								$button_icon_attrs .= ' data-icon-phone="' . esc_attr( $atts['custom_icon_phone'] ) . '"';
							}
							$button_inner      = apply_filters( 'decm_events_list_title', $atts['view_more_text'], $atts, $event_post );
							$show_button_link = function_exists( 'decm_carousel_should_show_button_link' )
								&& decm_carousel_should_show_button_link( $atts )
								&& ! empty( $resolved_event_link['url'] );
							$list_separate_button_layout = 'list' === ( $atts['layout'] ?? '' )
								&& in_array(
									$atts['list_layout'] ?? '',
									array( 'callout_image_detail_button', 'callout_detail_image_button', 'calloutOnImage_Datail_button' ),
									true
								);
							$button_align_bottom_class = ( ( $atts['button_align'] ?? '' ) === 'true' && ! $list_separate_button_layout ) ? ' button-align-bottom' : '';
							$will_excerpt = self::will_render_excerpt( $event_post, $atts );
							$showdetail_wrapper_class = 'ecs-showdetail et_pb_button_wrapper '
								. ( $will_excerpt ? 'mb-2' : 'mt-3 mb-2' )
								. $button_align_bottom_class;
							if ( $show_button_link ) {
								$button_markup = apply_filters( 'decm_events_list_showdetail_link_start', '<a class="' . $button_classes . '" href="' . esc_url( $resolved_event_link['url'] ) . '" rel="bookmark"' . ( $resolved_event_link['target'] ?? '' ) . $button_icon_attrs . '>', $atts, $event_post ) . $button_inner . apply_filters( 'decm_events_list_showdetail_link_end', '</a>', $atts, $event_post );
							} else {
								$button_markup = '<span class="' . esc_attr( $button_classes ) . '"' . $button_icon_attrs . '>' . $button_inner . '</span>';
							}
							$button_markup_full = apply_filters( 'decm_events_showdetail_tag_start', '<p class="' . esc_attr( $showdetail_wrapper_class ) . '">', $atts, $event_post ) .
								$button_markup .
								apply_filters( 'decm_events_showdetail_tag_end', '</p>', $atts, $event_post );
							if (
								'list' === ( $atts['layout'] ?? '' )
								&& in_array( $atts['list_layout'] ?? '', array( 'callout_image_detail_button', 'callout_detail_image_button', 'calloutOnImage_Datail_button' ), true )
							) {
								if ( $details_column_open ) {
									self::close_carousel_detail_center( $event_output, $detail_center_open, $inline_details_open );
									$event_output       .= '</div>';
									$details_column_open = false;
								}
								$button_column_align_class = ( ( $atts['button_align'] ?? '' ) === 'true' ) ? ' button-align-enabled' : '';
								$event_output .= '<div class="button-column' . $button_column_align_class . '"><div class="event__show_more_if dec-event-buttons-group button-align-bottom">' . $button_markup_full . '</div></div>';
								break;
							}
							// Wrap like Events Feed so .event__show_more_if.button-align-bottom margin-top:auto works (cover/grid).
							$event_output .= '<div class="event__show_more_if dec-event-buttons-group' . $button_align_bottom_class . '">' . $button_markup_full . '</div>';
						}
						if ( $details_column_open ) {
							self::close_carousel_detail_center( $event_output, $detail_center_open, $inline_details_open );
							$event_output         .= '</div>';
							$details_column_open   = false;
						}
						break;
					case 'date_thumb':
						if ( self::isValid( $atts['eventdetails'] ) ) {
							$event_output .= apply_filters( 'decm_events_date_thumb', '<div class="date_thumb"><div class="month">' . tribe_get_start_date( null, false, 'M' ) . '</div><div class="day">' . tribe_get_start_date( null, false, 'j' ) . '</div></div>', $atts, $event_post );
						}
						break;
					default:
						$event_output .= apply_filters( 'decm_events_list_output_custom_' . strtolower( trim( $contentorder ) ), '', $atts, $event_post );
				}
			
			}
			if ( $details_column_open ) {
				self::close_carousel_detail_center( $event_output, $detail_center_open, $inline_details_open );
				$event_output       .= '</div>';
				$details_column_open = false;
			}
			if ( ! $list_layout_mode ) {
				$event_output .= '</div>';
			}

			$event_output .= apply_filters(
				'decm_events_end_tag',
				$list_layout_mode ? '</article></div></div>' : '</article></div>',
				$atts,
				$event_post
			);

			$output .= apply_filters( 'dec_single_event_output', $event_output, $atts, $event_post, $post_index, $event_post );
			
							

			
		}
		
		$output .= apply_filters( 'dec_end_tag', '</div></div>', $atts );
		
		if( self::isValid( $atts['viewall'] ) ) {
			$output .= apply_filters( 'dec_view_all_events_tag_start', '<span class="ecs-all-events">', $atts ) .
					   '<a href="' . apply_filters( 'decm_events_list_viewall_link', tribe_get_events_link(), $atts ) .'" rel="bookmark">' . apply_filters( 'dec_view_all_events_text', sprintf(
						   /* translators: %s: event label plural (from The Events Calendar) */
						   __( 'View All %s', 'the-events-calendar' ),
						   tribe_get_event_label_plural()
					   ), $atts ) . '</a>';
			$output .= apply_filters( 'dec_view_all_events_tag_end', '</span>' );
		}
	} else { //No Events were Found
		$output .= self::get_carousel_no_events_message_html( $atts['message'] ?? '', $atts );
	} // endif



	if($atts['pagination_type']=="load_more" && $atts['show_pagination']=="true"){
		$button_classes = "ajax_load_more et_pb_button";
		$icon_align =($atts['ajax_load_more_button_icon_placement']=="left")?"et_pb_ajax_align":"";
	//$icon_hover=($atts['ajax_load_more_button_on_hover']=="off")?"et_pb_button_no_hover et_pb_button_no_hover:before et_pb_button_no_hover:after":"";
	$button_classes = ($atts['custom_ajax_load_more_button'] == 'on') ? $button_classes." et_pb_custom_button_icon ".$icon_align : $button_classes;

	$output .= apply_filters( 'decm_events_showdetail_tag_start', '<div class="event_ajax_load et_pb_button_wrapper" >', $atts, $event_post ) .
					apply_filters( 'decm_events_list_showdetail_link_start', '<a class="'.$button_classes.'" href="' . "#" . '" onClick="return false;" rel="bookmark"  data-icon="'.$atts['ajax_load_more_button_icon'].'" data-icon-tablet="'.$atts['ajax_load_more_button_icon_tablet'].'" data-icon-phone="'.$atts['ajax_load_more_button_icon_phone'].'">', $atts, $event_post ) . apply_filters( 'decm_events_list_title', $atts['ajax_load_more_text'], $atts, $event_post ) . apply_filters( 'decm_events_list_showdetail_link_end', '</a>', $atts, $event_post ) .
			apply_filters( 'decm_events_showdetail_tag_end', '</div>', $atts, $event_post );
	}
	if($atts['pagination_type']=="paged" && $atts['show_pagination']=="true"){
	$output .=  '<div class="pagination clearfix" >
	 <a class="alignment_left" style="display:none;" onClick="return false;" href="#">'.esc_html__('&laquo; Older Entries','Divi').
  '</a>
 <a class="alignment_right" onClick="return false;" href="#">'.esc_html__('Next Entries &raquo;','Divi').
  '</a>
 </div>';

	}
	//$atts['get_event_html'].=
	$output.='
	<input type="hidden" name="eventfeed_prev_page" id="eventfeed_prev_page" value="0">
	<input type="hidden" name="eventfeed_current_page" id="eventfeed_current_page" value="1">
	<input type="hidden" name="eventfeed_page" id="eventfeed_page" value="">
	<input type="hidden" name="eventfeed_max_page" id="eventfeed_max_page" value="'.$max_pages.'"><input type="hidden" name="eventfeed_load_img" id="eventfeed_load_img" value="'.plugin_dir_url(__FILE__).'ajax-loader.gif">';
	if ( ! empty( $atts['dateformat'] ) ) {
		remove_filter( 'tribe_date_format', array( __CLASS__, 'getDateFormat' ) );
	}

	return $output;

	wp_reset_postdata();
	
}


/**
 * Checks if the plugin attribute is valid
 *
 * @since 1.0.5
 *
 * @param string $prop
 * @return boolean
 */
/**
 * Build detail label markup for stacked carousel details.
 *
 * @param array  $atts  Render attributes.
 * @param string $label Label text.
 * @return string
 */
public static function build_carousel_detail_label( $atts, $label ) {
	if ( 'true' !== ( $atts['show_data_one_line'] ?? '' ) ) {
		return '';
	}

	// Stacking is handled by the `.stacked` CSS class (icon + label inline;
	// value below via CSS) — do not inject <br>.
	$show_label_icon = $atts['show_icon_label'] ?? 'none';

	if ( 'label' !== $show_label_icon && 'label_icon' !== $show_label_icon ) {
		return '';
	}

	$colon = ( 'on' === ( $atts['show_colon_label'] ?? 'off' ) ) ? ': ' : ' ';
	return '<span class="ecs-detail-label">' . esc_html( $label ) . esc_html( $colon ) . '</span>';
}

/**
 * Whether stacked carousel details should show an icon class.
 *
 * @param array  $atts Render attributes.
 * @param string $icon Icon class suffix.
 * @return string
 */
public static function get_carousel_detail_icon_class( $atts, $icon ) {
	if ( 'true' !== ( $atts['show_data_one_line'] ?? '' ) ) {
		return '';
	}
	$show_label_icon = $atts['show_icon_label'] ?? 'none';
	if ( 'icon' === $show_label_icon || 'label_icon' === $show_label_icon ) {
		return $icon;
	}
	return '';
}

public static function isValid( $prop )
{
	return ( $prop !== 'false' );
}

/**
 * Fetch and trims the excerpt to specified length
 *
 * @param integer $limit Characters to show
 * @param string $source  content or excerpt
 *
 * @return string
 */



public static function get_stripped_post_text( $post_id, $source = 'excerpt' ) {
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

public static function truncate_excerpt_text( $text, $limit ) {
	if ( '' === $text ) {
		return '';
	}

	$limit = is_numeric( $limit ) && (int) $limit > 0 ? (int) $limit : 270;
	if ( strlen( $text ) > $limit ) {
		return substr( $text, 0, $limit ) . '...';
	}

	return $text;
}

public static function will_render_excerpt( $event_post, $atts ) {
	if ( ! self::isValid( $atts['excerpt'] ?? 'false' ) ) {
		return false;
	}

	$excerpt_length_setting = is_numeric( $atts['excerpt'] ) ? intval( $atts['excerpt'] ) : 270;
	$excerpt_content        = $atts['excerpt_content'] ?? 'show_excerpt';
	$excerpt_source         = function_exists( 'decm_excerpt_content_is_description' ) && decm_excerpt_content_is_description( $excerpt_content ) ? 'content' : 'excerpt';

	return '' !== self::get_excerpt( $event_post->ID, $excerpt_length_setting, $excerpt_source );
}

public static function get_excerpt( $post_id, $limit, $source = null ) {
	$excerpt_source = 'content' === $source ? 'content' : 'excerpt';

	if ( 'content' === $excerpt_source && function_exists( 'decm_format_event_description_excerpt_html' ) ) {
		return decm_format_event_description_excerpt_html( (int) $post_id, is_numeric( $limit ) ? (int) $limit : 0 );
	}

	$text = self::get_stripped_post_text( $post_id, $excerpt_source );

	return self::truncate_excerpt_text( $text, $limit );
}

	/**
	 * Render callout box overlay on the featured image.
	 *
	 * @param \WP_Post $event_post Event post object.
	 * @param array    $atts        Module attributes.
	 * @return string
	 */
	public static function render_image_callout_box( $event_post, $atts ) {
		if ( empty( $atts['show_callout_box'] ) || 'off' === $atts['show_callout_box'] ) {
			return '';
		}

		$is_all_day = function_exists( 'tribe_event_is_all_day' ) ? tribe_event_is_all_day( $event_post->ID ) : false;
		$date_format = ! empty( $atts['callout_date_format'] ) ? $atts['callout_date_format'] : 'd';
		$month_format = ! empty( $atts['callout_month_format'] ) ? $atts['callout_month_format'] : 'F';
		$week_format = ! empty( $atts['callout_week_format'] ) ? $atts['callout_week_format'] : 'D';
		$year_format = ! empty( $atts['callout_year_format'] ) ? $atts['callout_year_format'] : 'Y';
		$time_format = ! empty( $atts['callout_time_format'] ) ? $atts['callout_time_format'] : 'g:i a';

		$month_start_value = tribe_get_start_date( $event_post->ID, null, $month_format );
		$month_end_value   = tribe_get_end_date( $event_post->ID, null, $month_format );
		$week_start_value  = tribe_get_start_date( $event_post->ID, null, $week_format );
		$week_end_value    = tribe_get_end_date( $event_post->ID, null, $week_format );
		$year_start_value  = tribe_get_start_date( $event_post->ID, null, $year_format );
		$year_end_value    = tribe_get_end_date( $event_post->ID, null, $year_format );

		$month_range_value = ( ! $is_all_day && $month_start_value !== $month_end_value )
			? $month_start_value . ' - ' . $month_end_value
			: $month_start_value;
		$week_range_value = ( ! $is_all_day && $week_start_value !== $week_end_value )
			? $week_start_value . ' - ' . $week_end_value
			: $week_start_value;
		$year_range_value = ( ! $is_all_day && $year_start_value !== $year_end_value )
			? $year_start_value . ' - ' . $year_end_value
			: $year_start_value;

		$start_date_obj = new \DateTime( tribe_get_start_date( $event_post->ID, true, 'c' ) );
		$end_date_obj   = new \DateTime( tribe_get_end_date( $event_post->ID, true, 'c' ) );
		$is_same_date   = $start_date_obj->format( 'Y-m-d' ) === $end_date_obj->format( 'Y-m-d' );

		$start_time = tribe_get_start_time( $event_post->ID, 'g:i a' );
		$end_time   = tribe_get_end_time( $event_post->ID, 'g:i a' );
		$is_same_time = false;
		if ( $is_same_date && $start_time && $end_time ) {
			$formatted_start_time = convertTimeFormat( $start_time, $time_format );
			$formatted_end_time   = convertTimeFormat( $end_time, $time_format );
			$is_same_time         = $formatted_start_time === $formatted_end_time && '' !== $formatted_start_time;
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( trim( ( $atts['show_callout_box_class'] ?? '' ) . ' ' . ( $atts['callout_box_layout_class'] ?? 'callout_box' ) ) ); ?>">
			<?php if ( 'on' === ( $atts['show_callout_box_date'] ?? '' ) && 'off' === ( $atts['show_callout_box_date_range'] ?? '' ) ) { ?>
				<div class="event-day <?php echo esc_attr( $atts['show_callout_box_date_class'] ?? '' ); ?>">
					<?php echo esc_html( tribe_get_start_date( $event_post->ID, null, $date_format ) ); ?>
				</div>
			<?php } elseif ( 'on' === ( $atts['show_callout_box_date'] ?? '' ) && 'on' === ( $atts['show_callout_box_date_range'] ?? '' ) ) { ?>
				<div class="event-day <?php echo esc_attr( $atts['show_callout_box_date_class'] ?? '' ); ?>">
					<?php
					if ( $is_all_day || $is_same_date ) {
						echo esc_html( tribe_get_start_date( $event_post->ID, null, $date_format ) );
					} else {
						echo esc_html(
							tribe_get_start_date( $event_post->ID, null, $date_format ) . ' - ' .
							tribe_get_end_date( $event_post->ID, null, $date_format )
						);
					}
					?>
				</div>
			<?php } ?>

			<?php if ( 'on' === ( $atts['show_callout_box_month'] ?? '' ) && 'off' === ( $atts['show_callout_month_range'] ?? '' ) ) { ?>
				<div class="event-month <?php echo esc_attr( $atts['show_callout_box_month_class'] ?? '' ); ?>">
					<?php echo esc_html( $month_start_value ); ?>
				</div>
			<?php } elseif ( 'on' === ( $atts['show_callout_box_month'] ?? '' ) && 'on' === ( $atts['show_callout_month_range'] ?? '' ) ) { ?>
				<div class="event-month <?php echo esc_attr( $atts['show_callout_box_month_class'] ?? '' ); ?>">
					<?php echo esc_html( $month_range_value ); ?>
				</div>
			<?php } ?>

			<?php if ( 'on' === ( $atts['callout_day_of_the_week'] ?? '' ) && 'off' === ( $atts['show_callout_day_of_week_range'] ?? '' ) ) { ?>
				<div class="event-day-of-week">
					<?php echo esc_html( $week_start_value ); ?>
				</div>
			<?php } elseif ( 'on' === ( $atts['callout_day_of_the_week'] ?? '' ) && 'on' === ( $atts['show_callout_day_of_week_range'] ?? '' ) ) { ?>
				<div class="event-day-of-week">
					<?php echo esc_html( $week_range_value ); ?>
				</div>
			<?php } ?>

			<?php if ( 'on' === ( $atts['show_callout_box_year'] ?? '' ) && 'off' === ( $atts['show_callout_year_range'] ?? '' ) ) { ?>
				<div class="event-year <?php echo esc_attr( $atts['show_callout_box_year_class'] ?? '' ); ?>">
					<?php echo esc_html( $year_start_value ); ?>
				</div>
			<?php } elseif ( 'on' === ( $atts['show_callout_box_year'] ?? '' ) && 'on' === ( $atts['show_callout_year_range'] ?? '' ) ) { ?>
				<div class="event-year <?php echo esc_attr( $atts['show_callout_box_year_class'] ?? '' ); ?>">
					<?php echo esc_html( $year_range_value ); ?>
				</div>
			<?php } ?>

			<?php if ( 'on' === ( $atts['show_callout_box_starttime'] ?? '' ) && ! $is_all_day ) { ?>
				<?php if ( 'off' === ( $atts['show_callout_time_range'] ?? '' ) ) { ?>
					<div class="event-time <?php echo esc_attr( $atts['show_callout_box_stime_class'] ?? '' ); ?>">
						<?php echo esc_html( convertTimeFormat( $start_time, $time_format ) ); ?>
					</div>
				<?php } else { ?>
					<div class="event-time <?php echo esc_attr( $atts['show_callout_box_stime_class'] ?? '' ); ?>">
						<?php
						if ( ! ( $is_same_date && $is_same_time ) && $start_time && $end_time ) {
							echo esc_html(
								convertTimeFormat( $start_time, $time_format ) . ' - ' .
								convertTimeFormat( $end_time, $time_format )
							);
						} else {
							echo esc_html( convertTimeFormat( $start_time, $time_format ) );
						}
						?>
					</div>
				<?php } ?>
			<?php } ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function setDateFormat( $attr ) {
		global $gl_decm_dateFormatStr;
		$gl_decm_dateFormatStr = $attr;
	}

	public static function getDateFormat( $attr ) {
		global $gl_decm_dateFormatStr;

		return $gl_decm_dateFormatStr;
	}

	/**
	 * Open the carousel details wrapper so Design → Details styles title, fields, and button together.
	 *
	 * @param string $event_output      Event HTML output.
	 * @param array  $atts              Module attributes.
	 * @param bool   $detail_center_open Whether the wrapper is already open.
	 */
	private static function open_carousel_detail_center( &$event_output, $atts, &$detail_center_open ) {
		if ( $detail_center_open ) {
			return;
		}

		$inline_details_class = ( 'true' !== ( $atts['show_data_one_line'] ?? '' ) ) ? ' decm-details-inline' : '';
		$button_align_class   = ( ( $atts['button_align'] ?? '' ) === 'true' ) ? ' button-align-enabled' : '';
		$event_output        .= '<div class="decm-show-detail-center' . $inline_details_class . $button_align_class . '">';
		$detail_center_open   = true;
	}

	/**
	 * Close the carousel details wrapper.
	 *
	 * @param string $event_output      Event HTML output.
	 * @param bool   $detail_center_open Whether the wrapper is open.
	 */
	private static function close_carousel_detail_center( &$event_output, &$detail_center_open, &$inline_details_open = null ) {
		if ( ! $detail_center_open ) {
			return;
		}

		if ( null !== $inline_details_open ) {
			self::close_carousel_inline_details( $event_output, $inline_details_open );
		}

		$event_output      .= '</div>';
		$detail_center_open = false;
	}

	/**
	 * Open inline details wrapper (Events Feed parity) for non-stacked carousel details.
	 *
	 * @param string $event_output        Event HTML output.
	 * @param array  $atts                Module attributes.
	 * @param bool   $inline_details_open Whether the inline wrapper is already open.
	 */
	private static function maybe_open_carousel_inline_details( &$event_output, $atts, &$inline_details_open ) {
		if ( 'true' === ( $atts['show_data_one_line'] ?? '' ) || $inline_details_open ) {
			return;
		}

		$event_output       .= '<div class="event__details_inline">';
		$inline_details_open = true;
	}

	private static function carousel_list_uses_separate_callout_column( $list_layout ) {
		return in_array(
			$list_layout,
			array(
				'callout_image_detail',
				'callout_image_detail_button',
				'callout_detail_image',
				'callout_detail_image_button',
			),
			true
		);
	}

	/**
	 * List layouts that overlay callout on the featured image.
	 *
	 * @param string $list_layout List layout type slug.
	 */
	private static function carousel_list_uses_callout_on_image_layout( $list_layout ) {
		return in_array(
			$list_layout,
			array(
				'calloutOnImage_Datail',
				'calloutOnImage_Datail_button',
			),
			true
		);
	}

	/**
	 * Whether list-layout callout should overlay the featured image.
	 *
	 * @param string $list_layout List layout type slug.
	 */
	private static function carousel_list_callout_overlays_image( $list_layout ) {
		// Any list layout without a separate callout column overlays on the image
		// so Show Callout Box works on default image_detail (React parity).
		return ! self::carousel_list_uses_separate_callout_column( $list_layout );
	}

	/**
	 * Close inline details wrapper.
	 *
	 * @param string $event_output        Event HTML output.
	 * @param bool   $inline_details_open Whether the inline wrapper is open.
	 */
	private static function close_carousel_inline_details( &$event_output, &$inline_details_open ) {
		if ( ! $inline_details_open ) {
			return;
		}

		$event_output       .= '</div>';
		$inline_details_open = false;
	}
}
