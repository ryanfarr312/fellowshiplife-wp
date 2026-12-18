<?php

/**
 * EventDisplay::render_callback()
 *
 * @package MEE\Modules\EventDisplay
 * @since ??
 */

namespace MEE\Modules\EventDisplay\EventDisplayTrait;

if (! defined('ABSPATH')) {
	die('Direct access forbidden.');
}

// phpcs:disable ET.Sniffs.ValidVariableName.UsedPropertyNotSnakeCase -- WP use snakeCase in \WP_Block_Parser_Block

use ET\Builder\Packages\Module\Module;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Options\Element\ElementComponents;
use ET\Builder\Packages\IconLibrary\IconFont\Utils;

trait RenderCallbackTrait
{
	use ModuleClassnamesTrait;
	use ModuleStylesTrait;
	use ModuleScriptDataTrait;
	/**
	 * Event Display render callback which outputs server side rendered HTML on the Front-End.
	 *
	 * @since ??
	 * @param array          $attrs    Block attributes that were saved by VB.
	 * @param string         $content  Block content.
	 * @param WP_Block       $block    Parsed block object that being rendered.
	 * @param ModuleElements $elements ModuleElements instance.
	 *
	 * @return string HTML rendered of Event Display.
	 */

	public static function render_callback($attrs, $content, $block, $elements)
	{
		// Merge $attrs with $block->parsed_block['attrs'] to get all attributes
		// Some attributes like categories, tags, organizers, venues, series are stored in $block->parsed_block['attrs']
		if (isset($block->parsed_block['attrs']) && is_array($block->parsed_block['attrs'])) {
			$attrs = array_merge($block->parsed_block['attrs'], $attrs);
		}

		if ( function_exists( 'decm_register_page_d5_module' ) ) {
			decm_register_page_d5_module( 'event-display' );
		}
		$show_cdn_link = $attrs['show_cdn_link']['innerContent']['desktop']['value'] ?? 'off';
		$needs_feed_loadmore = function_exists( 'decm_event_display_show_pagination_on_any_breakpoint' )
			? decm_event_display_show_pagination_on_any_breakpoint( $attrs )
			: in_array(
				(string) ( $attrs['show_pagination']['innerContent']['desktop']['value'] ?? 'off' ),
				array( 'on', 'true', '1' ),
				true
			);
		decm_enqueue_event_feed_loadmore( $show_cdn_link, $needs_feed_loadmore );
		
		// Helper function to safely extract attribute values and prevent schema validation errors
		$safe_get_attr = function ($attrs, $key, $default = '') {
			// Check if the key exists
			if (!isset($attrs[$key])) {
				return $default;
			}
			
			// For array attributes (categories, tags, organizers, venues, series)
			// they might be stored in different locations depending on how Divi 5 stores them
			if (in_array($key, ['categories', 'tags', 'organizers', 'instructors', 'venues', 'series'])) {
				$value = null;
				
				// Try innerContent.desktop.value first (most common for Divi 5)
				if (isset($attrs[$key]['innerContent']['desktop']['value'])) {
					$value = $attrs[$key]['innerContent']['desktop']['value'];
				}
				// Try innerContent.value (direct array storage)
				elseif (isset($attrs[$key]['innerContent']['value'])) {
					$value = $attrs[$key]['innerContent']['value'];
				}
				// Try direct value (if stored at root level)
				elseif (isset($attrs[$key]['value'])) {
					$value = $attrs[$key]['value'];
				}
				
				// Process the value
				if ($value !== null) {
					// If it's already an array, return it
					if (is_array($value)) {
						// Check if it's an array of objects with 'value' property (from checkboxes)
						if (!empty($value) && is_object($value[0] ?? null)) {
							// Extract values from objects
							return array_map(function($item) {
								return is_object($item) && isset($item->value) ? $item->value : (is_array($item) && isset($item['value']) ? $item['value'] : $item);
							}, $value);
						}
						// If it's an array of strings/numbers, return as is
						return $value;
					}
					// If it's a string, try to decode it as JSON (in case it's stored as JSON string)
					if (is_string($value) && !empty($value)) {
						$decoded = json_decode($value, true);
						if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
							return $decoded;
						}
						// If it's a comma-separated string, convert to array
						if (strpos($value, ',') !== false) {
							return array_map('trim', explode(',', $value));
						}
						// Single value, return as array
						return [$value];
					}
				}
				
				return [];
			}
			
			// For non-array attributes, check desktop value
			if (isset($attrs[$key]['innerContent']['desktop']['value'])) {
				return $attrs[$key]['innerContent']['desktop']['value'];
			}
			// Fallback to innerContent.value
			if (isset($attrs[$key]['innerContent']['value'])) {
				return $attrs[$key]['innerContent']['value'];
			}
			
			return $default;
		};

		// print_r($block->parsed_block['id']);
		$events_html = '';
		$show_feature_image   =   $attrs['show_feature_image']['innerContent']['desktop']['value'] ?? '';
		$feature_image_size_raw = $attrs['feature_image_size']['innerContent']['desktop']['value'] ?? ( function_exists( 'decm_get_default_event_image_size' ) ? decm_get_default_event_image_size() : 'medium_large' );
		$feature_image_size     = decm_sanitize_event_image_size( $feature_image_size_raw );
		// Overlay settings
		$cover_feature_image_overlay_raw = $attrs['show_image_overlay']['innerContent']['desktop']['value']
			?? $attrs['feature_image_overlay']['innerContent']['desktop']['value']
			?? 'off';
		$cover_feature_image_overlay = is_array($cover_feature_image_overlay_raw) && isset($cover_feature_image_overlay_raw['desktop']['value'])
			? ($cover_feature_image_overlay_raw['desktop']['value'] ?? 'off')
			: $cover_feature_image_overlay_raw;
		
		// Don't use default grey - only use color if it's actually set
		// Normalize overlay toggle which may be nested (object) or flat (string/boolean)
		$feature_image_overlay_raw = $attrs['feature_image_overlay']['innerContent']['desktop']['value'] ?? 'off';
		if ( is_array( $feature_image_overlay_raw ) && isset( $feature_image_overlay_raw['desktop']['value'] ) ) {
			$feature_image_overlay = $feature_image_overlay_raw['desktop']['value'];
		} else {
			$feature_image_overlay = $feature_image_overlay_raw;
		}
		$feature_image_overlay_on = (
			$feature_image_overlay === 'on' ||
			$feature_image_overlay === true ||
			$feature_image_overlay === 'true' ||
			$feature_image_overlay === 1 ||
			$feature_image_overlay === '1'
		);
		$feature_image_overlay_icon = $attrs['feature_image_overlay_icon']['innerContent']['desktop']['value'] ?? '';
		
		// Helper function to extract and resolve color value (handles global colors and regular colors)
		$extract_color_value = function($color_data) use (&$extract_color_value) {
			// Handle null or empty
			if ($color_data === null || $color_data === '') {
				return null;
			}
			
			// Handle string values (most common case)
			if (is_string($color_data)) {
				// Check if it's a global color ID (starts with 'gcid-')
				if (strpos($color_data, 'gcid-') === 0 || strpos($color_data, 'var(--gcid-') !== false) {
					// Resolve global color using Divi's GlobalData class
					if (class_exists('\ET\Builder\Packages\GlobalData\GlobalData')) {
						$resolved = \ET\Builder\Packages\GlobalData\GlobalData::resolve_global_color_variable($color_data);
						if ($resolved && is_string($resolved) && $resolved !== $color_data) {
							return $resolved;
						}
					}
					// Fall back to CSS variable token when unresolved.
					if (strpos($color_data, 'gcid-') === 0) {
						return 'var(--' . $color_data . ')';
					}
				}
				// Return string as-is (could be hex, rgba, etc.)
				return $color_data;
			}
			
			// Handle array/object values
			if (is_array($color_data) || is_object($color_data)) {
				$color_data = (array) $color_data;
				
				// Handle global color object variants:
				// { type: 'global', value: 'gcid-...' }
				// { type: 'global-color', value: { id: 'gcid-...' } }
				// { type: 'global-color', id: 'gcid-...' }
				if (isset($color_data['type']) && is_string($color_data['type']) && strpos($color_data['type'], 'global') !== false) {
					$global_color_id = null;
					if (isset($color_data['value']) && is_string($color_data['value'])) {
						$global_color_id = $color_data['value'];
					} elseif (isset($color_data['value']) && (is_array($color_data['value']) || is_object($color_data['value']))) {
						$value_data = (array) $color_data['value'];
						if (isset($value_data['id']) && is_string($value_data['id'])) {
							$global_color_id = $value_data['id'];
						}
					} elseif (isset($color_data['id']) && is_string($color_data['id'])) {
						$global_color_id = $color_data['id'];
					}

					if (!is_string($global_color_id) || $global_color_id === '') {
						return null;
					}

					// Resolve global color using Divi's GlobalData class
					if (class_exists('\ET\Builder\Packages\GlobalData\GlobalData')) {
						$resolved = \ET\Builder\Packages\GlobalData\GlobalData::resolve_global_color_variable($global_color_id);
						if ($resolved && is_string($resolved) && $resolved !== $global_color_id) {
							return $resolved;
						}
					}
					// If resolution failed, return CSS variable token.
					return is_string($global_color_id) && strpos($global_color_id, 'gcid-') === 0
						? 'var(--' . $global_color_id . ')'
						: (is_string($global_color_id) ? $global_color_id : null);
				}
				
				// Handle nested structure: { desktop: { value: 'color' } }
				if (isset($color_data['desktop']['value'])) {
					return $extract_color_value($color_data['desktop']['value']);
				}
				
				// Handle direct value: { value: 'color' }
				if (isset($color_data['value'])) {
					return $extract_color_value($color_data['value']);
				}
				
				// Handle color property: { color: 'value' }
				if (isset($color_data['color'])) {
					return $extract_color_value($color_data['color']);
				}
			}
			
			return null;
		};
		
		// Cover overlay background (solid / global / gradient / image) is emitted by ModuleStylesTrait
		// via the style engine on .cover_overlayop — do not inline it here.

		// Read from decoration structure for global color support (new structure)
		// Try multiple possible paths for the color value
		$feature_image_overlay_icon_color_raw = null;
		if (isset($attrs['feature_image_overlay_icon_color']['decoration']['font']['font']['desktop']['value']['color'])) {
			$feature_image_overlay_icon_color_raw = $attrs['feature_image_overlay_icon_color']['decoration']['font']['font']['desktop']['value']['color'];
		} elseif (isset($attrs['feature_image_overlay_icon_color']['decoration']['font']['font']['desktop']['value']) && is_string($attrs['feature_image_overlay_icon_color']['decoration']['font']['font']['desktop']['value'])) {
			$feature_image_overlay_icon_color_raw = $attrs['feature_image_overlay_icon_color']['decoration']['font']['font']['desktop']['value'];
		} elseif (isset($attrs['feature_image_overlay_icon_color']['innerContent']['desktop']['value'])) {
			$feature_image_overlay_icon_color_raw = $attrs['feature_image_overlay_icon_color']['innerContent']['desktop']['value'];
		}
		
		$feature_image_overlay_icon_color = $extract_color_value($feature_image_overlay_icon_color_raw);
		if ($feature_image_overlay_icon_color === null || $feature_image_overlay_icon_color === '' || !is_string($feature_image_overlay_icon_color)) {
			$feature_image_overlay_icon_color = '#ffffff';
		}
		
		// Read from decoration structure for global color support (new structure)
		// Try multiple possible paths for the color value
		$feature_image_overlay_background_raw = null;
		if (isset($attrs['feature_image_overlay_background']['decoration']['background']['desktop']['value']['color'])) {
			$feature_image_overlay_background_raw = $attrs['feature_image_overlay_background']['decoration']['background']['desktop']['value']['color'];
		} elseif (isset($attrs['feature_image_overlay_background']['decoration']['background']['desktop']['value']) && is_string($attrs['feature_image_overlay_background']['decoration']['background']['desktop']['value'])) {
			$feature_image_overlay_background_raw = $attrs['feature_image_overlay_background']['decoration']['background']['desktop']['value'];
		} elseif (isset($attrs['feature_image_overlay_background']['innerContent']['desktop']['value'])) {
			$feature_image_overlay_background_raw = $attrs['feature_image_overlay_background']['innerContent']['desktop']['value'];
		}
		
		$feature_image_overlay_background = $extract_color_value($feature_image_overlay_background_raw);
		if ($feature_image_overlay_background === null || $feature_image_overlay_background === '' || !is_string($feature_image_overlay_background)) {
			$feature_image_overlay_background = 'rgba(0,0,0,0.5)';
		}
		$image_class = $show_feature_image === 'off' ? 'hide-feature-image' : '';

		// Debug output removed

		// print_r($attrs);die;
		$show_title   =   $attrs['show_title']['innerContent']['desktop']['value'] ?? '';
		$show_title_class =  $show_title === 'off' ? 'hide_title' : '';
		$show_more_info   =   $attrs['show_more_info_btn']['innerContent']['desktop']['value'] ?? '';
		$show_more_info_txt   =   $attrs['show_more_info_btn_text']['innerContent']['desktop']['value'] ?? '';
		$button_make_fullwidth_breakpoints = decm_event_display_read_on_off_breakpoints( $attrs['button_make_fullwidth'] ?? array() );
		$button_make_fullwidth_desktop     = $button_make_fullwidth_breakpoints['desktop'];
		$button_make_fullwidth_tablet      = $button_make_fullwidth_breakpoints['tablet'];
		$button_make_fullwidth_phone       = $button_make_fullwidth_breakpoints['phone'];
		$button_make_fullwidth             = $button_make_fullwidth_desktop;
		// Get responsive button_align value
		$button_align_desktop = $attrs['button_align']['innerContent']['desktop']['value'] ?? 'off';
		$button_align_tablet = $attrs['button_align']['innerContent']['tablet']['value'] ?? '';
		$button_align_phone = $attrs['button_align']['innerContent']['phone']['value'] ?? '';
		$show_callout_box   =   $attrs['show_callout_box']['innerContent']['desktop']['value'] ?? '';
		$show_callout_box_class = $show_callout_box === 'off' ? 'hide_callout_box' : '';

		$show_callout_box_date =   $attrs['show_callout_box_date']['innerContent']['desktop']['value'] ?? '';

		$show_callout_box__date_class = $show_callout_box_date === 'off' ? 'hide_callout_box_date' : '';
		$show_callout_box_date_range =   $attrs['show_callout_box_date_range']['innerContent']['desktop']['value'] ?? '';

		$show_callout_box_month =   $attrs['show_callout_box_month']['innerContent']['desktop']['value'] ?? '';
		$show_callout_month_range =   $attrs['show_callout_month_range']['innerContent']['desktop']['value'] ?? '';
		$show_callout_month_format =   $attrs['callout_month_format']['innerContent']['desktop']['value'] ?? '';
		$show_callout_box__month_class = $show_callout_box_month === 'off' ? 'hide_callout_box_month' : '';

		$callout_day_of_the_week =   $attrs['callout_day_of_the_week']['innerContent']['desktop']['value'] ?? '';
		$show_callout_day_of_week_range =   $attrs['show_callout_day_of_week_range']['innerContent']['desktop']['value'] ?? '';
		$callout_week_format =   $attrs['callout_week_format']['innerContent']['desktop']['value'] ?? '';

		$show_callout_box_year =   $attrs['show_callout_box_year']['innerContent']['desktop']['value'] ?? '';
		$show_callout_box__year_class = $show_callout_box_year === 'off' ? 'hide_callout_box_year' : '';
		$callout_year_format =   $attrs['callout_year_format']['innerContent']['desktop']['value'] ?? '';
		$show_callout_year_range =   $attrs['show_callout_year_range']['innerContent']['desktop']['value'] ?? '';

		$show_callout_box_starttime =   $attrs['show_callout_box_starttime']['innerContent']['desktop']['value'] ?? '';
		$show_callout_time_range =   $attrs['show_callout_time_range']['innerContent']['desktop']['value'] ?? '';

		$show_callout_box__Stime_class = $show_callout_box_starttime === 'off' ? 'hide_callout_box_Stime' : '';
		$callout_time_format =   $attrs['callout_time_format']['innerContent']['desktop']['value'] ?? '';
		$date_format = '';
		$date_format =   $attrs['show_callout_box_date_format']['innerContent']['desktop']['value'] ?? 'd';

		//Details Toggle
		$show_date_details =   $attrs['show_date_details']['innerContent']['desktop']['value'] ?? '';
		$show_end_date_details = $attrs['show_end_date_details']['innerContent']['desktop']['value'] ?? 'on';
		if ( $show_end_date_details === '' ) {
			$show_end_date_details = 'on';
		}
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

		// Get labels, translate defaults if empty or match default
		$date_detail_label_raw = $attrs['date_detail_label']['innerContent']['desktop']['value'] ?? '';
		$date_detail_label = $translate_if_default(
			$date_detail_label_raw,
			[ 'Date' ],
			__( 'Date', 'decm-divi-event-calendar-module' )
		);
		$date_details_format =   $attrs['date_details_format']['innerContent']['desktop']['value'] ?? '';
		$shorten_multidate   = $attrs['shorten_multidate']['innerContent']['desktop']['value'] ?? 'on';
		$start_date_format   = $attrs['start_date_format']['innerContent']['desktop']['value'] ?? '';

		$show_time_details =   $attrs['show_time_details']['innerContent']['desktop']['value'] ?? '';
		$show_end_time_details =   $attrs['show_end_time_details']['innerContent']['desktop']['value'] ?? '';
		$details_time_label_raw = $attrs['details_time_label']['innerContent']['desktop']['value'] ?? '';
		$details_time_label = $translate_if_default(
			$details_time_label_raw,
			[ 'Time' ],
			__( 'Time', 'decm-divi-event-calendar-module' )
		);
		$details_time_format =   $attrs['details_time_format']['innerContent']['desktop']['value'] ?? '';
		$show_venue_details =   $attrs['show_venue_details']['innerContent']['desktop']['value'] ?? '';
		$venue_detail_label_raw = $attrs['venue_detail_label']['innerContent']['desktop']['value'] ?? '';
		$venue_detail_label = $translate_if_default(
			$venue_detail_label_raw,
			[ 'Venue' ],
			__( 'Venue', 'decm-divi-event-calendar-module' )
		);
		// Get responsive columns values for all Divi 5 breakpoints
		// Base breakpoints
		$columns_desktop = $attrs['columns']['innerContent']['desktop']['value'] ?? 3;
		$columns_tablet  = $attrs['columns']['innerContent']['tablet']['value'] ?? $columns_desktop;
		$columns_phone   = $attrs['columns']['innerContent']['phone']['value'] ?? $columns_tablet;

		// Wide / extra breakpoints – fall back to closest base breakpoint when not explicitly set
		$columns_phoneWide  = $attrs['columns']['innerContent']['phoneWide']['value'] ?? $columns_phone;
		$columns_tabletWide = $attrs['columns']['innerContent']['tabletWide']['value'] ?? $columns_tablet;
		$columns_ultraWide  = $attrs['columns']['innerContent']['ultraWide']['value'] ?? $columns_desktop;

		$list_columns_desktop = $attrs['list_columns']['innerContent']['desktop']['value'] ?? '1';
		$list_columns_tablet  = $attrs['list_columns']['innerContent']['tablet']['value'] ?? $list_columns_desktop;
		$list_columns_phone   = $attrs['list_columns']['innerContent']['phone']['value'] ?? $list_columns_tablet;

		// Keep original desktop value for backward compatibility; this is used to derive $columns later
		$columnsC = $columns_desktop;

