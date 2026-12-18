<?php
/**
 * Campaign status definitions.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles campaign status values.
 */
final class CampaignStatusService {
	public const DEFAULT_STATUS = 'draft';

	/**
	 * Get the campaign statuses prepared for future phases.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_statuses(): array {
		return array(
			'draft'  => array(
				'label' => __( 'Disabled popup', 'bellepopups' ),
			),
			'active' => array(
				'label' => __( 'Active popup', 'bellepopups' ),
			),
			'paused' => array(
				'label' => __( 'Paused popup', 'bellepopups' ),
			),
		);
	}

	/**
	 * Check whether a status exists.
	 *
	 * @param string $status Status.
	 */
	public function exists( string $status ): bool {
		return array_key_exists( $status, $this->get_statuses() );
	}

	/**
	 * Get a visible label for a campaign status.
	 *
	 * @param string $status Status.
	 */
	public function get_label( string $status ): string {
		$statuses = $this->get_statuses();
		$status   = $this->normalize( $status );

		return $statuses[ $status ]['label'];
	}

	/**
	 * Check whether a campaign can be activated from the list.
	 *
	 * @param string $status Status.
	 */
	public function can_activate( string $status ): bool {
		return in_array( $this->normalize( $status ), array( 'draft', 'paused' ), true );
	}

	/**
	 * Check whether a campaign can be paused from the list.
	 *
	 * @param string $status Status.
	 */
	public function can_pause( string $status ): bool {
		return 'active' === $this->normalize( $status );
	}

	/**
	 * Get a safe campaign status.
	 *
	 * @param mixed $status Status.
	 */
	public function normalize( $status ): string {
		if ( ! is_scalar( $status ) ) {
			return self::DEFAULT_STATUS;
		}

		$status = sanitize_key( (string) $status );

		return $this->exists( $status ) ? $status : self::DEFAULT_STATUS;
	}
}
