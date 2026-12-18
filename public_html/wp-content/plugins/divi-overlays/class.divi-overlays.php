<?php

class DiviOverlays {
	
	/**
	 * Divi Overlays post type.
	 *
	 * @var string
	 */
	protected static $post_type = DOV_CUSTOM_POST_TYPE;
	
	private static $initiated = false;
	
	protected static $divioverlayList = [];
	
	public static $all_plugins = [];
	
	public static $is_divi_as_plugin = false;
	
	protected static $ajax_inject_once = false;
	
	public static $is_divi5_enabled = false;
	
	public static $divi5_resetted = false;
	
	public static function init() {
		
		if ( ! self::$initiated ) {
			
			$is_divi5_enabled = false;
			if ( function_exists( 'et_builder_d5_enabled' ) // Divi 5 exists?
				&& et_builder_d5_enabled() ) {
					
				self::$is_divi5_enabled = true;
			}
			
			self::init_hooks();
			
			self::$all_plugins = apply_filters( 'active_plugins', get_option( 'active_plugins' ) );
				
			self::$is_divi_as_plugin = stripos( implode( self::$all_plugins ), 'divi-builder.php' ) !== false ? true : false;
			
			// Register the Custom Divi Overlays Post Type
			self::register_cpt();
			
			self::enable_divicpt_option();
		}
	}
	
	/**
	 * @var \WP_Filesystem_Base|null
	 */
	public static $wpfs;
	
	/**
	 * @var ET_Core_Data_Utils
	 */
	public static $data_utils;
	
	/**
	 * Initializes WordPress hooks
	 */
	protected static function init_hooks() {
		
		self::$initiated = true;
		
		global $wp_filesystem;
		self::$wpfs = $wp_filesystem;
		
		if ( !class_exists( 'ET_Core_Data_Utils' ) ) {

			return;
		}
		
		self::$data_utils = new ET_Core_Data_Utils();
		
		// Add Divi Theme Builder
		add_filter( 'et_builder_post_type_blacklist', array( 'DiviOverlays', 'filter_post_type_blacklist') );
		add_filter( 'et_builder_third_party_post_types', array( 'DiviOverlays', 'filter_third_party_post_types') );
		add_filter( 'et_builder_post_types', array( 'DiviOverlays', 'filter_builder_post_types') );
		add_filter( 'et_fb_post_types', array( 'DiviOverlays', 'filter_builder_post_types') );
		add_filter( 'et_builder_fb_enabled_for_post', array( 'DiviOverlays', 'filter_fb_enabled_for_post'), 10, 2 );
		add_filter( 'single_template', array( 'DiviOverlays', 'single_template'), 20 );
		add_filter( 'template_include', array( 'DiviOverlays', 'template_include'), 11 );
		
		add_action( 'switch_theme', array( 'DiviOverlays', 'super_clear_cache') );
		add_action( 'activated_plugin', array( 'DiviOverlays', 'super_clear_cache'), 10, 0 );
		add_action( 'deactivated_plugin', array( 'DiviOverlays', 'super_clear_cache'), 10, 0 );
		add_action( 'et_core_static_resources_removed', array( 'DiviOverlays', 'clear_shared_customfooterlayouts_divi5') );
		add_action( 'et_core_page_resource_auto_clear', array( 'DiviOverlays', 'super_clear_cache') );
		add_action( 'et_epanel_changing_options', array( 'DiviOverlays', 'super_clear_cache') );
		
		if ( self::is_divi_builder_enabled() && !self::is_license_page() ) {
			
			add_action( 'wp_head', array( 'DiviOverlays', 'frontBuilderAssets' ), 1 );
		}
		
		// This is not required on post edit or license page
		if ( !is_admin() 
			&& !self::is_divi_builder_enabled() 
			&& !self::is_license_page() ) {
			
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( !isset( $_GET['divioverlays_id'] ) && !isset( $_GET['action'] ) ) {
				
				// Add third-party themes and plugins compatibility
				add_action( 'wp_head', array( 'DiviOverlays', 'compatibilities' ), 7 );
			}
			
			if ( self::$is_divi5_enabled ) {
				
				add_filter( 'body_class', function( $classes ) {
					
					$classes[] = 'divioverlays-divi5-enabled';
					
					return $classes;
				} );
			}
			
			add_action( 'wp_head', array( 'DiviOverlays', 'addActionFilters' ), 11 );
		}
		
		/* Divi 5 */
		if ( self::$is_divi5_enabled ) { // Divi 5 exists?
		
			// Save everyone day - inject Divi content once and for all
			// Forcing Divi 5 to recognize our custom post type 100%
			add_filter( 'wp', [ 'DiviOverlaysCore', 'virtual_modify_layout_footer_on_pre_initial_setup' ], -1 );
			add_action( 'wp', [ 'DiviOverlaysCore', 'remove_action_filters_on_layout_footer' ], 1 );
			
			if ( self::is_divi_builder_enabled() ) {
			
					DiviOverlays_Admin_Core::init();
					
					// Module
					add_action( 'divi_visual_builder_assets_before_enqueue_scripts', array( 'DiviOverlays_Admin_Core', 'd5_enqueue_assets' ) );
					
					// Fields
					add_action( 'wp_footer', array( 'DiviOverlays','renderDivi5Fields' ), 1 );
					
					// Custom Scripts
					add_action( 'divi_visual_builder_assets_before_enqueue_scripts', 'divioverlays_divi5_enqueue_custom_assets', 999 );
					
					add_filter( 'template_include', array( 'DiviOverlays', 'divi5_frontend_override_template' ), 99 );
				}
			
			add_action( 'replace_editor', array( 'DiviOverlays', 'divi5_activate_builder_post' ) );
			
			// Ajax Save Post
			add_action( 'wp_ajax_save_post_divioverlays_ajax', 'et_divioverlays_settings_save_fields_ajax' );
		}
	}
	
	
	public static function addActionFilters() {
		
		add_action( 'wp_body_open', 'getAllDiviOverlays', 10 );
		
		$classes = get_body_class();
		
		if ( self::$is_divi_as_plugin === true
			// Support plugin: LearnDash LMS
			|| in_array( 'learndash-cpt', $classes )
			) {
			
			add_action( 'wp_footer', 'getAllDiviOverlays', 1 );
		}
		
		if ( self::$is_divi5_enabled ) {
			
			add_action( 'wp_footer', [ 'DiviOverlays', 'divi5_load_required_assets' ] );
		}
	}
	
