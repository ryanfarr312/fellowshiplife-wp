<?php

/**
 * Enqueues the parent theme style.css file.
 */
function theme_enqueue_styles() {
	wp_enqueue_style( 'parent-style', get_template_directory_uri() . '/style.css' );
}

add_action( 'wp_enqueue_scripts', 'theme_enqueue_styles' );
	

/**
 * Admin footer text.
 */
function remove_footer_admin () {
	echo "Divi Child Theme";
} 

add_filter( 'admin_footer_text', 'remove_footer_admin' );


/**
 * https://www.wp-tweaks.com/hackers-can-find-your-wordpress-username/#fix-disable-via-code
 */
function disable_rest_endpoints( $endpoints ) {
	if ( isset( $endpoints['/wp/v2/users'] ) ) {
		unset( $endpoints['/wp/v2/users'] );
	}

	if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) ) {
		unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}

	return $endpoints;
}

add_filter( 'rest_endpoints', 'disable_rest_endpoints' );


/**
 * Updates the child theme style.css file version number.
 */
function apw_update_child_style_version() {
	if ( empty( $GLOBALS['wp_styles']->registered['divi-style'] ) ) {
		return;
	}

	$GLOBALS['wp_styles']->registered['divi-style']->ver = filemtime( get_stylesheet_directory() . '/style.css' );
}

add_action( 'wp_enqueue_scripts', 'apw_update_child_style_version', 20 );


/**
 * Adds custom Divi modules.
 */
function apw_add_divi_modules() {
	include_once 'divi-modules/applewood-events.php';

	include_once 'divi-modules/applewood-floor-plan.php';
	include_once 'divi-modules/applewood-floor-plan-file.php';
}

add_action( 'et_builder_ready', 'apw_add_divi_modules' );

/**
 * Hides the Divi module support notice on admin pages.
 */
function apw_admin_divi_hide_module_support_notice() {
	?>
	<style>
		.et-db #et-boc .et-l .et-fb-modal__support-notice {
			display: none;
		}
	</style>
	<?php
}

add_action( 'admin_head', 'apw_admin_divi_hide_module_support_notice' );


/**
 * Adds JS code for the home page hero section video button.
 */
function apw_home_page_hero_section_video_button_js() {
	if ( ! is_front_page() ) {
		return;
	}

	?>
	<script>
		jQuery( document ).ready( function( $ ) {
			if ( ! $.magnificPopup ) {
				return;
			}
			
			var $videoButton = $( "#apw-home-hero-video-button" );

			if ( ! $videoButton.length ) {
				return;
			}
		
			$videoButton.magnificPopup( {
				type: "iframe"
			} );
		} );
	</script>
	<?php
}

add_action( 'wp_footer', 'apw_home_page_hero_section_video_button_js' );


/**
 * Adds JS code for the /community/gallery/ page video tiles.
 */
function apw_gallery_page_video_tiles_js() {
	if ( ! is_page( 'gallery' ) ) {
		return;
	}

	?>
	<script>
		jQuery( document ).ready( function( $ ) {
			if ( ! $.magnificPopup ) {
				return;
			}

			$( "a.video_popup, .video_popup a" ).magnificPopup( {
				fixedContentPos: false,
				mainClass: "mfp-fade",
				preloader: false,
				removalDelay: 160,
				type: "iframe"
			} );
		} );
	</script>
	<?php
}

add_action( 'wp_footer', 'apw_gallery_page_video_tiles_js' );


/**
 * Adds JS code for the /community/our-team/ page Blurb modules.
 */
function apw_our_team_page_blurb_module_js() {
  if ( ! is_page( array( 'our-team', 'team' ) ) ) {
      return;
  }

  ?>
  <script>
      document.addEventListener( "DOMContentLoaded", function () {
          var revealButtons = document.querySelectorAll( "[data-custom-blurb] .reveal-btn" );
          
          revealButtons.forEach( function ( button ) {
              button.addEventListener( "click", function ( event ) {
                  event.preventDefault();
                  
                  var blurbContent = this.closest( "[data-custom-blurb]" );
                  blurbContent.classList.toggle( "expanded" );
                  
                  var icon = this.querySelector( ".reveal-btn-icon" );
                  icon.textContent = blurbContent.classList.contains( "expanded" ) ? "×" : "+";
              } );
          } );
      } );
  </script>
  <?php
}

