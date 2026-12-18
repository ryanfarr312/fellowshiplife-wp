<?php
/**
 * EventFilterChild::render_callback()
 *
 * @package MEE\Modules\EventFilterChild
 * @since ??
 */

namespace MEE\Modules\EventFilterParent\EventFilterParentTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

// phpcs:disable ET.Sniffs.ValidVariableName.UsedPropertyNotSnakeCase -- WP use snakeCase in \WP_Block_Parser_Block

use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Options\Element\ElementComponents;
use MEE\Modules\EventFilterParent\EventFilterParent;

trait RenderCallbackTrait {
	use ModuleClassnamesTrait;
	use ModuleStylesTrait;
	use ModuleScriptDataTrait;
	/**
	 * Event Filter Parent render callback which outputs server side rendered HTML on the Front-End.
	 *
	 * @since ??
	 *
	 * @param array          $attrs Block attributes that were saved by VB.
	 * @param string         $content          Block content.
	 * @param \WP_Block      $block            Parsed block object that being rendered.
	 * @param ModuleElements $elements         ModuleElements instance.
	 *
	 * @return string HTML rendered of Event Filter Parent.
	 */
	public static function render_callback( $attrs, $content, $block, $elements ) {
		$show_cdn_link = $attrs['show_cdn_link']['innerContent']['desktop']['value'] ?? 'off';
		decm_enqueue_filter_feed_assets( $show_cdn_link );

		$children_ids = $block->parsed_block['innerBlocks'] ? array_map(
			function( $inner_block ) {
				return $inner_block['id'];
			},
			$block->parsed_block['innerBlocks']
		) : [];

		$parent       = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );
		$parent_attrs = $parent->attrs ?? [];

		$filter_combination_logic = $attrs['filter_combination_logic']['innerContent']['desktop']['value'] ?? 'and';
		if ( ! in_array( $filter_combination_logic, array( 'and', 'or' ), true ) ) {
			$filter_combination_logic = 'and';
		}

		$show_collapse_options_default = $attrs['show_collapse_options_default']['innerContent']['desktop']['value'] ?? '';
		$show_collapse_options_default_tablet = $attrs['show_collapse_options_default']['innerContent']['tablet']['value'] ?? '';
		$show_collapse_options_default_phone = $attrs['show_collapse_options_default']['innerContent']['phone']['value'] ?? '';	
		$show_collapse_options = $attrs['show_collapse_options']['innerContent']['desktop']['value'] ?? '';
		$show_collapse_options_tablet = $attrs['show_collapse_options']['innerContent']['tablet']['value'] ?? '';
		$show_collapse_options_phone = $attrs['show_collapse_options']['innerContent']['phone']['value'] ?? '';


		$filter_output = '';
		$show_filter = '';
		$hide_filter = '';