	public static function divi5_load_required_assets() {
		
		global $divilife_requirements;
		
		if ( isset( $divilife_requirements )
			&& $divilife_requirements === true ) {
				
			return;
		}
		
		$divilife_requirements = true;
		
		if ( ! \ET\Builder\Framework\Utility\Conditions::is_vb_enabled() ) {
		
			self::divi5_force_load_modulelinks();
			self::divi5_maybe_enqueue_global_colors_style();
		
		}
	}
	
	private static function divi5_force_load_modulelinks() {
		
		\ET\Builder\FrontEnd\Assets\DynamicAssetsUtils::enqueue_link_script();
		
		if ( \ET\Builder\FrontEnd\Assets\DynamicAssetsUtils::should_add_link_dependency() ) {
	
		// Force Divi 5 enqueue script data for module links
		\ET\Builder\FrontEnd\Module\ScriptData::enqueue_data( 'link' );
		
		}
	}
	
	private static function divi5_maybe_enqueue_global_colors_style() {
		
		// Get all the global colors CSS variable.
		$global_colors_style = \ET\Builder\FrontEnd\Module\Style::get_global_colors_style();

		if ( ! empty( $global_colors_style ) ) {
			echo '<style class="et-vb-global-data et-vb-global-colors">';
			echo et_core_esc_previously( $global_colors_style );
			echo '</style>';
		}
	}
	
	
	public static function checkIfOverlayHasAjaxEnabled( $overlay_id = 0 ) {
	
		if ( 0 !== $overlay_id && is_numeric( $overlay_id ) ) {
			
			$enableajax = (int) get_post_meta( $overlay_id, 'do_enableajax', true );
			
			if ( isset( $enableajax ) 
				&& 1 === $enableajax ) {
				
				return $overlay_id;
			}
		}
		
		return false;
	}
	
