<?php
/**
 * Capability helpers.
 *
 * @package BellePopups
 */

namespace BellePopups\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Capabilities.
 */
final class Capabilities {
	/**
	 * Capability required to manage BellePopups.
	 */
	public static function manage_plugin(): string {
		return 'manage_options';
	}
}
