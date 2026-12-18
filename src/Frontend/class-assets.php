<?php
/**
 * Frontend assets.
 *
 * @package BellePopups
 */

namespace BellePopups\Frontend;

use BellePopups\Support\AssetVersion;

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
			AssetVersion::for_path( 'assets/css/frontend.css' )
		);

		wp_enqueue_script( 'bellepopups-motion', BELLEPOPUPS_URL . 'assets/js/motion.js', array(), BELLEPOPUPS_VERSION, true );
		wp_enqueue_script(
			'bellepopups-frontend',
			BELLEPOPUPS_URL . 'assets/js/frontend.js',
			array( 'bellepopups-motion' ),
			AssetVersion::for_path( 'assets/js/frontend.js' ),
			true
		);
	}
}
