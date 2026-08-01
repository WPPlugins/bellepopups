<?php
/**
 * Nonce helpers.
 *
 * @package BellePopups
 */

namespace BellePopups\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nonce.
 */
final class Nonce {
	public const FIELD_SAVE_CAMPAIGN  = 'bellepopups_save_campaign_nonce';
	public const ACTION_SAVE_CAMPAIGN = 'bellepopups_save_campaign';

	/**
	 * Build a nonce action for one campaign list action.
	 *
	 * @param string $action Action.
	 * @param int    $campaign_id Campaign id.
	 */
	public static function campaign_action( string $action, int $campaign_id ): string {
		return 'bellepopups_campaign_' . sanitize_key( $action ) . '_' . absint( $campaign_id );
	}

	/**
	 * Render a nonce field.
	 *
	 * @param string $action Action.
	 * @param string $field Field.
	 */
	public static function render( string $action, string $field ): void {
		wp_nonce_field( $action, $field );
	}

	/**
	 * Verify a nonce from the current request.
	 *
	 * @param string $action Action.
	 * @param string $field Field.
	 */
	public static function verify( string $action, string $field ): bool {
		if ( ! isset( $_POST[ $field ] ) ) {
			return false;
		}

		return (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ), $action );
	}

	/**
	 * Verify a nonce from the current request.
	 *
	 * @param string $action Action.
	 * @param string $field Field.
	 */
	public static function verify_request( string $action, string $field = '_wpnonce' ): bool {
		if ( ! isset( $_REQUEST[ $field ] ) ) {
			return false;
		}

		return (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST[ $field ] ) ), $action );
	}
}
