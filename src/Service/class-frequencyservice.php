<?php
/**
 * Frequency definitions.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles campaign display frequency values.
 */
final class FrequencyService {
	public const DEFAULT_TYPE = 'always';
	public const DEFAULT_DAYS = 7;

	/**
	 * Get available frequency types.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_types(): array {
		return array(
			'always'  => array(
				'label' => __( 'Every time the page loads', 'bellepopups' ),
			),
			'session' => array(
				'label' => __( 'Only once per session', 'bellepopups' ),
			),
			'days'    => array(
				'label' => __( 'Do not show again for a few days', 'bellepopups' ),
			),
		);
	}

	/**
	 * Check whether a frequency type exists.
	 *
	 * @param string $type Type.
	 */
	public function type_exists( string $type ): bool {
		return array_key_exists( $type, $this->get_types() );
	}

	/**
	 * Normalize a frequency type.
	 *
	 * @param mixed $type Type.
	 */
	public function normalize_type( $type ): string {
		if ( ! is_scalar( $type ) ) {
			return self::DEFAULT_TYPE;
		}

		$type = sanitize_key( (string) $type );

		return $this->type_exists( $type ) ? $type : self::DEFAULT_TYPE;
	}

	/**
	 * Normalize frequency days.
	 *
	 * @param mixed $days Days.
	 */
	public function normalize_days( $days ): int {
		if ( ! is_numeric( $days ) ) {
			return self::DEFAULT_DAYS;
		}

		$days = (int) $days;

		if ( $days < 1 || $days > 365 ) {
			return self::DEFAULT_DAYS;
		}

		return $days;
	}
}
