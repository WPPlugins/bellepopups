<?php
/**
 * Content-derived asset cache versions.
 *
 * @package BellePopups
 */

namespace BellePopups\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps every asset consumer on the same content-derived cache key.
 */
final class AssetVersion {
	/**
	 * Build a stable cache key from the plugin version and asset contents.
	 *
	 * @param string $relative_path Asset path relative to the plugin root.
	 */
	public static function for_path( string $relative_path ): string {
		$relative_path = ltrim( $relative_path, '/\\' );
		$path          = BELLEPOPUPS_PATH . $relative_path;

		if ( ! is_readable( $path ) ) {
			return BELLEPOPUPS_VERSION;
		}

		$hash = hash_file( 'sha256', $path );

		if ( ! is_string( $hash ) || '' === $hash ) {
			return BELLEPOPUPS_VERSION;
		}

		return BELLEPOPUPS_VERSION . '-' . substr( $hash, 0, 12 );
	}

	/**
	 * Build a plugin asset URL containing its content-derived cache key.
	 *
	 * @param string $relative_path Asset path relative to the plugin root.
	 */
	public static function url( string $relative_path ): string {
		$relative_path = ltrim( $relative_path, '/\\' );

		return add_query_arg(
			'ver',
			self::for_path( $relative_path ),
			BELLEPOPUPS_URL . $relative_path
		);
	}
}
