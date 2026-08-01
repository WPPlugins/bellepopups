<?php
/**
 * Campaign type definitions.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles campaign type values.
 */
final class CampaignTypeService {
	public const DEFAULT_TYPE = 'modal';

	/**
	 * Get the campaign types prepared for future visual campaigns.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_types(): array {
		return array(
			'modal'           => array(
				'label' => __( 'Centered popup', 'bellepopups' ),
			),
			'top_bar'         => array(
				'label' => __( 'Top bar', 'bellepopups' ),
			),
			'bottom_bar'      => array(
				'label' => __( 'Bottom bar', 'bellepopups' ),
			),
			'floating_banner' => array(
				'label' => __( 'Floating banner', 'bellepopups' ),
			),
			'slide_in'        => array(
				'label' => __( 'Side notice', 'bellepopups' ),
			),
			'compact_notice'  => array(
				'label' => __( 'Compact notice', 'bellepopups' ),
			),
		);
	}

	/**
	 * Check whether a type exists.
	 *
	 * @param string $type Type.
	 */
	public function exists( string $type ): bool {
		return array_key_exists( $type, $this->get_types() );
	}

	/**
	 * Get a visible label for a campaign type.
	 *
	 * @param string $type Type.
	 */
	public function get_label( string $type ): string {
		$types = $this->get_types();
		$type  = $this->normalize( $type );

		return $types[ $type ]['label'];
	}

	/**
	 * Get a safe campaign type.
	 *
	 * @param mixed $type Type.
	 */
	public function normalize( $type ): string {
		if ( ! is_scalar( $type ) ) {
			return self::DEFAULT_TYPE;
		}

		$type = sanitize_key( (string) $type );

		return $this->exists( $type ) ? $type : self::DEFAULT_TYPE;
	}
}
