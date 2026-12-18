<?php
/**
 * EventPage::render_callback()
 *
 * @package MEE\Modules\EventPage
 * @since ??
 */

namespace MEE\Modules\EventPage\EventPageTrait;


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
use Tribe__Tickets__Tickets;
use Tribe__Events__Main;
use Tribe__Events__Timezones;
use WP_Post;


trait RenderCallbackTrait {
	use ModuleClassnamesTrait;
	use ModuleStylesTrait;
	use ModuleScriptDataTrait;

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
		// Guard against nested renders (e.g. do_blocks on event content that embeds this module).
		static $decm_event_page_rendering = false;
		if ( $decm_event_page_rendering ) {
			return '';
		}
		$decm_event_page_rendering = true;

		try {
			return self::render_callback_inner( $attrs, $content, $block, $elements );
		} finally {
			$decm_event_page_rendering = false;
		}
	}

	/**
	 * Inner Front-End render implementation for Event Page.
	 *
	 * @param array         $attrs    Module attributes.
	 * @param string        $content  Block content.
	 * @param object        $block    Block instance.
	 * @param object        $elements Elements helper.
	 * @return string
	 */
	private static function render_callback_inner( $attrs, $content, $block, $elements ) {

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

		$zoom_link = $attrs['zoom_link']['innerContent']['desktop']['value'];
		$google_meet_link = $attrs['google_meet_link']['innerContent']['desktop']['value'];
		$microsoft_teams_link = $attrs['microsoft_teams_link']['innerContent']['desktop']['value'];
		$webex_link = $attrs['webex_link']['innerContent']['desktop']['value'];
		$facebook_link = $attrs['facebook_link']['innerContent']['desktop']['value'];
		$youtube_link = $attrs['youtube_link']['innerContent']['desktop']['value'];
		$show_date = $attrs['show_date_details']['innerContent']['desktop']['value'];
		$show_time = $attrs['show_time_details']['innerContent']['desktop']['value'];
		$show_end_date = $attrs['show_end_date_details']['innerContent']['desktop']['value'];
		$show_end_time = $attrs['show_end_time_details']['innerContent']['desktop']['value'];
		$show_venue = $attrs['show_venue_details']['innerContent']['desktop']['value'];
		$show_timezone = $attrs['show_timezone']['innerContent']['desktop']['value'];
		$show_timezone_abb = $attrs['show_timezone_abb']['innerContent']['desktop']['value'];
		$show_location = $attrs['show_location']['innerContent']['desktop']['value'];
		$show_street = $attrs['show_street']['innerContent']['desktop']['value'];
		$show_locality = $attrs['show_locality']['innerContent']['desktop']['value'];
		$show_location_state = $attrs['show_location_state']['innerContent']['desktop']['value'];
		$show_postal = $attrs['show_postal']['innerContent']['desktop']['value'];
		$show_country = $attrs['show_country']['innerContent']['desktop']['value'];
		$show_street_comma = $attrs['show_street_comma']['innerContent']['desktop']['value'];
		$show_locality_comma = $attrs['show_locality_comma']['innerContent']['desktop']['value'];
		$show_location_state_comma = $attrs['show_location_state_comma']['innerContent']['desktop']['value'];
		$show_postal_comma = $attrs['show_postal_comma']['innerContent']['desktop']['value'];
		$show_country_comma = $attrs['show_country_comma']['innerContent']['desktop']['value'];
		$show_postal_code_before_locality = $attrs['show_postal_code_before_locality']['innerContent']['desktop']['value'];
	//	$show_name = $attrs['show_name']['innerContent']['desktop']['value'];
		$show_organizer_feature_image = $attrs['show_organizer_feature_image']['innerContent']['desktop']['value'];
		$show_venue_feature_image = $attrs['show_venue_feature_image']['innerContent']['desktop']['value'] ?? 'off';
		$google_link = $attrs['google_link']['innerContent']['desktop']['value'];
		$venue_phone = $attrs['venue_phone']['innerContent']['desktop']['value'];
		$venue_weburl = $attrs['venue_weburl']['innerContent']['desktop']['value'];
		$enable_series_link = $attrs['enable_series_link']['innerContent']['desktop']['value'];
		$enable_venue_link = $attrs['enable_venue_link']['innerContent']['desktop']['value'];
		$enable_venue_website_link = $attrs['enable_venue_website_link']['innerContent']['desktop']['value'];
		$enable_location_link = $attrs['enable_location_link']['innerContent']['desktop']['value'];
		$enable_tag_links = $attrs['enable_tag_links']['innerContent']['desktop']['value'];
		$enable_category_link = $attrs['enable_category_link']['innerContent']['desktop']['value'];
		$enable_organizer_link = $attrs['enable_organizer_link']['innerContent']['desktop']['value'];
		$show_feature_image = $attrs['show_feature_image']['innerContent']['desktop']['value'];
		$description =  $attrs['description']['innerContent']['desktop']['value'];

		$passed_event_notice = $attrs['passed_event_notice']['innerContent']['desktop']['value'];
		$past_event_notice_text = ! empty( $attrs['past_event_notice_text']['innerContent']['desktop']['value'] )
			? $attrs['past_event_notice_text']['innerContent']['desktop']['value']
			: __( 'This event has passed.', 'decm-divi-event-calendar-module' );
		$event_status_notice = $attrs['event_status_notice']['innerContent']['desktop']['value'];
		$event_canceled_notice_text = ! empty( $attrs['event_canceled_notice_text']['innerContent']['desktop']['value'] )
			? $attrs['event_canceled_notice_text']['innerContent']['desktop']['value']
			: __( 'canceled', 'decm-divi-event-calendar-module' );
		$event_postponed_notice_text = ! empty( $attrs['event_postponed_notice_text']['innerContent']['desktop']['value'] )
			? $attrs['event_postponed_notice_text']['innerContent']['desktop']['value']
			: __( 'postponed', 'decm-divi-event-calendar-module' );
		$event_virtual_hybrid_notice = $attrs['event_virtual_hybrid_notice']['innerContent']['desktop']['value'];
		$virtual_event_notice_text = ! empty( $attrs['virtual_event_notice_text']['innerContent']['desktop']['value'] )
			? $attrs['virtual_event_notice_text']['innerContent']['desktop']['value']
			: __( 'Virtual Event', 'decm-divi-event-calendar-module' );
		$hybrid_event_notice_text = ! empty( $attrs['hybrid_event_notice_text']['innerContent']['desktop']['value'] )
			? $attrs['hybrid_event_notice_text']['innerContent']['desktop']['value']
			: __( 'Hybrid Event', 'decm-divi-event-calendar-module' );
		$event_status_reason = $attrs['event_status_reason']['innerContent']['desktop']['value'];
		$event_series_name = $attrs['event_series_name']['innerContent']['desktop']['value'] ?? 'off';
		//$event_series_label = $attrs['event_series_label']['innerContent']['desktop']['value'];
		$show_respond_now = $attrs['show_respond_now']['innerContent']['desktop']['value'];
		$show_cat = $attrs['show_cat']['innerContent']['desktop']['value'];
		$date_details_format = $attrs['date_details_format']['innerContent']['desktop']['value'];
		$details_time_label = $attrs['details_time_label']['innerContent']['desktop']['value'];
		//$details_time_format = $attrs['details_time_format']['innerContent']['desktop']['value'];
		$organizer_detail_label = $attrs['organizer_detail_label']['innerContent']['desktop']['value'];
		$show_price = $attrs['show_price']['innerContent']['desktop']['value'];
		$price_detail_label = $attrs['price_detail_label']['innerContent']['desktop']['value'];
		$show_price_ticket = $attrs['show_price_ticket']['innerContent']['desktop']['value'];
		$show_rsvp_feed = $attrs['show_rsvp']['innerContent']['desktop']['value'];
		$show_rsvp_feed_respond = $attrs['show_respond_now']['innerContent']['desktop']['value'];
		$show_rsvp_feed_left = $attrs['show_place_left_tickets']['innerContent']['desktop']['value'];
		$show_ticket_feed_respond = $attrs['show_purchase_now']['innerContent']['desktop']['value'];
		$show_ticket_feed_left = $attrs['show_place_left']['innerContent']['desktop']['value'];
		$price_ticket_label = $attrs['price_ticket_label']['innerContent']['desktop']['value'];
		//$show_purchase_now = $attrs['show_purchase_now']['innerContent']['desktop']['value'];
		$show_icon_label = $attrs['show_label_icon']['innerContent']['desktop']['value'];
		$stack_label_icon = $attrs['stack_lable_icon']['innerContent']['desktop']['value'];
		$show_category = $attrs['show_cat']['innerContent']['desktop']['value'];
		$category_detail_label = $attrs['cat_label']['innerContent']['desktop']['value'];
		$event_tag = $attrs['show_tags']['innerContent']['desktop']['value'];
		$tag_detail_label = $attrs['tags_label']['innerContent']['desktop']['value'];
		$show_data_one_line = $attrs['stack_event_d']['innerContent']['desktop']['value'];
		$show_colon = $attrs['show_colon_lable']['innerContent']['desktop']['value'];
		$show_preposition = $attrs['show_preposition_dividr']['innerContent']['desktop']['value'];
		$show_name = $attrs['show_organizer_details']['innerContent']['desktop']['value'];
		$google_api_key_customize = $attrs['google_api_key_customize']['innerContent']['desktop']['value'];
		$googlemap = $attrs['googlemap']['innerContent']['desktop']['value'];
		$use_grayscale_filter = $attrs['use_grayscale_filter']['innerContent']['desktop']['value'] ?? 'off';
		$grayscale_filter_amount = $attrs['grayscale_filter_amount']['innerContent']['desktop']['value'] ?? '0';
		$map_width_attr = $attrs['map_width']['innerContent']['desktop']['value'] ?? '100%';
		$map_height_attr = $attrs['map_height']['innerContent']['desktop']['value'] ?? '350px';
		
		$website_link = $attrs['website_link']['innerContent']['desktop']['value'];
		$custom_website_link_text = $attrs['custom_website_link_text']['innerContent']['desktop']['value'];
		$custom_website_link_target = $attrs['custom_website_link_target']['innerContent']['desktop']['value'];
		$custom_series_link_target = $attrs['custom_series_link_target']['innerContent']['desktop']['value'];
		$custom_organizer_link_target = $attrs['custom_organizer_link_target']['innerContent']['desktop']['value'];
		$organizer_email_linkable = $attrs['organizer_email_linkable']['innerContent']['desktop']['value'];
		$enable_organizer_website_linkable = $attrs['enable_organizer_website_linkable']['innerContent']['desktop']['value'];
		$organizer_website_link_target = $attrs['organizer_website_link_target']['innerContent']['desktop']['value'];
		$enable_venue_website_link = $attrs['enable_venue_website_link']['innerContent']['desktop']['value'];
		$venue_website_link_target = $attrs['venue_website_link_target']['innerContent']['desktop']['value'];
		$enable_venue_link = $attrs['enable_venue_link']['innerContent']['desktop']['value'];
		$custom_venue_link_target = $attrs['custom_venue_link_target']['innerContent']['desktop']['value'];
		$enable_location_link = $attrs['enable_location_link']['innerContent']['desktop']['value'];
		$custom_location_link_target = $attrs['custom_location_link_target']['innerContent']['desktop']['value'];
		$enable_category_link = $attrs['enable_category_link']['innerContent']['desktop']['value'];
		$category_link_target 	= $attrs['category_links_target']['innerContent']['desktop']['value'] ?? ( $attrs['category_link_target']['innerContent']['desktop']['value'] ?? '_self' );
		$enable_tag_links = $attrs['enable_tag_links']['innerContent']['desktop']['value'];
		$custom_tag_link_target = $attrs['custom_tag_link_target']['innerContent']['desktop']['value'];
	    $image_align = 'leftimage_rightdetail';
		$organizer_phone = $attrs['organizer_phone']['innerContent']['desktop']['value'];
		$organizer_email = $attrs['organizer_email']['innerContent']['desktop']['value'];
		$organizer_weburl = $attrs['organizer_weburl']['innerContent']['desktop']['value'];
		$show_weburl = $attrs['show_website']['innerContent']['desktop']['value'];
		$show_additional_fields = $attrs['show_additional_fields']['innerContent']['desktop']['value'] ?? 'off';
		$additional_field_display_settings = function_exists( 'decm_collect_additional_field_display_settings' )
			? decm_collect_additional_field_display_settings( $attrs )
			: array();
		$time_detail_label = $attrs['time_detail_label']['innerContent']['desktop']['value'];
		$date_detail_label = $attrs['date_detail_label']['innerContent']['desktop']['value'];
		$venue_detail_label = $attrs['venue_detail_label']['innerContent']['desktop']['value'];
		$venue_google_map_label = $attrs['venue_google_map_label']['innerContent']['desktop']['value'];
		$venue_phone_label = $attrs['venue_phone_label']['innerContent']['desktop']['value'];
		$venue_website_label = $attrs['venue_website_label']['innerContent']['desktop']['value'];
		$location_detail_label = $attrs['location_detail_label']['innerContent']['desktop']['value'];
		$organizer_phone_label = $attrs['organizer_phone_label']['innerContent']['desktop']['value'];
		$organizer_email_label =  $attrs['organizer_email_label']['innerContent']['desktop']['value'];
		$organizer_website_label =  $attrs['organizer_website_label']['innerContent']['desktop']['value'];
		$rsvp_detail_label = $attrs['rsvp_label']['innerContent']['desktop']['value'];
		$hide_comma_tag = $attrs['hide_coma_tag']['innerContent']['desktop']['value'];
		$hide_comma_cat = $attrs['hide_coma_cat']['innerContent']['desktop']['value'];
		$website_detail_label = $attrs['website_label']['innerContent']['desktop']['value'];
		$event_series_custom_label = $attrs['event_series_custom_label']['innerContent']['desktop']['value'];
		$show_add_calendar_button = $attrs['show_add_calendar_button']['innerContent']['desktop']['value'];
		$show_ical_export = $attrs['show_ical_export']['innerContent']['desktop']['value'];
		$show_google_calendar = $attrs['show_google_calendar']['innerContent']['desktop']['value'];
		$show_outlook_link = $attrs['show_outlook_link']['innerContent']['desktop']['value'];
		$show_export_link = $attrs['show_export_link']['innerContent']['desktop']['value'];
		$show_outlook_360 = $attrs['show_outlook_360']['innerContent']['desktop']['value'];
		$organizer_thumbnail_width = $attrs['organizer_thumbnail_width']['innerContent']['desktop']['value'] ?? '400px';
		$venue_thumbnail_width = $attrs['venue_thumbnail_width']['innerContent']['desktop']['value'] ?? '400px';
		$organizer_align = $attrs['organizer_align']['innerContent']['desktop']['value'] ?? 'left';
		$venue_align = $attrs['venue_align']['innerContent']['desktop']['value'] ?? 'left';
		$date_format = $attrs['date_format']['innerContent']['desktop']['value'];
		$time_format = $attrs['time_format']['innerContent']['desktop']['value'];
		$add_to_calendar_text = $attrs['add_to_calendar_text']['innerContent']['desktop']['value'];

		// Add To Calendar button icon (from Divi 5 button decoration attrs).
		$add_to_calendar_button_decoration = $attrs['addToCalendarButton']['decoration']['button'] ?? array();
		$add_to_calendar_button_icon         = '';
		$add_to_calendar_button_icon_tablet  = '';
		$add_to_calendar_button_icon_phone   = '';
		$custom_add_to_calendar_button       = $add_to_calendar_button_decoration['desktop']['value']['enable'] ?? '';
		$add_to_calendar_button_icon_classes = '';

		if ( isset( $add_to_calendar_button_decoration['desktop']['value']['icon']['enable'] )
			&& 'on' === $add_to_calendar_button_decoration['desktop']['value']['icon']['enable']
			&& isset( $add_to_calendar_button_decoration['desktop']['value']['icon']['settings'] ) ) {
			$add_to_calendar_button_icon = Utils::process_font_icon( $add_to_calendar_button_decoration['desktop']['value']['icon']['settings'] );
		}
		if ( isset( $add_to_calendar_button_decoration['tablet']['value']['icon']['enable'] )
			&& 'on' === $add_to_calendar_button_decoration['tablet']['value']['icon']['enable']
			&& isset( $add_to_calendar_button_decoration['tablet']['value']['icon']['settings'] ) ) {
			$add_to_calendar_button_icon_tablet = Utils::process_font_icon( $add_to_calendar_button_decoration['tablet']['value']['icon']['settings'] );
		}
		if ( isset( $add_to_calendar_button_decoration['phone']['value']['icon']['enable'] )
			&& 'on' === $add_to_calendar_button_decoration['phone']['value']['icon']['enable']
			&& isset( $add_to_calendar_button_decoration['phone']['value']['icon']['settings'] ) ) {
			$add_to_calendar_button_icon_phone = Utils::process_font_icon( $add_to_calendar_button_decoration['phone']['value']['icon']['settings'] );
		}
		if ( function_exists( 'decm_event_display_get_button_icon_classes' ) ) {
			$add_to_calendar_button_icon_classes = decm_event_display_get_button_icon_classes( $add_to_calendar_button_decoration, 'more_info' );
		}

		$virtual_event_button_text = $attrs['virtual_event_button_text']['innerContent']['desktop']['value'] ?? __( 'Watch Now', 'decm-divi-event-calendar-module' );
		$google_calendar_text = $attrs['google_calendar_text']['innerContent']['desktop']['value'];
		$ical_text = $attrs['ical_text']['innerContent']['desktop']['value'];
		$outlook_office_text = $attrs['outlook_office_text']['innerContent']['desktop']['value'];
		$export_link_text = $attrs['export_link_text']['innerContent']['desktop']['value'];
		$outlook_link_text = $attrs['outlook_link_text']['innerContent']['desktop']['value'];
		$included_categories = '';
		$excerpt_length = '270';
		$show_excerpt = 'off';

		// Organizer thumbnail sits with organizer fields (not at page top) so each organizer
		// can render as a stacked block: image → name → phone → email → website.
		$contentorder = 'venue_thumbnail, title, show_past_notification,description, event_series_name, date, venue, location, google_link, venue_phone, venue_weburl, organizer_thumbnail, organizer, organizer_phone, organizer_email, organizer_weburl, price, show_rsvp_feed, show_price_ticket, tec_after_meta_hooks, categories, event_tag, excerpt,weburl,additional_fields,addcalendarbutton,showcalendar,showical,showexport,showoutlook,zoom_link,google_meet_link,microsoft_teams_link,youtube_link,facebook_link,googlemap,,showdetail';
		if($image_align == 'rightimage_leftdetail')
		$contentorder .= ',thumbnail';
		else
		$contentorder = 'thumbnail,'.$contentorder;
		
		$attr = array(
			'cat' => '',
			'month' => '',
			'limit' => '1',
			'zoom_link'=>$zoom_link=='on'?'true':'false',
			'google_meet_link'=>$google_meet_link=='on'?'true':'false',
			'microsoft_teams_link'=>$microsoft_teams_link=='on'?'true':'false',
			'webex_link'=>$webex_link=='on'?'true':'false',
			'facebook_link'=>$facebook_link=="on"?'true':'false',
			'youtube_link'=>$youtube_link =="on"?'true':'false',
			'eventdetails' => $show_date == 'on' ? 'true' : 'false',
		   // 'show_organizer_feature_image' => $show_organizer_feature_image == 'on' ? 'true' : 'false',
		  //  'show_venue_feature_image'  => $show_venue_feature_image == 'on' ? 'true' : 'false',
			'showtime' => $show_time == 'on' ? 'true' : 'false',
			'show_end_date'=>$show_end_date == 'on'?'true':'false', 
			'show_end_time'=>$show_end_time == 'on'?'true':'false',
			'show_timezone' =>$show_timezone == 'on' ? 'true' : 'false',
			'show_timezone_abb'=>$show_timezone_abb == 'on' ? 'true' : 'false',
			'showtitle' => 'false',
			'googlemap' => ($googlemap == 'on' ? 'true' : 'false'),
			'description' => ($description == 'on' ? 'true' : 'false'),
			'time' => null,
			'event_status_notice' => $event_status_notice == 'on' ? 'true' : 'false',
			'event_canceled_notice_text' => $event_canceled_notice_text,
			'event_postponed_notice_text' => $event_postponed_notice_text,
			'event_virtual_hybrid_notice' => $event_virtual_hybrid_notice == 'on' ? 'true' : 'false',
			'virtual_event_notice_text' => $virtual_event_notice_text,
			'hybrid_event_notice_text' => $hybrid_event_notice_text,
			'event_status_reason' => $event_status_reason == 'on' ? 'true' : 'false', 
			'event_series_name' => ( $event_series_name === 'on' || $event_series_name === 'true' ) ? 'true' : 'false',
			'event_series_label' => 'false',
			'event_series_icon' => 'false',
			'past' => '',
			'venue' => ($show_venue === 'on' ? 'true' : 'false'),
			'enable_venue_link'=>($enable_venue_link == 'on' ? 'true':'false'),
			'enable_venue_website_link' => ($enable_venue_website_link == 'on' ? 'true':'false'),
			'custom_venue_link_target' => $custom_venue_link_target,
			'enable_tag_links'=> ($enable_tag_links=='on'?'true':'false'),			
			'custom_tag_link_target' => $custom_tag_link_target,
			  // Today add settings
			'category_link_target' => $category_link_target,
			'venue_website_link_target' => $venue_website_link_target,
			'organizer_website_link_target' => $organizer_website_link_target,
			'enable_location_link'=> ($enable_location_link == 'on' ? 'true':'false'),
			'custom_location_link_target'  => $custom_location_link_target,
			'google_link'=> ($google_link === 'on' ? 'true' : 'false'),
			'venue_phone'=> ($venue_phone === 'on' ? 'true' : 'false'),
			'venue_weburl'=> ($venue_weburl === 'on' ? 'true' : 'false'),
			'location' => ($show_location === 'on' ? 'true' : 'false'),
			'street' => ($show_street === 'on' ? 'true' : 'false'),
			'locality' => ($show_locality === 'on' ? 'true' : 'false'),
			'state'=>($show_location_state=="on"?'true':'false'), 
			'postal' => ($show_postal === 'on' ? 'true' : 'false'),
			'country' => ($show_country === 'on' ? 'true' : 'false'),
			'street_comma' => ($show_street_comma === 'on' ? 'true' : 'false'),
			'locality_comma' => ($show_locality_comma === 'on' ? 'true' : 'false'),
			'state_comma'=>($show_location_state_comma=="on"?'true':'false'), 
			'postal_comma' => ($show_postal_comma === 'on' ? 'true' : 'false'),
			'country_comma' => ($show_country_comma === 'on' ? 'true' : 'false'),
			'show_postal_code_before_locality'=>($show_postal_code_before_locality==="on"?'true':"false"),
			'organizer' => $show_name == 'on' ? 'true' : 'false',
			'enable_series_link'=>($enable_series_link == 'on' ? 'true':'false'),
			'custom_series_link_target' => $custom_series_link_target,
			'enable_organizer_link'=>($enable_organizer_link == 'on' ? 'true':'false'),
			'enable_organizer_website_linkable' => ($enable_organizer_website_linkable == 'on' ? 'true':'false'),
			'custom_organizer_link_target' => $custom_organizer_link_target,
			'organizer_phone'=> ($organizer_phone === 'on' ? 'true' : 'false'),
			'organizer_email'=> ($organizer_email === 'on' ? 'true' : 'false'),
			'organizer_email_linkable'=>($organizer_email_linkable === 'on'? 'true':'false'),
			'organizer_weburl'=> ($organizer_weburl === 'on' ? 'true' : 'false'),
			'price' => $show_price == 'on' ? 'true' : 'false',
			'show_price_ticket' => $show_price_ticket == 'on' ? 'true' : 'false',
			'show_rsvp_feed' => $show_rsvp_feed == 'on' ? 'true' : 'false',
			'weburl' => $show_weburl == 'on' ? 'true' : 'false',
			'additional_fields' => $show_additional_fields == 'on' ? 'true' : 'false',
			'additional_field_settings' => $additional_field_display_settings,
			'website_link'=> $website_link,
			'custom_website_link_text'=>$custom_website_link_text,
			'custom_website_link_target'=>$custom_website_link_target,
			'categories' => $show_category == 'on' ? 'true' : 'false',
			'category_detail_label' => $category_detail_label,
			'time_detail_label' => $time_detail_label,
			'date_detail_label' => $date_detail_label,
			'venue_detail_label' => $venue_detail_label,
			'venue_google_map_label' => $venue_google_map_label,
			'venue_phone_label' => $venue_phone_label,
			'venue_website_label' => $venue_website_label,
			'location_detail_label' => $location_detail_label,
			'organizer_detail_label' => $organizer_detail_label,
			'organizer_phone_label' => $organizer_phone_label,
			'organizer_email_label' => $organizer_email_label,
			'organizer_website_label' => $organizer_website_label,
			'price_detail_label' => $price_detail_label,
			'price_ticket_label' => $price_ticket_label,
			'rsvp_detail_label' => $rsvp_detail_label,
			'show_rsvp_feed_respond' => $show_rsvp_feed_respond == 'on' ? 'true' : 'false',
			'show_rsvp_feed_left' => $show_rsvp_feed_left == 'on' ? 'true' : 'false',
			'show_ticket_feed_respond' => $show_ticket_feed_respond == 'on' ? 'true' : 'false',
			'show_ticket_feed_left' => $show_ticket_feed_left == 'on' ? 'true' : 'false',
			'tag_detail_label' => $tag_detail_label,
			'hide_comma_tag' => ($hide_comma_tag  === 'on' ? 'true' : 'false'),
			'hide_comma_cat' => ($hide_comma_cat  === 'on' ? 'true' : 'false'),
			'website_detail_label'  => $website_detail_label,
			'event_series_custom_label' => $event_series_custom_label,
			'enable_category_link'=>($enable_category_link=="on"?'true':'false'),
			'event_tag' =>($event_tag === 'on' ? 'true' : 'false'),
			'button_align' =>  'false',
			'show_data_one_line' => ($show_data_one_line== 'on' ? 'true' : 'false'),
			'stack_label_icon' => ($stack_label_icon=='on'? 'true':'false'), 
			'show_colon'=>($show_colon=='on'?'true':'false'),
			'show_preposition' => ($show_preposition== 'on' ? 'true' : 'false'),
			'show_add_calendar_button' =>($show_add_calendar_button== 'on'?'true':'false'),
			'show_ical_export'=>($show_ical_export == 'on'?'true':'false'),
			'show_google_calendar'=>($show_google_calendar=='on'?'true':'false'),
			'show_outlook_link'=>($show_outlook_link=='on'?'true':'false'),
			'show_export_link'=>($show_export_link=='on'?'true':'false'),
			'show_outlook_360'=>($show_outlook_360=='on'?'true':'false'),
			'schema' => 'true',
			'message' => $past_event_notice_text,
			'key' => 'End Date',
			'order' => 'ASC',
			'orderby' => 'meta_value',
			'viewall' => 'false',
			'excerpt' =>  ($show_excerpt === 'on' ? 
							  ($excerpt_length ? $excerpt_length : 'true' ):
							  'false'),
			'showdetail' => 'false',
			'thumb' => ($show_feature_image === 'on' ? 'true' : 'false'),
			'organizer_thumb' => ($show_organizer_feature_image === 'on' ? 'true' : 'false'),
			'venue_thumb' => ($show_venue_feature_image === 'on' ? 'true' : 'false'),
			'thumbsize' => '800',
			'thumbsizeOrg' => $organizer_thumbnail_width,
			'thumbsizeVenue' => $venue_thumbnail_width,
			'thumbwidth' => '400',
			'thumbheight' => '400',
			'contentorder' => apply_filters( 'decm_details_order', $contentorder ),
			'event_tax' => '',
			'blog_offset' => 0,
			'dateformat' => $date_format,
			'timeformat' => $time_format, 
			'layout' => '',
			'columns' => '1',
			'cards_spacing' => '',
			'image_align' => $image_align,
			'button_align'=>'false',
			'event_inner_spacing' => '',
			'view_more_text' => 'More Info',
		   // 'ajax_load_more_text'=>$ajax_load_more_text,
			'add_to_calendar_text'=> $add_to_calendar_text,
			'virtual_event_button_text'=> $virtual_event_button_text,
			'google_calendar_text'=>$google_calendar_text,
			'ical_text'          =>$ical_text,
			'export_link_text'  => $export_link_text,
			'outlook_link_text' => $outlook_link_text,
			'outlook_office_text' => $outlook_office_text,
			'open_toggle_background_color' => '',
			'details_link_color' =>  '',
			'details_icon_color' =>  '',
			'details_label_color' =>  '',
			'grayscale_filter_amount' => $grayscale_filter_amount,
			'use_grayscale_filter'=> ($use_grayscale_filter === 'on' ? 'true' : 'false'),
			'included_categories' => $included_categories,
			'use_current_loop' => 'true',
			//'custom_icon' => $custom_icon,
			'add_to_calendar_button_icon'=> $add_to_calendar_button_icon,
			'add_to_calendar_button_icon_tablet'=> $add_to_calendar_button_icon_tablet,
			'add_to_calendar_button_icon_phone'=> $add_to_calendar_button_icon_phone,
			'add_to_calendar_button_icon_classes'=> $add_to_calendar_button_icon_classes,
			'virtual_event_button_icon'=>'',
			'virtual_event_button_icon_tablet'=>'',
			'virtual_event_button_icon_phone'=>'',
		   // 'add_to_calendar_button_icon_font_weight'=>$custom_icon_add_calendar[4],
			'custom_add_to_calendar_button' => $custom_add_to_calendar_button,
			'custom_virtual_event_button' => '',
			'align'           =>  '',
			'organizer_align'  =>  $organizer_align,
			'venue_align'     =>  $venue_align,
			'map_height' => $map_height_attr,
			'map_width' => $map_width_attr,
			'show_icon_label'=>$show_icon_label,
			'google_api_key_customize' =>$google_api_key_customize,
			'add_url' => 'https://www.google.com/maps/embed/v1/place?key=',
			'passed_event_notice' => $passed_event_notice == 'on' ? 'true' : 'false',

		);

	//	wp_enqueue_style('bootstrap_style', plugins_url().'/divi-event-calendar-module/D5/assets/css/bootstrap.min.css');//phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

		if ( function_exists( 'decm_event_page_is_tickets_view' ) && decm_event_page_is_tickets_view() ) {
			$page_content = function_exists( 'decm_event_page_render_tickets_orders_markup' )
				? decm_event_page_render_tickets_orders_markup()
				: '';
		} else {
			$page_content = self::decm_events_calender_gets( $attr );
		}

		$script = '<script>
						jQuery(document).ready(function(){
							jQuery(document).off("click.decmCalendar", ".diec_add_to_calendar");
							jQuery(document).on("click.decmCalendar", ".diec_add_to_calendar", function(e) {
								e.preventDefault();
								var $scope = jQuery(this).closest(".event_page_module__inner, .ecs-event-posts, .et_pb_module");
								$scope.find(".ecs-calendar_link_align").toggleClass("ecs-calendar-links-open");
							});
						});
					</script>';
		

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
								'class' => 'event_page_module__inner',
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children'          => [
								$page_content.$script,
							],
						]
					),
				],
			]
		);
	}



