<?php
// Turns off production-only plugins on every site, straight in the options (no plugin code runs).
// Run right after a database import: wp eval-file <this file> --skip-plugins --skip-themes
$off = array( 'nitropack', 'wp-super-cache', 'wordfence', 'gravityformssendgrid', 'gravityformszapier', 'gravityformswebhooks', 'leadin', 'clickcease-click-fraud-protection' );
$net = (array) get_site_option( 'active_sitewide_plugins', array() );
foreach ( array_keys( $net ) as $p ) { if ( in_array( dirname( $p ), $off, true ) ) { unset( $net[ $p ] ); echo "network: $p off\n"; } }
update_site_option( 'active_sitewide_plugins', $net );
foreach ( get_sites( array( 'number' => 0, 'fields' => 'ids' ) ) as $b ) {
	switch_to_blog( $b );
	$old = (array) get_option( 'active_plugins', array() );
	$new = array_values( array_filter( $old, function ( $p ) use ( $off ) { return ! in_array( dirname( $p ), $off, true ); } ) );
	update_option( 'active_plugins', $new );
	echo "site $b: " . ( count( $old ) - count( $new ) ) . " off, " . count( $new ) . " still on\n";
	restore_current_blog();
}
