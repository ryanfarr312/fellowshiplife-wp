<?php
/**
 * Creates the Divi "Applewood Events" module.
 */

class Divi_Applewood_Events extends ET_Builder_Module {

	public function init() {
		$this->name = 'Applewood Events';
		
		$this->plural = 'Applewood Events';
		
		$this->slug = 'apw_avents';
		
		$this->vb_support = 'off';
		
		$this->icon = 'P';
		
		$this->settings_modal_toggles = [
			'general' => [
				'toggles' => [
					'main_content' => 'General'
				]
			]
		];
	}

	public function get_fields() {
		return [
			'events' => [
				'type' => 'select',
				'label' => 'Events',
				'options' => [
					'all' => 'All',
					'upcoming' => 'Upcoming'
				],
				'default' => 'upcoming',
				'description' => 'Which events the module should show.',
				'option_category' => 'basic_option',
				'toggle_slug' => 'main_content'
			],
			'event_button_label' => [
				'type' => 'text',
				'label' => 'Event button label',
				'description' => 'The label shown on the button that opens the event page.',
				'default' => 'Learn More',
				'dynamic_content' => 'text',
				'option_category' => 'basic_option',
				'toggle_slug' => 'main_content'
			],
			'empty_message' => [
				'type' => 'tiny_mce',
				'label' => 'Empty message',
				'default' => 'There are no upcoming events currently scheduled. Please <a href="/contact/">contact us</a> to let us know about your interests for future events and to get updates.',
				'description' => 'The text message shown when there are no events to display.',
				'dynamic_content' => 'text',
				'option_category' => 'basic_option',
				'toggle_slug' => 'main_content'
			]
		];
	}

	public function render( $attrs, $content, $render_slug ) {
		/*if ( ! isset( $_GET['debug'] ) ) {
			return;
		}*/

		$module_id = empty( $this->props['module_id'] ) ? '' : $this->props['module_id'];
		
		$module_class = empty( $this->props['module_class'] ) ? '' : $this->props['module_class'];

		$args = [
			'post_type'      => 'tribe_events',
			'posts_per_page' => -1,
			'meta_key'       => '_EventStartDate',
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'meta_query'     => []
		];

		if ( $this->props['events'] === 'upcoming' ) {
			$args['meta_query'][] = [
				'key'     => '_EventStartDate',
				'value'   => current_time( 'Y-m-d H:i:s' ),
				'compare' => '>=',
				'type'    => 'DATETIME'
			];
		}

		$events = get_posts( $args );

		add_filter( 'excerpt_more', [ $this, 'excerpt_read_more' ] );

		ob_start();
		?>
		<div id="<?php echo esc_attr( $module_id ); ?>" class="apw-events <?php echo esc_attr( $module_class ); ?>">
			
			<?php if ( empty( $events ) ) { ?>
				
				<div class="apw-events-empty-message"><?php echo $this->props['empty_message']; ?></div>

			<?php } else { ?>
				
				<?php foreach ( $events as $event ) { ?>
					
					<a class="apw-events-event" href="<?php echo esc_url( get_permalink( $event->ID ) ); ?>">
						<div class="apw-events-event-date">
							<?php $start_date = get_post_meta( $event->ID, '_EventStartDate', true ); ?>
							<div class="apw-events-event-date-top"><?php echo date( 'D. M', strtotime( $start_date ) ); ?></div>
							<div class="apw-events-event-date-day"><?php echo date( 'j', strtotime( $start_date ) ); ?></div>
						</div>

						<div class="apw-events-event-text">
							<h3 class="apw-events-event-text-title"><?php echo esc_html( get_the_title( $event->ID ) ); ?></h3>
							<div class="apw-events-event-text-excerpt"><?php echo $this->excerpt( $event->ID ); ?></div>
						</div>

						<div class="apw-events-event-button">
							<div class="apw-events-event-button-label"><?php echo esc_html( $this->props['event_button_label'] ); ?></div>
							<div class="apw-events-event-button-icon">&rsaquo;</div>
						</div>
					</a>

				<?php } ?>

			<?php } ?>

		</div>
		<?php
		$html = ob_get_clean();

		remove_filter( 'excerpt_more', [ $this, 'excerpt_read_more' ] );

		return $html;
	}

	public function excerpt( $event_id ) {
		$event_content  = get_post_field( 'post_content', $event_id );
		$excerpt_length = 20;

		$event_content = strip_shortcodes( $event_content );
		$event_content = strip_tags( $event_content );

		$words = explode( ' ', $event_content );

		if ( count( $words ) > $excerpt_length ) {
			$excerpt = implode( ' ', array_slice( $words, 0, $excerpt_length ) );
			$excerpt .= '... <span class="apw-event-link-placeholder">Read more</span>';
		} else {
			$excerpt = implode( ' ', $words );
		}

		return $excerpt;
	}

	public function excerpt_read_more() {
		return '... <span href="#">Read more</span>';
	}
}

new Divi_Applewood_Events();