<?php
/**
 * EventFilterChild::render_callback()
 *
 * @package MEE\Modules\EventFilterChild
 * @since ??
 */

namespace MEE\Modules\EventFilterChild\EventFilterChildTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

// phpcs:disable ET.Sniffs.ValidVariableName.UsedPropertyNotSnakeCase -- WP use snakeCase in \WP_Block_Parser_Block

use ET\Builder\Packages\Module\Module;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\Packages\IconLibrary\IconFont\Utils;
use ET\Builder\Packages\Module\Options\Element\ElementComponents;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use MEE\Modules\EventFilterChild\EventFilterChild;

trait RenderCallbackTrait {
	use ModuleClassnamesTrait;
	use ModuleStylesTrait;

	/**
	 * Event Filter Child render callback which outputs server side rendered HTML on the Front-End.
	 *
	 * @since ??
	 *
	 * @param array          $attrs Block attributes that were saved by VB.
	 * @param string         $content          Block content.
	 * @param WP_Block       $block            Parsed block object that being rendered.
	 * @param ModuleElements $elements         ModuleElements instance.
	 *
	 * @return string HTML rendered of Event Filter Child.
	 */
	public static function render_callback( $attrs, $content, $block, $elements ) {
		$parent = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );

		$parent_attrs = $parent->attrs ?? [];
		// Prefer parent module id so sibling filter children share one ID namespace per filter module.
		$a11y_uid = sanitize_html_class(
			(string) (
				( $parent->id ?? '' )
				?: ( $block->parsed_block['id'] ?? ( 'decfc' . (int) ( $block->parsed_block['orderIndex'] ?? 0 ) ) )
			)
		);

		$parent_default_attributes = ModuleRegistration::get_default_attrs( 'decm/event-filter-parent' );
		$parent_attrs_with_default = array_replace_recursive( $parent_default_attributes, $parent_attrs );
		$title =   $attrs['title']['innerContent']['desktop']['value'] ?? '';
		$filter_select = $attrs['filter_multiple_select']['innerContent']['desktop']['value'] ?? '';
		$filter_option_show = $attrs['filter_option_show']['innerContent']['desktop']['value'] ?? '';
		$show_dropdown_icon = $attrs['show_dropdown_icon']['innerContent']['desktop']['value'] ?? '';
		$custom_label  =   $attrs['filter_label_text']['innerContent']['desktop']['value'] ?? '';
		$search_search_criteria = $attrs['search_search_criteria']['innerContent']['desktop']['value'] ?? 'search_content_title';
		$search_description_logic = $attrs['search_description_logic']['innerContent']['desktop']['value'] ?? 'or';
		$search_button_text_raw = $attrs['search_button_text']['innerContent']['desktop']['value'] ?? '';
		$search_button_text     = ! empty( $search_button_text_raw )
			? $search_button_text_raw
			: __( 'Search', 'decm-divi-event-calendar-module' );
		$show_alphabetical_order = self::get_filter_attr_value( $attrs, 'show_alphabetical_order' );
		$show_display_inline = $attrs['show_display_inline']['innerContent']['desktop']['value'];
		$date_range_format = $attrs['date_range_format']['innerContent']['desktop']['value'] ?? 'MMMM D, YYYY';

		$icon_value = $attrs['icon']['innerContent']['desktop']['value'] ?? $parent_attrs_with_default['icon']['innerContent']['desktop']['value'] ?? [];
		$icon = '';

		if (!empty($icon_value) && $show_dropdown_icon == "on") {
			$icon = HTMLUtility::render(
				[
					'tag'               => 'span',
					'attributes'        => [
						'class' => 'event_filter_child__icon',
					],
					'childrenSanitizer' => 'esc_html', // Sanitize children
					'children'          => Utils::process_font_icon($icon_value),
				]
			);
		}

		$filter_options_cap = (int) apply_filters( 'decm_event_filter_options_query_cap', 150 );
		if ( $filter_options_cap < 25 ) {
			$filter_options_cap = 25;
		}
		$args =  array(
			'post_type' => 'tribe_events',
			'post_status' => 'publish',
			'posts_per_page'=> $filter_options_cap,
			'start_date'=>$filter_option_show=="future_data"?current_time( 'Y-m-d H:i:s' ):(($filter_option_show=='past_future_data')?"":""),
			'end_date'=> $filter_option_show=="past_data"?current_time( 'Y-m-d H:i:s' ):(($filter_option_show=='past_future_data')?"":""),		
		 );
		 $filter_organizer_id=array();
		 $filter_organizer_name=array();
		 $filter_venue_id=array();
		 $filter_venue_name=array();
		 $filter_city_name=array();
		 $filter_location_name=array();
		 $filter_country_name=array();
		 $filter_category_id=array();
		 $filter_category_name=array();
		 $filter_province_name=array();
		 $term_ids=array();
		 $singleArray=array();
		 $singleArraytag=array();
		 $filter_tag_name = array();
		 $filter_start_name = array();
		 $filter_end_name = array();

		 if ( is_plugin_active( 'the-events-calendar/the-events-calendar.php' ) ) {
		    $event_post=tribe_get_events($args);
		 }else{
			$event_post = array();
		 }

		 //	 if ( is_array( $category_list ) ) {
		//}
		// $category_list = get_the_terms( $event_post, 'tribe_events_cat' );
		 foreach ((array) $event_post as $post_index => $event ) {
			$filter_start_name[] =	tribe_get_start_date($event->ID,null,"Y"); 
			$filter_end_name[] = tribe_get_end_date($event->ID,null,"Y");
			$filter_organizer_id[] =  tribe_get_organizer_ids($event);
			$filter_organizer_name[] =  self::getOrganizerDataById($filter_organizer_id);
			//$filter_organizer_name[] =  tribe_get_organizer($event);
			$filter_venue_id[]=tribe_get_venue_id($event);
			$filter_venue_name[]=tribe_get_venue($event);
			$filter_city_name[]=tribe_get_city($event);
			$filter_location_name[]=tribe_get_address($event);
			$filter_country_name[]=tribe_get_country($event);
			$filter_province_name[]=tribe_get_province($event)!=null?tribe_get_province($event):tribe_get_region($event);
			$filter_category_name[]=get_the_terms( $event, 'tribe_events_cat' );
			$filter_tag_name[]=get_the_terms( $event, 'post_tag' );
				//$pageNos5[]=tribe_get_city($event);
			}
			if (is_array($filter_category_name) || is_object($filter_category_name)){
				foreach ($filter_category_name as $childArray)
				{
					if (is_array($childArray) || is_object($childArray)){
		
					foreach ($childArray as $value)
				{
					
				 $singleArray[] = $value;
				 }
				}
				}
				}
				if (is_array($filter_tag_name) || is_object($filter_tag_name)){
				foreach ($filter_tag_name as $childArraytag)
				{
					if (is_array($childArraytag) || is_object($childArraytag)){
				 foreach ($childArraytag as $value)
				{
					
				 $singleArraytag[] = $value;
				 }
				}
			}
			}
			$category_slug=wp_list_pluck($singleArray,'name');
			$category_term_id=wp_list_pluck($singleArray,'term_id');
			$tag_slug=wp_list_pluck($singleArraytag,'name');
			$tag_term_id=wp_list_pluck($singleArraytag,'term_id');
			$filter_organizer_data = $filter_organizer_name;
			$filter_venue_data=array_combine($filter_venue_id,$filter_venue_name);
			$filter_city_data=array_combine($filter_venue_id,$filter_city_name);
			$filter_location_data=array_combine($filter_venue_id,$filter_location_name);
			$filter_country_data=array_combine($filter_venue_id,$filter_country_name);
			$filter_category_data=array_combine($category_term_id,$category_slug);
			$filter_province_data=array_combine($filter_venue_id,$filter_province_name);
			$filter_tag_data=array_combine($tag_term_id,$tag_slug);
			$filter_data_combine = array($filter_organizer_data,$filter_venue_data,$filter_city_data,$filter_location_data,$filter_country_data,$filter_category_data,$filter_tag_data,$filter_province_data);
			$filter_start_date = array_combine($filter_start_name, $filter_start_name);
			$filter_end_date = array_combine($filter_end_name, $filter_end_name);	
			$decm_filters_years = $filter_start_date + $filter_end_date;


			$search_filter = "";
			$filter_DateRange = "";
			$filter_cost = "";
			$filter_order_by = "";
			$filter_country = "";
		//	$filter_select = "multi";
			$venue_filter  = "";
			$month_filter = "";
			$tag_filter = "";
			$city_filter = "";
			$year_filter = "";
			$category_filter = "";
			$time_filter = "";
			$status_filter = "";
			$future_past_filter = "";
			$location_filter = "";
			$location_filter = "";
		//	$show_display_inline = "";
			$filter_state = "";
			$filter_recurring = "";
			$filter_days = "";
			$filter_orgainzer = "";