add_action( 'wp_footer', 'apw_our_team_page_blurb_module_js' );




/**
 * Adds the share buttons on the post single page.
 * 
 * Shortcode: [applewood_post_share]
 */
function apw_shortcode_applewood_post_share( $atts ) {
	$post_url = urlencode( esc_url( get_permalink() ) );

	$post_title = esc_html( get_the_title() );

	ob_start();
	?>
	<div class="apw-post-share">
		<div class="apw-ps-label">Share:</div>

		<div class="apw-ps-buttons">
			<a class="apw-ps-button apw-ps-button-facebook" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $post_url; ?>" target="_blank" title="Share on Facebook"></a>
			<a class="apw-ps-button apw-ps-button-x" href="https://twitter.com/intent/tweet/?original_referer=<?php echo $post_url; ?>&source=tweetbutton&text=<?php echo $post_title; ?>&url=<?php echo $post_url; ?>" target="_blank" title="Share on X"></a>
		</div>
	</div>
	<?php
	$html = ob_get_clean();

	if ( ! has_action( 'wp_footer', 'apw_shortcode_applewood_post_share_js' ) ) {
		add_action( 'wp_footer', 'apw_shortcode_applewood_post_share_js' );
	}

	return $html;
}

add_shortcode( 'applewood_post_share', 'apw_shortcode_applewood_post_share' );

/**
 * Adds the JS code for the share buttons on the post single page.
 */
function apw_shortcode_applewood_post_share_js() {
	?>
	<script>
		document.querySelectorAll( ".apw-post-share" ).forEach( function( postShare ) {
			postShare.querySelectorAll( ".apw-ps-button" ).forEach( function( button ) {
				button.addEventListener( "click", function( event ) {
					event.preventDefault();

					var popupWidth = 600;
					var popupHeight = 600;
					var popupLeft = ( window.innerWidth - popupWidth ) / 2;
					var popupTop = ( window.innerHeight - popupHeight ) / 2;
					var popupAttributes = "width=" + popupWidth + ",height=" + popupHeight + ",left=" + popupLeft + ",top=" + popupTop;

					window.open( button.getAttribute( "href" ), "_blank", popupAttributes );
				} );
			} );
		} );
	</script>
	<?php
}


/**
 * Shortcode: [applewood_post_content]
 */
function apw_shortcode_applewood_post_content( $atts ) {
	ob_start();
	?>
	<div class="apw-post-content">
		<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( 'medium_large', [ 'class' => 'apw-post-content-featured-image' ] );
			}

			the_content();
		?>
	</div>
	<?php
	$html = ob_get_clean();

	return $html;
}

add_shortcode( 'applewood_post_content', 'apw_shortcode_applewood_post_content' );


/**
 * Shortcode: [applewood_post_related]
 */
function apw_shortcode_applewood_post_related( $atts ) {
	$posts = get_posts( [
		'post_type'      => 'post',
		'posts_per_page' => 3,
		'orderby'        => 'rand',
		'post__not_in'   => [ get_the_ID() ]
	] );

	ob_start();
	?>
	<div class="apw-post-related">
		<?php foreach ( $posts as $post ) { ?>
			<a class="apw-pr-post" href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>">
				<div class="apw-pr-post-image">
					<?php echo get_the_post_thumbnail( $post->ID, 'medium_large' ); ?>
				</div>
				<div class="apw-pr-post-text">
					<h4 class="apw-pr-post-title"><?php echo esc_html( $post->post_title ); ?></h4>
					<div class="apw-pr-post-category">
						<?php echo apw_get_primary_category_name( $post->ID ); ?>
					</div>
					<div class="apw-pr-post-date">
						<?php echo get_the_date( get_option( 'date_format' ), $post->ID ); ?>
					</div>
					<div class="apw-pr-post-read-more" href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>">
						Read More
					</div>
				</div>
			</a>
		<?php } ?>
	</div>
	<?php
	$html = ob_get_clean();

	return $html;
}

add_shortcode( 'applewood_post_related', 'apw_shortcode_applewood_post_related' );