	   if($show_collapse_options == 'on' ||  $show_collapse_options_tablet == 'on' ||  $show_collapse_options_phone == 'on'){

				    $responsive_collapse_desktop ='';
					$responsive_collapse_tablet ='';
					$responsive_collapse_phone ='';

			    if($show_collapse_options == 'off'){
					$responsive_collapse_desktop = "collapse_filter_desktop";
			    }
			
			    if($show_collapse_options_tablet == 'off'){
					$responsive_collapse_tablet =  "collapse_filter_tablet";
			    }

			    if($show_collapse_options_phone == 'off'){
					$responsive_collapse_phone = "collapse_filter_phone";
			    }

		if($show_collapse_options == 'off' ||  $show_collapse_options_tablet == 'off' ||  $show_collapse_options_phone == 'off' ||
		   $show_collapse_options == 'on' ||  $show_collapse_options_tablet == 'on' ||  $show_collapse_options_phone == 'on'){		

				    $responsive_collapse_class = '';
				    $responsive_hide_filter_text = ' dec_collapse_filters_events dec-filter-toggle-text-hide-desktop';
				    $responsive_show_filter_text = 'dec_collapse_filters_events'; 

				if($show_collapse_options_default == 'on'){
					$responsive_collapse_class .= 'show_collapse_desktop';
					$responsive_hide_filter_text = 'dec_collapse_filters_events dec-filter-toggle-text-show-desktop';
					$responsive_show_filter_text = 'dec_collapse_filters_events dec-filter-toggle-text-hide-desktop';		
				}else{
					$responsive_show_filter_text .= ' dec-filter-toggle-text-show-desktop';			
				}

				if($show_collapse_options_default_tablet == 'on'){
					$responsive_collapse_class .= ' show_collapse_tablet';
					$responsive_hide_filter_text .= ' dec-filter-toggle-text-show-tablet';
					$responsive_show_filter_text .= ' dec-filter-toggle-text-hide-tablet';		
				}else{		
					$responsive_hide_filter_text .= ' dec-filter-toggle-text-hide-tablet';
					$responsive_show_filter_text .= ' dec-filter-toggle-text-show-tablet';
				}

				if($show_collapse_options_default_phone == 'on'){
					$responsive_collapse_class .= ' show_collapse_phone';
					$responsive_hide_filter_text .= ' dec-filter-toggle-text-show-phone';
					$responsive_show_filter_text .= ' dec-filter-toggle-text-hide-phone';
				}else{
					$responsive_hide_filter_text .= ' dec-filter-toggle-text-hide-phone';
					$responsive_show_filter_text .= ' dec-filter-toggle-text-show-phone';
				}
 
				$show_filter = __('Show Filters','decm-divi-event-calendar-module');
                $hide_filter = __('Hide Filters','decm-divi-event-calendar-module');

				if($show_collapse_options_default == 'off' ||  $show_collapse_options_default_tablet == "off" || $show_collapse_options_default_phone == "off" ){
					$filter_output .= "<button type=\"button\" id='dec-event-filters-icon' aria-expanded=\"true\" aria-controls=\"dec-event-filter-panel\" aria-label=\"" . esc_attr( $hide_filter ) . "\" class='".$responsive_collapse_desktop.' '.$responsive_collapse_tablet.' '.$responsive_collapse_phone."'><svg aria-hidden=\"true\" focusable=\"false\" height='24px' width='24px' id=\"collapse_filters_svg\"  fill=\"#000000\" xmlns=\"http://www.w3.org/2000/svg\" xmlns:xlink=\"http://www.w3.org/1999/xlink\" xml:space=\"preserve\" version=\"1.1\" style=\"shape-rendering:geometricPrecision;text-rendering:geometricPrecision;image-rendering:optimizeQuality;\" viewBox=\"0 0 325 310\" x=\"0px\" y=\"0px\" fill-rule=\"evenodd\" clip-rule=\"evenodd\"><g><path class=\"fil0\" d=\"M190 141l95 -116 -245 0 96 116c2,3 3,6 3,9l0 104 47 23 0 -128c0,-3 2,-6 4,-8zm132 -120l-110 133 0 143c0,10 -10,16 -18,12l-73 -35c-4,-2 -8,-6 -8,-12l0 -108 -110 -133c-7,-8 -1,-21 10,-21l299 0c11,0 17,12 10,21z\"></path></g></svg><span aria-hidden=\"true\" class='".$responsive_show_filter_text."' >$hide_filter</span><span aria-hidden=\"true\" class='".$responsive_hide_filter_text."' >".$show_filter."</span></button>";
					$filter_output .= "<div id=\"dec-event-filter-panel\" class='dec-search-filter dec-event-filter-list  ".$responsive_collapse_class."'>"; 				
				}else{					
				
					$filter_output .= "<button type=\"button\" id='dec-event-filters-icon' aria-expanded=\"false\" aria-controls=\"dec-event-filter-panel\" aria-label=\"" . esc_attr( $show_filter ) . "\" class='".$responsive_collapse_desktop.' '.$responsive_collapse_tablet.' '.$responsive_collapse_phone."'><svg aria-hidden=\"true\" focusable=\"false\" height='24px' width='24px' id=\"collapse_filters_svg\"  fill=\"#000000\" xmlns=\"http://www.w3.org/2000/svg\" xmlns:xlink=\"http://www.w3.org/1999/xlink\" xml:space=\"preserve\" version=\"1.1\" style=\"shape-rendering:geometricPrecision;text-rendering:geometricPrecision;image-rendering:optimizeQuality;\" viewBox=\"0 0 325 310\" x=\"0px\" y=\"0px\" fill-rule=\"evenodd\" clip-rule=\"evenodd\"><g><path class=\"fil0\" d=\"M190 141l95 -116 -245 0 96 116c2,3 3,6 3,9l0 104 47 23 0 -128c0,-3 2,-6 4,-8zm132 -120l-110 133 0 143c0,10 -10,16 -18,12l-73 -35c-4,-2 -8,-6 -8,-12l0 -108 -110 -133c-7,-8 -1,-21 10,-21l299 0c11,0 17,12 10,21z\"></path></g></svg>
					<span aria-hidden=\"true\" class=\"dec_collapse_filters_events\" >".$show_filter."</span>
					</button>";
					$filter_output .= "<div id=\"dec-event-filter-panel\" class='dec-search-filter dec-event-filter-list ".$responsive_collapse_class."'>";
				}

			}else{
				    $filter_output .= "<div  class='dec-search-filter dec-event-filter-list'>"; 
			}

			}else{
				$filter_output .= "<div  class='dec-search-filter dec-event-filter-list'>"; 
			}
		