		$show_past_events =   $attrs['show_past']['innerContent']['desktop']['value'] ?? 'past_future_events';
		// css 
		$post_heading_level = decm_event_display_get_title_heading_level( $attrs, 'h2' );

		// new setting for php
		$event_selection =   $attrs['event_selection']['innerContent']['desktop']['value'] ?? '';
		$related_event_checkbox =   $attrs['related_event_checkbox']['innerContent']['desktop']['value'] ?? '';
		$pagination_type =   $attrs['pagination_type']['innerContent']['desktop']['value'] ?? 'load_more';
		$numeric_first_button_text = $attrs['numeric_first_button_text']['innerContent']['desktop']['value'] ?? __('First', 'decm-divi-event-calendar-module');
		$numeric_last_button_text  = $attrs['numeric_last_button_text']['innerContent']['desktop']['value'] ?? __('Last', 'decm-divi-event-calendar-module');
		$numeric_first_button_icon = $attrs['numeric_first_button_icon']['innerContent']['desktop']['value'] ?? '';
		$numeric_last_button_icon  = $attrs['numeric_last_button_icon']['innerContent']['desktop']['value'] ?? '';
		$numeric_first_button_icon_processed = self::process_numeric_pagination_icon( $numeric_first_button_icon, $attrs['numeric_first_button_icon']['innerContent'] ?? [] );
		$numeric_last_button_icon_processed  = self::process_numeric_pagination_icon( $numeric_last_button_icon, $attrs['numeric_last_button_icon']['innerContent'] ?? [] );
		$numeric_first_button_icon_font      = self::numeric_pagination_icon_font_family( $numeric_first_button_icon );
		$numeric_last_button_icon_font       = self::numeric_pagination_icon_font_family( $numeric_last_button_icon );
		$numeric_first_button_icon_class     = self::numeric_pagination_icon_link_class( $numeric_first_button_icon, $numeric_first_button_icon_processed );
		$numeric_last_button_icon_class      = self::numeric_pagination_icon_link_class( $numeric_last_button_icon, $numeric_last_button_icon_processed );
		$numeric_first_button_icon_html      = self::numeric_pagination_icon_html( $numeric_first_button_icon, $numeric_first_button_icon_processed, 'first' );
		$numeric_last_button_icon_html       = self::numeric_pagination_icon_html( $numeric_last_button_icon, $numeric_last_button_icon_processed, 'last' );
		$paged_prev_button_icon = $attrs['paged_prev_button_icon']['innerContent']['desktop']['value'] ?? '';
		$paged_next_button_icon  = $attrs['paged_next_button_icon']['innerContent']['desktop']['value'] ?? '';
		$paged_button_icon_on_hover = $attrs['paged_button_icon_on_hover']['innerContent']['desktop']['value'] ?? 'on';
		$paged_prev_button_icon_processed = self::process_numeric_pagination_icon( $paged_prev_button_icon, $attrs['paged_prev_button_icon']['innerContent'] ?? [] );
		$paged_next_button_icon_processed  = self::process_numeric_pagination_icon( $paged_next_button_icon, $attrs['paged_next_button_icon']['innerContent'] ?? [] );
		$paged_prev_button_icon_class     = self::paged_pagination_icon_link_class( $paged_prev_button_icon, $paged_prev_button_icon_processed, $paged_button_icon_on_hover );
		$paged_next_button_icon_class      = self::paged_pagination_icon_link_class( $paged_next_button_icon, $paged_next_button_icon_processed, $paged_button_icon_on_hover );
		$paged_prev_button_icon_html      = self::paged_pagination_icon_html( $paged_prev_button_icon, $paged_prev_button_icon_processed, 'prev' );
		$paged_next_button_icon_html       = self::paged_pagination_icon_html( $paged_next_button_icon, $paged_next_button_icon_processed, 'next' );
		$paged_prev_button_align           = decm_event_display_get_paged_button_align_from_attrs( $attrs, 'prev' );
		$paged_next_button_align           = decm_event_display_get_paged_button_align_from_attrs( $attrs, 'next' );
		$load_more_per_page =   $attrs['load_more_per_page']['innerContent']['desktop']['value'] ?? '3';
		$show_pagination = function_exists( 'decm_event_display_resolve_show_pagination' )
			? decm_event_display_resolve_show_pagination( $attrs, 'desktop' )
			: ( $attrs['show_pagination']['innerContent']['desktop']['value'] ?? 'off' );
		$show_pagination_any = function_exists( 'decm_event_display_show_pagination_on_any_breakpoint' )
			? decm_event_display_show_pagination_on_any_breakpoint( $attrs )
			: in_array( (string) $show_pagination, array( 'on', 'true', '1' ), true );
		$show_pagination_on = $show_pagination_any;
		$prv_link_btn =   $attrs['prv_link_btn']['innerContent']['desktop']['value'] ?? __('Previous', 'decm-divi-event-calendar-module');
		$decm_connection_id =   $attrs['decm_connection_id']['innerContent']['desktop']['value'] ?? '';
		$next_link_btn =   $attrs['next_link_btn']['innerContent']['desktop']['value'] ?? __('Next', 'decm-divi-event-calendar-module');
		$show_postponed_canceled_event =   $attrs['show_postponed_canceled_event']['innerContent']['desktop']['value'] ?? '';
		$show_virtual_events =   $attrs['show_virtual_events']['innerContent']['desktop']['value'] ?? '';
		$show_hybrid_event =   $attrs['show_hybrid_event']['innerContent']['desktop']['value'] ?? '';
		$limit_recurring_count =   $attrs['limit_recurring_count']['innerContent']['desktop']['value'] ?? '';
		$show_past =   $attrs['show_past']['innerContent']['desktop']['value'] ?? '';
		$cutoff_ongoing_events =   $attrs['cutoff_ongoing_events']['innerContent']['desktop']['value'] ?? '';
		$event_order =   $attrs['event_order']['innerContent']['desktop']['value'] ?? '';
		$event_ofset_number =   $attrs['event_ofset_number']['innerContent']['desktop']['value'] ?? '';
		// Get responsive events_count values
		$events_count =   $attrs['events_count']['innerContent']['desktop']['value'] ?? '6';
		$events_count_tablet = $attrs['events_count']['innerContent']['tablet']['value'] ?? '';
		$events_count_phone = $attrs['events_count']['innerContent']['phone']['value'] ?? '';

