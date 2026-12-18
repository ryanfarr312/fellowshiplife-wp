<?php
/**
 * EventTicket::render_callback()
 *
 * @package MEE\Modules\EventTicket
 * @since ??
 */

namespace MEE\Modules\EventTicket\EventTicketTrait;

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
use Tribe__Tickets__Tickets_View;
use Tribe__Tickets__Ticket_Object;
use TEC\Tickets\Commerce\Shortcodes\Checkout_Shortcode;
use TEC\Tickets\Commerce\Shortcodes\Success_Shortcode;
use Tribe__Tickets__Shortcodes__User_Event_Confirmation_List;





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
		global $post;

		if (! class_exists( 'Tribe__Tickets__Main' ) ) {
			return "";
		}

		if ( function_exists( 'decm_register_page_d5_module' ) ) {
			decm_register_page_d5_module( 'event-ticket' );
		}
		if ( function_exists( 'decm_enqueue_frontend_base_assets' ) ) {
			decm_enqueue_frontend_base_assets();
		}

		// Attendee management lives on /event/{slug}/tickets/ via orders.php (Event Page handles that URL).
		if ( function_exists( 'decm_event_page_is_tickets_view' ) && decm_event_page_is_tickets_view() ) {
			return '';
		}

		  $output = '';

		
        $show_event_rsvp = $attrs['show_event_rsvp']['innerContent']['desktop']['value'];
		$show_event_ticket = $attrs['show_event_ticket']['innerContent']['desktop']['value'];
		$show_event_checkout = $attrs['show_event_checkout']['innerContent']['desktop']['value'];
		$show_event_confirmations = $attrs['show_event_confirmations']['innerContent']['desktop']['value'];
		$show_success_message = $attrs['show_success_message']['innerContent']['desktop']['value'];
		


		$post_object = get_queried_object();
	    $post_type = $post_object->post_type;

		$contentorder = 'event_rsvp, event_tickets, event_checkout, success_message, event_confirmations';
		$attr = array(
			'event_tickets' =>  'on',
			'event_rsvp' => 'on',
			'event_checkout' => 'on',
			'success_message'  => 'true',
			'event_confirmations'  => 'true',
			'schema' => 'true',
			'key' => 'End Date',
			'order' => 'ASC',
			'orderby' => 'meta_value',
			'viewall' => 'false',
			'contentorder' => apply_filters( 'decm_details_order', $contentorder, $attrs ),
			'event_tax' => '',
		);
		

		$event_id = get_queried_object_id();
  
		  $args = apply_filters( 'decm_fetch_events_atts', array(
			  'post_status' => array('publish','draft', 'private'),
			  'posts_per_page' => 1,
			  'start_date'   => '1900-10-01 00:01',
			  'end_date'     => '3030-10-31 23:59',
			  
		  ), $attrs );
		  	
  
		  if($post_type == 'tribe_events'){
			  $args['ID'] = $event_id;
		  }


		  $event_posts = tribe_get_events( $args );

		  if ( $event_posts or apply_filters( 'decm_events_posts', false, $attrs ) ) {
				  
			$output = apply_filters( 'decm_start_events', $output, $event_posts, $attrs );

		
			$output .= apply_filters( 'decm_eventss_div', '<div class="tec-event-tickets-list">', $attrs );
			$attrs['contentorder'] = explode( ',', $contentorder );

			foreach( (array) $event_posts as $post_index => $event_post ) {
				
				setup_postdata( $event_post->ID );
				
				$event_output = '';
				if ( apply_filters( 'decm_remove_events', false, $attrs, $event_post ) )
					continue;

				$event_output .= apply_filters( 'decm_events_start_tag', '<div class=""> ', $attrs, $post );		  

				foreach ( apply_filters( 'decm_events_contentorder', $attrs['contentorder'], $attrs, $event_post ) as $contentorder ) {
					
					switch ( trim( $contentorder ) ) {
	
						  case 'event_rsvp':
							  if ($show_event_rsvp  == "on") {
								if (class_exists('Tribe__Tickets__Tickets_View')) {
									$rsvp_html = (new Tribe__Tickets__Tickets_View)->get_rsvp_block($event_post->ID, false);
									$event_output .= self::decorate_button_icons(
										$rsvp_html,
										$attrs,
										'rsvpButton',
										'tribe-tickets__rsvp-actions-button-going',
										0 // decorate all matching RSVP Going buttons (not Cancel / Not Going)
									);
								}
							  }
								  break;
						  case 'event_tickets':
								if ( $show_event_ticket  == "on"  ) {
									if (class_exists('Tribe__Tickets__Tickets_View')) {
									 if(tribe_get_cost( $event_post->ID, true )!=null){
									  $tickets_html = (new Tribe__Tickets__Tickets_View)->get_tickets_block( $event_post->ID,$echo = false);
									  $event_output .= self::decorate_button_icons(
										  $tickets_html,
										  $attrs,
										  'ticketButton',
										  'tribe-tickets__tickets-buy|tribe-tickets__buy',
										  1
									  );
								  }
								}
							  }							  
									  break;
						  case 'event_checkout':
								  if ( $show_event_checkout  == "on" ) {
									$tickets_commerce_enabled = function_exists( 'tec_tickets_commerce_is_enabled' ) && (int) tec_tickets_commerce_is_enabled() === 1;
									$event_has_tickets         = function_exists( 'tribe_events_has_tickets' ) ? (bool) tribe_events_has_tickets( $event_post->ID ) : true;

									// Tickets Commerce shortcodes rely on container bindings that are only present when Tickets Commerce is enabled.
									if ( $tickets_commerce_enabled && $event_has_tickets && class_exists( Checkout_Shortcode::class ) ) {
										try {
											$event_output .= ( new Checkout_Shortcode() )->get_html();
										} catch ( \Throwable $e ) {
											// Gracefully skip checkout rendering when Tickets Commerce services are unavailable.
										}
									}
								}		
								   break;
						  case 'success_message':
							  if ( $show_success_message  == "on" && function_exists( 'tec_tickets_commerce_is_enabled' ) && (int) tec_tickets_commerce_is_enabled() === 1 && class_exists( Success_Shortcode::class ) ) {
								   try {
									   $event_output .= ( new Success_Shortcode() )->get_html();
								   } catch ( \Throwable $e ) {
									   // Gracefully skip success rendering when Tickets Commerce services are unavailable.
								   }
								  }
									  
								  break;	
						  case 'event_confirmations':
							  if ( $show_event_confirmations  == "on"  ) {
							   if ( class_exists( Tribe__Tickets__Shortcodes__User_Event_Confirmation_List::class ) ) {
								   $event_output .= ( new Tribe__Tickets__Shortcodes__User_Event_Confirmation_List() )->generate( $event_post->ID );
							   }
							  }
								break;
	  
						default:
							$event_output .= apply_filters( 'decm_events_list_output_custom_' . strtolower( trim( $contentorder ) ), '', $attrs, $event_post );
					}
				
				}
				$event_output .= '</div>';
				$output .= apply_filters( 'dec_single_event_output', $event_output, $attrs, $event_post, $post_index, $event_post );
					  
			}
			$output .= apply_filters( 'dec_end_tag', '</div>', $attrs );

			
		} else { //No Events were Found
		  if(get_post_status( $event_post->ID)=="private"){}
		  else{
			$output .= apply_filters( 'dec_no_events_found_message', esc_html( sprintf( translate( $attrs['message'], 'the-events-calendar' ), tribe_get_event_label_plural_lowercase() ) ), $attrs );//phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText , WordPress.WP.I18n.LowLevelTranslationFunction
		  }
		  }


		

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
				//'parentAttrs'         => $parent_attrs,
				'parentId'            => $parent->id ?? '',
				'parentName'          => $parent->blockName ?? '',
				'children'            => [
					HTMLUtility::render(
						[
							'tag'               => 'div',
							'attributes'        => [
								'class' => 'divi_events_calendar_module__inner',
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children'          => [
								$output,
							],
						]
					),
				],
			]
		);
	}

	/**
	 * Inject Divi button icon classes + data-icon attrs into Event Tickets / RSVP button HTML.
	 *
	 * Divi's button decoration emits `content: attr(data-icon)` on :after; third-party
	 * Event Tickets markup must carry those attributes for the icon to render.
	 *
	 * @param string $html              Block HTML.
	 * @param array  $attrs             Module attributes.
	 * @param string $button_attr_name  Attr key: ticketButton|rsvpButton.
	 * @param string $class_pattern     Alternation of button class names (no delimiters).
	 * @param int    $limit             preg_replace limit (1 = first match, -1/0 = all).
	 *
	 * @return string
	 */
	protected static function decorate_button_icons( $html, $attrs, $button_attr_name, $class_pattern, $limit = 1 ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return $html;
		}

		$button_decoration = $attrs[ $button_attr_name ]['decoration']['button'] ?? [];
		if ( empty( $button_decoration ) || ! is_array( $button_decoration ) ) {
			return $html;
		}

		$icon_desktop = '';
		$icon_tablet  = '';
		$icon_phone   = '';

		if ( isset( $button_decoration['desktop']['value']['icon']['enable'] )
			&& 'on' === $button_decoration['desktop']['value']['icon']['enable']
			&& isset( $button_decoration['desktop']['value']['icon']['settings'] )
			&& class_exists( Utils::class ) ) {
			$icon_desktop = Utils::process_font_icon( $button_decoration['desktop']['value']['icon']['settings'] );
		}
		if ( isset( $button_decoration['tablet']['value']['icon']['enable'] )
			&& 'on' === $button_decoration['tablet']['value']['icon']['enable']
			&& isset( $button_decoration['tablet']['value']['icon']['settings'] )
			&& class_exists( Utils::class ) ) {
			$icon_tablet = Utils::process_font_icon( $button_decoration['tablet']['value']['icon']['settings'] );
		}
		if ( isset( $button_decoration['phone']['value']['icon']['enable'] )
			&& 'on' === $button_decoration['phone']['value']['icon']['enable']
			&& isset( $button_decoration['phone']['value']['icon']['settings'] )
			&& class_exists( Utils::class ) ) {
			$icon_phone = Utils::process_font_icon( $button_decoration['phone']['value']['icon']['settings'] );
		}

		$button_icon_classes = '';
		if ( function_exists( 'decm_event_display_get_button_icon_classes' ) ) {
			$button_icon_classes = decm_event_display_get_button_icon_classes( $button_decoration, 'more_info' );
		}

		if ( '' === $button_icon_classes && '' === $icon_desktop && '' === $icon_tablet && '' === $icon_phone ) {
			return $html;
		}

		// Do not add et_pb_button — Divi theme styles force a white button and wipe TEC blue.
		$extra_classes = '' !== $button_icon_classes
			? $button_icon_classes
			: 'et_pb_custom_button_icon';

		// Prefer explicit onHover setting; fall back to class from helper (match Divi PHP).
		$on_hover_setting = $button_decoration['desktop']['value']['icon']['onHover'] ?? null;
		if ( 'off' === $on_hover_setting ) {
			$icon_hover = 'off';
		} elseif ( 'on' === $on_hover_setting ) {
			$icon_hover = 'on';
		} else {
			$icon_hover = false !== strpos( $extra_classes, 'et_pb_button_no_hover' ) ? 'off' : 'on';
		}

		$pattern = '/<button\b([^>]*\b(?:' . $class_pattern . ')\b[^>]*)>/i';
		$replace_limit = (int) $limit;
		if ( $replace_limit <= 0 ) {
			$replace_limit = -1;
		}

		$decorated = preg_replace_callback(
			$pattern,
			static function ( $matches ) use ( $extra_classes, $icon_desktop, $icon_tablet, $icon_phone, $icon_hover ) {
				$attrs_str = $matches[1];

				if ( preg_match( '/\bclass=(["\'])(.*?)\1/i', $attrs_str, $class_match ) ) {
					$quote     = $class_match[1];
					$new_class = trim( $class_match[2] . ' ' . $extra_classes );
					$attrs_str = preg_replace(
						'/\bclass=(["\'])(.*?)\1/i',
						'class=' . $quote . esc_attr( $new_class ) . $quote,
						$attrs_str,
						1
					);
				} else {
					$attrs_str .= ' class="' . esc_attr( $extra_classes ) . '"';
				}

				foreach (
					[
						'data-icon'        => $icon_desktop,
						'data-icon-tablet' => $icon_tablet,
						'data-icon-phone'  => $icon_phone,
						'data-icon-hover'  => $icon_hover,
					] as $attr_name => $attr_value
				) {
					if ( '' === $attr_value || null === $attr_value ) {
						continue;
					}

					$attr_pattern = '/\s' . preg_quote( $attr_name, '/' ) . '=(["\'])(.*?)\1/i';
					if ( preg_match( $attr_pattern, $attrs_str ) ) {
						$attrs_str = preg_replace(
							$attr_pattern,
							' ' . $attr_name . '="' . esc_attr( $attr_value ) . '"',
							$attrs_str,
							1
						);
					} else {
						$attrs_str .= ' ' . $attr_name . '="' . esc_attr( $attr_value ) . '"';
					}
				}

				return '<button' . $attrs_str . '>';
			},
			$html,
			$replace_limit
		);

		return is_string( $decorated ) ? $decorated : $html;
	}

	/**
	 * @deprecated Use decorate_button_icons().
	 *
	 * @param string $html  Tickets block HTML.
	 * @param array  $attrs Module attributes.
	 *
	 * @return string
	 */
	protected static function decorate_tickets_buy_button( $html, $attrs ) {
		return self::decorate_button_icons(
			$html,
			$attrs,
			'ticketButton',
			'tribe-tickets__tickets-buy|tribe-tickets__buy',
			1
		);
	}
}
