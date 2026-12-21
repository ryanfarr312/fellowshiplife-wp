<?php
/**
 * Plugin Name: Staging safety (FellowshipLIFE)
 * Description: On any address other than the live domain, stops all outgoing WordPress email (or sends it all to one test address) and keeps the site out of search engines. Switches itself off automatically on fellowshiplifeinc.org.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fl_live_domain = 'fellowshiplifeinc.org';

if ( defined( 'DOMAIN_CURRENT_SITE' ) && ( DOMAIN_CURRENT_SITE === $fl_live_domain || substr( DOMAIN_CURRENT_SITE, -10 ) === '.localhost' ) ) {
	return; // Live site, or the local Docker copy (Mailpit already catches its email): do nothing.
}

// 1. No email leaves staging, unless wp-config.php sets FL_STAGING_EMAIL_TO and the Postmark token.
//    Then every email goes to that one address only, whoever it was meant for.
function fl_staging_test_address() {
	$ready = function_exists( 'fl_postmark_ready' ) && fl_postmark_ready();
	return ( $ready && defined( 'FL_STAGING_EMAIL_TO' ) && is_email( FL_STAGING_EMAIL_TO ) ) ? FL_STAGING_EMAIL_TO : '';
}

add_filter(
	'pre_wp_mail',
	function ( $null, $atts ) {
		if ( fl_staging_test_address() ) {
			return $null; // Redirected below.
		}
		$to = is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : $atts['to'];
		error_log( '[staging-safety] Email blocked. To: ' . $to . ' | Subject: ' . $atts['subject'] );
		return true;
	},
	1,
	2
);

// Runs last, after every To, Cc and Bcc has been set, so none of them can slip through.
add_action(
	'phpmailer_init',
	function ( $mailer ) {
		$intended = array_map(
			function ( $address ) {
				return $address[0];
			},
			array_merge( $mailer->getToAddresses(), $mailer->getCcAddresses(), $mailer->getBccAddresses() )
		);
		$mailer->clearAllRecipients();
		if ( fl_staging_test_address() ) {
			$mailer->addAddress( fl_staging_test_address() );
		}
		$mailer->Subject = '[STAGING, meant for ' . implode( ', ', $intended ) . '] ' . $mailer->Subject;
	},
	PHP_INT_MAX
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
		'title' => fl_staging_test_address() ? 'STAGING: emails go to the test address only, hidden from Google' : 'STAGING: emails blocked, hidden from Google',
	) );
}, 1 );