		/**
		 * PHP render happens server-side, so we can't use screen width.
		 * For front-end output on real devices we approximate device type via user agent.
		 * This allows responsive events_count to work on PHP-rendered markup.
		 * 
		 * IMPORTANT: We check for tablets FIRST, then phones, because tablets often
		 * match mobile user agents but should be treated as tablets.
		 */
		$device_type = 'desktop';
		$ua = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))) : '';
		
		// Check for tablets first (more specific)
		$is_tablet = (
			strpos($ua, 'ipad') !== false ||
			strpos($ua, 'tablet') !== false ||
			// Android tablet UA often contains "android" but not "mobile"
			(strpos($ua, 'android') !== false && strpos($ua, 'mobile') === false) ||
			// Some tablets have "tablet" in the UA
			strpos($ua, 'playbook') !== false ||
			strpos($ua, 'kindle') !== false
		);
		
		if ($is_tablet) {
			$device_type = 'tablet';
		} elseif (function_exists('wp_is_mobile') && wp_is_mobile()) {
			// Only mark as phone if it's mobile but NOT a tablet
			$device_type = 'phone';
		}

		// Choose an effective events_count for the initial PHP query based on device type
		$events_count_effective = $events_count;
		if ($device_type === 'tablet' && $events_count_tablet !== '') {
			$events_count_effective = $events_count_tablet;
		} elseif ($device_type === 'phone') {
			if ($events_count_phone !== '') {
				$events_count_effective = $events_count_phone;
			} elseif ($events_count_tablet !== '') {
				$events_count_effective = $events_count_tablet;
			}
		}

		$button_make_fullwidth = decm_event_display_resolve_responsive_value(
			$button_make_fullwidth_breakpoints,
			$device_type
		);
		if ( '' === $button_make_fullwidth ) {
			$button_make_fullwidth = 'off';
		}

		// Choose effective columns for this request based on device type as well.
		// This mirrors the React side behaviour but with a coarse device grouping
		// (desktop / tablet / phone) that PHP can infer from the user agent.
		$columns_effective = $columns_desktop;
		if ($device_type === 'tablet' && $columns_tablet !== '') {
			$columns_effective = $columns_tablet;
		} elseif ($device_type === 'phone' && $columns_phone !== '') {
			$columns_effective = $columns_phone;
		}

		// Maintain legacy variable used below for layout-derived columns
		$columnsC = $columns_effective;

		$list_columns_effective = $list_columns_desktop;
		if ( $device_type === 'tablet' && $list_columns_tablet !== '' ) {
			$list_columns_effective = $list_columns_tablet;
		} elseif ( $device_type === 'phone' && $list_columns_phone !== '' ) {
			$list_columns_effective = $list_columns_phone;
		}

		// Get remaining labels, translate defaults if empty or match default
		$show_organizer_details = $attrs['show_organizer_details']['innerContent']['desktop']['value'] ?? '';
		$organizer_detail_label_raw = $attrs['organizer_detail_label']['innerContent']['desktop']['value'] ?? '';
		$organizer_detail_label = $translate_if_default(
			$organizer_detail_label_raw,
			[ 'Organizer' ],
			__( 'Organizer', 'decm-divi-event-calendar-module' )
		);
		$show_instructor_details = $attrs['show_instructor_details']['innerContent']['desktop']['value'] ?? '';
		$instructor_detail_label_raw = $attrs['instructor_detail_label']['innerContent']['desktop']['value'] ?? '';
		$instructor_detail_label = $translate_if_default(
			$instructor_detail_label_raw,
			array( 'Instructor' ),
			__( 'Instructor', 'decm-divi-event-calendar-module' )
		);
		$Show_purchase_now = $attrs['Show_purchase_now']['innerContent']['desktop']['value'] ?? 'on';
		$show_place_left_tickets = $attrs['show_place_left_tickets']['innerContent']['desktop']['value'] ?? '';
		$show_place_left_rsvp = $attrs['show_place_left_rsvp']['innerContent']['desktop']['value'] ?? '';
		$show_rsvp = $attrs['show_rsvp']['innerContent']['desktop']['value'] ?? '';
		$rsvp_label_raw = $attrs['rsvp_label']['innerContent']['desktop']['value'] ?? '';
		$rsvp_label = ($rsvp_label_raw === '' || $rsvp_label_raw === 'RSVP') 
			? __('RSVP', 'decm-divi-event-calendar-module') 
			: $rsvp_label_raw;
		$show_respond_now = $attrs['show_respond_now']['innerContent']['desktop']['value'] ?? '';
		$show_cat = $attrs['show_cat']['innerContent']['desktop']['value'] ?? '';
		$cat_label_raw = $attrs['cat_label']['innerContent']['desktop']['value'] ?? '';
		$cat_label = ($cat_label_raw === '' || $cat_label_raw === 'Category') 
			? __('Category', 'decm-divi-event-calendar-module') 
			: $cat_label_raw;
		$show_price = $attrs['show_price']['innerContent']['desktop']['value'] ?? '';
		$price_detail_label_raw = $attrs['price_detail_label']['innerContent']['desktop']['value'] ?? '';
		$price_detail_label = ($price_detail_label_raw === '' || $price_detail_label_raw === 'Price') 
			? __('Price', 'decm-divi-event-calendar-module') 
			: $price_detail_label_raw;
		$hide_coma_cat = $attrs['hide_coma_cat']['innerContent']['desktop']['value'] ?? '';
		$show_tags = $attrs['show_tags']['innerContent']['desktop']['value'] ?? '';
		$tags_label_raw = $attrs['tags_label']['innerContent']['desktop']['value'] ?? '';
		$tags_label = ($tags_label_raw === '' || $tags_label_raw === 'Tags') 
			? __('Tag', 'decm-divi-event-calendar-module') 
			: $tags_label_raw;
		$hide_coma_tag = $attrs['hide_coma_tag']['innerContent']['desktop']['value'] ?? '';
		$show_website = $attrs['show_website']['innerContent']['desktop']['value'] ?? '';
		$website_label_raw = $attrs['website_label']['innerContent']['desktop']['value'] ?? '';
		$website_label = $translate_if_default(
			$website_label_raw,
			[ 'Website' ],
			__( 'Website', 'decm-divi-event-calendar-module' )
		);
		$show_preposition_dividr = $attrs['show_preposition_dividr']['innerContent']['desktop']['value'] ?? 'off';
		if ( $show_preposition_dividr === '' ) {
			$show_preposition_dividr = 'off';
		}
		$stack_event_d_raw = $attrs['stack_event_d']['innerContent']['desktop']['value'] ?? 'on';
		$stack_event_d_norm = strtolower( (string) $stack_event_d_raw );
		if ( in_array( $stack_event_d_norm, array( 'off', 'false', '0', 'no' ), true ) ) {
			$stack_event_d = 'off';
		} else {
			$stack_event_d = 'on';
		}
		$show_label_icon = function_exists( 'decm_event_display_resolve_content_attr' )
			? decm_event_display_resolve_content_attr( $attrs, 'show_label_icon', 'label_icon', 'label_icon' )
			: ( $attrs['show_label_icon']['innerContent']['desktop']['value'] ?? 'label_icon' );
		if ( $show_label_icon === '' ) {
			$show_label_icon = 'label_icon';
		}
		$stack_label_icon = function_exists( 'decm_event_display_resolve_content_attr' )
			? decm_event_display_resolve_content_attr( $attrs, 'stack_lable_icon', 'off', 'off' )
			: ( $attrs['stack_lable_icon']['innerContent']['desktop']['value'] ?? 'off' );
		if ( $stack_label_icon === '' ) {
			$stack_label_icon = 'off';
		}
		$show_colon_label = $attrs['show_colon_lable']['innerContent']['desktop']['value'] ?? 'off';
		if ( $show_colon_label === '' ) {
			$show_colon_label = 'off';
		}
		$show_additional_fields = $attrs['show_additional_fields']['innerContent']['desktop']['value'] ?? 'on';
		$additional_field_display_settings = decm_collect_additional_field_display_settings( $attrs );
		$price_ticket_label_raw = $attrs['price_ticket_label']['innerContent']['desktop']['value'] ?? '';
		$price_ticket_label = ($price_ticket_label_raw === '' || $price_ticket_label_raw === 'Ticket') 
			? __('Ticket', 'decm-divi-event-calendar-module') 
			: $price_ticket_label_raw;
		$show_price_ticket = $attrs['show_price_ticket']['innerContent']['desktop']['value'] ?? '';
		$load_more_text_raw = $attrs['load_more_text']['innerContent']['desktop']['value'] ?? '';
		$load_more_text = $translate_if_default(
			$load_more_text_raw,
			[ 'Load More' ],
			__( 'Load More', 'decm-divi-event-calendar-module' )
		);
		$excerpt_length = $attrs['excerpt_length']['innerContent']['desktop']['value'] ?? '270';
		$show_excerpt = decm_event_display_resolve_show_excerpt( $attrs, 'desktop' );
		$show_excerpt_any = decm_event_display_show_excerpt_on_any_breakpoint( $attrs );

		$layout_desktop      = decm_event_display_resolve_layout( $attrs, 'desktop' );
		$layout_tablet_raw   = strtolower( (string) ( $attrs['layout']['innerContent']['tablet']['value'] ?? '' ) );
		$layout_phone_raw    = strtolower( (string) ( $attrs['layout']['innerContent']['phone']['value'] ?? '' ) );
		$layout_tablet       = decm_event_display_resolve_layout( $attrs, 'tablet' );
		$layout_phone        = decm_event_display_resolve_layout( $attrs, 'phone' );
		$layout_type_desktop = decm_event_display_resolve_layout_type( $attrs, 'desktop' );
		$layout_type_tablet_raw  = (string) ( $attrs['layout_type']['innerContent']['tablet']['value'] ?? '' );
		$layout_type_phone_raw   = (string) ( $attrs['layout_type']['innerContent']['phone']['value'] ?? '' );
		$layout_type_tablet  = decm_event_display_resolve_layout_type( $attrs, 'tablet' );
		$layout_type_phone   = decm_event_display_resolve_layout_type( $attrs, 'phone' );

		$layout_breakpoint = 'desktop';
		if ( 'tablet' === $device_type ) {
			$layout_breakpoint = 'tablet';
		} elseif ( 'phone' === $device_type ) {
			$layout_breakpoint = 'phone';
		}

		$layout      = decm_event_display_resolve_layout( $attrs, $layout_breakpoint );
		$layout_type = decm_event_display_resolve_layout_type( $attrs, $layout_breakpoint );
		$columns     = 'list' === $layout ? $list_columns_effective : $columnsC;

		$show_location_state = $attrs['show_location_state']['innerContent']['desktop']['value'] ?? 'off';
		$location_country = $attrs['location_country']['innerContent']['desktop']['value'] ?? 'off';
		$show_postal_code_before_locality = $attrs['show_postal_code_before_locality']['innerContent']['desktop']['value'] ?? 'off';
		$location_locality = $attrs['location_locality']['innerContent']['desktop']['value'] ?? 'off';
		$location_street_address = $attrs['location_street_address']['innerContent']['desktop']['value'] ?? 'off';
		$show_location_state_comma = $attrs['show_location_state_comma']['innerContent']['desktop']['value'] ?? 'off';
		$location_street_comma = $attrs['location_street_comma']['innerContent']['desktop']['value'] ?? 'off';
		$location_postal_code_comma = $attrs['location_postal_code_comma']['innerContent']['desktop']['value'] ?? 'off';
		$location_locality_comma = $attrs['location_locality_comma']['innerContent']['desktop']['value'] ?? 'off';
		$location_country_comma = $attrs['location_country_comma']['innerContent']['desktop']['value'] ?? 'off';
		$location_postal_code = $attrs['location_postal_code']['innerContent']['desktop']['value'] ?? 'off';
		$show_timezone = $attrs['show_timezone']['innerContent']['desktop']['value'] ?? 'off';
		$show_location = $attrs['show_location']['innerContent']['desktop']['value'] ?? 'off';

		// Details toggles: keep SSR markup when on at any breakpoint (CSS hides per breakpoint).
		$details_toggle_any = array();
		foreach ( decm_event_display_details_toggle_map() as $attr_key => $meta ) {
			$details_toggle_any[ $attr_key ] = decm_event_display_on_off_attr_on_any_breakpoint(
				$attrs,
				$attr_key,
				$meta['default']
			);
		}
		$show_date_details_any       = ! empty( $details_toggle_any['show_date_details'] );
		$show_time_details_any       = ! empty( $details_toggle_any['show_time_details'] );
		$show_venue_details_any      = ! empty( $details_toggle_any['show_venue_details'] );
		$show_location_any           = ! empty( $details_toggle_any['show_location'] );
		$show_organizer_details_any  = ! empty( $details_toggle_any['show_organizer_details'] );
		$show_instructor_details_any = ! empty( $details_toggle_any['show_instructor_details'] );
		$show_price_any              = ! empty( $details_toggle_any['show_price'] );
		$show_price_ticket_any       = ! empty( $details_toggle_any['show_price_ticket'] );
		$show_rsvp_any               = ! empty( $details_toggle_any['show_rsvp'] );
		$show_cat_any                = ! empty( $details_toggle_any['show_cat'] );
		$show_tags_any               = ! empty( $details_toggle_any['show_tags'] );
		$show_website_any            = ! empty( $details_toggle_any['show_website'] );

		$location_detail_label_raw = $attrs['location_detail_label']['innerContent']['desktop']['value'] ?? '';
		$location_detail_label = ($location_detail_label_raw === '' || $location_detail_label_raw === 'Location' || $location_detail_label_raw === 'location') 
			? __('Location', 'decm-divi-event-calendar-module') 
			: $location_detail_label_raw;
		$single_event_link = $attrs['single_event_link']['innerContent']['desktop']['value'] ?? 'off';
		$custome_single_event_link = $attrs['custome_single_event_link']['innerContent']['desktop']['value'] ?? 'off';
		$entire_event_clickable = $attrs['entire_event_clickable']['innerContent']['desktop']['value'] ?? 'off';
		$month_with_heading_raw = $attrs['month_with_heading']['innerContent']['desktop']['value'] ?? 'on';
		$month_with_heading     = ( function_exists( 'decm_event_display_is_on' ) && decm_event_display_is_on( $month_with_heading_raw ) )
			? 'on'
			: ( ( '' === (string) $month_with_heading_raw || null === $month_with_heading_raw ) ? 'on' : 'off' );
		$enable_cat_link = $attrs['enable_cat_link']['innerContent']['desktop']['value'] ?? 'off';
		$category_link_target = $attrs['category_link_target']['innerContent']['desktop']['value'] ?? '';
		$enable_tag_link = $attrs['enable_tag_link']['innerContent']['desktop']['value'] ?? 'off';
		$tag_link_target = $attrs['tag_link_target']['innerContent']['desktop']['value'] ?? 'off';
		$enable_org_link = $attrs['enable_org_link']['innerContent']['desktop']['value'] ?? 'off';
		$org_link_target = $attrs['org_link_target']['innerContent']['desktop']['value'] ?? 'off';
		$enable_venue_link = $attrs['enable_venue_link']['innerContent']['desktop']['value'] ?? 'off';
		$venue_link_target = $attrs['venue_link_target']['innerContent']['desktop']['value'] ?? 'off';
		$website_link = $attrs['website_link']['innerContent']['desktop']['value'] ?? 'off';
		$website_link_target = $attrs['website_link_target']['innerContent']['desktop']['value'] ?? 'off';
		$show_website_button = $attrs['show_website_button']['innerContent']['desktop']['value'] ?? 'off';
		$website_button_text_raw = $attrs['website_button_text']['innerContent']['desktop']['value'] ?? '';
		$website_button_text     = $translate_if_default(
			$website_button_text_raw,
			array( 'Visit Website' ),
			__( 'Visit Website', 'decm-divi-event-calendar-module' )
		);
		$website_button_make_fullwidth_breakpoints = decm_event_display_read_on_off_breakpoints( $attrs['website_button_make_fullwidth'] ?? array() );
		$website_button_make_fullwidth_desktop     = $website_button_make_fullwidth_breakpoints['desktop'];
		$website_button_make_fullwidth_tablet      = $website_button_make_fullwidth_breakpoints['tablet'];
		$website_button_make_fullwidth_phone       = $website_button_make_fullwidth_breakpoints['phone'];
		$website_button_make_fullwidth             = decm_event_display_resolve_responsive_value(
			$website_button_make_fullwidth_breakpoints,
			$device_type
		);
		if ( '' === $website_button_make_fullwidth ) {
			$website_button_make_fullwidth = 'off';
		}
		$website_button_align_desktop  = $attrs['website_button_align']['innerContent']['desktop']['value'] ?? 'off';
		$website_button_align_tablet   = $attrs['website_button_align']['innerContent']['tablet']['value'] ?? '';
		$website_button_align_phone    = $attrs['website_button_align']['innerContent']['phone']['value'] ?? '';
		// Extract categories - now that we've merged $block->parsed_block['attrs'], it should be in $attrs
		$event_selection_catold = $safe_get_attr($attrs, 'categories', []);
		$event_selection_cat = is_array($event_selection_catold) ? implode(',', array_filter($event_selection_catold)) : '';

		$event_selection_tagold = $safe_get_attr($attrs, 'tags', []);
		$event_selection_tag = is_array($event_selection_tagold) ? implode(',', $event_selection_tagold) : '';

		$event_selection_orgold = $safe_get_attr($attrs, 'organizers', []);
		$event_selection_org = is_array($event_selection_orgold) ? implode(',', $event_selection_orgold) : '';

		$event_selection_instructorold = $safe_get_attr($attrs, 'instructors', []);
		$event_selection_instructor = is_array($event_selection_instructorold) ? implode(',', $event_selection_instructorold) : '';

		$event_selection_venueold = $safe_get_attr($attrs, 'venues', []);
		$event_selection_venue = is_array($event_selection_venueold) ? implode(',', $event_selection_venueold) : '';

		$event_selection_seriesold = $safe_get_attr($attrs, 'series', []);
		$event_selection_series = is_array($event_selection_seriesold) ? implode(',', $event_selection_seriesold) : '';

		$included_event_ids = $safe_get_attr( $attrs, 'included_event_ids', '' );
		if ( is_array( $included_event_ids ) ) {
			$included_event_ids = implode( ',', array_filter( array_map( 'intval', $included_event_ids ) ) );
		}
		$included_event_ids = is_string( $included_event_ids ) ? trim( $included_event_ids ) : '';

		// If selection mode is not custom, do not leak stale custom filters into initial render / hidden fields.
		if ( $event_selection !== 'custom_event' ) {
			$event_selection_cat = '';
			$event_selection_tag = '';
			$event_selection_org = '';
			$event_selection_instructor = '';
			$event_selection_venue = '';
			$event_selection_series = '';
		}

		if ( 'specific_events' !== $event_selection ) {
			$included_event_ids = '';
		}

		$excerpt_content = decm_get_excerpt_content_from_attrs( $attrs );
		$custom_web_link = $attrs['custom_web_link']['innerContent']['desktop']['value'] ?? '';
		$date_selection_type = $attrs['date_selection_type']['innerContent']['desktop']['value'] ?? 'none';
		$startdatepicker = $attrs['startdatepicker']['innerContent']['desktop']['value'] ?? '';
		$enddatepicker = $attrs['enddatepicker']['innerContent']['desktop']['value'] ?? '';
		$disable_title_link = $attrs['disable_title_link']['innerContent']['desktop']['value'] ?? 'custom link';
		$disable_button_link = $attrs['disable_button_link']['innerContent']['desktop']['value'] ?? 'custom link';
		$disable_image_link = $attrs['disable_image_link']['innerContent']['desktop']['value'] ?? 'custom link';
		$custom_event_link = $attrs['custom_event_link']['innerContent']['desktop']['value'] ?? 'custom link';
		// Get results message, translate default if empty or matches default
		$results_message_raw = $attrs['results_message']['innerContent']['desktop']['value'] ?? '';
		$default_message = 'There are no upcoming events at this time.';
		$results_message = ($results_message_raw === '' || $results_message_raw === $default_message) 
			? __('There are no upcoming events at this time.', 'decm-divi-event-calendar-module') 
			: $results_message_raw;
		$show_recurring_event = $attrs['show_recurring_event']['innerContent']['desktop']['value'] ?? __('There are no upcoming events at this time.', 'decm-divi-event-calendar-module');
		// $current_pageq = max(1, (int)$_GET['pages'] ?? 1);

		$cover_feature_image_overlay_on = (
			$cover_feature_image_overlay === 'on' ||
			$cover_feature_image_overlay === true ||
			$cover_feature_image_overlay === 'true' ||
			$cover_feature_image_overlay === 1 ||
			$cover_feature_image_overlay === '1'
		);
		// $events1 = tribe_get_events();
		// Get More Info button icon data for JavaScript
		$more_info_button_icon_desktop_js = null;
		$more_info_button_icon_tablet_js = null;
		$more_info_button_icon_phone_js = null;
		
		if (isset($attrs['MoreInfoButton']['decoration']['button'])) {
			$button_decoration = $attrs['MoreInfoButton']['decoration']['button'];
			
			// Desktop icon
			if (isset($button_decoration['desktop']['value']['icon']['enable']) 
				&& $button_decoration['desktop']['value']['icon']['enable'] === 'on'
				&& isset($button_decoration['desktop']['value']['icon']['settings'])) {
				$more_info_button_icon_desktop_js = Utils::process_font_icon($button_decoration['desktop']['value']['icon']['settings']);
			}
			
			// Tablet icon
			if (isset($button_decoration['tablet']['value']['icon']['enable']) 
				&& $button_decoration['tablet']['value']['icon']['enable'] === 'on'
				&& isset($button_decoration['tablet']['value']['icon']['settings'])) {
				$more_info_button_icon_tablet_js = Utils::process_font_icon($button_decoration['tablet']['value']['icon']['settings']);
			}
			
			// Phone icon
			if (isset($button_decoration['phone']['value']['icon']['enable']) 
				&& $button_decoration['phone']['value']['icon']['enable'] === 'on'
				&& isset($button_decoration['phone']['value']['icon']['settings'])) {
				$more_info_button_icon_phone_js = Utils::process_font_icon($button_decoration['phone']['value']['icon']['settings']);
			}
		}

		// Get Website button icon data for JavaScript
		$website_button_icon_desktop_js = null;
		$website_button_icon_tablet_js  = null;
		$website_button_icon_phone_js   = null;

		if ( isset( $attrs['WebsiteButton']['decoration']['button'] ) ) {
			$website_button_decoration = $attrs['WebsiteButton']['decoration']['button'];

			if ( isset( $website_button_decoration['desktop']['value']['icon']['enable'] )
				&& 'on' === $website_button_decoration['desktop']['value']['icon']['enable']
				&& isset( $website_button_decoration['desktop']['value']['icon']['settings'] ) ) {
				$website_button_icon_desktop_js = Utils::process_font_icon( $website_button_decoration['desktop']['value']['icon']['settings'] );
			}

			if ( isset( $website_button_decoration['tablet']['value']['icon']['enable'] )
				&& 'on' === $website_button_decoration['tablet']['value']['icon']['enable']
				&& isset( $website_button_decoration['tablet']['value']['icon']['settings'] ) ) {
				$website_button_icon_tablet_js = Utils::process_font_icon( $website_button_decoration['tablet']['value']['icon']['settings'] );
			}

			if ( isset( $website_button_decoration['phone']['value']['icon']['enable'] )
				&& 'on' === $website_button_decoration['phone']['value']['icon']['enable']
				&& isset( $website_button_decoration['phone']['value']['icon']['settings'] ) ) {
				$website_button_icon_phone_js = Utils::process_font_icon( $website_button_decoration['phone']['value']['icon']['settings'] );
			}
		}

		// Get Load More button icon data for JavaScript
		$load_more_button_icon_desktop_js = null;
		$load_more_button_icon_tablet_js = null;
		$load_more_button_icon_phone_js = null;

		if (isset($attrs['LoadMoreButton']['decoration']['button'])) {
			$load_more_decoration = $attrs['LoadMoreButton']['decoration']['button'];

			// Desktop icon - check if settings exist, enable can be 'on', true, 1, or '1'
			if (isset($load_more_decoration['desktop']['value']['icon']['settings'])) {
				$icon_enable = $load_more_decoration['desktop']['value']['icon']['enable'] ?? '';
				if ($icon_enable === 'on' || $icon_enable === true || $icon_enable === 1 || $icon_enable === '1') {
					$icon_settings = $load_more_decoration['desktop']['value']['icon']['settings'];
					// Check if unicode is not 0 (0 means no icon selected)
					if (isset($icon_settings['unicode']) && $icon_settings['unicode'] !== '0' && $icon_settings['unicode'] !== 0) {
						$processed = Utils::process_font_icon($icon_settings);
						if (!empty($processed)) {
							$load_more_button_icon_desktop_js = $processed;
						}
					}
				}
			}

			// Tablet icon
			if (isset($load_more_decoration['tablet']['value']['icon']['settings'])) {
				$icon_enable = $load_more_decoration['tablet']['value']['icon']['enable'] ?? '';
				if ($icon_enable === 'on' || $icon_enable === true || $icon_enable === 1 || $icon_enable === '1') {
					$icon_settings = $load_more_decoration['tablet']['value']['icon']['settings'];
					// Check if unicode is not 0 (0 means no icon selected)
					if (isset($icon_settings['unicode']) && $icon_settings['unicode'] !== '0' && $icon_settings['unicode'] !== 0) {
						$processed = Utils::process_font_icon($icon_settings);
						if (!empty($processed)) {
							$load_more_button_icon_tablet_js = $processed;
						}
					}
				}
			}

			// Phone icon
			if (isset($load_more_decoration['phone']['value']['icon']['settings'])) {
				$icon_enable = $load_more_decoration['phone']['value']['icon']['enable'] ?? '';
				if ($icon_enable === 'on' || $icon_enable === true || $icon_enable === 1 || $icon_enable === '1') {
					$icon_settings = $load_more_decoration['phone']['value']['icon']['settings'];
					// Check if unicode is not 0 (0 means no icon selected)
					if (isset($icon_settings['unicode']) && $icon_settings['unicode'] !== '0' && $icon_settings['unicode'] !== 0) {
						$processed = Utils::process_font_icon($icon_settings);
						if (!empty($processed)) {
							$load_more_button_icon_phone_js = $processed;
						}
					}
				}
			}
		}

		$more_info_button_icon_classes = decm_event_display_get_button_icon_classes(
			$attrs['MoreInfoButton']['decoration']['button'] ?? array(),
			'more_info'
		);
		$load_more_button_icon_classes = decm_event_display_get_button_icon_classes(
			$attrs['LoadMoreButton']['decoration']['button'] ?? array(),
			'load_more'
		);
		
		$params = array(
			'disable_title_link' => $disable_title_link,
			'disable_button_link' => $disable_button_link,
			'disable_image_link' => $disable_image_link,
			'show_recurring_event' => $show_recurring_event,
			'more_info_button_icon_desktop' => $more_info_button_icon_desktop_js,
			'more_info_button_icon_tablet' => $more_info_button_icon_tablet_js,
			'more_info_button_icon_phone' => $more_info_button_icon_phone_js,
			'load_more_button_icon_desktop' => $load_more_button_icon_desktop_js !== null ? $load_more_button_icon_desktop_js : '',
			'load_more_button_icon_tablet' => $load_more_button_icon_tablet_js !== null ? $load_more_button_icon_tablet_js : '',
			'load_more_button_icon_phone' => $load_more_button_icon_phone_js !== null ? $load_more_button_icon_phone_js : '',
			'more_info_button_icon_classes' => $more_info_button_icon_classes,
			'load_more_button_icon_classes' => $load_more_button_icon_classes,
			'custom_event_link' => $custom_event_link,
			'event_selection' => $event_selection,
			'included_event_ids' => $included_event_ids,
			'related_event_checkbox' => $related_event_checkbox,
			'date_selection_type' => $date_selection_type,
			'startdatepicker' => $startdatepicker,
			'enddatepicker' => $enddatepicker,
			'event_selection_org' => $event_selection_org,
			'event_selection_instructor' => $event_selection_instructor,
			'event_selection_venue' => $event_selection_venue,
			'event_selection_series' => $event_selection_series,
			'event_selection_tag' => $event_selection_tag,
			'event_selection_cat' => $event_selection_cat,
			'org_link_target' => $org_link_target,
			'enable_org_link' => $enable_org_link,
			'enable_venue_link' => $enable_venue_link,
			'venue_link_target' => $venue_link_target,
			'enable_cat_link' => $enable_cat_link,
			'category_link_target' => $category_link_target,
			'enable_tag_link' => $enable_tag_link,
			'tag_link_target' => $tag_link_target,
			'single_event_link' => $single_event_link,
			'custome_single_event_link' => $custome_single_event_link,
			'entire_event_clickable' => $entire_event_clickable,
			'website_link' => $website_link,
			'website_link_target' => $website_link_target,
			'show_website_button' => $show_website_button,
			'website_button_text' => $website_button_text,
			'website_button_make_fullwidth' => $website_button_make_fullwidth_desktop,
			'website_button_make_fullwidth_tablet' => $website_button_make_fullwidth_tablet,
			'website_button_make_fullwidth_phone' => $website_button_make_fullwidth_phone,
			'website_button_align' => $website_button_align_desktop,
			'website_button_align_tablet' => $website_button_align_tablet,
			'website_button_align_phone' => $website_button_align_phone,
			'website_button_icon_desktop' => $website_button_icon_desktop_js,
			'website_button_icon_tablet' => $website_button_icon_tablet_js,
			'website_button_icon_phone' => $website_button_icon_phone_js,
			'custom_web_link' => $custom_web_link,
			'date_format' => $date_format,
			'show_feature_image' => $show_feature_image,
			'image_size'         => $feature_image_size,
			'show_postponed_canceled_event' => $show_postponed_canceled_event,
			'show_virtual_events' => $show_virtual_events,
			'show_hybrid_event' => $show_hybrid_event,
			'show_title' => $show_title,
			'show_more_info' => $show_more_info,
			'show_more_info_btn_text' => decm_translate_more_info_button_text($show_more_info_txt),
			'button_make_fullwidth' => $button_make_fullwidth_desktop,
			'button_make_fullwidth_tablet' => $button_make_fullwidth_tablet,
			'button_make_fullwidth_phone' => $button_make_fullwidth_phone,
			'button_align' => $button_align_desktop,
			'button_align_tablet' => $button_align_tablet,
			'button_align_phone' => $button_align_phone,
			'limit_recurring_count' => $limit_recurring_count,
			'show_past' => $show_past,
			'cutoff_ongoing_events' => $cutoff_ongoing_events,
			'event_order' => $event_order,
			'event_ofset_number' => $event_ofset_number,
			'events_count' => $events_count,
			'events_count_tablet' => $events_count_tablet,
			'events_count_phone' => $events_count_phone,
			'show_callout_box' => $show_callout_box,
			'show_callout_box_date' => $show_callout_box_date,
			'show_callout_box_date_range' => $show_callout_box_date_range,
			'show_callout_box_month' => $show_callout_box_month,
			'show_callout_month_range' => $show_callout_month_range,
			'callout_month_format' => $show_callout_month_format,
			'callout_day_of_the_week' => $callout_day_of_the_week,
			'show_callout_day_of_week_range' => $show_callout_day_of_week_range,
			'callout_week_format' => $callout_week_format,
			'show_callout_box_year' => $show_callout_box_year,
			'callout_year_format' => $callout_year_format,
			'show_callout_year_range' => $show_callout_year_range,
			'callout_time_format' => $callout_time_format,
			'show_callout_time_range' => $show_callout_time_range,
			'show_date_details' => $show_date_details,
			'show_end_date_details' => $show_end_date_details,
			'date_detail_label' => $date_detail_label,
			'date_details_format' => $date_details_format,
			'shorten_multidate' => $shorten_multidate,
			'start_date_format' => $start_date_format,
			'show_time_details' => $show_time_details,
			'details_time_label' => $details_time_label,
			'details_time_format' => $details_time_format,
			'show_end_time_details' => $show_end_time_details,
			'show_venue_details' => $show_venue_details,
			'show_organizer_details' => $show_organizer_details,
			'show_instructor_details' => $show_instructor_details,
			'venue_detail_label' => $venue_detail_label,
			'organizer_detail_label' => $organizer_detail_label,
			'instructor_detail_label' => $instructor_detail_label,
			'Show_purchase_now'      => $Show_purchase_now,
			'show_place_left_tickets'        => $show_place_left_tickets,
			'show_place_left_rsvp'        => $show_place_left_rsvp,
			'show_rsvp'              => $show_rsvp,
			'rsvp_label'             => $rsvp_label,
			'show_respond_now'       => $show_respond_now,
			'show_cat'               => $show_cat,
			'cat_label'              => $cat_label,
			'hide_coma_cat'          => $hide_coma_cat,
			'show_tags'              => $show_tags,
			'tags_label'             => $tags_label,
			'hide_coma_tag'          => $hide_coma_tag,
			'show_website'           => $show_website,
			'website_label'          => $website_label,
			'show_preposition_dividr' => $show_preposition_dividr,
			'stack_event_d'          => $stack_event_d,
			'show_label_icon'        => $show_label_icon,
			'stack_label_icon'       => $stack_label_icon,
			'show_additional_fields' => $show_additional_fields,
			'additional_field_settings' => wp_json_encode( $additional_field_display_settings ),
			'show_price_ticket'       => $show_price_ticket,
			'show_price'              => $show_price,
			'price_detail_label'      => $price_detail_label,
			'page'       => '',
			'per_page'       => $load_more_per_page,
			'columns'       => $columns,
			'columns_desktop' => $columns_desktop,
			'columns_tablet' => $columns_tablet,
			'columns_phone' => $columns_phone,
			'columns_phone_wide' => $columns_phoneWide,
			'columns_tablet_wide' => $columns_tabletWide,
			'columns_ultra_wide' => $columns_ultraWide,
			'list_columns'       => $list_columns_effective,
			'list_columns_desktop' => $list_columns_desktop,
			'list_columns_tablet' => $list_columns_tablet,
			'list_columns_phone' => $list_columns_phone,
			'list_callout_column_width' => $attrs['list_callout_column_width']['innerContent']['desktop']['value'] ?? '2',
			'list_image_column_width' => $attrs['list_image_column_width']['innerContent']['desktop']['value'] ?? '4',
			'list_details_column_width' => $attrs['list_details_column_width']['innerContent']['desktop']['value'] ?? '8',
			'list_button_column_width' => $attrs['list_button_column_width']['innerContent']['desktop']['value'] ?? '2',
			'pagination_type'       => $pagination_type,
			'pagination_type_tablet' => $attrs['pagination_type']['innerContent']['tablet']['value'] ?? '',
			'pagination_type_phone'  => $attrs['pagination_type']['innerContent']['phone']['value'] ?? '',
			'pagination_type_phone_wide' => $attrs['pagination_type']['innerContent']['phoneWide']['value'] ?? '',
			'pagination_type_tablet_wide' => $attrs['pagination_type']['innerContent']['tabletWide']['value'] ?? '',
			'pagination_type_widescreen' => $attrs['pagination_type']['innerContent']['widescreen']['value'] ?? '',
			'pagination_type_ultra_wide' => $attrs['pagination_type']['innerContent']['ultraWide']['value'] ?? '',
			'show_pagination'       => $show_pagination,
			'show_pagination_tablet' => $attrs['show_pagination']['innerContent']['tablet']['value'] ?? '',
			'show_pagination_phone'  => $attrs['show_pagination']['innerContent']['phone']['value'] ?? '',
			'show_pagination_phone_wide' => $attrs['show_pagination']['innerContent']['phoneWide']['value'] ?? '',
			'show_pagination_tablet_wide' => $attrs['show_pagination']['innerContent']['tabletWide']['value'] ?? '',
			'show_pagination_widescreen' => $attrs['show_pagination']['innerContent']['widescreen']['value'] ?? '',
			'show_pagination_ultra_wide' => $attrs['show_pagination']['innerContent']['ultraWide']['value'] ?? '',
			'show_pagination_render' => $show_pagination_any ? 'on' : 'off',
			'next_link_btn'       => $next_link_btn,
			'prv_link_btn'       => $prv_link_btn,
			'load_more_text'       => $load_more_text,
			'show_excerpt'       => $show_excerpt,
			'show_excerpt_tablet' => $attrs['show_excerpt']['innerContent']['tablet']['value'] ?? '',
			'show_excerpt_phone'  => $attrs['show_excerpt']['innerContent']['phone']['value'] ?? '',
			'show_excerpt_phone_wide' => $attrs['show_excerpt']['innerContent']['phoneWide']['value'] ?? '',
			'show_excerpt_tablet_wide' => $attrs['show_excerpt']['innerContent']['tabletWide']['value'] ?? '',
			'show_excerpt_widescreen' => $attrs['show_excerpt']['innerContent']['widescreen']['value'] ?? '',
			'show_excerpt_ultra_wide' => $attrs['show_excerpt']['innerContent']['ultraWide']['value'] ?? '',
			'show_excerpt_render' => $show_excerpt_any ? 'on' : 'off',
			'excerpt_content'    => $excerpt_content,
			'layout'       => $layout,
			'layout_desktop' => $layout_desktop,
			'layout_tablet'  => $layout_tablet_raw,
			'layout_phone'   => $layout_phone_raw,
			'layout_type'       => $layout_type,
			'layout_type_desktop' => $layout_type_desktop,
			'layout_type_tablet'  => $layout_type_tablet_raw,
			'layout_type_phone'   => $layout_type_phone_raw,
			'excerpt_length'       => $excerpt_length,
			'show_colon_label'       => $show_colon_label,
			'show_location_state' => $show_location_state,
			'show_location' => $show_location,
			'location_detail_label' => $location_detail_label,
			'location_country' => $location_country,
			'show_postal_code_before_locality' => $show_postal_code_before_locality,
			'location_locality' => $location_locality,
			'location_street_address' => $location_street_address,
			'show_location_state_comma' => $show_location_state_comma,
			'location_street_comma' => $location_street_comma,
			'location_postal_code_comma' => $location_postal_code_comma,
			'location_locality_comma' => $location_locality_comma,
			'location_country_comma' => $location_country_comma,
			'location_postal_code' => $location_postal_code,
			'show_timezone' => $show_timezone,
			'show_callout_box_starttime'       => $show_callout_box_starttime,
			'month_with_heading'              => $month_with_heading,
			'results_message'                 => $results_message,
			'title_level'                     => $post_heading_level,

		);

		foreach ( decm_event_display_details_toggle_map() as $attr_key => $meta ) {
			$params = array_merge(
				$params,
				decm_event_display_responsive_on_off_params( $attrs, $attr_key, $meta['default'] )
			);
		}
		$details_label_desktop = array(
			'date_detail_label'       => $date_detail_label,
			'details_time_label'      => $details_time_label,
			'venue_detail_label'      => $venue_detail_label,
			'organizer_detail_label'  => $organizer_detail_label,
			'instructor_detail_label' => $instructor_detail_label,
			'price_detail_label'      => $price_detail_label,
			'price_ticket_label'      => $price_ticket_label,
			'rsvp_label'              => $rsvp_label,
			'cat_label'               => $cat_label,
			'tags_label'              => $tags_label,
			'website_label'           => $website_label,
		);
		foreach ( $details_label_desktop as $label_key => $desktop_label ) {
			$params = array_merge(
				$params,
				decm_event_display_responsive_label_params( $attrs, $label_key, $desktop_label )
			);
		}

		$hiddenfeilds = '<div class="hidden_feild">';
		foreach ($params as $key => $value) {
			$key_safe   = htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8');
			$value_safe = htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
			$hiddenfeilds .= '<input type="hidden" name="' . $key_safe . '" value="' . $value_safe . '" class="hidden-data-field">';
		}
		$hiddenfeilds .= '<input type="hidden" name="feature_image_overlay" value="' . esc_attr_string($feature_image_overlay) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="feature_image_overlay_icon" value="' . esc_attr_string($feature_image_overlay_icon) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="feature_image_overlay_icon_color" value="' . esc_attr_string($feature_image_overlay_icon_color) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="feature_image_overlay_background" value="' . esc_attr_string($feature_image_overlay_background) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="cover_feature_image_overlay_on" value="' . esc_attr_string($cover_feature_image_overlay_on) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="numeric_first_button_icon" value="' . esc_attr( $numeric_first_button_icon_processed ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="numeric_first_button_icon_font" value="' . esc_attr( $numeric_first_button_icon_font ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="numeric_last_button_icon" value="' . esc_attr( $numeric_last_button_icon_processed ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="numeric_last_button_icon_font" value="' . esc_attr( $numeric_last_button_icon_font ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="numeric_first_button_icon_enabled" value="' . esc_attr( ! empty( $numeric_first_button_icon_processed ) ? 'on' : 'off' ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="numeric_last_button_icon_enabled" value="' . esc_attr( ! empty( $numeric_last_button_icon_processed ) ? 'on' : 'off' ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="paged_prev_button_icon" value="' . esc_attr( $paged_prev_button_icon_processed ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="paged_prev_button_icon_font" value="' . esc_attr( self::numeric_pagination_icon_font_family( $paged_prev_button_icon ) ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="paged_next_button_icon" value="' . esc_attr( $paged_next_button_icon_processed ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="paged_next_button_icon_font" value="' . esc_attr( self::numeric_pagination_icon_font_family( $paged_next_button_icon ) ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="paged_prev_button_align" value="' . esc_attr( $paged_prev_button_align ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="paged_next_button_align" value="' . esc_attr( $paged_next_button_align ) . '" class="hidden-data-field">';
		$hiddenfeilds .= '<input type="hidden" name="paged_button_icon_on_hover" value="' . esc_attr( $paged_button_icon_on_hover ) . '" class="hidden-data-field">';
		$output = '
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-future-past" id="dec-eventfeed-future-past" value="">
		<input type="hidden" class="hidden-data-field" name="eventfeed_prev_page" id="eventfeed_prev_page" value="0">
		<input type="hidden" class="hidden-data-field" name="eventfeed_current_page" id="eventfeed_current_page" value="1">
		<input type="hidden" class="hidden-data-field" name="eventfeed_page" id="eventfeed_page" value="' . esc_attr( (string) $params["pagination_type"] ) . '">
		<input type="hidden" class="hidden-data-field" name="eventfeed_current_pagination_page" id="eventfeed_current_pagination_page" value="1">
		<input type="hidden" class="hidden-data-field" name="module_css_feed" id="module_css_feed" value="">
		<input type="hidden" class="hidden-data-field" name="module-css-class" id="module-css-class" value="" />
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-category" id="dec-eventfeed-category" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-tag" id="dec-eventfeed-tag" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-order" id="dec-eventfeed-order" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-venue" id="dec-eventfeed-venue" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-organizer" id="dec-eventfeed-organizer" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-instructor" id="dec-eventfeed-instructor" value="">
		<input type="hidden" class="hidden-data-field" name="dec-filter-search" id="dec-filter-search" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-time" id="dec-eventfeed-time" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-day" id="dec-eventfeed-day" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-month" id="dec-eventfeed-month" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-year" id="dec-eventfeed-year" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-recurring" id="dec-eventfeed-recurring" value="">
		<input type="hidden" class="hidden-data-field" name="EventcostMin" id="EventcostMin" value="">
		<input type="hidden" class="hidden-data-field" name="EventcostMax" id="EventcostMax" value="">
		<input type="hidden" class="hidden-data-field" name="EventendDate" id="EventendDate" value="">
		<input type="hidden" class="hidden-data-field" name="EventstartDate" id="EventstartDate" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-country" id="dec-eventfeed-country" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-city" id="dec-eventfeed-city" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-state" id="dec-eventfeed-state" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-status" id="dec-eventfeed-status" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-address" id="dec-eventfeed-address" value="">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-page-translation" id="dec-eventfeed-page-translation" value="' . esc_attr__( 'Page', 'decm-divi-event-calendar-module' ) . '">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-first-translation" id="dec-eventfeed-first-translation" value="' . esc_attr( $numeric_first_button_text ) . '">
		<input type="hidden" class="hidden-data-field" name="dec-eventfeed-last-translation" id="dec-eventfeed-last-translation" value="' . esc_attr( $numeric_last_button_text ) . '"></div>';
		// echo $output;
		$hiddenfeilds .= $output;

		// For PHP initial render, query using the effective device-based events_count
		$params_query = $params;
		$params_query['events_count'] = $events_count_effective;
		$data = get_custom_event_data1($params_query);

		if (is_tax(['tribe_events_cat', 'tribe_events_tag', 'tribe_venue', 'tribe_organizer'])) {
			// You're on an Event Category, Tag, Venue, or Organizer archive
			$term = get_queried_object();

			if ($term && isset($term->term_id)) {
				$event_taxonomy_term_id = $term->term_id;
			}
		}
		if (is_array($data) && ! is_wp_error($data)) {

			$events = $data['events'];
			$pagination = $data['pagination'];
			$total_pages = $data['pagination']['total_pages'];
			$current_page = $data['pagination']['current_page'];
			$total_events = $data['pagination']['total_events'];
			$per_page = $data['pagination']['per_page'];
			$noresult = '';

			if (! empty($events)) {

				ob_start();
				foreach ($events as $event) {


					if ( isset( $event['month_separator'] ) && 'on' === $month_with_heading ) {
						// Only show for list layout (matches VB + loadmore.js).
						if ( 'list' === $layout ) {
							echo '<h2 class="ecs-events-list-separator-month"><span class="month-heading ecs-events-calendar-list__month-separator-text">'
								. esc_html( $event['month_heading_format'] )
								. '</span><span class="ecs-events-list-separator-month__line" aria-hidden="true"></span></h2>';
						}
						continue;
					}

					if ($layout === 'grid' || $layout === 'cover') {
						$layout_type = '';
					}
					$start_time = $event['callout_start_time'];
					$end_time = $event['callout_end_time'];
					$is_all_day = !empty($event['is_all_day']);
					$all_day_text = !empty($event['all_day_text']) ? $event['all_day_text'] : __('All Day', 'decm-divi-event-calendar-module');

					// Pre-compute callout range values so same month/week/year don't show duplicates (e.g. "December - December").
					$month_format = $show_callout_month_format ?: 'F';
					$week_format = $callout_week_format ?: 'D';
					$year_format = $callout_year_format ?: 'Y';

					$month_start_value = tribe_get_start_date($event['ID'], null, $month_format);
					$month_end_value = tribe_get_end_date($event['ID'], null, $month_format);
					$week_start_value = tribe_get_start_date($event['ID'], null, $week_format);
					$week_end_value = tribe_get_end_date($event['ID'], null, $week_format);
					$year_start_value = tribe_get_start_date($event['ID'], null, $year_format);
					$year_end_value = tribe_get_end_date($event['ID'], null, $year_format);

					$month_range_value = (!$is_all_day && $month_start_value !== $month_end_value)
						? $month_start_value . ' - ' . $month_end_value
						: $month_start_value;
					$week_range_value = (!$is_all_day && $week_start_value !== $week_end_value)
						? $week_start_value . ' - ' . $week_end_value
						: $week_start_value;
					$year_range_value = (!$is_all_day && $year_start_value !== $year_end_value)
						? $year_start_value . ' - ' . $year_end_value
						: $year_start_value;
					
					// Check if dates and times are the same
					$start_date_obj = !empty($event['callout_start_date']) ? new \DateTime($event['callout_start_date']) : null;
					$end_date_obj = !empty($event['callout_end_date']) ? new \DateTime($event['callout_end_date']) : null;
					$is_same_date = false;
					$is_same_time = false;
					
					if ($start_date_obj && $end_date_obj) {
						$is_same_date = $start_date_obj->format('Y-m-d') === $end_date_obj->format('Y-m-d');
						if ($is_same_date && !empty($start_time) && !empty($end_time)) {
							$formatted_start_time = convertTimeFormat($start_time, $details_time_format ?: 'g:i a');
							$formatted_end_time = convertTimeFormat($end_time, $details_time_format ?: 'g:i a');
							$is_same_time = $formatted_start_time === $formatted_end_time && $formatted_start_time !== '';
						}
					}

					$has_event_image     = ! empty( $event['image'] ) || ! empty( $event['image_link'] );
					// Check for actual renderable image (must have a src attribute, not just an empty wrapper div).
					$has_image_with_src  = ! empty( $event['image'] ) && (bool) preg_match( '/src=["\'][^"\']+["\']/', $event['image'] );
					$feature_image_on    = in_array( $show_feature_image, array( 'on', 'true' ), true );
					$callout_on_image    = in_array( $layout_type, array( 'calloutOnImage_Datail', 'calloutOnImage_Datail_button' ), true );
					if ( 'cover' === $layout ) {
						$classClout = 'callout-box-cover';
					} elseif ( 'list' === $layout ) {
						$classClout = 'callout-box-list';
						if ( $callout_on_image && $has_event_image && $feature_image_on ) {
							$classClout .= ' callout-box-list-on-Image';
						}
					} elseif ( 'grid' === $layout ) {
						$classClout = $has_image_with_src && $feature_image_on ? 'callout_box' : 'callout-box-cover';
					} else {
						$classClout = 'callout-box-cover';
					}
					$post_title = HTMLUtility::render(
						[
							'tag'               => 'a',
							'attributes'        => [
								'href' => '#',
							],
							'childrenSanitizer' => 'esc_html',
							'children'          => $event['title'],
						]
					);

					$post_title_container = HTMLUtility::render(
						[
							'tag'               => $post_heading_level,
							'attributes'        => [
								'class' => 'event__title',
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children'          => $post_title,
						]
					);

?>
					<?php
					// Container uses button-align-enabled; button row uses button-align-bottom (grid/cover only).
					$button_align_class        = ( 'list' !== $layout && ( ( 'on' === $button_align_desktop ) || ( 'on' === $website_button_align_desktop ) ) ) ? 'button-align-enabled' : '';
					$button_align_bottom_class = ( 'list' !== $layout && 'on' === $button_align_desktop ) ? 'button-align-bottom' : '';
					?>
					<?php
					// Cover cards without a feature image use Design → Events → Background (eventStyle).
					// Do not set inline background here — it overrides migrated background images (e.g. logo watermark).
					?>
					<div class="event-container <?php echo esc_attr($layout_type); ?> cs-col-<?php echo esc_attr($columns); ?> <?php echo esc_attr($button_align_class); ?>" 
						data-columns-desktop="<?php echo esc_attr($columns_desktop); ?>"
						data-columns-tablet="<?php echo esc_attr($columns_tablet); ?>"
						data-columns-tablet-wide="<?php echo esc_attr($columns_tabletWide); ?>"
						data-columns-phone="<?php echo esc_attr($columns_phone); ?>"
						data-columns-phone-wide="<?php echo esc_attr($columns_phoneWide); ?>"
						data-columns-ultra-wide="<?php echo esc_attr($columns_ultraWide); ?>"
						<?php
						// ===================
						// Set up "More Info" button link, label, and target logic
						// ===================
						$show_button_link = true;
						$button_link = !empty($event['event_url']) ? $event['event_url'] : '#';
						$button_link_target = '';
						
						// Check for custom meta field first, then fall back to module setting
						$custom_button_text = !empty($event['more_info_button_text']) ? $event['more_info_button_text'] : '';
						if (!empty($custom_button_text)) {
							$button_link_label = esc_html($custom_button_text);
						} else {
							$button_link_label = esc_html(decm_translate_more_info_button_text($show_more_info_txt));
						}

						if ($single_event_link === 'disable_link') {
							// Only show link if disable_button_link is not 'off'
							if (!empty($disable_button_link) && $disable_button_link !== 'off') {
								$show_button_link = false;
							}
						} elseif ($single_event_link === 'custom_link_replace') {
							// Custom URL, label and target
							$button_link = !empty($custom_event_link) ? $custom_event_link : $button_link;
							if (!empty($custome_single_event_link) && $custome_single_event_link === 'new_tab') {
								$button_link_target = ' target="_blank" rel="noopener noreferrer"';
							}
							$button_link_label = !empty($custom_event_link_label) ? esc_html($custom_event_link_label) : $button_link_label;
						} elseif ($single_event_link === 'redirect_website_link') {
							// Website URL
							if (!empty($event['event_website'])) {
								$button_link = $event['event_website'];
							}
							if (!empty($custome_single_event_link) && $custome_single_event_link === 'new_tab') {
								$button_link_target = ' target="_blank" rel="noopener noreferrer"';
							}
						} else {
							$button_link = !empty($event['event_url']) ? esc_url($event['event_url']) : '#';
							// Default, no extra target
						}

						// Get More Info button icon settings and process icons
						$more_info_button_icon_desktop = null;
						$more_info_button_icon_tablet = null;
						$more_info_button_icon_phone = null;
						
						if (isset($attrs['MoreInfoButton']['decoration']['button'])) {
							$button_decoration = $attrs['MoreInfoButton']['decoration']['button'];
							
							// Desktop icon
							if (isset($button_decoration['desktop']['value']['icon']['enable']) 
								&& $button_decoration['desktop']['value']['icon']['enable'] === 'on'
								&& isset($button_decoration['desktop']['value']['icon']['settings'])) {
								$more_info_button_icon_desktop = Utils::process_font_icon($button_decoration['desktop']['value']['icon']['settings']);
							}
							
							// Tablet icon
							if (isset($button_decoration['tablet']['value']['icon']['enable']) 
								&& $button_decoration['tablet']['value']['icon']['enable'] === 'on'
								&& isset($button_decoration['tablet']['value']['icon']['settings'])) {
								$more_info_button_icon_tablet = Utils::process_font_icon($button_decoration['tablet']['value']['icon']['settings']);
							}
							
							// Phone icon
							if (isset($button_decoration['phone']['value']['icon']['enable']) 
								&& $button_decoration['phone']['value']['icon']['enable'] === 'on'
								&& isset($button_decoration['phone']['value']['icon']['settings'])) {
								$more_info_button_icon_phone = Utils::process_font_icon($button_decoration['phone']['value']['icon']['settings']);
							}
						}
						
						// Build icon data attributes
						$icon_data_attrs = '';
						if (!empty($more_info_button_icon_desktop)) {
							$icon_data_attrs .= ' data-icon="' . esc_attr($more_info_button_icon_desktop) . '"';
						}
						if (!empty($more_info_button_icon_tablet)) {
							$icon_data_attrs .= ' data-icon-tablet="' . esc_attr($more_info_button_icon_tablet) . '"';
						}
						if (!empty($more_info_button_icon_phone)) {
							$icon_data_attrs .= ' data-icon-phone="' . esc_attr($more_info_button_icon_phone) . '"';
						}
						
						// === Output helper: this will be used in each button placement ===
						$button_classes = trim(
							'act-view-more et_pb_button'
							. ( $button_make_fullwidth === 'on' ? ' act-view-more-fullwidth' : '' )
							. ( ! empty( $more_info_button_icon_classes ) ? ' ' . $more_info_button_icon_classes : '' )
						);
						$button_html = $show_button_link
							? '<a href="' . esc_url($button_link) . '" rel="bookmark" class="' . esc_attr( $button_classes ) . '"' . $button_link_target . $icon_data_attrs . '>' . $button_link_label . '</a>'
							: '<span class="' . esc_attr( $button_classes ) . ' disabled"' . $icon_data_attrs . '>' . $button_link_label . '</span>';

						// Website button icons (separate design element).
						$website_button_icon_desktop = null;
						$website_button_icon_tablet  = null;
						$website_button_icon_phone   = null;

						if ( isset( $attrs['WebsiteButton']['decoration']['button'] ) ) {
							$website_decoration = $attrs['WebsiteButton']['decoration']['button'];

							if ( isset( $website_decoration['desktop']['value']['icon']['enable'] )
								&& 'on' === $website_decoration['desktop']['value']['icon']['enable']
								&& isset( $website_decoration['desktop']['value']['icon']['settings'] ) ) {
								$website_button_icon_desktop = Utils::process_font_icon( $website_decoration['desktop']['value']['icon']['settings'] );
							}

							if ( isset( $website_decoration['tablet']['value']['icon']['enable'] )
								&& 'on' === $website_decoration['tablet']['value']['icon']['enable']
								&& isset( $website_decoration['tablet']['value']['icon']['settings'] ) ) {
								$website_button_icon_tablet = Utils::process_font_icon( $website_decoration['tablet']['value']['icon']['settings'] );
							}

							if ( isset( $website_decoration['phone']['value']['icon']['enable'] )
								&& 'on' === $website_decoration['phone']['value']['icon']['enable']
								&& isset( $website_decoration['phone']['value']['icon']['settings'] ) ) {
								$website_button_icon_phone = Utils::process_font_icon( $website_decoration['phone']['value']['icon']['settings'] );
							}
						}

						$website_icon_data_attrs = '';
						if ( ! empty( $website_button_icon_desktop ) ) {
							$website_icon_data_attrs .= ' data-icon="' . esc_attr( $website_button_icon_desktop ) . '"';
						}
						if ( ! empty( $website_button_icon_tablet ) ) {
							$website_icon_data_attrs .= ' data-icon-tablet="' . esc_attr( $website_button_icon_tablet ) . '"';
						}
						if ( ! empty( $website_button_icon_phone ) ) {
							$website_icon_data_attrs .= ' data-icon-phone="' . esc_attr( $website_button_icon_phone ) . '"';
						}

						$website_button_align_bottom_class = ( 'on' === $website_button_align_desktop ) ? 'button-align-bottom' : '';

						$website_button_icon_classes = decm_event_display_get_button_icon_classes(
							$attrs['WebsiteButton']['decoration']['button'] ?? array(),
							'more_info'
						);

						$website_button_inner_html = decm_event_display_build_website_button_html(
							$event,
							$show_website_button,
							$website_button_text,
							$website_link_target,
							$website_button_make_fullwidth,
							$website_icon_data_attrs,
							$website_button_icon_classes
						);
						$event_buttons_html = decm_event_display_render_event_buttons_group(
							$show_more_info,
							$button_html,
							$button_align_desktop,
							$button_align_tablet,
							$button_align_phone,
							$button_align_bottom_class,
							$button_make_fullwidth,
							$website_button_inner_html,
							$website_button_align_desktop,
							$website_button_align_tablet,
							$website_button_align_phone,
							$website_button_align_bottom_class,
							$website_button_make_fullwidth
						);
						$has_event_buttons    = ! empty( $event_buttons_html );
						?>
						<?php
						if ($layout == 'cover' && !empty($event['image'] && $show_feature_image == 'on')) {
							// Extract src from image string (assuming $event['image'] is an <img ...>)
							if (preg_match('/src="([^"]+)"/', $event['image'], $m)) {
								echo ' data-bg="' . esc_url($m[1]) . '"';
							}
						}
						?>>
						<?php
		if ( $layout == 'cover' && $cover_feature_image_overlay_on ) {
			echo '<div class="cover_overlayop"></div>';
		}

		if ($layout == 'cover' && $show_feature_image == 'on') {
			$cover_img_html = $event['image'];
			// Only output if there's an actual img with src (prevents empty tribe-events-event-image div)
			$cover_has_src = !empty($cover_img_html) && preg_match('/src=["\']([^"\']+)["\']/', $cover_img_html);
			if ( $cover_has_src ) {
				echo wp_kses_post($cover_img_html);
			}
		}
						?>
						<?php
						$main_layout_style = '';
						if ( 'cover' === $layout ) {
							$main_layout_style = ' style="position: relative; z-index: 3;"';
						} elseif ( 'list' === $layout ) {
							$list_include_image   = ! in_array( (string) $show_feature_image, array( 'off', 'false', '0' ), true );
							$list_include_callout = ( 'on' === $show_callout_box );
							$list_grid_columns    = decm_event_display_build_list_layout_grid_columns(
								$layout_type,
								decm_event_display_resolve_list_layout_column_widths( $layout_type, $attrs, $layout_breakpoint ),
								$list_include_image,
								$list_include_callout
							);
							$main_layout_style = ' style="grid-template-columns: ' . esc_attr( $list_grid_columns ) . ';"';
						}
						?>
						<div class="main-layout-container"<?php echo wp_kses( $main_layout_style, array( 'style' => array() ) ); ?>>
							<?php
							// Get link and target just like for the title
							$link_url = !empty($event['event_url']) ? $event['event_url'] : '#';
							$link_target = '';
							$show_link = true;

							// Main logic (matches title logic)
							if ($single_event_link === 'disable_link') {
								$show_link = (empty($disable_entire_event_link) || $disable_entire_event_link !== 'on'); // set your disable logic here if needed
							} elseif ($single_event_link === 'custom_link_replace') {
								$link_url = !empty($custom_event_link) ? $custom_event_link : $link_url;
								if (!empty($custome_single_event_link) && $custome_single_event_link === 'new_tab') {
									$link_target = ' target="_blank" rel="noopener noreferrer"';
								}
							} elseif ($single_event_link === 'redirect_website_link') {
								$link_url = !empty($event['event_website']) ? $event['event_website'] : $link_url;
								if (!empty($custome_single_event_link) && $custome_single_event_link === 'new_tab') {
									$link_target = ' target="_blank" rel="noopener noreferrer"';
								}
							}

							// Output link only if enabled
							if (!empty($entire_event_clickable) && $entire_event_clickable === 'on' && $show_link) :
							?>
								<a class="ecs_event_clickable"
									href="<?php echo esc_url($link_url); ?>"
									rel="bookmark" <?php echo wp_kses($link_target, ['target' => [], 'rel' => []]); ?> style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 5;"></a>
							<?php endif; ?>


							<?php
							$show_separate_callout = ( 'on' === $show_callout_box ) && (
								in_array(
									$layout_type,
									array(
										'callout_image_detail',
										'callout_image_detail_button',
										'callout_detail_image',
										'callout_detail_image_button',
									),
									true
								) || ( 'list' === $layout && ! $feature_image_on && $callout_on_image )
							);
							// Callout Column (when separate, or callout-on-image with featured image off in list)
							if ( $show_separate_callout ) : ?>
								<div class="callout-column seprate_col">
									<div class="<?php echo esc_attr($show_callout_box_class . ' ' . $classClout); ?>">
										<?php if ($show_callout_box_date === 'on' && $show_callout_box_date_range === 'off') { ?>
											<div class="event-day <?php echo esc_attr($show_callout_box__date_class); ?>">
												<?php echo esc_html($date_format ? tribe_get_start_date($event['ID'], null, $date_format) : tribe_get_start_date($event['ID'], null, 'd')); ?>
											</div>
										<?php } elseif ($show_callout_box_date === 'on' && $show_callout_box_date_range === 'on') { ?>
											<div class="event-day <?php echo esc_attr($show_callout_box__date_class); ?>">
												<?php if ($is_all_day) { ?>
													<?php echo esc_html($date_format ? tribe_get_start_date($event['ID'], null, $date_format) : tribe_get_start_date($event['ID'], null, 'd')); ?>
												<?php } else { ?>
													<?php if (!$is_same_date) { ?>
														<?php echo $date_format ?
														esc_html(tribe_get_start_date($event['ID'], null, $date_format) . ' - ' . tribe_get_end_date($event['ID'], null, $date_format)) :
														esc_html(tribe_get_start_date($event['ID'], null, 'd') . ' - ' . tribe_get_end_date($event['ID'], null, 'd')); ?>
													<?php } else { ?>
														<?php echo esc_html($date_format ? tribe_get_start_date($event['ID'], null, $date_format) : tribe_get_start_date($event['ID'], null, 'd')); ?>
													<?php } ?>
												<?php } ?>
											</div>
										<?php } ?>

										<?php if ($show_callout_box_month === 'on' && $show_callout_month_range === 'off') { ?>
											<div class="event-month <?php echo esc_attr( $show_callout_box_month_class ?? '' ); ?>">
												<?php echo esc_html($show_callout_month_format ?
													tribe_get_start_date($event['ID'], null, $show_callout_month_format) :
													tribe_get_start_date($event['ID'], null, 'F')); ?>
											</div>
										<?php } elseif ($show_callout_box_month === 'on' && $show_callout_month_range === 'on') { ?>
											<div class="event-month <?php echo esc_attr( $show_callout_box_month_class ?? '' ); ?>">
												<?php echo esc_html($month_range_value); ?>
											</div>
										<?php } ?>

										<?php if ($callout_day_of_the_week === 'on' && $show_callout_day_of_week_range === 'off') { ?>
											<div class="event-day-of-week">
												<?php echo esc_html($callout_week_format ?
													tribe_get_start_date($event['ID'], null, $callout_week_format) :
													tribe_get_start_date($event['ID'], null, 'D')); ?>
											</div>
										<?php } elseif ($callout_day_of_the_week === 'on' && $show_callout_day_of_week_range === 'on') { ?>
											<div class="event-day-of-week">
												<?php echo esc_html($week_range_value); ?>
											</div>
										<?php } ?>

										<?php if ($show_callout_box_year === 'on' && $show_callout_year_range === 'off') { ?>
											<div class="event-year">
												<?php echo esc_html($callout_year_format ?
													tribe_get_start_date($event['ID'], null, $callout_year_format) :
													tribe_get_start_date($event['ID'], null, 'Y')); ?>
											</div>
										<?php } elseif ($show_callout_box_year === 'on' && $show_callout_year_range === 'on') { ?>
											<div class="event-year">
												<?php echo esc_html($year_range_value); ?>
											</div>
										<?php } ?>

										<?php if ($show_callout_box_starttime === 'on' && ! $is_all_day) { ?>
											<?php if ($show_callout_time_range === 'off') { ?>
												<div class="event-time">
													<?php echo esc_html($callout_time_format ?
														convertTimeFormat($start_time, $callout_time_format) :
														convertTimeFormat($start_time, 'g:i a')); ?>
												</div>
											<?php } else { ?>
												<div class="event-time">
													<?php if (!($is_same_date && $is_same_time)) { ?>
														<?php echo esc_html($callout_time_format ?
															convertTimeFormat($start_time, $callout_time_format) . ' - ' . convertTimeFormat($end_time, $callout_time_format) :
															convertTimeFormat($start_time, 'g:i a') . ' - ' . convertTimeFormat($end_time, 'g:i a')); ?>
													<?php } else { ?>
														<?php echo esc_html($callout_time_format ?
															convertTimeFormat($start_time, $callout_time_format) :
															convertTimeFormat($start_time, 'g:i a')); ?>
													<?php } ?>
												</div>
											<?php } ?>
										<?php } ?>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( 'list' !== $layout || $feature_image_on ) : ?>
							<!-- Image Column -->
							<div class="image-column <?php
														echo (strpos($layout_type, 'calloutOnImage') !== false) ? 'with-callout-overlay' : 'image-only';
														?>">
								<?php
								// Check if image has src attribute for grid and list layouts only
								$has_image_src = !empty($event['image']) && preg_match('/src=["\']([^"\']+)["\']/', $event['image']);
								$is_grid_or_list = $layout === 'grid' || $layout === 'list';
								$has_image = !empty($event['image']) && $show_feature_image == 'on' && ($is_grid_or_list ? $has_image_src : true);
								// Cover image is a sibling of .main-layout-container; do not add image-align
								// or grid overlay CSS (top:0/left:0) will pin the callout to the card edge.
								$image_align_class = ( $has_image && 'cover' !== $layout ) ? 'image-align ' : '';
								?>
								<div class="<?php echo esc_attr($image_align_class); ?>img-width decm-show-image-left imge_callout">
									<!-- <a class="dec-image-overlay-url" href="#" target="_self"> -->
									<?php
									// ===================
									// Event Image Link Logic
									// ===================

									// Skip ALL image output if layout is 'cover'
									if ($layout !== 'cover') {

										$show_image_link = true;
										$image_link_url = !empty($event['event_url']) ? $event['event_url'] : '#';
										$image_link_target = '';
										$image_link_label = !empty($event['title']) ? esc_html( decm_event_display_decode_detail_text( $event['title'] ) ) : '';
										// Only use image when event has actual img src - prevents empty tribe-events-event-image div
										$image_html1 = $has_image ? $event['image'] : '';

							if ( !empty($image_html1) ) {
								// Debug output removed
								// Only add overlay when enabled
								if ( $feature_image_overlay_on ) {
									$icon_html = '';
									$icon_value = $feature_image_overlay_icon;
									if ( ! empty( $feature_image_overlay_icon ) ) {
										// Prefer shared normalizer (repairs mangled u0026#x… unicode).
										if ( function_exists( 'decm_process_additional_field_icon_char' ) ) {
											$icon_html = (string) decm_process_additional_field_icon_char( $feature_image_overlay_icon );
										}
										if ( '' === $icon_html ) {
											// Icon picker may arrive as array or JSON string.
											if ( is_string( $icon_value ) ) {
												$decoded = json_decode( $icon_value, true );
												if ( is_array( $decoded ) ) {
													$icon_value = $decoded;
												}
											}
											if ( is_array( $icon_value ) && ! empty( $icon_value['unicode'] ) && is_string( $icon_value['unicode'] ) && function_exists( 'decm_normalize_icon_unicode_string' ) ) {
												$icon_value['unicode'] = decm_normalize_icon_unicode_string( $icon_value['unicode'] );
											}
											$icon_html = (string) ( Utils::process_font_icon( $icon_value ) ?: '' );
											if ( '' === $icon_html && is_array( $icon_value ) ) {
												$raw_unicode = isset( $icon_value['unicode'] ) ? (string) $icon_value['unicode'] : '';
												if ( function_exists( 'decm_normalize_icon_unicode_string' ) ) {
													$raw_unicode = decm_normalize_icon_unicode_string( $raw_unicode );
												}
												if ( '' !== $raw_unicode ) {
													if ( preg_match( '/^u?e[0-9a-f]{3,4}$/i', $raw_unicode ) ) {
														$hex       = ltrim( strtolower( $raw_unicode ), 'u' );
														$raw_unicode = '&#x' . $hex . ';';
													}
													$icon_html = html_entity_decode( $raw_unicode, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
												}
											}
										}
									}

									$icon_font   = 'ETmodules';
									$icon_weight = '400';
									$icon_for_font = is_array( $icon_value ) ? $icon_value : ( is_array( $feature_image_overlay_icon ) ? $feature_image_overlay_icon : null );
									if ( ! is_array( $icon_for_font ) && is_string( $feature_image_overlay_icon ) ) {
										$maybe = json_decode( $feature_image_overlay_icon, true );
										if ( is_array( $maybe ) ) {
											$icon_for_font = $maybe;
										}
									}
									if ( is_array( $icon_for_font ) && function_exists( 'decm_get_icon_font_style' ) ) {
										$font_style  = decm_get_icon_font_style( $icon_for_font );
										$icon_font   = $font_style['family'];
										$icon_weight = $font_style['weight'];
									} elseif ( is_array( $icon_for_font ) && function_exists( 'decm_icon_is_font_awesome' ) && decm_icon_is_font_awesome( $icon_for_font ) ) {
										$icon_font = 'FontAwesome';
									} elseif ( is_array( $icon_for_font ) && ! empty( $icon_for_font['type'] ) && 'fa' === $icon_for_font['type'] ) {
										$icon_font = 'FontAwesome';
									} elseif ( is_array( $icon_for_font ) && ! empty( $icon_for_font['fontFamily'] ) ) {
										$icon_font = (string) $icon_for_font['fontFamily'];
									}
									if ( is_array( $icon_for_font ) && isset( $icon_for_font['weight'] ) && is_numeric( $icon_for_font['weight'] ) ) {
										$parsed_weight = (string) absint( $icon_for_font['weight'] );
										if ( in_array( $parsed_weight, array( '400', '900' ), true ) ) {
											$icon_weight = $parsed_weight;
										}
									}

									// Use CSS classes instead of inline styles for better global color support
									$overlay_classes = 'overlayop event-overlay-background';
									$icon_classes    = 'event-overlay-icon decm-feature-image-overlay-icon';
									$overlay_inner   = '<div class="' . esc_attr( $overlay_classes ) . '"><span class="' . esc_attr( $icon_classes ) . '" style="font-family:' . esc_attr( $icon_font ) . ';font-weight:' . esc_attr( $icon_weight ) . ';">' . esc_html( $icon_html ) . '</span></div>';
									// Inject into TEC wrapper when present; otherwise wrap bare <img>.
									if ( false !== strpos( $image_html1, 'tribe-events-event-image' ) ) {
										$image_html1 = str_replace(
											'<div class="tribe-events-event-image">',
											'<div class="tribe-events-event-image">' . $overlay_inner,
											$image_html1
										);
									} else {
										$image_html1 = '<div class="tribe-events-event-image">' . $overlay_inner . $image_html1 . '</div>';
									}
								}
							}

										$image_html = $image_html1;
										// Set link/disable logic
										if ($single_event_link === 'disable_link') {
											// Only show link if disable_image_link is not 'off'
											if (!empty($disable_image_link) && $disable_image_link !== 'off') {
												$show_image_link = false;
											}
										} elseif ($single_event_link === 'custom_link_replace') {
											// Use custom URL, and target if set
											$image_link_url = !empty($custom_event_link) ? $custom_event_link : $image_link_url;
											if (!empty($custome_single_event_link) && $custome_single_event_link === 'new_tab') {
												$image_link_target = ' target="_blank" rel="noopener noreferrer"';
											}
										} elseif ($single_event_link === 'redirect_website_link') {
											// Use website URL, and target if set
											if (!empty($event['event_website'])) {
												$image_link_url = $event['event_website'];
											}
											if (!empty($custome_single_event_link) && $custome_single_event_link === 'new_tab') {
												$image_link_target = ' target="_blank" rel="noopener noreferrer"';
											}
										} else {
											// Default: event URL, no extra target
											$image_link_url = !empty($event['event_url']) ? esc_url($event['event_url']) : '#';
										}

										// Output image (as link or just image)
										if (!empty($image_html)) {
											if ($show_image_link) {
												// Linked image — include dec-image-overlay-url (D4/AJAX/VB class) for Image Box Shadow.
												$view_image_label = $image_link_label
													? sprintf(
														/* translators: %s: event title */
														__( 'View event: %s', 'decm-divi-event-calendar-module' ),
														$image_link_label
													)
													: __( 'View event', 'decm-divi-event-calendar-module' );
												echo '<a href="' . esc_url($image_link_url) . '" class="event__image-link dec-image-overlay-url" aria-label="' . esc_attr( $view_image_label ) . '" ' . wp_kses($image_link_target, ['target' => [], 'rel' => []]) . '>' . wp_kses_post($image_html) . '</a>';
											} else {
												// Just image, no link — wrap so Image Box Shadow still has a target.
												echo '<div class="dec-image-overlay-url dec-image-overlay-url--nolink">' . wp_kses_post($image_html) . '</div>';
											} 
										}
									}
									?>



									<?php if ( 'on' === $show_callout_box && in_array($layout_type, ['calloutOnImage_Datail', 'calloutOnImage_Datail_button'], true) ) : ?>
										<div class="<?php echo esc_attr($show_callout_box_class . ' ' . $classClout); ?>">
											<?php /* Same callout content as above */ ?>
											<?php if ($show_callout_box_date === 'on' && $show_callout_box_date_range === 'off') { ?>
												<div class="event-day <?php echo esc_attr($show_callout_box__date_class); ?>">
													<?php echo esc_html($date_format ? tribe_get_start_date($event['ID'], null, $date_format) : tribe_get_start_date($event['ID'], null, 'd')); ?>
												</div>
											<?php } elseif ($show_callout_box_date === 'on' && $show_callout_box_date_range === 'on') { ?>
												<div class="event-day <?php echo esc_attr($show_callout_box__date_class); ?>">
													<?php if ($is_all_day) { ?>
														<?php echo esc_html($date_format ? tribe_get_start_date($event['ID'], null, $date_format) : tribe_get_start_date($event['ID'], null, 'd')); ?>
													<?php } else { ?>
														<?php if (!$is_same_date) { ?>
															<?php echo $date_format ?
														esc_html(tribe_get_start_date($event['ID'], null, $date_format) . ' - ' . tribe_get_end_date($event['ID'], null, $date_format)) :
														esc_html(tribe_get_start_date($event['ID'], null, 'd') . ' - ' . tribe_get_end_date($event['ID'], null, 'd')); ?>
														<?php } else { ?>
															<?php echo esc_html($date_format ? tribe_get_start_date($event['ID'], null, $date_format) : tribe_get_start_date($event['ID'], null, 'd')); ?>
														<?php } ?>
													<?php } ?>
												</div>
											<?php } ?>

											<?php if ($show_callout_box_month === 'on' && $show_callout_month_range === 'off') { ?>
												<div class="event-month">
													<?php echo esc_html($show_callout_month_format ?
														tribe_get_start_date($event['ID'], null, $show_callout_month_format) :
														tribe_get_start_date($event['ID'], null, 'F')); ?>
												</div>
											<?php } elseif ($show_callout_box_month === 'on' && $show_callout_month_range === 'on') { ?>
												<div class="event-month">
													<?php echo esc_html($month_range_value); ?>
												</div>
											<?php } ?>

											<?php if ($callout_day_of_the_week === 'on' && $show_callout_day_of_week_range === 'off') { ?>
												<div class="event-day-of-week">
													<?php echo esc_html($callout_week_format ?
														tribe_get_start_date($event['ID'], null, $callout_week_format) :
														tribe_get_start_date($event['ID'], null, 'D')); ?>
												</div>
											<?php } elseif ($callout_day_of_the_week === 'on' && $show_callout_day_of_week_range === 'on') { ?>
												<div class="event-day-of-week">
													<?php echo esc_html($week_range_value); ?>
												</div>
											<?php } ?>

											<?php if ($show_callout_box_year === 'on' && $show_callout_year_range === 'off') { ?>
												<div class="event-year">
													<?php echo esc_html($callout_year_format ?
														tribe_get_start_date($event['ID'], null, $callout_year_format) :
														tribe_get_start_date($event['ID'], null, 'Y')); ?>
												</div>
											<?php } elseif ($show_callout_box_year === 'on' && $show_callout_year_range === 'on') { ?>
												<div class="event-year">
													<?php echo esc_html($year_range_value); ?>
												</div>
											<?php } ?>

											<?php if ($show_callout_box_starttime === 'on' && !$is_all_day) { ?>
												<?php if ($show_callout_time_range === 'off') { ?>
													<div class="event-time">
														<?php if (empty($start_time) && empty($end_time)) { ?>
															<?php echo esc_html($all_day_text); ?>
														<?php } else { ?>
															<?php echo esc_html($callout_time_format ?
																convertTimeFormat($start_time, $callout_time_format) :
																convertTimeFormat($start_time, 'g:i a')); ?>
														<?php } ?>
													</div>
												<?php } else { ?>
													<div class="event-time">
														<?php if (empty($start_time) && empty($end_time)) { ?>
															<?php echo esc_html($all_day_text); ?>
														<?php } else { ?>
															<?php if (!($is_same_date && $is_same_time)) { ?>
																<?php echo esc_html($callout_time_format ?
																	convertTimeFormat($start_time, $callout_time_format) . ' - ' . convertTimeFormat($end_time, $callout_time_format) :
																	convertTimeFormat($start_time, 'g:i a') . ' - ' . convertTimeFormat($end_time, 'g:i a')); ?>
															<?php } else { ?>
																<?php echo esc_html($callout_time_format ?
																	convertTimeFormat($start_time, $callout_time_format) :
																	convertTimeFormat($start_time, 'g:i a')); ?>
															<?php } ?>
														<?php } ?>
													</div>
												<?php } ?>
											<?php } ?>
										</div>
									<?php elseif ( 'on' === $show_callout_box ) : ?>
										<?php if ($layout === 'cover') : ?>
											<div class="<?php echo esc_attr($show_callout_box_class . ' ' . $classClout); ?>">
										<?php elseif ($layout === 'grid') : ?>
											<div class="callout-column">
												<div class="<?php echo esc_attr($show_callout_box_class . ' ' . $classClout); ?>">
										<?php endif; ?>
										<?php if ($layout === 'grid' || $layout === 'cover') : ?>
													<?php if ($show_callout_box_date === 'on' && $show_callout_box_date_range === 'off') { ?>
														<div class="event-day <?php echo esc_attr($show_callout_box__date_class); ?>">
															<?php echo esc_html($date_format ? tribe_get_start_date($event['ID'], null, $date_format) : tribe_get_start_date($event['ID'], null, 'd')); ?>
														</div>
													<?php } elseif ($show_callout_box_date === 'on' && $show_callout_box_date_range === 'on') { ?>
														<div class="event-day <?php echo esc_attr($show_callout_box__date_class); ?>">
															<?php if ($is_all_day) { ?>
																<?php echo esc_html($date_format ? tribe_get_start_date($event['ID'], null, $date_format) : tribe_get_start_date($event['ID'], null, 'd')); ?>
															<?php } else { ?>
																<?php if (!$is_same_date) { ?>
																	<?php echo $date_format ?
														esc_html(tribe_get_start_date($event['ID'], null, $date_format) . ' - ' . tribe_get_end_date($event['ID'], null, $date_format)) :
														esc_html(tribe_get_start_date($event['ID'], null, 'd') . ' - ' . tribe_get_end_date($event['ID'], null, 'd')); ?>
																<?php } else { ?>
																	<?php echo esc_html($date_format ? tribe_get_start_date($event['ID'], null, $date_format) : tribe_get_start_date($event['ID'], null, 'd')); ?>
																<?php } ?>
															<?php } ?>
														</div>
													<?php } ?>

													<?php if ($show_callout_box_month === 'on' && $show_callout_month_range === 'off') { ?>
														<div class="event-month">
															<?php echo esc_html($show_callout_month_format ?
																tribe_get_start_date($event['ID'], null, $show_callout_month_format) :
																tribe_get_start_date($event['ID'], null, 'F')); ?>
														</div>
													<?php } elseif ($show_callout_box_month === 'on' && $show_callout_month_range === 'on') { ?>
														<div class="event-month">
															<?php echo esc_html($month_range_value); ?>
														</div>
													<?php } ?>

													<?php if ($callout_day_of_the_week === 'on' && $show_callout_day_of_week_range === 'off') { ?>
														<div class="event-day-of-week">
															<?php echo esc_html($callout_week_format ?
																tribe_get_start_date($event['ID'], null, $callout_week_format) :
																tribe_get_start_date($event['ID'], null, 'D')); ?>
														</div>
													<?php } elseif ($callout_day_of_the_week === 'on' && $show_callout_day_of_week_range === 'on') { ?>
														<div class="event-day-of-week">
															<?php echo esc_html($week_range_value); ?>
														</div>
													<?php } ?>

													<?php if ($show_callout_box_year === 'on' && $show_callout_year_range === 'off') { ?>
														<div class="event-year">
															<?php echo esc_html($callout_year_format ?
																tribe_get_start_date($event['ID'], null, $callout_year_format) :
																tribe_get_start_date($event['ID'], null, 'Y')); ?>
														</div>
													<?php } elseif ($show_callout_box_year === 'on' && $show_callout_year_range === 'on') { ?>
														<div class="event-year">
															<?php echo esc_html($year_range_value); ?>
														</div>
													<?php } ?>

													<?php if ($show_callout_box_starttime === 'on' && !$is_all_day) { ?>
														<?php if ($show_callout_time_range === 'off') { ?>
															<div class="event-time">
																<?php if (empty($start_time) && empty($end_time)) { ?>
																	<?php echo esc_html($all_day_text); ?>
																<?php } else { ?>
																	<?php echo esc_html($callout_time_format ?
																		convertTimeFormat($start_time, $callout_time_format) :
																		convertTimeFormat($start_time, 'g:i a')); ?>
																<?php } ?>
															</div>
														<?php } else { ?>
															<div class="event-time">
																<?php if (empty($start_time) && empty($end_time)) { ?>
																	<?php echo esc_html($all_day_text); ?>
																<?php } else { ?>
																	<?php if (!($is_same_date && $is_same_time)) { ?>
																		<?php echo esc_html($callout_time_format ?
																			convertTimeFormat($start_time, $callout_time_format) . ' - ' . convertTimeFormat($end_time, $callout_time_format) :
																			convertTimeFormat($start_time, 'g:i a') . ' - ' . convertTimeFormat($end_time, 'g:i a')); ?>
																	<?php } else { ?>
																		<?php echo esc_html($callout_time_format ?
																			convertTimeFormat($start_time, $callout_time_format) :
																			convertTimeFormat($start_time, 'g:i a')); ?>
																	<?php } ?>
																<?php } ?>
															</div>
														<?php } ?>
													<?php } ?>
												<?php if ($layout === 'cover') : ?>
												</div>
												<?php elseif ($layout === 'grid') : ?>
												</div>
											</div>
												<?php endif; ?>
										<?php endif; ?>
									<?php endif; ?>
									<!-- </a> -->
								</div>
							</div>
							<?php endif; ?>

							<!-- Details Column -->
							<div class="details-column <?php
														echo (strpos($layout_type, '_button') !== false) ? 'with-button' : '';
														echo ( 'list' !== $layout && $button_align_desktop === 'on' ) ? ' button-align-enabled' : '';
														?>">
								<div class="decm-show-detail-center <?php echo ( 'list' !== $layout && $button_align_desktop === 'on' ) ? 'button-align-enabled' : ''; ?>">
									<?php if ($show_title === 'on') : ?>
										<div class="event__title_box">
											<?php
											// Determine what link (if any) should be used for the event title
											$show_title_link = true;
											$event_title_link = !empty($event['event_url']) ? $event['event_url'] : '#'; // Default to event page
											$event_title_link_target = '';
											$event_title_link_text = esc_html( decm_event_display_decode_detail_text( $event['title'] ) );

											if ($single_event_link === 'disable_link') {
												// Only show link if disable_title_link is OFF (false, 'off', or similar means NO link)
												if (!empty($disable_title_link) && $disable_title_link !== 'off') {
													$show_title_link = false;
												}
											} elseif ($single_event_link === 'custom_link_replace') {
												// Use the custom link/text if provided
												$event_title_link = !empty($custom_event_link) ? $custom_event_link : $event_title_link;
												if (!empty($custome_single_event_link) && $custome_single_event_link === 'new_tab') {
													$event_title_link_target = ' target="_blank" rel="noopener noreferrer"';
												}
												// Optional: you could let the user set a custom label for the link, but if not, use the title.
												$event_title_link_text = !empty($custom_event_link_label) ? esc_html($custom_event_link_label) : esc_html( decm_event_display_decode_detail_text( $event['title'] ) );
											} elseif ($single_event_link === 'redirect_website_link') {
												// Link goes to event website, if available
												if (!empty($event['event_website'])) {
													$event_title_link = esc_url($event['event_website']);
												}
												// Optional: Use a custom target logic if you want
												if (!empty($custome_single_event_link) && $custome_single_event_link === 'new_tab') {
													$event_title_link_target = ' target="_blank" rel="noopener noreferrer"';
												}
											} else {
												// Default link to event
												$event_title_link = !empty($event['event_url']) ? esc_url($event['event_url']) : '#';
												// No target by default
											}

											// Now render the output.
											?>
											<?php if ($show_title_link): ?>
												<<?php echo esc_attr($post_heading_level); ?> class="event__title">
													<a href="<?php echo esc_url($event_title_link); ?>" <?php echo wp_kses($event_title_link_target, ['target' => [], 'rel' => []]); ?>>
														<?php echo esc_html($event_title_link_text); ?>
													</a>
												</<?php echo esc_attr($post_heading_level); ?>>
											<?php else: ?>
												<<?php echo esc_attr($post_heading_level); ?> class="event__title">
													<?php echo esc_html($event_title_link_text); ?>
												</<?php echo esc_attr($post_heading_level); ?>>
											<?php endif; ?>
										</div>
									<?php endif; ?>

									<?php
									// When stack_event_d is off, wrap all inline details in a single container
									if ( $stack_event_d === 'off' ) : ?>
										<div class="event__details_inline">
									<?php endif; ?>
									
									<?php
									/* ===================== */
									/* Date Section */
									/* ===================== */
									$date_formatDetails = ($date_details_format != '') ? $date_details_format : 'F d, Y';
									$date_range_parts = decm_event_display_format_event_dates(
										$event['ID'],
										array(
											'shorten_multidate'     => $shorten_multidate,
											'start_date_format'     => $start_date_format,
											'date_details_format'   => $date_details_format,
											'show_end_date_details' => $show_end_date_details,
										)
									);
									$formattedDate_startDate_Details = $date_range_parts['start'];
									$formattedDate_endDate_Details   = $date_range_parts['end'];
									if ($show_date_details_any && !empty($formattedDate_startDate_Details)) :
										if ($stack_event_d === 'off') : ?>
											<span class="event__date_value">
												<?php if ($is_all_day) { ?>
													<?php
													$date_output = $is_same_date
														? esc_html($formattedDate_startDate_Details)
														: ($show_end_date_details === 'on' && !empty($formattedDate_endDate_Details)
															? esc_html($formattedDate_startDate_Details . ' - ' . esc_html($formattedDate_endDate_Details))
															: esc_html($formattedDate_startDate_Details));
													echo esc_html($date_output);
													?>
												<?php } else { ?>
													<?php
													$date_output = ($show_end_date_details === 'on' && !empty($formattedDate_endDate_Details) && !$is_same_date)
														? esc_html($formattedDate_startDate_Details . ' - ' . esc_html($formattedDate_endDate_Details))
														: esc_html($formattedDate_startDate_Details);
													echo esc_html($date_output);
													?>
												<?php } ?>
											</span>
										<?php else : ?>
											<div class="event__date <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'eventDate-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__date_label ecs-detail-label">
															<?php
															echo esc_html(!empty($date_detail_label) ? $date_detail_label : __('Date', 'decm-divi-event-calendar-module')) .
																($show_colon_label === 'on' ? ':' : '');
															?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__date_value">
													<?php if ($is_all_day) { ?>
														<?php
														$date_output = $is_same_date
															? esc_html($formattedDate_startDate_Details)
															: ($show_end_date_details === 'on' && !empty($formattedDate_endDate_Details)
																? esc_html($formattedDate_startDate_Details . ' - ' . esc_html($formattedDate_endDate_Details))
																: esc_html($formattedDate_startDate_Details));
														echo esc_html($date_output);
														?>
													<?php } else { ?>
														<?php
														$date_output = ($show_end_date_details === 'on' && !empty($formattedDate_endDate_Details) && !$is_same_date)
															? esc_html($formattedDate_startDate_Details . ' - ' . esc_html($formattedDate_endDate_Details))
															: esc_html($formattedDate_startDate_Details);
														echo esc_html($date_output);
														?>
													<?php } ?>
												</span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* Time Section */
									/* ===================== */
									// $details_time_label is already translated above

									$formattedDate_startTimeDetails = convertTimeFormat($start_time, $details_time_format);
									$formattedDate_endTimeDetails = convertTimeFormat($end_time, $details_time_format);
									// Show time details if enabled AND (has time OR is all-day event)
									if ($show_time_details_any && (!empty($formattedDate_startTimeDetails) || $is_all_day)) :
										if ($stack_event_d === 'off') : ?>
											<span class="event__time_value">
												<?php
												if ($is_all_day || (empty($start_time) && empty($end_time))) {
													echo esc_html($all_day_text);
												} else {
													if ($show_end_time_details === 'on' && !empty($formattedDate_endTimeDetails) && !($is_same_date && $is_same_time)) {
														echo ($show_preposition_dividr === 'on' ? ' @ ' : '') . esc_html($formattedDate_startTimeDetails) . ' - ' . ($show_preposition_dividr === 'on' ? ' @ ' : '') . esc_html($formattedDate_endTimeDetails);
													} else {
														echo ($show_preposition_dividr === 'on' ? ' @ ' : '') . esc_html($formattedDate_startTimeDetails);
													}
													// Add timezone display
													if ($show_timezone === 'on' && !empty($event['timeZone'])) {
														echo ' ' . esc_html($event['timeZone']);
													}
												}
												?>
											</span>
										<?php else : ?>
											<div class="event__time <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'event-time-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__time_label  ecs-detail-label">
															<?php echo esc_html($details_time_label) .
																($show_colon_label === 'on' ? ':' : '');

															?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__time_value ">
													<?php
													if ($is_all_day || (empty($start_time) && empty($end_time))) {
														echo esc_html($all_day_text);
													} else {
														if ($show_end_time_details === 'on' && !empty($formattedDate_endTimeDetails) && !($is_same_date && $is_same_time)) {
															echo ($show_preposition_dividr === 'on' ? ' @ ' : '') . esc_html($formattedDate_startTimeDetails) . ' - ' . ($show_preposition_dividr === 'on' ? ' @ ' : '') . esc_html($formattedDate_endTimeDetails);
														} else {
															echo ($show_preposition_dividr === 'on' ? ' @ ' : '') . esc_html($formattedDate_startTimeDetails);
														}
														// Add timezone display
														if ($show_timezone === 'on' && !empty($event['timeZone'])) {
															echo ' ' . esc_html($event['timeZone']);
														}
													}
													?>
												</span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* Venue Section */
									/* ===================== */
									if ($show_venue_details_any && !empty($event['venues'])) :
										$venue_names = [];
										$venue_links = [];

										foreach ($event['venues'] as $venue) {
											$venue_names[] = esc_html( decm_event_display_decode_detail_text( $venue['name'] ) );

											if (!empty($enable_venue_link) && $enable_venue_link === 'on' && !empty($venue['url'])) {
												$target = (!empty($venue_link_target) && $venue_link_target === 'new_tab') ? ' target="_blank" rel="noopener noreferrer"' : '';
												$venue_links[] = '<a href="' . esc_url($venue['url']) . '"' . $target . '>' . esc_html( decm_event_display_decode_detail_text( $venue['name'] ) ) . '</a>';
											} else {
												$venue_links[] = esc_html( decm_event_display_decode_detail_text( $venue['name'] ) );
											}
										}

										$venue_content = '<em>' . ($show_preposition_dividr === 'on' ? ' at ' : '') . '</em>' . implode(', ', $venue_links);
										$plain_venue_content = '<em>' . ($show_preposition_dividr === 'on' ? ' at ' : '') . '</em>' . implode(', ', $venue_names);

										if ($stack_event_d === 'off') : ?>
											<span class="event__venue_value">
												<?php echo wp_kses_post($venue_content); ?>
											</span>
										<?php else : ?>
											<div class="event__venue <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__venue_label ecs-detail-label">
															<?php echo esc_html($venue_detail_label) .
																($show_colon_label === 'on' ? ':' : ''); ?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__venue_value">
													<?php echo wp_kses_post($venue_content); ?>
												</span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* location Section */
									/* ===================== */

									if ($show_location_any) : ?>
										<?php if ($stack_event_d === 'off') : ?>
											<?php if (!empty($event['location'])) : ?>
												<span class="event__location_value">
													<?php if ($show_preposition_dividr === 'on') : ?>
														<em> in </em>
													<?php endif; ?>
													<?php echo esc_html( decm_event_display_decode_detail_text( $event['location'] ) ); ?>
												</span>
											<?php endif; ?>
										<?php else : ?>
											<?php if (!empty($event['location'])) : // Added wrapper condition 
											?>
												<?php
												$classes = ['event__location'];
												if ($stack_label_icon === 'on') {
													$classes[] = 'stacked';
												}
												$classes[] = $show_label_icon;
												$classString = implode(' ', $classes);
												?>
												<div class="<?php echo esc_attr($classString); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'event-location-decm-icon' : ''; ?>">
													<div class="label-icon-line">
														<?php if ($show_label_icon === 'label' || $show_label_icon === 'label_icon') : // Removed redundant condition 
														?>
															<span class="event__location_label ecs-detail-label">
																<?php echo esc_html($location_detail_label) .
																	($show_colon_label === 'on' ? ':' : ''); ?>

															</span>
														<?php endif; ?>
													</div>
													<span class="event__location_value">
														<?php if ($show_preposition_dividr === 'on') : ?>
															<em> at </em>
														<?php endif; ?>
														<?php echo esc_html( decm_event_display_decode_detail_text( $event['location'] ) ); ?>
													</span>
												</div>
											<?php endif; // End of wrapper condition 
											?>
										<?php endif; ?>
										<?php endif;

									/* ===================== */
									/* Organizer Section */
									/* ===================== */
									if ($show_organizer_details_any && !empty($event['organizers'])) :
										$organizer_names = [];
										$organizer_links = [];

										foreach ($event['organizers'] as $organizer) {
											$organizer_names[] = esc_html( decm_event_display_decode_detail_text( $organizer['name'] ) );

											if (!empty($enable_org_link) && $enable_org_link === 'on' && !empty($organizer['url'])) {
												$target = (!empty($org_link_target) && $org_link_target === 'new_tab') ? ' target="_blank"' : '';
												$organizer_links[] = '<a href="' . esc_url($organizer['url']) . '"' . $target . '>' . esc_html( decm_event_display_decode_detail_text( $organizer['name'] ) ) . '</a>';
											} else {
												$organizer_links[] = esc_html( decm_event_display_decode_detail_text( $organizer['name'] ) );
											}
										}

										$organizer_content = implode(', ', $organizer_links);
										$plain_organizer_content = implode(', ', $organizer_names);

										if ($stack_event_d === 'off') : ?>
											<span class="event__organizer_value">
												<?php echo wp_kses_post($organizer_content); ?>
											</span>
										<?php else : ?>
											<div class="event__organizer <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'event-organizer-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__organizer_label ecs-detail-label">
															<?php echo esc_html($organizer_detail_label) .
																($show_colon_label === 'on' ? ':' : ''); ?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__organizer_value">
													<?php echo wp_kses_post($organizer_content); ?>
												</span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* Instructor Section */
									/* ===================== */
									if ( $show_instructor_details_any && ! empty( $event['instructors'] ) ) :
										$instructor_names = array();
										$instructor_links = array();

										foreach ( $event['instructors'] as $instructor ) {
											$instructor_names[] = esc_html( decm_event_display_decode_detail_text( $instructor['name'] ) );

											if ( ! empty( $enable_org_link ) && $enable_org_link === 'on' && ! empty( $instructor['url'] ) ) {
												$target = ( ! empty( $org_link_target ) && $org_link_target === 'new_tab' ) ? ' target="_blank"' : '';
												$instructor_links[] = '<a href="' . esc_url( $instructor['url'] ) . '"' . $target . '>' . esc_html( decm_event_display_decode_detail_text( $instructor['name'] ) ) . '</a>';
											} else {
												$instructor_links[] = esc_html( decm_event_display_decode_detail_text( $instructor['name'] ) );
											}
										}

										$instructor_content = implode( ', ', $instructor_links );

										if ( $stack_event_d === 'off' ) : ?>
											<span class="event__instructor_value">
												<?php echo wp_kses_post( $instructor_content ); ?>
											</span>
										<?php else : ?>
											<div class="event__instructor <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr( $show_label_icon ); ?> <?php echo in_array( $show_label_icon, array( 'icon', 'label_icon' ), true ) ? 'event-instructor-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if ( in_array( $show_label_icon, array( 'label', 'label_icon' ), true ) ) : ?>
														<span class="event__instructor_label ecs-detail-label">
															<?php echo esc_html( $instructor_detail_label ) .
																( $show_colon_label === 'on' ? ':' : '' ); ?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__instructor_value">
													<?php echo wp_kses_post( $instructor_content ); ?>
												</span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* Category Section */
									/* ===================== */
									if ($show_cat_any && !empty($event['categories'])) :
										$category_links = [];
										$category_names = [];

										foreach ($event['categories'] as $category) {
											$category_names[] = $category['name'];
											if (!empty($enable_cat_link) && $enable_cat_link === 'on' && !empty($category['url'])) {
												$target = (!empty($category_link_target) && $category_link_target === 'new_tab') ? ' target="_blank"' : '';
												$category_links[] = '<a href="' . esc_url($category['url']) . '"' . $target . '>' . esc_html( decm_event_display_decode_detail_text( $category['name'] ) ) . '</a>';
											} else {
												$category_links[] = esc_html( decm_event_display_decode_detail_text( $category['name'] ) );
											}
										}

										$category_value = $hide_coma_cat === 'on' ? str_replace(',', ' ', implode(', ', $category_links)) : implode(', ', $category_links);
										$preposition = $show_preposition_dividr === 'on' ? ' | ' : '';

										if ($stack_event_d === 'off') : ?>
											<span class="event__category_value">
												<em><?php echo esc_html($preposition); ?></em>
												<?php echo wp_kses_post($category_value); ?>
											</span>
										<?php else : ?>
											<div class="event__category <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'categories-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__category_label ecs-detail-label">
															<?php echo esc_html($cat_label) .
																($show_colon_label === 'on' ? ':' : ''); ?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__category_value">
													<em><?php echo esc_html($preposition); ?></em>
													<?php echo wp_kses_post($category_value); ?>
												</span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* Tags Section */
									/* ===================== */
									if ($show_tags_any && !empty($event['tags'])) :
										$tag_links = [];
										$tag_names = [];

										foreach ($event['tags'] as $tag) {
											$tag_names[] = $tag['name'];

											if (!empty($enable_tag_link) && $enable_tag_link === 'on' && !empty($tag['url'])) {
												$target = (!empty($tag_link_target) && $tag_link_target === 'new_tab') ? ' target="_blank"' : '';
												$tag_links[] = '<a href="' . esc_url($tag['url']) . '"' . $target . '>' . esc_html( decm_event_display_decode_detail_text( $tag['name'] ) ) . '</a>';
											} else {
												$tag_links[] = esc_html( decm_event_display_decode_detail_text( $tag['name'] ) );
											}
										}

										$tag_value = $hide_coma_tag === 'on' ? str_replace(',', ' ', implode(', ', $tag_links)) : implode(', ', $tag_links);
										$preposition = $show_preposition_dividr === 'on' ? ' | ' : '';

										if ($stack_event_d === 'off') : ?>
											<span class="event__tag_value">
												<em><?php echo esc_html($preposition); ?></em>
												<?php echo wp_kses_post($tag_value); ?>
											</span>
										<?php else : ?>
											<div class="event__tag <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'categories-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__tag_label ecs-detail-label">
															<?php echo esc_html($tags_label) .
																($show_colon_label === 'on' ? ':' : ''); ?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__tag_value">
													<em><?php echo esc_html($preposition); ?></em>
													<?php echo wp_kses_post($tag_value); ?>
												</span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* Ticket Section */
									/* ===================== */
									if ($show_price_ticket_any && !empty($event['ticket'])) :
										if ($stack_event_d === 'off') : ?>
											<span class="event__ticket_value"><?php echo wp_kses_post($event['ticket']); ?></span>
										<?php else : ?>
											<div class="event__ticket <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'event-ticket-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__ticket_label  ecs-detail-label">
															<?php echo esc_html($price_ticket_label) .
																($show_colon_label === 'on' ? ':' : ''); ?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__ticket_value"><?php echo wp_kses_post($event['ticket']); ?></span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* Price Section */
									/* ===================== */
									if ($show_price_any && !empty($event['price'])) :
										if ($stack_event_d === 'off') : ?>
											<span class="event__price_value"><?php echo esc_html($event['price']); ?></span>
										<?php else : ?>
											<div class="event__price <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'event-price-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__price_label  ecs-detail-label">
															<?php echo esc_html($price_detail_label) .
																($show_colon_label === 'on' ? ':' : ''); ?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__price_value"><?php echo esc_html($event['price']); ?></span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* RSVP Section */
									/* ===================== */
									if ($show_rsvp_any && !empty($event['rsvp'])) :
										if ($stack_event_d === 'off') : ?>
											<span class="event__rsvp_value"><?php echo wp_kses_post($event['rsvp']); ?></span>
										<?php else : ?>
											<div class="event__rsvp <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'event-rsvp-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__rsvp_label  ecs-detail-label">
															<?php echo esc_html($rsvp_label) .
																($show_colon_label === 'on' ? ':' : ''); ?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__rsvp_value"><?php echo wp_kses_post($event['rsvp']); ?></span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* Website Section */
									/* ===================== */
									if ($show_website_any && !empty($event['event_website'])) :
										// Determine link text based on website_link option
										$link_text = __('View Events Website', 'decm-divi-event-calendar-module'); // default
										if ($website_link === 'show_url') {
											$link_text = $event['event_website'];
										} elseif ($website_link === 'custom_text' && !empty($custom_web_link)) {
											$link_text = $custom_web_link;
										}

										// Determine target attribute based on website_link_target option
										$target_attr = $website_link_target === 'new_tab' ? ' target="_blank" rel="noopener noreferrer"' : '';

										if ($stack_event_d === 'off') : ?>
											<span class="event__website_value">
												<a href="<?php echo esc_url($event['event_website']); ?>" <?php echo wp_kses($target_attr, ['target' => [], 'rel' => []]); ?>>
													<?php echo esc_html($link_text); ?>
												</a>
											</span>
										<?php else : ?>
											<div class="event__website <?php echo $stack_label_icon === 'on' ? 'stacked' : ''; ?> <?php echo esc_attr($show_label_icon); ?> <?php echo in_array($show_label_icon, ['icon', 'label_icon'], true) ? 'event-website-decm-icon' : ''; ?>">
												<div class="label-icon-line">
													<?php if (in_array($show_label_icon, ['label', 'label_icon'])) : ?>
														<span class="event__website_label ecs-detail-label">
															<?php echo esc_html($website_label) .
																($show_colon_label === 'on' ? ':' : ''); ?>
														</span>
													<?php endif; ?>
												</div>
												<span class="event__website_value">
													<a href="<?php echo esc_url($event['event_website']); ?>" <?php echo wp_kses($target_attr, ['target' => [], 'rel' => []]); ?>>
														<?php echo esc_html($link_text); ?>
													</a>
												</span>
											</div>
										<?php endif;
									endif;

									/* ===================== */
									/* Additional Fields (TEC Pro) */
									/* ===================== */
									if ( decm_is_additional_fields_enabled( $show_additional_fields, 'on' ) && ! empty( $event['additional_fields'] ) && is_array( $event['additional_fields'] ) ) {
										// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in decm_render_event_additional_fields().
										echo decm_render_event_additional_fields(
											$event['additional_fields'],
											array(
												'stack_event_d'      => $stack_event_d,
												'stack_label_icon'   => $stack_label_icon,
												'show_label_icon'    => $show_label_icon,
												'show_colon_label'   => $show_colon_label,
												'display_settings'   => $additional_field_display_settings,
											)
										);
									}

									if ( $stack_event_d === 'off' ) :
										// Close event__details_inline wrapper for non-stacked details
										?>
										</div>
										<?php
									endif;

									/* ===================== */
									/* Excerpt Section */
									/* ===================== */
									if ( $show_excerpt_any ) :
										if ( decm_excerpt_content_is_description( $excerpt_content ) ) :
											$event_id = (int) ( $event['ID'] ?? $event['id'] ?? 0 );
											$limit    = ( is_numeric( $excerpt_length ) && (int) $excerpt_length > 0 ) ? (int) $excerpt_length : 0;
											$fallback = ! empty( $event['post_description'] ) ? (string) $event['post_description'] : ( ! empty( $event['content'] ) ? (string) $event['content'] : '' );
											$html_desc = function_exists( 'decm_format_event_description_excerpt_html' )
												? decm_format_event_description_excerpt_html( $event_id, $limit, $fallback )
												: '';
											if ( '' !== $html_desc ) :
												?>
													<div class="event__des_excer">
														<div class="ecs-excerpt"><?php echo wp_kses_post( $html_desc ); ?></div>
													</div>
												<?php
											endif;
										else :
											$e = ! empty( $event['post_excerpt'] ) ? $event['post_excerpt'] : '';
											if ( '' === trim( wp_strip_all_tags( (string) $e ) ) && ! empty( $event['ID'] ) ) {
												$e = get_post_field( 'post_excerpt', (int) $event['ID'] );
											}
											if (!empty($excerpt_length) && is_numeric($excerpt_length) && $excerpt_length > 0 && !empty($e)) {
												$e = wp_strip_all_tags($e);
												if (strlen($e) > (int) $excerpt_length) {
													$e = substr($e, 0, (int) $excerpt_length) . '...';
												}
											}
											if (!empty($e)) : ?>
												<div class="event__des_excer">
													<p class="ecs-excerpt"><?php echo esc_html(wp_strip_all_tags($e)); ?></p>
												</div>
											<?php endif;
										endif;
									endif;
									?>


									<?php if (in_array($layout_type, [
										'image_detail',
										'detail_image',
										'calloutOnImage_Datail',
										'callout_detail_image',
										'callout_image_detail'
									], true) && $has_event_buttons) : ?>
										<?php echo wp_kses_post( $event_buttons_html ); ?>
									<?php else : ?>
										<?php if (($layout === 'grid' || $layout === 'cover') && $has_event_buttons) : ?>
											<?php echo wp_kses_post( $event_buttons_html ); ?>
										<?php endif; ?>

									<?php endif; ?>
								</div>
							</div>

							<?php if (in_array($layout_type, [
								'callout_image_detail_button',
								'callout_detail_image_button',
								'calloutOnImage_Datail_button'
							], true) && $has_event_buttons) : ?>
								<!-- Separate Button Column -->
								<?php
								$button_align_enabled_class = ( 'list' !== $layout && ( ( 'on' === $button_align_desktop ) || ( 'on' === $website_button_align_desktop ) ) ) ? 'button-align-enabled' : '';
								?>
								<div class="button-column <?php echo esc_attr($button_align_enabled_class); ?>">
									<?php echo wp_kses_post( $event_buttons_html ); ?>
								</div>
							<?php endif; ?>

							<!-- </a> -->
						</div>
					</div>

<?php
				}
			} else {
				$noresult = HTMLUtility::render([
					'tag' => 'div',
					'attributes' => [
						'class' => 'ecs-event-list event-display_stylecover',
					],
					'childrenSanitizer' => 'et_core_esc_previously',
					'children' => [
						HTMLUtility::render([
							'tag' => 'div',
							'attributes' => [
								'class' => 'events-results-message',
							],
							'children' => esc_html($results_message),
						])
					],
				]);
			}
		}

		$pagination_html = '';

		if (!empty($events) && $total_pages > 1 && $show_pagination_on) {
			switch ($pagination_type) {
				case 'paged':
					$has_prev_page    = $current_page > 1;
					$has_next_page    = $current_page < $total_pages;
					$paged_layout     = decm_event_display_get_paged_pagination_layout_attributes(
						$paged_prev_button_align,
						$paged_next_button_align,
						$has_prev_page,
						$has_next_page
					);
					$pagination_html .= '<div class="dec-pagination dec-prev-next ' . esc_attr( $paged_layout['class'] ) . '" style="' . esc_attr( $paged_layout['container_style'] ) . '" data-paged-prev-align="' . esc_attr( $paged_layout['prev_data'] ) . '" data-paged-next-align="' . esc_attr( $paged_layout['next_data'] ) . '">';
					if ( $has_prev_page ) {
						$pagination_html .= '<a href="#" class="prev' . esc_attr( $paged_prev_button_icon_class ) . '" style="' . esc_attr( $paged_layout['prev_style'] ) . '" data-page="' . ($current_page - 1) . '">'
							. $paged_prev_button_icon_html . esc_html( $prv_link_btn ) . '</a>';
					}
					if ( $has_next_page ) {
						$pagination_html .= '<a href="#" class="next' . esc_attr( $paged_next_button_icon_class ) . '" style="' . esc_attr( $paged_layout['next_style'] ) . '" data-page="' . ($current_page + 1) . '">'
							. esc_html( $next_link_btn ) . $paged_next_button_icon_html . '</a>';
					}
					$pagination_html .= '</div>';
					break;

				case 'numeric_pagination':
					$pagination_html .= '<div class="dec-pagination dec-numeric">';

					// Page X of Y
					$pagination_html .= '<span class="dec-page-text-container"> <span class="dec-page-text-display">'
						. __('Page', 'decm-divi-event-calendar-module') . '</span> '
						. (int) $current_page . ' ' . __('of', 'decm-divi-event-calendar-module') . ' ' . (int) $total_pages
						. '</span>';

					// "First" link when not on the first page
					if ($current_page > 1) {
						$first_button_prefix = empty( $numeric_first_button_icon_html ) ? '« ' : '';
						$pagination_html .= '<a href="#" class="dec-page-text-first dec-page-text-display ecs-page-numbers' . esc_attr( $numeric_first_button_icon_class ) . '" data-page="1">'
							. $numeric_first_button_icon_html . '<span class="dec-numeric-label">' . $first_button_prefix . esc_html( $numeric_first_button_text ) . '</span></a>';
					}

					// If small number of pages, show all
					if ($total_pages <= 5) {
						for ($i = 1; $i <= $total_pages; $i++) {
							$pagination_html .= '<a href="#" class="ecs-page-numbers ' . ($i === $current_page ? 'current' : '') . '" data-page="' . $i . '">' . $i . '</a>';
						}
					} else {
						// Many pages: show compact set
						if ($current_page <= 3) {
							// Show 1,2,3 … last
							for ($i = 1; $i <= 3; $i++) {
								$pagination_html .= '<a href="#" class="ecs-page-numbers ' . ($i === $current_page ? 'current' : '') . '" data-page="' . $i . '">' . $i . '</a>';
							}
							$pagination_html .= '<span class="dec-ellipsis">…</span>';
							$pagination_html .= '<a href="#" class="ecs-page-numbers ' . (($total_pages === $current_page) ? 'current' : '') . '" data-page="' . $total_pages . '">' . $total_pages . '</a>';
						} elseif ($current_page >= $total_pages - 2) {
							// Show 1 … (last-2),(last-1),last
							$pagination_html .= '<a href="#" class="ecs-page-numbers ' . ((1 === $current_page) ? 'current' : '') . '" data-page="1">1</a>';
							$pagination_html .= '<span class="dec-ellipsis">…</span>';
							for ($i = $total_pages - 2; $i <= $total_pages; $i++) {
								$pagination_html .= '<a href="#" class="ecs-page-numbers ' . ($i === $current_page ? 'current' : '') . '" data-page="' . $i . '">' . $i . '</a>';
							}
						} else {
							// Show 1 … (cur-1),cur,(cur+1) … last
							$pagination_html .= '<a href="#" class="ecs-page-numbers ' . ((1 === $current_page) ? 'current' : '') . '" data-page="1">1</a>';
							$pagination_html .= '<span class="dec-ellipsis">…</span>';
							for ($i = $current_page - 1; $i <= $current_page + 1; $i++) {
								$pagination_html .= '<a href="#" class="ecs-page-numbers ' . ($i === $current_page ? 'current' : '') . '" data-page="' . $i . '">' . $i . '</a>';
							}
							$pagination_html .= '<span class="dec-ellipsis">…</span>';
							$pagination_html .= '<a href="#" class="ecs-page-numbers ' . (($total_pages === $current_page) ? 'current' : '') . '" data-page="' . $total_pages . '">' . $total_pages . '</a>';
						}
					}

					// "Last" link when not on the last page
					if ($current_page < $total_pages) {
						$last_button_suffix = empty( $numeric_last_button_icon_html ) ? ' »' : '';
						$pagination_html .= '<a href="#" class="dec-page-text-last dec-page-text-display ecs-page-numbers' . esc_attr( $numeric_last_button_icon_class ) . '" data-page="' . (int) $total_pages . '">'
							. '<span class="dec-numeric-label">' . esc_html( $numeric_last_button_text ) . $last_button_suffix . '</span>' . $numeric_last_button_icon_html . '</a>';
					}

					$pagination_html .= '</div>';
					break;


				case 'load_more':
					$next_page = $current_page + 1;
					if ($next_page <= $total_pages) {
						// Use the already extracted Load More button icon values from above
						$load_more_button_icon_desktop = $load_more_button_icon_desktop_js;
						$load_more_button_icon_tablet = $load_more_button_icon_tablet_js;
						$load_more_button_icon_phone = $load_more_button_icon_phone_js;
						
						// Build Load More button icon data attributes
						$load_more_icon_data_attrs = '';
						if (!empty($load_more_button_icon_desktop)) {
							$load_more_icon_data_attrs .= ' data-icon="' . esc_attr($load_more_button_icon_desktop) . '"';
						}
						if (!empty($load_more_button_icon_tablet)) {
							$load_more_icon_data_attrs .= ' data-icon-tablet="' . esc_attr($load_more_button_icon_tablet) . '"';
						}
						if (!empty($load_more_button_icon_phone)) {
							$load_more_icon_data_attrs .= ' data-icon-phone="' . esc_attr($load_more_button_icon_phone) . '"';
						}

						$pagination_html .= '<div class="dec-load-more ecs-showdetail et_pb_button_wrapper   mb-2">';
						$load_more_btn_classes = trim(
							'load-more-btn ecs-ajax_load_more act-view-more et_pb_button'
							. ( ! empty( $load_more_button_icon_classes ) ? ' ' . $load_more_button_icon_classes : '' )
						);
						$pagination_html .= '<button type="button" class="' . esc_attr( $load_more_btn_classes ) . '"' . $load_more_icon_data_attrs . ' data-page="' . esc_attr( (string) $next_page ) . '" data-per-page="' . esc_attr( (string) $load_more_per_page ) . '" data-url="' . esc_url( get_rest_url( null, 'custom/v1/events' ) ) . '">' . esc_html( $load_more_text ) . '</button>';
						$pagination_html .= '</div>';
					}
					break;
			}
		}

		if($noresult === ''){
			$events_html = ob_get_clean();
			$layout_class = decm_event_display_get_layout_container_class(
				$layout,
				$columns_desktop,
				$list_columns_desktop
			);
			// Add button-align-enabled class if either button align is enabled (grid/cover only).
			if ( 'list' !== $layout && ( 'on' === $button_align_desktop || 'on' === $website_button_align_desktop ) ) {
				$layout_class .= ' button-align-enabled';
			}
		}else{
			$layout_class = '';
		}
		$container_attributes = [
			'class' => 'events-main__container event-display_style ' . $layout_class,
		];
		// Match VB: class hooks for static SCSS when image/callout tracks are omitted.
		if ( ! in_array( (string) $show_feature_image, array( 'off', 'false', '0' ), true ) ) {
			$container_attributes['class'] .= ' feature-image-enabled';
		}
		if ( 'on' === $show_callout_box ) {
			$container_attributes['class'] .= ' callout-enabled';
		}
		if ( 'on' === $button_make_fullwidth ) {
			$container_attributes['class'] .= ' decm-more-info-fullwidth';
		}
		$button_make_fullwidth_tablet_resolved = '' !== $button_make_fullwidth_tablet ? $button_make_fullwidth_tablet : $button_make_fullwidth_desktop;
		$button_make_fullwidth_phone_resolved  = '' !== $button_make_fullwidth_phone ? $button_make_fullwidth_phone : $button_make_fullwidth_tablet_resolved;
		$container_attributes['data-more-info-fullwidth']        = $button_make_fullwidth_desktop ?: 'off';
		$container_attributes['data-more-info-fullwidth-tablet'] = $button_make_fullwidth_tablet_resolved ?: 'off';
		$container_attributes['data-more-info-fullwidth-phone']  = $button_make_fullwidth_phone_resolved ?: 'off';
		if ( 'on' === $website_button_make_fullwidth ) {
			$container_attributes['class'] .= ' decm-website-btn-fullwidth';
		}
		$website_button_make_fullwidth_tablet_resolved = '' !== $website_button_make_fullwidth_tablet ? $website_button_make_fullwidth_tablet : $website_button_make_fullwidth_desktop;
		$website_button_make_fullwidth_phone_resolved  = '' !== $website_button_make_fullwidth_phone ? $website_button_make_fullwidth_phone : $website_button_make_fullwidth_tablet_resolved;
		$container_attributes['data-website-btn-fullwidth']        = $website_button_make_fullwidth_desktop ?: 'off';
		$container_attributes['data-website-btn-fullwidth-tablet'] = $website_button_make_fullwidth_tablet_resolved ?: 'off';
		$container_attributes['data-website-btn-fullwidth-phone']  = $website_button_make_fullwidth_phone_resolved ?: 'off';
		$callout_make_fullwidth_breakpoints = decm_event_display_read_on_off_breakpoints( $attrs['callout_make_fullwidth'] ?? array() );
		$callout_make_fullwidth_desktop     = $callout_make_fullwidth_breakpoints['desktop'] ?: 'off';
		$callout_make_fullwidth_tablet      = '' !== ( $callout_make_fullwidth_breakpoints['tablet'] ?? '' )
			? $callout_make_fullwidth_breakpoints['tablet']
			: $callout_make_fullwidth_desktop;
		$callout_make_fullwidth_phone       = '' !== ( $callout_make_fullwidth_breakpoints['phone'] ?? '' )
			? $callout_make_fullwidth_breakpoints['phone']
			: $callout_make_fullwidth_tablet;
		$container_attributes['data-callout-fullwidth']        = $callout_make_fullwidth_desktop;
		$container_attributes['data-callout-fullwidth-tablet'] = $callout_make_fullwidth_tablet;
		$container_attributes['data-callout-fullwidth-phone']  = $callout_make_fullwidth_phone;
		if ( 'on' === $callout_make_fullwidth_desktop ) {
			$container_attributes['class'] .= ' decm-callout-fullwidth';
		}
		$container_attributes['data-layout-desktop']      = $layout_desktop;
		$container_attributes['data-layout-tablet']       = $layout_tablet;
		$container_attributes['data-layout-phone']        = $layout_phone;
		$container_attributes['data-layout-type-desktop'] = $layout_type_desktop;
		$container_attributes['data-layout-type-tablet']  = $layout_type_tablet;
		$container_attributes['data-layout-type-phone']   = $layout_type_phone;
		$container_attributes['data-active-layout']         = $layout;

		$container_attributes['data-list-columns-desktop'] = decm_event_display_normalize_list_columns( $list_columns_desktop );
		$container_attributes['data-list-columns-tablet']  = decm_event_display_normalize_list_columns( $list_columns_tablet );
		$container_attributes['data-list-columns-phone']   = decm_event_display_normalize_list_columns( $list_columns_phone );
		$content_container = HTMLUtility::render([
			'tag' => 'div',
			'attributes' => $container_attributes,
			'childrenSanitizer' => 'et_core_esc_previously',
			'children' => [
				$events_html,   // Events list
				$noresult,      // No results message
				$hiddenfeilds,  // Hidden fields
			],
		]);
		$pagination_container = HTMLUtility::render(
			[
				'tag'               => 'div',
				'attributes'        => [
					'class' => 'pagination-container',  // Add a class for styling the sibling container
				],
				'childrenSanitizer' => 'et_core_esc_previously',
				'children'          => [$pagination_html]  // Pagination as the child of this new container
			]
		);


		$parent       = BlockParserStore::get_parent($block->parsed_block['id'], $block->parsed_block['storeInstance']);
		$parent_attrs = $parent->attrs ?? [];

		return Module::render(
			[
				// FE only.
				'orderIndex'          => $block->parsed_block['orderIndex'],
				'storeInstance'       => $block->parsed_block['storeInstance'],

				// VB equivalent.
				'attrs'               => $attrs,
				'elements'            => $elements,
				'id'                  => $block->parsed_block['id'],
				'name'                => $block->block_type->name,
				'className' => 'connectionID+' . $decm_connection_id,
				'moduleCategory'      => $block->block_type->category,
				'classnamesFunction'  => [self::class, 'module_classnames'],
				'stylesComponent'     => [self::class, 'module_styles'],
				'scriptDataComponent' => [self::class, 'module_script_data'],
				'parentAttrs'         => $parent_attrs,
				'parentId'            => $parent->id ?? '',
				'parentName'          => $parent->blockName ?? '',
				'children'            => [
					ElementComponents::component(
						[
							'attrs'         => $attrs['module']['decoration'] ?? [],
							'id'            => $block->parsed_block['id'],

							// FE only.
							'orderIndex'    => $block->parsed_block['orderIndex'],
							'storeInstance' => $block->parsed_block['storeInstance'],
						]
					),
					HTMLUtility::render(
						[
							'tag'               => 'div',
							'attributes'        => [
								'class' => 'event_calendar_module__inner',
								'data-connection-id' => $decm_connection_id,
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children'          =>  [
								$content_container,
								$pagination_container,
							]
						]
					),
				],
			]
		);
	}

	/**
	 * Process numeric pagination icon from desktop value or full innerContent fallback.
	 *
	 * @param mixed $icon_raw Desktop icon value.
	 * @param mixed $icon_inner_content Full innerContent attr.
	 * @return string
	 */
	private static function process_numeric_pagination_icon( $icon_raw, $icon_inner_content ) {
		if ( empty( $icon_raw ) && empty( $icon_inner_content ) ) {
			return '';
		}

		$processed = ! empty( $icon_raw ) ? Utils::process_font_icon( $icon_raw ) : '';

		if ( empty( $processed ) && ! empty( $icon_inner_content ) ) {
			$processed = Utils::process_font_icon( $icon_inner_content );
		}

		if ( empty( $processed ) ) {
			$processed = self::numeric_pagination_icon_from_unicode( $icon_raw );

			if ( empty( $processed ) && is_array( $icon_inner_content ) && isset( $icon_inner_content['desktop']['value'] ) ) {
				$processed = self::numeric_pagination_icon_from_unicode( $icon_inner_content['desktop']['value'] );
			}
		}

		return is_string( $processed ) ? $processed : '';
	}

	/**
	 * Fallback: decode unicode from icon picker value when process_font_icon returns empty.
	 *
	 * @param mixed $icon_value Icon picker value.
	 * @return string
	 */
	private static function numeric_pagination_icon_from_unicode( $icon_value ) {
		if ( ! is_array( $icon_value ) || empty( $icon_value['unicode'] ) ) {
			return '';
		}

		$unicode = html_entity_decode( (string) $icon_value['unicode'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return is_string( $unicode ) ? $unicode : '';
	}

	/**
	 * Resolve font family for numeric pagination icon.
	 *
	 * @param mixed $icon_raw Desktop icon value.
	 * @return string
	 */
	private static function numeric_pagination_icon_font_family( $icon_raw ) {
		return ( is_array( $icon_raw ) && isset( $icon_raw['type'] ) && 'fa' === $icon_raw['type'] ) ? 'FontAwesome' : 'ETmodules';
	}

	/**
	 * CSS class for numeric pagination icon font family.
	 *
	 * @param mixed $icon_raw Desktop icon value.
	 * @return string
	 */
	private static function numeric_pagination_icon_font_class( $icon_raw ) {
		return ( is_array( $icon_raw ) && isset( $icon_raw['type'] ) && 'fa' === $icon_raw['type'] ) ? 'dec-numeric-icon-font-fa' : 'dec-numeric-icon-font-et';
	}

	/**
	 * Build CSS classes for numeric pagination first/last links.
	 *
	 * @param mixed  $icon_raw Desktop icon value.
	 * @param string $icon_processed Processed icon character.
	 * @return string
	 */
	private static function numeric_pagination_icon_link_class( $icon_raw, $icon_processed ) {
		if ( empty( $icon_raw ) ) {
			return '';
		}

		$classes = ' dec-numeric-custom-icon';

		if ( ! empty( $icon_processed ) ) {
			$classes .= ' dec-numeric-inline-icon';
		}

		return $classes;
	}

	/**
	 * Build inline icon markup for numeric pagination buttons.
	 *
	 * @param mixed  $icon_raw Desktop icon value.
	 * @param string $icon_processed Processed icon character.
	 * @param string $position Either first or last.
	 * @return string
	 */
	private static function numeric_pagination_icon_html( $icon_raw, $icon_processed, $position ) {
		if ( empty( $icon_processed ) ) {
			return '';
		}

		$font_class = self::numeric_pagination_icon_font_class( $icon_raw );
		$pos_class  = 'first' === $position ? 'dec-numeric-icon-first' : 'dec-numeric-icon-last';

		return '<span class="dec-numeric-icon-inline ' . esc_attr( $pos_class ) . ' ' . esc_attr( $font_class ) . '" aria-hidden="true">' . esc_html( $icon_processed ) . '</span>';
	}

	/**
	 * CSS classes for paged pagination prev/next links.
	 *
	 * @param mixed  $icon_raw Desktop icon value.
	 * @param string $icon_processed Processed icon character.
	 * @param string $icon_on_hover Whether icons show only on hover (on/off).
	 * @return string
	 */
	private static function paged_pagination_icon_link_class( $icon_raw, $icon_processed, $icon_on_hover = 'on' ) {
		if ( empty( $icon_raw ) ) {
			return '';
		}

		$classes = ' dec-paged-custom-icon';

		if ( ! empty( $icon_processed ) ) {
			$classes .= ' dec-paged-inline-icon';
		}

		if ( 'off' === $icon_on_hover ) {
			$classes .= ' dec-paged-icon-no-hover';
		}

		return $classes;
	}

	/**
	 * CSS class for paged pagination icon font family.
	 *
	 * @param mixed $icon_raw Desktop icon value.
	 * @return string
	 */
	private static function paged_pagination_icon_font_class( $icon_raw ) {
		return ( is_array( $icon_raw ) && isset( $icon_raw['type'] ) && 'fa' === $icon_raw['type'] ) ? 'dec-paged-icon-font-fa' : 'dec-paged-icon-font-et';
	}

	/**
	 * Build inline icon markup for paged pagination links.
	 *
	 * @param mixed  $icon_raw Desktop icon value.
	 * @param string $icon_processed Processed icon character.
	 * @param string $position Either prev or next.
	 * @return string
	 */
	private static function paged_pagination_icon_html( $icon_raw, $icon_processed, $position ) {
		if ( empty( $icon_processed ) ) {
			return '';
		}

		$font_class = self::paged_pagination_icon_font_class( $icon_raw );
		$pos_class  = 'prev' === $position ? 'dec-paged-icon-prev' : 'dec-paged-icon-next';

		// esc_html so icon glyphs like "&" (ETmodules Arrow Up Right) are not parsed as HTML entities.
		return '<span class="dec-paged-icon-inline ' . esc_attr( $pos_class ) . ' ' . esc_attr( $font_class ) . '" aria-hidden="true">' . esc_html( $icon_processed ) . '</span>';
	}
}

function esc_attr_string($v) {
    return htmlspecialchars(is_array($v) ? wp_json_encode($v) : (string)$v, ENT_QUOTES, 'UTF-8');
}

?>