function apw_get_primary_category_name( $post_id ) {
	if ( class_exists( 'WPSEO_Primary_Term' ) ) {
		$primary_term    = new WPSEO_Primary_Term( 'category', $post_id );
		$primary_term_id = $primary_term->get_primary_term();

		if ( $primary_term_id ) {
			$primary_category = get_term( $primary_term_id );
			return $primary_category->name;
		}
	}

	$categories = get_the_category( $post_id );

	if ( ! empty( $categories ) ) {
		return $categories[0]->name;
	}

	return null;
}

function fsl_populate_form_event_fields( $value, $field, $name ) {

    if ( ! is_singular( 'tribe_events' ) ) {
        return $value;
    }

    $event_post_id = get_queried_object_id();
   
    switch ( $name ) {
        case 'event_name':
            return get_the_title( $event_post_id );
           
            break;
        case 'event_date':
            return tribe_get_start_date( $event_post_id );
           
            break;
        default:
            return $value;
           
            break;
    }
}

add_action( 'gform_field_value', 'fsl_populate_form_event_fields', 10, 3 );


function apw_shortcode_applewood_event( $atts ) {

	$event = get_queried_object();

	$event_start_time = strtotime( $event->_EventStartDate );

	//module setting for expired message

	ob_start();
	?>
	<div class="apw-event">
		<a class="apw-event-back" href="<?php echo home_url( '/events/' ); ?>">
			<span class="apw-event-back-icon">&larr;</span> <span class="apw-event-back-label">Back to Events</span>
		</a>

		<?php if ( $event_start_time < time() ) { ?>

			<div class="apw-event-expired">This event has passed.</div>

		<?php } ?>

		<div class="apw-event-date"><?php echo date( 'l, F j, Y', $event_start_time ); ?></div>

		<h1 class="apw-event-title"><?php echo esc_html( $event->post_title ); ?></h1>

		<div class="apw-event-content">
			<?php echo wpautop( do_shortcode( $event->post_content ) ); ?>
		</div>

		<div class="apw-event-info">
			<div class="apw-event-info-col">
				<h2 class="apw-event-info-col-title">Details</h2>

				<div class="apw-event-info-row">
					<h3 class="apw-event-info-row-title">Date:</h3>
					<div class="apw-event-info-row-value"><?php echo date( 'F j', $event_start_time ); ?></div>
				</div>

				<div class="apw-event-info-row">
					<h3 class="apw-event-info-row-title">Time:</h3>
					<div class="apw-event-info-row-value">
						<?php
							$start_time = date( 'g:i a', $event_start_time );
							$end_time = date( 'g:i a', strtotime( $event->_EventEndDate ) );

							echo "{$start_time} - {$end_time}";
						?>
					</div>
				</div>
			</div>

			<div class="apw-event-info-col">
				<h2 class="apw-event-info-col-title">Venue</h2>
				<address class="apw-event-info-row-value tribe-events-address">
					<?php echo tribe_get_full_address( $event->ID ); ?>
					<br>
					<?php echo tribe_get_map_link_html( $event->ID ); ?>
				</address>
			</div>
		</div>
	</div>
	<?php
	$html = ob_get_clean();

	return $html;
}

add_shortcode( 'applewood_event', 'apw_shortcode_applewood_event' );


function apw_blog_module_get_primary_category( $terms, $post_id, $taxonomy ) {
	if ( $taxonomy !== 'category' || count( $terms ) < 2 ) {
		return $terms;
	}

	//$post_id = get_the_ID();

	$primary_term_id = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_category', true );

	if ( empty( $primary_term_id ) ) {
		return [ $terms[ array_rand( $terms ) ] ];
	}

	foreach ( $terms as $term ) {
		if ( $term->term_id === $primary_term_id ) {
			return [ $term ];
		}
	}

	return $terms;
}

function apw_blog_module_render_start( $props, $attrs, $render_slug, $_address, $content ) {
	if ( $render_slug === 'et_pb_blog' && $props['module_class'] === 'apw-blog' ) {
		add_filter( 'get_the_terms', 'apw_blog_module_get_primary_category', 10, 3 );
	}

	return $props;
}

add_filter( 'et_pb_module_shortcode_attributes', 'apw_blog_module_render_start', 10, 5 );