public  static function  decm_events_calender_gets( $atts, $conditional_tags = array(), $current_page = array() ) {
	global $paged, $post, $wp_query, $et_fb_processing_shortcode_object, $et_pb_rendering_column_content;
	
	$post_object = get_queried_object();
	$post_type   = ( $post_object instanceof WP_Post && isset( $post_object->post_type ) ) ? $post_object->post_type : '';


/**
 * Check if events calendar plugin method exists
 */
if ( !function_exists( 'tribe_get_events' ) ) {
  return 'Divi Events Calendar requires The Events Calendar to be installed and active.';
}

$output = '';

$custom_icon='';
$custom_icon_load='';
$atts = shortcode_atts( apply_filters( 'decm_events_atts', array(
	'show_data_one_line'=> 'false',
	'cat' => '',
	'month' => '',
	'limit' => 5,
	'zoom_link'=>'',
	'google_meet_link'=>'',
	'microsoft_teams_link'=>'',
	'webex_link'=>'',
	'facebook_link'=>'',
	'youtube_link'=>'',
	'stack_label_icon' => 'true',
	'show_colon'=>'true',
	'eventdetails' => 'true',
	'venue_thumb' => 'false',
	'organizer_thumb' => 'true',
	'showtime' => 'true',
	'show_end_time'=> 'true',
	'show_end_date'=> 'true',
	'show_timezone' => 'true',
	'showtitle' => 'true',
	'show_timezone_abb'=>'true',
	'show_add_calendar_button'=>'true',
	'show_ical_export'=>'true',
	'show_google_calendar'=>'true',
	'show_outlook_link'=>'true',
	'show_export_link'=>'true',
	'show_outlook_360' => 'true',
	'googlemap'=>'true',
	'zoom_link'=>'true',
	'description'=>'true',
	'time' => null,
	'past' => '',
	'event_status_notice'=>'true',
	'event_canceled_notice_text' => __( 'canceled', 'decm-divi-event-calendar-module' ),
	'event_postponed_notice_text' => __( 'postponed', 'decm-divi-event-calendar-module' ),
	'event_virtual_hybrid_notice' => 'true',
	'virtual_event_notice_text' => __( 'Virtual Event', 'decm-divi-event-calendar-module' ),
	'hybrid_event_notice_text' => __( 'Hybrid Event', 'decm-divi-event-calendar-module' ),
	'event_status_reason'=>'true',
	'event_series_name'=>'true',
	'event_series_label'=>'true',
	'event_series_icon'=>'true',
	'venue' => 'false',
	'enable_venue_link'=>'true',
	'enable_venue_website_link'=> 'true',
	'enable_location_link' => 'true',
	'custom_location_link_target' => '',
	'custom_venue_link_target' => '',
	'category_link_target' => '',
	'venue_website_link_target' => '',
	'enable_tag_links'=> '',			
	'custom_tag_link_target' => '',
	'organizer_website_link_target' => '',
	'google_link'=>'false',
	'venue_phone'=>'false',
	'venue_weburl'=>'false',
	'location' => 'false',
	'street' => 'false',
	'locality' => 'false',
	'postal' => 'false',
	'state'=>'flase',
	'country' => 'false',
	'street_comma' => 'false',
	'locality_comma' => 'false',
	'postal_comma' => 'false',
	'state_comma'=>'false',
	'country_comma' => 'false',
	'show_postal_code_before_locality'=>'false',
	'organizer' => null,
	'enable_series_link'=>'true',
	'custom_series_link_target' => '',
	'enable_organizer_link'=>'true',
	'enable_organizer_website_linkable'=>'true',
	'custom_organizer_link_target' => '', 
	'organizer_phone'=>'false',
	'organizer_email'=>'false',
	'organizer_email_linkable'=>'false',
	'organizer_weburl'=>'false',
	'price' => null,
	'show_price_ticket' => null,
	'show_rsvp_feed' => null,
	'show_rsvp_feed_respond' => '',
	'show_rsvp_feed_left' => '',
	'show_ticket_feed_respond'  => '',
	'show_ticket_feed_left'  => '',
	'weburl' => null,
	'additional_fields' => 'false',
	'additional_field_settings' => array(),
	'website_link'=>'',
	'custom_website_link_text'=>'',
	'custom_website_link_target'=>'',
	'categories' => 'false',
	'category_detail_label' => '',
	'time_detail_label' => '',
	'date_detail_label'=> '',
	'venue_detail_label' => '',
	'venue_google_map_label' => '',
	'venue_phone_label' => '',
	'venue_website_label' => '',
	'location_detail_label' => '',
	'organizer_detail_label' => '',
	'organizer_phone_label' => '',
	'organizer_email_label' => '',
	'organizer_website_label' => '',
	'price_detail_label' => '',
	'price_ticket_label'  => '',
	'rsvp_detail_label' => '',
	'tag_detail_label' => '',
	'hide_comma_tag' => 'false',
	'hide_comma_cat' => 'false',
	'website_detail_label' => '',
	'event_series_custom_label'  => '',
	'enable_category_link'=>'true',
	'event_tag' =>'false',
	'schema' => 'true',
	'message' => 'There are no upcoming %s at this time.',
	'key' => 'End Date',
	'order' => 'ASC',
	'orderby' => 'startdate',
	'viewall' => 'false',
	'excerpt' => 'false',
	'showdetail' => 'false',
	'thumb' => 'false',
	'thumbsize' => '',
	'thumbsizeOrg' => '',
	'thumbsizeVenue' => '',
	'thumbwidth' => '400',
	'thumbheight' => '400',
	'contentorder' => apply_filters( 'decm_details_order', 'venue_thumbnail,thumbnail,title, show_past_notification,description, event_series_name, date, venue, location, google_link, venue_phone, venue_weburl, organizer_thumbnail, organizer, organizer_phone, organizer_email, organizer_weburl,  categories, event_tag,  price , show_rsvp_feed , show_price_ticket, excerpt,weburl,additional_fields,googlemap,zoom_link, showdetail', $atts ),
	'event_tax' => '',
	'dateformat' => '',
	'timeformat' => '',
	'layout' => '',
	'columns' => '',
	'cards_spacing' => '',
	'blog_offset' => '',
	'button_align' => '',
	'image_align' => '',
	'event_inner_spacing' => '',
	'view_more_text' => 'View More',
	'open_toggle_background_color'=>'',
	'details_link_color'=>'',
	'details_icon_color'=>'',
	'details_label_color'=>'',
	'grayscale_filter_amount'=>'',
	'use_grayscale_filter'=>'true',
	'columns_phone' => '',
	'columns_tablet' => '',
	'act-view-more et_pb_button' => '',
	'header_level' => '',
	'included_categories' => '',
	'show_preposition'=>'false',
	'use_current_loop' => 'false',
	'custom_icon' => $custom_icon,
	'custom_icon_tablet' => '',
	'custom_icon_phone' => '',
	'custom_view_more' => '',
	'view_more_on_hover'=>'',
	'ajax_load_more_button_on_hover'=>'',
	'view_more_icon_placement'=>'',
	'ajax_load_more_button_icon_placement'=>'',
	'ajax_load_more_button_icon' => $custom_icon_load,
	'ajax_load_more_button_icon_tablet' => '',
	'ajax_load_more_button_icon_phone' => '',
	'add_to_calendar_button_icon'=>'',
	'add_to_calendar_button_icon_tablet'=>'',
	'add_to_calendar_button_icon_phone'=>'',
	'add_to_calendar_button_icon_classes'=>'',
	'add_to_calendar_button_icon_font_weight'=>'',
	'custom_add_to_calendar_button'=>'',
	'virtual_event_button_icon'=>'',
	'virtual_event_button_icon_tablet'=>'',
	'virtual_event_button_icon_phone'=>'',
	'custom_virtual_event_button' => '',
	'add_to_calendar_text'=>"Add To Calendar",
	'virtual_event_button_text'=> __( 'Watch Now', 'decm-divi-event-calendar-module' ),
	'google_calendar_text'=>"Google Calendar",
	'ical_text' =>"+ Ical Export",
	'export_link_text' => "Export .ics file",
	'outlook_link_text'=>" Outlook",
	'outlook_office_text' =>" Outlook 365",
  //  'pagination_type'=> '',
	'align'     => '',
	'organizer_align'  =>  '', 
	'venue_align'     =>  '',
	'map_height'  => '',
	'map_width'  => '',
	'show_icon_label'=>'',
	'google_api_key_customize'=>'',
	'add_url'=>'',
	'passed_event_notice' => 'false',
	

), $atts ), $atts, 'decm-events-atts' );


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

if ( !empty( $atts['dateformat'] ) ) {

	self::setDateFormat($atts['dateformat']);
	add_filter( 'tribe_date_format', array( __CLASS__, 'getDateFormat' ) );
}



if($atts['past']== 'yes'){
	$atts['order']="DESC";
}
else{
	$atts['order']="ASC";
}


$atts = apply_filters( 'decm_event_calender_atts', $atts );


//   $cat_slug = $wp_query->get_queried_object(['tribe_events_cat']);
//   $categslug = $cat_slug->slug;
//   $categId = $cat_slug->term_id;


$categslug = '';
$categId = '';
 $cat_slug = get_queried_object();
 if ($cat_slug instanceof WP_Term && isset($cat_slug->slug) && isset($cat_slug->term_id)) {
	 $categslug = $cat_slug->slug;
	 $categId = $cat_slug->term_id;
 }


$event_id = $wp_query->get_queried_object_id();

// Theme Builder can reset global $post; resolve the event ID from the request when possible.
if ( function_exists( 'decm_event_page_resolve_tickets_event_id' ) ) {
	$resolved_event_id = decm_event_page_resolve_tickets_event_id();
	if ( $resolved_event_id ) {
		$event_id = $resolved_event_id;
	}
}

// Detect a recurring event occurrence date URL, including localized bases and language prefixes:
// /event/slug/YYYY-MM-DD/ or /nl/evenement/slug/YYYY-MM-DD/
$decm_request_uri      = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
$decm_is_recurring_url = function_exists( 'decm_event_page_is_recurring_occurrence_request' )
	? decm_event_page_is_recurring_occurrence_request( $decm_request_uri )
	: (bool) preg_match( '#/(?:event|evenement)/[^/]+/(\d{4}-\d{2}-\d{2})(?:/|\?|$)#i', $decm_request_uri );
if ( ! $decm_is_recurring_url && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) get_query_var( 'eventDate' ) ) ) {
	$decm_is_recurring_url = true;
}

// Resolve the occurrence post early (Theme Builder + i18n date URLs).
$decm_occurrence_post = null;
if ( $decm_is_recurring_url && function_exists( 'decm_event_page_resolve_occurrence_post' ) ) {
	$decm_occurrence_post = decm_event_page_resolve_occurrence_post( $decm_request_uri );
	if ( $decm_occurrence_post instanceof WP_Post ) {
		$event_id  = (int) $decm_occurrence_post->ID;
		$post_type = 'tribe_events';
	}
}

