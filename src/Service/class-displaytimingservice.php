<?php
/**
 * Display timing definitions.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles campaign trigger timing values.
 */
final class DisplayTimingService {
	public const DEFAULT_TRIGGER = 'on_load';
	public const DEFAULT_DELAY   = 3;
	public const DEFAULT_SCROLL  = 40;

	/**
	 * Get available trigger types.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_triggers(): array {
		return array(
			'on_load'     => array(
				'label' => __( 'On page load', 'bellepopups' ),
			),
			'after_delay' => array(
				'label' => __( 'After a few seconds', 'bellepopups' ),
			),
			'on_scroll'   => array(
				'label' => __( 'On scroll', 'bellepopups' ),
			),
		);
	}

	/**
	 * Check whether a trigger exists.
	 *
	 * @param string $trigger Trigger.
	 */
	public function trigger_exists( string $trigger ): bool {
		return 'on_click' === $trigger || array_key_exists( $trigger, $this->get_triggers() );
	}

	/**
	 * Normalize a trigger type.
	 *
	 * @param mixed $trigger Trigger.
	 */
	public function normalize_trigger( $trigger ): string {
		if ( ! is_scalar( $trigger ) ) {
			return self::DEFAULT_TRIGGER;
		}

		$trigger = sanitize_key( (string) $trigger );

		return $this->trigger_exists( $trigger ) ? $trigger : self::DEFAULT_TRIGGER;
	}

	/**
	 * Normalize delay seconds.
	 *
	 * @param mixed $seconds Seconds.
	 */
	public function normalize_delay_seconds( $seconds ): int {
		if ( ! is_numeric( $seconds ) ) {
			return self::DEFAULT_DELAY;
		}

		$seconds = absint( $seconds );

		if ( $seconds > 60 ) {
			return self::DEFAULT_DELAY;
		}

		return $seconds;
	}

	/**
	 * Normalize scroll percentage.
	 *
	 * @param mixed $percent Percent.
	 */
	public function normalize_scroll_percent( $percent ): int {
		if ( ! is_numeric( $percent ) ) {
			return self::DEFAULT_SCROLL;
		}

		$percent = absint( $percent );

		if ( $percent < 10 || $percent > 90 ) {
			return self::DEFAULT_SCROLL;
		}

		return $percent;
	}
}