		if($title === 'Search') {
			$search_filter .= HTMLUtility::render(
				[
					'tag'               => 'div',
					'attributes'        => [
						'class' => 'dec-filter-header dec-filter-header-search',
					],
					'childrenSanitizer' => 'et_core_esc_previously',
					'children'          => [
						[
							'tag'               => 'div',
							'attributes'        => [
								'class' => 'dec-filter-container',
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children'          => [
								[
									'tag'        => 'input',
									'attributes' => [
										'class'       => 'dec-filter-search__input',
										'name'        => 'dec-filter-search__input',
										'required'    => true,
										'type'        => 'text',
										'id'          => 'dec-filter-search__input-' . $a11y_uid,
										'placeholder' => ! empty( $custom_label ) ? $custom_label : __( 'Keyword', 'decm-divi-event-calendar-module' ),
										'aria-label'  => ! empty( $custom_label ) ? $custom_label : __( 'Keyword', 'decm-divi-event-calendar-module' ),
									],
								],
								// Uncomment if you want to include the reset button
								// [
								//     'tag'        => 'button',
								//     'attributes' => [
								//         'class' => 'close-icon',
								//         'type'  => 'reset',
								//         'onclick' => "document.getElementById('dec-filter-search__input').value = ''",
								//     ],
								// ],
							],
						],
						[
							'tag'        => 'button',
							'attributes' => [
								'type'  => 'button',
								'id'    => 'dec-find-events-' . $a11y_uid,
								'class' => 'dec-search-filter-button',
							],
							'children'  => $search_button_text,
						],
						[
							'tag'        => 'input',
							'attributes' => [
								'type'  => 'hidden',
								'name'  => 'search_search_criteria',
								'id'    => 'search_search_criteria',
								'value' => $search_search_criteria,
							],
						],
						[
							'tag'        => 'input',
							'attributes' => [
								'type'  => 'hidden',
								'name'  => 'search_description_logic',
								'id'    => 'search_description_logic',
								'value' => $search_description_logic,
							],
						],
					],
				]
			);
		} 

		if($title === "Day") {
			$dec_filter_label = __('Day', 'decm-divi-event-calendar-module');
			if (!empty($custom_label)) {
				$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			}
		
			$decm_filters_days = array(
				'Sunday'    => __('Sunday', 'decm-divi-event-calendar-module'),
				'Monday'    => __('Monday', 'decm-divi-event-calendar-module'),
				'Tuesday'   => __('Tuesday', 'decm-divi-event-calendar-module'),
				'Wednesday' => __('Wednesday', 'decm-divi-event-calendar-module'),
				'Thursday'  => __('Thursday', 'decm-divi-event-calendar-module'),
				'Friday'    => __('Friday', 'decm-divi-event-calendar-module'),
				'Saturday'  => __('Saturday', 'decm-divi-event-calendar-module'),
			);
		
			// Get WordPress start of week setting and reorder days accordingly
			$startOfWeek = (int) get_option('start_of_week', 1);
			$allDays = array_keys($decm_filters_days);
			$orderedDays = array_merge(
				array_slice($allDays, $startOfWeek),
				array_slice($allDays, 0, $startOfWeek)
			);
		
			// Prepare list items based on filter type
			$day_list_items = [];
			foreach ($orderedDays as $dayKey) {
				$dayName = $decm_filters_days[$dayKey];
				
				if ($filter_select == 'multi') {
					$day_list_items[] = HTMLUtility::render([
						'tag' => 'li',
						'attributes' => [
							'class' => 'dec-days-checkbox',
						],
						'childrenSanitizer' => 'et_core_esc_previously',
						'children' => HTMLUtility::render([
							'tag' => 'label',
							'attributes' => [
								'for' => 'day-' . $dayKey,
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children' => [
								HTMLUtility::render([
									'tag' => 'input',
									'attributes' => [
										'type' => 'checkbox',
										'name' => 'dec_filter_days',
										'id' => 'day-' . $dayKey,
										'value' => $dayKey,
									],
									'childrenSanitizer' => 'et_core_esc_previously',
								]),
								$dayName
							]
						])
					]);
				} else {
					$day_list_items[] = HTMLUtility::render([
						'tag' => 'li',
						'attributes' => [
							'class' => 'dec-days-list',
							'data-id' => $dayKey,
						],
						'childrenSanitizer' => 'et_core_esc_previously',
						'children' => $dayName
					]);
				}
			}
		
			// Render the complete filter
			$filter_days = HTMLUtility::render([
				'tag' => 'div',
				'attributes' => [
					'class' => 'dec-filter-bar dec-filter-day',
				],
				'childrenSanitizer' => 'et_core_esc_previously',
				'children' => [
					// Filter label container
					HTMLUtility::render([
						'tag' => 'div',
						'attributes' => [
							'class' => 'dec-filter-label',
						],
						'childrenSanitizer' => 'et_core_esc_previously',
						'children' => [
							// Filter label
							HTMLUtility::render([
								'tag' => 'span',
								'childrenSanitizer' => 'et_core_esc_previously',
								'children' => $dec_filter_label . $icon,
							]),
							// Current selection display
							HTMLUtility::render([
								'tag' => 'span',
								'attributes' => [
									'id' => 'dec-day-current-select',
								],
								'childrenSanitizer' => 'et_core_esc_previously',
								'children' => __('', 'decm-divi-event-calendar-module'),
							]),
							// Remove button
							HTMLUtility::render([
								'tag' => 'button',
								'attributes' => [
									'type' => 'button',
									'class' => 'dec-day-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
								],
								'childrenSanitizer' => 'et_core_esc_previously',
								'children' => '×',
							]),
						],
					]),
					// Day filter list
					HTMLUtility::render([
						'tag' => 'div',
						'attributes' => [
							'class' => 'dec-day-filter-list dec-filter-list',
						],
						'childrenSanitizer' => 'et_core_esc_previously',
						'children' => HTMLUtility::render([
							'tag' => 'ul',
							'childrenSanitizer' => 'et_core_esc_previously',
							'children' => $day_list_items,
						]),
					]),
				],
			]);
		}

		if($title === "Recurring"){
			$decm_filters_recurring = array(
				'false' => __('Yes', 'decm-divi-event-calendar-module'),
				'true' => __('No', 'decm-divi-event-calendar-module'),
			);
			
			$dec_filter_label = __('Recurring', 'decm-divi-event-calendar-module');
			if (!empty($custom_label)) {
				$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			}
			
			// Prepare list items based on filter type
			$recurring_list_items = [];
			foreach ((array) $decm_filters_recurring as $index => $value) {
				if ($filter_select == 'multi') {
					$recurring_list_items[] = HTMLUtility::render([
						'tag' => 'li',
						'attributes' => [
							'class' => 'dec-recurring-checkbox',
						],
						'children' => HTMLUtility::render([
							'tag' => 'label',
							'attributes' => [
								'for' => $index,
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children' => [
								HTMLUtility::render([
									'tag' => 'input',
									'attributes' => [
										'type' => 'checkbox',
										'name' => 'dec_filter_recurring',
										'id' => $index,
										'value' => $value,
									],
								]),
								' ',
								esc_html( $value ),
							],
						])
					]);
				} else {
					$recurring_list_items[] = HTMLUtility::render([
						'tag' => 'li',
						'attributes' => [
							'class' => 'dec-recurring-list',
							'data-id' => $index,
						],
						'children' => esc_html( $value )
					]);
				}
			}
			
			// Render the complete filter
			$filter_recurring = HTMLUtility::render([
				'tag' => 'div',
				'attributes' => [
					'class' => 'dec-filter-bar dec-filter-recurring',
				],
				'childrenSanitizer' => 'et_core_esc_previously',
				'children' => [
					// Filter label container
					HTMLUtility::render([
						'tag' => 'div',
						'attributes' => [
							'class' => 'dec-filter-label',
						],
						'childrenSanitizer' => 'et_core_esc_previously',
						'children' => [
							// Filter label
							HTMLUtility::render([
								'tag' => 'span',
								'childrenSanitizer' => 'et_core_esc_previously',
								'children' => $dec_filter_label.$icon,
							]),
							// Current recurring selection display
							HTMLUtility::render([
								'tag' => 'span',
								'attributes' => [
									'id' => 'dec-recurring-current-select',
								],
							]),
							// Remove button
							HTMLUtility::render([
								'tag' => 'button',
								'attributes' => [
									'type' => 'button',
									'class' => 'dec-recurring-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
								],
								'children' => '×',
							]),
						],
					]),
					// Recurring filter list
					HTMLUtility::render([
						'tag' => 'div',
						'attributes' => [
							'class' => 'dec-recurring-filter-list dec-filter-list',
						],
						'childrenSanitizer' => 'et_core_esc_previously',
						'children' => HTMLUtility::render([
							'tag' => 'ul',
							'childrenSanitizer' => 'et_core_esc_previously',
							'children' => $recurring_list_items,
						]),
					]),
				],
			]);

		}

		if($title === "Organizer"){
			$filter_data_combines = self::getUniqueOrganizers($filter_data_combine);

$dec_filter_label = __('Organizer', 'decm-divi-event-calendar-module');
if (!empty($custom_label)) {
    $dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

// Sort alphabetically if enabled
if ($show_alphabetical_order == "on") {
    asort($filter_data_combines);
}

// Prepare list items based on filter type
$organizer_list_items = [];
foreach ($filter_data_combines as $key => $value) {
    if ($filter_select == 'multi') {
        if (!empty($value) && tribe_get_organizers($key) != "") {
            $organizer_list_items[] = HTMLUtility::render([
                'tag' => 'li',
                'attributes' => [
                    'class' => 'dec-organizer-checkbox',
                ],
                'childrenSanitizer' => 'et_core_esc_previously',
                'children' => HTMLUtility::render([
                    'tag' => 'label',
                    'attributes' => [
                        'for' => $key,
                    ],
                    'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => [
                        HTMLUtility::render([
                            'tag' => 'input',
                            'attributes' => [
                                'type' => 'checkbox',
                                'name' => 'dec_filter_organizer',
                                'id' => $key,
                                'value' => $value,
                            ],
                        ]),
                        ' ',
                        esc_html( $value ),
                    ],
                ])
            ]);
        }
    } else {
        if (tribe_get_organizer($key) != "") {
            $organizer_list_items[] = HTMLUtility::render([
                'tag' => 'li',
                'attributes' => [
                    'class' => 'dec-organizer-list',
                    'data-id' => $key,
                ],
                'children' => esc_html( $value )
            ]);
        }
    }
}

// Render the complete filter
$filter_orgainzer = HTMLUtility::render([
    'tag' => 'div',
    'attributes' => [
        'class' => 'dec-filter-bar dec-organizer-filter',
    ],
    'childrenSanitizer' => 'et_core_esc_previously',
    'children' => [
        // Filter label container
        HTMLUtility::render([
            'tag' => 'div',
            'attributes' => [
                'class' => 'dec-filter-label',
            ],
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => [
                // Filter label
                HTMLUtility::render([
                    'tag' => 'span',
					'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => $dec_filter_label.$icon,
                ]),
                // Current organizer selection display
                HTMLUtility::render([
                    'tag' => 'span',
                    'attributes' => [
                        'id' => 'dec-organizer-current-select',
                    ],
                ]),
                // Remove button
                HTMLUtility::render([
                    'tag' => 'button',
                    'attributes' => [
                        'type' => 'button',
                        'class' => 'dec-organizer-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
                    ],
                    'children' => '×',
                ]),
            ],
        ]),
        // Organizer filter list
        HTMLUtility::render([
            'tag' => 'div',
            'attributes' => [
                'class' => 'dec-organizer-filter-list dec-filter-list',
            ],
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => HTMLUtility::render([
                'tag' => 'ul',
                'childrenSanitizer' => 'et_core_esc_previously',
                'children' => $organizer_list_items,
            ]),
        ]),
    ],
]);
		}