$args = apply_filters( 'decm_fetch_events_atts', array(
  'post_status' => decm_event_page_query_post_statuses(),
	'posts_per_page' => $atts['limit'],
	'tax_query'=> $atts['event_tax'],//phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	'order' => $atts['order'],
	'offset' => $atts['blog_offset'],
	'start_date'   => '1900-10-01 00:01',
	'end_date'     => '3030-10-31 23:59',
	'included_categories' => $atts['included_categories'],
	
), $atts );

$is_single_event_page = ( 'tribe_events' === $post_type && $event_id )
	|| ( function_exists( 'decm_event_page_is_single_event_request' ) && decm_event_page_is_single_event_request() && $event_id )
	|| ( $decm_occurrence_post instanceof WP_Post );

// Fallback: TEC already hydrated an occurrence on the main query (Theme Builder / i18n edge cases).
if ( ! $decm_occurrence_post && $is_single_event_page && ! empty( $wp_query->posts[0] ) && $wp_query->posts[0] instanceof WP_Post
	&& 'tribe_events' === $wp_query->posts[0]->post_type ) {
	$decm_main_occ = get_post_meta( $wp_query->posts[0]->ID, '_tec_occurrence', true );
	if ( is_object( $decm_main_occ ) && ! empty( $decm_main_occ->has_recurrence ) ) {
		$decm_is_recurring_url = true;
		$decm_occurrence_post  = $wp_query->posts[0];
		$event_id              = (int) $wp_query->posts[0]->ID;
	}
}

$decm_meta_filter = null;

