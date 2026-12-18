<?php
/**
 * Search-replace URLs inside Divi's base64 "dynamic content" tokens (@ET-DC@...@),
 * which `wp search-replace` cannot see.
 *
 * Usage (from local/):
 *   ./wp eval-file /tools/fix-divi-dynamic-content.php \
 *     'https?://(www\.)?fellowshiplifeinc\.org' 'http://fellowshiplife.localhost'
 */

global $wpdb;

$from = $args[0] ?? null;
$to   = $args[1] ?? null;
if ( ! $from || ! $to ) {
	WP_CLI::error( 'Usage: wp eval-file fix-divi-dynamic-content.php <from-regex> <to>' );
}
$pattern = '~' . $from . '~';

$targets = array();
foreach ( $wpdb->get_col( 'SHOW TABLES' ) as $table ) {
	if ( preg_match( '/_posts$/', $table ) ) {
		$targets[] = array( $table, 'ID', 'post_content' );
	} elseif ( preg_match( '/_postmeta$/', $table ) ) {
		$targets[] = array( $table, 'meta_id', 'meta_value' );
	}
}

$total = 0;
foreach ( $targets as list( $table, $pk, $col ) ) {
	$rows = $wpdb->get_results( "SELECT `$pk` AS id, `$col` AS val FROM `$table` WHERE `$col` LIKE '%@ET-DC@%'" );
	foreach ( $rows as $row ) {
		if ( is_serialized( $row->val ) ) {
			WP_CLI::warning( "Skipped serialized value in $table #{$row->id}" );
			continue;
		}
		$changed = 0;
		$new = preg_replace_callback(
			'~@ET-DC@([A-Za-z0-9+/=]+)@~',
			function ( $m ) use ( $pattern, $to, &$changed ) {
				$json = base64_decode( $m[1], true );
				if ( false === $json ) {
					return $m[0];
				}
				$out = preg_replace( $pattern, $to, $json );
				if ( $out === $json ) {
					return $m[0];
				}
				$changed++;
				return '@ET-DC@' . base64_encode( $out ) . '@';
			},
			$row->val
		);
		if ( $changed ) {
			$wpdb->update( $table, array( $col => $new ), array( $pk => $row->id ) );
			$total += $changed;
		}
	}
}

WP_CLI::success( "Updated $total Divi dynamic-content token(s)." );
