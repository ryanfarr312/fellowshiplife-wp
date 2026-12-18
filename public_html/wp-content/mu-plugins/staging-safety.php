<?php
/**
 * Plugin Name: Staging safety (FellowshipLIFE)
 * Description: On any address other than the live domain, stops all outgoing WordPress email and keeps the site out of search engines. Switches itself off automatically on fellowshiplifeinc.org.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fl_live_domain = 'fellowshiplifeinc.org';

if ( defined( 'DOMAIN_CURRENT_SITE' ) && ( DOMAIN_CURRENT_SITE === $fl_live_domain || substr( DOMAIN_CURRENT_SITE, -10 ) === '.localhost' ) ) {
	return; // Live site, or the local Docker copy (Mailpit already catches its email): do nothing.
}

// 1. No email leaves staging. WordPress is told the message was sent, and a line is logged instead.
add_filter(
	'pre_wp_mail',
	function ( $null, $atts ) {
		$to = is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : $atts['to'];
		error_log( '[staging-safety] Email blocked. To: ' . $to . ' | Subject: ' . $atts['subject'] );
		return true;
	},
	1,
	2
);

// 2. Keep every site in the network out of search engines.
add_filter( 'pre_option_blog_public', function () {
	return '0';
} );
add_action( 'send_headers', function () {
	header( 'X-Robots-Tag: noindex, nofollow', true );
} );

// 3. Show a reminder bar to logged-in users.
add_action( 'admin_bar_menu', function ( $bar ) {
	$bar->add_node( array(
		'id'    => 'fl-staging',
		'title' => 'STAGING: emails blocked, hidden from Google',
	) );
}, 1 );