if ( $atts['use_current_loop'] == 'true' ) {
	if ( $is_single_event_page ) {
		$args['posts_per_page'] = 1;
		$args['ID']             = $event_id;
		// This query is already pinned to one event. Events Calendar Pro's
		// hide_subsequent_recurrences keeps only the earliest event in each Series,
		// so combining it with ID/p returns nothing for any later Series event and
		// the module falls back to the past-event notice. It also breaks provisional
		// occurrence IDs on date URLs.
		$args['hide_subsequent_recurrences'] = false;
		if ( $decm_is_recurring_url ) {
			$decm_parsed_for_args = function_exists( 'decm_event_page_parse_occurrence_request' )
				? decm_event_page_parse_occurrence_request( $decm_request_uri )
				: array( 'date' => '' );
			if ( empty( $decm_parsed_for_args['date'] ) ) {
				$decm_parsed_for_args['date'] = sanitize_text_field( (string) get_query_var( 'eventDate' ) );
			}
			if ( ! empty( $decm_parsed_for_args['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $decm_parsed_for_args['date'] ) ) {
				$args['start_date'] = $decm_parsed_for_args['date'] . ' 00:00:00';
				$args['end_date']   = $decm_parsed_for_args['date'] . ' 23:59:59';
				// tribe_get_events('ID') with provisional IDs is unreliable — use real parent ID when available.
				if ( class_exists( '\TEC\Events\Custom_Tables\V1\Models\Occurrence' ) ) {
					$args['ID'] = (int) \TEC\Events\Custom_Tables\V1\Models\Occurrence::normalize_id( $event_id );
				}
			}
		}
	}
	if ( $categslug ) {
		$args['included_categories'] = $categslug;
		unset( $atts['event_tax'] );
		$atts['event_tax'][] = array(
			'taxonomy' => 'tribe_events_cat',
			'field'    => 'term_id',
			'terms'    => $categId,
		);

		$args['tax_query'] = $atts['event_tax'];//phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}
}

// Event Page always requests a single event (limit=1). Never discover pages with
// posts_per_page => -1 — that loads every TEC event (1900–3030) into memory and
// exhausts the PHP limit on large calendars. $max_pages is unused here.

// For recurring event occurrence URLs (/event|evenement/slug/YYYY-MM-DD/), prefer TEC's
// already-hydrated occurrence post so tribe_get_start_date() can show the occurrence date.
if ( $decm_is_recurring_url && $is_single_event_page ) {
	$event_posts = array();

	// Prefer main-query tribe_events posts first (Kaleideum / standard TEC rewrite path).
	if ( ! empty( $wp_query->posts ) && is_array( $wp_query->posts ) ) {
		foreach ( $wp_query->posts as $decm_candidate ) {
			if ( $decm_candidate instanceof WP_Post && 'tribe_events' === $decm_candidate->post_type ) {
				$event_posts[] = $decm_candidate;
			}
		}
	}

	if ( empty( $event_posts ) && $decm_occurrence_post instanceof WP_Post ) {
		$event_posts[] = $decm_occurrence_post;
	}

	// Theme Builder can replace the main query; fall back to the resolved event post.
	if ( empty( $event_posts ) && $event_id ) {
		$decm_resolved_post = get_post( $event_id );
		if ( $decm_resolved_post instanceof WP_Post ) {
			$event_posts = array( $decm_resolved_post );
		}
	}

	// Build a map of provisional ID → occurrence dates from the _tec_occurrence property
	// that TEC has already attached to each post object. We'll use a filter on
	// get_post_metadata to intercept _EventStartDate / _EventEndDate calls so that
	// tribe_get_start_date() etc. return the occurrence-specific dates.
	$decm_occurrence_date_map = array();
	foreach ( $event_posts as $decm_occ_post ) {
		if ( ! ( $decm_occ_post instanceof WP_Post ) ) {
			continue;
		}
		// Use get_object_vars to avoid triggering WP_Post::__get() magic which would
		// call get_post_meta and potentially loop. If _tec_occurrence is already a real
		// property on the object (set by TEC hydration), this captures it directly.
		$decm_post_vars = get_object_vars( $decm_occ_post );
		$decm_occ_data  = $decm_post_vars['_tec_occurrence'] ?? null;
		// If not yet hydrated as a real property, try the meta (this triggers TEC's hydration filter).
		if ( ! is_object( $decm_occ_data ) ) {
			$decm_occ_data = get_post_meta( $decm_occ_post->ID, '_tec_occurrence', true );
		}
		if ( ! is_object( $decm_occ_data ) || empty( $decm_occ_data->start_date ) ) {
			continue;
		}
		$decm_start = function_exists( 'decm_event_page_normalize_occurrence_datetime' )
			? decm_event_page_normalize_occurrence_datetime( $decm_occ_data->start_date )
			: (string) $decm_occ_data->start_date;
		$decm_end = function_exists( 'decm_event_page_normalize_occurrence_datetime' )
			? decm_event_page_normalize_occurrence_datetime( $decm_occ_data->end_date ?? '' )
			: (string) ( $decm_occ_data->end_date ?? '' );
		$decm_start_utc = function_exists( 'decm_event_page_normalize_occurrence_datetime' )
			? decm_event_page_normalize_occurrence_datetime( $decm_occ_data->start_date_utc ?? $decm_start )
			: $decm_start;
		$decm_end_utc = function_exists( 'decm_event_page_normalize_occurrence_datetime' )
			? decm_event_page_normalize_occurrence_datetime( $decm_occ_data->end_date_utc ?? $decm_end )
			: $decm_end;

		if ( '' === $decm_start ) {
			continue;
		}

		$decm_occurrence_date_map[ $decm_occ_post->ID ] = array(
			'_EventStartDate'    => $decm_start,
			'_EventStartDateUTC' => $decm_start_utc,
			'_EventEndDate'      => $decm_end,
			'_EventEndDateUTC'   => $decm_end_utc,
		);

		// Also map the real post ID so tribe_get_* calls using the parent ID still resolve.
		if ( ! empty( $decm_occ_data->post_id ) && (int) $decm_occ_data->post_id !== (int) $decm_occ_post->ID ) {
			$decm_occurrence_date_map[ (int) $decm_occ_data->post_id ] = $decm_occurrence_date_map[ $decm_occ_post->ID ];
		}
	}

	// If _tec_occurrence was missing but we know the URL date, force dates from the URL day.
	if ( empty( $decm_occurrence_date_map ) && ! empty( $event_posts[0] ) && $event_posts[0] instanceof WP_Post ) {
		$decm_parsed = function_exists( 'decm_event_page_parse_occurrence_request' )
			? decm_event_page_parse_occurrence_request( $decm_request_uri )
			: array( 'date' => '' );
		if ( empty( $decm_parsed['date'] ) ) {
			$decm_parsed['date'] = sanitize_text_field( (string) get_query_var( 'eventDate' ) );
		}
		if ( ! empty( $decm_parsed['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $decm_parsed['date'] ) ) {
			$decm_url_start = $decm_parsed['date'] . ' 00:00:00';
			$decm_url_end   = $decm_parsed['date'] . ' 23:59:59';
			// Prefer real start/end times from parent meta when available.
			$decm_parent_start = get_post_meta( $event_posts[0]->ID, '_EventStartDate', true );
			$decm_parent_end   = get_post_meta( $event_posts[0]->ID, '_EventEndDate', true );
			if ( is_string( $decm_parent_start ) && preg_match( '/\d{2}:\d{2}:\d{2}$/', $decm_parent_start ) ) {
				$decm_url_start = $decm_parsed['date'] . ' ' . substr( $decm_parent_start, -8 );
			}
			if ( is_string( $decm_parent_end ) && preg_match( '/\d{2}:\d{2}:\d{2}$/', $decm_parent_end ) ) {
				$decm_url_end = $decm_parsed['date'] . ' ' . substr( $decm_parent_end, -8 );
			}
			$decm_occurrence_date_map[ $event_posts[0]->ID ] = array(
				'_EventStartDate'    => $decm_url_start,
				'_EventStartDateUTC' => $decm_url_start,
				'_EventEndDate'      => $decm_url_end,
				'_EventEndDateUTC'   => $decm_url_end,
			);
		}
	}

	if ( ! empty( $decm_occurrence_date_map ) ) {
		$decm_meta_filter = static function ( $value, $object_id, $meta_key, $single ) use ( $decm_occurrence_date_map ) {
			if ( ! isset( $decm_occurrence_date_map[ $object_id ][ $meta_key ] ) ) {
				return $value;
			}
			$v = $decm_occurrence_date_map[ $object_id ][ $meta_key ];
			return $single ? $v : array( $v );
		};
		add_filter( 'get_post_metadata', $decm_meta_filter, 5, 4 );
	}

	if ( empty( $event_posts ) ) {
		$event_posts = tribe_get_events( $args );
	}
} else {
	$event_posts = tribe_get_events( $args );
}

// Safety net: single-event pages must render exactly one block.
if ( ! empty( $args['ID'] ) && is_array( $event_posts ) && count( $event_posts ) > 1 ) {
	$event_posts = array_slice( $event_posts, 0, 1 );
}

$event_posts = apply_filters( 'decm_events_posts_fetch', $event_posts, $atts );

if ( $event_posts or apply_filters( 'decm_events_posts', false, $atts ) ) {
		
	$output = apply_filters( 'decm_start_events', $output, $event_posts, $atts );

			$excerptLength = '';
			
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


			
	$output .= apply_filters( 'decm_eventss_div', '<div class=" append_events row_equal ecs-event-list"' . 
			($atts['image_align'] == 'blog_layout' ? 'blog_layout': 'leftimage_rightdetail' ) . '">', $atts );
	$atts['contentorder'] = explode( ',', $atts['contentorder'] );

	foreach( (array) $event_posts as $post_index => $event_post ) {

		
		setup_postdata( $event_post->ID );
		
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
				$category_names[] = $atts['enable_category_link']=="true"?'<a href="'.get_category_link( $category->term_id ).'" target="'.$atts['category_link_target'].'">'.$category->name.'</a>':'<span class="ecs-categories ecs-categories_tag">'.$category->name.'</span>';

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
			  /**
			   * Show Categories of every events
			   *
			   * @author bojana
			   */

			  $tag_enable_link = $atts['enable_tag_links'] == 'true' ? '<a href="'.get_term_link( $tag->term_id ).'" target="'.esc_attr($atts['custom_tag_link_target']).'" >'.esc_attr($tag->name).'</a>' : '<span>'.esc_attr($tag->name).'</span>';
			  $tag_names[] = '<span class= "decm_tag ecs_tag_'.esc_attr($tag->slug).'" >'.$tag_enable_link.'</span>';
		  }
	  }
		
		// style="'.$eventInnerStyle.'"
		$unique_module_id = uniqid();
		$id_event = 'event_article_' . $unique_module_id . '_' . $event_post->ID;
		$event_output .= apply_filters( 'decm_events_start_tag', '<div class=" '.$columns_desktop.' '.$columns_tablet.' '.$columns_phone.' ecs-event ecs-event-posts clearfix' . implode( '', $category_slugs ) . $featured_class . apply_filters( 'decm_events_classes', '', $atts, $post ) . '" ><article id="event_article_'.$id_event.'" class="act-post et_pb_with_border"  ><div class=""  > ', $atts, $post );
	  //  $event_output .= apply_filters( 'decm_events_start_tag', '<div class=" '.$columns_desktop.' '.$columns_tablet.' '.$columns_phone.' ecs-event ecs-event-posts clearfix' . implode( '', $category_slugs ) . $featured_class . apply_filters( 'decm_events_classes', '', $atts, $post ) . '" ><article id="event_article_'.$event_post->ID.'" class="act-post et_pb_with_border"  ><div class="row"  > ', $atts, $post );
		
		// Put Values into $event_output
// 		if ( self::isValid( $atts['thumb'] ) ){
				
// 		}
// 		else{
// // 					$event_output .= '<div class="col-md-12">';
// 		}
		$image_center="";
		if($atts['align']=="center"){
			$image_center="decm-show-image-center";
		}else if($atts['align']=="left"){
			$image_center="decm-show-image-left";
		}else if($atts['align']=="right"){
			$image_center="decm-show-image-right";
		}

		$image_center_organizer="";
		if($atts['organizer_align']=="center"){
			$image_center_organizer="decm-show-image-center";
		}else if($atts['organizer_align']=="left"){
			$image_center_organizer="decm-show-image-left";
		}else if($atts['organizer_align']=="right"){
			$image_center_organizer="decm-show-image-right";
		}

		$image_center_venue="";
		if($atts['venue_align']=="center"){
			$image_center_venue="decm-show-image-center";
		}else if($atts['venue_align']=="left"){
			$image_center_venue="decm-show-image-left";
		}else if($atts['venue_align']=="right"){
			$image_center_venue="decm-show-image-right";
		}


	   $classShowDataOneLine ='';
	   $classShowDataOneLine = $atts['show_data_one_line'] == 'true' ? ' decm-show-data-display-block ' : ' ';
	   $dateTimeSeparator=tribe_get_option( 'dateTimeSeparator', ' @ ' );
	   $timeRangeSeparator=tribe_get_option( 'timeRangeSeparator', ' - ' );
	   $timeRangeSeparatorEnd=$atts['show_end_time']=="true"?tribe_get_option( 'timeRangeSeparator', ' - ' ):"";	
	  //  echo "<pre>";
	  //  print_r((new Tribe\Events\Virtual\Event_Meta)->wp_oembed_get());
	   $virtual_event_object=	tribe_get_event($event_post->ID);
	  // echo "<pre>";
	  //  print_r( tribe_get_embedded_map($event_post->ID));
	  //  print_r(get_post_meta( $event_post->ID));
	  //  echo "</pre>";
	   $start_time='';
	 $end_time ='';
	 $set_timezone='';
	 $set_timezone= $atts['show_timezone']=='true'?$atts['show_timezone_abb']=='false'?" ".Tribe__Events__Timezones::get_event_timezone_string($event_post->ID ):" ".Tribe__Events__Timezones::get_event_timezone_abbr( $event_post->ID ):"";
	 $start_time=$atts['timeformat']==''? tribe_get_start_time($event_post->ID,get_option( 'time_format' )):tribe_get_start_time($event_post->ID,$atts['timeformat']);  
	 $end_time=$atts['timeformat']==''? tribe_get_end_time($event_post->ID,get_option( 'time_format' )):tribe_get_end_time($event_post->ID,$atts['timeformat']);
	 $end_time=$atts['show_end_time']=="true"?$end_time.$set_timezone:((tribe_get_start_time($event_post->ID,get_option( 'time_format' ))== tribe_get_end_time($event_post->ID,get_option( 'time_format' )))?$end_time.$set_timezone:$set_timezone);

	 $start_date='';
	 $end_date ='';
	 $show_colon= $atts['show_colon']=="true"?":":"";
	$start_date= $atts['dateformat']==""? tribe_get_start_date( $event_post->ID,null,get_option( 'date_format' )):tribe_get_start_date( $event_post->ID,null,$atts['dateformat']);
	$end_date=$atts['dateformat']==""?$timeRangeSeparator. tribe_get_end_date($event_post->ID,null, get_option( 'date_format' )):$timeRangeSeparator.tribe_get_end_date( $event_post->ID,null,$atts['dateformat']);  
	$end_date=$atts['show_end_date']=="true"?$end_date:"";
	$showicondate ="";
	$showicontime="";
	$showicon="";
	$showlabel="";
	$showlabeldate="";
	$showlabeltime="";
	$event_stutus_tag='';
	//print_r(tribe_get_zip($event_post->ID)==null?"kk":"ll");
	$dec_country_comma=$atts['country_comma'] == "true" && $atts['location'] == "true"?", ":" ";
	$dec_locality_comma=$atts['locality_comma'] == "true" && $atts['location'] == "true"?", ":" ";
	$dec_postal_code_comma=$atts['postal_comma'] == "true" && $atts['location'] == "true"?", ":" ";
	$dec_street_comma=$atts['street_comma'] == "true" && $atts['location'] == "true"?", ":" ";
	$dec_state_comma=$atts['state_comma'] == "true" && $atts['location'] == "true"?", ":" ";
	$street = $atts['street'] === 'true' && $atts['location'] === 'true'
		? decm_format_event_location_part( tribe_get_address( $event_post->ID ), $dec_street_comma )
		: '';
	$locality_part = decm_format_event_location_part( tribe_get_city( $event_post->ID ), $dec_locality_comma );
	$locality      = $atts['locality'] === 'true' && $atts['location'] === 'true' && $locality_part !== '' ? ' ' . $locality_part : '';
	$postal_part   = decm_format_event_location_part( tribe_get_zip( $event_post->ID ), $dec_postal_code_comma );
	$postal        = $atts['postal'] === 'true' && $atts['location'] === 'true' && $atts['show_postal_code_before_locality'] === 'false' && $postal_part !== '' ? ' ' . $postal_part : '';
	$country_part  = decm_format_event_location_part( tribe_get_country( $event_post->ID ), $dec_country_comma );
	$country       = $atts['country'] === 'true' && $atts['location'] === 'true' && $country_part !== '' ? ' ' . $country_part : ''; 
	$state = '';
	if ( $atts['state'] === 'true' && $atts['location'] === 'true' ) {
		$province = function_exists( 'tribe_get_province' ) ? tribe_get_province( $event_post->ID ) : '';
		$region   = function_exists( 'tribe_get_region' ) ? tribe_get_region( $event_post ) : '';
		$state    = decm_format_event_location_part( $province, $dec_state_comma );
		if ( $state === '' ) {
			$state = decm_format_event_location_part( $region, $dec_state_comma );
		}
	}
  //  $state=$atts['state']=='true'&&$atts['location']=='true'&&tribe_get_province($event_post->ID)!==null?" ".tribe_get_province($event_post->Id):"";
	$show_postal_code_before_locality = $atts['show_postal_code_before_locality'] === 'true' && $atts['postal'] === 'true' && $atts['location'] === 'true'
		? decm_format_event_location_part( tribe_get_zip( $event_post->ID ), $dec_postal_code_comma )
		: '';   
	$time_custom_label = __('Time','decm-divi-event-calendar-module');
			  if(!empty($atts['time_detail_label'])){
					  $time_custom_label =  __($atts['time_detail_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			  }

			  $date_custom_label = __('Date','decm-divi-event-calendar-module');
			  if(!empty($atts['date_detail_label'])){
					  $date_custom_label =  __($atts['date_detail_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			  }

	$showlabeltime= ($atts['show_icon_label']=="label" || $atts['show_icon_label']=="label_icon" ) && $atts['show_data_one_line'] == 'true' ?'<span class=ecs-detail-label>'.$time_custom_label.$show_colon." </span>":"";
	$showlabeldate= ($atts['show_icon_label']=="label" || $atts['show_icon_label']=="label_icon") && $atts['show_data_one_line'] == 'true'?'<span class=ecs-detail-label>'.$date_custom_label.$show_colon." </span>":"";
	$showicontime=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']=="icon") && $atts['show_data_one_line'] == 'true' ?"eventTime-ecs-icon":"";
	$showicondate=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']=="icon") && $atts['show_data_one_line'] == 'true'?"eventDate-ecs-icon":"";
	$stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
	$custom_website_link_text=($atts['website_link']=='custom_text'&& $atts['custom_website_link_text']=="") || $atts['website_link']=='default_text'?__("View Events Website",'decm-divi-event-calendar-module'):$atts['custom_website_link_text'];
	$link_venue = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_venue_link($event_post->ID) ? tribe_get_venue_link($event_post->ID) : '', $result_venue);
	$result_venue =  isset($result_venue['href'][0]) ? sanitize_text_field( wp_unslash($result_venue['href'][0]) ) : sanitize_text_field( wp_unslash("") );
  
	$link_location = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_map_link_html($event_post->ID) ? tribe_get_map_link_html($event_post->ID) : '', $result_location);
	$result_location =  isset($result_location['href'][0]) ? sanitize_text_field( wp_unslash($result_location['href'][0]) ) : sanitize_text_field( wp_unslash("") );
	$link_venue_website = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_venue_website_link($event_post->ID) ? tribe_get_venue_website_link($event_post->ID) : '', $result_venue_website);
	$result_venue_website =  isset($result_venue_website['href'][0]) ? sanitize_text_field( wp_unslash($result_venue_website['href'][0]) ) : sanitize_text_field( wp_unslash("") );
	$organizer_website_link = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_organizer_website_link($event_post->ID) ? tribe_get_organizer_website_link($event_post->ID) : '', $result_organizer_website_link);
	$result_organizer_website_link =  isset($result_organizer_website_link['href'][0]) ? sanitize_text_field( wp_unslash($result_organizer_website_link['href'][0]) ) : sanitize_text_field( wp_unslash("") );

   

	$link_category = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_map_link_html($event_post->ID) ? tribe_get_map_link_html($event_post->ID) : '', $link_category);
	$result_category_target =  isset($link_category['href'][0]) ? sanitize_text_field( wp_unslash($link_category['href'][0]) ) : sanitize_text_field( wp_unslash("") );

	$link = preg_match_all('/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_event_website_link($event_post->ID) ? tribe_get_event_website_link($event_post->ID) : '', $result);
	$result =  isset($result['href'][0]) ? sanitize_text_field( wp_unslash($result['href'][0]) ) : sanitize_text_field( wp_unslash("") );
	$organizer_ids = tribe_get_organizer_ids();
$multiple = count( $organizer_ids ) > 1;
//  print_r($atts['website_link']);
//exit;
$get_end_time_offset =  Tribe__Events__Timezones::event_end_timestamp( $event_post->ID);

$get_current_time_offset=strtotime( gmdate('Y-m-d H:i:s')) + get_option( 'gmt_offset' ) * 3600 ;

// echo '<pre>';
// print_r(tribe_get_full_address($event_post->ID));
if($get_end_time_offset < $get_current_time_offset) {
?>
<script>
document.addEventListener("DOMContentLoaded", function(){
jQuery(".append_events").addClass("ecs-is_past_event"); 
});
</script>
<?php



if($atts['passed_event_notice'] == 'true'){
$event_output .= apply_filters( 'dec_no_events_found_message','<div class="event_passed_notice"><div class="tribe-events-notices">'.esc_html( $atts['message'] ).'</div></div>', $atts );
}

}
// print_r(tec_event_series( $event_post->ID )->guid);


$event_virtual=tribe_get_event_meta($event_post->ID,'_tribe_virtual_events_type',true)=="virtual"?'
<svg class="tribe-common-c-svgicon tribe-common-c-svgicon--virtual tribe-events-virtual-virtual-event__icon-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 26 16" style="font-size: 5px !important;margin: 0px !important;width: 24px;height: 12px;/* display: flex; */">
<g fill-rule="evenodd" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" transform="translate(1 1)">
<path d="M18 10.7333333c2.16-2.09999997 2.16-5.44444441 0-7.46666663M21.12 13.7666667c3.84-3.7333334 3.84-9.80000003 0-13.53333337M6 10.7333333C3.84 8.63333333 3.84 5.28888889 6 3.26666667M2.88 13.7666667C-.96 10.0333333-.96 3.96666667 2.88.23333333" class="tribe-common-c-svgicon__svg-stroke"></path><ellipse cx="12" cy="7" rx="2.4" ry="2.33333333" class="tribe-common-c-svgicon__svg-stroke"></ellipse></g></svg> <span  class="ecs_event_status_'.esc_attr( tribe_get_event_meta( $event_post->ID, '_tribe_virtual_events_type', true ) ).'" style="display:inline">'.esc_html( $atts['virtual_event_notice_text'] ).' </span>':"";
$event_hybrid=tribe_get_event_meta($event_post->ID,'_tribe_virtual_events_type',true)=="hybrid"?'
<svg class="tribe-common-c-svgicon tribe-common-c-svgicon--hybrid tribe-events-virtual-hybrid-event__icon-svg" viewBox="0 0 15 13" fill="none" style="width: 24px;height: 12px;" xmlns="http://www.w3.org/2000/svg">
<circle cx="3.661" cy="9.515" r="2.121" transform="rotate(-45 3.661 9.515)" stroke="#0F0F30" stroke-width="1.103"></circle><circle cx="7.54" cy="3.515" r="2.121" transform="rotate(-45 7.54 3.515)" stroke="#0F0F30" stroke-width="1.103"></circle>
<path d="M4.54 7.929l1.964-2.828" stroke="#0F0F30"></path><circle r="2.121" transform="scale(-1 1) rotate(-45 5.769 18.558)" stroke="#0F0F30" stroke-width="1.103"></circle>
<path d="M10.554 7.929L8.59 5.1" stroke="#0F0F30"></path></svg> <span  class="ecs_event_status_'.esc_attr( tribe_get_event_meta( $event_post->ID, '_tribe_virtual_events_type', true ) ).'" style="display:inline">'.esc_html( $atts['hybrid_event_notice_text'] ).' </span>':"";


$event_virtual_hybrid_notice_tag = $atts['event_virtual_hybrid_notice']=='true' && tribe_get_event_meta($event_post->ID,'_tribe_virtual_events_type', true) ?'<div  class="ecs_event_status_virtual_hybrid">'.$event_virtual.$event_hybrid.' </div>':"";
//echo $event_virtual_hybrid_notice_tag;

//print_r($atts['event_status_notice']);
//$event_stutus_tag = $atts['event_status_notice']=='true' && tribe_get_event_meta($event_post->ID,'_tribe_events_status', true)?'<div  class="ecs_event_status_'.tribe_get_event_meta($event_post->ID,'_tribe_events_status', true).'">'.__(tribe_get_event_meta($event_post->ID,'_tribe_events_status', true),'decm-divi-event-calendar-module').' </div>':"";
if(tribe_get_event_meta($event_post->ID,'_tribe_events_status', true)=="canceled" && $atts['event_status_notice']=='true'){
$event_stutus_tag = $atts['event_status_notice']=='true' && tribe_get_event_meta($event_post->ID,'_tribe_events_status', true)?'<div  class="ecs_event_status_'.esc_attr( tribe_get_event_meta( $event_post->ID, '_tribe_events_status', true ) ).'">'.esc_html( $atts['event_canceled_notice_text'] ).' </div>':"";
}

if(tribe_get_event_meta($event_post->ID,'_tribe_events_status', true)=="postponed" && $atts['event_status_notice']=='true'){
$event_stutus_tag = $atts['event_status_notice']=='true' && tribe_get_event_meta($event_post->ID,'_tribe_events_status', true)?'<div  class="ecs_event_status_'.esc_attr( tribe_get_event_meta( $event_post->ID, '_tribe_events_status', true ) ).'">'.esc_html( $atts['event_postponed_notice_text'] ).' </div>':"";
}

$event_status_reason=$atts['event_status_reason']=='true' && tribe_get_event_meta($event_post->ID,'_tribe_events_status_reason', true)?'<div  class="ecs_event_status_reason">'.esc_html( tribe_get_event_meta( $event_post->ID, '_tribe_events_status_reason', true ) ).' </div>':"";
if($atts['event_status_notice']=='true' || $atts['event_status_reason']=='true'|| tribe_get_event_meta($event_post->ID,'_tribe_events_status', true)){
$event_output .= apply_filters( 'decm_eventss_status','<div class="event_status_notices">'.$event_stutus_tag.$event_status_reason.$event_virtual_hybrid_notice_tag.'</div>', $atts );
//	$event_output .= apply_filters( 'decm_events_status_reason','<div class="event_passed_notice">'.$event_stutus_tag.'</div>', $atts );
}

// print_r(tribe_get_object($event_post->ID));
//echo $event_stutus_tag;

	if ( !empty( $atts['dateformat'] ) ) {

		$showdate=self::setDateFormat($atts['dateformat']);
		
	}
	else{
		$showdate = get_option('date_format');
	}
		$organizers_section_rendered = false;
		foreach ( apply_filters( 'decm_events_contentorder', $atts['contentorder'], $atts, $event_post ) as $contentorder ) {
			
			switch ( trim( $contentorder ) ) {
				
				case 'title':
					if ( self::isValid( $atts['showtitle'] ) ) {
					$event_output .= '<div class="col-md-'.(($atts['columns'] > 2 ? '12' : $atts['image_align'] == 'topimage_bottomdetail' || $atts['image_align'] == 'centerimage_bottomdetail' || $atts['thumb'] == 'false') ? '12' : '8').'">'.apply_filters( 'decm_events_details_start', '<'.$atts['header_level'].' class="entry-title title1 summary">', $atts, $event_post ) .apply_filters( 'decm_events_list_title_link_start', '<a href="' . tribe_get_event_link($event_post->ID) . '" rel="bookmark">', $atts, $event_post ) . apply_filters( 'decm_events_list_title', get_the_title($event_post->ID), $atts, $post ) . apply_filters( 'decm_events_list_title_link_end', '</a>', $atts, $event_post ) .apply_filters( 'decm_events_title_tag_end', '</'.$atts['header_level'].'>', $atts, $event_post );
					}	
					else{
						$event_output .= '<div class="col-md-'.(($atts['columns'] > 2 ? '12' : $atts['image_align'] == 'topimage_bottomdetail' || $atts['image_align'] == 'centerimage_bottomdetail' || $atts['thumb'] == 'false') ? '12' : '8').'">';
					}
				break;
				
				case 'title2':
					$event_output .= apply_filters( 'decm_events_details_start', '<h4 class="entry-title title2 summary">', $atts, $event_post ) .
									apply_filters( 'decm_events_list_title_link_start', '<a href="' . tribe_get_event_link($event_post->ID) . '" rel="bookmark">', $atts, $event_post ) . apply_filters( 'decm_events_list_title', get_the_title($event_post->ID), $atts, $event_post ) . apply_filters( 'decm_events_list_title_link_end', '</a>', $atts, $event_post ) .
							   apply_filters( 'decm_events_title_tag_end', '</h4>', $atts, $event_post );
				break;

					case 'description':

					   $event_output .= '<div class="decm-show-detail-center">';
					  if ( self::isValid( $atts['description'])) {
						
					  $event_output .= apply_filters( 'decm_events_details_start', '<div class="ecs-event-description">', $atts, $event_post ) .
					 				  apply_filters( 'decm_events_list_title_link_start',preg_replace('/\[\/?et_pb.*?\]/', '',self::get_content($event_post->ID,$strip_teaser = true)), $atts, $event_post ) .
								 apply_filters( 'decm_events_title_tag_end', '</div>', $atts, $event_post );
					  }
					  
					  break;

					  case 'event_series_name':
						  // Nothing is printed when the setting is off, so skip the series lookup entirely.
						  if ( ! isset( $atts['event_series_name'] ) || ( 'true' !== $atts['event_series_name'] && 'on' !== $atts['event_series_name'] ) ) {
							  break;
						  }
						  $series_post = function_exists( 'decm_get_event_series_post' ) ? decm_get_event_series_post( $event_post ) : null;
						  if ( ! ( $series_post instanceof WP_Post ) && $event_post instanceof WP_Post ) {
							  global $wpdb;
							  $real_event_id = 0;
							  if ( ! empty( $event_post->guid ) && preg_match( '/[?&]p=(\d+)/', (string) $event_post->guid, $decm_series_guid ) ) {
								  $real_event_id = (int) $decm_series_guid[1];
							  }
							  if ( $real_event_id < 1 && ! empty( $event_post->post_name ) ) {
								  $real_event_id = (int) $wpdb->get_var(
									  $wpdb->prepare(
										  "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = %s AND post_status NOT IN ('auto-draft','inherit') ORDER BY ID ASC LIMIT 1",
										  $event_post->post_name,
										  'tribe_events'
									  )
								  );
							  }
							  if ( $real_event_id > 0 && function_exists( 'decm_get_event_series_post' ) ) {
								  $series_post = decm_get_event_series_post( $real_event_id );
							  }
							  if ( ! ( $series_post instanceof WP_Post ) && $real_event_id > 0 ) {
								  if ( function_exists( 'tec_event_series' ) ) {
									  $series_post = tec_event_series( $real_event_id );
								  }
								  if ( ! ( $series_post instanceof WP_Post ) ) {
									  // Series are Events Calendar Pro only; the table is absent on free installs.
									  $series_table = function_exists( 'decm_get_series_relationships_table_name' )
										  ? decm_get_series_relationships_table_name()
										  : '';
									  if ( '' !== $series_table ) {
										  $series_id = (int) $wpdb->get_var(
											  $wpdb->prepare(
												  "SELECT series_post_id FROM {$series_table} WHERE event_post_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
												  $real_event_id
											  )
										  );
										  if ( $series_id > 0 ) {
											  $series_post = get_post( $series_id );
										  }
									  }
								  }
							  }
						  }
						  if ( $series_post instanceof WP_Post ) {

							  $series_custom_label = __('Event Series','decm-divi-event-calendar-module');
							  if(!empty($atts['event_series_custom_label'])){
								  $series_custom_label =  __($atts['event_series_custom_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
							  }
							  $showicon= ($atts['show_icon_label']==="label_icon" || $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true' ? 'diec-events-series-relationship-single-marker__icon': '';
							  $showlabel = ($atts['show_icon_label']==="label_icon" || $atts['show_icon_label'] ==="label") && $atts['show_data_one_line'] == 'true' ? '<span class="ecs-detail-label">'.$series_custom_label.$show_colon.'</span>':"";
							  $stacklabel = ($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
							  $series_title = esc_html( $series_post->post_title );
							  $enable_series_link = ( $atts['enable_series_link'] === 'true' || $atts['enable_series_link'] === 'on' )
								  ? '<a href="'.esc_url( get_permalink( $series_post ) ).'" class="diec-events-series-relationship-single-marker__title tribe-common-cta--alt" target="'.esc_attr( $atts['custom_series_link_target'] ).'"><span class="diec_series_marker__title">'.$series_title.'</span></a>'
								  : '<span class="diec_series_marker__title">'.$series_title.'</span>';
						  if ( ( $atts['event_series_name'] === 'true' || $atts['event_series_name'] === 'on' ) && ! empty( $series_post->post_title ) ) {
							  //$event_output .=  '<div>'.$showicon.$showlabel.$stacklabel.$enable_series_link.'</div>';
					  
							  $event_output .= apply_filters( 'decm_events_details_start', '<span class="'.$classShowDataOneLine.' '.$showicon.'">', $atts, $event_post ) .
											  apply_filters( 'decm_events_list_title_link_start',$showlabel.$stacklabel." ".'<span class="decm_series_name">'.$enable_series_link, $atts, $event_post ) .
											  apply_filters( 'decm_events_title_tag_end', '</span></span>', $atts, $event_post );
						  // $event_output .='<div class="diec-events-series-relationship-single-marker tribe-common"><em class="diec-events-series-relationship-single-marker__icon" aria-label="Event Series:" title="Event Series:">	
						  // <svg class="diec-common-c-svgicon tribe-common-c-svgicon--series tribe-events-series-relationship-single-marker__icon-svg" width="14" height="12" viewBox="0 0 14 12" fill="none" xmlns="http://www.w3.org/2000/svg">
						  // 	<title>Event Series</title><rect x="0.5" y="4.5" width="9" height="7"></rect><path d="M2 2.5H11.5V10"></path><path d="M4 0.5H13.5V8"></path></svg></em><span class="diec-events-series-relationship-single-marker__prefix">Event Series:	</span>
						  // '.$enable_series_link.'</div>';
						  }
						  }
						  break;
					  
				/**
				 * Show Author Name of every events
				 *
				 * @author bojana
				 */

				/**
				 * Organizer section: stack each organizer as Image → Name → Phone → Email → Website.
				 * Render once on the first organizer-related contentorder item; skip the rest.
				 */
				 case 'organizer_thumbnail':
				 case 'organizer':
				 case 'organizer_phone':
				 case 'organizer_email':
				 case 'organizer_weburl':
					if ( ! $organizers_section_rendered ) {
						$organizers_section_rendered = true;
						$event_output .= self::render_organizer_detail_blocks(
							$atts,
							$event_post,
							$classShowDataOneLine,
							$show_colon,
							$image_center_organizer
						);
					}
					break;
							  case 'categories':
								  if ( self::isValid( $atts['categories'] ) ) {
								  //	$categories = implode(', ', $category_names);
									  $categories = $atts['hide_comma_cat'] == 'false' ? implode(", ", $category_names): implode(" ", $category_names);
									  $categories_separator = ( ( $atts['show_preposition'] ?? '' ) === 'true' && ( $atts['show_data_one_line'] ?? '' ) !== 'true' && $categories ) ? ' | ' : ' ';
								  if(et_core_esc_wp( $categories )!=null){
									  $category_custom_label = __('Category','decm-divi-event-calendar-module');
									  if(!empty($atts['category_detail_label'])){
										  $category_custom_label =  __($atts['category_detail_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
									  }
									$showicon=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true'?"categories-ecs-icon":"";
									$showlabel =($atts['show_icon_label'] ==="label_icon" or $atts['show_icon_label']==="label") && $atts['show_data_one_line'] == 'true' ?'<span class=ecs-detail-label>'.$category_custom_label.$show_colon." </span>":"";
									$stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
									  $event_output .= apply_filters( 'decm_events_categories_tag_start', '<span class="'.$classShowDataOneLine.'ecs-categories '.$showicon.'">', $atts, $event_post ) .
												  et_core_intentionally_unescaped($showlabel.$stacklabel. ($atts['show_preposition'] == 'true' ? $categories_separator  : " "), 'fixed_string' ) .
												  apply_filters( 'decm_events_categories', et_core_esc_wp( $categories ), 
												  $atts, $event_post, $excerptLength ) .
												  apply_filters( 'decm_events_categories_tag_end', '</span>', $atts, $event_post );
								  }
								  else{}
							  }
								  
								  $event_output.='</div>';
								  break;
							  case 'event_tag':
								  //$event_output .= '<div class="decm-show-detail-center">';
								  if ( self::isValid( $atts['event_tag'])) {

							  // $categories_sep  =	$atts['show_preposition'] == 'true' ? $categories_separator : " ";
							  $tags = $atts['hide_comma_tag'] == 'false' ? implode(", ", $tag_names): implode(" ", $tag_names);
							  $tags_sep = ( ( $atts['show_preposition'] ?? '' ) === 'true' && ( $atts['show_data_one_line'] ?? '' ) !== 'true' && $tags )
								  ? ' | '
								  : ( ( ( $atts['show_icon_label'] ?? '' ) === 'icon' ) ? '' : ' ' );
							  // $tags_sep  =	$atts['show_preposition'] == 'true' ? $tags_separator : " ";
							  if(et_core_esc_wp( $tags )!=null){
								  $showicon= ($atts['show_icon_label'] ==="label_icon" || $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true' ? "tags-ecs-icon":"";

								  $tag_custom_label = esc_html__('Tags','decm-divi-event-calendar-module');
								  if(!empty($atts['tag_detail_label'])){
									  $tag_custom_label =  esc_html__($atts['tag_detail_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
								  }

								  $showlabel = ($atts['show_icon_label']==="label_icon" ||  $atts['show_icon_label']==="label") && $atts['show_data_one_line'] == 'true' ? '<span class=ecs-detail-label>'.esc_attr($tag_custom_label).$show_colon." </span>":"";
								  $stacklabel= ($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";

								  $event_output .= apply_filters( 'decm_events_tag_start', '<span class="'.$classShowDataOneLine.'ecs-tags '.$showicon.'">', $atts, $event_post ) .
								  et_core_intentionally_unescaped($showlabel.$stacklabel.$tags_sep, 'fixed_string' ).
										  apply_filters( 'decm_events_tags', et_core_esc_wp( $tags ), 
										  $atts, $event_post, $excerptLength ) .
										  apply_filters( 'decm_events_tag_end', '</span>', $atts, $event_post );

								  
							  }
							  else{}
							  // second case 
								  // 	if(get_the_term_list( $event_post->ID, 'post_tag',$before = '', $sep = ',', $after = '' )!=null){
								  // 		$showicon=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true'?"event-tag-ecs-icon":"";

								  // 					$tag_custom_label = __('Tags','decm-divi-event-calendar-module');
								  // if(!empty($atts['tag_detail_label'])){
								  // 				$tag_custom_label =  __($atts['tag_detail_label'],'decm-divi-event-calendar-module');
								  // }
								  // $showlabel = ($atts['show_icon_label']==="label_icon" || $atts['show_icon_label']==="label") && $atts['show_data_one_line'] == 'true' ?'<span class=ecs-detail-label>'.$tag_custom_label.$show_colon." </span>":"";
								  
								  // $sep = $atts['hide_comma_tag'] == 'false' ? ', ': ' ';
								  // 		$stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
								  // $event_output .= apply_filters( 'decm_events_details_start', '<span class="'.$classShowDataOneLine.'ecs-event-tag '.$showicon.'">', $atts, $event_post ) .
								  // 				apply_filters( 'decm_events_list_title_link_start',$showlabel.$stacklabel. " ".get_the_term_list( $event_post->ID, 'post_tag',$before = '', $sep, $after = '' ), $atts, $event_post ) .
								  // 		   apply_filters( 'decm_events_title_tag_end', '</span>', $atts, $event_post );
								  // }
							  }
								  break;

								  case 'show_rsvp_feed':
									  if ( self::isValid( $atts['show_rsvp_feed'] ) ) {
										  if (is_plugin_active('event-tickets/event-tickets.php')) {
											  // $event_link = tribe_get_event_link($event_post->ID);
											  
											  $get_event_link = tribe_get_event_link($event_post->ID);
											  $event_link = $get_event_link . '#rsvp-now';
											  
											  $rsvp_data = Tribe__Tickets__Tickets::get_ticket_counts($event_post->ID);
											  $available_rsvp = 0;
											  $unlimited_rsvp = false;
											  $rsvp__label = '';
											  if (isset($rsvp_data['rsvp'])) {
												  $available_rsvp = isset($rsvp_data['rsvp']['stock']) ? $rsvp_data['rsvp']['stock'] : 0;
												  $unlimited_rsvp = isset($rsvp_data['rsvp']['unlimited']) ? $rsvp_data['rsvp']['unlimited'] : false;
											  }
											  if (isset($rsvp_data['rsvp']['count']) && $rsvp_data['rsvp']['count'] > 0) {
												  $showicon = ($atts['show_icon_label'] === "label_icon" || $atts['show_icon_label'] === "icon") && $atts['show_data_one_line'] == 'true' ? "price-ecs-icon" : "";
												  $rsvp_custom_label = __('RSVP', 'decm-divi-event-calendar-module');
												  if (!empty($atts['rsvp_detail_label'])) {
													  $rsvp_custom_label = __($atts['rsvp_detail_label'], 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
												  }
												  $showlabel = ($atts['show_icon_label'] === "label_icon" || $atts['show_icon_label'] === "label") && $atts['show_data_one_line'] == 'true' ? '<span class=ecs-detail-label>' . $rsvp_custom_label . $show_colon . " </span>" : "";
												  $stacklabel = ($atts['stack_label_icon'] === 'true' && $atts['show_data_one_line'] === 'true') ? "<br>" : "";
												  
												  // Set RSVP label based on availability
												  if ($available_rsvp == 0) {
													  $rsvp__label =  __('Currently Full', 'decm-divi-event-calendar-module');                            
												  } elseif ($available_rsvp == -1 && $unlimited_rsvp) {
													  $rsvp__label =  __('Unlimited', 'decm-divi-event-calendar-module');                                
												  } else {
  
													  if($available_rsvp > 1 ){
														 $Place_left  =	__('Places Left', 'decm-divi-event-calendar-module');
													  }else{
														  $Place_left  =	__('Place Left', 'decm-divi-event-calendar-module');
													  }
														  
													  $spaceRespond = $atts['show_rsvp_feed_respond'] == 'true' && $atts['show_rsvp_feed_left'] == 'true' ? ' - ' : ' ';
													  $rsvp__label = esc_html($spaceRespond) . esc_html($available_rsvp) . ' ' . esc_html($Place_left);
												  }
									  
												  // Generate event output
												  $event_output .= apply_filters('decm_event_price_tag_start', '<span class="' . $classShowDataOneLine . ' ecs-price ' . $showicon . '">', $atts, $event_post) .
												  apply_filters('decm_event_price', 
													  $showlabel . $stacklabel . " " . 
													  ($available_rsvp != 0 && $atts['show_rsvp_feed_respond'] == 'true'
														  ? '<span class="decm_price"><a class="show_rsvp_feed_custom"  href="' . $event_link . '" >' . __('Respond Now', 'decm-divi-event-calendar-module') . '</a></span>' 
														  : ''
													  ), 
													  $atts, 
													  $event_post, 
													  $excerptLength
												  ). 
												  (
													  // Condition for the ticket-label span
													  ($atts['show_rsvp_feed_left'] == 'true'  ? ' <span class="ticket-label">' . $rsvp__label . '</span>' 
  : ''
													  )
												  ). 
												  apply_filters('decm_event_price_tag_end', '</span></span>', $atts, $event_post);
  
												  
											  }
										  }
									  }
								  
								  break;

								  case 'tec_after_meta_hooks':
									  if ( function_exists( 'decm_event_page_render_tribe_after_meta_hooks' ) ) {
										  $event_output .= decm_event_page_render_tribe_after_meta_hooks();
									  }
									  break;

								  case 'price':
									  if ( self::isValid( $atts['price'] ) ) {
										  if(tribe_get_cost( $event_post->ID, true )!=null){
											$showicon=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true'?"price-ecs-icon":"";
											$price_custom_label = __('Price','decm-divi-event-calendar-module');
									if(!empty($atts['price_detail_label'])){
													$price_custom_label =  __($atts['price_detail_label'],'decm-divi-event-calendar-module');
									}
									$showlabel = ($atts['show_icon_label']==="label_icon" || $atts['show_icon_label']==="label") && $atts['show_data_one_line'] == 'true' ?'<span class=ecs-detail-label>'.$price_custom_label.$show_colon." </span>":"";
											$stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
											$event_output .= apply_filters( 'decm_events_price_tag_start', '<span class=" '.$classShowDataOneLine.' ecs-price '.$showicon.'">', $atts, $event_post ) .
													 apply_filters( 'decm_events_price',$showlabel .$stacklabel. " ".'<span class="decm_price">'.tribe_get_cost( $event_post->ID, true ), $atts, $event_post, $excerptLength ) .
													 apply_filters( 'decm_events_price_tag_end', '</span></span>', $atts, $event_post );
									  }
									  //else{}
								  }
									  
									  break;

					case 'show_price_ticket':
						if (self::isValid($atts['show_price_ticket'])) {
						  // Check if the event-tickets plugin is active
						  if (is_plugin_active('event-tickets/event-tickets.php')) {
							  // $event_link = tribe_get_event_link($event_post->ID);
							  $get_event_link = tribe_get_event_link($event_post->ID);
							  $event_link = $get_event_link . '#tribe-tickets__tickets-form';
							  if (tribe_get_cost($event_post->ID, true) != null) {
								  $showicon = ($atts['show_icon_label'] === "label_icon" || $atts['show_icon_label'] === "icon") && $atts['show_data_one_line'] == 'true' ? "price-ecs-icon" : "";
								  $price_custom_label = __('Ticket', 'decm-divi-event-calendar-module');
								  if (!empty($atts['price_ticket_label'])) {
									  $price_custom_label = __($atts['price_ticket_label'], 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
								  }
								  $showlabel = ($atts['show_icon_label'] === "label_icon" || $atts['show_icon_label'] === "label") && $atts['show_data_one_line'] == 'true' ? '<span class=ecs-detail-label>' . $price_custom_label . $show_colon . " </span>" : "";
								  $stacklabel = ($atts['stack_label_icon'] === 'true' && $atts['show_data_one_line'] === 'true') ? "<br>" : "";
								  
								  $Tickets_data = Tribe__Tickets__Tickets::get_ticket_counts($event_post->ID);
								  
																	  

									  // Ensure $Tickets_data is an array and contains the 'tickets' key
									  if (is_array($Tickets_data) && isset($Tickets_data['tickets'])) {
										  if (isset($Tickets_data['tickets']['available'])) {
											  $available_tickets = $Tickets_data['tickets']['available'];
										  } else {
											  $available_tickets = 0; // Default value if 'available' is not set
										  }

										  if (isset($Tickets_data['tickets']['count'])) {
											  $total_tickets = $Tickets_data['tickets']['count'];
										  } else {
											  $total_tickets = 0; // Default value if 'count' is not set
										  }
										  
										  // Process ticket data only if tickets exist
										  if ($total_tickets > 0) {
											  $ticket__label = '';
											  $event__price = '';

											  $isPrice__free = tribe_get_cost($event_post->ID, true);
											  $raw__price = explode('–', $isPrice__free);
											  $priceArray = array_map('trim', $raw__price);

											  $is__price_exists = array_key_exists(1, $priceArray);
											  $is__price__onFirstIndex = array_key_exists(0, $priceArray);

											  if ($is__price_exists) {
												  $event__price = $priceArray[1];
											  } elseif ($is__price__onFirstIndex) {
												  $event__price = $priceArray[0];

												  if ($event__price === 'Free') {
													  $event__price = __('Free', 'decm-divi-event-calendar-module');
												  }
											  } else {
												  $event__price = __('Free', 'decm-divi-event-calendar-module');
											  }

											  if ($available_tickets == 0) {
												  $ticket__label = __('Sold Out', 'decm-divi-event-calendar-module');
											  } else {
												  if ($available_tickets == -1) {
													  $Place_left = __('Unlimited', 'decm-divi-event-calendar-module');
												  } elseif ($available_tickets > 1) {
													  $Place_left = $available_tickets . ' ' . __('Places Left', 'decm-divi-event-calendar-module');
												  } else {
													  $Place_left = $available_tickets . ' ' . __('Place Left', 'decm-divi-event-calendar-module');
												  }

												  $Purchase_Now = $atts['show_ticket_feed_respond'] == 'true'
													  ? '<a href="' . esc_url($event_link) . '" class="price_link_ticket price_link_custom__a" >' . __('Purchase Now', 'decm-divi-event-calendar-module') . '</a> '
													  : '';
												  
												  $spaceRespond = $atts['show_ticket_feed_respond'] == 'true' && $atts['show_ticket_feed_left'] == 'true' ? ' - ' : ' ';
												  $show_ticket_feed_left = $atts['show_ticket_feed_left'] == 'true' ? esc_html($Place_left) : '';

												  $ticket__label = $Purchase_Now . esc_html($spaceRespond) . ' ' . esc_html($show_ticket_feed_left);
											  }

											  $event_output .= apply_filters('decm_event_price_tag_start', '<span class=" '.$classShowDataOneLine.' ecs-price '.$showicon.'">', $atts, $event_post) .
												  apply_filters('decm_event_price', $showlabel . $stacklabel . " " . '<span class="decm_price">' . $event__price, $atts, $event_post, $excerptLength) .
												  ' <span class="ticket-label ">'.$ticket__label.'</span>' .
												  apply_filters('decm_event_price_tag_end', '</span></span>', $atts, $event_post);
										  }
									  }
									  else{
									  $event_output .= '';
								  }
									  
							  }
						  }
					  }
						
						break;	
				case 'thumbnail':
					if ( self::isValid( $atts['thumb'] ) ) {
						
						if($atts['image_align'] == 'topimage_bottomdetail' &&  ($atts['columns'] == 1 || $atts['columns'] == 2)){
							$event_output.='<div class="'.$image_center.' col-md-'.($atts['columns'] == 1 ? '12' : '12').'">';
							$thumbWidth = is_numeric($atts['thumbwidth']) ? $atts['thumbwidth'] : substr($atts['thumbwidth'],0,strlen($atts['thumbwidth']) - 2);
							$thumbHeight = is_numeric($atts['thumbheight']) ? $atts['thumbheight'] : '';
							
						
						}
						elseif($atts['image_align'] == 'centerimage_bottomdetail' &&  ($atts['columns'] == 1 || $atts['columns'] == 2)){
							$event_output.='<div class="decm-show-image-center col-md-'.($atts['columns'] == 1 ? '12' : '12').'">';
							$thumbWidth = is_numeric($atts['thumbwidth']) ? $atts['thumbwidth'] : substr($atts['thumbwidth'],0,strlen($atts['thumbwidth']) - 2);
							$thumbHeight = is_numeric($atts['thumbheight']) ? $atts['thumbheight'] : '';
						
						}

					   else{
						$event_output.='<div class="'.$image_center.' col-md-'.($atts['columns'] > 2 ? '12' : '4').'">';
						$thumbWidth = is_numeric($atts['thumbwidth']) ? $atts['thumbwidth'] : substr($atts['thumbwidth'],0,strlen($atts['thumbwidth']) - 2);
							$thumbHeight = is_numeric($atts['thumbheight']) ? $atts['thumbheight'] : '';
					   }
						
						if( !empty( $thumbWidth ) ) {
							if ( $thumb = get_the_post_thumbnail( $event_post->ID, apply_filters( 'decm_events_thumbnail_size', array( $thumbWidth, $thumbHeight ), $atts, $event_post ) ) ) {
								$event_output .= apply_filters( 'decm_events_thumbnail_link_start', '<a href="' . tribe_get_event_link($event_post->ID).'">', $atts, $event_post );
								$event_output .= apply_filters( 'decm_events_thumbnail', $thumb, $atts, $event_post );
								$event_output .= apply_filters( 'decm_events_thumbnail_link_end', '</a>', $atts, $event_post );
							}
						} else {
				  
							if ( $thumb = get_the_post_thumbnail( $event_post->ID, apply_filters( 'decm_events_thumbnail_size', array( $thumbWidth, $thumbHeight ), $atts, $event_post ) ) ) {
								$event_output .= apply_filters( 'decm_events_thumbnail_link_start', '<a href="' . tribe_get_event_link($event_post->ID) . '">', $atts, $event_post );
								$event_output .= apply_filters( 'decm_events_thumbnail', $thumb, $atts, $event_post );
								$event_output .= apply_filters( 'decm_events_thumbnail_link_end', '</a>', $atts, $event_post );
							}
						}
						$event_output.='</div>';
					}
					break;

					  case 'venue_thumbnail':
						  if ( self::isValid( $atts['venue_thumb'] ) ) {
								  
								  $venue_id = tribe_get_venue_id($event_post->ID);	
								  $event_output.='<div class="'.$image_center_venue.' col-md-'.($atts['columns'] == 1 ? '12' : '12').'">';
								  $thumbWidth = is_numeric($atts['thumbwidth']) ? $atts['thumbwidth'] : substr($atts['thumbwidth'],0,strlen($atts['thumbwidth']) - 2);
								  $thumbHeight = is_numeric($atts['thumbheight']) ? $atts['thumbheight'] : '';
								  $thumb = get_the_post_thumbnail( $venue_id, apply_filters( 'decm_events_thumbnail_size', array( $thumbWidth, $thumbHeight), $atts, $event_post ), array( 'class'=>"wp-feature-venue-image" )  );
							  
							  if( !empty( $thumbWidth ) ) {
								  if ( $thumb = get_the_post_thumbnail( $venue_id , apply_filters( 'decm_events_thumbnail_size', array( $thumbWidth, $thumbHeight ), $atts, $event_post ) , array( 'class'=>"wp-feature-venue-image" )  ) ) {
									  $event_output .= apply_filters( 'decm_events_thumbnail_link_start', '<a class="decm-venue-image-link" href="' . tribe_get_event_link($venue_id ).'">', $atts, $event_post );
									  $event_output .= apply_filters( 'decm_events_thumbnail', $thumb, $atts, $event_post );
									  $event_output .= apply_filters( 'decm_events_thumbnail_link_end', '</a>', $atts, $event_post );
								  }
							  } else {
						
								  if ( $thumb = get_the_post_thumbnail( $venue_id , apply_filters( 'decm_events_thumbnail_size', array( $thumbWidth, $thumbHeight ), $atts, $event_post ), array( 'class'=>"wp-feature-venue-image" )  ) ) {
									  $event_output .= apply_filters( 'decm_events_thumbnail_link_start', '<a class="decm-venue-image-link" href="' . tribe_get_event_link($venue_id) . '">', $atts, $event_post );
									  $event_output .= apply_filters( 'decm_events_thumbnail', $thumb, $atts, $event_post );
									  $event_output .= apply_filters( 'decm_events_thumbnail_link_end', '</a>', $atts, $event_post );
								  }
							  }
							  $event_output.='</div>';
						  }
						  break;

				case 'excerpt':
					if ( self::isValid( $atts['excerpt'] ) ) {
						
						$excerptLength = is_numeric( $atts['excerpt'] ) ? intval( $atts['excerpt'] ) : 100;
						if(self::get_excerpt($event_post,$excerptLength )!=null){
						$event_output .= apply_filters( 'decm_events_excerpt_tag_start', '<p class="'.$classShowDataOneLine.' ecs-excerpt">', $atts, $event_post ) .
								   apply_filters( 'decm_events_excerpt', self::get_excerpt($event_post, $excerptLength ), $atts, $event_post, $excerptLength ) .
								   apply_filters( 'decm_events_excerpt_tag_end', '</p>', $atts, $event_post );
					}
					//else{}
				}
					
					break;
				
				case 'weburl':
					if ( self::isValid( $atts['weburl'] ) ) {
						if ( tribe_get_event_website_link($event_post)!=null){
						  $showicon=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true'?"weburl-ecs-icon":"";
						  $website_custom_label = __('Website','decm-divi-event-calendar-module');
							  if(!empty($atts['website_detail_label'])){
								  $website_custom_label =  __($atts['website_detail_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
							  }
							  $showlabel = ($atts['show_icon_label']==="label_icon" || $atts['show_icon_label'] ==="label") && $atts['show_data_one_line'] == 'true' ? '<span class=ecs-detail-label>'.$website_custom_label.$show_colon." </span>":"";
						  $stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
						  $event_output .='<div class="decm-show-detail-center">'. apply_filters( 'decm_events_weburl_tag_start', '<p class="'.$classShowDataOneLine.' ecs-weburl '.$showicon.'">', $atts, $event_post ) .
								   apply_filters( 'decm_events_weburl',$showlabel.$stacklabel." ", $atts, $event_post) .
								   apply_filters( 'decm_events_weburl',($atts['website_link']=='custom_text' || $atts['website_link']=='default_text') ?'<a href="'.$result.'" target="'.$atts['custom_website_link_target'].'">'.$custom_website_link_text.'</a>':'<a href="'.$result.'" target="'.$atts['custom_website_link_target'].'">'.tribe_get_event_website_url($event_post->ID).'</a>', $atts, $event_post) .
								   apply_filters( 'decm_events_weburl_tag_end', '</p>', $atts, $event_post ).
								   apply_filters( 'decm_events_weburl_tag_end', '</div>', $atts, $event_post );
					}
					//else{}'custom_website_link_text'website_link
				}
					
					//$event_output.='</div></br>';
					break;

				case 'additional_fields':
					if ( self::isValid( $atts['additional_fields'] ?? '' ) && function_exists( 'decm_get_event_additional_fields' ) ) {
						$fields = decm_get_event_additional_fields( $event_post->ID );
						if ( ! empty( $fields ) ) {
							$event_output .= '<div class="decm-show-detail-center">';
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in decm_render_event_additional_fields().
							$event_output .= decm_render_event_additional_fields(
								$fields,
								decm_additional_fields_render_args_from_module_atts(
									$atts,
									$atts['additional_field_settings'] ?? array()
								)
							);
							$event_output .= '</div>';
						}
					}
					break;

					case 'date':
					  $event_output .= '<div class="decm-show-detail-center">';
					  //if ( self::isValid( $atts['eventdetails'] ) ) {
						  $stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
						  if($atts['showtime']== 'true'){
						  
						  if($atts['show_data_one_line'] == 'true'){	
							  //	if($atts['show_icon_label']=="label" && $atts['show_data_one_line'] == 'true'){$showlabeldate="<span class=ecs-detail-label>Date: </span>";$showlabeltime="<span class=ecs-detail-label>Time: </span>";}
						  //elseif($atts['show_icon_label']=="icon" && $atts['show_data_one_line'] == 'true'){$showicondate="eventDate-ecs-icon"; $showicontime="eventTime-ecs-icon"; }
						  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))!= tribe_get_end_time($event_post->ID,get_option( 'time_format' )))
			  {       if($atts['eventdetails']== 'true'){
						  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',$showlabeldate.	$stacklabel.'<span class="decm_date">'." ".$start_date, $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span></span>', $atts, $event_post );
			  }
						  if(!is_null(tribe_get_start_time($event_post->ID))){
						  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details', ( $atts['show_preposition'] == 'true' ) ? $showlabeltime . $stacklabel . ' ' . $dateTimeSeparator . ' ' . decm_event_page_wrap_time_details( $start_time . $timeRangeSeparatorEnd . $end_time ) : $showlabeltime . $stacklabel . ' ' . decm_event_page_wrap_time_details( $start_time . $timeRangeSeparatorEnd . $end_time ), $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );}
			  }
			  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))== tribe_get_end_time($event_post->ID,get_option( 'time_format' )))
			  {           if($atts['eventdetails']== 'true'){
						  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',$showlabeldate.$stacklabel.'<span class="decm_date">'." ".$start_date, $atts, $event_post ) .
						  //apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span></span>', $atts, $event_post );
			  }
						  if(!is_null(tribe_get_start_time($event_post->ID))){
						  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
						  //apply_filters( 'decm_events_list_details', ($atts['show_preposition'] == 'true') ?" @ ".$start_time : $start_time, $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details', ( $atts['show_preposition'] == 'true' ) ? $showlabeltime . $stacklabel . ' ' . decm_event_page_wrap_time_details( $dateTimeSeparator . $end_time ) : $showlabeltime . $stacklabel . decm_event_page_wrap_time_details( $end_time ), $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
						  }
			  }
			  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))!= tribe_get_end_time($event_post->ID,get_option( 'time_format' )))
			  { 
				  if($atts['eventdetails']== 'true'){
						  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',$showlabeldate.$stacklabel.'<span class="decm_date">'." ".$start_date, $atts, $event_post ) .
						  //apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span></span>', $atts, $event_post );
			  }
						  if(!is_null(tribe_get_start_time($event_post->ID))){
						  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details', ( $atts['show_preposition'] == 'true' ) ? $showlabeltime . $stacklabel . $dateTimeSeparator . ' ' . decm_event_page_wrap_time_details( $start_time . $timeRangeSeparatorEnd . $end_time ) : $showlabeltime . $stacklabel . ' ' . decm_event_page_wrap_time_details( $start_time . $timeRangeSeparatorEnd . $end_time ), $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
					  }
			  }
			  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))== tribe_get_end_time($event_post->ID,get_option( 'time_format' )))
			  {
				  if($atts['eventdetails']== 'true'){
						  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',$showlabeldate.$stacklabel.'<span class="decm_date">'.$start_date, $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span></span>', $atts, $event_post );
				  }
						  if(!is_null(tribe_get_start_time($event_post->ID))){
						  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details', ( $atts['show_preposition'] == 'true' ) ? $showlabeltime . $stacklabel . decm_event_page_wrap_time_details( $dateTimeSeparator . $start_time . $timeRangeSeparatorEnd . $end_time ) : $showlabeltime . $stacklabel . decm_event_page_wrap_time_details( $start_time . $timeRangeSeparatorEnd . $end_time ), $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
						  }
			  }
			  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&(is_null(tribe_get_start_time($event_post->ID,get_option( 'time_format' )))&& is_null(tribe_get_end_time($event_post->ID,get_option( 'time_format' )))))
			  {	
							  
			  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
			  apply_filters( 'decm_events_list_details', $showlabeltime . $stacklabel . ' ' . decm_event_page_wrap_time_details( __( 'All Day Event', 'decm-divi-event-calendar-module' ) ), $atts, $event_post ) .
			  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );			
						  
			  }
			  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&(is_null(tribe_get_start_time($event_post->ID,get_option( 'time_format' )))&& is_null(tribe_get_end_time($event_post->ID,get_option( 'time_format' )))))
			  {	
							  
			  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
			  apply_filters( 'decm_events_list_details', $showlabeltime . $stacklabel . ' ' . decm_event_page_wrap_time_details( __( 'All Day Event', 'decm-divi-event-calendar-module' ) ), $atts, $event_post ) .
			  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );				
			  }

		  }
						  
						  elseif($atts['show_data_one_line']=="false"){
							  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))!= tribe_get_end_time($event_post->ID,get_option( 'time_format' ))){
								  if($atts['eventdetails']== 'true'){
						  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time decm_date">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								  }
							  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time decm_time">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',($atts['show_preposition'] == 'true') ? $dateTimeSeparator .$start_time:" ".$start_time,  $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );	
						  if($atts['eventdetails']== 'true'){
						  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time decm_time">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
						  }
						  $event_output.=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time decm_time">', $atts, $event_post ) .
						  apply_filters( 'decm_events_list_details',($atts['show_preposition'] == 'true') ?$dateTimeSeparator .$end_time:" ".$end_time,  $atts, $event_post ) .
						  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
						  }
						  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))== tribe_get_end_time($event_post->ID,get_option( 'time_format' ))){
							  if($atts['eventdetails']== 'true'){
							  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time decm_date">', $atts, $event_post ) .
							  apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
							  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
							  }
							  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time decm_time">', $atts, $event_post ) .
							  apply_filters( 'decm_events_list_details',($atts['show_preposition'] == 'true') ? $dateTimeSeparator .$end_time:" ".$end_time,  $atts, $event_post ) .
							  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
							  }
							  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))== tribe_get_end_time($event_post->ID,get_option( 'time_format' ))){
								  if($atts['eventdetails']== 'true'){
								  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time decm_time">', $atts, $event_post ) .
								  apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
								  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								  }
									  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time decm_time">', $atts, $event_post ) .
								  apply_filters( 'decm_events_list_details',($atts['show_preposition'] == 'true') ? " $dateTimeSeparator ".$start_time:" ".$start_time,  $atts, $event_post ) .
								  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );	
								  if($atts['eventdetails']== 'true'){
								  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time decm_time">', $atts, $event_post ) .
								  apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
								  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								  }
								  $event_output.=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time decm_time">', $atts, $event_post ) .
								  apply_filters( 'decm_events_list_details',($atts['show_preposition'] == 'true') ?  $dateTimeSeparator .$end_time:" ".$end_time,  $atts, $event_post ) .
								  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								  }
								  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&tribe_get_start_time($event_post->ID,get_option( 'time_format' ))!= tribe_get_end_time($event_post->ID,get_option( 'time_format' ))){
									  if($atts['eventdetails']== 'true'){
									  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time decm_date">', $atts, $event_post ) .
									  apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
									  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
									  }
										  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time decm_time">', $atts, $event_post ) .
									  apply_filters( 'decm_events_list_details', ( $atts['show_preposition'] == 'true' ) ? $dateTimeSeparator . decm_event_page_wrap_time_details( $start_time . $timeRangeSeparatorEnd . $end_time ) : decm_event_page_wrap_time_details( $start_time . $timeRangeSeparatorEnd . $end_time ), $atts, $event_post ) .
									  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
									  }
									  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&(is_null(tribe_get_start_time($event_post->ID,get_option( 'time_format' )))&& is_null(tribe_get_end_time($event_post->ID,get_option( 'time_format' )))))
									  {	
													  
									  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
									  apply_filters( 'decm_events_list_details', $showlabeltime.$stacklabel.' '.'<span class="decm_time">'.__('All Day Event','decm-divi-event-calendar-module') , $atts, $event_post ) .
									  apply_filters( 'decm_events_date_tag_end', '</span></span>', $atts, $event_post );			
												  
									  }
									  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))&&(is_null(tribe_get_start_time($event_post->ID,get_option( 'time_format' )))&& is_null(tribe_get_end_time($event_post->ID,get_option( 'time_format' )))))
									  {	
													  
									  $event_output .=apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventTime duration time '.$showicontime.'">', $atts, $event_post ) .
									  apply_filters( 'decm_events_list_details', $showlabeltime.$stacklabel.' '.'<span class="decm_time">'.__('All Day Event','decm-divi-event-calendar-module') , $atts, $event_post ) .
									  apply_filters( 'decm_events_date_tag_end', '</span></span>', $atts, $event_post );				
									  }
						  }
					  }
						  elseif($atts['showtime']=="false"){
							  if($atts['eventdetails']== 'true'){
						  if($atts['show_data_one_line'] == 'true'){
							  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))){
							  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
							  apply_filters( 'decm_events_list_details',$showlabeldate.$stacklabel.'<span class="decm_date">'.$start_date, $atts, $event_post ) .
							  apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
							  apply_filters( 'decm_events_date_tag_end', '</span></span>', $atts, $event_post );
							  }
							  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))){
								  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time '.$showicondate.'">', $atts, $event_post ) .
								  apply_filters( 'decm_events_list_details',$showlabeldate.$stacklabel.'<span class="decm_date">'.$start_date, $atts, $event_post ) .
								  apply_filters( 'decm_events_date_tag_end', '</span></span>', $atts, $event_post );
								  }
							  }
							  
							  elseif($atts['show_data_one_line']=="false"){
								  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) != tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))){
							  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time decm_date">', $atts, $event_post ) .
							  apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
							  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post ).
							   apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time decm_date">', $atts, $event_post ) .
							  apply_filters( 'decm_events_list_details',$end_date, $atts, $event_post ) .
							  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
							  }
							  if(tribe_get_start_date( $event_post->ID,null,  get_option( 'date_format' )) == tribe_get_end_date( $event_post->ID,null,  get_option( 'date_format' ))){
								  $event_output .= apply_filters( 'decm_events_date_tag_start', '<span class="'.$classShowDataOneLine.'ecs-eventDate duration time decm_date">', $atts, $event_post ) .
								  apply_filters( 'decm_events_list_details',$start_date, $atts, $event_post ) .
								  apply_filters( 'decm_events_date_tag_end', '</span>', $atts, $event_post );
								  }
							  }
						  }
						  }
					  
					  //}
					  // $event_output.='</div>';
					  break;
					

				case 'venue':
					if ( self::isValid( $atts['venue'] ) and function_exists( 'tribe_has_venue' ) and tribe_has_venue($event_post->ID) ) {
						if(tribe_get_venue($event_post->ID)!=null){
						  $showicon=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true'?"venue-ecs-icon":"";
						  $venue_custom_label = __('Venue','decm-divi-event-calendar-module');
							  if(!empty($atts['venue_detail_label'])){
								  $venue_custom_label =  __($atts['venue_detail_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
							  }
					  $showlabel = ($atts['show_icon_label'] ==="label" || $atts['show_icon_label']==="label_icon" ) && $atts['show_data_one_line'] == 'true' ?'<span class=ecs-detail-label>'.$venue_custom_label.$show_colon." </span>":"";
						  $stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";

						  $enable_venue_link =$atts['enable_venue_link']=="true"?'<a href="'.$result_venue.'" target="'.$atts['custom_venue_link_target'].'">'.tribe_get_venue($event_post->ID).'</a>':tribe_get_venue($event_post->ID);
						  $event_output .= apply_filters( 'decm_events_venue_tag_start', '<span class="'.$classShowDataOneLine.'ecs-venue duration venue '.$showicon.'">', $atts, $event_post ) .

								   apply_filters( 'decm_events_venue_at_text',($atts['show_preposition'] == 'true' ? $showlabel.$stacklabel.'<span class="decm_venue"> <em>'.__('at','decm-divi-event-calendar-module').'</em>' :$showlabel.$stacklabel ), $atts, $event_post ) .

								   apply_filters( 'decm_events_list_venue',$atts['show_preposition'] == 'false' ?'<span class="decm_venue">' ." ". $enable_venue_link:" ". $enable_venue_link, $atts, $event_post ) .
								   apply_filters( 'decm_events_venue_tag_end', '</span></span>', $atts, $event_post );		   
						 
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

				  //	$organizer_id = tribe_get_organizer_id($event_post->ID);

				  // $organizer_id = tribe_get_organizer_id($event_post->ID);
				  // $image_html = get_the_post_thumbnail( $organizer_id, 'medium' );
			  
				  // echo $image_html;
					
					if ( self::isValid( $atts['location'] ) and function_exists( 'tribe_has_venue' ) and tribe_has_venue($event_post->ID) ) {
						if(tribe_get_full_address($event_post->ID) !="<span class=\"tribe-address\">\n\n\n\n\n\n\n</span>\n" ){

						  
						  $showicon=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true'?"event-location-ecs-icon":"";
						  $location_custom_label = __('Location','decm-divi-event-calendar-module');
							  if(!empty($atts['location_detail_label'])){
								  $location_custom_label =  __($atts['location_detail_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
							  }
						  $showlabel = ($atts['show_icon_label']==="label_icon" ||  $atts['show_icon_label']==="label") && $atts['show_data_one_line'] == 'true' ? '<span class=ecs-detail-label>'.$location_custom_label.$show_colon." </span>":"";
						  $stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
						  $enable_location_link = $atts['enable_location_link']=="true" ?'<a href="'.$result_location.'" target="'.$atts['custom_location_link_target'].'">':" ";
						  $enable_location_link_last = $atts['enable_location_link']=="true" ? '</a>': " ";

						  $event_output .= apply_filters( 'decm_events_venue_tag_start', '<span class="'.$classShowDataOneLine.'ecs-location duration venue '.$showicon.'">'.$showlabel.$stacklabel, $atts, $event_post ) .
								   apply_filters( 'decm_events_list_location_int_tag_start', '<span class="decm_location">'.$enable_location_link.'<em> ', $atts, $event_post ) .
								   apply_filters( 'decm_events_venue_in_text',( $atts['show_preposition']=='true'?__('in','decm-divi-event-calendar-module'):''), $atts, $event_post ) .
								   apply_filters( 'decm_events_list_location_int_tag_end', ' </em>', $atts, $event_post ) .
								   apply_filters( 'decm_events_list_location',($atts['show_data_one_line'] =='false'? $street.$show_postal_code_before_locality.$locality.$state.$postal.$country : str_replace('<br>','',$street.$show_postal_code_before_locality.$locality.$state.$postal.$country)), $atts, $event_post)  .	
								   apply_filters( 'decm_events_venue_tag_end', '</span>'.$enable_location_link_last.'</span>', $atts, $event_post );
					}
					// else{}
					}
					
					break;
					case 'google_link':
					  //$event_output .= '<div class="decm-show-detail-center">';	  
					  if ( self::isValid( $atts['google_link'])) {	
						  if(tribe_get_map_link_html($event_post->ID)!=null){
							  $showicon=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true'?"google-link-ecs-icon":"";
							  $venue_google_map_label = __('Venue Google Map Link','decm-divi-event-calendar-module');
						  if(!empty($atts['venue_google_map_label'])){
							  $venue_google_map_label =  __($atts['venue_google_map_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
						  }

							  $showlabel =($atts['show_icon_label'] ==="label_icon" or $atts['show_icon_label']==="label") && $atts['show_data_one_line'] == 'true' ?'<span class=ecs-detail-label>'.$venue_google_map_label.$show_colon." </span>":"";
							  $stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
						  $event_output .= apply_filters( 'decm_events_details_start',get_post_meta( $event_post->ID, '_EventShowMapLink', true )=="1"? '<span class="'.$classShowDataOneLine.'ecs-venue-google-link '.$showicon.'">':"", $atts, $event_post ) .
									  apply_filters( 'decm_events_list_title_link_start',$showlabel.$stacklabel." ".'<span class="decm_venue_google_link">'.tribe_get_map_link_html( $event_post->ID ), $atts, $event_post ) .
								 apply_filters( 'decm_events_title_tag_end', '</span></span>', $atts, $event_post );
					  }}
					  break;
					case 'venue_phone':
					  //$event_output .= '<div class="decm-show-detail-center">';
					  if ( self::isValid( $atts['venue_phone'])) {
						  if(tribe_get_phone($event_post->ID)!=null){
							  $showicon=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true'?"venue-phone-ecs-icon":"";
							  $venue_phone_label = __('Venue Phone','decm-divi-event-calendar-module');
							  if(!empty($atts['venue_phone_label'])){
								  $venue_phone_label =  __($atts['venue_phone_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
							  }
					  $showlabel = ($atts['show_icon_label'] ==="label" || $atts['show_icon_label']==="label_icon" ) && $atts['show_data_one_line'] == 'true' ?'<span class=ecs-detail-label>'.$venue_phone_label.$show_colon." </span>":"";
							  $stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";

					  // $event_output .= apply_filters( 'decm_events_details_start', '<span class="'.$classShowDataOneLine.'ecs-venue-phone '.$showicon.'">', $atts, $event_post ) .
					  // 				apply_filters( 'decm_events_list_title_link_start',$showlabel.$stacklabel." ".'<span class="decm_venue_phone">'.tribe_get_phone($event_post->ID), $atts, $event_post ) .
					  // 		   apply_filters( 'decm_events_title_tag_end', '</span></span>', $atts, $event_post );


					  $event_output .= apply_filters(
						  'decm_events_title_details',
						  '<span class="' . $classShowDataOneLine . ' ecs-venue-phone ' . $showicon . '">',
						  $atts,
						  $event_post
					  ) . apply_filters(
						  'decm_organizer_phone_start',
						  $showlabel . $stacklabel . " " . '<span class="decm_venue_phone">
							  <span class="venue-phone-number-desktop"><a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', (string) tribe_get_phone( $event_post->ID ) ) ) . '">' . esc_html( tribe_get_phone( $event_post->ID ) ) . '</a></span>
							  <span class="venue-phone-number-mobile"><a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', (string) tribe_get_phone( $event_post->ID ) ) ) . '">' . esc_html( tribe_get_phone( $event_post->ID ) ) . '</a></span>
						  </span>',
						  $atts,
						  $event_post
					  ) . apply_filters(
						  'decm_organizer_phone_end',
						  '</span></span>',
						  $atts,
						  $event_post
					  );
					  
					  
					  }}
					  break;
					  case 'venue_weburl':
						  //$event_output .= '<div class="decm-show-detail-center">';
						  if ( self::isValid( $atts['venue_weburl'])) {
							  if(tribe_get_venue_website_link($event_post->ID)!=null){
								  $showicon=($atts['show_icon_label']==="label_icon" or $atts['show_icon_label']==="icon") && $atts['show_data_one_line'] == 'true'?"venue-weburl-ecs-icon":"";
								  $venue_website_label = __('Venue Website','decm-divi-event-calendar-module');
							  if(!empty($atts['venue_website_label'])){
								  $venue_website_label =  __($atts['venue_website_label'],'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
							  }
								  $showlabel = ($atts['show_icon_label'] ==="label" || $atts['show_icon_label']==="label_icon" ) && $atts['show_data_one_line'] == 'true' ?'<span class=ecs-detail-label>'.$venue_website_label.$show_colon." </span>":"";
								  $stacklabel=($atts['stack_label_icon']==='true' && $atts['show_data_one_line']==='true')?"<br>":"";
							  //	$enable_venue_web_link = '<a href="'.$result_venue_website.'" target="'.$atts['venue_website_link_target'].'">'.__('View Venue Website','decm-divi-event-calendar-module').'</a>';
								  $enable_venue_web_link =$atts['enable_venue_website_link']=="true"?'<a href="'.$result_venue_website.'" target="'.$atts['venue_website_link_target'].'">'.__('View Venue Website','decm-divi-event-calendar-module').'</a>': '<a>'.__('View Venue Website','decm-divi-event-calendar-module').'</a>';
												  
						  $event_output .= apply_filters( 'decm_events_details_start', '<span class="'.$classShowDataOneLine.'ecs-venue-weburl '.$showicon.'">', $atts, $event_post ) .
										  apply_filters( 'decm_events_list_title_link_start',$showlabel.$stacklabel." ".'<span class="decm_venue_weburl">'.$enable_venue_web_link, $atts, $event_post ) .
									 apply_filters( 'decm_events_title_tag_end', '</span></span>', $atts, $event_post );
						  }}
						  break;
				/**
				 * Show categories of every events
				 *
				 * @author bojana
				 */
			   
				   case 'addcalendarbutton': 
					  if ( self::isValid( $atts['show_add_calendar_button']) ) {
						  if($atts['show_add_calendar_button']=='true'){
						  $button_classes ="act-add_to_calendar et_pb_button";
						  if ( ! empty( $atts['add_to_calendar_button_icon_classes'] ) ) {
							  $button_classes .= ' ' . trim( $atts['add_to_calendar_button_icon_classes'] );
						  } else {
							  $button_classes = ($atts['custom_add_to_calendar_button'] == 'on') ? $button_classes." et_pb_custom_button_icon " : $button_classes;
						  }
						  $show_left_right=$atts['columns']=="1" ?"col-md-6":"";
						  $event_output .= apply_filters( 'decm_events_showcalendar_tag_start', '<p class="diec_add_to_calendar et_pb_button_wrapper  '.(( self::isValid( $atts['excerpt'] ) ) ? 'mb-2 mr-3' : 'mt-3 mb-2 mr-3').'" >', $atts, $event_post ) .
										  apply_filters( 'decm_events_list_showcalendar_link_start', '<a  class="'.$button_classes.' " href=""  rel="bookmark"  data-icon="'.esc_attr( $atts['add_to_calendar_button_icon'] ).'" data-icon-tablet="'.esc_attr( $atts['add_to_calendar_button_icon_tablet'] ).'" data-icon-phone="'.esc_attr( $atts['add_to_calendar_button_icon_phone'] ).'">', $atts, $event_post ) . apply_filters( 'decm_events_list_title', $atts['add_to_calendar_text'], $atts, $event_post ) . apply_filters( 'decm_events_list_showdcalendar_link_end', '</a>', $atts, $event_post ) .
								  apply_filters( 'decm_events_showcalendar_tag_end', '</p>', $atts, $event_post );
					  }}
					  //$event_output.='</div>';
					  break;
				/**
				 * Show more in detail of every events
				 *
				 * @author bojana
				 */
				case 'showcalendar':
				  if( $atts['show_add_calendar_button']=='true'){
				  $event_output .='<div class= "ecs-calendar_link_align">';
				  }
				  if ( self::isValid( $atts['show_google_calendar']) ) {
					  if($atts['show_google_calendar']=='true' && $atts['show_add_calendar_button']=='true'){ 
					  $button_classes ="act-google_calendar";
					  $show_left_right=$atts['columns']=="1" ?"col-md-4":"";
					  $event_output .= apply_filters( 'decm_events_showcalendar_tag_start', '<p class="ecs-show_calendar '.$show_left_right. '  '.(( self::isValid( $atts['excerpt'] ) ) ? 'mb-2 mr-3' : 'mt-3 mb-2 mr-3').'" >', $atts, $event_post ) .
									  apply_filters( 'decm_events_list_showcalendar_link_start', '<a class="'.$button_classes.' " target="_blank" href="' . Tribe__Events__Main::instance()->esc_gcal_url( tribe_get_gcal_link($event_post->ID) ) . '" rel="bookmark">', $atts, $event_post ) . apply_filters( 'decm_events_list_title', $atts['google_calendar_text'], $atts, $event_post ) . apply_filters( 'decm_events_list_showdcalendar_link_end', '</a>', $atts, $event_post ) .
							  apply_filters( 'decm_events_showcalendar_tag_end', '</p>', $atts, $event_post );
				  }}
				  //$event_output.='</div>';
				  break;
					case 'showical':
						if ( self::isValid( $atts['show_ical_export']) ) {
							if($atts['show_ical_export']=='true' && $atts['show_add_calendar_button']=='true'){
							$button_classes ="act-ical-export";
							$show_left_right=$atts['columns']=="1" ?"col-md-4":"";
							$event_output .= apply_filters( 'decm_events_showical_tag_start', '<p class="ecs-showical-export '.$show_left_right.' '.(( self::isValid( $atts['excerpt'] ) ) ? 'mb-2 mr-3' : 'mt-3 mb-2 mr-3').'" >', $atts, $event_post ) .
											apply_filters( 'decm_events_list_showical_link_start', '<a class="'.$button_classes.' " target="_blank"  href="'.str_replace( [ 'http://', 'https://' ], 'webcal://', tribe_get_single_ical_link($event_post->ID) ).'" rel="bookmark" >', $atts, $event_post ) . apply_filters( 'decm_events_list_title', $atts['ical_text'], $atts, $event_post ) . apply_filters( 'decm_events_list_showical_link_end', '</a>', $atts, $event_post ) .
									apply_filters( 'decm_events_showical_tag_end', '</p>', $atts, $event_post );
						}}
					break;

					case 'showexport':
					  if ( self::isValid( $atts['show_export_link']) ) {
						  if($atts['show_export_link']=='true' && $atts['show_add_calendar_button']=='true'){
						  $button_classes ="act-export-ics";
						  $show_left_right=$atts['columns']=="1" ?"col-md-4":"";
						  $event_output .= apply_filters( 'decm_events_showexport_tag_start', '<p class="ecs-export-ics '.$show_left_right.' '.(( self::isValid( $atts['excerpt'] ) ) ? 'mb-2 mr-3' : 'mt-3 mb-2 mr-3').'" >', $atts, $event_post ) .
										  apply_filters( 'decm_events_list_showexport_link_start', '<a class="'.$button_classes.' " target="_blank"  href="'.tribe_get_event_link($event_post->ID).'?ical=1" rel="bookmark" >', $atts, $event_post ) . apply_filters( 'decm_events_list_title', $atts['export_link_text'], $atts, $event_post ) . apply_filters( 'decm_events_list_showexport_link_end', '</a>', $atts, $event_post ) .
								  apply_filters( 'decm_events_showexport_tag_end', '</p>', $atts, $event_post );
					  }}
				  break;

				case 'showoutlook':
				  if ( self::isValid( $atts['show_outlook_link']) || self::isValid( $atts['show_outlook_360']) ) {
					  if(($atts['show_outlook_link']=='true' ||  $atts['show_outlook_360'] == 'true' )&& $atts['show_add_calendar_button']=='true'){
						  $addressOutlook=tribe_get_address($event_post->ID)!=""?"=".str_replace( [ ' '], '%20',tribe_get_address($event_post->ID)):"";
					  //	$postContentOutlook=$event_post->post_content!=""?"=".strip_tags( $event_post->post_content, '<p>' ):"";
						  $postContentOutlook=$event_post->post_content!=""?"=".rawurlencode(strip_tags( $event_post->post_content, '<p>' )):"";
						  //print_r(preg_replace('/\[\/?et_pb.*?\]/',"",$event_post->post_content));
						  $button_classes ="act-outlook_link";
					  $show_left_right=$atts['columns']=="1" ?"col-md-4":"";
					  if($atts['show_outlook_link']=='true'){
					  $event_output .= apply_filters( 'decm_events_show_outlook_tag_start', '<p class="ecs-showoutlook-link '.$show_left_right.' '.(( self::isValid( $atts['excerpt'] ) ) ? 'mb-2 mr-3' : 'mt-3 mb-2 mr-3').'" >', $atts, $event_post ) .
									  apply_filters( 'decm_events_list_outlook_link_start', '<a class="'.$button_classes.' " target="_blank"  href="https://outlook.live.com/owa/?path=/calendar/action/compose&amp;rrv=addevent&amp;startdt='.str_replace( [ ' '], 'T', tribe_get_start_date($event_post->ID,true,'Y-m-d H:i:s') ).'&amp;enddt='.str_replace( [ ' '], 'T', tribe_get_end_date($event_post->ID,true,'Y-m-d H:i:s')).'&amp;location'.$addressOutlook.'&subject='.$event_post->post_title.'&body'. substr( $postContentOutlook, 0, 900 ).'" rel="bookmark">', $atts, $event_post ) . apply_filters( 'decm_events_list_outlook_link', $atts['outlook_link_text'], $atts, $event_post ) . apply_filters( 'decm_events_list_outlook_link_end', '</a>', $atts, $event_post ) .
							  apply_filters( 'decm_events_show_outlook_tag_end', '</p>', $atts, $event_post );
					  }
							  if($atts['show_outlook_360']=='true'){
								  $event_output .= apply_filters( 'decm_events_show_outlook_tag_start', '<p class="ecs-showoutlook-link '.$show_left_right.' '.(( self::isValid( $atts['excerpt'] ) ) ? 'mb-2 mr-3' : 'mt-3 mb-2 mr-3').'" >', $atts, $event_post ) .
								  apply_filters( 'decm_events_list_outlook_link_start', '<a class="'.$button_classes.' " target="_blank"  href="https://outlook.office.com/owa/?path=/calendar/action/compose&amp;rrv=addevent&amp;startdt='.str_replace( [ ' '], 'T', tribe_get_start_date($event_post->ID,true,'Y-m-d H:i:s') ).'&amp;enddt='.str_replace( [ ' '], 'T', tribe_get_end_date($event_post->ID,true,'Y-m-d H:i:s')).'&amp;location'.$addressOutlook.'&subject='.$event_post->post_title.'&body'. substr( $postContentOutlook, 0, 900 ).'" rel="bookmark">', $atts, $event_post ) . apply_filters( 'decm_events_list_outlook_link',$atts['outlook_office_text'], $atts, $event_post ) . apply_filters( 'decm_events_list_outlook_link_end', '</a>', $atts, $event_post ) .
								apply_filters( 'decm_events_show_outlook_tag_end', '</p>', $atts, $event_post );
							  }						
				  }}
				  if( $atts['show_add_calendar_button']=='true'){
				  $event_output.='</div>';
				  }
				  break;
			  
				  case 'showdetail':
					if ( self::isValid( $atts['showdetail']) ) {
						$button_classes ="act-view-more et_pb_button";
						$view_icon=($atts['view_more_on_hover']=="off")?"et_pb_button_no_hover":"";
						$icon_align =($atts['view_more_icon_placement']=="left")?"et_pb_button_icon_align":"";
						$button_classes = ($atts['custom_view_more'] == 'on') ? $button_classes." et_pb_custom_button_icon ".$view_icon." ".$icon_align : $button_classes;

						$event_output .= apply_filters( 'decm_events_showdetail_tag_start', '<p class="ecs-showdetail et_pb_button_wrapper '.(( self::isValid( $atts['excerpt'] ) ) ? 'mb-2 mr-3' : 'mt-3 mb-2 mr-3').'" >', $atts, $event_post ) .
										apply_filters( 'decm_events_list_showdetail_link_start', '<a class="'.$button_classes.' " href="' . tribe_get_event_link($event_post->ID) . '" rel="bookmark"  data-icon="'.$atts['custom_icon'].'" data-icon-tablet="'.$atts['custom_icon_tablet'].'" data-icon-phone="'.$atts['custom_icon_phone'].'">', $atts, $event_post ) . apply_filters( 'decm_events_list_title', $atts['view_more_text'], $atts, $event_post ) . apply_filters( 'decm_events_list_showdetail_link_end', '</a>', $atts, $event_post ) .
								apply_filters( 'decm_events_showdetail_tag_end', '</p>', $atts, $event_post );
					}
					
					break;
					case 'googlemap':
					  if ( self::isValid( $atts['googlemap'])) {
						  //$event_output .= apply_filters( 'decm_events_date_thumb', '<div class="ecs_google_map">'.tribe_get_embedded_map($event_post->ID).'</div>', $atts, $event_post );
						  //$event_output .= apply_filters( 'decm_events_date_thumb',get_post_meta( $event_post->ID, '_EventShowMap', true )=="1"? '<div class="ecs_google_map"><iframe width="100%" height="350px" frameborder="0" style="border:0" src='.$atts['add_url'].$atts['google_api_key_customize'].'&q='.str_replace(' ','+',tribe_get_address( $event_post->ID)).'+'.str_replace(' ','+',tribe_get_city($event_post->ID)).'+'.str_replace(' ','+',tribe_get_region($event_post->ID)).'+'.str_replace(' ','+',tribe_get_zip($event_post->ID)).' allowfullscreen=""></iframe></div>':"", $atts, $event_post );
					  $event_output .= apply_filters( 'decm_events_date_thumb',get_post_meta( $event_post->ID, '_EventShowMap', true )=="1"? '<div class="ecs_google_map">'.tribe_get_embedded_map($event_post->ID,$atts['map_width'], $atts['map_height']).'</div>':"", $atts, $event_post );
					  }
					  break;
					  case 'zoom_link':
						  if ( self::isValid( $atts['zoom_link'])) {
							  //$event_output .= apply_filters( 'decm_events_date_thumb', '<div class="ecs_google_map">'.tribe_get_embedded_map($event_post->ID).'</div>', $atts, $event_post );
							  $button_classes ="ecs-events-virtual-link-button et_pb_button";
						  $button_classes = ($atts['custom_virtual_event_button'] == 'on') ? $button_classes." et_pb_custom_button_icon " : $button_classes;
							  $event_output .= $virtual_event_object->virtual_video_source=="zoom"?apply_filters( 'decm_events_date_thumb','<div class="ecs-events-virtual-single-zoom-details col-md-12" style="padding-top: 20px;">
							  <div class="ecs-events-virtual-single-button-details-link-button col-md-6" style= "    padding: var(--tec-spacer-7) 0 var(--tec-spacer-3);
							  margin: 20px 0;">
							  <a href="'.$virtual_event_object->virtual_meeting_url.'" class="'.$button_classes.'" data-icon="'.$atts['virtual_event_button_icon'].'" data-icon-tablet="'.$atts['virtual_event_button_icon_tablet'].'" data-icon-phone="'.$atts['virtual_event_button_icon_phone'].'">'.$atts['virtual_event_button_text'].'</a></div>
							  <div class="ecs-events-virtual-single-api-details col-md-6" style="display: flex; align-items: flex-start;     padding: var(--tec-spacer-7) 0 var(--tec-spacer-3);
							  margin: 20px 0;">
							  <svg class="tribe-common-c-svgicon tribe-common-c-svgicon--video tribe-events-virtual-single-zoom-details__icon tribe-events-virtual-single-zoom-details__icon--video" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 12"><path d="M11 4V1c0-.6-.4-1-1-1H1C.4 0 0 .4 0 1v10c0 .6.4 1 1 1h9c.6 0 1-.4 1-1V8l5 2V2l-5 2z" fill-rule="nonzero" class="tribe-common-c-svgicon__svg-fill"></path></svg>
							  <div class="ecs-events-virtual-single-api-details__meta-group-content col-md-2" style = "padding: 0px 0px 0px 20px;">
								  <a href='.$virtual_event_object->virtual_meeting_url.' class="ecs-events-virtual-single-zoom-details__zoom-link" target="_blank" >
									  us05web.zoom.us/j/'.$virtual_event_object->zoom_meeting_id.'</a><span class="ecs-events-virtual-single-zoom-details__zoom-id col-md-2">ID:'.$virtual_event_object->zoom_meeting_id.'</span></div></div>	</div>', $atts, $event_post ):"";
						  }
						  break;

					  case 'google_meet_link':
						  if ( self::isValid( $atts['google_meet_link'] ) ) {
							  $button_classes = "ecs-events-virtual-link-button et_pb_button";
							  $button_classes = ( $atts['custom_virtual_event_button'] == 'on' ) ? $button_classes . " et_pb_custom_button_icon " : $button_classes;
							  if ( $virtual_event_object->virtual_video_source == "google" && ! empty( $virtual_event_object->google_join_url ) ) {
								  $parsed_google_url = wp_parse_url( $virtual_event_object->google_join_url );
								  $short_google_url  = ( $parsed_google_url['host'] ?? '' ) . ( $parsed_google_url['path'] ?? '' );
								  $google_join_url     = esc_url( $virtual_event_object->google_join_url );
								  $short_google_url    = esc_html( $short_google_url );
								  $google_conference_id = esc_html( $virtual_event_object->google_conference_id ?? '' );
								  $event_output .= apply_filters(
									  'decm_events_date_thumb',
									  '<div class="ecs-events-virtual-single-google-details col-md-12" style="padding-top: 20px;">
							  <div class="ecs-events-virtual-single-button-details-link-button col-md-6" style="padding: var(--tec-spacer-7) 0 var(--tec-spacer-3); margin: 20px 0;">
							  <a href="' . $google_join_url . '" class="' . esc_attr( $button_classes ) . '" data-icon="' . esc_attr( $atts['virtual_event_button_icon'] ) . '" data-icon-tablet="' . esc_attr( $atts['virtual_event_button_icon_tablet'] ) . '" data-icon-phone="' . esc_attr( $atts['virtual_event_button_icon_phone'] ) . '">' . esc_html( $atts['virtual_event_button_text'] ) . '</a></div>
							  <div class="ecs-events-virtual-single-api-details col-md-6" style="display: flex; align-items: flex-start; padding: var(--tec-spacer-7) 0 var(--tec-spacer-3); margin: 20px 0;">
							  <svg class="tribe-common-c-svgicon tribe-common-c-svgicon--video tribe-events-virtual-single-google-details__icon tribe-events-virtual-single-google-details__icon--video" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 12"><path d="M11 4V1c0-.6-.4-1-1-1H1C.4 0 0 .4 0 1v10c0 .6.4 1 1 1h9c.6 0 1-.4 1-1V8l5 2V2l-5 2z" fill-rule="nonzero" class="tribe-common-c-svgicon__svg-fill"></path></svg>
							  <div class="ecs-events-virtual-single-api-details__meta-group-content">
								  <a href="' . $google_join_url . '" class="ecs-events-virtual-single-google-details__google-link" target="_blank" rel="noopener noreferrer">' . $short_google_url . '</a>
								  <span class="ecs-events-virtual-single-google-details__google-id">ID: ' . $google_conference_id . '</span></div></div>	</div>',
									  $atts,
									  $event_post
								  );
							  }
						  }
						  break;

					  case 'microsoft_teams_link':
						  if ( self::isValid( $atts['microsoft_teams_link'] ) ) {
							  $button_classes = "ecs-events-virtual-link-button et_pb_button";
							  $button_classes = ( $atts['custom_virtual_event_button'] == 'on' ) ? $button_classes . " et_pb_custom_button_icon " : $button_classes;
							  if ( $virtual_event_object->virtual_video_source == "microsoft" && ! empty( $virtual_event_object->microsoft_join_url ) ) {
								  $parsed_microsoft_url = wp_parse_url( $virtual_event_object->microsoft_join_url );
								  $short_microsoft_url  = $parsed_microsoft_url['host'] ?? '';
								  $microsoft_join_url     = esc_url( $virtual_event_object->microsoft_join_url );
								  $short_microsoft_url    = esc_html( $short_microsoft_url );
								  $microsoft_conference_id = esc_html( $virtual_event_object->microsoft_conference_id ?? '' );
								  $event_output .= apply_filters(
									  'decm_events_date_thumb',
									  '<div class="ecs-events-virtual-single-microsoft-details col-md-12" style="padding-top: 20px;">
							  <div class="ecs-events-virtual-single-button-details-link-button col-md-6" style="padding: var(--tec-spacer-7) 0 var(--tec-spacer-3); margin: 20px 0;">
							  <a href="' . $microsoft_join_url . '" class="' . esc_attr( $button_classes ) . '" data-icon="' . esc_attr( $atts['virtual_event_button_icon'] ) . '" data-icon-tablet="' . esc_attr( $atts['virtual_event_button_icon_tablet'] ) . '" data-icon-phone="' . esc_attr( $atts['virtual_event_button_icon_phone'] ) . '">' . esc_html( $atts['virtual_event_button_text'] ) . '</a></div>
							  <div class="ecs-events-virtual-single-api-details col-md-6" style="display: flex; align-items: flex-start; padding: var(--tec-spacer-7) 0 var(--tec-spacer-3); margin: 20px 0;">
							  <svg class="tribe-common-c-svgicon tribe-common-c-svgicon--video tribe-events-virtual-single-microsoft-details__icon tribe-events-virtual-single-microsoft-details__icon--video" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 12"><path d="M11 4V1c0-.6-.4-1-1-1H1C.4 0 0 .4 0 1v10c0 .6.4 1 1 1h9c.6 0 1-.4 1-1V8l5 2V2l-5 2z" fill-rule="nonzero" class="tribe-common-c-svgicon__svg-fill"></path></svg>
							  <div class="ecs-events-virtual-single-api-details__meta-group-content">
								  <a href="' . $microsoft_join_url . '" class="ecs-events-virtual-single-microsoft-details__microsoft-link" target="_blank" rel="noopener noreferrer">' . $short_microsoft_url . '</a>
								  <span class="ecs-events-virtual-single-microsoft-details__microsoft-id">ID: ' . $microsoft_conference_id . '</span></div></div>	</div>',
									  $atts,
									  $event_post
								  );
							  }
						  }
						  break;
						  
						  case 'youtube_link':
							  //print_r($_SERVER['HTTP_REFERER']);
							  if ( self::isValid( $atts['youtube_link'])) {
							  $button_classes ="ecs-events-virtual-link-button et_pb_button";
						  $button_classes = ($atts['custom_virtual_event_button'] == 'on') ? $button_classes." et_pb_custom_button_icon " : $button_classes;
							  $event_output .=$virtual_event_object->virtual_video_source=="youtube"?'<div class="ecs-events-virtual-single-youtube__embed-wrap">
							  <figure class="ecs-events-virtual-single-youtube__embed chat-enabled">
								  <div class="ecs-events-virtual-single-youtube__wrapper">
									  <iframe title="dsfs" width="1080" height="608" src="https://www.youtube.com/embed/'.$virtual_event_object->virtual_meeting_is_live.'?feature='.$virtual_event_object->virtual_autodetect_source.'&amp;autoplay='.$virtual_event_object->youtube_autoplay.'&amp;mute='.$virtual_event_object->youtube_mute_video.'&amp;modestbranding='.$virtual_event_object->youtube_modest_branding.'&amp;rel=1&amp;controls=1" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen=""></iframe>		</div>
							  </figure>
						  
									  <figure class="ecs-events-virtual-single-youtube__chat-wrap">
									  <div class="ecs-events-virtual-single-youtube__wrapper">
										  <iframe class="ecs-events-virtual-single-youtube__chat-embed" width="580" height="400" src="https://www.youtube.com/live_chat?v='.$virtual_event_object->virtual_meeting_is_live.'&amp;embed_domain='.isset($_SERVER['HTTP_HOST']).'" frameborder="0" scrolling="no"></iframe>			</div>
								  </figure>
							  </div><div class="ecs-events-virtual-single-button-details-link-button " style= "    padding: var(--tec-spacer-7) 0 var(--tec-spacer-3);
							  margin: 20px 0;">
							  <a href="https://www.youtube.com/channel/UCmqkk3Ti-YWQk1r76exJSxw/live'.$virtual_event_object->youtube_channel_id.'" class="'.$button_classes.'" data-icon="'.$atts['virtual_event_button_icon'].'" data-icon-tablet="'.$atts['virtual_event_button_icon_tablet'].'" data-icon-phone="'.$atts['virtual_event_button_icon_phone'].'">'.$atts['virtual_event_button_text'].'</a></div>
							  ':"";
										  }
							  break;
							  case 'facebook_link':
							  //	print_r($virtual_event_object->virtual_meeting_is_live);
							  if ( self::isValid( $atts['facebook_link'])) {
							  $button_classes ="ecs-events-virtual-link-button et_pb_button";
							  $button_classes = ($atts['custom_add_to_calendar_button'] == 'on') ? $button_classes." et_pb_custom_button_icon " : $button_classes;
								  $event_output .=$virtual_event_object->virtual_meeting_is_live=="LIVE" &&$virtual_event_object->virtual_meeting_is_live=="LIVE"?'<div class="ecs-events-virtual-single-facebook__embed-wrap">
									  <div class="ecs-events-virtual-single-facebook__wrapper">
										  '.$virtual_event_object->virtual_meeting_embed.'
								  </div><div class="ecs-events-virtual-single-button-details-link-button " style= "    padding: var(--tec-spacer-7) 0 var(--tec-spacer-3);
								  margin: 20px 0;">
								  <a href='.$virtual_event_object->virtual_meeting_url.'" class="'.$button_classes.'" data-icon="'.$atts['virtual_event_button_icon'].'" data-icon-tablet="'.$atts['virtual_event_button_icon_tablet'].'" data-icon-phone="'.$atts['virtual_event_button_icon_phone'].'">'.$atts['virtual_event_button_text'].'</a></div>
								  ':"";
							  }
								  break;
								  case 'webex_link':
									  if ( self::isValid( $atts['webex_link'])) {

										  $button_classes ="ecs-events-virtual-link-button et_pb_button";
									  $button_classes = ($atts['custom_add_to_calendar_button'] == 'on') ? $button_classes." et_pb_custom_button_icon " : $button_classes;
										  $event_output .= $virtual_event_object->virtual_video_source=="webex"?apply_filters( 'decm_events_date_thumb','<div class="ecs-events-virtual-single-webex-details tribe-events-event-meta col-md-12" style="padding-top: 20px;">
										  <div class="ecs-events-virtual-single-button-details-link-button col-md-3" style= "    padding: var(--tec-spacer-7) 0 var(--tec-spacer-3);
										  margin: 20px 0;">
										  <a href="'.$virtual_event_object->virtual_meeting_url.'" class="'.$button_classes.'" data-icon="'.$atts['virtual_event_button_icon'].'" data-icon-tablet="'.$atts['virtual_event_button_icon_tablet'].'" data-icon-phone="'.$atts['virtual_event_button_icon_phone'].'">'.$atts['virtual_event_button_text'].'</a></div>
										  <div class="ecs-events-virtual-single-api-details col-md-5" style="display: flex;    align-items: self-start;   padding: var(--tec-spacer-7) 0 var(--tec-spacer-3);
										  margin: 20px 0;">
										  <svg class="tribe-common-c-svgicon tribe-common-c-svgicon--video tribe-events-virtual-single-zoom-details__icon tribe-events-virtual-single-zoom-details__icon--video" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 12"><path d="M11 4V1c0-.6-.4-1-1-1H1C.4 0 0 .4 0 1v10c0 .6.4 1 1 1h9c.6 0 1-.4 1-1V8l5 2V2l-5 2z" fill-rule="nonzero" class="tribe-common-c-svgicon__svg-fill"></path></svg>
										  <div class="ecs-events-virtual-single-api-details__meta-group-content col-md-4" style = "padding: 0px 0px 0px 20px;">
											  <a href='.$virtual_event_object->virtual_meeting_url.' class="ecs-events-virtual-single-webex-details__webex-link" target="_blank" >
										  '.	substr($virtual_event_object->virtual_meeting_url, 0, strpos($virtual_event_object->virtual_meeting_url, "?")).'</a><span class="ecs-events-virtual-single-webex-details__webex-id" style="display: inline-block;">ID:'.$virtual_event_object->webex_meeting_id.'</span></div></div><div class=" ecs-events-virtual-single-webex-details_password col-md-4" style="display: flex; align-items: center;">
										  <svg class="tribe-common-c-svgicon tribe-common-c-svgicon--lock tec-events-virtual-single-api-details__icon tec-events-virtual-single-api-details__icon--lock" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 330 330" xml:space="preserve">
								<path d="M65 330h200c8.284 0 15-6.716 15-15V145c0-8.284-6.716-15-15-15h-15V85c0-46.869-38.131-85-85-85S80 38.131 80 85v45H65c-8.284 0-15 6.716-15 15v170c0 8.284 6.716 15 15 15zm115-95.014V255c0 8.284-6.716 15-15 15s-15-6.716-15-15v-20.014c-6.068-4.565-10-11.824-10-19.986 0-13.785 11.215-25 25-25s25 11.215 25 25c0 8.162-3.932 15.421-10 19.986zM110 85c0-30.327 24.673-55 55-55s55 24.673 55 55v45H110V85z"></path>
							  </svg><div class="ecs-events-virtual-single-webex-details__meta-group-content">
											  <span class=" ecs-events-virtual-single-api-details__webex-password">
												  Password: bEycjPvp436</span>
										  </div>
									  </div>	</div>', $atts, $event_post ):"";
									  }
									  break;
				  // 	case "show_past_notification":
				  // 	if($get_end_time_offset < $get_current_time_offset) {
				  // 		$event_output .= apply_filters( 'dec_no_events_found_message','<div class="tribe-events-notices"><ul><li>'.sprintf( translate( $atts['message'], 'the-events-calendar' ).'</li></ul></div>'), $atts );
				  // 	}
				  // break;
					
				case 'date_thumb':
					if ( self::isValid( $atts['eventdetails'] ) ) {
						$event_output .= apply_filters( 'decm_events_date_thumb', '<div class="date_thumb"><div class="month">' . tribe_get_start_date( null, false, 'M' ) . '</div><div class="day">' . tribe_get_start_date( null, false, 'j' ) . '</div></div>', $atts, $event_post );
					}
					break;
				default:
					$event_output .= apply_filters( 'decm_events_list_output_custom_' . strtolower( trim( $contentorder ) ), '', $atts, $event_post );
			}

		}

		// Back-compat: fire TEC after-meta hooks if not already in contentorder (existing saved layouts).
		if ( function_exists( 'decm_event_page_render_tribe_after_meta_hooks' ) ) {
			$event_output .= decm_event_page_render_tribe_after_meta_hooks();
		}

		$event_output .= '</div>';
		
		
					
		
		// $event_output .= apply_filters( 'decm_events_end_tag', '</li>', $atts, $post );
		$event_output .= apply_filters( 'decm_events_end_tag', '</article></div>', $atts, $event_post );

		$output .= apply_filters( 'dec_single_event_output', $event_output, $atts, $event_post, $post_index, $event_post );
		
		
	}
	// $output .= apply_filters( 'dec_end_tag', '</ul>', $atts );
	$output .= apply_filters( 'dec_end_tag', '</div>', $atts );
	//$output = apply_filters( 'dec_ending_output', $output, $posts, $atts );
	
	if( self::isValid( $atts['viewall'] ) ) {
		$output .= apply_filters( 'dec_view_all_events_tag_start', '<span class="ecs-all-events">', $atts ) .
				   '<a href="' . apply_filters( 'decm_events_list_viewall_link', tribe_get_events_link(), $atts ) .'" rel="bookmark">' . apply_filters( 'dec_view_all_events_text', sprintf( __( 'View All %s', 'the-events-calendar' ), tribe_get_event_label_plural() ), $atts ) . '</a>';//phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		$output .= apply_filters( 'dec_view_all_events_tag_end', '</span>' );
	}
} else { //No Events were Found
  if(get_post_status(get_the_ID())=="private" || get_post_status(get_the_ID())!="publish"){}
  else{
	$output .= apply_filters( 'dec_no_events_found_message', sprintf( translate( $atts['message'], 'the-events-calendar' ), tribe_get_event_label_plural_lowercase() ), $atts );//phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText , WordPress.WP.I18n.LowLevelTranslationFunction
  }
  } // endif

// Remove the occurrence date override filter if it was added for a recurring event URL.
if ( ! empty( $decm_meta_filter ) ) {
	remove_filter( 'get_post_metadata', $decm_meta_filter, 5 );
}

wp_reset_postdata();

return $output;

}

	/**
	 * Render stacked organizer blocks: image, name, phone, email, website per organizer.
	 * Uses each organizer's name as the identifier (no "Organizer 1/2" labels).
	 *
	 * @since 3.0.5
	 *
	 * @param array  $atts                   Module attributes.
	 * @param object $event_post             Event post object.
	 * @param string $classShowDataOneLine   One-line display class.
	 * @param string $show_colon             Colon suffix for labels.
	 * @param string $image_center_organizer Alignment class for organizer images.
	 * @return string
	 */
	public static function render_organizer_detail_blocks( $atts, $event_post, $classShowDataOneLine, $show_colon, $image_center_organizer ) {
		$organizer_ids = tribe_get_organizer_ids( $event_post->ID );
		if ( empty( $organizer_ids ) ) {
			return '';
		}

		$show_image  = self::isValid( $atts['organizer_thumb'] ?? 'false' );
		$show_name   = self::isValid( $atts['organizer'] ?? 'false' );
		$show_phone  = self::isValid( $atts['organizer_phone'] ?? 'false' );
		$show_email  = self::isValid( $atts['organizer_email'] ?? 'false' );
		$show_weburl = self::isValid( $atts['organizer_weburl'] ?? 'false' );

		if ( ! $show_image && ! $show_name && ! $show_phone && ! $show_email && ! $show_weburl ) {
			return '';
		}

		$stacklabel = ( ( $atts['stack_label_icon'] ?? '' ) === 'true' && ( $atts['show_data_one_line'] ?? '' ) === 'true' ) ? '<br>' : '';
		$thumb_size_source = ! empty( $atts['thumbsizeOrg'] ) ? $atts['thumbsizeOrg'] : ( $atts['thumbwidth'] ?? '400' );
		// PHP 8+: get_the_post_thumbnail() fatals if width/height are non-numeric (e.g. "" from "400px" parsing mistakes).
		$thumbWidth = is_numeric( $thumb_size_source )
			? (int) $thumb_size_source
			: (int) preg_replace( '/[^0-9]/', '', (string) $thumb_size_source );
		if ( $thumbWidth <= 0 ) {
			$thumbWidth = 400;
		}
		$thumbHeight = is_numeric( $atts['thumbheight'] ?? '' ) ? (int) $atts['thumbheight'] : $thumbWidth;
		if ( $thumbHeight <= 0 ) {
			$thumbHeight = $thumbWidth;
		}
		$thumb_size = apply_filters( 'decm_events_thumbnail_size', array( $thumbWidth, $thumbHeight ), $atts, $event_post );

		$organizer_custom_label = __( 'Organizer', 'decm-divi-event-calendar-module' );
		if ( ! empty( $atts['organizer_detail_label'] ) ) {
			$organizer_custom_label = __( $atts['organizer_detail_label'], 'decm-divi-event-calendar-module' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		}

		$phone_custom_label = __( 'Organizer Phone', 'decm-divi-event-calendar-module' );
		if ( ! empty( $atts['organizer_phone_label'] ) ) {
			$phone_custom_label = __( $atts['organizer_phone_label'], 'decm-divi-event-calendar-module' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		}

		$email_custom_label = __( 'Organizer Email', 'decm-divi-event-calendar-module' );
		if ( ! empty( $atts['organizer_email_label'] ) ) {
			$email_custom_label = __( $atts['organizer_email_label'], 'decm-divi-event-calendar-module' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		}

		$website_custom_label = __( 'Organizer Website', 'decm-divi-event-calendar-module' );
		if ( ! empty( $atts['organizer_website_label'] ) ) {
			$website_custom_label = __( $atts['organizer_website_label'], 'decm-divi-event-calendar-module' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		}

		$show_icon_label   = $atts['show_icon_label'] ?? '';
		$show_data_one_line = $atts['show_data_one_line'] ?? '';
		$output            = '';

		foreach ( $organizer_ids as $organizer_id ) {
			$organizer_id = absint( $organizer_id );
			if ( ! $organizer_id ) {
				continue;
			}

			$organizer_name = tribe_get_organizer( $organizer_id );
			if ( empty( $organizer_name ) ) {
				continue;
			}

			$is_password_protected = post_password_required( $organizer_id );
			$output               .= '<div class="ecs-organizer-block" style="margin-bottom:0;">';

			// Image above organizer name.
			if ( $show_image && ! $is_password_protected ) {
				$thumb = get_the_post_thumbnail(
					$organizer_id,
					$thumb_size,
					array( 'class' => 'wp-feature-organizer-image' )
				);
				// Fallback if custom size array fails on some installs.
				if ( ! $thumb ) {
					$thumb = get_the_post_thumbnail(
						$organizer_id,
						'medium',
						array( 'class' => 'wp-feature-organizer-image' )
					);
				}
				if ( $thumb ) {
					$org_permalink = get_permalink( $organizer_id );
					$output       .= '<div class="' . esc_attr( $image_center_organizer ) . ' col-md-12">';
					$output       .= apply_filters( 'decm_events_thumbnail_link_start', '<a class="decm-organizer-image-link" href="' . esc_url( $org_permalink ) . '">', $atts, $event_post );
					$output       .= apply_filters( 'decm_events_thumbnail', $thumb, $atts, $event_post );
					$output       .= apply_filters( 'decm_events_thumbnail_link_end', '</a>', $atts, $event_post );
					$output       .= '</div>';
				}
			}

			// Name — show Organizer label for every organizer block.
			if ( $show_name ) {
				$showicon = ( $show_icon_label === 'label_icon' || $show_icon_label === 'icon' ) && $show_data_one_line === 'true' ? 'organizer-ecs-icon' : '';
				$showlabel = ( $show_icon_label === 'label_icon' || $show_icon_label === 'label' ) && $show_data_one_line === 'true'
					? '<span class="ecs-detail-label">' . esc_html( $organizer_custom_label ) . $show_colon . ' </span>'
					: '';

				$result_organizer = '';
				if ( ( $atts['enable_organizer_link'] ?? '' ) === 'true' ) {
					preg_match_all( '/<a[^>]+href=([\'"])(?<href>.+?)\1[^>]*>/i', tribe_get_organizer_link( $organizer_id ), $result_organizer_match );
					$result_organizer = isset( $result_organizer_match['href'][0] ) ? sanitize_text_field( wp_unslash( $result_organizer_match['href'][0] ) ) : '';
				}
				$org_name_html = ( $atts['enable_organizer_link'] ?? '' ) === 'true' && $result_organizer
					? '<a href="' . esc_url( $result_organizer ) . '" target="' . esc_attr( $atts['custom_organizer_link_target'] ?? '_self' ) . '">' . esc_html( $organizer_name ) . '</a>'
					: esc_html( $organizer_name );

				$name_prefix = ( $atts['show_preposition'] ?? '' ) === 'true'
					? $showlabel . $stacklabel . '<span class="decm_organizer">' . esc_html__( ' by ', 'decm-divi-event-calendar-module' )
					: $showlabel . $stacklabel . ' <span class="decm_organizer">';

				$output .= apply_filters( 'decm_events_organizer_tag_start', '<span class="' . esc_attr( $classShowDataOneLine ) . ' ecs-organizer ' . esc_attr( $showicon ) . '">', $atts, $event_post );
				$output .= apply_filters( 'decm_events_organizer', $name_prefix, $atts, $event_post );
				$output .= apply_filters( 'decm_events_organizer', $org_name_html, $atts, $event_post );
				$output .= apply_filters( 'decm_events_organizer_tag_end', '</span></span>', $atts, $event_post );
			}

			if ( $is_password_protected ) {
				$output .= '</div>';
				continue;
			}

			// Phone.
			if ( $show_phone ) {
				$phone_number = tribe_get_organizer_phone( $organizer_id );
				if ( ! empty( $phone_number ) ) {
					$showicon  = ( $show_icon_label === 'label_icon' || $show_icon_label === 'icon' ) && $show_data_one_line === 'true' ? 'organizer-phone-ecs-icon' : '';
					$showlabel = ( $show_icon_label === 'label_icon' || $show_icon_label === 'label' ) && $show_data_one_line === 'true'
						? '<span class="ecs-detail-label">' . esc_html( $phone_custom_label ) . $show_colon . ' </span>'
						: '';
					$output   .= apply_filters( 'decm_events_title_details', '<span class="' . esc_attr( $classShowDataOneLine ) . ' ecs-organizer-phone ' . esc_attr( $showicon ) . '">', $atts, $event_post );
					$output   .= apply_filters(
						'decm_organizer_phone_start',
						$showlabel . $stacklabel .
						'<span class="decm_organizer_phone">
							<span class="phone-number-desktop"><a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', (string) $phone_number ) ) . '">' . esc_html( $phone_number ) . '</a></span>
							<span class="phone-number-mobile"><a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', (string) $phone_number ) ) . '">' . esc_html( $phone_number ) . '</a></span>
						</span>',
						$atts,
						$event_post
					);
					$output   .= apply_filters( 'decm_organizer_phone_end', '</span>', $atts, $event_post );
				}
			}

			// Email.
			if ( $show_email ) {
				$email = tribe_get_organizer_email( $organizer_id, false );
				if ( ! empty( $email ) ) {
					$showicon  = ( $show_icon_label === 'label_icon' || $show_icon_label === 'icon' ) && $show_data_one_line === 'true' ? 'organizer-email-ecs-icon' : '';
					$showlabel = ( $show_icon_label === 'label_icon' || $show_icon_label === 'label' ) && $show_data_one_line === 'true'
						? '<span class="ecs-detail-label">' . esc_html( $email_custom_label ) . $show_colon . ' </span>'
						: '';
					$email_display = tribe_get_organizer_email( $organizer_id );
					$email_html    = ( $atts['organizer_email_linkable'] ?? '' ) === 'true'
						? '<span class="decm_organizer_email"><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email_display ) . '</a></span>'
						: '<span class="decm_organizer_email">' . esc_html( $email_display ) . '</span>';

					$output .= apply_filters( 'decm_events_details_start', '<span class="' . esc_attr( $classShowDataOneLine ) . 'ecs-organizer-email ' . esc_attr( $showicon ) . '">', $atts, $event_post );
					$output .= apply_filters( 'decm_events_list_title_link_start', $showlabel . $stacklabel . ' ' . $email_html, $atts, $event_post );
					$output .= apply_filters( 'decm_events_title_tag_end', '</span>', $atts, $event_post );
				}
			}

			// Website.
			if ( $show_weburl ) {
				$website_url = function_exists( 'tribe_get_organizer_website_url' ) ? tribe_get_organizer_website_url( $organizer_id ) : '';
				if ( ! empty( $website_url ) ) {
					$showicon  = ( $show_icon_label === 'label_icon' || $show_icon_label === 'icon' ) && $show_data_one_line === 'true' ? 'organizer-weburl-ecs-icon' : '';
					$showlabel = ( $show_icon_label === 'label_icon' || $show_icon_label === 'label' ) && $show_data_one_line === 'true'
						? '<span class="ecs-detail-label">' . esc_html( $website_custom_label ) . $show_colon . ' </span>'
						: '';
					$website_label_text = __( 'View Organizer Website', 'decm-divi-event-calendar-module' );
					$organizer_website  = ( $atts['enable_organizer_website_linkable'] ?? '' ) === 'true'
						? '<a href="' . esc_url( $website_url ) . '" target="' . esc_attr( $atts['organizer_website_link_target'] ?? '_blank' ) . '">' . esc_html( $website_label_text ) . '</a>'
						: '<span>' . esc_html( $website_label_text ) . '</span>';

					$output .= apply_filters( 'decm_events_details_start', '<span class="' . esc_attr( $classShowDataOneLine ) . 'ecs-organizer-weburl ' . esc_attr( $showicon ) . '">', $atts, $event_post );
					$output .= apply_filters( 'decm_events_list_title_link_start', $showlabel . $stacklabel . ' <span class="decm_organizer_weburl">' . $organizer_website, $atts, $event_post );
					$output .= apply_filters( 'decm_events_title_tag_end', '</span></span>', $atts, $event_post );
				}
			}

			$output .= '</div>';
		}

		return $output;
	}

  /**
	   * Checks if the plugin attribute is valid
	   *
	   * @since 1.0.5
	   *
	   * @param string $prop
	   * @return boolean
	   */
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
	  
	  public static function get_excerpt( $post_id,$limit, $source = null )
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
	  public static function get_content( $post_id, $limit, $source = null )
	  {
		  unset( $source );

		  // Process Gutenberg / Divi block markup and unwrap Divi layout chrome
		  // so Show Event Description stays simple text (see event-page-helpers.php).
		  $description = function_exists( 'decm_event_page_get_post_description' )
			  ? decm_event_page_get_post_description( (int) $post_id )
			  : ( function_exists( 'decm_get_event_post_description' )
				  ? decm_get_event_post_description( (int) $post_id )
				  : '' );

		  if ( is_numeric( $limit ) && (int) $limit > 1 && strlen( $description ) > (int) $limit ) {
			  $description  = substr( $description, 0, (int) $limit );
			  $description .= '...';
		  }

		  return $description;
	  }
   

public static function setDateFormat($attr) {
	global $gl_decm_dateFormatStr;
	$gl_decm_dateFormatStr = $attr;
}
public static function getDateFormat($attr) {
	global $gl_decm_dateFormatStr;

	return $gl_decm_dateFormatStr;
}
}