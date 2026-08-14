<?php
/**
 * Public frontend visual-editing context detection.
 *
 * @package BellePopups
 */

namespace BellePopups\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detects external visual editors that must not run public campaigns.
 */
final class VisualEditingContext {
	/**
	 * Optional query arguments supplied by tests.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $query_args;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed>|null $query_args Optional request query arguments.
	 */
	public function __construct( ?array $query_args = null ) {
		$this->query_args = $query_args;
	}

	/**
	 * Determine whether public campaign runtime must be suppressed.
	 */
	public function is_visual_editing_context(): bool {
		return $this->is_divi_visual_builder();
	}

	/**
	 * Detect Divi Visual Builder using its server-visible request flag.
	 */
	private function is_divi_visual_builder(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only runtime context detection; no state or authorization changes.
		$query_args = null !== $this->query_args ? $this->query_args : $_GET;

		return isset( $query_args['et_fb'] )
			&& is_string( $query_args['et_fb'] )
			&& '1' === $query_args['et_fb'];
	}
}
