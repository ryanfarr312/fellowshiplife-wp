<?php
/**
 * Report where a Gravity Form's submissions go: notifications, confirmations, add-on feeds.
 * Usage: ./wp eval-file /tools/form-routing.php <form_id> --url=fellowshiplife.localhost/<site>/
 * Secrets (API keys, tokens, webhook paths) are masked.
 */
global $wpdb;
$id   = (int) ( $args[0] ?? 0 );
$form = GFAPI::get_form( $id );
if ( ! $form ) {
	WP_CLI::error( "Form $id not found on " . home_url() );
}

$mask = function ( $v ) {
	if ( ! is_string( $v ) ) {
		return $v;
	}
	if ( preg_match( '~^(https?://[^/]+)(/.*)?$~', $v, $m ) ) {
		return $m[1] . ( isset( $m[2] ) && strlen( $m[2] ) > 1 ? '/…(masked)' : '' );
	}
	return $v;
};

echo "FORM #$id: {$form['title']}  (site: " . home_url() . ")\n";
echo "Active: " . ( $form['is_active'] ? 'yes' : 'no' ) . "\n\nFIELDS:\n";
foreach ( $form['fields'] as $f ) {
	echo "  [{$f->id}] {$f->type}: " . wp_strip_all_tags( $f->label ) . ( $f->isRequired ? ' *' : '' ) . "\n";
}

echo "\nEMAIL NOTIFICATIONS:\n";
foreach ( (array) $form['notifications'] as $n ) {
	$active = ( ! isset( $n['isActive'] ) || $n['isActive'] ) ? 'ACTIVE' : 'inactive';
	echo "  - {$n['name']} [$active] event=" . ( $n['event'] ?? 'form_submission' ) . "\n";
	echo "      to-type=" . ( $n['toType'] ?? '' ) . "  to=" . ( $n['to'] ?? '' ) . "\n";
	if ( ! empty( $n['routing'] ) ) {
		foreach ( $n['routing'] as $r ) {
			echo "      route: if field {$r['fieldId']} {$r['operator']} '{$r['value']}' -> {$r['email']}\n";
		}
	}
	echo "      bcc=" . ( $n['bcc'] ?? '' ) . "  from=" . ( $n['from'] ?? '' ) . "  replyTo=" . ( $n['replyTo'] ?? '' ) . "\n";
	echo "      service=" . ( $n['service'] ?? 'wordpress' ) . "  subject=" . ( $n['subject'] ?? '' ) . "\n";
	if ( ! empty( $n['conditionalLogic'] ) ) {
		echo "      conditional: " . wp_json_encode( $n['conditionalLogic'] ) . "\n";
	}
}

echo "\nCONFIRMATIONS:\n";
foreach ( (array) $form['confirmations'] as $c ) {
	$target = $c['type'] === 'message' ? '(on-page message)' : ( $c['type'] === 'page' ? 'page ID ' . $c['pageId'] . ' ' . get_permalink( $c['pageId'] ) : $c['url'] );
	echo "  - {$c['name']}: {$c['type']} -> $target\n";
}

echo "\nADD-ON FEEDS (sent to outside services):\n";
$feeds = $wpdb->get_results( $wpdb->prepare( "SELECT id, addon_slug, is_active, meta FROM {$wpdb->prefix}gf_addon_feed WHERE form_id=%d", $id ) );
if ( ! $feeds ) {
	echo "  (none)\n";
}
foreach ( $feeds as $feed ) {
	$meta = json_decode( $feed->meta, true );
	echo "  - #{$feed->id} {$feed->addon_slug} [" . ( $feed->is_active ? 'ACTIVE' : 'inactive' ) . "] " . ( $meta['feedName'] ?? '' ) . "\n";
	foreach ( (array) $meta as $k => $v ) {
		if ( preg_match( '/key|token|secret|pass|auth/i', $k ) ) {
			$v = '***';
		}
		if ( preg_match( '/url|endpoint|request/i', $k ) ) {
			$v = $mask( $v );
		}
		if ( is_array( $v ) ) {
			$v = wp_json_encode( $v );
		}
		echo "      $k = " . mb_strimwidth( (string) $v, 0, 160, '…' ) . "\n";
	}
}

echo "\nOTHER HOOKS ON gform_after_submission:\n";
global $wp_filter;
foreach ( array( 'gform_after_submission', "gform_after_submission_$id" ) as $h ) {
	if ( empty( $wp_filter[ $h ] ) ) {
		continue;
	}
	foreach ( $wp_filter[ $h ]->callbacks as $prio => $cbs ) {
		foreach ( $cbs as $cb ) {
			$fn = $cb['function'];
			$name = is_array( $fn ) ? ( is_object( $fn[0] ) ? get_class( $fn[0] ) : $fn[0] ) . '::' . $fn[1] : ( is_string( $fn ) ? $fn : 'closure' );
			echo "  $h ($prio): $name\n";
		}
	}
}

$entries = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}gf_entry WHERE form_id=%d", $id ) );
$last    = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(date_created) FROM {$wpdb->prefix}gf_entry WHERE form_id=%d", $id ) );
echo "\nStored entries: $entries (latest: $last UTC)\n";