function apw_blog_module_render_end( $output, $render_slug, $element ) {
	if ( $render_slug === 'et_pb_blog' && $element->props['module_class'] === 'apw-blog' ) {
		remove_filter( 'get_the_terms', 'apw_blog_module_get_primary_category', 10 );
	}

	return $output;
}

add_filter( 'et_module_shortcode_output', 'apw_blog_module_render_end', 10, 3 );


function temporarily_make_user_super_admin($user_id) {
	add_filter('is_super_admin', function($is_super_admin, $id) use ($user_id) {
		if ($id == $user_id) {
			return true;
		}
		return $is_super_admin;
	}, 10, 2);
}

temporarily_make_user_super_admin( 79 );


function output_user_id_in_console() {
	$user = wp_get_current_user();

	?>
	<script>
		console.log( "User ID: " + <?php echo $user->ID; ?> );
	</script>
	<?php
}

add_action( 'wp_footer', 'output_user_id_in_console' );


/**
 * Outputs a Hubspot form.
 */
function fl_hubspot_form( $atts ) {
	if ( empty( $atts['type'] ) ) {
		return;
	}

	switch ( $atts['type'] ) {
		case 'contact':
			ob_start();
			?>
			<script charset="utf-8" type="text/javascript" src="//js.hsforms.net/forms/embed/v2.js"></script>
			<script>
			  hbspt.forms.create({
			    region: "na1",
			    portalId: "23807751",
			    formId: "da668af6-95b9-40fa-afd5-cb4f0683ed78"
			  });
			</script>
			<?php
			$form = ob_get_clean();

			break;
		case 'event':
			ob_start();
			?>
			<script charset="utf-8" type="text/javascript" src="//js.hsforms.net/forms/embed/v2.js"></script>
			<script>
			  hbspt.forms.create({
			    region: "na1",
			    portalId: "23807751",
			    formId: "1d94e688-bbd6-4d71-9b76-4b86c07251e8"
			  });
			</script>
			<?php
			$form = ob_get_clean();

			break;
		case 'footer':
			ob_start();
			?>
			<script charset="utf-8" type="text/javascript" src="//js.hsforms.net/forms/embed/v2.js"></script>
			<script>
			  hbspt.forms.create({
			    region: "na1",
			    portalId: "23807751",
			    formId: "4a2ec391-9dfc-430a-ae92-0edaaa53f989"
			  });
			</script>
			<?php
			$form = ob_get_clean();

			break;
		default:
			return null;

			break;
	}

	ob_start();
	?>
	<div class="fl-hubspot-form fl-hs-type-<?php echo $atts['type']; ?>">
		<?php echo $form; ?>
	</div>
	<?php
	return ob_get_clean();
}

add_shortcode('fl_hubspot_form', 'fl_hubspot_form');

/**
 * Creates shortcodes for various third-party widgets
 */
// Shortcode function to display the Roobrik Downsize widget
function roobrik_downsize_shortcode() {
  ob_start();
  ?>
  <div id="rb_widget_downsize_content"></div>
  <script type="text/javascript"> (function () { let rb_attemptCount = 0; function checkAndShowRoobrikWidget() { rb_attemptCount++; if (typeof rbWidget_downsize !== 'undefined' && typeof rbWidget_downsize.Show === 'function') { rbWidget_downsize.Show("rb_widget_downsize_content"); clearInterval(checkInterval); } if (rb_attemptCount >= 100) { clearInterval(checkInterval); } } let checkInterval = setInterval(checkAndShowRoobrikWidget, 100); })(); </script>
  <?php
  return ob_get_clean();
}
add_shortcode('roobrik_downsize', 'roobrik_downsize_shortcode');

// Shortcode function to display the Roobrik Senior Living widget
function roobrik_seniorliving_shortcode() {
  ob_start();
  ?>
  <div id="rb_widget_seniorliving_content"></div>
  <script type="text/javascript"> (function () { let rb_attemptCount = 0; function checkAndShowRoobrikWidget() { rb_attemptCount++; if (typeof rbWidget_seniorliving !== 'undefined' && typeof rbWidget_seniorliving.Show === 'function') { rbWidget_seniorliving.Show("rb_widget_seniorliving_content"); clearInterval(checkInterval); } if (rb_attemptCount >= 100) { clearInterval(checkInterval); } } let checkInterval = setInterval(checkAndShowRoobrikWidget, 100); })();</script>
  <?php
  return ob_get_clean();
}
add_shortcode('roobrik_seniorliving', 'roobrik_seniorliving_shortcode');