	// Pre-load Divi 5 modules styles and scripts 
	// avoid missing Divi core assets when using Ajax feature
	public static function inject_moduleshelper( $content, $overlayId ) {
		
		if ( in_the_loop() && is_main_query() && self::$ajax_inject_once ) {
			
			$content .= '<!-- wp:divi/placeholder --><!-- wp:divi/section {"module":{"decoration":{"attributes":{"desktop":{"value":{"attributes":[{"id":"er5uyqsk8p","name":"style","value":"display:none;visibility:hidden;","adminLabel":"","targetElement":"main"},{"id":"1oaddtzbvn","name":"id","value":"divioverlays-preloadedajax","adminLabel":"divioverlays-preloadedajax","targetElement":"main"}]}}}}},"builderVersion":"5.0.0","css":{"desktop":{"value":{"mainElement":"display:none;visibility:hidden;"}}}} -->
				<!-- wp:divi/row -->
				<!-- wp:divi/column -->
				<!-- wp:divi/accordion /-->
				<!-- wp:divi/audio /-->
				<!-- wp:divi/blog /-->
				<!-- wp:divi/blurb /-->
				<!-- wp:divi/button /-->
				<!-- wp:divi/circle-counter /-->
				<!-- wp:divi/code /-->
				<!-- wp:divi/comments /-->
				<!-- wp:divi/contact-form /-->
				<!-- wp:divi/countdown-timer /-->
				<!-- wp:divi/counters /-->
				<!-- wp:divi/cta /-->
				<!-- wp:divi/divider /-->
				<!-- wp:divi/filterable-portfolio /-->
				<!-- wp:divi/gallery /-->
				<!-- wp:divi/heading /-->
				<!-- wp:divi/icon /-->
				<!-- wp:divi/image /-->
				<!-- wp:divi/login /-->
				<!-- wp:divi/menu /-->
				<!-- wp:divi/number-counter /-->
				<!-- wp:divi/portfolio /-->
				<!-- wp:divi/post-nav /-->
				<!-- wp:divi/post-slider /-->
				<!-- wp:divi/post-title /-->
				<!-- wp:divi/pricing-tables /-->
				<!-- wp:divi/search /-->
				<!-- wp:divi/sidebar /-->
				<!-- wp:divi/signup /-->
				<!-- wp:divi/slider /-->
				<!-- wp:divi/social-media-follow /-->
				<!-- wp:divi/tabs /-->
				<!-- wp:divi/team-member /-->
				<!-- wp:divi/testimonial /-->
				<!-- wp:divi/text /-->
				<!-- wp:divi/toggle /-->
				<!-- wp:divi/video /-->
				<!-- wp:divi/video-slider /-->
				<!-- wp:divi/pricing-tables /-->
				<!-- /wp:divi/column -->
				<!-- /wp:divi/row -->
				<!-- /wp:divi/section --><!-- /wp:divi/placeholder -->';
		}
		
		remove_filter( 'the_content', array( 'DiviOverlays', 'overlayajax_inject_moduleshelper' ), 2 );
		
		self::$ajax_inject_once = true;
		
		return $content;
	}
	
	
	public static function renderDivi5Fields() {
		
		if ( !function_exists( 'et_builder_d5_enabled' ) ) { // Divi 5 exists?
			
			return;
		}
		
		$post_id = get_the_ID();
		$post = get_post( $post_id );
		$post_type = get_post_type( $post_id );
		
		// phpcs:ignore WordPress.Security.NonceVerification -- This is just check, therefore nonce verification not required.
		$is_app_window = isset( $_GET['app_window'] ) && '1' === $_GET['app_window'];
		
		if ( et_core_is_fb_enabled() 
			&& et_builder_d5_enabled()
			&& $post_type === self::$post_type
			&& $is_app_window !== true ) {
			
			print '<div class="divilifeFields">';
			
			self::render_postbox( 'divioverlay_postsettings', '', 'divioverlay_settings_callback', $post );
			
			print '</div>';
		}
	}
	
