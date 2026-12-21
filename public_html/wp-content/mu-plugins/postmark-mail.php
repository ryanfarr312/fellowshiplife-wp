<?php
/**
 * Plugin Name: Postmark email (FellowshipLIFE)
 * Description: Sends all WordPress and form email on every site through Postmark. Needs POSTMARK_SERVER_TOKEN in wp-config.php on the server; the token never goes in Git.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Postmark is only approved to send for this domain, and the domain's DMARC policy rejects anything else.
const FL_MAIL_DOMAIN       = 'fellowshiplifeinc.org';
const FL_MAIL_DEFAULT_FROM = 'no-reply@fellowshiplifeinc.org';

function fl_postmark_ready() {
	return defined( 'POSTMARK_SERVER_TOKEN' ) && '' !== trim( (string) POSTMARK_SERVER_TOKEN );
}

// 1. Hand every email to Postmark. Without a token (the local copy), email behaves as before.
add_action(
	'phpmailer_init',
	function ( $mailer ) {
		if ( ! fl_postmark_ready() ) {
			return;
		}

		$token = trim( (string) POSTMARK_SERVER_TOKEN );

		$mailer->isSMTP();
		$mailer->Host       = 'smtp.postmarkapp.com';
		$mailer->Port       = 587;
		$mailer->SMTPSecure = 'tls';
		$mailer->SMTPAuth   = true;
		$mailer->Username   = $token;
		$mailer->Password   = $token;
		$mailer->SMTPDebug  = 0;  // Debug output would include the token.
		$mailer->Timeout    = 15; // The visitor waits while this runs.
		$mailer->addCustomHeader( 'X-PM-Message-Stream', 'outbound' );

		// Some notifications still use an old agency's or another domain's address, which Postmark would refuse.
		// An existing Reply-To is kept, so replies still go where the form says.
		if ( strtolower( substr( strrchr( $mailer->From, '@' ), 1 ) ) !== FL_MAIL_DOMAIN ) {
			$mailer->setFrom( FL_MAIL_DEFAULT_FROM, $mailer->FromName, false );
		}
	},
	100
);

// 2. Clean up form notifications as they are sent. The saved form settings are not changed.
add_filter(
	'gform_notification',
	function ( $notification ) {
		// Many notifications are still set to SendGrid, which would bypass Postmark and the staging email block.
		$notification['service'] = 'wordpress';

		// Gravity Forms refuses to send when "From" holds more than one address, so use the first.
		if ( ! empty( $notification['from'] ) && false !== strpos( $notification['from'], ',' ) ) {
			$notification['from'] = trim( strtok( $notification['from'], ',' ) );
		}
		return $notification;
	},
	100
);

// 3. Log failures without recording who the email was for or what it said.
add_action( 'wp_mail_failed', function ( $error ) {
	error_log( '[postmark-mail] Email failed on ' . home_url() . ': ' . $error->get_error_message() );
} );

// 4. Warn administrators if the token is missing anywhere but the local copy.
$fl_mail_notice = function () {
	$local = defined( 'DOMAIN_CURRENT_SITE' ) && '.localhost' === substr( DOMAIN_CURRENT_SITE, -10 );
	if ( ! $local && ! fl_postmark_ready() && current_user_can( 'manage_options' ) ) {
		echo '<div class="notice notice-error"><p><strong>Form emails are not being sent.</strong> The Postmark token is missing from wp-config.php.</p></div>';
	}
};
add_action( 'admin_notices', $fl_mail_notice );
add_action( 'network_admin_notices', $fl_mail_notice );
