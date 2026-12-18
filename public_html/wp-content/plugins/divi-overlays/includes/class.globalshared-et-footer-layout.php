<?php
if ( ! defined( 'ABSPATH' ) ) {
	
	exit; // Exit if accessed directly.
}


if ( ! class_exists( 'dlSharedEtFooterLayout' ) ) {
	
	class dlSharedEtFooterLayout {
	
		/**
		 * Holds an array of all posts to be included in Divi footer layout
		 *
		 * @since 1.9.9.9
		 * @var DiviMegaPro_Helper
		 */
		protected static $posts = [];
		
		/**
		 * Class instance.
		 *
		 * @since 1.9.9.9
		 *
		 * @var dlSharedEtFooterLayout Dynamic Assets Class instance.
		 */
		protected static $_instance = null;
		
		protected static $_divi_footer_content = '';
		
		public function __construct() {
			
		}
		
		
		/**
		 * Load class.
		 *
		 * @since 1.9.9.9
		 */
		public function init() {
			
			// Save the instance.
			self::$_instance = $this;
		}
		
		
		/**
		 * Get posts object.
		 *
		 * @since 1.9.9.9
		 *
		 * @param int $post_id Post ID ( Optional )
		 * @param string $plugin_name Plugin name ( Optional )
		 *
		 * @return array Map of post_id => post_content, or empty array.
		 */
		public static function get_posts( int $post_id = 0, string $plugin_name = '' ) {
			
			$post_id = absint( $post_id );
			
			$posts = self::$posts;
			
			// By Post ID
			if ( isset( $posts[ $plugin_name ][ $post_id ] )
				&& 0 !== $post_id ) {
			
				return $posts[ $plugin_name ][ $post_id ];
			}
			
			// By Plugin name
			if ( isset( $posts[ $plugin_name ] )
				&& 0 === $post_id ) {
				
				return $posts[ $plugin_name ];
			}
			
			return $posts;
		}
		
		
		public static function get_all_posts_content() {
			
			$content = '';
			$shared_posts = self::get_posts();
			
			foreach( $shared_posts as $plugin_name ) {
				
				$content = $content . $plugin_name[ 'before' ];
				
				foreach( $plugin_name as $post_id => $post_content ) {
					
					if ( $post_id !== 'before' 
						&& $post_id !== 'after' ) {
			
						$content = $content . $post_content;
					}
				}
				
				$content = $content . $plugin_name[ 'after' ];
			}
			
			return $content;
		}
		
		
		/**
		 * Add post to self::$posts
		 *
		 * @since 1.9.9.9
		 *
		 * @param int $post_id Post ID
		 * @param string $plugin_name Plugin name
		 * @param string $post_content
		 *
		 * @return boolean Return FALSE when post exists.
		 */
		public static function add_post( int $post_id, string $plugin_name = '', string $post_content = '' ) {
			
			$post_id = absint( $post_id );
			
			if ( isset( $posts[ $post_id ] ) ) {
				
				return false;
			}
			
			if ( isset( $posts[ $plugin_name ][ $post_id ] ) ) {
				
				return false;
			}
			
			self::$posts[ $post_id ] = $post_content;
			
			return true;
		}
		
		
		/**
		 * Add posts to self::$posts
		 *
		 * @since 1.9.9.9
		 *
		 * @param array $posts Map of posts ID => post_content
		 * @param string $plugin_name Plugin name
		 * @param string $before Markup to output before posts content.
		 * @param string $after  Markup to output after posts content.
		 *
		 * @return boolean Return FALSE when failed to add posts.
		 */
		public static function add_posts( array $posts, string $plugin_name = '', string $before = '', string $after = '' ) {
			
			if ( ! is_array( $posts ) ) {
				
				$posts = [];
			}
			
			if ( is_array( $posts ) && ! empty( $posts ) ) {
				
				self::$posts[ $plugin_name ] = [];
				self::$posts[ $plugin_name ][ 'before' ] = $before;
				self::$posts[ $plugin_name ][ 'after' ] = $after;
				
				foreach ( $posts as $key => $post ) {
					
					self::$posts[ $plugin_name ][ $post->ID ] = $post->post_content;
				}
				
				return true;
			}
			
			return false;
		}
		
		/**
		 * Get Divi layouts structure ready
		 *
		 * @since 1.9.9.9
		 *
		 * @param array $layouts Array of ET template layouts
		 *
		 * @return Layouts structure ready for Divi Page Content Retriever
		 */
		public static function get_layouts( array $layouts ) {
			
			if ( ! is_array( $layouts ) ) {
				
				return [];
			}
			
			$request	 = ET_Theme_Builder_Request::from_current();
			
			$live = true;
			$theme_builder_id = et_theme_builder_get_theme_builder_post_id( $live, false );
			
			if ( 0 === $theme_builder_id ) {
				
				$live = false;
				$theme_builder_id = et_theme_builder_get_theme_builder_post_id( $live, false );
			}
			
			$templates   = et_theme_builder_get_theme_builder_templates( $live, $theme_builder_id );
			$settings    = et_theme_builder_get_flat_template_settings_options();
			$template    = $request->get_template( $templates, $settings );
			$templates = '';
			
			// No templates? Get default Live template
			if ( ! isset( $templates[0] ) ) {
				
				$templates = et_theme_builder_get_theme_builder_templates( true );
			}
			
			// No Live template? get default Draft template
			if ( ! isset( $templates[0] ) ) {
				
				$templates = et_theme_builder_get_theme_builder_templates( false );
			}
			
			// Return if no templates and no layouts
			if ( ! isset( $templates[0] ) 
				&& ( ! $layouts || ( is_array( $layouts ) && empty( $layouts ) ) ) ) {
					
				return $layouts;
			}
			
			// Return if there is only 1 template with no layouts
			if ( isset( $templates[0] ) 
				&& 1 === count( $templates )
				&& 0 === $templates[0]['layouts']['header']['id']
				&& 0 === $templates[0]['layouts']['body']['id'] 
				&& 0 === $templates[0]['layouts']['footer']['id'] ) {
				
				return $layouts;
			}
				
			// No active layouts - Set Divi layouts based on current template
			if ( empty( $layouts ) 
				&& isset( $template['id'] )
				&& isset( $template['layouts'] ) ) {
					
				$layouts = array(
					ET_THEME_BUILDER_TEMPLATE_POST_TYPE => $template['id'],
					ET_THEME_BUILDER_HEADER_LAYOUT_POST_TYPE => $template['layouts']['header'],
					ET_THEME_BUILDER_BODY_LAYOUT_POST_TYPE => $template['layouts']['body'],
					ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE => $template['layouts']['footer'],
				);
			}
			
			// No active template in current page?
			// Use Divi default template for pages
			if ( empty( $layouts ) ) {
				
				$template = $templates[0];
				
				if ( isset( $template['id'] )
				  && isset( $template['layouts'] )
				  && isset( $template['layouts']['header'] )
				  && isset( $template['layouts']['body'] )
				  && isset( $template['layouts']['footer'] ) ) {
					
					$layouts = array(
						ET_THEME_BUILDER_TEMPLATE_POST_TYPE => $template['id'],
						ET_THEME_BUILDER_HEADER_LAYOUT_POST_TYPE => $template['layouts']['header'],
						ET_THEME_BUILDER_BODY_LAYOUT_POST_TYPE => $template['layouts']['body'],
						ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE => $template['layouts']['footer'],
					);
				}
				
				// Template exists, is not active and no layouts? (rare case)
				// Force layout default settings
				if ( empty( $layouts ) ) {
					
					$template = $templates[0] ?? [];
					
					if ( isset( $template['id'] ) ) {
					
						$layouts = self::getDraftLayouts( $template['id'] );
					}
				}
			}
			
			// Case layout is disabled
			if ( ! empty( $layouts ) 
				&& isset( $template['id'] )
				&& false === $layouts['et_template'] ) {
				
				$layouts['et_template'] = $template['id'];
			}
			
			// no layouts? Default to our draft layouts
			if ( ! $layouts || ( is_array( $layouts ) && empty( $layouts ) ) ) {
					
				$layouts = self::getDraftLayouts( 0 );
			}
			
			return $layouts;
		}
		
		
		private static function getDraftLayouts( $template_id ) {
			
			if ( ! isset( $template_id ) ) {
				
				return [];
			}
			
			$layouts = array(
			ET_THEME_BUILDER_TEMPLATE_POST_TYPE => $template_id );
			
			$layouts[ ET_THEME_BUILDER_HEADER_LAYOUT_POST_TYPE ] = [
				'id' => 0,
				'enabled' => true,
				'override' => false,
				'global' => false
			];
			$layouts[ ET_THEME_BUILDER_BODY_LAYOUT_POST_TYPE ] = [
				'id' => 0,
				'enabled' => true,
				'override' => false,
				'global' => false
			];
			$layouts[ ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE ] = [
				'id' => 0,
				'enabled' => true,
				'override' => false,
				'global' => false
			];
			
			return $layouts;
		}
		
		
		/**
		 * Get or Create required post to trick Divi 5 dynamic assets
		 *
		 * @since 1.9.9.9
		 *
		 * @param int $post_id Post ID
		 * @param array $layouts Divi Layouts
		 * @param string $all_content ( Optional )
		 *
		 * @return int Return Post ID or false.
		 */
		public static function get_create_required_post_layout( int $post_id, array $layouts, $all_content = '' ) {
			
			if ( is_null( $post_id ) ) {
				
				return false;
			}
			
			if ( is_null( $layouts ) ) {
				
				return false;
			}
			
			$shared_customfooterlayouts = get_option( 'shared_customfooterlayouts_divi5', [] );
			$template_id = $layouts[ ET_THEME_BUILDER_TEMPLATE_POST_TYPE ];
			
			$required_post_id = false;
			if ( isset( $shared_customfooterlayouts[ $template_id ] ) ) {
				
				$required_post_id = $shared_customfooterlayouts[ $template_id ][ 'post_id' ];
				
				// Only 1 "divi/placeholder" must be in Divi 5 content
				$all_content = str_replace( '<!-- wp:divi/placeholder -->', '', $all_content );
				$all_content = str_replace( '<!-- /wp:divi/placeholder -->', '', $all_content );
				$all_content = '<!-- wp:divi/placeholder -->' . $all_content . '<!-- /wp:divi/placeholder -->';
				
				if ( $all_content !== $shared_customfooterlayouts[ $template_id ][ 'all_content' ] ) {
					
					self::updateRequiredPost( 
						$required_post_id, 
						$all_content
					);
					
					$shared_customfooterlayouts[ $template_id ][ 'all_content' ] = $all_content;
					
					update_option( 'shared_customfooterlayouts_divi5', $shared_customfooterlayouts );
				}
			}
			
			if ( false !== $required_post_id ) {
				
				return $required_post_id;
			}
			
			$post = get_post( $post_id );
			
			if ( is_null( $post ) ) {
				
				return false;
			}
			
			$duplicate_post_args = array( 
				'post_author'    => $post->post_author,
				'post_title'     => '**DO NOT DELETE NOR CHANGE STATUS** - Required post layout',
				'post_content'   => '',
				'post_excerpt'   => '',
				'post_status'    => 'draft',
				'ping_status'    => 'closed',
				'comment_status' => 'closed',
				'post_type'      => 'et_footer_layout',
				'page_template'  => 'default'
			);
			
			$new_post_id = wp_insert_post( $duplicate_post_args, true );
			
			if ( is_wp_error( $new_post_id ) || empty( $new_post_id ) ) {
				
				return false;
			}
			
			$format = get_post_format( $post->ID );
			set_post_format( $new_post_id, $format );
			
			self::duplicate_post_meta( $new_post_id, $post->ID );
			
			update_post_meta( $new_post_id, '_et_pb_use_builder', 'on' );
			update_post_meta( $new_post_id, '_et_pb_use_divi_5', 'on' );
			update_post_meta( $new_post_id, '_et_pb_post_settings_title', 'Theme Builder Layout' );
			update_post_meta( $new_post_id, '_et_pb_post_settings_excerpt', '' );
			update_post_meta( $new_post_id, '_et_pb_page_z_index', 'auto' );
			update_post_meta( $new_post_id, '_et_pb_show_page_creation', 'off' );
			
			self::updateRequiredPost( 
				$new_post_id, 
				$all_content
			);
			
			$shared_customfooterlayouts[ $template_id ] = [];
			$shared_customfooterlayouts[ $template_id ][ 'post_id' ] = $new_post_id;
			$shared_customfooterlayouts[ $template_id ][ 'all_content' ] = $all_content;
			
			update_option( 'shared_customfooterlayouts_divi5', $shared_customfooterlayouts );
			
			return $new_post_id;
		}
		
		private static function duplicate_post_meta( $duplicated_id, $post_id ) {
			
			$post_custom_keys = get_post_custom_keys( $post_id );
			
			if ( empty( $post_custom_keys ) || !is_array( $post_custom_keys ) ) {
				
				return;
			}
			
			$avoid_keys = array(
				'_edit_lock',
				'_edit_last'
			);
			
			$meta_keys = array_diff( $post_custom_keys, $avoid_keys );
			
			foreach ( $meta_keys as $meta_key ) {
				
				$meta_values = get_post_custom_values( $meta_key, $post_id );
				
				delete_post_meta( $duplicated_id, $meta_key );
				
				foreach ( $meta_values as $meta_value ) {
					
					add_post_meta( $duplicated_id, $meta_key, maybe_unserialize( $meta_value ) );
				}
			}
		}
		
		public static function updateRequiredPost( $post_id, $post_content ) {
			
			global $wpdb;
			
			$where = array( 'ID' => $post_id );
			
			if ( false === $wpdb->update( $wpdb->posts, array( 'post_content' => $post_content ), $where ) ) {
				
				return 0;
			}
			
			// Clear WP cache
			clean_post_cache( $post_id );
			
			// Clear Divi static resources
			ET_Core_PageResource::remove_static_resources( 'all', 'all', false, 'dynamic' );
			
			return $post_id;
		}
		
		
		/**
		 * Get current custom shared post id
		 *
		 * @since 1.9.9.9
		 *
		 * @param array $layouts Divi Layouts
		 *
		 * @return int Return Post ID or 0 if there isn't a shared post.
		 */
		public static function get_current_sharedpostid( $layouts ) {
			
			if ( is_null( $layouts ) ) {
				
				return 0;
			}
			
			$shared_customfooterlayouts = get_option( 'shared_customfooterlayouts_divi5', [] );
			$template_id = $layouts[ ET_THEME_BUILDER_TEMPLATE_POST_TYPE ];
			
			$required_post_id = 0;
			if ( isset( $shared_customfooterlayouts[ $template_id ] ) ) {
				
				$required_post_id = $shared_customfooterlayouts[ $template_id ][ 'post_id' ];
			}
			
			return $required_post_id;
		}
		
		public static function set_divi_footer_content( $content ) {
			
			self::$_divi_footer_content = $content;
		}
		
		public static function get_divi_footer_content() {
			
			return self::$_divi_footer_content;
		}
		
		
		/**
		 * Get class instance.
		 *
		 * @since 1.9.9.9
		 *
		 * @return dlSharedEtFooterLayout Class instance.
		 */
		public static function get_instance(): ?dlSharedEtFooterLayout {
			
			return self::$_instance;
		}
	}
	
	$dlSharedEtFooterLayout = new dlSharedEtFooterLayout();

	$dlSharedEtFooterLayout->init();
}