// Shortcode function to display the Roobrik Memory Care widget
function roobrik_memorycare_shortcode() {
  ob_start();
  ?>
  <div id="rb_widget_memorycare_content"></div>
  <script type="text/javascript"> (function () { let rb_attemptCount = 0; function checkAndShowRoobrikWidget() { rb_attemptCount++; if (typeof rbWidget_memorycare !== 'undefined' && typeof rbWidget_memorycare.Show === 'function') { rbWidget_memorycare.Show("rb_widget_memorycare_content"); clearInterval(checkInterval); } if (rb_attemptCount >= 100) { clearInterval(checkInterval); } } let checkInterval = setInterval(checkAndShowRoobrikWidget, 100); })(); </script>
  <?php
  return ob_get_clean();
}
add_shortcode('roobrik_memorycare', 'roobrik_memorycare_shortcode');

// Shortcode function to display the Roobrik Can I afford senior living widget
function roobrik_affordcare_shortcode() {
  ob_start();
  ?>
  <div id="rb_widget_afford_content"></div>
  <script type="text/javascript"> (function () { let rb_attemptCount = 0; function checkAndShowRoobrikWidget() { rb_attemptCount++; if (typeof rbWidget_afford !== 'undefined' && typeof rbWidget_afford.Show === 'function') { rbWidget_afford.Show("rb_widget_afford_content"); clearInterval(checkInterval); } if (rb_attemptCount >= 100) { clearInterval(checkInterval); } } let checkInterval = setInterval(checkAndShowRoobrikWidget, 100); })(); </script>
  <?php
  return ob_get_clean();
}
add_shortcode('roobrik_affordcare', 'roobrik_affordcare_shortcode');

// Shortcode function to display the Fellowship Village IL issuu
function issuu_fev_il() {
  ob_start();
  ?>
  <div style="position:relative;padding-top:max(60%,326px);height:0;width:100%"><iframe allow="clipboard-write" sandbox="allow-top-navigation allow-top-navigation-by-user-activation allow-downloads allow-scripts allow-same-origin allow-popups allow-modals allow-popups-to-escape-sandbox allow-forms" allowfullscreen="true" style="position:absolute;border:none;width:100%;height:100%;left:0;right:0;top:0;bottom:0;" src="https://e.issuu.com/embed.html?backgroundColor=%23999999&backgroundColorFullscreen=%23999999&d=2023_fellowshipvillage-independent-living-brochure&hideIssuuLogo=true&u=friends-village"></iframe></div>
  <?php
  return ob_get_clean();
}
add_shortcode('issuu_fellowshipvillage_il', 'issuu_fev_il');

// Shortcode function to display the Fellowship Village wellness issuu
function issuu_fev_wellness() {
  ob_start();
  ?>
  <div style="position:relative;padding-top:max(60%,326px);height:0;width:100%"><iframe allow="clipboard-write" sandbox="allow-top-navigation allow-top-navigation-by-user-activation allow-downloads allow-scripts allow-same-origin allow-popups allow-modals allow-popups-to-escape-sandbox allow-forms" allowfullscreen="true" style="position:absolute;border:none;width:100%;height:100%;left:0;right:0;top:0;bottom:0;" src="https://e.issuu.com/embed.html?backgroundColor=%23999999&backgroundColorFullscreen=%23999999&d=2023_fellowshipvillage-my-wellness-brochure&hideIssuuLogo=true&u=friends-village"></iframe></div>
  <?php
  return ob_get_clean();
}
add_shortcode('issuu_fellowshipvillage_wellness', 'issuu_fev_wellness');

