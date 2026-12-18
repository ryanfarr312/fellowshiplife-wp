<?php
/**
 * EventSubscriber::render_callback()
 *
 * @package MEE\Modules\EventSubscriber
 * @since ??
 */

namespace MEE\Modules\EventSubscriber\EventSubscriberTrait;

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
		if ( function_exists( 'decm_register_page_d5_module' ) ) {
			decm_register_page_d5_module( 'event-subscriber' );
		}
		if ( function_exists( 'decm_enqueue_frontend_base_assets' ) ) {
			decm_enqueue_frontend_base_assets();
		}

		$background_component = ElementComponents::component(
			[
				'attrs'         => $attrs['module']['decoration'] ?? [],
				'id'            => $block->parsed_block['id'],

				// FE only.
				'orderIndex'    => $block->parsed_block['orderIndex'],
				'storeInstance' => $block->parsed_block['storeInstance'],
			]
		);

		// Subscribe button icon (D5 button decoration → data-icon attrs + classes).
		$button_decoration = $attrs['EventSubscribeButton']['decoration']['button'] ?? [];
		$icon_desktop      = null;
		$icon_tablet       = null;
		$icon_phone        = null;

		if ( isset( $button_decoration['desktop']['value']['icon']['enable'] )
			&& 'on' === $button_decoration['desktop']['value']['icon']['enable']
			&& isset( $button_decoration['desktop']['value']['icon']['settings'] ) ) {
			$icon_desktop = Utils::process_font_icon( $button_decoration['desktop']['value']['icon']['settings'] );
		}
		if ( isset( $button_decoration['tablet']['value']['icon']['enable'] )
			&& 'on' === $button_decoration['tablet']['value']['icon']['enable']
			&& isset( $button_decoration['tablet']['value']['icon']['settings'] ) ) {
			$icon_tablet = Utils::process_font_icon( $button_decoration['tablet']['value']['icon']['settings'] );
		}
		if ( isset( $button_decoration['phone']['value']['icon']['enable'] )
			&& 'on' === $button_decoration['phone']['value']['icon']['enable']
			&& isset( $button_decoration['phone']['value']['icon']['settings'] ) ) {
			$icon_phone = Utils::process_font_icon( $button_decoration['phone']['value']['icon']['settings'] );
		}

		$button_icon_classes = '';
		if ( function_exists( 'decm_event_display_get_button_icon_classes' ) ) {
			$button_icon_classes = decm_event_display_get_button_icon_classes( $button_decoration, 'more_info' );
		}
		if ( '' !== $button_icon_classes ) {
			$button_icon_classes = 'dces_subscribe_button_icon ' . $button_icon_classes;
		}

		$button_attributes = [
			'onclick'       => 'myFunction()',
			'type'          => 'button',
			'aria-haspopup' => 'true',
			'aria-expanded' => 'false',
			'aria-controls' => 'dces-subscribe_dropdown-content_id',
			'class'         => trim( 'dces-subscribe_button_text et_pb_button ' . $button_icon_classes ),
			'id'            => 'dces-subscribe_button_text_id',
		];
		if ( ! empty( $icon_desktop ) ) {
			$button_attributes['data-icon'] = $icon_desktop;
		}
		if ( ! empty( $icon_tablet ) ) {
			$button_attributes['data-icon-tablet'] = $icon_tablet;
		}
		if ( ! empty( $icon_phone ) ) {
			$button_attributes['data-icon-phone'] = $icon_phone;
		}

		$button = HTMLUtility::render(
			[
				'tag'        => 'div',
				'attributes' => [
					'class' => 'dces-subscribe_button et_pb_button_module_wrapper',
				],
				'childrenSanitizer' => 'et_core_esc_previously',
				'children'   => [
					HTMLUtility::render(
						[
							'tag'        => 'button',
							'attributes' => $button_attributes,
							'children'   => __('Subscribe To Calendar', 'decm-divi-event-calendar-module'),
						]
					),
					HTMLUtility::render(
						[
							'tag'        => 'div',
							'attributes' => [
								'id'    => 'dces-subscribe_dropdown-content_id',
								'class' => 'dces-subscribe_dropdown-content',
							],
							'childrenSanitizer' => 'et_core_esc_previously',
							'children'   => [
								HTMLUtility::render(
									[
										'tag'        => 'a',
										'attributes' => [
											'href' => 'https://www.google.com/calendar/render?cid=webcal%3A%2F%2F' . trim(str_replace(['http://', 'https://'], '', get_site_url()), '/') . '%2F%3Fpost_type%3Dtribe_events%26tribe-bar-date%3D' . gmdate('Y-m-d') . '%26ical%3D1%26eventDisplay%3Dlist',
										],
										'children'   => __('Google Calendar', 'decm-divi-event-calendar-module'),
									]
								),
								HTMLUtility::render(
									[
										'tag'        => 'a',
										'attributes' => [
											'href' => 'webcal://' . trim(str_replace(['http://', 'https://'], '', get_site_url()), '/') . '/?post_type=tribe_events&tribe-bar-date=' . gmdate('Y-m-d') . '&ical=1&eventDisplay=list',
										],
										'children'   => __('iCalendar', 'decm-divi-event-calendar-module'),
									]
								),
								HTMLUtility::render(
									[
										'tag'        => 'a',
										'attributes' => [
											'href' => 'https://outlook.office.com/owa?path=%2Fcalendar%2Faction%2Fcompose&amp;rru=addsubscription&amp;url=webcal%253A%252F%252F' . trim(str_replace(['http://', 'https://'], '', get_site_url()), '/') . '%252F%253Fpost_type%253Dtribe_events%2526tribe-bar-date%253D' . gmdate('Y-m-d') . '%2526eventDisplay%253Dlist%26ical%3D1&amp;name=' . str_replace(' ', '+', get_bloginfo()) . '+Events+%7C+' . str_replace(' ', '+', get_bloginfo()),
										],
										'children'   => __('Outlook 365', 'decm-divi-event-calendar-module'),
									]
								),
								HTMLUtility::render(
									[
										'tag'        => 'a',
										'attributes' => [
											'href' => 'https://outlook.live.com/owa?path=%2Fcalendar%2Faction%2Fcompose&amp;rru=addsubscription&amp;url=webcal%253A%252F%252F' . trim(str_replace(['http://', 'https://'], '', get_site_url()), '/') . '%252F%253Fpost_type%253Dtribe_events%2526tribe-bar-date%253D' . gmdate('Y-m-d') . '%2526eventDisplay%253Dlist%26ical%3D1&amp;name=' . str_replace(' ', '+', get_bloginfo()) . '+Events+%7C+' . str_replace(' ', '+', get_bloginfo()),
										],
										'children'   => __('Outlook Live', 'decm-divi-event-calendar-module'),
									]
								),
								HTMLUtility::render(
									[
										'tag'        => 'a',
										'attributes' => [
											'href' => tribe_get_events_link() . '/list/?ical=1',
										],
										'children'   => __('Export .ics file', 'decm-divi-event-calendar-module'),
									]
								),
								HTMLUtility::render(
									[
										'tag'        => 'a',
										'attributes' => [
											'href' => tribe_get_events_link() . '/list/?outlook-ical=1',
										],
										'children'   => __('Export Outlook .ics file', 'decm-divi-event-calendar-module'),
									]
								),
							],
						]
					),
				],
			]
		);

		$button .= HTMLUtility::render(
			[
				'tag' => 'script',
				'childrenSanitizer' => 'et_core_esc_previously',
				'children' => '
					function myFunction() {
						var $menu = jQuery(".dces-subscribe_dropdown-content");
						$menu.toggleClass("show");
						var isOpen = $menu.hasClass("show");
						jQuery("#dces-subscribe_button_text_id").attr("aria-expanded", isOpen ? "true" : "false");
					}
		
					// Close the dropdown if the user clicks outside of it
					window.onclick = function(event) {
						if (!event.target.matches(".dces-subscribe_button_text")) {
							var dropdowns = document.getElementsByClassName("dces-subscribe_dropdown-content");
							var i;
							for (i = 0; i < dropdowns.length; i++) {
								var openDropdown = dropdowns[i];
								if (openDropdown.classList.contains("show")) {
									openDropdown.classList.remove("show");
								}
							}
							var btn = document.getElementById("dces-subscribe_button_text_id");
							if (btn) {
								btn.setAttribute("aria-expanded", "false");
							}
						}
					}

					document.addEventListener("keydown", function (event) {
						if (event.key === "Escape" || event.keyCode === 27) {
							jQuery(".dces-subscribe_dropdown-content").removeClass("show");
							var btn = document.getElementById("dces-subscribe_button_text_id");
							if (btn) {
								btn.setAttribute("aria-expanded", "false");
							}
						}
					});
					
					document.getElementById("dces-subscribe_button_text_id").addEventListener("click", function (e) {
						var target = e.target;
						target.classList.toggle("iconize");
						target.classList.toggle("iconize2");
					}, false);
				',
			]
		);

		$parent       = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );
		$parent_attrs = $parent->attrs ?? [];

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
							'children'          => [
								$button,
							],
						]
					),
				],
			]
		);
	}
}