		$reset_button=__(' Reset ','decm-divi-event-calendar-module');
		$dec_daterange_today_text = __(' Today ','decm-divi-event-calendar-module');
		$dec_daterange_Tomorrow_text = __(' Tomorrow ','decm-divi-event-calendar-module');
		$dec_daterange_next_7_days_text = __(' Next 7 Days ','decm-divi-event-calendar-module');
		$dec_daterange_next_30_days_text = __(' Next 30 Days ','decm-divi-event-calendar-module');
		$dec_daterange_this_month_text = __(' This Month ','decm-divi-event-calendar-module');
		$dec_daterange_next_month_text = __(' Next Month ','decm-divi-event-calendar-module');
		$dec_daterange_custom_range_text = __(' Custom Range ','decm-divi-event-calendar-module');

		$dec_month_january = __('January','decm-divi-event-calendar-module');
		$dec_month_february = __('February','decm-divi-event-calendar-module');
		$dec_month_march = __('March','decm-divi-event-calendar-module');
		$dec_month_april = __('April','decm-divi-event-calendar-module');
		$dec_month_may = __('May','decm-divi-event-calendar-module');
		$dec_month_june = __('June','decm-divi-event-calendar-module');
		$dec_month_july = __('July','decm-divi-event-calendar-module');
		$dec_month_august = __('August','decm-divi-event-calendar-module');
		$dec_month_september = __('September','decm-divi-event-calendar-module');
		$dec_month_october = __('October','decm-divi-event-calendar-module');
		$dec_month_november = __('November','decm-divi-event-calendar-module');
		$dec_month_december = __('December','decm-divi-event-calendar-module');

		$dec_day_sunday = __('Su','decm-divi-event-calendar-module');
		$dec_day_monday = __('Mo','decm-divi-event-calendar-module');
		$dec_day_tuesday = __('Tu','decm-divi-event-calendar-module');
		$dec_day_wednesday = __('We','decm-divi-event-calendar-module');
		$dec_day_thursday = __('Th','decm-divi-event-calendar-module');
		$dec_day_friday = __('Fr','decm-divi-event-calendar-module');
		$dec_day_saturday = __('Sa','decm-divi-event-calendar-module');
		
		$dec_cancel_button = __('Cancel','decm-divi-event-calendar-module');
		$dec_apply_button = __('Apply','decm-divi-event-calendar-module');

		$filter_css_class = $attrs['module_css_class']['innerContent']['desktop']['value'] ?? '';

