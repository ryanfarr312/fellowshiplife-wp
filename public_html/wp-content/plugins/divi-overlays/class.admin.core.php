<?php

	class DiviOverlays_Admin_Core {
		
		/**
		 * Divi Overlays post type.
		 *
		 * @var string
		 */
		protected static $post_type = DOV_CUSTOM_POST_TYPE;
		
		private static $initiated = false;
		
		public static function init() {
			
			if ( ! self::$initiated ) {
				
				self::init_hooks();
				
				add_filter( 'et_fb_is_enabled', array( 'DiviOverlays', 'is_add_new_divi_overlays' ), 10, 2 );
				
				self::load_resources();
			}
		}
		
		
		protected static function load_resources() {
			
			if ( function_exists( 'et_builder_d5_enabled' ) 
				&& et_builder_d5_enabled() ) { // Divi 5
				
				if ( ! class_exists( 'ET_Builder_Ajax_Data' ) ) {
					
					$path_et_builder_ajax_data = ET_BUILDER_DIR . 'feature/ajax-data/AjaxData.php';
					
					if ( file_exists( $path_et_builder_ajax_data ) ) {
				
						require_once $path_et_builder_ajax_data;
					}
				}
				
				require_once( DOV_PLUGIN_DIR . '/divi-overlays.admin-divi5.php' );
			
			} else {
			
				require_once( DOV_PLUGIN_DIR . '/divi-overlays.admin.php' );
			
			}
		}
		
		
		/**
		 * Initializes WordPress hooks
		 */
		protected static function init_hooks() {
			
			self::$initiated = true;
		}
		
		public static function divi_builder_always_on( $result, $post ) {
			
			if ( is_a( $post, 'WP_Post' ) && $post->ID && self::$post_type === $post->post_type ) {
				
				update_post_meta( $post->ID, '_et_pb_use_builder', 'on' );
			}
			
			return $result;
		}
		
		public static function is_new_post( $request ) {
			
			$result = false;
			
			if (
				! empty( $request['et_fb'] )
				&& ! empty( $request['et_bfb'] )
				&& ! empty( $request['is_new_page'] )
				&& ! empty( $request['custom_page_id'] )
				&& self::$post_type === get_post_type( (int) $request['custom_page_id'] )
			) {
				$result = true;
			}
			
			return $result;
		}
		
		
		/**
		 * Enqueue Divi 5 Visual Builder Assets
		 */
		public static function d5_enqueue_assets() {
			
			$post_type = get_post_type( get_the_ID() );
			
			if ( et_core_is_fb_enabled() 
				&& et_builder_d5_enabled()
				&& $post_type === self::$post_type ) {

				\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
					[
						'name'    => 'd5-divilife',
						'version' => '1.0.0',
						'script'  => [
							'src'                => DOV_PLUGIN_DIVI5_URL . 'build/add-bar-builder-buttons.js',
							'deps'               => [
								'divi-app-ui',
								'divi-data',
							],
							'enqueue_top_window' => false,
							'enqueue_app_window' => true,
							'args'               => [
								'in_footer' => true,
							],
						],
					]
				);

				\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
					[
						'name'    => 'd5-divilife-bundle',
						'version' => '1.0.0',
						'script'  => [
							'src'                => DOV_PLUGIN_DIVI5_URL . 'build/bundle.js',
							'deps'               => [
								'divi-modal',
								'divi-data', 
								'divi-vendor-wp-hooks',
							],
							'enqueue_top_window' => false,
							'enqueue_app_window' => true,

						],
					]
				);

				\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
					[
						'name'    => 'd5-divilife-style-bundle',
						'version' => '1.0.0',
						'style'   => [
							'src'                => DOV_PLUGIN_DIVI5_URL . 'build/style.css',
							'deps'               => [],
							'enqueue_top_window' => true,
							'enqueue_app_window' => false,
						],

					]
				);

			}
		}
	}
	
	