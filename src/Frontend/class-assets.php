<?php
/**
 * Frontend assets.
 *
 * @package BellePopups
 */

namespace BellePopups\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Assets.
 */
final class Assets {
	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue frontend assets when active campaigns exist.
	 */
	public function enqueue(): void {
		wp_enqueue_style(
			'bellepopups-frontend',
			BELLEPOPUPS_URL . 'assets/css/frontend.css',
			array(),
			BELLEPOPUPS_VERSION
		);

		wp_enqueue_script(
			'bellepopups-frontend',
			BELLEPOPUPS_URL . 'assets/js/frontend.js',
			array(),
			BELLEPOPUPS_VERSION,
			true
		);
	}
}
