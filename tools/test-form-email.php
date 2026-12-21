<?php
// Sends every active form notification on all sites into Mailpit, never to real inboxes. Creates no entries.
// Run: ./wp eval-file /tools/test-form-email.php --exec='define("POSTMARK_SERVER_TOKEN","fake");'
if ( '.localhost' !== substr( (string) wp_parse_url( network_home_url(), PHP_URL_HOST ), -10 ) ) { exit( "Local copy only.\n" ); }
$cfg_ok = 0; $failed = array();
// After the plugin (100) and before the staging redirect (PHP_INT_MAX): check settings, then swap in Mailpit.
add_action( 'phpmailer_init', function ( $m ) use ( &$cfg_ok ) {
	if ( 'smtp.postmarkapp.com' === $m->Host && 587 === $m->Port && 'tls' === $m->SMTPSecure && $m->SMTPAuth && 'smtp' === $m->Mailer ) { $cfg_ok++; }
	$m->isSMTP(); $m->Host = 'mailpit'; $m->Port = 1025; $m->SMTPAuth = false; $m->SMTPSecure = ''; $m->SMTPAutoTLS = false;
}, 5000 );
add_action( 'wp_mail_failed', function ( $e ) use ( &$failed ) { $failed[] = $e->get_error_message(); } );
add_action( 'gform_send_email_failed', function ( $e ) use ( &$failed ) { $failed[] = $e->get_error_message(); } );
$sent = 0; $total = 0;
add_action( 'gform_after_email', function ( $ok ) use ( &$sent ) { if ( true === $ok ) { $sent++; } } );
foreach ( array( 13, 7, 8, 9, 10, 12, 14 ) as $b ) {
	switch_to_blog( $b ); $n = 0; $s0 = $sent;
	foreach ( GFAPI::get_forms( true ) as $form ) {
		$entry = array( 'id' => 0, 'form_id' => $form['id'], 'date_created' => gmdate( 'Y-m-d H:i:s' ), 'ip' => '', 'source_url' => home_url(), 'created_by' => null, 'currency' => 'USD', 'status' => 'active' );
		foreach ( $form['fields'] as $f ) {
			$entry[ $f->id ] = 'email' === $f->type ? 'visitor@example.com' : ( is_array( $f->choices ) && $f->choices ? $f->choices[0]['value'] : 'Test' );
			foreach ( is_array( $f->inputs ) ? $f->inputs : array() as $i ) { $entry[ (string) $i['id'] ] = 'Test'; }
		}
		foreach ( $form['notifications'] as $nt ) {
			if ( isset( $nt['isActive'] ) && ! $nt['isActive'] ) { continue; }
			if ( ! in_array( rgar( $nt, 'event', 'form_submission' ), array( '', 'form_submission' ), true ) ) { continue; }
			$n++; $before = $sent; $fb = count( $failed );
			GFCommon::send_notification( $nt, $form, $entry );
			if ( $sent === $before ) { echo "  NOT SENT blog $b / {$form['title']} / {$nt['name']}: " . ( $failed[ $fb ] ?? 'no recipient for these answers' ) . "\n"; }
		}
	}
	$total += $n; echo "blog $b: $n notifications, " . ( $sent - $s0 ) . " sent\n"; restore_current_blog();
}
echo "TOTAL $total, sent $sent, correct Postmark settings on $cfg_ok\n";