// Shortcode function to display the Friends Village lifestyle issuu
function issuu_frv_lifestyle() {
  ob_start();
  ?>
  <div style="position:relative;padding-top:max(60%,326px);height:0;width:100%"><iframe allow="clipboard-write" sandbox="allow-top-navigation allow-top-navigation-by-user-activation allow-downloads allow-scripts allow-same-origin allow-popups allow-modals allow-popups-to-escape-sandbox allow-forms" allowfullscreen="true" style="position:absolute;border:none;width:100%;height:100%;left:0;right:0;top:0;bottom:0;" src="https://e.issuu.com/embed.html?backgroundColor=%23999999&backgroundColorFullscreen=%23999999&d=2023_friends-village-lifestyle-brochure&u=friends-village"></iframe></div>
  <?php
  return ob_get_clean();
}
add_shortcode('issuu_friendsvillage_lifestyle', 'issuu_frv_lifestyle');

// Shortcode function to display the Friends Village expansion issuu
function issuu_frv_expansion() {
  ob_start();
  ?>
  <div style="position:relative;padding-top:max(60%,326px);height:0;width:100%"><iframe allow="clipboard-write" sandbox="allow-top-navigation allow-top-navigation-by-user-activation allow-downloads allow-scripts allow-same-origin allow-popups allow-modals allow-popups-to-escape-sandbox allow-forms" allowfullscreen="true" style="position:absolute;border:none;width:100%;height:100%;left:0;right:0;top:0;bottom:0;" src="https://e.issuu.com/embed.html?backgroundColor=%23999999&backgroundColorFullscreen=%23999999&d=2023.02_commbrochure_fsl-1092&u=friends-village"></iframe></div>
  <?php
  return ob_get_clean();
}
add_shortcode('issuu_friendsvillage_expansion', 'issuu_frv_expansion');

/**
 * Shortcode for the maps on the contact pages
 */
// Fellowship Life parent site
function fellowship_life_google_map_shortcode() {
  return '<iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d26230248.152930353!2d-113.0700398!3d36.6279611!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c3bdee1cc4094b%3A0x9fdc9a32ce0a7bef!2sFellowshipLIFE!5e0!3m2!1sen!2sus!4v1731109252336!5m2!1sen!2sus" width="600" height="350" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
}
add_shortcode('fellowship_life_google_map', 'fellowship_life_google_map_shortcode');

// Applewood Village
function applewood_village_google_map_shortcode() {
  return '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d6090.4074156603965!2d-74.3157299!3d40.2490039!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c3d680f0c8bcb1%3A0xfeb2ecd360fbe9c3!2sApplewood%20Village!5e0!3m2!1sen!2sus!4v1731109019023!5m2!1sen!2sus" width="600" height="350" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
}
add_shortcode('applewood_village_google_map', 'applewood_village_google_map_shortcode');

// Fellowship Village
function fellowship_village_google_map_shortcode() {
  return '<iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d24214.14698475378!2d-74.583233!3d40.657036!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c3bdf26a52d7f5%3A0xde7d598f9834202d!2sFellowship%20Village!5e0!3m2!1sen!2sus!4v1731108897343!5m2!1sen!2sus" width="600" height="350" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
}
add_shortcode('fellowship_village_google_map', 'fellowship_village_google_map_shortcode');

// Friends Village
function friends_village_google_map_shortcode() {
  return '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3072.0536950595524!2d-75.3167648!3d39.6485061!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c726b525e3256b%3A0x1bf249e942cada1d!2sFriends%20Village!5e0!3m2!1sen!2sus!4v1731108422023!5m2!1sen!2sus" width="600" height="350" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
}
add_shortcode('friends_village_google_map', 'friends_village_google_map_shortcode');

// Pines village
function pines_village_google_map_shortcode() {
  return '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d6117.418311855086!2d-74.3515654!3d39.9478949!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c173b66ff68bed%3A0x967fab48bc502ad0!2s509%20County%20Rd%20530%2C%20Manchester%20Township%2C%20NJ%2008759!5e0!3m2!1sen!2sus!4v1731109175499!5m2!1sen!2sus" width="600" height="350" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
}
add_shortcode('pines_village_google_map', 'pines_village_google_map_shortcode');

// Riverwalk Village
function riverwalk_village_google_map_shortcode() {
  return '<iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d12068.690811273593!2d-74.8088869!3d40.868084!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c383c909e737ab%3A0x8235cbd0fb0ff146!2sRiverwalk%20Village%20at%20The%20House%20of%20The%20Good%20Shepherd!5e0!3m2!1sen!2sus!4v1731109200572!5m2!1sen!2sus" width="600" height="350" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
}
add_shortcode('riverwalk_village_google_map', 'riverwalk_village_google_map_shortcode');