	public static function render_postbox( $id, $title, $callback, $post ) {
		
		print '<div id="' . et_core_esc_previously( $id ) . '" class="postbox">';
		
		if ( '' !== $title ) {
			
		print '<div class="et-vb-modal-group-title">';
		print '<h2 class="hndle">' . esc_html__( $title, 'DiviOverlays' ) . '</h2>';
		print '</div>';
		
		}
		
		print '<div class="et-vb-modal-group-content">';
		$callback( $post );
		print '</div>';
		print '</div>';
	}
		
	
	public static function divi5_frontend_override_template( $template ) {
		
		if ( !function_exists( 'et_builder_d5_enabled' ) ) { // Divi 5 exists?
			
			return $template;
		}
		
		$post_id = get_the_ID();
		$post = get_post( $post_id );
		$post_type = get_post_type( $post_id );
		
		// Only set for post_type = divi_overlay
		if ( DOV_CUSTOM_POST_TYPE !== $post_type ) {
			return $template;
		}
		
		$page_template = locate_template( 'page.php' );
		
		return $page_template;
	}
	
	
	public static function divi5_activate_builder_post() {
		
		global $post;
		
		if ( NULL === $post ) {
			return;
		}
		
		if ( !function_exists( 'et_builder_d5_enabled' ) ) { // Divi 5 exists?
			
			return;
		}
		
		if ( !et_builder_d5_enabled() ) {
			return;
		}
		
		if ( ! is_admin() ) {
			return;
		}
		
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		
		$post_type = $post->post_type;
		
		if ( DOV_CUSTOM_POST_TYPE !== $post_type ) {
			return;
		}
		
		$post_id = $post->ID;
		
		// Post edit
		if ( !isset( $_GET['post_type'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			&& isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				
			$page_url = get_permalink( $post_id );
			
			$use_visual_builder_url = et_pb_is_pagebuilder_used( $post_id ) || ( et_fb_is_theme_builder_used_on_page() && ! is_singular() ) ?
				et_fb_get_builder_url( $page_url ) :
				add_query_arg(
					array(
						'et_fb_activation_nonce' => wp_create_nonce( 'et_fb_activation_nonce_' . $post_id ),
					),
					$page_url
			);
			
			wp_safe_redirect( $use_visual_builder_url );
		}
		
		if ( !isset( $_GET['post_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		
		$post_type_obj = get_post_type_object( $post_type );
		if ( ! current_user_can( $post_type_obj->cap->edit_post, $post_id ) )
			return $post_id;
		
		// Save the draft.
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
				'post_title'  => esc_html__( 'New Divi Overlays', 'DiviOverlays' )
			)
		);
		
		// Set default fields values
		$displaylocations_useon = [];
		$displaylocations_useon[0] = 'singular:post_type:page:all';
		$displaylocations_useon[1] = 'singular:post_type:post:all';
		update_post_meta( $post_id, 'displaylocations_useon', $displaylocations_useon );
		
		// Add VB activation nonce.
		$url = add_query_arg(
			'et_fb_activation_nonce',
			wp_create_nonce( 'et_fb_activation_nonce_' . $post->ID ),
			et_fb_prepare_ssl_link( get_permalink( $post ) )
		);
		
		// Set post meta to `off` or else `et_builder_set_content_activation` won't work...
		update_post_meta( $post->ID, '_et_pb_use_builder', 'off' );

		wp_safe_redirect( $url );
	}
		
	
	public static function compatibilities() {
		
		if ( class_exists( 'WooCommerce' ) ) {
			
			$classes = get_body_class();
			
			if ( !in_array( 'woocommerce', $classes ) 
				&& !in_array( 'woocommerce-page', $classes ) 
				&& function_exists( 'et_builder_has_woocommerce_module' ) ) {
				
				$dmms = getAllDiviOverlays( false );
				
				if ( is_array( $dmms ) && count( $dmms ) > 0 ) {
					
					foreach( $dmms as $dmm_id ) {
					
						$dmm_id = (int) $dmm_id;
						
						$post = get_post( $dmm_id );
						
						$has_wc_module = et_builder_has_woocommerce_module( $post->post_content );
						
						if ( $has_wc_module === true ) {
							
							add_filter( 'body_class', function( $classes ) {
								
								$classes[] = 'woocommerce';
								$classes[] = 'woocommerce-page';
								
								return $classes;
							} );
							
							self::load_woocommerce_scripts();
							
							return;
						}
					}
				}
			}
		}
		
		// Support Slider Revolution by ThemePunch
		// Reset global vars to prevent any conflicts
		global $rs_material_icons_css, $rs_material_icons_css_parsed;
		
		$rs_material_icons_css = false;
		$rs_material_icons_css_parsed = false;
		
		
		// Support Gravity Forms Styles Pro
		// Restore dequeue Gravity Forms styles
		wp_enqueue_style( 'gforms_css' );
		wp_enqueue_style( 'gforms_reset_css' );
		wp_enqueue_style( 'gforms_formsmain_css' );
		wp_enqueue_style( 'gforms_ready_class_css' );
		wp_enqueue_style( 'gforms_browsers_css' );
		
		
		// Support Caldera Forms
		if ( class_exists( 'Caldera_Forms_Render_Assets' ) ) {
			
			Caldera_Forms_Render_Assets::register();
			
			wp_enqueue_script( 'cf-baldrick' );
			wp_enqueue_script( 'cf-ajax' );
		}
		
		add_filter( 'et_pb_set_style_selector', array( 'DiviOverlays', 'et_pb_set_style_selector' ), 10, 2 );
	}
	
	public static function et_pb_set_style_selector( $selector, $function_name ) {
	
	// Extra theme support
	if ( function_exists( 'extra_layout_used' ) ) {
	
		// List of module slugs that need to be prefixed
		$prefixed_modules = apply_filters( 'extra_layout_prefixed_selectors', array(
			'et_pb_section',
			'et_pb_row',
			'et_pb_row_inner',
			'et_pb_column',
		));
						
		// Prefixing selectors in Extra layout
		if ( extra_layout_used() || ( is_et_pb_preview() && isset( $_GET['is_extra_layout'] ) ) && in_array( $function_name, $prefixed_modules ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'default' === ET_Builder_Element::get_theme_builder_layout_type() ) {
				
				$extra_extra_db = '.et_extra_layout .et_pb_extra_column_main .et-db ';
				$extra_extra_without_db = '.et_extra_layout '; 
				
				if ( $extra_extra_db === substr( $selector, 0, 49 ) ) {
					
					$selector = str_replace( $extra_extra_db, $extra_extra_without_db, $selector );
				}
				
				$extra_extra_bodydb = '.et_extra_layout .et_pb_extra_column_main body.et-db ';
				$extra_extra_without_bodydb = '.et_extra_layout ';
				
				if ( $extra_extra_bodydb === substr( $selector, 0, 53 ) ) {
					
					$selector = str_replace( $extra_extra_bodydb, $extra_extra_without_bodydb, $selector );
				}
				
				$extra_extra_columnmain = '.et_extra_layout .et_pb_extra_column_main ';
				$extra_extra_without_columnmain = '.et_extra_layout '; 
				
				if ( $extra_extra_columnmain === substr( $selector, 0, 42 ) ) {
					
					$selector = str_replace( $extra_extra_columnmain, $extra_extra_without_columnmain, $selector );
				}
				
				$extra_extra_bodycolumnmain = 'body.et_extra_layout .et_pb_extra_column_main ';
				$extra_extra_without_bodycolumnmain = '.et_extra_layout ';
				
				if ( $extra_extra_bodycolumnmain === substr( $selector, 0, 46 ) ) {
					
					$selector = str_replace( $extra_extra_bodycolumnmain, $extra_extra_without_bodycolumnmain, $selector );
				}
			}
		}
	}
	
	return $selector;
	}
	
	protected static function load_woocommerce_scripts() {
		
		if ( ! class_exists( 'WC_Frontend_Scripts' ) && function_exists( 'et_core_is_fb_enabled' ) && ! et_core_is_fb_enabled() ) {
			return;
		}
		
		// Simply enqueue the scripts; All of them have been registered
		if ( 'yes' === get_option( 'woocommerce_enable_ajax_add_to_cart' ) ) {
			wp_enqueue_script( 'wc-add-to-cart' );
		}
		
		if ( current_theme_supports( 'wc-product-gallery-zoom' ) ) {
			wp_enqueue_script( 'zoom' );
		}
		if ( current_theme_supports( 'wc-product-gallery-slider' ) ) {
			wp_enqueue_script( 'flexslider' );
		}
		if ( current_theme_supports( 'wc-product-gallery-lightbox' ) ) {
			wp_enqueue_script( 'photoswipe-ui-default' );
			wp_enqueue_style( 'photoswipe-default-skin' );
			
			add_action( 'wp_footer', 'woocommerce_photoswipe' );
		}
		wp_enqueue_script( 'wc-single-product' );
		
		if ( 'geolocation_ajax' === get_option( 'woocommerce_default_customer_address' ) ) {
			$ua = strtolower( wc_get_user_agent() ); // Exclude common bots from geolocation by user agent.
			
			if ( ! strstr( $ua, 'bot' ) && ! strstr( $ua, 'spider' ) && ! strstr( $ua, 'crawl' ) ) {
				wp_enqueue_script( 'wc-geolocation' );
			}
		}
		
		wp_enqueue_script( 'woocommerce' );
		wp_enqueue_script( 'wc-cart-fragments' );
		
		// Enqueue style
		$wc_styles = WC_Frontend_Scripts::get_styles();
		
		foreach ( $wc_styles as $style_handle => $wc_style ) {
			if ( ! isset( $wc_style['has_rtl'] ) ) {
				$wc_style['has_rtl'] = false;
			}
			
			wp_enqueue_style( $style_handle, $wc_style['src'], $wc_style['deps'], $wc_style['version'], $wc_style['media'], $wc_style['has_rtl'] );
		}
	}
	
	
	public static function is_license_page() {
		
		if ( isset( $_SERVER['REQUEST_URI'] ) ) {
			
			$referer = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
			
			$license_page = strpos( $referer, 'page=dovs-settings' );
			
			return $license_page;
		}
		
		return false;
	}
	
	
	public static function register_cpt() {
		
		$labels = array(
			'name' => _x( 'Divi Overlays', 'DiviOverlays' ),
			'singular_name' => _x( 'Divi Overlays', 'DiviOverlays' ),
			'add_new' => _x( 'Add New', 'DiviOverlays' ),
			'add_new_item' => _x( 'Add New Divi Overlays', 'DiviOverlays' ),
			'edit_item' => _x( 'Edit Divi Overlays', 'DiviOverlays' ),
			'new_item' => _x( 'New Divi Overlays', 'DiviOverlays' ),
			'view_item' => _x( 'View Divi Overlays', 'DiviOverlays' ),
			'search_items' => _x( 'Search Divi Overlays', 'DiviOverlays' ),
			'not_found' => _x( 'No Divi Overlays found', 'DiviOverlays' ),
			'not_found_in_trash' => _x( 'No overlays found in Trash', 'DiviOverlays' ),
			'parent_item_colon' => _x( 'Parent Divi Overlays:', 'DiviOverlays' ),
			'menu_name' => _x( 'Divi Overlays', 'DiviOverlays' ),
		);
		
		$args = array(
			'labels' => $labels,
			'hierarchical' => true,
			'supports' => array( 'title', 'editor', 'author', 'revisions' ),
			'public' => true,
			'publicly_queryable' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'menu_icon' => 'dashicons-smartphone',
			'menu_position' => 5,
			'show_in_nav_menus' => true,
			'exclude_from_search' => true,
			'has_archive' => true,
			'query_var' => true,
			'can_export' => true,
			'rewrite' => array(
				'slug' => self::$post_type,
				'with_front' => false,
				'pages' => true,
				'feeds' => true,
				'ep_mask' => EP_PERMALINK,
			),
			'capability_type' => 'post'
		);
		
		$custom_post_type = register_post_type( self::$post_type, $args );
	}
	
	
	public static function enable_divicpt_option() {
		
		if ( !function_exists('et_get_option') ) {

			return;
		}
		
		$divi_post_types = et_get_option( 'et_pb_post_type_integration', array() );
		
		if ( !isset( $divi_post_types[ DOV_CUSTOM_POST_TYPE ] )
			|| ( isset( $divi_post_types[ DOV_CUSTOM_POST_TYPE ] ) && $divi_post_types[ DOV_CUSTOM_POST_TYPE ] == 'off' ) ) {
			
			$divi_post_types[ DOV_CUSTOM_POST_TYPE ] = 'on';
			
			et_update_option( 'et_pb_post_type_integration', $divi_post_types, false, '', '' );
		}
	}
	
	
	public static function divi_builder_always_on( $result, $post ) {
		
		if ( is_a( $post, 'WP_Post' ) && $post->ID && self::$post_type === $post->post_type ) {
			
			update_post_meta( $post->ID, '_et_pb_use_builder', 'on' );
		}
		
		return $result;
	}
	
	
	public static function is_divi_builder_enabled() {
		
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['et_fb'] ) ) {
			
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$divi_builder_enabled = sanitize_text_field( wp_unslash( $_GET['et_fb'] ) );
			
			// is divi theme builder ?
			if ( $divi_builder_enabled === '1' ) {
				
				return TRUE;
			}
		}
		
		return FALSE;
	}
	
	public static function divi_display_options() {
		
		// Strip 'validate' key from settings as it is used server-side only.
		$default_settings = et_theme_builder_get_template_settings_options();
		foreach ( $default_settings as $group_key => $group ) {
			foreach ( $group['settings'] as $setting_key => $setting ) {
				unset( $default_settings[ $group_key ]['settings'][ $setting_key ]['validate'] );
			}
		}
		
		$groups = array( 
				'displayLocations' => $default_settings,
		);
		
		return $groups;
	}
	
	public static function is_builder_editor() {
		
		if ( function_exists( 'et_fb_enqueue_bundle' ) ) {
			
			$is_builder_editor = false;

			if ( isset( $_GET['et_fb'] ) && current_user_can( 'edit_posts' ) ) {// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				
				$is_builder_editor = et_pb_is_allowed( 'use_visual_builder' );
			}
			
			return $is_builder_editor;
		}
	}
	
	public static function frontBuilderAssets() {
		
		if ( get_post_type() === DOV_CUSTOM_POST_TYPE
			|| ( isset( $_GET['custom_page_id'] ) && get_post_type( (int) $_GET['custom_page_id'] ) == DOV_CUSTOM_POST_TYPE ) ) {// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		
			$version = DOV_VERSION;
			
			if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
				
				$version .= '-' . time();
			}
			
			// Divi 5
			if ( function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled() ) {
				
				wp_register_style( 'divi-overlays-fb-css', DOV_PLUGIN_URL . 'assets/css/admin/admin-fb-divi5.css', array(), $version, 'all' );
			}
			else {
				
				wp_register_style( 'divi-overlays-fb-css', DOV_PLUGIN_URL . 'assets/css/admin/admin-fb.css', array(), $version, 'all' );
			}
			
			wp_enqueue_style( 'divi-overlays-fb-css' );
		}
	}
	
	
	public static function is_new_divi_overlay( $request ) {
		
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
	
	public static function is_add_new_divi_overlays( $result, $post_id ) {
		
		if ( current_user_can( 'edit_posts' ) && self::is_new_divi_overlay( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			
			$result = true;
		}
		
		return $result;
	}
	
	
	public static function clear_shared_customfooterlayouts_divi5() {
		
		delete_option( 'shared_customfooterlayouts_divi5' );
	}
	
	public static function super_clear_cache() {
		
		self::do_remove_static_resources();
		
		if ( function_exists( 'et_theme_builder_clear_wp_cache' ) ) {
			
			et_theme_builder_clear_wp_cache( 'all' );
		}
		
		if ( class_exists( 'ET_Core_Cache_File' ) ) {
			
			// Always reset the cached templates on last request after data stored into database.
			ET_Core_Cache_File::set( 'et_theme_builder_templates', array() );
		}
		
		if ( class_exists( 'ET_Core_Cache_File' ) ) {
			
			// Remove static resources on save. It's necessary because how we are generating the dynamic assets for the TB.
			ET_Core_PageResource::remove_static_resources( 'all', 'all', false, 'dynamic' );
		}
		
		self::clear_shared_customfooterlayouts_divi5();
	}
	
	/**
	 * Remove static resources action.
	 *
	 * @param string $post_id id of post.
	 * @param string $owner owner of file.
	 * @param bool   $force remove all resources.
	 * @param string $slug file slug.
	 */
	public static function do_remove_static_resources() {

		$_post_id = '*';
		$_owner   = '*';
		$_slug    = '*';

		$cache_dir = self::$data_utils->normalize_path( ET_Core_PageResource::get_cache_directory() );

		$files = array_merge(
			// Remove any CSS files missing a parent folder.
			(array) glob( "{$cache_dir}/et-{$_owner}-*" ),
			// Remove CSS files for individual posts or all posts if $post_id set to 'all'.
			(array) glob( "{$cache_dir}/{$_post_id}/et-{$_owner}-{$_slug}*" ),
			// Remove CSS files that contain theme builder template CSS.
			// Multiple directories need to be searched through since * doesn't match / in the glob pattern.
			(array) glob( "{$cache_dir}/*/et-{$_owner}-{$_slug}-*tb-{$_post_id}*" ),
			(array) glob( "{$cache_dir}/*/*/et-{$_owner}-{$_slug}-*tb-{$_post_id}*" ),
			(array) glob( "{$cache_dir}/*/*/*/et-{$_owner}-{$_slug}-*tb-{$_post_id}*" ),
			(array) glob( "{$cache_dir}/*/et-{$_owner}-{$_slug}-*tb-for-{$_post_id}*" ),
			(array) glob( "{$cache_dir}/*/*/et-{$_owner}-{$_slug}-*tb-for-{$_post_id}*" ),
			(array) glob( "{$cache_dir}/*/*/*/et-{$_owner}-{$_slug}-*tb-for-{$_post_id}*" ),
			// Remove Dynamic CSS files for categories, tags, authors, archives, homepage post feed and search results.
			(array) glob( "{$cache_dir}/taxonomy/*/*/et-{$_owner}-dynamic*" ),
			(array) glob( "{$cache_dir}/author/*/et-{$_owner}-dynamic*" ),
			(array) glob( "{$cache_dir}/archive/et-{$_owner}-dynamic*" ),
			(array) glob( "{$cache_dir}/search/et-{$_owner}-dynamic*" ),
			(array) glob( "{$cache_dir}/notfound/et-{$_owner}-dynamic*" ),
			(array) glob( "{$cache_dir}/home/et-{$_owner}-dynamic*" ),
			// WP Templates and Template Parts.
			(array) glob( "{$cache_dir}/*/et-{$_owner}-{$_slug}-*wpe-{$_post_id}*" ),
			(array) glob( "{$cache_dir}/*/*/et-{$_owner}-{$_slug}-*wpe-{$_post_id}*" ),
			(array) glob( "{$cache_dir}/*/*/*/et-{$_owner}-{$_slug}-*wpe-{$_post_id}*" )
		);

		self::_remove_files_in_directory( $files, $cache_dir );

		// Remove empty directories.
		self::$data_utils->remove_empty_directories( $cache_dir );

		// Clear cache managed by 3rd-party cache plugins.
		$post_id = ! empty( $post_id ) && absint( $post_id ) > 0 ? $post_id : '';

		et_core_clear_wp_cache( $post_id );

		// Purge the module features cache.
		if ( class_exists( 'ET_Builder_Module_Features' ) ) {
			if ( ! empty( $post_id ) ) {
				ET_Builder_Module_Features::purge_cache( $post_id );
			} else {
				ET_Builder_Module_Features::purge_cache();
			}
		}

		// Purge the google fonts cache.
		if ( empty( $post_id ) && class_exists( 'ET_Builder_Google_Fonts_Feature' ) ) {
			ET_Builder_Google_Fonts_Feature::purge_cache();
		}

		// Purge the dynamic assets cache.
		if ( empty( $post_id ) && class_exists( 'ET_Builder_Dynamic_Assets_Feature' ) ) {
			ET_Builder_Dynamic_Assets_Feature::purge_cache();
		}

		$post_meta_caches = array(
			'et_enqueued_post_fonts',
			'_et_dynamic_cached_shortcodes',
			'_et_dynamic_cached_attributes',
			'_et_builder_module_features_cache',
		);

		// Clear post meta caches.
		foreach ( $post_meta_caches as $post_meta_cache ) {
			if ( ! empty( $post_id ) ) {
				delete_post_meta( $post_id, $post_meta_cache );
			} else {
				delete_post_meta_by_key( $post_meta_cache );
			}
		}

		// Set our DONOTCACHEPAGE file for the next request.
		self::$data_utils->ensure_directory_exists( $cache_dir );
		self::$wpfs->put_contents( $cache_dir . '/DONOTCACHEPAGE', '' );
	}
	
	/**
	 * Removes a list of files from the designated directory.
	 *
	 * @param array[] $files     List of patterns to match.
	 * @param string  $cache_dir Cache directory.
	 */
	protected static function _remove_files_in_directory( $files, $cache_dir ) {
		foreach ( $files as $file ) {
			$file = self::$data_utils->normalize_path( $file );

			if ( ! et_()->starts_with( $file, $cache_dir ) ) {
				// File is not located inside cache directory so skip it.
				continue;
			}

			if ( is_file( $file ) ) {
				self::$wpfs->delete( $file );
			}
		}
	}
	
	
	/**
	 * Filter the post type blacklist if the post type is not supported.
	 *
	 * @since 3.10
	 *
	 * @param string[] $post_types
	 *
	 * @return string[]
	 */
	public static function filter_post_type_blacklist( $post_types ) {
		
		$post_types[] = self::$post_type;

		return $post_types;
	}

	/**
	 * Filter the supported post type whitelist if the post type is supported.
	 *
	 * @since 3.10
	 *
	 * @param string[] $post_types
	 *
	 * @return string[]
	 */
	public static function filter_third_party_post_types( $post_types ) {
		
		$post_types[] = self::$post_type;

		return $post_types;
	}

	/**
	 * Filter the enabled post type list if the post type has been enabled but the content
	 * filter has been changed back to the unsupported one.
	 *
	 * @since 3.10
	 *
	 * @param string[] $post_types
	 *
	 * @return string[]
	 */
	public static function filter_builder_post_types( $post_types ) {
		
		$post_types[] = self::$post_type;
		
		return $post_types;
	}

	/**
	 * Disable the FB for a given post if the builder was enabled but the
	 * content filter was switched after that.
	 *
	 * @since 3.10
	 *
	 * @param boolean $enabled
	 * @param integer $post_id
	 *
	 * @return boolean
	 */
	public static function filter_fb_enabled_for_post( $enabled, $post_id ) {
		
		$enabled = true;

		return $enabled;
	}
		
	public static function single_template( $template ) {
		
		if ( is_singular( DOV_CUSTOM_POST_TYPE ) && !et_fb_is_enabled() ) {
			
			if ( 
				! ( isset( $_GET['action'] ) && $_GET['action'] === 'divioverlays_getcontent' ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				&&
				! ( isset( $_GET['divioverlays_id'] ) && is_int( (int) $_GET['divioverlays_id'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			
			$post_id   = get_the_ID();
			$post_type = get_post_type_object( DOV_CUSTOM_POST_TYPE );
			
			$current_user_can = current_user_can( $post_type->cap->edit_post, $post_id );
			
			if ( ! $current_user_can ) {
				
				wp_safe_redirect( site_url( '/' ) );
				exit;
			}
			
			}
			
			$classes = get_body_class();
			
			if ( !in_array( DOV_CUSTOM_POST_TYPE . '-singletemplate', $classes ) ) {
				
				add_filter( 'body_class', function( $classes ) {
					
					$classes[] = DOV_CUSTOM_POST_TYPE . '-singletemplate';
					
					return $classes;
				} );
			}

			$template = DOV_PLUGIN_DIR . '/templates/single.php';
		}

		return $template;
	}
	
	
	public static function template_include( $template ) {
		
		if ( 
			! empty( $_GET['et_fb'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			&& ! empty( $_GET['et_bfb'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			&& et_fb_is_enabled() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			
			if ( get_post_type() === DOV_CUSTOM_POST_TYPE
				|| ( isset( $_GET['custom_page_id'] ) && get_post_type( (int) $_GET['custom_page_id'] ) == DOV_CUSTOM_POST_TYPE ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					
				$classes = get_body_class();
			
				if ( !in_array( DOV_CUSTOM_POST_TYPE . '-singletemplate', $classes ) ) {
					
					add_filter( 'body_class', function( $classes ) {
						
						$classes[] = DOV_CUSTOM_POST_TYPE . '-singletemplate';
						
						return $classes;
					} );
				}
			}
		}
		
		return $template;
	}
	
	
	public static function et_pb_is_pagebuilder_used( $page_id = 0 ) {

		return (
			'on' === get_post_meta( $page_id, '_et_pb_use_builder', true ) ||
			// Divi layout post type always use the builder.
			'et_pb_layout' === get_post_type( $page_id ) ||
			// Extra Category post type always use the builder.
			'layout' === get_post_type( $page_id )
		);
	}
	
	
	/**
	 * Log debugging information to the error log.
	 *
	 * @param string $e The Exception object
	 */
	public static function log( $e = FALSE ) {
		
		$data_log = $e;
		
		if ( is_object( $e ) ) {
			
			$data_log = sprintf( "Exception: \n %s \n", $e->getMessage() . "\r\n\r\n" . $e->getFile() . "\r\n" . 'Line:' . $e->getLine() );
		}
		
		if ( apply_filters( 'divioverlays_log', defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) ) {
			
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			$log = print_r( compact( 'data_log' ), true );
			
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( $log );
		}
	}
}
	