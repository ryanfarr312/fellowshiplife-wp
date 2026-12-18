<?php
/**
 * Creates the Divi "Applewood Floor Plan" module.
 */

class Divi_Applewood_Floor_Plan extends ET_Builder_Module {

	public function init() {
		$this->name = 'Applewood Floor Plan';
		
		$this->plural = 'Applewood Floor Plans';
		
		$this->slug = 'apw_floor_plan';
		
		$this->vb_support = 'off';
		
		$this->child_slug = 'apw_floor_plan_file';
		
		$this->child_item_text = 'File';
		
		$this->icon = 'W';
		
		$this->settings_modal_toggles = [
			'general' => [
				'toggles' => [
					'elements' => 'Files',
					'main_content' => 'General'
				]
			]
		];
	}

	public function get_fields() {
		return [
			'image' => [
				'type' => 'upload',
				'label' => 'Image',
				'description' => 'The image shown on the module.',
				'upload_button_text' => 'Select Image',
				'choose_text' => 'Select Image',
				'update_text' => 'Select Image',
				'dynamic_content' => 'image',
				'option_category' => 'basic_option',
				'toggle_slug' => 'main_content'
			],
			'title' => [
				'type' => 'text',
				'label' => 'Title',
				'description' => 'The title text shown in the module.',
				'dynamic_content' => 'text',
				'option_category' => 'basic_option',
				'toggle_slug' => 'main_content'
			],
			'subtitle' => [
				'type' => 'text',
				'label' => 'Subtitle',
				'description' => 'The text shown under the title.',
				'dynamic_content' => 'text',
				'option_category' => 'basic_option',
				'toggle_slug' => 'main_content'
			]
		];
	}

	public function render( $attrs, $content, $render_slug ) {
		$module_id = empty( $this->props['module_id'] ) ? '' : $this->props['module_id'];
		
		$module_class = empty( $this->props['module_class'] ) ? '' : $this->props['module_class'];

		ob_start();
		?>
		<div id="<?php echo esc_attr( $module_id ); ?>" class="apw-floor-plan <?php echo esc_attr( $module_class ); ?>">
			<div class="apw-fp-body">
				<div class="apw-fp-image">
					<?php
						$image_id = attachment_url_to_postid( $this->props['image'] );
						echo wp_get_attachment_image( $image_id, 'medium_large' );
					?>
				</div>

				<div class="apw-fp-files">
					<?php echo $this->content; ?>
				</div>
			</div>

			<div class="apw-fp-footer">
				<div class="apw-fp-text">
					<div class="apw-fp-title"><?php echo esc_html( $this->props['title'] ); ?></div>
					<div class="apw-fp-subtitle"><?php echo $this->props['subtitle']; ?></div>
				</div>

				<div class="apw-fp-button">&#10005;</div>
			</div>
		</div>
		<?php
		$html = ob_get_clean();

		if ( ! has_action( 'wp_footer', [ $this, 'js_code' ] ) ) {
			add_action( 'wp_footer', [ $this, 'js_code' ] );
		}

		return $html;
	}

	public function js_code() {
		?>
		<script>
			jQuery( document ).ready( function( $ ) {
				var $document = $( document );
				var $floorPlans = $( ".apw-floor-plan" );

				$floorPlans.each( function() {
					var $this = $( this );

					$this.on( "click", ":not(.apw-fp-file)", function() {
						if ( $this.hasClass( "apw--open" ) ) {
							$this.removeClass( "apw--open" );
						} else {
							$this.addClass( "apw--open" );
						}
					} );
				} );

				$document.on( "click", function( event ) {
					$floorPlans.each( function() {
						var $this = $( this );

						if ( ! $( event.target ).closest( this ).length ) {
							$this.removeClass( "apw--open" );
						}
					} );
				} );
			} );
		</script>
		<?php
	}
}

new Divi_Applewood_Floor_Plan();