		if($title === "Country"){
			$dec_filter_label = __('Country', 'decm-divi-event-calendar-module');
if (!empty($custom_label)) {
    $dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

// Sort data if alphabetical order is enabled
if ($show_alphabetical_order == "on") {
    asort($filter_data_combine[4]);
}

// Prepare list items based on filter type
$country_list_items = [];
foreach (array_filter(array_unique($filter_data_combine[4])) as $key => $value) {
    if (tribe_get_country($key) != "") {
        $country_label = function_exists('decm_translate_country_name')
            ? decm_translate_country_name($value)
            : $value;

        if ($filter_select == 'multi') {
            $country_list_items[] = HTMLUtility::render([
                'tag' => 'li',
                'attributes' => [
                    'class' => 'dec-country-checkbox',
                ],
				'childrenSanitizer' => 'et_core_esc_previously',
                'children' => HTMLUtility::render([
                    'tag' => 'label',
                    'attributes' => [
                        'for' => $key.'_3',
                    ],
					'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => [
                        HTMLUtility::render([
                            'tag' => 'input',
                            'attributes' => [
                                'type' => 'checkbox',
                                'name' => 'dec_filter_country',
                                'id' => $key.'_3',
                                'value' => $value,
                            ],
                        ]),
                        ' ',
                        $country_label,
                    ],
                ])
            ]);
        } else {
            $country_list_items[] = HTMLUtility::render([
                'tag' => 'li',
                'attributes' => [
                    'class' => 'dec-country-list',
                    'data-id' => $key,
                    'data-value' => $value,
                ],
                'children' => $country_label
            ]);
        }
    }
}

// Render the complete filter
$filter_country = HTMLUtility::render([
    'tag' => 'div',
    'attributes' => [
        'class' => 'dec-filter-bar dec-country-filter',
    ],
    'childrenSanitizer' => 'et_core_esc_previously',
    'children' => [
        // Filter label container
        HTMLUtility::render([
            'tag' => 'div',
            'attributes' => [
                'class' => 'dec-filter-label',
            ],
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => [
                // Filter label
                HTMLUtility::render([
                    'tag' => 'span',
					'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => $dec_filter_label.$icon,
                ]),
                // Current country selection display
                HTMLUtility::render([
                    'tag' => 'span',
                    'attributes' => [
                        'id' => 'dec-country-current-select',
                    ],
                ]),
                // Remove button
                HTMLUtility::render([
                    'tag' => 'button',
                    'attributes' => [
                        'type' => 'button',
                        'class' => 'dec-country-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
                    ],
                    'children' => '×',
                ]),
            ],
        ]),
        // Country filter list
        HTMLUtility::render([
            'tag' => 'div',
            'attributes' => [
                'class' => 'dec-country-filter-list dec-filter-list',
            ],
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => [
                HTMLUtility::render([
                    'tag' => 'span',
                    'attributes' => [
                        'class' => 'dec-country-filter-selection-list',
                    ],
                ]),
                HTMLUtility::render([
                    'tag' => 'ul',
                    'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => $country_list_items,
                ]),
            ],
        ]),
    ],
]);
		}
		if($title === "State"){
			$dec_filter_label = __('State/Province', 'decm-divi-event-calendar-module');
if (!empty($custom_label)) {
    $dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

// Sort data if alphabetical order is enabled
if ($show_alphabetical_order == "on") {
    asort($filter_data_combine[7]);
}

// Prepare list items based on filter type
$state_list_items = [];
foreach (array_filter(array_unique($filter_data_combine[7])) as $key => $value) {
    if ($filter_select == 'multi') {
        $state_list_items[] = HTMLUtility::render([
            'tag' => 'li',
            'attributes' => [
                'class' => 'dec-state-checkbox',
            ],
			'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
            'children' => HTMLUtility::render([
                'tag' => 'label',
                'attributes' => [
                    'for' => $key.'_4',
                ],
				'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
                'children' => [
                    HTMLUtility::render([
                        'tag' => 'input',
                        'attributes' => [
                            'type' => 'checkbox',
                            'name' => 'dec_filter_state',
                            'id' => $key.'_4',
                            'value' => $value,
                        ],
                    ]),
                    ' ',
                    esc_html( $value ),
                ],
            ])
        ]);
    } else {
        if (tribe_get_province($key) != "" || tribe_get_region($key) != "") {
            $state_list_items[] = HTMLUtility::render([
                'tag' => 'li',
                'attributes' => [
                    'class' => 'dec-state-list',
                    'data-id' => $key,
                ],
                'children' => esc_html( $value )
            ]);
        }
    }
}

// Render the complete filter
$filter_state = HTMLUtility::render([
    'tag' => 'div',
    'attributes' => [
        'class' => 'dec-filter-bar dec-state-filter',
    ],
    'childrenSanitizer' => 'et_core_esc_previously',
    'children' => [
        // Filter label container
        HTMLUtility::render([
            'tag' => 'div',
            'attributes' => [
                'class' => 'dec-filter-label',
            ],
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => [
                // Filter label
                HTMLUtility::render([
                    'tag' => 'span',
					'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => $dec_filter_label.$icon,
                ]),
                // Current state selection display
                HTMLUtility::render([
                    'tag' => 'span',
                    'attributes' => [
                        'id' => 'dec-state-current-select',
                    ],
                ]),
                // Remove button
                HTMLUtility::render([
                    'tag' => 'button',
                    'attributes' => [
                        'type' => 'button',
                        'class' => 'dec-state-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
                    ],
                    'children' => '×',
                ]),
            ],
        ]),
        // State filter list
        HTMLUtility::render([
            'tag' => 'div',
            'attributes' => [
                'class' => 'dec-state-filter-list dec-filter-list',
            ],
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => [
                HTMLUtility::render([
                    'tag' => 'span',
                    'attributes' => [
                        'class' => 'dec-state-filter-selection-list',
                    ],
                ]),
                HTMLUtility::render([
                    'tag' => 'ul',
                    'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => $state_list_items,
                ]),
            ],
        ]),
    ],
]);
		}

				
		if ($title === 'Venue') {
			// Set the filter label
			$dec_filter_label = __('Venue', 'decm-divi-event-calendar-module');
			if (!empty($custom_label)) {
				$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			}
		
			// Generate the list items based on $filter_select
			$output_items = [];
			foreach ($filter_data_combine[1] as $key => $value) {
				if (tribe_get_venue($key) != "") {
					if ($filter_select == 'multi') {
						// Checkbox list items
						$output_items[] = HTMLUtility::render(
							[
								'tag'        => 'li',
								'attributes' => [
									'class' => 'dec-venue-checkbox',
								],
								'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
								'children'   => HTMLUtility::render(
									[
										'tag'        => 'label',
										'attributes' => [
											'for' => $key,
										],
										'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
										'children'   => [
											HTMLUtility::render(
												[
													'tag'        => 'input',
													'attributes' => [
														'type'  => 'checkbox',
														'name'  => 'dec_filter_venue',
														'id'    => $key,
														'value' => $value,
													],
												]
											),
											esc_html( $value ),
										],
									]
								),
							]
						);
					} else {
						// Simple list items
						$output_items[] = HTMLUtility::render(
							[
								'tag'        => 'li',
								'attributes' => [
									'class'    => 'dec-venue-list',
									'data-id' => $key,
								],
								'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
								'children'   => esc_html( $value ),
							]
						);
					}
				}
			}
		
			// Wrap the list items in a <ul>
			$output = HTMLUtility::render(
				[
					'tag'        => 'ul',
					'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
					'children'   => $output_items,
				]
			);
		
			// Build the filter bar
			$venue_filter = HTMLUtility::render(
				[
					'tag'               => 'div',
					'attributes'        => [
						'class' => 'dec-filter-bar dec-venue-filter',
					],
					'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
					'children'          => [
						// Filter label
						HTMLUtility::render(
							[
								'tag'        => 'div',
								'attributes' => [
									'class' => 'dec-filter-label',
								],
								'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
								'children'   => [
									HTMLUtility::render(
										[
											'tag'      => 'span',
											'childrenSanitizer' => 'et_core_esc_previously',
											'children' => $dec_filter_label.$icon, // Use dynamic label
										]
									),
									HTMLUtility::render(
										[
											'tag'      => 'span',
											'attributes' => [
												'id' => 'dec-venue-current-select',
											],
										]
									),
									HTMLUtility::render(
										[
											'tag'        => 'button',
											'attributes' => [
												'type'  => 'button',
												'class' => 'dec-venue-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
											],
											'children'   => '×',
										]
									),
								],
							]
						),
						// Filter list
						HTMLUtility::render(
							[
								'tag'        => 'div',
								'attributes' => [
									'class' => 'dec-venue-filter-list dec-filter-list',
								],
								'childrenSanitizer' => 'et_core_esc_previously',
								'children'   => $output,
							]
						),
					],
				]
			);
		}


		if ($title === 'Tag') {

			 // Set the filter label
			 $dec_filter_label = __('Tag', 'decm-divi-event-calendar-module');
			 if (!empty($custom_label)) {
				 $dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			 }
		 
			 // Sort tags alphabetically if enabled
			 if ($show_alphabetical_order == "on") {
				 asort($filter_data_combine[6]);
			 }
		 
			 // Generate the list items based on $filter_select
			 $output_items = [];
			 foreach ($filter_data_combine[6] as $key => $value) {
				 if ($filter_select == 'multi') {
					 // Checkbox list items
					 $output_items[] = HTMLUtility::render(
						 [
							 'tag'        => 'li',
							 'attributes' => [
								 'class' => 'dec-tag-checkbox',
							 ],
							 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
							 'children'   => HTMLUtility::render(
								 [
									 'tag'        => 'label',
									 'attributes' => [
										 'for' => $key,
									 ],
									 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
									 'children'   => [
										 HTMLUtility::render(
											 [
												 'tag'        => 'input',
												 'attributes' => [
													 'type'  => 'checkbox',
													 'name'  => 'dec_filter_tag',
													 'id'    => $key,
													 'value' => $value,
												 ],
											 ]
										 ),
										 esc_html( $value ),
									 ],
								 ]
							 ),
						 ]
					 );
				 } else {
					 // Simple list items
					 $output_items[] = HTMLUtility::render(
						 [
							 'tag'        => 'li',
							 'attributes' => [
								 'class'    => 'dec-tag-list',
								 'data-id' => $key,
							 ],
							 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
							 'children'   => esc_html( $value ),
						 ]
					 );
				 }
			 }
		 
			 // Wrap the list items in a <ul>
			 $output = HTMLUtility::render(
				 [
					 'tag'        => 'ul',
					 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
					 'children'   => $output_items,
				 ]
			 );
		 
			 // Build the filter bar
			 $tag_filter = HTMLUtility::render(
				 [
					 'tag'               => 'div',
					 'attributes'        => [
						 'class' => 'dec-filter-bar dec-filter-tag',
					 ],
					 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
					 'children'          => [
						 // Filter label
						 HTMLUtility::render(
							 [
								 'tag'        => 'div',
								 'attributes' => [
									 'class' => 'dec-filter-label',
									//  'data-icon' => $custom_icon,
									//  'data-icon-tablet' => $custom_icon_tablet,
									//  'data-icon-phone' => $custom_icon_phone,
								 ],
								 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
								 'children'   => [
									 HTMLUtility::render(
										 [
											 'tag'      => 'span',
											 'childrenSanitizer' => 'et_core_esc_previously',
											 'children' => $dec_filter_label.$icon, // Use dynamic label
										 ]
									 ),
									 HTMLUtility::render(
										 [
											 'tag'      => 'span',
											 'attributes' => [
												 'id' => 'dec-tag-current-select',
											 ],
										 ]
									 ),
									 HTMLUtility::render(
										 [
											 'tag'        => 'button',
											 'attributes' => [
												 'type'  => 'button',
												 'class' => 'dec-tag-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
											 ],
											 'children'   => '×',
										 ]
									 ),
								 ],
							 ]
						 ),
						 // Filter list
						 HTMLUtility::render(
							 [
								 'tag'        => 'div',
								 'attributes' => [
									 'class' => 'dec-tag-filter-list dec-filter-list',
								 ],
								 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
								 'children'   => $output,
							 ]
						 ),
					 ],
				 ]
			 );		 

		}



		if($title === "Month"){
			 // Set the filter label
			 $dec_filter_label = __('Month', 'decm-divi-event-calendar-module');
			 if (!empty($custom_label)) {
				 $dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			 }
		 
			 // Define the months array
			 $decm_filters_months = [
				 '01' => __('January', 'decm-divi-event-calendar-module'),
				 '02' => __('February', 'decm-divi-event-calendar-module'),
				 '03' => __('March', 'decm-divi-event-calendar-module'),
				 '04' => __('April', 'decm-divi-event-calendar-module'),
				 '05' => __('May', 'decm-divi-event-calendar-module'),
				 '06' => __('June', 'decm-divi-event-calendar-module'),
				 '07' => __('July', 'decm-divi-event-calendar-module'),
				 '08' => __('August', 'decm-divi-event-calendar-module'),
				 '09' => __('September', 'decm-divi-event-calendar-module'),
				 '10' => __('October', 'decm-divi-event-calendar-module'),
				 '11' => __('November', 'decm-divi-event-calendar-module'),
				 '12' => __('December', 'decm-divi-event-calendar-module'),
			 ];
		 
			 // Generate the list items based on $filter_select
			 $output_items = [];
			 foreach ($decm_filters_months as $index => $value) {
				 if ($filter_select == 'multi') {
					 // Checkbox list items
					 $output_items[] = HTMLUtility::render(
						 [
							 'tag'        => 'li',
							 'attributes' => [
								 'class' => 'dec-months-checkbox',
							 ],
							 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
							 'children'   => HTMLUtility::render(
								 [
									 'tag'        => 'label',
									 'attributes' => [
										 'for' => $index,
									 ],
									 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
									 'children'   => [
										 HTMLUtility::render(
											 [
												 'tag'        => 'input',
												 'attributes' => [
													 'type'  => 'checkbox',
													 'name'  => 'dec_filter_months',
													 'id'    => $index,
													 'value' => $value,
												 ],
											 ]
										 ),
										 esc_html( $value ),
									 ],
								 ]
							 ),
						 ]
					 );
				 } else {
					 // Simple list items
					 $output_items[] = HTMLUtility::render(
						 [
							 'tag'        => 'li',
							 'attributes' => [
								 'class'    => 'dec-months-list',
								 'data-id' => $index,
							 ],
							 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
							 'children'   => esc_html( $value ),
						 ]
					 );
				 }
			 }
		 
			 // Wrap the list items in a <ul>
			 $output = HTMLUtility::render(
				 [
					 'tag'        => 'ul',
					 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
					 'children'   => $output_items,
				 ]
			 );
		 
			 // Build the filter bar
			 $month_filter = HTMLUtility::render(
				 [
					 'tag'               => 'div',
					 'attributes'        => [
						 'class' => 'dec-filter-bar dec-filter-month',
					 ],
					 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
					 'children'          => [
						 // Filter label
						 HTMLUtility::render(
							 [
								 'tag'        => 'div',
								 'attributes' => [
									 'class' => 'dec-filter-label',
									//  'data-icon' => $custom_icon,
									//  'data-icon-tablet' => $custom_icon_tablet,
									//  'data-icon-phone' => $custom_icon_phone,
								 ],
								 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
								 'children'   => [
									 HTMLUtility::render(
										 [
											 'tag'      => 'span',
											 'childrenSanitizer' => 'et_core_esc_previously',
											 'children' => $dec_filter_label.$icon, // Use dynamic label
										 ]
									 ),
									 HTMLUtility::render(
										 [
											 'tag'      => 'span',
											 'attributes' => [
												 'id' => 'dec-month-current-select',
											 ],
										 ]
									 ),
									 HTMLUtility::render(
										 [
											 'tag'        => 'button',
											 'attributes' => [
												 'type'  => 'button',
												 'class' => 'dec-month-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
											 ],
											 'children'   => '×',
										 ]
									 ),
								 ],
							 ]
						 ),
						 // Filter list
						 HTMLUtility::render(
							 [
								 'tag'        => 'div',
								 'attributes' => [
									 'class' => 'dec-month-filter-list dec-filter-list',
								 ],
								 'childrenSanitizer' => 'et_core_esc_previously', // Add sanitizer
								 'children'   => $output,
							 ]
						 ),
					 ],
				 ]
			 );
		 
		}

		if($title === "Year"){
			$dec_filter_label = __('Year', 'decm-divi-event-calendar-module');
		
			if (!empty($custom_label)) {
				$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			}
		
			// Prepare the filter list items
			$filter_list_items = [];
			if ($filter_select == 'multi') {
				foreach ((array) $decm_filters_years as $index => $value) {
					$filter_list_items[] = HTMLUtility::render(
						[
							'tag'        => 'li',
							'attributes' => [
								'class' => 'dec-years-checkbox',
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children' => HTMLUtility::render(
								[
									'tag'  => 'label',
									'attributes' => [
										'for' => $index,
									],
									'childrenSanitizer' => 'et_core_esc_previously',
									'children' => [
										HTMLUtility::render(
											[
												'tag'        => 'input',
												'attributes' => [
													'type'  => 'checkbox',
													'name'  => 'dec_filter_years',
													'id'    => $index,
													'value' => $index,
												],
											]
										),
										esc_html( $value ),
									],
								]
							),
						]
					);
				}
			} else {
				foreach ((array) $decm_filters_years as $index => $value) {
					$filter_list_items[] = HTMLUtility::render(
						[
							'tag'        => 'li',
							'attributes' => [
								'class' => 'dec-years-list',
								'data-id' => $index,
							],
							'children' => esc_html( $value ),
						]
					);
				}
			}
			
			// Wrap list items in a ul
			$filter_list_content = HTMLUtility::render(
				[
					'tag'        => 'ul',
					'attributes' => [
						'class' => 'dec-years-ul',
					],
					'childrenSanitizer' => 'et_core_esc_previously',
					'children'   => implode('', $filter_list_items),
				]
			);
		
			// Render the filter bar
			$year_filter = HTMLUtility::render(
				[
					'tag'               => 'div',
					'attributes'        => [
						'class' => 'dec-filter-bar dec-filter-year',
					],
					'childrenSanitizer' => 'et_core_esc_previously',
					'children'          => [
						// Filter label
						HTMLUtility::render(
							[
								'tag'        => 'div',
								'attributes' => [
									'class'           => 'dec-filter-label',
									// 'data-icon'       => $custom_icon,
									// 'data-icon-tablet' => $custom_icon_tablet,
									// 'data-icon-phone' => $custom_icon_phone,
								],
								'childrenSanitizer' => 'et_core_esc_previously',
								'children'   => [
									HTMLUtility::render(
										[
											'tag'      => 'span',
											'childrenSanitizer' => 'et_core_esc_previously',
											'children' => $dec_filter_label.$icon,
										]
									),
									HTMLUtility::render(
										[
											'tag'      => 'span',
											'attributes' => [
												'id' => 'dec-year-current-select',
											],
										]
									),
									HTMLUtility::render(
										[
											'tag'        => 'button',
											'attributes' => [
												'type'  => 'button',
												'class' => 'dec-year-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
											],
											'children'   => '×',
										]
									),
								],
							]
						),
						// Filter list
						HTMLUtility::render(
							[
								'tag'        => 'div',
								'attributes' => [
									'class' => 'dec-year-filter-list dec-filter-list',
								],
								'childrenSanitizer' => 'et_core_esc_previously',
								'children'   => $filter_list_content, // Use the ul-wrapped content
							]
						),
					],
				]
			);
		}

			      if($title === "Category"){
									$dec_filter_label = __('Category', 'decm-divi-event-calendar-module');

								if (!empty($custom_label)) {
									$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
								}

								$categories = get_categories([
									'taxonomy' => 'tribe_events_cat',
								]);

								if ($show_alphabetical_order == "on") {
									asort($filter_data_combine[5]);
								}

								$category_filter = '';

								if ($show_display_inline == "on") {
									if ($filter_select == 'multi') {
										$category_filter .= HTMLUtility::render(
											[
												'tag'        => 'div',
												'attributes' => [
													'class' => 'dec-filter-event-inline custom__ul_boxes',
												],
												'childrenSanitizer' => 'et_core_esc_previously',
												'children'   => array_map(
													function ($key, $value) {
														return HTMLUtility::render(
															[
																'tag'        => 'div',
																'attributes' => [
																	'class' => 'custom__li_filter dec-filter-bar dec-filter-event-category-inline',
																	'data-id' => $key,
																],
																'childrenSanitizer' => 'et_core_esc_previously',
																'children' => HTMLUtility::render(
																	[
																		'tag'  => 'label',
																		'attributes' => [
																			'for'   => $key,
																			'class' => 'lbl-checkbox',
																			'style' => 'display: inline-block; cursor:pointer; border-radius:50px;',
																		],
																		'childrenSanitizer' => 'et_core_esc_previously',
																		'children' => [
																			HTMLUtility::render(
																				[
																					'tag'        => 'input',
																					'attributes' => [
																						'type'  => 'checkbox',
																						'class' => 'custom__input screen-reader-text',
																						'name'  => 'dec_filter_category',
																						'id'    => $key,
																						'value' => $value,
																						'aria-label' => esc_attr($value),
																					],
																				]
																			),
																			esc_html( $value ),
																		],
																	]
																),
															]
														);
													},
													array_keys($filter_data_combine[5]),
													array_values($filter_data_combine[5])
												),
											]
										);
									} else {
										$category_filter .= HTMLUtility::render(
											[
												'tag'        => 'div',
												'attributes' => [
													'class' => 'dec-filter-event-inline',
												],
												'childrenSanitizer' => 'et_core_esc_previously',
												'children'   => array_map(
													function ($key, $value) {
														return HTMLUtility::render(
															[
																'tag'        => 'li',
																'attributes' => [
																	'class'  => 'dec-filter-bar dec-filter-event-category-inline',
																	'data-id' => $key,
																],
																'children' => esc_html( $value ),
															]
														);
													},
													array_keys($filter_data_combine[5]),
													array_values($filter_data_combine[5])
												),
											]
										);
									}
								} else {
									if ($filter_select == 'multi') {
										$output = HTMLUtility::render(
											[
												'tag'        => 'ul',
												'childrenSanitizer' => 'et_core_esc_previously',
												'children'   => array_map(
													function ($key, $value) {
														return HTMLUtility::render(
															[
																'tag'        => 'li',
																'attributes' => [
																	'class' => 'decm-filter-catrgory-checkbox',
																],
																'childrenSanitizer' => 'et_core_esc_previously',
																'children' => HTMLUtility::render(
																	[
																		'tag'  => 'label',
																		'attributes' => [
																			'for' => $key,
																		],
																		'childrenSanitizer' => 'et_core_esc_previously',
																		'children' => [
																			HTMLUtility::render(
																				[
																					'tag'        => 'input',
																					'attributes' => [
																						'type'  => 'checkbox',
																						'name'  => 'dec_filter_category',
																						'id'    => $key,
																						'value' => $value,
																					],
																				]
																			),
																			esc_html( $value ),
																		],
																	]
																),
															]
														);
													},
													array_keys($filter_data_combine[5]),
													array_values($filter_data_combine[5])
												),
											]
										);
									} else {
										$output = HTMLUtility::render(
											[
												'tag'        => 'ul',
												'childrenSanitizer' => 'et_core_esc_previously',
												'children'   => array_map(
													function ($key, $value) {
														return HTMLUtility::render(
															[
																'tag'        => 'li',
																'attributes' => [
																	'class'  => 'decm-filter-catrgory-list',
																	'tabindex' => '0',
																	'data-id' => $key,
																],
																'children' => esc_html( $value ),
															]
														);
													},
													array_keys($filter_data_combine[5]),
													array_values($filter_data_combine[5])
												),
											]
										);
									}

									$category_filter .= HTMLUtility::render(
										[
											'tag'               => 'div',
											'attributes'        => [
												'class' => 'dec-filter-bar dec-filter-event-category',
											],
											'childrenSanitizer' => 'et_core_esc_previously',
											'children'          => [
												// Filter label
												HTMLUtility::render(
													[
														'tag'        => 'div',
														'attributes' => [
															'class'           => 'dec-filter-label',
															'tabindex'       => '0',
															// 'data-icon'      => $custom_icon,
															// 'data-icon-tablet' => $custom_icon_tablet,
															// 'data-icon-phone' => $custom_icon_phone,
														],
														'childrenSanitizer' => 'et_core_esc_previously',
														'children'   => [
															HTMLUtility::render(
																[
																	'tag'      => 'span',
																	'childrenSanitizer' => 'et_core_esc_previously',
																	'children' => $dec_filter_label.$icon, // Use dynamic label
																]
															),
															HTMLUtility::render(
																[
																	'tag'      => 'span',
																	'attributes' => [
																		'id' => 'dec-event-current-select',
																	],
																]
															),
															HTMLUtility::render(
																[
																	'tag'        => 'button',
																	'attributes' => [
																		'type'  => 'button',
																		'class' => 'dec-category-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
																	],
																	'children'   => '×',
																]
															),
														],
													]
												),
												// Filter list
												HTMLUtility::render(
													[
														'tag'        => 'div',
														'attributes' => [
															'class' => 'dec-event-category-filter-list dec-filter-list',
														],
														'childrenSanitizer' => 'et_core_esc_previously',
														'children'   => $output,
													]
												),
											],
										]
									);
								}
								}


			if($title === "Time"){
								$dec_filter_label = __('Time', 'decm-divi-event-calendar-module');

							if (!empty($custom_label)) {
								$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
							}

							$decm_filters_Days = [
								'allDays'   => __('All Day', 'decm-divi-event-calendar-module'),
								'morning'   => __('Morning', 'decm-divi-event-calendar-module'),
								'afternoon' => __('Afternoon', 'decm-divi-event-calendar-module'),
								'evening'   => __('Evening', 'decm-divi-event-calendar-module'),
								'night'     => __('Night', 'decm-divi-event-calendar-module'),
							];

							$time_filter = HTMLUtility::render(
								[
									'tag'               => 'div',
									'attributes'        => [
										'class' => 'dec-filter-bar dec-filter-time',
									],
									'childrenSanitizer' => 'et_core_esc_previously',
									'children'          => [
										// Filter label
										HTMLUtility::render(
											[
												'tag'        => 'div',
												'attributes' => [
													'class'           => 'dec-filter-label',
													// 'data-icon'       => $custom_icon,
													// 'data-icon-tablet' => $custom_icon_tablet,
													// 'data-icon-phone' => $custom_icon_phone,
												],
												'childrenSanitizer' => 'et_core_esc_previously',
												'children'   => [
													HTMLUtility::render(
														[
															'tag'      => 'span',
															'childrenSanitizer' => 'et_core_esc_previously',
															'children' => $dec_filter_label.$icon,
														]
													),
													HTMLUtility::render(
														[
															'tag'      => 'span',
															'attributes' => [
																'id' => 'dec-time-current-select',
															],
														]
													),
													HTMLUtility::render(
														[
															'tag'        => 'button',
															'attributes' => [
																'type'  => 'button',
																'class' => 'dec-time-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
															],
															'children'   => '×',
														]
													),
												],
											]
										),
										// Filter list
										HTMLUtility::render(
											[
												'tag'        => 'div',
												'attributes' => [
													'class' => 'dec-time-filter-list dec-filter-list',
												],
												'childrenSanitizer' => 'et_core_esc_previously',
												'children'   => HTMLUtility::render(
													[
														'tag'        => 'ul',
														'childrenSanitizer' => 'et_core_esc_previously',
														'children'   => array_map(
															function ($index, $value) {
																return HTMLUtility::render(
																	[
																		'tag'        => 'li',
																		'attributes' => [
																			'class'  => 'dec-time-list',
																			'data-id' => $index,
																		],
																		'children' => esc_html( $value ),
																	]
																);
															},
															array_keys($decm_filters_Days),
															array_values($decm_filters_Days)
														),
													]
												),
											]
										),
									],
								]
							);
								}

								if($title === "Status"){

									$decm_filters_status = [
										'scheduled' => __('Scheduled', 'decm-divi-event-calendar-module'),
										'canceled'  => __('Canceled', 'decm-divi-event-calendar-module'),
										'postponed' => __('Postponed', 'decm-divi-event-calendar-module'),
									];
									
									$dec_filter_label = __('Status', 'decm-divi-event-calendar-module');
									
									if (!empty($custom_label)) {
										$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
									}
									
									$status_filter = HTMLUtility::render(
										[
											'tag'               => 'div',
											'attributes'        => [
												'class' => 'dec-filter-bar dec-filter-status',
											],
											'childrenSanitizer' => 'et_core_esc_previously',
											'children'          => [
												// Filter label
												HTMLUtility::render(
													[
														'tag'        => 'div',
														'attributes' => [
															'class'           => 'dec-filter-label',
															// 'data-icon'       => $custom_icon,
															// 'data-icon-tablet' => $custom_icon_tablet,
															// 'data-icon-phone' => $custom_icon_phone,
														],
														'childrenSanitizer' => 'et_core_esc_previously',
														'children'   => [
															HTMLUtility::render(
																[
																	'tag'      => 'span',
																	'childrenSanitizer' => 'et_core_esc_previously',
																	'children' => $dec_filter_label.$icon,
																]
															),
															HTMLUtility::render(
																[
																	'tag'      => 'span',
																	'attributes' => [
																		'id' => 'dec-status-current-select',
																	],
																]
															),
															HTMLUtility::render(
																[
																	'tag'        => 'button',
																	'attributes' => [
																		'type'  => 'button',
																		'class' => 'dec-status-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
																	],
																	'children'   => '×',
																]
															),
														],
													]
												),
												// Filter list
												HTMLUtility::render(
													[
														'tag'        => 'div',
														'attributes' => [
															'class' => 'dec-status-filter-list dec-filter-list',
														],
														'childrenSanitizer' => 'et_core_esc_previously',
														'children'   => HTMLUtility::render(
															[
																'tag'        => 'ul',
																'childrenSanitizer' => 'et_core_esc_previously',
																'children'   => array_map(
																	function ($index, $value) use ($filter_select) {
																		if ($filter_select == 'multi') {
																			return HTMLUtility::render(
																				[
																					'tag'        => 'li',
																					'attributes' => [
																						'class' => 'dec-status-checkbox',
																					],
																					'childrenSanitizer' => 'et_core_esc_previously',
																					'children' => HTMLUtility::render(
																						[
																							'tag'  => 'label',
																							'attributes' => [
																								'for' => $index,
																							],
																							'childrenSanitizer' => 'et_core_esc_previously',
																							'children' => [
																								HTMLUtility::render(
																									[
																										'tag'        => 'input',
																										'attributes' => [
																											'type'  => 'checkbox',
																											'name'  => 'dec_filter_status',
																											'id'    => $index,
																											'value' => $value,
																										],
																									]
																								),
																								esc_html( $value ),
																							],
																						]
																					),
																				]
																			);
																		} else {
																			return HTMLUtility::render(
																				[
																					'tag'        => 'li',
																					'attributes' => [
																						'class'  => 'dec-status-list',
																						'data-id' => $index,
																					],
																					'children' => esc_html( $value ),
																				]
																			);
																		}
																	},
																	array_keys($decm_filters_status),
																	array_values($decm_filters_status)
																),
															]
														),
													]
												),
											],
										]
									);

								}

			if($title === "City"){
									$dec_filter_label = __('City', 'decm-divi-event-calendar-module');

							if (!empty($custom_label)) {
								$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
							}

							// $args = [
							// 	'post_type' => 'tribe_venue',
							// ];
							// $loop = new WP_Query($args);

							$cities = array();
							foreach ( (array) $filter_data_combine[2] as $venue_id => $city_name ) {
								$city_name = trim( (string) $city_name );
								if ( '' === $city_name || ! tribe_get_venue( $venue_id ) ) {
									continue;
								}
								if ( ! isset( $cities[ $city_name ] ) ) {
									$cities[ $city_name ] = $venue_id;
								}
							}

							if ( self::is_filter_toggle_on( $show_alphabetical_order ) ) {
								uksort( $cities, 'strnatcasecmp' );
							}

							// Prepare the filter list items
							$filter_list_items = [];
							if ($filter_select == 'multi') {
								foreach ( $cities as $city_name => $venue_id ) {
									$filter_list_items[] = HTMLUtility::render(
										[
											'tag'        => 'li',
											'attributes' => [
												'class' => 'dec-city-checkbox',
											],
											'childrenSanitizer' => 'et_core_esc_previously',
											'children' => HTMLUtility::render(
												[
													'tag'  => 'label',
													'attributes' => [
														'for' => $venue_id . '_2',
													],
													'childrenSanitizer' => 'et_core_esc_previously',
													'children' => [
														HTMLUtility::render(
															[
																'tag'        => 'input',
																'attributes' => [
																	'type'  => 'checkbox',
																	'name'  => 'dec_filter_city',
																	'id'    => $venue_id . '_2',
																	'value' => $city_name,
																],
															]
														),
														$city_name,
													],
												]
											),
										]
									);
								}
							} else {
								foreach ( $cities as $city_name => $venue_id ) {
									$filter_list_items[] = HTMLUtility::render(
										[
											'tag'        => 'li',
											'attributes' => [
												'class'     => 'dec-city-list',
												'data-id'   => $venue_id,
												'data-value' => $city_name,
											],
											'children' => $city_name,
										]
									);
								}
							}

							// Render the filter bar
							$city_filter = HTMLUtility::render(
								[
									'tag'               => 'div',
									'attributes'        => [
										'class' => 'dec-filter-bar dec-city-filter',
									],
									'childrenSanitizer' => 'et_core_esc_previously',
									'children'          => [
										// Filter label
										HTMLUtility::render(
											[
												'tag'        => 'div',
												'attributes' => [
													'class'           => 'dec-filter-label',
													// 'data-icon'       => $custom_icon,
													// 'data-icon-tablet' => $custom_icon_tablet,
													// 'data-icon-phone' => $custom_icon_phone,
												],
												'childrenSanitizer' => 'et_core_esc_previously',
												'children'   => [
													HTMLUtility::render(
														[
															'tag'      => 'span',
															'childrenSanitizer' => 'et_core_esc_previously',
															'children' => $dec_filter_label.$icon,
														]
													),
													HTMLUtility::render(
														[
															'tag'      => 'span',
															'attributes' => [
																'id' => 'dec-city-current-select',
															],
														]
													),
													HTMLUtility::render(
														[
															'tag'        => 'button',
															'attributes' => [
																'type'  => 'button',
																'class' => 'dec-city-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
															],
															'children'   => '×',
														]
													),
												],
											]
										),
										// Filter list
										HTMLUtility::render(
											[
												'tag'        => 'div',
												'attributes' => [
													'class' => 'dec-city-filter-list dec-filter-list',
												],
												'childrenSanitizer' => 'et_core_esc_previously',
												'children'   => HTMLUtility::render(
													[
														'tag'        => 'ul',
														'childrenSanitizer' => 'et_core_esc_previously',
														'children'   => $filter_list_items,
													]
												),
											]
										),
									],
								]
							);
							}

				if($title === "DateRange"){
								$dec_filter_label = __('Date Range', 'decm-divi-event-calendar-module');
								if (!empty($custom_label)) {
									$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
								}
							
								$filter_DateRange = HTMLUtility::render(
									[
										'tag'               => 'div',
										'attributes'        => [
											'class' => 'dec-filter-bar dec-filter-date-range',
										],
										'childrenSanitizer' => 'et_core_esc_previously',
										'children'          => [
											// Filter label container
											HTMLUtility::render(
												[
													'tag'        => 'div',
													'attributes' => [
														'class'           => 'dec-filter-label',
														// 'data-icon'       => $custom_icon,
														// 'data-icon-tablet' => $custom_icon_tablet,
														// 'data-icon-phone' => $custom_icon_phone,
														'id'              => 'reportrange',
													],
													'childrenSanitizer' => 'et_core_esc_previously',
													'children'   => [
														// Current selection display
														HTMLUtility::render(
															[
																'tag'      => 'span',
																'attributes' => [
																	'id' => 'dec-date-current-select',
																],
																'childrenSanitizer' => 'et_core_esc_previously',
																'children' => $dec_filter_label.$icon,
															]
														),
														// Remove button
														HTMLUtility::render(
															[
																'tag'        => 'button',
																'attributes' => [
																	'type'  => 'button',
																	'class' => 'dec-date-range-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
																],
																'children'   => '×',
															]
														),
														// Hidden inputs
														HTMLUtility::render(
															[
																'tag'        => 'input',
																'attributes' => [
																	'type'  => 'hidden',
																	'name'  => 'dec-date-range-text',
																	'id'    => 'dec-date-range-text',
																	'value' => $dec_filter_label.$icon,
																],
															]
														),
														HTMLUtility::render(
															[
																'tag'        => 'input',
																'attributes' => [
																	'type'  => 'hidden',
																	'name'  => 'dec-date-range-format',
																	'id'    => 'dec-date-range-format',
																	'value' => $date_range_format,
																],
															]
														),
													],
												]
											),
										],
									]
								);
							}

							if($title === "Cost"){
								$dec_filter_label = __('Cost', 'decm-divi-event-calendar-module');
if (!empty($custom_label)) {
    $dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

$maximum_cost = tribe_get_maximum_cost();
$EventCurrencySymbol = tribe_get_option('defaultCurrencySymbol', '$');

$filter_cost = HTMLUtility::render(
    [
        'tag' => 'div',
        'attributes' => [
            'class' => 'dec-filter-bar dec-filter-cost',
        ],
        'childrenSanitizer' => 'et_core_esc_previously',
        'children' => [
            // Filter label container
            HTMLUtility::render(
                [
                    'tag' => 'div',
                    'attributes' => [
                        'class' => 'dec-filter-label',
                        // 'data-icon' => $custom_icon,
                        // 'data-icon-tablet' => $custom_icon_tablet,
                        // 'data-icon-phone' => $custom_icon_phone,
                    ],
                    'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => [
                        // Filter label
                        HTMLUtility::render(
                            [
                                'tag' => 'span',
								'childrenSanitizer' => 'et_core_esc_previously',
                                'children' => $dec_filter_label.$icon,
                            ]
                        ),
                        // Current price selection display
                        HTMLUtility::render(
                            [
                                'tag' => 'span',
                                'attributes' => [
                                    'id' => 'dec-price-current-select',
                                ],
                            ]
                        ),
                        // Remove button
                        HTMLUtility::render(
                            [
                                'tag' => 'button',
                                'attributes' => [
                                    'type' => 'button',
                                    'class' => 'dec-price-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
                                ],
                                'children' => '×',
                            ]
                        ),
                    ],
                ]
            ),
        ],
    ]
);

// Price filter list
$filter_cost .= HTMLUtility::render(
    [
        'tag' => 'div',
        'attributes' => [
            'class' => 'dec-price-filter-list dec-filter-list',
        ],
        'childrenSanitizer' => 'et_core_esc_previously',
        'children' => [
            // Price display input
            HTMLUtility::render(
                [
                    'tag' => 'input',
                    'attributes' => [
                        'type' => 'text',
                        'id' => 'Eventprice',
                        'style' => 'border:0; font-weight:bold;',
                        'readonly' => true,
                        'aria-label' => __( 'Selected event price range', 'decm-divi-event-calendar-module' ),
                    ],
                ]
            ),
            // Hidden cost value
            HTMLUtility::render(
                [
                    'tag' => 'input',
                    'attributes' => [
                        'type' => 'hidden',
                        'id' => 'EventcostValue',
                        'name' => 'EventcostValue',
                        'value' => $maximum_cost,
                    ],
                ]
            ),
            // Hidden currency symbol
            HTMLUtility::render(
                [
                    'tag' => 'input',
                    'attributes' => [
                        'type' => 'hidden',
                        'id' => 'EventCurrencySymbol',
                        'name' => 'EventCurrencySymbol',
                        'value' => $EventCurrencySymbol,
                    ],
                ]
            ),
            // Slider container
            HTMLUtility::render(
                [
                    'tag' => 'div',
                    'attributes' => [
                        'id' => 'eventCostslider',
                    ],
                ]
            ),
        ],
    ]
);
							}
							

							if($title === "Future"){
									$dec_filter_label = __('Future/Past', 'decm-divi-event-calendar-module');
									if (!empty($custom_label)) {
										$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
									}
								
									$future_past_filter = HTMLUtility::render([
										'tag' => 'div',
										'attributes' => [
											'class' => 'dec-filter-bar dec-filter-future-past-by',
										],
										'childrenSanitizer' => 'et_core_esc_previously',
										'children' => [
											// Filter label container
											HTMLUtility::render([
												'tag' => 'div',
												'attributes' => [
													'class' => 'dec-filter-label',			
												],
												'childrenSanitizer' => 'et_core_esc_previously',
												'children' => [
													HTMLUtility::render([
														'tag' => 'span',
														'children' => $dec_filter_label,
													]),
													HTMLUtility::render([
														'tag' => 'span',
														'attributes' => [
															'id' => 'dec-future-past-current-select',
														],
													]),
													HTMLUtility::render([
														'tag' => 'button',
														'attributes' => [
															'type' => 'button',
															'class' => 'dec-future-past-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
														],
														'children' => '×',
													]),
												],
											]),
											
											// Filter list container
											HTMLUtility::render([
												'tag' => 'div',
												'attributes' => [
													'class' => 'dec-future-past-filter-list dec-filter-list',
												],
												'childrenSanitizer' => 'et_core_esc_previously',
												'children' => HTMLUtility::render([
													'tag' => 'ul',
													'childrenSanitizer' => 'et_core_esc_previously',
													'children' => ($filter_select == 'multi') ? [
														// Multi-select checkbox version
														HTMLUtility::render([
															'tag' => 'li',
															'attributes' => [
																'class' => 'dec-future-past-checkbox',
															],
															'childrenSanitizer' => 'et_core_esc_previously',
															'children' => HTMLUtility::render([
																'tag' => 'label',
																'attributes' => [
																	'for' => 'Upcoming',
																],
																'childrenSanitizer' => 'et_core_esc_previously',
																'children' => [
																	HTMLUtility::render([
																		'tag' => 'input',
																		'attributes' => [
																			'type' => 'checkbox',
																			'name' => 'dec_filter_future_past',
																			'id' => 'Upcoming',
																			'value' => 'Upcoming',
																		],
																	]),
																	__('Upcoming', 'decm-divi-event-calendar-module'),
																],
															]),
														]),
														HTMLUtility::render([
															'tag' => 'li',
															'attributes' => [
																'class' => 'dec-future-past-checkbox',
															],
															'childrenSanitizer' => 'et_core_esc_previously',
															'children' => HTMLUtility::render([
																'tag' => 'label',
																'attributes' => [
																	'for' => 'Past',
																],
																'childrenSanitizer' => 'et_core_esc_previously',
																'children' => [
																	HTMLUtility::render([
																		'tag' => 'input',
																		'attributes' => [
																			'type' => 'checkbox',
																			'name' => 'dec_filter_future_past',
																			'id' => 'Past',
																			'value' => 'Past',
																		],
																	]),
																	__('Past', 'decm-divi-event-calendar-module'),
																],
															]),
														]),
													] : [
														// Single-select list version
														HTMLUtility::render([
															'tag' => 'li',
															'attributes' => [
																'class' => 'dec-future-past-list',
																'data-id' => 'Upcoming',
															],
															'children' => __('Upcoming', 'decm-divi-event-calendar-module'),
														]),
														HTMLUtility::render([
															'tag' => 'li',
															'attributes' => [
																'class' => 'dec-future-past-list',
																'data-id' => 'Past',
															],
															'children' => __('Past', 'decm-divi-event-calendar-module'),
														]),
													],
												]),
											]),
										],
									]);
								
							}


								if($title === "OrderBy"){

									$dec_filter_label = __('Order By', 'decm-divi-event-calendar-module');
if (!empty($custom_label)) {
    $dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
}

$order_list_items = [];
if ($filter_select == 'multi') {
    $order_list_items = [
        HTMLUtility::render([
            'tag' => 'li',
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => [
                HTMLUtility::render([
                    'tag' => 'input',
                    'attributes' => [
                        'type' => 'checkbox',
                        'class' => 'order',
                        'name' => 'order',
                        'id' => 'DESC',
                        'value' => 'Descending',
                    ],
                ]),
                HTMLUtility::render([
                    'tag' => 'label',
                    'attributes' => [
                        'for' => 'DESC',
                    ],
                    'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => __('Descending', 'decm-divi-event-calendar-module'),
                ]),
                '<br>',
            ],
        ]),
        HTMLUtility::render([
            'tag' => 'li',
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => [
                HTMLUtility::render([
                    'tag' => 'input',
                    'attributes' => [
                        'type' => 'checkbox',
                        'class' => 'order',
                        'name' => 'order',
                        'id' => 'ASC',
                        'value' => 'Ascending',
                    ],
                ]),
                HTMLUtility::render([
                    'tag' => 'label',
                    'attributes' => [
                        'for' => 'ASC',
                    ],
                    'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => __('Ascending', 'decm-divi-event-calendar-module'),
                ]),
                '<br>',
            ],
        ])
    ];
} else {
    $order_list_items = [
        HTMLUtility::render([
            'tag' => 'li',
            'attributes' => [
                'class' => 'dec-order-list',
                'data-id' => 'ASC',
            ],
            'children' => __('Descending', 'decm-divi-event-calendar-module'),
        ]),
        HTMLUtility::render([
            'tag' => 'li',
            'attributes' => [
                'class' => 'dec-order-list',
                'data-id' => 'DESC',
            ],
            'children' => __('Ascending', 'decm-divi-event-calendar-module'),
        ])
    ];
}

$filter_order_by = HTMLUtility::render([
    'tag' => 'div',
    'attributes' => [
        'class' => 'dec-filter-bar dec-filter-order-by',
    ],
    'childrenSanitizer' => 'et_core_esc_previously',
    'children' => [
        // Filter label container
        HTMLUtility::render([
            'tag' => 'div',
            'attributes' => [
                'class' => 'dec-filter-label',
            ],
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => [
                // Filter label
                HTMLUtility::render([
                    'tag' => 'span',
					'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => $dec_filter_label.$icon,
                ]),
                // Current order selection display
                HTMLUtility::render([
                    'tag' => 'span',
                    'attributes' => [
                        'id' => 'dec-order-current-select',
                    ],
                ]),
                // Remove button
                HTMLUtility::render([
                    'tag' => 'button',
                    'attributes' => [
                        'type' => 'button',
                        'class' => 'dec-order-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
                    ],
                    'children' => '×',
                ]),
            ],
        ]),
        // Order filter list
        HTMLUtility::render([
            'tag' => 'div',
            'attributes' => [
                'class' => 'dec-order-filter-list dec-filter-list',
            ],
            'childrenSanitizer' => 'et_core_esc_previously',
            'children' => HTMLUtility::render([
                'tag' => 'ul',
                'childrenSanitizer' => 'et_core_esc_previously',
                'children' => $order_list_items,
            ]),
        ]),
    ],
]);

								}


					if($title === "Format"){
									if ($show_alphabetical_order == "on") {
										asort($filter_data_combine[3]);
									}
									
									$dec_filter_label = __('Format', 'decm-divi-event-calendar-module');
									if (!empty($custom_label)) {
										$dec_filter_label = __($custom_label, 'decm-divi-event-calendar-module'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
									}
									
									// Define the filter output structure
									$location_filter = HTMLUtility::render([
										'tag' => 'div',
										'attributes' => [
											'class' => 'dec-filter-bar dec-filter-location',
										],
										'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
										'children' => [
											// Filter label
											HTMLUtility::render([
												'tag' => 'div',
												'attributes' => [
													'class' => 'dec-filter-label',
													// 'data-icon' => $custom_icon,
													// 'data-icon-tablet' => $custom_icon_tablet,
													// 'data-icon-phone' => $custom_icon_phone,
												],
												'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
												'children' => [
													HTMLUtility::render([
														'tag' => 'span',
														'childrenSanitizer' => 'et_core_esc_previously',
														'children' => $dec_filter_label.$icon,
													]),
													HTMLUtility::render([
														'tag' => 'span',
														'attributes' => [
															'id' => 'dec-location-current-select',
														],
													]),
													HTMLUtility::render([
														'tag' => 'button',
														'attributes' => [
															'type' => 'button',
															'class' => 'dec-location-remove',
						'aria-label' => __( 'Clear filter', 'decm-divi-event-calendar-module' ),
														],
														'children' => '×',
													]),
												],
											]),
											// Filter list
											HTMLUtility::render([
												'tag' => 'div',
												'attributes' => [
													'class' => 'dec-location-filter-list dec-filter-list',
												],
												'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
												'children' => HTMLUtility::render([
													'tag' => 'ul',
													'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
													'children' => $filter_select == 'multi'
														? [
															// Multi-select options
															HTMLUtility::render([
																'tag' => 'li',
																'attributes' => [
																	'class' => 'dec-location-checkbox',
																],
																'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
																'children' => HTMLUtility::render([
																	'tag' => 'label',
																	'attributes' => [
																		'for' => 'physical',
																	],
																	'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
																	'children' => [
																		HTMLUtility::render([
																			'tag' => 'input',
																			'attributes' => [
																				'type' => 'checkbox',
																				'name' => 'dec_filter_location',
																				'id' => 'physical',
																				'value' => 'physical',
																			],
																		]),
																		__('Physical', 'decm-divi-event-calendar-module'),
																	],
																]),
															]),
															HTMLUtility::render([
																'tag' => 'li',
																'attributes' => [
																	'class' => 'dec-location-checkbox',
																],
																'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
																'children' => HTMLUtility::render([
																	'tag' => 'label',
																	'attributes' => [
																		'for' => 'virtual',
																	],
																	'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
																	'children' => [
																		HTMLUtility::render([
																			'tag' => 'input',
																			'attributes' => [
																				'type' => 'checkbox',
																				'name' => 'dec_filter_location',
																				'id' => 'virtual',
																				'value' => 'virtual',
																			],
																		]),
																		__('Virtual', 'decm-divi-event-calendar-module'),
																	],
																]),
															]),
															HTMLUtility::render([
																'tag' => 'li',
																'attributes' => [
																	'class' => 'dec-location-checkbox',
																],
																'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
																'children' => HTMLUtility::render([
																	'tag' => 'label',
																	'attributes' => [
																		'for' => 'hybrid',
																	],
																	'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
																	'children' => [
																		HTMLUtility::render([
																			'tag' => 'input',
																			'attributes' => [
																				'type' => 'checkbox',
																				'name' => 'dec_filter_location',
																				'id' => 'hybrid',
																				'value' => 'hybrid',
																			],
																		]),
																		__('Hybrid', 'decm-divi-event-calendar-module'),
																	],
																]),
															]),
														]
														: [
															// Single-select options
															HTMLUtility::render([
																'tag' => 'li',
																'attributes' => [
																	'class' => 'dec-location-list',
																	'data-id' => 'physical',
																],
																'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
																'children' => __('Physical', 'decm-divi-event-calendar-module'),
															]),
															HTMLUtility::render([
																'tag' => 'li',
																'attributes' => [
																	'class' => 'dec-location-list',
																	'data-id' => 'virtual',
																],
																'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
																'children' => __('Virtual', 'decm-divi-event-calendar-module'),
															]),
															HTMLUtility::render([
																'tag' => 'li',
																'attributes' => [
																	'class' => 'dec-location-list',
																	'data-id' => 'hybrid',
																],
																'childrenSanitizer' => 'et_core_esc_previously', // Sanitize children
																'children' => __('Hybrid', 'decm-divi-event-calendar-module'),
															]),
														],
												]),
											]),
										],
									]);
									
								
								}
		
					// Content container.
				$content_container = HTMLUtility::render(
					[
						'tag'               => 'div',
						'attributes'        => [
							'class' => 'event_feed_child_module__content-container',
						],
						'childrenSanitizer' => 'et_core_esc_previously',
						'children'          => $search_filter.$venue_filter.$tag_filter.$month_filter.$year_filter.$category_filter.$time_filter.$status_filter.$city_filter.$future_past_filter.$location_filter.$filter_DateRange.$filter_cost.$filter_order_by.$filter_state.$filter_country.$filter_recurring.$filter_days.$filter_orgainzer, // Concatenate as strings
					]
				);


		return Module::render(
			[
				// FE only.
				'orderIndex'         => $block->parsed_block['orderIndex'],
				'storeInstance'      => $block->parsed_block['storeInstance'],

				// VB equivalent.
				'id'                 => $block->parsed_block['id'],
				'name'               => $block->block_type->name,
				'moduleCategory'     => $block->block_type->category,
				'attrs'              => $attrs,
				'elements'           => $elements,
				'classnamesFunction' => [ EventFilterChild::class, 'module_classnames' ],
				'stylesComponent'    => [ EventFilterChild::class, 'module_styles' ],
				'parentAttrs'        => $parent_attrs,
				'parentId'           => $parent->id ?? '',
				'parentName'         => $parent->blockName ?? '',
				'children'           => ElementComponents::component(
					[
						'attrs'         => $attrs['module']['decoration'] ?? [],
						'id'            => $block->parsed_block['id'],

						// FE only.
						'orderIndex'    => $block->parsed_block['orderIndex'],
						'storeInstance' => $block->parsed_block['storeInstance'],
					]
				) . $content_container,
			]
		);
	}

	static function getOrganizerDataById($organizer_ids) {
		// Flatten the multidimensional organizer ID array
		$flattened_ids = [];
		foreach ($organizer_ids as $subArray) {
			$flattened_ids = array_merge($flattened_ids, $subArray);
		}
	
		$organizer_data = [];
	
		// Loop through each ID and fetch the title (name) using direct database query to avoid TEC Tickets conflicts
		foreach ($flattened_ids as $id) {
			// Skip empty or invalid IDs
			if (empty($id) || !is_numeric($id)) {
				continue; 
			}
			
			// Use direct post query to avoid triggering problematic filters
			$post = get_post($id);
			if ($post && $post->post_title) {
				$organizer_data[$id] = $post->post_title;
			} else {
				$organizer_data[$id] = "Unknown Organizer"; // Handle missing titles
			}
		}
	
		return $organizer_data;
	}

	static function getUniqueOrganizers($inputArray) {
		$uniqueOrganizers = [];
	
		// Check if the first index of the input array exists and is an array
		if (isset($inputArray[0]) && is_array($inputArray[0])) {
			foreach ($inputArray[0] as $subArray) {
				if (is_array($subArray)) {
					foreach ($subArray as $key => $value) {
						// Collect unique organizers
						if (!isset($uniqueOrganizers[$key])) {
							$uniqueOrganizers[$key] = $value;
						}
					}
				}
			}
		}
	
		return $uniqueOrganizers;
	}

	/**
	 * Read a filter child module attribute from D5 innerContent (with responsive fallbacks).
	 *
	 * @param array  $attrs   Module attributes.
	 * @param string $name    Attribute name.
	 * @param string $default Default value.
	 * @return string
	 */
	private static function get_filter_attr_value( $attrs, $name, $default = '' ) {
		if ( isset( $attrs[ $name ] ) && is_string( $attrs[ $name ] ) ) {
			return $attrs[ $name ];
		}

		if ( ! isset( $attrs[ $name ]['innerContent'] ) || ! is_array( $attrs[ $name ]['innerContent'] ) ) {
			return $default;
		}

		$inner = $attrs[ $name ]['innerContent'];
		foreach ( array( 'desktop', 'tablet', 'phone' ) as $breakpoint ) {
			if ( isset( $inner[ $breakpoint ]['value'] ) && '' !== $inner[ $breakpoint ]['value'] && null !== $inner[ $breakpoint ]['value'] ) {
				return $inner[ $breakpoint ]['value'];
			}
		}

		return $default;
	}

	/**
	 * Whether a yes/no module toggle is enabled.
	 *
	 * @param mixed $value Raw toggle value.
	 * @return bool
	 */
	private static function is_filter_toggle_on( $value ) {
		if ( true === $value || 1 === $value ) {
			return true;
		}

		$normalized = strtolower( trim( (string) $value ) );

		return in_array( $normalized, array( 'on', 'true', '1', 'yes' ), true );
	}
}

