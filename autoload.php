<?php
/**
 * Minimal class autoloader for BellePopups.
 *
 * @package BellePopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'BellePopups\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative_class = substr( $class_name, strlen( $prefix ) );
		$relative_path  = str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class );
		$directory      = dirname( $relative_path );
		$class_file     = 'class-' . strtolower( basename( $relative_path ) ) . '.php';
		$legacy_file    = BELLEPOPUPS_PATH . 'src' . DIRECTORY_SEPARATOR . $relative_path . '.php';
		$file           = BELLEPOPUPS_PATH . 'src' . DIRECTORY_SEPARATOR;

		if ( '.' !== $directory ) {
			$file .= $directory . DIRECTORY_SEPARATOR;
		}

		$file .= $class_file;

		if ( is_readable( $file ) ) {
			require_once $file;
			return;
		}

		if ( is_readable( $legacy_file ) ) {
			require_once $legacy_file;
		}
	}
);