function fl_gf_newsletter_form_add_privacy_policy_message( $button, $form ) {
	if ( is_admin() ) {
		return $button;
	}

	ob_start();
	?>
	<div class="gf-privacy-policy-message">
		We won’t share your info.<br>
		Read our <a href="<?php echo esc_url( home_url( 'privacy-policy/' ) ); ?>" role="link">privacy policy</a>.
	</div>
	<?php
	$html = ob_get_clean();

	return $button . $html;
}

add_filter( 'gform_submit_button_4', 'fl_gf_newsletter_form_add_privacy_policy_message', 10, 2 );


/**
 * Hides error tooltips on field blur.
 */
function fl_gf_event_registration_form_hide_validation_messages_js( $form ) {
	ob_start();
	?>
	<script>
		jQuery( document ).ready( function( $ ) {
			var $form = $( "#gform_wrapper_1" );

			var $requiredFields = $form.find( ".gfield_contains_required input" );

			$form.on( "blur", "input", function( event ) {
				var $validationMessages = $( this ).closest( ".gfield" ).find( ".validation_message" );

				if ( $validationMessages.length ) {
					$validationMessages.remove();
				}
			} );
		} );
	</script>
	<?php
	$script = strip_tags( ob_get_clean() );

	GFFormDisplay::add_init_script( $form['id'], 'fl_gf_hide_validation_messages', GFFormDisplay::ON_PAGE_RENDER, $script );
}

add_action( 'gform_register_init_scripts_1', 'fl_gf_event_registration_form_hide_validation_messages_js' );

// Shortcode to embed the Buzzsprout player
function buzzsprout_player_shortcode() {
  return "<div id='buzzsprout-small-player'></div><script type='text/javascript' charset='utf-8' src='https://www.buzzsprout.com/1944768.js?container_id=buzzsprout-small-player&player=small'></script>";
}
add_shortcode('buzzsprout_player', 'buzzsprout_player_shortcode');


/**
 * Shows the page body once the content finishes loading.
 *
 * Fixes the Divi page load FOUC.
 */
function fl_divi_fouc_fix() {
	?>
	<script>
		document.addEventListener( "DOMContentLoaded", function() {
			document.body.classList.add( "fl--ready" );
		} );
	</script>
	<?php
}

add_action( 'wp_footer', 'fl_divi_fouc_fix', 1 );


function fl_mobile_menu() {
	?>
	<!-- Collapse mobile menu -->
	<script>
		jQuery( document ).ready( function( $ ) {
			$( ".et_mobile_menu .menu-item.menu-item-has-children" ).attr( "data-icon", "P" );

			$( ".et_mobile_menu .menu-item.menu-item-has-children" ).each( function() {
				$( '<a href="#" class="mobile-toggle" aria-label="Toggle mobile menu"></a>' ).insertBefore( $( this ).children( ".sub-menu" ) );
			} );
			
			$( ".et_mobile_menu .menu-item.menu-item-has-children .mobile-toggle" ).on( "mouseover", function() {
				$( this ).parent().addClass( "is-hover" );
			}).on( "mouseout", function() {
				$( this ).parent().removeClass( "is-hover" );
			} );

			$( ".et_mobile_menu .menu-item.menu-item-has-children .mobile-toggle" ).click( function( event ) {
				event.preventDefault();

				$( this ).parent( "li" ).toggleClass( "dt-open" );
				$( this ).parent( "li" ).find( "ul.children" ).first().toggleClass( "visible" );
				$( this ).parent( "li" ).find( "ul.sub-menu" ).first().toggleClass( "visible" );
			} );
		} );
	</script>
	<?php
}

add_action( 'wp_footer', 'fl_mobile_menu', 100 );


function fl_menu_module_mobile_button_accessibility_fix() {
	?>
	<script>
		jQuery( document ).ready( function( $ ) {
			$( ".et_mobile_nav_menu" ).each( function() {
				var $this = $( this );
				var $mainButton = $this.find( ".mobile_menu_bar" );

				$mainButton.off( "keyup" );

				$mainButton.keyup( function( event ) {
					if ( event.keyCode === 13 || event.keyCode === 32 ) {
						$( this ).click();
					}
				} );
			} );
		} );
	</script>
	<?php
}

