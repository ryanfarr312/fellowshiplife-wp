<?php
/**
 * Creates the Divi "Applewood Floor Plan File" child module.
 */

class Divi_Applewood_Floor_Plan_File extends ET_Builder_Module {

	public function init() {
		$this->name = 'Applewood Floor Plan File';
		
		$this->plural = 'Applewood Floor Plan Files';
		
		$this->slug = 'apw_floor_plan_file';
		
		$this->vb_support = 'off';
		
		$this->type = 'child';
		
		$this->child_title_var = 'admin_title';
		
		$this->child_title_fallback_var = 'label';
		
		$this->advanced_settings_title_text = 'New File';
		
		$this->settings_text = 'File Settings';
		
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
			'file' => [
				'type' => 'upload',
				'data_type' => '',
				'label' => 'File',
				'description' => 'The file the button links to.',
				'upload_button_text' => 'Select File',
				'choose_text' => 'Select File',
				'update_text' => 'Select File',
				'option_category' => 'basic_option',
				'toggle_slug' => 'main_content'
			],
			'label' => [
				'type' => 'text',
				'label' => 'Label',
				'description' => 'The label of the button that opens the file.',
				'dynamic_content' => 'text',
				'option_category' => 'basic_option',
				'toggle_slug' => 'main_content'
			]
		];
	}

	public function render( $attrs, $content, $render_slug ) {
		ob_start();
		?>
		<a class="apw-fp-file" href="<?php echo esc_attr( $this->props['file'] ); ?>" target="_blank">
			<?php echo esc_html( $this->props['label'] ); ?>
		</a>
		<?php
		return ob_get_clean();
	}

}

new Divi_Applewood_Floor_Plan_File();