		$filter_outputs =   "<button type=\"button\" id='dec-filter-remove' class ='dec-filter-remove_class' aria-label=\"" . esc_attr( trim( $reset_button ) ) . "\"><i class='fa fa-undo' aria-hidden='true'></i>".$reset_button."</button></div>
		<input type='hidden' name='dec-daterange-today-text' id='dec-daterange-today-text' value='".$dec_daterange_today_text."'/>
		<input type='hidden' name='dec-daterange-tomorrow-text' id='dec-daterange-tomorrow-text' value='".$dec_daterange_Tomorrow_text."' />
		<input type='hidden' name='dec-daterange-next-7-days-text' id='dec-daterange-next-7-days-text' value='".$dec_daterange_next_7_days_text."' />
		<input type='hidden' name='dec-daterange-next-30-days-text' id='dec-daterange-next-30-days-text' value='".$dec_daterange_next_30_days_text."' />
		<input type='hidden' name='dec-daterange-this-month-text' id='dec-daterange-this-month-text' value='".$dec_daterange_this_month_text."' />
		<input type='hidden' name='dec-daterange-next-month-text' id='dec-daterange-next-month-text' value='".$dec_daterange_next_month_text."' />
		<input type='hidden' name='dec-daterange-custom-range-text' id='dec-daterange-custom-range-text' value='".$dec_daterange_custom_range_text."' />
		<input type='hidden' name='dec-month-january-text' id='dec-month-january-text' value='".$dec_month_january."' />
		<input type='hidden' name='dec-month-february-text' id='dec-month-february-text' value='".$dec_month_february."' />
		<input type='hidden' name='dec-month-march-text' id='dec-month-march-text' value='".$dec_month_march."' />
		<input type='hidden' name='dec-month-april-text' id='dec-month-april-text' value='".$dec_month_april."' />
		<input type='hidden' name='dec-month-may-text' id='dec-month-may-text' value='".$dec_month_may."' />
		<input type='hidden' name='dec-month-june-text' id='dec-month-june-text' value='".$dec_month_june."' />
		<input type='hidden' name='dec-month-july-text' id='dec-month-july-text' value='".$dec_month_july."' />
		<input type='hidden' name='dec-month-august-text' id='dec-month-august-text' value='".$dec_month_august."' />
		<input type='hidden' name='dec-month-september-text' id='dec-month-september-text' value='".$dec_month_september."' />
		<input type='hidden' name='dec-month-october-text' id='dec-month-october-text' value='".$dec_month_october."' />
		<input type='hidden' name='dec-month-november-text' id='dec-month-november-text' value='".$dec_month_november."' />
		<input type='hidden' name='dec-month-december-text' id='dec-month-december-text' value='".$dec_month_december."' />
		<input type='hidden' name='dec-day-sunday-text' id='dec-day-sunday-text' value='".$dec_day_sunday."' />
		<input type='hidden' name='dec-day-monday-text' id='dec-day-monday-text' value='".$dec_day_monday."' />
		<input type='hidden' name='dec-day-tuesday-text' id='dec-day-tuesday-text' value='".$dec_day_tuesday."' />
		<input type='hidden' name='dec-day-wednesday-text' id='dec-day-wednesday-text' value='".$dec_day_wednesday."' />
		<input type='hidden' name='dec-day-thursday-text' id='dec-day-thursday-text' value='".$dec_day_thursday."' />
		<input type='hidden' name='dec-day-friday-text' id='dec-day-friday-text' value='".$dec_day_friday."' />
		<input type='hidden' name='dec-day-saturday-text' id='dec-day-saturday-text' value='".$dec_day_saturday."' />
		<input type='hidden' name='dec-cancel-button-text' id='dec-cancel-button-text' value='".$dec_cancel_button."' />
		<input type='hidden' name='dec-apply-button-text' id='dec-apply-button-text' value='".$dec_apply_button."' />
		<input type='hidden' name='filter_combination_logic' id='filter_combination_logic' value='" . esc_attr( $filter_combination_logic ) . "' />
		<input type='hidden' name='module-css-filter' id='module-css-filter' value='" . esc_attr( $filter_css_class ) . "' />
		<input type='hidden' name='module-css-class' id='module-css-class' value='' />
		<input type='hidden' name='filter-css-class_hide' id='filter-css-class_hide' value='".$hide_filter."' />
		<input type='hidden' name='filter-css-class_show' id='filter-css-class_show' value='".$show_filter."' />";


		// print_r($block->parsed_block,"orderIndex");

		
		$connection_class = is_string( $filter_css_class ) ? trim( $filter_css_class ) : '';
		$connection_classname = '' !== $connection_class
			? 'connectionID+' . sanitize_html_class( $connection_class )
			: '';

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
				'className'           => $connection_classname,
				'classnamesFunction'  => [ EventFilterParent::class, 'module_classnames' ],
				'scriptDataComponent' => [ EventFilterParent::class, 'module_script_data' ],
				'stylesComponent'     => [ EventFilterParent::class, 'module_styles' ],
				'parentAttrs'         => $parent_attrs,
				'parentId'            => $parent->id ?? '',
				'parentName'          => $parent->blockName ?? '',
				'children'            => ElementComponents::component(
					[
						'attrs'         => $attrs['module']['decoration'] ?? [],
						'id'            => $block->parsed_block['id'],

						// FE only.
						'orderIndex'    => $block->parsed_block['orderIndex'],
						'storeInstance' => $block->parsed_block['storeInstance'],
					]
				) .$filter_output. $content . $filter_outputs,
				'childrenIds'         => $children_ids,
			]
		);
	}
}
