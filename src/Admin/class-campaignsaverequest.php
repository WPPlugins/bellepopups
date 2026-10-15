<?php
/**
 * Explicit create/update request normalization for the legacy campaign form.
 *
 * @package BellePopups
 */

namespace BellePopups\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve a campaign form request without converting invalid identifiers to zero.
 */
final class CampaignSaveRequest {
	public const INTENT_CREATE = 'create';
	public const INTENT_UPDATE = 'update';

	/**
	 * Resolve an explicit save intent and campaign identifier.
	 *
	 * @param string $intent Explicit create or update intent.
	 * @param mixed  $campaign_id_raw Raw campaign identifier.
	 * @return ?array{intent:string,campaign_id:int}
	 */
	public static function resolve( string $intent, $campaign_id_raw ): ?array {
		if ( ! is_scalar( $campaign_id_raw ) ) {
			return null;
		}

		$campaign_id = filter_var(
			$campaign_id_raw,
			FILTER_VALIDATE_INT,
			array( 'options' => array( 'min_range' => 0 ) )
		);

		if ( ! is_int( $campaign_id ) ) {
			return null;
		}

		if ( self::INTENT_CREATE === $intent && 0 === $campaign_id ) {
			return array(
				'intent'      => $intent,
				'campaign_id' => $campaign_id,
			);
		}

		if ( self::INTENT_UPDATE === $intent && $campaign_id > 0 ) {
			return array(
				'intent'      => $intent,
				'campaign_id' => $campaign_id,
			);
		}

		return null;
	}
}
