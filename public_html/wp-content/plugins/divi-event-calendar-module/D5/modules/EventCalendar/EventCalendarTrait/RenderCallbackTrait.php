<?php

/**
 * EventCalendar::render_callback()
 *
 * @package MEE\Modules\EventCalendar
 * @since ??
 */

namespace MEE\Modules\EventCalendar\EventCalendarTrait;

if (! defined('ABSPATH')) {
	die('Direct access forbidden.');
}

// phpcs:disable ET.Sniffs.ValidVariableName.UsedPropertyNotSnakeCase -- WP use snakeCase in \WP_Block_Parser_Block

use ET\Builder\Packages\Module\Module;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\Packages\Module\Options\Element\ElementComponents;
use MEE\Modules\EventCalendar\EventCalendar;


trait RenderCallbackTrait
{

	/** @var bool Whether frontend calendar assets were enqueued this request. */
	private static $frontend_assets_enqueued = false;

	/**
	 * Enqueue shared FullCalendar + calender_show.js once per page load.
	 */
	private static function enqueue_event_calendar_frontend_assets( $show_cdn_link = 'off' ) {
		if ( self::$frontend_assets_enqueued ) {
			return;
		}

		if ( function_exists( 'decm_register_page_d5_module' ) ) {
			decm_register_page_d5_module( 'event-calendar' );
		}
		decm_enqueue_event_calendar_assets( $show_cdn_link );

		self::$frontend_assets_enqueued = true;
	}


	/**
	 * Static module render callback which outputs server side rendered HTML on the Front-End.
	 *
	 * @since ??
	 * @param array          $attrs    Block attributes that were saved by VB.
	 * @param string         $content  Block content.
	 * @param WP_Block       $block    Parsed block object that being rendered.
	 * @param ModuleElements $elements ModuleElements instance.
	 *
	 * @return string HTML rendered of Static module.
	 */
	function get_organizer_data_id()
	{

		$decm_organizerDataID = array();
		$organizers = tribe_get_organizers();
		foreach ((array) $organizers as $organizer) {
			$decm_organizerDataID[] = $organizer->ID;
		}
		return $decm_organizerDataID;
	}

	public static function render_callback($attrs, $content, $block, $elements)
	{

		if ( isset( $block->parsed_block['attrs'] ) && is_array( $block->parsed_block['attrs'] ) ) {
			$attrs = array_merge( $block->parsed_block['attrs'], $attrs );
		}

		$flattened = decm_event_calendar_flatten_module_attrs( $attrs );

		$title = $elements->render(
			[
				'attrName' => 'title',
			]
		);

		$hidden_day = decm_event_calendar_normalize_hidden_days( $flattened['hidden_day'] ?? array() );

		$venue_id       = tribe_get_venue_id( get_the_id() );
		$organizer_id   = tribe_get_organizer_id( get_the_id() );
		$multiDayCutoff = tribe_get_option( 'multiDayCutoff', '12:00 am' );
		$calendar_id    = decm_event_calendar_get_mount_id( $block->parsed_block['id'] ?? '' );
		$calendar_config = decm_event_calendar_build_frontend_config(
			$flattened,
			$hidden_day,
			$venue_id,
			$organizer_id,
			$multiDayCutoff,
			$calendar_id,
			$attrs
		);

		self::enqueue_event_calendar_frontend_assets( $flattened['show_cdn_link'] ?? 'off' );

		$days_of_week_inline_css = decm_event_calendar_get_days_of_week_inline_css( $attrs, $calendar_id );
		$days_of_week_style_tag  = '';
		if ( '' !== $days_of_week_inline_css ) {
			$days_of_week_style_tag = '<style id="' . esc_attr( $calendar_id . '-design' ) . '">' . $days_of_week_inline_css . '</style>';
		}

		$content_container = HTMLUtility::render(
			array(
				'tag'        => 'div',
				'attributes' => array(
					'id'                         => $calendar_id,
					'class'                      => 'event_calendar_module__inner decm-calendar-mount',
					'data-decm-config'           => esc_attr( wp_json_encode( $calendar_config ) ),
					'data-hide-past-event'       => esc_attr( (string) ( $calendar_config['hide_past_event'] ?? '' ) ),
					'data-hide-past-event-tablet'=> esc_attr( (string) ( $calendar_config['hide_past_event_tablet'] ?? '' ) ),
					'data-hide-past-event-phone' => esc_attr( (string) ( $calendar_config['hide_past_event_phone'] ?? '' ) ),
				),
			)
		);

		$parent       = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );
		$parent_attrs = $parent->attrs ?? [];


		// if ( ! empty( $flattened['included_organizer']) ) {
		// 	$value_map              =  get_organizer_data_id();
		// 	$flattened['included_organizer'] =  process_multiple_checkboxes_field_value( $value_map, $flattened['included_organizer'] );
		// 	$flattened['included_organizer'] =  $flattened['included_organizer'];
		// } 
		// if ( ! empty( $flattened['included_venue']) ) {
		// 	$value_map              =  get_venue_data_id();
		// 	$flattened['included_venue'] =  process_multiple_checkboxes_field_value( $value_map, $flattened['included_venue'] );
		// 	$flattened['included_venue'] =  $flattened['included_venue'];
		// } 
		// if ( ! empty( $flattened['included_series']) ) {
		// 	$value_map              =  get_EventSeries_data_id();
		// 	$flattened['included_series'] =  process_multiple_checkboxes_field_value( $value_map, $flattened['included_series'] );
		// 	$flattened['included_series'] =  $flattened['included_series'];
		// } 
		// if ( ! empty( $flattened['hidden_day']) ) {
		// 	$value_map              = array(0,1,2,3,4,5,6);
		// 	$flattened['hidden_day'] = process_multiple_checkboxes_field_value( $value_map, $flattened['hidden_day'] );
		// 	$flattened['hidden_day'] =  $flattened['hidden_day'];
		// } 
		// print_r($flattened['hidden_day']);
		// $included_organizer_check='"' . implode('|', $flattened['organizer']) . '"';
		// $included_organizer=$flattened['organizer'];
		// $included_venue=explode( "|",$flattened['included_venue']);
		// $included_series=explode( "|",$flattened['included_series']);
		// $included_venue_check=$flattened['included_venue'];
		// $included_series_check=$flattened['included_series'];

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
				'moduleCategory'      => $block->block_type->category,
				'classnamesFunction'  => [EventCalendar::class, 'module_classnames'],
				'stylesComponent'     => [EventCalendar::class, 'module_styles'],
				'scriptDataComponent' => [EventCalendar::class, 'module_script_data'],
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
								'class' => '',
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children'          => $days_of_week_style_tag . $content_container,
						]
					),
				],

			]
		);
	}
}
