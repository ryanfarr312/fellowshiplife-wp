<?php
/**
 * PSR-4 autoloader for MEE\Modules\ classes.
 *
 * Divi 5 starter plugins ship the same Composer-generated class name
 * (ComposerAutoloaderInit63712fc052d7b6e374461b21853a6699). Loading
 * vendor/autoload.php therefore fatals when another starter-based plugin
 * is active. This plugin has no Composer packages, so a local autoloader
 * is used instead.
 *
 * @package Divi_Event_Calendar_Module
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

spl_autoload_register(
	static function ( $class ) {
		$prefix        = 'MEE\\Modules\\';
		$prefix_length = strlen( $prefix );

		if ( 0 !== strncmp( $prefix, $class, $prefix_length ) ) {
			return;
		}

		$relative_class = substr( $class, $prefix_length );
		$file           = DIVI_EVENT_CALENDAR_MODULES_PATH . 'modules/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);