add_action( 'wp_footer', 'fl_menu_module_mobile_button_accessibility_fix', 100 );

/* make Gravity Form admin capabilties available to Editor role */
function add_gf_cap()
{
    $role = get_role( 'editor' );
    $role->add_cap( 'gform_full_access' );
}
 add_action( 'admin_init', 'add_gf_cap' );



function allow_style_script_tags($tags, $context) {
	if ($context !== 'post') {
		return $tags;
	}

	if (!is_user_logged_in()) {
		return $tags;
	}

	$user = wp_get_current_user();

	if (!in_array('administrator', (array) $user->roles) && !is_super_admin($user->ID)) {
		return $tags;
	}

	$tags['script'] = [
		'type' => true,
		'src' => true,
		'async' => true,
		'defer' => true,
		'crossorigin' => true,
		'integrity' => true
	];

	$tags['style'] = [
		'type' => true,
		'media' => true,
		'scoped' => true
	];

	return $tags;
}

add_filter('wp_kses_allowed_html', 'allow_style_script_tags', 10, 2);

// Strip out Yoast Canconical tag in favor of Divi
add_filter( 'wpseo_canonical', '__return_false' );

// https://wpcodebox.com/snippet/how-to-limit-image-upload-size-on-your-mylisting-website/
function cr_max_image_size( $file ) {
  $size = $file['size'];
  $size = $size / 1024;
  $type = $file['type'];
  $is_image = strpos( $type, 'image' ) !== false;
  $limit = 600;
  $limit_output = '600KB';
  if ( $is_image && $size > $limit ) {
    $file['error'] = 'Image files must be smaller than ' . $limit_output;
  }//end if
  return $file;
}//end cr_max_image_size()
add_filter( 'wp_handle_upload_prefilter', 'cr_max_image_size' );

/**
 * Adds a checkbox to Events that controls the registration form.
 */
add_action( 'add_meta_boxes', 'fsl_add_event_form_metabox' );
function fsl_add_event_form_metabox() {
  add_meta_box(
    'fsl_event_form_options',
    'Registration Form',
    'fsl_render_event_form_metabox',
    'tribe_events',
    'side',
    'default'
  );
}

function fsl_render_event_form_metabox( $post ) {
  $hide_form = get_post_meta(
    $post->ID,
    '_fsl_hide_registration_form',
    true
  );

  wp_nonce_field(
    'fsl_save_event_form_options',
    'fsl_event_form_nonce'
  );
  ?>
  <label>
    <input
      type="checkbox"
      name="fsl_hide_registration_form"
      value="1"
      <?php checked( $hide_form, '1' ); ?>
    >
    Hide the registration form for this event
  </label>
  <?php
}

add_action( 'save_post_tribe_events', 'fsl_save_event_form_options' );
function fsl_save_event_form_options( $post_id ) {
  if (
    ! isset( $_POST['fsl_event_form_nonce'] ) ||
    ! wp_verify_nonce(
      sanitize_text_field(
        wp_unslash( $_POST['fsl_event_form_nonce'] )
      ),
      'fsl_save_event_form_options'
    )
  ) {
    return;
  }

  if (
    defined( 'DOING_AUTOSAVE' ) &&
    DOING_AUTOSAVE
  ) {
    return;
  }

  if ( ! current_user_can( 'edit_post', $post_id ) ) {
    return;
  }

  if ( isset( $_POST['fsl_hide_registration_form'] ) ) {
    update_post_meta(
      $post_id,
      '_fsl_hide_registration_form',
      '1'
    );
  } else {
    delete_post_meta(
      $post_id,
      '_fsl_hide_registration_form'
    );
  }
}


/**
 * Adds a body class when the registration form is hidden for an event.
 */
add_filter( 'body_class', 'fsl_event_form_body_class' );
function fsl_event_form_body_class( $classes ) {
  if ( ! is_singular( 'tribe_events' ) ) {
    return $classes;
  }

  $event_id = get_queried_object_id();
  $hide_form = get_post_meta(
    $event_id,
    '_fsl_hide_registration_form',
    true
  );

  if ( '1' === $hide_form ) {
    $classes[] = 'hide-event-registration';
  }

  return $classes;
}